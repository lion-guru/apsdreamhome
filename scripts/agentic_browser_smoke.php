<?php
/**
 * APS Agentic Browser Smoke (read-only HTTP probe).
 * No DB writes, no POST, no auth mutation. Saves evidence report.
 */
$root = dirname(__DIR__);
$tmp = $root . '/storage/app/tmp';
if (!is_dir($tmp)) @mkdir($tmp, 0777, true);
$base = rtrim(getenv('APS_BASE_URL') ?: 'http://localhost/apsdreamhome', '/');
$pages = [
    'home' => '/',
    'login' => '/login',
    'admin_login' => '/admin/login',
    'customer_dashboard' => '/customer/dashboard',
    'admin_dashboard' => '/admin/dashboard',
];
$results = [];
foreach ($pages as $name => $path) {
    $url = $base . $path;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HEADER => true,
        CURLOPT_NOBODY => false,
        CURLOPT_USERAGENT => 'APS-Agentic-Smoke/1.0',
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $effective = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $size = strlen((string)$resp);
    curl_close($ch);
    $headerSize = 0;
    $body = (string)$resp;
    if (($pos = strpos($body, "\r\n\r\n")) !== false) { $headerSize = $pos + 4; $body = substr($body, $pos + 4); }
    $title = '';
    if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $body, $m)) $title = trim(preg_replace('/\s+/', ' ', html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    $hasError = (bool)preg_match('/(fatal error|uncaught|sqlstate|exception|stack trace)/i', $body);
    $results[] = [
        'name' => $name,
        'url' => $url,
        'effective_url' => $effective,
        'http_code' => $code,
        'bytes' => strlen($body),
        'title' => substr($title, 0, 120),
        'error_signature' => $hasError,
        'curl_error' => $err,
        'ok' => ($err === '' && $code >= 200 && $code < 400 && !$hasError),
    ];
}
$ok = count(array_filter($results, fn($r) => !empty($r['ok'])));
$report = [
    'at' => date('c'),
    'base' => $base,
    'summary' => ['total' => count($results), 'ok' => $ok, 'bad' => count($results) - $ok],
    'results' => $results,
];
file_put_contents($tmp . '/agentic_browser_smoke.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
$lines = [];
$lines[] = '# APS Agentic Browser Smoke ' . date('Y-m-d H:i:s');
$lines[] = 'base=' . $base;
$lines[] = 'summary=' . $ok . '/' . count($results) . ' ok';
foreach ($results as $r) {
    $lines[] = '- [' . ($r['ok'] ? 'OK' : 'BAD') . '] ' . $r['name'] . ' code=' . $r['http_code'] . ' bytes=' . $r['bytes'] . ' title=' . $r['title'] . ($r['curl_error'] ? ' curl=' . $r['curl_error'] : '') . ($r['error_signature'] ? ' error_signature=yes' : '');
}
$txt = implode(PHP_EOL, $lines) . PHP_EOL;
file_put_contents($tmp . '/agentic_browser_smoke.txt', $txt);
echo $txt;
exit($ok === count($results) ? 0 : 1);
