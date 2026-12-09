<?php
/**
 * Booking refund installment schedules (deed Sec 2.9/3.2: max 180 working
 * days, staggered installments per company cash-flow).
 *
 * Idempotent migration: creates booking_refund_schedules only if missing.
 * Run: php database/migrations/create_booking_refund_schedules_20261209.php
 * Owner-ordered 2026-12-09 (cancellation deed fixes). No data touched.
 */
require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getPdo();
if ($pdo === null) {
    fwrite(STDERR, "DB connection unavailable.\n");
    exit(1);
}
$exists = $pdo->query(
    "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_refund_schedules'"
)->fetchColumn();
if ((int)$exists > 0) {
    echo "SKIP booking_refund_schedules already exists\n";
    exit(0);
}
$pdo->exec(
    "CREATE TABLE booking_refund_schedules (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        refund_id BIGINT UNSIGNED NOT NULL,
        booking_id BIGINT UNSIGNED NOT NULL,
        installment_no INT NOT NULL DEFAULT 1,
        due_date DATE NULL,
        amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        paid_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        paid_date DATE NULL,
        payment_method VARCHAR(50) NULL,
        transaction_ref VARCHAR(100) NULL,
        status ENUM('pending','paid','cancelled') NOT NULL DEFAULT 'pending',
        notes TEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_brs_refund (refund_id),
        KEY idx_brs_booking (booking_id),
        KEY idx_brs_tenant (tenant_id),
        CONSTRAINT fk_brs_refund FOREIGN KEY (refund_id) REFERENCES booking_refunds(id) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_brs_booking FOREIGN KEY (booking_id) REFERENCES plot_bookings(id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
echo "OK booking_refund_schedules created\n";
