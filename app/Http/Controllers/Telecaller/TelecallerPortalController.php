<?php

namespace App\Http\Controllers\Telecaller;

use App\Core\Database\Database;
use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;
use App\Traits\DataScopeTrait;

/**
 * TelecallerPortalController — dedicated telecaller workspace (Phase 4 #2).
 *
 * Telecallers previously worked only inside the employee portal module
 * (/employee/telecalling-*). This portal gives them a focused home page:
 * own call queue, claimable unassigned pool, due follow-ups, and call
 * outcome logging + lead claim/release. The employee telecalling desk
 * (scripts, assign, approvals) remains available and linked.
 *
 * Access: telecaller/telecalling_executive roles, plus admin preview
 * (admin/super_admin/manager). Plain employees are redirected to their
 * existing telecalling desk module.
 */
class TelecallerPortalController extends BaseController
{
    use DataScopeTrait;

    protected $db;
    protected $userId = 0;

    public function __construct()
    {
        parent::__construct();
        $this->db = Database::getInstance();
        $this->layout = 'layouts/employee';
        $this->userId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0);
    }

    /**
     * call_logs.agent_id FKs to agents.id (not users.id). Resolve the
     * caller's agents row the same way the employee telecalling desk
     * does; telecallers without an agent profile log with NULL (the FK
     * column is nullable) instead of failing the whole outcome write.
     */
    private function resolveCallAgentId(): ?int
    {
        try {
            $row = $this->db->fetchOne("SELECT id FROM agents WHERE user_id = ? ORDER BY id ASC LIMIT 1", [$this->userId]);
            return !empty($row['id']) ? (int) $row['id'] : null;
        } catch (\Throwable $e) {
            error_log('TelecallerPortalController::resolveCallAgentId: ' . $e->getMessage());
            return null;
        }
    }

    private function requireTelecaller(): void
    {
        $role = (string) ($_SESSION['role'] ?? $_SESSION['admin_role'] ?? '');
        if ($this->userId <= 0) {
            $this->redirect('/employee/login');
            return;
        }
        if ($role === 'employee') {
            $this->redirect('/employee/telecalling-dashboard');
            return;
        }
        if (!in_array($role, ['telecaller', 'telecalling_executive', 'admin', 'super_admin', 'manager'], true)) {
            $this->redirect('/employee/login');
        }
    }

    public function dashboard()
    {
        $this->requireTelecaller();
        $uid = $this->userId;
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $tidParams = $tid > 1 ? [$tid] : [];

        // Own call queue (DataScope redundant-safe layer over manual scope).
        $queueQuery = "SELECT l.id, l.name, l.phone, l.status, l.priority, l.created_at
                 FROM leads l
                 WHERE l.assigned_to = ? AND l.deleted_at IS NULL
                   AND l.status NOT IN ('closed_won','closed_lost','converted','cancelled','dead')
                 ORDER BY l.priority DESC, l.created_at ASC LIMIT 20";
        $queueParams = array_merge([$uid], $tidParams);
        if ($tid > 1) {
            $queueQuery = str_replace('WHERE l.assigned_to = ?', 'WHERE l.assigned_to = ?' . $tidSql, $queueQuery);
        }
        $this->applyDataScope($queueQuery, $queueParams, 'leads', 'l.assigned_to');
        $queue = $this->db->fetchAll($queueQuery, $queueParams) ?: [];

        // Claimable pool: intentionally unassigned leads (labelled as such).
        $pool = $this->db->fetchAll(
            "SELECT l.id, l.name, l.phone, l.status, l.source, l.created_at
             FROM leads l
             WHERE l.assigned_to IS NULL AND l.deleted_at IS NULL
               AND l.status NOT IN ('closed_won','closed_lost','converted','cancelled','dead')
             {$tidSql}
             ORDER BY l.created_at ASC LIMIT 10",
            $tidParams
        ) ?: [];

        // Due follow-ups assigned to me.
        $followupsQuery = "SELECT f.id, f.lead_id, f.followup_date, f.followup_type, l.name AS lead_name
                 FROM followups f
                 JOIN leads l ON l.id = f.lead_id
                 WHERE f.assigned_to = ? AND f.status = 'pending' AND DATE(f.followup_date) <= CURDATE()
                 ORDER BY f.followup_date ASC LIMIT 10";
        $followupsParams = [$uid];
        $this->applyDataScope($followupsQuery, $followupsParams, 'followups', 'f.assigned_to');
        $followups = $this->db->fetchAll($followupsQuery, $followupsParams) ?: [];

        // Calls-today counts this portal's own outcome logs (lead_activities
        // written by logOutcome) — call_logs.agent_id is agents.id-space and
        // most telecallers have no agents row, so counting there undercounts.
        $callsToday = (int) ($this->db->fetchOne(
            "SELECT COUNT(*) as c FROM lead_activities
             WHERE created_by = ? AND description LIKE '[telecaller] Call outcome:%' AND DATE(created_at) = CURDATE(){$tidSql}",
            array_merge([$uid], $tidParams)
        )['c'] ?? 0);

        $this->render('telecaller/dashboard', [
            'page_title' => 'Telecaller Desk',
            'queue' => $queue,
            'pool' => $pool,
            'followups' => $followups,
            'calls_today' => $callsToday,
        ]);
    }

    /**
     * Published calling scripts (read-only). Tenant-qualified when tenant > 1,
     * matching the tenant handling in dashboard().
     */
    public function scripts()
    {
        $this->requireTelecaller();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $tidParams = $tid > 1 ? [$tid] : [];

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT script_name, category, language, greeting_text, main_body, objection_handling, closing_text, target_persona
                 FROM ai_calling_scripts
                 WHERE is_active = 1{$tidSql}
                 ORDER BY category ASC, script_name ASC",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('TelecallerPortalController::scripts failed: ' . $e->getMessage());
            $rows = [];
        }

        $this->render('telecaller/scripts', [
            'page_title' => 'Calling Scripts',
            'scripts' => $rows,
        ]);
    }

    /**
     * Own call performance (read-only, raw counts only — no targets/quotas).
     * Own stats only: session user id ($this->userId, as in dashboard()) matched
     * against call_logs.agent_id. Status values are those written by logOutcome().
     */
    public function performance()
    {
        $this->requireTelecaller();
        $uid = $this->userId;

        $callsToday = 0;
        $callsLast7Days = 0;
        $callsLast30Days = 0;
        $statusBreakdown = [];

        try {
            // Counted from this portal's own outcome logs (lead_activities),
            // not call_logs.agent_id: that FK is agents.id-space and most
            // telecallers have no agents row (their call_logs rows carry
            // NULL there). Outcome = description suffix after the prefix.
            $callsToday = (int) ($this->db->fetchOne(
                "SELECT COUNT(*) as c FROM lead_activities
                 WHERE created_by = ? AND description LIKE '[telecaller] Call outcome:%' AND DATE(created_at) = CURDATE()",
                [$uid]
            )['c'] ?? 0);

            $callsLast7Days = (int) ($this->db->fetchOne(
                "SELECT COUNT(*) as c FROM lead_activities
                 WHERE created_by = ? AND description LIKE '[telecaller] Call outcome:%' AND DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)",
                [$uid]
            )['c'] ?? 0);

            $callsLast30Days = (int) ($this->db->fetchOne(
                "SELECT COUNT(*) as c FROM lead_activities
                 WHERE created_by = ? AND description LIKE '[telecaller] Call outcome:%' AND DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)",
                [$uid]
            )['c'] ?? 0);

            $statusBreakdown = $this->db->fetchAll(
                "SELECT TRIM(SUBSTRING_INDEX(description, ': ', -1)) AS status, COUNT(*) as c FROM lead_activities
                 WHERE created_by = ? AND description LIKE '[telecaller] Call outcome:%' AND DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
                 GROUP BY status ORDER BY c DESC",
                [$uid]
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('TelecallerPortalController::performance failed: ' . $e->getMessage());
        }

        $this->render('telecaller/performance', [
            'page_title' => 'My Performance',
            'calls_today' => $callsToday,
            'calls_last_7_days' => $callsLast7Days,
            'calls_last_30_days' => $callsLast30Days,
            'status_breakdown' => $statusBreakdown,
        ]);
    }

    /**
     * Call recording review list (Round-4 verify A): metadata of recorded
     * calls (associate-owned recordings). Playback/download stays in the
     * associate portal where the recording owner manages the file —
     * this page is the telecaller QA list. Read-only.
     */
    public function recordings()
    {
        $this->requireTelecaller();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? ' AND cr.tenant_id = ?' : '';
        $params = $tid > 1 ? [$tid] : [];

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT cr.id, cr.lead_id, cr.file_name, cr.duration, cr.call_type, cr.direction,
                        cr.caller_number, cr.notes, cr.created_at,
                        u.name AS associate_name, l.name AS lead_name
                 FROM call_recordings cr
                 LEFT JOIN associates a ON a.id = cr.associate_id
                 LEFT JOIN users u ON u.id = a.user_id
                 LEFT JOIN leads l ON l.id = cr.lead_id
                 WHERE 1 = 1{$tidSql}
                 ORDER BY cr.created_at DESC
                 LIMIT 50",
                $params
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('TelecallerPortalController::recordings failed: ' . $e->getMessage());
        }

        $this->render('telecaller/recordings', [
            'page_title' => 'Call Recordings Review',
            'rows' => $rows,
        ]);
    }

    /**
     * Claim an unassigned lead for myself (atomic: only wins if still unassigned).
     */
    public function claimLead($id)
    {
        $this->requireTelecaller();
        $this->validateCsrfOrFail();
        $leadId = (int) $id;
        $tid = (int) TenantContext::getId();

        $this->db->execute(
            "UPDATE leads SET assigned_to = ?, updated_at = NOW()
             WHERE id = ? AND assigned_to IS NULL AND deleted_at IS NULL AND tenant_id = ?",
            [$this->userId, $leadId, $tid]
        );
        $owner = $this->db->fetchOne("SELECT assigned_to FROM leads WHERE id = ? LIMIT 1", [$leadId]);
        if ((int) ($owner['assigned_to'] ?? 0) === $this->userId) {
            $this->db->insert('crm_assignments', [
                'lead_id' => $leadId,
                'assigned_from' => null,
                'assigned_to' => $this->userId,
                'assigned_by' => $this->userId,
                'reason' => 'telecaller-claim',
                'is_active' => 1,
                'tenant_id' => $tid,
            ]);
            $this->db->insert('lead_activities', [
                'lead_id' => $leadId,
                'activity_type' => 'assignment',
                'description' => '[telecaller] Lead claimed from pool',
                'created_by' => $this->userId,
                'tenant_id' => $tid,
            ]);
            $this->setFlash('success', 'Lead claimed — it is in your queue now');
        } else {
            $this->setFlash('error', 'Lead already taken by someone else');
        }
        $this->redirect('/telecaller/dashboard');
    }

    /**
     * Release a lead I own back to the claimable pool.
     */
    public function releaseLead($id)
    {
        $this->requireTelecaller();
        $this->validateCsrfOrFail();
        $leadId = (int) $id;
        $tid = (int) TenantContext::getId();

        $this->db->execute(
            "UPDATE leads SET assigned_to = NULL, updated_at = NOW()
             WHERE id = ? AND assigned_to = ? AND tenant_id = ?",
            [$leadId, $this->userId, $tid]
        );
        $owner = $this->db->fetchOne("SELECT assigned_to FROM leads WHERE id = ? LIMIT 1", [$leadId]);
        if (($owner['assigned_to'] ?? null) === null) {
            $this->db->execute("UPDATE crm_assignments SET is_active = 0 WHERE lead_id = ? AND assigned_to = ? AND is_active = 1", [$leadId, $this->userId]);
            $this->db->insert('lead_activities', [
                'lead_id' => $leadId,
                'activity_type' => 'assignment',
                'description' => '[telecaller] Lead released to pool',
                'created_by' => $this->userId,
                'tenant_id' => $tid,
            ]);
            $this->setFlash('success', 'Lead released to the pool');
        } else {
            $this->setFlash('error', 'Lead is not assigned to you');
        }
        $this->redirect('/telecaller/dashboard');
    }

    /**
     * Log a call outcome on one of my leads (mirrors ManualCallingDesk mapping).
     */
    public function logOutcome($id)
    {
        $this->requireTelecaller();
        $this->validateCsrfOrFail();
        $leadId = (int) $id;
        $tid = (int) TenantContext::getId();

        $allowed = ['interested', 'not_answered', 'busy', 'switched_off', 'wrong_number', 'callback_requested', 'not_interested'];
        $outcome = (string) ($_POST['outcome'] ?? '');
        if (!in_array($outcome, $allowed, true)) {
            $this->setFlash('error', 'Invalid outcome');
            $this->redirect('/telecaller/dashboard');
            return;
        }

        $lead = $this->db->fetchOne("SELECT id FROM leads WHERE id = ? AND assigned_to = ? AND deleted_at IS NULL LIMIT 1", [$leadId, $this->userId]);
        if (!$lead) {
            $this->setFlash('error', 'Lead not found or not assigned to you');
            $this->redirect('/telecaller/dashboard');
            return;
        }

        $this->db->insert('call_logs', [
            'lead_id' => $leadId,
            // FK to agents.id — resolved, else NULL (never users.id raw).
            'agent_id' => $this->resolveCallAgentId(),
            'call_type' => 'telecaller_portal',
            'status' => $outcome,
            'duration' => (int) ($_POST['duration'] ?? 0),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
            'call_time' => date('Y-m-d H:i:s'),
        ]);

        $statusMap = ['interested' => 'qualified', 'callback_requested' => 'follow_up', 'not_interested' => 'closed_lost'];
        if (isset($statusMap[$outcome])) {
            $this->db->execute("UPDATE leads SET status = ?, updated_at = NOW() WHERE id = ?", [$statusMap[$outcome], $leadId]);
        }

        if ($outcome === 'callback_requested') {
            try {
                $this->db->insert('crm_tasks', [
                    'tenant_id' => $tid,
                    'lead_id' => $leadId,
                    'assigned_to' => $this->userId,
                    'created_by' => $this->userId,
                    'task_type' => 'follow_up',
                    'title' => 'Callback follow-up',
                    'description' => 'Telecaller logged callback_requested outcome; follow up with lead tomorrow.',
                    'priority' => 'medium',
                    'status' => 'pending',
                    'due_date' => date('Y-m-d', strtotime('+1 day')),
                    'due_time' => null,
                ]);
            } catch (\Throwable $e) {
                error_log('TelecallerPortalController::logOutcome callback follow-up failed: ' . $e->getMessage());
            }
            // Same callback also lands in the followups table — that is
            // what THIS dashboard's due-follow-ups panel reads, so the
            // telecaller sees tomorrow's callback in their own queue.
            try {
                $this->db->insert('followups', [
                    'tenant_id' => $tid,
                    'lead_id' => $leadId,
                    'assigned_to' => $this->userId,
                    'followup_type' => 'call',
                    'followup_date' => date('Y-m-d', strtotime('+1 day')),
                    'notes' => 'Callback requested via telecaller desk (call outcome logged).',
                    'status' => 'pending',
                ]);
            } catch (\Throwable $e) {
                error_log('TelecallerPortalController::logOutcome followups-row failed: ' . $e->getMessage());
            }
        }
        $this->db->insert('lead_activities', [
            'lead_id' => $leadId,
            'activity_type' => 'note',
            'description' => '[telecaller] Call outcome: ' . $outcome,
            'created_by' => $this->userId,
            'tenant_id' => $tid,
        ]);

        $this->setFlash('success', 'Call outcome logged: ' . $outcome);
        $this->redirect('/telecaller/dashboard');
    }
}
