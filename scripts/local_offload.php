<?php
/**
 * Local Offload — run every deterministic gate ON THE PC and print a compact
 * digest. Zero API tokens: no model call is made by this script.
 *
 * The AI should run this instead of pasting raw logs / running six separate
 * commands. Read the ~12-line digest and continue reasoning from there.
 *
 * Usage:
 *   php scripts/local_offload.php              # fast default: lint + integrity + schema + log triage
 *   php scripts/local_offload.php --master      # also run the quick master suite (~100s)
 *   php scripts/local_offload.php --phpstan     # also run full PHPStan
 *   php scripts/local_offload.php --full        # full master suite instead of --quick
 *
 * Read-only: no DB writes, no migrations, no commits, no outbound calls.
 */
$root = dirname(__DIR__);
chdir($root);

$withPhpstan = in_array('--phpstan', $argv, true);
$withMaster  = in_array('--master', $argv, true) || in_array('--full', $argv, true);
$fullMaster  = in_array('--full', $argv, true);
$deep        = in_array('--deep', $argv, true);
$start = microtime(true);

/** Run a command, return [exitCode, lines]. */
function runCmd(string $cmd): array
{
    $lines = [];
    $code = 0;
    @exec($cmd . ' 2>&1', $lines, $code);
    return [$code, $lines];
}

/** Pull a short summary out of a verbose runner's output. */
function summary(array $lines, int $max = 3): string
{
    $hits = [];
    foreach ($lines as $l) {
        $l = trim($l);
        if ($l === '') continue;
        if (preg_match('/(PASSED|FAILED|OK\b|No errors|errors?\b|mismatch|known|NEW|PASS\b|FAIL\b|%)/', $l)) {
            $hits[] = $l;
        }
    }
    if (!$hits) return 'no summary line';
    $hits = array_slice($hits, -$max);
    return implode(' | ', array_map(fn($s) => substr(preg_replace('/\s+/', ' ', $s), 0, 150), $hits));
}

$results = [];   // name => 'PASS' | 'FAIL' | 'SKIP'

// ---- 1. Changed PHP files -----------------------------------------------
[$c1, $tracked] = runCmd('git diff --name-only --diff-filter=ACMR HEAD');
[$c2, $untracked] = runCmd('git ls-files --others --exclude-standard');
$changed = array_values(array_unique(array_filter(array_merge($tracked, $untracked),
    fn($f) => str_ends_with(strtolower(trim($f)), '.php'))));
[$c3, $stat] = runCmd('git diff --shortstat HEAD 2>NUL');
$cleanStat = array_values(array_filter($stat, fn($s) => stripos($s, 'warning:') === false));
$shortstat = trim($cleanStat[0] ?? 'n/a');

// ---- 2. Syntax on changed PHP files only --------------------------------
$lintFail = [];
foreach ($changed as $f) {
    [$lc, $lo] = runCmd(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($f));
    if ($lc !== 0) $lintFail[] = basename($f) . ': ' . trim(implode(' ', $lo));
}
$results['LINT'] = $lintFail ? 'FAIL' : 'PASS';

// ---- 3. AGENTS.md integrity + 100 KB cap --------------------------------
[$ac, $ao] = runCmd(escapeshellarg(PHP_BINARY) . ' scripts/verify_agents_log.php');
$agentsLine = trim(implode(' / ', $ao));
$results['AGENTS'] = ($ac === 0 && stripos($agentsLine, 'OK') !== false) ? 'PASS' : 'FAIL';

// ---- 4. PHPStan (opt-in — it is the slowest gate) ------------------------
if ($withPhpstan) {
    [$pc, $po] = runCmd('vendor\\bin\\phpstan.bat analyse --no-progress --error-format=raw');
    $text = implode("\n", $po);
    $ptext = preg_replace('/\x1b\[[0-9;]*m/', '', $text);
    $clean = ($pc === 0 && (stripos($ptext, '[OK] No errors') !== false
        || trim($ptext) === ''
        || (stripos($ptext, 'error') === false)));
    $results['PHPSTAN'] = $clean ? 'PASS' : 'FAIL';
    $phpstanLine = $clean ? '0 errors' . (trim($ptext) === '' ? ' (raw format)' : '') : summary($po, 2);
} else {
    $results['PHPSTAN'] = 'SKIP';
    $phpstanLine = 'skipped (run with --phpstan)';
}

// ---- 5. Master suite (opt-in — ~100s even in --quick) --------------------
if ($withMaster) {
    [$mc, $mo] = runCmd(escapeshellarg(PHP_BINARY) . ' testing/master_test_runner.php' . ($fullMaster ? '' : ' --quick'));
    $results['MASTER'] = ($mc === 0) ? 'PASS' : 'FAIL';
    $masterLine = summary($mo, 2);
} else {
    $results['MASTER'] = 'SKIP';
    $masterLine = 'skipped (run with --master)';
}

// ---- 6. Schema mismatch report ------------------------------------------
[$sc, $so] = runCmd(escapeshellarg(PHP_BINARY) . ' testing/scan_schema_mismatches.php --report');
$stext = implode("\n", $so);
$dbDown = (stripos($stext, 'DB connection failed') !== false || stripos($stext, 'actively refused') !== false);
$results['SCHEMA'] = $dbDown ? 'ENV' : (($sc === 0) ? 'PASS' : 'FAIL');
$schemaLine = $dbDown ? 'MySQL offline — schema gate unavailable (not a code failure)' : summary($so, 2);

// ---- 7. Error-log triage: only crash-class, deduped ----------------------
$logFile = $root . '/logs/php_error.log';
$crashes = [];
$gated = 0;
if (is_file($logFile)) {
    $lines = @file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines) {
        foreach (array_slice($lines, -3000) as $line) {
            if (strpos($line, 'ADMIN-GATE:') !== false) { $gated++; continue; }
            if (!preg_match('/(1054|1146|1265|1364|1052|4025|HY093|Uncaught|Unsupported operand|Fatal error|TypeError)/i', $line)) continue;
            $msg = preg_replace('/^\[[^\]]+\]\s*/', '', $line);
            $msg = preg_replace('/\bdatetime\(' . "'" . '[^' . "'" . ']*' . "'" . '\)\b/', 'datetime(...)', $msg);
            $crashes[substr($msg, 0, 180)] = true;
        }
    }
}
$crashList = array_keys($crashes);
$results['LOG'] = 'PASS'; // informational only — a stale line is not a failed gate
$logLine = $crashList
    ? count($crashList) . ' crash-class signatures (last 3000 lines) | ' . substr(end($crashList), 0, 140)
    : '0 crash-class signatures';
if ($gated) $logLine .= " | $gated expected ADMIN-GATE blocks";

// ---- 8. Infra conflict check (cheap, local, read-only) -------------------
$agentIds = [];
foreach (glob($root . '/.opencode/agents/*.md') ?: [] as $af) {
    $txt = @file_get_contents($af) ?: '';
    $agentIds[] = (preg_match('/^name:\s*(\S+)/m', $txt, $m)) ? $m[1] : basename($af, '.md');
}
$dupAgents = array_values(array_filter(array_count_values($agentIds), fn($n) => $n > 1));
$readJsonc = function (string $path): array {
    if (!is_file($path)) return [];
    $s = @file_get_contents($path) ?: '';
    $s = preg_replace('/\/\*.*?\*\//s', '', $s);
    $s = preg_replace('/(?m)^\s*\/\/.*$/', '', $s);
    $j = json_decode($s, true);
    return is_array($j) ? $j : [];
};
$globalCfg = $readJsonc(rtrim(getenv('USERPROFILE') ?: '', '\\/') . '/.config/opencode/opencode.jsonc');
$projectCfg = $readJsonc($root . '/.opencode/opencode.jsonc');
$allCmdKeys = array_merge(array_keys($globalCfg['commands'] ?? []), array_keys($projectCfg['commands'] ?? []));
$dupCmds = array_values(array_filter(array_count_values($allCmdKeys), fn($n) => $n > 1));
$envShadow = getenv('OPENCODE_API_KEY') ? 'SET (risk)' : 'absent (good)';
$results['CONFLICT'] = ($dupAgents || $dupCmds) ? 'FAIL' : 'PASS';
$infraLine = 'agents=' . count($agentIds) . ' commands=' . count($allCmdKeys)
    . ' dup_agents=' . count($dupAgents) . ' dup_commands=' . count($dupCmds)
    . ' env_shadow=' . $envShadow;

// ---- 9. Deep audit (opt-in: reuse EXISTING read-only scanners) -----------
$deepLines = [];
if ($deep) {
    $scans = [
        'DUP_ROUTES'  => 'scripts/audit_duplicate_routes.php',
        'DEAD_ROUTES' => 'scripts/scan_dead_routes.php',
        'ORPHAN_CTRL' => 'scripts/audit_unreferenced_controllers.php',
        'TODOS'       => 'scripts/scan_todos.php',
        'SECRETS'     => 'scripts/secret_audit.php --quiet',
    ];
    foreach ($scans as $name => $cmd) {
        [$rc, $lo] = runCmd(escapeshellarg(PHP_BINARY) . ' ' . $cmd);
        $text = implode(' ', $lo);
        // Never let a raw credential reach the digest or the model.
        $text = preg_replace('/(oc_sk_|gsk_|sk-or-v1-|sk-mg-v1-|fm_|AQ\.)[A-Za-z0-9_\-]+/', '$1***', $text);
        $text = preg_replace('/\s+/', ' ', trim($text));
        $tail = $text === '' ? 'no output (exit ' . $rc . ')' : substr($text, -220);
        $deepLines[] = $name . '[' . ($rc === 0 ? 'ok' : 'exit' . $rc) . ']: ' . $tail;
    }
}

// ---- Digest --------------------------------------------------------------
$pass = 0; $skipped = 0; $envDown = 0; $count = 0;
foreach ($results as $v) {
    $count++;
    if ($v === 'PASS') $pass++;
    elseif ($v === 'SKIP') $skipped++;
    elseif ($v === 'ENV') $envDown++;
}
$ran = $count - $skipped;
echo "=== LOCAL OFFLOAD DIGEST (PC only, 0 API tokens) ===\n";
echo 'TIME   : ' . date('Y-m-d H:i:s') . ' (' . round(microtime(true) - $start, 1) . "s)\n";
echo 'CHANGED: ' . count($changed) . ' PHP files | ' . $shortstat . "\n";
echo 'LINT   : ' . $results['LINT'] . ($lintFail ? ' | ' . implode(' ; ', array_slice($lintFail, 0, 4)) : ' (' . count($changed) . ' files)') . "\n";
echo 'AGENTS : ' . $results['AGENTS'] . ' | ' . $agentsLine . "\n";
echo 'PHPSTAN: ' . $results['PHPSTAN'] . ' | ' . $phpstanLine . "\n";
echo 'MASTER : ' . $results['MASTER'] . ' | ' . $masterLine . "\n";
echo 'SCHEMA : ' . $results['SCHEMA'] . ' | ' . $schemaLine . "\n";
echo 'LOG    : ' . $logLine . "\n";
echo 'CONFLICT: ' . $results['CONFLICT'] . ' | ' . $infraLine . "\n";
foreach ($deepLines as $dl) { echo 'DEEP   : ' . $dl . "\n"; }
echo "GATES  : $pass/$ran ran PASS ($skipped skipped, $envDown env-down)\n";
echo "=== END DIGEST ===\n";

exit(in_array('FAIL', $results, true) ? 1 : 0);
