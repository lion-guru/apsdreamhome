<?php
/**
 * Safe cleanup for old agentic run artifacts (temp only).
 * Default: DRY RUN. Deletes only storage/app/tmp/agentic_runs/* older than N days.
 * Usage:
 *   php scripts/agentic_cleanup_runs.php
 *   php scripts/agentic_cleanup_runs.php --days=14 --delete
 *   php scripts/agentic_cleanup_runs.php --days=14 --delete --include-no-summary
 */
$root = dirname(__DIR__);
$runsDir = $root . '/storage/app/tmp/agentic_runs';
$days = 14;
$delete = false;
$includeNoSummary = false;
foreach (array_slice($argv ?? [], 1) as $arg) {
    if (preg_match('/^--days=(\d+)$/', $arg, $m)) $days = max(1, (int)$m[1]);
    if ($arg === '--delete') $delete = true;
    if ($arg === '--include-no-summary') $includeNoSummary = true;
}
if (!is_dir($runsDir)) { echo "No runs dir\n"; exit(0); }
$cutoff = time() - ($days * 86400);
$candidates = [];
foreach (glob($runsDir . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
    $mtime = @filemtime($dir) ?: 0;
    if ($mtime >= $cutoff) continue;
    $hasSummary = is_file($dir . '/summary.json');
    if (!$hasSummary && !$includeNoSummary) continue;
    $candidates[] = ['dir' => $dir, 'name' => basename($dir), 'mtime' => date('c', $mtime), 'has_summary' => $hasSummary];
}
echo "AGENTIC CLEANUP " . ($delete ? 'DELETE' : 'DRY_RUN') . " days=$days include_no_summary=" . ($includeNoSummary ? 'yes' : 'no') . "\n";
echo "candidates=" . count($candidates) . "\n";
foreach ($candidates as $c) {
    echo "- " . $c['name'] . " mtime=" . $c['mtime'] . " has_summary=" . ($c['has_summary'] ? 'yes' : 'no') . "\n";
    if ($delete) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($c['dir'], FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) { $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
        @rmdir($c['dir']);
        echo "  deleted\n";
    }
}
echo "done\n";
