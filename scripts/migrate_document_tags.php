<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_document_tags.php — tags column for user_documents (idempotent).
 *
 * Backlog #6 (document categorization/tags, after the locker #3): customers
 * can attach free-text tags (comma-separated, max 255 chars) to their own
 * uploaded documents and filter the locker by tag.
 *
 * Usage: php scripts/migrate_document_tags.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$exists = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user_documents' AND COLUMN_NAME = 'tags'"
)->fetchColumn();

if ($exists === 0) {
    $pdo->exec("ALTER TABLE user_documents ADD COLUMN tags VARCHAR(255) NULL AFTER document_path");
    echo "tags column added\n";
} else {
    echo "tags column already present\n";
}
