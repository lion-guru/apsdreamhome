<?php
/**
 * Archive all rows from the generic `payment_schedules` table.
 *
 * Deep scan 2026-12-14 (owner delegation: decide yourself): the exact
 * table name `payment_schedules` has ZERO references in app/, routes/,
 * scripts/, config/, public/ and tests/ — only schema dumps
 * (schema_current.sql/schema_structure.sql) and its creation migration
 * (create_enterprise_features.php) mention it. Nothing reads or writes
 * it; live schedules live in booking_payment_schedules. Its 5 rows are
 * a June-2026 seed batch: 4 point at entities that do not exist
 * (bookings/plot_bookings 9001-9002, booking_emis 1 — all absent), and
 * the 5th (plot 1) is equally unread. Rows are moved to
 * payment_schedules_archive (created LIKE the source) following the
 * payouts/mlm_commissions archive precedent; the table itself is kept
 * (empty) for schema-dump consistency — never dropped here.
 *
 * Idempotent: CREATE TABLE IF NOT EXISTS + INSERT IGNORE by PK; a
 * re-run finds zero rows in payment_schedules and skips.
 *
 * Run: php database/migrations/archive_generic_payment_schedules_20261214.php
 */
require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();
if ($pdo === null) {
    fwrite(STDERR, "DB connection unavailable.\n");
    exit(1);
}

$pdo->exec("CREATE TABLE IF NOT EXISTS payment_schedules_archive LIKE payment_schedules");

$before = (int) $pdo->query("SELECT COUNT(*) FROM payment_schedules")->fetchColumn();
echo "rows in payment_schedules: {$before}\n";
if ($before === 0) {
    echo "SKIP nothing to archive\n";
    exit(0);
}

$pdo->beginTransaction();
try {
    $ins = $pdo->prepare("INSERT IGNORE INTO payment_schedules_archive SELECT * FROM payment_schedules");
    $ins->execute();
    $inserted = $ins->rowCount();

    $archived = (int) $pdo->query("SELECT COUNT(*) FROM payment_schedules_archive")->fetchColumn();
    if ($archived < $before) {
        throw new RuntimeException("archive count {$archived} < expected {$before}; aborting delete");
    }

    $del = $pdo->prepare("DELETE FROM payment_schedules");
    $del->execute();
    $deleted = $del->rowCount();

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "FAILED: " . $e->getMessage() . "\n");
    exit(1);
}

$left = (int) $pdo->query("SELECT COUNT(*) FROM payment_schedules")->fetchColumn();
$archTotal = (int) $pdo->query("SELECT COUNT(*) FROM payment_schedules_archive")->fetchColumn();
echo "inserted={$inserted} deleted={$deleted} payment_schedules_left={$left} archive_total={$archTotal}\n";
echo "DONE\n";
