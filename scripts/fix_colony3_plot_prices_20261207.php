<?php
/**
 * Fix Colony 3 (Braj Radha Nagri) plot prices — ×8 data-entry error.
 *
 * Evidence (2026-12-07):
 *  - All 40 batch-imported plots carry base_price_per_sqft = 12000, while
 *    every other colony's base is 999–1800 (single base rate per colony).
 *  - Colony 3's own starting_price is 1500 (the ₹1.5K/sqft the app and
 *    website advertise), and dividing each rate by 8 yields round numbers
 *    (1500 / 1650 / 1725 / 1875) — the intended ladder.
 *  - All 41 colony-3 plots are 'available' with zero bookings, so no
 *    sold/booked record is affected.
 *
 * Idempotent: only rows still at base 12000 are touched; a backup table
 * (plots_backup_20261207) preserves pre-fix rows for rollback.
 * Rollback: UPDATE plots p JOIN plots_backup_20261207 b ON b.id = p.id
 *           SET p.base_price_per_sqft = b.base_price_per_sqft,
 *               p.price_per_sqft = b.price_per_sqft,
 *               p.total_price = b.total_price;
 *
 * Run: php scripts/fix_colony3_plot_prices_20261207.php
 */

require_once __DIR__ . '/../config/bootstrap.php';

try {
    $pdo = \App\Core\Database\Database::getInstance()->getPdo();

    $before = (int)$pdo->query(
        "SELECT COUNT(*) FROM plots WHERE colony_id = 3 AND base_price_per_sqft = 12000"
    )->fetchColumn();
    echo "Colony 3 plots at base 12000 before fix: $before\n";

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS plots_backup_20261207 AS
         SELECT * FROM plots WHERE colony_id = 3 AND base_price_per_sqft = 12000"
    );
    $backupCount = (int)$pdo->query(
        "SELECT COUNT(*) FROM plots_backup_20261207"
    )->fetchColumn();
    echo "Backup rows in plots_backup_20261207: $backupCount\n";

    // MySQL evaluates SET assignments left-to-right: total_price uses the
    // already-updated price_per_sqft value.
    $stmt = $pdo->prepare(
        "UPDATE plots
         SET base_price_per_sqft = 1500,
             price_per_sqft = price_per_sqft / 8,
             total_price = price_per_sqft * area_sqft
         WHERE colony_id = 3 AND base_price_per_sqft = 12000"
    );
    $stmt->execute();
    echo "Updated rows: " . $stmt->rowCount() . "\n";

    $mismatch = (int)$pdo->query(
        "SELECT COUNT(*) FROM plots WHERE colony_id = 3 AND ABS(total_price - price_per_sqft * area_sqft) > 1"
    )->fetchColumn();
    echo "Post-fix total != rate x area mismatches: $mismatch\n";

    $row = $pdo->query(
        "SELECT id, plot_number, area_sqft, base_price_per_sqft, price_per_sqft, total_price
         FROM plots WHERE id = 305"
    )->fetch(PDO::FETCH_ASSOC);
    echo "Plot 305 after fix: " . json_encode($row) . "\n";

    $dist = $pdo->query(
        "SELECT price_per_sqft, COUNT(*) c FROM plots WHERE colony_id = 3 GROUP BY price_per_sqft ORDER BY price_per_sqft"
    )->fetchAll(PDO::FETCH_ASSOC);
    echo "Colony 3 price distribution after fix:\n";
    foreach ($dist as $d) {
        echo "  {$d['price_per_sqft']} x {$d['c']}\n";
    }
    echo "Done.\n";
} catch (\Throwable $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
    exit(1);
}
