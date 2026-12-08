<?php

namespace App\Http\Controllers\Admin;

use App\Services\AI\SmartLeadAssignmentService;

/**
 * LeadFairnessController — read-only per-assignee lead load.
 *
 * Active leads mirror the LeadToCashController "stuck" definition
 * (not deleted, not in a closed-ish status, not converted), grouped
 * from leads.assigned_to joined to users. "Assigned today" counts
 * still-active leads created today (leads has no assigned_at column).
 * The daily display cap is SmartLeadAssignmentService::DAILY_LEAD_CAP
 * (a private const in App\Services\AI\SmartLeadAssignmentService, so
 * it is read via reflection here — no hardcoded number, no edit to
 * the service). Zero writes.
 */
class LeadFairnessController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND l.tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $capValue = (new \ReflectionClass(SmartLeadAssignmentService::class))
            ->getConstant('DAILY_LEAD_CAP');
        $dailyCap = is_numeric($capValue) ? (int) $capValue : 0;

        $active = "l.deleted_at IS NULL
                   AND l.status NOT IN ('closed_won','closed_lost','converted','not_interested')
                   AND (l.is_converted IS NULL OR l.is_converted = 0)";

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT u.id AS user_id, u.name, u.role,
                        SUM(CASE WHEN {$active} THEN 1 ELSE 0 END) AS active_leads,
                        SUM(CASE WHEN DATE(l.created_at) = CURDATE() AND {$active} THEN 1 ELSE 0 END) AS assigned_today
                 FROM leads l
                 JOIN users u ON u.id = l.assigned_to
                 WHERE l.assigned_to IS NOT NULL
                   AND l.deleted_at IS NULL
                   AND l.status NOT IN ('closed_won','closed_lost','converted','not_interested')
                   AND (l.is_converted IS NULL OR l.is_converted = 0){$tidSql}
                 GROUP BY u.id, u.name, u.role
                 ORDER BY assigned_today DESC, active_leads DESC
                 LIMIT 100",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('LeadFairnessController::index: ' . $e->getMessage());
        }

        return $this->render('admin/lead_fairness/index', [
            'page_title' => 'Lead Assignment Fairness',
            'rows' => $rows,
            'daily_cap' => $dailyCap,
        ]);
    }
}
