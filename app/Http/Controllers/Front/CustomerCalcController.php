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

        $this->render('user/calc/cancel', [
            'page_title' => 'Cancel a Booking',
            'bookings' => $bookings,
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
}
