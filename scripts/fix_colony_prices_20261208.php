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

    // ── Part 2 (same day, owner follow-up) ──────────────────────────
    // Budh Bihar (id 5): single rogue plot E-1 (id 6) at Rs 320/sqft
    // vs every other recorded plot at Rs 1800 — same error signature
    // as Suryoday B-1 (no override/negotiation record). Correct to
    // the block rate 1800 (total = 900 x 1800); headline starting_price
    // 1250 matched no plot in the colony, align to true minimum 1800.
    $db->execute("INSERT IGNORE INTO plots_backup_20261208_pricefix SELECT * FROM plots WHERE id = 6");
    $db->execute("INSERT IGNORE INTO colonies_backup_20261208_pricefix SELECT * FROM colonies WHERE id = 5");
    $ePlot = $db->fetchOne("SELECT id, plot_number, area_sqft, price_per_sqft, total_price FROM plots WHERE id = 6");
    echo "BUDH E-1 BEFORE: " . json_encode($ePlot) . "\n";
    if ($ePlot && (float) $ePlot['price_per_sqft'] === 320.0) {
        $area = (float) ($ePlot['area_sqft'] ?? 0);
        $db->execute("UPDATE plots SET price_per_sqft = 1800, final_price_per_sqft = 1800, total_price = ? WHERE id = 6", [round($area * 1800, 2)]);
        echo "BUDH E-1 corrected 320 -> 1800\n";
    }
    $db->execute("UPDATE colonies SET starting_price = 1800 WHERE id = 5 AND starting_price = 1250");
    $budh = $db->fetchOne("SELECT id, name, starting_price FROM colonies WHERE id = 5");
    echo "BUDH COLONY NOW: " . json_encode($budh) . "\n";

    // Lakeview Residency (id 4): owner stated current range 2200-2500.
    // Recorded plots: LV-A x6 @1500 (1000 sqft) -> 2200 (range low-end,
    // also keeps headline starting_price=2200 truthful); LV-C x2 @1650
    // (3752 sqft large plots) -> 2500 (range high-end). ASSUMPTION
    // documented here — owner can adjust per plot anytime; backups keep
    // the pre-fix rows. The other 32 of 40 plots (incl. sold ones) are
    // NOT in the plots table and are NOT invented here.
    $lake = $db->fetchAll("SELECT id, plot_number, price_per_sqft, area_sqft FROM plots WHERE colony_id = 4 ORDER BY plot_number") ?: [];
    echo "LAKEVIEW PLOTS BEFORE: " . json_encode($lake) . "\n";
    $db->execute("INSERT IGNORE INTO plots_backup_20261208_pricefix SELECT * FROM plots WHERE colony_id = 4");
    $db->execute(
        "UPDATE plots SET price_per_sqft = 2200, final_price_per_sqft = 2200, total_price = ROUND(area_sqft * 2200, 2)
         WHERE colony_id = 4 AND LEFT(plot_number, 4) = 'LV-A'"
    );
    $db->execute(
        "UPDATE plots SET price_per_sqft = 2500, final_price_per_sqft = 2500, total_price = ROUND(area_sqft * 2500, 2)
         WHERE colony_id = 4 AND LEFT(plot_number, 4) = 'LV-C'"
    );
    $lakeAfter = $db->fetchAll("SELECT id, plot_number, price_per_sqft, total_price FROM plots WHERE colony_id = 4 ORDER BY plot_number") ?: [];
    echo "LAKEVIEW PLOTS AFTER:  " . json_encode($lakeAfter) . "\n";

    echo "OK (backups: plots/colonies_backup_20261208_pricefix)\n";
} catch (\Throwable $e) {
    echo "ERR: " . $e->getMessage() . "\n";
    exit(1);
}
