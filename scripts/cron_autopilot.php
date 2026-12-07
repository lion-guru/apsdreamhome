<?php
/**
 * S840 — Outbound Autopilot paced worker.
 *
 * DRY-RUN BY DEFAULT. Process due per-user outreach items without bursting.
 * Live hand-off to provider queues requires APS_ALLOW_AUTOPILOT_LIVE=1.
 * Call auto-dialing is ALWAYS skipped (explicit owner gate).
 *
 * Suggested schedule: every 2 minutes (owner registers in Task Scheduler).
 */
require_once __DIR__ . '/../config/bootstrap.php';

use App\Services\Communication\OutboundAutopilotService;

echo "=== Outbound Autopilot ===\n";
echo 'Time: ' . date('Y-m-d H:i:s') . "\n";

$limit = 20;
foreach ($argv as $a) {
    if (preg_match('/^--limit=(\d+)$/', $a, $m)) $limit = (int)$m[1];
}
$forceDry = in_array('--dry-run', $argv ?? [], true);

try {
    $svc = new OutboundAutopilotService();
    $r = $svc->processDue($limit, $forceDry ? true : null);

    echo 'Mode: ' . ($r['dry_run'] ? 'DRY-RUN (no messages handed off)' : 'LIVE (provider queues enabled)') . "\n";
    echo "Enabled users: {$r['users']}\n";
    echo "Processed: {$r['processed']}  Sent/handed-off: {$r['sent']}  Skipped: {$r['skipped']}  Failed: {$r['failed']}\n";
    if ($r['dry_run'] && $r['preview']) {
        echo "-- preview (first 10) --\n";
        foreach (array_slice($r['preview'], 0, 10) as $p) {
            echo "  #{$p['id']} user={$p['user_id']} {$p['channel']} -> {$p['phone']}\n";
        }
    }
    echo "Done.\n";
} catch (\Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . "\n";
    error_log('[Autopilot] cron failed: ' . $e->getMessage());
    exit(1);
}
