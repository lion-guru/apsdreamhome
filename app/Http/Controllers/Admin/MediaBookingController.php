<?php

namespace App\Http\Controllers\Admin;

/**
 * MediaBookingController — admin desk for photography/videography requests.
 *
 * Customers raise requests from /user/media-booking; this desk confirms,
 * assigns a vendor/crew and tracks completion. No payment is taken here.
 */
class MediaBookingController extends AdminController
{
    private const STATUSES = ['pending', 'confirmed', 'completed', 'cancelled'];

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND r.tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT r.id, r.service_type, r.preferred_date, r.location_text, r.notes,
                        r.status, r.assigned_vendor_id, r.admin_notes, r.created_at,
                        u.name AS customer_name,
                        v.vendor_name AS assigned_vendor_name
                 FROM media_service_requests r
                 LEFT JOIN users u ON u.id = r.customer_id
                 LEFT JOIN vendors v ON v.id = r.assigned_vendor_id
                 WHERE 1 = 1{$tidSql}
                 ORDER BY CASE WHEN r.status = 'pending' THEN 0 WHEN r.status = 'confirmed' THEN 1 ELSE 2 END,
                          r.preferred_date ASC, r.created_at DESC
                 LIMIT 100",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('MediaBookingController::index: ' . $e->getMessage());
        }

        $vendors = [];
        try {
            $vTidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $vendors = $this->db->fetchAll(
                "SELECT id, vendor_name, vendor_type, city FROM vendors
                 WHERE status = 'active'{$vTidSql} ORDER BY vendor_name ASC LIMIT 200",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('MediaBookingController::vendors: ' . $e->getMessage());
        }

        return $this->render('admin/media_bookings/index', [
            'page_title' => 'Media Booking Requests',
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
            $this->redirect('/admin/media-bookings');
            return;
        }

        $vendorId = (int) ($_POST['assigned_vendor_id'] ?? 0);
        $adminNotes = mb_substr(trim((string) ($_POST['admin_notes'] ?? '')), 0, 1000);
        $tid = (int) $this->tenantId();

        $current = $this->db->fetchOne(
            "SELECT status FROM media_service_requests WHERE id = ? AND tenant_id = ? LIMIT 1",
            [(int) $id, $tid]
        );
        if (!$current) {
            $this->setFlash('error', 'Request not found.');
            $this->redirect('/admin/media-bookings');
            return;
        }

        // Transition guard: no backwards jumps (completed/cancelled are terminal).
        $allowedTransitions = [
            'pending' => ['pending', 'confirmed', 'cancelled'],
            'confirmed' => ['confirmed', 'completed', 'cancelled'],
            'completed' => ['completed'],
            'cancelled' => ['cancelled'],
        ];
        $fromStatus = (string) ($current['status'] ?? 'pending');
        if (!in_array($status, $allowedTransitions[$fromStatus] ?? [], true)) {
            $this->setFlash('error', 'Cannot move a ' . $fromStatus . ' request to ' . $status . '.');
            $this->redirect('/admin/media-bookings');
            return;
        }

        if ($vendorId > 0) {
            $vendorSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $vendorParams = [$vendorId];
            if ($tid > 1) {
                $vendorParams[] = $tid;
            }
            $vendor = $this->db->fetchOne(
                "SELECT id FROM vendors WHERE id = ? AND status = 'active'{$vendorSql} LIMIT 1",
                $vendorParams
            );
            if (!$vendor) {
                $this->setFlash('error', 'Selected vendor is not active in this tenant.');
                $this->redirect('/admin/media-bookings');
                return;
            }
        }

        $this->db->execute(
            "UPDATE media_service_requests
             SET status = ?, assigned_vendor_id = ?, admin_notes = ?
             WHERE id = ? AND tenant_id = ?",
            [
                $status,
                $vendorId > 0 ? $vendorId : null,
                $adminNotes !== '' ? $adminNotes : null,
                (int) $id,
                $tid,
            ]
        );

        $this->setFlash('success', 'Media booking request updated.');
        $this->redirect('/admin/media-bookings');
    }
}
