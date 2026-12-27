<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BaseController;
use App\Core\Middleware\TenantContext;
use App\Traits\TenantAwareTrait;

class MobileTelecallerApiController extends BaseController
{
    use TenantAwareTrait;

    /**
     * Mobile API authenticates with Bearer tokens, not session cookies.
     * Without this override, the global BaseController constructor would
     * reject every POST with 403 (invalid CSRF token) before dispatch —
     * which silently broke submitReport too (same override as every
     * sibling Api controller, e.g. MobileAgentApiController).
     */
    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    public function __construct()
    {
        parent::__construct();
    }

    public function dashboard()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $tid] : [$userId];

            $stats = [];
            try {
                $stmt = $this->db->prepare("
                    SELECT 
                        COUNT(*) as total_calls,
                        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_calls,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_calls,
                        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_calls,
                        SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today_calls
                    FROM ai_calling_schedule 
                    WHERE ai_agent_id = ?{$tidSql}
                ");
                $stmt->execute($params);
                $stats = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log("Telecaller dashboard error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $stats]);
        } catch (\Throwable $e) {
            error_log(basename(__FILE__).' error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    public function report()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $tid] : [$userId];

            $report = [];
            try {
                $stmt = $this->db->prepare("
                    SELECT 
                        DATE(created_at) as date,
                        COUNT(*) as total_calls,
                        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
                        SUM(duration_seconds) as total_duration
                    FROM ai_calling_schedule
                    WHERE ai_agent_id = ?{$tidSql}
                    AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                    GROUP BY DATE(created_at)
                    ORDER BY date DESC
                ");
                $stmt->execute($params);
                $report = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log("Telecaller report error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $report]);
        } catch (\Throwable $e) {
            error_log(basename(__FILE__).' error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    /**
     * Record the caller's daily report submission.
     *
     * The app previously POSTed to the GET-only report endpoint, got a
     * 404/405, swallowed it, and showed "Report submitted successfully"
     * — reports never actually landed anywhere. This upserts today's
     * telecaller_daily_tasks row for the caller with that day's call
     * counters (same ai_calling_schedule source as report()) and a
     * submission note, so the submission is real and re-submitting the
     * same day updates the same row instead of duplicating it.
     */
    public function submitReport()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $dateRaw = (string)($_POST['date'] ?? '');
            if ($dateRaw === '') {
                $body = json_decode(file_get_contents('php://input'), true);
                $dateRaw = (string)($body['date'] ?? '');
            }
            $ts = strtotime($dateRaw);
            $reportDate = $ts ? date('Y-m-d', $ts) : date('Y-m-d');

            $tid = max(1, $this->tenantId());
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";

            // That day's counters, same source as report().
            $counters = ['total' => 0, 'completed' => 0, 'pending' => 0, 'failed' => 0];
            try {
                $stmt = $this->db->prepare("
                    SELECT
                        COUNT(*) as total,
                        COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) as completed,
                        COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) as pending,
                        COALESCE(SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END), 0) as failed
                    FROM ai_calling_schedule
                    WHERE ai_agent_id = ?{$tidSql}
                    AND DATE(created_at) = ?
                ");
                $params = $tid > 1 ? [$userId, $tid, $reportDate] : [$userId, $reportDate];
                $stmt->execute($params);
                $counters = $stmt->fetch(\PDO::FETCH_ASSOC) ?: $counters;
            } catch (\Throwable $e) {
                error_log("Telecaller submitReport counters error: " . $e->getMessage());
            }

            $find = $this->db->prepare("
                SELECT id FROM telecaller_daily_tasks
                WHERE telecaller_id = ? AND task_date = ? AND tenant_id = ?
                LIMIT 1
            ");
            $find->execute([$userId, $reportDate, $tid]);
            $existingId = (int)($find->fetchColumn() ?: 0);

            $note = 'Daily report submitted via app at ' . date('H:i:s');
            if ($existingId > 0) {
                $upd = $this->db->prepare("
                    UPDATE telecaller_daily_tasks
                    SET calls_made = ?, calls_connected = ?, pending_calls = ?,
                        notes = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $upd->execute([
                    (int)$counters['total'],
                    (int)$counters['completed'],
                    (int)$counters['pending'],
                    $note,
                    $existingId,
                ]);
                $rowId = $existingId;
            } else {
                $ins = $this->db->prepare("
                    INSERT INTO telecaller_daily_tasks
                        (telecaller_id, task_type, task_date, tenant_id,
                         calls_made, calls_connected, pending_calls, notes)
                    VALUES (?, 'daily_report', ?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([
                    $userId,
                    $reportDate,
                    $tid,
                    (int)$counters['total'],
                    (int)$counters['completed'],
                    (int)$counters['pending'],
                    $note,
                ]);
                $rowId = (int)$this->db->lastInsertId();
            }

            $this->jsonResponse([
                'success' => true,
                'message' => 'Daily report submitted',
                'data' => [
                    'id' => $rowId,
                    'date' => $reportDate,
                    'calls_made' => (int)$counters['total'],
                    'calls_connected' => (int)$counters['completed'],
                    'pending_calls' => (int)$counters['pending'],
                    'failed_calls' => (int)$counters['failed'],
                ],
            ]);
        } catch (\Throwable $e) {
            error_log(basename(__FILE__).' error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    /**
     * Authenticated telecaller identity for the claim/release/outcome
     * mirrors below. Role gate mirrors the web portal (TelecallerPortalController
     * ::requireTelecaller): telecaller, telecalling_executive, admin,
     * super_admin, manager. Identity comes from the API token only.
     * Sends the error response itself (jsonError exits) on failure.
     */
    private function telecallerUserId(): int
    {
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            $this->jsonError('Unauthorized', 401);
            return 0; // unreachable — jsonError exits
        }
        $stmt = $this->db->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $role = (string)($stmt->fetchColumn() ?: '');
        if (!in_array($role, ['telecaller', 'telecalling_executive', 'admin', 'super_admin', 'manager'], true)) {
            $this->jsonError('Telecaller role required', 403);
            return 0; // unreachable — jsonError exits
        }
        return $userId;
    }

    /**
     * call_logs.agent_id FKs to agents.id (not users.id). Resolve the
     * caller's agents row; NULL when none (column is nullable), else the
     * FK 1452 failure this repo already hit today — same port as the web
     * telecaller portal.
     */
    private function resolveCallAgentId(int $userId): ?int
    {
        try {
            $stmt = $this->db->prepare("SELECT id FROM agents WHERE user_id = ? ORDER BY id ASC LIMIT 1");
            $stmt->execute([$userId]);
            $id = $stmt->fetchColumn();
            return $id ? (int) $id : null;
        } catch (\Throwable $e) {
            error_log('MobileTelecallerApiController::resolveCallAgentId: ' . $e->getMessage());
            return null;
        }
    }

    /** JSON-or-form body values (app sends JSON; form kept for parity). */
    private function bodyValue(array $body, string $key, string $default = ''): string
    {
        if (isset($_POST[$key])) {
            return (string) $_POST[$key];
        }
        return isset($body[$key]) ? (string) $body[$key] : $default;
    }

    /**
     * Claimable pool (mirror of the web telecaller dashboard pool):
     * unassigned, not-deleted, not in a closed status, oldest first.
     */
    public function pool()
    {
        try {
            $this->telecallerUserId();
            $tid = max(1, $this->tenantId());

            $stmt = $this->db->prepare("
                SELECT l.id, l.name, l.phone, l.status, l.source, l.created_at
                FROM leads l
                WHERE l.assigned_to IS NULL AND l.deleted_at IS NULL AND l.tenant_id = ?
                  AND l.status NOT IN ('closed_won','closed_lost','converted','cancelled','dead')
                ORDER BY l.created_at ASC LIMIT 10
            ");
            $stmt->execute([$tid]);
            $pool = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            $this->jsonResponse(['success' => true, 'data' => $pool]);
        } catch (\Throwable $e) {
            error_log(basename(__FILE__).' error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    /**
     * Claim an unassigned lead into my queue. Mirror of the web portal's
     * claimLead: the UPDATE only lands while assigned_to IS NULL, so two
     * racing claims cannot both win; winner gets crm_assignments +
     * lead_activities rows exactly like the web flow.
     */
    public function claimLead($id)
    {
        try {
            $userId = $this->telecallerUserId();
            $leadId = (int) $id;
            $tid = max(1, $this->tenantId());

            $stmt = $this->db->prepare("SELECT assigned_to FROM leads WHERE id = ? AND tenant_id = ? AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$leadId, $tid]);
            $currentOwner = $stmt->fetchColumn();
            if ($currentOwner === false) {
                $this->jsonError('Lead not found', 404);
            }
            if ((int) $currentOwner === $userId) {
                // Already mine (double-tap / retry): idempotent success
                // WITHOUT duplicating the assignment/audit rows the web
                // flow would re-insert on a repeat claim.
                $this->jsonSuccess(['claimed' => true, 'already_mine' => true, 'lead_id' => $leadId], 'Lead claimed — it is in your queue now');
            }
            if ($currentOwner !== null) {
                $this->jsonError('Lead already taken by someone else', 409);
            }

            $upd = $this->db->prepare("
                UPDATE leads SET assigned_to = ?, updated_at = NOW()
                WHERE id = ? AND assigned_to IS NULL AND deleted_at IS NULL AND tenant_id = ?
            ");
            $upd->execute([$userId, $leadId, $tid]);

            $own = $this->db->prepare("SELECT assigned_to FROM leads WHERE id = ? AND tenant_id = ? LIMIT 1");
            $own->execute([$leadId, $tid]);
            if ((int) ($own->fetchColumn() ?: 0) !== $userId) {
                $this->jsonError('Lead already taken by someone else', 409);
            }

            $ins = $this->db->prepare("
                INSERT INTO crm_assignments (lead_id, assigned_from, assigned_to, assigned_by, reason, is_active, tenant_id)
                VALUES (?, NULL, ?, ?, 'telecaller-claim', 1, ?)
            ");
            $ins->execute([$leadId, $userId, $userId, $tid]);

            $act = $this->db->prepare("
                INSERT INTO lead_activities (lead_id, activity_type, description, created_by, tenant_id)
                VALUES (?, 'assignment', '[telecaller] Lead claimed from pool', ?, ?)
            ");
            $act->execute([$leadId, $userId, $tid]);

            $this->jsonSuccess(['claimed' => true, 'lead_id' => $leadId], 'Lead claimed — it is in your queue now');
        } catch (\Throwable $e) {
            error_log(basename(__FILE__).' error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    /**
     * Release a lead I own back to the claimable pool. Mirror of the web
     * portal's releaseLead, with an existence check the web flow lacks
     * (web would report success for a nonexistent lead id).
     */
    public function releaseLead($id)
    {
        try {
            $userId = $this->telecallerUserId();
            $leadId = (int) $id;
            $tid = max(1, $this->tenantId());

            $stmt = $this->db->prepare("SELECT assigned_to FROM leads WHERE id = ? AND tenant_id = ? AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$leadId, $tid]);
            $currentOwner = $stmt->fetchColumn();
            if ($currentOwner === false) {
                $this->jsonError('Lead not found', 404);
            }
            if ((int) ($currentOwner ?: 0) !== $userId) {
                // Already released (or never mine): repeat calls are a
                // conflict, not a second success with duplicate audit rows
                // (the web flow reports success again here).
                $this->jsonError('Lead is not assigned to you', 409);
            }

            $upd = $this->db->prepare("
                UPDATE leads SET assigned_to = NULL, updated_at = NOW()
                WHERE id = ? AND assigned_to = ? AND tenant_id = ?
            ");
            $upd->execute([$leadId, $userId, $tid]);

            $own = $this->db->prepare("SELECT assigned_to FROM leads WHERE id = ? AND tenant_id = ? LIMIT 1");
            $own->execute([$leadId, $tid]);
            $owner = $own->fetchColumn();
            if ($owner !== false && $owner !== null) {
                $this->jsonError('Lead is not assigned to you', 409);
            }

            $deact = $this->db->prepare("UPDATE crm_assignments SET is_active = 0 WHERE lead_id = ? AND assigned_to = ? AND is_active = 1");
            $deact->execute([$leadId, $userId]);

            $act = $this->db->prepare("
                INSERT INTO lead_activities (lead_id, activity_type, description, created_by, tenant_id)
                VALUES (?, 'assignment', '[telecaller] Lead released to pool', ?, ?)
            ");
            $act->execute([$leadId, $userId, $tid]);

            $this->jsonSuccess(['released' => true, 'lead_id' => $leadId], 'Lead released to the pool');
        } catch (\Throwable $e) {
            error_log(basename(__FILE__).' error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    /**
     * Log a call outcome on one of my leads. Mirror of the web portal's
     * logOutcome (ManualCallingDesk mapping): call_logs row with the FK-
     * safe agents.id resolution, lead status transitions for
     * interested/callback_requested/not_interested, and callback_requested
     * additionally creating the crm_tasks + followups rows the web desk's
     * own panels read.
     */
    public function logOutcome($id)
    {
        try {
            $userId = $this->telecallerUserId();
            $leadId = (int) $id;
            $tid = max(1, $this->tenantId());

            $body = json_decode(file_get_contents('php://input') ?: '', true);
            $body = is_array($body) ? $body : [];

            $allowed = ['interested', 'not_answered', 'busy', 'switched_off', 'wrong_number', 'callback_requested', 'not_interested'];
            $outcome = $this->bodyValue($body, 'outcome');
            if (!in_array($outcome, $allowed, true)) {
                $this->jsonError('Invalid outcome', 400);
            }

            $stmt = $this->db->prepare("SELECT id FROM leads WHERE id = ? AND assigned_to = ? AND tenant_id = ? AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$leadId, $userId, $tid]);
            if (!$stmt->fetchColumn()) {
                $this->jsonError('Lead not found or not assigned to you', 404);
            }

            $duration = (int) $this->bodyValue($body, 'duration', '0');
            $notes = trim($this->bodyValue($body, 'notes'));

            $ins = $this->db->prepare("
                INSERT INTO call_logs (lead_id, agent_id, call_type, status, duration, notes, call_time)
                VALUES (?, ?, 'telecaller_portal', ?, ?, ?, ?)
            ");
            $ins->execute([$leadId, $this->resolveCallAgentId($userId), $outcome, $duration, $notes, date('Y-m-d H:i:s')]);

            $statusMap = ['interested' => 'qualified', 'callback_requested' => 'follow_up', 'not_interested' => 'closed_lost'];
            if (isset($statusMap[$outcome])) {
                $upd = $this->db->prepare("UPDATE leads SET status = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                $upd->execute([$statusMap[$outcome], $leadId, $tid]);
            }

            if ($outcome === 'callback_requested') {
                try {
                    $task = $this->db->prepare("
                        INSERT INTO crm_tasks (tenant_id, lead_id, assigned_to, created_by, task_type, title, description, priority, status, due_date, due_time)
                        VALUES (?, ?, ?, ?, 'follow_up', 'Callback follow-up', 'Telecaller logged callback_requested outcome; follow up with lead tomorrow.', 'medium', 'pending', ?, NULL)
                    ");
                    $task->execute([$tid, $leadId, $userId, $userId, date('Y-m-d', strtotime('+1 day'))]);
                } catch (\Throwable $e) {
                    error_log('MobileTelecallerApiController::logOutcome callback follow-up failed: ' . $e->getMessage());
                }
                try {
                    $fu = $this->db->prepare("
                        INSERT INTO followups (tenant_id, lead_id, assigned_to, followup_type, followup_date, notes, status)
                        VALUES (?, ?, ?, 'call', ?, 'Callback requested via telecaller desk (call outcome logged).', 'pending')
                    ");
                    $fu->execute([$tid, $leadId, $userId, date('Y-m-d', strtotime('+1 day'))]);
                } catch (\Throwable $e) {
                    error_log('MobileTelecallerApiController::logOutcome followups-row failed: ' . $e->getMessage());
                }
            }

            $act = $this->db->prepare("
                INSERT INTO lead_activities (lead_id, activity_type, description, created_by, tenant_id)
                VALUES (?, 'note', ?, ?, ?)
            ");
            $act->execute([$leadId, '[telecaller] Call outcome: ' . $outcome, $userId, $tid]);

            $this->jsonSuccess(['outcome' => $outcome, 'lead_id' => $leadId], 'Call outcome logged: ' . $outcome);
        } catch (\Throwable $e) {
            error_log(basename(__FILE__).' error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }
}