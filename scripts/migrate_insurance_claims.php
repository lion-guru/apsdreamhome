<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_insurance_claims.php — insurance claim register (idempotent).
 *
 * Round-3 #1 (honest scope): insurance_plans / insurance_policies already
 * existed (catalogue + enrol, R2-3) but there was no way to FILE a claim.
 * Customers now file a claim against their own policy (claim type,
 * incident date inside policy validity, estimated loss, description);
 * the admin desk reviews and records the outcome (approved payout amount
 * is recorded, never paid by this system — the insurer/desk settles).
 * Supporting documents (FIR, photos) stay with the insurer/desk process.
 *
 * Usage: php scripts/migrate_insurance_claims.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS insurance_claims (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        policy_id INT UNSIGNED NOT NULL,
        customer_id INT UNSIGNED NOT NULL,
        claim_type ENUM('damage','theft','fire','water','other') NOT NULL DEFAULT 'other',
        incident_date DATE NOT NULL,
        estimated_loss DECIMAL(14,2) NULL,
        description TEXT NOT NULL,
        status ENUM('pending','under_review','approved','rejected','closed') NOT NULL DEFAULT 'pending',
        payout_amount DECIMAL(14,2) NULL,
        admin_notes VARCHAR(1000) NULL,
        reviewed_by BIGINT UNSIGNED NULL,
        reviewed_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_claim_customer (tenant_id, customer_id),
        KEY idx_claim_status (tenant_id, status),
        KEY idx_claim_policy (tenant_id, policy_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "insurance_claims ready\n";
