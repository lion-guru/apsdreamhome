<?php

namespace App\Http\Controllers\Admin;

/**
 * AgentHeatmapController — read-only agent x colony conversion view
 * (Round-3).
 *
 * Groups leads by assigned_to (users) and colony_id: totals, converted
 * counts and rates. The per-agent "best colony" suggestion is computed
 * from recorded conversions only and always shown with its sample size —
 * with tiny samples it is a weak hint, labelled as such. Zero writes.
 * (Distinct from /admin/leads/commission-heatmap, which is revenue-based.)
 */
class AgentHeatmapController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $leadTid = $tid > 1 ? ' AND l.tenant_id = ?' : '';
        $params = $tid > 1 ? [$tid] : [];

        $matrix = [];
        $agents = [];
        try {
            $matrix = $this->db->fetchAll(
                "SELECT l.assigned_to, u.name AS agent_name, u.role AS agent_role,
                        l.colony_id, c.name AS colony_name,
                        COUNT(*) AS total,
                        SUM(CASE WHEN l.is_converted = 1 OR l.converted_at IS NOT NULL THEN 1 ELSE 0 END) AS converted
                 FROM leads l
                 JOIN users u ON u.id = l.assigned_to
                 LEFT JOIN colonies c ON c.id = l.colony_id
                 WHERE l.deleted_at IS NULL AND l.assigned_to IS NOT NULL{$leadTid}
                 GROUP BY l.assigned_to, l.colony_id
                 ORDER BY u.name ASC, converted DESC, total DESC
                 LIMIT 500",
                $params
            ) ?: [];

            $agentRows = $this->db->fetchAll(
                "SELECT l.assigned_to, u.name AS agent_name, u.role AS agent_role,
                        COUNT(*) AS total,
                        SUM(CASE WHEN l.is_converted = 1 OR l.converted_at IS NOT NULL THEN 1 ELSE 0 END) AS converted
                 FROM leads l
                 JOIN users u ON u.id = l.assigned_to
                 WHERE l.deleted_at IS NULL AND l.assigned_to IS NOT NULL{$leadTid}
                 GROUP BY l.assigned_to
                 ORDER BY converted DESC, total DESC
                 LIMIT 100",
                $params
            ) ?: [];

            // Best colony per agent = colony with most recorded conversions.
            $bestByAgent = [];
            foreach ($matrix as $row) {
                $aid = (int) $row['assigned_to'];
                $conv = (int) $row['converted'];
                if ($conv <= 0) {
                    continue;
                }
                if (!isset($bestByAgent[$aid]) || $conv > (int) $bestByAgent[$aid]['converted']) {
                    $bestByAgent[$aid] = $row;
                }
            }
            foreach ($agentRows as $row) {
                $aid = (int) $row['assigned_to'];
                $row['best_colony'] = $bestByAgent[$aid]['colony_name'] ?? null;
                $row['best_converted'] = isset($bestByAgent[$aid]) ? (int) $bestByAgent[$aid]['converted'] : 0;
                $row['best_total'] = isset($bestByAgent[$aid]) ? (int) $bestByAgent[$aid]['total'] : 0;
                $agents[] = $row;
            }
        } catch (\Throwable $e) {
            error_log('AgentHeatmapController::index: ' . $e->getMessage());
        }

        return $this->render('admin/agent_heatmap/index', [
            'page_title' => 'Agent Performance Heatmap',
            'matrix' => $matrix,
            'agents' => $agents,
        ]);
    }
}
