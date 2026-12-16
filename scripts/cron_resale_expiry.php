#!/usr/bin/env php
<?php
/**
 * Resale Expiry Cron — marks verified/approved user_properties older than
 * 90 days as `expired` (proper enum value, added by migration
 * 2026_12_16_add_expired_status_to_user_properties.php).
 *
 * Safe-by-default: if the `expired` enum value is not present yet, the
 * script reports and exits WITHOUT writing (never abuses `rejected`).
 *
 * Usage:
 *   php scripts/cron_resale_expiry.php            # dry-run (default)
 *   php scripts/cron_resale_expiry.php --execute  # apply
 */

$config = require __DIR__ . '/../config/database.php';
$pdo = new PDO(
    "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4",
    $config['username'],
    $config['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$execute = in_array('--execute', $argv, true);
$mode = $execute ? 'EXECUTE' : 'DRY-RUN';

$row = $pdo->query("SHOW COLUMNS FROM user_properties LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
$hasExpiredEnum = strpos((string) ($row['Type'] ?? ''), "'expired'") !== false;
if (!$hasExpiredEnum) {
    echo "[{$mode}] 'expired' enum not present yet — run migration first. Skipping (no writes).\n";
    exit(0);
}

$stmt = $pdo->query(
    "SELECT id, name, created_at, verified_at, expires_at FROM user_properties
      WHERE status IN ('verified','approved')
        AND (
             (expires_at IS NOT NULL AND expires_at < NOW())
          OR (expires_at IS NULL AND GREATEST(created_at, COALESCE(verified_at, created_at)) < DATE_SUB(NOW(), INTERVAL 90 DAY))
        )
      ORDER BY created_at ASC"
);
$candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
$count = count($candidates);
echo "[{$mode}] {$count} listing(s) older than 90 days pending expiry.\n";

if (!$execute) {
    foreach (array_slice($candidates, 0, 20) as $c) {
        echo "  would expire id={$c['id']} created={$c['created_at']}\n";
    }
    echo "Dry-run only. Re-run with --execute to apply.\n";
    exit(0);
}

$upd = $pdo->prepare("UPDATE user_properties SET status = 'expired', updated_at = NOW() WHERE id = ? AND status IN ('verified','approved')");
$done = 0;
foreach ($candidates as $c) {
    $upd->execute([(int) $c['id']]);
    $done += $upd->rowCount();
}
echo "Expired {$done} listing(s).\n";
