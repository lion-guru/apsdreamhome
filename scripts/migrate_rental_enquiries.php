<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_rental_enquiries.php — rental enquiry register (idempotent).
 *
 * Backlog R2-41 v1 (honest scope): customers submit a rental requirement
 * (city, type, budget, move-in date); the desk tracks follow-up. This is an
 * enquiry register only — no leases, agreements, rent collection or
 * property listings are created here (agreements stay legal-gated).
 *
 * Usage: php scripts/migrate_rental_enquiries.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS rental_enquiries (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        customer_id INT NOT NULL,
        city VARCHAR(100) NOT NULL,
        property_type ENUM('plot','house','flat','commercial','other') NOT NULL DEFAULT 'house',
        budget_monthly DECIMAL(12,2) NULL,
        preferred_from DATE NOT NULL,
        notes TEXT NULL,
        status ENUM('pending','under_review','matched','closed','cancelled') NOT NULL DEFAULT 'pending',
        admin_notes VARCHAR(1000) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_rent_customer (tenant_id, customer_id),
        KEY idx_rent_status (tenant_id, status),
        KEY idx_rent_city (tenant_id, city)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "rental_enquiries ready\n";
