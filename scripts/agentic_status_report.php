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

// Backlog ready count
$backlog = $root . '/docs/ai-team/BACKLOG.md';
$ready = 0; $done = 0; $failed = 0; $skipped = 0; $blocked = 0;
foreach ([$backlog, $root . '/docs/ai-team/BACKLOG_FUEL.md'] as $bf) {
    if (!is_file($bf)) continue;
    foreach (file($bf) ?: [] as $line) {
        if (preg_match('/\|\s*(ready|done|failed|skipped|blocked)\s*\|/i', $line, $m)) {
            $k = strtolower($m[1]);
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
$out[] = 'DIRTY_FILES=' . $dirtyCount . ' (' . $dirtyLevel . ')';
if ($dirtyCount > 0) {
    $out[] = 'DIRTY_TOP: ' . implode(' | ', array_slice($git, 0, 5));
}
$out[] = '';
$out[] = 'LAST COMMITS:';
foreach (array_slice($commits, 0, 5) as $c) $out[] = '  - ' . $c;

$watchdog = is_file($tmp . '/agentic_watchdog.txt') ? trim((string)file_get_contents($tmp . '/agentic_watchdog.txt')) : 'No watchdog report yet.';
$watchdogJson = is_file($tmp . '/agentic_watchdog.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_watchdog.json'), true) ?: []) : [];
$watchdogStatus = strtoupper((string)($watchdogJson['status'] ?? 'unknown'));
$watchdogReason = (string)($watchdogJson['reason'] ?? '');
$discovery = is_file($tmp . '/agentic_discovery_latest.md') ? trim((string)file_get_contents($tmp . '/agentic_discovery_latest.md')) : 'No discovery report yet.';
$discoveryJson = is_file($tmp . '/agentic_discovery.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_discovery.json'), true) ?: []) : [];
$modelGuard = is_file($tmp . '/opencode_quota_guard.json') ? (json_decode((string)file_get_contents($tmp . '/opencode_quota_guard.json'), true) ?: []) : [];
$modelLine = '';
if ($modelGuard) {
    $ok = [];
    foreach (($modelGuard['models'] ?? []) as $m => $info) { if (($info['status'] ?? '') === 'ok') $ok[] = $m; }
    $modelLine = 'models_ok=' . ($ok ? implode(', ', $ok) : 'none') . ' | working=' . ($modelGuard['working_model'] ?? 'none');
}

$out[] = 'WATCHDOG: ' . $watchdogStatus . ($watchdogReason ? ' | ' . $watchdogReason : '');
if ($modelLine !== '') $out[] = 'MODEL_GUARD: ' . $modelLine;
$actions = [];
if (in_array($watchdogStatus, ['STALE', 'SUSPECT_STUCK', 'UNKNOWN'], true)) $actions[] = 'WATCHDOG ' . $watchdogStatus . ': ' . ($watchdogReason ?: 'check watchdog report');
else $actions[] = 'WATCHDOG OK: no stale/stuck loop detected';
$readyCount = (int)($discoveryJson['ready'] ?? $ready);
$actions[] = $readyCount > 0 ? ('BACKLOG READY=' . $readyCount . ': loop has safe work to pick') : 'BACKLOG READY=0: add 1-2 low-risk allowlisted tasks';
$actions[] = 'LAST RUN: task=' . ($latestData['task'] ?? 'none') . ' result=' . ($latestData['result'] ?? 'unknown') . ' (' . substr((string)($latestData['note'] ?? ''), 0, 100) . ')';
$out[] = '';
$out[] = 'TOP ACTIONS:';
foreach (array_slice($actions, 0, 3) as $i => $a) $out[] = '  ' . ($i + 1) . '. ' . $a;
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
if (in_array($watchdogStatus, ['STALE', 'SUSPECT_STUCK', 'UNKNOWN'], true)) $bannerColor = '#b42318';
$banner = '<div style="padding:10px 12px;border:1px solid ' . $bannerColor . ';color:' . $bannerColor . ';font-weight:bold;margin:10px 0;">WATCHDOG: ' . $esc($watchdogStatus) . ($watchdogReason ? ' - ' . $esc($watchdogReason) : '') . '</div>';
$modelHtml = $modelLine ? '<p><b>Model guard:</b> ' . $esc($modelLine) . '</p>' : '';
$actionsHtml = '<h2>Top actions</h2><ol>';
foreach (array_slice($actions, 0, 3) as $a) $actionsHtml .= '<li>' . $esc($a) . '</li>';
$actionsHtml .= '</ol>';
$html = '<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="refresh" content="300"><title>APS Agentic Dashboard</title>'
    . '<style>body{font-family:Arial,sans-serif;margin:24px;line-height:1.4} table{border-collapse:collapse;margin:8px 0;max-width:1200px} th,td{border:1px solid #ccc;padding:6px 8px;vertical-align:top} pre{background:#f7f7f7;padding:12px;border:1px solid #ddd;overflow:auto;white-space:pre-wrap} .muted{color:#555}</style></head><body>'
    . '<h1>APS Agentic Dashboard</h1>'
    . '<p class="muted">Generated: ' . $esc(date('Y-m-d H:i:s')) . ' | Local report only (no DB, no model) | auto-refresh 5 min</p>'
    . $banner
    . $modelHtml
    . $actionsHtml
    . '<h2>Backlog</h2><p>ready=' . $ready . ' done=' . $done . ' failed=' . $failed . ' skipped=' . $skipped . ' blocked=' . $blocked . ' | dirty_files=' . $dirtyCount . ' (' . $esc($dirtyLevel) . ')</p>'
    . ($dirtyCount > 0 ? '<p><b>Dirty top:</b> ' . $esc(implode(' | ', array_slice($git, 0, 5))) . '</p>' : '')
    . '<h2>Latest run</h2>' . $latestHtml
    . '<h2>Recent runs</h2><table><tr><th>Finished</th><th>Task</th><th>Result</th><th>Gates</th><th>Note</th></tr>' . ($rows ?: '<tr><td colspan="5">No runs yet</td></tr>') . '</table>'
    . '<h2>Watchdog</h2><pre>' . $esc($watchdog) . '</pre>'
    . '<h2>Discovery (latest)</h2><pre>' . $esc($discovery) . '</pre>'
    . '<h2>Last commits</h2><pre>' . $esc(implode(PHP_EOL, $commits)) . '</pre>'
    . '</body></html>';
@file_put_contents($tmp . '/agentic_dashboard.html', $html);
