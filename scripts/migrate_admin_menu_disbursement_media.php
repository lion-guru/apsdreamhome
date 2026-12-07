<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_admin_menu_disbursement_media.php — sidebar entries for the
 * disbursement desk + media bookings (idempotent).
 *
 * Inserts admin_menu_items rows (if the URL is not already present) and
 * copies role permissions from analogous existing items:
 *   - Disbursement Queue/Register  <- Vendor Payments (id 60, financial.view)
 *   - Media Bookings               <- Service Enquiries (id 102, services.view)
 * then clears the sidebar menu cache. Safe to re-run.
 *
 * Usage: php scripts/migrate_admin_menu_disbursement_media.php
 */

require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();

$newItems = [
    ['Disbursement Queue', '/admin/disbursement/queue', 'finance', 'financial.view', 'fas fa-money-check-wave', 101, 60],
    ['Disbursement Register', '/admin/disbursement', 'finance', 'financial.view', 'fas fa-list-ul', 102, 60],
    ['Media Bookings', '/admin/media-bookings', 'services', 'services.view', 'fas fa-camera', 7, 102],
];

foreach ($newItems as [$name, $url, $section, $perm, $icon, $order, $templateId]) {
    $exists = $db->fetchOne("SELECT id FROM admin_menu_items WHERE url = ? LIMIT 1", [$url]);
    if ($exists) {
        echo "SKIP exists $url (id=" . $exists['id'] . ")\n";
        continue;
    }
    $pdo->prepare("INSERT INTO admin_menu_items (tenant_id, name, icon, url, parent_id, section, order_index, permission_key, is_active) VALUES (1, ?, ?, ?, NULL, ?, ?, ?, 1)")
        ->execute([$name, $icon, $url, $section, $order, $perm]);
    $id = (int) $pdo->lastInsertId();
    $perms = $db->fetchAll("SELECT role, can_view, can_create, can_edit, can_delete FROM admin_role_menu_permissions WHERE menu_item_id = ?", [$templateId]) ?: [];
    $stmt = $pdo->prepare("INSERT INTO admin_role_menu_permissions (menu_item_id, role, can_view, can_create, can_edit, can_delete) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($perms as $r) {
        $stmt->execute([$id, $r['role'], $r['can_view'], $r['can_create'], $r['can_edit'], $r['can_delete']]);
    }
    echo "INSERTED $url id=$id perms=" . count($perms) . "\n";
}

(new \App\Services\AdminMenuService())->clearMenuCache();
echo "admin menu disbursement/media entries ready\n";
