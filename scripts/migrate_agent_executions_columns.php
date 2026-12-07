<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_agent_executions_columns.php — align agent_executions with the
 * AgentOrchestrator::executeTask inserts (2026-12-07):
 *   - completed_at missing (1054 on every execution insert)
 *   - result VARCHAR(255) truncates/fails strict-mode on longer JSON results
 * Idempotent: adds/widens only when needed.
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();

$col = static function (string $name) use ($db): ?array {
    // NOTE: SHOW COLUMNS ... LIKE ? rejects placeholders; use information_schema.
    $row = $db->fetchOne(
        "SELECT COLUMN_NAME AS Field, COLUMN_TYPE AS Type FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'agent_executions' AND COLUMN_NAME = ?",
        [$name]
    );
    return $row ?: null;
};

if ($col('completed_at') === null) {
    $pdo->exec("ALTER TABLE agent_executions ADD COLUMN completed_at DATETIME NULL AFTER created_at");
    echo "ADDED completed_at\n";
} else {
    echo "SKIP completed_at exists\n";
}

$resultCol = $col('result');
if ($resultCol !== null && stripos((string) $resultCol['Type'], 'text') === false) {
    $pdo->exec("ALTER TABLE agent_executions MODIFY result TEXT NULL");
    echo "WIDENED result to TEXT (was {$resultCol['Type']})\n";
} else {
    echo "SKIP result already text-ish\n";
}

echo "agent_executions columns ready\n";

// Tenant scoping (security audit 2026-12-07): AgentOrchestrator inserts
// tenant_id for tenant>1 and listExecutions filters on it, but neither
// agent_executions nor agent_state had the column — scoped writes 1054'd.
foreach (['agent_executions', 'agent_state'] as $tbl) {
    $exists = (int) ($db->fetchOne(
        "SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'tenant_id'",
        [$tbl]
    )['c'] ?? 0) > 0;
    if ($exists) {
        echo "SKIP $tbl.tenant_id exists\n";
    } else {
        $pdo->exec("ALTER TABLE $tbl ADD COLUMN tenant_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id");
        echo "ADDED $tbl.tenant_id\n";
    }
}
echo "agent tenant columns ready\n";
