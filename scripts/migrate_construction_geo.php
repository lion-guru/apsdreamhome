<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_construction_geo.php — optional geo-tag columns on
 * construction_progress (R2-15 remainder). Capture page fills them from
 * browser geolocation ("Use my location"); records without a fix store
 * NULL. Idempotent.
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();
foreach (['latitude', 'longitude'] as $col) {
    $exists = (int) ($db->fetchOne(
        "SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'construction_progress' AND COLUMN_NAME = ?",
        [$col]
    )['c'] ?? 0) > 0;
    if ($exists) {
        echo "SKIP $col exists\n";
    } else {
        $pdo->exec("ALTER TABLE construction_progress ADD COLUMN $col DECIMAL(10,7) NULL AFTER photo_path");
        echo "ADDED $col\n";
    }
}
echo "construction geo ready\n";
