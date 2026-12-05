<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\LoggingService;
use App\Core\Database;
use Exception;

/**
 * AI Controller - Custom MVC Implementation
 * Handles AI-powered features and analytics
 */
class AiController extends AdminController
{
    private $loggingService;

    public function __construct()
    {
        parent::__construct();
        $this->loggingService = new LoggingService();
    }

    /**
     * Check if a table exists in the database
     */
    private function tableExists(string $table): bool
    {
        try {
            $pdo = ($this->db instanceof \PDO) ? $this->db : ($this->db->getConnection() ?? null);
            if (!$pdo) return false;
            $stmt = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($table));
            return $stmt->fetchColumn() !== false;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * AI Hub - Main dashboard for AI features
     */
    public function hub()
    {
        $this->requireAdmin();
        try {
            $db = \App\Core\Database\Database::getInstance();
            $campaigns = [];
            try { $campaigns = $db->fetchAll("SELECT * FROM marketing_campaigns ORDER BY created_at DESC LIMIT 15") ?: []; } catch (\Throwable $e) { error_log("AiController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }

            $data = [
                'page_title' => 'AI Hub - APS Dream Home',
                'active_page' => 'ai_hub',
                'ai_stats' => $this->getAIStats(),
                'recent_activities' => $this->getRecentAIActivities(),
                'campaigns_list' => $campaigns,
            ];

            return $this->render('admin/ai/hub', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("AI Hub error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load AI Hub');
            return $this->redirect('admin/dashboard');
        }
    }

    /**
     * AI Analytics Dashboard
     */
    public function analytics()
    {
        $this->requireAdmin();
        try {
            $data = [
                'page_title' => 'AI Analytics - APS Dream Home',
                'active_page' => 'ai_analytics',
                'analytics_data' => $this->getAnalyticsData(),
                'predictions' => $this->getPredictions()
            ];

            return $this->render('admin/ai/analytics', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("AI Analytics error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load AI Analytics');
            return $this->redirect('admin/ai/hub');
        }
    }

    /**
     * Lead Scoring AI
     */
    public function leadScoring()
    {
        $this->requireAdmin();
        try {
            $data = [
                'page_title' => 'AI Lead Scoring - APS Dream Home',
                'active_page' => 'ai_lead_scoring',
                'leads' => $this->getLeadsForScoring(),
                'scoring_models' => $this->getScoringModels()
            ];

            return $this->render('admin/ai/lead_scoring', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("AI Lead Scoring error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load AI Lead Scoring');
            return $this->redirect('admin/ai/hub');
        }
    }

    /**
     * Property Recommendations
     */
    public function propertyRecommendations()
    {
        $this->requireAdmin();
        try {
            $data = [
                'page_title' => 'AI Property Recommendations - APS Dream Home',
                'active_page' => 'ai_property_recommendations',
                'recommendations' => $this->getPropertyRecommendations(),
                'customer_segments' => $this->getCustomerSegments()
            ];

            return $this->render('admin/ai/property_recommendations', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("AI Property Recommendations error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load AI Property Recommendations');
            return $this->redirect('admin/ai/hub');
        }
    }

    /**
     * Chatbot Management
     */
    public function chatbot()
    {
        $this->requireAdmin();
        try {
            $data = [
                'page_title' => 'AI Chatbot Management - APS Dream Home',
                'active_page' => 'ai_chatbot',
                'chatbot_stats' => $this->getChatbotStats(),
                'conversations' => $this->getRecentConversations()
            ];

            return $this->render('admin/ai/chatbot', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("AI Chatbot error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load AI Chatbot');
            return $this->redirect('admin/ai/hub');
        }
    }

    /**
     * AI Settings
     */
    public function settings()
    {
        $this->requireAdmin();
        try {
            $data = [
                'page_title' => 'AI Settings - APS Dream Home',
                'active_page' => 'ai_settings',
                'ai_config' => $this->getAIConfig()
            ];

            return $this->render('admin/ai/settings', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("AI Settings error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load AI Settings');
            return $this->redirect('admin/ai/hub');
        }
    }

    /**
     * Free AI Engines — status + test + management
     */
    public function freeEngines()
    {
        $this->requireAdmin();
        try {
            $engines = \App\Services\AI\FreeAIEngines::getInstance();
            $status = $engines->getStatus();
            $data = [
                'page_title' => 'Free AI Engines - APS Dream Home',
                'active_page' => 'ai_engines',
                'engine_status' => $status,
            ];
            return $this->render('admin/ai/engines', $data);
        } catch (\Throwable $e) {
            $this->loggingService->error("Free AI Engines error: " . $e->getMessage());
            $this->setFlash('error', 'Failed to load Free AI Engines');
            return $this->redirect('admin/ai/hub');
        }
    }

    /**
     * Test a free AI engine
     */
    public function testFreeEngine()
    {
        $this->requireAdmin();
        $provider = $_POST['provider'] ?? '';
        try {
            $engines = \App\Services\AI\FreeAIEngines::getInstance();
            $result = $engines->generate("Say hello in one word.", ['max_tokens' => 20], 'chat');
            $this->jsonResponse(['success' => !empty($result['text']), 'message' => $result['engine'] ?? 'none', 'text' => $result['text'] ?? '']);
        } catch (\Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function executeAIAction()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->jsonResponse(['success' => false, 'message' => 'Invalid request method'], 400);
        }

        try {
            $action = $_POST['action'] ?? '';
            $data = $_POST['data'] ?? [];

            $result = ['success' => true, 'data' => []];

            switch ($action) {
                case 'analyze_lead':
                    $result['data'] = $this->analyzeLead($data);
                    break;
                case 'recommend_property':
                    $result['data'] = $this->recommendProperty($data);
                    break;
                case 'predict_sales':
                    $result['data'] = $this->predictSales($data);
                    break;
                default:
                    $result = ['success' => false, 'message' => 'Unknown action'];
            }

            return $this->jsonResponse($result);
        } catch (\Throwable $e) {
            $this->loggingService->error("AI Process Request error: " . $e->getMessage());
            return $this->jsonResponse(['success' => false, 'message' => 'Processing failed'], 500);
        }
    }

    /**
     * Get AI statistics
     */
    private function getAIStats(): array
    {
        $empty = [
            'lead_scoring' => ['total_leads' => 0, 'avg_score' => 0],
            'recommendations' => ['weekly_recommendations' => 0],
            'chatbot' => ['daily_conversations' => 0]
        ];
        try {
            $stats = [];

            if ($this->tableExists('ai_lead_scores')) {
                $stmt = $this->db->query("SELECT COUNT(*) as total_leads, AVG(score) as avg_score FROM ai_lead_scores");
                $result = $stmt->fetch(\PDO::FETCH_ASSOC);
                $stats['lead_scoring'] = [
                    'total_leads' => (int)($result['total_leads'] ?? 0),
                    'avg_score' => round((float)($result['avg_score'] ?? 0), 2)
                ];
            } else {
                $stats['lead_scoring'] = $empty['lead_scoring'];
            }

            if ($this->tableExists('ai_property_recommendations')) {
                $stmt = $this->db->query("SELECT COUNT(*) as total_recommendations FROM ai_property_recommendations WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
                $result = $stmt->fetch(\PDO::FETCH_ASSOC);
                $stats['recommendations'] = ['weekly_recommendations' => (int)($result['total_recommendations'] ?? 0)];
            } else {
                $stats['recommendations'] = $empty['recommendations'];
            }

            if ($this->tableExists('ai_chatbot_conversations')) {
                $stmt = $this->db->query("SELECT COUNT(*) as total_conversations FROM ai_chatbot_conversations WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
                $result = $stmt->fetch(\PDO::FETCH_ASSOC);
                $stats['chatbot'] = ['daily_conversations' => (int)($result['total_conversations'] ?? 0)];
            } else {
                $stats['chatbot'] = $empty['chatbot'];
            }

            return $stats;
        } catch (\Throwable $e) {
            $this->loggingService->error("Get AI Stats error: " . $e->getMessage());
            return $empty;
        }
    }

    /**
     * Get recent AI activities
     */
    private function getRecentAIActivities(): array
    {
        if (!$this->tableExists('ai_activity_log')) return [];
        try {
            $sql = "SELECT * FROM ai_activity_log 
                    ORDER BY created_at DESC 
                    LIMIT 10";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Recent AI Activities error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get analytics data
     */
    private function getAnalyticsData(): array
    {
        try {
            $data = [];

            if ($this->tableExists('ai_prediction_accuracy')) {
                $stmt = $this->db->query("SELECT AVG(accuracy) as avg_accuracy FROM ai_prediction_accuracy WHERE prediction_type = 'sales' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
                $result = $stmt->fetch(\PDO::FETCH_ASSOC);
                $data['prediction_accuracy'] = round((float)($result['avg_accuracy'] ?? 0), 2);
            } else {
                $data['prediction_accuracy'] = 0;
            }

            if ($this->tableExists('ai_lead_scores')) {
                $stmt = $this->db->query("SELECT COUNT(*) as total FROM ai_lead_scores WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
                // ai_lead_scores has no outcome column; conversions are counted on leads.is_converted
                $convertedStmt = $this->db->query("SELECT COUNT(*) as converted FROM leads WHERE is_converted = 1 AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
                $convertedRow = $convertedStmt->fetch(\PDO::FETCH_ASSOC);
                $result = $stmt->fetch(\PDO::FETCH_ASSOC);
                $total = (int)($result['total'] ?? 0);
                $converted = (int)($convertedRow['converted'] ?? 0);
                $data['conversion_rate'] = $total > 0 ? round(($converted / $total) * 100, 2) : 0;
            } else {
                $data['conversion_rate'] = 0;
            }

            return $data;
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Analytics Data error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get predictions
     */
    private function getPredictions(): array
    {
        if (!$this->tableExists('ai_predictions')) return [];
        try {
            $sql = "SELECT * FROM ai_predictions 
                    WHERE prediction_date >= CURDATE() 
                    ORDER BY confidence_score DESC 
                    LIMIT 20";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Predictions error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get leads for scoring
     */
    private function getLeadsForScoring(): array
    {
        try {
            $sql = "SELECT l.*, als.score, als.confidence AS confidence_level
                    FROM leads l
                    LEFT JOIN ai_lead_scores als ON l.id = als.lead_id
                    ORDER BY l.created_at DESC
                    LIMIT 50";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Leads For Scoring error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get scoring models
     */
    private function getScoringModels(): array
    {
        if (!$this->tableExists('ai_scoring_models')) return [];
        try {
            $sql = "SELECT * FROM ai_scoring_models WHERE is_active = 1";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Scoring Models error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get property recommendations
     */
    private function getPropertyRecommendations(): array
    {
        if (!$this->tableExists('ai_property_recommendations')) return [];
        try {
            $sql = "SELECT pr.*, p.title, p.location, p.price
                    FROM ai_property_recommendations pr
                    JOIN properties p ON pr.property_id = p.id
                    WHERE pr.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                    ORDER BY pr.score DESC
                    LIMIT 30";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Property Recommendations error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get customer segments
     */
    private function getCustomerSegments(): array
    {
        if (!$this->tableExists('ai_customer_segments')) return [];
        try {
            $sql = "SELECT * FROM ai_customer_segments WHERE is_active = 1";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Customer Segments error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get chatbot stats
     */
    private function getChatbotStats(): array
    {
        $stats = ['daily_conversations' => 0, 'avg_satisfaction' => 0];
        try {
            if ($this->tableExists('ai_chatbot_conversations')) {
                $sql = "SELECT COUNT(*) as total FROM ai_chatbot_conversations WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
                $stmt = $this->db->query($sql);
                $result = $stmt->fetch(\PDO::FETCH_ASSOC);
                $stats['daily_conversations'] = (int)($result['total'] ?? 0);
            }
            if ($this->tableExists('ai_chatbot_feedback')) {
                $sql = "SELECT AVG(rating) as avg_satisfaction FROM ai_chatbot_feedback WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                $stmt = $this->db->query($sql);
                $result = $stmt->fetch(\PDO::FETCH_ASSOC);
                $stats['avg_satisfaction'] = round((float)($result['avg_satisfaction'] ?? 0), 2);
            }
            return $stats;
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Chatbot Stats error: " . $e->getMessage());
            return $stats;
        }
    }

    /**
     * Get recent conversations
     */
    private function getRecentConversations(): array
    {
        if (!$this->tableExists('ai_chatbot_conversations')) return [];
        try {
            $sql = "SELECT cc.*, u.name as user_name
                    FROM ai_chatbot_conversations cc
                    LEFT JOIN users u ON cc.user_id = u.id
                    ORDER BY cc.created_at DESC
                    LIMIT 20";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get Recent Conversations error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get AI configuration
     */
    private function getAIConfig(): array
    {
        if (!$this->tableExists('ai_config')) return [];
        try {
            $sql = "SELECT * FROM ai_config WHERE is_active = 1";
            return $this->db->fetchAll($sql) ?: [];
        } catch (\Throwable $e) {
            $this->loggingService->error("Get AI Config error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Analyze lead
     */
    private function analyzeLead(array $data): array
    {
        try {
            $leadId = (int)($data['lead_id'] ?? 0);
            if ($leadId <= 0) {
                return ['error' => 'Invalid lead ID'];
            }

            // Simulate AI analysis
            $score = rand(60, 95);
            $confidence = rand(70, 95);

            // Save analysis
            $sql = "INSERT INTO ai_lead_scores (lead_id, score, confidence, factors, scored_at)
                    VALUES (?, ?, ?, ?, NOW())
                    ON DUPLICATE KEY UPDATE score = VALUES(score), confidence = VALUES(confidence), factors = VALUES(factors)";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $leadId,
                $score,
                $confidence,
                json_encode(['budget', 'timeline', 'location', 'source'])
            ]);

            return [
                'lead_id' => $leadId,
                'score' => $score,
                'confidence' => $confidence,
                'recommendation' => $score > 80 ? 'High Priority' : ($score > 60 ? 'Medium Priority' : 'Low Priority')
            ];
        } catch (\Throwable $e) {
            $this->loggingService->error("Analyze Lead error: " . $e->getMessage());
            return ['error' => 'Analysis failed'];
        }
    }

    /**
     * Recommend property
     */
    private function recommendProperty(array $data): array
    {
        try {
            $customerId = (int)($data['customer_id'] ?? 0);
            if ($customerId <= 0) {
                return ['error' => 'Invalid customer ID'];
            }

            // Get customer preferences
            $sql = "SELECT * FROM users WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$customerId]);
            $preferences = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$preferences) {
                return ['error' => 'Customer not found'];
            }

            // Get recommended properties
            $sql = "SELECT p.*, 
                           (CASE WHEN p.location LIKE ? THEN 30 ELSE 0 END +
                            CASE WHEN p.price BETWEEN ? AND ? THEN 40 ELSE 0 END) as match_score
                    FROM properties p
                    WHERE p.status = 'available'
                    ORDER BY match_score DESC
                    LIMIT 5";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                '%' . ($preferences['preferred_location'] ?? '') . '%',
                $preferences['min_budget'] ?? 0,
                $preferences['max_budget'] ?? 999999999
            ]);

            $recommendations = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            // Save recommendations if table exists
            if ($this->tableExists('ai_property_recommendations')) {
                foreach ($recommendations as $property) {
                    $sql = "INSERT INTO ai_property_recommendations (user_id, property_id, score, reason, created_at)
                            VALUES (?, ?, ?, ?, NOW())
                            ON DUPLICATE KEY UPDATE score = VALUES(score), reason = VALUES(reason)";
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute([
                        $customerId,
                        $property['id'],
                        $property['match_score'],
                        json_encode(['factors' => ['location', 'price', 'type']])
                    ]);
                }
            }

            return ['recommendations' => $recommendations];
        } catch (\Throwable $e) {
            $this->loggingService->error("Recommend Property error: " . $e->getMessage());
            return ['error' => 'Recommendation failed'];
        }
    }

    /**
     * Predict sales
     */
    private function predictSales(array $data): array
    {
        try {
            $period = $data['period'] ?? '30'; // days

            // Get historical data
            $sql = "SELECT DATE(created_at) as date, COUNT(*) as sales
                    FROM bookings
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
                    GROUP BY DATE(created_at)
                    ORDER BY date DESC";

            $stmt = $this->db->query($sql);
            $historicalData = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            // Simple prediction (in real implementation, this would use ML algorithms)
            $totalSales = array_sum(array_column($historicalData, 'sales'));
            $avgDailySales = count($historicalData) > 0 ? $totalSales / count($historicalData) : 0;
            $predictedSales = round($avgDailySales * (int)$period);

            return [
                'period' => $period,
                'predicted_sales' => $predictedSales,
                'confidence' => rand(75, 90),
                'historical_avg' => round($avgDailySales, 2)
            ];
        } catch (\Throwable $e) {
            $this->loggingService->error("Predict Sales error: " . $e->getMessage());
            return ['error' => 'Prediction failed'];
        }
    }
}
