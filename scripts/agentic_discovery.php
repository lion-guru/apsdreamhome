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
$fuel = $root . '/docs/ai-team/BACKLOG_FUEL.md';
$ready = 0; $blocked = 0; $failed = 0; $readyLines = [];
foreach ([$backlog, $fuel] as $bf) {
    if (!is_file($bf)) continue;
    foreach (file($bf) ?: [] as $line) {
        if (preg_match('/^\|\s*([AF]\d+)\s*\|(.*?)\|\s*(low|medium|high)\s*\|([^|]*)\|\s*(ready|blocked|failed|done|skipped|in_progress)\s*\|/i', $line, $m)) {
            $status = strtolower(trim($m[5]));
            $id = trim($m[1]);
            $title = trim($m[2]);
            if ($status === 'ready') { $ready++; $readyLines[] = $id . ': ' . substr($title, 0, 120); }
            if ($status === 'blocked' || $status === 'in_progress') $blocked++;
            if ($status === 'failed') $failed++;
        }
    }
}
$out[] = '## Backlog';
$out[] = "- ready=$ready blocked=$blocked failed=$failed (includes BACKLOG_FUEL.md)";
if ($readyLines) foreach (array_slice($readyLines, 0, 10) as $l) $out[] = "- READY: $l";
if ($ready === 0) $out[] = '- ACTION: add 3-10 low-risk allowlisted ready tasks (docs/audit/safe refactor).';
$out[] = '';

// 2) Latest agentic run / watchdog
$latest = $tmp . '/agentic_latest.json';
if (is_file($latest)) {
    $j = json_decode((string)file_get_contents($latest), true);
    if (is_array($j)) {
        $out[] = '## Last agentic run';
        $out[] = '- task=' . ($j['task'] ?? 'none') . ' result=' . ($j['result'] ?? 'unknown') . ' gates=' . ($j['gates_post'] ?? $j['gates_pre'] ?? 'n/a');
        $out[] = '- note=' . substr((string)($j['note'] ?? ''), 0, 220);
        if (($j['result'] ?? '') === 'ai_unavailable') $out[] = '- ACTION: model quota/account unavailable; use local deterministic tasks or fix OpenCode model/quota.';
        if (($j['result'] ?? '') === 'blocked') $out[] = '- ACTION: task was no-op/blocked; replace with clearer allowlisted task.';
    }
}
$wd = $tmp . '/agentic_watchdog.json';
if (is_file($wd)) {
    $w = json_decode((string)file_get_contents($wd), true);
    if (is_array($w)) {
        $out[] = '- watchdog=' . ($w['status'] ?? 'unknown') . ' | ' . ($w['reason'] ?? '');
    }
}
$out[] = '';

// 3) Error log signatures (tail scan, no secrets)
$log = $root . '/logs/php_error.log';
$sigs = [];
if (is_file($log)) {
    $lines = @file($log, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $tail = array_slice($lines, -500);
    foreach ($tail as $line) {
        if (preg_match('/(SQLSTATE\[[^\]]+\]|Fatal error:|Uncaught |TypeError:|Too few arguments|Undefined array key|Call to undefined method|Stack trace:)/', $line, $m)) {
            $key = substr(trim($m[1]), 0, 100);
            $sigs[$key] = ($sigs[$key] ?? 0) + 1;
        }
    }
    arsort($sigs);
}
$out[] = '## Recent error signatures (tail scan)';
if (!$sigs) $out[] = '- none detected in tail scan (or log missing)';
foreach (array_slice($sigs, 0, 10, true) as $k => $v) $out[] = "- $v x $k";
$out[] = '';

// 4) Dirty worktree risk
$git = [];
@exec('git status --porcelain 2>&1', $git);
$git = array_values(array_filter($git, fn($l) => trim($l) !== ''));
$out[] = '## Worktree';
$out[] = '- dirty_entries=' . count($git);
if (count($git) > 0) $out[] = '- ACTION: parallel dirty worktree present; loop will skip allowlisted-dirty tasks. Commit/clean by owner flow only.';
$out[] = '';

// 5) Broken local markdown links in key docs (actionable, read-only)
$out[] = '## Doc link integrity (key docs)';
$docsToCheck = [
    'docs/STATUS_REPORT.md','docs/TESTING_REPORT.md','docs/USER_MANUAL.md',
    'docs/VOICE_CALLING_SETUP.md','docs/WHATSAPP_WEB_SETUP.md','docs/DEPLOYMENT.md',
    'docs/ai-team/README.md','docs/ai-team/SYSTEM_MAP.md','docs/ai-team/TESTING.md','docs/ai-team/RULES.md','docs/ai-team/AGENTIC_SYSTEM.md'
];
$brokenTotal = 0;
foreach ($docsToCheck as $rel) {
    $f = $root . '/' . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (!is_file($f)) { $out[] = "- MISSING_DOC: $rel"; $brokenTotal++; continue; }
    $c = (string)file_get_contents($f);
    if (!preg_match_all('/\]\(([^)]+)\)/', $c, $m)) continue;
    $missing = [];
    foreach ($m[1] as $raw) {
        $t = trim($raw);
        if ($t === '' || preg_match('/^(https?:|mailto:|#|tel:|data:)/i', $t)) continue;
        $t = preg_replace('/#.*$/', '', $t);
        $t = preg_replace('/\?.*$/', '', $t);
        if ($t === '') continue;

        // file:///C:/path or file:///c:/path -> local path
        if (preg_match('#^file:///([A-Za-z]:/.+)$#', $t, $fm)) {
            $p = str_replace('/', DIRECTORY_SEPARATOR, $fm[1]);
            if (!file_exists($p)) $missing[] = $raw;
            continue;
        }
        // Windows absolute path (C:\ or C:/)
        if (preg_match('#^[A-Za-z]:[\\\\/]#', $t)) {
            $p = str_replace('/', DIRECTORY_SEPARATOR, $t);
            if (!file_exists($p)) $missing[] = $raw;
            continue;
        }
        // Absolute web route (/privacy, /admin/...) - not a local doc file target.
        if (strpos($t, '/') === 0) {
            $rootCandidate = $root . str_replace('/', DIRECTORY_SEPARATOR, $t);
            $docCandidate = $root . DIRECTORY_SEPARATOR . 'docs' . str_replace('/', DIRECTORY_SEPARATOR, $t);
            if (file_exists($rootCandidate) || file_exists($docCandidate)) continue;
            // treat as web route (do not flag as broken local markdown file)
            continue;
        }

        $p = dirname($f) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $t);
        if (!file_exists($p)) $missing[] = $raw;
    }
    $missing = array_values(array_unique($missing));
    if ($missing) {
        $brokenTotal += count($missing);
        $out[] = "- BROKEN_LINKS: $rel => " . implode(', ', array_slice($missing, 0, 5));
    }
}
if ($brokenTotal === 0) $out[] = '- OK: no missing local link targets in checked docs.';
$out[] = '';

// 5b) Model guard / quota status (local, no network)
$out[] = '## Model guard';
$quotaFile = $tmp . '/opencode_quota_guard.json';
$quota = is_file($quotaFile) ? (json_decode((string)file_get_contents($quotaFile), true) ?: []) : [];
$okModels = [];
if (!$quota) {
    $out[] = '- missing/unreadable: storage/app/tmp/opencode_quota_guard.json';
} else {
    foreach (($quota['models'] ?? []) as $m => $info) {
        if (($info['status'] ?? '') === 'ok') $okModels[] = $m;
    }
    $out[] = '- working_model=' . ($quota['working_model'] ?? 'none');
    $out[] = '- models_ok=' . ($okModels ? implode(', ', $okModels) : 'none');
}
$out[] = '';

// 6) Suggested next safe tasks / draft fuel
$out[] = '## Suggested next safe tasks (owner review)';
$drafts = [];
if ($ready === 0) {
    $out[] = '- Add docs-only backlog rows with clear allowlists (DEBUGGING/SYSTEM_MAP/DOCS_INDEX consistency).';
    $drafts[] = ['id'=>'F_DRAFT_DOCS', 'title'=>'Verify local markdown links in docs/ai-team/README.md and fix only broken links if any.', 'allow'=>'docs/ai-team/README.md'];
}
if (!empty($sigs)) {
    $out[] = '- Pick ONE top recurring signature and create a low-risk reproduction+fix task with allowlist.';
}
if ($brokenTotal > 0) {
    $out[] = '- Fix broken doc links found above (docs-only, tight allowlist).';
}
$out[] = '- Run browser smoke on key pages (home, login, admin dashboard, customer dashboard) and record evidence screenshots/report.';
$out[] = '- Verify mobile API critical endpoints with existing smoke scripts (read-only).';
$out[] = '';

$report = implode(PHP_EOL, $out) . PHP_EOL;
file_put_contents($tmp . '/agentic_discovery.md', $report);
file_put_contents($tmp . '/agentic_discovery_latest.md', $report);
file_put_contents($tmp . '/agentic_discovery.json', json_encode([
    'at' => date('c'),
    'ready' => $ready,
    'blocked' => $blocked,
    'failed' => $failed,
    'dirty_entries' => count($git),
    'broken_doc_links' => $brokenTotal,
    'top_signatures' => array_slice($sigs, 0, 10, true),
    'ready_items' => array_slice($readyLines, 0, 10),
    'drafts' => $drafts,
    'model_guard' => [
        'working_model' => $quota['working_model'] ?? null,
        'models_ok' => $okModels,
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo $report;
