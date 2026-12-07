<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_visitor_blacklist.php — blacklist flag for visitor_entries (R2-10
 * remainder). Gate staff toggle it from the visitor register; plain flag,
 * no blocking logic implied beyond the visible badge/warning.
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$has = (int) ($db->fetchOne(
    "SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitor_entries' AND COLUMN_NAME = 'is_blacklisted'"
)['c'] ?? 0) > 0;
if ($has) {
    echo "SKIP is_blacklisted exists\n";
} else {
    $db->getConnection()->exec("ALTER TABLE visitor_entries ADD COLUMN is_blacklisted TINYINT(1) NOT NULL DEFAULT 0 AFTER status");
    echo "ADDED is_blacklisted\n";
}
echo "visitor blacklist ready\n";
