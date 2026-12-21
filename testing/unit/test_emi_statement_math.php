<?php
/**
 * Unit Tests: EMI Statement math (EMIStatementService - read-only)
 *
 * Tests:
 *  - unknown booking returns null
 *  - schedule aggregates equal the sum of their rows
 *  - FY interest allocation adds up to the interest paid
 *  - cancellation estimate follows the deed slab formula
 *  - waiver-window rows carry a zero late-charge estimate
 *  - the statement performs no writes
 *
 * Run: php testing/unit/test_emi_statement_math.php
 */

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

use App\Core\Database\Database;
use App\Services\Finance\EMIStatementService;

$pass = 0;
$fail = 0;

function assert_true(bool $condition, string $msg): void
{
    global $pass, $fail;
    if ($condition) { $pass++; echo "  PASS $msg\n"; }
    else            { $fail++; echo "  FAIL $msg\n"; }
}

function assert_equals($expected, $actual, string $msg): void
{
    global $pass, $fail;
    if ($expected === $actual) { $pass++; echo "  PASS $msg\n"; }
    else { $fail++; echo "  FAIL $msg - expected " . var_export($expected, true) . ", got " . var_export($actual, true) . "\n"; }
}

function section(string $title): void
{
    echo "\n-- $title --\n";
}

$pdo = Database::getInstance()->getConnection();
$counts = static function () use ($pdo): array {
    return [
        'schedules' => (int)$pdo->query('SELECT COUNT(*) FROM booking_payment_schedules')->fetchColumn(),
        'plans' => (int)$pdo->query('SELECT COUNT(*) FROM emi_plans')->fetchColumn(),
        'receipts' => (int)$pdo->query('SELECT COUNT(*) FROM booking_payment_receipts')->fetchColumn(),
    ];
};
$before = $counts();

$svc = new EMIStatementService();

section('Not found');
assert_equals(null, $svc->forBooking(0), 'booking 0 -> null');
assert_equals(null, $svc->forBooking(999999999), 'unknown booking -> null');

section('Booking 2080 (skips when absent)');
$st = $svc->forBooking(2080);
if ($st === null) {
    echo "  SKIP - booking 2080 not present in this database\n";
} else {
    $sch = $st['schedule'];
    $rows = $sch['rows'];
    assert_true(count($rows) > 0, 'schedule rows present');

    $sumAmount = array_sum(array_map(static fn($r) => (float)$r['amount'], $rows));
    $sumPaid = array_sum(array_map(static fn($r) => (float)$r['paid_amount'], $rows));
    assert_true(abs($sumAmount - $sch['scheduled']) < 0.01, 'scheduled == sum(row amount)');
    assert_true(abs($sumPaid - $sch['paid']) < 0.01, 'paid == sum(row paid_amount)');
    assert_true(abs(($sch['scheduled'] - $sch['paid']) - $sch['outstanding']) < 0.01, 'outstanding == scheduled - paid');

    $fy = $st['interest_by_fy'];
    assert_true(is_array($fy), 'interest_by_fy is an array');
    foreach ($fy as $label => $amt) {
        assert_true((bool)preg_match('/^FY \d{4}-\d{2}$/', (string)$label), "FY label format ({$label})");
        assert_true((float)$amt >= 0, "FY amount non-negative ({$label})");
    }
    assert_true(abs(array_sum($fy) - $sch['interest_paid']) < 0.05, 'FY interest sums to interest paid');

    $can = $st['cancellation'];
    assert_true(in_array((int)$can['slab_pct'], [25, 20, 15, 10, 5], true), 'cancellation slab is 25/20/15/10/5');
    assert_true(abs((float)$can['deduction'] - round((float)$can['consideration'] * (int)$can['slab_pct'] / 100, 2)) < 0.01, 'deduction == consideration x slab%');
    assert_true(abs((float)$can['refund_estimate'] - max(0.0, round((float)$can['paid_to_date'] - (float)$can['deduction'], 2))) < 0.01, 'refund estimate formula');

    foreach ($st['late']['rows'] as $r) {
        if (!empty($r['in_waiver_window'])) {
            assert_true(abs((float)$r['estimated_penalty']) < 0.001, 'waiver-window row has zero estimate');
        }
    }

    $off = $st['offer'];
    if (!empty($off['available'])) {
        assert_true(isset($off['waived_interest']), 'linked loan exposes waived interest');
    } elseif (!empty($off['quote'])) {
        $q = $off['quote'];
        assert_true((float)$q['offer_total_payable'] <= (float)$q['normal_total_payable'], 'offer payable <= normal payable');
        assert_true((float)$q['total_savings'] >= 0, 'savings non-negative');
    }
}

section('Read-only');
assert_equals($before, $counts(), 'no rows written by the statement');

echo "\nRESULT: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
