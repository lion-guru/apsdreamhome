<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_moving_requests.php — moving & packing enquiries (R2-8 remainder).
 * Customer requests a move; admin desk assigns a vendor from the vendors
 * register. Quotes/payments stay manual desk conversations — this table
 * records the request and tracking only.
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$db->getConnection()->exec("CREATE TABLE IF NOT EXISTS moving_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
    user_id INT UNSIGNED NULL,
    booking_id INT UNSIGNED NULL,
    from_city VARCHAR(120) NOT NULL,
    to_city VARCHAR(120) NOT NULL,
    move_date DATE NULL,
    items_summary VARCHAR(500) NULL,
    budget VARCHAR(100) NULL,
    notes TEXT NULL,
    assigned_vendor_id INT UNSIGNED NULL,
    status ENUM('pending','confirmed','assigned','completed','cancelled') NOT NULL DEFAULT 'pending',
    admin_notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tenant_status (tenant_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "moving_requests ready\n";
