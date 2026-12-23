<?php
/**
 * EMI Backfill Audit (READ-ONLY, never writes to the database)
 *
 * Shows exactly what an EMI backfill would create, per booking, by comparing
 * booking_payment_schedules rows against the emi_plans / emi_installments
 * records they would map to.
 *
 * Usage:
 *   php scripts/emi_backfill_audit.php
 *   php scripts/emi_backfill_audit.php --json
 *
 * Live generation is an owner decision (per-row sign-off, money tables) and
 * must go through an approved mapping. This script only reports.
 */

require_once __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$pdo = Database::getInstance()->getConnection();
$jsonOut = in_array('--json', $argv ?? [], true);

// --- 1. Source of truth: the real EMI schedule -------------------------------
$sql = "
    SELECT bps.booking_id,
           bps.tenant_id,
           COUNT(*) AS rows_total,
           SUM(bps.status = 'pending') AS rows_pending,
           SUM(bps.status = 'overdue') AS rows_overdue,
           SUM(bps.status = 'paid')    AS rows_paid,
           SUM(bps.status = 'partial') AS rows_partial,
           ROUND(SUM(bps.amount), 2) AS amount_total,
           ROUND(SUM(bps.principal), 2) AS principal_total,
           ROUND(SUM(bps.interest), 2) AS interest_total,
           ROUND(SUM(bps.principal + bps.interest - bps.amount), 2) AS amortization_gap,
           MIN(bps.due_date) AS first_due,
           MAX(bps.due_date) AS last_due
      FROM booking_payment_schedules bps
     WHERE bps.deleted_at IS NULL
     GROUP BY bps.booking_id, bps.tenant_id
     ORDER BY bps.booking_id
";
$bookings = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// --- 2. Existing EMI plans (one booking may already have one) ----------------
$plansByBooking = [];
$plansWithoutInstallments = 0;
foreach ($pdo->query("SELECT id, booking_id, customer_id, tenure_months, total_amount, status FROM emi_plans WHERE booking_id IS NOT NULL") as $p) {
    $plansByBooking[(int)$p['booking_id']][] = $p;
}
foreach ($pdo->query("SELECT COUNT(*) FROM emi_plans ep WHERE NOT EXISTS (SELECT 1 FROM emi_installments ei WHERE ei.emi_plan_id = ep.id)")->fetchAll(PDO::FETCH_COLUMN) as $c) {
    $plansWithoutInstallments = (int)$c;
}

// Plans whose own numbers disagree with each other, or that have no installments.
$planIssues = [];
foreach ($pdo->query("
    SELECT ep.id, ep.booking_id, ep.tenure_months, ep.emi_amount, ep.total_amount,
           ep.down_payment, ep.interest_rate, ep.status,
           (SELECT COUNT(*) FROM emi_installments ei WHERE ei.emi_plan_id = ep.id) AS installments
      FROM emi_plans ep ORDER BY ep.id
") as $p) {
    $loan = (float)$p['total_amount'] - (float)$p['down_payment'];
    $rate = (float)$p['interest_rate'] / 12 / 100;
    $n    = max(1, (int)$p['tenure_months']);
    $amortized = $rate > 0
        ? $loan * $rate * pow(1 + $rate, $n) / (pow(1 + $rate, $n) - 1)
        : $loan / $n;

    $issues = [];
    if ($loan > 0 && abs((float)$p['emi_amount'] - $amortized) > 1.0) {
        $issues[] = 'stored_emi=' . number_format((float)$p['emi_amount'], 2)
            . ' vs amortized=' . number_format(round($amortized, 2), 2)
            . ' (loan=' . number_format($loan, 2) . ' @' . $p['interest_rate'] . '% x' . $n . ')';
    }
    if ((int)$p['installments'] === 0) {
        $issues[] = 'no_installments';
    }
    if ($issues) {
        $planIssues[] = $p + ['issues' => $issues];
    }
}

// --- 3. Customer link for a booking ------------------------------------------
$customerByBooking = [];
foreach ($pdo->query("SELECT id, customer_id FROM plot_bookings") as $b) {
    $customerByBooking[(int)$b['id']] = (int)$b['customer_id'];
}

// --- 4. Build the per-booking report -----------------------------------------
$report = [];
foreach ($bookings as $b) {
    $bookingId = (int)$b['booking_id'];
    $plans = $plansByBooking[$bookingId] ?? [];
    $customerId = $customerByBooking[$bookingId] ?? null;

    $flags = [];
    if ($plans) {
        $flags[] = 'emi_plan_exists';
        $maxTenure = max(array_map(fn($p) => (int)$p['tenure_months'], $plans));
        if ($maxTenure > (int)$b['rows_total']) {
            $flags[] = 'schedule_rows_' . (int)$b['rows_total'] . '_of_plan_tenure_' . $maxTenure;
        }
    }
    if ($customerId === null || $customerId === 0) {
        $flags[] = 'no_customer_link';
    }
    if ((int)$b['rows_paid'] > 0) {
        $flags[] = 'has_paid_rows';
    }
    if ((int)$b['rows_overdue'] > 0) {
        $flags[] = 'has_overdue_rows';
    }
    if (abs((float)$b['amortization_gap']) > 0.01) {
        $flags[] = 'principal_plus_interest_differs_from_amount';
    }

    $report[] = [
        'booking_id'     => $bookingId,
        'tenant_id'      => (int)$b['tenant_id'],
        'customer_id'    => $customerId,
        'existing_plans' => count($plans),
        'rows_total'     => (int)$b['rows_total'],
        'rows_pending'   => (int)$b['rows_pending'],
        'rows_overdue'   => (int)$b['rows_overdue'],
        'rows_paid'      => (int)$b['rows_paid'],
        'rows_partial'   => (int)$b['rows_partial'],
        'amount_total'   => (float)$b['amount_total'],
        'principal_total' => (float)$b['principal_total'],
        'interest_total' => (float)$b['interest_total'],
        'amortization_gap' => (float)$b['amortization_gap'],
        'first_due'      => $b['first_due'],
        'last_due'       => $b['last_due'],
        'flags'          => $flags,
    ];
}

// --- 5. Mirror drift: emi_installments vs the canonical schedule -------------
$mirrorDrift = [];
foreach ($pdo->query("
    SELECT ep.id AS plan_id, ep.booking_id,
           (SELECT COUNT(*) FROM emi_installments ei WHERE ei.emi_plan_id = ep.id) AS mirror_rows,
           (SELECT COALESCE(SUM(amount),0) FROM emi_installments ei WHERE ei.emi_plan_id = ep.id) AS mirror_amount,
           (SELECT COUNT(*) FROM booking_payment_schedules s WHERE s.booking_id = ep.booking_id AND s.deleted_at IS NULL
                AND s.due_date BETWEEN ep.start_date AND ep.end_date) AS canon_rows,
           (SELECT COALESCE(SUM(amount),0) FROM booking_payment_schedules s WHERE s.booking_id = ep.booking_id AND s.deleted_at IS NULL
                AND s.due_date BETWEEN ep.start_date AND ep.end_date) AS canon_amount
      FROM emi_plans ep WHERE ep.booking_id IS NOT NULL ORDER BY ep.id
") as $row) {
    // Paise-level rounding differences between two independently computed
    // schedules are expected; anything above 5 paise is real drift.
    if ((int)$row['mirror_rows'] !== (int)$row['canon_rows']
        || abs((float)$row['mirror_amount'] - (float)$row['canon_amount']) > 0.05) {
        $mirrorDrift[] = $row;
    }
}

// --- 6. Summary ---------------------------------------------------------------
$needingPlan = array_values(array_filter($report, fn($r) => $r['existing_plans'] === 0));
$summary = [
    'generated_at'            => date('Y-m-d H:i:s'),
    'source_table'            => 'booking_payment_schedules (deleted_at IS NULL)',
    'target_tables'           => ['emi_plans', 'emi_installments'],
    'bookings_with_schedule'  => count($report),
    'bookings_needing_plan'   => count($needingPlan),
    'schedule_rows_to_map'    => array_sum(array_column($needingPlan, 'rows_total')),
    'amount_to_map'           => round(array_sum(array_column($needingPlan, 'amount_total')), 2),
    'emi_installments_now'    => (int)$pdo->query("SELECT COUNT(*) FROM emi_installments")->fetchColumn(),
    'emi_plans_now'           => (int)$pdo->query("SELECT COUNT(*) FROM emi_plans")->fetchColumn(),
    'plans_without_installments' => $plansWithoutInstallments,
    'plans_with_issues'       => count($planIssues),
    'mirror_drift_plans'      => count($mirrorDrift),
];

if ($jsonOut) {
    echo json_encode(['summary' => $summary, 'plan_issues' => $planIssues, 'mirror_drift' => $mirrorDrift, 'bookings' => $report], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
    exit(0);
}

echo "=== EMI BACKFILL AUDIT (read-only, nothing written) ===\n";
echo "Generated: {$summary['generated_at']}\n\n";

echo "--- Live state ---\n";
echo "  emi_plans now:                 {$summary['emi_plans_now']}\n";
echo "  emi_installments now:          {$summary['emi_installments_now']}\n";
echo "  plans with 0 installments:     {$summary['plans_without_installments']}\n\n";

echo "--- Existing plans with issues (left untouched on purpose) ---\n";
if (!$planIssues) {
    echo "  none\n";
}
foreach ($planIssues as $p) {
    echo "  plan #{$p['id']} booking={$p['booking_id']} installments={$p['installments']} status={$p['status']}: " . implode('; ', $p['issues']) . "\n";
}
echo "\n";

echo "\n--- EMI mirror drift (emi_installments vs canonical schedule) ---\n";
if (!$mirrorDrift) {
    echo "  none\n";
} else {
    foreach ($mirrorDrift as $d) {
        echo "  plan #{$d['plan_id']} booking {$d['booking_id']}: mirror {$d['mirror_rows']} rows / " . number_format((float)$d['mirror_amount'], 2)
            . " vs canonical {$d['canon_rows']} rows / " . number_format((float)$d['canon_amount'], 2) . "\n";
    }
}

echo "--- Per booking ---\n";
printf("  %-8s %-6s %-8s %-5s %-8s %-14s %-10s %s\n", 'booking', 'tenant', 'customer', 'rows', 'plans', 'amount', 'due range', 'flags');
foreach ($report as $r) {
    printf(
        "  %-8d %-6d %-8s %-5d %-8d %-14s %-10s %s\n",
        $r['booking_id'],
        $r['tenant_id'],
        $r['customer_id'] ?? 'none',
        $r['rows_total'],
        $r['existing_plans'],
        number_format($r['amount_total'], 2),
        ($r['first_due'] ?? '') . '..' . ($r['last_due'] ?? ''),
        $r['flags'] ? implode(',', $r['flags']) : '-'
    );
}

echo "\n--- Summary ---\n";
echo "  bookings with schedule rows:   {$summary['bookings_with_schedule']}\n";
echo "  bookings needing an emi_plan:  {$summary['bookings_needing_plan']}\n";
echo "  schedule rows to map:          {$summary['schedule_rows_to_map']}\n";
echo "  amount to map (INR):           " . number_format($summary['amount_to_map'], 2) . "\n";
echo "\nNo database rows were written by this script.\n";
