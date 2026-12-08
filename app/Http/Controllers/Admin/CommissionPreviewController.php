<?php

namespace App\Http\Controllers\Admin;

/**
 * CommissionPreviewController — read-only this-month approved commission preview.
 *
 * Aggregates mlm_commission_ledger rows with status='approved' created in
 * the current month, grouped by beneficiary_user_id. This is an estimate
 * read straight from ledger rows — it is not a payout and moves no money.
 * Zero writes.
 */
class CommissionPreviewController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();
        $tid = (int) $this->tenantId();
        $tidSql = $tid > 1 ? ' AND l.tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $rows = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT l.beneficiary_user_id, u.name AS beneficiary_name, u.role AS beneficiary_role,
                        COUNT(*) AS rows_count,
                        SUM(l.amount) AS total_amount,
                        AVG(l.amount) AS avg_amount
                 FROM mlm_commission_ledger l
                 LEFT JOIN users u ON u.id = l.beneficiary_user_id
                 WHERE l.status = 'approved'
                   AND YEAR(l.created_at) = YEAR(CURDATE())
                   AND MONTH(l.created_at) = MONTH(CURDATE()){$tidSql}
                 GROUP BY l.beneficiary_user_id, u.name, u.role
                 ORDER BY total_amount DESC
                 LIMIT 100",
                $tidParams
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('CommissionPreviewController::index: ' . $e->getMessage());
        }

        return $this->render('admin/commission_preview/index', [
            'page_title' => 'Commission Preview',
            'rows' => $rows,
            'period_label' => date('F Y'),
        ]);
    }
}
