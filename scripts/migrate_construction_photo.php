<?php

/**
 * migrate_construction_photo.php — add photo_path to construction_progress (idempotent).
 *
 * Usage: php scripts/migrate_construction_photo.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$exists = $db->fetchOne(
    "SELECT COUNT(*) c FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'construction_progress' AND COLUMN_NAME = 'photo_path'"
);
if ((int) ($exists['c'] ?? 0) === 0) {
    $db->getConnection()->exec("ALTER TABLE construction_progress ADD COLUMN photo_path VARCHAR(500) NULL");
    echo "photo_path added\n";
} else {
    echo "photo_path already exists\n";
}
