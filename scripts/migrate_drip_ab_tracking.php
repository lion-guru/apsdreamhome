<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_drip_ab_tracking.php — drip email A/B testing + open/click tracking (idempotent).
 *
 * Backlog #23: marketing campaigns already track opens/clicks, but the drip
 * path never recorded opens (drip_email_log had no opened_at/clicked_at) and
 * had no variant assignment. Adds:
 *   - drip_campaigns.is_ab_test        (opt-in flag; default 0 = unchanged behaviour)
 *   - drip_emails.variant_subject      (subject B for the A/B split)
 *   - drip_email_log.variant           (assigned variant 'A'/'B')
 *   - drip_email_log.opened_at/clicked_at (tracking capture timestamps)
 *
 * Usage: php scripts/migrate_drip_ab_tracking.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$addColumn = static function (string $table, string $column, string $definition) use ($pdo): void {
    $exists = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . $table . "' AND COLUMN_NAME = '" . $column . "'"
    )->fetchColumn();
    if ($exists === 0) {
        $pdo->exec("ALTER TABLE " . $table . " ADD COLUMN " . $definition);
        echo "added $table.$column\n";
    }
};

$addColumn('drip_campaigns', 'is_ab_test', "is_ab_test TINYINT(1) NOT NULL DEFAULT 0");
$addColumn('drip_emails', 'variant_subject', "variant_subject VARCHAR(255) NULL");
$addColumn('drip_email_log', 'variant', "variant CHAR(1) NULL");
$addColumn('drip_email_log', 'opened_at', "opened_at DATETIME NULL");
$addColumn('drip_email_log', 'clicked_at', "clicked_at DATETIME NULL");

echo "drip A/B tracking columns ready\n";
