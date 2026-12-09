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
        if (!in_array($role, ['telecaller', 'telecalling_executive', 'telecalling_lead', 'admin', 'super_admin', 'manager'], true)) {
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

        $sessionRole = (string) ($_SESSION['role'] ?? $_SESSION['admin_role'] ?? '');
        $isLead = $sessionRole === 'telecalling_lead';
        $teamCount = 0;
        $teamMembers = [];
        if ($isLead) {
            // Team queue: leads assigned to any telecaller-family user in
            // this tenant. Manual scope only (no applyDataScope — its
            // per-user restriction would collapse the queue to own leads).
            $teamRows = $this->db->fetchAll(
                "SELECT id, name FROM users WHERE role IN ('telecaller','telecalling_executive','telecalling_lead') AND status = 'active'{$tidSql} ORDER BY name ASC",
                $tidParams
            ) ?: [];
            $teamMembers = $teamRows;
            $teamIds = array_map(static fn ($r) => (int) $r['id'], $teamRows);
            $teamCount = count($teamIds);
            $queue = [];
            if (!empty($teamIds)) {
                $in = implode(',', array_fill(0, count($teamIds), '?'));
                $queue = $this->db->fetchAll(
                    "SELECT l.id, l.name, l.phone, l.status, l.priority, l.created_at, u.name AS assigned_name
                     FROM leads l
                     LEFT JOIN users u ON u.id = l.assigned_to
                     WHERE l.assigned_to IN ({$in}) AND l.deleted_at IS NULL
                       AND l.status NOT IN ('closed_won','closed_lost','converted','cancelled','dead'){$tidSql}
                     ORDER BY l.priority DESC, l.created_at ASC LIMIT 20",
                    array_merge($teamIds, $tidParams)
                ) ?: [];
            }
        } else {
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
        }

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

        // Site visits assigned to me (auto-dispatch from bookings and
        // manual admin assigns land here): next 7 days + today's,
        // soonest first. Telecallers previously had no visit surface
        // in this portal at all (only the employee calendar).
        $myVisits = [];
        try {
            $agentId = $this->resolveCallAgentId();
            $visitParams = [$uid, $agentId ?: 0];
            $visitWhere = "(sv.assigned_to = ? OR sv.agent_id = ?)"
                . ($tid > 1 ? " AND sv.tenant_id = ?" : "");
            if ($tid > 1) {
                $visitParams[] = $tid;
            }
            $myVisits = $this->db->fetchAll(
                "SELECT sv.id, sv.visit_date, sv.visit_time, sv.status, sv.visitor_name, sv.visitor_phone,
                        sv.pickup_required, sv.pickup_location, c.name AS colony_name
                 FROM site_visits sv
                 LEFT JOIN colonies c ON c.id = sv.colony_id
                 WHERE {$visitWhere}
                   AND sv.visit_date >= CURDATE()
                   AND sv.status IN ('scheduled', 'confirmed', 'rescheduled')
                 ORDER BY sv.visit_date ASC, sv.visit_time ASC LIMIT 10",
                $visitParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('TelecallerPortalController::dashboard visits failed: ' . $e->getMessage());
            $myVisits = [];
        }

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
            'is_lead' => $isLead,
            'team_count' => $teamCount,
            'team_members' => $teamMembers,
            'queue' => $queue,
            'pool' => $pool,
            'followups' => $followups,
            'my_visits' => $myVisits,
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
     * Lead-only: reassign a team lead to another telecaller-family user
     * (or claim an unassigned lead for a team member). CAS on the current
     * assignee so a concurrent change cannot be silently overwritten.
     */
    public function reassignLead($id)
    {
        $this->requireTelecaller();
        $this->validateCsrfOrFail();
        $leadId = (int) $id;
        $tid = (int) TenantContext::getId();
        $sessionRole = (string) ($_SESSION['role'] ?? $_SESSION['admin_role'] ?? '');
        if (!in_array($sessionRole, ['telecalling_lead', 'admin', 'super_admin', 'manager'], true)) {
            $this->setFlash('error', 'Only a telecalling lead can reassign team leads.');
            $this->redirect('/telecaller/dashboard');
            return;
        }
        $assigneeId = (int) ($_POST['assignee_id'] ?? 0);
        if ($assigneeId <= 0) {
            $this->setFlash('error', 'Choose a telecaller to assign this lead to.');
            $this->redirect('/telecaller/dashboard');
            return;
        }
        $target = $this->db->fetchOne(
            "SELECT id, name FROM users WHERE id = ? AND role IN ('telecaller','telecalling_executive','telecalling_lead') AND status = 'active' AND tenant_id = ? LIMIT 1",
            [$assigneeId, $tid]
        );
        if (!$target) {
            $this->setFlash('error', 'Selected telecaller is not active in this tenant.');
            $this->redirect('/telecaller/dashboard');
            return;
        }
        $lead = $this->db->fetchOne("SELECT id, assigned_to FROM leads WHERE id = ? AND deleted_at IS NULL AND tenant_id = ? LIMIT 1", [$leadId, $tid]);
        if (!$lead) {
            $this->setFlash('error', 'Lead not found.');
            $this->redirect('/telecaller/dashboard');
            return;
        }
        $oldAssignee = !empty($lead['assigned_to']) ? (int) $lead['assigned_to'] : null;
        if ($oldAssignee !== null) {
            $oldRow = $this->db->fetchOne("SELECT role FROM users WHERE id = ? LIMIT 1", [$oldAssignee]);
            if (!in_array((string) ($oldRow['role'] ?? ''), ['telecaller', 'telecalling_executive', 'telecalling_lead'], true)) {
                $this->setFlash('error', 'This lead is assigned outside the telecaller team - use the admin desk to reassign it.');
                $this->redirect('/telecaller/dashboard');
                return;
            }
        }
        if ($oldAssignee === $assigneeId) {
            $this->setFlash('error', 'Lead is already assigned to that telecaller.');
            $this->redirect('/telecaller/dashboard');
            return;
        }
        $stmt = $this->db->execute(
            "UPDATE leads SET assigned_to = ?, updated_at = NOW()
             WHERE id = ? AND tenant_id = ? AND assigned_to <=> ?",
            [$assigneeId, $leadId, $tid, $oldAssignee]
        );
        if ($stmt->rowCount() !== 1) {
            $this->setFlash('error', 'Lead assignment changed just now - reload and retry.');
            $this->redirect('/telecaller/dashboard');
            return;
        }
        if ($oldAssignee !== null) {
            $this->db->execute("UPDATE crm_assignments SET is_active = 0 WHERE lead_id = ? AND assigned_to = ? AND is_active = 1", [$leadId, $oldAssignee]);
        }
        $this->db->insert('crm_assignments', [
            'lead_id' => $leadId,
            'assigned_from' => $oldAssignee,
            'assigned_to' => $assigneeId,
            'assigned_by' => $this->userId,
            'reason' => 'telecaller-lead-reassign',
            'is_active' => 1,
            'tenant_id' => $tid,
        ]);
        $this->db->insert('lead_activities', [
            'lead_id' => $leadId,
            'activity_type' => 'assignment',
            'description' => '[telecaller-lead] Lead reassigned to ' . (string) ($target['name'] ?? $assigneeId),
            'created_by' => $this->userId,
            'tenant_id' => $tid,
        ]);
        $this->setFlash('success', 'Lead reassigned to ' . (string) ($target['name'] ?? $assigneeId));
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

    /**
     * Follow-up automation queue (planner Phase-1 #4): my scheduled
     * follow-ups (followup_schedules) grouped Overdue / Today /
     * Upcoming / Completed, plus due followups rows. Reminder
     * delivery itself is the nightly runner's crm_tasks sweep
     * (scripts/run_all_crons.php followup_reminders) — this page
     * manages the queue and says so; it does not fake sending.
     */
    public function followupAutomation()
    {
        $this->requireTelecaller();
        $uid = $this->userId;
        $tid = (int) TenantContext::getId();

        $schedules = [];
        $dueFollowups = [];
        $recentCompleted = [];
        $counts = ['overdue' => 0, 'today' => 0, 'upcoming' => 0, 'completed_7d' => 0];

        try {
            $schedules = $this->db->fetchAll(
                "SELECT fs.id, fs.lead_id, fs.scheduled_for, fs.followup_type, fs.status, fs.priority, fs.notes,
                        l.name AS lead_name, l.phone AS lead_phone
                 FROM followup_schedules fs
                 LEFT JOIN leads l ON l.id = fs.lead_id AND l.tenant_id = fs.tenant_id
                 WHERE fs.assigned_to = ? AND fs.tenant_id = ?
                   AND fs.status IN ('pending', 'rescheduled', 'overdue')
                 ORDER BY fs.scheduled_for ASC LIMIT 100",
                [$uid, $tid]
            ) ?: [];

            $row = $this->db->fetchOne(
                "SELECT
                    SUM(CASE WHEN scheduled_for < NOW() THEN 1 ELSE 0 END) AS overdue,
                    SUM(CASE WHEN DATE(scheduled_for) = CURDATE() THEN 1 ELSE 0 END) AS today,
                    SUM(CASE WHEN scheduled_for > NOW() AND scheduled_for <= DATE_ADD(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS upcoming
                 FROM followup_schedules
                 WHERE assigned_to = ? AND tenant_id = ? AND status IN ('pending', 'rescheduled', 'overdue')",
                [$uid, $tid]
            ) ?: [];
            $counts['overdue'] = (int) ($row['overdue'] ?? 0);
            $counts['today'] = (int) ($row['today'] ?? 0);
            $counts['upcoming'] = (int) ($row['upcoming'] ?? 0);

            $done = $this->db->fetchOne(
                "SELECT COUNT(*) AS c FROM followup_schedules
                 WHERE assigned_to = ? AND tenant_id = ? AND status = 'completed'
                   AND completed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)",
                [$uid, $tid]
            ) ?: [];
            $counts['completed_7d'] = (int) ($done['c'] ?? 0);

            $recentCompleted = $this->db->fetchAll(
                "SELECT fs.id, fs.lead_id, fs.scheduled_for, fs.followup_type, fs.outcome, fs.completed_at,
                        l.name AS lead_name
                 FROM followup_schedules fs
                 LEFT JOIN leads l ON l.id = fs.lead_id AND l.tenant_id = fs.tenant_id
                 WHERE fs.assigned_to = ? AND fs.tenant_id = ? AND fs.status = 'completed'
                 ORDER BY fs.completed_at DESC LIMIT 10",
                [$uid, $tid]
            ) ?: [];

            // Due followups rows (same source as the dashboard panel).
            $dueFollowups = $this->db->fetchAll(
                "SELECT f.id, f.lead_id, f.followup_date, f.followup_type, l.name AS lead_name
                 FROM followups f
                 JOIN leads l ON l.id = f.lead_id AND l.tenant_id = f.tenant_id
                 WHERE f.assigned_to = ? AND f.tenant_id = ? AND f.status = 'pending' AND DATE(f.followup_date) <= CURDATE()
                 ORDER BY f.followup_date ASC LIMIT 20",
                [$uid, $tid]
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('TelecallerPortalController::followupAutomation failed: ' . $e->getMessage());
        }

        foreach ($schedules as &$s) {
            $when = strtotime((string) ($s['scheduled_for'] ?? ''));
            if ($when === false) {
                $s['bucket'] = 'upcoming';
            } elseif ($when < time()) {
                $s['bucket'] = 'overdue';
            } elseif (date('Y-m-d', $when) === date('Y-m-d')) {
                $s['bucket'] = 'today';
            } else {
                $s['bucket'] = 'upcoming';
            }
        }
        unset($s);

        $this->render('telecaller/followup_automation', [
            'page_title' => 'Follow-up Automation',
            'schedules' => $schedules,
            'due_followups' => $dueFollowups,
            'recent_completed' => $recentCompleted,
            'counts' => $counts,
        ]);
    }

    /** Own scheduled follow-up row, or null (tenant + assignee scoped). */
    private function ownSchedule(int $id, int $tid): ?array
    {
        $row = $this->db->fetchOne(
            "SELECT id, status FROM followup_schedules WHERE id = ? AND assigned_to = ? AND tenant_id = ? LIMIT 1",
            [$id, $this->userId, $tid]
        );
        return $row ?: null;
    }

    public function completeFollowupSchedule($id)
    {
        $this->requireTelecaller();
        $this->validateCsrfOrFail();
        $id = (int) $id;
        $tid = (int) TenantContext::getId();

        $allowed = ['interested', 'not_interested', 'callback_later', 'site_visit_booked', 'deal_closed', 'wrong_number', 'no_response'];
        $outcome = (string) ($_POST['outcome'] ?? '');
        if (!in_array($outcome, $allowed, true)) {
            $this->setFlash('error', 'Invalid outcome');
            $this->redirect('/telecaller/followup-automation');
            return;
        }
        if (!$this->ownSchedule($id, $tid)) {
            $this->setFlash('error', 'Schedule not found or not assigned to you');
            $this->redirect('/telecaller/followup-automation');
            return;
        }
        $this->db->execute(
            "UPDATE followup_schedules SET status = 'completed', outcome = ?, completed_at = NOW(), completed_by = ?, updated_at = NOW()
             WHERE id = ? AND assigned_to = ? AND tenant_id = ? AND status IN ('pending', 'rescheduled', 'overdue')",
            [$outcome, $this->userId, $id, $this->userId, $tid]
        );
        $this->setFlash('success', 'Follow-up completed: ' . $outcome);
        $this->redirect('/telecaller/followup-automation');
    }

    public function rescheduleFollowupSchedule($id)
    {
        $this->requireTelecaller();
        $this->validateCsrfOrFail();
        $id = (int) $id;
        $tid = (int) TenantContext::getId();

        $when = \DateTime::createFromFormat('Y-m-d\TH:i', (string) ($_POST['scheduled_for'] ?? ''));
        if ($when === false) {
            $this->setFlash('error', 'Invalid date/time');
            $this->redirect('/telecaller/followup-automation');
            return;
        }
        if (!$this->ownSchedule($id, $tid)) {
            $this->setFlash('error', 'Schedule not found or not assigned to you');
            $this->redirect('/telecaller/followup-automation');
            return;
        }
        $this->db->execute(
            "UPDATE followup_schedules SET scheduled_for = ?, status = 'rescheduled', updated_at = NOW()
             WHERE id = ? AND assigned_to = ? AND tenant_id = ? AND status IN ('pending', 'rescheduled', 'overdue')",
            [$when->format('Y-m-d H:i:s'), $id, $this->userId, $tid]
        );
        $this->setFlash('success', 'Follow-up rescheduled to ' . $when->format('d M Y, h:i A'));
        $this->redirect('/telecaller/followup-automation');
    }

    public function cancelFollowupSchedule($id)
    {
        $this->requireTelecaller();
        $this->validateCsrfOrFail();
        $id = (int) $id;
        $tid = (int) TenantContext::getId();

        if (!$this->ownSchedule($id, $tid)) {
            $this->setFlash('error', 'Schedule not found or not assigned to you');
            $this->redirect('/telecaller/followup-automation');
            return;
        }
        $this->db->execute(
            "UPDATE followup_schedules SET status = 'cancelled', updated_at = NOW()
             WHERE id = ? AND assigned_to = ? AND tenant_id = ? AND status IN ('pending', 'rescheduled', 'overdue')",
            [$id, $this->userId, $tid]
        );
        $this->setFlash('success', 'Follow-up cancelled');
        $this->redirect('/telecaller/followup-automation');
    }
}
