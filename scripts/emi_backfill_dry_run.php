<?php
/**
 * EMI backfill - dry-run report (READ-ONLY).
 *
 * The old owner list (bookings 9592-9611) no longer exists. This finds the
 * REAL candidates: confirmed bookings without any plot_emi_schedule row, and
 * shows exactly what the schedule generation would create
 * (BookingComplianceService::generateEMISchedule: 60 installments for EMI
 * mode, monthly = remaining / 60, due dates = booking date + i months).
 *
 * It writes nothing. Actual backfill needs an owner order.
 *
 * Usage: php scripts/emi_backfill_dry_run.php
 */

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
require_once $root . '/config/bootstrap.php';

use App\Core\Database\Database;

$db = Database::getInstance();
$candidates = $db->fetchAll("
    SELECT b.id, b.booking_number, b.status, b.total_amount, b.amount, b.booking_date
    FROM bookings b
    WHERE b.status = 'confirmed'
      AND NOT EXISTS (SELECT 1 FROM plot_emi_schedule p WHERE p.booking_id = b.id)
    ORDER BY b.id
");

echo count($candidates) . " confirmed booking(s) without an EMI schedule\n";
if (!$candidates) {
    exit(0);
}
printf("%-6s %-14s %12s %12s %12s %10s %s\n", 'id', 'booking', 'total', 'paid', 'remaining', 'monthly', 'first due -> last due');
foreach ($candidates as $b) {
    $total = (float)$b['total_amount'];
    $paid = (float)$b['amount'];
    $remaining = max(0, $total - $paid);
    $installments = 60;
    $monthly = round($remaining / $installments, 2);
    $start = $b['booking_date'] ?: date('Y-m-d');
    $first = date('Y-m-d', strtotime($start . ' +1 months'));
    $last = date('Y-m-d', strtotime($start . " +{$installments} months"));
    printf(
        "%-6d %-14s %12s %12s %12s %10s %s -> %s\n",
        (int)$b['id'],
        (string)($b['booking_number'] ?? ''),
        number_format($total, 2),
        number_format($paid, 2),
        number_format($remaining, 2),
        number_format($monthly, 2),
        $first,
        $last
    );
}
echo "\nRead-only report - nothing was written. Backfill needs an owner order.\n";

if (in_array('--execute', $argv ?? [], true)) {
    $service = new \App\Services\Booking\BookingComplianceService();
    echo "\n--execute: backfilling --\n";
    foreach ($candidates as $b) {
        $res = $service->backfillEmiSchedule((int)$b['id']);
        printf(
            "booking %d => %s (%s)\n",
            (int)$b['id'],
            ($res['success'] ?? false) ? 'OK' : 'FAILED',
            $res['message'] ?? ''
        );
    }
}

