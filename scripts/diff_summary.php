<?php
/**
 * Local Diff Summary — summarize git changes without sending anything to AI.
 * Zero tokens. Use this BEFORE asking a model "what changed?"
 *
 * Usage:
 *   php scripts/diff_summary.php              # working tree vs HEAD
 *   php scripts/diff_summary.php --staged     # staged changes
 *   php scripts/diff_summary.php --file x.php # single file
 */
$root = dirname(__DIR__);
chdir($root);
$staged = in_array('--staged', $argv, true);
$singleFile = null;
foreach ($argv as $a) {
    if (strpos($a, '--file=') === 0) { $singleFile = substr($a, strlen('--file=')); }
}

function runCmd(string $cmd): string {
    $o = []; $c = 0; @exec($cmd . ' 2>&1', $o, $c);
    return implode("\n", $o);
}

$gitCmd = 'git diff';
if ($staged) { $gitCmd .= ' --cached'; }
if ($singleFile) { $gitCmd .= ' -- ' . escapeshellarg($singleFile); }

$diff = runCmd($gitCmd);
$stat = runCmd('git diff --stat' . ($staged ? ' --cached' : '') . ($singleFile ? ' -- ' . escapeshellarg($singleFile) : ''));

echo "=== GIT STAT ===\n";
echo trim($stat ?: '(no changes)') . "\n\n";

echo "=== DIFF (first 60 lines, local only) ===\n";
$lines = explode("\n", $diff);
$show = array_slice($lines, 0, 60);
echo implode("\n", $show) . "\n";
if (count($lines) > 60) {
    $remaining = count($lines) - 60;
    echo "\n... ({$remaining} more lines truncated)\n";
}

echo "\n=== FILES CHANGED ===\n";
$files = runCmd('git diff --name-only' . ($staged ? ' --cached' : ''));
echo trim($files ?: '(none)') . "\n";

exit(0);
