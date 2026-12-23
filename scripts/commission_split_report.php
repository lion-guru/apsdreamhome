<?php
/**
 * Commission split report - read-only health check of
 * booking_commission_splits against plot_bookings.commission_amount.
 *
 * Run: php scripts/commission_split_report.php
 *
 * Flags the black holes:
 *   - bookings with a commission but NO split rows (attribution lost)
 *   - split totals that do not add up to the booking commission
 *   - pending splits older than 30 days (payout never wired)
 */

$host = getenv('DB_HOST') ?: 'localhost';
$name = getenv('DB_DATABASE') ?: 'apsdreamhome';
$user = getenv('DB_USERNAME') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';

$pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$status = $pdo->query(
    "SELECT status, COUNT(*) AS rows_count, COALESCE(SUM(amount),0) AS total
     FROM booking_commission_splits GROUP BY status"
)->fetchAll(PDO::FETCH_ASSOC);
echo "== Split rows by status ==\n";
foreach ($status as $row) {
    echo "  {$row['status']}: {$row['rows_count']} row(s), ₹" . number_format((float)$row['total'], 2) . "\n";
}
if (!$status) {
    echo "  (none yet)\n";
}

$missing = $pdo->query(
    "SELECT COUNT(*) FROM plot_bookings pb
     WHERE pb.commission_amount > 0
       AND NOT EXISTS (
         SELECT 1 FROM booking_commission_splits s
         WHERE s.booking_id = pb.id AND s.booking_source = 'plot_bookings'
       )"
)->fetchColumn();
echo "\nBookings with commission but no split rows: " . (int)$missing . "\n";

$mismatch = $pdo->query(
    "SELECT pb.id, pb.booking_number, pb.commission_amount,
            COALESCE(SUM(s.amount),0) AS split_total
     FROM plot_bookings pb
     JOIN booking_commission_splits s
       ON s.booking_id = pb.id AND s.booking_source = 'plot_bookings'
     WHERE pb.commission_amount > 0
     GROUP BY pb.id, pb.booking_number, pb.commission_amount
     HAVING ABS(split_total - pb.commission_amount) > 0.01
     ORDER BY pb.id DESC LIMIT 20"
)->fetchAll(PDO::FETCH_ASSOC);
echo "Split total != booking commission: " . count($mismatch) . " (showing up to 20)\n";
foreach ($mismatch as $row) {
    echo "  #{$row['id']} {$row['booking_number']}: commission ₹{$row['commission_amount']} vs split ₹{$row['split_total']}\n";
}

$stale = $pdo->query(
    "SELECT COUNT(*) FROM booking_commission_splits
     WHERE status = 'pending' AND created_at < (NOW() - INTERVAL 30 DAY)"
)->fetchColumn();
echo "\nPending splits older than 30 days: " . (int)$stale . " (payout wiring missing?)\n";

$top = $pdo->query(
    "SELECT beneficiary_user_id, COUNT(*) AS rows_count, SUM(amount) AS total
     FROM booking_commission_splits
     GROUP BY beneficiary_user_id ORDER BY total DESC LIMIT 10"
)->fetchAll(PDO::FETCH_ASSOC);
echo "\n== Top beneficiaries ==\n";
foreach ($top as $row) {
    echo "  user #{$row['beneficiary_user_id']}: {$row['rows_count']} row(s), ₹" . number_format((float)$row['total'], 2) . "\n";
}
if (!$top) {
    echo "  (none yet)\n";
}
echo "\nRead-only report - nothing was changed.\n";
