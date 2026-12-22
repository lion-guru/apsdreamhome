<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_site_visit_events.php — real step history for site visits (idempotent).
 *
 * site_visits has no history table: workflow steps are appended to the
 * notes column, which an admin edit can overwrite. This creates
 * site_visit_events so every dispatch / status / assignment / outcome /
 * check-in step is kept as its own immutable row.
 *
 * Usage: php scripts/migrate_site_visit_events.php
 */

require __DIR__ . '/../config/bootstrap.php';

$pdo = App\Core\Database\Database::getInstance()->getConnection();
$dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();

$tblStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'site_visit_events'"
);
$tblStmt->execute([$dbName]);
if ((int)$tblStmt->fetchColumn() === 0) {
    $pdo->exec(
        "CREATE TABLE `site_visit_events` (
            `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            `tenant_id` int(10) unsigned NOT NULL DEFAULT 1,
            `site_visit_id` bigint(20) unsigned NOT NULL,
            `event_type` varchar(50) NOT NULL,
            `actor_type` varchar(20) DEFAULT NULL,
            `actor_id` bigint(20) unsigned DEFAULT NULL,
            `details` text DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_sve_visit` (`tenant_id`,`site_visit_id`,`created_at`),
            KEY `idx_sve_type` (`event_type`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );
    echo "created site_visit_events\n";
} else {
    echo "site_visit_events already exists\n";
}

echo "site visit events ready\n";
