<?php

namespace App\Http\Controllers\Admin;

/**
 * ChannelPartnersController — referral partner leaderboard (read-only).
 *
 * Aggregates the existing referrals table by referrer: total, converted,
 * conversion rate, latest activity. External-partner onboarding/KYC is a
 * separate product decision; this surface reports current referrers.
 */
class ChannelPartnersController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND r.tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $partners = $this->db->fetchAll(
            "SELECT r.referrer_id, u.name AS partner_name, u.role AS partner_role,
                    COUNT(*) AS total_referrals,
                    SUM(CASE WHEN r.status = 'converted' THEN 1 ELSE 0 END) AS converted,
                    MAX(r.created_at) AS latest_at
             FROM referrals r
             LEFT JOIN users u ON u.id = r.referrer_id
             WHERE 1=1{$tidSql}
             GROUP BY r.referrer_id, u.name, u.role
             ORDER BY total_referrals DESC, converted DESC
             LIMIT 100",
            $params
        ) ?: [];

        foreach ($partners as &$p) {
            $total = max(1, (int) ($p['total_referrals'] ?? 0));
            $p['conversion_pct'] = round(((int) ($p['converted'] ?? 0)) / $total * 100, 1);
        }
        unset($p);

        return $this->render('admin/channel_partners/index', [
            'page_title' => 'Channel Partners (Referrers)',
            'partners' => $partners,
        ]);
    }
}
