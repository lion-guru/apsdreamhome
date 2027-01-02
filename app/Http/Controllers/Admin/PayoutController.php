<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\LoggingService;
use App\Core\Database;
use Exception;

/**
 * Payout Controller - Custom MVC Implementation
 * Admin UI endpoints for legacy commission_payouts (READ-ONLY compatibility).
 *
 * Canonical disbursement/audit trail: payout_batches + payout_entries + mlm_commission_ledger.
 * Legacy commission_payouts is retained for historical compatibility only.
 */
class PayoutController extends AdminController
{
    private $loggingService;

    public function __construct()
    {
        parent::__construct();
        $this->loggingService = new LoggingService();

        // Register middlewares
        $this->middleware('csrf', ['only' => ['store', 'update', 'destroy', 'processPayout', 'batchProcess']]);
    }

    /**
     * Display payout management dashboard (canonical reporting).
     */
    public function index()
    {
        $this->requireAdmin();
        try {
            $data = [
                'page_title' => 'MLM Payout Management - APS Dream Home',
                'active_page' => 'payouts',
                'stats' => $this->getPayoutStats(),
                'payout_stats' => $this->getPayoutStats(),
                'payouts' => $this->getRecentCanonicalEntries(20),
                'pending_payouts' => $this->getPendingPayouts(),
                'recent_payouts' => $this->getRecentPayouts()
            ];

            return $this->render('admin/payouts/index', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Payout Index error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load payout data');
            return $this->redirect('admin/dashboard');
        }
    }

    /**
     * Display list of payouts (canonical payout_entries, read-only compatibility).
     */
    public function list()
    {
        $this->requireAdmin();
        try {
            $tenantId = (int)$this->tenantId();
            if ($tenantId <= 0) { $tenantId = 1; }

            $search = trim((string)($_GET['search'] ?? ''));
            $status = trim((string)($_GET['status'] ?? ''));
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = min(100, max(1, (int)($_GET['per_page'] ?? 20)));
            $offset = ($page - 1) * $perPage;

            $sql = "SELECT pe.id, pe.amount, pe.net_amount, pe.status, pe.payment_reference, pe.utr_number,
                           pe.created_at, pe.processed_at, pe.paid_at, pe.commission_type, pe.beneficiary_name,
                           u.name as user_name, u.email as associate_email,
                           pb.batch_name, pb.id as batch_id
                    FROM payout_entries pe
                    LEFT JOIN users u ON pe.beneficiary_user_id = u.id
                    LEFT JOIN payout_batches pb ON pe.batch_id = pb.id
                    WHERE pe.tenant_id = ?";
            $params = [$tenantId];

            if ($search !== '') {
                $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR pe.payment_reference LIKE ? OR pe.utr_number LIKE ? OR pb.batch_name LIKE ?)";
                $searchParam = '%' . $search . '%';
                array_push($params, $searchParam, $searchParam, $searchParam, $searchParam, $searchParam);
            }

            if ($status !== '') {
                $sql .= " AND pe.status = ?";
                $params[] = $status;
            }

            $countSql = "SELECT COUNT(*) as total FROM payout_entries pe
                         LEFT JOIN users u ON pe.beneficiary_user_id = u.id
                         LEFT JOIN payout_batches pb ON pe.batch_id = pb.id
                         WHERE pe.tenant_id = ?";
            $countParams = [$tenantId];
            if ($search !== '') {
                $countSql .= " AND (u.name LIKE ? OR u.email LIKE ? OR pe.payment_reference LIKE ? OR pe.utr_number LIKE ? OR pb.batch_name LIKE ?)";
                $searchParam = '%' . $search . '%';
                array_push($countParams, $searchParam, $searchParam, $searchParam, $searchParam, $searchParam);
            }
            if ($status !== '') {
                $countSql .= " AND pe.status = ?";
                $countParams[] = $status;
            }

            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($countParams);
            $total = (int)($countStmt->fetch()['total'] ?? 0);

            $sql .= " ORDER BY pe.created_at DESC LIMIT " . (int)$offset . ", " . (int)$perPage;
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $payouts = $stmt->fetchAll() ?: [];

            $data = [
                'page_title' => 'Payout List - APS Dream Home',
                'active_page' => 'payouts',
                'payouts' => $payouts,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => max(1, (int)ceil($total / $perPage)),
                'filters' => [
                    'search' => $search,
                    'status' => $status,
                    'method' => ''
                ]
            ];

            return $this->render('admin/payouts/list', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Payout List error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load payout list');
            return $this->redirect('admin/payouts');
        }
    }

    /**
     * Display the specified legacy payout (read-only compatibility).
     */
    public function show($id)
    {
        $this->requireAdmin();
        try {
            $payoutId = intval($id);
            $tenantId = (int)$this->tenantId();
            if ($tenantId <= 0) { $tenantId = 1; }
            if ($payoutId <= 0) {
                $this->setFlash('error', 'Invalid payout ID');
                return $this->redirect('admin/payouts');
            }

            // Get payout details (legacy, tenant-scoped)
            $sql = "SELECT p.*,
                           u.name as associate_name,
                           u.email as associate_email,
                           u.phone as associate_phone,
                           ass.bank_account,
                           ass.bank_ifsc as ifsc_code,
                           u.address as associate_address
                    FROM commission_payouts p
                    JOIN users u ON p.associate_id = u.id
                    LEFT JOIN associates ass ON ass.user_id = u.id
                    WHERE p.id = ? AND p.tenant_id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$payoutId, $tenantId]);
            $payout = $stmt->fetch();

            if (!$payout) {
                $this->setFlash('error', 'Payout not found');
                return $this->redirect('admin/payouts');
            }

            // Get commission details for this payout (legacy link table exists).
            $sql = "SELECT mcl.*, b.booking_number, c.name as customer_name
                    FROM commission_payout_commissions cpc
                    JOIN mlm_commission_ledger mcl ON mcl.id = cpc.commission_id
                    LEFT JOIN bookings b ON mcl.booking_id = b.id
                    LEFT JOIN users c ON b.customer_id = c.id
                    WHERE cpc.payout_id = ?
                    ORDER BY mcl.created_at DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$payoutId]);
            $commissions = $stmt->fetchAll();

            $data = [
                'page_title' => 'Payout Details - APS Dream Home',
                'active_page' => 'payouts',
                'payout' => $payout,
                'commissions' => $commissions
            ];

            return $this->render('admin/payouts/show', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Payout Show error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load payout details');
            return $this->redirect('admin/payouts');
        }
    }

    /**
     * Legacy mutation disabled - use canonical Payout Batches.
     */
    public function processPayout($id)
    {
        $this->requireAdmin();
        return $this->jsonError('Legacy payout processing is disabled. Use /admin/payout-batches for canonical UTR-based payout flow.', 410);
    }

    /**
     * Legacy mutation disabled - use canonical Payout Batches.
     */
    public function batchProcess()
    {
        $this->requireAdmin();
        return $this->jsonError('Legacy batch payout processing is disabled. Use /admin/payout-batches for canonical UTR-based payout flow.', 410);
    }

    /**
     * Legacy mutation disabled - use canonical Payout Batches.
     */
    public function create()
    {
        $this->requireAdmin();
        return $this->jsonError('Legacy payout creation is disabled. Use /admin/payout-batches auto-populate/create flow.', 410);
    }

    /**
     * Display payout analytics (canonical reporting).
     */
    public function analytics()
    {
        $this->requireAdmin();
        try {
            $data = [
                'page_title' => 'Payout Analytics - APS Dream Home',
                'active_page' => 'payouts',
                'analytics_data' => $this->getPayoutAnalytics()
            ];
            $stats = $this->getPayoutStats();
            $data['totalPayouts'] = (int)($stats['total_payouts'] ?? 0);
            $data['totalAmount'] = (float)($stats['total_amount'] ?? 0);
            $data['pendingAmount'] = (float)($stats['pending_amount'] ?? 0);
            $data['avgPayout'] = $stats['total_payouts'] > 0 ? ((float)$stats['total_amount'] / (float)$stats['total_payouts']) : 0.0;

            return $this->render('admin/payouts/analytics', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Payout Analytics error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load payout analytics');
            return $this->redirect('admin/payouts');
        }
    }

    /**
     * Get payout statistics (canonical: payout_entries).
     */
    private function getPayoutStats(): array
    {
        try {
            $tenantId = (int)$this->tenantId();
            if ($tenantId <= 0) { $tenantId = 1; }
            $stats = [];

            $sql = "SELECT COUNT(*) as total, COALESCE(SUM(net_amount), 0) as total_amount
                    FROM payout_entries WHERE tenant_id = ?";
            $result = $this->db->fetchOne($sql, [$tenantId]) ?: [];
            $stats['total_payouts'] = (int)($result['total'] ?? 0);
            $stats['total_amount'] = (float)($result['total_amount'] ?? 0);

            $sql = "SELECT COUNT(*) as total, COALESCE(SUM(net_amount), 0) as total_amount
                    FROM payout_entries WHERE tenant_id = ? AND status IN ('pending','processing')";
            $result = $this->db->fetchOne($sql, [$tenantId]) ?: [];
            $stats['pending_payouts'] = (int)($result['total'] ?? 0);
            $stats['pending_amount'] = (float)($result['total_amount'] ?? 0);
            $stats['pending'] = (float)($result['total_amount'] ?? 0);

            $sql = "SELECT COUNT(*) as total, COALESCE(SUM(net_amount), 0) as total_amount
                    FROM payout_entries WHERE tenant_id = ? AND status = 'completed'";
            $result = $this->db->fetchOne($sql, [$tenantId]) ?: [];
            $stats['processed_payouts'] = (int)($result['total'] ?? 0);
            $stats['processed_amount'] = (float)($result['total_amount'] ?? 0);

            $sql = "SELECT COUNT(*) as total, COALESCE(SUM(net_amount), 0) as total_amount
                    FROM payout_entries
                    WHERE tenant_id = ? AND status = 'completed'
                      AND DATE(COALESCE(paid_at, processed_at, created_at)) = CURDATE()";
            $result = $this->db->fetchOne($sql, [$tenantId]) ?: [];
            $stats['processed_today'] = (float)($result['total_amount'] ?? 0);

            $sql = "SELECT COUNT(*) as total, COALESCE(SUM(net_amount), 0) as total_amount
                    FROM payout_entries
                    WHERE tenant_id = ? AND status = 'completed'
                      AND MONTH(COALESCE(paid_at, processed_at, created_at)) = MONTH(CURRENT_DATE)
                      AND YEAR(COALESCE(paid_at, processed_at, created_at)) = YEAR(CURRENT_DATE)";
            $result = $this->db->fetchOne($sql, [$tenantId]) ?: [];
            $stats['monthly_payouts'] = (int)($result['total'] ?? 0);
            $stats['monthly_amount'] = (float)($result['total_amount'] ?? 0);
            $stats['month_total'] = (float)($result['total_amount'] ?? 0);

            return $stats;
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Payout Stats error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get pending canonical payout entries.
     */
    private function getPendingPayouts(): array
    {
        try {
            $tenantId = (int)$this->tenantId();
            if ($tenantId <= 0) { $tenantId = 1; }
            $sql = "SELECT pe.*, u.name as associate_name, u.email as associate_email
                    FROM payout_entries pe
                    LEFT JOIN users u ON pe.beneficiary_user_id = u.id
                    WHERE pe.tenant_id = ? AND pe.status IN ('pending','processing')
                    ORDER BY pe.created_at ASC
                    LIMIT 10";
            return $this->db->fetchAll($sql, [$tenantId]) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Pending Payouts error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get recent canonical paid payout entries.
     */
    private function getRecentPayouts(): array
    {
        try {
            $tenantId = (int)$this->tenantId();
            if ($tenantId <= 0) { $tenantId = 1; }
            $sql = "SELECT pe.*, u.name as associate_name, u.email as associate_email
                    FROM payout_entries pe
                    LEFT JOIN users u ON pe.beneficiary_user_id = u.id
                    WHERE pe.tenant_id = ? AND pe.status = 'completed'
                    ORDER BY COALESCE(pe.paid_at, pe.processed_at, pe.created_at) DESC
                    LIMIT 10";
            return $this->db->fetchAll($sql, [$tenantId]) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Recent Payouts error: " . $e->getMessage());
            return [];
        }
    }

    private function getRecentCanonicalEntries(int $limit = 20): array
    {
        try {
            $tenantId = (int)$this->tenantId();
            if ($tenantId <= 0) { $tenantId = 1; }
            $limit = max(1, min(100, $limit));
            $sql = "SELECT pe.id, pe.payment_reference as payout_id, u.name as user_name,
                           pe.net_amount as amount, pe.status, pe.created_at
                    FROM payout_entries pe
                    LEFT JOIN users u ON pe.beneficiary_user_id = u.id
                    WHERE pe.tenant_id = ?
                    ORDER BY pe.created_at DESC
                    LIMIT " . (int)$limit;
            return $this->db->fetchAll($sql, [$tenantId]) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Recent Canonical Entries error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get payout analytics (canonical: payout_entries, tenant-scoped).
     */
    private function getPayoutAnalytics(): array
    {
        try {
            $tenantId = (int)$this->tenantId();
            if ($tenantId <= 0) { $tenantId = 1; }
            $analytics = [];

            $sql = "SELECT DATE(COALESCE(paid_at, processed_at, created_at)) as date,
                           COUNT(*) as count, COALESCE(SUM(net_amount), 0) as total
                    FROM payout_entries
                    WHERE tenant_id = ?
                      AND COALESCE(paid_at, processed_at, created_at) >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    GROUP BY DATE(COALESCE(paid_at, processed_at, created_at))
                    ORDER BY date DESC";
            $analytics['trends'] = $this->db->fetchAll($sql, [$tenantId]) ?: [];

            $sql = "SELECT status AS payment_method, COUNT(*) as count, COALESCE(SUM(net_amount), 0) as total
                    FROM payout_entries
                    WHERE tenant_id = ?
                      AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    GROUP BY status
                    ORDER BY total DESC";
            $analytics['methods'] = $this->db->fetchAll($sql, [$tenantId]) ?: [];

            $sql = "SELECT u.name, u.email, COUNT(pe.id) as payout_count, COALESCE(SUM(pe.net_amount), 0) as total_earned
                    FROM payout_entries pe
                    JOIN users u ON pe.beneficiary_user_id = u.id
                    WHERE pe.tenant_id = ? AND pe.status = 'completed'
                    GROUP BY u.id, u.name, u.email
                    ORDER BY total_earned DESC
                    LIMIT 10";
            $analytics['top_associates'] = $this->db->fetchAll($sql, [$tenantId]) ?: [];

            return $analytics;
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Payout Analytics error: " . $e->getMessage());
            return [];
        }
    }
}
