<?php
/**
 * Add tenant_id to township_horticulture_logs (2026-12-22)
 *
 * Part of the tenant_id rollout started with the township_water_logs pilot.
 * The owning service now writes tenant_id and scopes its reads for tenant > 1;
 * existing rows belong to the company tenant (1).
 *
 * Idempotent.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

$col = $pdo->query("SHOW COLUMNS FROM township_horticulture_logs LIKE 'tenant_id'")->fetch(PDO::FETCH_ASSOC);
if ($col) {
    echo "township_horticulture_logs.tenant_id already exists\n";
    exit(0);
}

$pdo->exec("ALTER TABLE township_horticulture_logs
    ADD COLUMN tenant_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id,
    ADD INDEX idx_tenant (tenant_id)");

$count = (int)$pdo->query('SELECT COUNT(*) FROM township_horticulture_logs')->fetchColumn();
echo "township_horticulture_logs.tenant_id added (existing {$count} rows -> tenant 1)\n";
