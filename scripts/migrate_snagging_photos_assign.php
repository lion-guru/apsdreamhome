<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_snagging_photos_assign.php — defect_reports photo + contractor
 * assignment columns (R2-27 remainder). photo_path stores a storage/app
 * relative path (validated upload, owner-checked serving); assigned_vendor_id
 * references vendors.id for the admin assign action.
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();
foreach ([
    'photo_path' => "ADD COLUMN photo_path VARCHAR(255) NULL AFTER priority",
    'assigned_vendor_id' => "ADD COLUMN assigned_vendor_id INT UNSIGNED NULL AFTER photo_path",
    'assigned_at' => "ADD COLUMN assigned_at DATETIME NULL AFTER assigned_vendor_id",
] as $col => $ddl) {
    $exists = (int) ($db->fetchOne(
        "SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'defect_reports' AND COLUMN_NAME = ?",
        [$col]
    )['c'] ?? 0) > 0;
    if ($exists) {
        echo "SKIP $col exists\n";
    } else {
        $pdo->exec("ALTER TABLE defect_reports $ddl");
        echo "ADDED $col\n";
    }
}
echo "snagging photo/assign ready\n";
