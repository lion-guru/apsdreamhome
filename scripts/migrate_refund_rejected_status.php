<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_refund_rejected_status.php — add 'rejected' to booking_refunds.status
 * ENUM so the refund desk can record a rejected cancellation honestly
 * instead of abusing 'failed' (which means payment execution failed).
 * Idempotent.
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$row = $db->fetchOne("SELECT COLUMN_TYPE AS t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_refunds' AND COLUMN_NAME = 'status'");
$type = (string) ($row['t'] ?? '');
if (str_contains($type, "'rejected'")) {
    echo "SKIP rejected already in ENUM ($type)\n";
} else {
    $db->getConnection()->exec("ALTER TABLE booking_refunds MODIFY status ENUM('pending','approved','processed','rejected','failed') NOT NULL DEFAULT 'pending'");
    echo "WIDENED booking_refunds.status ENUM\n";
}
echo "refund status ready\n";
