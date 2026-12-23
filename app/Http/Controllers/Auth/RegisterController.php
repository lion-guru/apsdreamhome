<?php
/**
 * RegisterController — Standard MVC Registration
 */

namespace App\Http\Controllers\Auth;

require_once __DIR__ . '/../BaseController.php';

use App\Http\Controllers\BaseController;
use App\Core\Database\Database;
use App\Services\UserRegistrationService;

class RegisterController extends BaseController
{
    private UserRegistrationService $regService;

    public function __construct()
    {
        parent::__construct();
        $this->regService = new UserRegistrationService();
    }

    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    /**
     * Show unified register page with role selection cards
     */
    public function showRegister()
    {
        @session_start();
        if (isset($_SESSION['user_id'])) {
            $this->redirectToDashboard($_SESSION['role'] ?? 'customer');
            exit;
        }

        $csrf_token = $this->getCsrfToken();
        $errors = $_SESSION['errors'] ?? [];
        $old = $_SESSION['old_input'] ?? [];
        $success = $_SESSION['success'] ?? null;
        unset($_SESSION['errors'], $_SESSION['old_input'], $_SESSION['success']);

        $ref = trim($_GET['ref'] ?? $old['referral_code'] ?? $_COOKIE['aps_ref'] ?? $_SESSION['aps_ref'] ?? '');
        $selectedRole = trim($_GET['role'] ?? $old['role'] ?? 'customer');

        include __DIR__ . '/../../../views/auth/core_register.php';
    }

    /**
     * Show premium step-by-step register page (modern alternative
     * to the hub above; same POST handler, same validation rules).
     */
    public function showStepByStep()
    {
        @session_start();
        if (isset($_SESSION['user_id'])) {
            $this->redirectToDashboard($_SESSION['role'] ?? 'customer');
            exit;
        }

        $csrf_token = $this->getCsrfToken();
        $errors = $_SESSION['errors'] ?? [];
        $old = $_SESSION['old_input'] ?? [];
        unset($_SESSION['errors'], $_SESSION['old_input']);

        $ref = trim($_GET['ref'] ?? $old['referral_code'] ?? $old['sponsor_code'] ?? $_COOKIE['aps_ref'] ?? $_SESSION['aps_ref'] ?? '');
        $role = trim($_GET['role'] ?? $old['role'] ?? 'customer');
        if (!in_array($role, ['customer', 'associate', 'agent'], true)) $role = 'customer';

        include __DIR__ . '/../../../views/auth/step_register.php';
    }

    /**
     * Handle unified registration (POST)
     */
    public function handleRegister()
    {
        @session_start();

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $role = trim($_POST['role'] ?? 'customer');
        $referral = trim($_POST['referral_code'] ?? $_POST['sponsor_code'] ?? $_GET['ref'] ?? $_COOKIE['aps_ref'] ?? $_SESSION['aps_ref'] ?? '');
        $agentType = trim($_POST['agent_type'] ?? '');
        if ($agentType !== 'freelancer') {
            $agentType = 'freelancer';
        }

        $errors = [];
        if (empty($name)) $errors[] = 'Name is required';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
        if (empty($phone) || !preg_match('/^[0-9]{10}$/', $phone)) $errors[] = 'Valid 10-digit phone required';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters';
        if ($password !== $confirm) $errors[] = 'Passwords do not match';
        if (!in_array($role, ['customer', 'associate', 'agent'], true)) $errors[] = 'Invalid role selected';

        // CAPTCHA validation: the math question ("4 + 5 = ?") is the
        // primary form; the image code is still accepted for older pages.
        require_once __DIR__ . '/../../../Helpers/SimpleCaptcha.php';
        $mathAnswer = $_POST['captcha_answer'] ?? null;
        $captcha_code = trim((string)($_POST['captcha_code'] ?? ''));
        if ($mathAnswer !== null) {
            if (!\SimpleCaptcha::validateMath($mathAnswer)) {
                $errors[] = 'Invalid or expired security code. Please try again.';
            }
        } elseif (empty($captcha_code)) {
            $errors[] = 'Security code is required';
        } elseif (!\SimpleCaptcha::validate($captcha_code)) {
            $errors[] = 'Invalid or expired security code. Please try again.';
        }

        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old_input'] = $_POST;
            header('Location: ' . BASE_URL . '/register');
            exit;
        }

        try {
            $result = $this->regService->createUser($role, [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'password' => $password,
                'referral_code' => $referral,
                'registration_method' => 'web',
                'agent_type' => $agentType,
                'experience' => trim($_POST['experience'] ?? ''),
                'city' => trim($_POST['city'] ?? ''),
                'state' => trim($_POST['state'] ?? ''),
                'pincode' => preg_replace('/\D/', '', $_POST['pincode'] ?? ''),
                'address' => trim($_POST['address'] ?? ''),
            ]);

            // Save structured address if provided (same pattern as agent/associate registration)
            if (!empty($result['user_id']) && (!empty($_POST['city']) || !empty($_POST['pincode']) || !empty($_POST['address']))) {
                try {
                    (new \App\Services\AddressService())->create((int)$result['user_id'], [
                        'label' => 'Primary',
                        'address_line1' => trim($_POST['address'] ?? $_POST['city'] ?? 'N/A'),
                        'city' => trim($_POST['city'] ?? ''),
                        'state' => trim($_POST['state'] ?? ''),
                        'pincode' => preg_replace('/\D/', '', $_POST['pincode'] ?? ''),
                        'is_primary' => 1,
                    ]);
                } catch (\Throwable $e) { error_log('Register address save failed: ' . $e->getMessage()); }
            }

            if (!$result['success']) {
                $_SESSION['errors'] = [$result['message']];
                $_SESSION['old_input'] = $_POST;
                header('Location: ' . BASE_URL . '/register');
                exit;
            }

            // Auto-login
            $_SESSION['user_id'] = $result['user_id'];
            $_SESSION['customer_id'] = $result['user']['customer_id'];
            $_SESSION['user_name'] = $result['user']['name'];
            $_SESSION['user_email'] = $result['user']['email'];
            $_SESSION['role'] = $result['user']['role'];
            $_SESSION['logged_in'] = true;

            // Clear portal keys from any previous identity in this
            // session (mirrors AuthSessionTrait::establishSession()).
            foreach ([
                'admin_id', 'admin_user_id', 'admin_email', 'admin_role',
                'admin_name', 'admin_username',
                'associate_id', 'agent_id',
                'employee_id', 'employee_user_id', 'employee_role',
                'employee_needs_resolution',
                'farmer_id',
            ] as $staleKey) {
                unset($_SESSION[$staleKey]);
            }

            // Load role-specific IDs
            $db = \App\Core\Database\Database::getInstance();
            $tid = 1;
            try { $tid = \App\Core\Middleware\TenantContext::getId(); } catch (\Throwable $e) { error_log(__METHOD__ . ': ' . $e->getMessage()); }
            $tenantSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = [$result['user_id']];
            if ($tid > 1) $params[] = $tid;

            if (in_array($role, ['agent', 'associate'], true)) {
                try {
                    // Canonical: associate_profiles.legacy_id (== associates.id),
                    // mirroring AuthSessionTrait. profile.id is a different id space.
                    $ass = $db->fetchOne("SELECT legacy_id FROM associate_profiles WHERE user_id = ?" . $tenantSql . " LIMIT 1", $params);
                    if ($ass && !empty($ass['legacy_id'])) {
                        $_SESSION['associate_id'] = (int)$ass['legacy_id'];
                        if ($role === 'agent') $_SESSION['agent_id'] = (int)$ass['legacy_id'];
                    } else {
                        $assRow = $db->fetchOne("SELECT id FROM associates WHERE user_id = ? LIMIT 1", [$result['user_id']]);
                        if ($assRow) {
                            $_SESSION['associate_id'] = (int)$assRow['id'];
                            if ($role === 'agent') $_SESSION['agent_id'] = (int)$assRow['id'];
                        }
                    }
                } catch (\Throwable $e) { error_log(__METHOD__ . ': ' . $e->getMessage()); }
            } elseif ($role === 'employee' || $role === 'telecaller') {
                try {
                    // Canonical: employee_profiles.legacy_id (== employees.id),
                    // then employees.user_id. Never users.id as employee_id.
                    $emp = $db->fetchOne("SELECT legacy_id FROM employee_profiles WHERE user_id = ?" . $tenantSql . " LIMIT 1", $params);
                    if ($emp && !empty($emp['legacy_id'])) {
                        $_SESSION['employee_id'] = (int)$emp['legacy_id'];
                        $_SESSION['employee_user_id'] = (int)$result['user_id'];
                    } else {
                        $empRow = $db->fetchOne("SELECT id FROM employees WHERE user_id = ? LIMIT 1", [$result['user_id']]);
                        if ($empRow) {
                            $_SESSION['employee_id'] = (int)$empRow['id'];
                            $_SESSION['employee_user_id'] = (int)$result['user_id'];
                        } else {
                            $_SESSION['employee_needs_resolution'] = true;
                            $_SESSION['employee_user_id'] = (int)$result['user_id'];
                        }
                    }
                } catch (\Throwable $e) { error_log(__METHOD__ . ': ' . $e->getMessage()); }
            }

            // Mark visitor as converted
            try {
                if (class_exists('\App\Services\VisitorTrackingService')) {
                    $visitorTracking = new \App\Services\VisitorTrackingService();
                    $visitorTracking->markAsConverted($result['user_id']);
                }
            } catch (\Throwable $e) {
                error_log("Visitor conversion tracking failed: " . $e->getMessage());
            }

            // ── Send welcome notifications ──
            try {
                require_once __DIR__ . '/../../../Services/Communication/LoginNotificationService.php';
                $loginNotifier = new \App\Services\Communication\LoginNotificationService();
                $isMobile = !empty($_SERVER['HTTP_USER_AGENT']) && preg_match('/(Android|iPhone|iPad)/i', $_SERVER['HTTP_USER_AGENT']);
                $loginNotifier->sendWelcomeNotifications(
                    (int)$result['user_id'], $name, $email, $phone, $role, $isMobile
                );
            } catch (\Throwable $e) {
                error_log("[RegisterController] Welcome notification failed: " . $e->getMessage());
            }

            $_SESSION['success'] = $result['message'];
            
            // Redirect team members to the 3D Digital ID onboarding success page
            if (in_array($role, ['agent', 'associate', 'employee', 'telecaller'])) {
                header('Location: ' . BASE_URL . '/onboarding-success');
            } else {
                $this->redirectToDashboard($role);
            }
            exit;
        } catch (\Throwable $e) {
            error_log("RegisterController registration error: " . $e->getMessage());
            $_SESSION['errors'] = ['Registration failed. Please try again.'];
            $_SESSION['old_input'] = $_POST;
            header('Location: ' . BASE_URL . '/register');
            exit;
        }
    }

    /**
     * Redirect to role-specific dashboard
     */
    private function redirectToDashboard(string $role): void
    {
        $map = [
            'admin' => '/admin/dashboard',
            'super_admin' => '/admin/dashboard',
            'manager' => '/admin/dashboard',
            'employee' => '/employee/dashboard',
            'associate' => '/associate/dashboard',
            'agent' => '/agent/dashboard',
            'telecaller' => '/employee/dashboard',
            'customer' => '/user/dashboard',
            'ceo' => '/admin/dashboard/ceo',
            'cfo' => '/admin/dashboard/cfo',
            'cto' => '/admin/dashboard/cto',
            'coo' => '/admin/dashboard/coo',
            'cmo' => '/admin/dashboard/cmo',
            'chro' => '/admin/dashboard/chro',
            'sales_director' => '/admin/dashboard/sales',
            'marketing_director' => '/admin/dashboard/marketing',
            'construction_director' => '/admin/dashboard/operations',
            'finance_director' => '/admin/dashboard/finance',
            'hr_director' => '/admin/dashboard/hr',
            'department_manager' => '/admin/dashboard',
            'project_manager' => '/admin/dashboard',
            'sales_manager' => '/admin/dashboard/sales',
            'hr_manager' => '/admin/dashboard/hr',
            'marketing_manager' => '/admin/dashboard/marketing',
            'finance_manager' => '/admin/dashboard/finance',
            'property_manager' => '/admin/dashboard',
            'it_manager' => '/admin/dashboard',
            'operations_manager' => '/admin/dashboard/operations',
            'legal_head' => '/admin/dashboard',
            'finance_head' => '/admin/dashboard/finance',
            'hr_head' => '/admin/dashboard/hr',
            'operations_head' => '/admin/dashboard/operations',
            'operations_director' => '/admin/dashboard/operations',
            'legal_advisor' => '/admin/dashboard',
            'chartered_accountant' => '/admin/dashboard/finance',
            'senior_developer' => '/admin/dashboard/it',
        ];
        $redirect = $map[$role] ?? '/admin/dashboard';
        $roleLabels = [
            'admin' => 'Admin Panel',
            'super_admin' => 'Super Admin Panel',
            'manager' => 'Manager Dashboard',
            'employee' => 'Employee Dashboard',
            'associate' => 'Associate Dashboard',
            'agent' => 'Agent Dashboard',
            'telecaller' => 'Telecaller Dashboard',
            'customer' => 'User Dashboard',
            'ceo' => 'CEO Dashboard',
            'cfo' => 'CFO Dashboard',
            'cto' => 'CTO Dashboard',
            'coo' => 'COO Dashboard',
            'cmo' => 'CMO Dashboard',
            'chro' => 'CHRO Dashboard',
        ];
        $label = $roleLabels[$role] ?? 'Dashboard';
        $_SESSION['login_success'] = "Welcome! Redirecting to {$label}...";
        header('Location: ' . BASE_URL . $redirect);
    }

    /**
     * Show the 3D Digital ID Onboarding Success Page
     */
    public function showOnboardingSuccess()
    {
        @session_start();
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        // The session only carries the numeric id, so the ID card used to
        // fall back to "New Associate / Associate / APS-000000". Load the
        // real member details (never the password) for the card.
        $userId = (int)$_SESSION['user_id'];
        $userName = $userRole = $userCode = $joinDate = null;
        $sponsorName = $sponsorCode = null;
        try {
            $db = \App\Core\Database\Database::getInstance();
            $user = $db->fetchOne(
                "SELECT name, role, referral_code, referred_by, created_at FROM users WHERE id = ? LIMIT 1",
                [$userId]
            );
            if ($user) {
                $userName = (string)($user['name'] ?? '');
                $userRole = ucwords(str_replace('_', ' ', (string)($user['role'] ?? 'member')));
                $userCode = (string)($user['referral_code'] ?? '');
                $joinDate = !empty($user['created_at'])
                    ? date('M Y', strtotime((string)$user['created_at']))
                    : date('M Y');
                $sponsorId = (int)($user['referred_by'] ?? 0);
                if ($sponsorId > 0) {
                    $sponsor = $db->fetchOne(
                        "SELECT name, referral_code FROM users WHERE id = ? LIMIT 1",
                        [$sponsorId]
                    );
                    if ($sponsor) {
                        $sponsorName = (string)($sponsor['name'] ?? '');
                        $sponsorCode = (string)($sponsor['referral_code'] ?? '');
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('onboarding: member lookup failed: ' . $e->getMessage());
        }

        include __DIR__ . '/../../../views/auth/onboarding_success.php';
    }
}
