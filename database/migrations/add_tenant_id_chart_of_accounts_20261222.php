<?php
/**
 * Add tenant_id to chart_of_accounts (2026-12-22)
 *
 * Part of the tenant_id rollout started with the township_water_logs pilot.
 * ChartOfAccountController, JournalEntryController, RecurringJournalEntryController,
 * JournalEntryService, FinancialReportsService and RecurringTransactionService now
 * write tenant_id and scope their chart_of_accounts reads for tenant > 1;
 * existing rows belong to the company tenant (1).
 *
 * Idempotent.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

$col = $pdo->query("SHOW COLUMNS FROM chart_of_accounts LIKE 'tenant_id'")->fetch(PDO::FETCH_ASSOC);
if ($col) {
    echo "chart_of_accounts.tenant_id already exists\n";
    exit(0);
}

$pdo->exec("ALTER TABLE chart_of_accounts
    ADD COLUMN tenant_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id,
    ADD INDEX idx_tenant (tenant_id)");

$count = (int)$pdo->query('SELECT COUNT(*) FROM chart_of_accounts')->fetchColumn();
echo "chart_of_accounts.tenant_id added (existing {$count} rows -> tenant 1)\n";
