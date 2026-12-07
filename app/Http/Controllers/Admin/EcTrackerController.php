<?php

namespace App\Http\Controllers\Admin;

/**
 * EcTrackerController — colony RERA/EC document readiness (read-only).
 *
 * Shows per-colony RERA number state (missing/placeholder is flagged,
 * never invented), linked legal document counts, and upcoming/overdue
 * legal deadlines. Data entry itself happens in existing legal modules.
 */
class EcTrackerController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSqlC = $tid > 1 ? " AND c.tenant_id = ?" : "";
        $tidParams = $tid > 1 ? [$tid] : [];

        $colonies = $this->db->fetchAll(
            "SELECT c.id, c.name, c.city, c.state, c.status, c.rera_number,
                    (SELECT COUNT(*) FROM legal_documents ld
                     WHERE ld.entity_type = 'colony' AND ld.entity_id = c.id AND ld.deleted_at IS NULL) AS legal_doc_count
             FROM colonies c
             WHERE c.deleted_at IS NULL{$tidSqlC}
             ORDER BY c.name",
            $tidParams
        ) ?: [];

        foreach ($colonies as &$c) {
            $rera = trim((string) ($c['rera_number'] ?? ''));
            $c['rera_state'] = ($rera === '' || strtoupper($rera) === 'PENDING-VERIFICATION') ? 'missing' : 'present';
        }
        unset($c);

        $tidSqlD = $tid > 1 ? " AND tenant_id = ?" : "";
        $deadlines = $this->db->fetchAll(
            "SELECT title, legal_type, deadline_date, status, assigned_to FROM legal_deadlines
             WHERE 1=1{$tidSqlD} ORDER BY deadline_date ASC LIMIT 20",
            $tid > 1 ? [$tid] : []
        ) ?: [];

        $missingCount = count(array_filter($colonies, static fn($c) => $c['rera_state'] === 'missing'));

        return $this->render('admin/legal/ec_tracker', [
            'page_title' => 'EC & RERA Tracker',
            'colonies' => $colonies,
            'deadlines' => $deadlines,
            'missing_count' => $missingCount,
        ]);
    }
}
