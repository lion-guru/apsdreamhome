<?php
// Align stat_years (about section) with the homepage hero computation
// (currentYear - 2019 = 7 for 2026), replacing the unverified '8+'.
// Backup already exists in site_content_backup_20261208.
$config = require 'C:/xampp/htdocs/apsdreamhome/config/database.php';
$dsn = $config['dsn'] ?? ('mysql:host=' . ($config['host'] ?? 'localhost') . ';dbname=' . ($config['database'] ?? 'apsdreamhome'));
$pdo = new PDO($dsn, $config['username'] ?? 'root', $config['password'] ?? '');
$years = max(1, (int)date('Y') - 2019);
$val = $years . '+';
$upd = $pdo->prepare("UPDATE site_content SET content_value = ?, updated_at = NOW() WHERE section = 'about' AND content_key = 'stat_years'");
$upd->execute([$val]);
echo "stat_years -> $val (rows=" . $upd->rowCount() . ")\n";
