<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_document_acknowledgements.php — document acknowledgement records (idempotent).
 *
 * Backlog #1 v1 (honest scope): customers record an explicit acknowledgement
 * ("I have viewed this document") on their own locker documents, with
 * timestamp/IP/user-agent. This is an acknowledgement log only — it is NOT
 * a legally valid electronic signature and is labelled as such everywhere
 * it appears. A real e-sign flow still needs a sign-provider decision.
 *
 * Usage: php scripts/migrate_document_acknowledgements.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS document_acknowledgements (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        document_id INT UNSIGNED NOT NULL,
        user_id INT UNSIGNED NOT NULL,
        ip_address VARCHAR(45) NULL,
        user_agent VARCHAR(255) NULL,
        acknowledged_at DATETIME NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uk_ack_doc_user (document_id, user_id),
        KEY idx_ack_user (tenant_id, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "document_acknowledgements ready\n";
