<?php
declare(strict_types=1);
if (php_sapi_name() !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }
require_once __DIR__ . '/../config/bootstrap.php';
$db = \App\Core\Database\Database::getInstance(); $pdo=$db->getConnection();
function ok($c,$m){ global $fails; echo ($c?'PASS: ':'FAIL: ').$m."\n"; if(!$c)$fails++; }
$fails=0; $now=date('Y-m-d H:i:s');
$batch=999999001;
try {
    $pdo->prepare("INSERT INTO users (tenant_id,name,email,phone,role,status,password,created_at,updated_at) VALUES (1,'[T] Comm User','t.comm@t.aps.test','9000000095','associate','active','x',?,?)")->execute([$now,$now]);
    $uid=(int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO wallet_points (tenant_id,user_id,points_balance,total_earned,total_used,status,created_at,updated_at) VALUES (1,?,0,0,0,'active',?,?)")->execute([$uid,$now,$now]);
    $pdo->prepare("INSERT INTO mlm_commission_ledger (tenant_id,beneficiary_user_id,source_user_id,commission_type,amount,level,status,payout_batch_id,notes,created_at,created_at_year) VALUES (1,?,1,'direct',1500.00,1,'pending',?,'[T] e2e commission',?,YEAR(NOW()))")->execute([$uid,$batch,$now]);
    $ledgerId=(int)$pdo->lastInsertId();
} catch(Throwable $e) { echo "SEED FAIL: {$e->getMessage()}\n"; exit(1); }

$mgr = new \App\Services\MLM\CommissionManager();
$res = $mgr->creditWallets($batch);
ok(!empty($res['success']), 'creditWallets returned success');
$bal = $db->fetchOne("SELECT points_balance,total_earned FROM wallet_points WHERE user_id=? LIMIT 1", [$uid]);
ok(((float)($bal['points_balance'] ?? -1)) === 1500.00, 'wallet_points credited 1500.00 (not user_wallets)');
ok(((float)($bal['total_earned'] ?? -1)) === 1500.00, 'total_earned updated');
$row = $db->fetchOne("SELECT status FROM mlm_commission_ledger WHERE id=? LIMIT 1", [$ledgerId]);
ok(($row['status'] ?? '') === 'paid', 'ledger row marked paid after successful credit');

// idempotent/rerun: no double credit because status is now paid
$res2 = $mgr->creditWallets($batch);
$bal2 = $db->fetchOne("SELECT points_balance FROM wallet_points WHERE user_id=? LIMIT 1", [$uid]);
ok(((float)($bal2['points_balance'] ?? -1)) === 1500.00, 'no double credit on rerun (ledger already paid)');

// cleanup
$pdo->prepare("DELETE FROM wallet_transactions WHERE user_id=?")->execute([$uid]);
$pdo->prepare("DELETE FROM mlm_commission_ledger WHERE id=?")->execute([$ledgerId]);
$pdo->prepare("DELETE FROM wallet_points WHERE user_id=?")->execute([$uid]);
$pdo->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
echo "CLEANUP: removed tagged commission/wallet/user rows\n";
echo ($fails?"FAILURES=$fails\n":"COMMISSION WALLET E2E PASS\n");
exit($fails?1:0);
