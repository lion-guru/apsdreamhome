<?php
/**
 * Owner-run QA password rotation (dry-run by default).
 *
 * Scope: ONLY the QA/test seat accounts registered in
 * docs/ai-team/QA_ACCOUNTS.md (seeded ids + 129xxx range). Real customer /
 * associate / employee accounts are never touched.
 *
 * Usage:
 *   php scripts/rotate_qa_passwords.php            (dry-run: lists matches)
 *   QA_NEW_PASSWORD='<new password, min 8 chars>' php scripts/rotate_qa_passwords.php --execute
 *
 * WARNING: never run scripts/update_all_passwords.php against production -
 * it resets EVERY user's password to a hardcoded dev value.
 */
define('APS_ROOT', dirname(__DIR__));
require_once APS_ROOT . '/config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$execute = in_array('--execute', $argv ?? [], true);
$newPassword = (string) (getenv('QA_NEW_PASSWORD') ?: '');

$idList = [1, 2, 3, 4, 5, 7, 8, 36, 43, 53, 68, 121723, 121724, 121725, 121726, 121727, 128491, 128492];
for ($id = 129197; $id <= 129330; $id++) {
    $idList[] = $id;
}
$in = implode(',', array_map('intval', $idList));
$rows = $pdo->query("SELECT id, name, email, role, status FROM users WHERE id IN ({$in}) AND status != 'deleted' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

echo "QA seat accounts matched: " . count($rows) . "\n";
foreach ($rows as $r) {
    echo "  #{$r['id']} {$r['email']} ({$r['role']}, {$r['status']})\n";
}

if (!$execute) {
    echo "\nDRY-RUN only. To rotate: set QA_NEW_PASSWORD (min 8 chars) and re-run with --execute.\n";
    exit(0);
}
if (strlen($newPassword) < 8) {
    fwrite(STDERR, "Refusing to execute: QA_NEW_PASSWORD env is missing or shorter than 8 characters.\n");
    exit(1);
}
$hash = password_hash($newPassword, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id IN ({$in}) AND status != 'deleted'");
$stmt->execute([$hash]);
echo "Updated {$stmt->rowCount()} QA seat passwords.\n";
$ok = 0;
foreach ($rows as $r) {
    $chk = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $chk->execute([(int) $r['id']]);
    if (password_verify($newPassword, (string) $chk->fetchColumn())) {
        $ok++;
    }
}
echo "Verified {$ok}/" . count($rows) . " rotated passwords.\n";
echo "Done. Share the new password with testers through a secure channel only - never commit it.\n";
