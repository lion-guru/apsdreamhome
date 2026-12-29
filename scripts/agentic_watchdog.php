<?php
/**
 * APS Agentic Watchdog - local, read-only.
 * Detects stale/stuck agentic loop and writes a report.
 */
$root = dirname(__DIR__);
$tmp = $root . '/storage/app/tmp';
if (!is_dir($tmp)) @mkdir($tmp, 0777, true);
$latestFile = $tmp . '/agentic_latest.json';
$runsDir = $tmp . '/agentic_runs';
$lockFile = $tmp . '/agentic_loop.lock';
$heartbeatFile = $tmp . '/agentic_heartbeat.json';
$now = time();
$out = [];
$out[] = '# APS Agentic Watchdog ' . date('Y-m-d H:i:s');
$out[] = '';

$latest = null;
$latestAgeMin = null;
if (is_file($latestFile)) {
    $latest = json_decode((string)file_get_contents($latestFile), true);
    $mtime = @filemtime($latestFile) ?: $now;
    $latestAgeMin = round(($now - $mtime) / 60, 1);
    $out[] = '- latest_mtime_age_min=' . $latestAgeMin;
    if (is_array($latest)) {
        $out[] = '- latest_task=' . ($latest['task'] ?? 'none');
        $out[] = '- latest_result=' . ($latest['result'] ?? 'unknown');
        $out[] = '- latest_finished=' . ($latest['finished_at'] ?? 'n/a');
        $out[] = '- latest_note=' . substr((string)($latest['note'] ?? ''), 0, 180);
    }
} else {
    $out[] = '- latest_mtime_age_min=missing';
}

// newest run dir
$newest = null; $newestAge = null; $hasSummary = false;
$orphanRuns = [];
if (is_dir($runsDir)) {
    foreach (glob($runsDir . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
        $mtime = @filemtime($dir) ?: 0;
        $sum = is_file($dir . '/summary.json');
        if (!$sum && (time() - $mtime) > 45 * 60) $orphanRuns[] = basename($dir);
        if (!$newest || $mtime > $newest['mtime']) $newest = ['dir' => $dir, 'mtime' => $mtime, 'has_summary' => $sum];
    }
}
if ($newest) {
    $newestAge = round(($now - $newest['mtime']) / 60, 1);
    $hasSummary = (bool)($newest['has_summary'] ?? is_file($newest['dir'] . '/summary.json'));
    $out[] = '- newest_run=' . basename($newest['dir']);
    $out[] = '- newest_run_age_min=' . $newestAge;
    $out[] = '- newest_run_has_summary=' . ($hasSummary ? 'yes' : 'no');
    $art = [];
    foreach (['preflight.txt','quota_guard.txt','plan.txt','summary.json'] as $af) {
        if (is_file($newest['dir'] . '/' . $af)) $art[] = $af;
    }
    $out[] = '- newest_run_artifacts=' . ($art ? implode(',', $art) : 'none');
} else {
    $out[] = '- newest_run=none';
}
$out[] = '- orphan_no_summary_runs=' . (count($orphanRuns) ? implode(',', array_slice($orphanRuns, 0, 5)) : 'none');

// lock
if (is_file($lockFile)) {
    $out[] = '- lock_exists=yes';
    $out[] = '- lock_mtime_age_min=' . round(($now - ((@filemtime($lockFile) ?: $now))) / 60, 1);
    $lockBody = trim((string)@file_get_contents($lockFile));
    if ($lockBody !== '') $out[] = '- lock_body=' . substr(str_replace(["\r","\n"], ' ', $lockBody), 0, 120);
} else {
    $out[] = '- lock_exists=no';
}

// heartbeat
$hbAgeMin = null;
if (is_file($heartbeatFile)) {
    $hb = json_decode((string)@file_get_contents($heartbeatFile), true);
    $hbMtime = @filemtime($heartbeatFile) ?: $now;
    $hbAgeMin = round(($now - $hbMtime) / 60, 1);
    $out[] = '- heartbeat_age_min=' . $hbAgeMin;
    if (is_array($hb)) {
        $out[] = '- heartbeat_stage=' . ($hb['stage'] ?? 'n/a');
        $out[] = '- heartbeat_task=' . ($hb['task'] ?? 'n/a');
    }
} else {
    $out[] = '- heartbeat_age_min=missing';
}

// process check (Windows)
$procs = [];
@exec('powershell -NoProfile -Command "Get-CimInstance Win32_Process | Where-Object { $_.CommandLine -match \'agentic_loop.php\' } | Select-Object ProcessId,CreationDate,CommandLine | ForEach-Object { $_.ProcessId.ToString() + \'|\' + $_.CreationDate.ToString() + \'|\' + (($_.CommandLine -replace \'[\\r\\n]+\',\' \').Substring(0,[Math]::Min(160, ($_.CommandLine -replace \'[\\r\\n]+\',\' \').Length))) }"', $procs);
$procRows = [];
foreach ($procs as $p) {
    $p = trim((string)$p);
    if ($p === '') continue;
    $parts = explode('|', $p, 3);
    $cmd = $parts[2] ?? '';
    // ignore the watchdog's own PowerShell/CMD process lookup
    if (stripos($cmd, 'Get-CimInstance') !== false || stripos($cmd, 'agentic_watchdog') !== false) continue;
    $procRows[] = ['pid' => $parts[0] ?? $p, 'started' => $parts[1] ?? '', 'cmd' => $cmd];
}
$out[] = '- agentic_loop_processes=' . (count($procRows) ? implode(',', array_column($procRows, 'pid')) : 'none');
foreach ($procRows as $pr) {
    $out[] = '- proc pid=' . $pr['pid'] . ' started=' . $pr['started'] . ' cmd=' . $pr['cmd'];
}

// scheduler query (best effort)
$taskState = '';
@exec('schtasks /Query /TN APS-Agentic-Dev-Loop /FO LIST 2>&1', $taskOut);
$seenSched = [];
foreach (($taskOut ?? []) as $tl) {
    $tl = trim((string)$tl);
    if ($tl === '') continue;
    foreach (['Status', 'Last Run Time', 'Last Result', 'Next Run Time'] as $k) {
        if (stripos($tl, $k . ':') === 0 && !isset($seenSched[$k])) {
            $val = trim(substr($tl, strlen($k) + 1));
            $seenSched[$k] = $val;
            $out[] = '- scheduler_' . strtolower(str_replace(' ', '_', $k)) . '=' . $val;
            if ($k === 'Status') $taskState = $val;
        }
    }
}

$status = 'ok';
$reason = 'normal';
if ($orphanRuns) {
    // informational only; stale/suspect logic below may override
    $out[] = '- orphan_note=' . count($orphanRuns) . ' old run dir(s) missing summary.json (possible crash/kill before final summary)';
}
$newestIncomplete = $newest && !$hasSummary && $newestAge !== null && $newestAge > 45;
$newestIncompleteRecent = $newest && !$hasSummary && $newestAge !== null && $newestAge <= 45;
$latestOld = $latestAgeMin !== null && $latestAgeMin > 90;
$hasProcs = count($procRows) > 0;
$hbFresh = ($hbAgeMin !== null && $hbAgeMin <= 20);
$hbStale = ($hbAgeMin !== null && $hbAgeMin > 20);
$hbVeryStale = ($hbAgeMin !== null && $hbAgeMin > 60);
$hbStage = is_array($hb ?? null) ? (string)($hb['stage'] ?? '') : '';
$longModelStage = in_array($hbStage, ['build_start','plan_start','coordinator_start','postflight_start'], true);

if ($newestIncomplete && $hasProcs && $hbFresh) {
    $status = 'running';
    $reason = 'agentic_loop process is running with fresh heartbeat (active run)';
} elseif ($newestIncomplete && $hasProcs && $longModelStage && !$hbVeryStale) {
    $status = 'running';
    $reason = 'agentic_loop process running (stage=' . $hbStage . ', heartbeat age ' . $hbAgeMin . 'm) - likely waiting on model/gates; not marked stuck yet';
} elseif ($newestIncomplete && $hasProcs && $hbStale) {
    $status = 'suspect_stuck';
    $reason = 'newest run has no summary, process still running, heartbeat stale (>60 min or unknown stage)';
} elseif ($newestIncomplete && $hasProcs) {
    $status = 'suspect_stuck';
    $reason = 'newest run has no summary, is older than 45 min, and agentic_loop process(es) still running';
} elseif ($newestIncomplete && !$hasProcs) {
    $status = 'stale';
    $reason = 'newest run has no summary and is older than 45 min; no agentic_loop process running';
} elseif ($hasProcs && $hbFresh) {
    $status = 'running';
    $reason = 'agentic_loop process is running with fresh heartbeat';
} elseif ($hasProcs && $longModelStage && !$hbVeryStale) {
    $status = 'running';
    $reason = 'agentic_loop process running (stage=' . $hbStage . ', heartbeat age ' . $hbAgeMin . 'm)';
} elseif ($latestOld && $hasProcs && $hbStale) {
    $status = 'suspect_stuck';
    $reason = 'latest result old, process running, heartbeat stale (>60 min)';
} elseif ($latestOld && $hasProcs) {
    $status = 'suspect_stuck';
    $reason = 'latest result old but agentic_loop process still running';
} elseif ($latestOld && !$hasProcs) {
    $status = 'stale';
    $reason = 'latest result old and no agentic_loop process running';
} elseif ($hasProcs && $hbStale) {
    $status = 'suspect_stuck';
    $reason = 'heartbeat is old but agentic_loop process still running';
} elseif ($newestIncompleteRecent && $hasProcs) {
    $status = 'running';
    $reason = 'recent incomplete run with active process';
}

$out[] = '';
$out[] = '## Verdict';
$out[] = '- status=' . $status;
$out[] = '- reason=' . $reason;
$out[] = '';
$out[] = '## Next action';
if ($status === 'ok') $out[] = '- No action.';
if ($status === 'running') $out[] = '- Run is active (fresh heartbeat/process). Do not kill; check again after a few minutes if needed.';
if ($status === 'stale') $out[] = '- Check storage/app/tmp/agentic_task.log and scheduler last result; confirm backlog has a ready low-risk non-owner-gated task and model quota is available; next scheduled run should pick it up.';
if ($status === 'suspect_stuck') $out[] = '- Inspect newest run dir artifacts + agentic_task.log + heartbeat age. Do NOT kill blindly. If confirmed hung (no new artifacts/heartbeat for long time, same PIDs), stop APS-Agentic-Dev-Loop, terminate only matching agentic_loop.php PIDs, then rerun once.';

$report = implode(PHP_EOL, $out) . PHP_EOL;
file_put_contents($tmp . '/agentic_watchdog.txt', $report);
file_put_contents($tmp . '/agentic_watchdog.json', json_encode([
    'at' => date('c'),
    'status' => $status,
    'reason' => $reason,
    'latest_age_min' => $latestAgeMin,
    'newest_run' => $newest['dir'] ?? null,
    'newest_run_age_min' => $newestAge,
    'newest_run_has_summary' => $hasSummary,
    'orphan_no_summary_runs' => array_values($orphanRuns),
    'heartbeat_age_min' => $hbAgeMin,
    'processes' => $procRows,
    'scheduler_status' => $taskState,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo $report;
