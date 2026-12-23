<?php
/**
 * Sacrificial E2E: booking creation -> EMI schedule generation -> cleanup.
 * The dev database is test data (owner, 2026-12-23), so the probe creates a
 * real booking through the real service, asserts the schedule rows, then
 * deletes exactly what it created and restores the plot status.
 */
require __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;
use App\Services\Booking\BookingComplianceService;

$db = Database::getInstance();

$plot = $db->fetchOne("SELECT id, total_price, status, block, plot_number FROM plots WHERE status = 'available' ORDER BY id LIMIT 1");
$customer = $db->fetchOne("SELECT id, name FROM users WHERE role = 'customer' ORDER BY id LIMIT 1");
if (!$plot || !$customer) {
    fwrite(STDERR, "need one available plot and one customer\n");
    exit(2);
}
echo "plot {$plot['id']} ({$plot['plot_number']}) status={$plot['status']} price={$plot['total_price']} customer={$customer['id']}\n";

$service = new BookingComplianceService();
$res = $service->createBooking([
    'plot_id'         => (int)$plot['id'],
    'customer_id'     => (int)$customer['id'],
    'customer_name'   => $customer['name'],
    'payment_mode'    => 'EMI',
    'initial_payment' => 100000,
    'booking_date'    => date('Y-m-d'),
]);
echo 'createBooking => ' . json_encode($res) . "\n";

$bookingId = (int)($res['booking_id'] ?? 0);
if ($bookingId <= 0) {
    // Nothing was created (the service rolls back itself).
    $plotNow = $db->fetchOne('SELECT status FROM plots WHERE id = ?', [$plot['id']]);
    echo "no booking created; plot status now: {$plotNow['status']}\n";
    exit(1);
}

$schedules = $db->fetchAll('SELECT id, installment_number, due_date, amount FROM plot_emi_schedule WHERE booking_id = ? ORDER BY installment_number', [$bookingId]);
printf("%d EMI schedule row(s) generated in plot_emi_schedule:\n", count($schedules));
foreach (array_slice($schedules, 0, 3) as $s) {
    echo "  #{$s['installment_number']} due {$s['due_date']} amount {$s['amount']}\n";
}

// ── Cleanup: remove exactly what the probe created ──────────────────
$db->prepare('DELETE FROM plot_emi_schedule WHERE booking_id = ?')->execute([$bookingId]);
$db->prepare('DELETE FROM booking_payment_schedules WHERE booking_id = ?')->execute([$bookingId]);
$db->prepare('DELETE FROM bookings WHERE id = ?')->execute([$bookingId]);
$db->prepare('UPDATE plots SET status = ? WHERE id = ?')->execute([$plot['status'], $plot['id']]);

$left = $db->fetchOne('SELECT COUNT(*) c FROM bookings WHERE id = ?', [$bookingId]);
$emiLeft = $db->fetchOne('SELECT COUNT(*) c FROM plot_emi_schedule WHERE booking_id = ?', [$bookingId]);
$plotAfter = $db->fetchOne('SELECT status FROM plots WHERE id = ?', [$plot['id']]);
printf(
    "cleanup: booking rows left=%d, emi rows left=%d, plot status restored=%s\n",
    (int)$left['c'],
    (int)$emiLeft['c'],
    $plotAfter['status']
);
exit(count($schedules) > 0 ? 0 : 1);
