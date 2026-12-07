<?php

namespace App\Http\Controllers\Admin;

/**
 * QualityInspectionController - construction quality visibility + capture.
 *
 * Lists projects with recorded progress and stage quality scores from
 * construction_progress (R2-55). Inspectors record a stage score (0-10)
 * from this desk; the score + inspection date land on the same
 * construction_progress row the reports read (no parallel table).
 */
class QualityInspectionController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $projects = $this->db->fetchAll(
            "SELECT id, name, developer_name, status, progress_pct, possession_date, contractor_name
             FROM projects WHERE 1=1{$tidSql} ORDER BY possession_date ASC LIMIT 50",
            $params
        ) ?: [];

        $tidSqlCp = $tid > 1 ? " AND cp.tenant_id = ?" : "";
        $progress = $this->db->fetchAll(
            "SELECT cp.id, cp.plot_id, cp.colony_id, cp.stage, cp.progress_pct, cp.quality_score,
                    cp.status, cp.last_inspection_date, cp.next_milestone, cp.expected_completion,
                    c.name AS colony_name
             FROM construction_progress cp
             LEFT JOIN colonies c ON c.id = cp.colony_id
             WHERE 1=1{$tidSqlCp}
             ORDER BY cp.colony_id ASC, cp.plot_id ASC, cp.created_at ASC LIMIT 200",
            $tid > 1 ? [$tid] : []
        ) ?: [];

        return $this->render('admin/quality_inspection/index', [
            'page_title' => 'Construction Quality Inspection',
            'projects' => $projects,
            'progress' => $progress,
        ]);
    }

    /** Record an inspection score (0-10) + date on a construction_progress row. */
    public function recordInspection($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $scoreRaw = trim((string) ($_POST['quality_score'] ?? ''));
        // quality_score is TINYINT on a 0-10 scale — accept numeric, store int.
        $score = is_numeric($scoreRaw) ? (int) round((float) $scoreRaw) : -1;
        if ($score < 0 || $score > 10) {
            $this->setFlash('error', 'Quality score must be between 0 and 10.');
            $this->redirect('/admin/quality-inspection');
            return;
        }

        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $stmt = $this->db->execute(
            "UPDATE construction_progress SET quality_score = ?, last_inspection_date = CURDATE() WHERE id = ?{$tidSql}",
            $tid > 1 ? [$score, (int) $id, $tid] : [$score, (int) $id]
        );
        $updated = $stmt && method_exists($stmt, 'rowCount') ? $stmt->rowCount() : 0;
        $this->setFlash($updated > 0 ? 'success' : 'error', $updated > 0
            ? 'Inspection recorded (score ' . $score . '/10).'
            : 'Stage record not found for this tenant.');
        $this->redirect('/admin/quality-inspection');
    }
}
