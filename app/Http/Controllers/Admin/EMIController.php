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

    /**
     * DB-driven EMI desk powers: reads the can_* flags of the /admin/emi menu
     * grant for the current role (menu #597). super_admin/admin always pass.
     * This replaces a hardcoded role list, so grants are editable from the
     * admin menu-permissions UI.
     */
    private function canDoEmiAction(string $action): bool
    {
        $role = (string)$this->getUserRole();
        if (in_array($role, ['super_admin', 'admin'], true)) {
            return true;
        }
        $col = match ($action) {
            'create' => 'can_create',
            'edit' => 'can_edit',
            'delete' => 'can_delete',
            default => 'can_view',
        };
        $row = $this->db->fetchOne(
            "SELECT rp.{$col} AS allowed
               FROM admin_role_menu_permissions rp
               JOIN admin_menu_items mi ON mi.id = rp.menu_item_id
              WHERE rp.role = ? AND mi.url = '/admin/emi' AND mi.is_active = 1
              LIMIT 1",
            [$role]
        );
        return (int)($row['allowed'] ?? 0) === 1;
    }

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
        if (!$this->canDoEmiAction('create')) return $this->jsonError('Your role cannot create EMI plans.', 403);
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

            // Server-side truth: the financeable total comes from the booking,
            // and the rate is bounded - the form must never decide the receivable.
            $bookingTotal = (float)(($booking['agreement_value'] ?? 0) ?: ($booking['total_plot_value'] ?? 0));
            if ($bookingTotal > 0) {
                $total = $bookingTotal;
            }
            if ($total <= 0 || $down >= $total) return $this->jsonError('Invalid plan amounts for this booking', 400);
            if ($down < $total * $policy['min_down_payment_pct'] / 100) return $this->jsonError('Down payment below company policy minimum (' . $policy['min_down_payment_pct'] . '%)', 400);
            if ($rate < 0 || $rate > 30) return $this->jsonError('Invalid interest rate', 400);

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
                         FROM booking_payment_schedules s WHERE s.booking_id = ?";
                $sParams = [$bid];
                if ($tid > 1) { $sSql .= " AND s.tenant_id = ?"; $sParams[] = $tid; }
                $sSql .= " ORDER BY s.due_date ASC";
                $schedule = $this->db->fetchAll($sSql, $sParams) ?: [];

                $pSql = "SELECT r.*, r.amount AS paid_value, r.receipt_date AS payment_date, r.payment_mode
                         FROM booking_payment_receipts r WHERE r.booking_id = ?";
                $pParams = [$bid];
                if ($tid > 1) { $pSql .= " AND r.tenant_id = ?"; $pParams[] = $tid; }
                $pSql .= " ORDER BY r.receipt_date DESC";
                $payments = $this->db->fetchAll($pSql, $pParams) ?: [];
            }
            $plan['loan_amount'] = (float)($plan['total_amount'] ?? 0) - (float)($plan['down_payment'] ?? 0);
            $plan['property_title'] = trim((string)($plan['plot_number'] ?? '') . ' ' . (string)($plan['colony_name'] ?? ''));

            // Shared read-only statement (same card the customer sees).
            $statement = null;
            if ($bid > 0) {
                try {
                    $statement = (new \App\Services\Finance\EMIStatementService())->forBooking($bid);
                } catch (\Throwable $e) {
                    $this->loggingService->error('EMI statement error: ' . $e->getMessage());
                }
            }

            return $this->render('admin/emi/show', [
                'page_title'=>'EMI Plan Details - APS Dream Home','active_page'=>'emi',
                'emi_plan'=>$plan,'schedule'=>$schedule,'payments'=>$payments,'statement'=>$statement,
                'can_cancel' => $this->canDoEmiAction('delete') && ($plan['status'] ?? '') === 'active',
                'can_pay' => $this->canDoEmiAction('edit') && ($plan['status'] ?? '') === 'active',
            ]);
        } catch (\Throwable $e) {
            $this->loggingService->error('EMI Show error: ' . $e->getMessage());
            $this->setFlash('error','Failed to load EMI plan details');
            return $this->redirect('admin/emi');
        }
    }

    /**
     * Download the EMI statement PDF for a booking (same card the customer sees).
     */
    public function statementPdf($id)
    {
        $this->requireAdmin();
        $bookingId = (int)$id;

        $statement = (new \App\Services\Finance\EMIStatementService())->forBooking($bookingId);
        if ($statement === null) {
            $this->setFlash('error', 'Booking not found');
            return $this->redirect('admin/emi');
        }

        $pdf = (new \App\Services\Finance\EMIStatementPdfService())->generate($statement);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="EMI-Statement-' . $bookingId . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }

    /**
     * Cancel (close) an EMI plan. Stops further collection only: schedule
     * rows and payment history are never deleted. Status can be restored to
     * active by finance if cancelled by mistake.
     */
    public function cancel($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonError('Invalid request method', 400);
        }
        $pid = (int)$id;
        if (!$this->canDoEmiAction('delete')) {
            $this->setFlash('error', 'Your role cannot cancel EMI plans.');
            return $this->redirect('admin/emi/' . $pid);
        }
        try {
            $tid = (int)$this->tenantId();
            $planSql = "SELECT id, status FROM emi_plans WHERE id = ?";
            $planParams = [$pid];
            if ($tid > 1) {
                $planSql .= " AND tenant_id = ?";
                $planParams[] = $tid;
            }
            $plan = $this->db->fetchRow($planSql, $planParams);
            if (!$plan) {
                $this->setFlash('error', 'EMI plan not found');
                return $this->redirect('admin/emi');
            }
            if (($plan['status'] ?? '') === 'cancelled') {
                $this->setFlash('error', 'EMI plan is already cancelled');
                return $this->redirect('admin/emi/' . $pid);
            }
            $updSql = "UPDATE emi_plans SET status = 'cancelled', updated_at = NOW() WHERE id = ?";
            $updParams = [$pid];
            if ($tid > 1) {
                $updSql .= " AND tenant_id = ?";
                $updParams[] = $tid;
            }
            $this->db->execute($updSql, $updParams);
            $this->loggingService->logUserActivity($this->getUserId(), 'emi_plan_cancelled', ['emi_plan_id' => $pid]);
            $this->setFlash('success', 'EMI plan cancelled. Payment collection is stopped; history is untouched.');
            return $this->redirect('admin/emi/' . $pid);
        } catch (\Throwable $e) {
            $this->loggingService->error('EMI cancel error: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to cancel EMI plan');
            return $this->redirect('admin/emi/' . $pid);
        }
    }

    /**
     * Allocate one payment across a booking's unpaid installments.
     * The selected installment settles first, then the oldest unpaid ones, so an
     * advance payment is never silently parked on a single row.
     * Returns ['success'=>bool, 'error'=>?string, 'applied'=>float, 'receipts'=>array].
     */
    private function applyEmiPayment(int $planId, int $scheduleId, float $amount, string $method, ?string $ref): array
    {
        $tid = (int)$this->tenantId();

        $this->db->beginTransaction();
        try {
            $sql = "SELECT s.* FROM booking_payment_schedules s
                    JOIN emi_plans e ON e.booking_id = s.booking_id
                    WHERE s.id = ? AND e.id = ? AND e.status = 'active' AND s.status IN ('pending','partial','overdue') AND s.deleted_at IS NULL";
            $params = [$scheduleId, $planId];
            if ($tid > 1) {
                $sql .= " AND s.tenant_id = ?";
                $params[] = $tid;
            }
            $sql .= " FOR UPDATE";
            $inst = $this->db->fetchRow($sql, $params);
            if (!$inst) {
                $this->db->rollBack();
                return ['success' => false, 'error' => 'Invalid or already paid installment'];
            }

            // A replayed POST with the same cheque/UTP reference must not
            // create a second set of receipts.
            if ($ref !== null && $ref !== '') {
                $dupRef = $this->db->fetchOne(
                    "SELECT id FROM booking_payment_receipts WHERE booking_id = ? AND transaction_ref = ? LIMIT 1",
                    [(int)$inst['booking_id'], $ref]
                );
                if ($dupRef) {
                    $this->db->rollBack();
                    return ['success' => false, 'error' => 'This transaction reference was already recorded'];
                }
            }

            $extraSql = "SELECT * FROM booking_payment_schedules
                         WHERE booking_id = ? AND id <> ? AND status IN ('pending','partial','overdue') AND deleted_at IS NULL";
            $extraParams = [(int)$inst['booking_id'], $scheduleId];
            if ($tid > 1) {
                $extraSql .= " AND tenant_id = ?";
                $extraParams[] = $tid;
            }
            $extraSql .= " ORDER BY due_date ASC, installment_no ASC FOR UPDATE";
            $targets = array_merge([$inst], $this->db->fetchAll($extraSql, $extraParams) ?: []);

            $remaining = round($amount, 2);
            $applied = 0.0;
            $receipts = [];
            foreach ($targets as $t) {
                if ($remaining <= 0.004) {
                    break;
                }
                $due = round(max(0.0, (float)$t['amount'] - (float)($t['paid_amount'] ?? 0)), 2);
                if ($due <= 0) {
                    continue;
                }
                $apply = round(min($remaining, $due), 2);
                $newPaid = round((float)($t['paid_amount'] ?? 0) + $apply, 2);
                $fullyPaid = $newPaid >= (float)$t['amount'];

                $this->db->execute(
                    "UPDATE booking_payment_schedules
                     SET paid_amount = ?, status = ?, paid_date = COALESCE(?, paid_date), updated_at = NOW()
                     WHERE id = ?",
                    [$newPaid, $fullyPaid ? 'paid' : 'partial', $fullyPaid ? date('Y-m-d') : null, (int)$t['id']]
                );

                $receiptNo = 'APS-EMI-' . date('Ymd') . '-' . str_pad((string)$t['id'], 6, '0', STR_PAD_LEFT) . '-' . str_pad((string)mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
                $this->db->execute(
                    "INSERT INTO booking_payment_receipts
                     (tenant_id, booking_id, installment_id, receipt_number, receipt_date, amount, payment_mode, transaction_ref, collected_by, status, notes, created_at)
                     VALUES (?, ?, ?, ?, CURDATE(), ?, ?, ?, ?, 'cleared', ?, NOW())",
                    [$tid, (int)$inst['booking_id'], (int)$t['id'], $receiptNo, $apply, $method, $ref, $this->getUserId(),
                     (int)$t['id'] === $scheduleId ? 'EMI admin payment' : 'EMI admin payment (advance allocation)']
                );

                $receipts[] = ['installment_id' => (int)$t['id'], 'amount' => $apply, 'receipt' => $receiptNo];
                $remaining = round($remaining - $apply, 2);
                $applied = round($applied + $apply, 2);
            }

            if ($remaining > 0.004) {
                $this->db->rollBack();
                return ['success' => false, 'error' => 'Amount exceeds this booking\'s outstanding (₹' . number_format($applied, 2) . ' applied, ₹' . number_format($remaining, 2) . ' left)'];
            }

            $this->db->commit();

            // Best-effort cash custody trail for EMI cash/bank receipts.
            try {
                $cbMode = match (strtolower((string)$method)) {
                    'cash' => 'cash',
                    'cheque' => 'cheque',
                    default => 'upi', // upi/bank_transfer/online
                };
                foreach ($receipts as $rc) {
                    $this->db->execute(
                        "INSERT INTO daily_cash_book (tenant_id, transaction_date, transaction_type, reference_type, reference_id, party_name, party_ledger, amount, payment_mode, narration, voucher_number, bank_account_id, recorded_by, approved_by, created_at)
                         VALUES (?, CURDATE(), 'receipt', 'booking_payment_receipt', ?, ?, 'emi', ?, ?, ?, ?, NULL, ?, ?, NOW())",
                        [
                            $tid ?: 1,
                            (int)($inst['booking_id'] ?? 0),
                            'Booking#' . (int)($inst['booking_id'] ?? 0),
                            (float)$rc['amount'],
                            $cbMode,
                            mb_substr('EMI receipt ' . $rc['receipt'] . ' | schedule#' . $rc['installment_id'] . ($ref !== '' ? ' | ref=' . $ref : ''), 0, 500),
                            $rc['receipt'],
                            (int)$this->getUserId(),
                            (int)$this->getUserId(),
                        ]
                    );
                }
            } catch (\Throwable $e) { error_log('EMI cashbook log failed: ' . $e->getMessage()); }

            return ['success' => true, 'applied' => $applied, 'receipts' => $receipts];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['success' => false, 'error' => 'Payment failed: ' . $e->getMessage()];
        }
    }

        public function processPayment($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $this->jsonError('Invalid request method', 400);
        if (!$this->canDoEmiAction('edit')) return $this->jsonError('Your role cannot record EMI payments.', 403);
        try {
            $pid = (int)$id;
            $sid = (int)($_POST['schedule_id'] ?? 0);
            $amount = (float)($_POST['amount'] ?? 0);
            $method = preg_replace('/[^a-z_]/i','',(string)($_POST['payment_method'] ?? ''));
            $ref = trim((string)($_POST['transaction_id'] ?? ''));
            $depositTo = trim((string)($_POST['deposit_to'] ?? ''));
            if ($pid <= 0 || $sid <= 0 || $amount <= 0 || $method === '') return $this->jsonError('Invalid payment details', 400);
            $methodNorm = strtolower($method);
            if (!in_array($methodNorm, ['neft','upi','cheque','cash','card','online','bank_transfer'], true)) return $this->jsonError('Invalid payment method', 400);
            if ($methodNorm !== 'cash' && $ref === '') return $this->jsonError('Transaction/UTR/cheque reference is required for non-cash payments', 400);
            if ($depositTo !== '') { $ref = trim($ref . ($ref !== '' ? ' | ' : '') . 'Deposited to: ' . mb_substr($depositTo, 0, 120)); }

            $result = $this->applyEmiPayment($pid, $sid, $amount, $method, $ref !== '' ? $ref : null);
            if (empty($result['success'])) {
                return $this->jsonError((string)($result['error'] ?? 'Payment failed'), 400);
            }

            $this->loggingService->logUserActivity($this->getUserId(),'emi_payment_processed',['emi_plan_id'=>$pid,'schedule_id'=>$sid,'amount'=>$result['applied'],'allocated_to'=>array_column($result['receipts'],'installment_id')]);
            return $this->jsonResponse([
                'success' => true,
                'message' => 'EMI payment recorded: ₹' . number_format((float)$result['applied'], 2) . ' across ' . count($result['receipts']) . ' installment(s)',
                'receipts' => $result['receipts'],
            ]);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            $this->loggingService->error('EMI processPayment error: ' . $e->getMessage());
            return $this->jsonError('Failed to record payment: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Generate canonical payment schedule for a new EMI plan.
     *
     * Real reducing-balance split from the plan itself. The old code used a
     * flat 85/15 principal/interest split, which ignored the plan's interest
     * rate, and scheduled due dates from "today" instead of the plan start.
     */
    private function createEMISchedule(int $emiPlanId, int $bookingId, int $customerId, float $emiAmount, int $tenureMonths, int $tenantId = 1): void
    {
        $plan = $this->db->fetchRow(
            "SELECT total_amount, down_payment, interest_rate, start_date FROM emi_plans WHERE id = ? AND tenant_id = ?",
            [$emiPlanId, $tenantId]
        );
        if (!$plan) {
            throw new \RuntimeException('EMI plan not found for schedule generation');
        }

        $balance = round((float)$plan['total_amount'] - (float)$plan['down_payment'], 2);
        $rate    = (float)$plan['interest_rate'] / 12 / 100;
        $start   = $plan['start_date'] ?: date('Y-m-d');

        $insert = function (int $i, string $due, float $opening, float $principal, float $interest, float $waived, float $closing) use ($tenantId, $bookingId): void {
            $this->db->execute(
                "INSERT INTO booking_payment_schedules
                 (tenant_id, booking_id, installment_no, due_date, amount, principal, interest, waived_interest, opening_balance, closing_balance, status, paid_amount, late_fee, accrued_penalty, due_date_year, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 0, 0, 0, ?, NOW())",
                [$tenantId, $bookingId, $i, $due, round($principal + $interest, 2), $principal, $interest, $waived, $opening, $closing, (int)date('Y', strtotime($due))]
            );
        };

        $offerSvc = new \App\Services\Finance\InterestFreeEmiScheduleService($this->db->getConnection());
        if ($offerSvc->isEnabled()) {
            // Owner-approved interest-free scheme: the first N installments are
            // principal-only, then the remaining balance is re-amortized.
            $built = $offerSvc->build(
                $balance,
                (float)$plan['interest_rate'],
                $tenureMonths,
                $offerSvc->policyFreeMonths(),
                date('Y-m-d', strtotime($start . ' +1 month'))
            );
            foreach ($built['rows'] as $row) {
                $insert(
                    (int)$row['installment_no'],
                    (string)$row['due_date'],
                    (float)$row['opening_balance'],
                    (float)$row['principal'],
                    (float)$row['interest'],
                    (float)$row['waived_interest'],
                    (float)$row['closing_balance']
                );
            }
            // With the offer the schedule has two EMIs; the header should show
            // the one the customer pays first, not the standard amortized one.
            $firstAmount = (float)($built['rows'][0]['amount'] ?? 0);
            if ($firstAmount > 0) {
                $this->db->execute("UPDATE emi_plans SET emi_amount = ?, updated_at = NOW() WHERE id = ?", [$firstAmount, $emiPlanId]);
            }
            return;
        }

        for ($i = 1; $i <= $tenureMonths; $i++) {
            $opening   = $balance;
            $interest  = round($opening * $rate, 2);
            $principal = max(0.0, min($opening, round($emiAmount - $interest, 2)));
            if ($i === $tenureMonths) {
                // Final installment closes the balance exactly.
                $principal = $opening;
            }
            $balance   = round($opening - $principal, 2);
            $due       = date('Y-m-d', strtotime($start . " +$i months"));
            $insert($i, $due, $opening, $principal, $interest, 0.0, $balance);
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
            $tid = (int)$this->tenantId();
            $tWhere = $tid > 1 ? " WHERE tenant_id = ?" : "";
            $tParams = $tid > 1 ? [$tid] : [];

            // Total EMI plans
            $result = $this->db->fetchOne("SELECT COUNT(*) as total FROM emi_plans" . $tWhere, $tParams);
            $stats['total_plans'] = (int)($result['total'] ?? 0);

            // Active EMI plans
            $result = $this->db->fetchOne("SELECT COUNT(*) as total FROM emi_plans WHERE status = 'active'" . ($tid > 1 ? " AND tenant_id = ?" : ""), $tParams);
            $stats['active_plans'] = (int)($result['total'] ?? 0);

            // Completed EMI plans
            $result = $this->db->fetchOne("SELECT COUNT(*) as total FROM emi_plans WHERE status = 'completed'" . ($tid > 1 ? " AND tenant_id = ?" : ""), $tParams);
            $stats['completed_plans'] = (int)($result['total'] ?? 0);

            // Total EMI amount
            $result = $this->db->fetchOne("SELECT COALESCE(SUM(total_amount), 0) as total FROM emi_plans" . $tWhere, $tParams);
            $stats['total_amount'] = (float)($result['total'] ?? 0);

            // This month's EMI payments (live receipts, not the legacy emi_payments table)
            $result = $this->db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM booking_payment_receipts
                    WHERE status = 'cleared'
                    AND MONTH(receipt_date) = MONTH(CURRENT_DATE)
                    AND YEAR(receipt_date) = YEAR(CURRENT_DATE)" . ($tid > 1 ? " AND tenant_id = ?" : ""), $tParams);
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
