<?php
/**
 * Migration: Seed portal profile rows for QA tester accounts whose role
 * dashboard requires a legacy profile row (associates / employees / farmers).
 * Date: 2026-12-09. Idempotent: skips users that already have a profile row.
 *
 * Why: senior_associate / associate_team_lead / senior_agent land on the
 * associate portal, telecalling_executive / support_executive on the employee
 * portal, and farmer on the farmer portal — all three guards key on the
 * legacy profile row (associates.id / employees.id / farmers.id), which the
 * 2026-12-05 QA seat creation did not create for these roles.
 */
require_once __DIR__ . '/../../config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

function insertFromTemplate(PDO $pdo, string $table, array $template, array $overrides): int
{
    unset($template['id'], $template['created_at'], $template['updated_at']);
    $row = array_merge($template, $overrides);
    $allowed = $pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(PDO::FETCH_COLUMN);
    $row = array_intersect_key($row, array_flip($allowed));
    $cols = array_keys($row);
    $sql = "INSERT INTO `{$table}` (`" . implode('`,`', $cols) . "`) VALUES (" . implode(',', array_fill(0, count($cols), '?')) . ")";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_values($row));
    return (int)$pdo->lastInsertId();
}

function findUser(PDO $pdo, int $id): ?array
{
    $s = $pdo->prepare("SELECT id,name,email,phone,tenant_id FROM users WHERE id = ? LIMIT 1");
    $s->execute([$id]);
    $r = $s->fetch(PDO::FETCH_ASSOC);
    return $r ?: null;
}

echo "1. Associates rows for senior-associate-family QA users...\n";
$assocTemplateQ = $pdo->query("SELECT * FROM associates WHERE id = 469 LIMIT 1");
$assocTemplate = $assocTemplateQ ? $assocTemplateQ->fetch(PDO::FETCH_ASSOC) : null;
foreach ([129222, 129223, 129224] as $uid) {
    $user = findUser($pdo, $uid);
    if (!$user) { echo "   user {$uid} NOT FOUND - skipped\n"; continue; }
    $s = $pdo->prepare("SELECT id FROM associates WHERE user_id = ? LIMIT 1");
    $s->execute([$uid]);
    if ($s->fetch()) { echo "   user {$uid} ({$user['email']}) already has associates row - skipped\n"; continue; }
    if (!$assocTemplate) { echo "   associates template row missing - skipped\n"; continue; }
    $newId = insertFromTemplate($pdo, 'associates', $assocTemplate, [
        'tenant_id' => (int)$user['tenant_id'],
        'user_id' => $uid,
        'name' => $user['name'],
        'email' => $user['email'],
        'phone' => $user['phone'],
        'referral_code' => 'QA' . $uid,
        'status' => 'active',
    ]);
    echo "   INSERTED associates id={$newId} for user {$uid} ({$user['email']})\n";
}

echo "2. Employees rows for telecalling/support executive QA users...\n";
$empTemplateQ = $pdo->query("SELECT * FROM employees WHERE id = 6 LIMIT 1");
$empTemplate = $empTemplateQ ? $empTemplateQ->fetch(PDO::FETCH_ASSOC) : null;
$designations = [129237 => 'Telecalling Executive', 129238 => 'Support Executive'];
foreach ($designations as $uid => $designation) {
    $user = findUser($pdo, $uid);
    if (!$user) { echo "   user {$uid} NOT FOUND - skipped\n"; continue; }
    $s = $pdo->prepare("SELECT id FROM employees WHERE user_id = ? LIMIT 1");
    $s->execute([$uid]);
    if ($s->fetch()) { echo "   user {$uid} ({$user['email']}) already has employees row - skipped\n"; continue; }
    if (!$empTemplate) { echo "   employees template row missing - skipped\n"; continue; }
    $newId = insertFromTemplate($pdo, 'employees', $empTemplate, [
        'tenant_id' => (int)$user['tenant_id'],
        'user_id' => $uid,
        'name' => $user['name'],
        'email' => $user['email'],
        'employee_code' => 'EMP' . $uid,
        'designation' => $designation,
        'status' => 'active',
    ]);
    echo "   INSERTED employees id={$newId} for user {$uid} ({$user['email']})\n";
}

echo "3. Farmers row for farmer QA user...\n";
$user = findUser($pdo, 129328);
if (!$user) {
    echo "   user 129328 NOT FOUND - skipped\n";
} else {
    $s = $pdo->prepare("SELECT id FROM farmers WHERE email = ? LIMIT 1");
    $s->execute([$user['email']]);
    if ($s->fetch()) {
        echo "   farmer row for {$user['email']} already exists - skipped\n";
    } else {
        $stmt = $pdo->prepare("INSERT INTO farmers (tenant_id, name, email, phone, status, created_at, updated_at) VALUES (?, ?, ?, ?, 'active', NOW(), NOW())");
        $stmt->execute([(int)$user['tenant_id'], $user['name'], $user['email'], $user['phone']]);
        echo "   INSERTED farmers id=" . (int)$pdo->lastInsertId() . " for user 129328 ({$user['email']})\n";
    }
}

echo "Seed tester portal profiles completed.\n";
