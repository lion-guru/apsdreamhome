<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_land_approvals.php — NOC/CLU approval tracking columns on
 * land_parcels (R2-29 remainder). Status + date per approval; desk-updated
 * from the land bank page. Idempotent.
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();
foreach ([
    'noc_status' => "ADD COLUMN noc_status ENUM('pending','approved','rejected','not_required') NOT NULL DEFAULT 'pending' AFTER mutation_date",
    'noc_date' => "ADD COLUMN noc_date DATE NULL AFTER noc_status",
    'clu_status' => "ADD COLUMN clu_status ENUM('pending','approved','rejected','not_required') NOT NULL DEFAULT 'pending' AFTER noc_date",
    'clu_date' => "ADD COLUMN clu_date DATE NULL AFTER clu_status",
] as $col => $ddl) {
    $exists = (int) ($db->fetchOne(
        "SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'land_parcels' AND COLUMN_NAME = ?",
        [$col]
    )['c'] ?? 0) > 0;
    if ($exists) {
        echo "SKIP $col exists\n";
    } else {
        $pdo->exec("ALTER TABLE land_parcels $ddl");
        echo "ADDED $col\n";
    }
}
echo "land approvals ready\n";
