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
$dash = $root . '/storage/app/tmp/agentic_dashboard.html';
echo "\nDASHBOARD: $dash\n";
echo "OPEN: file:///" . str_replace('\\', '/', $dash) . "\n";
