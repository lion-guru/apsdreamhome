<?php
// Owner-confirmed cleanup (2026-12-08): remove the accidental test
// colony "APS Green City Phase 1 20261207131712" (id 1358, ₹0 price)
// from the live colony list. Backup-guarded: the colony row, its
// plots and its booking are copied to *_backup_20261208_testcolony
// tables before any delete. FK checks are disabled only inside this
// script's session so children can be removed in dependency order.
require_once __DIR__ . '/../config/bootstrap.php';
$db = \App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$COLONY_ID = 1358;

try {
    $row = $db->fetchOne("SELECT id, name, starting_price FROM colonies WHERE id = ?", [$COLONY_ID]);
    if (!$row) {
        echo "Colony {$COLONY_ID} not found — nothing to do.\n";
        exit(0);
    }
    echo "TARGET: " . json_encode($row) . "\n";

    $bookingIds = $db->fetchAll("SELECT id, customer_name, status FROM plot_bookings WHERE colony_id = ?", [$COLONY_ID]) ?: [];
    echo "Bookings on test colony: " . json_encode($bookingIds) . "\n";

    // Backups (idempotent via INSERT IGNORE on PK).
    $db->execute("CREATE TABLE IF NOT EXISTS colonies_backup_20261208_testcolony LIKE colonies");
    $db->execute("INSERT IGNORE INTO colonies_backup_20261208_testcolony SELECT * FROM colonies WHERE id = ?", [$COLONY_ID]);
    $db->execute("CREATE TABLE IF NOT EXISTS plots_backup_20261208_testcolony LIKE plots");
    $db->execute("INSERT IGNORE INTO plots_backup_20261208_testcolony SELECT * FROM plots WHERE colony_id = ?", [$COLONY_ID]);
    $db->execute("CREATE TABLE IF NOT EXISTS bookings_backup_20261208_testcolony LIKE plot_bookings");
    $db->execute("INSERT IGNORE INTO bookings_backup_20261208_testcolony SELECT * FROM plot_bookings WHERE colony_id = ?", [$COLONY_ID]);

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    try {
        // NOTE: booking child tables (schedules/receipts/history/docs)
        // have booking_id, not colony_id — they are handled in the
        // booking loop above. Only true colony_id FK tables go here.
        $childTables = [
            'colony_development_costs', 'colony_layouts',
            'construction_progress', 'land_deals', 'land_parcels',
            'price_history', 'projects',
        ];
        foreach ($bookingIds as $b) {
            $bid = (int) $b['id'];
            foreach (['booking_payment_schedules', 'booking_payment_receipts', 'booking_status_history', 'booking_documents'] as $t) {
                $exists = (bool) $db->fetchOne("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?", [$t]);
                if ($exists) {
                    $db->execute("DELETE FROM {$t} WHERE booking_id = ?", [$bid]);
                }
            }
        }
        foreach ($childTables as $t) {
            $exists = (bool) $db->fetchOne("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?", [$t]);
            if ($exists) {
                $n = $db->fetchOne("SELECT COUNT(*) AS c FROM {$t} WHERE colony_id = ?", [$COLONY_ID]);
                if ((int) ($n['c'] ?? 0) > 0) {
                    echo "Deleting " . ($n['c'] ?? 0) . " rows from {$t}\n";
                    $db->execute("DELETE FROM {$t} WHERE colony_id = ?", [$COLONY_ID]);
                }
            }
        }
        $plots = $db->fetchOne("SELECT COUNT(*) AS c FROM plots WHERE colony_id = ?", [$COLONY_ID]);
        echo "Deleting plots: " . ($plots['c'] ?? 0) . "\n";
        $db->execute("DELETE FROM plots WHERE colony_id = ?", [$COLONY_ID]);

        $db->execute("DELETE FROM plot_bookings WHERE colony_id = ?", [$COLONY_ID]);
        $db->execute("DELETE FROM colonies WHERE id = ?", [$COLONY_ID]);
    } finally {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    }

    $left = $db->fetchOne("SELECT COUNT(*) AS c FROM colonies WHERE id = ?", [$COLONY_ID]);
    echo ($left && (int) $left['c'] === 0)
        ? "OK: test colony {$COLONY_ID} deleted (backups: *_backup_20261208_testcolony)\n"
        : "WARN: colony still present\n";
} catch (\Throwable $e) {
    echo "ERR: " . $e->getMessage() . "\n";
    exit(1);
}
