<?php

/**
 * migrate_visitor_entries.php — colony visitor register (idempotent).
 *
 * NOTE: visitor_logs is the web-analytics table (ip/page_url) — this is a
 * separate physical-gate register for colony visitors.
 *
 * Usage: php scripts/migrate_visitor_entries.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS visitor_entries (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        colony_id INT NULL,
        visitor_name VARCHAR(120) NOT NULL,
        visitor_phone VARCHAR(30) NULL,
        purpose VARCHAR(255) NULL,
        host_user_id INT NULL,
        entry_time DATETIME NOT NULL,
        exit_time DATETIME NULL,
        status ENUM('in','out') NOT NULL DEFAULT 'in',
        created_by INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_visitor_colony_date (colony_id, entry_time),
        KEY idx_visitor_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
echo "visitor_entries ready\n";
