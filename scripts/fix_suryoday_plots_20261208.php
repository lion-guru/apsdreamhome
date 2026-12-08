<?php
// Suryoday Colony (id 2) data correction, owner-flagged 2026-12-08:
// 1. Plot B-1 (id 3) is the colony's only 800 sqft plot priced at an
//    isolated Rs 850/sqft with no discount/negotiation record, while
//    its whole immediate series (B-2..B-64, all 1000 sqft) sits at
//    Rs 1250/sqft. Determined a data-entry error: rate 850 -> 1250,
//    total recomputed (800 x 1250 = 10,00,000). Area is NOT touched
//    (800 sqft may be a genuine smaller piece; only the rate was off).
//    final_price_per_sqft stays 0.00 like every other Suryoday plot
//    (colony-wide convention), so only price_per_sqft/total change.
// 2. Colony headline starting_price 850 (derived from that one plot)
//    -> 999, the true minimum across the colony's remaining plots.
// 3. Junk row RESTORED-ORPHAN-13645 (0 area, 0 price, hold) removed.
// Backup-guarded; idempotent (guards on current values).
require_once __DIR__ . '/../config/bootstrap.php';
$db = \App\Core\Database\Database::getInstance();

try {
    $db->execute("CREATE TABLE IF NOT EXISTS plots_backup_20261208_suryodayfix LIKE plots");
    $db->execute("INSERT IGNORE INTO plots_backup_20261208_suryodayfix SELECT * FROM plots WHERE colony_id = 2 AND (price_per_sqft = 850 OR plot_number = 'RESTORED-ORPHAN-13645')");
    $db->execute("CREATE TABLE IF NOT EXISTS colonies_backup_20261208_suryodayfix LIKE colonies");
    $db->execute("INSERT IGNORE INTO colonies_backup_20261208_suryodayfix SELECT * FROM colonies WHERE id = 2");

    $before = $db->fetchOne("SELECT id, plot_number, area_sqft, price_per_sqft, total_price, status FROM plots WHERE id = 3");
    echo "B-1 BEFORE: " . json_encode($before) . "\n";
    if ($before && (float) $before['price_per_sqft'] === 850.0) {
        $area = (float) ($before['area_sqft'] ?? 0);
        $db->execute(
            "UPDATE plots SET price_per_sqft = 1250, total_price = ? WHERE id = 3",
            [round($area * 1250, 2)]
        );
        echo "B-1 rate corrected 850 -> 1250 (total " . round($area * 1250) . ")\n";
    } else {
        echo "B-1 already corrected or changed — skipped\n";
    }
    $after = $db->fetchOne("SELECT id, plot_number, area_sqft, price_per_sqft, total_price, status FROM plots WHERE id = 3");
    echo "B-1 AFTER:  " . json_encode($after) . "\n";

    $colBefore = $db->fetchOne("SELECT id, name, starting_price FROM colonies WHERE id = 2");
    echo "COLONY BEFORE: " . json_encode($colBefore) . "\n";
    if ($colBefore && (float) $colBefore['starting_price'] === 850.0) {
        $db->execute("UPDATE colonies SET starting_price = 999 WHERE id = 2");
        echo "starting_price corrected 850 -> 999\n";
    }
    $colAfter = $db->fetchOne("SELECT id, name, starting_price FROM colonies WHERE id = 2");
    echo "COLONY AFTER:  " . json_encode($colAfter) . "\n";

    $orphan = $db->fetchOne("SELECT id, plot_number, status FROM plots WHERE plot_number = 'RESTORED-ORPHAN-13645'");
    if ($orphan) {
        echo "ORPHAN FOUND: " . json_encode($orphan) . " — deleting\n";
        $db->execute("DELETE FROM plots WHERE id = ?", [(int) $orphan['id']]);
    } else {
        echo "ORPHAN already gone — skipped\n";
    }

    $min = $db->fetchOne("SELECT MIN(price_per_sqft) AS m FROM plots WHERE colony_id = 2 AND price_per_sqft > 0");
    echo "Colony 2 min ppsf now: " . ($min['m'] ?? 'n/a') . "\n";
    echo "OK (backups: plots/colonies_backup_20261208_suryodayfix)\n";
} catch (\Throwable $e) {
    echo "ERR: " . $e->getMessage() . "\n";
    exit(1);
}
