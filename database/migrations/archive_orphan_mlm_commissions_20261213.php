<?php
/**
 * Archive orphan rows from the legacy `mlm_commissions` table
 * (associate_id IS NULL only).
 *
 * Audit 2026-12-13: 8 pending rows total. 6 have associate_id NULL
 * (ids 3-8, one 2026-05-12 seed batch, round amounts, properties 5-7)
 * — no beneficiary exists, so nothing is payable from them, and no
 * code in app/ reads or writes this table (live engine is
 * mlm_commission_ledger). Rows are moved to mlm_commissions_archive
 * (created LIKE the source) and removed from the live table, mirroring
 * the payouts archive earlier the same day.
 *
 * Deliberately NOT touched: ids 1-2 (associate_id = 1, Rs48,284 +
 * Rs3,00,000 pending). Those have a nominal beneficiary in data terms;
 * clearing ledger rows naming a person is a finance decision, not an
 * ops cleanup.
 *
 * Idempotent: CREATE TABLE IF NOT EXISTS + INSERT IGNORE by PK.
 * Run: php database/migrations/archive_orphan_mlm_commissions_20261213.php
 * Autonomous ops decision 2026-12-13 (owner delegation: decide yourself).
 */
require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();
if ($pdo === null) {
    fwrite(STDERR, "DB connection unavailable.\n");
    exit(1);
}

$pdo->exec("CREATE TABLE IF NOT EXISTS mlm_commissions_archive LIKE mlm_commissions");

$before = (int) $pdo->query("SELECT COUNT(*) FROM mlm_commissions WHERE associate_id IS NULL")->fetchColumn();
echo "orphan rows in mlm_commissions (associate_id IS NULL): {$before}\n";
if ($before === 0) {
    echo "SKIP nothing to archive\n";
    exit(0);
}

$pdo->beginTransaction();
try {
    $ins = $pdo->prepare("INSERT IGNORE INTO mlm_commissions_archive SELECT * FROM mlm_commissions WHERE associate_id IS NULL");
    $ins->execute();
    $inserted = $ins->rowCount();

    $archived = (int) $pdo->query("SELECT COUNT(*) FROM mlm_commissions_archive")->fetchColumn();
    if ($archived < $before) {
        throw new RuntimeException("archive count {$archived} < expected {$before}; aborting delete");
    }

    $del = $pdo->prepare("DELETE FROM mlm_commissions WHERE associate_id IS NULL");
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

$left = (int) $pdo->query("SELECT COUNT(*) FROM mlm_commissions")->fetchColumn();
$archTotal = (int) $pdo->query("SELECT COUNT(*) FROM mlm_commissions_archive")->fetchColumn();
echo "inserted={$inserted} deleted={$deleted} mlm_commissions_left={$left} archive_total={$archTotal}\n";
echo "DONE\n";
