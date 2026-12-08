<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_social_image_url.php — widen social_media_posts.image_url (idempotent).
 *
 * CDN image URLs (Meta/Facebook picture URLs with signature params) exceed
 * the original VARCHAR(255), which broke Instagram draft creation with
 * "String data, right truncated". Widen to VARCHAR(1024).
 *
 * Usage: php scripts/migrate_social_image_url.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$col = $pdo->query("SHOW COLUMNS FROM social_media_posts LIKE 'image_url'")->fetch(PDO::FETCH_ASSOC);
if ($col && stripos((string) $col['Type'], 'varchar(1024)') === false) {
    $pdo->exec("ALTER TABLE social_media_posts MODIFY image_url VARCHAR(1024) NULL");
    echo "image_url widened to VARCHAR(1024)\n";
} else {
    echo "image_url already wide\n";
}
