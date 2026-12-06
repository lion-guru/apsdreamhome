<?php

/**
 * CEO Dashboard Controller
 * MVC Pattern - Proper Role-based Dashboard Management
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use Exception;

class CEODashboardController extends AdminController
{
    private $cacheService;

    public function __construct()
    {
        parent::__construct();
        $this->cacheService = new \App\Services\Cache\CacheService();
    }

    /**
     * Show CEO dashboard
     */
    public function index()
    {
        $this->requireAdmin();
        $tid = (int)$this->tenantId();

        // ── Dashboard cache (5 min TTL, tenant-scoped key) ──
        $cacheKey = 'ceo_dashboard_' . $tid;
        $cached = $this->cacheService->get($cacheKey);
        if ($cached !== false && $cached !== null) {
            $this->data = $cached;
            return $this->render('admin/dashboards/ceo');
        }

        try {
            // Get overall business statistics (tenant-scoped).
            // NOTE: properties.status enum is active/inactive/sold/rented/pending/draft —
            // there is no 'available' value; 'active' listings are the available count.
            $business_stats = $this->db->fetchOne(
                "SELECT
                    COUNT(*) as total_properties,
                    COALESCE(SUM(price), 0) as total_property_value,
                    COUNT(CASE WHEN status = 'sold' THEN 1 END) as sold_properties,
                    COUNT(CASE WHEN status = 'active' THEN 1 END) as available_properties
                FROM properties WHERE tenant_id = ?",
                [$tid]
            );

            // Get revenue statistics. Collected revenue in this business model is
            // booking_payment_schedules.paid_amount (the convention used by
            // AdminMobile/CustomerPassbook/CRM "collected" figures); the payments
            // gateway ledger holds no completed rows until a capture completes.
            // Total Revenue = collected to date; Pending = outstanding scheduled dues.
            // (Previously read legacy booking_payments last-30-days — always ₹0; D-036.)
            try {
                $revenue_stats = $this->db->fetchOne(
                    "SELECT
                        COALESCE(SUM(paid_amount), 0) as total_revenue,
                        COUNT(CASE WHEN paid_amount > 0 THEN 1 END) as total_transactions,
                        COALESCE(SUM(CASE WHEN status IN ('pending','overdue','partial') THEN amount - paid_amount END), 0) as pending_revenue,
                        COUNT(CASE WHEN status IN ('pending','overdue','partial') THEN 1 END) as pending_transactions
                    FROM booking_payment_schedules
                    WHERE tenant_id = ?",
                    [$tid]
                );
            } catch (\Throwable $e) {
                error_log('CEO revenue stats error: ' . $e->getMessage());
                $revenue_stats = ['total_revenue' => 0, 'total_transactions' => 0, 'pending_revenue' => 0, 'pending_transactions' => 0];
            }

            // Get team statistics
            $team_stats = $this->db->fetchOne(
                "SELECT 
                    COUNT(*) as total_users,
                    COUNT(CASE WHEN role = 'admin' THEN 1 END) as users,
                    COUNT(CASE WHEN role = 'associate' THEN 1 END) as associate_users,
                    COUNT(CASE WHEN role = 'customer' THEN 1 END) as customer_users,
                    COUNT(CASE WHEN status = 'active' THEN 1 END) as active_users
                FROM users WHERE tenant_id = ?",
                [$tid]
            );

            // Get commission statistics
            $commission_stats = $this->db->fetchOne(
                "SELECT 
                    COALESCE(SUM(amount), 0) as total_commissions,
                    COUNT(*) as total_commission_transactions,
                    COALESCE(AVG(amount), 0) as avg_commission
                FROM mlm_commission_ledger
                WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
                [$tid]
            );

            // Get top performers (gamification)
            $top_performers = [];
            try {
                $svc = new \App\Services\GamificationService();
                // Service rows carry total_points/current_level; the view reads name/level/metric.
                $mapPerformer = static function ($row) {
                    if (!$row) {
                        return ['name' => 'N/A', 'level' => 'N/A', 'metric' => 'N/A'];
                    }
                    $levelName = \App\Services\GamificationService::LEVELS[(int)($row['current_level'] ?? 0)]['name'] ?? 'Newcomer';
                    return [
                        'name' => $row['name'] ?? 'N/A',
                        'level' => $levelName,
                        'metric' => number_format((float)($row['total_points'] ?? 0)) . ' pts',
                    ];
                };
                $top_performers = [
                    'associate' => $mapPerformer($svc->getTopAssociate()),
                    'agent' => $mapPerformer($svc->getTopAgent()),
                    'employee' => $mapPerformer($svc->getTopEmployee())
                ];
            } catch (\Throwable $e) {
                error_log('Top performers error: ' . $e->getMessage());
                $top_performers = [
                    'associate' => ['name' => 'N/A', 'level' => 'N/A', 'metric' => 'N/A'],
                    'agent' => ['name' => 'N/A', 'level' => 'N/A', 'metric' => 'N/A'],
                    'employee' => ['name' => 'N/A', 'level' => 'N/A', 'metric' => 'N/A']
                ];
            }

            // Get recent activities
            $activities = $this->db->fetchAll(
                "SELECT * FROM activity_logs_unified
                WHERE tenant_id = ?
                ORDER BY created_at DESC
                LIMIT 10",
                [$tid]
            );

            $this->data = [
                'page_title' => 'CEO Dashboard',
                'business_stats' => $business_stats,
                'revenue_stats' => $revenue_stats,
                'team_stats' => $team_stats,
                'commission_stats' => $commission_stats,
                'activities' => $activities,
                'top_performers' => $top_performers,
            'ai_insights' => $this->getAIInsights($business_stats, $revenue_stats, $team_stats, $commission_stats)
            ];

            // Cache dashboard data for 5 minutes (300 seconds)
            $this->cacheService->set($cacheKey, $this->data, 300);

            return $this->render('admin/dashboards/ceo');
        } catch (\Throwable $e) {
            error_log("CEO Dashboard Error: " . $e->getMessage());
            $this->setFlash('error', 'Dashboard loading failed');
            return $this->redirect('admin/dashboard');
        }
    }

    /**
     * Get revenue analytics (AJAX)
     */
    public function getRevenueAnalytics()
    {
        $this->requireAdmin();
        header('Content-Type: application/json');
        try {
            $analytics = $this->db->fetchAll(
                "SELECT
                    DATE(paid_date) as date,
                    SUM(paid_amount) as daily_revenue,
                    COUNT(*) as daily_transactions
                FROM booking_payment_schedules
                WHERE tenant_id = ? AND paid_amount > 0
                  AND paid_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                GROUP BY DATE(paid_date)
                ORDER BY date DESC",
                [(int)$this->tenantId()]
            );
        } catch (\Throwable $e) {
            $analytics = [];
        }
        echo json_encode(['success' => true, 'data' => $analytics ?? []]);
        exit;
    }

    /**
     * Get AI-powered business insights for CEO dashboard
     */
    private function getAIInsights($business_stats, $revenue_stats, $team_stats, $commission_stats): array
    {
        $insights = [];
        try {
            $engines = \App\Services\AI\FreeAIEngines::getInstance();
            if ($engines) {
                $prompt = "As a CEO of a real estate company, analyze these metrics and provide 3-5 strategic insights:\n"
                    . "Total Properties: " . ($business_stats['total_properties'] ?? 0) . "\n"
                    . "Sold: " . ($business_stats['sold_properties'] ?? 0) . "\n"
                    . "Available: " . ($business_stats['available_properties'] ?? 0) . "\n"
                    . "Total Revenue (collected to date): " . ($revenue_stats['total_revenue'] ?? 0) . "\n"
                    . "Transactions: " . ($revenue_stats['total_transactions'] ?? 0) . "\n"
                    . "Total Users: " . ($team_stats['total_users'] ?? 0) . "\n"
                    . "Active Users: " . ($team_stats['active_users'] ?? 0) . "\n"
                    . "Total Commissions (30d): " . ($commission_stats['total_commissions'] ?? 0) . "\n"
                    . "Provide actionable insights in JSON: {\"insights\":[{\"title\":\"...\",\"description\":\"...\",\"priority\":\"high|medium|low\",\"action\":\"...\"}]}";

                $result = $engines->generate($prompt, ['temperature' => 0.5, 'max_tokens' => 500], 'executive');
                $text = $result['text'] ?? '';
                $start = strpos($text, '{');
                $end = strrpos($text, '}');
                if ($start !== false && $end !== false && $end > $start) {
                    $jsonText = substr($text, $start, $end - $start + 1);
                    $json = json_decode($jsonText, true);
                    if (is_array($json) && isset($json['insights'])) {
                        $insights = $json['insights'];
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('CEO AI Insights error: ' . $e->getMessage());
        }

        // Fallback insights if AI unavailable
        if (empty($insights)) {
            $insights = [
                ['title' => 'Revenue Tracking', 'description' => 'Monitor daily revenue trends for growth opportunities.', 'priority' => 'medium', 'action' => 'Review revenue dashboard'],
                ['title' => 'Team Performance', 'description' => 'Track associate and agent performance metrics.', 'priority' => 'medium', 'action' => 'Check team performance tab'],
                ['title' => 'Inventory Management', 'description' => 'Optimize available property inventory.', 'priority' => 'low', 'action' => 'Review available properties'],
            ];
        }

        return $insights;
    }

    /**
     * Get team performance (AJAX)
     */
    public function getTeamPerformance()
    {
        $this->requireAdmin();
        header('Content-Type: application/json');
        try {
            $performance = $this->db->fetchAll(
                "SELECT 
                    u.role,
                    COUNT(*) as user_count,
                    COUNT(CASE WHEN u.status = 'active' THEN 1 END) as active_count,
                    COALESCE(AVG(CASE WHEN c.status = 'paid' THEN c.amount END), 0) as avg_performance
                FROM users u
                LEFT JOIN commissions c ON u.id = c.user_id
                    AND c.tenant_id = u.tenant_id
                    AND c.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                WHERE u.tenant_id = ?
                GROUP BY u.role
                ORDER BY user_count DESC",
                [(int)$this->tenantId()]
            );
        } catch (\Throwable $e) {
            $performance = [];
        }
        echo json_encode(['success' => true, 'data' => $performance ?? []]);
        exit;
    }
}
