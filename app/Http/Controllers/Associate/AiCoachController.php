<?php
// Associate AI Coach — field sales assistant for APS associates.

namespace App\Http\Controllers\Associate;

use App\Http\Controllers\BaseController;

class AiCoachController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->layout = 'layouts/associate';
    }

    public function index()
    {
        // Portal guard: this page previously rendered 200 to fully
        // unauthenticated requests (no session check at all).
        @session_start();
        $role = (string)($_SESSION['role'] ?? '');
        if (!in_array($role, BaseController::ADMIN_ROLES, true) && (empty($_SESSION['user_id'])
            || !in_array($role, ['associate', 'senior_associate', 'associate_team_lead', 'agent', 'senior_agent'], true))) {
            header('Location: ' . BASE_URL . '/associate/login');
            exit;
        }
        $this->render('_shared/ai_coach', [
            'page_title' => 'AI Coach — APS Associate Portal',
            'page_description' => 'Your personal AI coach for field sales and commissions',
            'role' => 'associate',
            'current_page' => 'ai_coach',
        ]);
    }
}
