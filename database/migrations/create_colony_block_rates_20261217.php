<?php
/**
 * Create colony_block_rates (2026-12-17).
 * Idempotent: CREATE TABLE IF NOT EXISTS only - no existing table or row
 * is touched, no rate is seeded.
 *
 * Why: colony-level starting_price cannot express per-block / per-sector /
 * per-phase / per-plot-type pricing. This table stores the level-2 rate
 * card; the most specific matching active rule wins and is materialized
 * onto plots (base/final/total + price_history audit) by the admin desk.
 * PLC (corner/park/road/commercial) stays a level-3 premium on top.
 */
require_once 'config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$exists = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'colony_block_rates'")->fetchColumn();
if ((int) $exists > 0) {
    echo "SKIP colony_block_rates (already exists)\nDone.\n";
    return;
}

$pdo->exec("CREATE TABLE colony_block_rates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
    colony_id INT NOT NULL,
    block VARCHAR(20) NOT NULL DEFAULT '',
    sector VARCHAR(20) NOT NULL DEFAULT '',
    phase VARCHAR(50) NOT NULL DEFAULT '',
    plot_type ENUM('any','residential','commercial','industrial','mixed') NOT NULL DEFAULT 'any',
    rate_per_sqft DECIMAL(10,2) NOT NULL,
    effective_from DATE NULL,
    effective_to DATE NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    notes VARCHAR(255) NULL,
    created_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_cbr_colony (colony_id),
    KEY idx_cbr_tenant (tenant_id),
    KEY idx_cbr_lookup (colony_id, block, sector, phase, plot_type, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "CREATED colony_block_rates\nDone.\n";
