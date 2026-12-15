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

    /**
     * Admin-initiated transfer (company reassignment) from the web desk:
     * moves a member directly without waiting for a member request.
     * Same audited execution path as member-request approvals.
     */
    public function adminTransfer()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $adminId = (int)($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0);
        $memberCode = strtoupper(trim((string)($_POST['member_code'] ?? '')));
        $toCode = strtoupper(trim((string)($_POST['sponsor_code'] ?? '')));
        $note = trim((string)($_POST['note'] ?? ''));

        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("SELECT id FROM users WHERE referral_code = ? LIMIT 1");
            $stmt->execute([$memberCode]);
            $memberId = (int)($stmt->fetchColumn() ?: 0);
            $stmt->execute([$toCode]);
            $toId = (int)($stmt->fetchColumn() ?: 0);

            if ($memberId <= 0 || $toId <= 0) {
                $_SESSION['sponsor_change_flash'] = ['type' => 'danger', 'text' => 'Member code ya sponsor code sahi nahi mila — dono codes check karke dobara try karein.'];
                $this->redirectToDesk('pending');
                return;
            }

            $svc = new \App\Services\SponsorChangeService($pdo);
            $result = $svc->adminTransfer($adminId, $memberId, $toId, $note);
        } catch (\Throwable $e) {
            error_log('[SponsorChangeDesk] adminTransfer failed: ' . $e->getMessage());
            $result = ['ok' => false, 'error' => 'Internal error — please retry.'];
        }

        if (!empty($result['ok'])) {
            $_SESSION['sponsor_change_flash'] = [
                'type' => 'success',
                'text' => 'Admin transfer executed — member ka sponsor badal gaya, poori team saath move hui, notifications bhej di gayi.',
            ];
            $this->redirectToDesk('approved');
            return;
        }
        $_SESSION['sponsor_change_flash'] = [
            'type' => 'danger',
            'text' => (string)($result['error'] ?? 'Transfer nahi hua.'),
        ];
        $this->redirectToDesk('pending');
    }

    private function redirectToDesk(string $status): void
    {
        $base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
        header('Location: ' . $base . '/admin/sponsor-change-requests?status=' . urlencode($status));
        exit;
    }
}
