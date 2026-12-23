<?php
/**
 * CustomerOwnershipService::choose() - pure decision, no DB required.
 * Run: php testing/customer_ownership_test.php
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/Services/CustomerOwnershipService.php';

use App\Services\CustomerOwnershipService;

$cases = [
    // [sponsor, requested, expected, description]
    [10, null, 10, 'owned customer keeps the sponsor when nobody was requested'],
    [10, 20, 10, 'owned customer keeps the sponsor even if another associate was requested'],
    [10, 10, 10, 'same associate requested is fine'],
    [null, 20, 20, 'walk-in customer takes the requested associate'],
    [null, null, null, 'walk-in with no request stays unattributed'],
    [0, 5, 5, 'a zero sponsor counts as none'],
];

$failed = 0;
foreach ($cases as [$sponsor, $requested, $expected, $desc]) {
    $actual = CustomerOwnershipService::choose($sponsor, $requested);
    if ($actual === $expected) {
        echo "PASS  $desc\n";
    } else {
        $failed++;
        echo "FAIL  $desc (expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . ")\n";
    }
}
echo $failed === 0 ? "\nALL PASSED\n" : "\n$failed FAILED\n";
exit($failed === 0 ? 0 : 1);
