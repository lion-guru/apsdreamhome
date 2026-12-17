<?php
/**
 * Create account_deletion_requests (2026-12-17).
 * Idempotent: CREATE TABLE IF NOT EXISTS only - additive, seeds nothing.
 *
 * Why: deletion was a consent_logs note with no lifecycle and no executor.
 * This table makes each request trackable end to end:
 *   scheduled -> executed | cancelled | rejected   (customer family, 30-day grace)
 *   admin_mediated                                 (associate/agent/staff - offboarding by admins)
 * Execution is anonymize+retain (never hard delete): financial records stay
 * for tax audit; KYC identifiers are retained per PMLA.
 */
require_once 'config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$exists = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'account_deletion_requests'")->fetchColumn();
if ((int) $exists > 0) {
    echo "SKIP account_deletion_requests (already exists)\nDone.\n";
    return;
}

$pdo->exec("CREATE TABLE account_deletion_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
    user_id BIGINT UNSIGNED NOT NULL,
    role_at_request VARCHAR(50) NOT NULL DEFAULT '',
    status ENUM('scheduled','admin_mediated','cancelled','rejected','executed') NOT NULL DEFAULT 'scheduled',
    reason VARCHAR(255) NULL,
    scheduled_for DATETIME NULL,
    executed_at DATETIME NULL,
    cancelled_at DATETIME NULL,
    rejected_at DATETIME NULL,
    reviewed_by INT NULL,
    executed_by VARCHAR(20) NULL,
    anonymized_email VARCHAR(150) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_adr_user (user_id),
    KEY idx_adr_status (status, scheduled_for),
    KEY idx_adr_tenant (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "CREATED account_deletion_requests\nDone.\n";
