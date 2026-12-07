<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_developers.php — builder/developer register (idempotent).
 *
 * Backlog R2-28: projects already carry a free-text developer_name; this
 * register gives each builder a proper row (contacts, KYC status) that
 * projects can reference by name. Admin-managed v1 — no external portal,
 * no document vault linkage yet.
 *
 * Usage: php scripts/migrate_developers.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS developers (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        name VARCHAR(255) NOT NULL,
        contact_person VARCHAR(255) NULL,
        email VARCHAR(255) NULL,
        phone VARCHAR(50) NULL,
        city VARCHAR(100) NULL,
        kyc_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
        status ENUM('active','inactive') NOT NULL DEFAULT 'active',
        notes TEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_dev_tenant_status (tenant_id, status),
        KEY idx_dev_tenant_name (tenant_id, name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "developers ready\n";
