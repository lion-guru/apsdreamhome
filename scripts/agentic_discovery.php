<?php
/**
 * APS Agentic Discovery - local, no model, no DB writes.
 * Finds next-work signals and writes a draft queue for owner/agent review.
 * Usage: php scripts/agentic_discovery.php
 */
$root = dirname(__DIR__);
$tmp = $root . '/storage/app/tmp';
if (!is_dir($tmp)) @mkdir($tmp, 0777, true);
$out = [];
$out[] = '# APS Agentic Discovery ' . date('Y-m-d H:i:s');
$out[] = '';
$out[] = 'Local-only scan. No model, no DB writes, no app behavior changes.';
$out[] = '';

// 1) Backlog readiness
$backlog = $root . '/docs/ai-team/BACKLOG.md';
$ready = 0; $blocked = 0; $failed = 0; $readyLines = [];
if (is_file($backlog)) {
    foreach (file($backlog) ?: [] as $line) {
        if (preg_match('/^\|\s*(A\d+)\s*\|([^|]*)\|\s*(\w+)\s*\|([^|]*)\|\s*(ready|blocked|failed)\s*\|/i', $line, $m)) {
            $status = strtolower(trim($m[5]));
            if ($status === 'ready') { $ready++; $readyLines[] = trim($m[1]) . ': ' . trim($m[2]); }
            if ($status === 'blocked') $blocked++;
            if ($status === 'failed') $failed++;
        }
    }
}
$out[] = '## Backlog';
$out[] = "- ready=$ready blocked=$blocked failed=$failed";
if ($readyLines) foreach (array_slice($readyLines, 0, 10) as $l) $out[] = "- READY: $l";
if ($ready === 0) $out[] = '- ACTION: add 5-10 low-risk allowlisted ready tasks (docs/audit/safe refactor).';
$out[] = '';

// 2) Latest agentic run
$latest = $tmp . '/agentic_latest.json';
if (is_file($latest)) {
    $j = json_decode((string)file_get_contents($latest), true);
    if (is_array($j)) {
        $out[] = '## Last agentic run';
        $out[] = '- task=' . ($j['task'] ?? 'none') . ' result=' . ($j['result'] ?? 'unknown') . ' gates=' . ($j['gates_post'] ?? $j['gates_pre'] ?? 'n/a');
        $out[] = '- note=' . ($j['note'] ?? '');
        if (($j['result'] ?? '') === 'ai_unavailable') $out[] = '- ACTION: model quota/account unavailable; use local deterministic tasks or fix OpenCode model/quota.';
        if (($j['result'] ?? '') === 'blocked') $out[] = '- ACTION: task was no-op/blocked; replace with clearer allowlisted task.';
    }
}
$out[] = '';

// 3) Error log signatures (tail scan, no secrets)
$log = $root . '/logs/php_error.log';
$sigs = [];
if (is_file($log)) {
    $lines = @file($log, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $tail = array_slice($lines, -400);
    foreach ($tail as $line) {
        if (preg_match('/(SQLSTATE\[[^\]]+\]|Fatal error:|Uncaught |TypeError:|Too few arguments|Undefined array key|Call to undefined method)/', $line, $m)) {
            $key = substr(trim($m[1]), 0, 80);
            $sigs[$key] = ($sigs[$key] ?? 0) + 1;
        }
    }
    arsort($sigs);
}
$out[] = '## Recent error signatures (tail scan)';
if (!$sigs) $out[] = '- none detected in tail scan (or log missing)';
foreach (array_slice($sigs, 0, 8, true) as $k => $v) $out[] = "- $v x $k";
$out[] = '';

// 4) Dirty worktree risk
$git = [];
@exec('git status --porcelain 2>&1', $git);
$git = array_values(array_filter($git, fn($l) => trim($l) !== ''));
$out[] = '## Worktree';
$out[] = '- dirty_entries=' . count($git);
if (count($git) > 0) $out[] = '- ACTION: parallel dirty worktree present; loop will skip allowlisted-dirty tasks. Commit/clean by owner flow only.';
$out[] = '';

// 5) Suggested next safe tasks
$out[] = '## Suggested next safe tasks (owner review)';
if ($ready === 0) {
    $out[] = '- Add docs-only backlog rows with clear allowlists (DEBUGGING/SYSTEM_MAP/DOCS_INDEX consistency).';
}
if (!empty($sigs)) {
    $out[] = '- Pick ONE top recurring signature and create a low-risk reproduction+fix task with allowlist.';
}
$out[] = '- Run browser smoke on key pages (home, login, admin dashboard, customer dashboard) and record evidence screenshots/report.';
$out[] = '- Verify mobile API critical endpoints with existing smoke scripts (read-only).';
$out[] = '';

$report = implode(PHP_EOL, $out) . PHP_EOL;
file_put_contents($tmp . '/agentic_discovery.md', $report);
echo $report;
