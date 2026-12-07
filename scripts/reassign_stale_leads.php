<?php

/**
 * reassign_stale_leads.php — fairness sweep for untouched assignments (Phase 3 #7).
 *
 * A lead counts as stale when its latest active crm_assignments row is
 * older than 48 hours AND no lead_activities row exists after that
 * assignment (nobody touched it). Such leads are re-offered to the best
 * candidate from SmartLeadAssignmentService (which now enforces the
 * daily fairness cap).
 *
 * DRY-RUN BY DEFAULT. Pass --execute to write (updates leads.assigned_to,
 * inserts crm_assignments + lead_activities audit rows). --tenant=N
 * (default 1), --limit=N (default 50).
 *
 * Usage:
 *   php scripts/reassign_stale_leads.php
 *   php scripts/reassign_stale_leads.php --execute
 */

require __DIR__ . '/../config/bootstrap.php';

$execute = in_array('--execute', $argv, true);
$tenantId = 1;
$limit = 50;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--tenant=')) {
        $tenantId = max(0, (int) substr($arg, 9));
    }
    if (str_starts_with($arg, '--limit=')) {
        $limit = max(1, min(500, (int) substr($arg, 8)));
    }
}

$db = App\Core\Database\Database::getInstance();

$candidates = $db->fetchAll(
    "SELECT l.id, l.name, l.assigned_to, a.created_at AS assigned_at
     FROM leads l
     JOIN crm_assignments a ON a.lead_id = l.id AND a.is_active = 1 AND a.tenant_id = ?
     WHERE l.assigned_to IS NOT NULL
       AND l.deleted_at IS NULL
       AND l.status NOT IN ('closed_won','closed_lost','converted','cancelled','dead')
       AND l.tenant_id = ?
       AND a.created_at < DATE_SUB(NOW(), INTERVAL 48 HOUR)
       AND NOT EXISTS (
           SELECT 1 FROM lead_activities act
           WHERE act.lead_id = l.id AND act.created_at > a.created_at
       )
     ORDER BY a.created_at ASC
     LIMIT ?",
    [$tenantId, $tenantId, $limit]
) ?: [];

echo ($execute ? "EXECUTE" : "DRY-RUN") . " tenant=$tenantId stale candidates=" . count($candidates) . "\n";

$svc = new App\Services\AI\SmartLeadAssignmentService($db);
$reassigned = 0;
$skipped = 0;

foreach ($candidates as $row) {
    $leadId = (int) $row['id'];
    $current = (int) $row['assigned_to'];
    $rec = $svc->recommendForLead($leadId, 3);
    $pick = null;
    foreach (($rec['recommendations'] ?? []) as $r) {
        if ((int) ($r['user_id'] ?? 0) !== $current) {
            $pick = $r;
            break;
        }
    }
    if ($pick === null) {
        echo "  lead #$leadId: no different candidate (skip)\n";
        $skipped++;
        continue;
    }
    $to = (int) $pick['user_id'];
    echo "  lead #$leadId ({$row['name']}): {$current} -> {$to} (score " . ($pick['total_score'] ?? '?') . ", untouched since {$row['assigned_at']})\n";

    if (!$execute) {
        continue;
    }
    $db->execute("UPDATE leads SET assigned_to = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?", [$to, $leadId, $tenantId]);
    $db->execute("UPDATE crm_assignments SET is_active = 0 WHERE lead_id = ? AND is_active = 1 AND tenant_id = ?", [$leadId, $tenantId]);
    $db->execute(
        "INSERT INTO crm_assignments (lead_id, assigned_from, assigned_to, assigned_by, reason, is_active, tenant_id, created_at)
         VALUES (?, ?, ?, 0, 'stale-reassign-48h', 1, ?, NOW())",
        [$leadId, $current, $to, $tenantId]
    );
    $db->execute(
        "INSERT INTO lead_activities (lead_id, activity_type, description, old_value, new_value, created_by, tenant_id, created_at)
         VALUES (?, 'assignment', ?, ?, ?, 0, ?, NOW())",
        [$leadId, '[auto-reassign] 48h untouched — reassigned for fairness', (string) $current, (string) $to, $tenantId]
    );
    $reassigned++;
}

echo "Done. mode=" . ($execute ? 'execute' : 'dry-run') . " reassigned=$reassigned skipped=$skipped\n";
