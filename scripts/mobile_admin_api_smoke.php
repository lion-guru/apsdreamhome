#!/usr/bin/env php
<?php
/**
 * Live E2E smoke for the Admin Module Engine.
 *
 * Logs in through the real mobile API, then for EVERY registry module:
 *   GET  /api/v2/mobile/admin/module/{slug}            (list)
 *   GET  /api/v2/mobile/admin/module/{slug}?search=…   (searchable modules only)
 *   GET  /api/v2/mobile/admin/module/{slug}/{id}       (detail, when rows exist)
 *   POST /api/v2/mobile/admin/module/{slug}/{id}/action/{key}
 *        with a deliberately invalid value -> must be 400 BEFORE any UPDATE.
 *
 * Read-only by construction: only GETs plus one rejected POST per action.
 * Never prints the token or the password.
 *
 * Usage:
 *   php scripts/mobile_admin_api_smoke.php
 *   php scripts/mobile_admin_api_smoke.php --base=http://localhost/apsdreamhome
 *
 * Credentials: --email (default admin@apsdreamhome.com) + QA_PASSWORD env var,
 * or the documented QA password is read from docs/ai-team/QA_ACCOUNTS.md.
 */

$root = dirname(__DIR__);
$options = ['base' => 'http://localhost/apsdreamhome', 'email' => 'admin@apsdreamhome.com'];
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--(base|email)=(.+)$/', $arg, $m)) {
        $options[$m[1]] = $m[2];
    }
}

$password = getenv('QA_PASSWORD') ?: '';
if ($password === '') {
    $qaDoc = (string)@file_get_contents($root . '/docs/ai-team/QA_ACCOUNTS.md');
    if (preg_match('/Standard QA password[^`]*`([^`]+)`/i', $qaDoc, $m)) {
        $password = $m[1];
    }
}
if ($password === '') {
    fwrite(STDERR, "No QA password: set QA_PASSWORD or keep docs/ai-team/QA_ACCOUNTS.md readable.\n");
    exit(2);
}

$base = rtrim($options['base'], '/');

/** @return array{0:int,1:array<string,mixed>|null} */
function http(string $method, string $url, ?string $token = null, ?array $body = null): array
{
    $ch = curl_init($url);
    // X-Testing is the app's dev-only rate-limit bypass (ignored when
    // APP_ENV=production). This harness makes hundreds of read-only probes
    // per run, far past the 120/min api.default window.
    $headers = ['Accept: application/json', 'X-Testing: 1'];
    if ($token !== null) $headers[] = 'Authorization: Bearer ' . $token;
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $json = is_string($raw) ? json_decode($raw, true) : null;
    return [$code, is_array($json) ? $json : null];
}

// ── Login ────────────────────────────────────────────────────────────
[$code, $login] = http('POST', "{$base}/api/v2/mobile/auth/login", null, [
    'email' => $options['email'],
    'password' => $password,
]);
$token = $login['token'] ?? $login['data']['token'] ?? null;
if ($code !== 200 || !is_string($token) || $token === '') {
    fwrite(STDERR, "LOGIN FAILED (HTTP {$code}) for {$options['email']}\n");
    exit(1);
}
echo "Login OK ({$options['email']})\n";

$pass = 0;
$fail = 0;
$failures = [];

$check = function (bool $ok, string $label) use (&$pass, &$fail, &$failures): void {
    if ($ok) {
        $pass++;
    } else {
        $fail++;
        $failures[] = $label;
        echo "  FAIL {$label}\n";
    }
};

// ── Menu + catalog ───────────────────────────────────────────────────
[$code, $menu] = http('GET', "{$base}/api/v2/mobile/admin/menu", $token);
$check($code === 200 && ($menu['success'] ?? false) === true && ($menu['count'] ?? 0) > 0, 'admin/menu');
echo 'Menu entries: ' . ($menu['count'] ?? 0) . "\n";

[$code, $catalog] = http('GET', "{$base}/api/v2/mobile/admin/module-catalog", $token);
$check($code === 200 && ($catalog['success'] ?? false) === true, 'admin/module-catalog');
$modules = $catalog['modules'] ?? [];
echo 'Catalog modules: ' . count($modules) . "\n";

// ── Every module ─────────────────────────────────────────────────────
$schemas = []; // slug => public schema from its list call (export header check)
$leadsRows = 0;
$searchProbes = 0;
foreach ($modules as $module) {
    $slug = (string)($module['slug'] ?? '');
    if ($slug === '') continue;
    [$code, $list] = http('GET', "{$base}/api/v2/mobile/admin/module/{$slug}?limit=5", $token);
    $check($code === 200 && ($list['success'] ?? false) === true, "module {$slug} list");
    if ($code !== 200 || !is_array($list) || ($list['success'] ?? false) !== true) {
        continue;
    }
    $schemas[$slug] = is_array($list['schema'] ?? null) ? $list['schema'] : [];
    $rows = is_array($list['data'] ?? null) ? $list['data'] : [];
    if ($slug === 'leads') {
        $leadsRows = count($rows);
    }
    // Regression net for the search 500 class: every declared searchable key
    // is exercised once with a value that cannot match.
    if ((array)($schemas[$slug]['searchable'] ?? []) !== []) {
        [$sCode, $sRes] = http('GET', "{$base}/api/v2/mobile/admin/module/{$slug}?search=__nomatch__", $token);
        $searchProbes++;
        $matchedRows = is_array($sRes['data'] ?? null) ? count($sRes['data']) : -1;
        $check(
            $sCode === 200 && ($sRes['success'] ?? false) === true && $matchedRows === 0,
            "module {$slug} search __nomatch__ -> 200 with 0 rows"
        );
    }
    if (!$rows) {
        echo "  SKIPPED (no rows) {$slug}\n";
        continue;
    }
    $id = (int)($rows[0]['id'] ?? 0);
    if ($id <= 0) continue;
    [$code, $detail] = http('GET', "{$base}/api/v2/mobile/admin/module/{$slug}/{$id}", $token);
    $check(
        $code === 200 && ($detail['success'] ?? false) === true
        && (int)($detail['data']['id'] ?? 0) === $id,
        "module {$slug} detail #{$id}"
    );
    foreach (($list['schema']['actions'] ?? []) as $action) {
        $key = (string)($action['key'] ?? '');
        if ($key === '') continue;
        // Service-backed actions would EXECUTE on any probe - only update
        // actions are safe to probe with a deliberately invalid value.
        if (($action['type'] ?? 'update') !== 'update') continue;
        // Invalid value: rejected with 400 before UPDATE. A role without
        // can_edit is rejected earlier with 403 - both are correct outcomes.
        [$code, $res] = http(
            'POST',
            "{$base}/api/v2/mobile/admin/module/{$slug}/{$id}/action/{$key}",
            $token,
            ['value' => '__smoke_invalid_option__']
        );
        $check(
            in_array($code, [400, 403], true) && ($res['success'] ?? true) === false,
            "module {$slug} action {$key} rejects invalid value"
        );
    }
}

// Known-populated module: an empty list here means a wrong-table mapping.
$check($leadsRows > 0, "module leads returns at least one row ({$leadsRows})");

// ── Negative: unknown module must be 404, not 200/500 ───────────────
[$code] = http('GET', "{$base}/api/v2/mobile/admin/module/definitely-not-a-module", $token);
$check($code === 404, 'unknown module -> 404');

// ── CSV export: real file, header row = allow-listed columns ────────
$exportHeaders = [];
$ch = curl_init("{$base}/api/v2/mobile/admin/module/leads/export");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Accept: text/csv', 'X-Testing: 1'],
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HEADERFUNCTION => static function ($ch, string $header) use (&$exportHeaders): int {
        $exportHeaders[] = trim($header);
        return strlen($header);
    },
]);
$csv = (string)curl_exec($ch);
$exportCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);
$headerLine = strtok($csv, "\n") ?: '';
// The endpoint prefixes a UTF-8 BOM for Excel; compare the real header cells.
if (str_starts_with($headerLine, "\xEF\xBB\xBF")) {
    $headerLine = substr($headerLine, 3);
}
$exportHeader = $headerLine === '' ? [] : str_getcsv($headerLine);
$expectedHeader = array_values((array)($schemas['leads']['list_columns'] ?? []));
$disposition = '';
foreach ($exportHeaders as $header) {
    if (stripos($header, 'Content-Disposition:') === 0) {
        $disposition = $header;
    }
}
$exportFilename = preg_match('/filename="?([^";]+)"?/i', $disposition, $m) ? $m[1] : '';
$check(
    $exportCode === 200
    && str_contains($contentType, 'text/csv')
    && $expectedHeader !== []
    && $exportHeader === $expectedHeader
    && str_ends_with(strtolower($exportFilename), '.csv'),
    'module leads CSV export (200, text/csv, BOM-stripped header = schema.list_columns, .csv filename "'
        . $exportFilename . '")'
);

echo "\nResult: {$pass} passed, {$fail} failed\n";
if ($fail > 0) {
    fwrite(STDERR, "Failures:\n  - " . implode("\n  - ", $failures) . "\n");
    exit(1);
}
echo "OK - every registry module served a real list/detail over the live API.\n";
