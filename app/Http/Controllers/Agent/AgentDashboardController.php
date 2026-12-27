<?php
// TODO: Consider async file operations for better performance

/**
 * Agent Dashboard Controller
 * Supports two agent types:
 * - mlm_company: Company MLM agents with network, team, differential commissions
 * - freelancer: Independent freelancer agents with flat commission per sale
 * - independent: Independent agents with flat fee or custom percentage
 */

namespace App\Http\Controllers\Agent;

use App\Traits\TenantAwareTrait;
use App\Traits\DataScopeTrait;
use App\Http\Controllers\BaseController;
use App\Core\Database\Database;
use App\Core\Security;
use App\Services\Cache\CacheService;
use Exception;


class AgentDashboardController extends BaseController
{
    use TenantAwareTrait, DataScopeTrait;

    /** @var \App\Core\Database\Database */
    protected $db;
    protected $agentType;
    protected $associateId;
    protected $userId;
    private $cacheService;

    public function __construct()
    {
        parent::__construct();
        $this->db = Database::getInstance();
        $this->layout = 'layouts/agent';
        $this->userId = $_SESSION['user_id'] ?? 0;
        $this->associateId = $_SESSION['associate_id'] ?? 0;
        $this->cacheService = new CacheService();
    }

    /**
     * Agent-portal login guard: anonymous visitors go to the native agent
     * login instead of the generic /login (siblings do the same).
     */
    protected function requireLogin(): void
    {
        if (!$this->isLoggedIn()) {
            $this->redirect('/agent/login');
        }
    }

    /**
     * Display the agent dashboard - main entry point
     */
    public function index()
    {
        $this->requireLogin();

        if (!in_array($_SESSION['role'] ?? '', ['agent', 'senior_agent'], true)) {
            $this->redirect('/auth/login');
            return;
        }

        $this->userId = $_SESSION['user_id'] ?? 0;
        $this->associateId = $_SESSION['associate_id'] ?? 0;

        // If no associate_id in session, try to fetch it
        if (!$this->associateId) {
            try {
                $assoc = $this->db->fetchOne("SELECT id, agent_type FROM associates WHERE user_id = ?", [$this->userId]);
                if ($assoc) {
                    $this->associateId = $assoc['id'];
                    $this->agentType = $assoc['agent_type'] ?? 'mlm_company';
                    $_SESSION['associate_id'] = $this->associateId;
                    $_SESSION['agent_type'] = $this->agentType;
                }
            } catch (\Throwable $e) {
                error_log("Agent Dashboard: Failed to fetch associate: " . $e->getMessage());
            }
        } else {
            $this->agentType = $_SESSION['agent_type'] ?? 'mlm_company';
        }

        // ── Dashboard cache (5 min TTL) ──
        $cacheKey = 'agent_dashboard:' . $this->userId . ':' . $this->associateId . ':' . ($this->agentType ?? 'mlm_company');
        $cached = $this->cacheService->get($cacheKey);
        if ($cached !== false && $cached !== null) {
            $this->render('agent/dashboard', $cached);
            return;
        }

        try {
            // Get data based on agent type
            if ($this->agentType === 'freelancer' || $this->agentType === 'independent') {
                $dashboardData = $this->getFreelancerDashboardData();
            } else {
                $dashboardData = $this->getMLMCompanyDashboardData();
            }

            // Load gamification badges and level metrics
            $userBadges = [];
            $allBadges = [];
            $userRank = 1;
            $userPoints = 0;
            $userLevel = 1;
            try {
                $uStmt = $this->db->fetchOne("SELECT total_points, current_level FROM users WHERE id = ?", [$this->userId]);
                if ($uStmt) {
                    $userPoints = (int)($uStmt['total_points'] ?? 0);
                    $userLevel = (int)($uStmt['current_level'] ?? 1);
                }
                if (class_exists('\App\Services\Gamification\GamificationService')) {
                    $gamificationService = new \App\Services\Gamification\GamificationService();
                    $userBadges = $gamificationService->getUserBadges($this->userId);
                    $userRank = $gamificationService->getUserRank($this->userId);
                }
                $allBadges = $this->db->fetchAll("SELECT * FROM badges WHERE is_active = 1 ORDER BY points_required ASC LIMIT 8") ?: [];
            } catch (\Throwable $e) {
                error_log('Agent dashboard gamification: ' . $e->getMessage());
            }

            $referralEarningsBreakdown = $dashboardData['referral_earnings_breakdown'] ?? [];

            $finalData = array_merge([
                'page_title' => 'Agent Dashboard - APS Dream Home',
                'page_description' => $this->agentType === 'freelancer' ? 'Freelancer Agent Dashboard' : 'MLM Company Agent Dashboard',
                'agent_type' => $this->agentType,
                'associate_id' => $this->associateId,
                'user_badges' => $userBadges,
                'all_badges' => $allBadges,
                'user_rank' => $userRank,
                'user_points' => $userPoints,
                'user_level' => $userLevel,
                'referral_earnings_breakdown' => $referralEarningsBreakdown,
            ], $dashboardData);

            // Cache dashboard data for 5 minutes (300 seconds)
            $this->cacheService->set($cacheKey, $finalData, 300);

            $this->render('agent/dashboard', $finalData);

        } catch (\Throwable $e) {
            error_log("Agent Dashboard Error: " . $e->getMessage());
            $this->render('agent/dashboard', [
                'page_title' => 'Agent Dashboard - APS Dream Home',
                'page_description' => 'Manage your real estate business',
                'agent_type' => $this->agentType,
                'error' => 'Failed to load dashboard data',
            ]);
        }
    }

    /**
     * Get dashboard data for MLM Company agents
     */
    private function getMLMCompanyDashboardData()
    {
        $userId = $this->userId;
        $associateId = $this->associateId;

        // Agent statistics
        $agentStats = $this->getAgentStatistics($userId);

        // Recent leads
        $recentLeads = $this->getRecentLeads($userId);

        // Assigned properties
        $assignedProperties = $this->getAssignedProperties($userId);

        // Commission summary (MLM style with network commissions)
        $commissionSummary = $this->getMLMCommissionSummary($userId);

        // Network/Team stats (only for MLM)
        $networkStats = $this->getNetworkStats($associateId);

// Gamification
            $gamify = $this->safeGamify('forAgent', (int)$userId, (int)$associateId);

            // Referral Earnings Breakdown
            $referralEarningsBreakdown = [];
            try {
                $referralSvc = new \App\Services\ReferralService();
                $referralEarningsBreakdown = $referralSvc->getReferralEarningsBreakdown($userId);
            } catch (\Throwable $e) {
                error_log('Agent dashboard referral earnings: ' . $e->getMessage());
            }

return [
                'agent_stats' => $agentStats,
                'recent_leads' => $recentLeads,
                'assigned_properties' => $assignedProperties,
                'commission_summary' => $commissionSummary,
                'network_stats' => $networkStats,
                'gamify' => $gamify,
                'referral_earnings_breakdown' => $referralEarningsBreakdown,
            ];
    }

    /**
     * Get dashboard data for Freelancer/Independent agents
     */
    private function getFreelancerDashboardData()
    {
        $userId = $this->userId;
        $associateId = $this->associateId;

        // Basic stats
        $agentStats = $this->getAgentStatistics($userId);

        // Recent leads
        $recentLeads = $this->getRecentLeads($userId);

        // My properties (freelancers manage their own listings)
        $myProperties = $this->getMyProperties($userId);

        // Commission summary (flat commission per sale)
        $commissionSummary = $this->getFreelancerCommissionSummary($associateId);

        // Upcoming site visits
        $siteVisits = $this->getUpcomingSiteVisits($userId);

        // Performance metrics
        $performance = $this->getFreelancerPerformance($associateId);

return [
                'agent_stats' => $agentStats,
                'recent_leads' => $recentLeads,
                'my_properties' => $myProperties,
                'commission_summary' => $commissionSummary,
                'site_visits' => $siteVisits,
                'performance' => $performance,
                'gamify' => $this->safeGamify('forAgent', (int)$userId, (int)$associateId),
                'referral_earnings_breakdown' => $referralEarningsBreakdown,
            ];
    }

    /**
     * Common agent statistics
     */
    private function getAgentStatistics($userId)
    {
        try {
            $totalLeads = $this->db->fetchOne(
                "SELECT COUNT(*) as count FROM leads WHERE assigned_to = ?",
                [$userId]
            );

            $convertedLeads = $this->db->fetchOne(
                "SELECT COUNT(*) as count FROM leads WHERE assigned_to = ? AND is_converted = 1",
                [$userId]
            );

            $totalProperties = $this->db->fetchOne(
                "SELECT COUNT(*) as count FROM properties WHERE agent_id = ?",
                [$userId]
            );

            $soldProperties = $this->db->fetchOne(
                "SELECT COUNT(*) as count FROM properties WHERE agent_id = ? AND status = 'sold'",
                [$userId]
            );

            $conversionRate = $totalLeads['count'] > 0 ? round(($convertedLeads['count'] / $totalLeads['count']) * 100, 2) : 0;

            return [
                'total_leads' => $totalLeads['count'] ?? 0,
                'converted_leads' => $convertedLeads['count'] ?? 0,
                'total_properties' => $totalProperties['count'] ?? 0,
                'sold_properties' => $soldProperties['count'] ?? 0,
                'conversion_rate' => $conversionRate . '%',
            ];
        } catch (\Throwable $e) {
            error_log("Agent Statistics Error: " . $e->getMessage());
            return [
                'total_leads' => 0,
                'converted_leads' => 0,
                'total_properties' => 0,
                'sold_properties' => 0,
                'conversion_rate' => '0%',
            ];
        }
    }

    /**
     * Recent leads for agent
     */
    private function getRecentLeads($userId)
    {
        try {
            $leads = $this->db->fetchAll(
                "SELECT l.name, l.email, l.phone, l.status, l.created_at
                 FROM leads l 
                 WHERE l.assigned_to = ? 
                 ORDER BY l.created_at DESC 
                 LIMIT 10",
                [$userId]
            );
            return $leads;
        } catch (\Throwable $e) {
            error_log("Recent Leads Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Assigned properties (for MLM company agents)
     */
    private function getAssignedProperties($userId)
    {
        try {
            $properties = $this->db->fetchAll(
                "SELECT p.id, p.title, p.price, p.location, p.status, p.created_at
                 FROM properties p 
                 WHERE p.agent_id = ? 
                 ORDER BY p.created_at DESC 
                 LIMIT 20",
                [$userId]
            );
            return $properties;
        } catch (\Throwable $e) {
            error_log("Assigned Properties Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * My properties (for freelancer agents - they create/manage their own)
     */
    private function getMyProperties($userId)
    {
        try {
            $properties = $this->db->fetchAll(
                "SELECT p.id, p.title, p.price, p.location, p.status, p.area_sqft, p.created_at
                 FROM properties p 
                 WHERE p.agent_id = ? 
                 ORDER BY p.created_at DESC 
                 LIMIT 20",
                [$userId]
            );
            return $properties;
        } catch (\Throwable $e) {
            error_log("My Properties Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * MLM Commission Summary - includes network/downline commissions
     */
    private function getMLMCommissionSummary($userId)
    {
        try {
            // Direct commissions
            $directCommissions = $this->db->fetchAll(
                "SELECT c.amount, c.commission_type as type, c.notes as description, c.created_at
                 FROM mlm_commission_ledger c
                 WHERE c.beneficiary_user_id = ? AND c.commission_type IN ('direct_sale', 'level_bonus') AND c.status != 'missed'
                 ORDER BY c.created_at DESC LIMIT 10",
                [$userId]
            );

            // Network/Override commissions
            $networkCommissions = $this->db->fetchAll(
                "SELECT c.amount, c.commission_type as type, c.notes as description, c.created_at
                 FROM mlm_commission_ledger c
                 WHERE c.beneficiary_user_id = ? AND c.commission_type IN ('override', 'generation_bonus', 'matching_bonus', 'royalty_pool', 'rank_bonus', 'differential', 'rollup', 'performance_bonus', 'team_bonus') AND c.status != 'missed'
                 ORDER BY c.created_at DESC LIMIT 10",
                [$userId]
            );

            // FOMO Strategy: Missed Commissions this month
            $missedCommissions = $this->db->fetchAll(
                "SELECT c.amount, c.commission_type as type, c.notes as description, c.created_at
                 FROM mlm_commission_ledger c
                 WHERE c.beneficiary_user_id = ? AND c.status = 'missed' AND MONTH(c.created_at) = MONTH(CURRENT_DATE()) AND YEAR(c.created_at) = YEAR(CURRENT_DATE())
                 ORDER BY c.created_at DESC",
                [$userId]
            );

            // Calculate totals
            $totalDirect = 0;
            $totalNetwork = 0;
            $totalMissed = 0;

            foreach ($directCommissions as $c) $totalDirect += $c['amount'];
            foreach ($networkCommissions as $c) $totalNetwork += $c['amount'];
            foreach ($missedCommissions as $c) $totalMissed += $c['amount'];

            return [
                'direct_commissions' => $directCommissions,
                'network_commissions' => $networkCommissions,
                'missed_commissions' => $missedCommissions,
                'total_direct' => number_format($totalDirect, 2),
                'total_network' => number_format($totalNetwork, 2),
                'total_missed' => number_format($totalMissed, 2),
                'total_commission' => number_format($totalDirect + $totalNetwork, 2),
            ];
        } catch (\Throwable $e) {
            error_log("MLM Commission Summary Error: " . $e->getMessage());
            return [
                'direct_commissions' => [],
                'network_commissions' => [],
                'missed_commissions' => [],
                'total_direct' => '0.00',
                'total_network' => '0.00',
                'total_missed' => '0.00',
                'total_commission' => '0.00',
            ];
        }
    }

    /**
     * Freelancer Commission Summary - flat commission per sale
     */
    private function getFreelancerCommissionSummary($associateId)
    {
        try {
            // Get brokerage rate from associate
            $associate = $this->db->fetchOne(
                "SELECT brokerage_model, brokerage_rate FROM associates WHERE id = ?",
                [$associateId]
            );

            $model = $associate['brokerage_model'] ?? 'flat_percentage';
            $rate = $associate['brokerage_rate'] ?? 0;
            $flatFee = $associate['brokerage_flat_fee'] ?? 0;

            // Recent commissions
            $commissions = $this->db->fetchAll(
                "SELECT c.amount, c.commission_type as type, c.notes as description, c.created_at, p.title as property_title
                 FROM mlm_commission_ledger c
                 LEFT JOIN plot_bookings pb ON c.booking_id = pb.id
                 LEFT JOIN properties p ON pb.plot_id = p.id
                 WHERE c.beneficiary_user_id = (SELECT user_id FROM associates WHERE id = ?) AND c.commission_type = 'direct_sale'
                 ORDER BY c.created_at DESC LIMIT 10",
                [$associateId]
            );

            $totalCommission = 0;
            foreach ($commissions as $c) $totalCommission += $c['amount'];

            return [
                'brokerage_model' => $model,
                'brokerage_rate' => $rate,
                'flat_fee' => $flatFee,
                'commissions' => $commissions,
                'total_commission' => number_format($totalCommission, 2),
            ];
        } catch (\Throwable $e) {
            error_log("Freelancer Commission Summary Error: " . $e->getMessage());
            return [
                'brokerage_model' => 'flat_percentage',
                'brokerage_rate' => 0,
                'flat_fee' => 0,
                'commissions' => [],
                'total_commission' => '0.00',
            ];
        }
    }

    /**
     * Network stats for MLM agents
     */
    private function getNetworkStats($associateId)
    {
        try {
            // mlm_network_tree.parent_id/associate_id store user_ids; resolve member user_id first
            $uidRow = $this->db->fetchOne("SELECT user_id FROM associates WHERE id = ?", [$associateId]);
            $uid = (int)($uidRow['user_id'] ?? 0);

            $directCount = $this->db->fetchOne(
                "SELECT COUNT(*) as count FROM associates WHERE sponsor_id = ? AND status = 'active'",
                [$associateId]
            );

            $teamSize = $this->db->fetchOne(
                "SELECT COUNT(*) as count FROM mlm_network_tree WHERE parent_id = ? AND level > 0",
                [$uid]
            );

            $teamGV = $this->db->fetchOne(
                "SELECT COALESCE(SUM(a.total_sales), 0) as gv
                 FROM mlm_network_tree nt
                 JOIN associates a ON a.user_id = nt.associate_id
                 WHERE nt.parent_id = ?",
                [$uid]
            );

            return [
                'direct_count' => $directCount['count'] ?? 0,
                'team_size' => $teamSize['count'] ?? 0,
                'team_gv' => number_format($teamGV['gv'] ?? 0, 2),
            ];
        } catch (\Throwable $e) {
            error_log("Network Stats Error: " . $e->getMessage());
            return [
                'direct_count' => 0,
                'team_size' => 0,
                'team_gv' => '0.00',
            ];
        }
    }

    /**
     * Upcoming site visits
     */
    private function getUpcomingSiteVisits($userId)
    {
        try {
            $visits = $this->db->fetchAll(
                "SELECT sv.*, l.name as lead_name, l.phone as lead_phone, col.name as colony_name
                 FROM site_visits sv
                 LEFT JOIN leads l ON sv.lead_id = l.id
                 LEFT JOIN colonies col ON sv.colony_id = col.id
                 WHERE (sv.assigned_to = ? OR sv.user_id = ?) 
                 AND sv.visit_date >= CURDATE()
                 AND sv.status NOT IN ('completed', 'cancelled')
                 ORDER BY sv.visit_date ASC, sv.visit_time ASC
                 LIMIT 10",
                [$userId, $userId]
            );
            return $visits;
        } catch (\Throwable $e) {
            error_log("Site Visits Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Freelancer performance metrics
     */
    private function getFreelancerPerformance($associateId)
    {
        try {
            // This month's sales
            $thisMonth = $this->db->fetchOne(
                "SELECT COUNT(*) as count, COALESCE(SUM(pb.total_plot_value), 0) as volume
                 FROM plot_bookings pb
                 JOIN associates a ON pb.associate_id = a.id
                 WHERE a.id = ? AND MONTH(pb.created_at) = MONTH(CURDATE()) AND YEAR(pb.created_at) = YEAR(CURDATE())",
                [$associateId]
            );

            // Last month's sales
            $lastMonth = $this->db->fetchOne(
                "SELECT COUNT(*) as count, COALESCE(SUM(pb.total_plot_value), 0) as volume
                 FROM plot_bookings pb
                 JOIN associates a ON pb.associate_id = a.id
                 WHERE a.id = ? AND MONTH(pb.created_at) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(pb.created_at) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))",
                [$associateId]
            );

            // Total career sales
            $career = $this->db->fetchOne(
                "SELECT COUNT(*) as count, COALESCE(SUM(pb.total_plot_value), 0) as volume
                 FROM plot_bookings pb
                 JOIN associates a ON pb.associate_id = a.id
                 WHERE a.id = ? AND pb.status IN ('token_paid', 'agreement_signed', 'emi_active', 'partially_paid', 'fully_paid', 'registration_done')",
                [$associateId]
            );

            return [
                'this_month' => [
                    'count' => $thisMonth['count'] ?? 0,
                    'volume' => number_format($thisMonth['volume'] ?? 0, 2),
                ],
                'last_month' => [
                    'count' => $lastMonth['count'] ?? 0,
                    'volume' => number_format($lastMonth['volume'] ?? 0, 2),
                ],
                'career' => [
                    'count' => $career['count'] ?? 0,
                    'volume' => number_format($career['volume'] ?? 0, 2),
                ],
            ];
        } catch (\Throwable $e) {
            error_log("Freelancer Performance Error: " . $e->getMessage());
            return [
                'this_month' => ['count' => 0, 'volume' => '0.00'],
                'last_month' => ['count' => 0, 'volume' => '0.00'],
                'career' => ['count' => 0, 'volume' => '0.00'],
            ];
        }
    }

    // ============ API Endpoints ============

    /**
     * Add new lead
     */
    public function addLead()
    {
        $this->requireLogin();
        $this->requireAgentRole();

        try {
            $data = $this->getRequestData();

            $leadData = [
                'agent_id' => $_SESSION['user_id'],
                'name' => Security::sanitize($data['name'] ?? ''),
                'email' => Security::sanitize($data['email'] ?? ''),
                'phone' => Security::sanitize($data['phone'] ?? ''),
                'property_interest' => Security::sanitize($data['property_interest'] ?? ''),
                'budget' => Security::sanitize($data['budget'] ?? ''),
                'status' => 'new',
                'source' => Security::sanitize($data['source'] ?? 'manual'),
                'notes' => Security::sanitize($data['notes'] ?? ''),
                'location_preference' => Security::sanitize($data['location_preference'] ?? ''),
                'colony_id' => !empty($data['colony_id']) ? (int)$data['colony_id'] : null,
                'created_at' => date('Y-m-d H:i:s'),
            ];

            if (!empty($leadData['colony_id'])) {
                $tidA = (int)$this->tenantId();
                $colonyOk = $this->db->fetchOne("SELECT id FROM colonies WHERE id = ?" . ($tidA > 1 ? " AND tenant_id = ?" : "") . " LIMIT 1", $tidA > 1 ? [$leadData['colony_id'], $tidA] : [$leadData['colony_id']]);
                if (!$colonyOk) $leadData['colony_id'] = null;
            }

            $this->db->execute(
                "INSERT INTO leads (assigned_to, name, email, phone, property_interest, budget, status, source, notes, location_preference, colony_id, tenant_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $leadData['agent_id'],
                    $leadData['name'],
                    $leadData['email'],
                    $leadData['phone'],
                    $leadData['property_interest'],
                    $leadData['budget'],
                    $leadData['status'],
                    $leadData['source'],
                    $leadData['notes'],
                    $leadData['location_preference'],
                    $leadData['colony_id'],
                    (int)$this->tenantId(),
                    $leadData['created_at'],
                ]
            );

            // Gamification: award creator for the new lead (best-effort).
            try {
                (new \App\Services\GamificationService())->awardPoints((int)$leadData['agent_id'], 'lead_created', 'Lead #' . (int)$this->db->lastInsertId());
            } catch (\Throwable $e) { error_log('Agent addLead gamification: ' . $e->getMessage()); }

            return $this->jsonResponse([
                'success' => true,
                'message' => 'Lead added successfully',
                'lead' => $leadData,
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Failed to add lead: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get request data from various sources
     */
    private function getRequestData(): array
    {
        $data = [];
        $input = file_get_contents('php://input');
        if (!empty($input)) {
            $data = json_decode($input, true) ?: [];
        }
        if (!empty($_POST)) {
            $data = array_merge($data, $_POST);
        }
        if (!empty($_GET)) {
            $data = array_merge($data, $_GET);
        }
        return $data;
    }

    private function requireAgentRole()
    {
        if (!in_array($_SESSION['role'] ?? '', ['agent', 'senior_agent'], true)) {
            $this->redirect('/auth/login');
            return false;
        }
        return true;
    }

    private function safeGamify(string $method, int ...$args): array
    {
        try {
            $role = strtolower(str_replace('for', '', $method));
            $cacheKey1 = $args[0] ?? 0;
            $cacheKey2 = $args[1] ?? 0;
            return \App\Services\CacheService::getGamification(
                $role,
                (int)$cacheKey1,
                (int)$cacheKey2,
                function () use ($method, $args) {
                    $svc = new \App\Services\GamificationService();
                    return $svc->{$method}(...$args);
                }
            );
        } catch (\Throwable $e) {
            error_log('Gamification error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Agent leads list
     */
    public function leads()
    {
        $this->requireAgentRole();
        $userId = $this->userId;
        $leads = [];
        try {
            // DataScope pilot #4 (2026-12-07): redundant-safe layer over the
            // manual assigned_to scope (agent branch = own rows). Params are
            // prepended by applyDataScope, keeping placeholders aligned.
            $leadsQuery = "SELECT l.*, u.name as assigned_by_name FROM leads l
                 LEFT JOIN users u ON u.id = l.created_by
                 WHERE l.assigned_to = ? ORDER BY l.created_at DESC LIMIT 50";
            $leadsParams = [$userId];
            $this->applyDataScope($leadsQuery, $leadsParams, 'leads', 'assigned_to');
            $leads = $this->db->fetchAll($leadsQuery, $leadsParams) ?: [];

            // AI churn-risk badges from the recomputable cache (read-only):
            // batch-fetch by lead id so a missing/empty cache can never
            // break the list itself. Leads are already own-scoped above.
            if (!empty($leads)) {
                try {
                    $leadIds = implode(',', array_map(static fn($l) => (int)($l['id'] ?? 0), $leads));
                    $churnRows = $this->db->fetchAll("SELECT lead_id, risk_level, risk_score FROM lead_churn_predictions WHERE lead_id IN ($leadIds)") ?: [];
                    $churnMap = [];
                    foreach ($churnRows as $cr) {
                        $churnMap[(int)$cr['lead_id']] = $cr;
                    }
                    foreach ($leads as &$leadRow) {
                        $cid = (int)($leadRow['id'] ?? 0);
                        if (isset($churnMap[$cid])) {
                            $leadRow['churn_level'] = $churnMap[$cid]['risk_level'] ?? null;
                            $leadRow['churn_score'] = $churnMap[$cid]['risk_score'] ?? null;
                        }
                    }
                    unset($leadRow);
                } catch (\Throwable $e) {
                    error_log('Agent leads churn badge error: ' . $e->getMessage());
                }
            }
        } catch (\Throwable $e) { error_log('Agent leads error: ' . $e->getMessage()); }

        return $this->render('agent/leads', [
            'page_title' => 'My Leads',
            'leads' => $leads,
        ]);
    }

    /**
     * Agent properties list
     */
    public function properties()
    {
        $this->requireAgentRole();
        $userId = $this->userId;
        $properties = [];
        try {
            // DataScope pilot #9 (2026-12-07): redundant-safe own-scope layer
            // (posted_by = current user) over the manual filter.
            $propertiesQuery = "SELECT * FROM user_properties WHERE posted_by = ? ORDER BY created_at DESC LIMIT 50";
            $propertiesParams = [$userId];
            $this->applyDataScope($propertiesQuery, $propertiesParams, 'user_properties', 'posted_by');
            $properties = $this->db->fetchAll($propertiesQuery, $propertiesParams) ?: [];
        } catch (\Throwable $e) { error_log('Agent properties error: ' . $e->getMessage()); }

        return $this->render('agent/properties', [
            'page_title' => 'My Properties',
            'properties' => $properties,
        ]);
    }

    /**
     * Agent commissions
     */
    public function commissions()
    {
        $this->requireAgentRole();
        $userId = $this->userId;
        $commissions = [];
        $total = 0;
        try {
            $commissions = $this->db->fetchAll(
                "SELECT * FROM mlm_commission_ledger WHERE beneficiary_user_id = ? ORDER BY created_at DESC LIMIT 50",
                [$userId]
            ) ?: [];
            $total = (int)$this->db->fetchColumn(
                "SELECT COALESCE(SUM(amount), 0) FROM mlm_commission_ledger WHERE beneficiary_user_id = ?",
                [$userId]
            );
        } catch (\Throwable $e) { error_log('Agent commissions error: ' . $e->getMessage()); }

        // Month projection (Round-4 verify B): mirrors the associate
        // pattern — this month's approved average from MY OWN ledger
        // only, labelled an estimate in the UI. No invented rates.
        $projection = ['month_count' => 0, 'month_earned' => 0, 'avg_per_row' => 0, 'two_more_est' => 0];
        try {
            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $monthRow = $this->db->fetchOne(
                "SELECT COUNT(*) as c, COALESCE(SUM(amount),0) as s
                 FROM mlm_commission_ledger
                 WHERE beneficiary_user_id = ? AND status = 'approved'
                   AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE()){$tidSql}",
                array_merge([$userId], $tid > 1 ? [$tid] : [])
            ) ?: [];
            $monthCount = (int) ($monthRow['c'] ?? 0);
            $monthSum = (float) ($monthRow['s'] ?? 0);
            $projection = [
                'month_count' => $monthCount,
                'month_earned' => round($monthSum, 2),
                'avg_per_row' => $monthCount > 0 ? round($monthSum / $monthCount, 2) : 0,
                'two_more_est' => $monthCount > 0 ? round(($monthSum / $monthCount) * 2, 2) : 0,
            ];
        } catch (\Throwable $e) { error_log('Agent commission projection error: ' . $e->getMessage()); }

        return $this->render('agent/commissions', [
            'page_title' => 'Commissions',
            'commissions' => $commissions,
            'total_earned' => $total,
            'projection' => $projection,
        ]);
    }

    /**
     * Agent profile
     */
    public function profile()
    {
        $this->requireAgentRole();
        $userId = $this->userId;
        $user = null;
        try {
            $user = $this->db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);
        } catch (\Throwable $e) { error_log('Agent profile error: ' . $e->getMessage()); }

        return $this->render('agent/profile', [
            'page_title' => 'My Profile',
            'user' => $user,
        ]);
    }

    /**
     * Update agent profile
     */
    public function updateProfile()
    {
        $this->requireAgentRole();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/agent/profile');
            return;
        }
        $userId = $this->userId;
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $tid = (int)$this->tenantId();
        try {
            $this->db->query("UPDATE users SET name = ?, phone = ? WHERE id = ? AND tenant_id = ?", [$name, $phone, $userId, $tid]);
            $_SESSION['user_name'] = $name;
            $this->setFlash('success', 'Profile updated');
        } catch (\Throwable $e) {
            $this->setFlash('error', 'Update failed');
        }
        $this->redirect('/agent/profile');
    }

    /**
     * Agent wallet - balance, transactions, withdrawal
     */
    public function wallet()
    {
        $this->requireAgentRole();
        $userId = $this->userId;
        $balance = 0;
        $transactions = [];
        try {
            $tid = (int)$this->tenantId();
            $tenantSql = $tid ? ' AND tenant_id = ?' : '';
            $walletParams = [$userId];
            if ($tid) { $walletParams[] = $tid; }
            $wallet = $this->db->fetchOne("SELECT points_balance AS balance, total_earned, total_used, status FROM wallet_points WHERE user_id = ?$tenantSql LIMIT 1", $walletParams);
            $balance = $wallet['balance'] ?? 0;
            $transactions = $this->db->fetchAll(
                "SELECT * FROM wallet_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 50",
                [$userId]
            ) ?: [];
        } catch (\Throwable $e) { error_log('Agent wallet error: ' . $e->getMessage()); }

        return $this->render('agent/wallet', [
            'page_title' => 'My Wallet',
            'balance' => $balance,
            'transactions' => $transactions,
        ]);
    }

    /**
     * Agent deals - bookings and transactions
     */
    public function deals()
    {
        $this->requireAgentRole();
        $userId = $this->userId;
        $deals = [];
        try {
            // DataScope pilot #10 (2026-12-07): redundant-safe own-scope layer
            // (pb.user_id, alias-qualified) over the manual filter.
            $dealsQuery = "SELECT pb.*, p.plot_number as property_title, u.name as customer_name
                 FROM plot_bookings pb
                 LEFT JOIN plots p ON pb.plot_id = p.id
                 LEFT JOIN users u ON pb.customer_id = u.id
                 WHERE pb.user_id = ?
                 ORDER BY pb.created_at DESC LIMIT 50";
            $dealsParams = [$userId];
            $this->applyDataScope($dealsQuery, $dealsParams, 'plot_bookings', 'pb.user_id');
            $deals = $this->db->fetchAll($dealsQuery, $dealsParams) ?: [];
        } catch (\Throwable $e) { error_log('Agent deals error: ' . $e->getMessage()); }

        return $this->render('agent/deals', [
            'page_title' => 'My Deals',
            'deals' => $deals,
        ]);
    }

    /**
     * Agent lead detail — single lead with timeline + notes
     */
    public function leadDetail(int $id)
    {
        $this->requireAgentRole();
        $userId = $this->userId;
        $lead = null;
        $activities = [];
        $notes = [];

        try {
            // DataScope pilot #5 (2026-12-07): same redundant-safe layering
            // as leads() above — manual assigned_to stays authoritative.
            $leadQuery = "SELECT l.*, u.name as assigned_by_name
                 FROM leads l
                 LEFT JOIN users u ON u.id = l.created_by
                 WHERE l.id = ? AND l.assigned_to = ?";
            $leadParams = [$id, $userId];
            $this->applyDataScope($leadQuery, $leadParams, 'leads', 'assigned_to');
            $lead = $this->db->fetchOne($leadQuery, $leadParams);

            if (!$lead) {
                $_SESSION['error'] = 'Lead not found or not assigned to you';
                $this->redirect('/agent/leads');
                return;
            }

            $activities = $this->db->fetchAll(
                "SELECT * FROM lead_activities WHERE lead_id = ? ORDER BY created_at DESC LIMIT 30",
                [$id]
            ) ?: [];

            $notes = $this->db->fetchAll(
                "SELECT * FROM lead_notes WHERE lead_id = ? ORDER BY created_at DESC",
                [$id]
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('Agent leadDetail error: ' . $e->getMessage());
        }

        $statuses = ['new', 'contacted', 'qualified', 'site_visit', 'proposal', 'negotiation', 'booking', 'won', 'lost', 'nurture'];

        $this->render('agent/lead_detail', [
            'page_title' => 'Lead: ' . ($lead['name'] ?? 'Detail'),
            'lead' => $lead,
            'activities' => $activities,
            'notes' => $notes,
            'statuses' => $statuses,
        ]);
    }

    /**
     * Update lead status
     */
    public function updateLeadStatus(int $id)
    {
        $this->requireAgentRole();
        $userId = $this->userId;
        $newStatus = trim($_POST['status'] ?? '');

        if (empty($newStatus)) {
            $_SESSION['error'] = 'Status is required';
            $this->redirect('/agent/leads/' . $id);
            return;
        }

        try {
            $lead = $this->db->fetchOne(
                "SELECT id, status FROM leads WHERE id = ? AND assigned_to = ?",
                [$id, $userId]
            );

            if (!$lead) {
                $_SESSION['error'] = 'Lead not found or not assigned to you';
                $this->redirect('/agent/leads');
                return;
            }

            $oldStatus = $lead['status'];
            $this->db->execute(
                "UPDATE leads SET status = ?, updated_at = NOW() WHERE id = ?",
                [$newStatus, $id]
            );

            $this->db->execute(
                "INSERT INTO lead_activities (lead_id, activity_type, description, created_by, created_at)
                 VALUES (?, 'status_change', ?, ?, NOW())",
                [$id, "Status changed from " . ucfirst($oldStatus) . " to " . ucfirst($newStatus), $userId]
            );

            $_SESSION['success'] = 'Lead status updated to ' . ucfirst($newStatus);
        } catch (\Throwable $e) {
            error_log('Agent updateLeadStatus error: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to update status';
        }

        $this->redirect('/agent/leads/' . $id);
    }

    /**
     * Add note to lead
     */
    public function addLeadNote(int $id)
    {
        $this->requireAgentRole();
        $userId = $this->userId;
        $note = trim($_POST['note'] ?? '');

        if (empty($note)) {
            $_SESSION['error'] = 'Note cannot be empty';
            $this->redirect('/agent/leads/' . $id);
            return;
        }

        try {
            $lead = $this->db->fetchOne(
                "SELECT id FROM leads WHERE id = ? AND assigned_to = ?",
                [$id, $userId]
            );

            if (!$lead) {
                $_SESSION['error'] = 'Lead not found';
                $this->redirect('/agent/leads');
                return;
            }

            $this->db->execute(
                "INSERT INTO lead_notes (lead_id, note, content, created_by, created_at)
                 VALUES (?, ?, ?, ?, NOW())",
                [$id, $note, $note, $userId]
            );

            $this->db->execute(
                "INSERT INTO lead_activities (lead_id, activity_type, description, created_by, created_at)
                 VALUES (?, 'note_added', ?, ?, NOW())",
                [$id, 'Note added: ' . substr($note, 0, 100), $userId]
            );

            $_SESSION['success'] = 'Note added successfully';
        } catch (\Throwable $e) {
            error_log('Agent addLeadNote error: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to add note';
        }

        $this->redirect('/agent/leads/' . $id);
    }

    public function addLeadForm()
    {
        $this->requireAgentRole();
        $userId = $this->userId;

        $sources = [];
        $colonies = [];
        try {
            $sources = $this->db->fetchAll("SELECT id, name FROM lead_sources ORDER BY name") ?: [];
            $tid = (int)$this->tenantId();
            $colonies = $this->db->fetchAll("SELECT id, name FROM colonies WHERE 1=1" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY name", $tid > 1 ? [$tid] : []) ?: [];
        } catch (\Throwable $e) { error_log("AgentDashboardController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }

        return $this->render('agent/lead_form', [
            'page_title' => 'Add New Lead',
            'sources' => $sources,
            'colonies' => $colonies,
            'mode' => 'create',
        ]);
    }

    public function storeLeadForm()
    {
        $this->requireAgentRole();
        $userId = $this->userId;

        $guard = \App\Services\CRMGuard::getInstance();
        if (!$guard->isCrmEnabled()) {
            $_SESSION['error'] = 'CRM is currently disabled';
            $this->redirect('/agent/leads');
            return;
        }
        if (!$guard->canCreateLead('agent')) {
            $_SESSION['error'] = 'You do not have permission to create leads';
            $this->redirect('/agent/leads');
            return;
        }

        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $source = trim($_POST['source'] ?? 'manual');
        $budget = (float)($_POST['budget'] ?? 0);
        $city = trim($_POST['city'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $propertyInterest = trim($_POST['property_interest'] ?? '');
        $locationPreference = trim($_POST['location_preference'] ?? '');
        $colonyId = !empty($_POST['colony_id']) ? (int)$_POST['colony_id'] : null;
        if ($colonyId !== null) {
            $tidA = (int)$this->tenantId();
            $colonyOk = $this->db->fetchOne("SELECT id FROM colonies WHERE id = ?" . ($tidA > 1 ? " AND tenant_id = ?" : "") . " LIMIT 1", $tidA > 1 ? [$colonyId, $tidA] : [$colonyId]);
            if (!$colonyOk) $colonyId = null;
        }

        if (empty($name) || empty($phone)) {
            $_SESSION['error'] = 'Name and phone are required';
            $this->redirect('/agent/leads/add');
            return;
        }

        try {
            $existing = $this->db->fetchOne("SELECT id FROM leads WHERE phone = ? AND deleted_at IS NULL", [$phone]);
            if ($existing) {
                $_SESSION['error'] = 'A lead with this phone already exists';
                $this->redirect('/agent/leads/add');
                return;
            }

            $this->db->execute(
                "INSERT INTO leads (name, phone, email, source, budget, city, notes, property_interest, location_preference, colony_id, status, assigned_to, created_by, created_at, updated_at, tenant_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new', ?, ?, NOW(), NOW(), ?)",
                [$name, $phone, $email, $source, $budget > 0 ? $budget : null, $city, $notes, $propertyInterest, $locationPreference, $colonyId, $userId, $userId, (int)$this->tenantId()]
            );
            $leadId = $this->db->lastInsertId();

            // Gamification: award creator for the new lead (best-effort).
            try {
                (new \App\Services\GamificationService())->awardPoints((int)$userId, 'lead_created', 'Lead #' . $leadId);
            } catch (\Throwable $e) { error_log('Agent storeLeadForm gamification: ' . $e->getMessage()); }

            $this->db->execute(
                "INSERT INTO lead_activities (lead_id, activity_type, description, created_by, created_at)
                 VALUES (?, 'created', 'Lead created by agent', ?, NOW())",
                [$leadId, $userId]
            );

            $_SESSION['success'] = 'Lead created successfully';
            $this->redirect('/agent/leads');
        } catch (\Throwable $e) {
            error_log('Agent storeLeadForm error: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to create lead: ' . $e->getMessage();
            $this->redirect('/agent/leads/add');
        }
    }

    public function deleteLead(int $id)
    {
        $this->requireAgentRole();
        $userId = $this->userId;

        $guard = \App\Services\CRMGuard::getInstance();
        if (!$guard->isCrmEnabled() || !$guard->canDeleteLead('agent')) {
            $_SESSION['error'] = 'You do not have permission to delete leads';
            $this->redirect('/agent/leads');
            return;
        }

        try {
            $lead = $this->db->fetchOne("SELECT id, assigned_to, created_by FROM leads WHERE id = ? AND deleted_at IS NULL", [$id]);
            if (!$lead || ((int)$lead['assigned_to'] !== $userId && (int)$lead['created_by'] !== $userId)) {
                $_SESSION['error'] = 'Lead not found or access denied';
                $this->redirect('/agent/leads');
                return;
            }

            $tid = (int)$this->tenantId();
            $this->db->execute("UPDATE leads SET deleted_at = NOW() WHERE id = ? AND tenant_id = ?", [$id, $tid]);
            $this->db->execute(
                "INSERT INTO lead_activities (lead_id, activity_type, description, created_by, created_at)
                 VALUES (?, 'delete', 'Lead soft-deleted by agent', ?, NOW())",
                [$id, $userId]
            );

            $_SESSION['success'] = 'Lead moved to trash';
        } catch (\Throwable $e) {
            error_log('Agent deleteLead error: ' . $e->getMessage());
            $_SESSION['error'] = 'Failed to delete lead';
        }

        $this->redirect('/agent/leads');
    }
}