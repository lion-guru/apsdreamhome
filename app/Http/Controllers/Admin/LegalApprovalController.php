<?php

namespace App\Http\Controllers\Admin;

use App\Core\Database\Database;
use App\Http\Middleware\RBACManager;
use App\Services\Legal\LegalApprovalService;

/**
 * Legal Approval — dedicated admin surface for the human draft → pending →
 * published workflow and for editing Grievance Officer contact details.
 *
 * GET is read-only. Every write is a CSRF-validated POST behind requireAdmin().
 * Publishing and officer edits are additionally restricted to super_admin/admin —
 * requireAdmin() alone also admits staff roles, which must never publish legal text.
 * No AI route can approve or publish anything here.
 */
class LegalApprovalController extends AdminController
{
    private LegalApprovalService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new LegalApprovalService(Database::getInstance());
    }

    public function index(): void
    {
        $this->requireAdmin();

        $workflow = $this->service->getWorkflow();
        $items = $workflow['items'];
        $counts = ['draft' => 0, 'pending' => 0, 'published' => 0];
        foreach ($items as $item) {
            $status = (string)($item['status'] ?? '');
            if (array_key_exists($status, $counts)) {
                $counts[$status]++;
            }
        }

        $this->render('admin/legal_approval/index', [
            'page_title' => 'Legal Approval — Admin',
            'items' => $items,
            'pages' => $this->service->getPages(),
            'officer' => $this->service->getOfficer(),
            'counts' => $counts,
        ]);
    }

    public function createDraft(): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $item = $this->service->createDraft($_POST, $this->adminId());
        if ($item === null) {
            $this->errorFlash('Draft was not saved — choose a valid target page.');
        } else {
            $this->setFlash('success', 'Draft #' . (int)$item['id'] . ' saved. Live page is unchanged.');
        }
        $this->redirect('/admin/legal-approval');
    }

    public function submit(int $id): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        if ($this->service->submit($id, $this->adminId(), $_POST)) {
            $this->setFlash('success', 'Draft #' . $id . ' submitted for review. Nothing published yet.');
        } else {
            $this->errorFlash('Could not submit draft #' . $id . ' — only drafts can be submitted.');
        }
        $this->redirect('/admin/legal-approval');
    }

    public function returnToDraft(int $id): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $reason = (string)($_POST['reason'] ?? '');
        if ($this->service->returnToDraft($id, $reason)) {
            $this->setFlash('success', 'Item #' . $id . ' returned to draft. Nothing published.');
        } else {
            $this->errorFlash('Could not return item #' . $id . ' — only pending items can be returned.');
        }
        $this->redirect('/admin/legal-approval');
    }

    public function deleteDraft(int $id): void
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        if ($this->service->deleteDraft($id)) {
            $this->setFlash('success', 'Draft #' . $id . ' removed. Published approvals are kept as history.');
        } else {
            $this->errorFlash('Could not remove item #' . $id . ' — published approvals cannot be deleted here.');
        }
        $this->redirect('/admin/legal-approval');
    }

    public function publish(int $id): void
    {
        $this->requireAdmin();
        $this->requireLegalAuthority();
        $this->validateCsrfOrFail();

        $result = $this->service->publish($id, $this->adminId());
        if ($result['success']) {
            $this->setFlash('success', $result['message']);
        } else {
            $this->errorFlash($result['message']);
        }
        $this->redirect('/admin/legal-approval');
    }

    public function saveOfficer(): void
    {
        $this->requireAdmin();
        $this->requireLegalAuthority();
        $this->validateCsrfOrFail();

        if ($this->service->saveOfficer($_POST, $this->adminId())) {
            $this->setFlash('success', 'Grievance Officer details saved as an admin draft. They are NOT published to the website.');
        } else {
            $this->errorFlash('Could not save Grievance Officer details.');
        }
        $this->redirect('/admin/legal-approval');
    }

    private function adminId(): int
    {
        return (int)($_SESSION['admin_id'] ?? 0);
    }

    /** Append the service's concrete write failure (e.g. 1062 tenant collision) to the error flash. */
    private function errorFlash(string $message): void
    {
        $detail = $this->service->lastError();
        $this->setFlash('error', $detail ? $message . ' ' . $detail : $message);
    }

    /**
     * requireAdmin() admits every ADMIN_ROLES seat (manager, telecaller,
     * employee, content_writer, ...). Publishing legal text and editing the
     * Grievance Officer record are owner-grade actions: super_admin/admin only.
     */
    private function requireLegalAuthority(): void
    {
        $role = RBACManager::getUserRole() ?? '';
        if (!in_array($role, ['super_admin', 'admin'], true)) {
            http_response_code(403);
            echo (string)json_encode([
                'success' => false,
                'error' => 'Only super_admin/admin may publish legal content or edit officer details',
            ]);
            exit;
        }
    }
}
