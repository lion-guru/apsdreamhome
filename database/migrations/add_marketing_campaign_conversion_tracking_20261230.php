<?php
/**
 * Marketing campaign conversion tracking (2026-12-30)
 *
 * Adds lightweight conversion/click/open tracking for marketing campaigns.
 * - marketing_campaigns.converted_count
 * - marketing_campaign_recipients.tracking_token/click_count/converted_at/conversion_source
 * - marketing_campaign_events event log table
 *
 * Idempotent. NO DATA LOSS. Run only with explicit owner confirmation.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function colExists(PDO $pdo, string $table, string $col): bool {
    $tableSafe = str_replace('`', '', $table);
    $colSafe = $pdo->quote($col);
    $stmt = $pdo->query("SHOW COLUMNS FROM `{$tableSafe}` LIKE {$colSafe}");
    return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
}
function tableExists(PDO $pdo, string $table): bool {
    $tableSafe = $pdo->quote($table);
    $stmt = $pdo->query("SHOW TABLES LIKE {$tableSafe}");
    return (bool)$stmt->fetch(PDO::FETCH_NUM);
}

if (!tableExists($pdo, 'marketing_campaigns')) {
    echo "marketing_campaigns missing; nothing to do\n";
    exit(0);
}

// marketing_campaigns.converted_count
if (!colExists($pdo, 'marketing_campaigns', 'converted_count')) {
    $pdo->exec("ALTER TABLE marketing_campaigns ADD COLUMN converted_count INT(11) NOT NULL DEFAULT 0 AFTER clicked_count");
    echo "added marketing_campaigns.converted_count\n";
} else {
    echo "marketing_campaigns.converted_count already exists\n";
}
if (!colExists($pdo, 'marketing_campaigns', 'last_conversion_at')) {
    $pdo->exec("ALTER TABLE marketing_campaigns ADD COLUMN last_conversion_at TIMESTAMP NULL DEFAULT NULL AFTER converted_count");
    echo "added marketing_campaigns.last_conversion_at\n";
} else {
    echo "marketing_campaigns.last_conversion_at already exists\n";
}

// marketing_campaign_recipients tracking columns
if (tableExists($pdo, 'marketing_campaign_recipients')) {
    $adds = [
        'tracking_token' => "ALTER TABLE marketing_campaign_recipients ADD COLUMN tracking_token VARCHAR(64) NULL DEFAULT NULL AFTER channel",
        'click_count' => "ALTER TABLE marketing_campaign_recipients ADD COLUMN click_count INT(11) NOT NULL DEFAULT 0 AFTER clicked_at",
        'converted_at' => "ALTER TABLE marketing_campaign_recipients ADD COLUMN converted_at DATETIME NULL DEFAULT NULL AFTER click_count",
        'conversion_source' => "ALTER TABLE marketing_campaign_recipients ADD COLUMN conversion_source VARCHAR(50) NULL DEFAULT NULL AFTER converted_at",
    ];
    foreach ($adds as $col => $sql) {
        if (!colExists($pdo, 'marketing_campaign_recipients', $col)) {
            $pdo->exec($sql);
            echo "added marketing_campaign_recipients.{$col}\n";
        } else {
            echo "marketing_campaign_recipients.{$col} already exists\n";
        }
    }
    // index for token lookup (idempotent best-effort)
    try {
        $idx = $pdo->query("SHOW INDEX FROM `marketing_campaign_recipients` WHERE Key_name = " . $pdo->quote('idx_mcr_tracking_token'))->fetch(PDO::FETCH_ASSOC);
        if (!$idx) {
            $pdo->exec("ALTER TABLE `marketing_campaign_recipients` ADD INDEX `idx_mcr_tracking_token` (`tracking_token`)");
            echo "added idx_mcr_tracking_token\n";
        } else {
            echo "idx_mcr_tracking_token already exists\n";
        }
    } catch (Throwable $e) {
        echo "index skipped: " . $e->getMessage() . "\n";
    }
}

// event log table
if (!tableExists($pdo, 'marketing_campaign_events')) {
    $pdo->exec("CREATE TABLE marketing_campaign_events (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
        campaign_id BIGINT UNSIGNED NOT NULL,
        recipient_id BIGINT UNSIGNED NULL DEFAULT NULL,
        event_type VARCHAR(30) NOT NULL,
        channel VARCHAR(30) NULL DEFAULT NULL,
        target_url TEXT NULL,
        ip_address VARCHAR(45) NULL DEFAULT NULL,
        user_agent VARCHAR(500) NULL DEFAULT NULL,
        meta_json LONGTEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_mce_campaign (campaign_id),
        KEY idx_mce_recipient (recipient_id),
        KEY idx_mce_type_created (event_type, created_at),
        KEY idx_mce_tenant (tenant_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "created marketing_campaign_events\n";
} else {
    echo "marketing_campaign_events already exists\n";
}

echo "DONE (migration file executed only when you run it explicitly).\n";
