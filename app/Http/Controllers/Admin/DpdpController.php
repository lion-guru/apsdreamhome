<?php

namespace App\Http\Controllers\Admin;

/**
 * DpdpController — admin view of consent/deletion requests (read-only v1).
 *
 * Deletion requests are reviewed and processed manually by the legal/
 * admin team outside this panel; nothing is auto-deleted from here.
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
            $deletionRequests = (new \App\Services\Privacy\AccountDeletionService())->listForAdmin(100);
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
}
