<?php

namespace App\Http\Controllers;

use App\Traits\TenantAwareTrait;
use App\Http\Middleware\RBACManager;
use App\Core\Database\Database;
use App\Http\Controllers\Admin\AdminController;
use Exception;

/**
 * Role-Based Dashboard Controller
 * Handles dashboard routing based on user roles
 */
class RoleBasedDashboardController extends AdminController
{
    use TenantAwareTrait;
    use \App\Traits\DataScopeTrait;

    public function __construct()
    {
        parent::__construct();
        $this->db = Database::getInstance();
        $this->layout = 'layouts/admin';
    }

    /**
     * Get user dashboard based on role
     * @param string $userRole User role
     * @return array Dashboard data
     */
    public function getDashboardByRole($userRole)
    {
        try {
            switch ($userRole) {
                case RBACManager::ROLE_SUPER_ADMIN:
                case RBACManager::ROLE_ADMIN:
                    return $this->getAdminDashboard();

                case RBACManager::ROLE_MANAGER:
                    return $this->getManagerDashboard();

                case RBACManager::ROLE_ASSOCOCIATE:
                    return $this->getAssociateDashboard();

                case RBACManager::ROLE_USER:
                    return $this->getUserDashboard();

                case RBACManager::ROLE_GUEST:
                    return $this->getGuestDashboard();

                default:
                    return $this->getDefaultDashboard();
            }
        } catch (\Throwable $e) {
            error_log("Dashboard error: " . $e->getMessage());
            return $this->getDefaultDashboard();
        }
    }

    /**
     * Main dashboard entry point - unified role-based dashboard
     */
    public function index()
    {
        @session_start();

        // Auth check - accepts both admin and user sessions (unified)
        $userId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;
        if (!$userId) {
            header('Location: ' . BASE_URL . '/admin/login');
            exit;
        }

        // Detect role from session (supports both admin_* and user_* naming conventions)
        $role = $_SESSION['role'] ?? $_SESSION['admin_role'] ?? 'admin';
        $userName = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'User';

        // Non-admin portal roles: redirect to their respective dedicated portals
        if (in_array($role, ['associate', 'partner'])) {
            header('Location: ' . BASE_URL . '/associate/dashboard');
            exit;
        }

        if (in_array($role, ['agent', 'freelancer', 'employee_agent'])) {
            header('Location: ' . BASE_URL . '/agent/dashboard');
            exit;
        }

        if (in_array($role, ['customer', 'user', 'buyer', 'client'])) {
            header('Location: ' . BASE_URL . '/user/dashboard');
            exit;
        }

        // Franchise owners land on their scoped partner portal.
        if ($role === 'franchise_owner') {
            header('Location: ' . BASE_URL . '/franchise/dashboard');
            exit;
        }

        // Telecallers land on their dedicated portal dashboard.
        if (in_array($role, ['telecaller', 'telecalling_executive', 'telecalling_lead'])) {
            header('Location: ' . BASE_URL . '/telecaller/dashboard');
            exit;
        }

        if (in_array($role, ['employee', 'staff', 'support_executive'])) {
            header('Location: ' . BASE_URL . '/employee/dashboard');
            exit;
        }

        // For admin/super_admin, redirect to comprehensive ERP Overview
        if (in_array($role, ['super_admin', 'admin', 'administrator'])) {
            header('Location: ' . BASE_URL . '/admin/erp');
            exit;
        }

        // Roles with dedicated dashboard views — redirect to their specific route
        $roleDashboardMap = [
            'ceo' => '/admin/ceo-dashboard',
            'cfo' => '/admin/cfo-dashboard',
            'cto' => '/admin/dashboard/cto',
            'coo' => '/admin/dashboard/coo',
            'cmo' => '/admin/dashboard/cmo',
            'chro' => '/admin/dashboard/chro',
            'sales_director' => '/admin/sales-dashboard',
            'marketing_director' => '/admin/erp',
            'construction_director' => '/admin/erp',
            'finance_director' => '/admin/finance',
            'hr_director' => '/admin/dashboard/hr',
            'department_manager' => '/admin/erp',
            'project_manager' => '/admin/erp',
            'sales_manager' => '/admin/sales-dashboard',
            'sales_team_lead' => '/admin/sales-dashboard',
            'hr_manager' => '/admin/dashboard/hr',
            'marketing_manager' => '/admin/dashboard/marketing',
            'content_writer' => '/admin/dashboard/marketing',
            'graphic_designer' => '/admin/dashboard/marketing',
            'finance_manager' => '/admin/finance',
            'senior_accountant' => '/admin/finance',
            'accountant' => '/admin/finance',
            'property_manager' => '/admin/erp',
            'it_manager' => '/admin/dashboard/it',
            'senior_developer' => '/admin/dashboard/it',
            'developer' => '/admin/dashboard/it',
            'operations_manager' => '/admin/dashboard/operations',
            'operations_director' => '/admin/dashboard/operations',
            'operations_head' => '/admin/dashboard/operations',
            'support_lead' => '/admin/support-tickets',
        ];

        if (isset($roleDashboardMap[$role])) {
            header('Location: ' . BASE_URL . $roleDashboardMap[$role]);
            exit;
        }

        // All other roles (associate, agent, employee, telecaller, team leads, staff, MLM) — generic dashboard
        $stats = $this->loadRoleStats($role, $userId);
        $recentItems = $this->loadRoleRecentItems($role, $userId);

        $pageTitle = match ($role) {
            'manager' => 'Manager Dashboard',
            'associate' => 'Associate Dashboard',
            'agent' => 'Agent Dashboard',
            'employee' => 'Employee Dashboard',
            default => ucfirst($role) . ' Dashboard'
        };

        $data = compact('role', 'userName', 'stats', 'recentItems');
        $data['page_title'] = $pageTitle;
        $this->render('admin/dashboard/role_dashboard', $data);
    }

    /**
     * Load role-specific dashboard stats
     */
    private function loadRoleStats($role, $userId)
    {
        $stats = [];
        $db = \App\Core\Database::getInstance()->getConnection();
        $safeQuery = function($sql, $params = []) use (&$db) {
            try {
                if (!empty($params)) {
                    $s = $db->prepare($sql);
                    $s->execute($params);
                    return $s->fetch(\PDO::FETCH_ASSOC)['c'] ?? 0;
                }
                return $db->query($sql)->fetch(\PDO::FETCH_ASSOC)['c'] ?? 0;
            } catch (\Throwable $e) { return 0; }
        };
        $safeSum = function($sql, $params = []) use (&$db) {
            try {
                if (!empty($params)) {
                    $s = $db->prepare($sql);
                    $s->execute($params);
                    return $s->fetch(\PDO::FETCH_ASSOC)['c'] ?? 0;
                }
                return $db->query($sql)->fetch(\PDO::FETCH_ASSOC)['c'] ?? 0;
            } catch (\Throwable $e) { return 0; }
        };

        try {
            $db = \App\Core\Database::getInstance()->getConnection();

            // Common stats for all roles
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $tidParam = $tid > 1 ? [$tid] : [];

            // Role-based user scope: non-admin roles see only their own data
            $scopeSql = '';
            $scopeParams = [];
            $roleLower = strtolower($role);
            if (!in_array($roleLower, ['super_admin', 'admin', 'ceo', 'cfo', 'cto', 'cmo', 'chro', 'director'], true)) {
                if (in_array($roleLower, ['telecaller', 'telecalling_executive', 'support_executive', 'agent', 'senior_agent', 'associate', 'senior_associate', 'employee', 'backoffice_staff'], true)) {
                    $scopeSql = " AND assigned_to = ?";
                    $scopeParams[] = $userId;
                } elseif (in_array($roleLower, ['manager', 'team_lead', 'department_manager', 'telecalling_lead', 'sales_team_lead', 'support_lead'], true)) {
                    $teamIds = $this->getTeamMemberIds($userId);
                    if (!empty($teamIds)) {
                        $placeholders = implode(',', array_fill(0, count($teamIds), '?'));
                        $scopeSql = " AND assigned_to IN ({$placeholders})";
                        $scopeParams = array_merge($scopeParams, $teamIds);
                    }
                }
            }

            $stats['total_users'] = $safeQuery("SELECT COUNT(*) as c FROM users");
            $stats['total_leads'] = $safeQuery("SELECT COUNT(*) as c FROM leads WHERE 1=1{$tidSql}{$scopeSql}", array_merge($tidParam, $scopeParams));
            $stats['new_leads_today'] = $safeQuery("SELECT COUNT(*) as c FROM leads WHERE DATE(created_at) = CURDATE(){$tidSql}{$scopeSql}", array_merge($tidParam, $scopeParams));
            $stats['active_properties'] = $safeQuery("SELECT COUNT(*) as c FROM properties WHERE status='active'");
            $stats['total_bookings'] = $safeQuery("SELECT COUNT(*) as c FROM plot_bookings");
            $stats['pending_bookings'] = $safeQuery("SELECT COUNT(*) as c FROM plot_bookings WHERE status='pending'");
            $stats['total_revenue'] = '₹' . number_format($safeSum("SELECT COALESCE(SUM(amount),0) as c FROM mlm_commission_ledger") / 100000, 1) . 'L';
            $stats['monthly_revenue'] = '₹' . number_format($safeSum("SELECT COALESCE(SUM(amount),0) as c FROM mlm_commission_ledger WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)") / 100000, 1) . 'L';
            $stats['total_associates'] = $safeQuery("SELECT COUNT(*) as c FROM users WHERE role='associate'");
            $stats['total_employees'] = $safeQuery("SELECT COUNT(*) as c FROM users WHERE role IN ('employee','telecaller','backoffice_staff')");
            $stats['rent_due_this_month'] = 0;
            $stats['rent_current_month'] = date('Y-m');
            try {
                $svc = new \App\Services\CRM\RentDueReminderService($db, \App\Core\Database::getInstance());
                $stats['rent_due_this_month'] = count($svc->dueListings($tid, (string) $stats['rent_current_month']));
            } catch (\Throwable $e) {
                $stats['rent_due_this_month'] = 0;
            }
            // Legal pending + monetization config (read-only, owner-confirmed values only)
            $stats['legal_pending_total'] = 0;
            $stats['legal_rera_missing'] = 0;
            $stats['legal_deadlines_overdue'] = 0;
            $stats['monetization_commission_configured'] = false;
            $stats['monetization_commission_percent'] = null;
            if (in_array($roleLower, ['super_admin','admin','ceo','cfo','cto','cmo','chro','director','business_head','legal_advisor','operations_manager','operations_head','operations_director'], true)) {
                try {
                    $stats['legal_rera_missing'] = (int) ($safeQuery("SELECT COUNT(*) as c FROM colonies WHERE deleted_at IS NULL AND (rera_number IS NULL OR TRIM(rera_number)='' OR UPPER(TRIM(rera_number))='PENDING-VERIFICATION'){$tidSql}", $tidParam));
                    $stats['legal_deadlines_overdue'] = (int) ($safeQuery("SELECT COUNT(*) as c FROM legal_deadlines WHERE deadline_date < CURDATE() AND LOWER(COALESCE(status,'')) NOT IN ('done','completed','closed','resolved'){$tidSql}", $tidParam));
                    $legalNoc = (int) ($safeQuery("SELECT COUNT(*) as c FROM noc_requests WHERE LOWER(COALESCE(status,'')) IN ('pending','requested','submitted','in_review'){$tidSql}", $tidParam));
                    $legalDocs = (int) ($safeQuery("SELECT COUNT(*) as c FROM legal_documents WHERE deleted_at IS NULL AND ((expiry_date IS NOT NULL AND expiry_date <> '' AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)) OR (expires_at IS NOT NULL AND expires_at <> '' AND DATE(expires_at) <= DATE_ADD(CURDATE(), INTERVAL 30 DAY))){$tidSql}", $tidParam));
                    $stats['legal_pending_total'] = $stats['legal_rera_missing'] + $stats['legal_deadlines_overdue'] + $legalNoc + $legalDocs;
                } catch (\Throwable $e) { /* keep zeros */ }
                try {
                    $q = $db->prepare("SELECT `value` FROM settings WHERE `key` = 'rental_commission_percent' LIMIT 1");
                    $q->execute();
                    $v = trim((string) (($q->fetch(\PDO::FETCH_ASSOC)['value'] ?? '')));
                    if ($v !== '' && is_numeric($v) && (float)$v > 0) {
                        $stats['monetization_commission_configured'] = true;
                        $stats['monetization_commission_percent'] = number_format((float)$v, 2, '.', '');
                    }
                } catch (\Throwable $e) { /* keep not configured */ }
            }
            $stats['open_tickets'] = $safeQuery("SELECT COUNT(*) as c FROM support_tickets WHERE status != 'closed'");
            $stats['active_colonies'] = $safeQuery("SELECT COUNT(*) as c FROM colonies WHERE status='active'");
            $stats['available_plots'] = $safeQuery("SELECT COUNT(*) as c FROM plots WHERE status='available'");
            $stats['booked_plots'] = $safeQuery("SELECT COUNT(*) as c FROM plots WHERE status='sold'");
            // Numerator must carry the same role scope as total_leads above,
            // otherwise scoped roles get company-wide conversions / own leads.
            $stats['conversion_rate'] = $stats['total_leads'] > 0 ? round(($safeQuery("SELECT COUNT(*) as c FROM leads WHERE status='converted'{$tidSql}{$scopeSql}", array_merge($tidParam, $scopeParams)) / $stats['total_leads']) * 100, 1) : 0;

            // Role-specific additional stats
            if (in_array($role, ['associate'])) {
                $stats['team_size'] = $safeQuery("SELECT COUNT(*) as c FROM mlm_network_tree WHERE sponsor_id=?", [$userId]);
                $stats['total_commission'] = '₹' . number_format($safeSum("SELECT COALESCE(SUM(amount),0) as c FROM mlm_commission_ledger WHERE beneficiary_user_id=?", [$userId]) / 100000, 1) . 'L';
                $stats['rank'] = 'N/A';
                try {
                    $r = $db->prepare("SELECT level AS rank FROM associates WHERE user_id=?");
                    $r->execute([$userId]);
                    $stats['rank'] = $r->fetch()['rank'] ?? 'associate';
                } catch (\Throwable $e) { error_log("RoleBasedDashboardController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }
            } elseif (in_array($role, ['agent'])) {
                $stats['my_leads'] = $safeQuery("SELECT COUNT(*) as c FROM leads WHERE assigned_to=?{$tidSql}", [$userId]);
                $stats['conversions'] = $safeQuery("SELECT COUNT(*) as c FROM leads WHERE assigned_to=? AND status='converted'{$tidSql}", [$userId]);
                $stats['earnings'] = '₹' . number_format($safeSum("SELECT COALESCE(SUM(amount),0) as c FROM mlm_commission_ledger WHERE beneficiary_user_id=?", [$userId]) / 100000, 1) . 'L';
            } elseif (in_array($role, ['employee', 'telecaller', 'backoffice_staff'])) {
                $stats['my_tasks'] = $safeQuery("SELECT COUNT(*) as c FROM tasks WHERE assigned_to=?", [$userId]);
                $stats['pending_tasks'] = $safeQuery("SELECT COUNT(*) as c FROM tasks WHERE assigned_to=? AND status='pending'", [$userId]);
                $stats['completed_tasks'] = $safeQuery("SELECT COUNT(*) as c FROM tasks WHERE assigned_to=? AND status='completed'", [$userId]);
            }

            // Staff role specifics
            if (in_array($role, ['senior_accountant', 'chartered_accountant', 'accountant', 'finance_manager'])) {
                $stats['pending_payments'] = $safeQuery("SELECT COUNT(*) as c FROM booking_payment_schedules WHERE status='pending'");
            }
            if (in_array($role, ['senior_developer', 'developer', 'it_manager'])) {
                $stats['active_users_online'] = $safeQuery("SELECT COUNT(*) as c FROM users WHERE last_login_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
            }
            if (in_array($role, ['content_writer', 'graphic_designer', 'marketing_manager'])) {
                $stats['active_campaigns'] = $safeQuery("SELECT COUNT(*) as c FROM marketing_campaigns WHERE status='active'");
            }
            if (in_array($role, ['legal_advisor'])) {
                $stats['pending_legal'] = $safeQuery("SELECT COUNT(*) as c FROM legal_documents WHERE status='draft'");
            }

        } catch (\Throwable $e) {
            error_log('loadRoleStats error: ' . $e->getMessage());
        }
        return $stats;
    }

    /**
     * Load role-specific recent items
     */
    /**
     * Roles & Permissions page
     */
    public function roles()
    {
        @session_start();
        $userId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;
        if (!$userId) {
            header('Location: ' . BASE_URL . '/admin/login');
            exit;
        }
        $this->data['page_title'] = 'Roles & Permissions';
        $this->render('admin/roles/index');
    }

    // getTeamMemberIds() is provided by DataScopeTrait (used above):
    // crm_assignments team lookup incl. self, is_active filter, file-cache.
    // (A duplicate hand-rolled copy previously shadowed the trait method.)

    private function loadRoleRecentItems($role, $userId)
    {
        $items = [];
        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? " AND leads.tenant_id = ?" : "";
            $tidParam = $tid > 1 ? [$tid] : [];
            
            if (in_array($role, ['super_admin', 'admin', 'manager'])) {
                $rows = $db->query("SELECT id, name, email, status, created_at FROM leads WHERE 1=1{$tidSql} ORDER BY created_at DESC LIMIT 5", $tidParam)->fetchAll(\PDO::FETCH_ASSOC);
                foreach ($rows as $r) {
                    $items[] = [
                        'title' => $r['name'] ?? 'Lead',
                        'description' => $r['email'] ?? '',
                        'status' => $r['status'] ?? 'new',
                        'badge_color' => ($r['status'] ?? '') === 'converted' ? 'success' : (($r['status'] ?? '') === 'contacted' ? 'warning' : 'info'),
                        'created_at' => $r['created_at'] ?? '',
                    ];
                }
            } elseif ($role === 'associate') {
                $s = $db->prepare("SELECT id, name, email, status, created_at FROM leads WHERE (assigned_to=? OR assigned_to IS NULL){$tidSql} ORDER BY created_at DESC LIMIT 5");
                $s->execute([$userId]);
                foreach ($s->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                    $items[] = ['title' => $r['name'] ?? 'Lead', 'description' => $r['email'] ?? '', 'status' => $r['status'] ?? 'new', 'badge_color' => 'info', 'created_at' => $r['created_at'] ?? ''];
                }
            } elseif ($role === 'agent') {
                $s = $db->prepare("SELECT id, name, email, status, created_at FROM leads WHERE assigned_to=?{$tidSql} ORDER BY created_at DESC LIMIT 5");
                $s->execute([$userId]);
                foreach ($s->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                    $items[] = ['title' => $r['name'] ?? 'Lead', 'description' => $r['email'] ?? '', 'status' => $r['status'] ?? 'new', 'badge_color' => ($r['status'] ?? '') === 'converted' ? 'success' : 'info', 'created_at' => $r['created_at'] ?? ''];
                }
            } elseif ($role === 'employee') {
                $s = $db->prepare("SELECT id, title, status, created_at FROM tasks WHERE assigned_to=? ORDER BY created_at DESC LIMIT 5");
                $s->execute([$userId]);
                foreach ($s->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                    $items[] = ['title' => $r['title'] ?? 'Task', 'description' => '', 'status' => $r['status'] ?? 'pending', 'badge_color' => ($r['status'] ?? '') === 'completed' ? 'success' : 'warning', 'created_at' => $r['created_at'] ?? ''];
                }
            }
        } catch (\Throwable $e) {
            error_log('loadRoleRecentItems error: ' . $e->getMessage());
        }
        return $items;
    }

    /**
     * Enterprise dashboard
     */
    public function enterpriseDashboard()
    {
        $dashboardData = [
            'role' => 'enterprise',
            'title' => 'Enterprise Dashboard',
            'widgets' => $this->getDashboardByRole('enterprise'),
            'analytics' => []
        ];

        $this->render('dashboard/enterprise_dashboard', $dashboardData);
    }

    /**
     * Get role-specific dashboard
     */
    public function getRoleDashboard($role)
    {
        $dashboardData = $this->getDashboardByRole($role);
        $this->render("dashboard/{$role}_dashboard", $dashboardData);
    }

    // Role-specific dashboard methods
    public function agent()
    {
        // MERGED: canonical agent dashboard is Admin\AgentDashboardController
        // (/admin/agent-dashboard, view admin/dashboards/agent). The generic
        // dashboard/agent_dashboard view was never built — redirect there.
        header('Location: ' . BASE_URL . '/admin/agent-dashboard');
        exit;
    }
    public function builder()
    {
        // MERGED: canonical builder dashboard is Admin\BuilderDashboardController
        // (/admin/builder-dashboard, view admin/dashboards/builder).
        header('Location: ' . BASE_URL . '/admin/builder-dashboard');
        exit;
    }
    public function ceo()
    {
        // MERGED: canonical CEO dashboard is Admin\CEODashboardController
        // (/admin/ceo-dashboard, view admin/dashboards/ceo). The generic
        // dashboard/ceo_dashboard view was never built — redirect there.
        header('Location: ' . BASE_URL . '/admin/ceo-dashboard');
        exit;
    }
    public function cfo()
    {
        // MERGED: canonical CFO dashboard is Admin\CFODashboardController
        // (/admin/cfo-dashboard, view admin/dashboards/cfo).
        header('Location: ' . BASE_URL . '/admin/cfo-dashboard');
        exit;
    }
    public function cm()
    {
        $data = $this->getCmDashboardData();
        $this->render('dashboard/cm_dashboard', $data);
    }

    public function coo()
    {
        $data = $this->getCooDashboardData();
        $this->render('dashboard/coo_dashboard', $data);
    }

    public function cto()
    {
        $data = $this->getCtoDashboardData();
        $this->render('dashboard/cto_dashboard', $data);
    }

    /**
     * CTO dashboard data — real DB queries
     */
    private function getCtoDashboardData()
    {
        $data = ['page_title' => 'CTO Dashboard'];
        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            // No reliable uptime source exists (no heartbeat/uptime table):
            // intentionally unset so the view shows '—', not a fabricated 99.9%.
            try { $data['active_users'] = (int)$db->query("SELECT COUNT(*) as c FROM users WHERE last_login_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)")->fetch(\PDO::FETCH_ASSOC)['c']; } catch (\Throwable $e) { $data['active_users'] = 0; }
            try { $data['api_calls'] = (int)$db->query("SELECT COUNT(*) as c FROM ai_api_logs WHERE DATE(created_at) = CURDATE()")->fetch(\PDO::FETCH_ASSOC)['c']; } catch (\Throwable $e) { $data['api_calls'] = 0; }
            try { $data['open_tickets'] = (int)$db->query("SELECT COUNT(*) as c FROM support_tickets WHERE status != 'closed'")->fetch(\PDO::FETCH_ASSOC)['c']; } catch (\Throwable $e) { $data['open_tickets'] = 0; }
        } catch (\Throwable $e) { error_log('CTO Dashboard error: ' . $e->getMessage()); }
        return $data;
    }

    /**
     * COO dashboard data — real DB queries
     */
    private function getCooDashboardData()
    {
        $data = ['page_title' => 'COO Dashboard'];
        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            $widgets = [];
            try { $c = (int)$db->query("SELECT COUNT(*) as c FROM properties WHERE status='active'")->fetch(\PDO::FETCH_ASSOC)['c']; } catch (\Throwable $e) { $c = 0; }
            $widgets[] = ['title' => 'Active Properties', 'icon' => 'home', 'count' => $c, 'link' => '/admin/properties'];
            try { $c = (int)$db->query("SELECT COUNT(*) as c FROM plot_bookings")->fetch(\PDO::FETCH_ASSOC)['c']; } catch (\Throwable $e) { $c = 0; }
            $widgets[] = ['title' => 'Total Bookings', 'icon' => 'calendar-check', 'count' => $c, 'link' => '/admin/bookings'];
            try { $c = (int)$db->query("SELECT COUNT(*) as c FROM colonies WHERE status='active'")->fetch(\PDO::FETCH_ASSOC)['c']; } catch (\Throwable $e) { $c = 0; }
            $widgets[] = ['title' => 'Active Colonies', 'icon' => 'map-marked-alt', 'count' => $c, 'link' => '/admin/colonies'];
            try { $c = (int)$db->query("SELECT COUNT(*) as c FROM plots WHERE status='available'")->fetch(\PDO::FETCH_ASSOC)['c']; } catch (\Throwable $e) { $c = 0; }
            $widgets[] = ['title' => 'Available Plots', 'icon' => 'th-large', 'count' => $c, 'link' => '/admin/plots'];
            $data['widgets'] = $widgets;
            $analytics = [];
            try {
                $rows = $db->query("SELECT DATE(created_at) as day, COUNT(*) as cnt FROM plot_bookings WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY day ORDER BY day ASC")->fetchAll(\PDO::FETCH_ASSOC);
                $analytics['labels'] = array_map(fn($d) => date('d M', strtotime($d['day'])), $rows);
                $analytics['data'] = array_column($rows, 'cnt');
            } catch (\Throwable $e) { $analytics = ['labels' => [], 'data' => []]; }
            $data['analytics'] = $analytics;
        } catch (\Throwable $e) { error_log('COO Dashboard error: ' . $e->getMessage()); }
        return $data;
    }

    /**
     * CMO/CM dashboard data — real DB queries
     */
    private function getCmDashboardData()
    {
        $data = ['page_title' => 'CM Dashboard'];
        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            $stats = ['team_size' => 0, 'active_projects' => 0, 'monthly_sales' => 0, 'performance_score' => 0];
            try { $stats['team_size'] = (int)$db->query("SELECT COUNT(*) as c FROM users WHERE role IN ('employee','associate') AND status='active'")->fetch(\PDO::FETCH_ASSOC)['c']; } catch (\Throwable $e) { error_log("RoleBasedDashboardController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }
            try { $stats['active_projects'] = (int)$db->query("SELECT COUNT(*) as c FROM properties WHERE status='active'")->fetch(\PDO::FETCH_ASSOC)['c']; } catch (\Throwable $e) { error_log("RoleBasedDashboardController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }
            try { $stats['monthly_sales'] = (int)$db->query("SELECT COUNT(*) as c FROM properties WHERE status='sold' AND MONTH(updated_at)=MONTH(CURRENT_DATE()) AND YEAR(updated_at)=YEAR(CURRENT_DATE())")->fetch(\PDO::FETCH_ASSOC)['c']; } catch (\Throwable $e) { error_log("RoleBasedDashboardController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }
            try {
                $row = $db->query("SELECT (SELECT COUNT(*) FROM properties WHERE status='sold' AND MONTH(updated_at)=MONTH(CURRENT_DATE())) as ms, (SELECT AVG(CASE WHEN status='sold' THEN 1 ELSE 0 END)*100 FROM properties WHERE MONTH(updated_at)=MONTH(CURRENT_DATE())) as cr")->fetch(\PDO::FETCH_ASSOC);
                $stats['performance_score'] = round(min(($row['ms']/10)*100, 100)*0.4 + min($row['cr']*0.3, 30) + 30, 1);
            } catch (\Throwable $e) { $stats['performance_score'] = 0; }
            $data['stats'] = $stats;
            try { $data['teamPerformance'] = $db->query("SELECT u.name, u.email, u.role, COUNT(p.id) as properties_managed, SUM(CASE WHEN p.status='sold' THEN 1 ELSE 0 END) as sales_count FROM users u LEFT JOIN properties p ON u.id=p.created_by WHERE u.role IN ('employee','associate') AND u.status='active' GROUP BY u.id,u.name,u.email,u.role ORDER BY sales_count DESC LIMIT 10")->fetchAll(\PDO::FETCH_ASSOC); } catch (\Throwable $e) { $data['teamPerformance'] = []; }
            try { $data['recentActivities'] = $db->query("SELECT action as activity_type, description, created_at FROM activity_logs_unified WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) ORDER BY created_at DESC LIMIT 10")->fetchAll(\PDO::FETCH_ASSOC); } catch (\Throwable $e) { $data['recentActivities'] = []; }
            try { $data['projectsOverview'] = $db->query("SELECT status, COUNT(*) as count FROM properties GROUP BY status ORDER BY count DESC")->fetchAll(\PDO::FETCH_ASSOC); } catch (\Throwable $e) { $data['projectsOverview'] = []; }
        } catch (\Throwable $e) { error_log('CM Dashboard error: ' . $e->getMessage()); }
        return $data;
    }

    /**
     * HR/CHRO dashboard data — real DB queries
     */
    private function getHrDashboardData()
    {
        $data = ['page_title' => 'HR Dashboard'];
        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            $widgets = [];
            try { $c = (int)$db->query("SELECT COUNT(*) as c FROM users WHERE role IN ('employee','telecaller','backoffice_staff','content_writer','graphic_designer','data_entry_operator','senior_developer','developer')")->fetch(\PDO::FETCH_ASSOC)['c']; } catch (\Throwable $e) { $c = 0; }
            $widgets[] = ['title' => 'Total Employees', 'icon' => 'users', 'count' => $c, 'link' => '/admin/employees'];
            try { $c = (int)$db->query("SELECT COUNT(*) as c FROM attendance WHERE DATE(date)=CURDATE()")->fetch(\PDO::FETCH_ASSOC)['c']; } catch (\Throwable $e) { $c = 0; }
            $widgets[] = ['title' => 'Present Today', 'icon' => 'user-check', 'count' => $c, 'link' => '/admin/backoffice'];
            try { $c = (int)$db->query("SELECT COUNT(*) as c FROM leave_applications WHERE status='pending'")->fetch(\PDO::FETCH_ASSOC)['c']; } catch (\Throwable $e) { $c = 0; }
            $widgets[] = ['title' => 'Pending Leaves', 'icon' => 'calendar-minus', 'count' => $c, 'link' => '/admin/backoffice'];
            try { $c = (int)$db->query("SELECT COUNT(DISTINCT user_id) as c FROM training_enrollments WHERE status='enrolled'")->fetch(\PDO::FETCH_ASSOC)['c']; } catch (\Throwable $e) { $c = 0; }
            $widgets[] = ['title' => 'In Training', 'icon' => 'graduation-cap', 'count' => $c, 'link' => '/admin/backoffice'];
            $data['widgets'] = $widgets;
            $analytics = [];
            try {
                $rows = $db->query("SELECT role, COUNT(*) as cnt FROM users WHERE role IN ('employee','telecaller','backoffice_staff','content_writer','graphic_designer','data_entry_operator','senior_developer','developer') GROUP BY role ORDER BY cnt DESC")->fetchAll(\PDO::FETCH_ASSOC);
                $analytics['labels'] = array_column($rows, 'role');
                $analytics['data'] = array_column($rows, 'cnt');
            } catch (\Throwable $e) { $analytics = ['labels' => [], 'data' => []]; }
            $data['analytics'] = $analytics;
        } catch (\Throwable $e) { error_log('HR Dashboard error: ' . $e->getMessage()); }
        return $data;
    }

    public function director()
    {
        // MERGED: no dedicated director dashboard exists (generic
        // dashboard/director_dashboard view was never built) — directors
        // land on the consolidated ERP Overview, same as admin roles.
        header('Location: ' . BASE_URL . '/admin/erp');
        exit;
    }
    public function finance()
    {
        // MERGED: canonical finance dashboard is MoneyWorkflowController
        // (/admin/finance). The generic dashboard/finance_dashboard view
        // was never built — redirect there.
        header('Location: ' . BASE_URL . '/admin/finance');
        exit;
    }

    public function hr()
    {
        $data = $this->getHrDashboardData();
        $this->render('dashboard/hr_dashboard', $data);
    }

    public function it()
    {
        $data = $this->getItDashboardData();
        $this->render('dashboard/it_dashboard', $data);
    }

    private function getItDashboardData()
    {
        $data = ['page_title' => 'IT Dashboard'];
        $widgets = [];
        $recentErrors = [];
        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            $tid = (int) $this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $tidParams = $tid > 1 ? [$tid] : [];
            $count = function (string $sql) use ($db, $tidSql, $tidParams): int {
                try {
                    $stmt = $db->prepare($sql . $tidSql);
                    $stmt->execute($tidParams);
                    return (int) ($stmt->fetch(\PDO::FETCH_ASSOC)['c'] ?? 0);
                } catch (\Throwable $e) {
                    return 0;
                }
            };
            $widgets[] = ['title' => 'Total Users', 'icon' => 'users', 'count' => $count("SELECT COUNT(*) AS c FROM users WHERE 1=1"), 'link' => '/admin/users'];
            $widgets[] = ['title' => 'Online (15m)', 'icon' => 'signal', 'count' => $count("SELECT COUNT(*) AS c FROM users WHERE last_login_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)"), 'link' => '/admin/users'];
            $widgets[] = ['title' => 'Active API Keys', 'icon' => 'key', 'count' => $count("SELECT COUNT(*) AS c FROM api_keys WHERE is_active = 1"), 'link' => '/admin/api-keys'];

            $logPath = dirname(__DIR__, 3) . '/logs/php_error.log';
            $todayPrefix = '[' . date('d-M-Y') . ' ';
            $errorsToday = 0;
            if (is_file($logPath)) {
                $fh = fopen($logPath, 'r');
                if ($fh) {
                    $tail = '';
                    $size = filesize($logPath);
                    if ($size > 65536) {
                        fseek($fh, $size - 65536);
                    }
                    $chunk = stream_get_contents($fh);
                    fclose($fh);
                    if (is_string($chunk) && $chunk !== '') {
                        $tail = $chunk;
                        $lines = explode("\n", $chunk);
                        foreach ($lines as $line) {
                            if (str_starts_with($line, '[')) {
                                $recentErrors[] = $line;
                            }
                        }
                        $recentErrors = array_slice(array_reverse($recentErrors), 0, 10);
                        $fh2 = fopen($logPath, 'r');
                        if ($fh2) {
                            while (($line = fgets($fh2)) !== false) {
                                if (str_starts_with($line, $todayPrefix)) {
                                    $errorsToday++;
                                }
                            }
                            fclose($fh2);
                        }
                    }
                }
            }
            $widgets[] = ['title' => 'Log Errors Today', 'icon' => 'bug', 'count' => $errorsToday, 'link' => '/admin/monitoring'];
        } catch (\Throwable $e) {
            error_log('IT Dashboard error: ' . $e->getMessage());
        }
        $data['widgets'] = $widgets;
        $data['recent_errors'] = $recentErrors;
        $data['php_version'] = PHP_VERSION;
        $data['nightly_tasks'] = [
            'AI Health Check (DAILY 15)',
            'Churn Prediction Refresh (DAILY 16)',
            'AI Employee Worker (DAILY 17)',
            'PHP Error Probe (DAILY 18)',
        ];
        return $data;
    }

    public function marketing()
    {
        $data = $this->getMarketingDashboardData();
        $this->render('dashboard/marketing_dashboard', $data);
    }

    private function getMarketingDashboardData()
    {
        $data = ['page_title' => 'Marketing Dashboard'];
        $widgets = [];
        $leadsBySource = [];
        $recentCampaigns = [];
        $leadsTrend = [];
        $campaignTotals = ['sent' => 0, 'opened' => 0, 'clicked' => 0];
        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            $tid = (int) $this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $tidParams = $tid > 1 ? [$tid] : [];
            $count = function (string $sql) use ($db, $tidSql, $tidParams): int {
                try {
                    $stmt = $db->prepare($sql . $tidSql);
                    $stmt->execute($tidParams);
                    return (int) ($stmt->fetch(\PDO::FETCH_ASSOC)['c'] ?? 0);
                } catch (\Throwable $e) {
                    return 0;
                }
            };
            $widgets[] = ['title' => 'Total Campaigns', 'icon' => 'bullhorn', 'count' => $count("SELECT COUNT(*) AS c FROM marketing_campaigns WHERE 1=1")];
            $widgets[] = ['title' => 'Sending Campaigns', 'icon' => 'paper-plane', 'count' => $count("SELECT COUNT(*) AS c FROM marketing_campaigns WHERE status = 'sending'")];
            $widgets[] = ['title' => 'Blog Posts', 'icon' => 'blog', 'count' => $count("SELECT COUNT(*) AS c FROM blog_posts WHERE 1=1")];
            $widgets[] = ['title' => 'Promo Offers', 'icon' => 'tags', 'count' => $count("SELECT COUNT(*) AS c FROM promotional_offers WHERE 1=1")];
            try {
                $stmt = $db->prepare("SELECT COALESCE(NULLIF(source, ''), 'unknown') AS source, COUNT(*) AS c FROM leads WHERE 1=1{$tidSql} GROUP BY source ORDER BY c DESC LIMIT 8");
                $stmt->execute($tidParams);
                $leadsBySource = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                $leadsBySource = [];
            }
            try {
                $stmt = $db->prepare("SELECT DATE(created_at) AS d, COUNT(*) AS c FROM leads WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY){$tidSql} GROUP BY DATE(created_at)");
                $stmt->execute($tidParams);
                $byDate = [];
                foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $r) {
                    $byDate[(string) $r['d']] = (int) $r['c'];
                }
                for ($i = 13; $i >= 0; $i--) {
                    $day = date('Y-m-d', strtotime("-{$i} days"));
                    $leadsTrend[] = ['date' => $day, 'c' => $byDate[$day] ?? 0];
                }
            } catch (\Throwable $e) {
                $leadsTrend = [];
            }
            try {
                $stmt = $db->prepare("SELECT id, name, status, created_at FROM marketing_campaigns WHERE 1=1{$tidSql} ORDER BY id DESC LIMIT 8");
                $stmt->execute($tidParams);
                $recentCampaigns = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                $recentCampaigns = [];
            }
            try {
                $stmt = $db->prepare("SELECT COALESCE(SUM(sent_count), 0) AS sent, COALESCE(SUM(opened_count), 0) AS opened, COALESCE(SUM(clicked_count), 0) AS clicked FROM marketing_campaigns WHERE 1=1{$tidSql}");
                $stmt->execute($tidParams);
                $tot = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];
                $campaignTotals = ['sent' => (int) ($tot['sent'] ?? 0), 'opened' => (int) ($tot['opened'] ?? 0), 'clicked' => (int) ($tot['clicked'] ?? 0)];
            } catch (\Throwable $e) {
                $campaignTotals = ['sent' => 0, 'opened' => 0, 'clicked' => 0];
            }
        } catch (\Throwable $e) {
            error_log('Marketing Dashboard error: ' . $e->getMessage());
        }
        $data['widgets'] = $widgets;
        $data['leads_by_source'] = $leadsBySource;
        $data['recent_campaigns'] = $recentCampaigns;
        $data['campaign_totals'] = $campaignTotals;
        $data['leads_trend'] = $leadsTrend;
        return $data;
    }

    public function operations()
    {
        $data = $this->getOperationsDashboardData();
        $this->render('dashboard/operations_dashboard', $data);
    }

    private function getOperationsDashboardData()
    {
        $data = ['page_title' => 'Operations Dashboard'];
        $widgets = [];
        $recentRequests = [];
        $recentTickets = [];
        $requestsByStatus = [];
        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            $tid = (int) $this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $tidParams = $tid > 1 ? [$tid] : [];
            $count = function (string $sql) use ($db, $tidSql, $tidParams): int {
                try {
                    $stmt = $db->prepare($sql . $tidSql);
                    $stmt->execute($tidParams);
                    return (int) ($stmt->fetch(\PDO::FETCH_ASSOC)['c'] ?? 0);
                } catch (\Throwable $e) {
                    return 0;
                }
            };
            $widgets[] = ['title' => 'Attendance Today', 'icon' => 'user-check', 'count' => $count("SELECT COUNT(*) AS c FROM attendance WHERE DATE(date) = CURDATE()")];
            $widgets[] = ['title' => 'Pending Leaves', 'icon' => 'calendar-minus', 'count' => $count("SELECT COUNT(*) AS c FROM leave_applications WHERE status = 'pending'")];
            $widgets[] = ['title' => 'Dept Requests Pending', 'icon' => 'tasks', 'count' => $count("SELECT COUNT(*) AS c FROM department_requests WHERE status NOT IN ('closed','resolved','rejected')")];
            $widgets[] = ['title' => 'Support Tickets Open', 'icon' => 'life-ring', 'count' => $count("SELECT COUNT(*) AS c FROM support_tickets WHERE status != 'closed'")];
            try {
                $stmt = $db->prepare("SELECT id, title, status, created_at FROM department_requests WHERE 1=1{$tidSql} ORDER BY id DESC LIMIT 8");
                $stmt->execute($tidParams);
                $recentRequests = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                $recentRequests = [];
            }
            try {
                $stmt = $db->prepare("SELECT id, status, created_at FROM support_tickets WHERE 1=1{$tidSql} ORDER BY id DESC LIMIT 8");
                $stmt->execute($tidParams);
                $recentTickets = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                $recentTickets = [];
            }
            try {
                $stmt = $db->prepare("SELECT status, COUNT(*) AS c FROM department_requests WHERE 1=1{$tidSql} GROUP BY status ORDER BY c DESC");
                $stmt->execute($tidParams);
                $requestsByStatus = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                $requestsByStatus = [];
            }
        } catch (\Throwable $e) {
            error_log('Operations Dashboard error: ' . $e->getMessage());
        }
        $data['widgets'] = $widgets;
        $data['recent_requests'] = $recentRequests;
        $data['recent_tickets'] = $recentTickets;
        $data['requests_by_status'] = $requestsByStatus;
        return $data;
    }

    public function sales()
    {
        // MERGED: canonical sales dashboard is
        // Admin\SalesManagerDashboardController (/admin/sales-dashboard,
        // view admin/sales_dashboard/index). The generic
        // dashboard/sales_dashboard view was never built — redirect there.
        header('Location: ' . BASE_URL . '/admin/sales-dashboard');
        exit;
    }

    public function superadmin()
    {
        // MERGED: super admins land on the consolidated ERP Overview
        // (same target index() uses); dashboard/superadmin_dashboard
        // view was never built.
        header('Location: ' . BASE_URL . '/admin/erp');
        exit;
    }

    /**
     * Get current user role
     */
    private function getCurrentUserRole()
    {
        // Check admin session first, then user session, then fallback to guest
        return $_SESSION['admin_role'] ?? $_SESSION['role'] ?? 'guest';
    }

    /**
     * Get admin dashboard data
     * @return array Admin dashboard data
     */
    private function getAdminDashboard()
    {
        $dashboardData = [
            'role' => 'admin',
            'title' => 'Admin Dashboard',
            'permissions' => RBACManager::getRolePermissions(RBACManager::ROLE_ADMIN),
            'widgets' => [
                'user_management' => [
                    'title' => 'User Management',
                    'icon' => 'users',
                    'count' => $this->getTotalUsers(),
                    'link' => '/admin/users'
                ],
                'property_management' => [
                    'title' => 'Property Management',
                    'icon' => 'home',
                    'count' => $this->getTotalProperties(),
                    'link' => '/admin/properties'
                ],
                'reports' => [
                    'title' => 'Reports',
                    'icon' => 'chart-bar',
                    'count' => $this->getTotalReports(),
                    'link' => '/admin/reports'
                ],
                'system_settings' => [
                    'title' => 'System Settings',
                    'icon' => 'cog',
                    'count' => 'Settings',
                    'link' => '/admin/settings'
                ]
            ],
            'recent_activities' => $this->getRecentActivities('admin'),
            'analytics' => $this->getAdminAnalytics(),
            'quick_actions' => [
                'add_user' => '/admin/users/create',
                'add_property' => '/admin/properties/create',
                'view_reports' => '/admin/reports',
                'system_backup' => '/admin/backup'
            ]
        ];

        return $dashboardData;
    }

    /**
     * Get manager dashboard data
     * @return array Manager dashboard data
     */
    private function getManagerDashboard()
    {
        $dashboardData = [
            'role' => 'manager',
            'title' => 'Manager Dashboard',
            'permissions' => RBACManager::getRolePermissions(RBACManager::ROLE_MANAGER),
            'widgets' => [
                'team_members' => [
                    'title' => 'Team Members',
                    'icon' => 'users',
                    'count' => $this->getTeamMemberCount(),
                    'link' => '/manager/team'
                ],
                'properties' => [
                    'title' => 'Properties',
                    'icon' => 'home',
                    'count' => $this->getManagerProperties(),
                    'link' => '/manager/properties'
                ],
                'reports' => [
                    'title' => 'Reports',
                    'icon' => 'chart-bar',
                    'count' => $this->getManagerReports(),
                    'link' => '/manager/reports'
                ],
                'performance' => [
                    'title' => 'Team Performance',
                    'icon' => 'trophy',
                    'count' => $this->getTeamPerformance(),
                    'link' => '/manager/performance'
                ]
            ],
            'recent_activities' => $this->getRecentActivities('manager'),
            'analytics' => $this->getManagerAnalytics(),
            'quick_actions' => [
                'assign_task' => '/manager/tasks/assign',
                'view_team' => '/manager/team',
                'generate_report' => '/manager/reports/generate',
                'team_meeting' => '/manager/meetings'
            ]
        ];

        return $dashboardData;
    }

    /**
     * Get associate dashboard data
     * @return array Associate dashboard data
     */
    private function getAssociateDashboard()
    {
        $dashboardData = [
            'role' => 'associate',
            'title' => 'Associate Dashboard',
            'permissions' => RBACManager::getRolePermissions(RBACManager::ROLE_ASSOCOCIATE),
            'widgets' => [
                'my_properties' => [
                    'title' => 'My Properties',
                    'icon' => 'home',
                    'count' => $this->getAssociateProperties(),
                    'link' => '/associate/properties'
                ],
                'clients' => [
                    'title' => 'My Clients',
                    'icon' => 'users',
                    'count' => $this->getAssociateClients(),
                    'link' => '/associate/clients'
                ],
                'commissions' => [
                    'title' => 'Commissions',
                    'icon' => 'dollar-sign',
                    'count' => $this->getAssociateCommissions(),
                    'link' => '/associate/commissions'
                ],
                'leads' => [
                    'title' => 'Leads',
                    'icon' => 'phone',
                    'count' => $this->getAssociateLeads(),
                    'link' => '/associate/leads'
                ]
            ],
            'recent_activities' => $this->getRecentActivities('associate'),
            'analytics' => $this->getAssociateAnalytics(),
            'quick_actions' => [
                'add_property' => '/associate/properties/add',
                'add_client' => '/associate/clients/add',
                'view_commission' => '/associate/commissions',
                'follow_up' => '/associate/followup'
            ]
        ];

        return $dashboardData;
    }

    /**
     * Get user dashboard data
     * @return array User dashboard data
     */
    private function getUserDashboard()
    {
        $dashboardData = [
            'role' => 'user',
            'title' => 'User Dashboard',
            'permissions' => RBACManager::getRolePermissions(RBACManager::ROLE_USER),
            'widgets' => [
                'saved_properties' => [
                    'title' => 'Saved Properties',
                    'icon' => 'heart',
                    'count' => $this->getUserSavedProperties(),
                    'link' => '/user/saved'
                ],
                'search_history' => [
                    'title' => 'Search History',
                    'icon' => 'search',
                    'count' => $this->getUserSearchHistory(),
                    'link' => '/user/history'
                ],
                'bookings' => [
                    'title' => 'My Bookings',
                    'icon' => 'calendar',
                    'count' => $this->getUserBookings(),
                    'link' => '/user/bookings'
                ],
                'profile' => [
                    'title' => 'Profile',
                    'icon' => 'user',
                    'count' => 'Complete',
                    'link' => '/user/profile'
                ]
            ],
            'recent_activities' => $this->getRecentActivities('user'),
            'analytics' => $this->getUserAnalytics(),
            'quick_actions' => [
                'search_property' => '/properties/search',
                'view_saved' => '/user/saved',
                'book_property' => '/user/bookings',
                'update_profile' => '/user/profile/edit'
            ]
        ];

        return $dashboardData;
    }

    /**
     * Get guest dashboard data
     * @return array Guest dashboard data
     */
    private function getGuestDashboard()
    {
        $dashboardData = [
            'role' => 'guest',
            'title' => 'Welcome Dashboard',
            'permissions' => RBACManager::getRolePermissions(RBACManager::ROLE_GUEST),
            'widgets' => [
                'featured_properties' => [
                    'title' => 'Featured Properties',
                    'icon' => 'star',
                    'count' => $this->getFeaturedProperties(),
                    'link' => '/properties/featured'
                ],
                'recent_properties' => [
                    'title' => 'Recent Properties',
                    'icon' => 'clock',
                    'count' => $this->getRecentProperties(),
                    'link' => '/properties/recent'
                ],
                'popular_locations' => [
                    'title' => 'Popular Locations',
                    'icon' => 'map-marker',
                    'count' => $this->getPopularLocations(),
                    'link' => '/properties/locations'
                ],
                'register' => [
                    'title' => 'Register',
                    'icon' => 'user-plus',
                    'count' => 'Join Now',
                    'link' => '/auth/register'
                ]
            ],
            'recent_activities' => [],
            'analytics' => $this->getGuestAnalytics(),
            'quick_actions' => [
                'search_property' => '/properties/search',
                'register' => '/auth/register',
                'login' => '/auth/login',
                'browse_properties' => '/properties'
            ]
        ];

        return $dashboardData;
    }

    /**
     * Get default dashboard data
     * @return array Default dashboard data
     */
    private function getDefaultDashboard()
    {
        return [
            'role' => 'default',
            'title' => 'Dashboard',
            'widgets' => [
                'welcome' => [
                    'title' => 'Welcome',
                    'icon' => 'home',
                    'count' => 'APS Dream Home',
                    'link' => '/'
                ]
            ],
            'recent_activities' => [],
            'analytics' => [],
            'quick_actions' => [
                'home' => '/',
                'login' => '/auth/login',
                'register' => '/auth/register'
            ]
        ];
    }

    /**
     * Get total users count
     * @return int Total users
     */
    private function getTotalUsers()
    {
        try {
            $result = $this->db->fetch("SELECT COUNT(*) as count FROM users WHERE status = 'active'");
            return $result['count'] ?? 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Get total properties count
     * @return int Total properties
     */
    private function getTotalProperties()
    {
        try {
            $result = $this->db->fetch("SELECT COUNT(*) as count FROM properties WHERE status = 'active'");
            return $result['count'] ?? 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Get total reports count
     * @return int Total reports
     */
    private function getTotalReports()
    {
        try {
            $result = $this->db->fetch("SELECT COUNT(*) as count FROM reports WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
            return $result['count'] ?? 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Get recent activities for role
     * @param string $role User role
     * @return array Recent activities
     */
    public function getRecentActivitiesForRole($role)
    {
        try {
            $sql = "SELECT ual.*, u.name as user_name FROM user_activity_logs_unified ual LEFT JOIN users u ON ual.user_id = u.id ORDER BY ual.created_at DESC LIMIT 10";
            return $this->db->fetchAll($sql);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Get admin analytics
     * @return array Admin analytics
     */
    private function getAdminAnalytics()
    {
        return [
            'user_growth' => $this->getUserGrowthData(),
            'property_stats' => $this->getPropertyStats(),
            'revenue_data' => $this->getRevenueData(),
            'system_health' => $this->getSystemHealth()
        ];
    }

    /**
     * Get manager analytics
     * @return array Manager analytics
     */
    private function getManagerAnalytics()
    {
        return [
            'team_performance' => $this->getTeamPerformanceData(),
            'property_sales' => $this->getPropertySalesData(),
            'client_satisfaction' => $this->getClientSatisfactionData(),
            'target_achievement' => $this->getTargetAchievementData()
        ];
    }

    /**
     * Get associate analytics
     * @return array Associate analytics
     */
    private function getAssociateAnalytics()
    {
        return [
            'sales_performance' => $this->getSalesPerformanceData(),
            'client_conversion' => $this->getClientConversionData(),
            'commission_earned' => $this->getCommissionEarnedData(),
            'lead_conversion' => $this->getLeadConversionData()
        ];
    }

    /**
     * Get user analytics
     * @return array User analytics
     */
    private function getUserAnalytics()
    {
        return [
            'property_views' => $this->getPropertyViewsData(),
            'search_patterns' => $this->getSearchPatternsData(),
            'booking_history' => $this->getBookingHistoryData(),
            'preferences' => $this->getPreferencesData()
        ];
    }

    /**
     * Get guest analytics
     * @return array Guest analytics
     */
    private function getGuestAnalytics()
    {
        return [
            'popular_properties' => $this->getPopularPropertiesData(),
            'trending_locations' => $this->getTrendingLocationsData(),
            'market_insights' => $this->getMarketInsightsData(),
            'featured_listings' => $this->getFeaturedListingsData()
        ];
    }

    private function getTeamMemberCount()
    {
        try { return (int)$this->db->fetch("SELECT COUNT(*) c FROM users WHERE role IN ('associate','agent','employee')")['c']; } catch (\Throwable $e) { return 0; }
    }
    private function getManagerProperties()
    {
        try { return (int)$this->db->fetch("SELECT COUNT(*) c FROM properties WHERE status='active'")['c']; } catch (\Throwable $e) { return 0; }
    }
    private function getManagerReports()
    {
        try { return (int)$this->db->fetch("SELECT COUNT(*) c FROM reports WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")['c']; } catch (\Throwable $e) { return 0; }
    }
    private function getAssociateProperties()
    {
        try { $uid = $_SESSION['user_id'] ?? 0; return (int)$this->db->fetch("SELECT COUNT(*) c FROM user_properties WHERE user_id=?", [$uid])['c']; } catch (\Throwable $e) { return 0; }
    }
    private function getAssociateClients()
    {
        try { $uid = $_SESSION['user_id'] ?? 0; $tid = (int)$this->tenantId(); $tidSql = $tid > 1 ? ' AND tenant_id = ?' : ''; $tidP = $tid > 1 ? [$tid] : []; return (int)$this->db->fetch("SELECT COUNT(*) c FROM leads WHERE assigned_to=?{$tidSql}", array_merge([$uid], $tidP))['c']; } catch (\Throwable $e) { return 0; }
    }
    private function getAssociateCommissions()
    {
        try { $uid = $_SESSION['user_id'] ?? 0; return (float)($this->db->fetch("SELECT COALESCE(SUM(amount),0) c FROM mlm_commission_ledger WHERE beneficiary_user_id=?", [$uid])['c'] ?? 0); } catch (\Throwable $e) { return 0; }
    }
    private function getAssociateLeads()
    {
        try { $uid = $_SESSION['user_id'] ?? 0; $tid = (int)$this->tenantId(); $tidSql = $tid > 1 ? ' AND tenant_id = ?' : ''; $tidP = $tid > 1 ? [$tid] : []; return (int)$this->db->fetch("SELECT COUNT(*) c FROM leads WHERE assigned_to=?{$tidSql}", array_merge([$uid], $tidP))['c']; } catch (\Throwable $e) { return 0; }
    }
    private function getUserSavedProperties()
    {
        try { $uid = $_SESSION['user_id'] ?? 0; return (int)$this->db->fetch("SELECT COUNT(*) c FROM saved_searches WHERE user_id=?", [$uid])['c']; } catch (\Throwable $e) { return 0; }
    }
    private function getUserSearchHistory()
    {
        try { $uid = $_SESSION['user_id'] ?? 0; return (int)$this->db->fetch("SELECT COUNT(*) c FROM saved_searches WHERE user_id=?", [$uid])['c']; } catch (\Throwable $e) { return 0; }
    }
    private function getUserBookings()
    {
        try { $uid = $_SESSION['user_id'] ?? 0; return (int)$this->db->fetch("SELECT COUNT(*) c FROM plot_bookings WHERE customer_id=?", [$uid])['c']; } catch (\Throwable $e) { return 0; }
    }
    private function getFeaturedProperties()
    {
        try { return (int)$this->db->fetch("SELECT COUNT(*) c FROM properties WHERE status='active' AND is_featured=1")['c']; } catch (\Throwable $e) { return 0; }
    }
    private function getRecentProperties()
    {
        try { return (int)$this->db->fetch("SELECT COUNT(*) c FROM properties WHERE status='active' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")['c']; } catch (\Throwable $e) { return 0; }
    }
    private function getPopularLocations()
    {
        try { return (int)$this->db->fetch("SELECT COUNT(DISTINCT location) c FROM properties WHERE status='active' AND location IS NOT NULL AND location != ''")['c']; } catch (\Throwable $e) { return 0; }
    }
    private function getUserGrowthData()
    {
        try {
            $rows = $this->db->fetchAll("SELECT DATE(created_at) as day, COUNT(*) as cnt FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY day ORDER BY day ASC");
            return ['labels' => array_map(fn($d) => date('d M', strtotime($d['day'])), $rows), 'data' => array_column($rows, 'cnt')];
        } catch (\Throwable $e) { return ['labels' => [], 'data' => []]; }
    }
    private function getPropertyStats()
    {
        try {
            $total = (int)$this->db->fetch("SELECT COUNT(*) c FROM properties")['c'];
            $active = (int)$this->db->fetch("SELECT COUNT(*) c FROM properties WHERE status='active'")['c'];
            $sold = (int)$this->db->fetch("SELECT COUNT(*) c FROM properties WHERE status='sold'")['c'];
            return ['total' => $total, 'active' => $active, 'sold' => $sold, 'inactive' => $total - $active - $sold];
        } catch (\Throwable $e) { return ['total' => 0, 'active' => 0, 'sold' => 0, 'inactive' => 0]; }
    }
    private function getRevenueData()
    {
        try {
            $rows = $this->db->fetchAll("SELECT DATE(created_at) as day, COALESCE(SUM(amount),0) as total FROM payment_transactions WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY day ORDER BY day ASC");
            return ['labels' => array_map(fn($d) => date('d M', strtotime($d['day'])), $rows), 'data' => array_column($rows, 'total')];
        } catch (\Throwable $e) { return ['labels' => [], 'data' => []]; }
    }
    private function getSystemHealth()
    {
        // No host-metrics source is wired in this stack (no server probe):
        // nulls render as '—' downstream instead of rand() fabrication.
        return ['cpu' => null, 'memory' => null, 'disk' => null, 'uptime' => null];
    }
    private function getTeamPerformanceData()
    {
        try {
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? " AND l.tenant_id = ?" : "";
            $tidParam = $tid > 1 ? [$tid] : [];
            $rows = $this->db->fetchAll("SELECT u.name, COUNT(l.id) as leads, SUM(CASE WHEN l.status='converted' THEN 1 ELSE 0 END) as conversions FROM users u LEFT JOIN leads l ON l.assigned_to=u.id WHERE u.role IN ('associate','agent'){$tidSql} GROUP BY u.id ORDER BY leads DESC LIMIT 10", $tidParam);
            return ['members' => $rows];
        } catch (\Throwable $e) { return ['members' => []]; }
    }
    private function getPropertySalesData()
    {
        try {
            $rows = $this->db->fetchAll("SELECT DATE(created_at) as day, COUNT(*) as cnt FROM plot_bookings WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY day ORDER BY day ASC");
            return ['labels' => array_map(fn($d) => date('d M', strtotime($d['day'])), $rows), 'data' => array_column($rows, 'cnt')];
        } catch (\Throwable $e) { return ['labels' => [], 'data' => []]; }
    }
    private function getClientSatisfactionData()
    {
        try { $nps = (int)($this->db->fetch("SELECT COALESCE(AVG(rating),0) c FROM testimonials WHERE status='approved'")['c'] ?? 0); return ['nps' => $nps, 'total_reviews' => (int)$this->db->fetch("SELECT COUNT(*) c FROM testimonials WHERE status='approved'")['c']]; } catch (\Throwable $e) { return ['nps' => 0, 'total_reviews' => 0]; }
    }
    private function getTargetAchievementData()
    {
        // sales_targets is a shell table (id/tenant_id/timestamps only — no
        // target_amount/target_date): keep its failure isolated so the real
        // payment_transactions actual still runs instead of zeroing both.
        $tid = (int)$this->tenantId();
        $target = 0.0;
        try {
            $target = (float)($this->db->fetch("SELECT COALESCE(SUM(target_amount),0) c FROM sales_targets WHERE MONTH(target_date)=MONTH(NOW()) AND YEAR(target_date)=YEAR(NOW()) AND tenant_id = ?", [$tid])['c'] ?? 0);
        } catch (\Throwable $e) { error_log('getTargetAchievementData target: ' . $e->getMessage()); }
        $actual = 0.0;
        try {
            $actual = (float)($this->db->fetch("SELECT COALESCE(SUM(amount),0) c FROM payment_transactions WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW()) AND tenant_id = ?", [$tid])['c'] ?? 0);
        } catch (\Throwable $e) { error_log('getTargetAchievementData actual: ' . $e->getMessage()); }
        return ['target' => $target, 'actual' => $actual, 'percentage' => $target > 0 ? round(($actual / $target) * 100) : 0];
    }
    private function getSalesPerformanceData()
    {
        try {
            $uid = $_SESSION['user_id'] ?? 0;
            $total = (float)($this->db->fetch("SELECT COALESCE(SUM(amount),0) c FROM mlm_commission_ledger WHERE beneficiary_user_id=?", [$uid])['c'] ?? 0);
            $month = (float)($this->db->fetch("SELECT COALESCE(SUM(amount),0) c FROM mlm_commission_ledger WHERE beneficiary_user_id=? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)", [$uid])['c'] ?? 0);
            return ['total_earned' => $total, 'month_earned' => $month];
        } catch (\Throwable $e) { return ['total_earned' => 0, 'month_earned' => 0]; }
    }
    private function getClientConversionData()
    {
        try {
            $uid = $_SESSION['user_id'] ?? 0;
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $tidParam = $tid > 1 ? [$tid] : [];
            $total = (int)$this->db->fetch("SELECT COUNT(*) c FROM leads WHERE assigned_to=?{$tidSql}", array_merge([$uid], $tidParam))['c'];
            $converted = (int)$this->db->fetch("SELECT COUNT(*) c FROM leads WHERE assigned_to=? AND status='converted'{$tidSql}", array_merge([$uid], $tidParam))['c'];
            return ['total' => $total, 'converted' => $converted, 'rate' => $total > 0 ? round(($converted / $total) * 100) : 0];
        } catch (\Throwable $e) { return ['total' => 0, 'converted' => 0, 'rate' => 0]; }
    }
    private function getCommissionEarnedData()
    {
        try {
            $uid = $_SESSION['user_id'] ?? 0;
            $rows = $this->db->fetchAll("SELECT DATE(created_at) as day, SUM(amount) as total FROM mlm_commission_ledger WHERE beneficiary_user_id=? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY day ORDER BY day ASC", [$uid]);
            return ['labels' => array_map(fn($d) => date('d M', strtotime($d['day'])), $rows), 'data' => array_column($rows, 'total')];
        } catch (\Throwable $e) { return ['labels' => [], 'data' => []]; }
    }
    private function getLeadConversionData()
    {
        try {
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' WHERE tenant_id = ?' : '';
            $tidParam = $tid > 1 ? [$tid] : [];
            $rows = $this->db->fetchAll("SELECT status, COUNT(*) as cnt FROM leads{$tidSql} GROUP BY status ORDER BY cnt DESC", $tidParam);
            return ['labels' => array_column($rows, 'status'), 'data' => array_column($rows, 'cnt')];
        } catch (\Throwable $e) { return ['labels' => [], 'data' => []]; }
    }
    private function getPropertyViewsData()
    {
        try {
            $rows = $this->db->fetchAll("SELECT DATE(viewed_at) as day, COUNT(*) as cnt FROM property_views WHERE viewed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY day ORDER BY day ASC");
            return ['labels' => array_map(fn($d) => date('d M', strtotime($d['day'])), $rows), 'data' => array_column($rows, 'cnt')];
        } catch (\Throwable $e) { return ['labels' => [], 'data' => []]; }
    }
    private function getSearchPatternsData()
    {
        try {
            $rows = $this->db->fetchAll("SELECT name AS search_term, COUNT(*) as cnt FROM saved_searches WHERE name IS NOT NULL GROUP BY search_term ORDER BY cnt DESC LIMIT 10");
            return ['terms' => array_column($rows, 'search_term'), 'counts' => array_column($rows, 'cnt')];
        } catch (\Throwable $e) { return ['terms' => [], 'counts' => []]; }
    }
    private function getBookingHistoryData()
    {
        try {
            $uid = $_SESSION['user_id'] ?? 0;
            $rows = $this->db->fetchAll("SELECT DATE(created_at) as day, COUNT(*) as cnt FROM plot_bookings WHERE customer_id=? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY day ORDER BY day ASC", [$uid]);
            return ['labels' => array_map(fn($d) => date('d M', strtotime($d['day'])), $rows), 'data' => array_column($rows, 'cnt')];
        } catch (\Throwable $e) { return ['labels' => [], 'data' => []]; }
    }
    private function getPreferencesData()
    {
        return ['notifications' => true, 'email_alerts' => true, 'sms_alerts' => false];
    }
    private function getPopularPropertiesData()
    {
        try {
            $rows = $this->db->fetchAll("SELECT title, price, location FROM properties WHERE status='active' ORDER BY views DESC LIMIT 5");
            return $rows;
        } catch (\Throwable $e) { return []; }
    }
    private function getTrendingLocationsData()
    {
        try {
            $rows = $this->db->fetchAll("SELECT location, COUNT(*) as cnt FROM properties WHERE status='active' AND location IS NOT NULL GROUP BY location ORDER BY cnt DESC LIMIT 5");
            return $rows;
        } catch (\Throwable $e) { return []; }
    }
    private function getMarketInsightsData()
    {
        try {
            $avgPrice = (float)($this->db->fetch("SELECT COALESCE(AVG(price),0) c FROM properties WHERE status='active'")['c'] ?? 0);
            $totalProperties = (int)$this->db->fetch("SELECT COUNT(*) c FROM properties WHERE status='active'")['c'];
            return ['avg_price' => $avgPrice, 'total_properties' => $totalProperties, 'market_trend' => 'stable'];
        } catch (\Throwable $e) { return ['avg_price' => 0, 'total_properties' => 0, 'market_trend' => 'unknown']; }
    }
    private function getFeaturedListingsData()
    {
        try {
            $rows = $this->db->fetchAll("SELECT p.id, p.title, p.price, p.location, (SELECT image_path FROM property_images WHERE property_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS image FROM properties p WHERE p.status='active' AND p.featured=1 LIMIT 5");
            return $rows;
        } catch (\Throwable $e) { return []; }
    }

    public function getPerformanceData($role = null)
    {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'role' => $role,
            'data' => [
                'leads' => 0,
                'conversions' => 0,
                'revenue' => 0,
                'properties' => 0
            ]
        ]);
        exit;
    }

    public function getAnalytics($role = null)
    {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'role' => $role,
            'data' => [
                'views' => 0,
                'inquiries' => 0,
                'bookings' => 0
            ]
        ]);
        exit;
    }

    /**
     * Get network tree (API)
     */
    public function getNetworkTree()
    {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => []]);
        exit;
    }

    /**
     * Get revenue analytics (API)
     */
    public function getRevenueAnalytics()
    {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => ['total_revenue' => 0, 'monthly' => []]]);
        exit;
    }

    /**
     * Get team performance (was private, now public for API route)
     */
    public function getTeamPerformance()
    {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => ['members' => 0, 'performance' => []]]);
        exit;
    }

    /**
     * Get financial analytics (API)
     */
    public function getFinancialAnalytics()
    {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => ['total_revenue' => 0, 'expenses' => 0, 'profit' => 0]]);
        exit;
    }

    /**
     * Get expense breakdown (API)
     */
    public function getExpenseBreakdown()
    {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => ['categories' => []]]);
        exit;
    }

    /**
     * Get construction analytics (API)
     */
    public function getConstructionAnalytics()
    {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => ['projects' => 0, 'milestones' => []]]);
        exit;
    }

    /**
     * Get material status (API)
     */
    public function getMaterialStatus()
    {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => ['materials' => []]]);
        exit;
    }
}
