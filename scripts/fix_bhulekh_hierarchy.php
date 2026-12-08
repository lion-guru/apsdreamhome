<?php
/**
 * Raghunath Nagri parcel hierarchy correction — DRY-RUN by default.
 *
 * Existing colony-6 parcels store village="Motiram", tehsil="Rampur Tappa
 * Rajdhani". Owner-stated Bhulekh hierarchy (2026-12-05, reconfirmed by
 * owner: "raghunath nagri rampur tappa rajdhani me") is:
 * district Gorakhpur / tehsil Sadar / village Rampur Tappa Rajdhani.
 * Web research could not independently verify that exact gaon spelling,
 * so this stays a separate signed step:
 *
 *   php scripts/fix_bhulekh_hierarchy.php            (list only, NO writes)
 *   php scripts/fix_bhulekh_hierarchy.php --execute  (apply, owner-confirmed)
 */
require_once __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$execute = in_array('--execute', $argv ?? [], true);
$pdo = Database::getInstance()->getPdo();
if ($pdo === null) {
    fwrite(STDERR, "DB connection unavailable.\n");
    exit(1);
}

$tid = 1;
if (class_exists('\App\Core\Middleware\TenantContext')) {
    $tid = (int)\App\Core\Middleware\TenantContext::getId();
}
$ownSt = $pdo->prepare("SELECT 1 FROM colonies WHERE id = 6 AND tenant_id = ? LIMIT 1");
$ownSt->execute([$tid]);
if ($ownSt->fetchColumn() === false) {
    if (!$execute) {
        // Dry-run against a database without colony 6 (fresh CI/test DB)
        // has nothing to audit: clean no-op, not a failure. The abort
        // below stays for --execute, where a missing colony means the
        // operator is pointing at the wrong database.
        echo "Colony 6 iske tenant ({$tid}) me nahi mili — dry-run skip, koi write nahi.\n";
        exit(0);
    }
    fwrite(STDERR, "Colony 6 iske tenant ({$tid}) me nahi mili — abort.\n");
    exit(1);
}
$st = $pdo->prepare(
    "SELECT id, khasra_no, village, tehsil, district FROM land_parcels
     WHERE colony_id = 6 AND tenant_id = ? ORDER BY id ASC"
);
$st->execute([$tid]);
$rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
echo ($execute ? "EXECUTE" : "DRY-RUN") . " — colony 6 parcels: " . count($rows) . "\n";
foreach ($rows as $r) {
    $needs = ((string)$r['village'] !== 'Rampur Tappa Rajdhani')
        || ((string)$r['tehsil'] !== 'Sadar')
        || ((string)$r['district'] !== 'Gorakhpur');
    echo " parcel #{$r['id']} {$r['khasra_no']}: village={$r['village']} tehsil={$r['tehsil']} district={$r['district']}"
        . ($needs ? '  -> WOULD SET village=Rampur Tappa Rajdhani tehsil=Sadar district=Gorakhpur' : '  (already correct)') . "\n";
}
if (!$execute) {
    echo "Koi write nahi hua. Owner confirm kare tab: php scripts/fix_bhulekh_hierarchy.php --execute\n";
    exit(0);
}
$up = $pdo->prepare(
    "UPDATE land_parcels SET village = 'Rampur Tappa Rajdhani', tehsil = 'Sadar', district = 'Gorakhpur'
     WHERE colony_id = 6 AND tenant_id = ?"
);
$up->execute([$tid]);
echo "UPDATED rows: " . $up->rowCount() . "\n";
