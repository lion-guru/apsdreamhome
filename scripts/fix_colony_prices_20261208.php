<?php
// Owner-confirmed price corrections (2026-12-08), backup-guarded:
// 1. Braj Radha Nagri block C: single rogue plot C-1 (id 4) priced at
//    ₹450/sqft while every other C plot is ₹1250/sqft. Correct C-1 to
//    1250 (price_per_sqft + final_price_per_sqft, total = area x rate).
// 2. Lakeview Residency: colonies.starting_price 1500 -> 2200 (owner
//    stated current range 2200-2500; only the headline is corrected
//    here — per-plot repricing of the 8 recorded plots needs the
//    owner's per-plot rates, and 32 of the 40 plots (incl. sold ones)
//    are not in the plots table at all. Flagged, not invented.)
require_once __DIR__ . '/../config/bootstrap.php';
$db = \App\Core\Database\Database::getInstance();

try {
    $db->execute("CREATE TABLE IF NOT EXISTS plots_backup_20261208_pricefix LIKE plots");
    $db->execute("INSERT IGNORE INTO plots_backup_20261208_pricefix SELECT * FROM plots WHERE id = 4");
    $db->execute("CREATE TABLE IF NOT EXISTS colonies_backup_20261208_pricefix LIKE colonies");
    $db->execute("INSERT IGNORE INTO colonies_backup_20261208_pricefix SELECT * FROM colonies WHERE id = 4");

    $plot = $db->fetchOne("SELECT id, plot_number, price_per_sqft, final_price_per_sqft, area_sqft, total_price, status FROM plots WHERE id = 4");
    echo "BRAJ C-1 BEFORE: " . json_encode($plot) . "\n";
    if ($plot) {
        $rate = 1250.0;
        $area = (float) ($plot['area_sqft'] ?? 0);
        $db->execute(
            "UPDATE plots SET price_per_sqft = ?, final_price_per_sqft = ?, total_price = ? WHERE id = 4",
            [$rate, $rate, round($area * $rate, 2)]
        );
        $after = $db->fetchOne("SELECT id, plot_number, price_per_sqft, final_price_per_sqft, area_sqft, total_price, status FROM plots WHERE id = 4");
        echo "BRAJ C-1 AFTER:  " . json_encode($after) . "\n";
    }

    $col = $db->fetchOne("SELECT id, name, starting_price FROM colonies WHERE id = 4");
    echo "LAKEVIEW BEFORE: " . json_encode($col) . "\n";
    $db->execute("UPDATE colonies SET starting_price = 2200 WHERE id = 4");
    $colAfter = $db->fetchOne("SELECT id, name, starting_price FROM colonies WHERE id = 4");
    echo "LAKEVIEW AFTER:  " . json_encode($colAfter) . "\n";

    echo "OK (backups: plots/colonies_backup_20261208_pricefix)\n";
} catch (\Throwable $e) {
    echo "ERR: " . $e->getMessage() . "\n";
    exit(1);
}
