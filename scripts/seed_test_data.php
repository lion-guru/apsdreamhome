<?php
/**
 * Seed tagged [T] test data for associate E2E (no money movement).
 * DRY RUN by default. Apply: php scripts/seed_test_data.php --apply --confirm=SEED
 * Cleanup:       php scripts/cleanup_test_data.php --apply --confirm=CLEANUP
 */
declare(strict_types=1);
if (php_sapi_name() !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }
require_once __DIR__ . '/../config/bootstrap.php';
$apply = in_array('--apply', $argv, true);
$confirm = ''; foreach ($argv as $a) { if (str_starts_with($a,'--confirm=')) $confirm = substr($a,10); }
if ($apply && $confirm !== 'SEED') { fwrite(STDERR, "Refusing --apply without --confirm=SEED\n"); exit(2); }
$db = \App\Core\Database\Database::getInstance(); $pdo=$db->getConnection(); $now=date('Y-m-d H:i:s'); $today=date('Y-m-d');

$plan = [
  'users' => [
    ['[T] Alpha Associate','t.alpha@t.aps.test','9000000091','associate'],
    ['[T] Beta Associate','t.beta@t.aps.test','9000000096','associate'],
    ['[T] Gamma Associate','t.gamma@t.aps.test','9000000097','associate'],
    ['[T] Cust One','t.cust1@t.aps.test','9000000092','customer'],
    ['[T] Cust Two','t.cust2@t.aps.test','9000000093','customer'],
    ['[T] Cust Three','t.cust3@t.aps.test','9000000098','customer'],
  ],
  'leads' => 6,
  'visits' => ['completed company <48h (Alpha+Cust1)', 'scheduled company (Beta+Cust2)', 'completed old company (Gamma+Cust3)', 'completed marketplace-only (Alpha+Cust2)'],
  'properties' => 1,
];
echo "SEED PLAN (tagged [T], no money movement)\n"; print_r($plan);
if (!$apply) { echo "DRY RUN - no changes. Re-run with --apply --confirm=SEED\n"; exit(0); }

// idempotent: skip if already seeded
$exists = $pdo->query("SELECT COUNT(*) FROM users WHERE email='t.alpha@t.aps.test'")->fetchColumn();
if ((int)$exists > 0) { echo "ALREADY SEEDED (t.alpha@t.aps.test exists). Run cleanup first.\n"; exit(0); }

$pdo->beginTransaction();
try {
    $ids = [];
    $insU = $pdo->prepare("INSERT INTO users (tenant_id,name,email,phone,role,status,password,created_at,updated_at) VALUES (1,?,?,?,?, 'active','x',?,?)");
    foreach ($plan['users'] as [$name,$email,$phone,$role]) { $insU->execute([$name,$email,$phone,$role,$now,$now]); $ids[$email]=(int)$pdo->lastInsertId(); }
    $alpha=$ids['t.alpha@t.aps.test']; $beta=$ids['t.beta@t.aps.test']; $gamma=$ids['t.gamma@t.aps.test'];
    $cust1=$ids['t.cust1@t.aps.test']; $cust2=$ids['t.cust2@t.aps.test']; $cust3=$ids['t.cust3@t.aps.test'];

    $insW = $pdo->prepare("INSERT INTO wallet_points (tenant_id,user_id,points_balance,total_earned,total_used,status,created_at,updated_at) VALUES (1,?,0,0,0,'active',?,?)");
    foreach ([$alpha,$beta,$gamma,$cust1,$cust2,$cust3] as $uid) { $insW->execute([$uid,$now,$now]); }

    $insL = $pdo->prepare("INSERT INTO leads (tenant_id,name,phone,email,status,source,assigned_to,created_at,updated_at) VALUES (1,?,?,?,'new','[T] seed',?,?,?)");
    $leadRows = [
        ['[T] Lead 1','9000000081','t.lead1@t.aps.test',$alpha], ['[T] Lead 2','9000000082','t.lead2@t.aps.test',$alpha],
        ['[T] Lead 3','9000000083','t.lead3@t.aps.test',$beta],  ['[T] Lead 4','9000000084','t.lead4@t.aps.test',$beta],
        ['[T] Lead 5','9000000085','t.lead5@t.aps.test',$gamma],['[T] Lead 6','9000000086','t.lead6@t.aps.test',$gamma],
    ];
    foreach ($leadRows as $lr) { $insL->execute([$lr[0],$lr[1],$lr[2],$lr[3],$now,$now]); }

    $insV = $pdo->prepare("INSERT INTO site_visits (tenant_id,colony_id,property_id,user_id,assigned_to,visitor_name,visitor_phone,visit_date,visit_time,status,completed_at,created_at) VALUES (1,?,?,?,?,?,?,?,?,?,?,?)");
    // company completed <48h (qualifying)
    $insV->execute([1,null,$cust1,$alpha,'[T] Cust One','9000000092',$today,'10:00:00','completed',$now,$now]);
    // company scheduled
    $insV->execute([1,null,$cust2,$beta,'[T] Cust Two','9000000093',$today,'11:00:00','scheduled',null,$now]);
    // company completed old
    $old=date('Y-m-d H:i:s', strtotime('-10 days')); $oldd=date('Y-m-d', strtotime('-10 days'));
    $insV->execute([1,null,$cust3,$gamma,'[T] Cust Three','9000000098',$oldd,'12:00:00','completed',$old,$old]);
    // marketplace-only completed (must NOT count for company salary/bonus)
    $insV->execute([null,999999,$cust2,$alpha,'[T] Cust Two','9000000093',$today,'13:00:00','completed',$now,$now]);

    $pdo->prepare("INSERT INTO user_properties (tenant_id,user_id,posted_by,posted_by_type,name,phone,property_type,listing_type,address,location,price,status,created_at,updated_at) VALUES (1,?,?,'owner','[T] Owner Name','9000000094','plot','sell','[T] Test Address','Gorakhpur',1500000.00,'pending',?,?)")
        ->execute([$cust1,$cust1,$now,$now]);

    $pdo->commit();
    echo "SEEDED users=" . count($ids) . " leads=6 visits=4 properties=1 (tagged [T])\n";
    echo "Alpha=$alpha Beta=$beta Gamma=$gamma Cust1=$cust1 Cust2=$cust2 Cust3=$cust3\n";
    echo "Cleanup: php scripts/cleanup_test_data.php --apply --confirm=CLEANUP\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "SEED FAIL: " . $e->getMessage() . "\n"; exit(1);
}
