<?php
// Owner-confirmed correction (2026-12-08): Braj Radha Nagri sits by
// Budhya Mata Mandir in Deoria district, but the row pointed at the
// Gorakhpur namesake (city Gorakhpur, Gorakhpur coordinates). Fix:
// city/address -> Deoria, coordinates -> OpenStreetMap Deoria
// district label point (26.4239911, 83.7638578 — district-level,
// NOT a surveyed site pin; exact pin to be supplied by owner).
// Backup-guarded and idempotent.
require_once __DIR__ . '/../config/bootstrap.php';
$db = \App\Core\Database\Database::getInstance();
try {
    $db->execute("CREATE TABLE IF NOT EXISTS colonies_backup_20261208_locfix LIKE colonies");
    $db->execute("INSERT IGNORE INTO colonies_backup_20261208_locfix SELECT * FROM colonies WHERE id = 3");

    $before = $db->fetchOne("SELECT id, name, city, address, latitude, longitude FROM colonies WHERE id = 3");
    echo "BEFORE: " . json_encode($before) . "\n";

    // district_id 6 = Deoria (districts table; was 5 = Gorakhpur).
    $db->execute(
        "UPDATE colonies SET city = 'Deoria', district_id = 6, address = 'Budhiya Mata Mandir, Deoria', latitude = 26.4239911, longitude = 83.7638578
         WHERE id = 3"
    );

    $after = $db->fetchOne("SELECT id, name, city, address, latitude, longitude FROM colonies WHERE id = 3");
    echo "AFTER:  " . json_encode($after) . "\n";
    echo "OK: Braj Radha Nagri location corrected to Deoria (backup: colonies_backup_20261208_locfix)\n";
} catch (\Throwable $e) {
    echo "ERR: " . $e->getMessage() . "\n";
    exit(1);
}
