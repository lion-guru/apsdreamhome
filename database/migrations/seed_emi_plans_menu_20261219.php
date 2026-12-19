<?php
/**
 * Register the EMI Plans desk in the admin menu (2026-12-19)
 *
 * /admin/emi existed as a route but had no admin_menu_items row, so admins had
 * no sidebar entry - the page was only reachable by typing the URL.
 *
 * Idempotent: skips when the URL already exists. Grants upsert on the unique
 * (role, menu_item_id) key so a re-run only refreshes the flags.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

$existing = $pdo->query("SELECT id FROM admin_menu_items WHERE url = '/admin/emi' LIMIT 1")->fetchColumn();
if ($existing) {
    $menuId = (int)$existing;
    echo "menu item /admin/emi already exists (#{$menuId})\n";
} else {
    $stmt = $pdo->prepare(
        "INSERT INTO admin_menu_items
            (tenant_id, name, icon, url, parent_id, section, order_index, permission_key, is_active, created_at, updated_at)
         VALUES (1, 'EMI Plans', 'fas fa-file-invoice-dollar', '/admin/emi', NULL, 'finance', 11, NULL, 1, NOW(), NOW())"
    );
    $stmt->execute();
    $menuId = (int)$pdo->lastInsertId();
    echo "menu item /admin/emi created (#{$menuId})\n";
}

// view follows the EMI Auto-Pay role set; write flags stay with finance roles.
$grants = [
    'super_admin'          => [1, 1, 1, 1],
    'admin'                => [1, 1, 1, 1],
    'cfo'                  => [1, 1, 1, 0],
    'finance_director'     => [1, 1, 1, 0],
    'finance_manager'      => [1, 1, 1, 0],
    'chartered_accountant' => [1, 1, 1, 0],
    'senior_accountant'    => [1, 1, 1, 0],
    'accountant'           => [1, 0, 1, 0],
    'manager'              => [1, 0, 0, 0],
    'ceo'                  => [1, 1, 0, 0],
    'coo'                  => [1, 1, 0, 0],
    'director'             => [1, 0, 0, 0],
];

$stmt = $pdo->prepare(
    "INSERT INTO admin_role_menu_permissions
        (tenant_id, role, menu_item_id, can_view, can_create, can_edit, can_delete)
     VALUES (1, ?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE
        can_view = VALUES(can_view), can_create = VALUES(can_create),
        can_edit = VALUES(can_edit), can_delete = VALUES(can_delete)"
);
foreach ($grants as $role => $flags) {
    $stmt->execute(array_merge([$role, $menuId], $flags));
}
echo "grants seeded/refreshed for " . count($grants) . " roles on menu #{$menuId}\n";
