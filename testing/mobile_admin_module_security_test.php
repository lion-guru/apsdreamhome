<?php
/**
 * Mobile Admin Module Engine - authorization model test (read-only).
 *
 * Proves against the LIVE server (http://localhost/apsdreamhome):
 *   1. no token                      -> 401 on /admin/module/leads
 *   2. customer token                -> 403 on /admin/module/leads and /module-catalog
 *   3. telecaller token              -> 200 on leads, EVERY row assigned_to = own id,
 *                                       pagination.total strictly below the admin total
 *   4. admin token                   -> more lead rows than the telecaller
 *   5. unknown slug -> 404; invalid slug charset -> 400
 *   6. module outside the telecaller catalog -> 403
 *   7. invalid filter value is ignored (200, never 500, result not narrowed)
 *   8. no sensitive column key (password/token/secret/otp/aadhaar/ifsc/bank_account/
 *      pan_number/...) in ANY module's list or detail JSON
 *   9. every action POST with a deliberately invalid value -> 400 (admin) or
 *      400/403 (role without can_edit), NEVER 200
 *
 * Read-only by construction: only GETs plus POSTs that MUST be rejected.
 * Never prints a token or a password.
 *
 * Usage: php testing/mobile_admin_module_security_test.php [--base=http://localhost/apsdreamhome]
 * Credentials: QA_PASSWORD env var, else the standard QA password documented in
 * docs/ai-team/QA_ACCOUNTS.md (never hardcoded here).
 */

$root = dirname(__DIR__);
$base = 'http://localhost/apsdreamhome';
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--base=(.+)$/', $arg, $m)) {
        $base = rtrim($m[1], '/');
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

/** @return array{0:int,1:array<string,mixed>|null} */
function http(string $method, string $url, ?string $token = null, ?array $body = null): array
{
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($token !== null) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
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

// ── Login (batched: one call per identity; the throttle is 5/min) ──────
$tokens = [];
function login(string $email): ?string
{
    global $base, $password, $tokens;
    if (array_key_exists($email, $tokens)) {
        return $tokens[$email];
    }
    [$code, $json] = http('POST', "{$base}/api/v2/mobile/auth/login", null, [
        'email' => $email,
        'password' => $password,
    ]);
    if ($code === 429) {
        // Shared-IP throttle window: wait it out once, then retry.
        echo "  (login throttle hit, waiting 61s)\n";
        sleep(61);
        [$code, $json] = http('POST', "{$base}/api/v2/mobile/auth/login", null, [
            'email' => $email,
            'password' => $password,
        ]);
    }
    $token = $json['data']['token'] ?? $json['token'] ?? null;
    $token = is_string($token) && $token !== '' ? $token : null;
    $tokens[$email] = $token;
    if ($token === null) {
        echo "  LOGIN FAILED (HTTP {$code}) for {$email}\n";
    }
    return $token;
}

$pass = 0;
$fail = 0;
$failures = [];
$check = function (bool $ok, string $label) use (&$pass, &$fail, &$failures): void {
    if ($ok) {
        $pass++;
        echo "PASS {$label}\n";
    } else {
        $fail++;
        $failures[] = $label;
        echo "FAIL {$label}\n";
    }
};

// Login all identities up front (3 logins total, inside the 5/min throttle).
$admin = login('admin@apsdreamhome.com');
$telecaller = login('telecaller@apsdreamhome.com');
$customer = login('customer1@apsdreamhome.com');
$check($admin !== null && $telecaller !== null && $customer !== null, '[0] all three QA identities can log in');

$adminBase = "{$base}/api/v2/mobile/admin";

// ── 1. No token -> 401 ────────────────────────────────────────────────
[$code] = http('GET', "{$adminBase}/module/leads");
$check($code === 401, '[1] no token -> 401 on admin/module/leads');

// ── 2. Customer token -> 403 (not an admin role) ─────────────────────
[$code] = http('GET', "{$adminBase}/module/leads", $customer);
$check($code === 403, '[2a] customer token -> 403 on admin/module/leads');
[$code] = http('GET', "{$adminBase}/module-catalog", $customer);
$check($code === 403, '[2b] customer token -> 403 on admin/module-catalog');

// ── Admin + telecaller lead totals (tests 3/4) ────────────────────────
[$adminCode, $adminList] = http('GET', "{$adminBase}/module/leads?limit=100", $admin);
$adminTotal = (int)($adminList['pagination']['total'] ?? -1);
$adminRows = is_array($adminList['data'] ?? null) ? count($adminList['data']) : 0;

[$telCode, $telList] = http('GET', "{$adminBase}/module/leads?limit=100", $telecaller);
$telTotal = (int)($telList['pagination']['total'] ?? -1);
$telRows = is_array($telList['data'] ?? null) ? $telList['data'] : [];

// ── 3. Telecaller: 200, every row own, total < admin total ────────────
[$profileCode, $profile] = http('GET', "{$base}/api/v2/mobile/user/profile", $telecaller);
$ownId = (int)($profile['data']['id'] ?? 0);
$check($profileCode === 200 && $ownId > 0, '[3a] telecaller profile resolves own user id');

$check($telCode === 200 && ($telList['success'] ?? false) === true, '[3b] telecaller can open admin/module/leads (200)');

$foreign = [];
foreach ($telRows as $row) {
    $assigned = (int)($row['assigned_to'] ?? -1);
    if ($assigned !== $ownId) {
        $foreign[] = $assigned;
    }
}
$check($telRows !== [] && $foreign === [], '[3c] every telecaller lead row has assigned_to = own id ('
    . count($telRows) . ' rows)');
$check($telTotal >= 0 && $adminTotal >= 0 && $telTotal < $adminTotal,
    "[3d] telecaller pagination.total ({$telTotal}) < admin total ({$adminTotal}) - row scope works");

// ── 4. Admin sees more rows than the telecaller ──────────────────────
$check($adminCode === 200 && $adminTotal > $telTotal && $adminRows > count($telRows),
    "[4] admin sees more lead rows ({$adminRows}) than telecaller (" . count($telRows) . ')');

// ── 5. Unknown slug 404 / invalid charset 400 ────────────────────────
[$code] = http('GET', "{$adminBase}/module/definitely-not-a-module", $admin);
$check($code === 404, '[5a] unknown module slug -> 404');
[$code] = http('GET', "{$adminBase}/module/leads_x", $admin);
$check($code === 400, '[5b] invalid slug charset (underscore) -> 400');

// ── 6. Module outside the telecaller catalog -> 403 ─────────────────
[$catCode, $adminCatalog] = http('GET', "{$adminBase}/module-catalog", $admin);
[$telCatCode, $telCatalog] = http('GET', "{$adminBase}/module-catalog", $telecaller);
$adminSlugs = array_values(array_filter(array_map(
    static fn($m) => (string)($m['slug'] ?? ''),
    is_array($adminCatalog['modules'] ?? null) ? $adminCatalog['modules'] : []
)));
$telSlugs = array_values(array_filter(array_map(
    static fn($m) => (string)($m['slug'] ?? ''),
    is_array($telCatalog['modules'] ?? null) ? $telCatalog['modules'] : []
)));
$notForTelecaller = array_values(array_diff($adminSlugs, $telSlugs));
$check($catCode === 200 && $telCatCode === 200 && $adminSlugs !== [] && $notForTelecaller !== [],
    '[6a] telecaller catalog (' . count($telSlugs) . ') is smaller than admin catalog (' . count($adminSlugs) . ')');
if ($notForTelecaller !== []) {
    $forbiddenSlug = $notForTelecaller[0];
    [$code] = http('GET', "{$adminBase}/module/{$forbiddenSlug}", $telecaller);
    $check($code === 403, "[6b] telecaller -> {$forbiddenSlug} (outside catalog) -> 403");
} else {
    $check(false, '[6b] no module outside the telecaller catalog to probe');
}

// ── 7. Invalid filter value is ignored, never a 500 ─────────────────
[$code, $filtered] = http('GET', "{$adminBase}/module/leads?status=__nope__", $admin);
$check($code === 200 && ($filtered['success'] ?? false) === true,
    '[7a] invalid filter value -> 200 (ignored, never 500)');
$check((int)($filtered['pagination']['total'] ?? -1) === $adminTotal,
    '[7b] invalid filter did not narrow the result set (' . $adminTotal . ' rows both times)');

// ── 8. No sensitive column keys in any module's list/detail JSON ─────
$sensitivePattern = '/password|token|secret|otp|aadhaar|ifsc|bank_account|pan_number/i';
$scannedModules = 0;
$scannedRows = 0;
$leaks = [];
$listErrors = [];
$detailErrors = [];
$actionTargets = []; // slug => ['id' => int, 'actions' => [key, ...]]

foreach ($adminSlugs as $slug) {
    [$code, $list] = http('GET', "{$adminBase}/module/{$slug}?limit=2", $admin);
    $scannedModules++;
    if ($code !== 200 || !is_array($list) || ($list['success'] ?? false) !== true) {
        $listErrors[] = "{$slug} (HTTP {$code})";
        continue;
    }
    $rows = is_array($list['data'] ?? null) ? $list['data'] : [];
    foreach ($rows as $row) {
        $scannedRows++;
        foreach (array_keys((array)$row) as $key) {
            if (preg_match($sensitivePattern, (string)$key)) {
                $leaks[] = "{$slug} list key '{$key}'";
            }
        }
    }
    $firstId = (int)($rows[0]['id'] ?? 0);
    if ($firstId > 0) {
        [$dCode, $detail] = http('GET', "{$adminBase}/module/{$slug}/{$firstId}", $admin);
        if ($dCode !== 200 || !is_array($detail) || ($detail['success'] ?? false) !== true) {
            $detailErrors[] = "{$slug}/{$firstId} (HTTP {$dCode})";
        } else {
            $detailRow = is_array($detail['data'] ?? null) ? $detail['data'] : [];
            foreach (array_keys($detailRow) as $key) {
                if (preg_match($sensitivePattern, (string)$key)) {
                    $leaks[] = "{$slug} detail key '{$key}'";
                }
            }
        }
    }
    $actionKeys = [];
    foreach (($list['schema']['actions'] ?? []) as $action) {
        $key = (string)($action['key'] ?? '');
        // Service-backed actions have no value to reject - probing them with
        // an "invalid" value would EXECUTE them. Only update actions are probed.
        if (($action['type'] ?? 'update') !== 'update') {
            continue;
        }
        if ($key !== '') {
            $actionKeys[] = $key;
        }
    }
    if ($actionKeys !== []) {
        $actionTargets[$slug] = ['id' => $firstId > 0 ? $firstId : 1, 'actions' => $actionKeys];
    }
}
$check($scannedModules > 0 && $leaks === [],
    "[8] no sensitive column keys in any list/detail JSON ({$scannedModules} modules, {$scannedRows} list rows)");
foreach (array_slice($leaks, 0, 50) as $leak) {
    echo "       LEAK {$leak}\n";
}
if ($listErrors !== []) {
    echo '  WARN list not 200: ' . implode(', ', $listErrors) . "\n";
}
if ($detailErrors !== []) {
    echo '  WARN detail not 200: ' . implode(', ', array_slice($detailErrors, 0, 10))
        . (count($detailErrors) > 10 ? ' (+' . (count($detailErrors) - 10) . ' more)' : '') . "\n";
}

// ── 9. Action POSTs with an invalid value are always rejected ────────
$actionChecks = 0;
$actionFails = [];
foreach ($actionTargets as $slug => $target) {
    foreach ($target['actions'] as $actionKey) {
        $url = "{$adminBase}/module/{$slug}/{$target['id']}/action/{$actionKey}";
        [$code] = http('POST', $url, $admin, ['value' => '__invalid_option__']);
        $actionChecks++;
        if ($code !== 400) {
            $actionFails[] = "admin {$slug}/{$actionKey} -> HTTP {$code}";
        }
        [$code] = http('POST', $url, $telecaller, ['value' => '__invalid_option__']);
        $actionChecks++;
        if (!in_array($code, [400, 403], true)) {
            $actionFails[] = "telecaller {$slug}/{$actionKey} -> HTTP {$code}";
        }
    }
}
$check($actionChecks > 0 && $actionFails === [],
    "[9] all {$actionChecks} action POSTs with an invalid value rejected (admin 400, no can_edit 403), never 200");
foreach ($actionFails as $actionFail) {
    echo "       {$actionFail}\n";
}

// ── Summary ──────────────────────────────────────────────────────────
echo "\nResult: {$pass} passed, {$fail} failed\n";
if ($fail > 0) {
    fwrite(STDERR, "Failures:\n  - " . implode("\n  - ", $failures) . "\n");
    exit(1);
}
echo "OK - admin module authorization model holds over the live API.\n";
exit(0);
