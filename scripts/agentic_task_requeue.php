<?php
/**
 * APS Agentic Task Requeue Helper (local, no DB, no model).
 * Lists blocked/failed/skipped backlog tasks and can requeue ONE task to ready.
 *
 * Usage:
 *   php scripts/agentic_task_requeue.php                 # list candidates
 *   php scripts/agentic_task_requeue.php --id=A257       # dry-run show change
 *   php scripts/agentic_task_requeue.php --id=A257 --apply  # apply status -> ready
 */
$root = dirname(__DIR__);
$files = [$root . '/docs/ai-team/BACKLOG.md', $root . '/docs/ai-team/BACKLOG_FUEL.md'];
$id = '';
$apply = false;
foreach (array_slice($argv ?? [], 1) as $arg) {
    if (preg_match('/^--id=(A\d+)$/i', $arg, $m)) $id = strtoupper($m[1]);
    if ($arg === '--apply') $apply = true;
}
$candidates = [];
foreach ($files as $bf) {
    if (!is_file($bf)) continue;
    foreach (file($bf) ?: [] as $line) {
        if (!preg_match('/^\|\s*([AF]\d+)\s*\|(.*?)\|\s*(low|medium|high)\s*\|([^|]*?)\|\s*(ready|blocked|failed|skipped|in_progress|done)\s*\|/i', $line, $m)) continue;
        $status = strtolower(trim($m[5]));
        $row = ['id' => strtoupper(trim($m[1])), 'status' => $status, 'risk' => strtolower(trim($m[3])), 'allow' => trim($m[4]), 'title' => trim($m[2]), 'file' => $bf, 'line' => rtrim($line, "\r\n")];
        if (in_array($status, ['blocked','failed','skipped'], true)) $candidates[] = $row;
        if ($id !== '' && $row['id'] === $id) $match = $row;
    }
}

if ($id === '') {
    echo "REQUEUE CANDIDATES (blocked/failed/skipped)\n";
    foreach ($candidates as $c) echo "- {$c['id']} [{$c['status']}] risk={$c['risk']} allow={$c['allow']} | " . substr($c['title'],0,120) . "\n";
    if (!$candidates) echo "(none)\n";
    echo "\nUsage: php scripts/agentic_task_requeue.php --id=A257 --apply\n";
    exit(0);
}

if (!isset($match)) { fwrite(STDERR, "TASK_NOT_FOUND: $id\n"); exit(1); }
if (!in_array($match['status'], ['blocked','failed','skipped'], true)) {
    fwrite(STDERR, "TASK_NOT_REQUEUEABLE: {$match['id']} status={$match['status']}\n"); exit(1);
}
if (strtolower($match['risk']) !== 'low') {
    fwrite(STDERR, "REFUSED: only low-risk tasks can be requeued by this helper ({$match['id']} risk={$match['risk']})\n");
    exit(1);
}

$newLine = preg_replace('/\|\s*(blocked|failed|skipped)\s*\|/i', '| ready |', $match['line'], 1);
if (!is_string($newLine) || $newLine === $match['line']) { fwrite(STDERR, "REPLACE_FAILED\n"); exit(1); }

echo "TASK: {$match['id']}\n";
echo "FILE: {$match['file']}\n";
echo "FROM: {$match['status']}\n";
echo "TO:   ready\n";
echo "ALLOW: {$match['allow']}\n";
echo "MODE: " . ($apply ? 'APPLY' : 'DRY_RUN') . "\n";

if (!$apply) {
    echo "DRY_RUN ONLY. Re-run with --apply to change backlog status.\n";
    exit(0);
}

$text = (string)file_get_contents($match['file']);
if (strpos($text, $match['line']) === false) { fwrite(STDERR, "LINE_NOT_FOUND_IN_FILE (file changed)\n"); exit(1); }
file_put_contents($match['file'], str_replace($match['line'], $newLine, $text));
echo "APPLIED: {$match['id']} -> ready\n";
