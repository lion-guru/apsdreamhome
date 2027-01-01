<?php

namespace App\Http\Controllers;

use App\Core\Database\Database;
use App\Traits\TenantAwareTrait;

#[\AllowDynamicProperties]
class WalletController extends BaseController
{
    use TenantAwareTrait;

    public function __construct()
    {
        parent::__construct();
    }

    // NOTE: no skipCsrfProtection() override — inherit the BaseController
    // gate. The former blanket `return true` left five money/bank
    // mutators (processEmiTransfer, addBankAccount, setPrimaryBank,
    // deleteBankAccount, updateBankAccount) protected only by the
    // router prefix list; all views already send tokens, and
    // topUp/processWithdrawal keep their per-method checks.

    /**
     * Wallet Dashboard - Main wallet page
     */
    public function index()
    {
        @session_start();

        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $tid = (int)$this->tenantId();
        $walletService = new \App\Services\WalletService();
        $walletService->ensureWallet($userId);

        // Get wallet information (tenant-aware when tenant is active)
        $tenantSql = ($tid > 1) ? ' AND tenant_id = ?' : '';
        $tenantParams = ($tid > 1) ? [$tid] : [];
        $wallet = $this->db->fetchOne(
            "SELECT * FROM wallet_points WHERE user_id = ?" . $tenantSql . " LIMIT 1",
            array_merge([$userId], $tenantParams)
        );
        if (!$wallet) {
            $wallet = $this->db->fetchOne("SELECT * FROM wallet_points WHERE user_id = ? LIMIT 1", [$userId]);
        }

        // Get recent transactions
        $recentTransactions = $this->db->fetchAll(
            "SELECT * FROM wallet_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 10",
            [$userId]
        );

        try {
            // Get referral earnings summary
            $referralStats = $this->db->fetchOne(
                "SELECT 
                    COUNT(*) as total_referrals,
                    SUM(reward_amount) as total_referral_earnings
                FROM referral_rewards 
                WHERE referrer_id = ? AND status = 'credited'",
                [$userId]
            );
        } catch (\Throwable $e) {
        // Gracefully handle dropped table ref
        error_log($e->getMessage());
        }

        // Get wallet configuration
        $config = $this->db->fetchAll("SELECT * FROM wallet_configuration");
        $walletConfig = [];
        foreach ($config as $item) {
            $walletConfig[$item['setting_key']] = $item['setting_value'];
        }

        $userReferralCode = '';
        try {
            $userData = $this->db->fetchOne("SELECT referral_code FROM users WHERE id = ?", [$userId]);
            $userReferralCode = $userData['referral_code'] ?? '';
        } catch (\Throwable $e) { error_log('WalletController exception: ' . $e->getMessage()); }

        // Fetch user's pending installments from booking_payment_schedules
        $upcomingEmis = [];
        try {
            $upcomingEmis = $this->db->fetchAll("
                SELECT bps.*, bps.installment_no as installment_number, pb.booking_number, p.plot_number, c.name as colony_name
                FROM booking_payment_schedules bps
                JOIN plot_bookings pb ON bps.booking_id = pb.id
                LEFT JOIN plots p ON pb.plot_id = p.id
                LEFT JOIN colonies c ON pb.colony_id = c.id
                WHERE (pb.customer_id = ? OR pb.user_id = ?)
                  AND bps.status IN ('pending', 'overdue', 'partial')
                ORDER BY bps.due_date ASC
                LIMIT 5
            ", [$userId, $userId]);
        } catch (\Throwable $e) {
            error_log("WalletController::index upcoming EMIs error: " . $e->getMessage());
        }

        $pendingTopups = [];
        $pendingWithdrawals = [];
        try {
            $pendingTopups = $this->db->fetchAll(
                "SELECT id, amount, status, created_at, description FROM wallet_transactions WHERE user_id = ? AND reference_type = 'topup_request' AND status = 'pending'" . $tenantSql . " ORDER BY created_at DESC LIMIT 10",
                array_merge([$userId], $tenantParams)
            );
            $pendingWithdrawals = $this->db->fetchAll(
                "SELECT id, amount, status, created_at FROM withdrawal_requests WHERE user_id = ? AND status IN ('pending','processing','approved')" . $tenantSql . " ORDER BY created_at DESC LIMIT 10",
                array_merge([$userId], $tenantParams)
            );
        } catch (\Throwable $e) { error_log('WalletController pending summary: ' . $e->getMessage()); }

        $data = [
            'wallet' => $wallet,
            'recentTransactions' => $recentTransactions,
            'referralStats' => $referralStats,
            'config' => $walletConfig,
            'upcomingEmis' => $upcomingEmis,
            'pendingTopups' => $pendingTopups,
            'pendingWithdrawals' => $pendingWithdrawals,
            'user_name' => $_SESSION['user_name'] ?? 'User',
            'user_email' => $_SESSION['user_email'] ?? '',
            'user_referral_code' => $userReferralCode,
            'referral_code' => $userReferralCode,
            'page_title' => 'Wallet Dashboard'
        ];

        $this->layout = ($_SESSION['role'] ?? '') === 'associate' ? 'layouts/associate' : 'layouts/base';
        $this->render('wallet/dashboard', $data);
    }

    /**
     * Top-up Wallet Balance via UPI / Deposit
     * SAFETY: does NOT self-credit real balance. Creates a pending deposit request
     * (wallet_transactions, status=pending) for admin verification/payment confirmation.
     */
    public function topUp()
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Please log in to continue']);
                exit;
            }
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        // S809: CSRF required. This endpoint used to credit wallet money directly.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrfOrFail();
        }

        $userId = (int)$_SESSION['user_id'];
        $amount = round((float)($_POST['amount'] ?? 0), 2);
        $method = trim((string)($_POST['payment_method'] ?? 'upi'));
        // Backward compat: dashboard modal used "online" for manual request.
        if ($method === 'online') { $method = 'upi'; }
        $method = in_array($method, ['upi', 'bank_transfer', 'cash', 'cheque'], true) ? $method : 'upi';
        $utr = trim((string)($_POST['utr_number'] ?? ''));
        $utr = substr($utr, 0, 100);

        $respondTopupError = function (string $msg) {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $msg]);
                exit;
            }
            $_SESSION['flash_error'] = $msg;
            header('Location: ' . BASE_URL . '/wallet/topup');
            exit;
        };

        if ($amount <= 0) {
            $respondTopupError('Invalid top-up amount.');
        }
        if ($amount > 500000) {
            $respondTopupError('Top-up request amount is too large. Please contact admin.');
        }
        if (in_array($method, ['upi', 'bank_transfer'], true) && strlen($utr) < 4) {
            $respondTopupError('UTR / transaction reference number is required for UPI or bank transfer (min 4 characters).');
        }

        // Optional payment proof upload (screenshot/photo/pdf). Stored outside web root.
        $proofPath = '';
        if (!empty($_FILES['payment_proof']) && is_array($_FILES['payment_proof']) && (int)($_FILES['payment_proof']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['payment_proof'];
            if ((int)$file['error'] !== UPLOAD_ERR_OK) {
                $respondTopupError('Payment proof upload failed. Please try again.');
            }
            $maxBytes = 5 * 1024 * 1024;
            $size = (int)($file['size'] ?? 0);
            if ($size <= 0 || $size > $maxBytes) {
                $respondTopupError('Payment proof must be between 1 byte and 5 MB.');
            }
            $tmp = (string)($file['tmp_name'] ?? '');
            $origName = (string)($file['name'] ?? 'proof');
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
            if (!in_array($ext, $allowedExt, true)) {
                $respondTopupError('Payment proof must be JPG, PNG, WEBP, or PDF.');
            }
            $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
            $mime = $finfo ? (string)finfo_file($finfo, $tmp) : '';
            if ($finfo) { finfo_close($finfo); }
            $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf', 'application/octet-stream'];
            if ($mime !== '' && !in_array($mime, $allowedMime, true)) {
                $respondTopupError('Payment proof file type is not allowed.');
            }
            $uploadDir = defined('PUBLIC_PATH') ? (PUBLIC_PATH . '/uploads/wallet_topups') : (__DIR__ . '/../../../public/uploads/wallet_topups');
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0775, true);
            }
            // Prevent direct script execution in upload dir.
            $ht = $uploadDir . '/.htaccess';
            if (!is_file($ht)) {
                @file_put_contents($ht, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|cgi|pl|sh)$\">\n  Deny from all\n</FilesMatch>\n");
            }
            $safeName = 'topup_u' . $userId . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = $uploadDir . '/' . $safeName;
            if (!@move_uploaded_file($tmp, $dest)) {
                $respondTopupError('Could not save payment proof. Please try again.');
            }
            $proofPath = 'uploads/wallet_topups/' . $safeName;
        }

        try {
            $walletService = new \App\Services\WalletService();
            $walletService->ensureWallet($userId);
            $balance = (float)$walletService->getBalance($userId);

            // Duplicate-submit guard for manual deposit requests
            $dup = $this->db->fetchOne(
                "SELECT id FROM wallet_transactions WHERE user_id = ? AND reference_type = 'topup_request' AND status = 'pending' AND amount = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE) LIMIT 1",
                [$userId, $amount]
            );
            if ($dup) {
                $msg = 'A similar deposit request is already pending verification.';
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'pending' => true, 'duplicate' => true, 'message' => $msg, 'new_balance' => $balance]);
                    exit;
                }
                $_SESSION['flash_success'] = $msg;
                $isAssociate = (($_SESSION['role'] ?? '') === 'associate');
                header('Location: ' . BASE_URL . ($isAssociate ? '/associate/wallet' : '/wallet'));
                exit;
            }

            $desc = "Wallet deposit request via " . strtoupper($method) . ($utr ? " | UTR/Ref: {$utr}" : "") . ($proofPath ? " | Proof: {$proofPath}" : "") . " | pending admin verification";
            $this->db->insert('wallet_transactions', [
                'tenant_id' => (int)$this->tenantId(),
                'user_id' => $userId,
                'transaction_type' => 'credit',
                'transaction_category' => 'adjustment',
                'amount' => $amount,
                'balance_before' => $balance,
                'balance_after' => $balance,
                'description' => $desc,
                'reference_id' => $userId,
                'reference_type' => 'topup_request',
                'related_user_id' => $userId,
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $msg = 'Deposit request of Rs ' . number_format($amount, 2) . ' submitted. Balance will be credited after admin/payment verification.';
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'pending' => true,
                    'message' => $msg,
                    'new_balance' => $balance
                ]);
                exit;
            }
            $_SESSION['flash_success'] = $msg;
        } catch (\Throwable $e) {
            error_log("WalletController::topUp error: " . $e->getMessage());
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Server error during top-up request']);
                exit;
            }
            $_SESSION['flash_error'] = 'Server error during top-up request.';
        }

        $isAssociate = (($_SESSION['role'] ?? '') === 'associate');
        header('Location: ' . BASE_URL . ($isAssociate ? '/associate/wallet' : '/wallet'));
        exit;
    }

    /**
     * Transaction History Page
     */
    /**
     * Wallet top-up page (supports Option A manual request + Option B Razorpay verify).
     */
    public function topupPage()
    {
        @session_start();
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }
        $userId = (int)$_SESSION['user_id'];
        $walletService = new \App\Services\WalletService();
        $walletService->ensureWallet($userId);
        $balance = (float)$walletService->getBalance($userId);
        $rz = new \App\Services\Gateway\RazorpayService();

        $pendingTopups = [];
        $recentTopups = [];
        try {
            $pendingTopups = $this->db->fetchAll(
                "SELECT id, amount, description, status, created_at FROM wallet_transactions WHERE user_id = ? AND reference_type = 'topup_request' AND status = 'pending' ORDER BY created_at DESC LIMIT 10",
                [$userId]
            ) ?: [];
            $recentTopups = $this->db->fetchAll(
                "SELECT id, amount, description, status, created_at FROM wallet_transactions WHERE user_id = ? AND reference_type = 'topup_request' ORDER BY created_at DESC LIMIT 10",
                [$userId]
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('WalletController::topupPage topup list error: ' . $e->getMessage());
        }

        $upi = null;
        $bank = null;
        try {
            $upi = \App\Services\PaymentAccountConfig::primaryUpi();
            $bank = \App\Services\PaymentAccountConfig::bankTransferAccount();
        } catch (\Throwable $e) {
            error_log('WalletController::topupPage payment account config error: ' . $e->getMessage());
        }

        $data = [
            'page_title' => 'Wallet Top-up - APS Dream Home',
            'balance' => $balance,
            'razorpay_key_id' => $rz->getKeyId(),
            'razorpay_configured' => $rz->isConfigured(),
            'csrf_token' => $_SESSION['csrf_token'] ?? '',
            'user_name' => $_SESSION['user_name'] ?? 'User',
            'pendingTopups' => $pendingTopups,
            'recentTopups' => $recentTopups,
            'companyUpi' => $upi,
            'companyBank' => $bank,
        ];
        $this->layout = ($_SESSION['role'] ?? '') === 'associate' ? 'layouts/associate' : 'layouts/base';
        $this->render('wallet/topup', $data);
    }

    /**
     * Option B: Create Razorpay order for wallet top-up (gateway-verified credit).
     */
    public function createTopupOrder()
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Please log in to continue']);
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrfOrFail();
        }

        $userId = (int)$_SESSION['user_id'];
        $amount = round((float)($_POST['amount'] ?? 0), 2);
        if ($amount < 1 || $amount > 500000) {
            echo json_encode(['success' => false, 'message' => 'Invalid top-up amount.']);
            exit;
        }

        try {
            $walletService = new \App\Services\WalletService();
            $walletService->ensureWallet($userId);
            $balance = (float)$walletService->getBalance($userId);
            $tid = (int)$this->tenantId();

            $txId = $this->db->insert('wallet_transactions', [
                'tenant_id' => $tid,
                'user_id' => $userId,
                'transaction_type' => 'credit',
                'transaction_category' => 'adjustment',
                'amount' => $amount,
                'balance_before' => $balance,
                'balance_after' => $balance,
                'description' => 'Wallet top-up via Razorpay (pending gateway verification)',
                'reference_id' => $userId,
                'reference_type' => 'topup_request',
                'related_user_id' => $userId,
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $service = new \App\Services\Gateway\RazorpayService();
            if (!$service->isConfigured()) {
                echo json_encode(['success' => false, 'message' => 'Payment gateway is not configured. Please use manual deposit request or contact admin.']);
                exit;
            }
            $receipt = 'WTOPUP_' . intval($txId) . '_' . $userId;
            $resp = $service->createOrder($amount, 'INR', $receipt, [
                'purpose' => 'wallet_topup',
                'wallet_tx_id' => (int)$txId,
                'user_id' => $userId,
                'customer_name' => $_SESSION['user_name'] ?? null,
                'customer_email' => $_SESSION['user_email'] ?? null,
                'customer_phone' => $_SESSION['user_phone'] ?? null,
                'description' => 'Wallet top-up #' . intval($txId),
            ]);
            if (!$resp['success']) {
                echo json_encode(['success' => false, 'message' => $resp['error'] ?? 'Failed to create payment order']);
                exit;
            }

            $orderId = (string)($resp['data']['id'] ?? '');
            $this->db->query(
                "UPDATE wallet_transactions SET description = ? WHERE id = ? AND user_id = ?",
                ['Wallet top-up via Razorpay (pending verification) order_id=' . $orderId, (int)$txId, $userId]
            );

            echo json_encode([
                'success' => true,
                'order_id' => $orderId,
                'amount_paise' => (int)($resp['data']['amount'] ?? round($amount * 100)),
                'amount' => $amount,
                'currency' => $resp['data']['currency'] ?? 'INR',
                'key_id' => $service->getKeyId(),
                'wallet_tx_id' => (int)$txId,
                'name' => $_SESSION['user_name'] ?? 'APS Dream Home User',
                'email' => $_SESSION['user_email'] ?? '',
                'phone' => $_SESSION['user_phone'] ?? '',
            ]);
            exit;
        } catch (\Throwable $e) {
            error_log('WalletController::createTopupOrder error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Server error while creating top-up order']);
            exit;
        }
    }

    /**
     * Option B: Verify Razorpay signature and credit wallet (idempotent).
     */
    public function verifyTopup()
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Please log in to continue']);
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrfOrFail();
        }

        $userId = (int)$_SESSION['user_id'];
        $orderId = trim((string)($_POST['razorpay_order_id'] ?? ''));
        $paymentId = trim((string)($_POST['razorpay_payment_id'] ?? ''));
        $signature = trim((string)($_POST['razorpay_signature'] ?? ''));
        $txId = (int)($_POST['wallet_tx_id'] ?? 0);
        if ($orderId === '' || $paymentId === '' || $signature === '' || $txId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Missing payment verification details']);
            exit;
        }

        try {
            $service = new \App\Services\Gateway\RazorpayService();
            if (!$service->verifyPaymentSignature($orderId, $paymentId, $signature)) {
                echo json_encode(['success' => false, 'message' => 'Invalid payment signature']);
                exit;
            }

            $this->db->beginTransaction();
            try {
                $tx = $this->db->fetchOne("SELECT * FROM wallet_transactions WHERE id = ? AND user_id = ? LIMIT 1 FOR UPDATE", [$txId, $userId]);
                if (!$tx) {
                    $this->db->rollBack();
                    echo json_encode(['success' => false, 'message' => 'Top-up request not found']);
                    exit;
                }
                if (($tx['reference_type'] ?? '') !== 'topup_request') {
                    $this->db->rollBack();
                    echo json_encode(['success' => false, 'message' => 'Invalid top-up transaction']);
                    exit;
                }
                if (($tx['status'] ?? '') === 'completed') {
                    $this->db->commit();
                    echo json_encode(['success' => true, 'message' => 'Wallet already credited (idempotent).', 'new_balance' => (float)$tx['balance_after']]);
                    exit;
                }
                if (($tx['status'] ?? '') !== 'pending') {
                    $this->db->rollBack();
                    echo json_encode(['success' => false, 'message' => 'Top-up request is not pending']);
                    exit;
                }

                $amount = round((float)($tx['amount'] ?? 0), 2);
                $wallet = $this->db->fetchOne("SELECT points_balance FROM wallet_points WHERE user_id = ? LIMIT 1 FOR UPDATE", [$userId]);
                $before = (float)($wallet['points_balance'] ?? 0);
                $after = $before + $amount;

                $this->db->query(
                    "UPDATE wallet_points SET points_balance = points_balance + ?, total_earned = total_earned + ?, updated_at = NOW() WHERE user_id = ?",
                    [$amount, $amount, $userId]
                );
                $desc = (string)($tx['description'] ?? 'Wallet top-up via Razorpay');
                $desc .= ' | Verified payment_id=' . $paymentId . ' order_id=' . $orderId;
                $this->db->query(
                    "UPDATE wallet_transactions SET status='completed', balance_before=?, balance_after=?, description=?, updated_at=NOW() WHERE id=? AND user_id=? AND status='pending'",
                    [$before, $after, $desc, $txId, $userId]
                );

                $this->db->commit();
            } catch (\Throwable $e) {
                try { $this->db->rollBack(); } catch (\Throwable $ignored) {}
                throw $e;
            }

            $newBalance = (float)(new \App\Services\WalletService())->getBalance($userId);
            echo json_encode(['success' => true, 'message' => 'Payment verified and wallet credited successfully.', 'new_balance' => $newBalance]);
            exit;
        } catch (\Throwable $e) {
            error_log('WalletController::verifyTopup error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Server error while verifying payment']);
            exit;
        }
    }

    public function transactions()
    {
        @session_start();

        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $tid = (int)$this->tenantId();
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $filter = (string)($_GET['filter'] ?? 'all');
        $type = (string)($_GET['type'] ?? '');

        $where = "WHERE user_id = ?";
        $params = [$userId];
        if ($tid > 1) {
            $where .= " AND tenant_id = ?";
            $params[] = $tid;
        }

        if ($filter !== 'all') {
            $where .= " AND transaction_category = ?";
            $params[] = $filter;
        }

        if ($type) {
            $where .= " AND transaction_type = ?";
            $params[] = $type;
        }

        // Get transactions with pagination (ints only)
        $limit = (int)$limit;
        $offset = (int)$offset;
        $transactions = $this->db->fetchAll(
            "SELECT * FROM wallet_transactions $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset",
            $params
        );

        // Get total count
        $total = (int)($this->db->fetchOne(
            "SELECT COUNT(*) as count FROM wallet_transactions $where",
            $params
        )['count'] ?? 0);

        $totalPages = max(1, (int)ceil($total / $limit));

        $data = [
            'page_title' => 'Transaction History - APS Dream Home',
            'transactions' => $transactions,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'filter' => $filter,
            'type' => $type,
            'user_name' => $_SESSION['user_name'] ?? 'User'
        ];

        $this->layout = ($_SESSION['role'] ?? '') === 'associate' ? 'layouts/associate' : 'layouts/base';
        $this->render('wallet/transactions', $data);
    }

    /**
     * Associate-route role gate for methods shared with bare /wallet/*
     * (customer) routes: when the request URI is under /associate/, only
     * associate-family roles (or admin-panel roles) may proceed; bare
     * /wallet/* keeps the plain logged-in check. Data stays scoped by
     * session user_id either way — this closes portal-boundary drift
     * (e.g. a customer session rendering associate wallet pages).
     */
    private function guardAssociateRoute(): void
    {
        if (strpos($_SERVER['REQUEST_URI'] ?? '', '/associate/') === false) {
            return;
        }
        $role = (string)($_SESSION['role'] ?? '');
        if (!in_array($role, BaseController::ADMIN_ROLES, true)
            && !in_array($role, ['associate', 'senior_associate', 'associate_team_lead', 'agent', 'senior_agent'], true)) {
            header('Location: ' . BASE_URL . '/associate/login');
            exit;
        }
    }

    /**
     * Transfer to EMI Page
     */
    public function transferToEmi()
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }
        $this->guardAssociateRoute();

        $userId = (int)$_SESSION['user_id'];

        // Get wallet balance (auto-create if missing)
        $wallet = $this->db->fetchOne("SELECT * FROM wallet_points WHERE user_id = ? LIMIT 1", [$userId]);
        if (!$wallet) {
            $tid = (int)$this->tenantId();
            $this->db->insert('wallet_points', [
                'user_id' => $userId,
                'points_balance' => 0.00,
                'total_earned' => 0.00,
                'total_used' => 0.00,
                'total_transferred_to_emi' => 0.00,
                'referral_earnings' => 0.00,
                'commission_earnings' => 0.00,
                'bonus_earnings' => 0.00,
                'status' => 'active',
                'tenant_id' => $tid > 0 ? $tid : 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            $wallet = $this->db->fetchOne("SELECT * FROM wallet_points WHERE user_id = ? LIMIT 1", [$userId]);
        }

        // Get user's pending / overdue EMIs with rich booking & colony details.
        // Associates can also pay their clients' EMIs from their own wallet -
        // the money is debited from the payer and recorded against them.
        $emis = [];
        try {
            $role = (string)($_SESSION['role'] ?? '');
            $isAssoc = in_array($role, ['associate', 'senior_associate', 'associate_team_lead', 'agent', 'senior_agent'], true);
            $assocSql = $isAssoc
                ? " OR pb.associate_id = ? OR pb.associate_id IN (SELECT ap.id FROM associate_profiles ap WHERE ap.user_id = ?)"
                : "";
            $assocParams = $isAssoc ? [$userId, $userId] : [];

            $emis = $this->db->fetchAll("
                SELECT 
                    s.id,
                    s.booking_id,
                    s.installment_no AS emi_number,
                    s.amount,
                    (s.amount + COALESCE(s.late_fee, 0) + COALESCE(s.accrued_penalty, 0) - COALESCE(s.paid_amount, 0)) AS due_amount,
                    s.due_date,
                    s.status,
                    COALESCE(s.late_fee, 0) AS late_fee,
                    COALESCE(s.paid_amount, 0) AS paid_amount,
                    pb.booking_number,
                    pb.customer_name,
                    c.name AS colony_name,
                    p.plot_number,
                    CONCAT(COALESCE(c.name, 'APS Township'), ' - Plot #', COALESCE(p.plot_number, pb.plot_id, 'N/A')) AS property_name
                FROM booking_payment_schedules s
                JOIN plot_bookings pb ON pb.id = s.booking_id
                LEFT JOIN colonies c ON pb.colony_id = c.id
                LEFT JOIN plots p ON pb.plot_id = p.id
                WHERE (pb.customer_id = ? OR pb.user_id = ?{$assocSql})
                  AND s.status IN ('pending', 'overdue', 'partial')
                  AND s.deleted_at IS NULL
                ORDER BY s.due_date ASC
            ", array_merge([$userId, $userId], $assocParams));
        } catch (\Throwable $e) {
            error_log('WalletController emi fetch: ' . $e->getMessage());
        }

        $data = [
            'page_title' => 'Transfer to EMI - APS Dream Home',
            'wallet' => $wallet,
            'emis' => $emis,
            'user_name' => $_SESSION['user_name'] ?? 'User'
        ];

        $this->layout = ($_SESSION['role'] ?? '') === 'associate' ? 'layouts/associate' : 'layouts/base';
        $this->render('wallet/transfer_emi', $data, $this->layout);
    }

    /**
     * Process EMI Transfer
     */
    public function processEmiTransfer()
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }

        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Not logged in']);
            exit;
        }

        if (!$this->validateCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'message' => 'Session expired. Please reload and try again.']);
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $emiId = (int)($_POST['emi_id'] ?? 0);
        $amount = round(floatval($_POST['amount'] ?? 0), 2);

        if ($emiId <= 0 || $amount <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid transfer details']);
            exit;
        }

        try {
            // Verify EMI existence and status on the canonical ledger
            $emi = $this->db->fetchOne("
                SELECT s.*, pb.user_id as booking_user_id, pb.customer_id as booking_customer_id
                FROM booking_payment_schedules s
                JOIN plot_bookings pb ON pb.id = s.booking_id
                WHERE s.id = ? AND s.status IN ('pending', 'overdue', 'partial') AND s.deleted_at IS NULL
                LIMIT 1
            ", [$emiId]);

            if (!$emi) {
                echo json_encode(['success' => false, 'message' => 'EMI record not found or already settled']);
                exit;
            }

            $userRole = $_SESSION['role'] ?? '';
            $isAuthorized = ($emi['booking_customer_id'] == $userId || 
                             $emi['booking_user_id'] == $userId || 
                             $userRole === 'admin' || 
                             $userRole === 'associate');

            if (!$isAuthorized) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized to pay this EMI']);
                exit;
            }

            $dueAmount = (float)$emi['amount'] + (float)($emi['late_fee'] ?? 0) + (float)($emi['accrued_penalty'] ?? 0) - (float)($emi['paid_amount'] ?? 0);
            if ($amount > ($dueAmount + 0.05)) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Transfer amount cannot exceed remaining due: ₹' . number_format($dueAmount, 2)
                ]);
                exit;
            }

            $walletService = new \App\Services\WalletService();
            $result = $walletService->payEmiFromWallet($userId, $emiId, $amount);
            if (empty($result['success'])) {
                echo json_encode(['success' => false, 'message' => $result['message'] ?? 'Transfer failed']);
                exit;
            }

            // Unified Audit Log
            try {
                $this->db->query("
                    INSERT INTO user_activity_logs_unified (user_id, action, context, ip_address, created_at)
                    VALUES (?, 'wallet_emi_transfer', ?, ?, NOW())
                ", [$userId, json_encode([
                    'schedule_id' => $emiId,
                    'amount' => $amount,
                    'status' => $result['status'] ?? null,
                    'receipt' => $result['receipt'] ?? null,
                    'remaining' => max(0, $dueAmount - $amount)
                ]), $_SERVER['REMOTE_ADDR'] ?? '']);
            } catch (\Throwable $e) {}

            echo json_encode([
                'success' => true,
                'message' => '₹' . number_format($amount, 2) . ' transferred to EMI successfully' . (!empty($result['is_fully_paid']) ? ' (EMI Fully Settled)' : '')
            ]);
            exit;
        } catch (\Throwable $e) {
            try { $this->db->rollBack(); } catch (\Throwable $ignored) {}
            echo json_encode(['success' => false, 'message' => 'Transfer failed: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * Withdrawal Request Page
     */
    public function withdrawal()
    {
        @session_start();

        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }
        $this->guardAssociateRoute();

        $userId = (int)$_SESSION['user_id'];
        $tid = (int)$this->tenantId();
        $tenantSql = ($tid > 1) ? ' AND tenant_id = ?' : '';
        $tenantParams = ($tid > 1) ? [$tid] : [];

        // Pagination parameters
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 10;
        $offset = ($page - 1) * $perPage;

        // Get wallet balance
        $wallet = $this->db->fetchOne("SELECT * FROM wallet_points WHERE user_id = ?" . $tenantSql . " LIMIT 1", array_merge([$userId], $tenantParams));

        // Get bank accounts
        $bankAccounts = [];
        try {
            $bankAccounts = $this->db->fetchAll(
                "SELECT * FROM user_bank_accounts WHERE user_id = ? AND status = 'active'" . $tenantSql . " ORDER BY is_primary DESC",
                array_merge([$userId], $tenantParams)
            );
        } catch (\Throwable $e) {
            error_log('WalletController bank accounts: ' . $e->getMessage());
        }

        // Get withdrawal history with pagination
        $withdrawals = [];
        $totalWithdrawals = 0;
        try {
            $totalStmt = $this->db->fetchOne("SELECT COUNT(*) as cnt FROM withdrawal_requests WHERE user_id = ?" . $tenantSql, array_merge([$userId], $tenantParams));
            $totalWithdrawals = (int)($totalStmt['cnt'] ?? $totalStmt['COUNT(*)'] ?? 0);

            $withdrawals = $this->db->fetchAll(
                "SELECT * FROM withdrawal_requests WHERE user_id = ?" . $tenantSql . " ORDER BY created_at DESC LIMIT ? OFFSET ?",
                array_merge([$userId], $tenantParams, [$perPage, $offset])
            );
        } catch (\Throwable $e) {
            error_log('WalletController withdrawals: ' . $e->getMessage());
        }

        $totalPages = ceil($totalWithdrawals / $perPage);

        $data = [
            'wallet' => $wallet,
            'bankAccounts' => $bankAccounts,
            'withdrawals' => $withdrawals,
            'user_name' => $_SESSION['user_name'] ?? 'User',
            'page_title' => 'Withdrawal Request',
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $totalWithdrawals,
                'total_pages' => $totalPages,
                'offset' => $offset,
            ],
        ];

        $this->layout = ($_SESSION['role'] ?? '') === 'associate' ? 'layouts/associate' : 'layouts/base';
        $this->render('wallet/withdrawal', $data);
    }

    /**
     * Process Withdrawal Request
     */
    public function processWithdrawal()
    {
        @session_start();
        header('Content-Type: application/json');

        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Not logged in']);
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $bankAccountId = (int)($_POST['bank_account_id'] ?? 0);
        $amount = round((float)($_POST['amount'] ?? 0), 2);

        // S264: CSRF + atomicity. The form field exists but the fetch() builds
        // FormData by hand - the view now appends the token (withdrawal.php).
        if (!$this->validateCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'message' => 'Session expired. Please reload and try again.']);
            exit;
        }
        if ($amount <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid withdrawal amount']);
            exit;
        }

        $tid = (int)$this->tenantId();
        $tenantSql = '';
        $tenantParams = [];
        if ($tid > 1) {
            $tenantSql = ' AND tenant_id = ?';
            $tenantParams = [$tid];
        }

        try {
            $this->db->beginTransaction();
            // Lock the wallet row: concurrent double-clicks serialize here.
            $wallet = $this->db->fetchOne(
                "SELECT * FROM wallet_points WHERE user_id = ?" . $tenantSql . " LIMIT 1 FOR UPDATE",
                array_merge([$userId], $tenantParams)
            );

            if (!$wallet || (float)($wallet['points_balance'] ?? 0) < $amount) {
                $this->db->rollBack();
                echo json_encode(['success' => false, 'message' => 'Insufficient wallet balance']);
                exit;
            }

            // Get minimum withdrawal amount from config (schema: setting_key/setting_value)
            $minRow = $this->db->fetchOne(
                "SELECT setting_value FROM wallet_configuration WHERE setting_key = 'minimum_withdrawal'" . ($tid > 1 ? " AND (tenant_id = ? OR tenant_id = 1) ORDER BY (tenant_id = ?) DESC LIMIT 1" : " LIMIT 1"),
                $tid > 1 ? [$tid, $tid] : []
            );
            $minWithdrawal = isset($minRow['setting_value']) ? (float)$minRow['setting_value'] : 500;

            if ($amount < $minWithdrawal) {
                $this->db->rollBack();
                echo json_encode(['success' => false, 'message' => "Minimum withdrawal amount is Rs " . number_format($minWithdrawal, 2)]);
                exit;
            }

            // Verify bank account belongs to user
            $bankAccount = $this->db->fetchOne(
                "SELECT * FROM user_bank_accounts WHERE id = ? AND user_id = ? AND status = 'active'" . $tenantSql,
                array_merge([$bankAccountId, $userId], $tenantParams)
            );
            if (!$bankAccount) {
                $this->db->rollBack();
                echo json_encode(['success' => false, 'message' => 'Invalid bank account']);
                exit;
            }

            // Duplicate-submit guard (double click / retry)
            $recentDup = $this->db->fetchOne(
                "SELECT id FROM withdrawal_requests WHERE user_id = ? AND bank_account_id = ? AND amount = ? AND status = 'pending' AND created_at >= DATE_SUB(NOW(), INTERVAL 2 MINUTE)" . $tenantSql . " LIMIT 1",
                array_merge([$userId, $bankAccountId, $amount], $tenantParams)
            );
            if ($recentDup) {
                $this->db->rollBack();
                echo json_encode(['success' => true, 'message' => 'Withdrawal request already submitted (duplicate ignored).']);
                exit;
            }

            // Deduct at request time (admin approve only flips status; reject refunds)
            $newBalance = (float)$wallet['points_balance'] - $amount;
            $this->db->query(
                "UPDATE wallet_points SET points_balance = ?, total_used = total_used + ?, updated_at = NOW() WHERE user_id = ? AND points_balance >= ?" . $tenantSql,
                array_merge([$newBalance, $amount, $userId, $amount], $tenantParams)
            );

            // Create withdrawal request
            $withdrawalId = $this->db->insert('withdrawal_requests', [
                'user_id' => $userId,
                'bank_account_id' => $bankAccountId,
                'amount' => $amount,
                'status' => 'pending',
                'tenant_id' => $tid,
                'created_at' => date('Y-m-d H:i:s')
            ]);

            // Ledger row (real wallet_transactions schema)
            $this->db->insert('wallet_transactions', [
                'user_id' => $userId,
                'transaction_type' => 'debit',
                'transaction_category' => 'withdrawal',
                'amount' => $amount,
                'balance_before' => (float)$wallet['points_balance'],
                'balance_after' => $newBalance,
                'description' => 'Withdrawal to bank: ' . ($bankAccount['account_holder_name'] ?? '') . ' - ' . substr((string)($bankAccount['account_number'] ?? ''), -4),
                'reference_id' => (int)$withdrawalId,
                'reference_type' => 'withdrawal_request',
                'tenant_id' => $tid,
                'status' => 'completed',
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $this->db->commit();
            echo json_encode(['success' => true, 'message' => 'Withdrawal request submitted successfully']);
            exit;
        } catch (\Throwable $e) {
            try { $this->db->rollBack(); } catch (\Throwable $ignored) {}
            echo json_encode(['success' => false, 'message' => 'Withdrawal failed: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * Bank Account Management Page
     */
    public function bankAccounts()
    {
        @session_start();

        if (!isset($_SESSION['user_id'])) {
            $isAssociateRoute = (strpos($_SERVER['REQUEST_URI'] ?? '', '/associate/') !== false);
            header('Location: ' . BASE_URL . ($isAssociateRoute ? '/associate/login' : '/login'));
            exit;
        }
        $this->guardAssociateRoute();

        $userId = (int)$_SESSION['user_id'];
        $tid = (int)$this->tenantId();
        $tenantSql = ($tid > 1) ? ' AND tenant_id = ?' : '';
        $tenantParams = ($tid > 1) ? [$tid] : [];

        // Get bank accounts
        $bankAccounts = [];
        try {
            $bankAccounts = $this->db->fetchAll(
                "SELECT * FROM user_bank_accounts WHERE user_id = ?" . $tenantSql . " ORDER BY is_primary DESC, created_at DESC",
                array_merge([$userId], $tenantParams)
            );
        } catch (\Throwable $e) {
            error_log('WalletController bank accounts list: ' . $e->getMessage());
        }

        $data = [
            'page_title' => 'Bank Accounts - APS Dream Home',
            'bankAccounts' => $bankAccounts,
            'user_name' => $_SESSION['user_name'] ?? 'User'
        ];

        $isAssociate = in_array($_SESSION['role'] ?? '', ['associate', 'agent'], true) || (strpos($_SERVER['REQUEST_URI'] ?? '', '/associate/') !== false);
        $this->layout = $isAssociate ? 'layouts/associate' : 'layouts/base';
        $this->render('wallet/bank_accounts', $data);
    }

    /**
     * Add Bank Account
     */
    public function addBankAccount()
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }

        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Not logged in']);
            exit;
        }

        if (!$this->validateCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'message' => 'Session expired. Please reload and try again.']);
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $bankName = trim($_POST['bank_name'] ?? '');
        $accountNumber = trim($_POST['account_number'] ?? '');
        $ifscCode = strtoupper(trim($_POST['ifsc_code'] ?? ''));
        $accountHolder = trim($_POST['account_holder'] ?? '');
        $accountHolderName = trim($_POST['account_holder_name'] ?? $accountHolder);
        $branchName = trim($_POST['branch_name'] ?? '');
        $accountType = trim($_POST['account_type'] ?? 'savings');
        $isPrimary = !empty($_POST['is_primary']) ? 1 : 0;

        if (empty($bankName) || empty($accountNumber) || empty($ifscCode) || empty($accountHolderName)) {
            echo json_encode(['success' => false, 'message' => 'All required fields must be filled']);
            exit;
        }

        if (!preg_match('/^[0-9]{9,18}$/', $accountNumber)) {
            echo json_encode(['success' => false, 'message' => 'Account number must be between 9 and 18 digits']);
            exit;
        }

        if (strlen($ifscCode) < 8 || strlen($ifscCode) > 15) {
            echo json_encode(['success' => false, 'message' => 'Please enter a valid IFSC code']);
            exit;
        }

        try {
            // Check for duplicate account number for this user
            $existing = $this->db->fetchOne(
                "SELECT id FROM user_bank_accounts WHERE user_id = ? AND account_number = ? LIMIT 1",
                [$userId, $accountNumber]
            );
            if ($existing) {
                echo json_encode(['success' => false, 'message' => 'This account number is already registered']);
                exit;
            }

            // If user has no existing bank account, make this the primary account
            $hasAccount = $this->db->fetchOne("SELECT id FROM user_bank_accounts WHERE user_id = ? LIMIT 1", [$userId]);
            if (!$hasAccount) {
                $isPrimary = 1;
            }

            // If setting as primary, unset other primary accounts
            $tid = (int)$this->tenantId();
            if ($isPrimary) {
                $this->db->query("UPDATE user_bank_accounts SET is_primary = 0 WHERE user_id = ?", [$userId]);
            }

            // Add bank account
            $this->db->insert('user_bank_accounts', [
                'user_id' => $userId,
                'bank_name' => $bankName,
                'account_number' => $accountNumber,
                'ifsc_code' => $ifscCode,
                'account_holder' => $accountHolderName,
                'account_holder_name' => $accountHolderName,
                'branch_name' => $branchName,
                'account_type' => in_array($accountType, ['savings', 'current', 'joint']) ? $accountType : 'savings',
                'is_primary' => $isPrimary ? 1 : 0,
                'status' => 'active',
                'tenant_id' => $tid > 0 ? $tid : 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            // Audit log
            try {
                $this->db->query("
                    INSERT INTO user_activity_logs_unified (user_id, action, context, ip_address, created_at)
                    VALUES (?, 'bank_account_added', ?, ?, NOW())
                ", [$userId, json_encode(['bank_name' => $bankName, 'account_last4' => substr($accountNumber, -4)]), $_SERVER['REMOTE_ADDR'] ?? '']);
            } catch (\Throwable $e) {}

            echo json_encode(['success' => true, 'message' => 'Bank account added successfully']);
            exit;
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Failed to add bank account: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * Set bank account as primary (AJAX)
     */
    public function setPrimaryBank()
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }

        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Not logged in']);
            exit;
        }

        if (!$this->validateCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'message' => 'Session expired. Please reload and try again.']);
            exit;
        }

        $userId = $_SESSION['user_id'];
        $accountId = (int)($_POST['account_id'] ?? 0);

        if ($accountId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid account ID']);
            exit;
        }

        try {
            $account = $this->db->fetchOne("SELECT id FROM user_bank_accounts WHERE id = ? AND user_id = ?", [$accountId, $userId]);
            if (!$account) {
                echo json_encode(['success' => false, 'message' => 'Bank account not found or access denied']);
                exit;
            }

            $this->db->query("UPDATE user_bank_accounts SET is_primary = 0 WHERE user_id = ?", [$userId]);
            $this->db->query("UPDATE user_bank_accounts SET is_primary = 1 WHERE id = ? AND user_id = ?", [$accountId, $userId]);

            // Audit log
            try {
                $this->db->query("
                    INSERT INTO user_activity_logs_unified (user_id, action, context, ip_address, created_at)
                    VALUES (?, 'bank_account_primary_set', ?, ?, NOW())
                ", [$userId, json_encode(['account_id' => $accountId]), $_SERVER['REMOTE_ADDR'] ?? '']);
            } catch (\Throwable $e) {}

            echo json_encode(['success' => true, 'message' => 'Primary account updated successfully']);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Failed: ' . $e->getMessage()]);
        }
        exit;
    }

    /**
     * Delete bank account (AJAX)
     */
    public function deleteBankAccount()
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }

        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Not logged in']);
            exit;
        }

        if (!$this->validateCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'message' => 'Session expired. Please reload and try again.']);
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $accountId = (int)($_POST['account_id'] ?? 0);

        if ($accountId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid account ID']);
            exit;
        }

        try {
            // Guard: check if bank account belongs to user
            $target = $this->db->fetchOne("SELECT id, is_primary FROM user_bank_accounts WHERE id = ? AND user_id = ?", [$accountId, $userId]);
            if (!$target) {
                echo json_encode(['success' => false, 'message' => 'Bank account not found or access denied']);
                exit;
            }

            // Guard: prevent deleting bank account tied to pending withdrawals
            $pendingWithdrawal = $this->db->fetchOne(
                "SELECT id FROM withdrawal_requests WHERE bank_account_id = ? AND status = 'pending' LIMIT 1",
                [$accountId]
            );
            if ($pendingWithdrawal) {
                echo json_encode(['success' => false, 'message' => 'Cannot delete a bank account with an active pending withdrawal request']);
                exit;
            }

            $wasPrimary = ((int)($target['is_primary'] ?? 0) === 1);

            $this->db->query("DELETE FROM user_bank_accounts WHERE id = ? AND user_id = ?", [$accountId, $userId]);

            // If deleted account was primary, auto-promote next available active account
            if ($wasPrimary) {
                $nextPrimary = $this->db->fetchOne(
                    "SELECT id FROM user_bank_accounts WHERE user_id = ? AND status = 'active' ORDER BY is_primary DESC, id DESC LIMIT 1",
                    [$userId]
                );
                if ($nextPrimary) {
                    $this->db->query("UPDATE user_bank_accounts SET is_primary = 1 WHERE id = ?", [$nextPrimary['id']]);
                }
            }

            // Audit log
            try {
                $this->db->query("
                    INSERT INTO user_activity_logs_unified (user_id, action, context, ip_address, created_at)
                    VALUES (?, 'bank_account_deleted', ?, ?, NOW())
                ", [$userId, json_encode(['account_id' => $accountId, 'was_primary' => $wasPrimary]), $_SERVER['REMOTE_ADDR'] ?? '']);
            } catch (\Throwable $e) {}

            echo json_encode(['success' => true, 'message' => 'Bank account deleted successfully']);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Failed to delete: ' . $e->getMessage()]);
        }
        exit;
    }

    /**
     * Update bank account (AJAX)
     */
    public function updateBankAccount()
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }

        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Not logged in']);
            exit;
        }

        if (!$this->validateCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'message' => 'Session expired. Please reload and try again.']);
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $bankId = (int)($_POST['bank_id'] ?? 0);
        $bankName = trim($_POST['bank_name'] ?? '');
        $accountNumber = trim($_POST['account_number'] ?? '');
        $ifscCode = strtoupper(trim($_POST['ifsc_code'] ?? ''));
        $accountHolder = trim($_POST['account_holder'] ?? '');
        $accountHolderName = trim($_POST['account_holder_name'] ?? $accountHolder);
        $branchName = trim($_POST['branch_name'] ?? '');
        $accountType = trim($_POST['account_type'] ?? 'savings');

        if ($bankId <= 0 || empty($bankName) || empty($accountNumber) || empty($ifscCode) || empty($accountHolderName)) {
            echo json_encode(['success' => false, 'message' => 'All required fields must be filled']);
            exit;
        }

        if (!preg_match('/^[0-9]{9,18}$/', $accountNumber)) {
            echo json_encode(['success' => false, 'message' => 'Account number must be between 9 and 18 digits']);
            exit;
        }

        if (strlen($ifscCode) < 8 || strlen($ifscCode) > 15) {
            echo json_encode(['success' => false, 'message' => 'Please enter a valid IFSC code']);
            exit;
        }

        $validAccountType = in_array($accountType, ['savings', 'current', 'joint']) ? $accountType : 'savings';

        try {
            // Verify ownership
            $existing = $this->db->fetchOne("SELECT id FROM user_bank_accounts WHERE id = ? AND user_id = ?", [$bankId, $userId]);
            if (!$existing) {
                echo json_encode(['success' => false, 'message' => 'Bank account not found or access denied']);
                exit;
            }

            // Check if updated account number conflicts with another bank account of the same user
            $conflict = $this->db->fetchOne(
                "SELECT id FROM user_bank_accounts WHERE user_id = ? AND account_number = ? AND id != ? LIMIT 1",
                [$userId, $accountNumber, $bankId]
            );
            if ($conflict) {
                echo json_encode(['success' => false, 'message' => 'Another account with this account number already exists']);
                exit;
            }

            // Update bank details
            $this->db->query("
                UPDATE user_bank_accounts 
                SET bank_name = ?, account_number = ?, ifsc_code = ?, account_holder = ?, account_holder_name = ?, branch_name = ?, account_type = ?, updated_at = NOW()
                WHERE id = ? AND user_id = ?
            ", [$bankName, $accountNumber, $ifscCode, $accountHolderName, $accountHolderName, $branchName, $validAccountType, $bankId, $userId]);

            // Log activity
            try {
                $this->db->query("
                    INSERT INTO user_activity_logs_unified (user_id, action, context, ip_address, created_at)
                    VALUES (?, 'bank_account_updated', ?, ?, NOW())
                ", [$userId, json_encode([
                    'bank_id' => $bankId,
                    'bank_name' => $bankName,
                    'account_last4' => substr($accountNumber, -4)
                ]), $_SERVER['REMOTE_ADDR'] ?? '']);
            } catch (\Throwable $e) {}

            echo json_encode(['success' => true, 'message' => 'Bank account updated successfully']);
            exit;
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Failed to update: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * Referral Network Page
     */
    public function referralNetwork()
    {
        @session_start();

        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $userId = $_SESSION['user_id'];
        $directReferrals = [];

        try {
            // Get direct referrals
            $directReferrals = $this->db->fetchAll(
                "SELECT u.*, rr.reward_amount, rr.created_at as referral_date 
                FROM users u 
                LEFT JOIN referral_rewards rr ON u.id = rr.referred_id AND rr.referrer_id = ?
                WHERE u.referred_by = ? 
                ORDER BY u.created_at DESC",
                [$userId, $userId]
            );
        } catch (\Throwable $e) {
            // Gracefully handle dropped/missing table
            error_log($e->getMessage());
            $directReferrals = [];
        }

        // Get referral earnings
        $referralEarnings = $this->db->fetchOne(
            "SELECT 
                COUNT(*) as total_referrals,
                SUM(reward_amount) as total_earnings,
                COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as today_referrals
            FROM referral_rewards 
            WHERE referrer_id = ? AND status = 'credited'",
            [$userId]
        );

        $data = [
            'page_title' => 'Referral Network - APS Dream Home',
            'directReferrals' => $directReferrals,
            'referralEarnings' => $referralEarnings,
            'user_name' => $_SESSION['user_name'] ?? 'User',
            'user_referral_code' => $this->db->fetchOne("SELECT referral_code FROM users WHERE id = ?", [$userId])['referral_code'] ?? ''
        ];

        $this->layout = ($_SESSION['role'] ?? '') === 'associate' ? 'layouts/associate' : 'layouts/base';
        $this->render('wallet/referral_network', $data);
    }

    /**
     * Wallet Analytics Page
     */
    public function analytics()
    {
        @session_start();

        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $userId = $_SESSION['user_id'];

        // Get wallet
        $wallet = $this->db->fetchOne("SELECT * FROM wallet_points WHERE user_id = ? LIMIT 1", [$userId]);

        // Get monthly earnings (last 6 months)
        $monthlyEarnings = $this->db->fetchAll(
            "SELECT 
                DATE_FORMAT(created_at, '%Y-%m') as month,
                SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as credits,
                SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as debits
            FROM wallet_transactions 
            WHERE user_id = ? 
            AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY month DESC",
            [$userId]
        );

        // Get earnings by category
        $earningsByCategory = $this->db->fetchAll(
            "SELECT 
                transaction_category,
                SUM(amount) as total
            FROM wallet_transactions 
            WHERE user_id = ? AND transaction_type = 'credit'
            GROUP BY transaction_category",
            [$userId]
        );

        $data = [
            'page_title' => 'Wallet Analytics - APS Dream Home',
            'wallet' => $wallet,
            'monthlyEarnings' => $monthlyEarnings,
            'earningsByCategory' => $earningsByCategory,
            'user_name' => $_SESSION['user_name'] ?? 'User'
        ];

        $this->layout = ($_SESSION['role'] ?? '') === 'associate' ? 'layouts/associate' : 'layouts/base';
        $this->render('wallet/analytics', $data);
    }

    /**
     * Associate Wallet Dashboard
     */
    public function associateWallet()
    {
        @session_start();

        $associateId = $_SESSION['user_id'] ?? $_SESSION['associate_id'] ?? null;
        if (!$associateId) {
            header('Location: ' . BASE_URL . '/associate/login');
            exit;
        }
        $this->guardAssociateRoute();

        // Get wallet information (using associate_id as user_id)
        $wallet = $this->db->fetchOne("SELECT * FROM wallet_points WHERE user_id = ? LIMIT 1", [$associateId]);

        if (!$wallet) {
            // Create wallet if not exists
            $tid = (int)$this->tenantId();
            $this->db->insert('wallet_points', [
                'user_id' => $associateId,
                'points_balance' => 0.00,
                'total_earned' => 0.00,
                'total_used' => 0.00,
                'total_transferred_to_emi' => 0.00,
                'referral_earnings' => 0.00,
                'commission_earnings' => 0.00,
                'bonus_earnings' => 0.00,
                'status' => 'active',
                'tenant_id' => $tid,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            $wallet = $this->db->fetchOne("SELECT * FROM wallet_points WHERE user_id = ? LIMIT 1", [$associateId]);
        }

        // Get recent transactions
        $recentTransactions = $this->db->fetchAll(
            "SELECT * FROM wallet_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 10",
            [$associateId]
        );

        // Get commission earnings from mlm_commission_ledger
        $commissionStats = $this->db->fetchOne(
            "SELECT 
                COUNT(*) as total_commissions,
                COALESCE(SUM(amount), 0) as total_earned
            FROM mlm_commission_ledger 
            WHERE beneficiary_user_id = ? AND status IN ('paid','approved')",
            [$associateId]
        );

        // Get network stats
        $networkStats = $this->db->fetchOne(
            "SELECT 
                (SELECT COUNT(*) FROM network_tree WHERE parent_id = ?) as direct_referrals,
                (SELECT COUNT(*) FROM network_tree WHERE associate_id = ? OR parent_id = ?) as network_size",
            [$associateId, $associateId, $associateId]
        );

        $config = [];
        try {
            // Get wallet configuration
            $config = $this->db->fetchAll("SELECT * FROM wallet_configuration");
        } catch (\Throwable $e) {
        // Gracefully handle dropped table ref
        error_log($e->getMessage());
        }
        $walletConfig = [];
        foreach ($config as $item) {
            $walletConfig[$item['setting_key']] = $item['setting_value'];
        }

        $userReferralCode = '';
        try {
            $userData = $this->db->fetchOne("SELECT referral_code FROM users WHERE id = ?", [$associateId]);
            $userReferralCode = $userData['referral_code'] ?? '';
        } catch (\Throwable $e) { error_log('WalletController exception: ' . $e->getMessage()); }

        $data = [
            'wallet' => $wallet,
            'recentTransactions' => $recentTransactions,
            'commissionStats' => $commissionStats,
            'networkStats' => $networkStats,
            'referralStats' => ['total_referrals' => $networkStats['direct_referrals'] ?? 0],
            'config' => $walletConfig,
            'user_name' => $_SESSION['associate_name'] ?? $_SESSION['user_name'] ?? 'Associate',
            'user_email' => $_SESSION['associate_email'] ?? $_SESSION['user_email'] ?? '',
            'user_referral_code' => $userReferralCode,
            'referral_code' => $userReferralCode,
            'is_associate' => true,
            'page_title' => 'Wallet Dashboard - Associate'
        ];

        $this->layout = 'layouts/associate';
        $this->render('wallet/dashboard', $data);
    }
}
