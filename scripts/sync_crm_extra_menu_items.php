<?php
/**
 * Idempotent helper: ensure admin_menu_items rows exist for CRM record-browser URLs.
 *
 * OWNER-RUN ONLY (DB write). Default is dry-run.
 *
 * Usage:
 *   php scripts/sync_crm_extra_menu_items.php          # dry-run
 *   php scripts/sync_crm_extra_menu_items.php --apply  # insert/update rows
 */
$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';

$apply = in_array('--apply', array_slice($argv, 1), true);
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

echo $apply ? "APPLY mode\n" : "DRY-RUN mode (pass --apply to write)\n";
foreach ($items as $item) {
    $stmt = $pdo->prepare('SELECT id, is_active, name FROM admin_menu_items WHERE url = ? AND tenant_id = ? LIMIT 1');
    $stmt->execute([$item['url'], $tenantId]);
    $existing = $stmt->fetch();

    if ($existing) {
        echo "EXISTS #{$existing['id']} active={$existing['is_active']} {$item['url']}\n";
        if ($apply && ((int)$existing['is_active'] !== 1 || (string)$existing['name'] !== $item['name'])) {
            $upd = $pdo->prepare('UPDATE admin_menu_items SET is_active=1, name=?, icon=?, section=?, order_index=?, updated_at=NOW() WHERE id=?');
            $upd->execute([$item['name'], $item['icon'], $section, $item['order_index'], $existing['id']]);
            echo "  -> updated\n";
        }
        continue;
    }

    echo "MISSING {$item['url']}\n";
    if ($apply) {
        $ins = $pdo->prepare('INSERT INTO admin_menu_items (tenant_id, name, icon, url, parent_id, section, order_index, permission_key, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())');
        $ins->execute([$tenantId, $item['name'], $item['icon'], $item['url'], $parentId, $section, $item['order_index'], $permissionKey]);
        echo "  -> inserted #" . $pdo->lastInsertId() . "\n";
    }
}
echo "Done.\n";
