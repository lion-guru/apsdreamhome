<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_rag_versions.php — RAG document version snapshots (idempotent).
 *
 * Backlog #12: every same-title re-upload (and manual snapshot) stores the
 * previous content in ai_knowledge_versions before replacement, enabling
 * summary diff + rollback through the existing chunk/embed pipeline.
 * Snapshots are immutable; rollback snapshots the current content first
 * (reason 'pre_rollback') so no state is ever unrecoverable.
 *
 * Usage: php scripts/migrate_rag_versions.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS ai_knowledge_versions (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        knowledge_base_id INT UNSIGNED NOT NULL,
        version_no INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        content LONGTEXT NOT NULL,
        source VARCHAR(100) NULL,
        tags LONGTEXT NULL,
        metadata LONGTEXT NULL,
        visibility ENUM('public','staff','admin') NOT NULL DEFAULT 'admin',
        content_hash CHAR(64) NOT NULL,
        char_count INT NOT NULL DEFAULT 0,
        word_count INT NOT NULL DEFAULT 0,
        chunk_count INT NOT NULL DEFAULT 0,
        embedding_model VARCHAR(100) NULL,
        reason VARCHAR(50) NOT NULL,
        created_by INT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uk_ragv (tenant_id, knowledge_base_id, version_no),
        KEY idx_ragv_doc (tenant_id, knowledge_base_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "ai_knowledge_versions ready\n";
