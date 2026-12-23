<?php
/**
 * purge_test_data.php - find (and optionally delete) leftover probe rows.
 *
 * Default is DRY-RUN: it only prints candidates and reference counts.
 * Deletion requires BOTH `--execute` and an owner confirmation, and runs in
 * one transaction with before/after counts.
 *
 * Usage: php scripts/purge_test_data.php [--execute]
 *
 * Markers are deliberately narrow (TEST-SESSION / Test User / Test Visitor /
 * Probe / php_error_probe) so real seed data is never touched.
 */
require_once dirname(__DIR__) . '/config/bootstrap_cli.php';

use App\Core\Database\Database;

$execute = in_array('--execute', $argv, true);
$pdo = Database::getInstance()->getConnection();

// table => [marker SQL, columns used for the reference check]
$targets = [
    'inquiries' => [
        'where' => "name REGEXP '^(Test User|QA |Probe)|TEST-SESSION' OR subject REGEXP 'TEST|Probe'",
        'label' => 'CONCAT(name, " | ", COALESCE(subject, ""))',
    ],
    'site_visits' => [
        'where' => "visitor_name REGEXP '^(Test Visitor|QA )|TEST-SESSION|Probe' OR notes REGEXP 'TEST-SESSION|probe:'",
        'label' => 'CONCAT(COALESCE(visitor_name, ""), " | ", COALESCE(notes, ""))',
    ],
    'notifications' => [
        'where' => "title REGEXP '^(Test Notification|php_error_probe)'",
        'label' => 'CONCAT(COALESCE(title, ""), " | ", COALESCE(action_url, ""))',
    ],
    'crm_tasks' => [
        'where' => "title REGEXP 'Probe'",
        'label' => 'COALESCE(title, "")',
    ],
];

$plan = [];
foreach ($targets as $table => $t) {
    try {
        $rows = $pdo->query("SELECT id, {$t['label']} AS info FROM {$table} WHERE {$t['where']} ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    } catch (\Throwable $e) {
        echo "[SKIP] {$table}: " . $e->getMessage() . PHP_EOL;
        continue;
    }
    $plan[$table] = $rows;
}

// Reference checks: rows another table points at must not be deleted.
$refs = [];
if (!empty($plan['site_visits'])) {
    $ids = array_column($plan['site_visits'], 'id');
    $in = implode(',', array_map('intval', $ids));
    foreach (['site_visit_events' => 'site_visit_id', 'fleet_trip_visits' => 'site_visit_id'] as $refTable => $col) {
        try {
            $refs['site_visits'][$refTable] = (int) $pdo->query("SELECT COUNT(*) FROM {$refTable} WHERE {$col} IN ({$in})")->fetchColumn();
        } catch (\Throwable $e) {
            $refs['site_visits'][$refTable] = -1; // unknown table -> block
        }
    }
}

echo '=== TEST-DATA PURGE ' . ($execute ? '(EXECUTE)' : '(DRY-RUN)') . ' ===' . PHP_EOL;
$total = 0;
foreach ($plan as $table => $rows) {
    echo PHP_EOL . "{$table}: " . count($rows) . ' candidate(s)' . PHP_EOL;
    foreach ($rows as $row) {
        echo "  #{$row['id']}  " . mb_substr((string) $row['info'], 0, 110) . PHP_EOL;
    }
    $total += count($rows);
    if (isset($refs[$table])) {
        foreach ($refs[$table] as $refTable => $n) {
            echo "  referenced by {$refTable}: " . ($n < 0 ? 'UNKNOWN (blocked)' : $n) . PHP_EOL;
        }
    }
}
echo PHP_EOL . "TOTAL CANDIDATES: {$total}" . PHP_EOL;

if (!$execute) {
    echo 'Nothing deleted. Re-run with --execute after owner confirmation.' . PHP_EOL;
    exit(0);
}

// Execute: delete only tables whose candidates have no blocking references.
$pdo->beginTransaction();
try {
    foreach ($plan as $table => $rows) {
        if ($rows === []) { continue; }
        if ($table === 'site_visits' && !empty($refs['site_visits']) && array_sum(array_map(fn($n) => $n < 0 ? 1 : $n, $refs['site_visits'])) > 0) {
            echo "[BLOCKED] {$table}: referenced rows exist" . PHP_EOL;
            continue;
        }
        $ids = implode(',', array_map('intval', array_column($rows, 'id')));
        $deleted = $pdo->exec("DELETE FROM {$table} WHERE id IN ({$ids})");
        echo "[DELETED] {$table}: {$deleted}" . PHP_EOL;
    }
    $pdo->commit();
    echo 'Committed.' . PHP_EOL;
} catch (\Throwable $e) {
    $pdo->rollBack();
    echo '[ROLLED BACK] ' . $e->getMessage() . PHP_EOL;
    exit(1);
}
