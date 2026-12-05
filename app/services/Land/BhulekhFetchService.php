<?php

namespace App\Services\Land;

use PDO;
use RuntimeException;

/**
 * BhulekhFetchService — UP Bhulekh land-record cache + fetch jobs.
 *
 * Honesty model (owner order 2026-12-05):
 *  - `bhulekh_records` is a per-gata CACHE. A row is only real Bhulekh data
 *    after a fetch/upload parsed it (source != candidate, fetch_status in
 *    fetched/parsed/verified).
 *  - "Candidate" rows are sequence-neighbour gatas seeded around a known
 *    gata (e.g. Raghunath 1208, Suryoday Prempur 508). They make one-click
 *    fetching possible; they carry NO owner/area data and must never be
 *    shown as verified.
 *  - Partial sales: the bhulekh record holds the FULL gata rakba; the
 *    land_parcels row linked to it holds only the area/share actually
 *    acquired. A farmer selling part of a gata therefore never overwrites
 *    the full-gata figure.
 */
class BhulekhFetchService
{
    use \App\Traits\ServiceTenantTrait;

    /**
     * Owner-supplied colony/gaon defaults (2026-12-05). Editable later from
     * the desk (village/tehsil on each record) — these are starting points
     * for Bhulekh dropdown search, not verified revenue data.
     * Lakeview: village appears as "Tal Kandala" in revenue records and as
     * "Talkandala" at Harisahay Law College (Takkandra/Talkandra locally).
     *
     * @var array<int,array{district:string,tehsil:string,village:string,start_gata:int|null,radius:int}>
     */
    public const COLONY_DEFAULTS = [
        2 => ['district' => 'Gorakhpur', 'tehsil' => 'Sadar', 'village' => 'Prempur', 'start_gata' => 508, 'radius' => 25],
        6 => ['district' => 'Gorakhpur', 'tehsil' => 'Sadar', 'village' => 'Rampur Tappa Rajdhani', 'start_gata' => null, 'radius' => 3],
        4 => ['district' => 'Gorakhpur', 'tehsil' => 'Gorakhpur', 'village' => 'Tal Kandala', 'start_gata' => null, 'radius' => 3],
        7 => ['district' => 'Gorakhpur', 'tehsil' => 'Sadar', 'village' => 'Jhangha', 'start_gata' => null, 'radius' => 3],
    ];

    /**
     * Raghunath Nagri cluster ranges (sequence candidates around the 14
     * known gatas: 1206-1208/1211, 1260-1268, 1293, 1357, 1372-1375).
     * Number-sequence only — NOT mapped geographic neighbours.
     *
     * @var array<int,array<int,array{0:int,1:int}>>
     */
    public const CLUSTER_RANGES = [
        6 => [[1201, 1213], [1255, 1273], [1288, 1298], [1352, 1362], [1367, 1380]],
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Strip "Gata " prefix / spaces / leading zeros -> plain numeric string. */
    public static function normalizeGata(string $raw): string
    {
        $s = trim($raw);
        $s = (string)preg_replace('/^gata\s*/i', '', $s);
        $s = preg_replace('/\D+/', '', $s) ?? '';
        $s = ltrim($s, '0');
        return $s === '' ? '0' : $s;
    }

    /** Space/case-insensitive key for village dropdown matching. */
    public static function villageKey(string $name): string
    {
        return (string)preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim($name)));
    }

    /** Tenant ownership check for a colony id (cross-tenant reference guard). */
    public function colonyOwned(int $colonyId): bool
    {
        if ($colonyId <= 0) {
            return false;
        }
        $st = $this->pdo->prepare("SELECT 1 FROM colonies WHERE id = ? AND tenant_id = ? LIMIT 1");
        $st->execute([$colonyId, $this->tenantId()]);
        return $st->fetchColumn() !== false;
    }

    private function assertColonyTenant(int $colonyId): void
    {
        if (!$this->colonyOwned($colonyId)) {
            throw new RuntimeException('Colony iske tenant me nahi mili.');
        }
    }

    /** CLI worker: explicit tenant (TenantContext defaults to 1 without HTTP). */
    public function useTenant(int $tenantId): void
    {
        if ($tenantId > 0) {
            $this->_serviceTenantId = $tenantId;
        }
    }

    /**
     * Colony hierarchy for Bhulekh search: owner default first, then the
     * colony's existing parcels, then Gorakhpur district fallback.
     *
     * @return array{district:string,tehsil:string,village:string,start_gata:int|null,radius:int}
     */
    public function defaultsForColony(int $colonyId): array
    {
        if (!$this->colonyOwned($colonyId)) {
            return ['district' => 'Gorakhpur', 'tehsil' => '', 'village' => '', 'start_gata' => null, 'radius' => 3];
        }
        $base = self::COLONY_DEFAULTS[$colonyId]
            ?? ['district' => 'Gorakhpur', 'tehsil' => '', 'village' => '', 'start_gata' => null, 'radius' => 3];
        if ($base['village'] !== '') {
            return $base;
        }
        $st = $this->pdo->prepare(
            "SELECT village, tehsil, district FROM land_parcels WHERE colony_id = ? AND tenant_id = ? LIMIT 1"
        );
        $st->execute([$colonyId, $this->tenantId()]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (is_array($row)) {
            $base['village'] = (string)($row['village'] ?? '');
            $base['tehsil'] = (string)($row['tehsil'] ?? '');
            $base['district'] = (string)($row['district'] ?? '');
        }
        if ($base['district'] === '') {
            $base['district'] = 'Gorakhpur';
        }
        return $base;
    }

    private function findRecord(string $district, string $tehsil, string $village, string $gata, string $fasli): ?array
    {
        $st = $this->pdo->prepare(
            "SELECT * FROM bhulekh_records
             WHERE tenant_id = ? AND district = ? AND tehsil = ? AND village = ? AND gata_number = ? AND fasli_year = ?
             LIMIT 1"
        );
        $st->execute([$this->tenantId(), $district, $tehsil, $village, $gata, $fasli]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    public function getRecord(int $id): ?array
    {
        $st = $this->pdo->prepare("SELECT * FROM bhulekh_records WHERE id = ? AND tenant_id = ? LIMIT 1");
        $st->execute([$id, $this->tenantId()]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    /**
     * Insert a candidate row if the gata is not cached yet. Never overwrites
     * fetched data. Returns the (possibly pre-existing) record.
     *
     * @param array{district:string,tehsil:string,village:string,gata:string,fasli?:string,colony_id?:int|null,relation_type?:string,related_gata?:string|null} $d
     */
    public function upsertCandidate(array $d): array
    {
        $fasli = (string)($d['fasli'] ?? '');
        $gata = self::normalizeGata((string)$d['gata']);
        if ($gata === '0') {
            throw new RuntimeException('Gata number sahi likho (sirf number) — bogus gata-0 save nahi hoga.');
        }
        $existing = $this->findRecord($d['district'], $d['tehsil'], $d['village'], $gata, $fasli);
        if ($existing === null) {
            // Spacing variants (Tal Kandala vs Talkandala) are the same gaon:
            // reuse by villageKey instead of forking a second record.
            $stV = $this->pdo->prepare(
                "SELECT * FROM bhulekh_records WHERE tenant_id = ? AND district = ? AND tehsil = ? AND gata_number = ? AND fasli_year = ?"
            );
            $stV->execute([$this->tenantId(), $d['district'], $d['tehsil'], $gata, $fasli]);
            foreach ($stV->fetchAll(PDO::FETCH_ASSOC) ?: [] as $cand) {
                if (self::villageKey((string)$cand['village']) === self::villageKey((string)$d['village'])) {
                    $existing = $cand;
                    break;
                }
            }
        }
        if ($existing !== null) {
            if (($d['relation_type'] ?? '') === 'parcel_existing' && ($existing['relation_type'] ?? '') !== 'parcel_existing') {
                $st = $this->pdo->prepare("UPDATE bhulekh_records SET relation_type = 'parcel_existing', related_gata = NULL WHERE id = ? AND tenant_id = ?");
                $st->execute([(int)$existing['id'], $this->tenantId()]);
                $existing['relation_type'] = 'parcel_existing';
            }
            if (empty($existing['colony_id']) && !empty($d['colony_id'])) {
                $st = $this->pdo->prepare("UPDATE bhulekh_records SET colony_id = ? WHERE id = ? AND tenant_id = ?");
                $st->execute([(int)$d['colony_id'], (int)$existing['id'], $this->tenantId()]);
                $existing['colony_id'] = (int)$d['colony_id'];
            }
            return $existing;
        }
        $st = $this->pdo->prepare(
            "INSERT INTO bhulekh_records
                (tenant_id, colony_id, district, tehsil, village, gata_number, fasli_year,
                 source, relation_type, related_gata, fetch_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'candidate', ?, ?, 'candidate')"
        );
        $st->execute([
            $this->tenantId(),
            !empty($d['colony_id']) ? (int)$d['colony_id'] : null,
            $d['district'], $d['tehsil'], $d['village'], $gata, $fasli,
            (string)($d['relation_type'] ?? 'seed_gata'),
            isset($d['related_gata']) ? self::normalizeGata((string)$d['related_gata']) : null,
        ]);
        $row = $this->findRecord($d['district'], $d['tehsil'], $d['village'], $gata, $fasli);
        if ($row === null) {
            throw new RuntimeException('Bhulekh candidate save failed.');
        }
        return $row;
    }

    /**
     * Seed centre gatas + sequence neighbours for a colony (idempotent).
     * Centre gatas: existing land_parcels of the colony, else the colony
     * default start gata (Suryoday Prempur 508).
     *
     * @return array{created:int,existing:int,centres:int[],linked:int,radius:int,district:string,tehsil:string,village:string}
     */
    public function seedCandidates(int $colonyId, ?int $radius = null): array
    {
        $this->assertColonyTenant($colonyId);
        $def = $this->defaultsForColony($colonyId);
        $radius = $radius ?? (int)$def['radius'];
        $radius = max(1, min(25, $radius));

        // Group centres by each parcel's OWN hierarchy (a colony's parcels
        // may legitimately sit in different gaons/tehsils).
        $centres = [];
        $groups = [];
        $st = $this->pdo->prepare(
            "SELECT khasra_no, village, tehsil, district FROM land_parcels WHERE colony_id = ? AND tenant_id = ?"
        );
        $st->execute([$colonyId, $this->tenantId()]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $n = self::normalizeGata((string)($r['khasra_no'] ?? ''));
            if ($n === '0') {
                continue;
            }
            $centres[] = (int)$n;
            // Colonies with an owner-stated Bhulekh hierarchy (COLONY_DEFAULTS)
            // seed under it; other colonies use each parcel's own hierarchy.
            $hier = isset(self::COLONY_DEFAULTS[$colonyId])
                ? ['district' => $def['district'], 'tehsil' => $def['tehsil'], 'village' => $def['village']]
                : [
                    'district' => (string)($r['district'] ?? '') ?: $def['district'],
                    'tehsil' => (string)($r['tehsil'] ?? '') ?: $def['tehsil'],
                    'village' => (string)($r['village'] ?? '') ?: $def['village'],
                ];
            $key = $hier['district'] . '|' . $hier['tehsil'] . '|' . $hier['village'];
            $groups[$key] = $hier + ['centres' => []];
            $groups[$key]['centres'][] = (int)$n;
        }
        $fromParcels = $centres !== [];
        if (!$fromParcels && !empty($def['start_gata'])) {
            $centres[] = (int)$def['start_gata'];
            $groups[$def['district'] . '|' . $def['tehsil'] . '|' . $def['village']] = $def + ['centres' => [(int)$def['start_gata']]];
        }
        $centres = array_values(array_unique($centres));
        sort($centres);

        $attempted = 0;
        $before = $this->countRecords();
        $seedOne = function (int $n, string $relation, ?string $related, array $hier) use (&$attempted, $colonyId): void {
            if ($n <= 0) {
                return;
            }
            $attempted++;
            $this->upsertCandidate([
                'district' => $hier['district'], 'tehsil' => $hier['tehsil'], 'village' => $hier['village'],
                'gata' => (string)$n, 'colony_id' => $colonyId,
                'relation_type' => $relation, 'related_gata' => $related,
            ]);
        };
        foreach ($groups as $group) {
            $groupCentres = array_values(array_unique($group['centres']));
            sort($groupCentres);
            foreach ($groupCentres as $centre) {
                $seedOne($centre, $fromParcels ? 'parcel_existing' : 'seed_gata', null, $group);
                for ($i = 1; $i <= $radius; $i++) {
                    $seedOne($centre - $i, 'sequence_neighbour', (string)$centre, $group);
                    $seedOne($centre + $i, 'sequence_neighbour', (string)$centre, $group);
                }
            }
        }
        foreach (self::CLUSTER_RANGES[$colonyId] ?? [] as [$from, $to]) {
            for ($n = (int)$from; $n <= (int)$to; $n++) {
                $nearest = $centres === [] ? $n : (int)$centres[0];
                foreach ($centres as $c) {
                    if (abs($c - $n) < abs($nearest - $n)) {
                        $nearest = (int)$c;
                    }
                }
                $seedOne($n, 'sequence_neighbour', (string)$nearest, $def);
            }
        }
        $after = $this->countRecords();
        $created = max(0, $after - $before);
        $existingCount = max(0, $attempted - $created);

        $linked = $this->linkExistingParcels($colonyId, $def);

        return [
            'created' => $created, 'existing' => $existingCount, 'centres' => $centres, 'linked' => $linked,
            'radius' => $radius, 'district' => $def['district'],
            'tehsil' => $def['tehsil'], 'village' => $def['village'],
        ];
    }

    private function countRecords(): int
    {
        $st = $this->pdo->prepare("SELECT COUNT(*) FROM bhulekh_records WHERE tenant_id = ?");
        $st->execute([$this->tenantId()]);
        return (int)$st->fetchColumn();
    }

    /**
     * Point existing land_parcels rows at their bhulekh cache record and copy
     * their stored area into acquired_area_acres (the parcel area is the part
     * already carved into plots). Only fills NULLs — never overwrites edits.
     */
    private function linkExistingParcels(int $colonyId, array $def): int
    {
        $st = $this->pdo->prepare(
            "SELECT id, khasra_no, area_acres, village, tehsil, district FROM land_parcels
             WHERE colony_id = ? AND tenant_id = ? AND bhulekh_record_id IS NULL"
        );
        $st->execute([$colonyId, $this->tenantId()]);
        $linked = 0;
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $p) {
            $gata = self::normalizeGata((string)($p['khasra_no'] ?? ''));
            if ($gata === '0') {
                continue;
            }
            $rec = $this->findRecord($def['district'], $def['tehsil'], $def['village'], $gata, '');
            if ($rec === null) {
                $rec = $this->findRecord(
                    (string)($p['district'] ?? '') ?: $def['district'],
                    (string)($p['tehsil'] ?? '') ?: $def['tehsil'],
                    (string)($p['village'] ?? '') ?: $def['village'],
                    $gata,
                    ''
                );
            }
            if ($rec === null) {
                continue;
            }
            $acres = (float)($p['area_acres'] ?? 0);
            $st2 = $this->pdo->prepare(
                "UPDATE land_parcels
                 SET bhulekh_record_id = ?, acquired_area_acres = ?, acquired_area_sqft = ?
                 WHERE id = ? AND tenant_id = ?"
            );
            $st2->execute([
                (int)$rec['id'],
                $acres > 0 ? $acres : null,
                $acres > 0 ? round($acres * 43560, 2) : null,
                (int)$p['id'], $this->tenantId(),
            ]);
            $linked++;
        }
        return $linked;
    }

    /** Queue a fetch job for one gata; returns the job id. */
    public function createFetchJob(int $colonyId, string $gata, string $district, string $tehsil, string $village, string $fasli, ?int $requestedBy): int
    {
        $this->assertColonyTenant($colonyId);
        $rec = $this->upsertCandidate([
            'district' => $district, 'tehsil' => $tehsil, 'village' => $village,
            'gata' => $gata, 'fasli' => $fasli, 'colony_id' => $colonyId,
            'relation_type' => 'seed_gata', 'related_gata' => null,
        ]);
        if (($rec['fetch_status'] ?? '') !== 'verified') {
            $st = $this->pdo->prepare(
                "UPDATE bhulekh_records SET fetch_status = 'queued', last_error = NULL WHERE id = ? AND tenant_id = ?"
            );
            $st->execute([(int)$rec['id'], $this->tenantId()]);
        }
        $st = $this->pdo->prepare(
            "INSERT INTO bhulekh_fetch_jobs
                (tenant_id, record_id, colony_id, district, tehsil, village, gata_number, fasli_year, mode, status, requested_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'auto', 'queued', ?)"
        );
        $st->execute([
            $this->tenantId(), (int)$rec['id'], $colonyId,
            $district, $tehsil, $village, self::normalizeGata($gata), $fasli, $requestedBy,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function getJob(int $jobId): ?array
    {
        $st = $this->pdo->prepare("SELECT * FROM bhulekh_fetch_jobs WHERE id = ? AND tenant_id = ? LIMIT 1");
        $st->execute([$jobId, $this->tenantId()]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    public function updateJob(int $jobId, string $status, ?string $error = null, ?string $evidence = null, ?string $outputJson = null): void
    {
        $allowed = ['queued', 'awaiting_captcha', 'running', 'succeeded', 'failed', 'cancelled'];
        if (!in_array($status, $allowed, true)) {
            throw new RuntimeException('Invalid job status.');
        }
        $sets = ['status = ?'];
        $params = [$status];
        if ($status === 'running') {
            $sets[] = 'started_at = NOW()';
        }
        if ($status === 'succeeded' || $status === 'failed' || $status === 'cancelled') {
            $sets[] = 'finished_at = NOW()';
        }
        if ($error !== null) {
            $sets[] = 'error_message = ?';
            $params[] = $error;
        }
        if ($evidence !== null) {
            $sets[] = 'evidence_path = ?';
            $params[] = $evidence;
        }
        if ($outputJson !== null) {
            $sets[] = 'output_json_path = ?';
            $params[] = $outputJson;
        }
        $params[] = $jobId;
        $params[] = $this->tenantId();
        $st = $this->pdo->prepare(
            'UPDATE bhulekh_fetch_jobs SET ' . implode(', ', $sets) . ' WHERE id = ? AND tenant_id = ?'
        );
        $st->execute($params);
    }

    /**
     * Save parsed Bhulekh/manual data onto a cache record. Only non-empty
     * parsed fields overwrite. Status becomes `parsed` (human verifies in
     * the desk before `verified`). Owners: list of
     * ['name'=>..., 'father'=>..., 'share'=>...].
     */
    public function ingestParsed(int $recordId, array $parsed, ?string $evidencePath, string $source): void
    {
        $rec = $this->getRecord($recordId);
        if ($rec === null) {
            throw new RuntimeException('Bhulekh record not found.');
        }
        $allowedSource = ['bhulekh_auto', 'manual_upload', 'manual_entry'];
        if (!in_array($source, $allowedSource, true)) {
            $source = 'manual_entry';
        }
        // Empty parse must never become "parsed": require real content.
        $hasContent = false;
        foreach (['khata_number', 'khatauni_no'] as $k) {
            if (!empty($parsed[$k])) {
                $hasContent = true;
            }
        }
        foreach (['total_area_acres', 'total_area_sqft'] as $k) {
            if (isset($parsed[$k]) && is_numeric($parsed[$k]) && (float)$parsed[$k] > 0) {
                $hasContent = true;
            }
        }
        if (isset($parsed['owners']) && is_array($parsed['owners'])) {
            foreach ($parsed['owners'] as $o) {
                if (is_array($o) && trim((string)($o['name'] ?? '')) !== '') {
                    $hasContent = true;
                    break;
                }
            }
        }
        if (!$hasContent) {
            throw new RuntimeException('Parsed data khaali hai (khata/kisan/rakba kuch nahi mila) — record update nahi hua.');
        }
        $sets = ['source = ?', 'fetched_at = NOW()', 'last_error = NULL'];
        $params = [$source];

        $scalar = [
            'khata_number' => 'khata_number',
            'khatauni_no' => 'khatauni_no',
            'lagan' => 'lagan',
            'mutation_status' => 'mutation_status',
        ];
        foreach ($scalar as $key => $col) {
            if (isset($parsed[$key]) && trim((string)$parsed[$key]) !== '') {
                $sets[] = "$col = ?";
                $params[] = trim((string)$parsed[$key]);
            }
        }
        foreach (['total_area_acres', 'total_area_sqft'] as $col) {
            if (isset($parsed[$col]) && is_numeric($parsed[$col]) && (float)$parsed[$col] > 0) {
                $sets[] = "$col = ?";
                $params[] = (float)$parsed[$col];
            }
        }
        if (isset($parsed['owners']) && is_array($parsed['owners']) && $parsed['owners'] !== []) {
            $owners = [];
            foreach ($parsed['owners'] as $o) {
                if (!is_array($o)) {
                    continue;
                }
                $name = trim((string)($o['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $owners[] = [
                    'name' => $name,
                    'father' => trim((string)($o['father'] ?? '')),
                    'share' => trim((string)($o['share'] ?? '')),
                ];
            }
            if ($owners !== []) {
                $sets[] = 'owners_json = ?';
                $params[] = json_encode($owners, JSON_UNESCAPED_UNICODE);
            }
        }
        if (isset($parsed['raw'])) {
            $sets[] = 'raw_json = ?';
            $params[] = json_encode($parsed['raw'], JSON_UNESCAPED_UNICODE);
        }
        if ($evidencePath !== null && $evidencePath !== '') {
            $sets[] = 'evidence_path = ?';
            $params[] = $evidencePath;
        }
        // Any new ingest demotes a previously verified row: the badge must
        // only ever describe the exact data that was checked by a human.
        $sets[] = "fetch_status = 'parsed'";
        $sets[] = 'verified_at = NULL';
        $sets[] = 'verified_by = NULL';
        $params[] = $recordId;
        $params[] = $this->tenantId();
        $st = $this->pdo->prepare(
            'UPDATE bhulekh_records SET ' . implode(', ', $sets) . ' WHERE id = ? AND tenant_id = ?'
        );
        $st->execute($params);
    }

    /**
     * Attach an evidence file (khatauni scan / naksha photo-PDF) without
     * parsing it: portal-independent path for slow/down Bhulekh/BhuNaksha.
     * Only evidence_path changes — status/source/data stay untouched, so
     * an evidence-only file can never masquerade as parsed data.
     */
    public function attachEvidence(int $recordId, string $relPath): void
    {
        $rec = $this->getRecord($recordId);
        if ($rec === null) {
            throw new RuntimeException('Bhulekh record not found.');
        }
        $st = $this->pdo->prepare(
            "UPDATE bhulekh_records SET evidence_path = ? WHERE id = ? AND tenant_id = ?"
        );
        $st->execute([$relPath, $recordId, $this->tenantId()]);
    }

    /** Whitelisted manual edit from the desk (admin correction path). */
    public function updateRecord(int $recordId, array $fields): void
    {
        $current = $this->getRecord($recordId);
        if ($current === null) {
            throw new RuntimeException('Record not found (tenant scope me nahi mila).');
        }
        $allowed = [
            'district', 'tehsil', 'village', 'gata_number', 'fasli_year',
            'khata_number', 'khatauni_no', 'lagan', 'mutation_status', 'notes', 'owners_json',
        ];
        $notNullCols = ['district', 'tehsil', 'village', 'gata_number'];
        $sets = [];
        $params = [];
        foreach ($allowed as $col) {
            if (!array_key_exists($col, $fields)) {
                continue;
            }
            $val = $fields[$col];
            if (in_array($col, $notNullCols, true) && trim((string)$val) === '') {
                continue; // blank hierarchy field = no change (never NULL a NOT NULL col)
            }
            if ($col === 'gata_number') {
                $val = self::normalizeGata((string)$val);
                if ($val === '0') {
                    throw new RuntimeException('Gata number sahi likho (sirf number).');
                }
            }
            $sets[] = "$col = ?";
            $params[] = ($val === '' ? null : $val);
            if ($col === 'fasli_year' && $val === '') {
                $params[count($params) - 1] = '';
            }
        }
        foreach (['total_area_acres', 'total_area_sqft'] as $col) {
            if (!array_key_exists($col, $fields)) {
                continue;
            }
            $raw = trim((string)$fields[$col]);
            if ($raw === '') {
                continue; // khaali chhoda = purana total rakho (typo se wipe nahi)
            }
            if (!is_numeric($raw) || (float)$raw <= 0) {
                throw new RuntimeException("{$col} sahi number hona chahiye (jaise 0.30) — badlav save nahi hua.");
            }
            $sets[] = "$col = ?";
            $params[] = (float)$raw;
        }
        if ($sets === []) {
            return;
        }
        // Manual owners entry moves a candidate to manual_entry/parsed —
        // one explicit transition instead of controller-side re-ingest.
        $ownersNonEmpty = false;
        if (isset($fields['owners_json']) && is_string($fields['owners_json']) && $fields['owners_json'] !== '') {
            $decoded = json_decode($fields['owners_json'], true);
            $ownersNonEmpty = is_array($decoded) && $decoded !== [];
        }
        if ($ownersNonEmpty) {
            $sets[] = "source = 'manual_entry'";
            if (($current['fetch_status'] ?? '') === 'candidate') {
                $sets[] = "fetch_status = 'parsed'";
            }
        }
        // Editing a verified record demotes it until a human re-verifies.
        if (($current['fetch_status'] ?? '') === 'verified') {
            $sets[] = "fetch_status = 'parsed'";
            $sets[] = 'verified_at = NULL';
            $sets[] = 'verified_by = NULL';
        }
        $params[] = $recordId;
        $params[] = $this->tenantId();
        $st = $this->pdo->prepare(
            'UPDATE bhulekh_records SET ' . implode(', ', $sets) . ' WHERE id = ? AND tenant_id = ?'
        );
        $st->execute($params);
    }

    /** Mark a parsed record verified by a human (badge in desk). */
    public function verifyRecord(int $recordId, ?int $userId): void
    {
        $rec = $this->getRecord($recordId);
        if ($rec === null) {
            throw new RuntimeException('Record not found.');
        }
        if (($rec['fetch_status'] ?? '') === 'verified') {
            return; // idempotent re-verify click
        }
        if (($rec['source'] ?? 'candidate') === 'candidate') {
            throw new RuntimeException('Candidate record verify nahi hota — pehle Bhulekh fetch ya khatauni upload karo.');
        }
        if (!in_array((string)($rec['fetch_status'] ?? ''), ['parsed', 'fetched'], true)) {
            throw new RuntimeException('Sirf parsed/fetched record verify hota hai. Pehle fetch/upload karo.');
        }
        $ownersDecoded = !empty($rec['owners_json']) ? json_decode((string)$rec['owners_json'], true) : null;
        $hasData = (is_array($ownersDecoded) && $ownersDecoded !== [])
            || !empty($rec['khata_number'])
            || !empty($rec['total_area_acres']);
        if (!$hasData) {
            throw new RuntimeException('Verify karne se pehle Bhulekh data fetch/edit karo (abhi record khaali hai).');
        }
        $st = $this->pdo->prepare(
            "UPDATE bhulekh_records SET fetch_status = 'verified', verified_at = NOW(), verified_by = ?
             WHERE id = ? AND tenant_id = ?"
        );
        $st->execute([$userId, $recordId, $this->tenantId()]);
    }

    /**
     * Link a (partial) gata interest to a colony parcel. One parcel per
     * record+colony: re-linking updates the acquired area/share instead of
     * duplicating. Returns parcel id.
     */
    public function linkParcel(int $recordId, int $colonyId, float $acquiredAcres, ?float $acquiredSqft, ?float $sharePct): int
    {
        $this->assertColonyTenant($colonyId);
        $rec = $this->getRecord($recordId);
        if ($rec === null) {
            throw new RuntimeException('Bhulekh record not found.');
        }
        if (!in_array((string)($rec['fetch_status'] ?? ''), ['parsed', 'verified'], true)) {
            throw new RuntimeException('Parcel link sirf fetched/parsed record se hoga — pehle Bhulekh fetch ya khatauni upload karo (candidate gate parcel nahi ban sakta).');
        }
        if ($sharePct !== null && ($sharePct < 0 || $sharePct > 100)) {
            throw new RuntimeException('Share % 0 se 100 ke beech hona chahiye.');
        }
        if ($acquiredAcres < 0 || ($acquiredSqft !== null && $acquiredSqft < 0)) {
            throw new RuntimeException('Acquired area negative nahi ho sakta.');
        }
        // Derive whichever unit the operator typed into the other, so the
        // desk sum (acres) and sqft column never diverge.
        if ($acquiredAcres <= 0 && $acquiredSqft !== null && $acquiredSqft > 0) {
            $acquiredAcres = round($acquiredSqft / 43560, 4);
        }
        if ($acquiredSqft === null && $acquiredAcres > 0) {
            $acquiredSqft = round($acquiredAcres * 43560, 2);
        }
        if ($acquiredAcres <= 0 || $acquiredSqft === null || $acquiredSqft <= 0) {
            throw new RuntimeException('Acquired area (acre ya sqft) me se kuch to likho.');
        }
        if (!empty($rec['total_area_acres'])) {
            $totalA = (float)$rec['total_area_acres'];
            if ($acquiredAcres > $totalA || $acquiredSqft > round($totalA * 43560, 2)) {
                throw new RuntimeException('Acquired area poore gate ke rakbe se zyada hai — area check karo.');
            }
        }
        $totalAcres = !empty($rec['total_area_acres']) ? (float)$rec['total_area_acres'] : null;
        $ownerName = '';
        if (!empty($rec['owners_json'])) {
            $owners = json_decode((string)$rec['owners_json'], true);
            if (is_array($owners) && isset($owners[0]['name'])) {
                $ownerName = (string)$owners[0]['name'];
            }
        }
        $st = $this->pdo->prepare(
            "SELECT id FROM land_parcels WHERE bhulekh_record_id = ? AND colony_id = ? AND tenant_id = ? ORDER BY id ASC LIMIT 1"
        );
        $st->execute([$recordId, $colonyId, $this->tenantId()]);
        $existing = $st->fetch(PDO::FETCH_ASSOC);
        if (is_array($existing)) {
            // area_acres is the legacy column other desks sum — keep it in
            // lockstep with the acquired area on every re-link.
            $st2 = $this->pdo->prepare(
                "UPDATE land_parcels
                 SET total_gata_area_acres = ?, acquired_area_acres = ?, acquired_area_sqft = ?, share_pct = ?, area_acres = ?
                 WHERE id = ? AND tenant_id = ?"
            );
            $st2->execute([
                $totalAcres,
                $acquiredAcres,
                $acquiredSqft,
                $sharePct,
                $acquiredAcres,
                (int)$existing['id'], $this->tenantId(),
            ]);
            return (int)$existing['id'];
        }
        $parcelArea = $acquiredAcres;
        $st3 = $this->pdo->prepare(
            "INSERT INTO land_parcels
                (tenant_id, colony_id, khasra_no, village, tehsil, district, area_acres, owner_name,
                 bhulekh_record_id, total_gata_area_acres, acquired_area_acres, acquired_area_sqft, share_pct)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $st3->execute([
            $this->tenantId(), $colonyId,
            'Gata ' . $rec['gata_number'],
            (string)$rec['village'], (string)$rec['tehsil'], (string)$rec['district'],
            $parcelArea, $ownerName !== '' ? $ownerName : null,
            $recordId, $totalAcres,
            $acquiredAcres > 0 ? $acquiredAcres : null,
            $acquiredSqft, $sharePct,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    /** @return array<int,array<string,mixed>> */
    public function listRecords(?int $colonyId, int $limit = 200): array
    {
        $sql = "SELECT r.id, r.tenant_id, r.colony_id, r.district, r.tehsil, r.village, r.gata_number,
                       r.fasli_year, r.khata_number, r.khatauni_no, r.total_area_acres, r.total_area_sqft,
                       r.lagan, r.owners_json, r.mutation_status, r.source, r.relation_type, r.related_gata,
                       r.fetch_status, r.evidence_path, r.last_error, r.fetched_at, r.verified_at, r.verified_by,
                       r.notes, r.created_at, r.updated_at, c.name AS colony_name,
                       COALESCE(p.acquired_acres_sum, 0) AS acquired_acres_sum,
                       p.parcel_count AS parcel_count
                FROM bhulekh_records r
                LEFT JOIN colonies c ON c.id = r.colony_id AND c.tenant_id = r.tenant_id
                LEFT JOIN (
                    SELECT bhulekh_record_id, SUM(COALESCE(acquired_area_acres, area_acres)) AS acquired_acres_sum, COUNT(*) AS parcel_count
                    FROM land_parcels WHERE bhulekh_record_id IS NOT NULL AND tenant_id = ? GROUP BY bhulekh_record_id
                ) p ON p.bhulekh_record_id = r.id
                WHERE r.tenant_id = ?";
        $params = [$this->tenantId(), $this->tenantId()];
        if ($colonyId !== null && $colonyId > 0) {
            // A cached gata is shared across colonies: show it on this
            // colony's desk if a parcel for this colony links to it.
            $sql .= ' AND (r.colony_id = ? OR EXISTS (SELECT 1 FROM land_parcels p WHERE p.bhulekh_record_id = r.id AND p.colony_id = ? AND p.tenant_id = ?))';
            $params[] = $colonyId;
            $params[] = $colonyId;
            $params[] = $this->tenantId();
        }
        $sql .= ' ORDER BY r.village ASC, CAST(r.gata_number AS UNSIGNED) ASC LIMIT ' . (int)$limit;
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : [];
    }

    /** @return array<int,array<string,mixed>> */
    public function listJobs(int $limit = 25): array
    {
        $st = $this->pdo->prepare(
            "SELECT j.*, c.name AS colony_name FROM bhulekh_fetch_jobs j
             LEFT JOIN colonies c ON c.id = j.colony_id AND c.tenant_id = j.tenant_id
             WHERE j.tenant_id = ? ORDER BY j.id DESC LIMIT " . (int)$limit
        );
        $st->execute([$this->tenantId()]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : [];
    }

    /**
     * Rule-based suggestions for the desk (derived only from stored rows —
     * no invented facts). Both systems stay active: the auto-fetch agent
     * works when the portal responds, manual upload when it does not.
     *
     * @return array<int,array{level:string,title:string,detail:string}>
     */
    public function suggestions(int $colonyId): array
    {
        if (!$this->colonyOwned($colonyId)) {
            return [];
        }
        $tid = $this->tenantId();
        $out = [];

        $countBy = function (string $where) use ($tid, $colonyId): int {
            $st = $this->pdo->prepare("SELECT COUNT(*) FROM bhulekh_records WHERE tenant_id = ? AND colony_id = ? " . $where);
            $st->execute([$tid, $colonyId]);
            return (int)$st->fetchColumn();
        };

        $total = $countBy('');
        if ($total === 0) {
            $out[] = [
                'level' => 'high',
                'title' => 'Is colony ka ek bhi gata save nahi hai',
                'detail' => 'Pehle ek gata fetch queue karo ya khatauni upload karo — phir aas-paas ke candidates auto-seed honge.',
            ];
            return $out;
        }

        $st = $this->pdo->prepare(
            "SELECT gata_number, fetch_status FROM bhulekh_records
             WHERE tenant_id = ? AND colony_id = ? AND relation_type = 'parcel_existing'
             AND fetch_status NOT IN ('parsed', 'verified')
             ORDER BY CAST(gata_number AS UNSIGNED) ASC LIMIT 6"
        );
        $st->execute([$tid, $colonyId]);
        $pendingCentres = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($pendingCentres !== []) {
            $gatas = implode(', ', array_map(static fn($r) => (string)$r['gata_number'], $pendingCentres));
            $out[] = [
                'level' => 'high',
                'title' => 'Pehle in known gate ka data lao (' . $countBy("AND relation_type = 'parcel_existing' AND fetch_status NOT IN ('parsed','verified')") . ' bache hain)',
                'detail' => 'Gata ' . $gatas . ' — in par plots pehle se kate hain. Fetch queue karo ya khatauni upload karo, phir naam/area check karke parcel judao.',
            ];
        }

        $parsedCount = $countBy("AND fetch_status = 'parsed'");
        if ($parsedCount > 0) {
            $out[] = [
                'level' => 'medium',
                'title' => $parsedCount . ' record parsed hai — verify baki hai',
                'detail' => 'Khatauni check karke har parsed record ko Verify karo, tabhi wo verified badge payega.',
            ];
        }

        $failedCount = $countBy("AND fetch_status = 'failed'");
        if ($failedCount > 0) {
            $out[] = [
                'level' => 'medium',
                'title' => $failedCount . ' record fetch fail hua tha (portal slow/down)',
                'detail' => 'Portal chale to dobara fetch queue karo — ya turant khatauni PDF/HTML upload kar do. Dono system saath chalenge.',
            ];
        }

        $st = $this->pdo->prepare(
            "SELECT COUNT(*) FROM bhulekh_fetch_jobs WHERE tenant_id = ? AND colony_id = ? AND status = 'queued'"
        );
        $st->execute([$tid, $colonyId]);
        $queuedJobs = (int)$st->fetchColumn();
        if ($queuedJobs > 0) {
            $out[] = [
                'level' => 'medium',
                'title' => $queuedJobs . ' fetch job(s) queue me hain',
                'detail' => 'Worker chalao: php scripts/bhulekh_worker.php --watch (queued jobs ek-ek karke fetch karega, captcha operator dega).',
            ];
        }

        $st = $this->pdo->prepare(
            "SELECT COUNT(*) FROM bhulekh_records r
             WHERE r.tenant_id = ? AND r.colony_id = ? AND r.fetch_status IN ('parsed', 'verified')
             AND r.total_area_acres IS NOT NULL
             AND NOT EXISTS (SELECT 1 FROM land_parcels p WHERE p.bhulekh_record_id = r.id AND p.tenant_id = ?)"
        );
        $st->execute([$tid, $colonyId, $tid]);
        $unlinked = (int)$st->fetchColumn();
        if ($unlinked > 0) {
            $out[] = [
                'level' => 'low',
                'title' => $unlinked . ' fetched record ka hissa abhi parcel se nahi juda',
                'detail' => 'Jitna hissa khareeda hai (acre/sqft/share) wo Edit/Judao se bhar do — kisan aksar pura gata nahi bechta.',
            ];
        }

        return $out;
    }

    /** @return array<string,int> */
    public function stats(): array
    {
        $out = ['total' => 0, 'candidate' => 0, 'parsed' => 0, 'verified' => 0, 'queued' => 0, 'failed' => 0];
        $st = $this->pdo->prepare("SELECT fetch_status, COUNT(*) AS c FROM bhulekh_records WHERE tenant_id = ? GROUP BY fetch_status");
        $st->execute([$this->tenantId()]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $k = (string)($r['fetch_status'] ?? '');
            $out[$k] = (int)($r['c'] ?? 0);
            $out['total'] += (int)($r['c'] ?? 0);
        }
        return $out;
    }

    /**
     * Heuristic parse of a manually saved Bhulekh khatauni HTML/print file.
     * Extracts what label-patterns safely allow; everything else lands in
     * raw lines for the admin to correct in the desk (never guessed).
     *
     * @return array{khata_number:?string,total_area_acres:?float,raw:array<string,mixed>}
     */
    public function parseManualHtml(string $htmlPath): array
    {
        $html = (string)file_get_contents($htmlPath);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $lines = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line !== '') {
                $lines[] = $line;
            }
        }
        $khata = null;
        if (preg_match('/(?:khata|खाता)(?:[^\d]{0,20}?)(\d{1,6})/iu', $text, $m) === 1) {
            $khata = $m[1];
        }
        $acres = null;
        // Hectares in khatauni rakba column -> acres.
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:hectare|हेक्टेयर|hect)/iu', $text, $m) === 1) {
            $acres = round(((float)$m[1]) * 2.47105, 4);
        }
        return [
            'khata_number' => $khata,
            'total_area_acres' => $acres,
            'raw' => ['lines' => array_slice($lines, 0, 400), 'source_file' => basename($htmlPath)],
        ];
    }
}
