<?php
/**
 * Unit Tests: CancellationPolicyService (slab boundaries, single source of truth)
 *
 * Run: php testing/unit/test_cancellation_policy.php
 */

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

use App\Services\Finance\CancellationPolicyService;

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

$svc = new CancellationPolicyService();

echo "\n-- tier boundaries --\n";
$cases = [
    [0, 25], [17, 25], [365, 25],
    [366, 20], [730, 20],
    [731, 15], [1095, 15],
    [1096, 10], [1825, 10],
    [1826, 5], [5000, 5],
];
foreach ($cases as [$days, $expected]) {
    assert_equals($expected, $svc->percentForDays($days), "{$days} days -> {$expected}%");
}

echo "\n-- shape and sanity --\n";
$tiers = $svc->tiers();
assert_true(count($tiers) >= 4, 'at least 4 tiers');
assert_true($tiers[count($tiers) - 1]['max_days'] === null, 'last tier is unbounded');
$prev = 101;
$monotonic = true;
foreach ($tiers as $t) {
    if ($t['pct'] > $prev) { $monotonic = false; }
    $prev = $t['pct'];
    assert_true($t['label'] !== '', 'tier label not empty');
    assert_true($t['pct'] >= 0 && $t['pct'] <= 100, 'tier pct within 0..100');
}
assert_true($monotonic, 'deduction never increases with age');

$table = $svc->slabTable();
assert_true(is_array($table) && count($table) === count($tiers), 'slabTable matches the tier count');
assert_true(is_array($table[0]) && count($table[0]) === 2, 'slabTable rows are [label, pct]');

echo "\nRESULT: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
