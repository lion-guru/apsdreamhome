<?php
/**
 * Token Guard — decide if an AI model call is actually needed.
 * Runs 100% on PC, zero API tokens.
 *
 * Usage:
 *   php scripts/token_guard.php "What should I do?"            # quick check
 *   php scripts/token_guard.php --file docs/DEBUGGING.md       # check a file
 *
 * Output: LOCAL_OK (handle yourself) | NEED_MODEL (call AI)
 */
$root = dirname(__DIR__);
chdir($root);
$question = $argv[1] ?? '';
$file = null;
if (isset($argv[1]) && $argv[1] === '--file' && isset($argv[2])) {
    $file = $argv[2];
    $question = '';
}

$decision = 'NEED_MODEL';
$reasons = [];

// 1. Syntax-only questions -> php -l locally
if (preg_match('/(syntax|parse error|unexpected|php -l)/i', $question)) {
    $decision = 'LOCAL_OK';
    $reasons[] = 'PHP syntax check: run php -l locally';
}

// 2. Git diff / changed files -> local_summary handles it
if (preg_match('/(diff|changed|modified|what did i change|git status)/i', $question)) {
    $decision = 'LOCAL_OK';
    $reasons[] = 'Git changes: run git diff --stat locally';
}

// 3. Error log triage -> local_offload handles it
if (preg_match('/(error.log|crash|500|fatal|exception)/i', $question)) {
    $decision = 'LOCAL_OK';
    $reasons[] = 'Error triage: run php scripts/local_offload.php --deep locally';
}

// 4. File exists check -> local filesystem
if ($file && is_file($root . '/' . $file)) {
    $decision = 'LOCAL_OK';
    $reasons[] = "File {$file} exists — read it directly";
}

// 5. How-to / config questions -> check docs first
if (preg_match('/(how do i|configure|setup|install)/i', $question)) {
    $docs = glob('docs/*.md');
    $found = false;
    foreach ($docs as $d) {
        $content = @file_get_contents($d) ?: '';
        if (stripos($content, strtolower($question)) !== false) {
            $found = true;
            break;
        }
    }
    if ($found) {
        $decision = 'LOCAL_OK';
        $reasons[] = 'Answer likely in docs/ — read local markdown';
    }
}

echo "DECISION: {$decision}\n";
if ($reasons) {
    echo "REASONS:\n";
    foreach ($reasons as $r) {
        echo "  - {$r}\n";
    }
}

exit($decision === 'LOCAL_OK' ? 0 : 1);
