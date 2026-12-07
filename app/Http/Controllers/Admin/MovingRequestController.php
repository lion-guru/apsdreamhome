<?php

namespace App\Http\Controllers\Admin;

/**
 * MovingRequestController — admin desk for moving & packing requests (R2-8).
 *
 * Desk assigns a vendor from the vendors register and tracks status.
 * Quotes/payments stay manual desk conversations; nothing is charged here.
 */
class MovingRequestController extends AdminController
{
    private const STATUSES = ['pending', 'confirmed', 'assigned', 'completed', 'cancelled'];
    private const TRANSITIONS = [
        'pending' => ['confirmed', 'assigned', 'cancelled'],
        'confirmed' => ['assigned', 'cancelled'],
        'assigned' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND mr.tenant_id = ?' : '';
        $vendorTidSql = $tid > 1 ? ' AND tenant_id = ?' : '';

        $rows = [];
        $vendors = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT mr.id, mr.from_city, mr.to_city, mr.move_date, mr.items_summary, mr.budget, mr.notes,
                        mr.status, mr.admin_notes, mr.assigned_vendor_id, mr.created_at,
                        u.name AS customer_name, u.phone AS customer_phone, v.vendor_name AS assigned_vendor_name
                 FROM moving_requests mr
                 LEFT JOIN users u ON u.id = mr.user_id
                 LEFT JOIN vendors v ON v.id = mr.assigned_vendor_id
                 WHERE 1 = 1{$tidSql}
                 ORDER BY CASE WHEN mr.status = 'pending' THEN 0 WHEN mr.status = 'confirmed' THEN 1 WHEN mr.status = 'assigned' THEN 2 ELSE 3 END,
                          mr.move_date ASC, mr.created_at DESC
                 LIMIT 100",
                $tid > 1 ? [$tid] : []
            ) ?: [];
            $vendors = $this->db->fetchAll(
                "SELECT id, vendor_name, vendor_type, city FROM vendors WHERE status = 'active'{$vendorTidSql} ORDER BY vendor_type ASC, vendor_name ASC LIMIT 200",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('MovingRequestController::index: ' . $e->getMessage());
        }

        return $this->render('admin/moving_requests/index', [
            'page_title' => 'Moving Requests',
            'rows' => $rows,
            'vendors' => $vendors,
        ]);
    }

    public function update($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, self::STATUSES, true)) {
            $this->setFlash('error', 'Invalid status.');
            $this->redirect('/admin/moving-requests');
            return;
        }
        $adminNotes = mb_substr(trim((string) ($_POST['admin_notes'] ?? '')), 0, 1000);
        $vendorId = (int) ($_POST['assigned_vendor_id'] ?? 0);
        $tid = (int) $this->tenantId();

        $current = $this->db->fetchOne(
            "SELECT status, assigned_vendor_id FROM moving_requests WHERE id = ? LIMIT 1",
            [(int) $id]
        );
        if (!$current || ($tid > 1 && !$this->db->fetchOne("SELECT id FROM moving_requests WHERE id = ? AND tenant_id = ? LIMIT 1", [(int) $id, $tid]))) {
            $this->setFlash('error', 'Moving request not found.');
            $this->redirect('/admin/moving-requests');
            return;
        }
        $fromStatus = (string) ($current['status'] ?? 'pending');
        if ($status !== $fromStatus && !in_array($status, self::TRANSITIONS[$fromStatus] ?? [], true)) {
            $this->setFlash('error', 'Cannot move a ' . $fromStatus . ' request to ' . $status . '.');
            $this->redirect('/admin/moving-requests');
            return;
        }

        if ($vendorId > 0) {
            $vendor = $this->db->fetchOne(
                "SELECT id FROM vendors WHERE id = ? AND status = 'active'" . ($tid > 1 ? " AND tenant_id = ?" : "") . " LIMIT 1",
                $tid > 1 ? [$vendorId, $tid] : [$vendorId]
            );
            if (!$vendor) {
                $this->setFlash('error', 'Selected vendor is not active for this tenant.');
                $this->redirect('/admin/moving-requests');
                return;
            }
        }
        if ($status === 'assigned' && $vendorId <= 0 && empty($current['assigned_vendor_id'])) {
            $this->setFlash('error', 'Pick a vendor before marking the request assigned.');
            $this->redirect('/admin/moving-requests');
            return;
        }

        $finalVendorId = $vendorId > 0 ? $vendorId : (int) ($current['assigned_vendor_id'] ?? 0);
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $params = [$status, $adminNotes !== '' ? $adminNotes : null, $finalVendorId > 0 ? $finalVendorId : null, (int) $id, $fromStatus];
        if ($tid > 1) {
            $params[] = $tid;
        }
        $stmt = $this->db->execute(
            "UPDATE moving_requests SET status = ?, admin_notes = ?, assigned_vendor_id = ? WHERE id = ? AND status = ?{$tidSql}",
            $params
        );
        if (!$stmt || $stmt->rowCount() !== 1) {
            $this->setFlash('error', 'Request changed concurrently — reload and retry.');
        } else {
            $this->setFlash('success', 'Moving request updated.');
        }
        $this->redirect('/admin/moving-requests');
    }
}
