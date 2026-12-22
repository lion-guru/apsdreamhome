<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_rental_tenancies.php — tenancy record for the rental workflow (idempotent).
 *
 * rental_listings + rental_payments had no backbone between an approved
 * listing and recorded rent: no tenancy row saying who lives there, from
 * when, at what rent, with which deposit. This creates rental_tenancies so
 * the desk can register one tenancy per listing and end it later.
 *
 * RECORD ONLY: no money moves, no lease PDF is generated, no online
 * collection. Agreements stay offline/legal-gated.
 *
 * Usage: php scripts/migrate_rental_tenancies.php
 */

require __DIR__ . '/../config/bootstrap.php';

$pdo = App\Core\Database\Database::getInstance()->getConnection();
$dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();

$tblStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'rental_tenancies'"
);
$tblStmt->execute([$dbName]);
if ((int)$tblStmt->fetchColumn() === 0) {
    $pdo->exec(
        "CREATE TABLE `rental_tenancies` (
            `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            `tenant_id` int(10) unsigned NOT NULL DEFAULT 1,
            `listing_id` bigint(20) unsigned NOT NULL,
            `owner_id` bigint(20) unsigned DEFAULT NULL,
            `tenant_user_id` bigint(20) unsigned DEFAULT NULL,
            `tenant_name` varchar(150) NOT NULL,
            `tenant_phone` varchar(20) NOT NULL,
            `start_date` date NOT NULL,
            `end_date` date DEFAULT NULL,
            `monthly_rent` decimal(12,2) NOT NULL DEFAULT 0.00,
            `security_deposit` decimal(12,2) NOT NULL DEFAULT 0.00,
            `status` enum('active','notice','ended','cancelled') NOT NULL DEFAULT 'active',
            `agreement_url` varchar(500) DEFAULT NULL,
            `notes` text DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_rt_listing` (`tenant_id`,`listing_id`),
            KEY `idx_rt_status` (`tenant_id`,`status`),
            KEY `idx_rt_tenant_user` (`tenant_user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );
    echo "created rental_tenancies\n";
} else {
    echo "rental_tenancies already exists\n";
}

echo "rental tenancies ready\n";
