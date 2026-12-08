<?php

namespace App\Http\Controllers\Admin;

/**
 * LeadToCashController — read-only pipeline timing dashboard (Round-3).
 *
 * Shows where deals slow down using only DIRECTLY linked timestamps:
 * lead created -> first site visit (site_visits.lead_id), lead created ->
 * converted (leads.converted_at), plus stuck-lead ageing. No invented
 * joins: lead->booking has no direct FK in this schema, so booking and
 * possession stages are shown as separate funnel counts, not linked
 * durations. Zero writes.
 */
class LeadToCashController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $leadTid = $tid > 1 ? ' AND l.tenant_id = ?' : '';
        $params = $tid > 1 ? [$tid] : [];

        $funnel = [];
        $timing = [];
        $bySource = [];
        $stuck = [];
        try {
            $funnel = $this->db->fetchOne(
                "SELECT
                    (SELECT COUNT(*) FROM leads l WHERE l.deleted_at IS NULL{$leadTid}) AS leads_total,
                    (SELECT COUNT(DISTINCT sv.lead_id) FROM site_visits sv JOIN leads l2 ON l2.id = sv.lead_id WHERE sv.lead_id IS NOT NULL AND l2.deleted_at IS NULL" . ($tid > 1 ? ' AND l2.tenant_id = ?' : '') . ") AS leads_with_visit,
                    (SELECT COUNT(*) FROM leads l WHERE l.deleted_at IS NULL AND (l.is_converted = 1 OR l.converted_at IS NOT NULL)" . ($tid > 1 ? ' AND l.tenant_id = ?' : '') . ") AS leads_converted,
                    (SELECT COUNT(*) FROM bookings b WHERE 1 = 1" . ($tid > 1 ? ' AND b.tenant_id = ?' : '') . ") AS bookings_total,
                    (SELECT COUNT(*) FROM possession_records pr WHERE pr.status = 'completed'" . ($tid > 1 ? ' AND pr.tenant_id = ?' : '') . ") AS possessions_done",
                array_merge($params, $params, $params, $params, $params)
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
                 WHERE l.deleted_at IS NULL{$leadTid}",
                $params
            ) ?: [];

            $bySource = $this->db->fetchAll(
                "SELECT COALESCE(NULLIF(l.source, ''), 'unknown') AS source_name,
                        COUNT(*) AS total,
                        SUM(CASE WHEN l.is_converted = 1 OR l.converted_at IS NOT NULL THEN 1 ELSE 0 END) AS converted,
                        SUM(CASE WHEN sv.lead_id IS NOT NULL THEN 1 ELSE 0 END) AS with_visit
                 FROM leads l
                 LEFT JOIN (SELECT DISTINCT lead_id FROM site_visits WHERE lead_id IS NOT NULL) sv ON sv.lead_id = l.id
                 WHERE l.deleted_at IS NULL{$leadTid}
                 GROUP BY source_name
                 ORDER BY total DESC
                 LIMIT 20",
                $params
            ) ?: [];

            $stuck = $this->db->fetchAll(
                "SELECT l.id, l.name, l.phone, l.source, l.status, l.created_at,
                        DATEDIFF(NOW(), l.created_at) AS age_days
                 FROM leads l
                 WHERE l.deleted_at IS NULL
                   AND l.status NOT IN ('closed_won','closed_lost','converted','not_interested')
                   AND (l.is_converted IS NULL OR l.is_converted = 0)
                   AND l.created_at < DATE_SUB(NOW(), INTERVAL 30 DAY){$leadTid}
                 ORDER BY l.created_at ASC
                 LIMIT 20",
                $params
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('LeadToCashController::index: ' . $e->getMessage());
        }

        return $this->render('admin/lead_to_cash/index', [
            'page_title' => 'Lead-to-Cash Pipeline',
            'funnel' => $funnel,
            'timing' => $timing,
            'by_source' => $bySource,
            'stuck' => $stuck,
        ]);
    }
}
