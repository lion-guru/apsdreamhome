<?php

namespace App\Http\Controllers\Admin;

use App\Services\MLM\CommissionLedgerService;

/**
 * CommissionDisputeController — admin review queue for commission disputes.
 *
 * Status changes and comments are recorded in commission_dispute_timeline
 * (action 'commission:*'). When a dispute is approved, a commission ledger
 * adjustment entry is posted via CommissionLedgerService (positive amount
 * to the claimant). Rejection records the decision only — no money moves.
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
                    d.raised_by, d.ledger_id, d.adjustment_ledger_id, d.created_at, u.name AS raised_by_name
             FROM commission_disputes d
             LEFT JOIN users u ON u.id = d.raised_by
             WHERE {$where}
             ORDER BY d.created_at DESC LIMIT 100",
            $params
        ) ?: [];

        // SLA is display-only (no schema change): an open/under-review dispute
        // older than 7 days is flagged for escalation on the desk.
        $slaDays = 7;
        $breached = 0;
        foreach ($disputes as &$d) {
            $age = max(0, (int) floor((time() - (int) strtotime((string) ($d['created_at'] ?? 'now'))) / 86400));
            $d['age_days'] = $age;
            $d['sla_breached'] = in_array(strtolower((string) ($d['status'] ?? '')), ['open', 'under_review'], true) && $age > $slaDays;
            if ($d['sla_breached']) { $breached++; }
        }
        unset($d);
        $slaSummary = ['breached' => $breached, 'sla_days' => $slaDays];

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
            'sla_summary' => $slaSummary,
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
        $adminId = (int) ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0);

        // Fetch existing dispute record before updating
        $existing = $this->db->fetchOne(
            "SELECT ledger_id, raised_by, amount_claimed, adjustment_ledger_id, status
             FROM commission_disputes WHERE id = ? AND tenant_id = ?",
            [$disputeId, $tid]
        );

        if (!$existing) {
            $this->setFlash('error', 'Dispute not found.');
            $this->redirect('/admin/commission/disputes');
            return;
        }

        $this->db->execute(
            "UPDATE commission_disputes SET status = ?, resolution_note = ? WHERE id = ? AND tenant_id = ?",
            [$status, $note !== '' ? $note : null, $disputeId, $tid]
        );

        // Post ledger adjustment when status changes to approved/rejected
        $adjustmentLedgerId = null;
        $adjustmentAction = null;

        if ($status === 'approved' && empty($existing['adjustment_ledger_id'])) {
            $ledgerSvc = new CommissionLedgerService();
            $claimAmount = (float) ($existing['amount_claimed'] ?? 0);
            if ($claimAmount > 0) {
                $adjustmentLedgerId = $ledgerSvc->writeLedger(
                    beneficiaryId: (int) $existing['raised_by'],
                    sourceId: $adminId,
                    saleAmount: 0.0,
                    pct: 0.0,
                    amount: $claimAmount,
                    type: 'dispute_adjustment',
                    level: 0,
                    bookingId: 0,
                    receiptId: 0,
                    notes: 'Commission dispute approved #' . $disputeId . ': ' . ($note !== '' ? $note : 'no note'),
                    isMissed: false
                );
            }
            $adjustmentAction = 'commission:adjustment_posted';
        } elseif ($status === 'rejected' && !empty($existing['adjustment_ledger_id'])) {
            // Reversal of previously posted adjustment
            $ledgerSvc = new CommissionLedgerService();
            $claimAmount = (float) ($existing['amount_claimed'] ?? 0);
            if ($claimAmount > 0) {
                $adjustmentLedgerId = $ledgerSvc->writeLedger(
                    beneficiaryId: $adminId,
                    sourceId: (int) $existing['raised_by'],
                    saleAmount: 0.0,
                    pct: 0.0,
                    amount: $claimAmount,
                    type: 'dispute_reversal',
                    level: 0,
                    bookingId: 0,
                    receiptId: 0,
                    notes: 'Commission dispute rejected #' . $disputeId . ': reversal of adjustment ' . $existing['adjustment_ledger_id'],
                    isMissed: false
                );
            }
            $adjustmentAction = 'commission:adjustment_reversed';
        }

        // Store adjustment ledger reference
        if ($adjustmentLedgerId !== null) {
            $this->db->execute(
                "UPDATE commission_disputes SET adjustment_ledger_id = ? WHERE id = ? AND tenant_id = ?",
                [$adjustmentLedgerId, $disputeId, $tid]
            );
        }

        $this->db->insert('commission_dispute_timeline', [
            'tenant_id' => $tid,
            'dispute_id' => $disputeId,
            'action' => 'commission:status:' . $status,
            'description' => $note,
            'performed_by' => $adminId,
        ]);

        if ($adjustmentAction !== null) {
            $this->db->insert('commission_dispute_timeline', [
                'tenant_id' => $tid,
                'dispute_id' => $disputeId,
                'action' => $adjustmentAction,
                'description' => 'Ledger adjustment posted: # ' . $adjustmentLedgerId . ' — ' . ($note !== '' ? $note : 'no note'),
                'performed_by' => $adminId,
            ]);
        }

        $msg = 'Dispute status updated to ' . $status;
        if ($adjustmentLedgerId !== null) {
            $msg .= ' — adjustment ledger #' . $adjustmentLedgerId . ' posted.';
        }
        $this->setFlash('success', $msg);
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
