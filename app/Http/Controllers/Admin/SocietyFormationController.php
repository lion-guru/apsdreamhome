<?php

namespace App\Http\Controllers\Admin;

/**
 * SocietyFormationController — colony-wise society/billing readiness (read-only).
 *
 * Formation state is derived honestly from recorded data: a colony with
 * generated maintenance bills is "billing active"; bookings without any
 * bills are "not started". No formation status is invented.
 */
class SocietyFormationController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND c.tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $rows = $this->db->fetchAll(
            "SELECT c.id, c.name, c.city, c.status,
                    (SELECT COUNT(*) FROM plot_bookings pb WHERE pb.colony_id = c.id AND pb.deleted_at IS NULL) AS bookings_count,
                    (SELECT COUNT(*) FROM maintenance_dues d WHERE d.colony_id = c.id) AS bills_count,
                    (SELECT COALESCE(SUM(CASE WHEN d2.status = 'pending' THEN d2.total_due ELSE 0 END), 0)
                     FROM maintenance_dues d2 WHERE d2.colony_id = c.id) AS outstanding
             FROM colonies c
             WHERE c.deleted_at IS NULL{$tidSql}
             ORDER BY c.name ASC
             LIMIT 100",
            $params
        ) ?: [];

        foreach ($rows as &$r) {
            $r['formation_state'] = ((int) ($r['bills_count'] ?? 0) > 0) ? 'Billing active' : 'Not started';
        }
        unset($r);

        return $this->render('admin/society/formation', [
            'page_title' => 'Society Formation',
            'rows' => $rows,
        ]);
    }
}
