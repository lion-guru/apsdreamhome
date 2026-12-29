<?php
/**
 * APS Agentic Loop - compact status report + morning dashboard (no model, no DB).
 * Usage: php scripts/agentic_status_report.php
 */
$root = dirname(__DIR__);
$tmp = $root . '/storage/app/tmp';
$latest = $tmp . '/agentic_latest.json';
$runsDir = $tmp . '/agentic_runs';
if (!is_dir($tmp)) @mkdir($tmp, 0777, true);
$out = [];
$out[] = 'APS AGENTIC STATUS ' . date('Y-m-d H:i:s');
$out[] = str_repeat('=', 60);

$latestData = null;
if (is_file($latest)) {
    $j = json_decode((string)file_get_contents($latest), true);
    if (is_array($j)) {
        $latestData = $j;
        $out[] = 'LATEST: ' . ($j['finished_at'] ?? $j['started_at'] ?? 'n/a')
            . ' | task=' . ($j['task'] ?? 'none')
            . ' | result=' . ($j['result'] ?? 'unknown')
            . ' | gates=' . ($j['gates_post'] ?? $j['gates_pre'] ?? 'n/a')
            . ' | dry_run=' . (!empty($j['dry_run']) ? 'yes' : 'no');
        if (!empty($j['note'])) $out[] = 'NOTE: ' . $j['note'];
        if (!empty($j['changed_files'])) $out[] = 'CHANGED: ' . implode(', ', array_slice((array)$j['changed_files'], 0, 10));
    }
} else {
    $out[] = 'LATEST: no run yet (storage/app/tmp/agentic_latest.json missing)';
}

$out[] = '';
$out[] = 'RECENT RUNS:';
$runs = [];
if (is_dir($runsDir)) {
    foreach (glob($runsDir . '/*/summary.json') ?: [] as $f) {
        $runs[] = ['mtime' => @filemtime($f) ?: 0, 'file' => $f, 'dir' => basename(dirname($f))];
    }
}
usort($runs, fn($a, $b) => $b['mtime'] <=> $a['mtime']);
$runs = array_slice($runs, 0, 10);
if (!$runs) $out[] = '  (none)';
$recent = [];
foreach ($runs as $r) {
    $j = json_decode((string)@file_get_contents($r['file']), true);
    if (!is_array($j)) continue;
    $recent[] = $j;
    $out[] = '  - ' . basename(dirname($r['file']))
        . ' | ' . ($j['task'] ?? 'none')
        . ' | ' . ($j['result'] ?? 'unknown')
        . ' | ' . ($j['gates_post'] ?? $j['gates_pre'] ?? 'n/a');
}

// Backlog ready count (strict: match status column in backlog row shape)
$backlog = $root . '/docs/ai-team/BACKLOG.md';
$ready = 0; $done = 0; $failed = 0; $skipped = 0; $blocked = 0;
foreach ([$backlog, $root . '/docs/ai-team/BACKLOG_FUEL.md'] as $bf) {
    if (!is_file($bf)) continue;
    foreach (file($bf) ?: [] as $line) {
        if (!preg_match('/^\|\s*([AF]\d+)\s*\|/', $line, $mId)) continue;
        // Match the 5th column status in the standard row: |id|title|risk|files|status|check|
        if (preg_match('/^\|\s*[AF]\d+\s*\|.*\|\s*(ready|done|failed|skipped|blocked|in_progress)\s*\|/i', $line, $m)) {
            $k = strtolower($m[1]);
            if ($k === 'in_progress') $k = 'blocked'; // treat as non-ready for loop
            if (isset($$k)) $$k++;
        }
    }
}
$out[] = '';
$out[] = "BACKLOG: ready=$ready done=$done failed=$failed skipped=$skipped blocked=$blocked";

$git = [];
@exec('git status --porcelain 2>&1', $git);
$git = array_values(array_filter($git, fn($l) => trim($l) !== ''));
$commits = [];
@exec('git --no-pager log --oneline -5 2>&1', $commits);
$dirtyCount = count($git);
$dirtyLevel = $dirtyCount > 100 ? 'RED' : ($dirtyCount > 20 ? 'WARN' : 'OK');
$dirtyPaths = [];
foreach ($git as $gline) { $p = trim(substr($gline, 3)); if ($p !== '') $dirtyPaths[$p] = true; }
$dirtyAllowlisted = [];
foreach ([$backlog, $root . '/docs/ai-team/BACKLOG_FUEL.md'] as $bf) {
    if (!is_file($bf)) continue;
    foreach (file($bf) ?: [] as $line) {
        if (!preg_match('/^\|\s*([AF]\d+)\s*\|([^|]*?)\|\s*(low|medium|high)\s*\|([^|]*?)\|\s*(ready|in_progress)\s*\|/i', $line, $m)) continue;
        $tid = strtoupper(trim($m[1])); $allow = array_values(array_filter(array_map('trim', explode(',', trim($m[4])))));
        $hits = [];
        foreach ($allow as $a) { if (isset($dirtyPaths[$a])) $hits[] = $a; }
        if ($hits) $dirtyAllowlisted[] = $tid . ' => ' . implode(', ', $hits);
    }
}
$out[] = 'DIRTY_FILES=' . $dirtyCount . ' (' . $dirtyLevel . ')';
if ($dirtyCount > 0) {
    $out[] = 'DIRTY_TOP: ' . implode(' | ', array_slice($git, 0, 5));
}
if ($dirtyAllowlisted) {
    $out[] = 'DIRTY_ALLOWLISTED_READY_TASKS: ' . implode(' || ', array_slice($dirtyAllowlisted, 0, 8));
    $out[] = 'DIRTY_REASON=parallel_or_inflight: loop will skip these ready tasks until allowlisted files are clean/committed by owner flow';
}
$out[] = '';
$out[] = 'LAST COMMITS:';
foreach (array_slice($commits, 0, 5) as $c) $out[] = '  - ' . $c;

$watchdog = is_file($tmp . '/agentic_watchdog.txt') ? trim((string)file_get_contents($tmp . '/agentic_watchdog.txt')) : 'No watchdog report yet.';
$watchdogJson = is_file($tmp . '/agentic_watchdog.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_watchdog.json'), true) ?: []) : [];
$watchdogStatus = strtoupper((string)($watchdogJson['status'] ?? 'unknown'));
$watchdogReason = (string)($watchdogJson['reason'] ?? '');
$heartbeat = is_file($tmp . '/agentic_heartbeat.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_heartbeat.json'), true) ?: []) : [];
$hbAgeMin = null;
if ($heartbeat) {
    $hbAt = strtotime((string)($heartbeat['at'] ?? ''));
    if ($hbAt) $hbAgeMin = round((time() - $hbAt) / 60, 1);
}
$discovery = is_file($tmp . '/agentic_discovery_latest.md') ? trim((string)file_get_contents($tmp . '/agentic_discovery_latest.md')) : 'No discovery report yet.';
$discoveryJson = is_file($tmp . '/agentic_discovery.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_discovery.json'), true) ?: []) : [];
$modelGuard = is_file($tmp . '/opencode_quota_guard.json') ? (json_decode((string)file_get_contents($tmp . '/opencode_quota_guard.json'), true) ?: []) : [];
$modelLine = '';
if ($modelGuard) {
    $ok = [];
    foreach (($modelGuard['models'] ?? []) as $m => $info) { if (($info['status'] ?? '') === 'ok') $ok[] = $m; }
    $modelLine = 'models_ok=' . ($ok ? implode(', ', $ok) : 'none') . ' | working=' . ($modelGuard['working_model'] ?? 'none');
}
$healthJson = is_file($tmp . '/agentic_health.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_health.json'), true) ?: []) : [];
$healthStatus = strtoupper((string)($healthJson['overall'] ?? 'unknown'));
$healthFails = (array)($healthJson['fails'] ?? []);
$healthWarns = (array)($healthJson['warns'] ?? []);
$healthAt = (string)($healthJson['at'] ?? '');
$notifyJson = is_file($tmp . '/agentic_notify.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_notify.json'), true) ?: []) : [];
$notifyAlerts = (array)($notifyJson['alerts'] ?? []);
$notifyAt = (string)($notifyJson['generated_at'] ?? '');

$out[] = 'WATCHDOG: ' . $watchdogStatus . ($watchdogReason ? ' | ' . $watchdogReason : '');
if ($heartbeat) $out[] = 'HEARTBEAT: stage=' . ($heartbeat['stage'] ?? 'n/a') . ' task=' . ($heartbeat['task'] ?? 'n/a') . ' age_min=' . ($hbAgeMin ?? 'n/a') . ' pid=' . ($heartbeat['pid'] ?? 'n/a');
$out[] = 'HEALTH: ' . $healthStatus . ' | fails=' . count($healthFails) . ' warns=' . count($healthWarns) . ($healthFails ? ' [' . implode(', ', array_slice($healthFails, 0, 5)) . ']' : '') . ($healthAt ? ' | at=' . $healthAt : '');
$out[] = 'NOTIFY: alerts=' . count($notifyAlerts) . ($notifyAlerts ? ' | top=' . substr((string)$notifyAlerts[0], 0, 120) : '') . ($notifyAt ? ' | at=' . $notifyAt : '');
if ($modelLine !== '') $out[] = 'MODEL_GUARD: ' . $modelLine;
$actions = [];
if ($watchdogStatus === 'RUNNING') $actions[] = 'LOOP RUNNING: ' . ($watchdogReason ?: 'active run') . ($hbAgeMin !== null ? " (heartbeat {$hbAgeMin}m ago)" : '');
elseif (in_array($watchdogStatus, ['STALE', 'SUSPECT_STUCK', 'UNKNOWN'], true)) $actions[] = 'WATCHDOG ' . $watchdogStatus . ': ' . ($watchdogReason ?: 'check watchdog report');
else $actions[] = 'WATCHDOG OK: no stale/stuck loop detected';
$readyCount = (int)$ready;
$actions[] = $readyCount > 0 ? ('BACKLOG READY=' . $readyCount . ': loop has safe work to pick') : 'BACKLOG READY=0: add 1-2 low-risk allowlisted tasks';
$actions[] = 'LAST RUN: task=' . ($latestData['task'] ?? 'none') . ' result=' . ($latestData['result'] ?? 'unknown') . ' (' . substr((string)($latestData['note'] ?? ''), 0, 100) . ')';
if ($dirtyAllowlisted) $actions[] = 'DIRTY ALLOWLIST BLOCKS READY TASKS: ' . implode(' || ', array_slice($dirtyAllowlisted, 0, 3));
if ($healthFails) $actions[] = 'HEALTH FAIL: ' . implode(', ', array_slice($healthFails, 0, 4));
elseif ($healthWarns) $actions[] = 'HEALTH WARN: ' . implode(', ', array_slice($healthWarns, 0, 4));
if ($notifyAlerts) $actions[] = 'NOTIFY: ' . substr((string)$notifyAlerts[0], 0, 140);
$out[] = '';
$out[] = 'TOP ACTIONS:';
foreach (array_slice($actions, 0, 5) as $i => $a) $out[] = '  ' . ($i + 1) . '. ' . $a;
$report = implode(PHP_EOL, $out) . PHP_EOL;
echo $report;
@file_put_contents($tmp . '/agentic_status_report.txt', $report);

$esc = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$rows = '';
foreach ($recent as $j) {
    $rows .= '<tr><td>' . $esc($j['finished_at'] ?? $j['started_at'] ?? '') . '</td><td>' . $esc($j['task'] ?? 'none') . '</td><td>' . $esc($j['result'] ?? '') . '</td><td>' . $esc($j['gates_post'] ?? $j['gates_pre'] ?? '') . '</td><td>' . $esc($j['note'] ?? '') . '</td></tr>';
}
$latestHtml = '<p>No run yet.</p>';
if (is_array($latestData)) {
    $latestHtml = '<table border="1" cellpadding="6" cellspacing="0">'
        . '<tr><th>Finished</th><td>' . $esc($latestData['finished_at'] ?? $latestData['started_at'] ?? '') . '</td></tr>'
        . '<tr><th>Task</th><td>' . $esc($latestData['task'] ?? 'none') . '</td></tr>'
        . '<tr><th>Result</th><td>' . $esc($latestData['result'] ?? '') . '</td></tr>'
        . '<tr><th>Gates</th><td>' . $esc($latestData['gates_post'] ?? $latestData['gates_pre'] ?? '') . '</td></tr>'
        . '<tr><th>Dry run</th><td>' . (!empty($latestData['dry_run']) ? 'yes' : 'no') . '</td></tr>'
        . '<tr><th>Note</th><td>' . $esc($latestData['note'] ?? '') . '</td></tr>'
        . '<tr><th>Changed</th><td>' . $esc(implode(', ', (array)($latestData['changed_files'] ?? []))) . '</td></tr>'
        . '</table>';
}
$bannerColor = '#1a7f37';
if (in_array($watchdogStatus, ['STALE', 'SUSPECT_STUCK', 'UNKNOWN'], true) || $healthFails) $bannerColor = '#b42318';
elseif ($healthWarns || $notifyAlerts || $dirtyAllowlisted) $bannerColor = '#b54708';
if ($watchdogStatus === 'RUNNING') $bannerColor = '#0b6bcb';
$banner = '<div style="padding:10px 12px;border:1px solid ' . $bannerColor . ';color:' . $bannerColor . ';font-weight:bold;margin:10px 0;">WATCHDOG: ' . $esc($watchdogStatus) . ($watchdogReason ? ' - ' . $esc($watchdogReason) : '') . ' | HEALTH: ' . $esc($healthStatus) . ' | ALERTS: ' . count($notifyAlerts) . '</div>';
$dirtyHtml = '';
if ($dirtyAllowlisted) {
    $dirtyHtml = '<p><b>Dirty allowlisted ready tasks (loop will skip):</b></p><ul>';
    foreach (array_slice($dirtyAllowlisted, 0, 10) as $d) $dirtyHtml .= '<li>' . $esc($d) . '</li>';
    $dirtyHtml .= '</ul><p class="muted">Reason code: parallel_or_inflight dirty allowlist. Commit/clean by owner flow only.</p>';
}
$modelHtml = $modelLine ? '<p><b>Model guard:</b> ' . $esc($modelLine) . '</p>' : '';
$actionsHtml = '<h2>Top actions</h2><ol>';
foreach (array_slice($actions, 0, 5) as $a) $actionsHtml .= '<li>' . $esc($a) . '</li>';
$actionsHtml .= '</ol>';
$currentActivityHtml = '<div class="card run"><h2 style="margin-top:0">Current activity (kaun kya kar raha hai)</h2>';
$currentActivityHtml .= '<p><b>Watchdog:</b> ' . $esc($watchdogStatus) . ' — ' . $esc($watchdogReason) . '</p>';
if ($heartbeat) {
    $currentActivityHtml .= '<p><b>Active/last stage:</b> ' . $esc((string)($heartbeat['stage'] ?? 'n/a')) . ' | <b>Task:</b> ' . $esc((string)($heartbeat['task'] ?? 'none')) . ' | <b>PID:</b> ' . $esc((string)($heartbeat['pid'] ?? 'n/a')) . ' | <b>Age:</b> ' . $esc((string)($hbAgeMin ?? 'n/a')) . ' min</p>';
} else {
    $currentActivityHtml .= '<p><b>Heartbeat:</b> missing</p>';
}
$currentActivityHtml .= '<p><b>Last result:</b> ' . $esc((string)($latestData['task'] ?? 'none')) . ' → ' . $esc((string)($latestData['result'] ?? 'unknown')) . ' | ' . $esc((string)($latestData['note'] ?? '')) . '</p>';
$currentActivityHtml .= '<p class="muted">Agents in loop: Coordinator (sirf jab ready task na ho) → Architect (plan) → Build (allowlist changes) → Local gates/scope/rollback. Details: storage/app/tmp/agentic_runs/&lt;run&gt;/summary.json</p></div>';
$healthHtml = '<p>Status: <b>' . $esc($healthStatus) . '</b> | fails=' . count($healthFails) . ' | warns=' . count($healthWarns) . '</p>';
if ($healthFails) $healthHtml .= '<p><b>Fails:</b> ' . $esc(implode('; ', $healthFails)) . '</p>';
if ($healthWarns) $healthHtml .= '<p><b>Warns:</b> ' . $esc(implode('; ', $healthWarns)) . '</p>';
if ($notifyAlerts) { $healthHtml .= '<p><b>Notify alerts:</b></p><ul>'; foreach (array_slice($notifyAlerts, 0, 8) as $a) $healthHtml .= '<li>' . $esc($a) . '</li>'; $healthHtml .= '</ul>'; }
$html = '<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="refresh" content="15"><title>APS Agentic Dashboard</title>'
    . '<style>body{font-family:Arial,sans-serif;margin:24px;line-height:1.4} table{border-collapse:collapse;margin:8px 0;max-width:1200px} th,td{border:1px solid #ccc;padding:6px 8px;vertical-align:top} pre{background:#f7f7f7;padding:12px;border:1px solid #ddd;overflow:auto;white-space:pre-wrap} .muted{color:#555} .card{border:1px solid #ddd;padding:12px;margin:10px 0;border-radius:8px;background:#fff} .run{font-size:15px}</style></head><body>'
    . '<h1>APS Agentic Dashboard</h1>'
    . '<p class="muted">Generated: ' . $esc(date('Y-m-d H:i:s')) . ' | Local report only (no DB, no model) | auto-refresh 5 min</p>'
    . $banner
    . $currentActivityHtml
    . $modelHtml
    . $actionsHtml
    . '<h2>Backlog</h2><p>ready=' . $ready . ' done=' . $done . ' failed=' . $failed . ' skipped=' . $skipped . ' blocked=' . $blocked . ' | dirty_files=' . $dirtyCount . ' (' . $esc($dirtyLevel) . ')</p>'
    . ($dirtyCount > 0 ? '<p><b>Dirty top:</b> ' . $esc(implode(' | ', array_slice($git, 0, 5))) . '</p>' : '')
    . '<h2>Latest run</h2>' . $latestHtml
    . '<h2>Recent runs</h2><table><tr><th>Finished</th><th>Task</th><th>Result</th><th>Gates</th><th>Note</th></tr>' . ($rows ?: '<tr><td colspan="5">No runs yet</td></tr>') . '</table>'
    . '<h2>Dirty worktree / blockers</h2><p>Dirty files: ' . $dirtyCount . ' (' . $esc($dirtyLevel) . ')</p>' . ($dirtyCount > 0 ? '<p><b>Dirty top:</b> ' . $esc(implode(' | ', array_slice($git, 0, 8))) . '</p>' : '') . $dirtyHtml
    . '<h2>Health / Notify</h2>' . $healthHtml
    . '<h2>Watchdog</h2><pre>' . $esc($watchdog) . '</pre>'
    . '<h2>Discovery (latest)</h2><pre>' . $esc($discovery) . '</pre>'
    . '<h2>Last commits</h2><pre>' . $esc(implode(PHP_EOL, $commits)) . '</pre>'
    . '</body></html>';
@file_put_contents($tmp . '/agentic_dashboard.html', $html);
