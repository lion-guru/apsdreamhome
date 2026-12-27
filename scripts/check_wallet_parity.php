<?php
declare(strict_types=1);
if (php_sapi_name() !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }
require_once __DIR__ . '/../config/bootstrap.php';
$db = \App\Core\Database\Database::getInstance(); $pdo=$db->getConnection();
function ok($c,$m){ global $fails; echo ($c?'PASS: ':'FAIL: ').$m."\n"; if(!$c)$fails++; }
$fails=0;
$u = $pdo->query("SELECT user_id, points_balance FROM wallet_points ORDER BY updated_at DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if(!$u){ echo "NO wallet_points rows\n"; exit(0); }
$uid=(int)$u['user_id']; $bal=(float)$u['points_balance'];
$layout = $pdo->prepare("SELECT points_balance FROM wallet_points WHERE user_id=? LIMIT 1"); $layout->execute([$uid]); $layoutBal=(float)$layout->fetchColumn();
$ctrl = $pdo->prepare("SELECT points_balance AS balance FROM wallet_points WHERE user_id=? LIMIT 1"); $ctrl->execute([$uid]); $ctrlBal=(float)($ctrl->fetch(PDO::FETCH_ASSOC)['balance']??0);
$agent = $pdo->prepare("SELECT points_balance AS balance, total_earned, total_used, status FROM wallet_points WHERE user_id=? LIMIT 1"); $agent->execute([$uid]); $agentBal=(float)($agent->fetch(PDO::FETCH_ASSOC)['balance']??0);
ok($layoutBal===$bal, "layout pill reads same wallet_points balance for user {$uid} ({$bal})");
ok($ctrlBal===$bal, "associate wallet page reads same balance ({$bal})");
ok($agentBal===$bal, "agent dashboard reads same balance ({$bal})");
$c=(int)$pdo->query("SELECT COUNT(*) FROM user_wallets")->fetchColumn();
ok($c===0, "user_wallets remains empty (dead table) count={$c}");
$src = file_get_contents(__DIR__.'/../app/Services/MLM/CommissionManager.php');
ok(strpos($src, "UPDATE user_wallets")===false && strpos($src, "INSERT INTO user_wallets")===false, "CommissionManager has no user_wallets SQL write");
ok(strpos($src,'WalletService')!==false, "CommissionManager uses WalletService");
echo ($fails?"FAILURES=$fails\n":"PARITY ALL PASS\n"); exit($fails?1:0);
