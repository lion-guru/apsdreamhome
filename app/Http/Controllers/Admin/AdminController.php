<?php

/**
 * Admin Controller
 * Handles admin dashboard, property management, user management, and settings
 */

namespace App\Http\Controllers\Admin;

use App\Traits\TenantAwareTrait;
use App\Http\Controllers\BaseController;
use App\Http\Middleware\RBACManager;
use App\Core\Cache;
use App\Models\Property;
use App\Models\User;

use Exception;

class AdminController extends BaseController
{
    use TenantAwareTrait;

    public function __construct()
    {
        parent::__construct();
        // Set admin layout
        $this->layout = 'layouts/admin';

        // Initialize data array for view rendering
        $this->data = [];
    }

    /**
     * Get current admin/user ID from session (used by audit logging)
     */
    protected function getUserId(): int
    {
        return (int)($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
    }

    /**
     * Get current admin/user role from session (used by audit logging)
     */
    protected function getUserRole(): string
    {
        return $_SESSION['admin_role'] ?? $_SESSION['role'] ?? 'admin';
    }

    /**
     * Alias for getUserId() (used by DocumentEsignController)
     */
    protected function getAdminId(): int
    {
        return $this->getUserId();
    }

    /**
     * Get POST input from request body
     */
    protected function getPostInput(): array
    {
        $input = $_POST;
        $json = json_decode(file_get_contents('php://input'), true);
        if (is_array($json)) {
            $input = array_merge($input, $json);
        }
        return $input;
    }

    /**
     * Enterprise Dashboard
     */
    public function enterpriseDashboard()
    {
        // Start session if not started
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        error_log("enterpriseDashboard: admin_id=" . ($_SESSION['admin_id'] ?? 'NOT SET') . ", admin_role=" . ($_SESSION['admin_role'] ?? 'NOT SET') . ", role=" . ($_SESSION['role'] ?? 'NOT SET') . ", session_id=" . session_id());

        // Check if admin is logged in — allow any role with RBAC menu permissions
        if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'] ?? $_SESSION['role'] ?? '', self::ADMIN_ROLES)) {
            error_log("enterpriseDashboard: FAILED auth check, redirecting");
            $_SESSION['error'] = 'Admin access required';
            header('Location: ' . BASE_URL . self::portalHomeForRole(RBACManager::getUserRole()));
            exit;
        }

        try {
            // Get dashboard statistics
            $stats = [
                'total_users' => $this->getTotalUsers(),
                'total_properties' => $this->getTotalProperties(),
                'total_inquiries' => $this->getTotalInquiries(),
                'total_revenue' => $this->getTotalRevenue(),
                'active_properties' => $this->getActiveProperties(),
                'new_users_today' => $this->getNewUsersToday(),
                'pending_approvals' => $this->getPendingApprovals(),
                'system_health' => $this->getSystemHealth(),

                // 360° Interlinking Summary Stats
                'customer_360_complete' => $this->getCustomer360Complete(),
                'associate_360_complete' => $this->getAssociate360Complete(),
                'plot_360_complete' => $this->getPlot360Complete(),
                'booking_360_complete' => $this->getBooking360Complete(),
                'colony_360_complete' => $this->getColony360Complete()
            ];

            // Get recent activities
            $recentActivities = $this->getRecentActivities();

            // Get charts data
            $chartsData = $this->getChartsData();

            // Get recent leads for dashboard widget
            $recentLeads = [];
            try {
                $tid = (int)$this->tenantId();
                $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
                $tidParam = $tid > 1 ? [$tid] : [];
                $recentLeads = $this->db->fetchAll("SELECT * FROM leads WHERE 1=1{$tidSql} ORDER BY created_at DESC LIMIT 5", $tidParam) ?: [];
            } catch (\Throwable $e) {
                $recentLeads = [];
            }

            $this->data = array_merge($this->data, [
                'stats' => $stats,
                'recent_activities' => $recentActivities,
                'charts_data' => $chartsData,
                'recent_leads' => $recentLeads,
                'page_title' => 'Enterprise Dashboard - ' . $this->getConfig('app_name'),
                'page_description' => 'SuperAdmin Control Center'
            ]);

            return $this->render('admin/dashboard', $this->data);
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Error loading enterprise dashboard: ' . $e->getMessage());
            return $this->render('admin/dashboard', [
                'page_title' => 'Enterprise Dashboard - ' . $this->getConfig('app_name'),
                'error' => true
            ]);
        }
    }

    /**
     * Admin Dashboard — shows Role-Based Dashboard (redirects to ERP Overview for admin users)
     */
    public function dashboard()
    {
        $this->erpOverview();
    }

    /**
     * Read a plain (non-secret) ERP setting from service_configs (group 'erp').
     */
    private function erpConfigValue(string $key, string $default = ''): string
    {
        try {
            $v = $this->db->fetch("SELECT config_value FROM service_configs WHERE group_name = 'erp' AND config_key = ? LIMIT 1", [$key])['config_value'] ?? null;
            return ($v === null || $v === '') ? $default : (string)$v;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * ERP tenant scope — honours superadmin ?tenant=N preview (tenant-1 sessions only).
     * Returns [sqlFragment, params, previewTenantId, actualTenantId].
     */
    private function erpScope(): array
    {
        $actualTenantId = $this->tenantId();
        $previewTenantId = 0;
        if ($actualTenantId === 1 && isset($_GET['tenant'])) {
            $pt = (int)$_GET['tenant'];
            if ($pt > 1) $previewTenantId = $pt;
        }
        [$sql, $params] = $previewTenantId > 0
            ? [' AND tenant_id = ?', [$previewTenantId]]
            : $this->tenantWhere();
        return [$sql, $params, $previewTenantId, $actualTenantId];
    }

    /**
     * Colony summary rows (available plots, bookings, value, collected), tenant-scoped, cached 60s.
     */
    private function erpColonySummary(array $tidParams): array
    {
        try {
            $cParams = [];
            $pSql = ''; $bSql = ''; $rSql = ''; $cSql = '';
            if ($tidParams) {
                $pSql = ' AND p.tenant_id = ?'; $cParams[] = $tidParams[0];
                $bSql = ' AND pb.tenant_id = ?'; $cParams[] = $tidParams[0];
                $rSql = ' AND r.tenant_id = ?'; $cParams[] = $tidParams[0];
                $cSql = ' AND c.tenant_id = ?'; $cParams[] = $tidParams[0];
            }
            $colonyQuery = "
                SELECT c.id, c.name, c.location,
                       COALESCE(pa.total_plots, 0) AS total_plots,
                       COALESCE(pa.available_plots, 0) AS available_plots,
                       COALESCE(bk.bookings, 0) AS bookings,
                       COALESCE(bk.booking_value, 0) AS booking_value,
                       COALESCE(rc.collected, 0) AS collected
                FROM colonies c
                LEFT JOIN (
                    SELECT colony_id, COUNT(*) AS total_plots,
                           SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available_plots
                    FROM plots p
                    WHERE p.colony_id IS NOT NULL{$pSql}
                    GROUP BY colony_id
                ) pa ON pa.colony_id = c.id
                LEFT JOIN (
                    SELECT colony_id, COUNT(*) AS bookings,
                           COALESCE(SUM(total_plot_value), 0) AS booking_value
                    FROM plot_bookings pb
                    WHERE pb.colony_id IS NOT NULL
                      AND pb.status NOT IN ('cancelled','transferred'){$bSql}
                    GROUP BY colony_id
                ) bk ON bk.colony_id = c.id
                LEFT JOIN (
                    SELECT COALESCE(b2.colony_id, pb2.colony_id, p2.colony_id) AS cid,
                           COALESCE(SUM(r.amount), 0) AS collected
                    FROM booking_payment_receipts r
                    LEFT JOIN bookings b2 ON b2.id = r.booking_id
                    LEFT JOIN plot_bookings pb2 ON pb2.id = r.booking_id
                    LEFT JOIN plots p2 ON (p2.id = b2.plot_id OR p2.id = pb2.plot_id)
                    WHERE r.status = 'cleared'{$rSql}
                    GROUP BY cid
                ) rc ON rc.cid = c.id
                WHERE c.is_active = 1 AND c.deleted_at IS NULL{$cSql}
                ORDER BY c.name
            ";
            $cacheKey = 'erp_colonies_active_' . (int)($tidParams[0] ?? 1);
            return \App\Core\Cache::remember($cacheKey, function () use ($colonyQuery, $cParams) {
                return $this->db->fetchAll($colonyQuery, $cParams) ?: [];
            }, 60);
        } catch (\Throwable $e) {
            error_log('AdminController::erpColonySummary: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Unified ERP Overview Dashboard
     * Shows ALL 5 modules on one page: Land, Sales, Money, MLM, Backoffice
     */
    public function erpOverview()
    {
        $this->requireAdmin();

        $stats = [];
        [$tidSql, $tidParams, $previewTenantId, $actualTenantId] = $this->erpScope();
        $effectiveTenantId = $previewTenantId > 0 ? $previewTenantId : $actualTenantId;
        // ERP settings (service_configs group 'erp'): EMI grace days (0–30, default 5), monthly collection target (Rs, default 0 = unset)
        $emiGraceDays = (int)$this->erpConfigValue('emi_grace_days', '5');
        if ($emiGraceDays < 0 || $emiGraceDays > 30) $emiGraceDays = 5;
        $monthlyTarget = (float)$this->erpConfigValue('monthly_collection_target', '0');
        if ($monthlyTarget < 0) $monthlyTarget = 0;
        $tenantOptions = [];
        if ($actualTenantId === 1) {
            try {
                $tenantOptions = $this->db->fetchAll("SELECT id, name FROM tenants WHERE id > 1 ORDER BY name") ?: [];
            } catch (\Throwable $e) { $tenantOptions = []; }
        }
        // Cash-flow range whitelist (7/30/90 days)
        $cashRangeDays = (int)($_GET['range'] ?? 7);
        if (!in_array($cashRangeDays, [7, 30, 90], true)) $cashRangeDays = 7;
        $cashIntervalDays = $cashRangeDays - 1;

        // System Overview Stats
        try {
            $pdo = $this->db->getConnection();
            $stats['database_tables'] = (int)($pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()")->fetchColumn() ?? 0);
        } catch (\Throwable $e) { $stats['database_tables'] = 0; }

        try {
            $totalUsers = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM users WHERE role IN ('admin','super_admin','manager','employee','telecaller','associate','agent','customer'){$tidSql}", $tidParams)['cnt'] ?? 0);
            $activeUsers = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM users WHERE role IN ('admin','super_admin','manager','employee','telecaller','associate','agent','customer') AND is_active = 1{$tidSql}", $tidParams)['cnt'] ?? 0);
            $stats['total_users'] = $totalUsers;
            $stats['active_users'] = $activeUsers;
            $stats['active_users_pct'] = $totalUsers > 0 ? round(($activeUsers / $totalUsers) * 100, 1) : 0;
        } catch (\Throwable $e) { 
            $stats['total_users'] = 0;
            $stats['active_users'] = 0;
            $stats['active_users_pct'] = 0;
        }

        // System Health - based on error logs in last 24h
        try {
            $totalLogs = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM user_activity_logs_unified WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR){$tidSql}", $tidParams)['cnt'] ?? 0);
            $errorLogs = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM user_activity_logs_unified WHERE (action LIKE '%error%' OR action LIKE '%fail%') AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR){$tidSql}", $tidParams)['cnt'] ?? 0);
            $stats['system_health_pct'] = $totalLogs > 0 ? max(0, 100 - round(($errorLogs / $totalLogs) * 100, 1)) : null;
        } catch (\Throwable $e) {
            $stats['system_health_pct'] = null;
        }
        try {
            $stats['land_active_leads'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM land_leads WHERE status NOT IN ('rejected','dropped','registered'){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['land_active_leads'] = 0; }

        try {
            $stats['land_acquisitions'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM land_acquisitions WHERE 1=1{$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['land_acquisitions'] = 0; }

        // Module 2: Sales + Allotment
        try {
            $stats['sales_active_bookings'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM plot_bookings WHERE status NOT IN ('cancelled','transferred'){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['sales_active_bookings'] = 0; }

        try {
            $stats['sales_booking_value'] = (float) ($this->db->fetch("SELECT COALESCE(SUM(total_plot_value),0) AS total FROM plot_bookings WHERE status NOT IN ('cancelled','transferred'){$tidSql}", $tidParams)['total'] ?? 0);
        } catch (\Throwable $e) { $stats['sales_booking_value'] = 0; }

        // Module 3: Money Workflow + Accounting
        try {
            $stats['money_today_collections'] = (float) ($this->db->fetch("SELECT COALESCE(SUM(amount),0) AS total FROM daily_cash_book WHERE transaction_date = CURDATE() AND transaction_type='receipt'{$tidSql}", $tidParams)['total'] ?? 0);
        } catch (\Throwable $e) { $stats['money_today_collections'] = 0; }

        try {
            $stats['money_today_payments'] = (float) ($this->db->fetch("SELECT COALESCE(SUM(amount),0) AS total FROM daily_cash_book WHERE transaction_date = CURDATE() AND transaction_type='payment'{$tidSql}", $tidParams)['total'] ?? 0);
        } catch (\Throwable $e) { $stats['money_today_payments'] = 0; }

        try {
            $stats['money_total_cash_flow'] = (float) ($this->db->fetch("SELECT COALESCE(SUM(amount),0) AS total FROM daily_cash_book WHERE 1=1{$tidSql}", $tidParams)['total'] ?? 0);
        } catch (\Throwable $e) { $stats['money_total_cash_flow'] = 0; }

        try {
            $stats['money_bounced_cheques'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM cheque_register WHERE status='bounced'{$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['money_bounced_cheques'] = 0; }

        try {
            $stats['money_pending_tds'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM tds_register WHERE status='pending'{$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['money_pending_tds'] = 0; }

        // EMI Dunning (Phase 30)
        try {
            $stats['emi_overdue_count'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM booking_payment_schedules WHERE status IN ('overdue','pending') AND due_date < DATE_SUB(CURDATE(), INTERVAL {$emiGraceDays} DAY){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['emi_overdue_count'] = 0; }

        try {
            $stats['emi_overdue_amount'] = (float) ($this->db->fetch("SELECT COALESCE(SUM(amount),0) AS total FROM booking_payment_schedules WHERE status IN ('overdue','pending') AND due_date < DATE_SUB(CURDATE(), INTERVAL {$emiGraceDays} DAY){$tidSql}", $tidParams)['total'] ?? 0);
        } catch (\Throwable $e) { $stats['emi_overdue_amount'] = 0; }

        try {
            $stats['emi_total_penalties'] = (float) ($this->db->fetch("SELECT COALESCE(SUM(accrued_penalty),0) AS total FROM booking_payment_schedules WHERE accrued_penalty > 0{$tidSql}", $tidParams)['total'] ?? 0);
        } catch (\Throwable $e) { $stats['emi_total_penalties'] = 0; }

        try {
            $stats['emi_defaulted_count'] = (int) ($this->db->fetch("SELECT COUNT(DISTINCT booking_id) AS cnt FROM booking_payment_schedules WHERE status IN ('overdue','pending') AND due_date < DATE_SUB(CURDATE(), INTERVAL 90 DAY){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['emi_defaulted_count'] = 0; }

        // Module 4: MLM Network
        try {
            $stats['mlm_commissions_paid'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM mlm_commission_ledger WHERE status='paid' AND MONTH(created_at)=MONTH(CURDATE()){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['mlm_commissions_paid'] = 0; }

        try {
            $stats['mlm_pending_payouts'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM mlm_payouts WHERE status='pending'{$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['mlm_pending_payouts'] = 0; }

        // Module 5: Backoffice + Daily Operations
        try {
            $stats['backoffice_active_leads'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM lead_pipeline WHERE stage NOT IN ('closed_won','closed_lost'){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['backoffice_active_leads'] = 0; }

        try {
            $stats['backoffice_present_today'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM employee_attendance WHERE attendance_date=CURDATE() AND status='present'{$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['backoffice_present_today'] = 0; }

        try {
            $stats['backoffice_pending_leaves'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM employee_leave_requests WHERE status='pending'{$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['backoffice_pending_leaves'] = 0; }

        try {
            $stats['backoffice_today_operations'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM daily_operations_log WHERE log_date=CURDATE(){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['backoffice_today_operations'] = 0; }

        // Recent activity feed (last 10 from daily_operations_log + daily_cash_book combined)
        $recentActivity = [];
        try {
            $recentActivity = $this->db->fetchAll("
                SELECT 'operation' AS source, id, log_date AS activity_date, log_type AS type, description, status
                FROM daily_operations_log
                WHERE 1=1{$tidSql}
                UNION ALL
                SELECT 'finance' AS source, id, transaction_date AS activity_date, transaction_type COLLATE utf8mb4_general_ci AS type, narration COLLATE utf8mb4_general_ci AS description, payment_mode COLLATE utf8mb4_general_ci AS status
                FROM daily_cash_book
                WHERE 1=1{$tidSql}
                ORDER BY activity_date DESC
                LIMIT 10
            ", array_merge($tidParams, $tidParams)) ?? [];
        } catch (\Throwable $e) { $recentActivity = []; }

        // Cash flow chart data (last N days from daily_cash_book; receipts vs payments)
        $cashFlowChart = [];
        try {
            $cashFlowChart = $this->db->fetchAll("
                SELECT DATE(transaction_date) AS transaction_date,
                       COALESCE(SUM(CASE WHEN transaction_type = 'receipt' THEN amount ELSE 0 END), 0) AS receipts,
                       COALESCE(SUM(CASE WHEN transaction_type = 'payment' THEN amount ELSE 0 END), 0) AS payments
                FROM daily_cash_book
                WHERE DATE(transaction_date) >= DATE_SUB(CURDATE(), INTERVAL {$cashIntervalDays} DAY)
                  {$tidSql}
                GROUP BY DATE(transaction_date)
                ORDER BY transaction_date ASC
            ", $tidParams) ?? [];
        } catch (\Throwable $e) { $cashFlowChart = []; }

        // Lead pipeline chart data
        $leadPipelineChart = [];
        try {
            $leadPipelineChart = $this->db->fetchAll("
                SELECT status, COUNT(*) AS cnt
                FROM leads
                WHERE deleted_at IS NULL
                  {$tidSql}
                GROUP BY status
                ORDER BY cnt DESC
            ", $tidParams) ?? [];
        } catch (\Throwable $e) { $leadPipelineChart = []; }

        // Colony summary (available plots, bookings, value, collected) — cached 60s
        $colonySummary = $this->erpColonySummary($tidParams);

        // Department Requests stats
        try {
            $stats['dept_pending'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM department_requests WHERE status IN ('open','in_progress'){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['dept_pending'] = 0; }

        try {
            $stats['dept_high_priority'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM department_requests WHERE priority = 'high' AND status IN ('open','in_progress'){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['dept_high_priority'] = 0; }

        try {
            $stats['dept_overdue'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM department_requests WHERE due_date < CURDATE() AND status NOT IN ('closed','resolved','rejected'){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['dept_overdue'] = 0; }

        try {
            // Both joined tables carry tenant_id — the unqualified fragment
            // faults 1052 (ambiguous) whenever a tenant scope is active.
            $drTidSql = str_replace('tenant_id', 'dr.tenant_id', $tidSql);
            $stats['dept_by_department'] = $this->db->fetchAll("
                SELECT d.name AS department_code, COUNT(*) AS cnt
                FROM department_requests dr
                LEFT JOIN departments d ON d.id = dr.department_id
                WHERE dr.status NOT IN ('closed','resolved','rejected')
                  {$drTidSql}
                GROUP BY dr.department_id
                ORDER BY cnt DESC
            ", $tidParams) ?? [];
        } catch (\Throwable $e) { $stats['dept_by_department'] = []; }

        // Trend deltas (today vs yesterday; MTD vs last MTD)
        try {
            $stats['collections_yesterday'] = (float)($this->db->fetch("SELECT COALESCE(SUM(amount),0) AS total FROM daily_cash_book WHERE transaction_date = DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND transaction_type='receipt'{$tidSql}", $tidParams)['total'] ?? 0);
        } catch (\Throwable $e) { $stats['collections_yesterday'] = 0; }

        try {
            $stats['bookings_mtd'] = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM plot_bookings WHERE status NOT IN ('cancelled','transferred') AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE()){$tidSql}", $tidParams)['cnt'] ?? 0);
            $stats['bookings_last_mtd'] = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM plot_bookings WHERE status NOT IN ('cancelled','transferred') AND YEAR(created_at) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND MONTH(created_at) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['bookings_mtd'] = 0; $stats['bookings_last_mtd'] = 0; }

        try {
            $stats['leads_today'] = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM leads WHERE deleted_at IS NULL AND DATE(created_at) = CURDATE(){$tidSql}", $tidParams)['cnt'] ?? 0);
            $stats['leads_yesterday'] = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM leads WHERE deleted_at IS NULL AND DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['leads_today'] = 0; $stats['leads_yesterday'] = 0; }

        // EMI aging buckets (overdue/pending schedules)
        try {
            $agingWhere = "status IN ('overdue','pending')";
            $stats['emi_age_1_30'] = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM booking_payment_schedules WHERE {$agingWhere} AND due_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND due_date < CURDATE(){$tidSql}", $tidParams)['cnt'] ?? 0);
            $stats['emi_age_31_60'] = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM booking_payment_schedules WHERE {$agingWhere} AND due_date >= DATE_SUB(CURDATE(), INTERVAL 60 DAY) AND due_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY){$tidSql}", $tidParams)['cnt'] ?? 0);
            $stats['emi_age_61_90'] = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM booking_payment_schedules WHERE {$agingWhere} AND due_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY) AND due_date < DATE_SUB(CURDATE(), INTERVAL 60 DAY){$tidSql}", $tidParams)['cnt'] ?? 0);
            $stats['emi_age_90_plus'] = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM booking_payment_schedules WHERE {$agingWhere} AND due_date < DATE_SUB(CURDATE(), INTERVAL 90 DAY){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['emi_age_1_30'] = 0; $stats['emi_age_31_60'] = 0; $stats['emi_age_61_90'] = 0; $stats['emi_age_90_plus'] = 0; }

        // Monthly collection target progress
        try {
            $stats['collections_mtd'] = (float)($this->db->fetch("SELECT COALESCE(SUM(amount),0) AS total FROM daily_cash_book WHERE transaction_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND transaction_type='receipt'{$tidSql}", $tidParams)['total'] ?? 0);
        } catch (\Throwable $e) { $stats['collections_mtd'] = 0; }
        $stats['monthly_target'] = $monthlyTarget;
        $stats['target_pct'] = $monthlyTarget > 0 ? min(100, round($stats['collections_mtd'] / $monthlyTarget * 100, 1)) : 0;

        // Today's collections by payment mode (Cash/Bank/UPI...)
        $collectionsByMode = [];
        try {
            $collectionsByMode = $this->db->fetchAll("SELECT payment_mode, COALESCE(SUM(amount),0) AS amt FROM daily_cash_book WHERE transaction_date = CURDATE() AND transaction_type='receipt'{$tidSql} GROUP BY payment_mode ORDER BY amt DESC", $tidParams) ?: [];
        } catch (\Throwable $e) { $collectionsByMode = []; }

        // 7-day sparklines — computed live from source tables (no snapshot table needed)
        $sparkFill = function (array $rows): array {
            $byDay = [];
            foreach ($rows as $r) {
                $byDay[(string)($r['d'] ?? '')] = (float)($r['c'] ?? 0);
            }
            $out = [];
            for ($i = 6; $i >= 0; $i--) {
                $out[] = $byDay[date('Y-m-d', strtotime("-{$i} days"))] ?? 0;
            }
            return $out;
        };
        $sparkBookings = [];
        try {
            $sparkBookings = $sparkFill($this->db->fetchAll("SELECT DATE(created_at) AS d, COUNT(*) AS c FROM plot_bookings WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND status NOT IN ('cancelled','transferred'){$tidSql} GROUP BY DATE(created_at)", $tidParams) ?: []);
        } catch (\Throwable $e) { $sparkBookings = []; }
        $sparkLeads = [];
        try {
            $sparkLeads = $sparkFill($this->db->fetchAll("SELECT DATE(created_at) AS d, COUNT(*) AS c FROM leads WHERE deleted_at IS NULL AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY){$tidSql} GROUP BY DATE(created_at)", $tidParams) ?: []);
        } catch (\Throwable $e) { $sparkLeads = []; }
        $sparkMoney = [];
        try {
            $sparkMoney = $sparkFill($this->db->fetchAll("SELECT DATE(transaction_date) AS d, COALESCE(SUM(amount),0) AS c FROM daily_cash_book WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND transaction_type='receipt'{$tidSql} GROUP BY DATE(transaction_date)", $tidParams) ?: []);
        } catch (\Throwable $e) { $sparkMoney = []; }

        // Sales leaderboard (MTD bookings by associate/creator)
        $leaderboard = [];
        try {
            $pbTid = $tidParams ? ' AND pb.tenant_id = ?' : '';
            $leaderboard = $this->db->fetchAll("
                SELECT COALESCE(NULLIF(u.name, ''), 'Unassigned / Direct') AS person,
                       COUNT(*) AS bookings,
                       COALESCE(SUM(pb.total_plot_value), 0) AS value
                FROM plot_bookings pb
                LEFT JOIN users u ON u.id = COALESCE(pb.associate_id, pb.created_by)
                WHERE pb.status NOT IN ('cancelled','transferred')
                  AND YEAR(pb.created_at) = YEAR(CURDATE()) AND MONTH(pb.created_at) = MONTH(CURDATE()){$pbTid}
                GROUP BY person
                ORDER BY bookings DESC, value DESC
                LIMIT 5
            ", $tidParams) ?: [];
        } catch (\Throwable $e) { $leaderboard = []; }

        // Rental register (read-only): approved listings still missing this month's rent.
        $rentalMonth = date('Y-m');
        $stats['rental_current_month'] = $rentalMonth;
        $stats['rental_due_this_month'] = 0;
        $stats['rental_approved_listings'] = 0;
        $stats['rental_collected_this_month'] = 0.0;
        try {
            $pdo = $this->db->getConnection();
            if ($pdo instanceof \PDO) {
                $stats['rental_due_this_month'] = count((new \App\Services\CRM\RentDueReminderService($pdo, $this->db))->dueListings((int) $effectiveTenantId, $rentalMonth));
            }
        } catch (\Throwable $e) {
            error_log('AdminController::erpOverview rental due: ' . $e->getMessage());
        }
        try {
            $stats['rental_approved_listings'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM rental_listings WHERE status = 'approved'{$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['rental_approved_listings'] = 0; }
        try {
            $stats['rental_collected_this_month'] = (float) ($this->db->fetch("SELECT COALESCE(SUM(amount),0) AS total FROM rental_payments WHERE (period_label LIKE ? OR paid_date LIKE ?){$tidSql}", array_merge([$rentalMonth . '%', $rentalMonth . '%'], $tidParams))['total'] ?? 0);
        } catch (\Throwable $e) { $stats['rental_collected_this_month'] = 0.0; }

        // Legal pending (read-only): RERA missing + overdue deadlines + pending NOCs + expiring docs.
        $stats['legal_rera_missing'] = 0;
        $stats['legal_deadlines_overdue'] = 0;
        $stats['legal_noc_pending'] = 0;
        $stats['legal_docs_expiring'] = 0;
        $stats['legal_pending_total'] = 0;
        try {
            $stats['legal_rera_missing'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM colonies WHERE deleted_at IS NULL AND (rera_number IS NULL OR TRIM(rera_number)='' OR UPPER(TRIM(rera_number))='PENDING-VERIFICATION'){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['legal_rera_missing'] = 0; }
        try {
            $stats['legal_deadlines_overdue'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM legal_deadlines WHERE deadline_date < CURDATE() AND LOWER(COALESCE(status,'')) NOT IN ('done','completed','closed','resolved'){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['legal_deadlines_overdue'] = 0; }
        try {
            $stats['legal_noc_pending'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM noc_requests WHERE LOWER(COALESCE(status,'')) IN ('pending','requested','submitted','in_review'){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['legal_noc_pending'] = 0; }
        try {
            $stats['legal_docs_expiring'] = (int) ($this->db->fetch("SELECT COUNT(*) AS cnt FROM legal_documents WHERE deleted_at IS NULL AND ((expiry_date IS NOT NULL AND expiry_date <> '' AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)) OR (expires_at IS NOT NULL AND expires_at <> '' AND DATE(expires_at) <= DATE_ADD(CURDATE(), INTERVAL 30 DAY))){$tidSql}", $tidParams)['cnt'] ?? 0);
        } catch (\Throwable $e) { $stats['legal_docs_expiring'] = 0; }
        $stats['legal_pending_total'] = (int)$stats['legal_rera_missing'] + (int)$stats['legal_deadlines_overdue'] + (int)$stats['legal_noc_pending'] + (int)$stats['legal_docs_expiring'];

        // Monetization config status (owner-configured; no numbers invented).
        $stats['monetization_commission_configured'] = false;
        $stats['monetization_commission_percent'] = null;
        try {
            $row = $this->db->fetch("SELECT `value` FROM settings WHERE `key` = 'rental_commission_percent' LIMIT 1");
            $v = trim((string) ($row['value'] ?? ''));
            if ($v !== '' && is_numeric($v) && (float)$v > 0) {
                $stats['monetization_commission_configured'] = true;
                $stats['monetization_commission_percent'] = number_format((float)$v, 2, '.', '');
            }
        } catch (\Throwable $e) { /* keep not configured */ }

        // GST charge-heads configured? (owner/CA signs off per head)
        $stats['gst_heads_configured'] = false;
        try {
            $heads = ['land_plot_sale','development_infrastructure','plc_amenities','construction_service','maintenance_service','processing_convenience','late_penalty','emi_interest','govt_charges'];
            foreach ($heads as $slug) {
                $row = $this->db->fetch("SELECT `value` FROM settings WHERE `key` = ? LIMIT 1", ['gst_head_' . $slug . '_status']);
                $v = trim((string) ($row['value'] ?? ''));
                if ($v !== '') {
                    $stats['gst_heads_configured'] = true;
                    break;
                }
            }
        } catch (\Throwable $e) { /* keep false */ }
        return $this->render('admin/erp/overview', [
            'page_title' => 'ERP Overview — APS Dream Home',
            'stats' => $stats,
            'recent_activity' => $recentActivity,
            'cash_flow_chart' => $cashFlowChart,
            'lead_pipeline_chart' => $leadPipelineChart,
            'department_requests' => $stats['dept_by_department'],
            'updated_at' => date('d M Y, h:i A'),
            'tenant_id' => (int)$effectiveTenantId,
            'tenant_preview' => (int)$previewTenantId,
            'tenants' => $tenantOptions,
            'cash_range_days' => (int)$cashRangeDays,
            'colony_summary' => $colonySummary,
            'collections_by_mode' => $collectionsByMode,
            'spark_bookings' => $sparkBookings,
            'spark_leads' => $sparkLeads,
            'spark_money' => $sparkMoney,
            'leaderboard' => $leaderboard,
        ]);
    }

    /**
     * ERP record search JSON: GET /admin/api/erp-search?q=xx[&tenant=N]
     * Leads (name/phone), plots (number), bookings (number) — tenant-scoped, max 5 each.
     */
    public function erpSearch()
    {
        $this->requireAdmin();
        header('Content-Type: application/json');
        $q = trim((string)($_GET['q'] ?? ''));
        $out = ['success' => true, 'leads' => [], 'plots' => [], 'bookings' => []];
        if (mb_strlen($q) < 2) {
            echo json_encode($out);
            return;
        }
        [$tidSql, $tidParams] = $this->erpScope();
        $base = defined('BASE_URL') ? BASE_URL : '';
        $like = '%' . $q . '%';

        try {
            $rows = $this->db->fetchAll("
                SELECT id, name, phone, status FROM leads
                WHERE deleted_at IS NULL AND (name LIKE ? OR phone LIKE ?){$tidSql}
                ORDER BY id DESC LIMIT 5
            ", array_merge([$like, $like], $tidParams)) ?: [];
            foreach ($rows as $r) {
                $out['leads'][] = [
                    'label' => (string)($r['name'] ?? ('Lead #' . (int)($r['id'] ?? 0))),
                    'sub' => trim((string)($r['phone'] ?? '') . ' · ' . (string)($r['status'] ?? ''), ' ·'),
                    'url' => $base . '/admin/leads/' . (int)($r['id'] ?? 0),
                ];
            }
        } catch (\Throwable $e) { error_log('erpSearch leads: ' . $e->getMessage()); }

        try {
            $pTid = $tidParams ? ' AND p.tenant_id = ?' : '';
            $rows = $this->db->fetchAll("
                SELECT p.id, p.plot_number, c.name AS colony_name
                FROM plots p
                LEFT JOIN colonies c ON c.id = p.colony_id
                WHERE p.plot_number LIKE ?{$pTid}
                ORDER BY p.id DESC LIMIT 5
            ", array_merge([$like], $tidParams)) ?: [];
            foreach ($rows as $r) {
                $out['plots'][] = [
                    'label' => 'Plot ' . (string)($r['plot_number'] ?? ('#' . (int)($r['id'] ?? 0))),
                    'sub' => (string)($r['colony_name'] ?? ''),
                    'url' => $base . '/admin/erp/inventory',
                ];
            }
        } catch (\Throwable $e) { error_log('erpSearch plots: ' . $e->getMessage()); }

        try {
            $bTid = $tidParams ? ' AND b.tenant_id = ?' : '';
            $rows = $this->db->fetchAll("
                SELECT b.id, b.booking_number
                FROM bookings b
                WHERE b.booking_number LIKE ?{$bTid}
                ORDER BY b.id DESC LIMIT 5
            ", array_merge([$like], $tidParams)) ?: [];
            foreach ($rows as $r) {
                $out['bookings'][] = [
                    'label' => (string)($r['booking_number'] ?? ('Booking #' . (int)($r['id'] ?? 0))),
                    'sub' => 'Booking #' . (int)($r['id'] ?? 0),
                    'url' => $base . '/admin/sales/bookings',
                ];
            }
        } catch (\Throwable $e) { error_log('erpSearch bookings: ' . $e->getMessage()); }

        echo json_encode($out);
    }

    /**
     * ERP overview CSV export: GET /admin/erp/export.csv[?tenant=N]
     */
    public function erpExportCsv()
    {
        $this->requireAdmin();
        [$tidSql, $tidParams] = $this->erpScope();
        $emiGraceDays = (int)$this->erpConfigValue('emi_grace_days', '5');
        if ($emiGraceDays < 0 || $emiGraceDays > 30) $emiGraceDays = 5;
        $get = function (string $sql) use ($tidParams) {
            try {
                $r = $this->db->fetch($sql, $tidParams);
                return $r ?: [];
            } catch (\Throwable $e) {
                return [];
            }
        };
        $kpis = [
            ['Active bookings', (int)($get("SELECT COUNT(*) AS v FROM plot_bookings WHERE status NOT IN ('cancelled','transferred'){$tidSql}")['v'] ?? 0)],
            ['Booking value (Rs)', (float)($get("SELECT COALESCE(SUM(total_plot_value),0) AS v FROM plot_bookings WHERE status NOT IN ('cancelled','transferred'){$tidSql}")['v'] ?? 0)],
            ['Today collections (Rs)', (float)($get("SELECT COALESCE(SUM(amount),0) AS v FROM daily_cash_book WHERE transaction_date = CURDATE() AND transaction_type='receipt'{$tidSql}")['v'] ?? 0)],
            ['Today payments (Rs)', (float)($get("SELECT COALESCE(SUM(amount),0) AS v FROM daily_cash_book WHERE transaction_date = CURDATE() AND transaction_type='payment'{$tidSql}")['v'] ?? 0)],
            ['Overdue installments', (int)($get("SELECT COUNT(*) AS v FROM booking_payment_schedules WHERE status IN ('overdue','pending') AND due_date < DATE_SUB(CURDATE(), INTERVAL {$emiGraceDays} DAY){$tidSql}")['v'] ?? 0)],
            ['Overdue amount (Rs)', (float)($get("SELECT COALESCE(SUM(amount),0) AS v FROM booking_payment_schedules WHERE status IN ('overdue','pending') AND due_date < DATE_SUB(CURDATE(), INTERVAL {$emiGraceDays} DAY){$tidSql}")['v'] ?? 0)],
            ['Pending MLM payouts', (int)($get("SELECT COUNT(*) AS v FROM mlm_payouts WHERE status='pending'{$tidSql}")['v'] ?? 0)],
            ['Pending leaves', (int)($get("SELECT COUNT(*) AS v FROM employee_leave_requests WHERE status='pending'{$tidSql}")['v'] ?? 0)],
            ['Open dept requests', (int)($get("SELECT COUNT(*) AS v FROM department_requests WHERE status IN ('open','in_progress'){$tidSql}")['v'] ?? 0)],
        ];
        $colonies = $this->erpColonySummary($tidParams);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="erp-overview-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputs($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ERP Overview Export', date('d M Y, h:i A')]);
        fputcsv($out, []);
        fputcsv($out, ['Metric', 'Value']);
        foreach ($kpis as [$label, $value]) {
            fputcsv($out, [$label, $value]);
        }
        fputcsv($out, []);
        fputcsv($out, ['Colony', 'Location', 'Available Plots', 'Total Plots', 'Bookings', 'Booking Value (Rs)', 'Collected (Rs)']);
        foreach ($colonies as $c) {
            fputcsv($out, [
                $c['name'] ?? '', $c['location'] ?? '',
                (int)($c['available_plots'] ?? 0), (int)($c['total_plots'] ?? 0),
                (int)($c['bookings'] ?? 0), (float)($c['booking_value'] ?? 0), (float)($c['collected'] ?? 0),
            ]);
        }
        fclose($out);
        exit;
    }

    /**
     * Get total users count (cached 5 min)
     */
    private function getTotalUsers()
    {
        try {
            return Cache::remember('admin_dash_total_users', function () {
                $tid = (int)$this->tenantId();
                $tidWhere = $tid > 1 ? " WHERE tenant_id = ?" : "";
                return $this->db->fetch("SELECT COUNT(*) as count FROM users{$tidWhere}", $tid > 1 ? [$tid] : [])['count'] ?? 0;
            }, 300);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Get total properties count (cached 5 min)
     */
    private function getTotalProperties()
    {
        try {
            return Cache::remember('admin_dash_total_properties', function () {
                return $this->db->fetch("SELECT COUNT(*) as count FROM properties")['count'] ?? 0;
            }, 300);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Get total inquiries count (cached 5 min)
     */
    private function getTotalInquiries()
    {
        try {
            return Cache::remember('admin_dash_total_inquiries', function () {
                return $this->db->fetch("SELECT COUNT(*) as count FROM inquiries")['count'] ?? 0;
            }, 300);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Get total revenue (cached 5 min)
     */
    private function getTotalRevenue()
    {
        try {
            return Cache::remember('admin_dash_total_revenue', function () {
                return $this->db->fetch("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status = 'completed'")['total'] ?? 0;
            }, 300);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Get active properties count (cached 5 min)
     */
    private function getActiveProperties()
    {
        try {
            return Cache::remember('admin_dash_active_properties', function () {
                return $this->db->fetch("SELECT COUNT(*) as count FROM properties WHERE status = 'active'")['count'] ?? 0;
            }, 300);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Get new users today (cached 2 min - changes more frequently)
     */
    private function getNewUsersToday()
    {
        try {
            return Cache::remember('admin_dash_new_users_today', function () {
                $tid = (int)$this->tenantId();
                $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
                return $this->db->fetch("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE(){$tidSql}", $tid > 1 ? [$tid] : [])['count'] ?? 0;
            }, 120);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Get pending approvals (cached 3 min)
     */
    private function getPendingApprovals()
    {
        try {
            return Cache::remember('admin_dash_pending_approvals', function () {
                return $this->db->fetch("SELECT COUNT(*) as count FROM properties WHERE status = 'pending'")['count'] ?? 0;
            }, 180);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Get system health status
     */
    private function getSystemHealth()
    {
        return [
            'database' => 'Healthy',
            'server' => 'Optimal',
            'storage' => '78% Used',
            'memory' => '62% Used'
        ];
    }

    /**
     * Get recent activities
     */
    public function getRecentActivities()
    {
        try {
            [$tidSql, $tidParams] = $this->tenantWhere();
            return $this->db->fetchAll("
                SELECT 'user' as type, name, created_at as date, 'registered' as action 
                FROM users 
                WHERE DATE(created_at) = CURDATE(){$tidSql}
                ORDER BY created_at DESC 
                LIMIT 5
            ", $tidParams);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Get dashboard stats (API endpoint)
     */
    public function getStats()
    {
        header('Content-Type: application/json');
        try {
            $stats = [
                'total_users' => Cache::remember('admin_api_total_users', function () {
                    $tid = (int)$this->tenantId();
                    $tidWhere = $tid > 1 ? " WHERE tenant_id = ?" : "";
                    return $this->db->fetch("SELECT COUNT(*) as c FROM users{$tidWhere}", $tid > 1 ? [$tid] : [])['c'] ?? 0;
                }, 300),
                'total_properties' => Cache::remember('admin_api_total_properties', function () {
                    return $this->db->fetch("SELECT COUNT(*) as c FROM properties")['c'] ?? 0;
                }, 300),
                'total_leads' => Cache::remember('admin_api_total_leads_' . ($this->tenantId()), function () {
                    $tid = (int)$this->tenantId();
                    $tidSql = $tid > 1 ? ' WHERE tenant_id = ?' : '';
                    $tidParam = $tid > 1 ? [$tid] : [];
                    return $this->db->fetch("SELECT COUNT(*) as c FROM leads{$tidSql}", $tidParam)['c'] ?? 0;
                }, 300),
                'pending_bookings' => Cache::remember('admin_api_pending_bookings', function () {
                    return $this->db->fetch("SELECT COUNT(*) as c FROM bookings WHERE status='pending'")['c'] ?? 0;
                }, 180),
            ];
            echo json_encode(['success' => true, 'data' => $stats]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    /**
     * Get charts data for dashboard
     */
    private function getChartsData()
    {
        // User registrations per month (last 6 months)
        try {
            [$tidSql, $tidParams] = $this->tenantWhere();
            $userData = $this->db->fetchAll("
                SELECT DATE_FORMAT(created_at, '%b') as label, COUNT(*) as count
                FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH){$tidSql}
                GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY MIN(created_at)
            ", $tidParams);
        } catch (\Throwable $e) {
            $userData = [];
        }
        $userLabels = [];
        $userCounts = [];
        foreach ($userData as $row) {
            $userLabels[] = $row['label'];
            $userCounts[] = (int)$row['count'];
        }
        if (empty($userLabels)) {
            $userLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
            $userCounts = [0, 0, 0, 0, 0, 0];
        }

        // Bookings per month (last 6 months)
        try {
            $bookingData = $this->db->fetchAll("
                SELECT DATE_FORMAT(created_at, '%b') as label, COUNT(*) as count
                FROM bookings WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY MIN(created_at)
            ");
        } catch (\Throwable $e) {
            $bookingData = [];
        }
        $bookingLabels = [];
        $bookingCounts = [];
        foreach ($bookingData as $row) {
            $bookingLabels[] = $row['label'];
            $bookingCounts[] = (int)$row['count'];
        }
        if (empty($bookingLabels)) {
            $bookingLabels = $userLabels;
            $bookingCounts = array_fill(0, count($userLabels), 0);
        }

        // Revenue per month from bookings (last 6 months)
        try {
            $revenueData = $this->db->fetchAll("
                SELECT DATE_FORMAT(b.created_at, '%b') as label, COALESCE(SUM(bp.payment_amount), 0) as total
                FROM bookings b
                LEFT JOIN booking_payments bp ON bp.booking_id = b.id
                WHERE b.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                GROUP BY DATE_FORMAT(b.created_at, '%Y-%m') ORDER BY MIN(b.created_at)
            ");
        } catch (\Throwable $e) {
            $revenueData = [];
        }
        $revenueLabels = [];
        $revenueTotals = [];
        foreach ($revenueData as $row) {
            $revenueLabels[] = $row['label'];
            $revenueTotals[] = (float)$row['total'];
        }
        if (empty($revenueLabels)) {
            $revenueLabels = $userLabels;
            $revenueTotals = array_fill(0, count($userLabels), 0);
        }

        return [
            'user_registrations' => ['labels' => $userLabels, 'data' => $userCounts],
            'property_views' => ['labels' => $bookingLabels, 'data' => $bookingCounts],
            'revenue' => ['labels' => $revenueLabels, 'data' => $revenueTotals]
        ];
    }

    /**
     * Reports page
     */
    public function reports()
    {
        $this->requireAdmin();
        $reports = $this->getChartsData();

        return $this->render('admin/reports', [
            'page_title' => 'Reports & Analytics - APS Dream Home',
            'page_description' => 'View system reports and analytics',
            'reports' => $reports
        ]);
    }

    /**
     * Get users list
     */
    public function getUsersList()
    {
        try {
            $tid = (int)$this->tenantId();
            $tidWhere = $tid > 1 ? " WHERE tenant_id = ?" : "";
            return $this->db->fetchAll("SELECT id, name, email, role, status, created_at FROM users{$tidWhere} ORDER BY created_at DESC LIMIT 50", $tid > 1 ? [$tid] : []);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * JSON response helper
     */
    public function jsonResponse($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * JSON error response helper
     */
    protected function jsonError(string $message, int $statusCode = 400): void
    {
        $this->jsonResponse(['success' => false, 'message' => $message], $statusCode);
    }

    /**
     * Flash message helper (compatibility wrapper)
     * Usage: $this->flashMessage('Saved!', 'success')
     * Stores in $_SESSION['flash_success'] / $_SESSION['flash_error'] for layout rendering
     */
    protected function flashMessage(string $message, string $type = 'info'): void
    {
        $_SESSION['flash_' . $type] = $message;
    }

    /**
     * Validate CSRF token or die with 403
     */
    protected function validateCsrfOrFail(): void
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!$this->validateCsrfToken($token)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
            exit;
        }
    }

    /**
     * Update page content (AJAX)
     */
    public function updatePageContent($id, $content)
    {
        // For now, satisfy the call. In a production environment,
        // this would update a database or storage.
        try {
            // Log the update if needed
            // error_log("Updating content for ID: $id");
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * User Network Management
     */
    public function users()
    {
        // Start session if not started
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        // Check if admin is logged in
        if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'] ?? $_SESSION['role'] ?? '', self::ADMIN_ROLES)) {
            $_SESSION['error'] = 'Admin access required';
            header('Location: ' . BASE_URL . self::portalHomeForRole(RBACManager::getUserRole()));
            exit;
        }

        // Get users list
        $users = $this->getUsersList();

        // Load users view
        //require_once APP_PATH . '/views/admin/users.php';
        $this->render('admin/modules/accounts/users', [
            'page_title' => 'User Network - APS Dream Home',
            'page_description' => 'Manage all users in the APS Dream Home network',
            'users' => $users
        ]);
    }

    /**
     * Properties Management
     */
    public function properties()
    {
        $this->requireAdmin();
        $properties = $this->getPropertiesList();
        $this->render('admin/properties/index', [
            'page_title' => 'Properties - Admin',
            'properties' => $properties,
        ], 'layouts/admin');
    }

    /**
     * Get properties list
     */
    public function getPropertiesList()
    {
        try {
            return $this->db->fetchAll("SELECT id, title, location, price, status, featured, created_at FROM properties ORDER BY created_at DESC LIMIT 50");
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Require admin authentication.
     * Also enforces per-route RBAC: non-admin roles are checked against admin_role_menu_permissions
     * using the current request URI matched to admin_menu_items.url.
     * super_admin and admin always pass. Unknown URLs (not in menu table) pass by default.
     */
    public function requireAdmin(): void
    {
        // Single source of truth for the effective role (same resolver the
        // sidebar menu service uses) — keeps guard, menu items and hub
        // collapse state from disagreeing after GodMode/impersonate switches.
        $role = RBACManager::getUserRole() ?? '';
        if (!$this->isLoggedIn() || !in_array($role, self::ADMIN_ROLES)) {
            $this->setFlash('error', 'Admin access required');
            // BaseController::redirect() sends the Location header and exits -
            // the deny always terminates the action (verified: it is the
            // override of Core\Controller::redirect which only returns a Response).
            $this->redirect(self::portalHomeForRole($role));
            return;
        }

        // Per-route RBAC: check current URL against admin_role_menu_permissions
        // super_admin and admin always pass; others are checked
        if (!in_array($role, ['super_admin', 'admin'])) {
            $url = $this->getCurrentMenuUrl();
            if ($url !== null && !$this->checkMenuPermission($url, $role)) {
                $this->setFlash('error', 'You do not have permission to access this page.');
                $this->redirect('/admin/dashboard');
            }
        }
    }

    /**
     * Extract the current request path (relative to BASE_URL) for RBAC matching.
     * Strips query string and leading/trailing slashes.
     *
     * @return string|null Normalized path (e.g. '/admin/finance/cash-book'), or null if not parseable
     */
    private function getCurrentMenuUrl(): ?string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        // Strip query string
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        // Strip BASE_URL path prefix if present. BASE_URL is a full URL
        // (e.g. http://localhost/apsdreamhome) while $path is path-only, so
        // compare against its path component — otherwise the strip never
        // matches and every per-route RBAC check sees a bogus '/apsdreamhome/...'
        // URL (CEO dashboard redirect loop, production subpath deployments).
        $baseUrl = defined('BASE_URL') ? rtrim((string) (parse_url(BASE_URL, PHP_URL_PATH) ?: ''), '/') : '';
        if ($baseUrl && strpos($path, $baseUrl) === 0) {
            $path = substr($path, strlen($baseUrl));
        }
        // Normalize: ensure starts with /, strip trailing slash (except root)
        $path = '/' . ltrim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }
        return $path;
    }

    /**
     * Check if a role has permission for a specific menu URL.
     * super_admin and admin always return true.
     *
     * @param string $url  The menu item URL to check (e.g. '/admin/finance/cash-book')
     * @param string $role The user role to check (optional; reads from session if empty)
     * @return bool True if permitted, false otherwise
     */
    public function checkMenuPermission(string $url, string $role = ''): bool
    {
        if (empty($role)) {
            $role = $_SESSION['role'] ?? '';
        }
        if (in_array($role, ['super_admin', 'admin'])) {
            return true;
        }
        $cacheKey = "admin_menu_perm_" . md5($role . '|' . $url);
        return \App\Core\Cache::remember($cacheKey, function () use ($role, $url) {
            try {
                $db = $this->db;
                $stmt = $db->prepare(
                    "SELECT COUNT(*) FROM admin_role_menu_permissions rp
                     JOIN admin_menu_items mi ON mi.id = rp.menu_item_id
                     WHERE rp.role = ? AND mi.url = ? AND mi.is_active = 1 AND rp.can_view = 1"
                );
                $stmt->execute([$role, $url]);
                return (int)$stmt->fetchColumn() > 0;
            } catch (\Throwable $e) {
                error_log('checkMenuPermission error: ' . $e->getMessage());
                return false;
            }
        }, 300);
    }

    public function devTools()
    {
        $this->requireAdmin();
        return $this->render('admin/dev-tools/index', ['page_title' => 'Developer Tools']);
    }

    /**
     * Cache management page
     */
    public function cache()
    {
        $this->requireAdmin();
        return $this->render('admin/cache', ['page_title' => 'Cache Management']);
    }

    /**
     * WhatsApp Integration
     */
    public function whatsappIntegration()
    {
        $this->requireAdmin();
        return $this->render('admin/whatsapp_integration', ['page_title' => 'WhatsApp Integration']);
    }

    /**
     * WhatsApp Web (QR scan)
     */
    public function whatsappWeb()
    {
        $this->requireAdmin();
        return $this->render('admin/whatsapp-web/index', ['page_title' => 'WhatsApp Web']);
    }

    /**
     * WhatsApp Web Manage (redirect to WhatsApp service)
     */
    public function whatsappWebManage()
    {
        $this->requireAdmin();
        header('Location: ' . WHATSAPP_SERVICE_URL);
        exit;
    }

    /**
     * Render a stub/placeholder admin page.
     */
    public function renderStub($title, $message = 'This section is under development.')
    {
        $this->requireAdmin();
        return $this->render('admin/stub_page', [
            'page_title' => $title,
            'page_message' => $message
        ]);
    }

    // --- Legacy stub redirects: map old "under development" URLs to real features ---
    // These were placeholder pages; the functionality now lives in dedicated modules.
    private const STUB_REDIRECTS = [
        'marketing-strategies'         => '/admin/marketing/strategies',
        'marketing-marketplace'        => '/admin/marketing/marketplace',
        'agent-commission-rates'       => '/admin/commission/agent-rates',
        'associate-commission-structure' => '/admin/commission/associate/structure',
        'associate-commission-calculations' => '/admin/commission/associate/calculations',
        'commission-bonuses'            => '/admin/commission/bonuses',
        'mlm-commission-levels'         => '/admin/mlm-settings/levels',
        'mlm-commission-records'        => '/admin/commission/mlm/records',
        'mlm-commission-analytics'      => '/admin/commission/mlm/analytics',
        'daily-revenue'                 => '/admin/financial-reports',
        'telecaller-commission-rules'   => '/admin/commission/telecaller/rules',
        'telecaller-commissions'        => '/admin/commission/telecaller/commissions',
        'mlm-rank-criteria'             => '/admin/mlm/ranks',
        'mlm-upgrades'                  => '/admin/mlm-rewards/upgrades',
        'mlm-withdrawals'               => '/admin/mlm-rewards/withdrawals',
        'mlm-rewards'                   => '/admin/mlm-rewards',
        'api-integrations'              => '/admin/api/integrations',
    ];

    public function stubRedirect()
    {
        $this->requireAdmin();
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '/';
        $uri = preg_replace('#^/apsdreamhome#', '', $uri);
        $key = ltrim($uri, '/');
        $key = preg_replace('#^admin/#', '', $key);
        $target = self::STUB_REDIRECTS[$key] ?? '/admin/dashboard';
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . $target);
        exit;
    }

    public function apiIntegrations()
    {
        $this->requireAdmin();
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/api/developers');
        exit;
    }

    /**
     * GET /admin/api-docs
     * Swagger UI rendered within the admin layout.
     */
    public function apiDocs()
    {
        $this->requireAdmin();
        try {
            $docService = new \App\Services\ApiDocService();
            $groups = $docService->getEndpoints();
            $total  = array_sum(array_map('count', $groups));
            $base   = BASE_URL;

            return $this->render('admin/api-docs', [
                'page_title'    => 'API Documentation',
                'page_heading'  => 'API Documentation',
                'groups'        => $groups,
                'total'         => $total,
                'specUrl'       => $base . '/api/docs/spec',
                'activeVersion' => 'v2',
            ]);
        } catch (\Throwable $e) {
            error_log('ApiDocs error: ' . $e->getMessage());
            return $this->render('admin/stub_page', [
                'page_title'   => 'API Documentation',
                'page_message' => 'Error generating API docs: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * GET /admin/api/omni-search
     * Global search for plots, customers, bookings
     * Returns JSON for Ctrl+K command palette
     */
    public function omniSearch()
    {
        $this->requireAdmin();
        $q = trim($_GET['q'] ?? '');
        if (strlen($q) < 2) {
            echo json_encode(['success' => true, 'results' => []]);
            exit;
        }

        $limit = 5;
        $results = [];
        $tid = (int)$this->tenantId();
        $tidWhere = $tid > 1 ? " AND tenant_id = $tid" : "";
        $tidJoin = $tid > 1 ? " AND b.tenant_id = $tid" : "";

        // 1. Search Plots (by plot_number, colony name)
        try {
            $plots = $this->db->fetchAll(
                "SELECT p.id, p.plot_number, p.area_sqft, p.total_price, c.name as colony_name
                 FROM plots p
                 LEFT JOIN colonies c ON p.colony_id = c.id
                 WHERE (p.plot_number LIKE ? OR c.name LIKE ?) AND p.is_active = 1 $tidWhere
                 LIMIT ?",
                ["%$q%", "%$q%", $limit]
            );
            foreach ($plots as $p) {
                $results[] = [
                    'title' => 'Plot #' . htmlspecialchars($p['plot_number']),
                    'subtitle' => htmlspecialchars($p['colony_name'] ?? '') . ' • ' . number_format($p['area_sqft']) . ' sqft • ₹' . number_format($p['total_price']),
                    'url' => BASE_URL . '/admin/plots/' . $p['id'],
                    'category' => 'Plots',
                    'icon' => 'fas fa-th',
                ];
            }
        } catch (\Throwable $e) { error_log('omniSearch plots error: ' . $e->getMessage()); }

        // 2. Search Customers/Users (by name, email, phone, referral_code)
        try {
            $users = $this->db->fetchAll(
                "SELECT id, name, email, phone, referral_code, role
                 FROM users
                 WHERE (name LIKE ? OR email LIKE ? OR phone LIKE ? OR referral_code LIKE ?) AND role IN ('customer','user') $tidWhere
                 LIMIT ?",
                ["%$q%", "%$q%", "%$q%", "%$q%", $limit]
            );
            foreach ($users as $u) {
                $results[] = [
                    'title' => htmlspecialchars($u['name']),
                    'subtitle' => htmlspecialchars($u['email'] ?? '') . ' • ' . htmlspecialchars($u['phone'] ?? '') . ($u['referral_code'] ? ' • Ref: ' . $u['referral_code'] : ''),
                    'url' => BASE_URL . '/admin/users/' . $u['id'],
                    'category' => 'Customers',
                    'icon' => 'fas fa-user',
                ];
            }
        } catch (\Throwable $e) { error_log('omniSearch users error: ' . $e->getMessage()); }

        // 3. Search Bookings (by booking_number, customer name, plot)
        try {
            $bookings = $this->db->fetchAll(
                "SELECT b.id, b.booking_number, b.status, b.total_plot_value,
                        pl.plot_number, u.name as customer_name
                 FROM plot_bookings b
                 LEFT JOIN plots pl ON b.plot_id = pl.id
                 LEFT JOIN users u ON b.customer_id = u.id
                 WHERE (b.booking_number LIKE ? OR u.name LIKE ? OR pl.plot_number LIKE ?) $tidJoin
                 LIMIT ?",
                ["%$q%", "%$q%", "%$q%", $limit]
            );
            foreach ($bookings as $b) {
                $results[] = [
                    'title' => 'Booking ' . htmlspecialchars($b['booking_number']),
                    'subtitle' => htmlspecialchars($b['customer_name'] ?? '') . ' • Plot #' . htmlspecialchars($b['plot_number'] ?? '') . ' • ₹' . number_format($b['total_plot_value']),
                    'url' => BASE_URL . '/admin/bookings/' . $b['id'],
                    'category' => 'Bookings',
                    'icon' => 'fas fa-file-contract',
                ];
            }
        } catch (\Throwable $e) { error_log('omniSearch bookings error: ' . $e->getMessage()); }

        // 4. Search Associates/Agents (by name, referral_code)
        try {
            $associates = $this->db->fetchAll(
                "SELECT u.id, u.name, u.email, u.phone, u.referral_code, u.role
                 FROM users u
                 LEFT JOIN mlm_profiles p ON u.id = p.user_id
                 WHERE (u.name LIKE ? OR u.email LIKE ? OR u.referral_code LIKE ?) AND u.role IN ('associate','agent') AND (p.status = 'active' OR p.status IS NULL) $tidWhere
                 LIMIT ?",
                ["%$q%", "%$q%", "%$q%", $limit]
            );
            foreach ($associates as $a) {
                $results[] = [
                    'title' => htmlspecialchars($a['name']) . ' (' . ucfirst($a['role']) . ')',
                    'subtitle' => htmlspecialchars($a['email'] ?? '') . ' • ' . htmlspecialchars($a['phone'] ?? '') . ($a['referral_code'] ? ' • Ref: ' . $a['referral_code'] : ''),
                    'url' => BASE_URL . '/admin/users/' . $a['id'],
                    'category' => 'Associates',
                    'icon' => 'fas fa-user-tie',
                ];
            }
        } catch (\Throwable $e) { error_log('omniSearch associates error: ' . $e->getMessage()); }

        // 5. Search Menu/Pages (sidebar items) — command palette for navigation
        try {
            $pages = $this->db->fetchAll(
                "SELECT name, url, section, icon FROM admin_menu_items
                 WHERE is_active = 1 AND (name LIKE ? OR url LIKE ?) $tidWhere
                 ORDER BY order_index LIMIT ?",
                ["%$q%", "%$q%", 8]
            );
            foreach ($pages as $pg) {
                $results[] = [
                    'title' => htmlspecialchars($pg['name']),
                    'subtitle' => htmlspecialchars($pg['url']) . ' • ' . htmlspecialchars($pg['section'] ?? ''),
                    'url' => BASE_URL . $pg['url'],
                    'category' => 'Pages',
                    'icon' => $pg['icon'] ?: 'fas fa-file',
                ];
            }
        } catch (\Throwable $e) { error_log('omniSearch pages error: ' . $e->getMessage()); }

        echo json_encode(['success' => true, 'results' => $results]);
        exit;
    }

    /**
     * Get Customer 360° Complete percentage
     */
    private function getCustomer360Complete()
    {
        try {
            $totalCustomers = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM users WHERE role = 'customer'")['cnt'] ?? 0);
            $completeCustomers = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM users WHERE role = 'customer' AND is_active = 1")['cnt'] ?? 0);
            if ($totalCustomers > 0) {
                return round(($completeCustomers / $totalCustomers) * 100, 1);
            }
            return 0;
        } catch (\Throwable $e) { error_log("Customer360 Error: " . $e->getMessage()); return 0; }
    }

    /**
     * Get Associate 360° Complete percentage
     */
    private function getAssociate360Complete()
    {
        try {
            $totalAssociates = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM users WHERE role = 'associate'")['cnt'] ?? 0);
            $completeAssociates = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM users WHERE role = 'associate' AND is_active = 1")['cnt'] ?? 0);
            if ($totalAssociates > 0) {
                return round(($completeAssociates / $totalAssociates) * 100, 1);
            }
            return 0;
        } catch (\Throwable $e) { error_log("Associate360 Error: " . $e->getMessage()); return 0; }
    }

    /**
     * Get Plot 360° Complete percentage
     */
    private function getPlot360Complete()
    {
        try {
            $totalPlots = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM plots")['cnt'] ?? 0);
            $activePlots = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM plots WHERE status = 'active'")['cnt'] ?? 0);
            if ($totalPlots > 0) {
                return round(($activePlots / $totalPlots) * 100, 1);
            }
            return 0;
        } catch (\Throwable $e) { error_log("Plot360 Error: " . $e->getMessage()); return 0; }
    }

    /**
     * Get Booking 360° Complete percentage
     */
    private function getBooking360Complete()
    {
        try {
            $totalBookings = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM plot_bookings")['cnt'] ?? 0);
            $activeBookings = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM plot_bookings WHERE status NOT IN ('cancelled','transferred')")['cnt'] ?? 0);
            if ($totalBookings > 0) {
                return round(($activeBookings / $totalBookings) * 100, 1);
            }
            return 0;
        } catch (\Throwable $e) { error_log("Booking360 Error: " . $e->getMessage()); return 0; }
    }

    /**
     * Get Colony 360° Complete percentage
     */
    private function getColony360Complete()
    {
        try {
            $totalColonies = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM colonies")['cnt'] ?? 0);
            $activeColonies = (int)($this->db->fetch("SELECT COUNT(*) AS cnt FROM colonies WHERE is_active = 1")['cnt'] ?? 0);
            if ($totalColonies > 0) {
                return round(($activeColonies / $totalColonies) * 100, 1);
            }
            return 0;
        } catch (\Throwable $e) { error_log("Colony360 Error: " . $e->getMessage()); return 0; }
    }
}
