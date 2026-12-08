<?php

namespace App\Http\Controllers\Agent;

use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;

/**
 * LeadToCashController (agent) — my pipeline only.
 * Read-only funnel and timing for leads assigned to me: total, with a
 * site visit, converted; average days lead -> first visit (MIN
 * site_visits.created_at per lead) and lead -> converted; and my stuck
 * leads (open, not converted, created more than 30 days ago).
 * Uses only directly linked timestamps; averages show their sample
 * sizes in the view. Zero writes.
 */
class LeadToCashController extends BaseController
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
        $leadTid = $tid > 1 ? ' AND l.tenant_id = ?' : '';
        $lead2Tid = $tid > 1 ? ' AND l2.tenant_id = ?' : '';

        // One (userId[, tid]) block per funnel subquery, in order.
        $scoped = [$userId];
        if ($tid > 1) {
            $scoped[] = $tid;
        }

        $funnel = [];
        $timing = [];
        $stuck = [];
        try {
            $funnel = $this->db->fetchOne(
                "SELECT
                    (SELECT COUNT(*) FROM leads l WHERE l.assigned_to = ? AND l.deleted_at IS NULL{$leadTid}) AS leads_total,
                    (SELECT COUNT(DISTINCT sv.lead_id) FROM site_visits sv JOIN leads l2 ON l2.id = sv.lead_id WHERE sv.lead_id IS NOT NULL AND l2.assigned_to = ? AND l2.deleted_at IS NULL{$lead2Tid}) AS leads_with_visit,
                    (SELECT COUNT(*) FROM leads l WHERE l.assigned_to = ? AND l.deleted_at IS NULL AND (l.is_converted = 1 OR l.converted_at IS NOT NULL){$leadTid}) AS leads_converted",
                array_merge($scoped, $scoped, $scoped)
            ) ?: [];

            $timing = $this->db->fetchOne(
                "SELECT
                    AVG(DATEDIFF(fv.first_at, l.created_at)) AS avg_days_to_visit,
                    COUNT(fv.first_at) AS visit_sample,
                    AVG(DATEDIFF(l.converted_at, l.created_at)) AS avg_days_to_convert,
                    COUNT(l.converted_at) AS convert_sample
                 FROM leads l
                 LEFT JOIN (
                    SELECT lead_id, MIN(created_at) AS first_at FROM site_visits WHERE lead_id IS NOT NULL GROUP BY lead_id
                 ) fv ON fv.lead_id = l.id
                 WHERE l.assigned_to = ? AND l.deleted_at IS NULL{$leadTid}",
                $scoped
            ) ?: [];

            $stuck = $this->db->fetchAll(
                "SELECT l.id, l.name, l.phone, l.status, l.created_at,
                        DATEDIFF(NOW(), l.created_at) AS age_days
                 FROM leads l
                 WHERE l.assigned_to = ? AND l.deleted_at IS NULL
                   AND l.status NOT IN ('closed_won','closed_lost','converted','not_interested')
                   AND (l.is_converted IS NULL OR l.is_converted = 0)
                   AND l.converted_at IS NULL
                   AND l.created_at < DATE_SUB(NOW(), INTERVAL 30 DAY){$leadTid}
                 ORDER BY l.created_at ASC
                 LIMIT 20",
                $scoped
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('Agent LeadToCashController::index: ' . $e->getMessage());
        }

        $this->render('agent/lead_to_cash', [
            'page_title' => 'My Lead-to-Cash Pipeline - Agent Portal',
            'funnel' => $funnel,
            'timing' => $timing,
            'stuck' => $stuck,
        ], 'layouts/agent');
    }
}
