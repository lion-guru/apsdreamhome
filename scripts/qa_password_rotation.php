<?php
/**
 * QA / privileged account password rotation (production-readiness item).
 *
 * Rotates ONLY accounts whose password still verifies against the shared
 * QA password (passed at run time - never stored here), so real people's
 * accounts are never touched. New random passwords are written to a CSV
 * under storage/app/ (outside the web root) and NEVER printed.
 *
 * Usage (dry-run is the default):
 *   php scripts/qa_password_rotation.php --shared-password=<current shared QA pw>
 *   php scripts/qa_password_rotation.php --shared-password=<pw> --execute
 *
 * --execute requires the owner's explicit order (SECURITY.md: credentials +
 * external effects are owner territory). 2FA state is reported, never changed.
 */

$config = require dirname(__DIR__) . '/config/database.php';
$pdo = new PDO(
    "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4",
    $config['username'],
    $config['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$shared = null;
$execute = in_array('--execute', $argv, true);
foreach ($argv as $arg) {
    if (preg_match('/^--shared-password=(.+)$/', $arg, $m)) $shared = $m[1];
}
if ($shared === null || $shared === '') {
    fwrite(STDERR, "Refusing: pass --shared-password=<current shared QA password> (not stored in this script).\n");
    exit(1);
}

$PRIVILEGED_ROLES = ['super_admin', 'admin', 'manager', 'ceo', 'cfo', 'cto', 'coo', 'cmo', 'chro', 'sales_director', 'marketing_director', 'construction_director', 'finance_director', 'hr_director', 'operations_director', 'legal_head', 'finance_head', 'hr_head', 'operations_head', 'project_manager', 'it_manager'];

$place = implode(',', array_fill(0, count($PRIVILEGED_ROLES), '?'));
$stmt = $pdo->prepare("SELECT id, email, role, status, COALESCE(two_factor_enabled, 0) AS tfa FROM users WHERE role IN ($place) AND status = 'active' ORDER BY id");
$stmt->execute($PRIVILEGED_ROLES);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$toRotate = [];
foreach ($rows as $r) {
    $h = $pdo->prepare('SELECT password FROM users WHERE id = ?');
    $h->execute([$r['id']]);
    $hash = (string) $h->fetchColumn();
    if ($hash !== '' && password_verify($shared, $hash)) {
        $toRotate[] = $r;
    }
}

$mode = $execute ? 'EXECUTE' : 'DRY-RUN';
echo "[{$mode}] privileged active accounts checked: " . count($rows) . "\n";
echo "[{$mode}] still on the shared QA password: " . count($toRotate) . "\n";
foreach ($toRotate as $r) {
    echo "  would rotate: {$r['email']} ({$r['role']}) 2fa=" . ($r['tfa'] ? 'on' : 'OFF') . "\n";
}

if (!$execute) {
    echo "Dry-run only. Re-run with --execute on explicit owner order.\n";
    exit(0);
}

$csv = dirname(__DIR__) . '/storage/app/qa_rotation_' . date('Ymd_His') . '.csv';
$fh = fopen($csv, 'w');
fputcsv($fh, ['id', 'email', 'role', 'new_password', 'rotated_at', 'note']);
$rotated = 0;
foreach ($toRotate as $r) {
    $new = rtrim(strtr(base64_encode(random_bytes(15)), '+/', 'AB'), '='); // 20 chars, URL-safe
    $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
    $upd->execute([password_hash($new, PASSWORD_ARGON2ID), $r['id']]);
    fputcsv($fh, [$r['id'], $r['email'], $r['role'], $new, date('Y-m-d H:i:s'), '2FA ' . ($r['tfa'] ? 'already on' : 'STILL OFF - enable manually')]);
    $rotated++;
}
fclose($fh);
chmod($csv, 0600);
echo "Rotated {$rotated} account(s). New passwords saved to: storage/app/" . basename($csv) . " (NOT printed).\n";
echo "Next: distribute via secure channel, then enable 2FA for super_admin/admin accounts.\n";
