<?php

namespace App\Http\Controllers\Admin;

/**
 * CommissionDisputeController — admin review queue for commission disputes.
 *
 * Status changes and comments are recorded in commission_dispute_timeline
 * (action 'commission:*'). Approving here records the decision only —
 * any ledger adjustment is posted through existing commission flows,
 * never auto-posted from this panel.
 */
class CommissionDisputeController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $status = trim((string) ($_GET['status'] ?? ''));

        $where = "d.tenant_id = ?";
        $params = [$tid];
        if (in_array($status, ['open', 'under_review', 'approved', 'rejected'], true)) {
            $where .= " AND d.status = ?";
            $params[] = $status;
        }

        $disputes = $this->db->fetchAll(
            "SELECT d.id, d.title, d.description, d.amount_claimed, d.status, d.resolution_note,
                    d.raised_by, d.ledger_id, d.created_at, u.name AS raised_by_name
             FROM commission_disputes d
             LEFT JOIN users u ON u.id = d.raised_by
             WHERE {$where}
             ORDER BY d.created_at DESC LIMIT 100",
            $params
        ) ?: [];

        $timeline = [];
        if (!empty($disputes)) {
            $ids = implode(',', array_map(static fn($d) => (int) $d['id'], $disputes));
            $timeline = $this->db->fetchAll(
                "SELECT dispute_id, action, description, performed_by, created_at
                 FROM commission_dispute_timeline
                 WHERE dispute_id IN ({$ids}) AND action LIKE 'commission:%'
                 ORDER BY created_at ASC LIMIT 500"
            ) ?: [];
        }

        return $this->render('admin/commission_disputes/index', [
            'page_title' => 'Commission Disputes',
            'disputes' => $disputes,
            'timeline' => $timeline,
            'status_filter' => $status,
        ]);
    }

    public function updateStatus($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, ['open', 'under_review', 'approved', 'rejected'], true)) {
            $this->setFlash('error', 'Invalid status.');
            $this->redirect('/admin/commission/disputes');
            return;
        }
        $note = mb_substr(trim((string) ($_POST['resolution_note'] ?? '')), 0, 500);
        $disputeId = (int) $id;
        $tid = (int) $this->tenantId();

        $this->db->execute(
            "UPDATE commission_disputes SET status = ?, resolution_note = ? WHERE id = ? AND tenant_id = ?",
            [$status, $note !== '' ? $note : null, $disputeId, $tid]
        );
        $this->db->insert('commission_dispute_timeline', [
            'tenant_id' => $tid,
            'dispute_id' => $disputeId,
            'action' => 'commission:status:' . $status,
            'description' => $note,
            'performed_by' => (int) ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0),
        ]);

        $this->setFlash('success', 'Dispute status updated to ' . $status);
        $this->redirect('/admin/commission/disputes');
    }

    public function addComment($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $comment = trim((string) ($_POST['comment'] ?? ''));
        if ($comment === '') {
            $this->setFlash('error', 'Comment cannot be empty.');
            $this->redirect('/admin/commission/disputes');
            return;
        }
        $this->db->insert('commission_dispute_timeline', [
            'tenant_id' => (int) $this->tenantId(),
            'dispute_id' => (int) $id,
            'action' => 'commission:comment',
            'description' => mb_substr($comment, 0, 2000),
            'performed_by' => (int) ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0),
        ]);
        $this->setFlash('success', 'Comment added.');
        $this->redirect('/admin/commission/disputes');
    }
}
