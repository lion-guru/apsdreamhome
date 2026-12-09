<?php
/**
 * Migration: Give QA tester users unique phone numbers.
 * Date: 2026-12-09. Idempotent: only users in a duplicate-phone group are
 * reassigned (farmer 129328 and builder 129329 keep 9876543220 because the
 * farmer/builder portal phone logins and the seeded builder_accounts row
 * key on it).
 *
 * Why: 51 of the 68 QA users shared phone 9876543220. Generic login finds
 * users by email OR phone with LIMIT 1 and no ORDER BY, and every QA
 * account shares the same password — so a phone-number login silently
 * landed on whichever row MySQL returned first (wrong identity).
 */
require_once __DIR__ . '/../../config/bootstrap.php';

$pdo = \App\Core\Database\Database::getInstance()->getConnection();

$qaIds = [1, 2, 3, 4, 5, 7, 8, 36, 43, 53, 68, 121723, 121724, 121725, 121726, 121727, 128491, 128492, 129272, 129309];
for ($id = 129197; $id <= 129330; $id++) {
    $qaIds[] = $id;
}
$keepPhoneIds = [129329]; // builder only: builder_accounts row is keyed to 9876543220 (farmer gets a unique phone below, farmers row synced)

$inList = implode(',', array_map('intval', $qaIds));
$dupPhones = $pdo->query("SELECT phone FROM users WHERE id IN ({$inList}) AND phone IS NOT NULL AND phone <> '' GROUP BY phone HAVING COUNT(*) > 1")->fetchAll(PDO::FETCH_COLUMN);
if (!$dupPhones) {
    echo "No duplicate phones among QA users - nothing to do.\n";
    exit(0);
}
echo "Duplicate phone groups: " . implode(', ', $dupPhones) . "\n";

$rows = $pdo->query("SELECT id, email, phone FROM users WHERE id IN ({$inList}) AND phone IN ('" . implode("','", array_map(fn($p) => str_replace("'", "''", (string)$p), $dupPhones)) . "') ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

$takenStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE phone = ? AND id <> ?");
$seq = 43001;
$updated = 0;
foreach ($rows as $r) {
    $uid = (int)$r['id'];
    if (in_array($uid, $keepPhoneIds, true)) {
        echo "KEEP user {$uid} ({$r['email']}) phone {$r['phone']}\n";
        continue;
    }
    do {
        $candidate = '98765' . str_pad((string)$seq, 5, '0', STR_PAD_LEFT);
        $seq++;
        $takenStmt->execute([$candidate, $uid]);
        $taken = (int)$takenStmt->fetchColumn();
    } while ($taken > 0);
    $stmt = $pdo->prepare("UPDATE users SET phone = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$candidate, $uid]);
    $updated += $stmt->rowCount();
    echo "REASSIGNED user {$uid} ({$r['email']}): {$r['phone']} -> {$candidate}\n";
    if ($uid === 129328) {
        // Farmer portal phone login keys users.phone AND farmers.phone
        $sync = $pdo->prepare("UPDATE farmers SET phone = ? WHERE email = ?");
        $sync->execute([$candidate, $r['email']]);
        echo "SYNCED farmers.phone for {$r['email']} -> {$candidate} ({$sync->rowCount()} row)\n";
    }
}
echo "Updated {$updated} QA user phones to unique values.\n";
