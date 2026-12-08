<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_rental_listings.php — rental listings + manual rent register (idempotent).
 *
 * Rental Management v1 (honest scope): owners submit listings that the desk
 * approves before they are shown as available, and the desk records rent
 * payments manually in a register. This is a listing/payment register only —
 * no lease or tenancy agreement is generated here (agreements stay
 * offline/legal-gated).
 *
 * Usage: php scripts/migrate_rental_listings.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS rental_listings (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        owner_id INT NOT NULL,
        title VARCHAR(150) NOT NULL,
        property_type ENUM('plot','house','flat','commercial','other') NOT NULL DEFAULT 'house',
        city VARCHAR(100) NOT NULL,
        area_sqft DECIMAL(12,2) NULL,
        expected_rent DECIMAL(12,2) NULL,
        description TEXT NULL,
        status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
        admin_notes VARCHAR(1000) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_rent_listing_owner (tenant_id, owner_id),
        KEY idx_rent_listing_status (tenant_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS rental_payments (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        listing_id BIGINT UNSIGNED NOT NULL,
        customer_id INT NOT NULL,
        period_label VARCHAR(30) NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        paid_date DATE NOT NULL,
        mode VARCHAR(30) NULL,
        recorded_by BIGINT UNSIGNED NULL,
        notes VARCHAR(1000) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_rent_payment_listing (tenant_id, listing_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "rental_listings ready\n";
echo "rental_payments ready\n";
