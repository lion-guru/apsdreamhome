<?php
/**
 * Safe unstick helper (manual). Shows stuck-run evidence and candidate PIDs.
 * Kills ONLY after explicit YES confirmation.
 */
$root = dirname(__DIR__);
$tmp = $root . '/storage/app/tmp';
$wd = is_file($tmp . '/agentic_watchdog.json') ? (json_decode((string)file_get_contents($tmp . '/agentic_watchdog.json'), true) ?: []) : [];
echo "APS AGENTIC UNSTICK (manual, safe)\n";
echo "==================================\n";
echo "watchdog_status=" . ($wd['status'] ?? 'unknown') . "\n";
echo "reason=" . ($wd['reason'] ?? '') . "\n";
$procs = is_array($wd['processes'] ?? null) ? $wd['processes'] : [];
if (!$procs) { echo "No agentic_loop.php candidate processes from watchdog.\n"; exit(0); }
foreach ($procs as $p) {
    echo "CANDIDATE PID=" . ($p['pid'] ?? '') . " started=" . ($p['started'] ?? '') . " cmd=" . ($p['cmd'] ?? '') . "\n";
}
echo "\nThis will terminate ONLY the listed PID(s) after confirmation.\n";
echo "Type YES to terminate, anything else to cancel: ";
$answer = strtoupper(trim((string)fgets(STDIN)));
if ($answer !== 'YES') { echo "Cancelled.\n"; exit(0); }
foreach ($procs as $p) {
    $pid = (int)($p['pid'] ?? 0);
    if ($pid <= 0) continue;
    echo "Terminating PID $pid...\n";
    if (stripos(PHP_OS_FAMILY, 'Windows') !== false) {
        @exec('taskkill /T /F /PID ' . $pid . ' 2>&1', $out, $rc);
        echo implode("\n", $out) . "\n";
    } else {
        @exec('kill -9 ' . $pid . ' 2>&1', $out, $rc);
        echo implode("\n", $out) . "\n";
    }
}
echo "Done. Re-run watchdog/morning check.\n";
