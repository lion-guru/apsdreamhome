<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\TaxPlanningService;
use Exception;

class TaxPlanningController extends AdminController
{
    protected $taxService;

    public function __construct()
    {
        parent::__construct();
        $this->taxService = new TaxPlanningService();
    }

    public function index()
    {
        $this->requireAdmin();
        try {
            $fy = $_GET['fy'] ?? $this->taxService->currentFinancialYear();
            $summary = $this->taxService->getProfitSummary($fy);
            $schedule = $this->taxService->getSchedule($fy);
            $stats = $this->taxService->getStats($fy);
            $tds = $this->taxService->getTdsSummary($fy);
            return $this->render('admin/tax_planning/index', [
                'page_title' => 'Tax Planning - APS Dream Home',
                'active_page' => 'tax_planning',
                'fy' => $fy,
                'summary' => $summary,
                'schedule' => $schedule,
                'stats' => $stats,
                'tds' => $tds,
            ]);
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Failed: ' . $e->getMessage());
            return $this->redirect('/admin/accounting');
        }
    }

    public function generate()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->jsonError('Invalid request', 400);
        try {
            $fy = $_POST['financial_year'] ?? $this->taxService->currentFinancialYear();
            $result = $this->taxService->generateSchedule($fy);
            return $this->jsonResponse(['success' => true, 'message' => 'Schedule generated', 'created' => $result['created'], 'redirect' => BASE_URL . '/admin/tax-planning?fy=' . urlencode($fy)]);
        } catch (\Throwable $e) {
            return $this->jsonError('Failed: ' . $e->getMessage(), 500);
        }
    }

    public function recordPayment($id)
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->jsonError('Invalid request', 400);
        try {
            $amount = (float)($_POST['amount'] ?? 0);
            $challan = trim((string)($_POST['challan_ref'] ?? ''));
            $notes = trim((string)($_POST['notes'] ?? ''));
            $mode = strtolower(trim((string)($_POST['payment_mode'] ?? '')));
            if ($mode !== '' && $mode !== 'cash' && $challan === '') {
                return $this->jsonError('Challan/reference required for non-cash tax payment', 400);
            }
            $ok = $this->taxService->recordPayment((int)$id, $amount, $challan, $notes);
            if (!$ok) return $this->jsonError('Invalid payment details', 400);
            // Best-effort cashbook trail
            try {
                $voucherNo = 'TAXPLAN-' . (int)$id . '-' . date('Ymd');
                $exists = $this->db->fetch("SELECT id FROM daily_cash_book WHERE reference_type = 'tax_planning' AND voucher_number = ? LIMIT 1", [$voucherNo]);
                if (!$exists) {
                    $this->db->insert('daily_cash_book', [
                        'tenant_id' => (int)$this->tenantId() ?: 1,
                        'transaction_date' => date('Y-m-d'),
                        'transaction_type' => 'payment',
                        'category' => 'tax_planning',
                        'amount' => $amount,
                        'payment_mode' => $mode ?: null,
                        'reference_type' => 'tax_planning',
                        'reference_id' => (int)$id,
                        'description' => mb_substr('Tax planning payment #' . (int)$id . ($challan !== '' ? ' | challan=' . $challan : '') . ($notes !== '' ? ' | ' . $notes : ''), 0, 500),
                        'voucher_number' => $voucherNo,
                        'recorded_by' => (int)($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0) ?: null,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            } catch (\Throwable $e) {
                error_log('TaxPlanningController::recordPayment cashbook: ' . $e->getMessage());
            }
            return $this->jsonResponse(['success' => true, 'message' => 'Payment recorded', 'redirect' => BASE_URL . '/admin/tax-planning']);
        } catch (\Throwable $e) {
            return $this->jsonError('Failed: ' . $e->getMessage(), 500);
        }
    }
}
