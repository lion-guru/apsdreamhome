<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_forecast_suggestion_tables.php — create two tables that live code
 * reads but which never existed (1146 silent-empty pages, 2026-12-07):
 *   - cash_forecasts            (Accounting\CashFlowForecastService reads:
 *                                forecast_date, actual_date, tenant_id)
 *   - ai_property_suggestions   (AIManagementController::suggestions reads:
 *                                user_id, property_id, created_at)
 * Columns are limited to what existing queries reference. No writer exists
 * for either table yet — rows stay empty until a producer lands; the point
 * is that reads stop erroring. Idempotent (CREATE TABLE IF NOT EXISTS).
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec("CREATE TABLE IF NOT EXISTS cash_forecasts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
    forecast_date DATE NULL,
    actual_date DATE NULL,
    inflow_amount DECIMAL(15,2) NULL,
    outflow_amount DECIMAL(15,2) NULL,
    net_amount DECIMAL(15,2) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tenant_forecast (tenant_id, forecast_date),
    KEY idx_tenant_actual (tenant_id, actual_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "cash_forecasts ready\n";

$pdo->exec("CREATE TABLE IF NOT EXISTS ai_property_suggestions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
    user_id BIGINT UNSIGNED NULL,
    property_id BIGINT UNSIGNED NULL,
    suggestion TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tenant_created (tenant_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "ai_property_suggestions ready\n";
