<?php

/**
 * migrate_partner_login_attempts.php — partner login throttling log (idempotent).
 *
 * Security round-2 H1: partner login (phone + referral code) had no attempt
 * throttling. Rows store sha256(phone|ip) hashes only (no raw phone/IP),
 * pruned implicitly by the 15-minute window check in doLogin().
 *
 * Usage: php scripts/migrate_partner_login_attempts.php
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require __DIR__ . '/../config/bootstrap.php';

$db = App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS partner_login_attempts (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        attempt_key CHAR(64) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_pla_key_time (attempt_key, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

echo "partner_login_attempts ready\n";
