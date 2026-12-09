<?php
/**
 * Migration: Grant staff dashboard menu access for sales/finance staff seats.
 * Date: 2026-12-09. Idempotent by (tenant_id, role, menu_item_id).
 *
 * Why: sales_team_lead / senior_accountant / accountant had NO rows in
 * admin_role_menu_permissions for the sales/finance dashboard menu items
 * (verified live), so requireAdmin()'s per-route check would bounce them
 * to /admin/dashboard — mapping them to those dashboards without grants
 * would recreate the department_manager redirect loop. Grants added here
 * match their RBAC permission sets (sales.view.team / financial.view).
 */
require_once __DIR__ . '/../../config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$grants = [
    ['sales_team_lead', '/admin/sales-dashboard'],
    ['senior_accountant', '/admin/finance'],
    ['accountant', '/admin/finance'],
];
$findMenu = $pdo->prepare("SELECT id FROM admin_menu_items WHERE tenant_id = 1 AND url = ? LIMIT 1");
$check = $pdo->prepare("SELECT id, can_view FROM admin_role_menu_permissions WHERE tenant_id = 1 AND role = ? AND menu_item_id = ? LIMIT 1");
$insert = $pdo->prepare("INSERT INTO admin_role_menu_permissions (tenant_id, role, menu_item_id, can_view, can_create, can_edit, can_delete) VALUES (1, ?, ?, 1, 0, 0, 0)");
$update = $pdo->prepare("UPDATE admin_role_menu_permissions SET can_view = 1 WHERE id = ?");
foreach ($grants as [$role, $url]) {
    $findMenu->execute([$url]);
    $menu = $findMenu->fetch(PDO::FETCH_ASSOC);
    if (!$menu) {
        echo "MENU NOT FOUND for {$url} - skipped {$role}\n";
        continue;
    }
    $menuId = (int)$menu['id'];
    $check->execute([$role, $menuId]);
    $existing = $check->fetch(PDO::FETCH_ASSOC);
    if ($existing) {
        if ((int)$existing['can_view'] === 1) {
            echo "SKIP {$role} -> {$url} (already granted)\n";
        } else {
            $update->execute([(int)$existing['id']]);
            echo "ENABLED can_view for {$role} -> {$url}\n";
        }
        continue;
    }
    $insert->execute([$role, $menuId]);
    echo "INSERTED grant {$role} -> {$url} (menu {$menuId})\n";
}
echo "Seed staff dashboard grants completed.\n";
