<?php
/**
 * cron_ai_insight_digest.php — nightly AI insight digest (runner task 59).
 *
 * One advisory in-app notification per day to super_admin/admin users,
 * summarising the existing AI surfaces (read-only):
 *   1. Lead churn risk (LeadChurnPredictionService cache fed by task 16)
 *   2. Colony demand forecast lowest runway (DemandForecastService —
 *      allocation is an engagement-share ASSUMPTION, always labelled)
 *   3. Unassigned leads count
 *
 * Sends only when there is signal (high/critical churn present, a colony
 * with <30d runway, or >10 unassigned leads) — no daily noise otherwise.
 * Advisory only: assigns nothing, contacts no customer, writes no money
 * data. Live mode mirrors cron_sentiment_alerts.php exactly:
 * NotificationService::notify('system', $message, $adminId, $url, $title)
 * to users with role super_admin/admin, deduped per day.
 *
 * Dry-run by default (runner forwards --dry-run unless runner gets --live):
 * prints the would-be message, writes nothing.
 *
 * Usage: php scripts/cron_ai_insight_digest.php [--dry-run|--live] [--tenant=1]
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

require_once dirname(__DIR__) . '/config/bootstrap_cli.php';

use App\Core\Database\Database;
use App\Services\AI\DemandForecastService;
use App\Services\AI\LeadChurnPredictionService;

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
        error_log('cron_ai_insight_digest TenantContext: ' . $e->getMessage());
    }
}

$parts = [];
$hasSignal = false;

// 1) Churn risk (cache only — task 16 refreshes it nightly)
try {
    $churn = new LeadChurnPredictionService($db);
    $stats = $churn->getStats();
    $scored = (int)($stats['total_predictions'] ?? 0);
    $highCrit = (int)($stats['high_critical'] ?? 0);
    if ($scored > 0) {
        $top = $churn->getHighRiskLeads(3);
        $topNames = [];
        foreach ($top as $row) {
            $nm = trim((string)($row['name'] ?? ''));
            if ($nm !== '') {
                $topNames[] = $nm . ' (' . ($row['risk_level'] ?? '') . ' ' . round((float)($row['risk_score'] ?? 0)) . ')';
            }
        }
        $parts[] = 'Churn: ' . $highCrit . ' high/critical of ' . $scored . ' scored (avg risk ' . ($stats['avg_risk_score'] ?? 0) . ')'
            . ($topNames ? '; top risk: ' . implode(', ', $topNames) : '');
    } else {
        $parts[] = 'Churn: koi prediction cache nahi (task 16 refresh pending)';
    }
    if ($highCrit > 0) {
        $hasSignal = true;
    }
} catch (\Throwable $e) {
    error_log('cron_ai_insight_digest churn: ' . $e->getMessage());
    $parts[] = 'Churn: data unavailable';
}

// 2) Colony demand forecast — lowest runway (allocation assumption labelled)
try {
    $forecast = new DemandForecastService($db);
    $rows = $forecast->colonyRows();
    $withRunway = array_values(array_filter($rows, static fn ($r) => isset($r['runway_days']) && $r['runway_days'] !== null));
    if ($withRunway) {
        usort($withRunway, static fn ($a, $b) => ((int)$a['runway_days']) <=> ((int)$b['runway_days']));
        $low = $withRunway[0];
        $allocPct = isset($low['allocation']) && $low['allocation'] !== null ? round(((float)$low['allocation']) * 100) . '% allocation-assumption' : 'allocation n/a';
        $parts[] = 'Demand: sabse kam runway ' . ($low['colony_name'] ?? 'colony') . ' — ' . (int)$low['runway_days'] . ' din (' . $allocPct . ', available ' . (int)($low['available'] ?? 0) . ')';
        if ((int)$low['runway_days'] < 30) {
            $hasSignal = true;
        }
    } else {
        $parts[] = 'Demand: runway project karne ke liye velocity insufficient (forecast limited-data)';
    }
} catch (\Throwable $e) {
    error_log('cron_ai_insight_digest demand: ' . $e->getMessage());
    $parts[] = 'Demand: data unavailable';
}

// 3) Unassigned leads
try {
    $tSql = $tenantId > 1 ? ' AND tenant_id = ?' : '';
    $row = $db->fetchOne(
        "SELECT COUNT(*) AS c FROM leads WHERE deleted_at IS NULL AND assigned_to IS NULL{$tSql}",
        $tenantId > 1 ? [$tenantId] : []
    );
    $unassigned = (int)($row['c'] ?? 0);
    $parts[] = 'Unassigned leads: ' . $unassigned;
    if ($unassigned > 10) {
        $hasSignal = true;
    }
} catch (\Throwable $e) {
    error_log('cron_ai_insight_digest unassigned: ' . $e->getMessage());
    $parts[] = 'Unassigned leads: data unavailable';
}

$message = 'AI Insight Digest (' . date('d-M-Y') . '): ' . implode('. ', $parts) . '. Details: AI Morning Brief.';
$url = '/admin/ai-morning-brief';
$title = 'AI Insight Digest';

if (!$hasSignal) {
    echo 'ai insight digest (' . ($dryRun ? 'dry-run' : 'live') . '): no signal today — koi notification nahi bhejha gaya. Message hota: ' . $message . PHP_EOL;
    exit(0);
}

if ($dryRun) {
    echo 'ai insight digest (dry-run): would notify admins: ' . $message . PHP_EOL;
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
    error_log('cron_ai_insight_digest admins: ' . $e->getMessage());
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
    error_log('cron_ai_insight_digest dedupe: ' . $e->getMessage());
}
if ($alreadyToday > 0) {
    echo 'ai insight digest (live): skipped (already sent today): ' . $message . PHP_EOL;
    exit(0);
}

if (!$admins) {
    echo 'ai insight digest (live): no admin recipients found — skipped. Message: ' . $message . PHP_EOL;
    exit(0);
}

$notif = new \App\Services\NotificationService($db);
$sent = 0;
foreach ($admins as $admin) {
    if ($notif->notify('system', $message, (int)$admin['id'], $url, $title)) {
        $sent++;
    }
}

echo 'ai insight digest (live): notified ' . $sent . ' admin(s): ' . $message . PHP_EOL;
exit($sent > 0 ? 0 : 1);
