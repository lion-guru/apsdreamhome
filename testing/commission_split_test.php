<?php
/**
 * SplitCalculator - pure split rules, no DB required.
 * Run: php testing/commission_split_test.php
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/Services/Commission/SplitCalculator.php';

use App\Services\Commission\SplitCalculator;

$cases = [
    // [amount, source, closer, pct, expected source, expected closer, expected source amt, expected closer amt, desc]
    [10000, 10, null, 30, 10, 0, 10000.0, 0.0, 'no closer -> source keeps everything'],
    [10000, 10, 10, 30, 10, 0, 10000.0, 0.0, 'closer == source -> no split'],
    [10000, 10, 20, 30, 10, 20, 7000.0, 3000.0, 'default 30% split'],
    [10000, 10, 20, 0, 10, 20, 10000.0, 0.0, '0% closer share clamps'],
    [10000, 10, 20, 150, 10, 20, 0.0, 10000.0, 'over 100% clamps to 100'],
    [3333.33, 10, 20, 33.3, 10, 20, 2223.33, 1110.0, 'paise rounding: shares add up'],
    [-500, 10, 20, 30, 10, 20, 0.0, 0.0, 'negative amount clamps to 0'],
];

$failed = 0;
foreach ($cases as [$amount, $source, $closer, $pct, $expSource, $expCloser, $expSourceAmt, $expCloserAmt, $desc]) {
    $r = SplitCalculator::split((float)$amount, $source, $closer, (float)$pct);
    $ok = $r['source'] === $expSource
        && $r['closer'] === $expCloser
        && abs($r['source_amount'] - $expSourceAmt) < 0.005
        && abs($r['closer_amount'] - $expCloserAmt) < 0.005
        && abs(round($r['source_amount'] + $r['closer_amount'], 2) - max(0, round((float)$amount, 2))) < 0.005;
    if ($ok) {
        echo "PASS  $desc\n";
    } else {
        $failed++;
        echo "FAIL  $desc => " . json_encode($r) . "\n";
    }
}
echo $failed === 0 ? "\nALL PASSED\n" : "\n$failed FAILED\n";
exit($failed === 0 ? 0 : 1);
