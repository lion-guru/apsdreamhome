<?php
/**
 * Add 'wallet' to payment_transactions.payment_method (2026-12-21)
 *
 * The customer wallet EMI/token paths insert payment_method = 'wallet', which
 * the enum did not allow: under strict mode the INSERT raised 1265 and the
 * payment rolled back; otherwise the value was silently stored as ''.
 *
 * Idempotent.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

$col = $pdo->query("SHOW COLUMNS FROM payment_transactions LIKE 'payment_method'")->fetch(PDO::FETCH_ASSOC);
$type = (string)($col['Type'] ?? '');
if (str_contains($type, "'wallet'")) {
    echo "payment_method already allows wallet\n";
    exit(0);
}

$pdo->exec("ALTER TABLE payment_transactions MODIFY COLUMN payment_method ENUM('razorpay','stripe','paypal','upi','bank_transfer','wallet') NOT NULL");
$now = (string)$pdo->query("SHOW COLUMNS FROM payment_transactions LIKE 'payment_method'")->fetch(PDO::FETCH_ASSOC)['Type'];
echo "payment_method now: {$now}\n";
