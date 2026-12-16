<?php

namespace App\Http\Controllers\Employee;

require_once __DIR__ . '/../BaseController.php';

use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;
use App\Traits\AuthSessionTrait;
use App\Traits\DataScopeTrait;
use Exception;

/**
 * Employee Controller
 * Handles employee dashboard, authentication, and related operations.
 */
class EmployeeController extends BaseController
{
    use TenantAwareTrait, AuthSessionTrait, DataScopeTrait;

    public function __construct()
    {
        parent::__construct();
        $this->db = \App\Core\Database\Database::getInstance();
        $this->layout = 'layouts/employee';
    }

    /**
     * Show employee login page
     */
    public function login()
    {
        // Redirect if already logged in
        if ($this->isEmployeeLoggedIn()) {
            $this->redirect('/employee/dashboard');
        }

        if (isset($_GET['test_login'])) {
            // Block test_login bypass in production (same gate as AuthController/AdminAuthController)
            if ((defined('APP_ENV') && APP_ENV === 'production') || getenv('APP_ENV') === 'production') {
                http_response_code(403);
                exit('Forbidden in production');
            }
            $this->handleTestLogin($_GET['test_login']);
            return;
        }

        // Include employee login view
        $loginView = __DIR__ . '/../../../views/employees/login.php';
        if (file_exists($loginView)) { require_once $loginView; }
        else { $this->render('auth/login'); }
    }

    /**
     * Handle employee login authentication
     */
    public function authenticate()
    {
        try {
            // Validate CSRF token
            $submittedToken = $_POST['csrf_token'] ?? '';
            $sessionToken = $_SESSION['csrf_token'] ?? '';
            if (empty($submittedToken) || empty($sessionToken) || !hash_equals($sessionToken, $submittedToken)) {
                throw new Exception('Invalid CSRF token. Please try again.');
            }

            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';

            if (empty($email) || empty($password)) {
                throw new Exception('Please fill in all fields');
            }

            // Rate limiting: 5 attempts per minute per IP
            require_once __DIR__ . '/../../../Middleware/RateLimiter.php';
            \App\Middleware\RateLimiter::check('employee_login_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 5, 60);

            // Authenticate against unified users table (employee + manager + telecaller share the employee portal)
            [$tidSql, $tidParams] = $this->tenantWhere();
            $query = "SELECT * FROM users WHERE email = ? AND role IN ('employee','manager','telecaller','team_lead','telecalling_lead','sales_team_lead','support_lead','senior_accountant','accountant','developer','content_writer','graphic_designer','data_entry_operator','backoffice_staff') AND status = 'active'{$tidSql} LIMIT 1";
            $employee = $this->db->fetchOne($query, array_merge([$email], $tidParams));

            if ($employee && password_verify($password, $employee['password'])) {
                // 2FA check
                if (!empty($employee['two_factor_enabled']) && !empty($employee['two_factor_secret'])) {
                    $_SESSION['pending_2fa_user'] = [
                        'id'    => (int)$employee['id'],
                        'email' => $employee['email'],
                        'role'  => $employee['role'],
                    ];
                    $_SESSION['pending_2fa_attempts'] = 0;
                    session_regenerate_id(true);
                    header('Location: ' . BASE_URL . '/user/two-factor/verify');
                    exit;
                }

                // Establish session using trait (includes audit log + login notifications)
                // This sets: user_id, employee_id (employees.id), employee_user_id (users.id), employee_role, admin_id, etc.
                $this->establishSession($employee, $email, 'password');
                // Remember-me: persistent token only when the checkbox was ticked
                if (!empty($_POST['remember'])) {
                    try {
                        require_once __DIR__ . '/../../../Services/Auth/RememberMeService.php';
                        (new \App\Services\Auth\RememberMeService())->createToken((int)$employee['id']);
                    } catch (\Throwable $e) { error_log('remember-me create: ' . $e->getMessage()); }
                }
                
                // Fetch employee record for additional data
                [$tidSql, $tidParams] = $this->tenantWhere();
                $empRecord = $this->db->fetchOne(
                    "SELECT id, department, designation, employee_code FROM employees WHERE user_id = ?{$tidSql} LIMIT 1",
                    array_merge([$employee['id']], $tidParams)
                );
                
                // Employee portal specific session data (employee_id already set by trait to employees.id)
                $_SESSION['employee_user_id'] = (int)$employee['id'];     // users.id for reference
                $_SESSION['employee_email'] = $employee['email'];
                $_SESSION['employee_name'] = $employee['name'];
                $_SESSION['employee_role'] = $employee['role'];
                $_SESSION['employee_department'] = $empRecord['department'] ?? $employee['department'] ?? '';
                $_SESSION['employee_designation'] = $empRecord['designation'] ?? '';
                $_SESSION['employee_code'] = $empRecord['employee_code'] ?? '';
                $_SESSION['login_time'] = time();
                $_SESSION['csrf_token'] = $this->getCsrfToken();

                $this->logLoginAttempt($email, true);
                // Telecallers land on their dedicated portal dashboard,
                // matching RoleBasedDashboardController's telecaller branch.
                $this->redirect(($employee['role'] ?? '') === 'telecaller' ? '/telecaller/dashboard' : '/employee/dashboard');
            } else {
                throw new Exception('Invalid email or password');
            }
        } catch (\Throwable $e) {
            $this->logLoginAttempt($_POST['email'] ?? '', false, $e->getMessage());
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('/employee/login');
        }
    }

    /**
     * Log login attempt to database
     */
    private function logLoginAttempt($email, $success, $details = '')
    {
        try {
            $query = "INSERT INTO employee_activity_logs_unified (email, success, ip_address, user_agent, details, created_at)
                       VALUES (?, ?, ?, ?, ?, NOW())";
            $this->db->execute($query, [
                $email,
                $success ? 1 : 0,
                $_SERVER['REMOTE_ADDR'] ?? '',
                $_SERVER['HTTP_USER_AGENT'] ?? '',
                $details
            ]);
        } catch (\Throwable $e) {
            error_log('Login log error: ' . $e->getMessage());
        }
    }

    /**
     * Check if employee has permission for specific action
     */
    public function hasPermission($permission): bool
    {
        if (!isset($_SESSION['employee_id'])) {
            return false;
        }

        $role = $_SESSION['employee_role'] ?? 'employee';

        $permissions = [
            'employee' => ['view_dashboard', 'view_tasks', 'update_tasks'],
            'manager' => ['view_dashboard', 'view_tasks', 'update_tasks', 'manage_employees', 'view_reports'],
            'telecalling_executive' => ['view_dashboard', 'manage_leads', 'log_calls', 'view_scripts'],
            'hr_manager' => ['view_dashboard', 'manage_employees', 'process_payroll', 'schedule_reviews'],
            'legal_advisor' => ['view_dashboard', 'review_documents', 'handle_disputes', 'manage_compliance'],
            'ca' => ['view_dashboard', 'manage_finances', 'process_invoices', 'generate_reports'],
            'land_manager' => ['view_dashboard', 'manage_properties', 'schedule_visits', 'handle_acquisitions'],
            'operations_manager' => ['view_dashboard', 'manage_operations', 'approve_requests'],
            'marketing_executive' => ['view_dashboard', 'manage_campaigns', 'view_analytics'],
        ];

        return in_array($permission, $permissions[$role] ?? []);
    }

    /**
     * Get CSRF token
     */
    protected function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Show employee dashboard
     */
    public function dashboard()
    {
        if (!isset($_SESSION['employee_id'])) {
            $this->redirect('/employee/login');
        }

        $employeeId = $_SESSION['employee_id'];

        // Redirect to role-specific dashboard based on designation.
        // resolveDashboardRoute keys employees by users.id — pass the
        // canonical session user id, never the door-dependent employee_id.
        $dashboardRoute = $this->resolveDashboardRoute((int)($_SESSION['user_id'] ?? $_SESSION['employee_user_id'] ?? 0));
        if ($dashboardRoute) {
            $this->redirect($dashboardRoute);
            return;
        }

        // Fallback to generic employee dashboard
        $dashboardData = $this->getEmployeeDashboardData($employeeId);
        // GamificationService::forEmployee is keyed by users.id (same fix
        // as badges/rank below) — never the door-dependent employee_id.
        $gamify = $this->safeGamify('forEmployee', (int)($_SESSION['user_id'] ?? $_SESSION['employee_user_id'] ?? 0));

        // Load gamification badges and level metrics
        $userBadges = [];
        $allBadges = [];
        $userRank = 1;
        $userPoints = 0;
        $userLevel = 1;
        try {
            // Gamification is keyed by users.id — never fall back to the
            // door-dependent session employee_id (wrong id space here).
            $dashUserId = (int)($_SESSION['user_id'] ?? $_SESSION['employee_user_id'] ?? 0);
            $uStmt = $this->db->fetchOne("SELECT total_points, current_level FROM users WHERE id = ?", [$dashUserId]);
            if ($uStmt) {
                $userPoints = (int)($uStmt['total_points'] ?? 0);
                $userLevel = (int)($uStmt['current_level'] ?? 1);
            }
            if ($dashUserId > 0 && class_exists('\App\Services\Gamification\GamificationService')) {
                $gamificationService = new \App\Services\Gamification\GamificationService();
                $userBadges = $gamificationService->getUserBadges($dashUserId);
                $userRank = $gamificationService->getUserRank($dashUserId);
            }
            $allBadges = $this->db->fetchAll("SELECT * FROM badges WHERE is_active = 1 ORDER BY points_required ASC LIMIT 8") ?: [];
        } catch (\Throwable $e) {
            error_log('Employee dashboard gamification: ' . $e->getMessage());
        }

        $data = [
            'page_title' => 'Employee Dashboard',
            'page_description' => 'Employee portal dashboard for APS Dream Home',
            'dashboardData' => $dashboardData,
            'gamify' => $gamify,
            'user_badges' => $userBadges,
            'all_badges' => $allBadges,
            'user_rank' => $userRank,
            'user_points' => $userPoints,
            'user_level' => $userLevel,
        ];
        $this->render('employee_leads/dashboard', $data);
    }

    /**
     * Resolve the role-specific dashboard route for an employee based on designation
     */
    private function resolveDashboardRoute(int $userId): ?string
    {
        if ($userId <= 0) {
            return null;
        }
        try {
            $emp = $this->db->fetchOne(
                "SELECT e.designation, e.department
                 FROM employees e WHERE e.user_id = ? AND e.tenant_id = ? LIMIT 1",
                [$userId, $this->tenantId()]
            );
            if (!$emp || empty($emp['designation'])) {
                return null;
            }

            $mapping = $this->db->fetchOne(
                "SELECT dashboard_view FROM employee_designation_roles
                 WHERE designation = ? AND (department = ? OR department IS NULL)
                 LIMIT 1",
                [$emp['designation'], $emp['department']]
            );

            if (!$mapping || empty($mapping['dashboard_view'])) {
                return null;
            }

            // Map view path to route
            $viewRoutes = [
                'employee/hr_dashboard'               => '/employee/hr-dashboard',
                'employee/land_manager_dashboard'      => '/employee/land-dashboard',
                'employee/legal_dashboard'             => '/employee/legal-dashboard',
                'employee/telecalling_dashboard'       => '/employee/telecalling-dashboard',
                'employee/ca_dashboard'                => '/employee/ca-dashboard',
                'employee/finance_dashboard'           => '/employee/finance-dashboard',
                'employee/marketing_dashboard'         => '/employee/marketing-dashboard',
                'employee/it_dashboard'                => '/employee/it-dashboard',
                'employee/ops_dashboard'               => '/employee/ops-dashboard',
                'employee/sales_dashboard'             => '/employee/sales-dashboard',
                'employee/construction_dashboard'      => '/employee/construction-dashboard',
            ];

            return $viewRoutes[$mapping['dashboard_view']] ?? null;
        } catch (\Throwable $e) {
            error_log('Dashboard resolve error: ' . $e->getMessage());
            return null;
        }
    }

    private function safeGamify(string $method, int ...$args): array
    {
        try {
            $role = strtolower(str_replace('for', '', $method));
            $cacheKey1 = $args[0] ?? 0;
            $cacheKey2 = $args[1] ?? 0;
            return \App\Services\CacheService::getGamification(
                $role,
                (int)$cacheKey1,
                (int)$cacheKey2,
                function () use ($method, $args) {
                    $svc = new \App\Services\GamificationService();
                    return $svc->{$method}(...$args);
                }
            );
        } catch (\Throwable $e) {
            error_log('Gamification error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get employee dashboard data
     */
    private function getEmployeeDashboardData($employeeId)
    {
        try {
            $data = [];

            // Resolve both id spaces canonically: tasks/performance and the
            // employee-info lookup live in users.id space, while attendance
            // and activities live in employees.id space. The raw session
            // employee_id is door-dependent (employee_profiles.id via the
            // admin door vs employees.id via the employee door), which made
            // the greeting and counts follow the wrong person.
            // user_id wins over employee_user_id: impersonate() rewrites
            // user_id/employee_id to the target and never clears the
            // impersonator's employee_user_id, so preferring the latter
            // would resolve to the wrong person.
            $sessionUserId = (int)($_SESSION['user_id'] ?? $_SESSION['employee_user_id'] ?? 0);
            $empRow = $sessionUserId > 0
                ? $this->db->fetchOne("SELECT id FROM employees WHERE user_id = ? AND tenant_id = ? ORDER BY id LIMIT 1", [$sessionUserId, $this->tenantId()])
                : null;
            if ($empRow) {
                $employeesId = (int)$empRow['id'];
            } elseif ($sessionUserId > 0) {
                // No employees row: resolve via profile legacy_id (the
                // employees.id the AuthSessionTrait minted), tenant-scoped
                // and verified in-tenant with ownership predicate before
                // use, else 0 — never reinterpret the raw session
                // employee_id (door-dependent id space) as employees.id.
                $prof = $this->db->fetchOne("SELECT legacy_id FROM employee_profiles WHERE user_id = ? AND tenant_id = ? ORDER BY id LIMIT 1", [$sessionUserId, $this->tenantId()]);
                $legacyId = !empty($prof['legacy_id']) ? (int)$prof['legacy_id'] : 0;
                if ($legacyId > 0) {
                    // Verify by id+tenant only: profile-only-linked employees
                    // have employees.user_id NULL (a real creation path), so
                    // requiring user_id here made this branch unreachable.
                    // The profile row (user_id+tenant scoped) is the link.
                    $verified = $this->db->fetchOne("SELECT id FROM employees WHERE id = ? AND tenant_id = ? AND (user_id IS NULL OR user_id = ?) LIMIT 1", [$legacyId, $this->tenantId(), $sessionUserId]);
                    $employeesId = $verified ? $legacyId : 0;
                } else {
                    $employeesId = 0;
                }
            } else {
                // Legacy employee_id-only session with no user id anywhere:
                // fail closed (empty data) instead of reinterpreting the
                // door-dependent id in either id space.
                $employeesId = 0;
            }
            $usersId = $sessionUserId;

            // Get employee info
            $employeeQuery = "SELECT name, email, created_at FROM users WHERE id = ?";
            $employee = $this->db->fetchOne($employeeQuery, [$usersId]);
            $data['employee'] = $employee;

            // Get tasks
            $data['tasks'] = $this->getEmployeeTasks($usersId);

            // Get performance
            $data['performance'] = $this->getEmployeePerformance($usersId);

            // Get attendance
            $data['attendance'] = $this->getEmployeeAttendance($employeesId);

            // Get activities (list is capped at 10; total is the true count)
            $data['activities'] = $this->getEmployeeActivities($employeesId);
            $actCount = $this->db->fetchOne("SELECT COUNT(*) as c FROM employee_activities WHERE employee_id = ?", [$employeesId]);
            $data['activities_total'] = (int)($actCount['c'] ?? 0);

            // Get inquiries assigned to this employee
            try {
                // Canonical users.id from resolution above — not the stale
                // employee_user_id (impersonation keeps the admin's id there).
                $empUserId = $usersId;
                $inquiriesCount = $this->db->fetchOne(
                    "SELECT COUNT(*) as total, 
                            SUM(CASE WHEN status IN ('pending', 'new') THEN 1 ELSE 0 END) as pending_cnt
                     FROM inquiries WHERE assigned_to = ?",
                    [$empUserId]
                );
                $data['inquiries_stats'] = [
                    'total' => (int)($inquiriesCount['total'] ?? 0),
                    'pending' => (int)($inquiriesCount['pending_cnt'] ?? 0),
                ];
            } catch (\Throwable $e) {
                $data['inquiries_stats'] = ['total' => 0, 'pending' => 0];
            }

            // Get department requests for this employee's department
            try {
                $deptService = new \App\Services\DepartmentRequestService();
                $empRole = $_SESSION['employee_role'] ?? 'employee';
                $deptCode = $deptService->getDepartmentForUser($empRole);
                if ($deptCode) {
                    $data['dept_requests'] = [
                        'pending' => $deptService->getPendingCount($deptCode),
                        'stats' => $deptService->getStats($deptCode),
                    ];
                } else {
                    $data['dept_requests'] = null;
                }
            } catch (\Throwable $e) {
                error_log('Employee dashboard dept requests error: ' . $e->getMessage());
                $data['dept_requests'] = null;
            }

            return $data;
        } catch (\Throwable $e) {
            error_log("Dashboard data error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get employee tasks
     */
    private function getEmployeeTasks($employeeId)
    {
        $query = "SELECT * FROM tasks WHERE assigned_to = ? ORDER BY created_at DESC LIMIT 10";
        return $this->db->fetchAll($query, [$employeeId]);
    }

    /**
     * Get employee performance metrics
     */
    private function getEmployeePerformance($employeeId, $period = 'month')
    {
        try {
            $performance = [];

            // Get completed tasks count
            $completedQuery = "SELECT COUNT(*) as completed FROM tasks WHERE assigned_to = ? AND status = 'completed'";
            if ($period === 'month') {
                $completedQuery .= " AND MONTH(created_at) = MONTH(CURRENT_DATE)";
            }
            $completed = $this->db->fetchOne($completedQuery, [$employeeId]);
            $performance['completed_tasks'] = $completed['completed'] ?? 0;

            // Get pending tasks count
            $pendingQuery = "SELECT COUNT(*) as pending FROM tasks WHERE assigned_to = ? AND status = 'pending'";
            if ($period === 'month') {
                $pendingQuery .= " AND MONTH(created_at) = MONTH(CURRENT_DATE)";
            }
            $pending = $this->db->fetchOne($pendingQuery, [$employeeId]);
            $performance['pending_tasks'] = $pending['pending'] ?? 0;

            return $performance;
        } catch (\Throwable $e) {
            error_log("Performance data error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get employee attendance records
     */
    private function getEmployeeAttendance($employeeId, $filters = [])
    {
        try {
            $query = "SELECT * FROM employee_attendance WHERE employee_id = ?";
            $params = [$employeeId];

            if (!empty($filters['month'])) {
                $query .= " AND MONTH(attendance_date) = ?";
                $params[] = $filters['month'];
            }

            $query .= " ORDER BY attendance_date DESC, check_in_time DESC LIMIT 30";

            return $this->db->fetchAll($query, $params);
        } catch (\Throwable $e) {
            error_log("Attendance data error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get employee activities
     */
    private function getEmployeeActivities($employeeId)
    {
        try {
            return $this->db->fetchAll(
                "SELECT * FROM employee_activities WHERE employee_id = ? ORDER BY created_at DESC LIMIT 10",
                [$employeeId]
            );
        } catch (\Throwable $e) {
            error_log("Activities data error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Optional browser geolocation from a web check-in/out request.
     * Returns a sanitized position array, or null when no usable coords
     * were sent (denied permission, unsupported browser, non-secure
     * context) — web check-in must never depend on location consent.
     */
    private function geoPositionFromRequest(): ?array
    {
        $raw = file_get_contents('php://input') ?: '';
        $body = [];
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $body = $decoded;
            }
        }
        if (empty($body)) {
            $body = $_POST;
        }
        $lat = $body['latitude'] ?? $body['lat'] ?? null;
        $lng = $body['longitude'] ?? $body['lng'] ?? null;
        if (!is_numeric($lat) || !is_numeric($lng)) {
            return null;
        }
        $lat = (float) $lat;
        $lng = (float) $lng;
        if ($lat == 0.0 && $lng == 0.0) {
            return null;
        }
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return null;
        }
        $pos = ['latitude' => $lat, 'longitude' => $lng];
        foreach (['accuracy_m', 'altitude_m', 'speed_kmh'] as $key) {
            if (isset($body[$key]) && is_numeric($body[$key])) {
                $pos[$key] = (float) $body[$key];
            }
        }
        return $pos;
    }

    /**
     * Additive geo side-write for web check-in/out (Round-6): records the
     * same employee_checkins row the mobile geo-attendance API writes.
     * Legacy employee_attendance stays the payroll record of truth and
     * is always written first; geo failures are logged, never surfaced.
     */
    private function geoSideWrite(string $action, ?array $pos): void
    {
        if ($pos === null) {
            return;
        }
        try {
            $userId = (int) ($_SESSION['employee_user_id'] ?? $_SESSION['user_id'] ?? 0);
            if ($userId <= 0) {
                return;
            }
            $service = new \App\Services\HR\GeoCheckinService();
            if ($action === 'in') {
                $service->checkIn($userId, $pos);
            } else {
                $service->checkOut($userId, $pos);
            }
        } catch (\Throwable $e) {
            error_log('EmployeeController geo side-write (' . $action . ') failed: ' . $e->getMessage());
        }
    }

    /**
     * Record employee attendance (check-in)
     */
    public function checkIn()
    {
        $this->middleware('employee.auth');

        try {
            $employeeId = $_SESSION['employee_id'];
            // Canonical employees.id: raw session employee_id is
            // door-dependent (profiles.id via admin test door), which made
            // the existence gate below check in the WRONG employee on id
            // collision. Resolve via session users.id first (tenant-scoped);
            // the gate/insert below then run in the correct id space.
            $sessUid = (int)($_SESSION['user_id'] ?? $_SESSION['employee_user_id'] ?? 0);
            if ($sessUid > 0) {
                $canon = $this->db->fetchOne("SELECT id FROM employees WHERE user_id = ? AND tenant_id = ? ORDER BY id LIMIT 1", [$sessUid, $this->tenantId()]);
                if ($canon) {
                    $employeeId = (int)$canon['id'];
                } else {
                    // Profile-only-linked fallback, verified in-tenant with
                    // ownership predicate; unresolved fails closed to 0
                    // (existence gate below answers honestly, no wrong-person
                    // check-in on a colliding raw session id).
                    $prof = $this->db->fetchOne("SELECT legacy_id FROM employee_profiles WHERE user_id = ? AND tenant_id = ? ORDER BY id LIMIT 1", [$sessUid, $this->tenantId()]);
                    $legacyId = !empty($prof['legacy_id']) ? (int)$prof['legacy_id'] : 0;
                    $verified = $legacyId > 0 ? $this->db->fetchOne("SELECT id FROM employees WHERE id = ? AND tenant_id = ? AND (user_id IS NULL OR user_id = ?) LIMIT 1", [$legacyId, $this->tenantId(), $sessUid]) : null;
                    $employeeId = $verified ? $legacyId : 0;
                }
            }
            $checkInTime = date('Y-m-d H:i:s');

            // Check if already checked in today
            $checkQuery = "SELECT id FROM employee_attendance WHERE employee_id = ? AND attendance_date = CURDATE()";
            $existing = $this->db->fetchOne($checkQuery, [$employeeId]);

            if ($existing) {
                throw new Exception('Already checked in today');
            }

            // employee_attendance.employee_id is an FK to employees.id; some
            // sessions (synthetic/legacy) carry an id with no employees row.
            // Answer honestly instead of faulting 1452 on the insert.
            $empRow = $this->db->fetchOne(
                "SELECT id FROM employees WHERE id = ? AND tenant_id = ? LIMIT 1",
                [$employeeId, $this->tenantId()]
            );
            if (!$empRow) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'Employee record not found for this account. Please contact HR.'
                ]);
                return;
            }

            // Insert attendance record
            $query = "INSERT INTO employee_attendance (employee_id, attendance_date, check_in_time, status) VALUES (?, CURDATE(), ?, 'present')";
            $this->db->execute($query, [$employeeId, $checkInTime]);

            // Additive geo record (same employee_checkins row as mobile);
            // legacy attendance above stays the payroll record of truth.
            $this->geoSideWrite('in', $this->geoPositionFromRequest());

            $this->jsonResponse([
                'success' => true,
                'message' => 'Checked in successfully'
            ]);
        } catch (\Throwable $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Record employee attendance (check-out)
     */
    public function checkOut()
    {
        $this->middleware('employee.auth');

        try {
            $employeeId = $_SESSION['employee_id'];
            // Canonical employees.id resolution (mirrors checkIn): raw
            // session employee_id is door-dependent and could check out
            // another employee's attendance row on id collision.
            $sessUid = (int)($_SESSION['user_id'] ?? $_SESSION['employee_user_id'] ?? 0);
            if ($sessUid > 0) {
                $canon = $this->db->fetchOne("SELECT id FROM employees WHERE user_id = ? AND tenant_id = ? ORDER BY id LIMIT 1", [$sessUid, $this->tenantId()]);
                if ($canon) {
                    $employeeId = (int)$canon['id'];
                } else {
                    // Verified profile-legacy leg (mirrors checkIn);
                    // unresolved fails closed to 0 so the attendance
                    // lookup below finds nothing instead of closing a
                    // colliding stranger's row.
                    $prof = $this->db->fetchOne("SELECT legacy_id FROM employee_profiles WHERE user_id = ? AND tenant_id = ? ORDER BY id LIMIT 1", [$sessUid, $this->tenantId()]);
                    $legacyId = !empty($prof['legacy_id']) ? (int)$prof['legacy_id'] : 0;
                    $verified = $legacyId > 0 ? $this->db->fetchOne("SELECT id FROM employees WHERE id = ? AND tenant_id = ? AND (user_id IS NULL OR user_id = ?) LIMIT 1", [$legacyId, $this->tenantId(), $sessUid]) : null;
                    $employeeId = $verified ? $legacyId : 0;
                }
            }
            $checkOutTime = date('Y-m-d H:i:s');

            // Update today's attendance record
            $query = "SELECT id, check_in_time FROM employee_attendance WHERE employee_id = ? AND attendance_date = CURDATE()";
            $attendance = $this->db->fetchOne($query, [$employeeId]);

            if (!$attendance) {
                throw new Exception('No check-in record found for today');
            }

            // S852: no writer or trigger ever populated hours_worked, while the
            // self-service attendance report reads SUM(hours_worked) — every
            // completed day showed 0.00 hours. Derive it from the real interval,
            // clamped to [0, 24h] so a bad/legacy check-in cannot write a negative
            // or out-of-range decimal(4,2) value. Overtime stays a policy decision.
            $minutes = 0;
            if (!empty($attendance['check_in_time'])) {
                $minutes = (int)round((strtotime($checkOutTime) - strtotime($attendance['check_in_time'])) / 60);
                $minutes = max(0, min($minutes, 24 * 60));
            }
            $hoursWorked = round($minutes / 60, 2);

            $updateQuery = "UPDATE employee_attendance SET check_out_time = ?, hours_worked = ? WHERE id = ?";
            $this->db->execute($updateQuery, [$checkOutTime, $hoursWorked, $attendance['id']]);

            // Additive geo checkout stamp (same row as mobile geo-attendance).
            $this->geoSideWrite('out', $this->geoPositionFromRequest());

            $this->jsonResponse([
                'success' => true,
                'message' => 'Checked out successfully'
            ]);
        } catch (\Throwable $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Update task status
     */
    public function updateTask()
    {
        $this->middleware('employee.auth');

        try {
            $taskId = $_POST['task_id'] ?? 0;
            $status = $_POST['status'] ?? '';
            $employeeId = $_SESSION['employee_id'];

            if (empty($taskId) || empty($status)) {
                throw new Exception('Invalid request');
            }

            // Update task
            $query = "UPDATE tasks SET status = ?, updated_at = NOW() WHERE id = ? AND assigned_to = ?";
            $this->db->execute($query, [$status, $taskId, $employeeId]);

            $this->jsonResponse([
                'success' => true,
                'message' => 'Task updated successfully'
            ]);
        } catch (\Throwable $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get employee profile
     */
    public function profile()
    {
        $this->middleware('employee.auth');

        $employeeId = $_SESSION['employee_id'];

        // Get employee details
        $query = "SELECT id, name, email, phone, created_at FROM users WHERE id = ?";
        $employee = $this->db->fetchOne($query, [$employeeId]);

        // Define BASE_PATH for shared view
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 4));
        }

        $userRole = 'employee';
        $profileUrl = BASE_URL . '/employee/profile';
        $securityUrl = null;
        $canEdit = true;

        $this->render('shared/profile', [
            'user' => $employee,
            'userRole' => $userRole,
            'profileUrl' => $profileUrl,
            'securityUrl' => $securityUrl,
            'canEdit' => $canEdit,
        ]);
    }

    /**
     * Update employee profile
     */
    public function updateProfile()
    {
        $this->middleware('employee.auth');

        try {
            $employeeId = $_SESSION['employee_id'];
            $name = $_POST['name'] ?? '';
            $phone = $_POST['phone'] ?? '';

            if (empty($name)) {
                throw new Exception('Name is required');
            }

            // Update profile
            $query = "UPDATE users SET name = ?, phone = ?, updated_at = NOW() WHERE id = ?";
            $this->db->execute($query, [$name, $phone, $employeeId]);

            // Update session
            $_SESSION['employee_name'] = $name;

            $this->jsonResponse([
                'success' => true,
                'message' => 'Profile updated successfully'
            ]);
        } catch (\Throwable $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Show change password page
     */
    public function changePasswordView()
    {
        $this->middleware('employee.auth');
        $data = [
            'page_title' => 'Change Password',
            'page_description' => 'Update your account password',
        ];
        $this->render('employee_leads/change_password', $data);
    }

    /**
     * Handle change password POST
     */
    public function changePassword()
    {
        $this->middleware('employee.auth');

        $employeeId = $_SESSION['employee_id'] ?? 0;
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword)) {
            $_SESSION['error'] = 'All fields are required';
            $this->redirect('/employee/change-password');
            return;
        }

        if (strlen($newPassword) < 6) {
            $_SESSION['error'] = 'New password must be at least 6 characters';
            $this->redirect('/employee/change-password');
            return;
        }

        if ($newPassword !== $confirmPassword) {
            $_SESSION['error'] = 'New passwords do not match';
            $this->redirect('/employee/change-password');
            return;
        }

        $svc = new \App\Services\UserRegistrationService();
        $result = $svc->changePassword($employeeId, $currentPassword, $newPassword);

        if ($result['success']) {
            $_SESSION['success'] = $result['message'];
        } else {
            $_SESSION['error'] = $result['message'];
        }

        $this->redirect('/employee/change-password');
    }

    /**
     * Logout employee
     */
    public function logout()
    {
        if (isset($_SESSION['employee_email'])) {
            $this->logLoginAttempt($_SESSION['employee_email'], true, 'logout');
        }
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
        $this->redirect('/employee/login');
    }

    /**
     * Check if employee is logged in
     */
    /**
     * Run a query and return [] when the table/column does not exist.
     * Dashboard tiles must never 500 the whole page.
     */
    private function safeFetchAll(string $sql, array $params = []): array
    {
        try {
            return $this->db->fetchAll($sql, $params) ?: [];
        } catch (\Throwable $e) {
            error_log('[EmployeeController::safeFetchAll] ' . $e->getMessage());
            return [];
        }
    }

    private function isEmployeeLoggedIn()
    {
        return isset($_SESSION['employee_id']) && !empty($_SESSION['employee_id']);
    }

    /**
     * Middleware to check employee authentication
     */
    protected function middleware(string $name, array $options = []): void
    {
        if ($name === 'employee.auth' && !$this->isEmployeeLoggedIn()) {
            $this->redirect('/employee/login');
        }

        // Call parent middleware
        parent::middleware($name, $options);
    }

    // ── Employee Tasks ──
    public function tasks()
    {
        $employeeId = $_SESSION['employee_id'] ?? 0;
        // Tasks are assigned by users.id (admin TaskController assigns users.id), not by employee_profiles.id.
        $taskOwnerId = (int)($_SESSION['employee_user_id'] ?? $employeeId);
        $tasks = [];
        $stats = ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'completed' => 0, 'overdue' => 0];
        if ($taskOwnerId > 0) {
            try {
                $tasks = $this->db->fetchAll(
                    "SELECT t.*, u.name AS assigned_by_name FROM tasks t LEFT JOIN users u ON t.created_by = u.id WHERE t.assigned_to = ? ORDER BY FIELD(t.priority, 'high', 'medium', 'low'), t.due_date ASC",
                    [$taskOwnerId]
                );
                $stats['total'] = count($tasks);
                $now = date('Y-m-d');
                foreach ($tasks as $t) {
                    $s = strtolower($t['status'] ?? '');
                    if ($s === 'completed') $stats['completed']++;
                    elseif ($s === 'in progress') $stats['in_progress']++;
                    else {
                        $stats['pending']++;
                        if (!empty($t['due_date']) && $t['due_date'] < $now && $s !== 'completed') $stats['overdue']++;
                    }
                }
            } catch (\Throwable $e) { $tasks = []; }
        }
        $this->render('employee_leads/tasks', [
            'page_title' => 'My Tasks',
            'page_description' => 'View and manage your assigned tasks',
            'tasks' => $tasks,
            'stats' => $stats,
        ]);
    }

    /**
     * Task kanban board (Round-4 verify A): same tasks table + same
     * status-update endpoint as the list view, arranged in
     * Pending / In Progress / Completed columns.
     */
    public function taskKanban()
    {
        $employeeId = $_SESSION['employee_id'] ?? 0;
        $taskOwnerId = (int)($_SESSION['employee_user_id'] ?? $employeeId);
        $columns = ['pending' => [], 'in_progress' => [], 'completed' => [], 'other' => []];
        if ($taskOwnerId > 0) {
            try {
                $tasks = $this->db->fetchAll(
                    "SELECT t.*, u.name AS assigned_by_name FROM tasks t LEFT JOIN users u ON t.created_by = u.id WHERE t.assigned_to = ? ORDER BY FIELD(t.priority, 'high', 'medium', 'low'), t.due_date ASC",
                    [$taskOwnerId]
                ) ?: [];
                foreach ($tasks as $t) {
                    $s = strtolower(trim((string) ($t['status'] ?? 'pending')));
                    if ($s === 'completed') {
                        $columns['completed'][] = $t;
                    } elseif ($s === 'in progress' || $s === 'in_progress') {
                        $columns['in_progress'][] = $t;
                    } elseif ($s === 'pending' || $s === '') {
                        $columns['pending'][] = $t;
                    } else {
                        $columns['other'][] = $t;
                    }
                }
            } catch (\Throwable $e) {
                error_log('EmployeeController::taskKanban: ' . $e->getMessage());
            }
        }
        $this->render('employee_leads/task_kanban', [
            'page_title' => 'Task Board',
            'page_description' => 'Kanban view of your assigned tasks',
            'columns' => $columns,
        ]);
    }

    /**
     * My site-visit calendar (Round-4 verify A): month grid of visits
     * assigned to me. Read-only; admin calendar stays the full view.
     */
    public function visitCalendar()
    {
        $employeeId = $_SESSION['employee_id'] ?? 0;
        $me = (int) ($_SESSION['employee_user_id'] ?? $employeeId);

        $monthParam = (string) ($_GET['month'] ?? date('Y-m'));
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam) !== 1) {
            $monthParam = date('Y-m');
        }
        $start = $monthParam . '-01';
        $end = date('Y-m-t', strtotime($start));

        $byDate = [];
        $total = 0;
        if ($me > 0) {
            try {
                $tid = (int) $this->tenantId();
                $tidSql = $tid > 1 ? ' AND sv.tenant_id = ?' : '';
                $visits = $this->db->fetchAll(
                    "SELECT sv.id, sv.visit_date, sv.visit_time, sv.duration_minutes, sv.status,
                            sv.visitor_name, sv.visitor_phone, c.name AS colony_name
                     FROM site_visits sv
                     LEFT JOIN colonies c ON c.id = sv.colony_id
                     WHERE (sv.assigned_to = ? OR sv.agent_id = ?)
                       AND sv.visit_date BETWEEN ? AND ?{$tidSql}
                     ORDER BY sv.visit_date ASC, sv.visit_time ASC",
                    array_merge([$me, $me, $start, $end], $tid > 1 ? [$tid] : [])
                ) ?: [];
                foreach ($visits as $v) {
                    $byDate[$v['visit_date']][] = $v;
                }
                $total = count($visits);
            } catch (\Throwable $e) {
                error_log('EmployeeController::visitCalendar: ' . $e->getMessage());
            }
        }

        $this->render('employee_leads/visit_calendar', [
            'page_title' => 'My Site Visit Calendar',
            'page_description' => 'Site visits assigned to you, by day',
            'month_param' => $monthParam,
            'month_label' => date('F Y', strtotime($start)),
            'by_date' => $byDate,
            'first_dow' => (int) date('N', strtotime($start)),
            'days_in_month' => (int) date('t', strtotime($start)),
            'prev_month' => date('Y-m', strtotime($start . ' -1 month')),
            'next_month' => date('Y-m', strtotime($start . ' +1 month')),
            'total_visits' => $total,
        ]);
    }

    /**
     * Cross-department visibility (Round-8): handoff chain for leads
     * assigned to me — who had the lead before/after me, across
     * departments. Read-only; handoffs are recorded by the admin lead
     * desk (DepartmentHandoffService).
     */
    public function crossDept()
    {
        $employeeId = $_SESSION['employee_id'] ?? 0;
        $me = (int) ($_SESSION['employee_user_id'] ?? $employeeId);
        $rows = [];
        if ($me > 0) {
            try {
                $tid = (int) $this->tenantId();
                $tidSql = $tid > 1 ? ' AND dh.tenant_id = ?' : '';
                $rows = $this->db->fetchAll(
                    "SELECT dh.id, dh.lead_id, dh.from_stage, dh.to_stage, dh.note, dh.created_at,
                            l.name AS lead_name, l.phone AS lead_phone, l.status AS lead_status,
                            u.name AS actor_name
                     FROM department_handoffs dh
                     JOIN leads l ON l.id = dh.lead_id
                     LEFT JOIN users u ON u.id = dh.actor_id
                     WHERE (l.assigned_to = ? OR dh.actor_id = ?) AND l.deleted_at IS NULL{$tidSql}
                     ORDER BY dh.created_at DESC LIMIT 100",
                    array_merge([$me, $me], $tid > 1 ? [$tid] : [])
                ) ?: [];
            } catch (\Throwable $e) {
                error_log('EmployeeController::crossDept: ' . $e->getMessage());
            }
        }

        $this->render('employee_leads/cross_dept', [
            'page_title' => 'Cross-Department Handoffs',
            'page_description' => 'Handoff chain for leads assigned to you',
            'rows' => $rows,
        ]);
    }

    /**
     * Field-visit GPS review: employee check-ins with location, zone
     * verdicts and mock/out-of-zone flags. Employees see their own;
     * manager/admin/HR roles see the tenant (optional employee
     * filter). Read-only — attendance review stays in Attendance.
     */
    public function fieldVisitGps()
    {
        $employeeId = (int) ($_SESSION['employee_id'] ?? 0);
        $role = (string) ($_SESSION['role'] ?? $_SESSION['admin_role'] ?? '');
        // NOTE: $_SESSION['admin_id'] is set for EVERY staff role by
        // AuthSessionTrait (employee/telecaller included) — it must
        // never be used as a see-all signal (security audit 2026-12-09).
        $canSeeAll = in_array($role, ['manager', 'admin', 'super_admin', 'hr_manager', 'hr'], true);
        if ($employeeId <= 0 && !$canSeeAll) {
            $this->redirect('/employee/login');
            return;
        }

        $date = (string) ($_GET['date'] ?? date('Y-m-d'));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            $date = date('Y-m-d');
        }

        $rows = [];
        $employees = [];
        $stats = ['total' => 0, 'valid' => 0, 'flagged' => 0, 'mock' => 0];
        if ($employeeId > 0 || $canSeeAll) {
            try {
                $tid = (int) $this->tenantId();
                $tidSql = ' AND c.tenant_id = ?';
                $where = " WHERE c.work_date = ?{$tidSql}";
                $params = [$date, $tid];
                if (!$canSeeAll) {
                    $where .= ' AND c.employee_id = ?';
                    $params[] = $employeeId;
                } else {
                    $filterId = (int) ($_GET['employee_id'] ?? 0);
                    if ($filterId > 0) {
                        $where .= ' AND c.employee_id = ?';
                        $params[] = $filterId;
                    }
                    $tidSqlEmp = ' AND e.tenant_id = ?';
                    $employees = $this->db->fetchAll(
                        "SELECT e.id, e.name FROM employees e WHERE e.status = 'active'{$tidSqlEmp} ORDER BY e.name ASC LIMIT 300",
                        [$tid]
                    ) ?: [];
                }

                $rows = $this->db->fetchAll(
                    "SELECT c.id, c.employee_id, c.work_date, c.check_in_at, c.check_out_at,
                            c.check_in_lat, c.check_in_lng, c.check_in_accuracy_m,
                            c.is_mock_gps, c.inside_zone, c.zone_name, c.distance_from_zone_m,
                            c.status, c.review_note, e.name AS employee_name
                     FROM employee_checkins c
                     LEFT JOIN employees e ON e.id = c.employee_id
                     {$where}
                     ORDER BY c.check_in_at DESC LIMIT 200",
                    $params
                ) ?: [];

                foreach ($rows as $r) {
                    $stats['total']++;
                    if (($r['status'] ?? '') === 'valid') {
                        $stats['valid']++;
                    } else {
                        $stats['flagged']++;
                    }
                    if (!empty($r['is_mock_gps'])) {
                        $stats['mock']++;
                    }
                }
            } catch (\Throwable $e) {
                error_log('EmployeeController::fieldVisitGps: ' . $e->getMessage());
                $rows = [];
            }
        }

        $this->render('employee_leads/field_visit_gps', [
            'page_title' => 'Field Visit GPS',
            'page_description' => 'Check-ins with location and zone verdicts',
            'rows' => $rows,
            'employees' => $employees,
            'can_see_all' => $canSeeAll,
            'selected_employee' => (int) ($_GET['employee_id'] ?? 0),
            'selected_date' => $date,
            'stats' => $stats,
        ]);
    }

    /** Manager/HR/admin gate for inventory mutations. Role list only:
     *  $_SESSION['admin_id'] exists for every staff role (see
     *  fieldVisitGps note) and must not widen this gate. */
    private function equipmentCanManage(): bool
    {
        $role = (string) ($_SESSION['role'] ?? $_SESSION['admin_role'] ?? '');
        return in_array($role, ['manager', 'admin', 'super_admin', 'hr_manager', 'hr'], true);
    }

    /**
     * Equipment inventory (planner): tools/devices issued to staff.
     * Managers/HR see the tenant inventory and can add/assign/return;
     * employees see what is issued to them. Backed by the
     * equipment_inventory table (scripts/create_equipment_inventory_table.php).
     */
    public function equipment()
    {
        $employeeId = (int) ($_SESSION['employee_id'] ?? 0);
        $canManage = $this->equipmentCanManage();
        if ($employeeId <= 0 && !$canManage) {
            $this->redirect('/employee/login');
            return;
        }
        $items = [];
        $employees = [];
        $stats = ['total' => 0, 'available' => 0, 'assigned' => 0, 'maintenance' => 0];
        if ($employeeId > 0 || $canManage) {
            try {
                $tid = (int) $this->tenantId();
                $tidSql = ' AND ei.tenant_id = ?';
                $params = [$tid];
                $where = '';
                if (!$canManage) {
                    $where = ' AND ei.assigned_to = ?';
                    $params[] = $employeeId;
                }
                $items = $this->db->fetchAll(
                    "SELECT ei.id, ei.name, ei.category, ei.serial_no, ei.status, ei.assigned_to,
                            ei.assigned_at, ei.condition_notes, e.name AS employee_name
                     FROM equipment_inventory ei
                     LEFT JOIN employees e ON e.id = ei.assigned_to
                     WHERE 1=1{$tidSql}{$where}
                     ORDER BY ei.status ASC, ei.name ASC LIMIT 300",
                    $params
                ) ?: [];
                foreach ($items as $it) {
                    $stats['total']++;
                    $st = (string) ($it['status'] ?? 'available');
                    if (isset($stats[$st])) {
                        $stats[$st]++;
                    }
                }
                if ($canManage) {
                    $tidSqlEmp = ' AND e2.tenant_id = ?';
                    $employees = $this->db->fetchAll(
                        "SELECT e2.id, e2.name FROM employees e2 WHERE e2.status = 'active'{$tidSqlEmp} ORDER BY e2.name ASC LIMIT 300",
                        [$tid]
                    ) ?: [];
                }
            } catch (\Throwable $e) {
                error_log('EmployeeController::equipment: ' . $e->getMessage());
                $items = [];
            }
        }

        $this->render('employee_leads/equipment', [
            'page_title' => 'Equipment Inventory',
            'page_description' => 'Tools and devices issued to staff',
            'items' => $items,
            'employees' => $employees,
            'can_manage' => $canManage,
            'stats' => $stats,
        ]);
    }

    public function storeEquipment()
    {
        if (!$this->equipmentCanManage()) {
            $this->setFlash('error', 'Only managers/HR can add equipment');
            $this->redirect('/employee/equipment');
            return;
        }
        $this->validateCsrfOrFail();
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            $this->setFlash('error', 'Equipment name is required');
            $this->redirect('/employee/equipment');
            return;
        }
        $tid = (int) $this->tenantId();
        $this->db->insert('equipment_inventory', [
            'tenant_id' => $tid,
            'name' => $name,
            'category' => trim((string) ($_POST['category'] ?? '')) ?: null,
            'serial_no' => trim((string) ($_POST['serial_no'] ?? '')) ?: null,
            'status' => 'available',
            'condition_notes' => trim((string) ($_POST['condition_notes'] ?? '')) ?: null,
            'created_by' => (int) ($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0) ?: null,
        ]);
        $this->setFlash('success', 'Equipment added to inventory');
        $this->redirect('/employee/equipment');
    }

    public function assignEquipment($id)
    {
        if (!$this->equipmentCanManage()) {
            $this->setFlash('error', 'Only managers/HR can assign equipment');
            $this->redirect('/employee/equipment');
            return;
        }
        $this->validateCsrfOrFail();
        $id = (int) $id;
        $tid = (int) $this->tenantId();
        $employeeId = (int) ($_POST['employee_id'] ?? 0);
        $emp = $employeeId > 0 ? $this->db->fetchOne(
            "SELECT id, name FROM employees WHERE id = ? AND tenant_id = ? AND status = 'active' LIMIT 1",
            [$employeeId, $tid]
        ) : null;
        if (!$emp) {
            $this->setFlash('error', 'Selected employee not found');
            $this->redirect('/employee/equipment');
            return;
        }
        $this->db->execute(
            "UPDATE equipment_inventory SET status = 'assigned', assigned_to = ?, assigned_at = NOW(), updated_at = NOW()
             WHERE id = ? AND tenant_id = ? AND status = 'available'",
            [$employeeId, $id, $tid]
        );
        $this->setFlash('success', 'Equipment assigned to ' . (string) ($emp['name'] ?? 'employee'));
        $this->redirect('/employee/equipment');
    }

    public function returnEquipment($id)
    {
        $this->validateCsrfOrFail();
        $id = (int) $id;
        $tid = (int) $this->tenantId();
        $myEmployeeId = (int) ($_SESSION['employee_id'] ?? 0);
        if ($this->equipmentCanManage()) {
            $this->db->execute(
                "UPDATE equipment_inventory SET status = 'available', assigned_to = NULL, assigned_at = NULL, updated_at = NOW()
                 WHERE id = ? AND tenant_id = ? AND status = 'assigned'",
                [$id, $tid]
            );
        } elseif ($myEmployeeId > 0) {
            // Employees can only return their own issued items.
            $this->db->execute(
                "UPDATE equipment_inventory SET status = 'available', assigned_to = NULL, assigned_at = NULL, updated_at = NOW()
                 WHERE id = ? AND tenant_id = ? AND assigned_to = ? AND status = 'assigned'",
                [$id, $tid, $myEmployeeId]
            );
        } else {
            $this->setFlash('error', 'Please sign in to return equipment');
            $this->redirect('/employee/equipment');
            return;
        }
        $this->setFlash('success', 'Equipment marked as returned');
        $this->redirect('/employee/equipment');
    }

    // ── Employee Activities ──
    public function activities()
    {
        $employeeId = $_SESSION['employee_id'] ?? 0;
        $activities = [];
        $stats = ['total' => 0, 'today' => 0, 'this_week' => 0, 'types' => []];
        $filter = $_GET['type'] ?? '';
        if ($employeeId > 0) {
            try {
                $where = "WHERE user_id = ?";
                $params = [$employeeId];
                if ($filter && in_array($filter, ['login','task','attendance','leave','document','system'])) {
                    $where .= " AND action = ?";
                    $params[] = $filter;
                }
                $activities = $this->db->fetchAll(
                    "SELECT * FROM user_activity_logs_unified {$where} ORDER BY created_at DESC LIMIT 100",
                    $params
                );
                $stats['total'] = count($activities);
                $today = date('Y-m-d');
                $weekAgo = date('Y-m-d', strtotime('-7 days'));
                foreach ($activities as $a) {
                    $ts = substr($a['created_at'] ?? '', 0, 10);
                    if ($ts === $today) $stats['today']++;
                    if ($ts >= $weekAgo) $stats['this_week']++;
                    $act = $a['action'] ?? 'other';
                    $stats['types'][$act] = ($stats['types'][$act] ?? 0) + 1;
                }
            } catch (\Throwable $e) { $activities = []; }
        }
        $this->render('employee_leads/activities', [
            'page_title' => 'Activity Timeline',
            'page_description' => 'Your recent activity history',
            'activities' => $activities,
            'stats' => $stats,
            'filter' => $filter,
        ]);
    }

    public function attendance()
    {
        $employeeId = (int)($_SESSION['employee_id'] ?? 0);
        $attendance = [];
        $stats = ['present' => 0, 'absent' => 0, 'late' => 0, 'half_day' => 0, 'total_hours' => 0];
        $month = $_GET['month'] ?? date('Y-m');
        if ($employeeId > 0) {
            try {
                $attendance = $this->db->fetchAll(
                    "SELECT attendance_date AS date, check_in_time AS check_in, check_out_time AS check_out, hours_worked AS hours, status FROM employee_attendance WHERE employee_id = ? AND DATE_FORMAT(attendance_date, '%Y-%m') = ? ORDER BY attendance_date DESC",
                    [$employeeId, $month]
                );
                foreach ($attendance as $a) {
                    $s = strtolower($a['status'] ?? '');
                    if ($s === 'present' || $s === 'full day') $stats['present']++;
                    elseif ($s === 'absent') $stats['absent']++;
                    elseif ($s === 'late') $stats['late']++;
                    elseif ($s === 'half day') $stats['half_day']++;
                    $stats['total_hours'] += (float)($a['hours'] ?? 0);
                }
                $stats['total_hours'] = round($stats['total_hours'], 1);
            } catch (\Throwable $e) { $attendance = []; }
        }
        $this->render('users/attendance', [
            'page_title' => 'Attendance',
            'page_description' => 'Your attendance records',
            'attendance' => $attendance,
            'stats' => $stats,
            'month' => $month,
        ]);
    }

    // ── Employee Performance ──
    public function performancePage()
    {
        $employeeId = $_SESSION['employee_id'] ?? 0;
        $overall = ['tasks_completed' => 0, 'on_time_rate' => 0, 'rating' => 0, 'attendance_percent' => 0, 'total_tasks' => 0];
        $reviews = [];
        $recentTasks = [];
        if ($employeeId > 0) {
            try {
                $completed = (int)($this->db->fetch("SELECT COUNT(*) as cnt FROM tasks WHERE assigned_to = ? AND status = 'completed'", [$employeeId])['cnt'] ?? 0);
                $total = (int)($this->db->fetch("SELECT COUNT(*) as cnt FROM tasks WHERE assigned_to = ?", [$employeeId])['cnt'] ?? 0);
                $onTime = (int)($this->db->fetch("SELECT COUNT(*) as cnt FROM tasks WHERE assigned_to = ? AND status = 'completed' AND (completed_at <= due_date OR due_date IS NULL)", [$employeeId])['cnt'] ?? 0);
                $overall['tasks_completed'] = $completed;
                $overall['total_tasks'] = $total;
                $overall['on_time_rate'] = $completed > 0 ? round(($onTime / $completed) * 100) : 0;

                $reviews = $this->db->fetchAll(
                    "SELECT pr.*, u.name AS reviewer_name FROM performance_reviews pr LEFT JOIN users u ON pr.reviewer_id = u.id WHERE pr.employee_id = ? ORDER BY pr.review_date DESC LIMIT 10",
                    [$employeeId]
                );
                if (!empty($reviews)) {
                    $totalRating = 0;
                    foreach ($reviews as $r) $totalRating += (float)($r['overall_rating'] ?? 0);
                    $overall['rating'] = round($totalRating / count($reviews), 1);
                }

                $attEid = $employeeId;
                $att = $this->db->fetch("SELECT COUNT(*) as present FROM employee_attendance WHERE employee_id = ? AND status = 'present' AND attendance_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)", [$attEid]);
                $totalDays = (int)($this->db->fetch("SELECT COUNT(*) as cnt FROM employee_attendance WHERE employee_id = ? AND attendance_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)", [$attEid])['cnt'] ?? 0);
                $presentDays = (int)($att['present'] ?? 0);
                $overall['attendance_percent'] = $totalDays > 0 ? round(($presentDays / $totalDays) * 100) : 0;

                $recentTasks = $this->db->fetchAll(
                    "SELECT title, priority, status, due_date, completed_at FROM tasks WHERE assigned_to = ? ORDER BY updated_at DESC LIMIT 8",
                    [$employeeId]
                );
            } catch (\Throwable $e) { error_log("EmployeeController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }
        }
        $this->render('employee_leads/performance', [
            'page_title' => 'Performance Overview',
            'page_description' => 'Track your performance metrics and goals',
            'overall' => $overall,
            'reviews' => $reviews,
            'recent_tasks' => $recentTasks,
        ]);
    }

    public function salary()
    {
        $employeeId = $_SESSION['employee_id'] ?? 0;
        $salary_history = [];
        $stats = ['total' => 0, 'paid' => 0, 'pending' => 0, 'total_earned' => 0];
        if ($employeeId > 0) {
            try {
                $salary_history = $this->db->fetchAll("SELECT * FROM salary_records WHERE employee_id = ? ORDER BY pay_date DESC LIMIT 12", [$employeeId]);
                $stats['total'] = count($salary_history);
                foreach ($salary_history as $s) {
                    $st = strtolower($s['status'] ?? '');
                    if ($st === 'paid') { $stats['paid']++; $stats['total_earned'] += (float)($s['net_pay'] ?? 0); }
                    else $stats['pending']++;
                }
            } catch (\Throwable $e) {
                $salary_history = [];
            }
        }
        $this->render('users/salary_history', [
            'page_title' => 'Salary History',
            'page_description' => 'Your salary records',
            'salary_history' => $salary_history,
            'stats' => $stats,
        ]);
    }

    // ── Employee Documents ──
    public function documents()
    {
        $employeeId = $_SESSION['employee_id'] ?? 0;
        $documents = [];
        $stats = ['total' => 0, 'verified' => 0, 'pending' => 0, 'expired' => 0];
        if ($employeeId > 0) {
            try {
                $documents = $this->db->fetchAll(
                    "SELECT * FROM documents WHERE entity_type = 'employee' AND entity_id = ? ORDER BY uploaded_on DESC",
                    [$employeeId]
                );
                $now = date('Y-m-d');
                foreach ($documents as $d) {
                    $stats['total']++;
                    $vs = $d['verification_status'] ?? '';
                    if ($vs === 'verified') $stats['verified']++;
                    else $stats['pending']++;
                    if (!empty($d['expiry_date']) && $d['expiry_date'] < $now) $stats['expired']++;
                }
            } catch (\Throwable $e) { $documents = []; }
        }
        $this->render('employee_leads/documents', [
            'page_title' => 'My Documents',
            'page_description' => 'Manage your employee documents',
            'documents' => $documents,
            'stats' => $stats,
        ]);
    }

    public function uploadDocument()
    {
        $employeeId = $_SESSION['employee_id'] ?? 0;
        if (!$employeeId) { $this->redirect('/employee/login'); return; }
        try {
            if (!empty($_FILES['document_file']['name']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/../../../../assets/documents/employees/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES['document_file']['name']));
                $newName = 'emp_' . $employeeId . '_' . time() . '_' . $safeName;
                $target = $uploadDir . $newName;
                if (move_uploaded_file($_FILES['document_file']['tmp_name'], $target)) {
                    $this->db->query(
                        "INSERT INTO documents (entity_type, entity_id, type, document_type, document_number, issued_by, issue_date, expiry_date, verification_status, uploaded_on) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())",
                        [
                            'employee_id', $employeeId,
                            $_POST['document_type'] ?? 'other',
                            $_POST['document_type'] ?? 'other',
                            $_POST['document_number'] ?? '',
                            $_POST['issued_by'] ?? '',
                            $_POST['issue_date'] ?? null,
                            $_POST['expiry_date'] ?? null,
                        ]
                    );
                    $_SESSION['success'] = 'Document uploaded successfully.';
                } else {
                    $_SESSION['error'] = 'Failed to move uploaded file.';
                }
            } else {
                $_SESSION['error'] = 'Please select a file to upload.';
            }
        } catch (\Throwable $e) {
            $_SESSION['error'] = 'Upload failed: ' . $e->getMessage();
        }
        $this->redirect('/employee/documents');
    }

    /**
     * Delete one of the logged-in employee's own uploaded documents.
     * JS contract (employee_leads/documents.php deleteDoc): POST + CSRF,
     * JSON {success, message}. Scoped to the session employee + tenant;
     * both entity_type spellings this controller has written are covered.
     */
    public function deleteDocument($id)
    {
        header('Content-Type: application/json');
        $employeeId = (int)($_SESSION['employee_id'] ?? 0);
        if (!$employeeId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Not authenticated']);
            return;
        }
        try {
            [$tidSql, $tidParams] = $this->tenantWhere();
            $stmt = $this->db->fetchOne(
                "SELECT id, url FROM documents WHERE id = ? AND entity_id = ? AND entity_type IN ('employee', 'employee_id') $tidSql",
                array_merge([(int)$id, $employeeId], $tidParams)
            );
            if (!$stmt) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Document not found']);
                return;
            }
            $this->db->query(
                "DELETE FROM documents WHERE id = ? AND entity_id = ? AND entity_type IN ('employee', 'employee_id') $tidSql",
                array_merge([(int)$id, $employeeId], $tidParams)
            );
            if (!empty($stmt['url'])) {
                $file = __DIR__ . '/../../../../assets/documents/employees/' . basename((string)$stmt['url']);
                if (is_file($file)) {
                    @unlink($file);
                }
            }
            echo json_encode(['success' => true, 'message' => 'Document deleted']);
        } catch (\Throwable $e) {
            error_log('EmployeeController::deleteDocument failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Delete failed']);
        }
    }

    public function leaves()
    {
        $employeeId = (int)($_SESSION['employee_id'] ?? 0);
        $leaveTypes = [];
        $leaveBalance = [];
        $leaves = [];
        $stats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
        try {
            $db = $this->db;
            $leaveTypes = $db->fetchAll("SELECT * FROM leave_types WHERE status = 'active' ORDER BY name ASC");
            if ($employeeId > 0) {
                $balanceRows = $db->fetchAll(
                    "SELECT elb.*, lt.name as type_name, lt.code as type_code, lt.color
                     FROM employee_leave_balances elb
                     JOIN leave_types lt ON elb.leave_type_id = lt.id
                     WHERE elb.employee_id = ? AND elb.year = YEAR(CURDATE())",
                    [$employeeId]
                );
                foreach ($balanceRows as $b) {
                    $leaveBalance[] = $b;
                }
                $leaves = $db->fetchAll(
                    "SELECT el.*, lt.name as type_name, lt.color as type_color
                     FROM employee_leaves el
                     LEFT JOIN leave_types lt ON el.leave_type_id = lt.id
                     WHERE el.employee_id = ?
                     ORDER BY el.created_at DESC LIMIT 50",
                    [$employeeId]
                );
                $stats['total'] = count($leaves);
                foreach ($leaves as $l) {
                    $st = strtolower($l['status'] ?? 'pending');
                    if (isset($stats[$st])) $stats[$st]++;
                }
            }
        } catch (\Throwable $e) {
            error_log("Employee leaves error: " . $e->getMessage());
        }
        $this->render('users/leaves', [
            'page_title' => 'Leave Management',
            'page_description' => 'Apply for leaves and track your leave history',
            'leaveTypes' => $leaveTypes,
            'leaveBalance' => $leaveBalance,
            'leaves' => $leaves,
            'stats' => $stats,
        ]);
    }

    public function leaveApply()
    {
        $employeeId = (int)($_SESSION['employee_id'] ?? 0);
        if ($employeeId <= 0) {
            $_SESSION['flash_error'] = 'Invalid session.';
            $this->redirect('/employee/leaves');
            return;
        }
        $leaveTypeId = (int)($_POST['leave_type_id'] ?? 0);
        $startDate = trim($_POST['start_date'] ?? '');
        $endDate = trim($_POST['end_date'] ?? '');
        $reason = trim($_POST['reason'] ?? '');
        $emergencyContact = trim($_POST['emergency_contact'] ?? '');
        $workCoverage = trim($_POST['work_coverage'] ?? '');
        if ($leaveTypeId <= 0 || !$startDate || !$endDate || !$reason) {
            $_SESSION['flash_error'] = 'Please fill all required fields (leave type, dates, reason).';
            $this->redirect('/employee/leaves');
            return;
        }
        if ($endDate < $startDate) {
            $_SESSION['flash_error'] = 'End date cannot be before start date.';
            $this->redirect('/employee/leaves');
            return;
        }
        $start = new \DateTime($startDate);
        $end = new \DateTime($endDate);
        $totalDays = $end->diff($start)->days + 1;
        try {
            $db = $this->db;
            $typeRow = $db->fetch("SELECT * FROM leave_types WHERE id = ? AND status = 'active'", [$leaveTypeId]);
            if (!$typeRow) {
                $_SESSION['flash_error'] = 'Invalid leave type selected.';
                $this->redirect('/employee/leaves');
                return;
            }
            $balance = $db->fetch(
                "SELECT * FROM employee_leave_balances WHERE employee_id = ? AND leave_type_id = ? AND year = YEAR(CURDATE())",
                [$employeeId, $leaveTypeId]
            );
            if ($balance && $balance['remaining_days'] < $totalDays) {
                $_SESSION['flash_error'] = 'Insufficient leave balance. You have ' . $balance['remaining_days'] . ' days remaining for ' . htmlspecialchars($typeRow['name']) . '.';
                $this->redirect('/employee/leaves');
                return;
            }
            $db->insert('employee_leaves', [
                'leave_type_id' => $leaveTypeId,
                'employee_id' => $employeeId,
                'leave_type' => strtolower($typeRow['code']),
                'start_date' => $startDate,
                'end_date' => $endDate,
                'total_days' => $totalDays,
                'reason' => $reason,
                'emergency_contact' => $emergencyContact ?: null,
                'work_coverage' => $workCoverage ?: null,
                'status' => 'pending',
            ]);
            $_SESSION['flash_success'] = 'Leave application submitted successfully! Waiting for approval.';
        } catch (\Throwable $e) {
            error_log("Leave apply error: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Failed to submit leave application. Please try again.';
        }
        $this->redirect('/employee/leaves');
    }

    public function leaveDetail($id = 0)
    {
        $employeeId = (int)($_SESSION['employee_id'] ?? 0);
        $id = (int)$id;
        if ($id <= 0 || $employeeId <= 0) {
            $_SESSION['flash_error'] = 'Invalid request.';
            $this->redirect('/employee/leaves');
            return;
        }
        $leave = null;
        try {
            $leave = $this->db->fetch(
                "SELECT el.*, lt.name as type_name, lt.color as type_color,
                        u.name as approved_by_name
                 FROM employee_leaves el
                 LEFT JOIN leave_types lt ON el.leave_type_id = lt.id
                 LEFT JOIN users u ON el.approved_by = u.id
                 WHERE el.id = ? AND el.employee_id = ?",
                [$id, $employeeId]
            );
        } catch (\Throwable $e) {
            error_log("Leave detail error: " . $e->getMessage());
        }
        if (!$leave) {
            $_SESSION['flash_error'] = 'Leave record not found.';
            $this->redirect('/employee/leaves');
            return;
        }
        $this->render('users/leave_detail', [
            'page_title' => 'Leave Details',
            'page_description' => 'View leave application details',
            'leave' => $leave,
        ]);
    }

    public function leaveCancel($id = 0)
    {
        $employeeId = (int)($_SESSION['employee_id'] ?? 0);
        $id = (int)$id;
        if ($id <= 0 || $employeeId <= 0) {
            $_SESSION['flash_error'] = 'Invalid request.';
            $this->redirect('/employee/leaves');
            return;
        }
        try {
            $leave = $this->db->fetch(
                "SELECT * FROM employee_leaves WHERE id = ? AND employee_id = ? AND status = 'pending'",
                [$id, $employeeId]
            );
            if (!$leave) {
                $_SESSION['flash_error'] = 'Leave record not found or cannot be cancelled (only pending leaves can be cancelled).';
                $this->redirect('/employee/leaves');
                return;
            }
            $this->db->update('employee_leaves', ['status' => 'cancelled'], ['id' => $id, 'tenant_id' => (int)$this->tenantId()]);
            $_SESSION['flash_success'] = 'Leave application cancelled successfully.';
        } catch (\Throwable $e) {
            error_log("Leave cancel error: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Failed to cancel leave application.';
        }
        $this->redirect('/employee/leaves');
    }

    // ── Employee Reporting Structure ──
    public function reporting()
    {
        // Canonical employees.id resolution (users.id leg first,
        // tenant-scoped): raw session employee_id is door-dependent and
        // previously drove this hierarchy disclosure for the wrong person
        // (and cross-tenant: no tenant predicate at all).
        $tid = $this->tenantId();
        $uid = (int)($_SESSION['user_id'] ?? $_SESSION['employee_user_id'] ?? 0);
        $resolvedId = 0;
        if ($uid > 0) {
            $row = $this->db->fetchOne("SELECT id FROM employees WHERE user_id = ? AND tenant_id = ? ORDER BY id LIMIT 1", [$uid, $tid]);
            $resolvedId = (int)($row['id'] ?? 0);
        } elseif ((int)($_SESSION['employee_id'] ?? 0) > 0) {
            $row = $this->db->fetchOne("SELECT id FROM employees WHERE id = ? AND tenant_id = ? LIMIT 1", [(int)$_SESSION['employee_id'], $tid]);
            $resolvedId = (int)($row['id'] ?? 0);
        }
        $employeeId = $resolvedId;
        $employee = null;
        $manager = null;
        $subordinates = [];
        $departmentMembers = [];
        if ($employeeId > 0) {
            try {
                $employee = $this->db->fetch("SELECT * FROM employees WHERE id = ? AND tenant_id = ?", [$employeeId, $tid]);
                if ($employee) {
                    $dept = $employee['department'] ?? '';
                    $departmentMembers = $this->db->fetchAll(
                        "SELECT id, name, designation, role, email, phone, status FROM employees WHERE department = ? AND id != ? AND tenant_id = ? ORDER BY designation ASC",
                        [$dept, $employeeId, $tid]
                    );
                    $myDesig = $employee['designation'] ?? '';
                    $desigRow = $this->db->fetch("SELECT level FROM designations WHERE name = ? LIMIT 1", [$myDesig]);
                    $myLevel = (int)($desigRow['level'] ?? 3);
                    if ($myLevel > 1) {
                        $managerDesig = $this->db->fetch("SELECT name FROM designations WHERE department_id = (SELECT id FROM departments WHERE name = ? LIMIT 1) AND level = ? LIMIT 1", [$dept, $myLevel - 1]);
                        if ($managerDesig) {
                            $manager = $this->db->fetch("SELECT id, name, designation, role, email, phone FROM employees WHERE department = ? AND designation = ? AND tenant_id = ? LIMIT 1", [$dept, $managerDesig['name'], $tid]);
                        }
                        if (!$manager) {
                            $manager = $this->db->fetch("SELECT id, name, designation, role, email, phone FROM employees WHERE department = ? AND id != ? AND tenant_id = ? ORDER BY id ASC LIMIT 1", [$dept, $employeeId, $tid]);
                        }
                    }
                    $subordinates = $this->db->fetchAll(
                        "SELECT e.id, e.name, e.designation, e.role, e.email, e.phone, e.status,
                         (SELECT COUNT(*) FROM tasks t WHERE t.assigned_to = e.id AND t.status = 'completed') AS tasks_completed,
                         (SELECT COUNT(*) FROM tasks t WHERE t.assigned_to = e.id) AS total_tasks
                         FROM employees e WHERE e.department = ? AND e.id != ? AND e.tenant_id = ? ORDER BY e.designation ASC",
                        [$dept, $employeeId, $tid]
                    );
                    foreach ($subordinates as &$sub) {
                        $sub['performance_score'] = $sub['total_tasks'] > 0 ? round(($sub['tasks_completed'] / $sub['total_tasks']) * 100) : 0;
                    }
                    unset($sub);
                }
            } catch (\Throwable $e) { error_log("EmployeeController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }
        }
        $this->render('users/reporting_structure', [
            'page_title' => 'Reporting Structure',
            'page_description' => 'Your team hierarchy and department',
            'employee' => $employee,
            'manager' => $manager,
            'subordinates' => $subordinates,
            'department_members' => $departmentMembers,
        ]);
    }

    public function userProperties()
    {
        $this->middleware('employee.auth');

        $status = $_GET['status'] ?? '';
        $search = trim($_GET['search'] ?? '');
        $page = (int)($_GET['page'] ?? 1);
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        // Tenant-scope the list exactly like updatePropertyStatus() does:
        // employees must never read other tenants' owner listings/PII.
        $where = "WHERE up.tenant_id = ?";
        $params = [(int)$this->tenantId()];

        if ($status) {
            $where .= " AND up.status = ?";
            $params[] = $status;
        }

        if ($search) {
            $where .= " AND (up.name LIKE ? OR up.phone LIKE ? OR up.email LIKE ? OR up.address LIKE ?)";
            $s = '%' . $search . '%';
            $params[] = $s; $params[] = $s; $params[] = $s; $params[] = $s;
        }

        try {
            $countSql = "SELECT COUNT(*) as total FROM user_properties up $where";
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($params);
            $total = $countStmt->fetch(\PDO::FETCH_ASSOC)['total'] ?? 0;
        } catch (\Throwable $e) {
            $total = 0;
        }
        $totalPages = max(1, ceil($total / $perPage));

        try {
            $sql = "SELECT up.*, s.name as state_name, d.name as district_name FROM user_properties up LEFT JOIN states s ON up.state_id = s.id LEFT JOIN districts d ON up.district_id = d.id $where ORDER BY up.created_at DESC LIMIT $perPage OFFSET $offset";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $properties = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $properties = [];
        }

        $data = [
            'page_title' => 'User Properties - Employee',
            'page_description' => 'Manage user-submitted properties',
            'properties' => $properties,
            'status' => $status,
            'search' => $search,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total
        ];
        $this->render('users/user_properties', $data);
    }

    public function updatePropertyStatus()
    {
        $this->middleware('employee.auth');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/employee/user-properties');
        }

        $id = (int)($_POST['id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $adminNotes = trim($_POST['admin_notes'] ?? '');
        $employeeId = $_SESSION['employee_id'] ?? 0;

        if (!$id || !in_array($action, ['verify', 'approve', 'reject', 'mark_sold'])) {
            $_SESSION['error'] = 'Invalid request';
            $this->redirect('/employee/user-properties');
        }

        $statusMap = ['verify' => 'verified', 'approve' => 'approved', 'reject' => 'rejected', 'mark_sold' => 'sold'];
        $status = $statusMap[$action] ?? 'verified';

        try {
            $tid = (int)$this->tenantId();
            if ($action === 'mark_sold') {
                $this->db->execute("UPDATE user_properties SET status = ?, verified_by = ?, verified_at = NOW(), sold_at = NOW(), admin_notes = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?", [$status, $employeeId, $adminNotes, $id, $tid]);
            } else {
                $this->db->execute("UPDATE user_properties SET status = ?, verified_by = ?, verified_at = NOW(), admin_notes = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?", [$status, $employeeId, $adminNotes, $id, $tid]);
            }

            // Notify property owner
            try {
                $prop = $this->db->fetchOne("SELECT * FROM user_properties WHERE id = ?", [$id]);
                if ($prop && !empty($prop['email'])) {
                    $subjects = ['approved' => 'Your property has been approved!', 'rejected' => 'Your property listing has been rejected', 'verified' => 'Your property has been verified'];
                    $msgs = ['approved' => "Congratulations! Your property '{$prop['name']}' has been approved and is now visible to buyers.", 'rejected' => "Your property '{$prop['name']}' has been rejected. Reason: $adminNotes", 'verified' => "Your property '{$prop['name']}' has been verified by our team."];
                    $to = $prop['email'];
                    $subject = $subjects[$action] ?? 'Property Status Update';
                    $message = ($msgs[$action] ?? 'Your property status has been updated.') . "\n\nContact: +91 92771 21112 | info@apsdreamhome.com";
                    @mail($to, $subject, $message, "From: info@apsdreamhome.com\r\nReply-To: info@apsdreamhome.com");
                }
            } catch (\Throwable $e2) {
                error_log("Employee property notification error: " . $e2->getMessage());
            }

            $_SESSION['success'] = "Property #$id status updated to: $status";
        } catch (\Throwable $e) {
            error_log("Employee property action error: " . $e->getMessage());
            $_SESSION['error'] = "Failed to update property status";
        }

        $this->redirect('/employee/user-properties');
    }

    public function getTasks()
    {
        header('Content-Type: application/json');
        try {
            echo json_encode(['success' => true, 'tasks' => $this->getEmployeeTasks($_SESSION['employee_id'] ?? 0)]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'tasks' => []]);
        }
        exit;
    }

    public function getPerformance()
    {
        header('Content-Type: application/json');
        try {
            echo json_encode(['success' => true, 'performance' => $this->getEmployeePerformance($_SESSION['employee_id'] ?? 0)]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'performance' => []]);
        }
        exit;
    }

    public function getAttendanceRecords()
    {
        header('Content-Type: application/json');
        try {
            echo json_encode(['success' => true, 'attendance' => $this->getEmployeeAttendance($_SESSION['employee_id'] ?? 0)]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'attendance' => []]);
        }
        exit;
    }

    // ──────────────────────────────────────────────
    // DASHBOARD OVERVIEWS (routes/employee.php targets these)
    // ──────────────────────────────────────────────

    /**
     * Employee dashboard overview (CS / general employee view).
     * GET /employee/dashboard-overview, GET /employee/cs-dashboard
     */
    public function dashboardOverview()
    {
        if (!$this->isEmployeeLoggedIn()) {
            $this->redirect(BASE_URL . '/employee/login');
            return;
        }
        $employeeId = (int)$_SESSION['employee_id'];

        $data = $this->getEmployeeDashboardData($employeeId);

        return $this->render('employee/dashboard', [
            'pageTitle'        => 'Dashboard',
            'totalTasks'       => $data['total_tasks'] ?? 0,
            'totalProperties'  => $data['total_properties'] ?? 0,
            'totalInquiries'   => $data['total_inquiries'] ?? 0,
            'upcomingVisits'   => $data['upcoming_visits'] ?? [],
            'recentActivity'   => $data['recent_activity'] ?? [],
            'activity'         => $data['recent_activity'] ?? [],
            'notifications'    => $data['notifications'] ?? [],
            'notif'            => $data['notifications'] ?? [],
        ]);
    }

    /**
     * Employee payslips list.
     * GET /employee/payslips
     */
    public function payslips()
    {
        if (!$this->isEmployeeLoggedIn()) {
            $this->redirect(BASE_URL . '/employee/login');
            return;
        }
        $employeeId = (int)$_SESSION['employee_id'];

        $payslips = $this->db->fetchAll(
            "SELECT * FROM salary_payments
             WHERE employee_id = ? AND tenant_id = ?
             ORDER BY payment_date DESC, id DESC",
            [$employeeId, $this->tenantId()]
        ) ?: [];

        return $this->render('employee/self_service/payslips', [
            'page_title' => 'My Payslips',
            'payslips'   => $payslips,
        ]);
    }

    /**
     * Operations dashboard (ops / infrastructure / vendors).
     * GET /employee/ops-dashboard, /employee/infrastructure, /employee/vendors
     */
    /**
     * Designation guard for department dashboards (mirrors HRManagerController):
     * super_admin/admin always pass; other employees need a matching
     * department or designation, otherwise they bounce to their own dashboard.
     */
    private function requireDashboardDesignation(array $departments, array $designations): void
    {
        $role = strtolower(trim((string)($_SESSION['role'] ?? $_SESSION['admin_role'] ?? '')));
        if (in_array($role, ['super_admin', 'admin'], true)) {
            return;
        }
        // Canonical resolution by users.id: the raw session employee_id is
        // door-dependent (employee_profiles.id via the admin test door),
        // which failed this guard and looped dashboard <-> designation
        // bounce. Legacy employees.id lookup only when no user id exists.
        $uid = (int)($_SESSION['user_id'] ?? $_SESSION['employee_user_id'] ?? 0);
        if ($uid > 0) {
            $emp = $this->db->fetchOne(
                "SELECT designation, department FROM employees WHERE user_id = ? AND tenant_id = ? ORDER BY id LIMIT 1",
                [$uid, $this->tenantId()]
            );
            if (!$emp) {
                // Profile-only-linked fallback (employees.user_id NULL
                // rows): bind via own profile legacy_id, tenant-scoped.
                $prof = $this->db->fetchOne("SELECT legacy_id FROM employee_profiles WHERE user_id = ? AND tenant_id = ? ORDER BY id LIMIT 1", [$uid, $this->tenantId()]);
                if (!empty($prof['legacy_id'])) {
                    $emp = $this->db->fetchOne("SELECT designation, department FROM employees WHERE id = ? AND tenant_id = ? AND (user_id IS NULL OR user_id = ?) LIMIT 1", [(int)$prof['legacy_id'], $this->tenantId(), $uid]);
                }
            }
        } else {
            $emp = $this->db->fetchOne(
                "SELECT designation, department FROM employees WHERE id = ? AND tenant_id = ? LIMIT 1",
                [(int)($_SESSION['employee_id'] ?? 0), $this->tenantId()]
            );
        }
        $deptNorm = strtolower(trim((string)preg_replace('/\s+/', ' ', (string)($emp['department'] ?? ''))));
        $desigNorm = strtolower(trim((string)preg_replace('/\s+/', ' ', (string)($emp['designation'] ?? ''))));
        if (!in_array($deptNorm, $departments, true) && !in_array($desigNorm, $designations, true)) {
            $this->redirect(BASE_URL . '/employee/dashboard');
        }
    }

    public function opsDashboard()
    {
        if (!$this->isEmployeeLoggedIn()) {
            $this->redirect(BASE_URL . '/employee/login');
            return;
        }
        $this->requireDashboardDesignation(
            ['operations'],
            ['operations director', 'operations manager', 'operations head']
        );
        $tid = $this->tenantId();

        $activeProjects = $this->safeFetchAll(
            "SELECT * FROM projects WHERE tenant_id = ? AND status IN ('in_progress','ongoing','active') ORDER BY id DESC LIMIT 50",
            [$tid]
        );

        // NOTE: vendors has no `name` column -> `vendor_name` (verified via DESCRIBE)
        $activeVendors = $this->safeFetchAll(
            "SELECT * FROM vendors WHERE tenant_id = ? AND status = 'active' ORDER BY vendor_name LIMIT 50",
            [$tid]
        );

        // NOTE: there is no `approvals` / `operations` table in this schema.
        // pricing_approvals + construction_approvals are the real approval
        // queues; daily_operations_log is the operations ledger.
        $pendingApprovals = $this->safeFetchAll(
            "SELECT * FROM pricing_approvals WHERE tenant_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 30",
            [$tid]
        );

        $pendingOperations = $this->safeFetchAll(
            "SELECT * FROM daily_operations_log WHERE tenant_id = ? ORDER BY id DESC LIMIT 30",
            [$tid]
        );

        $siteVisitsToday = $this->safeFetchAll(
            "SELECT * FROM site_visits WHERE tenant_id = ? AND DATE(created_at) = CURDATE() ORDER BY id DESC LIMIT 30",
            [$tid]
        );

        $projectStatus = [];
        foreach ($activeProjects as $p) {
            $st = (string)($p['status'] ?? 'unknown');
            $projectStatus[$st] = ($projectStatus[$st] ?? 0) + 1;
        }

        return $this->render('employee/ops_dashboard', [
            'pageTitle'          => 'Operations Dashboard',
            'activeProjects'     => $activeProjects,
            'activeVendors'      => $activeVendors,
            'pendingApprovals'   => $pendingApprovals,
            'pendingOperations'  => $pendingOperations,
            'siteVisitsToday'    => $siteVisitsToday,
            'projectStatus'      => $projectStatus,
        ]);
    }

    /**
     * Sales dashboard (deals / pipeline).
     * GET /employee/sales-dashboard, /employee/deals
     */
    public function salesDashboard()
    {
        if (!$this->isEmployeeLoggedIn()) {
            $this->redirect(BASE_URL . '/employee/login');
            return;
        }
        $this->requireDashboardDesignation(
            ['sales'],
            ['sales director', 'sales manager', 'sales executive', 'senior sales executive', 'junior sales executive', 'sales team lead']
        );
        $employeeId = (int)$_SESSION['employee_id'];
        $tid = $this->tenantId();

        $deals = $this->safeFetchAll(
            "SELECT * FROM deals WHERE tenant_id = ? AND assigned_to = ? ORDER BY id DESC LIMIT 50",
            [$tid, $employeeId]
        );

        // NOTE: deals stores the value in `deal_value` (no `amount` column)
        $totalSales = 0.0;
        foreach ($deals as $d) {
            $totalSales += (float)($d['deal_value'] ?? 0);
        }
        $activeDeals = array_values(array_filter($deals, fn($d) => in_array((string)($d['status'] ?? ''), ['active', 'open', 'proposal', 'negotiation'], true)));

        $pendingFollowups = $this->safeFetchAll(
            "SELECT * FROM followups WHERE tenant_id = ? AND assigned_to = ? AND status = 'pending' ORDER BY id DESC LIMIT 30",
            [$tid, $employeeId]
        );

        // NOTE: `properties` has no colony_id column and `deals` has no
        // property_id either — group by the colony the lead belongs to.
        $salesByColony = $this->safeFetchAll(
            "SELECT l.colony_id, c.name AS colony_name, COALESCE(SUM(d.deal_value), 0) AS total
             FROM deals d
             LEFT JOIN leads l ON l.id = d.lead_id
             LEFT JOIN colonies c ON c.id = l.colony_id
             WHERE d.tenant_id = ?
             GROUP BY l.colony_id, c.name
             ORDER BY total DESC
             LIMIT 20",
            [$tid]
        );

        $closed = array_values(array_filter($deals, fn($d) => in_array((string)($d['status'] ?? ''), ['won', 'closed', 'confirmed'], true)));
        $conversionRate = count($deals) > 0 ? round((count($closed) / count($deals)) * 100, 2) : 0.0;

        return $this->render('employee/sales_dashboard', [
            'pageTitle'        => 'Sales Dashboard',
            'deals'            => $deals,
            'activeDeals'      => $activeDeals,
            'totalSales'       => $totalSales,
            'pendingFollowups' => $pendingFollowups,
            'salesByColony'    => $salesByColony,
            'conversionRate'   => $conversionRate,
        ]);
    }

    /**
     * Marketing dashboard (campaigns / lead sources).
     * GET /employee/marketing-dashboard, /employee/campaigns
     */
    public function marketingDashboard()
    {
        if (!$this->isEmployeeLoggedIn()) {
            $this->redirect(BASE_URL . '/employee/login');
            return;
        }
        $this->requireDashboardDesignation(
            ['marketing'],
            ['marketing director', 'marketing manager', 'brand manager', 'content writer', 'digital marketer', 'graphic designer', 'performance marketer', 'seo specialist', 'social media executive']
        );
        $tid = $this->tenantId();

        // NOTE: campaigns PK is `campaign_id`, not `id`
        $campaigns = $this->safeFetchAll(
            "SELECT * FROM campaigns WHERE tenant_id = ? ORDER BY campaign_id DESC LIMIT 50",
            [$tid]
        );

        $activeCampaigns = array_values(array_filter($campaigns, fn($c) => in_array((string)($c['status'] ?? ''), ['active', 'running', 'scheduled'], true)));

        $blogPosts = $this->safeFetchAll(
            "SELECT id, title, slug, status, created_at FROM blog_posts WHERE tenant_id = ? ORDER BY id DESC LIMIT 20",
            [$tid]
        );

        $totalLeads = (int)($this->db->fetchOne("SELECT COUNT(*) c FROM leads WHERE tenant_id = ?", [$tid])['c'] ?? 0);

        $leadSources = $this->db->fetchAll(
            "SELECT source, COUNT(*) AS count FROM leads WHERE tenant_id = ? GROUP BY source ORDER BY count DESC LIMIT 20",
            [$tid]
        ) ?: [];

        $socialShares = $this->safeFetchAll(
            "SELECT platform, COUNT(*) AS count FROM social_media_posts WHERE tenant_id = ? GROUP BY platform ORDER BY count DESC LIMIT 20",
            [$tid]
        );

        return $this->render('employee/marketing_dashboard', [
            'pageTitle'      => 'Marketing Dashboard',
            'campaigns'      => $campaigns,
            'activeCampaigns' => $activeCampaigns,
            'blogPosts'      => $blogPosts,
            'totalLeads'     => $totalLeads,
            'leadSources'    => $leadSources,
            'socialShares'   => $socialShares,
        ]);
    }

    public function notifications()
    {
        if (!isset($_SESSION['employee_id'])) {
            $this->redirect('/employee/login');
            return;
        }

        $employeeId = $_SESSION['employee_id'];

        $notifService = new \App\Services\Communication\NotificationService();
        $notifications = $notifService->getCustomerNotifications($employeeId);
        $unreadCount = $notifService->getUnreadCount($employeeId);

        $this->render('pages/user_notifications', [
            'page_title' => 'Notifications - Employee Portal',
            'user' => ['id' => $employeeId, 'name' => $_SESSION['employee_name'] ?? 'Employee'],
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
        ]);
    }

    public function markNotificationRead($notificationId)
    {
        if (!isset($_SESSION['employee_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Not authenticated']);
            exit;
        }

        $notifService = new \App\Services\Communication\NotificationService();
        $notifService->markAsRead($notificationId);

        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    }

    public function markAllNotificationsRead()
    {
        if (!isset($_SESSION['employee_id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Not authenticated']);
            exit;
        }

        $employeeId = $_SESSION['employee_id'];
        $notifService = new \App\Services\Communication\NotificationService();
        $notifService->markAllAsRead($employeeId);

        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    }

    /**
     * Generic department page — serves 16 missing employee sidebar routes
     * Maps slug → department config and renders shared department view
     */
    public function departmentPage($slug = 'reports')
    {
        if (!$this->isEmployeeLoggedIn()) {
            $this->redirect('/employee/login');
            return;
        }

        $departments = [
            'reports'               => ['title' => 'Reports & Analytics', 'icon' => 'fas fa-chart-bar', 'desc' => 'View and generate business reports, analytics dashboards, and performance metrics.', 'color' => '#3b82f6'],
            'tax'                   => ['title' => 'TDS & GST', 'icon' => 'fas fa-file-invoice-dollar', 'desc' => 'Manage TDS deductions, GST filings, tax compliance, and financial documentation.', 'color' => '#8b5cf6'],
            'leads'                 => ['title' => 'My Leads', 'icon' => 'fas fa-user-plus', 'desc' => 'View and manage assigned leads, track follow-ups, and update lead status.', 'color' => '#06b6d4'],
            'deals'                 => ['title' => 'Deals Pipeline', 'icon' => 'fas fa-handshake', 'desc' => 'Track deals through the sales pipeline, view value, and manage negotiations.', 'color' => '#10b981'],
            'employees'             => ['title' => 'Employees', 'icon' => 'fas fa-users', 'desc' => 'View team members, department structure, and employee information.', 'color' => '#f59e0b'],
            'recruitment'           => ['title' => 'Recruitment', 'icon' => 'fas fa-user-tie', 'desc' => 'Manage job postings, review applications, and track hiring pipeline.', 'color' => '#ef4444'],
            'infrastructure'        => ['title' => 'Infrastructure', 'icon' => 'fas fa-server', 'desc' => 'Monitor IT infrastructure, network status, and system health.', 'color' => '#6366f1'],
            'compliance'            => ['title' => 'Compliance', 'icon' => 'fas fa-shield-alt', 'desc' => 'Track regulatory compliance, KYC status, and audit requirements.', 'color' => '#14b8a6'],
            'surveys'               => ['title' => 'Site Surveys', 'icon' => 'fas fa-map-marked-alt', 'desc' => 'Schedule and track site visits, survey reports, and location assessments.', 'color' => '#f97316'],
            'construction-dashboard'=> ['title' => 'Construction Dashboard', 'icon' => 'fas fa-hard-hat', 'desc' => 'Monitor ongoing construction, progress tracking, and milestone management.', 'color' => '#84cc16'],
            'projects'              => ['title' => 'Projects', 'icon' => 'fas fa-project-diagram', 'desc' => 'Track project timelines, deliverables, and resource allocation.', 'color' => '#ec4899'],
            'quality'               => ['title' => 'Quality Control', 'icon' => 'fas fa-clipboard-check', 'desc' => 'Track quality audits, defect reports, and improvement actions.', 'color' => '#22c55e'],
            'campaigns'             => ['title' => 'Marketing Campaigns', 'icon' => 'fas fa-bullhorn', 'desc' => 'Manage marketing campaigns, track performance, and ROI analytics.', 'color' => '#a855f7'],
            'vendors'               => ['title' => 'Vendors', 'icon' => 'fas fa-truck', 'desc' => 'Manage vendor relationships, contracts, and payment tracking.', 'color' => '#0ea5e9'],
            'cs-dashboard'          => ['title' => 'Customer Success', 'icon' => 'fas fa-smile-beam', 'desc' => 'Track customer satisfaction, support tickets, and retention metrics.', 'color' => '#f43f5e'],
            'complaints'            => ['title' => 'Complaints', 'icon' => 'fas fa-exclamation-triangle', 'desc' => 'View and resolve customer complaints, track resolution time.', 'color' => '#dc2626'],
            'hr-dashboard'          => ['title' => 'HR Dashboard', 'icon' => 'fas fa-users-cog', 'desc' => 'Human resources overview: attendance, leaves, payroll, and employee management.', 'color' => '#f59e0b'],
            'it-dashboard'          => ['title' => 'IT Dashboard', 'icon' => 'fas fa-laptop-code', 'desc' => 'IT operations: system health, network status, and technology infrastructure.', 'color' => '#6366f1'],
            'legal-dashboard'       => ['title' => 'Legal Dashboard', 'icon' => 'fas fa-gavel', 'desc' => 'Legal operations: document management, compliance tracking, and case management.', 'color' => '#8b5cf6'],
            'land-dashboard'        => ['title' => 'Land Dashboard', 'icon' => 'fas fa-map', 'desc' => 'Land acquisition: parcel tracking, survey status, and land bank overview.', 'color' => '#10b981'],
            'marketing-dashboard'   => ['title' => 'Marketing Dashboard', 'icon' => 'fas fa-bullseye', 'desc' => 'Marketing overview: campaigns, lead sources, and performance metrics.', 'color' => '#a855f7'],
            'ops-dashboard'         => ['title' => 'Operations Dashboard', 'icon' => 'fas fa-cogs', 'desc' => 'Operations overview: daily tasks, vendor management, and workflow tracking.', 'color' => '#0ea5e9'],
        ];

        $dept = $departments[$slug] ?? null;
        if (!$dept) {
            $this->redirect('/employee/dashboard');
            return;
        }

        $employeeId = $_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? 0;
        $employeeName = $_SESSION['employee_name'] ?? $_SESSION['user_name'] ?? 'Employee';

        // Department-specific stats
        $deptStats = $this->getDepartmentStats($slug);

        return $this->render('employee_leads/department', [
            'page_title' => $dept['title'],
            'dept_title' => $dept['title'],
            'dept_icon'  => $dept['icon'],
            'dept_desc'  => $dept['desc'],
            'dept_color' => $dept['color'],
            'dept_slug'  => $slug,
            'employee_id' => $employeeId,
            'employee_name' => $employeeName,
            'stats' => $deptStats,
        ]);
    }

    private function getDepartmentStats($slug)
    {
        $default = ['total' => 0, 'active' => 0, 'pending' => 0, 'completed' => 0];
        try {
            $db = $this->db;
            switch ($slug) {
                case 'leads':
                    $stmt = $db->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status='new' THEN 1 ELSE 0 END) as pending, SUM(CASE WHEN status IN ('contacted','qualified') THEN 1 ELSE 0 END) as active, SUM(CASE WHEN status='converted' THEN 1 ELSE 0 END) as completed FROM leads");
                    $stmt->execute(); return $stmt->fetch() + $default;
                case 'deals':
                    $stmt = $db->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status='open' THEN 1 ELSE 0 END) as active, SUM(CASE WHEN status='negotiation' THEN 1 ELSE 0 END) as pending, SUM(CASE WHEN status='won' THEN 1 ELSE 0 END) as completed FROM lead_deals");
                    $stmt->execute(); return $stmt->fetch() + $default;
                case 'employees':
                    [$tidSql, $tidParams] = $this->tenantWhere();
                    $stmt = $db->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) as active, SUM(CASE WHEN status='on_leave' THEN 1 ELSE 0 END) as pending, 0 as completed FROM users WHERE role IN ('employee','telecaller','backoffice_staff'){$tidSql}");
                    $stmt->execute($tidParams); return $stmt->fetch() + $default;
                case 'campaigns':
                    $stmt = $db->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) as active, SUM(CASE WHEN status='draft' THEN 1 ELSE 0 END) as pending, SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed FROM marketing_campaigns");
                    $stmt->execute(); return $stmt->fetch() + $default;
                case 'complaints':
                    $stmt = $db->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status='open' THEN 1 ELSE 0 END) as active, SUM(CASE WHEN status='in_progress' THEN 1 ELSE 0 END) as pending, SUM(CASE WHEN status='resolved' THEN 1 ELSE 0 END) as completed FROM support_tickets WHERE type='complaint'");
                    $stmt->execute(); return $stmt->fetch() + $default;
                case 'compliance':
                    [$tidSql, $tidParams] = $this->tenantWhere();
                    $stmt = $db->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN kyc_verified=1 THEN 1 ELSE 0 END) as active, SUM(CASE WHEN kyc_verified=0 OR kyc_verified IS NULL THEN 1 ELSE 0 END) as pending, 0 as completed FROM users WHERE role='customer'{$tidSql}");
                    $stmt->execute($tidParams); return $stmt->fetch() + $default;
                case 'vendors':
                    $stmt = $db->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) as active, 0 as pending, 0 as completed FROM vendors");
                    $stmt->execute(); return $stmt->fetch() + $default;
                case 'recruitment':
                    $stmt = $db->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status='open' THEN 1 ELSE 0 END) as active, SUM(CASE WHEN status='on_hold' THEN 1 ELSE 0 END) as pending, SUM(CASE WHEN status='filled' THEN 1 ELSE 0 END) as completed FROM career_postings");
                    $stmt->execute(); return $stmt->fetch() + $default;
                case 'projects':
                    $stmt = $db->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) as active, SUM(CASE WHEN status='planning' THEN 1 ELSE 0 END) as pending, SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed FROM projects");
                    $stmt->execute(); return $stmt->fetch() + $default;
                case 'reports':
                    $stmt = $db->prepare("SELECT COUNT(*) as total FROM user_activity_logs_unified WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
                    $stmt->execute(); $r = $stmt->fetch(); return ['total' => $r['total'] ?? 0, 'active' => 0, 'pending' => 0, 'completed' => 0];
                default:
                    return $default;
            }
        } catch (\Throwable $e) {
            error_log("DeptStats error for {$slug}: " . $e->getMessage());
            return $default;
        }
    }

    /**
     * Employee leads list — shows only leads assigned to this employee
     */
    public function leads()
    {
        if (!isset($_SESSION['employee_id'])) {
            $this->redirect('/employee/login');
            return;
        }
        $employeeId = $_SESSION['employee_id'];
        $status = $_GET['status'] ?? '';
        $search = trim($_GET['search'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $leads = [];
        $total = 0;

        try {
            $where = 'WHERE l.assigned_to = ?';
            $params = [$employeeId];

            if ($status && $status !== 'all') {
                $where .= ' AND l.status = ?';
                $params[] = $status;
            }
            if ($search) {
                $where .= ' AND (l.name LIKE ? OR l.phone LIKE ? OR l.email LIKE ?)';
                $searchTerm = "%{$search}%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }

            // DataScope pilot (2026-12-07): role scope layered over the manual
            // assigned_to filter above. applyDataScope inserts its fragment
            // after WHERE and PREPENDS its params, so positional placeholders
            // stay aligned. For employee/telecaller sessions this is a
            // redundant own-row scope; for manager sessions it widens to
            // own+team — the manual filter stays authoritative ("My Leads").
            $countQuery = "SELECT COUNT(*) as cnt FROM leads l {$where}";
            $countParams = $params;
            $this->applyDataScope($countQuery, $countParams, 'leads', 'assigned_to');
            $countRow = $this->db->fetchOne($countQuery, $countParams);
            $total = (int)($countRow['cnt'] ?? 0);

            $listQuery = "SELECT l.*, u.name as assigned_by_name
                 FROM leads l
                 LEFT JOIN users u ON u.id = l.created_by
                 {$where}
                 ORDER BY l.created_at DESC
                 LIMIT ? OFFSET ?";
            $listParams = $params;
            $this->applyDataScope($listQuery, $listParams, 'leads', 'assigned_to');
            $listParams[] = $perPage;
            $listParams[] = $offset;
            $leads = $this->db->fetchAll($listQuery, $listParams) ?: [];
        } catch (\Throwable $e) {
            error_log('Employee leads error: ' . $e->getMessage());
        }

        $totalPages = max(1, (int)ceil($total / $perPage));

        $this->render('employee_leads/leads', [
            'page_title' => 'My Leads',
            'leads' => $leads,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'status' => $status,
            'search' => $search,
        ]);
    }

    /**
     * Employee lead detail — shows single lead with timeline + notes
     */
    public function leadDetail(int $id)
    {
        if (!isset($_SESSION['employee_id'])) {
            $this->redirect('/employee/login');
            return;
        }
        $employeeId = $_SESSION['employee_id'];
        $lead = null;
        $activities = [];
        $notes = [];

        try {
            // DataScope pilot #2 (2026-12-07): same redundant-safe layering as
            // leads() — manual assigned_to stays authoritative, trait scope
            // is prepended (params stay aligned with placeholders).
            $leadQuery = "SELECT l.*, u.name as assigned_by_name
                 FROM leads l
                 LEFT JOIN users u ON u.id = l.created_by
                 WHERE l.id = ? AND l.assigned_to = ?";
            $leadParams = [$id, $employeeId];
            $this->applyDataScope($leadQuery, $leadParams, 'leads', 'assigned_to');
            $lead = $this->db->fetchOne($leadQuery, $leadParams);

            if (!$lead) {
                $_SESSION['error'] = 'Lead not found or not assigned to you';
                $this->redirect('/employee/leads');
                return;
            }

            $activities = $this->db->fetchAll(
                "SELECT * FROM lead_activities WHERE lead_id = ? ORDER BY created_at DESC LIMIT 30",
                [$id]
            ) ?: [];

            $notes = $this->db->fetchAll(
                "SELECT * FROM lead_notes WHERE lead_id = ? ORDER BY created_at DESC",
                [$id]
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('Employee leadDetail error: ' . $e->getMessage());
        }

        $statuses = ['new', 'contacted', 'qualified', 'site_visit', 'proposal', 'negotiation', 'booking', 'won', 'lost', 'nurture'];

        $this->render('employee_leads/lead_detail', [
            'page_title' => 'Lead: ' . ($lead['name'] ?? 'Detail'),
            'lead' => $lead,
            'activities' => $activities,
            'notes' => $notes,
            'statuses' => $statuses,
        ]);
    }

    /**
     * Update lead status (AJAX POST)
     */
    public function updateLeadStatus(int $id)
    {
        if (!isset($_SESSION['employee_id'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }
        $employeeId = $_SESSION['employee_id'];
        $newStatus = trim($_POST['status'] ?? '');

        if (empty($newStatus)) {
            $_SESSION['error'] = 'Status is required';
            $this->redirect('/employee/leads/' . $id);
            return;
        }

        try {
            $lead = $this->db->fetchOne(
                "SELECT id, status FROM leads WHERE id = ? AND assigned_to = ?",
                [$id, $employeeId]
            );

            if (!$lead) {
                $_SESSION['error'] = 'Lead not found or not assigned to you';
                $this->redirect('/employee/leads');
                return;
            }

            $oldStatus = $lead['status'];
            $this->db->execute(
                "UPDATE leads SET status = ?, updated_at = NOW() WHERE id = ?",
                [$newStatus, $id]
            );

            $this->db->execute(
                "INSERT INTO lead_activities (lead_id, activity_type, description, created_by, created_at)
                 VALUES (?, 'status_change', ?, ?, NOW())",
                [$id, "Status changed from " . ucfirst($oldStatus) . " to " . ucfirst($newStatus), $employeeId]
            );

            $_SESSION['success'] = 'Lead status updated to ' . ucfirst($newStatus);
        } catch (\Throwable $e) {
            error_log('Employee updateLeadStatus error: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to update status';
        }

        $this->redirect('/employee/leads/' . $id);
    }

    /**
     * Add note to lead
     */
    public function addLeadNote(int $id)
    {
        if (!isset($_SESSION['employee_id'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }
        $employeeId = $_SESSION['employee_id'];
        $note = trim($_POST['note'] ?? '');

        if (empty($note)) {
            $_SESSION['error'] = 'Note cannot be empty';
            $this->redirect('/employee/leads/' . $id);
            return;
        }

        try {
            $lead = $this->db->fetchOne(
                "SELECT id FROM leads WHERE id = ? AND assigned_to = ?",
                [$id, $employeeId]
            );

            if (!$lead) {
                $_SESSION['error'] = 'Lead not found';
                $this->redirect('/employee/leads');
                return;
            }

            $this->db->execute(
                "INSERT INTO lead_notes (lead_id, note, content, created_by, created_at)
                 VALUES (?, ?, ?, ?, NOW())",
                [$id, $note, $note, $employeeId]
            );

            $this->db->execute(
                "INSERT INTO lead_activities (lead_id, activity_type, description, created_by, created_at)
                 VALUES (?, 'note_added', ?, ?, NOW())",
                [$id, 'Note added: ' . substr($note, 0, 100), $employeeId]
            );

            $_SESSION['success'] = 'Note added successfully';
        } catch (\Throwable $e) {
            error_log('Employee addLeadNote error: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to add note';
        }

        $this->redirect('/employee/leads/' . $id);
    }

    public function addLead()
    {
        if (!isset($_SESSION['employee_id'])) { $this->redirect('/employee/login'); return; }

        $sources = [];
        $assignees = [];
        $colonies = [];
        try {
            $sources = $this->db->fetchAll("SELECT id, name FROM lead_sources ORDER BY name") ?: [];
            [$tidSql, $tidParams] = $this->tenantWhere();
            $users = $this->db->fetchAll("SELECT id, name FROM users WHERE role IN ('employee','admin','manager') AND deleted_at IS NULL{$tidSql} ORDER BY name", $tidParams) ?: [];
            $assignees = $users;
            $colonies = $this->db->fetchAll("SELECT id, name FROM colonies WHERE 1=1{$tidSql} ORDER BY name", $tidParams) ?: [];
        } catch (\Throwable $e) { error_log("EmployeeController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }

        return $this->render('employee_leads/lead_form', [
            'page_title' => 'Add New Lead',
            'sources' => $sources,
            'assignees' => $assignees,
            'colonies' => $colonies,
            'mode' => 'create',
        ]);
    }

    public function storeLead()
    {
        if (!isset($_SESSION['employee_id'])) { $this->redirect('/employee/login'); return; }
        $employeeId = $_SESSION['employee_id'];

        $guard = \App\Services\CRMGuard::getInstance();
        if (!$guard->isCrmEnabled()) {
            $_SESSION['error'] = 'CRM is currently disabled';
            $this->redirect('/employee/leads');
            return;
        }
        if (!$guard->canCreateLead('employee')) {
            $_SESSION['error'] = 'You do not have permission to create leads';
            $this->redirect('/employee/leads');
            return;
        }

        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $source = trim($_POST['source'] ?? 'manual');
        $budget = (float)($_POST['budget'] ?? 0);
        $city = trim($_POST['city'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $propertyInterest = trim($_POST['property_interest'] ?? '');
        $locationPreference = trim($_POST['location_preference'] ?? '');
        $colonyId = !empty($_POST['colony_id']) ? (int)$_POST['colony_id'] : null;

        if (empty($name) || empty($phone)) {
            $_SESSION['error'] = 'Name and phone are required';
            $this->redirect('/employee/leads/add');
            return;
        }

        try {
            $existing = $this->db->fetchOne("SELECT id FROM leads WHERE phone = ? AND deleted_at IS NULL", [$phone]);
            if ($existing) {
                $_SESSION['error'] = 'A lead with this phone already exists';
                $this->redirect('/employee/leads/add');
                return;
            }

            $this->db->execute(
                "INSERT INTO leads (name, phone, email, source, budget, city, notes, property_interest, location_preference, colony_id, status, assigned_to, created_by, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new', ?, ?, NOW(), NOW())",
                [$name, $phone, $email, $source, $budget > 0 ? $budget : null, $city, $notes, $propertyInterest, $locationPreference, $colonyId, $employeeId, $employeeId]
            );
            $leadId = $this->db->lastInsertId();

            // Gamification: award creator for the new lead (best-effort).
            try {
                (new \App\Services\GamificationService())->awardPoints((int)$employeeId, 'lead_created', 'Lead #' . $leadId);
            } catch (\Throwable $e) { error_log('Employee storeLead gamification: ' . $e->getMessage()); }

            $this->db->execute(
                "INSERT INTO lead_activities (lead_id, activity_type, description, created_by, created_at)
                 VALUES (?, 'created', 'Lead created by employee', ?, NOW())",
                [$leadId, $employeeId]
            );

            $_SESSION['success'] = 'Lead created successfully';
            $this->redirect('/employee/leads');
        } catch (\Throwable $e) {
            error_log('Employee storeLead error: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to create lead: ' . $e->getMessage();
            $this->redirect('/employee/leads/add');
        }
    }

    public function deleteLead(int $id)
    {
        if (!isset($_SESSION['employee_id'])) { $this->redirect('/employee/login'); return; }
        $employeeId = $_SESSION['employee_id'];

        $guard = \App\Services\CRMGuard::getInstance();
        if (!$guard->isCrmEnabled() || !$guard->canDeleteLead('employee')) {
            $_SESSION['error'] = 'You do not have permission to delete leads';
            $this->redirect('/employee/leads');
            return;
        }

        try {
            $lead = $this->db->fetchOne("SELECT id, assigned_to, created_by FROM leads WHERE id = ? AND deleted_at IS NULL", [$id]);
            if (!$lead || ((int)$lead['assigned_to'] !== $employeeId && (int)$lead['created_by'] !== $employeeId)) {
                $_SESSION['error'] = 'Lead not found or access denied';
                $this->redirect('/employee/leads');
                return;
            }

            $this->db->execute("UPDATE leads SET deleted_at = NOW() WHERE id = ? AND tenant_id = ?", [$id, (int)$this->tenantId()]);
            $this->db->execute(
                "INSERT INTO lead_activities (lead_id, activity_type, description, created_by, created_at)
                 VALUES (?, 'delete', 'Lead soft-deleted by employee', ?, NOW())",
                [$id, $employeeId]
            );

            $_SESSION['success'] = 'Lead moved to trash';
        } catch (\Throwable $e) {
            error_log('Employee deleteLead error: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to delete lead';
        }

        $this->redirect('/employee/leads');
    }

    /**
     * View inquiries assigned to the employee
     */
    public function inquiries()
    {
        if (!isset($_SESSION['employee_id'])) {
            $this->redirect('/employee/login');
            return;
        }

        $employeeUserId = (int)($_SESSION['employee_user_id'] ?? $_SESSION['user_id'] ?? $_SESSION['employee_id']);
        $status = $_GET['status'] ?? '';
        $search = trim($_GET['search'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 15;
        $offset = ($page - 1) * $perPage;

        $inquiries = [];
        $total = 0;
        $stats = ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'completed' => 0, 'closed' => 0];

        try {
            // Count stats for this employee
            $statRows = $this->db->fetchAll(
                "SELECT status, COUNT(*) as cnt FROM inquiries WHERE assigned_to = ? GROUP BY status",
                [$employeeUserId]
            ) ?: [];
            foreach ($statRows as $sr) {
                $s = strtolower($sr['status'] ?? '');
                if (isset($stats[$s])) {
                    $stats[$s] = (int)$sr['cnt'];
                }
                $stats['total'] += (int)$sr['cnt'];
            }

            $where = 'WHERE i.assigned_to = ?';
            $params = [$employeeUserId];

            if ($status && $status !== 'all') {
                $where .= ' AND i.status = ?';
                $params[] = $status;
            }
            if ($search) {
                $where .= ' AND (i.name LIKE ? OR i.phone LIKE ? OR i.email LIKE ? OR i.message LIKE ?)';
                $searchTerm = "%{$search}%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }

            $countRow = $this->db->fetchOne("SELECT COUNT(*) as cnt FROM inquiries i {$where}", $params);
            $total = (int)($countRow['cnt'] ?? 0);

            $params[] = $perPage;
            $params[] = $offset;
            $inquiries = $this->db->fetchAll(
                "SELECT i.*, p.title as property_title, proj.name as project_name
                 FROM inquiries i
                 LEFT JOIN properties p ON p.id = i.property_id
                 LEFT JOIN projects proj ON proj.id = i.project_id
                 {$where}
                 ORDER BY i.created_at DESC
                 LIMIT ? OFFSET ?",
                $params
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('Employee inquiries error: ' . $e->getMessage());
        }

        $totalPages = max(1, (int)ceil($total / $perPage));

        $this->render('employee_leads/inquiries', [
            'page_title' => 'Assigned Inquiries',
            'page_description' => 'Customer inquiries assigned to you',
            'inquiries' => $inquiries,
            'stats' => $stats,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'status' => $status,
            'search' => $search,
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    /**
     * View detail of a single assigned inquiry
     */
    public function inquiryDetail($id = null)
    {
        if (!isset($_SESSION['employee_id'])) {
            $this->redirect('/employee/login');
            return;
        }

        $id = (int)$id;
        if ($id <= 0) {
            $this->redirect('/employee/inquiries');
            return;
        }

        $employeeUserId = (int)($_SESSION['employee_user_id'] ?? $_SESSION['user_id'] ?? $_SESSION['employee_id']);
        $role = $_SESSION['employee_role'] ?? $_SESSION['role'] ?? 'employee';

        try {
            $inquiry = $this->db->fetchOne(
                "SELECT i.*, p.title as property_title, proj.name as project_name
                 FROM inquiries i
                 LEFT JOIN properties p ON p.id = i.property_id
                 LEFT JOIN projects proj ON proj.id = i.project_id
                 WHERE i.id = ?",
                [$id]
            );

            if (!$inquiry) {
                $_SESSION['error'] = 'Inquiry not found.';
                $this->redirect('/employee/inquiries');
                return;
            }

            // Verify authorization: must be assigned or be a manager/admin
            $isAssigned = ((int)$inquiry['assigned_to'] === $employeeUserId);
            $isPrivileged = in_array($role, ['manager', 'admin', 'super_admin', 'director'], true);

            if (!$isAssigned && !$isPrivileged) {
                $_SESSION['error'] = 'You are not authorized to view this inquiry.';
                $this->redirect('/employee/inquiries');
                return;
            }

            // Mark as read
            if (!$inquiry['is_read']) {
                $this->db->execute("UPDATE inquiries SET is_read = 1 WHERE id = ?", [$id]);
                $inquiry['is_read'] = 1;
                \App\Core\Cache::delete('admin_notify_inquiries_pending');
            }

            $this->render('employee_leads/inquiry_detail', [
                'page_title' => 'Inquiry #' . $id . ' — ' . htmlspecialchars($inquiry['name']),
                'page_description' => 'Handle customer inquiry and log follow-up actions',
                'inquiry' => $inquiry,
                'csrf_token' => $this->getCsrfToken(),
            ]);
        } catch (\Throwable $e) {
            error_log('Employee inquiryDetail error: ' . $e->getMessage());
            $_SESSION['error'] = 'An error occurred loading inquiry.';
            $this->redirect('/employee/inquiries');
        }
    }

    /**
     * Update status of an assigned inquiry
     */
    public function updateInquiryStatus($id = null)
    {
        if (!isset($_SESSION['employee_id'])) {
            $this->redirect('/employee/login');
            return;
        }

        $id = (int)$id;
        $employeeUserId = (int)($_SESSION['employee_user_id'] ?? $_SESSION['user_id'] ?? $_SESSION['employee_id']);
        $newStatus = trim($_POST['status'] ?? '');
        $allowedStatuses = ['pending', 'in_progress', 'completed', 'closed'];

        if ($id <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
            $_SESSION['error'] = 'Invalid status update request.';
            $this->redirect('/employee/inquiries/' . $id);
            return;
        }

        try {
            $this->db->execute(
                "UPDATE inquiries SET status = ?, updated_at = NOW() WHERE id = ? AND (assigned_to = ? OR 1=?)",
                [$newStatus, $id, $employeeUserId, in_array($_SESSION['employee_role'] ?? '', ['admin', 'manager'], true) ? 1 : 0]
            );

            // Log activity
            $this->db->execute(
                "INSERT INTO employee_activity_logs_unified (user_id, email, success, details, created_at)
                 VALUES (?, ?, 1, ?, NOW())",
                [
                    $employeeUserId,
                    $_SESSION['user_email'] ?? $_SESSION['employee_email'] ?? '',
                    "Updated Inquiry #{$id} status to {$newStatus}"
                ]
            );

            // If completed or closed, notify admin
            if (in_array($newStatus, ['completed', 'closed'], true)) {
                $notifService = new \App\Services\NotificationService($this->db);
                $empName = $_SESSION['user_name'] ?? $_SESSION['employee_name'] ?? 'Staff Member';
                $notifService->notify(
                    'inquiry',
                    "Inquiry #{$id} marked as {$newStatus} by {$empName}.",
                    null,
                    "/admin/inquiries/view/{$id}",
                    "Inquiry #{$id} Resolved"
                );
            }

            \App\Core\Cache::delete('admin_notify_inquiries_pending');
            $_SESSION['success'] = 'Inquiry status updated to ' . ucfirst(str_replace('_', ' ', $newStatus));
        } catch (\Throwable $e) {
            error_log('updateInquiryStatus error: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to update status.';
        }

        $this->redirect('/employee/inquiries/' . $id);
    }

    /**
     * Log a follow-up action/call on an assigned inquiry
     */
    public function addInquiryFollowup($id = null)
    {
        if (!isset($_SESSION['employee_id'])) {
            $this->redirect('/employee/login');
            return;
        }

        $id = (int)$id;
        $employeeUserId = (int)($_SESSION['employee_user_id'] ?? $_SESSION['user_id'] ?? $_SESSION['employee_id']);
        $note = trim($_POST['followup_note'] ?? '');

        if ($id <= 0 || empty($note)) {
            $_SESSION['error'] = 'Please enter follow-up details.';
            $this->redirect('/employee/inquiries/' . $id);
            return;
        }

        try {
            // Increment followup count and touch last_followup_at
            $this->db->execute(
                "UPDATE inquiries SET followup_count = COALESCE(followup_count, 0) + 1, last_followup_at = NOW(), status = 'in_progress', updated_at = NOW() WHERE id = ?",
                [$id]
            );

            // Log activity log entry
            $this->db->execute(
                "INSERT INTO employee_activity_logs_unified (user_id, email, success, details, created_at)
                 VALUES (?, ?, 1, ?, NOW())",
                [
                    $employeeUserId,
                    $_SESSION['user_email'] ?? $_SESSION['employee_email'] ?? '',
                    "Inquiry #{$id} Follow-up Log: " . substr($note, 0, 255)
                ]
            );

            $_SESSION['success'] = 'Follow-up logged successfully.';
        } catch (\Throwable $e) {
            error_log('addInquiryFollowup error: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to log follow-up.';
        }

        $this->redirect('/employee/inquiries/' . $id);
    }

    private function handleTestLogin(string $mode): void
    {
        // Dev bypass: start from a clean identity so stale cross-portal keys (admin_role=admin from
        // a previous bypass in the same browser session) cannot bleed in. staff roles get the same
        // admin_* keys establishSession() sets in production.
        foreach (['admin_id','admin_user_id','admin_email','admin_role','admin_name','admin_username',
                   'employee_id','employee_role','employee_user_id','employee_needs_resolution',
                   'associate_id','agent_id','farmer_id','customer_id','associate_user_id','agent_user_id'] as $k) {
            unset($_SESSION[$k]);
        }

        // Resolve the same first-employee row the other dev bypasses pick
        // (AdminAuthController mode 4 / AuthController mode 4), tenant-scoped,
        // so /employee/login?test_login=4 lands as the real QA employee instead
        // of a synthetic identity. Synthetic fallback only when no employee
        // row exists (fresh CI DBs) or the lookup fails.
        $user = null;
        try {
            [$tidSql, $tidParams] = $this->tenantWhere();
            $row = $this->db->fetchOne("SELECT * FROM users WHERE role = 'employee'{$tidSql} ORDER BY id LIMIT 1", $tidParams);
            if ($row) {
                $user = ['id' => (int)$row['id'], 'name' => $row['name'] ?? 'Employee User', 'email' => $row['email'] ?? '', 'password' => '', 'role' => $row['role'] ?? 'employee'];
            }
        } catch (\Throwable $e) {
            error_log('Employee test_login user lookup failed: ' . $e->getMessage());
        }
        if (!$user) {
            $user = ['id' => 7, 'name' => 'Employee User', 'email' => 'employee@test.com', 'password' => '', 'role' => 'employee'];
        }

        $_SESSION['user_id']     = $user['id'];
        // S845: mirror AuthSessionTrait::establishSession() — employee_attendance
        // FKs to employees.id, so the session must carry the canonical legacy id,
        // not users.id (7 -> employees.id 112 here). Otherwise every check-in 1452s.
        try {
            $db = \App\Core\Database\Database::getInstance();
            $emp = $db->fetchOne('SELECT legacy_id FROM employee_profiles WHERE user_id = ? LIMIT 1', [$user['id']]);
            $empId = ($emp && !empty($emp['legacy_id'])) ? (int)$emp['legacy_id'] : 0;
            if (!$empId) {
                $emp = $db->fetchOne('SELECT id FROM employees WHERE user_id = ? LIMIT 1', [$user['id']]);
                $empId = $emp ? (int)$emp['id'] : 0;
            }
            $_SESSION['employee_id'] = $empId ?: (int)$user['id'];
            if (!$empId) $_SESSION['employee_needs_resolution'] = true;
        } catch (\Throwable $e) {
            $_SESSION['employee_id'] = (int)$user['id'];
            $_SESSION['employee_needs_resolution'] = true;
        }
        $_SESSION['role']        = $user['role'];
        $_SESSION['user_email']  = $user['email'];
        $_SESSION['user_name']   = $user['name'];
        // Staff roles carry the same admin_* keys establishSession() sets in production
        $_SESSION['admin_role']     = $user['role'];
        $_SESSION['admin_id']       = (int)$user['id'];
        $_SESSION['admin_user_id']  = (int)$user['id'];
        $_SESSION['admin_email']    = $user['email'];
        $_SESSION['admin_name']     = $user['name'];
        $_SESSION['admin_username'] = $user['name'];
        $_SESSION['employee_role']  = $user['role'];
        $_SESSION['employee_user_id'] = (int)$user['id'];
        $_SESSION['logged_in']   = true;

        $this->redirect('/employee/dashboard');
        exit;
    }
}
