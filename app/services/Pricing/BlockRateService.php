<?php

namespace App\Services\Pricing;

use App\Core\Database\Database;
use App\Traits\ServiceTenantTrait;

/**
 * BlockRateService - level-2 rate card for plots.
 *
 * Rate hierarchy (industry-standard layering):
 *   Level 1  colony base rate      colonies.starting_price / min_price_per_sqft
 *   Level 2  block/sector/phase/plot-type rate   colony_block_rates (this service)
 *   Level 3  PLC premiums          plot_plc_rules via PlcService
 *
 * Resolution: among ACTIVE rules of the plot's colony whose effective window
 * covers today, a rule matches when each of its non-empty dimensions equals
 * the plot's (block, sector, phase; plot_type 'any' matches all). The most
 * specific matching rule (highest count of exact matches) wins; ties go to
 * the oldest rule id so the outcome is deterministic.
 *
 * Applying a rule materializes it onto plots (base/final/total recomputed
 * with PLC) inside one transaction and writes price_history audit rows -
 * exactly the proven batch-pricing write shape, never a silent rate change.
 */
class BlockRateService
{
    use ServiceTenantTrait;

    /** @var \PDO */
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    private function tenantFilter(string $alias = ''): array
    {
        $tid = $this->tenantId();
        if ($tid <= 1) {
            return ['', []];
        }
        $col = $alias !== '' ? $alias . '.tenant_id' : 'tenant_id';
        return [" AND {$col} = ?", [$tid]];
    }

    /** All rules, optionally filtered by colony, for the admin desk. */
    public function getAll(?int $colonyId = null): array
    {
        [$tSql, $tParams] = $this->tenantFilter('cbr');
        $sql = "SELECT cbr.*, c.name AS colony_name
                FROM colony_block_rates cbr
                LEFT JOIN colonies c ON c.id = cbr.colony_id
                WHERE 1=1" . ($colonyId !== null && $colonyId > 0 ? " AND cbr.colony_id = ?" : '') . $tSql . "
                ORDER BY cbr.colony_id ASC, cbr.block ASC, cbr.sector ASC, cbr.phase ASC, cbr.id ASC";
        $params = [];
        if ($colonyId !== null && $colonyId > 0) { $params[] = $colonyId; }
        $params = array_merge($params, $tParams);
        return $this->db->fetchAll($sql, $params) ?: [];
    }

    public function getById(int $id): ?array
    {
        [$tSql, $tParams] = $this->tenantFilter('cbr');
        return $this->db->fetchOne("SELECT * FROM colony_block_rates cbr WHERE cbr.id = ?" . $tSql . " LIMIT 1", array_merge([$id], $tParams)) ?: null;
    }

    /** @return array{success:bool,id?:int,error?:string} */
    public function create(array $data, int $userId): array
    {
        $clean = $this->validate($data);
        if (isset($clean['error'])) {
            return ['success' => false, 'error' => $clean['error']];
        }
        $tid = $this->tenantId();
        $stmt = $this->db->prepare(
            "INSERT INTO colony_block_rates
             (tenant_id, colony_id, block, sector, phase, plot_type, rate_per_sqft, effective_from, effective_to, is_active, notes, created_by, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())"
        );
        $stmt->execute([
            $tid,
            $clean['colony_id'], $clean['block'], $clean['sector'], $clean['phase'], $clean['plot_type'],
            $clean['rate_per_sqft'], $clean['effective_from'], $clean['effective_to'],
            $clean['is_active'], $clean['notes'], $userId,
        ]);
        return ['success' => true, 'id' => (int) $this->db->lastInsertId()];
    }

    /** @return array{success:bool,error?:string} */
    public function update(int $id, array $data, int $userId): array
    {
        $clean = $this->validate($data);
        if (isset($clean['error'])) {
            return ['success' => false, 'error' => $clean['error']];
        }
        [$tSql, $tParams] = $this->tenantFilter();
        $stmt = $this->db->prepare(
            "UPDATE colony_block_rates
             SET colony_id = ?, block = ?, sector = ?, phase = ?, plot_type = ?, rate_per_sqft = ?,
                 effective_from = ?, effective_to = ?, is_active = ?, notes = ?, updated_at = NOW()
             WHERE id = ?" . $tSql
        );
        $params = array_merge([
            $clean['colony_id'], $clean['block'], $clean['sector'], $clean['phase'], $clean['plot_type'],
            $clean['rate_per_sqft'], $clean['effective_from'], $clean['effective_to'],
            $clean['is_active'], $clean['notes'], $id,
        ], $tParams);
        $stmt->execute($params);
        return ['success' => $stmt->rowCount() >= 0];
    }

    public function delete(int $id): bool
    {
        [$tSql, $tParams] = $this->tenantFilter();
        $stmt = $this->db->prepare("DELETE FROM colony_block_rates WHERE id = ?" . $tSql);
        $stmt->execute(array_merge([$id], $tParams));
        return $stmt->rowCount() > 0;
    }

    /**
     * Validate + normalize one rule payload.
     * @return array{error?:string, colony_id?:int, block?:string, sector?:string, phase?:string, plot_type?:string, rate_per_sqft?:float, effective_from?:?string, effective_to?:?string, is_active?:int, notes?:?string}
     */
    private function validate(array $data): array
    {
        $colonyId = (int) ($data['colony_id'] ?? 0);
        if ($colonyId <= 0) {
            return ['error' => 'Colony is required.'];
        }
        $rate = (float) ($data['rate_per_sqft'] ?? 0);
        if ($rate <= 0) {
            return ['error' => 'Rate per sq.ft must be greater than 0.'];
        }
        $plotType = (string) ($data['plot_type'] ?? 'any');
        if (!in_array($plotType, ['any', 'residential', 'commercial', 'industrial', 'mixed'], true)) {
            $plotType = 'any';
        }
        $from = trim((string) ($data['effective_from'] ?? ''));
        $to = trim((string) ($data['effective_to'] ?? ''));
        $isDate = static fn(string $v): bool => $v === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) === 1;
        if (!$isDate($from) || !$isDate($to)) {
            return ['error' => 'Effective dates must be YYYY-MM-DD (or empty).'];
        }
        if ($from !== '' && $to !== '' && $to < $from) {
            return ['error' => 'Effective-to cannot be before effective-from.'];
        }
        return [
            'colony_id' => $colonyId,
            'block' => mb_substr(trim((string) ($data['block'] ?? '')), 0, 20),
            'sector' => mb_substr(trim((string) ($data['sector'] ?? '')), 0, 20),
            'phase' => mb_substr(trim((string) ($data['phase'] ?? '')), 0, 50),
            'plot_type' => $plotType,
            'rate_per_sqft' => round($rate, 2),
            'effective_from' => $from === '' ? null : $from,
            'effective_to' => $to === '' ? null : $to,
            'is_active' => !empty($data['is_active']) ? 1 : 0,
            'notes' => mb_substr(trim((string) ($data['notes'] ?? '')), 0, 255) ?: null,
        ];
    }

    /**
     * Resolve the winning active rule for one plot row.
     * @param array $plot needs colony_id, block, sector, phase, plot_type
     * @return array|null rule row (with rate_per_sqft) or null
     */
    public function resolveForPlot(array $plot): ?array
    {
        $colonyId = (int) ($plot['colony_id'] ?? 0);
        if ($colonyId <= 0) {
            return null;
        }
        [$tSql, $tParams] = $this->tenantFilter();
        $rules = $this->db->fetchAll(
            "SELECT * FROM colony_block_rates WHERE colony_id = ? AND is_active = 1"
            . " AND (effective_from IS NULL OR effective_from <= CURDATE())"
            . " AND (effective_to IS NULL OR effective_to >= CURDATE())" . $tSql . " ORDER BY id ASC",
            array_merge([$colonyId], $tParams)
        ) ?: [];
        $today = date('Y-m-d');
        $pBlock = strtoupper(trim((string) ($plot['block'] ?? '')));
        $pSector = strtoupper(trim((string) ($plot['sector'] ?? '')));
        $pPhase = strtoupper(trim((string) ($plot['phase'] ?? '')));
        $pType = strtolower(trim((string) ($plot['plot_type'] ?? 'residential')));
        $best = null;
        $bestScore = -1;
        foreach ($rules as $r) {
            // Defensive re-check of the effective window (DB already filtered).
            if (!empty($r['effective_from']) && $r['effective_from'] > $today) { continue; }
            if (!empty($r['effective_to']) && $r['effective_to'] < $today) { continue; }
            $score = 0;
            $rBlock = strtoupper(trim((string) $r['block']));
            if ($rBlock !== '') {
                if ($rBlock !== $pBlock) { continue; }
                $score++;
            }
            $rSector = strtoupper(trim((string) $r['sector']));
            if ($rSector !== '') {
                if ($rSector !== $pSector) { continue; }
                $score++;
            }
            $rPhase = strtoupper(trim((string) $r['phase']));
            if ($rPhase !== '') {
                if ($rPhase !== $pPhase) { continue; }
                $score++;
            }
            $rType = strtolower((string) $r['plot_type']);
            if ($rType !== 'any') {
                if ($rType !== $pType) { continue; }
                $score++;
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $r;
            }
        }
        return $best;
    }

    /**
     * Preview materializing block rates onto plots (read-only, no writes).
     * Only plots whose resolved rule rate differs from their stored base are
     * listed; a plot with no matching rule is skipped, never zero-priced.
     *
     * @return array{rows:array,skipped_no_rule:int,unchanged:int}
     */
    public function previewApply(int $colonyId, string $status = 'available'): array
    {
        $where = "colony_id = ? AND is_active = 1";
        $params = [$colonyId];
        if ($status !== '' && $status !== 'all') { $where .= " AND status = ?"; $params[] = $status; }
        [$tSql, $tParams] = $this->tenantFilter();
        $plots = $this->db->fetchAll(
            "SELECT id, colony_id, plot_number, block, sector, phase, plot_type, area_sqft, base_price_per_sqft, price_per_sqft,
                    total_price, corner_plot, park_facing, road_width_ft, facing
             FROM plots WHERE $where" . $tSql . " ORDER BY block, plot_number",
            array_merge($params, $tParams)
        ) ?: [];

        $rows = [];
        $noRule = 0;
        $unchanged = 0;
        foreach ($plots as $p) {
            $rule = $this->resolveForPlot($p);
            if (!$rule) { $noRule++; continue; }
            $newBase = (float) $rule['rate_per_sqft'];
            $oldBase = (float) ($p['base_price_per_sqft'] ?? 0) > 0 ? (float) $p['base_price_per_sqft'] : (float) ($p['price_per_sqft'] ?? 0);
            if (abs($newBase - $oldBase) < 0.005) { $unchanged++; continue; }
            $plc = PlcService::calculate(
                $newBase, (float) ($p['area_sqft'] ?? 0),
                !empty($p['corner_plot']), !empty($p['park_facing']), (float) ($p['road_width_ft'] ?? 0),
                ['colony_id' => $colonyId, 'facing' => (string) ($p['facing'] ?? ''), 'id' => (int) $p['id'], 'plot_number' => $p['plot_number'] ?? '']
            );
            $rows[] = [
                'id' => (int) $p['id'],
                'plot_number' => $p['plot_number'] ?? '',
                'block' => $p['block'] ?? '',
                'rule_id' => (int) $rule['id'],
                'rule_label' => trim(implode('/', array_filter([$rule['block'], $rule['sector'], $rule['phase'], $rule['plot_type']]))) ?: ('#' . (int) $rule['id']),
                'old_base' => round($oldBase, 2),
                'new_base' => round($newBase, 2),
                'old_pps' => (float) ($p['price_per_sqft'] ?? 0),
                'new_final_pps' => $plc['final_pps'],
                'old_total' => (float) ($p['total_price'] ?? 0),
                'new_total' => $plc['total'],
                'new_plc' => $plc['plc_amount'],
            ];
        }
        return ['rows' => $rows, 'skipped_no_rule' => $noRule, 'unchanged' => $unchanged];
    }

    /**
     * Apply resolved block rates to plots in ONE transaction + audit rows.
     * Recomputes the preview server-side - client rows are never trusted.
     * @return array{applied:int,skipped_no_rule:int,unchanged:int}
     */
    public function applyToPlots(int $colonyId, string $status, int $userId): array
    {
        $preview = $this->previewApply($colonyId, $status);
        $rows = $preview['rows'];
        if (empty($rows)) {
            return ['applied' => 0, 'skipped_no_rule' => $preview['skipped_no_rule'], 'unchanged' => $preview['unchanged']];
        }
        $tid = $this->tenantId();
        $this->db->beginTransaction();
        try {
            $upd = $this->db->prepare(
                "UPDATE plots SET base_price_per_sqft = ?, plc_amount = ?, final_price_per_sqft = ?, price_per_sqft = ?, total_price = ?
                 WHERE id = ? AND tenant_id = ?"
            );
            $hist = $this->db->prepare(
                "INSERT INTO price_history (plot_id, old_price, new_price, old_price_per_sqft, new_price_per_sqft, change_type, reason, changed_by, created_at, tenant_id)
                 VALUES (?, ?, ?, ?, ?, 'block_rate_apply', ?, ?, NOW(), ?)"
            );
            foreach ($rows as $r) {
                $upd->execute([$r['new_base'], $r['new_plc'], $r['new_final_pps'], $r['new_final_pps'], $r['new_total'], $r['id'], $tid]);
                $hist->execute([$r['id'], $r['old_total'], $r['new_total'], $r['old_pps'], $r['new_final_pps'], 'Block rate apply (rule #' . $r['rule_id'] . ')', $userId, $tid]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            try { $this->db->rollBack(); } catch (\Throwable $ignored) {}
            throw $e;
        }
        return ['applied' => count($rows), 'skipped_no_rule' => $preview['skipped_no_rule'], 'unchanged' => $preview['unchanged']];
    }
}
