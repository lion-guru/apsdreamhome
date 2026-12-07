<?php

namespace App\Http\Controllers\Admin;

/**
 * BuilderHealthController — per-developer delivery health (read-only).
 *
 * Score (transparent): completion share x70 + avg progress x30 - 10 per
 * delayed project (possession_date past && not completed/cancelled),
 * floored at 0. Segments: Green >=70 (and zero delayed), Yellow >=40, else Red.
 */
class BuilderHealthController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        // Contact comes from projects.developer_* columns (first non-empty per
        // developer). Register match joins the developers register on trimmed
        // case-insensitive name via MIN(id) so duplicate register rows can
        // never fan out project counts.
        $regTidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $rows = [];
        try {
        $rows = $this->db->fetchAll(
            "SELECT COALESCE(NULLIF(p.developer_name, ''), 'Unspecified') AS developer_name,
                    MIN(NULLIF(p.developer_contact, '')) AS developer_contact,
                    MIN(NULLIF(p.developer_phone, '')) AS developer_phone,
                    MIN(NULLIF(p.developer_email, '')) AS developer_email,
                    COUNT(*) AS total,
                    SUM(CASE WHEN p.status = 'completed' THEN 1 ELSE 0 END) AS completed,
                    SUM(CASE WHEN p.status = 'under_construction' THEN 1 ELSE 0 END) AS in_progress,
                    SUM(CASE WHEN p.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled,
                    SUM(CASE WHEN p.possession_date IS NOT NULL AND p.possession_date < CURDATE()
                              AND p.status NOT IN ('completed','cancelled') THEN 1 ELSE 0 END) AS delayed_count,
                    COALESCE(AVG(p.progress_pct), 0) AS avg_progress,
                    MIN(p.possession_date) AS nearest_possession,
                    d.id AS registered_id, d.kyc_status AS registered_kyc
             FROM projects p
             LEFT JOIN developers d ON d.id = (
                 SELECT MIN(id) FROM developers
                 WHERE LOWER(TRIM(name)) = LOWER(TRIM(p.developer_name)){$regTidSql}
             )
             WHERE p.developer_name IS NOT NULL{$tidSql}
             GROUP BY developer_name, d.id, d.kyc_status
             ORDER BY total DESC",
            array_merge($tid > 1 ? [$tid] : [], $params)
        ) ?: [];
        } catch (\Throwable $e) {
            error_log('BuilderHealthController::index: ' . $e->getMessage());
        }

        foreach ($rows as &$r) {
            $total = max(1, (int) ($r['total'] ?? 0));
            $completionRate = ((int) ($r['completed'] ?? 0)) / $total * 100;
            $delayed = (int) ($r['delayed_count'] ?? 0);
            $score = $completionRate * 0.7 + (float) ($r['avg_progress'] ?? 0) * 0.3 - $delayed * 10;
            $score = max(0, min(100, $score));
            $r['completion_rate'] = round($completionRate, 1);
            $r['health_score'] = (int) round($score);
            $r['segment'] = ($score >= 70 && $delayed === 0) ? 'Green' : ($score >= 40 ? 'Yellow' : 'Red');
        }
        unset($r);

        return $this->render('admin/builder_health/index', [
            'page_title' => 'Builder Health',
            'rows' => $rows,
        ]);
    }
}
