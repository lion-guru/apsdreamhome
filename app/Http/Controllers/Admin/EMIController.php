<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\LoggingService;
use App\Core\Database;
use Exception;

/**
 * EMI Controller - Custom MVC Implementation
 * Handles EMI plans management in the Admin panel
 */
class EMIController extends AdminController
{
    private $loggingService;

    public function __construct()
    {
        parent::__construct();
        $this->loggingService = new LoggingService();

        // Register middlewares
        $this->middleware('csrf', ['only' => ['store', 'update', 'destroy']]);
    }

    /**
     * Show EMI plans list
     */
        /**
     * Company EMI policy — read from service_configs (group emi_policy).
     * Never fabricate: missing/invalid values fall back to the stated defaults.
     */
    protected function getEmiPolicy(): array
    {
        $rows = $this->db->fetchAll("SELECT config_key, config_value FROM service_configs WHERE group_name = 'emi_policy' AND tenant_id = ?", [(int)$this->tenantId()]);
        $cfg = [];
        foreach ($rows as $r) $cfg[$r['config_key']] = $r['config_value'];
        return [
            'min_down_payment_pct'    => max(0, (float)($cfg['min_down_payment_pct'] ?? 20)),
            'max_tenure_months'       => max(1, (int)($cfg['max_tenure_months'] ?? 120)),
            'default_interest_rate'   => max(0, (float)($cfg['default_interest_rate'] ?? 8.5)),
            'grace_period_days'       => max(0, (int)($cfg['grace_period_days'] ?? 5)),
            'penalty_rate_pa'         => max(0, (float)($cfg['penalty_rate_pa'] ?? 18)),
            'interest_free_months'    => max(0, (int)($cfg['interest_free_months'] ?? 36)),
            'foreclosure_fee_pct'     => max(0, (float)($cfg['foreclosure_fee_pct'] ?? 2)),
            'prepayment_discount_pct' => max(0, (float)($cfg['prepayment_discount_pct'] ?? 1)),
            'calculation_method'      => (string)($cfg['calculation_method'] ?? 'reducing_balance'),
            'policy_version'          => (string)($cfg['policy_version'] ?? '1.0'),
            'effective_from'          => (string)($cfg['effective_from'] ?? ''),
            'terms_reference'         => (string)($cfg['terms_reference'] ?? ''),
        ];
    }
    public function index()
    {
        try {
            $search = trim((string)($_GET['search'] ?? ''));
            $status = (string)($_GET['status'] ?? '');
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = 20;
            $offset = ($page - 1) * $perPage;
            $tid = (int)$this->tenantId();

            $where = ['1=1'];
            $params = [];
            if ($tid > 1) { $where[] = 'e.tenant_id = ?'; $params[] = $tid; }
            if ($search !== '') { $where[] = '(u.name LIKE ? OR pb.booking_number LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
            if ($status !== '') { $where[] = 'e.status = ?'; $params[] = $status; }
            $w = implode(' AND ', $where);

            $sql = "SELECT e.*, u.name AS customer_name, pb.booking_number,
                           p.title AS property_title,
                           (SELECT COUNT(*) FROM booking_payment_schedules s WHERE s.booking_id = e.booking_id) AS payment_count,
                           (SELECT COALESCE(SUM(s.paid_amount),0) FROM booking_payment_schedules s WHERE s.booking_id = e.booking_id) AS paid_amount
                    FROM emi_plans e
                    LEFT JOIN users u ON e.customer_id = u.id
                    LEFT JOIN plot_bookings pb ON e.booking_id = pb.id
                    LEFT JOIN properties p ON e.property_id = p.id
                    WHERE $w ORDER BY e.created_at DESC LIMIT $perPage OFFSET $offset";
            $emiPlans = $this->db->fetchAll($sql, $params) ?: [];
            $total = (int)($this->db->fetchRow("SELECT COUNT(*) n FROM emi_plans e LEFT JOIN users u ON e.customer_id=u.id LEFT JOIN plot_bookings pb ON e.booking_id=pb.id WHERE $w", $params)['n'] ?? 0);

            return $this->render('admin/emi/index', [
                'page_title' => 'EMI Plans - APS Dream Home',
                'active_page' => 'emi',
                'emi_plans' => $emiPlans,
                'total' => $total,
                'page' => $page,
                'total_pages' => max(1, (int)ceil($total / $perPage)),
                'filters' => ['search' => $search, 'status' => $status],
                'emi_policy' => $this->getEmiPolicy(),
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error('EMI Index error: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to load EMI plans');
            return $this->redirect('admin/dashboard');
        }
    }

        public function create()
    {
        try {
            $tid = (int)$this->tenantId();
            $sql = "SELECT pb.id, pb.booking_number, pb.total_plot_value AS total_amount,
                           COALESCE(pb.customer_name, u.name) AS customer_name,
                           pb.customer_id, p.plot_number
                    FROM plot_bookings pb
                    LEFT JOIN users u ON pb.customer_id = u.id
                    LEFT JOIN plots p ON p.id = pb.plot_id
                    WHERE NOT EXISTS (SELECT 1 FROM emi_plans e WHERE e.booking_id = pb.id)";
            $params = [];
            if ($tid > 1) { $sql .= " AND pb.tenant_id = ?"; $params[] = $tid; }
            $sql .= " ORDER BY pb.created_at DESC";
            $bookings = $this->db->fetchAll($sql, $params) ?: [];

            return $this->render('admin/emi/create', [
                'page_title' => 'Create EMI Plan - APS Dream Home',
                'active_page' => 'emi',
                'bookings' => $bookings,
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error('EMI Create error: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to load EMI form');
            return $this->redirect('admin/emi');
        }
    }

        public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->jsonError('Invalid request method', 400);
        try {
            $d = $_POST;
            foreach (['booking_id','total_amount','down_payment','tenure_months'] as $f) {
                if (empty($d[$f])) return $this->jsonError(ucfirst(str_replace('_',' ',$f)) . ' is required', 400);
            }
            $policy = $this->getEmiPolicy();
            $bid = (int)$d['booking_id'];
            $total = (float)$d['total_amount'];
            $down = (float)$d['down_payment'];
            $rate = (float)($d['interest_rate'] !== '' ? $d['interest_rate'] : $policy['default_interest_rate']);
            $months = (int)$d['tenure_months'];
            if ($bid <= 0 || $total <= 0 || $down < 0 || $months <= 0) return $this->jsonError('Invalid input values', 400);
            if ($down >= $total) return $this->jsonError('Down payment must be less than total amount', 400);
            if ($months > $policy['max_tenure_months']) return $this->jsonError('Tenure exceeds company policy maximum (' . $policy['max_tenure_months'] . ' months)', 400);
            if ($down < $total * $policy['min_down_payment_pct'] / 100) return $this->jsonError('Down payment below company policy minimum (' . $policy['min_down_payment_pct'] . '%)', 400);

            $tid = (int)$this->tenantId();
            $bSql = "SELECT pb.*, COALESCE(pb.customer_name, u.name) AS cname FROM plot_bookings pb LEFT JOIN users u ON pb.customer_id=u.id WHERE pb.id = ?";
            $bParams = [$bid];
            if ($tid > 1) { $bSql .= " AND pb.tenant_id = ?"; $bParams[] = $tid; }
            $booking = $this->db->fetchRow($bSql, $bParams);
            if (!$booking) return $this->jsonError('Booking not found', 404);
            if ((int)($this->db->fetchRow("SELECT COUNT(*) n FROM emi_plans WHERE booking_id = ?", [$bid])['n'] ?? 0) > 0) {
                return $this->jsonError('EMI plan already exists for this booking', 400);
            }

            $loan = $total - $down;
            $r = $rate / 12 / 100;
            $emi = $r > 0 ? $loan * $r * pow(1+$r,$months) / (pow(1+$r,$months)-1) : $loan / $months;
            $start = date('Y-m-d');
            $end = date('Y-m-d', strtotime("+$months months"));

            $this->db->beginTransaction();
            $planId = (int)$this->db->insert('emi_plans', [
                'booking_id' => $bid,
                'customer_id' => (int)$booking['customer_id'],
                'property_id' => null,
                'total_amount' => $total,
                'interest_rate' => $rate,
                'tenure_months' => $months,
                'emi_amount' => round($emi, 2),
                'down_payment' => $down,
                'start_date' => $start,
                'end_date' => $end,
                'status' => 'active',
                'created_by' => $this->getUserId(),
                'tenant_id' => $tid,
            ]);
            $this->createEMISchedule($planId, $bid, (int)$booking['customer_id'], round($emi,2), $months, $tid);
            $this->db->commit();

            $this->loggingService->logUserActivity($this->getUserId(), 'emi_plan_created', ['emi_plan_id'=>$planId,'booking_id'=>$bid,'total_amount'=>$total]);
            return $this->jsonResponse(['success'=>true,'message'=>'EMI plan created successfully','emi_plan_id'=>$planId]);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            $this->loggingService->error('EMI Store error: ' . $e->getMessage());
            return $this->jsonError('Failed to create EMI plan: ' . $e->getMessage(), 500);
        }
    }

        public function show($id)
    {
        try {
            $pid = (int)$id;
            if ($pid <= 0) { $this->setFlash('error','Invalid EMI plan ID'); return $this->redirect('admin/emi'); }
            $tid = (int)$this->tenantId();
            $sql = "SELECT e.*, u.name AS customer_name, u.email AS customer_email,
                           pb.booking_number, p.plot_number, c.name AS colony_name
                    FROM emi_plans e
                    LEFT JOIN users u ON e.customer_id = u.id
                    LEFT JOIN plot_bookings pb ON e.booking_id = pb.id
                    LEFT JOIN plots p ON pb.plot_id = p.id
                    LEFT JOIN colonies c ON p.colony_id = c.id
                    WHERE e.id = ?";
            $params = [$pid];
            if ($tid > 1) { $sql .= " AND e.tenant_id = ?"; $params[] = $tid; }
            $plan = $this->db->fetchRow($sql, $params);
            if (!$plan) { $this->setFlash('error','EMI plan not found'); return $this->redirect('admin/emi'); }

            $bid = (int)($plan['booking_id'] ?? 0);
            $schedule = [];
            $payments = [];
            if ($bid > 0) {
                $sSql = "SELECT s.*, s.installment_no AS installment_number, s.amount AS due_amount
                         FROM booking_payment_schedules s WHERE s.booking_id = ? ORDER BY s.due_date ASC";
                $sParams = [$bid];
                if ($tid > 1) { $sSql .= " AND s.tenant_id = ?"; $sParams[] = $tid; }
                $schedule = $this->db->fetchAll($sSql, $sParams) ?: [];

                $pSql = "SELECT r.*, r.amount AS paid_value, r.receipt_date AS payment_date, r.payment_mode
                         FROM booking_payment_receipts r WHERE r.booking_id = ? ORDER BY r.receipt_date DESC";
                $pParams = [$bid];
                if ($tid > 1) { $pSql .= " AND r.tenant_id = ?"; $pParams[] = $tid; }
                $payments = $this->db->fetchAll($pSql, $pParams) ?: [];
            }
            $plan['loan_amount'] = (float)($plan['total_amount'] ?? 0) - (float)($plan['down_payment'] ?? 0);
            $plan['property_title'] = trim((string)($plan['plot_number'] ?? '') . ' ' . (string)($plan['colony_name'] ?? ''));

            return $this->render('admin/emi/show', [
                'page_title'=>'EMI Plan Details - APS Dream Home','active_page'=>'emi',
                'emi_plan'=>$plan,'schedule'=>$schedule,'payments'=>$payments,
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error('EMI Show error: ' . $e->getMessage());
            $this->setFlash('error','Failed to load EMI plan details');
            return $this->redirect('admin/emi');
        }
    }

        public function processPayment($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->jsonError('Invalid request method', 400);
        try {
            $pid = (int)$id;
            $sid = (int)($_POST['schedule_id'] ?? 0);
            $amount = (float)($_POST['amount'] ?? 0);
            $method = preg_replace('/[^a-z_]/i','',(string)($_POST['payment_method'] ?? ''));
            $ref = trim((string)($_POST['transaction_id'] ?? ''));
            if ($pid <= 0 || $sid <= 0 || $amount <= 0 || $method === '') return $this->jsonError('Invalid payment details', 400);
            if (!in_array(strtolower($method), ['neft','upi','cheque','cash','card','online'], true)) return $this->jsonError('Invalid payment method', 400);

            $tid = (int)$this->tenantId();
            $sql = "SELECT s.* FROM booking_payment_schedules s
                    JOIN emi_plans e ON e.booking_id = s.booking_id
                    WHERE s.id = ? AND e.id = ? AND s.status IN ('pending','partial','overdue')";
            $params = [$sid,$pid];
            if ($tid > 1) { $sql .= " AND s.tenant_id = ?"; $params[] = $tid; }
            $inst = $this->db->fetchRow($sql, $params);
            if (!$inst) return $this->jsonError('Invalid or already paid installment', 400);

            $this->db->beginTransaction();
            $receiptNo = 'APS-EMI-' . date('Ymd') . '-' . str_pad((string)$sid, 6, '0', STR_PAD_LEFT);
            $this->db->execute(
                "INSERT INTO booking_payment_receipts
                 (tenant_id, booking_id, installment_id, receipt_number, receipt_date, amount, payment_mode, transaction_ref, collected_by, status, notes, created_at)
                 VALUES (?, ?, ?, ?, CURDATE(), ?, ?, ?, ?, 'cleared', ?, NOW())",
                [$tid, $inst['booking_id'], $sid, $receiptNo, $amount, $method, $ref ?: null, $this->getUserId(), 'EMI admin payment']
            );
            $this->db->execute(
                "UPDATE booking_payment_schedules
                 SET paid_amount = COALESCE(paid_amount,0) + ?, paid_date = CURDATE(),
                     status = CASE WHEN COALESCE(paid_amount,0) + ? >= amount THEN 'paid' ELSE 'partial' END,
                     updated_at = NOW()
                 WHERE id = ?", [$amount,$amount,$sid]);
            $this->db->commit();
            $this->loggingService->logUserActivity($this->getUserId(),'emi_payment_processed',['emi_plan_id'=>$pid,'schedule_id'=>$sid,'amount'=>$amount]);
            return $this->jsonResponse(['success'=>true,'message'=>'EMI payment recorded']);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            $this->loggingService->error('EMI processPayment error: ' . $e->getMessage());
            return $this->jsonError('Failed to record payment: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Generate canonical payment schedule for a new EMI plan.
     */
    private function createEMISchedule(int $emiPlanId, int $bookingId, int $customerId, float $emiAmount, int $tenureMonths, int $tenantId = 1): void
    {
        $principal = $emiAmount * 0.85;
        $interest = $emiAmount - $principal;
        $balance = (float)($this->db->fetchRow("SELECT total_amount FROM emi_plans WHERE id = ?", [$emiPlanId])['total_amount'] ?? 0) - $principal;
        for ($i = 1; $i <= $tenureMonths; $i++) {
            $due = date('Y-m-d', strtotime("+$i months"));
            $this->db->execute(
                "INSERT INTO booking_payment_schedules
                 (tenant_id, booking_id, installment_no, due_date, amount, principal, interest, opening_balance, closing_balance, status, paid_amount, late_fee, accrued_penalty, due_date_year, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 0, 0, 0, ?, NOW())",
                [$tenantId, $bookingId, $i, $due, $emiAmount, $principal, $interest, $balance + $principal, $balance, (int)date('Y', strtotime($due))]
            );
            $balance -= $principal;
        }
    }
    public function calculator()
    {
        try {
            $data = [
                'page_title' => 'EMI Calculator - APS Dream Home',
                'active_page' => 'emi-calculator',
            ];
            return $this->render('admin/emi/calculator', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("EMI Calculator error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load EMI calculator');
            return $this->redirect('admin/dashboard');
        }
    }

    /**
     * Foreclosure Report page
     */
    public function foreclosureReport()
    {
        try {
            $filters = [
                'start_date' => $_GET['start_date'] ?? null,
                'end_date'   => $_GET['end_date'] ?? null,
                'customer_id'=> $_GET['customer_id'] ?? null,
            ];

            $emiModel = new \App\Models\EMI();
            $foreclosureStats = $emiModel->getForeclosureStats();
            $foreclosureTrend  = $emiModel->getForeclosureTrend(12);
            $foreclosureData   = $emiModel->getForeclosureReportData($filters);

            $data = [
                'page_title'       => 'EMI Foreclosure Report',
                'active_page'      => 'emi',
                'foreclosure_stats'=> $foreclosureStats,
                'foreclosure_trend'=> $foreclosureTrend,
                'foreclosure_data' => $foreclosureData,
                'filters'          => $filters,
            ];

            return $this->render('admin/emi/foreclosure_report', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("EMI Foreclosure Report error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load foreclosure report');
            return $this->redirect('admin/emi');
        }
    }

    /**
     * Get EMI statistics
     */
    public function getStats()
    {
        http_response_code(200);
        header('Content-Type: application/json');
        try {
            $stats = [];

            // Total EMI plans
            $sql = "SELECT COUNT(*) as total FROM emi_plans";
            $result = $this->db->fetchOne($sql);
            $stats['total_plans'] = (int)($result['total'] ?? 0);

            // Active EMI plans
            $sql = "SELECT COUNT(*) as total FROM emi_plans WHERE status = 'active'";
            $result = $this->db->fetchOne($sql);
            $stats['active_plans'] = (int)($result['total'] ?? 0);

            // Completed EMI plans
            $sql = "SELECT COUNT(*) as total FROM emi_plans WHERE status = 'completed'";
            $result = $this->db->fetchOne($sql);
            $stats['completed_plans'] = (int)($result['total'] ?? 0);

            // Total EMI amount
            $sql = "SELECT COALESCE(SUM(total_payable), 0) as total FROM emi_plans";
            $result = $this->db->fetchOne($sql);
            $stats['total_amount'] = (float)($result['total'] ?? 0);

            // This month's EMI payments
            $sql = "SELECT COALESCE(SUM(amount), 0) as total FROM emi_payments 
                    WHERE MONTH(payment_date) = MONTH(CURRENT_DATE) 
                    AND YEAR(payment_date) = YEAR(CURRENT_DATE)";
            $result = $this->db->fetchOne($sql);
            $stats['monthly_payments'] = (float)($result['total'] ?? 0);

            return $this->jsonResponse([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error("Get EMI Stats error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Stats unavailable']);
        }
        exit;
    }
}
