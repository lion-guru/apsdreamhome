<?php
/**
 * S840 — Outbound Autopilot foundation (per-user opt-in + paced queue).
 *
 * Idempotent: re-running only SKIPs. No seed rows, no business data touched.
 *
 * IMPORTANT (honest scope): a consumer mobile number (Jio/Airtel/etc.) has NO
 * public API for programmatic SMS/calls. This foundation therefore hands off
 * to the EXISTING provider queues (SmsService / whatsapp_messages). Call
 * auto-dialing stays explicitly gated — real outbound calls are owner-only.
 */
$schema = 'apsdreamhome';

function apTableExists(PDO $pdo, string $table, string $schema): bool
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_NAME=?");
    $st->execute([$schema, $table]);
    return (int)$st->fetchColumn() > 0;
}

$pdo = new PDO(
    'mysql:host=localhost;dbname=' . $schema . ';charset=utf8mb4',
    'root',
    '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

if (!apTableExists($pdo, 'autopilot_settings', $schema)) {
    $pdo->exec("CREATE TABLE autopilot_settings (
        id INT(11) NOT NULL AUTO_INCREMENT,
        tenant_id INT(10) UNSIGNED NOT NULL DEFAULT 1,
        user_id BIGINT(20) NOT NULL,
        enabled TINYINT(1) NOT NULL DEFAULT 0,
        channels VARCHAR(100) NOT NULL DEFAULT 'sms,whatsapp',
        daily_cap INT(11) NOT NULL DEFAULT 300,
        hourly_cap INT(11) NOT NULL DEFAULT 20,
        pace_seconds INT(11) NOT NULL DEFAULT 30,
        quiet_start TIME NULL DEFAULT '21:00:00',
        quiet_end TIME NULL DEFAULT '08:00:00',
        consent_at DATETIME NULL DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_ap_settings (tenant_id, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "autopilot_settings: CREATED\n";
} else {
    echo "autopilot_settings: SKIP\n";
}

if (!apTableExists($pdo, 'autopilot_queue', $schema)) {
    $pdo->exec("CREATE TABLE autopilot_queue (
        id BIGINT(20) NOT NULL AUTO_INCREMENT,
        tenant_id INT(10) UNSIGNED NOT NULL DEFAULT 1,
        user_id BIGINT(20) NOT NULL,
        lead_id INT(11) NULL DEFAULT NULL,
        phone VARCHAR(20) NOT NULL,
        channel ENUM('sms','whatsapp','call') NOT NULL,
        message TEXT NOT NULL,
        scheduled_at DATETIME NOT NULL,
        status ENUM('pending','processing','sent','failed','skipped') NOT NULL DEFAULT 'pending',
        attempts INT(11) NOT NULL DEFAULT 0,
        provider_ref VARCHAR(255) NULL DEFAULT NULL,
        error TEXT NULL DEFAULT NULL,
        sent_at DATETIME NULL DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_ap_due (tenant_id, status, scheduled_at),
        KEY idx_ap_user (user_id, status, sent_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "autopilot_queue: CREATED\n";
} else {
    echo "autopilot_queue: SKIP\n";
}
