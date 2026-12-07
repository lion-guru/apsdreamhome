<?php

namespace App\Http\Controllers\Admin;

/**
 * DpdpController — admin view of consent/deletion requests (read-only v1).
 *
 * Deletion requests are reviewed and processed manually by the legal/
 * admin team outside this panel; nothing is auto-deleted from here.
 */
class DpdpController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $status = trim((string) ($_GET['status'] ?? ''));

        $where = "1=1";
        $params = [];
        if (in_array($status, ['granted', 'withdrawn', 'pending', 'completed'], true)) {
            $where .= " AND cl.status = ?";
            $params[] = $status;
        }

        $total = (int) ($this->db->fetchOne("SELECT COUNT(*) as c FROM consent_logs cl WHERE {$where}", $params)['c'] ?? 0);
        $rows = $this->db->fetchAll(
            "SELECT cl.id, cl.created_at, cl.user_id, cl.consent_type, cl.status, cl.source, cl.ip_address, cl.note, u.name AS user_name, u.email AS user_email
             FROM consent_logs cl
             LEFT JOIN users u ON u.id = cl.user_id
             WHERE {$where}
             ORDER BY cl.created_at DESC LIMIT 100",
            $params
        ) ?: [];

        return $this->render('admin/dpdp/requests', [
            'page_title' => 'DPDP Requests & Consent Log',
            'rows' => $rows,
            'total' => $total,
            'status_filter' => $status,
        ]);
    }
}
