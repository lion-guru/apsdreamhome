<?php
/**
 * Migration: Seed admin sidebar menu items for franchise desk pages.
 * Date: 2026-12-09. Idempotent by (tenant_id, url). Mirrors the Builder
 * Onboarding menu row (section=projects, permission_key=projects.view).
 * Note: sidebar menu is cached (TTL 3600s in SidebarMenuService) — new
 * items may take up to an hour to appear, or until the menu cache flushes.
 */
require_once __DIR__ . '/../../config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$items = [
    ['name' => 'Franchises', 'icon' => 'fas fa-store', 'url' => '/admin/franchises', 'section' => 'projects', 'order_index' => 6, 'permission_key' => 'projects.view'],
    ['name' => 'Franchise Applications', 'icon' => 'fas fa-file-signature', 'url' => '/admin/franchise-applications', 'section' => 'projects', 'order_index' => 7, 'permission_key' => 'projects.view'],
];
$check = $pdo->prepare("SELECT id FROM admin_menu_items WHERE tenant_id = 1 AND url = ? LIMIT 1");
$insert = $pdo->prepare("INSERT INTO admin_menu_items (tenant_id, name, icon, url, parent_id, section, order_index, permission_key, is_active) VALUES (1, ?, ?, ?, NULL, ?, ?, ?, 1)");
foreach ($items as $item) {
    $check->execute([$item['url']]);
    if ($check->fetch()) {
        echo "SKIP {$item['url']} (already seeded)\n";
        continue;
    }
    $insert->execute([$item['name'], $item['icon'], $item['url'], $item['section'], $item['order_index'], $item['permission_key']]);
    echo "INSERTED menu item {$item['name']} ({$item['url']}) id=" . (int)$pdo->lastInsertId() . "\n";
}
echo "Seed franchise menu items completed.\n";
