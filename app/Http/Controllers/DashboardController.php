<?php

namespace App\Http\Controllers;

use Exception;
use App\Traits\TenantAwareTrait;

class DashboardController extends BaseController
{
    use TenantAwareTrait;
    public function __construct()
    {
        parent::__construct();
        $this->requireLogin(); // Require user to be logged in
    }

    /**
     * Show user dashboard - redirects based on user type
     */
    public function index()
    {
        try {
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                header('Location: ' . BASE_URL . '/login');
                exit;
            }

            $userType = $_SESSION['role'] ?? 'customer';

            // Redirect based on user type
            switch ($userType) {
                case 'customer':
                    header('Location: ' . BASE_URL . '/user/dashboard');
                    exit;
                case 'agent':
                    header('Location: ' . BASE_URL . '/agent/dashboard');
                    exit;
                case 'associate':
                    header('Location: ' . BASE_URL . '/associate/dashboard');
                    exit;
                case 'admin':
                    header('Location: ' . BASE_URL . '/admin/dashboard');
                    exit;
                default:
                    $_SESSION['errors'] = ["Invalid user type"];
                    header('Location: ' . BASE_URL . '/logout');
                    exit;
            }

            $this->render('dashboard/index', [
                'page_title' => 'Dashboard - APS Dream Home',
                'page_description' => 'Your personalized real estate dashboard',
                'user' => $user,
                'stats' => $stats,
                'recent_activities' => $recentActivities,
                'favorite_properties' => $favoriteProperties,
                'recent_inquiries' => $recentInquiries,
                'recommended_properties' => $recommendedProperties
            ], 'layouts/base');
        } catch (Exception $e) {
            $this->setFlash('error', 'Failed to load dashboard: ' . $e->getMessage());
            $this->redirect('/');
        }
    }

    /**
     * Role gate for customer-portal actions served by this controller.
     * Customers (and unknown/guest sessions, preserving current behavior)
     * pass through; any other logged-in role is sent to its own portal —
     * mirroring index()'s role switch and Front's strict customer guards.
     */
    private function redirectNonCustomerToPortal(): void
    {
        $role = $_SESSION['role'] ?? '';
        if ($role === '' || $role === null || $role === 'customer') {
            return;
        }
        $portalMap = [
            'agent' => '/agent/dashboard',
            'associate' => '/associate/dashboard',
            'admin' => '/admin/dashboard',
            'super_admin' => '/admin/dashboard',
        ];
        $target = $portalMap[$role] ?? '/login';
        if (!isset($portalMap[$role]) && in_array($role, self::ADMIN_ROLES, true)) {
            $target = '/admin/dashboard';
        }
        header('Location: ' . BASE_URL . $target);
        exit;
    }

    /**
     * Show user profile page
     */
    public function profile()
    {
        $userId = $_SESSION['user_id'];

        // Fetch real user data from DB
        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT u.id, u.name, u.email, u.phone, u.address, u.role, u.status, u.referral_code, u.referred_by, u.created_at, u.updated_at, s.name AS sponsor_name, s.referral_code AS sponsor_code FROM users u LEFT JOIN users s ON s.id = u.referred_by WHERE u.id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$user) {
                $this->setFlash('error', 'User not found');
                $this->redirect('/login');
                return;
            }
        } catch (\Throwable $e) {
            // Fallback to session data
            $user = [
                'name' => $_SESSION['user_name'] ?? 'User',
                'email' => $_SESSION['user_email'] ?? '',
                'phone' => '',
                'address' => '',
                'created_at' => date('Y-m-d')
            ];
        }

        $canClaimSponsor = empty($user['referred_by']) || strtoupper((string)($user['sponsor_code'] ?? '')) === 'APS0001';

        $this->render('user/profile', [
            'page_title' => 'My Profile - APS Dream Home',
            'page_description' => 'Manage your account settings and preferences',
            'user' => $user,
            'can_claim_sponsor' => $canClaimSponsor,
        ], 'layouts/base');
    }

    /**
     * One-time self-service sponsor/referral binding when user has no sponsor or is under company root (APS0001).
     */
    public function claimSponsor()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/user/profile');
            return;
        }

        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            $this->redirect('/login');
            return;
        }

        $postedCsrf = (string)($_POST['csrf_token'] ?? '');
        $sessionCsrf = (string)($_SESSION['csrf_token'] ?? '');
        if ($sessionCsrf !== '' && ($postedCsrf === '' || !hash_equals($sessionCsrf, $postedCsrf))) {
            $this->setFlash('error', 'Invalid security token. Please try again.');
            $this->redirect('/user/profile');
            return;
        }

        $code = strtoupper(trim((string)($_POST['sponsor_code'] ?? '')));
        if ($code === '') {
            $this->setFlash('error', 'Please enter a valid sponsor referral code.');
            $this->redirect('/user/profile');
            return;
        }

        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            $curStmt = $db->prepare("SELECT u.id, u.referred_by, s.referral_code AS sponsor_code FROM users u LEFT JOIN users s ON s.id = u.referred_by WHERE u.id = ? LIMIT 1");
            $curStmt->execute([$userId]);
            $current = $curStmt->fetch(\PDO::FETCH_ASSOC);

            if (!$current) {
                $this->setFlash('error', 'User not found.');
                $this->redirect('/user/profile');
                return;
            }

            $canClaim = empty($current['referred_by']) || strtoupper((string)($current['sponsor_code'] ?? '')) === 'APS0001';
            if (!$canClaim) {
                $this->setFlash('error', 'Your sponsor is already locked. Please contact admin to change it.');
                $this->redirect('/user/profile');
                return;
            }

            $spStmt = $db->prepare("SELECT id, name, referral_code FROM users WHERE referral_code = ? AND status = 'active' LIMIT 1");
            $spStmt->execute([$code]);
            $sponsor = $spStmt->fetch(\PDO::FETCH_ASSOC);

            if (!$sponsor || (int)$sponsor['id'] === $userId) {
                $this->setFlash('error', 'Invalid or inactive sponsor referral code.');
                $this->redirect('/user/profile');
                return;
            }

            $db->prepare("UPDATE users SET referred_by = ?, updated_at = NOW() WHERE id = ?")
               ->execute([(int)$sponsor['id'], $userId]);
            try {
                $db->prepare("UPDATE associate_profiles SET sponsor_id = ? WHERE user_id = ?")
                   ->execute([(int)$sponsor['id'], $userId]);
            } catch (\Throwable $e) {
                // Ignore if user has no associate_profiles row
            }

            $this->setFlash('success', 'Sponsor updated to ' . $sponsor['name'] . ' (' . $sponsor['referral_code'] . ').');
        } catch (\Throwable $e) {
            error_log('DashboardController::claimSponsor error: ' . $e->getMessage());
            $this->setFlash('error', 'Unable to update sponsor right now.');
        }

        $this->redirect('/user/profile');
    }

    /**
     * Update user profile
     */
    public function updateProfile()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirect('/dashboard/profile');
                return;
            }

            $userId = $_SESSION['user_id'];
            $name = $this->sanitizeInput($_POST['name'] ?? '');
            $email = $this->sanitizeInput($_POST['email'] ?? '');
            $phone = $this->sanitizeInput($_POST['phone'] ?? '');
            $address = $this->sanitizeInput($_POST['address'] ?? '');

            // Validation
            if (empty($name) || empty($email) || empty($phone)) {
                $_SESSION['errors'] = ["Name, email and phone are required"];
                $this->redirect('/dashboard/profile');
                return;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['errors'] = ["Valid email is required"];
                $this->redirect('/dashboard/profile');
                return;
            }

            // Update user in database
            try {
                $stmt = $this->db->prepare("
                    UPDATE users SET name = ?, email = ?, phone = ?, address = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$name, $email, $phone, $address, $userId]);

                // Update session
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;

                $_SESSION['success'] = "Profile updated successfully!";
            } catch (Exception $e) {
                $_SESSION['errors'] = ["Failed to update profile: " . $e->getMessage()];
            }

            $this->redirect('/dashboard/profile');
        } catch (Exception $e) {
            $_SESSION['errors'] = ["An error occurred: " . $e->getMessage()];
            $this->redirect('/dashboard/profile');
        }
    }

    /**
     * Show user's favorite properties
     */
    public function favorites()
    {
        $this->redirectNonCustomerToPortal();
        $userId = $_SESSION['user_id'] ?? 0;
        $favorites = [];

        if ($userId) {
            try {
                $favorites = $this->db->fetchAll("
                    SELECT p.id, p.title, p.price, p.location, p.city, p.state, p.bedrooms, p.bathrooms,
                           p.area_sqft, p.status, p.type, f.created_at as favorited_at,
                           (SELECT pi.image_path FROM property_images pi WHERE pi.property_id = p.id AND pi.is_primary = 1 AND pi.is_active = 1 LIMIT 1) as main_image
                    FROM favorites f
                    JOIN properties p ON p.id = f.property_id
                    WHERE f.user_id = ?
                    ORDER BY f.created_at DESC
                ", [$userId]);
            } catch (\Throwable $e) {
                error_log("Favorites fetch error: " . $e->getMessage());
            }
        }

        $this->render('user/favorites', [
            'page_title' => 'My Favorites - APS Dream Home',
            'page_description' => 'Your saved property listings',
            'favorites' => $favorites
        ], 'layouts/base');
    }

    /**
     * Show user's property inquiries
     */
    public function inquiries()
    {
        $this->redirectNonCustomerToPortal();
        $userId = $_SESSION['user_id'];

        // Real user inquiries (is_read powers the Mark-All-Read badge/button)
        $inquiries = [];
        try {
            $u = $this->db->fetchOne("SELECT email FROM users WHERE id = ? LIMIT 1", [$userId]);
            if (!empty($u['email'])) {
                $inquiries = $this->db->fetchAll(
                    "SELECT * FROM inquiries WHERE email = ? ORDER BY created_at DESC",
                    [$u['email']]
                ) ?: [];
            }
        } catch (\Throwable $e) { error_log('DashboardController::inquiries: ' . $e->getMessage()); }

        $this->layout = 'layouts/base';
        $this->render('pages/user_inquiries', [
            'page_title' => 'My Inquiries - APS Dream Home',
            'page_description' => 'Your property inquiry history',
            'inquiries' => $inquiries
        ]);
    }

    /**
     * Add property to favorites
     */
    public function addFavorite()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Invalid request method']);
                exit;
            }

            $userId = $_SESSION['user_id'] ?? 0;
            $propertyId = (int)($_POST['property_id'] ?? 0);

            if (!$userId) {
                echo json_encode(['success' => false, 'message' => 'Please login to save favorites']);
                exit;
            }

            if (!$propertyId) {
                echo json_encode(['success' => false, 'message' => 'Property ID is required']);
                exit;
            }

            // Check if already favorited
            $existing = $this->db->fetchRow("SELECT id FROM favorites WHERE user_id = ? AND property_id = ?", [$userId, $propertyId]);
            if ($existing) {
                echo json_encode(['success' => false, 'message' => 'Property already in favorites']);
                exit;
            }

            // Insert into favorites
            $tid = (int)$this->tenantId();
            $this->db->execute("INSERT INTO favorites (user_id, property_id, tenant_id, created_at) VALUES (?, ?, ?, NOW())", [$userId, $propertyId, $tid]);

            echo json_encode(['success' => true, 'message' => 'Property added to favorites']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }

    /**
     * Remove property from favorites
     */
    public function removeFavorite()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Invalid request method']);
                exit;
            }

            $userId = $_SESSION['user_id'] ?? 0;
            $propertyId = (int)($_POST['property_id'] ?? 0);

            if (!$userId) {
                echo json_encode(['success' => false, 'message' => 'Please login first']);
                exit;
            }

            if (!$propertyId) {
                echo json_encode(['success' => false, 'message' => 'Property ID is required']);
                exit;
            }

            // Remove from favorites
            $tid = (int)$this->tenantId();
            $this->db->execute("DELETE FROM favorites WHERE user_id = ? AND property_id = ? AND tenant_id = ?", [$userId, $propertyId, $tid]);

            echo json_encode(['success' => true, 'message' => 'Property removed from favorites']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }

    /**
     * Submit property inquiry
     */
    public function submitInquiry()
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Invalid request method']);
                exit;
            }

            $userId = (int)($_SESSION['user_id'] ?? 0);
            $propertyId = $this->sanitizeInput($_POST['property_id'] ?? '');
            $name = $this->sanitizeInput($_POST['name'] ?? '');
            $email = $this->sanitizeInput($_POST['email'] ?? '');
            $phone = $this->sanitizeInput($_POST['phone'] ?? '');
            $message = $this->sanitizeInput($_POST['message'] ?? '');

            if ($userId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Please log in to send an inquiry']);
                exit;
            }

            // Validation
            if (empty($propertyId) || empty($name) || empty($email) || empty($phone) || empty($message)) {
                echo json_encode(['success' => false, 'message' => 'All fields are required']);
                exit;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'Valid email is required']);
                exit;
            }

            // Persist into the admin inquiry inbox (this used to echo success
            // without saving anything).
            $db = \App\Core\Database\Database::getInstance();
            $tid = (int)\App\Core\Middleware\TenantContext::getId();
            $db->execute(
                "INSERT INTO inquiries (tenant_id, user_id, name, email, phone, subject, message, property_id, type, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'property', 'new', NOW())",
                [$tid > 0 ? $tid : 1, $userId, $name, $email, $phone, 'Property inquiry', $message, (int)$propertyId]
            );
            $inquiryId = (int)$db->lastInsertId();
            try {
                $notifService = new \App\Services\NotificationService($db);
                $notifService->notify('inquiry', "New property inquiry from {$name} ({$phone}).", null, "/admin/inquiries/view/{$inquiryId}", "New Property Inquiry: {$name}");
                \App\Core\Cache::delete('admin_notify_inquiries_pending');
            } catch (\Throwable $ne) {
                error_log('[DashboardController::submitInquiry notify] ' . $ne->getMessage());
            }
            echo json_encode(['success' => true, 'message' => 'Inquiry submitted successfully!']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }

    /**
     * Associate Dashboard
     */
    public function associate()
    {
        try {
            $userId = $_SESSION['user_id'];

            // Get performance and commission data
            $perfCalculator = new \App\Services\PerformanceRankCalculator();

            $perfData = $perfCalculator->calculateRank($userId);

            // Get recent activities (commissions from mlm_commission_ledger)
            $stmt = $this->db->prepare("
                SELECT 'commission' as type, amount, created_at as date, commission_type as subtype 
                FROM mlm_commission_ledger 
                WHERE beneficiary_user_id = ? 
                ORDER BY created_at DESC LIMIT 5
            ");
            $stmt->execute([$userId]);
            $recentActivities = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            // Get user profile info
            $stmt = $this->db->prepare("SELECT name, email, created_at FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $userData = $stmt->fetch(\PDO::FETCH_ASSOC);

            $data = [
                'page_title' => 'Associate Dashboard - APS Dream Home',
                'user' => [
                    'name' => $userData['name'] ?? 'Associate User',
                    'email' => $userData['email'] ?? '',
                    'role' => $perfData['rank'] ?? 'Associate',
                    'join_date' => $userData['created_at'] ?? date('Y-m-d'),
                    'performance' => [
                        'total_sales' => $perfData['team_size'] ?? 0,
                        'total_revenue' => $perfData['business_volume'] ?? 0,
                        'commission_earned' => $this->getTotalCommission($userId),
                        'properties_sold' => $this->getPersonalSalesCount($userId),
                        'clients_served' => $this->getClientCount($userId)
                    ]
                ],
                'recent_activities' => $recentActivities,
                'notifications' => [
                    ['type' => 'info', 'message' => 'Your current rank is ' . ($perfData['rank'] ?? 'Associate'), 'time' => 'Just now'],
                    ['type' => 'success', 'message' => 'Next rank target: ' . ($perfData['next_rank_info']['next_rank'] ?? 'None'), 'time' => 'Available']
                ],
                'rank_info' => $perfData
            ];

            $this->render('dashboard/associate', $data);
        } catch (Exception $e) {
            error_log("Error loading associate dashboard: " . $e->getMessage());
            echo "Error loading associate dashboard. Please check logs.";
        }
    }

    private function getTotalCommission($userId)
    {
        try {
            $stmt = $this->db->prepare("SELECT COALESCE(SUM(amount), 0) FROM mlm_commission_ledger WHERE beneficiary_user_id = ? AND status IN ('paid', 'approved')");
            $stmt->execute([$userId]);
            return (float)$stmt->fetchColumn() ?: 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function getPersonalSalesCount($userId)
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM plot_bookings WHERE associate_id = ? AND status IN ('confirmed','completed','allotted')");
            $stmt->execute([$userId]);
            return (int)$stmt->fetchColumn() ?: 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function getClientCount($userId)
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(DISTINCT customer_id) FROM plot_bookings WHERE associate_id = ?");
            $stmt->execute([$userId]);
            return (int)$stmt->fetchColumn() ?: 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
