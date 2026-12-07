<?php

namespace App\Http\Controllers\Admin;

/**
 * DelayPenaltyController — possession-delay watch (read-only).
 *
 * Days overdue are computed from projects.possession_date vs today for
 * projects not completed/cancelled. Penalty ₹ is shown ONLY when the
 * admin supplies a per-day rate in the page form (labelled estimate
 * using that entered rate) — no rate is invented by the system.
 */
class DelayPenaltyController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $ratePerDay = max(0.0, (float) ($_GET['rate_per_day'] ?? 0));

        $delayed = $this->db->fetchAll(
            "SELECT id, name, developer_name, possession_date, status, progress_pct,
                    DATEDIFF(CURDATE(), possession_date) AS days_overdue
             FROM projects
             WHERE possession_date IS NOT NULL AND possession_date < CURDATE()
               AND status NOT IN ('completed','cancelled'){$tidSql}
             ORDER BY days_overdue DESC",
            $tid > 1 ? [$tid] : []
        ) ?: [];

        $upcoming = $this->db->fetchAll(
            "SELECT id, name, developer_name, possession_date, status, progress_pct,
                    DATEDIFF(possession_date, CURDATE()) AS days_left
             FROM projects
             WHERE possession_date IS NOT NULL AND possession_date >= CURDATE()
               AND possession_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)
               AND status NOT IN ('completed','cancelled'){$tidSql}
             ORDER BY possession_date ASC LIMIT 20",
            $tid > 1 ? [$tid] : []
        ) ?: [];

        return $this->render('admin/delay_penalty/index', [
            'page_title' => 'Possession Delay Watch',
            'delayed' => $delayed,
            'upcoming' => $upcoming,
            'rate_per_day' => $ratePerDay,
        ]);
    }
}
