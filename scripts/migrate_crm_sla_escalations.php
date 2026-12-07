<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_crm_sla_escalations.php — SLA escalation matrix rows (idempotent).
 *
 * Backlog #7: crm_sla_rules/logs + breach detection already exist; the
 * missing layer is WHO a breached SLA escalates to as it ages. Rows are
 * admin-defined (min_overdue_hours -> escalate_to_role); no seed rows are
 * inserted — the matrix starts empty and the desk page says so honestly.
 * Enforcement (auto-assign/notify) is NOT included: the dry-run checker
 * (scripts/check_sla_escalations.php) only reports would-escalate lists.
 *
 * Usage: php scripts/migrate_crm_sla_escalations.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS crm_sla_escalations (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        min_overdue_hours INT NOT NULL,
        escalate_to_role VARCHAR(100) NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_slaesc_tenant_hours (tenant_id, min_overdue_hours)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "crm_sla_escalations ready\n";
