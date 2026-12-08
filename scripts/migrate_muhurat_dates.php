<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_muhurat_dates.php — muhurat (auspicious dates) register (idempotent).
 *
 * Honest scope: dates are entered manually by the admin desk from
 * traditional calendars. This system computes no panchang and stores no
 * fabricated auspicious-date data — the table starts empty.
 *
 * Usage: php scripts/migrate_muhurat_dates.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS muhurat_dates (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        muhurat_date DATE NOT NULL,
        label VARCHAR(150) NOT NULL,
        notes VARCHAR(1000) NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_by BIGINT UNSIGNED NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_muhurat_tenant_date (tenant_id, muhurat_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "muhurat_dates ready\n";
