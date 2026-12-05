<?php
/**
 * ERP Daily Digest Cron
 * Yesterday's summary per tenant: collections, payments, new leads,
 * overdue EMI, bounced cheques, pending payouts/leaves.
 *
 * Dry-run by default (prints only). Pass --live to send ONE email to the
 * address in service_configs (group 'erp', key 'digest_email'); if that
 * config is empty the live run is a no-op with an honest skip message.
 * Sends nothing to customers. Read-only queries otherwise.
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

require_once __DIR__ . '/../config/bootstrap.php';

use App\Core\Database\Database;

$live = in_array('--live', $argv ?? [], true);
$pdo = Database::getInstance()->getConnection();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$grace = 5;
try {
    $gvRaw = $pdo->query("SELECT config_value FROM service_configs WHERE group_name='erp' AND config_key='emi_grace_days' LIMIT 1")->fetchColumn();
    if ($gvRaw !== false && $gvRaw !== null && $gvRaw !== '') {
        $gv = (int)$gvRaw;
        if ($gv >= 0 && $gv <= 30) $grace = $gv;
    }
} catch (\Throwable $e) {
}

$rs = fn($v) => 'Rs.' . number_format((float)$v, 0);

$tenants = [];
try {
    $tenants = $pdo->query("SELECT id, name FROM tenants ORDER BY id")->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (\Throwable $e) {
}
if (!$tenants) $tenants = [['id' => 1, 'name' => 'APS Dream Home']];

$lines = [];
$lines[] = 'APS Dream Home — ERP Daily Digest (' . date('d M Y') . ')';
$lines[] = 'Yesterday vs pending items, per tenant:';
$lines[] = '';

foreach ($tenants as $t) {
    $tid = (int)($t['id'] ?? 1);
    $name = (string)($t['name'] ?? ('Tenant #' . $tid));
    $ts = ' AND tenant_id = ' . $tid;
    $q = function (string $sql) use ($pdo) {
        try {
            return $pdo->query($sql)->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    };
    $yIn = (float)$q("SELECT COALESCE(SUM(amount),0) FROM daily_cash_book WHERE transaction_date = DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND transaction_type='receipt'{$ts}");
    $yOut = (float)$q("SELECT COALESCE(SUM(amount),0) FROM daily_cash_book WHERE transaction_date = DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND transaction_type='payment'{$ts}");
    $newLeads = (int)$q("SELECT COUNT(*) FROM leads WHERE deleted_at IS NULL AND DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY){$ts}");
    $overdueCount = (int)$q("SELECT COUNT(*) FROM booking_payment_schedules WHERE status IN ('overdue','pending') AND due_date < DATE_SUB(CURDATE(), INTERVAL {$grace} DAY){$ts}");
    $overdueAmount = (float)$q("SELECT COALESCE(SUM(amount),0) FROM booking_payment_schedules WHERE status IN ('overdue','pending') AND due_date < DATE_SUB(CURDATE(), INTERVAL {$grace} DAY){$ts}");
    $bounced = (int)$q("SELECT COUNT(*) FROM cheque_register WHERE status='bounced'{$ts}");
    $payouts = (int)$q("SELECT COUNT(*) FROM mlm_payouts WHERE status='pending'{$ts}");
    $leaves = (int)$q("SELECT COUNT(*) FROM employee_leave_requests WHERE status='pending'{$ts}");

    $lines[] = "## {$name} (Tenant #{$tid})";
    $lines[] = 'Yesterday collections: ' . $rs($yIn) . ' | payments: ' . $rs($yOut) . ' | net: ' . $rs($yIn - $yOut);
    $lines[] = "New leads yesterday: {$newLeads}";
    $lines[] = "Overdue EMI (+{$grace}d grace): {$overdueCount} installments, {$rs($overdueAmount)}";
    $lines[] = "Bounced cheques: {$bounced} | Pending MLM payouts: {$payouts} | Pending leaves: {$leaves}";
    $lines[] = '';
}

$digest = implode("\n", $lines);
echo $digest . "\n";

if (!$live) {
    echo "[DRY-RUN] No email sent. Pass --live to send to service_configs erp.digest_email.\n";
    exit(0);
}

$to = '';
try {
    $to = trim((string)$pdo->query("SELECT config_value FROM service_configs WHERE group_name='erp' AND config_key='digest_email' LIMIT 1")->fetchColumn());
} catch (\Throwable $e) {
}
if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
    echo "[SKIP] Live run requested but erp.digest_email is not configured in service_configs — nothing sent.\n";
    exit(0);
}

try {
    $svc = new \App\Services\Communication\EmailService();
    $html = '<pre>' . htmlspecialchars($digest, ENT_QUOTES, 'UTF-8') . '</pre>';
    $res = $svc->send($to, 'ERP Daily Digest — ' . date('d M Y'), $html, $digest);
    echo '[LIVE] EmailService::send returned: ' . (is_bool($res) ? ($res ? 'true' : 'false') : json_encode($res)) . "\n";
} catch (\Throwable $e) {
    echo '[FAIL] ' . $e->getMessage() . "\n";
    exit(1);
}
