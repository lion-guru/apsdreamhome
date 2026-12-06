<?php
/**
 * Admin Offboarding / Exit Process Controller
 */

namespace App\Http\Controllers\Admin;

use App\Services\OffboardingService;
use App\Http\Controllers\BaseController;

class OffboardingController extends BaseController
{
    private $offboardingService;

    public function __construct()
    {
        parent::__construct();
        // Admin views need the admin chrome; BaseController defaults to the public layout.
        $this->layout = 'layouts/admin';
        $this->requireAdmin();
        $this->offboardingService = new OffboardingService();
    }

    /** S790: the detail view's checklist toggles post here; no route or
     *  handler existed. Delegate to the service's existing status updater. */
    public function updateItem()
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!$this->validateCsrfToken($token)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Invalid CSRF token'], 403);
        }
        $itemId = (int)($_POST['item_id'] ?? 0);
        $employeeId = (int)($_POST['employee_id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        if ($itemId <= 0 || $employeeId <= 0 || !in_array($status, ['pending','in_progress','completed','skipped','waived'], true)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Invalid checklist update'], 400);
        }
        $result = $this->offboardingService->updateItemStatus($itemId, $employeeId, $status, [
            'notes' => $_POST['notes'] ?? null,
        ]);
        return $this->jsonResponse($result, !empty($result['success']) ? 200 : 404);
    }

    /** S798: the detail view's Assign Template modal posts here; no route or
     *  handler existed. Delegate to the service's existing assignTemplate(). */
    public function assignTemplate()
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!$this->validateCsrfToken($token)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Invalid CSRF token'], 403);
        }
        $employeeId = (int)($_POST['employee_id'] ?? 0);
        $templateId = (int)($_POST['template_id'] ?? 0);
        $assignedBy = (int)($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);
        if ($employeeId <= 0 || $templateId <= 0) {
            return $this->jsonResponse(['success' => false, 'message' => 'Invalid template assignment'], 400);
        }
        $result = $this->offboardingService->assignTemplate($employeeId, $templateId, $assignedBy);
        // S811: the modal submits a plain HTML form, so a JSON body would be
        // dumped raw into the browser. Redirect form posts back to the detail
        // page with a flash; keep the JSON contract for fetch/AJAX callers.
        if (!$this->isAjax()) {
            if (!empty($result['success'])) {
                $this->setFlash('success', 'Offboarding template assigned successfully');
            } else {
                $this->setFlash('error', $result['message'] ?? 'Failed to assign offboarding template');
            }
            return $this->redirect('/admin/offboarding/' . $employeeId);
        }
        return $this->jsonResponse($result, !empty($result['success']) ? 200 : 404);
    }

    /**
     * Offboarding dashboard
     */
    public function index()
    {
        $filters = [
            'status' => $_GET['status'] ?? 'all',
            'search' => $_GET['search'] ?? '',
            'department' => $_GET['department'] ?? '',
        ];

        $offboardings = $this->offboardingService->getAllOffboardingStatus($filters);
        $stats = $this->offboardingService->getOffboardingStats();

        return $this->render('admin/offboarding/index', [
            'page_title' => 'Offboarding / Exit Process',
            'offboardings' => $offboardings,
            'templates' => $this->offboardingService->getTemplates(),
            'stats' => $stats,
            'filters' => $filters,
        ]);
    }

    /**
     * Template create form (service createTemplate already existed;
     * no route/render ever reached it).
     */
    public function templateCreate()
    {
        return $this->render('admin/offboarding/template', [
            'page_title' => 'Create Offboarding Template',
            'mode' => 'create',
            'template' => ['name' => '', 'description' => '', 'items' => []],
        ]);
    }

    public function templateStore()
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!$this->validateCsrfToken($token)) {
            $this->setFlash('error', 'Invalid CSRF token');
            $this->redirect('/admin/offboarding/templates/create');
            return;
        }
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '') {
            $this->setFlash('error', 'Template name is required');
            $this->redirect('/admin/offboarding/templates/create');
            return;
        }
        // NOTE: the form's top-level "category" select has no column on
        // offboarding_templates and is deliberately dropped.
        $result = $this->offboardingService->createTemplate([
            'name' => $name,
            'description' => trim((string)($_POST['description'] ?? '')),
            'items' => $this->collectTemplateItems(),
        ]);
        if (!empty($result['success'])) {
            $this->setFlash('success', 'Offboarding template created');
            $this->redirect('/admin/offboarding');
        } else {
            $this->setFlash('error', $result['message'] ?? 'Failed to create template');
            $this->redirect('/admin/offboarding/templates/create');
        }
    }

    /** Normalize the template form's items[] payload (shared store/update). */
    private function collectTemplateItems(): array
    {
        $items = [];
        foreach ((array)($_POST['items'] ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $itemName = trim((string)($item['item_name'] ?? ''));
            if ($itemName === '') {
                continue;
            }
            $category = (string)($item['category'] ?? 'other');
            if (!in_array($category, ['asset_return', 'access_revocation', 'knowledge_transfer', 'clearance', 'exit_interview', 'final_settlement', 'other'], true)) {
                $category = 'other';
            }
            $items[] = [
                'item_name' => $itemName,
                'description' => trim((string)($item['description'] ?? '')) ?: null,
                'category' => $category,
                // Checkbox absent means unchecked — normalize here so the
                // service default (?? 1) never forces mandatory.
                'is_mandatory' => !empty($item['is_mandatory']) ? 1 : 0,
                'assigned_to_role' => trim((string)($item['assigned_to_role'] ?? '')) ?: null,
                'due_days' => isset($item['due_days']) && $item['due_days'] !== '' ? (int)$item['due_days'] : null,
            ];
        }
        return $items;
    }

    /** Template edit form (service getTemplate is tenant-scoped). */
    public function templateEdit($id)
    {
        $template = $this->offboardingService->getTemplate((int)$id);
        if (!$template) {
            $this->setFlash('error', 'Template not found');
            $this->redirect('/admin/offboarding');
            return;
        }
        $this->render('admin/offboarding/template', [
            'page_title' => 'Edit Offboarding Template',
            'mode' => 'edit',
            'template' => $template,
        ]);
    }

    public function templateUpdate($id)
    {
        $id = (int)$id;
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!$this->validateCsrfToken($token)) {
            $this->setFlash('error', 'Invalid CSRF token');
            $this->redirect('/admin/offboarding/templates/' . $id . '/edit');
            return;
        }
        if (!$this->offboardingService->getTemplate($id)) {
            $this->setFlash('error', 'Template not found');
            $this->redirect('/admin/offboarding');
            return;
        }
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '') {
            $this->setFlash('error', 'Template name is required');
            $this->redirect('/admin/offboarding/templates/' . $id . '/edit');
            return;
        }
        $result = $this->offboardingService->updateTemplate($id, [
            'name' => $name,
            'description' => trim((string)($_POST['description'] ?? '')),
            'items' => $this->collectTemplateItems(),
        ]);
        if (!empty($result['success'])) {
            $this->setFlash('success', 'Offboarding template updated');
            $this->redirect('/admin/offboarding');
        } else {
            $this->setFlash('error', $result['message'] ?? 'Failed to update template');
            $this->redirect('/admin/offboarding/templates/' . $id . '/edit');
        }
    }

    public function templateDelete($id)
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!$this->validateCsrfToken($token)) {
            $this->setFlash('error', 'Invalid CSRF token');
            $this->redirect('/admin/offboarding');
            return;
        }
        $result = $this->offboardingService->deactivateTemplate((int)$id);
        $this->setFlash(!empty($result['success']) ? 'success' : 'error', $result['message'] ?? 'Failed to delete template');
        $this->redirect('/admin/offboarding');
    }

    /**
     * Show offboarding detail
     */
    public function show($id)
    {
        $offboarding = $this->offboardingService->getOffboardingProgress($id);
        if (!$offboarding) {
            $_SESSION['error'] = 'Offboarding record not found';
            $this->redirect(BASE_URL . '/admin/offboarding');
            return;
        }

        $checklist = $this->offboardingService->getOffboardingChecklist($id);

        // S812: the detail view's assign/status forms post employee_id; without
        // this binding $employee = [] and every action failed validation.
        $employee = $this->db->fetchOne(
            "SELECT u.id, u.name, u.email, u.phone,
                    ep.employee_code, ep.department, ep.designation
             FROM users u
             LEFT JOIN employee_profiles ep ON ep.user_id = u.id
             WHERE u.id = ?",
            [$id]
        ) ?: ['id' => $id, 'name' => 'Unknown'];

        return $this->render('admin/offboarding/detail', [
            'page_title' => 'Offboarding Details',
            'offboarding' => $offboarding,
            // S812: the view reads $progress (18 sites); same array, different key.
            'progress' => $offboarding,
            'checklist' => $checklist,
            'employee' => $employee,
        ]);
    }

    /**
     * Initiate offboarding
     */
    public function initiate()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(BASE_URL . '/admin/offboarding');
            return;
        }

        $data = [
            'employee_id' => (int)($_POST['employee_id'] ?? 0),
            'initiated_by' => $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0,
            'last_working_day' => $_POST['last_working_day'] ?? '',
            'reason' => $_POST['reason'] ?? '',
            'template_id' => (int)($_POST['template_id'] ?? 0),
            'notes' => $_POST['notes'] ?? '',
        ];

        $result = $this->offboardingService->initiateOffboarding($data['employee_id'], $data['initiated_by'], $data);

        // S765: the offboarding index also calls this endpoint with fetch().json();
        // answer JSON to that caller while leaving the plain form POST unchanged.
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
            header('Content-Type: application/json');
            echo json_encode($result);
            exit;
        }

        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        if ($result['success']) {
            $this->redirect(BASE_URL . '/admin/offboarding/' . $result['offboarding_id']);
        } else {
            $this->redirect(BASE_URL . '/admin/offboarding');
        }
    }

    /**
     * Update offboarding status
     */
    public function updateStatus($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(BASE_URL . '/admin/offboarding/' . $id);
            return;
        }

        $result = $this->offboardingService->updateItemStatus(
            (int)($_POST['item_id'] ?? 0),
            (int)($_POST['employee_id'] ?? 0),
            $_POST['status'] ?? 'pending',
            ['notes' => $_POST['notes'] ?? '']
        );

        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        $this->redirect(BASE_URL . '/admin/offboarding/' . $id);
    }

    /**
     * Complete offboarding
     */
    public function complete($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(BASE_URL . '/admin/offboarding/' . $id);
            return;
        }

        $result = $this->offboardingService->completeOffboarding($id, [
            'completed_by' => $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0,
            'exit_interview_notes' => $_POST['exit_interview_notes'] ?? '',
            'final_settlement_amount' => (float)($_POST['final_settlement_amount'] ?? 0),
            'asset_return_status' => $_POST['asset_return_status'] ?? 'completed',
            'clearance_status' => $_POST['clearance_status'] ?? 'completed',
        ]);

        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        $this->redirect(BASE_URL . '/admin/offboarding');
    }
}