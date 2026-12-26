<?php

namespace App\Services;

use Exception;
use PDO;
use App\Models\Model;

use App\Core\Database\Database;
use App\Traits\ServiceTenantTrait;

class RecommendationService
{
    use ServiceTenantTrait;
    private $db;
    private $mlWeights = [
        'location_match' => 0.25,
        'price_match' => 0.20,
        'property_type_match' => 0.15,
        'amenities_match' => 0.10,
        'size_match' => 0.10,
        'user_behavior' => 0.15,
        'market_trends' => 0.05
    ];

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Generate personalized recommendations for a user
     */
    public function getRecommendations(int $userId, int $limit = 10): array
    {
        try {
            // Check cache first (logic from PropertyRecommendationEngine)
            $cached = $this->getCachedRecommendations($userId);
            if ($cached) {
                return $cached;
            }

            // Analyze behavior and preferences
            $userProfile = $this->analyzeUserBehavior($userId);
            $preferences = $this->extractPreferences($userProfile);

            // Get property candidates
            $candidates = $this->getPropertyCandidates($limit * 3);

            // Score candidates using AI logic (from AIRecommendationEngine)
            $scoredProperties = $this->scoreProperties($candidates, $userId, $preferences);

            // Sort by score
            usort($scoredProperties, function ($a, $b) {
                return ($b['ai_score'] ?? 0) <=> ($a['ai_score'] ?? 0);
            });

            $recommendations = array_slice($scoredProperties, 0, $limit);

            // Cache results
            $this->cacheRecommendations($userId, $recommendations);

            return $recommendations;
        } catch (\Throwable $e) {
            error_log("Recommendation Service Error: " . $e->getMessage());
            return $this->getFallbackRecommendations($userId, $limit);
        }
    }

    /**
     * Analyze user behavior (views, clicks, searches)
     */
    private function analyzeUserBehavior(int $userId): array
    {
        // user_interactions is a shell table; the real behavior signal is property_views (+ properties category/price).
        $stmt = $this->db->prepare("
            SELECT 'view' AS action_type, pv.property_id, p.category_id, p.price AS price_range, pv.viewed_at AS created_at
            FROM property_views pv
            LEFT JOIN properties p ON p.id = pv.property_id
            WHERE pv.customer_id = ? " . $this->tenantSqlForAlias('pv') . "
            ORDER BY pv.viewed_at DESC
            LIMIT 100
        ");
        $stmt->execute($this->tenantId() > 1 ? [$userId, $this->tenantId()] : [$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Score properties based on multiple factors
     */
    private function scoreProperties(array $candidates, int $userId, array $preferences): array
    {
        $scored = [];
        foreach ($candidates as $property) {
            $score = 0;

            // Location match (25%)
            if (isset($preferences['locations']) && in_array($property['location'], $preferences['locations'])) {
                $score += $this->mlWeights['location_match'];
            }

            // Price match (20%)
            if (isset($preferences['price_min']) && isset($preferences['price_max'])) {
                if ($property['price'] >= $preferences['price_min'] && $property['price'] <= $preferences['price_max']) {
                    $score += $this->mlWeights['price_match'];
                }
            }

            // Property type match (15%)
            if (isset($preferences['types']) && in_array($property['type'], $preferences['types'])) {
                $score += $this->mlWeights['property_type_match'];
            }

            // Market trends (5%)
            $score += ($property['popularity_index'] ?? 0) * $this->mlWeights['market_trends'];

            $property['ai_score'] = $score;
            $scored[] = $property;
        }
        return $scored;
    }

    private function getPropertyCandidates(int $limit): array
    {
        $sql = "SELECT * FROM properties WHERE status = 'active'" . $this->tenantSql() . " LIMIT ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function extractPreferences(array $userProfile): array
    {
        // Simplified preference extraction logic
        $prices = array_column($userProfile, 'price_range');
        $prices = array_values(array_filter($prices, static fn($v) => $v !== null && $v !== ''));
        return [
            'locations' => array_unique(array_column($userProfile, 'location')),
            'types' => array_unique(array_column($userProfile, 'category_id')),
            'price_min' => !empty($prices) ? (float) min($prices) : 0.0,
            'price_max' => !empty($prices) ? (float) max($prices) : 1000000.0,
        ];
    }

    private function getCachedRecommendations(int $userId): ?array
    {
        // Placeholder for cache logic
        return null;
    }

    private function cacheRecommendations(int $userId, array $recommendations): void
    {
        // Placeholder for cache storage logic
    }

    private function getFallbackRecommendations(int $userId, int $limit): array
    {
        return $this->getPropertyCandidates($limit);
    }

    /**
     * Get collaborative filtering recommendations
     * Finds users with similar viewing patterns and recommends properties they favorited
     */
    public function getCollaborativeRecommendations(int $userId, int $limit = 5): array
    {
        try {
            // Step 1: Find users who viewed the same properties (similar taste)
            $similarUserIds = $this->findSimilarUsers($userId);
            if (empty($similarUserIds)) {
                return $this->getPropertyCandidates($limit);
            }

            // Step 2: Get properties favorited by similar users
            $placeholders = implode(',', array_fill(0, count($similarUserIds), '?'));
            $tsql = $this->tenantSql();
            $sql = "SELECT p.*, COUNT(DISTINCT pf.user_id) as recommender_count
                    FROM property_favorites pf
                    JOIN properties p ON pf.property_id = p.id" . $this->tenantSqlForAlias('p') . "
                    WHERE pf.user_id IN ($placeholders)
                      AND p.status = 'active'" . $this->tenantSqlForAlias('pf') . "
                      AND pf.property_id NOT IN (
                          SELECT property_id FROM property_favorites WHERE user_id = ?" . $tsql . "
                      )
                    GROUP BY p.id
                    ORDER BY recommender_count DESC
                    LIMIT ?";
            $params = array_merge($similarUserIds, [$userId, $limit]);
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($results as &$r) {
                $r['ai_score'] = 0.5 + ($r['recommender_count'] ?? 1) * 0.1;
                $r['match_reasons'] = ['Similar users also liked this'];
            }

            return $results;
        } catch (\Throwable $e) {
            error_log("CollaborativeFiltering Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Find users with similar viewing patterns (collaborative filtering core)
     */
    private function findSimilarUsers(int $userId): array
    {
        try {
            $sql = "SELECT DISTINCT pv2.customer_id
                    FROM property_views pv1
                    JOIN property_views pv2 ON pv1.property_id = pv2.property_id" . $this->tenantSqlForAlias('pv2') . "
                        AND pv1.customer_id = ? AND pv2.customer_id != ?" . $this->tenantSqlForAlias('pv1') . "
                    LIMIT 50";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId, $userId]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Get match reasons for a property vs user preferences
     */
    public function getMatchReasons(array $property, int $userId): array
    {
        $reasons = [];
        $preferences = $this->extractPreferences($this->analyzeUserBehavior($userId));

        if (!empty($preferences['locations']) && in_array($property['location'] ?? '', $preferences['locations'])) {
            $reasons[] = 'Located in your preferred area';
        }
        if (isset($property['price']) && isset($preferences['price_min']) && isset($preferences['price_max'])) {
            if ($property['price'] >= $preferences['price_min'] && $property['price'] <= $preferences['price_max']) {
                $reasons[] = 'Within your budget';
            }
        }
        if (!empty($preferences['types']) && in_array($property['type'] ?? '', $preferences['types'])) {
            $reasons[] = 'Matches your preferred property type';
        }

        return $reasons;
    }
}
