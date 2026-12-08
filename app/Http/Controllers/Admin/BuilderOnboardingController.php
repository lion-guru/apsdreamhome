<?php

namespace App\Http\Controllers\Admin;

/**
 * BuilderOnboardingController — review desk for public builder
 * applications (Round-3 #2 v1).
 *
 * Approve creates the row in the existing developers register
 * (kyc_status pending — the desk verifies PAN/GST/RERA documents
 * separately); reject records the reason. CAS on status so a double
 * click cannot create two register rows.
 */
class BuilderOnboardingController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND b.tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT b.id, b.firm_name, b.contact_person, b.email, b.phone, b.city,
                        b.pan_number, b.gst_number, b.rera_number, b.notes,
                        b.status, b.developer_id, b.review_notes, b.reviewed_at, b.created_at
                 FROM builder_applications b
                 WHERE 1 = 1{$tidSql}
                 ORDER BY CASE WHEN b.status = 'pending' THEN 0 ELSE 1 END, b.created_at DESC
                 LIMIT 100",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('BuilderOnboardingController::index: ' . $e->getMessage());
        }

        return $this->render('admin/builder_onboarding/index', [
            'page_title' => 'Builder Onboarding',
            'rows' => $rows,
        ]);
    }

    public function approve($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $reviewNotes = mb_substr(trim((string) ($_POST['review_notes'] ?? '')), 0, 1000);
        $tid = (int) $this->tenantId();
        $app = $this->db->fetchOne(
            "SELECT * FROM builder_applications WHERE id = ? AND tenant_id = ? LIMIT 1",
            [(int) $id, $tid]
        );
        if (!$app) {
            $this->setFlash('error', 'Application not found.');
            $this->redirect('/admin/builder-onboarding');
            return;
        }
        if ((string) ($app['status'] ?? '') !== 'pending') {
            $this->setFlash('error', 'This application is already ' . $app['status'] . '.');
            $this->redirect('/admin/builder-onboarding');
            return;
        }

        $reviewerId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0) ?: null;

        // Claim the application first (CAS) so double-approve cannot
        // create two register rows; only the winner inserts.
        $stmt = $this->db->execute(
            "UPDATE builder_applications SET status = 'approved', review_notes = ?, reviewed_by = ?, reviewed_at = NOW()
             WHERE id = ? AND tenant_id = ? AND status = 'pending'",
            [$reviewNotes !== '' ? $reviewNotes : null, $reviewerId, (int) $id, $tid]
        );
        if ($stmt->rowCount() !== 1) {
            $this->setFlash('error', 'Application changed concurrently — reload and retry.');
            $this->redirect('/admin/builder-onboarding');
            return;
        }

        try {
            $developerId = (int) $this->db->insert('developers', [
                'tenant_id' => $tid,
                'name' => mb_substr((string) $app['firm_name'], 0, 255),
                'contact_person' => $app['contact_person'] ?: null,
                'email' => $app['email'] ?: null,
                'phone' => $app['phone'] ?: null,
                'city' => $app['city'] ?: null,
                'kyc_status' => 'pending',
                'status' => 'active',
                'notes' => $reviewNotes !== '' ? $reviewNotes : null,
            ]);
            if ($developerId > 0) {
                $this->db->execute(
                    "UPDATE builder_applications SET developer_id = ? WHERE id = ? AND tenant_id = ?",
                    [$developerId, (int) $id, $tid]
                );
            }
            $this->setFlash('success', 'Approved — firm added to the Developers register (KYC pending verification).');
        } catch (\Throwable $e) {
            error_log('BuilderOnboardingController::approve insert: ' . $e->getMessage());
            $this->setFlash('error', 'Application approved, but creating the register row failed — add it manually from Developers (see error log).');
        }
        $this->redirect('/admin/builder-onboarding');
    }

    public function reject($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $reviewNotes = mb_substr(trim((string) ($_POST['review_notes'] ?? '')), 0, 1000);
        $tid = (int) $this->tenantId();
        $reviewerId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0) ?: null;

        $stmt = $this->db->execute(
            "UPDATE builder_applications SET status = 'rejected', review_notes = ?, reviewed_by = ?, reviewed_at = NOW()
             WHERE id = ? AND tenant_id = ? AND status = 'pending'",
            [$reviewNotes !== '' ? $reviewNotes : null, $reviewerId, (int) $id, $tid]
        );
        if ($stmt->rowCount() !== 1) {
            $this->setFlash('error', 'Application not found or already decided — reload and retry.');
            $this->redirect('/admin/builder-onboarding');
            return;
        }

        $this->setFlash('success', 'Application rejected.');
        $this->redirect('/admin/builder-onboarding');
    }
}
