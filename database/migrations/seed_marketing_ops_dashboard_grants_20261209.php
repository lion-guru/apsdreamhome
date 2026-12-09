<?php
/**
 * Migration: Grant marketing/operations dashboard menu access to staff seats.
 * Date: 2026-12-09. Idempotent by (tenant_id, role, menu_item_id); skips
 * quietly when a menu URL has no admin_menu_items row yet (landing still
 * works — RoleBasedDashboard methods do not call requireAdmin — grants
 * only control sidebar visibility + per-route checks elsewhere).
 */
require_once __DIR__ . '/../../config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$grants = [
    ['marketing_manager', '/admin/dashboard/marketing'],
    ['content_writer', '/admin/dashboard/marketing'],
    ['graphic_designer', '/admin/dashboard/marketing'],
    ['operations_director', '/admin/dashboard/operations'],
    ['operations_head', '/admin/dashboard/operations'],
    ['operations_manager', '/admin/dashboard/operations'],
    ['support_lead', '/admin/dashboard/operations'],
];
$findMenu = $pdo->prepare("SELECT id FROM admin_menu_items WHERE tenant_id = 1 AND url = ? LIMIT 1");
$check = $pdo->prepare("SELECT id, can_view FROM admin_role_menu_permissions WHERE tenant_id = 1 AND role = ? AND menu_item_id = ? LIMIT 1");
$insert = $pdo->prepare("INSERT INTO admin_role_menu_permissions (tenant_id, role, menu_item_id, can_view, can_create, can_edit, can_delete) VALUES (1, ?, ?, 1, 0, 0, 0)");
$update = $pdo->prepare("UPDATE admin_role_menu_permissions SET can_view = 1 WHERE id = ?");
foreach ($grants as [$role, $url]) {
    $findMenu->execute([$url]);
    $menu = $findMenu->fetch(PDO::FETCH_ASSOC);
    if (!$menu) {
        echo "MENU NOT FOUND for {$url} - skipped {$role} (landing unaffected)\n";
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
echo "Seed marketing/ops dashboard grants completed.\n";
