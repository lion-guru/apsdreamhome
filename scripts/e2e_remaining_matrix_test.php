<?php
declare(strict_types=1);
if (php_sapi_name() !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }
require_once __DIR__ . '/../config/bootstrap.php';
$db = \App\Core\Database\Database::getInstance(); $pdo=$db->getConnection();
function ok($c,$m){ global $fails; echo ($c?'PASS: ':'FAIL: ').$m."\n"; if(!$c)$fails++; }
$fails=0; $now=date('Y-m-d H:i:s'); $tag='[T] E2E2 ';
$cleanup=[];
try {
    // Rank ladder progression smoke
    $pdo->prepare("INSERT INTO users (tenant_id,name,email,phone,role,status,password,created_at,updated_at) VALUES (1,?, ?, '9000000096','associate','active','x',?,?)")
        ->execute([$tag.'RankUser','t.rank@t.aps.test',$now,$now]);
    $uid=(int)$pdo->lastInsertId(); $cleanup['user']=$uid;
    $engine = new \App\Services\MLM\MLMCommissionEngine($pdo);
    $before = $engine->getAssociateRank($uid); // may be null
    $promoted = $engine->applyRankPromotion($uid, 1);
    $after = $engine->getAssociateRank($uid);
    ok(is_bool($promoted), 'applyRankPromotion returns bool (no crash)');
    ok(is_array($after) || $after===null, 'getAssociateRank returns array|null after promotion attempt');
    $hist = $engine->getRankHistory($uid);
    ok(is_array($hist), 'getRankHistory returns array');

    // Cash collection + verify flow smoke (receipt/collection workflow)
    $svc = new \App\Services\Accounting\CollectionService();
    $resC = $svc->recordCollection([
        'collector_id'=>1,'plot_booking_id'=>null,
        'amount'=>1234.56,'payment_mode'=>'cash','reference_number'=>'T-E2E2','collection_date'=>date('Y-m-d'),
        'remarks'=>$tag.'cash collection','status'=>'pending'
    ]);
    $cid = (int)($resC['collection_id'] ?? 0);
    ok(!empty($resC['success']) && $cid>0, 'recordCollection created row');
    $row = $svc->getCollectionById($cid);
    ok(($row && (float)($row['amount'] ?? 0)===1234.56), 'collection amount persisted');
    $verify = $svc->verifyCollection($cid, 1);
    ok($verify===true, 'verifyCollection returns true');
    $row2 = $svc->getCollectionById($cid);
    ok(($row2['status'] ?? '') === 'verified', 'collection status verified (receipt/collection workflow)');
    $cleanup['collection']=$cid;

    // Commission cap config visibility (no mutation)
    $plan = $engine->getActivePlanSnapshot();
    $cap = $plan['global_cap_pct'] ?? null;
    ok($cap === null || is_numeric($cap), 'active plan global_cap_pct readable (or null if no plan)');
    echo "INFO: global_cap_pct=" . var_export($cap,true) . "\n";
    // Cap enforcement is in code: when totalPct > maxCapPct, scale = maxCapPct/totalPct (see MLMCommissionEngine::calculateBookingCommission)
    // We verify the configured value is sane (<=100 and >0 when set).
    if ($cap !== null && is_numeric($cap)) {
        ok((float)$cap > 0 && (float)$cap <= 100, 'global_cap_pct is within sane range (0,100]');
    }

} catch(Throwable $e) {
    echo "ERROR: ".$e->getMessage()."\n";
    $fails++;
} finally {
    try { if(!empty($cleanup['collection'])) $pdo->prepare("DELETE FROM cash_collections WHERE id=?")->execute([$cleanup['collection']]); } catch(Throwable $e) { echo "CLEANUP WARN collection: {$e->getMessage()}\n"; }
    try {
        if(!empty($cleanup['user'])) {
            $pdo->prepare("DELETE FROM mlm_rank_history WHERE associate_id=?")->execute([$cleanup['user']]);
            $pdo->prepare("DELETE FROM mlm_commission_ledger WHERE beneficiary_user_id=? OR source_user_id=?")->execute([$cleanup['user'],$cleanup['user']]);
            $pdo->prepare("DELETE FROM wallet_transactions WHERE user_id=?")->execute([$cleanup['user']]);
            $pdo->prepare("DELETE FROM wallet_points WHERE user_id=?")->execute([$cleanup['user']]);
            $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$cleanup['user']]);
        }
    } catch(Throwable $e) { echo "CLEANUP WARN user: {$e->getMessage()}\n"; }
    echo "CLEANUP: done\n";
}
echo ($fails?"FAILURES=$fails\n":"E2E2 PASS\n");
exit($fails?1:0);

