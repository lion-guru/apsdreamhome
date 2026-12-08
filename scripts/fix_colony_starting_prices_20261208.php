<?php
// Normalize colonies.starting_price to per-sqft for colonies where a
// per-plot total was stored (Suryoday Heights/Colony, Lakeview).
// The app labels this column "per sqft" everywhere; Braj/Budh/
// Raghunath/Motiram already store per-sqft values and are untouched.
// Backup taken first (colonies_backup_20261208), mirroring the
// Colony-3 plot-price fix precedent. Run once; idempotent because
// the >10000 guard excludes already-normalized rows afterwards.
$config = require 'C:/xampp/htdocs/apsdreamhome/config/database.php';
$dsn = $config['dsn'] ?? ('mysql:host=' . ($config['host'] ?? 'localhost') . ';dbname=' . ($config['database'] ?? 'apsdreamhome'));
$pdo = new PDO($dsn, $config['username'] ?? 'root', $config['password'] ?? '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec("CREATE TABLE IF NOT EXISTS colonies_backup_20261208 AS SELECT * FROM colonies");
echo 'backup rows=' . $pdo->query("SELECT COUNT(*) FROM colonies_backup_20261208")->fetchColumn() . "\n";

$rows = $pdo->query("SELECT id, name, starting_price FROM colonies WHERE starting_price > 10000 ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
echo 'candidates=' . count($rows) . "\n";

$pdo->beginTransaction();
try {
    $upd = $pdo->prepare("UPDATE colonies SET starting_price = ? WHERE id = ?");
    foreach ($rows as $r) {
        $st = $pdo->prepare("SELECT MIN(price_per_sqft) FROM plots WHERE colony_id = ? AND price_per_sqft > 0");
        $st->execute([(int)$r['id']]);
        $ppsf = (float)$st->fetchColumn();
        if ($ppsf <= 0) {
            echo "skip colony {$r['id']} ({$r['name']}): no positive price_per_sqft\n";
            continue;
        }
        $upd->execute([$ppsf, (int)$r['id']]);
        echo "colony {$r['id']} ({$r['name']}): {$r['starting_price']} -> {$ppsf} per sqft\n";
    }
    $pdo->commit();
    echo "committed\n";
} catch (\Throwable $e) {
    $pdo->rollBack();
    echo 'ERROR rolled back: ' . $e->getMessage() . "\n";
    exit(1);
}

$after = $pdo->query("SELECT id, name, starting_price FROM colonies ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
foreach ($after as $r) { echo $r['id'] . ' | ' . $r['name'] . ' | ' . $r['starting_price'] . "\n"; }
