<?php
namespace App\Services;

use App\Core\Database\Database;

class RankEvaluationService
{
    use \App\Traits\ServiceTenantTrait;

    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Canonical rank criteria source: mlm_rank_benefits
     * - min_qualifying_volume = required business volume
     * - min_leg_count = required direct legs/referrals (count)
     * - team_requirement = required total team (if configured)
     *
     * NOTE: "quality" rules like "3 Sr Associates required for BDM" are not modeled
     * in schema yet; this evaluates the configured numeric criteria honestly.
     */
    public function evaluateAll()
    {
        $profiles = $this->db->fetchAll("SELECT * FROM mlm_profiles WHERE status = 'active'" . $this->tenantSql());
        $results = [];
        foreach ($profiles as $profile) {
            $results[] = $this->evaluate((int)$profile['user_id']);
        }
        return $results;
    }

    public function evaluate($userId)
    {
        $profile = $this->db->fetch("SELECT * FROM mlm_profiles WHERE user_id = ?" . $this->tenantSql(), [(int)$userId]);
        if (!$profile) {
            return ['user_id' => $userId, 'error' => 'No MLM profile found'];
        }

        $currentLevel = (string)($profile['current_level'] ?? 'associate');
        $ranks = $this->getCanonicalRanks();
        if (empty($ranks)) {
            return ['user_id' => $userId, 'error' => 'No rank criteria configured'];
        }

        $metrics = $this->getMetrics((int)$userId, $profile);

        $highestEligible = null;
        $highestOrder = -1;
        foreach ($ranks as $rank) {
            if ($this->meetsCriteria($rank, $metrics)) {
                $highestEligible = $rank;
                $highestOrder = (int)$rank['rank_order'];
            }
        }

        $currentOrder = $this->rankOrderForName($currentLevel, $ranks);
        $eligibleName = $highestEligible['canonical_name'] ?? $currentLevel;
        $eligibleOrder = $highestOrder >= 0 ? $highestOrder : $currentOrder;

        $promoted = false;
        $fromLevel = $currentLevel;
        // Promote only forward; never auto-demote.
        if ($highestEligible !== null && $eligibleOrder > $currentOrder) {
            $this->db->query(
                "UPDATE mlm_profiles SET current_level = ?, rank_updated_at = NOW() WHERE user_id = ?" . $this->tenantSql(),
                [$eligibleName, (int)$userId]
            );

            // Sync associates.level (extension table) with new rank
            try {
                $this->db->query(
                    "UPDATE associates SET level = ? WHERE user_id = ?" . $this->tenantSql(),
                    [$eligibleName, (int)$userId]
                );
            } catch (\Throwable $e) { error_log($e->getMessage()); }

            // Log to mlm_rank_history
            try {
                $insertCols = array_merge(['associate_id', 'from_rank', 'to_rank', 'qualifying_volume_at_promotion', 'leg_count_at_promotion', 'promoted_at'], array_keys($this->tenantInsertData()));
                $insertVals = array_merge([(int)$userId, $fromLevel, $eligibleName, $metrics['qualifying_volume'], $metrics['direct_referrals'], date('Y-m-d H:i:s')], array_values($this->tenantInsertData()));
                $placeholders = implode(',', array_fill(0, count($insertCols), '?'));
                $this->db->query(
                    "INSERT INTO mlm_rank_history (" . implode(', ', $insertCols) . ") VALUES (" . $placeholders . ")",
                    $insertVals
                );
            } catch (\Throwable $e) { error_log($e->getMessage()); }

            // Broadcast rank change via WebSocket
            try {
                \App\Services\WebSocketBroadcaster::broadcastToUser((int)$userId, [
                    'event'     => 'rank_promoted',
                    'user_id'   => (int)$userId,
                    'from_rank' => $fromLevel,
                    'to_rank'   => $eligibleName,
                    'message'   => "Congratulations! You've been promoted from {$fromLevel} to {$eligibleName}",
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $e) { error_log($e->getMessage()); }

            $promoted = true;
        }

        return [
            'user_id' => (int)$userId,
            'current_level' => $currentLevel,
            'eligible_level' => $eligibleName,
            'qualifying_volume' => $metrics['qualifying_volume'],
            'monthly_sales' => $metrics['qualifying_volume'], // backward-compat alias
            'direct_referrals' => $metrics['direct_referrals'],
            'team_size' => $metrics['team_size'],
            'promoted' => $promoted,
            'criteria_source' => 'mlm_rank_benefits',
        ];
    }

    public function getProgress($userId)
    {
        $profile = $this->db->fetch("SELECT * FROM mlm_profiles WHERE user_id = ?" . $this->tenantSql(), [(int)$userId]);
        if (!$profile) return null;

        $ranks = $this->getCanonicalRanks();
        $metrics = $this->getMetrics((int)$userId, $profile);
        $currentLevel = (string)($profile['current_level'] ?? 'associate');
        $currentOrder = $this->rankOrderForName($currentLevel, $ranks);

        $nextLevel = null;
        foreach ($ranks as $rank) {
            if ((int)$rank['rank_order'] === $currentOrder + 1) {
                $nextLevel = $rank;
                break;
            }
        }

        $progress = [];
        if ($nextLevel) {
            $progress['next_level'] = $nextLevel['canonical_name'];
            $progress['business_progress'] = [
                'current' => $metrics['qualifying_volume'],
                'required' => (float)$nextLevel['min_qualifying_volume'],
                'percent' => (float)$nextLevel['min_qualifying_volume'] > 0
                    ? min(100, round($metrics['qualifying_volume'] / (float)$nextLevel['min_qualifying_volume'] * 100)) : 100,
            ];
            $progress['direct_progress'] = [
                'current' => $metrics['direct_referrals'],
                'required' => (int)$nextLevel['min_leg_count'],
                'percent' => (int)$nextLevel['min_leg_count'] > 0
                    ? min(100, round($metrics['direct_referrals'] / (int)$nextLevel['min_leg_count'] * 100)) : 100,
            ];
            $progress['team_progress'] = [
                'current' => $metrics['team_size'],
                'required' => (int)$nextLevel['team_requirement'],
                'percent' => (int)$nextLevel['team_requirement'] > 0
                    ? min(100, round($metrics['team_size'] / (int)$nextLevel['team_requirement'] * 100)) : 100,
            ];
            // Backward-compat aliases for existing admin views
            $progress['team_size_progress'] = $progress['team_progress'];
            $progress['sales_progress'] = $progress['business_progress'];
        }

        return [
            'current_level' => $currentLevel,
            'current_level_num' => $currentOrder,
            'qualifying_volume' => $metrics['qualifying_volume'],
            'monthly_sales' => $metrics['qualifying_volume'], // backward-compat alias
            'direct_referrals' => $metrics['direct_referrals'],
            'team_size' => $metrics['team_size'],
            'next_level' => $progress['next_level'] ?? null,
            'progress' => $progress,
            'criteria_source' => 'mlm_rank_benefits',
        ];
    }

    private function getCanonicalRanks(): array
    {
        $rows = $this->db->fetchAll("SELECT * FROM mlm_rank_benefits WHERE is_active = 1 ORDER BY rank_order ASC");
        foreach ($rows as &$row) {
            $row['canonical_name'] = $this->canonicalRankName((string)($row['rank_name'] ?? ''));
        }
        unset($row);
        return $rows;
    }

    private function getMetrics(int $userId, array $profile): array
    {
        // Business volume: prefer lifetime sales recorded on profile (canonical MLM metric).
        // Fallback to booking totals for the user if profile value is empty.
        $qualifyingVolume = (float)($profile['lifetime_sales'] ?? 0);
        if ($qualifyingVolume <= 0) {
            try {
                $qualifyingVolume = (float)$this->db->fetchColumn(
                    "SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE associate_id = ? OR customer_id = ?" . $this->tenantSql(),
                    [$userId, $userId]
                );
            } catch (\Throwable $e) {
                $qualifyingVolume = 0.0;
            }
        }

        $directReferrals = (int)($profile['direct_referrals'] ?? 0);
        if ($directReferrals <= 0) {
            try {
                $directReferrals = (int)$this->db->fetchColumn(
                    "SELECT COUNT(*) FROM mlm_network_tree WHERE parent_id = ?" . $this->tenantSql(),
                    [$userId]
                );
            } catch (\Throwable $e) {
                $directReferrals = 0;
            }
        }

        $teamSize = (int)($profile['total_team_size'] ?? 0);
        if ($teamSize <= 0) {
            try {
                $teamSize = (int)$this->db->fetchColumn(
                    "SELECT COUNT(*) FROM mlm_network_tree WHERE associate_id <> ? AND (parent_id = ? OR sponsor_id = ?)" . $this->tenantSql(),
                    [$userId, $userId, $userId]
                );
            } catch (\Throwable $e) {
                $teamSize = 0;
            }
        }

        return [
            'qualifying_volume' => $qualifyingVolume,
            'direct_referrals' => $directReferrals,
            'team_size' => $teamSize,
        ];
    }

    private function meetsCriteria(array $rank, array $metrics): bool
    {
        $volumeOk = (float)$rank['min_qualifying_volume'] <= (float)$metrics['qualifying_volume'];
        $legsOk = (int)$rank['min_leg_count'] <= (int)$metrics['direct_referrals'];
        $teamOk = (int)($rank['team_requirement'] ?? 0) <= (int)$metrics['team_size'];
        return $volumeOk && $legsOk && $teamOk;
    }

    private function rankOrderForName(string $name, array $ranks): int
    {
        $needle = $this->canonicalRankName($name);
        foreach ($ranks as $rank) {
            if ($rank['canonical_name'] === $needle) {
                return (int)$rank['rank_order'];
            }
        }
        $normalized = strtolower(trim($name));
        return match ($normalized) {
            'associate', 'ass.', 'ass' => 1,
            'sr associate', 'sr. associate', 'senior associate', 'sr. ass.', 'sr ass' => 2,
            'bdm' => 3,
            'sr bdm', 'sr. bdm' => 4,
            'vice president', 'v.p.', 'vp' => 5,
            'president' => 6,
            'site manager' => 7,
            default => 0,
        };
    }

    private function canonicalRankName(string $name): string
    {
        $normalized = strtolower(trim($name));
        return match ($normalized) {
            'associate', 'ass.', 'ass' => 'Associate',
            'sr associate', 'sr. associate', 'senior associate', 'sr. ass.', 'sr ass' => 'Sr. Associate',
            'bdm' => 'BDM',
            'sr bdm', 'sr. bdm' => 'Sr. BDM',
            'vice president', 'v.p.', 'vp' => 'Vice President',
            'president' => 'President',
            'site manager' => 'Site Manager',
            default => trim($name),
        };
    }
}
