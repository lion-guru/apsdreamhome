<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_admin_menu_renovation.php — sidebar entry for Renovation Enquiries (idempotent).
 *
 * Inserts the admin_menu_items row for /admin/renovation (if missing) and
 * copies role permissions from Service Enquiries (services.view template),
 * then clears the sidebar menu cache. Safe to re-run.
 *
 * Usage: php scripts/migrate_admin_menu_renovation.php
 */

require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();

$url = '/admin/renovation';
$exists = $db->fetchOne("SELECT id FROM admin_menu_items WHERE url = ? LIMIT 1", [$url]);
if ($exists) {
    echo "SKIP exists $url (id=" . $exists['id'] . ")\n";
} else {
    $pdo->prepare("INSERT INTO admin_menu_items (tenant_id, name, icon, url, parent_id, section, order_index, permission_key, is_active) VALUES (1, ?, ?, ?, NULL, ?, ?, ?, 1)")
        ->execute(['Renovation Enquiries', 'fas fa-tools', $url, 'services', 8, 'services.view']);
    $id = (int) $pdo->lastInsertId();
    $perms = $db->fetchAll("SELECT role, can_view, can_create, can_edit, can_delete FROM admin_role_menu_permissions WHERE menu_item_id = 102") ?: [];
    $stmt = $pdo->prepare("INSERT INTO admin_role_menu_permissions (menu_item_id, role, can_view, can_create, can_edit, can_delete) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($perms as $r) {
        $stmt->execute([$id, $r['role'], $r['can_view'], $r['can_create'], $r['can_edit'], $r['can_delete']]);
    }
    echo "INSERTED $url id=$id perms=" . count($perms) . "\n";
}

(new \App\Services\AdminMenuService())->clearMenuCache();
echo "admin menu renovation entry ready\n";
