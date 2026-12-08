<?php

namespace App\Http\Controllers\Admin;

/**
 * MuhuratController — admin desk for muhurat (auspicious) dates.
 *
 * Admin-entered dates only: the desk types dates from traditional
 * calendars into this register. This system computes no panchang and
 * generates no auspicious dates of its own.
 */
class MuhuratController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND m.tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $statusFilter = (string) ($_GET['status'] ?? '');
        if (!in_array($statusFilter, ['active', 'inactive'], true)) {
            $statusFilter = '';
        }
        $statusSql = '';
        if ($statusFilter === 'active') {
            $statusSql = ' AND m.is_active = 1';
        } elseif ($statusFilter === 'inactive') {
            $statusSql = ' AND m.is_active = 0';
        }

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT m.id, m.muhurat_date, m.label, m.notes, m.is_active,
                        m.created_by, m.created_at, m.updated_at
                 FROM muhurat_dates m
                 WHERE 1 = 1{$tidSql}{$statusSql}
                 ORDER BY m.muhurat_date DESC, m.id DESC
                 LIMIT 100",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('MuhuratController::index: ' . $e->getMessage());
        }

        return $this->render('admin/muhurat/index', [
            'page_title' => 'Muhurat Dates',
            'rows' => $rows,
            'status_filter' => $statusFilter,
        ]);
    }

    public function store()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $date = trim((string) ($_POST['muhurat_date'] ?? ''));
        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            $this->setFlash('error', 'Please enter a valid date (Y-m-d).');
            $this->redirect('/admin/muhurat');
            return;
        }

        $label = mb_substr(trim((string) ($_POST['label'] ?? '')), 0, 150);
        if ($label === '') {
            $this->setFlash('error', 'Label is required.');
            $this->redirect('/admin/muhurat');
            return;
        }

        $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 1000);

        $tid = (int) $this->tenantId();
        if ($tid <= 0) {
            $tid = 1;
        }

        try {
            $this->db->insert('muhurat_dates', [
                'tenant_id' => $tid,
                'muhurat_date' => $date,
                'label' => $label,
                'notes' => $notes !== '' ? $notes : null,
                'is_active' => 1,
                'created_by' => $this->getUserId() > 0 ? $this->getUserId() : null,
            ]);
            $this->setFlash('success', 'Muhurat date added.');
        } catch (\Throwable $e) {
            error_log('MuhuratController::store: ' . $e->getMessage());
            $this->setFlash('error', 'Could not add the muhurat date. Please try again.');
        }
        $this->redirect('/admin/muhurat');
    }

    public function toggle($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $tid = (int) $this->tenantId();
        if ($tid <= 0) {
            $tid = 1;
        }

        $current = $this->db->fetchOne(
            "SELECT is_active FROM muhurat_dates WHERE id = ? AND tenant_id = ? LIMIT 1",
            [(int) $id, $tid]
        );
        if (!$current) {
            $this->setFlash('error', 'Muhurat date not found.');
            $this->redirect('/admin/muhurat');
            return;
        }

        $newActive = ((int) ($current['is_active'] ?? 1)) === 1 ? 0 : 1;
        $this->db->execute(
            "UPDATE muhurat_dates SET is_active = ? WHERE id = ? AND tenant_id = ?",
            [$newActive, (int) $id, $tid]
        );

        $this->setFlash('success', $newActive === 1 ? 'Muhurat date activated.' : 'Muhurat date deactivated.');
        $this->redirect('/admin/muhurat');
    }
}
