<?php
/**
 * Complete booking 2080's 60-month EMI schedule (2026-12-19)
 *
 * Booking 2080's plan is a real 60-month EMI (agreement 1,500,000, down 300,000,
 * 8.5%, plan #7) but only 3 schedule rows were ever generated, and they were
 * built from the plan's OLD wrong total (1,230,000), so their principal/interest
 * split and balance chain are off.
 *
 * This migration:
 *  1. Backs up the 3 existing rows to a JSON file in the temp dir.
 *  2. Recomputes principal/interest/opening/closing of the 3 paid rows with the
 *     correct reducing-balance math (amount, paid_amount, paid_date, status and
 *     the receipt link stay untouched).
 *  3. Generates the missing rows 4..60 with the plan's real EMI, due dates from
 *     the plan start date, and a final row that closes the balance exactly.
 *  4. Rebuilds the emi_installments mirror for plan #7.
 *  5. Verifies: 60 rows, principal sum = loan, final balance 0, paid total
 *     unchanged - and rolls back everything if any check fails.
 *
 * Idempotent: if booking 2080 already has 60 rows it exits without writing.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();

$plan = $pdo->query("SELECT * FROM emi_plans WHERE id = 7")->fetch(PDO::FETCH_ASSOC);
if (!$plan) {
    echo "plan #7 missing - nothing to do\n";
    exit(0);
}

$rows = $pdo->query("SELECT * FROM booking_payment_schedules WHERE booking_id = 2080 AND deleted_at IS NULL ORDER BY installment_no")->fetchAll(PDO::FETCH_ASSOC);
$count = count($rows);

if ($count >= 60) {
    echo "booking 2080 already has {$count} schedule rows - nothing to do\n";
    exit(0);
}
if ($count !== 3 || (int)$rows[2]['installment_no'] !== 3) {
    echo "booking 2080 has {$count} rows (expected exactly 3 paid rows 1-3) - refusing to guess\n";
    exit(1);
}
foreach ($rows as $r) {
    if ($r['status'] !== 'paid') {
        echo "booking 2080 row #{$r['id']} is not paid - refusing to rewrite history\n";
        exit(1);
    }
}

$backupFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'booking_2080_schedule_backup_' . date('Ymd_His') . '.json';
file_put_contents($backupFile, json_encode($rows, JSON_PRETTY_PRINT));
echo "backup: {$backupFile}\n";

$loan   = round((float)$plan['total_amount'] - (float)$plan['down_payment'], 2);
$rate   = (float)$plan['interest_rate'] / 12 / 100;
$emi    = (float)$plan['emi_amount'];
$start  = $plan['start_date'];
$paidTotalBefore = array_sum(array_map(fn($r) => (float)$r['paid_amount'], $rows));

$pdo->beginTransaction();
try {
    $balance = $loan;

    // 1. Correct the 3 paid rows in place (keep amount / paid_amount / paid_date / status).
    $upd = $pdo->prepare("UPDATE booking_payment_schedules SET principal = ?, interest = ?, opening_balance = ?, closing_balance = ?, updated_at = NOW() WHERE id = ?");
    foreach ($rows as $r) {
        $opening   = $balance;
        $interest  = round($opening * $rate, 2);
        $principal = round((float)$r['amount'] - $interest, 2);
        $balance   = round($opening - $principal, 2);
        $upd->execute([$principal, $interest, $opening, $balance, (int)$r['id']]);
    }
    echo "rows 1-3 recomputed; balance after row 3: " . number_format($balance, 2) . "\n";

    // 2. Generate rows 4..60.
    $ins = $pdo->prepare("
        INSERT INTO booking_payment_schedules
            (tenant_id, booking_id, installment_no, due_date, amount, principal, interest,
             opening_balance, closing_balance, status, paid_amount, late_fee, accrued_penalty,
             due_date_year, created_at)
        VALUES (?, 2080, ?, ?, ?, ?, ?, ?, ?, 'pending', 0, 0, 0, ?, NOW())
    ");
    $tenantId = (int)$plan['tenant_id'];
    for ($i = 4; $i <= 60; $i++) {
        $opening   = $balance;
        $interest  = round($opening * $rate, 2);
        $principal = $i === 60 ? $opening : round($emi - $interest, 2);
        if ($principal > $opening) {
            $principal = $opening;
        }
        $balance   = round($opening - $principal, 2);
        $due       = date('Y-m-d', strtotime($start . ' +' . ($i - 1) . ' months'));
        $ins->execute([
            $tenantId, $i, $due, round($principal + $interest, 2),
            $principal, $interest, $opening, $balance, (int)date('Y', strtotime($due)),
        ]);
    }
    echo "rows 4-60 generated; final balance: " . number_format($balance, 2) . "\n";

    // 3. Rebuild the emi_installments mirror for plan #7 from the canonical rows.
    $pdo->exec("DELETE FROM emi_installments WHERE emi_plan_id = 7");
    $mirror = $pdo->prepare("
        INSERT INTO emi_installments
            (tenant_id, emi_plan_id, installment_number, amount, principal_amount,
             interest_amount, due_date, payment_date, payment_status)
        VALUES (?, 7, ?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($pdo->query("SELECT * FROM booking_payment_schedules WHERE booking_id = 2080 AND deleted_at IS NULL ORDER BY installment_no") as $s) {
        $mirror->execute([
            (int)$s['tenant_id'], (int)$s['installment_no'], (float)$s['amount'],
            (float)$s['principal'], (float)$s['interest'], $s['due_date'],
            $s['status'] === 'paid' ? $s['paid_date'] : null,
            $s['status'] === 'paid' ? 'paid' : ($s['status'] === 'overdue' ? 'overdue' : 'pending'),
        ]);
    }
    echo "emi_installments mirror rebuilt for plan #7\n";

    // 4. Verify before commit.
    $n = (int)$pdo->query("SELECT COUNT(*) FROM booking_payment_schedules WHERE booking_id = 2080 AND deleted_at IS NULL")->fetchColumn();
    $p = (float)$pdo->query("SELECT COALESCE(SUM(principal),0) FROM booking_payment_schedules WHERE booking_id = 2080 AND deleted_at IS NULL")->fetchColumn();
    $last = (float)$pdo->query("SELECT closing_balance FROM booking_payment_schedules WHERE booking_id = 2080 AND deleted_at IS NULL ORDER BY installment_no DESC LIMIT 1")->fetchColumn();
    $paid = (float)$pdo->query("SELECT COALESCE(SUM(paid_amount),0) FROM booking_payment_schedules WHERE booking_id = 2080 AND deleted_at IS NULL AND status = 'paid'")->fetchColumn();
    $mirrorN = (int)$pdo->query("SELECT COUNT(*) FROM emi_installments WHERE emi_plan_id = 7")->fetchColumn();

    echo "verify: rows={$n} principal_sum=" . number_format($p, 2) . " final_balance=" . number_format($last, 2) . " paid_sum=" . number_format($paid, 2) . " mirror={$mirrorN}\n";

    $ok = $n === 60 && abs($p - $loan) < 0.01 && abs($last) < 0.01
        && abs($paid - $paidTotalBefore) < 0.01 && $mirrorN === 60;

    if (!$ok) {
        throw new \RuntimeException('verification failed - rolling back');
    }

    $pdo->commit();
    echo "COMMITTED\n";
} catch (\Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "ROLLED BACK - " . $e->getMessage() . "\n";
    exit(1);
}
