<?php
/**
 * APS Agentic Loop - compact status report + morning dashboard (no model, no DB).
 * Usage: php scripts/agentic_status_report.php
 */
$root = dirname(__DIR__);
$tmp = $root . '/storage/app/tmp';
$latest = $tmp . '/agentic_latest.json';
$runsDir = $tmp . '/agentic_runs';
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
if (is_file($backlog)) {
    foreach (file($backlog) ?: [] as $line) {
        if (preg_match('/\|\s*(ready|done|failed|skipped|blocked)\s*\|/i', $line, $m)) {
            $k = strtolower($m[1]);
            if (isset($$k)) $$k++;
        }
    }
}
$out[] = '';
$out[] = "BACKLOG: ready=$ready done=$done failed=$failed skipped=$skipped blocked=$blocked";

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
$html = '<!doctype html><html><head><meta charset="utf-8"><title>APS Agentic Dashboard</title>'
    . '<style>body{font-family:Arial,sans-serif;margin:24px;line-height:1.4} table{border-collapse:collapse;margin:8px 0;max-width:1200px} th,td{border:1px solid #ccc;padding:6px 8px;vertical-align:top} .ok{color:#0a7a2f}.bad{color:#b00020}.muted{color:#555}</style></head><body>'
    . '<h1>APS Agentic Dashboard</h1>'
    . '<p class="muted">Generated: ' . $esc(date('Y-m-d H:i:s')) . ' | Local report only (no DB, no model)</p>'
    . '<h2>Backlog</h2><p>ready=' . $ready . ' done=' . $done . ' failed=' . $failed . ' skipped=' . $skipped . ' blocked=' . $blocked . '</p>'
    . '<h2>Latest run</h2>' . $latestHtml
    . '<h2>Recent runs</h2><table><tr><th>Finished</th><th>Task</th><th>Result</th><th>Gates</th><th>Note</th></tr>' . ($rows ?: '<tr><td colspan="5">No runs yet</td></tr>') . '</table>'
    . '<p class="muted">Sources: storage/app/tmp/agentic_latest.json, storage/app/tmp/agentic_runs/*/summary.json</p>'
    . '</body></html>';
@file_put_contents($tmp . '/agentic_dashboard.html', $html);
