<?php

namespace App\Services;

use App\Core\Database\Database;

/**
 * DisbursementService — dual-approval contractor disbursement workflow.
 *
 * Implements docs/DISBURSEMENT_DESIGN.md Phase B core: maker submits from
 * an approved RA bill + photo-verified milestone, site verifies with
 * geo/photo evidence, finance checkers approve by amount band, and a
 * segregated releaser records the bank UTR (bank payment itself happens
 * outside this system; releases are immutable records).
 */
class DisbursementService
{
    private const LIVE_STATUSES = ['submitted', 'verified', 'pending_checker1', 'pending_checker2', 'approved_for_payment', 'released'];
    private const MAKER_ROLES = ['project_manager', 'construction_director', 'admin', 'super_admin'];
    private const VERIFY_ROLES = ['project_manager', 'construction_director', 'admin', 'super_admin'];
    private const CHECKER1_ROLES = ['finance_manager', 'senior_accountant', 'accountant', 'finance_head', 'cfo', 'admin', 'super_admin'];
    private const CHECKER2_ROLES = ['finance_head', 'cfo', 'finance_director'];
    private const FINAL_ROLES = ['cfo', 'super_admin'];
    private const RELEASER_ROLES = ['accountant', 'finance_manager', 'senior_accountant'];
    private const DEFAULT_BAND_A_MAX = 100000.0;
    private const DEFAULT_BAND_B_MAX = 500000.0;
    private const GEO_TOLERANCE_M = 500.0;

    public function __construct(private Database $db)
    {
    }

    private function configFloat(string $key, float $default): float
    {
        try {
            $row = $this->db->fetchOne(
                "SELECT config_value FROM service_configs WHERE service_name = 'disbursement' AND config_key = ? LIMIT 1",
                [$key]
            );
            $v = $row['config_value'] ?? null;
            return ($v !== null && is_numeric($v) && (float) $v > 0) ? (float) $v : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    private function bandFor(float $net, bool $geoForcedC): string
    {
        if ($geoForcedC) {
            return 'C';
        }
        if ($net <= $this->configFloat('band_a_max', self::DEFAULT_BAND_A_MAX)) {
            return 'A';
        }
        if ($net <= $this->configFloat('band_b_max', self::DEFAULT_BAND_B_MAX)) {
            return 'B';
        }
        return 'C';
    }

    private function transition(int $requestId, ?string $from, string $to, string $action, int $actorId, string $actorRole, int $tenantId, string $note = ''): void
    {
        $this->db->insert('disbursement_transitions', [
            'tenant_id' => $tenantId,
            'disbursement_id' => $requestId,
            'from_status' => $from,
            'to_status' => $to,
            'action' => $action,
            'actor_id' => $actorId,
            'actor_role' => $actorRole !== '' ? $actorRole : null,
            'note' => $note !== '' ? mb_substr($note, 0, 1000) : null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    private function liveGrossForWorkOrder(int $workOrderId, int $tenantId, ?int $excludeRequestId = null): float
    {
        $statusPlaceholders = implode(',', array_fill(0, count(self::LIVE_STATUSES), '?'));
        $params = array_merge([$workOrderId, $tenantId], self::LIVE_STATUSES);
        $sql = "SELECT COALESCE(SUM(gross_amount), 0) AS s FROM disbursement_requests
                WHERE work_order_id = ? AND tenant_id = ? AND status IN ({$statusPlaceholders})";
        if ($excludeRequestId !== null) {
            $sql .= " AND id <> ?";
            $params[] = $excludeRequestId;
        }
        return (float) ($this->db->fetchOne($sql, $params)['s'] ?? 0);
    }

    /**
     * Submit a disbursement request from an approved RA bill with milestone evidence.
     * Reuses a 'returned' row for the same progress (cycle increment) when present.
     *
     * @return array{success: bool, error?: string, id?: int, status?: string, reused?: bool}
     */
    public function submit(int $billId, int $progressId, int $makerId, string $makerRole, int $tenantId): array
    {
        if (!in_array($makerRole, self::MAKER_ROLES, true)) {
            return ['success' => false, 'error' => 'Role not allowed to submit disbursement requests.'];
        }
        $bill = $this->db->fetchOne(
            "SELECT b.id, b.work_order_id, b.gross_amount, b.retention_amount, b.tds_amount, b.net_payable_amount, b.status, b.bill_number,
                    wo.retention_pct, wo.tds_pct, wo.contract_amount, wo.contractor_name, wo.contractor_pan, wo.contractor_gstin, wo.colony_id
             FROM contractor_bills b
             JOIN construction_work_orders wo ON wo.id = b.work_order_id
             WHERE b.id = ? AND b.tenant_id = ? LIMIT 1",
            [$billId, $tenantId]
        );
        if (!$bill) {
            return ['success' => false, 'error' => 'Bill not found.'];
        }
        if (($bill['status'] ?? '') !== 'approved') {
            return ['success' => false, 'error' => 'Only approved bills can enter disbursement (current: ' . (string) ($bill['status'] ?? '?') . ').'];
        }

        $progress = $this->db->fetchOne(
            "SELECT id, colony_id, plot_id, stage, progress_pct, photo_path, contractor_name
             FROM construction_progress WHERE id = ? AND tenant_id = ? LIMIT 1",
            [$progressId, $tenantId]
        );
        if (!$progress) {
            return ['success' => false, 'error' => 'Evidence progress row not found.'];
        }
        if ((int) ($progress['colony_id'] ?? 0) !== (int) ($bill['colony_id'] ?? 0)) {
            return ['success' => false, 'error' => 'Evidence colony does not match the bill work order colony.'];
        }
        if (trim((string) ($progress['photo_path'] ?? '')) === '') {
            return ['success' => false, 'error' => 'Evidence milestone has no site photo — attach one before submitting.'];
        }
        // Strongest evidence binding available in schema (construction_progress
        // has no work_order_id): contractor name must not contradict the bill's
        // work order when both sides record one.
        $progressContractor = trim((string) ($progress['contractor_name'] ?? ''));
        $billContractor = trim((string) ($bill['contractor_name'] ?? ''));
        if ($progressContractor !== '' && $billContractor !== '' && strcasecmp($progressContractor, $billContractor) !== 0) {
            return ['success' => false, 'error' => 'Evidence contractor ("' . $progressContractor . '") does not match the bill work order contractor ("' . $billContractor . '").'];
        }

        $gross = round((float) ($bill['gross_amount'] ?? 0), 2);
        $retention = round($gross * (float) ($bill['retention_pct'] ?? 5) / 100, 2);
        $tds = round($gross * (float) ($bill['tds_pct'] ?? 1) / 100, 2);
        $net = round($gross - $retention - $tds, 2);
        if (abs($net - (float) ($bill['net_payable_amount'] ?? 0)) > 0.01) {
            return ['success' => false, 'error' => 'Recomputed retention/TDS does not reconcile with the bill (expected net ₹' . number_format((float) ($bill['net_payable_amount'] ?? 0), 2) . ').'];
        }

        $contract = (float) ($bill['contract_amount'] ?? 0);
        if ($contract > 0 && $this->liveGrossForWorkOrder((int) $bill['work_order_id'], $tenantId) + $gross > $contract + 0.01) {
            return ['success' => false, 'error' => 'Cumulative gross would exceed the work order contract amount.'];
        }

        $existing = $this->db->fetchOne(
            "SELECT id, status, request_cycle, requested_by FROM disbursement_requests
             WHERE tenant_id = ? AND construction_progress_id = ? AND status NOT IN ('rejected','cancelled','released')
             ORDER BY id DESC LIMIT 1",
            [$tenantId, $progressId]
        );
        $isResubmit = $existing && ($existing['status'] ?? '') === 'returned';
        if ($existing && !$isResubmit) {
            return ['success' => false, 'error' => 'A live disbursement already exists for this milestone evidence (request #' . (int) $existing['id'] . ').'];
        }
        if ($isResubmit && (int) ($existing['requested_by'] ?? 0) !== $makerId) {
            return ['success' => false, 'error' => 'Only the original maker can resubmit a returned request.'];
        }

        $cycle = $isResubmit ? ((int) ($existing['request_cycle'] ?? 1) + 1) : 1;
        $idem = hash('sha256', implode('|', [$tenantId, $makerId, $progressId, $cycle, $gross]));
        $band = $this->bandFor($net, false);
        $pdo = $this->db->getConnection();

        try {
            $pdo->beginTransaction();

            // Authoritative guards inside the transaction (TOCTOU-safe):
            // lock the work-order row, fail closed on a missing contract
            // amount, one live request per bill, ceiling re-check.
            $lockStmt = $pdo->prepare("SELECT contract_amount FROM construction_work_orders WHERE id = ? AND tenant_id = ? FOR UPDATE");
            $lockStmt->execute([(int) $bill['work_order_id'], $tenantId]);
            $lockedContract = (float) ($lockStmt->fetchColumn() ?: 0);
            if ($lockedContract <= 0) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'Work order has no contract amount recorded — disbursement cannot be ceiling-checked.'];
            }
            $livePlaceholders = implode(',', array_fill(0, count(self::LIVE_STATUSES), '?'));
            $liveBillStmt = $pdo->prepare(
                "SELECT id FROM disbursement_requests
                 WHERE tenant_id = ? AND contractor_bill_id = ? AND status IN ({$livePlaceholders}) AND id <> ? LIMIT 1"
            );
            $liveBillStmt->execute(array_merge([$tenantId, $billId], self::LIVE_STATUSES, [$isResubmit ? (int) $existing['id'] : 0]));
            $liveForBillRow = $liveBillStmt->fetchColumn();
            if ($liveForBillRow !== false) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'This bill already has a live disbursement request (#' . (int) $liveForBillRow . ').'];
            }
            if ($this->liveGrossForWorkOrder((int) $bill['work_order_id'], $tenantId, $isResubmit ? (int) $existing['id'] : null) + $gross > $lockedContract + 0.01) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'Cumulative gross would exceed the work order contract amount.'];
            }

            if ($isResubmit) {
                $requestId = (int) $existing['id'];
                $stmt = $pdo->prepare(
                    "UPDATE disbursement_requests
                     SET status = 'submitted', request_cycle = ?, idempotency_key = ?,
                         gross_amount = ?, retention_amount = ?, tds_amount = ?, net_payable_amount = ?,
                         contractor_bill_id = ?, work_order_id = ?, threshold_band = ?, required_checker2 = ?, is_band_c = 0,
                         requested_by = ?, requested_at = NOW(),
                         verified_by = NULL, verified_at = NULL,
                         checker1_by = NULL, checker1_at = NULL, checker1_note = NULL,
                         checker2_by = NULL, checker2_at = NULL, checker2_note = NULL,
                         final_by = NULL, final_at = NULL, final_note = NULL,
                         return_reason = NULL, evidence_photo_path = NULL, evidence_photo_sha256 = NULL,
                         geo_lat = NULL, geo_lng = NULL, geo_accuracy_m = NULL, geo_distance_m = NULL, geo_note = NULL
                     WHERE id = ? AND tenant_id = ? AND status = 'returned'"
                );
                $stmt->execute([$cycle, $idem, $gross, $retention, $tds, $net, $billId, (int) $bill['work_order_id'], $band, $band === 'A' ? 0 : 1, $makerId, $requestId, $tenantId]);
                if ($stmt->rowCount() === 0) {
                    $pdo->rollBack();
                    return ['success' => false, 'error' => 'Returned request changed concurrently — reload and retry.'];
                }
                $this->transition($requestId, 'returned', 'submitted', 'submit', $makerId, $makerRole, $tenantId, 'Resubmitted after return (cycle ' . $cycle . ')');
                $pdo->commit();
                return ['success' => true, 'id' => $requestId, 'status' => 'submitted', 'reused' => true];
            }

            $stmt = $pdo->prepare(
                "INSERT INTO disbursement_requests
                 (tenant_id, disbursement_ref, idempotency_key, request_cycle, construction_progress_id,
                  work_order_id, contractor_bill_id, colony_id, plot_id, stage, progress_pct_snapshot,
                  gross_amount, retention_amount, tds_amount, net_payable_amount,
                  payee_name, payee_pan, payee_gstin, threshold_band, required_checker2, status,
                  requested_by, requested_at)
                 VALUES (?, '', ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'submitted', ?, NOW())"
            );
            $stmt->execute([
                $tenantId, $idem, $progressId, (int) $bill['work_order_id'], $billId,
                (int) ($bill['colony_id'] ?? 0), !empty($progress['plot_id']) ? (int) $progress['plot_id'] : null,
                (string) ($progress['stage'] ?? ''), $progress['progress_pct'] ?? null,
                $gross, $retention, $tds, $net,
                mb_substr((string) ($bill['contractor_name'] ?? ''), 0, 255),
                $bill['contractor_pan'] ?? null, $bill['contractor_gstin'] ?? null,
                $band, $band === 'A' ? 0 : 1, $makerId,
            ]);
            $requestId = (int) $pdo->lastInsertId();
            $ref = 'DISB-' . date('Y') . '-' . str_pad((string) $requestId, 6, '0', STR_PAD_LEFT);
            $upd = $pdo->prepare("UPDATE disbursement_requests SET disbursement_ref = ? WHERE id = ? AND tenant_id = ?");
            $upd->execute([$ref, $requestId, $tenantId]);
            $this->transition($requestId, null, 'submitted', 'submit', $makerId, $makerRole, $tenantId);
            $pdo->commit();
            return ['success' => true, 'id' => $requestId, 'status' => 'submitted', 'reused' => false];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // Idempotent replay: same key already exists -> return that request.
            $again = $this->db->fetchOne(
                "SELECT id, status FROM disbursement_requests WHERE tenant_id = ? AND idempotency_key = ? LIMIT 1",
                [$tenantId, $idem]
            );
            if ($again) {
                return ['success' => true, 'id' => (int) $again['id'], 'status' => (string) $again['status'], 'reused' => true];
            }
            error_log('DisbursementService::submit failed: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Submission failed. Please retry; if it persists, contact the finance desk.'];
        }
    }

    private function colonyCentroid(int $colonyId, int $tenantId): ?array
    {
        $row = $this->db->fetchOne("SELECT latitude, longitude FROM colonies WHERE id = ? AND tenant_id = ? LIMIT 1", [$colonyId, $tenantId]);
        if (!$row || $row['latitude'] === null || $row['longitude'] === null) {
            return null;
        }
        return [(float) $row['latitude'], (float) $row['longitude']];
    }

    private function distanceM(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Site verification: photo evidence + geo capture (CAS from submitted).
     * @return array{success: bool, error?: string, status?: string}
     */
    public function verify(int $requestId, int $actorId, string $actorRole, int $tenantId, ?float $geoLat, ?float $geoLng, ?float $geoAcc, string $geoNote = ''): array
    {
        if (!in_array($actorRole, self::VERIFY_ROLES, true)) {
            return ['success' => false, 'error' => 'Role not allowed to verify disbursements.'];
        }
        $req = $this->db->fetchOne("SELECT * FROM disbursement_requests WHERE id = ? AND tenant_id = ? LIMIT 1", [$requestId, $tenantId]);
        if (!$req) {
            return ['success' => false, 'error' => 'Request not found.'];
        }
        if (($req['status'] ?? '') !== 'submitted') {
            return ['success' => false, 'error' => 'Request is not awaiting verification (status: ' . (string) ($req['status'] ?? '?') . ').'];
        }
        if ((int) ($req['requested_by'] ?? 0) === $actorId) {
            return ['success' => false, 'error' => 'Maker cannot verify their own request.'];
        }
        if (empty($req['construction_progress_id'])) {
            return ['success' => false, 'error' => 'Request has no linked milestone evidence.'];
        }
        $progress = $this->db->fetchOne(
            "SELECT photo_path FROM construction_progress WHERE id = ? AND tenant_id = ? LIMIT 1",
            [(int) $req['construction_progress_id'], $tenantId]
        );
        $photoPath = (string) ($progress['photo_path'] ?? '');
        if ($photoPath === '') {
            return ['success' => false, 'error' => 'Verification blocked: no site photo on the linked milestone.'];
        }
        $storageBase = realpath(dirname(__DIR__, 2) . '/storage/app');
        $file = $storageBase !== false ? realpath($storageBase . '/' . ltrim($photoPath, '/')) : false;
        if ($file === false || $storageBase === false || !str_starts_with($file, rtrim($storageBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) || !is_file($file)) {
            return ['success' => false, 'error' => 'Verification blocked: site photo file is missing.'];
        }
        $sha = hash_file('sha256', $file);
        if ($sha === false) {
            return ['success' => false, 'error' => 'Could not hash evidence photo.'];
        }

        if ($geoAcc !== null && $geoAcc > 1000) {
            return ['success' => false, 'error' => 'GPS accuracy too poor (' . round($geoAcc) . 'm) — capture a tighter fix before verifying.'];
        }

        $band = (string) ($req['threshold_band'] ?? 'A');
        $distanceM = null;
        $forcedC = false;
        if ($geoLat !== null && $geoLng !== null && abs($geoLat) <= 90 && abs($geoLng) <= 180) {
            $centroid = $this->colonyCentroid((int) $req['colony_id'], $tenantId);
            if ($centroid !== null) {
                $distanceM = $this->distanceM($geoLat, $geoLng, $centroid[0], $centroid[1]);
                if ($distanceM > self::GEO_TOLERANCE_M) {
                    $forcedC = true;
                }
            } elseif ($band !== 'A') {
                return ['success' => false, 'error' => 'Colony has no recorded coordinates — Band B/C verification cannot be geo-checked.'];
            }
        } elseif ($band !== 'A') {
            return ['success' => false, 'error' => 'GPS coordinates are required to verify Band B/C requests.'];
        }
        if ($forcedC) {
            $band = 'C';
        }

        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            // Duplicate-evidence check inside the transaction, tenant-wide
            // (same photo hash must never verify two requests in a tenant).
            $dupStmt = $pdo->prepare(
                "SELECT id FROM disbursement_requests
                 WHERE tenant_id = ? AND evidence_photo_sha256 = ? AND id <> ? LIMIT 1 FOR UPDATE"
            );
            $dupStmt->execute([$tenantId, $sha, $requestId]);
            $dupId = $dupStmt->fetchColumn();
            if ($dupId !== false) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'Same photo already used for request #' . (int) $dupId . ' in this tenant — duplicate evidence blocked.'];
            }
            $stmt = $pdo->prepare(
                "UPDATE disbursement_requests
                 SET status = 'pending_checker1', verified_by = ?, verified_at = NOW(),
                     evidence_photo_path = ?, evidence_photo_sha256 = ?,
                     geo_lat = ?, geo_lng = ?, geo_accuracy_m = ?, geo_distance_m = ?, geo_note = ?,
                     threshold_band = ?, required_checker2 = ?, is_band_c = ?
                 WHERE id = ? AND tenant_id = ? AND status = 'submitted'"
            );
            $stmt->execute([
                $actorId, $photoPath, $sha, $geoLat, $geoLng, $geoAcc,
                $distanceM !== null ? round($distanceM, 1) : null,
                $geoNote !== '' ? mb_substr($geoNote, 0, 500) : null,
                $band, $band === 'A' ? 0 : 1, $forcedC ? 1 : (int) ($req['is_band_c'] ?? 0),
                $requestId, $tenantId,
            ]);
            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'Request changed concurrently — reload and retry.'];
            }
            $this->transition($requestId, 'submitted', 'pending_checker1', 'verify', $actorId, $actorRole, $tenantId, $forcedC ? 'Geo override: distance ' . round((float) $distanceM) . 'm > ' . (int) self::GEO_TOLERANCE_M . 'm — forced Band C' : '');
            $pdo->commit();
            return ['success' => true, 'status' => 'pending_checker1'];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('DisbursementService::verify failed: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Verification failed. Please retry; if it persists, contact the finance desk.'];
        }
    }

    /**
     * Checker approvals by current state + band snapshot.
     * Band A: checker1 -> approved_for_payment. Band B: checker1 -> pending_checker2 -> approved.
     * Band C: checker1 -> pending_checker2 -> checker2 (records, stays) -> final -> approved.
     * @return array{success: bool, error?: string, status?: string}
     */
    public function approve(int $requestId, int $actorId, string $actorRole, int $tenantId, string $note = ''): array
    {
        $req = $this->db->fetchOne("SELECT * FROM disbursement_requests WHERE id = ? AND tenant_id = ? LIMIT 1", [$requestId, $tenantId]);
        if (!$req) {
            return ['success' => false, 'error' => 'Request not found.'];
        }
        $status = (string) ($req['status'] ?? '');
        $band = (string) ($req['threshold_band'] ?? 'A');
        $isC = ((int) ($req['is_band_c'] ?? 0) === 1) || $band === 'C';
        $priorIds = array_filter([
            (int) ($req['requested_by'] ?? 0),
            (int) ($req['verified_by'] ?? 0),
            (int) ($req['checker1_by'] ?? 0),
            (int) ($req['checker2_by'] ?? 0),
            (int) ($req['final_by'] ?? 0),
        ]);
        if (in_array($actorId, $priorIds, true)) {
            return ['success' => false, 'error' => 'Maker/checker segregation: you have already acted on this request.'];
        }

        if ($status === 'pending_checker1') {
            if (!in_array($actorRole, self::CHECKER1_ROLES, true)) {
                return ['success' => false, 'error' => 'Role not allowed for checker-1 approval.'];
            }
            $to = ($band === 'A') ? 'approved_for_payment' : 'pending_checker2';
            $guardFn = $to === 'approved_for_payment'
                ? fn (): ?string => $this->ceilingGuardLocked($req, $tenantId)
                : null;
            $result = $this->casTransition($requestId, $tenantId, $status,
                "checker1_by = ?, checker1_at = NOW(), checker1_note = ?, status = ?",
                [$actorId, $note !== '' ? mb_substr($note, 0, 1000) : null, $to],
                null, $to, 'checker1_approve', $actorId, $actorRole, $note, $guardFn);
            if (!$result['ok']) {
                return ['success' => false, 'error' => $result['error'] ?? 'Request changed concurrently — reload and retry.'];
            }
            return ['success' => true, 'status' => $to];
        }

        if ($status === 'pending_checker2' && empty($req['checker2_by'])) {
            if (!in_array($actorRole, self::CHECKER2_ROLES, true)) {
                return ['success' => false, 'error' => 'Role not allowed for checker-2 approval.'];
            }
            if ((float) ($req['geo_distance_m'] ?? 0) > self::GEO_TOLERANCE_M && trim($note) === '') {
                return ['success' => false, 'error' => 'Geo override distance requires a checker-2 note explaining acceptance.'];
            }
            $to = $isC ? 'pending_checker2' : 'approved_for_payment';
            $guardFn = !$isC
                ? fn (): ?string => $this->ceilingGuardLocked($req, $tenantId)
                : null;
            $result = $this->casTransition($requestId, $tenantId, $status,
                "checker2_by = ?, checker2_at = NOW(), checker2_note = ?, status = ?",
                [$actorId, $note !== '' ? mb_substr($note, 0, 1000) : null, $to],
                'checker2_by IS NULL', $to, 'checker2_approve', $actorId, $actorRole, $note, $guardFn);
            if (!$result['ok']) {
                return ['success' => false, 'error' => $result['error'] ?? 'Request changed concurrently — reload and retry.'];
            }
            return ['success' => true, 'status' => $to];
        }

        if ($status === 'pending_checker2' && !empty($req['checker2_by'])) {
            // Band C final approval.
            if (!in_array($actorRole, self::FINAL_ROLES, true)) {
                return ['success' => false, 'error' => 'Role not allowed for final approval.'];
            }
            $result = $this->casTransition($requestId, $tenantId, $status,
                "final_by = ?, final_at = NOW(), final_note = ?, status = 'approved_for_payment'",
                [$actorId, $note !== '' ? mb_substr($note, 0, 1000) : null],
                'final_by IS NULL', 'approved_for_payment', 'final_approve', $actorId, $actorRole, $note,
                fn (): ?string => $this->ceilingGuardLocked($req, $tenantId));
            if (!$result['ok']) {
                return ['success' => false, 'error' => $result['error'] ?? 'Request changed concurrently — reload and retry.'];
            }
            return ['success' => true, 'status' => 'approved_for_payment'];
        }

        return ['success' => false, 'error' => 'Request is not awaiting approval (status: ' . $status . ').'];
    }

    private function ceilingGuard(array $req): ?string
    {
        $woId = (int) ($req['work_order_id'] ?? 0);
        $contract = (float) ($req['_contract_amount'] ?? 0);
        if ($contract <= 0 && $woId > 0) {
            $wo = $this->db->fetchOne(
                "SELECT contract_amount FROM construction_work_orders WHERE id = ? AND tenant_id = ? LIMIT 1",
                [$woId, (int) ($req['tenant_id'] ?? 1)]
            );
            $contract = (float) ($wo['contract_amount'] ?? 0);
        }
        if ($contract <= 0) {
            // Fail closed: a money approval without a verifiable contract
            // ceiling must not pass silently.
            return 'Work order contract amount is missing — cumulative ceiling cannot be verified.';
        }
        $live = $this->liveGrossForWorkOrder($woId, (int) ($req['tenant_id'] ?? 1), (int) ($req['id'] ?? 0));
        if ($live + (float) ($req['gross_amount'] ?? 0) > $contract + 0.01) {
            return 'Cumulative gross would exceed the work order contract amount at final approval.';
        }
        return null;
    }

    private function cas(int $requestId, int $tenantId, string $fromStatus, string $setSql, array $params, ?string $extraWhere = null): bool
    {
        $sql = "UPDATE disbursement_requests SET {$setSql} WHERE id = ? AND tenant_id = ? AND status = ?";
        if ($extraWhere !== null) {
            $sql .= " AND {$extraWhere}";
        }
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute(array_merge($params, [$requestId, $tenantId, $fromStatus]));
        return $stmt->rowCount() === 1;
    }

    /**
     * CAS transition + audit row in ONE transaction (state and trail can
     * never diverge). Returns false when the CAS loses a race.
     * $extraWhere/$setSql are internal literals only — never user input.
     */
    /**
     * @param null|callable():?string $guard Optional in-transaction guard
     *        (runs after beginTransaction, before CAS; return error string
     *        to abort). Used to re-check the contract ceiling under the
     *        work-order row lock on transitions into approved_for_payment.
     * @return array{ok:bool,error:?string}
     */
    private function casTransition(int $requestId, int $tenantId, string $fromStatus, string $setSql, array $params, ?string $extraWhere, string $toStatus, string $action, int $actorId, string $actorRole, string $note, ?callable $guard = null): array
    {
        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            if ($guard !== null) {
                $guardError = $guard();
                if ($guardError !== null) {
                    $pdo->rollBack();
                    return ['ok' => false, 'error' => $guardError];
                }
            }
            if (!$this->cas($requestId, $tenantId, $fromStatus, $setSql, $params, $extraWhere)) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Request changed concurrently — reload and retry.'];
            }
            $this->transition($requestId, $fromStatus, $toStatus, $action, $actorId, $actorRole, $tenantId, $note);
            $pdo->commit();
            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('DisbursementService::casTransition failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Action failed. Please retry; if it persists, contact the finance desk.'];
        }
    }

    /** In-transaction ceiling re-check under the work-order row lock. */
    private function ceilingGuardLocked(array $req, int $tenantId): ?string
    {
        $pdo = $this->db->getConnection();
        $stmt = $pdo->prepare("SELECT contract_amount FROM construction_work_orders WHERE id = ? AND tenant_id = ? FOR UPDATE");
        $stmt->execute([(int) ($req['work_order_id'] ?? 0), $tenantId]);
        $stmt->fetchColumn();
        return $this->ceilingGuard($req);
    }

    /**
     * Return to maker for correction (checker stages only), or reject outright.
     * @return array{success: bool, error?: string, status?: string}
     */
    public function decide(int $requestId, int $actorId, string $actorRole, int $tenantId, string $decision, string $note): array
    {
        if (!in_array($decision, ['return', 'reject'], true)) {
            return ['success' => false, 'error' => 'Invalid decision.'];
        }
        if (trim($note) === '') {
            return ['success' => false, 'error' => 'A note is required to return or reject.'];
        }
        $req = $this->db->fetchOne("SELECT * FROM disbursement_requests WHERE id = ? AND tenant_id = ? LIMIT 1", [$requestId, $tenantId]);
        if (!$req) {
            return ['success' => false, 'error' => 'Request not found.'];
        }
        $status = (string) ($req['status'] ?? '');
        $allowedFrom = $decision === 'return'
            ? ['pending_checker1', 'pending_checker2']
            : ['submitted', 'verified', 'pending_checker1', 'pending_checker2'];
        if (!in_array($status, $allowedFrom, true)) {
            return ['success' => false, 'error' => 'Cannot ' . $decision . ' from status ' . $status . '.'];
        }
        $priorIds = array_filter([
            (int) ($req['requested_by'] ?? 0),
            (int) ($req['verified_by'] ?? 0),
            (int) ($req['checker1_by'] ?? 0),
            (int) ($req['checker2_by'] ?? 0),
            (int) ($req['final_by'] ?? 0),
        ]);
        if (in_array($actorId, $priorIds, true)) {
            return ['success' => false, 'error' => 'Anyone who already acted on this request cannot return or reject it.'];
        }
        // Stage-appropriate role gate (return/reject is an approval-grade act).
        $allowedRoles = match (true) {
            $status === 'submitted', $status === 'verified' => self::VERIFY_ROLES,
            $status === 'pending_checker1' => self::CHECKER1_ROLES,
            empty($req['checker2_by']) => self::CHECKER2_ROLES,
            default => self::FINAL_ROLES,
        };
        if (!in_array($actorRole, $allowedRoles, true)) {
            return ['success' => false, 'error' => 'Role not allowed to return/reject at this stage.'];
        }
        $to = $decision === 'return' ? 'returned' : 'rejected';
        $col = $decision === 'return' ? 'return_reason' : 'rejection_reason';
        $result = $this->casTransition($requestId, $tenantId, $status, "{$col} = ?, status = ?", [mb_substr(trim($note), 0, 1000), $to], null, $to, $decision === 'return' ? 'return' : 'reject', $actorId, $actorRole, $note);
        if (!$result['ok']) {
            return ['success' => false, 'error' => $result['error'] ?? 'Request changed concurrently — reload and retry.'];
        }
        return ['success' => true, 'status' => $to];
    }

    /**
     * Record the bank release (UTR) — segregated releaser, single transaction:
     * release row + contractor bill mirror update + trail. Never auto-reversed.
     * @return array{success: bool, error?: string, status?: string}
     */
    public function release(int $requestId, int $actorId, string $actorRole, int $tenantId, string $utr): array
    {
        if (!in_array($actorRole, self::RELEASER_ROLES, true)) {
            return ['success' => false, 'error' => 'Role not allowed to record releases.'];
        }
        $utr = trim($utr);
        if ($utr === '') {
            return ['success' => false, 'error' => 'Bank UTR/reference is required.'];
        }
        $req = $this->db->fetchOne("SELECT * FROM disbursement_requests WHERE id = ? AND tenant_id = ? LIMIT 1", [$requestId, $tenantId]);
        if (!$req) {
            return ['success' => false, 'error' => 'Request not found.'];
        }
        if (($req['status'] ?? '') !== 'approved_for_payment') {
            return ['success' => false, 'error' => 'Request is not approved for payment (status: ' . (string) ($req['status'] ?? '?') . ').'];
        }
        $priorIds = array_filter([
            (int) ($req['requested_by'] ?? 0), (int) ($req['verified_by'] ?? 0),
            (int) ($req['checker1_by'] ?? 0), (int) ($req['checker2_by'] ?? 0), (int) ($req['final_by'] ?? 0),
        ]);
        if (in_array($actorId, $priorIds, true)) {
            return ['success' => false, 'error' => 'Releaser must differ from maker and all approvers.'];
        }

        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "INSERT INTO disbursement_releases (tenant_id, disbursement_id, amount, utr_ref, released_by, released_at)
                 VALUES (?, ?, ?, ?, ?, NOW())"
            );
            $stmt->execute([$tenantId, $requestId, (float) ($req['net_payable_amount'] ?? 0), mb_substr($utr, 0, 100), $actorId]);

            if (!empty($req['contractor_bill_id'])) {
                $upd = $pdo->prepare(
                    "UPDATE contractor_bills
                     SET paid_amount = ?, payment_ref = ?, paid_at = NOW(), status = 'paid', updated_at = NOW()
                     WHERE id = ? AND tenant_id = ? AND status = 'approved'"
                );
                $upd->execute([(float) ($req['net_payable_amount'] ?? 0), mb_substr($utr, 0, 100), (int) $req['contractor_bill_id'], $tenantId]);
                if ($upd->rowCount() !== 1) {
                    throw new \RuntimeException('Linked bill is no longer approved — release aborted.');
                }
            }

            $cas = $pdo->prepare(
                "UPDATE disbursement_requests SET status = 'released' WHERE id = ? AND tenant_id = ? AND status = 'approved_for_payment'"
            );
            $cas->execute([$requestId, $tenantId]);
            if ($cas->rowCount() !== 1) {
                throw new \RuntimeException('Request changed concurrently — release aborted.');
            }
            $this->transition($requestId, 'approved_for_payment', 'released', 'record_release', $actorId, $actorRole, $tenantId, 'UTR ' . $utr);
            $pdo->commit();
            return ['success' => true, 'status' => 'released'];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (stripos($e->getMessage(), 'Duplicate entry') !== false) {
                return ['success' => false, 'error' => 'Duplicate UTR or release already recorded for this request.'];
            }
            error_log('DisbursementService::release failed: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Release failed. Please retry; if it persists, contact the finance desk.'];
        }
    }
}
