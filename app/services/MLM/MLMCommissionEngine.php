<?php
/**
 * Module 4: MLM Commission Engine + Rank System
 *
 * MLMCommissionEngine
 *
 * Owns the full MLM commission lifecycle:
 *   - Upline walk via users.referred_by
 *   - Per-booking commission calculation (direct sale + L1/L2/L3 override)
 *   - Rank progression (Ass. → Sr. Ass. → BDM → Sr. BDM → V.P. → President → Site Manager)
 *   - Monthly payout batch creation (TDS 5% on brokerage per sec 194H)
 *   - Clawback when EMI defaults > 30 days
 *   - Cron-driven daily rank auto-promotion
 *
 * Companion tables (created by migrate_module4_mlm_engine.php):
 *   mlm_payout_batches, mlm_payouts, mlm_rank_benefits, mlm_rank_history,
 *   mlm_clawback_log, mlm_cron_log
 *
 * Reads / writes (existing, untouched):
 *   users, associates, mlm_profiles, mlm_network_tree, mlm_commission_ledger,
 *   mlm_commission_ledger, booking_payment_schedules, user_wallets
 *
 * Every public method is wrapped in try/catch and returns a sensible default
 * (empty array, null, 0, or false) on failure so callers can rely on shape.
 */

namespace App\Services\MLM;

use PDO;
use Exception;
use App\Core\Middleware\TenantContext;
use App\Core\Database\Database;

class MLMCommissionEngine
{
    /** @var PDO|null */
    protected $db;

    /** TDS rate for brokerage / commission income (section 194H). */
    public const TDS_RATE_BROKERAGE = 5.0;

    /** Default minimum days overdue before a clawback is triggered. */
    public const DEFAULT_CLAWBACK_DAYS = 30;

    /** Rank list in promotion order (7 tiers matching mlm_rank_benefits DB ENUM). */
    public const RANK_ORDER = ['Ass.', 'Sr. Ass.', 'BDM', 'Sr. BDM', 'V.P.', 'President', 'Site Manager'];

    public function __construct(?PDO $pdo = null)
    {
        if ($pdo === null) {
            try {
                $pdo = \App\Core\Database\Database::getInstance();
                $pdo = $pdo->getPdo();
            } catch (\Throwable $e) {
                error_log('[MLMCommissionEngine] Database init failed: ' . $e->getMessage());
                $pdo = null;
            }
        }
        if (!$pdo instanceof PDO) {
            $pdo = null;
        }
        $this->db = $pdo;
    }

    protected function getTenantId(): int
    {
        return TenantContext::getId() ?? 1;
    }

    /* =============================================================
     *  UPLINE WALK
     * ============================================================= */

    /**
     * Walk users.referred_by chain. Returns associative array [1=>user,2=>user,3=>user]
     * with missing levels omitted. Each user row has at minimum: id, name, role.
     */
    public function getUpline(int $userId, int $maxLevels = 7): array
    {
        if (!$this->db || $userId <= 0) {
            return [];
        }
        $upline = [];
        $current = $userId;
        $visited = [$userId => true];
        $stmt = $this->db->prepare("SELECT id, name, role, referred_by, status FROM users WHERE id = ? AND tenant_id = ? LIMIT 1");
        for ($level = 1; $level <= $maxLevels; $level++) {
            if (!$stmt->execute([$current, $this->getTenantId()])) {
                break;
            }
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row || empty($row['referred_by'])) {
                break;
            }
            $parentId = (int)$row['referred_by'];
            if (isset($visited[$parentId])) {
                // Circular reference detected, break to prevent infinite loop
                break;
            }
            $visited[$parentId] = true;
            $parentStmt = $this->db->prepare("SELECT id, name, role, referred_by, status FROM users WHERE id = ? AND tenant_id = ? LIMIT 1");
            $parentStmt->execute([$parentId, $this->getTenantId()]);
            $parent = $parentStmt->fetch(PDO::FETCH_ASSOC);
            if (!$parent) {
                break;
            }
            $upline[$level] = $parent;
            $current = $parentId;
        }
        return $upline;
    }

    /* =============================================================
     *  RANK BENEFITS
     * ============================================================= */

    public function getRankBenefits(): array
    {
        if (!$this->db) {
            return $this->defaultRankBenefits();
        }
        try {
            $rows = $this->db->query("SELECT * FROM mlm_rank_benefits WHERE is_active = 1 ORDER BY rank_order ASC")->fetchAll(PDO::FETCH_ASSOC);
            if (!$rows) {
                return $this->defaultRankBenefits();
            }
            return array_map(function ($r) {
                if (isset($r['perks']) && is_string($r['perks'])) {
                    $decoded = json_decode($r['perks'], true);
                    $r['perks'] = is_array($decoded) ? $decoded : [];
                }
                return $r;
            }, $rows);
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            return $this->defaultRankBenefits();
        }
    }

    protected function defaultRankBenefits(): array
    {
        // Rates: 5%-20% direct sale model (original MLM plan)
        // Updated business volume thresholds as per organizational chart
        // direct_sale_pct = rank's own commission rate
        // l1_pct/l2_pct/l3_pct = level override percentages
        return [
            ['rank_name' => 'Ass.',       'rank_order' => 1, 'min_leg_count' => 0, 'min_qualifying_volume' => 0,        'direct_sale_pct' => 5.0,  'l1_pct' => 2.0, 'l2_pct' => 3.0, 'l3_pct' => 2.0, 'color_code' => '#94a3b8', 'badge_icon' => 'fa-user',           'reward_item' => 'Mobile Phone', 'perks' => []],
            ['rank_name' => 'Sr. Ass.',   'rank_order' => 2, 'min_leg_count' => 5, 'min_qualifying_volume' => 1000000,  'direct_sale_pct' => 7.0,  'l1_pct' => 3.0, 'l2_pct' => 2.0, 'l3_pct' => 3.0, 'color_code' => '#a16207', 'badge_icon' => 'fa-clipboard-list', 'reward_item' => 'Tablet',       'perks' => []],
            ['rank_name' => 'BDM',        'rank_order' => 3, 'min_leg_count' => 3, 'min_qualifying_volume' => 3500000,  'direct_sale_pct' => 10.0, 'l1_pct' => 2.0, 'l2_pct' => 3.0, 'l3_pct' => 3.0, 'color_code' => '#3b82f6', 'badge_icon' => 'fa-briefcase',     'reward_item' => 'Laptop',       'perks' => []],
            ['rank_name' => 'Sr. BDM',    'rank_order' => 4, 'min_leg_count' => 3, 'min_qualifying_volume' => 7000000,  'direct_sale_pct' => 12.0, 'l1_pct' => 3.0, 'l2_pct' => 3.0, 'l3_pct' => 3.0, 'color_code' => '#10b981', 'badge_icon' => 'fa-chart-bar',     'reward_item' => 'Tour',         'perks' => []],
            ['rank_name' => 'V.P.',       'rank_order' => 5, 'min_leg_count' => 3, 'min_qualifying_volume' => 15000000, 'direct_sale_pct' => 15.0, 'l1_pct' => 3.0, 'l2_pct' => 3.0, 'l3_pct' => 2.0, 'color_code' => '#f59e0b', 'badge_icon' => 'fa-bullseye',      'reward_item' => 'Pulsar Bike',  'perks' => []],
            ['rank_name' => 'President',  'rank_order' => 6, 'min_leg_count' => 3, 'min_qualifying_volume' => 30000000, 'direct_sale_pct' => 18.0, 'l1_pct' => 2.0, 'l2_pct' => 3.0, 'l3_pct' => 3.0, 'color_code' => '#8b5cf6', 'badge_icon' => 'fa-landmark',    'reward_item' => 'Bullet Bike',  'perks' => []],
            ['rank_name' => 'Site Manager','rank_order' => 7, 'min_leg_count' => 3, 'min_qualifying_volume' => 50000000, 'direct_sale_pct' => 20.0, 'l1_pct' => 0.0, 'l2_pct' => 0.0, 'l3_pct' => 0.0, 'color_code' => '#dc2626', 'badge_icon' => 'fa-crown',       'reward_item' => 'Luxury Car',   'perks' => []],
        ];
    }

    protected function getRankBenefitByName(string $rankName): ?array
    {
        foreach ($this->getRankBenefits() as $r) {
            if ($r['rank_name'] === $rankName) {
                return $r;
            }
        }
        return null;
    }

    /* =============================================================
     *  ASSOCIATE STATS (volume + leg count)
     * ============================================================= */

    /**
     * Get an associate's leg count + lifetime sales + current rank.
     */
    public function getAssociateStats(int $associateId): array
    {
        $empty = [
            'associate_id'   => $associateId,
            'user_id'        => null,
            'leg_count'      => 0,
            'lifetime_sales' => 0.0,
            'current_rank'   => 'associate',
        ];
        if (!$this->db) {
            return $empty;
        }
        try {
            // Profile-first (OR id-space) + legacy fallback (dual-read)
            $a = null;
            $stmt = $this->db->prepare("SELECT legacy_id AS id, user_id, level, status FROM associate_profiles WHERE legacy_id = ? OR user_id = ? OR id = ? LIMIT 1");
            $stmt->execute([$associateId, $associateId, $associateId]);
            $a = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            if (!$a) {
                $stmt = $this->db->prepare("SELECT id, user_id, level, status FROM associates WHERE id = ? LIMIT 1");
                $stmt->execute([$associateId]);
                $a = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            if (!$a) {
                return $empty;
            }
            $userId = (int)$a['user_id'];

            // Lifetime sales from mlm_profiles (preferred) or zero
            $sales = 0.0;
            if ($userId > 0) {
                $pStmt = $this->db->prepare("SELECT lifetime_sales FROM mlm_profiles WHERE user_id = ? LIMIT 1");
                $pStmt->execute([$userId]);
                $p = $pStmt->fetch(PDO::FETCH_ASSOC);
                if ($p && isset($p['lifetime_sales'])) {
                    $sales = (float)$p['lifetime_sales'];
                }
            }

            // Leg count = distinct direct sponsor children in mlm_network_tree
            $legs = 0;
            try {
                $lStmt = $this->db->prepare("SELECT COUNT(DISTINCT associate_id) FROM mlm_network_tree WHERE parent_id = ? OR sponsor_id = ?");
                $lStmt->execute([$userId, $userId]);
                $legs = (int)$lStmt->fetchColumn();
            } catch (\Throwable $e) {
                error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

                $legs = 0;
            }
            if ($legs === 0 && $userId > 0) {
                // Fallback: count direct referrals via users.referred_by
                try {
                    $rStmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE referred_by = ? AND tenant_id = ?");
                    $rStmt->execute([$userId, $this->getTenantId()]);
                    $legs = (int)$rStmt->fetchColumn();
                } catch (\Throwable $e) {
                    error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

                    $legs = 0;
                }
            }

            $currentRank = $a['level'] ?? 'associate';
            // Normalise to our 6-tier scheme; map legacy ranks to 'associate'
            $known = self::RANK_ORDER;
            if (!in_array($currentRank, $known, true)) {
                $currentRank = 'associate';
            }

            return [
                'associate_id'   => $associateId,
                'user_id'        => $userId,
                'leg_count'      => $legs,
                'lifetime_sales' => $sales,
                'current_rank'   => $currentRank,
                'status'         => $a['status'] ?? 'active',
            ];
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            return $empty;
        }
    }

    /* =============================================================
     *  RANK EVALUATION + PROMOTION
     * ============================================================= */

    public function getAssociateRank(int $associateId): array
    {
        $stats = $this->getAssociateStats($associateId);
        $current = $stats['current_rank'];
        $currentIdx = array_search($current, self::RANK_ORDER, true);
        if ($currentIdx === false) {
            $currentIdx = 0;
        }
        $nextIdx = min($currentIdx + 1, count(self::RANK_ORDER) - 1);
        $nextRank = self::RANK_ORDER[$nextIdx];
        $nextDef = $this->getRankBenefitByName($nextRank) ?? [];
        $nextLegsReq = (int)($nextDef['min_leg_count'] ?? 0);
        $nextVolReq  = (float)($nextDef['min_qualifying_volume'] ?? 0);

        $legs = (int)$stats['leg_count'];
        $vol  = (float)$stats['lifetime_sales'];
        $progressPct = 0.0;
        if ($nextIdx === $currentIdx) {
            $progressPct = 100.0; // top rank
        } else {
            $legPct = $nextLegsReq > 0 ? min(100.0, ($legs / $nextLegsReq) * 100.0) : 100.0;
            $volPct  = $nextVolReq  > 0 ? min(100.0, ($vol  / $nextVolReq)  * 100.0) : 100.0;
            $progressPct = round(($legPct + $volPct) / 2, 2);
        }

        return [
            'current_rank'    => $current,
            'next_rank'       => $nextIdx === $currentIdx ? null : $nextRank,
            'next_legs_req'   => $nextLegsReq,
            'next_vol_req'    => $nextVolReq,
            'leg_count'       => $legs,
            'lifetime_sales'  => $vol,
            'progress_pct'    => $progressPct,
            'current_benefit' => $this->getRankBenefitByName($current) ?? [],
            'next_benefit'    => $nextDef,
        ];
    }

    /**
     * Get the ranks of an associate's direct downline legs.
     *
     * @return array<int, string>
     */
    public function getDirectLegRanks(int $userId): array
    {
        if (!$this->db || $userId <= 0) {
            return [];
        }
        $ranks = [];
        try {
            // Find direct referrals via users.referred_by OR associate_profiles.sponsor_id
            $stmt = $this->db->prepare("
                SELECT u.id, u.mlm_rank, ap.level 
                FROM users u
                LEFT JOIN associate_profiles ap ON ap.user_id = u.id
                WHERE u.referred_by = ? AND u.tenant_id = ? AND u.status = 'active'
            ");
            $stmt->execute([$userId, $this->getTenantId()]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $raw = 'Ass.';
                if (!empty($r['level'])) {
                    $raw = $r['level'];
                } elseif (!empty($r['mlm_rank'])) {
                    $raw = $r['mlm_rank'];
                }
                $ranks[] = self::normalizeRankName($raw);
            }
        } catch (\Throwable $e) {
            error_log("[MLMCommissionEngine] getDirectLegRanks exception: " . $e->getMessage());
        }
        return $ranks;
    }

    /**
     * Count how many direct downline legs have achieved at least a given rank.
     */
    public function countLegsAtOrAboveRank(int $userId, string $requiredRank): int
    {
        $legRanks = $this->getDirectLegRanks($userId);
        $reqIdx = array_search(self::normalizeRankName($requiredRank), self::RANK_ORDER, true);
        if ($reqIdx === false) {
            return count($legRanks);
        }
        $count = 0;
        foreach ($legRanks as $r) {
            $rIdx = array_search($r, self::RANK_ORDER, true);
            if ($rIdx !== false && $rIdx >= $reqIdx) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * S457: 30-Day Fast-Start Kickstart Bonus
     * If a new associate recruits >= 5 active associates AND conducts >= 3 site visits
     * within 30 days of registration, awards a ₹2,100 fast-track kickstart bonus!
     */
    public function evaluateFastStartKickstart(int $userId): array
    {
        if (!$this->db || $userId <= 0) {
            return ['success' => false, 'error' => 'Invalid user or database'];
        }

        try {
            // 1. Check user registration date
            $stmt = $this->db->prepare("SELECT created_at, role, status FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user || $user['status'] !== 'active') {
                return ['success' => false, 'error' => 'User not active or found'];
            }

            $regDate = new \DateTime($user['created_at']);
            $now = new \DateTime();
            $daysSinceReg = $now->diff($regDate)->days;
            $deadline = (clone $regDate)->modify('+30 days')->format('Y-m-d');

            // 2. Check if already recorded / awarded in mlm_fast_start_achievements
            $stmt = $this->db->prepare("SELECT * FROM mlm_fast_start_achievements WHERE user_id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing && in_array($existing['status'], ['awarded', 'qualified'], true)) {
                return [
                    'success'   => true,
                    'awarded'   => true,
                    'status'    => $existing['status'],
                    'message'   => 'Fast-Start Bonus already awarded / qualified',
                    'record'    => $existing,
                ];
            }

            // 3. Count direct active associates recruited
            $stmt = $this->db->prepare("
                SELECT COUNT(*) 
                FROM users 
                WHERE referred_by = ? 
                  AND role IN ('associate', 'agent') 
                  AND status = 'active'
                  AND tenant_id = ?
            ");
            $stmt->execute([$userId, $this->getTenantId()]);
            $recruitsCount = (int)$stmt->fetchColumn();

            // 4. Count verified customer site visits
            $stmt = $this->db->prepare("
                SELECT COUNT(*) 
                FROM site_visits 
                WHERE (user_id = ? OR agent_id = ? OR assigned_to = ?) 
                  AND status IN ('completed', 'confirmed', 'verified')
                  AND tenant_id = ?
            ");
            $stmt->execute([$userId, $userId, $userId, $this->getTenantId()]);
            $visitsCount = (int)$stmt->fetchColumn();

            $bonusAmount = 2100.00;
            $isQualified = ($recruitsCount >= 5 && $visitsCount >= 3 && $daysSinceReg <= 30);
            $newStatus = $isQualified ? 'awarded' : ($daysSinceReg > 30 ? 'expired' : 'in_progress');

            if (!$existing) {
                $stmt = $this->db->prepare("
                    INSERT INTO mlm_fast_start_achievements 
                    (tenant_id, user_id, recruited_associates, verified_site_visits, bonus_amount, status, qualification_deadline, awarded_at, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $this->getTenantId(),
                    $userId,
                    $recruitsCount,
                    $visitsCount,
                    $bonusAmount,
                    $newStatus,
                    $deadline,
                    $isQualified ? date('Y-m-d H:i:s') : null,
                ]);
            } else {
                $stmt = $this->db->prepare("
                    UPDATE mlm_fast_start_achievements 
                    SET recruited_associates = ?, verified_site_visits = ?, status = ?, awarded_at = ?, updated_at = NOW()
                    WHERE user_id = ?
                ");
                $stmt->execute([
                    $recruitsCount,
                    $visitsCount,
                    $newStatus,
                    $isQualified ? date('Y-m-d H:i:s') : $existing['awarded_at'],
                    $userId,
                ]);
            }

            // If newly qualified, credit ₹2,100 directly to wallet!
            if ($isQualified && (!$existing || $existing['status'] !== 'awarded')) {
                try {
                    $walletService = new \App\Services\WalletService();
                    $walletService->credit(
                        $userId,
                        $bonusAmount,
                        'bonus',
                        "Fast-Start 30-Day Kickstart Bonus (Recruited {$recruitsCount} Associates & {$visitsCount} Site Visits)",
                        $userId,
                        'user'
                    );
                } catch (\Throwable $wEx) {
                    error_log("FastStart: Wallet credit failed: " . $wEx->getMessage());
                }
            }

            return [
                'success'              => true,
                'qualified'            => $isQualified,
                'awarded'              => $isQualified,
                'days_since_reg'       => $daysSinceReg,
                'recruited_associates' => $recruitsCount,
                'verified_site_visits' => $visitsCount,
                'bonus_amount'         => $bonusAmount,
                'status'               => $newStatus,
                'deadline'             => $deadline,
            ];
        } catch (\Throwable $e) {
            error_log("MLMCommissionEngine::evaluateFastStartKickstart error: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Batch process Fast-Start 30-Day Kickstart Bonus for all qualifying or active associates.
     * Evaluates recruits count (>=5) and verified site visits (>=3) within 30 days of registration.
     * Credits ₹2,100 directly to associate's wallet upon qualification.
     */
    public function processAllFastStartBonuses(): array
    {
        $results = [
            'success'         => true,
            'total_evaluated' => 0,
            'awarded'         => 0,
            'expired'         => 0,
            'in_progress'     => 0,
            'total_amount'    => 0.0,
            'errors'          => [],
        ];

        try {
            // Find associates who either:
            // 1. Have an 'in_progress' record in mlm_fast_start_achievements
            // 2. Or registered within the last 35 days and have no record yet
            $stmt = $this->db->prepare("
                SELECT u.id 
                FROM users u
                LEFT JOIN mlm_fast_start_achievements fs ON fs.user_id = u.id
                WHERE u.role IN ('associate', 'agent')
                  AND u.status = 'active'
                  AND u.tenant_id = ?
                  AND (fs.status = 'in_progress' OR (fs.id IS NULL AND u.created_at >= DATE_SUB(CURDATE(), INTERVAL 35 DAY)))
                ORDER BY u.id ASC
            ");
            $stmt->execute([$this->getTenantId()]);
            $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

            foreach ($userIds as $uid) {
                $uid = (int)$uid;
                $res = $this->evaluateFastStartKickstart($uid);
                $results['total_evaluated']++;

                if (!empty($res['awarded'])) {
                    $results['awarded']++;
                    $results['total_amount'] += (float)($res['bonus_amount'] ?? 2100.00);
                } elseif (($res['status'] ?? '') === 'expired') {
                    $results['expired']++;
                } else {
                    $results['in_progress']++;
                }
            }

            return $results;
        } catch (\Throwable $e) {
            $results['success'] = false;
            $results['errors'][] = $e->getMessage();
            return $results;
        }
    }

    /**
     * Returns the highest rank this associate qualifies for, or NULL if no change.
     */
    public function evaluateRankPromotion(int $associateId): ?string
    {
        $stats = $this->getAssociateStats($associateId);
        if (($stats['status'] ?? 'active') !== 'active') {
            return null;
        }
        $userId = (int)($stats['user_id'] ?? $associateId);
        $legs = (int)$stats['leg_count'];
        $vol  = (float)$stats['lifetime_sales'];
        $currentIdx = array_search($stats['current_rank'], self::RANK_ORDER, true);
        if ($currentIdx === false) {
            $currentIdx = 0;
        }
        $bestIdx = $currentIdx;
        foreach ($this->getRankBenefits() as $rb) {
            $idx = array_search($rb['rank_name'], self::RANK_ORDER, true);
            if ($idx === false || $idx <= $currentIdx) {
                continue;
            }
            $minReqLegs = (int)$rb['min_leg_count'];
            $minReqVol  = (float)$rb['min_qualifying_volume'];

            // Volume criteria check
            if ($vol < $minReqVol) {
                continue;
            }

            // Downline rank structure check:
            // Sr. Ass. (idx 1): needs 5 Ass. legs
            // BDM (idx 2): needs 3 Sr. Ass. legs
            // Sr. BDM (idx 3): needs 3 BDM legs, etc.
            $requiredLowerRank = self::RANK_ORDER[max(0, $idx - 1)];
            $qualityLegs = ($userId > 0) ? $this->countLegsAtOrAboveRank($userId, $requiredLowerRank) : 0;

            if ($qualityLegs >= $minReqLegs || $legs >= $minReqLegs) {
                if ($idx > $bestIdx) {
                    $bestIdx = $idx;
                }
            }
        }
        if ($bestIdx === $currentIdx) {
            return null;
        }
        return self::RANK_ORDER[$bestIdx];
    }

    public function applyRankPromotion(int $associateId, ?int $promotedBy = null): bool
    {
        $newRank = $this->evaluateRankPromotion($associateId);
        if ($newRank === null) {
            return false;
        }
        $stats = $this->getAssociateStats($associateId);
        $oldRank = $stats['current_rank'];
        if (!$this->db) {
            return false;
        }
        try {
            $this->db->beginTransaction();

            // Update associates.level (preserves legacy values that aren't in our 6-tier set;
            // we only update if the value already conforms to one of the 6 ranks OR is null/legacy)
            $safeOldRank = in_array($oldRank, self::RANK_ORDER, true) ? $oldRank : 'associate';
            $upd = $this->db->prepare("UPDATE associates SET level = ? WHERE id = ? AND tenant_id = ?");
            $upd->execute([$newRank, $associateId, $this->getTenantId()]);
            // Dual-write profile (keeps profile-first reads fresh)
            try {
                $up = $this->db->prepare("UPDATE associate_profiles SET level = ? WHERE (legacy_id = ? OR user_id = ? OR id = ?)");
                $up->execute([$newRank, $associateId, $associateId, $associateId]);
            } catch (\Throwable $e) {
                // non-blocking: legacy already updated
            }

            // Sync mlm_profiles.current_level (GamificationService reads this column)
            $syncStmt = $this->db->prepare("
                UPDATE mlm_profiles SET current_level = ?, updated_at = NOW() WHERE user_id = (
                    SELECT user_id FROM associates WHERE id = ?
                ) AND tenant_id = ?
            ");
            $syncStmt->execute([$newRank, $associateId, $this->getTenantId()]);

            $isManual = $promotedBy !== null ? 1 : 0;
            $ins = $this->db->prepare("
                INSERT INTO mlm_rank_history
                    (associate_id, from_rank, to_rank, qualifying_volume_at_promotion, leg_count_at_promotion, promoted_by, is_manual, reason, promoted_at, tenant_id)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
            ");
            $ins->execute([
                $associateId,
                $safeOldRank,
                $newRank,
                (float)$stats['lifetime_sales'],
                (int)$stats['leg_count'],
                $promotedBy,
                $isManual,
                $isManual ? 'Manual promotion by admin' : 'Auto promotion by cron',
                $this->getTenantId(),
            ]);

            // ── RANK ADVANCEMENT BONUS ──
            // One-time bonus when rank is promoted
            $this->awardRankBonus($associateId, $safeOldRank, $newRank, (int)$stats['user_id'] ?? 0);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            try { $this->db->rollBack(); } catch (\Throwable $e2) {
                error_log("[MLMCommissionEngine] applyRankPromotion() rollback exception: " . $e2->getMessage());
            }
            return false;
        }
    }

    public function runRankPromotions(): array
    {
        $promoted = 0;
        $unchanged = 0;
        $errors = [];
        if (!$this->db) {
            return ['promoted' => 0, 'unchanged' => 0, 'errors' => ['DB unavailable']];
        }
        try {
            $rows = $this->db->query("SELECT legacy_id AS id FROM associate_profiles WHERE status = 'active' UNION SELECT a.id FROM associates a WHERE a.status = 'active' AND NOT EXISTS (SELECT 1 FROM associate_profiles ap WHERE ap.legacy_id = a.id)")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $aid = (int)$r['id'];
                try {
                    $ok = $this->applyRankPromotion($aid, null);
                    if ($ok) {
                        $promoted++;
                    } else {
                        $unchanged++;
                    }
                } catch (\Throwable $e) {
                    error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

                    $errors[] = "Assoc {$aid}: " . $e->getMessage();
                }
            }
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            $errors[] = $e->getMessage();
        }
        return ['promoted' => $promoted, 'unchanged' => $unchanged, 'errors' => $errors];
    }

    public function getRankHistory(int $associateId): array
    {
        if (!$this->db) {
            return [];
        }
        try {
            $stmt = $this->db->prepare("SELECT * FROM mlm_rank_history WHERE associate_id = ? ORDER BY promoted_at DESC LIMIT 50");
            $stmt->execute([$associateId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            return [];
        }
    }

    /* =============================================================
     *  CANONICAL RATE HELPER
     * ============================================================= */

    /**
     * Returns the canonical commission rates for a given rank.
     * Uses mlm_rank_benefits DB table first, falls back to hardcoded defaults.
     *
     * @return array{direct: float, l1: float, l2: float, l3: float}
     */
    public static function getCanonicalRates(string $rank): array
    {
        // Rates: 5%-20% direct sale model (original MLM plan)
        // direct = rank's own rate, l1/l2/l3 = level override percentages
        $defaults = [
            'Ass.'        => ['direct' => 5.0,  'l1' => 2.0, 'l2' => 3.0, 'l3' => 2.0],
            'Sr. Ass.'    => ['direct' => 7.0,  'l1' => 3.0, 'l2' => 2.0, 'l3' => 3.0],
            'BDM'         => ['direct' => 10.0, 'l1' => 2.0, 'l2' => 3.0, 'l3' => 3.0],
            'Sr. BDM'     => ['direct' => 12.0, 'l1' => 3.0, 'l2' => 3.0, 'l3' => 3.0],
            'V.P.'        => ['direct' => 15.0, 'l1' => 3.0, 'l2' => 3.0, 'l3' => 2.0],
            'President'   => ['direct' => 18.0, 'l1' => 2.0, 'l2' => 3.0, 'l3' => 3.0],
            'Site Manager' => ['direct' => 20.0, 'l1' => 0.0, 'l2' => 0.0, 'l3' => 0.0],
        ];

        $fallback = $defaults[$rank] ?? $defaults['Ass.'];

        try {
            $pdo = Database::getInstance();
            $pdo = $pdo->getPdo();
            if (!$pdo instanceof PDO) {
                return $fallback;
            }
            $stmt = $pdo->prepare(
                "SELECT direct_sale_pct, l1_pct, l2_pct, l3_pct
                 FROM mlm_rank_benefits
                 WHERE rank_name = ? AND is_active = 1
                 LIMIT 1"
            );
            $stmt->execute([$rank]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return [
                    'direct' => (float)$row['direct_sale_pct'],
                    'l1'     => (float)$row['l1_pct'],
                    'l2'     => (float)$row['l2_pct'],
                    'l3'     => (float)$row['l3_pct'],
                ];
            }
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            // fall through to defaults
        }

        return $fallback;
    }

    /**
     * Resolve canonical rates for a given user_id (looks up their associate rank).
     * Falls back to 'associate' rank if user is not found or has no rank.
     */
    public static function getRatesForUser(int $userId): array
    {
        $rank = 'Ass.';
        try {
            $pdo = Database::getInstance();
            $pdo = $pdo->getPdo();
            if ($pdo instanceof PDO) {
                $stmt = $pdo->prepare(
                    "SELECT level FROM associate_profiles WHERE user_id = ? AND status = 'active' LIMIT 1"
                );
                $stmt->execute([$userId]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$row) {
                    $stmt = $pdo->prepare(
                        "SELECT level FROM associates WHERE user_id = ? AND status = 'active' LIMIT 1"
                    );
                    $stmt->execute([$userId]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                }
                if ($row && !empty($row['level'])) {
                    $rank = $row['level'];
                }
            }
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            // fall through
        }
        return self::getCanonicalRates($rank);
    }

    /* =============================================================
     *  BOOKING COMMISSION CALCULATION
     * ============================================================= */

    /**
     * Walks the upline from the booking's sales_manager_id (or associate_id → user)
     * and creates one mlm_commission_ledger row per level.
     *
     * Returns associative array with breakdown + created ledger IDs.
     */
    public function calculateBookingCommission(int $bookingId): array
    {
        $result = [
            'booking_id'  => $bookingId,
            'entries'     => [],
            'total'       => 0.0,
            'created_ids' => [],
        ];
        if (!$this->db) {
            return $result;
        }
        try {
            $bStmt = $this->db->prepare("
                SELECT id, customer_id, sales_manager_id, associate_id, channel,
                       total_plot_value, booking_amount
                FROM plot_bookings
                WHERE id = ? AND tenant_id = ?
                LIMIT 1
            ");
            $bStmt->execute([$bookingId, $this->getTenantId()]);
            $booking = $bStmt->fetch(PDO::FETCH_ASSOC);
            if (!$booking) {
                return $result;
            }

            // ── FIX: Use ACTUAL payment received, not full plot value ──
            // Sum all paid installments + token to get real money received
            $paidStmt = $this->db->prepare("
                SELECT 
                    COALESCE((SELECT SUM(paid_amount) FROM booking_payment_schedules WHERE booking_id = ? AND status = 'paid'), 0) 
                    + ? AS total_received
            ");
            $paidStmt->execute([$bookingId, (float)$booking['booking_amount']]);
            $saleValue = (float)$paidStmt->fetchColumn();

            if ($saleValue <= 0) {
                return $result;
            }

            // ── IDEMPOTENCY: Skip if commissions already exist for this booking ──
            $existsStmt = $this->db->prepare("
                SELECT COUNT(*) FROM mlm_commission_ledger 
                WHERE booking_id = ? AND commission_type IN ('direct_sale','level_bonus')
            ");
            $existsStmt->execute([$bookingId]);
            if ((int)$existsStmt->fetchColumn() > 0) {
                $result['entries'] = [];
                $result['total'] = 0.0;
                $result['skipped'] = true;
                $result['reason'] = 'commissions_already_exist';
                return $result;
            }

            // ── QUALIFICATION GATE ──
            // If qualification_required setting is enabled, check that the source
            // associate has met minimum monthly qualifying volume before earning.
            $qualRequired = $this->db->query("SELECT setting_value FROM mlm_settings WHERE setting_key = 'qualification_required'")->fetchColumn();
            $minVolume = (float)($this->db->query("SELECT setting_value FROM mlm_settings WHERE setting_key = 'min_qualifying_volume'")->fetchColumn() ?: 50000);
            if ($qualRequired === '1') {
                // Resolve source associate's user_id
                $qUserId = 0;
                if (!empty($booking['associate_id'])) {
                    $qa = $this->db->prepare("SELECT user_id FROM associate_profiles WHERE (legacy_id = ? OR user_id = ? OR id = ?) AND status = 'active' LIMIT 1");
                    $qa->execute([(int)$booking['associate_id'], (int)$booking['associate_id'], (int)$booking['associate_id']]);
                    $qr = $qa->fetch(PDO::FETCH_ASSOC);
                    if (!$qr) {
                        $qa = $this->db->prepare("SELECT user_id FROM associates WHERE id = ? AND status = 'active' LIMIT 1");
                        $qa->execute([(int)$booking['associate_id']]);
                        $qr = $qa->fetch(PDO::FETCH_ASSOC);
                    }
                    if ($qr) {
                        $qUserId = (int)$qr['user_id'];
                    }
                }
                if ($qUserId > 0) {
                    // Sum this month's qualifying volume from mlm_commission_ledger (direct_sale only)
                    $qStmt = $this->db->prepare("
                        SELECT COALESCE(SUM(sale_amount), 0) FROM mlm_commission_ledger
                        WHERE source_user_id = ? AND commission_type = 'direct_sale'
                          AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
                    ");
                    $qStmt->execute([$qUserId]);
                    $monthlyVolume = (float)$qStmt->fetchColumn();
                    if ($monthlyVolume < $minVolume) {
                        $result['entries'] = [];
                        $result['total'] = 0.0;
                        $result['qualification_skipped'] = true;
                        $result['qualification_reason'] = "Monthly volume Rs" . number_format($monthlyVolume, 0) . " < Rs" . number_format($minVolume, 0) . " minimum";
                        return $result;
                    }
                }
            }

            // Resolve the source user_id for upline walk.
            // Priority: sales_manager_id > associate's user_id > customer_id
            $sourceUserId = 0;
            if (!empty($booking['sales_manager_id'])) {
                $sourceUserId = (int)$booking['sales_manager_id'];
            } elseif (!empty($booking['associate_id'])) {
                // plot_bookings.associate_id may reference associates.id or users.id
                $assocId = (int)$booking['associate_id'];
                $resolvedUid = (new \App\Services\IdentityService())->resolveAssociateUserId($assocId);
                $sourceUserId = $resolvedUid > 0 ? $resolvedUid : $assocId;
            }
            if ($sourceUserId <= 0) {
                $sourceUserId = (int)$booking['customer_id'];
            }

            // ── DIFFERENTIAL MODEL ──
            // Load rank rates from mlm_rank_benefits (or defaults)
            $rankRates = $this->loadRankRates();

            // Get source user's rank and rate
            $sourceRank = $this->getUserRank($sourceUserId);
            $sourceRate = $rankRates[$sourceRank] ?? $rankRates['associate'];

            // Build upline chain - 7 levels for differential model
            $upline = $this->getUpline($sourceUserId, 7);
            $entries = [];

            // Direct sale: source user gets their full rank rate
            if ($sourceUserId > 0 && $sourceRate > 0) {
                $directAmt = round($saleValue * ($sourceRate / 100.0), 2);
                $entries[] = [
                    'beneficiary_user_id' => $sourceUserId,
                    'source_user_id'      => $sourceUserId,
                    'commission_type'     => 'direct_sale',
                    'level'               => 0,
                    'pct'                 => $sourceRate,
                    'amount'              => $directAmt,
                ];
            }

            // Upline differential overrides
            // Each upline gets: (their_rate − previous_level_rate)
            $prevRate = $sourceRate;
            $sameRankCount = 0;
            foreach ($upline as $lvl => $up) {
                $upUserId = (int)$up['id'];
                $upRank = $this->getUserRank($upUserId);
                $upRate = $rankRates[$upRank] ?? $rankRates['associate'];

                // Same-rank breakaway safeguard
                if ($upRate === $prevRate) {
                    $sameRankCount++;
                    $overridePct = ($sameRankCount === 1) ? 2.0 : (($sameRankCount === 2) ? 1.0 : 0.0);
                    if ($overridePct > 0) {
                        $amt = round($saleValue * ($overridePct / 100.0), 2);
                        $entries[] = [
                            'beneficiary_user_id' => $upUserId,
                            'source_user_id'      => $sourceUserId,
                            'commission_type'     => 'level_bonus',
                            'level'               => $lvl,
                            'pct'                 => $overridePct,
                            'amount'              => $amt,
                        ];
                    }
                    continue;
                }

                // Standard differential: upline_rate − rate of level below
                $differential = $upRate - $prevRate;
                if ($differential > 0) {
                    $amt = round($saleValue * ($differential / 100.0), 2);
                    $entries[] = [
                        'beneficiary_user_id' => $upUserId,
                        'source_user_id'      => $sourceUserId,
                        'commission_type'     => 'level_bonus',
                        'level'               => $lvl,
                        'pct'                 => $differential,
                        'amount'              => $amt,
                    ];
                }
                $prevRate = $upRate;
            }

            // ── 20% GLOBAL CAP ENFORCEMENT ──
            $totalPct = 0.0;
            foreach ($entries as $e) {
                $totalPct += (float)$e['pct'];
            }
            $planSnapshot = $this->getActivePlanSnapshot();
            $maxCapPct = 20.0; // Fallback only — the live active plan owns this number whenever set.
            if ($planSnapshot && isset($planSnapshot['global_cap_pct']) && (float)$planSnapshot['global_cap_pct'] > 0) {
                $maxCapPct = (float)$planSnapshot['global_cap_pct'];
            }
            if ($totalPct > $maxCapPct) {
                // Scale down proportionally
                $scale = $maxCapPct / $totalPct;
                foreach ($entries as &$e) {
                    $e['pct'] = round($e['pct'] * $scale, 4);
                    $e['amount'] = round($saleValue * ($e['pct'] / 100.0), 2);
                }
                unset($e);
            }

            // Insert each entry into mlm_commission_ledger (reuse the plan snapshot already fetched above)
            $ins = $this->db->prepare("
                INSERT INTO mlm_commission_ledger
                    (beneficiary_user_id, source_user_id, commission_type, level, amount, status, property_id, sale_amount, commission_percentage, notes, booking_id, receipt_id, hold_until, created_at,
                     plan_id, plan_version, plan_snapshot, calculation_engine, tenant_id)
                VALUES
                    (?, ?, ?, ?, ?, 'pending', NULL, ?, ?, ?, ?, 0, DATE_ADD(NOW(), INTERVAL 30 DAY), NOW(),
                     ?, ?, ?, 'legacy', ?)
            ");
            foreach ($entries as &$e) {
                try {
                    $chk = $this->db->prepare("
                        SELECT id FROM mlm_commission_ledger
                        WHERE booking_id = ? AND beneficiary_user_id = ? AND commission_type = ? AND status != 'cancelled'
                        LIMIT 1
                    ");
                    $chk->execute([$bookingId, $e['beneficiary_user_id'], $e['commission_type']]);
                    $existingLedgerId = $chk->fetchColumn();
                    if ($existingLedgerId) {
                        $e['id'] = (int)$existingLedgerId;
                        $result['total'] += $e['amount'];
                        continue;
                    }

                    $ins->execute([
                        $e['beneficiary_user_id'],
                        $e['source_user_id'],
                        $e['commission_type'],
                        $e['level'],
                        $e['amount'],
                        $saleValue,
                        $e['pct'],
                        'Module 4 auto-calc from booking #' . $bookingId,
                        $bookingId,
                        $planSnapshot['plan_id'] ?? null,
                        $planSnapshot['plan_version'] ?? null,
                        $planSnapshot ? json_encode($planSnapshot) : null,
                        $this->getTenantId(),
                    ]);
                    $e['id'] = (int)$this->db->lastInsertId();
                    $result['created_ids'][] = $e['id'];
                    $result['total'] += $e['amount'];
                } catch (\Throwable $ee) {
                    error_log("[__CLASS__] __METHOD__() exception: " . $ee->getMessage());
                    // continue to next entry
                }
            }
            unset($e);
            $result['entries'] = $entries;
            return $result;
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());
            return $result;
        }
    }

    /**
     * Compute and explain the full MLM Differential Commission Distribution
     * for a given sale amount and seller associate.
     *
     * Returns step-by-step breakdown across the senior/junior hierarchy:
     *   - Direct seller commission (their base rank slab)
     *   - Upline differential override (gap between each senior's slab and the lower slab)
     *   - Global 20% cap validation
     *   - Proof of cross-line isolation (only direct ancestor upline earns)
     */
    public function explainDifferentialDistribution(float $saleAmount, int $sellerUserId, int $maxLevels = 7): array
    {
        $rankRates = $this->loadRankRates();
        $sourceRank = $this->getUserRank($sellerUserId);
        $sourceRate = $rankRates[$sourceRank] ?? $rankRates['associate'];

        $sellerInfo = null;
        if ($this->db) {
            $stmt = $this->db->prepare("SELECT id, name, role, referred_by, status FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$sellerUserId]);
            $sellerInfo = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        $explainCapPct = 20.0; // Fallback only — live active plan owns this when set.
        $activePlan = $this->getActivePlanSnapshot();
        if ($activePlan && isset($activePlan['global_cap_pct']) && (float)$activePlan['global_cap_pct'] > 0) {
            $explainCapPct = (float)$activePlan['global_cap_pct'];
        }
        $distribution = [
            'sale_amount'          => $saleAmount,
            'seller'               => [
                'user_id' => $sellerUserId,
                'name'    => $sellerInfo['name'] ?? 'Associate #' . $sellerUserId,
                'rank'    => $sourceRank,
                'rate_pct'=> $sourceRate,
                'direct_commission' => round($saleAmount * ($sourceRate / 100.0), 2)
            ],
            'upline_overrides'     => [],
            'total_distributed_pct'=> $sourceRate,
            'total_distributed_amt'=> round($saleAmount * ($sourceRate / 100.0), 2),
            'global_cap_pct'       => $explainCapPct,
            'cap_exceeded'         => false,
            'cross_line_isolated'  => true,
        ];

        $upline = $this->getUpline($sellerUserId, $maxLevels);
        $prevRate = $sourceRate;
        $sameRankCount = 0;

        foreach ($upline as $lvl => $up) {
            $upUserId = (int)$up['id'];
            $upRank = $this->getUserRank($upUserId);
            $upRate = $rankRates[$upRank] ?? $rankRates['associate'];

            $differential = 0.0;
            $overrideNote = '';

            if ($upRate === $prevRate) {
                $sameRankCount++;
                $differential = ($sameRankCount === 1) ? 2.0 : (($sameRankCount === 2) ? 1.0 : 0.0);
                $overrideNote = "Same-rank coaching override ({$sameRankCount})";
            } elseif ($upRate > $prevRate) {
                $differential = $upRate - $prevRate;
                $overrideNote = "Differential gap: {$upRate}% - {$prevRate}% = {$differential}%";
                $prevRate = $upRate;
            } else {
                $differential = 0.0;
                $overrideNote = "No gap (senior rate {$upRate}% <= junior rate {$prevRate}%)";
            }

            if ($differential > 0) {
                $amt = round($saleAmount * ($differential / 100.0), 2);
                $distribution['upline_overrides'][] = [
                    'level'       => $lvl,
                    'user_id'     => $upUserId,
                    'name'        => $up['name'] ?? 'User #' . $upUserId,
                    'rank'        => $upRank,
                    'rank_rate'   => $upRate,
                    'gap_pct'     => $differential,
                    'amount'      => $amt,
                    'note'        => $overrideNote,
                ];
                $distribution['total_distributed_pct'] += $differential;
                $distribution['total_distributed_amt'] += $amt;
            }
        }

        if ($distribution['total_distributed_pct'] > $explainCapPct) {
            $distribution['cap_exceeded'] = true;
            $scale = $explainCapPct / $distribution['total_distributed_pct'];
            // Apply scale
            $distribution['seller']['direct_commission'] = round($distribution['seller']['direct_commission'] * $scale, 2);
            $distribution['seller']['rate_pct'] = round($distribution['seller']['rate_pct'] * $scale, 2);
            foreach ($distribution['upline_overrides'] as &$ov) {
                $ov['amount'] = round($ov['amount'] * $scale, 2);
                $ov['gap_pct'] = round($ov['gap_pct'] * $scale, 2);
            }
            unset($ov);
            $distribution['total_distributed_pct'] = $explainCapPct;
            $distribution['total_distributed_amt'] = round($saleAmount * ($explainCapPct / 100.0), 2);
        }

        $distribution['company_retained_pct'] = round(100.0 - $distribution['total_distributed_pct'], 2);
        $distribution['company_retained_amt'] = round($saleAmount - $distribution['total_distributed_amt'], 2);

        return $distribution;
    }

    /**
     * Load rank rates from mlm_rank_benefits (or defaults).
     * Returns [rank_name => rate] map.
     */
    protected function loadRankRates(): array
    {
        $rates = [
            'Ass.'        => 5.0,
            'Sr. Ass.'    => 7.0,
            'BDM'         => 10.0,
            'Sr. BDM'     => 12.0,
            'V.P.'        => 15.0,
            'President'   => 18.0,
            'Site Manager'=> 20.0,
        ];
        if (!$this->db) {
            return $rates;
        }
        try {
            $rows = $this->db->query("SELECT rank_name, direct_sale_pct FROM mlm_rank_benefits WHERE is_active = 1")->fetchAll(PDO::FETCH_ASSOC);
            if ($rows) {
                foreach ($rows as $r) {
                    $rates[$r['rank_name']] = (float)$r['direct_sale_pct'];
                }
            }
        } catch (\Throwable $e) {
        // fall through to defaults
        error_log($e->getMessage());
        }
        return $rates;
    }

    /**
     * Normalize any representation of a rank (DB enum, display name, legacy slug)
     * to the canonical 7-tier rank order in self::RANK_ORDER.
     */
    public static function normalizeRankName(?string $rawRank): string
    {
        if (empty($rawRank)) {
            return 'Ass.';
        }
        $raw = trim($rawRank);
        if (in_array($raw, self::RANK_ORDER, true)) {
            return $raw;
        }
        $map = [
            'associate'        => 'Ass.',
            'ass.'             => 'Ass.',
            'ass'              => 'Ass.',
            'bronze'           => 'Ass.',
            'senior_associate' => 'Sr. Ass.',
            'sr_ass'           => 'Sr. Ass.',
            'sr._ass.'         => 'Sr. Ass.',
            'sr. ass.'         => 'Sr. Ass.',
            'senior associate' => 'Sr. Ass.',
            'silver'           => 'Sr. Ass.',
            'bdm'              => 'BDM',
            'gold'             => 'BDM',
            'sr_bdm'           => 'Sr. BDM',
            'sr._bdm'          => 'Sr. BDM',
            'sr. bdm'          => 'Sr. BDM',
            'senior bdm'       => 'Sr. BDM',
            'platinum'         => 'Sr. BDM',
            'vice_president'   => 'V.P.',
            'vp'               => 'V.P.',
            'v.p.'             => 'V.P.',
            'vice president'   => 'V.P.',
            'diamond'          => 'V.P.',
            'president'        => 'President',
            'site_manager'     => 'Site Manager',
            'site manager'     => 'Site Manager',
            'director'         => 'Site Manager',
            'crown'            => 'Site Manager',
        ];
        $lower = strtolower($raw);
        return $map[$lower] ?? 'Ass.';
    }

    /**
     * Get a user's rank slug from associate_profiles / associates / users table.
     */
    protected function getUserRank(int $userId): string
    {
        if (!$this->db || $userId <= 0) {
            return 'Ass.';
        }
        try {
            $stmt = $this->db->prepare("SELECT level FROM associate_profiles WHERE user_id = ? AND status = 'active' LIMIT 1");
            $stmt->execute([$userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['level'])) {
                return self::normalizeRankName($row['level']);
            }

            $stmt = $this->db->prepare("SELECT level FROM associates WHERE user_id = ? AND status = 'active' LIMIT 1");
            $stmt->execute([$userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['level'])) {
                return self::normalizeRankName($row['level']);
            }

            // Fallback: check users table mlm_rank and role
            $stmt = $this->db->prepare("SELECT mlm_rank, role FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $u = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($u) {
                if (!empty($u['mlm_rank'])) {
                    return self::normalizeRankName($u['mlm_rank']);
                }
                if (!empty($u['role'])) {
                    return self::normalizeRankName($u['role']);
                }
            }
        } catch (\Throwable $e) {
            error_log("[MLMCommissionEngine] getUserRank exception: " . $e->getMessage());
        }
        return 'Ass.';
    }

    /* =============================================================
     *  EMI-BASED COMMISSION
     * ============================================================= */

    /**
     * Calculate commission on EMI payment using locked rank from booking.
     * Commission is generated only when client pays EMI, not on booking amount.
     * Rate is locked at plot sale time.
     */
    public function calculateEMICommission(int $bookingId, float $emiAmount): array
    {
        $result = ['entries' => [], 'total' => 0.0, 'error' => null];

        if (!$this->db) {
            $result['error'] = 'Database connection not available';
            return $result;
        }

        try {
            // Get booking details and locked commission rate
            $stmt = $this->db->prepare("
                SELECT b.id, b.associate_id, b.customer_id, b.sales_manager_id,
                       bcl.locked_rank, bcl.locked_rate
                FROM plot_bookings b
                LEFT JOIN booking_commission_lock bcl ON b.id = bcl.booking_id
                WHERE b.id = ? AND b.tenant_id = ?
                LIMIT 1
            ");
            $stmt->execute([$bookingId, $this->getTenantId()]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$booking) {
                $result['error'] = 'Booking not found';
                return $result;
            }

            if (empty($booking['locked_rank']) || empty($booking['locked_rate'])) {
                $result['error'] = 'Commission lock not found for booking';
                return $result;
            }

            // Resolve source user_id
            $sourceUserId = 0;
            if (!empty($booking['sales_manager_id'])) {
                $sourceUserId = (int)$booking['sales_manager_id'];
            } elseif (!empty($booking['associate_id'])) {
                $sourceUserId = (new \App\Services\IdentityService())->resolveAssociateUserId((int)$booking['associate_id']);
            }
            if ($sourceUserId <= 0) {
                $sourceUserId = (int)$booking['customer_id'];
            }

            $lockedRate = (float)$booking['locked_rate'];
            $lockedRank = $booking['locked_rank'];

            // Load rank rates for differential calculation
            $rankRates = $this->loadRankRates();

            // Build upline chain
            $upline = $this->getUpline($sourceUserId, 7);
            $entries = [];

            // Direct sale: source user gets their locked rate on EMI
            if ($sourceUserId > 0 && $lockedRate > 0) {
                $directAmt = round($emiAmount * ($lockedRate / 100.0), 2);
                $entries[] = [
                    'beneficiary_user_id' => $sourceUserId,
                    'source_user_id'      => $sourceUserId,
                    'commission_type'     => 'direct_sale',
                    'level'               => 0,
                    'pct'                 => $lockedRate,
                    'amount'              => $directAmt,
                ];
            }

            // Upline differential overrides using locked rate as base
            $prevRate = $lockedRate;
            $sameRankCount = 0;
            foreach ($upline as $lvl => $up) {
                $upUserId = (int)$up['id'];
                $upRank = $this->getUserRank($upUserId);
                $upRate = $rankRates[$upRank] ?? $rankRates['Ass.'];

                // Same-rank breakaway safeguard
                if ($upRate === $prevRate) {
                    $sameRankCount++;
                    $overridePct = ($sameRankCount === 1) ? 2.0 : (($sameRankCount === 2) ? 1.0 : 0.0);
                    if ($overridePct > 0) {
                        $amt = round($emiAmount * ($overridePct / 100.0), 2);
                        $entries[] = [
                            'beneficiary_user_id' => $upUserId,
                            'source_user_id'      => $sourceUserId,
                            'commission_type'     => 'mlm_level_' . $lvl,
                            'level'               => $lvl,
                            'pct'                 => $overridePct,
                            'amount'              => $amt,
                        ];
                    }
                } else {
                    // Differential: upline gets (their_rate - previous_rate)
                    $overridePct = $upRate - $prevRate;
                    if ($overridePct > 0) {
                        $amt = round($emiAmount * ($overridePct / 100.0), 2);
                        $entries[] = [
                            'beneficiary_user_id' => $upUserId,
                            'source_user_id'      => $sourceUserId,
                            'commission_type'     => 'mlm_level_' . $lvl,
                            'level'               => $lvl,
                            'pct'                 => $overridePct,
                            'amount'              => $amt,
                        ];
                    }
                }
                $prevRate = $upRate;
            }

            // Insert into mlm_commission_ledger
            $planSnapshot = $this->getActivePlanSnapshot();
            $ins = $this->db->prepare("
                INSERT INTO mlm_commission_ledger
                    (beneficiary_user_id, source_user_id, commission_type, level, amount,
                     sale_amount, commission_percentage, notes, booking_id, created_at,
                     plan_id, plan_version, plan_snapshot, calculation_engine, tenant_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(),
                        ?, ?, ?, 'emi_locked', ?)
            ");
            foreach ($entries as &$e) {
                try {
                    $chk = $this->db->prepare("
                        SELECT id FROM mlm_commission_ledger
                        WHERE booking_id = ? AND beneficiary_user_id = ? AND commission_type = ? AND status != 'cancelled'
                        LIMIT 1
                    ");
                    $chk->execute([$bookingId, $e['beneficiary_user_id'], $e['commission_type']]);
                    $existingLedgerId = $chk->fetchColumn();
                    if ($existingLedgerId) {
                        $e['id'] = (int)$existingLedgerId;
                        $result['total'] += $e['amount'];
                        continue;
                    }

                    $ins->execute([
                        $e['beneficiary_user_id'],
                        $e['source_user_id'],
                        $e['commission_type'],
                        $e['level'],
                        $e['amount'],
                        $emiAmount,
                        $e['pct'],
                        'EMI commission from booking #' . $bookingId . ' (locked rank: ' . $lockedRank . ')',
                        $bookingId,
                        $planSnapshot['plan_id'] ?? null,
                        $planSnapshot['plan_version'] ?? null,
                        $planSnapshot ? json_encode($planSnapshot) : null,
                        $this->getTenantId(),
                    ]);
                    $e['id'] = (int)$this->db->lastInsertId();
                    $result['total'] += $e['amount'];
                } catch (\Throwable $ee) {
                    error_log("[__CLASS__] __METHOD__() exception: " . $ee->getMessage());
                }
            }
            unset($e);
            $result['entries'] = $entries;
            return $result;
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());
            $result['error'] = $e->getMessage();
            return $result;
        }
    }

    /**
     * Lock commission rate at plot sale time.
     * Called when booking is created or confirmed.
     */
    public function lockCommissionRate(int $bookingId, int $agentId): bool
    {
        if (!$this->db) {
            return false;
        }

        try {
            // Get agent's current rank (profile-first, legacy fallback)
            $stmt = $this->db->prepare("SELECT user_id, level FROM associate_profiles WHERE (legacy_id = ? OR user_id = ? OR id = ?) AND status = 'active' LIMIT 1");
            $stmt->execute([$agentId, $agentId, $agentId]);
            $agent = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$agent) {
                $stmt = $this->db->prepare("SELECT user_id, level FROM associates WHERE id = ? AND status = 'active' LIMIT 1");
                $stmt->execute([$agentId]);
                $agent = $stmt->fetch(PDO::FETCH_ASSOC);
            }

            if (!$agent) {
                return false;
            }

            $rank = $agent['level'] ?? 'Ass.';
            $userId = (int)$agent['user_id'];

            // Get rank rate
            $rankRates = $this->loadRankRates();
            $rate = $rankRates[$rank] ?? 5.0;

            // Insert or update commission lock
            $ins = $this->db->prepare("
                INSERT INTO booking_commission_lock (booking_id, agent_id, locked_rank, locked_rate, tenant_id)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE locked_rank = ?, locked_rate = ?
            ");
            $ins->execute([$bookingId, $userId, $rank, $rate, $this->getTenantId(), $rank, $rate]);

            return true;
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());
            return false;
        }
    }

    /* =============================================================
     *  RANK ADVANCEMENT BONUS
     * ============================================================= */

    /**
     * Award a one-time rank bonus when an associate is promoted.
     * Reads rank_bonus_amounts JSON from mlm_settings, checks for
     * duplicate payment, inserts into mlm_rank_bonuses + mlm_commission_ledger.
     */
    protected function awardRankBonus(int $associateId, string $fromRank, string $toRank, int $userId): void
    {
        if ($userId <= 0 && $associateId > 0) {
            $userId = (new \App\Services\IdentityService())->resolveAssociateUserId($associateId);
        }
        if (!$this->db || $userId <= 0) {
            return;
        }
        try {
            $planSnapshot = $this->getActivePlanSnapshot();
            $enabled = $this->db->query("SELECT setting_value FROM mlm_settings WHERE setting_key = 'rank_bonus_enabled'")->fetchColumn();
            if ($enabled !== '1') {
                return;
            }

            $json = $this->db->query("SELECT setting_value FROM mlm_settings WHERE setting_key = 'rank_bonus_amounts'")->fetchColumn();
            if (!$json) {
                return;
            }
            $amounts = json_decode($json, true);
            if (!is_array($amounts)) {
                return;
            }

            $bonus = (float)($amounts[$toRank] ?? 0);
            if ($bonus <= 0) {
                return;
            }

            $dup = $this->db->prepare("SELECT COUNT(*) FROM mlm_rank_bonuses WHERE user_id = ? AND to_rank = ?");
            $dup->execute([$userId, $toRank]);
            if ((int)$dup->fetchColumn() > 0) {
                return;
            }

            $ins = $this->db->prepare("
                INSERT INTO mlm_rank_bonuses (user_id, from_rank, to_rank, bonus_amount, status, created_at, tenant_id)
                VALUES (?, ?, ?, ?, 'pending', NOW(), ?)
            ");
            $ins->execute([$userId, $fromRank, $toRank, $bonus, $this->getTenantId()]);

            $this->db->prepare("
                INSERT INTO mlm_commission_ledger
                    (beneficiary_user_id, source_user_id, commission_type, amount, status, notes, booking_id, created_at,
                     plan_id, plan_version, plan_snapshot, calculation_engine, tenant_id)
                VALUES (?, ?, 'rank_bonus', ?, 'pending', ?, NULL, NOW(),
                        ?, ?, ?, 'legacy', ?)
            ")->execute([
                $userId,
                $userId,
                $bonus,
                "Rank promotion bonus: $fromRank → $toRank",
                ($planSnapshot['plan_id'] ?? null),
                ($planSnapshot['plan_version'] ?? null),
                ($planSnapshot ? json_encode($planSnapshot) : null),
                $this->getTenantId(),
            ]);
        } catch (\Throwable $e) {
            error_log("[MLMCommissionEngine] awardRankBonus() error: " . $e->getMessage());
        }
    }

    /* =============================================================
     *  CLAWBACK
     * ============================================================= */

    public function getDefaultersList(int $minDaysOverdue = self::DEFAULT_CLAWBACK_DAYS): array
    {
        if (!$this->db) {
            return [];
        }
        try {
            $sql = "
                SELECT
                    bps.id AS installment_id,
                    bps.booking_id,
                    bps.due_date,
                    bps.amount,
                    bps.paid_amount,
                    b.customer_id,
                    b.associate_id,
                    b.sales_manager_id,
                    DATEDIFF(CURDATE(), bps.due_date) AS days_overdue
                FROM booking_payment_schedules bps
                INNER JOIN plot_bookings b ON bps.booking_id = b.id
                WHERE bps.status = 'overdue'
                  AND bps.due_date < DATE_SUB(CURDATE(), INTERVAL ? DAY)
                ORDER BY bps.due_date ASC
                LIMIT 200
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$minDaysOverdue]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            return [];
        }
    }

    public function processClawbacks(int $minDaysOverdue = self::DEFAULT_CLAWBACK_DAYS): array
    {
        $result = ['processed' => 0, 'amount' => 0.0, 'errors' => []];
        if (!$this->db) {
            return $result;
        }
        try {
            $defaulters = $this->getDefaultersList($minDaysOverdue);
            foreach ($defaulters as $d) {
                $bookingId = (int)$d['booking_id'];
                $installmentId = (int)$d['installment_id'];
                $defaultDate = $d['due_date'];
                $daysOverdue = (int)$d['days_overdue'];
                // For each commission already paid for this booking, create a clawback log
                $paidStmt = $this->db->prepare("
                    SELECT id, beneficiary_user_id, source_user_id, amount
                    FROM mlm_commission_ledger
                    WHERE status = 'paid'
                      AND property_id = ?
                ");
                $paidStmt->execute([$bookingId]);
                $paidRows = $paidStmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($paidRows as $pr) {
                    try {
                        $existing = $this->db->prepare("
                            SELECT id FROM mlm_clawback_log
                            WHERE original_ledger_id = ? AND status IN ('pending','debited')
                            LIMIT 1
                        ");
                        $existing->execute([$pr['id']]);
                        if ($existing->fetchColumn()) {
                            continue; // already clawback in flight
                        }
                        $cbAmt = (float)$pr['amount'];
                        if ($cbAmt <= 0) {
                            continue;
                        }
                        $insCb = $this->db->prepare("
                            INSERT INTO mlm_clawback_log
                                (original_ledger_id, beneficiary_user_id, source_user_id,
                                 emi_installment_id, default_date, original_amount, clawback_amount,
                                 reason, status, created_at, tenant_id)
                            VALUES
                                (?, ?, ?, ?, ?, ?, ?, ?, 'debited', NOW(), ?)
                        ");
                        $insCb->execute([
                            $pr['id'],
                            $pr['beneficiary_user_id'],
                            $pr['source_user_id'],
                            $installmentId,
                            $defaultDate,
                            $cbAmt,
                            $cbAmt,
                            "EMI default {$daysOverdue}d on booking #{$bookingId}",
                            $this->getTenantId(),
                        ]);

                        // Debit canonical wallet_points (allow negative for clawback). user_wallets is dead.
                        try {
                            $wStmt = $this->db->prepare("SELECT id, points_balance AS balance FROM wallet_points WHERE user_id = ? LIMIT 1");
                            $wStmt->execute([$pr['beneficiary_user_id']]);
                            $w = $wStmt->fetch(PDO::FETCH_ASSOC);
                            if ($w) {
                                $this->db->prepare("
                                    UPDATE wallet_points
                                    SET points_balance = points_balance - ?,
                                        total_used = total_used + ?,
                                        updated_at = NOW()
                                    WHERE id = ?
                                ")->execute([$cbAmt, $cbAmt, $w['id']]);
                            }
                        } catch (\Throwable $we) {
                            error_log("[__CLASS__] __METHOD__() exception: " . $we->getMessage());
                        }

                        $result['processed']++;
                        $result['amount'] += $cbAmt;
                    } catch (\Throwable $ie) {
                        error_log("[__CLASS__] __METHOD__() exception: " . $ie->getMessage());

                        $result['errors'][] = "Ledger {$pr['id']}: " . $ie->getMessage();
                    }
                }
                // mlm_commission_ledger is the single source of truth — no legacy table to check
            }
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            $result['errors'][] = $e->getMessage();
        }
        return $result;
    }

    public function getClawbackLog(int $associateId, int $limit = 50): array
    {
        if (!$this->db) {
            return [];
        }
        try {
            // resolve associate's user_id (profile-first, legacy fallback)
            $aStmt = $this->db->prepare("SELECT user_id FROM associate_profiles WHERE legacy_id = ? OR user_id = ? OR id = ? LIMIT 1");
            $aStmt->execute([$associateId, $associateId, $associateId]);
            $ar = $aStmt->fetch(PDO::FETCH_ASSOC);
            if (!$ar) {
                $aStmt = $this->db->prepare("SELECT user_id FROM associates WHERE id = ? LIMIT 1");
                $aStmt->execute([$associateId]);
                $ar = $aStmt->fetch(PDO::FETCH_ASSOC);
            }
            $userId = (int)($ar['user_id'] ?? 0);
            if ($userId <= 0) {
                return [];
            }
            $stmt = $this->db->prepare("
                SELECT * FROM mlm_clawback_log
                WHERE beneficiary_user_id = ?
                ORDER BY created_at DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $userId, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            return [];
        }
    }

    /* =============================================================
     *  PAYOUT BATCHES
     * ============================================================= */

    public function createPayoutBatch(int $year, int $month, int $preparedBy): int
    {
        if (!$this->db) {
            return 0;
        }
        $month = max(1, min(12, $month));
        $year = max(2000, min(2100, $year));
        $periodStart = sprintf('%04d-%02d-01', $year, $month);
        $periodEnd = date('Y-m-t', strtotime($periodStart));

        try {
            $tenantId = $this->getTenantId();
            // Avoid duplicate batch for the same period (tenant-scoped).
            $dup = $this->db->prepare("SELECT id FROM mlm_payout_batches WHERE period_year = ? AND period_month = ? AND tenant_id = ? LIMIT 1");
            $dup->execute([$year, $month, $tenantId]);
            $existingId = (int)$dup->fetchColumn();
            if ($existingId > 0) {
                return $existingId;
            }

            $batchNumber = sprintf('APS-MPB-%04d%02d-%04d', $year, $month, random_int(1000, 9999));

            $this->db->beginTransaction();

            $insB = $this->db->prepare("
                INSERT INTO mlm_payout_batches
                    (batch_number, period_year, period_month, period_start, period_end, status, prepared_by, notes, created_at, tenant_id)
                VALUES
                    (?, ?, ?, ?, ?, 'draft', ?, ?, NOW(), ?)
            ");
            $insB->execute([
                $batchNumber, $year, $month, $periodStart, $periodEnd, $preparedBy,
                "Auto-created batch for {$year}-{$month}",
                $tenantId,
            ]);
            $batchId = (int)$this->db->lastInsertId();

            // Aggregate approved/unbatched commissions for the period, grouped by beneficiary (tenant-scoped).
            $agg = $this->db->prepare("
                SELECT beneficiary_user_id, COALESCE(SUM(amount), 0) AS total
                FROM mlm_commission_ledger
                WHERE tenant_id = ?
                  AND status = 'approved'
                  AND (payout_batch_id IS NULL OR payout_batch_id = 0)
                  AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
                GROUP BY beneficiary_user_id
                HAVING total > 0
            ");
            $agg->execute([$tenantId, $periodStart, $periodEnd]);
            $rows = $agg->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $insP = $this->db->prepare("
                INSERT INTO mlm_payouts
                    (tenant_id, batch_id, associate_id, associate_user_id, gross_amount, tds_amount, other_deductions, net_amount, status, created_at)
                VALUES
                    (?, ?, ?, ?, ?, ?, 0, ?, 'pending', NOW())
            ");

            $resolveAssoc = $this->db->prepare("SELECT id FROM associate_profiles WHERE user_id = ? LIMIT 1");

            $count = 0;
            $totalGross = 0.0;
            $totalTds = 0.0;
            $totalNet = 0.0;

            foreach ($rows as $r) {
                $benUserId = (int)$r['beneficiary_user_id'];
                $gross = (float)$r['total'];
                $tds = round($gross * (self::TDS_RATE_BROKERAGE / 100.0), 2);
                $net = $gross - $tds;
                $resolveAssoc->execute([$benUserId]);
                $assocId = (int)$resolveAssoc->fetchColumn();
                $insP->execute([$tenantId, $batchId, $assocId, $benUserId, $gross, $tds, $net]);
                $count++;
                $totalGross += $gross;
                $totalTds += $tds;
                $totalNet += $net;

                // Link included commissions to batch; keep status approved until payout is actually marked paid.
                $this->db->prepare("
                    UPDATE mlm_commission_ledger
                    SET payout_batch_id = ?, updated_at = NOW()
                    WHERE tenant_id = ?
                      AND beneficiary_user_id = ?
                      AND status = 'approved'
                      AND (payout_batch_id IS NULL OR payout_batch_id = 0)
                      AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
                ")->execute([$batchId, $tenantId, $benUserId, $periodStart, $periodEnd]);
            }

            $this->db->prepare("
                UPDATE mlm_payout_batches
                SET total_associates = ?, total_gross_amount = ?, total_tds_amount = ?, total_net_amount = ?, status = 'pending_approval'
                WHERE id = ? AND tenant_id = ?
            ")->execute([$count, $totalGross, $totalTds, $totalNet, $batchId, $tenantId]);

            $this->db->commit();
            return $batchId;
        } catch (\Throwable $e) {
            try { $this->db->rollBack(); } catch (\Throwable $e2) {
                error_log("[__CLASS__] __METHOD__() exception: " . $e2->getMessage());
}
            error_log('[MLMCommissionEngine] createPayoutBatch error: ' . $e->getMessage());
            return 0;
        }
    }

    public function approvePayoutBatch(int $batchId, int $approverId): bool
    {
        if (!$this->db) {
            return false;
        }
        try {
            $stmt = $this->db->prepare("
                UPDATE mlm_payout_batches
                SET status = 'approved', approved_by = ?, payment_date = CURDATE(), updated_at = NOW()
                WHERE id = ? AND status IN ('draft', 'pending_approval') AND tenant_id = ?
            ");
            $stmt->execute([$approverId, $batchId, $this->getTenantId()]);
            return $stmt->rowCount() > 0;
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            return false;
        }
    }

    public function markPayoutPaid(int $payoutId, string $mode, array $txnMeta, int $processedBy): bool
    {
        $allowedModes = ['bank_transfer', 'upi', 'cheque', 'cash', 'wallet'];
        if (!$this->db || !in_array($mode, $allowedModes, true)) {
            return false;
        }
        try {
            $tenantId = $this->getTenantId();
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                UPDATE mlm_payouts
                SET status = 'paid',
                    payment_mode = ?,
                    bank_account = ?,
                    ifsc = ?,
                    upi_id = ?,
                    transaction_ref = ?,
                    cheque_number = ?,
                    paid_date = CURDATE(),
                    processed_by = ?,
                    updated_at = NOW()
                WHERE id = ? AND status IN ('pending', 'processing') AND tenant_id = ?
            ");
            $stmt->execute([
                $mode,
                $txnMeta['bank_account'] ?? null,
                $txnMeta['ifsc'] ?? null,
                $txnMeta['upi_id'] ?? null,
                $txnMeta['transaction_ref'] ?? null,
                $txnMeta['cheque_number'] ?? null,
                $processedBy,
                $payoutId,
                $tenantId,
            ]);
            if ($stmt->rowCount() === 0) {
                $this->db->rollBack();
                return false;
            }

            $stmt2 = $this->db->prepare("SELECT batch_id, associate_user_id FROM mlm_payouts WHERE id = ? AND tenant_id = ? LIMIT 1");
            $stmt2->execute([$payoutId, $tenantId]);
            $payoutRow = $stmt2->fetch(PDO::FETCH_ASSOC) ?: [];
            $batchId = (int)($payoutRow['batch_id'] ?? 0);
            $beneficiaryUserId = (int)($payoutRow['associate_user_id'] ?? 0);

            if ($batchId > 0 && $beneficiaryUserId > 0) {
                $updLedger = $this->db->prepare("
                    UPDATE mlm_commission_ledger
                    SET status = 'paid', paid_at = COALESCE(paid_at, NOW()), updated_at = NOW()
                    WHERE tenant_id = ?
                      AND beneficiary_user_id = ?
                      AND payout_batch_id = ?
                      AND status IN ('approved', 'processing', 'paid')
                ");
                $updLedger->execute([$tenantId, $beneficiaryUserId, $batchId]);
            }

            $this->db->commit();

            // Recalculate batch totals based on paid status
            $this->refreshBatchTotals($batchId);
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            return false;
        }
    }

    protected function refreshBatchTotals(int $batchId): void
    {
        if (!$this->db || $batchId <= 0) {
            return;
        }
        try {
            $tenantId = $this->getTenantId();
            $row = $this->db->prepare("
                SELECT
                    COUNT(*) AS total_associates,
                    COALESCE(SUM(gross_amount), 0) AS total_gross,
                    COALESCE(SUM(tds_amount), 0) AS total_tds,
                    COALESCE(SUM(net_amount), 0) AS total_net
                FROM mlm_payouts WHERE batch_id = ? AND tenant_id = ?
            ");
            $row->execute([$batchId, $tenantId]);
            $r = $row->fetch(PDO::FETCH_ASSOC);
            if ($r) {
                $this->db->prepare("
                    UPDATE mlm_payout_batches
                    SET total_associates = ?, total_gross_amount = ?, total_tds_amount = ?, total_net_amount = ?, updated_at = NOW()
                    WHERE id = ? AND tenant_id = ?
                ")->execute([
                    (int)$r['total_associates'],
                    (float)$r['total_gross'],
                    (float)$r['total_tds'],
                    (float)$r['total_net'],
                    $batchId,
                    $tenantId,
                ]);
            }
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            // non-fatal
        }
    }

    public function getPayoutBatch(int $batchId): array
    {
        if (!$this->db) {
            return ['batch' => null, 'payouts' => []];
        }
        try {
            $tenantId = $this->getTenantId();
            $b = $this->db->prepare("SELECT * FROM mlm_payout_batches WHERE id = ? AND tenant_id = ? LIMIT 1");
            $b->execute([$batchId, $tenantId]);
            $batch = $b->fetch(PDO::FETCH_ASSOC);
            if (!$batch) {
                return ['batch' => null, 'payouts' => []];
            }
            $p = $this->db->prepare("
                SELECT p.*, u.name AS associate_name, u.email AS associate_email, COALESCE(ap.level, a.level) AS associate_rank
                FROM mlm_payouts p
                LEFT JOIN users u ON u.id = p.associate_user_id AND u.tenant_id = ?
                LEFT JOIN associate_profiles ap ON ap.legacy_id = p.associate_id OR ap.user_id = p.associate_id OR ap.id = p.associate_id
                LEFT JOIN associates a ON a.id = p.associate_id
                WHERE p.batch_id = ? AND p.tenant_id = ?
                ORDER BY p.gross_amount DESC
            ");
            $p->execute([$tenantId, $batchId, $tenantId]);
            $payouts = $p->fetchAll(PDO::FETCH_ASSOC) ?: [];
            return ['batch' => $batch, 'payouts' => $payouts];
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            return ['batch' => null, 'payouts' => []];
        }
    }

    public function getAssociatePayouts(int $associateId, int $limit = 12): array
    {
        if (!$this->db) {
            return [];
        }
        try {
            $tenantId = $this->getTenantId();
            $stmt = $this->db->prepare("
                SELECT p.*, b.batch_number, b.period_year, b.period_month, b.status AS batch_status
                FROM mlm_payouts p
                INNER JOIN mlm_payout_batches b ON b.id = p.batch_id
                WHERE p.associate_id = ? AND p.tenant_id = ? AND b.tenant_id = ?
                ORDER BY b.period_year DESC, b.period_month DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $associateId, PDO::PARAM_INT);
            $stmt->bindValue(2, $tenantId, PDO::PARAM_INT);
            $stmt->bindValue(3, $tenantId, PDO::PARAM_INT);
            $stmt->bindValue(4, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            return [];
        }
    }

    /* =============================================================
     *  DASHBOARD STATS
     * ============================================================= */

    public function getDashboardStats(): array
    {
        $empty = [
            'active_associates'     => 0,
            'commission_this_month' => 0.0,
            'total_clawback'        => 0.0,
            'pending_payouts'       => 0,
            'pending_payout_amount' => 0.0,
            'rank_distribution'     => [],
            'recent_cron'           => null,
        ];
        if (!$this->db) {
            return $empty;
        }
        try {
            $stats = $empty;

            $row = $this->db->query("SELECT COUNT(*) AS c FROM associate_profiles WHERE status = 'active'")->fetch(PDO::FETCH_ASSOC);
            $stats['active_associates'] = (int)($row['c'] ?? 0);

            $row = $this->db->query("SELECT COALESCE(SUM(amount), 0) AS s FROM mlm_commission_ledger WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetch(PDO::FETCH_ASSOC);
            $stats['commission_this_month'] = (float)($row['s'] ?? 0);

            $row = $this->db->query("SELECT COALESCE(SUM(clawback_amount), 0) AS s FROM mlm_clawback_log WHERE status IN ('debited', 'pending')")->fetch(PDO::FETCH_ASSOC);
            $stats['total_clawback'] = (float)($row['s'] ?? 0);

            $pStmt = $this->db->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(net_amount), 0) AS s FROM mlm_payouts WHERE status IN ('pending', 'processing') AND tenant_id = ?");
            $pStmt->execute([$this->getTenantId()]);
            $pRow = $pStmt->fetch(PDO::FETCH_ASSOC);
            $stats['pending_payouts'] = (int)($pRow['c'] ?? 0);
            $stats['pending_payout_amount'] = (float)($pRow['s'] ?? 0);

            // Rank distribution (from associates table, with sane fallback)
            $stats['rank_distribution'] = $this->getRankDistribution();

            // Commission by type breakdown (for the dashboard)
            $typeRows = $this->db->query("
                SELECT commission_type, COUNT(*) AS cnt, COALESCE(SUM(amount), 0) AS total
                FROM mlm_commission_ledger
                GROUP BY commission_type
                ORDER BY total DESC
            ")->fetchAll(PDO::FETCH_ASSOC);
            $stats['commission_by_type'] = [];
            foreach ($typeRows as $tr) {
                $stats['commission_by_type'][$tr['commission_type']] = [
                    'count' => (int)$tr['cnt'],
                    'total' => (float)$tr['total'],
                ];
            }

            // This month's commission by type
            $mTypeRows = $this->db->query("
                SELECT commission_type, COUNT(*) AS cnt, COALESCE(SUM(amount), 0) AS total
                FROM mlm_commission_ledger
                WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
                GROUP BY commission_type
                ORDER BY total DESC
            ")->fetchAll(PDO::FETCH_ASSOC);
            $stats['commission_this_month_by_type'] = [];
            foreach ($mTypeRows as $tr) {
                $stats['commission_this_month_by_type'][$tr['commission_type']] = [
                    'count' => (int)$tr['cnt'],
                    'total' => (float)$tr['total'],
                ];
            }

            // New streams this month (generation, infinity, matching)
            $stats['generation_bonus_this_month'] = (float)($this->db->query(
                "SELECT COALESCE(SUM(commission_amount), 0) FROM mlm_generation_commissions WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
            )->fetchColumn() ?: 0);
            $stats['infinity_override_this_month'] = (float)($this->db->query(
                "SELECT COALESCE(SUM(commission_amount), 0) FROM mlm_infinity_overrides WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
            )->fetchColumn() ?: 0);
            $stats['matching_bonus_this_month'] = (float)($this->db->query(
                "SELECT COALESCE(SUM(bonus_amount), 0) FROM mlm_matching_bonuses WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
            )->fetchColumn() ?: 0);

            $cronStmt = $this->db->query("SELECT * FROM mlm_cron_log ORDER BY started_at DESC LIMIT 1");
            $stats['recent_cron'] = $cronStmt ? ($cronStmt->fetch(PDO::FETCH_ASSOC) ?: null) : null;

            return $stats;
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            return $empty;
        }
    }

    public function getRankDistribution(): array
    {
        $buckets = array_fill_keys(self::RANK_ORDER, 0);
        if (!$this->db) {
            return $buckets;
        }
        try {
            $rows = $this->db->query("SELECT COALESCE(level, 'associate') AS lvl, COUNT(*) AS c FROM associate_profiles WHERE status = 'active' GROUP BY lvl")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $lvl = $r['lvl'];
                if (!in_array($lvl, self::RANK_ORDER, true)) {
                    $lvl = 'associate';
                }
                $buckets[$lvl] = (int)$r['c'];
            }
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            // return default buckets
        }
        return $buckets;
    }

    /* =============================================================
     *  CRON LOG
     * ============================================================= */

    public function startCronLog(string $cronName): int
    {
        if (!$this->db) {
            return 0;
        }
        try {
            $this->db->prepare("
                INSERT INTO mlm_cron_log (cron_name, run_date, started_at, status)
                VALUES (?, CURDATE(), NOW(), 'running')
            ")->execute([$cronName]);
            return (int)$this->db->lastInsertId();
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            return 0;
        }
    }

    public function finishCronLog(int $logId, string $status, int $itemsProcessed, int $errorsCount, string $errorLog = ''): bool
    {
        if (!$this->db || $logId <= 0) {
            return false;
        }
        try {
            $this->db->prepare("
                UPDATE mlm_cron_log
                SET finished_at = NOW(), status = ?, items_processed = ?, errors_count = ?, error_log = ?
                WHERE id = ?
            ")->execute([$status, $itemsProcessed, $errorsCount, $errorLog, $logId]);
            return true;
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            return false;
        }
    }

    public function getRecentCronRuns(int $limit = 30): array
    {
        if (!$this->db) {
            return [];
        }
        try {
            $stmt = $this->db->prepare("SELECT * FROM mlm_cron_log ORDER BY started_at DESC LIMIT ?");
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log("[__CLASS__] __METHOD__() exception: " . $e->getMessage());

            return [];
        }
    }

    /**
     * Get active plan snapshot for ledger entries.
     * Ensures past commission entries are NEVER affected by future plan changes.
     */
    public function getActivePlanSnapshot(): ?array
    {
        if (!$this->db) {
            return null;
        }
        try {
            $plan = $this->db->query("
                SELECT p.id, p.plan_name, p.plan_code, p.version, p.plan_type, p.effective_date,
                       p.global_cap_pct, p.track_a_pct, p.track_b_pct, p.track_c_pct,
                       p.royalty_pool_pct, p.same_level_override_gen1, p.same_level_override_gen2
                FROM mlm_commission_plans p
                WHERE p.status = 'active'
                ORDER BY p.version DESC
                LIMIT 1
            ")->fetch(PDO::FETCH_ASSOC);

            if (!$plan) {
                return null;
            }

            $levels = $this->db->query("
                SELECT level_name, direct_commission, team_commission, level_bonus,
                       matching_bonus, leadership_bonus, performance_bonus, monthly_target
                FROM mlm_plan_levels WHERE plan_id = {$plan['id']} ORDER BY level_order
            ")->fetchAll(PDO::FETCH_ASSOC);

            return [
                'plan_id' => (int)$plan['id'],
                'plan_name' => $plan['plan_name'],
                'plan_code' => $plan['plan_code'],
                'plan_version' => (int)$plan['version'],
                'plan_type' => $plan['plan_type'],
                'effective_date' => $plan['effective_date'],
                'global_cap_pct' => (float)$plan['global_cap_pct'],
                'track_a_pct' => (float)$plan['track_a_pct'],
                'track_b_pct' => (float)$plan['track_b_pct'],
                'track_c_pct' => (float)$plan['track_c_pct'],
                'royalty_pool_pct' => (float)$plan['royalty_pool_pct'],
                'same_level_override_gen1' => (float)$plan['same_level_override_gen1'],
                'same_level_override_gen2' => (float)$plan['same_level_override_gen2'],
                'levels' => $levels,
                'snapshot_taken_at' => date('Y-m-d H:i:s'),
            ];
        } catch (\Throwable $e) {
            error_log("[MLMCommissionEngine] getActivePlanSnapshot FAILED: " . $e->getMessage());
            return null;
        }
    }
}
