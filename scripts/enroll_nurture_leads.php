<?php

/**
 * enroll_nurture_leads.php — bulk nurture enrollment sweep (dry-run default).
 *
 * Enrolls eligible leads (not deleted, email present, not already enrolled)
 * into ACTIVE drip campaigns with trigger_event='new_lead', oldest first.
 * Enrollment recording only — no email/SMS sending anywhere in this sweep;
 * delivery stays with the existing drip processing machinery.
 *
 * DRY-RUN BY DEFAULT. Pass --execute to insert drip_enrollments rows.
 * --tenant=N (default 1; tenant filter applied only when N > 1, matching
 * the codebase convention), --limit=N (default 200 per campaign).
 *
 * Limitation: ACTIVE campaigns with other trigger types are reported
 * count-only (candidates sized on the same not-yet-enrolled pool) and are
 * never enrolled by this sweep.
 *
 * Usage:
 *   php scripts/enroll_nurture_leads.php
 *   php scripts/enroll_nurture_leads.php --execute --tenant=1 --limit=200
 */

require __DIR__ . '/../config/bootstrap.php';

$execute = in_array('--execute', $argv ?? [], true);
$tenantId = 1;
$limit = 200;
foreach (($argv ?? []) as $arg) {
    if (str_starts_with($arg, '--tenant=')) {
        $tenantId = max(0, (int) substr($arg, 9));
    }
    if (str_starts_with($arg, '--limit=')) {
        $limit = max(1, min(1000, (int) substr($arg, 8)));
    }
}

echo $execute
    ? "=== EXECUTE: nurture enrollment sweep (writes drip_enrollments) ===\n"
    : "=== DRY-RUN: nurture enrollment sweep (NO writes — pass --execute to enroll) ===\n";
echo "tenant=$tenantId limit_per_campaign=$limit\n";
echo "note: non-new_lead triggers are count-only below (never enrolled by this sweep)\n";

$db = App\Core\Database\Database::getInstance();
$svc = new App\Services\LeadNurtureService($db);
$result = $svc->enrollNewLeads($tenantId, !$execute, $limit);

foreach ($result['campaigns'] as $c) {
    $leadList = $c['lead_ids'] !== [] ? implode(',', $c['lead_ids']) : '-';
    echo "  campaign #{$c['campaign_id']} \"{$c['name']}\" trigger={$c['trigger_event']} status={$c['status']}"
        . " candidates={$c['candidates']} enrolled={$c['enrolled']} skipped={$c['skipped']}"
        . " lead_ids=[$leadList]\n";
}

$wouldEnroll = $execute ? $result['enrolled'] : array_sum(array_map(
    static fn (array $c): int => ($c['trigger_event'] === 'new_lead') ? (int) $c['candidates'] : 0,
    $result['campaigns']
));
echo "Done. mode=" . ($execute ? 'execute' : 'dry-run')
    . " enrolled={$result['enrolled']} would_enroll=$wouldEnroll skipped={$result['skipped']}"
    . " campaigns_scanned=" . count($result['campaigns']) . "\n";
