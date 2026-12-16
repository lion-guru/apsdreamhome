<?php
// Agent AI Coach — personal coach for channel partners (external APS agents).

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\BaseController;

class AiCoachController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->layout = 'layouts/agent';
    }

    public function index()
    {
        // Portal guard: page previously rendered 200 unauthenticated.
        @session_start();
        $role = (string)($_SESSION['role'] ?? '');
        if (!in_array($role, BaseController::ADMIN_ROLES, true) && (empty($_SESSION['user_id'])
            || !in_array($role, ['agent', 'senior_agent', 'associate', 'senior_associate', 'associate_team_lead'], true))) {
            header('Location: ' . BASE_URL . '/agent/login');
            exit;
        }
        $this->render('_shared/ai_coach', [
            'page_title' => 'AI Coach — APS Agent Portal',
            'page_description' => 'Your personal AI coach for pipelines, calls and commission',
            'role' => 'agent',
            'current_page' => 'ai_coach',
        ]);
    }
}
