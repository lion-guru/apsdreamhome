<?php

namespace App\Http\Controllers\Front;

use App\Core\Database\Database;
use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;

/**
 * CustomerCalcController — read-only customer calculators (Phase 4 batch).
 *
 * All calculators are GET-driven pure arithmetic over DB rate/price data.
 * Nothing is persisted; every result is labelled an estimate with its basis.
 */
class CustomerCalcController extends BaseController
{
    use \App\Traits\TenantAwareTrait;

    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = Database::getInstance();
        $this->layout = 'layouts/customer';
    }

    private function requireCustomerLogin(): void
    {
        @session_start();
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
            exit;
        }
        $userType = $_SESSION['role'] ?? '';
        if ($userType !== '' && $userType !== 'customer') {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
            exit;
        }
    }

    /**
     * EMI prepayment savings: how much interest a lump-sum prepayment saves.
     * GET params: loan, rate (% p.a.), months, prepay, mode (tenure|emi).
     */
    public function prepayment()
    {
        $this->requireCustomerLogin();
        $loan = max(0.0, (float) ($_GET['loan'] ?? 0));
        $rate = max(0.0, (float) ($_GET['rate'] ?? 9.5));
        $months = max(1, (int) ($_GET['months'] ?? 240));
        $prepay = max(0.0, (float) ($_GET['prepay'] ?? 0));
        $mode = (($_GET['mode'] ?? 'tenure') === 'emi') ? 'emi' : 'tenure';

        $result = null;
        if ($loan > 0 && $prepay > 0) {
            $prepay = min($prepay, $loan);
            $r = $rate / 1200;
            $emi = $r > 0 ? $loan * $r / (1 - pow(1 + $r, -$months)) : $loan / $months;
            $interestOld = $emi * $months - $loan;
            $principalNew = $loan - $prepay;
            if ($mode === 'emi') {
                $emiNew = $r > 0 ? $principalNew * $r / (1 - pow(1 + $r, -$months)) : $principalNew / $months;
                $interestNew = $emiNew * $months - $principalNew;
                $monthsNew = $months;
            } else {
                $emiNew = $emi;
                if ($principalNew <= 0) {
                    $monthsNew = 0;
                } elseif ($r > 0) {
                    $ratio = 1 - ($principalNew * $r / $emi);
                    $monthsNew = $ratio > 0 ? (int) ceil(-log($ratio) / log(1 + $r)) : $months;
                } else {
                    $monthsNew = $emi > 0 ? (int) ceil($principalNew / $emi) : $months;
                }
                $interestNew = $emiNew * $monthsNew - $principalNew;
            }
            $result = [
                'emi' => round($emi, 2),
                'emi_new' => round($emiNew, 2),
                'months_new' => $monthsNew,
                'months_saved' => $months - $monthsNew,
                'interest_old' => round($interestOld, 2),
                'interest_new' => round(max(0.0, $interestNew), 2),
                'interest_saved' => round(max(0.0, $interestOld - $interestNew), 2),
            ];
        }

        $this->render('user/calc/prepayment', [
            'page_title' => 'EMI Prepayment Calculator',
            'result' => $result,
            'mode' => $mode,
        ]);
    }

    /**
     * Total acquisition cost: price + stamp duty (real rates table) +
     * registration + GST assumption + legal charges input.
     * GET params: value, state_code, buyer (male|female|joint), under_construction, legal_charges.
     */
    public function totalCost()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";

        $states = $this->db->fetchAll(
            "SELECT state_code, state_name FROM stamp_duty_rates WHERE is_active = 1{$tidSql} ORDER BY state_name",
            $tid > 1 ? [$tid] : []
        ) ?: [];

        $value = max(0.0, (float) ($_GET['value'] ?? 0));
        $stateCode = trim((string) ($_GET['state_code'] ?? ''));
        $buyer = (string) ($_GET['buyer'] ?? 'joint');
        if (!in_array($buyer, ['male', 'female', 'joint'], true)) {
            $buyer = 'joint';
        }
        $underConstruction = (($_GET['under_construction'] ?? '0') === '1');
        $legal = max(0.0, (float) ($_GET['legal_charges'] ?? 0));

        $result = null;
        $rateRow = null;
        if ($value > 0 && $stateCode !== '') {
            $rateRow = $this->db->fetchOne(
                "SELECT * FROM stamp_duty_rates WHERE state_code = ? AND is_active = 1{$tidSql} ORDER BY effective_from DESC LIMIT 1",
                array_merge([$stateCode], $tid > 1 ? [$tid] : [])
            );
            if ($rateRow) {
                $rateCol = $buyer . '_rate';
                $stampRate = (float) ($rateRow[$rateCol] ?? 0);
                $stamp = $value * $stampRate / 100;
                $stampExtra = $stamp * ((float) ($rateRow['surcharge'] ?? 0) + (float) ($rateRow['cess'] ?? 0)) / 100;
                $registration = $value * (float) ($rateRow['registration_rate'] ?? 0) / 100;
                $gst = $underConstruction ? $value * 0.05 : 0.0;
                $result = [
                    'value' => $value,
                    'stamp_rate' => $stampRate,
                    'stamp' => round($stamp, 2),
                    'stamp_extra' => round($stampExtra, 2),
                    'registration' => round($registration, 2),
                    'gst' => round($gst, 2),
                    'legal' => $legal,
                    'total' => round($value + $stamp + $stampExtra + $registration + $gst + $legal, 2),
                    'state_name' => $rateRow['state_name'] ?? $stateCode,
                    'surcharge' => (float) ($rateRow['surcharge'] ?? 0),
                    'cess' => (float) ($rateRow['cess'] ?? 0),
                ];
            }
        }

        $this->render('user/calc/total_cost', [
            'page_title' => 'Total Cost Calculator',
            'states' => $states,
            'result' => $result,
            'buyer' => $buyer,
            'under_construction' => $underConstruction,
        ]);
    }

    /**
     * Instant valuation estimate from colony listed plot prices.
     * GET params: colony_id, area_sqft.
     */
    public function valuation()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";

        $colonies = $this->db->fetchAll(
            "SELECT id, name, city, state FROM colonies WHERE is_active = 1 AND deleted_at IS NULL{$tidSql} ORDER BY name",
            $tid > 1 ? [$tid] : []
        ) ?: [];

        $colonyId = (int) ($_GET['colony_id'] ?? 0);
        $area = max(0.0, (float) ($_GET['area_sqft'] ?? 0));
        $result = null;

        if ($colonyId > 0 && $area > 0) {
            $agg = $this->db->fetchOne(
                "SELECT COUNT(*) as c,
                        AVG(COALESCE(NULLIF(final_price_per_sqft, 0), price_per_sqft)) as avg_psf
                 FROM plots
                 WHERE colony_id = ? AND area_sqft > 0 AND deleted_at IS NULL
                   AND (final_price_per_sqft > 0 OR price_per_sqft > 0){$tidSql}",
                array_merge([$colonyId], $tid > 1 ? [$tid] : [])
            );
            $psf = (float) ($agg['avg_psf'] ?? 0);
            $count = (int) ($agg['c'] ?? 0);
            if ($psf > 0 && $count > 0) {
                $mid = $psf * $area;
                $comps = $this->db->fetchAll(
                    "SELECT new_price_per_sqft, created_at FROM price_history
                     WHERE colony_id = ? AND new_price_per_sqft > 0
                     ORDER BY created_at DESC LIMIT 5",
                    [$colonyId]
                ) ?: [];
                $result = [
                    'psf' => round($psf, 2),
                    'plots_used' => $count,
                    'estimate' => round($mid, 2),
                    'low' => round($mid * 0.9, 2),
                    'high' => round($mid * 1.1, 2),
                    'comps' => $comps,
                ];
            }
        }

        $this->render('user/calc/valuation', [
            'page_title' => 'Instant Valuation',
            'colonies' => $colonies,
            'result' => $result,
        ]);
    }

    /**
     * Side-by-side plot comparison (max 4). GET param: ids (comma-separated).
     */
    public function compare()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND p.tenant_id = ?" : "";

        $raw = (string) ($_GET['ids'] ?? '');
        $ids = array_slice(array_unique(array_filter(array_map('intval', explode(',', $raw)))), 0, 4);
        $plots = [];
        if (!empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $plots = $this->db->fetchAll(
                "SELECT p.id, p.plot_number, p.block, p.area_sqft, p.plot_type, p.facing,
                        p.road_width_ft, p.corner_plot, p.park_facing, p.status,
                        COALESCE(NULLIF(p.final_price_per_sqft, 0), p.price_per_sqft) AS psf,
                        p.total_price, c.name AS colony_name, c.city, c.state
                 FROM plots p
                 LEFT JOIN colonies c ON c.id = p.colony_id
                 WHERE p.id IN ($placeholders) AND p.deleted_at IS NULL{$tidSql}",
                array_merge($ids, $tid > 1 ? [$tid] : [])
            ) ?: [];
        }

        $colonies = $this->db->fetchAll(
            "SELECT id, name FROM colonies WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name LIMIT 50"
        ) ?: [];
        $colonyPlots = $this->db->fetchAll(
            "SELECT p.id, p.plot_number, p.area_sqft, c.name AS colony_name
             FROM plots p JOIN colonies c ON c.id = p.colony_id
             WHERE p.deleted_at IS NULL AND p.status = 'available'
             ORDER BY c.name, p.plot_number LIMIT 100"
        ) ?: [];

        $this->render('user/calc/compare', [
            'page_title' => 'Compare Plots',
            'plots' => $plots,
            'colony_plots' => $colonyPlots,
            'selected_ids' => $ids,
        ]);
    }

    /**
     * Tax estimates (read-only calculator).
     * Income mode: progressive slabs from tax_slabs (FY shown, old-regime
     * bands as recorded). Capital-gains mode: gain x rate you enter —
     * no statutory rate is invented by this tool.
     */
    public function taxCalculator()
    {
        $this->requireCustomerLogin();
        $mode = (($_GET['mode'] ?? 'income') === 'gains') ? 'gains' : 'income';
        $result = null;
        $fy = null;

        if ($mode === 'income') {
            $income = max(0.0, (float) ($_GET['income'] ?? 0));
            $slabs = $this->db->fetchAll(
                "SELECT min_amount, max_amount, rate_pct, fiscal_year FROM tax_slabs
                 WHERE tax_type = 'income_tax' AND is_active = 1 ORDER BY min_amount ASC"
            ) ?: [];
            $fy = $slabs[0]['fiscal_year'] ?? null;
            if ($income > 0 && !empty($slabs)) {
                $tax = 0.0;
                $breakup = [];
                foreach ($slabs as $s) {
                    $min = (float) ($s['min_amount'] ?? 0);
                    $max = $s['max_amount'] === null ? null : (float) $s['max_amount'];
                    if ($income <= $min) {
                        continue;
                    }
                    $taxable = min($income, $max ?? $income) - $min;
                    if ($taxable <= 0) {
                        continue;
                    }
                    $amt = round($taxable * (float) ($s['rate_pct'] ?? 0) / 100, 2);
                    $tax += $amt;
                    $breakup[] = ['range' => '₹' . number_format($min) . ' – ' . ($max === null ? 'above' : '₹' . number_format($max)), 'rate' => (float) ($s['rate_pct'] ?? 0), 'tax' => $amt];
                }
                $result = ['income' => $income, 'tax' => round($tax, 2), 'effective_rate' => $income > 0 ? round($tax / $income * 100, 2) : 0, 'breakup' => $breakup];
            }
        } else {
            $sale = max(0.0, (float) ($_GET['sale_price'] ?? 0));
            $purchase = max(0.0, (float) ($_GET['purchase_price'] ?? 0));
            $rate = max(0.0, (float) ($_GET['gain_rate'] ?? -1));
            if ($sale > 0 && $purchase >= 0 && $rate >= 0) {
                $gain = max(0.0, $sale - $purchase);
                $result = [
                    'gain' => round($gain, 2),
                    'rate' => $rate,
                    'tax' => round($gain * $rate / 100, 2),
                    'is_loss' => $sale < $purchase,
                ];
            }
        }

        $this->render('user/calc/tax', [
            'page_title' => 'Tax Calculator',
            'mode' => $mode,
            'result' => $result,
            'fy' => $fy,
        ]);
    }

    /**
     * PMAY indicative pre-checker (R2-32): household income band hint only.
     *
     * Bands shown are the commonly published PMAY-Urban 2.0 household-income
     * bands (EWS up to ₹3L, LIG ₹3–6L, MIG ₹6–9L). Scheme rules, subsidy
     * components and coverage change by notification — this page never
     * promises eligibility or any amount; the official portal / ULB / lender
     * decides. Pucca-house ownership is asked because PMAY generally targets
     * households without a pucca house.
     */
    public function pmayChecker()
    {
        $this->requireCustomerLogin();
        $income = max(0.0, (float) ($_GET['annual_income'] ?? 0));
        $ownsPucca = (string) ($_GET['owns_pucca_house'] ?? '');
        $result = null;

        if ($income > 0 && in_array($ownsPucca, ['yes', 'no'], true)) {
            if ($income <= 300000) {
                $category = 'EWS (indicative)';
            } elseif ($income <= 600000) {
                $category = 'LIG (indicative)';
            } elseif ($income <= 900000) {
                $category = 'MIG (indicative)';
            } else {
                $category = 'Above the commonly published PMAY-Urban income bands (indicative)';
            }
            $result = [
                'income' => round($income, 2),
                'category' => $category,
                'owns_pucca_house' => $ownsPucca === 'yes',
                'documents' => [
                    'Aadhaar cards of household members',
                    'PAN card (if available)',
                    'Income proof / salary slips or income certificate',
                    'Bank passbook or cancelled cheque',
                    'Property documents (agreement / registry / allotment letter, as applicable)',
                    'Caste/category certificate (only where a category benefit is claimed)',
                ],
            ];
        }

        $this->render('user/calc/pmay', [
            'page_title' => 'PMAY Eligibility Pre-Checker (Indicative)',
            'result' => $result,
        ]);
    }

    /**
     * Rent-to-own simulator (R2-2): pure arithmetic over user-entered
     * assumptions (price, rent, credit share, savings, appreciation).
     * No agreement exists or is offered by this page — any rent-to-own
     * contract would need legal drafting/review first. All labelled.
     */
    public function rentToOwn()
    {
        $this->requireCustomerLogin();
        $price = max(0.0, (float) ($_GET['price'] ?? 0));
        $monthlyRent = max(0.0, (float) ($_GET['monthly_rent'] ?? 0));
        $months = max(0, min(360, (int) ($_GET['months'] ?? 0)));
        $creditPct = max(0.0, min(100.0, (float) ($_GET['credit_pct'] ?? 30)));
        $savings = max(0.0, (float) ($_GET['savings'] ?? 0));
        $appreciationPct = max(-20.0, min(50.0, (float) ($_GET['appreciation_pct'] ?? 0)));

        $result = null;
        if ($price > 0 && $monthlyRent > 0 && $months > 0) {
            $years = $months / 12;
            $totalRent = round($monthlyRent * $months, 2);
            $creditAccumulated = round($monthlyRent * ($creditPct / 100) * $months, 2);
            $futurePrice = round($price * pow(1 + $appreciationPct / 100, $years), 2);
            $towardPurchase = round($creditAccumulated + $savings, 2);
            $gapAtEnd = round($futurePrice - $towardPurchase, 2);
            $monthlyCredit = $monthlyRent * ($creditPct / 100);
            $breakevenMonths = null;
            if ($monthlyCredit > 0) {
                $remaining = $price - $savings;
                $breakevenMonths = $remaining <= 0 ? 0 : (int) ceil($remaining / $monthlyCredit);
            }
            $result = [
                'total_rent' => $totalRent,
                'credit_accumulated' => $creditAccumulated,
                'future_price' => $futurePrice,
                'toward_purchase' => $towardPurchase,
                'gap_at_end' => $gapAtEnd,
                'breakeven_months' => $breakevenMonths,
            ];
        }

        $this->render('user/calc/rent_to_own', [
            'page_title' => 'Rent-to-Own Simulator',
            'result' => $result,
        ]);
    }

    /**
     * Stream a construction progress photo for one of my bookings' plots/colonies.
     */
    public function constructionPhoto($id)
    {
        $this->requireCustomerLogin();
        $row = $this->db->fetchOne(
            "SELECT cp.photo_path, cp.colony_id, cp.plot_id
             FROM construction_progress cp WHERE cp.id = ? LIMIT 1",
            [(int) $id]
        );
        if (!$row || empty($row['photo_path'])) {
            http_response_code(404);
            exit('Photo not found');
        }
        $owns = $this->db->fetchOne(
            "SELECT id FROM plot_bookings WHERE customer_id = ?
             AND (plot_id = ? OR colony_id = ?) LIMIT 1",
            [(int) $_SESSION['user_id'], (int) ($row['plot_id'] ?? 0), (int) ($row['colony_id'] ?? 0)]
        );
        if (!$owns) {
            http_response_code(403);
            exit('Forbidden');
        }
        $root = dirname(__DIR__, 3);
        $file = $root . '/storage/app/' . ltrim((string) $row['photo_path'], '/');
        if (!is_file($file)) {
            http_response_code(404);
            exit('Photo file missing');
        }
        $mimeMap = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        header('Content-Type: ' . ($mimeMap[$ext] ?? 'application/octet-stream'));
        header('Content-Disposition: inline; filename="' . basename($file) . '"');
        readfile($file);
        exit;
    }

    /**
     * Cancellation request page: my bookings with paid-to-date totals.
     * Submitting records a refund request only — charges are assessed by
     * an admin per the booking agreement; nothing is auto-refunded.
     */
    public function cancelBooking()
    {
        $this->requireCustomerLogin();
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? " AND pb.tenant_id = ?" : "";

        $bookings = $this->db->fetchAll(
            "SELECT pb.id, pb.booking_number, pb.status, pb.created_at,
                    COALESCE(SUM(s.paid_amount), 0) AS paid_total
             FROM plot_bookings pb
             LEFT JOIN booking_payment_schedules s ON s.booking_id = pb.id
             WHERE pb.customer_id = ? AND pb.deleted_at IS NULL{$tidSql}
             GROUP BY pb.id, pb.booking_number, pb.status, pb.created_at
             ORDER BY pb.created_at DESC",
            array_merge([(int) $_SESSION['user_id']], $tid > 1 ? [$tid] : [])
        ) ?: [];

        // Refund progress per booking (deed staggered installments 2.9):
        // latest refund + its schedule, so the customer sees kitna gaya/kitna bacha.
        $refundProgress = [];
        if ($bookings !== []) {
            $bIds = implode(',', array_map('intval', array_column($bookings, 'id')));
            $rStmt = $this->db->prepare(
                "SELECT r.id, r.booking_id, r.refund_amount, r.cancellation_charge, r.status, r.created_at
                 FROM booking_refunds r
                 WHERE r.booking_id IN ({$bIds})" . ($tid > 1 ? " AND r.tenant_id = ?" : "") . "
                 ORDER BY r.id DESC"
            );
            $rStmt->execute($tid > 1 ? [$tid] : []);
            $latestRefund = [];
            foreach ($rStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $r) {
                $bid = (int)$r['booking_id'];
                if (!isset($latestRefund[$bid])) {
                    $latestRefund[$bid] = $r;
                }
            }
            if ($latestRefund !== []) {
                $schStmt = $this->db->prepare(
                    "SELECT refund_id, COUNT(*) AS total_n,
                            SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) AS paid_n,
                            COALESCE(SUM(CASE WHEN status = 'paid' THEN paid_amount ELSE 0 END), 0) AS paid_sum,
                            MIN(CASE WHEN status = 'pending' THEN due_date END) AS next_due
                     FROM booking_refund_schedules
                     WHERE refund_id IN (" . implode(',', array_map('intval', array_column($latestRefund, 'id'))) . ")"
                     . ($tid > 1 ? " AND tenant_id = ?" : "") . "
                     GROUP BY refund_id"
                );
                $schStmt->execute($tid > 1 ? [$tid] : []);
                $sched = [];
                foreach ($schStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $s) {
                    $sched[(int)$s['refund_id']] = $s;
                }
                foreach ($latestRefund as $bid => $r) {
                    $s = $sched[(int)$r['id']] ?? null;
                    $refundAmt = (float)$r['refund_amount'];
                    $paidSum = $s ? (float)$s['paid_sum'] : 0.0;
                    $refundProgress[$bid] = [
                        'refund_id' => (int)$r['id'],
                        'status' => (string)($r['status'] ?? ''),
                        'refund_amount' => $refundAmt,
                        'cancellation_charge' => (float)($r['cancellation_charge'] ?? 0),
                        'paid_sum' => $paidSum,
                        'remaining' => max(0.0, round($refundAmt - $paidSum, 2)),
                        'installments_total' => $s ? (int)$s['total_n'] : 0,
                        'installments_paid' => $s ? (int)$s['paid_n'] : 0,
                        'next_due' => $s['next_due'] ?? null,
                        'created_at' => (string)($r['created_at'] ?? ''),
                    ];
                }
            }
        }

        // Same deed slab the admin cancellation desk uses, so the customer
        // sees the deduction before requesting cancellation.
        $cancelEstimates = [];
        try {
            $statementSvc = new \App\Services\Finance\EMIStatementService();
            foreach ($bookings as $b) {
                if (strtolower((string)($b['status'] ?? '')) === 'cancelled') {
                    continue;
                }
                $st = $statementSvc->forBooking((int)$b['id']);
                if ($st !== null) {
                    $cancelEstimates[(int)$b['id']] = $st['cancellation'];
                }
            }
        } catch (\Throwable $e) {
            error_log('CustomerCalcController::cancelBooking estimate: ' . $e->getMessage());
        }

        // Slab shown to the customer comes from the same policy service as
        // the deduction estimate (single source of truth).
        $slabTiers = [];
        try {
            $slabTiers = (new \App\Services\Finance\CancellationPolicyService())->slabTable();
        } catch (\Throwable $e) {
            error_log('CustomerCalcController::cancelBooking slab: ' . $e->getMessage());
        }

        $this->render('user/calc/cancel', [
            'page_title' => 'Cancel a Booking',
            'bookings' => $bookings,
            'refund_progress' => $refundProgress,
            'cancel_estimates' => $cancelEstimates,
            'slab_tiers' => $slabTiers,
        ]);
    }

    public function submitCancellation()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();
        $tid = (int) TenantContext::getId();
        $bookingId = (int) ($_POST['booking_id'] ?? 0);

        $booking = $this->db->fetchOne(
            "SELECT id FROM plot_bookings WHERE id = ? AND customer_id = ? AND deleted_at IS NULL LIMIT 1",
            [$bookingId, (int) $_SESSION['user_id']]
        );
        if (!$booking) {
            $this->setFlash('error', 'Booking not found');
            $this->redirect('/user/cancel-booking');
            return;
        }

        $paidRow = $this->db->fetchOne(
            "SELECT COALESCE(SUM(paid_amount), 0) AS paid_total FROM booking_payment_schedules WHERE booking_id = ?",
            [$bookingId]
        );
        $paidTotal = round((float) ($paidRow['paid_total'] ?? 0), 2);

        $this->db->insert('booking_refunds', [
            'tenant_id' => $tid,
            'booking_id' => $bookingId,
            'refund_amount' => $paidTotal,
            'cancellation_charge' => 0,
            'deduction_reason' => 'Customer portal cancellation request — admin to assess charges per agreement',
            'refund_mode' => 'bank_transfer',
            'status' => 'pending',
        ]);

        $this->setFlash('success', 'Cancellation request recorded (paid-to-date ₹' . number_format($paidTotal) . '). Our team will assess charges per your agreement and confirm the refund amount.');
        $this->redirect('/user/cancel-booking');
    }

    /**
     * Print-ready Hindi Cancellation & Settlement Deed (blank template).
     * Login required; no booking data is pre-filled on the customer side —
     * office/associate fills it at signing. Stamp-paper use: print on
     * plain A4 first to check layout, then on stamp paper.
     */
    /**
     * GET /user/print-cancellation-deed?booking_id=N
     * Print-ready cancellation & settlement deed, pre-filled for one of the
     * customer's own bookings (blank template when no id is given).
     */
    public function printCancellationDeed()
    {
        $this->requireCustomerLogin();
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $bookingId = (int)($_GET['booking_id'] ?? 0);
        $deed = [];

        if ($bookingId > 0) {
            $tid = (int) TenantContext::getId();
            $sql = "SELECT pb.id, pb.booking_number, pb.booking_date, pb.created_at,
                           pb.total_plot_value, pb.booking_amount,
                           pb.customer_name, pb.customer_phone, pb.customer_address,
                           p.plot_number, c.name AS colony_name
                      FROM plot_bookings pb
                      LEFT JOIN plots p ON p.id = pb.plot_id
                      LEFT JOIN colonies c ON c.id = p.colony_id
                     WHERE pb.id = ? AND pb.customer_id = ?";
            $params = [$bookingId, $userId];
            if ($tid > 1) {
                $sql .= " AND pb.tenant_id = ?";
                $params[] = $tid;
            }
            $b = $this->db->fetchOne($sql . " LIMIT 1", $params);
            if (!$b) {
                $_SESSION['error'] = 'Booking not found';
                $this->redirect(BASE_URL . '/user/cancel-booking');
                return;
            }
            $pay = $this->db->fetchOne(
                "SELECT COUNT(*) AS rows_total,
                        SUM(CASE WHEN paid_amount > 0 THEN 1 ELSE 0 END) AS rows_paid,
                        COALESCE(SUM(paid_amount), 0) AS paid_total,
                        MAX(CASE WHEN paid_amount > 0 THEN paid_date END) AS last_paid
                   FROM booking_payment_schedules WHERE booking_id = ?",
                [$bookingId]
            ) ?: [];
            $refund = $this->db->fetchOne(
                "SELECT refund_amount, cancellation_charge, refund_mode, refund_date, transaction_ref, status
                   FROM booking_refunds WHERE booking_id = ? ORDER BY id DESC LIMIT 1",
                [$bookingId]
            ) ?: [];

            $deed = [
                'allottee_name' => (string)($b['customer_name'] ?? ''),
                'allottee_address' => (string)($b['customer_address'] ?? ''),
                'allottee_mobile' => (string)($b['customer_phone'] ?? ''),
                'project_name' => (string)($b['colony_name'] ?? ''),
                'plot_no' => (string)($b['plot_number'] ?? ''),
                'total_plot_value' => number_format((float)($b['total_plot_value'] ?? 0), 2),
                'token_receipt_no' => (string)($b['booking_number'] ?? ''),
                'booking_date' => (string)($b['booking_date'] ?? $b['created_at'] ?? ''),
                'token_amount' => number_format((float)($b['booking_amount'] ?? 0), 2),
                'deed_date' => date('d'),
                'deed_month' => date('F'),
                'paid_total' => number_format((float)($pay['paid_total'] ?? 0), 2),
                'last_payment_date' => (string)($pay['last_paid'] ?? ''),
                'installments_paid' => (string)(int)($pay['rows_paid'] ?? 0),
                'installments_total' => (string)(int)($pay['rows_total'] ?? 0),
                'ex_gratia_amount' => isset($refund['refund_amount']) ? number_format((float)$refund['refund_amount'], 2) : '',
                'refund_txn_no' => (string)($refund['transaction_ref'] ?? ''),
                'refund_date' => (string)($refund['refund_date'] ?? ''),
                'refund_mode' => (string)($refund['refund_mode'] ?? ''),
                'refund_status' => (string)($refund['status'] ?? ''),
            ];
        }

        $this->render('pages/legal/print_cancellation_deed', [
            'page_title' => 'Cancellation & Settlement Deed (Print)',
            'deed_data' => $deed,
        ]);
    }
}
