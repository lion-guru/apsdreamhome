<?php

namespace App\Http\Controllers\Admin;

/**
 * EmiRiskController — heuristic EMI default-risk list (read-only).
 *
 * Score (transparent v1 heuristic, NOT an ML prediction):
 *   overdue installments x15 (cap contribution via total cap)
 *   + max days overdue x0.5 (capped 30)
 *   + unpaid share of schedule x40
 * Segments: >=60 High, >=35 Medium, else Low. No writes, no notifications.
 */
class EmiRiskController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND s.tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $rows = $this->db->fetchAll(
            "SELECT pb.customer_id, u.name AS customer_name,
                    COUNT(*) AS total_sched,
                    SUM(CASE WHEN s.status IN ('pending','partial','overdue') THEN 1 ELSE 0 END) AS open_count,
                    SUM(CASE WHEN s.due_date < CURDATE() AND s.paid_amount < s.amount AND s.status NOT IN ('paid','cancelled') THEN 1 ELSE 0 END) AS overdue_count,
                    COALESCE(MAX(CASE WHEN s.due_date < CURDATE() AND s.paid_amount < s.amount THEN DATEDIFF(CURDATE(), s.due_date) ELSE 0 END), 0) AS max_days_overdue,
                    COALESCE(SUM(s.paid_amount), 0) AS paid_sum,
                    COALESCE(SUM(s.amount), 0) AS amt_sum,
                    COALESCE(SUM(CASE WHEN s.status IN ('pending','partial','overdue') THEN s.amount - s.paid_amount ELSE 0 END), 0) AS due_outstanding
             FROM booking_payment_schedules s
             JOIN plot_bookings pb ON pb.id = s.booking_id
             LEFT JOIN users u ON u.id = pb.customer_id
             WHERE pb.customer_id IS NOT NULL AND pb.deleted_at IS NULL{$tidSql}
             GROUP BY pb.customer_id, u.name
             HAVING open_count > 0
             ORDER BY overdue_count DESC, max_days_overdue DESC
             LIMIT 100",
            $params
        ) ?: [];

        foreach ($rows as &$r) {
            $amt = (float) ($r['amt_sum'] ?? 0);
            $paidRatio = $amt > 0 ? (float) ($r['paid_sum'] ?? 0) / $amt : 1.0;
            $score = min(100, (int) ($r['overdue_count'] ?? 0) * 15
                + min(30, (int) ($r['max_days_overdue'] ?? 0) * 0.5)
                + (1 - $paidRatio) * 40);
            $r['risk_score'] = (int) round($score);
            $r['paid_ratio_pct'] = round($paidRatio * 100, 1);
            $r['segment'] = $score >= 60 ? 'High' : ($score >= 35 ? 'Medium' : 'Low');
        }
        unset($r);

        usort($rows, static fn($a, $b) => ((int) $b['risk_score']) <=> ((int) $a['risk_score']));

        return $this->render('admin/finance/emi_risk', [
            'page_title' => 'EMI Default Risk',
            'rows' => $rows,
        ]);
    }
}
