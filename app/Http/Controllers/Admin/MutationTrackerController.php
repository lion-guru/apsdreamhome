<?php

namespace App\Http\Controllers\Admin;

/**
 * MutationTrackerController — registry/mutation stage progress per booking
 * (read-only). Source: booking_registry_milestones + registry_documents.
 */
class MutationTrackerController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND pb.tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $rows = $this->db->fetchAll(
            "SELECT pb.id AS booking_id, pb.booking_number, pb.status AS booking_status,
                    u.name AS customer_name, c.name AS colony_name,
                    COUNT(m.id) AS total_stages,
                    SUM(CASE WHEN m.status = 'completed' THEN 1 ELSE 0 END) AS done_stages,
                    (SELECT COUNT(*) FROM registry_documents rd WHERE rd.booking_id = pb.id) AS doc_count
             FROM booking_registry_milestones m
             JOIN plot_bookings pb ON pb.id = m.booking_id
             LEFT JOIN users u ON u.id = pb.customer_id
             LEFT JOIN colonies c ON c.id = pb.colony_id
             WHERE pb.deleted_at IS NULL{$tidSql}
             GROUP BY pb.id, pb.booking_number, pb.status, u.name, c.name
             ORDER BY done_stages ASC, pb.id DESC
             LIMIT 100",
            $params
        ) ?: [];

        // Next pending stage per booking (by sort_order).
        $nextStages = $this->db->fetchAll(
            "SELECT booking_id, stage_name FROM booking_registry_milestones
             WHERE status != 'completed'
             ORDER BY booking_id ASC, sort_order ASC"
        ) ?: [];
        $nextByBooking = [];
        foreach ($nextStages as $ns) {
            $bid = (int) ($ns['booking_id'] ?? 0);
            if (!isset($nextByBooking[$bid])) {
                $nextByBooking[$bid] = (string) ($ns['stage_name'] ?? '');
            }
        }
        foreach ($rows as &$r) {
            $totalStages = max(1, (int) ($r['total_stages'] ?? 0));
            $r['progress_pct'] = round(((int) ($r['done_stages'] ?? 0)) / $totalStages * 100);
            $r['next_stage'] = $nextByBooking[(int) ($r['booking_id'] ?? 0)] ?? null;
        }
        unset($r);

        return $this->render('admin/mutation_tracker/index', [
            'page_title' => 'Mutation Tracker',
            'rows' => $rows,
        ]);
    }
}
