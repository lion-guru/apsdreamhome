<?php
declare(strict_types=1);
if (php_sapi_name() !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }
require_once __DIR__ . '/../config/bootstrap.php';

$keep = in_array('--keep', $argv, true);
$db = \App\Core\Database\Database::getInstance();
$pdo = $db->getConnection();
$tag = '[T][E2E]';
$now = date('Y-m-d H:i:s');
$today = date('Y-m-d');
function ok($cond, $msg) { echo ($cond ? 'PASS: ' : 'FAIL: ') . $msg . "\n"; global $fails; if(!$cond) $fails++; }
$fails = 0;

try {
    $pdo->beginTransaction();
    $insU = $pdo->prepare("INSERT INTO users (tenant_id,name,email,phone,role,status,password,created_at,updated_at) VALUES (1,?,?,?,?, 'active','x',?,?)");
    $insU->execute([$tag.' Alpha Associate', 't.alpha@t.aps.test', '9000000091', 'associate', $now,$now]);
    $alpha = (int)$pdo->lastInsertId();
    $insU->execute([$tag.' Cust One', 't.cust1@t.aps.test', '9000000092', 'customer', $now,$now]);
    $cust = (int)$pdo->lastInsertId();

    $insW = $pdo->prepare("INSERT INTO wallet_points (tenant_id,user_id,points_balance,total_earned,total_used,status,created_at,updated_at) VALUES (1,?,0,0,0,'active',?,?)");
    $insW->execute([$alpha,$now,$now]);
    $insW->execute([$cust,$now,$now]);

    $pdo->prepare("INSERT INTO site_visits (tenant_id,colony_id,user_id,assigned_to,visitor_name,visitor_phone,visit_date,visit_time,status,completed_at,created_at)
        VALUES (1,1,?,?,?,?,?,?,'completed',?,?)")
        ->execute([$cust,$alpha,'T Cust One','9000000092',$today,'10:00:00',$now,$now]);
    $companyVisit = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO site_visits (tenant_id,property_id,user_id,assigned_to,visitor_name,visitor_phone,visit_date,visit_time,status,completed_at,created_at)
        VALUES (1,999999,?,?,?,?,?,?,'completed',?,?)")
        ->execute([$cust,$alpha,'T Cust One','9000000092',$today,'11:00:00',$now,$now]);
    $marketVisit = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO bookings (tenant_id,user_id,associate_id,channel,status,booking_date,created_at,updated_at)
        VALUES (1,?,?, 'associate','confirmed',?,?,?)")
        ->execute([$cust,$alpha,$today,$now,$now]);
    $bookingId = (int)$pdo->lastInsertId();

    $pdo->commit();
    echo "SEEDED alpha=$alpha cust=$cust companyVisit=$companyVisit marketVisit=$marketVisit booking=$bookingId\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "SEED FAIL: " . $e->getMessage() . "\n";
    exit(1);
}

$spot = new \App\Services\SpotBonusService();
$r1 = $spot->maybeAwardSpotBonus($bookingId, $cust, $alpha, 'T-E2E-1');
ok(!empty($r1['awarded']), 'spot bonus awarded for completed COMPANY visit within 48h');
ok(((float)($r1['amount'] ?? 0)) === 5000.0, 'spot bonus amount is 5000.0');
ok(((int)($r1['visit_id'] ?? 0)) === $companyVisit, 'spot bonus matched the company visit (not marketplace)');

$r2 = $spot->maybeAwardSpotBonus($bookingId, $cust, $alpha, 'T-E2E-1');
ok(empty($r2['awarded']) && (($r2['reason'] ?? '') === 'already awarded'), 'spot bonus is idempotent (no double credit)');

$bal = $db->fetchOne("SELECT points_balance FROM wallet_points WHERE user_id=? LIMIT 1", [$alpha]);
ok(((float)($bal['points_balance'] ?? -1)) === 5000.0, 'alpha wallet_points balance is 5000 after one bonus');

$pdo->prepare("INSERT INTO users (tenant_id,name,email,phone,role,status,password,created_at,updated_at) VALUES (1,?,?,?,?, 'active','x',?,?)")
    ->execute([$tag.' Cust Two', 't.cust2@t.aps.test', '9000000093', 'customer', $now,$now]);
$cust2 = (int)$pdo->lastInsertId();
$pdo->prepare("INSERT INTO wallet_points (tenant_id,user_id,points_balance,total_earned,total_used,status,created_at,updated_at) VALUES (1,?,0,0,0,'active',?,?)")->execute([$cust2,$now,$now]);
$pdo->prepare("INSERT INTO site_visits (tenant_id,property_id,user_id,assigned_to,visitor_name,visitor_phone,visit_date,visit_time,status,completed_at,created_at)
    VALUES (1,999998,?,?,?,?,?,?,'completed',?,?)")
    ->execute([$cust2,$alpha,'T Cust Two','9000000093',$today,'12:00:00',$now,$now]);
$marketVisit2 = (int)$pdo->lastInsertId();
$pdo->prepare("INSERT INTO bookings (tenant_id,user_id,associate_id,channel,status,booking_date,created_at,updated_at)
    VALUES (1,?,?, 'associate','confirmed',?,?,?)")
    ->execute([$cust2,$alpha,$today,$now,$now]);
$booking2 = (int)$pdo->lastInsertId();
$r3 = $spot->maybeAwardSpotBonus($booking2, $cust2, $alpha, 'T-E2E-2');
ok(empty($r3['awarded']), 'spot bonus NOT awarded for marketplace-only visit (company-only rule)');

$salary = new \App\Services\MLM\LeadershipSalaryService();
$summary = $salary->getMonthlyActivitySummary($alpha);
ok(((int)($summary['site_visits'] ?? -1)) === 1, 'salary maintenance counts 1 company visit (marketplace visit excluded)');

$db2 = \App\Core\Database\Database::getInstance()->getConnection();
$rows = $db2->query("SELECT sv.associate_id, COUNT(*) AS visits FROM (
    SELECT COALESCE(assigned_to, agent_id) AS associate_id FROM site_visits
    WHERE status = 'completed' AND (colony_id IS NOT NULL OR plot_id IS NOT NULL)
      AND COALESCE(assigned_to, agent_id) IS NOT NULL
      AND COALESCE(completed_at, visit_date, created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
 ) sv GROUP BY sv.associate_id")->fetchAll(PDO::FETCH_ASSOC) ?: [];
$alphaVisits = 0; foreach ($rows as $r) if ((int)$r['associate_id'] === $alpha) $alphaVisits = (int)$r['visits'];
ok($alphaVisits === 1, 'leaderboard query counts 1 company visit for alpha');

if (!$keep) {
    $pdo->prepare("DELETE FROM wallet_transactions WHERE user_id IN (?,?,?)")->execute([$alpha,$cust,$cust2]);
    $pdo->prepare("DELETE FROM bookings WHERE id IN (?,?)")->execute([$bookingId,$booking2]);
    $pdo->prepare("DELETE FROM site_visits WHERE id IN (?,?,?)")->execute([$companyVisit,$marketVisit,$marketVisit2]);
    $pdo->prepare("DELETE FROM wallet_points WHERE user_id IN (?,?,?)")->execute([$alpha,$cust,$cust2]);
    $pdo->prepare("DELETE FROM users WHERE id IN (?,?,?)")->execute([$alpha,$cust,$cust2]);
    echo "CLEANUP: removed tagged test rows\n";
} else {
    echo "KEEP: test rows left in DB\n";
}

echo ($fails ? "E2E FAILURES=$fails\n" : "E2E ALL PASS\n");
exit($fails ? 1 : 0);
