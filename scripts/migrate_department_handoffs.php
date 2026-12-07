<?php

/**
 * migrate_department_handoffs.php — create department_handoffs table (idempotent).
 *
 * Inter-department lead workflow trail: Sales -> Legal -> Finance ->
 * Registration. One row per stage transition; current stage = latest row.
 *
 * Usage: php scripts/migrate_department_handoffs.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS department_handoffs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        lead_id INT NOT NULL,
        from_stage VARCHAR(40) NULL,
        to_stage VARCHAR(40) NOT NULL,
        actor_id INT NOT NULL DEFAULT 0,
        note VARCHAR(500) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_handoff_lead (lead_id),
        KEY idx_handoff_stage (to_stage),
        KEY idx_handoff_tenant_lead (tenant_id, lead_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
echo "department_handoffs ready\n";
