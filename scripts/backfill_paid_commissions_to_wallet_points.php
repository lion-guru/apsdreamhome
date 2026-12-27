<?php
/**
 * Audit/backfill historical mlm_commission_ledger rows with status='paid'
 * that were never credited to canonical wallet_points (S479).
 *
 * DRY RUN by default. To apply:
 *   php scripts/backfill_paid_commissions_to_wallet_points.php --apply --confirm=BACKFILL
 */
declare(strict_types=1);
if (php_sapi_name() !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }
require_once __DIR__ . '/../config/bootstrap.php';

$apply = in_array('--apply', $argv, true);
$confirm = '';
foreach ($argv as $a) { if (str_starts_with($a, '--confirm=')) $confirm = substr($a, 10); }
if ($apply && $confirm !== 'BACKFILL') {
    fwrite(STDERR, "Refusing --apply without --confirm=BACKFILL\n");
    exit(2);
}

$db = \App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();

$rows = $pdo->query("SELECT id, beneficiary_user_id, amount, commission_type, source_user_id, created_at, payout_batch_id, notes
    FROM mlm_commission_ledger WHERE status='paid' ORDER BY beneficiary_user_id, id")->fetchAll(PDO::FETCH_ASSOC);

$total = 0.0; $byUser = [];
$dups = [];
$seen = [];
foreach ($rows as $r) {
    $uid = (int)$r['beneficiary_user_id'];
    $amt = (float)$r['amount'];
    $key = $uid.'|'.$amt.'|'.$r['commission_type'].'|'.$r['source_user_id'].'|'.$r['created_at'];
    if (isset($seen[$key])) { $dups[] = $r['id'] . ' dup_of=' . $seen[$key]; continue; }
    $seen[$key] = $r['id'];
    $byUser[$uid] = ($byUser[$uid] ?? 0.0) + $amt;
    $total += $amt;
}

echo "paid_rows=" . count($rows) . " unique_nondup=" . count($seen) . " duplicate_rows=" . count($dups) . "\n";
echo "unique_total=" . number_format($total, 2, '.', '') . "\n";
echo "affected_users=" . count($byUser) . "\n";
foreach ($byUser as $uid => $amt) {
    $hasWallet = $pdo->prepare("SELECT points_balance FROM wallet_points WHERE user_id=? LIMIT 1");
    $hasWallet->execute([$uid]);
    $w = $hasWallet->fetch(PDO::FETCH_ASSOC);
    $bal = $w ? $w['points_balance'] : 'NO_WALLET_ROW';
    echo "user={$uid} would_credit={$amt} current_wallet_points_balance={$bal}\n";
}
if ($dups) {
    echo "DUPLICATES_SKIPPED:\n" . implode("\n", array_slice($dups, 0, 50)) . "\n";
}

if (!$apply) {
    echo "DRY RUN - no changes. Re-run with --apply --confirm=BACKFILL to credit wallet_points.\n";
    exit(0);
}

// APPLY: credit each user once per unique ledger row, idempotent via reference marker.
$svc = new \App\Services\WalletService();
$creditedUsers = 0; $creditedTotal = 0.0; $errors = [];
foreach ($byUser as $uid => $amt) {
    if ($amt <= 0) continue;
    $ok = $svc->credit((int)$uid, (float)$amt, 'commission', 'Backfill: historical paid MLM commissions (S479 reconcile)', null, 'mlm_backfill_s479');
    if ($ok) { $creditedUsers++; $creditedTotal += $amt; echo "CREDITED user={$uid} amount={$amt}\n"; }
    else { $errors[] = "user={$uid} amount={$amt}"; echo "FAILED user={$uid} amount={$amt}\n"; }
}
echo "DONE credited_users={$creditedUsers} credited_total=" . number_format($creditedTotal, 2, '.', '') . " errors=" . count($errors) . "\n";
exit($errors ? 1 : 0);


