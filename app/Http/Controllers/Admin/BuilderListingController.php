<?php

namespace App\Http\Controllers\Admin;

/**
 * BuilderListingController — admin review desk for builder-submitted
 * project listings (Builder Portal Phase-2 v1).
 *
 * Pending first. Approve/reject use a CAS claim (WHERE status='pending',
 * rowCount must be 1 — RentalEnquiry pattern) so a double-click cannot
 * create two project rows. Approving creates a minimal row in `projects`
 * from whatever fields the builder supplied and records project_id back
 * on the listing; the desk completes the rest of the project profile
 * (plots, pricing, media) in the normal project screens.
 */
class BuilderListingController extends AdminController
{
    /** projects.project_type enum (verified against live SHOW COLUMNS). */
    private const PROJECT_TYPES = ['residential', 'commercial', 'industrial', 'mixed'];

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND l.tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT l.id, l.project_name, l.city, l.project_type, l.total_plots,
                        l.description, l.rera_number, l.status, l.admin_notes,
                        l.project_id, l.reviewed_at, l.created_at,
                        l.developer_id, l.account_id,
                        d.name AS firm_name, d.phone AS firm_phone,
                        a.firm_name AS account_firm_name
                 FROM builder_project_listings l
                 LEFT JOIN developers d ON d.id = l.developer_id
                 LEFT JOIN builder_accounts a ON a.id = l.account_id
                 WHERE 1 = 1{$tidSql}
                 ORDER BY CASE WHEN l.status = 'pending' THEN 0 ELSE 1 END, l.created_at DESC
                 LIMIT 100",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('BuilderListingController::index: ' . $e->getMessage());
        }

        return $this->render('admin/builder_listings/index', [
            'page_title' => 'Builder Project Listings',
            'rows' => $rows,
        ]);
    }

    public function approve($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $adminNotes = mb_substr(trim((string) ($_POST['admin_notes'] ?? '')), 0, 1000);
        $tid = (int) $this->tenantId();
        $listing = $this->db->fetchOne(
            "SELECT l.*, d.name AS firm_name, d.phone AS firm_phone, a.firm_name AS account_firm_name
             FROM builder_project_listings l
             LEFT JOIN developers d ON d.id = l.developer_id
             LEFT JOIN builder_accounts a ON a.id = l.account_id
             WHERE l.id = ? AND l.tenant_id = ? LIMIT 1",
            [(int) $id, $tid]
        );
        if (!$listing) {
            $this->setFlash('error', 'Listing not found.');
            $this->redirect('/admin/builder-listings');
            return;
        }
        if ((string) ($listing['status'] ?? '') !== 'pending') {
            $this->setFlash('error', 'This listing is already ' . $listing['status'] . '.');
            $this->redirect('/admin/builder-listings');
            return;
        }

        $reviewerId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0) ?: null;

        // Claim the listing first (CAS) so double-approve cannot create
        // two project rows; only the winner inserts.
        $stmt = $this->db->execute(
            "UPDATE builder_project_listings SET status = 'approved', admin_notes = ?, reviewed_by = ?, reviewed_at = NOW()
             WHERE id = ? AND tenant_id = ? AND status = 'pending'",
            [$adminNotes !== '' ? $adminNotes : null, $reviewerId, (int) $id, $tid]
        );
        if ($stmt->rowCount() !== 1) {
            $this->setFlash('error', 'Listing changed concurrently — reload and retry.');
            $this->redirect('/admin/builder-listings');
            return;
        }

        try {
            $projectType = strtolower(trim((string) ($listing['project_type'] ?? '')));
            if (!in_array($projectType, self::PROJECT_TYPES, true)) {
                $projectType = 'residential';
            }
            $firmSnapshot = trim((string) ($listing['account_firm_name'] ?? ''));
            if ($firmSnapshot === '') {
                $firmSnapshot = trim((string) ($listing['firm_name'] ?? ''));
            }

            // Minimal project row: only non-empty fields are set, the rest
            // keep their nullable/default values in `projects`.
            $project = [
                'tenant_id' => (int) ($listing['tenant_id'] ?? $tid),
                'name' => mb_substr((string) $listing['project_name'], 0, 200),
                'project_type' => $projectType,
            ];
            if (trim((string) ($listing['city'] ?? '')) !== '') {
                $project['address'] = mb_substr(trim((string) $listing['city']), 0, 2000);
            }
            if ($firmSnapshot !== '') {
                $project['developer_name'] = mb_substr($firmSnapshot, 0, 150);
            }
            $developerPhone = preg_replace('/\D+/', '', (string) ($listing['firm_phone'] ?? '')) ?? '';
            if ($developerPhone !== '') {
                $project['developer_phone'] = mb_substr($developerPhone, 0, 20);
            }
            if ($listing['total_plots'] !== null && $listing['total_plots'] !== '') {
                $project['total_plots'] = (int) $listing['total_plots'];
            }
            if (trim((string) ($listing['description'] ?? '')) !== '') {
                $project['description'] = (string) $listing['description'];
            }
            if (trim((string) ($listing['rera_number'] ?? '')) !== '') {
                $project['rera_number'] = mb_substr(trim((string) $listing['rera_number']), 0, 100);
            }

            $projectId = (int) $this->db->insert('projects', $project);
            if ($projectId > 0) {
                $this->db->execute(
                    "UPDATE builder_project_listings SET project_id = ? WHERE id = ? AND tenant_id = ?",
                    [$projectId, (int) $id, $tid]
                );
            }
            $this->setFlash('success', 'Listing approved — project created' . ($projectId > 0 ? ' (#' . $projectId . ')' : '') . '. Complete plots, pricing and photos from the project screens.');
        } catch (\Throwable $e) {
            error_log('BuilderListingController::approve insert: ' . $e->getMessage());
            $this->setFlash('error', 'Listing approved, but creating the project row failed — see error log and create it manually.');
        }
        $this->redirect('/admin/builder-listings');
    }

    public function reject($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $adminNotes = mb_substr(trim((string) ($_POST['admin_notes'] ?? '')), 0, 1000);
        $tid = (int) $this->tenantId();
        $reviewerId = (int) ($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0) ?: null;

        $stmt = $this->db->execute(
            "UPDATE builder_project_listings SET status = 'rejected', admin_notes = ?, reviewed_by = ?, reviewed_at = NOW()
             WHERE id = ? AND tenant_id = ? AND status = 'pending'",
            [$adminNotes !== '' ? $adminNotes : null, $reviewerId, (int) $id, $tid]
        );
        if ($stmt->rowCount() !== 1) {
            $this->setFlash('error', 'Listing not found or already decided — reload and retry.');
            $this->redirect('/admin/builder-listings');
            return;
        }

        $this->setFlash('success', 'Listing rejected.');
        $this->redirect('/admin/builder-listings');
    }
}
