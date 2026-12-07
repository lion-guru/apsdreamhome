<?php

namespace App\Http\Controllers\Admin;

/**
 * LandPipelineController — land acquisition deal tracker (admin).
 *
 * Deals move in_progress -> registered -> mutated -> closed (or cancelled
 * from in_progress). Advance is a guarded single-step transition recorded
 * directly on land_deals.status; registry/mutation numbers are entered
 * in existing land workflows. Read-mostly: list + guarded advance.
 */
class LandPipelineController extends AdminController
{
    private const FLOW = ['in_progress', 'registered', 'mutated', 'closed'];

    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? " AND d.tenant_id = ?" : "";
        $params = $tid > 1 ? [$tid] : [];

        $deals = $this->db->fetchAll(
            "SELECT d.id, d.status, d.mutation_status, d.total_area_sqft, d.acquired_area_sqft,
                    d.total_consideration, d.advance_paid, d.balance_amount,
                    d.sale_agreement_number, d.registration_number, d.registration_date,
                    d.mutation_number, d.mutation_date, c.name AS colony_name
             FROM land_deals d
             LEFT JOIN colonies c ON c.id = d.colony_id
             WHERE 1=1{$tidSql}
             ORDER BY d.created_at DESC LIMIT 100",
            $params
        ) ?: [];

        $counts = $this->db->fetchAll(
            "SELECT status, COUNT(*) AS c FROM land_deals WHERE 1=1{$tidSql} GROUP BY status",
            $params
        ) ?: [];

        return $this->render('admin/land_pipeline/index', [
            'page_title' => 'Land Acquisition Pipeline',
            'deals' => $deals,
            'counts' => $counts,
            'flow' => self::FLOW,
        ]);
    }

    public function advance($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        $tid = (int) $this->tenantId();
        $dealId = (int) $id;
        $deal = $this->db->fetchOne(
            "SELECT id, status FROM land_deals WHERE id = ? AND tenant_id = ? LIMIT 1",
            [$dealId, $tid]
        );
        if (!$deal) {
            $this->setFlash('error', 'Deal not found.');
            $this->redirect('/admin/land-pipeline');
            return;
        }

        $current = (string) ($deal['status'] ?? '');
        $idx = array_search($current, self::FLOW, true);
        if ($idx === false || $idx >= count(self::FLOW) - 1) {
            $this->setFlash('error', 'This deal cannot advance further (status: ' . $current . ').');
            $this->redirect('/admin/land-pipeline');
            return;
        }
        $next = self::FLOW[$idx + 1];

        $this->db->execute(
            "UPDATE land_deals SET status = ? WHERE id = ? AND tenant_id = ?",
            [$next, $dealId, $tid]
        );
        $this->setFlash('success', "Deal advanced: {$current} -> {$next}");
        $this->redirect('/admin/land-pipeline');
    }
}
