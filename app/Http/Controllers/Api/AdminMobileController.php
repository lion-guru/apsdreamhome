<?php

namespace App\Http\Controllers\Api;

use App\Traits\TenantAwareTrait;
require_once __DIR__ . '/../BaseController.php';

/**
 * AdminMobileController — JSON API endpoints for Flutter admin pages.
 * Returns JSON data for: bookings, commissions, plots, users.
 */
class AdminMobileController extends \App\Http\Controllers\BaseController
{
    use TenantAwareTrait;

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Mobile admin API uses Bearer token auth (ApiAuthMiddleware) — stateless,
     * no session-based CSRF. Skip CSRF for all POST endpoints.
     */
    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    /**
     * GET /api/v2/mobile/admin/bookings
     * Returns all plot bookings for the admin approvals page.
     */
    public function bookings()
    {
        try {
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
            $offset = ($page - 1) * $limit;

            $total = $this->db->fetchOne("SELECT COUNT(*) as cnt FROM bookings")['cnt'] ?? 0;

            $bookings = $this->db->fetchAll(
                "SELECT b.id, b.booking_number, b.status, b.total_amount, b.booking_amount as token_amount,
                        b.created_at, b.updated_at,
                        COALESCE(u.name, 'N/A') as customer_name,
                        p.plot_number,
                        c.name as colony_name
                 FROM bookings b
                 LEFT JOIN users u ON b.user_id = u.id
                 LEFT JOIN plots p ON b.plot_id = p.id
                 LEFT JOIN colonies c ON b.colony_id = c.id
                 ORDER BY b.created_at DESC
                 LIMIT {$limit} OFFSET {$offset}"
            );

            return $this->jsonResponse([
                'success' => true,
                'data' => $bookings,
                'pagination' => ['page' => $page, 'limit' => $limit, 'total' => (int)$total, 'pages' => (int)ceil($total / $limit)]
            ]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::bookings error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/bookings/{id}/status
     * Update booking status (approve/reject).
     */
    public function updateBookingStatus($id)
    {
        try {
            // JSON body (mobile) with $_POST fallback (legacy clients).
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $status = (string)($input['status'] ?? '');

            // Map mobile/approval status values to the real `bookings` enum
            // (pending, confirmed, cancelled, completed).
            $statusMap = [
                'rejected'          => 'cancelled',
                'cancelled'         => 'cancelled',
                'approve'           => 'confirmed',
                'approved'          => 'confirmed',
                'confirmed'         => 'confirmed',
                'emi_active'        => 'confirmed',
                'token_paid'        => 'confirmed',
                'agreement_signed'  => 'confirmed',
                'partially_paid'    => 'confirmed',
                'fully_paid'        => 'completed',
                'registration_done' => 'completed',
                'completed'         => 'completed',
                'pending'           => 'pending',
            ];

            if (!isset($statusMap[$status])) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid status'], 400);
            }

            $dbStatus = $statusMap[$status];
            $tid = (int)$this->tenantId();
            $this->db->execute("UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?", [$dbStatus, $id, $tid]);

            return $this->jsonResponse(['success' => true, 'message' => 'Booking status updated']);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::updateBookingStatus error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/commissions
     * Returns commission ledger entries for the admin approvals page.
     */
    public function commissions()
    {
        try {
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
            $offset = ($page - 1) * $limit;

            $total = $this->db->fetchOne("SELECT COUNT(*) as cnt FROM mlm_commission_ledger")['cnt'] ?? 0;

            $commissions = $this->db->fetchAll(
                "SELECT l.id, l.commission_type, l.amount, l.commission_percentage,
                        l.status, l.notes, l.created_at,
                        COALESCE(u.name, 'N/A') as agent_name,
                        l.source_user_name,
                        l.rank_at_time, l.level
                 FROM mlm_commission_ledger l
                 LEFT JOIN users u ON l.beneficiary_user_id = u.id
                 ORDER BY l.created_at DESC
                 LIMIT {$limit} OFFSET {$offset}"
            );

            return $this->jsonResponse([
                'success' => true,
                'data' => $commissions,
                'pagination' => ['page' => $page, 'limit' => $limit, 'total' => (int)$total, 'pages' => (int)ceil($total / $limit)]
            ]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::commissions error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/commissions/{id}/action
     * Approve or reject a commission entry.
     */
    public function commissionAction($id)
    {
        try {
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $action = (string)($input['action'] ?? '');
            // Accept the app's status-style verbs as well as approve/reject.
            $actionMap = [
                'approve' => 'approve', 'approved' => 'approve',
                'reject' => 'reject', 'rejected' => 'reject', 'cancelled' => 'reject',
            ];
            if (!isset($actionMap[$action])) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid action'], 400);
            }
            $action = $actionMap[$action];

            $newStatus = $action === 'approve' ? 'approved' : 'cancelled';
            $this->db->execute(
                "UPDATE mlm_commission_ledger SET status = ? WHERE id = ?",
                [$newStatus, $id]
            );

            return $this->jsonResponse(['success' => true, 'message' => "Commission $action'd"]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::commissionAction error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/plots
     * Returns all plots for the admin plot management page.
     */
    public function plots()
    {
        try {
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
            $offset = ($page - 1) * $limit;

            $total = $this->db->fetchOne("SELECT COUNT(*) as cnt FROM plots")['cnt'] ?? 0;

            $plots = $this->db->fetchAll(
                "SELECT p.id, p.plot_number, p.status, p.area_sqft, p.total_price,
                        p.width_ft, p.length_ft, p.block,
                        c.name as colony_name
                 FROM plots p
                 LEFT JOIN colonies c ON p.colony_id = c.id
                 ORDER BY p.created_at DESC
                 LIMIT {$limit} OFFSET {$offset}"
            );

            return $this->jsonResponse([
                'success' => true,
                'data' => $plots,
                'pagination' => ['page' => $page, 'limit' => $limit, 'total' => (int)$total, 'pages' => (int)ceil($total / $limit)]
            ]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::plots error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/users
     * Returns all users for the admin user management page.
     */
    public function users()
    {
        try {
            $page = max(1, (int)($_GET['page'] ?? 1));
            $returnAll = filter_var($_GET['all'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $limit = $returnAll ? 10000 : min(100, max(1, (int)($_GET['limit'] ?? 20)));
            $offset = $returnAll ? 0 : ($page - 1) * $limit;

            $search = trim((string)($_GET['search'] ?? ''));
            $searchWhere = '';
            $searchParams = [];
            if ($search !== '') {
                $searchWhere = " AND (name LIKE ? OR phone LIKE ? OR email LIKE ?)";
                $like = '%' . $search . '%';
                $searchParams = [$like, $like, $like];
            }

            $total = $this->db->fetchOne("SELECT COUNT(*) as cnt FROM users WHERE role IS NOT NULL AND role != ''{$searchWhere}", $searchParams)['cnt'] ?? 0;

            $users = $this->db->fetchAll(
                "SELECT id, name, email, phone, role, status, created_at
                 FROM users
                 WHERE role IS NOT NULL AND role != ''{$searchWhere}
                 ORDER BY created_at DESC
                 LIMIT {$limit} OFFSET {$offset}",
                $searchParams
            );

            return $this->jsonResponse([
                'success' => true,
                'data' => $users,
                'pagination' => ['page' => $page, 'limit' => $limit, 'total' => (int)$total, 'pages' => (int)ceil($total / $limit)]
            ]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::users error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/reports
     * Returns summary stats for the admin reports page.
     */
    public function reports()
    {
        try {
            $reports = [];

            // Sales Report — total revenue from bookings
            try {
                $sales = $this->db->fetchOne(
                    "SELECT COALESCE(SUM(total_amount), 0) as total_sales,
                            COUNT(*) as total_bookings,
                            SUM(CASE WHEN created_at >= DATE_FORMAT(NOW(), '%Y-%m-01') THEN 1 ELSE 0 END) as this_month
                     FROM bookings WHERE status != 'cancelled'"
                );
                $prevMonthSales = $this->db->fetchOne(
                    "SELECT COALESCE(SUM(total_amount), 0) as prev_sales
                     FROM bookings
                     WHERE status != 'cancelled'
                       AND created_at >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 MONTH), '%Y-%m-01')
                       AND created_at < DATE_FORMAT(NOW(), '%Y-%m-01')"
                );
                $salesChange = ($prevMonthSales['prev_sales'] ?? 0) > 0
                    ? round((($sales['total_sales'] - $prevMonthSales['prev_sales']) / $prevMonthSales['prev_sales']) * 100)
                    : 0;
                $reports['sales'] = [
                    'value' => '₹' . number_format($sales['total_sales'] / 100000, 1) . ' Cr',
                    'change' => ($salesChange >= 0 ? '+' : '') . $salesChange . '% vs last month',
                    'positive' => $salesChange >= 0,
                ];
            } catch (\Throwable $e) {
                $reports['sales'] = ['value' => '₹0', 'change' => 'N/A', 'positive' => true];
            }

            // Booking Report — total bookings count
            try {
                $bookings = $this->db->fetchOne(
                    "SELECT COUNT(*) as total,
                            SUM(CASE WHEN created_at >= DATE_FORMAT(NOW(), '%Y-%m-01') THEN 1 ELSE 0 END) as this_month
                     FROM bookings WHERE status != 'cancelled'"
                );
                $reports['bookings'] = [
                    'value' => (string)($bookings['total'] ?? 0),
                    'change' => ($bookings['this_month'] ?? 0) . ' this month',
                    'positive' => true,
                ];
            } catch (\Throwable $e) {
                $reports['bookings'] = ['value' => '0', 'change' => 'N/A', 'positive' => true];
            }

            // Collection Report — payments collected
            try {
                $collections = $this->db->fetchOne(
                    "SELECT COALESCE(SUM(amount), 0) as collected
                     FROM payment_transactions WHERE payment_status = 'completed'"
                );
                $totalDue = $this->db->fetchOne(
                    "SELECT COALESCE(SUM(amount), 0) as total_due
                     FROM booking_payment_schedules WHERE status IN ('pending', 'overdue')"
                );
                $collectionRate = ($totalDue['total_due'] ?? 0) > 0
                    ? round(($collections['collected'] / $totalDue['total_due']) * 100)
                    : 0;
                $reports['collections'] = [
                    'value' => '₹' . number_format($collections['collected'] / 100000, 1) . ' Cr',
                    'change' => $collectionRate . '% collection rate',
                    'positive' => $collectionRate >= 80,
                ];
            } catch (\Throwable $e) {
                $reports['collections'] = ['value' => '₹0', 'change' => 'N/A', 'positive' => true];
            }

            // Agent Performance — active agents
            try {
                $agents = $this->db->fetchOne(
                    "SELECT COUNT(DISTINCT u.id) as total,
                            SUM(CASE WHEN u.created_at >= DATE_FORMAT(NOW(), '%Y-%m-01') THEN 1 ELSE 0 END) as new_this_month
                     FROM users u
                     WHERE u.role = 'agent' AND u.status = 'active'"
                );
                $reports['agents'] = [
                    'value' => (string)($agents['total'] ?? 0),
                    'change' => ($agents['new_this_month'] ?? 0) . ' new this month',
                    'positive' => true,
                ];
            } catch (\Throwable $e) {
                $reports['agents'] = ['value' => '0', 'change' => 'N/A', 'positive' => true];
            }

            // Colony Progress — active colonies
            try {
                $colonies = $this->db->fetchOne(
                    "SELECT COUNT(*) as total,
                            SUM(CASE WHEN status = 'launching' THEN 1 ELSE 0 END) as launching
                     FROM colonies WHERE is_active = 1"
                );
                $reports['colonies'] = [
                    'value' => (string)($colonies['total'] ?? 0),
                    'change' => ($colonies['launching'] ?? 0) . ' launching soon',
                    'positive' => true,
                ];
            } catch (\Throwable $e) {
                $reports['colonies'] = ['value' => '0', 'change' => 'N/A', 'positive' => true];
            }

            // EMI Status — overdue payments
            try {
                $emi = $this->db->fetchOne(
                    "SELECT COALESCE(SUM(amount), 0) as pending_amount,
                            SUM(CASE WHEN due_date < CURDATE() THEN 1 ELSE 0 END) as overdue_count
                     FROM booking_payment_schedules WHERE status IN ('pending', 'overdue')"
                );
                $reports['emi'] = [
                    'value' => '₹' . number_format(($emi['pending_amount'] ?? 0) / 100000, 0) . 'L',
                    'change' => ($emi['overdue_count'] ?? 0) . ' overdue',
                    'positive' => ($emi['overdue_count'] ?? 0) == 0,
                ];
            } catch (\Throwable $e) {
                $reports['emi'] = ['value' => '₹0', 'change' => 'N/A', 'positive' => true];
            }

            return $this->jsonResponse(['success' => true, 'data' => $reports]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::reports error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/dashboard-stats
     */
    public function dashboardStats()
    {
        try {
            $revenue = $this->db->fetchOne("SELECT COALESCE(SUM(total_amount),0) as total FROM bookings WHERE status!='cancelled'");
            $bookings = $this->db->fetchOne("SELECT COUNT(*) as total FROM bookings WHERE status!='cancelled'");
            $tid = (int)$this->tenantId();
            $tidFilter = $tid > 1 ? ' AND tenant_id = ?' : '';
            $tidParam = $tid > 1 ? [$tid] : [];
            $users = $this->db->fetchOne("SELECT COUNT(*) as total FROM users WHERE status='active'{$tidFilter}", $tidParam);
            $leads = $this->db->fetchOne("SELECT COUNT(*) as total FROM leads");
            return $this->jsonResponse(['success'=>true,'data'=>[
                'total_revenue' => (float)($revenue['total']??0),
                'total_bookings' => (int)($bookings['total']??0),
                'total_users' => (int)($users['total']??0),
                'total_leads' => (int)($leads['total']??0),
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::dashboardStats error: ' . $e->getMessage());
            return $this->jsonResponse(['success'=>false,'error'=>'Internal server error'],500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/sales-trend
     */
    public function salesTrend()
    {
        try {
            $data = $this->db->fetchAll(
                "SELECT DATE_FORMAT(created_at,'%Y-%m') as month, COUNT(*) as count, COALESCE(SUM(total_amount),0) as revenue
                 FROM bookings WHERE status!='cancelled' AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                 GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY month ASC"
            );
            return $this->jsonResponse(['success'=>true,'data'=>$data?:[]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::salesTrend error: ' . $e->getMessage());
            return $this->jsonResponse(['success'=>false,'data'=>[],'error'=>'Internal server error'],500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/top-associates
     */
    public function topAssociates()
    {
        try {
            $data = $this->db->fetchAll(
                "SELECT u.id, u.name, u.email, u.phone, COUNT(b.id) as bookings, COALESCE(SUM(b.total_amount),0) as revenue
                 FROM users u INNER JOIN bookings b ON u.id = b.user_id
                 WHERE b.status!='cancelled' GROUP BY u.id ORDER BY revenue DESC LIMIT 10"
            );
            return $this->jsonResponse(['success'=>true,'data'=>$data?:[]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::topAssociates error: ' . $e->getMessage());
            return $this->jsonResponse(['success'=>false,'data'=>[],'error'=>'Internal server error'],500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/colony-performance
     */
    public function colonyPerformance()
    {
        try {
            $data = $this->db->fetchAll(
                "SELECT c.id, c.name, COUNT(p.id) as total_plots,
                        SUM(CASE WHEN p.status='booked' THEN 1 ELSE 0 END) as booked_plots,
                        SUM(CASE WHEN p.status='available' THEN 1 ELSE 0 END) as available_plots
                 FROM colonies c LEFT JOIN plots p ON c.id = p.colony_id
                 GROUP BY c.id ORDER BY c.name ASC"
            );
            return $this->jsonResponse(['success'=>true,'data'=>$data?:[]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::colonyPerformance error: ' . $e->getMessage());
            return $this->jsonResponse(['success'=>false,'data'=>[],'error'=>'Internal server error'],500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/emi-collection
     * Returns today's dues, stats, history, and earnings. Admins/managers
     * get the full planning view; agent/associate field collectors are
     * scoped to dues of bookings made through them (the EMI collection
     * page is their field desk, so the route authenticates any partner
     * token and this handler enforces the scope).
     */
    public function emiCollection()
    {
        try {
            $userId = $GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0;
            if (!$userId) {
                return $this->jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
            }
            $today = date('Y-m-d');

            $roleRow = $this->db->fetchOne("SELECT role FROM users WHERE id = ? LIMIT 1", [(int)$userId]);
            $role = (string)($roleRow['role'] ?? '');
            $isAdminLike = in_array($role, ['admin', 'super_admin', 'manager'], true);
            $isField = in_array($role, ['agent', 'associate'], true);
            if (!$isAdminLike && !$isField) {
                return $this->jsonResponse(['success' => false, 'error' => 'Forbidden'], 403);
            }
            $scope = $isField ? ' AND b.associate_id = ?' : '';
            $scopeParams = $isField ? [(int)$userId] : [];

            // Today's dues (individual items with customer info). Canonical
            // join: booking_payment_schedules.booking_id -> plot_bookings
            // (the legacy `bookings` join matched no schedule rows).
            $todayDues = $this->db->fetchAll(
                "SELECT bps.id, bps.booking_id, bps.installment_no, bps.due_date, bps.amount as emi_amount,
                        bps.status, bps.paid_amount, bps.accrued_penalty, bps.late_fee,
                        bps.remarks, bps.opening_balance, bps.closing_balance,
                        u.id as customer_id, u.name as customer_name, u.phone,
                        p.plot_number, c.name as colony_name,
                        DATEDIFF(CURDATE(), bps.due_date) as days_overdue
                 FROM booking_payment_schedules bps
                 JOIN plot_bookings b ON bps.booking_id = b.id AND bps.tenant_id = b.tenant_id
                 LEFT JOIN users u ON u.id = b.customer_id
                 LEFT JOIN plots p ON p.id = b.plot_id
                 LEFT JOIN colonies c ON c.id = b.colony_id
                 WHERE bps.status IN ('pending','overdue'){$scope}
                 ORDER BY
                    CASE WHEN bps.due_date < CURDATE() THEN 0 ELSE 1 END,
                    bps.due_date ASC
                 LIMIT 50",
                $scopeParams
            );

            // Today's stats
            $todayStats = $this->db->fetchOne(
                "SELECT
                    COUNT(*) as total_due,
                    COALESCE(SUM(CASE WHEN bps.due_date < CURDATE() THEN 1 ELSE 0 END), 0) as overdue_count,
                    COALESCE(SUM(CASE WHEN bps.due_date = CURDATE() THEN 1 ELSE 0 END), 0) as due_today,
                    COALESCE(SUM(bps.amount), 0) as total_amount_due
                 FROM booking_payment_schedules bps
                 JOIN plot_bookings b ON bps.booking_id = b.id AND bps.tenant_id = b.tenant_id
                 WHERE bps.status IN ('pending','overdue'){$scope}",
                $scopeParams
            );

            // Today's collections (paid today)
            $todayCollections = $this->db->fetchAll(
                "SELECT bps.id, bps.booking_id, bps.amount, bps.paid_amount,
                        bps.paid_date, bps.late_fee, bps.remarks,
                        u.name as customer_name, p.plot_number, c.name as colony_name
                 FROM booking_payment_schedules bps
                 JOIN plot_bookings b ON bps.booking_id = b.id AND bps.tenant_id = b.tenant_id
                 LEFT JOIN users u ON u.id = b.customer_id
                 LEFT JOIN plots p ON p.id = b.plot_id
                 LEFT JOIN colonies c ON c.id = b.colony_id
                 WHERE bps.paid_date = CURDATE(){$scope}
                 ORDER BY bps.paid_date DESC
                 LIMIT 20",
                $scopeParams
            );

            // Collection history (last 30 days)
            $history = $this->db->fetchAll(
                "SELECT DATE(bps.paid_date) as date, COUNT(*) as count,
                        COALESCE(SUM(bps.paid_amount), 0) as collected
                 FROM booking_payment_schedules bps
                 JOIN plot_bookings b ON bps.booking_id = b.id AND bps.tenant_id = b.tenant_id
                 WHERE bps.paid_date IS NOT NULL AND bps.paid_date >= DATE_SUB(NOW(), INTERVAL 30 DAY){$scope}
                 GROUP BY DATE(bps.paid_date)
                 ORDER BY date DESC",
                $scopeParams
            );

            // Earnings summary (current month)
            $earnings = $this->db->fetchOne(
                "SELECT
                    COALESCE(SUM(CASE WHEN bps.status='paid' THEN bps.amount ELSE 0 END), 0) as total_collected,
                    COUNT(CASE WHEN bps.status='paid' THEN 1 END) as total_paid_count,
                    COALESCE(SUM(bps.late_fee), 0) as total_late_fees
                 FROM booking_payment_schedules bps
                 JOIN plot_bookings b ON bps.booking_id = b.id AND bps.tenant_id = b.tenant_id
                 WHERE MONTH(bps.due_date) = MONTH(CURDATE()) AND YEAR(bps.due_date) = YEAR(CURDATE()){$scope}",
                $scopeParams
            );

            return $this->jsonResponse(['success' => true, 'data' => [
                'today_dues' => $todayDues ?: [],
                'today_stats' => $todayStats ?: [
                    'total_due' => 0, 'overdue_count' => 0,
                    'due_today' => 0, 'total_amount_due' => 0,
                ],
                'today_collections' => $todayCollections ?: [],
                'history' => $history ?: [],
                'earnings' => $earnings ?: [
                    'total_collected' => 0, 'total_paid_count' => 0, 'total_late_fees' => 0,
                ],
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::emiCollection error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/lead-conversion
     */
    public function leadConversion()
    {
        try {
            $total = $this->db->fetchOne("SELECT COUNT(*) as count FROM leads");
            $won = $this->db->fetchOne("SELECT COUNT(*) as count FROM leads WHERE status='closed_won'");
            $lost = $this->db->fetchOne("SELECT COUNT(*) as count FROM leads WHERE status='closed_lost'");
            $totalCount = (int)($total['count']??0);
            $wonCount = (int)($won['count']??0);
            $rate = $totalCount > 0 ? round(($wonCount / $totalCount) * 100, 1) : 0;
            return $this->jsonResponse(['success'=>true,'data'=>[
                'total_leads' => $totalCount,
                'won' => $wonCount,
                'lost' => (int)($lost['count']??0),
                'conversion_rate' => $rate,
                'pipeline' => $this->db->fetchAll("SELECT status, COUNT(*) as count FROM leads GROUP BY status"),
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::leadConversion error: ' . $e->getMessage());
            return $this->jsonResponse(['success'=>false,'data'=>[],'error'=>'Internal server error'],500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/daily-sales
     */
    public function dailySales()
    {
        try {
            $data = $this->db->fetchAll(
                "SELECT DATE(created_at) as date, COUNT(*) as count, COALESCE(SUM(total_amount),0) as revenue
                 FROM bookings WHERE status!='cancelled' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                 GROUP BY DATE(created_at) ORDER BY date ASC"
            );
            return $this->jsonResponse(['success'=>true,'data'=>$data?:[]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::dailySales error: ' . $e->getMessage());
            return $this->jsonResponse(['success'=>false,'data'=>[],'error'=>'Internal server error'],500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/telecaller-dashboard
     * Returns telecaller dashboard data: assigned leads, today's stats, earnings.
     */
    public function telecallerDashboard()
    {
        try {
            $userId = $GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0;
            if (!$userId) {
                return $this->jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
            }

            $data = [];

            // Today's stats from telecaller_daily_tasks
            try {
                $today = date('Y-m-d');
                $todayStats = $this->db->fetchOne(
                    "SELECT COALESCE(SUM(calls_made), 0) as completed_calls,
                            COALESCE(SUM(calls_connected), 0) as connected,
                            COALESCE(SUM(leads_converted), 0) as valid_leads,
                            COALESCE(SUM(leads_callback), 0) as callback,
                            COALESCE(SUM(pending_calls), 0) as pending_calls,
                            COALESCE(SUM(target_calls), 50) as target_calls
                     FROM telecaller_daily_tasks
                     WHERE telecaller_id = ? AND task_date = ?",
                    [$userId, $today]
                );
                $data['today_stats'] = $todayStats ?: [
                    'completed_calls' => 0, 'connected' => 0, 'valid_leads' => 0,
                    'callback' => 0, 'pending_calls' => 0, 'target_calls' => 50,
                ];
            } catch (\Throwable $e) {
                $data['today_stats'] = [
                    'completed_calls' => 0, 'connected' => 0, 'valid_leads' => 0,
                    'callback' => 0, 'pending_calls' => 0, 'target_calls' => 50,
                ];
            }

            // Assigned leads (leads assigned to this telecaller)
            try {
                $leads = $this->db->fetchAll(
                    "SELECT l.id, l.name, l.phone, l.source, l.status, l.priority,
                            l.notes, l.created_at as lastCall,
                            0 as callCount
                     FROM leads l
                     WHERE l.assigned_to = ?
                       AND l.status NOT IN ('closed_won', 'closed_lost')
                     ORDER BY l.priority DESC, l.created_at DESC
                     LIMIT 20",
                    [$userId]
                );
                $data['leads'] = $leads;
            } catch (\Throwable $e) {
                $data['leads'] = [];
            }

            // Earnings (telecaller commissions)
            try {
                $earnings = $this->db->fetchOne(
                    "SELECT COALESCE(SUM(commission_amount), 0) as total_earnings,
                            COALESCE(SUM(CASE WHEN status = 'pending' THEN commission_amount ELSE 0 END), 0) as pending_earnings
                     FROM telecaller_commissions
                     WHERE telecaller_id = ?
                       AND MONTH(created_at) = MONTH(NOW())
                       AND YEAR(created_at) = YEAR(NOW())",
                    [$userId]
                );
                $data['earnings'] = $earnings ?: ['total_earnings' => 0, 'pending_earnings' => 0];
            } catch (\Throwable $e) {
                $data['earnings'] = ['total_earnings' => 0, 'pending_earnings' => 0];
            }

            // Monthly performance
            try {
                $performance = $this->db->fetchOne(
                    "SELECT COALESCE(SUM(total_calls), 0) as total_calls,
                            COALESCE(SUM(connected_calls), 0) as connected_calls,
                            COALESCE(SUM(leads_converted), 0) as leads_converted,
                            COALESCE(SUM(total_commission), 0) as total_commission
                     FROM telecaller_performance
                     WHERE telecaller_id = ?
                       AND period_start >= DATE_FORMAT(NOW(), '%Y-%m-01')",
                    [$userId]
                );
                $data['monthly_performance'] = $performance ?: [
                    'total_calls' => 0, 'connected_calls' => 0,
                    'leads_converted' => 0, 'total_commission' => 0,
                ];
            } catch (\Throwable $e) {
                $data['monthly_performance'] = [
                    'total_calls' => 0, 'connected_calls' => 0,
                    'leads_converted' => 0, 'total_commission' => 0,
                ];
            }

            return $this->jsonResponse(['success' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::telecallerDashboard error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Resolve the calling admin id + verify admin role (defense in depth on
     * top of ApiAdminRoleMiddleware). Returns 0 when not an admin.
     */
    private function sponsorChangeAdminId(): int
    {
        $userId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            return 0;
        }
        try {
            $row = $this->db->fetchOne("SELECT role FROM users WHERE id = ? LIMIT 1", [$userId]);
        } catch (\Throwable $e) {
            return 0;
        }
        $adminRoles = \App\Http\Controllers\BaseController::ADMIN_ROLES;
        return in_array((string)($row['role'] ?? ''), $adminRoles, true) ? $userId : 0;
    }

    /**
     * GET /api/v2/mobile/admin/sponsor-change-requests?status=pending|all|approved|rejected|cancelled
     * Desk list of sponsor transfer requests (with subtree sizes).
     */
    public function sponsorChangeRequests()
    {
        $adminId = $this->sponsorChangeAdminId();
        if ($adminId <= 0) {
            return $this->jsonResponse(['success' => false, 'error' => 'Admin access required'], 403);
        }
        try {
            $status = (string)($_GET['status'] ?? 'pending');
            if (!in_array($status, ['pending', 'approved', 'rejected', 'cancelled', 'all'], true)) {
                $status = 'pending';
            }
            $svc = new \App\Services\SponsorChangeService($this->db->getConnection());
            $result = $svc->adminList($status);
            if (empty($result['ok'])) {
                return $this->jsonResponse(['success' => false, 'error' => $result['error'] ?? 'Failed'], (int)($result['code'] ?? 400));
            }
            return $this->jsonResponse(['success' => true, 'data' => $result['data']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::sponsorChangeRequests error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/sponsor-change-requests/{id}/decide
     * Body: {action: "approve"|"reject", note?: string}
     * Approve executes the subtree transfer atomically (see service).
     */
    public function decideSponsorChange($id)
    {
        $adminId = $this->sponsorChangeAdminId();
        if ($adminId <= 0) {
            return $this->jsonResponse(['success' => false, 'error' => 'Admin access required'], 403);
        }
        try {
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $action = (string)($input['action'] ?? '');
            if (!in_array($action, ['approve', 'reject'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'action must be approve or reject'], 422);
            }
            $svc = new \App\Services\SponsorChangeService($this->db->getConnection());
            $result = $svc->decide($adminId, (int)$id, $action === 'approve', (string)($input['note'] ?? ''));
            if (empty($result['ok'])) {
                return $this->jsonResponse(['success' => false, 'error' => $result['error'] ?? 'Failed'], (int)($result['code'] ?? 400));
            }
            return $this->jsonResponse(['success' => true, 'message' => $result['message'] ?? 'Done', 'data' => $result['data']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::decideSponsorChange error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/sponsor-change/transfer
     * Admin-initiated transfer (company reassignment): moves a member
     * directly without a member request. Body: {user_id|member_code,
     * to_sponsor_code, note?}. Executes through the same audited path.
     */
    public function adminSponsorTransfer()
    {
        $adminId = $this->sponsorChangeAdminId();
        if ($adminId <= 0) {
            return $this->jsonResponse(['success' => false, 'error' => 'Admin access required'], 403);
        }
        try {
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $pdo = $this->db->getConnection();

            $memberId = (int)($input['user_id'] ?? 0);
            if ($memberId <= 0 && !empty($input['member_code'])) {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE referral_code = ? LIMIT 1");
                $stmt->execute([strtoupper(trim((string)$input['member_code']))]);
                $memberId = (int)($stmt->fetchColumn() ?: 0);
            }
            if ($memberId <= 0) {
                return $this->jsonResponse(['success' => false, 'error' => 'Member user_id ya member_code de dein'], 422);
            }

            $toCode = strtoupper(trim((string)($input['to_sponsor_code'] ?? $input['sponsor_code'] ?? '')));
            if ($toCode === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'Naya sponsor code de dein'], 422);
            }
            $stmt = $pdo->prepare("SELECT id FROM users WHERE referral_code = ? LIMIT 1");
            $stmt->execute([$toCode]);
            $toId = (int)($stmt->fetchColumn() ?: 0);
            if ($toId <= 0) {
                return $this->jsonResponse(['success' => false, 'error' => 'Ye sponsor code kisi user ka nahi mila'], 422);
            }

            $svc = new \App\Services\SponsorChangeService($pdo);
            $result = $svc->adminTransfer($adminId, $memberId, $toId, (string)($input['note'] ?? ''));
            if (empty($result['ok'])) {
                return $this->jsonResponse(['success' => false, 'error' => $result['error'] ?? 'Transfer failed'], (int)($result['code'] ?? 400));
            }
            return $this->jsonResponse(['success' => true, 'message' => $result['message'] ?? 'Transfer executed', 'data' => $result['data']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::adminSponsorTransfer error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Payout Requests desk (mlm_payout_requests) — members raise referral
     * withdrawals from the app (MobileUserApiController writer); until now
     * NO reader existed anywhere and finance worked the raw table. This
     * gives admins the queue with guarded status transitions:
     * pending -> approved -> processing -> completed, reject from
     * pending/approved. Member gets a notification per action.
     * GET /api/v2/mobile/admin/payout-requests?status=pending|...
     */
    public function payoutRequests()
    {
        try {
            $status = (string)($_GET['status'] ?? 'pending');
            if (!in_array($status, ['pending', 'approved', 'processing', 'completed', 'rejected', 'all'], true)) {
                $status = 'pending';
            }
            $tid = (int)$this->tenantId();
            $where = [];
            $params = [];
            if ($status !== 'all') { $where[] = 'r.status = ?'; $params[] = $status; }
            if ($tid > 1) { $where[] = 'r.tenant_id = ?'; $params[] = $tid; }
            $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
            $rows = $this->db->fetchAll(
                "SELECT r.id, r.user_id, r.amount, r.status, r.remarks, r.processed_by, r.processed_at, r.created_at,
                        u.name AS member_name, u.phone AS member_phone, u.role AS member_role,
                        p.name AS processed_by_name
                 FROM mlm_payout_requests r
                 LEFT JOIN users u ON u.id = r.user_id
                 LEFT JOIN users p ON p.id = r.processed_by
                 {$whereSql}
                 ORDER BY CASE r.status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 WHEN 'processing' THEN 2 ELSE 3 END, r.created_at DESC
                 LIMIT 200",
                $params
            ) ?: [];
            $out = [];
            foreach ($rows as $row) {
                $out[] = [
                    'id' => (int)$row['id'],
                    'user_id' => (int)$row['user_id'],
                    'member_name' => $row['member_name'] ?? '',
                    'member_phone' => $row['member_phone'] ?? '',
                    'member_role' => $row['member_role'] ?? '',
                    'amount' => (float)$row['amount'],
                    'status' => $row['status'],
                    'remarks' => $row['remarks'] ?? '',
                    'processed_by' => $row['processed_by'] !== null ? (int)$row['processed_by'] : null,
                    'processed_by_name' => $row['processed_by_name'] ?? null,
                    'processed_at' => $row['processed_at'],
                    'created_at' => $row['created_at'],
                ];
            }
            return $this->jsonResponse(['success' => true, 'data' => $out]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::payoutRequests error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/payout-requests/{id}/action
     * Body: {action: approve|processing|complete|reject, note?}
     * Guarded transitions only; terminal states (completed/rejected) are
     * immutable. Member notified per action (best-effort).
     */
    public function payoutRequestAction($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $action = (string)($input['action'] ?? '');
            $note = trim((string)($input['note'] ?? ''));
            $transitions = [
                'approve'    => ['from' => ['pending'], 'to' => 'approved', 'title' => 'Payout Request Approved'],
                'processing' => ['from' => ['approved'], 'to' => 'processing', 'title' => 'Payout In Process'],
                'complete'   => ['from' => ['approved', 'processing'], 'to' => 'completed', 'title' => 'Payout Completed'],
                'reject'     => ['from' => ['pending', 'approved'], 'to' => 'rejected', 'title' => 'Payout Request Rejected'],
            ];
            if (!isset($transitions[$action])) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid action'], 422);
            }
            $t = $transitions[$action];
            $pdo = $this->db->getConnection();
            $tid = (int)$this->tenantId();

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("SELECT * FROM mlm_payout_requests WHERE id = ? FOR UPDATE");
                $stmt->execute([(int)$id]);
                $req = $stmt->fetch(\PDO::FETCH_ASSOC);
                if (!$req) {
                    $pdo->rollBack();
                    return $this->jsonResponse(['success' => false, 'error' => 'Request not found'], 404);
                }
                if ($tid > 1 && (int)$req['tenant_id'] !== $tid) {
                    $pdo->rollBack();
                    return $this->jsonResponse(['success' => false, 'error' => 'Request dusre tenant ki hai'], 403);
                }
                if (!in_array((string)$req['status'], $t['from'], true)) {
                    $pdo->rollBack();
                    return $this->jsonResponse(['success' => false, 'error' => 'Ye action is status (' . $req['status'] . ') par nahi lag sakta'], 409);
                }

                $remarks = (string)($req['remarks'] ?? '');
                if ($note !== '') {
                    $remarks .= ($remarks !== '' ? ' | ' : '') . 'Admin ' . $action . ': ' . $note;
                }
                $pdo->prepare(
                    "UPDATE mlm_payout_requests SET status = ?, processed_by = ?, processed_at = NOW(), remarks = ? WHERE id = ?"
                )->execute([$t['to'], $adminId, $remarks !== '' ? $remarks : null, (int)$id]);
                $pdo->commit();
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            // Member notification (best-effort — decision already committed).
            try {
                $message = '₹' . number_format((float)$req['amount'], 2) . ' payout request '
                    . ['approved' => 'approve ho gayi hai.', 'processing' => 'process ho rahi hai.', 'completed' => 'complete ho gayi hai — paisa bhej diya gaya hai.', 'rejected' => 'reject ho gayi hai.'][$t['to']]
                    . ($note !== '' ? ' Note: ' . $note : '');
                $pdo->prepare(
                    "INSERT INTO notifications (user_id, type, title, message, related_id, related_type, action_url, tenant_id, created_at)
                     VALUES (?, 'payout_request_update', ?, ?, ?, 'payout_request', '/referral-earnings', ?, NOW())"
                )->execute([(int)$req['user_id'], $t['title'], $message, (int)$id, max(1, (int)$req['tenant_id'])]);
            } catch (\Throwable $notifyError) {
                error_log('AdminMobileController::payoutRequestAction notify failed: ' . $notifyError->getMessage());
            }

            error_log("[PayoutDesk] request #{$id} {$req['status']}->{$t['to']} by admin={$adminId}");
            return $this->jsonResponse(['success' => true, 'message' => 'Request ' . $t['to'], 'data' => ['id' => (int)$id, 'status' => $t['to']]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::payoutRequestAction error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Enquiries desk (inquiries table) — website/mobile inquiry forms land
     * here; the web desk exists, this brings the same queue to the app.
     * GET /api/v2/mobile/admin/inquiries?status=new|pending|...|all
     */
    public function inquiries()
    {
        try {
            $status = (string)($_GET['status'] ?? 'new');
            if (!in_array($status, ['new', 'pending', 'contacted', 'in_progress', 'completed', 'closed', 'all'], true)) {
                $status = 'new';
            }
            $tid = (int)$this->tenantId();
            $where = [];
            $params = [];
            if ($status !== 'all') { $where[] = 'i.status = ?'; $params[] = $status; }
            if ($tid > 1) { $where[] = 'i.tenant_id = ?'; $params[] = $tid; }
            $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
            $rows = $this->db->fetchAll(
                "SELECT i.id, i.name, i.email, i.phone, i.subject, i.message, i.type, i.status, i.priority,
                        i.assigned_to, i.followup_count, i.last_followup_at, i.created_at,
                        u.name AS assigned_name, u.role AS assigned_role
                 FROM inquiries i
                 LEFT JOIN users u ON u.id = i.assigned_to
                 {$whereSql}
                 ORDER BY i.created_at DESC
                 LIMIT 100",
                $params
            ) ?: [];
            $out = [];
            foreach ($rows as $row) {
                $out[] = [
                    'id' => (int)$row['id'],
                    'name' => $row['name'] ?? '',
                    'email' => $row['email'] ?? '',
                    'phone' => $row['phone'] ?? '',
                    'subject' => $row['subject'] ?? '',
                    'message' => $row['message'] ?? '',
                    'type' => $row['type'] ?? '',
                    'status' => $row['status'],
                    'priority' => $row['priority'] ?? '',
                    'assigned_to' => $row['assigned_to'] !== null ? (int)$row['assigned_to'] : null,
                    'assigned_name' => $row['assigned_name'] ?? null,
                    'assigned_role' => $row['assigned_role'] ?? null,
                    'followup_count' => (int)($row['followup_count'] ?? 0),
                    'last_followup_at' => $row['last_followup_at'],
                    'created_at' => $row['created_at'],
                ];
            }
            return $this->jsonResponse(['success' => true, 'data' => $out]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::inquiries error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/inquiries/{id}/action
     * Body: {action: status, status: contacted|in_progress|completed|closed|pending}
     *       {action: assign, assigned_to: userId}
     *       {action: followup}  (followups+1; new -> contacted)
     * Assignee gets a best-effort notification.
     */
    public function inquiryAction($id)
    {
        try {
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $action = (string)($input['action'] ?? '');
            $pdo = $this->db->getConnection();
            $tid = (int)$this->tenantId();

            $stmt = $pdo->prepare("SELECT * FROM inquiries WHERE id = ? LIMIT 1");
            $stmt->execute([(int)$id]);
            $inq = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$inq) {
                return $this->jsonResponse(['success' => false, 'error' => 'Inquiry not found'], 404);
            }
            if ($tid > 1 && (int)$inq['tenant_id'] !== $tid) {
                return $this->jsonResponse(['success' => false, 'error' => 'Inquiry dusre tenant ki hai'], 403);
            }

            if ($action === 'status') {
                $newStatus = (string)($input['status'] ?? '');
                if (!in_array($newStatus, ['new', 'pending', 'contacted', 'in_progress', 'completed', 'closed'], true)) {
                    return $this->jsonResponse(['success' => false, 'error' => 'Invalid status'], 422);
                }
                $pdo->prepare("UPDATE inquiries SET status = ? WHERE id = ?")->execute([$newStatus, (int)$id]);
                return $this->jsonResponse(['success' => true, 'message' => 'Status updated', 'data' => ['id' => (int)$id, 'status' => $newStatus]]);
            }

            if ($action === 'assign') {
                $assigneeId = (int)($input['assigned_to'] ?? 0);
                if ($assigneeId <= 0) {
                    return $this->jsonResponse(['success' => false, 'error' => 'assigned_to de dein'], 422);
                }
                $stmt = $pdo->prepare("SELECT id, name, status FROM users WHERE id = ? LIMIT 1");
                $stmt->execute([$assigneeId]);
                $assignee = $stmt->fetch(\PDO::FETCH_ASSOC);
                if (!$assignee) {
                    return $this->jsonResponse(['success' => false, 'error' => 'Assignee user nahi mila'], 404);
                }
                if ((string)$assignee['status'] !== 'active') {
                    return $this->jsonResponse(['success' => false, 'error' => 'Assignee account active nahi hai'], 422);
                }
                $pdo->prepare("UPDATE inquiries SET assigned_to = ? WHERE id = ?")->execute([$assigneeId, (int)$id]);
                try {
                    $subject = (string)($inq['subject'] ?? 'Inquiry');
                    $pdo->prepare(
                        "INSERT INTO notifications (user_id, type, title, message, related_id, related_type, tenant_id, created_at)
                         VALUES (?, 'inquiry_assigned', 'New Inquiry Assigned', ?, ?, 'inquiry', ?, NOW())"
                    )->execute([$assigneeId, 'Aapko ek inquiry assign hui hai: ' . $subject . ' (from ' . ($inq['name'] ?? '') . ').', (int)$id, max(1, (int)$inq['tenant_id'])]);
                } catch (\Throwable $notifyError) {
                    error_log('AdminMobileController::inquiryAction notify failed: ' . $notifyError->getMessage());
                }
                return $this->jsonResponse(['success' => true, 'message' => 'Assigned to ' . ($assignee['name'] ?? ''), 'data' => ['id' => (int)$id, 'assigned_to' => $assigneeId]]);
            }

            if ($action === 'followup') {
                $newStatus = ((string)$inq['status'] === 'new') ? 'contacted' : (string)$inq['status'];
                $pdo->prepare(
                    "UPDATE inquiries SET followup_count = followup_count + 1, last_followup_at = NOW(), status = ? WHERE id = ?"
                )->execute([$newStatus, (int)$id]);
                return $this->jsonResponse(['success' => true, 'message' => 'Follow-up recorded', 'data' => ['id' => (int)$id, 'status' => $newStatus, 'followup_count' => (int)$inq['followup_count'] + 1]]);
            }

            return $this->jsonResponse(['success' => false, 'error' => 'Invalid action'], 422);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::inquiryAction error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * KYC Requests desk (kyc_requests) — mobile surface for the web
     * /admin/kyc queue. PAN/Aadhaar numbers returned MASKED (last 4);
     * document paths are returned as stored paths only (rendering the
     * images stays in the admin-gated web desk).
     * GET /api/v2/mobile/admin/kyc-requests?status=pending|approved|rejected|all
     */
    public function kycRequests()
    {
        try {
            $status = (string)($_GET['status'] ?? 'pending');
            if (!in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
                $status = 'pending';
            }
            $tid = (int)$this->tenantId();
            $where = [];
            $params = [];
            if ($status !== 'all') { $where[] = 'k.status = ?'; $params[] = $status; }
            if ($tid > 1) { $where[] = 'k.tenant_id = ?'; $params[] = $tid; }
            $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
            $rows = $this->db->fetchAll(
                "SELECT k.id, k.user_id, k.pan_number, k.aadhaar_number, k.legal_name, k.dob,
                        k.pan_document, k.aadhaar_front_document, k.aadhaar_back_document,
                        k.status, k.rejection_reason, k.verified_by, k.verified_at, k.created_at,
                        u.name AS user_name, u.phone AS user_phone, u.email AS user_email, u.role AS user_role,
                        v.name AS verified_by_name
                 FROM kyc_requests k
                 LEFT JOIN users u ON u.id = k.user_id
                 LEFT JOIN users v ON v.id = k.verified_by
                 {$whereSql}
                 ORDER BY k.created_at DESC
                 LIMIT 100",
                $params
            ) ?: [];
            $out = [];
            foreach ($rows as $row) {
                $out[] = [
                    'id' => (int)$row['id'],
                    'user_id' => (int)$row['user_id'],
                    'user_name' => $row['user_name'] ?? '',
                    'user_phone' => $row['user_phone'] ?? '',
                    'user_email' => $row['user_email'] ?? '',
                    'user_role' => $row['user_role'] ?? '',
                    'legal_name' => $row['legal_name'] ?? '',
                    'dob' => $row['dob'],
                    'pan_masked' => $this->maskMiddle((string)($row['pan_number'] ?? ''), 4),
                    'aadhaar_masked' => $this->maskAadhaar((string)($row['aadhaar_number'] ?? '')),
                    'pan_document' => $row['pan_document'] ?? null,
                    'aadhaar_front_document' => $row['aadhaar_front_document'] ?? null,
                    'aadhaar_back_document' => $row['aadhaar_back_document'] ?? null,
                    'status' => $row['status'],
                    'rejection_reason' => $row['rejection_reason'],
                    'verified_by' => $row['verified_by'] !== null ? (int)$row['verified_by'] : null,
                    'verified_by_name' => $row['verified_by_name'] ?? null,
                    'verified_at' => $row['verified_at'],
                    'created_at' => $row['created_at'],
                ];
            }
            return $this->jsonResponse(['success' => true, 'data' => $out]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::kycRequests error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/kyc-requests/{id}/action
     * Body: {action: approve} | {action: reject, reason: "..."} 
     * Mirrors web KycController semantics: syncs users.kyc_status,
     * notifies the member in-app. Web-only side effects (email service,
     * LEGAL department escalation on reject) stay with the web desk and
     * are noted in the response message. Already-decided requests 409.
     */
    public function kycRequestAction($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $action = (string)($input['action'] ?? '');
            if (!in_array($action, ['approve', 'reject'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid action'], 422);
            }
            $reason = trim((string)($input['reason'] ?? ''));
            if ($action === 'reject' && $reason === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'Rejection reason zaroori hai'], 422);
            }

            $pdo = $this->db->getConnection();
            $tid = (int)$this->tenantId();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("SELECT * FROM kyc_requests WHERE id = ? FOR UPDATE");
                $stmt->execute([(int)$id]);
                $req = $stmt->fetch(\PDO::FETCH_ASSOC);
                if (!$req) {
                    $pdo->rollBack();
                    return $this->jsonResponse(['success' => false, 'error' => 'KYC request not found'], 404);
                }
                if ($tid > 1 && (int)$req['tenant_id'] !== $tid) {
                    $pdo->rollBack();
                    return $this->jsonResponse(['success' => false, 'error' => 'Request dusre tenant ki hai'], 403);
                }
                if ((string)$req['status'] !== 'pending') {
                    $pdo->rollBack();
                    return $this->jsonResponse(['success' => false, 'error' => 'Ye request pehle hi ' . $req['status'] . ' ho chuki hai'], 409);
                }

                if ($action === 'approve') {
                    $pdo->prepare(
                        "UPDATE kyc_requests SET status = 'approved', verified_by = ?, verified_at = NOW(), rejection_reason = NULL WHERE id = ?"
                    )->execute([$adminId, (int)$id]);
                    $pdo->prepare("UPDATE users SET kyc_status = 'verified' WHERE id = ?")->execute([(int)$req['user_id']]);
                } else {
                    $pdo->prepare(
                        "UPDATE kyc_requests SET status = 'rejected', verified_by = ?, verified_at = NOW(), rejection_reason = ? WHERE id = ?"
                    )->execute([$adminId, $reason, (int)$id]);
                    $pdo->prepare("UPDATE users SET kyc_status = 'rejected' WHERE id = ?")->execute([(int)$req['user_id']]);
                }
                $pdo->commit();
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            try {
                $title = $action === 'approve' ? 'KYC Approved' : 'KYC Rejected';
                $message = $action === 'approve'
                    ? 'Aapka KYC verify aur approve ho gaya hai.'
                    : 'Aapka KYC approve nahi hua. Reason: ' . $reason . '. Sahi documents ke saath dobara submit karein.';
                $pdo->prepare(
                    "INSERT INTO notifications (user_id, type, title, message, related_id, related_type, action_url, tenant_id, created_at)
                     VALUES (?, 'kyc_update', ?, ?, ?, 'kyc_request', '/user/kyc', ?, NOW())"
                )->execute([(int)$req['user_id'], $title, $message, (int)$id, max(1, (int)$req['tenant_id'])]);
            } catch (\Throwable $notifyError) {
                error_log('AdminMobileController::kycRequestAction notify failed: ' . $notifyError->getMessage());
            }

            error_log("[KycDesk] request #{$id} -> {$action} by admin={$adminId}");
            $message = $action === 'approve'
                ? 'KYC approved (email web desk se jayega)'
                : 'KYC rejected (email + LEGAL escalation web desk se jayegi)';
            return $this->jsonResponse(['success' => true, 'message' => $message, 'data' => ['id' => (int)$id, 'status' => $action === 'approve' ? 'approved' : 'rejected']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::kycRequestAction error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Assignment Approvals desk (lead_assignment_approvals) - mirrors the
     * web /admin/crm/assignments queue: pending requests, decision
     * history and stats. Approve executes the assignment (lead ->
     * requested_to member) through AssignmentApprovalService; reject
     * records the rejection. Already-processed requests fail (409).
     * GET /api/v2/mobile/admin/assignment-approvals
     */
    public function assignmentApprovals()
    {
        try {
            $svc = new \App\Services\AssignmentApprovalService();
            $pending = $svc->getPendingRequests();
            $history = $svc->getHistory(30);
            $stats = $svc->getStats();
            $pendingOut = [];
            foreach ($pending as $r) {
                $pendingOut[] = [
                    'id' => (int)($r['id'] ?? 0),
                    'lead_id' => (int)($r['lead_id'] ?? 0),
                    'lead_name' => (string)($r['lead_name'] ?? ''),
                    'lead_phone' => (string)($r['lead_phone'] ?? ''),
                    'from_name' => (string)($r['from_name'] ?? ''),
                    'to_name' => (string)($r['to_name'] ?? ''),
                    'requested_by_name' => (string)($r['requested_by_name'] ?? ''),
                    'notes' => (string)($r['notes'] ?? ''),
                    'status' => (string)($r['status'] ?? 'pending'),
                    'created_at' => $r['created_at'] ?? null,
                ];
            }
            $historyOut = [];
            foreach ($history as $r) {
                $historyOut[] = [
                    'id' => (int)($r['id'] ?? 0),
                    'lead_id' => (int)($r['lead_id'] ?? 0),
                    'lead_name' => (string)($r['lead_name'] ?? ''),
                    'from_name' => (string)($r['from_name'] ?? ''),
                    'to_name' => (string)($r['to_name'] ?? ''),
                    'requested_by_name' => (string)($r['requested_by_name'] ?? ''),
                    'status' => (string)($r['status'] ?? ''),
                    'notes' => (string)($r['notes'] ?? ''),
                    'approved_by_name' => (string)($r['approved_by_name'] ?? ''),
                    'created_at' => $r['created_at'] ?? null,
                ];
            }
            $statsOut = [
                'total' => (int)($stats['total'] ?? 0),
                'pending' => (int)($stats['pending'] ?? 0),
                'approved' => (int)($stats['approved'] ?? 0),
                'rejected' => (int)($stats['rejected'] ?? 0),
            ];
            return $this->jsonResponse(['success' => true, 'data' => ['pending' => $pendingOut, 'history' => $historyOut, 'stats' => $statsOut]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::assignmentApprovals error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/assignment-approvals/{id}/action
     * Body: {action: approve, notes?} | {action: reject, reason: "..."}
     * Mirrors web /admin/crm/assignments: approve executes the assignment
     * (lead -> requested_to member) via AssignmentApprovalService; reject
     * records the rejection (reason required). Already-processed
     * requests fail (409).
     */
    public function assignmentApprovalAction($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $action = (string)($input['action'] ?? '');
            if (!in_array($action, ['approve', 'reject'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid action'], 422);
            }
            $reason = trim((string)($input['reason'] ?? ''));
            if ($action === 'reject' && $reason === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'Rejection reason zaroori hai'], 422);
            }
            $svc = new \App\Services\AssignmentApprovalService();
            if ($action === 'approve') {
                $notes = trim((string)($input['notes'] ?? ''));
                $result = $svc->approveRequest((int)$id, 0, 0, $adminId, $notes);
            } else {
                $result = $svc->rejectRequest((int)$id, $adminId, $reason);
            }
            if (empty($result['success'])) {
                $err = (string)($result['error'] ?? 'Unknown');
                if ($err === 'Request not found or already processed') {
                    return $this->jsonResponse(['success' => false, 'error' => $err], 409);
                }
                return $this->jsonResponse(['success' => false, 'error' => $err], 400);
            }
            return $this->jsonResponse(['success' => true, 'message' => $action === 'approve' ? 'Assignment approved' : 'Assignment rejected', 'data' => ['id' => (int)$id, 'status' => $action === 'approve' ? 'approved' : 'rejected']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::assignmentApprovalAction error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Legal Approval desk — mirrors web /admin/legal-approval: the JSON
     * workflow queue in service_configs (draft -> pending -> published),
     * live CMS page targets and the Grievance Officer admin draft.
     * GET /api/v2/mobile/admin/legal-approvals
     */
    public function legalApprovals()
    {
        try {
            $svc = new \App\Services\Legal\LegalApprovalService(\App\Core\Database\Database::getInstance());
            $workflow = $svc->getWorkflow();
            $itemsOut = [];
            $counts = ['draft' => 0, 'pending' => 0, 'published' => 0];
            foreach ($workflow['items'] as $item) {
                $status = (string)($item['status'] ?? '');
                if (array_key_exists($status, $counts)) {
                    $counts[$status]++;
                }
                $placeholders = $item['placeholders'] ?? [];
                $itemsOut[] = [
                    'id' => (int)($item['id'] ?? 0),
                    'page_id' => (int)($item['page_id'] ?? 0),
                    'slug' => (string)($item['slug'] ?? ''),
                    'title' => (string)($item['title'] ?? ''),
                    'content' => (string)($item['content'] ?? ''),
                    'note' => (string)($item['note'] ?? ''),
                    'status' => $status,
                    'placeholders' => is_array($placeholders) ? array_values(array_map('strval', $placeholders)) : [],
                    'return_reason' => (string)($item['return_reason'] ?? ''),
                    'created_by' => (int)($item['created_by'] ?? 0),
                    'created_at' => $item['created_at'] ?? null,
                    'submitted_by' => $item['submitted_by'] ?? null,
                    'submitted_at' => $item['submitted_at'] ?? null,
                    'approved_by' => $item['approved_by'] ?? null,
                    'approved_at' => $item['approved_at'] ?? null,
                ];
            }
            $pagesOut = [];
            foreach ($svc->getPages() as $p) {
                $pagesOut[] = [
                    'id' => (int)($p['id'] ?? 0),
                    'slug' => (string)($p['slug'] ?? ''),
                    'title' => (string)($p['title'] ?? ''),
                    'status' => (string)($p['status'] ?? ''),
                ];
            }
            $officer = $svc->getOfficer();
            $officerOut = [];
            foreach (['name', 'phone', 'email', 'designation', 'address', 'hours', 'acknowledgement_sla', 'resolution_sla', 'updated_at'] as $f) {
                $officerOut[$f] = (string)($officer[$f] ?? '');
            }
            $officerOut['updated_by'] = (int)($officer['updated_by'] ?? 0);
            return $this->jsonResponse(['success' => true, 'data' => ['items' => $itemsOut, 'counts' => $counts, 'pages' => $pagesOut, 'officer' => $officerOut]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::legalApprovals error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Mirror of web requireLegalAuthority(): publishing legal text and
     * editing officer details are super_admin/admin only — the broader
     * ApiAdminRoleMiddleware admission (staff roles) must never publish.
     */
    private function legalAuthorityDenied(): bool
    {
        $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
        if ($adminId <= 0) {
            return true;
        }
        try {
            $row = $this->db->fetchOne("SELECT role FROM users WHERE id = ?", [$adminId]);
            $role = (string)($row['role'] ?? '');
        } catch (\Throwable $e) {
            $role = '';
        }
        return !in_array($role, ['super_admin', 'admin'], true);
    }

    private function legalService(): \App\Services\Legal\LegalApprovalService
    {
        return new \App\Services\Legal\LegalApprovalService(\App\Core\Database\Database::getInstance());
    }

    /**
     * POST /api/v2/mobile/admin/legal-approvals/draft
     * Body: {page_id, title?, content, note?} — draft only, live page unchanged.
     */
    public function legalApprovalCreateDraft()
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $pageId = (int)($input['page_id'] ?? 0);
            if ($pageId <= 0) {
                return $this->jsonResponse(['success' => false, 'error' => 'Target page zaroori hai'], 422);
            }
            $content = (string)($input['content'] ?? '');
            if (trim($content) === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'Draft content zaroori hai'], 422);
            }
            $svc = $this->legalService();
            $item = $svc->createDraft([
                'page_id' => $pageId,
                'title' => (string)($input['title'] ?? ''),
                'content' => $content,
                'note' => (string)($input['note'] ?? ''),
            ], $adminId);
            if ($item === null) {
                $detail = $svc->lastError();
                return $this->jsonResponse(['success' => false, 'error' => 'Draft was not saved - choose a valid target page.' . ($detail ? ' ' . $detail : '')], 422);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Draft #' . (int)$item['id'] . ' saved. Live page is unchanged.', 'data' => ['id' => (int)$item['id'], 'status' => 'draft']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::legalApprovalCreateDraft error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/legal-approvals/{id}/action
     * Body: {action: submit|return|delete|publish, title?, content?, reason?}
     * Mirrors web exactly: submit edits-then-pending (draft only), return to
     * draft (pending only, reason optional as on web), delete (draft/pending
     * only), publish (pending only, super_admin/admin only, refused while
     * owner placeholders remain — service-enforced).
     */
    public function legalApprovalAction($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $action = (string)($input['action'] ?? '');
            if (!in_array($action, ['submit', 'return', 'delete', 'publish'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid action'], 422);
            }
            if ($action === 'publish' && $this->legalAuthorityDenied()) {
                return $this->jsonResponse(['success' => false, 'error' => 'Only super_admin/admin may publish legal content'], 403);
            }
            $svc = $this->legalService();
            $idInt = (int)$id;
            if ($action === 'submit') {
                $post = [];
                if (array_key_exists('content', $input)) {
                    $post['content'] = (string)$input['content'];
                }
                if (array_key_exists('title', $input)) {
                    $post['title'] = (string)$input['title'];
                }
                if (!$svc->submit($idInt, $adminId, $post)) {
                    $detail = $svc->lastError();
                    return $this->jsonResponse(['success' => false, 'error' => 'Could not submit draft #' . $idInt . ' - only drafts can be submitted.' . ($detail ? ' ' . $detail : '')], 409);
                }
                return $this->jsonResponse(['success' => true, 'message' => 'Draft #' . $idInt . ' submitted for review. Nothing published yet.', 'data' => ['id' => $idInt, 'status' => 'pending']]);
            }
            if ($action === 'return') {
                if (!$svc->returnToDraft($idInt, (string)($input['reason'] ?? ''))) {
                    $detail = $svc->lastError();
                    return $this->jsonResponse(['success' => false, 'error' => 'Could not return item #' . $idInt . ' - only pending items can be returned.' . ($detail ? ' ' . $detail : '')], 409);
                }
                return $this->jsonResponse(['success' => true, 'message' => 'Item #' . $idInt . ' returned to draft. Nothing published.', 'data' => ['id' => $idInt, 'status' => 'draft']]);
            }
            if ($action === 'delete') {
                if (!$svc->deleteDraft($idInt)) {
                    $detail = $svc->lastError();
                    return $this->jsonResponse(['success' => false, 'error' => 'Could not remove item #' . $idInt . ' - published approvals cannot be deleted here.' . ($detail ? ' ' . $detail : '')], 409);
                }
                return $this->jsonResponse(['success' => true, 'message' => 'Draft #' . $idInt . ' removed. Published approvals are kept as history.', 'data' => ['id' => $idInt, 'status' => 'deleted']]);
            }
            $result = $svc->publish($idInt, $adminId);
            if (!empty($result['success'])) {
                return $this->jsonResponse(['success' => true, 'message' => (string)($result['message'] ?? 'Published'), 'data' => ['id' => $idInt, 'status' => 'published']]);
            }
            $msg = (string)($result['message'] ?? 'Publish failed');
            $detail = $svc->lastError();
            $code = (strpos($msg, 'Publish failed') === 0 || strpos($msg, 'Could not record') === 0) ? 500 : 409;
            return $this->jsonResponse(['success' => false, 'error' => $msg . ($detail ? ' ' . $detail : '')], $code);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::legalApprovalAction error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/legal-approvals/officer
     * Body: any of name/phone/email/designation/address/hours/
     * acknowledgement_sla/resolution_sla. Saved as an ADMIN DRAFT only —
     * never published to the website (mirrors web saveOfficer).
     */
    public function legalApprovalOfficer()
    {
        try {
            if ($this->legalAuthorityDenied()) {
                return $this->jsonResponse(['success' => false, 'error' => 'Only super_admin/admin may edit officer details'], 403);
            }
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $post = [];
            foreach (['name', 'phone', 'email', 'designation', 'address', 'hours', 'acknowledgement_sla', 'resolution_sla'] as $f) {
                if (array_key_exists($f, $input)) {
                    $post[$f] = $input[$f];
                }
            }
            $svc = $this->legalService();
            if (!$svc->saveOfficer($post, $adminId)) {
                $detail = $svc->lastError();
                return $this->jsonResponse(['success' => false, 'error' => 'Could not save Grievance Officer details.' . ($detail ? ' ' . $detail : '')], 500);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Grievance Officer details saved as an admin draft. They are NOT published to the website.']);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::legalApprovalOfficer error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    private function mobileInput(): array
    {
        $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
        return is_array($input) ? $input : $_POST;
    }

    private function mapDepartmentRequest(array $r): array
    {
        return [
            'id' => (int)($r['id'] ?? 0),
            'department_id' => (int)($r['department_id'] ?? 0),
            'department_name' => (string)($r['department_name'] ?? ''),
            'title' => (string)($r['title'] ?? ''),
            'description' => (string)($r['description'] ?? ''),
            'request_type' => (string)($r['request_type'] ?? ''),
            'priority' => (string)($r['priority'] ?? 'medium'),
            'status' => (string)($r['status'] ?? ''),
            'due_date' => $r['due_date'] ?? null,
            'requested_by' => (int)($r['requested_by'] ?? 0),
            'requester_name' => (string)($r['requester_name'] ?? ''),
            'requester_role' => (string)($r['requester_role'] ?? ''),
            'requester_email' => (string)($r['requester_email'] ?? ''),
            'assigned_to' => isset($r['assigned_to']) ? (int)$r['assigned_to'] : null,
            'assignee_name' => (string)($r['assignee_name'] ?? ''),
            'created_at' => $r['created_at'] ?? null,
            'updated_at' => $r['updated_at'] ?? null,
            'resolved_at' => $r['resolved_at'] ?? null,
        ];
    }

    /**
     * Department Requests desk — mirrors web /admin/department-requests
     * dashboard: departments with pending counts + the cross-department
     * pending queue (open + in_progress, newest first).
     * GET /api/v2/mobile/admin/department-requests
     */
    public function departmentRequests()
    {
        try {
            $svc = new \App\Services\DepartmentRequestService();
            $departmentsOut = [];
            $pendingTotal = 0;
            foreach ($svc->getAllDepartmentsWithCounts() as $d) {
                $pendingTotal += (int)($d['pending_count'] ?? 0);
                $departmentsOut[] = [
                    'id' => (int)($d['id'] ?? 0),
                    'code' => (string)($d['code'] ?? ''),
                    'name' => (string)($d['name'] ?? ''),
                    'head_user_id' => isset($d['head_user_id']) ? (int)$d['head_user_id'] : null,
                    'pending_count' => (int)($d['pending_count'] ?? 0),
                ];
            }
            $pendingOut = [];
            foreach ($svc->getAllPending(50) as $r) {
                $pendingOut[] = $this->mapDepartmentRequest($r);
            }
            return $this->jsonResponse(['success' => true, 'data' => ['departments' => $departmentsOut, 'pending' => $pendingOut, 'pending_total' => $pendingTotal]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::departmentRequests error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/department-requests/{id}
     * Detail + comment thread (internal comments flagged, as on web show).
     */
    public function departmentRequestDetail($id)
    {
        try {
            $svc = new \App\Services\DepartmentRequestService();
            $request = $svc->getRequest((int)$id);
            if ($request === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Request not found'], 404);
            }
            $commentsOut = [];
            foreach ($svc->getComments((int)$id) as $c) {
                $commentsOut[] = [
                    'id' => (int)($c['id'] ?? 0),
                    'user_id' => isset($c['user_id']) ? (int)$c['user_id'] : null,
                    'commenter_name' => (string)($c['commenter_name'] ?? ''),
                    'comment' => (string)($c['comment'] ?? ''),
                    'is_internal' => (bool)($c['is_internal'] ?? false),
                    'created_at' => $c['created_at'] ?? null,
                ];
            }
            return $this->jsonResponse(['success' => true, 'data' => ['request' => $this->mapDepartmentRequest($request), 'comments' => $commentsOut]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::departmentRequestDetail error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/department-requests/{id}/status
     * Body: {status, comment?} — status whitelist mirrors the web select
     * and the table enum. Existence is checked first because the service
     * reports success even when its UPDATE touches zero rows.
     */
    public function departmentRequestStatus($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $input = $this->mobileInput();
            $status = (string)($input['status'] ?? '');
            if (!in_array($status, ['open', 'in_progress', 'resolved', 'rejected', 'closed'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid status'], 422);
            }
            $svc = new \App\Services\DepartmentRequestService();
            if ($svc->getRequest((int)$id) === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Request not found'], 404);
            }
            $result = $svc->updateStatus((int)$id, $status, $adminId, (string)($input['comment'] ?? ''));
            if (empty($result['success'])) {
                return $this->jsonResponse(['success' => false, 'error' => (string)($result['error'] ?? 'Failed to update status')], 400);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Status updated successfully', 'data' => ['id' => (int)$id, 'status' => $status]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::departmentRequestStatus error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/department-requests/{id}/assign
     * Body: {user_id} — assignee must exist and be active (web accepts a
     * raw ID blindly; the service then forces status in_progress).
     */
    public function departmentRequestAssign($id)
    {
        try {
            $input = $this->mobileInput();
            $userId = (int)($input['user_id'] ?? 0);
            if ($userId <= 0) {
                return $this->jsonResponse(['success' => false, 'error' => 'user_id zaroori hai'], 422);
            }
            $svc = new \App\Services\DepartmentRequestService();
            if ($svc->getRequest((int)$id) === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Request not found'], 404);
            }
            $tid = (int)$this->tenantId();
            $userWhere = $tid > 1 ? " AND tenant_id = ?" : "";
            $user = $this->db->fetchOne("SELECT id, name, status FROM users WHERE id = ?" . $userWhere, $tid > 1 ? [$userId, $tid] : [$userId]);
            if (!$user || (string)($user['status'] ?? '') !== 'active') {
                return $this->jsonResponse(['success' => false, 'error' => 'Assignee user nahi mila ya active nahi hai'], 422);
            }
            $result = $svc->assign((int)$id, $userId);
            if (empty($result['success'])) {
                return $this->jsonResponse(['success' => false, 'error' => (string)($result['error'] ?? 'Failed to assign request')], 400);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Request assigned successfully', 'data' => ['id' => (int)$id, 'assigned_to' => $userId, 'status' => 'in_progress']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::departmentRequestAssign error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/department-requests/{id}/comment
     * Body: {comment, is_internal?} — empty comment rejected (web form
     * requires it too).
     */
    public function departmentRequestComment($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $input = $this->mobileInput();
            $comment = trim((string)($input['comment'] ?? ''));
            if ($comment === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'Comment zaroori hai'], 422);
            }
            $svc = new \App\Services\DepartmentRequestService();
            if ($svc->getRequest((int)$id) === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Request not found'], 404);
            }
            $isInternal = !empty($input['is_internal']);
            if (!$svc->addComment((int)$id, $adminId, $comment, $isInternal)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Comment save nahi hua'], 500);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Comment added', 'data' => ['id' => (int)$id]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::departmentRequestComment error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/department-requests
     * Body: {department_id, title, description?, priority?} — requester is
     * the token user (name/role read from users, never from the body).
     * due_date is NOT accepted: DepartmentRequestService never persists it.
     */
    public function departmentRequestCreate()
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $input = $this->mobileInput();
            $departmentId = (int)($input['department_id'] ?? 0);
            if ($departmentId <= 0) {
                return $this->jsonResponse(['success' => false, 'error' => 'Department zaroori hai'], 422);
            }
            $title = trim((string)($input['title'] ?? ''));
            if ($title === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'Title zaroori hai'], 422);
            }
            $priority = (string)($input['priority'] ?? 'medium');
            if (!in_array($priority, ['low', 'medium', 'high', 'urgent'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid priority'], 422);
            }
            $tid = (int)$this->tenantId();
            $deptWhere = $tid > 1 ? " AND tenant_id = ?" : "";
            $dept = $this->db->fetchOne("SELECT id FROM departments WHERE id = ? AND status = 'active'" . $deptWhere, $tid > 1 ? [$departmentId, $tid] : [$departmentId]);
            if (!$dept) {
                return $this->jsonResponse(['success' => false, 'error' => 'Department nahi mila ya active nahi hai'], 422);
            }
            $requesterName = '';
            $requesterRole = '';
            if ($adminId > 0) {
                $me = $this->db->fetchOne("SELECT name, role FROM users WHERE id = ?", [$adminId]);
                $requesterName = (string)($me['name'] ?? '');
                $requesterRole = (string)($me['role'] ?? '');
            }
            $svc = new \App\Services\DepartmentRequestService();
            $result = $svc->submitRequest([
                'department_id' => $departmentId,
                'title' => $title,
                'description' => (string)($input['description'] ?? ''),
                'priority' => $priority,
                'requester_id' => $adminId,
                'requester_role' => $requesterRole,
                'requester_name' => $requesterName,
            ]);
            if (empty($result['success'])) {
                return $this->jsonResponse(['success' => false, 'error' => (string)($result['error'] ?? 'Failed to submit request')], 400);
            }
            $requestId = (int)($result['request_id'] ?? 0);
            return $this->jsonResponse(['success' => true, 'message' => 'Request submitted successfully', 'data' => ['id' => $requestId, 'status' => 'open']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::departmentRequestCreate error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    private function mapJobApplication(array $r): array
    {
        $status = !empty($r['status']) ? (string)$r['status'] : 'applied';
        return [
            'id' => (int)($r['id'] ?? 0),
            'application_number' => (string)($r['application_number'] ?? ''),
            'job_id' => isset($r['job_id']) ? (int)$r['job_id'] : null,
            'job_title' => (string)($r['job_title'] ?? ''),
            'candidate_name' => (string)($r['candidate_name'] ?? ''),
            'name' => (string)($r['name'] ?? ''),
            'email' => (string)($r['email'] ?? ''),
            'phone' => (string)($r['phone'] ?? ''),
            'alternate_phone' => (string)($r['alternate_phone'] ?? ''),
            'status' => $status,
            'current_stage' => (string)($r['current_stage'] ?? ''),
            'current_location' => (string)($r['current_location'] ?? ''),
            'preferred_location' => (string)($r['preferred_location'] ?? ''),
            'current_ctc' => isset($r['current_ctc']) ? (float)$r['current_ctc'] : null,
            'expected_ctc' => isset($r['expected_ctc']) ? (float)$r['expected_ctc'] : null,
            'notice_period_days' => isset($r['notice_period_days']) ? (int)$r['notice_period_days'] : null,
            'current_employer' => (string)($r['current_employer'] ?? ''),
            'current_designation' => (string)($r['current_designation'] ?? ''),
            'total_experience_years' => isset($r['total_experience_years']) ? (float)$r['total_experience_years'] : null,
            'relevant_experience_years' => isset($r['relevant_experience_years']) ? (float)$r['relevant_experience_years'] : null,
            'highest_qualification' => (string)($r['highest_qualification'] ?? ''),
            'skills' => (string)($r['skills'] ?? ''),
            'source' => (string)($r['source'] ?? ''),
            'message' => (string)($r['message'] ?? ''),
            'cover_letter' => (string)($r['cover_letter'] ?? ''),
            'screened_by_name' => (string)($r['screened_by_name'] ?? ''),
            'applied_at' => $r['applied_at'] ?? null,
            'created_at' => $r['created_at'] ?? null,
        ];
    }

    /**
     * Job Applications desk — mirrors web Recruitment ATS application
     * surfaces over job_applications via RecruitmentService (the legacy
     * JobsAdminController applications desk reads the same table but its
     * per-job filter is hardcoded empty and its status POST is a no-op;
     * the service here is the real path).
     * GET /api/v2/mobile/admin/job-applications?status=&search=
     */
    public function jobApplications()
    {
        try {
            $status = trim((string)($_GET['status'] ?? ''));
            $search = trim((string)($_GET['search'] ?? ''));
            $svc = new \App\Services\RecruitmentService();
            $filters = [];
            if ($status !== '' && $status !== 'all') {
                $filters['status'] = $status;
            }
            if ($search !== '') {
                $filters['search'] = $search;
            }
            $applicationsOut = [];
            foreach ($svc->getApplications($filters) as $r) {
                $applicationsOut[] = $this->mapJobApplication($r);
            }
            $jobsOut = [];
            foreach ($svc->getJobPostings([]) as $j) {
                $jobsOut[] = [
                    'id' => (int)($j['id'] ?? 0),
                    'title' => (string)($j['title'] ?? ''),
                    'status' => (string)($j['status'] ?? ''),
                    'department' => (string)($j['department'] ?? ''),
                    'applications_count' => (int)($j['applications_count'] ?? 0),
                ];
            }
            $stats = $svc->getStats();
            $statsOut = [
                'total_applications' => (int)($stats['total_applications'] ?? 0),
                'active_interviews' => (int)($stats['active_interviews'] ?? 0),
                'apps_by_status' => is_array($stats['apps_by_status'] ?? null) ? $stats['apps_by_status'] : [],
            ];
            return $this->jsonResponse(['success' => true, 'data' => ['applications' => $applicationsOut, 'jobs' => $jobsOut, 'stats' => $statsOut]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::jobApplications error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/job-applications/{id}
     * Application + job + interviews + latest offer + interviewer roster
     * (same active-manager query as web applicationShow).
     */
    public function jobApplicationDetail($id)
    {
        try {
            $svc = new \App\Services\RecruitmentService();
            $application = $svc->getApplication((int)$id);
            if ($application === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Application not found'], 404);
            }
            $job = !empty($application['job_id']) ? $svc->getJobPosting((int)$application['job_id']) : null;
            $jobOut = null;
            if (is_array($job)) {
                $jobOut = [
                    'id' => (int)($job['id'] ?? 0),
                    'title' => (string)($job['title'] ?? ''),
                    'department' => (string)($job['department'] ?? ''),
                    'status' => (string)($job['status'] ?? ''),
                    'job_code' => (string)($job['job_code'] ?? ''),
                ];
            }
            $interviewsOut = [];
            foreach ($svc->getInterviewsForApplication((int)$id) as $iv) {
                $interviewsOut[] = [
                    'id' => (int)($iv['id'] ?? 0),
                    'round_number' => isset($iv['round_number']) ? (int)$iv['round_number'] : null,
                    'round_type' => (string)($iv['round_type'] ?? ''),
                    'interviewer_id' => isset($iv['interviewer_id']) ? (int)$iv['interviewer_id'] : null,
                    'interviewer_name' => (string)($iv['interviewer_name'] ?? ''),
                    'interview_type' => (string)($iv['interview_type'] ?? ''),
                    'scheduled_at' => $iv['scheduled_at'] ?? null,
                    'duration_minutes' => isset($iv['duration_minutes']) ? (int)$iv['duration_minutes'] : null,
                    'meeting_link' => (string)($iv['meeting_link'] ?? ''),
                    'location' => (string)($iv['location'] ?? ''),
                    'status' => (string)($iv['status'] ?? ''),
                    'rating' => isset($iv['rating']) ? (int)$iv['rating'] : null,
                    'recommendation' => (string)($iv['recommendation'] ?? ''),
                    'feedback' => (string)($iv['feedback'] ?? ''),
                    'feedback_submitted_at' => $iv['feedback_submitted_at'] ?? null,
                ];
            }
            $offer = $svc->getOfferForApplication((int)$id);
            $offerOut = null;
            if (is_array($offer)) {
                $offerOut = [
                    'id' => (int)($offer['id'] ?? 0),
                    'offer_number' => (string)($offer['offer_number'] ?? ''),
                    'candidate_name' => (string)($offer['candidate_name'] ?? ''),
                    'email' => (string)($offer['email'] ?? ''),
                    'job_title' => (string)($offer['job_title'] ?? ''),
                    'department' => (string)($offer['department'] ?? ''),
                    'ctc_annual' => isset($offer['ctc_annual']) ? (float)$offer['ctc_annual'] : null,
                    'ctc_monthly' => isset($offer['ctc_monthly']) ? (float)$offer['ctc_monthly'] : null,
                    'joining_date' => $offer['joining_date'] ?? null,
                    'status' => (string)($offer['status'] ?? ''),
                    'created_at' => $offer['created_at'] ?? null,
                ];
            }
            $interviewersOut = [];
            try {
                $tid = (int)$this->tenantId();
                $rows = $this->db->fetchAll("SELECT id, name FROM users WHERE status = 'active' AND tenant_id = ? AND role IN ('admin','super_admin','manager','director','hr_manager') ORDER BY name", [$tid]);
                foreach ($rows ?: [] as $u) {
                    $interviewersOut[] = ['id' => (int)($u['id'] ?? 0), 'name' => (string)($u['name'] ?? '')];
                }
            } catch (\Throwable $e) {
                error_log('AdminMobileController::jobApplicationDetail interviewers: ' . $e->getMessage());
            }
            return $this->jsonResponse(['success' => true, 'data' => [
                'application' => $this->mapJobApplication($application),
                'job' => $jobOut,
                'interviews' => $interviewsOut,
                'offer' => $offerOut,
                'interviewers' => $interviewersOut,
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::jobApplicationDetail error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/job-applications/{id}/status
     * Body: {status} — whitelist = the web progress-card statuses.
     * Sets status + current_stage together (as createApplication does)
     * via updateApplication; the web view itself has no status form
     * (display only), so this surfaces the service's intended mechanism.
     */
    public function jobApplicationStatus($id)
    {
        try {
            $input = $this->mobileInput();
            $status = (string)($input['status'] ?? '');
            $allowed = ['applied', 'screening', 'shortlisted', 'interview_scheduled', 'interviewed', 'offer_extended', 'offer_accepted', 'hired', 'rejected'];
            if (!in_array($status, $allowed, true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid status'], 422);
            }
            $svc = new \App\Services\RecruitmentService();
            if ($svc->getApplication((int)$id) === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Application not found'], 404);
            }
            $result = $svc->updateApplication((int)$id, ['status' => $status, 'current_stage' => $status]);
            if (empty($result['success'])) {
                return $this->jsonResponse(['success' => false, 'error' => (string)($result['message'] ?? 'Failed to update status')], 400);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Status updated', 'data' => ['id' => (int)$id, 'status' => $status]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::jobApplicationStatus error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/job-applications/{appId}/schedule
     * Body: {round_number, round_type, interviewer_id, interview_type,
     * scheduled_at, duration_minutes?, meeting_link?, location?}
     * Mirrors the web gate: scheduling opens at applied/screening/
     * shortlisted (web header button); other statuses -> 409.
     */
    public function jobApplicationSchedule($appId)
    {
        try {
            $input = $this->mobileInput();
            $svc = new \App\Services\RecruitmentService();
            $application = $svc->getApplication((int)$appId);
            if ($application === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Application not found'], 404);
            }
            $currentStatus = !empty($application['status']) ? (string)$application['status'] : 'applied';
            if (!in_array($currentStatus, ['applied', 'screening', 'shortlisted'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Interview sirf applied/screening/shortlisted applications par schedule hota hai (current: ' . $currentStatus . ')'], 409);
            }
            $roundType = (string)($input['round_type'] ?? '');
            if (!in_array($roundType, ['technical', 'hr', 'managerial', 'other'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid round_type'], 422);
            }
            $interviewType = (string)($input['interview_type'] ?? '');
            if (!in_array($interviewType, ['phone', 'video', 'in-person', 'panel'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid interview_type'], 422);
            }
            $interviewerId = (int)($input['interviewer_id'] ?? 0);
            if ($interviewerId <= 0) {
                return $this->jsonResponse(['success' => false, 'error' => 'interviewer_id zaroori hai'], 422);
            }
            $tid = (int)$this->tenantId();
            $interviewer = $this->db->fetchOne("SELECT id FROM users WHERE id = ? AND status = 'active' AND tenant_id = ? AND role IN ('admin','super_admin','manager','director','hr_manager')", [$interviewerId, $tid]);
            if (!$interviewer) {
                return $this->jsonResponse(['success' => false, 'error' => 'Interviewer valid nahi hai (active manager/admin list se chunein)'], 422);
            }
            $scheduledAt = trim((string)($input['scheduled_at'] ?? ''));
            if ($scheduledAt === '' || strtotime($scheduledAt) === false) {
                return $this->jsonResponse(['success' => false, 'error' => 'scheduled_at sahi datetime me dein (YYYY-MM-DD HH:MM)'], 422);
            }
            $roundNumber = (int)($input['round_number'] ?? 0);
            if ($roundNumber <= 0) {
                return $this->jsonResponse(['success' => false, 'error' => 'round_number zaroori hai'], 422);
            }
            $data = [
                'round_number' => $roundNumber,
                'round_type' => $roundType,
                'interviewer_id' => $interviewerId,
                'interview_type' => $interviewType,
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => isset($input['duration_minutes']) && $input['duration_minutes'] !== '' ? (int)$input['duration_minutes'] : 60,
                'meeting_link' => isset($input['meeting_link']) ? trim((string)$input['meeting_link']) : null,
                'location' => isset($input['location']) ? trim((string)$input['location']) : null,
            ];
            try {
                $result = $svc->scheduleInterview((int)$appId, $data);
            } catch (\InvalidArgumentException $e) {
                return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 422);
            }
            if (empty($result['success'])) {
                return $this->jsonResponse(['success' => false, 'error' => (string)($result['message'] ?? 'Failed to schedule interview')], 400);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Interview scheduled', 'data' => ['id' => (int)($result['id'] ?? 0), 'application_id' => (int)$appId]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::jobApplicationSchedule error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/job-applications/interviews/{id}/feedback
     * Body: {feedback?, rating?, recommendation?} — marks the interview
     * completed with feedback. The web route + service exist but the web
     * view renders the feedback button disabled ("not available yet");
     * mobile surfaces the wired route honestly.
     */
    public function jobInterviewFeedback($id)
    {
        try {
            $input = $this->mobileInput();
            $tid = (int)$this->tenantId();
            $schedule = $this->db->fetchOne("SELECT id, status FROM interview_schedules WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$schedule) {
                return $this->jsonResponse(['success' => false, 'error' => 'Interview not found'], 404);
            }
            $rating = null;
            if (isset($input['rating']) && $input['rating'] !== '') {
                $rating = (int)$input['rating'];
                if ($rating < 1 || $rating > 5) {
                    return $this->jsonResponse(['success' => false, 'error' => 'Rating 1 se 5 ke beech dein'], 422);
                }
            }
            $recommendation = isset($input['recommendation']) ? trim((string)$input['recommendation']) : '';
            if ($recommendation !== '' && !in_array($recommendation, ['strong_hire', 'hire', 'no_hire'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid recommendation'], 422);
            }
            $svc = new \App\Services\RecruitmentService();
            $result = $svc->submitInterviewFeedback((int)$id, [
                'status' => 'completed',
                'feedback' => isset($input['feedback']) ? trim((string)$input['feedback']) : null,
                'rating' => $rating,
                'recommendation' => $recommendation !== '' ? $recommendation : null,
            ]);
            if (empty($result['success'])) {
                return $this->jsonResponse(['success' => false, 'error' => (string)($result['message'] ?? 'Feedback save nahi hua')], 400);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Feedback submitted', 'data' => ['id' => (int)$id, 'status' => 'completed']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::jobInterviewFeedback error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/job-applications/offers
     * Body: {application_id, candidate_name, email, job_title,
     * ctc_annual, ctc_monthly, department?, joining_date?} — creates a
     * DRAFT offer (web gate: Create Offer button shows at 'interviewed').
     */
    public function jobOfferCreate()
    {
        try {
            $input = $this->mobileInput();
            $applicationId = (int)($input['application_id'] ?? 0);
            $svc = new \App\Services\RecruitmentService();
            $application = $applicationId > 0 ? $svc->getApplication($applicationId) : null;
            if ($application === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Application not found'], 404);
            }
            $currentStatus = !empty($application['status']) ? (string)$application['status'] : 'applied';
            if ($currentStatus !== 'interviewed') {
                return $this->jsonResponse(['success' => false, 'error' => 'Offer sirf interviewed application par banta hai (current: ' . $currentStatus . ')'], 409);
            }
            foreach (['candidate_name', 'email', 'job_title'] as $f) {
                if (trim((string)($input[$f] ?? '')) === '') {
                    return $this->jsonResponse(['success' => false, 'error' => $f . ' zaroori hai'], 422);
                }
            }
            foreach (['ctc_annual', 'ctc_monthly'] as $f) {
                if (!isset($input[$f]) || !is_numeric($input[$f]) || (float)$input[$f] < 0) {
                    return $this->jsonResponse(['success' => false, 'error' => $f . ' sahi number me dein'], 422);
                }
            }
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $data = [
                'application_id' => $applicationId,
                'candidate_name' => trim((string)$input['candidate_name']),
                'email' => trim((string)$input['email']),
                'job_title' => trim((string)$input['job_title']),
                'department' => isset($input['department']) ? trim((string)$input['department']) : null,
                'joining_date' => isset($input['joining_date']) && trim((string)$input['joining_date']) !== '' ? trim((string)$input['joining_date']) : null,
                'ctc_annual' => (float)$input['ctc_annual'],
                'ctc_monthly' => (float)$input['ctc_monthly'],
                'created_by' => $adminId,
            ];
            try {
                $result = $svc->createOffer($data);
            } catch (\InvalidArgumentException $e) {
                return $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 422);
            }
            if (empty($result['success'])) {
                return $this->jsonResponse(['success' => false, 'error' => (string)($result['message'] ?? 'Failed to create offer')], 400);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Offer created (draft)', 'data' => ['id' => (int)($result['id'] ?? 0), 'offer_number' => (string)($result['offer_number'] ?? ''), 'status' => 'draft']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::jobOfferCreate error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/job-applications/offers/{id}/send|accept
     * Pure DB status flips in the service (no external send exists).
     * State-guarded: send only from draft, accept only from sent.
     */
    public function jobOfferSend($id)
    {
        return $this->jobOfferTransition($id, 'send');
    }

    public function jobOfferAccept($id)
    {
        return $this->jobOfferTransition($id, 'accept');
    }

    private function jobOfferTransition($id, string $which)
    {
        try {
            $tid = (int)$this->tenantId();
            $offer = $this->db->fetchOne("SELECT id, status FROM offer_letters WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$offer) {
                return $this->jsonResponse(['success' => false, 'error' => 'Offer not found'], 404);
            }
            $status = (string)($offer['status'] ?? '');
            $svc = new \App\Services\RecruitmentService();
            if ($which === 'send') {
                if ($status !== 'draft') {
                    return $this->jsonResponse(['success' => false, 'error' => 'Offer sirf draft se send hota hai (current: ' . $status . ')'], 409);
                }
                $result = $svc->sendOffer((int)$id);
                if (empty($result['success'])) {
                    return $this->jsonResponse(['success' => false, 'error' => (string)($result['message'] ?? 'Failed to send offer')], 400);
                }
                return $this->jsonResponse(['success' => true, 'message' => 'Offer sent', 'data' => ['id' => (int)$id, 'status' => 'sent']]);
            }
            if ($status !== 'sent') {
                return $this->jsonResponse(['success' => false, 'error' => 'Offer sirf sent ke baad accept hota hai (current: ' . $status . ')'], 409);
            }
            $result = $svc->acceptOffer((int)$id);
            if (empty($result['success'])) {
                return $this->jsonResponse(['success' => false, 'error' => (string)($result['message'] ?? 'Failed to accept offer')], 400);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Offer accepted', 'data' => ['id' => (int)$id, 'status' => 'accepted']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::jobOfferTransition error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    private function disbursementActor(): array
    {
        $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
        $role = '';
        if ($adminId > 0) {
            try {
                $row = $this->db->fetchOne("SELECT role FROM users WHERE id = ?", [$adminId]);
                $role = (string)($row['role'] ?? '');
            } catch (\Throwable $e) {
                $role = '';
            }
        }
        $tid = (int)$this->tenantId();
        return [$adminId, $role, $tid > 0 ? $tid : 1];
    }

    private function disbursementFail(array $result, string $fallback)
    {
        $err = (string)($result['error'] ?? $fallback);
        if (stripos($err, 'not found') !== false) {
            $code = 404;
        } elseif (stripos($err, 'Role not allowed') !== false) {
            $code = 403;
        } else {
            $code = 409;
        }
        return $this->jsonResponse(['success' => false, 'error' => $err], $code);
    }

    /**
     * Disbursement Queue desk — mirrors web /admin/disbursement/queue:
     * dual-approval contractor disbursements. The bank payment itself
     * happens outside this system; release only records the UTR and
     * marks the linked bill paid (DisbursementService transaction).
     * GET /api/v2/mobile/admin/disbursements
     */
    public function disbursements()
    {
        try {
            $tid = (int)$this->tenantId();
            $tid = $tid > 0 ? $tid : 1;
            $tidSql = $tid > 1 ? ' AND d.tenant_id = ?' : '';
            $tidParams = $tid > 1 ? [$tid] : [];
            $rows = $this->db->fetchAll(
                "SELECT d.id, d.disbursement_ref, d.status, d.threshold_band, d.required_checker2, d.is_band_c,
                        d.gross_amount, d.retention_amount, d.tds_amount, d.net_payable_amount,
                        d.payee_name, d.stage, d.progress_pct_snapshot, d.colony_id, d.plot_id,
                        d.work_order_id, d.contractor_bill_id, d.construction_progress_id,
                        d.requested_by, d.requested_at, d.verified_by, d.verified_at,
                        d.checker1_by, d.checker1_at, d.checker2_by, d.checker2_at,
                        d.final_by, d.final_at, d.return_reason, d.rejection_reason,
                        d.evidence_photo_path, d.geo_distance_m,
                        c.name AS colony_name, cb.bill_number
                 FROM disbursement_requests d
                 LEFT JOIN colonies c ON c.id = d.colony_id
                 LEFT JOIN contractor_bills cb ON cb.id = d.contractor_bill_id
                 WHERE 1 = 1{$tidSql}
                 ORDER BY d.created_at DESC, d.id DESC
                 LIMIT 100",
                $tidParams
            ) ?: [];
            $transitionsById = [];
            if ($rows !== []) {
                $ids = array_map(static fn ($r) => (int)$r['id'], $rows);
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $tRows = $this->db->fetchAll(
                    "SELECT id, disbursement_id, from_status, to_status, action, actor_id, actor_role, note, created_at
                     FROM disbursement_transitions
                     WHERE disbursement_id IN ({$placeholders})
                     ORDER BY created_at ASC, id ASC",
                    $ids
                ) ?: [];
                foreach ($tRows as $t) {
                    $transitionsById[(string)(int)$t['disbursement_id']][] = [
                        'id' => (int)($t['id'] ?? 0),
                        'from_status' => $t['from_status'] ?? null,
                        'to_status' => (string)($t['to_status'] ?? ''),
                        'action' => (string)($t['action'] ?? ''),
                        'actor_id' => (int)($t['actor_id'] ?? 0),
                        'actor_role' => (string)($t['actor_role'] ?? ''),
                        'note' => (string)($t['note'] ?? ''),
                        'created_at' => $t['created_at'] ?? null,
                    ];
                }
            }
            $bTidSql = $tid > 1 ? ' AND cb.tenant_id = ?' : '';
            $bRows = $this->db->fetchAll(
                "SELECT cb.id, cb.bill_number, cb.gross_amount, cb.net_payable_amount, cb.status,
                        cwo.order_number, cwo.contractor_name, cwo.colony_id,
                        col.name AS colony_name
                 FROM contractor_bills cb
                 JOIN construction_work_orders cwo ON cwo.id = cb.work_order_id
                 LEFT JOIN colonies col ON col.id = cwo.colony_id
                 WHERE cb.status = 'approved'{$bTidSql}
                 ORDER BY cb.bill_date DESC, cb.id DESC
                 LIMIT 100",
                $tid > 1 ? [$tid] : []
            ) ?: [];
            $pTidSql = $tid > 1 ? ' AND cp.tenant_id = ?' : '';
            $pRows = $this->db->fetchAll(
                "SELECT cp.id, cp.colony_id, cp.plot_id, cp.stage, cp.progress_pct, cp.photo_path,
                        col.name AS colony_name
                 FROM construction_progress cp
                 LEFT JOIN colonies col ON col.id = cp.colony_id
                 WHERE cp.photo_path IS NOT NULL AND cp.photo_path <> ''{$pTidSql}
                 ORDER BY cp.created_at DESC, cp.id DESC
                 LIMIT 100",
                $tid > 1 ? [$tid] : []
            ) ?: [];

            $requestsOut = [];
            foreach ($rows as $r) {
                $requestsOut[] = [
                    'id' => (int)($r['id'] ?? 0),
                    'disbursement_ref' => (string)($r['disbursement_ref'] ?? ''),
                    'status' => (string)($r['status'] ?? ''),
                    'threshold_band' => (string)($r['threshold_band'] ?? ''),
                    'required_checker2' => (bool)($r['required_checker2'] ?? false),
                    'is_band_c' => (bool)($r['is_band_c'] ?? false),
                    'gross_amount' => (float)($r['gross_amount'] ?? 0),
                    'retention_amount' => (float)($r['retention_amount'] ?? 0),
                    'tds_amount' => (float)($r['tds_amount'] ?? 0),
                    'net_payable_amount' => (float)($r['net_payable_amount'] ?? 0),
                    'payee_name' => (string)($r['payee_name'] ?? ''),
                    'stage' => (string)($r['stage'] ?? ''),
                    'progress_pct_snapshot' => isset($r['progress_pct_snapshot']) ? (float)$r['progress_pct_snapshot'] : null,
                    'colony_id' => (int)($r['colony_id'] ?? 0),
                    'colony_name' => (string)($r['colony_name'] ?? ''),
                    'plot_id' => isset($r['plot_id']) ? (int)$r['plot_id'] : null,
                    'work_order_id' => isset($r['work_order_id']) ? (int)$r['work_order_id'] : null,
                    'contractor_bill_id' => isset($r['contractor_bill_id']) ? (int)$r['contractor_bill_id'] : null,
                    'bill_number' => (string)($r['bill_number'] ?? ''),
                    'construction_progress_id' => isset($r['construction_progress_id']) ? (int)$r['construction_progress_id'] : null,
                    'requested_by' => (int)($r['requested_by'] ?? 0),
                    'requested_at' => $r['requested_at'] ?? null,
                    'verified_by' => isset($r['verified_by']) ? (int)$r['verified_by'] : null,
                    'verified_at' => $r['verified_at'] ?? null,
                    'checker1_by' => isset($r['checker1_by']) ? (int)$r['checker1_by'] : null,
                    'checker1_at' => $r['checker1_at'] ?? null,
                    'checker2_by' => isset($r['checker2_by']) ? (int)$r['checker2_by'] : null,
                    'checker2_at' => $r['checker2_at'] ?? null,
                    'final_by' => isset($r['final_by']) ? (int)$r['final_by'] : null,
                    'final_at' => $r['final_at'] ?? null,
                    'return_reason' => (string)($r['return_reason'] ?? ''),
                    'rejection_reason' => (string)($r['rejection_reason'] ?? ''),
                    'evidence_photo_path' => (string)($r['evidence_photo_path'] ?? ''),
                    'geo_distance_m' => isset($r['geo_distance_m']) ? (float)$r['geo_distance_m'] : null,
                ];
            }
            $billsOut = [];
            foreach ($bRows as $b) {
                $billsOut[] = [
                    'id' => (int)($b['id'] ?? 0),
                    'bill_number' => (string)($b['bill_number'] ?? ''),
                    'gross_amount' => (float)($b['gross_amount'] ?? 0),
                    'net_payable_amount' => (float)($b['net_payable_amount'] ?? 0),
                    'status' => (string)($b['status'] ?? ''),
                    'order_number' => (string)($b['order_number'] ?? ''),
                    'contractor_name' => (string)($b['contractor_name'] ?? ''),
                    'colony_id' => (int)($b['colony_id'] ?? 0),
                    'colony_name' => (string)($b['colony_name'] ?? ''),
                ];
            }
            $progressOut = [];
            foreach ($pRows as $p) {
                $progressOut[] = [
                    'id' => (int)($p['id'] ?? 0),
                    'colony_id' => (int)($p['colony_id'] ?? 0),
                    'colony_name' => (string)($p['colony_name'] ?? ''),
                    'plot_id' => isset($p['plot_id']) ? (int)$p['plot_id'] : null,
                    'stage' => (string)($p['stage'] ?? ''),
                    'progress_pct' => isset($p['progress_pct']) ? (float)$p['progress_pct'] : null,
                    'photo_path' => (string)($p['photo_path'] ?? ''),
                ];
            }
            return $this->jsonResponse(['success' => true, 'data' => [
                'requests' => $requestsOut,
                'transitions_by_id' => $transitionsById,
                'approved_bills' => $billsOut,
                'photo_progress' => $progressOut,
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::disbursements error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/disbursements/submit
     * Body: {contractor_bill_id, construction_progress_id} — maker is the
     * token user; role gates live in DisbursementService.
     */
    public function disbursementSubmit()
    {
        try {
            [$actorId, $actorRole, $tid] = $this->disbursementActor();
            if ($actorId <= 0) {
                return $this->jsonResponse(['success' => false, 'error' => 'Could not determine the acting user.'], 401);
            }
            $input = $this->mobileInput();
            $billId = (int)($input['contractor_bill_id'] ?? 0);
            $progressId = (int)($input['construction_progress_id'] ?? 0);
            if ($billId <= 0 || $progressId <= 0) {
                return $this->jsonResponse(['success' => false, 'error' => 'contractor_bill_id aur construction_progress_id zaroori hain'], 422);
            }
            $result = (new \App\Services\DisbursementService($this->db))->submit($billId, $progressId, $actorId, $actorRole, $tid);
            if (empty($result['success'])) {
                return $this->disbursementFail($result, 'Submission failed.');
            }
            $reused = !empty($result['reused']);
            $message = $reused
                ? 'Request #' . (int)($result['id'] ?? 0) . ' already exists (status: ' . (string)($result['status'] ?? '?') . ').'
                : 'Disbursement request submitted for verification.';
            return $this->jsonResponse(['success' => true, 'message' => $message, 'data' => ['id' => (int)($result['id'] ?? 0), 'status' => (string)($result['status'] ?? 'submitted'), 'reused' => $reused]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::disbursementSubmit error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/disbursements/{id}/verify
     * Body: {geo_lat?, geo_lng?, geo_accuracy_m?, geo_note?} — Band A needs
     * no geo; B/C rules are service-enforced.
     */
    public function disbursementVerify($id)
    {
        try {
            [$actorId, $actorRole, $tid] = $this->disbursementActor();
            if ($actorId <= 0) {
                return $this->jsonResponse(['success' => false, 'error' => 'Could not determine the acting user.'], 401);
            }
            $input = $this->mobileInput();
            $geoLat = isset($input['geo_lat']) && is_numeric($input['geo_lat']) ? (float)$input['geo_lat'] : null;
            $geoLng = isset($input['geo_lng']) && is_numeric($input['geo_lng']) ? (float)$input['geo_lng'] : null;
            $geoAcc = isset($input['geo_accuracy_m']) && is_numeric($input['geo_accuracy_m']) ? (float)$input['geo_accuracy_m'] : null;
            $result = (new \App\Services\DisbursementService($this->db))->verify(
                (int)$id, $actorId, $actorRole, $tid, $geoLat, $geoLng, $geoAcc,
                trim((string)($input['geo_note'] ?? ''))
            );
            if (empty($result['success'])) {
                return $this->disbursementFail($result, 'Verification failed.');
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Request verified and sent to checker-1.', 'data' => ['id' => (int)$id, 'status' => (string)($result['status'] ?? 'pending_checker1')]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::disbursementVerify error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/disbursements/{id}/approve
     * Body: {note?} — checker stage is decided by current status + band
     * inside the service (segregation included).
     */
    public function disbursementApprove($id)
    {
        try {
            [$actorId, $actorRole, $tid] = $this->disbursementActor();
            if ($actorId <= 0) {
                return $this->jsonResponse(['success' => false, 'error' => 'Could not determine the acting user.'], 401);
            }
            $input = $this->mobileInput();
            $result = (new \App\Services\DisbursementService($this->db))->approve(
                (int)$id, $actorId, $actorRole, $tid, trim((string)($input['note'] ?? ''))
            );
            if (empty($result['success'])) {
                return $this->disbursementFail($result, 'Approval failed.');
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Approval recorded.', 'data' => ['id' => (int)$id, 'status' => (string)($result['status'] ?? '')]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::disbursementApprove error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/disbursements/{id}/decide
     * Body: {decision: return|reject, note} — note is required (service
     * enforces too; pre-checked here for a clean 422).
     */
    public function disbursementDecide($id)
    {
        try {
            [$actorId, $actorRole, $tid] = $this->disbursementActor();
            if ($actorId <= 0) {
                return $this->jsonResponse(['success' => false, 'error' => 'Could not determine the acting user.'], 401);
            }
            $input = $this->mobileInput();
            $decision = (string)($input['decision'] ?? '');
            if (!in_array($decision, ['return', 'reject'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid decision'], 422);
            }
            $note = trim((string)($input['note'] ?? ''));
            if ($note === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'Return/reject ke liye note zaroori hai'], 422);
            }
            $result = (new \App\Services\DisbursementService($this->db))->decide((int)$id, $actorId, $actorRole, $tid, $decision, $note);
            if (empty($result['success'])) {
                return $this->disbursementFail($result, 'Decision failed.');
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Decision recorded.', 'data' => ['id' => (int)$id, 'status' => (string)($result['status'] ?? '')]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::disbursementDecide error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/disbursements/{id}/release
     * Body: {utr_ref | utr} — records the bank release (UTR) in one
     * transaction and marks the linked bill paid. No money moves inside
     * this system; the bank payment itself happens outside.
     */
    public function disbursementRelease($id)
    {
        try {
            [$actorId, $actorRole, $tid] = $this->disbursementActor();
            if ($actorId <= 0) {
                return $this->jsonResponse(['success' => false, 'error' => 'Could not determine the acting user.'], 401);
            }
            $input = $this->mobileInput();
            $utr = trim((string)($input['utr_ref'] ?? $input['utr'] ?? ''));
            if ($utr === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'Bank UTR/reference zaroori hai'], 422);
            }
            $result = (new \App\Services\DisbursementService($this->db))->release((int)$id, $actorId, $actorRole, $tid, $utr);
            if (empty($result['success'])) {
                return $this->disbursementFail($result, 'Release failed. Please retry; if it persists, contact the finance desk.');
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Bank release recorded (UTR). The linked bill is now marked paid.', 'data' => ['id' => (int)$id, 'status' => 'released']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::disbursementRelease error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Leave Management desk — mirrors web /admin/hr/leaves
     * (HRController::leaves): employee leave applications with status
     * filter + approve/reject. Note vs web: the list here is tenant-
     * scoped (web's list query has no tenant clause; its UPDATEs do).
     * GET /api/v2/mobile/admin/leave-requests?status=
     */
    public function leaveRequests()
    {
        try {
            $tid = (int)$this->tenantId();
            $status = trim((string)($_GET['status'] ?? ''));
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = 25;
            $offset = ($page - 1) * $perPage;
            $where = "WHERE el.tenant_id = ?";
            $params = [$tid];
            if ($status !== '') {
                $where .= " AND el.status = ?";
                $params[] = $status;
            }
            $total = (int)($this->db->fetch("SELECT COUNT(*) as c FROM employee_leaves el $where", $params)['c'] ?? 0);
            $leaves = $this->db->fetchAll(
                "SELECT el.*, lt.name as leave_type_name, u.name as employee_name
                 FROM employee_leaves el
                 LEFT JOIN leave_types lt ON el.leave_type_id = lt.id
                 JOIN employees e ON el.employee_id = e.id
                 JOIN users u ON e.user_id = u.id
                 $where ORDER BY el.created_at DESC LIMIT $perPage OFFSET $offset",
                $params
            ) ?: [];
            $out = [];
            foreach ($leaves as $l) {
                $out[] = [
                    'id' => (int)($l['id'] ?? 0),
                    'employee_id' => isset($l['employee_id']) ? (int)$l['employee_id'] : null,
                    'employee_name' => (string)($l['employee_name'] ?? ''),
                    'leave_type_name' => (string)($l['leave_type_name'] ?? ($l['leave_type'] ?? '')),
                    'start_date' => $l['start_date'] ?? null,
                    'end_date' => $l['end_date'] ?? null,
                    'total_days' => (int)($l['total_days'] ?? 0),
                    'reason' => (string)($l['reason'] ?? ''),
                    'work_coverage' => (string)($l['work_coverage'] ?? ''),
                    'attachment_path' => (string)($l['attachment_path'] ?? ($l['attachment'] ?? '')),
                    'status' => (string)($l['status'] ?? 'pending'),
                    'approved_by' => isset($l['approved_by']) ? (int)$l['approved_by'] : null,
                    'approved_at' => $l['approved_at'] ?? null,
                    'approved_notes' => (string)($l['approved_notes'] ?? ''),
                    'rejection_reason' => (string)($l['rejection_reason'] ?? ''),
                    'created_at' => $l['created_at'] ?? null,
                ];
            }
            $byStatus = [];
            foreach ($this->db->fetchAll(
                "SELECT el.status, COUNT(*) c FROM employee_leaves el
                 JOIN employees e ON el.employee_id = e.id
                 JOIN users u ON e.user_id = u.id
                 WHERE el.tenant_id = ? GROUP BY el.status", [$tid]) ?: [] as $s) {
                $byStatus[(string)$s['status']] = (int)$s['c'];
            }
            return $this->jsonResponse(['success' => true, 'data' => ['leaves' => $out, 'by_status' => $byStatus, 'total' => $total, 'page' => $page, 'pages' => max(1, (int)ceil($total / $perPage))]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::leaveRequests error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/leave-requests/{id}/approve
     * Body: {notes?} — mirrors web approveLeave (status approved,
     * approved_by/at; web has no state guard, mobile adds an existence
     * check -> 404 because the web silently succeeds on a missing id).
     */
    public function leaveApprove($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $tid = (int)$this->tenantId();
            $leave = $this->db->fetchOne("SELECT id FROM employee_leaves WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$leave) {
                return $this->jsonResponse(['success' => false, 'error' => 'Leave not found'], 404);
            }
            $input = $this->mobileInput();
            $notes = trim((string)($input['notes'] ?? ''));
            $this->db->execute(
                "UPDATE employee_leaves SET status='approved', approved_by=?, approved_at=NOW(), approved_notes=? WHERE id=? AND tenant_id=?",
                [$adminId, $notes !== '' ? $notes : null, (int)$id, $tid]
            );
            return $this->jsonResponse(['success' => true, 'message' => 'Leave approved', 'data' => ['id' => (int)$id, 'status' => 'approved']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::leaveApprove error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/leave-requests/{id}/reject
     * Body: {reason} — the web form sends rejection_reason but does not
     * require it; mobile requires one (KYC-desk precedent), stored in
     * the same column the web writes.
     */
    public function leaveReject($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $tid = (int)$this->tenantId();
            $leave = $this->db->fetchOne("SELECT id FROM employee_leaves WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$leave) {
                return $this->jsonResponse(['success' => false, 'error' => 'Leave not found'], 404);
            }
            $input = $this->mobileInput();
            $reason = trim((string)($input['reason'] ?? ''));
            if ($reason === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'Rejection reason zaroori hai'], 422);
            }
            $this->db->execute(
                "UPDATE employee_leaves SET status='rejected', rejection_reason=?, approved_by=?, approved_at=NOW() WHERE id=? AND tenant_id=?",
                [$reason, $adminId, (int)$id, $tid]
            );
            return $this->jsonResponse(['success' => true, 'message' => 'Leave rejected', 'data' => ['id' => (int)$id, 'status' => 'rejected']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::leaveReject error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Support Tickets admin desk — mirrors web /admin/support-tickets over
     * SupportTicketService (list with search/status/priority filters +
     * detail with reply thread). Web desk's broken pieces are deliberately
     * NOT mirrored (create overflows ticket_number, update writes missing
     * columns, unassign TypeErrors) — see devlog #86.
     * GET /api/v2/mobile/admin/support-tickets?search=&status=&priority=&page=
     */
    public function supportTickets()
    {
        try {
            $svc = new \App\Services\SupportTicketService();
            $status = trim((string)($_GET['status'] ?? ''));
            $priority = trim((string)($_GET['priority'] ?? ''));
            $search = trim((string)($_GET['search'] ?? ''));
            $page = max(1, (int)($_GET['page'] ?? 1));
            $result = $svc->getTickets(
                null,
                $status !== '' ? $status : null,
                null,
                $priority !== '' ? $priority : null,
                $search !== '' ? $search : null,
                $page,
                20
            );
            $ticketsOut = [];
            foreach (($result['tickets'] ?? []) as $t) {
                $ticketsOut[] = [
                    'id' => (int)($t['id'] ?? 0),
                    'ticket_number' => (string)($t['ticket_number'] ?? ''),
                    'subject' => (string)($t['subject'] ?? ''),
                    'status' => (string)($t['status'] ?? ''),
                    'priority' => (string)($t['priority'] ?? ''),
                    'category' => (string)($t['category'] ?? ''),
                    'customer_name' => (string)($t['customer_name'] ?? ''),
                    'customer_email' => (string)($t['customer_email'] ?? ''),
                    'assigned_name' => (string)($t['assigned_name'] ?? ''),
                    'reply_count' => (int)($t['reply_count'] ?? 0),
                    'sla_deadline' => $t['sla_deadline'] ?? null,
                    'created_at' => $t['created_at'] ?? null,
                    'last_reply_at' => $t['last_reply_at'] ?? null,
                ];
            }
            $statsOut = ['total' => 0, 'open' => 0, 'in_progress' => 0, 'waiting_customer' => 0, 'resolved' => 0, 'closed' => 0];
            foreach (($svc->getStats() ?: []) as $k => $v) {
                $statsOut[(string)$k] = is_array($v) ? $v : (int)$v;
            }
            return $this->jsonResponse(['success' => true, 'data' => [
                'tickets' => $ticketsOut,
                'stats' => $statsOut,
                'total' => (int)($result['total'] ?? 0),
                'page' => (int)($result['page'] ?? $page),
                'total_pages' => (int)($result['total_pages'] ?? 1),
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::supportTickets error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/support-tickets/{id}
     * Ticket + customer + assignee + reply thread + assignable staff.
     */
    public function supportTicketDetail($id)
    {
        try {
            $svc = new \App\Services\SupportTicketService();
            $ticket = $svc->getTicket((int)$id);
            if ($ticket === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Ticket not found'], 404);
            }
            $repliesOut = [];
            foreach (($ticket['replies'] ?? []) as $r) {
                $repliesOut[] = [
                    'id' => (int)($r['id'] ?? 0),
                    'user_id' => isset($r['user_id']) ? (int)$r['user_id'] : null,
                    'user_name' => (string)($r['user_name'] ?? ''),
                    'user_role' => (string)($r['user_role'] ?? ''),
                    'message' => (string)($r['message'] ?? ''),
                    'is_admin' => (bool)($r['is_admin'] ?? false),
                    'created_at' => $r['created_at'] ?? null,
                ];
            }
            $tid = (int)$this->tenantId();
            $staff = $this->db->fetchAll(
                "SELECT id, name, role FROM users WHERE tenant_id = ? AND status = 'active' AND role IN ('super_admin','admin','employee','associate','agent') ORDER BY name",
                [$tid]
            ) ?: [];
            $staffOut = [];
            foreach ($staff as $s) {
                $staffOut[] = ['id' => (int)$s['id'], 'name' => (string)($s['name'] ?? ''), 'role' => (string)($s['role'] ?? '')];
            }
            $ticketOut = [
                'id' => (int)($ticket['id'] ?? 0),
                'ticket_number' => (string)($ticket['ticket_number'] ?? ''),
                'subject' => (string)($ticket['subject'] ?? ''),
                'message' => (string)($ticket['message'] ?? ''),
                'category' => (string)($ticket['category'] ?? ''),
                'status' => (string)($ticket['status'] ?? ''),
                'priority' => (string)($ticket['priority'] ?? ''),
                'customer_name' => (string)($ticket['customer_name'] ?? ''),
                'customer_email' => (string)($ticket['customer_email'] ?? ''),
                'customer_phone' => (string)($ticket['customer_phone'] ?? ''),
                'assigned_to' => isset($ticket['assigned_to']) ? (int)$ticket['assigned_to'] : null,
                'assigned_name' => (string)($ticket['assigned_name'] ?? ''),
                'reply_count' => (int)($ticket['reply_count'] ?? 0),
                'sla_deadline' => $ticket['sla_deadline'] ?? null,
                'satisfaction_rating' => isset($ticket['satisfaction_rating']) ? (int)$ticket['satisfaction_rating'] : null,
                'created_at' => $ticket['created_at'] ?? null,
                'resolved_at' => $ticket['resolved_at'] ?? null,
                'last_reply_at' => $ticket['last_reply_at'] ?? null,
            ];
            return $this->jsonResponse(['success' => true, 'data' => ['ticket' => $ticketOut, 'replies' => $repliesOut, 'staff' => $staffOut]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::supportTicketDetail error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/support-tickets/{id}/reply
     * Body: {message} — staff reply (is_admin=1); the service flips the
     * ticket to waiting_customer unless resolved/closed.
     */
    public function supportTicketReply($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $input = $this->mobileInput();
            $message = trim((string)($input['message'] ?? ''));
            if ($message === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'Message zaroori hai'], 422);
            }
            $svc = new \App\Services\SupportTicketService();
            if ($svc->getTicket((int)$id) === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Ticket not found'], 404);
            }
            $reply = $svc->addReply((int)$id, $adminId, $message, true);
            if (empty($reply)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Reply save nahi hui'], 500);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Reply sent', 'data' => ['id' => (int)($reply['id'] ?? 0), 'ticket_id' => (int)$id]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::supportTicketReply error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/support-tickets/{id}/assign
     * Body: {assigned_to} (null/empty = unassign). Web's unassign path
     * TypeErrors into a generic failure; mobile unassigns with a direct
     * tenant-scoped UPDATE (documented fix, devlog #86).
     */
    public function supportTicketAssign($id)
    {
        try {
            $tid = (int)$this->tenantId();
            $ticket = $this->db->fetchOne("SELECT id FROM support_tickets WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$ticket) {
                return $this->jsonResponse(['success' => false, 'error' => 'Ticket not found'], 404);
            }
            $input = $this->mobileInput();
            $assignedTo = $input['assigned_to'] ?? null;
            $assignedId = ($assignedTo === null || $assignedTo === '' || (int)$assignedTo === 0) ? null : (int)$assignedTo;
            $svc = new \App\Services\SupportTicketService();
            if ($assignedId === null) {
                $this->db->execute("UPDATE support_tickets SET assigned_to = NULL WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
                return $this->jsonResponse(['success' => true, 'message' => 'Ticket unassigned', 'data' => ['id' => (int)$id, 'assigned_to' => null]]);
            }
            $staff = $this->db->fetchOne(
                "SELECT id FROM users WHERE id = ? AND tenant_id = ? AND status = 'active' AND role IN ('super_admin','admin','employee','associate','agent')",
                [$assignedId, $tid]
            );
            if (!$staff) {
                return $this->jsonResponse(['success' => false, 'error' => 'Assignee valid staff nahi hai'], 422);
            }
            if (!$svc->assignTicket((int)$id, $assignedId)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Assign nahi hua'], 500);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Ticket assigned', 'data' => ['id' => (int)$id, 'assigned_to' => $assignedId]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::supportTicketAssign error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/support-tickets/{id}/status
     * Body: {status} ∈ open,in_progress,waiting_customer,resolved,closed
     * (table enum; resolved stamps resolved_at via the service).
     */
    public function supportTicketStatus($id)
    {
        try {
            $input = $this->mobileInput();
            $status = (string)($input['status'] ?? '');
            if (!in_array($status, ['open', 'in_progress', 'waiting_customer', 'resolved', 'closed'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid status'], 422);
            }
            $svc = new \App\Services\SupportTicketService();
            if ($svc->getTicket((int)$id) === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Ticket not found'], 404);
            }
            if (!$svc->updateStatus((int)$id, $status)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Status update nahi hua'], 500);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Status updated', 'data' => ['id' => (int)$id, 'status' => $status]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::supportTicketStatus error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Expense Reimbursement desk — mirrors web /admin/expense-reimbursement
     * over ExpenseReimbursementService (multi-level approval workflow).
     * GET /api/v2/mobile/admin/expense-claims?status=&search=
     */
    public function expenseClaims()
    {
        try {
            $svc = new \App\Services\ExpenseReimbursementService();
            $filters = [];
            $status = trim((string)($_GET['status'] ?? ''));
            $search = trim((string)($_GET['search'] ?? ''));
            if ($status !== '') {
                $filters['status'] = $status;
            }
            if ($search !== '') {
                $filters['search'] = $search;
            }
            $page = max(1, (int)($_GET['page'] ?? 1));
            $claims = $svc->getClaims($filters, 25, ($page - 1) * 25);
            $claimsOut = [];
            foreach ($claims as $c) {
                $claimsOut[] = [
                    'id' => (int)($c['id'] ?? 0),
                    'claim_number' => (string)($c['claim_number'] ?? ''),
                    'employee_id' => (int)($c['employee_id'] ?? 0),
                    'employee_name' => (string)($c['employee_name'] ?? ''),
                    'employee_email' => (string)($c['employee_email'] ?? ''),
                    'category_name' => (string)($c['category_name'] ?? ''),
                    'total_amount' => (float)($c['total_amount'] ?? 0),
                    'gst_amount' => (float)($c['gst_amount'] ?? 0),
                    'claim_date' => $c['claim_date'] ?? null,
                    'description' => (string)($c['description'] ?? ''),
                    'status' => (string)($c['status'] ?? ''),
                    'payment_ref' => (string)($c['payment_ref'] ?? ''),
                    'created_at' => $c['created_at'] ?? null,
                ];
            }
            $stats = $svc->getStats();
            return $this->jsonResponse(['success' => true, 'data' => [
                'claims' => $claimsOut,
                'stats' => [
                    'total' => (int)($stats['total'] ?? 0),
                    'by_status' => is_array($stats['by_status'] ?? null) ? $stats['by_status'] : [],
                    'total_approved_amount' => (float)($stats['total_approved_amount'] ?? 0),
                ],
                'page' => $page,
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::expenseClaims error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/expense-claims/{id}
     * Claim + line items + approval workflow levels.
     */
    public function expenseClaimDetail($id)
    {
        try {
            $svc = new \App\Services\ExpenseReimbursementService();
            $claim = $svc->getClaim((int)$id);
            if ($claim === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Claim not found'], 404);
            }
            $itemsOut = [];
            foreach (($claim['items'] ?? []) as $it) {
                $itemsOut[] = [
                    'id' => (int)($it['id'] ?? 0),
                    'expense_date' => $it['expense_date'] ?? null,
                    'description' => (string)($it['description'] ?? ''),
                    'amount' => (float)($it['amount'] ?? 0),
                    'gst_amount' => (float)($it['gst_amount'] ?? 0),
                    'receipt_path' => (string)($it['receipt_path'] ?? ''),
                ];
            }
            $workflowOut = [];
            foreach (($claim['workflow'] ?? []) as $w) {
                $workflowOut[] = [
                    'id' => (int)($w['id'] ?? 0),
                    'level' => (int)($w['level'] ?? 0),
                    'approver_id' => (int)($w['approver_id'] ?? 0),
                    'approver_name' => (string)($w['approver_name'] ?? ''),
                    'approver_role' => (string)($w['approver_role'] ?? ''),
                    'status' => (string)($w['status'] ?? ''),
                    'comments' => (string)($w['comments'] ?? ''),
                    'action_at' => $w['action_at'] ?? null,
                ];
            }
            $claimOut = [
                'id' => (int)$claim['id'],
                'claim_number' => (string)($claim['claim_number'] ?? ''),
                'employee_id' => (int)($claim['employee_id'] ?? 0),
                'employee_name' => (string)($claim['employee_name'] ?? ''),
                'employee_email' => (string)($claim['employee_email'] ?? ''),
                'category_name' => (string)($claim['category_name'] ?? ''),
                'total_amount' => (float)($claim['total_amount'] ?? 0),
                'gst_amount' => (float)($claim['gst_amount'] ?? 0),
                'claim_date' => $claim['claim_date'] ?? null,
                'description' => (string)($claim['description'] ?? ''),
                'status' => (string)($claim['status'] ?? ''),
                'rejection_reason' => (string)($claim['rejection_reason'] ?? ''),
                'payment_ref' => (string)($claim['payment_ref'] ?? ''),
                'payment_mode' => (string)($claim['payment_mode'] ?? ''),
                'approved_at' => $claim['approved_at'] ?? null,
                'paid_at' => $claim['paid_at'] ?? null,
                'created_at' => $claim['created_at'] ?? null,
            ];
            return $this->jsonResponse(['success' => true, 'data' => ['claim' => $claimOut, 'items' => $itemsOut, 'workflow' => $workflowOut]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::expenseClaimDetail error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/expense-claims/{id}/approve | /reject
     * Body: {comments?} for approve, {comments} required for reject
     * (web does not require it; stored as rejection_reason - KYC precedent).
     * Runs the service's multi-level workflow as the token admin; the
     * service refuses when no pending level belongs to this approver (409).
     */
    public function expenseClaimDecision($id, string $decision)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $svc = new \App\Services\ExpenseReimbursementService();
            if ($svc->getClaim((int)$id) === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Claim not found'], 404);
            }
            $input = $this->mobileInput();
            $comments = trim((string)($input['comments'] ?? ''));
            if ($decision === 'reject' && $comments === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'Rejection reason zaroori hai'], 422);
            }
            $result = $svc->processApproval((int)$id, $adminId, $decision, $comments);
            if (empty($result['success'])) {
                return $this->jsonResponse(['success' => false, 'error' => (string)($result['message'] ?? 'Approval failed')], 409);
            }
            return $this->jsonResponse(['success' => true, 'message' => (string)($result['message'] ?? ucfirst($decision) . 'd successfully'), 'data' => ['id' => (int)$id]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::expenseClaimDecision error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    public function expenseClaimApprove($id)
    {
        return $this->expenseClaimDecision($id, 'approve');
    }

    public function expenseClaimReject($id)
    {
        return $this->expenseClaimDecision($id, 'reject');
    }

    /**
     * POST /api/v2/mobile/admin/expense-claims/{id}/pay
     * Body: {payment_ref, payment_mode?} — payment_ref required (web
     * accepts blank on a money action). Status-guarded to 'approved'
     * (web pays any claim); writes the same columns web writes.
     */
    public function expenseClaimPay($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $tid = (int)$this->tenantId();
            $claim = $this->db->fetchOne("SELECT id, status FROM expense_claims WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$claim) {
                return $this->jsonResponse(['success' => false, 'error' => 'Claim not found'], 404);
            }
            if (($claim['status'] ?? '') !== 'approved') {
                return $this->jsonResponse(['success' => false, 'error' => 'Sirf approved claim pay hota hai (current: ' . (string)($claim['status'] ?? '?') . ')'], 409);
            }
            $input = $this->mobileInput();
            $paymentRef = trim((string)($input['payment_ref'] ?? ''));
            if ($paymentRef === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'Payment reference zaroori hai'], 422);
            }
            $mode = (string)($input['payment_mode'] ?? 'bank_transfer');
            if (!in_array($mode, ['bank_transfer', 'cash', 'upi', 'wallet', 'other'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid payment mode'], 422);
            }
            $this->db->execute(
                "UPDATE expense_claims SET status = 'paid', paid_at = NOW(), paid_by = ?, payment_ref = ?, payment_mode = ? WHERE id = ? AND tenant_id = ?",
                [$adminId, $paymentRef, $mode, (int)$id, $tid]
            );
            return $this->jsonResponse(['success' => true, 'message' => 'Claim marked as paid', 'data' => ['id' => (int)$id, 'status' => 'paid']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::expenseClaimPay error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Salary Advances desk — mirrors web /admin/salary/advances over
     * employee_advances + AdvanceRecoveryService (approve pending->active
     * starts payroll recovery). Summary is tenant-scoped here (web's
     * summary query has no tenant clause).
     * GET /api/v2/mobile/admin/salary-advances?status=
     */
    public function salaryAdvances()
    {
        try {
            $tid = (int)$this->tenantId();
            $status = trim((string)($_GET['status'] ?? ''));
            $where = ["a.tenant_id = ?"];
            $params = [$tid];
            if ($status !== '') {
                $where[] = 'a.status = ?';
                $params[] = $status;
            }
            $rows = $this->db->fetchAll(
                "SELECT a.*, u.name as employee_name, e.employee_code
                 FROM employee_advances a
                 LEFT JOIN employees e ON a.employee_id = e.id
                 LEFT JOIN users u ON e.user_id = u.id
                 WHERE " . implode(' AND ', $where) . "
                 ORDER BY a.created_at DESC LIMIT 200",
                $params
            ) ?: [];
            $out = [];
            foreach ($rows as $a) {
                $out[] = [
                    'id' => (int)($a['id'] ?? 0),
                    'advance_no' => (string)($a['advance_no'] ?? ''),
                    'employee_id' => (int)($a['employee_id'] ?? 0),
                    'employee_name' => (string)($a['employee_name'] ?? ''),
                    'employee_code' => (string)($a['employee_code'] ?? ''),
                    'amount' => (float)($a['amount'] ?? 0),
                    'emi_amount' => (float)($a['emi_amount'] ?? 0),
                    'repay_months' => (int)($a['repay_months'] ?? 0),
                    'interest_rate' => (float)($a['interest_rate'] ?? 0),
                    'reason' => (string)($a['reason'] ?? ''),
                    'status' => (string)($a['status'] ?? ''),
                    'start_month' => isset($a['start_month']) ? (int)$a['start_month'] : null,
                    'start_year' => isset($a['start_year']) ? (int)$a['start_year'] : null,
                    'approved_at' => $a['approved_at'] ?? null,
                    'requested_at' => $a['requested_at'] ?? null,
                ];
            }
            $summary = $this->db->fetch(
                "SELECT COUNT(*) as total,
                        COALESCE(SUM(CASE WHEN status='pending' THEN amount ELSE 0 END),0) as pending_amount,
                        COALESCE(SUM(CASE WHEN status='active' THEN amount ELSE 0 END),0) as active_amount
                 FROM employee_advances WHERE tenant_id = ?",
                [$tid]
            ) ?: ['total' => 0, 'pending_amount' => 0, 'active_amount' => 0];
            return $this->jsonResponse(['success' => true, 'data' => [
                'advances' => $out,
                'summary' => [
                    'total' => (int)($summary['total'] ?? 0),
                    'pending_amount' => (float)($summary['pending_amount'] ?? 0),
                    'active_amount' => (float)($summary['active_amount'] ?? 0),
                ],
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::salaryAdvances error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/salary-advances/{id}/approve
     * Mirrors web approveAdvance: pending -> active (recovery starts).
     */
    public function salaryAdvanceApprove($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $svc = new \App\Services\AdvanceRecoveryService();
            try {
                $ok = $svc->approveAdvance((int)$id, $adminId);
            } catch (\Exception $e) {
                if (stripos($e->getMessage(), 'not found') !== false) {
                    return $this->jsonResponse(['success' => false, 'error' => 'Advance not found'], 404);
                }
                throw $e;
            }
            if (!$ok) {
                return $this->jsonResponse(['success' => false, 'error' => 'Advance not found or already processed'], 409);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Advance approved. Recovery starts from its start month.', 'data' => ['id' => (int)$id, 'status' => 'active']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::salaryAdvanceApprove error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/salary-advances/{id}/reject
     * Mirrors web rejectAdvance: pending -> rejected, tenant-scoped.
     */
    public function salaryAdvanceReject($id)
    {
        try {
            $tid = (int)$this->tenantId();
            $adv = $this->db->fetchOne("SELECT id, status FROM employee_advances WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$adv) {
                return $this->jsonResponse(['success' => false, 'error' => 'Advance not found'], 404);
            }
            if (($adv['status'] ?? '') !== 'pending') {
                return $this->jsonResponse(['success' => false, 'error' => 'Sirf pending advance reject hota hai (current: ' . (string)$adv['status'] . ')'], 409);
            }
            $this->db->execute("UPDATE employee_advances SET status='rejected' WHERE id=? AND status='pending' AND tenant_id=?", [(int)$id, $tid]);
            return $this->jsonResponse(['success' => true, 'message' => 'Advance rejected', 'data' => ['id' => (int)$id, 'status' => 'rejected']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::salaryAdvanceReject error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Overtime Requests desk — mirrors web /admin/shift-roster/overtime-requests
     * over overtime_requests + ShiftRosterService. Query written with the
     * correct `otr` alias: the web list uses the reserved word `or` as an
     * alias, so its status-filtered lists silently render empty.
     * GET /api/v2/mobile/admin/overtime-requests?status=pending
     */
    public function overtimeRequests()
    {
        try {
            $status = trim((string)($_GET['status'] ?? 'pending'));
            if (!in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
                $status = 'pending';
            }
            $where = "otr.tenant_id = ?";
            $params = [(int)$this->tenantId()];
            if ($status !== 'all') {
                $where .= " AND otr.status = ?";
                $params[] = $status;
            }
            $rows = $this->db->fetchAll(
                "SELECT otr.*, u.name as employee_name, ep.employee_code, ep.designation, ep.department,
                        a.name as approver_name
                 FROM overtime_requests otr
                 LEFT JOIN employee_profiles ep ON ep.legacy_id = otr.employee_id OR ep.user_id = otr.employee_id OR ep.id = otr.employee_id
                 LEFT JOIN users u ON u.id = ep.user_id
                 LEFT JOIN users a ON otr.approved_by = a.id
                 WHERE $where
                 ORDER BY otr.created_at DESC LIMIT 100",
                $params
            ) ?: [];
            $out = [];
            foreach ($rows as $r) {
                $out[] = [
                    'id' => (int)($r['id'] ?? 0),
                    'employee_id' => (int)($r['employee_id'] ?? 0),
                    'employee_name' => (string)($r['employee_name'] ?? ''),
                    'employee_code' => (string)($r['employee_code'] ?? ''),
                    'designation' => (string)($r['designation'] ?? ''),
                    'department' => (string)($r['department'] ?? ''),
                    'overtime_date' => $r['overtime_date'] ?? null,
                    'start_time' => $r['start_time'] ?? null,
                    'end_time' => $r['end_time'] ?? null,
                    'hours' => (float)($r['hours'] ?? 0),
                    'rate_multiplier' => (float)($r['rate_multiplier'] ?? 1),
                    'hourly_rate' => (float)($r['hourly_rate'] ?? 0),
                    'amount' => (float)($r['amount'] ?? 0),
                    'reason' => (string)($r['reason'] ?? ''),
                    'status' => (string)($r['status'] ?? ''),
                    'approver_name' => (string)($r['approver_name'] ?? ''),
                    'approved_at' => $r['approved_at'] ?? null,
                    'remarks' => (string)($r['remarks'] ?? ''),
                    'created_at' => $r['created_at'] ?? null,
                ];
            }
            return $this->jsonResponse(['success' => true, 'data' => ['requests' => $out, 'status' => $status]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::overtimeRequests error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/overtime-requests/{id}/action
     * Body: {action: approve|reject, remarks?} — rowCount-guarded
     * pending-only update via ShiftRosterService (already-processed 409).
     */
    public function overtimeAction($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $input = $this->mobileInput();
            $action = (string)($input['action'] ?? '');
            if (!in_array($action, ['approve', 'reject'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid action'], 422);
            }
            $svc = new \App\Services\ShiftRosterService();
            $result = $svc->processOvertime((int)$id, $action, $adminId, trim((string)($input['remarks'] ?? '')));
            if (empty($result['success'])) {
                $msg = (string)($result['message'] ?? 'Action failed');
                $code = stripos($msg, 'not found or already processed') !== false ? 409 : 400;
                return $this->jsonResponse(['success' => false, 'error' => $msg], $code);
            }
            return $this->jsonResponse(['success' => true, 'message' => (string)$result['message'], 'data' => ['id' => (int)$id, 'status' => $action === 'approve' ? 'approved' : 'rejected']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::overtimeAction error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Legal Disputes desk — mirrors web /admin/legal/disputes (+ detail
     * update). List is tenant-scoped here (web's list query has no tenant
     * clause; its UPDATE does).
     * GET /api/v2/mobile/admin/legal-disputes
     */
    public function legalDisputes()
    {
        try {
            $tid = (int)$this->tenantId();
            $rows = $this->db->fetchAll(
                "SELECT d.*, u.name as assigned_name FROM legal_disputes d
                 LEFT JOIN users u ON d.assigned_to = u.id
                 WHERE d.tenant_id = ? ORDER BY d.created_at DESC LIMIT 200",
                [$tid]
            ) ?: [];
            $out = [];
            $open = 0;
            $resolved = 0;
            foreach ($rows as $d) {
                $status = (string)($d['status'] ?? '');
                if ($status === 'open') {
                    $open++;
                } elseif ($status === 'resolved') {
                    $resolved++;
                }
                $out[] = [
                    'id' => (int)($d['id'] ?? 0),
                    'title' => (string)($d['title'] ?? ''),
                    'description' => (string)($d['description'] ?? ''),
                    'client_id' => isset($d['client_id']) ? (int)$d['client_id'] : null,
                    'property_id' => isset($d['property_id']) ? (int)$d['property_id'] : null,
                    'priority' => (string)($d['priority'] ?? ''),
                    'status' => $status,
                    'assigned_to' => isset($d['assigned_to']) ? (int)$d['assigned_to'] : null,
                    'assigned_name' => (string)($d['assigned_name'] ?? ''),
                    'next_action_date' => $d['next_action_date'] ?? null,
                    'notes' => (string)($d['notes'] ?? ''),
                    'resolved_at' => $d['resolved_at'] ?? null,
                    'created_at' => $d['created_at'] ?? null,
                ];
            }
            return $this->jsonResponse(['success' => true, 'data' => ['disputes' => $out, 'stats' => ['total' => count($out), 'open' => $open, 'resolved' => $resolved]]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::legalDisputes error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/legal-disputes/{id}
     * Dispute + assignable users (same role set as the web detail form).
     */
    public function legalDisputeDetail($id)
    {
        try {
            $tid = (int)$this->tenantId();
            $d = $this->db->fetchOne(
                "SELECT d.*, u.name as assigned_name FROM legal_disputes d
                 LEFT JOIN users u ON d.assigned_to = u.id
                 WHERE d.id = ? AND d.tenant_id = ?",
                [(int)$id, $tid]
            );
            if (!$d) {
                return $this->jsonResponse(['success' => false, 'error' => 'Dispute not found'], 404);
            }
            $users = $this->db->fetchAll(
                "SELECT id, name FROM users WHERE tenant_id = ? AND role IN ('admin','employee','agent') AND status = 'active' ORDER BY name",
                [$tid]
            ) ?: [];
            $usersOut = [];
            foreach ($users as $u) {
                $usersOut[] = ['id' => (int)$u['id'], 'name' => (string)($u['name'] ?? '')];
            }
            return $this->jsonResponse(['success' => true, 'data' => [
                'dispute' => [
                    'id' => (int)$d['id'],
                    'title' => (string)($d['title'] ?? ''),
                    'description' => (string)($d['description'] ?? ''),
                    'priority' => (string)($d['priority'] ?? ''),
                    'status' => (string)($d['status'] ?? ''),
                    'assigned_to' => isset($d['assigned_to']) ? (int)$d['assigned_to'] : null,
                    'assigned_name' => (string)($d['assigned_name'] ?? ''),
                    'next_action_date' => $d['next_action_date'] ?? null,
                    'action_taken' => (string)($d['action_taken'] ?? ''),
                    'notes' => (string)($d['notes'] ?? ''),
                    'resolved_at' => $d['resolved_at'] ?? null,
                    'created_at' => $d['created_at'] ?? null,
                ],
                'users' => $usersOut,
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::legalDisputeDetail error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/legal-disputes/{id}/update
     * Body: {status, notes?, assigned_to?} — mirrors web updateDispute:
     * status from the 4-value select, resolved_at set only when resolved
     * (COALESCE keeps the old stamp otherwise), tenant-scoped.
     */
    public function legalDisputeUpdate($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $tid = (int)$this->tenantId();
            $existing = $this->db->fetchOne("SELECT id FROM legal_disputes WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$existing) {
                return $this->jsonResponse(['success' => false, 'error' => 'Dispute not found'], 404);
            }
            $input = $this->mobileInput();
            $status = (string)($input['status'] ?? '');
            if (!in_array($status, ['open', 'in_progress', 'resolved', 'closed'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid status'], 422);
            }
            $notes = (string)($input['notes'] ?? '');
            $assignedTo = !empty($input['assigned_to']) ? (int)$input['assigned_to'] : null;
            if ($assignedTo !== null) {
                $assignee = $this->db->fetchOne(
                    "SELECT id FROM users WHERE id = ? AND tenant_id = ? AND role IN ('admin','employee','agent')",
                    [$assignedTo, $tid]
                );
                if (!$assignee) {
                    return $this->jsonResponse(['success' => false, 'error' => 'Assignee valid staff nahi hai'], 422);
                }
            }
            $resolvedAt = $status === 'resolved' ? date('Y-m-d H:i:s') : null;
            $this->db->execute(
                "UPDATE legal_disputes SET status = ?, notes = ?, assigned_to = ?, resolved_at = COALESCE(?, resolved_at), updated_by = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?",
                [$status, $notes, $assignedTo, $resolvedAt, $adminId, (int)$id, $tid]
            );
            return $this->jsonResponse(['success' => true, 'message' => 'Dispute updated successfully', 'data' => ['id' => (int)$id, 'status' => $status]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::legalDisputeUpdate error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    private function mapGrievance(array $g): array
    {
        return [
            'id' => (int)($g['id'] ?? 0),
            'grievance_number' => (string)($g['grievance_number'] ?? ''),
            'employee_id' => (int)($g['employee_id'] ?? 0),
            'employee_name' => (string)($g['employee_name'] ?? ''),
            'employee_code' => (string)($g['employee_code'] ?? ''),
            'department' => (string)($g['department'] ?? ''),
            'category' => (string)($g['category'] ?? ''),
            'priority' => (string)($g['priority'] ?? ''),
            'status' => (string)($g['status'] ?? ''),
            'subject' => (string)($g['subject'] ?? ''),
            'description' => (string)($g['description'] ?? ''),
            'assigned_to' => isset($g['assigned_to']) ? (int)$g['assigned_to'] : null,
            'assignee_name' => (string)($g['assignee_name'] ?? ''),
            'assigned_at' => $g['assigned_at'] ?? null,
            'resolved_at' => $g['resolved_at'] ?? null,
            'created_at' => $g['created_at'] ?? null,
        ];
    }

    /**
     * Employee Grievances desk — mirrors web /admin/grievances over
     * EmployeeGrievanceService (list, detail, status, assign with in-app
     * notification, internal comment).
     * GET /api/v2/mobile/admin/grievances?status=&category=&priority=
     */
    public function grievances()
    {
        try {
            $svc = new \App\Services\EmployeeGrievanceService();
            $filters = [];
            foreach (['status', 'category', 'priority'] as $f) {
                $v = trim((string)($_GET[$f] ?? ''));
                if ($v !== '' && $v !== 'all') {
                    $filters[$f] = $v;
                }
            }
            $rows = $svc->getAllGrievances($filters);
            $out = [];
            foreach ($rows as $g) {
                $out[] = $this->mapGrievance($g);
            }
            return $this->jsonResponse(['success' => true, 'data' => ['grievances' => $out, 'stats' => $svc->getStatistics()]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::grievances error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/grievances/{id}
     * Grievance + comment thread + staff assignees + categories/priorities.
     */
    public function grievanceDetail($id)
    {
        try {
            $svc = new \App\Services\EmployeeGrievanceService();
            $g = $svc->getGrievance((int)$id);
            if ($g === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Grievance not found'], 404);
            }
            $commentsOut = [];
            foreach ($svc->getComments((int)$id) as $c) {
                $commentsOut[] = [
                    'id' => (int)($c['id'] ?? 0),
                    'employee_id' => isset($c['employee_id']) ? (int)$c['employee_id'] : null,
                    'commenter_name' => (string)($c['commenter_name'] ?? ''),
                    'comment' => (string)($c['comment'] ?? ''),
                    'is_internal' => (bool)($c['is_internal'] ?? false),
                    'created_at' => $c['created_at'] ?? null,
                ];
            }
            $staffOut = [];
            foreach ($svc->getStaffList() as $s) {
                $staffOut[] = ['id' => (int)($s['id'] ?? 0), 'name' => (string)($s['name'] ?? ''), 'role' => (string)($s['role'] ?? '')];
            }
            return $this->jsonResponse(['success' => true, 'data' => [
                'grievance' => $this->mapGrievance($g),
                'comments' => $commentsOut,
                'assignees' => $staffOut,
                'categories' => $svc->getCategories(),
                'priorities' => $svc->getPriorities(),
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::grievanceDetail error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/grievances/{id}/status
     * Body: {status} ∈ open,under_review,investigation,mediation,resolved,closed,reopened
     */
    public function grievanceStatus($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $input = $this->mobileInput();
            $status = (string)($input['status'] ?? '');
            $allowed = ['open', 'under_review', 'investigation', 'mediation', 'resolved', 'closed', 'reopened'];
            if (!in_array($status, $allowed, true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid status'], 422);
            }
            $svc = new \App\Services\EmployeeGrievanceService();
            $result = $svc->updateStatus((int)$id, $status, $adminId);
            if (empty($result['success'])) {
                $msg = (string)($result['message'] ?? 'Status update failed');
                $code = stripos($msg, 'not found') !== false ? 404 : 400;
                return $this->jsonResponse(['success' => false, 'error' => $msg], $code);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Status updated', 'data' => ['id' => (int)$id, 'status' => $status]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::grievanceStatus error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/grievances/{id}/assign
     * Body: {assignee_id} — in-app notification to the assignee is
     * a service side effect (NotificationService).
     */
    public function grievanceAssign($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $input = $this->mobileInput();
            $assigneeId = (int)($input['assignee_id'] ?? 0);
            if ($assigneeId <= 0) {
                return $this->jsonResponse(['success' => false, 'error' => 'assignee_id zaroori hai'], 422);
            }
            $svc = new \App\Services\EmployeeGrievanceService();
            if ($svc->getGrievance((int)$id) === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Grievance not found'], 404);
            }
            $result = $svc->assignGrievance((int)$id, $assigneeId, $adminId);
            if (empty($result['success'])) {
                return $this->jsonResponse(['success' => false, 'error' => (string)($result['message'] ?? 'Assign failed')], 422);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Grievance assigned', 'data' => ['id' => (int)$id, 'assignee_id' => $assigneeId]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::grievanceAssign error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/grievances/{id}/comment
     * Body: {comment, is_internal?} — internal comments stay hidden from
     * the employee, exactly as web.
     */
    public function grievanceComment($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $input = $this->mobileInput();
            $comment = trim((string)($input['comment'] ?? ''));
            if ($comment === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'Comment zaroori hai'], 422);
            }
            $svc = new \App\Services\EmployeeGrievanceService();
            $result = $svc->addComment((int)$id, $adminId, $comment, !empty($input['is_internal']));
            if (empty($result['success'])) {
                $msg = (string)($result['message'] ?? 'Comment failed');
                $code = stripos($msg, 'not found') !== false ? 404 : 400;
                return $this->jsonResponse(['success' => false, 'error' => $msg], $code);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Comment added', 'data' => ['id' => (int)$id]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::grievanceComment error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Commission Recalculations desk — mirrors web
     * /admin/commission/recalculations over RetroactiveRecalculationService.
     * Approve is a MONEY write: it creates a new pending ledger entry,
     * supersedes the original and marks the request applied (one
     * transaction). Reject only flips the request row.
     * GET /api/v2/mobile/admin/commission-recalculations?status=&page=
     */
    public function commissionRecalculations()
    {
        try {
            $svc = new \App\Services\RetroactiveRecalculationService($this->db->getConnection());
            $status = trim((string)($_GET['status'] ?? ''));
            $page = max(1, (int)($_GET['page'] ?? 1));
            $result = $svc->getRequests($status, $page, 25);
            $rowsOut = [];
            foreach (($result['items'] ?? []) as $r) {
                $rowsOut[] = [
                    'id' => (int)($r['id'] ?? 0),
                    'original_ledger_id' => (int)($r['original_ledger_id'] ?? 0),
                    'new_ledger_id' => isset($r['new_ledger_id']) ? (int)$r['new_ledger_id'] : null,
                    'reason' => (string)($r['reason'] ?? ''),
                    'original_amount' => (float)($r['original_amount'] ?? 0),
                    'new_amount' => (float)($r['new_amount'] ?? 0),
                    'amount_diff' => (float)($r['amount_diff'] ?? 0),
                    'status' => (string)($r['status'] ?? ''),
                    'requested_by' => (int)($r['requested_by'] ?? 0),
                    'approved_by' => isset($r['approved_by']) ? (int)$r['approved_by'] : null,
                    'admin_notes' => (string)($r['admin_notes'] ?? ''),
                    'created_at' => $r['created_at'] ?? null,
                ];
            }
            return $this->jsonResponse(['success' => true, 'data' => [
                'requests' => $rowsOut,
                'stats' => $svc->getStats(),
                'total' => (int)($result['total'] ?? count($rowsOut)),
                'page' => $page,
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::commissionRecalculations error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/commission-recalculations/{id}/approve
     * Body: {admin_notes?} — MONEY write via the service transaction
     * (new ledger entry + original superseded + request applied).
     */
    public function commissionRecalculationApprove($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $tid = (int)$this->tenantId();
            $row = $this->db->fetchOne("SELECT id, status FROM commission_recalculations WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$row) {
                return $this->jsonResponse(['success' => false, 'error' => 'Request not found'], 404);
            }
            if (($row['status'] ?? '') !== 'pending') {
                return $this->jsonResponse(['success' => false, 'error' => 'Request not in pending status (current: ' . (string)$row['status'] . ')'], 409);
            }
            $input = $this->mobileInput();
            $notes = trim((string)($input['admin_notes'] ?? ''));
            $svc = new \App\Services\RetroactiveRecalculationService($this->db->getConnection());
            $result = $svc->approveRecalculation((int)$id, $adminId, $notes);
            if (empty($result['success'])) {
                return $this->jsonResponse(['success' => false, 'error' => (string)($result['error'] ?? 'Approve failed')], 409);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Approved. New ledger entry #' . (int)($result['new_ledger_id'] ?? 0) . ' created.', 'data' => [
                'id' => (int)$id,
                'new_ledger_id' => (int)($result['new_ledger_id'] ?? 0),
                'original_amount' => (float)($result['original_amount'] ?? 0),
                'new_amount' => (float)($result['new_amount'] ?? 0),
                'diff' => (float)($result['diff'] ?? 0),
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::commissionRecalculationApprove error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/commission-recalculations/{id}/reject
     * Body: {admin_notes?} — pending -> rejected, no ledger writes.
     */
    public function commissionRecalculationReject($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $tid = (int)$this->tenantId();
            $row = $this->db->fetchOne("SELECT id, status FROM commission_recalculations WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$row) {
                return $this->jsonResponse(['success' => false, 'error' => 'Request not found'], 404);
            }
            $input = $this->mobileInput();
            $notes = trim((string)($input['admin_notes'] ?? ''));
            $svc = new \App\Services\RetroactiveRecalculationService($this->db->getConnection());
            $result = $svc->rejectRecalculation((int)$id, $adminId, $notes);
            if (empty($result['success'])) {
                return $this->jsonResponse(['success' => false, 'error' => (string)($result['error'] ?? 'Reject failed')], 409);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Recalculation request rejected.', 'data' => ['id' => (int)$id, 'status' => 'rejected']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::commissionRecalculationReject error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    private function nocService(): \App\Services\NocRegistryService
    {
        return new \App\Services\NocRegistryService($this->db->getConnection());
    }

    /**
     * NOC & Registry desk — mirrors web /admin/noc-registry over
     * NocRegistryService. Approve and the scheduled/completed registry
     * transitions send REAL customer email/SMS/WhatsApp in production
     * (same as web) — the UI must confirm those explicitly.
     * GET /api/v2/mobile/admin/nocs?status=&page=
     */
    public function nocs()
    {
        try {
            $svc = $this->nocService();
            $status = trim((string)($_GET['status'] ?? ''));
            $filters = $status !== '' ? ['status' => $status] : [];
            $rows = $svc->listNocs($filters) ?: [];
            $out = [];
            foreach ($rows as $n) {
                $out[] = [
                    'id' => (int)($n['id'] ?? 0),
                    'booking_id' => isset($n['booking_id']) ? (int)$n['booking_id'] : null,
                    'booking_number' => (string)($n['booking_number'] ?? ''),
                    'plot_no' => (string)($n['plot_no'] ?? ''),
                    'colony_name' => (string)($n['colony_name'] ?? ''),
                    'customer_name' => (string)($n['customer_name'] ?? ''),
                    'purpose' => (string)($n['purpose'] ?? ''),
                    'status' => (string)($n['status'] ?? ''),
                    'rejection_reason' => (string)($n['rejection_reason'] ?? ''),
                    'created_at' => $n['created_at'] ?? null,
                ];
            }
            return $this->jsonResponse(['success' => true, 'data' => ['nocs' => $out, 'stats' => $svc->getDashboardStats()]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::nocs error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/nocs/{id}
     * NOC detail + live eligibility checks for its booking.
     */
    public function nocDetail($id)
    {
        try {
            $svc = $this->nocService();
            $noc = $svc->getNoc((int)$id);
            if ($noc === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'NOC not found'], 404);
            }
            $eligibility = !empty($noc['booking_id'])
                ? $svc->checkNocEligibility((int)$noc['booking_id'])
                : [];
            $checksOut = [];
            foreach (($eligibility['checks'] ?? []) as $c) {
                $checksOut[] = [
                    'name' => (string)($c['name'] ?? ''),
                    'passed' => (bool)($c['passed'] ?? false),
                    'blocker' => (bool)($c['blocker'] ?? false),
                    'detail' => (string)($c['detail'] ?? ''),
                ];
            }
            return $this->jsonResponse(['success' => true, 'data' => [
                'noc' => [
                    'id' => (int)$noc['id'],
                    'booking_id' => isset($noc['booking_id']) ? (int)$noc['booking_id'] : null,
                    'booking_number' => (string)($noc['booking_number'] ?? ''),
                    'plot_no' => (string)($noc['plot_no'] ?? ''),
                    'colony_name' => (string)($noc['colony_name'] ?? ''),
                    'customer_name' => (string)($noc['customer_name'] ?? ''),
                    'purpose' => (string)($noc['purpose'] ?? ''),
                    'status' => (string)($noc['status'] ?? ''),
                    'rejection_reason' => (string)($noc['rejection_reason'] ?? ''),
                    'notes' => (string)($noc['notes'] ?? ''),
                    'approved_by' => isset($noc['approved_by']) ? (int)$noc['approved_by'] : null,
                    'processed_at' => $noc['processed_at'] ?? null,
                    'created_at' => $noc['created_at'] ?? null,
                ],
                'eligibility' => [
                    'eligible' => (bool)($eligibility['eligible'] ?? false),
                    'checks' => $checksOut,
                ],
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::nocDetail error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/nocs/{id}/approve|reject|reprocess
     * approve: pending/processing only (service guard); sends REAL
     *   customer email/SMS/WhatsApp when the booking has a customer.
     * reject: reason required (web defaults 'Rejected by admin').
     * reprocess: back to processing, clears the reason (web parity).
     */
    public function nocAction($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $input = $this->mobileInput();
            $action = (string)($input['action'] ?? '');
            if (!in_array($action, ['approve', 'reject', 'reprocess'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid action'], 422);
            }
            $svc = $this->nocService();
            if ($svc->getNoc((int)$id) === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'NOC not found'], 404);
            }
            if ($action === 'approve') {
                $result = $svc->approveNoc((int)$id, $adminId);
                if (empty($result['success'])) {
                    return $this->jsonResponse(['success' => false, 'error' => (string)($result['error'] ?? 'Approve failed')], 409);
                }
                return $this->jsonResponse(['success' => true, 'message' => 'NOC approved. Customer notification email/SMS/WhatsApp dispatch hua (agar booking customer hai).', 'data' => ['id' => (int)$id, 'status' => 'approved']]);
            }
            if ($action === 'reject') {
                $reason = trim((string)($input['reason'] ?? ''));
                if ($reason === '') {
                    return $this->jsonResponse(['success' => false, 'error' => 'Rejection reason zaroori hai'], 422);
                }
                $result = $svc->rejectNoc((int)$id, $adminId, $reason);
                if (empty($result['success'])) {
                    return $this->jsonResponse(['success' => false, 'error' => (string)($result['error'] ?? 'Reject failed')], 409);
                }
                return $this->jsonResponse(['success' => true, 'message' => 'NOC rejected', 'data' => ['id' => (int)$id, 'status' => 'rejected']]);
            }
            $tid = (int)$this->tenantId();
            $this->db->execute("UPDATE noc_requests SET status = 'processing', rejection_reason = NULL WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            return $this->jsonResponse(['success' => true, 'message' => 'NOC set to processing', 'data' => ['id' => (int)$id, 'status' => 'processing']]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::nocAction error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/registries?status=
     * Registry queue (mirrors web registry list).
     */
    public function registries()
    {
        try {
            $svc = $this->nocService();
            $status = trim((string)($_GET['status'] ?? ''));
            $filters = $status !== '' ? ['status' => $status] : [];
            $rows = $svc->listRegistries($filters) ?: [];
            $out = [];
            foreach ($rows as $r) {
                $out[] = [
                    'id' => (int)($r['id'] ?? 0),
                    'booking_id' => isset($r['booking_id']) ? (int)$r['booking_id'] : null,
                    'booking_number' => (string)($r['booking_number'] ?? ''),
                    'plot_no' => (string)($r['plot_no'] ?? ''),
                    'colony_name' => (string)($r['colony_name'] ?? ''),
                    'customer_name' => (string)($r['customer_name'] ?? ''),
                    'sub_registrar_office' => (string)($r['sub_registrar_office'] ?? ''),
                    'total_registry_cost' => (float)($r['total_registry_cost'] ?? 0),
                    'status' => (string)($r['status'] ?? ''),
                    'registration_no' => (string)($r['registration_no'] ?? ''),
                    'notes' => (string)($r['notes'] ?? ''),
                    'created_at' => $r['created_at'] ?? null,
                ];
            }
            return $this->jsonResponse(['success' => true, 'data' => ['registries' => $out, 'stats' => $svc->getDashboardStats()]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::registries error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/registries/{id}/status
     * Body: {status, notes?, reg_no?} — service state machine; entering
     * appointment_scheduled/completed sends REAL customer comms.
     */
    public function registryStatus($id)
    {
        try {
            $input = $this->mobileInput();
            $status = (string)($input['status'] ?? '');
            // Live registries.status enum only has these 4 values; the
            // service state machine also names appointment_scheduled/
            // documents_submitted/rejected, which the column cannot store
            // (schema drift - web 500s on them). Accept only what exists.
            $allowed = ['pending', 'in_progress', 'completed', 'cancelled'];
            if (!in_array($status, $allowed, true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid status'], 422);
            }
            $svc = $this->nocService();
            $reg = $svc->getRegistry((int)$id);
            if ($reg === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Registry not found'], 404);
            }
            $notes = trim((string)($input['notes'] ?? ''));
            $regNo = trim((string)($input['reg_no'] ?? ''));
            $result = $svc->updateRegistryStatus(
                (int)$id,
                $status,
                $notes !== '' ? $notes : null,
                $regNo !== '' ? $regNo : null
            );
            if (empty($result['success'])) {
                return $this->jsonResponse(['success' => false, 'error' => (string)($result['error'] ?? 'Update failed')], 409);
            }
            $notifies = in_array($status, ['appointment_scheduled', 'completed'], true);
            return $this->jsonResponse(['success' => true, 'message' => (string)($result['message'] ?? 'Updated') . ($notifies ? ' Customer notification dispatch hua (agar booking customer hai).' : ''), 'data' => ['id' => (int)$id, 'status' => $status]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::registryStatus error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    // Legal enquiry state machine, mirrored from the web desk.
    private const LEGAL_ENQUIRY_STATUSES = ['pending', 'in_review', 'responded', 'closed'];
    private const LEGAL_ENQUIRY_TRANSITIONS = [
        'pending' => ['in_review', 'responded', 'closed'],
        'in_review' => ['responded', 'closed'],
        'responded' => ['closed'],
        'closed' => [],
    ];

    /**
     * Legal Enquiries desk — mirrors web /admin/legal-enquiries
     * (LegalEnquiryController: enquiry tracking only, no legal advice
     * generated). Transition map + CAS update enforced.
     * GET /api/v2/mobile/admin/legal-enquiries
     */
    public function legalEnquiries()
    {
        try {
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' AND le.tenant_id = ?' : '';
            $rows = $this->db->fetchAll(
                "SELECT le.id, le.subject, le.message, le.preferred_date, le.status, le.admin_notes, le.created_at,
                        ls.title AS service_title, u.name AS customer_name, u.phone AS customer_phone
                 FROM legal_enquiries le
                 LEFT JOIN legal_services ls ON ls.id = le.legal_service_id
                 LEFT JOIN users u ON u.id = le.user_id
                 WHERE 1 = 1{$tidSql}
                 ORDER BY CASE WHEN le.status = 'pending' THEN 0 WHEN le.status = 'in_review' THEN 1 ELSE 2 END,
                          le.created_at DESC
                 LIMIT 100",
                $tid > 1 ? [$tid] : []
            ) ?: [];
            $out = [];
            foreach ($rows as $r) {
                $out[] = [
                    'id' => (int)($r['id'] ?? 0),
                    'subject' => (string)($r['subject'] ?? ''),
                    'message' => (string)($r['message'] ?? ''),
                    'preferred_date' => $r['preferred_date'] ?? null,
                    'status' => (string)($r['status'] ?? ''),
                    'admin_notes' => (string)($r['admin_notes'] ?? ''),
                    'service_title' => (string)($r['service_title'] ?? ''),
                    'customer_name' => (string)($r['customer_name'] ?? ''),
                    'customer_phone' => (string)($r['customer_phone'] ?? ''),
                    'created_at' => $r['created_at'] ?? null,
                    'next_statuses' => self::LEGAL_ENQUIRY_TRANSITIONS[(string)($r['status'] ?? 'pending')] ?? [],
                ];
            }
            $byStatus = ['pending' => 0, 'in_review' => 0, 'responded' => 0, 'closed' => 0];
            foreach ($out as $r) {
                if (array_key_exists($r['status'], $byStatus)) {
                    $byStatus[$r['status']]++;
                }
            }
            return $this->jsonResponse(['success' => true, 'data' => ['enquiries' => $out, 'by_status' => $byStatus]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::legalEnquiries error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/legal-enquiries/{id}/update
     * Body: {status, admin_notes?} — same statuses, transition map,
     * tenant scope and CAS as the web desk (concurrent change -> 409).
     */
    public function legalEnquiryUpdate($id)
    {
        try {
            $input = $this->mobileInput();
            $status = (string)($input['status'] ?? '');
            if (!in_array($status, self::LEGAL_ENQUIRY_STATUSES, true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid status'], 422);
            }
            $adminNotes = mb_substr(trim((string)($input['admin_notes'] ?? '')), 0, 1000);
            $tid = (int)$this->tenantId();
            $current = $this->db->fetchOne("SELECT status FROM legal_enquiries WHERE id = ? LIMIT 1", [(int)$id]);
            if (!$current || ($tid > 1 && !$this->db->fetchOne("SELECT id FROM legal_enquiries WHERE id = ? AND tenant_id = ? LIMIT 1", [(int)$id, $tid]))) {
                return $this->jsonResponse(['success' => false, 'error' => 'Enquiry not found'], 404);
            }
            $fromStatus = (string)($current['status'] ?? 'pending');
            if (!in_array($status, self::LEGAL_ENQUIRY_TRANSITIONS[$fromStatus] ?? [], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Cannot move a ' . $fromStatus . ' enquiry to ' . $status . '.'], 409);
            }
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $params = [$status, $adminNotes !== '' ? $adminNotes : null, (int)$id, $fromStatus];
            if ($tid > 1) {
                $params[] = $tid;
            }
            $stmt = $this->db->execute("UPDATE legal_enquiries SET status = ?, admin_notes = ? WHERE id = ? AND status = ?{$tidSql}", $params);
            if (!$stmt || $stmt->rowCount() !== 1) {
                return $this->jsonResponse(['success' => false, 'error' => 'Enquiry changed concurrently - reload and retry.'], 409);
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Legal enquiry updated.', 'data' => ['id' => (int)$id, 'status' => $status]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::legalEnquiryUpdate error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Per-service config for the generic service-enquiry desk. Each entry
     * mirrors its dedicated web admin controller exactly (same SELECT and
     * ordering, same status list / transition map, same vendor rules).
     * 'alias' is the tenant-scoped table alias used in the list SQL.
     */
    private function serviceDeskConfig(): array
    {
        return [
            'rental' => [
                'label' => 'Rental Enquiries', 'table' => 'rental_enquiries', 'alias' => 'r', 'has_vendor' => false,
                'select' => "SELECT r.id, r.city, r.property_type, r.budget_monthly, r.preferred_from,
                        r.notes, r.status, r.admin_notes, r.created_at,
                        u.name AS customer_name, u.phone AS customer_phone
                 FROM rental_enquiries r LEFT JOIN users u ON u.id = r.customer_id",
                'tail' => "ORDER BY CASE WHEN r.status = 'pending' THEN 0 WHEN r.status = 'under_review' THEN 1 ELSE 2 END,
                        r.preferred_from ASC, r.created_at DESC LIMIT 100",
                'statuses' => ['pending', 'under_review', 'matched', 'closed', 'cancelled'],
                'transitions' => [
                    'pending' => ['pending', 'under_review', 'closed', 'cancelled'],
                    'under_review' => ['under_review', 'matched', 'closed', 'cancelled'],
                    'matched' => ['matched', 'closed', 'cancelled'],
                    'closed' => ['closed'],
                    'cancelled' => ['cancelled'],
                ],
            ],
            'moving' => [
                'label' => 'Moving Requests', 'table' => 'moving_requests', 'alias' => 'mr', 'has_vendor' => true,
                'select' => "SELECT mr.id, mr.from_city, mr.to_city, mr.move_date, mr.items_summary, mr.budget, mr.notes,
                        mr.status, mr.admin_notes, mr.assigned_vendor_id, mr.created_at,
                        u.name AS customer_name, u.phone AS customer_phone, v.vendor_name AS assigned_vendor_name
                 FROM moving_requests mr LEFT JOIN users u ON u.id = mr.user_id
                 LEFT JOIN vendors v ON v.id = mr.assigned_vendor_id",
                'tail' => "ORDER BY CASE WHEN mr.status = 'pending' THEN 0 WHEN mr.status = 'confirmed' THEN 1 WHEN mr.status = 'assigned' THEN 2 ELSE 3 END,
                        mr.move_date ASC, mr.created_at DESC LIMIT 100",
                'statuses' => ['pending', 'confirmed', 'assigned', 'completed', 'cancelled'],
                'transitions' => [
                    'pending' => ['confirmed', 'assigned', 'cancelled'],
                    'confirmed' => ['assigned', 'cancelled'],
                    'assigned' => ['completed', 'cancelled'],
                    'completed' => [],
                    'cancelled' => [],
                ],
                'vendor_required_status' => 'assigned',
            ],
            'insurance' => [
                'label' => 'Insurance Claims', 'table' => 'insurance_claims', 'alias' => 'c', 'has_vendor' => false,
                'select' => "SELECT c.id, c.claim_type, c.incident_date, c.estimated_loss, c.description,
                        c.status, c.payout_amount, c.admin_notes, c.created_at,
                        p.policy_number, p.sum_insured, pl.plan_name,
                        u.name AS customer_name, u.phone AS customer_phone
                 FROM insurance_claims c
                 LEFT JOIN insurance_policies p ON p.id = c.policy_id
                 LEFT JOIN insurance_plans pl ON pl.id = p.plan_id
                 LEFT JOIN users u ON u.id = c.customer_id",
                'tail' => "ORDER BY CASE WHEN c.status = 'pending' THEN 0 WHEN c.status = 'under_review' THEN 1 ELSE 2 END,
                        c.created_at DESC LIMIT 100",
                'statuses' => ['pending', 'under_review', 'approved', 'rejected', 'closed'],
                'transitions' => [
                    'pending' => ['pending', 'under_review', 'approved', 'rejected', 'closed'],
                    'under_review' => ['under_review', 'approved', 'rejected', 'closed'],
                    'approved' => ['approved', 'closed'],
                    'rejected' => ['rejected', 'closed'],
                    'closed' => ['closed'],
                ],
            ],
            'smart-home' => [
                'label' => 'Smart Home Requests', 'table' => 'smart_home_requests', 'alias' => 'r', 'has_vendor' => false,
                'select' => "SELECT r.id, r.device_id, r.device_name, r.preferred_date,
                        r.notes, r.status, r.admin_notes, r.created_at,
                        u.name AS customer_name, u.phone AS customer_phone
                 FROM smart_home_requests r LEFT JOIN users u ON u.id = r.customer_id",
                'tail' => "ORDER BY CASE WHEN r.status = 'pending' THEN 0 WHEN r.status = 'contacted' THEN 1 ELSE 2 END,
                        r.created_at DESC LIMIT 100",
                'statuses' => ['pending', 'contacted', 'closed'],
                'transitions' => [
                    'pending' => ['pending', 'contacted', 'closed'],
                    'contacted' => ['contacted', 'closed'],
                    'closed' => ['closed'],
                ],
            ],
            'renovation' => [
                'label' => 'Renovation Requests', 'table' => 'renovation_requests', 'alias' => 'r', 'has_vendor' => true,
                'select' => "SELECT r.id, r.scope, r.budget_range, r.preferred_start, r.notes,
                        r.status, r.assigned_vendor_id, r.admin_notes, r.created_at,
                        u.name AS customer_name, v.vendor_name AS assigned_vendor_name
                 FROM renovation_requests r LEFT JOIN users u ON u.id = r.customer_id
                 LEFT JOIN vendors v ON v.id = r.assigned_vendor_id",
                'tail' => "ORDER BY CASE WHEN r.status = 'pending' THEN 0 WHEN r.status = 'confirmed' THEN 1 ELSE 2 END,
                        r.preferred_start ASC, r.created_at DESC LIMIT 100",
                'statuses' => ['pending', 'confirmed', 'completed', 'cancelled'],
                'transitions' => [
                    'pending' => ['pending', 'confirmed', 'cancelled'],
                    'confirmed' => ['confirmed', 'completed', 'cancelled'],
                    'completed' => ['completed'],
                    'cancelled' => ['cancelled'],
                ],
            ],
            'media' => [
                'label' => 'Media Bookings', 'table' => 'media_service_requests', 'alias' => 'r', 'has_vendor' => true,
                'select' => "SELECT r.id, r.service_type, r.preferred_date, r.location_text, r.notes,
                        r.status, r.assigned_vendor_id, r.admin_notes, r.created_at,
                        u.name AS customer_name, v.vendor_name AS assigned_vendor_name
                 FROM media_service_requests r LEFT JOIN users u ON u.id = r.customer_id
                 LEFT JOIN vendors v ON v.id = r.assigned_vendor_id",
                'tail' => "ORDER BY CASE WHEN r.status = 'pending' THEN 0 WHEN r.status = 'confirmed' THEN 1 ELSE 2 END,
                        r.preferred_date ASC, r.created_at DESC LIMIT 100",
                'statuses' => ['pending', 'confirmed', 'completed', 'cancelled'],
                'transitions' => [
                    'pending' => ['pending', 'confirmed', 'cancelled'],
                    'confirmed' => ['confirmed', 'completed', 'cancelled'],
                    'completed' => ['completed'],
                    'cancelled' => ['cancelled'],
                ],
            ],
        ];
    }

    private function serviceDesk(string $service): ?array
    {
        return $this->serviceDeskConfig()[$service] ?? null;
    }

    /**
     * Generic service-enquiry desk covering the 6 enquery admin pages with
     * identical index+update shapes (rental, moving, insurance, smart-home,
     * renovation, media). Each service mirrors its own web controller.
     * GET /api/v2/mobile/admin/service-desks/{service}
     */
    public function serviceDeskList($service)
    {
        try {
            $cfg = $this->serviceDesk((string)$service);
            if ($cfg === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Unknown service desk'], 404);
            }
            $tid = (int)$this->tenantId();
            $alias = $cfg['alias'];
            $tidSql = $tid > 1 ? " AND {$alias}.tenant_id = ?" : '';
            $sql = $cfg['select'] . " WHERE 1 = 1{$tidSql} " . $cfg['tail'];
            $rows = $this->db->fetchAll($sql, $tid > 1 ? [$tid] : []) ?: [];
            $out = [];
            foreach ($rows as $r) {
                $status = (string)($r['status'] ?? 'pending');
                $out[] = array_merge(
                    array_map(static fn ($v) => is_numeric($v) ? $v + 0 : $v, $r),
                    ['next_statuses' => $cfg['transitions'][$status] ?? []]
                );
            }
            $vendorsOut = [];
            if (!empty($cfg['has_vendor'])) {
                $vTidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
                foreach ($this->db->fetchAll("SELECT id, vendor_name, vendor_type, city FROM vendors WHERE status = 'active'{$vTidSql} ORDER BY vendor_type ASC, vendor_name ASC LIMIT 200", $tid > 1 ? [$tid] : []) ?: [] as $v) {
                    $vendorsOut[] = [
                        'id' => (int)($v['id'] ?? 0),
                        'vendor_name' => (string)($v['vendor_name'] ?? ''),
                        'vendor_type' => (string)($v['vendor_type'] ?? ''),
                        'city' => (string)($v['city'] ?? ''),
                    ];
                }
            }
            return $this->jsonResponse(['success' => true, 'data' => [
                'service' => (string)$service,
                'label' => $cfg['label'],
                'rows' => $out,
                'vendors' => $vendorsOut,
                'statuses' => $cfg['statuses'],
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::serviceDeskList error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/service-desks/{service}/{id}/update
     * Body: {status, admin_notes?, assigned_vendor_id?} — per-service web
     * semantics: whitelist 422, transition (same status allowed) 409,
     * tenant scope, CAS 409, vendor validated active; moving requires a
     * vendor to mark 'assigned' (web guard).
     */
    public function serviceDeskUpdate($service, $id)
    {
        try {
            $cfg = $this->serviceDesk((string)$service);
            if ($cfg === null) {
                return $this->jsonResponse(['success' => false, 'error' => 'Unknown service desk'], 404);
            }
            $tid = (int)$this->tenantId();
            $input = $this->mobileInput();
            $status = (string)($input['status'] ?? '');
            if (!in_array($status, $cfg['statuses'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid status'], 422);
            }
            $table = $cfg['table'];
            $cursor = $this->db->fetchOne("SELECT status" . ($cfg['has_vendor'] ? ", assigned_vendor_id" : "") . " FROM {$table} WHERE id = ? AND tenant_id = ? LIMIT 1", [(int)$id, $tid]);
            if (!$cursor) {
                return $this->jsonResponse(['success' => false, 'error' => 'Request not found'], 404);
            }
            $fromStatus = (string)($cursor['status'] ?? 'pending');
            if ($status !== $fromStatus && !in_array($status, $cfg['transitions'][$fromStatus] ?? [], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Cannot move a ' . $fromStatus . ' request to ' . $status . '.'], 409);
            }
            $adminNotes = mb_substr(trim((string)($input['admin_notes'] ?? '')), 0, 1000);
            $vendorId = (int)($input['assigned_vendor_id'] ?? 0);
            if ($cfg['has_vendor'] && $vendorId > 0) {
                $vTidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
                $vendor = $this->db->fetchOne("SELECT id FROM vendors WHERE id = ? AND status = 'active'{$vTidSql} LIMIT 1", $tid > 1 ? [$vendorId, $tid] : [$vendorId]);
                if (!$vendor) {
                    return $this->jsonResponse(['success' => false, 'error' => 'Selected vendor is not active for this tenant.'], 422);
                }
            }
            $currentVendor = (int)($cursor['assigned_vendor_id'] ?? 0);
            if ($cfg['has_vendor'] && ($cfg['vendor_required_status'] ?? '') === $status && $vendorId <= 0 && $currentVendor <= 0) {
                return $this->jsonResponse(['success' => false, 'error' => 'Pick a vendor before marking the request assigned.'], 409);
            }
            $finalVendor = $vendorId > 0 ? $vendorId : $currentVendor;
            $sets = 'status = ?, admin_notes = ?';
            $params = [$status, $adminNotes !== '' ? $adminNotes : null];
            if ($cfg['has_vendor']) {
                $sets .= ', assigned_vendor_id = ?';
                $params[] = $finalVendor > 0 ? $finalVendor : null;
            }
            $params[] = (int)$id;
            $params[] = $fromStatus;
            if ($tid > 1) {
                $params[] = $tid;
            }
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $stmt = $this->db->execute("UPDATE {$table} SET {$sets} WHERE id = ? AND status = ?{$tidSql}", $params);
            if (!$stmt || $stmt->rowCount() !== 1) {
                return $this->jsonResponse(['success' => false, 'error' => 'Request changed concurrently - reload and retry.'], 409);
            }
            return $this->jsonResponse(['success' => true, 'message' => $cfg['label'] . ' updated.', 'data' => ['id' => (int)$id, 'status' => $status]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::serviceDeskUpdate error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Owner/resale listing moderation desk - mirrors web
     * /admin/user-properties over user_properties: list with filters and
     * the same actions (approve|reject|verify|mark_sold). Approve also
     * raises the LEGAL title-verification department request, exactly as
     * web. Owner email/SMS notifications happen only when the listing has
     * contact details (same as web).
     * GET /api/v2/mobile/admin/user-properties?status=&search=&page=
     */
    public function userProperties()
    {
        try {
            $tid = (int)$this->tenantId();
            $status = trim((string)($_GET['status'] ?? ''));
            $search = trim((string)($_GET['search'] ?? ''));
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = 20;
            $offset = ($page - 1) * $perPage;
            $where = "WHERE 1=1";
            $params = [];
            if ($tid > 1) {
                $where .= " AND up.tenant_id = ?";
                $params[] = $tid;
            }
            if ($status !== '') {
                $where .= " AND up.status = ?";
                $params[] = $status;
            }
            if ($search !== '') {
                $where .= " AND (up.name LIKE ? OR up.phone LIKE ? OR up.email LIKE ? OR up.address LIKE ?)";
                $like = '%' . $search . '%';
                $params = array_merge($params, [$like, $like, $like, $like]);
            }
            $total = (int)($this->db->fetch("SELECT COUNT(*) as total FROM user_properties up $where", $params)['total'] ?? 0);
            $rows = $this->db->fetchAll(
                "SELECT up.*, s.name as state_name, d.name as district_name, c.name as city_name
                 FROM user_properties up
                 LEFT JOIN states s ON up.state_id = s.id
                 LEFT JOIN districts d ON up.district_id = d.id
                 LEFT JOIN cities c ON up.city_id = c.id
                 $where ORDER BY up.created_at DESC LIMIT $perPage OFFSET $offset",
                $params
            ) ?: [];
            $out = [];
            foreach ($rows as $p) {
                $out[] = [
                    'id' => (int)($p['id'] ?? 0),
                    'name' => (string)($p['name'] ?? ''),
                    'owner_name' => (string)($p['owner_name'] ?? ''),
                    'phone' => (string)($p['phone'] ?? ''),
                    'email' => (string)($p['email'] ?? ''),
                    'price' => (float)($p['price'] ?? 0),
                    'area_sqft' => isset($p['area_sqft']) ? (float)$p['area_sqft'] : null,
                    'property_type' => (string)($p['property_type'] ?? ''),
                    'listing_type' => (string)($p['listing_type'] ?? ''),
                    'status' => (string)($p['status'] ?? ''),
                    'address' => (string)($p['address'] ?? ''),
                    'admin_notes' => (string)($p['admin_notes'] ?? ''),
                    'city_name' => (string)($p['city_name'] ?? ''),
                    'district_name' => (string)($p['district_name'] ?? ''),
                    'image' => (string)($p['image'] ?? ''),
                    'created_at' => $p['created_at'] ?? null,
                ];
            }
            $counts = ['all' => 0, 'pending' => 0, 'verified' => 0, 'approved' => 0, 'rejected' => 0, 'sold' => 0];
            $countSql = $tid > 1
                ? ["SELECT status, COUNT(*) as count FROM user_properties WHERE tenant_id = ? GROUP BY status", [$tid]]
                : ["SELECT status, COUNT(*) as count FROM user_properties GROUP BY status", []];
            foreach ($this->db->fetchAll($countSql[0], $countSql[1]) ?: [] as $s) {
                $counts[$s['status']] = (int)$s['count'];
                $counts['all'] += (int)$s['count'];
            }
            return $this->jsonResponse(['success' => true, 'data' => [
                'properties' => $out,
                'status_counts' => $counts,
                'total' => $total,
                'page' => $page,
                'total_pages' => max(1, (int)ceil($total / $perPage)),
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::userProperties error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/user-properties/{id}/action
     * Body: {action: approve|reject|verify|mark_sold, admin_notes?}
     * Reject requires a reason (web enforces it too). Same writes as web
     * action(): status + verified_by/at (+sold_at for mark_sold), owner
     * email best-effort, LEGAL department request on approve, cache
     * invalidation.
     */
    public function userPropertyAction($id)
    {
        try {
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
            $tid = (int)$this->tenantId();
            $input = $this->mobileInput();
            $action = (string)($input['action'] ?? '');
            if (!in_array($action, ['approve', 'reject', 'verify', 'mark_sold'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid action'], 422);
            }
            $adminNotes = trim((string)($input['admin_notes'] ?? ''));
            if ($action === 'reject' && $adminNotes === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'Reject reason zaroori hai'], 422);
            }
            $property = $this->db->fetchOne("SELECT * FROM user_properties WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$property) {
                return $this->jsonResponse(['success' => false, 'error' => 'Property not found'], 404);
            }
            $statusMap = ['approve' => 'approved', 'reject' => 'rejected', 'verify' => 'verified', 'mark_sold' => 'sold'];
            $status = $statusMap[$action];
            if ($action === 'mark_sold') {
                $this->db->execute(
                    "UPDATE user_properties SET status = ?, verified_by = ?, verified_at = NOW(), sold_at = NOW(), admin_notes = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?",
                    [$status, $adminId, $adminNotes, (int)$id, $tid]
                );
            } else {
                $this->db->execute(
                    "UPDATE user_properties SET status = ?, verified_by = ?, verified_at = NOW(), admin_notes = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?",
                    [$status, $adminId, $adminNotes, (int)$id, $tid]
                );
            }
            // Owner email is best-effort exactly like web (only when the
            // listing carries an email); SMS stays a web-side log line.
            $ownerEmail = trim((string)($property['email'] ?? ''));
            if ($ownerEmail !== '' && filter_var($ownerEmail, FILTER_VALIDATE_EMAIL)) {
                $subjectMap = [
                    'approved' => 'Your property has been approved!',
                    'rejected' => 'Your property listing has been rejected',
                    'verified' => 'Your property has been verified',
                    'sold' => 'Your property has been marked sold',
                ];
                $subject = $subjectMap[$status];
                $message = $subject
                    . "\n\nProperty: " . (string)($property['name'] ?? '')
                    . "\nContact: +91 92771 21112 | info@apsdreamhome.com";
                @mail($ownerEmail, $subject, $message, "From: info@apsdreamhome.com\r\nReply-To: info@apsdreamhome.com");
            }
            if ($action === 'approve') {
                try {
                    (new \App\Services\DepartmentRequestService())->submitRequest([
                        'request_type' => 'verification',
                        'department_code' => 'LEGAL',
                        'title' => 'Property Title Verification Needed',
                        'description' => "Property listing #{$id} has been approved and requires legal title verification before public listing.",
                        'priority' => 'medium',
                        'requester_id' => $adminId,
                        'requester_role' => 'admin',
                        'requester_name' => 'Admin',
                        'related_entity_type' => 'user_property',
                        'related_entity_id' => (int)$id,
                    ]);
                } catch (\Throwable $e) {
                    error_log('AdminMobileController::userPropertyAction dept request: ' . $e->getMessage());
                }
            }
            try {
                // Only real HotPath methods here: CacheService's
                // invalidateAdminDashboard()/invalidatePropertyFilters()
                // resolve via __callStatic (magic), not real methods.
                \App\Services\Cache\HotPathCacheService::invalidateAdminDashboard($adminId > 0 ? $adminId : null);
                \App\Services\Cache\HotPathCacheService::invalidatePropertyList();
                \App\Services\Cache\HotPathCacheService::invalidateHomeFeatured();
            } catch (\Throwable $e) {
                error_log('AdminMobileController::userPropertyAction cache: ' . $e->getMessage());
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Property ' . $status . '.', 'data' => ['id' => (int)$id, 'status' => $status]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::userPropertyAction error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Service Enquiries desk (service_interests) - mirrors web
     * /admin/services: list with service/status/search filters and the
     * status+notes update. Mobile whitelists the status enum (the web
     * update accepts any string and silently truncates at the DB).
     * GET /api/v2/mobile/admin/service-interests?service_type=&status=&search=
     */
    public function serviceInterests()
    {
        try {
            $tid = (int)$this->tenantId();
            $where = "WHERE si.tenant_id = ?";
            $params = [$tid];
            $serviceType = trim((string)($_GET['service_type'] ?? ''));
            if ($serviceType !== '') {
                $where .= " AND si.service_type = ?";
                $params[] = $serviceType;
            }
            $status = trim((string)($_GET['status'] ?? ''));
            if ($status !== '') {
                $where .= " AND si.status = ?";
                $params[] = $status;
            }
            $search = trim((string)($_GET['search'] ?? ''));
            if ($search !== '') {
                $where .= " AND (l.name LIKE ? OR l.phone LIKE ? OR l.email LIKE ?)";
                $like = '%' . $search . '%';
                $params = array_merge($params, [$like, $like, $like]);
            }
            $rows = $this->db->fetchAll(
                "SELECT si.*, l.name, l.phone, l.email, l.status as lead_status
                 FROM service_interests si
                 LEFT JOIN leads l ON si.lead_id = l.id
                 $where ORDER BY si.created_at DESC LIMIT 100",
                $params
            ) ?: [];
            $out = [];
            foreach ($rows as $r) {
                $out[] = [
                    'id' => (int)($r['id'] ?? 0),
                    'lead_id' => isset($r['lead_id']) ? (int)$r['lead_id'] : null,
                    'service_type' => (string)($r['service_type'] ?? ''),
                    'customer_name' => (string)($r['customer_name'] ?? ($r['name'] ?? '')),
                    'customer_phone' => (string)($r['customer_phone'] ?? ($r['phone'] ?? '')),
                    'customer_email' => (string)($r['customer_email'] ?? ($r['email'] ?? '')),
                    'lead_status' => (string)($r['lead_status'] ?? ''),
                    'status' => (string)($r['status'] ?? ''),
                    'notes' => (string)($r['notes'] ?? ''),
                    'created_at' => $r['created_at'] ?? null,
                ];
            }
            $counts = [];
            foreach ($this->db->fetchAll("SELECT service_type, COUNT(*) c FROM service_interests WHERE tenant_id = ? GROUP BY service_type", [$tid]) ?: [] as $c) {
                $counts[(string)$c['service_type']] = (int)$c['c'];
            }
            return $this->jsonResponse(['success' => true, 'data' => ['interests' => $out, 'counts' => $counts]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::serviceInterests error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/service-interests/{id}/status
     * Body: {status, notes?} - the live enum is the whitelist.
     */
    public function serviceInterestStatus($id)
    {
        try {
            $tid = (int)$this->tenantId();
            $row = $this->db->fetchOne("SELECT id FROM service_interests WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$row) {
                return $this->jsonResponse(['success' => false, 'error' => 'Service interest not found'], 404);
            }
            $input = $this->mobileInput();
            $status = (string)($input['status'] ?? '');
            if (!in_array($status, ['pending', 'contacted', 'in_progress', 'completed', 'cancelled'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid status'], 422);
            }
            $notes = trim((string)($input['notes'] ?? ''));
            $this->db->execute(
                "UPDATE service_interests SET status = ?, notes = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?",
                [$status, $notes !== '' ? $notes : null, (int)$id, $tid]
            );
            return $this->jsonResponse(['success' => true, 'message' => 'Status updated successfully', 'data' => ['id' => (int)$id, 'status' => $status]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::serviceInterestStatus error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Possession Handover desk (phase 1) - mirrors web /admin/possession
     * list/detail, checklist and defect flows. Schedule/handover actions
     * stay web-side in v1: they send REAL customer comms and handover has
     * the no-dues money gate (documented in devlog #109).
     * GET /api/v2/mobile/admin/possessions?status=&search=
     */
    public function possessions()
    {
        try {
            $status = trim((string)($_GET['status'] ?? ''));
            $search = trim((string)($_GET['search'] ?? ''));
            $where = ["b.registry_status IN ('registered','completed')"];
            $params = [];
            if ($status !== '') {
                $where[] = "b.possession_status = ?";
                $params[] = $status;
            }
            if ($search !== '') {
                $where[] = "(b.booking_number LIKE ? OR u.name LIKE ? OR p.title LIKE ?)";
                $s = '%' . $search . '%';
                $params = array_merge($params, [$s, $s, $s]);
            }
            $whereClause = 'WHERE ' . implode(' AND ', $where);
            $rows = $this->db->fetchAll(
                "SELECT b.id, b.booking_number, b.possession_status, b.possession_date, b.registry_status,
                        b.total_amount, b.amount, b.possession_letter_number,
                        p.title as property_title, p.location as property_location,
                        u.name as customer_name, u.phone as customer_phone,
                        pl.plot_number, c.name as colony_name
                 FROM bookings b
                 LEFT JOIN properties p ON b.property_id = p.id
                 LEFT JOIN users u ON b.customer_id = u.id
                 LEFT JOIN plots pl ON b.plot_id = pl.id
                 LEFT JOIN colonies c ON pl.colony_id = c.id
                 $whereClause ORDER BY b.possession_date DESC, b.updated_at DESC LIMIT 100",
                $params
            ) ?: [];
            $out = [];
            foreach ($rows as $r) {
                $out[] = [
                    'id' => (int)($r['id'] ?? 0),
                    'booking_number' => (string)($r['booking_number'] ?? ''),
                    'possession_status' => (string)($r['possession_status'] ?? ''),
                    'possession_date' => $r['possession_date'] ?? null,
                    'registry_status' => (string)($r['registry_status'] ?? ''),
                    'total_amount' => (float)($r['total_amount'] ?? 0),
                    'amount_paid' => (float)($r['amount'] ?? 0),
                    'possession_letter_number' => (string)($r['possession_letter_number'] ?? ''),
                    'property_title' => (string)($r['property_title'] ?? ''),
                    'property_location' => (string)($r['property_location'] ?? ''),
                    'customer_name' => (string)($r['customer_name'] ?? ''),
                    'customer_phone' => (string)($r['customer_phone'] ?? ''),
                    'plot_number' => (string)($r['plot_number'] ?? ''),
                    'colony_name' => (string)($r['colony_name'] ?? ''),
                ];
            }
            $counts = $this->db->fetchAll("SELECT possession_status, COUNT(*) as count FROM bookings WHERE registry_status IN ('registered','completed') GROUP BY possession_status") ?: [];
            $statusCounts = ['not_due' => 0, 'ready' => 0, 'scheduled' => 0, 'handed_over' => 0, 'delayed' => 0];
            foreach ($counts as $c) {
                $statusCounts[(string)$c['possession_status']] = (int)$c['count'];
            }
            return $this->jsonResponse(['success' => true, 'data' => ['bookings' => $out, 'status_counts' => $statusCounts]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::possessions error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * GET /api/v2/mobile/admin/possessions/{id}
     * Booking detail + checklist + defects + active vendors.
     */
    public function possessionDetail($id)
    {
        try {
            $tid = (int)$this->tenantId();
            $booking = $this->db->fetchOne(
                "SELECT b.*, p.title as property_title, p.location as property_location, p.price as property_price,
                        u.name as customer_name, u.email as customer_email, u.phone as customer_phone,
                        pl.plot_number, pl.area_sqft, c.name as colony_name
                 FROM bookings b
                 LEFT JOIN properties p ON b.property_id = p.id
                 LEFT JOIN users u ON b.customer_id = u.id
                 LEFT JOIN plots pl ON b.plot_id = pl.id
                 LEFT JOIN colonies c ON pl.colony_id = c.id
                 WHERE b.id = ? AND b.tenant_id = ?",
                [(int)$id, $tid]
            );
            if (!$booking) {
                return $this->jsonResponse(['success' => false, 'error' => 'Booking not found'], 404);
            }
            $checklistOut = [];
            foreach ($this->db->fetchAll("SELECT * FROM possession_checklist WHERE booking_id = ? ORDER BY is_completed ASC, id ASC", [(int)$id]) ?: [] as $ch) {
                $checklistOut[] = [
                    'id' => (int)($ch['id'] ?? 0),
                    'item_name' => (string)($ch['item_name'] ?? ''),
                    'is_completed' => (bool)($ch['is_completed'] ?? false),
                    'completed_at' => $ch['completed_at'] ?? null,
                ];
            }
            $defectsOut = [];
            foreach ($this->db->fetchAll(
                "SELECT d.*, u.name as reported_by_name FROM defect_reports d
                 LEFT JOIN users u ON d.reported_by = u.id
                 WHERE d.property_id = ? ORDER BY d.created_at DESC",
                [(int)($booking['property_id'] ?? 0)]
            ) ?: [] as $def) {
                $defectsOut[] = [
                    'id' => (int)($def['id'] ?? 0),
                    'defect_type' => (string)($def['defect_type'] ?? ''),
                    'description' => (string)($def['description'] ?? ''),
                    'priority' => (string)($def['priority'] ?? ''),
                    'status' => (string)($def['status'] ?? ''),
                    'assigned_vendor_id' => isset($def['assigned_vendor_id']) ? (int)$def['assigned_vendor_id'] : null,
                    'reported_by_name' => (string)($def['reported_by_name'] ?? ''),
                    'created_at' => $def['created_at'] ?? null,
                ];
            }
            $vendorTidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $vendorsOut = [];
            foreach ($this->db->fetchAll("SELECT id, vendor_name, vendor_type FROM vendors WHERE status = 'active'{$vendorTidSql} ORDER BY vendor_name ASC LIMIT 200", $tid > 1 ? [$tid] : []) ?: [] as $v) {
                $vendorsOut[] = ['id' => (int)$v['id'], 'vendor_name' => (string)($v['vendor_name'] ?? ''), 'vendor_type' => (string)($v['vendor_type'] ?? '')];
            }
            $outstanding = max(0, (float)($booking['total_amount'] ?? 0) - (float)($booking['amount'] ?? 0));
            return $this->jsonResponse(['success' => true, 'data' => [
                'booking' => [
                    'id' => (int)$booking['id'],
                    'booking_number' => (string)($booking['booking_number'] ?? ''),
                    'possession_status' => (string)($booking['possession_status'] ?? ''),
                    'possession_date' => $booking['possession_date'] ?? null,
                    'possession_letter_number' => (string)($booking['possession_letter_number'] ?? ''),
                    'registry_status' => (string)($booking['registry_status'] ?? ''),
                    'handover_notes' => (string)($booking['handover_notes'] ?? ''),
                    'defect_liability_end_date' => $booking['defect_liability_end_date'] ?? null,
                    'total_amount' => (float)($booking['total_amount'] ?? 0),
                    'amount_paid' => (float)($booking['amount'] ?? 0),
                    'outstanding' => $outstanding,
                    'property_title' => (string)($booking['property_title'] ?? ''),
                    'property_location' => (string)($booking['property_location'] ?? ''),
                    'customer_name' => (string)($booking['customer_name'] ?? ''),
                    'customer_phone' => (string)($booking['customer_phone'] ?? ''),
                    'plot_number' => (string)($booking['plot_number'] ?? ''),
                    'colony_name' => (string)($booking['colony_name'] ?? ''),
                ],
                'checklist' => $checklistOut,
                'defects' => $defectsOut,
                'vendors' => $vendorsOut,
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::possessionDetail error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/possessions/{id}/checklist/add {item_name}
     * POST /api/v2/mobile/admin/possessions/{id}/checklist/complete {item_id, is_completed, remarks?}
     * (checklist item is tenant+booking scoped, mirroring web)
     */
    public function possessionChecklist($id, string $op)
    {
        try {
            $tid = (int)$this->tenantId();
            $input = $this->mobileInput();
            if ($op === 'add') {
                $itemName = trim((string)($input['item_name'] ?? ''));
                if ($itemName === '') {
                    return $this->jsonResponse(['success' => false, 'error' => 'Item name zaroori hai'], 422);
                }
                $this->db->execute("INSERT INTO possession_checklist (booking_id, item_name, tenant_id) VALUES (?, ?, ?)", [(int)$id, mb_substr($itemName, 0, 255), $tid]);
                return $this->jsonResponse(['success' => true, 'message' => 'Checklist item added', 'data' => ['id' => (int)$this->db->lastInsertId()]]);
            }
            if ($op === 'complete') {
                $itemId = (int)($input['item_id'] ?? 0);
                if ($itemId <= 0) {
                    return $this->jsonResponse(['success' => false, 'error' => 'Invalid checklist item'], 422);
                }
                $isCompleted = !empty($input['is_completed']) ? 1 : 0;
                if ($isCompleted) {
                    $stmt = $this->db->execute("UPDATE possession_checklist SET is_completed = 1, completed_by = ?, completed_at = NOW() WHERE id = ? AND booking_id = ? AND tenant_id = ?",
                        [(int)($GLOBALS['api_user_id'] ?? 0), $itemId, (int)$id, $tid]);
                } else {
                    $stmt = $this->db->execute("UPDATE possession_checklist SET is_completed = 0, completed_by = NULL, completed_at = NULL WHERE id = ? AND booking_id = ? AND tenant_id = ?", [$itemId, (int)$id, $tid]);
                }
                if (!$stmt || $stmt->rowCount() === 0) {
                    return $this->jsonResponse(['success' => false, 'error' => 'Checklist item not found or unchanged'], 404);
                }
                return $this->jsonResponse(['success' => true, 'message' => 'Checklist item updated', 'data' => ['id' => $itemId, 'is_completed' => (bool)$isCompleted]]);
            }
            return $this->jsonResponse(['success' => false, 'error' => 'Invalid operation'], 422);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::possessionChecklist error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/possessions/{id}/defects/report
     * Body: {defect_type?, description, priority?}
     * Deviation documented: web stores the BOOKING id into
     * defect_reports.property_id while its own show page reads by the
     * booking's PROPERTY id - reported defects never appear there. Mobile
     * stores the booking's property_id so write and read agree.
     */
    public function possessionDefectReport($id)
    {
        try {
            $tid = (int)$this->tenantId();
            $adminId = (int)($GLOBALS['api_user_id'] ?? $_SESSION['admin_id'] ?? 0);
            $booking = $this->db->fetchOne("SELECT id, property_id FROM bookings WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$booking) {
                return $this->jsonResponse(['success' => false, 'error' => 'Booking not found'], 404);
            }
            $input = $this->mobileInput();
            $description = trim((string)($input['description'] ?? ''));
            if ($description === '') {
                return $this->jsonResponse(['success' => false, 'error' => 'Defect description zaroori hai'], 422);
            }
            $priority = (string)($input['priority'] ?? 'medium');
            if (!in_array($priority, ['low', 'medium', 'high', 'critical'], true)) {
                $priority = 'medium';
            }
            $this->db->execute(
                "INSERT INTO defect_reports (property_id, reported_by, defect_type, description, priority, tenant_id) VALUES (?, ?, ?, ?, ?, ?)",
                [(int)($booking['property_id'] ?? 0), $adminId, mb_substr(trim((string)($input['defect_type'] ?? '')), 0, 100), $description, $priority, $tid]
            );
            return $this->jsonResponse(['success' => true, 'message' => 'Defect reported successfully', 'data' => ['id' => (int)$this->db->lastInsertId()]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::possessionDefectReport error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/defects/{id}/assign {vendor_id}
     * POST /api/v2/mobile/admin/defects/{id}/resolve {resolution_notes}
     */
    public function possessionDefectAction($id, string $op)
    {
        try {
            $tid = (int)$this->tenantId();
            $defect = $this->db->fetchOne("SELECT id, property_id, status FROM defect_reports WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$defect) {
                return $this->jsonResponse(['success' => false, 'error' => 'Defect not found'], 404);
            }
            $input = $this->mobileInput();
            if ($op === 'assign') {
                $vendorId = (int)($input['vendor_id'] ?? 0);
                if ($vendorId <= 0) {
                    return $this->jsonResponse(['success' => false, 'error' => 'Vendor chunein'], 422);
                }
                $vendorTidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
                $vendor = $this->db->fetchOne("SELECT id FROM vendors WHERE id = ? AND status = 'active'{$vendorTidSql} LIMIT 1", $tid > 1 ? [$vendorId, $tid] : [$vendorId]);
                if (!$vendor) {
                    return $this->jsonResponse(['success' => false, 'error' => 'Selected vendor is not active for this tenant.'], 422);
                }
                $this->db->execute("UPDATE defect_reports SET assigned_vendor_id = ?, assigned_at = NOW(), status = IF(status = 'open', 'in_progress', status) WHERE id = ? AND tenant_id = ?", [$vendorId, (int)$id, $tid]);
                return $this->jsonResponse(['success' => true, 'message' => 'Contractor assigned to defect', 'data' => ['id' => (int)$id, 'vendor_id' => $vendorId]]);
            }
            if ($op === 'resolve') {
                $notes = trim((string)($input['resolution_notes'] ?? ''));
                if ($notes === '') {
                    return $this->jsonResponse(['success' => false, 'error' => 'Resolution notes zaroori hain'], 422);
                }
                $this->db->execute(
                    "UPDATE defect_reports SET status = 'resolved', description = CONCAT(COALESCE(description, ''), ?) WHERE id = ? AND tenant_id = ?",
                    ["\n[Resolved " . date('Y-m-d') . "] " . $notes, (int)$id, $tid]
                );
                return $this->jsonResponse(['success' => true, 'message' => 'Defect marked as resolved', 'data' => ['id' => (int)$id, 'status' => 'resolved']]);
            }
            return $this->jsonResponse(['success' => false, 'error' => 'Invalid operation'], 422);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::possessionDefectAction error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    public function possessionChecklistAdd($id)
    {
        return $this->possessionChecklist($id, 'add');
    }

    public function possessionChecklistComplete($id)
    {
        return $this->possessionChecklist($id, 'complete');
    }

    public function possessionDefectAssign($id)
    {
        return $this->possessionDefectAction($id, 'assign');
    }

    public function possessionDefectResolve($id)
    {
        return $this->possessionDefectAction($id, 'resolve');
    }

    /**
     * Content moderation: user-submitted news + blog posts wait as
     * drafts; this desk lists them and publishes/archives. Mirrors the
     * status semantics of the web News Feed Manager and Blogs Manager
     * (draft -> published|archived).
     * GET /api/v2/mobile/admin/content-moderation
     */
    public function contentModeration()
    {
        try {
            $tid = (int)$this->tenantId();
            $newsOut = [];
            foreach ($this->db->fetchAll(
                "SELECT n.id, n.title, n.category, n.summary, n.status, n.author_id, n.created_at, u.name as author_name
                 FROM news n LEFT JOIN users u ON u.id = n.author_id
                 WHERE n.tenant_id = ? AND n.status = 'draft' ORDER BY n.created_at DESC LIMIT 100",
                [$tid]
            ) ?: [] as $r) {
                $newsOut[] = [
                    'id' => (int)$r['id'],
                    'title' => (string)($r['title'] ?? ''),
                    'category' => (string)($r['category'] ?? ''),
                    'summary' => (string)($r['summary'] ?? ''),
                    'author_id' => isset($r['author_id']) ? (int)$r['author_id'] : null,
                    'author_name' => (string)($r['author_name'] ?? ''),
                    'created_at' => $r['created_at'] ?? null,
                ];
            }
            $blogOut = [];
            foreach ($this->db->fetchAll(
                "SELECT b.id, b.title, b.category, b.excerpt, b.status, b.author_id, b.created_at, u.name as author_name
                 FROM blog_posts b LEFT JOIN users u ON u.id = b.author_id
                 WHERE b.tenant_id = ? AND b.status = 'draft' ORDER BY b.created_at DESC LIMIT 100",
                [$tid]
            ) ?: [] as $r) {
                $blogOut[] = [
                    'id' => (int)$r['id'],
                    'title' => (string)($r['title'] ?? ''),
                    'category' => (string)($r['category'] ?? ''),
                    'excerpt' => (string)($r['excerpt'] ?? ''),
                    'author_id' => isset($r['author_id']) ? (int)$r['author_id'] : null,
                    'author_name' => (string)($r['author_name'] ?? ''),
                    'created_at' => $r['created_at'] ?? null,
                ];
            }
            $newsPublished = (int)($this->db->fetch("SELECT COUNT(*) c FROM news WHERE tenant_id = ? AND status = 'published'", [$tid])['c'] ?? 0);
            $blogPublished = (int)($this->db->fetch("SELECT COUNT(*) c FROM blog_posts WHERE tenant_id = ? AND status = 'published'", [$tid])['c'] ?? 0);
            return $this->jsonResponse(['success' => true, 'data' => [
                'news_drafts' => $newsOut,
                'blog_drafts' => $blogOut,
                'counts' => [
                    'news_draft' => count($newsOut),
                    'news_published' => $newsPublished,
                    'blog_draft' => count($blogOut),
                    'blog_published' => $blogPublished,
                ],
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::contentModeration error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/content-moderation/{kind}/{id}/action
     * kind ∈ news|blog, action ∈ publish|archive. Draft-only (409 else),
     * tenant-scoped; publishing news stamps published_at.
     */
    public function contentModerationAction($kind, $id)
    {
        try {
            if (!in_array((string)$kind, ['news', 'blog'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid kind'], 422);
            }
            $input = $this->mobileInput();
            $action = (string)($input['action'] ?? '');
            if (!in_array($action, ['publish', 'archive'], true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid action'], 422);
            }
            $tid = (int)$this->tenantId();
            $table = $kind === 'news' ? 'news' : 'blog_posts';
            $row = $this->db->fetchOne("SELECT id, status FROM {$table} WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$row) {
                return $this->jsonResponse(['success' => false, 'error' => 'Item not found'], 404);
            }
            if (($row['status'] ?? '') !== 'draft') {
                return $this->jsonResponse(['success' => false, 'error' => 'Sirf draft items moderate hote hain (current: ' . (string)$row['status'] . ')'], 409);
            }
            $newStatus = $action === 'publish' ? 'published' : 'archived';
            if ($kind === 'news' && $action === 'publish') {
                $this->db->execute("UPDATE news SET status = ?, published_at = NOW(), updated_at = NOW() WHERE id = ? AND tenant_id = ?", [$newStatus, (int)$id, $tid]);
            } elseif ($kind === 'news') {
                $this->db->execute("UPDATE news SET status = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?", [$newStatus, (int)$id, $tid]);
            } else {
                $this->db->execute("UPDATE blog_posts SET status = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?", [$newStatus, (int)$id, $tid]);
            }
            return $this->jsonResponse(['success' => true, 'message' => ucfirst((string)$kind) . ' ' . $newStatus . '.', 'data' => ['kind' => $kind, 'id' => (int)$id, 'status' => $newStatus]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::contentModerationAction error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * Agreements desk - mirrors web /admin/agreements (list + status
     * update). Status transitions email the customer for
     * pending_signature / signed exactly like web (best-effort).
     * GET /api/v2/mobile/admin/agreements?status=&type=&search=&page=
     */
    public function agreements()
    {
        try {
            $tid = (int)$this->tenantId();
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = 20;
            $offset = ($page - 1) * $perPage;
            $where = [];
            $params = [];
            if ($tid > 1) {
                $where[] = 'a.tenant_id = ?';
                $params[] = $tid;
            }
            $type = trim((string)($_GET['type'] ?? ''));
            if ($type !== '') {
                $where[] = 'a.agreement_type = ?';
                $params[] = $type;
            }
            $status = trim((string)($_GET['status'] ?? ''));
            if ($status !== '') {
                $where[] = 'a.status = ?';
                $params[] = $status;
            }
            $search = trim((string)($_GET['search'] ?? ''));
            if ($search !== '') {
                $where[] = '(a.agreement_number LIKE ? OR a.party_a_name LIKE ? OR a.party_b_name LIKE ? OR p.plot_number LIKE ?)';
                $like = '%' . $search . '%';
                $params = array_merge($params, [$like, $like, $like, $like]);
            }
            $whereClause = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
            $total = (int)($this->db->fetch("SELECT COUNT(*) as total FROM agreements a LEFT JOIN plots p ON a.plot_id = p.id $whereClause", $params)['total'] ?? 0);
            $rows = $this->db->fetchAll(
                "SELECT a.*, p.plot_number, p.block, p.area_sqft, p.total_price as plot_price,
                        c.name as colony_name, b.booking_number
                 FROM agreements a
                 LEFT JOIN plots p ON a.plot_id = p.id
                 LEFT JOIN colonies c ON p.colony_id = c.id
                 LEFT JOIN plot_bookings b ON a.booking_id = b.id
                 $whereClause ORDER BY a.created_at DESC LIMIT $perPage OFFSET $offset",
                $params
            ) ?: [];
            $out = [];
            foreach ($rows as $a) {
                $out[] = [
                    'id' => (int)($a['id'] ?? 0),
                    'agreement_number' => (string)($a['agreement_number'] ?? ''),
                    'agreement_type' => (string)($a['agreement_type'] ?? ''),
                    'status' => (string)($a['status'] ?? ''),
                    'party_a_name' => (string)($a['party_a_name'] ?? ''),
                    'party_b_name' => (string)($a['party_b_name'] ?? ''),
                    'total_value' => (float)($a['total_value'] ?? 0),
                    'stamp_duty_amount' => (float)($a['stamp_duty_amount'] ?? 0),
                    'registration_fee' => (float)($a['registration_fee'] ?? 0),
                    'agreement_date' => $a['agreement_date'] ?? null,
                    'notes' => (string)($a['notes'] ?? ''),
                    'plot_number' => (string)($a['plot_number'] ?? ''),
                    'colony_name' => (string)($a['colony_name'] ?? ''),
                    'booking_number' => (string)($a['booking_number'] ?? ''),
                    'created_at' => $a['created_at'] ?? null,
                ];
            }
            $byStatus = [];
            $stSql = $tid > 1 ? ' WHERE tenant_id = ?' : '';
            foreach ($this->db->fetchAll("SELECT status, COUNT(*) c FROM agreements{$stSql} GROUP BY status", $tid > 1 ? [$tid] : []) ?: [] as $s) {
                $byStatus[(string)$s['status']] = (int)$s['c'];
            }
            return $this->jsonResponse(['success' => true, 'data' => [
                'agreements' => $out, 'by_status' => $byStatus, 'total' => $total,
                'page' => $page, 'total_pages' => max(1, (int)ceil($total / $perPage)),
            ]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::agreements error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'data' => [], 'error' => 'Internal server error'], 500);
        }
    }

    /**
     * POST /api/v2/mobile/admin/agreements/{id}/status
     * Body: {status, stamp_duty_amount?, registration_fee?, notes?}
     * Same whitelist as web update(); signed stamps registration_date.
     * pending_signature/signed also email the customer (web parity,
     * best-effort) - the response says so.
     */
    public function agreementStatus($id)
    {
        try {
            $tid = (int)$this->tenantId();
            $ag = $this->db->fetchOne("SELECT id, agreement_number FROM agreements WHERE id = ? AND tenant_id = ?", [(int)$id, $tid]);
            if (!$ag) {
                return $this->jsonResponse(['success' => false, 'error' => 'Agreement not found'], 404);
            }
            $input = $this->mobileInput();
            $newStatus = (string)($input['status'] ?? '');
            $validStatuses = ['draft', 'pending_signature', 'signed', 'registered', 'cancelled', 'expired'];
            if (!in_array($newStatus, $validStatuses, true)) {
                return $this->jsonResponse(['success' => false, 'error' => 'Invalid status'], 422);
            }
            $updates = ['status = ?', 'updated_at = NOW()'];
            $params = [$newStatus];
            if ($newStatus === 'signed') {
                $updates[] = 'registration_date = COALESCE(registration_date, CURDATE())';
            }
            if (!empty($input['stamp_duty_amount'])) {
                $updates[] = 'stamp_duty_amount = ?';
                $params[] = (float)$input['stamp_duty_amount'];
            }
            if (!empty($input['registration_fee'])) {
                $updates[] = 'registration_fee = ?';
                $params[] = (float)$input['registration_fee'];
            }
            if (!empty($input['notes'])) {
                $updates[] = 'notes = ?';
                $params[] = trim((string)$input['notes']);
            }
            $params[] = (int)$id;
            $params[] = $tid;
            $this->db->execute("UPDATE agreements SET " . implode(', ', $updates) . " WHERE id = ? AND tenant_id = ?", $params);

            $emailNote = '';
            if (in_array($newStatus, ['pending_signature', 'signed'], true)) {
                $emailNote = ' Customer email bheji gayi (agar customer record hai).';
                try {
                    $agRow = $this->db->fetchOne("SELECT ag.*, pb.customer_id, pb.booking_number, p.plot_number, c.name as colony_name FROM agreements ag LEFT JOIN plot_bookings pb ON ag.booking_id = pb.id LEFT JOIN plots p ON ag.plot_id = p.id LEFT JOIN colonies c ON p.colony_id = c.id WHERE ag.id = ?", [(int)$id]);
                    if (!empty($agRow['customer_id'])) {
                        $emailSvc = new \App\Services\Communication\EmailService();
                        $bookingData = [
                            'booking_number' => $agRow['booking_number'] ?? '',
                            'plot_number' => $agRow['plot_number'] ?? '',
                            'colony_name' => $agRow['colony_name'] ?? '',
                            'agreement_number' => $agRow['agreement_number'] ?? '',
                            'total_value' => $agRow['total_value'] ?? 0,
                        ];
                        if ($newStatus === 'pending_signature') {
                            $emailSvc->sendAgreementPending((int)$agRow['customer_id'], $bookingData);
                        } else {
                            $emailSvc->sendAgreementSigned((int)$agRow['customer_id'], $bookingData);
                        }
                    }
                } catch (\Throwable $e) {
                    error_log('AdminMobileController::agreementStatus email: ' . $e->getMessage());
                }
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Agreement updated to ' . ucfirst(str_replace('_', ' ', $newStatus)) . '.' . $emailNote, 'data' => ['id' => (int)$id, 'status' => $newStatus]]);
        } catch (\Throwable $e) {
            error_log('AdminMobileController::agreementStatus error: ' . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }

    private function maskMiddle(string $value, int $keepLast): string
    {
        $len = strlen($value);
        if ($len <= $keepLast) {
            return $value === '' ? '' : str_repeat('*', $len);
        }
        return str_repeat('*', $len - $keepLast) . substr($value, -$keepLast);
    }

    private function maskAadhaar(string $value): string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';
        if (strlen($digits) !== 12) {
            return $this->maskMiddle($value, 4);
        }
        return 'XXXX XXXX ' . substr($digits, -4);
    }
}
