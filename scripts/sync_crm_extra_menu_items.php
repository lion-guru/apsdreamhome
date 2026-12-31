<?php
/**
 * Idempotent helper: ensure admin_menu_items rows exist for CRM record-browser URLs.
 *
 * OWNER-RUN ONLY (DB write). Default is dry-run.
 *
 * Usage:
 *   php scripts/sync_crm_extra_menu_items.php                 # dry-run
 *   php scripts/sync_crm_extra_menu_items.php --apply         # insert/update rows
 *   php scripts/sync_crm_extra_menu_items.php --apply --with-perms --ref-menu-id=175
 */
$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';

$args = array_slice($argv, 1);
$apply = in_array('--apply', $args, true);
$withPerms = in_array('--with-perms', $args, true);
$refMenuId = 175;
foreach ($args as $a) {
    if (str_starts_with($a, '--ref-menu-id=')) {
        $refMenuId = (int)substr($a, strlen('--ref-menu-id='));
    }
}

$config = require $root . '/config/database.php';
$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset'] ?? 'utf8mb4');
$pdo = new PDO($dsn, $config['username'], $config['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$items = [
    ['name' => 'Follow-up Records',      'url' => '/admin/crm/records/crm-followups',          'icon' => 'fas fa-phone-alt',      'order_index' => 121],
    ['name' => 'Follow-up Schedules',    'url' => '/admin/crm/records/crm-followup-schedules', 'icon' => 'fas fa-calendar-check', 'order_index' => 122],
    ['name' => 'CRM Tasks',              'url' => '/admin/crm/records/crm-tasks',               'icon' => 'fas fa-tasks',          'order_index' => 123],
    ['name' => 'Lead Sources',           'url' => '/admin/crm/records/lead-sources',            'icon' => 'fas fa-bullseye',       'order_index' => 124],
    ['name' => 'Lead Activity Timeline', 'url' => '/admin/crm/records/lead-activities',         'icon' => 'fas fa-stream',         'order_index' => 125],
    ['name' => 'Lead Notes',             'url' => '/admin/crm/records/lead-notes',              'icon' => 'fas fa-sticky-note',    'order_index' => 126],
    ['name' => 'Lead Assignment Log',    'url' => '/admin/crm/records/lead-assignment-log',     'icon' => 'fas fa-user-tag',       'order_index' => 127],
    ['name' => 'Call Logs',              'url' => '/admin/crm/records/call-logs',               'icon' => 'fas fa-phone',          'order_index' => 128],
    ['name' => 'Email Logs',             'url' => '/admin/crm/records/email-logs',              'icon' => 'fas fa-envelope-open',  'order_index' => 129],
    ['name' => 'Drip Email Log',         'url' => '/admin/crm/records/drip-email-log',          'icon' => 'fas fa-paper-plane',    'order_index' => 130],
    ['name' => 'SMS Logs',               'url' => '/admin/crm/records/sms-logs',                'icon' => 'fas fa-sms',            'order_index' => 131],
];

$tenantId = 1;
$section = 'crm';
$permissionKey = '';
$parentId = null;

$refPerms = [];
if ($withPerms && $refMenuId > 0) {
    $stmt = $pdo->prepare('SELECT role, can_view, can_create, can_edit, can_delete FROM admin_role_menu_permissions WHERE menu_item_id = ? AND tenant_id = ?');
    $stmt->execute([$refMenuId, $tenantId]);
    $refPerms = $stmt->fetchAll() ?: [];
    echo "Reference perms from menu_item_id={$refMenuId}: " . count($refPerms) . " role rows\n";
}

echo $apply ? "APPLY mode\n" : "DRY-RUN mode (pass --apply to write)\n";
foreach ($items as $item) {
    $stmt = $pdo->prepare('SELECT id, is_active, name FROM admin_menu_items WHERE url = ? AND tenant_id = ? LIMIT 1');
    $stmt->execute([$item['url'], $tenantId]);
    $existing = $stmt->fetch();
    $menuId = 0;

    if ($existing) {
        $menuId = (int)$existing['id'];
        echo "EXISTS #{$menuId} active={$existing['is_active']} {$item['url']}\n";
        if ($apply && ((int)$existing['is_active'] !== 1 || (string)$existing['name'] !== $item['name'])) {
            $upd = $pdo->prepare('UPDATE admin_menu_items SET is_active=1, name=?, icon=?, section=?, order_index=?, updated_at=NOW() WHERE id=?');
            $upd->execute([$item['name'], $item['icon'], $section, $item['order_index'], $menuId]);
            echo "  -> updated\n";
        }
    } else {
        echo "MISSING {$item['url']}\n";
        if ($apply) {
            $ins = $pdo->prepare('INSERT INTO admin_menu_items (tenant_id, name, icon, url, parent_id, section, order_index, permission_key, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())');
            $ins->execute([$tenantId, $item['name'], $item['icon'], $item['url'], $parentId, $section, $item['order_index'], $permissionKey]);
            $menuId = (int)$pdo->lastInsertId();
            echo "  -> inserted #{$menuId}\n";
        }
    }

    if ($withPerms && $menuId > 0 && $refPerms) {
        foreach ($refPerms as $perm) {
            $role = (string)$perm['role'];
            $existsPerm = $pdo->prepare('SELECT id FROM admin_role_menu_permissions WHERE role = ? AND menu_item_id = ? AND tenant_id = ? LIMIT 1');
            $existsPerm->execute([$role, $menuId, $tenantId]);
            $permRow = $existsPerm->fetch();
            if ($permRow) {
                echo "  perm EXISTS role={$role} menu_item_id={$menuId}\n";
                continue;
            }
            echo "  perm MISSING role={$role} menu_item_id={$menuId}\n";
            if ($apply) {
                $insPerm = $pdo->prepare('INSERT INTO admin_role_menu_permissions (tenant_id, role, menu_item_id, can_view, can_create, can_edit, can_delete, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())');
                $insPerm->execute([$tenantId, $role, $menuId, (int)$perm['can_view'], (int)$perm['can_create'], (int)$perm['can_edit'], (int)$perm['can_delete']]);
                echo "    -> inserted\n";
            }
        }
    }
}
echo "Done.\n";
