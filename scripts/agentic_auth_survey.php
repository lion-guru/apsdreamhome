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

// Read-only GET pages that should be reachable by test_login=2 (super_admin seat).
$pages = [
    '/admin/erp' => 'admin_erp',
    '/admin/ai/hub' => 'admin_ai_hub',
    '/admin/leads' => 'admin_leads',
    '/admin/leads/49985' => 'admin_lead_detail',
    '/admin/dashboard/cto' => 'admin_cto_dashboard',
    '/admin/dashboard/cfo' => 'admin_cfo_dashboard',
    '/admin/dashboard/coo' => 'admin_coo_dashboard',
    '/admin/dashboard/cmo' => 'admin_cmo_dashboard',
    '/admin/dashboard/hr' => 'admin_hr_dashboard',
    '/user/dashboard' => 'user_dashboard',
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
foreach ($pages as $path => $name) {
    $url = $base . $path;
    $entry = ['name' => $name, 'url' => $url, 'http_code' => null, 'bytes' => 0,
              'error_markers' => [], 'redirect_to' => null, 'ok' => false, 'note' => ''];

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
    $entry['ok'] = ($errNo === 0 && $httpCode === 200 && count($entry['error_markers']) === 0 && !$isLoginShell);
    if ($entry['redirect_to']) $entry['note'] .= ' redirects to ' . $entry['redirect_to'] . '; ';
    if (count($entry['error_markers']) > 0) $entry['note'] .= ' error_markers=' . count($entry['error_markers']);
    if ($isLoginShell) $entry['note'] .= ' appears to be login shell (torn session)';

    $results[] = $entry;
}

$ok = count(array_filter($results, fn($r) => $r['ok']));
$report = [
    'at' => date('c'),
    'base' => $base,
    'session_established' => $sessionEstablished,
    'login_http' => $loginHttp,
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