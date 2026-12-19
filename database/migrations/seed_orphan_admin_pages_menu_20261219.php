<?php
/**
 * Register reachable-but-unlinked admin pages in the admin menu (2026-12-19)
 *
 * These GET routes exist and render real pages, but had no admin_menu_items
 * entry and no link anywhere in the codebase - URL-only pages. Each item is
 * added to its natural section; view grants follow the section's role set,
 * intersected with the roles that actually exist in users.role.
 *
 * Idempotent: skips existing URLs, upserts grants on (role, menu_item_id),
 * and clears the sidebar cache for affected roles at the end.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Cache;
use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

// url => [name, icon, section]
$items = [
    '/admin/ai/insights'               => ['AI Insights', 'fas fa-robot', 'ai_tech'],
    '/admin/ai-dynamic-pricing'        => ['AI Dynamic Pricing', 'fas fa-tags', 'ai_tech'],
    '/admin/ai-nurture-optimizer'      => ['AI Nurture Optimizer', 'fas fa-bullseye', 'ai_tech'],
    '/admin/complaints'               => ['Complaints', 'fas fa-headset', 'crm'],
    '/admin/customer-journey'         => ['Customer Journey', 'fas fa-route', 'crm'],
    '/admin/lead-sla-tracker'         => ['Lead SLA Tracker', 'fas fa-stopwatch', 'crm'],
    '/admin/lead-source-attribution'  => ['Lead Source Attribution', 'fas fa-filter', 'crm'],
    '/admin/site-visit-calendar'      => ['Site Visit Calendar', 'fas fa-calendar-alt', 'sales'],
    '/admin/nurture-campaigns'        => ['Nurture Campaigns', 'fas fa-seedling', 'marketing'],
    '/admin/whatsapp-campaign-manager' => ['WhatsApp Campaign Manager', 'fab fa-whatsapp', 'marketing'],
    '/admin/marketing-spend-ledger'   => ['Marketing Spend Ledger', 'fas fa-coins', 'marketing'],
    '/admin/gst/invoices-list'        => ['GST Invoices', 'fas fa-file-invoice', 'finance'],
    '/admin/mutation-tracker'         => ['Mutation Tracker', 'fas fa-exchange-alt', 'legal'],
    '/admin/legal/ec-tracker'         => ['EC & RERA Tracker', 'fas fa-certificate', 'legal'],
    '/admin/recruitment/jobs'         => ['Recruitment / ATS', 'fas fa-user-tie', 'hrm'],
    '/admin/careers/dashboard'        => ['Careers Dashboard', 'fas fa-briefcase', 'hrm'],
    '/admin/farmers/directory'        => ['Farmer Directory', 'fas fa-tractor', 'operations'],
    '/admin/geo-fence-visits'         => ['GPS Check-In Monitor', 'fas fa-location-dot', 'operations'],
    '/admin/customers/health'         => ['Customer Health Scores', 'fas fa-heart-pulse', 'reports'],
    '/admin/builder-health'           => ['Builder Health', 'fas fa-hard-hat', 'reports'],
    '/admin/society/formation'        => ['Society Formation', 'fas fa-building', 'township_ops'],
    '/admin/security/fraud-alerts'    => ['Fraud Alerts', 'fas fa-shield-alt', 'security'],
    '/admin/audit-log-viewer'         => ['Audit Logs', 'fas fa-clipboard-list', 'security'],
    '/admin/workflow-scheduler'       => ['Agent Tasks & Workflows', 'fas fa-diagram-project', 'system'],
    '/admin/plots/inventory-overview' => ['Plot Inventory Overview', 'fas fa-layer-group', 'colonies'],
];

// Section role sets (intersected with users.role below).
$sectionRoles = [
    'ai_tech'      => ['admin', 'super_admin', 'ceo', 'cfo', 'coo', 'cto', 'it_manager', 'developer', 'senior_developer', 'manager', 'sales_manager'],
    'crm'          => ['admin', 'super_admin', 'sales_manager', 'sales_director', 'team_lead', 'associate_team_lead', 'telecalling_lead', 'telecaller', 'telecalling_executive', 'senior_associate', 'backoffice_staff', 'data_entry_operator', 'support_lead', 'support_executive', 'operations_manager', 'ceo'],
    'sales'        => ['admin', 'super_admin', 'sales_manager', 'sales_director', 'team_lead', 'sales_team_lead', 'associate_team_lead', 'senior_associate', 'senior_agent', 'agent', 'associate', 'ceo'],
    'marketing'    => ['admin', 'super_admin', 'marketing_manager', 'marketing_director', 'cmo', 'sales_manager', 'ceo', 'manager'],
    'finance'      => ['admin', 'super_admin', 'cfo', 'finance_director', 'finance_manager', 'finance_head', 'chartered_accountant', 'senior_accountant', 'accountant', 'ceo', 'director', 'manager'],
    'legal'        => ['admin', 'super_admin', 'legal_head', 'legal_advisor', 'cfo', 'ceo'],
    'hrm'          => ['admin', 'super_admin', 'hr_manager', 'hr_head', 'hr_director', 'chro', 'ceo'],
    'operations'   => ['admin', 'super_admin', 'operations_manager', 'operations_head', 'operations_director', 'land_manager', 'project_manager'],
    'reports'      => ['admin', 'super_admin', 'ceo', 'cfo', 'coo', 'cto', 'director', 'manager'],
    'township_ops' => ['admin', 'super_admin', 'operations_manager', 'operations_head', 'project_manager'],
    'security'     => ['admin', 'super_admin', 'cto', 'it_manager', 'developer', 'senior_developer'],
    'system'       => ['admin', 'super_admin', 'cto', 'it_manager', 'developer', 'senior_developer', 'manager'],
    'colonies'     => ['admin', 'super_admin', 'sales_manager', 'sales_director', 'property_manager', 'operations_manager', 'project_manager', 'construction_director', 'team_lead', 'associate_team_lead'],
];

// Roles that really exist in users.role (ENUM) - never grant a non-existent role.
$colType = (string)$pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch(PDO::FETCH_ASSOC)['Type'];
preg_match_all("/'([^']+)'/", $colType, $em);
$validRoles = array_flip($em[1]);

$insertItem = $pdo->prepare(
    "INSERT INTO admin_menu_items
        (tenant_id, name, icon, url, parent_id, section, order_index, permission_key, is_active, created_at, updated_at)
     VALUES (1, ?, ?, ?, NULL, ?, ?, NULL, 1, NOW(), NOW())"
);
$grant = $pdo->prepare(
    "INSERT INTO admin_role_menu_permissions
        (tenant_id, role, menu_item_id, can_view, can_create, can_edit, can_delete)
     VALUES (1, ?, ?, 1, ?, ?, ?)
     ON DUPLICATE KEY UPDATE can_view = VALUES(can_view),
        can_create = VALUES(can_create), can_edit = VALUES(can_edit), can_delete = VALUES(can_delete)"
);

$created = 0;
$granted = 0;
$affectedRoles = [];
foreach ($items as $url => [$name, $icon, $section]) {
    $existing = $pdo->query("SELECT id FROM admin_menu_items WHERE url = " . $pdo->quote($url) . " LIMIT 1")->fetchColumn();
    if ($existing) {
        $menuId = (int)$existing;
        echo "  [=] {$url} already in menu (#{$menuId})\n";
    } else {
        $max = (int)$pdo->query("SELECT COALESCE(MAX(order_index), 0) FROM admin_menu_items WHERE section = " . $pdo->quote($section))->fetchColumn();
        $insertItem->execute([$name, $icon, $url, $section, $max + 1]);
        $menuId = (int)$pdo->lastInsertId();
        $created++;
        echo "  [+] {$url} -> {$name} ({$section}, #{$menuId})\n";
    }

    foreach ($sectionRoles[$section] as $role) {
        if (!isset($validRoles[$role])) {
            continue;
        }
        $isAdmin = in_array($role, ['admin', 'super_admin'], true);
        $grant->execute([$role, $menuId, $isAdmin ? 1 : 0, $isAdmin ? 1 : 0, $isAdmin ? 1 : 0]);
        $granted++;
        $affectedRoles[$role] = true;
    }
}

// Sidebar cache is role-keyed; drop it so the new items appear immediately.
$cacheKeys = ['admin_sidebar_all'];
foreach (array_keys($affectedRoles) as $role) {
    $cacheKeys[] = 'admin_sidebar_role_' . md5($role);
}
foreach ($cacheKeys as $key) {
    try {
        Cache::delete($key);
    } catch (\Throwable $e) {
        error_log('menu cache clear failed: ' . $e->getMessage());
    }
}

echo "created {$created} menu items, upserted {$granted} grants, cleared " . count($cacheKeys) . " cache keys\n";
