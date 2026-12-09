<?php

namespace App\Services\Land;

use PDO;
use RuntimeException;

/**
 * LandDocumentIntakeService — Phase 1 land document intake (2026-12-09).
 *
 * Flow: admin uploads a land document (evidence file) -> a
 * document_extraction_jobs row is queued -> a draft extraction JSON is
 * attached (agent-assisted via CLI now; real engine later) -> admin reviews,
 * cross-check warnings are shown, draft can be corrected manually ->
 * Approve & Apply creates DRAFT money rows only
 * (farmer_transactions.status='pending', never 'completed', so totals that
 * count only completed rows are untouched) and/or a Bhulekh record in
 * 'parsed' state (never 'verified'). Promotion stays on existing desks.
 *
 * No schema migration: document_extraction_jobs.document_type is a strict
 * ENUM, so payment_register maps to 'other' and the real kind lives in
 * metadata.kind; applied state lives in metadata.applied. Every query is
 * tenant-explicit. Apply is idempotent twice over: the metadata.applied
 * stamp (checked under SELECT ... FOR UPDATE) and a per-entry
 * reference_number token pre-check.
 */
class LandDocumentIntakeService
{
    use \App\Traits\ServiceTenantTrait;

    public const KINDS = ['payment_register', 'khatauni'];

    /** Intake kind -> document_extraction_jobs.document_type ENUM value. */
    private const TYPE_MAP = [
        'payment_register' => 'other',
        'khatauni' => 'khata_certificate',
    ];

    private const PAYMENT_METHODS = ['NEFT', 'RTGS', 'CHEQUE', 'ONLINE', 'CASH', 'UPI', 'OTHER'];
    private const PAYERS = ['APS', 'AR HOMES', 'LAND_MANAGER', 'OTHER'];
    private const TXN_TYPES = ['payment', 'advance'];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** CLI: explicit tenant (TenantContext defaults to 1 without HTTP). */
    public function useTenant(int $tenantId): void
    {
        if ($tenantId > 0) {
            $this->_serviceTenantId = $tenantId;
        }
    }

    public function colonyOwned(int $colonyId): bool
    {
        if ($colonyId <= 0) {
            return false;
        }
        $st = $this->pdo->prepare("SELECT 1 FROM colonies WHERE id = ? AND tenant_id = ? LIMIT 1");
        $st->execute([$colonyId, $this->tenantId()]);
        return $st->fetchColumn() !== false;
    }

    private function metaOf(array $row): array
    {
        $m = json_decode((string)($row['metadata'] ?? ''), true);
        return is_array($m) ? $m : [];
    }

    private function draftOf(array $row): ?array
    {
        if (!isset($row['extracted_data']) || trim((string)$row['extracted_data']) === '') {
            return null;
        }
        $d = json_decode((string)$row['extracted_data'], true);
        return is_array($d) ? $d : null;
    }

    private static function draftHash(array $draft): string
    {
        return hash('sha256', (string)json_encode($draft, JSON_UNESCAPED_UNICODE));
    }

    private static function normName(string $name): string
    {
        return mb_strtolower(trim($name));
    }

    /** Entry apply flag: false / 0 / '0' / 'false' sab "mat lagao" maane jayenge. */
    private function willApply(array $entry): bool
    {
        $a = $entry['apply'] ?? true;
        if ($a === false || $a === 0 || $a === '0') {
            return false;
        }
        return !(is_string($a) && strtolower(trim($a)) === 'false');
    }

    private function truthyFlag(mixed $v): bool
    {
        if ($v === true || $v === 1 || $v === '1') {
            return true;
        }
        return is_string($v) && strtolower(trim($v)) === 'true';
    }

    private function isApplied(array $meta): bool
    {
        return isset($meta['applied']) && is_array($meta['applied']);
    }

    /**
     * Create an intake job (+ evidence row) for an uploaded file.
     * $meta: {kind, colony_id, gata}
     */
    public function createJob(array $meta, string $relPath, string $origName, string $mime, int $size, ?int $userId): int
    {
        $kind = (string)($meta['kind'] ?? '');
        if (!in_array($kind, self::KINDS, true)) {
            throw new RuntimeException('Document kind sahi chuno (payment_register / khatauni).');
        }
        $colonyId = (int)($meta['colony_id'] ?? 0);
        if (!$this->colonyOwned($colonyId)) {
            throw new RuntimeException('Colony iske tenant me nahi mili.');
        }
        $gata = trim((string)($meta['gata'] ?? ''));
        if ($gata !== '' && BhulekhFetchService::normalizeGata($gata) === '0') {
            throw new RuntimeException('Gata number sahi likho (sirf number), ya khaali chhodo.');
        }
        $tid = $this->tenantId();
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare(
                "INSERT INTO land_documents
                    (tenant_id, doc_type, doc_number, uploaded_by, file_path, verification_status, remarks)
                 VALUES (?, ?, ?, ?, ?, 'pending', ?)"
            );
            $st->execute([
                $tid, $kind, $gata !== '' ? 'Gata ' . BhulekhFetchService::normalizeGata($gata) : null,
                $userId, $relPath,
                'Land intake evidence; colony_id=' . $colonyId . ' gata=' . ($gata !== '' ? $gata : '-'),
            ]);
            $landDocId = (int)$this->pdo->lastInsertId();

            $metadata = [
                'kind' => $kind,
                'colony_id' => $colonyId,
                'gata' => $gata,
                'land_document_id' => $landDocId,
            ];
            $st = $this->pdo->prepare(
                "INSERT INTO document_extraction_jobs
                    (tenant_id, document_type, source_type, original_filename, file_path, mime_type, file_size,
                     status, extraction_engine, review_required, metadata, created_by)
                 VALUES (?, ?, 'upload', ?, ?, ?, ?, 'queued', 'mock', 1, ?, ?)"
            );
            $st->execute([
                $tid, self::TYPE_MAP[$kind], $origName, $relPath, $mime, $size,
                (string)json_encode($metadata, JSON_UNESCAPED_UNICODE), $userId,
            ]);
            $jobId = (int)$this->pdo->lastInsertId();
            $this->pdo->commit();
            return $jobId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Tenant-scoped job list (newest first). Colony filter applied in PHP over metadata. */
    public function listJobs(?int $colonyId, int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));
        $st = $this->pdo->prepare(
            "SELECT * FROM document_extraction_jobs WHERE tenant_id = ? AND metadata LIKE ? ORDER BY id DESC LIMIT 200"
        );
        $st->execute([$this->tenantId(), '%"kind"%']);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($colonyId !== null && $colonyId > 0) {
            $rows = array_values(array_filter($rows, function (array $r) use ($colonyId): bool {
                $m = $this->metaOf($r);
                return (int)($m['colony_id'] ?? 0) === $colonyId;
            }));
        }
        return array_slice($rows, 0, $limit);
    }

    public function getJob(int $jobId): ?array
    {
        if ($jobId <= 0) {
            return null;
        }
        $st = $this->pdo->prepare("SELECT * FROM document_extraction_jobs WHERE id = ? AND tenant_id = ? LIMIT 1");
        $st->execute([$jobId, $this->tenantId()]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    private static function validDateOrNull(mixed $v): bool
    {
        if ($v === null || $v === '') {
            return true;
        }
        if (!is_string($v) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) !== 1) {
            return false;
        }
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        return $dt !== false && $dt->format('Y-m-d') === $v;
    }

    /**
     * Pure shape validation of a draft. Returns error strings (empty = valid).
     * No DB access, never guesses missing values (bad date = error, not fix-up).
     */
    public function validateDraft(array $draft): array
    {
        $errors = [];
        $kind = (string)($draft['kind'] ?? '');
        if (!in_array($kind, self::KINDS, true)) {
            $errors[] = 'kind payment_register ya khatauni hona chahiye.';
            return $errors;
        }
        if (!isset($draft['colony_id']) || (int)$draft['colony_id'] <= 0) {
            $errors[] = 'colony_id required hai.';
        }
        $draftGata = trim((string)($draft['gata'] ?? ''));
        if ($draftGata !== '' && BhulekhFetchService::normalizeGata($draftGata) === '0') {
            $errors[] = 'Draft gata number sahi nahi (sirf number likho).';
        }
        if (isset($draft['questions']) && !is_array($draft['questions'])) {
            $errors[] = 'questions array hona chahiye.';
        }

        if ($kind === 'payment_register') {
            $entries = $draft['entries'] ?? null;
            if (!is_array($entries) || $entries === []) {
                $errors[] = 'entries (kam se kam 1 payment entry) required hai.';
                return $errors;
            }
            $seenIds = [];
            foreach ($entries as $i => $e) {
                $at = 'entries[' . $i . ']';
                if (!is_array($e)) {
                    $errors[] = $at . ': object hona chahiye.';
                    continue;
                }
                $entryId = trim((string)($e['entry_id'] ?? ''));
                if ($entryId === '') {
                    $errors[] = $at . ': entry_id required hai.';
                } elseif (isset($seenIds[$entryId])) {
                    $errors[] = $at . ': entry_id "' . $entryId . '" duplicate hai.';
                }
                $seenIds[$entryId] = true;
                $fnameRaw = $e['farmer_name'] ?? null;
                if (!is_scalar($fnameRaw) || trim((string)$fnameRaw) === '') {
                    $errors[] = $at . ' (' . $entryId . '): farmer_name required hai.';
                } elseif (mb_strlen(trim((string)$fnameRaw)) > 255) {
                    $errors[] = $at . ' (' . $entryId . '): farmer_name 255 characters se lamba hai.';
                }
                $amount = $e['amount'] ?? null;
                if (!is_numeric($amount) || (float)$amount <= 0) {
                    $errors[] = $at . ' (' . $entryId . '): amount sahi number (>0) hona chahiye.';
                } elseif ((float)$amount > 9999999999999) {
                    $errors[] = $at . ' (' . $entryId . '): amount zyada bada hai (max Rs 9999999999999).';
                }
                $rawDate = $e['date'] ?? null;
                $willApplyEntry = $this->willApply($e);
                if ($willApplyEntry && (!is_scalar($rawDate) || trim((string)$rawDate) === '' || !self::validDateOrNull($rawDate))) {
                    $errors[] = $at . ' (' . $entryId . '): date YYYY-MM-DD format me required hai (khaali date se apply nahi hoga, andaza nahi lagaya jayega).';
                } elseif (!$willApplyEntry && $rawDate !== null && $rawDate !== '' && !self::validDateOrNull($rawDate)) {
                    $errors[] = $at . ' (' . $entryId . '): date format YYYY-MM-DD hona chahiye (ye entry apply nahi hogi, phir bhi galat format mat rakho).';
                }
                $eg = trim((string)($e['gata'] ?? ''));
                if ($eg !== '' && BhulekhFetchService::normalizeGata($eg) === '0') {
                    $errors[] = $at . ' (' . $entryId . '): entry gata sahi nahi.';
                } elseif ($eg === '' && $draftGata === '') {
                    $errors[] = $at . ' (' . $entryId . '): entry gata ya draft gata me se ek required hai.';
                }
                $method = $e['payment_method'] ?? null;
                if ($method !== null && $method !== '' && !in_array(strtoupper((string)$method), self::PAYMENT_METHODS, true)) {
                    $errors[] = $at . ' (' . $entryId . '): payment_method NEFT/RTGS/CHEQUE/ONLINE/CASH/UPI me se ek karo.';
                }
                $payer = $e['payer'] ?? null;
                if ($payer !== null && $payer !== '' && !in_array(strtoupper((string)$payer), self::PAYERS, true)) {
                    $errors[] = $at . ' (' . $entryId . '): payer APS / AR HOMES / LAND_MANAGER / OTHER me se ek karo.';
                }
                $txn = $e['txn_type'] ?? null;
                if ($txn !== null && $txn !== '' && (!is_scalar($txn) || !in_array((string)$txn, self::TXN_TYPES, true))) {
                    $errors[] = $at . ' (' . $entryId . '): txn_type payment ya advance karo.';
                }
            }
            return $errors;
        }

        // khatauni kind
        if (BhulekhFetchService::normalizeGata($draftGata) === '0') {
            $errors[] = 'khatauni draft me sahi gata number required hai.';
        }
        $hasContent = trim((string)($draft['khata_number'] ?? '')) !== ''
            || trim((string)($draft['khatauni_no'] ?? '')) !== ''
            || (isset($draft['total_area_acres']) && is_numeric($draft['total_area_acres']) && (float)$draft['total_area_acres'] > 0)
            || (isset($draft['total_area_sqft']) && is_numeric($draft['total_area_sqft']) && (float)$draft['total_area_sqft'] > 0);
        if (!$hasContent && isset($draft['owners']) && is_array($draft['owners'])) {
            foreach ($draft['owners'] as $o) {
                if (is_array($o) && trim((string)($o['name'] ?? '')) !== '') {
                    $hasContent = true;
                    break;
                }
            }
        }
        if (!$hasContent) {
            $errors[] = 'khatauni draft khaali hai (khata/rakba/kisan kuch nahi) — parsed nahi banega.';
        }
        foreach (['khata_number', 'khatauni_no', 'lagan'] as $k) {
            $v = $draft[$k] ?? null;
            if (is_scalar($v) && mb_strlen(trim((string)$v)) > 50) {
                $errors[] = $k . ' 50 characters se lamba hai.';
            }
        }
        return $errors;
    }

    private function confidenceOf(array $draft): ?float
    {
        if (!isset($draft['confidence']) || !is_numeric($draft['confidence'])) {
            return null;
        }
        return max(0.0, min(100.0, (float)$draft['confidence']));
    }

    /** Attach a validated draft (agent CLI path). Refuses when already applied. Locked row (TOCTOU-safe). */
    public function attachDraft(int $jobId, array $draft, string $source = 'agent_cli'): array
    {
        if (strlen((string)json_encode($draft, JSON_UNESCAPED_UNICODE)) > 256 * 1024) {
            throw new RuntimeException('Draft JSON 256 KB se bada hai.');
        }
        $tid = $this->tenantId();
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare(
                "SELECT * FROM document_extraction_jobs WHERE id = ? AND tenant_id = ? FOR UPDATE"
            );
            $st->execute([$jobId, $tid]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                throw new RuntimeException('Intake job nahi mili.');
            }
            $meta = $this->metaOf($row);
            if ($this->isApplied($meta)) {
                throw new RuntimeException('Ye job apply ho chuki hai — draft badalna mana hai. Nayi job banao.');
            }
            $errors = $this->validateDraft($draft);
            if ($errors !== []) {
                throw new RuntimeException('Draft invalid: ' . implode(' ', $errors));
            }
            $meta['draft_hash'] = self::draftHash($draft);
            $meta['draft_source'] = $source;
            $meta['draft_attached_at'] = date('Y-m-d H:i:s');
            $st = $this->pdo->prepare(
                "UPDATE document_extraction_jobs
                 SET extracted_data = ?, status = 'completed', completed_at = NOW(),
                     confidence_score = ?, metadata = ?
                 WHERE id = ? AND tenant_id = ?"
            );
            $st->execute([
                (string)json_encode($draft, JSON_UNESCAPED_UNICODE),
                $this->confidenceOf($draft),
                (string)json_encode($meta, JSON_UNESCAPED_UNICODE),
                $jobId, $tid,
            ]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
        return ['success' => true, 'job_id' => $jobId];
    }

    /** Web edit path: strict JSON from the review textarea. */
    public function saveDraft(int $jobId, string $rawJson, ?int $userId, ?string $notes): array
    {
        if (strlen($rawJson) > 256 * 1024) {
            throw new RuntimeException('Draft JSON 256 KB se bada hai.');
        }
        $draft = json_decode($rawJson, true);
        if (!is_array($draft)) {
            throw new RuntimeException('Draft JSON padh nahi paya: ' . json_last_error_msg());
        }
        $tid = $this->tenantId();
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare(
                "SELECT * FROM document_extraction_jobs WHERE id = ? AND tenant_id = ? FOR UPDATE"
            );
            $st->execute([$jobId, $tid]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                throw new RuntimeException('Intake job nahi mili.');
            }
            $meta = $this->metaOf($row);
            if ($this->isApplied($meta)) {
                throw new RuntimeException('Ye job apply ho chuki hai — draft ab badla nahi jayega.');
            }
            $errors = $this->validateDraft($draft);
            if ($errors !== []) {
                throw new RuntimeException('Draft invalid: ' . implode(' ', $errors));
            }
            $meta['draft_hash'] = self::draftHash($draft);
            $meta['draft_source'] = 'web_edit';
            $meta['last_saved_by'] = $userId;
            $meta['last_saved_at'] = date('Y-m-d H:i:s');
            $noteLine = '[' . date('Y-m-d H:i') . '] Web draft edit by #' . (string)($userId ?? 0)
                . ': ' . trim((string)$notes);
            $reviewNotes = trim((string)($row['review_notes'] ?? ''));
            $reviewNotes = ($reviewNotes !== '' ? $reviewNotes . "\n" : '') . $noteLine;
            $st = $this->pdo->prepare(
                "UPDATE document_extraction_jobs
                 SET extracted_data = ?, status = 'completed', completed_at = NOW(),
                     confidence_score = ?, metadata = ?, review_notes = ?
                 WHERE id = ? AND tenant_id = ?"
            );
            $st->execute([
                (string)json_encode($draft, JSON_UNESCAPED_UNICODE),
                $this->confidenceOf($draft),
                (string)json_encode($meta, JSON_UNESCAPED_UNICODE),
                $reviewNotes,
                $jobId, $tid,
            ]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
        return ['success' => true, 'job_id' => $jobId];
    }

    /** All farmers with this exact normalized name (tenant-scoped). */
    private function farmersByName(string $name): array
    {
        $st = $this->pdo->prepare("SELECT id, name FROM farmers WHERE tenant_id = ? ORDER BY id ASC");
        $st->execute([$this->tenantId()]);
        $want = self::normName($name);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            if (self::normName((string)$r['name']) === $want) {
                $out[] = $r;
            }
        }
        return $out;
    }

    private function findFarmerByName(string $name): ?array
    {
        $matches = $this->farmersByName($name);
        return $matches[0] ?? null;
    }

    private function farmerById(int $farmerId): ?array
    {
        if ($farmerId <= 0) {
            return null;
        }
        $st = $this->pdo->prepare("SELECT id, name FROM farmers WHERE id = ? AND tenant_id = ? LIMIT 1");
        $st->execute([$farmerId, $this->tenantId()]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    private function resolveFarmer(array $entry): ?array
    {
        $fid = (int)($entry['farmer_id'] ?? 0);
        if ($fid > 0) {
            $byId = $this->farmerById($fid);
            if ($byId !== null) {
                return $byId;
            }
            // Stale/foreign farmer_id: fall back to exact name instead of blocking.
        }
        return $this->findFarmerByName(is_scalar($entry['farmer_name'] ?? null) ? (string)$entry['farmer_name'] : '');
    }

    private function gataKnown(int $colonyId, string $gata): bool
    {
        $g = BhulekhFetchService::normalizeGata($gata);
        if ($g === '0') {
            return false;
        }
        $st = $this->pdo->prepare(
            "SELECT 1 FROM land_parcels WHERE tenant_id = ? AND colony_id = ? AND (khasra_no = ? OR khasra_no = ?) LIMIT 1"
        );
        $st->execute([$this->tenantId(), $colonyId, 'Gata ' . $g, $g]);
        if ($st->fetchColumn() !== false) {
            return true;
        }
        $st = $this->pdo->prepare(
            "SELECT 1 FROM bhulekh_records WHERE tenant_id = ? AND gata_number = ? LIMIT 1"
        );
        $st->execute([$this->tenantId(), $g]);
        return $st->fetchColumn() !== false;
    }

    /**
     * Read-only cross-check. Returns issues:
     * [{level:'E'|'W'|'Q', code:string, message:string, entry_id?:string}]
     * E = blocks apply, W = warning, Q = question for the admin.
     */
    public function crossCheck(array $jobRow, ?array $draft): array
    {
        $issues = [];
        $add = static function (string $level, string $code, string $msg, ?string $entryId = null) use (&$issues): void {
            $it = ['level' => $level, 'code' => $code, 'message' => $msg];
            if ($entryId !== null && $entryId !== '') {
                $it['entry_id'] = $entryId;
            }
            $issues[] = $it;
        };
        $meta = $this->metaOf($jobRow);
        $colonyId = (int)($meta['colony_id'] ?? 0);
        if (!$this->colonyOwned($colonyId)) {
            $add('E', 'E0', 'Colony iske tenant me nahi mili (job metadata galat hai).');
        }
        if ($draft === null) {
            $add('Q', 'Q0', 'Abhi koi draft attached nahi hai — pehle draft attach karo ya review page par JSON bharo.');
            return $issues;
        }
        $metaKind = (string)($meta['kind'] ?? '');
        if ($metaKind !== '' && (string)($draft['kind'] ?? '') !== $metaKind) {
            $add('E', 'E4', 'Draft kind "' . (string)($draft['kind'] ?? '') . '" job kind "' . $metaKind . '" se match nahi karta — galat type ka draft apply nahi hoga.');
        }
        if (isset($draft['colony_id']) && (int)$draft['colony_id'] !== $colonyId) {
            $add('E', 'E5', 'Draft colony_id (#' . (int)$draft['colony_id'] . ') job colony (#' . $colonyId . ') se alag hai — draft theek karo; apply hamesha job wali colony par hoga.');
        }
        foreach ($this->validateDraft($draft) as $err) {
            $add('E', 'E1', $err);
        }
        $draftGata = trim((string)($draft['gata'] ?? ''));
        $kind = (string)($draft['kind'] ?? '');

        if ($kind === 'payment_register') {
            $entries = is_array($draft['entries'] ?? null) ? $draft['entries'] : [];
            // E2 intra-draft duplicates among entries that would apply.
            $seen = [];
            foreach ($entries as $e) {
                if (!is_array($e) || !$this->willApply($e)) {
                    continue;
                }
                $egRaw = is_scalar($e['gata'] ?? null) ? trim((string)$e['gata']) : '';
                $eg = BhulekhFetchService::normalizeGata($egRaw !== '' ? $egRaw : $draftGata);
                $key = self::normName((string)($e['farmer_name'] ?? '')) . '|' . $eg . '|'
                    . number_format((float)($e['amount'] ?? 0), 2) . '|' . (string)($e['date'] ?? '');
                if (isset($seen[$key])) {
                    $add('E', 'E2', 'Duplicate entry lagta hai ('
                        . (string)($e['farmer_name'] ?? '') . ', gata ' . $eg . ', Rs '
                        . number_format((float)($e['amount'] ?? 0)) . ', ' . (string)($e['date'] ?? '')
                        . ') — pehle wali entry ' . $seen[$key] . ' hai. Extra copy ko apply:false karo.',
                        (string)($e['entry_id'] ?? ''));
                } else {
                    $seen[$key] = (string)($e['entry_id'] ?? '?');
                }
            }
            $sum = 0.0;
            foreach ($entries as $e) {
                if (!is_array($e)) {
                    continue;
                }
                $eid = (string)($e['entry_id'] ?? '');
                $willApply = $this->willApply($e);
                if ($willApply && is_numeric($e['amount'] ?? null)) {
                    $sum += (float)$e['amount'];
                }
                if (!empty($e['uncertain'])) {
                    $add('Q', 'Q1', 'Uncertain reading hai — source document se mila kar sahi karo: '
                        . (string)($e['farmer_name'] ?? '') . ' Rs ' . number_format((float)($e['amount'] ?? 0))
                        . ' (' . (string)($e['source_page'] ?? '') . (isset($e['source_ref']) ? ' ' . $e['source_ref'] : '') . ').', $eid);
                }
                $payer = trim((string)($e['payer'] ?? ''));
                $method = trim((string)($e['payment_method'] ?? ''));
                if ($payer === '' && $method === '') {
                    $add('Q', 'Q2', 'Entry ' . $eid . ': payer aur payment_method dono khaali hain — bharo (APS / AR HOMES / LAND_MANAGER, NEFT/CHEQUE/CASH…).', $eid);
                } elseif ($payer === '') {
                    $add('Q', 'Q2', 'Entry ' . $eid . ': payer khaali hai (APS / AR HOMES / LAND_MANAGER).', $eid);
                }
                $eg = trim((string)($e['gata'] ?? '')) !== '' ? (string)$e['gata'] : $draftGata;
                if ($eg !== '' && !$this->gataKnown($colonyId, $eg)) {
                    $add('W', 'W1', 'Gata ' . BhulekhFetchService::normalizeGata($eg)
                        . ' DB me unknown hai (koi parcel/bhulekh candidate nahi) — naya grapa candidate/parcel banau? Phase 1 payments rokta nahi, sirf chetavni deta hai.', $eid);
                }
                if ((int)($e['farmer_id'] ?? 0) <= 0) {
                    $nameMatches = $this->farmersByName(is_scalar($e['farmer_name'] ?? null) ? (string)$e['farmer_name'] : '');
                    if (count($nameMatches) > 1) {
                        $add('Q', 'Q4', 'Farmer naam "' . (string)($e['farmer_name'] ?? '') . '" ke ' . count($nameMatches)
                            . ' records hain (ids: ' . implode(',', array_map(static fn($f) => (string)$f['id'], $nameMatches))
                            . ') — sahi wala draft me farmer_id likh kar tay karo.', $eid);
                    }
                }
                $farmer = $this->resolveFarmer($e);
                if ($farmer === null) {
                    if ($this->truthyFlag($e['create_farmer_if_missing'] ?? null)) {
                        $add('W', 'W2', 'Farmer "' . (string)($e['farmer_name'] ?? '') . '" DB me nahi hai — apply par naam-only record banega.', $eid);
                    } else {
                        $add('Q', 'W2', 'Farmer "' . (string)($e['farmer_name'] ?? '') . '" DB me nahi mila — apply par name-only farmer banau? Draft me create_farmer_if_missing=true karo ya pehle farmer banao.', $eid);
                    }
                } else {
                    // E3 existing money duplicate (same farmer+amount+date).
                    $date = (string)($e['date'] ?? '');
                    if ($date !== '') {
                        $st = $this->pdo->prepare(
                            "SELECT id FROM farmer_transactions
                             WHERE tenant_id = ? AND farmer_id = ? AND amount = ?
                               AND transaction_date >= ? AND transaction_date < DATE_ADD(?, INTERVAL 1 DAY)
                               AND status <> 'cancelled' LIMIT 1"
                        );
                        $st->execute([$this->tenantId(), (int)$farmer['id'], (float)$e['amount'], $date . ' 00:00:00', $date . ' 00:00:00']);
                        $dupId = $st->fetchColumn();
                        if ($dupId !== false) {
                            $add('W', 'W3d', 'Same farmer+rakam+date ki entry pehle se hai (farmer_transactions #' . (int)$dupId
                                . ', ' . (string)$farmer['name'] . ' Rs ' . number_format((float)$e['amount'])
                                . ' on ' . $date . ') — lekin gata column nahi hai isliye pakka duplicate nahi kaha ja sakta. Alag payment hai to apply rakho, duplicate hai to apply:false karo.', $eid);
                        }
                    }
                }
            }
            if (isset($draft['declared_total']) && is_numeric($draft['declared_total'])) {
                $declared = (float)$draft['declared_total'];
                if (abs($declared - $sum) > 0.005) {
                    $add('W', 'W4', 'Declared total Rs ' . number_format($declared)
                        . ' hai lekin apply wali entries ka yog Rs ' . number_format($sum) . ' hai — farak check karo.');
                }
            }
        } elseif ($kind === 'khatauni') {
            $gata = BhulekhFetchService::normalizeGata($draftGata);
            if (trim((string)($draft['district'] ?? '')) === '' || trim((string)($draft['tehsil'] ?? '')) === ''
                || trim((string)($draft['village'] ?? '')) === '') {
                $add('W', 'W5', 'Hierarchy (district/tehsil/village) draft me khaali hai — apply par colony defaults se bhara jayega (document se padha hua nahi maana jayega).');
            }
            if ($colonyId > 0 && !$this->gataKnown($colonyId, $gata)) {
                $add('W', 'W1', 'Gata ' . $gata . ' DB me unknown hai — apply se naya bhulekh candidate banega, phir parsed hoga.');
            }
            $st = $this->pdo->prepare(
                "SELECT id, fetch_status, khata_number, total_area_acres, lagan, owners_json FROM bhulekh_records
                 WHERE tenant_id = ? AND gata_number = ? ORDER BY id DESC LIMIT 5"
            );
            $st->execute([$this->tenantId(), $gata]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $rec) {
                if ((string)($rec['fetch_status'] ?? '') === 'verified') {
                    $add('W', 'W3b', 'Gata ' . $gata . ' ka record #' . (int)$rec['id']
                        . ' pehle se VERIFIED hai — naya ingest use parsed par gira dega (verified hat jayega). Pakka soch kar apply karo.');
                } elseif (in_array((string)($rec['fetch_status'] ?? ''), ['parsed', 'fetched'], true)) {
                    $diff = [];
                    if ((string)($draft['khata_number'] ?? '') !== '' && (string)$rec['khata_number'] !== (string)$draft['khata_number']) {
                        $diff[] = 'khata DB=' . (string)$rec['khata_number'] . ' draft=' . (string)$draft['khata_number'];
                    }
                    if (isset($draft['total_area_acres']) && is_numeric($draft['total_area_acres'])
                        && abs((float)$draft['total_area_acres'] - (float)($rec['total_area_acres'] ?? 0)) > 0.0001) {
                        $diff[] = 'rakba DB=' . (string)$rec['total_area_acres'] . ' draft=' . (string)$draft['total_area_acres'];
                    }
                    $draftLagan = trim((string)($draft['lagan'] ?? ''));
                    if ($draftLagan !== '' && (string)($rec['lagan'] ?? '') !== $draftLagan) {
                        $diff[] = 'lagan DB=' . (string)($rec['lagan'] ?? '-') . ' draft=' . $draftLagan;
                    }
                    $recOwners = json_decode((string)($rec['owners_json'] ?? ''), true);
                    $draftOwners = is_array($draft['owners'] ?? null) ? $draft['owners'] : [];
                    if (is_array($recOwners) && $recOwners !== [] && $draftOwners !== []) {
                        $recNames = implode(',', array_map(static fn($o) => is_array($o) ? trim((string)($o['name'] ?? '')) : '', $recOwners));
                        $draftNames = implode(',', array_map(static fn($o) => is_array($o) ? trim((string)($o['name'] ?? '')) : '', $draftOwners));
                        if ($recNames !== '' && $recNames !== $draftNames) {
                            $diff[] = 'khatedar DB=[' . $recNames . '] draft=[' . $draftNames . ']';
                        }
                    }
                    if ($diff !== []) {
                        $add('W', 'W3', 'Gata ' . $gata . ' ke maujuda record #' . (int)$rec['id'] . ' se farq: ' . implode('; ', $diff) . '.');
                    }
                }
            }
        }

        // Q3: draft questions with null answers.
        $questions = is_array($draft['questions'] ?? null) ? $draft['questions'] : [];
        foreach ($questions as $q) {
            $ans = is_array($q) ? ($q['answer'] ?? null) : null;
            if (is_array($q) && trim((string)($q['label'] ?? '')) !== ''
                && ($ans === null || (is_string($ans) && trim($ans) === ''))) {
                $add('Q', 'Q3', 'Sawal: ' . (string)$q['label']);
            }
        }
        return $issues;
    }

    private static function entryToken(int $jobId, array $entry): string
    {
        $slug = (string)preg_replace('/[^A-Za-z0-9_-]/', '-', (string)($entry['entry_id'] ?? 'entry'));
        $slug = substr(trim($slug, '-'), 0, 40);
        if ($slug === '') {
            $slug = 'entry';
        }
        $hashSrc = implode('|', [
            (string)($entry['entry_id'] ?? ''),
            (string)($entry['farmer_name'] ?? ''),
            (string)($entry['gata'] ?? ''),
            number_format((float)($entry['amount'] ?? 0), 2, '.', ''),
            (string)($entry['date'] ?? ''),
        ]);
        return 'LDOC-' . $jobId . '-' . $slug . '-' . substr(hash('sha256', $hashSrc), 0, 8);
    }

    /**
     * Approve & Apply. One transaction. Dry-run rolls everything back and
     * returns would-be ids (verification probe path). Idempotent: a second
     * call returns already_applied with the stored ids and writes nothing.
     *
     * @return array{success:bool, already_applied?:bool, farmer_transaction_ids?:int[], bhulekh_record_id?:?int, skipped?:string[], errors?:string[]}
     */
    public function applyJob(int $jobId, ?int $userId, bool $dryRun = false): array
    {
        $result = [
            'success' => false,
            'already_applied' => false,
            'farmer_transaction_ids' => [],
            'bhulekh_record_id' => null,
            'skipped' => [],
            'errors' => [],
        ];
        $tid = $this->tenantId();
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare(
                "SELECT * FROM document_extraction_jobs WHERE id = ? AND tenant_id = ? FOR UPDATE"
            );
            $st->execute([$jobId, $tid]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                $this->pdo->rollBack();
                $result['errors'][] = 'Intake job nahi mili.';
                return $result;
            }
            $meta = $this->metaOf($row);
            if ($this->isApplied($meta)) {
                $this->pdo->rollBack();
                $applied = $meta['applied'];
                $result['success'] = true;
                $result['already_applied'] = true;
                $result['farmer_transaction_ids'] = array_values(array_map('intval', (array)($applied['farmer_transaction_ids'] ?? [])));
                $result['bhulekh_record_id'] = isset($applied['bhulekh_record_id']) ? (int)$applied['bhulekh_record_id'] : null;
                return $result;
            }
            $draft = $this->draftOf($row);
            if ($draft === null) {
                $this->pdo->rollBack();
                $result['errors'][] = 'Draft attached nahi hai — pehle draft attach/save karo.';
                return $result;
            }
            $errors = $this->validateDraft($draft);
            if ($errors === []) {
                foreach ($this->crossCheck($row, $draft) as $issue) {
                    if (($issue['level'] ?? '') === 'E') {
                        $errors[] = (string)($issue['message'] ?? '');
                    }
                }
            }
            if ($errors !== []) {
                $this->pdo->rollBack();
                $result['errors'] = $errors;
                return $result;
            }

            $kind = (string)($draft['kind'] ?? '');
            $colonyId = (int)($meta['colony_id'] ?? 0);

            if ($kind === 'payment_register') {
                $entries = is_array($draft['entries'] ?? null) ? $draft['entries'] : [];
                foreach ($entries as $e) {
                    if (!is_array($e) || !$this->willApply($e)) {
                        continue;
                    }
                    $eid = (string)($e['entry_id'] ?? '');
                    $token = self::entryToken($jobId, $e);
                    $chk = $this->pdo->prepare(
                        "SELECT id FROM farmer_transactions WHERE tenant_id = ? AND reference_number = ? LIMIT 1"
                    );
                    $chk->execute([$tid, $token]);
                    if ($chk->fetchColumn() !== false) {
                        $result['skipped'][] = $eid . ' (token pehle se hai: ' . $token . ')';
                        continue;
                    }
                    $farmer = $this->resolveFarmer($e);
                    if ($farmer === null) {
                        if (!$this->truthyFlag($e['create_farmer_if_missing'] ?? null)) {
                            throw new RuntimeException('Entry ' . $eid . ': farmer "' . (string)($e['farmer_name'] ?? '')
                                . '" DB me nahi hai aur create_farmer_if_missing false hai — apply ruka (koi paisa entry nahi hui).');
                        }
                        $ins = $this->pdo->prepare(
                            "INSERT INTO farmers (tenant_id, name, status) VALUES (?, ?, 'active')"
                        );
                        $ins->execute([$tid, trim((string)$e['farmer_name'])]);
                        $farmer = ['id' => (int)$this->pdo->lastInsertId(), 'name' => trim((string)$e['farmer_name'])];
                    }
                    $gata = trim((string)($e['gata'] ?? '')) !== '' ? (string)$e['gata'] : (string)($draft['gata'] ?? '');
                    $descParts = [
                        'Intake job#' . $jobId,
                        'entry=' . $eid,
                        'gata=' . $gata,
                    ];
                    if (trim((string)($e['payer'] ?? '')) !== '') {
                        $descParts[] = 'payer=' . (string)$e['payer'];
                    }
                    $src = trim((string)($e['source_page'] ?? '')) . ' ' . trim((string)($e['source_ref'] ?? ''));
                    if (trim($src) !== '') {
                        $descParts[] = 'src=' . trim($src);
                    }
                    if (trim((string)($e['note'] ?? '')) !== '') {
                        $descParts[] = (string)$e['note'];
                    }
                    $description = mb_substr(implode('; ', $descParts), 0, 1000);
                    $dateStr = trim((string)($e['date'] ?? '')) . ' 00:00:00';
                    $txnType = is_scalar($e['txn_type'] ?? null) && trim((string)$e['txn_type']) !== ''
                        ? (string)$e['txn_type'] : 'payment';
                    $ins = $this->pdo->prepare(
                        "INSERT INTO farmer_transactions
                            (tenant_id, farmer_id, transaction_type, amount, payment_method,
                             reference_number, transaction_date, description, status, created_by)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)"
                    );
                    $ins->execute([
                        $tid,
                        (int)$farmer['id'],
                        $txnType,
                        (float)$e['amount'],
                        ($e['payment_method'] ?? null) !== null && trim((string)$e['payment_method']) !== ''
                            ? strtoupper((string)$e['payment_method']) : null,
                        $token,
                        $dateStr,
                        $description,
                        $userId,
                    ]);
                    $result['farmer_transaction_ids'][] = (int)$this->pdo->lastInsertId();
                }
            } elseif ($kind === 'khatauni') {
                $bhulekh = new BhulekhFetchService($this->pdo);
                $bhulekh->useTenant($tid);
                $def = $bhulekh->defaultsForColony($colonyId);
                $rec = $bhulekh->upsertCandidate([
                    'district' => trim((string)($draft['district'] ?? '')) !== '' ? (string)$draft['district'] : $def['district'],
                    'tehsil' => trim((string)($draft['tehsil'] ?? '')) !== '' ? (string)$draft['tehsil'] : $def['tehsil'],
                    'village' => trim((string)($draft['village'] ?? '')) !== '' ? (string)$draft['village'] : $def['village'],
                    'gata' => (string)$draft['gata'],
                    'fasli' => (string)($draft['fasli_year'] ?? ''),
                    'colony_id' => $colonyId,
                    'relation_type' => 'seed_gata',
                    'related_gata' => null,
                ]);
                $parsed = ['raw' => $draft];
                foreach (['khata_number', 'khatauni_no', 'lagan', 'mutation_status', 'total_area_acres', 'total_area_sqft', 'owners'] as $key) {
                    if (isset($draft[$key])) {
                        $parsed[$key] = $draft[$key];
                    }
                }
                $bhulekh->ingestParsed((int)$rec['id'], $parsed, (string)$row['file_path'], 'manual_upload');
                $result['bhulekh_record_id'] = (int)$rec['id'];
            }

            $meta['applied'] = [
                'applied_at' => date('Y-m-d H:i:s'),
                'applied_by' => $userId,
                'draft_hash' => self::draftHash($draft),
                'farmer_transaction_ids' => $result['farmer_transaction_ids'],
                'bhulekh_record_id' => $result['bhulekh_record_id'],
                'dry_run' => $dryRun,
            ];
            $noteLine = '[' . date('Y-m-d H:i') . '] Applied by #' . (string)($userId ?? 0)
                . ($dryRun ? ' (DRY-RUN probe)' : '')
                . ' txn_ids=' . implode(',', $result['farmer_transaction_ids'])
                . ' bhulekh_record=' . (string)($result['bhulekh_record_id'] ?? '-');
            $reviewNotes = trim((string)($row['review_notes'] ?? ''));
            $reviewNotes = ($reviewNotes !== '' ? $reviewNotes . "\n" : '') . $noteLine;
            $upd = $this->pdo->prepare(
                "UPDATE document_extraction_jobs
                 SET metadata = ?, reviewed_by = ?, reviewed_at = NOW(), review_notes = ?
                 WHERE id = ? AND tenant_id = ?"
            );
            $upd->execute([
                (string)json_encode($meta, JSON_UNESCAPED_UNICODE),
                $userId, $reviewNotes, $jobId, $tid,
            ]);

            if ($dryRun) {
                $this->pdo->rollBack();
            } else {
                $this->pdo->commit();
            }
            $result['success'] = true;
            return $result;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('LandDocumentIntakeService::applyJob: ' . $e->getMessage());
            $result['errors'][] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Apply fail — details server log me hain (koi aadhi entry nahi hui).';
            return $result;
        }
    }
}
