<?php
/**
 * Plan #7 (booking 2080) metadata repair (2026-12-19)
 *
 * Truth sources read at run time:
 *   plot_bookings 2080: agreement_value / total_plot_value = 1,500,000,
 *   booking_amount (down payment) = 300,000.
 * Plan #7 stored total_amount 1,230,000 (matches nothing). This migration sets
 * the total from the agreement value and recomputes the EMI with the standard
 * amortization (same formula as emi_backfill_audit.php) instead of trusting the
 * previously stored figure.
 *
 * The 3 existing booking schedule rows (all paid) are mirrored into
 * emi_installments so both ledgers agree. The missing 57 schedule rows are NOT
 * generated here - emi_backfill_audit.php flags them for an owner decision
 * instead of inventing receivables.
 *
 * Idempotent: writes only when a value actually differs.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

$plan = $pdo->query("SELECT * FROM emi_plans WHERE id = 7")->fetch(PDO::FETCH_ASSOC);
$plot = $pdo->query("SELECT total_plot_value, agreement_value, booking_amount FROM plot_bookings WHERE id = 2080")->fetch(PDO::FETCH_ASSOC);
if (!$plan || !$plot) {
    echo "plan #7 or booking 2080 missing - nothing to do\n";
    exit(0);
}

$agreement = (float)($plot['agreement_value'] ?: $plot['total_plot_value']);
$down      = (float)$plan['down_payment'];
$loan      = $agreement - $down;
$rate      = (float)$plan['interest_rate'] / 12 / 100;
$n         = (int)$plan['tenure_months'];
$amortized = $n > 0 && $loan > 0
    ? ($rate > 0
        ? $loan * $rate * pow(1 + $rate, $n) / (pow(1 + $rate, $n) - 1)
        : $loan / $n)
    : 0;
$amortized = round($amortized, 2);

$pdo->beginTransaction();
try {
    if (abs((float)$plan['total_amount'] - $agreement) < 0.01 && abs((float)$plan['emi_amount'] - $amortized) < 0.01) {
        echo "plan #7 metadata already correct (total={$agreement}, emi={$amortized}) -> skipped\n";
    } else {
        $stmt = $pdo->prepare("UPDATE emi_plans SET total_amount = ?, emi_amount = ?, updated_at = NOW() WHERE id = 7");
        $stmt->execute([$agreement, $amortized]);
        echo "plan #7 metadata updated: total {$plan['total_amount']} -> {$agreement}, emi {$plan['emi_amount']} -> {$amortized}\n";
    }

    $existing = (int)$pdo->query("SELECT COUNT(*) FROM emi_installments WHERE emi_plan_id = 7")->fetchColumn();
    if ($existing > 0) {
        echo "plan #7: already has {$existing} installments -> mirror skipped\n";
    } else {
        $sched = $pdo->query("
            SELECT tenant_id, installment_no, amount, principal, interest, due_date, paid_date, status
              FROM booking_payment_schedules
             WHERE booking_id = 2080 AND deleted_at IS NULL
             ORDER BY installment_no
        ")->fetchAll(PDO::FETCH_ASSOC);

        $ins = $pdo->prepare("
            INSERT INTO emi_installments
                (tenant_id, emi_plan_id, installment_number, amount, principal_amount,
                 interest_amount, due_date, payment_date, payment_status)
            VALUES (?, 7, ?, ?, ?, ?, ?, ?, ?)
        ");
        foreach ($sched as $s) {
            $ins->execute([
                (int)$s['tenant_id'],
                (int)$s['installment_no'],
                (float)$s['amount'],
                (float)$s['principal'],
                (float)$s['interest'],
                $s['due_date'],
                $s['status'] === 'paid' ? $s['paid_date'] : null,
                $s['status'] === 'paid' ? 'paid' : ($s['status'] === 'overdue' ? 'overdue' : 'pending'),
            ]);
        }
        echo "plan #7: mirrored " . count($sched) . " booking schedule rows into emi_installments\n";
    }

    $pdo->commit();
} catch (\Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "FAILED - " . $e->getMessage() . "\n";
    exit(1);
}
