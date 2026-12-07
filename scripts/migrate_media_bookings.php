<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_media_bookings.php — photography/videography service requests (idempotent).
 *
 * Customers request a photo/video shoot for their booked plot/property event
 * (e.g. pre-possession walkthrough, site progress capture); the admin desk
 * assigns a crew/vendor and tracks status. No payment is taken here —
 * pricing/advance stays a manual desk conversation.
 *
 * Usage: php scripts/migrate_media_bookings.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS media_service_requests (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        customer_id INT NOT NULL,
        booking_id INT NULL,
        service_type ENUM('photography','videography','photo_video') NOT NULL DEFAULT 'photo_video',
        preferred_date DATE NOT NULL,
        location_text VARCHAR(255) NULL,
        notes TEXT NULL,
        status ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
        assigned_vendor_id INT NULL,
        admin_notes VARCHAR(1000) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_msr_customer (tenant_id, customer_id),
        KEY idx_msr_status (tenant_id, status),
        KEY idx_msr_date (tenant_id, preferred_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "media_service_requests ready\n";
