<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_smart_home_requests.php — smart-home interest enquiry register (idempotent).
 *
 * Customers express interest in a smart-home device (optionally a specific
 * active iot_device_catalog entry, snapshotted by name) and a preferred
 * date; the desk tracks follow-up. This is an interest register only — no
 * price, order, payment or installation booking is created here.
 *
 * Usage: php scripts/migrate_smart_home_requests.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS smart_home_requests (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        customer_id INT NOT NULL,
        device_id INT NULL,
        device_name VARCHAR(150) NULL,
        preferred_date DATE NULL,
        notes TEXT NULL,
        status ENUM('pending','contacted','closed') NOT NULL DEFAULT 'pending',
        admin_notes VARCHAR(1000) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_smart_home_customer (tenant_id, customer_id),
        KEY idx_smart_home_status (tenant_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "smart_home_requests ready\n";
