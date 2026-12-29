<?php
/**
 * APS agentic development loop - one safe task per run, unattended.
 * Pipeline: preflight gates -> architect plan -> build -> postflight gates
 *           -> keep only allowlisted files, revert everything else on failure.
 *
 * Free/PC-first: all deterministic work runs locally; only the two bounded
 * model calls use OpenCode (account failover is handled by the quota guard).
 *
 * HARD RULES: no commits, no pushes, no DB writes, no migrations, no deploy,
 * no money/SMS/call endpoints. Ready tasks must be risk=low with a file allowlist.
 */
$root = dirname(__DIR__);
chdir($root);
$php = PHP_BINARY;
$model = getenv('AGENTIC_MODEL') ?: 'opencode/deepseek-v4.1-flash-free';
$argvList = isset($argv) && is_array($argv) ? $argv : [];
$dryRun = in_array('--dry-run', $argvList, true);
$tmp = $root . '/storage/app/tmp';
if (!is_dir($tmp)) @mkdir($tmp, 0777, true);
$runsDir = $tmp . '/agentic_runs';
if (!is_dir($runsDir)) @mkdir($runsDir, 0777, true);

$lockPath = $tmp . '/agentic_loop.lock';
$lockFp = @fopen($lockPath, 'c+');
if (!$lockFp || !@flock($lockFp, LOCK_EX | LOCK_NB)) {
    echo "LOCKED - another agentic loop run is in progress\n";
    exit(0);
}
@ftruncate($lockFp, 0);
@fwrite($lockFp, (string)getmypid() . ' ' . date('c') . "\n");

function run(string $cmd, int $timeoutSec = 300): array
{
    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = @proc_open($cmd, $descriptors, $pipes, getcwd());
    if (!is_resource($proc)) {
        return [1, 'PROC_OPEN_FAILED: ' . $cmd];
    }
    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    $out = '';
    $err = '';
    $start = time();
    $timedOut = false;
    while (true) {
        $status = proc_get_status($proc);
        $out .= (string)stream_get_contents($pipes[1]);
        $err .= (string)stream_get_contents($pipes[2]);
        if (!$status['running']) {
            break;
        }
        if ((time() - $start) >= $timeoutSec) {
            $timedOut = true;
            $pid = (int)($status['pid'] ?? 0);
            if (stripos(PHP_OS_FAMILY, 'Windows') !== false && $pid > 0) {
                @exec('taskkill /T /F /PID ' . $pid . ' 2>&1');
            } else {
                @proc_terminate($proc, 9);
            }
            break;
        }
        usleep(200000);
    }
    $out .= (string)stream_get_contents($pipes[1]);
    $err .= (string)stream_get_contents($pipes[2]);
    foreach ($pipes as $p) {
        if (is_resource($p)) @fclose($p);
    }
    $code = proc_close($proc);
    $text = trim($out . ($err !== '' ? "\n" . $err : ''));
    if ($timedOut) {
        $code = 124;
        $text .= "\nTIMEOUT after {$timeoutSec}s: {$cmd}";
    }
    return [$code, $text];
}

function gatesOk(string $text): bool
{
    if (stripos($text, 'CONFLICT: FAIL') !== false) return false;
    if (!preg_match('/GATES\s*:\s*(\d+)\/(\d+)\s+ran PASS/i', $text, $m)) return false;
    $pass = (int)$m[1];
    $ran = (int)$m[2];
    return $ran > 0 && $pass === $ran;
}

function gateSummary(string $text): string
{
    if (preg_match('/GATES\s*:\s*([^\n]+)/i', $text, $m)) return trim($m[1]);
    return 'n/a';
}

function statusLines(string $path): array { return is_file($path) ? file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : []; }

function blockedIds(string $tmp): array
{
    $f = $tmp . '/agentic_blocked_ids.txt';
    if (!is_file($f)) return [];
    $ids = [];
    foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (preg_match('/\b(A\d+)\b/i', $line, $m)) $ids[strtoupper($m[1])] = true;
    }
    return $ids;
}

function noteTaskOutcome(string $tmp, string $taskId, string $result, string $note): void
{
    $taskId = strtoupper(trim($taskId));
    if ($taskId === '') return;
    $f = $tmp . '/agentic_task_history.json';
    $j = is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
    if (!is_array($j)) $j = [];
    $bad = in_array($result, ['blocked', 'ai_unavailable', 'failed', 'blocked_no_allowlist', 'blocked_by_agent', 'preflight_failed', 'aborted'], true);
    $good = in_array($result, ['done'], true);
    $entry = is_array($j[$taskId] ?? null) ? $j[$taskId] : ['bad_streak' => 0, 'last_result' => '', 'last_at' => '', 'reasons' => []];
    if ($good) {
        $entry['bad_streak'] = 0;
        $entry['reasons'] = [];
    } elseif ($bad) {
        $entry['bad_streak'] = (int)($entry['bad_streak'] ?? 0) + 1;
        $reasons = is_array($entry['reasons'] ?? null) ? $entry['reasons'] : [];
        $reasons[] = date('c') . ' ' . $result . ': ' . substr($note, 0, 120);
        $entry['reasons'] = array_slice($reasons, -5);
    }
    // skipped_dirty_allowlist is neutral (parallel churn) - no streak change
    $entry['last_result'] = $result;
    $entry['last_at'] = date('c');
    $j[$taskId] = $entry;
    @file_put_contents($f, json_encode($j, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    if (($entry['bad_streak'] ?? 0) >= 3) {
        $bf = $tmp . '/agentic_blocked_ids.txt';
        $existing = is_file($bf) ? (string)file_get_contents($bf) : "# Agentic blocked task IDs (one per line)\n";
        if (!preg_match('/\b' . preg_quote($taskId, '/') . '\b/i', $existing)) {
            $line = $taskId . '  # auto-blocked after ' . $entry['bad_streak'] . ' bad runs; last=' . $result . ' (' . date('Y-m-d H:i:s') . ')';
            @file_put_contents($bf, rtrim($existing) . "\n" . $line . "\n");
            echo "AUTO_BLOCKED {$taskId} after {$entry['bad_streak']} bad runs\n";
        }
    }
}

function isOwnerGatedTitle(string $title): bool
{
    $t = strtolower($title);
    $needles = [
        'play console', 'upload to play', 'aab upload', 'owner console', 'owner-console',
        'deploy to production', 'production deploy', 'live dialing', 'twilio credential',
        'run --execute', 'owner sign-off', 'real deploy', 'windows service', 'task scheduler verification',
    ];
    foreach ($needles as $n) {
        if (strpos($t, $n) !== false) return true;
    }
    return false;
}

function pickTaskFromFile(string $backlog, array $blocked): ?array
{
    foreach (statusLines($backlog) as $line) {
        if (!preg_match('/^\|\s*(A\d+)\s*\|([^|]*)\|\s*(\w+)\s*\|([^|]*)\|\s*(\w+)\s*\|/', $line, $m)) continue;
        $id = strtoupper(trim($m[1]));
        $title = trim($m[2]);
        if (isset($blocked[$id])) continue;
        if (strtolower(trim($m[5])) !== 'ready' || strtolower(trim($m[3])) !== 'low') continue;
        if (isOwnerGatedTitle($title)) {
            echo "SKIP_OWNER_GATED {$id}\n";
            updateBacklogStatus($backlog, $line, 'blocked');
            continue;
        }
        $files = array_values(array_filter(array_map('trim', explode(',', trim($m[4]))), fn($v) => $v !== ''));
        return [
            'id' => trim($m[1]),
            'title' => $title,
            'files' => $files,
            'line' => $line,
            'source' => $backlog,
        ];
    }
    return null;
}

function pickTask(array $backlogs, array $blocked): ?array
{
    foreach ($backlogs as $backlog) {
        if (!is_file($backlog)) continue;
        $task = pickTaskFromFile($backlog, $blocked);
        if ($task) return $task;
    }
    return null;
}

function pathAllowed(string $path, array $allow): bool
{
    foreach ($allow as $f) {
        if ($path === $f || fnmatch($f, $path)) return true;
    }
    return false;
}

function writeArtifact(string $dir, string $name, string $content): void
{
    @file_put_contents($dir . '/' . $name, $content);
}

function heartbeat(string $tmp, string $stage, string $task = '', array $extra = []): void
{
    $payload = array_merge([
        'at' => date('c'),
        'stage' => $stage,
        'task' => $task,
        'pid' => getmypid(),
    ], $extra);
    @file_put_contents($tmp . '/agentic_heartbeat.json', json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function updateBacklogStatus(string $backlog, string $line, string $status): void
{
    $text = @file_get_contents($backlog);
    if ($text === false || $line === '' || strpos($text, $line) === false) return;
    $new = preg_replace('/\|\s*ready\s*\|/', '| ' . $status . ' |', $line, 1);
    if (!is_string($new) || $new === $line) return;
    @file_put_contents($backlog, str_replace($line, $new, $text));
}

function appendLog(string $log, string $taskId, string $result, string $gates, int $changed, string $note): void
{
    $line = '| ' . date('Y-m-d H:i:s') . " | {$taskId} | {$result} | {$gates} | {$changed} | {$note} |\n";
    @file_put_contents($log, $line, FILE_APPEND);
}

$runId = date('Ymd_His');
$runDir = $runsDir . '/' . $runId . '_pending';
@mkdir($runDir, 0777, true);
$summary = [
    'run_id' => $runId,
    'started_at' => date('c'),
    'model' => $model,
    'dry_run' => $dryRun,
    'result' => 'unknown',
];
$__agenticFinal = false;
register_shutdown_function(function () use (&$__agenticFinal, &$summary, &$runDir, $tmp) {
    if ($__agenticFinal) return;
    $err = error_get_last();
    $fatal = $err && in_array($err['type'] ?? 0, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true);
    if (($summary['result'] ?? 'unknown') === 'unknown' || $fatal) {
        $summary['result'] = 'aborted';
        $summary['finished_at'] = $summary['finished_at'] ?? date('c');
        $summary['note'] = $summary['note'] ?? 'abnormal exit/shutdown before final summary';
        if ($fatal) $summary['fatal_error'] = ($err['message'] ?? '') . ' @' . ($err['file'] ?? '') . ':' . ($err['line'] ?? 0);
        if (is_dir($runDir)) {
            @file_put_contents($runDir . '/summary.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }
        $__agenticFinal = true;
        writeLatest($tmp, $summary);
    }
});
heartbeat($tmp, 'start', '', ['run_id' => $runId, 'run_dir' => $runDir]);

function writeLatest(string $tmp, array $summary): void
{
    $summary['latest_written_at'] = date('c');
    @file_put_contents($tmp . '/agentic_latest.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $line = ($summary['finished_at'] ?? $summary['started_at'] ?? date('c'))
        . ' | ' . ($summary['task'] ?? 'no_task')
        . ' | ' . ($summary['result'] ?? 'unknown')
        . ' | gates=' . ($summary['gates_post'] ?? $summary['gates_pre'] ?? 'n/a')
        . ' | dry_run=' . (!empty($summary['dry_run']) ? 'yes' : 'no')
        . ' | note=' . substr((string)($summary['note'] ?? ''), 0, 180);
    @file_put_contents($tmp . '/agentic_latest.txt', $line . "\n");

    $taskId = (string)($summary['task'] ?? '');
    $result = (string)($summary['result'] ?? '');
    if ($taskId !== '' && $result !== '' && $result !== 'unknown') {
        noteTaskOutcome($tmp, $taskId, $result, (string)($summary['note'] ?? ''));
    }
}

$backlog = $root . '/docs/ai-team/BACKLOG.md';
$fuelBacklog = $root . '/docs/ai-team/BACKLOG_FUEL.md';
$log = $root . '/docs/ai-team/AUTONOMOUS_LOG.md';
$blocked = blockedIds($tmp);

// ---- 1. Pick one ready, low-risk task -----------------------------------
$task = pickTask([$backlog, $fuelBacklog], $blocked);
if (!$task) {
    echo "NO_READY_TASK - asking the coordinator to propose one...\n";
    heartbeat($tmp, 'coordinator_start', '', ['run_dir' => $runDir, 'model' => $model]);
    $cbrief = "No ready low-risk task exists. Read docs/ai-team/BACKLOG.md, AUTONOMOUS_LOG.md, "
        . "SYSTEM_MAP.md and DOC_STATUS.md. Add AT MOST TWO new low-risk rows with a tight file allowlist. "
        . "Never touch app code, money, DB, deploy, legal approval or another scheduler. If nothing is genuinely useful, add nothing.";
    $cf = $tmp . '/agentic_coordinator.txt';
    file_put_contents($cf, $cbrief);
    [$cc, $coordOut] = run('opencode run --archived --agent coordinator --model ' . escapeshellarg($model)
        . ' -f ' . escapeshellarg($cf) . ' "Propose the next safe task(s) now."', 600);
    writeArtifact($runDir, 'coordinator.txt', $coordOut);
    heartbeat($tmp, 'coordinator_done', '', ['run_dir' => $runDir, 'bytes' => strlen($coordOut)]);
    $task = pickTask([$backlog, $fuelBacklog], $blocked);
    if (!$task) {
        echo "COORDINATOR_FOUND_NOTHING\n";
        $summary['result'] = 'no_ready_task';
        $summary['finished_at'] = date('c');
        $summary['note'] = 'no ready low-risk task after coordinator pass';
        writeArtifact($runDir, 'summary.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $__agenticFinal = true;
        writeLatest($tmp, $summary);
        @rename($runDir, $runsDir . '/' . $runId . '_no_task');
        exit(0);
    }
}

if (!$task['files']) {
    echo "TASK_HAS_NO_ALLOWLIST\n";
    $summary['result'] = 'blocked_no_allowlist';
    $summary['task'] = $task['id'] ?? null;
    $summary['finished_at'] = date('c');
    $summary['note'] = 'task has no allowlist';
    writeArtifact($runDir, 'summary.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $__agenticFinal = true;
    writeLatest($tmp, $summary);
    exit(1);
}

$runDirTask = $runsDir . '/' . $runId . '_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $task['id']);
@rename($runDir, $runDirTask);
$runDir = $runDirTask;
$summary['task'] = $task['id'];
$summary['title'] = $task['title'];
$summary['allowlist'] = $task['files'];
heartbeat($tmp, 'task_picked', $task['id'], ['run_dir' => $runDir]);
echo "TASK {$task['id']}: {$task['title']}\n";

// ---- 1b. Local precondition (save model tokens) -------------------------
$precondPaths = [];
if (preg_match_all('/git\s+status\s+--porcelain\s+--\s+([^\n;|`]+)/i', (string)$task['title'], $pm)) {
    foreach ($pm[1] as $chunk) {
        foreach (preg_split('/\s+/', trim($chunk)) ?: [] as $p) {
            $p = trim($p, " \t\n\r\0\x0B\"'");
            if ($p !== '' && !str_starts_with($p, '-')) $precondPaths[] = $p;
        }
    }
}
$precondPaths = array_values(array_unique($precondPaths));
if ($precondPaths) {
    $cmd = 'git status --porcelain -- ' . implode(' ', array_map('escapeshellarg', $precondPaths));
    [$sc, $sout] = run($cmd, 60);
    $soutTrim = trim($sout);
    writeArtifact($runDir, 'precondition_git_status.txt', $cmd . "\n\n" . $sout);
    if ($soutTrim !== '') {
        echo "SKIP - precondition dirty: " . $soutTrim . "\n";
        $summary['result'] = 'skipped_precondition_dirty';
        $summary['finished_at'] = date('c');
        $summary['note'] = 'precondition dirty before model: ' . substr(str_replace(["\r","\n"], ' ', $soutTrim), 0, 180);
        appendLog($log, $task['id'], 'skipped', 'precondition', 0, $summary['note']);
        updateBacklogStatus($task['source'] ?? $backlog, $task['line'], 'skipped');
        writeArtifact($runDir, 'summary.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $__agenticFinal = true;
        writeLatest($tmp, $summary);
        exit(0);
    }
    echo "PRECONDITION OK (allowlist clean)\n";
}

// ---- 2. Preflight --------------------------------------------------------
[$pc, $pre] = run(escapeshellarg($php) . ' scripts/local_offload.php', 300);
writeArtifact($runDir, 'preflight.txt', $pre);
if (!gatesOk($pre)) {
    echo "PREFAIL - gates red, no work started\n" . substr($pre, -800) . "\n";
    heartbeat($tmp, 'preflight_failed', $task['id'], ['gates' => gateSummary($pre)]);
    $summary['result'] = 'preflight_failed';
    $summary['gates_pre'] = gateSummary($pre);
    $summary['finished_at'] = date('c');
    $summary['note'] = 'preflight gates red';
    appendLog($log, $task['id'], 'failed', gateSummary($pre), 0, 'preflight gates red');
    writeArtifact($runDir, 'summary.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $__agenticFinal = true;
    writeLatest($tmp, $summary);
    exit(1);
}
echo "PREFLIGHT OK\n";
heartbeat($tmp, 'preflight_ok', $task['id']);

[$b1, $beforeRaw] = run('git status --porcelain', 60);
$before = array_values(array_filter(explode("\n", $beforeRaw), fn($l) => trim($l) !== ''));
writeArtifact($runDir, 'git_before.txt', $beforeRaw);

$dirtyAllowlisted = [];
foreach ($before as $entry) {
    $path = trim(substr($entry, 3));
    if ($path !== '' && pathAllowed($path, $task['files'])) $dirtyAllowlisted[] = $path;
}
if ($dirtyAllowlisted) {
    echo "SKIP - allowlisted files already dirty before run: " . implode(', ', $dirtyAllowlisted) . "\n";
    $summary['result'] = 'skipped_dirty_allowlist';
    $summary['gates_pre'] = gateSummary($pre);
    $summary['dirty_allowlisted'] = $dirtyAllowlisted;
    $summary['finished_at'] = date('c');
    $summary['note'] = 'allowlisted files already dirty before run';
    appendLog($log, $task['id'], 'skipped', gateSummary($pre), 0, 'allowlisted files already dirty before run: ' . implode(', ', $dirtyAllowlisted));
    updateBacklogStatus($task['source'] ?? $backlog, $task['line'], 'skipped');
    writeArtifact($runDir, 'summary.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $__agenticFinal = true;
    writeLatest($tmp, $summary);
    exit(0);
}

// ---- 2b. AI account failover (unattended runs must not die on a dead key) --
[$gc, $gout] = run('pwsh -NoProfile -File scripts\\opencode_quota_guard.ps1', 180);
writeArtifact($runDir, 'quota_guard.txt', $gout);
if (preg_match('/WORKING_MODEL=([^\s]+)/', $gout, $mm)) {
    $model = trim($mm[1]);
    $summary['model'] = $model;
    echo "MODEL_SELECTED {$model}\n";
}
if ($gc === 2) {
    echo "AI_BOTH_ACCOUNTS_DEAD - no model work this run\n";
    $summary['result'] = 'ai_unavailable';
    $summary['gates_pre'] = gateSummary($pre);
    $summary['finished_at'] = date('c');
    $summary['note'] = 'AI accounts unavailable (quota guard exit 2)';
    writeArtifact($runDir, 'summary.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $__agenticFinal = true;
    writeLatest($tmp, $summary);
    exit(0);
}

// ---- 3. Bounded brief (no secrets, explicit allowlist) -------------------
$brief = "You are working on APS Dream Home. Execute ONE task safely.\n"
    . "TASK: {$task['id']} - {$task['title']}\n"
    . "ALLOWED FILES (edit these ONLY): " . implode(', ', $task['files']) . "\n"
    . "RULES: no commits/pushes, no DB writes or migrations, no deploys, no money/SMS/call endpoints, "
    . "no new files outside the allowlist, no fabricated legal or RERA facts. Keep edits minimal.\n"
    . "First produce a short implementation plan with exact edits; then implement only that plan. "
    . "If the task cannot be done within the allowlist, say BLOCKED and change nothing.\n";
$briefFile = $tmp . '/agentic_brief.txt';
$planFile = $tmp . '/agentic_plan.txt';
file_put_contents($briefFile, $brief);
writeArtifact($runDir, 'brief.txt', $brief);

// ---- 4. Architect plan (read-only) --------------------------------------
heartbeat($tmp, 'plan_start', $task['id'], ['model' => $model]);
[$ac, $plan] = run('opencode run --archived --agent architect --model ' . escapeshellarg($model)
    . ' -f ' . escapeshellarg($briefFile) . ' "Read the attached brief and output the minimal plan only. Do not edit files."', 600);
file_put_contents($planFile, $plan);
writeArtifact($runDir, 'plan.txt', $plan);
if (stripos($plan, 'BLOCKED') !== false) {
    echo "AGENT_BLOCKED\n";
    $summary['result'] = 'blocked_by_agent';
    $summary['gates_pre'] = gateSummary($pre);
    $summary['finished_at'] = date('c');
    $summary['note'] = 'agent reported BLOCKED';
    appendLog($log, $task['id'], 'skipped', gateSummary($pre), 0, 'agent reported BLOCKED');
    updateBacklogStatus($task['source'] ?? $backlog, $task['line'], 'skipped');
    writeArtifact($runDir, 'summary.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $__agenticFinal = true;
    writeLatest($tmp, $summary);
    exit(0);
}
echo "PLAN BYTES " . strlen($plan) . "\n";
heartbeat($tmp, 'plan_done', $task['id'], ['plan_bytes' => strlen($plan)]);

if ($dryRun) {
    echo "DRY_RUN - plan generated, build skipped\n";
    $summary['result'] = 'dry_run';
    $summary['gates_pre'] = gateSummary($pre);
    $summary['finished_at'] = date('c');
    $summary['note'] = 'dry-run: preflight+plan only, no build';
    writeArtifact($runDir, 'summary.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $__agenticFinal = true;
    writeLatest($tmp, $summary);
    echo "SUMMARY " . json_encode(['task' => $task['id'], 'result' => 'dry_run', 'gates' => gateSummary($pre), 'plan_bytes' => strlen($plan)], JSON_UNESCAPED_SLASHES) . "\n";
    exit(0);
}

// ---- 5. Build (bounded by allowlist) ------------------------------------
heartbeat($tmp, 'build_start', $task['id'], ['model' => $model]);
[$bc, $build] = run('opencode run --archived --agent build --model ' . escapeshellarg($model)
    . ' -f ' . escapeshellarg($planFile) . ' -f ' . escapeshellarg($briefFile)
    . ' "Implement ONLY the attached plan within the allowlist. No commits, no DB writes, no new files."', 900);
writeArtifact($runDir, 'build.txt', $build);
echo "BUILD BYTES " . strlen($build) . "\n";
heartbeat($tmp, 'build_done', $task['id'], ['build_bytes' => strlen($build)]);

$buildBlocked = (stripos($build, 'BLOCKED') !== false);
if ($buildBlocked) {
    echo "AGENT_BUILD_BLOCKED - will still verify/rollback scope\n";
}

// ---- 6. Postflight + scope enforcement ----------------------------------
heartbeat($tmp, 'postflight_start', $task['id']);
[$qc, $post] = run(escapeshellarg($php) . ' scripts/local_offload.php', 300);
writeArtifact($runDir, 'postflight.txt', $post);
$ok = gatesOk($post);
[$a2, $afterRaw] = run('git status --porcelain', 60);
$after = array_values(array_filter(explode("\n", $afterRaw), fn($l) => trim($l) !== ''));
writeArtifact($runDir, 'git_after.txt', $afterRaw);
$newDirty = array_values(array_diff($after, $before));

$outside = [];
$insideNew = [];
foreach ($newDirty as $entry) {
    $path = trim(substr($entry, 3));
    if ($path === '') continue;
    if (pathAllowed($path, $task['files'])) $insideNew[] = $path;
    else $outside[] = $path;
}

$rolledBack = [];
$shouldRollbackAllowlisted = ((!$ok || $outside || $buildBlocked) && !empty($insideNew));
if ($shouldRollbackAllowlisted) {
    foreach ($insideNew as $path) {
        run('git checkout -- ' . escapeshellarg($path), 60);
        $full = $root . '/' . str_replace('/', DIRECTORY_SEPARATOR, $path);
        if (is_file($full)) {
            // If file was newly created (not in before), remove it.
            $wasBefore = false;
            foreach ($before as $b) { if (trim(substr($b, 3)) === $path) { $wasBefore = true; break; } }
            if (!$wasBefore) @unlink($full);
        }
        $rolledBack[] = $path;
    }
    echo "ROLLED_BACK " . count($rolledBack) . " allowlisted files\n";
}

if ($outside) {
    echo "OUTSIDE_FILES_LEFT_UNTOUCHED: " . implode(', ', $outside) . "\n";
}

// ---- 7. Record result compactly -----------------------------------------
$gates = gateSummary($post);
$note = '';
$result = 'failed';

if ($outside) {
    $result = 'failed';
    $note = 'outside-allowlist changes detected (left untouched): ' . implode(', ', $outside);
    if ($rolledBack) $note .= '; rolled back allowlisted: ' . implode(', ', $rolledBack);
} elseif (!$ok) {
    $result = 'failed';
    $note = $rolledBack ? ('rolled back allowlisted edits: ' . implode(', ', $rolledBack)) : 'gates failed, no allowlisted edits to roll back';
} elseif ($buildBlocked && empty($insideNew)) {
    $result = 'blocked';
    $note = 'build agent reported BLOCKED; no allowlisted changes';
} elseif ($buildBlocked) {
    $result = 'blocked';
    $note = 'build agent reported BLOCKED; rolled back allowlisted changes: ' . implode(', ', $rolledBack ?: $insideNew);
} elseif (empty($insideNew)) {
    $result = 'blocked';
    $note = 'no-op: agent produced no allowlisted changes (gates green); blocked to prevent repeat loop';
} else {
    $result = 'done';
    $note = 'allowlist respected; changed: ' . implode(', ', $insideNew);
}

appendLog($log, $task['id'], $result, $gates, count($newDirty), $note);
updateBacklogStatus($task['source'] ?? $backlog, $task['line'], $result);

$summary['result'] = $result;
$summary['gates_pre'] = gateSummary($pre);
$summary['gates_post'] = $gates;
$summary['changed_files'] = $newDirty;
$summary['inside_allowlist'] = $insideNew;
$summary['outside_allowlist'] = $outside;
$summary['rolled_back'] = $rolledBack;
$summary['note'] = $note;
$summary['finished_at'] = date('c');
writeArtifact($runDir, 'summary.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
$__agenticFinal = true;
writeLatest($tmp, $summary);

echo "RESULT {$result}\n";
echo "SUMMARY " . json_encode(['task' => $task['id'], 'result' => $result, 'gates' => $gates, 'changed' => $insideNew, 'outside' => $outside, 'rolled_back' => $rolledBack, 'dry_run' => $dryRun], JSON_UNESCAPED_SLASHES) . "\n";
exit(in_array($result, ['done', 'skipped', 'blocked', 'dry_run'], true) ? 0 : 1);
