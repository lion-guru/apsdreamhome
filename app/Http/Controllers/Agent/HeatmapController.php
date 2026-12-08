<?php

namespace App\Http\Controllers\Agent;

use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;

/**
 * HeatmapController (agent) — my leads grouped by colony.
 * Read-only: totals and recorded conversions for leads assigned to me,
 * per colony, ordered by conversions. Rates are shown with their sample
 * sizes in the view; small samples are a weak hint, not a forecast.
 * Zero writes.
 */
class HeatmapController extends BaseController
{
    use TenantAwareTrait;

    protected function requireLogin(): void
    {
        @session_start();
        if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'agent') {
            $this->redirect('/agent/login');
        }
    }

    public function index()
    {
        $this->requireLogin();
        $userId = (int) $_SESSION['user_id'];
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? ' AND l.tenant_id = ?' : '';
        $params = [$userId];
        if ($tid > 1) {
            $params[] = $tid;
        }

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT l.colony_id, c.name AS colony_name,
                        COUNT(*) AS total,
                        SUM(CASE WHEN l.is_converted = 1 OR l.converted_at IS NOT NULL THEN 1 ELSE 0 END) AS converted
                 FROM leads l
                 LEFT JOIN colonies c ON c.id = l.colony_id
                 WHERE l.assigned_to = ? AND l.deleted_at IS NULL{$tidSql}
                 GROUP BY l.colony_id, c.name
                 ORDER BY converted DESC, total DESC",
                $params
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('Agent HeatmapController::index: ' . $e->getMessage());
        }

        $this->render('agent/heatmap', [
            'page_title' => 'My Colony Heatmap - Agent Portal',
            'rows' => $rows,
        ], 'layouts/agent');
    }
}
