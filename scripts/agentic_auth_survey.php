<?php
/**
 * APS Agentic Authenticated Survey (read-only, local).
 * Establishes an admin session via /admin/login?test_login=2 (development/testing only),
 * then fetches key admin/customer pages read-only and reports HTTP status, byte size,
 * and error markers. No POST, no DB writes, no mutations.
 *
 * Usage:
 *   php scripts/agentic_auth_survey.php
 *   php scripts/agentic_auth_survey.php --base=http://localhost/apsdreamhome
 *
 * Writes: storage/app/tmp/agentic_auth_survey.json + .txt
 */
$root = dirname(__DIR__);
$tmp = $root . '/storage/app/tmp';
if (!is_dir($tmp)) @mkdir($tmp, 0777, true);

$base = rtrim(getenv('APS_BASE_URL') ?: 'http://localhost/apsdreamhome', '/');
foreach (array_slice($argv ?? [], 1) as $arg) {
    if (preg_match('/^--base=(.+)$/', $arg, $m)) $base = rtrim($m[1], '/');
}

// Read-only GET pages. Most should be reachable by test_login=2 (super_admin seat).
// user_dashboard is probed with an admin session on purpose to confirm role isolation:
// redirect-to-login is EXPECTED, not a torn session.
$pages = [
    '/admin/erp' => ['name' => 'admin_erp', 'expect' => 'admin_ok'],
    '/admin/ai/hub' => ['name' => 'admin_ai_hub', 'expect' => 'admin_ok'],
    '/admin/leads' => ['name' => 'admin_leads', 'expect' => 'admin_ok'],
    '/admin/leads/49985' => ['name' => 'admin_lead_detail', 'expect' => 'admin_ok'],
    '/admin/dashboard/cto' => ['name' => 'admin_cto_dashboard', 'expect' => 'admin_ok'],
    '/admin/dashboard/cfo' => ['name' => 'admin_cfo_dashboard', 'expect' => 'admin_ok'],
    '/admin/dashboard/coo' => ['name' => 'admin_coo_dashboard', 'expect' => 'admin_ok'],
    '/admin/dashboard/cmo' => ['name' => 'admin_cmo_dashboard', 'expect' => 'admin_ok'],
    '/admin/dashboard/hr' => ['name' => 'admin_hr_dashboard', 'expect' => 'admin_ok'],
    '/user/dashboard' => ['name' => 'user_dashboard', 'expect' => 'admin_should_redirect_to_login'],
];

$errorMarkers = [
    '/Fatal error:/i',
    '/Uncaught /i',
    '/SQLSTATE\[/i',
    '/Call to undefined method/i',
];

$cookieJar = $tmp . '/agentic_auth_cookie_jar.txt';
@unlink($cookieJar);

// ---- Step 1: establish session via test_login=2 (dev/testing bypass) ----
$loginUrl = $base . '/admin/login?test_login=2';
$ch = curl_init($loginUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS => 5,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_USERAGENT => 'APS-Agentic-AuthSurvey/1.0',
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => 0,
    CURLOPT_COOKIEJAR => $cookieJar,
    CURLOPT_COOKIEFILE => $cookieJar,
    CURLOPT_HEADER => true,
    CURLOPT_NOBODY => false,
]);
$loginResp = (string)curl_exec($ch);
$loginHttp = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
$loginErr = curl_error($ch);
curl_close($ch);

$sessionEstablished = ($loginErr === '' && $loginHttp === 200);

$results = [];
foreach ($pages as $path => $meta) {
    $name = is_array($meta) ? (string)$meta['name'] : (string)$meta;
    $expect = is_array($meta) ? (string)($meta['expect'] ?? 'admin_ok') : 'admin_ok';
    $url = $base . $path;
    $entry = ['name' => $name, 'url' => $url, 'http_code' => null, 'bytes' => 0,
              'error_markers' => [], 'redirect_to' => null, 'ok' => false, 'expected' => $expect, 'note' => ''];

    if (!$sessionEstablished) {
        $entry['note'] = 'session not established (login fetch failed: ' . $loginHttp . ' ' . $loginErr . ')';
        $results[] = $entry;
        continue;
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_USERAGENT => 'APS-Agentic-AuthSurvey/1.0',
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_COOKIEJAR => $cookieJar,
        CURLOPT_COOKIEFILE => $cookieJar,
        CURLOPT_HEADER => true,
        CURLOPT_NOBODY => false,
    ]);
    $resp = (string)curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $effectiveUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $errNo = curl_errno($ch);
    $errMsg = curl_error($ch);
    curl_close($ch);

    $entry['http_code'] = $httpCode;
    $entry['bytes'] = strlen($resp);
    $entry['curl_error'] = $errMsg;

    // Split header/body
    $headerSize = 0;
    $body = $resp;
    if (($pos = strpos($resp, "\r\n\r\n")) !== false) {
        $headerSize = $pos + 4;
        $body = substr($resp, $pos + 4);
        $header = substr($resp, 0, $pos);
        // detect redirect target
        if (preg_match('/^Location:\s*(.+)$/mi', $header, $m)) {
            $entry['redirect_to'] = trim($m[1]);
        }
    }

    // error marker scan on body
    foreach ($errorMarkers as $marker) {
        if (preg_match($marker, $body, $m)) {
            $entry['error_markers'][] = substr(trim($m[0]), 0, 160);
        }
    }

    // A page is "ok" if HTTP 200, no curl error, no fatal/SQLSTATE markers, and not a login shell
    $isLoginShell = (stripos($body, 'aps-admin-body') === false && stripos($body, 'login') !== false && $httpCode === 200);
    $redirectToLogin = (stripos((string)$effectiveUrl, '/login') !== false) || (stripos((string)($entry['redirect_to'] ?? ''), '/login') !== false);
    $hasMarkers = count($entry['error_markers']) > 0;
    $baseOk = ($errNo === 0 && $httpCode === 200 && !$hasMarkers);

    if ($expect === 'admin_should_redirect_to_login') {
        // Role-isolation check: admin session must NOT access customer dashboard.
        $entry['ok'] = $baseOk && $isLoginShell && $redirectToLogin;
        $entry['note'] .= $entry['ok']
            ? ' expected role-isolation redirect to login (admin session on customer page)'
            : ' UNEXPECTED: admin session was not redirected to login as expected';
    } else {
        $entry['ok'] = $baseOk && !$isLoginShell;
        if ($isLoginShell) $entry['note'] .= ' appears to be login shell (torn session)';
    }

    if ($entry['redirect_to']) $entry['note'] .= ' redirects to ' . $entry['redirect_to'] . '; ';
    if ($effectiveUrl && $effectiveUrl !== $url) $entry['note'] .= ' effective=' . $effectiveUrl . '; ';
    if ($hasMarkers) $entry['note'] .= ' error_markers=' . count($entry['error_markers']);

    $results[] = $entry;
}

// ---- Step 2: customer session check (role-specific, read-only) ----
$customerCookie = $tmp . '/agentic_auth_cookie_customer.txt';
@unlink($customerCookie);
$custLoginUrl = $base . '/admin/login?test_login=7';
$ch = curl_init($custLoginUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5,
    CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_USERAGENT => 'APS-Agentic-AuthSurvey/1.0',
    CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0,
    CURLOPT_COOKIEJAR => $customerCookie, CURLOPT_COOKIEFILE => $customerCookie,
    CURLOPT_HEADER => true, CURLOPT_NOBODY => false,
]);
$custResp = (string)curl_exec($ch);
$custHttp = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
$custErr = curl_error($ch);
curl_close($ch);
$custSession = ($custErr === '' && $custHttp === 200);
$customerPages = [
    '/user/dashboard' => ['name' => 'customer_dashboard', 'expect' => 'customer_ok'],
    '/projects' => ['name' => 'projects_public', 'expect' => 'public_ok'],
    '/properties' => ['name' => 'properties_public', 'expect' => 'public_ok'],
];
foreach ($customerPages as $path => $meta) {
    $name = $meta['name']; $expect = $meta['expect']; $url = $base . $path;
    $entry = ['name' => $name, 'url' => $url, 'http_code' => null, 'bytes' => 0, 'error_markers' => [], 'redirect_to' => null, 'ok' => false, 'expected' => $expect, 'note' => 'customer-session check'];
    if (!$custSession) { $entry['note'] = 'customer session not established (login_http=' . $custHttp . ')'; $results[] = $entry; continue; }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_USERAGENT => 'APS-Agentic-AuthSurvey/1.0',
        CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_COOKIEJAR => $customerCookie, CURLOPT_COOKIEFILE => $customerCookie,
        CURLOPT_HEADER => true, CURLOPT_NOBODY => false,
    ]);
    $resp = (string)curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $effectiveUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL); $errNo = curl_errno($ch); $errMsg = curl_error($ch); curl_close($ch);
    $entry['http_code'] = $httpCode; $entry['bytes'] = strlen($resp); $entry['curl_error'] = $errMsg;
    $body = $resp; if (($pos = strpos($resp, "\r\n\r\n")) !== false) { $header = substr($resp,0,$pos); $body = substr($resp,$pos+4); if (preg_match('/^Location:\s*(.+)$/mi', $header, $m)) $entry['redirect_to'] = trim($m[1]); }
    foreach ($errorMarkers as $marker) { if (preg_match($marker, $body, $m)) $entry['error_markers'][] = substr(trim($m[0]), 0, 160); }
    $isLoginShell = (stripos($body, 'aps-admin-body') === false && stripos($body, 'login') !== false && $httpCode === 200 && stripos((string)$effectiveUrl,'/login') !== false);
    $hasMarkers = count($entry['error_markers']) > 0;
    if ($expect === 'customer_ok') {
        $entry['ok'] = ($errNo === 0 && $httpCode === 200 && !$hasMarkers && !$isLoginShell);
        if ($isLoginShell) $entry['note'] .= '; unexpected redirect to login';
    } else { // public_ok
        $entry['ok'] = ($errNo === 0 && $httpCode === 200 && !$hasMarkers);
    }
    if ($entry['redirect_to']) $entry['note'] .= '; redirects to ' . $entry['redirect_to'];
    if ($effectiveUrl && $effectiveUrl !== $url) $entry['note'] .= '; effective=' . $effectiveUrl;
    if ($hasMarkers) $entry['note'] .= '; error_markers=' . count($entry['error_markers']);
    $results[] = $entry;
}

$ok = count(array_filter($results, fn($r) => $r['ok']));
$report = [
    'at' => date('c'),
    'base' => $base,
    'session_established' => $sessionEstablished,
    'login_http' => $loginHttp,
    'customer_session_established' => $custSession,
    'customer_login_http' => $custHttp,
    'summary' => ['total' => count($results), 'ok' => $ok, 'bad' => count($results) - $ok],
    'results' => $results,
];
file_put_contents($tmp . '/agentic_auth_survey.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
$lines = [];
$lines[] = '# APS Agentic Authenticated Survey ' . date('Y-m-d H:i:s');
$lines[] = 'base=' . $base . ' | session_established=' . ($sessionEstablished ? 'yes' : 'no') . ' (login_http=' . $loginHttp . ')';
$lines[] = 'summary=' . $ok . '/' . count($results) . ' ok';
foreach ($results as $r) {
    $markerTxt = $r['error_markers'] ? ' markers=' . count($r['error_markers']) : '';
    $lines[] = '- [' . ($r['ok'] ? 'OK' : 'BAD') . '] ' . $r['name'] . ' code=' . $r['http_code'] . ' bytes=' . $r['bytes'] . $markerTxt . ($r['redirect_to'] ? ' -> ' . $r['redirect_to'] : '');
}
$txt = implode(PHP_EOL, $lines) . PHP_EOL;
file_put_contents($tmp . '/agentic_auth_survey.txt', $txt);
echo $txt;
exit($ok === count($results) ? 0 : 1);