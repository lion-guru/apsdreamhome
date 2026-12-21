<?php
/**
 * Unit Tests: InterestFreeEmiScheduleService (pure math, no DB writes)
 *
 * Run: php testing/unit/test_interest_free_schedule.php
 */

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

use App\Services\Finance\InterestFreeEmiScheduleService;

$pass = 0;
$fail = 0;

function assert_true(bool $condition, string $msg): void
{
    global $pass, $fail;
    if ($condition) { $pass++; echo "  PASS $msg\n"; }
    else            { $fail++; echo "  FAIL $msg\n"; }
}

function section(string $title): void
{
    echo "\n-- $title --\n";
}

$svc = new InterestFreeEmiScheduleService();

section('60-month loan, 36 interest-free months');
$r = $svc->build(1200000.0, 8.5, 60, 36, '2026-01-01');
$rows = $r['rows'];
$s = $r['summary'];
assert_true(count($rows) === 60, 'installments = 60');
assert_true(abs(array_sum(array_column($rows, 'principal')) - 1200000.0) < 0.05, 'principal sum equals the loan');
assert_true(abs(array_sum(array_column($rows, 'amount')) - $s['total_payable']) < 0.01, 'total_payable equals the row sum');
assert_true($s['total_waived'] > 0, 'waived interest is recorded (' . $s['total_waived'] . ')');
assert_true((float)end($rows)['closing_balance'] == 0.0, 'last row closes the balance');
assert_true($s['emi_after_free'] < $s['emi_free_period'], 'post-window EMI is lower than the free-period EMI');
assert_true($s['savings'] > 0 && $s['standard_total_payable'] > $s['total_payable'], 'offer saves versus the standard schedule (' . $s['savings'] . ')');
$freeRows = array_slice($rows, 0, 36);
$paidRows = array_slice($rows, 36);
assert_true(array_sum(array_column($freeRows, 'interest')) == 0.0, 'first 36 rows carry no interest');
assert_true(abs(array_sum(array_column($freeRows, 'waived_interest')) - $s['total_waived']) < 0.01, 'waived only in the free window');
assert_true(array_sum(array_column($paidRows, 'interest')) == $s['total_interest'], 'interest only after the window');
assert_true(count(array_filter($freeRows, fn($row) => $row['interest_free'] === true)) === count($freeRows), 'free rows are flagged');
assert_true($rows[0]['due_date'] === '2026-01-01' && $rows[1]['due_date'] === '2026-02-01', 'due dates are monthly from the start');

section('No free window behaves like the standard schedule');
$r0 = $svc->build(1200000.0, 8.5, 60, 0, '2026-01-01');
assert_true(abs($r0['summary']['total_payable'] - $r0['summary']['standard_total_payable']) < 0.05, 'total equals the standard total');
assert_true($r0['summary']['total_waived'] == 0.0, 'nothing waived');
assert_true($r0['summary']['total_interest'] > 0, 'interest is charged');

section('Window longer than the tenure is clamped');
$r1 = $svc->build(500000.0, 10.0, 24, 100, '2026-01-01');
assert_true($r1['summary']['interest_free_months'] === 24, 'clamped to the tenure');
assert_true(count($r1['rows']) <= 24, 'never more rows than the tenure');
assert_true((float)end($r1['rows'])['closing_balance'] == 0.0, 'balance closes');
assert_true(min(array_column($r1['rows'], 'principal')) >= 0, 'no negative principal');

section('Zero rate');
$rz = $svc->build(120000.0, 0.0, 12, 6, '2026-01-01');
assert_true($rz['summary']['total_waived'] == 0.0, 'nothing to waive at 0%');
assert_true(abs(array_sum(array_column($rz['rows'], 'principal')) - 120000.0) < 0.05, 'principal still sums to the loan');

section('Zero loan');
$rl = $svc->build(0.0, 8.5, 60, 36, '2026-01-01');
assert_true($rl['rows'] === [] && $rl['summary']['total_payable'] == 0.0, 'empty schedule, zero totals');

echo "\nRESULT: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
