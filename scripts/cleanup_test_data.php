<?php
/**
 * Cleanup tagged test data.
 * Default scope: ONLY rows tagged by this E2E/seed convention:
 *   - name LIKE '[T]%'
 *   - email LIKE '%@t.aps.test'
 *   - phone IN ('9000000091','9000000092','9000000093') (E2E harness)
 * Legacy broad test users (90000000* / visual / deep_sm) are EXCLUDED unless --include-legacy-test is passed.
 * DRY RUN by default. To apply: php scripts/cleanup_test_data.php --apply --confirm=CLEANUP
 */
declare(strict_types=1);
if (php_sapi_name() !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }
require_once __DIR__ . '/../config/bootstrap.php';

$apply = in_array('--apply', $argv, true);
$includeLegacy = in_array('--include-legacy-test', $argv, true);
$confirm = '';
foreach ($argv as $a) { if (str_starts_with($a, '--confirm=')) $confirm = substr($a, 10); }
if ($apply && $confirm !== 'CLEANUP') { fwrite(STDERR, "Refusing --apply without --confirm=CLEANUP\n"); exit(2); }

$db = \App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$where = "(name LIKE '[T]%' OR email LIKE '%@t.aps.test' OR phone IN ('9000000091','9000000092','9000000093'))";
if ($includeLegacy) {
    $where = "(name LIKE '[T]%' OR email LIKE '%@t.aps.test' OR phone LIKE '90000000%' OR email LIKE '%@test.com' OR email LIKE 'visual-%@apsdreamhome.local')";
}
$stmt = $pdo->query("SELECT id,name,email,phone FROM users WHERE $where");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
$userIds = array_map(fn($u) => (int)$u['id'], $users);

echo "scope=" . ($includeLegacy ? 'INCLUDING_LEGACY_TEST' : 'TAGGED_ONLY') . "\n";
echo "tagged_users=" . count($users) . "\n";
foreach ($users as $u) { echo "  user#{$u['id']} {$u['name']} {$u['email']} {$u['phone']}\n"; }

if (empty($userIds)) { echo "Nothing to clean.\n"; exit(0); }
$in = implode(',', array_map('intval', $userIds));

$targets = [
    ["wallet_transactions by user_id", "SELECT COUNT(*) FROM wallet_transactions WHERE user_id IN ($in)"],
    ["wallet_points by user_id", "SELECT COUNT(*) FROM wallet_points WHERE user_id IN ($in)"],
    ["site_visits by assigned_to/agent_id/user_id", "SELECT COUNT(*) FROM site_visits WHERE assigned_to IN ($in) OR agent_id IN ($in) OR user_id IN ($in)"],
    ["bookings by user/associate/customer", "SELECT COUNT(*) FROM bookings WHERE user_id IN ($in) OR associate_id IN ($in) OR customer_id IN ($in)"],
    ["plot_bookings by customer_id/associate_id", "SELECT COUNT(*) FROM plot_bookings WHERE customer_id IN ($in) OR associate_id IN ($in)"],
    ["leads by tagged identity", "SELECT COUNT(*) FROM leads WHERE name LIKE '[T]%' OR email LIKE '%@t.aps.test' OR phone IN ('9000000091','9000000092','9000000093')" . ($includeLegacy ? " OR phone LIKE '90000000%'" : "")],
    ["user_properties by user_id", "SELECT COUNT(*) FROM user_properties WHERE user_id IN ($in)"],
    ["mlm_commission_ledger by beneficiary/source", "SELECT COUNT(*) FROM mlm_commission_ledger WHERE beneficiary_user_id IN ($in) OR source_user_id IN ($in)"],
    ["users", "SELECT COUNT(*) FROM users WHERE id IN ($in)"],
];

foreach ($targets as [$label,$sql]) {
    try { $c = (int)$pdo->query($sql)->fetchColumn(); echo "would_delete {$label}: {$c}\n"; }
    catch (Throwable $e) { echo "skip {$label}: " . $e->getMessage() . "\n"; }
}

if (!$apply) { echo "DRY RUN - no changes. Re-run with --apply --confirm=CLEANUP\n"; exit(0); }

$pdo->beginTransaction();
try {
    $leadWhere = "name LIKE '[T]%' OR email LIKE '%@t.aps.test' OR phone IN ('9000000091','9000000092','9000000093')" . ($includeLegacy ? " OR phone LIKE '90000000%'" : "");
    $del = [
        "DELETE FROM wallet_transactions WHERE user_id IN ($in)",
        "DELETE FROM mlm_commission_ledger WHERE beneficiary_user_id IN ($in) OR source_user_id IN ($in)",
        "DELETE FROM bookings WHERE user_id IN ($in) OR associate_id IN ($in) OR customer_id IN ($in)",
        "DELETE FROM plot_bookings WHERE customer_id IN ($in) OR associate_id IN ($in)",
        "DELETE FROM site_visits WHERE assigned_to IN ($in) OR agent_id IN ($in) OR user_id IN ($in)",
        "DELETE FROM leads WHERE $leadWhere",
        "DELETE FROM user_properties WHERE user_id IN ($in)",
        "DELETE FROM wallet_points WHERE user_id IN ($in)",
        "DELETE FROM users WHERE id IN ($in)",
    ];
    foreach ($del as $sql) { try { $n = $pdo->exec($sql); echo "deleted: $n :: $sql\n"; } catch (Throwable $e) { echo "skip: {$e->getMessage()} :: $sql\n"; } }
    $pdo->commit();
    echo "CLEANUP DONE\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "CLEANUP FAILED: " . $e->getMessage() . "\n";
    exit(1);
}
