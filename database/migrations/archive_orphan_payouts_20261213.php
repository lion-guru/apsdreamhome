<?php
/**
 * Archive orphan seed rows from the legacy `payouts` table.
 *
 * Audit 2026-12-13 (docs/devlog/money_blackhole_audit_20261212.md):
 * all 5 rows in `payouts` have associate_id NULL, empty period and
 * payout_percent 0 — completed rows even have paid_at NULL. No writer
 * exists in app/ or scripts/ (the table is only read, by associate_id,
 * in Associate\ExportController), so these rows match no associate and
 * nothing is payable from them. They are moved to `payouts_archive`
 * (created LIKE payouts) and removed from the live table.
 *
 * Idempotent: CREATE TABLE IF NOT EXISTS + INSERT IGNORE by primary
 * key; a re-run finds zero associate_id-NULL rows in `payouts`.
 *
 * Run: php database/migrations/archive_orphan_payouts_20261213.php
 * Owner-approved 2026-12-13 ("do next all"). Rows preserved in archive.
 */
require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();
if ($pdo === null) {
    fwrite(STDERR, "DB connection unavailable.\n");
    exit(1);
}

$pdo->exec("CREATE TABLE IF NOT EXISTS payouts_archive LIKE payouts");

$before = (int) $pdo->query("SELECT COUNT(*) FROM payouts WHERE associate_id IS NULL")->fetchColumn();
echo "orphan rows in payouts (associate_id IS NULL): {$before}\n";
if ($before === 0) {
    echo "SKIP nothing to archive\n";
    exit(0);
}

$pdo->beginTransaction();
try {
    $ins = $pdo->prepare("INSERT IGNORE INTO payouts_archive SELECT * FROM payouts WHERE associate_id IS NULL");
    $ins->execute();
    $inserted = $ins->rowCount();

    $archived = (int) $pdo->query("SELECT COUNT(*) FROM payouts_archive")->fetchColumn();
    if ($archived < $before) {
        throw new RuntimeException("archive count {$archived} < expected {$before}; aborting delete");
    }

    $del = $pdo->prepare("DELETE FROM payouts WHERE associate_id IS NULL");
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

$left = (int) $pdo->query("SELECT COUNT(*) FROM payouts")->fetchColumn();
$archTotal = (int) $pdo->query("SELECT COUNT(*) FROM payouts_archive")->fetchColumn();
echo "inserted={$inserted} deleted={$deleted} payouts_left={$left} payouts_archive_total={$archTotal}\n";
echo "DONE\n";
