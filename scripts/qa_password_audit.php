<?php
/**
 * QA / privileged-account credential audit (READ-ONLY).
 *
 * Reports which privileged accounts still share the standard dev QA password
 * and which lack 2FA - the two risks the QA registry documents. It never
 * changes anything and never prints a password or a hash.
 *
 * Usage:
 *   php scripts/qa_password_audit.php            # report only
 *   php scripts/qa_password_audit.php --strict   # exit 1 if any risk remains
 *
 * The QA password is read from docs/ai-team/QA_ACCOUNTS.md (or QA_PASSWORD env)
 * exactly like the API test harnesses do.
 */

$root = dirname(__DIR__);
$strict = in_array('--strict', $argv ?? [], true);

$password = getenv('QA_PASSWORD') ?: '';
if ($password === '') {
    $qaDoc = (string)@file_get_contents($root . '/docs/ai-team/QA_ACCOUNTS.md');
    if (preg_match('/Standard QA password[^`]*`([^`]+)`/is', $qaDoc, $m)) {
        $password = $m[1];
    }
}
if ($password === '') {
    fwrite(STDERR, "No QA password: set QA_PASSWORD or keep docs/ai-team/QA_ACCOUNTS.md readable.\n");
    exit(2);
}

$config = require $root . '/config/database.php';
$pdo = new PDO(
    "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']}",
    $config['username'],
    $config['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Roles that can reach the admin panel / money surfaces.
$privileged = [
    'super_admin', 'admin', 'manager', 'ceo', 'cfo', 'cto', 'coo', 'cmo', 'chro',
    'director', 'sales_director', 'finance_director', 'hr_director',
    'operations_director', 'department_manager', 'project_manager',
    'sales_manager', 'hr_manager', 'finance_manager', 'operations_manager',
    'it_manager', 'property_manager', 'legal_head', 'finance_head', 'hr_head',
    'operations_head', 'chartered_accountant', 'senior_accountant',
];
$placeholders = implode(',', array_fill(0, count($privileged), '?'));
$stmt = $pdo->prepare(
    "SELECT id, email, role, status, is_active, password, two_factor_enabled
     FROM users WHERE role IN ({$placeholders}) AND status <> 'deleted'
     ORDER BY role, id"
);
$stmt->execute($privileged);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sharing = [];
$no2fa = [];
foreach ($rows as $row) {
    // Hash lives in memory only - never printed.
    if (!empty($row['password']) && password_verify($password, (string)$row['password'])) {
        $sharing[] = $row;
    }
    if (!(int)$row['two_factor_enabled']) {
        $no2fa[] = $row;
    }
}

printf("%d privileged accounts checked\n", count($rows));
printf("%d still share the standard QA password:\n", count($sharing));
foreach ($sharing as $row) {
    printf("  - %s (%s) active=%s\n", $row['email'], $row['role'], $row['is_active']);
}
printf("%d without 2FA:\n", count($no2fa));
foreach ($no2fa as $row) {
    printf("  - %s (%s)\n", $row['email'], $row['role']);
}
echo "\nRead-only audit - nothing was changed. Rotate via the QA registry checklist when the owner runs it.\n";

if ($strict && ($sharing || $no2fa)) {
    exit(1);
}
exit(0);
