<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_agent_state_columns.php — align agent_state with
 * AgentOrchestrator::updateState()/getState() (2026-12-07):
 *   - updated_at missing (1054 on every state write/read)
 *   - state_data VARCHAR(255) truncates JSON state payloads
 * Idempotent.
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();

$col = static function (string $name) use ($db): ?array {
    $row = $db->fetchOne(
        "SELECT COLUMN_NAME AS Field, COLUMN_TYPE AS Type FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'agent_state' AND COLUMN_NAME = ?",
        [$name]
    );
    return $row ?: null;
};

if ($col('updated_at') === null) {
    $pdo->exec("ALTER TABLE agent_state ADD COLUMN updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
    echo "ADDED updated_at\n";
} else {
    echo "SKIP updated_at exists\n";
}

$stateCol = $col('state_data');
if ($stateCol !== null && stripos((string) $stateCol['Type'], 'text') === false) {
    $pdo->exec("ALTER TABLE agent_state MODIFY state_data TEXT NULL");
    echo "WIDENED state_data to TEXT (was {$stateCol['Type']})\n";
} else {
    echo "SKIP state_data already text-ish\n";
}

echo "agent_state columns ready\n";
