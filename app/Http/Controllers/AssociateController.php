<?php

namespace App\Http\Controllers;

use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;
use App\Core\Middleware\TenantContext;
use Exception;

/**
 * AssociateController (Facade)
 * Delegates to focused sub-controllers
 */
class AssociateController extends BaseController
{
    use TenantAwareTrait;

    // Sub-controller instances
    private \App\Http\Controllers\Associate\AuthController $authController;
    private \App\Http\Controllers\Associate\DashboardController $dashboardController;
    private \App\Http\Controllers\Associate\PropertyController $propertyController;
    private \App\Http\Controllers\Associate\CrmController $crmController;
    private \App\Http\Controllers\Associate\CommissionController $commissionController;
    private \App\Http\Controllers\Associate\TeamController $teamController;
    private \App\Http\Controllers\Associate\DocumentController $documentController;
    private \App\Http\Controllers\Associate\BookingController $bookingController;
    private \App\Http\Controllers\Associate\SiteVisitController $siteVisitController;
    private \App\Http\Controllers\Associate\ProfileController $profileController;
    private \App\Http\Controllers\Associate\ToolController $toolController;
    private \App\Http\Controllers\Associate\ReferralController $referralController;
    private \App\Http\Controllers\Associate\ColonyController $colonyController;

    public function __construct()
    {
        parent::__construct();

        // Initialize sub-controllers
        $this->authController        = new \App\Http\Controllers\Associate\AuthController();
        $this->dashboardController   = new \App\Http\Controllers\Associate\DashboardController();
        $this->propertyController    = new \App\Http\Controllers\Associate\PropertyController();
        $this->crmController         = new \App\Http\Controllers\Associate\CrmController();
        $this->commissionController  = new \App\Http\Controllers\Associate\CommissionController();
        $this->teamController        = new \App\Http\Controllers\Associate\TeamController();
        $this->documentController    = new \App\Http\Controllers\Associate\DocumentController();
        $this->bookingController     = new \App\Http\Controllers\Associate\BookingController();
        $this->siteVisitController   = new \App\Http\Controllers\Associate\SiteVisitController();
        $this->profileController     = new \App\Http\Controllers\Associate\ProfileController();
        $this->toolController        = new \App\Http\Controllers\Associate\ToolController();
        $this->referralController    = new \App\Http\Controllers\Associate\ReferralController();
        $this->colonyController      = new \App\Http\Controllers\Associate\ColonyController();
    }

    /**
     * Require associate authentication
     */
    private function requireAuth()
    {
        @session_start();
        if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'associate') {
            $_SESSION['error'] = 'Please login as an associate to access this page';
            $this->redirect('/associate/login');
        }
    }

    /* ============================================================
       AUTH (delegates to AuthController)
       ============================================================ */

    public function register()
    {
        return $this->authController->register();
    }

    public function store()
    {
        return $this->authController->store();
    }

    /* ============================================================
       DASHBOARD (delegates to DashboardController)
       ============================================================ */

    public function dashboard()
    {
        return $this->dashboardController->dashboard();
    }

    /* ============================================================
       PROPERTIES (delegates to PropertyController)
       ============================================================ */

    public function addProperty()
    {
        return $this->propertyController->addProperty();
    }

    public function storeAddProperty()
    {
        return $this->propertyController->storeAddProperty();
    }

    public function properties()
    {
        return $this->propertyController->properties();
    }

    public function editProperty($id)
    {
        return $this->propertyController->editProperty($id);
    }

    public function updateProperty($id)
    {
        return $this->propertyController->updateProperty($id);
    }

    public function deleteProperty($id)
    {
        return $this->propertyController->deleteProperty($id);
    }

    public function browse()
    {
        return $this->propertyController->browse();
    }

    public function sold()
    {
        return $this->propertyController->sold();
    }

    public function pending()
    {
        return $this->propertyController->pending();
    }

    public function listProperty()
    {
        // Legacy alias for addProperty
        return $this->propertyController->addProperty();
    }

    public function submitProperty()
    {
        // Legacy alias for storeAddProperty
        return $this->propertyController->storeAddProperty();
    }

    /* ============================================================
       CRM / LEADS (delegates to CrmController)
       ============================================================ */

    public function crmDashboard()
    {
        return $this->crmController->crmDashboard();
    }

    public function leads()
    {
        return $this->crmController->leads();
    }

    public function addLead()
    {
        return $this->crmController->addLead();
    }

    public function storeLead()
    {
        return $this->crmController->storeLead();
    }

    public function leadDetail($id)
    {
        return $this->crmController->leadDetail($id);
    }

    public function updateLeadStatus($id)
    {
        return $this->crmController->updateLeadStatus($id);
    }

    public function addLeadNote($id)
    {
        return $this->crmController->addLeadNote($id);
    }

    public function deleteLead($id)
    {
        return $this->crmController->deleteLead($id);
    }

    public function followups()
    {
        return $this->crmController->followups();
    }

    public function updateFollowup($id)
    {
        return $this->crmController->updateFollowup($id);
    }

    /* ============================================================
       COMMISSIONS (delegates to CommissionController)
       ============================================================ */

    public function commissions()
    {
        return $this->commissionController->commissions();
    }

    public function commissionCalculator()
    {
        return $this->commissionController->commissionCalculator();
    }

    public function rankEligibility()
    {
        return $this->commissionController->rankEligibility();
    }

    /* ============================================================
       TEAM / MLM (delegates to TeamController)
       ============================================================ */

    public function team()
    {
        return $this->teamController->team();
    }

    public function mlmPlan()
    {
        return $this->teamController->mlmPlan();
    }

    /* ============================================================
       DOCUMENTS (delegates to DocumentController)
       ============================================================ */

    public function documents()
    {
        return $this->documentController->documents();
    }

    public function uploadDocument()
    {
        return $this->documentController->uploadDocument();
    }

    /* ============================================================
       BOOKINGS & CUSTOMERS (delegates to BookingController)
       ============================================================ */

    public function myBookings()
    {
        return $this->bookingController->myBookings();
    }

    public function myCustomers()
    {
        return $this->bookingController->myCustomers();
    }

    public function customerDetail($id)
    {
        return $this->bookingController->customerDetail($id);
    }

    public function emiTracker()
    {
        return $this->bookingController->emiTracker();
    }

    public function paymentHistory()
    {
        return $this->bookingController->paymentHistory();
    }

    public function bookingReceipt($id)
    {
        return $this->bookingController->bookingReceipt($id);
    }

    /* ============================================================
       SITE VISITS (delegates to SiteVisitController)
       ============================================================ */

    public function siteVisits()
    {
        return $this->siteVisitController->siteVisits();
    }

    public function schedule()
    {
        return $this->siteVisitController->schedule();
    }

    public function scheduleSiteVisit()
    {
        return $this->siteVisitController->scheduleSiteVisit();
    }

    public function completeSiteVisit($id)
    {
        return $this->siteVisitController->completeSiteVisit($id);
    }

    public function cancelSiteVisit($id)
    {
        return $this->siteVisitController->cancelSiteVisit($id);
    }

    public function rescheduleSiteVisit($id)
    {
        return $this->siteVisitController->rescheduleSiteVisit($id);
    }

    public function calendarData()
    {
        return $this->siteVisitController->calendarData();
    }

    /* ============================================================
       PROFILE & SETTINGS (delegates to ProfileController)
       ============================================================ */

    public function profile()
    {
        return $this->profileController->profile();
    }

    public function settings()
    {
        return $this->profileController->settings();
    }

    /* ============================================================
       TOOLS (delegates to ToolController)
       ============================================================ */

    public function tools()
    {
        return $this->toolController->tools();
    }

    public function emiCalculator()
    {
        return $this->toolController->emiCalculator();
    }

    public function stampDutyCalculator()
    {
        return $this->toolController->stampDutyCalculator();
    }

    public function plotConverter()
    {
        return $this->toolController->plotConverter();
    }

    /* ============================================================
       REFERRAL (delegates to ReferralController)
       ============================================================ */

    public function referral()
    {
        return $this->referralController->referral();
    }

    /* ============================================================
       COLONY MAP (delegates to ColonyController)
       ============================================================ */

    public function colonyMap($id)
    {
        return $this->colonyController->colonyMap($id);
    }

    /* ============================================================
       SUNDAY CONVERSION LEADERBOARD (+ own spot-bonus total)
       ============================================================ */

    public function leaderboard()
    {
        $this->requireAuth();
        $me = (int)$_SESSION['user_id'];
        $board = [];
        $myRank = 0;
        $mySpotBonus = 0.0;
        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();
            // Rank by COMPLETED COMPANY-INVENTORY site visits (last 30 days).
            // Company inventory = colony_id or plot_id present. Marketplace/user-posted
            // property visits are excluded (company pays salary/bonus for company visits).
            // (fleet_trips was admin-only dispatch and never populated by associates.)
            $rows = $db->query(
                "SELECT sv.associate_id, u.name AS associate_name,
                        COUNT(*) AS visits,
                        COUNT(DISTINCT COALESCE(NULLIF(sv.visitor_phone,''), NULLIF(sv.user_id,0), sv.id)) AS customers
                 FROM (
                    SELECT id, visitor_phone, user_id,
                           COALESCE(assigned_to, agent_id) AS associate_id
                    FROM site_visits
                    WHERE status = 'completed'
                      AND (colony_id IS NOT NULL OR plot_id IS NOT NULL)
                      AND COALESCE(assigned_to, agent_id) IS NOT NULL
                      AND COALESCE(completed_at, visit_date, created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                 ) sv
                 LEFT JOIN users u ON u.id = sv.associate_id
                 GROUP BY sv.associate_id
                 ORDER BY visits DESC, customers DESC
                 LIMIT 50"
            )->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            $rank = 0;
            foreach ($rows as $r) {
                $rank++;
                $visits = (int)$r['visits'];
                $customers = (int)$r['customers'];
                $badge = $rank === 1 ? 'Gold' : ($rank === 2 ? 'Silver' : ($rank === 3 ? 'Bronze' : ''));
                $board[] = [
                    'rank' => $rank,
                    'name' => $r['associate_name'] ?: ('Associate #' . $r['associate_id']),
                    'visits' => $visits,
                    'customers' => $customers,
                    // keep legacy keys so older view renders don't break
                    'trips' => $visits,
                    'visited' => $customers,
                    'tokens' => $visits,
                    'conv' => 0,
                    'badge' => $badge,
                    'is_me' => ((int)$r['associate_id'] === $me),
                ];
                if ((int)$r['associate_id'] === $me) $myRank = $rank;
            }
            $sb = $db->prepare(
                "SELECT COALESCE(SUM(amount),0) AS t FROM wallet_transactions
                 WHERE user_id = ? AND reference_type = 'spot_booking_bonus' AND status = 'completed'"
            );
            $sb->execute([$me]);
            $mySpotBonus = (float)($sb->fetch(\PDO::FETCH_ASSOC)['t'] ?? 0);
        } catch (\Throwable $e) {
            error_log('AssociateController::leaderboard: ' . $e->getMessage());
        }
        $this->render('associate/leaderboard', [
            'page_title' => 'Sunday Conversion Leaderboard',
            'page_description' => 'Top company site-visit converters + your spot bonuses',
            'board' => $board,
            'my_rank' => $myRank,
            'my_spot_bonus' => $mySpotBonus,
        ], 'layouts/associate');
    }

    /* ============================================================
       LEGACY METHODS - Kept for backward compatibility
       ============================================================ */

    public function bookPlot()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = (int)TenantContext::getId();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            // GET: render the booking form
            // NOTE: wrapper (not raw PDO) — this method uses fetchAll/fetchRow/insert/update.
            $db = \App\Core\Database\Database::getInstance();
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $params = $tid > 1 ? [$tid] : [];
            $colonies = $db->fetchAll("SELECT * FROM colonies WHERE is_active = 1{$tidSql} ORDER BY name", $params);
            $plots = $db->fetchAll("SELECT p.*, c.name as colony_name FROM plots p JOIN colonies c ON p.colony_id = c.id WHERE p.is_active = 1{$tidSql} ORDER BY p.plot_number", $params);

            // Fetch associate offline booking & cash permissions
            $assocPerm = $db->fetchRow("SELECT can_offline_book, can_collect_cash, daily_cash_limit FROM associates WHERE user_id = ? LIMIT 1", [$userId]);
            $canOfflineBook = !empty($assocPerm['can_offline_book']);
            $canCollectCash = !empty($assocPerm['can_collect_cash']);
            $dailyCashLimit = (float)($assocPerm['daily_cash_limit'] ?? 0);

            // Convert-a-lead: prefill customer fields from an own-scope lead (?lead_id=).
            $prefill = ['name' => '', 'phone' => '', 'email' => ''];
            $leadId = (int)($_GET['lead_id'] ?? 0);
            if ($leadId > 0) {
                $lParams = [$leadId, $userId, $userId];
                if ($tid > 1) $lParams[] = $tid;
                $lr = $db->fetchOne("SELECT name, phone, email FROM leads WHERE id = ? AND (assigned_to = ? OR created_by = ?){$tidSql} LIMIT 1", $lParams);
                if ($lr) {
                    $prefill = ['name' => $lr['name'] ?? '', 'phone' => $lr['phone'] ?? '', 'email' => $lr['email'] ?? ''];
                }
            }
            // Fetch associate wallet balance
            $walletBalance = 0.0;
            try {
                $walletService = new \App\Services\WalletService();
                $walletBalance = $walletService->getBalance($userId);
            } catch (\Throwable $wEx) {
                error_log("AssociateController::bookPlot wallet error: " . $wEx->getMessage());
            }

            $this->render('associate/book_plot', [
                'page_title' => 'Book Plot - Associate Portal',
                'colonies' => $colonies,
                'plots' => $plots,
                'prefill' => $prefill,
                'prefill_lead_id' => $leadId,
                'can_offline_book' => $canOfflineBook,
                'can_collect_cash' => $canCollectCash,
                'daily_cash_limit' => $dailyCashLimit,
                'wallet_balance' => $walletBalance,
            ], 'layouts/associate');
            return;
        }

        try {
            // NOTE: wrapper (not raw PDO) — fetchRow/insert/update/beginTransaction live here.
            $db = \App\Core\Database\Database::getInstance();

            // Validate CSRF
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (empty($csrfToken) || ($csrfToken !== ($_SESSION['csrf_token'] ?? ''))) {
                $_SESSION['flash_error'] = 'Invalid CSRF token';
                $this->redirect('/associate/book-plot');
                return;
            }

            // Validate terms_consent (Master Deed V8 compliance)
            $termsConsent = $_POST['terms_consent'] ?? '';
            if (empty($termsConsent)) {
                $_SESSION['flash_error'] = 'You must accept the Master Agreement Terms, Cancellation Policy, and Refund Policy to proceed.';
                $this->redirect('/associate/book-plot');
                return;
            }

            // Validate master_deed_accepted
            $masterDeedAccepted = $_POST['master_deed_accepted'] ?? '';
            if (empty($masterDeedAccepted)) {
                $_SESSION['flash_error'] = 'You must accept the Master Deed & Agreement to proceed.';
                $this->redirect('/associate/book-plot');
                return;
            }

            // Handle Master Deed upload
            $masterDeedPath = '';
            if (isset($_FILES['master_deed_upload']) && $_FILES['master_deed_upload']['error'] === UPLOAD_ERR_OK) {
                $allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
                $maxSize = 5 * 1024 * 1024; // 5MB
                $tmpPath = $_FILES['master_deed_upload']['tmp_name'];
                $origName = basename($_FILES['master_deed_upload']['name']);
                $fileExt = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                $allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
                $mime = mime_content_type($tmpPath);
                if (in_array($fileExt, $allowedExts, true) && in_array($mime, $allowedTypes) && $_FILES['master_deed_upload']['size'] <= $maxSize) {
                    $uploadDir = 'assets/documents/master-deeds/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    $safeName = 'deed_' . time() . '_' . uniqid() . '.' . $fileExt;
                    if (move_uploaded_file($tmpPath, $uploadDir . $safeName)) {
                        $masterDeedPath = $uploadDir . $safeName;
                    }
                }
            }

            // Validate required fields
            $plotId = (int)($_POST['plot_id'] ?? 0);

            // Read additional form fields for booking notes
            $masterDeedAcceptedStr = $masterDeedAccepted ? 'Master Deed accepted.' : '';
            $colonyId = (int)($_POST['colony_id'] ?? 0);
            $customerName = trim($_POST['customer_name'] ?? '');
            $customerPhone = trim($_POST['customer_phone'] ?? '');
            $customerEmail = trim($_POST['customer_email'] ?? '');
            $customerAddress = trim($_POST['customer_address'] ?? '');
            $bookingAmount = (float)($_POST['booking_amount'] ?? 0);
            $paymentMode = trim($_POST['payment_mode'] ?? '');
            $notes = trim($_POST['notes'] ?? '');
            $aadharNumber = trim($_POST['aadhar_number'] ?? '');
            $panNumber = trim($_POST['pan_number'] ?? '');

            if ($plotId <= 0) {
                $_SESSION['flash_error'] = 'Please select a plot.';
                $this->redirect('/associate/book-plot');
                return;
            }

            // Check plot availability
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $plotParams = [$plotId];
            if ($tid > 1) $plotParams[] = $tid;
            $plot = $db->fetchRow("SELECT p.*, c.name as colony_name FROM plots p JOIN colonies c ON p.colony_id = c.id WHERE p.id = ? AND p.is_active = 1 AND p.status = 'available'{$tidSql}", $plotParams);
            if (!$plot) {
                $_SESSION['flash_error'] = 'Plot is no longer available.';
                $this->redirect('/associate/book-plot');
                return;
            }

            if ($colonyId <= 0 && !empty($plot['colony_id'])) {
                $colonyId = (int)$plot['colony_id'];
            }

            if (empty($customerName) || empty($customerPhone)) {
                $_SESSION['flash_error'] = 'Customer name and phone are required.';
                $this->redirect('/associate/book-plot');
                return;
            }
            if ($bookingAmount <= 0) {
                $_SESSION['flash_error'] = 'Booking amount must be greater than zero.';
                $this->redirect('/associate/book-plot');
                return;
            }
            if (empty($paymentMode)) {
                $_SESSION['flash_error'] = 'Payment mode is required.';
                $this->redirect('/associate/book-plot');
                return;
            }

            // Verify associate offline booking & cash permissions
            $assocPerm = $db->fetchRow("SELECT can_offline_book, can_collect_cash, daily_cash_limit FROM associates WHERE user_id = ? LIMIT 1", [$userId]);
            $canOfflineBook = !empty($assocPerm['can_offline_book']);

            // Cash collection strictly requires can_offline_book and can_collect_cash privileges
            if ($paymentMode === 'cash') {
                if (!$canOfflineBook || empty($assocPerm['can_collect_cash'])) {
                    $_SESSION['flash_error'] = 'Cash collection is strictly restricted for your account. Please guide the customer to pay directly via UPI QR or Bank Transfer to official APS Dream Home accounts.';
                    $this->redirect('/associate/book-plot');
                    return;
                }
                $dailyCashLimit = (float)($assocPerm['daily_cash_limit'] ?? 0);
                if ($dailyCashLimit > 0 && $bookingAmount > $dailyCashLimit) {
                    $_SESSION['flash_error'] = 'Booking cash amount (₹' . number_format($bookingAmount, 2) . ') exceeds your authorized daily limit of ₹' . number_format($dailyCashLimit, 2) . '. Please collect payment via UPI or Bank Transfer.';
                    $this->redirect('/associate/book-plot');
                    return;
                }
            }

            // Associate Wallet Payment Validation
            if ($paymentMode === 'wallet') {
                $walletService = new \App\Services\WalletService();
                $currentWalletBalance = $walletService->getBalance($userId);
                if ($currentWalletBalance < $bookingAmount) {
                    $_SESSION['flash_error'] = 'Insufficient associate wallet balance (Available: ₹' . number_format($currentWalletBalance, 2) . ', Required: ₹' . number_format($bookingAmount, 2) . '). Please select another payment mode or top up your wallet.';
                    $this->redirect('/associate/book-plot');
                    return;
                }
            }

            // Generate booking number
            $bookingNumber = 'BK-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

            // Convert-a-lead: link booking to the own-scope lead (?lead_id= prefill).
            // Validated, never trusted blindly; invalid/missing → plain booking.
            $convLeadId = (int)($_POST['lead_id'] ?? 0);
            $convLead = null;
            if ($convLeadId > 0) {
                $cParams = [$convLeadId, $userId, $userId];
                if ($tid > 1) $cParams[] = $tid;
                $convLead = $db->fetch("SELECT id, status FROM leads WHERE id = ? AND (assigned_to = ? OR created_by = ?)" . ($tid > 1 ? ' AND tenant_id = ?' : '') . " LIMIT 1", $cParams);
                if (!$convLead) $convLeadId = 0;
            }

            $discountAmount = (float)($_POST['discount_amount'] ?? 0.0);
            $promotionalOfferId = !empty($_POST['promotional_offer_id']) ? (int)$_POST['promotional_offer_id'] : null;
            $promoCodeApplied = !empty($_POST['promo_code_applied']) ? strtoupper(trim((string)$_POST['promo_code_applied'])) : null;
            $totalPlotVal = (float)($plot['total_price'] ?? $bookingAmount);

            // Auto-resolve promo code if supplied
            if ($promoCodeApplied !== null && $discountAmount <= 0) {
                try {
                    $festSvc = new \App\Services\FestivalOfferService($db->getConnection());
                    $valRes = $festSvc->validateCustomerPromo($promoCodeApplied, $totalPlotVal, $colonyId);
                    if (!empty($valRes['valid'])) {
                        $promotionalOfferId = (int)$valRes['offer_id'];
                        $discountAmount = (float)$valRes['discount_amount'];
                    }
                } catch (\Throwable $e) {}
            }

            $agreementValue = max(0.0, $totalPlotVal - $discountAmount);

            // Auto-resolve customer_id if a user account already exists with phone or email
            $existingCustomer = $db->fetchRow(
                "SELECT id FROM users WHERE (phone = ? AND phone != '') OR (email = ? AND email != '') LIMIT 1",
                [$customerPhone, $customerEmail]
            );
            $customerId = $existingCustomer ? (int)$existingCustomer['id'] : null;

            $isWalletPayment = ($paymentMode === 'wallet');

            $db->beginTransaction();
            try {
                // If payment mode is wallet, debit associate's wallet atomically first
                if ($isWalletPayment) {
                    $walletService = new \App\Services\WalletService();
                    $debitOk = $walletService->debit(
                        $userId,
                        $bookingAmount,
                        "Plot token payment for Plot #" . ($plot['plot_number'] ?? $plotId) . " (" . ($plot['colony_name'] ?? 'Colony') . ") on behalf of " . $customerName,
                        'emi_transfer'
                    );
                    if (!$debitOk) {
                        throw new \Exception("Failed to debit associate wallet balance.");
                    }
                }

                $initStatus = $isWalletPayment ? 'token_paid' : 'pending';
                $initApproval = $isWalletPayment ? 'approved' : 'pending';
                $initApprovedBy = $isWalletPayment ? $userId : null;
                $initApprovedAt = $isWalletPayment ? date('Y-m-d H:i:s') : null;
                $initApprovalNotes = $isWalletPayment ? ('Auto-approved: Token amount ₹' . number_format($bookingAmount, 2) . ' paid directly from Associate Wallet') : null;

                // Insert into plot_bookings
                $bookingId = $db->insert('plot_bookings', [
                    'tenant_id' => $tid,
                    'plot_id' => $plotId,
                    'colony_id' => $colonyId,
                    'customer_id' => $customerId,
                    'customer_name' => $customerName,
                    'customer_phone' => $customerPhone,
                    'customer_email' => $customerEmail,
                    'customer_address' => $customerAddress,
                    'booking_number' => $bookingNumber,
                    'booking_date' => date('Y-m-d'),
                    'total_plot_value' => $totalPlotVal,
                    'booking_amount' => $bookingAmount,
                    'discount_amount' => $discountAmount,
                    'promotional_offer_id' => $promotionalOfferId,
                    'promo_code_applied' => $promoCodeApplied,
                    'agreement_value' => $agreementValue,
                    'status' => $initStatus,
                    'approval_status' => $initApproval,
                    'approved_by' => $initApprovedBy,
                    'approved_at' => $initApprovedAt,
                    'approval_notes' => $initApprovalNotes,
                    'associate_id' => $userId,
                    'channel' => 'associate',
                    'lead_id' => ($convLeadId > 0 ? $convLeadId : null),
                    'notes' => 'Master Deed: ' . ($masterDeedAcceptedStr ? 'Accepted' : 'N/A') . '. Deed file: ' . ($masterDeedPath ?: 'N/A') . '. Terms accepted. Aadhar: ' . $aadharNumber . ' | PAN: ' . $panNumber . ' | ' . $notes,
                    'created_by' => $userId,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                // Interlink promotional offer redemption counter
                if ($promotionalOfferId && $bookingId) {
                    try {
                        $festSvc = new \App\Services\FestivalOfferService($db->getConnection());
                        $festSvc->applyOfferToBooking((int)$bookingId, $promotionalOfferId, $discountAmount, (string)$promoCodeApplied);
                    } catch (\Throwable $e) {}
                }

                // Attach master deed / signed form if uploaded
                if (!empty($masterDeedPath) && $bookingId) {
                    try {
                        $db->insert('booking_documents', [
                            'tenant_id' => $tid,
                            'booking_id' => $bookingId,
                            'document_type' => 'application_form',
                            'document_name' => 'Signed Booking Form / Master Deed Acceptance',
                            'file_path' => $masterDeedPath,
                            'file_url' => '/' . ltrim($masterDeedPath, '/'),
                            'uploaded_by' => $userId,
                            'status' => $isWalletPayment ? 'verified' : 'pending',
                            'notes' => 'Uploaded by associate during doorstep booking',
                            'created_at' => date('Y-m-d H:i:s'),
                        ]);
                    } catch (\Throwable $docEx) {
                        error_log("AssociateController::bookPlot booking_documents error: " . $docEx->getMessage());
                    }
                }

                // Record initial token receipt
                if ($bookingAmount > 0 && $bookingId) {
                    try {
                        $receiptNumber = 'RCP-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
                        $validModes = ['cash','cheque','dd','neft','rtgs','upi','card','bank_transfer','wallet','online'];
                        $modeToStore = in_array(strtolower($paymentMode), $validModes, true) ? strtolower($paymentMode) : 'upi';
                        $receiptStatus = $isWalletPayment ? 'cleared' : 'pending';
                        $wltRef = $isWalletPayment ? ('WLT-' . strtoupper(substr(uniqid(), -8))) : (trim($_POST['transaction_ref'] ?? '') ?: null);
                        $receiptNotes = $isWalletPayment
                            ? ('Token payment of ₹' . number_format($bookingAmount) . ' debited from Associate Wallet. Cleared immediately.')
                            : ('Token payment of ₹' . number_format($bookingAmount) . ' submitted via ' . strtoupper($paymentMode) . ' during doorstep booking');

                        $db->insert('booking_payment_receipts', [
                            'tenant_id' => $tid,
                            'booking_id' => $bookingId,
                            'receipt_number' => $receiptNumber,
                            'receipt_date' => date('Y-m-d'),
                            'amount' => $bookingAmount,
                            'payment_mode' => $modeToStore,
                            'transaction_ref' => $wltRef,
                            'collected_by' => $userId,
                            'status' => $receiptStatus,
                            'notes' => $receiptNotes,
                            'created_at' => date('Y-m-d H:i:s'),
                        ]);
                    } catch (\Throwable $payEx) {
                        error_log("AssociateController::bookPlot booking_payment_receipts error: " . $payEx->getMessage());
                    }
                }

                // If instant wallet allotment, record status history audit
                if ($isWalletPayment && $bookingId) {
                    try {
                        $db->insert('booking_status_history', [
                            'booking_id' => $bookingId,
                            'from_status' => null,
                            'to_status' => 'token_paid',
                            'changed_by' => $userId,
                            'reason' => 'Instant plot allotment confirmed via Associate Wallet token payment',
                            'created_at' => date('Y-m-d H:i:s'),
                        ]);
                    } catch (\Throwable $bshEx) {
                        error_log("AssociateController::bookPlot status history error: " . $bshEx->getMessage());
                    }
                }

                // Update plot status to booked
                // NOTE: Database::update() builds NAMED set-placeholders — the
                // WHERE must be named too (positional ? + named mix = HY093).
                $plotWhere = "id = :wid" . ($tid > 1 ? " AND tenant_id = :wtid" : "");
                $plotWhereParams = ['wid' => $plotId] + ($tid > 1 ? ['wtid' => $tid] : []);
                $plotUpdateData = ['status' => 'booked', 'updated_at' => date('Y-m-d H:i:s')];
                if ($customerId) {
                    $plotUpdateData['customer_id'] = $customerId;
                }
                $db->update('plots', $plotUpdateData, $plotWhere, $plotWhereParams);

                // Converted lead → Won (same txn: booking + status move together or not at all).
                if ($convLeadId > 0 && $convLead) {
                    $db->execute("UPDATE leads SET status = 'closed_won', updated_at = NOW() WHERE id = ?", [$convLeadId]);
                    $db->insert('lead_activities', [
                        'lead_id' => $convLeadId,
                        'activity_type' => 'status_change',
                        'description' => 'Converted to booking',
                        'old_value' => $convLead['status'] ?? '',
                        'new_value' => 'closed_won',
                        'created_by' => $userId,
                        'tenant_id' => $tid,
                    ]);
                }

                $db->commit();

                // Send booking confirmation notification to customer (SMS + WhatsApp + Email)
                try {
                    $notifier = new \App\Services\BookingNotificationService();
                    $colony = $db->fetch("SELECT * FROM colonies WHERE id = ?", [$colonyId]);
                    $notifier->sendBookingConfirmation(
                        [
                            'booking_number' => $bookingNumber,
                            'total_plot_value' => (float)($plot['total_price'] ?? $bookingAmount),
                            'booking_amount' => $bookingAmount,
                        ],
                        [
                            'id' => 0,
                            'name' => $customerName,
                            'phone' => $customerPhone,
                            'email' => $customerEmail,
                        ],
                        $plot,
                        $colony ?: ['name' => $plot['colony_name'] ?? 'APS Colony']
                    );
                } catch (\Throwable $notifEx) {
                    error_log('AssociateController::bookPlot notification error: ' . $notifEx->getMessage());
                }

                if ($isWalletPayment) {
                    $_SESSION['flash_success'] = 'Doorstep plot booking confirmed and allotted! ₹' . number_format($bookingAmount) . ' debited from your associate wallet, and official cleared receipt generated.';
                } else {
                    $_SESSION['flash_success'] = 'Doorstep plot booking submitted successfully! Booking #' . $bookingNumber . ' is queued for senior review.';
                }
                $this->redirect('/associate/booking/' . $bookingId . '/receipt');
            } catch (Exception $e) {
                $db->rollBack();
                error_log('AssociateController::bookPlot insert error: ' . $e->getMessage());
                $_SESSION['flash_error'] = 'Error saving booking. Please try again.';
                $this->redirect('/associate/book-plot');
            }
        } catch (Exception $e) {
            error_log('AssociateController::bookPlot error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'An error occurred. Please try again.';
            $this->redirect('/associate/book-plot');
        }
    }

    public function compareProperties()
    {
        $this->requireAuth();
        $db = \App\Core\Database\Database::getInstance();
        $properties = [];
        try {
            $properties = $db->fetchAll(
                "SELECT id, title, city, price, area_sqft, type as property_type, status, bedrooms, bathrooms 
                 FROM properties 
                 WHERE status = 'active' AND deleted_at IS NULL 
                 ORDER BY title LIMIT 50"
            );
        } catch (\Throwable $e) {
            error_log('AssociateController::compareProperties: ' . $e->getMessage());
        }
        $selected = !empty($_GET['ids']) && is_array($_GET['ids']) ? array_map('intval', $_GET['ids']) : [];
        $this->render('associate/compare', [
            'page_title' => 'Compare Properties - Associate Portal',
            'properties' => $properties,
            'selected' => $selected
        ], 'layouts/associate');
    }

    public function importLeads()
    {
        return $this->crmController->importLeads();
    }

    public function bulkWhatsApp()
    {
        return $this->crmController->bulkWhatsApp();
    }

}