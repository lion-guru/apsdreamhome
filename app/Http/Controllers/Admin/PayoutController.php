<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\LoggingService;
use App\Core\Database;
use Exception;

/**
 * Payout Controller - Custom MVC Implementation
 * Admin UI endpoints for MLM payout automation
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
     * Display payout management dashboard
     */
    public function index()
    {
        $this->requireAdmin();
        try {
            $data = [
                'page_title' => 'MLM Payout Management - APS Dream Home',
                'active_page' => 'payouts',
                'payout_stats' => $this->getPayoutStats(),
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
     * Display list of payouts
     */
    public function list()
    {
        $this->requireAdmin();
        try {
            $search = $_GET['search'] ?? '';
            $status = $_GET['status'] ?? '';
            $method = $_GET['method'] ?? '';
            $page = (int)($_GET['page'] ?? 1);
            $perPage = (int)($_GET['per_page'] ?? 20);

            $offset = ($page - 1) * $perPage;

            // Build query
            $sql = "SELECT p.*, u.name as associate_name, u.email as associate_email, ass.bank_account, ass.bank_ifsc as ifsc_code"
                 . " FROM commission_payouts p"
                 . " JOIN users u ON p.associate_id = u.id"
                 . " LEFT JOIN associates ass ON ass.user_id = u.id"
                 . " WHERE 1=1";
            $params = [];

            // Apply filters
            if (!empty($search)) {
                $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR p.transaction_id LIKE ?)";
                $searchParam = '%' . $search . '%';
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
            }

            if (!empty($status)) {
                $sql .= " AND p.status = ?";
                $params[] = $status;
            }

            $sql .= " ORDER BY p.created_at DESC";

            // Count total
            $countSql = str_replace("SELECT p.*, u.name as associate_name, u.email as associate_email, ass.bank_account, ass.bank_ifsc as ifsc_code", "SELECT COUNT(DISTINCT p.id) as total", $sql);
            $countSql = str_replace("ORDER BY p.created_at DESC", "", $countSql);
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($params);
            $total = $countStmt->fetch()['total'];

            // Apply pagination
            $sql .= " LIMIT ?, ?";
            $params[] = $offset;
            $params[] = $perPage;

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $payouts = $stmt->fetchAll();

            $data = [
                'page_title' => 'Payout List - APS Dream Home',
                'active_page' => 'payouts',
                'payouts' => $payouts,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage),
                'filters' => [
                    'search' => $search,
                    'status' => $status,
                    'method' => $method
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
     * Display the specified payout
     */
    public function show($id)
    {
        $this->requireAdmin();
        try {
            $payoutId = intval($id);
            if ($payoutId <= 0) {
                $this->setFlash('error', 'Invalid payout ID');
                return $this->redirect('admin/payouts');
            }

            // Get payout details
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
                    WHERE p.id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$payoutId]);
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
     * Process payout
     */
    public function processPayout($id)
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }

        try {
            $payoutId = intval($id);
            $method = $_POST['payout_method'] ?? '';
            $transactionId = $_POST['transaction_id'] ?? '';
            $notes = $_POST['notes'] ?? '';

            if ($payoutId <= 0 || empty($method)) {
                return $this->jsonError('Invalid payout details', 400);
            }

            $this->db->beginTransaction();

            try {
                                $tenantId = (int)$this->tenantId();
                if ($tenantId <= 0) { $tenantId = 1; }
                // Get payout details (locked — concurrent re-POSTs serialize here;
                // the loser sees non-pending and exits at the guard below).
                $sql = "SELECT * FROM commission_payouts WHERE id = ? AND tenant_id = ? AND status = 'pending' LIMIT 1 FOR UPDATE";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$payoutId, $tenantId]);
                $payout = $stmt->fetch();

                if (!$payout) {
                    $this->db->rollBack();
                    return $this->jsonError('Payout not found or already processed', 404);
                }

                // Update payout status (commission_payouts.status enum: pending/paid/cancelled)
                $sql = "UPDATE commission_payouts
                        SET status = 'paid', transaction_id = ?,
                            notes = ?, updated_at = NOW()
                        WHERE id = ? AND tenant_id = ? AND status = 'pending'";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$transactionId, $notes, $payoutId, $tenantId]);

                // Update commission ledger status via payout link table (fallback: no-op if none linked).
                $sql = "UPDATE mlm_commission_ledger
                        SET status = 'paid', paid_at = NOW(), updated_at = NOW()
                        WHERE id IN (SELECT commission_id FROM commission_payout_commissions WHERE payout_id = ?)";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$payoutId]);

                // Wallet Integration: If payout method is 'wallet', credit the associate's wallet
                if (strtolower($method) === 'wallet') {
                    $walletSql = "UPDATE wallet_points
                                  SET points_balance = points_balance + ?,
                                      total_earned = total_earned + ?,
                                      commission_earnings = commission_earnings + ?,
                                      updated_at = NOW()
                                  WHERE user_id = ?";
                    $walletStmt = $this->db->prepare($walletSql);
                    $walletStmt->execute([
                        $payout['amount'],
                        $payout['amount'],
                        $payout['amount'],
                        $payout['associate_id']
                    ]);
                    if ($walletStmt->rowCount() !== 1) {
                        throw new \Exception('Payout wallet UPDATE matched 0 rows for user ' . $payout['associate_id'] . ' - payout aborted; no fake ledger row');
                    }

                    // Fetch the updated balance to record in transactions accurately
                    $walletStmt = $this->db->prepare("SELECT points_balance FROM wallet_points WHERE user_id = ?");
                    $walletStmt->execute([$payout['associate_id']]);
                    $walletData = $walletStmt->fetch();
                    $currentBalance = $walletData['points_balance'] ?? $payout['amount'];
                    $balanceBefore = $currentBalance - $payout['amount'];

                    $txnSql = "INSERT INTO wallet_transactions 
                               (user_id, transaction_type, transaction_category, amount, balance_before, balance_after, description, reference_id, reference_type, status, created_at)
                               VALUES (?, 'credit', 'commission', ?, ?, ?, ?, ?, 'payout', 'completed', NOW())";
                    $desc = "Commission payout #" . $payoutId;
                    $this->db->prepare($txnSql)->execute([
                        $payout['associate_id'],
                        $payout['amount'],
                        $balanceBefore,
                        $currentBalance,
                        $desc,
                        $payoutId
                    ]);
                }

                $this->db->commit();

                // Log activity
                $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'payout_processed', [
                    'payout_id' => $payoutId,
                    'amount' => $payout['amount'],
                    'method' => $method
                ]);

                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'Payout processed successfully'
                ]);
            } catch (\Throwable $e) {
                $this->db->rollBack();
                throw $e;
            }
        } catch (\Throwable $e) {
            $this->loggingService->error("Process Payout error: " . $e->getMessage());
            return $this->jsonError('Failed to process payout', 500);
        }
    }

    /**
     * Batch process payouts
     */
    public function batchProcess()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }

        try {
            $payoutIds = $_POST['payout_ids'] ?? [];
            $method = $_POST['payout_method'] ?? '';
            $notes = $_POST['notes'] ?? '';

            if (empty($payoutIds) || empty($method)) {
                return $this->jsonError('Invalid parameters', 400);
            }

            $results = [];
            $processed = 0;
            $failed = 0;

            foreach ($payoutIds as $payoutId) {
                try {
                    $result = $this->processSinglePayout((int)$payoutId, $method, $notes);
                    if ($result['success']) {
                        $processed++;
                    } else {
                        $failed++;
                    }
                    $results[] = $result;
                } catch (\Throwable $e) {
                    $failed++;
                    $results[] = ['payout_id' => $payoutId, 'success' => false, 'message' => $e->getMessage()];
                }
            }

            // Log batch activity
            $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'batch_payout_processed', [
                'processed' => $processed,
                'failed' => $failed,
                'method' => $method
            ]);

            return $this->jsonResponse([
                'success' => true,
                'message' => "Batch processing completed: {$processed} processed, {$failed} failed",
                'results' => $results
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error("Batch Process Payout error: " . $e->getMessage());
            return $this->jsonError('Failed to process batch payout', 500);
        }
    }

    /**
     * Create payout from approved commissions
     */
    public function create()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }

        try {
            $associateIds = $_POST['associate_ids'] ?? [];
            $includePending = (bool)($_POST['include_pending'] ?? false);

            if (empty($associateIds)) {
                return $this->jsonError('No users selected', 400);
            }

            $results = [];
            $created = 0;
            $failed = 0;

            foreach ($associateIds as $associateId) {
                try {
                    $result = $this->createPayoutForAssociate((int)$associateId, $includePending);
                    if ($result['success']) {
                        $created++;
                    } else {
                        $failed++;
                    }
                    $results[] = $result;
                } catch (\Throwable $e) {
                    $failed++;
                    $results[] = ['associate_id' => $associateId, 'success' => false, 'message' => $e->getMessage()];
                }
            }

            // Log activity
            $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'payouts_created', [
                'created' => $created,
                'failed' => $failed
            ]);

            return $this->jsonResponse([
                'success' => true,
                'message' => "Payout creation completed: {$created} created, {$failed} failed",
                'results' => $results
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error("Create Payout error: " . $e->getMessage());
            return $this->jsonError('Failed to create payouts', 500);
        }
    }

    /**
     * Display payout analytics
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

            return $this->render('admin/payouts/analytics', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Payout Analytics error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load payout analytics');
            return $this->redirect('admin/payouts');
        }
    }

    /**
     * Get payout statistics
     */
    private function getPayoutStats(): array
    {
        try {
            $tenantId = (int)$this->tenantId();
            if ($tenantId <= 0) { $tenantId = 1; }
            $stats = [];

            // Total payouts
            $sql = "SELECT COUNT(*) as total, COALESCE(SUM(amount), 0) as total_amount
                    FROM commission_payouts WHERE tenant_id = ?";
            $result = $this->db->fetchOne($sql, [$tenantId]);
            $stats['total_payouts'] = (int)($result['total'] ?? 0);
            $stats['total_amount'] = (float)($result['total_amount'] ?? 0);

            // Pending payouts
            $sql = "SELECT COUNT(*) as total, COALESCE(SUM(amount), 0) as total_amount
                    FROM commission_payouts WHERE tenant_id = ? AND status = 'pending'";
            $result = $this->db->fetchOne($sql, [$tenantId]);
            $stats['pending_payouts'] = (int)($result['total'] ?? 0);
            $stats['pending_amount'] = (float)($result['total_amount'] ?? 0);

            // Processed/paid payouts
            $sql = "SELECT COUNT(*) as total, COALESCE(SUM(amount), 0) as total_amount
                    FROM commission_payouts WHERE tenant_id = ? AND status = 'paid'";
            $result = $this->db->fetchOne($sql, [$tenantId]);
            $stats['processed_payouts'] = (int)($result['total'] ?? 0);
            $stats['processed_amount'] = (float)($result['total_amount'] ?? 0);

            // This month's payouts
            $sql = "SELECT COUNT(*) as total, COALESCE(SUM(amount), 0) as total_amount
                    FROM commission_payouts
                    WHERE tenant_id = ?
                    AND MONTH(payout_date) = MONTH(CURRENT_DATE)
                    AND YEAR(payout_date) = YEAR(CURRENT_DATE)
                    AND status = 'paid'";
            $result = $this->db->fetchOne($sql, [$tenantId]);
            $stats['monthly_payouts'] = (int)($result['total'] ?? 0);
            $stats['monthly_amount'] = (float)($result['total_amount'] ?? 0);

            return $stats;
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Payout Stats error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get pending payouts
     */
    private function getPendingPayouts(): array
    {
        try {
            $tenantId = (int)$this->tenantId();
            if ($tenantId <= 0) { $tenantId = 1; }
            $sql = "SELECT p.*, u.name as associate_name, u.email as associate_email
                    FROM commission_payouts p
                    JOIN users u ON p.associate_id = u.id
                    WHERE p.tenant_id = ? AND p.status = 'pending'
                    ORDER BY p.created_at ASC
                    LIMIT 10";
            return $this->db->fetchAll($sql, [$tenantId]) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Pending Payouts error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get recent payouts
     */
    private function getRecentPayouts(): array
    {
        try {
            $tenantId = (int)$this->tenantId();
            if ($tenantId <= 0) { $tenantId = 1; }
            $sql = "SELECT p.*, u.name as associate_name, u.email as associate_email
                    FROM commission_payouts p
                    JOIN users u ON p.associate_id = u.id
                    WHERE p.tenant_id = ? AND p.status = 'paid'
                    ORDER BY p.payout_date DESC
                    LIMIT 10";
            return $this->db->fetchAll($sql, [$tenantId]) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Recent Payouts error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Process single payout
     */
    private function processSinglePayout(int $payoutId, string $method, string $notes): array
    {
        try {
            $this->db->beginTransaction();
            $sql = "SELECT * FROM commission_payouts WHERE id = ? AND status = 'pending' LIMIT 1 FOR UPDATE";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$payoutId]);
            $payout = $stmt->fetch();

            if (!$payout) {
                $this->db->rollBack();
                return ['payout_id' => $payoutId, 'success' => false, 'message' => 'Payout not found or already processed'];
            }

            $sql = "UPDATE commission_payouts
                    SET status = 'paid', notes = ?, updated_at = NOW()
                    WHERE id = ? AND status = 'pending'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$notes, $payoutId]);
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return ['payout_id' => $payoutId, 'success' => false, 'message' => 'Payout state changed'];
            }

            // Keep ledger in sync via link table (no-op if no links exist).
            $sql = "UPDATE mlm_commission_ledger
                    SET status = 'paid', paid_at = NOW(), updated_at = NOW()
                    WHERE id IN (SELECT commission_id FROM commission_payout_commissions WHERE payout_id = ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$payoutId]);

            $this->db->commit();
            return ['payout_id' => $payoutId, 'success' => true, 'message' => 'Payout processed successfully'];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['payout_id' => $payoutId, 'success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Create payout for associate
     */
    private function createPayoutForAssociate(int $associateId, bool $includePending): array
    {
        try {
            $tenantId = (int)$this->tenantId();
            if ($tenantId <= 0) { $tenantId = 1; }

            // Get approved commissions for associate (tenant-scoped, exclude already-linked/paid).
            $sql = "SELECT mcl.id, mcl.amount FROM mlm_commission_ledger mcl
                    WHERE mcl.tenant_id = ?
                      AND mcl.beneficiary_user_id = ?
                      AND mcl.status = 'approved'
                      AND NOT EXISTS (
                          SELECT 1 FROM commission_payout_commissions cpc
                          WHERE cpc.commission_id = mcl.id
                      )";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$tenantId, $associateId]);
            $commissions = $stmt->fetchAll() ?: [];

            if ($includePending) {
                // Also include pending commissions (tenant-scoped, not already linked).
                $sql = "SELECT mcl.id, mcl.amount FROM mlm_commission_ledger mcl
                        WHERE mcl.tenant_id = ?
                          AND mcl.beneficiary_user_id = ?
                          AND mcl.status = 'pending'
                          AND NOT EXISTS (
                              SELECT 1 FROM commission_payout_commissions cpc
                              WHERE cpc.commission_id = mcl.id
                          )";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$tenantId, $associateId]);
                $pendingCommissions = $stmt->fetchAll() ?: [];
                $commissions = array_merge($commissions, $pendingCommissions);
            }

            if (empty($commissions)) {
                return ['associate_id' => $associateId, 'success' => false, 'message' => 'No eligible commissions found'];
            }

            $totalAmount = array_sum(array_column($commissions, 'amount'));
            if ($totalAmount <= 0) {
                return ['associate_id' => $associateId, 'success' => false, 'message' => 'Commission total is zero'];
            }

            $this->db->beginTransaction();

            try {
                // Create payout record (commission_payouts.payout_date is NOT NULL).
                $sql = "INSERT INTO commission_payouts
                        (tenant_id, associate_id, amount, payout_date, status, created_at, updated_at)
                        VALUES (?, ?, ?, CURDATE(), 'pending', NOW(), NOW())";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$tenantId, $associateId, $totalAmount]);
                $payoutId = $this->db->lastInsertId();

                // Link commissions to payout
                foreach ($commissions as $commission) {
                    $sql = "INSERT INTO commission_payout_commissions (payout_id, commission_id)
                            VALUES (?, ?)";
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute([$payoutId, $commission['id']]);
                }

                $this->db->commit();

                return ['associate_id' => $associateId, 'success' => true, 'payout_id' => $payoutId, 'amount' => $totalAmount];
            } catch (\Throwable $e) {
                $this->db->rollBack();
                throw $e;
            }
        } catch (\Throwable $e) {
            return ['associate_id' => $associateId, 'success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get payout analytics
     */
    private function getPayoutAnalytics(): array
    {
        try {
            $analytics = [];

            // Payout trends (last 30 days)
            $sql = "SELECT DATE(payout_date) as date, COUNT(*) as count, COALESCE(SUM(amount), 0) as total
                    FROM commission_payouts
                    WHERE payout_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    GROUP BY DATE(payout_date)
                    ORDER BY date DESC";
            $analytics['trends'] = $this->db->fetchAll($sql) ?: [];

            // Payout status distribution (commission_payouts has no payment_method column)
            $sql = "SELECT status AS payment_method, COUNT(*) as count, COALESCE(SUM(amount), 0) as total
                    FROM commission_payouts
                    WHERE payout_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    GROUP BY status
                    ORDER BY total DESC";
            $analytics['methods'] = $this->db->fetchAll($sql) ?: [];

            // Top earning users
            $sql = "SELECT u.name, u.email, COUNT(p.id) as payout_count, COALESCE(SUM(p.amount), 0) as total_earned
                    FROM commission_payouts p
                    JOIN users u ON p.associate_id = u.id
                    WHERE p.status = 'paid'
                    GROUP BY u.id
                    ORDER BY total_earned DESC
                    LIMIT 10";
            $analytics['top_associates'] = $this->db->fetchAll($sql) ?: [];

            return $analytics;
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Payout Analytics error: " . $e->getMessage());
            return [];
        }
    }
}
