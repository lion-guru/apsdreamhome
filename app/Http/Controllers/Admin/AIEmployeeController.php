<?php

namespace App\Http\Controllers\Admin;

use App\Services\AIEmployeeService;

class AIEmployeeController extends AdminController
{
    private $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new AIEmployeeService();
    }

    public function index()
    {
        $this->requireAdmin();
        $db = \App\Core\Database\Database::getInstance();
        [$tSql, $tParams] = $this->tenantWhere();
        $employees = $db->fetchAll("SELECT * FROM ai_employees WHERE 1=1{$tSql} ORDER BY id", $tParams) ?: [];
        // Workload is derived, not a monotonic counter: show the live open-task
        // count (read-only; the stored column is refreshed by the worker).
        $openCounts = $this->service->openTaskCounts();
        foreach ($employees as &$employee) {
            $employee['workload'] = $openCounts[(int) $employee['id']] ?? 0;
        }
        unset($employee);
        $stats = $this->service->getStats();
        $queue = $this->service->getQueue(0, 50);

        // Aging signal: the queue can hold tasks for weeks unnoticed.
        $oldestPendingDays = 0;
        $now = time();
        foreach ($queue as $taskRow) {
            if (!in_array($taskRow['status'] ?? '', ['pending', 'claimed'], true)) {
                continue;
            }
            $created = strtotime((string) ($taskRow['created_at'] ?? ''));
            if ($created !== false) {
                $oldestPendingDays = max($oldestPendingDays, (int) floor(($now - $created) / 86400));
            }
        }

        return $this->render('admin/ai_employee/index', [
            'page_title' => 'AI Employee Desk',
            'employees' => $employees,
            'stats' => $stats,
            'queue' => $queue,
            'oldest_pending_days' => $oldestPendingDays,
        ]);
    }

    public function setStatus($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $this->service->setStatus((int) $id, $_POST['status'] ?? 'paused');
        if (method_exists($this, 'setFlash')) {
            $this->setFlash('success', 'Employee status updated');
        }
        header('Location: ' . (defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') . '/admin/ai-employee');
        exit;
    }

    public function enqueueLead()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $employeeId = (int) ($_POST['employee_id'] ?? 0);
        $type = $_POST['type'] ?? 'qualify_lead';
        $leadId = (int) ($_POST['lead_id'] ?? 0);
        if (!in_array($type, ['qualify_lead', 'followup_draft', 'notify_stale'], true)) {
            $type = 'qualify_lead';
        }
        if ($employeeId > 0 && $leadId > 0) {
            // Human-in-the-loop: desk-enqueued tasks wait for explicit
            // approval before any worker (cron or Run now) may execute them.
            $taskId = $this->service->enqueue($employeeId, $type, $leadId, [], true);
            if (method_exists($this, 'setFlash')) {
                if ($taskId > 0) {
                    $this->setFlash('success', "Task queued for lead #$leadId — awaiting approval");
                } else {
                    $this->setFlash('error', "Not queued: that employee does not accept '$type' tasks (task-type configuration)");
                }
            }
        }
        header('Location: ' . (defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') . '/admin/ai-employee');
        exit;
    }

    public function approveTask($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $adminId = (int) ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
        $ok = $this->service->approveTask((int) $id, $adminId);
        $this->setFlash($ok ? 'success' : 'error', $ok ? 'Task approved — worker may run it' : 'Task not awaiting approval (or not found)');
        header('Location: ' . (defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') . '/admin/ai-employee');
        exit;
    }

    public function rejectTask($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $adminId = (int) ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
        $ok = $this->service->rejectTask((int) $id, $adminId);
        $this->setFlash($ok ? 'success' : 'error', $ok ? 'Task rejected — it will not run' : 'Task not awaiting approval (or not found)');
        header('Location: ' . (defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') . '/admin/ai-employee');
        exit;
    }

    public function retryTask($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        [$tSql, $tParams] = $this->tenantWhere();
        $adminId = (int) ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
        try {
            $stmt = $this->db->execute(
                "UPDATE ai_employee_tasks
                 SET status = 'pending', claimed_at = NULL, completed_at = NULL, result = ?
                 WHERE id = ? AND status = 'failed'{$tSql}",
                array_merge([json_encode(['retried_by' => $adminId, 'retried_at' => date('Y-m-d H:i:s')]), (int) $id], $tParams)
            );
            $ok = $stmt->rowCount() === 1;
            $this->setFlash($ok ? 'success' : 'error', $ok ? 'Task re-queued for the worker' : 'Only failed tasks can be retried');
        } catch (\Throwable $e) {
            error_log('AIEmployeeController::retryTask: ' . $e->getMessage());
            $this->setFlash('error', 'Could not retry the task');
        }
        header('Location: ' . (defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') . '/admin/ai-employee');
        exit;
    }

    /**
     * Queue a snapshot report for a C-suite analyst seat (read-only counts).
     * Reports have no producer otherwise, so the seat would never run.
     */
    public function runReport($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $emp = $this->service->getEmployee((int) $id);
        $roleTypeMap = [
            'ceo_analyst' => 'ceo_report',
            'cto_analyst' => 'cto_report',
            'cfo_analyst' => 'cfo_report',
            'coo_analyst' => 'coo_report',
        ];
        $type = $emp ? ($roleTypeMap[$emp['role'] ?? ''] ?? '') : '';
        if (!$emp || $type === '') {
            $this->setFlash('error', 'This seat has no report task type.');
        } else {
            $taskId = $this->service->enqueue((int) $id, $type, null, [], false);
            $this->setFlash($taskId > 0 ? 'success' : 'error', $taskId > 0
                ? 'Report task queued - press Run next or wait for the worker'
                : 'Could not queue the report task');
        }
        header('Location: ' . (defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') . '/admin/ai-employee');
        exit;
    }

    public function updateTaskTypes($id)    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $types = $_POST['task_types'] ?? [];
        if (!is_array($types)) {
            $types = [];
        }
        $ok = $this->service->setEnabledTaskTypes((int) $id, $types);
        $this->setFlash($ok ? 'success' : 'error', $ok
            ? 'Task-type access updated (no boxes ticked = employee accepts all task types)'
            : 'Employee not found');
        header('Location: ' . (defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') . '/admin/ai-employee');
        exit;
    }

    public function runNow($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $r = $this->service->runNext((int) $id);
        if (method_exists($this, 'setFlash')) {
            $this->setFlash($r['success'] ? 'success' : 'error', $r['success'] ? 'Task completed' : ($r['error'] ?? 'Failed'));
        }
        header('Location: ' . (defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') . '/admin/ai-employee');
        exit;
    }
}
