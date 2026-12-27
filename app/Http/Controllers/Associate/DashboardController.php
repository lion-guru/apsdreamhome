<?php

namespace App\Http\Controllers\Associate;

use App\Http\Controllers\BaseController;
use App\Core\Database\Database;
use App\Core\Middleware\TenantContext;
use App\Traits\TenantAwareTrait;
use App\Services\Cache\CacheService;

/**
 * AssociateDashboardController
 * Handles associate dashboard
 */
class DashboardController extends BaseController
{
    use TenantAwareTrait;

    private $cacheService;

    public function __construct()
    {
        parent::__construct();
        $this->cacheService = new CacheService();
    }

    /**
     * Require associate authentication
     */
    private function requireAuth()
    {
        @session_start();
        if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['associate', 'senior_associate', 'associate_team_lead'], true)) {
            $_SESSION['error'] = 'Please login as an associate to access this page';
            $this->redirect('/associate/login');
        }
    }

    /**
     * Associate dashboard
     */
    public function dashboard()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        // Unread property messages: computed live (cheap indexed count) so the
        // "Property Messages" badge stays fresh even when the dashboard is cached.
        $unreadMessages = 0;
        try {
            $unreadMessages = (new \App\Services\Communication\PropertyMessageThreadService(Database::getInstance(), $tid))->unreadCount((int)$userId);
        } catch (\Throwable $e) {
            error_log('Associate dashboard unread messages: ' . $e->getMessage());
        }

        // ── Dashboard cache (5 min TTL) ──
        $cacheKey = 'associate_dashboard:' . $userId . ':' . $tid;
        $cached = $this->cacheService->get($cacheKey);
        if ($cached !== false && $cached !== null) {
            $cached['unread_messages'] = $unreadMessages;
            $this->render('associate/dashboard', $cached, 'layouts/associate');
            return;
        }

        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();

            // Get user info
            $stmt = $db->prepare("SELECT * FROM users WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "") . " LIMIT 1");
            $params = [$userId];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $user = $stmt->fetch(\PDO::FETCH_ASSOC);

            // Get associate profile
            $assoc = $db->fetchOne("SELECT * FROM associate_profiles WHERE user_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "") . " LIMIT 1", $params);

            // Get wallet balance
            $stmt = $db->prepare("SELECT points_balance AS balance FROM wallet_points WHERE user_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "") . " LIMIT 1");
            $params = [$userId];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $wallet = $stmt->fetch(\PDO::FETCH_ASSOC);
            $walletBalance = $wallet ? (float)$wallet['balance'] : 0.0;

            // Get commission stats
            $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) AS total, COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) AS pending FROM mlm_commission_ledger WHERE beneficiary_user_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""));
            $params = [$userId];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $commissions = $stmt->fetch(\PDO::FETCH_ASSOC);
            $totalCommissions = (float)($commissions['total'] ?? 0);
            $pendingCommissions = (float)($commissions['pending'] ?? 0);

            // Get direct referrals count
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM mlm_network_tree WHERE sponsor_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""));
            $params = [$userId];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $directRefs = (int)($stmt->fetchColumn() ?? 0);

            // Get total team size
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM mlm_network_tree WHERE associate_id IN (SELECT associate_id FROM mlm_network_tree WHERE parent_id = ?)" . ($tid > 1 ? " AND tenant_id = ?" : ""));
            $stmt->execute([$userId]);
            $teamSize = (int)($stmt->fetchColumn() ?? 0);

            // Get recent commissions
            $stmt = $db->prepare("SELECT * FROM mlm_commission_ledger WHERE beneficiary_user_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY created_at DESC LIMIT 5");
            $params = [$userId];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $recentCommissions = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            // Get my properties
            $stmt = $db->prepare("SELECT * FROM user_properties WHERE user_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY created_at DESC LIMIT 5");
            $params = [$userId];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $myProperties = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            // Get recent leads (trashed excluded)
            $stmt = $db->prepare("SELECT * FROM leads WHERE assigned_to = ? AND deleted_at IS NULL" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY created_at DESC LIMIT 5");
            $params = [$userId];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $recentLeads = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            // My bookings count (using user_id directly)
            $myBookings = 0;
            $overdueEmis = 0;
            $emiThisMonth = 0.0;
            $stmt = $db->prepare("SELECT COUNT(*) FROM plot_bookings WHERE user_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : "") . " AND status NOT IN ('cancelled')");
            $params = [$userId];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $myBookings = (int)$stmt->fetchColumn();

            // Overdue EMIs of this associate's clients (not the associate as a customer)
            $stmt = $db->prepare("SELECT COUNT(*) FROM booking_payment_schedules bps
                JOIN plot_bookings pb ON pb.id = bps.booking_id
                WHERE pb.associate_id = ? AND bps.status = 'overdue'" . ($tid > 1 ? " AND bps.tenant_id = ?" : ""));
            $params = [$userId];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $overdueEmis = (int)$stmt->fetchColumn();

            // EMI due this month for their clients (pending + overdue)
            $stmt = $db->prepare("SELECT COALESCE(SUM(bps.amount), 0) FROM booking_payment_schedules bps
                JOIN plot_bookings pb ON pb.id = bps.booking_id
                WHERE pb.associate_id = ? AND bps.status IN ('pending','overdue')
                AND YEAR(bps.due_date) = YEAR(CURDATE()) AND MONTH(bps.due_date) = MONTH(CURDATE())" . ($tid > 1 ? " AND bps.tenant_id = ?" : ""));
            $params = [$userId];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $emiThisMonth = (float)$stmt->fetchColumn();

            // Team monthly sales volume per generation (L1/L2/L3): sqft + value + deals
            // closed this month by downline associates (plot_bookings via user_id).
            $teamVolume = ['L1' => ['sqft' => 0, 'value' => 0, 'deals' => 0], 'L2' => ['sqft' => 0, 'value' => 0, 'deals' => 0], 'L3' => ['sqft' => 0, 'value' => 0, 'deals' => 0]];
            try {
                $genIds = [$userId];
                for ($gen = 1; $gen <= 3; $gen++) {
                    if (empty($genIds)) break;
                    $ph = implode(',', array_fill(0, count($genIds), '?'));
                    $tSql = $tid > 1 ? " AND tenant_id = ?" : "";
                    $stmt = $db->prepare("SELECT associate_id FROM mlm_network_tree WHERE sponsor_id IN ($ph)" . $tSql);
                    $gp = $genIds;
                    if ($tid > 1) $gp[] = $tid;
                    $stmt->execute($gp);
                    $genIds = array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: []);
                    if (empty($genIds)) break;
                    $ph2 = implode(',', array_fill(0, count($genIds), '?'));
                    $vSql = "SELECT COUNT(DISTINCT pb.id) AS deals, COALESCE(SUM(p.area_sqft),0) AS sqft, COALESCE(SUM(pb.total_plot_value),0) AS value
                             FROM plot_bookings pb
                             LEFT JOIN plots p ON p.id = pb.plot_id
                             WHERE (pb.associate_id IN ($ph2) OR pb.user_id IN ($ph2)) AND pb.status NOT IN ('cancelled')
                               AND YEAR(pb.created_at) = YEAR(CURDATE()) AND MONTH(pb.created_at) = MONTH(CURDATE())";
                    $vp = array_merge($genIds, $genIds);
                    $vStmt = $db->prepare($vSql);
                    $vStmt->execute($vp);
                    $vr = $vStmt->fetch(\PDO::FETCH_ASSOC) ?: [];
                    $teamVolume['L' . $gen] = [
                        'sqft' => (float)($vr['sqft'] ?? 0),
                        'value' => (float)($vr['value'] ?? 0),
                        'deals' => (int)($vr['deals'] ?? 0),
                    ];
                }
            } catch (\Throwable $e) {
                error_log('Associate dashboard team volume: ' . $e->getMessage());
            }

            // Referral Earnings Breakdown
            $referralEarningsBreakdown = [];
            try {
                $referralSvc = new \App\Services\ReferralService();
                $referralEarningsBreakdown = $referralSvc->getReferralEarningsBreakdown($userId);
            } catch (\Throwable $e) {
                error_log('Associate dashboard referral earnings: ' . $e->getMessage());
            }

            // Load gamification badges and level metrics
            $userBadges = [];
            $allBadges = [];
            $userRank = 1;
            $userPoints = (int)($user['total_points'] ?? 0);
            $userLevel = (int)($user['current_level'] ?? 1);
            try {
                if (class_exists('\App\Services\Gamification\GamificationService')) {
                    $gamificationService = new \App\Services\Gamification\GamificationService();
                    $userBadges = $gamificationService->getUserBadges($userId);
                    $userRank = $gamificationService->getUserRank($userId);
                }
                $bStmt = $db->prepare("SELECT * FROM badges WHERE is_active = 1 ORDER BY points_required ASC LIMIT 8");
                $bStmt->execute();
                $allBadges = $bStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log('Associate dashboard gamification: ' . $e->getMessage());
            }

            // Get lead attribution stats for associate dashboard
            $attributionStats = $this->getLeadAttributionStats($userId);

            // Today's action list: followups due, visits today, unresponded leads.
            $todayActions = ['followups_due' => 0, 'visits_today' => 0, 'unresponded' => 0];
            try {
                $tSql = $tid > 1 ? " AND tenant_id = ?" : "";
                $tp = [$userId];
                if ($tid > 1) $tp[] = $tid;
                $r = $db->prepare("SELECT COUNT(*) c FROM followups WHERE assigned_to = ? AND status = 'pending' AND followup_date <= CURDATE(){$tSql}");
                $r->execute($tp);
                $todayActions['followups_due'] = (int)($r->fetch(\PDO::FETCH_ASSOC)['c'] ?? 0);
                $r = $db->prepare("SELECT COUNT(*) c FROM site_visits WHERE user_id = ? AND visit_date = CURDATE() AND status <> 'cancelled' AND (colony_id IS NOT NULL OR plot_id IS NOT NULL){$tSql}");
                $r->execute($tp);
                $todayActions['visits_today'] = (int)($r->fetch(\PDO::FETCH_ASSOC)['c'] ?? 0);
                $lp = [$userId, $userId];
                if ($tid > 1) $lp[] = $tid;
                $r = $db->prepare("SELECT COUNT(*) c FROM leads WHERE (assigned_to = ? OR created_by = ?) AND first_response_at IS NULL AND created_at < DATE_SUB(NOW(), INTERVAL 30 MINUTE){$tSql}");
                $r->execute($lp);
                $todayActions['unresponded'] = (int)($r->fetch(\PDO::FETCH_ASSOC)['c'] ?? 0);
            } catch (\Throwable $e) {
                error_log('Associate dashboard today-actions: ' . $e->getMessage());
            }

            // Corporate Leadership Salary Data
            $salaryData = [];
            try {
                $salaryService = new \App\Services\MLM\LeadershipSalaryService();
                $salaryData = $salaryService->getAssociateSalaryDashboardData($userId);
            } catch (\Throwable $e) {
                error_log('Associate dashboard salary data: ' . $e->getMessage());
            }

            // Festive Campaigns & Associate Targets Data
            $festiveOffersData = [];
            try {
                $festiveService = new \App\Services\FestivalOfferService($db);
                $festiveOffersData = $festiveService->getAssociateFestivalDashboard((int)$userId);
            } catch (\Throwable $e) {
                error_log('Associate dashboard festive data: ' . $e->getMessage());
            }

            $dashboardData = [
                'page_title' => 'Associate Dashboard - APS Dream Home',
                'page_description' => 'Welcome to your Associate Dashboard',
                'user' => $user,
                'wallet_balance' => $walletBalance,
                'total_commissions' => $totalCommissions,
                'pending_commissions' => $pendingCommissions,
                'direct_referrals' => $directRefs,
                'team_size' => $teamSize,
                'recent_commissions' => $recentCommissions,
                'my_properties' => $myProperties,
                'recent_leads' => $recentLeads,
                'team_volume' => $teamVolume ?? ['L1' => ['sqft' => 0, 'value' => 0, 'deals' => 0], 'L2' => ['sqft' => 0, 'value' => 0, 'deals' => 0], 'L3' => ['sqft' => 0, 'value' => 0, 'deals' => 0]],
                'my_bookings' => $myBookings,
                'overdue_emis' => $overdueEmis,
                'emi_this_month' => $emiThisMonth,
                'user_badges' => $userBadges,
                'all_badges' => $allBadges,
                'user_rank' => $userRank,
                'user_points' => $userPoints,
                'user_level' => $userLevel,
                'today_actions' => $todayActions,
                'referral_earnings_breakdown' => $referralEarningsBreakdown,
                'attribution_stats' => $attributionStats,
                'salary_data' => $salaryData,
                'festive_offers_data' => $festiveOffersData,
                'unread_messages' => $unreadMessages,
            ];

            // Cache dashboard data for 5 minutes (300 seconds)
            $this->cacheService->set($cacheKey, $dashboardData, 300);

            $this->render('associate/dashboard', $dashboardData, 'layouts/associate');

        } catch (\Throwable $e) {
            error_log('AssociateDashboardController error: ' . $e->getMessage());
            $this->render('associate/dashboard', [
                'page_title' => 'Associate Dashboard',
                'user' => [],
                'wallet_balance' => 0,
                'total_commissions' => 0,
                'pending_commissions' => 0,
                'direct_referrals' => 0,
                'team_size' => 0,
                'recent_commissions' => [],
                'my_properties' => [],
                'recent_leads' => [],
                'team_volume' => ['L1' => ['sqft' => 0, 'value' => 0, 'deals' => 0], 'L2' => ['sqft' => 0, 'value' => 0, 'deals' => 0], 'L3' => ['sqft' => 0, 'value' => 0, 'deals' => 0]],
                'my_bookings' => 0,
                'overdue_emis' => 0,
                'emi_this_month' => 0.0,
                'today_actions' => ['followups_due' => 0, 'visits_today' => 0, 'unresponded' => 0],
                'unread_messages' => $unreadMessages,
            ], 'layouts/associate');
        }
    }

    /**
     * Get lead attribution stats for associate dashboard
     */
    private function getLeadAttributionStats(int $userId): array
    {
        $tid = TenantContext::getId();
        $tenantWhere = $tid > 1 ? " AND l.tenant_id = ?" : "";

        try {
            $db = \App\Core\Database\Database::getInstance()->getConnection();

            // Total leads by source
            $sourceSql = "SELECT COALESCE(source, 'direct') as source, COUNT(*) as count 
                          FROM leads l 
                          WHERE (l.assigned_to = ? OR l.created_by = ?) 
                            AND l.deleted_at IS NULL" . $tenantWhere . " 
                          GROUP BY source";
            $sourceParams = [$userId, $userId];
            if ($tid > 1) {
                $sourceParams[] = $tid;
            }
            $stmt = $db->prepare($sourceSql);
            $stmt->execute($sourceParams);
            $sourceStats = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            $sourceMap = [];
            foreach ($sourceStats as $stat) {
                $sourceMap[$stat['source']] = (int)$stat['count'];
            }

            // Total leads
            $leadSql = "SELECT COUNT(*) FROM leads l 
                        WHERE (l.assigned_to = ? OR l.created_by = ?) 
                          AND l.deleted_at IS NULL" . $tenantWhere;
            $leadParams = [$userId, $userId];
            if ($tid > 1) {
                $leadParams[] = $tid;
            }
            $lStmt = $db->prepare($leadSql);
            $lStmt->execute($leadParams);
            $totalLeads = (int)$lStmt->fetchColumn();

            // Total bookings (using user_id directly)
            $totalBookings = 0;
            $bSql = "SELECT COUNT(*) FROM plot_bookings 
                     WHERE user_id = ? AND status NOT IN ('cancelled', 'rejected')" . ($tid > 1 ? " AND tenant_id = ?" : "");
            $bParams = [$userId];
            if ($tid > 1) {
                $bParams[] = $tid;
            }
            $bStmt = $db->prepare($bSql);
            $bStmt->execute($bParams);
            $totalBookings = (int)$bStmt->fetchColumn();

            // Conversion rate
            $conversionRate = $totalLeads > 0 ? round(($totalBookings / $totalLeads) * 100, 1) : 0;

            return [
                'direct' => $sourceMap['direct'] ?? 0,
                'referral' => $sourceMap['referral'] ?? 0,
                'organic' => $sourceMap['organic'] ?? 0,
                'paid' => $sourceMap['paid'] ?? 0,
                'social' => $sourceMap['social'] ?? 0,
                'email' => $sourceMap['email'] ?? 0,
                'direct_traffic' => $sourceMap['direct'] ?? 0,
                'total_leads' => $totalLeads,
                'total_bookings' => $totalBookings,
                'conversion_rate' => $conversionRate,
            ];
        } catch (\Throwable $e) {
            error_log("DashboardController::getLeadAttributionStats: " . $e->getMessage());
            return [
                'direct' => 0,
                'referral' => 0,
                'organic' => 0,
                'paid' => 0,
                'social' => 0,
                'email' => 0,
                'direct_traffic' => 0,
                'total_leads' => 0,
                'total_bookings' => 0,
                'conversion_rate' => 0,
            ];
        }
    }
}
