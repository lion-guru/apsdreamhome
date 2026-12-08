<?php
// Align site_content section='settings' stat_*_value rows with real DB
// counts (owner decision 2026-12-08), backing up first. stat_experience
// is left alone (no DB source for founding year; owner-managed in
// admin settings UI).
$config = require 'C:/xampp/htdocs/apsdreamhome/config/database.php';
$dsn = $config['dsn'] ?? ('mysql:host=' . ($config['host'] ?? 'localhost') . ';dbname=' . ($config['database'] ?? 'apsdreamhome'));
$pdo = new PDO($dsn, $config['username'] ?? 'root', $config['password'] ?? '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec("CREATE TABLE IF NOT EXISTS site_content_settings_backup_20261208 AS SELECT * FROM site_content WHERE section = 'settings'");
echo 'backup rows=' . $pdo->query("SELECT COUNT(*) FROM site_content_settings_backup_20261208")->fetchColumn() . "\n";

$values = [
    'stat_projects_value' => (string)$pdo->query("SELECT COUNT(*) FROM colonies WHERE is_active = 1 AND deleted_at IS NULL")->fetchColumn(),
    'stat_properties_value' => (string)$pdo->query("SELECT COUNT(*) FROM plots WHERE status IN ('sold','booked')")->fetchColumn(),
    'stat_families_value' => (string)$pdo->query("SELECT COUNT(DISTINCT customer_id) FROM plot_bookings WHERE customer_id IS NOT NULL")->fetchColumn(),
];

$pdo->beginTransaction();
try {
    $upd = $pdo->prepare("UPDATE site_content SET content_value = ?, updated_at = NOW() WHERE section = 'settings' AND content_key = ?");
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
