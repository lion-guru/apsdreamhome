<?php
/**
 * Add booking_payment_schedules.waived_interest (2026-12-22)
 *
 * The interest-free EMI offer needs to record the interest that was waived per
 * installment (same idea as loan_installments.waived_interest). Without the
 * column the customer-facing statement can only show a quote, never the
 * savings actually granted.
 *
 * Idempotent.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

$col = $pdo->query("SHOW COLUMNS FROM booking_payment_schedules LIKE 'waived_interest'")->fetch(PDO::FETCH_ASSOC);
if ($col) {
    echo "waived_interest already exists: {$col['Type']}\n";
    exit(0);
}

$pdo->exec("ALTER TABLE booking_payment_schedules ADD COLUMN waived_interest DECIMAL(15,2) NOT NULL DEFAULT 0.00");
$col = $pdo->query("SHOW COLUMNS FROM booking_payment_schedules LIKE 'waived_interest'")->fetch(PDO::FETCH_ASSOC);
echo "added: " . ($col ? $col['Type'] : 'FAILED') . "\n";
