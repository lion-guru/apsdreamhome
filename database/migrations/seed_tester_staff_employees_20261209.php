<?php
/**
 * Migration: Seed employees rows for QA staff-seat users (team leads,
 * finance staff, IT/content/design/data/backoffice) so the employee portal
 * can resolve employee_id from employees.user_id.
 * Date: 2026-12-09. Idempotent: skips users that already have a row.
 * Companion to seed_tester_portal_profiles_20261209.php.
 */
require_once __DIR__ . '/../../config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$template = $pdo->query("SELECT * FROM employees WHERE id = 6 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (!$template) {
    echo "Template employees row id=6 missing - aborted, nothing seeded.\n";
    exit(1);
}
unset($template['id'], $template['created_at'], $template['updated_at']);
$allowed = $pdo->query("SHOW COLUMNS FROM `employees`")->fetchAll(PDO::FETCH_COLUMN);

$seats = [
    129226 => 'Team Lead',
    129227 => 'Telecalling Lead',
    129228 => 'Sales Team Lead',
    129229 => 'Support Lead',
    129230 => 'Senior Accountant',
    129231 => 'Accountant',
    129232 => 'Developer',
    129233 => 'Content Writer',
    129234 => 'Graphic Designer',
    129235 => 'Data Entry Operator',
    129236 => 'Backoffice Staff',
];
$userStmt = $pdo->prepare("SELECT id,name,email,phone,tenant_id FROM users WHERE id = ? LIMIT 1");
$existStmt = $pdo->prepare("SELECT id FROM employees WHERE user_id = ? LIMIT 1");
foreach ($seats as $uid => $designation) {
    $userStmt->execute([$uid]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) { echo "user {$uid} NOT FOUND - skipped\n"; continue; }
    $existStmt->execute([$uid]);
    if ($existStmt->fetch()) { echo "user {$uid} ({$user['email']}) already has employees row - skipped\n"; continue; }
    $row = array_merge($template, [
        'tenant_id' => (int)$user['tenant_id'],
        'user_id' => $uid,
        'name' => $user['name'],
        'email' => $user['email'],
        'employee_code' => 'EMP' . $uid,
        'designation' => $designation,
        'status' => 'active',
    ]);
    $row = array_intersect_key($row, array_flip($allowed));
    $cols = array_keys($row);
    $sql = "INSERT INTO `employees` (`" . implode('`,`', $cols) . "`) VALUES (" . implode(',', array_fill(0, count($cols), '?')) . ")";
    $pdo->prepare($sql)->execute(array_values($row));
    echo "INSERTED employees id=" . (int)$pdo->lastInsertId() . " for user {$uid} ({$user['email']}, {$designation})\n";
}
echo "Seed tester staff employees completed.\n";
