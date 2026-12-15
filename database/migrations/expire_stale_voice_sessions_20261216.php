<?php
/**
 * Expire stale in-progress AI voice sessions (operational cleanup).
 *
 * Audit 2026-12-16: 24 ai_call_sessions sat in 'in_progress' with no
 * ended_at, no call_sid and no outcome (started 2026-07-15..2026-11-15;
 * dev-era voice-chat probes that never ended a session). Nothing closed
 * them, so session stats/AutoDialer outcome counts stay distorted and
 * the pile only grows. Rule (same predicate runner task 59 applies
 * nightly):
 *   status='in_progress' AND ended_at IS NULL
 *   AND COALESCE(started_at, created_at) < NOW() - 7 days
 *   -> status='failed', ended_at=NOW()
 * 'failed' is a valid ai_call_sessions.status enum value. Transcripts
 * are untouched. Idempotent: a re-run matches zero rows.
 *
 * Run: php database/migrations/expire_stale_voice_sessions_20261216.php
 * Autonomous dev decision 2026-12-16 (voice booking upgrade round).
 */
require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();
if ($pdo === null) {
    fwrite(STDERR, "DB connection unavailable.\n");
    exit(1);
}

$where = "status = 'in_progress' AND ended_at IS NULL AND COALESCE(started_at, created_at) < DATE_SUB(NOW(), INTERVAL 7 DAY)";
$before = (int) $pdo->query("SELECT COUNT(*) FROM ai_call_sessions WHERE $where")->fetchColumn();
echo "stale in-progress sessions (>7d, no end): {$before}\n";
if ($before === 0) {
    echo "SKIP nothing to expire\n";
    exit(0);
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        "UPDATE ai_call_sessions
            SET status = 'failed', ended_at = NOW(), updated_at = NOW()
          WHERE $where"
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

$after = (int) $pdo->query("SELECT COUNT(*) FROM ai_call_sessions WHERE $where")->fetchColumn();
$failed = (int) $pdo->query("SELECT COUNT(*) FROM ai_call_sessions WHERE status = 'failed'")->fetchColumn();
echo "expired={$expired} remaining_stale={$after} failed_total={$failed}\n";
echo "DONE\n";
