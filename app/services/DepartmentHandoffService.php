<?php

namespace App\Services;

use App\Core\Database\Database;

/**
 * DepartmentHandoffService — inter-department lead workflow trail.
 *
 * Stage chain: assigned -> legal_review -> finance_approval ->
 * registration_ready -> completed. Each advance() appends one
 * department_handoffs row (the trail) plus a lead_activities note.
 * Notifications are DRY-RUN only: the activity note records that the next
 * desk would be notified — no email/SMS is sent from here.
 */
class DepartmentHandoffService
{
    public const STAGES = ['assigned', 'legal_review', 'finance_approval', 'registration_ready', 'completed'];

    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Current stage for a lead: latest handoff row, else 'assigned' when the
     * lead has an assignee, else null (unassigned — handoff not started).
     */
    public function currentStage(int $leadId, int $tenantId): ?string
    {
        $row = $this->db->fetchOne(
            "SELECT to_stage FROM department_handoffs WHERE lead_id = ? AND tenant_id = ? ORDER BY id DESC LIMIT 1",
            [$leadId, $tenantId]
        );
        if ($row && !empty($row['to_stage'])) {
            return (string) $row['to_stage'];
        }
        $lead = $this->db->fetchOne(
            "SELECT assigned_to FROM leads WHERE id = ? AND tenant_id = ? LIMIT 1",
            [$leadId, $tenantId]
        );
        return ($lead && !empty($lead['assigned_to'])) ? 'assigned' : null;
    }

    public function nextStage(?string $current): ?string
    {
        if ($current === null) {
            return null;
        }
        $idx = array_search($current, self::STAGES, true);
        if ($idx === false || $idx >= count(self::STAGES) - 1) {
            return null;
        }
        return self::STAGES[$idx + 1];
    }

    /**
     * Advance a lead to the next department stage.
     *
     * @return array{success: bool, error?: string, from?: ?string, to?: string}
     */
    public function advance(int $leadId, int $actorId, int $tenantId, string $note = ''): array
    {
        $lead = $this->db->fetchOne(
            "SELECT id FROM leads WHERE id = ? AND tenant_id = ? AND deleted_at IS NULL LIMIT 1",
            [$leadId, $tenantId]
        );
        if (!$lead) {
            return ['success' => false, 'error' => 'Lead not found'];
        }
        $current = $this->currentStage($leadId, $tenantId);
        if ($current === null) {
            return ['success' => false, 'error' => 'Lead is unassigned — assign it before starting the handoff chain'];
        }
        $next = $this->nextStage($current);
        if ($next === null) {
            return ['success' => false, 'error' => 'Handoff already completed'];
        }

        $db = $this->db->getConnection();
        $stmt = $db->prepare(
            "INSERT INTO department_handoffs (tenant_id, lead_id, from_stage, to_stage, actor_id, note)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$tenantId, $leadId, $current, $next, $actorId, mb_substr(trim($note), 0, 500)]);

        $this->db->insert('lead_activities', [
            'lead_id' => $leadId,
            'activity_type' => 'note',
            'description' => "[handoff] {$current} -> {$next} — dry-run notification: next desk would be notified (no email/SMS sent)",
            'created_by' => $actorId,
            'tenant_id' => $tenantId,
        ]);

        return ['success' => true, 'from' => $current, 'to' => $next];
    }
}
