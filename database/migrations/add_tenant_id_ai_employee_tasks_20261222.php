<?php
/**
 * Add tenant_id to ai_employee_tasks (2026-12-22)
 *
 * Part of the tenant_id rollout started with the township_water_logs pilot.
 * AIEmployeeService stamps tenant_id on enqueue and scopes its ai_employee_tasks
 * reads/updates for tenant > 1; existing rows belong to the company tenant (1).
 *
 * Idempotent.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

$col = $pdo->query("SHOW COLUMNS FROM ai_employee_tasks LIKE 'tenant_id'")->fetch(PDO::FETCH_ASSOC);
if ($col) {
    echo "ai_employee_tasks.tenant_id already exists\n";
    exit(0);
}

$pdo->exec("ALTER TABLE ai_employee_tasks
    ADD COLUMN tenant_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id,
    ADD INDEX idx_tenant (tenant_id)");

$count = (int)$pdo->query('SELECT COUNT(*) FROM ai_employee_tasks')->fetchColumn();
echo "ai_employee_tasks.tenant_id added (existing {$count} rows -> tenant 1)\n";
