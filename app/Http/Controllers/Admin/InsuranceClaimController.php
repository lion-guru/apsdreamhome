<?php

namespace App\Http\Controllers\Admin;

/**
 * InsuranceClaimController — admin desk for customer insurance claims
 * (Round-3 #1).
 *
 * Review tracking only: the desk records approve/reject and the payout
 * amount communicated by the insurer. This system never pays out.
 */
class InsuranceClaimController extends AdminController
{
    private const STATUSES = ['pending', 'under_review', 'approved', 'rejected', 'closed'];
    private const TRANSITIONS = [
        'pending' => ['pending', 'under_review', 'approved', 'rejected', 'closed'],
        'under_review' => ['under_review', 'approved', 'rejected', 'closed'],
        'approved' => ['approved', 'closed'],
        'rejected' => ['rejected', 'closed'],
        'closed' => ['closed'],
    ];

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND c.tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT c.id, c.claim_type, c.incident_date, c.estimated_loss, c.description,
                        c.status, c.payout_amount, c.admin_notes, c.created_at,
                        p.policy_number, p.sum_insured, pl.plan_name,
                        u.name AS customer_name, u.phone AS customer_phone
                 FROM insurance_claims c
                 LEFT JOIN insurance_policies p ON p.id = c.policy_id
                 LEFT JOIN insurance_plans pl ON pl.id = p.plan_id
                 LEFT JOIN users u ON u.id = c.customer_id
                 WHERE 1 = 1{$tidSql}
                 ORDER BY CASE WHEN c.status = 'pending' THEN 0 WHEN c.status = 'under_review' THEN 1 ELSE 2 END,
                          c.created_at DESC
                 LIMIT 100",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('InsuranceClaimController::index: ' . $e->getMessage());
        }

        return $this->render('admin/insurance_claims/index', [
            'page_title' => 'Insurance Claims',
            'rows' => $rows,
        ]);
    }

    public function update($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, self::STATUSES, true)) {
            $this->setFlash('error', 'Invalid status.');
            $this->redirect('/admin/insurance-claims');
            return;
        }
        $adminNotes = mb_substr(trim((string) ($_POST['admin_notes'] ?? '')), 0, 1000);
        $payoutRaw = trim((string) ($_POST['payout_amount'] ?? ''));
        $payout = null;
        if ($payoutRaw !== '') {
            $payout = (float) $payoutRaw;
            if (!is_finite($payout) || $payout < 0 || $payout > 1000000000) {
                $this->setFlash('error', 'Payout amount must be a valid non-negative amount.');
                $this->redirect('/admin/insurance-claims');
                return;
            }
            $payout = round($payout, 2);
        }

        $tid = (int) $this->tenantId();
        $current = $this->db->fetchOne(
            "SELECT c.status, p.sum_insured FROM insurance_claims c
             LEFT JOIN insurance_policies p ON p.id = c.policy_id
             WHERE c.id = ? AND c.tenant_id = ? LIMIT 1",
            [(int) $id, $tid]
        );
        if (!$current) {
            $this->setFlash('error', 'Claim not found.');
            $this->redirect('/admin/insurance-claims');
            return;
        }
        $fromStatus = (string) ($current['status'] ?? 'pending');
        if (!in_array($status, self::TRANSITIONS[$fromStatus] ?? [], true)) {
            $this->setFlash('error', 'Cannot move a ' . $fromStatus . ' claim to ' . $status . '.');
            $this->redirect('/admin/insurance-claims');
            return;
        }
        if ($status === 'approved' && $payout !== null && !empty($current['sum_insured'])
            && $payout > (float) $current['sum_insured']) {
            $this->setFlash('error', 'Payout cannot exceed the policy sum insured (₹' . number_format((float) $current['sum_insured'], 2) . ').');
            $this->redirect('/admin/insurance-claims');
            return;
        }
        if ($status !== 'approved') {
            $payout = null;
        }

        $reviewerId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0) ?: null;

        $stmt = $this->db->execute(
            "UPDATE insurance_claims SET status = ?, payout_amount = ?, admin_notes = ?,
                    reviewed_by = ?, reviewed_at = NOW()
             WHERE id = ? AND tenant_id = ? AND status = ?",
            [$status, $payout, $adminNotes !== '' ? $adminNotes : null, $reviewerId, (int) $id, $tid, $fromStatus]
        );
        if ($stmt->rowCount() !== 1) {
            $this->setFlash('error', 'Claim changed concurrently — reload and retry.');
            $this->redirect('/admin/insurance-claims');
            return;
        }

        $this->setFlash('success', 'Claim updated.');
        $this->redirect('/admin/insurance-claims');
    }
}
