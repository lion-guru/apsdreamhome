<?php

namespace App\Http\Controllers\Admin;

/**
 * DeveloperController — builder/developer register (R2-28 v1, admin-only).
 *
 * Projects already carry a free-text developer_name; this register gives
 * each builder a proper row (contacts + KYC status). No external portal
 * and no document-vault linkage in v1 — projects still reference builders
 * by name (shown with counts so mismatches are visible, never auto-linked).
 */
class DeveloperController extends AdminController
{
    private const KYC_STATUSES = ['pending', 'verified', 'rejected'];
    private const STATUSES = ['active', 'inactive'];

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND d.tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT d.id, d.name, d.contact_person, d.email, d.phone, d.city,
                        d.kyc_status, d.status, d.notes, d.created_at,
                        (SELECT COUNT(*) FROM projects p
                          WHERE TRIM(p.developer_name) = TRIM(d.name)
                            AND p.tenant_id = d.tenant_id) AS project_count
                 FROM developers d
                 WHERE 1 = 1{$tidSql}
                 ORDER BY d.status ASC, d.name ASC
                 LIMIT 200",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('DeveloperController::index: ' . $e->getMessage());
        }

        return $this->render('admin/developers/index', [
            'page_title' => 'Developers',
            'rows' => $rows,
        ]);
    }

    public function store()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 255);
        if ($name === '') {
            $this->setFlash('error', 'Developer name is required.');
            $this->redirect('/admin/developers');
            return;
        }

        $kycStatus = (string) ($_POST['kyc_status'] ?? 'pending');
        if (!in_array($kycStatus, self::KYC_STATUSES, true)) {
            $kycStatus = 'pending';
        }
        $status = (string) ($_POST['status'] ?? 'active');
        if (!in_array($status, self::STATUSES, true)) {
            $status = 'active';
        }

        try {
            $this->db->insert('developers', [
                'tenant_id' => (int) $this->tenantId(),
                'name' => $name,
                'contact_person' => mb_substr(trim((string) ($_POST['contact_person'] ?? '')), 0, 255) ?: null,
                'email' => mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 255) ?: null,
                'phone' => mb_substr(trim((string) ($_POST['phone'] ?? '')), 0, 50) ?: null,
                'city' => mb_substr(trim((string) ($_POST['city'] ?? '')), 0, 100) ?: null,
                'kyc_status' => $kycStatus,
                'status' => $status,
                'notes' => mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000) ?: null,
            ]);
            $this->setFlash('success', 'Developer registered.');
        } catch (\Throwable $e) {
            error_log('DeveloperController::store: ' . $e->getMessage());
            $this->setFlash('error', 'Could not register the developer. Please try again.');
        }
        $this->redirect('/admin/developers');
    }

    public function update($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $tid = (int) $this->tenantId();
        $current = $this->db->fetchOne(
            "SELECT id FROM developers WHERE id = ? AND tenant_id = ? LIMIT 1",
            [(int) $id, $tid]
        );
        if (!$current) {
            $this->setFlash('error', 'Developer not found.');
            $this->redirect('/admin/developers');
            return;
        }

        $kycStatus = (string) ($_POST['kyc_status'] ?? '');
        $status = (string) ($_POST['status'] ?? '');
        $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000);

        $sets = [];
        $params = [];
        if (in_array($kycStatus, self::KYC_STATUSES, true)) {
            $sets[] = 'kyc_status = ?';
            $params[] = $kycStatus;
        }
        if (in_array($status, self::STATUSES, true)) {
            $sets[] = 'status = ?';
            $params[] = $status;
        }
        $sets[] = 'notes = ?';
        $params[] = $notes !== '' ? $notes : null;
        $params[] = (int) $id;
        $params[] = $tid;

        $this->db->execute(
            "UPDATE developers SET " . implode(', ', $sets) . " WHERE id = ? AND tenant_id = ?",
            $params
        );

        $this->setFlash('success', 'Developer updated.');
        $this->redirect('/admin/developers');
    }
}
