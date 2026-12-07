<?php

/**
 * migrate_market_intel.php — competitor market-intelligence register (idempotent).
 *
 * Usage: php scripts/migrate_market_intel.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS market_intel_entries (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        competitor_name VARCHAR(120) NOT NULL,
        area_name VARCHAR(120) NOT NULL,
        price_per_sqft DECIMAL(12,2) NOT NULL,
        launched_date DATE NULL,
        total_units INT NULL,
        sold_units INT NULL,
        notes TEXT NULL,
        created_by BIGINT UNSIGNED NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_market_intel_tenant_created (tenant_id, created_at),
        KEY idx_market_intel_competitor (tenant_id, competitor_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
echo "market_intel_entries ready\n";
