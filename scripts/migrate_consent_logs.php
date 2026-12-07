<?php

/**
 * migrate_consent_logs.php — consent/request audit trail for DPDP v1 (idempotent).
 *
 * Usage: php scripts/migrate_consent_logs.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS consent_logs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        user_id BIGINT UNSIGNED NOT NULL,
        consent_type VARCHAR(40) NOT NULL,
        status ENUM('granted','withdrawn','pending','completed') NOT NULL DEFAULT 'pending',
        source VARCHAR(60) NULL,
        ip_address VARCHAR(45) NULL,
        note VARCHAR(500) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_consent_user (user_id),
        KEY idx_consent_type_status (consent_type, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
echo "consent_logs ready\n";
