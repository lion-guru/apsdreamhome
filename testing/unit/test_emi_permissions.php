<?php
/**
 * Unit Tests: EMI desk permissions (EMIController::canDoEmiAction)
 *
 * Tests:
 *  - super_admin and admin always pass
 *  - a role with no /admin/emi grant is denied every action
 *  - the action -> can_* column mapping matches the DB grant
 *  - an unknown action falls back to can_view
 *
 * Run: php testing/unit/test_emi_permissions.php
 */

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

use App\Core\Database\Database;
use App\Http\Controllers\Admin\EMIController;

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

$ctl = new EMIController();
$method = new ReflectionMethod($ctl, 'canDoEmiAction');
$method->setAccessible(true);

$asRole = function (string $role) use ($method, $ctl): array {
    $_SESSION['admin_role'] = $role;
    $_SESSION['role'] = $role;
    $out = [];
    foreach (['create', 'edit', 'delete', 'view', 'unknown'] as $action) {
        $out[$action] = $method->invoke($ctl, $action);
    }
    return $out;
};

section('Always allowed');
foreach (['super_admin', 'admin'] as $role) {
    $r = $asRole($role);
    assert_true($r['create'] && $r['edit'] && $r['delete'], "{$role} has create/edit/delete");
}

section('No grant');
$r = $asRole('content_writer');
assert_true(!$r['create'] && !$r['edit'] && !$r['delete'], 'content_writer denied create/edit/delete');

section('Grant mapping matches the DB flags');
$grant = $pdo->query("
    SELECT rp.can_view, rp.can_create, rp.can_edit, rp.can_delete
      FROM admin_role_menu_permissions rp
      JOIN admin_menu_items mi ON mi.id = rp.menu_item_id
     WHERE rp.role = 'finance_manager' AND mi.url = '/admin/emi'
     LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

if (!$grant) {
    echo "  SKIP - no finance_manager grant for /admin/emi\n";
} else {
    $r = $asRole('finance_manager');
    assert_equals((int)$grant['can_create'] === 1, $r['create'], 'create maps to can_create');
    assert_equals((int)$grant['can_edit'] === 1, $r['edit'], 'edit maps to can_edit');
    assert_equals((int)$grant['can_delete'] === 1, $r['delete'], 'delete maps to can_delete');
    assert_equals((int)$grant['can_view'] === 1, $r['view'], 'view maps to can_view');
    assert_equals($r['view'], $r['unknown'], 'unknown action falls back to can_view');
}

echo "\nRESULT: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
