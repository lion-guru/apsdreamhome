<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_builder_portal.php — Builder Portal Phase-2 v1 (idempotent).
 *
 * Builder login accounts + self-listed project applications:
 *  - builder_accounts: phone+password login, created only for firms that
 *    already have an APPROVED row in the developers register (matched by
 *    phone at registration); firm_name is a snapshot of the entered name.
 *  - builder_project_listings: builder-submitted projects awaiting admin
 *    review; approval creates a minimal row in `projects` and records
 *    project_id back here.
 *  - builder_login_attempts: sha256(phone|ip) throttle log (mirrors
 *    partner_login_attempts) — no raw phone/IP at rest.
 *
 * Usage: php scripts/migrate_builder_portal.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS builder_accounts (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        developer_id BIGINT UNSIGNED NOT NULL,
        firm_name VARCHAR(150) NOT NULL,
        phone VARCHAR(30) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        status ENUM('active','suspended') NOT NULL DEFAULT 'active',
        last_login_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_bacct_tenant_phone (tenant_id, phone)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS builder_project_listings (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        developer_id BIGINT UNSIGNED NOT NULL,
        account_id BIGINT UNSIGNED NOT NULL,
        project_name VARCHAR(200) NOT NULL,
        city VARCHAR(100) NULL,
        project_type VARCHAR(50) NULL,
        total_plots INT NULL,
        description TEXT NULL,
        rera_number VARCHAR(50) NULL,
        status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
        admin_notes VARCHAR(1000) NULL,
        project_id BIGINT UNSIGNED NULL,
        reviewed_by BIGINT UNSIGNED NULL,
        reviewed_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_bpl_tenant_developer (tenant_id, developer_id),
        KEY idx_bpl_tenant_status (tenant_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS builder_login_attempts (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        attempt_key CHAR(64) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_bla_key_time (attempt_key, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "builder_accounts ready\n";
echo "builder_project_listings ready\n";
echo "builder_login_attempts ready\n";
