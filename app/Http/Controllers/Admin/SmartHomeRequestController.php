<?php

namespace App\Http\Controllers\Admin;

/**
 * SmartHomeRequestController — admin desk for smart-home interest requests.
 *
 * Interest tracking only: no price, order, payment or installation booking
 * exists in this system. Desk tracks follow-up status.
 */
class SmartHomeRequestController extends AdminController
{
    private const STATUSES = ['pending', 'contacted', 'closed'];
    private const TRANSITIONS = [
        'pending' => ['pending', 'contacted', 'closed'],
        'contacted' => ['contacted', 'closed'],
        'closed' => ['closed'],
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
                "SELECT r.id, r.device_id, r.device_name, r.preferred_date,
                        r.notes, r.status, r.admin_notes, r.created_at,
                        u.name AS customer_name, u.phone AS customer_phone
                 FROM smart_home_requests r
                 LEFT JOIN users u ON u.id = r.customer_id
                 WHERE 1 = 1{$tidSql}
                 ORDER BY CASE WHEN r.status = 'pending' THEN 0 WHEN r.status = 'contacted' THEN 1 ELSE 2 END,
                          r.created_at DESC
                 LIMIT 100",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('SmartHomeRequestController::index: ' . $e->getMessage());
        }

        return $this->render('admin/smart_home_requests/index', [
            'page_title' => 'Smart Home Requests',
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
            $this->redirect('/admin/smart-home-requests');
            return;
        }
        $adminNotes = mb_substr(trim((string) ($_POST['admin_notes'] ?? '')), 0, 1000);
        $tid = (int) $this->tenantId();

        $current = $this->db->fetchOne(
            "SELECT status FROM smart_home_requests WHERE id = ? AND tenant_id = ? LIMIT 1",
            [(int) $id, $tid]
        );
        if (!$current) {
            $this->setFlash('error', 'Request not found.');
            $this->redirect('/admin/smart-home-requests');
            return;
        }
        $fromStatus = (string) ($current['status'] ?? 'pending');
        if (!in_array($status, self::TRANSITIONS[$fromStatus] ?? [], true)) {
            $this->setFlash('error', 'Cannot move a ' . $fromStatus . ' request to ' . $status . '.');
            $this->redirect('/admin/smart-home-requests');
            return;
        }

        $stmt = $this->db->execute(
            "UPDATE smart_home_requests SET status = ?, admin_notes = ? WHERE id = ? AND tenant_id = ? AND status = ?",
            [$status, $adminNotes !== '' ? $adminNotes : null, (int) $id, $tid, $fromStatus]
        );
        if ($stmt->rowCount() !== 1) {
            $this->setFlash('error', 'Request changed concurrently — reload and retry.');
            $this->redirect('/admin/smart-home-requests');
            return;
        }

        $this->setFlash('success', 'Smart home request updated.');
        $this->redirect('/admin/smart-home-requests');
    }
}
