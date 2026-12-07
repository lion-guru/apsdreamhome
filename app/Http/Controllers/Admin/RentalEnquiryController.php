<?php

namespace App\Http\Controllers\Admin;

/**
 * RentalEnquiryController — admin desk for rental enquiries (R2-41 v1).
 *
 * Enquiry tracking only: no leases, agreements or rent collection exist in
 * this system (those stay legal-gated). Desk tracks follow-up status.
 */
class RentalEnquiryController extends AdminController
{
    private const STATUSES = ['pending', 'under_review', 'matched', 'closed', 'cancelled'];
    private const TRANSITIONS = [
        'pending' => ['pending', 'under_review', 'closed', 'cancelled'],
        'under_review' => ['under_review', 'matched', 'closed', 'cancelled'],
        'matched' => ['matched', 'closed', 'cancelled'],
        'closed' => ['closed'],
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
                "SELECT r.id, r.city, r.property_type, r.budget_monthly, r.preferred_from,
                        r.notes, r.status, r.admin_notes, r.created_at,
                        u.name AS customer_name, u.phone AS customer_phone
                 FROM rental_enquiries r
                 LEFT JOIN users u ON u.id = r.customer_id
                 WHERE 1 = 1{$tidSql}
                 ORDER BY CASE WHEN r.status = 'pending' THEN 0 WHEN r.status = 'under_review' THEN 1 ELSE 2 END,
                          r.preferred_from ASC, r.created_at DESC
                 LIMIT 100",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('RentalEnquiryController::index: ' . $e->getMessage());
        }

        return $this->render('admin/rental_enquiries/index', [
            'page_title' => 'Rental Enquiries',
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
            $this->redirect('/admin/rental-enquiries');
            return;
        }
        $adminNotes = mb_substr(trim((string) ($_POST['admin_notes'] ?? '')), 0, 1000);
        $tid = (int) $this->tenantId();

        $current = $this->db->fetchOne(
            "SELECT status FROM rental_enquiries WHERE id = ? AND tenant_id = ? LIMIT 1",
            [(int) $id, $tid]
        );
        if (!$current) {
            $this->setFlash('error', 'Enquiry not found.');
            $this->redirect('/admin/rental-enquiries');
            return;
        }
        $fromStatus = (string) ($current['status'] ?? 'pending');
        if (!in_array($status, self::TRANSITIONS[$fromStatus] ?? [], true)) {
            $this->setFlash('error', 'Cannot move a ' . $fromStatus . ' enquiry to ' . $status . '.');
            $this->redirect('/admin/rental-enquiries');
            return;
        }

        $stmt = $this->db->execute(
            "UPDATE rental_enquiries SET status = ?, admin_notes = ? WHERE id = ? AND tenant_id = ? AND status = ?",
            [$status, $adminNotes !== '' ? $adminNotes : null, (int) $id, $tid, $fromStatus]
        );
        if ($stmt->rowCount() !== 1) {
            $this->setFlash('error', 'Enquiry changed concurrently — reload and retry.');
            $this->redirect('/admin/rental-enquiries');
            return;
        }

        $this->setFlash('success', 'Rental enquiry updated.');
        $this->redirect('/admin/rental-enquiries');
    }
}
