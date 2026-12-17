<?php
/**
 * cron_lead_assignment.php - smart lead auto-assignment sweep (backstop).
 *
 * Leads should be assigned at CREATION time (LeadController::store already
 * wires SmartLeadAssignmentService); this sweep only picks up anything that
 * slipped through (chatbot, mobile API, imports). It uses the SAME smart
 * service, so the DAILY_LEAD_CAP fairness cap applies - the legacy
 * round-robin LeadAssignmentService (which bypassed the cap and hardcoded a
 * tenant) is no longer used.
 *
 * DRY-RUN BY DEFAULT: lists candidates only, writes nothing.
 * --live (or --execute) performs assignments; --limit=N (default 50, max 200);
 * --tenant=N optional (defaults to the current TenantContext).
 *
 * Usage: php scripts/cron_lead_assignment.php [--dry-run|--live] [--limit=50] [--tenant=1]
 */

require __DIR__ . '/../config/bootstrap.php';

$live = in_array('--live', $argv, true) || in_array('--execute', $argv, true);
$limit = 50;
$tenantArg = null;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--limit=')) {
        $limit = max(1, min(200, (int) substr($arg, 8)));
    }
    if (str_starts_with($arg, '--tenant=')) {
        $tenantArg = max(0, (int) substr($arg, 9));
    }
}

if ($tenantArg !== null && $tenantArg > 0) {
    try {
        \App\Core\Middleware\TenantContext::setById($tenantArg);
    } catch (\Throwable $e) {
        echo '[' . date('Y-m-d H:i:s') . '] tenant context failed: ' . $e->getMessage() . PHP_EOL;
        exit(1);
    }
}

try {
    $db = \App\Core\Database\Database::getInstance();
    $tid = (int) \App\Core\Middleware\TenantContext::getId();
    $tenantFilter = $tid > 1 ? ' AND l.tenant_id = ?' : '';
    $params = $tid > 1 ? [$limit, $tid] : [$limit];

    $rows = $db->fetchAll(
        "SELECT l.id, l.status, l.created_at FROM leads l
         WHERE l.assigned_to IS NULL AND l.deleted_at IS NULL
           AND l.status NOT IN ('converted','dead','closed','lost')" . $tenantFilter . "
         ORDER BY l.created_at ASC LIMIT ?",
        $params
    ) ?: [];

    echo '[' . date('Y-m-d H:i:s') . "] tenant={$tid} unassigned candidate(s): " . count($rows) . PHP_EOL;
    foreach (array_slice($rows, 0, 10) as $r) {
        echo "  - lead #{$r['id']} ({$r['status']})" . PHP_EOL;
    }

    if (!$live) {
        echo 'dry-run - nothing written. Re-run with --live to assign via SmartLeadAssignmentService.' . PHP_EOL;
        exit(0);
    }
    if (empty($rows)) {
        exit(0);
    }

    $svc = new \App\Services\AI\SmartLeadAssignmentService($db);
    $res = $svc->autoAssignBatch($limit);
    echo "assigned={$res['assigned']} failed={$res['failed']} total={$res['total']} strategy={$res['strategy']}" . PHP_EOL;
    foreach (($res['details'] ?? []) as $d) {
        echo "  [+] lead #{$d['lead_id']} -> user #{$d['assigned_to']} (score {$d['score']})" . PHP_EOL;
    }
    exit(0);
} catch (\Throwable $e) {
    echo '[' . date('Y-m-d H:i:s') . '] CRON ERROR: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}
