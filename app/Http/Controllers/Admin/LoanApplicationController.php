<?php

namespace App\Http\Controllers\Admin;

/**
 * LoanApplicationController — admin desk for loan application tracking (R2-40).
 *
 * Customers submit from /user/loan-application; this desk tracks status.
 * Sanction decisions belong solely to the bank/NBFC — statuses here record
 * desk tracking state only ("approved" = documents forwarded/ready, as
 * noted by the desk; never a sanction promise to the customer).
 */
class LoanApplicationController extends AdminController
{
    private const STATUSES = ['pending', 'under_review', 'approved', 'rejected', 'completed', 'cancelled'];
    private const TRANSITIONS = [
        'pending' => ['pending', 'under_review', 'rejected', 'cancelled'],
        'under_review' => ['under_review', 'approved', 'rejected', 'cancelled'],
        'approved' => ['approved', 'completed', 'cancelled'],
        'rejected' => ['rejected'],
        'completed' => ['completed'],
        'cancelled' => ['cancelled'],
    ];

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND r.tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT r.id, r.loan_amount, r.tenure_years, r.monthly_income, r.bank_preference,
                        r.notes, r.status, r.admin_notes, r.created_at,
                        u.name AS customer_name, u.phone AS customer_phone
                 FROM loan_applications r
                 LEFT JOIN users u ON u.id = r.customer_id
                 WHERE 1 = 1{$tidSql}
                 ORDER BY CASE WHEN r.status = 'pending' THEN 0 WHEN r.status = 'under_review' THEN 1 ELSE 2 END,
                          r.created_at DESC
                 LIMIT 100",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('LoanApplicationController::index: ' . $e->getMessage());
        }

        return $this->render('admin/loan_applications/index', [
            'page_title' => 'Loan Applications',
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
            $this->redirect('/admin/loan-applications');
            return;
        }
        $adminNotes = mb_substr(trim((string) ($_POST['admin_notes'] ?? '')), 0, 1000);
        $tid = (int) $this->tenantId();

        $current = $this->db->fetchOne(
            "SELECT status FROM loan_applications WHERE id = ? AND tenant_id = ? LIMIT 1",
            [(int) $id, $tid]
        );
        if (!$current) {
            $this->setFlash('error', 'Application not found.');
            $this->redirect('/admin/loan-applications');
            return;
        }
        $fromStatus = (string) ($current['status'] ?? 'pending');
        if (!in_array($status, self::TRANSITIONS[$fromStatus] ?? [], true)) {
            $this->setFlash('error', 'Cannot move a ' . $fromStatus . ' application to ' . $status . '.');
            $this->redirect('/admin/loan-applications');
            return;
        }

        $stmt = $this->db->execute(
            "UPDATE loan_applications SET status = ?, admin_notes = ? WHERE id = ? AND tenant_id = ? AND status = ?",
            [$status, $adminNotes !== '' ? $adminNotes : null, (int) $id, $tid, $fromStatus]
        );
        if ($stmt->rowCount() !== 1) {
            $this->setFlash('error', 'Application changed concurrently — reload and retry.');
            $this->redirect('/admin/loan-applications');
            return;
        }

        $this->setFlash('success', 'Loan application updated.');
        $this->redirect('/admin/loan-applications');
    }
}
