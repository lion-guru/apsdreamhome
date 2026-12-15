<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_admin_menu_desk_pages.php — sidebar entries for newer admin desks (idempotent).
 *
 * Inserts admin_menu_items rows (if the URL is not already present) copying
 * role permissions from analogous existing items, then clears the sidebar
 * cache. Safe to re-run. Entries:
 *   - Renovation Enquiries  /admin/renovation        (template: Service Enquiries #102)
 *   - Loan Applications     /admin/loan-applications (template: Service Enquiries #102)
 *
 * Usage: php scripts/migrate_admin_menu_desk_pages.php
 */

require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();

$projectsTemplate = $db->fetchOne("SELECT id, permission_key FROM admin_menu_items WHERE section = 'projects' ORDER BY order_index ASC LIMIT 1") ?: null;
$newItems = [
    ['Renovation Enquiries', '/admin/renovation', 'services', 'services.view', 'fas fa-tools', 8, 102],
    ['Loan Applications', '/admin/loan-applications', 'finance', 'financial.view', 'fas fa-file-contract', 103, 102],
];
if ($projectsTemplate) {
    $newItems[] = ['Developers', '/admin/developers', 'projects', (string) $projectsTemplate['permission_key'], 'fas fa-building', 4, (int) $projectsTemplate['id']];
}
$newItems[] = ['Pricing Preview', '/admin/pricing-preview', 'finance', 'financial.view', 'fas fa-tags', 104, 60];
$newItems[] = ['Rental Enquiries', '/admin/rental-enquiries', 'services', 'services.view', 'fas fa-key', 9, 102];
$newItems[] = ['Channel Partners (Portal)', '/admin/cp-partners', 'services', 'services.view', 'fas fa-handshake', 10, 102];
$newItems[] = ['Legal Enquiries', '/admin/legal-enquiries', 'services', 'services.view', 'fas fa-scale-balanced', 11, 102];
$newItems[] = ['Moving Requests', '/admin/moving-requests', 'services', 'services.view', 'fas fa-truck', 12, 102];
$socialTemplate = $db->fetchOne("SELECT id, permission_key, section FROM admin_menu_items WHERE url LIKE '%social-media%' ORDER BY id ASC LIMIT 1") ?: null;
if ($socialTemplate) {
    $newItems[] = ['Social Content Queue', '/admin/social-media/content', (string) $socialTemplate['section'], (string) $socialTemplate['permission_key'], 'fas fa-robot', 14, (int) $socialTemplate['id']];
}
$marketingTemplate = $db->fetchOne("SELECT id, permission_key, section FROM admin_menu_items WHERE url LIKE '%marketing-campaigns%' ORDER BY id ASC LIMIT 1") ?: null;
if ($marketingTemplate) {
    $newItems[] = ['Campaign Optimizer', '/admin/campaign-optimizer', (string) $marketingTemplate['section'], (string) $marketingTemplate['permission_key'], 'fas fa-chart-line', 11, (int) $marketingTemplate['id']];
}
$analyticsTemplate = $db->fetchOne("SELECT id, permission_key, section FROM admin_menu_items WHERE url LIKE '%analytics%' ORDER BY id ASC LIMIT 1") ?: null;
if ($analyticsTemplate) {
    $newItems[] = ['Analytics', '/admin/analytics-v2', (string) $analyticsTemplate['section'], (string) $analyticsTemplate['permission_key'], 'fas fa-chart-pie', 12, (int) $analyticsTemplate['id']];
    $newItems[] = ['Marketing ROI', '/admin/marketing-roi', (string) $analyticsTemplate['section'], (string) $analyticsTemplate['permission_key'], 'fas fa-coins', 13, (int) $analyticsTemplate['id']];
}

$legalTemplate = $db->fetchOne("SELECT id, permission_key, section FROM admin_menu_items WHERE url LIKE '%legal%' ORDER BY id ASC LIMIT 1") ?: null;
// Round-3/4 desks (2026-12-08): templates copied from analogous items.
$newItems[] = ['Insurance Claims', '/admin/insurance-claims', 'services', 'services.view', 'fas fa-file-contract', 15, 102];
$newItems[] = ['Smart Home Requests', '/admin/smart-home-requests', 'services', 'services.view', 'fas fa-microchip', 16, 102];
$newItems[] = ['Lead-to-Cash', '/admin/lead-to-cash', 'finance', 'financial.view', 'fas fa-filter', 105, 60];
$newItems[] = ['Agent Heatmap', '/admin/agent-heatmap', 'finance', 'financial.view', 'fas fa-map-marked-alt', 106, 60];
$newItems[] = ['Sentiment Radar', '/admin/sentiment', 'finance', 'financial.view', 'fas fa-heart-pulse', 107, 60];
$newItems[] = ['Email A/B Testing', '/admin/email-ab-testing', 'finance', 'financial.view', 'fas fa-flask', 108, 60];
$newItems[] = ['Lead Fairness', '/admin/lead-fairness', 'finance', 'financial.view', 'fas fa-scale-balanced', 109, 60];
$newItems[] = ['Commission Preview', '/admin/commission-preview', 'finance', 'financial.view', 'fas fa-eye', 110, 60];
$newItems[] = ['Rental Listings', '/admin/rental-listings', 'services', 'services.view', 'fas fa-house-user', 19, 102];
$newItems[] = ['Code Review Schedule', '/admin/code-review-schedule', 'services', 'services.view', 'fas fa-code', 20, 102];
$newItems[] = ['Executive Briefing', '/admin/executive-briefing', 'services', 'services.view', 'fas fa-briefcase', 21, 102];
$newItems[] = ['Voice Pipeline', '/admin/voice-pipeline', 'services', 'services.view', 'fas fa-microphone', 22, 102];
$newItems[] = ['Image AI Status', '/admin/image-ai', 'services', 'services.view', 'fas fa-image', 23, 102];
if ($projectsTemplate) {
    $newItems[] = ['Builder Listings', '/admin/builder-listings', 'projects', (string) $projectsTemplate['permission_key'], 'fas fa-building', 6, (int) $projectsTemplate['id']];
}
if ($legalTemplate) {
    $newItems[] = ['Document Expiry', '/admin/document-expiry', (string) $legalTemplate['section'], (string) $legalTemplate['permission_key'], 'fas fa-hourglass-half', 17, (int) $legalTemplate['id']];
}
if ($projectsTemplate) {
    $newItems[] = ['Builder Onboarding', '/admin/builder-onboarding', 'projects', (string) $projectsTemplate['permission_key'], 'fas fa-hard-hat', 5, (int) $projectsTemplate['id']];
}
// Sponsor Change Requests (2026-12-15): MLM team-transfer approval desk,
// template All Associates #41 (same mlm.view audience).
$newItems[] = ['Sponsor Change Requests', '/admin/sponsor-change-requests', 'mlm', 'mlm.view', 'fas fa-exchange-alt', 21, 41];
$hrTemplate = $db->fetchOne("SELECT id, permission_key, section FROM admin_menu_items WHERE url LIKE '%hrm%' ORDER BY id ASC LIMIT 1") ?: null;
if ($hrTemplate) {
    $newItems[] = ['Asset Assignments', '/admin/asset-assignments', (string) $hrTemplate['section'], (string) $hrTemplate['permission_key'], 'fas fa-laptop', 18, (int) $hrTemplate['id']];
} else {
    $newItems[] = ['Asset Assignments', '/admin/asset-assignments', 'services', 'services.view', 'fas fa-laptop', 18, 102];
}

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
echo "admin menu desk pages ready\n";
