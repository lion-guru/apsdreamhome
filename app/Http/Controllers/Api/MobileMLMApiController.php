<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BaseController;
use App\Core\Security;
use PDO;
use App\Traits\TenantAwareTrait;

class MobileMLMApiController extends BaseController
{
    use TenantAwareTrait;
    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    public function getMlmSummary()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'User ID is required']);
                return;
            }
            $summary = $this->getMlmUserSummary($userId);
            echo json_encode(['success' => true, 'data' => $summary]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'MLM Summary API error');
        }
    }

    public function getMlmPayouts()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'User ID is required']);
                return;
            }
            $payouts = $this->getMlmPayoutHistory($userId);
            echo json_encode(['success' => true, 'data' => $payouts]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'MLM Payouts API error');
        }
    }

    public function getMlmIncentives()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'User ID is required']);
                return;
            }
            $incentives = $this->getMlmIncentiveDashboard($userId);
            echo json_encode(['success' => true, 'data' => $incentives]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'MLM Incentives API error');
        }
    }

    public function getPendingPayouts()
    {
        $this->setCorsHeaders();
        try {
            $pending = $this->getPendingMlmPayouts();
            echo json_encode(['success' => true, 'data' => $pending]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Pending Payouts API error');
        }
    }

    private function getMlmUserSummary($userId)
    {
        try {
            $summary = [
                'user_id' => $userId,
                'rank' => 'Customer',
                'total_team_size' => 0,
                'active_members' => 0,
                'inactive_members' => 0,
                'total_earnings' => 0,
                'pending_payouts' => 0,
                'paid_payouts' => 0,
                'direct_referrals' => 0,
                'binary_left' => 0,
                'binary_right' => 0,
                'matching_bonus' => 0,
                'rank_progress' => [],
            ];

            // Get rank
            $stmt = $this->db->prepare("SELECT current_level FROM mlm_profiles WHERE user_id = ?");
            $stmt->execute([$userId]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($profile) {
                $summary['rank'] = $profile['current_level'] ?? 'Customer';
            }

            // Get team size
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM mlm_referrals WHERE referrer_user_id = ?");
            $stmt->execute([$userId]);
            $summary['direct_referrals'] = (int)$stmt->fetchColumn();
            // Real descendant count via the referral service (was
            // initialized 0 and never computed, so the app dashboard
            // always showed a zero team).
            try {
                $netStats = (new \App\Services\ReferralService())->getNetworkStats($userId);
                $summary['total_team_size'] = (int)($netStats['total_team'] ?? $summary['direct_referrals']);
                $summary['active_members'] = (int)($netStats['active_members'] ?? 0);
            } catch (\Throwable $e) {
                $summary['total_team_size'] = $summary['direct_referrals'];
            }

            // Get earnings
            $stmt = $this->db->prepare("SELECT COALESCE(SUM(gross_amount), 0) FROM mlm_payouts WHERE associate_user_id = ?");
            $stmt->execute([$userId]);
            $summary['total_earnings'] = (float)$stmt->fetchColumn();

            $stmt = $this->db->prepare("SELECT COALESCE(SUM(gross_amount), 0) FROM mlm_payouts WHERE associate_user_id = ? AND status = 'pending'");
            $stmt->execute([$userId]);
            $summary['pending_payouts'] = (float)$stmt->fetchColumn();

            $stmt = $this->db->prepare("SELECT COALESCE(SUM(gross_amount), 0) FROM mlm_payouts WHERE associate_user_id = ? AND status = 'paid'");
            $stmt->execute([$userId]);
            $summary['paid_payouts'] = (float)$stmt->fetchColumn();

            // App-facing aliases (dashboard/payout screens read these keys).
            $summary['current_balance'] = $summary['pending_payouts'];
            $summary['total_referrals'] = $summary['direct_referrals'];

            return $summary;
        } catch (\Throwable $e) {
            error_log("[MobileMLMApiController] getMlmUserSummary error: " . $e->getMessage());
            return [
                'user_id' => $userId,
                'rank' => 'Customer',
                'total_team_size' => 0,
                'active_members' => 0,
                'inactive_members' => 0,
                'total_earnings' => 0,
                'pending_payouts' => 0,
                'paid_payouts' => 0,
                'direct_referrals' => 0,
                'binary_left' => 0,
                'binary_right' => 0,
                'matching_bonus' => 0,
                'rank_progress' => [],
            ];
        }
    }

    private function getMlmPayoutHistory($userId)
    {
        try {
            $stmt = $this->db->prepare("SELECT id, gross_amount AS amount, NULL AS level, payment_mode AS payment_method, status, paid_date AS processed_at, created_at FROM mlm_payouts WHERE associate_user_id = ? ORDER BY created_at DESC LIMIT 50");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("[MobileMLMApiController] getMlmPayoutHistory error: " . $e->getMessage());
            return [];
        }
    }

    private function getMlmIncentiveDashboard($userId)
    {
        try {
            $incentives = [
                'total_incentives' => 0,
                'paid_incentives' => 0,
                'pending_incentives' => 0,
                'recent_incentives' => [],
            ];

            $stmt = $this->db->prepare("SELECT COALESCE(SUM(gross_amount), 0) FROM mlm_payouts WHERE associate_user_id = ?");
            $stmt->execute([$userId]);
            $incentives['total_incentives'] = (float)$stmt->fetchColumn();

            $stmt = $this->db->prepare("SELECT COALESCE(SUM(gross_amount), 0) FROM mlm_payouts WHERE associate_user_id = ? AND status = 'paid'");
            $stmt->execute([$userId]);
            $incentives['paid_incentives'] = (float)$stmt->fetchColumn();

            $stmt = $this->db->prepare("SELECT COALESCE(SUM(gross_amount), 0) FROM mlm_payouts WHERE associate_user_id = ? AND status = 'pending'");
            $stmt->execute([$userId]);
            $incentives['pending_incentives'] = (float)$stmt->fetchColumn();

            return $incentives;
        } catch (\Throwable $e) {
            error_log("[MobileMLMApiController] getMlmIncentiveDashboard error: " . $e->getMessage());
            return [
                'total_incentives' => 0,
                'paid_incentives' => 0,
                'pending_incentives' => 0,
                'recent_incentives' => [],
            ];
        }
    }

    public function processPayouts()
    {
        $this->setCorsHeaders();
        try {
            $result = $this->processMlmPayouts();
            echo json_encode(['success' => true, 'message' => 'Payouts processed successfully', 'processed_count' => $result]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Process Payouts API error');
        }
    }

    private function getMlmNetworkTree($userId)
    {
        try {
            $stmt = $this->db->prepare("
                SELECT mr.referred_user_id as user_id, u.name, u.email, mr.created_at as joined_at
                FROM mlm_referrals mr
                LEFT JOIN users u ON u.id = mr.referred_user_id
                WHERE mr.referrer_user_id = ?
                ORDER BY mr.created_at DESC
            ");
            $stmt->execute([$userId]);
            $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'user_id' => $userId,
                'total_referrals' => count($members),
                'members' => $members,
            ];
        } catch (\Throwable $e) {
            error_log("[MobileMLMApiController] getMlmNetworkTree error: " . $e->getMessage());
            return ['user_id' => $userId, 'total_referrals' => 0, 'members' => []];
        }
    }

    private function getMlmBusinessBreakdown($userId)
    {
        try {
            $breakdown = [
                'total_payouts' => 0,
                'paid_amount' => 0,
                'pending_amount' => 0,
                'by_status' => [],
                'recent_payouts' => [],
            ];

            $stmt = $this->db->prepare("SELECT status, COUNT(*) as count, COALESCE(SUM(gross_amount), 0) as total FROM mlm_payouts WHERE associate_user_id = ? GROUP BY status");
            $stmt->execute([$userId]);
            $byStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $breakdown['by_status'] = $byStatus;

            foreach ($byStatus as $row) {
                $breakdown['total_payouts'] += $row['total'];
                if ($row['status'] === 'paid') $breakdown['paid_amount'] = $row['total'];
                if ($row['status'] === 'pending') $breakdown['pending_amount'] = $row['total'];
            }

            $stmt = $this->db->prepare("SELECT id, gross_amount, status, created_at FROM mlm_payouts WHERE associate_user_id = ? ORDER BY created_at DESC LIMIT 10");
            $stmt->execute([$userId]);
            $breakdown['recent_payouts'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return $breakdown;
        } catch (\Throwable $e) {
            error_log("[MobileMLMApiController] getMlmBusinessBreakdown error: " . $e->getMessage());
            return ['total_payouts' => 0, 'paid_amount' => 0, 'pending_amount' => 0, 'by_status' => [], 'recent_payouts' => []];
        }
    }

    public function getGenealogy()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'User ID is required']);
                return;
            }
            $tree = $this->getMlmNetworkTree($userId);
            echo json_encode(['success' => true, 'data' => $tree]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Genealogy API error');
        }
    }

    public function getBusinessBreakdown()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'User ID is required']);
                return;
            }
            $breakdown = $this->getMlmBusinessBreakdown($userId);
            echo json_encode(['success' => true, 'data' => $breakdown]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Business Breakdown API error');
        }
    }

    public function getMyTeam()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);

        if (!$userId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'User ID required']);
            return;
        }

        try {
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
            $offset = ($page - 1) * $limit;

            $totalStmt = $this->db->prepare("SELECT COUNT(*) FROM mlm_network_tree WHERE parent_id = ?");
            $totalStmt->execute([$userId]);
            $total = (int)$totalStmt->fetchColumn();

            $directSql = "SELECT nt.associate_id, u.name, u.email, u.phone, u.profile_image, nt.level, nt.created_at as joined_at
                FROM mlm_network_tree nt
                JOIN users u ON u.id = nt.associate_id
                WHERE nt.parent_id = ?
                ORDER BY nt.created_at DESC
                LIMIT ? OFFSET ?";
            $directReferrals = $this->db->fetchAll($directSql, [$userId, $limit, $offset]) ?? [];

            $mlmService = new \App\Services\MLMNetworkService();
            $teamSize = $mlmService->getTeamSize($userId);
            $directCount = $mlmService->getDirectCount($userId);
            $activeCount = (int)$this->db->fetchOne("SELECT COUNT(*) as cnt FROM mlm_network_tree nt JOIN users u ON u.id = nt.associate_id WHERE nt.parent_id = ? AND u.status = 'active'", [$userId])['cnt'] ?? 0;
            $inactiveCount = (int)$this->db->fetchOne("SELECT COUNT(*) as cnt FROM mlm_network_tree nt JOIN users u ON u.id = nt.associate_id WHERE nt.parent_id = ? AND u.status != 'active'", [$userId])['cnt'] ?? 0;
            $recentCount = (int)$this->db->fetchOne("SELECT COUNT(*) as cnt FROM mlm_network_tree WHERE parent_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)", [$userId])['cnt'] ?? 0;
            $totalBusiness = (float)$this->db->fetchOne("SELECT COALESCE(SUM(pb.total_plot_value), 0) as total_business FROM plot_bookings pb WHERE pb.associate_id IN (SELECT nt.associate_id FROM mlm_network_tree nt WHERE nt.parent_id = ?)", [$userId])['total_business'] ?? 0;

            echo json_encode([
                'success' => true,
                'data' => [
                    'direct_referrals' => $directReferrals,
                    'stats' => [
                        'total_team_size' => $teamSize,
                        'direct_referrals' => $directCount,
                        'active_members' => $activeCount,
                        'inactive_members' => $inactiveCount,
                        'recent_joinings_30d' => $recentCount,
                        'total_team_business' => $totalBusiness
                    ],
                    'pagination' => ['page' => $page, 'limit' => $limit, 'total' => $total, 'pages' => (int)ceil($total / $limit)]
                ]
            ]);
        } catch (\Throwable $e) {
            error_log("[MobileMLMApiController] exception: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Internal server error']);
        }
    }

    public static function getPendingPayoutsData($db, $userId)
    {
        $stmt = $db->prepare("SELECT id, gross_amount, status, created_at FROM mlm_payouts WHERE associate_user_id = ? AND status = 'pending' ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function processPayoutsAction($db, $userId, $paymentMethod)
    {
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("SELECT id FROM mlm_payouts WHERE associate_user_id = ? AND status = 'pending' ORDER BY created_at ASC FOR UPDATE");
            $stmt->execute([$userId]);
            $payouts = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($payouts as $payout) {
                $stmt = $db->prepare("UPDATE mlm_payouts SET status = 'processing', payment_mode = ? WHERE id = ?");
                $stmt->execute([$paymentMethod, $payout['id']]);
            }

            $db->commit();
            return count($payouts);
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public static function getPayoutHistoryData($db, $userId)
    {
        $stmt = $db->prepare("SELECT id, gross_amount, status, payment_mode, created_at FROM mlm_payouts WHERE associate_user_id = ? ORDER BY created_at DESC LIMIT 100");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function trackReferral()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            // S765: the client used to be able to send any `user_id` here and
            // attribute a referral to another account (IDOR). The Bearer token
            // is the only trusted identity — never read user_id from the body.
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $referralCode = \App\Core\Security::sanitize($input['referral_code'] ?? '');
            $source = \App\Core\Security::sanitize($input['source'] ?? 'mobile');

            if (!$userId || empty($referralCode)) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication and referral code are required']);
                return;
            }

            $result = $this->trackReferralData($userId, $referralCode, $source);
            echo json_encode(['success' => true, 'message' => 'Referral tracked', 'data' => $result]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Track Referral API error');
        }
    }

    public function punchIn()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $location = \App\Core\Security::sanitize($input['location'] ?? '');
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $stmt = $this->db->prepare("INSERT INTO attendance (user_id, punch_in_time, punch_in_location, punch_in_ip, date, created_at) VALUES (?, NOW(), ?, ?, CURDATE(), NOW())");
            $stmt->execute([$userId, $location, $ip]);
            echo json_encode(['success' => true, 'message' => 'Punched in successfully']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Punch In API error');
        }
    }

    public function punchOut()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $stmt = $this->db->prepare("SELECT id FROM attendance WHERE user_id = ? AND date = CURDATE() AND punch_out_time IS NULL ORDER BY punch_in_time DESC LIMIT 1");
            $stmt->execute([$userId]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$record) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'No active punch-in found']);
                return;
            }

            $stmt = $this->db->prepare("UPDATE attendance SET punch_out_time = NOW(), updated_at = NOW() WHERE id = ?");
            $stmt->execute([$record['id']]);
            echo json_encode(['success' => true, 'message' => 'Punched out successfully']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Punch Out API error');
        }
    }

    public function attendanceStatus()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $stmt = $this->db->prepare("SELECT * FROM attendance WHERE user_id = ? AND date = CURDATE() ORDER BY punch_in_time DESC LIMIT 1");
            $stmt->execute([$userId]);
            $status = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $status]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Attendance Status API error');
        }
    }

    private function trackReferralData($userId, $referralCode, $source)
    {
        $stmt = $this->db->prepare("SELECT id, name FROM users WHERE referral_code = ? LIMIT 1");
        $stmt->execute([$referralCode]);
        $referrer = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$referrer) {
            return ['status' => 'error', 'message' => 'Invalid referral code'];
        }

        $stmt = $this->db->prepare("INSERT INTO referral_tracking (referrer_id, referred_user_id, source, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$referrer['id'], $userId, $source]);

        return ['status' => 'success', 'referrer_id' => $referrer['id'], 'referrer_name' => $referrer['name']];
    }

    public function getRankProgress()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);

        if (!$userId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'User ID required']);
            return;
        }

        try {
            // Rank thresholds come from mlm_ranks (min_gbv) — the same
            // table the commission engine uses. Previously hardcoded
            // fantasy thresholds (Rs25k sales to Sr. Associate vs the
            // real Rs10L GBV in mlm_ranks) drove this progress.
            $rankRows = [];
            try {
                $rankRows = $this->db->fetchAll("SELECT rank_name, min_gbv FROM mlm_ranks ORDER BY min_gbv ASC") ?: [];
            } catch (\Throwable $e) {
                $rankRows = [];
            }

            $slugify = static function ($v) {
                $v = strtolower(trim((string)$v));
                $v = str_replace(['_', '.'], ' ', $v);
                return preg_replace('/\s+/', ' ', $v) ?? $v;
            };

            $profile = $this->db->fetchOne("SELECT current_level, lifetime_sales as total_sales, total_commission FROM mlm_profiles WHERE user_id = ?", [$userId]);

            if (!$profile) {
                // No MLM profile yet: app must NOT render this as the top
                // rank. has_profile=false + explicit null next_rank let
                // the client show a neutral "program not activated" state.
                echo json_encode([
                    'success' => true,
                    'data' => [
                        'has_profile' => false,
                        'current_rank' => $rankRows[0]['rank_name'] ?? 'Associate',
                        'next_rank' => null,
                        'overall_progress_pct' => 0,
                        'total_sales' => 0,
                        'total_commission' => 0,
                        'direct_count' => 0,
                    ],
                ]);
                return;
            }

            $currentRankLabel = (string)($profile['current_level'] ?? 'associate');
            $totalSales = (float)($profile['total_sales'] ?? 0);
            $totalCommission = (float)($profile['total_commission'] ?? 0);

            $currentIndex = null;
            foreach ($rankRows as $i => $r) {
                if ($slugify($r['rank_name']) === $slugify($currentRankLabel)) {
                    $currentIndex = $i;
                    break;
                }
            }
            if ($currentIndex === null) {
                // GBV-derived fallback: highest rank whose threshold is met.
                $currentIndex = 0;
                foreach ($rankRows as $i => $r) {
                    if ((float)$r['min_gbv'] <= $totalSales) {
                        $currentIndex = $i;
                    }
                }
            }

            $currentRankName = $rankRows[$currentIndex]['rank_name'] ?? $currentRankLabel;
            $nextRankRow = $rankRows[$currentIndex + 1] ?? null;

            $progress = [
                'has_profile' => true,
                'current_rank' => $currentRankName,
                'total_sales' => $totalSales,
                'total_commission' => $totalCommission,
                'direct_count' => (int)($this->db->fetchOne("SELECT COUNT(*) FROM mlm_network_tree WHERE parent_id = ?", [$userId])['COUNT(*)'] ?? 0),
                'next_rank' => $nextRankRow['rank_name'] ?? null,
            ];

            if ($nextRankRow) {
                $need = (float)$nextRankRow['min_gbv'];
                $pct = $need > 0 ? min(100, ($totalSales / $need) * 100) : 100;
                $progress['next_rank_thresholds'] = ['sales' => $need, 'min_gbv' => $need];
                $progress['sales_progress_pct'] = round($pct, 1);
                $progress['overall_progress_pct'] = round($pct, 1);
                $progress['sales_remaining'] = max(0, $need - $totalSales);
            } else {
                $progress['next_rank_thresholds'] = null;
                $progress['sales_progress_pct'] = 100;
                $progress['overall_progress_pct'] = 100;
                $progress['sales_remaining'] = 0;
            }

            echo json_encode(['success' => true, 'data' => $progress]);
        } catch (\Throwable $e) {
            error_log("[MobileApiController] exception: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Internal server error']);
        }
    }

    public function requestPayout()
    {
        $this->setCorsHeaders();
        // Token identity only (a body user_id would be spoofable). The
        // app sends JSON; $_POST-only reading made every mobile request
        // arrive with amount 0 and fail.
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Authentication required']);
            return;
        }
        $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
        if (!is_array($input)) {
            $input = $_POST;
        }
        $amount = (float)($input['amount'] ?? 0);
        $remarks = \App\Core\Security::sanitize((string)($input['remarks'] ?? 'Mobile app request'));

        if ($amount <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid request parameters']);
            return;
        }

        try {
            // Check if user has enough pending balance
            $check = $this->db->fetchOne("SELECT SUM(amount) FROM mlm_commission_ledger WHERE beneficiary_user_id = ? AND status = 'pending'", [$userId]);
            $pending = $check[0] ?? 0;

            if ($amount > $pending) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Requested amount exceeds pending balance (₹' . $pending . ')']);
                return;
            }

            $reqTid = (int)$this->tenantId();
            if ($reqTid < 1) {
                $reqTid = 1;
            }
            $sql = "INSERT INTO mlm_payout_requests (user_id, amount, status, remarks, tenant_id) VALUES (?, ?, 'pending', ?, ?)";
            $this->db->query($sql, [$userId, $amount, $remarks, $reqTid]);
            $requestId = (int)$this->db->lastInsertId();

            // Notify finance/admins (no web desk reads the queue table
            // yet — the bell is the safety net so requests can't rot).
            try {
                $nStmt = $this->db->prepare(
                    "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, created_at)
                     SELECT ?, u.id, 'payout_request', 'Payout requested', ?, 'admin', 'high', ?, 'payout_request', NOW()
                     FROM users u
                     WHERE u.tenant_id = ? AND u.status = 'active' AND u.role IN ('admin', 'super_admin')"
                );
                $nStmt->execute([$reqTid, '₹' . number_format($amount, 2) . ' payout requested by user #' . $userId . ' (request #' . $requestId . ').', $requestId, $reqTid]);
            } catch (\Throwable $e) {
                error_log('[requestPayout] notify failed: ' . $e->getMessage());
            }

            echo json_encode(['success' => true, 'message' => 'Payout request submitted successfully']);
        } catch (\Throwable $e) {
            error_log("[MobileApiController] exception: " . $e->getMessage());

            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Internal server error']);
        }
    }

    public function processMlmSale() {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }
        $input = json_decode(file_get_contents('php://input'), true);
        $saleAmount = (float)($input['sale_amount'] ?? 0);
        $plotId = (int)($input['plot_id'] ?? 0);

        // Validate input
        if ($saleAmount <= 0 || !$plotId) {
            http_response_code(400); echo json_encode(['success'=>false,'error'=>'Sale amount and plot ID required']); return;
        }
        if ($saleAmount > 100000000) {
            http_response_code(400); echo json_encode(['success'=>false,'error'=>'Invalid sale amount']); return;
        }
        try {
            $tid = (int)$this->tenantId();
            $commissionPct = 5.00;
            $commissionAmt = $saleAmount * ($commissionPct / 100);
            $stmt = $this->db->prepare("INSERT INTO mlm_commission_ledger (beneficiary_user_id, source_user_id, commission_type, amount, sale_amount, commission_percentage, status, notes, tenant_id, created_at) VALUES (?, ?, 'direct_sale', ?, ?, ?, 'pending', 'Mobile app sale submission', ?, NOW())");
            $stmt->execute([$userId, $userId, $commissionAmt, $saleAmount, $commissionPct, $tid]);
            echo json_encode(['success'=>true,'message'=>'Sale submitted for commission processing','commission_estimate'=>round($saleAmount * 0.05, 2)]);
        } catch (\Throwable $e) {
            error_log('MobileMLMApiController::processMlmSale error: ' . $e->getMessage());
            http_response_code(500); echo json_encode(['success'=>false,'error'=>'Internal server error']);
        }
    }

    public function upgradeMlmRank() {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

        // Self-service rank mutation is not allowed. Rank promotion must be evaluated
        // by admin/rank-engine against real eligibility. We record a review request for admins.
        try {
            $stmt = $this->db->prepare("SELECT id, name, phone, role FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $profileStmt = $this->db->prepare("SELECT current_level, total_commission, total_team_size, direct_referrals, lifetime_sales FROM mlm_profiles WHERE user_id = ? LIMIT 1");
            $profileStmt->execute([$userId]);
            $profile = $profileStmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $currentRank = (string)($profile['current_level'] ?? 'associate');
            $ranks = ['associate','sr_associate','bdm','sr_bdm','vice_president','president','site_manager'];
            $idx = array_search($currentRank, $ranks, true);
            $nextRank = ($idx !== false && $idx < count($ranks) - 1) ? $ranks[$idx + 1] : null;

            $title = 'MLM Rank Review Request';
            $description = 'Mobile user requested rank review (no auto-promotion applied).'
                . ' User ID: ' . $userId
                . ', Name: ' . (string)($user['name'] ?? '')
                . ', Phone: ' . (string)($user['phone'] ?? '')
                . ', Current rank: ' . $currentRank
                . ', Requested next rank: ' . ($nextRank ?? 'n/a')
                . ', Lifetime sales: ' . (string)($profile['lifetime_sales'] ?? '0')
                . ', Team size: ' . (string)($profile['total_team_size'] ?? '0')
                . ', Direct referrals: ' . (string)($profile['direct_referrals'] ?? '0')
                . '. Review in Admin > MLM > Ranks / Associate Ranks. No rank was changed automatically.';

            $requestId = null;
            try {
                $dept = new \App\Services\DepartmentRequestService();
                $result = $dept->submitRequest([
                    'department_id' => 6, // HR/people approvals queue; also visible in admin department-requests dashboard
                    'title' => $title,
                    'description' => $description,
                    'priority' => 'medium',
                    'requester_id' => $userId,
                    'requester_role' => (string)($user['role'] ?? 'associate'),
                    'requester_name' => (string)($user['name'] ?? 'Mobile User'),
                ]);
                if (!empty($result['success'])) {
                    $requestId = $result['request_id'] ?? null;
                }
            } catch (\Throwable $e) {
                error_log('MobileMLMApiController::upgradeMlmRank request log failed: ' . $e->getMessage());
            }

            http_response_code(202);
            echo json_encode([
                'success' => true,
                'status' => 'pending_review',
                'message' => 'Rank review request submitted. Admin can review it in Department Requests / MLM Ranks. No rank was changed automatically.',
                'current_rank' => $currentRank,
                'requested_next_rank' => $nextRank,
                'request_id' => $requestId,
            ]);
            return;
        } catch (\Throwable $e) {
            error_log('MobileMLMApiController::upgradeMlmRank error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Unable to submit rank review request right now.']);
            return;
        }
    }

    public function getForm16() {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }
        try {
            $year = (int)($_GET['year'] ?? date('Y'));
            // Ledger has no TDS column; TDS is deducted at payout-batch level. Report gross commission here.
            $stmt = $this->db->prepare("SELECT SUM(amount) as total_commission FROM mlm_commission_ledger WHERE beneficiary_user_id = ? AND YEAR(created_at) = ? AND status IN ('approved','paid')");
            $stmt->execute([$userId, $year]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
            $gross = (float)($data['total_commission'] ?? 0);
            // Pull actual TDS from payout batches linked to this user's ledger entries, if any
            $tds = 0.0;
            try {
                $t = $this->db->prepare("SELECT COALESCE(SUM(pe.tds_amount),0) as tds FROM payout_entries pe WHERE pe.beneficiary_user_id = ? AND YEAR(pe.created_at) = ?");
                $t->execute([$userId, $year]);
                $tds = (float)($t->fetch(PDO::FETCH_ASSOC)['tds'] ?? 0);
            } catch (\Throwable $e) { $tds = 0.0; }
            echo json_encode(['success'=>true,'data'=>[
                'financial_year' => "$year-" . ($year + 1),
                'total_commission' => $gross,
                'tds_deducted' => $tds,
                'net_payout' => $gross - $tds,
            ]]);
        } catch (\Throwable $e) {
            $year = (int)($_GET['year'] ?? date('Y'));
            echo json_encode(['success'=>true,'data'=>['financial_year'=>"$year-".($year+1),'total_commission'=>0,'tds_deducted'=>0,'net_payout'=>0]]);
        }
    }

    public function getTaxSummary() {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }
        try {
            $stmt = $this->db->prepare("SELECT commission_type, SUM(amount) as total FROM mlm_commission_ledger WHERE beneficiary_user_id = ? AND status IN ('approved','paid') GROUP BY commission_type");
            $stmt->execute([$userId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $totalTds = 0.0;
            try {
                $t = $this->db->prepare("SELECT COALESCE(SUM(tds_amount),0) as total_tds FROM payout_entries WHERE beneficiary_user_id = ?");
                $t->execute([$userId]);
                $totalTds = (float)($t->fetch(PDO::FETCH_ASSOC)['total_tds'] ?? 0);
            } catch (\Throwable $e) { $totalTds = 0.0; }
            echo json_encode(['success'=>true,'data'=>[
                'breakdown' => $rows,
                'total_tds' => $totalTds,
                'total_commission' => array_sum(array_column($rows, 'total')),
            ]]);
        } catch (\Throwable $e) {
            echo json_encode(['success'=>true,'data'=>['breakdown'=>[],'total_tds'=>0,'total_commission'=>0]]);
        }
    }

    public function getIncentiveSummary()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Unauthorized']); return; }
        try {
            $service = new \App\Services\MLM\SalaryIncentiveService($this->db->getConnection());
            $summary = $service->checkSalaryIncentiveEligibility($userId);
            echo json_encode(['success'=>true,'data'=>$summary]);
        } catch (\Throwable $e) {
            echo json_encode(['success'=>false,'error'=>'Failed to get incentive summary']);
        }
    }

    public function getMonthlyTargets()
    {
        $this->setCorsHeaders();
        try {
            $service = new \App\Services\MLM\SalaryIncentiveService($this->db->getConnection());
            echo json_encode(['success'=>true,'data'=>$service->getSalaryTiers()]);
        } catch (\Throwable $e) {
            echo json_encode(['success'=>false,'error'=>'Failed to get targets']);
        }
    }

    public function listPackages()
    {
        $this->setCorsHeaders();
        try {
            $engine = new \App\Services\MlmInvestmentEngine();
            echo json_encode(['success'=>true,'data'=>$engine->listPackages()]);
        } catch (\Throwable $e) {
            echo json_encode(['success'=>false,'error'=>'Failed to list packages']);
        }
    }

    public function purchasePackage()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Unauthorized']); return; }
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $packageId = (int)($input['package_id'] ?? 0);
            if (!$packageId) { echo json_encode(['success'=>false,'error'=>'package_id required']); return; }
            $engine = new \App\Services\MlmInvestmentEngine();
            $result = $engine->processJoiningPackage($packageId, $userId, [
                'payment_method' => $input['payment_method'] ?? null,
                'payment_reference' => $input['payment_reference'] ?? null,
            ]);
            echo json_encode($result);
        } catch (\Throwable $e) {
            echo json_encode(['success'=>false,'error'=>'Failed to purchase package']);
        }
    }

    public function getGoals()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Unauthorized']); return; }
        try {
            $service = new \App\Services\EngagementService();
            $goals = $service->getGoals(['user_id'=>$userId], 20);
            echo json_encode(['success'=>true,'data'=>$goals]);
        } catch (\Throwable $e) {
            echo json_encode(['success'=>false,'error'=>'Failed to get goals']);
        }
    }

    public function getLeaderboard($metricType = 'sales')
    {
        $this->setCorsHeaders();
        try {
            $service = new \App\Services\EngagementService();
            $leaderboard = $service->getLeaderboardSnapshot($metricType);
            echo json_encode(['success'=>true,'data'=>$leaderboard]);
        } catch (\Throwable $e) {
            echo json_encode(['success'=>false,'error'=>'Failed to get leaderboard']);
        }
    }

    public function getFormData($type = 'colonies')
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Unauthorized']); return; }
        try {
            $service = new \App\Services\FormSelectDataService();
            switch ($type) {
                case 'colonies': $data = $service->getColonies(); break;
                case 'properties': $data = $service->getProperties(); break;
                case 'plots': $data = $service->getPlots(); break;
                case 'states': $data = $service->getStates(); break;
                case 'districts': $data = $service->getDistricts(); break;
                case 'customers': $data = $service->getCustomers(); break;
                case 'associates': $data = $service->getAssociates(); break;
                case 'agents': $data = $service->getAgents(); break;
                case 'employees': $data = $service->getEmployees(); break;
                default: $data = [];
            }
            echo json_encode(['success'=>true,'data'=>$data]);
        } catch (\Throwable $e) {
            echo json_encode(['success'=>false,'error'=>'Failed to get form data']);
        }
    }

    private function getPendingMlmPayouts(): array
    {
        $tid = (int)$this->tenantId();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        $role = strtolower((string)($GLOBALS['api_user_role'] ?? ''));
        $isAdmin = in_array($role, ['admin', 'super_admin', 'superadmin'], true);

        $sql = "SELECT id, associate_id, associate_user_id, gross_amount, tds_amount, net_amount, payment_mode, status, created_at
                FROM mlm_payouts WHERE status = 'pending'";
        $params = [];
        if ($tid > 1) {
            $sql .= " AND tenant_id = ?";
            $params[] = $tid;
        }
        if (!$isAdmin) {
            $sql .= " AND associate_user_id = ?";
            $params[] = $userId;
        }
        $sql .= " ORDER BY id DESC LIMIT 100";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function processMlmPayouts(): int
    {
        $role = strtolower((string)($GLOBALS['api_user_role'] ?? ''));
        if (!in_array($role, ['admin', 'super_admin', 'superadmin'], true)) {
            throw new \RuntimeException('Admin access required to process payouts');
        }
        $tid = (int)$this->tenantId();
        $adminId = (int)($GLOBALS['api_user_id'] ?? 0);
        $sql = "UPDATE mlm_payouts SET status = 'processing', processed_by = ?, updated_at = NOW() WHERE status = 'pending'";
        $params = [$adminId ?: null];
        if ($tid > 1) {
            $sql .= " AND tenant_id = ?";
            $params[] = $tid;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }
}
