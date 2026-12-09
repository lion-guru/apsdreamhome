<?php

namespace App\Http\Controllers\Admin;

/**
 * FranchiseController — admin desk for franchises + public applications.
 * Franchise v1 (2026-12-09, owner-approved Option A scoped partner portal):
 * admin-create (franchise + owner seat in one step) and public apply ->
 * desk approval (creates the franchise row; owner seat added afterwards
 * from the Franchises page). Franchise owners land on /franchise/dashboard
 * scoped to their own team (users.franchise_id).
 */
class FranchiseController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];
        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT * FROM franchises WHERE 1 = 1{$tidSql} ORDER BY name ASC LIMIT 200",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('FranchiseController::index: ' . $e->getMessage());
        }
        $memberCounts = [];
        try {
            $counts = $this->db->fetchAll(
                "SELECT franchise_id, COUNT(*) AS c FROM users WHERE franchise_id IS NOT NULL{$tidSql} GROUP BY franchise_id",
                $tidParams
            ) ?: [];
            foreach ($counts as $c) {
                $memberCounts[(int) $c['franchise_id']] = (int) $c['c'];
            }
        } catch (\Throwable $e) {
            error_log('FranchiseController::index counts: ' . $e->getMessage());
        }
        return $this->render('admin/franchises/index', [
            'page_title' => 'Franchises',
            'rows' => $rows,
            'memberCounts' => $memberCounts,
        ]);
    }

    public function store()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $tid = (int) $this->tenantId();

        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 255);
        $city = mb_substr(trim((string) ($_POST['city'] ?? '')), 0, 100);
        $territory = mb_substr(trim((string) ($_POST['territory'] ?? '')), 0, 255);
        $terms = mb_substr(trim((string) ($_POST['commission_terms'] ?? '')), 0, 2000);
        $ownerName = mb_substr(trim((string) ($_POST['owner_name'] ?? '')), 0, 255);
        $ownerEmail = mb_substr(trim((string) ($_POST['owner_email'] ?? '')), 0, 190);
        $ownerPhone = preg_replace('/\D+/', '', trim((string) ($_POST['owner_phone'] ?? ''))) ?? '';
        $ownerPassword = (string) ($_POST['owner_password'] ?? '');

        if ($name === '' || $ownerName === '' || $ownerEmail === '') {
            $this->setFlash('error', 'Franchise name, owner name and owner email are required.');
            $this->redirect('/admin/franchises');
            return;
        }
        if (filter_var($ownerEmail, FILTER_VALIDATE_EMAIL) === false) {
            $this->setFlash('error', 'Owner email is not valid.');
            $this->redirect('/admin/franchises');
            return;
        }
        if ($ownerPhone !== '' && (strlen($ownerPhone) < 10 || strlen($ownerPhone) > 15)) {
            $this->setFlash('error', 'Owner phone must be 10-15 digits (or blank).');
            $this->redirect('/admin/franchises');
            return;
        }
        if ($ownerPassword === '') {
            $ownerPassword = 'Aps@2026'; // dev default mirrors admin user-create; set a real password in production
        } elseif (strlen($ownerPassword) < 8) {
            $this->setFlash('error', 'Owner password must be at least 8 characters.');
            $this->redirect('/admin/franchises');
            return;
        }
        $existing = $this->db->fetchOne("SELECT id FROM users WHERE email = ? LIMIT 1", [$ownerEmail]);
        if ($existing) {
            $this->setFlash('error', 'A user with this owner email already exists - link them from the franchise row instead of duplicating.');
            $this->redirect('/admin/franchises');
            return;
        }

        try {
            $franchiseId = (int) $this->db->insert('franchises', [
                'tenant_id' => $tid,
                'name' => $name,
                'city' => $city !== '' ? $city : null,
                'territory' => $territory !== '' ? $territory : null,
                'owner_user_id' => null,
                'commission_terms' => $terms !== '' ? $terms : null,
                'status' => 'active',
            ]);
            $ownerId = (int) $this->db->insert('users', [
                'tenant_id' => $tid,
                'franchise_id' => $franchiseId,
                'name' => $ownerName,
                'email' => $ownerEmail,
                'phone' => $ownerPhone !== '' ? $ownerPhone : null,
                'password' => password_hash($ownerPassword, PASSWORD_DEFAULT),
                'role' => 'franchise_owner',
                'status' => 'active',
                'registration_status' => 'approved',
                'email_verified_at' => date('Y-m-d H:i:s'),
            ]);
            $this->db->execute("UPDATE franchises SET owner_user_id = ? WHERE id = ? AND tenant_id = ?", [$ownerId, $franchiseId, $tid]);
            $this->setFlash('success', 'Franchise created with owner seat ' . $ownerEmail . ' (role franchise_owner). Share the login details securely.');
        } catch (\Throwable $e) {
            error_log('FranchiseController::store: ' . $e->getMessage());
            $this->setFlash('error', 'Could not create franchise - see error log.');
        }
        $this->redirect('/admin/franchises');
    }

    public function addOwner($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $tid = (int) $this->tenantId();
        $franchiseId = (int) $id;
        $franchise = $this->db->fetchOne("SELECT id, owner_user_id FROM franchises WHERE id = ? AND tenant_id = ? LIMIT 1", [$franchiseId, $tid]);
        if (!$franchise) {
            $this->setFlash('error', 'Franchise not found.');
            $this->redirect('/admin/franchises');
            return;
        }
        if (!empty($franchise['owner_user_id'])) {
            $this->setFlash('error', 'This franchise already has an owner seat.');
            $this->redirect('/admin/franchises');
            return;
        }
        $ownerName = mb_substr(trim((string) ($_POST['owner_name'] ?? '')), 0, 255);
        $ownerEmail = mb_substr(trim((string) ($_POST['owner_email'] ?? '')), 0, 190);
        $ownerPhone = preg_replace('/\D+/', '', trim((string) ($_POST['owner_phone'] ?? ''))) ?? '';
        $ownerPassword = (string) ($_POST['owner_password'] ?? '');
        if ($ownerName === '' || $ownerEmail === '' || filter_var($ownerEmail, FILTER_VALIDATE_EMAIL) === false) {
            $this->setFlash('error', 'Owner name and a valid owner email are required.');
            $this->redirect('/admin/franchises');
            return;
        }
        if ($ownerPassword === '') {
            $ownerPassword = 'Aps@2026';
        } elseif (strlen($ownerPassword) < 8) {
            $this->setFlash('error', 'Owner password must be at least 8 characters.');
            $this->redirect('/admin/franchises');
            return;
        }
        $existing = $this->db->fetchOne("SELECT id FROM users WHERE email = ? LIMIT 1", [$ownerEmail]);
        if ($existing) {
            $this->setFlash('error', 'A user with this email already exists.');
            $this->redirect('/admin/franchises');
            return;
        }
        try {
            $ownerId = (int) $this->db->insert('users', [
                'tenant_id' => $tid,
                'franchise_id' => $franchiseId,
                'name' => $ownerName,
                'email' => $ownerEmail,
                'phone' => $ownerPhone !== '' ? $ownerPhone : null,
                'password' => password_hash($ownerPassword, PASSWORD_DEFAULT),
                'role' => 'franchise_owner',
                'status' => 'active',
                'registration_status' => 'approved',
                'email_verified_at' => date('Y-m-d H:i:s'),
            ]);
            $this->db->execute("UPDATE franchises SET owner_user_id = ? WHERE id = ? AND tenant_id = ?", [$ownerId, $franchiseId, $tid]);
            $this->setFlash('success', 'Owner seat created for this franchise (' . $ownerEmail . ').');
        } catch (\Throwable $e) {
            error_log('FranchiseController::addOwner: ' . $e->getMessage());
            $this->setFlash('error', 'Could not create owner seat - see error log.');
        }
        $this->redirect('/admin/franchises');
    }

    public function toggle($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $tid = (int) $this->tenantId();
        $row = $this->db->fetchOne("SELECT id, status FROM franchises WHERE id = ? AND tenant_id = ? LIMIT 1", [(int) $id, $tid]);
        if (!$row) {
            $this->setFlash('error', 'Franchise not found.');
            $this->redirect('/admin/franchises');
            return;
        }
        $next = ($row['status'] ?? 'active') === 'active' ? 'inactive' : 'active';
        $this->db->execute("UPDATE franchises SET status = ? WHERE id = ? AND tenant_id = ?", [$next, (int) $id, $tid]);
        $this->setFlash('success', 'Franchise ' . $next . '.');
        $this->redirect('/admin/franchises');
    }

    public function applications()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND b.tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];
        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT b.* FROM franchise_applications b WHERE 1 = 1{$tidSql}
                 ORDER BY CASE WHEN b.status = 'pending' THEN 0 ELSE 1 END, b.created_at DESC LIMIT 100",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('FranchiseController::applications: ' . $e->getMessage());
        }
        return $this->render('admin/franchise_applications/index', [
            'page_title' => 'Franchise Applications',
            'rows' => $rows,
        ]);
    }

    public function approveApplication($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $tid = (int) $this->tenantId();
        $reviewNotes = mb_substr(trim((string) ($_POST['review_notes'] ?? '')), 0, 1000);
        $app = $this->db->fetchOne("SELECT * FROM franchise_applications WHERE id = ? AND tenant_id = ? LIMIT 1", [(int) $id, $tid]);
        if (!$app) {
            $this->setFlash('error', 'Application not found.');
            $this->redirect('/admin/franchise-applications');
            return;
        }
        if ((string) ($app['status'] ?? '') !== 'pending') {
            $this->setFlash('error', 'This application is already ' . $app['status'] . '.');
            $this->redirect('/admin/franchise-applications');
            return;
        }
        $reviewerId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0) ?: null;
        $stmt = $this->db->execute(
            "UPDATE franchise_applications SET status = 'approved', review_notes = ?, reviewed_by = ?, reviewed_at = NOW()
             WHERE id = ? AND tenant_id = ? AND status = 'pending'",
            [$reviewNotes !== '' ? $reviewNotes : null, $reviewerId, (int) $id, $tid]
        );
        if ($stmt->rowCount() !== 1) {
            $this->setFlash('error', 'Application changed concurrently — reload and retry.');
            $this->redirect('/admin/franchise-applications');
            return;
        }
        try {
            $franchiseId = (int) $this->db->insert('franchises', [
                'tenant_id' => $tid,
                'name' => (string) $app['firm_name'],
                'city' => $app['city'] ?: null,
                'territory' => null,
                'owner_user_id' => null,
                'commission_terms' => null,
                'status' => 'active',
            ]);
            $this->db->execute("UPDATE franchise_applications SET franchise_id = ? WHERE id = ? AND tenant_id = ?", [$franchiseId, (int) $id, $tid]);
            $this->setFlash('success', 'Approved — franchise created. Add the owner seat from the Franchises page.');
        } catch (\Throwable $e) {
            error_log('FranchiseController::approveApplication: ' . $e->getMessage());
            $this->setFlash('error', 'Application approved, but creating the franchise row failed — see error log.');
        }
        $this->redirect('/admin/franchise-applications');
    }

    public function rejectApplication($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();
        $tid = (int) $this->tenantId();
        $reviewNotes = mb_substr(trim((string) ($_POST['review_notes'] ?? '')), 0, 1000);
        $stmt = $this->db->execute(
            "UPDATE franchise_applications SET status = 'rejected', review_notes = ?, reviewed_by = ?, reviewed_at = NOW()
             WHERE id = ? AND tenant_id = ? AND status = 'pending'",
            [$reviewNotes !== '' ? $reviewNotes : null, (int) ($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0) ?: null, (int) $id, $tid]
        );
        if ($stmt->rowCount() !== 1) {
            $this->setFlash('error', 'Application not found or already decided — reload and retry.');
            $this->redirect('/admin/franchise-applications');
            return;
        }
        $this->setFlash('success', 'Application rejected.');
        $this->redirect('/admin/franchise-applications');
    }
}
