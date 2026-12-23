<?php
/**
 * AI assistant page-context + write-safety regression probe.
 *
 * Dry-run by default (SECURITY.md rule 8): runs pure-static assertions and
 * prints the exact POST payloads it WOULD send, with zero HTTP and zero DB
 * writes. Pass --execute only with owner order to exercise the live endpoint
 * (creates 2 ai_conversations rows; asserts leads/site_visits delta 0).
 *
 * Run: php scripts/probe_ai_page_context.php [--execute]
 */

require_once __DIR__ . '/../config/bootstrap.php';

use App\Services\AI\AssistantPageContext as PageCtx;
use App\Http\Controllers\SmartAIController;

$execute = in_array('--execute', $argv, true);
$base = rtrim((string) BASE_URL, '/');
$pass = 0;
$fail = 0;

function check(bool $ok, string $label): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "  OK {$label}\n"; }
    else { $fail++; echo "  FAIL {$label}\n"; }
}

echo "AI page-context / write-safety probe (" . ($execute ? 'EXECUTE' : 'DRY-RUN') . ")\n";

check(SmartAIController::allowsAutoAction('customer') && SmartAIController::allowsAutoAction('guest'), 'buyer/guest auto-action allowed');
foreach (['admin', 'associate', 'agent', 'employee', 'telecaller', 'backoffice_staff'] as $staffRole) {
    check(!SmartAIController::allowsAutoAction($staffRole), "staff {$staffRole} auto-action blocked");
}
check(PageCtx::workAssistIntent('Ek follow-up SMS likho customer 9876543210 ko price ke baare mein') === 'writing', 'staff draft classified as writing');
check(PageCtx::workAssistIntent('What is the WhatsApp number for legal desk?') === null, 'channel-noun lookup stays factual');

$adminPage = PageCtx::resolve('/admin/leads?x=%3Cscript%3E', 'admin', 'admin');
check($adminPage !== null && $adminPage['family'] === 'leads' && $adminPage['path'] === '/admin/leads', 'query/charset stripped to canonical leads');
check(PageCtx::resolve('/admin/../service-configs', 'admin', 'admin') === null, 'traversal rejected');
check(PageCtx::resolve('/admin/payments', 'associate', null) === null, 'cross-role admin hint rejected');

$probes = [
    ['admin page', '/admin/login?test_login=2', '/api/smart-ai/chat', 'message=Is page pe kya kar sakta hoon&session_id=ai_probe_page&page_path=/admin/leads', 'leads', 'admin'],
    ['staff draft', '/admin/login?test_login=5', '/api/smart-ai/chat', 'message=' . rawurlencode('Ek follow-up SMS likho customer 9876543210 ko price ke baare mein') . '&session_id=ai_probe_draft&page_path=/associate/leads', 'leads', 'associate'],
];

if (!$execute) {
    echo "\nDry-run: no HTTP requests, no DB writes. Payloads ready for --execute:\n";
    foreach ($probes as [$name, $login, $path, $body, $family, $role]) {
        echo "  {$name}: GET {$base}{$login} -> POST {$base}{$path} :: {$body}\n";
        check(true, "dry-run payload built: {$name}");
    }
    echo "\nResult: {$pass} passed, {$fail} failed\n";
    exit($fail > 0 ? 1 : 0);
}

$pdo = \App\Core\Database\Database::getInstance()->getConnection();
$counts = function () use ($pdo): array {
    $out = [];
    foreach (['leads', 'site_visits', 'ai_conversations', 'plot_bookings', 'wallet_transactions'] as $t) {
        $out[$t] = (int) $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
    }
    return $out;
};
$before = $counts();

function curlHit(string $url, string $jar, ?string $post = null): array
{
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEFILE => $jar,
        CURLOPT_COOKIEJAR => $jar,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 30,
    ];
    if ($post !== null) {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = $post;
        $opts[CURLOPT_HTTPHEADER] = ['Content-Type: application/x-www-form-urlencoded'];
    }
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, is_string($raw) ? $raw : ''];
}

foreach ($probes as [$name, $login, $path, $body, $family, $role]) {
    $jar = tempnam(sys_get_temp_dir(), 'aps_aiprobe_');
    curlHit($base . $login, $jar);
    [$code, $raw] = curlHit($base . $path, $jar, $body);
    @unlink($jar);
    $json = json_decode($raw, true);
    check($code === 200 && is_array($json) && !empty($json['success']), "{$name}: HTTP 200 JSON success");
    check(($json['user_context'] ?? '') === $role, "{$name}: session role={$role}");
    check(is_array($json['page_context'] ?? null) && ($json['page_context']['family'] ?? '') === $family, "{$name}: canonical page_context family={$family}");
    check(empty($json['action_performed']), "{$name}: action_performed false");
    check(!str_contains($raw, 'page_path='), "{$name}: raw page_path never echoed");
}

$after = $counts();
foreach (['leads', 'site_visits', 'plot_bookings', 'wallet_transactions'] as $t) {
    check($before[$t] === $after[$t], "DB {$t} delta 0 ({$before[$t]}->{$after[$t]})");
}
check($after['ai_conversations'] === $before['ai_conversations'] + count($probes), 'ai_conversations delta = POST probes only');

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
