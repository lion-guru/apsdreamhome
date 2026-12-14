<?php
// Admin AI Morning Brief — Daily Sales Director morning dashboard.
// Surfaces the 10 highest-value actions for today:
//   - Top 5 leads to call today (highest lead_score, contact today)
//   - Site visits today (and overdue confirmation)
//   - Closed_won leads awaiting booking
//   - Cold leads > 7 days silent ready for re-engagement
// Read-only queries; all requires admin role.

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\AdminController;
use App\Services\AI\DemandForecastService;
use App\Services\AI\LeadChurnPredictionService;
use App\Services\AI\SmartLeadAssignmentService;

class AiMorningBriefController extends AdminController
{
    public function index()
    {
        $this->requireAdmin();

        $tid = 1;
        $today = date('Y-m-d');

        // ── 1. Top 5 hot new leads (highest lead_score) ──
        $topLeads = [];
        try {
            $topLeads = $this->db->fetchAll(
                "SELECT id, name, phone, source, status, lead_score, assigned_to, DATE_FORMAT(COALESCE(first_response_at, created_at), '%d %b') AS last_contact
                 FROM leads
                 WHERE status NOT IN ('closed_won','closed_lost','converted')
                   AND deleted_at IS NULL
                 ORDER BY lead_score DESC, id DESC
                 LIMIT 5"
            );
        } catch (\Throwable $e) { error_log('AiMorningBrief topLeads: ' . $e->getMessage()); }

        // ── 2. Site visits today ──
        $todayVisits = [];
        try {
            $todayVisits = $this->db->fetchAll(
                "SELECT sv.id, sv.colony_id, sv.visitor_name, sv.visitor_phone, sv.visit_time, sv.status, sv.assigned_to,
                        COALESCE(c.name, CONCAT('Colony #', IFNULL(sv.colony_id, '?'))) AS colony_name,
                        u.name AS owner_name
                 FROM site_visits sv
                 LEFT JOIN colonies c ON c.id = sv.colony_id
                 LEFT JOIN users u ON u.id = sv.assigned_to
                 WHERE sv.visit_date = ?
                 ORDER BY sv.visit_time ASC",
                [$today]
            );
        } catch (\Throwable $e) { error_log('AiMorningBrief todayVisits: ' . $e->getMessage()); }

        // ── 2b. Past-date scheduled visits (stale follow-up black hole) ──
        // Scheduled visits whose date already passed never auto-expire;
        // surface the count so ops can chase/close them (audit 2026-12-12).
        $pastDateVisits = 0;
        try {
            $pastDateVisits = (int) ($this->db->fetchOne(
                "SELECT COUNT(*) AS cnt FROM site_visits WHERE status = 'scheduled' AND visit_date < ?",
                [$today]
            )['cnt'] ?? 0);
        } catch (\Throwable $e) { error_log('AiMorningBrief pastDateVisits: ' . $e->getMessage()); }

        // ── 2c. Stale pending payment receipts (verification queue ageing) ──
        // Manual UPI/bank references stay 'pending' until accounts verify
        // them against the bank statement; anything older than 7 days is
        // surfaced so the queue cannot silently rot (audit 2026-12-12).
        $staleReceipts = 0;
        try {
            $staleReceipts = (int) ($this->db->fetchOne(
                "SELECT COUNT(*) AS cnt FROM booking_payment_receipts WHERE status = 'pending' AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)"
            )['cnt'] ?? 0);
        } catch (\Throwable $e) { error_log('AiMorningBrief staleReceipts: ' . $e->getMessage()); }

        // ── 2d. Open resident grievances older than 7 days ──
        // Township grievances (water/road/lighting/drainage...) that stay
        // open/in_progress for over a week are surfaced so the queue cannot
        // silently rot (audit 2026-12-13). Count-only.
        $staleGrievances = 0;
        try {
            $staleGrievances = (int) ($this->db->fetchOne(
                "SELECT COUNT(*) AS cnt FROM township_resident_grievances WHERE status NOT IN ('closed','resolved') AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)"
            )['cnt'] ?? 0);
        } catch (\Throwable $e) { error_log('AiMorningBrief staleGrievances: ' . $e->getMessage()); }

        // ── 2e. Installments past due date but still 'pending' ──
        // The overdue flag is not flipped automatically (live: only 1 row
        // carries status='overdue' while 22 pending rows sit past their due
        // date), so anything keyed on status='overdue' misses them. Surface
        // the count daily; flipping statuses stays an owner-ordered job.
        $pastDuePending = 0;
        try {
            $pastDuePending = (int) ($this->db->fetchOne(
                "SELECT COUNT(*) AS cnt FROM booking_payment_schedules WHERE status = 'pending' AND due_date < ?",
                [$today]
            )['cnt'] ?? 0);
        } catch (\Throwable $e) { error_log('AiMorningBrief pastDuePending: ' . $e->getMessage()); }

        // ── 2f. Team accounts with KYC still pending ──
        // Associates/agents cannot properly activate or earn with KYC
        // pending, so the count for the earning roles is surfaced daily
        // (audit 2026-12-13; live 30 = associate 25, agent 2, senior
        // associate/team lead/senior agent 1 each). Count-only.
        $teamKycPending = 0;
        try {
            $teamKycPending = (int) ($this->db->fetchOne(
                "SELECT COUNT(*) AS cnt FROM users WHERE kyc_status = 'pending' AND role IN ('associate','senior_associate','agent','senior_agent','associate_team_lead')"
            )['cnt'] ?? 0);
        } catch (\Throwable $e) { error_log('AiMorningBrief teamKycPending: ' . $e->getMessage()); }

        // ── 2g. Dormant team accounts (active, no login in 30 days) ──
        // Definition: active earning-role accounts whose last_login_at is
        // NULL (never logged in / pre-tracking) or older than 30 days.
        // The stamp is now written by ApiAuthService::login (2026-12-14,
        // mirroring AuthService::updateLastLogin) — before that mobile
        // logins never stamped, so counts shrink as real logins land.
        // test_login dev-bypass logins do not stamp (dev only).
        $dormantTeam = 0;
        try {
            $dormantTeam = (int) ($this->db->fetchOne(
                "SELECT COUNT(*) AS cnt FROM users WHERE status = 'active' AND role IN ('associate','senior_associate','agent','senior_agent','associate_team_lead') AND (last_login_at IS NULL OR last_login_at < DATE_SUB(NOW(), INTERVAL 30 DAY))"
            )['cnt'] ?? 0);
        } catch (\Throwable $e) { error_log('AiMorningBrief dormantTeam: ' . $e->getMessage()); }

        // ── 2h. Mobile web page views, last 30 days ──
        // Device class from the UA stored on visitor_sessions (same
        // CASE as UserInsightsController::deviceSplit — keep in sync).
        // Unknown-UA sessions (probes/bots) are excluded, never guessed.
        $webMobile30d = 0;
        try {
            $webMobile30d = (int) ($this->db->fetchOne(
                "SELECT COUNT(*) AS cnt FROM visitor_page_views v
                  LEFT JOIN (SELECT session_id, MAX(user_agent) AS ua FROM visitor_sessions GROUP BY session_id) u
                    ON u.session_id = v.session_id
                 WHERE v.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                   AND (u.ua LIKE '%Mobile%' OR u.ua LIKE '%Android%' OR u.ua LIKE '%iPhone%' OR u.ua LIKE '%iPod%')
                   AND u.ua NOT LIKE '%iPad%' AND u.ua NOT LIKE '%Tablet%'"
            )['cnt'] ?? 0);
        } catch (\Throwable $e) { error_log('AiMorningBrief webMobile30d: ' . $e->getMessage()); }

        // ── 3. Closed_won leads awaiting booking (lost in pipeline) ──
        $closedNotBooked = [];
        try {
            $closedNotBooked = $this->db->fetchAll(
                "SELECT l.id, l.name, l.phone, l.source, l.lead_score, l.created_at,
                        u.name AS owner_name
                 FROM leads l
                 LEFT JOIN users u ON u.id = l.assigned_to
                 LEFT JOIN plot_bookings pb ON pb.lead_id = l.id
                 WHERE l.status = 'closed_won'
                   AND l.deleted_at IS NULL
                   AND (pb.id IS NULL OR pb.id = 0)
                 ORDER BY l.lead_score DESC, l.id DESC
                 LIMIT 6"
            );
        } catch (\Throwable $e) { error_log('AiMorningBrief closedNotBooked: ' . $e->getMessage()); }

        // ── 4. Cold leads ready for re-engagement (score < 30) ──
        $coldReadyToRevive = [];
        try {
            $coldReadyToRevive = $this->db->fetchAll(
                "SELECT l.id, l.name, l.phone, l.source, l.lead_score, l.created_at
                 FROM leads l
                 WHERE l.status NOT IN ('closed_won','closed_lost','converted')
                   AND l.lead_score < 30
                   AND l.source != 'walk_in'
                   AND l.deleted_at IS NULL
                   AND l.created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)
                 ORDER BY l.lead_score DESC, l.id DESC
                 LIMIT 4"
            );
        } catch (\Throwable $e) { error_log('AiMorningBrief coldReadyToRevive: ' . $e->getMessage()); }

        // ── 5. Negotiation stage — likely closing this week ──
        $inNegotiation = [];
        try {
            $inNegotiation = $this->db->fetchAll(
                "SELECT l.id, l.name, l.phone, l.source, l.lead_score
                 FROM leads l
                 WHERE l.status = 'negotiation'
                   AND l.deleted_at IS NULL
                 ORDER BY l.lead_score DESC, l.id DESC
                 LIMIT 5"
            );
        } catch (\Throwable $e) { error_log('AiMorningBrief inNegotiation: ' . $e->getMessage()); }

        // ── KPI summary ──
        $stats = [
            'top_leads'     => count($topLeads),
            'visits_today'  => count($todayVisits),
            'past_date_visits' => $pastDateVisits,
            'stale_receipts' => $staleReceipts,
            'stale_grievances' => $staleGrievances,
            'past_due_pending' => $pastDuePending,
            'team_kyc_pending' => $teamKycPending,
            'dormant_team' => $dormantTeam,
            'web_mobile_30d' => $webMobile30d,
            'lost_to_booking' => count($closedNotBooked),
            'revivable'     => count($coldReadyToRevive),
            'in_negotiation' => count($inNegotiation),
        ];

        // ── 6. Booking status breakdown (real money) ──
        $bookingBreakdown = [];
        try {
            $bookingBreakdown = $this->db->fetchAll(
                "SELECT status, COUNT(*) AS cnt, COALESCE(SUM(agreement_value), 0) AS total
                 FROM plot_bookings
                 WHERE status NOT IN ('cancelled','defaulted','transferred')
                 GROUP BY status
                 ORDER BY cnt DESC"
            );
        } catch (\Throwable $e) { error_log('AiMorningBrief bookingBreakdown: ' . $e->getMessage()); }

        // ── 7. AI insight panels (advisory, read-only compute; churn table is a cache) ──
        $demandForecast = [];
        try {
            $demandForecast = (new DemandForecastService($this->db))->colonyRows();
        } catch (\Throwable $e) { error_log('AiMorningBrief demandForecast: ' . $e->getMessage()); }

        $churnStats = null;
        $highRiskLeads = [];
        try {
            $churnSvc = new LeadChurnPredictionService();
            $churnStats = $churnSvc->getStats();
            $highRiskLeads = $churnSvc->getHighRiskLeads(6);
        } catch (\Throwable $e) { error_log('AiMorningBrief churn: ' . $e->getMessage()); }

        // ── 8. Unassigned leads — smart routing advisory (zero writes on GET) ──
        $unassignedCount = 0;
        $unassignedOldest = null;
        try {
            $row = $this->db->fetchOne(
                "SELECT COUNT(*) AS c, MIN(created_at) AS oldest
                 FROM leads
                 WHERE assigned_to IS NULL
                   AND deleted_at IS NULL
                   AND status NOT IN ('closed_won','closed_lost','converted','dead','cancelled')"
            );
            $unassignedCount = (int)($row['c'] ?? 0);
            $unassignedOldest = $row['oldest'] ?? null;
        } catch (\Throwable $e) { error_log('AiMorningBrief unassignedCount: ' . $e->getMessage()); }

        $unassignedPreview = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT id, name, phone, source, status, lead_score, created_at
                 FROM leads
                 WHERE assigned_to IS NULL
                   AND deleted_at IS NULL
                   AND status NOT IN ('closed_won','closed_lost','converted','dead','cancelled')
                 ORDER BY lead_score DESC, id DESC
                 LIMIT 5"
            );
            if (!empty($rows)) {
                $smartSvc = new SmartLeadAssignmentService($this->db);
                foreach ($rows as $r) {
                    $rec = $smartSvc->recommendForLead((int)$r['id'], 1);
                    $best = (($rec['success'] ?? false) && !empty($rec['recommendations'])) ? $rec['recommendations'][0] : null;
                    $unassignedPreview[] = [
                        'lead_id' => (int) $r['id'],
                        'name' => $r['name'] ?? '',
                        'phone' => $r['phone'] ?? '',
                        'source' => $r['source'] ?? '',
                        'lead_score' => (int) ($r['lead_score'] ?? 0),
                        'created_at' => $r['created_at'] ?? null,
                        'best_fit_name' => $best['name'] ?? null,
                        'best_fit_role' => $best['role'] ?? null,
                        'best_fit_score' => isset($best['total_score']) ? round((float)$best['total_score'], 1) : null,
                    ];
                }
            }
        } catch (\Throwable $e) { error_log('AiMorningBrief unassignedPreview: ' . $e->getMessage()); }

        $data = [
            'page_title' => 'AI Morning Brief - Sales Director',
            'page_description' => 'Today\'s 3-minute brief: who to call, what to chase, what\'s at risk.',
            'top_leads' => $topLeads,
            'visits_today' => $todayVisits,
            'closed_not_booked' => $closedNotBooked,
            'cold_revivable' => $coldReadyToRevive,
            'in_negotiation' => $inNegotiation,
            'booking_breakdown' => $bookingBreakdown,
            'stats' => $stats,
            'demand_forecast' => $demandForecast,
            'churn_stats' => $churnStats,
            'high_risk_leads' => $highRiskLeads,
            'unassigned_count' => $unassignedCount,
            'unassigned_oldest' => $unassignedOldest,
            'unassigned_preview' => $unassignedPreview,
        ];

        $this->render('admin/ai_morning_brief', $data);
    }

    /**
     * POST /admin/ai-morning-brief/run-smart-assignment
     * Bounded smart re-route of unassigned open leads (max 50 per click).
     * Admin-triggered ONLY — never runs on page load. Writes leads.assigned_to
     * + crm_assignments (reason smart_assign). CSRF-gated.
     */
    public function runSmartAssignment()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        try {
            $assigned = 0;
            $failed = 0;
            $total = 0;
            $smartSvc = new SmartLeadAssignmentService($this->db);
            $results = $smartSvc->autoAssignBatch(50);
            $assigned = (int)($results['assigned'] ?? 0);
            $failed = (int)($results['failed'] ?? 0);
            $total = (int)($results['total'] ?? 0);
            $this->setFlash('success', "Smart re-route complete: {$assigned} assigned, {$failed} failed, of {$total} unassigned scanned.");
        } catch (\Throwable $e) {
            error_log('AiMorningBrief runSmartAssignment: ' . $e->getMessage());
            $this->setFlash('error', 'Smart re-route failed — see error log. No partial writes beyond what the batch already committed.');
        }

        $this->redirect('/admin/ai-morning-brief');
    }

    /**
     * POST /admin/ai-morning-brief/run-churn-analysis
     * One-click refresh of the churn-risk cache (lead_churn_predictions).
     * Bounded (300 leads per run, upsert-safe), admin-only, CSRF-gated.
     * Nothing money-related is touched; the table is a recomputable cache.
     */
    public function runChurnAnalysis()
    {
        $this->requireAdmin();
        $this->validateCsrfOrFail();

        try {
            $churnSvc = new LeadChurnPredictionService();
            $results = $churnSvc->predictAll(300);
            $predicted = (int)($results['predicted'] ?? 0);
            $skipped = (int)($results['skipped'] ?? 0);
            $this->setFlash('success', "Churn analysis complete: {$predicted} leads scored, {$skipped} skipped.");
        } catch (\Throwable $e) {
            error_log('AiMorningBrief runChurnAnalysis: ' . $e->getMessage());
            $this->setFlash('error', 'Churn analysis failed - see error log. No partial data was saved.');
        }

        $this->redirect('/admin/ai-morning-brief');
    }
}
