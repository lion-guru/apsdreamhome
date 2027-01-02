<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\LoggingService;
use App\Core\Database;
use Exception;

/**
 * Commission Controller - Custom MVC Implementation
 * Handles administrative commission operations: calculation, approval, and payouts
 */
class CommissionController extends AdminController
{
    private $loggingService;

    public function __construct()
    {
        parent::__construct();
        $this->loggingService = new LoggingService();
    }

    /**
     * Commission Dashboard
     */
    public function index()
    {
        $this->requireAdmin();
        try {
            $data = [
                'page_title' => 'Commission Management - APS Dream Home',
                'active_page' => 'commission',
                'commission_stats' => $this->getCommissionStats(),
                'pending_commissions' => $this->getPendingCommissions(),
                'recent_payouts' => $this->getRecentPayouts()
            ];

            return $this->render('admin/commission/index', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Commission Index error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load commission data');
            return $this->redirect('admin/dashboard');
        }
    }

    /**
     * Calculate Commissions
     */
    public function calculate()
    {
        $this->requireAdmin();
        try {
            $data = [
                'page_title' => 'Calculate Commissions - APS Dream Home',
                'active_page' => 'commission_calculate',
                'booking_list' => $this->getBookingsForCommission(),
                'calculation_rules' => $this->getCalculationRules()
            ];

            return $this->render('admin/commission/calculate', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Commission Calculate error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load commission calculation');
            return $this->redirect('admin/commission');
        }
    }

    /**
     * Process commission calculation
     */
    public function processCalculation()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'message' => 'Invalid request method'], 400);
        }

        try {
            $bookingIds = $_POST['booking_ids'] ?? [];
            $calculationRule = $_POST['calculation_rule'] ?? 'standard';

            if (empty($bookingIds)) {
                return $this->jsonResponse(['success' => false, 'message' => 'No bookings selected'], 400);
            }

            $results = [];
            foreach ($bookingIds as $bookingId) {
                $result = $this->calculateCommissionForBooking((int)$bookingId, $calculationRule);
                $results[] = $result;
            }

            return $this->jsonResponse([
                'success' => true,
                'message' => 'Commission calculation completed',
                'results' => $results
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error("Process Commission Calculation error: " . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'message' => 'Calculation failed'], 500);
        }
    }

    /**
     * Approve Commissions
     */
    public function approve($id = null)
    {
        $this->requireAdmin();
        try {
            $data = [
                'page_title' => 'Approve Commissions - APS Dream Home',
                'active_page' => 'commission_approve',
                'pending_approvals' => $this->getPendingApprovals(),
                'selected_commission_id' => $id !== null ? (int)$id : 0,
            ];

            return $this->render('admin/commission/approve', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Commission Approve error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load commission approvals');
            return $this->redirect('admin/commission');
        }
    }

    /**
     * Process commission approval
     */
    public function processApproval()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'message' => 'Invalid request method'], 400);
        }

        try {
            $commissionIds = $_POST['commission_ids'] ?? [];
            $action = $_POST['action'] ?? '';
            $notes = $_POST['notes'] ?? '';

            if (empty($commissionIds) || !in_array($action, ['approve', 'reject'])) {
                return $this->jsonResponse(['success' => false, 'message' => 'Invalid parameters'], 400);
            }

            $results = [];
            foreach ($commissionIds as $commissionId) {
                $result = $this->processCommissionApproval((int)$commissionId, $action, $notes);
                $results[] = $result;
            }

            return $this->jsonResponse([
                'success' => true,
                'message' => $action === 'approve' ? 'Commission approval completed' : 'Commission rejection completed',
                'results' => $results
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error("Process Commission Approval error: " . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'message' => 'Approval failed'], 500);
        }
    }

    /**
     * Payout Management
     */
    public function payout()
    {
        $this->requireAdmin();
        try {
            $data = [
                'page_title' => 'Commission Payouts - APS Dream Home',
                'active_page' => 'commission_payout',
                'approved_commissions' => $this->getApprovedCommissions(),
                'payout_history' => $this->getPayoutHistory()
            ];

            return $this->render('admin/commission/payout', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Commission Payout error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load payout data');
            return $this->redirect('admin/commission');
        }
    }

    /**
     * Process payout
     */
    public function processPayout()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'message' => 'Invalid request method'], 400);
        }

        // Role-based payout authorization: finance/executive roles can process manual payouts.
        $userRole = $_SESSION['admin_role'] ?? $_SESSION['role'] ?? 'admin';
        $allowedPayoutRoles = ['super_admin','ceo','cfo','coo','finance_director','finance_head','finance_manager','senior_accountant','accountant','admin'];
        if (!in_array(strtolower($userRole), $allowedPayoutRoles, true)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Your role is not authorized to process payouts.'], 403);
        }

        try {
            $commissionIds = $_POST['commission_ids'] ?? [];
            $payoutMethod = trim((string)($_POST['payout_method'] ?? 'bank_transfer'));
            $paymentRef = trim((string)($_POST['payment_ref'] ?? $_POST['transaction_id'] ?? ''));

            if (empty($commissionIds)) {
                return $this->jsonResponse(['success' => false, 'message' => 'No commissions selected'], 400);
            }
            if ($paymentRef === '') {
                return $this->jsonResponse(['success' => false, 'message' => 'UTR/reference is required for manual payout'], 400);
            }

            $manualBatchId = $this->ensureManualPayoutBatch($paymentRef);
            $results = [];
            foreach ($commissionIds as $commissionId) {
                $result = $this->processCommissionPayout((int)$commissionId, $payoutMethod, $paymentRef, $manualBatchId);
                $results[] = $result;
            }

            $failed = array_values(array_filter($results, static fn($r) => empty($r['success'])));
            if (!empty($failed)) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'Some payouts failed: ' . ($failed[0]['message'] ?? 'unknown error'),
                    'results' => $results
                ], 400);
            }

            return $this->jsonResponse([
                'success' => true,
                'message' => 'Payout(s) marked paid with manual UTR/reference',
                'results' => $results
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error("Process Payout error: " . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'message' => 'Payout failed'], 500);
        }
    }

    /**
     * Commission Reports
     */
    public function reports()
    {
        $this->requireAdmin();
        try {
            $data = [
                'page_title' => 'Commission Reports - APS Dream Home',
                'active_page' => 'commission_reports',
                'report_data' => $this->getCommissionReportData()
            ];

            return $this->render('admin/commission/reports', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Commission Reports error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load commission reports');
            return $this->redirect('admin/commission');
        }
    }

    /**
     * Get commission statistics
     */
    private function getCommissionStats(): array
    {
        try {
            $stats = [];

            $tenantId = (int)$this->tenantId();
            if ($tenantId <= 0) { $tenantId = 1; }
            // Total commissions
            $sql = "SELECT 
                        COUNT(*) as total_commissions,
                        COALESCE(SUM(amount), 0) as total_amount,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count,
                        SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_count
                    FROM mlm_commission_ledger WHERE tenant_id = ?";
            $result = $this->db->fetchOne($sql, [$tenantId]) ?: [];
            $stats = array_merge($stats, $result);

            // This month's commissions
            $sql = "SELECT 
                        COUNT(*) as this_month_count,
                        COALESCE(SUM(amount), 0) as this_month_amount
                    FROM mlm_commission_ledger
                    WHERE tenant_id = ? AND MONTH(created_at) = MONTH(CURRENT_DATE) 
                    AND YEAR(created_at) = YEAR(CURRENT_DATE)";
            $result = $this->db->fetchOne($sql, [$tenantId]) ?: [];
            $stats['this_month_count'] = (int)($result['this_month_count'] ?? 0);
            $stats['this_month_amount'] = (float)($result['this_month_amount'] ?? 0);

            return $stats;
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Commission Stats error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get pending commissions
     */
    private function getPendingCommissions(): array
    {
        try {
            $tenantId = (int)$this->tenantId(); if ($tenantId <= 0) { $tenantId = 1; }
            $sql = "SELECT mcl.*, u.name as associate_name, u.email as associate_email,
                           b.booking_number, p.title as property_title
                    FROM mlm_commission_ledger mcl
                    JOIN users u ON mcl.beneficiary_user_id = u.id
                    LEFT JOIN bookings b ON mcl.booking_id = b.id
                    LEFT JOIN properties p ON b.property_id = p.id
                    WHERE mcl.status = 'pending' AND mcl.tenant_id = ?
                    ORDER BY mcl.created_at DESC
                    LIMIT 20";
            return $this->db->fetchAll($sql, [$tenantId]) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Pending Commissions error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get recent payouts
     */
    private function getRecentPayouts(): array
    {
        try {
            $tenantId = (int)$this->tenantId(); if ($tenantId <= 0) { $tenantId = 1; }
            $sql = "SELECT mcl.*, u.name as associate_name, u.email as associate_email,
                           mcl.paid_at
                    FROM mlm_commission_ledger mcl
                    JOIN users u ON mcl.beneficiary_user_id = u.id
                    WHERE mcl.status = 'paid' AND mcl.paid_at IS NOT NULL AND mcl.tenant_id = ?
                    ORDER BY mcl.paid_at DESC
                    LIMIT 10";
            return $this->db->fetchAll($sql, [$tenantId]) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Recent Payouts error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get bookings for commission calculation
     */
    private function getBookingsForCommission(): array
    {
        try {
            $sql = "SELECT b.*, u.name as associate_name, p.title as property_title
                    FROM bookings b
                    LEFT JOIN users u ON b.associate_id = u.id
                    LEFT JOIN properties p ON b.property_id = p.id
                    WHERE b.status = 'confirmed' 
                    AND b.id NOT IN (
                        SELECT DISTINCT booking_id 
                        FROM mlm_commission_ledger 
                        WHERE booking_id IS NOT NULL
                    )
                    ORDER BY b.created_at DESC
                    LIMIT 50";
            return $this->db->fetchAll($sql) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Bookings For Commission error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get calculation rules
     */
    private function getCalculationRules(): array
    {
        try {
            $sql = "SELECT * FROM commission_calculation_rules WHERE is_active = 1 ORDER BY priority";
            return $this->db->fetchAll($sql) ?: [];
        } catch (\Throwable $e) {
            // Gracefully handle missing table/schema drift.
            $this->loggingService->warning("Get Calculation Rules unavailable: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Calculate commission for booking
     */
    private function calculateCommissionForBooking(int $bookingId, string $rule): array
    {
        try {
            // Get booking details
            $booking = $this->db->fetchOne(
                "SELECT b.*, u.id as associate_id, u.mlm_rank
                 FROM bookings b
                 LEFT JOIN users u ON b.associate_id = u.id
                 WHERE b.id = ? LIMIT 1",
                [$bookingId]
            );

            if (!$booking || empty($booking['associate_id'])) {
                return ['success' => false, 'message' => 'Invalid booking or no associate assigned'];
            }

            $existing = $this->db->fetchOne(
                "SELECT id FROM mlm_commission_ledger WHERE booking_id = ? AND status != 'cancelled' LIMIT 1",
                [$bookingId]
            );
            if ($existing) {
                return [
                    'success' => true,
                    'commission_id' => (int)$existing['id'],
                    'amount' => 0.0,
                    'message' => 'Commission already exists for this booking'
                ];
            }

            // Get commission rate based on rule and associate rank
            $commissionRate = $this->getCommissionRate($rule, (string)($booking['mlm_rank'] ?? ''));
            $saleAmount = (float)($booking['total_amount'] ?? 0);
            $commissionAmount = round($saleAmount * ($commissionRate / 100), 2);
            if ($commissionAmount <= 0) {
                return ['success' => false, 'message' => 'Commission amount is zero; check rule/rate'];
            }

            $ledgerService = new \App\Services\MLM\CommissionLedgerService($this->db->getConnection());
            $commissionId = $ledgerService->writeLedger(
                (int)$booking['associate_id'],
                (int)$booking['associate_id'],
                $saleAmount,
                (float)$commissionRate,
                $commissionAmount,
                'manual_admin',
                0,
                $bookingId,
                0,
                'Manual commission calculation rule: ' . substr((string)$rule, 0, 100),
                false
            );

            $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'commission_calculated', [
                'commission_id' => $commissionId,
                'booking_id' => $bookingId,
                'amount' => $commissionAmount,
                'rule' => $rule,
            ]);

            return [
                'success' => true,
                'commission_id' => (int)$commissionId,
                'amount' => $commissionAmount,
                'message' => 'Commission calculated successfully'
            ];
        } catch (\Throwable $e) {
            $this->loggingService->error("Calculate Commission For Booking error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Calculation failed'];
        }
    }

    /**
     * Get commission rate
     */
    private function getCommissionRate(string $rule, string $rank): float
    {
        try {
            $sql = "SELECT rate_percentage
                    FROM commission_calculation_rules
                    WHERE rule_name = ? AND mlm_rank = ? AND is_active = 1
                    LIMIT 1";
            $result = $this->db->fetchOne($sql, [$rule, $rank]);
            return (float)($result['rate_percentage'] ?? 5.0); // Default 5%
        } catch (\Throwable $e) {
            $this->loggingService->warning("Get Commission Rate fallback used: " . $e->getMessage());
            return 5.0;
        }
    }

    /**
     * Get pending approvals
     */
    private function getPendingApprovals(): array
    {
        try {
            $tenantId = (int)$this->tenantId(); if ($tenantId <= 0) { $tenantId = 1; }
            $sql = "SELECT mcl.*, u.name as associate_name, u.email as associate_email,
                           b.booking_number, p.title as property_title
                    FROM mlm_commission_ledger mcl
                    JOIN users u ON mcl.beneficiary_user_id = u.id
                    LEFT JOIN bookings b ON mcl.booking_id = b.id
                    LEFT JOIN properties p ON b.property_id = p.id
                    WHERE mcl.status = 'pending' AND mcl.tenant_id = ?
                    ORDER BY mcl.created_at ASC";
            return $this->db->fetchAll($sql, [$tenantId]) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Pending Approvals error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Process commission approval
     */
    private function processCommissionApproval(int $commissionId, string $action, string $notes): array
    {
        try {
            // NOTE: mlm_commission_ledger.status enum has no 'rejected' value;
            // rejected commissions are stored as 'cancelled' (same convention
            // as Api\AdminMobileController which maps rejected => cancelled).
            $status = $action === 'approve' ? 'approved' : 'cancelled';

            $tenantId = (int)$this->tenantId(); if ($tenantId <= 0) { $tenantId = 1; }
            $stmt = $this->db->prepare(
                "UPDATE mlm_commission_ledger
                 SET status = ?, notes = ?, approved_by = ?, updated_at = NOW()
                 WHERE id = ? AND tenant_id = ? AND status = 'pending'"
            );
            $stmt->execute([$status, $notes, $_SESSION['user_id'] ?? 0, $commissionId, $tenantId]);
            $changed = method_exists($stmt, 'rowCount') ? $stmt->rowCount() : 0;

            if ($changed > 0) {
                $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'commission_' . $action, [
                    'commission_id' => $commissionId,
                    'notes' => $notes
                ]);

                return [
                    'success' => true,
                    'commission_id' => $commissionId,
                    'status' => $status,
                    'message' => "Commission {$action}d successfully"
                ];
            }

            return ['success' => false, 'commission_id' => $commissionId, 'message' => 'Commission not pending or not found'];
        } catch (\Throwable $e) {
            $this->loggingService->error("Process Commission Approval error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Approval failed'];
        }
    }

    /**
     * Get approved commissions
     */
    private function getApprovedCommissions(): array
    {
        try {
            $tenantId = (int)$this->tenantId(); if ($tenantId <= 0) { $tenantId = 1; }
            $sql = "SELECT mcl.*, u.name as associate_name, u.email as associate_email,
                           ass.bank_account, ass.bank_ifsc as ifsc_code
                    FROM mlm_commission_ledger mcl
                    JOIN users u ON mcl.beneficiary_user_id = u.id
                    LEFT JOIN associates ass ON ass.user_id = u.id
                    WHERE mcl.status = 'approved' AND (mcl.paid_at IS NULL OR mcl.paid_at = '') AND mcl.tenant_id = ?
                    ORDER BY mcl.created_at ASC";
            return $this->db->fetchAll($sql, [$tenantId]) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Approved Commissions error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get payout history
     */
    private function getPayoutHistory(): array
    {
        try {
            $tenantId = (int)$this->tenantId(); if ($tenantId <= 0) { $tenantId = 1; }
            $sql = "SELECT mcl.*, u.name as associate_name, u.email as associate_email
                    FROM mlm_commission_ledger mcl
                    JOIN users u ON mcl.beneficiary_user_id = u.id
                    WHERE mcl.status = 'paid' AND mcl.paid_at IS NOT NULL AND mcl.tenant_id = ?
                    ORDER BY mcl.paid_at DESC
                    LIMIT 20";
            return $this->db->fetchAll($sql, [$tenantId]) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Payout History error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Process commission payout
     */
    private function processCommissionPayout(int $commissionId, string $payoutMethod, string $paymentRef = '', ?int $manualBatchId = null): array
    {
        try {
            $this->db->beginTransaction();
            $tenantId = (int)$this->tenantId();
            if ($tenantId <= 0) { $tenantId = 1; }

            $commission = $this->db->fetchOne(
                "SELECT * FROM mlm_commission_ledger WHERE id = ? AND tenant_id = ? AND status = 'approved' LIMIT 1 FOR UPDATE",
                [$commissionId, $tenantId]
            );

            if (!$commission) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Commission not found or not approved'];
            }

            $upd = $this->db->prepare(
                "UPDATE mlm_commission_ledger
                 SET status = 'paid', paid_at = NOW(), updated_at = NOW()
                 WHERE id = ? AND tenant_id = ? AND status = 'approved'"
            );
            $upd->execute([$commissionId, $tenantId]);
            $changed = method_exists($upd, 'rowCount') ? $upd->rowCount() : 0;
            if ($changed <= 0) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Commission payout state changed; refresh and retry'];
            }

            $payoutRef = $paymentRef !== '' ? $paymentRef : ('COMM-' . (int)$commissionId . '-' . date('YmdHis'));
            $this->db->insert('commission_payouts', [
                'associate_id' => (int)$commission['beneficiary_user_id'],
                'amount' => (float)$commission['amount'],
                'payout_date' => date('Y-m-d'),
                'status' => 'paid',
                'transaction_id' => $payoutRef,
                'notes' => 'Manual payout via commission-manage (' . substr((string)$payoutMethod, 0, 40) . '); ref=' . substr($payoutRef, 0, 80),
                'tenant_id' => (int)($commission['tenant_id'] ?? $this->tenantId()),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $payoutId = (int)$this->db->lastInsertId();
            if ($payoutId > 0) {
                $link = $this->db->prepare("INSERT INTO commission_payout_commissions (payout_id, commission_id) VALUES (?, ?)");
                $link->execute([$payoutId, $commissionId]);
            }

            // Canonical bridge: record manual paid payout in payout_batches/payout_entries (UTR/reference audit trail).
            try {
                $this->recordManualPayoutEntry($manualBatchId, $commission, $commissionId, $payoutRef, $payoutMethod);
            } catch (\Throwable $e) {
                // Do not break manual payout if canonical batch write fails; legacy+ledger+split are already recorded.
                $this->loggingService->error('Manual payout canonical bridge failed: ' . $e->getMessage());
            }

            // Mirror payout into booking commission split so split/ledger do not diverge.
            try {
                $bookingId = (int)($commission['booking_id'] ?? 0);
                $beneficiary = (int)($commission['beneficiary_user_id'] ?? 0);
                if ($bookingId > 0 && $beneficiary > 0) {
                    $spl = $this->db->prepare(
                        "UPDATE booking_commission_splits
                         SET status = 'paid', payment_reference = ?, updated_at = NOW()
                         WHERE booking_id = ? AND beneficiary_user_id = ? AND status = 'pending'"
                    );
                    $spl->execute([$payoutRef, $bookingId, $beneficiary]);
                }
            } catch (\Throwable $e) {
                $this->loggingService->error('Commission payout split mirror failed: ' . $e->getMessage());
            }

            $this->db->commit();

            $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'commission_paid', [
                'commission_id' => $commissionId,
                'amount' => $commission['amount'],
                'payout_method' => $payoutMethod,
                'payment_ref' => $payoutRef,
            ]);

            return [
                'success' => true,
                'commission_id' => $commissionId,
                'amount' => (float)$commission['amount'],
                'payment_ref' => $payoutRef,
                'message' => 'Payout marked paid with UTR/reference'
            ];
        } catch (\Throwable $e) {
            try { $this->db->rollBack(); } catch (\Throwable $ignored) {}
            $this->loggingService->error("Process Commission Payout error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Payout failed'];
        }
    }

    private function ensureManualPayoutBatch(string $paymentRef): ?int
    {
        try {
            $tenantId = (int)$this->tenantId();
            if ($tenantId <= 0) { $tenantId = 1; }
            $name = 'Manual Commission Payouts ' . date('Y-m-d');
            $existing = $this->db->prepare("SELECT id FROM payout_batches WHERE batch_name = ? AND tenant_id = ? AND status IN ('draft','pending_approval','approved','processing') ORDER BY id DESC LIMIT 1");
            $existing->execute([$name, $tenantId]);
            $id = (int)($existing->fetchColumn() ?: 0);
            if ($id > 0) {
                return $id;
            }
            $ins = $this->db->prepare("INSERT INTO payout_batches (tenant_id, batch_name, batch_type, total_entries, total_amount, status, period_from, period_to, notes, created_by, created_at, updated_at) VALUES (?, ?, 'commission', 0, 0.00, 'processing', CURDATE(), CURDATE(), ?, ?, NOW(), NOW())");
            $ins->execute([$tenantId, $name, 'Auto-created for manual commission payouts (UTR/manual settlement).', (int)($_SESSION['user_id'] ?? 0)]);
            $newId = (int)$this->db->lastInsertId();
            return $newId > 0 ? $newId : null;
        } catch (\Throwable $e) {
            $this->loggingService->error('ensureManualPayoutBatch failed: ' . $e->getMessage());
            return null;
        }
    }

    private function recordManualPayoutEntry(?int $batchId, array $commission, int $commissionId, string $payoutRef, string $payoutMethod): void
    {
        if (!$batchId) {
            return;
        }
        $tenantId = (int)($commission['tenant_id'] ?? $this->tenantId());
        if ($tenantId <= 0) { $tenantId = 1; }
        $beneficiary = (int)($commission['beneficiary_user_id'] ?? 0);
        $amount = (float)($commission['amount'] ?? 0);
        $name = null;
        try {
            $u = $this->db->prepare("SELECT name FROM users WHERE id = ? LIMIT 1");
            $u->execute([$beneficiary]);
            $name = $u->fetchColumn() ?: null;
        } catch (\Throwable $ignored) {}
        $ins = $this->db->prepare("INSERT INTO payout_entries (tenant_id, batch_id, ledger_id, beneficiary_user_id, beneficiary_name, commission_type, amount, tds_amount, admin_fee, net_amount, payment_method, payment_reference, utr_number, paid_at, status, notes, created_at, processed_at) VALUES (?, ?, ?, ?, ?, ?, ?, 0.00, 0.00, ?, ?, ?, ?, NOW(), 'completed', ?, NOW(), NOW())");
        $note = 'Manual commission payout via commission-manage; UTR/ref recorded by admin.';
        $ins->execute([$tenantId, $batchId, $commissionId, $beneficiary, $name, (string)($commission['commission_type'] ?? 'manual'), $amount, $amount, substr($payoutMethod, 0, 20), $payoutRef, $payoutRef, $note]);
        $upd = $this->db->prepare("UPDATE payout_batches SET total_entries = total_entries + 1, total_amount = total_amount + ?, status = CASE WHEN status = 'draft' THEN 'processing' ELSE status END, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
        $upd->execute([$amount, $batchId, $tenantId]);
    }

    /**
     * Get commission report data
     */
    private function getCommissionReportData(): array
    {
        try {
            $tenantId = (int)$this->tenantId(); if ($tenantId <= 0) { $tenantId = 1; }
            $data = [];

            // Monthly commission trends
            $sql = "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, 
                           COUNT(*) as count, 
                           COALESCE(SUM(amount), 0) as total
                    FROM mlm_commission_ledger
                    WHERE status = 'paid' AND tenant_id = ?
                    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                    ORDER BY month DESC
                    LIMIT 12";
            $data['monthly_trends'] = $this->db->fetchAll($sql, [$tenantId]) ?: [];

            // Top performers
            $sql = "SELECT u.name, u.email, 
                           COALESCE(SUM(mcl.amount), 0) as total_commission,
                           COUNT(mcl.id) as commission_count
                    FROM users u
                    LEFT JOIN mlm_commission_ledger mcl ON u.id = mcl.beneficiary_user_id AND mcl.status = 'paid' AND mcl.tenant_id = ?
                    WHERE u.role = 'associate'
                    GROUP BY u.id
                    ORDER BY total_commission DESC
                    LIMIT 10";
            $data['top_performers'] = $this->db->fetchAll($sql, [$tenantId]) ?: [];

            // Commission by type
            $sql = "SELECT commission_type, COUNT(*) as count, COALESCE(SUM(amount), 0) as total
                    FROM mlm_commission_ledger
                    WHERE status = 'paid' AND tenant_id = ?
                    GROUP BY commission_type
                    ORDER BY total DESC";
            $data['by_type'] = $this->db->fetchAll($sql, [$tenantId]) ?: [];

            return $data;
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Commission Report Data error: " . $e->getMessage());
            return [];
        }
    }
}
