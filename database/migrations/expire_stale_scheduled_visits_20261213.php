<?php
/**
 * Expire stale scheduled site visits (operational cleanup).
 *
 * Audit 2026-12-13: 31 site_visits sat in status='scheduled' with
 * visit_date already past (2026-01-11 .. 2026-10-16, all >30 days ago;
 * only 4 visits ever reached 'completed'). Nothing auto-expires them,
 * so the Morning Brief "Past-Date Scheduled Visits" card can only grow
 * and reminder/drip jobs can chase visits from months ago.
 *
 * Rule (same predicate the runner task 58 applies nightly):
 *   status='scheduled' AND visit_date < CURDATE() - 30 days
 *   -> status='cancelled'
 * 'cancelled' is existing associate-portal vocabulary. No money, no
 * customer contact, no completed visit is touched. site_visits has no
 * updated_at column, so the flip itself is the record; counts are
 * printed for the audit log.
 *
 * Idempotent: a re-run matches zero rows.
 * Run: php database/migrations/expire_stale_scheduled_visits_20261213.php
 * Autonomous ops decision 2026-12-13 (owner delegation: decide yourself).
 */
require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();
if ($pdo === null) {
    fwrite(STDERR, "DB connection unavailable.\n");
    exit(1);
}

$before = (int) $pdo->query(
    "SELECT COUNT(*) FROM site_visits WHERE status = 'scheduled' AND visit_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)"
)->fetchColumn();
echo "stale scheduled visits (>30d past): {$before}\n";
if ($before === 0) {
    echo "SKIP nothing to expire\n";
    exit(0);
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        "UPDATE site_visits SET status = 'cancelled'
          WHERE status = 'scheduled' AND visit_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)"
    );
    $stmt->execute();
    $expired = $stmt->rowCount();
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "FAILED: " . $e->getMessage() . "\n");
    exit(1);
}

$after = (int) $pdo->query(
    "SELECT COUNT(*) FROM site_visits WHERE status = 'scheduled' AND visit_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)"
)->fetchColumn();
$cancelled = (int) $pdo->query("SELECT COUNT(*) FROM site_visits WHERE status = 'cancelled'")->fetchColumn();
echo "expired={$expired} remaining_stale={$after} cancelled_total={$cancelled}\n";
echo "DONE\n";
