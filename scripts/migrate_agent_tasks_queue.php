<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_agent_tasks_queue.php — repair the agent_tasks queue schema.
 *
 * Live table (verified 2026-12-07) had: no task_payload column (createTask
 * INSERT always failed), status ENUM('pending','in_progress','completed')
 * (the code's 'queued'/'running'/'failed' values violate it), priority
 * ENUM('low','medium','high'). This idempotent migration adds the payload
 * column and widens the status ENUM so AgentOrchestrator's lifecycle
 * (pending -> running -> completed/failed) can actually persist.
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();

$hasPayload = (int) ($db->fetchOne(
    "SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'agent_tasks' AND COLUMN_NAME = 'task_payload'"
)['c'] ?? 0) > 0;
if ($hasPayload) {
    echo "SKIP task_payload exists\n";
} else {
    $pdo->exec("ALTER TABLE agent_tasks ADD COLUMN task_payload LONGTEXT NULL AFTER task_type");
    echo "ADDED task_payload\n";
}

$enumRow = $db->fetchOne("SHOW COLUMNS FROM agent_tasks LIKE 'status'");
$enum = (string) ($enumRow['Type'] ?? '');
if (str_contains($enum, "'running'")) {
    echo "SKIP status enum already widened ($enum)\n";
} else {
    $pdo->exec("ALTER TABLE agent_tasks MODIFY status ENUM('pending','queued','running','in_progress','completed','failed','cancelled') DEFAULT 'pending'");
    echo "WIDENED status enum (was: $enum)\n";
}

$cols = $db->fetchAll("SHOW COLUMNS FROM agent_tasks");
foreach ($cols as $c) {
    if (in_array($c['Field'], ['task_payload', 'status', 'priority'], true)) {
        echo 'CHECK ' . $c['Field'] . ' ' . $c['Type'] . "\n";
    }
}
echo "agent_tasks queue migration ready\n";
