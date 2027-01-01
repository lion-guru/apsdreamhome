<?php
/**
 * Module 2: Customer Sales + Allotment + Registry
 *
 * BookingLifecycleController
 *
 * Thin admin controller over BookingLifecycleService. 20 actions covering:
 *  - dashboard, bookings list, detail
 *  - create / edit booking
 *  - payment schedule view + regenerate
 *  - record payment
 *  - demand letter view
 *  - cancel + refund
 *  - transfer
 *  - commissions list
 *  - refunds list
 *  - RERA compliance log
 *
 * URL prefix: /admin/sales/*
 * All actions require admin auth and use aps-cp-* layout via $this->render().
 */

namespace App\Http\Controllers\Admin;

use App\Services\Sales\BookingLifecycleService;
use App\Services\Sales\BookingLifecycleService as Service; // explicit alias
use App\Services\Sales\BookingLifecycleService as Svc;     // short alias
use Exception;

class BookingLifecycleController extends AdminController
{
    /** @var \App\Core\Database\Database */
    protected $db;

    /** @var BookingLifecycleService */
    protected $service;

    public function __construct()
    {
        parent::__construct();
        $this->db = \App\Core\Database\Database::getInstance()->getConnection();
        try {
            $this->service = new BookingLifecycleService(
                $this->db
            );
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] __construct() service exception: " . $e->getMessage());

            $this->service = new BookingLifecycleService();
        }
    }

    /* =========================================================
     *  Dashboard
     * ========================================================= */

    public function index()
    {
        $this->requireAdmin();
        $stats = $this->service->getDashboardStats();
        $recent = $this->service->listBookings(['per_page' => 10]);
        $overdue = $this->service->getOverdueInstallments();

        $this->render('admin/sales/dashboard', [
            'page_title'   => 'Sales Dashboard',
            'page_heading' => 'Customer Sales + Allotment — Dashboard',
            'stats'        => $stats,
            'recent'       => $recent['data'] ?? [],
            'overdue'      => array_slice($overdue, 0, 10),
        ]);
    }

    /* =========================================================
     *  Bookings list
     * ========================================================= */

    public function bookings()
    {
        $this->requireAdmin();
        $filters = [
            'status'    => $_GET['status']   ?? '',
            'search'    => $_GET['search']   ?? '',
            'date_from' => $_GET['date_from']?? '',
            'date_to'   => $_GET['date_to']  ?? '',
            'page'      => (int)($_GET['page'] ?? 1),
            'per_page'  => 20,
        ];
        $result = $this->service->listBookings($filters);

        $this->render('admin/sales/bookings', [
            'page_title'   => 'Bookings',
            'page_heading' => 'Plot Bookings',
            'bookings'     => $result['data'] ?? [],
            'pagination'   => $result,
            'filters'      => $filters,
            'statuses'     => BookingLifecycleService::STATUSES,
        ]);
    }

    /* =========================================================
     *  Booking detail
     * ========================================================= */

    public function bookingDetail($id)
    {
        $this->requireAdmin();
        $id = (int)$id;
        $booking = $this->service->getBookingById($id);
        if (!$booking) {
            $this->setFlash('error', 'Booking not found');
            return $this->redirect('/admin/sales/bookings');
        }
        $schedule = $this->service->getPaymentSchedule($id);
        $receipts = $this->fetchReceipts($id);
        $demandLetters = $this->fetchDemandLetters($id);
        $docs = $this->fetchDocuments($id);
        $history = $this->fetchStatusHistory($id);
        $commissions = $this->fetchCommissions($id);
        $coOwners = $this->fetchCoOwners($id);
        $stampPreview = $this->stampPreview($booking, $coOwners);

        // S272: plot land-source glimpse (gata + kisan) on the booking.
        $plotGata = null;
        try {
            $pid = (int)($booking['plot_id'] ?? 0);
            if ($pid > 0) {
                $plotGata = $this->db->fetchOne("SELECT p.plot_number, p.gata_number, lp.owner_name, lp.owner_phone FROM plots p LEFT JOIN land_parcels lp ON lp.id = p.land_parcel_id WHERE p.id = ?", [$pid]) ?: null;
                if ($plotGata && empty($plotGata['owner_name']) && !empty($plotGata['gata_number'])) {
                    $o = $this->db->fetchOne("SELECT owner_name, owner_phone FROM land_parcels WHERE khasra_no = ? LIMIT 1", [$plotGata['gata_number']]);
                    if ($o) {
                        $plotGata['owner_name'] = $o['owner_name'];
                        $plotGata['owner_phone'] = $o['owner_phone'];
                    }
                }
            }
        } catch (\Throwable $e) { error_log("bookingDetail land glimpse: " . $e->getMessage()); }

        $this->render('admin/sales/booking-detail', [
            'page_title'     => 'Booking #' . $id,
            'page_heading'   => 'Booking — ' . htmlspecialchars((string)($booking['booking_number'] ?? '')),
            'booking'        => $booking,
            'schedule'       => $schedule,
            'receipts'       => $receipts,
            'demand_letters' => $demandLetters,
            'documents'      => $docs,
            'history'        => $history,
            'commissions'    => $commissions,
            'co_owners'      => $coOwners,
            'stamp_preview'  => $stampPreview,
            'plot_gata'      => $plotGata,
        ]);
    }

    /* =========================================================
     *  Joint co-owners (PRO-3)
     * ========================================================= */

    /**
     * POST /admin/sales/bookings/{id}/co-owners/add
     */
    public function addCoOwner($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $id = (int)$id;
        $booking = $this->service->getBookingById($id);
        if (!$booking) {
            $this->setFlash('error', 'Booking not found');
            return $this->redirect('/admin/sales/bookings');
        }

        $name = trim((string)($_POST['full_name'] ?? ''));
        $gender = strtolower(trim((string)($_POST['gender'] ?? 'male')));
        if ($name === '') {
            $this->setFlash('error', 'Co-owner name is required');
            return $this->redirect('/admin/sales/bookings/' . $id);
        }
        if (!in_array($gender, ['male', 'female', 'other'], true)) {
            $gender = 'male';
        }
        $share = (float)($_POST['share_percentage'] ?? 50);
        if ($share < 0) $share = 0;
        if ($share > 100) $share = 100;

        try {
            $this->db->insert('booking_co_owners', [
                'tenant_id' => (int)$this->tenantId(),
                'booking_id' => $id,
                'full_name' => mb_substr($name, 0, 150),
                'relationship' => mb_substr(trim((string)($_POST['relationship'] ?? '')), 0, 50) ?: null,
                'gender' => $gender,
                'aadhaar_no' => mb_substr(trim((string)($_POST['aadhaar_no'] ?? '')), 0, 20) ?: null,
                'pan_no' => mb_substr(trim((string)($_POST['pan_no'] ?? '')), 0, 20) ?: null,
                'share_percentage' => $share,
                'is_primary_contact' => !empty($_POST['is_primary_contact']) ? 1 : 0,
            ]);
            $this->setFlash('success', 'Co-owner added');
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleController::addCoOwner] ' . $e->getMessage());
            $this->setFlash('error', 'Failed to add co-owner');
        }
        return $this->redirect('/admin/sales/bookings/' . $id);
    }

    /**
     * POST /admin/sales/bookings/{id}/co-owners/delete/{coOwnerId}
     */
    public function deleteCoOwner($id, $coOwnerId)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $id = (int)$id;
        $coOwnerId = (int)$coOwnerId;
        try {
            $tid = (int)$this->tenantId();
            $stmt = $this->db->prepare(
                "DELETE FROM booking_co_owners WHERE id = ? AND booking_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "")
            );
            $stmt->execute($tid > 1 ? [$coOwnerId, $id, $tid] : [$coOwnerId, $id]);
            $this->setFlash('success', $stmt->rowCount() > 0 ? 'Co-owner removed' : 'Co-owner not found');
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleController::deleteCoOwner] ' . $e->getMessage());
            $this->setFlash('error', 'Failed to remove co-owner');
        }
        return $this->redirect('/admin/sales/bookings/' . $id);
    }

    private function fetchCoOwners(int $bookingId): array
    {
        try {
            $s = $this->db->prepare(
                "SELECT * FROM booking_co_owners WHERE booking_id = ? ORDER BY id ASC"
            );
            $s->execute([$bookingId]);
            return $s->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] " . __METHOD__ . "() exception: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Stamp-duty preview: sole-male duty vs joint duty from LIVE
     * stamp_duty_config rates. Read-only (no history writes).
     */
    private function stampPreview(array $booking, array $coOwners): array
    {
        $out = ['show' => false];
        try {
            $val = (float)($booking['agreement_value'] ?? 0);
            if ($val <= 0) $val = (float)($booking['total_plot_value'] ?? 0);
            if ($val <= 0) $val = (float)($booking['plot_total_price'] ?? 0);
            if ($val <= 0) return $out;
            $svc = new \App\Services\Finance\StampDutyService();
            $rates = $svc->getStateRates('UP');
            if (!$rates) return $out;
            $maleRate = (float)($rates['male_rate'] ?? 0);
            $jointRate = (float)($rates['joint_rate'] ?? $maleRate);
            $femaleRate = (float)($rates['female_rate'] ?? $maleRate);
            if ($maleRate <= 0) return $out;
            $hasFemale = false;
            foreach ($coOwners as $c) {
                if (($c['gender'] ?? '') === 'female') { $hasFemale = true; break; }
            }
            $dutyMale = round($val * $maleRate / 100, 2);
            $out = [
                'show' => true,
                'valuation' => $val,
                'male_rate' => $maleRate,
                'joint_rate' => $jointRate,
                'female_rate' => $femaleRate,
                'duty_male' => $dutyMale,
                'duty_joint' => empty($coOwners) ? null : round($val * $jointRate / 100, 2),
                'saving' => empty($coOwners) ? null : round($val * ($maleRate - $jointRate) / 100, 2),
                'has_female' => $hasFemale,
                'co_count' => count($coOwners),
            ];
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleController::stampPreview] ' . $e->getMessage());
        }
        return $out;
    }

    /* =========================================================
     *  Create booking
     * ========================================================= */

    public function createBookingForm($plotId = null)
    {
        $this->requireAdmin();
        $plots      = $this->fetchAvailablePlots();
        $customers  = $this->fetchCustomers();
        $associates = $this->fetchAssociates();
        $salesManagers = $this->fetchSalesManagers();

        // Site-visit conversion prefill (?visitor_name=&visitor_phone=).
        $prefillName = trim((string)($_GET['visitor_name'] ?? ''));
        $prefillPhone = trim((string)($_GET['visitor_phone'] ?? ''));
        $this->render('admin/sales/booking-form', [
            'page_title'     => 'New Booking',
            'page_heading'   => 'Create New Plot Booking',
            'mode'           => 'create',
            'booking'        => ['plot_id' => (int)$plotId],
            'plots'          => $plots,
            'customers'      => $customers,
            'associates'     => $associates,
            'sales_managers' => $salesManagers,
            'prefill_name'   => $prefillName,
            'prefill_phone'  => $prefillPhone,
        ]);
    }

    public function createBookingStore()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $data = [
            'plot_id'          => $_POST['plot_id']          ?? 0,
            'customer_id'      => $_POST['customer_id']      ?? 0,
            'total_plot_value' => $_POST['total_plot_value'] ?? 0,
            'booking_amount'   => $_POST['booking_amount']   ?? 0,
            'agreement_value'  => $_POST['agreement_value']  ?? 0,
            'channel'          => $_POST['channel']          ?? 'direct',
            'associate_id'     => $_POST['associate_id']     ?? 0,
            'sales_manager_id'     => $_POST['sales_manager_id']     ?? 0,
            'commission_pct'       => $_POST['commission_pct']       ?? 0,
            'promotional_offer_id' => $_POST['promotional_offer_id'] ?? 0,
            'promo_code_applied'   => $_POST['promo_code_applied']   ?? '',
            'discount_amount'      => $_POST['discount_amount']      ?? 0,
            'notes'                => $_POST['notes']                ?? '',
        ];
        // Never lose the associate who brought the customer: the customer's
        // sponsor always wins over an operator's dropdown choice (ownership
        // lock - a real transfer must go through the reasoned flow).
        $data['associate_id'] = (new \App\Services\CustomerOwnershipService())
            ->associateForBooking(
                (int)$data['customer_id'],
                (int)$data['associate_id']
            ) ?? 0;
        $result = $this->service->createBooking($data);
        if (!empty($result['success'])) {
            $this->setFlash('success', 'Booking ' . ($result['booking_number'] ?? '') . ' created');
            return $this->redirect('/admin/sales/bookings/' . $result['id']);
        }
        $this->setFlash('error', $result['error'] ?? 'Failed to create booking');
        return $this->redirect('/admin/sales/bookings/new');
    }

    /* =========================================================
     *  Edit booking
     * ========================================================= */

    public function editBooking($id)
    {
        $this->requireAdmin();
        $id = (int)$id;
        $booking = $this->service->getBookingById($id);
        if (!$booking) {
            $this->setFlash('error', 'Booking not found');
            return $this->redirect('/admin/sales/bookings');
        }
        $this->render('admin/sales/booking-form', [
            'page_title'     => 'Edit Booking',
            'page_heading'   => 'Edit Booking — ' . htmlspecialchars((string)($booking['booking_number'] ?? '')),
            'mode'           => 'edit',
            'booking'        => $booking,
            'plots'          => $this->fetchAvailablePlots(true),
            'customers'      => $this->fetchCustomers(),
            'associates'     => $this->fetchAssociates(),
            'sales_managers' => $this->fetchSalesManagers(),
        ]);
    }

    public function updateBooking($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $id = (int)$id;
        $booking = $this->service->getBookingById($id);
        if (!$booking) {
            $this->setFlash('error', 'Booking not found');
            return $this->redirect('/admin/sales/bookings');
        }
        try {
            [$tenantSql, $tenantParams] = $this->tenantWhere();
            $sql = "UPDATE plot_bookings SET
                        booking_amount   = ?,
                        agreement_value  = ?,
                        channel          = ?,
                        associate_id     = ?,
                        sales_manager_id = ?,
                        commission_pct   = ?,
                        notes            = ?
                    WHERE id = ?" . $tenantSql;
            $this->db->prepare($sql)->execute(array_merge([
                (float)($_POST['booking_amount']   ?? $booking['booking_amount']),
                (float)($_POST['agreement_value']  ?? $booking['agreement_value']),
                (string)($_POST['channel']         ?? $booking['channel']),
                !empty($_POST['associate_id'])     ? (int)$_POST['associate_id']     : null,
                !empty($_POST['sales_manager_id']) ? (int)$_POST['sales_manager_id'] : null,
                (float)($_POST['commission_pct']   ?? $booking['commission_pct']),
                (string)($_POST['notes']           ?? $booking['notes']),
                $id,
            ], $tenantParams));
            $this->setFlash('success', 'Booking updated');
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] " . __METHOD__ . "() exception: " . $e->getMessage());

            $this->setFlash('error', 'Update failed: ' . $e->getMessage());
        }
        return $this->redirect('/admin/sales/bookings/' . $id);
    }

    /* =========================================================
     *  Payment schedule
     * ========================================================= */

    public function paymentSchedule($bookingId)
    {
        $this->requireAdmin();
        $bookingId = (int)$bookingId;
        $booking = $this->service->getBookingById($bookingId);
        if (!$booking) {
            $this->setFlash('error', 'Booking not found');
            return $this->redirect('/admin/sales/bookings');
        }
        $this->render('admin/sales/payment-schedule', [
            'page_title'   => 'Payment Schedule',
            'page_heading' => 'EMI Schedule — ' . htmlspecialchars((string)($booking['booking_number'] ?? '')),
            'booking'      => $booking,
            'schedule'     => $this->service->getPaymentSchedule($bookingId),
        ]);
    }

    public function regenerateSchedule($bookingId)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $bookingId = (int)$bookingId;
        $months = (int)($_POST['tenure_months']  ?? 0);
        $rate   = (float)($_POST['rate_per_annum'] ?? 0);
        $result = $this->service->generatePaymentSchedule($bookingId, $months, $rate);
        if (!empty($result['success'])) {
            $this->setFlash('success', 'Schedule regenerated: ' . count($result['installments']) . ' installments');
        } else {
            $this->setFlash('error', $result['error'] ?? 'Failed to regenerate schedule');
        }
        return $this->redirect('/admin/sales/bookings/' . $bookingId . '/schedule');
    }

    /* =========================================================
     *  Record payment
     * ========================================================= */

    public function recordPaymentForm($installmentId)
    {
        $this->requireAdmin();
        $installmentId = (int)$installmentId;
        $inst = $this->fetchInstallment($installmentId);
        if (!$inst) {
            $this->setFlash('error', 'Installment not found');
            return $this->redirect('/admin/sales/bookings');
        }
        $booking = $this->service->getBookingById((int)$inst['booking_id']);
        $this->render('admin/sales/payment-form', [
            'page_title'   => 'Record Payment',
            'page_heading' => 'Collect Installment — #' . $installmentId,
            'installment'  => $inst,
            'booking'      => $booking,
        ]);
    }

    public function recordPaymentStore($installmentId)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $installmentId = (int)$installmentId;
        $data = [
            'amount'          => $_POST['amount']         ?? 0,
            'payment_mode'    => $_POST['payment_mode']   ?? 'cash',
            'cheque_number'   => $_POST['cheque_number']  ?? '',
            'cheque_date'     => $_POST['cheque_date']    ?? '',
            'bank_name'       => $_POST['bank_name']      ?? '',
            'transaction_ref' => $_POST['transaction_ref']?? '',
            'notes'           => $_POST['notes']          ?? '',
            'status'          => $_POST['status']         ?? 'cleared',
            'paid_date'       => $_POST['paid_date']      ?? date('Y-m-d'),
            'collected_by'    => $_SESSION['admin_id']    ?? null,
        ];
        $result = $this->service->recordPayment($installmentId, $data);
        if (!empty($result['success'])) {
            $this->setFlash('success', 'Receipt ' . ($result['receipt_number'] ?? '') . ' created');
            $inst = $this->fetchInstallment($installmentId);
            return $this->redirect('/admin/sales/bookings/' . ($inst['booking_id'] ?? 0));
        }
        $this->setFlash('error', $result['error'] ?? 'Failed to record payment');
        return $this->redirect('/admin/sales/installments/' . $installmentId . '/pay');
    }

    /* =========================================================
     *  Demand letter
     * ========================================================= */

    public function demandLetter($installmentId)
    {
        $this->requireAdmin();
        $installmentId = (int)$installmentId;
        $inst = $this->fetchInstallment($installmentId);
        if (!$inst) {
            $this->setFlash('error', 'Installment not found');
            return $this->redirect('/admin/sales/bookings');
        }
        $booking = $this->service->getBookingById((int)$inst['booking_id']);
        $letter = null;
        try {
            $row = $this->db->prepare(
                "SELECT * FROM booking_demand_letters WHERE installment_id = ? ORDER BY id DESC LIMIT 1"
            );
            $row->execute([$installmentId]);
            $letter = $row->fetch(\PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] " . __METHOD__ . "() exception: " . $e->getMessage());
}
        $this->render('admin/sales/demand-letter', [
            'page_title'   => 'Demand Letter',
            'page_heading' => 'Demand Letter — Installment #' . $installmentId,
            'installment'  => $inst,
            'booking'      => $booking,
            'letter'       => $letter,
        ]);
    }

    /* =========================================================
     *  Cancel booking
     * ========================================================= */

    public function cancelBookingForm($bookingId)
    {
        $this->requireAdmin();
        $bookingId = (int)$bookingId;
        $booking = $this->service->getBookingById($bookingId);
        if (!$booking) {
            $this->setFlash('error', 'Booking not found');
            return $this->redirect('/admin/sales/bookings');
        }
        $ageDays = (int)floor((time() - (strtotime(substr((string)($booking['booking_date'] ?? $booking['created_at'] ?? ''), 0, 10)) ?: time())) / 86400);
        $slab = new \App\Services\Finance\CancellationPolicyService();
        $this->render('admin/sales/cancel-form', [
            'page_title'   => 'Cancel Booking',
            'page_heading' => 'Cancel Booking — ' . htmlspecialchars((string)($booking['booking_number'] ?? '')),
            'booking'      => $booking,
            'deduction_pct' => $slab->percentForDays($ageDays),
            'tier_label'   => $slab->labelForDays($ageDays),
        ]);
    }

    public function cancelBookingStore($bookingId)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $bookingId = (int)$bookingId;
        $reason = (string)($_POST['reason'] ?? 'Customer request');
        $charge = (float)($_POST['cancellation_charge'] ?? 0);
        $result = $this->service->cancelBooking($bookingId, $reason, $charge);
        if (!empty($result['success'])) {
            $this->setFlash('success', 'Booking cancelled. Refund #' . ($result['refund_id'] ?? '') . ' queued.');
        } else {
            $this->setFlash('error', $result['error'] ?? 'Cancellation failed');
        }
        return $this->redirect('/admin/sales/bookings/' . $bookingId);
    }

    /* =========================================================
     *  Transfer booking
     * ========================================================= */

    public function transferBookingForm($bookingId)
    {
        $this->requireAdmin();
        $bookingId = (int)$bookingId;
        $booking = $this->service->getBookingById($bookingId);
        if (!$booking) {
            $this->setFlash('error', 'Booking not found');
            return $this->redirect('/admin/sales/bookings');
        }
        $this->render('admin/sales/transfer-form', [
            'page_title'   => 'Transfer Booking',
            'page_heading' => 'Transfer Booking — ' . htmlspecialchars((string)($booking['booking_number'] ?? '')),
            'booking'      => $booking,
            'customers'    => $this->fetchCustomers(),
        ]);
    }

    public function transferBookingStore($bookingId)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $bookingId = (int)$bookingId;
        $newCustomerId = (int)($_POST['new_customer_id'] ?? 0);
        $reason   = (string)($_POST['reason']   ?? 'Ownership transfer');
        $charge   = (float)($_POST['transfer_charge'] ?? 0);
        $result = $this->service->transferBooking($bookingId, $newCustomerId, $reason, $charge);
        if (!empty($result['success'])) {
            $this->setFlash('success', 'Transfer initiated (ID: ' . ($result['transfer_id'] ?? '') . ')');
        } else {
            $this->setFlash('error', $result['error'] ?? 'Transfer failed');
        }
        return $this->redirect('/admin/sales/bookings/' . $bookingId);
    }

    /* =========================================================
     *  Swap booking plot (same customer, Plot A -> Plot B)
     * ========================================================= */

    public function swapBookingForm($bookingId)
    {
        $this->requireAdmin();
        $bookingId = (int)$bookingId;
        $booking = $this->service->getBookingById($bookingId);
        if (!$booking) {
            $this->setFlash('error', 'Booking not found');
            return $this->redirect('/admin/sales/bookings');
        }
        try {
            $plotStmt = $this->db->prepare(
                "SELECT p.id, p.plot_number, p.total_price, p.area_sqft, c.name AS colony_name
                 FROM plots p LEFT JOIN colonies c ON c.id = p.colony_id
                 WHERE p.status = 'available' AND p.id != ?
                 ORDER BY c.name, p.plot_number LIMIT 200"
            );
            $plotStmt->execute([(int)($booking['plot_id'] ?? 0)]);
            $plots = $plotStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $plots = [];
        }
        $this->render('admin/sales/swap-form', [
            'page_title'   => 'Swap Plot',
            'page_heading' => 'Swap Plot — ' . htmlspecialchars((string)($booking['booking_number'] ?? '')),
            'booking'      => $booking,
            'plots'        => $plots,
        ]);
    }

    public function swapBookingStore($bookingId)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $bookingId = (int)$bookingId;
        $newPlotId = (int)($_POST['new_plot_id'] ?? 0);
        $reason    = (string)($_POST['reason'] ?? 'Customer requested swap');
        $charge    = (float)($_POST['swap_charge'] ?? 0);
        $result = $this->service->swapBookingPlot($bookingId, $newPlotId, $reason, $charge);
        if (!empty($result['success'])) {
            $msg = 'Plot swapped. Paid Rs.' . number_format((float)($result['paid_carried'] ?? 0))
                . ' carried over. Balance difference: Rs.' . number_format((float)($result['balance_diff'] ?? 0))
                . ' — please regenerate the EMI schedule.';
            $this->setFlash('success', $msg);
        } else {
            $this->setFlash('error', $result['error'] ?? 'Swap failed');
        }
        return $this->redirect('/admin/sales/bookings/' . $bookingId);
    }

    /* =========================================================
     *  Mark cheque receipt bounced
     * ========================================================= */

    public function markReceiptBounced($receiptId)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $receiptId = (int)$receiptId;
        $reason = trim((string)($_POST['bounce_reason'] ?? 'Cheque bounced by bank'));
        $result = $this->service->markReceiptBounced($receiptId, $reason);
        if (!empty($result['success'])) {
            $this->setFlash('success', 'Cheque marked bounced. Installment reverted' . (!empty($result['new_status']) ? ' to ' . $result['new_status'] : '') . '; Rs.500 penalty accrued.');
        } else {
            $this->setFlash('error', $result['error'] ?? 'Bounce failed');
        }
        $bookingId = (int)($_POST['booking_id'] ?? 0);
        return $this->redirect($bookingId > 0 ? '/admin/sales/bookings/' . $bookingId : '/admin/sales/bookings');
    }

    /* =========================================================
     *  Legal nominee endorsement (family succession)
     * ========================================================= */

    /**
     * POST /admin/sales/bookings/{id}/nominee
     */
    public function updateNominee($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $id = (int)$id;
        $booking = $this->service->getBookingById($id);
        if (!$booking) {
            $this->setFlash('error', 'Booking not found');
            return $this->redirect('/admin/sales/bookings');
        }
        $result = $this->saveNominee(
            $id,
            trim((string)($_POST['nominee_name'] ?? '')),
            trim((string)($_POST['nominee_relation'] ?? '')),
            trim((string)($_POST['nominee_dob'] ?? '')),
            preg_replace('/\D/', '', (string)($_POST['nominee_aadhaar'] ?? '')),
            preg_replace('/\D/', '', (string)($_POST['nominee_phone'] ?? '')),
            trim((string)($_POST['guardian_name'] ?? ''))
        );
        $this->setFlash($result['success'] ? 'success' : 'error', $result['message']);
        return $this->redirect('/admin/sales/bookings/' . $id);
    }

    /**
     * Shared nominee validation + save. Returns [success, message].
     */
    public static function saveNominee(int $bookingId, string $name, string $relation, string $dob, string $aadhaar, string $phone, string $guardian): array
    {
        $validRelations = ['Spouse', 'Son', 'Daughter', 'Mother', 'Father', 'Brother', 'Sister'];
        if ($name === '' || !in_array($relation, $validRelations, true)) {
            return ['success' => false, 'message' => 'Nominee name and valid relation are required.'];
        }
        if ($dob !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
            return ['success' => false, 'message' => 'Nominee DOB must be YYYY-MM-DD.'];
        }
        $isMinor = false;
        if ($dob !== '') {
            $age = (int)date('Y') - (int)substr($dob, 0, 4);
            if ($age < 18) $isMinor = true;
        }
        if ($isMinor && $guardian === '') {
            return ['success' => false, 'message' => 'Nominee is a minor — guardian name is required.'];
        }
        if ($aadhaar !== '' && !preg_match('/^\d{12}$/', $aadhaar)) {
            return ['success' => false, 'message' => 'Aadhaar must be 12 digits.'];
        }
        if ($phone !== '' && !preg_match('/^[6-9]\d{9}$/', $phone)) {
            return ['success' => false, 'message' => 'Nominee phone must be a 10-digit mobile.'];
        }
        try {
            $db = \App\Core\Database\Database::getInstance();
            $db->execute(
                "UPDATE plot_bookings SET nominee_name = ?, nominee_relation = ?, nominee_dob = ?, nominee_aadhaar = ?, nominee_phone = ?, guardian_name = ? WHERE id = ? LIMIT 1",
                [
                    mb_substr($name, 0, 150), $relation,
                    $dob !== '' ? $dob : null,
                    $aadhaar !== '' ? $aadhaar : null,
                    $phone !== '' ? $phone : null,
                    ($isMinor ? mb_substr($guardian, 0, 150) : null),
                    $bookingId,
                ]
            );
            return ['success' => true, 'message' => 'Nominee recorded.'];
        } catch (\Throwable $e) {
            error_log('[saveNominee] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to save nominee.'];
        }
    }

    /* =========================================================
     *  Section 138 NI Act legal notice (cheque bounce draft)
     * ========================================================= */

    /**
     * GET /admin/sales/receipts/{id}/legal-notice-138 — printable 15-day
     * demand notice DRAFT for a bounced cheque receipt. Read-only.
     */
    public function legalNotice138($receiptId)
    {
        $this->requireAdmin();
        $receiptId = (int)$receiptId;
        try {
            $rcpt = $this->db->fetchOne(
                "SELECT * FROM booking_payment_receipts WHERE id = ? LIMIT 1",
                [$receiptId]
            );
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleController::legalNotice138] ' . $e->getMessage());
            $rcpt = null;
        }
        if (!$rcpt || ($rcpt['payment_mode'] ?? '') !== 'cheque' || ($rcpt['status'] ?? '') !== 'bounced') {
            $this->setFlash('error', 'Legal notice needs a bounced cheque receipt.');
            return $this->redirect('/admin/sales/bookings');
        }
        $booking = $this->service->getBookingById((int)($rcpt['booking_id'] ?? 0));
        if (!$booking) {
            // Receipts FK to `bookings`, not `plot_bookings` — fall back to
            // the bookings row (with plot number) so the notice works with
            // the live schema instead of 302-looping on real data.
            try {
                $booking = $this->db->fetchOne(
                    "SELECT b.*, p.plot_number FROM bookings b
                     LEFT JOIN plots p ON p.id = b.plot_id WHERE b.id = ? LIMIT 1",
                    [(int)($rcpt['booking_id'] ?? 0)]
                ) ?: null;
            } catch (\Throwable $e) {
                error_log('[BookingLifecycleController::legalNotice138] fallback: ' . $e->getMessage());
                $booking = null;
            }
        }
        if (!$booking) {
            $this->setFlash('error', 'Booking not found');
            return $this->redirect('/admin/sales/bookings');
        }
        $customer = [];
        try {
            $customer = $this->db->fetchOne(
                "SELECT name, phone, email, address FROM users WHERE id = ? LIMIT 1",
                [(int)($booking['customer_id'] ?? 0)]
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleController::legalNotice138] customer: ' . $e->getMessage());
        }
        $bounceDate = (string)($rcpt['bounce_date'] ?? date('Y-m-d'));
        $cureTs = strtotime($bounceDate . ' +15 days');
        $daysLeft = (int)ceil(($cureTs - time()) / 86400);

        $this->render('admin/sales/legal_notice_138', [
            'page_title' => 'Sec-138 Notice — Receipt ' . ($rcpt['receipt_number'] ?? $receiptId),
            'receipt' => $rcpt,
            'booking' => $booking,
            'customer' => $customer,
            'bounce_date' => $bounceDate,
            'cure_deadline' => date('Y-m-d', $cureTs),
            'days_left' => $daysLeft,
        ]);
    }

    /* =========================================================
     *  Legal Kit — allotment + agreement PDFs bundled as ZIP
     * ========================================================= */

    public function legalKit($bookingId)
    {
        $this->requireAdmin();
        $bookingId = (int)$bookingId;
        $booking = $this->service->getBookingById($bookingId);
        if (!$booking) {
            $this->setFlash('error', 'Booking not found');
            return $this->redirect('/admin/sales/bookings');
        }
        try {
            $pdfService = new \App\Services\PDF\AgreementPDFService(
                $this->db
            );
            $docs = [];
            $allot = $pdfService->generateAllotmentLetter($bookingId);
            if (!empty($allot['success']) && !empty($allot['pdf_path']) && is_file($allot['pdf_path'])) {
                $docs['allotment-letter.pdf'] = $allot['pdf_path'];
            }
            $agree = $pdfService->generateBookingAgreement($bookingId);
            if (!empty($agree['success']) && !empty($agree['pdf_path']) && is_file($agree['pdf_path'])) {
                $docs['sale-agreement.pdf'] = $agree['pdf_path'];
            }
            if (empty($docs)) {
                $this->setFlash('error', 'Could not generate legal documents for this booking.');
                return $this->redirect('/admin/sales/bookings/' . $bookingId);
            }
            if (!class_exists('ZipArchive')) {
                $this->setFlash('error', 'ZIP extension not available on server.');
                return $this->redirect('/admin/sales/bookings/' . $bookingId);
            }
            $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'legal-kit-' . $bookingId . '-' . time() . '.zip';
            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                $this->setFlash('error', 'Could not create legal kit archive.');
                return $this->redirect('/admin/sales/bookings/' . $bookingId);
            }
            foreach ($docs as $name => $path) {
                $zip->addFile($path, $name);
            }
            $zip->close();
            if (isset($this->loggingService)) {
                $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'legal_kit_download', [
                    'booking_id' => $bookingId, 'docs' => array_keys($docs),
                ]);
            }
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="legal-kit-booking-' . $bookingId . '.zip"');
            header('Content-Length: ' . filesize($zipPath));
            header('Cache-Control: no-cache, must-revalidate');
            readfile($zipPath);
            @unlink($zipPath);
            exit;
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleController::legalKit] ' . $e->getMessage());
            $this->setFlash('error', 'Legal kit failed: ' . $e->getMessage());
            return $this->redirect('/admin/sales/bookings/' . $bookingId);
        }
    }

    /* =========================================================
     *  Booking Approval (associate-submitted bookings & maker-checker queue)
     * ========================================================= */

    public function approvalList()
    {
        $this->requireAdmin();
        $status = $_GET['status'] ?? 'pending';
        $search = trim($_GET['search'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;

        try {
            $where = "WHERE (pb.approval_status IS NOT NULL OR pb.channel = 'associate' OR pb.created_by IS NOT NULL)";
            $params = [];

            if ($status === 'pending') {
                $where .= " AND (pb.approval_status IS NULL OR pb.approval_status = 'pending' OR pb.status = 'pending')";
            } elseif ($status !== 'all') {
                $where .= " AND pb.approval_status = ?";
                $params[] = $status;
            }

            if ($search) {
                $where .= " AND (pb.booking_number LIKE ? OR COALESCE(u.name, pb.customer_name) LIKE ? OR p.plot_number LIKE ? OR p.plot_code LIKE ?)";
                $searchParam = "%{$search}%";
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
                $params[] = $searchParam;
            }

            $countStmt = $this->db->prepare(
                "SELECT COUNT(*) FROM plot_bookings pb
                 LEFT JOIN users u ON u.id = pb.customer_id
                 LEFT JOIN plots p ON p.id = pb.plot_id
                 {$where}"
            );
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();
            $pages = max(1, ceil($total / $perPage));
            $offset = ($page - 1) * $perPage;

            $stmt = $this->db->prepare(
                "SELECT pb.*, 
                        COALESCE(u.name, pb.customer_name, 'Direct Client') AS customer_name,
                        COALESCE(u.phone, pb.customer_phone, '—') AS customer_phone,
                        COALESCE(u.email, pb.customer_email, '—') AS customer_email,
                        COALESCE(p.plot_number, p.plot_code, '—') AS plot_code,
                        p.area_sqft AS plot_area,
                        c.name AS colony_name,
                        COALESCE(a.name, assoc_u.name, 'Direct Company') AS associate_name,
                        COALESCE(a.phone, assoc_u.phone, '—') AS associate_phone,
                        cbu.name AS created_by_name
                 FROM plot_bookings pb
                 LEFT JOIN users u ON u.id = pb.customer_id
                 LEFT JOIN plots p ON p.id = pb.plot_id
                 LEFT JOIN colonies c ON (c.id = pb.colony_id OR c.id = p.colony_id)
                 LEFT JOIN associates a ON (a.id = pb.associate_id OR a.user_id = pb.associate_id)
                 LEFT JOIN users assoc_u ON assoc_u.id = pb.associate_id
                 LEFT JOIN users cbu ON cbu.id = pb.created_by
                 {$where}
                 ORDER BY pb.id DESC
                 LIMIT {$perPage} OFFSET {$offset}"
            );
            $stmt->execute($params);
            $bookings = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            // Fetch attached documents and receipts for these bookings
            if (!empty($bookings)) {
                $bookingIds = array_column($bookings, 'id');
                $inClause = implode(',', array_map('intval', $bookingIds));
                
                $docRows = $this->db->query("SELECT booking_id, document_type, document_name, file_path, file_url, status FROM booking_documents WHERE booking_id IN ({$inClause}) ORDER BY id DESC")->fetchAll(\PDO::FETCH_ASSOC);
                $docsByBooking = [];
                foreach ($docRows as $dr) {
                    $docsByBooking[$dr['booking_id']][] = $dr;
                }

                $receiptRows = $this->db->query("SELECT booking_id, receipt_number, amount, payment_mode, transaction_ref, status FROM booking_payment_receipts WHERE booking_id IN ({$inClause}) ORDER BY id DESC")->fetchAll(\PDO::FETCH_ASSOC);
                $receiptsByBooking = [];
                foreach ($receiptRows as $rr) {
                    $receiptsByBooking[$rr['booking_id']][] = $rr;
                }

                foreach ($bookings as &$b) {
                    $b['documents'] = $docsByBooking[$b['id']] ?? [];
                    $b['receipts'] = $receiptsByBooking[$b['id']] ?? [];
                }
                unset($b);
            }

            // Pending count for badge
            $pendingStmt = $this->db->query(
                "SELECT COUNT(*) FROM plot_bookings WHERE approval_status IS NULL OR approval_status = 'pending' OR status = 'pending'"
            );
            $pendingCount = (int)$pendingStmt->fetchColumn();
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] approvalList() exception: " . $e->getMessage());
            $bookings = [];
            $pages = 1;
            $total = 0;
            $pendingCount = 0;
        }

        $this->render('admin/sales/booking-approvals', [
            'page_title'    => 'Booking Approvals',
            'page_heading'  => 'Booking Approval Queue',
            'bookings'      => $bookings,
            'pagination'    => ['page' => $page, 'pages' => $pages, 'total' => $total],
            'filters'       => ['status' => $status, 'search' => $search],
            'pendingCount'  => $pendingCount,
        ]);
    }

    public function approveBooking($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $id = (int)$id;

        try {
            $booking = $this->service->getBookingById($id);
            if (!$booking) {
                $this->setFlash('error', 'Booking not found');
                return $this->redirect('/admin/sales/approvals');
            }

            $notes = (string)($_POST['approval_notes'] ?? 'Approved by admin');
            [$tenantSql, $tenantParams] = $this->tenantWhere();
            $tid = (int)$this->tenantId();

            // 1. Advance status from pending to token_paid
            $newStatus = ($booking['status'] === 'pending' || empty($booking['status'])) ? 'token_paid' : $booking['status'];
            $this->db->prepare(
                "UPDATE plot_bookings SET approval_status = 'approved', status = ?, approval_notes = ?, approved_by = ?, approved_at = NOW() WHERE id = ?" . $tenantSql
            )->execute(array_merge([$newStatus, $notes, $_SESSION['admin_id'] ?? null, $id], $tenantParams));

            // 2. Ensure plot is booked
            if (!empty($booking['plot_id'])) {
                $this->db->prepare("UPDATE plots SET status = 'booked', customer_id = ?, updated_at = NOW() WHERE id = ?")
                    ->execute([(int)($booking['customer_id'] ?? 0) ?: null, (int)$booking['plot_id']]);
            }

            // 3. Clear pending token payment receipts (and log cashbook trail for cleared receipts)
            $pendingReceipts = [];
            try {
                $pendingReceipts = $this->db->fetchAll(
                    "SELECT id, tenant_id, booking_id, receipt_number, amount, payment_mode, transaction_ref, receipt_date
                     FROM booking_payment_receipts WHERE booking_id = ? AND status = 'pending'",
                    [$id]
                ) ?: [];
            } catch (\Throwable $e) { $pendingReceipts = []; }
            $this->db->prepare("UPDATE booking_payment_receipts SET status = 'cleared', updated_at = NOW() WHERE booking_id = ? AND status = 'pending'")
                ->execute([$id]);
            foreach ($pendingReceipts as $pr) {
                try {
                    $exists = $this->db->fetchOne("SELECT id FROM daily_cash_book WHERE reference_type = 'booking_payment_receipt' AND voucher_number = ? LIMIT 1", [(string)($pr['receipt_number'] ?? '')]);
                    if ($exists) continue;
                    $mode = strtolower((string)($pr['payment_mode'] ?? 'cash'));
                    $cbMode = match ($mode) {
                        'cash' => 'cash',
                        'cheque' => 'cheque',
                        default => 'upi',
                    };
                    $this->db->execute(
                        "INSERT INTO daily_cash_book (tenant_id, transaction_date, transaction_type, reference_type, reference_id, party_name, party_ledger, amount, payment_mode, narration, voucher_number, bank_account_id, recorded_by, approved_by, created_at)
                         VALUES (?, ?, 'receipt', 'booking_payment_receipt', ?, ?, 'booking', ?, ?, ?, ?, NULL, ?, ?, NOW())",
                        [
                            (int)($pr['tenant_id'] ?? $tid ?: 1),
                            !empty($pr['receipt_date']) ? date('Y-m-d', strtotime((string)$pr['receipt_date'])) : date('Y-m-d'),
                            (int)($pr['booking_id'] ?? $id),
                            'Booking#' . (int)($pr['booking_id'] ?? $id),
                            (float)($pr['amount'] ?? 0),
                            $cbMode,
                            mb_substr('Booking receipt cleared ' . ($pr['receipt_number'] ?? '') . (($pr['transaction_ref'] ?? '') !== '' ? ' | ref=' . $pr['transaction_ref'] : ''), 0, 500),
                            $pr['receipt_number'] ?? null,
                            (int)($_SESSION['admin_id'] ?? 0) ?: null,
                            (int)($_SESSION['admin_id'] ?? 0) ?: null,
                        ]
                    );
                } catch (\Throwable $e) { error_log('BookingLifecycle cashbook log failed: ' . $e->getMessage()); }
            }

            // 4. Mark pending booking documents as verified
            $this->db->prepare("UPDATE booking_documents SET status = 'verified', verified_by = ?, verified_at = NOW(), updated_at = NOW() WHERE booking_id = ? AND status = 'pending'")
                ->execute([$_SESSION['admin_id'] ?? null, $id]);

            // 5. Log status history (mapped to valid ENUM values)
            $validStatuses = ['token_paid','agreement_signed','emi_active','partially_paid','fully_paid','cancelled','transferred','registration_done'];
            $fromStatus = in_array($booking['status'] ?? '', $validStatuses, true) ? $booking['status'] : null;
            $toStatus = in_array($newStatus, $validStatuses, true) ? $newStatus : 'token_paid';

            $tenantCol = $tid > 1 ? ", tenant_id" : "";
            $tenantVal = $tid > 1 ? ", ?" : "";
            $tenantInsert = $tid > 1 ? [$tid] : [];
            $this->db->prepare(
                "INSERT INTO booking_status_history (booking_id, from_status, to_status, changed_by, reason, created_at{$tenantCol}) VALUES (?, ?, ?, ?, ?, NOW(){$tenantVal})"
            )->execute(array_merge([$id, $fromStatus, $toStatus, $_SESSION['admin_id'] ?? null, $notes], $tenantInsert));

            $this->setFlash('success', 'Booking ' . ($booking['booking_number'] ?? "#{$id}") . ' approved and plot allotment confirmed.');
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] approveBooking() exception: " . $e->getMessage());
            $this->setFlash('error', 'Approval failed: ' . $e->getMessage());
        }
        return $this->redirect('/admin/sales/approvals');
    }

    public function rejectBooking($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $id = (int)$id;

        try {
            $booking = $this->service->getBookingById($id);
            if (!$booking) {
                $this->setFlash('error', 'Booking not found');
                return $this->redirect('/admin/sales/approvals');
            }

            $notes = (string)($_POST['rejection_reason'] ?? 'Rejected by admin');
            [$tenantSql, $tenantParams] = $this->tenantWhere();
            $tid = (int)$this->tenantId();

            // 1. Update plot_bookings: approval_status = 'rejected', status = 'cancelled'
            $this->db->prepare(
                "UPDATE plot_bookings SET approval_status = 'rejected', status = 'cancelled', approval_notes = ?, approved_by = ?, approved_at = NOW() WHERE id = ?" . $tenantSql
            )->execute(array_merge([$notes, $_SESSION['admin_id'] ?? null, $id], $tenantParams));

            // 2. CRITICAL: Release the plot back to available!
            if (!empty($booking['plot_id'])) {
                $this->db->prepare("UPDATE plots SET status = 'available', held_by = NULL, held_at = NULL, hold_expires_at = NULL, customer_id = NULL, updated_at = NOW() WHERE id = ?")
                    ->execute([(int)$booking['plot_id']]);
            }

            // 3. Mark pending receipts as cancelled
            $this->db->prepare("UPDATE booking_payment_receipts SET status = 'cancelled', updated_at = NOW() WHERE booking_id = ? AND status = 'pending'")
                ->execute([$id]);

            // 4. Mark pending documents as rejected
            $this->db->prepare("UPDATE booking_documents SET status = 'rejected', verified_by = ?, verified_at = NOW(), updated_at = NOW() WHERE booking_id = ? AND status = 'pending'")
                ->execute([$_SESSION['admin_id'] ?? null, $id]);

            // 5. If linked lead, revert status to 'contacted'
            if (!empty($booking['lead_id'])) {
                $this->db->prepare("UPDATE leads SET status = 'contacted', updated_at = NOW() WHERE id = ?")->execute([$booking['lead_id']]);
                try {
                    $this->db->prepare("INSERT INTO lead_activities (lead_id, activity_type, description, old_value, new_value, created_by, created_at) VALUES (?, 'status_change', ?, 'closed_won', 'contacted', ?, NOW())")
                        ->execute([$booking['lead_id'], 'Booking rejected by admin: ' . substr($notes, 0, 100), $_SESSION['admin_id'] ?? null]);
                } catch (\Throwable $le) {}
            }

            // 6. Log status history (mapped to valid ENUM values)
            $validStatuses = ['token_paid','agreement_signed','emi_active','partially_paid','fully_paid','cancelled','transferred','registration_done'];
            $fromStatus = in_array($booking['status'] ?? '', $validStatuses, true) ? $booking['status'] : null;

            $tenantCol = $tid > 1 ? ", tenant_id" : "";
            $tenantVal = $tid > 1 ? ", ?" : "";
            $tenantInsert = $tid > 1 ? [$tid] : [];
            $this->db->prepare(
                "INSERT INTO booking_status_history (booking_id, from_status, to_status, changed_by, reason, created_at{$tenantCol}) VALUES (?, ?, 'cancelled', ?, ?, NOW(){$tenantVal})"
            )->execute(array_merge([$id, $fromStatus, $_SESSION['admin_id'] ?? null, $notes], $tenantInsert));

            $this->setFlash('success', 'Booking ' . ($booking['booking_number'] ?? "#{$id}") . ' rejected and plot has been released back to available.');
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] rejectBooking() exception: " . $e->getMessage());
            $this->setFlash('error', 'Rejection failed: ' . $e->getMessage());
        }
        return $this->redirect('/admin/sales/approvals');
    }

    /* =========================================================
     *  Commissions
     * ========================================================= */

    public function commissions()
    {
        $this->requireAdmin();
        $rows = [];
        $summary = ['total' => 0.0, 'pending' => 0.0, 'paid' => 0.0, 'count' => 0];
        try {
            $stmt = $this->db->query(
                "SELECT ml.*, pb.booking_number, u.name AS beneficiary_name
                 FROM mlm_commission_ledger ml
                 JOIN plot_bookings pb ON pb.id = ml.booking_id
                 LEFT JOIN users u ON u.id = ml.beneficiary_user_id
                 ORDER BY ml.id DESC LIMIT 200"
            );
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $summary['count']++;
                $summary['total'] += (float)$r['amount'];
                if ($r['status'] === 'paid' || $r['status'] === 'approved') {
                    $summary['paid'] += (float)$r['amount'];
                } else {
                    $summary['pending'] += (float)$r['amount'];
                }
            }
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] " . __METHOD__ . "() exception: " . $e->getMessage());
        }
        $this->render('admin/sales/commissions', [
            'page_title'   => 'Commissions',
            'page_heading' => 'Sales Commissions',
            'commissions'  => $rows,
            'summary'      => $summary,
        ]);
    }

    /* =========================================================
     *  Refunds
     * ========================================================= */

    public function refunds()
    {
        $this->requireAdmin();
        $rows = [];
        $summary = ['total' => 0.0, 'pending' => 0, 'processed' => 0];
        try {
            $tid = (int) $this->tenantId();
            $tidSql = $tid > 1 ? ' AND r.tenant_id = ?' : '';
            $stmt = $this->db->prepare(
                "SELECT r.*, pb.booking_number, u.name AS customer_name
                 FROM booking_refunds r
                 JOIN plot_bookings pb ON pb.id = r.booking_id
                 LEFT JOIN users u ON u.id = pb.customer_id
                 WHERE 1=1{$tidSql}
                 ORDER BY r.id DESC LIMIT 200"
            );
            $stmt->execute($tid > 1 ? [$tid] : []);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            // Staggered installment progress per refund (deed Sec 2.9).
            $schedulesByRefund = [];
            if ($rows !== []) {
                $refundIds = implode(',', array_map('intval', array_column($rows, 'id')));
                $schStmt = $this->db->prepare(
                    "SELECT * FROM booking_refund_schedules WHERE refund_id IN ({$refundIds})" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY refund_id, installment_no"
                );
                $schStmt->execute($tid > 1 ? [$tid] : []);
                foreach ($schStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $sch) {
                    $schedulesByRefund[(int)$sch['refund_id']][] = $sch;
                }
            }
            foreach ($rows as &$row) {
                $row['installments'] = $schedulesByRefund[(int)$row['id']] ?? [];
            }
            unset($row);
            foreach ($rows as $r) {
                $summary['total'] += (float)$r['refund_amount'];
                if ($r['status'] === 'processed' || $r['status'] === 'approved') {
                    $summary['processed']++;
                } else {
                    $summary['pending']++;
                }
            }
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] " . __METHOD__ . "() exception: " . $e->getMessage());
}
        $this->render('admin/sales/refunds', [
            'page_title'   => 'Refunds',
            'page_heading' => 'Booking Refunds',
            'refunds'      => $rows,
            'summary'      => $summary,
        ]);
    }

    /**
     * Record refund outcome (R2-5 remainder). RECORDING ONLY: the desk
     * assesses charges per agreement and records the bank transaction the
     * accounts team executed — this system never moves money itself.
     * CAS: only a still-pending row transitions.
     */
    public function processRefund($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $adminId = (int) ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
        if ($adminId <= 0) {
            $this->setFlash('error', 'Could not resolve acting admin — sign in again.');
            $this->redirect('/admin/sales/refunds');
            return;
        }
        $decision = (string) ($_POST['decision'] ?? '');
        if (!in_array($decision, ['processed', 'rejected'], true)) {
            $this->setFlash('error', 'Invalid refund decision.');
            $this->redirect('/admin/sales/refunds');
            return;
        }

        $tid = (int) $this->tenantId();
        $row = $this->db->fetchOne(
            "SELECT * FROM booking_refunds WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "") . " LIMIT 1",
            $tid > 1 ? [(int) $id, $tid] : [(int) $id]
        );
        if (!$row || ($row['status'] ?? '') !== 'pending') {
            $this->setFlash('error', 'Refund request not found or already decided.');
            $this->redirect('/admin/sales/refunds');
            return;
        }

        $reason = mb_substr(trim((string) ($_POST['deduction_reason'] ?? '')), 0, 1000);
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';

        if ($decision === 'rejected') {
            $params = [$adminId, (int) $id];
            if ($tid > 1) {
                $params[] = $tid;
            }
            $reasonSql = $reason !== '' ? ', deduction_reason = ?' : '';
            if ($reason !== '') {
                $params = array_merge([$adminId, $reason, (int) $id], $tid > 1 ? [$tid] : []);
            }
            $updStmt = $this->db->prepare(
                "UPDATE booking_refunds SET status = 'rejected', processed_by = ?{$reasonSql} WHERE id = ? AND status = 'pending'{$tidSql}"
            );
            $updStmt->execute($params);
            $stmt = $updStmt;
        } else {
            $chargeRaw = trim((string) ($_POST['cancellation_charge'] ?? '0'));
            $charge = is_numeric($chargeRaw) ? (float) $chargeRaw : -1.0;
            $paidBase = (float) ($row['refund_amount'] ?? 0);
            if ($charge < 0 || !is_finite($charge) || $charge > $paidBase) {
                $this->setFlash('error', 'Cancellation charge must be between 0 and the paid amount (₹' . number_format($paidBase, 2) . ').');
                $this->redirect('/admin/sales/refunds');
                return;
            }
            $mode = (string) ($_POST['refund_mode'] ?? 'bank_transfer');
            if (!in_array($mode, ['cash', 'cheque', 'neft', 'rtgs', 'upi', 'bank_transfer'], true)) {
                $mode = 'bank_transfer';
            }
            $txnRef = mb_substr(trim((string) ($_POST['transaction_ref'] ?? '')), 0, 100);
            $refundDate = trim((string) ($_POST['refund_date'] ?? ''));
            if ($refundDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $refundDate) || strtotime($refundDate) === false) {
                $refundDate = date('Y-m-d');
            }
            $finalRefund = round($paidBase - $charge, 2);
            $params = [$finalRefund, round($charge, 2), $reason !== '' ? $reason : (string) ($row['deduction_reason'] ?? ''), $mode, $txnRef !== '' ? $txnRef : null, $refundDate, $adminId, (int) $id];
            if ($tid > 1) {
                $params[] = $tid;
            }
            $updStmt = $this->db->prepare(
                "UPDATE booking_refunds SET status = 'processed', refund_amount = ?, cancellation_charge = ?, deduction_reason = ?, refund_mode = ?, transaction_ref = ?, refund_date = ?, processed_by = ? WHERE id = ? AND status = 'pending'{$tidSql}"
            );
            $updStmt->execute($params);
            $stmt = $updStmt;
            // Staggered schedule on the FINAL refund (deed Sec 2.9): build it
            // now so the desk can record installments one by one. The refund
            // row stays 'processed' only when every installment is paid —
            // reopen to pending while installments remain unpaid.
            if ($updStmt->rowCount() > 0 && $finalRefund > 0) {
                try {
                    // Mirror count: as many refund installments as the
                    // customer himself paid (owner rule 2026-12-09).
                    $paidN = 0;
                    try {
                        $cStmt = $this->db->prepare(
                            "SELECT COUNT(*) FROM booking_payment_schedules WHERE booking_id = ? AND status = 'paid'" . ($tid > 1 ? " AND tenant_id = ?" : "")
                        );
                        $cStmt->execute($tid > 1 ? [(int)$row['booking_id'], $tid] : [(int)$row['booking_id']]);
                        $paidN = (int)$cStmt->fetchColumn();
                        if ($paidN <= 0) {
                            $cStmt2 = $this->db->prepare(
                                "SELECT COUNT(*) FROM booking_emis WHERE booking_id = ? AND status = 'paid'" . ($tid > 1 ? " AND tenant_id = ?" : "")
                            );
                            $cStmt2->execute($tid > 1 ? [(int)$row['booking_id'], $tid] : [(int)$row['booking_id']]);
                            $paidN = (int)$cStmt2->fetchColumn();
                        }
                    } catch (\Throwable $e) {
                        error_log('[BookingLifecycleController::processRefund] paid-count: ' . $e->getMessage());
                    }
                    $this->service->createRefundSchedule((int)$id, (int)$row['booking_id'], $finalRefund, $paidN);
                    $this->db->execute(
                        "UPDATE booking_refunds SET status = 'pending' WHERE id = ? AND status = 'processed'" . ($tid > 1 ? " AND tenant_id = ?" : ""),
                        $tid > 1 ? [(int) $id, $tid] : [(int) $id]
                    );
                } catch (\Throwable $e) {
                    error_log('[BookingLifecycleController::processRefund] schedule: ' . $e->getMessage());
                }
            }
        }

        $updated = $stmt ? $stmt->rowCount() : 0;
        $this->setFlash($updated > 0 ? 'success' : 'error', $updated > 0
            ? 'Refund request marked ' . $decision . ' (recorded — accounts team executes payment via bank).'
            : 'Refund changed concurrently — reload and retry.');
        $this->redirect('/admin/sales/refunds');
    }

    /**
     * Record one staggered refund installment as paid (admin desk).
     * Recording only: accounts executes the bank transfer first.
     */
    public function refundInstallmentPaid($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $scheduleId = (int)$id;
        $paidDate = trim((string)($_POST['paid_date'] ?? ''));
        if ($paidDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $paidDate) || strtotime($paidDate) === false) {
            $paidDate = date('Y-m-d');
        }
        $result = $this->service->recordRefundInstallmentPaid(
            $scheduleId,
            (float)($_POST['paid_amount'] ?? 0),
            mb_substr(trim((string)($_POST['payment_method'] ?? '')), 0, 50),
            mb_substr(trim((string)($_POST['transaction_ref'] ?? '')), 0, 100),
            $paidDate
        );
        if (!empty($result['success'])) {
            $remaining = (float)($result['remaining'] ?? 0);
            $this->setFlash('success', $remaining <= 0.005
                ? 'Refund installment recorded — poora refund complete, refund processed mark ho gaya.'
                : 'Installment recorded. Bacha hua refund: ₹' . number_format($remaining, 2) . ' (baaki kishten pending hain).');
        } else {
            $this->setFlash('error', $result['error'] ?? 'Installment record fail.');
        }
        $this->redirect('/admin/sales/refunds');
    }

    /* =========================================================
     *  RERA compliance
     * ========================================================= */

    public function reraCompliance()
    {
        $this->requireAdmin();
        $colonies = $this->fetchColonies();
        $selectedColony = (int)($_GET['colony_id'] ?? ($colonies[0]['id'] ?? 0));
        $rows = $selectedColony > 0
            ? $this->service->getReraCompliance($selectedColony)
            : [];
        $this->render('admin/sales/rera-compliance', [
            'page_title'     => 'RERA Compliance',
            'page_heading'   => 'RERA 70% Escrow + Quarterly Progress',
            'colonies'       => $colonies,
            'selected_colony' => $selectedColony,
            'rows'           => $rows,
        ]);
    }

    public function reraComplianceStore()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $colonyId  = (int)($_POST['colony_id']   ?? 0);
        $year      = (int)($_POST['year']        ?? date('Y'));
        $quarter   = (string)($_POST['quarter']  ?? 'Q1');
        $progress  = (float)($_POST['progress'] ?? 0);
        $withdrawn = (float)($_POST['withdrawn']?? 0);
        $result = $this->service->updateReraCompliance($colonyId, $year, $quarter, $progress, $withdrawn);
        if (!empty($result['success'])) {
            $this->setFlash('success', 'RERA compliance recorded');
        } else {
            $this->setFlash('error', $result['error'] ?? 'Failed');
        }
        return $this->redirect('/admin/sales/rera?colony_id=' . $colonyId);
    }

    /* =========================================================
     *  Registry / NOC check
     * ========================================================= */

    public function registryCheck($id)
    {
        $this->requireAdmin();
        $id = (int)$id;

        $mwSvc = new \App\Services\Accounting\MoneyWorkflowService();
        $eligibility = $mwSvc->checkRegistryEligibility($id);
        $booking = $eligibility['booking'] ?? null;

        if (!$booking) {
            $this->setFlash('error', 'Booking not found');
            return $this->redirect('/admin/sales/bookings');
        }

        $this->render('admin/sales/registry_check', [
            'page_title'   => 'Registry / NOC Check',
            'page_heading' => 'Registry / NOC — ' . htmlspecialchars((string)($booking['booking_number'] ?? '')),
            'booking'      => $booking,
            'eligibility'  => $eligibility,
            'exceptions'   => (new \App\Services\Legal\RegistrationExceptionService())->history($id),
            'clearance'    => (new \App\Services\Legal\RegistrationExceptionService())->clearance($id),
            'canApprove'   => in_array((string)$this->getUserRole(), \App\Services\Legal\RegistrationExceptionService::APPROVER_ROLES, true),
        ]);
    }

    /**
     * Request a pre-payment registration exception (recorded, needs approval).
     */
    public function requestRegistryException($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $bookingId = (int)$id;

        $elig = (new \App\Services\Accounting\MoneyWorkflowService())->checkRegistryEligibility($bookingId);
        $b = $elig['booking'] ?? [];
        $pending = max(0.0, (float)($b['agreement_value'] ?? 0) - (float)($b['total_paid'] ?? 0));

        $res = (new \App\Services\Legal\RegistrationExceptionService())->request(
            $bookingId,
            (int)$this->getUserId(),
            (string)$this->getUserRole(),
            (string)($_POST['reason'] ?? ''),
            $pending
        );
        $this->setFlash(!empty($res['success']) ? 'success' : 'error', !empty($res['success'])
            ? 'Exception request created - awaiting approval.'
            : (string)($res['error'] ?? 'Could not create the request'));
        return $this->redirect('/admin/sales/bookings/' . $bookingId . '/registry-check');
    }

    public function approveRegistryException($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $res = (new \App\Services\Legal\RegistrationExceptionService())->approve(
            (int)($_POST['exception_id'] ?? 0),
            (int)$this->getUserId(),
            (string)$this->getUserRole()
        );
        $this->setFlash(!empty($res['success']) ? 'success' : 'error', !empty($res['success'])
            ? 'Exception approved - registration is now allowed for this booking.'
            : (string)($res['error'] ?? 'Could not approve'));
        return $this->redirect('/admin/sales/bookings/' . (int)$id . '/registry-check');
    }

    public function rejectRegistryException($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $res = (new \App\Services\Legal\RegistrationExceptionService())->reject(
            (int)($_POST['exception_id'] ?? 0),
            (int)$this->getUserId(),
            (string)$this->getUserRole(),
            (string)($_POST['rejection_reason'] ?? '')
        );
        $this->setFlash(!empty($res['success']) ? 'success' : 'error', !empty($res['success'])
            ? 'Exception rejected.'
            : (string)($res['error'] ?? 'Could not reject'));
        return $this->redirect('/admin/sales/bookings/' . (int)$id . '/registry-check');
    }

    /* =========================================================
     *  7-Stage Registry Milestone Stepper
     * ========================================================= */

    public function registryStepper($id)
    {
        $this->requireAdmin();
        $id = (int)$id;

        $booking = $this->service->getBookingById($id);
        if (!$booking) {
            $this->setFlash('error', 'Booking not found');
            return $this->redirect('/admin/sales/bookings');
        }

        // Get payment schedule
        $schedule = $this->service->getPaymentSchedule($id);

        // Get registry milestones (create if not exist)
        $milestones = $this->getOrCreateRegistryMilestones($id);

        // Get eligibility for final stage
        $mwSvc = new \App\Services\Accounting\MoneyWorkflowService();
        $eligibility = $mwSvc->checkRegistryEligibility($id);

        $this->render('admin/sales/registry_stepper', [
            'page_title'   => 'Registry Milestone Tracker',
            'page_heading' => '7-Stage Registry Tracker — ' . htmlspecialchars((string)($booking['booking_number'] ?? '')),
            'booking'      => $booking,
            'schedule'     => $schedule,
            'milestones'   => $milestones,
            'eligibility'  => $eligibility,
        ]);
    }

    /**
     * Registry-day dossier packet — single printable A4 compile for the
     * Sub-Registrar / Tehsil visit. Read-only: every prefilled value comes
     * from live tables; anything unknown renders as a blank fill-in line
     * (never invented).
     * Route: GET /admin/sales/bookings/{id}/registry-packet
     */
    public function registryPacket($id)
    {
        $this->requireAdmin();
        $id = (int)$id;

        $booking = $this->service->getBookingById($id);
        if (!$booking) {
            $this->setFlash('error', 'Booking not found');
            return $this->redirect('/admin/sales/bookings');
        }

        $schedule    = $this->service->getPaymentSchedule($id);
        $milestones  = $this->getOrCreateRegistryMilestones($id);
        $mwSvc       = new \App\Services\Accounting\MoneyWorkflowService();
        $eligibility = $mwSvc->checkRegistryEligibility($id);

        // Full plot row (khasra/survey/facing live here, not in getBookingById).
        $plot = [];
        try {
            $plot = $this->db->fetchOne(
                "SELECT p.*, c.name AS colony_name FROM plots p
                 LEFT JOIN colonies c ON c.id = p.colony_id WHERE p.id = ? LIMIT 1",
                [(int)($booking['plot_id'] ?? 0)]
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleController::registryPacket] plot: ' . $e->getMessage());
        }

        // Buyer KYC row (only real columns).
        $customer = [];
        try {
            $customer = $this->db->fetchOne(
                "SELECT id, name, email, phone, address, pan_number, aadhaar_number, kyc_status
                 FROM users WHERE id = ? LIMIT 1",
                [(int)($booking['customer_id'] ?? 0)]
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleController::registryPacket] customer: ' . $e->getMessage());
        }

        // Latest title certificate for this plot, if the legal desk made one.
        $titleCert = [];
        try {
            $titleCert = $this->db->fetchOne(
                "SELECT * FROM title_certificates WHERE plot_id = ? ORDER BY id DESC LIMIT 1",
                [(int)($booking['plot_id'] ?? 0)]
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('[BookingLifecycleController::registryPacket] title: ' . $e->getMessage());
        }

        // Joint co-owners for the deed parties block.
        $packetCoOwners = $this->fetchCoOwners($id);

        // Sub-registrar appointment = milestone 5 reference/notes, if recorded.
        $appointment = '';
        foreach ($milestones as $m) {
            if (($m['stage_number'] ?? 0) == 5) {
                $appointment = trim((string)($m['reference_no'] ?? '') . ' ' . (string)($m['notes'] ?? ''));
                break;
            }
        }

        $paid = 0.0;
        $due = 0.0;
        foreach ($schedule as $s) {
            $paid += (float)($s['paid_amount'] ?? $s['amount_paid'] ?? 0);
            $due  += max(0, (float)($s['amount'] ?? $s['due_amount'] ?? 0) - (float)($s['paid_amount'] ?? $s['amount_paid'] ?? 0));
        }

        $this->render('admin/sales/registry_packet', [
            'page_title'  => 'Registry Dossier — ' . ($booking['booking_number'] ?? ''),
            'booking'     => $booking,
            'plot'        => $plot,
            'customer'    => $customer,
            'schedule'    => $schedule,
            'milestones'  => $milestones,
            'eligibility' => $eligibility,
            'titleCert'   => $titleCert,
            'appointment' => $appointment,
            'paid_total'  => $paid,
            'due_total'   => $due,
            'co_owners'   => $packetCoOwners,
        ]);
    }

    /**
     * Update a registry milestone
     */
    public function updateRegistryMilestone($bookingId, $stage)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $bookingId = (int)$bookingId;
        $stage = (int)$stage;
        $data = [
            'status'         => $_POST['status'] ?? 'pending',
            'completed_date' => $_POST['completed_date'] ?? null,
            'notes'          => $_POST['notes'] ?? '',
            'document_path'  => $_POST['document_path'] ?? '',
            'reference_no'   => $_POST['reference_no'] ?? '',
            'updated_by'     => $_SESSION['admin_id'] ?? null,
        ];

        $result = $this->updateMilestone($bookingId, $stage, $data);

        if (!empty($result['success'])) {
            $this->setFlash('success', 'Milestone updated');
        } else {
            $this->setFlash('error', $result['error'] ?? 'Failed to update milestone');
        }
        return $this->redirect('/admin/sales/bookings/' . $bookingId . '/registry-stepper');
    }

    /**
     * Get or create registry milestones for a booking
     */
    private function getOrCreateRegistryMilestones(int $bookingId): array
    {
        try {
            $milestones = $this->db->prepare(
                "SELECT * FROM booking_registry_milestones WHERE booking_id = ? ORDER BY stage_number ASC"
            );
            $milestones->execute([$bookingId]);
            $rows = $milestones->fetchAll(\PDO::FETCH_ASSOC);

            // If no milestones exist, create default 7 stages
            if (empty($rows)) {
                $stages = $this->getDefaultRegistryStages();
                foreach ($stages as $stage) {
                    $this->db->prepare(
                        "INSERT INTO booking_registry_milestones (booking_id, stage_number, stage_name, stage_key, description, status, required, sort_order, created_at) VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, NOW())"
                    )->execute([
                        $bookingId,
                        $stage['number'],
                        $stage['name'],
                        $stage['key'],
                        $stage['description'],
                        $stage['required'] ? 1 : 0,
                        $stage['number']
                    ]);
                }
                $rows = $stages;
                foreach ($rows as &$r) {
                    $r['id'] = 0;
                    $r['status'] = 'pending';
                    $r['completed_date'] = null;
                    $r['notes'] = '';
                    $r['document_path'] = '';
                    $r['reference_no'] = '';
                }
            }

            return $rows;
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] getOrCreateRegistryMilestones exception: " . $e->getMessage());
            return $this->getDefaultRegistryStages();
        }
    }

    /**
     * Default 7 registry stages
     */
    private function getDefaultRegistryStages(): array
    {
        return [
            ['number' => 1, 'key' => 'token_paid', 'name' => 'Token / Booking Advance', 'description' => 'Initial booking token paid and booking confirmed', 'required' => true],
            ['number' => 2, 'key' => 'agreement_signed', 'name' => '25% Agreement to Sell (ATS / Biyana)', 'description' => 'Agreement to Sell executed, 25% payment completed', 'required' => true],
            ['number' => 3, 'key' => 'full_payment_cleared', 'name' => 'Full Payment Clearance / Bank Loan Disbursal', 'description' => '100% payment received or bank loan disbursed', 'required' => true],
            ['number' => 4, 'key' => 'stamp_duty', 'name' => 'Stamp Duty & Challan Generation', 'description' => 'Stamp duty paid, challan generated and submitted', 'required' => true],
            ['number' => 5, 'key' => 'sub_registrar_appointment', 'name' => 'Sub-Registrar Office Appointment', 'description' => 'Appointment booked for registry at Sub-Registrar Office', 'required' => true],
            ['number' => 6, 'key' => 'registry_deed_uploaded', 'name' => 'Registry Deed (Bahi No. & PDF Scan) Upload', 'description' => 'Registry deed executed, Bahi number recorded, PDF uploaded', 'required' => true],
            ['number' => 7, 'key' => 'mutation_possession', 'name' => 'Dakhil Kharij (Mutation) & Physical Possession', 'description' => 'Mutation completed, physical possession handed over, pillars demarcated', 'required' => true],
        ];
    }

    /**
     * Update a specific milestone
     */
    private function updateMilestone(int $bookingId, int $stage, array $data): array
    {
        try {
            $status = (string)($data['status'] ?? 'pending');
            $stageRow = $this->db->fetch(
                "SELECT stage_key, stage_name FROM booking_registry_milestones WHERE booking_id = ? AND stage_number = ? LIMIT 1",
                [$bookingId, $stage]
            );
            $stageKey = (string)($stageRow['stage_key'] ?? '');
            $stageName = (string)($stageRow['stage_name'] ?? ('Stage ' . $stage));

            // Stage 3 is a fact ("full payment cleared"), not a manual override.
            // Do not allow marking it completed unless the booking is actually paid.
            if ($status === 'completed' && $stageKey === 'full_payment_cleared') {
                $elig = (new \App\Services\Accounting\RegistryNocService())->checkRegistryEligibility($bookingId);
                $checks = is_array($elig['checks'] ?? null) ? $elig['checks'] : [];
                $paymentComplete = !empty($checks['payment_complete']);
                if (!$paymentComplete) {
                    $pending = 0.0;
                    $booking = is_array($elig['booking'] ?? null) ? $elig['booking'] : [];
                    $agreement = (float)($booking['agreement_value'] ?? 0);
                    // total_paid is not on plot_bookings; compute from credited schedule.
                    try {
                        $paidStmt = $this->db->prepare("SELECT COALESCE(SUM(paid_amount),0) FROM booking_payment_schedules WHERE booking_id = ? AND deleted_at IS NULL");
                        $paidStmt->execute([$bookingId]);
                        $paid = (float)$paidStmt->fetchColumn();
                        $pending = max(0.0, $agreement - $paid);
                    } catch (\Throwable $e) {
                        $pending = max(0.0, $agreement);
                    }
                    return [
                        'success' => false,
                        'error' => 'Cannot mark "' . $stageName . '" as completed: payment is not fully cleared (pending Rs. ' . number_format($pending, 2) . ').',
                    ];
                }
            }

            $fields = ['status = ?', 'notes = ?', 'document_path = ?', 'reference_no = ?', 'updated_by = ?', 'updated_at = NOW()'];
            $params = [$status, $data['notes'], $data['document_path'], $data['reference_no'], $data['updated_by']];

            if (!empty($data['completed_date'])) {
                $fields[] = 'completed_date = ?';
                $params[] = $data['completed_date'];
            }

            $params[] = $bookingId;
            $params[] = $stage;

            $sql = "UPDATE booking_registry_milestones SET " . implode(', ', $fields) . " WHERE booking_id = ? AND stage_number = ?";
            $this->db->prepare($sql)->execute($params);

            // Log activity
            if (isset($this->loggingService)) {
                $this->loggingService->logUserActivity($_SESSION['user_id'] ?? 0, 'registry_milestone_updated', [
                    'booking_id' => $bookingId,
                    'stage' => $stage,
                    'status' => $data['status'],
                ]);
            }

            // Customer alert on stage completion (email + SMS + WhatsApp; best-effort)
            if (($data['status'] ?? '') === 'completed') {
                try {
                    $ms = $this->db->prepare("SELECT stage_name FROM booking_registry_milestones WHERE booking_id = ? AND stage_number = ?");
                    $ms->execute([$bookingId, $stage]);
                    $stageName = $ms->fetch(\PDO::FETCH_ASSOC)['stage_name'] ?? ('Stage ' . $stage);
                    $nx = $this->db->prepare("SELECT stage_name FROM booking_registry_milestones WHERE booking_id = ? AND stage_number = ? AND status != 'completed'");
                    $nx->execute([$bookingId, $stage + 1]);
                    $nextStage = $nx->fetch(\PDO::FETCH_ASSOC)['stage_name'] ?? '';
                    $booking = $this->service->getBookingById($bookingId);
                    if ($booking && !empty($booking['customer_id'])) {
                        $cu = $this->db->prepare("SELECT id, name, email, phone FROM users WHERE id = ?");
                        $cu->execute([(int)$booking['customer_id']]);
                        $customer = $cu->fetch(\PDO::FETCH_ASSOC);
                        if ($customer) {
                            (new \App\Services\BookingNotificationService())->sendRegistryMilestoneUpdate(
                                $booking, $customer, $stage, $stageName,
                                (string)($data['reference_no'] ?? ''), (string)$nextStage
                            );
                        }
                    }
                } catch (\Throwable $e) {
                    error_log("[BookingLifecycleController] milestone alert failed (non-blocking): " . $e->getMessage());
                }
            }

            return ['success' => true];
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] updateMilestone exception: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function generateNoc($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $id = (int)$id;

        $mwSvc = new \App\Services\Accounting\MoneyWorkflowService();
        $generatedBy = (int)($_SESSION['admin_id'] ?? 1);
        $result = $mwSvc->generateNoc($id, $generatedBy);

        if (!empty($result['success'])) {
            $this->json([
                'success'    => true,
                'noc_id'     => $result['noc_id'],
                'noc_number' => $result['noc_number'],
                'generated_at' => $result['generated_at'],
            ]);
        } else {
            $this->json([
                'success' => false,
                'error'   => $result['error'] ?? 'Failed to generate NOC',
                'reasons' => $result['reasons'] ?? [],
            ], 422);
        }
    }

    /* =========================================================
     *  Helper data fetchers (private)
     * ========================================================= */

    private function fetchReceipts(int $bookingId): array
    {
        try {
            $s = $this->db->prepare(
                "SELECT * FROM booking_payment_receipts
                 WHERE booking_id = ? ORDER BY receipt_date DESC, id DESC"
            );
            $s->execute([$bookingId]);
            return $s->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] " . __METHOD__ . "() exception: " . $e->getMessage());
 return []; }
    }

    private function fetchDemandLetters(int $bookingId): array
    {
        try {
            $s = $this->db->prepare(
                "SELECT * FROM booking_demand_letters
                 WHERE booking_id = ? ORDER BY generated_date DESC, id DESC"
            );
            $s->execute([$bookingId]);
            return $s->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] " . __METHOD__ . "() exception: " . $e->getMessage());
 return []; }
    }

    private function fetchDocuments(int $bookingId): array
    {
        try {
            $s = $this->db->prepare(
                "SELECT * FROM booking_documents
                 WHERE booking_id = ? ORDER BY id DESC"
            );
            $s->execute([$bookingId]);
            return $s->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] " . __METHOD__ . "() exception: " . $e->getMessage());
 return []; }
    }

    private function fetchStatusHistory(int $bookingId): array
    {
        try {
            $s = $this->db->prepare(
                "SELECT bsh.*, u.name AS changed_by_name
                 FROM booking_status_history bsh
                 LEFT JOIN users u ON u.id = bsh.changed_by
                 WHERE bsh.booking_id = ?
                 ORDER BY bsh.id DESC LIMIT 50"
            );
            $s->execute([$bookingId]);
            return $s->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] " . __METHOD__ . "() exception: " . $e->getMessage());
 return []; }
    }

    private function fetchCommissions(int $bookingId): array
    {
        try {
            $s = $this->db->prepare(
                "SELECT ml.*, u.name AS beneficiary_name
                 FROM mlm_commission_ledger ml
                 LEFT JOIN users u ON u.id = ml.beneficiary_user_id
                 WHERE ml.booking_id = ?
                 ORDER BY ml.level ASC, ml.id ASC"
            );
            $s->execute([$bookingId]);
            return $s->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] " . __METHOD__ . "() exception: " . $e->getMessage());
        return []; }
    }

    private function fetchInstallment(int $id): ?array
    {
        try {
            $s = $this->db->prepare("SELECT * FROM booking_payment_schedules WHERE id = ?");
            $s->execute([$id]);
            $row = $s->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] " . __METHOD__ . "() exception: " . $e->getMessage());
 return null; }
    }

    private function fetchAvailablePlots(bool $includeBooked = false): array
    {
        try {
            $sql = "SELECT p.id, p.plot_number, p.plot_code, p.area_sqft, p.total_price, p.block,
                           p.colony_id, c.name AS colony_name
                    FROM plots p
                    LEFT JOIN colonies c ON c.id = p.colony_id
                    " . ($includeBooked ? '' : "WHERE p.status = 'available'") . "
                    ORDER BY c.name, p.plot_number
                    LIMIT 500";
            return $this->db->query($sql)->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] " . __METHOD__ . "() exception: " . $e->getMessage());
 return []; }
    }

    private function fetchCustomers(): array
    {
        try {
            [$tidSql, $tidParams] = $this->tenantWhere();
            $s = $this->db->prepare(
                "SELECT id, name, email, phone FROM users
                 WHERE role = 'customer'{$tidSql}
                 ORDER BY name LIMIT 500"
            );
            $s->execute($tidParams);
            return $s->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] " . __METHOD__ . "() exception: " . $e->getMessage());
 return []; }
    }

    private function fetchAssociates(): array
    {
        try {
            return $this->db->query(
                "SELECT u.id, u.name, u.email, u.phone FROM users u
                 JOIN associate_profiles ap ON ap.user_id = u.id
                 WHERE u.role = 'associate' AND u.status = 'active'
                 ORDER BY u.name LIMIT 200"
            )->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] " . __METHOD__ . "() exception: " . $e->getMessage());
 return []; }
    }

    private function fetchSalesManagers(): array
    {
        try {
            [$tidSql, $tidParams] = $this->tenantWhere();
            $s = $this->db->prepare(
                "SELECT id, name, email FROM users
                 WHERE role IN ('admin','manager','employee'){$tidSql}
                 ORDER BY name LIMIT 100"
            );
            $s->execute($tidParams);
            return $s->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("[BookingLifecycleController] " . __METHOD__ . "() exception: " . $e->getMessage());
 return []; }
    }

    private function fetchColonies(): array
    {
        try {
            return $this->db->query(
                "SELECT id, name FROM colonies WHERE is_active = 1 ORDER BY name"
            )->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            try {
                return $this->db->query("SELECT id, name FROM colonies ORDER BY name LIMIT 50")
                                ->fetchAll(\PDO::FETCH_ASSOC);
            } catch (\Throwable $e2) {
                error_log("[BookingLifecycleController] fetchColonies() exception: " . $e2->getMessage());
 return []; }
        }
    }
}
