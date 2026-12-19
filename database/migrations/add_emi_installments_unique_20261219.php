<?php
/**
 * EMI integrity hardening (2026-12-19)
 *
 * 1. UNIQUE (emi_plan_id, installment_number) on emi_installments
 *    -> a plan can never hold two rows for the same installment number.
 * 2. KEY (booking_id) on emi_plans
 *    -> the admin EMI desk filters/joins on booking_id.
 *
 * Safe to re-run: each change is guarded by an existence check.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

// --- 1. emi_installments: unique (emi_plan_id, installment_number) ----------
$idx = $pdo->query("SHOW INDEX FROM emi_installments WHERE Key_name = 'uniq_emi_plan_installment'")->fetchAll();
if ($idx) {
    echo "emi_installments: uniq_emi_plan_installment already exists\n";
} else {
    $dups = $pdo->query("
        SELECT emi_plan_id, installment_number, COUNT(*) AS c
          FROM emi_installments
         GROUP BY emi_plan_id, installment_number
        HAVING c > 1
    ")->fetchAll(PDO::FETCH_ASSOC);
    if ($dups) {
        echo "emi_installments: duplicates found, resolve before adding the unique key:\n";
        foreach ($dups as $d) {
            echo "  plan {$d['emi_plan_id']} installment {$d['installment_number']} x{$d['c']}\n";
        }
        exit(1);
    }
    $pdo->exec("ALTER TABLE emi_installments ADD UNIQUE KEY uniq_emi_plan_installment (emi_plan_id, installment_number)");
    echo "emi_installments: added uniq_emi_plan_installment (emi_plan_id, installment_number)\n";
}

// --- 2. emi_plans: index on booking_id ---------------------------------------
$idx = $pdo->query("SHOW INDEX FROM emi_plans WHERE Key_name = 'idx_emi_plans_booking_id'")->fetchAll();
if ($idx) {
    echo "emi_plans: idx_emi_plans_booking_id already exists\n";
} else {
    $pdo->exec("ALTER TABLE emi_plans ADD KEY idx_emi_plans_booking_id (booking_id)");
    echo "emi_plans: added idx_emi_plans_booking_id (booking_id)\n";
}
