<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_workflow_unification.php — unify workflow steps on
 * workflow_definitions (backlog #9, owner decision 2026-12-07).
 *
 * Before: workflow_steps.workflow_id FK'd to the legacy `workflows` table
 * (1 automation row) while WorkflowEngineService manages
 * workflow_definitions — every addWorkflowStep() FK-failed (1452).
 *
 * After: steps carry definition_id FK'd to workflow_definitions(id).
 * workflow_id column is KEPT (legacy rows: 16,791 steps under workflows#1
 * + 5,130 orphans stay untouched as historical data — they are NOT
 * auto-assigned to any definition; owners may archive after review).
 * Idempotent.
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();

$hasCol = (int) ($db->fetchOne(
    "SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'workflow_steps' AND COLUMN_NAME = 'definition_id'"
)['c'] ?? 0) > 0;
if ($hasCol) {
    echo "SKIP definition_id exists\n";
} else {
    $pdo->exec("ALTER TABLE workflow_steps ADD COLUMN definition_id INT NULL AFTER workflow_id");
    echo "ADDED definition_id\n";
    $pdo->exec("ALTER TABLE workflow_steps ADD KEY idx_definition (definition_id)");
    echo "ADDED idx_definition\n";
}

$legacyFk = $db->fetchOne(
    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'workflow_steps' AND COLUMN_NAME = 'workflow_id' AND REFERENCED_TABLE_NAME = 'workflows' LIMIT 1"
);
if ($legacyFk) {
    $name = preg_replace('/[^A-Za-z0-9_]/', '', (string) $legacyFk['CONSTRAINT_NAME']);
    $pdo->exec("ALTER TABLE workflow_steps DROP FOREIGN KEY `$name`");
    echo "DROPPED legacy FK $name (workflows column kept as plain legacy ref)\n";
} else {
    echo "SKIP legacy FK already dropped\n";
}

$newFk = $db->fetchOne(
    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'workflow_steps' AND COLUMN_NAME = 'definition_id' AND REFERENCED_TABLE_NAME = 'workflow_definitions' LIMIT 1"
);
if ($newFk) {
    echo "SKIP definition FK exists ({$newFk['CONSTRAINT_NAME']})\n";
} else {
    $pdo->exec("ALTER TABLE workflow_steps ADD CONSTRAINT fk_workflow_steps_definition_id FOREIGN KEY (definition_id) REFERENCES workflow_definitions(id) ON DELETE SET NULL");
    echo "ADDED FK definition_id -> workflow_definitions.id\n";
}

// Dedupe definition-linked seed duplicates: the constructor used to re-seed
// on every instantiation (8 steps each), accumulating exact duplicates per
// (definition_id, step_order). Keep the lowest id per pair. Legacy
// workflow_id rows (definition_id NULL) are untouched.
$dupCount = (int) ($db->fetchOne(
    "SELECT COUNT(*) c FROM workflow_steps a
     WHERE a.definition_id IS NOT NULL
       AND EXISTS (SELECT 1 FROM workflow_steps b
                   WHERE b.definition_id = a.definition_id AND b.step_order = a.step_order AND b.id < a.id)"
)['c'] ?? 0);
if ($dupCount > 0) {
    $pdo->exec("DELETE a FROM workflow_steps a
                JOIN workflow_steps b
                  ON b.definition_id = a.definition_id AND b.step_order = a.step_order AND b.id < a.id
                WHERE a.definition_id IS NOT NULL");
    echo "DEDUPED $dupCount duplicate definition-linked step(s)\n";
} else {
    echo "SKIP no definition duplicates\n";
}

$total = (int) ($db->fetchOne("SELECT COUNT(*) c FROM workflow_steps")['c'] ?? 0);
$legacy = (int) ($db->fetchOne("SELECT COUNT(*) c FROM workflow_steps WHERE definition_id IS NULL")['c'] ?? 0);
echo "steps total=$total unassigned(legacy)=$legacy\n";
echo "workflow unification ready\n";
