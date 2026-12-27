<?php
/**
 * Set a proper bcrypt password for tagged [T] test accounts so the mobile
 * UI can log in (seed stored plain 'x', which password_verify rejects).
 * Usage: php scripts/set_test_password.php [password]
 * Cleanup: php scripts/cleanup_test_data.php --apply --confirm=CLEANUP
 */
require __DIR__ . '/../config/bootstrap.php';

$password = $argv[1] ?? 'Test@123';
$hash = password_hash($password, PASSWORD_DEFAULT);

$db = \App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();
$st = $pdo->prepare("UPDATE users SET password = ? WHERE email LIKE '%@t.aps.test'");
$st->execute([$hash]);
echo "Updated {$st->rowCount()} test users. Login: any '%@t.aps.test' email / {$password}\n";
