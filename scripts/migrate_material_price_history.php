<?php

/**
 * migrate_material_price_history.php — unit-cost change audit trail (idempotent).
 *
 * Usage: php scripts/migrate_material_price_history.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS material_price_history (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        material_id BIGINT UNSIGNED NOT NULL,
        old_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
        new_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
        changed_by INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_mat_hist_material (material_id),
        KEY idx_mat_hist_tenant (tenant_id, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
echo "material_price_history ready\n";
