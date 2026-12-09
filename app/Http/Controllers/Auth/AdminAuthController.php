<?php

/**
 * Admin Login Controller
 * Simple standalone admin login - no layout system needed
 */

namespace App\Http\Controllers\Auth;

require_once __DIR__ . '/../BaseController.php';

use App\Http\Controllers\BaseController;
use App\Core\Database\Database;
use App\Core\Middleware\TenantContext;

class AdminAuthController extends BaseController
{
    private function getTenantSql(): array
    {
        $tid = TenantContext::getId();
        if ($tid > 1) return [" AND tenant_id = ?", [$tid]];
        return ["", []];
    }

    public function adminLogin()
    {
        @session_start();

        // Block test_login bypass in production
        if (isset($_GET['test_login'])) {
            if ((defined('APP_ENV') && APP_ENV === 'production') || (getenv('APP_ENV') === 'production')) {
                http_response_code(403);
                exit('Forbidden in production');
            }
        }

        if (isset($_GET['test_login']) && (APP_ENV === 'development' || APP_ENV === 'testing')) {
            $db = Database::getInstance();
            $admin = null;
            $loginMode = $_GET['test_login'];

            // test_login=1 → admin/manager, test_login=2 → super_admin
            [$tSql, $tParams] = $this->getTenantSql();
            if ($loginMode == '2') {
                $admin = $db->fetchOne("SELECT * FROM users WHERE role IN ('super_admin','admin') $tSql ORDER BY id LIMIT 1", array_merge([], $tParams));
            } elseif ($loginMode == '1') {
                $admin = $db->fetchOne("SELECT * FROM users WHERE role IN ('super_admin','admin','manager') $tSql ORDER BY id LIMIT 1", array_merge([], $tParams));
            }
            // test_login=3 → telecaller, =4 → employee, =5 → associate, =6 → agent, =7 → customer
            // test_login=8 → ceo, =9 → cfo, =10 → cto, =11 → coo, =12 → cmo, =13 → chro (Phase 4 Unit 1)
            elseif ($loginMode == '3') {
                $admin = $db->fetchOne("SELECT * FROM users WHERE role = 'telecaller' $tSql ORDER BY id LIMIT 1", array_merge([], $tParams));
            } elseif ($loginMode == '4') {
                $admin = $db->fetchOne("SELECT * FROM users WHERE role = 'employee' $tSql ORDER BY id LIMIT 1", array_merge([], $tParams));
            } elseif ($loginMode == '5') {
                $admin = $db->fetchOne("SELECT * FROM users WHERE role = 'associate' $tSql ORDER BY id LIMIT 1", array_merge([], $tParams));
            } elseif ($loginMode == '6') {
                $admin = $db->fetchOne("SELECT * FROM users WHERE role = 'agent' $tSql ORDER BY id LIMIT 1", array_merge([], $tParams));
            } elseif ($loginMode == '7') {
                $admin = $db->fetchOne("SELECT * FROM users WHERE role = 'customer' $tSql ORDER BY id LIMIT 1", array_merge([], $tParams));
            } elseif (in_array($loginMode, ['8', '9', '10', '11', '12', '13'], true)) {
                $csuiteRole = ['8' => 'ceo', '9' => 'cfo', '10' => 'cto', '11' => 'coo', '12' => 'cmo', '13' => 'chro'][$loginMode];
                $admin = $db->fetchOne("SELECT * FROM users WHERE role = ? $tSql ORDER BY id LIMIT 1", array_merge([$csuiteRole], $tParams));
            }
            // test_login=14-25 → staff/franchise panel seats (2026-12-09):
            // 14 team_lead, 15 telecalling_lead, 16 sales_team_lead, 17 support_lead,
            // 18 senior_accountant, 19 accountant, 20 developer, 21 content_writer,
            // 22 graphic_designer, 23 data_entry_operator, 24 backoffice_staff, 25 franchise_owner.
            // Builder/investor deliberately have no mode here: builder uses its
            // own portal session (/builder-portal/login), investor lands via customer.
            elseif (in_array($loginMode, ['14', '15', '16', '17', '18', '19', '20', '21', '22', '23', '24', '25'], true)) {
                $staffRole = ['14' => 'team_lead', '15' => 'telecalling_lead', '16' => 'sales_team_lead', '17' => 'support_lead', '18' => 'senior_accountant', '19' => 'accountant', '20' => 'developer', '21' => 'content_writer', '22' => 'graphic_designer', '23' => 'data_entry_operator', '24' => 'backoffice_staff', '25' => 'franchise_owner'][$loginMode];
                $admin = $db->fetchOne("SELECT * FROM users WHERE role = ? $tSql ORDER BY id LIMIT 1", array_merge([$staffRole], $tParams));
            }

            if (!$admin) {
                $admin = $db->fetchOne("SELECT * FROM users WHERE role IN ('super_admin','admin') $tSql ORDER BY id LIMIT 1", array_merge([], $tParams));
                if (!$admin) {
                    $admin = ['id' => 1, 'name' => 'Admin User', 'email' => 'admin@apsdreamhome.com', 'password' => '', 'role' => 'super_admin'];
                }
            }
            
            $_SESSION['user_id'] = $admin['id'];
            $_SESSION['role'] = $admin['role'] ?? 'admin';
            $_SESSION['user_email'] = $admin['email'] ?? '';
            $_SESSION['user_name'] = $admin['name'] ?? 'Admin';
            $_SESSION['user_phone'] = $admin['phone'] ?? '';
            $_SESSION['logged_in'] = true;

            // Only set admin_id for actual admin roles — NOT for associate/customer/agent
            $adminRoles = ['admin', 'super_admin', 'manager', 'ceo', 'cfo', 'coo', 'cto', 'cmo', 'chro',
                'sales_director', 'marketing_director', 'construction_director', 'finance_director', 'hr_director', 'operations_director',
                'legal_head', 'finance_head', 'hr_head', 'operations_head',
                'department_manager', 'project_manager', 'sales_manager', 'hr_manager', 'marketing_manager',
                'finance_manager', 'property_manager', 'it_manager', 'operations_manager',
                'legal_advisor', 'chartered_accountant', 'senior_developer',
                'team_lead', 'telecalling_lead', 'sales_team_lead', 'support_lead',
                'senior_accountant', 'accountant', 'developer', 'content_writer',
                'graphic_designer', 'data_entry_operator', 'backoffice_staff', 'franchise_owner'];
            if (in_array($admin['role'], $adminRoles)) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_user_id'] = $admin['id'];
                $_SESSION['admin_email'] = $admin['email'] ?? '';
                $_SESSION['admin_role'] = $admin['role'] ?? 'admin';
                $_SESSION['admin_name'] = $admin['name'] ?? 'Admin';
                $_SESSION['admin_username'] = $admin['name'] ?? 'admin';
            }

            // Generate CSRF token for the session (needed for API POST requests)
            if (!isset($_SESSION['csrf_token'])) {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            }
            $_SESSION['csrf_token_expires'] = time() + 3600;

            // For employee/telecaller: also set employee_id (employees.id) and employee_user_id (users.id)
            if (in_array($admin['role'], ['employee', 'telecaller'])) {
                try {
                    $emp = $db->fetchOne("SELECT id FROM employee_profiles WHERE user_id = ? $tSql", array_merge([$admin['id']], $tParams));
                    if ($emp) {
                        $_SESSION['employee_id'] = (int)$emp['id'];        // PK of employee_profiles table
                        $_SESSION['employee_user_id'] = (int)$admin['id']; // FK to users table
                    } else {
                        // No employee_profiles row yet
                        $_SESSION['employee_id'] = (int)$admin['id'];
                        $_SESSION['employee_user_id'] = (int)$admin['id'];
                        $_SESSION['employee_needs_resolution'] = true;
                    }
                } catch (\Throwable $e) {
                    $_SESSION['employee_id'] = (int)$admin['id'];
                    $_SESSION['employee_user_id'] = (int)$admin['id'];
                }
            }

            // S409 Role-wise landing: executive roles apne dashboard par land karen
            $roleLanding = ['ceo'=>'/admin/dashboard/ceo','cfo'=>'/admin/dashboard/cfo','cto'=>'/admin/dashboard/cto','coo'=>'/admin/dashboard/coo','cmo'=>'/admin/dashboard/cmo','chro'=>'/admin/dashboard/hr','sales_director'=>'/admin/dashboard/sales','finance_director'=>'/admin/dashboard/finance','hr_director'=>'/admin/dashboard/hr','it_manager'=>'/admin/dashboard/it','sales_manager'=>'/admin/dashboard/sales','hr_manager'=>'/admin/dashboard/hr','marketing_director'=>'/admin/dashboard/marketing','marketing_manager'=>'/admin/dashboard/marketing','finance_manager'=>'/admin/dashboard/finance','telecaller'=>'/telecaller/dashboard','telecalling_executive'=>'/telecaller/dashboard'];
            $landing = $roleLanding[$admin['role'] ?? 'admin'] ?? '/admin/erp';
            header('Location: ' . BASE_URL . $landing);
            exit;
        }

        // Redirect if already logged in
        if (isset($_SESSION['admin_id'])) {
            header('Location: ' . BASE_URL . '/admin/erp');
            exit;
        }

        // Set cache control headers to prevent page caching
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Cache-Control: post-check=0, pre-check=0', false);
        header('Pragma: no-cache');
        header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

        // Generate CSRF token
        $csrf_token = $this->getCsrfToken();

        // Generate CAPTCHA (force new question on every load)
        $num1 = rand(1, 10);
        $num2 = rand(1, 10);
        $_SESSION['captcha_result'] = $num1 + $num2;
        $captcha_question = "$num1 + $num2 = ?";

        // Get error from session
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['error']);

        // Render standalone login page (no layout)
        $data = [
            'csrf_token' => $csrf_token,
            'captcha_question' => $captcha_question,
            'error' => $error,
            'page_title' => 'Admin Login'
        ];

        $viewPath = __DIR__ . '/../../../views/auth/admin_login.php';
        if (file_exists($viewPath)) {
            extract($data);
            include $viewPath;
        } else {
            echo "VIEW NOT FOUND: $viewPath";
        }
    }

    public function authenticateAdmin()
    {
        @session_start();

        if (getenv('TEST_MODE') === 'true') {
            @session_start();
            $db = Database::getInstance();
            [$tSql, $tParams] = $this->getTenantSql();
            $admin = $db->fetchOne("SELECT * FROM users WHERE (name = 'testadmin' OR email = 'testadmin@example.com') AND role IN ('super_admin','admin','manager') $tSql LIMIT 1", array_merge([], $tParams));

            if (!$admin) {
                $admin = $db->fetchOne("SELECT * FROM users WHERE role IN ('super_admin','admin') $tSql ORDER BY id LIMIT 1", array_merge([], $tParams));
                if (!$admin) {
                    $admin = ['id' => 1, 'name' => 'Admin User', 'email' => 'admin@apsdreamhome.com', 'password' => '', 'role' => 'super_admin'];
                }
            }

            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_user_id'] = $admin['id'];
            $_SESSION['admin_email'] = $admin['email'] ?? 'admin@apsdreamhome.com';
            $_SESSION['admin_role'] = $admin['role'] ?? 'admin';
            $_SESSION['admin_name'] = $admin['name'] ?? 'Admin';
            $_SESSION['admin_username'] = $admin['name'] ?? 'admin';
            $_SESSION['user_id'] = $admin['id'];
            $_SESSION['role'] = $admin['role'] ?? 'admin';
            $_SESSION['user_email'] = $admin['email'] ?? 'apsdreamhome.com';
            $_SESSION['user_name'] = $admin['name'] ?? 'Admin';
            $_SESSION['user_phone'] = $admin['phone'] ?? '';
            $_SESSION['logged_in'] = true;
            header('Location: ' . BASE_URL . '/admin/dashboard');
            exit;
        }

        try {
            // Rate limiting: 5 attempts per minute per IP (brute-force protection)
            require_once __DIR__ . '/../../../Middleware/RateLimiter.php';
            \App\Middleware\RateLimiter::check('admin_login_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 5, 60);

            // Validate CSRF
            $submittedToken = $_POST['csrf_token'] ?? '';
            $sessionToken = $_SESSION['csrf_token'] ?? '';
            if (empty($submittedToken) || empty($sessionToken) || !hash_equals($sessionToken, $submittedToken)) {
                throw new \Exception('Invalid security token. Please refresh and try again.');
            }

            // Validate captcha (skip in dev mode)
            $isDev = $this->isDevEnvironment();
            if (!$isDev) {
                $submittedCaptcha = $_POST['captcha_answer'] ?? '';
                $sessionCaptcha = $_SESSION['captcha_result'] ?? '';
                if (empty($submittedCaptcha) || (int)$submittedCaptcha !== (int)$sessionCaptcha) {
                    throw new \Exception('Wrong security answer. Please try again.');
                }
            }

            // Get credentials
            $email = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($email) || empty($password)) {
                throw new \Exception('Please fill in all fields.');
            }

            // Check database
            $db = Database::getInstance();

            [$tSql, $tParams] = $this->getTenantSql();
            $roleList = "'" . implode("','", BaseController::ADMIN_ROLES) . "'";
            $user = $db->fetchOne("SELECT * FROM users WHERE (name = ? OR email = ?) AND role IN ($roleList) $tSql LIMIT 1", array_merge([$email, $email], $tParams));
            if ($user && password_verify($password, $user['password'])) {
                // 2FA check (same as other portals — admins must not bypass it)
                if (!empty($user['two_factor_enabled']) && !empty($user['two_factor_secret'])) {
                    $_SESSION['pending_2fa_user'] = [
                        'id'    => (int)$user['id'],
                        'email' => $user['email'],
                        'role'  => $user['role'],
                    ];
                    $_SESSION['pending_2fa_attempts'] = 0;
                    session_regenerate_id(true);
                    header('Location: ' . BASE_URL . '/user/two-factor/verify');
                    exit;
                }

                // Prevent session fixation: rotate session ID on successful login
                session_regenerate_id(true);
                $_SESSION['last_regenerate'] = time();

                // Clear portal keys from any previous identity in this
                // session (regeneration keeps $_SESSION data), mirroring
                // AuthSessionTrait::establishSession().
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

                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_user_id'] = $user['id'];
                $_SESSION['admin_email'] = $user['email'];
                $_SESSION['admin_role'] = $user['role'];
                $_SESSION['admin_name'] = $user['name'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_phone'] = $user['phone'] ?? '';
                $_SESSION['logged_in'] = true;

// For employee/telecaller: also set employee_id (employees.id) and employee_user_id (users.id).
                // Canonical resolution mirrors AuthSessionTrait: employee_profiles.legacy_id
                // (== employees.id), then employees.user_id. Never copy users.id into
                // employee_id — different id space, silently hits wrong employee rows.
                if (in_array($user['role'], ['employee', 'telecaller'])) {
                    try {
                        [$tSql2, $tParams2] = $this->getTenantSql();
                        $emp = $db->fetchOne("SELECT legacy_id FROM employee_profiles WHERE user_id = ? $tSql2 LIMIT 1", array_merge([$user['id']], $tParams2));
                        if ($emp && !empty($emp['legacy_id'])) {
                            $_SESSION['employee_id'] = (int)$emp['legacy_id'];
                            $_SESSION['employee_user_id'] = (int)$user['id'];
                        } else {
                            $empRow = $db->fetchOne("SELECT id FROM employees WHERE user_id = ? LIMIT 1", [(int)$user['id']]);
                            if ($empRow) {
                                $_SESSION['employee_id'] = (int)$empRow['id'];
                                $_SESSION['employee_user_id'] = (int)$user['id'];
                            } else {
                                $_SESSION['employee_needs_resolution'] = true;
                                $_SESSION['employee_user_id'] = (int)$user['id'];
                            }
                        }
                    } catch (\Throwable $e) {
                        // employee_profiles table may not exist; never pseudo-grant.
                        error_log($e->getMessage());
                        $_SESSION['employee_needs_resolution'] = true;
                        $_SESSION['employee_user_id'] = (int)$user['id'];
                    }
                }

                // Audit log (other portals do this inside establishSession)
                try {
                    require_once __DIR__ . '/../../../Services/AuditService.php';
                    $audit = new \App\Services\AuditService($db);
                    $audit->log('login', (int)$user['id'], $user['role'] ?? 'admin', 'user', (int)$user['id'], 'Admin logged in', [
                        'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
                        'ua' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                        'login_type' => 'password',
                    ]);
                } catch (\Throwable $e) { error_log("AdminAuth audit error: " . $e->getMessage()); }

                session_write_close();
                header('Location: ' . BASE_URL . '/admin/dashboard');
                exit;
            }

            throw new \Exception('Invalid username or password.');
        } catch (\Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: ' . BASE_URL . '/admin/login');
            exit;
        }
    }

    /**
     * Check if running in development environment (localhost, ngrok, cloudflare tunnels, etc.)
     */
    private function isDevEnvironment(): bool
    {
        // Check SERVER_ADDR for localhost
        if (isset($_SERVER['SERVER_ADDR']) && in_array($_SERVER['SERVER_ADDR'], ['127.0.0.1', '::1', 'localhost'])) {
            return true;
        }

        // Check DEV_MODE constant
        if (defined('DEV_MODE') && constant('DEV_MODE') === true) {
            return true;
        }

        // Check for common tunnel hostnames
        $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';
        $tunnelPatterns = [
            'ngrok',
            'ngrok-free',
            'ngrok.io',
            'loca.lt',
            'localxpose',
            'cloudflare',
            'trycloudflare',
            'serveo',
            'sshportal',
            'pagekite',
            'tunnel',
        ];
        foreach ($tunnelPatterns as $pattern) {
            if (stripos($host, $pattern) !== false) {
                return true;
            }
        }

        // Check for X-Forwarded-For indicating tunnel
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR']) && strpos($_SERVER['HTTP_X_FORWARDED_FOR'], '127.0.0.1') !== false) {
            return true;
        }

        return false;
    }

    public function logout()
    {
        @session_start();
        // Kill persistent login too, else auto-login resurrects the session
        if (!empty($_COOKIE['remember_token'])) {
            try {
                require_once __DIR__ . '/../../../Services/Auth/RememberMeService.php';
                $parts = explode(':', (string)$_COOKIE['remember_token'], 2);
                if (count($parts) === 2) (new \App\Services\Auth\RememberMeService())->invalidateToken($parts[0]);
            } catch (\Throwable $e) { error_log('remember-me invalidate: ' . $e->getMessage()); }
            setcookie('remember_token', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        }
        session_destroy();
        header('Location: ' . BASE_URL . '/auth/login');
        exit;
    }
}
