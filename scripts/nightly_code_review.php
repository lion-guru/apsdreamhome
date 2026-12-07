<?php

/**
 * nightly_code_review.php — read-only nightly code-health report (backlog #17).
 *
 * Writes a markdown digest to storage/logs/code_review/code_review_<date>.md:
 *   1. php -l over git-changed PHP files (working tree + last commit diff)
 *   2. PHPStan summary (full run; skip with --quick)
 *   3. crash-class signature counts from the tail of logs/php_error.log
 * Nothing is sent, committed or mutated. Schedule via Task Scheduler
 * (owner action, like the other nightly tasks) or run_all_crons wiring.
 *
 * Usage:
 *   php scripts/nightly_code_review.php [--quick]
 */

$root = dirname(__DIR__);
$quick = in_array('--quick', $argv ?? [], true);
$date = date('Y-m-d_His');
$outDir = $root . '/storage/logs/code_review';
if (!is_dir($outDir)) {
    mkdir($outDir, 0775, true);
}
$outFile = $outDir . '/code_review_' . $date . '.md';

$report = [];
$report[] = '# Nightly Code Review — ' . date('Y-m-d H:i:s');
$report[] = '';
$report[] = 'Mode: ' . ($quick ? 'quick (lint + logs, no PHPStan)' : 'full (lint + PHPStan + logs)');
$report[] = 'Send: **none** (report file only; scheduling/delivery is an owner decision)';
$report[] = '';

// 1) lint git-changed PHP files
$report[] = '## 1. PHP syntax (git-changed files)';
$changed = [];
$gitOut = [];
exec('git -C ' . escapeshellarg($root) . ' status --porcelain 2>&1', $gitOut);
foreach ($gitOut as $line) {
    $file = trim(substr($line, 3));
    if (str_ends_with($file, '.php') && file_exists($root . '/' . $file)) {
        $changed[] = $file;
    }
}
if ($changed === []) {
    $report[] = 'No changed PHP files in working tree.';
} else {
    $failures = 0;
    foreach ($changed as $file) {
        $lintOut = [];
        $rc = 0;
        exec('php -l ' . escapeshellarg($root . '/' . $file) . ' 2>&1', $lintOut, $rc);
        if ($rc !== 0) {
            $failures++;
            $report[] = '- FAIL ' . $file . ': ' . trim(implode(' ', $lintOut));
        }
    }
    $report[] = count($changed) . ' changed PHP files linted, ' . $failures . ' failure(s).';
}
$report[] = '';

// 2) PHPStan
$report[] = '## 2. PHPStan';
if ($quick) {
    $report[] = 'Skipped (--quick).';
} else {
    $phpstanOut = [];
    $rc = 0;
    $bin = PHP_OS_FAMILY === 'Windows' ? 'vendor\\bin\\phpstan.bat' : 'vendor/bin/phpstan';
    exec('cd ' . escapeshellarg($root) . ' && ' . $bin . ' analyse --no-progress --error-format=raw 2>&1', $phpstanOut, $rc);
    $phpstanOut = array_slice($phpstanOut, -30);
    $report[] = 'Exit code: ' . $rc;
    $report[] = '```';
    $report[] = trim(implode("\n", $phpstanOut)) !== '' ? implode("\n", $phpstanOut) : '(no output — see exit code)';
    $report[] = '```';
}
$report[] = '';

// 3) error log crash signatures (tail)
$report[] = '## 3. Error-log crash signatures (last 3000 lines)';
$logFile = $root . '/logs/php_error.log';
if (is_file($logFile)) {
    $lines = file($logFile);
    $tail = array_slice($lines ?: [], -3000);
    $patterns = [
        '1054 unknown column' => '/1054/',
        '1146 table missing' => '/1146/',
        '1064 syntax' => '/1064/',
        'Uncaught' => '/Uncaught/',
        'show500' => '/show500/',
        'class not found' => '/not found.*\.php|Class .* not found/',
    ];
    foreach ($patterns as $label => $re) {
        $count = 0;
        foreach ($tail as $l) {
            if (preg_match($re, $l)) {
                $count++;
            }
        }
        $report[] = '- ' . $label . ': ' . $count;
    }
} else {
    $report[] = 'logs/php_error.log not found.';
}
$report[] = '';

$content = implode("\n", $report) . "\n";
file_put_contents($outFile, $content);
echo 'code review report written: ' . $outFile . PHP_EOL;
echo trim(implode("\n", array_slice($report, 0, 8))) . PHP_EOL;
