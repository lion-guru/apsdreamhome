<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_builder_applications.php — builder onboarding applications (idempotent).
 *
 * Round-3 #2 (honest v1): the developers register (R2-28) is admin-entered
 * only. External builders can now APPLY publicly (/builder-apply: firm,
 * contact, city, PAN/GST/RERA numbers as text references); the admin desk
 * (/admin/builder-onboarding) approves — approval creates the register row
 * in `developers` (kyc_status pending until the desk verifies documents)
 * and records developer_id back on the application. No document vault and
 * no builder self-service listing in v1 (product decision pending).
 *
 * Usage: php scripts/migrate_builder_applications.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS builder_applications (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        firm_name VARCHAR(150) NOT NULL,
        contact_person VARCHAR(120) NULL,
        email VARCHAR(190) NULL,
        phone VARCHAR(30) NOT NULL,
        city VARCHAR(100) NULL,
        pan_number VARCHAR(20) NULL,
        gst_number VARCHAR(20) NULL,
        rera_number VARCHAR(50) NULL,
        notes TEXT NULL,
        status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
        developer_id BIGINT UNSIGNED NULL,
        review_notes VARCHAR(1000) NULL,
        reviewed_by BIGINT UNSIGNED NULL,
        reviewed_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_bapp_status (tenant_id, status),
        KEY idx_bapp_phone (tenant_id, phone)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "builder_applications ready\n";
