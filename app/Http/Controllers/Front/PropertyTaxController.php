<?php

namespace App\Http\Controllers\Front;

use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;

/**
 * Customer-facing, READ-ONLY property tax dues (v1: display only, no writes).
 *
 * Schema notes (verified live with SHOW COLUMNS, 2026-12-07):
 * - property_tax_assessments has NO customer_id / booking_id / plot_id.
 *   Its linkage column is `property_id` (= plots.id), plus tenant_id,
 *   assessment_year, total_due, paid_amount, balance_due, status, due_date.
 *   A customer therefore reaches an assessment only through a plot they
 *   booked: plot_bookings.plot_id (= assessments.property_id) with
 *   plot_bookings.customer_id / user_id = session user. The canonical
 *   `bookings` registry row (bookings.plot_id + customer_id / user_id)
 *   and plots.customer_id are accepted as equivalent ownership signals.
 * - property_tax_payments HAS customer_id and booking_id (plus plot_id),
 *   but its demand linkage tax_master_id points at property_tax_master,
 *   NOT at property_tax_assessments — so payments are displayed as their
 *   own ledger and are never joined onto assessments.
 */
class PropertyTaxController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Customer guard (pattern copied from CustomerPassbookController):
     * a session user_id is required and the role must be '' or 'customer'.
     */
    private function requireCustomer(): void
    {
        @session_start();

        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
            exit;
        }

        $allowedRoles = ['', 'customer'];
        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, $allowedRoles, true)) {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
            exit;
        }
    }

    /**
     * GET /user/tax-dues
     *
     * Shows the logged-in customer's own property tax assessments and
     * payments, with assessed / paid / outstanding totals. SELECT only.
     */
    public function myDues(): void
    {
        $this->requireCustomer();

        $customerId = (int)$_SESSION['user_id'];
        // Tenant convention: tenant 1 = platform (unscoped); filter only when > 1.
        $tenantId = TenantContext::getId();

        $assessments = [];
        $payments = [];
        $totalAssessed = 0.00;
        $totalPaid = 0.00;
        $totalOutstanding = 0.00;
        $paymentsVerifiedTotal = 0.00;

        try {
            $tenantWhereA = '';
            $tenantParamsA = [];
            if ($tenantId > 1) {
                $tenantWhereA = ' AND a.tenant_id = ?';
                $tenantParamsA = [$tenantId];
            }

            $assessments = $this->db->fetchAll(
                "SELECT a.id, a.property_id, a.assessment_year, a.property_type,
                        a.built_up_area_sqft, a.land_area_sqft, a.tax_rate_applied,
                        a.annual_tax_amount, a.rebate_amount, a.penalty_amount,
                        a.total_due, a.paid_amount, a.balance_due, a.status,
                        a.due_date, a.paid_at, a.payment_ref,
                        p.plot_number, p.block, c.name AS colony_name
                 FROM property_tax_assessments a
                 LEFT JOIN plots p ON p.id = a.property_id
                 LEFT JOIN colonies c ON c.id = p.colony_id
                 WHERE 1 = 1{$tenantWhereA}
                   AND (
                        EXISTS (
                            SELECT 1 FROM plot_bookings pb
                            WHERE pb.plot_id = a.property_id
                              AND (pb.customer_id = ? OR pb.user_id = ?)
                        )
                        OR EXISTS (
                            SELECT 1 FROM bookings b
                            WHERE b.plot_id = a.property_id
                              AND (b.customer_id = ? OR b.user_id = ?)
                        )
                        OR EXISTS (
                            SELECT 1 FROM plots p2
                            WHERE p2.id = a.property_id
                              AND p2.customer_id = ?
                        )
                   )
                 ORDER BY a.assessment_year DESC, a.due_date ASC, a.id DESC",
                array_merge($tenantParamsA, [$customerId, $customerId, $customerId, $customerId, $customerId])
            );
        } catch (\Throwable $e) {
            error_log('PropertyTaxController::myDues assessments error: ' . $e->getMessage());
            $assessments = [];
        }

        try {
            $tenantWhereP = '';
            $tenantParamsP = [];
            if ($tenantId > 1) {
                $tenantWhereP = ' AND pp.tenant_id = ?';
                $tenantParamsP = [$tenantId];
            }

            $payments = $this->db->fetchAll(
                "SELECT pp.id, pp.tax_master_id, pp.plot_id, pp.booking_id,
                        pp.payment_date, pp.payment_mode,
                        pp.base_tax_paid, pp.penalty_paid, pp.interest_paid,
                        pp.rebate_availed, pp.total_paid,
                        pp.receipt_number, pp.receipt_date, pp.status,
                        p.plot_number, p.block, c.name AS colony_name,
                        tm.assessment_year AS master_assessment_year,
                        tm.tax_type AS master_tax_type,
                        tm.net_tax_amount AS master_net_tax_amount
                 FROM property_tax_payments pp
                 LEFT JOIN property_tax_master tm ON tm.id = pp.tax_master_id
                 LEFT JOIN plots p ON p.id = pp.plot_id
                 LEFT JOIN colonies c ON c.id = p.colony_id
                 WHERE 1 = 1{$tenantWhereP}
                   AND (
                        pp.customer_id = ?
                        OR EXISTS (
                            SELECT 1 FROM plot_bookings pb
                            WHERE pb.id = pp.booking_id
                              AND (pb.customer_id = ? OR pb.user_id = ?)
                        )
                   )
                 ORDER BY pp.payment_date DESC, pp.id DESC",
                array_merge($tenantParamsP, [$customerId, $customerId, $customerId])
            );
        } catch (\Throwable $e) {
            error_log('PropertyTaxController::myDues payments error: ' . $e->getMessage());
            $payments = [];
        }

        // Totals are footed from the rows actually displayed (assessments
        // carry their own paid_amount / balance_due columns).
        foreach ($assessments as $a) {
            $totalAssessed += (float)($a['total_due'] ?? 0);
            $totalPaid += (float)($a['paid_amount'] ?? 0);
            $totalOutstanding += (float)($a['balance_due'] ?? 0);
        }
        foreach ($payments as $pay) {
            if (($pay['status'] ?? '') === 'verified') {
                $paymentsVerifiedTotal += (float)($pay['total_paid'] ?? 0);
            }
        }

        $this->layout = 'layouts/customer';
        $this->render('user/tax_dues', [
            'page_title'                => 'My Property Tax Dues',
            'assessments'               => $assessments,
            'payments'                  => $payments,
            'total_assessed'            => $totalAssessed,
            'total_paid'                => $totalPaid,
            'total_outstanding'         => $totalOutstanding,
            'payments_verified_total'   => $paymentsVerifiedTotal,
        ]);
    }
}
