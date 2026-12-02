<?php
/**
 * APS agentic development loop — one safe task per run, unattended.
 * Pipeline: preflight gates -> architect plan -> build -> postflight gates
 *           -> keep only allowlisted files, revert everything else on failure.
 *
 * Free/PC-first: all deterministic work runs locally; only the two bounded
 * model calls use OpenCode (account failover is handled by the quota guard).
 *
 * HARD RULES: no commits, no pushes, no DB writes, no migrations, no deploy,
 * no money/SMS/call endpoints. Ready tasks must be risk=low with a file allowlist.
 */
$root = dirname(__DIR__);
chdir($root);
$php = PHP_BINARY;
$model = getenv('AGENTIC_MODEL') ?: 'opencode/deepseek-v4.1-flash-free';
$tmp = $root . '/storage/app/tmp';
if (!is_dir($tmp)) @mkdir($tmp, 0777, true);

function run(string $cmd): array { $o = []; $c = 0; @exec($cmd . ' 2>&1', $o, $c); return [$c, implode("\n", $o)]; }
function gatesOk(string $text): bool {
    return (bool)preg_match('/GATES\s*:\s*(\d+)\/(\d+)\s+ran PASS/', $text)
        && stripos($text, 'CONFLICT: FAIL') === false;
}
function statusLines(string $path): array { return is_file($path) ? file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : []; }

function pickTask(string $backlog): ?array {
    foreach (statusLines($backlog) as $line) {
        if (!preg_match('/^\|\s*(A\d+)\s*\|([^|]*)\|\s*(\w+)\s*\|([^|]*)\|\s*(\w+)\s*\|/', $line, $m)) continue;
        if (strtolower(trim($m[5])) !== 'ready' || strtolower(trim($m[3])) !== 'low') continue;
        return [
            'id' => trim($m[1]), 'title' => trim($m[2]),
            'files' => array_values(array_filter(array_map('trim', explode(',', trim($m[4]))))),
            'line' => $line,
        ];
    }
    return null;
}

// ---- 1. Pick one ready, low-risk task -----------------------------------
$backlog = $root . '/docs/ai-team/BACKLOG.md';
$task = pickTask($backlog);
if (!$task) {
    echo "NO_READY_TASK — asking the coordinator to propose one...\n";
    $cbrief = "No ready low-risk task exists. Read docs/ai-team/BACKLOG.md, AUTONOMOUS_LOG.md, "
        . "SYSTEM_MAP.md and DOC_STATUS.md. Add AT MOST TWO new low-risk rows with a tight file allowlist. "
        . "Never touch app code, money, DB, deploy, legal approval or another scheduler. If nothing is genuinely useful, add nothing.";
    $cf = $tmp . '/agentic_coordinator.txt';
    file_put_contents($cf, $cbrief);
    run('opencode run --archived --agent coordinator --model ' . escapeshellarg($model)
        . ' -f ' . escapeshellarg($cf) . ' "Propose the next safe task(s) now."');
    $task = pickTask($backlog);
    if (!$task) { echo "COORDINATOR_FOUND_NOTHING\n"; exit(0); }
}
if (!$task['files']) { echo "TASK_HAS_NO_ALLOWLIST\n"; exit(1); }
echo "TASK {$task['id']}: {$task['title']}\n";

// ---- 2. Preflight --------------------------------------------------------
[$pc, $pre] = run(escapeshellarg($php) . ' scripts/local_offload.php');
if (!gatesOk($pre)) { echo "PREFAIL — gates red, no work started\n" . substr($pre, -800) . "\n"; exit(1); }
echo "PREFLIGHT OK\n";

[$b1, $beforeRaw] = run('git status --porcelain');
$before = array_values(array_filter(explode("\n", $beforeRaw)));

// ---- 2b. AI account failover (unattended runs must not die on a dead key) --
[$gc, $gout] = run('pwsh -NoProfile -File scripts\\opencode_quota_guard.ps1');
if ($gc === 2) { echo "AI_BOTH_ACCOUNTS_DEAD — no model work this run\n"; exit(0); }

// ---- 3. Bounded brief (no secrets, explicit allowlist) -------------------
$brief = "You are working on APS Dream Home. Execute ONE task safely.\n"
    . "TASK: {$task['id']} — {$task['title']}\n"
    . "ALLOWED FILES (edit these ONLY): " . implode(', ', $task['files']) . "\n"
    . "RULES: no commits/pushes, no DB writes or migrations, no deploys, no money/SMS/call endpoints, "
    . "no new files outside the allowlist, no fabricated legal or RERA facts. Keep edits minimal.\n"
    . "First produce a short implementation plan with exact edits; then implement only that plan. "
    . "If the task cannot be done within the allowlist, say BLOCKED and change nothing.\n";
$briefFile = $tmp . '/agentic_brief.txt';
$planFile = $tmp . '/agentic_plan.txt';
file_put_contents($briefFile, $brief);

// ---- 4. Architect plan (read-only) --------------------------------------
[$ac, $plan] = run('opencode run --archived --agent architect --model ' . escapeshellarg($model)
    . ' -f ' . escapeshellarg($briefFile) . ' "Read the attached brief and output the minimal plan only. Do not edit files."');
file_put_contents($planFile, $plan);
if (stripos($plan, 'BLOCKED') !== false) { echo "AGENT_BLOCKED\n"; exit(0); }
echo "PLAN BYTES " . strlen($plan) . "\n";

// ---- 5. Build (bounded by allowlist) ------------------------------------
[$bc, $build] = run('opencode run --archived --agent build --model ' . escapeshellarg($model)
    . ' -f ' . escapeshellarg($planFile) . ' -f ' . escapeshellarg($briefFile)
    . ' "Implement ONLY the attached plan within the allowlist. No commits, no DB writes, no new files."');
echo "BUILD BYTES " . strlen($build) . "\n";

// ---- 6. Postflight + scope enforcement ----------------------------------
[$qc, $post] = run(escapeshellarg($php) . ' scripts/local_offload.php');
$ok = gatesOk($post);
[$a2, $afterRaw] = run('git status --porcelain');
$after = array_values(array_filter(explode("\n", $afterRaw)));
$newDirty = array_values(array_diff($after, $before));
// Never revert files outside the allowlist — they may be another actor's work.
// Only allowlisted files touched during THIS run are eligible for rollback.
$outside = []; $insideNew = [];
foreach ($newDirty as $entry) {
    $path = substr(trim($entry), 3);
    $allowed = false;
    foreach ($task['files'] as $f) { if ($path === $f || fnmatch($f, $path)) { $allowed = true; break; } }
    if ($allowed) $insideNew[] = $path; else $outside[] = $path;
}

// If a gate failed, revert ONLY this run's allowlisted edits.
if (!$ok && $insideNew) {
    foreach ($insideNew as $path) {
        run('git checkout -- ' . escapeshellarg($path));            // tracked files
        if (is_file($root . '/' . $path)) @unlink($root . '/' . $path); // newly created allowed files
    }
    echo "ROLLED_BACK " . count($insideNew) . " allowlisted files\n";
}
if ($outside) { echo "OUTSIDE_FILES_LEFT_UNTOUCHED: " . implode(', ', $outside) . "\n"; }

// ---- 7. Record result compactly -----------------------------------------
$result = $ok ? 'done' : 'failed';
$log = $root . '/docs/ai-team/AUTONOMOUS_LOG.md';
$note = $ok
    ? ($outside ? 'outside files noted (left untouched): ' . implode(', ', $outside) : 'allowlist respected')
    : 'rolled back allowlisted edits / see run output';
$line = '| ' . date('Y-m-d H:i:s') . " | {$task['id']} | {$result} | "
    . (preg_match('/GATES\s*:\s*([^\n]+)/', $post, $gm) ? trim($gm[1]) : 'n/a')
    . ' | ' . count($newDirty) . ' | ' . $note . " |\n";
file_put_contents($log, $line, FILE_APPEND);

$backlogText = file_get_contents($backlog);
$backlogText = str_replace($task['line'], str_replace('| ready |', '| ' . $result . ' |', $task['line']), $backlogText);
file_put_contents($backlog, $backlogText);

echo "RESULT {$result}\n";
exit($ok ? 0 : 1);
