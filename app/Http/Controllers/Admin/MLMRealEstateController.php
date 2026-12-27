<?php
namespace App\Http\Controllers\Admin;
use App\Core\Database\Database;
use App\Services\MLM\MLMNetworkService;
use App\Services\MLM\RERAComplianceService;
use App\Services\MLM\DailyCappingService;
use App\Services\MLM\LeadershipSalaryService;
use App\Services\Booking\BookingComplianceService;
use App\Services\Notification\BookingNotificationService;

class MLMRealEstateController extends \App\Http\Controllers\Admin\AdminController
{
    use \App\Traits\TenantAwareTrait;

    public function dashboard()
    {
        $this->requireAdmin();
        try {
            $db = Database::getInstance()->getConnection();
            
            $stats = [];
            $stats['total_networkers'] = $db->query("SELECT COUNT(*) as c FROM users WHERE onboarding_track = 'networker'")->fetch()['c'] ?? 0;
            $stats['total_consultants'] = $db->query("SELECT COUNT(*) as c FROM users WHERE onboarding_track = 'free_consultant'")->fetch()['c'] ?? 0;
            $stats['total_plots'] = $db->query("SELECT COUNT(*) as c FROM plots")->fetch()['c'] ?? 0;
            $stats['available_plots'] = $db->query("SELECT COUNT(*) as c FROM plots WHERE status = 'available'")->fetch()['c'] ?? 0;
            $stats['pending_rera'] = $db->query("SELECT COUNT(*) as c FROM rera_requests WHERE status = 'pending'")->fetch()['c'] ?? 0;
            $stats['active_salaries'] = $db->query("SELECT COUNT(*) as c FROM salary_tracker WHERE status = 'active'")->fetch()['c'] ?? 0;
            $stats['total_bookings'] = $db->query("SELECT COUNT(*) as c FROM bookings WHERE status NOT IN ('cancelled')")->fetch()['c'] ?? 0;
            $stats['pending_bookings'] = $db->query("SELECT COUNT(*) as c FROM bookings WHERE status = 'pending'")->fetch()['c'] ?? 0;
            $stats['booked_plots'] = $db->query("SELECT COUNT(*) as c FROM plots WHERE status IN ('booked','hold')")->fetch()['c'] ?? 0;
            $stats['total_commission_paid'] = $db->query("SELECT COALESCE(SUM(amount),0) as c FROM mlm_commission_ledger WHERE status = 'paid'")->fetch()['c'] ?? 0;
            $stats['total_revenue'] = $db->query("SELECT COALESCE(SUM(amount),0) as c FROM bookings WHERE status IN ('confirmed','completed')")->fetch()['c'] ?? 0;
            
            $recentBookings = $db->query("SELECT b.*, u.name as agent_name FROM bookings b LEFT JOIN users u ON u.id = b.associate_id ORDER BY b.created_at DESC LIMIT 10")->fetchAll(\PDO::FETCH_ASSOC);
            
            $dailyCapData = ['flushed' => 0]; // retained_earnings has no amount/retention_reason columns
            
        } catch (\Throwable $e) {
            $stats = ['total_networkers'=>0,'total_consultants'=>0,'total_plots'=>0,'available_plots'=>0,'pending_rera'=>0,'active_salaries'=>0,'total_bookings'=>0];
            $recentBookings = [];
            $dailyCapData = ['flushed'=>0];
        }
        
        $this->render('admin/mlm-realestate/dashboard', [
            'page_title' => 'MLM & Real Estate Enterprise Dashboard',
            'stats' => $stats,
            'recent_bookings' => $recentBookings,
            'daily_cap_flushed' => $dailyCapData['flushed'],
        ]);
    }
    
    public function packages()
    {
        $this->requireAdmin();
        try {
            $db = Database::getInstance()->getConnection();
            $packages = $db->query("SELECT * FROM packages ORDER BY price ASC")->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $packages = [];
        }
        $this->render('admin/mlm-realestate/packages', ['page_title' => 'Networker Packages', 'packages' => $packages]);
    }
    
    public function savePackage()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { $this->validateCsrfOrFail();
            try {
                $db = Database::getInstance()->getConnection();
                $id = (int)($_POST['id'] ?? 0);
                $data = [
                    'name' => $_POST['name'],
                    'price' => ($_POST['price'] ?? '') === '' ? null : (float)$_POST['price'],
                    'direct_reward' => ($_POST['direct_reward'] ?? '') === '' ? null : (float)$_POST['direct_reward'],
                    'level_reward' => ($_POST['level_reward'] ?? '') === '' ? null : (float)$_POST['level_reward'],
                    'daily_capping' => ($_POST['daily_capping'] ?? '') === '' ? null : (float)$_POST['daily_capping'],
                    'description' => $_POST['description'] ?? '',
                    'is_active' => (int)($_POST['is_active'] ?? 1),
                ];
                if ($id > 0) {
                    $stmt = $db->prepare("UPDATE packages SET name=?, price=?, direct_reward=?, level_reward=?, daily_capping=?, description=?, is_active=? WHERE id=? AND tenant_id=?");
                    $stmt->execute([$data['name'], $data['price'], $data['direct_reward'], $data['level_reward'], $data['daily_capping'], $data['description'], $data['is_active'], $id, $this->tenantId()]);
                } else {
                    $stmt = $db->prepare("INSERT INTO packages (name, price, direct_reward, level_reward, daily_capping, description, is_active, tenant_id) VALUES (?,?,?,?,?,?,?,?)");
                    $stmt->execute([$data['name'], $data['price'], $data['direct_reward'], $data['level_reward'], $data['daily_capping'], $data['description'], $data['is_active'], $this->tenantId()]);
                }
                $_SESSION['success'] = 'Package saved successfully';
            } catch (\Throwable $e) {
                $_SESSION['error'] = 'Error: ' . $e->getMessage();
            }
        }
        header('Location: ' . BASE_URL . '/admin/mlm-realestate/packages');
        exit;
    }
    
    public function networkers()
    {
        $this->requireAdmin();
        try {
            $db = Database::getInstance()->getConnection();
            // Canonical wallet is wallet_points (user_wallets is dead since S476).
            $networkers = $db->query("SELECT u.*, p.name as package_name, uw.points_balance as wallet_balance,
                (SELECT COUNT(*) FROM mlm_network_tree mnt2 WHERE mnt2.parent_id = mnt.id) as downline_count
                FROM users u 
                LEFT JOIN packages p ON p.id = u.current_package_id
                LEFT JOIN wallet_points uw ON uw.user_id = u.id
                LEFT JOIN mlm_network_tree mnt ON mnt.associate_id = u.id
                WHERE u.onboarding_track = 'networker'
                ORDER BY u.created_at DESC")->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $networkers = [];
        }
        $this->render('admin/mlm-realestate/networkers', ['page_title' => 'Networkers', 'networkers' => $networkers]);
    }
    
    public function freeConsultants()
    {
        $this->requireAdmin();
        try {
            $db = Database::getInstance()->getConnection();
            $consultants = $db->query("SELECT u.*, uw.balance as wallet_balance, u.cumulative_sales, u.associate_payout_slab
                FROM users u 
                LEFT JOIN user_wallets uw ON uw.user_id = u.id AND uw.user_type = 'associate'
                WHERE u.onboarding_track = 'free_consultant'
                ORDER BY u.created_at DESC")->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $consultants = [];
        }
        $this->render('admin/mlm-realestate/free_consultants', ['page_title' => 'Free Consultants', 'consultants' => $consultants]);
    }
    
    public function reraRequests()
    {
        $this->requireAdmin();
        try {
            $reraService = new RERAComplianceService();
            $requests = $reraService->getPendingRequests();
            
            $db = Database::getInstance()->getConnection();
            try {
                $allRequests = $db->query("SELECT r.*, u.name as user_name, u.email as user_email, u.is_rera_approved 
                    FROM rera_requests r JOIN users u ON u.id = r.user_id ORDER BY r.created_at DESC LIMIT 50")->fetchAll(\PDO::FETCH_ASSOC);
            } catch (\Throwable $e) {
            // Gracefully handle dropped table ref
            error_log($e->getMessage());
            }
        } catch (\Throwable $e) {
            $allRequests = [];
        }
        $this->render('admin/mlm-realestate/rera_requests', ['page_title' => 'RERA Compliance', 'requests' => $allRequests]);
    }
    
    public function approveRERA()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { $this->validateCsrfOrFail();
            $id = (int)($_POST['id'] ?? 0);
            $reraNumber = $_POST['rera_number'] ?? '';
            if ($id && $reraNumber) {
                $reraService = new RERAComplianceService();
                $result = $reraService->approveRERA($id, $reraNumber, $_SESSION['admin_id'] ?? 0);
                if ($result['success']) {
                    $_SESSION['success'] = $result['message'];
                } else {
                    $_SESSION['error'] = $result['message'];
                }
            }
        }
        header('Location: ' . BASE_URL . '/admin/mlm-realestate/rera');
        exit;
    }
    
    public function plotsInventory()
    {
        $this->requireAdmin();
        try {
            $db = Database::getInstance()->getConnection();
            $block = $_GET['block'] ?? '';
            $status = $_GET['status'] ?? '';
            
            $sql = "SELECT * FROM plots WHERE 1=1";
            $params = [];
            if ($block) { $sql .= " AND block = ?"; $params[] = $block; }
            if ($status) { $sql .= " AND status = ?"; $params[] = $status; }
            $sql .= " ORDER BY block, plot_number LIMIT 300";
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $plots = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            $blocks = $db->query("SELECT DISTINCT block FROM plots ORDER BY block")->fetchAll(\PDO::FETCH_COLUMN);
            $statusSummary = $db->query("SELECT status, COUNT(*) as cnt FROM plots GROUP BY status")->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $plots = []; $blocks = []; $statusSummary = [];
        }
        $this->render('admin/mlm-realestate/plots', [
            'page_title' => 'Plot Inventory',
            'plots' => $plots,
            'blocks' => $blocks,
            'status_summary' => $statusSummary,
        ]);
    }
    
    public function bookings()
    {
        $this->requireAdmin();
        try {
            $db = Database::getInstance()->getConnection();
            $bookings = $db->query("SELECT b.*, u.name as agent_name, 
                JSON_UNQUOTE(JSON_EXTRACT(b.notes, '$.plot_id')) as plot_ref,
                JSON_UNQUOTE(JSON_EXTRACT(b.notes, '$.payment_mode')) as payment_mode
                FROM bookings b 
                LEFT JOIN users u ON u.id = b.associate_id 
                ORDER BY b.created_at DESC LIMIT 50")->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $bookings = [];
        }
        $this->render('admin/mlm-realestate/bookings', ['page_title' => 'Bookings', 'bookings' => $bookings]);
    }
    
    public function bookingDetail(int $id)
    {
        $this->requireAdmin();
        try {
            $bookingService = new BookingComplianceService();
            $status = $bookingService->getBookingStatus($id);
        } catch (\Throwable $e) {
            $status = ['error' => $e->getMessage()];
        }
        $this->render('admin/mlm-realestate/booking_detail', ['page_title' => 'Booking Details', 'status' => $status]);
    }
    
    public function recordPayment()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { $this->validateCsrfOrFail();
            $bookingId = (int)($_POST['booking_id'] ?? 0);
            $amount = (float)($_POST['amount'] ?? 0);
            $mode = $_POST['mode'] ?? 'cash';
            if ($bookingId > 0 && $amount > 0) {
                $bookingService = new BookingComplianceService();
                $result = $bookingService->recordPayment($bookingId, $amount, $mode);
                if ($result['success']) {
                    $_SESSION['success'] = 'Payment recorded';
                } else {
                    $_SESSION['error'] = 'Error: ' . ($result['error'] ?? '');
                }
            }
        }
        header('Location: ' . BASE_URL . '/admin/mlm-realestate/bookings');
        exit;
    }
    
    public function salaryTracker()
    {
        $this->requireAdmin();
        try {
            $db = Database::getInstance()->getConnection();
            $trackers = $db->query("SELECT st.*, u.name as user_name, u.email 
                FROM salary_tracker st 
                JOIN users u ON u.id = st.user_id 
                ORDER BY st.created_at DESC LIMIT 50")->fetchAll(\PDO::FETCH_ASSOC);
            
            $activeCount = 0; $totalMonthly = 0;
            foreach ($trackers as $t) {
                if ($t['status'] === 'active') { $activeCount++; $totalMonthly += (float)$t['monthly_payout']; }
            }
        } catch (\Throwable $e) {
            $trackers = []; $activeCount = 0; $totalMonthly = 0;
        }
        $this->render('admin/mlm-realestate/salary_tracker', [
            'page_title' => 'Leadership Salary Tracker',
            'trackers' => $trackers,
            'active_count' => $activeCount,
            'total_monthly' => $totalMonthly,
        ]);
    }
    
    public function registerNetworker()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { $this->validateCsrfOrFail();
            $name = $_POST['name'] ?? '';
            $email = $_POST['email'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $packageId = (int)($_POST['package_id'] ?? 0);
            $sponsorId = !empty($_POST['sponsor_id']) ? (int)$_POST['sponsor_id'] : null;
            
            if ($name && $email && $packageId) {
                $mlmService = new MLMNetworkService();
                $result = $mlmService->registerNetworker(['name'=>$name,'email'=>$email,'phone'=>$phone], $packageId, $sponsorId);
                if ($result['success']) {
                    $_SESSION['success'] = $result['message'] ?? ($result['error'] ?? 'Registration failed');
                } else {
                    $_SESSION['error'] = $result['message'] ?? ($result['error'] ?? 'Registration failed');
                }
            }
        }
        header('Location: ' . BASE_URL . '/admin/mlm-realestate/networkers');
        exit;
    }
    
    public function registerConsultant()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { $this->validateCsrfOrFail();
            $name = $_POST['name'] ?? '';
            $email = $_POST['email'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $sponsorId = !empty($_POST['sponsor_id']) ? (int)$_POST['sponsor_id'] : null;
            if ($name && $email) {
                $mlmService = new MLMNetworkService();
                $result = $mlmService->registerFreeConsultant(['name'=>$name,'email'=>$email,'phone'=>$phone], $sponsorId);
                if ($result['success']) {
                    $_SESSION['success'] = $result['message'] ?? ($result['error'] ?? 'Registration failed');
                } else {
                    $_SESSION['error'] = $result['message'] ?? ($result['error'] ?? 'Registration failed');
                }
            }
        }
        header('Location: ' . BASE_URL . '/admin/mlm-realestate/free-consultants');
        exit;
    }
    
    public function processCommission()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { $this->validateCsrfOrFail();
            $agentId = (int)($_POST['agent_id'] ?? 0);
            $bookingId = (int)($_POST['booking_id'] ?? 0);
            $saleAmount = (float)($_POST['sale_amount'] ?? 0);
            if ($agentId > 0 && $saleAmount > 0) {
                $reraService = new RERAComplianceService();
                $result = $reraService->processCommissionWithRERA($agentId, $bookingId, $saleAmount);
                if ($result['success']) {
                    $_SESSION['success'] = $result['message'] ?? ($result['error'] ?? '');
                } else {
                    $_SESSION['error'] = $result['message'] ?? ($result['error'] ?? '');
                }
            }
        }
        header('Location: ' . BASE_URL . '/admin/mlm-realestate/bookings');
        exit;
    }
    
    public function evaluateSalary()
    {
        $this->requireAdmin();
        $userId = (int)($_GET['user_id'] ?? 0);
        if ($userId > 0) {
            $salaryService = new LeadershipSalaryService();
            $result = $salaryService->evaluateTargets($userId);
            $_SESSION['success'] = 'Evaluated: ' . json_encode($result);
        }
        header('Location: ' . BASE_URL . '/admin/mlm-realestate/salary');
        exit;
    }
    
    public function runCron()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        try {
            $bookingService = new BookingComplianceService();
            $tokenResult = $bookingService->enforceTokenRule();
            
            $salaryService = new LeadershipSalaryService();
            $salaryResult = $salaryService->processMonthlyPayouts();
            
            $_SESSION['success'] = "Token compliance: {$tokenResult['released_plots']} released. Salary: {$salaryResult['processed']} processed.";
        } catch (\Throwable $e) {
            $_SESSION['error'] = 'Cron error: ' . $e->getMessage();
        }
        header('Location: ' . BASE_URL . '/admin/mlm-realestate');
        exit;
    }
    
    public function createBooking()
    {
        $this->requireAdmin();
        $db = Database::getInstance()->getConnection();
        try {
            $users = $db->query("SELECT id, name FROM users WHERE onboarding_track IN ('networker','free_consultant') AND status = 'active' ORDER BY name")->fetchAll(\PDO::FETCH_ASSOC);
            $plots = $db->query("SELECT id, plot_number, block, area_sqft, price_per_sqft, status FROM plots WHERE status = 'available' ORDER BY block, plot_number")->fetchAll(\PDO::FETCH_ASSOC);
            $plots2 = $db->query("SELECT id, plot_number as plot_no, block, area_sqft, total_price, status FROM plots WHERE status = 'available' AND colony_id = 2 ORDER BY block, plot_number")->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $users = []; $plots = []; $plots2 = [];
        }
        $this->render('admin/mlm-realestate/create_booking', [
            'page_title' => 'Create Booking',
            'users' => $users,
            'plots' => $plots,
            'plots2' => $plots2,
        ]);
    }
    
    public function storeBooking()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { $this->validateCsrfOrFail();
            // Ownership lock: the customer's sponsor always wins over the
            // operator's agent dropdown (a real transfer goes through the
            // reasoned sponsor-change flow).
            $agentId = (new \App\Services\CustomerOwnershipService())
                ->associateForBooking(
                    (int)($_POST['customer_id'] ?? 0),
                    (int)($_POST['agent_id'] ?? 0)
                ) ?? 0;
            $bookingService = new BookingComplianceService();
            $result = $bookingService->createBooking([
                'plot_id' => (int)$_POST['plot_id'],
                'customer_name' => $_POST['customer_name'] ?? '',
                'customer_id' => (int)($_POST['customer_id'] ?? 0),
                'property_id' => (int)$_POST['plot_id'],
                'agent_id' => $agentId,
                'payment_mode' => $_POST['payment_mode'] ?? 'Full',
                'booking_date' => $_POST['booking_date'] ?? date('Y-m-d'),
                'initial_payment' => (float)($_POST['initial_payment'] ?? 0),
            ]);
            if ($result['success']) {
                $_SESSION['success'] = $result['message'] ?? ($result['error'] ?? 'Booking created');
            } else {
                $_SESSION['error'] = $result['message'] ?? ($result['error'] ?? 'Booking created');
            }
        }
        header('Location: ' . BASE_URL . '/admin/mlm-realestate/bookings');
        exit;
    }

    public function approveBooking(int $id)
    {
        $this->requireAdmin();
        try {
            $db = Database::getInstance()->getConnection();
            $bookingStmt = $db->prepare("SELECT b.*, p.colony_id, p.total_price as plot_price FROM bookings b LEFT JOIN plots p ON b.plot_id = p.id WHERE b.id = ?");
            $bookingStmt->execute([$id]);
            $booking = $bookingStmt->fetch(\PDO::FETCH_ASSOC);

            if (!$booking || $booking['status'] !== 'pending') {
                $_SESSION['error'] = 'Booking not found or already processed';
                header('Location: ' . BASE_URL . '/admin/mlm-realestate/bookings');
                exit;
            }

            $db->beginTransaction();

            $tid = $this->tenantId();
            $stmt = $db->prepare("UPDATE bookings SET status = 'confirmed', approved_at = NOW(), approved_by = ? WHERE id = ? AND tenant_id = ?");
            $stmt->execute([$_SESSION['admin_id'] ?? 0, $id, $tid]);

            if (!empty($booking['plot_id'])) {
                $stmt = $db->prepare("UPDATE plots SET status = 'booked' WHERE id = ? AND tenant_id = ?");
                $stmt->execute([$booking['plot_id'], $tid]);
                $stmt = $db->prepare("UPDATE plots SET status = 'booked' WHERE id = ? AND tenant_id = ?");
                $stmt->execute([$booking['plot_id'], $tid]);
            }

            $commissionResult = [];
            if (!empty($booking['associate_id'])) {
                $saleAmount = (float)($booking['negotiated_price'] ?: $booking['total_amount'] ?: 0);
                if ($saleAmount > 0) {
                    $reraService = new RERAComplianceService();
                    $commissionResult = $reraService->processCommissionWithRERA((int)$booking['associate_id'], $id, $saleAmount);
                    $accountingService = new \App\Services\Accounting\AccountingIntegrationService();
                    $accountingService->recordBookingPayment($booking['plot_id'] ?? $id, $saleAmount * 0.25, 'commission_approval', [
                        'booking_id' => $id, 'commission_processed' => true, 'commission_result' => $commissionResult,
                    ]);
                }
            }

            $db->commit();

            $notificationService = new BookingNotificationService();
            $notificationService->ensureNotificationsTable();
            $notificationService->notifyBookingApproved($id, $booking);

            $msg = "Booking #{$id} approved! Plot booked.";
            if (!empty($commissionResult['success'])) {
                $msg .= " Commission processed.";
                $notificationService->notifyCommissionProcessed($id, (int)$booking['associate_id'], $saleAmount);
            }
            $_SESSION['success'] = $msg;
        } catch (\Throwable $e) {
            if (isset($db) && $db->inTransaction()) $db->rollBack();
            $_SESSION['error'] = 'Approval failed: ' . $e->getMessage();
        }
        header('Location: ' . BASE_URL . '/admin/mlm-realestate/bookings');
        exit;
    }

    public function processMonthlyPayouts()
    {
        $this->requireAdmin();
        try {
            $salaryService = new LeadershipSalaryService();
            $result = $salaryService->processMonthlyPayouts();
            $_SESSION['success'] = 'Monthly payouts processed: ' . ($result['processed'] ?? 0) . ' entries.';
        } catch (\Throwable $e) {
            error_log('[MLMRealEstateController::processMonthlyPayouts] ' . $e->getMessage());
            $_SESSION['error'] = 'Error processing payouts: ' . $e->getMessage();
        }
        header('Location: ' . BASE_URL . '/admin/mlm-realestate/salary');
        exit;
    }

    public function salaryDiagnostics()
    {
        $this->requireAdmin();
        try {
            $salaryService = new LeadershipSalaryService();
            $db = Database::getInstance()->getConnection();
            $activeTrackers = $db->query("SELECT COUNT(*) as c FROM salary_tracker WHERE status = 'active'")->fetch()['c'] ?? 0;
            $totalPaid = $db->query("SELECT COALESCE(SUM(monthly_payout),0) as c FROM salary_tracker WHERE status = 'completed'")->fetch()['c'] ?? 0;
            $result = [
                'active_trackers' => $activeTrackers,
                'total_paid' => $totalPaid,
                'service_status' => 'ok',
            ];
            header('Content-Type: application/json');
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('[MLMRealEstateController::salaryDiagnostics] ' . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function reraStatus()
    {
        $this->requireAdmin();
        try {
            $db = Database::getInstance()->getConnection();
            $pending = $db->query("SELECT COUNT(*) as c FROM rera_requests WHERE status = 'pending'")->fetch()['c'] ?? 0;
            $approved = $db->query("SELECT COUNT(*) as c FROM rera_requests WHERE status = 'approved'")->fetch()['c'] ?? 0;
            $rejected = $db->query("SELECT COUNT(*) as c FROM rera_requests WHERE status = 'rejected'")->fetch()['c'] ?? 0;
            header('Content-Type: application/json');
            echo json_encode([
                'pending' => $pending,
                'approved' => $approved,
                'rejected' => $rejected,
                'total' => $pending + $approved + $rejected,
            ]);
        } catch (\Throwable $e) {
            error_log('[MLMRealEstateController::reraStatus] ' . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function reraDiagnostics()
    {
        $this->requireAdmin();
        try {
            $reraService = new RERAComplianceService();
            $db = Database::getInstance()->getConnection();
            $recentRequests = $db->query("SELECT id, status, rera_number, application_date FROM rera_requests ORDER BY created_at DESC LIMIT 10")->fetchAll(\PDO::FETCH_ASSOC);
            header('Content-Type: application/json');
            echo json_encode([
                'service' => 'RERAComplianceService',
                'status' => 'ok',
                'recent_requests' => $recentRequests,
            ]);
        } catch (\Throwable $e) {
            error_log('[MLMRealEstateController::reraDiagnostics] ' . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function rejectBooking(int $id)
    {
        $this->requireAdmin();
        try {
            $db = Database::getInstance()->getConnection();
            $bookingStmt = $db->prepare("SELECT b.*, p.colony_id FROM bookings b LEFT JOIN plots p ON b.plot_id = p.id WHERE b.id = ?");
            $bookingStmt->execute([$id]);
            $booking = $bookingStmt->fetch(\PDO::FETCH_ASSOC);

            if (!$booking || $booking['status'] !== 'pending') {
                $_SESSION['error'] = 'Booking not found or already processed';
                header('Location: ' . BASE_URL . '/admin/mlm-realestate/bookings');
                exit;
            }

            $db->beginTransaction();
            $reason = $_POST['reason'] ?? 'Rejected by admin';
            $tid = $this->tenantId();
            $stmt = $db->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND tenant_id = ?");
            $stmt->execute([$id, $tid]);

            if (!empty($booking['plot_id'])) {
                $stmt = $db->prepare("UPDATE plots SET status = 'available' WHERE id = ? AND tenant_id = ?");
                $stmt->execute([$booking['plot_id'], $tid]);
                $stmt = $db->prepare("UPDATE plots SET status = 'available' WHERE id = ? AND tenant_id = ?");
                $stmt->execute([$booking['plot_id'], $tid]);
            }

            $db->commit();

            $notificationService = new BookingNotificationService();
            $notificationService->ensureNotificationsTable();
            $notificationService->notifyBookingRejected($id, $booking, $reason);

            $_SESSION['error'] = "Booking #{$id} rejected. Plot returned to available.";
        } catch (\Throwable $e) {
            if (isset($db) && $db->inTransaction()) $db->rollBack();
            $_SESSION['error'] = 'Rejection failed: ' . $e->getMessage();
        }
        header('Location: ' . BASE_URL . '/admin/mlm-realestate/bookings');
        exit;
    }
}
