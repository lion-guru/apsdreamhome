<?php
/**
 * Migration: Create channel_partners table + partner_id column on referrals
 * External channel partners (property dealers, lawyers, brokers) who refer leads.
 */
require_once __DIR__ . '/../config/bootstrap_cli.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$pdo = $db->getConnection();

// Create channel_partners table
$pdo->exec("
    CREATE TABLE IF NOT EXISTS channel_partners (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT UNSIGNED NULL,
        name VARCHAR(200) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        email VARCHAR(200) NULL,
        commission_rate DECIMAL(5,2) NOT NULL DEFAULT 1.00 COMMENT 'Percentage commission on converted lead booking value',
        status ENUM('pending','active','suspended','rejected') NOT NULL DEFAULT 'pending',
        referral_code VARCHAR(20) NOT NULL UNIQUE,
        total_leads INT UNSIGNED NOT NULL DEFAULT 0,
        converted_leads INT UNSIGNED NOT NULL DEFAULT 0,
        total_commission DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_tenant (tenant_id),
        INDEX idx_status (status),
        INDEX idx_referral_code (referral_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");
echo "Created channel_partners table.\n";

// Add partner_id column to referrals if not exists
$cols = $pdo->query("SHOW COLUMNS FROM referrals")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('partner_id', $cols)) {
    $pdo->exec("ALTER TABLE referrals ADD COLUMN partner_id BIGINT UNSIGNED NULL AFTER id");
    $pdo->exec("ALTER TABLE referrals ADD INDEX idx_partner (partner_id)");
    echo "Added partner_id column to referrals table.\n";
} else {
    echo "partner_id column already exists in referrals. Skipping.\n";
}

// Verify
$cols = $pdo->query("SHOW COLUMNS FROM channel_partners")->fetchAll(PDO::FETCH_COLUMN);
if (in_array('id', $cols) && in_array('referral_code', $cols)) {
    echo "Verification OK: channel_partners table ready.\n";
} else {
    echo "ERROR: channel_partners table not created properly.\n";
    exit(1);
}

$cols = $pdo->query("SHOW COLUMNS FROM referrals WHERE Field = 'partner_id'")->fetch();
if ($cols) {
    echo "Verification OK: partner_id column added to referrals.\n";
} else {
    echo "ERROR: partner_id column not found.\n";
    exit(1);
}
