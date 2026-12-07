<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_document_share_links.php — expiring share links for locker documents (idempotent).
 *
 * Backlog #5: owners generate a capability link per document (random token,
 * only its SHA-256 hash stored), with expiry and one-click revoke. Public
 * download by token requires no login; the link itself is the credential,
 * so it is shown to the owner exactly once at creation.
 *
 * Usage: php scripts/migrate_document_share_links.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS document_share_links (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        document_id INT UNSIGNED NOT NULL,
        user_id INT UNSIGNED NOT NULL,
        token_hash CHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        revoked_at DATETIME NULL,
        last_accessed_at DATETIME NULL,
        access_count INT UNSIGNED NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uk_dsl_token (token_hash),
        KEY idx_dsl_doc (tenant_id, document_id),
        KEY idx_dsl_user (tenant_id, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "document_share_links ready\n";
