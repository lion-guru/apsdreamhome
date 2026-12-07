<?php

if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

/**
 * migrate_referral_lead_fields.php — lead detail columns on referrals (idempotent).
 *
 * Channel-partner submitted leads previously recorded only email+code and
 * dropped the lead's name/phone/interest/budget. Adds those columns so a
 * submitted lead is actually usable by the sales desk.
 *
 * Usage: php scripts/migrate_referral_lead_fields.php
 */

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

foreach ([
    'referred_name' => "ADD COLUMN referred_name VARCHAR(255) NULL",
    'referred_phone' => "ADD COLUMN referred_phone VARCHAR(50) NULL",
    'lead_interest' => "ADD COLUMN lead_interest VARCHAR(255) NULL",
    'lead_budget' => "ADD COLUMN lead_budget DECIMAL(15,2) NULL",
] as $column => $definition) {
    $exists = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'referrals' AND COLUMN_NAME = '" . $column . "'"
    )->fetchColumn();
    if ($exists === 0) {
        $pdo->exec("ALTER TABLE referrals " . $definition);
        echo "added $column\n";
    }
}
