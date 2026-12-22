<?php
/**
 * Associate upgrade - rollback test (no row is left behind).
 *
 * Runs the REAL AssociateUpgradeService inside one transaction (the service
 * detects the outer transaction and does not commit it), asserts the role and
 * profile changes, then rolls everything back. The wallet bonus is skipped
 * (creditBonus=false) because WalletService runs its own transaction.
 *
 * Run: php testing/associate_upgrade_rollback_test.php
 */

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
require_once $root . '/config/bootstrap.php';

use App\Core\Database\Database;
use App\Services\AssociateUpgradeService;

$pass = 0;
$fail = 0;
function check(bool $ok, string $msg): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "  PASS $msg\n"; }
    else { $fail++; echo "  FAIL $msg\n"; }
}

$db = Database::getInstance();
$customer = $db->fetchOne("SELECT id, role FROM users WHERE role = 'customer' ORDER BY id LIMIT 1");
if (!$customer) {
    fwrite(STDERR, "No customer account to test with\n");
    exit(2);
}
$customerId = (int)$customer['id'];
$beforeRole = (string)$customer['role'];
$beforeProfile = (int)$db->fetchOne('SELECT COUNT(*) c FROM associate_profiles WHERE user_id = ?', [$customerId])['c'];

echo "\n-- upgrade inside a rolled-back transaction (customer {$customerId}) --\n";
$db->beginTransaction();
try {
    $service = new AssociateUpgradeService($db);
    $result = $service->upgrade($customerId, false);
    check(($result['success'] ?? false) === true, 'upgrade reported success');
    check(($result['bonus_credited'] ?? true) === false, 'bonus skipped in the test');

    $roleNow = (string)$db->fetchOne('SELECT role FROM users WHERE id = ?', [$customerId])['role'];
    check($roleNow === 'associate', 'role changed to associate inside the transaction');
    $profileNow = (int)$db->fetchOne('SELECT COUNT(*) c FROM associate_profiles WHERE user_id = ?', [$customerId])['c'];
    check($profileNow >= 1, 'associate profile exists inside the transaction');

    // Idempotency: a second call inside the same transaction reports it.
    $again = $service->upgrade($customerId, false);
    check(($again['already_associate'] ?? false) === true, 'second call is already_associate');
} finally {
    $db->rollBack();
}

$roleAfter = (string)$db->fetchOne('SELECT role FROM users WHERE id = ?', [$customerId])['role'];
$profileAfter = (int)$db->fetchOne('SELECT COUNT(*) c FROM associate_profiles WHERE user_id = ?', [$customerId])['c'];
check($roleAfter === $beforeRole, 'rollback restored the role');
check($profileAfter === $beforeProfile, 'rollback restored the associate profile count');

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
