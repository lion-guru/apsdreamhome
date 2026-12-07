<?php

namespace App\Http\Controllers\Admin;

use App\Services\DisbursementService;

/**
 * DisbursementController — dual-approval disbursement queue (Phase B).
 *
 * Maker submits from an approved RA bill + photo milestone; site verifies;
 * finance checkers approve by band; a segregated releaser records the bank
 * UTR. The bank payment itself happens outside this system — this desk only
 * records it. All state changes are POST + CSRF and delegate every guard
 * (roles, maker/checker segregation, ceilings, CAS) to DisbursementService.
 */
class DisbursementController extends AdminController
{
    private function service(): DisbursementService
    {
        return new DisbursementService($this->db);
    }

    /** @return array{0:?int,1:?string} acting user id + role */
    private function actor(): array
    {
        return [$this->getUserId(), $this->getUserRole()];
    }

    private function tenant(): int
    {
        $tid = (int) $this->tenantId();
        return $tid > 0 ? $tid : 1;
    }

    public function queue()
    {
        $this->requireAdmin();
        $tid = $this->tenant();
        $tidSql = $tid > 1 ? ' AND d.tenant_id = ?' : '';
        $tidParams = $tid > 1 ? [$tid] : [];

        $requests = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT d.id, d.disbursement_ref, d.status, d.threshold_band, d.required_checker2, d.is_band_c,
                        d.gross_amount, d.retention_amount, d.tds_amount, d.net_payable_amount,
                        d.payee_name, d.stage, d.progress_pct_snapshot, d.colony_id, d.plot_id,
                        d.work_order_id, d.contractor_bill_id, d.construction_progress_id,
                        d.requested_by, d.requested_at, d.verified_by, d.verified_at,
                        d.checker1_by, d.checker1_at, d.checker2_by, d.checker2_at,
                        d.final_by, d.final_at, d.return_reason, d.rejection_reason,
                        d.evidence_photo_path, d.geo_distance_m,
                        c.name AS colony_name, cb.bill_number
                 FROM disbursement_requests d
                 LEFT JOIN colonies c ON c.id = d.colony_id
                 LEFT JOIN contractor_bills cb ON cb.id = d.contractor_bill_id
                 WHERE 1 = 1{$tidSql}
                 ORDER BY d.created_at DESC, d.id DESC
                 LIMIT 100",
                $tidParams
            );
            $requests = is_array($rows) ? $rows : [];
        } catch (\Throwable $e) {
            error_log('DisbursementController::queue requests: ' . $e->getMessage());
        }

        $transitionsById = [];
        if ($requests !== []) {
            try {
                $ids = array_map(static fn ($r) => (int) $r['id'], $requests);
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $tRows = $this->db->fetchAll(
                    "SELECT id, disbursement_id, from_status, to_status, action, actor_id, actor_role, note, created_at
                     FROM disbursement_transitions
                     WHERE disbursement_id IN ({$placeholders})
                     ORDER BY created_at ASC, id ASC",
                    $ids
                ) ?: [];
                foreach ($tRows as $t) {
                    $transitionsById[(int) $t['disbursement_id']][] = $t;
                }
            } catch (\Throwable $e) {
                error_log('DisbursementController::queue transitions: ' . $e->getMessage());
            }
        }

        $approvedBills = [];
        try {
            $bTidSql = $tid > 1 ? ' AND cb.tenant_id = ?' : '';
            $bRows = $this->db->fetchAll(
                "SELECT cb.id, cb.bill_number, cb.gross_amount, cb.net_payable_amount, cb.status,
                        cwo.order_number, cwo.contractor_name, cwo.colony_id,
                        col.name AS colony_name
                 FROM contractor_bills cb
                 JOIN construction_work_orders cwo ON cwo.id = cb.work_order_id
                 LEFT JOIN colonies col ON col.id = cwo.colony_id
                 WHERE cb.status = 'approved'{$bTidSql}
                 ORDER BY cb.bill_date DESC, cb.id DESC
                 LIMIT 100",
                $tid > 1 ? [$tid] : []
            );
            $approvedBills = is_array($bRows) ? $bRows : [];
        } catch (\Throwable $e) {
            error_log('DisbursementController::queue bills: ' . $e->getMessage());
        }

        $photoProgress = [];
        try {
            $pTidSql = $tid > 1 ? ' AND cp.tenant_id = ?' : '';
            $pRows = $this->db->fetchAll(
                "SELECT cp.id, cp.colony_id, cp.plot_id, cp.stage, cp.progress_pct, cp.photo_path,
                        col.name AS colony_name
                 FROM construction_progress cp
                 LEFT JOIN colonies col ON col.id = cp.colony_id
                 WHERE cp.photo_path IS NOT NULL AND cp.photo_path <> ''{$pTidSql}
                 ORDER BY cp.created_at DESC, cp.id DESC
                 LIMIT 100",
                $tid > 1 ? [$tid] : []
            );
            $photoProgress = is_array($pRows) ? $pRows : [];
        } catch (\Throwable $e) {
            error_log('DisbursementController::queue progress: ' . $e->getMessage());
        }

        return $this->render('admin/disbursement/queue', [
            'page_title' => 'Disbursement Queue - APS Dream Home',
            'requests' => $requests,
            'transitions_by_id' => $transitionsById,
            'approved_bills' => $approvedBills,
            'photo_progress' => $photoProgress,
            'tenant_id' => $tid,
        ]);
    }

    public function submit()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        [$actorId, $actorRole] = $this->actor();
        if ($actorId <= 0) {
            $this->setFlash('error', 'Could not determine the acting user.');
            $this->redirect('/admin/disbursement/queue');
            return;
        }

        $result = $this->service()->submit(
            (int) ($_POST['contractor_bill_id'] ?? 0),
            (int) ($_POST['construction_progress_id'] ?? 0),
            $actorId,
            $actorRole,
            $this->tenant()
        );
        if (!empty($result['success'])) {
            $this->setFlash('success', 'Disbursement request submitted for verification.');
        } else {
            $this->setFlash('error', (string) ($result['error'] ?? 'Submission failed.'));
        }
        $this->redirect('/admin/disbursement/queue');
    }

    public function verify($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        [$actorId, $actorRole] = $this->actor();
        $geoLat = isset($_POST['geo_lat']) && is_numeric($_POST['geo_lat']) ? (float) $_POST['geo_lat'] : null;
        $geoLng = isset($_POST['geo_lng']) && is_numeric($_POST['geo_lng']) ? (float) $_POST['geo_lng'] : null;
        $geoAcc = isset($_POST['geo_accuracy_m']) && is_numeric($_POST['geo_accuracy_m']) ? (float) $_POST['geo_accuracy_m'] : null;

        $result = $this->service()->verify(
            (int) $id,
            $actorId,
            $actorRole,
            $this->tenant(),
            $geoLat,
            $geoLng,
            $geoAcc,
            trim((string) ($_POST['geo_note'] ?? ''))
        );
        $this->flashResult($result, 'Request verified and sent to checker-1.');
        $this->redirect('/admin/disbursement/queue');
    }

    public function approve($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        [$actorId, $actorRole] = $this->actor();
        $result = $this->service()->approve(
            (int) $id,
            $actorId,
            $actorRole,
            $this->tenant(),
            trim((string) ($_POST['note'] ?? ''))
        );
        $this->flashResult($result, 'Approval recorded.');
        $this->redirect('/admin/disbursement/queue');
    }

    public function decide($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        [$actorId, $actorRole] = $this->actor();
        $result = $this->service()->decide(
            (int) $id,
            $actorId,
            $actorRole,
            $this->tenant(),
            (string) ($_POST['decision'] ?? ''),
            trim((string) ($_POST['note'] ?? ''))
        );
        $this->flashResult($result, 'Decision recorded.');
        $this->redirect('/admin/disbursement/queue');
    }

    public function release($id)
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        [$actorId, $actorRole] = $this->actor();
        $result = $this->service()->release(
            (int) $id,
            $actorId,
            $actorRole,
            $this->tenant(),
            trim((string) ($_POST['utr_ref'] ?? ''))
        );
        $this->flashResult($result, 'Bank release recorded (UTR). The linked bill is now marked paid.');
        $this->redirect('/admin/disbursement/queue');
    }

    /** @param array{success?:bool,error?:string} $result */
    private function flashResult(array $result, string $successMessage): void
    {
        if (!empty($result['success'])) {
            $this->setFlash('success', $successMessage);
        } else {
            $this->setFlash('error', (string) ($result['error'] ?? 'Action failed.'));
        }
    }
}
