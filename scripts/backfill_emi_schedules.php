<?php
/**
 * EMI Schedule Backfill
 * booking_payment_schedules  ->  emi_plans + emi_installments (mirror mapping)
 *
 * Default is DRY-RUN. --live writes only after taking a logical backup of both
 * target tables, one transaction per booking, and a post-write verification.
 * Idempotent: a booking that already has an emi_plan is skipped.
 *
 * Usage:
 *   php scripts/backfill_emi_schedules.php            # dry-run, nothing written
 *   php scripts/backfill_emi_schedules.php --live     # write (dev DB, owner-delegated)
 *
 * Mapping (mirror, not re-amortization):
 *   emi_plans       : customer_id <- plot_bookings.customer_id via booking id,
 *                     total_amount <- SUM(schedule.amount), tenure_months <- row count,
 *                     interest_rate 0.00, emi_amount <- average row amount,
 *                     down_payment 0.00, start/end <- MIN/MAX(due_date),
 *                     tenant_id <- schedule.tenant_id, created_by 1 (system).
 *   emi_installments: one row per schedule row (installment_no, amount, principal,
 *                     interest, due_date, status mapped pending/overdue/paid,
 *                     payment_date <- paid_date for paid rows).
 *
 * Rollback: the script prints DELETE statements for every plan it created.
 */

require_once __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$pdo  = Database::getInstance()->getConnection();
$live = in_array('--live', $argv ?? [], true);

echo $live ? "LIVE mode (writes)\n" : "DRY-RUN mode (nothing written)\n";

// --- Source rows -------------------------------------------------------------
$rows = $pdo->query("
    SELECT id, tenant_id, booking_id, installment_no, due_date, amount,
           principal, interest, status, paid_date
      FROM booking_payment_schedules
     WHERE deleted_at IS NULL
     ORDER BY booking_id, installment_no, due_date
")->fetchAll(PDO::FETCH_ASSOC);

$byBooking = [];
foreach ($rows as $r) {
    $byBooking[(int)$r['booking_id']][] = $r;
}

$customerByBooking = [];
foreach ($pdo->query("SELECT id, customer_id FROM plot_bookings") as $b) {
    $customerByBooking[(int)$b['id']] = (int)$b['customer_id'];
}

$plannedBookings = [];
foreach ($pdo->query("SELECT DISTINCT booking_id FROM emi_plans WHERE booking_id IS NOT NULL") as $p) {
    $plannedBookings[(int)$p['booking_id']] = true;
}

// --- Backup before any write ---------------------------------------------------
$backupFile = null;
if ($live) {
    $backup = [
        'taken_at'         => date('Y-m-d H:i:s'),
        'emi_plans'        => $pdo->query("SELECT * FROM emi_plans")->fetchAll(PDO::FETCH_ASSOC),
        'emi_installments' => $pdo->query("SELECT * FROM emi_installments")->fetchAll(PDO::FETCH_ASSOC),
    ];
    $backupFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'emi_backfill_backup_' . date('Ymd_His') . '.json';
    file_put_contents($backupFile, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo "Backup: {$backupFile}\n";
}

$createdPlans = [];
$skipped      = 0;
$errors       = 0;
$planned      = 0;

foreach ($byBooking as $bookingId => $sched) {
    $tenantId = (int)$sched[0]['tenant_id'];

    if (isset($plannedBookings[$bookingId])) {
        $skipped++;
        continue;
    }
    $customerId = $customerByBooking[$bookingId] ?? 0;
    if ($customerId <= 0) {
        $errors++;
        echo "  SKIP booking #{$bookingId}: no customer link in plot_bookings\n";
        continue;
    }

    $total   = round(array_sum(array_map(fn($r) => (float)$r['amount'], $sched)), 2);
    $tenure  = count($sched);
    $avgEmi  = round($total / max($tenure, 1), 2);
    $firstDue = min(array_column($sched, 'due_date'));
    $lastDue  = max(array_column($sched, 'due_date'));

    $line = sprintf(
        "  booking #%-6d tenant=%d customer=%-8d rows=%-3d amount=%-15s %s..%s",
        $bookingId, $tenantId, $customerId, $tenure, number_format($total, 2), $firstDue, $lastDue
    );

    if (!$live) {
        echo "  [DRY] " . trim($line) . "\n";
        $planned++;
        continue;
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            INSERT INTO emi_plans
                (property_id, booking_id, customer_id, total_amount, interest_rate,
                 tenure_months, emi_amount, down_payment, start_date, end_date,
                 status, created_by, tenant_id, created_at)
            VALUES (NULL, ?, ?, ?, 0.00, ?, ?, 0.00, ?, ?, 'active', 1, ?, NOW())
        ");
        $stmt->execute([$bookingId, $customerId, $total, $tenure, $avgEmi, $firstDue, $lastDue, $tenantId]);
        $planId = (int)$pdo->lastInsertId();

        $ins = $pdo->prepare("
            INSERT INTO emi_installments
                (tenant_id, emi_plan_id, installment_number, amount, principal_amount,
                 interest_amount, due_date, payment_date, payment_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        foreach ($sched as $r) {
            $status = match ($r['status']) {
                'paid'    => 'paid',
                'overdue' => 'overdue',
                default   => 'pending',
            };
            $ins->execute([
                $tenantId,
                $planId,
                (int)$r['installment_no'],
                (float)$r['amount'],
                (float)$r['principal'],
                (float)$r['interest'],
                $r['due_date'],
                $status === 'paid' ? $r['paid_date'] : null,
                $status,
            ]);
        }

        $pdo->commit();
        $createdPlans[] = ['plan_id' => $planId, 'booking_id' => $bookingId, 'rows' => $tenure, 'amount' => $total];
        echo "  [LIVE] " . trim($line) . " -> plan #{$planId}\n";
    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors++;
        echo "  ERROR booking #{$bookingId}: " . $e->getMessage() . "\n";
    }
}

// --- Post-write verification --------------------------------------------------
if ($live && $createdPlans) {
    echo "\n--- Verification ---\n";
    $bad = 0;
    foreach ($createdPlans as $p) {
        $cnt = (int)$pdo->query("SELECT COUNT(*) FROM emi_installments WHERE emi_plan_id = " . (int)$p['plan_id'])->fetchColumn();
        $sum = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM emi_installments WHERE emi_plan_id = " . (int)$p['plan_id'])->fetchColumn();
        $ok  = $cnt === $p['rows'] && abs($sum - $p['amount']) < 0.01;
        if (!$ok) {
            $bad++;
        }
        echo "  plan #{$p['plan_id']} booking #{$p['booking_id']}: rows {$cnt}/{$p['rows']}, sum " . number_format($sum, 2) . " vs " . number_format($p['amount'], 2) . ($ok ? " OK" : " MISMATCH") . "\n";
    }
    if ($bad > 0) {
        echo "  WARNING: {$bad} plan(s) did not verify. Use the rollback SQL below.\n";
    }

    echo "\n--- Rollback SQL (only if needed) ---\n";
    $ids = implode(',', array_column($createdPlans, 'plan_id'));
    echo "  DELETE FROM emi_installments WHERE emi_plan_id IN ({$ids});\n";
    echo "  DELETE FROM emi_plans WHERE id IN ({$ids});\n";
}

echo "\nSummary: " . ($live ? 'created=' . count($createdPlans) : 'would create=' . $planned)
    . " skipped(existing plan)={$skipped} errors={$errors}\n";
if (!$live) {
    echo "Nothing was written. Re-run with --live to apply.\n";
}
