<?php
// Employee AI Coach — personal AI coach for telecallers / field staff / backoffice.

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\BaseController;

class AiCoachController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->layout = 'layouts/employee';
    }

    public function index()
    {
        // Portal guard: page previously rendered 200 unauthenticated.
        @session_start();
        $guardRole = strtolower((string)($_SESSION['employee_role'] ?? $_SESSION['role'] ?? $_SESSION['admin_role'] ?? ''));
        $allowedRoles = ['employee', 'telecaller', 'telecalling_executive', 'support_executive', 'team_lead', 'telecalling_lead', 'sales_team_lead', 'support_lead', 'senior_accountant', 'accountant', 'developer', 'content_writer', 'graphic_designer', 'data_entry_operator', 'backoffice_staff', 'manager', 'admin', 'super_admin'];
        if (!in_array($guardRole, BaseController::ADMIN_ROLES, true) && ((empty($_SESSION['user_id']) && empty($_SESSION['employee_id'])) || !in_array($guardRole, $allowedRoles, true))) {
            header('Location: ' . BASE_URL . '/employee/login');
            exit;
        }
        $role = $_SESSION['user_role'] ?? $_SESSION['employee_role'] ?? $_SESSION['role'] ?? 'employee';
        $role = in_array($role, ['employee', 'telecaller', 'backoffice'], true) ? $role : 'employee';

        $this->render('_shared/ai_coach', [
            'page_title' => 'AI Coach — APS Employee Portal',
            'page_description' => 'Your personal AI coach for calls, leads and productivity',
            'role' => $role,
            'current_page' => 'ai_coach',
        ]);
    }
}
