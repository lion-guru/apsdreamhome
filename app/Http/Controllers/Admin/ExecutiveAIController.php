<?php
/**
 * ExecutiveAIController — Unified AI Assistant for all executive roles
 * 
 * Routes:
 *   GET  /admin/ai/executive-assistant  → Dashboard with chat interface
 *   POST /admin/ai/executive-assistant/chat → Process chat message (AJAX)
 *   POST /admin/ai/executive-assistant/execute → Execute AI-suggested action
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\ExecutiveAIService;

class ExecutiveAIController extends AdminController
{
    private $aiService;

    public function __construct()
    {
        parent::__construct();
        $this->aiService = new ExecutiveAIService();
    }

    // S865: this controller used to override skipCsrfProtection() to true for
    // every POST. That left /admin/ai/executive-assistant/execute (which can
    // create leads via ExecutiveAIService) and /chat (spends AI quota) open to
    // cross-site POSTs: the router also exempts /admin/ai/ from the global
    // gate, so there was no CSRF check at any layer. The admin view already
    // sends X-CSRF-Token on both fetches — inherit the trait default (false)
    // so HasCsrfProtection enforces it in BaseController::__construct().

    /**
     * Executive AI Assistant Dashboard
     */
    public function index()
    {
        @session_start();
        $role = $_SESSION['role'] ?? $_SESSION['admin_role'] ?? 'admin';
        $userId = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0;
        $userName = $_SESSION['admin_name'] ?? $_SESSION['user_name'] ?? 'User';

        $roleInfo = $this->aiService->getRoleInfo($role);

        $data = [
            'page_title' => 'AI Assistant — ' . ($roleInfo['title'] ?? 'Executive'),
            'role' => $role,
            'role_title' => $roleInfo['title'] ?? 'Executive',
            'user_name' => $userName,
            'focus_areas' => $roleInfo['focus'] ?? [],
        ];

        $this->render('admin/ai/executive_assistant', $data);
    }

    /**
     * Process chat message (AJAX endpoint)
     */
    public function chat()
    {
        @session_start();
        header('Content-Type: application/json');

        // S264: session-gated (was: anonymous callers ran as role 'admin').
        if (empty($_SESSION['admin_id']) && empty($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'error' => 'Authentication required.']);
            exit;
        }
        $role = $_SESSION['role'] ?? $_SESSION['admin_role'] ?? 'admin';
        $userId = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0;

        $input = json_decode(file_get_contents('php://input'), true);
        $message = trim($input['message'] ?? $_POST['message'] ?? '');

        if (empty($message)) {
            echo json_encode(['success' => false, 'error' => 'Message is required.']);
            exit;
        }

        $response = $this->aiService->chat($message, $role, $userId);
        echo json_encode($response);
        exit;
    }

    /**
     * Execute AI-suggested action
     */
    public function executeAction()
    {
        @session_start();
        header('Content-Type: application/json');

        // S264: session-gated — anonymous callers executed AI actions (lead
        // creation etc.) with a defaulted 'admin' role. Every session flow
        // (admin/associate/customer) keeps working; only no-session dies.
        if (empty($_SESSION['admin_id']) && empty($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'error' => 'Authentication required.']);
            exit;
        }
        $role = $_SESSION['role'] ?? $_SESSION['admin_role'] ?? 'admin';
        $userId = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0;

        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? '';
        $params = $input['params'] ?? [];

        if (empty($action)) {
            echo json_encode(['success' => false, 'error' => 'Action is required.']);
            exit;
        }

        $result = $this->aiService->executeAction($action, $params, $role, $userId);
        echo json_encode($result);
        exit;
    }
}
