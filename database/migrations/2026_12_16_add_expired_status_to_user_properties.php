<?php
/**
 * Add proper `expired` value to user_properties.status enum.
 *
 * Current live enum: pending, verified, approved, rejected, sold.
 * The resale expiry cron (scripts/cron_resale_expiry.php) needs a real
 * `expired` state instead of abusing `rejected` + admin_notes.
 *
 * Idempotent-ish: safe to re-run (ALTER re-applies the same enum).
 * Backfill converts any legacy workaround rows
 * (status='rejected' AND admin_notes LIKE 'expired:%') to `expired`.
 *
 * RUN ONLY ON EXPLICIT OWNER ORDER. Dry-run by default here:
 *   php database/migrations/2026_12_16_add_expired_status_to_user_properties.php --dry-run
 *   php database/migrations/2026_12_16_add_expired_status_to_user_properties.php --execute
 */

$config = require __DIR__ . '/../../config/database.php';
$pdo = new PDO(
    "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4",
    $config['username'],
    $config['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$execute = in_array('--execute', $argv, true);
$mode = $execute ? 'EXECUTE' : 'DRY-RUN';

echo "[{$mode}] user_properties.status expired enum migration\n";

$row = $pdo->query("SHOW COLUMNS FROM user_properties LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
echo "Current: {$row['Type']}\n";

$target = "enum('pending','verified','approved','rejected','sold','expired')";
if (strpos($row['Type'], "'expired'") !== false) {
    echo "Already migrated — nothing to do.\n";
    exit(0);
}

$backfill = $pdo->prepare("SELECT COUNT(*) FROM user_properties WHERE status = 'rejected' AND admin_notes LIKE 'expired:%'");
$backfill->execute();
$count = (int) $backfill->fetchColumn();
echo "Legacy workaround rows to convert: {$count}\n";

if (!$execute) {
    echo "Dry-run only. Re-run with --execute on explicit owner order.\n";
    exit(0);
}

$pdo->exec("ALTER TABLE user_properties MODIFY COLUMN status ENUM('pending','verified','approved','rejected','sold','expired') NOT NULL DEFAULT 'pending'");
echo "ALTER done.\n";

if ($count > 0) {
    $pdo->exec("UPDATE user_properties SET status = 'expired' WHERE status = 'rejected' AND admin_notes LIKE 'expired:%'");
    echo "Backfill converted {$count} row(s).\n";
}

$row2 = $pdo->query("SHOW COLUMNS FROM user_properties LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
echo "New: {$row2['Type']}\nDone.\n";
