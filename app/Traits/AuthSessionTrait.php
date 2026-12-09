<?php
/**
 * AuthSessionTrait — Unified session establishment for all authentication flows
 * 
 * Used by: AuthController, AssociateAuthController, AgentAuthController, 
 *          OtpAuthController, EmployeeController, MobileAuthApiController
 */

namespace App\Traits;

use App\Core\Database\Database;
use App\Core\Middleware\TenantContext;

trait AuthSessionTrait
{
    /**
     * Establish user session after successful authentication
     * 
     * @param array $user User record from database
     * @param string $identity Email or phone used for login (for notifications)
     * @param string $loginType 'password' | 'otp' | 'social' | 'air'
     */
    protected function establishSession(array $user, string $identity = '', string $loginType = 'password'): void
    {
        session_regenerate_id(true);
        $_SESSION['last_regenerate'] = time();

        // Clear portal-specific keys from any previous identity in this
        // session (regeneration keeps $_SESSION data). Without this, an
        // earlier login's admin_id/employee_id can survive into a later
        // login by a different-role user in the same browser session.
        // The role branches below re-set exactly the new role's keys.
        foreach ([
            'admin_id', 'admin_user_id', 'admin_email', 'admin_role',
            'admin_name', 'admin_username',
            'associate_id', 'agent_id',
            'employee_id', 'employee_user_id', 'employee_role',
            'employee_needs_resolution',
            'farmer_id',
            'builder_account_id', 'builder_developer_id', 'builder_firm_name',
        ] as $staleKey) {
            unset($_SESSION[$staleKey]);
        }

        // Core session data
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['customer_id'] = $user['customer_id'] ?? $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_phone'] = $user['phone'] ?? '';
        $_SESSION['role'] = $user['role'] ?? 'customer';
        $_SESSION['referral_code'] = $user['referral_code'] ?? '';
        $_SESSION['logged_in'] = true;

        $db = Database::getInstance();
        [$tSql, $tParams] = $this->getTenantSql();

        // Role-specific session IDs
        $role = $_SESSION['role'];
        
        // Associate/Agent: fetch associate_id from associate_profiles (canonical source, has tenant_id)
        // Falls back to legacy associates table if profile not found
        if (in_array($role, ['agent', 'associate', 'senior_associate', 'associate_team_lead', 'senior_agent'], true)) {
            try {
                $params = array_merge([(int)$user['id']], $tParams);
                // Try new profile table first (has tenant_id for proper scoping)
                $ass = $db->fetchOne("SELECT legacy_id FROM associate_profiles WHERE user_id = ?" . $tSql . " LIMIT 1", $params);
                if ($ass && $ass['legacy_id']) {
                    $_SESSION['associate_id'] = (int)$ass['legacy_id'];
                    if (in_array($role, ['agent', 'senior_agent'], true)) {
                        $_SESSION['agent_id'] = (int)$ass['legacy_id'];
                    }
                } else {
                    // Fallback: legacy associates table (backward compat)
                    $ass = $db->fetchOne("SELECT id FROM associates WHERE user_id = ?" . $tSql . " LIMIT 1", $params);
                    if ($ass) {
                        $_SESSION['associate_id'] = (int)$ass['id'];
                        if (in_array($role, ['agent', 'senior_agent'], true)) {
                            $_SESSION['agent_id'] = (int)$ass['id'];
                        }
                    }
                }
            } catch (\Throwable $e) { 
                error_log("AuthSessionTrait associate lookup error: " . $e->getMessage()); 
            }
        } 
        // Employee/Telecaller: fetch employee_id from employee_profiles (canonical source, has tenant_id)
        // Falls back to legacy employees table if profile not found
        elseif (in_array($role, ['employee', 'telecaller', 'telecalling_executive', 'support_executive', 'team_lead', 'telecalling_lead', 'sales_team_lead', 'support_lead', 'senior_accountant', 'accountant', 'developer', 'content_writer', 'graphic_designer', 'data_entry_operator', 'backoffice_staff'], true)) {
            try {
                $params = array_merge([(int)$user['id']], $tParams);
                // Try new profile table first (has tenant_id for proper scoping)
                $emp = $db->fetchOne("SELECT legacy_id FROM employee_profiles WHERE user_id = ?" . $tSql . " LIMIT 1", $params);
                if ($emp && $emp['legacy_id']) {
                    $_SESSION['employee_id'] = (int)$emp['legacy_id'];          // legacy PK of employees table
                    $_SESSION['employee_user_id'] = (int)$user['id'];    // FK to users table
                } else {
                    // Fallback: legacy employees table (backward compat)
                    $emp = $db->fetchOne("SELECT id FROM employees WHERE user_id = ?" . $tSql . " LIMIT 1", $params);
                    if ($emp) {
                        $_SESSION['employee_id'] = (int)$emp['id'];
                        $_SESSION['employee_user_id'] = (int)$user['id'];
                    } else {
                        // No employees row yet — do NOT impersonate an
                        // employee by copying users.id into employee_id
                        // (different id space: self-service tables key on
                        // employees.id, so queries would hit the wrong
                        // employee or silently return empty). Flag it and
                        // let requireEmployeeLogin() resolve or deny.
                        $_SESSION['employee_needs_resolution'] = true;
                    }
                }
                $_SESSION['employee_role'] = $role;
            } catch (\Throwable $e) {
                error_log("AuthSessionTrait employee lookup error: " . $e->getMessage());
                // No pseudo-employee fallback on lookup failure either
                // (see above) — flag for resolution instead.
                $_SESSION['employee_needs_resolution'] = true;
                $_SESSION['employee_role'] = $role;
            }
        }
        // Farmer: fetch farmer_id from farmers table (farmers has no user_id
        // column — rows are keyed by email, matching FarmerAuthController)
        elseif ($role === 'farmer') {
            try {
                $params = array_merge([$user['email'] ?? ''], $tParams);
                $farmer = $db->fetchOne("SELECT id FROM farmers WHERE email = ?" . $tSql . " LIMIT 1", $params);
                if ($farmer) {
                    $_SESSION['farmer_id'] = (int)$farmer['id'];
                }
            } catch (\Throwable $e) { 
                error_log("AuthSessionTrait farmer lookup error: " . $e->getMessage()); 
            }
        }
        // Builder: mirror BuilderPortalController::doLogin session shape so a
        // generic email login lands on the builder portal dashboard. The
        // portal guard requires role === 'builder_portal' + builder_account_id.
        elseif ($role === 'builder') {
            try {
                $phone = preg_replace('/\D+/', '', (string)($user['phone'] ?? '')) ?? '';
                if (strlen($phone) > 10) {
                    $phone = substr($phone, -10);
                }
                $params = array_merge([$phone], $tParams);
                $account = $db->fetchOne("SELECT id, developer_id, firm_name FROM builder_accounts WHERE phone = ? AND status = 'active'" . $tSql . " LIMIT 1", $params);
                if ($account) {
                    $_SESSION['builder_account_id'] = (int)$account['id'];
                    $_SESSION['builder_developer_id'] = (int)$account['developer_id'];
                    $_SESSION['builder_firm_name'] = (string)($account['firm_name'] ?? '');
                    $_SESSION['role'] = 'builder_portal';
                }
            } catch (\Throwable $e) {
                error_log("AuthSessionTrait builder lookup error: " . $e->getMessage());
            }
        }

        // Admin-level roles get admin_id
        $adminRoles = [
            'admin', 'super_admin', 'manager', 'employee', 'telecaller',
            'ceo', 'cfo', 'coo', 'cto', 'cmo', 'chro',
            'sales_director', 'marketing_director', 'construction_director',
            'finance_director', 'hr_director', 'operations_director',
            'legal_head', 'finance_head', 'hr_head', 'operations_head',
            'department_manager', 'project_manager', 'sales_manager',
            'hr_manager', 'marketing_manager', 'finance_manager',
            'property_manager', 'it_manager', 'operations_manager',
            'legal_advisor', 'chartered_accountant', 'senior_developer',
            'team_lead', 'telecalling_lead', 'sales_team_lead', 'support_lead',
            'senior_accountant', 'accountant', 'developer', 'content_writer', 'graphic_designer', 'land_manager',
            'data_entry_operator', 'backoffice_staff', 'telecalling_executive',
            'support_executive', 'senior_associate', 'associate_team_lead',
            'senior_agent', 'franchise_owner', 'premium_customer',
            'verified_customer', 'guest_customer',
        ];

        if (in_array($role, $adminRoles, true)) {
            $_SESSION['admin_id']       = (int)$user['id'];
            $_SESSION['admin_user_id']  = (int)$user['id'];
            $_SESSION['admin_email']    = $user['email'] ?? '';
            $_SESSION['admin_role']     = $role;
            $_SESSION['admin_name']     = $user['name'] ?? 'Admin';
            $_SESSION['admin_username'] = $user['name'] ?? 'admin';
        }

        // Audit log
        try {
            require_once __DIR__ . '/../Services/AuditService.php';
            $audit = new \App\Services\AuditService($db);
            $audit->log('login', (int)$user['id'], $role, 'user', (int)$user['id'], 'User logged in', [
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
                'ua' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'login_type' => $loginType,
            ]);
        } catch (\Throwable $e) { 
            error_log("AuthSessionTrait audit error: " . $e->getMessage()); 
        }

        // Login notifications
        try {
            require_once __DIR__ . '/../Services/Communication/LoginNotificationService.php';
            $notifier = new \App\Services\Communication\LoginNotificationService();
            $isMobile = !empty($_SERVER['HTTP_USER_AGENT']) && preg_match('/(Android|iPhone|iPad)/i', $_SERVER['HTTP_USER_AGENT']);
            $channel = $loginType === 'otp' ? 'otp' : 'email';
            $notifier->sendLoginAlerts(
                (int)$user['id'], $role,
                $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '',
                $isMobile, $channel
            );
        } catch (\Throwable $e) { 
            error_log("AuthSessionTrait login notification failed: " . $e->getMessage()); 
        }
    }

    /**
     * Get tenant SQL helper
     */
    private function getTenantSql(): array
    {
        $tid = 1;
        try { $tid = TenantContext::getId(); } catch (\Throwable $e) { error_log($e->getMessage()); }
        if ($tid > 1) return [" AND tenant_id = ?", [$tid]];
        return ["", []];
    }

    /**
     * Redirect to role-specific dashboard
     */
    protected function redirectToDashboard(string $role): void
    {
        $map = [
            'admin'                  => '/admin/dashboard',
            'super_admin'            => '/admin/dashboard',
            'manager'                => '/admin/dashboard',
            'employee'               => '/employee/dashboard',
            'telecaller'             => '/employee/dashboard',
            'associate'              => '/associate/dashboard',
            'agent'                  => '/agent/dashboard',
            'customer'               => '/user/dashboard',
            'ceo'                    => '/admin/dashboard/ceo',
            'cfo'                    => '/admin/dashboard/cfo',
            'cto'                    => '/admin/dashboard/cto',
            'coo'                    => '/admin/dashboard/coo',
            'cmo'                    => '/admin/dashboard/cmo',
            'chro'                   => '/admin/dashboard/chro',
            'sales_director'         => '/admin/dashboard/sales',
            'marketing_director'     => '/admin/dashboard/marketing',
            'construction_director'  => '/admin/dashboard/operations',
            'finance_director'       => '/admin/dashboard/finance',
            'hr_director'            => '/admin/dashboard/hr',
            'department_manager'     => '/admin/dashboard',
            'project_manager'        => '/admin/dashboard/operations',
            'sales_manager'          => '/admin/dashboard/sales',
            'hr_manager'             => '/admin/dashboard/hr',
            'marketing_manager'      => '/admin/dashboard/marketing',
            'finance_manager'        => '/admin/dashboard/finance',
            'property_manager'       => '/admin/dashboard/operations',
            'it_manager'             => '/admin/dashboard/it',
            'operations_manager'     => '/admin/dashboard/operations',
            'team_lead'              => '/admin/dashboard',
            'telecalling_lead'       => '/admin/dashboard',
            'sales_team_lead'        => '/admin/dashboard',
            'support_lead'           => '/admin/dashboard',
            'senior_accountant'      => '/admin/dashboard',
            'senior_developer'       => '/admin/dashboard/it',
            'legal_advisor'          => '/admin/dashboard/operations',
            'chartered_accountant'   => '/admin/dashboard/finance',
            'accountant'             => '/admin/dashboard',
            'developer'              => '/admin/dashboard',
            'content_writer'         => '/admin/dashboard',
            'graphic_designer'       => '/admin/dashboard',
            'data_entry_operator'    => '/admin/dashboard',
            'backoffice_staff'       => '/admin/dashboard',
            'telecalling_executive'  => '/employee/dashboard',
            'support_executive'      => '/employee/dashboard',
            'senior_associate'       => '/associate/dashboard',
            'associate_team_lead'    => '/associate/dashboard',
            'senior_agent'           => '/agent/dashboard',
            'franchise_owner'        => '/admin/dashboard',
            'premium_customer'       => '/user/dashboard',
            'verified_customer'      => '/user/dashboard',
            'guest_customer'         => '/user/dashboard',
            'farmer'                 => '/farmer/dashboard',
            'builder'                => '/builder-portal/dashboard',
            'investor'               => '/user/dashboard',
        ];
        $redirect = $map[$role] ?? '/admin/dashboard';

        $roleLabels = [
            'admin'       => 'Admin Panel',
            'super_admin' => 'Super Admin Panel',
            'manager'     => 'Manager Dashboard',
            'employee'    => 'Employee Dashboard',
            'telecaller'  => 'Telecaller Dashboard',
            'associate'   => 'Associate Dashboard',
            'agent'       => 'Agent Dashboard',
            'customer'    => 'User Dashboard',
            'ceo'         => 'CEO Dashboard',
            'cfo'         => 'CFO Dashboard',
            'cto'         => 'CTO Dashboard',
            'coo'         => 'COO Dashboard',
            'cmo'         => 'CMO Dashboard',
            'chro'        => 'CHRO Dashboard',
            'sales_director'        => 'Sales Director Dashboard',
            'marketing_director'    => 'Marketing Director Dashboard',
            'construction_director' => 'Construction Director Dashboard',
            'finance_director'      => 'Finance Director Dashboard',
            'hr_director'           => 'HR Director Dashboard',
            'department_manager'    => 'Department Manager Dashboard',
            'project_manager'       => 'Project Manager Dashboard',
            'sales_manager'         => 'Sales Manager Dashboard',
            'hr_manager'            => 'HR Manager Dashboard',
            'marketing_manager'     => 'Marketing Manager Dashboard',
            'finance_manager'       => 'Finance Manager Dashboard',
            'property_manager'      => 'Property Manager Dashboard',
            'it_manager'            => 'IT Manager Dashboard',
            'operations_manager'    => 'Operations Manager Dashboard',
            'team_lead'             => 'Team Dashboard',
            'telecalling_lead'      => 'Telecalling Dashboard',
            'sales_team_lead'       => 'Sales Team Dashboard',
            'support_lead'          => 'Support Dashboard',
            'senior_accountant'     => 'Senior Accountant Dashboard',
            'senior_developer'      => 'Senior Developer Dashboard',
            'legal_advisor'         => 'Legal Advisor Dashboard',
            'chartered_accountant'  => 'Chartered Accountant Dashboard',
            'accountant'            => 'Accountant Dashboard',
            'developer'             => 'Developer Dashboard',
            'content_writer'        => 'Content Writer Dashboard',
            'graphic_designer'      => 'Graphic Designer Dashboard',
            'data_entry_operator'   => 'Data Entry Dashboard',
            'backoffice_staff'      => 'Backoffice Dashboard',
            'telecalling_executive' => 'Telecalling Executive Dashboard',
            'support_executive'     => 'Support Executive Dashboard',
            'senior_associate'      => 'Senior Associate Dashboard',
            'associate_team_lead'   => 'Associate Team Lead Dashboard',
            'senior_agent'          => 'Senior Agent Dashboard',
            'franchise_owner'       => 'Franchise Owner Dashboard',
            'premium_customer'      => 'Premium Customer Dashboard',
            'verified_customer'     => 'Verified Customer Dashboard',
            'guest_customer'        => 'Customer Dashboard',
            'farmer'                => 'Farmer Dashboard',
        ];

        $label = $roleLabels[$role] ?? 'Dashboard';
        $_SESSION['login_success'] = "Welcome! Redirecting to {$label}...";
        header('Location: ' . BASE_URL . $redirect);
        exit;
    }
}