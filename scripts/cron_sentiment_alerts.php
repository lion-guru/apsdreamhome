<?php
/**
 * cron_sentiment_alerts.php — nightly sentiment-radar alerts (runner task 56).
 *
 * Reuses the EXACT disclosed wordlists + scoring from
 * App\Http\Controllers\Admin\SentimentController (NEGATIVE_WORDS /
 * POSITIVE_WORDS consts and scoreText()) — copied below verbatim, keep
 * them in sync with that controller. Rule-based keyword hits only; NOT
 * NLP. A lead whose latest 3+ consecutive lead_activities score negative
 * (trailing streak, counting back from the newest activity — the same
 * streak SentimentController computes) gets ONE in-app admin notification
 * per day max.
 *
 * Dry-run by default (runner forwards --dry-run unless the runner gets
 * --live, which forwards --live): prints who WOULD be alerted, writes
 * nothing. Live mode mirrors generate_executive_brief.php exactly:
 * NotificationService::notify('system', $message, $adminId, $url, $title)
 * to users with role super_admin/admin.
 *
 * Usage: php scripts/cron_sentiment_alerts.php [--dry-run|--live] [--tenant=1] [--limit=5000]
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

require_once dirname(__DIR__) . '/config/bootstrap_cli.php';

use App\Core\Database\Database;

// --- Copied verbatim from App\Http\Controllers\Admin\SentimentController ---
const NEGATIVE_WORDS = [
    'angry', 'furious', 'frustrated', 'annoyed', 'upset', 'disappointed', 'unhappy',
    'complaint', 'complain', 'refund', 'fraud', 'cheat', 'cheating', 'liar', 'lies',
    'worst', 'terrible', 'horrible', 'useless', 'waste', 'delay', 'delayed', 'late',
    'dissatisfied', 'problem', 'trouble', 'harass', 'police', 'court',
    'bekar', 'dhokha', 'dhokebaz', 'pareshan', 'gussa', 'shikayat', 'jhooth',
    'bakwaas', 'faltu', 'badtameez',
];
const POSITIVE_WORDS = [
    'happy', 'glad', 'satisfied', 'excellent', 'great', 'perfect', 'wonderful',
    'amazing', 'best', 'thank', 'thanks', 'grateful', 'helpful', 'supportive',
    'impressive', 'quick', 'fast',
    'accha', 'achha', 'badhiya', 'khush', 'dhanyavaad', 'shukriya', 'sahi',
    'zabardast', 'bharosa',
];

function scoreText(string $text): int
{
    $lower = strtolower($text);
    $score = 0;
    foreach (NEGATIVE_WORDS as $word) {
        if (preg_match('/\b' . preg_quote($word, '/') . '\b/', $lower) === 1) {
            $score--;
        }
    }
    foreach (POSITIVE_WORDS as $word) {
        if (preg_match('/\b' . preg_quote($word, '/') . '\b/', $lower) === 1) {
            $score++;
        }
    }
    return $score;
}
// --- End of copied block ---

$live = in_array('--live', $argv ?? [], true) || in_array('--execute', $argv ?? [], true);
$dryRun = !$live;
$tenantId = 1;
$activitiesLimit = 5000;
foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--tenant=(\d+)$/', $arg, $m)) {
        $tenantId = max(1, (int) $m[1]);
    }
    if (str_starts_with($arg, '--limit=')) {
        $activitiesLimit = max(100, min(20000, (int) substr($arg, 8)));
    }
}

$db = Database::getInstance();

// Tenant context so NotificationService::notify() stamps the same tenant
// this run scanned (notify() derives tenant_id from TenantContext).
if (class_exists('\App\Core\Middleware\TenantContext')) {
    try {
        \App\Core\Middleware\TenantContext::setById($tenantId, $db->getConnection());
    } catch (\Throwable $e) {
        error_log('cron_sentiment_alerts TenantContext: ' . $e->getMessage());
    }
}

// Same tenant scoping as SentimentController::index(): scoped only when
// tenant > 1 (tenant 1 = all tenants, superadmin view).
$laTid = $tenantId > 1 ? ' AND la.tenant_id = ?' : '';
$lTid  = $tenantId > 1 ? ' AND l.tenant_id = ?' : '';
$params = $tenantId > 1 ? [$tenantId, $tenantId] : [];

try {
    $activities = $db->fetchAll(
        "SELECT la.id, la.lead_id, la.description, la.created_at, l.name AS lead_name
         FROM lead_activities la
         JOIN leads l ON l.id = la.lead_id
         WHERE l.deleted_at IS NULL{$laTid}{$lTid}
         ORDER BY la.lead_id ASC, la.created_at ASC
         LIMIT " . (int) $activitiesLimit,
        $params
    ) ?: [];
} catch (\Throwable $e) {
    echo 'sentiment alerts (FAIL): ' . $e->getMessage() . PHP_EOL;
    exit(1);
}

// Trailing negative streak per lead: +1 on negative, reset on anything
// else — identical result to the controller's array_reverse() count.
$leads = [];
foreach ($activities as $a) {
    $leadId = (int) $a['lead_id'];
    if (!isset($leads[$leadId])) {
        $leads[$leadId] = [
            'lead_id'   => $leadId,
            'lead_name' => (string) ($a['lead_name'] ?? '') !== '' ? (string) $a['lead_name'] : ('Lead #' . $leadId),
            'streak'    => 0,
            'last_at'   => null,
        ];
    }
    $score = scoreText((string) ($a['description'] ?? ''));
    $leads[$leadId]['streak'] = $score < 0 ? $leads[$leadId]['streak'] + 1 : 0;
    $leads[$leadId]['last_at'] = $a['created_at'] ?? null;
}

$scanned = count($leads);
$flagged = array_values(array_filter($leads, static fn ($row) => $row['streak'] >= 3));

// Live recipients mirror generate_executive_brief.php (admins only).
$admins = [];
if ($live) {
    try {
        $admins = $db->fetchAll(
            "SELECT id FROM users WHERE role IN ('super_admin','admin') AND deleted_at IS NULL ORDER BY id ASC LIMIT 20"
        ) ?: [];
    } catch (\Throwable $e) {
        error_log('cron_sentiment_alerts admins: ' . $e->getMessage());
    }
}

$notif = $live ? new \App\Services\NotificationService($db) : null;
$todayStart = date('Y-m-d 00:00:00');
$created = 0;
$wouldCreate = 0;
$skipped = 0;

foreach ($flagged as $row) {
    $message = $row['lead_name'] . ' (lead #' . $row['lead_id'] . '): 3 consecutive negative interactions detected — please review (Sentiment Radar)';

    // Dedupe: ONE logical alert per lead per day — skip if an identical
    // notification (same type/title/message) was already created today.
    $alreadyToday = 0;
    try {
        $existing = $db->fetchOne(
            "SELECT COUNT(*) AS c FROM notifications
             WHERE type = 'system' AND title = 'Sentiment Radar' AND message = ? AND created_at >= ?",
            [$message, $todayStart]
        );
        $alreadyToday = (int) ($existing['c'] ?? 0);
    } catch (\Throwable $e) {
        error_log('cron_sentiment_alerts dedupe: ' . $e->getMessage());
    }
    if ($alreadyToday > 0) {
        $skipped++;
        echo '- skipped (already alerted today): ' . $message . ' [streak ' . $row['streak'] . ', last ' . ($row['last_at'] ?? 'n/a') . ']' . PHP_EOL;
        continue;
    }

    if ($dryRun) {
        $wouldCreate++;
        echo '- would alert: ' . $message . ' [streak ' . $row['streak'] . ', last ' . ($row['last_at'] ?? 'n/a') . ']' . PHP_EOL;
        continue;
    }

    if (!$admins) {
        $skipped++;
        continue;
    }
    $sent = 0;
    foreach ($admins as $admin) {
        if ($notif->notify('system', $message, (int) $admin['id'], '/admin/sentiment', 'Sentiment Radar')) {
            $sent++;
        }
    }
    if ($sent > 0) {
        $created++;
        echo '- alerted (' . $sent . ' admin(s)): ' . $message . ' [streak ' . $row['streak'] . ']' . PHP_EOL;
    } else {
        $skipped++;
        echo '- FAILED to alert any admin: ' . $message . PHP_EOL;
    }
}

if ($live && !$admins && $flagged) {
    echo 'sentiment alerts: no admin recipients found — flagged leads counted as skipped' . PHP_EOL;
}

echo 'sentiment alerts (' . ($dryRun ? 'dry-run' : 'live') . '): leads_scanned=' . $scanned
    . ' flagged=' . count($flagged)
    . ' created=' . $created
    . ' would_create=' . $wouldCreate
    . ' skipped=' . $skipped . PHP_EOL;
if ($dryRun) {
    echo "dry-run: no notifications written (pass --live to alert admins)\n";
}
exit(0);
