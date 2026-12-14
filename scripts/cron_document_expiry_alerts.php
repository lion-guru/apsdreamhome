<?php
/**
 * cron_document_expiry_alerts.php — nightly expiry alerts (runner task 60).
 *
 * Mirrors DocumentExpiryController's read-only buckets exactly:
 * legal documents (effective expiry = COALESCE(expires_at, expiry_date),
 * status='active') and insurance policies (end_date), expired + next 7
 * days. One advisory in-app notification per day to super_admin/admin
 * users, only when something is expired or due within 7 days; deduped
 * per day by identical message. Read-only scan — renewals are actioned
 * in their own modules; this cron only alerts.
 *
 * Dry-run by default (runner forwards --dry-run unless the runner gets
 * --live, which forwards --live): prints who WOULD be alerted, writes
 * nothing. Live recipients mirror cron_sentiment_alerts.php.
 *
 * Usage: php scripts/cron_document_expiry_alerts.php [--dry-run|--live] [--tenant=1]
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

require_once dirname(__DIR__) . '/config/bootstrap_cli.php';

use App\Core\Database\Database;

$live = in_array('--live', $argv ?? [], true) || in_array('--execute', $argv ?? [], true);
$dryRun = !$live;
$tenantId = 1;
foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--tenant=(\d+)$/', $arg, $m)) {
        $tenantId = max(1, (int)$m[1]);
    }
}

$db = Database::getInstance();

if (class_exists('\App\Core\Middleware\TenantContext')) {
    try {
        \App\Core\Middleware\TenantContext::setById($tenantId, $db->getConnection());
    } catch (\Throwable $e) {
        error_log('cron_document_expiry_alerts TenantContext: ' . $e->getMessage());
    }
}

// Same tenant scoping as DocumentExpiryController::index().
$ldTidSql = $tenantId > 1 ? ' AND ld.tenant_id = ?' : '';
$ldTidParams = $tenantId > 1 ? [$tenantId] : [];
$pTidSql = $tenantId > 1 ? ' AND p.tenant_id = ?' : '';
$pTidParams = $tenantId > 1 ? [$tenantId] : [];

$legalExpired = [];
$legalNext7 = [];
try {
    $rows = $db->fetchAll(
        "SELECT ld.id, ld.title,
                DATE(COALESCE(ld.expires_at, ld.expiry_date)) AS effective_expiry,
                DATEDIFF(DATE(COALESCE(ld.expires_at, ld.expiry_date)), CURDATE()) AS days_left
         FROM legal_documents ld
         WHERE ld.status = 'active'
           AND ld.deleted_at IS NULL
           AND COALESCE(ld.expires_at, ld.expiry_date) IS NOT NULL
           AND DATE(COALESCE(ld.expires_at, ld.expiry_date)) <= DATE_ADD(CURDATE(), INTERVAL 7 DAY){$ldTidSql}
         ORDER BY effective_expiry ASC
         LIMIT 50",
        $ldTidParams
    ) ?: [];
    foreach ($rows as $r) {
        if ((int)$r['days_left'] < 0) {
            $legalExpired[] = $r;
        } else {
            $legalNext7[] = $r;
        }
    }
} catch (\Throwable $e) {
    echo 'document expiry alerts (FAIL legal): ' . $e->getMessage() . PHP_EOL;
    exit(1);
}

$insExpired = [];
$insNext7 = [];
try {
    $rows = $db->fetchAll(
        "SELECT p.id, p.policy_number, p.end_date AS effective_expiry,
                DATEDIFF(p.end_date, CURDATE()) AS days_left,
                pl.plan_name, u.name AS customer_name
         FROM insurance_policies p
         JOIN insurance_plans pl ON pl.id = p.plan_id
         LEFT JOIN users u ON u.id = p.user_id
         WHERE p.end_date IS NOT NULL
           AND p.end_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY){$pTidSql}
         ORDER BY p.end_date ASC
         LIMIT 50",
        $pTidParams
    ) ?: [];
    foreach ($rows as $r) {
        if ((int)$r['days_left'] < 0) {
            $insExpired[] = $r;
        } else {
            $insNext7[] = $r;
        }
    }
} catch (\Throwable $e) {
    error_log('cron_document_expiry_alerts insurance: ' . $e->getMessage());
}

$total = count($legalExpired) + count($legalNext7) + count($insExpired) + count($insNext7);

$names = static function (array $rows, callable $label): string {
    $out = [];
    foreach (array_slice($rows, 0, 3) as $r) {
        $out[] = $label($r);
    }
    return implode(', ', $out);
};

$parts = [];
if ($legalExpired || $legalNext7) {
    $parts[] = 'Legal expired: ' . count($legalExpired) . ' ('
        . $names($legalExpired, static fn ($r) => ($r['title'] ?? 'doc #' . $r['id']) . ' (' . ($r['effective_expiry'] ?? '') . ')')
        . '), next 7d: ' . count($legalNext7) . ' ('
        . $names($legalNext7, static fn ($r) => ($r['title'] ?? 'doc #' . $r['id']) . ' (' . ($r['effective_expiry'] ?? '') . ')') . ')';
}
if ($insExpired || $insNext7) {
    $parts[] = 'Insurance expired: ' . count($insExpired) . ' ('
        . $names($insExpired, static fn ($r) => ($r['plan_name'] ?? 'policy') . ' ' . ($r['policy_number'] ?? '') . ' (' . ($r['effective_expiry'] ?? '') . ')')
        . '), next 7d: ' . count($insNext7) . ' ('
        . $names($insNext7, static fn ($r) => ($r['plan_name'] ?? 'policy') . ' ' . ($r['policy_number'] ?? '') . ' (' . ($r['effective_expiry'] ?? '') . ')') . ')';
}

if ($total === 0) {
    echo 'document expiry alerts (' . ($dryRun ? 'dry-run' : 'live') . '): no expired/next-7d items — no notification.' . PHP_EOL;
    exit(0);
}

$message = 'Document Expiry (' . date('d-M-Y') . '): ' . implode('. ', $parts) . '. Details: Document Expiry Watch.';
$url = '/admin/document-expiry';
$title = 'Document Expiry Alerts';

if ($dryRun) {
    echo 'document expiry alerts (dry-run): would alert admins: ' . $message . PHP_EOL;
    echo "dry-run: no notifications written (pass --live to alert admins)\n";
    exit(0);
}

// Live: mirror cron_sentiment_alerts.php recipients + dedupe.
$admins = [];
try {
    $admins = $db->fetchAll(
        "SELECT id FROM users WHERE role IN ('super_admin','admin') AND deleted_at IS NULL ORDER BY id ASC LIMIT 20"
    ) ?: [];
} catch (\Throwable $e) {
    error_log('cron_document_expiry_alerts admins: ' . $e->getMessage());
}

if (!$admins) {
    echo 'document expiry alerts (live): no admin recipients found — skipped. Message: ' . $message . PHP_EOL;
    exit(0);
}

$todayStart = date('Y-m-d 00:00:00');
$alreadyToday = 0;
try {
    $existing = $db->fetchOne(
        "SELECT COUNT(*) AS c FROM notifications WHERE type = 'system' AND title = ? AND message = ? AND created_at >= ?",
        [$title, $message, $todayStart]
    );
    $alreadyToday = (int)($existing['c'] ?? 0);
} catch (\Throwable $e) {
    error_log('cron_document_expiry_alerts dedupe: ' . $e->getMessage());
}
if ($alreadyToday > 0) {
    echo 'document expiry alerts (live): skipped (already sent today): ' . $message . PHP_EOL;
    exit(0);
}

$notif = new \App\Services\NotificationService($db);
$sent = 0;
foreach ($admins as $admin) {
    if ($notif->notify('system', $message, (int)$admin['id'], $url, $title)) {
        $sent++;
    }
}

echo 'document expiry alerts (live): notified ' . $sent . ' admin(s): ' . $message . PHP_EOL;
exit($sent > 0 ? 0 : 1);
