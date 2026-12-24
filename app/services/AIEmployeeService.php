<?php

namespace App\Services;

use App\Core\Database\Database;

/**
 * AIEmployeeService — named AI staff worker.
 *
 * Employees (ai_employees) claim pending tasks (ai_employee_tasks), act on
 * them via FreeAIEngines + DB, log to lead_activities, and complete with a
 * result. Admin enables/disables via the desk (/admin/ai-employee).
 */
class AIEmployeeService
{
    /** Minutes after which a 'claimed' task is considered abandoned and reset to pending. */
    public const STALE_CLAIM_MINUTES = 15;

    private $db;
    private array $lastTaskPayload = [];
    /** Engine/model/fallback audit of the last aiSummary() call. */
    private array $lastAiMeta = ['engine' => 'none', 'model' => '', 'fallback' => false];
    /** One stale-claim recovery per PHP process is enough. */
    private static bool $claimsRecovered = false;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Tenant predicate for ai_employees (tenant_id rollout 2026-12-22): a
     * real tenant is always scoped, the company tenant (1) keeps its
     * all-rows view - the app-wide convention.
     *
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function tenantWhere(): array
    {
        $tid = 0;
        if (class_exists('\App\Core\Middleware\TenantContext')) {
            try {
                $tid = (int)\App\Core\Middleware\TenantContext::getId();
            } catch (\Throwable $e) {
                $tid = 0;
            }
        }
        if ($tid <= 1) {
            return ['', []];
        }
        return [' AND tenant_id = ?', [$tid]];
    }

    public function getEmployee(int $id): ?array
    {
        [$tSql, $tParams] = $this->tenantWhere();
        $row = $this->db->fetch("SELECT * FROM ai_employees WHERE id = ?{$tSql}", array_merge([$id], $tParams));
        return $row ?: null;
    }

    public function setStatus(int $id, string $status): void
    {
        if (!in_array($status, ['active', 'paused', 'offline'], true)) {
            $status = 'paused';
        }
        [$tSql, $tParams] = $this->tenantWhere();
        $this->db->execute("UPDATE ai_employees SET status = ?, last_active = IF(? = 'active', NOW(), NULL) WHERE id = ?{$tSql}", array_merge([$status, $status, $id], $tParams));
    }

    /** Task types an admin may enable per employee (backlog #13).
     *  '*_report' is a wildcard entry matching any analyst *_report type. */
    public const TASK_TYPES = ['qualify_lead', 'followup_draft', 'notify_stale', 'handoff', 'social_draft', '*_report'];

    /**
     * Enabled task types from the employee scope JSON, or null when the
     * employee is unrestricted. Absent/empty/invalid = allow-all (legacy
     * behaviour for every pre-existing employee); an empty list is never
     * stored, it means "no restriction".
     */
    public function enabledTaskTypes(?array $employee): ?array
    {
        if (!$employee) {
            return null;
        }
        $scope = json_decode((string) ($employee['scope'] ?? ''), true);
        if (!is_array($scope) || !isset($scope['enabled_task_types']) || !is_array($scope['enabled_task_types'])) {
            return null;
        }
        $types = array_values(array_filter($scope['enabled_task_types'], 'is_string'));
        return $types === [] ? null : $types;
    }

    public function employeeAllowsType(array $employee, string $type): bool
    {
        $enabled = $this->enabledTaskTypes($employee);
        if ($enabled === null) {
            return true;
        }
        if (in_array($type, $enabled, true)) {
            return true;
        }
        return str_ends_with($type, '_report') && in_array('*_report', $enabled, true);
    }

    /**
     * Set (or clear) an employee's enabled task types inside the existing
     * scope JSON — zero schema change. Empty selection clears the key
     * (unrestricted), never stores [].
     */
    public function setEnabledTaskTypes(int $id, array $types): bool
    {
        $employee = $this->getEmployee($id);
        if (!$employee) {
            return false;
        }
        $clean = [];
        foreach ($types as $t) {
            if (is_string($t) && in_array($t, self::TASK_TYPES, true) && !in_array($t, $clean, true)) {
                $clean[] = $t;
            }
        }
        $scope = json_decode((string) ($employee['scope'] ?? ''), true);
        if (!is_array($scope)) {
            $scope = [];
        }
        if ($clean === []) {
            unset($scope['enabled_task_types']);
        } else {
            $scope['enabled_task_types'] = $clean;
        }
        $this->db->execute("UPDATE ai_employees SET scope = ? WHERE id = ?" . $this->tenantWhere()[0], array_merge([json_encode($scope), $id], $this->tenantWhere()[1]));
        return true;
    }

    /** First active employee with the given role, or null. */
    public function findActiveByRole(string $role): ?array
    {
        [$tSql, $tParams] = $this->tenantWhere();
        $row = $this->db->fetch("SELECT * FROM ai_employees WHERE role = ? AND status = 'active'{$tSql} ORDER BY id ASC LIMIT 1", array_merge([$role], $tParams));
        return $row ?: null;
    }

    /**
     * First active employee allowed to run the given task type, or null.
     * When $preferredRole is given, role-matching employees win first
     * (so producers keep their intended chain: qualifier/followup/finance),
     * falling back to any other active employee who accepts the type.
     */
    public function findActiveForTaskType(string $type, ?string $preferredRole = null): ?array
    {
        [$tSql, $tParams] = $this->tenantWhere();
        $rows = $this->db->fetchAll("SELECT * FROM ai_employees WHERE status = 'active'{$tSql} ORDER BY id ASC", $tParams) ?: [];
        if ($preferredRole !== null && $preferredRole !== '') {
            foreach ($rows as $row) {
                if (($row['role'] ?? '') === $preferredRole && $this->employeeAllowsType($row, $type)) {
                    return $row;
                }
            }
        }
        foreach ($rows as $row) {
            if ($this->employeeAllowsType($row, $type)) {
                return $row;
            }
        }
        return null;
    }

    /**
     * First active employee with exactly the given role that accepts the
     * task type. Unlike findActiveForTaskType() there is NO cross-role
     * fallback — money-adjacent work must never drift to another seat.
     */
    public function findActiveByRoleForType(string $role, string $type): ?array
    {
        [$tSql, $tParams] = $this->tenantWhere();
        $rows = $this->db->fetchAll(
            "SELECT * FROM ai_employees WHERE role = ? AND status = 'active'{$tSql} ORDER BY id ASC",
            array_merge([$role], $tParams)
        ) ?: [];
        foreach ($rows as $row) {
            if ($this->employeeAllowsType($row, $type)) {
                return $row;
            }
        }
        return null;
    }

    /**
     * Role a money-adjacent task must run on, or null when any seat may run
     * it. EMI nudges (notify_stale carrying a schedule_id) are money-adjacent:
     * only a finance seat may prepare them.
     */
    public function requiredRoleForTask(array $task): ?string
    {
        $type = (string) ($task['type'] ?? '');
        $payload = json_decode((string) ($task['payload'] ?? ''), true) ?: [];
        if ($type === 'notify_stale' && !empty($payload['schedule_id'])) {
            return 'finance';
        }
        return null;
    }

    /**
     * Whether this seat may execute this task under the role policy.
     *
     * @return array{allowed: bool, reason: string}
     */
    public function seatMayRunTask(array $employee, array $task): array
    {
        $required = $this->requiredRoleForTask($task);
        $role = (string) ($employee['role'] ?? '');
        if ($required === null || $role === $required) {
            return ['allowed' => true, 'reason' => ''];
        }
        $seat = (string) ($employee['name'] ?? ('#' . (int) ($employee['id'] ?? 0)));
        return [
            'allowed' => false,
            'reason' => "Role policy: {$task['type']} task #" . (int) ($task['id'] ?? 0)
                . " is money-adjacent and may run only on the {$required} seat; {$seat} ({$role}) refused. Task left pending.",
        ];
    }

    public function enqueue(int $employeeId, string $type, ?int $leadId, array $payload, bool $needsApproval = false): int
    {
        // Human-in-the-loop gate (2026-12-07): admin-manual enqueues carry
        // payload._approval and a worker must never claim them until an
        // admin approves via the desk. System-generated tasks (cron
        // pre-pass, handoffs, site-visit drafts) pass needsApproval=false
        // and keep the trusted auto-run flow — their handlers are note/
        // draft-only with no external sends.
        if ($needsApproval) {
            $payload['_approval'] = ['required' => true, 'status' => 'pending', 'by' => null, 'at' => null];
        }
        // Task-type configuration gate (#13): an employee restricted via
        // scope.enabled_task_types refuses other types at enqueue time.
        // Returns 0 so callers can tell "queued" from "refused".
        $employee = $this->getEmployee($employeeId);
        if (!$employee || !$this->employeeAllowsType($employee, $type)) {
            error_log("AIEmployeeService::enqueue refused type={$type} for employee_id={$employeeId} (missing or task type disabled)");
            return 0;
        }
        // Tenant rollout (2026-12-22): a task belongs to its employee's tenant.
        $taskTenant = isset($employee['tenant_id']) ? (int)$employee['tenant_id'] : 1;
        $this->db->execute(
            "INSERT INTO ai_employee_tasks (tenant_id, employee_id, type, lead_id, payload, status) VALUES (?, ?, ?, ?, ?, 'pending')",
            [$taskTenant, $employeeId, $type, $leadId, json_encode($payload ?: new \stdClass())]
        );
        $insertRow = $this->db->fetchOne("SELECT LAST_INSERT_ID() as id");
        return (int) ($insertRow['id'] ?? 0);
    }

    /** True when the lead exists and is not soft-deleted. */
    public function leadIsLive(int $leadId): bool
    {
        if ($leadId <= 0) {
            return false;
        }
        [$tSql, $tParams] = $this->tenantWhere();
        $row = $this->db->fetch("SELECT id FROM leads WHERE id = ? AND deleted_at IS NULL{$tSql}", array_merge([$leadId], $tParams));
        return (bool) $row;
    }

    /**
     * Move an open pending task to another seat (e.g. EMI work stuck on a
     * telecaller back to the finance seat). Tenant-scoped, pending only.
     */
    public function reassignOpenTask(int $taskId, int $employeeId): bool
    {
        if ($taskId <= 0 || $employeeId <= 0) {
            return false;
        }
        [$tSql, $tParams] = $this->tenantWhere();
        $stmt = $this->db->execute(
            "UPDATE ai_employee_tasks SET employee_id = ? WHERE id = ? AND status = 'pending'{$tSql}",
            array_merge([$employeeId, $taskId], $tParams)
        );
        return $stmt->rowCount() === 1;
    }

    /**
     * Id of an already-open (pending/claimed) task that duplicates this one,
     * or null. Duplicate keys, in order: same followup_id, same schedule_id,
     * same lead_id for the same task type.
     */
    public function findOpenDuplicate(string $type, int $leadId, array $payload = []): ?int
    {
        [$tSql, $tParams] = $this->tenantWhere();
        $rows = $this->db->fetchAll(
            "SELECT id, lead_id, payload FROM ai_employee_tasks WHERE type = ? AND status IN ('pending','claimed'){$tSql} ORDER BY id ASC",
            array_merge([$type], $tParams)
        ) ?: [];
        $followupId = (int) ($payload['followup_id'] ?? 0);
        $scheduleId = (int) ($payload['schedule_id'] ?? 0);
        foreach ($rows as $row) {
            $p = json_decode((string) ($row['payload'] ?? ''), true) ?: [];
            if ($followupId > 0 && (int) ($p['followup_id'] ?? 0) === $followupId) {
                return (int) $row['id'];
            }
            if ($scheduleId > 0 && (int) ($p['schedule_id'] ?? 0) === $scheduleId) {
                return (int) $row['id'];
            }
            if ($leadId > 0 && (int) ($row['lead_id'] ?? 0) === $leadId) {
                return (int) $row['id'];
            }
        }
        return null;
    }

    /**
     * Atomically claim one pending task. The conditional UPDATE + rowCount
     * is the lock: two workers racing for the same row, exactly one wins.
     */
    public function claimTask(int $taskId): bool
    {
        [$tSql, $tParams] = $this->tenantWhere();
        $stmt = $this->db->execute(
            "UPDATE ai_employee_tasks SET status = 'claimed', claimed_at = NOW() WHERE id = ? AND status = 'pending'{$tSql}",
            array_merge([$taskId], $tParams)
        );
        return $stmt->rowCount() === 1;
    }

    /**
     * Reset abandoned 'claimed' tasks (worker crash / timeout) back to
     * pending so the queue can never lose a task. Returns rows recovered.
     */
    public function recoverStaleClaims(int $minutes = 0): int
    {
        $minutes = $minutes > 0 ? $minutes : self::STALE_CLAIM_MINUTES;
        $cutoff = date('Y-m-d H:i:s', time() - $minutes * 60);
        // result is JSON-constrained (CHECK json_valid) — write a JSON note and
        // never destroy an existing result.
        $note = json_encode(['recovered_from_claim' => true, 'minutes' => $minutes, 'at' => date('Y-m-d H:i:s')]);
        [$tSql, $tParams] = $this->tenantWhere();
        $stmt = $this->db->execute(
            "UPDATE ai_employee_tasks
                SET status = 'pending', claimed_at = NULL,
                    result = CASE WHEN result IS NULL THEN ? ELSE result END
              WHERE status = 'claimed' AND claimed_at IS NOT NULL AND claimed_at < ?{$tSql}",
            array_merge([$note], [$cutoff], $tParams)
        );
        return $stmt->rowCount();
    }

    /**
     * Recompute workload from reality: open (pending + claimed) task count.
     * Worker-side only (cron / runNext) — GET pages must never mutate, so the
     * desk displays openTaskCounts() instead of writing here.
     */
    public function refreshWorkload(?int $employeeId = null): void
    {
        [$tSql, $tParams] = $this->tenantWhere();
        $openCount = "(SELECT COUNT(*) FROM ai_employee_tasks t WHERE t.employee_id = ai_employees.id AND t.status IN ('pending','claimed'))";
        if ($employeeId !== null && $employeeId > 0) {
            $this->db->execute("UPDATE ai_employees SET workload = {$openCount} WHERE id = ?{$tSql}", array_merge([$employeeId], $tParams));
            return;
        }
        $this->db->execute("UPDATE ai_employees SET workload = {$openCount} WHERE 1=1{$tSql}", $tParams);
    }

    /**
     * Live open-task count per employee id, for read-only display.
     *
     * @return array<int, int>
     */
    public function openTaskCounts(): array
    {
        [$tSql, $tParams] = $this->tenantWhere();
        $rows = $this->db->fetchAll(
            "SELECT employee_id, COUNT(*) AS n FROM ai_employee_tasks WHERE status IN ('pending','claimed'){$tSql} GROUP BY employee_id",
            $tParams
        ) ?: [];
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['employee_id']] = (int) $r['n'];
        }
        return $out;
    }

    /**
     * Approval state embedded in a task payload ('pending'|'approved'|'rejected'),
     * or null when the task needs no approval (system-generated).
     */
    private function approvalState(array $task): ?string
    {
        $payload = json_decode((string) ($task['payload'] ?? ''), true);
        if (!is_array($payload) || empty($payload['_approval']['required'])) {
            return null;
        }
        return (string) ($payload['_approval']['status'] ?? 'pending');
    }

    private function taskIsRunnable(array $task): bool
    {
        $state = $this->approvalState($task);
        return $state === null || $state === 'approved';
    }

    /**
     * Approve a pending approval-gated task so the worker may claim it.
     */
    public function approveTask(int $taskId, int $adminId): bool
    {
        [$tSql, $tParams] = $this->tenantWhere();
        $task = $this->db->fetch("SELECT * FROM ai_employee_tasks WHERE id = ? AND status = 'pending'{$tSql}", array_merge([$taskId], $tParams));
        if (!$task || $this->approvalState($task) !== 'pending') {
            return false;
        }
        $payload = json_decode((string) ($task['payload'] ?? ''), true) ?: [];
        $payload['_approval'] = ['required' => true, 'status' => 'approved', 'by' => $adminId, 'at' => date('Y-m-d H:i:s')];
        $this->db->execute("UPDATE ai_employee_tasks SET payload = ? WHERE id = ?{$tSql}", array_merge([json_encode($payload), $taskId], $tParams));
        return true;
    }

    /**
     * Reject a pending approval-gated task: payload records the decision,
     * status moves to the existing terminal 'skipped' so no worker claims it.
     */
    public function rejectTask(int $taskId, int $adminId): bool
    {
        [$tSql, $tParams] = $this->tenantWhere();
        $task = $this->db->fetch("SELECT * FROM ai_employee_tasks WHERE id = ? AND status = 'pending'{$tSql}", array_merge([$taskId], $tParams));
        if (!$task || $this->approvalState($task) !== 'pending') {
            return false;
        }
        $payload = json_decode((string) ($task['payload'] ?? ''), true) ?: [];
        $payload['_approval'] = ['required' => true, 'status' => 'rejected', 'by' => $adminId, 'at' => date('Y-m-d H:i:s')];
        $this->db->execute(
            "UPDATE ai_employee_tasks SET status = 'skipped', payload = ?, result = ? WHERE id = ?{$tSql}",
            array_merge([json_encode($payload), json_encode(['rejected_by' => $adminId]), $taskId], $tParams)
        );
        return true;
    }

    public function getQueue(int $employeeId = 0, int $limit = 50): array
    {
        $where = [];
        $params = [];
        if ($employeeId > 0) {
            $where[] = 't.employee_id = ?';
            $params[] = $employeeId;
        }
        [$tSql, $tParams] = $this->tenantWhere();
        if ($tSql !== '') {
            $where[] = 't.tenant_id = ?';
            $params[] = (int)$tParams[0];
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        return $this->db->fetchAll(
            "SELECT t.*, l.name AS lead_name, l.phone AS lead_phone
             FROM ai_employee_tasks t
             LEFT JOIN leads l ON l.id = t.lead_id AND l.deleted_at IS NULL
             $whereSql ORDER BY t.id DESC LIMIT ?",
            array_merge($params, [$limit])
        ) ?: [];
    }

    public function getStats(int $employeeId = 0): array
    {
        $where = [];
        $params = [];
        if ($employeeId > 0) {
            $where[] = 'employee_id = ?';
            $params[] = $employeeId;
        }
        [$tSql, $tParams] = $this->tenantWhere();
        if ($tSql !== '') {
            $where[] = 'tenant_id = ?';
            $params[] = (int)$tParams[0];
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $row = $this->db->fetchOne("SELECT
            COUNT(*) as total,
            SUM(status = 'pending') as pending,
            SUM(status = 'done') as done,
            SUM(status = 'failed') as failed
            FROM ai_employee_tasks $whereSql", $params) ?: [];
        $awaiting = 0;
        $approvalWhere = ["status = 'pending'"];
        $approvalParams = [];
        if ($employeeId > 0) {
            $approvalWhere[] = 'employee_id = ?';
            $approvalParams[] = $employeeId;
        }
        if ($tSql !== '') {
            $approvalWhere[] = 'tenant_id = ?';
            $approvalParams[] = (int)$tParams[0];
        }
        $pendingRows = $this->db->fetchAll(
            "SELECT payload FROM ai_employee_tasks WHERE " . implode(' AND ', $approvalWhere),
            $approvalParams
        ) ?: [];
        foreach ($pendingRows as $pr) {
            if ($this->approvalState($pr) === 'pending') {
                $awaiting++;
            }
        }
        return [
            'total' => (int) ($row['total'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
            'awaiting_approval' => $awaiting,
            'done' => (int) ($row['done'] ?? 0),
            'failed' => (int) ($row['failed'] ?? 0),
        ];
    }

    /**
     * Claim + run ONE pending task for an active employee. Returns result.
     */
    public function runNext(int $employeeId): array
    {
        $emp = $this->getEmployee($employeeId);
        if (!$emp || ($emp['status'] ?? '') !== 'active') {
            return ['success' => false, 'error' => 'Employee not active'];
        }
        if (!self::$claimsRecovered) {
            $this->recoverStaleClaims();
            self::$claimsRecovered = true;
        }
        // Approval gate: scan oldest pending tasks, claim the first runnable
        // one (system tasks always runnable; manual tasks only after approval).
        [$tSql, $tParams] = $this->tenantWhere();
        $candidates = $this->db->fetchAll("SELECT * FROM ai_employee_tasks WHERE employee_id = ? AND status = 'pending'{$tSql} ORDER BY id ASC LIMIT 10", array_merge([$employeeId], $tParams)) ?: [];
        $task = null;
        $blocked = [];
        foreach ($candidates as $cand) {
            // Task-type gate (#13): a queued-but-now-disabled type is skipped
            // (left pending), never executed and never failed.
            if (!$this->employeeAllowsType($emp, (string) ($cand['type'] ?? ''))) {
                continue;
            }
            if (!$this->taskIsRunnable($cand)) {
                continue;
            }
            // Role policy: money-adjacent tasks never run on a foreign seat.
            // The task stays pending and carries the reason in its result.
            $seat = $this->seatMayRunTask($emp, $cand);
            if (!$seat['allowed']) {
                $blocked[] = $seat['reason'];
                $this->db->execute(
                    "UPDATE ai_employee_tasks SET result = ? WHERE id = ? AND status = 'pending'{$tSql}",
                    array_merge([json_encode(['refused' => true, 'reason' => $seat['reason']]), $cand['id']], $tParams)
                );
                continue;
            }
            // Atomic claim: only one worker can flip pending -> claimed.
            if (!$this->claimTask((int) $cand['id'])) {
                $blocked[] = "Task #{$cand['id']} was claimed by another worker.";
                continue;
            }
            $task = $cand;
            break;
        }
        if (!$task) {
            if ($blocked) {
                return ['success' => false, 'error' => implode(' ', array_unique($blocked))];
            }
            return ['success' => false, 'error' => $candidates ? 'No runnable pending tasks (awaiting approval or task type disabled for this employee)' : 'No pending tasks'];
        }
        // A lead deleted after the task was queued must SKIP, not fail:
        // failing hides it as an error forever, skipping records the reason.
        $leadBoundTypes = ['qualify_lead', 'followup_draft', 'notify_stale'];
        $leadId = (int) ($task['lead_id'] ?? 0);
        if ($leadId > 0 && in_array((string) ($task['type'] ?? ''), $leadBoundTypes, true) && !$this->leadIsLive($leadId)) {
            $this->db->execute(
                "UPDATE ai_employee_tasks SET status = 'skipped', result = ?, completed_at = NOW() WHERE id = ? AND status = 'claimed'{$tSql}",
                array_merge([json_encode(['skipped' => true, 'reason' => 'Lead #' . $leadId . ' is missing or deleted']), $task['id']], $tParams)
            );
            $this->refreshWorkload($employeeId);
            return ['success' => true, 'task_id' => (int) $task['id'], 'skipped' => true, 'reason' => 'Lead missing or deleted'];
        }
        $this->db->execute("UPDATE ai_employees SET last_active = NOW() WHERE id = ?{$tSql}", array_merge([$employeeId], $tParams));

        try {
            $result = $this->executeTask($emp, $task);
            $this->db->execute(
                "UPDATE ai_employee_tasks SET status = 'done', result = ?, completed_at = NOW() WHERE id = ? AND status = 'claimed'{$tSql}",
                array_merge([json_encode($result), $task['id']], $tParams)
            );
            $this->refreshWorkload($employeeId);
            return ['success' => true, 'task_id' => (int) $task['id'], 'result' => $result];
        } catch (\Throwable $e) {
            $this->db->execute(
                "UPDATE ai_employee_tasks SET status = 'failed', result = ?, completed_at = NOW() WHERE id = ? AND status = 'claimed'{$tSql}",
                array_merge([json_encode(['error' => $e->getMessage()]), $task['id']], $tParams)
            );
            $this->refreshWorkload($employeeId);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function executeTask(array $emp, array $task): array
    {
        $this->lastTaskPayload = json_decode((string) ($task['payload'] ?? ''), true) ?: [];
        $type = $task['type'];
        $leadId = (int) ($task['lead_id'] ?? 0);

        if ($type === 'qualify_lead' && $leadId > 0) {
            return $this->qualifyLead($leadId, (int) $emp['id'], (string) ($emp['name'] ?? 'AI'));
        }
        if ($type === 'followup_draft' && $leadId > 0) {
            return $this->draftFollowup($leadId, (int) $emp['id']);
        }
        if ($type === 'notify_stale' && $leadId > 0) {
            return $this->notifyStale($leadId, (int) $emp['id']);
        }
        if ($type === 'notify_stale' && !empty($this->lastTaskPayload['schedule_id'])) {
            return $this->notifyEmiDue((int) $this->lastTaskPayload['schedule_id'], (int) $emp['id']);
        }
        if ($type === 'social_draft') {
            $svc = new \App\Services\SocialMediaService();
            $res = $svc->generateDrafts(3, false);
            return [
                'drafts_created' => (int) ($res['created'] ?? 0),
                'engine' => (string) ($res['engine'] ?? 'none'),
                'reason' => (string) ($res['reason'] ?? ''),
            ];
        }
        if ($type === 'handoff') {
            return $this->handoff($emp, $task);
        }
        if (str_ends_with($type, '_report')) {
            return $this->analystReport($emp, $type);
        }
        throw new \RuntimeException("Unknown task type: $type");
    }

    /**
     * Role handoff: telecaller -> qualifier -> followup chain.
     * Telecaller "qualifies" a call outcome, then queues Vivaan (qualifier)
     * for scoring note, which on done queues Sahil (followup) draft.
     */
    private function handoff(array $emp, array $task): array
    {
        $payload = json_decode((string) ($task['payload'] ?? ''), true) ?: [];
        $fromRole = $payload['from_role'] ?? $emp['role'];
        $leadId = (int) ($task['lead_id'] ?? 0);
        $nextRole = match ($fromRole) {
            'telecaller' => 'qualifier',
            'qualifier' => 'followup',
            default => null,
        };
        if ($nextRole === null || $leadId <= 0) {
            return ['handed_off' => false, 'reason' => 'chain end or no lead'];
        }
        $nextType = match ($nextRole) {
            'qualifier' => 'qualify_lead',
            'followup' => 'followup_draft',
        };
        $next = null;
        [$tSql, $tParams] = $this->tenantWhere();
        $roleRows = $this->db->fetchAll("SELECT * FROM ai_employees WHERE role = ? AND status = 'active'{$tSql} ORDER BY id ASC", array_merge([$nextRole], $tParams)) ?: [];
        foreach ($roleRows as $row) {
            if ($this->employeeAllowsType($row, $nextType)) {
                $next = $row;
                break;
            }
        }
        if (!$next) {
            return ['handed_off' => false, 'reason' => "no active $nextRole employee accepting $nextType task"];
        }
        $queuedId = $this->enqueue((int) $next['id'], $nextType, $leadId, ['from_role' => $fromRole]);
        if ($queuedId <= 0) {
            return ['handed_off' => false, 'reason' => "next employee ({$next['name']}) does not accept $nextType task"];
        }
        return ['handed_off' => true, 'to_employee' => $next['name'], 'task_id' => $queuedId];
    }

    /**
     * C-suite analyst reports: real read-only snapshots (no AI call, no writes).
     */
    private function analystReport(array $emp, string $type): array
    {
        $role = $emp['role'];
        $snapshot = [];
        // fetchColumn, not (int)fetchOne(): casting a ROW ARRAY to int is always
        // 1, so every count used to render as "1" (e.g. plots 1 of 610).
        if ($role === 'ceo_analyst') {
            $snapshot['plots'] = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM plots");
            $snapshot['leads_live'] = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM leads WHERE deleted_at IS NULL");
            $snapshot['open_followups'] = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM followups WHERE status = 'pending'");
        } elseif ($role === 'cfo_analyst') {
            $snapshot['payments_30d'] = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM payments WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)");
            $snapshot['collected_30d'] = (float) $this->db->fetchColumn("SELECT COALESCE(SUM(amount),0) FROM payments WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)");
            $snapshot['wallet_credits_30d'] = (float) $this->db->fetchColumn("SELECT COALESCE(SUM(amount),0) FROM wallet_transactions WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)");
        } elseif ($role === 'cto_analyst') {
            $snapshot['tables'] = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()");
            [$reportTenantSql, $reportTenantParams] = $this->tenantWhere();
            $snapshot['ai_employees'] = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM ai_employees WHERE 1=1{$reportTenantSql}", $reportTenantParams);
            $snapshot['pending_tasks'] = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM ai_employee_tasks WHERE status = 'pending'{$reportTenantSql}", $reportTenantParams);
        } elseif ($role === 'coo_analyst') {
            $snapshot['stale_leads_30d'] = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM leads WHERE deleted_at IS NULL AND updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY) AND status NOT IN ('closed_won','closed_lost')");
            $snapshot['available_plots'] = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM plots WHERE status = 'available'");
        }
        return ['report' => $type, 'snapshot' => $snapshot];
    }

    private function qualifyLead(int $leadId, int $employeeId, string $employeeName): array
    {
        $lead = $this->db->fetch("SELECT id, name, phone, status, budget FROM leads WHERE id = ? AND deleted_at IS NULL", [$leadId]);
        if (!$lead) {
            throw new \RuntimeException('Lead not found');
        }
        $summary = $this->aiSummary(
            "Lead {$lead['name']}, phone {$lead['phone']}, status {$lead['status']}, budget " . ($lead['budget'] ?? 'unknown') .
            ". Write one short qualification note (ready for call? interested?) in Hindi-English mix, under 20 words."
        );
        // Persona = the seat that actually executed, never a hardcoded name.
        $this->db->execute(
            "INSERT INTO lead_activities (lead_id, activity_type, description, created_by) VALUES (?, 'note', ?, ?)",
            [$leadId, '[' . $employeeName . '] ' . $summary, $employeeId]
        );
        return ['qualified' => true, 'note' => $summary, 'ai' => $this->lastAiMeta];
    }

    private function draftFollowup(int $leadId, int $employeeId): array
    {
        $lead = $this->db->fetch("SELECT id, name, phone FROM leads WHERE id = ? AND deleted_at IS NULL", [$leadId]);
        if (!$lead) {
            throw new \RuntimeException('Lead not found');
        }
        $noc = !empty($this->lastTaskPayload['noc_hint'] ?? null);
        $hint = $noc ? ' Visit ke baad NOC/Documents ready rahe — pure paperwork SRO tak approve ho jayega.' : '';
        $draft = $this->aiSummary(
            "Write a short WhatsApp follow-up message for real-estate lead {$lead['name']} who viewed plots in Gorakhpur. Polite, 2 lines, Hindi-English mix, no price promise.$hint"
        );
        return [
            'drafted' => true,
            'message' => $draft,
            'phone' => (string) ($lead['phone'] ?? ''),
            'lead_name' => (string) ($lead['name'] ?? ''),
            'ai' => $this->lastAiMeta,
        ];
    }

    /**
     * Stale-lead nudge: create a real in-app notification for the lead's
     * assigned staff member, or for admins (user_id NULL) when unassigned.
     * Never throws because of a notification failure - the DB insert is
     * best-effort and its outcome is reported honestly.
     *
     * @return array{notified:bool, recipient:?int, assigned_to:?int, action_url:string}
     */
    private function notifyStale(int $leadId, int $employeeId): array
    {
        $lead = $this->db->fetch("SELECT id, name, assigned_to FROM leads WHERE id = ? AND deleted_at IS NULL", [$leadId]);
        if (!$lead) {
            throw new \RuntimeException('Lead not found');
        }

        $assignedTo = !empty($lead['assigned_to']) ? (int) $lead['assigned_to'] : null;
        $recipient = $assignedTo; // null => admins (notifications.user_id IS NULL)
        $actionUrl = $this->leadActionUrl($leadId, $assignedTo);

        $leadLabel = trim((string) ($lead['name'] ?? '')) !== '' ? $lead['name'] : ('#' . $leadId);
        $message = $assignedTo !== null
            ? "Lead {$leadLabel} (#{$leadId}) is stale and needs follow-up."
            : "Stale lead {$leadLabel} (#{$leadId}) has no assignee - needs admin attention.";

        $notified = false;
        try {
            $notif = new \App\Services\NotificationService($this->db);
            $notified = $notif->notify('lead_stale', $message, $recipient, $actionUrl, 'Stale Lead Follow-up');
        } catch (\Throwable $e) {
            error_log('AIEmployeeService::notifyStale notification error: ' . $e->getMessage());
            $notified = false;
        }

        return [
            'notified'    => $notified,
            'recipient'   => $recipient,
            'assigned_to' => $assignedTo,
            'action_url'  => $actionUrl,
        ];
    }

    /**
     * Lead-detail URL the recipient can actually open. Staff portals have
     * their own lead pages, so resolve by role; admins (or unknown roles)
     * fall back to the admin lead page.
     */
    private function leadActionUrl(int $leadId, ?int $userId): string
    {
        if ($userId !== null) {
            try {
                $row = $this->db->fetch("SELECT role FROM users WHERE id = ?", [$userId]);
                $role = $row ? (string) ($row['role'] ?? '') : '';
            } catch (\Throwable $e) {
                $role = '';
            }
            switch ($role) {
                case 'agent':
                    return '/agent/leads/' . $leadId;
                case 'associate':
                    return '/associate/leads/' . $leadId;
                case 'employee':
                    return '/employee/leads/' . $leadId;
            }
        }
        return '/admin/leads/' . $leadId;
    }

    /**
     * EMI nudge: summarize one due installment and prepare a reminder draft.
     * Read-only by design — never marks anything paid, never sends anything.
     */
    private function notifyEmiDue(int $scheduleId, int $employeeId): array
    {
        $row = $this->db->fetch(
            "SELECT s.id, s.booking_id, s.installment_no, s.due_date, s.amount, s.paid_amount, s.status,
                    COALESCE(pb.customer_name, u.name) AS customer_name, u.phone
               FROM booking_payment_schedules s
               LEFT JOIN plot_bookings pb ON pb.id = s.booking_id
               LEFT JOIN users u ON u.id = pb.customer_id
              WHERE s.id = ? AND s.deleted_at IS NULL",
            [$scheduleId]
        );
        if (!$row) {
            throw new \RuntimeException('EMI installment not found');
        }
        $balance = round((float) $row['amount'] - (float) $row['paid_amount'], 2);
        $dueTs = strtotime((string) $row['due_date']) ?: time();
        $isOverdue = $dueTs < time();
        $daysOverdue = $isOverdue ? (int) floor((time() - $dueTs) / 86400) : 0;

        // Message style harvested from the archived EMICollectionAgent's
        // reminder template (it is the one useful piece that is not superseded).
        $draft = ($isOverdue ? 'OVERDUE PAYMENT' : 'UPCOMING EMI REMINDER') . "\n\n"
            . 'Dear ' . ($row['customer_name'] ?: 'customer') . ",\n"
            . 'Your EMI installment #' . $row['installment_no']
            . ' of Rs ' . number_format($balance, 2)
            . ' was due on ' . date('d M Y', $dueTs)
            . ($isOverdue ? ' (' . $daysOverdue . ' days overdue)' : '') . ".\n"
            . ($isOverdue ? 'Please clear it at the earliest to avoid further penalty.' : 'Please ensure timely payment.')
            . "\n- APS Dream Home";

        return [
            'draft_prepared' => true,
            'sent' => false,
            'schedule_id' => (int) $row['id'],
            'booking_id' => (int) $row['booking_id'],
            'customer' => $row['customer_name'] ?? null,
            'phone' => $row['phone'] ?? null,
            'due_date' => $row['due_date'],
            'overdue' => $isOverdue,
            'days_overdue' => $daysOverdue,
            'balance' => $balance,
            'draft' => $draft,
        ];
    }

    /**
     * One AI summary with an honest audit trail: lastAiMeta records which
     * engine/model answered and whether the deterministic fallback text was
     * used (fallback=true), so task results never look AI-generated when
     * every provider failed.
     */
    private function aiSummary(string $prompt): string
    {
        $this->lastAiMeta = ['engine' => 'none', 'model' => '', 'fallback' => true];
        try {
            $engines = \App\Services\AI\FreeAIEngines::getInstance();
            $out = $engines->generate($prompt, ['max_tokens' => 60, 'temperature' => 0.6]);
            $text = trim((string) ($out['text'] ?? ''));
            $this->lastAiMeta = [
                'engine' => (string) ($out['engine'] ?? 'unknown'),
                'model' => (string) ($out['model'] ?? ''),
                'fallback' => $text === '',
            ];
            if ($text !== '') {
                return $text;
            }
        } catch (\Throwable $e) {
            $this->lastAiMeta['error'] = $e->getMessage();
        }
        return 'Checked lead details — needs manual follow-up.';
    }
}
