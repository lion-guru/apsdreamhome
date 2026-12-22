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
 *   php scripts/qa_password_audit.php --rotate             # dry-run: who would rotate
 *   php scripts/qa_password_audit.php --rotate --execute   # apply (owner order)
 *
 * With --execute the new passwords are written ONCE to a gitignored file under
 * storage/app/ and never printed - the owner must move them into the registry.
 *
 * The QA password is read from docs/ai-team/QA_ACCOUNTS.md (or QA_PASSWORD env)
 * exactly like the API test harnesses do.
 */

$root = dirname(__DIR__);
$args = $argv ?? [];
$strict = in_array('--strict', $args, true);
$rotate = in_array('--rotate', $args, true);
$execute = in_array('--execute', $args, true);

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

if ($rotate) {
    if (!$sharing) {
        echo "Nothing to rotate.\n";
        exit(0);
    }
    if (!$execute) {
        echo "\nDRY RUN - would rotate " . count($sharing) . " accounts (pass --execute to apply):\n";
        foreach ($sharing as $row) echo '  - ' . $row['email'] . "\n";
        exit(0);
    }
    $hasChangedAt = false;
    try {
        $hasChangedAt = (bool)$pdo->query("SHOW COLUMNS FROM users LIKE 'password_changed_at'")->fetch();
    } catch (\Throwable $e) {
    }
    $sql = $hasChangedAt
        ? 'UPDATE users SET password = ?, password_changed_at = NOW() WHERE id = ?'
        : 'UPDATE users SET password = ? WHERE id = ?';
    $update = $pdo->prepare($sql);
    $out = [];
    $pdo->beginTransaction();
    try {
        foreach ($sharing as $row) {
            // Strong random password, shown ONCE in the gitignored file below.
            $new = 'Aps@' . bin2hex(random_bytes(5)) . random_int(10, 99);
            $update->execute([password_hash($new, PASSWORD_DEFAULT), $row['id']]);
            $out[] = $row['email'] . ' (' . $row['role'] . ') => ' . $new;
        }
        $pdo->commit();
    } catch (\Throwable $e) {
        $pdo->rollBack();
        fwrite(STDERR, 'Rotation failed, rolled back: ' . $e->getMessage() . "\n");
        exit(1);
    }
    $dir = $root . '/storage/app';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $file = $dir . '/qa_passwords_rotated_' . date('Ymd_His') . '.txt';
    file_put_contents($file, implode("\n", $out) . "\n");
    echo "\nRotated " . count($out) . " accounts. New passwords are in {$file} (gitignored) - move them into the registry, then delete the file.\n";
    exit(0);
}

if ($strict && ($sharing || $no2fa)) {
    exit(1);
}
exit(0);
