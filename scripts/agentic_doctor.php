<?php
/**
 * APS Agentic Doctor - one-shot local morning check (read-only).
 * Runs watchdog + discovery + status report and prints key actions.
 */
$root = dirname(__DIR__);
$php = PHP_BINARY;
$steps = [
    ['watchdog', $php . ' ' . escapeshellarg($root . '/scripts/agentic_watchdog.php')],
    ['discovery', $php . ' ' . escapeshellarg($root . '/scripts/agentic_discovery.php')],
    ['status', $php . ' ' . escapeshellarg($root . '/scripts/agentic_status_report.php')],
    ['health', $php . ' ' . escapeshellarg($root . '/scripts/agentic_health_check.php')],
    ['notify', $php . ' ' . escapeshellarg($root . '/scripts/agentic_notify.php')],
];
foreach ($steps as [$name, $cmd]) {
    echo "\n=== DOCTOR: $name ===\n";
    $out = [];
    @exec($cmd . ' 2>&1', $out);
    // keep output compact; each script already writes its own report file
    $lines = $out;
    $tail = array_slice($lines, -12);
    echo implode(PHP_EOL, $tail) . PHP_EOL;
}
// --- compact morning digest (top 3 actionable lines) ----------------------
$tmp = $root . '/storage/app/tmp';
$actions = [];
$wd = is_file($tmp . '/agentic_watchdog.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_watchdog.json'), true) ?: []) : [];
$latest = is_file($tmp . '/agentic_latest.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_latest.json'), true) ?: []) : [];
$disc = is_file($tmp . '/agentic_discovery.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_discovery.json'), true) ?: []) : [];

$wdStatus = strtoupper((string)($wd['status'] ?? 'UNKNOWN'));
if ($wdStatus === 'SUSPECT_STUCK') {
    $actions[] = 'WATCHDOG SUSPECT_STUCK: confirm PID/heartbeat before kill; see agentic_watchdog.txt.';
} elseif ($wdStatus === 'STALE') {
    $actions[] = 'WATCHDOG STALE: no running loop process; check scheduler log and ready backlog tasks.';
} else {
    $actions[] = 'WATCHDOG OK: no stuck/stale loop detected.';
}

$ready = (int)($disc['ready'] ?? 0);
if ($ready > 0) {
    $actions[] = 'BACKLOG READY=' . $ready . ' (fuel/backlog has executable safe tasks).';
} else {
    $actions[] = 'BACKLOG READY=0: add 1-2 low-risk allowlisted tasks to BACKLOG_FUEL.md/BACKLOG.md.';
}

$last = (string)($latest['result'] ?? 'unknown');
$lastTask = (string)($latest['task'] ?? 'none');
$actions[] = 'LAST RUN: task=' . $lastTask . ' result=' . $last . ' (' . substr((string)($latest['note'] ?? ''), 0, 100) . ')';

echo "\n=== TOP ACTIONS ===\n";
foreach (array_slice($actions, 0, 3) as $i => $a) {
    echo ($i + 1) . '. ' . $a . "\n";
}

$dash = $root . '/storage/app/tmp/agentic_dashboard.html';
echo "\nDASHBOARD: $dash\n";
echo "OPEN: file:///" . str_replace('\\', '/', $dash) . "\n";
