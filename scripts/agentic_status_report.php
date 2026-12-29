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

$statusBadge = function(string $txt) use ($esc): string {
    $t = strtolower($txt);
    $bg = '#475569'; $fg = '#fff';
    if (in_array($t, ['done','ok','pass','ready'], true)) { $bg='#16a34a'; }
    elseif (in_array($t, ['running'], true)) { $bg='#2563eb'; }
    elseif (in_array($t, ['warn','degraded','blocked','skipped','dry_run','suspect_stuck'], true)) { $bg='#d97706'; }
    elseif (in_array($t, ['fail','failed','stale','aborted','unknown','error'], true)) { $bg='#dc2626'; }
    return '<span style="display:inline-block;padding:2px 10px;border-radius:999px;background:'.$bg.';color:'.$fg.';font-size:12px;font-weight:700">'. $esc($txt) .'</span>';
};

$stage = (string)($heartbeat['stage'] ?? 'n/a');
$hbTask = (string)($heartbeat['task'] ?? 'none');
$hbPid = (string)($heartbeat['pid'] ?? 'n/a');
$hbAt = (string)($heartbeat['at'] ?? '');
$lastResult = (string)($latestData['result'] ?? 'unknown');
$lastTask = (string)($latestData['task'] ?? 'none');
$lastNote = (string)($latestData['note'] ?? '');

$cards = '';
$cards .= '<div class="card"><div class="k">Watchdog</div><div class="v">'.$statusBadge($watchdogStatus).'</div><div class="muted">'.$esc($watchdogReason).'</div></div>';
$cards .= '<div class="card"><div class="k">Health</div><div class="v">'.$statusBadge($healthStatus).'</div><div class="muted">fails='.count($healthFails).' warns='.count($healthWarns).'</div></div>';
$cards .= '<div class="card"><div class="k">Backlog Ready</div><div class="v" style="font-size:28px;font-weight:800">'.$ready.'</div><div class="muted">done='.$done.' blocked='.$blocked.' skipped='.$skipped.'</div></div>';
$cards .= '<div class="card"><div class="k">Last Run</div><div class="v">'.$statusBadge($lastResult).'</div><div class="muted">'.$esc($lastTask).'</div></div>';
$cards .= '<div class="card"><div class="k">Dirty Files</div><div class="v" style="font-size:28px;font-weight:800;color:'.($dirtyCount>20?'#b42318':($dirtyCount>0?'#b54708':'#1a7f37')).'">'.$dirtyCount.'</div><div class="muted">'.$esc($dirtyLevel).'</div></div>';
$cards .= '<div class="card"><div class="k">Alerts</div><div class="v" style="font-size:28px;font-weight:800;color:'.(count($notifyAlerts)?'#b42318':'#1a7f37').'">'.count($notifyAlerts).'</div><div class="muted">notify dry-run</div></div>';

$activity = '<div class="panel"><h2>Current Activity <span class="muted">(kaun kya kar raha hai)</span></h2>';
$activity .= '<div class="grid2">';
$activity .= '<div><table class="kv"><tr><th>Watchdog</th><td>'.$statusBadge($watchdogStatus).' '.$esc($watchdogReason).'</td></tr>';
$activity .= '<tr><th>Current/Last Stage</th><td><b>'.$esc($stage).'</b> <span class="muted">(start → preflight → plan → build → postflight)</span></td></tr>';
$activity .= '<tr><th>Task</th><td>'.$esc($hbTask !== '' ? $hbTask : $lastTask).'</td></tr>';
$activity .= '<tr><th>PID / Age</th><td>'.$esc($hbPid).' / '.$esc((string)($hbAgeMin ?? 'n/a')).' min</td></tr>';
$activity .= '<tr><th>Heartbeat At</th><td>'.$esc($hbAt).'</td></tr>';
$activity .= '<tr><th>Last Result</th><td>'.$statusBadge($lastResult).' '.$esc($lastTask).'</td></tr>';
$activity .= '<tr><th>Last Note</th><td>'.$esc($lastNote).'</td></tr></table></div>';
$activity .= '<div><div class="muted" style="margin-bottom:8px"><b>Agent flow</b></div>
<ol style="margin-top:0">
<li><b>Coordinator</b> — sirf tab jab ready task na ho (safe backlog suggestion).</li>
<li><b>Architect</b> — plan banata hai, code edit nahi.</li>
<li><b>Build</b> — sirf allowlisted files me change.</li>
<li><b>Local Gates</b> — php-l/phpstan/offload + scope/rollback.</li>
</ol>
<div class="muted">Run detail: <code>storage/app/tmp/agentic_runs/&lt;run&gt;/summary.json</code></div>
</div></div></div>';

$actionsHtml = '<div class="panel"><h2>Top Actions</h2><ol>';
foreach (array_slice($actions, 0, 6) as $a) $actionsHtml .= '<li>'.$esc($a).'</li>';
$actionsHtml .= '</ol></div>';

$dirtyHtml2 = '<div class="panel"><h2>Dirty Worktree / Blockers</h2><p>Dirty files: <b>'.$dirtyCount.'</b> ('.$esc($dirtyLevel).')</p>';
if ($dirtyCount > 0) $dirtyHtml2 .= '<p><b>Top dirty:</b> '.$esc(implode(' | ', array_slice($git, 0, 8))).'</p>';
if ($dirtyAllowlisted) {
    $dirtyHtml2 .= '<p><b>Dirty allowlisted ready tasks (loop skip karega):</b></p><ul>';
    foreach (array_slice($dirtyAllowlisted, 0, 10) as $d) $dirtyHtml2 .= '<li>'.$esc($d).'</li>';
    $dirtyHtml2 .= '</ul><p class="muted">Reason code: parallel_or_inflight dirty allowlist. Commit/clean owner flow se.</p>';
} else {
    $dirtyHtml2 .= '<p class="muted">No ready-task allowlist conflict detected.</p>';
}
$dirtyHtml2 .= '</div>';

$healthRows = '';
foreach (($healthJson['checks'] ?? []) as $c) {
    $st = (string)($c['status'] ?? ''); $nm = (string)($c['name'] ?? ''); $msg = (string)($c['msg'] ?? '');
    $healthRows .= '<tr><td>'.$esc($nm).'</td><td>'.$statusBadge($st).'</td><td>'.$esc($msg).'</td></tr>';
}
$taskRows = '';
foreach (array_slice((array)($healthJson['task_health'] ?? []), 0, 20) as $t) {
    $taskRows .= '<tr><td>'.$esc((string)($t['name']??'')).'</td><td>'.$esc((string)($t['status']??'')).'</td><td>'.$esc((string)($t['next_run']??'')).'</td></tr>';
}
$healthPanel = '<div class="panel"><h2>Health / Notify</h2><p>Status: '.$statusBadge($healthStatus).' fails='.count($healthFails).' warns='.count($healthWarns).'</p>';
if ($healthFails) $healthPanel .= '<p><b>Fails:</b> '.$esc(implode('; ', $healthFails)).'</p>';
if ($healthWarns) $healthPanel .= '<p><b>Warns:</b> '.$esc(implode('; ', $healthWarns)).'</p>';
if ($notifyAlerts) { $healthPanel .= '<p><b>Notify alerts:</b></p><ul>'; foreach (array_slice($notifyAlerts,0,8) as $a) $healthPanel .= '<li>'.$esc($a).'</li>'; $healthPanel .= '</ul>'; }
if ($healthRows) $healthPanel .= '<table><tr><th>Check</th><th>Status</th><th>Message</th></tr>'.$healthRows.'</table>';
if ($taskRows) $healthPanel .= '<details style="margin-top:10px"><summary><b>Scheduled tasks</b></summary><table><tr><th>Task</th><th>Status</th><th>Next run</th></tr>'.$taskRows.'</table></details>';
$healthPanel .= '</div>';

$runsRows = '';
foreach ($recent as $j) {
    $runsRows .= '<tr><td>'.$esc($j['finished_at'] ?? $j['started_at'] ?? '').'</td><td>'.$esc($j['task'] ?? 'none').'</td><td>'.$statusBadge((string)($j['result'] ?? '')).'</td><td>'.$esc($j['gates_post'] ?? $j['gates_pre'] ?? '').'</td><td>'.$esc($j['note'] ?? '').'</td></tr>';
}

$latestPanel = '<div class="panel"><h2>Latest Run</h2>' . $latestHtml . '</div>';
$recentPanel = '<div class="panel"><h2>Recent Runs</h2><table><tr><th>Finished</th><th>Task</th><th>Result</th><th>Gates</th><th>Note</th></tr>' . ($runsRows ?: '<tr><td colspan="5">No runs yet</td></tr>') . '</table></div>';
$quick = '<div class="panel"><h2>Quick Commands</h2><pre>scripts\\run_morning_check.cmd
php scripts/agentic_status_report.php
php scripts/agentic_loop.php --dry-run
php scripts/agentic_task_requeue.php --id=A257 --apply
php scripts/agentic_cleanup_runs.php --days=1 --include-no-summary</pre>
<p class="muted">Artifacts: <code>storage/app/tmp/agentic_runs/&lt;run&gt;/</code> | Latest: <code>storage/app/tmp/agentic_latest.json</code> | Heartbeat: <code>storage/app/tmp/agentic_heartbeat.json</code></p></div>';

$html = '<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="refresh" content="15"><title>APS Agentic Dashboard</title>'
    . '<style>
body{font-family:Segoe UI,Arial,sans-serif;margin:20px;line-height:1.45;background:#f6f8fb;color:#17202a}
h1{margin:0 0 6px 0} h2{margin:0 0 10px 0;font-size:18px}
.muted{color:#5b6470}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:14px 0}
.card{background:#fff;border:1px solid #dbe3ee;border-radius:12px;padding:14px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
.card .k{font-size:12px;color:#5b6470;text-transform:uppercase;letter-spacing:.04em}
.card .v{margin-top:6px}
.panel{background:#fff;border:1px solid #dbe3ee;border-radius:12px;padding:16px;margin:14px 0;box-shadow:0 1px 2px rgba(0,0,0,.04)}
.grid2{display:grid;grid-template-columns:1.2fr .8fr;gap:16px}
table{border-collapse:collapse;margin:8px 0;width:100%;max-width:100%} th,td{border:1px solid #dbe3ee;padding:7px 8px;vertical-align:top;font-size:13px} th{background:#f3f6fa;text-align:left}
pre{background:#f7f7f9;padding:12px;border:1px solid #e5e7eb;overflow:auto;white-space:pre-wrap;border-radius:8px}
.kv th{width:180px}
.banner{padding:12px 14px;border-radius:10px;color:#fff;font-weight:700;margin:12px 0}
@media (max-width:900px){.grid2{grid-template-columns:1fr}}
</style></head><body>'
    . '<h1>APS Agentic Dashboard</h1>'
    . '<p class="muted">Generated: ' . $esc(date('Y-m-d H:i:s')) . ' | Local read-only report | auto-refresh 15s</p>'
    . '<div class="banner" style="background:'.$bannerColor.'">WATCHDOG: '.$esc($watchdogStatus).' | HEALTH: '.$esc($healthStatus).' | READY: '.$ready.' | DIRTY: '.$dirtyCount.' | ALERTS: '.count($notifyAlerts).'</div>'
    . '<div class="grid">'.$cards.'</div>'
    . $activity
    . $actionsHtml
    . '<div class="grid2">'.$latestPanel.$quick.'</div>'
    . $recentPanel
    . $dirtyHtml2
    . $healthPanel
    . '<div class="panel"><h2>Watchdog</h2><pre>' . $esc($watchdog) . '</pre></div>'
    . '<div class="panel"><h2>Discovery (latest)</h2><pre>' . $esc($discovery) . '</pre></div>'
    . '<div class="panel"><h2>Last commits</h2><pre>' . $esc(implode(PHP_EOL, $commits)) . '</pre></div>'
    . '</body></html>';
@file_put_contents($tmp . '/agentic_dashboard.html', $html);
