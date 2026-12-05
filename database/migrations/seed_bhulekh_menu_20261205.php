<?php
/**
 * Bhulekh Fetch Desk menu seed (2026-12-05).
 * Idempotent: inserts ONLY when the URL is absent. Safe to re-run.
 * Parent/section/permission copied from the Plot-Gata-Kisan Link item.
 */
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();
$tid = 1;
if (class_exists('\App\Core\Middleware\TenantContext')) {
    $tid = (int)\App\Core\Middleware\TenantContext::getId();
}

$exists = $pdo->query("SELECT id FROM admin_menu_items WHERE url = '/admin/bhulekh' LIMIT 1")->fetchColumn();
if ($exists) {
    echo "SKIP admin_menu_items '{$exists}' /admin/bhulekh (already seeded)\n";
    $menuId = (int)$exists;
} else {
    $parent = $pdo->query(
        "SELECT id, section, permission_key FROM admin_menu_items
         WHERE url IN ('/admin/land-plot-link', '/admin/farmer-acquisitions')
         ORDER BY FIELD(url, '/admin/land-plot-link', '/admin/farmer-acquisitions') LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);
    $parentId = $parent ? (int)$parent['id'] : 20;
    $section = $parent['section'] ?? 'land';
    $pkey = $parent['permission_key'] ?? 'land.acquisitions';
    $newId = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM admin_menu_items")->fetchColumn();
    $st = $pdo->prepare(
        "INSERT INTO admin_menu_items (id, tenant_id, name, icon, url, parent_id, section, order_index, permission_key, is_active)
         VALUES (?, ?, 'Bhulekh Fetch Desk', 'fas fa-landmark', '/admin/bhulekh', ?, ?, 6, ?, 1)"
    );
    $st->execute([$newId, $tid, $parentId, $section, $pkey]);
    echo "SEEDED admin_menu_items#{$newId} (parent {$parentId})\n";
    $menuId = $newId;
}

foreach (['admin', 'super_admin'] as $role) {
    $gst = $pdo->prepare(
        "SELECT id FROM admin_role_menu_permissions WHERE menu_item_id = ? AND role = ? AND tenant_id = ? LIMIT 1"
    );
    $gst->execute([$menuId, $role, $tid]);
    $grant = $gst->fetchColumn();
    if ($grant) {
        echo "SKIP {$role} grant {$menuId} (already seeded)\n";
    } else {
        $st = $pdo->prepare(
            "INSERT INTO admin_role_menu_permissions (tenant_id, role, menu_item_id, can_view, can_create, can_edit, can_delete)
             VALUES (?, ?, ?, 1, 1, 1, 0)"
        );
        $st->execute([$tid, $role, $menuId]);
        echo "SEEDED {$role} grant {$menuId}\n";
    }
}

try {
    if (class_exists('App\Core\Cache')) {
        App\Core\Cache::delete('admin_sidebar_all');
    }
} catch (Throwable $e) {
    /* cache layer optional */
}

echo "Done.\n";
