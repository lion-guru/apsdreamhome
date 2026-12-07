<?php

namespace App\Http\Controllers\Admin;

/**
 * LegalEnquiryController — admin desk for customer legal enquiries (R2-7).
 *
 * Enquiry tracking only: the legal desk responds through its own channels;
 * this desk records status + internal notes. No legal advice is generated
 * by the system.
 */
class LegalEnquiryController extends AdminController
{
    private const STATUSES = ['pending', 'in_review', 'responded', 'closed'];
    private const TRANSITIONS = [
        'pending' => ['in_review', 'responded', 'closed'],
        'in_review' => ['responded', 'closed'],
        'responded' => ['closed'],
        'closed' => [],
    ];

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND le.tenant_id = ?' : '';

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT le.id, le.subject, le.message, le.preferred_date, le.status, le.admin_notes, le.created_at,
                        ls.title AS service_title, u.name AS customer_name, u.phone AS customer_phone
                 FROM legal_enquiries le
                 LEFT JOIN legal_services ls ON ls.id = le.legal_service_id
                 LEFT JOIN users u ON u.id = le.user_id
                 WHERE 1 = 1{$tidSql}
                 ORDER BY CASE WHEN le.status = 'pending' THEN 0 WHEN le.status = 'in_review' THEN 1 ELSE 2 END,
                          le.created_at DESC
                 LIMIT 100",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('LegalEnquiryController::index: ' . $e->getMessage());
        }

        return $this->render('admin/legal_enquiries/index', [
            'page_title' => 'Legal Enquiries',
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
            $this->redirect('/admin/legal-enquiries');
            return;
        }
        $adminNotes = mb_substr(trim((string) ($_POST['admin_notes'] ?? '')), 0, 1000);
        $tid = (int) $this->tenantId();

        $current = $this->db->fetchOne(
            "SELECT status FROM legal_enquiries WHERE id = ? LIMIT 1",
            [(int) $id]
        );
        if (!$current || ($tid > 1 && !$this->db->fetchOne("SELECT id FROM legal_enquiries WHERE id = ? AND tenant_id = ? LIMIT 1", [(int) $id, $tid]))) {
            $this->setFlash('error', 'Enquiry not found.');
            $this->redirect('/admin/legal-enquiries');
            return;
        }
        $fromStatus = (string) ($current['status'] ?? 'pending');
        if (!in_array($status, self::TRANSITIONS[$fromStatus] ?? [], true)) {
            $this->setFlash('error', 'Cannot move a ' . $fromStatus . ' enquiry to ' . $status . '.');
            $this->redirect('/admin/legal-enquiries');
            return;
        }

        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $params = [$status, $adminNotes !== '' ? $adminNotes : null, (int) $id, $fromStatus];
        if ($tid > 1) {
            $params[] = $tid;
        }
        $stmt = $this->db->execute(
            "UPDATE legal_enquiries SET status = ?, admin_notes = ? WHERE id = ? AND status = ?{$tidSql}",
            $params
        );
        if (!$stmt || $stmt->rowCount() !== 1) {
            $this->setFlash('error', 'Enquiry changed concurrently — reload and retry.');
        } else {
            $this->setFlash('success', 'Legal enquiry updated.');
        }
        $this->redirect('/admin/legal-enquiries');
    }
}
