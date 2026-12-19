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
 *      pan_number/metadata/...) in ANY module's list/detail JSON rows OR its
 *      schema.list_columns / schema.detail_columns allow-lists; every module
 *      list request must succeed and at least one list row must be scanned
 *   9. every action POST with a deliberately invalid value -> 400 for an
 *      identity with can_edit, exactly 403 without can_edit (read from the
 *      role's own module-catalog), NEVER 200
 *  10. per-module search probe (list?search=__nomatch__) -> 200, never 500
 *  11. per-module first filter option probe (list?<filter>=<option>) -> 200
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
    // X-Testing is the app's dev-only rate-limit bypass (ignored when
    // APP_ENV=production). This harness makes hundreds of read-only probes
    // per run, far past the 120/min api.default window.
    $headers = ['Accept: application/json', 'X-Testing: 1'];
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

// ── 8. No sensitive keys in any module's list/detail JSON or schema ──
// Keep in sync with AdminModuleApiController::SENSITIVE_COLUMN_PATTERN.
$sensitivePattern = '/password|passwd|secret|token|otp|api_key|private_key|aadhaar|aadhar|bank_account|bank_ifsc|ifsc|account_number|upi_id|card_number|cvv|two_factor|date_of_birth|(^|_)pan(_|$)|(^|_)dob($|_)|(^|_)metadata$|_data$/i';
$scannedModules = 0;
$scannedRows = 0;
$leaks = [];
$listErrors = [];
$detailErrors = [];
$actionTargets = []; // slug => ['id' => int, 'actions' => [key, ...]]
$firstIds = [];     // slug => first row id seen in its list (0 when empty)
$searchProbes = 0;
$searchFails = [];
$filterProbes = 0;
$filterFails = [];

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
    // The allow-lists the engine advertises must be clean too, not just the
    // row keys that happen to come back today (empty tables hide leaks).
    $schema = is_array($list['schema'] ?? null) ? $list['schema'] : [];
    foreach (['list_columns', 'detail_columns'] as $schemaKey) {
        foreach ((array)($schema[$schemaKey] ?? []) as $key) {
            if (preg_match($sensitivePattern, (string)$key)) {
                $leaks[] = "{$slug} schema.{$schemaKey} '{$key}'";
            }
        }
    }
    // Regression net for the search/filter 500 class: a declared searchable
    // key that no longer exists in the table must fail here, not in the app.
    if ((array)($schema['searchable'] ?? []) !== []) {
        [$sCode, $sRes] = http('GET', "{$adminBase}/module/{$slug}?search=__nomatch__", $admin);
        $searchProbes++;
        if ($sCode !== 200 || ($sRes['success'] ?? false) !== true) {
            $searchFails[] = "{$slug} (HTTP {$sCode})";
        }
    }
    foreach ((array)($schema['filters'] ?? []) as $filterKey => $options) {
        if (!is_array($options) || $options === []) {
            continue;
        }
        $firstOption = (string)array_key_first($options);
        [$fCode, $fRes] = http(
            'GET',
            "{$adminBase}/module/{$slug}?" . http_build_query([(string)$filterKey => $firstOption]),
            $admin
        );
        $filterProbes++;
        if ($fCode !== 200 || ($fRes['success'] ?? false) !== true) {
            $filterFails[] = "{$slug}?{$filterKey}={$firstOption} (HTTP {$fCode})";
        }
    }
    $firstId = (int)($rows[0]['id'] ?? 0);
    $firstIds[$slug] = $firstId;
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
// The list schema only advertises actions to editable roles (today it
// advertises none), so merge the registry's own update actions as targets.
// A hidden action must not silently disable this probe - and only update
// actions are ever targeted (a service action would EXECUTE on any POST).
$registryPath = $root . '/config/admin_modules.php';
$registry = is_file($registryPath) ? (require $registryPath) : [];
$adminSlugSet = array_flip($adminSlugs);
foreach (is_array($registry) ? $registry : [] as $slug => $module) {
    if (!isset($adminSlugSet[$slug])) {
        continue;
    }
    foreach (($module['actions'] ?? []) as $key => $action) {
        if (!is_array($action) || ($action['type'] ?? 'update') !== 'update') {
            continue;
        }
        $firstId = $firstIds[$slug] ?? 0;
        $actionTargets[$slug]['id'] = $firstId > 0 ? $firstId : 1;
        $actionTargets[$slug]['actions'][] = (string)$key;
    }
}
foreach ($actionTargets as $slug => $target) {
    $actionTargets[$slug]['actions'] = array_values(array_unique($target['actions']));
}
// A WARN is not enough: an errored module list or zero scanned rows means the
// leak scan proved nothing, so [8] itself must fail.
$check(
    $scannedModules > 0
    && $scannedRows > 0
    && $listErrors === []
    && $leaks === [],
    "[8] no sensitive keys in any list/detail JSON or schema ({$scannedModules} modules, {$scannedRows} list rows, "
        . count($listErrors) . ' list errors)'
);
foreach (array_slice($leaks, 0, 50) as $leak) {
    echo "       LEAK {$leak}\n";
}
if ($listErrors !== []) {
    echo '  LIST ERRORS: ' . implode(', ', $listErrors) . "\n";
}
if ($detailErrors !== []) {
    echo '  WARN detail not 200: ' . implode(', ', array_slice($detailErrors, 0, 10))
        . (count($detailErrors) > 10 ? ' (+' . (count($detailErrors) - 10) . ' more)' : '') . "\n";
}

$check($searchProbes > 0 && $searchFails === [],
    "[10] search probe (search=__nomatch__) on {$searchProbes} modules with searchable keys -> 200");
foreach ($searchFails as $searchFail) {
    echo "       SEARCH 500 {$searchFail}\n";
}
$check($filterProbes > 0 && $filterFails === [],
    "[11] first filter option probe on {$filterProbes} filters -> 200");
foreach ($filterFails as $filterFail) {
    echo "       FILTER 500 {$filterFail}\n";
}

// ── 9. Action POSTs with an invalid value are always rejected ────────
// can_edit comes from the telecaller's OWN catalog: with edit -> the invalid
// option is a 400; without edit -> exactly 403 (and a module outside the
// catalog is also 403). No "400 or 403" guesswork.
$telCanEdit = [];
foreach (is_array($telCatalog['modules'] ?? null) ? $telCatalog['modules'] : [] as $m) {
    $telCanEdit[(string)($m['slug'] ?? '')] = (bool)($m['can_edit'] ?? false);
}
$actionChecks = 0;
$actionFails = [];
$telBranches = ['can_edit=true' => 0, 'can_edit=false' => 0, 'outside catalog' => 0];
foreach ($actionTargets as $slug => $target) {
    foreach ($target['actions'] as $actionKey) {
        $url = "{$adminBase}/module/{$slug}/{$target['id']}/action/{$actionKey}";
        [$code] = http('POST', $url, $admin, ['value' => '__invalid_option__']);
        $actionChecks++;
        if ($code !== 400) {
            $actionFails[] = "admin {$slug}/{$actionKey} -> HTTP {$code}, expected 400";
        }
        [$code] = http('POST', $url, $telecaller, ['value' => '__invalid_option__']);
        $actionChecks++;
        if (!array_key_exists($slug, $telCanEdit)) {
            $expected = 403;
            $why = 'outside catalog';
        } elseif ($telCanEdit[$slug]) {
            $expected = 400;
            $why = 'can_edit=true';
        } else {
            $expected = 403;
            $why = 'can_edit=false';
        }
        $telBranches[$why]++;
        if ($code !== $expected) {
            $actionFails[] = "telecaller {$slug}/{$actionKey} ({$why}) -> HTTP {$code}, expected {$expected}";
        }
    }
}
$check($actionChecks > 0 && $actionFails === [],
    "[9] all {$actionChecks} action POSTs with an invalid value rejected exactly (admin 400, telecaller per can_edit: "
        . "{$telBranches['can_edit=true']} edit / {$telBranches['can_edit=false']} read-only / "
        . "{$telBranches['outside catalog']} outside catalog), never 200");
foreach ($actionFails as $actionFail) {
    echo "       {$actionFail}\n";
}

// ── 12. Create/edit endpoints: RBAC + rejection before any write ─────
// Only rejected requests are sent - this section never mutates data.
$writeChecks = 0;
$writeFails = [];
[$code, $json] = http('GET', "{$adminBase}/module/faqs/form", $admin);
$writeChecks++;
if ($code !== 200 || ($json['data']['can_create'] ?? false) !== true) {
    $writeFails[] = "admin GET faqs/form -> {$code} (expected 200 + can_create)";
}
[$code] = http('GET', "{$adminBase}/module/faqs/form", $customer);
$writeChecks++;
if ($code !== 403) {
    $writeFails[] = "customer GET faqs/form -> {$code}, expected 403";
}
[$code] = http('POST', "{$adminBase}/module/faqs", $customer, ['fields' => ['question' => 'x', 'answer' => 'y']]);
$writeChecks++;
if ($code !== 403) {
    $writeFails[] = "customer POST faqs -> {$code}, expected 403";
}
// Deliberately invalid payload (missing the required question): even a role
// with can_edit can only get a 400 - it can never write here.
$expectedTelCreate = ($telCanEdit['faqs'] ?? false) ? 400 : 403;
[$code] = http('POST', "{$adminBase}/module/faqs", $telecaller, ['fields' => ['answer' => 'no question']]);
$writeChecks++;
if ($code !== $expectedTelCreate) {
    $writeFails[] = "telecaller POST faqs (invalid payload) -> {$code}, expected exactly {$expectedTelCreate}";
}
[$code, $json] = http('POST', "{$adminBase}/module/faqs", $admin, ['fields' => ['answer' => 'no question']]);
$writeChecks++;
if ($code !== 400 || !isset($json['field_errors']['question'])) {
    $writeFails[] = "admin POST faqs missing question -> {$code}, expected 400 + field_errors.question";
}
[$code] = http('POST', "{$adminBase}/module/faqs", $admin, ['fields' => ['__unknown_field__' => 'x']]);
$writeChecks++;
if ($code !== 400) {
    $writeFails[] = "admin POST faqs unknown-only field -> {$code}, expected 400 (no column injection)";
}
[$code] = http('POST', "{$adminBase}/module/faqs/999999999", $admin, ['fields' => ['question' => 'nope', 'answer' => 'nope']]);
$writeChecks++;
if ($code !== 404) {
    $writeFails[] = "admin POST faqs/999999999 -> {$code}, expected 404";
}
[$code] = http('POST', "{$adminBase}/module/faqs/1", $customer, ['fields' => ['question' => 'nope']]);
$writeChecks++;
if ($code !== 403) {
    $writeFails[] = "customer POST faqs/1 -> {$code}, expected 403";
}
$check($writeChecks > 0 && $writeFails === [],
    "[12] {$writeChecks} create/edit endpoint probes: RBAC enforced and invalid input rejected before any write");
foreach ($writeFails as $writeFail) {
    echo "       WRITE {$writeFail}\n";
}

// ── Summary ──────────────────────────────────────────────────────────
echo "\nResult: {$pass} passed, {$fail} failed\n";
if ($fail > 0) {
    fwrite(STDERR, "Failures:\n  - " . implode("\n  - ", $failures) . "\n");
    exit(1);
}
echo "OK - admin module authorization model holds over the live API.\n";
exit(0);
