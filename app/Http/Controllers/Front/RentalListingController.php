<?php

namespace App\Http\Controllers\Front;

use App\Core\Database\Database;
use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;

/**
 * RentalListingController — customer rental listing desk (Rental Mgmt v1).
 *
 * A logged-in customer (owner) submits a rental listing; the desk approves
 * it before it is shown as available. Owners can see their own listings and
 * the manual rent payments the desk has recorded against approved listings.
 * Register only — no lease or tenancy agreement is created here
 * (agreements stay offline/legal-gated).
 */
class RentalListingController extends BaseController
{
    use \App\Traits\TenantAwareTrait;

    private const PROPERTY_TYPES = ['plot', 'house', 'flat', 'commercial', 'other'];

    /**
     * Mirror of SmartHomeInterestController::requireCustomerLogin():
     * customers are identified by the user_id session key, and a session
     * carrying a non-customer role is sent back to /login.
     */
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

    public function myListings()
    {
        $this->requireCustomerLogin();

        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $db = Database::getInstance();
        $ownerId = (int) $_SESSION['user_id'];

        $rows = [];
        try {
            $rows = $db->fetchAll(
                "SELECT id, title, property_type, city, area_sqft, expected_rent, description, status, created_at
                 FROM rental_listings
                 WHERE owner_id = ?{$tidSql}
                 ORDER BY created_at DESC LIMIT 100",
                array_merge([$ownerId], $tid > 1 ? [$tid] : [])
            ) ?: [];

            if (!empty($rows)) {
                $payments = $db->fetchAll(
                    "SELECT p.id, p.listing_id, p.period_label, p.amount, p.paid_date, p.mode, p.notes, p.created_at
                     FROM rental_payments p
                     JOIN rental_listings l ON l.id = p.listing_id
                     WHERE l.owner_id = ?" . ($tid > 1 ? " AND p.tenant_id = ? AND l.tenant_id = ?" : "") . "
                     ORDER BY p.paid_date DESC, p.id DESC",
                    $tid > 1 ? [$ownerId, $tid, $tid] : [$ownerId]
                ) ?: [];
                $byListing = [];
                foreach ($payments as $payment) {
                    $byListing[(int) $payment['listing_id']][] = $payment;
                }
                foreach ($rows as &$row) {
                    $row['payments'] = $byListing[(int) $row['id']] ?? [];
                }
                unset($row);
            }
        } catch (\Throwable $e) {
            error_log('RentalListingController::myListings: ' . $e->getMessage());
            $rows = [];
        }

        $this->render('user/calc/rental_listing', [
            'page_title' => 'Rental Listing',
            'my_listings' => $rows,
            'month' => date('Y-m'),
        ]);
    }

    public function paymentReceipt($paymentId)
    {
        $this->requireCustomerLogin();

        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }
        $userId = (int) $_SESSION['user_id'];
        $db = Database::getInstance();

        $payment = null;
        try {
            // Visible to the payer or to the listing owner only.
            $payment = $db->fetchOne(
                "SELECT p.id, p.listing_id, p.customer_id, p.period_label, p.amount, p.paid_date, p.mode,
                        p.notes, p.created_at,
                        r.title AS listing_title, r.city AS listing_city, r.property_type,
                        u.name AS payer_name, u.phone AS payer_phone,
                        o.name AS owner_name,
                        rb.name AS recorded_by_name
                 FROM rental_payments p
                 LEFT JOIN rental_listings r ON r.id = p.listing_id
                 LEFT JOIN users u ON u.id = p.customer_id
                 LEFT JOIN users o ON o.id = r.owner_id
                 LEFT JOIN users rb ON rb.id = p.recorded_by
                 WHERE p.id = ? AND p.tenant_id = ? AND (p.customer_id = ? OR r.owner_id = ?)
                 LIMIT 1",
                [(int) $paymentId, $tid, $userId, $userId]
            );
        } catch (\Throwable $e) {
            error_log('RentalListingController::paymentReceipt: ' . $e->getMessage());
        }

        if (!$payment) {
            http_response_code(404);
            echo 'Receipt not found.';
            exit;
        }

        $paidDate = (string) ($payment['paid_date'] ?? '');
        $stamp = $paidDate !== '' ? date('Ymd', strtotime($paidDate)) : date('Ymd');
        $payment['receipt_no'] = sprintf('RR-T%d-%s-%06d', $tid, $stamp, (int) $payment['id']);

        $this->view('admin/rental_listings/receipt', [
            'page_title' => 'Rent Receipt ' . $payment['receipt_no'],
            'payment' => $payment,
            'backUrl' => (defined('BASE_URL') ? BASE_URL : '') . '/user/rental-listing',
            'backLabel' => 'Back to my rental listings',
        ]);
    }

    public function submit()
    {
        $this->requireCustomerLogin();
        $this->validateCsrfOrFail();

        $title = mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 150);
        $city = mb_substr(trim((string) ($_POST['city'] ?? '')), 0, 100);
        $propertyType = (string) ($_POST['property_type'] ?? '');
        $description = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 2000);

        if ($title === '') {
            $this->setFlash('error', 'Please enter a listing title.');
            $this->redirect('/user/rental-listing');
            return;
        }
        if ($city === '') {
            $this->setFlash('error', 'Please enter the city/area.');
            $this->redirect('/user/rental-listing');
            return;
        }
        if (!in_array($propertyType, self::PROPERTY_TYPES, true)) {
            $this->setFlash('error', 'Please choose a property type.');
            $this->redirect('/user/rental-listing');
            return;
        }

        $expectedRentRaw = trim((string) ($_POST['expected_rent'] ?? ''));
        $expectedRent = null;
        if ($expectedRentRaw !== '') {
            if (!is_numeric($expectedRentRaw)) {
                $this->setFlash('error', 'Expected rent must be a valid amount.');
                $this->redirect('/user/rental-listing');
                return;
            }
            $expectedRentValue = (float) $expectedRentRaw;
            if (!is_finite($expectedRentValue) || $expectedRentValue < 0 || $expectedRentValue > 10000000) {
                $this->setFlash('error', 'Expected rent must be between 0 and ₹1 crore.');
                $this->redirect('/user/rental-listing');
                return;
            }
            $expectedRent = $expectedRentValue > 0 ? round($expectedRentValue, 2) : null;
        }

        $areaRaw = trim((string) ($_POST['area_sqft'] ?? ''));
        $areaSqft = null;
        if ($areaRaw !== '') {
            if (!is_numeric($areaRaw)) {
                $this->setFlash('error', 'Area must be a valid number of square feet.');
                $this->redirect('/user/rental-listing');
                return;
            }
            $areaValue = (float) $areaRaw;
            if (!is_finite($areaValue) || $areaValue <= 0 || $areaValue > 100000000) {
                $this->setFlash('error', 'Area must be greater than 0 and up to 10 crore sq ft.');
                $this->redirect('/user/rental-listing');
                return;
            }
            $areaSqft = round($areaValue, 2);
        }

        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }
        $db = Database::getInstance();

        try {
            $db->insert('rental_listings', [
                'tenant_id' => $tid,
                'owner_id' => (int) $_SESSION['user_id'],
                'title' => $title,
                'property_type' => $propertyType,
                'city' => $city,
                'area_sqft' => $areaSqft,
                'expected_rent' => $expectedRent,
                'description' => $description !== '' ? $description : null,
                'status' => 'pending',
            ]);
            $this->setFlash('success', 'Listing submitted for desk review — it is pending approval before being shown as available. Tenancy agreements are handled offline with legal review; this register does not create a lease or agreement.');
        } catch (\Throwable $e) {
            error_log('RentalListingController::submit: ' . $e->getMessage());
            $this->setFlash('error', 'Could not submit the listing. Please try again.');
        }
        $this->redirect('/user/rental-listing');
    }

    /**
     * My tenancies (read-only): rows where the session user is the tenant
     * or the listing owner. Record only — no lease PDF, no money movement.
     */
    public function myTenancies()
    {
        $this->requireCustomerLogin();

        $tid = (int) TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }
        $db = Database::getInstance();
        $userId = (int) $_SESSION['user_id'];

        $rows = [];
        try {
            $rows = $db->fetchAll(
                "SELECT t.id, t.listing_id, t.owner_id, t.tenant_user_id, t.tenant_name, t.tenant_phone,
                        t.start_date, t.end_date, t.monthly_rent, t.security_deposit, t.status,
                        t.agreement_url, t.notes, t.created_at,
                        r.title AS listing_title, r.city AS listing_city,
                        ow.name AS owner_name, ow.phone AS owner_phone,
                        tu.name AS tenant_user_name
                 FROM rental_tenancies t
                 LEFT JOIN rental_listings r ON r.id = t.listing_id
                 LEFT JOIN users ow ON ow.id = t.owner_id
                 LEFT JOIN users tu ON tu.id = t.tenant_user_id
                 WHERE t.tenant_id = ? AND (t.tenant_user_id = ? OR t.owner_id = ?)
                 ORDER BY CASE WHEN t.status IN ('active', 'notice') THEN 0 ELSE 1 END,
                          t.start_date DESC
                 LIMIT 100",
                [$tid, $userId, $userId]
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('RentalListingController::myTenancies: ' . $e->getMessage());
            $rows = [];
        }

        $this->render('user/calc/rental_tenancies', [
            'page_title' => 'My Rental Tenancies',
            'tenancies' => $rows,
            'viewer_id' => $userId,
        ]);
    }
}
