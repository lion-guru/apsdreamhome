<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_workflow_branches.php — parallel-branch support for workflow steps
 * (visual designer upgrade, 2026-12-08). Adds parent_step_id self-FK so a
 * step can sit under another step (branch). Execution remains linear for now
 * (getCurrentStep/getNextStep walk step_order); branches are structural and
 * rendered as a tree in the designer. ON DELETE SET NULL keeps children
 * when a parent is removed. Idempotent.
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();

$hasCol = (int) ($db->fetchOne(
    "SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'workflow_steps' AND COLUMN_NAME = 'parent_step_id'"
)['c'] ?? 0) > 0;
if ($hasCol) {
    echo "SKIP parent_step_id exists\n";
} else {
    $pdo->exec("ALTER TABLE workflow_steps ADD COLUMN parent_step_id INT NULL AFTER definition_id");
    echo "ADDED parent_step_id\n";
    $pdo->exec("ALTER TABLE workflow_steps ADD KEY idx_parent_step (parent_step_id)");
    echo "ADDED idx_parent_step\n";
}

$hasFk = (int) ($db->fetchOne(
    "SELECT COUNT(*) c FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'workflow_steps' AND COLUMN_NAME = 'parent_step_id' AND REFERENCED_TABLE_NAME = 'workflow_steps'"
)['c'] ?? 0) > 0;
if ($hasFk) {
    echo "SKIP parent FK exists\n";
} else {
    $pdo->exec("ALTER TABLE workflow_steps ADD CONSTRAINT fk_workflow_steps_parent FOREIGN KEY (parent_step_id) REFERENCES workflow_steps(id) ON DELETE SET NULL");
    echo "ADDED FK parent_step_id -> workflow_steps.id\n";
}
echo "workflow branches ready\n";
