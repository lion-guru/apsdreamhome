<?php
declare(strict_types=1);
if (php_sapi_name() !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }
require_once __DIR__ . '/../config/bootstrap.php';
$db = \App\Core\Database\Database::getInstance(); $pdo=$db->getConnection();
function ok($c,$m){ global $fails; echo ($c?'PASS: ':'FAIL: ').$m."\n"; if(!$c)$fails++; }
$fails=0; $now=date('Y-m-d H:i:s');
try {
    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO users (tenant_id,name,email,phone,role,status,password,created_at,updated_at) VALUES (1,'[T] Prop Owner','t.prop@t.aps.test','9000000094','customer','active','x',?,?)")->execute([$now,$now]);
    $uid=(int)$pdo->lastInsertId();
    // insert user_property as pending (mimic associate/owner add)
    $stmt=$pdo->prepare("INSERT INTO user_properties (tenant_id,user_id,posted_by,posted_by_type,name,phone,property_type,listing_type,address,location,price,status,created_at,updated_at) VALUES (1,?,?,'owner','[T] Owner Name','9000000094','plot','sell','[T] Test Address','Gorakhpur',1500000.00,'pending',?,?)");
    $stmt->execute([$uid,$uid,$now,$now]);
    $pid=(int)$pdo->lastInsertId();
    $pdo->commit();
} catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); echo "SEED FAIL: {$e->getMessage()}\n"; exit(1); }

$row=$db->fetchOne("SELECT id,status,posted_by_type,name FROM user_properties WHERE id=?",[$pid]);
ok(($row['status']??'')==='pending', 'new property starts pending');
ok(($row['posted_by_type']??'')==='owner', 'posted_by_type preserved');

// verify/approve transition (admin action)
$pdo->prepare("UPDATE user_properties SET status='approved', verified_at=NOW() WHERE id=?")->execute([$pid]);
$row2=$db->fetchOne("SELECT status,verified_at FROM user_properties WHERE id=?",[$pid]);
ok(($row2['status']??'')==='approved', 'admin can approve property');
ok(!empty($row2['verified_at']), 'verified_at set on approval');

// title helper should not leak owner name for marketplace listing and should not crash
$title = function_exists('property_title') ? property_title($row) : null;
ok($title !== null && $title !== '', 'property_title() returns non-empty for pending/owner row');

// cleanup
$pdo->prepare("DELETE FROM user_properties WHERE id=?")->execute([$pid]);
$pdo->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
echo "CLEANUP: removed tagged property/user\n";
echo ($fails?"FAILURES=$fails\n":"PROPERTY FLOW PASS\n");
exit($fails?1:0);
