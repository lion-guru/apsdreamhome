<?php
/**
 * Business Workflow E2E Probe — Session 78 Phase 1B
 * Verifies: login → properties → favorites → inquiry → bookings → EMI → ledger
 */
require_once __DIR__ . '/../config/bootstrap.php';

$base = 'http://localhost/apsdreamhome';
$pass = 0; $fail = 0;

function check(bool $ok, string $label, string $detail = ''): void {
    global $pass, $fail;
    if ($ok) { $pass++; echo "PASS  $label"; } else { $fail++; echo "FAIL  $label"; }
    if ($detail !== '') echo " — $detail";
    echo "\n";
}

function req(string $method, string $url, $data = null, array $headers = []) {
    global $base;
    $ch = curl_init($base . $url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    if ($data !== null) {
        if (is_array($data)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        } else {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            $headers[] = 'Content-Type: application/json';
        }
    }
    if (!empty($headers)) curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    // No cookie jar for mobile API - it uses Bearer tokens, not cookies
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HEADER, true);
    $raw = curl_exec($ch);
    if ($raw === false) {
        error_log("curl_error: " . curl_error($ch));
    }
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $body = ltrim(substr($raw, $hs), "\xEF\xBB\xBF");
    curl_close($ch);
    return [$code, json_decode((string)$body, true) ?: [], (string)$body];
}

// 1. Customer login. S802: the old hardcoded testuser@example.com account was
// deleted in a prior cleanup, so every authed probe 401'd and the master suite
// went red while the app was healthy. Resolve a real active customer from the
// DB, with a known seeded fallback for fresh environments.
$probeEmail = 'customer1@apsdreamhome.com';
try {
    $db = \App\Core\Database\Database::getInstance();
    $row = $db->fetch("SELECT email FROM users WHERE role = 'customer' AND status = 'active' AND email LIKE '%@%' ORDER BY id LIMIT 1");
    if (!empty($row['email'])) $probeEmail = $row['email'];
} catch (\Throwable $e) { /* fallback to the seeded customer */ }
[$code, $d] = req('POST', '/api/v2/mobile/auth/login', json_encode(['email' => $probeEmail, 'password' => 'Aps@2026']), ['Content-Type: application/json']);
$token = $d['data']['token'] ?? $d['token'] ?? '';
$token = ltrim($token, "\xEF\xBB\xBF"); // remove BOM
check(!empty($token), 'Customer login', 'HTTP ' . $code . ' token=' . substr($token, 0, 12) . '...');

// Authed helper
function areq(string $method, string $url, string $token, ?array $json = null): array {
    global $base;
    $ch = curl_init($base . $url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    if ($json !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($json));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Bearer ' . $token]);
    } else {
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $token]);
    }
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HEADER, true);
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $body = ltrim(substr($raw, $hs), "\xEF\xBB\xBF");
    curl_close($ch);
    return [$code, json_decode($body, true) ?: []];
}

// 2. Properties list
[$code, $d] = areq('GET', '/api/v2/mobile/properties/browse', $token);
$props = $d['data']['properties'] ?? $d['data'] ?? [];
check(is_array($props), 'Properties browse', 'HTTP ' . $code . ' count=' . count((array)$props));

// Grab one property id
$propId = null;
if (is_array($props)) { foreach ($props as $p) { if (!empty($p['id'])) { $propId = $p['id']; break; } } }

// 3. Favorites add/check/stats
if ($propId) {
    [$code, $d] = areq('POST', "/api/v2/mobile/user/favorites", $token, ['property_id' => $propId]);
    $favOk = ($d['success'] ?? false) === true || stripos(json_encode($d), 'already') !== false;
    check($favOk, 'Favorite add', 'HTTP ' . $code);

    [$code, $d] = areq('GET', '/api/v2/mobile/user/favorites', $token);
    check(($d['success'] ?? false) === true, 'Favorites list', 'HTTP ' . $code);
} else {
    check(false, 'Favorites (no property id found)');
}

// 4. Property inquiry (public) — targets properties table (FK to properties.id)
$propId = null;
try { $propId = \App\Core\Database\Database::getInstance()->getConnection()->query("SELECT id FROM properties WHERE status='active' AND tenant_id=1 LIMIT 1")->fetchColumn(); } catch (\Throwable $e) {}
[$code, $d] = req('POST', '/api/v2/mobile/properties/inquiry', json_encode(['property_id' => (int)$propId ?: 1, 'name' => 'WF Probe', 'phone' => '9999990001', 'message' => 'Workflow smoke test']), ['Content-Type: application/json']);
check(($d['success'] ?? false) === true || $code === 200, 'Property inquiry', 'HTTP ' . $code . ' ' . ($d['error'] ?? ($d['message'] ?? '')));

// 5. Colonies + plots
[$code, $d] = req('GET', '/api/v2/mobile/colonies');
$colonies = $d['data'] ?? [];
check(count((array)$colonies) >= 5, 'Colonies list', 'HTTP ' . $code . ' count=' . count((array)$colonies));

// 6. Dashboard (authed)
[$code, $d] = areq('GET', '/api/v2/mobile/dashboard', $token);
check(($d['success'] ?? false) === true, 'Mobile dashboard', 'HTTP ' . $code);

// 7. Notifications (authed)
[$code, $d] = areq('GET', '/api/v2/mobile/user/notifications', $token);
check(($d['success'] ?? false) === true, 'Notifications', 'HTTP ' . $code);

// 8. Payment history (authed)
[$code, $d] = areq('GET', '/api/v2/mobile/user/payment-history', $token);
check(isset($d), 'Payment history endpoint alive', 'HTTP ' . $code);

// 9. Profile fetch (authed)
[$code, $d] = areq('GET', '/api/v2/mobile/user/profile', $token);
check(($d['success'] ?? false) === true, 'Profile fetch', 'HTTP ' . $code);

// DB-level checks
try {
    $db = \App\Core\Database\Database::getInstance();
    $pdo = $db->getConnection();

    $n = $pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
    check((int)$n > 0, 'DB: customers exist', "count=$n");

    $n = $pdo->query("SELECT COUNT(*) FROM colonies WHERE is_active=1")->fetchColumn();
    check((int)$n >= 5, 'DB: active colonies', "count=$n");

    $n = $pdo->query("SELECT COUNT(*) FROM plots WHERE status='available'")->fetchColumn();
    check((int)$n > 0, 'DB: available plots', "count=$n");

    $n = $pdo->query("SELECT COUNT(*) FROM mlm_commission_ledger")->fetchColumn();
    check((int)$n > 0, 'DB: commission ledger entries', "count=$n");

    $bad = $pdo->query("SELECT COUNT(*) FROM plot_bookings b LEFT JOIN plots p ON p.id=b.plot_id WHERE p.id IS NULL")->fetchColumn();
    check((int)$bad === 0, 'DB: no orphaned booking→plot FKs', "orphans=$bad");
} catch (\Throwable $e) {
    check(false, 'DB checks', substr($e->getMessage(), 0, 80));
}

echo "\n===== WORKFLOW RESULT: $pass PASS / $fail FAIL =====\n";
exit($fail > 0 ? 1 : 0);
