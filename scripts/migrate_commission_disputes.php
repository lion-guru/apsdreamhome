<?php

/**
 * migrate_commission_disputes.php — commission dispute workflow table (idempotent).
 *
 * Comment/status history reuses dispute_timeline (action prefixed
 * 'commission:' to namespace it from legal disputes).
 *
 * Usage: php scripts/migrate_commission_disputes.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS commission_disputes (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        raised_by INT NOT NULL,
        ledger_id BIGINT UNSIGNED NULL,
        title VARCHAR(200) NOT NULL,
        description TEXT NULL,
        amount_claimed DECIMAL(15,2) NULL,
        status ENUM('open','under_review','approved','rejected') NOT NULL DEFAULT 'open',
        resolution_note VARCHAR(500) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_dispute_raised (raised_by),
        KEY idx_dispute_status (status),
        KEY idx_dispute_tenant (tenant_id, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
echo "commission_disputes ready\n";
