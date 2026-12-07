<?php

namespace App\Http\Controllers\Admin;

/**
 * DripCampaignsController — nurture campaign register (read-only).
 *
 * Shows configured drip campaigns with live enrollment funnel counts.
 * Sending logic/preferences are existing campaign machinery; this panel
 * only reports recorded enrollments and dispatch counters.
 */
class DripCampaignsController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $campaigns = $this->db->fetchAll(
            "SELECT id, name, description, trigger_event, status, total_enrolled, total_completed, emails_sent, created_at
             FROM drip_campaigns WHERE 1=1{$tidSql} ORDER BY created_at DESC LIMIT 50",
            $params
        ) ?: [];

        $enrollments = $this->db->fetchAll(
            "SELECT campaign_id, status, COUNT(*) AS c FROM drip_enrollments
             WHERE tenant_id = ? GROUP BY campaign_id, status",
            [$tid]
        ) ?: [];
        $byCampaign = [];
        foreach ($enrollments as $e) {
            $byCampaign[(int) ($e['campaign_id'] ?? 0)][(string) ($e['status'] ?? '')] = (int) ($e['c'] ?? 0);
        }
        foreach ($campaigns as &$c) {
            $c['status_breakdown'] = $byCampaign[(int) ($c['id'] ?? 0)] ?? [];
        }
        unset($c);

        return $this->render('admin/nurture/index', [
            'page_title' => 'Nurture Campaigns',
            'campaigns' => $campaigns,
        ]);
    }
}
