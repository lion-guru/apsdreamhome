<?php
namespace App\Http\Controllers\Admin;

/**
 * Sponsor Change Desk — admin review of reasoned sponsor (upline) transfer
 * requests. Members submit via the mobile app (or API); nothing changes
 * until an admin approves here, at which point SponsorChangeService moves
 * the requester's whole subtree atomically. The desk shows the reason,
 * category, current/new sponsor and the team size that will move, so
 * poaching attempts are visible before they succeed.
 */
class SponsorChangeController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();

        $status = (string)($_GET['status'] ?? 'pending');
        if (!in_array($status, ['pending', 'approved', 'rejected', 'cancelled', 'all'], true)) {
            $status = 'pending';
        }

        $requests = [];
        try {
            $svc = new \App\Services\SponsorChangeService($this->db->getConnection());
            $result = $svc->adminList($status);
            if (!empty($result['ok'])) {
                $requests = $result['data'];
            } else {
                error_log('[SponsorChangeDesk] list failed: ' . ($result['error'] ?? 'unknown'));
            }
        } catch (\Throwable $e) {
            error_log('[SponsorChangeDesk] list failed: ' . $e->getMessage());
        }

        $flash = $_SESSION['sponsor_change_flash'] ?? null;
        unset($_SESSION['sponsor_change_flash']);

        return $this->render('admin/sponsor_change_requests', [
            'page_title' => 'Sponsor Change Requests',
            'requests'   => $requests,
            'status'     => $status,
            'flash'      => $flash,
        ]);
    }

    public function decide($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $adminId = (int)($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0);
        $action = (string)($_POST['action'] ?? '');
        $note = trim((string)($_POST['note'] ?? ''));

        if (!in_array($action, ['approve', 'reject'], true)) {
            $_SESSION['sponsor_change_flash'] = ['type' => 'danger', 'text' => 'Invalid action.'];
            $this->redirectToDesk('pending');
            return;
        }

        try {
            $svc = new \App\Services\SponsorChangeService($this->db->getConnection());
            $result = $svc->decide($adminId, (int)$id, $action === 'approve', $note);
        } catch (\Throwable $e) {
            error_log('[SponsorChangeDesk] decide failed: ' . $e->getMessage());
            $result = ['ok' => false, 'error' => 'Internal error — please retry.'];
        }

        if (!empty($result['ok'])) {
            $_SESSION['sponsor_change_flash'] = [
                'type' => 'success',
                'text' => $action === 'approve'
                    ? 'Request approved — sponsor change executed (poori team saath move hui).'
                    : 'Request rejected. Member ko 30 din baad nayi request ka mauka milega.',
            ];
        } else {
            $_SESSION['sponsor_change_flash'] = [
                'type' => 'danger',
                'text' => (string)($result['error'] ?? 'Decision save nahi hua.'),
            ];
        }
        $this->redirectToDesk($action === 'approve' ? 'approved' : 'rejected');
    }

    private function redirectToDesk(string $status): void
    {
        $base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
        header('Location: ' . $base . '/admin/sponsor-change-requests?status=' . urlencode($status));
        exit;
    }
}
