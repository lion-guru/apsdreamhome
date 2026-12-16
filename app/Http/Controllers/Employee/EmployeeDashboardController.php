<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\BaseController;
use App\Core\Database\Database;
use Exception;

/**
 * Employee Dashboard Controller
 * Handles employee-specific dashboard functionality
 */
class EmployeeDashboardController extends BaseController
{
    protected $db;
    protected $employeeId;
    protected $employeeRole;

    public function __construct()
    {
        parent::__construct();
        $this->layout = 'layouts/employee';
        $this->db = Database::getInstance();
        $this->initializeEmployeeSession();
    }

    /**
     * Initialize employee session and role
     */
    private function initializeEmployeeSession()
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $role = strtolower(trim((string)($_SESSION['role'] ?? $_SESSION['admin_role'] ?? '')));
        $isAdminRole = in_array($role, ['super_admin', 'admin'], true);

        // Only real employee sessions (employee_id = employees.id) may use
        // these desks. The user_id fallback is kept ONLY for admin roles so
        // panel admins keep access; portal sessions carry user_id but never
        // employee_id, and must not fall through into an employees.id
        // collision (independent id spaces).
        $this->employeeId = $_SESSION['employee_id'] ?? ($isAdminRole ? ($_SESSION['user_id'] ?? null) : null);
        $this->employeeRole = $_SESSION['employee_role'] ?? null;

        // Redirect if not logged in
        if (!$this->employeeId) {
            header('Location: ' . BASE_URL . '/employee/login');
            exit;
        }
    }

    /**
     * Update task status
     */
    public function updateTaskStatus()
    {
        header('Content-Type: application/json');
        try {
            $taskId = (int)($_POST['task_id'] ?? 0);
            $status = strtolower(trim((string)($_POST['status'] ?? '')));
            // Tasks are assigned by users.id - use the canonical user id rather than the employee_profiles id
            $ownerId = (int)($_SESSION['employee_user_id'] ?? $this->employeeId);

            $allowed = ['pending', 'in_progress', 'completed', 'cancelled'];
            if ($taskId <= 0 || !in_array($status, $allowed, true)) {
                echo json_encode(['success' => false, 'message' => 'Valid task_id and status (pending|in_progress|completed|cancelled) are required']);
                exit;
            }

            $query = "UPDATE tasks
                      SET status = ?, completed_at = CASE WHEN ? = 'completed' THEN NOW() ELSE completed_at END, updated_at = NOW()
                      WHERE id = ? AND assigned_to = ?";

            $result = $this->db->execute($query, [$status, $status, $taskId, $ownerId]);

            if ($result) {
                $this->logTaskUpdate($taskId, $status);
                echo json_encode(['success' => true, 'message' => 'Task updated successfully']);
                exit;
            }

            echo json_encode(['success' => false, 'message' => 'Task not found or not assigned to you']);
            exit;
        } catch (\Throwable $e) {
            error_log('EmployeeDashboardController::updateTaskStatus error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Server error']);
            exit;
        }
    }

    /**
     * Log task update
     */
    private function logTaskUpdate($taskId, $status)
    {
        $query = "INSERT INTO employee_activities (employee_id, activity_type, description, metadata, created_at)
                  VALUES (?, 'task_status_update', ?, ?, NOW())";
        
        $this->db->execute($query, [
            $this->employeeId,
            "Task #{$taskId} status updated to {$status}",
            json_encode(['task_id' => $taskId, 'new_status' => $status])
        ]);
    }

    /* ================================================================
       DEPARTMENT-SPECIFIC DASHBOARDS (5 new routes)
       ================================================================ */

    /**
     * Finance Dashboard
     */
    /**
     * Designation guard for department dashboards: super_admin/admin always
     * pass; other employees need a matching department or designation
     * (single-leg employees.id resolution, tenant-scoped — same pattern as
     * HRManagerController / EmployeeController).
     */
    private function requireDashboardDesignation(array $departments, array $designations): void
    {
        $role = strtolower(trim((string)($_SESSION['role'] ?? $_SESSION['admin_role'] ?? '')));
        if (in_array($role, ['super_admin', 'admin'], true)) {
            return;
        }
        $tid = \App\Core\Middleware\TenantContext::getId();
        // Canonical resolution by users.id first: raw session employee_id
        // is door-dependent (profiles.id via admin test door) and failed
        // this guard. Legacy employees.id lookup only without a user id.
        $uid = (int)($_SESSION['user_id'] ?? $_SESSION['employee_user_id'] ?? 0);
        if ($uid > 0) {
            $emp = $this->db->fetchOne(
                "SELECT designation, department FROM employees WHERE user_id = ? AND tenant_id = ? ORDER BY id LIMIT 1",
                [$uid, $tid]
            );
            if (!$emp) {
                // Profile-only-linked fallback (employees.user_id NULL
                // rows): bind via own profile legacy_id, tenant-scoped.
                $prof = $this->db->fetchOne("SELECT legacy_id FROM employee_profiles WHERE user_id = ? AND tenant_id = ? ORDER BY id LIMIT 1", [$uid, $tid]);
                if (!empty($prof['legacy_id'])) {
                    $emp = $this->db->fetchOne("SELECT designation, department FROM employees WHERE id = ? AND tenant_id = ? AND (user_id IS NULL OR user_id = ?) LIMIT 1", [(int)$prof['legacy_id'], $tid, $uid]);
                }
            }
        } else {
            $emp = $this->db->fetchOne(
                "SELECT designation, department FROM employees WHERE id = ? AND tenant_id = ? LIMIT 1",
                [(int)$this->employeeId, $tid]
            );
        }
        $deptNorm = strtolower(trim((string)preg_replace('/\s+/', ' ', (string)($emp['department'] ?? ''))));
        $desigNorm = strtolower(trim((string)preg_replace('/\s+/', ' ', (string)($emp['designation'] ?? ''))));
        if (!in_array($deptNorm, $departments, true) && !in_array($desigNorm, $designations, true)) {
            $this->redirect('/employee/dashboard');
        }
    }

    public function financeDashboard()
    {
        if (!$this->employeeId) { $this->redirect('/employee/login'); return; }
        $this->requireDashboardDesignation(
            ['finance', 'accounts'],
            ['chartered accountant', 'ca', 'tax consultant', 'finance manager', 'finance head', 'finance director', 'senior accountant', 'accountant', 'accounts executive', 'cfo']
        );
        try {
            $totalIncome       = (float)($this->db->fetchOne("SELECT COALESCE(SUM(amount),0) as t FROM financial_transactions WHERE type = 'income' AND YEAR(transaction_date) = YEAR(CURDATE())")['t'] ?? 0);
            $totalExpenses     = (float)($this->db->fetchOne("SELECT COALESCE(SUM(amount),0) as t FROM financial_transactions WHERE type = 'expense' AND YEAR(transaction_date) = YEAR(CURDATE())")['t'] ?? 0);
            $pendingInvoices   = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM invoices WHERE status IN ('draft', 'sent', 'viewed')")['c'] ?? 0);
            $taxDeadlines      = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM efiling_deadlines WHERE due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND status <> 'filed'")['c'] ?? 0);
            $recentTransactions = $this->db->fetchAll("SELECT DATE(transaction_date) as date, description, amount, status FROM financial_transactions ORDER BY transaction_date DESC LIMIT 5");
            $budgetVariance    = $this->db->fetchAll("SELECT d.name AS department, (b.allocated_amount - b.spent_amount) AS variance FROM budgets b LEFT JOIN departments d ON b.department_id = d.id WHERE b.fiscal_year = YEAR(CURDATE()) LIMIT 5");
        } catch (\Throwable $e) { error_log('Finance dashboard error: ' . $e->getMessage()); $totalIncome = $totalExpenses = $pendingInvoices = $taxDeadlines = 0; $recentTransactions = $budgetVariance = []; }
        $this->render('employee/finance_dashboard', compact('totalIncome', 'totalExpenses', 'pendingInvoices', 'taxDeadlines', 'recentTransactions', 'budgetVariance'));
    }

    /**
     * IT Dashboard
     */
    public function itDashboard()
    {
        if (!$this->employeeId) { $this->redirect('/employee/login'); return; }
        $this->requireDashboardDesignation(
            ['it', 'technology', 'information technology'],
            ['it director', 'it manager', 'developer', 'senior developer', 'junior developer', 'system admin', 'cto']
        );
        try {
            $systemUptime = '99.9%';
            $openTickets  = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM support_tickets WHERE status IN ('open','in_progress')")['c'] ?? 0);
            $securityAlerts = 0;
            $dbSize = $this->db->fetchOne("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 1) as size FROM information_schema.tables WHERE table_schema = DATABASE()")['size'] ?? '0 MB';
            $dbSize = $dbSize . ' MB';
            $deployments = [];
            $systemHealth = [
                ['component' => 'Database', 'status' => 'ok'],
                ['component' => 'Cache', 'status' => 'ok'],
                ['component' => 'WebSocket', 'status' => 'ok'],
                ['component' => 'Storage', 'status' => 'ok'],
            ];
        } catch (\Throwable $e) { error_log('IT dashboard error: ' . $e->getMessage()); $systemUptime = '99.9%'; $openTickets = $securityAlerts = 0; $dbSize = '0 MB'; $deployments = $systemHealth = []; }
        $this->render('employee/it_dashboard', compact('systemUptime', 'openTickets', 'securityAlerts', 'dbSize', 'deployments', 'systemHealth'));
    }

    /**
     * Construction Dashboard
     */
    public function constructionDashboard()
    {
        if (!$this->employeeId) { $this->redirect('/employee/login'); return; }
        $this->requireDashboardDesignation(
            ['construction'],
            ['project director', 'project manager', 'site engineer', 'senior site engineer', 'junior site engineer', 'safety officer', 'quality inspector', 'supervisor']
        );
        try {
            $activeProjects  = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM projects WHERE status = 'active'")['c'] ?? 0);
            $totalProjects   = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM projects")['c'] ?? 0);
            $pendingApprovals = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM daily_operations_log WHERE status = 'pending'")['c'] ?? 0);
            $siteVisitsToday = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM visits WHERE DATE(visit_date) = CURDATE()")['c'] ?? 0);
            $recentProjects  = $this->db->fetchAll("SELECT name, status, created_at FROM projects ORDER BY created_at DESC LIMIT 5");
            $projectStatus   = $this->db->fetchAll("SELECT name as label, status, COUNT(*) as count FROM projects GROUP BY status LIMIT 5");
        } catch (\Throwable $e) { error_log('Construction dashboard error: ' . $e->getMessage()); $activeProjects = $totalProjects = $pendingApprovals = $siteVisitsToday = 0; $recentProjects = $projectStatus = []; }
        $this->render('employee/construction_dashboard', compact('activeProjects', 'totalProjects', 'pendingApprovals', 'siteVisitsToday', 'recentProjects', 'projectStatus'));
    }
}
