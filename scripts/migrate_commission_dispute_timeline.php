<?php

/**
 * migrate_commission_dispute_timeline.php — comment/status history for
 * commission_disputes (idempotent). Separate from dispute_timeline,
 * which is FK-bound to legal_disputes.
 *
 * Usage: php scripts/migrate_commission_dispute_timeline.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS commission_dispute_timeline (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        dispute_id BIGINT UNSIGNED NOT NULL,
        action VARCHAR(100) NOT NULL,
        description TEXT NULL,
        performed_by INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_cdt_dispute (dispute_id),
        CONSTRAINT fk_cdt_dispute FOREIGN KEY (dispute_id) REFERENCES commission_disputes (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
echo "commission_dispute_timeline ready\n";
