<?php

namespace App\Http\Controllers\Admin;

/**
 * QualityInspectionController — construction quality visibility (read-only).
 *
 * Lists projects with recorded progress and stage quality scores from
 * construction_progress. Inspection capture happens from site workflows;
 * this panel only reports what is recorded (empty states are honest).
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
            "SELECT cp.plot_id, cp.colony_id, cp.stage, cp.progress_pct, cp.quality_score,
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
}
