<?php
/**
 * Unit Tests: AssistantPageContext static allowlist resolver
 *
 * Verifies untrusted page_path normalization, role gating, generic fallbacks,
 * and that raw client input never appears in canonical map output.
 *
 * Run: php testing/unit/test_assistant_page_context.php
 */

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

use App\Services\AI\AssistantPageContext as PageCtx;

$pass = 0;
$fail = 0;

function assert_equals($expected, $actual, string $msg): void
{
    global $pass, $fail;
    if ($expected === $actual) { $pass++; echo "  OK $msg\n"; }
    else { $fail++; echo "  FAIL $msg - expected " . var_export($expected, true) . ", got " . var_export($actual, true) . "\n"; }
}

function resolved(string $label, ?string $path, string $role, ?string $adminRole = null): ?array
{
    $r = PageCtx::resolve($path, $role, $adminRole);
    assert_equals(['path', 'family', 'label', 'help', 'tips'], array_keys($r ?? []), "{$label}: canonical shape");
    return $r;
}

$base = rtrim((string)(parse_url(defined('BASE_URL') ? BASE_URL : '', PHP_URL_PATH) ?: ''), '/');

echo "\n-- normalization & sanitization --\n";
assert_equals(null, PageCtx::resolve(null, 'admin', 'admin'), 'null path');
assert_equals(null, PageCtx::resolve('   ', 'admin', 'admin'), 'blank path');
assert_equals('leads', resolved('BASE_URL subpath', $base . '/admin/leads', 'admin', 'admin')['family'], 'BASE_URL subpath stripped');
assert_equals('leads', resolved('backslash + dup slashes', $base . '\\admin\\\\leads//', 'admin', 'admin')['family'], 'backslashes and duplicate slashes');
assert_equals('leads', resolved('query + fragment', '/admin/leads?x=%3Cscript%3E#frag', 'admin', 'admin')['family'], 'query and fragment stripped');
assert_equals(null, PageCtx::resolve('/admin/../service-configs', 'admin', 'admin'), 'dot-dot traversal rejected');
assert_equals(null, PageCtx::resolve('/admin/%2e%2e/service-configs', 'admin', 'admin'), 'encoded dot-dot rejected');
assert_equals(null, PageCtx::resolve('/admin/./leads', 'admin', 'admin'), 'dot segment rejected');
assert_equals(null, PageCtx::resolve('/admin/leads%00', 'admin', 'admin'), 'null byte rejected');
assert_equals(null, PageCtx::resolve('/admin/<script>', 'admin', 'admin'), 'script chars rejected');
assert_equals(null, PageCtx::resolve('/admin/' . str_repeat('a', 200), 'admin', 'admin'), 'over 160 chars rejected');
assert_equals(null, PageCtx::resolve('////', 'admin', 'admin'), 'slashes only -> null for staff');
assert_equals('public_general', resolved('root guest', '/', 'guest')['family'], 'root maps to public_general for guest');
assert_equals(null, PageCtx::resolve('/', 'admin', 'admin'), 'root -> null for admin');

echo "\n-- role gate --\n";
assert_equals('leads', resolved('admin leads', '/admin/leads', 'admin', 'admin')['family'], 'admin leads');
assert_equals('ai', resolved('admin AI hub', '/admin/ai/hub', 'admin', 'admin')['family'], 'admin AI hub');
assert_equals('admin_general', resolved('admin unknown', '/admin/does-not-exist', 'admin', 'admin')['family'], 'admin generic fallback');
assert_equals(null, PageCtx::resolve('/admin/payments', 'associate', null), 'associate cannot resolve admin');
assert_equals(null, PageCtx::resolve('/admin/payments', 'customer', null), 'customer cannot resolve admin');
assert_equals(null, PageCtx::resolve('/admin/payments', 'guest', null), 'guest cannot resolve admin');
assert_equals(null, PageCtx::resolve('/associate/leads', 'admin', 'admin'), 'admin cannot resolve associate');
assert_equals(null, PageCtx::resolve('/dashboard', 'guest', null), 'guest cannot resolve customer portal');
assert_equals('leads', resolved('associate leads', '/associate/leads', 'associate')['family'], 'associate leads');
assert_equals('leads', resolved('agent leads', '/agent/leads', 'agent')['family'], 'agent leads');
assert_equals('ai_coach', resolved('employee ai-coach', '/employee/ai-coach', 'employee')['family'], 'employee ai-coach');
assert_equals('dashboard', resolved('telecaller dashboard', '/telecaller/dashboard', 'telecaller')['family'], 'telecaller dashboard');
assert_equals('bookings', resolved('customer bookings', '/user/bookings', 'customer')['family'], 'customer bookings');
assert_equals('properties', resolved('public properties', '/properties', 'guest')['family'], 'public properties');
assert_equals('properties', resolved('admin on public', '/properties', 'admin', 'admin')['family'], 'known public page for staff');

echo "\n-- canonical values only --\n";
$page = resolved('canonical', '/admin/leads?x=1', 'admin', 'admin');
assert_equals('/admin/leads', $page['path'], 'canonical path');
assert_equals('Lead Management', $page['label'], 'canonical label');
assert_equals(false, strpos(json_encode($page), '?x=1') !== false, 'raw query never in result');
assert_equals(false, strpos(json_encode($page), '..') !== false, 'no traversal in result');

echo "\n-- Work Assist intent classification (pure static) --\n";
assert_equals('writing', PageCtx::workAssistIntent('Ek follow-up SMS likho customer 9876543210 ko price ke baare mein'), 'Hinglish SMS drafting');
assert_equals('writing', PageCtx::workAssistIntent('Draft a polite email reply'), 'English email drafting');
assert_equals('content', PageCtx::workAssistIntent('Write a social caption for this campaign'), 'social caption');
assert_equals('research', PageCtx::workAssistIntent('Summarize the notes from this conversation'), 'summarize');
assert_equals('decision', PageCtx::workAssistIntent('Give me pros and cons plus next steps'), 'decision support');
assert_equals('writing', PageCtx::workAssistIntent('Draft a site visit confirmation SMS'), 'drafting around site-visit keyword is work-assist');
assert_equals(null, PageCtx::workAssistIntent('What is the price of Plot RN-B-010?'), 'plain price fact query is not work-assist');
assert_equals(null, PageCtx::workAssistIntent('Where is the payments page?'), 'navigation query is not work-assist');
assert_equals(null, PageCtx::workAssistIntent('What is the WhatsApp number for legal desk?'), 'channel noun lookup is not drafting');
assert_equals(null, PageCtx::workAssistIntent('Email ID for finance desk?'), 'email ID lookup is not drafting');

echo "\n-- Write-path safety gate (staff cannot auto-create leads/site_visits) --\n";
foreach (['customer', 'guest', 'CUSTOMER', ' guest '] as $allowed) {
    assert_equals(true, \App\Http\Controllers\SmartAIController::allowsAutoAction($allowed), "auto-action allowed: '{$allowed}'");
}
foreach (['admin', 'super_admin', 'associate', 'agent', 'employee', 'telecaller', 'backoffice_staff', 'builder_portal', ''] as $blocked) {
    assert_equals(false, \App\Http\Controllers\SmartAIController::allowsAutoAction($blocked), "auto-action blocked: '{$blocked}'");
}

echo "\n-- Plan coverage (representative required prefixes, all 6 families) --\n";
$coverage = [
    ['/admin/erp', 'admin'], ['/admin/leads', 'admin'], ['/admin/plots/development', 'admin'],
    ['/admin/payments', 'admin'], ['/admin/sales/bookings', 'admin'], ['/admin/reports/receivables-aging', 'admin'],
    ['/admin/gst-invoices', 'admin'], ['/admin/legal-approval', 'admin'], ['/admin/ai/hub', 'admin'],
    ['/admin/ai-morning-brief', 'admin'], ['/admin/scheduled-reports', 'admin'], ['/admin/recurring-journal-entries', 'admin'],
    ['/associate/followups', 'associate'], ['/associate/site-visits/schedule', 'associate'],
    ['/associate/payment-history', 'associate'], ['/associate/leads/bulk-whatsapp', 'associate'],
    ['/agent/bookings', 'agent'], ['/employee/ai-coach', 'employee'], ['/telecaller/dashboard', 'telecaller'],
    ['/user/ai-assistant', 'customer'], ['/wallet/dashboard', 'customer'], ['/properties', 'guest'],
    ['/emi-calculator', 'guest'], ['/franchise-apply', 'guest'],
];
foreach ($coverage as [$p, $role]) {
    assert_equals(true, PageCtx::resolve($p, $role, $role === 'admin' ? 'admin' : null) !== null, "covered: {$p} [{$role}]");
}

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
