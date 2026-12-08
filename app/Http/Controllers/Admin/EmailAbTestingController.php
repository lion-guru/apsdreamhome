<?php

namespace App\Http\Controllers\Admin;

/**
 * EmailAbTestingController — read-only A/B results for drip campaigns.
 *
 * Campaigns flagged is_ab_test=1 with per-variant aggregates from
 * drip_email_log (variant column, opened_at / clicked_at timestamps;
 * drip_email_log.status has no opened/clicked values, so "sent" means
 * status='sent' OR sent_at IS NOT NULL). Zero writes.
 */
class EmailAbTestingController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND c.tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $campaigns = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT c.id AS campaign_id, c.name AS campaign_name, c.status, c.created_at,
                        e.variant,
                        SUM(CASE WHEN e.status = 'sent' OR e.sent_at IS NOT NULL THEN 1 ELSE 0 END) AS sent,
                        SUM(CASE WHEN e.opened_at IS NOT NULL THEN 1 ELSE 0 END) AS opened,
                        SUM(CASE WHEN e.clicked_at IS NOT NULL THEN 1 ELSE 0 END) AS clicked
                 FROM drip_campaigns c
                 LEFT JOIN drip_email_log e ON e.campaign_id = c.id
                 WHERE c.is_ab_test = 1{$tidSql}
                 GROUP BY c.id, c.name, c.status, c.created_at, e.variant
                 ORDER BY c.created_at DESC, c.id DESC, e.variant ASC
                 LIMIT 100",
                $tidParams
            ) ?: [];

            foreach ($rows as $row) {
                $campaignId = (int) ($row['campaign_id'] ?? 0);
                if (!isset($campaigns[$campaignId])) {
                    $campaigns[$campaignId] = [
                        'id' => $campaignId,
                        'name' => (string) ($row['campaign_name'] ?? ''),
                        'status' => (string) ($row['status'] ?? ''),
                        'created_at' => (string) ($row['created_at'] ?? ''),
                        'variants' => [],
                    ];
                }
                $campaigns[$campaignId]['variants'][] = [
                    'variant' => (string) ($row['variant'] ?? ''),
                    'sent' => (int) ($row['sent'] ?? 0),
                    'opened' => (int) ($row['opened'] ?? 0),
                    'clicked' => (int) ($row['clicked'] ?? 0),
                ];
            }
            $campaigns = array_values($campaigns);
        } catch (\Throwable $e) {
            error_log('EmailAbTestingController::index: ' . $e->getMessage());
        }

        return $this->render('admin/email_ab_testing/index', [
            'page_title' => 'Email A/B Testing',
            'campaigns' => $campaigns,
        ]);
    }
}
