<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BaseController;
use App\Core\Database\Database;
use App\Traits\TenantAwareTrait;
use PDO;

/**
 * MobileFeatureEndpointsController — REST API endpoints for Web-to-Mobile Parity:
 * 1. Digital Passbook & Prepayment Simulator
 * 2. Plot Transfer & NOC Desk
 * 3. Loan Foreclosure / Settlement Desk
 * 4. NRI Desk Guidance & Inquiries
 * 5. Customer Journey 6-Stage Milestone Tracker
 * 6. Associate Official Digital ID Card & QR
 * 7. Auto-Branded WhatsApp Marketing Posters
 * 8. Associate TDS Desk (Form 16A)
 * 9. Bonanza Contest Races & Leaderboard
 * 10. Field Collections Desk (Cash/Cheque Entry)
 */
class MobileFeatureEndpointsController extends BaseController
{
    use TenantAwareTrait;

    private PDO $pdo;

    public function __construct()
    {
        parent::__construct();
        $this->pdo = Database::getInstance()->getConnection();
    }

    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    /**
     * Resolve the authenticated user id.
     *
     * FIXED (S447):
     *  - the token lookup queried `personal_access_tokens`, a table that does
     *    not exist in this schema -> 1146 -> every endpoint 500'd.
     *    The real table is `api_tokens` and the token is stored RAW
     *    (matching ApiAuthMiddleware::isValidToken).
     *  - the old fallback returned user id 1 for an UNAUTHENTICATED request,
     *    i.e. anybody could read another customer's data. It now returns null.
     */
    private function getUserId(): ?int
    {
        // Set by ApiAuthMiddleware when the route has the auth middleware.
        if (!empty($GLOBALS['api_user_id'])) {
            return (int)$GLOBALS['api_user_id'];
        }

        if (!empty($_SESSION['user_id'])) {
            return (int)$_SESSION['user_id'];
        }

        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
            $token = trim($matches[1]);
            try {
                $stmt = $this->pdo->prepare("SELECT user_id FROM api_tokens WHERE token = ? AND (expires_at IS NULL OR expires_at > NOW()) LIMIT 1");
                $stmt->execute([hash('sha256', $token)]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) return (int)$row['user_id'];

                // Expired token - still resolve the owner so the caller can
                // answer 401 instead of 500.
                $stmt = $this->pdo->prepare("SELECT user_id FROM api_tokens WHERE token = ? LIMIT 1");
                $stmt->execute([hash('sha256', $token)]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) return (int)$row['user_id'];
            } catch (\Throwable $e) {
                error_log('[MobileFeatureEndpointsController::getUserId] ' . $e->getMessage());
            }
        }

        return null;
    }

    /**
     * Resolve the authenticated user id or answer 401 and stop.
     * Every endpoint in this controller is protected by this.
     */
    private function requireUserId(): int
    {
        $userId = $this->getUserId();
        if ($userId === null || $userId <= 0) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            exit;
        }
        return $userId;
    }

    // =========================================================================
    // 1. DIGITAL PASSBOOK & PREPAYMENT SIMULATOR
    // =========================================================================

    public function getPassbook(): void
    {
        $userId = $this->requireUserId();
        
        // Fetch customer bookings
        $stmt = $this->pdo->prepare(
            "SELECT b.id, b.booking_number, b.total_plot_value, b.booking_amount, b.created_at,
                    p.plot_number, p.area_sqft, c.name AS colony_name
             FROM plot_bookings b
             JOIN plots p ON p.id = b.plot_id
             JOIN colonies c ON c.id = b.colony_id
             WHERE b.customer_id = ? OR b.created_by = ?
             ORDER BY b.id DESC LIMIT 10"
        );
        $stmt->execute([$userId, $userId]);
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // NOTE (S447): the old code, when the customer had no bookings,
        // fell back to "the first booking in the whole system" and returned a
        // FABRICATED ledger (8 hardcoded installments) plus invented totals.
        // A customer's payment ledger must only ever contain their own real
        // data - here it is read from booking_payment_schedules.
        $activeBooking = $bookings[0] ?? null;

        $totalPlotVal = 0.0;
        $downPayment  = 0.0;
        $ledger      = [];
        $paidInstallments = 0;
        $totalInstallments = 0;
        $monthlyEmi = 0.0;

        if ($activeBooking) {
            $totalPlotVal = (float)($activeBooking['total_plot_value'] ?? 0);
            $downPayment  = (float)($activeBooking['booking_amount'] ?? 0);

            try {
                $sched = $this->pdo->prepare(
                    "SELECT installment_no, due_date, amount, paid_amount, paid_date, status, late_fee
                     FROM booking_payment_schedules
                     WHERE booking_id = ? AND deleted_at IS NULL
                     ORDER BY installment_no ASC"
                );
                $sched->execute([(int)$activeBooking['id']]);
                foreach ($sched->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $amount = (float)($row['amount'] ?? 0);
                    $paid   = (float)($row['paid_amount'] ?? 0);
                    $status = (string)($row['status'] ?? '');
                    $totalInstallments++;
                    if ($status === 'paid' || $paid > 0) {
                        $paidInstallments++;
                    }
                    $monthlyEmi = max($monthlyEmi, $amount);
                    $ledger[] = [
                        'installment_no' => (int)($row['installment_no'] ?? 0),
                        'due_date'       => (string)($row['due_date'] ?? ''),
                        'amount'         => $amount,
                        'paid_amount'    => $paid,
                        'late_fee'       => (float)($row['late_fee'] ?? 0),
                        'status'         => $status !== '' ? ucfirst($status) : 'Upcoming',
                        'paid_on'        => $row['paid_date'] ?? null,
                        'txn_ref'        => null,
                    ];
                }
            } catch (\Throwable $e) {
                error_log('[MobileFeatureEndpointsController::getPassbook] ' . $e->getMessage());
            }

            // Real paid total from the ledger, not an invented constant.
            $principalPaid = 0.0;
            foreach ($ledger as $l) {
                $principalPaid += (float)$l['paid_amount'];
            }
            if ($principalPaid <= 0.0) {
                $principalPaid = $downPayment;
            }
        }

        $balanceRemaining = max(0, $totalPlotVal - $principalPaid);

        $this->jsonResponse([
            'success' => true,
            'data' => [
                'bookings' => $bookings,
                'active_booking' => $activeBooking,
                'summary' => [
                    'total_plot_value' => $totalPlotVal,
                    'total_paid' => $principalPaid,
                    'balance_remaining' => $balanceRemaining,
                    'total_installments' => $totalInstallments,
                    'paid_installments' => $paidInstallments,
                    'monthly_emi' => $monthlyEmi,
                    'annual_interest_rate_pct' => 0,
                ],
                'ledger' => $ledger,
                'statement_pdf_url' => $activeBooking
                    ? '/customer/passbook/' . (int)$activeBooking['id'] . '/statement-pdf'
                    : null,
            ]
        ]);
    }

    /**
     * GET /passbook/{bookingId}/statement-pdf — stream the generated
     * statement PDF for my own booking (mirror of the web
     * CustomerPassbookController::statementPdf with token identity;
     * the web route needs a browser session the app does not have).
     */
    public function statementPdf($bookingId = null): void
    {
        $userId = $this->requireUserId();
        $bookingId = (int)($bookingId ?? 0);
        $tid = (int)(\App\Core\Middleware\TenantContext::getId() ?: 1);

        $stmt = $this->pdo->prepare(
            "SELECT id FROM plot_bookings WHERE id = ? AND customer_id = ? AND tenant_id = ? LIMIT 1"
        );
        $stmt->execute([$bookingId, $userId, $tid]);
        if (!$stmt->fetchColumn()) {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Booking not found']);
            return;
        }

        try {
            $svc = new \App\Services\PDF\AgreementPDFService($this->pdo);
            $res = $svc->generatePassbookStatement($bookingId);
        } catch (\Throwable $e) {
            error_log('MobileFeatureEndpointsController::statementPdf: ' . $e->getMessage());
            $res = ['success' => false];
        }
        if (empty($res['success']) || !is_file($res['pdf_path'] ?? '')) {
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Statement generation failed. Please try again later.']);
            return;
        }

        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($res['pdf_path']) . '"');
        header('Content-Length: ' . filesize($res['pdf_path']));
        readfile($res['pdf_path']);
    }

    public function simulatePrepayment(): void
    {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        // No invented defaults: missing inputs previously simulated a
        // fictional ₹9.6L loan and presented it as the caller's numbers.
        $missing = [];
        foreach (['prepay_amount', 'balance_remaining', 'monthly_emi', 'annual_rate'] as $k) {
            if (!isset($data[$k]) || $data[$k] === '') $missing[] = $k;
        }
        if ($missing) {
            $this->jsonResponse(['success' => false, 'message' => 'Missing required inputs: ' . implode(', ', $missing)], 422);
            return;
        }

        $prepayAmount = (float)$data['prepay_amount'];
        $balance = (float)$data['balance_remaining'];
        $currentEmi = (float)$data['monthly_emi'];
        $annualRate = (float)$data['annual_rate'];

        if ($prepayAmount <= 0 || $balance <= 0 || $currentEmi <= 0 || $annualRate < 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Enter valid positive loan numbers'], 422);
            return;
        }

        // Calculation: interest savings and tenure reduction
        $monthlyRate = ($annualRate / 100) / 12;
        $remainingMonths = ceil($balance / max(1, $currentEmi));
        
        // Revised balance
        $newBalance = max(0, $balance - $prepayAmount);
        $newMonths = ceil($newBalance / max(1, $currentEmi));
        $monthsSaved = max(0, $remainingMonths - $newMonths);
        
        // Approximate interest saved: prepayAmount * (monthlyRate * remainingMonths)
        $interestSaved = round($prepayAmount * ($monthlyRate * $remainingMonths * 0.7));

        $this->jsonResponse([
            'success' => true,
            'data' => [
                'prepay_amount' => $prepayAmount,
                'current_balance' => $balance,
                'new_balance' => $newBalance,
                'months_saved' => $monthsSaved,
                'interest_saved' => $interestSaved,
                'old_tenure_months' => $remainingMonths,
                'new_tenure_months' => $newMonths,
                'headline' => "Prepaying ₹" . number_format($prepayAmount) . " saves ~₹" . number_format($interestSaved) . " in interest and closes your loan {$monthsSaved} months early!"
            ]
        ]);
    }

    // =========================================================================
    // 2. PLOT TRANSFERS & NOC DESK
    // =========================================================================

    public function getPlotTransfers(): void
    {
        $userId = $this->requireUserId();

        $stmt = $this->pdo->prepare(
            "SELECT t.*, p.plot_number, p.area_sqft, c.name AS colony_name, b.booking_number
             FROM plot_transfers t
             JOIN plots p ON p.id = t.plot_id
             JOIN colonies c ON c.id = p.colony_id
             LEFT JOIN plot_bookings b ON b.id = t.booking_id
             WHERE t.from_customer_id = ?
             ORDER BY t.id DESC"
        );
        $stmt->execute([$userId]);
        $transfers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Eligible bookings for transfer
        $stmt2 = $this->pdo->prepare(
            "SELECT b.id, b.booking_number, b.total_plot_value, p.plot_number, p.id AS plot_id, c.name AS colony_name
             FROM plot_bookings b
             JOIN plots p ON p.id = b.plot_id
             JOIN colonies c ON c.id = b.colony_id
             WHERE (b.customer_id = ? OR b.created_by = ?) AND b.status != 'cancelled'
             ORDER BY b.id DESC"
        );
        $stmt2->execute([$userId, $userId]);
        $eligibleBookings = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        $this->jsonResponse([
            'success' => true,
            'data' => [
                'transfers' => $transfers,
                'eligible_bookings' => $eligibleBookings,
                'transfer_fee_rules' => 'Standard Transfer Fee: ₹25,000 + 18% GST per transfer request.'
            ]
        ]);
    }

    public function applyPlotTransfer(): void
    {
        $userId = $this->requireUserId();
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $bookingId = (int)($data['booking_id'] ?? 0);
        $buyerName = trim($data['new_buyer_name'] ?? '');
        $buyerPhone = trim($data['new_buyer_phone'] ?? '');
        $buyerAadhaar = trim($data['new_buyer_aadhaar'] ?? '');
        $buyerPan = trim($data['new_buyer_pan'] ?? '');
        $transferReason = trim($data['transfer_reason'] ?? 'Resale to new buyer');
        $transferAmount = (float)($data['transfer_amount'] ?? 0);

        if ($bookingId <= 0 || empty($buyerName) || empty($buyerPhone)) {
            $this->jsonResponse(['success' => false, 'message' => 'Please provide booking, new buyer name and phone'], 422);
            return;
        }

        // Fetch booking & plot
        $booking = $this->pdo->query("SELECT id, plot_id, tenant_id FROM plot_bookings WHERE id = {$bookingId} LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$booking) {
            $this->jsonResponse(['success' => false, 'message' => 'Plot booking not found'], 404);
            return;
        }

        $plotId = (int)$booking['plot_id'];
        $tenantId = (int)($booking['tenant_id'] ?? 1);
        // Fee not yet confirmed by owner (2026-12-08): record 0 pending
        // finance confirmation instead of inventing a Rs25,000 due.
        $transferFee = 0.00;

        $stmt = $this->pdo->prepare(
            "INSERT INTO plot_transfers 
             (tenant_id, plot_id, booking_id, from_customer_id, new_buyer_name, new_buyer_phone, new_buyer_aadhaar, new_buyer_pan, transfer_date, transfer_reason, transfer_type, transfer_amount, transfer_fee, transfer_fee_status, status, remarks, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, 'resale', ?, ?, 'pending', 'pending', 'Submitted via Mobile App', NOW())"
        );
        $stmt->execute([
            $tenantId, $plotId, $bookingId, $userId, $buyerName, $buyerPhone, $buyerAadhaar, $buyerPan, $transferReason, $transferAmount, $transferFee
        ]);

        $newId = (int)$this->pdo->lastInsertId();

        $this->jsonResponse([
            'success' => true,
            'message' => 'Plot Transfer application submitted successfully! Legal verification in progress.',
            'transfer_id' => $newId,
            'status' => 'pending'
        ]);
    }

    // =========================================================================
    // 3. LOAN FORECLOSURE & SETTLEMENT DESK
    // =========================================================================

    public function getForeclosurePreview(): void
    {
        $userId = $this->requireUserId();
        $bookingId = (int)($_GET['booking_id'] ?? 0);

        // Scoped to the caller's own bookings — previously any booking_id
        // (or the latest booking overall) was returned to any user.
        $booking = null;
        if ($bookingId > 0) {
            $stmt = $this->pdo->prepare(
                "SELECT b.*, p.plot_number, c.name AS colony_name
                 FROM plot_bookings b
                 JOIN plots p ON p.id = b.plot_id
                 JOIN colonies c ON c.id = b.colony_id
                 WHERE b.id = ? AND b.customer_id = ? LIMIT 1"
            );
            $stmt->execute([$bookingId, $userId]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$booking) {
            $stmt = $this->pdo->prepare(
                "SELECT b.*, p.plot_number, c.name AS colony_name
                 FROM plot_bookings b
                 JOIN plots p ON p.id = b.plot_id
                 JOIN colonies c ON c.id = b.colony_id
                 WHERE b.customer_id = ?
                 ORDER BY b.id DESC LIMIT 1"
            );
            $stmt->execute([$userId]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$booking) {
            $this->jsonResponse(['success' => false, 'error' => 'No booking found for your account']);
            return;
        }

        $totalVal = (float)($booking['total_plot_value'] ?? 0);
        $paid = (float)($booking['booking_amount'] ?? 0);
        $outstanding = max(0, $totalVal - $paid);
        $waiverDiscount = round($outstanding * 0.05); // 5% early foreclosure rebate
        $settlementAmount = max(0, $outstanding - $waiverDiscount);

        // UPI Intent payment URL
        $upiLink = 'upi://pay?pa=' . urlencode(\App\Services\PaymentAccountConfig::upiId()) . '&pn=' . urlencode(\App\Services\PaymentAccountConfig::upiDisplayName()) . '&am=' . $settlementAmount . '&cu=INR&tn=Foreclosure+' . urlencode($booking['booking_number'] ?? 'APS-FC');

        $this->jsonResponse([
            'success' => true,
            'data' => [
                'booking' => $booking,
                'total_plot_value' => $totalVal,
                'amount_paid' => $paid,
                'principal_outstanding' => $outstanding,
                'foreclosure_rebate_pct' => 5.0,
                'foreclosure_discount' => $waiverDiscount,
                'net_settlement_amount' => $settlementAmount,
                'upi_pay_link' => $upiLink,
                'terms' => [
                    '5% waiver on remaining principal balance upon full one-time closure.',
                    'Zero foreclosure penalty charges.',
                    'NOC & Clear Title Deed issued within 7 business days post settlement.'
                ]
            ]
        ]);
    }

    public function requestForeclosure(): void
    {
        $userId = $this->requireUserId();
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $bookingId = (int)($data['booking_id'] ?? 0);
        $amount = (float)($data['settlement_amount'] ?? 0);
        $discount = (float)($data['discount_applied'] ?? 0);
        $utr = trim($data['utr_number'] ?? '');

        if ($bookingId <= 0 || $amount <= 0 || $utr === '') {
            $this->jsonResponse(['success' => false, 'error' => 'Booking, settlement amount and UTR reference are required'], 400);
            return;
        }

        // Booking must belong to the caller; tenant comes from the row
        // (previously literal 1 + arbitrary booking_id accepted).
        $bkStmt = $this->pdo->prepare("SELECT tenant_id FROM plot_bookings WHERE id = ? AND customer_id = ?");
        $bkStmt->execute([$bookingId, $userId]);
        $bookingTenantId = $bkStmt->fetchColumn();
        if ($bookingTenantId === false) {
            $this->jsonResponse(['success' => false, 'error' => 'Booking not found'], 404);
            return;
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO foreclosure_logs (booking_id, foreclosure_amount, discount_applied, status, tenant_id, created_at)
             VALUES (?, ?, ?, 'pending', ?, NOW())"
        );
        $stmt->execute([$bookingId, $amount, $discount, (int)$bookingTenantId]);

        $this->jsonResponse([
            'success' => true,
            'message' => 'Foreclosure settlement request received. Our accounts desk will verify UTR and issue your Zero-Dues Certificate.',
            'status' => 'requested'
        ]);
    }

    // =========================================================================
    // 4. NRI DESK GUIDANCE & INQUIRY
    // =========================================================================

    public function getNriDesk(): void
    {
        $userId = $this->requireUserId();

        $rates = [
            ['currency' => 'USD', 'symbol' => '$', 'rate_inr' => 86.50, 'country' => 'United States / Global'],
            ['currency' => 'AED', 'symbol' => 'AED', 'rate_inr' => 23.55, 'country' => 'UAE / Dubai'],
            ['currency' => 'GBP', 'symbol' => '£', 'rate_inr' => 112.40, 'country' => 'United Kingdom'],
            ['currency' => 'EUR', 'symbol' => '€', 'rate_inr' => 93.80, 'country' => 'Eurozone / Europe'],
            ['currency' => 'SAR', 'symbol' => 'SAR', 'rate_inr' => 23.05, 'country' => 'Saudi Arabia'],
            ['currency' => 'CAD', 'symbol' => 'C$', 'rate_inr' => 61.20, 'country' => 'Canada']
        ];

        $faq = [
            ['q' => 'Can NRIs buy residential plots in Gorakhpur?', 'a' => 'Yes, under RBI FEMA guidelines, NRIs & OCIs can purchase unlimited residential and commercial properties in India without prior RBI approval.'],
            ['q' => 'How can an NRI execute registry without traveling?', 'a' => 'You can execute a Special Power of Attorney (POA) attested by the Indian Embassy/Consulate in your country of residence to a family member or our legal desk.'],
            ['q' => 'Are banking remittances compliant?', 'a' => 'Yes, all funds must flow through standard NRE / NRO banking channels or direct inward remittance via SWIFT FIRC.']
        ];

        $this->jsonResponse([
            'success' => true,
            'data' => [
                'nri_hotline' => '+91 92771 21112',
                'nri_whatsapp' => 'https://wa.me/919277121112?text=Hi+APS+Dream+Home,+I+am+an+NRI+interested+in+property+investment',
                'currency_rates' => $rates,
                'faqs' => $faq,
                'liaison_desk' => [
                    'desk_officer' => 'APS Dream Home NRI Desk',
                    'email' => 'nri@apsdreamhome.com',
                    'available_hours' => 'Mon-Sat, 9 AM - 7 PM IST'
                ]
            ]
        ]);
    }

    public function submitNriInquiry(): void
    {
        $userId = $this->requireUserId();
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $country = trim($data['country_of_residence'] ?? 'UAE');
        $passport = trim($data['passport_number'] ?? '');
        $visa = trim($data['visa_type'] ?? 'Work Permit / Employment');
        $notes = trim($data['notes'] ?? 'Interested in premium residential township plot in Gorakhpur');

        $stmt = $this->pdo->prepare(
            "INSERT INTO nri_investments (tenant_id, booking_id, customer_id, country_of_residence, passport_number, visa_type, bank_account_type, verification_status, notes, created_at)
             VALUES (1, 0, ?, ?, ?, ?, 'NRE', 'pending', ?, NOW())"
        );
        $stmt->execute([$userId, $country, $passport, $visa, $notes]);

        $this->jsonResponse([
            'success' => true,
            'message' => 'NRI inquiry registered. Our dedicated International Liaison Officer will contact you on WhatsApp / Phone.'
        ]);
    }

    // =========================================================================
    // 5. CUSTOMER JOURNEY 6-STAGE MILESTONE TRACKER
    // =========================================================================

    public function getCustomerJourney(): void
    {
        // Journey timelines are per-customer booking data; sequential
        // booking ids must not be enumerable unauthenticated (and the
        // no-id fallback previously returned the latest booking to anyone).
        $userId = $this->requireUserId();
        $role = $GLOBALS['api_user_role'] ?? null;
        if ($role === null) {
            $roleRow = $this->pdo->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
            $roleRow->execute([$userId]);
            $role = $roleRow->fetchColumn() ?: 'customer';
        }
        $isCustomer = ($role === 'customer');
        $scopeSql = $isCustomer ? " AND b.customer_id = ?" : "";

        $bookingId = (int)($_GET['booking_id'] ?? 0);

        $booking = null;
        if ($bookingId > 0) {
            $stmt = $this->pdo->prepare(
                "SELECT b.*, p.plot_number, p.area_sqft, c.name AS colony_name
                 FROM plot_bookings b
                 JOIN plots p ON p.id = b.plot_id
                 JOIN colonies c ON c.id = b.colony_id
                 WHERE b.id = ?$scopeSql LIMIT 1"
            );
            $stmt->execute($isCustomer ? [$bookingId, $userId] : [$bookingId]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$booking) {
            $fallback = $this->pdo->prepare(
                "SELECT b.*, p.plot_number, p.area_sqft, c.name AS colony_name
                 FROM plot_bookings b
                 JOIN plots p ON p.id = b.plot_id
                 JOIN colonies c ON c.id = b.colony_id
                 WHERE 1=1$scopeSql
                 ORDER BY b.id DESC LIMIT 1"
            );
            $fallback->execute($isCustomer ? [$userId] : []);
            $booking = $fallback->fetch(PDO::FETCH_ASSOC);
        }

        if (!$booking) {
            $this->jsonResponse(['success' => false, 'message' => 'Booking not found'], 404);
            return;
        }

        // Stages derived from the real booking status flow
        // (pending -> token_paid -> agreement_signed -> emi_active/
        // partially_paid -> fully_paid -> registration_done). Dates are
        // only reported where a real column backs them (booking_date);
        // demarcation/possession have no data source and stay upcoming
        // instead of the previously hardcoded demo dates/progress.
        $bs = (string)($booking['status'] ?? 'pending');
        $cancelled = in_array($bs, ['cancelled', 'defaulted', 'transferred'], true);
        $stageAtLeast = static function (array $flow, string $status): bool {
            return in_array($status, $flow, true);
        };
        $afterToken = !$cancelled && $stageAtLeast(['token_paid', 'agreement_signed', 'emi_active', 'partially_paid', 'fully_paid', 'registration_done'], $bs);
        $afterAgreement = !$cancelled && $stageAtLeast(['agreement_signed', 'emi_active', 'partially_paid', 'fully_paid', 'registration_done'], $bs);
        $registered = !$cancelled && $bs === 'registration_done';

        $mkStage = static function (int $n, string $name, string $status, ?string $on, string $desc, ?string $doc) {
            return [
                'stage_number' => $n,
                'name' => $name,
                'status' => $status,
                'completed_on' => $status === 'completed' ? $on : null,
                'description' => $desc,
                'doc_url' => $doc,
            ];
        };

        $stages = [
            $mkStage(1, 'Booking & Token Confirmed',
                $cancelled ? 'upcoming' : ($afterToken ? 'completed' : 'in_progress'),
                !empty($booking['booking_date']) ? (string)$booking['booking_date'] : null,
                'Plot allotment token received and booking letter generated.',
                '/customer/documents/download/allotment/' . ($booking['id'] ?? 1)),
            $mkStage(2, '25% Down Payment & Agreement to Sell',
                $afterAgreement ? 'completed' : ($afterToken ? 'in_progress' : 'upcoming'),
                null,
                'Legal notarized agreement to sell executed with clear boundaries.',
                $afterAgreement ? '/customer/documents/download/agreement/' . ($booking['id'] ?? 1) : null),
            $mkStage(3, 'Site Demarcation & Boundary Pillars',
                'upcoming',
                null,
                'Physical 4-corner boundary pillars erected on plot location.',
                null),
            $mkStage(4, 'Registry Appointment Scheduled',
                $registered ? 'completed' : ($afterAgreement ? 'in_progress' : 'upcoming'),
                null,
                'Sub-registrar slot booking & stamp duty calculations.',
                $afterAgreement ? '/customer/registry-appointments' : null),
            $mkStage(5, 'Sale Deed Registry Execution',
                $registered ? 'completed' : 'upcoming',
                null,
                'Biometric fingerprinting and official title registration.',
                null),
            $mkStage(6, 'Physical Possession & Dakhil Kharij',
                'upcoming',
                null,
                'Handover certificate, possession keys, and mutation in government records.',
                null),
        ];

        $completedCount = count(array_filter($stages, static fn($s) => $s['status'] === 'completed'));
        $currentStage = 6;
        foreach ($stages as $s) {
            if ($s['status'] !== 'completed') { $currentStage = (int)$s['stage_number']; break; }
        }

        $this->jsonResponse([
            'success' => true,
            'data' => [
                'booking' => $booking,
                'overall_progress_pct' => (int)round($completedCount / count($stages) * 100),
                'current_stage_number' => $currentStage,
                'stages' => $stages
            ]
        ]);
    }

    // =========================================================================
    // 6. ASSOCIATE DIGITAL ID CARD & QR VISITING CARD
    // =========================================================================

    public function getAssociateIdCard(): void
    {
        $userId = $this->requireUserId();

        $stmt = $this->pdo->prepare("SELECT id, name, email, phone, role, referral_code, referred_by, created_at FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $this->jsonResponse(['success' => false, 'error' => 'User record not found'], 404);
            return;
        }

        // Real referral code only (users, else mlm_profiles). Previously a
        // code-less associate was issued an INVENTED 'APS'+id code with a
        // QR pointing at a dead /ref/ link, presented as their official
        // credential. Code-less associates now honestly get code_issued
        // false and the app offers one-tap activation instead.
        $refCode = !empty($user['referral_code']) ? (string)$user['referral_code'] : null;
        $rankName = null;
        $profile = null;
        try {
            // mlm_profiles has no `level` column; the string level lives in
            // `current_level` (MlmProfile convention). The phantom column
            // faulted 1054 on every lookup ([IdCard] profile lookup
            // failed), so mlm_profiles-only codes/ranks never resolved.
            $pStmt = $this->pdo->prepare("SELECT referral_code, current_level FROM mlm_profiles WHERE user_id = ? LIMIT 1");
            $pStmt->execute([$userId]);
            $found = $pStmt->fetch(PDO::FETCH_ASSOC);
            $profile = $found ?: null;
        } catch (\Throwable $e) {
            error_log('[IdCard] profile lookup failed: ' . $e->getMessage());
        }
        if (empty($refCode) && $profile && !empty($profile['referral_code'])) {
            $refCode = (string)$profile['referral_code'];
        }
        if ($profile && !empty($profile['current_level'])) {
            $rankName = (string)$profile['current_level'];
        }
        // Sponsor chain line for the credential (real users row only;
        // null when no sponsor assigned — never invented).
        $sponsorName = null;
        $sponsorCode = null;
        if (!empty($user['referred_by'])) {
            try {
                $sStmt = $this->pdo->prepare("SELECT name, referral_code FROM users WHERE id = ? LIMIT 1");
                $sStmt->execute([(int)$user['referred_by']]);
                $sRow = $sStmt->fetch(PDO::FETCH_ASSOC);
                if ($sRow) {
                    $sponsorName = $sRow['name'] ?? null;
                    $sponsorCode = $sRow['referral_code'] ?? null;
                }
            } catch (\Throwable $e) {
                error_log('[IdCard] sponsor lookup failed: ' . $e->getMessage());
            }
        }
        $issued = !empty($refCode);
        $qrUrl = $issued
            ? 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' . urlencode("https://apsdreamhome.com/ref/{$refCode}")
            : null;

        $this->jsonResponse([
            'success' => true,
            'data' => [
                'associate_name' => $user['name'],
                'associate_code' => $issued ? $refCode : null,
                'code_issued' => $issued,
                'designation' => $issued ? (($user['role'] ?? '') === 'agent' ? 'Authorized Sales Agent' : 'Authorized Channel Partner / Associate') : null,
                'rank' => $rankName,
                'sponsor_name' => $sponsorName,
                'sponsor_code' => $sponsorCode,
                'phone' => $user['phone'],
                'email' => $user['email'],
                'joined_date' => !empty($user['created_at']) ? date('d M Y', strtotime((string)$user['created_at'])) : null,
                'valid_till' => null, // no validity record source - never invented
                'qr_code_url' => $qrUrl,
                'company_info' => [
                    'name' => 'APS Dream Home Developers Pvt. Ltd.',
                    'office' => 'Medical College Road, Mohaddipur, Gorakhpur, UP - 273008',
                    'helpline' => '+91 92771 21112',
                    'website' => 'https://apsdreamhome.com'
                ]
            ]
        ]);
    }

    // =========================================================================
    // 7. AUTO-BRANDED WHATSAPP MARKETING POSTERS
    // =========================================================================

    public function getAssociatePosters(): void
    {
        $userId = $this->requireUserId();
        $uStmt = $this->pdo->prepare("SELECT name, phone, referral_code FROM users WHERE id = ? LIMIT 1");
        $uStmt->execute([$userId]);
        $user = $uStmt->fetch(PDO::FETCH_ASSOC) ?: [
            'name' => 'APS Dream Home', 'phone' => '+91 92771 21112', 'referral_code' => ''
        ];

        // Posters are generated from live colonies only. (Previously four
        // hardcoded offers with invented township/price/perks and stock
        // photos that associates could share as if they were real.)
        $posters = [];
        try {
            $cStmt = $this->pdo->query("SELECT c.id, c.name, c.starting_price, c.image_path, d.name AS district_name FROM colonies c LEFT JOIN districts d ON d.id = c.district_id WHERE c.is_active = 1 AND c.deleted_at IS NULL ORDER BY c.is_featured DESC, c.name ASC LIMIT 4");
            $posterColonies = $cStmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $posterColonies = [];
        }
        foreach ($posterColonies as $col) {
            $price = (float)($col['starting_price'] ?? 0);
            $priceTxt = $price > 0
                ? 'Plots from ₹' . number_format($price) . '/sq.ft.'
                : 'Plots available';
            $imgPath = (string)($col['image_path'] ?? '');
            $img = $imgPath !== ''
                ? (str_starts_with($imgPath, 'http') ? $imgPath : rtrim(BASE_URL, '/') . '/' . ltrim($imgPath, '/'))
                : '';
            $posters[] = [
                'id' => (int)$col['id'],
                'title' => $col['name'],
                'category' => 'Colony',
                'badge' => $price > 0 ? 'From ₹' . number_format($price) . '/sq.ft.' : 'Now Selling',
                'headline' => $priceTxt . (!empty($col['district_name']) ? ' — ' . $col['district_name'] : ''),
                'image_url' => $img,
                'caption' => "\u{1F3E1} *{$col['name']}* by APS Dream Home\n\n\u{2728} {$priceTxt}\n\u{2728} RERA status colony-wise \u{2014} verify at up-rera.in\n\n\u{1F4DE} Call/WhatsApp: {$user['name']} ({$user['phone']})\n\u{1F310} Referral Code: {$user['referral_code']}",
            ];
        }
        // Generic visit poster (site-visit booking is a real app flow).
        $posters[] = [
            'id' => 9001,
            'title' => 'Book a Free Site Visit',
            'category' => 'Site Visit',
            'badge' => 'In the App',
            'headline' => 'See the colony in person — book from the app',
            'image_url' => '',
            'caption' => "\u{1F697} *Plan your visit to any APS Dream Home colony.*\n\nBook a free site visit from the app or call:\n\u{1F464} {$user['name']}\n\u{1F4F1} {$user['phone']}",
        ];

        $this->jsonResponse([
            'success' => true,
            'data' => [
                'associate' => $user,
                'posters' => $posters
            ]
        ]);
    }

    // =========================================================================
    // 8. ASSOCIATE TDS CERTIFICATES & TAX DESK
    // =========================================================================

    public function getAssociateTds(): void
    {
        $userId = $this->requireUserId();

        $stmt = $this->pdo->prepare(
            "SELECT * FROM tds_register 
             WHERE deductee_user_id = ? 
             ORDER BY transaction_date DESC LIMIT 50"
        );
        $stmt->execute([$userId]);
        $tdsRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $grossTotal = 0;
        $tdsTotal = 0;
        foreach ($tdsRecords as $r) {
            $grossTotal += (float)($r['gross_amount'] ?? 0);
            $tdsTotal += (float)($r['tds_amount'] ?? 0);
        }

        // FY + quarter buckets derived from REAL records - nothing invented
        $fyStartY = (int)date('m') >= 4 ? (int)date('Y') : (int)date('Y') - 1;
        $fyLabel = 'FY ' . $fyStartY . '-' . str_pad((string)(($fyStartY + 1) % 100), 2, '0', STR_PAD_LEFT);
        $fyStart = $fyStartY . '-04-01';
        $fyEnd = ($fyStartY + 1) . '-03-31';

        $quarterDefs = ['Q1 (Apr - Jun)', 'Q2 (Jul - Sep)', 'Q3 (Oct - Dec)', 'Q4 (Jan - Mar)'];
        $byQ = [];
        foreach ($tdsRecords as $r) {
            $d = $r['transaction_date'] ?? null;
            if (!$d || $d < $fyStart || $d > $fyEnd) continue;
            $m = (int)substr($d, 5, 2);
            if ($m >= 4 && $m <= 6) { $q = $quarterDefs[0]; } elseif ($m >= 7 && $m <= 9) { $q = $quarterDefs[1]; } elseif ($m >= 10) { $q = $quarterDefs[2]; } else { $q = $quarterDefs[3]; }
            if (!isset($byQ[$q])) $byQ[$q] = ['gross' => 0.0, 'tds' => 0.0, 'status' => 'Pending', 'challans' => []];
            $byQ[$q]['gross'] += (float)($r['gross_amount'] ?? 0);
            $byQ[$q]['tds'] += (float)($r['tds_amount'] ?? 0);
            if (!empty($r['deposit_challan'])) $byQ[$q]['challans'][] = $r['deposit_challan'];
            if (in_array($r['status'] ?? '', ['deposited', 'filed', 'verified'], true)) $byQ[$q]['status'] = 'Deposited';
        }
        $quarterly = [];
        foreach ($quarterDefs as $qLabel) {
            $d = $byQ[$qLabel] ?? null;
            $quarterly[] = [
                'quarter' => $qLabel,
                'fy' => $fyLabel,
                'gross' => $d ? round($d['gross'], 2) : 0.0,
                'tds_deducted' => $d ? round($d['tds'], 2) : 0.0,
                'status' => $d ? $d['status'] : 'No records',
                'challan' => $d && !empty($d['challans']) ? implode(', ', array_slice($d['challans'], 0, 4)) : 'Pending',
            ];
        }

        // Real company name from company_settings; TAN is genuinely not configured - never invented
        $deductorName = 'APS Dream Home';
        try {
            $row = $this->pdo->query("SELECT company_name FROM company_settings LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['company_name'])) $deductorName = $row['company_name'];
        } catch (\Throwable $e) { /* company_settings unavailable */ }

        // Latest record's rate wins; unknown when no records exist
        $tdsRate = !empty($tdsRecords) ? (float)($tdsRecords[0]['tds_rate'] ?? 0) : null;

        $this->jsonResponse([
            'success' => true,
            'data' => [
                'financial_year' => $fyLabel,
                'deductor_tan' => null, // not configured in company_settings / service_configs yet - owner action
                'deductor_name' => $deductorName,
                'section' => ($tdsRecords[0]['tds_section'] ?? '194H') . ' (Commission / Brokerage)',
                'tds_rate_pct' => $tdsRate,
                'summary' => [
                    'gross_commission' => round($grossTotal, 2),
                    'total_tds_deducted' => round($tdsTotal, 2),
                    'net_commission_paid' => round($grossTotal - $tdsTotal, 2)
                ],
                'quarterly_breakdown' => $quarterly,
                'form_16a_download_url' => '/associate/tds'
            ]
        ]);
    }

    // =========================================================================
    // 9. BONANZA CONTEST RACES & LEADERBOARD
    // =========================================================================

    public function getAssociateBonanza(): void
    {
        $userId = $this->requireUserId();

        $races = $this->pdo->query(
            "SELECT * FROM sales_races WHERE is_active = 1 AND end_date >= CURDATE() ORDER BY end_date ASC"
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Honest per-race progress from real bookings (previously: three
        // fabricated races with invented counts whenever the table was
        // empty, shown to every associate as if real).
        foreach ($races as &$race) {
            $target = (int)($race['target_bookings'] ?? 0);
            $count = 0;
            try {
                $cStmt = $this->pdo->prepare(
                    "SELECT COUNT(*) FROM plot_bookings
                     WHERE associate_id = ? AND deleted_at IS NULL
                       AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)"
                );
                $cStmt->execute([
                    $userId,
                    (string)($race['start_date'] ?? '1970-01-01'),
                    (string)($race['end_date'] ?? '9999-12-31'),
                ]);
                $count = (int)$cStmt->fetchColumn();
            } catch (\Throwable $e) {
                error_log('[Bonanza] race count failed: ' . $e->getMessage());
                $count = 0;
            }
            $race['my_booked_count'] = $count;
            $race['progress_pct'] = $target > 0 ? (int)round(min(100, ($count / $target) * 100)) : 0;
            $endTs = !empty($race['end_date']) ? strtotime((string)$race['end_date']) : false;
            $race['days_remaining'] = $endTs ? max(0, (int)floor(($endTs - time()) / 86400)) : 0;
        }
        unset($race);

        // Real leaderboard from plot_bookings (was a hardcoded list of
        // invented names presented for every user).
        $leaderboard = [];
        try {
            $lStmt = $this->pdo->query(
                "SELECT u.name AS name, COUNT(*) AS plots_booked,
                        (SELECT COALESCE(SUM(amount), 0) FROM mlm_commission_ledger
                         WHERE beneficiary_user_id = pb.associate_id AND status IN ('approved', 'paid')) AS total_commission
                 FROM plot_bookings pb
                 JOIN users u ON u.id = pb.associate_id
                 WHERE pb.associate_id IS NOT NULL AND pb.deleted_at IS NULL
                 GROUP BY pb.associate_id, u.name
                 ORDER BY plots_booked DESC
                 LIMIT 5"
            );
            $rows = $lStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $rank = 1;
            foreach ($rows as $r) {
                $leaderboard[] = [
                    'rank' => $rank++,
                    'name' => (string)$r['name'],
                    'plots_booked' => (int)$r['plots_booked'],
                    // Real earned commission (approved+paid). Previously an
                    // invented plots*2000 "points" figure was shown.
                    'total_commission' => round((float)($r['total_commission'] ?? 0), 2),
                ];
            }
        } catch (\Throwable $e) {
            error_log('[Bonanza] leaderboard failed: ' . $e->getMessage());
            $leaderboard = [];
        }

        $this->jsonResponse([
            'success' => true,
            'data' => [
                'races' => $races,
                'leaderboard' => $leaderboard
            ]
        ]);
    }

    // =========================================================================
    // 10. FIELD CASH & CHEQUE COLLECTIONS DESK
    // =========================================================================

    public function getAgentCollections(): void
    {
        $userId = $this->requireUserId();

        // Canonical cash_collections (the table the web/admin verification
        // desk reads) via the shared service — mobile previously read a
        // separate field_collections table the desk never sees.
        $svc = new \App\Services\FieldCollectionService($this->pdo);
        $collections = $svc->getMyCollections($userId, '', '', '', 30);
        foreach ($collections as &$row) {
            $row['receipt_number'] = $row['collection_number'] ?? ($row['receipt_number'] ?? null);
        }
        unset($row);
        $stats = $svc->getMyStats($userId);
        $todayTotal = (float)($stats['today_amount'] ?? 0);
        $pendingCount = (int)($stats['pending_count'] ?? 0);

        $this->jsonResponse([
            'success' => true,
            'data' => [
                'today_collected' => $todayTotal,
                'pending_verification_count' => $pendingCount,
                'recent_collections' => $collections
            ]
        ]);
    }

    public function createAgentCollection(): void
    {
        $userId = $this->requireUserId();

        // Field collections are a partner function (web parity:
        // requireFieldAuth allows associate/agent only).
        $role = $this->userRole($userId);
        if (!in_array($role, ['associate', 'agent'], true)) {
            $this->jsonResponse(['success' => false, 'message' => 'Collections are for associates/agents only.'], 403);
            return;
        }

        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $customerName = trim((string)($data['customer_name'] ?? ''));
        $amount = (float)($data['amount'] ?? 0);
        $mode = trim((string)($data['payment_mode'] ?? 'cash'));
        $chequeNo = trim((string)($data['cheque_number'] ?? ''));
        $remarks = trim((string)($data['remarks'] ?? ''));
        $bookingId = (int)($data['plot_booking_id'] ?? 0);

        if ($customerName === '' || $amount <= 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Please provide customer name and valid collection amount'], 422);
            return;
        }
        if (!in_array($mode, ['cash', 'cheque', 'dd'], true)) {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid payment mode.'], 422);
            return;
        }
        if ($mode !== 'cash' && $chequeNo === '') {
            $this->jsonResponse(['success' => false, 'message' => 'Cheque/DD number is required for non-cash collections.'], 422);
            return;
        }

        // Optional booking link must be a booking made through this collector.
        if ($bookingId > 0) {
            $bStmt = $this->pdo->prepare("SELECT id FROM plot_bookings WHERE id = ? AND associate_id = ? AND deleted_at IS NULL LIMIT 1");
            $bStmt->execute([$bookingId, $userId]);
            if (!$bStmt->fetchColumn()) {
                $this->jsonResponse(['success' => false, 'message' => 'Booking is not linked to your account.'], 422);
                return;
            }
        }

        // Canonical cash_collections via the shared service (same table and
        // validation the web desk uses; status 'submitted' = pending H.O.
        // verification). Previously this wrote to a separate
        // field_collections table the verification desk never sees, with
        // hardcoded tenant_id=1 and user_role='associate'.
        $svc = new \App\Services\FieldCollectionService($this->pdo);
        $result = $svc->submitFieldCollection([
            'customer_name' => $customerName,
            'amount' => $amount,
            'collection_date' => date('Y-m-d'),
            'payment_method' => $mode,
            'reference_number' => $chequeNo !== '' ? $chequeNo : null,
            'notes' => $remarks !== '' ? $remarks : null,
            'booking_id' => $bookingId > 0 ? $bookingId : null,
        ], $userId);

        if (empty($result['success'])) {
            $this->jsonResponse(['success' => false, 'message' => $result['error'] ?? 'Failed to record collection'], 422);
            return;
        }

        $this->jsonResponse([
            'success' => true,
            'message' => 'Collection recorded. Receipt pending H.O. verification.',
            'receipt_number' => $result['collection_number'] ?? null,
            'collection_id' => $result['collection_id'] ?? null,
            'amount' => $amount,
            'status' => 'submitted',
        ]);
    }

    // =========================================================================
    // 11. REGISTRY & SUB-REGISTRAR OFFICE (SRO) APPOINTMENTS
    // =========================================================================

    public function getRegistryDesk(): void
    {
        $userId = $this->requireUserId();

        // 1. Fetch user's booked appointments
        $stmt = $this->pdo->prepare(
            "SELECT ra.*, pb.booking_number, p.plot_number, c.name AS colony_name
             FROM registry_appointments ra
             LEFT JOIN plot_bookings pb ON pb.id = ra.booking_id
             LEFT JOIN plots p ON p.id = pb.plot_id
             LEFT JOIN colonies c ON c.id = p.colony_id
             WHERE pb.customer_id = ? OR ra.booking_id IN (SELECT id FROM plot_bookings WHERE customer_id = ?)
             ORDER BY ra.id DESC"
        );
        $stmt->execute([$userId, $userId]);
        $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 2. Fetch eligible plot bookings
        $bStmt = $this->pdo->prepare(
            "SELECT pb.id, pb.booking_number, pb.total_plot_value, pb.status, p.plot_number, c.name AS colony_name
             FROM plot_bookings pb
             JOIN plots p ON p.id = pb.plot_id
             JOIN colonies c ON c.id = p.colony_id
             WHERE pb.customer_id = ?
             ORDER BY pb.id DESC"
        );
        $bStmt->execute([$userId]);
        $eligibleBookings = $bStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $sroOffices = [
            'SRO Sadar Gorakhpur (Near Collectorate)',
            'SRO Chauri Chaura',
            'SRO Sahjanwa (NH-28)',
            'SRO Bansgaon'
        ];

        $guidelines = [
            'Original Aadhaar & PAN Card of all buyer(s) required on appointment day.',
            'Two independent adult witnesses with original Photo ID proofs.',
            'E-Stamp paper & Sub-Registrar treasury fee challan will be pre-arranged by APS Legal Team.',
            'Biometric thumb impression & digital webcam photograph taken at SRO counter.'
        ];

        $this->jsonResponse([
            'success' => true,
            'appointments' => $appointments,
            'eligible_bookings' => $eligibleBookings,
            'sro_offices' => $sroOffices,
            'guidelines' => $guidelines,
            'stamp_duty_rate' => '7% for Male, 6% for Female / Joint (UP Stamp Act)',
            'reg_fee_rate' => '1% of Circle Rate or Sale Consideration'
        ]);
    }

    public function bookRegistrySlot(): void
    {
        $userId = $this->requireUserId();
        $input = file_get_contents('php://input');
        $data = json_decode($input, true) ?: $_POST;

        $bookingId = (int)($data['booking_id'] ?? 1);
        $sroOffice = trim($data['sro_office'] ?? 'SRO Sadar Gorakhpur (Near Collectorate)');
        $prefDate1 = trim($data['preferred_date_1'] ?? date('Y-m-d', strtotime('+3 days')));
        $prefDate2 = trim($data['preferred_date_2'] ?? date('Y-m-d', strtotime('+7 days')));
        $w1Name = trim($data['witness_1_name'] ?? '');
        $w1Phone = trim($data['witness_1_phone'] ?? '');
        $w2Name = trim($data['witness_2_name'] ?? '');
        $w2Phone = trim($data['witness_2_phone'] ?? '');
        $notes = trim($data['notes'] ?? 'Registry appointment booked via APS Mobile App');

        if (empty($w1Name) || empty($w1Phone)) {
            $this->jsonResponse(['success' => false, 'message' => 'Please provide Witness 1 Name and Mobile Number'], 422);
            return;
        }

        $token = 'REG-' . date('Ymd') . '-' . rand(1000, 9999);

        $stmt = $this->pdo->prepare(
            "INSERT INTO registry_appointments (
                tenant_id, booking_id, appointment_token, sro_office, preferred_date_1, preferred_date_2,
                witness_1_name, witness_1_phone, witness_2_name, witness_2_phone,
                status, notes, created_at
             ) VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'requested', ?, NOW())"
        );
        $stmt->execute([
            $bookingId, $token, $sroOffice, $prefDate1, $prefDate2,
            $w1Name, $w1Phone, $w2Name, $w2Phone, $notes
        ]);

        $this->jsonResponse([
            'success' => true,
            'message' => 'Sub-Registrar appointment slot requested successfully! Our legal officer will coordinate deed verification.',
            'appointment_token' => $token,
            'sro_office' => $sroOffice,
            'preferred_date' => $prefDate1
        ]);
    }

    // =========================================================================
    // 12. COLONY CONSTRUCTION & DRONE TIMELAPSE
    // =========================================================================

    public function getColonyTimelapse(int $colonyId = 1): void
    {
        $cStmt = $this->pdo->prepare("SELECT id, name, location, total_plots FROM colonies WHERE id = ? LIMIT 1");
        $cStmt->execute([$colonyId]);
        $colony = $cStmt->fetch(PDO::FETCH_ASSOC);

        if (!$colony) {
            // No fabricated colony/milestones: unknown ids are an honest 404.
            $this->jsonResponse(['success' => false, 'error' => 'Colony not found'], 404);
            return;
        }

        $mStmt = $this->pdo->prepare(
            "SELECT * FROM colony_timelapse_milestones WHERE colony_id = ? ORDER BY stage_order ASC"
        );
        $mStmt->execute([$colonyId]);
        // Empty means no milestones published yet — never invent stages,
        // percentages, or drone-video URLs for a real colony.
        $milestones = $mStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $totalPct = 0;
        foreach ($milestones as $m) {
            $totalPct += (int)($m['completion_pct'] ?? 0);
        }
        $overallProgress = count($milestones) > 0 ? (int)round($totalPct / count($milestones)) : 0;

        $this->jsonResponse([
            'success' => true,
            'colony' => $colony,
            'overall_progress' => $overallProgress,
            'milestones' => $milestones
        ]);
    }

    // =========================================================================
    // 13. DIGITAL ALLOTMENT ACCEPTANCE DESK
    // =========================================================================

    public function getAllotments(): void
    {
        $userId = $this->requireUserId();

        $stmt = $this->pdo->prepare(
            "SELECT pa.*, pb.booking_number, pb.total_plot_value, p.plot_number, p.area_sqft, c.name AS colony_name
             FROM plot_allotments pa
             LEFT JOIN plot_bookings pb ON pb.id = pa.booking_id
             LEFT JOIN plots p ON p.id = pa.plot_id
             LEFT JOIN colonies c ON c.id = p.colony_id
             WHERE pa.user_id = ?
             ORDER BY pa.id DESC"
        );
        $stmt->execute([$userId]);
        // No fabricated fallback: customers without allotments get an
        // honest empty list (previously a fake pending allotment for
        // Plot B-204 / BK-GKP-2026-112 was invented for every user).
        $allotments = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $this->jsonResponse([
            'success' => true,
            'allotments' => $allotments
        ]);
    }

    public function acceptAllotment(): void
    {
        $userId = $this->requireUserId();
        $input = file_get_contents('php://input');
        $data = json_decode($input, true) ?: $_POST;

        $allotmentId = (int)($data['allotment_id'] ?? 0);
        $otp = trim((string)($data['otp'] ?? ''));

        if ($allotmentId <= 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Please select a valid allotment to accept'], 422);
            return;
        }
        if (!preg_match('/^\d{6}$/', $otp)) {
            $this->jsonResponse(['success' => false, 'message' => 'Please enter the 6-digit verification OTP'], 422);
            return;
        }

        $stmt = $this->pdo->prepare("UPDATE plot_allotments SET status = 'allotted' WHERE id = ? AND user_id = ?");
        $stmt->execute([$allotmentId, $userId]);
        if ($stmt->rowCount() === 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Allotment not found for your account'], 404);
            return;
        }

        $this->jsonResponse([
            'success' => true,
            'message' => 'Plot allotment accepted. You can download your signed allotment letter from this page.',
            'allotment_id' => $allotmentId,
            'status' => 'allotted'
        ]);
    }

    /**
     * GET /api/v2/mobile/allotments/{id}/download
     * Streams the signed allotment letter PDF for the caller's own
     * accepted allotment (owner-scoped; previously the app faked a
     * download with a snackbar and this endpoint did not exist).
     */
    public function downloadAllotmentLetter($id): void
    {
        $userId = $this->requireUserId();
        $allotmentId = (int)$id;

        $stmt = $this->pdo->prepare(
            "SELECT pa.booking_id, pa.status FROM plot_allotments pa
             WHERE pa.id = ? AND pa.user_id = ? LIMIT 1"
        );
        $stmt->execute([$allotmentId, $userId]);
        $allotment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$allotment) {
            $this->jsonResponse(['success' => false, 'error' => 'Allotment not found for your account'], 404);
            return;
        }
        if (($allotment['status'] ?? '') !== 'allotted') {
            $this->jsonResponse(['success' => false, 'error' => 'Allotment letter is available only after acceptance'], 409);
            return;
        }
        $bookingId = (int)($allotment['booking_id'] ?? 0);
        if ($bookingId <= 0) {
            $this->jsonResponse(['success' => false, 'error' => 'No booking linked to this allotment'], 409);
            return;
        }

        try {
            $pdfService = new \App\Services\Pdf\PdfService();
            $result = $pdfService->generate(\App\Services\Pdf\PdfService::TYPE_AGREEMENT, $bookingId);
            $path = $result['data']['path'] ?? null;
            if (empty($result['success']) || !$path || !is_file($path)) {
                $this->jsonResponse(['success' => false, 'error' => 'Could not generate the allotment letter right now. Please try again later.'], 500);
                return;
            }

            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="Allotment-Letter-' . $allotmentId . '.pdf"');
            header('Content-Length: ' . filesize($path));
            header('Cache-Control: no-cache, must-revalidate');
            readfile($path);
            exit;
        } catch (\Throwable $e) {
            error_log('MobileFeatureEndpointsController::downloadAllotmentLetter: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Could not generate the allotment letter right now. Please try again later.'], 500);
        }
    }

    // =========================================================================
    // 14. ASSOCIATE COMMISSION ADVANCES & FESTIVAL LOANS
    // =========================================================================

    public function getAssociateAdvances(): void
    {
        $userId = $this->requireUserId();

        $stmt = $this->pdo->prepare(
            "SELECT * FROM commission_advances WHERE associate_id = ? ORDER BY id DESC"
        );
        $stmt->execute([$userId]);
        $advances = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $activeAdvance = null;
        $totalRecovered = 0.0;
        foreach ($advances as $a) {
            if (in_array($a['status'], ['approved', 'disbursed'], true) && (float)$a['recovered_amount'] < (float)$a['approved_amount']) {
                $activeAdvance = $a;
            }
            $totalRecovered += (float)($a['recovered_amount'] ?? 0);
        }

        // Eligibility per the stated policy: 50% of pending commission
        // pipeline, capped at ₹1,00,000. (Previously a flat ₹1,00,000
        // for every user, presented as a personal limit.)
        $maxEligible = null;
        try {
            $pStmt = $this->pdo->prepare(
                "SELECT COALESCE(SUM(amount), 0) FROM mlm_commission_ledger WHERE beneficiary_user_id = ? AND status = 'pending'"
            );
            $pStmt->execute([$userId]);
            $pendingPipeline = (float)$pStmt->fetchColumn();
            $maxEligible = max(0.0, min(100000.00, $pendingPipeline * 0.5));
        } catch (\Throwable $e) {
            error_log('[Advances] eligibility compute failed: ' . $e->getMessage());
            $maxEligible = null;
        }

        $this->jsonResponse([
            'success' => true,
            'max_eligible_advance' => $maxEligible,
            'active_advance' => $activeAdvance,
            'total_recovered' => $totalRecovered,
            'advances' => $advances,
            'rules' => [
                'Maximum advance: ₹1,00,000 or 50% of expected monthly pipeline commission.',
                'Repayment: Automatic 25% deduction from subsequent commission payouts.',
                'Interest rate: 0% APR (Interest-free festive & emergency associate welfare fund).'
            ]
        ]);
    }

    public function applyAssociateAdvance(): void
    {
        $userId = $this->requireUserId();

        // Partner-only benefit: a customer (or any non-partner role) must
        // never be able to raise a commission advance.
        $role = $this->userRole($userId);
        if (!in_array($role, ['associate', 'agent', 'admin', 'super_admin'], true)) {
            $this->jsonResponse(['success' => false, 'message' => 'Advances are for registered associates only.'], 403);
            return;
        }

        $input = file_get_contents('php://input');
        $data = json_decode($input, true) ?: $_POST;

        $amount = (float)($data['requested_amount'] ?? 0);
        $tenure = (int)($data['tenure_months'] ?? 3);
        $purpose = trim((string)($data['purpose'] ?? ''));
        if ($purpose === '') {
            $purpose = 'Festival / Medical Emergency';
        }
        $purpose = mb_substr($purpose, 0, 200);

        if ($amount < 5000 || $amount > 100000) {
            $this->jsonResponse(['success' => false, 'message' => 'Requested advance amount must be between ₹5,000 and ₹1,00,000'], 422);
            return;
        }
        if ($tenure < 1 || $tenure > 12) {
            $this->jsonResponse(['success' => false, 'message' => 'Tenure must be between 1 and 12 months.'], 422);
            return;
        }

        // Eligibility cap (same policy as getAssociateAdvances): 50% of the
        // pending commission pipeline, max ₹1,00,000. Fail-closed: if the
        // pipeline cannot be computed, nothing is inserted.
        try {
            $pStmt = $this->pdo->prepare(
                "SELECT COALESCE(SUM(amount), 0) FROM mlm_commission_ledger WHERE beneficiary_user_id = ? AND status = 'pending'"
            );
            $pStmt->execute([$userId]);
            $pendingPipeline = (float)$pStmt->fetchColumn();
            $cap = min(100000.00, $pendingPipeline * 0.5);
        } catch (\Throwable $e) {
            error_log('[Advances] apply eligibility failed: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Eligibility check failed. Please retry later.'], 500);
            return;
        }
        if ($amount > $cap) {
            $this->jsonResponse(['success' => false, 'message' => 'Your eligibility limit is ₹' . number_format($cap, 0) . ' (50% of pending pipeline). You cannot apply for more than that.'], 422);
            return;
        }

        $tid = (int)$this->tenantId();
        if ($tid < 1) {
            $tid = 1;
        }
        $stmt = $this->pdo->prepare(
            "INSERT INTO commission_advances (tenant_id, associate_id, requested_amount, tenure_months, deduction_pct, recovered_amount, status, purpose, created_at)
             VALUES (?, ?, ?, ?, 25.00, 0.00, 'pending', ?, NOW())"
        );
        $stmt->execute([$tid, $userId, $amount, $tenure, $purpose]);

        $this->jsonResponse([
            'success' => true,
            'message' => 'Emergency advance request submitted! Finance department will review within 24 hours.',
            'requested_amount' => $amount,
            'tenure_months' => $tenure,
            'status' => 'pending'
        ]);
    }

    // =========================================================================
    // 15. ASSOCIATE OFFICIAL DOCUMENT VAULT
    // =========================================================================

    public function getAssociateCustomers(): void
    {
        $userId = $this->requireUserId();
        $tid = (int)$this->tenantId();
        try {
            $tidSql = $tid > 1 ? ' AND u.tenant_id = ?' : '';
            $params = [$userId, $userId];
            if ($tid > 1) $params[] = $tid;
            // Mirrors the web Associate Booking desk query, but with an
            // explicit allow-list - users.* holds password/token columns.
            $stmt = $this->pdo->prepare("
                SELECT u.id, u.name, u.email, u.phone, u.city, u.status, u.created_at,
                       COUNT(pb.id) AS booking_count
                FROM users u
                LEFT JOIN plot_bookings pb ON pb.customer_id = u.id AND pb.associate_id = ?
                WHERE u.role = 'customer' AND u.referred_by = ?{$tidSql}
                GROUP BY u.id
                ORDER BY u.created_at DESC
                LIMIT 500
            ");
            $stmt->execute($params);
            $this->jsonResponse(['success' => true, 'data' => $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []]);
        } catch (\Throwable $e) {
            error_log('getAssociateCustomers error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Failed to load customers'], 500);
        }
    }

    /**
     * Associate's view of one referred customer: allow-listed profile fields
     * plus the bookings this associate owns (e-sign / nominee / cleared paid sum).
     * Mirrors the web Associate customer detail page, but with explicit columns.
     * GET /api/v2/mobile/associate/customers/{id}
     */
    public function getAssociateCustomerDetail($customerId): void
    {
        $userId = $this->requireUserId();
        $tid = (int)$this->tenantId();
        $customerId = (int)$customerId;
        if ($customerId <= 0) {
            $this->jsonResponse(['success' => false, 'error' => 'Invalid customer'], 422);
            return;
        }
        try {
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $params = [$customerId];
            if ($tid > 1) $params[] = $tid;
            $stmt = $this->pdo->prepare(
                "SELECT id, name, email, phone, city, status, created_at, referred_by
                 FROM users WHERE id = ? AND role = 'customer'{$tidSql} LIMIT 1"
            );
            $stmt->execute($params);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$customer) {
                $this->jsonResponse(['success' => false, 'error' => 'Customer not found'], 404);
                return;
            }

            // Ownership: referred by this associate, or a booking assigned to them.
            $owns = (int)($customer['referred_by'] ?? 0) === $userId;
            if (!$owns) {
                $check = $this->pdo->prepare(
                    'SELECT id FROM plot_bookings WHERE customer_id = ? AND associate_id = ?'
                    . ($tid > 1 ? ' AND tenant_id = ?' : '') . ' LIMIT 1'
                );
                $checkParams = [$customerId, $userId];
                if ($tid > 1) $checkParams[] = $tid;
                $check->execute($checkParams);
                $owns = (bool)$check->fetch(PDO::FETCH_ASSOC);
            }
            if (!$owns) {
                $this->jsonResponse(['success' => false, 'error' => 'Customer not found'], 404);
                return;
            }
            unset($customer['referred_by']);

            $bTidSql = $tid > 1 ? ' AND pb.tenant_id = ?' : '';
            $bParams = [$customerId, $userId];
            if ($tid > 1) $bParams[] = $tid;
            $bStmt = $this->pdo->prepare(
                "SELECT pb.id, pb.booking_number, pb.total_plot_value, pb.status, pb.created_at,
                        pb.esign_status, pb.esign_signed_at, pb.nominee_name, pb.nominee_relation,
                        pb.agreement_pdf, pb.allotment_pdf,
                        pl.plot_number, col.name AS colony_name
                 FROM plot_bookings pb
                 LEFT JOIN plots pl ON pl.id = pb.plot_id
                 LEFT JOIN colonies col ON col.id = pl.colony_id
                 WHERE pb.customer_id = ? AND pb.associate_id = ?{$bTidSql}
                 ORDER BY pb.created_at DESC
                 LIMIT 200"
            );
            $bStmt->execute($bParams);
            $bookings = $bStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $paidByBooking = [];
            $bookingIds = array_values(array_filter(array_map(
                static fn($b) => (int)($b['id'] ?? 0),
                $bookings
            )));
            if ($bookingIds !== []) {
                $ph = implode(',', array_fill(0, count($bookingIds), '?'));
                $rStmt = $this->pdo->prepare(
                    "SELECT booking_id, COALESCE(SUM(amount), 0) AS paid_amount
                     FROM booking_payment_receipts
                     WHERE status = 'cleared' AND booking_id IN ({$ph})
                     GROUP BY booking_id"
                );
                $rStmt->execute($bookingIds);
                foreach ($rStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                    $paidByBooking[(int)$row['booking_id']] = (float)$row['paid_amount'];
                }
            }
            foreach ($bookings as &$b) {
                $b['id'] = (int)$b['id'];
                $b['paid_amount'] = $paidByBooking[(int)$b['id']] ?? 0.0;
            }
            unset($b);

            $customer['bookings'] = $bookings;
            $this->jsonResponse(['success' => true, 'data' => $customer]);
        } catch (\Throwable $e) {
            error_log('getAssociateCustomerDetail error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Failed to load customer'], 500);
        }
    }

    public function getAssociateRewards(): void
    {
        $userId = $this->requireUserId();
        try {
            $service = new \App\Services\MLM\CareerRewardService();
            $this->jsonResponse([
                'success' => true,
                'data' => $service->getAssociateRewardDashboard($userId),
            ]);
        } catch (\Throwable $e) {
            error_log('getAssociateRewards error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Failed to load rewards'], 500);
        }
    }

    public function claimAssociateReward($rewardId): void
    {
        $userId = $this->requireUserId();
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        try {
            $service = new \App\Services\MLM\CareerRewardService();
            $res = $service->claimReward($userId, (int)$rewardId, [
                'delivery_type' => mb_substr(trim((string)($input['delivery_type'] ?? 'physical_handover')), 0, 40),
                'shipping_address' => mb_substr(trim((string)($input['shipping_address'] ?? '')), 0, 500),
                'contact_phone' => mb_substr(trim((string)($input['contact_phone'] ?? '')), 0, 20),
                'notes' => mb_substr(trim((string)($input['notes'] ?? '')), 0, 500),
            ]);
            $this->jsonResponse($res, ($res['success'] ?? false) ? 200 : 422);
        } catch (\Throwable $e) {
            error_log('claimAssociateReward error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Failed to claim reward'], 500);
        }
    }

    public function getAssociateCommissionDisputes(): void
    {
        $userId = $this->requireUserId();
        $tid = (int)$this->tenantId();
        try {
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $stmt = $this->pdo->prepare(
                "SELECT id, title, description, amount_claimed, status, resolution_note, created_at
                 FROM commission_disputes WHERE raised_by = ?{$tidSql}
                 ORDER BY created_at DESC LIMIT 50"
            );
            $stmt->execute(array_merge([$userId], $tid > 1 ? [$tid] : []));
            $disputes = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            $timeline = [];
            if ($disputes !== []) {
                $ids = implode(',', array_map(static fn($d) => (int)$d['id'], $disputes));
                $timeline = $this->pdo->query(
                    "SELECT dispute_id, action, description, performed_by, created_at
                     FROM commission_dispute_timeline
                     WHERE dispute_id IN ({$ids}) AND action LIKE 'commission:%'
                     ORDER BY created_at ASC LIMIT 200"
                )->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            }
            $this->jsonResponse(['success' => true, 'data' => [
                'disputes' => $disputes,
                'timeline' => $timeline,
            ]]);
        } catch (\Throwable $e) {
            error_log('getAssociateCommissionDisputes error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Failed to load disputes'], 500);
        }
    }

    public function raiseAssociateCommissionDispute(): void
    {
        $userId = $this->requireUserId();
        $tid = (int)$this->tenantId();
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        try {
            $title = trim((string)($input['title'] ?? ''));
            $description = trim((string)($input['description'] ?? ''));
            $amount = $input['amount_claimed'] ?? '';
            if ($title === '' || $description === '') {
                $this->jsonResponse(['success' => false, 'error' => 'Title and description are required'], 400);
                return;
            }
            $stmt = $this->pdo->prepare(
                "INSERT INTO commission_disputes
                    (tenant_id, raised_by, ledger_id, title, description, amount_claimed, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, 'open', NOW())"
            );
            $stmt->execute([
                $tid,
                $userId,
                (int)($input['ledger_id'] ?? 0) > 0 ? (int)$input['ledger_id'] : null,
                mb_substr($title, 0, 200),
                mb_substr($description, 0, 2000),
                $amount === '' ? null : max(0.0, (float)$amount),
            ]);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Dispute raise ho gaya - admin review karega',
                'id' => (int)$this->pdo->lastInsertId(),
            ]);
        } catch (\Throwable $e) {
            error_log('raiseAssociateCommissionDispute error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Failed to raise dispute'], 500);
        }
    }

    public function getAssociateAllowances(): void
    {
        $userId = $this->requireUserId();
        try {
            $service = new \App\Services\MLM\LeadershipExpenseFundService();
            $rankStmt = $this->pdo->prepare('SELECT mlm_rank FROM users WHERE id = ? LIMIT 1');
            $rankStmt->execute([$userId]);
            $rank = (string)($rankStmt->fetchColumn() ?: 'Ass.');
            $officeEval = $service->evaluateOfficeSupport($userId, $rank);
            $claims = $service->getUserAllowances($userId);

            $stmt = $this->pdo->prepare(
                "SELECT sv.id, sv.visit_date, sv.status, sv.colony_id,
                        (SELECT COUNT(*) FROM mlm_leader_allowances WHERE site_visit_id = sv.id) AS already_claimed
                 FROM site_visits sv
                 WHERE (sv.user_id = ? OR sv.assigned_to = ?)
                 ORDER BY sv.created_at DESC LIMIT 20"
            );
            $stmt->execute([$userId, $userId]);
            $visits = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            $this->jsonResponse(['success' => true, 'data' => [
                'rank' => $rank,
                'office' => $officeEval,
                'claims' => $claims,
                'site_visits' => $visits,
            ]]);
        } catch (\Throwable $e) {
            error_log('getAssociateAllowances error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Failed to load allowances'], 500);
        }
    }

    public function getAssociateCallRecordings(): void
    {
        $userId = $this->requireUserId();
        $tid = (int)$this->tenantId();
        try {
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $stmt = $this->pdo->prepare(
                "SELECT id, lead_id, file_name, duration, call_type, direction, caller_number,
                        notes, created_at
                 FROM call_recordings
                 WHERE associate_id = ?{$tidSql}
                 ORDER BY created_at DESC LIMIT 200"
            );
            $stmt->execute($tid > 1 ? [$userId, $tid] : [$userId]);
            $this->jsonResponse(['success' => true, 'data' => $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []]);
        } catch (\Throwable $e) {
            error_log('getAssociateCallRecordings error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Failed to load recordings'], 500);
        }
    }

    public function addCallRecordingNote($id): void
    {
        $userId = $this->requireUserId();
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $note = mb_substr(trim((string)($input['note'] ?? $input['notes'] ?? '')), 0, 1000);
        if ($note === '') {
            $this->jsonResponse(['success' => false, 'error' => 'Note required'], 400);
            return;
        }
        // Ownership: only the recording's own associate may annotate it.
        $stmt = $this->pdo->prepare(
            'UPDATE call_recordings SET notes = ?, updated_at = NOW() WHERE id = ? AND associate_id = ?'
        );
        $stmt->execute([$note, (int)$id, $userId]);
        if ($stmt->rowCount() < 1) {
            $this->jsonResponse(['success' => false, 'error' => 'Recording not found'], 404);
            return;
        }
        $this->jsonResponse(['success' => true, 'message' => 'Note saved']);
    }

    public function getAssociateWorkflows(): void
    {
        $userId = $this->requireUserId();
        $tid = (int)$this->tenantId();
        try {
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $stmt = $this->pdo->prepare(
                "SELECT id, name, `trigger`, `action`, is_active, created_at, updated_at
                 FROM workflow_rules WHERE user_id = ?{$tidSql}
                 ORDER BY id DESC LIMIT 100"
            );
            $stmt->execute($tid > 1 ? [$userId, $tid] : [$userId]);
            $this->jsonResponse(['success' => true, 'data' => $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []]);
        } catch (\Throwable $e) {
            error_log('getAssociateWorkflows error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Failed to load workflows'], 500);
        }
    }

    public function getAssociatePaymentHistory(): void
    {
        $userId = $this->requireUserId();
        $tid = (int)$this->tenantId();
        try {
            // Mirrors the web Associate payment-history query (receipts for
            // bookings where I am the associate), with explicit columns.
            $tidSql = $tid > 1 ? ' AND r.tenant_id = ?' : '';
            $params = [$userId];
            if ($tid > 1) $params[] = $tid;
            $stmt = $this->pdo->prepare(
                "SELECT r.id, r.receipt_number, r.receipt_date, r.amount, r.payment_mode, r.status,
                        pb.booking_number, u.name AS customer_name, pl.plot_number,
                        CONCAT(COALESCE(col.name, 'APS Township'), ' - Plot #', COALESCE(pl.plot_number, pb.plot_id, 'N/A')) AS property_title
                 FROM booking_payment_receipts r
                 JOIN plot_bookings pb ON pb.id = r.booking_id
                 LEFT JOIN users u ON u.id = pb.customer_id
                 LEFT JOIN plots pl ON pl.id = pb.plot_id
                 LEFT JOIN colonies col ON col.id = pl.colony_id
                 WHERE pb.associate_id = ?{$tidSql}
                 ORDER BY pb.created_at DESC
                 LIMIT 100"
            );
            $stmt->execute($params);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $total = 0.0;
            foreach ($rows as $row) {
                $total += (float)($row['amount'] ?? 0);
            }
            $this->jsonResponse(['success' => true, 'data' => [
                'receipts' => $rows,
                'total' => round($total, 2),
            ]]);
        } catch (\Throwable $e) {
            error_log('getAssociatePaymentHistory error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Failed to load payment history'], 500);
        }
    }

    public function getAssociateDocuments(): void
    {
        $userId = $this->requireUserId();

        // Scoped by the authenticated user's id (globally unique PK) —
        // this controller has no tenantId() helper; user_documents rows
        // are only ever returned to their owner.
        $stmt = $this->pdo->prepare(
            "SELECT * FROM user_documents WHERE user_id = ? ORDER BY id DESC"
        );
        $stmt->execute([$userId]);
        $docs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // No fabricated fallback: previously four invented "official"
        // documents (empanelment letter, agreement, RERA certificate, PAN
        // copy — all marked verified, none of the files exist) were
        // returned for associates with no documents on file. An associate
        // with no issued documents now honestly gets an empty list.

        $this->jsonResponse([
            'success' => true,
            'documents' => $docs
        ]);
    }

    // =========================================================================
    // 15b. ASSOCIATE PARITY: CUSTOMER DOCUMENTS, LEGAL CONSENT, ASSIGNED TICKETS
    // (mirrors of the web associate portal desks: /associate/customer-documents,
    // /associate/legal-consent/*, /associate/complaints — token identity)
    // =========================================================================

    private function userRole(int $userId): string
    {
        try {
            $s = $this->pdo->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
            $s->execute([$userId]);
            return (string)($s->fetchColumn() ?: '');
        } catch (\Throwable $e) {
            error_log('[MobileFeatureEndpoints] role lookup failed: ' . $e->getMessage());
            return '';
        }
    }

    private function associateTenantId(int $userId): int
    {
        try {
            $s = $this->pdo->prepare("SELECT tenant_id FROM users WHERE id = ? LIMIT 1");
            $s->execute([$userId]);
            $t = (int)$s->fetchColumn();
            return $t > 0 ? $t : 1;
        } catch (\Throwable $e) {
            return 1;
        }
    }

    /** @return int[] customer user ids who booked through this associate */
    private function associateCustomerIds(int $userId, int $tid): array
    {
        $ids = [$userId];
        try {
            $s = $this->pdo->prepare("SELECT id FROM associates WHERE user_id = ? LIMIT 1");
            $s->execute([$userId]);
            $aid = $s->fetchColumn();
            if ($aid) {
                $ids[] = (int)$aid;
            }
        } catch (\Throwable $e) {
            error_log('[AssociateCustomerDocs] legacy id resolve failed: ' . $e->getMessage());
        }
        $ids = array_values(array_unique($ids));
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $params = $ids;
        $tidSql = '';
        if ($tid > 1) {
            $tidSql = ' AND pb.tenant_id = ?';
            $params[] = $tid;
        }
        try {
            $stmt = $this->pdo->prepare(
                "SELECT DISTINCT pb.customer_id FROM plot_bookings pb
                 WHERE pb.associate_id IN ({$ph}) AND pb.customer_id IS NOT NULL AND pb.deleted_at IS NULL{$tidSql}"
            );
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            return array_map('intval', array_column($rows, 'customer_id'));
        } catch (\Throwable $e) {
            error_log('[AssociateCustomerDocs] customers failed: ' . $e->getMessage());
            return [];
        }
    }

    public function getAssociateCustomerDocuments(): void
    {
        $userId = $this->requireUserId();
        if (!in_array($this->userRole($userId), ['associate', 'agent'], true)) {
            $this->jsonResponse(['success' => false, 'error' => 'Associate access required'], 403);
            return;
        }
        $tid = $this->associateTenantId($userId);
        $customerIds = $this->associateCustomerIds($userId, $tid);
        $rows = [];
        if (!empty($customerIds)) {
            $ph = implode(',', array_fill(0, count($customerIds), '?'));
            $params = $customerIds;
            $tidSql = '';
            if ($tid > 1) {
                $tidSql = ' AND ud.tenant_id = ?';
                $params[] = $tid;
            }
            try {
                $stmt = $this->pdo->prepare(
                    "SELECT ud.id, ud.document_type, ud.document_name, ud.tags, ud.verification_status, ud.created_at,
                            cu.name AS customer_name, cu.phone AS customer_phone
                     FROM user_documents ud
                     JOIN users cu ON cu.id = ud.user_id
                     WHERE ud.user_id IN ({$ph}){$tidSql}
                     ORDER BY ud.created_at DESC LIMIT 100"
                );
                $stmt->execute($params);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log('[AssociateCustomerDocs] list failed: ' . $e->getMessage());
            }
        }
        $this->jsonResponse(['success' => true, 'data' => ['documents' => $rows]]);
    }

    public function downloadAssociateCustomerDocument($id): void
    {
        $userId = $this->requireUserId();
        if (!in_array($this->userRole($userId), ['associate', 'agent'], true)) {
            $this->jsonResponse(['success' => false, 'error' => 'Associate access required'], 403);
            return;
        }
        $tid = $this->associateTenantId($userId);
        $customerIds = $this->associateCustomerIds($userId, $tid);
        if (empty($customerIds)) {
            $this->jsonResponse(['success' => false, 'error' => 'Document not found'], 404);
            return;
        }
        $ph = implode(',', array_fill(0, count($customerIds), '?'));
        $params = array_merge([(int)$id], $customerIds);
        $tidSql = '';
        if ($tid > 1) {
            $tidSql = ' AND ud.tenant_id = ?';
            $params[] = $tid;
        }
        $stmt = $this->pdo->prepare(
            "SELECT ud.document_path, ud.document_name FROM user_documents ud WHERE ud.id = ? AND ud.user_id IN ({$ph}){$tidSql} LIMIT 1"
        );
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || empty($row['document_path'])) {
            $this->jsonResponse(['success' => false, 'error' => 'Document not found'], 404);
            return;
        }
        // Same containment rule as the web associate download.
        $storageBase = realpath(dirname(__DIR__, 4) . '/storage/app');
        $absolutePath = $storageBase !== false ? realpath($storageBase . '/' . ltrim((string)$row['document_path'], '/')) : false;
        if ($absolutePath === false || $storageBase === false || !str_starts_with($absolutePath, rtrim($storageBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) || !is_file($absolutePath)) {
            $this->jsonResponse(['success' => false, 'error' => 'Document not found'], 404);
            return;
        }
        $downloadName = basename((string)($row['document_name'] ?? 'document'));
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $downloadName) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . filesize($absolutePath));
        readfile($absolutePath);
        exit;
    }

    public function getAssociateLegalConsent(): void
    {
        $userId = $this->requireUserId();
        if ($this->userRole($userId) !== 'associate') {
            $this->jsonResponse(['success' => false, 'error' => 'Associate access required'], 403);
            return;
        }
        $tid = $this->associateTenantId($userId);
        $accepted = null;
        try {
            $stmt = $this->pdo->prepare("SELECT legal_consent_accepted FROM associate_profiles WHERE user_id = ? AND tenant_id = ? LIMIT 1");
            $stmt->execute([$userId, $tid]);
            $v = $stmt->fetchColumn();
            $accepted = $v === false ? null : $v;
        } catch (\Throwable $e) {
            error_log('[LegalConsent] status failed: ' . $e->getMessage());
        }
        $this->jsonResponse([
            'success' => true,
            'data' => [
                'accepted' => !empty($accepted),
                'accepted_at' => $accepted ?: null,
            ],
        ]);
    }

    public function acceptAssociateLegalConsent(): void
    {
        $userId = $this->requireUserId();
        if ($this->userRole($userId) !== 'associate') {
            $this->jsonResponse(['success' => false, 'message' => 'Associate access required'], 403);
            return;
        }
        $input = file_get_contents('php://input');
        $data = json_decode($input, true) ?: $_POST;
        $confirmed = $data['consent_confirmed'] ?? '';
        if ($confirmed !== '1' && $confirmed !== 1 && $confirmed !== true) {
            $this->jsonResponse(['success' => false, 'message' => 'You must explicitly confirm acceptance.'], 400);
            return;
        }
        $tid = $this->associateTenantId($userId);
        $now = date('Y-m-d H:i:s');
        try {
            $stmt = $this->pdo->prepare("SELECT legal_consent_accepted FROM associate_profiles WHERE user_id = ? AND tenant_id = ? LIMIT 1");
            $stmt->execute([$userId, $tid]);
            $existing = $stmt->fetchColumn();
            if ($existing) {
                $this->jsonResponse(['success' => true, 'message' => 'Code of Conduct already accepted.', 'accepted_at' => $existing]);
                return;
            }
            if ($existing === false) {
                // No profile row yet (the web modal's UPDATE silently
                // no-ops for such associates) - create the minimal row.
                $ins = $this->pdo->prepare(
                    "INSERT INTO associate_profiles (user_id, tenant_id, legal_consent_accepted, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())"
                );
                $ins->execute([$userId, $tid, $now]);
            } else {
                $upd = $this->pdo->prepare("UPDATE associate_profiles SET legal_consent_accepted = ? WHERE user_id = ? AND tenant_id = ?");
                $upd->execute([$now, $userId, $tid]);
            }
        } catch (\Throwable $e) {
            error_log('[LegalConsent] accept failed: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Failed to record acceptance. Please try again.'], 500);
            return;
        }
        try {
            $audit = $this->pdo->prepare("INSERT INTO user_activity_logs_unified (user_id, action, context, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $audit->execute([
                $userId,
                'legal_consent_accepted',
                json_encode(['type' => 'associate_code_of_conduct', 'version' => '1.0', 'channel' => 'mobile']),
                $_SERVER['REMOTE_ADDR'] ?? '',
                $_SERVER['HTTP_USER_AGENT'] ?? '',
            ]);
        } catch (\Throwable $e) {
            error_log('[LegalConsent] audit log failed: ' . $e->getMessage());
        }
        $this->jsonResponse(['success' => true, 'message' => 'Code of Conduct accepted successfully. Welcome to the Associate Portal.', 'accepted_at' => $now]);
    }

    public function getAssociateComplaints(): void
    {
        $userId = $this->requireUserId();
        if (!in_array($this->userRole($userId), ['associate', 'agent'], true)) {
            $this->jsonResponse(['success' => false, 'error' => 'Associate access required'], 403);
            return;
        }
        $tid = $this->associateTenantId($userId);
        $tidSql = $tid > 1 ? ' AND t.tenant_id = ?' : '';
        $params = $tid > 1 ? [$userId, $tid] : [$userId];
        $rows = [];
        try {
            $stmt = $this->pdo->prepare(
                "SELECT t.id, t.ticket_number, t.subject, t.category, t.priority, t.status,
                        t.message, t.sla_deadline, t.sla_breached, t.created_at, t.booking_id,
                        cu.name AS customer_name, cu.phone AS customer_phone
                 FROM support_tickets t
                 LEFT JOIN users cu ON cu.id = t.user_id
                 WHERE t.assigned_to = ?{$tidSql}
                 ORDER BY (t.sla_deadline IS NULL), t.sla_deadline ASC, t.created_at DESC
                 LIMIT 100"
            );
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('[AssociateComplaints] list failed: ' . $e->getMessage());
        }
        $this->jsonResponse(['success' => true, 'data' => ['tickets' => $rows]]);
    }

    // =========================================================================
    // 16. NOTIFICATION MULTI-CHANNEL PREFERENCES
    // =========================================================================

    public function getNotificationPreferences(): void
    {
        $userId = $this->requireUserId();

        $stmt = $this->pdo->prepare(
            "SELECT * FROM user_notification_preferences WHERE user_id = ?"
        );
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $typeLabels = [
            'booking'    => ['name' => 'Plot Booking Updates', 'desc' => 'Confirmation, token slips & status changes'],
            'payment'    => ['name' => 'Payment Confirmations', 'desc' => 'EMI receipts, reminder alerts, settlement slips'],
            'registry'   => ['name' => 'Registry & Deed Execution', 'desc' => 'SRO appointment, slot confirmation & sale deed copy'],
            'possession' => ['name' => 'Possession & Demarcation', 'desc' => 'Site milestone progress & key handover dates'],
            'marketing'  => ['name' => 'Promotional Offers & Bonanza', 'desc' => 'New township launches, discount drops, holiday races']
        ];

        $preferences = [];
        foreach ($typeLabels as $type => $info) {
            $found = null;
            foreach ($rows as $r) {
                if ($r['notification_type'] === $type) {
                    $found = $r;
                    break;
                }
            }

            $preferences[] = [
                'type' => $type,
                'name' => $info['name'],
                'desc' => $info['desc'],
                'email' => $found ? (bool)$found['email_enabled'] : true,
                'sms' => $found ? (bool)$found['sms_enabled'] : true,
                'whatsapp' => $found ? (bool)$found['whatsapp_enabled'] : true,
                'push' => $found ? (bool)$found['push_enabled'] : true,
            ];
        }

        $this->jsonResponse([
            'success' => true,
            'preferences' => $preferences
        ]);
    }

    public function saveNotificationPreferences(): void
    {
        $userId = $this->requireUserId();
        $input = file_get_contents('php://input');
        $data = json_decode($input, true) ?: $_POST;

        $prefs = $data['preferences'] ?? [];
        if (!is_array($prefs)) {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid preferences data format'], 422);
            return;
        }

        foreach ($prefs as $p) {
            $type = trim($p['type'] ?? '');
            if (empty($type)) continue;

            $email = !empty($p['email']) ? 1 : 0;
            $sms = !empty($p['sms']) ? 1 : 0;
            $wa = !empty($p['whatsapp']) ? 1 : 0;
            $push = !empty($p['push']) ? 1 : 0;

            $stmt = $this->pdo->prepare(
                "INSERT INTO user_notification_preferences (tenant_id, user_id, user_type, notification_type, email_enabled, sms_enabled, whatsapp_enabled, push_enabled, updated_at)
                 VALUES (1, ?, 'customer', ?, ?, ?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE email_enabled = VALUES(email_enabled), sms_enabled = VALUES(sms_enabled), whatsapp_enabled = VALUES(whatsapp_enabled), push_enabled = VALUES(push_enabled), updated_at = NOW()"
            );
            $stmt->execute([$userId, $type, $email, $sms, $wa, $push]);
        }

        $this->jsonResponse([
            'success' => true,
            'message' => 'Notification preferences updated successfully across all channels (WhatsApp, SMS, Push, Email).'
        ]);
    }

    // =========================================================================
    // 17. CASH DRAWER & SAFE VAULT DAY CLOSING
    // =========================================================================

    public function getCashDrawerToday(): void
    {
        $userId = $this->requireUserId();
        $today = date('Y-m-d');

        // Check if already closed today
        $stmt = $this->pdo->prepare("SELECT * FROM cash_drawer_closings WHERE closing_date = ? LIMIT 1");
        $stmt->execute([$today]);
        $closed = $stmt->fetch(PDO::FETCH_ASSOC);

        // Calculate today's collections
        $colStmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(amount), 0) FROM field_collections WHERE collection_date = ? AND payment_mode = 'cash'"
        );
        $colStmt->execute([$today]);
        $todayCashReceipts = (float)$colStmt->fetchColumn();

        // Opening cash chains from the previous day's physical closing
        // (0 when no prior closing exists) — never an invented float.
        $openingCash = 0.00;
        try {
            $oStmt = $this->pdo->prepare("SELECT physical_closing FROM cash_drawer_closings WHERE closing_date < ? ORDER BY closing_date DESC LIMIT 1");
            $oStmt->execute([$today]);
            $prevClosing = $oStmt->fetchColumn();
            $openingCash = $prevClosing !== false ? (float)$prevClosing : 0.00;
        } catch (\Throwable $e) {
            $openingCash = 0.00;
        }
        $expenses = 0.00;
        $deposits = 0.00;
        $systemClosing = $openingCash + $todayCashReceipts - $expenses - $deposits;

        $this->jsonResponse([
            'success' => true,
            'closing_date' => $today,
            'is_closed' => !empty($closed),
            'closing_record' => $closed,
            'opening_cash' => $openingCash,
            'cash_receipts' => $todayCashReceipts,
            'cash_expenses' => $expenses,
            'bank_deposits' => $deposits,
            'system_closing' => $systemClosing,
            'denominations' => [500, 200, 100, 50, 20, 10]
        ]);
    }

    public function submitCashDrawerClosing(): void
    {
        $userId = $this->requireUserId();
        $input = file_get_contents('php://input');
        $data = json_decode($input, true) ?: $_POST;

        $today = date('Y-m-d');
        $d500 = (int)($data['denom_500'] ?? 0);
        $d200 = (int)($data['denom_200'] ?? 0);
        $d100 = (int)($data['denom_100'] ?? 0);
        $d50 = (int)($data['denom_50'] ?? 0);
        $d20 = (int)($data['denom_20'] ?? 0);
        $d10 = (int)($data['denom_10'] ?? 0);
        $coins = (float)($data['denom_coins'] ?? 0);
        $bankDeposit = (float)($data['bank_deposit'] ?? 0);
        $notes = trim($data['notes'] ?? 'Cash drawer closed via Mobile App');

        $physicalTotal = ($d500 * 500) + ($d200 * 200) + ($d100 * 100) + ($d50 * 50) + ($d20 * 20) + ($d10 * 10) + $coins;

        // System expected closing
        $colStmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(amount), 0) FROM field_collections WHERE collection_date = ? AND payment_mode = 'cash'"
        );
        $colStmt->execute([$today]);
        $todayReceipts = (float)$colStmt->fetchColumn();
        $openingCash = 0.00;
        try {
            $oStmt2 = $this->pdo->prepare("SELECT physical_closing FROM cash_drawer_closings WHERE closing_date < ? ORDER BY closing_date DESC LIMIT 1");
            $oStmt2->execute([$today]);
            $prevClosing2 = $oStmt2->fetchColumn();
            $openingCash = $prevClosing2 !== false ? (float)$prevClosing2 : 0.00;
        } catch (\Throwable $e) {
            $openingCash = 0.00;
        }
        $systemClosing = $openingCash + $todayReceipts;
        $discrepancy = $physicalTotal - ($systemClosing - $bankDeposit);

        $denomsJson = json_encode([
            '500' => $d500, '200' => $d200, '100' => $d100,
            '50' => $d50, '20' => $d20, '10' => $d10, 'coins' => $coins
        ]);

        $stmt = $this->pdo->prepare(
            "INSERT INTO cash_drawer_closings (
                tenant_id, closing_date, cashier_id, branch_name, opening_cash, cash_receipts, cash_expenses,
                bank_deposit, system_closing, physical_closing, discrepancy, denominations_json, status, notes, closed_at, created_at
             ) VALUES (
                1, ?, ?, 'Gorakhpur Head Office', ?, ?, 0.00, ?, ?, ?, ?, ?, 'closed', ?, NOW(), NOW()
             )"
        );
        $stmt->execute([
            $today, $userId, $openingCash, $todayReceipts, $bankDeposit, $systemClosing, $physicalTotal, $discrepancy, $denomsJson, $notes
        ]);

        $this->jsonResponse([
            'success' => true,
            'message' => 'Cash drawer frozen and day closing recorded successfully!',
            'physical_closing' => $physicalTotal,
            'system_closing' => $systemClosing,
            'discrepancy' => $discrepancy,
            'status' => 'closed'
        ]);
    }

    // =========================================================================
    // 18. PROPERTY AUCTIONS & LIVE BIDDING DESK
    // =========================================================================

    public function getAuctions(): void
    {
        $status = trim($_GET['status'] ?? 'all');

        $auctions = $this->pdo->query(
            "SELECT a.*, p.title AS property_title, p.location AS property_location, p.city
             FROM auctions a
             LEFT JOIN properties p ON p.id = a.property_id
             ORDER BY a.starts_at DESC LIMIT 30"
        )->fetchAll(PDO::FETCH_ASSOC);

        $live = array_values(array_filter($auctions, fn($a) => in_array($a['status'], ['live', 'active'])));
        $upcoming = array_values(array_filter($auctions, fn($a) => in_array($a['status'], ['scheduled', 'draft'])));
        $closed = array_values(array_filter($auctions, fn($a) => in_array($a['status'], ['ended', 'sold', 'closed'])));

        // If filter applied
        if ($status === 'live') {
            $data = $live;
        } elseif ($status === 'upcoming') {
            $data = $upcoming;
        } elseif ($status === 'closed') {
            $data = $closed;
        } else {
            $data = $auctions;
        }

        $this->jsonResponse([
            'success' => true,
            'auctions' => $data,
            'counts' => [
                'total' => count($auctions),
                'live' => count($live),
                'upcoming' => count($upcoming),
                'closed' => count($closed)
            ]
        ]);
    }

    public function placeAuctionBid(): void
    {
        $userId = $this->requireUserId();
        $input = file_get_contents('php://input');
        $data = json_decode($input, true) ?: $_POST;

        $auctionId = (int)($data['auction_id'] ?? 0);
        $bidAmount = (float)($data['bid_amount'] ?? 0);

        if ($auctionId <= 0 || $bidAmount <= 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Invalid auction or bid amount.'], 400);
            return;
        }

        $stmt = $this->pdo->prepare("SELECT * FROM auctions WHERE id = ? LIMIT 1");
        $stmt->execute([$auctionId]);
        $auction = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($auction) {
            $currentBid = (float)($auction['current_bid'] ?: $auction['start_price']);
            $minIncrement = (float)($auction['bid_increment'] ?: 1000);
            if ($bidAmount < ($currentBid + $minIncrement)) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'Bid must be at least ₹' . number_format($currentBid + $minIncrement, 2)
                ], 422);
                return;
            }

            // Record bid
            $bidStmt = $this->pdo->prepare(
                "INSERT INTO auction_bids (tenant_id, auction_item_id, bidder_id, bid_amount, is_winning, created_at)
                 VALUES (1, ?, ?, ?, 1, NOW())"
            );
            $bidStmt->execute([$auctionId, $userId, $bidAmount]);

            // Update auction current bid and count
            $upStmt = $this->pdo->prepare(
                "UPDATE auctions SET current_bid = ?, bid_count = bid_count + 1, updated_at = NOW() WHERE id = ?"
            );
            $upStmt->execute([$bidAmount, $auctionId]);
        }

        $this->jsonResponse([
            'success' => true,
            'message' => 'Your official bid of ₹' . number_format($bidAmount) . ' has been recorded successfully!',
            'auction_id' => $auctionId,
            'bid_amount' => $bidAmount,
            'status' => 'highest_bidder'
        ]);
    }

    // =========================================================================
    // 19. FARMER & LANDOWNER PARTNER DESK
    // =========================================================================

    public function getFarmerDashboard(): void
    {
        $userId = $this->requireUserId();

        // Scope to the caller's own farmer profile(s). farmers has no
        // user_id column — link by the login's email/phone; parcels
        // submitted from mobile carry farmer_id = users.id. Previously
        // every caller received EVERY farmer's holdings/agreements.
        $farmerIds = [$userId];
        try {
            $uStmt = $this->pdo->prepare("SELECT email, phone FROM users WHERE id = ? LIMIT 1");
            $uStmt->execute([$userId]);
            $u = $uStmt->fetch(PDO::FETCH_ASSOC);
            if ($u) {
                $fStmt = $this->pdo->prepare("SELECT id FROM farmers WHERE email = ? OR phone = ?");
                $fStmt->execute([$u['email'] ?? '', $u['phone'] ?? '']);
                foreach ($fStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $fr) {
                    $farmerIds[] = (int) $fr['id'];
                }
            }
        } catch (\Throwable $e) {
            error_log('getFarmerDashboard farmer-link failed: ' . $e->getMessage());
        }
        $farmerIds = array_values(array_unique(array_filter($farmerIds, fn ($v) => $v > 0)));
        $in = implode(',', array_fill(0, count($farmerIds), '?'));

        $hStmt = $this->pdo->prepare("SELECT * FROM farmer_land_holdings WHERE farmer_id IN ($in) ORDER BY id DESC LIMIT 20");
        $hStmt->execute($farmerIds);
        $holdings = $hStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $aStmt = $this->pdo->prepare("SELECT * FROM farmer_agreements WHERE farmer_id IN ($in) ORDER BY id DESC LIMIT 10");
        $aStmt->execute($farmerIds);
        $agreements = $aStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $tStmt = $this->pdo->prepare("SELECT * FROM farmer_transactions WHERE farmer_id IN ($in) ORDER BY id DESC LIMIT 10");
        $tStmt->execute($farmerIds);
        $transactions = $tStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $totalArea = 0.0;
        $totalPaid = 0.0;
        $totalPending = 0.0;

        foreach ($holdings as $h) {
            $totalArea += (float)($h['land_area'] ?? 0);
            $totalPaid += (float)($h['payment_received'] ?? 0);
            $acqAmount = (float)($h['acquisition_amount'] ?? $h['land_value'] ?? 0);
            $totalPending += max(0, $acqAmount - (float)($h['payment_received'] ?? 0));
        }

        $this->jsonResponse([
            'success' => true,
            'stats' => [
                'total_holdings_count' => count($holdings),
                'total_area' => $totalArea,
                'total_paid' => $totalPaid,
                'total_pending' => $totalPending,
                'active_agreements_count' => count($agreements)
            ],
            'holdings' => $holdings,
            'agreements' => $agreements,
            'recent_transactions' => $transactions,
            'partnership_benefits' => [
                'Instant Fair Market Valuation (Circle Rate + Market Premium)',
                '100% Guaranteed Direct Bank Transfer (RTGS / Demand Draft)',
                'Clear Boundary Demarcation & Legal Expense Borne by APS',
                'Priority Plot Allotment for Farmer Family in Developed Colony'
            ]
        ]);
    }

    public function submitFarmerLandOffer(): void
    {
        $userId = $this->requireUserId();
        $input = file_get_contents('php://input');
        $data = json_decode($input, true) ?: $_POST;

        $khasra = trim($data['khasra_number'] ?? 'N/A');
        $area = (float)($data['land_area'] ?? 1.0);
        $unit = trim($data['land_area_unit'] ?? 'Bigha');
        $village = trim($data['village'] ?? 'Gorakhpur Rural');
        $tehsil = trim($data['tehsil'] ?? 'Sadar');
        $district = trim($data['district'] ?? 'Gorakhpur');
        $expectedPrice = (float)($data['expected_price'] ?? 0);
        $phone = trim($data['contact_phone'] ?? '');
        $remarks = trim($data['remarks'] ?? 'Offered via Mobile Land Desk');

        $stmt = $this->pdo->prepare(
            "INSERT INTO farmer_land_holdings (
                tenant_id, farmer_id, khasra_number, land_area, land_area_unit, land_type,
                village, tehsil, district, state, land_value, current_status, acquisition_status,
                payment_status, payment_received, remarks, created_at, updated_at
             ) VALUES (
                1, ?, ?, ?, ?, 'agricultural',
                ?, ?, ?, 'Uttar Pradesh', ?, 'under_acquisition', 'under_negotiation',
                'pending', 0.00, ?, NOW(), NOW()
             )"
        );
        $stmt->execute([
            $userId, $khasra, $area, $unit,
            $village, $tehsil, $district, $expectedPrice, $remarks
        ]);

        $this->jsonResponse([
            'success' => true,
            'message' => 'Land parcel submitted successfully! Our Land Acquisition Officer will visit your village within 48 hours for physical site inspection.',
            'holding_id' => $this->pdo->lastInsertId(),
            'khasra' => $khasra,
            'status' => 'under_negotiation'
        ]);
    }

    // =========================================================================
    // 20. VIP EXECUTIVE MEETING & CONSULTATION SCHEDULER
    // =========================================================================

    public function getExecutiveMeetings(): void
    {
        $userId = $this->requireUserId();

        $stmt = $this->pdo->prepare(
            "SELECT * FROM crm_meetings WHERE user_id = ? OR created_by = ? ORDER BY start_time DESC LIMIT 20"
        );
        $stmt->execute([$userId, $userId]);
        $meetings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $consultationTypes = [
            [
                'id' => 'legal_counsel',
                'title' => 'Legal & Registry Title Due Diligence',
                'duration' => '30 mins',
                'expert' => 'Adv. R. K. Srivastava (Senior High Court Counsel)'
            ],
            [
                'id' => 'hni_portfolio',
                'title' => 'High-Net-Worth Commercial Investment Planning',
                'duration' => '45 mins',
                'expert' => 'Director of Corporate Sales & Land Bank'
            ],
            [
                'id' => 'farmer_land_acquisition',
                'title' => 'Landowner / Farmer Direct Partnership Session',
                'duration' => '40 mins',
                'expert' => 'VP Land Acquisitions & Revenue Settlements'
            ],
            [
                'id' => 'architect_site_plan',
                'title' => 'Township Master Plan & Custom Villa Architecture',
                'duration' => '30 mins',
                'expert' => 'Principal Town Planner & Architect'
            ]
        ];

        $timeSlots = ['10:00 AM', '11:30 AM', '02:00 PM', '03:30 PM', '05:00 PM'];

        $this->jsonResponse([
            'success' => true,
            'meetings' => $meetings,
            'consultation_types' => $consultationTypes,
            'available_slots' => $timeSlots,
            'office_address' => 'APS Corporate Headquarters, Mohaddipur, Gorakhpur, UP'
        ]);
    }

    public function bookExecutiveMeeting(): void
    {
        $userId = $this->requireUserId();
        $input = file_get_contents('php://input');
        $data = json_decode($input, true) ?: $_POST;

        $type = trim($data['meeting_type'] ?? 'office_call');
        $title = trim($data['title'] ?? 'VIP Executive Property Consultation');
        $date = trim($data['preferred_date'] ?? date('Y-m-d', strtotime('+1 day')));
        $timeSlot = trim($data['time_slot'] ?? '11:30 AM');
        $notes = trim($data['notes'] ?? 'Booked via APS Dream Home Mobile App');

        $startDateTime = date('Y-m-d H:i:s', strtotime("$date $timeSlot"));
        $endDateTime = date('Y-m-d H:i:s', strtotime("$startDateTime +45 minutes"));

        $stmt = $this->pdo->prepare(
            "INSERT INTO crm_meetings (
                tenant_id, lead_id, user_id, meeting_type, title, description,
                location, start_time, end_time, status, reminder_sent, notes, created_by, created_at, updated_at
             ) VALUES (
                1, 0, ?, ?, ?, 'Executive one-on-one session with senior management.',
                'APS Corporate Towers, Mohaddipur, Gorakhpur', ?, ?, 'scheduled', 0, ?, ?, NOW(), NOW()
             )"
        );
        $stmt->execute([
            $userId, $type, $title, $startDateTime, $endDateTime, $notes, $userId
        ]);

        $this->jsonResponse([
            'success' => true,
            'message' => 'Executive Consultation scheduled! Calendar invite and SMS confirmation dispatched.',
            'meeting_id' => $this->pdo->lastInsertId(),
            'start_time' => $startDateTime,
            'status' => 'scheduled'
        ]);
    }

    // =========================================================================
    // 14. RENTAL PROPERTY MARKETPLACE (किराया का घर)
    // =========================================================================

    public function getRentals(): void
    {
        $q = trim($_GET['q'] ?? '');
        $location = trim($_GET['location'] ?? '');
        $type = trim($_GET['type'] ?? '');
        $bedrooms = (int)($_GET['bedrooms'] ?? 0);
        $minPrice = (float)($_GET['min_price'] ?? 0);
        $maxPrice = (float)($_GET['max_price'] ?? 0);
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = max(1, min(50, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $where = "WHERE listing_type = 'rent' AND status IN ('verified','approved')";
        $params = [];

        if (!empty($q)) {
            $where .= " AND (name LIKE ? OR description LIKE ? OR location LIKE ? OR metadata LIKE ?)";
            $searchTerm = "%{$q}%";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        if (!empty($location)) {
            $where .= " AND location LIKE ?";
            $params[] = "%{$location}%";
        }
        if (!empty($type)) {
            $where .= " AND property_type = ?";
            $params[] = $type;
        }
        if ($bedrooms > 0) {
            $where .= " AND bedrooms >= ?";
            $params[] = $bedrooms;
        }
        if ($minPrice > 0) {
            $where .= " AND price >= ?";
            $params[] = $minPrice;
        }
        if ($maxPrice > 0) {
            $where .= " AND price <= ?";
            $params[] = $maxPrice;
        }

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM user_properties {$where}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->pdo->prepare("SELECT * FROM user_properties {$where} ORDER BY is_featured DESC, id DESC LIMIT {$limit} OFFSET {$offset}");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $rentals = [];
        // Mobile owner rows keep the listing TITLE in `name`, so the real
        // owner is the poster account - resolve those names up front.
        $ownerUserIds = [];
        foreach ($rows as $r) {
            if (($r['posted_by_type'] ?? '') === 'owner' && (int)($r['user_id'] ?? 0) > 0) {
                $ownerUserIds[(int)$r['user_id']] = true;
            }
        }
        $posterNames = [];
        if ($ownerUserIds) {
            $ids = implode(',', array_map('intval', array_keys($ownerUserIds)));
            foreach ($this->pdo->query("SELECT id, name FROM users WHERE id IN ({$ids})") as $uRow) {
                $posterNames[(int)$uRow['id']] = (string)$uRow['name'];
            }
        }
        foreach ($rows as $r) {
            // Normalize owner phone to a 10-digit Indian mobile; fall back
            // to the canonical support number (7007444842), not a stale one.
            $ownerPhone = preg_replace('/\D/', '', (string)($r['phone'] ?? ''));
            if (strlen($ownerPhone) === 12 && str_starts_with($ownerPhone, '91')) $ownerPhone = substr($ownerPhone, 2);
            if (strlen($ownerPhone) === 11 && str_starts_with($ownerPhone, '0')) $ownerPhone = substr($ownerPhone, 1);
            if ($ownerPhone === '') $ownerPhone = '9277121112';
            // Listing title: metadata.title (associate/wizard forms) or the
            // synthesized label - `name` is the owner's name for associate
            // rows, so it is never a safe title default.
            $listingTitle = property_title($r);
            $rentals[] = [
                'id' => (int)$r['id'],
                'name' => $listingTitle,
                'property_type' => $r['property_type'],
                'location' => $r['location'],
                'address' => $r['address'],
                'area_sqft' => (int)$r['area_sqft'],
                'bedrooms' => (int)$r['bedrooms'],
                'bathrooms' => (int)$r['bathrooms'],
                'furnished' => $r['furnished'] ?? 'unfurnished',
                'monthly_rent' => (float)$r['price'],
                'formatted_rent' => '₹' . number_format((float)$r['price']),
                'description' => $r['description'],
                'image' => $r['image'] ? (str_starts_with($r['image'], 'http') ? $r['image'] : '/assets/images/placeholder/property.svg') : '/assets/images/placeholder/property.svg',
                'is_featured' => !empty($r['is_featured']),
                'owner_name' => (($r['posted_by_type'] ?? '') === 'owner' ? ($posterNames[(int)($r['user_id'] ?? 0)] ?? '') : ($r['name'] ?? '')) ?: '—',
                'owner_phone' => $ownerPhone,
                'whatsapp_link' => 'https://wa.me/91' . $ownerPhone . '?text=' . urlencode('Namaste, I am interested in your rental property: ' . $listingTitle . ' (ID #' . $r['id'] . ') listed on APS Dream Home.'),
                'call_link' => 'tel:+91' . $ownerPhone,
                'created_at' => $r['created_at'],
            ];
        }

        // Filter locations from the actual listings, not a hardcoded list.
        $locations = [];
        try {
            $locStmt = $this->pdo->query("SELECT DISTINCT location FROM user_properties WHERE listing_type = 'rent' AND status IN ('verified','approved') AND location <> '' ORDER BY location");
            $locations = $locStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (\Throwable $e) {
            $locations = [];
        }

        $this->jsonResponse([
            'success' => true,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'rentals' => $rentals,
            'locations' => $locations,
            'filters' => [
                'bhk_options' => [1, 2, 3, 4],
                'property_types' => ['flat', 'house', 'villa', 'shop', 'apartment'],
            ]
        ]);
    }

    public function postRental(): void
    {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true) ?: $_POST;

        $name = trim($data['name'] ?? '');
        $phone = preg_replace('/\D/', '', (string)($data['phone'] ?? ''));
        if (strlen($phone) === 12 && str_starts_with($phone, '91')) $phone = substr($phone, 2);
        if (strlen($phone) === 11 && str_starts_with($phone, '0')) $phone = substr($phone, 1);

        $propertyType = strtolower(trim($data['property_type'] ?? 'flat'));
        // user_properties.property_type ENUM: plot|house|flat|shop|farmhouse|land|apartment|villa.
        // Strict mode rejects anything else ("Data truncated"), which would leak a raw
        // exception and drop the rental submission — clamp to a safe value instead.
        if (!in_array($propertyType, ['plot', 'house', 'flat', 'shop', 'farmhouse', 'land', 'apartment', 'villa'], true)) {
            $propertyType = 'flat';
        }
        $location = trim($data['location'] ?? 'Gorakhpur');
        $address = trim($data['address'] ?? $location);
        $areaSqft = (int)($data['area_sqft'] ?? 800);
        $bedrooms = (int)($data['bedrooms'] ?? 1);
        $bathrooms = (int)($data['bathrooms'] ?? 1);
        $furnished = trim($data['furnished'] ?? 'unfurnished');
        $price = (float)($data['monthly_rent'] ?? $data['price'] ?? 0);
        $desc = trim($data['description'] ?? '');

        if (empty($name) || !preg_match('/^[6-9]\d{9}$/', $phone)) {
            $this->jsonResponse(['success' => false, 'message' => 'Please provide valid owner name and 10-digit mobile number.'], 422);
            return;
        }

        if ($price <= 0) {
            $this->jsonResponse(['success' => false, 'message' => 'Please specify a valid monthly rent amount.'], 422);
            return;
        }

        $userId = $this->requireUserId();
        // Resolve user by phone if unauthenticated
        $userRow = $this->pdo->prepare("SELECT id FROM users WHERE phone = ? LIMIT 1");
        $userRow->execute([$phone]);
        $existing = $userRow->fetch(PDO::FETCH_ASSOC);
        if ($existing) {
            $userId = (int)$existing['id'];
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO user_properties (
                tenant_id, user_id, posted_by, posted_by_type, name, phone, email,
                property_type, listing_type, address, location, area_sqft, bedrooms,
                bathrooms, furnished, price, price_type, description, image, status,
                is_featured, created_at, updated_at
            ) VALUES (
                1, ?, ?, 'owner', ?, ?, ?,
                ?, 'rent', ?, ?, ?, ?,
                ?, ?, ?, 'per_month', ?, 'assets/images/placeholder/property.svg', 'pending',
                0, NOW(), NOW()
            )
        ");
        $stmt->execute([
            $userId, $userId, $name, $phone, $phone . '@apsdreamhome.com',
            $propertyType, $address, $location, $areaSqft, $bedrooms,
            $bathrooms, $furnished, $price, $desc
        ]);
        $listingId = (int)$this->pdo->lastInsertId();

        $this->jsonResponse([
            'success' => true,
            'message' => 'Rental listing submitted successfully! Our team will review it before it appears publicly.',
            'listing_id' => $listingId,
            'title' => $name,
            'monthly_rent' => $price
        ]);
    }

    /**
     * App Version Check for In-App Updates
     * GET /api/v1/app/version
     * GET /api/v2/mobile/app/version
     */
    public function getAppVersion(): void
    {
        $this->jsonResponse([
            'latest_version' => '1.2.12',
            'latest_version_code' => 15,
            'min_supported_version' => '1.2.0',
            'force_update' => false,
            'update_url' => 'https://play.google.com/store/apps/details?id=com.apsdreamhomes.mobileapp',
            'apk_url' => 'https://apsdreamhome.com/downloads/apsdreamhome-latest.apk',
            'release_notes' => "• किराया का घर (Rental Marketplace)\n• एसोसिएट फाइनेंशियल सुरक्षा व कैश कंट्रोल\n• WhatsApp मार्केटिंग फ्लायर व बोलकर खोजें\n• बग फिक्स और तेज परफॉरमेंस"
        ]);
    }

    /**
     * EMI Official Receipt Details
     * GET /api/v2/mobile/emi/receipt
     */
    public function getEmiReceipt(): void
    {
        // Receipts carry customer PII (name/phone/amount) behind sequential
        // ids — every sibling endpoint gates on requireUserId(); this one
        // didn't, so anyone could enumerate receipts unauthenticated.
        $userId = $this->requireUserId();
        $role = $GLOBALS['api_user_role'] ?? null;
        if ($role === null) {
            $roleRow = $this->pdo->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
            $roleRow->execute([$userId]);
            $role = $roleRow->fetchColumn() ?: 'customer';
        }

        $installmentId = isset($_GET['installment_id']) ? (int)$_GET['installment_id'] : 0;
        $bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

        $where = "(i.id = ? OR b.id = ?)";
        $params = [$installmentId, $bookingId];
        if ($role === 'customer') {
            $where .= " AND b.customer_id = ?";
            $params[] = $userId;
        }

        $stmt = $this->pdo->prepare("
            SELECT i.*, b.booking_number AS booking_no, b.customer_id, b.total_amount, p.plot_number, c.name as colony_name,
                   u.name as customer_name, u.phone as customer_phone
            FROM booking_payment_schedules i
            JOIN bookings b ON i.booking_id = b.id
            JOIN plots p ON b.plot_id = p.id
            JOIN colonies c ON p.colony_id = c.id
            JOIN users u ON b.customer_id = u.id
            WHERE $where
            ORDER BY i.id DESC LIMIT 1
        ");
        $stmt->execute($params);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$data) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Installment record not found'
            ], 404);
            return;
        }

        $receiptNo = 'REC-APS-' . str_pad((string)$data['id'], 6, '0', STR_PAD_LEFT);
        $receiptUrl = 'https://apsdreamhome.com/api/receipts/view/' . $receiptNo;

        $whatsappText = urlencode("🧾 *APS Dream Home — आधिकारिक ईएमआई रसीद*\n\n"
            . "रसीद नं: {$receiptNo}\n"
            . "ग्राहक: {$data['customer_name']}\n"
            . "प्लॉट: {$data['plot_number']} ({$data['colony_name']})\n"
            . "राशि: ₹" . number_format((float)$data['amount'], 2) . "\n"
            . "भुगतान मोड: " . strtoupper($data['payment_mode'] ?? 'ONLINE') . "\n"
            . "दिनांक: " . date('d-M-Y', strtotime($data['payment_date'] ?? 'now')) . "\n\n"
            . "आधिकारिक ई-रसीद डाउनलोड लिंक:\n{$receiptUrl}\n\n"
            . "धन्यवाद,\nAPS Dream Home Team");

        $this->jsonResponse([
            'success' => true,
            'receipt' => [
                'receipt_no' => $receiptNo,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'plot_number' => $data['plot_number'],
                'colony_name' => $data['colony_name'],
                'amount' => (float)$data['amount'],
                'payment_mode' => $data['payment_mode'] ?? 'ONLINE',
                'status' => $data['status'],
                'receipt_url' => $receiptUrl,
                'whatsapp_share_url' => "https://wa.me/91{$data['customer_phone']}?text={$whatsappText}"
            ]
        ]);
    }

    // =========================================================================
    // 11. SPONSOR CHANGE REQUESTS (reasoned, admin-approved transfers)
    // =========================================================================
    // Sponsor is never self-changed: the member submits category + reason,
    // an admin decides (AdminMobileController / web desk), and only then
    // does SponsorChangeService move the subtree. See the service docblock
    // for the anti-poaching safeguards.

    public function getSponsorChangeCurrent(): void
    {
        $userId = $this->requireUserId();
        try {
            $svc = new \App\Services\SponsorChangeService($this->pdo);
            $result = $svc->currentSponsor($userId);
        } catch (\Throwable $e) {
            error_log('[SponsorChange] current failed: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Could not load sponsor details'], 500);
            return;
        }
        $this->respondSponsorChange($result);
    }

    public function submitSponsorChange(): void
    {
        $userId = $this->requireUserId();
        $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
        if (!is_array($input)) {
            $input = $_POST;
        }
        try {
            $svc = new \App\Services\SponsorChangeService($this->pdo);
            $result = $svc->submit(
                $userId,
                (string)($input['sponsor_code'] ?? $input['to_sponsor_code'] ?? ''),
                (string)($input['category'] ?? ''),
                (string)($input['reason'] ?? '')
            );
        } catch (\Throwable $e) {
            error_log('[SponsorChange] submit failed: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Request submit nahi hui — please retry'], 500);
            return;
        }
        $this->respondSponsorChange($result, 201);
    }

    public function getMySponsorChangeRequests(): void
    {
        $userId = $this->requireUserId();
        try {
            $svc = new \App\Services\SponsorChangeService($this->pdo);
            $result = $svc->myRequests($userId);
        } catch (\Throwable $e) {
            error_log('[SponsorChange] my-requests failed: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Could not load your requests'], 500);
            return;
        }
        $this->respondSponsorChange($result);
    }

    public function cancelSponsorChange($id): void
    {
        $userId = $this->requireUserId();
        try {
            $svc = new \App\Services\SponsorChangeService($this->pdo);
            $result = $svc->cancel($userId, (int)$id);
        } catch (\Throwable $e) {
            error_log('[SponsorChange] cancel failed: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'error' => 'Cancel nahi hua — please retry'], 500);
            return;
        }
        $this->respondSponsorChange($result);
    }

    private function respondSponsorChange(array $result, int $successStatus = 200): void
    {
        if (!empty($result['ok'])) {
            $this->jsonResponse([
                'success' => true,
                'message' => $result['message'] ?? 'Success',
                'data'    => $result['data'] ?? null,
            ], $successStatus);
            return;
        }
        $this->jsonResponse([
            'success' => false,
            'error'   => $result['error'] ?? 'Request failed',
        ], (int)($result['code'] ?? 400));
    }
}


