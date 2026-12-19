<?php
/**
 * cron_workflow_automations.php — scheduled workflow automation runner (backlog #10).
 *
 * Fires the time-based workflow_automations rows (emi.due_soon,
 * customer.birthday) with REAL per-entity contexts. Dry-run is the default;
 * --live executes via AgentOrchestrator::triggerWorkflow().
 *
 * v1 scope notes (honest):
 *  - Allowlist-in-script only (no schedule column exists on the table).
 *  - Conditions (days_before) are read by THIS runner's builders; the
 *    AgentOrchestrator engine itself does not evaluate conditions.
 *  - HTTP CronController::daily() also fires these triggers (empty context)
 *    — if you enable --live here, disable that HTTP firing to avoid
 *    duplicate sends. Until then this runner stays dry-run by default.
 *  - run_count increments once per triggerWorkflow() call per workflow
 *    (per entity in live mode) — firing volume, not distinct entities.
 *
 * Usage: php scripts/cron_workflow_automations.php [--dry-run|--live] [--limit=50]
 */
require_once dirname(__DIR__) . '/config/bootstrap_cli.php';

use App\Core\Database\Database;
use App\Services\AgentOrchestrator;

$live = in_array('--live', $argv ?? [], true);
$limit = 50;
foreach ($argv ?? [] as $arg) {
    if (str_starts_with($arg, '--limit=')) {
        $limit = max(1, min(500, (int) substr($arg, 8)));
    }
}

$db = Database::getInstance();
$orchestrator = new AgentOrchestrator($db);

$automations = $db->fetchAll(
    "SELECT id, automation_name, trigger_event, conditions, tenant_id
     FROM workflow_automations
     WHERE is_active = 1 AND trigger_event IN ('emi.due_soon', 'customer.birthday')
     ORDER BY id ASC"
) ?: [];

echo 'workflow automations runner (' . ($live ? 'LIVE' : 'dry-run') . ') — ' . count($automations) . " active scheduled automation(s)\n";

foreach ($automations as $auto) {
    $tenantId = (int) ($auto['tenant_id'] ?? 1);
    $conditions = json_decode((string) ($auto['conditions'] ?? '{}'), true) ?: [];
    $entities = [];

    if ($auto['trigger_event'] === 'emi.due_soon') {
        $daysBefore = max(0, min(90, (int) ($conditions['days_before'] ?? 3)));
        $stmt = $db->getConnection()->prepare(
            "SELECT s.id, pb.customer_id AS user_id
             FROM booking_payment_schedules s
             JOIN plot_bookings pb ON pb.id = s.booking_id
             WHERE s.status IN ('pending','overdue','partial') AND s.tenant_id = ?
               AND s.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
             ORDER BY s.due_date ASC LIMIT ?"
        );
        $stmt->execute([$tenantId, $daysBefore, $limit]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $entities[] = ['user_id' => (int) $row['user_id'], 'schedule_id' => (int) $row['id']];
        }
    } elseif ($auto['trigger_event'] === 'customer.birthday') {
        $stmt = $db->getConnection()->prepare(
            "SELECT id FROM users
             WHERE tenant_id = ? AND date_of_birth IS NOT NULL AND deleted_at IS NULL
               AND MONTH(date_of_birth) = MONTH(CURDATE()) AND DAY(date_of_birth) = DAY(CURDATE())
             ORDER BY id ASC LIMIT ?"
        );
        $stmt->execute([$tenantId, $limit]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $entities[] = ['user_id' => (int) $row['id']];
        }
    }

    printf("- %s [%s] tenant %d: %d entit%s due\n", $auto['automation_name'], $auto['trigger_event'], $tenantId, count($entities), count($entities) === 1 ? 'y' : 'ies');

    if (!$live) {
        foreach (array_slice($entities, 0, 5) as $e) {
            echo '    dry-run: would fire for user #' . (int) $e['user_id'] . PHP_EOL;
        }
        continue;
    }

    foreach ($entities as $context) {
        $result = $orchestrator->triggerWorkflow((string) $auto['trigger_event'], $context);
        echo '    fired for user #' . (int) $context['user_id']
            . ' — workflows_triggered=' . (int) ($result['workflows_triggered'] ?? 0) . PHP_EOL;
    }
}
