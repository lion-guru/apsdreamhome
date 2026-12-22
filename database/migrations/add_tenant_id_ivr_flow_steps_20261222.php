<?php
/**
 * Add tenant_id to ivr_flow_steps (2026-12-22)
 *
 * Part of the tenant_id rollout started with the township_water_logs pilot.
 * IVRFlowController now stamps tenant_id on step inserts and scopes step
 * reads, updates and deletes for tenant > 1; existing rows belong to the
 * company tenant (1).
 *
 * Idempotent.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

$col = $pdo->query("SHOW COLUMNS FROM ivr_flow_steps LIKE 'tenant_id'")->fetch(PDO::FETCH_ASSOC);
if ($col) {
    echo "ivr_flow_steps.tenant_id already exists\n";
    exit(0);
}

$pdo->exec("ALTER TABLE ivr_flow_steps
    ADD COLUMN tenant_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id,
    ADD INDEX idx_tenant (tenant_id)");

$count = (int)$pdo->query('SELECT COUNT(*) FROM ivr_flow_steps')->fetchColumn();
echo "ivr_flow_steps.tenant_id added (existing {$count} rows -> tenant 1)\n";
