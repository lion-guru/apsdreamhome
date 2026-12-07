<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_task_logs_fk.php — repoint task_execution_logs.task_id FK from the
 * legacy `tasks` table to scheduled_tasks (the registry this service actually
 * manages). Live FK made every log insert 1452-fail for scheduled task ids.
 * Guarded: if orphan log rows exist (task_id not in scheduled_tasks) the FK
 * is left untouched and reported — service code tolerates log failures.
 * Idempotent.
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();

$fk = $db->fetchOne(
    "SELECT CONSTRAINT_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'task_execution_logs' AND COLUMN_NAME = 'task_id' AND REFERENCED_TABLE_NAME IS NOT NULL
     LIMIT 1"
);
if (!$fk) {
    echo "SKIP no FK on task_execution_logs.task_id\n";
    exit(0);
}
echo "current FK: {$fk['CONSTRAINT_NAME']} -> {$fk['REFERENCED_TABLE_NAME']}.id\n";
if ($fk['REFERENCED_TABLE_NAME'] === 'scheduled_tasks') {
    echo "SKIP already points at scheduled_tasks\n";
    exit(0);
}

$orphans = (int) ($db->fetchOne(
    "SELECT COUNT(*) c FROM task_execution_logs l
     LEFT JOIN scheduled_tasks s ON s.id = l.task_id
     WHERE s.id IS NULL"
)['c'] ?? 0);
$total = (int) ($db->fetchOne("SELECT COUNT(*) c FROM task_execution_logs")['c'] ?? 0);
echo "log rows total=$total orphans_vs_scheduled=$orphans\n";
if ($orphans > 0) {
    echo "ABORT repoint: $orphans orphan row(s) would violate the new FK — left untouched (code tolerates log failures).\n";
    exit(0);
}

$constraint = preg_replace('/[^A-Za-z0-9_]/', '', (string) $fk['CONSTRAINT_NAME']);
$pdo->exec("ALTER TABLE task_execution_logs DROP FOREIGN KEY `$constraint`");
$pdo->exec("ALTER TABLE task_execution_logs ADD CONSTRAINT fk_task_execution_logs_task_id FOREIGN KEY (task_id) REFERENCES scheduled_tasks(id) ON DELETE CASCADE ON UPDATE CASCADE");
echo "REPOINTED fk_task_execution_logs_task_id -> scheduled_tasks.id\n";
