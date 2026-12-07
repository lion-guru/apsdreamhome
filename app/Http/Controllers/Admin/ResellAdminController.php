<?php

namespace App\Http\Controllers\Admin;

/**
 * ResellAdminController — resale listing moderation (read-only list + approve/reject).
 */
class ResellAdminController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $status = trim((string) ($_GET['status'] ?? ''));

        $where = "r.tenant_id = ?";
        $params = [$tid];
        if (in_array($status, ['pending', 'active', 'sold', 'inactive'], true)) {
            $where .= " AND r.status = ?";
            $params[] = $status;
        }

        $listings = $this->db->fetchAll(
            "SELECT r.id, r.title, r.location, r.area_sqft, r.asking_price, r.original_price,
                    r.status, r.created_at, u.name AS seller_name
             FROM resell_properties r
             LEFT JOIN users u ON u.id = r.user_id
             WHERE {$where}
             ORDER BY r.created_at DESC LIMIT 100",
            $params
        ) ?: [];

        return $this->render('admin/resell/index', [
            'page_title' => 'Resale Listings',
            'listings' => $listings,
            'status_filter' => $status,
        ]);
    }

    public function approve($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $this->db->execute(
            "UPDATE resell_properties SET status = 'active', approved_at = NOW() WHERE id = ? AND tenant_id = ?",
            [(int) $id, (int) $this->tenantId()]
        );
        $this->setFlash('success', 'Listing approved and published.');
        $this->redirect('/admin/resell');
    }

    public function reject($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $this->db->execute(
            "UPDATE resell_properties SET status = 'inactive', approved_at = NULL WHERE id = ? AND tenant_id = ?",
            [(int) $id, (int) $this->tenantId()]
        );
        $this->setFlash('success', 'Listing rejected (set inactive).');
        $this->redirect('/admin/resell');
    }
}
