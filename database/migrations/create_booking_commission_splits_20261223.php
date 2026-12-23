<?php
/**
 * Create booking_commission_splits (2026-12-23).
 * Idempotent: CREATE TABLE IF NOT EXISTS only - additive, seeds nothing.
 *
 * Why: one booking commission today has a single beneficiary. Real deals
 * involve the associate who brought the customer (source) and whoever
 * closed it (office/senior/MD/another associate). This table records each
 * share so the ledger can pay both without ever taking the customer away
 * from the source associate (see CustomerOwnershipService).
 *
 * Rules implemented by App\Services\Commission\SplitCalculator:
 *   - source = customer's locked sponsor, always
 *   - closer share only when closer != source (default 30%, configurable)
 *   - shares are rounded to paise and always add up to the full amount
 *
 * Status flow: pending -> paid (or cancelled when the booking is cancelled).
 * payment_reference can hold the payout/ledger id once wired.
 */
require_once 'config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$exists = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_commission_splits'")->fetchColumn();
if ((int) $exists > 0) {
    echo "SKIP booking_commission_splits (already exists)\nDone.\n";
    return;
}

$pdo->exec("CREATE TABLE booking_commission_splits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
    booking_id BIGINT UNSIGNED NOT NULL,
    booking_source VARCHAR(20) NOT NULL DEFAULT 'plot_bookings',
    beneficiary_user_id INT UNSIGNED NOT NULL,
    split_role ENUM('source','closer') NOT NULL,
    pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status ENUM('pending','paid','cancelled') NOT NULL DEFAULT 'pending',
    payment_reference VARCHAR(100) NULL,
    notes VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_bcs_booking_role (booking_source, booking_id, split_role),
    KEY idx_bcs_beneficiary (beneficiary_user_id),
    KEY idx_bcs_status (status),
    KEY idx_bcs_tenant (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "CREATED booking_commission_splits\nDone.\n";
