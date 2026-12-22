<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_site_visit_owner_link.php — owner link on site visits (idempotent).
 *
 * A site visit booked against a marketplace listing (user_properties row)
 * needs to reach the listing owner's portal, not just the sales desk.
 * This adds a nullable owner_id + (tenant_id, owner_id) index to
 * site_visits. Existing rows and company colony visits stay NULL.
 *
 * Usage: php scripts/migrate_site_visit_owner_link.php
 */

require __DIR__ . '/../config/bootstrap.php';

$pdo = App\Core\Database\Database::getInstance()->getConnection();
$dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();

$colStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'site_visits' AND COLUMN_NAME = 'owner_id'"
);
$colStmt->execute([$dbName]);
if ((int)$colStmt->fetchColumn() === 0) {
    $pdo->exec("ALTER TABLE site_visits ADD COLUMN owner_id BIGINT UNSIGNED NULL DEFAULT NULL AFTER user_id");
    echo "added site_visits.owner_id\n";
} else {
    echo "site_visits.owner_id already exists\n";
}

$idxStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'site_visits' AND INDEX_NAME = 'idx_sv_owner'"
);
$idxStmt->execute([$dbName]);
if ((int)$idxStmt->fetchColumn() === 0) {
    $pdo->exec("ALTER TABLE site_visits ADD KEY idx_sv_owner (tenant_id, owner_id)");
    echo "added index idx_sv_owner (tenant_id, owner_id)\n";
} else {
    echo "index idx_sv_owner already exists\n";
}

echo "site_visits owner link ready\n";
