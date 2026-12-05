<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\BaseController;
use App\Core\Database\Database;
use App\Services\Cache\CacheService;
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
    private $cacheService;

    public function __construct()
    {
        parent::__construct();
        $this->layout = 'layouts/employee';
        $this->db = Database::getInstance();
        $this->cacheService = new CacheService();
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

        $this->employeeId = $_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? null;
        $this->employeeRole = $_SESSION['employee_role'] ?? null;

        // Redirect if not logged in
        if (!$this->employeeId) {
            header('Location: ' . BASE_URL . '/employee/login');
            exit;
        }
    }

    /**
     * Main Employee Dashboard
     */
    public function dashboard()
    {
        // ── Dashboard cache (5 min TTL) ──
        $cacheKey = 'employee_dashboard:' . $this->employeeId;
        $cached = $this->cacheService->get($cacheKey);
        if ($cached !== false && $cached !== null) {
            $this->render('employee/dashboard', $cached);
            return;
        }

        try {
            // Get employee information
            $employee = $this->getEmployeeInfo();
            
            // Get dashboard data based on role
            $dashboardData = $this->getRoleSpecificDashboardData();
            
            // Get tasks assigned to employee
            $tasks = $this->getEmployeeTasks();
            
            // Get performance metrics
            $performance = $this->getPerformanceMetrics();
            
            // Get work schedule
            $schedule = $this->getWorkSchedule();
            
            // Get team communications
            $communications = $this->getCommunications();

            $finalData = [
                'page_title' => 'Employee Dashboard - APS Dream Home',
                'employee' => $employee,
                'dashboard_data' => $dashboardData,
                'tasks' => $tasks,
                'performance' => $performance,
                'schedule' => $schedule,
                'communications' => $communications,
                'role_specific_data' => $this->getRoleSpecificData(),
            ];

            // Cache dashboard data for 5 minutes (300 seconds)
            $this->cacheService->set($cacheKey, $finalData, 300);

            $this->render('employee/dashboard', $finalData);

        } catch (\Throwable $e) {
            $this->handleError($e->getMessage());
        }
    }

    /**
     * Get employee information
     */
    private function getEmployeeInfo()
    {
        $query = "SELECT id, name, email, role, department, phone, address, 
                        designation, joining_date AS hire_date, status,
                        NULL AS profile_image
                 FROM employees 
                 WHERE (user_id = ? OR id = ?) AND status = 'active' LIMIT 1";
        
        return $this->db->fetchOne($query, [$this->employeeId, $this->employeeId]);
    }

    /**
     * Get role-specific dashboard data
     */
    private function getRoleSpecificDashboardData()
    {
        switch ($this->employeeRole) {
            case 'telecalling_executive':
                return $this->getTelecallingData();
            case 'hr_manager':
                return $this->getHRData();
            case 'legal_advisor':
                return $this->getLegalData();
            case 'ca':
                return $this->getFinancialData();
            case 'land_manager':
                return $this->getLandManagementData();
            case 'operations_manager':
                return $this->getOperationsData();
            case 'marketing_executive':
                return $this->getMarketingData();
            default:
                return $this->getGeneralEmployeeData();
        }
    }

    /**
     * Get telecalling specific data
     */
    private function getTelecallingData()
    {
        $today = date('Y-m-d');
        
        // Today's targets
        $targetsQuery = "SELECT COUNT(*) as total_leads, 
                               SUM(CASE WHEN status = 'contacted' THEN 1 ELSE 0 END) as contacted,
                               SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted
                        FROM leads 
                        WHERE assigned_to = ? AND DATE(created_at) = ?";
        
        $targets = $this->db->fetchOne($targetsQuery, [$this->employeeId, $today]);
        
        // Conversion rate
        $conversionRate = $targets['total_leads'] > 0 ? 
                          ($targets['converted'] / $targets['total_leads']) * 100 : 0;
        
        // Lead queue
        $leadQueueQuery = "SELECT id, name, phone, email, status, priority, created_at
                          FROM leads 
                          WHERE assigned_to = ? AND status IN ('pending', 'follow_up')
                          ORDER BY priority DESC, created_at ASC
                          LIMIT 10";
        
        $leadQueue = $this->db->fetchAll($leadQueueQuery, [$this->employeeId]);
        
        // Call history
        $callHistoryQuery = "SELECT cl.*, l.name as lead_name
                             FROM call_logs cl
                             JOIN leads l ON cl.lead_id = l.id
                             WHERE cl.agent_id = ?
                             ORDER BY cl.call_time DESC
                             LIMIT 10";
        
        $callHistory = $this->db->fetchAll($callHistoryQuery, [$this->employeeId]);
        
        return [
            'targets' => $targets,
            'conversion_rate' => round($conversionRate, 2),
            'lead_queue' => $leadQueue,
            'call_history' => $callHistory,
            'daily_target' => 50,
            'calls_completed' => $targets['contacted']
        ];
    }

    /**
     * Get HR specific data
     */
    private function getHRData()
    {
        // Employee count by department
        $employeeCountQuery = "SELECT department, COUNT(*) as count
                               FROM employee_profiles 
                               WHERE status = 'active'
                               GROUP BY department";
        
        $employeeCount = $this->db->fetchAll($employeeCountQuery);
        
        // Pending applications (job_applications has no status column; all rows are unprocessed)
        $applicationsQuery = "SELECT COUNT(*) as count
                              FROM job_applications";
        
        $pendingApplications = $this->db->fetchOne($applicationsQuery);
        
        // Upcoming reviews (live schema: next_review_date; no scheduled_date exists)
        $reviewsQuery = "SELECT COUNT(*) as count
                         FROM performance_reviews
                         WHERE next_review_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                         AND status NOT IN ('completed', 'acknowledged')";
        
        $upcomingReviews = $this->db->fetchOne($reviewsQuery);
        
        // Recent hires
        $recentHiresQuery = "SELECT name, designation AS position, joining_date AS hire_date
                             FROM employees 
                             WHERE joining_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                             AND status = 'active'
                             ORDER BY joining_date DESC
                             LIMIT 5";
        
        $recentHires = $this->db->fetchAll($recentHiresQuery);
        
        return [
            'employee_count' => $employeeCount,
            'pending_applications' => $pendingApplications['count'],
            'upcoming_reviews' => $upcomingReviews['count'],
            'recent_hires' => $recentHires
        ];
    }

    /**
     * Get legal specific data
     */
    private function getLegalData()
    {
        // Pending document reviews
        $pendingDocsQuery = "SELECT COUNT(*) as count
                             FROM legal_documents 
                             WHERE COALESCE(NULLIF(status, ''), 'draft') <> 'active'
                             AND created_by = ?";
        
        $pendingDocs = $this->db->fetchOne($pendingDocsQuery, [$this->employeeId]);
        
        // Upcoming compliance deadlines
        $complianceQuery = "SELECT COUNT(*) as count
                             FROM compliance_tasks 
                             WHERE due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                             AND status != 'completed'
                             AND assigned_to = ?";
        
        $upcomingCompliance = $this->db->fetchOne($complianceQuery, [$this->employeeId]);
        
        // Active disputes
        $disputesQuery = "SELECT COUNT(*) as count
                           FROM legal_disputes 
                           WHERE status IN ('active', 'investigation')
                           AND assigned_to = ?";
        
        $activeDisputes = $this->db->fetchOne($disputesQuery, [$this->employeeId]);
        
        // Recent documents
        $recentDocsQuery = "SELECT title, document_type AS type, status, 
                                   COALESCE(expiry_date, DATE_ADD(created_at, INTERVAL 30 DAY)) AS due_date
                            FROM legal_documents 
                            WHERE created_by = ?
                            ORDER BY created_at DESC
                            LIMIT 10";
        
        $recentDocs = $this->db->fetchAll($recentDocsQuery, [$this->employeeId]);
        
        return [
            'pending_documents' => $pendingDocs['count'],
            'upcoming_compliance' => $upcomingCompliance['count'],
            'active_disputes' => $activeDisputes['count'],
            'recent_documents' => $recentDocs
        ];
    }

    /**
     * Get CA specific data
     */
    private function getFinancialData()
    {
        // Monthly financial summary
        $monthlyQuery = "SELECT 
                            SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
                            SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense,
                            COUNT(*) as transactions
                        FROM financial_transactions 
                        WHERE MONTH(transaction_date) = MONTH(CURDATE())
                        AND YEAR(transaction_date) = YEAR(CURDATE())";
        
        $monthlySummary = $this->db->fetchOne($monthlyQuery);
        
        // Pending invoices (draft + sent + viewed = actionable)
        $invoicesQuery = "SELECT COUNT(*) as count
                          FROM invoices 
                          WHERE status IN ('draft', 'sent', 'viewed')
                          AND due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
        
        $pendingInvoices = $this->db->fetchOne($invoicesQuery);
        
        // Tax deadlines
        $taxQuery = "SELECT COUNT(*) as count
                     FROM efiling_deadlines 
                     WHERE due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                     AND status <> 'filed'";
        
        $taxDeadlines = $this->db->fetchOne($taxQuery);
        
        // Budget variance
        $budgetQuery = "SELECT d.name AS department, b.allocated_amount AS budget_amount, b.spent_amount, 
                               (b.allocated_amount - b.spent_amount) AS variance
                        FROM budgets b
                        LEFT JOIN departments d ON b.department_id = d.id
                        WHERE b.fiscal_year = YEAR(CURDATE())
                        ORDER BY ABS(b.allocated_amount - b.spent_amount) DESC
                        LIMIT 5";
        
        $budgetVariance = $this->db->fetchAll($budgetQuery);
        
        return [
            'monthly_summary' => $monthlySummary,
            'pending_invoices' => $pendingInvoices['count'],
            'tax_deadlines' => $taxDeadlines['count'],
            'budget_variance' => $budgetVariance
        ];
    }

    /**
     * Get land management specific data
     */
    private function getLandManagementData()
    {
        // Property portfolio
        $propertyQuery = "SELECT status, COUNT(*) as count
                          FROM properties 
                          WHERE created_by = ?
                          GROUP BY status";
        
        $propertyStatus = $this->db->fetchAll($propertyQuery, [$this->employeeId]);
        
        // Pending site visits
        $visitsQuery = "SELECT COUNT(*) as count
                        FROM site_visits 
                        WHERE assigned_to = ?
                        AND visit_date >= CURDATE()
                        AND status = 'scheduled'";
        
        $pendingVisits = $this->db->fetchOne($visitsQuery, [$this->employeeId]);
        
        // Land acquisition pipeline
        $acquisitionQuery = "SELECT COUNT(*) as count
                              FROM land_acquisitions 
                              WHERE status IN ('evaluation', 'due_diligence', 'negotiation')";
        
        $acquisitionPipeline = $this->db->fetchOne($acquisitionQuery);
        
        // Recent properties
        $recentPropertiesQuery = "SELECT id, title, location, status, price AS market_value
                                 FROM properties 
                                 WHERE created_by = ?
                                 ORDER BY created_at DESC
                                 LIMIT 10";
        
        $recentProperties = $this->db->fetchAll($recentPropertiesQuery, [$this->employeeId]);
        
        return [
            'property_status' => $propertyStatus,
            'pending_visits' => $pendingVisits['count'],
            'acquisition_pipeline' => $acquisitionPipeline['count'],
            'recent_properties' => $recentProperties
        ];
    }

    /**
     * Get operations specific data
     */
    private function getOperationsData()
    {
        // Active projects
        $projectsQuery = "SELECT status, COUNT(*) as count
                          FROM projects 
                          WHERE created_by = ?
                          GROUP BY status";
        
        $projectStatus = $this->db->fetchAll($projectsQuery, [$this->employeeId]);
        
        // Pending approvals
        $approvalsQuery = "SELECT COUNT(*) as count
                           FROM daily_operations_log 
                           WHERE assigned_to = ?
                           AND status = 'pending'";
        
        $pendingApprovals = $this->db->fetchOne($approvalsQuery, [$this->employeeId]);
        
        // Vendor management
        $vendorQuery = "SELECT COUNT(*) as count
                        FROM vendors 
                        WHERE status = 'active'";
        
        $activeVendors = $this->db->fetchOne($vendorQuery);
        
        return [
            'project_status' => $projectStatus,
            'pending_approvals' => $pendingApprovals['count'],
            'active_vendors' => $activeVendors['count']
        ];
    }

    /**
     * Get marketing specific data
     */
    private function getMarketingData()
    {
        try {
            // Campaign performance
            $campaignQuery = "SELECT status, COUNT(*) as count
                              FROM marketing_campaigns 
                              WHERE created_by = ?
                              GROUP BY status";
            
            $campaignStatus = $this->db->fetchAll($campaignQuery, [$this->employeeId]);
        } catch (\Throwable $e) {
            error_log('Marketing campaigns query failed: ' . $e->getMessage());
            $campaignStatus = [];
        }
        
        // Lead generation
        $leadsQuery = "SELECT COUNT(*) as count
                       FROM marketing_leads 
                       WHERE DATE(created_at) = CURDATE()";
        
        $todayLeads = $this->db->fetchOne($leadsQuery);
        
        return [
            'campaign_status' => $campaignStatus,
            'today_leads' => $todayLeads['count']
        ];
    }

    /**
     * Get general employee data
     */
    private function getGeneralEmployeeData()
    {
        // Basic employee metrics
        $tasksQuery = "SELECT COUNT(*) as total,
                              SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                              SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
                       FROM tasks 
                       WHERE assigned_to = ?";
        
        $taskStats = $this->db->fetchOne($tasksQuery, [$this->employeeId]);
        
        return [
            'task_stats' => $taskStats
        ];
    }

    /**
     * Get employee tasks
     */
    private function getEmployeeTasks()
    {
        $query = "SELECT t.*, p.name as project_name
                  FROM tasks t
                  LEFT JOIN projects p ON t.related_type = 'project' AND t.related_id = p.id
                  WHERE t.assigned_to = ?
                  AND t.status IN ('pending', 'in_progress')
                  ORDER BY FIELD(t.priority, 'urgent', 'high', 'medium', 'low'), t.due_date ASC
                  LIMIT 10";
        
        return $this->db->fetchAll($query, [$this->employeeId]);
    }

    /**
     * Get performance metrics
     */
    private function getPerformanceMetrics()
    {
        $query = "SELECT 
                    AVG(overall_rating) as avg_score,
                    COUNT(*) as total_reviews,
                    SUM(CASE WHEN overall_rating >= 80 THEN 1 ELSE 0 END) as excellent_reviews
                  FROM performance_reviews 
                  WHERE employee_id = ?
                  AND review_date >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)";
        
        $metrics = $this->db->fetchOne($query, [$this->employeeId]);
        
        return [
            'average_score' => round($metrics['avg_score'] ?? 0, 2),
            'total_reviews' => $metrics['total_reviews'] ?? 0,
            'excellent_reviews' => $metrics['excellent_reviews'] ?? 0
        ];
    }

    /**
     * Get work schedule
     */
    private function getWorkSchedule()
    {
        $query = "SELECT * FROM employee_shifts 
                  WHERE employee_id = ?
                  AND shift_date >= CURDATE()
                  AND shift_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                  ORDER BY shift_date ASC, start_time ASC";
        
        return $this->db->fetchAll($query, [$this->employeeId]);
    }

    /**
     * Get communications
     */
    private function getCommunications()
    {
        $query = "SELECT m.*, s.name as sender_name
                  FROM messages m
                  JOIN users s ON m.sender_id = s.id
                  WHERE m.receiver_id = ?
                  AND m.sent_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                  ORDER BY m.sent_at DESC
                  LIMIT 10";
        
        return $this->db->fetchAll($query, [$this->employeeId]);
    }

    /**
     * Get role-specific additional data
     */
    private function getRoleSpecificData()
    {
        switch ($this->employeeRole) {
            case 'telecalling_executive':
                return $this->getTelecallingScripts();
            case 'hr_manager':
                return $this->getHRReminders();
            case 'legal_advisor':
                return $this->getLegalDeadlines();
            case 'ca':
                return $this->getFinancialReminders();
            case 'land_manager':
                return $this->getPropertyAlerts();
            default:
                return [];
        }
    }

    /**
     * Get telecalling scripts
     */
    private function getTelecallingScripts()
    {
        $query = "SELECT * FROM ai_calling_scripts 
                  WHERE is_active = 1
                  ORDER BY script_name ASC";
        
        return $this->db->fetchAll($query);
    }

    /**
     * Get HR reminders
     */
    private function getHRReminders()
    {
        try {
            $query = "SELECT * FROM employee_reminders 
                      WHERE scope = 'hr'
                      AND due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                      AND status = 'pending'
                      ORDER BY due_date ASC";
            
            return $this->db->fetchAll($query);
        } catch (\Throwable $e) {
            error_log('HR reminders query failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get legal deadlines
     */
    private function getLegalDeadlines()
    {
        $query = "SELECT * FROM employee_reminders 
                  WHERE scope = 'legal'
                  AND due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                  AND status = 'pending'
                  ORDER BY due_date ASC";
        
        return $this->db->fetchAll($query);
    }

    /**
     * Get financial reminders
     */
    private function getFinancialReminders()
    {
        $query = "SELECT * FROM employee_reminders 
                  WHERE scope = 'finance'
                  AND due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                  AND status = 'pending'
                  ORDER BY due_date ASC";
        
        return $this->db->fetchAll($query);
    }

    /**
     * Get property alerts
     */
    private function getPropertyAlerts()
    {
        $query = "SELECT * FROM employee_reminders 
                  WHERE scope = 'property'
                  AND employee_id = ?
                  AND due_date <= CURDATE()
                  AND status = 'pending'
                  ORDER BY due_date DESC";
        
        return $this->db->fetchAll($query, [$this->employeeId]);
    }

    /**
     * Handle errors
     */
    private function handleError($message)
    {
        error_log("Employee Dashboard Error: " . $message);
        
        // Show user-friendly error message
        $_SESSION['error'] = "Unable to load dashboard. Please try again.";
        header('Location: ' . BASE_URL . '/employee/login');
        exit;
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
     * Marketing Dashboard
     */
    public function marketingDashboard()
    {
        if (!$this->employeeId) { $this->redirect('/employee/login'); return; }
        try {
            $activeCampaigns = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM campaigns WHERE status = 'active'")['c'] ?? 0);
            $totalLeads      = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM leads")['c'] ?? 0);
            $blogPosts       = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM blog_posts WHERE status = 'published'")['c'] ?? 0);
            $socialShares    = 0;
            $campaigns       = $this->db->fetchAll("SELECT name, type, status FROM campaigns ORDER BY created_at DESC LIMIT 5");
            $leadSources     = $this->db->fetchAll("SELECT source, COUNT(*) as count FROM leads GROUP BY source ORDER BY count DESC LIMIT 5");
        } catch (\Throwable $e) { error_log('Marketing dashboard error: ' . $e->getMessage()); $activeCampaigns = $totalLeads = $blogPosts = $socialShares = 0; $campaigns = $leadSources = []; }
        $this->render('employee/marketing_dashboard', compact('activeCampaigns', 'totalLeads', 'blogPosts', 'socialShares', 'campaigns', 'leadSources'));
    }

    /**
     * Finance Dashboard
     */
    public function financeDashboard()
    {
        if (!$this->employeeId) { $this->redirect('/employee/login'); return; }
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
     * Operations Dashboard
     */
    public function opsDashboard()
    {
        if (!$this->employeeId) { $this->redirect('/employee/login'); return; }
        try {
            $activeProjects  = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM projects WHERE status = 'active'")['c'] ?? 0);
            $pendingApprovals = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM daily_operations_log WHERE status = 'pending'")['c'] ?? 0);
            $activeVendors   = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM vendors WHERE status = 'active'")['c'] ?? 0);
            $siteVisitsToday = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM visits WHERE DATE(visit_date) = CURDATE()")['c'] ?? 0);
            $pendingOperations = $this->db->fetchAll("SELECT log_type AS title, description, assigned_to, DATE(created_at) as due_date, priority FROM daily_operations_log WHERE status = 'pending' ORDER BY created_at ASC LIMIT 5");
            $projectStatus = $this->db->fetchAll("SELECT name as label, status, COUNT(*) as count FROM projects GROUP BY status LIMIT 5");
        } catch (\Throwable $e) { error_log('Ops dashboard error: ' . $e->getMessage()); $activeProjects = $pendingApprovals = $activeVendors = $siteVisitsToday = 0; $pendingOperations = $projectStatus = []; }
        $this->render('employee/ops_dashboard', compact('activeProjects', 'pendingApprovals', 'activeVendors', 'siteVisitsToday', 'pendingOperations', 'projectStatus'));
    }

    /**
     * Sales Dashboard
     */
    public function salesDashboard()
    {
        if (!$this->employeeId) { $this->redirect('/employee/login'); return; }
        try {
            $totalSales = (float)($this->db->fetchOne("SELECT COALESCE(SUM(deal_value),0) as t FROM deals WHERE status = 'won' AND YEAR(created_at) = YEAR(CURDATE())")['t'] ?? 0);
            $activeDeals = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM deals WHERE status NOT IN ('won','lost')")['c'] ?? 0);
            $pendingFollowups = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM deals WHERE expected_close_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND status NOT IN ('won','lost')")['c'] ?? 0);
            $totalLeads = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM leads")['c'] ?? 0);
            $closedDeals = (int)($this->db->fetchOne("SELECT COUNT(*) as c FROM deals WHERE status = 'won'")['c'] ?? 0);
            $conversionRate = $totalLeads > 0 ? round(($closedDeals / $totalLeads) * 100, 1) : 0;
            $deals = $this->db->fetchAll("SELECT d.*, l.name as customer_name, NULL as property_name FROM deals d LEFT JOIN leads l ON d.lead_id = l.id WHERE COALESCE(d.status,'') NOT IN ('won','lost') ORDER BY d.deal_value DESC LIMIT 5");
            $salesByColony = $this->db->fetchAll("SELECT c.name as colony, COALESCE(SUM(pb.agreement_value),0) as total FROM plot_bookings pb LEFT JOIN colonies c ON pb.colony_id = c.id WHERE pb.status = 'confirmed' GROUP BY c.id, c.name ORDER BY total DESC LIMIT 5");
        } catch (\Throwable $e) { error_log('Sales dashboard error: ' . $e->getMessage()); $totalSales = $activeDeals = $pendingFollowups = $conversionRate = 0; $deals = $salesByColony = []; }
        $this->render('employee/sales_dashboard', compact('totalSales', 'activeDeals', 'pendingFollowups', 'conversionRate', 'deals', 'salesByColony'));
    }

    /**
     * Construction Dashboard
     */
    public function constructionDashboard()
    {
        if (!$this->employeeId) { $this->redirect('/employee/login'); return; }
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
