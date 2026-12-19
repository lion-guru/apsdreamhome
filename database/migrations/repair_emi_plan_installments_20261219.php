<?php
/**
 * EMI plan integrity repair (2026-12-19)
 *
 * Plan #9 (booking 2082) has coherent terms (loan = total - down, 8.5%, 12 months,
 * stored EMI matches the amortized value) but zero emi_installments rows.
 * This generates its installments from the plan's own terms with the standard
 * reducing-balance formula. Idempotent: skips a plan that already has installments.
 *
 * Plan #7 is deliberately NOT repaired. Its stored EMI (24,600) disagrees with its
 * own terms (amortized 19,080.37), while plot 2080's real value suggests yet another
 * total. The script prints the mismatch and writes nothing - the owner has to say
 * which figure is the truth before money rows are generated.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

foreach ([7, 9] as $planId) {
    $planId = (int)$planId;
    $plan = $pdo->query("SELECT * FROM emi_plans WHERE id = {$planId}")->fetch(PDO::FETCH_ASSOC);
    if (!$plan) {
        echo "plan #{$planId}: not found\n";
        continue;
    }

    $loan = (float)$plan['total_amount'] - (float)$plan['down_payment'];
    $rate = (float)$plan['interest_rate'] / 12 / 100;
    $n    = (int)$plan['tenure_months'];
    $emi  = (float)$plan['emi_amount'];
    $amortized = $rate > 0 && $n > 0
        ? $loan * $rate * pow(1 + $rate, $n) / (pow(1 + $rate, $n) - 1)
        : ($n > 0 ? $loan / $n : 0);

    if ($n <= 0 || $loan <= 0) {
        echo "plan #{$planId}: invalid terms (loan={$loan}, tenure={$n}) -> skipped\n";
        continue;
    }
    if (abs($emi - $amortized) > 1.0) {
        echo "plan #{$planId}: stored EMI " . number_format($emi, 2)
            . " vs amortized " . number_format(round($amortized, 2), 2)
            . " -> SKIPPED (owner must decide which figure is true)\n";
        continue;
    }

    $existing = (int)$pdo->query("SELECT COUNT(*) FROM emi_installments WHERE emi_plan_id = {$planId}")->fetchColumn();
    if ($existing > 0) {
        echo "plan #{$planId}: already has {$existing} installments -> skipped\n";
        continue;
    }

    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare("
            INSERT INTO emi_installments
                (tenant_id, emi_plan_id, installment_number, amount, principal_amount,
                 interest_amount, due_date, payment_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        $balance = $loan;
        for ($i = 1; $i <= $n; $i++) {
            $interest  = round($balance * $rate, 2);
            $principal = $i === $n ? $balance : max(0.0, min($balance, round($emi - $interest, 2)));
            $balance   = round($balance - $principal, 2);
            $due       = date('Y-m-d', strtotime($plan['start_date'] . " +{$i} months"));
            $ins->execute([
                (int)$plan['tenant_id'], $planId, $i,
                round($principal + $interest, 2), $principal, $interest, $due,
            ]);
        }
        $pdo->commit();
        echo "plan #{$planId}: generated {$n} installments (final balance " . number_format($balance, 2) . ")\n";
    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo "plan #{$planId}: FAILED - " . $e->getMessage() . "\n";
    }
}
