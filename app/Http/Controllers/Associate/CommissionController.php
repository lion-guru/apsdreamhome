<?php

namespace App\Http\Controllers\Associate;

use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;
use App\Core\Middleware\TenantContext;
use Exception;

/**
 * AssociateCommissionController
 * Handles associate commission tracking
 */
class CommissionController extends BaseController
{
    use TenantAwareTrait;

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Require associate authentication
     */
    private function requireAuth()
    {
        @session_start();
        if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['associate', 'senior_associate', 'associate_team_lead', 'agent', 'senior_agent'], true)) {
            $_SESSION['error'] = 'Please login as an associate to access this page';
            $this->redirect('/associate/login');
        }
    }

    /**
     * Commission overview
     */
    public function commissions()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        try {
            $db = \App\Core\Database\Database::getInstance();
            $tidSql = TenantContext::getId() > 1 ? " AND tenant_id = ?" : "";
            $params = [$userId];
            if (TenantContext::getId() > 1) $params[] = TenantContext::getId();

            // Commission summary
            $stmt = $db->prepare("
                SELECT
                    COALESCE(SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END), 0) AS approved,
                    COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) AS pending,
                    COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) AS paid,
                    COALESCE(SUM(amount), 0) AS total
                FROM mlm_commission_ledger
                WHERE beneficiary_user_id = ?{$tidSql}
            ");
            $stmt->execute($params);
            $summary = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];

            // Commission by type
            $byType = $db->fetchAll("
                SELECT commission_type, status, COUNT(*) as count, SUM(amount) as total
                FROM mlm_commission_ledger
                WHERE beneficiary_user_id = ?{$tidSql}
                GROUP BY commission_type, status
                ORDER BY commission_type, status
            ", $params) ?: [];

            // Recent commissions (property label joined for the table)
            $recent = $db->fetchAll("
                SELECT l.*, CONCAT(COALESCE(c.name, 'APS Township'), ' - Plot #', COALESCE(p.plot_number, pb.plot_id, 'N/A')) AS property
                FROM mlm_commission_ledger l
                LEFT JOIN plot_bookings pb ON pb.id = l.booking_id
                LEFT JOIN plots p ON p.id = pb.plot_id
                LEFT JOIN colonies c ON c.id = p.colony_id
                WHERE l.beneficiary_user_id = ?" . (TenantContext::getId() > 1 ? " AND l.tenant_id = ?" : "") . "
                ORDER BY l.created_at DESC LIMIT 20
            ", $params) ?: [];

            // Per-type breakdown for the view (one row per type)
            $breakdown = [];
            foreach ($byType as $bRow) {
                $t = (string)($bRow['commission_type'] ?? 'other');
                if (!isset($breakdown[$t])) {
                    $breakdown[$t] = ['commission_type' => $t, 'count' => 0, 'total_amount' => 0.0, 'paid_amount' => 0.0];
                }
                $breakdown[$t]['count'] += (int)($bRow['count'] ?? 0);
                $breakdown[$t]['total_amount'] += (float)($bRow['total'] ?? 0);
                if (($bRow['status'] ?? '') === 'paid') {
                    $breakdown[$t]['paid_amount'] += (float)($bRow['total'] ?? 0);
                }
            }
            $breakdown = array_values($breakdown);

            // Monthly trend (last 12 months)
            $monthly = $db->fetchAll("
                SELECT DATE_FORMAT(created_at, '%Y-%m') as month,
                       SUM(amount) as total,
                       SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END) as approved
                FROM mlm_commission_ledger
                WHERE beneficiary_user_id = ?{$tidSql}
                AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                ORDER BY month
            ", $params) ?: [];

            // Real-time preview (Phase 4 #8): this month's approved average
            // per commission row -> "2 more closes ≈ ₹X" estimate. Derived
            // from this user's own ledger only; labelled an estimate in UI.
            $monthRow = $db->fetchOne(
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

            // Clawbacks (negative ledger entries) - shown so an associate sees
            // deductions and risk, not just earnings.
            $clawback = [];
            try {
                $cbStmt = $db->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(amount),0) AS s
                                          FROM mlm_commission_ledger
                                         WHERE beneficiary_user_id = ? AND amount < 0" . $tidSql);
                $cbStmt->execute($params);
                $clawback = $cbStmt->fetch(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log('AssociateCommissionController clawback: ' . $e->getMessage());
            }

            $this->render('associate/commissions', [
                'page_title' => 'Commissions - Associate Portal',
                'page_description' => 'Track your commissions',
                'summary' => $summary,
                'by_type' => $byType,
                'recent' => $recent,
                'monthly' => $monthly,
                'projection' => $projection,
                // Keys the view actually reads.
                'commissions' => $recent,
                'total_earned' => (float)($summary['approved'] ?? 0) + (float)($summary['paid'] ?? 0),
                'total_pending' => (float)($summary['pending'] ?? 0),
                'breakdown' => $breakdown,
                'clawback_count' => (int)($clawback['c'] ?? 0),
                'clawback_amount' => (float)($clawback['s'] ?? 0),
            ], 'layouts/associate');
        } catch (\Throwable $e) {
            error_log('AssociateCommissionController error: ' . $e->getMessage());
            $this->render('associate/commissions', [
                'page_title' => 'Commissions',
                'summary' => [],
                'by_type' => [],
                'recent' => [],
                'monthly' => [],
            ], 'layouts/associate');
        }
    }

    /**
     * My commission disputes: list own + raise a new one.
     * Timeline comments live in commission_dispute_timeline (action 'commission:*').
     */
    public function disputes()
    {
        $this->requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $tid = TenantContext::getId();
        $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
        $db = \App\Core\Database\Database::getInstance();

        $mine = $db->fetchAll(
            "SELECT id, title, description, amount_claimed, status, resolution_note, created_at
             FROM commission_disputes WHERE raised_by = ?{$tidSql} ORDER BY created_at DESC LIMIT 50",
            array_merge([$userId], $tid > 1 ? [$tid] : [])
        ) ?: [];

        $timeline = [];
        if (!empty($mine)) {
            $ids = implode(',', array_map(static fn($d) => (int) $d['id'], $mine));
            $timeline = $db->fetchAll(
                "SELECT dispute_id, action, description, performed_by, created_at
                 FROM commission_dispute_timeline WHERE dispute_id IN ({$ids}) AND action LIKE 'commission:%'
                 ORDER BY created_at ASC LIMIT 200"
            ) ?: [];
        }

        $this->render('associate/disputes', [
            'page_title' => 'Commission Disputes',
            'disputes' => $mine,
            'timeline' => $timeline,
        ], 'layouts/associate');
    }

    public function raiseDispute()
    {
        $this->requireAuth();
        $this->validateCsrfOrFail();
        $userId = (int) $_SESSION['user_id'];
        $tid = (int) TenantContext::getId();
        $db = \App\Core\Database\Database::getInstance();

        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $amount = $_POST['amount_claimed'] ?? '';
        $ledgerId = (int) ($_POST['ledger_id'] ?? 0);

        if ($title === '' || $description === '') {
            $this->setFlash('error', 'Title and description are required.');
            $this->redirect('/associate/commission-disputes');
            return;
        }

        $db->insert('commission_disputes', [
            'tenant_id' => $tid,
            'raised_by' => $userId,
            'ledger_id' => $ledgerId > 0 ? $ledgerId : null,
            'title' => mb_substr($title, 0, 200),
            'description' => mb_substr($description, 0, 2000),
            'amount_claimed' => $amount === '' ? null : max(0.0, (float) $amount),
            'status' => 'open',
        ]);
        $idRow = $db->fetchOne("SELECT LAST_INSERT_ID() as id");
        $disputeId = (int) ($idRow['id'] ?? 0);
        if ($disputeId > 0) {
            try {
            $db->insert('commission_dispute_timeline', [
                'tenant_id' => $tid,
                'dispute_id' => $disputeId,
                'action' => 'commission:raised',
                'description' => mb_substr($title, 0, 500),
                'performed_by' => $userId,
            ]);
            } catch (\Throwable $e) {
                error_log('raiseDispute timeline insert failed: ' . $e->getMessage());
            }
        }

        $this->setFlash('success', 'Dispute raised — our team will review it.');
        $this->redirect('/associate/commission-disputes');
    }

    /**
     * Commission calculator
     */
    public function commissionCalculator()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        $result = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $db = \App\Core\Database\Database::getInstance();
                $tidSql = TenantContext::getId() > 1 ? " AND tenant_id = ?" : "";
                $params = TenantContext::getId() > 1 ? [TenantContext::getId()] : [];

                $saleAmount = (float)($_POST['sale_amount'] ?? 0);
                $plotArea = (float)($_POST['plot_area'] ?? 0);
                $plotPrice = (float)($_POST['plot_price'] ?? 0);
                $myRank = $_POST['my_rank'] ?? 'associate';

                if ($saleAmount <= 0) {
                    throw new Exception('Sale amount must be greater than 0');
                }

                // Get rank rate
                $stmt = $db->prepare("SELECT commission_rate AS rate FROM mlm_rank_slabs WHERE rank_slug = ?{$tidSql} LIMIT 1");
                $stmt->execute([$myRank]);
                $rank = $stmt->fetch(\PDO::FETCH_ASSOC);
                $myRate = $rank ? (float)$rank['rate'] : 5.0;

                // Get plan caps
                $capsStmt = $db->prepare("SELECT global_cap_pct, track_a_pct, track_b_pct, track_c_pct FROM mlm_commission_plans WHERE status = 'active'{$tidSql} ORDER BY version DESC LIMIT 1");
                $capsStmt->execute($params);
                $caps = $capsStmt->fetch(\PDO::FETCH_ASSOC) ?: [
                    'global_cap_pct' => 20,
                    'track_a_pct' => 15,
                    'track_b_pct' => 3,
                    'track_c_pct' => 2,
                ];

                // Direct commission (Track A equivalent)
                $directCommission = min($saleAmount * ($myRate / 100), $saleAmount * ($caps['track_a_pct'] / 100));

                // Team override estimate (simplified)
                $teamOverride = $saleAmount * 0.02; // 2% estimate

                // Milestone escrow (Track C)
                $escrow = $saleAmount * 0.02;

                $totalEstimated = $directCommission + $teamOverride + $escrow;

                $result = [
                    'sale_amount' => $saleAmount,
                    'my_rate' => $myRate,
                    'direct_commission' => round($directCommission, 2),
                    'team_override_est' => round($teamOverride, 2),
                    'escrow_est' => round($escrow, 2),
                    'total_estimated' => round($directCommission + $teamOverride + $escrow, 2),
                ];
            } catch (\Throwable $e) {
                error_log('Commission calculator error: ' . $e->getMessage());
            }
        }

        // Get rank options
        $db = \App\Core\Database\Database::getInstance();
        $tidSql = TenantContext::getId() > 1 ? " AND tenant_id = ?" : "";
        $params = TenantContext::getId() > 1 ? [TenantContext::getId()] : [];
        $ranks = $db->fetchAll("SELECT rank_slug, commission_rate AS rate FROM mlm_rank_slabs{$tidSql} ORDER BY min_gbv", $params) ?: [
            ['rank_slug' => 'associate', 'rate' => 5],
            ['rank_slug' => 'sr_associate', 'rate' => 7],
            ['rank_slug' => 'bdm', 'rate' => 10],
            ['rank_slug' => 'sr_bdm', 'rate' => 12],
            ['rank_slug' => 'vice_president', 'rate' => 15],
            ['rank_slug' => 'president', 'rate' => 18],
            ['rank_slug' => 'site_manager', 'rate' => 20],
        ];

        $this->render('associate/commission_calculator', [
            'page_title' => 'Commission Calculator - Associate Portal',
            'page_description' => 'Calculate your estimated commission',
            'result' => $result,
            'ranks' => $ranks,
        ], 'layouts/associate');
    }

    /**
     * Rank eligibility check
     */
    public function rankEligibility()
    {
        $this->requireAuth();
        $userId = $_SESSION['user_id'];
        $tid = TenantContext::getId();

        try {
            $db = \App\Core\Database\Database::getInstance();
            $tidSql = TenantContext::getId() > 1 ? " AND tenant_id = ?" : "";
            $params = [$userId];
            if (TenantContext::getId() > 1) $params[] = TenantContext::getId();

            // Get current rank and GBV from mlm_profiles
            $stmt = $db->prepare("SELECT current_level, lifetime_sales, direct_referrals, total_team_size FROM mlm_profiles WHERE user_id = ?{$tidSql} LIMIT 1");
            $stmt->execute($params);
            $profile = $stmt->fetch(\PDO::FETCH_ASSOC);

            $currentRank = $profile['current_level'] ?? 'associate';
            $gbv = (float)($profile['lifetime_sales'] ?? 0);
            $directLegs = (int)($profile['direct_referrals'] ?? 0);
            $teamSize = (int)($profile['total_team_size'] ?? 0);

            // Connect with CareerRewardService for live volume and qualification metrics
            try {
                $rewardService = new \App\Services\MLM\CareerRewardService();
                $rewardData = $rewardService->getAssociateRewardDashboard($userId);
                if (!empty($rewardData['user_rank_slug'])) {
                    $currentRank = $rewardData['user_rank_slug'];
                }
                if (isset($rewardData['team_sales_volume'])) {
                    $gbv = max($gbv, (float)$rewardData['team_sales_volume']);
                }
                if (isset($rewardData['direct_associates_count'])) {
                    $directLegs = max($directLegs, (int)$rewardData['direct_associates_count']);
                }
                if (!empty($rewardData['downline_user_ids'])) {
                    $teamSize = max($teamSize, count($rewardData['downline_user_ids']));
                }
            } catch (\Throwable $e) {
                error_log('CareerRewardService in rankEligibility: ' . $e->getMessage());
            }

            // Fetch official 7-tier benefits from mlm_rank_benefits
            $slabParams = array_slice($params, 1);
            $benefits = [];
            try {
                $benefits = $db->fetchAll("SELECT * FROM mlm_rank_benefits{$tidSql} ORDER BY rank_order ASC", $slabParams) ?: [];
            } catch (\Throwable $e) {
                error_log('mlm_rank_benefits lookup failed: ' . $e->getMessage());
            }

            $allRanks = [];
            if (!empty($benefits)) {
                $rankNameToSlug = [
                    'Ass.'          => 'associate',
                    'Sr. Ass.'      => 'sr_associate',
                    'BDM'           => 'bdm',
                    'Sr. BDM'       => 'sr_bdm',
                    'V.P.'          => 'vice_president',
                    'President'     => 'president',
                    'Site Manager'  => 'site_manager',
                ];
                foreach ($benefits as $b) {
                    $slug = $rankNameToSlug[$b['rank_name']] ?? strtolower(str_replace([' ', '.'], ['_', ''], $b['rank_name']));
                    $allRanks[] = [
                        'rank_slug'             => $slug,
                        'rank_name'             => $b['rank_name'],
                        'min_qualifying_volume' => (float)$b['min_qualifying_volume'],
                        'min_leg_count'         => (int)$b['min_leg_count'],
                        'direct_sale_pct'       => (float)$b['direct_sale_pct'],
                        'reward_item'           => $b['reward_item'] ?? '',
                    ];
                }
            } else {
                // Fallback to mlm_rank_slabs
                $slabs = $db->fetchAll("SELECT * FROM mlm_rank_slabs{$tidSql} ORDER BY min_gbv", $slabParams) ?: [];
                foreach ($slabs as $rank) {
                    $allRanks[] = [
                        'rank_slug'             => $rank['rank_slug'],
                        'rank_name'             => $rank['rank_name'] ?? $rank['rank_slug'],
                        'min_qualifying_volume' => (float)($rank['min_gbv'] ?? 0),
                        'min_leg_count'         => 0,
                        'direct_sale_pct'       => (float)($rank['commission_rate'] ?? 0),
                        'reward_item'           => '',
                    ];
                }
            }

            $nextRank = null;
            foreach ($allRanks as $rank) {
                if ((float)$rank['min_qualifying_volume'] > $gbv) {
                    $nextRank = $rank['rank_slug'];
                    break;
                }
            }

            // This-month commission volume for the monthly card
            $monthVol = 0.0;
            try {
                $mRow = $db->fetchOne("SELECT COALESCE(SUM(amount),0) AS v FROM mlm_commission_ledger WHERE beneficiary_user_id = ? AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())", [$userId]);
                $monthVol = (float)($mRow['v'] ?? 0);
            } catch (\Throwable $e) { error_log('Rank eligibility month volume: ' . $e->getMessage()); }

            $this->render('associate/rank_eligibility', [
                'page_title' => 'Rank Eligibility - Associate Portal',
                'page_description' => 'Check your rank progress',
                'current_rank' => $currentRank,
                'next_rank' => $nextRank,
                'all_ranks' => $allRanks,
                'lifetime_volume' => $gbv,
                'monthly_volume' => $monthVol,
                'direct_legs' => $directLegs,
                'team_size' => $teamSize,
            ], 'layouts/associate');
        } catch (\Throwable $e) {
            error_log('Rank eligibility error: ' . $e->getMessage());
            // Fail-soft: never blank the page — render with empty progress
            $this->render('associate/rank_eligibility', [
                'page_title' => 'Rank Eligibility - Associate Portal',
                'page_description' => 'Check your rank progress',
                'current_rank' => 'associate',
                'next_rank' => null,
                'all_ranks' => [],
                'lifetime_volume' => 0,
                'monthly_volume' => 0,
                'direct_legs' => 0,
                'team_size' => 0,
            ], 'layouts/associate');
        }
    }
}

