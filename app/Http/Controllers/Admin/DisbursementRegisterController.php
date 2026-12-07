<?php

namespace App\Http\Controllers\Admin;

/**
 * Phase A read-only disbursement register (docs/DISBURSEMENT_DESIGN.md §9).
 *
 * Lists existing contractor RA bills (contractor_bills) joined to their
 * construction work orders and colonies. Pure SELECTs: this page creates,
 * approves and pays nothing. The dual-approval workflow is Phase B.
 */
class DisbursementRegisterController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();

        $tid = (int)$this->tenantId();
        $tenantSql = $tid > 1 ? ' AND cb.tenant_id = ?' : '';
        $tenantParams = $tid > 1 ? [$tid] : [];

        $summary = [
            'total_cnt' => 0,
            'submitted_cnt' => 0,
            'approved_cnt' => 0,
            'paid_cnt' => 0,
            'rejected_cnt' => 0,
            'gross_total' => 0.0,
            'paid_total' => 0.0,
            'outstanding_net_payable' => 0.0,
        ];

        try {
            $row = $this->db->fetchOne(
                "SELECT COUNT(*) AS total_cnt,
                        COALESCE(SUM(CASE WHEN cb.status = 'submitted' THEN 1 ELSE 0 END), 0) AS submitted_cnt,
                        COALESCE(SUM(CASE WHEN cb.status = 'approved' THEN 1 ELSE 0 END), 0) AS approved_cnt,
                        COALESCE(SUM(CASE WHEN cb.status = 'paid' THEN 1 ELSE 0 END), 0) AS paid_cnt,
                        COALESCE(SUM(CASE WHEN cb.status = 'rejected' THEN 1 ELSE 0 END), 0) AS rejected_cnt,
                        COALESCE(SUM(cb.gross_amount), 0) AS gross_total,
                        COALESCE(SUM(cb.paid_amount), 0) AS paid_total,
                        COALESCE(SUM(CASE WHEN cb.status = 'approved' THEN cb.net_payable_amount - cb.paid_amount ELSE 0 END), 0) AS outstanding_net_payable
                 FROM contractor_bills cb
                 WHERE 1 = 1{$tenantSql}",
                $tenantParams
            );
            if (is_array($row)) {
                $summary = [
                    'total_cnt' => (int)($row['total_cnt'] ?? 0),
                    'submitted_cnt' => (int)($row['submitted_cnt'] ?? 0),
                    'approved_cnt' => (int)($row['approved_cnt'] ?? 0),
                    'paid_cnt' => (int)($row['paid_cnt'] ?? 0),
                    'rejected_cnt' => (int)($row['rejected_cnt'] ?? 0),
                    'gross_total' => (float)($row['gross_total'] ?? 0),
                    'paid_total' => (float)($row['paid_total'] ?? 0),
                    'outstanding_net_payable' => (float)($row['outstanding_net_payable'] ?? 0),
                ];
            }
        } catch (\Throwable $e) {
            error_log('DisbursementRegisterController summary: ' . $e->getMessage());
        }

        $bills = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT cb.id,
                        cb.bill_number,
                        cb.work_order_id,
                        cb.gross_amount,
                        cb.retention_amount,
                        cb.tds_amount,
                        cb.net_payable_amount,
                        cb.paid_amount,
                        cb.status,
                        cb.bill_date,
                        cwo.order_number AS work_order_number,
                        cwo.work_title AS work_order_title,
                        cwo.contractor_name,
                        cwo.colony_id,
                        col.name AS colony_name
                 FROM contractor_bills cb
                 LEFT JOIN construction_work_orders cwo ON cwo.id = cb.work_order_id
                 LEFT JOIN colonies col ON col.id = cwo.colony_id
                 WHERE 1 = 1{$tenantSql}
                 ORDER BY cb.bill_date DESC, cb.id DESC
                 LIMIT 100",
                $tenantParams
            );
            $bills = is_array($rows) ? $rows : [];
        } catch (\Throwable $e) {
            error_log('DisbursementRegisterController register: ' . $e->getMessage());
            $bills = [];
        }

        return $this->render('admin/disbursement/index', [
            'page_title' => 'Disbursement Register - APS Dream Home',
            'summary' => $summary,
            'bills' => $bills,
            'tenant_id' => $tid,
        ]);
    }
}
