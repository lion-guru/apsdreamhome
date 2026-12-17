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

        // Phase A evidence signals - pure SELECTs, every one advisory and
        // labelled as such in the view: they flag rows worth a human look,
        // they do not accuse anyone. Each query is tenant-scoped per the
        // repo convention (tenant > 1 bound; tenant 1 unscoped).
        $signals = [
            'wo_over_contract' => [],
            'approved_unpaid' => [],
            'bills_no_progress' => [],
            'photoless_progress' => [],
            'completed_no_wo' => [],
            'reconciliation_mismatch' => [],
        ];

        try {
            // Derived table: MariaDB rejects an aggregate alias inside an
            // ORDER BY expression (1247 Reference 'billed_total' not
            // supported) - the outer query orders by a computed excess
            // column selected explicitly, never by alias arithmetic (the
            // previous ORDER BY ranked.billed_total - ranked.contract_amount
            // hit the same 1247: a derived-table alias is still an
            // aggregate reference in an expression).
            $signals['wo_over_contract'] = $this->db->fetchAll(
                "SELECT * FROM (
                    SELECT cwo.id, cwo.order_number, cwo.work_title, cwo.contract_amount,
                           COALESCE(SUM(cb.gross_amount), 0) AS billed_total, COUNT(cb.id) AS bill_count,
                           COALESCE(SUM(cb.gross_amount), 0) - cwo.contract_amount AS excess_amount
                    FROM construction_work_orders cwo
                    JOIN contractor_bills cb ON cb.work_order_id = cwo.id
                    WHERE cwo.contract_amount > 0" . ($tid > 1 ? ' AND cwo.tenant_id = ?' : '') . "
                    GROUP BY cwo.id, cwo.order_number, cwo.work_title, cwo.contract_amount
                 ) ranked
                 WHERE ranked.billed_total > ranked.contract_amount
                 ORDER BY ranked.excess_amount DESC",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('DisbursementRegisterController over_contract: ' . $e->getMessage());
        }

        try {
            $signals['approved_unpaid'] = $this->db->fetchAll(
                "SELECT cb.id, cb.bill_number, cb.gross_amount, cb.net_payable_amount, cb.paid_amount, cb.bill_date,
                        DATEDIFF(CURDATE(), cb.bill_date) AS age_days,
                        cwo.order_number, cwo.contractor_name, col.name AS colony_name
                 FROM contractor_bills cb
                 LEFT JOIN construction_work_orders cwo ON cwo.id = cb.work_order_id
                 LEFT JOIN colonies col ON col.id = cwo.colony_id
                 WHERE cb.status = 'approved'" . ($tid > 1 ? ' AND cb.tenant_id = ?' : '') . "
                 ORDER BY cb.bill_date ASC, cb.id ASC
                 LIMIT 50",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('DisbursementRegisterController approved_unpaid: ' . $e->getMessage());
        }

        try {
            $signals['bills_no_progress'] = $this->db->fetchAll(
                "SELECT cb.id, cb.bill_number, cb.status, cwo.order_number, cwo.colony_id, col.name AS colony_name
                 FROM contractor_bills cb
                 JOIN construction_work_orders cwo ON cwo.id = cb.work_order_id
                 LEFT JOIN colonies col ON col.id = cwo.colony_id
                 WHERE NOT EXISTS (SELECT 1 FROM construction_progress cp WHERE cp.colony_id = cwo.colony_id)"
                . ($tid > 1 ? ' AND cb.tenant_id = ?' : '') . "
                 ORDER BY cb.id DESC
                 LIMIT 50",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('DisbursementRegisterController bills_no_progress: ' . $e->getMessage());
        }

        try {
            $signals['photoless_progress'] = $this->db->fetchAll(
                "SELECT cp.id, cp.colony_id, cp.stage, cp.progress_pct, cp.status, cp.created_at, col.name AS colony_name
                 FROM construction_progress cp
                 LEFT JOIN colonies col ON col.id = cp.colony_id
                 WHERE (cp.photo_path IS NULL OR cp.photo_path = '')" . ($tid > 1 ? ' AND cp.tenant_id = ?' : '') . "
                 ORDER BY cp.id DESC
                 LIMIT 20",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('DisbursementRegisterController photoless: ' . $e->getMessage());
        }

        try {
            $signals['completed_no_wo'] = $this->db->fetchAll(
                "SELECT cp.colony_id, col.name AS colony_name, COUNT(*) AS completed_cnt
                 FROM construction_progress cp
                 LEFT JOIN colonies col ON col.id = cp.colony_id
                 WHERE cp.status = 'completed'" . ($tid > 1 ? ' AND cp.tenant_id = ?' : '') . "
                   AND NOT EXISTS (SELECT 1 FROM construction_work_orders cwo WHERE cwo.colony_id = cp.colony_id)
                 GROUP BY cp.colony_id, col.name
                 ORDER BY completed_cnt DESC
                 LIMIT 20",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('DisbursementRegisterController completed_no_wo: ' . $e->getMessage());
        }

        // Reconciliation: a request whose current status differs from its
        // latest transition's to_status (or has no transition at all) means
        // something edited the row outside the workflow - worth a human look.
        // NOTE (2026-12-17): the transitions table key is disbursement_id;
        // the previous version selected a phantom request_id column (1054
        // on every register load, caught+logged, signal silently empty).
        try {
            $signals['reconciliation_mismatch'] = $this->db->fetchAll(
                "SELECT dr.id, dr.disbursement_ref, dr.status AS current_status,
                        lt.to_status AS last_transition_status, lt.created_at AS last_transition_at
                 FROM disbursement_requests dr
                 LEFT JOIN (
                     SELECT t.disbursement_id, t.to_status, t.created_at
                     FROM disbursement_transitions t
                     JOIN (SELECT disbursement_id, MAX(id) AS max_id FROM disbursement_transitions GROUP BY disbursement_id) m ON m.max_id = t.id
                 ) lt ON lt.disbursement_id = dr.id
                 WHERE (lt.to_status IS NULL OR lt.to_status <> dr.status)" . ($tid > 1 ? ' AND dr.tenant_id = ?' : '') . "
                 ORDER BY dr.id DESC
                 LIMIT 50",
                $tid > 1 ? [$tid] : []
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('DisbursementRegisterController reconciliation: ' . $e->getMessage());
        }

        return $this->render('admin/disbursement/index', [
            'page_title' => 'Disbursement Register - APS Dream Home',
            'summary' => $summary,
            'bills' => $bills,
            'signals' => $signals,
            'tenant_id' => $tid,
        ]);
    }
}
