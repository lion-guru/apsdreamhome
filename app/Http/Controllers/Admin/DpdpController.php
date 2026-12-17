<?php

namespace App\Http\Controllers\Admin;

/**
 * DpdpController — admin view of consent/deletion requests.
 *
 * Reject + admin-mediated execution (offboarding checklist, force
 * override) happen here via POST+CSRF. Customer scheduled requests are
 * anonymized by the nightly executor after the 30-day grace; this panel
 * never hard-deletes anything (financial/KYC rows retained).
 */
class DpdpController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $status = trim((string) ($_GET['status'] ?? ''));

        $where = "1=1";
        $params = [];
        if (in_array($status, ['granted', 'withdrawn', 'pending', 'completed'], true)) {
            $where .= " AND cl.status = ?";
            $params[] = $status;
        }

        $total = (int) ($this->db->fetchOne("SELECT COUNT(*) as c FROM consent_logs cl WHERE {$where}", $params)['c'] ?? 0);
        $rows = $this->db->fetchAll(
            "SELECT cl.id, cl.created_at, cl.user_id, cl.consent_type, cl.status, cl.source, cl.ip_address, cl.note, u.name AS user_name, u.email AS user_email
             FROM consent_logs cl
             LEFT JOIN users u ON u.id = cl.user_id
             WHERE {$where}
             ORDER BY cl.created_at DESC LIMIT 100",
            $params
        ) ?: [];

        $deletionRequests = [];
        try {
            $deletionService = new \App\Services\Privacy\AccountDeletionService();
            $deletionRequests = $deletionService->listForAdmin(100);
            // Offboarding checklist only for requests awaiting the human offboarding.
            foreach ($deletionRequests as &$dr) {
                if (($dr['status'] ?? '') === 'admin_mediated') {
                    try {
                        $dr['checklist'] = $deletionService->offboardingChecklist((int) ($dr['user_id'] ?? 0));
                    } catch (\Throwable $e) {
                        $dr['checklist'] = [];
                    }
                }
            }
            unset($dr);
        } catch (\Throwable $e) {
            error_log('DpdpController deletion requests: ' . $e->getMessage());
        }

        return $this->render('admin/dpdp/requests', [
            'page_title' => 'DPDP Requests & Consent Log',
            'rows' => $rows,
            'total' => $total,
            'status_filter' => $status,
            'deletion_requests' => $deletionRequests,
        ]);
    }

    /** Reject a deletion request (POST, CSRF, admin-gated). */
    public function rejectDeletion($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->redirect('/admin/dpdp/requests');
        }
        try {
            $res = (new \App\Services\Privacy\AccountDeletionService())->reject(
                (int) $id,
                (int) ($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0),
                trim((string) ($_POST['reason'] ?? ''))
            );
            $this->setFlash(!empty($res['success']) ? 'success' : 'error',
                !empty($res['success']) ? 'Deletion request rejected.' : (string) ($res['error'] ?? 'Could not reject.'));
        } catch (\Throwable $e) {
            error_log('DpdpController::rejectDeletion: ' . $e->getMessage());
            $this->setFlash('error', 'Could not reject the request right now.');
        }
        return $this->redirect('/admin/dpdp/requests');
    }

    /**
     * Execute an admin_mediated (associate/agent/staff) deletion after the
     * human offboarding. Blocked on unsettled commission / assigned leads
     * unless the admin explicitly ticks force.
     */
    public function executeOffboarding($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->redirect('/admin/dpdp/requests');
        }
        try {
            $res = (new \App\Services\Privacy\AccountDeletionService())->executeAdminMediated(
                (int) $id,
                (int) ($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0),
                !empty($_POST['force'])
            );
            $this->setFlash(!empty($res['success']) ? 'success' : 'error',
                !empty($res['success']) ? 'Offboarding executed: account anonymized, sessions/tokens revoked.' : (string) ($res['error'] ?? 'Could not execute.'));
        } catch (\Throwable $e) {
            error_log('DpdpController::executeOffboarding: ' . $e->getMessage());
            $this->setFlash('error', 'Could not execute the offboarding right now.');
        }
        return $this->redirect('/admin/dpdp/requests');
    }
}
