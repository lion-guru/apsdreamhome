<?php

namespace App\Http\Controllers\Associate;

use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;
use App\Traits\DataScopeTrait;
use App\Core\Middleware\TenantContext;
use Exception;

/**
 * AssociateBookingController
 * Handles associate bookings and customer management
 */
class BookingController extends BaseController
{
    use TenantAwareTrait, DataScopeTrait;

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Require associate authentication
     */
    private function requireAuth()
    {
        @session_start();
        if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['associate', 'senior_associate', 'associate_team_lead', 'agent', 'senior_agent'], true)) {
            $_SESSION['error'] = 'Please login as an associate to access this page';
            $this->redirect('/associate/login');
        }
    }

    /**
     * My bookings
     */
    public function myBookings()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        try {
            $db = \App\Core\Database\Database::getInstance();
            $tidSql = TenantContext::getId() > 1 ? " AND pb.tenant_id = ?" : "";
            $params = [$userId];
            if (TenantContext::getId() > 1) $params[] = TenantContext::getId();

            $bookings = $db->fetchAll("
                SELECT pb.*, pl.plot_number, pl.area_sqft, col.name as colony_name, col.city,
                       CONCAT(col.name, ' - Plot #', pl.plot_number) as property_title,
                       COALESCE(u.name, pb.customer_name, 'Client') as customer_name,
                       COALESCE(u.email, pb.customer_email, '—') as customer_email,
                       COALESCE(u.phone, pb.customer_phone, '—') as customer_phone,
                       COALESCE(pb.total_plot_value, pb.agreement_value, pl.total_price, 0) as property_price,
                       COALESCE(pb.booking_amount, 0) as total_paid
                FROM plot_bookings pb
                JOIN plots pl ON pl.id = pb.plot_id
                LEFT JOIN users u ON u.id = pb.customer_id
                JOIN colonies col ON col.id = pl.colony_id
                WHERE pb.associate_id = ?{$tidSql}
                ORDER BY pb.created_at DESC
            ", $params) ?: [];

            $stats = [
                'total' => count($bookings),
                'confirmed' => 0,
                'pending' => 0,
                'total_value' => 0
            ];
            foreach ($bookings as $b) {
                $status = strtolower($b['status'] ?? '');
                if (in_array($status, ['confirmed', 'completed', 'fully_paid', 'active', 'emi_active'])) {
                    $stats['confirmed']++;
                } elseif (in_array($status, ['pending', 'token_paid', 'reserved', 'draft'])) {
                    $stats['pending']++;
                }
                $stats['total_value'] += (float)($b['property_price'] ?? 0);
            }

            $this->render('associate/my_bookings', [
                'page_title' => 'My Bookings - Associate Portal',
                'page_description' => 'View your bookings',
                'bookings' => $bookings,
                'stats' => $stats,
            ], 'layouts/associate');
        } catch (\Throwable $e) {
            error_log('AssociateBookingController error: ' . $e->getMessage());
        }
    }

    /**
     * My customers
     */
    public function myCustomers()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        try {
            $db = \App\Core\Database\Database::getInstance();
            $tidSql = TenantContext::getId() > 1 ? " AND tenant_id = ?" : "";
            $params = [$userId];
            if (TenantContext::getId() > 1) $params[] = TenantContext::getId();

            $customers = $db->fetchAll("
                SELECT u.*, COUNT(pb.id) as booking_count,
                       COALESCE(SUM(pb.total_plot_value), 0) AS total_business,
                       COALESCE((SELECT SUM(s.paid_amount)
                                   FROM booking_payment_schedules s
                                   JOIN plot_bookings pb2 ON pb2.id = s.booking_id
                                  WHERE pb2.customer_id = u.id), 0) AS total_paid,
                       EXISTS(SELECT 1 FROM associate_profiles ap WHERE ap.user_id = u.id) AS is_associate,
                       u.created_at AS registered_date,
                       MAX(pb.created_at) AS last_booking_date
                FROM users u
                LEFT JOIN plot_bookings pb ON pb.customer_id = u.id AND pb.associate_id = ?
                WHERE u.role = 'customer' AND u.referred_by = ?{$tidSql}
                GROUP BY u.id
                ORDER BY u.created_at DESC
            ", array_merge([$userId, $userId], TenantContext::getId() > 1 ? [TenantContext::getId()] : [])) ?: [];

            // The view iterates $c['plots'] as an array - attach the plot numbers.
            $plotsByCustomer = [];
            $customerIds = array_values(array_filter(array_column($customers, 'id')));
            if ($customerIds) {
                $ph = implode(',', array_fill(0, count($customerIds), '?'));
                $plotRows = $db->fetchAll(
                    "SELECT pb.customer_id, pl.plot_number
                       FROM plot_bookings pb
                       JOIN plots pl ON pl.id = pb.plot_id
                      WHERE pb.customer_id IN ($ph)
                      ORDER BY pl.plot_number",
                    $customerIds
                ) ?: [];
                foreach ($plotRows as $pr) {
                    $plotsByCustomer[(int)$pr['customer_id']][] = $pr['plot_number'];
                }
            }
            foreach ($customers as &$c) {
                $c['plots'] = $plotsByCustomer[(int)$c['id']] ?? [];
            }
            unset($c);

            $this->render('associate/my_customers', [
                'page_title' => 'My Customers - Associate Portal',
                'page_description' => 'Manage your customers',
                'customers' => $customers,
            ], 'layouts/associate');
        } catch (\Throwable $e) {
            error_log('AssociateBookingController::myCustomers error: ' . $e->getMessage());
        }
    }

    /**
     * Customer detail
     */
    public function customerDetail($id)
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        try {
            $db = \App\Core\Database\Database::getInstance();
            $tidSql = TenantContext::getId() > 1 ? " AND tenant_id = ?" : "";
            $custParams = [$id];
            if (TenantContext::getId() > 1) $custParams[] = TenantContext::getId();

            $customer = $db->fetchOne("SELECT * FROM users WHERE id = ? AND role = 'customer'{$tidSql} LIMIT 1", $custParams);

            // Ownership: referred by this associate, or a booking assigned to
            // them. (users has no associate_id column - the old check always
            // failed and the page rendered blank.)
            if ($customer) {
                $owns = (int)($customer['referred_by'] ?? 0) === (int)$userId;
                if (!$owns) {
                    $owns = (bool)$db->fetchOne("SELECT id FROM plot_bookings WHERE customer_id = ? AND associate_id = ? LIMIT 1", [$id, $userId]);
                }
                if (!$owns) {
                    $customer = null;
                }
            }

            if (!$customer) {
                $_SESSION['error'] = 'Customer not found or access denied';
                $this->redirect('/associate/customers');
                return;
            }

            // Get bookings for this customer
            $custBookingsQuery = "
                SELECT pb.*, pl.plot_number, col.name as colony_name
                FROM plot_bookings pb
                JOIN plots pl ON pl.id = pb.plot_id
                JOIN colonies col ON col.id = pl.colony_id
                WHERE pb.customer_id = ? AND pb.associate_id = ?{$tidSql}
                ORDER BY pb.created_at DESC
            ";
            $custBookingsParams = array_merge([$id, $userId], TenantContext::getId() > 1 ? [TenantContext::getId()] : []);
            $this->applyDataScope($custBookingsQuery, $custBookingsParams, 'plot_bookings', 'pb.associate_id');
            $bookings = $db->fetchAll($custBookingsQuery, $custBookingsParams) ?: [];

            // Payment schedule + receipts for this customer's bookings (the
            // view reads them; they were simply never passed).
            $payments = [];
            $receipts = [];
            $bookingIds = array_values(array_filter(array_column($bookings, 'id')));
            if ($bookingIds) {
                $ph = implode(',', array_fill(0, count($bookingIds), '?'));
                $payments = $db->fetchAll("SELECT * FROM booking_payment_schedules WHERE booking_id IN ($ph) ORDER BY due_date ASC", $bookingIds) ?: [];
                $receipts = $db->fetchAll("SELECT * FROM booking_payment_receipts WHERE booking_id IN ($ph) ORDER BY receipt_date DESC, id DESC", $bookingIds) ?: [];
            }

            $this->render('associate/customer_detail', [
                'page_title' => 'Customer Detail - Associate Portal',
                'page_description' => 'View customer details',
                'customer' => $customer,
                'bookings' => $bookings,
                'payments' => $payments,
                'receipts' => $receipts,
            ], 'layouts/associate');
        } catch (\Throwable $e) {
            error_log('AssociateBookingController::customerDetail error: ' . $e->getMessage());
        }
    }

    /**
     * EMI Tracker
     */
    public function emiTracker()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        try {
            $db = \App\Core\Database\Database::getInstance();
            $tidSql = TenantContext::getId() > 1 ? " AND tenant_id = ?" : "";
            $params = [$userId];
            if (TenantContext::getId() > 1) $params[] = TenantContext::getId();

            // DataScope pilot #13 (2026-12-07): redundant-safe own-scope layer
            // (pb.associate_id = current associate) over the manual filter.
            // 2026-12-22: bookings are assigned-only - the old
            // "OR associate_id IS NULL" pool exposed every unassigned
            // booking's customer data to every associate.
            $emisQuery = "
                SELECT bps.*, bps.installment_no AS installment_number,
                       pb.booking_number,
                       u.name AS customer_name, u.phone AS customer_phone,
                       pl.plot_number, col.city,
                       CONCAT(COALESCE(col.name, 'APS Township'), ' - Plot #', COALESCE(pl.plot_number, pb.plot_id, 'N/A')) AS property_title
                FROM booking_payment_schedules bps
                JOIN plot_bookings pb ON pb.id = bps.booking_id
                LEFT JOIN users u ON u.id = pb.customer_id
                JOIN plots pl ON pl.id = pb.plot_id
                LEFT JOIN colonies col ON col.id = pl.colony_id
                WHERE pb.associate_id = ? AND bps.status IN ('pending', 'overdue', 'partial') AND bps.deleted_at IS NULL
                ORDER BY bps.due_date ASC
            ";
            $emisParams = $params;
            $this->applyDataScope($emisQuery, $emisParams, 'plot_bookings', 'pb.associate_id');
            $emis = $db->fetchAll($emisQuery, $emisParams) ?: [];

            // Stats the view expects (pending count, overdue, collected, balance).
            $today = date('Y-m-d');
            $stats = ['total_pending' => count($emis), 'overdue' => 0, 'collected' => 0.0, 'total_amount' => 0.0];
            foreach ($emis as $row) {
                if ((string)($row['due_date'] ?? '') < $today) {
                    $stats['overdue']++;
                }
                $stats['collected'] += (float)($row['paid_amount'] ?? 0);
                $stats['total_amount'] += max(0.0, (float)($row['amount'] ?? 0) - (float)($row['paid_amount'] ?? 0));
            }

            $this->render('associate/emi_tracker', [
                'page_title' => 'EMI Tracker - Associate Portal',
                'page_description' => 'Track upcoming and overdue EMIs',
                'emiData' => $emis,
                'stats' => $stats,
            ], 'layouts/associate');
        } catch (\Throwable $e) {
            error_log('AssociateBookingController::emiTracker error: ' . $e->getMessage());
        }
    }

    /**
     * Payment history
     */
    public function paymentHistory()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        try {
            $db = \App\Core\Database\Database::getInstance();
            // Real money records live in booking_payment_receipts (the view
            // reads $receipts); booking_payments is empty and was showing nothing.
            $rcptTidSql = TenantContext::getId() > 1 ? " AND r.tenant_id = ?" : "";
            $rcptParams = [$userId];
            if (TenantContext::getId() > 1) $rcptParams[] = TenantContext::getId();

            $receipts = $db->fetchAll("
                SELECT r.*, pb.booking_number,
                       u.name AS customer_name, u.phone AS customer_phone,
                       pl.plot_number, col.city,
                       CONCAT(COALESCE(col.name, 'APS Township'), ' - Plot #', COALESCE(pl.plot_number, pb.plot_id, 'N/A')) AS property_title
                FROM booking_payment_receipts r
                JOIN plot_bookings pb ON pb.id = r.booking_id
                LEFT JOIN users u ON u.id = pb.customer_id
                LEFT JOIN plots pl ON pl.id = pb.plot_id
                LEFT JOIN colonies col ON col.id = pl.colony_id
                WHERE pb.associate_id = ?{$rcptTidSql}
                ORDER BY r.receipt_date DESC, r.id DESC
            ", $rcptParams) ?: [];

            $this->render('associate/payment_history', [
                'page_title' => 'Payment History - Associate Portal',
                'page_description' => 'View payment history',
                'receipts' => $receipts,
            ], 'layouts/associate');
        } catch (\Throwable $e) {
            error_log('AssociateBookingController::paymentHistory error: ' . $e->getMessage());
        }
    }

    /**
     * Booking receipt
     */
    public function bookingReceipt($id)
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        try {
            $db = \App\Core\Database\Database::getInstance();
            $tidSql = TenantContext::getId() > 1 ? " AND pb.tenant_id = ?" : "";
            $params = [$id, $userId];
            if (TenantContext::getId() > 1) $params[] = TenantContext::getId();

            $booking = $db->fetchOne("
                SELECT pb.*, 
                       COALESCE(u.name, pb.customer_name, 'Client') as customer_name,
                       COALESCE(u.email, pb.customer_email, '—') as customer_email,
                       COALESCE(u.phone, pb.customer_phone, '—') as customer_phone,
                       pl.plot_number, pl.area_sqft, col.name as colony_name, col.city,
                       CONCAT(col.name, ' - Plot #', pl.plot_number) as property_title,
                       COALESCE(pb.total_plot_value, pb.agreement_value, pl.total_price, 0) as property_price,
                       COALESCE(pb.booking_amount, 0) as booking_amount_paid
                FROM plot_bookings pb
                LEFT JOIN users u ON u.id = pb.customer_id
                JOIN plots pl ON pl.id = pb.plot_id
                JOIN colonies col ON col.id = pl.colony_id
                WHERE pb.id = ? AND pb.associate_id = ?{$tidSql} LIMIT 1
            ", $params);

            if (!$booking) {
                $_SESSION['error'] = 'Booking not found or access denied';
                $this->redirect('/associate/bookings');
                return;
            }

            // Receipts
            $tidParam = TenantContext::getId() > 1 ? [TenantContext::getId()] : [];
            $receipts = $db->fetchAll("
                SELECT * FROM booking_payment_receipts
                WHERE booking_id = ?" . (TenantContext::getId() > 1 ? " AND tenant_id = ?" : "") . "
                ORDER BY receipt_date DESC, created_at DESC
            ", array_merge([$id], $tidParam)) ?: [];

            // Fallback to booking_payments if receipts table empty
            if (empty($receipts)) {
                // S841: booking_payments uses payment_id/payment_amount/payment_method/
                // payment_date — the old SELECT named non-existent columns and 1054'd.
                // Alias to the same shape the canonical receipts query returns.
                $receipts = $db->fetchAll("
                    SELECT payment_id AS id, booking_id, payment_amount AS amount,
                           payment_method AS payment_mode, payment_date AS receipt_date,
                           'cleared' AS status, transaction_id AS receipt_number,
                           payment_date AS created_at
                    FROM booking_payments
                    WHERE booking_id = ?" . (TenantContext::getId() > 1 ? " AND tenant_id = ?" : "") . "
                    ORDER BY payment_date DESC
                ", array_merge([$id], $tidParam)) ?: [];
            }

            // Schedule
            $schedule = $db->fetchAll("
                SELECT * FROM booking_payment_schedules
                WHERE booking_id = ?" . (TenantContext::getId() > 1 ? " AND tenant_id = ?" : "") . "
                ORDER BY installment_no ASC, due_date ASC
            ", array_merge([$id], $tidParam)) ?: [];

            // Video Consent / Document Signature verification
            $videoConsent = null;
            try {
                $videoConsent = $db->fetchOne("
                    SELECT * FROM booking_video_consents
                    WHERE booking_id = ? ORDER BY id DESC LIMIT 1
                ", [$id]) ?: null;
            } catch (\Throwable $ve) {
                // Ignore if table variance
            }

            $this->render('associate/booking_receipt', [
                'page_title' => 'Booking Receipt & Schedule - Associate Portal',
                'page_description' => 'Official Booking Receipt and EMI Repayment Schedule',
                'booking' => $booking,
                'receipts' => $receipts,
                'payments' => $receipts,
                'schedule' => $schedule,
                'video_consent' => $videoConsent,
            ], 'layouts/associate');
        } catch (\Throwable $e) {
            error_log('AssociateBookingController::bookingReceipt error: ' . $e->getMessage());
        }
    }
}

