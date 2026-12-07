<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_renovation_requests.php — renovation enquiry register (idempotent).
 *
 * Backlog R2-34: customers raise a renovation enquiry for their booked
 * plot/property (scope, budget range, preferred start); the admin desk
 * assigns a vendor and tracks status. No payment or quote commitment is
 * made in-system — vendor quotes stay a desk conversation.
 *
 * Usage: php scripts/migrate_renovation_requests.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS renovation_requests (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        customer_id INT NOT NULL,
        booking_id INT NULL,
        scope ENUM('full_home','interior','exterior','kitchen','bathroom','other') NOT NULL DEFAULT 'interior',
        budget_range VARCHAR(50) NULL,
        preferred_start DATE NOT NULL,
        notes TEXT NULL,
        status ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
        assigned_vendor_id INT NULL,
        admin_notes VARCHAR(1000) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_rvr_customer (tenant_id, customer_id),
        KEY idx_rvr_status (tenant_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "renovation_requests ready\n";
