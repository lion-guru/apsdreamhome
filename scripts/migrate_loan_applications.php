<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_loan_applications.php — home-loan application register (idempotent).
 *
 * Backlog R2-40: customers submit a loan application/intent (amount, tenure,
 * income, bank preference) tracked by the admin desk. This is a register
 * only — sanction decisions belong solely to the bank/NBFC; the desk tracks
 * status and documents, never promises approval.
 *
 * Usage: php scripts/migrate_loan_applications.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS loan_applications (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        customer_id INT NOT NULL,
        booking_id INT NULL,
        loan_amount DECIMAL(15,2) NOT NULL,
        tenure_years INT NOT NULL,
        monthly_income DECIMAL(12,2) NULL,
        bank_preference VARCHAR(100) NULL,
        notes TEXT NULL,
        status ENUM('pending','under_review','approved','rejected','completed','cancelled') NOT NULL DEFAULT 'pending',
        admin_notes VARCHAR(1000) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_loanapp_customer (tenant_id, customer_id),
        KEY idx_loanapp_status (tenant_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "loan_applications ready\n";
