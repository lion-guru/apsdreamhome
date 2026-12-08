<?php
// Location history (backup-guarded, idempotent):
// 2026-12-08 first pass moved the row to Deoria district on a
// chat inference. Owner then corrected the facts: the colony is by
// Budhiya Mata Mandir at Rajahi, on Kushinagar Road, Gorakhpur,
// near Gorakhpur Airport (OSM airport point 26.7332, 83.4613; the
// ORIGINAL stored coordinates 26.759065/83.4810698 sit ~3.5 km
// north-east of the airport and are restored as the site pin).
// Final state: city/district Gorakhpur, Rajahi + Kushinagar Road
// in location/address, original coordinates restored.
require_once __DIR__ . '/../config/bootstrap.php';
$db = \App\Core\Database\Database::getInstance();
try {
    $db->execute("CREATE TABLE IF NOT EXISTS colonies_backup_20261208_locfix LIKE colonies");
    $db->execute("INSERT IGNORE INTO colonies_backup_20261208_locfix SELECT * FROM colonies WHERE id = 3");

    $before = $db->fetchOne("SELECT id, name, city, address, latitude, longitude FROM colonies WHERE id = 3");
    echo "BEFORE: " . json_encode($before) . "\n";

    // district_id 5 = Gorakhpur (districts table).
    $db->execute(
        "UPDATE colonies SET city = 'Gorakhpur', district_id = 5, location = 'Rajahi, Kushinagar Road, Gorakhpur', address = 'Budhiya Mata Mandir, Rajahi, Kushinagar Road, Gorakhpur (near Gorakhpur Airport)', latitude = 26.759065, longitude = 83.4810698
         WHERE id = 3"
    );

    $after = $db->fetchOne("SELECT id, name, city, address, latitude, longitude FROM colonies WHERE id = 3");
    echo "AFTER:  " . json_encode($after) . "\n";
    echo "OK: Braj Radha Nagri location = Budhiya Mata Mandir, Rajahi, Kushinagar Road, Gorakhpur (backup: colonies_backup_20261208_locfix)\n";
} catch (\Throwable $e) {
    echo "ERR: " . $e->getMessage() . "\n";
    exit(1);
}
