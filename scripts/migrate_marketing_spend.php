<?php

/**
 * migrate_marketing_spend.php — marketing spend register for ROI v1 (idempotent).
 *
 * Usage: php scripts/migrate_marketing_spend.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS marketing_spend_entries (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        source_name VARCHAR(120) NOT NULL,
        campaign_name VARCHAR(255) NULL,
        spend_month VARCHAR(7) NOT NULL,
        spend_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        notes VARCHAR(500) NULL,
        created_by BIGINT UNSIGNED NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_marketing_spend_tenant_month (tenant_id, spend_month),
        KEY idx_marketing_spend_tenant_source (tenant_id, source_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
echo "marketing_spend_entries ready\n";
