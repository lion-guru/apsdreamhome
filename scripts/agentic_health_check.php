<?php
/**
 * APS Agentic Health Check - read-only, local.
 * Checks disk space, database connectivity, scheduled task health, lock file staleness.
 * No DB writes, no mutations.
 *
 * Usage: php scripts/agentic_health_check.php
 * Writes: storage/app/tmp/agentic_health.json + .txt
 */
$root = dirname(__DIR__);
$tmp = $root . '/storage/app/tmp';
if (!is_dir($tmp)) @mkdir($tmp, 0777, true);

$checks = [];
$fails = [];
$warns = [];

// 1. Disk space
$disk = disk_free_space($root);
$total = disk_total_space($root);
if ($disk !== false && $total !== false) {
    $pct = round(($disk / $total) * 100, 1);
    $gb = round($disk / 1024 / 1024 / 1024, 1);
    $checks[] = ['name' => 'disk_space', 'status' => 'ok', 'msg' => "Free: {$gb} GB ({$pct}%)"];
    if ($pct < 10) $fails[] = 'disk_space';
    elseif ($pct < 20) $warns[] = 'disk_space';
} else {
    $checks[] = ['name' => 'disk_space', 'status' => 'error', 'msg' => 'cannot read disk stats'];
    $fails[] = 'disk_space';
}

// 2. PHP memory limit
$memLimit = ini_get('memory_limit');
$memBytes = 0;
if (preg_match('/^(\d+)([kmg])?$/i', $memLimit, $m)) {
    $val = (int)$m[1];
    $unit = strtolower($m[2] ?? '');
    $mult = ['' => 1, 'k' => 1024, 'm' => 1024*1024, 'g' => 1024*1024*1024];
    $memBytes = $val * ($mult[$unit] ?? 1);
}
$checks[] = ['name' => 'php_memory_limit', 'status' => 'ok', 'msg' => $memLimit];
if ($memBytes < 256 * 1024 * 1024) $warns[] = 'php_memory_limit';

// 3. Lock file staleness
$lockFile = $tmp . '/agentic_loop.lock';
if (is_file($lockFile)) {
    $lockAge = round((time() - @filemtime($lockFile)) / 60, 1);
    $lockBody = trim((string)@file_get_contents($lockFile));
    $checks[] = ['name' => 'loop_lock', 'status' => 'ok', 'msg' => "Age: {$lockAge} min, body: " . substr(str_replace(["\r","\n"],' ',$lockBody),0,80)];
    if ($lockAge > 60) $fails[] = 'loop_lock';
    elseif ($lockAge > 30) $warns[] = 'loop_lock';
} else {
    $checks[] = ['name' => 'loop_lock', 'status' => 'missing', 'msg' => 'no lock file (loop may not have run)'];
}

// 4. Heartbeat staleness
$hbFile = $tmp . '/agentic_heartbeat.json';
if (is_file($hbFile)) {
    $hb = json_decode((string)@file_get_contents($hbFile), true);
    $hbAge = round((time() - @filemtime($hbFile)) / 60, 1);
    $hbStage = $hb['stage'] ?? 'unknown';
    $hbTask = $hb['task'] ?? 'none';
    $checks[] = ['name' => 'heartbeat', 'status' => 'ok', 'msg' => "Stage: {$hbStage}, Task: {$hbTask}, Age: {$hbAge} min"];
    if ($hbAge > 30) $fails[] = 'heartbeat';
    elseif ($hbAge > 15) $warns[] = 'heartbeat';
} else {
    $checks[] = ['name' => 'heartbeat', 'status' => 'missing', 'msg' => 'no heartbeat file'];
}

// 5. Latest run freshness
$latestFile = $tmp . '/agentic_latest.json';
if (is_file($latestFile)) {
    $latest = json_decode((string)@file_get_contents($latestFile), true);
    $latestAge = round((time() - (@filemtime($latestFile) ?: 0)) / 60, 1);
    $latestResult = $latest['result'] ?? 'unknown';
    $latestTask = $latest['task'] ?? 'none';
    $checks[] = ['name' => 'latest_run', 'status' => 'ok', 'msg' => "Task: {$latestTask}, Result: {$latestResult}, Age: {$latestAge} min"];
    if ($latestAge > 120) $fails[] = 'latest_run';
    elseif ($latestAge > 60) $warns[] = 'latest_run';
} else {
    $checks[] = ['name' => 'latest_run', 'status' => 'missing', 'msg' => 'no latest run file'];
    $fails[] = 'latest_run';
}

// 6. Database connectivity (read-only PDO probe)
$dbOk = false;
$dbMsg = 'not attempted';
try {
    $dsn = getenv('DB_DSN') ?: 'mysql:host=127.0.0.1;dbname=apsdreamhome;charset=utf8mb4';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') ?: '';
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_TIMEOUT => 5,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->query('SELECT 1');
    $dbOk = true;
    $dbMsg = 'connected';
    $pdo = null;
} catch (Throwable $e) {
    $dbMsg = $e->getMessage();
}
$checks[] = ['name' => 'database', 'status' => $dbOk ? 'ok' : 'error', 'msg' => $dbMsg];
if (!$dbOk) $fails[] = 'database';

// 7. Model guard / OpenCode quota guard status (read-only)
$guardPs1 = $root . '/scripts/opencode_quota_guard.ps1';
$guardJson = $tmp . '/opencode_quota_guard.json';
$guardStatus = 'missing';
$guardMsg = 'quota guard not found';
if (is_file($guardPs1)) {
    if (is_file($guardJson)) {
        $gj = json_decode((string)@file_get_contents($guardJson), true);
        $wm = is_array($gj) ? (string)($gj['working_model'] ?? '') : '';
        $ageMin = round((time() - (@filemtime($guardJson) ?: 0)) / 60, 1);
        if ($wm !== '' && strtolower($wm) !== 'none') {
            $guardStatus = 'ok';
            $guardMsg = "working_model={$wm} age_min={$ageMin}";
        } elseif (is_array($gj)) {
            $guardStatus = 'dead';
            $guardMsg = "no working model (working_model=" . ($wm ?: 'none') . ") age_min={$ageMin}";
        } else {
            $guardStatus = 'invalid';
            $guardMsg = "guard json unreadable age_min={$ageMin}";
        }
    } else {
        $guardStatus = 'missing_json';
        $guardMsg = 'guard script exists but opencode_quota_guard.json missing (run guard once)';
    }
}
$checks[] = ['name' => 'model_guard', 'status' => ($guardStatus === 'ok' ? 'ok' : ($guardStatus === 'missing_json' ? 'warn' : 'error')), 'msg' => $guardMsg];
if ($guardStatus === 'dead' || $guardStatus === 'invalid') $fails[] = 'model_guard';
elseif ($guardStatus === 'missing' || $guardStatus === 'missing_json') $warns[] = 'model_guard';

// 8. Scheduled task health (Windows)
$taskHealth = [];
$agentTasks = [
    'APS-Agentic-Dev-Loop', 'APS-Agentic-Watchdog', 'APS-Agentic-Discovery',
    'APS-Agentic-Issue-Finder', 'APS-Agentic-Smoke-QA', 'APS-Agentic-Status-Report',
    'APS-Agentic-Browser-Smoke', 'APS-Agentic-Health-Check', 'APS-Agentic-Notify',
    'APS-Agentic-Visual-Reg', 'APS-Agentic-Auth-Survey', 'APS-Agentic-Cleanup',
    'APS-Agentic-Watchdog-Logon',
];
$taskFails = [];
foreach ($agentTasks as $taskName) {
    $out = [];
    exec('schtasks /Query /TN ' . escapeshellarg($taskName) . ' /FO LIST 2>&1', $out, $rc);
    $status = 'unknown';
    $nextRun = 'unknown';
    foreach ($out as $line) {
        if (stripos($line, 'Status:') === 0) $status = trim(substr($line, strlen('Status:')));
        if (stripos($line, 'Next Run Time:') === 0) $nextRun = trim(substr($line, strlen('Next Run Time:')));
    }
    $taskHealth[] = ['name' => $taskName, 'status' => $status, 'next_run' => $nextRun];
    if (stripos($status, 'disabled') !== false || $rc !== 0) $taskFails[] = 'task_' . $taskName;
}
foreach ($taskFails as $tf) $fails[] = $tf;
$checks[] = ['name' => 'scheduled_tasks', 'status' => count($taskFails) === 0 ? 'ok' : 'warn', 'msg' => count($taskHealth) . ' tasks checked, ' . count($taskFails) . ' issues'];

// Summary
$overall = 'ok';
if (count($warns) > 0) $overall = 'degraded';
if (count($fails) > 0) $overall = 'fail';

$report = [
    'at' => date('c'), 'overall' => $overall,
    'fails' => $fails, 'warns' => $warns, 'checks' => $checks,
    'task_health' => $taskHealth,
];
$lines = [];
$lines[] = 'APS Agentic Health Check ' . date('Y-m-d H:i:s');
$lines[] = 'OVERALL: ' . strtoupper($overall);
$lines[] = '';
foreach ($checks as $c) {
    $icon = $c['status'] === 'ok' ? '✅' : ($c['status'] === 'warn' ? '⚠️' : '❌');
    $lines[] = "{$icon} {$c['name']}: {$c['msg']}";
}
if (count($warns) > 0) {
    $lines[] = '';
    $lines[] = 'WARNINGS: ' . implode(', ', $warns);
}
if (count($fails) > 0) {
    $lines[] = '';
    $lines[] = 'FAILURES: ' . implode(', ', $fails);
}
$lines[] = '';
$lines[] = 'Scheduled Tasks:';
foreach ($taskHealth as $t) {
    $lines[] = "  - {$t['name']}: {$t['status']} (next: {$t['next_run']})";
}
$txt = implode("\n", $lines) . "\n";
file_put_contents($tmp . '/agentic_health.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
file_put_contents($tmp . '/agentic_health.txt', $txt);
echo $txt;
exit(count($fails) > 0 ? 1 : 0);