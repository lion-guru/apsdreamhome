<?php

namespace App\Http\Controllers\Admin;

/**
 * CustomerHealthController — composite customer health score (read-only v1).
 *
 * Score (transparent): paid share of schedule (50) + on-time behaviour
 * (30, reduced by overdue count) + ticket behaviour (20).
 * Segments: Green >=70, Yellow >=45, Red <45. Heuristic, not a prediction.
 */
class CustomerHealthController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND s.tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $rows = $this->db->fetchAll(
            "SELECT pb.customer_id, u.name AS customer_name,
                    COUNT(DISTINCT pb.id) AS bookings,
                    COALESCE(SUM(s.amount), 0) AS amt_sum,
                    COALESCE(SUM(s.paid_amount), 0) AS paid_sum,
                    SUM(CASE WHEN s.due_date < CURDATE() AND s.paid_amount < s.amount AND s.status NOT IN ('paid','cancelled') THEN 1 ELSE 0 END) AS overdue_count,
                    COALESCE((SELECT COUNT(*) FROM support_tickets t WHERE t.user_id = pb.customer_id), 0) AS ticket_count
             FROM booking_payment_schedules s
             JOIN plot_bookings pb ON pb.id = s.booking_id
             LEFT JOIN users u ON u.id = pb.customer_id
             WHERE pb.customer_id IS NOT NULL AND pb.deleted_at IS NULL{$tidSql}
             GROUP BY pb.customer_id, u.name
             ORDER BY overdue_count DESC
             LIMIT 200",
            $params
        ) ?: [];

        foreach ($rows as &$r) {
            $amt = (float) ($r['amt_sum'] ?? 0);
            $paidRatio = $amt > 0 ? (float) ($r['paid_sum'] ?? 0) / $amt : 1.0;
            $overdue = (int) ($r['overdue_count'] ?? 0);
            $tickets = (int) ($r['ticket_count'] ?? 0);
            $score = $paidRatio * 50
                + ($overdue === 0 ? 30 : max(0, 30 - $overdue * 10))
                + ($tickets === 0 ? 20 : max(0, 20 - $tickets * 5));
            $r['health_score'] = (int) round($score);
            $r['paid_ratio_pct'] = round($paidRatio * 100, 1);
            $r['segment'] = $score >= 70 ? 'Green' : ($score >= 45 ? 'Yellow' : 'Red');
        }
        unset($r);

        usort($rows, static fn($a, $b) => ((int) $b['health_score']) <=> ((int) $a['health_score']));

        return $this->render('admin/customers/health', [
            'page_title' => 'Customer Health Scores',
            'rows' => $rows,
        ]);
    }
}
