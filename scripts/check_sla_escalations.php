<?php

/**
 * check_sla_escalations.php — DRY-RUN SLA escalation checker (backlog #7).
 *
 * Read-only: lists currently breached SLAs bucketed by the admin-defined
 * escalation tiers (crm_sla_escalations). Sends nothing, assigns nothing,
 * writes nothing. Wire into Task Scheduler only after the owner ratifies
 * what escalation actions should do beyond this report.
 *
 * Usage: php scripts/check_sla_escalations.php
 */

require __DIR__ . '/../config/bootstrap.php';

use App\Services\SLAService;

$summary = (new SLAService())->escalationSummary();

echo 'SLA escalation dry-run — ' . date('Y-m-d H:i:s') . PHP_EOL;
echo 'Breached candidates: ' . (int) $summary['total'] . ' | below lowest tier/unmatched: ' . (int) $summary['unmatched'] . PHP_EOL;
foreach ($summary['tiers'] as $tier) {
    $row = $tier['row'];
    echo '- >= ' . (int) $row['min_overdue_hours'] . 'h overdue -> ' . (string) $row['escalate_to_role'] . ': ' . (int) $tier['count'] . ' SLA(s)' . PHP_EOL;
    foreach ($tier['samples'] as $s) {
        echo '    lead #' . (int) ($s['lead_id'] ?? 0) . ' (' . (string) ($s['lead_name'] ?? '-') . ') rule "' . (string) ($s['rule_name'] ?? '-') . '" overdue ' . (string) ($s['overdue_hours'] ?? '?') . 'h' . PHP_EOL;
    }
}
if ($summary['tiers'] === []) {
    echo 'No escalation tiers configured — define them at /admin/crm/sla/escalations.' . PHP_EOL;
}
