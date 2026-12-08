<?php
// Replace invented About stats (50+ projects / 500+ properties /
// 2000+ families) with real DB counts, per owner decision 2026-12-08.
// stat_years is left untouched: no DB source for founding year.
// Backup: site_content_backup_20261208 (idempotent updates).
$config = require 'C:/xampp/htdocs/apsdreamhome/config/database.php';
$dsn = $config['dsn'] ?? ('mysql:host=' . ($config['host'] ?? 'localhost') . ';dbname=' . ($config['database'] ?? 'apsdreamhome'));
$pdo = new PDO($dsn, $config['username'] ?? 'root', $config['password'] ?? '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec("CREATE TABLE IF NOT EXISTS site_content_backup_20261208 AS SELECT * FROM site_content WHERE section = 'about'");
echo 'backup rows=' . $pdo->query("SELECT COUNT(*) FROM site_content_backup_20261208")->fetchColumn() . "\n";

$values = [
    // Projects Completed label shows active project (colony) count.
    'stat_projects' => (string)$pdo->query("SELECT COUNT(*) FROM colonies WHERE is_active = 1 AND deleted_at IS NULL")->fetchColumn(),
    // Properties Sold label: plots actually sold/booked.
    'stat_properties' => (string)$pdo->query("SELECT COUNT(*) FROM plots WHERE status IN ('sold','booked')")->fetchColumn(),
    // Happy Families: distinct buyers in plot_bookings.
    'stat_families' => (string)$pdo->query("SELECT COUNT(DISTINCT customer_id) FROM plot_bookings WHERE customer_id IS NOT NULL")->fetchColumn(),
];

$pdo->beginTransaction();
try {
    $upd = $pdo->prepare("UPDATE site_content SET content_value = ?, updated_at = NOW() WHERE section = 'about' AND content_key = ?");
    foreach ($values as $k => $v) {
        $upd->execute([$v, $k]);
        echo "$k -> $v (rows=" . $upd->rowCount() . ")\n";
    }
    $pdo->commit();
    echo "committed\n";
} catch (\Throwable $e) {
    $pdo->rollBack();
    echo 'ERROR rolled back: ' . $e->getMessage() . "\n";
    exit(1);
}

$rows = $pdo->query("SELECT content_key, content_value FROM site_content WHERE section='about' AND content_key LIKE 'stat_%' ORDER BY content_key")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) { echo $r['content_key'] . '=' . $r['content_value'] . "\n"; }
