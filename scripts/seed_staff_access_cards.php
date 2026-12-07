<?php
/**
 * Seed DB-driven mobile staff access cards (RBAC menu manifest).
 *
 * The employee dashboard manifest is read from staff_access_cards first
 * (role/designation -> cards), falling back to the hardcoded manifest in
 * MobileAdminApiController when the table/rows are absent. Keys are the
 * 26 staff sub-roles from designations.sub_role plus 'BASE' (every staff
 * member). Routes point only at pages that exist in the mobile app.
 *
 * Idempotent: CREATE TABLE IF NOT EXISTS + INSERT ... ON DUPLICATE KEY.
 * Also repairs the seed-data error where the 9 Operations designations
 * were filed under department 4 (Billing & Accounts) leaving
 * department 12 (Operations) empty.
 *
 * Run: php scripts/seed_staff_access_cards.php
 */

require_once __DIR__ . '/../config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getPdo();
$tenantId = 1;

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS staff_access_cards (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT NOT NULL DEFAULT 1,
        sub_role VARCHAR(60) NOT NULL,
        card_key VARCHAR(40) NOT NULL,
        title VARCHAR(80) NOT NULL,
        route VARCHAR(120) NOT NULL,
        icon VARCHAR(60) NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_staff_card (tenant_id, sub_role, card_key),
        KEY idx_staff_card_role (tenant_id, sub_role, is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
echo "staff_access_cards table ready\n";

// ── Repair: Operations designations filed under Billing & Accounts ──
$opsNames = ['Operations Director', 'Operations Manager', 'Admin Executive', 'Office Administrator', 'Vendor Manager', 'Store Keeper', 'Driver', 'Security Guard', 'Peon'];
$placeholders = implode(',', array_fill(0, count($opsNames), '?'));
$stmt = $pdo->prepare("UPDATE designations SET department_id = 12 WHERE tenant_id = ? AND department_id = 4 AND name IN ($placeholders)");
$stmt->execute(array_merge([$tenantId], $opsNames));
echo "Operations designations moved to department 12 (Operations): " . $stmt->rowCount() . " row(s)\n";

// ── Card catalogue: [card_key, title, route, icon] ──
$base = [
    ['attendance', 'Attendance', '/employee/check-in', 'fingerprint', 1],
    ['tasks', 'My Tasks', '/employee/tasks', 'task_alt', 2],
    ['quick_send', 'Quick Send', '/quick-send', 'sms', 3],
    ['ai_assistant', 'AI Assistant', '/ai-agent', 'smart_toy', 4],
    ['support', 'Support Tickets', '/support-tickets', 'support_agent', 5],
    ['leave', 'Leave', '/employee/leave', 'event_available', 6],
    ['reimbursements', 'Reimbursements', '/employee/reimbursements', 'receipt', 7],
];
$teamAttendance = [
    ['team_attendance', 'Team Attendance', '/employee/team-attendance', 'groups', 10],
];
$crm = [
    ['crm', 'Leads & CRM', '/employee/crm', 'groups', 10],
    ['site_visit', 'Book Site Visit', '/book-site-visit', 'directions_car', 11],
    ['templates', 'WhatsApp Templates', '/whatsapp-templates', 'chat', 12],
];
$finance = [
    ['demand', 'Demand Letters', '/demand-letters', 'receipt_long', 10],
    ['emi', 'EMI Schedule', '/emi-schedule', 'calendar_month', 11],
    ['payments', 'Payment History', '/payment-history', 'payments', 12],
    ['bookings', 'My Bookings', '/my-bookings', 'assignment_turned_in', 13],
];
$site = [
    ['colonies', 'Colonies', '/colonies', 'apartment', 10],
    ['health', 'Colony Health', '/colony-health', 'health_and_safety', 11],
    ['site_visit', 'Book Site Visit', '/book-site-visit', 'directions_car', 12],
];
$legal = [
    ['agreements', 'Agreements & E-Sign', '/agreements', 'description', 10],
    ['legal', 'Legal Documents', '/legal-documents', 'gavel', 11],
    ['rera', 'RERA Lookup', '/rera-lookup', 'verified', 12],
];
$marketing = [
    ['templates', 'WhatsApp Templates', '/whatsapp-templates', 'chat', 10],
    ['colonies', 'Colonies', '/colonies', 'apartment', 11],
];
$adminCard = [
    ['admin', 'Admin Panel', '/admin', 'admin_panel_settings', 10],
];
$tools = [
    ['tools', 'Tools Hub', '/tools-hub', 'build', 10],
];
$cs = [
    ['templates', 'WhatsApp Templates', '/whatsapp-templates', 'chat', 10],
    ['bookings', 'My Bookings', '/my-bookings', 'assignment_turned_in', 11],
];

$bySubRole = [
    'BASE' => $base,
    'employee_sales_executive' => $crm,
    'employee_sales_manager' => $crm,
    'employee_telecaller' => $crm,
    'employee_telecalling_lead' => $crm,
    'employee_marketing_executive' => $marketing,
    'employee_marketing_manager' => $marketing,
    'employee_finance_executive' => $finance,
    'employee_finance_manager' => $finance,
    // HR executives: base only (leave included via BASE). HR managers also
    // get the team attendance view (backend geo team endpoint allows them).
    'employee_hr_executive' => [],
    'employee_hr_manager' => $teamAttendance,
    'employee_legal_executive' => $legal,
    'employee_legal_advisor' => $legal,
    'employee_land_executive' => $site,
    'employee_land_manager' => $site,
    'employee_site_engineer' => $site,
    'employee_project_manager' => $site,
    'employee_it_executive' => $tools,
    'employee_it_manager' => $tools,
    'employee_cs_executive' => $cs,
    'employee_cs_manager' => $cs,
    'employee_ops_executive' => array_merge($site, $tools),
    'employee_ops_manager' => array_merge($site, $tools, $teamAttendance),
    'employee_general' => [],
    'director' => array_merge($adminCard, $teamAttendance),
    'admin' => array_merge($adminCard, $teamAttendance),
    'super_admin' => array_merge($adminCard, $teamAttendance),
];

$ins = $pdo->prepare(
    "INSERT INTO staff_access_cards (tenant_id, sub_role, card_key, title, route, icon, sort_order, is_active)
     VALUES (?, ?, ?, ?, ?, ?, ?, 1)
     ON DUPLICATE KEY UPDATE title = VALUES(title), route = VALUES(route), icon = VALUES(icon), sort_order = VALUES(sort_order), is_active = 1"
);

$total = 0;
foreach ($bySubRole as $subRole => $cards) {
    foreach ($cards as [$key, $title, $route, $icon, $sort]) {
        $ins->execute([$tenantId, $subRole, $key, $title, $route, $icon, $sort]);
        $total++;
    }
    echo str_pad($subRole, 32) . count($cards) . " card(s)\n";
}

$count = (int)$pdo->query("SELECT COUNT(*) FROM staff_access_cards WHERE tenant_id = $tenantId")->fetchColumn();
echo "\nSeeded $total card row(s); table now holds $count row(s) for tenant $tenantId.\nDone.\n";
