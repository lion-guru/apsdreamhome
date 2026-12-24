<?php

namespace App\Services\CRM;

use PDO;

/**
 * SiteVisitDispatchService
 * ========================
 * Single owner of site-visit dispatch: the least-loaded executive pick,
 * the assignee's crm_task, and the notification fan-out (admins, assigned
 * executive, booking customer).
 *
 * Extracted from MobileTownshipApiController::pickVisitAssignee()/
 * notifySiteVisit() so the mobile API and the customer web portal run the
 * SAME assignment + notification path instead of drifting copies.
 *
 * Note on AI: SmartLeadAssignmentService scores LEADS (it needs a lead id
 * and persists leads.assigned_to + crm_assignments). A visit without a
 * lead has nothing for it to score, so visit load is the honest signal
 * here; see docs/ai-team notes in the session report.
 */
class SiteVisitDispatchService
{
    // ------------------------------------------------------------------
    // Dispatch scoring weights (visit-score-v1)
    // ------------------------------------------------------------------
    // Operational defaults, NOT business config: tune here deliberately.
    // No settings key exists for dispatch tuning today - the settings table
    // only carries lead-pipeline keys (crm_auto_assign_enabled,
    // crm_lead_assignment_strategy, crm_sla_response_hours), so inventing a
    // parallel config surface would create a second owner for the same knob.
    //
    // Signals used are the ones the DB actually has: today's open visits,
    // future visit backlog, open crm_tasks, overdue tasks, 90-day completion
    // rate and role fit. Signals the ideal model would want but the DB does
    // NOT have: colony specialization per staff member (associates.
    // specializations/preferred_locations exist but every row is NULL;
    // employee_work_zones exists but employee_id is NULL on all 5 zones),
    // live availability (agent_availability / employee_availability /
    // visit_availability are all empty), and per-associate response-time
    // (associates.response_time_avg_hours is NULL; performance_score is the
    // flat 50.00 default for everyone). Those stay out rather than fake.
    public const SCORE_VERSION = 'visit-score-v1';
    public const SCORE_BASE = 100;
    /** Role fit: telecallers own pickup coordination, associates field visits. */
    public const ROLE_BONUS = ['telecaller' => 10, 'telecalling_executive' => 10, 'associate' => 8];
    public const ROLE_BONUS_FALLBACK = 5;
    /** One visit today is already a real workload, so it is the heaviest single penalty. */
    public const PENALTY_VISIT_TODAY = 12;
    public const CAP_VISIT_TODAY = 5;
    /** Future open visits: capacity matters, but less than same-day work. */
    public const PENALTY_OPEN_BACKLOG = 3;
    public const CAP_OPEN_BACKLOG = 10;
    public const PENALTY_OPEN_TASK = 4;
    public const CAP_OPEN_TASK = 10;
    /** Overdue work is on top of the open-task penalty - it is a service risk. */
    public const PENALTY_OVERDUE_TASK = 8;
    public const CAP_OVERDUE_TASK = 5;
    public const COMPLETION_BONUS_MAX = 12;
    /** Below this sample size the completion rate is not trusted. */
    public const COMPLETION_MIN_SAMPLE = 3;
    public const COMPLETION_NEUTRAL_RATE = 0.6;
    /** Unassigned open visit older than this "needs attention" and escalates. */
    public const SLA_MINUTES = 30;
    /** One escalation per visit per window (suppressed via site_visit_events). */
    public const SLA_RENOTIFY_HOURS = 12;
    public const SLA_MAX_PER_RUN = 50;
    /** Candidate pool - same roles the pre-v1 picker used. */
    private const ASSIGNEE_ROLES = ['telecaller', 'telecalling_executive', 'associate'];
    /** Open visit statuses (markOutcome stores its own outcome strings in status). */
    private const OPEN_VISIT_STATUSES = ['scheduled', 'confirmed', 'in_progress', 'rescheduled', 'pending'];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Best-effort step history row (site_visit_events). The notes column is
     * editable by admins; this table is the durable trace. Logging must never
     * break the flow it observes - every failure goes to error_log only.
     */
    public static function logEvent(
        PDO $pdo,
        int $tenantId,
        int $visitId,
        string $eventType,
        ?string $details = null,
        ?string $actorType = null,
        ?int $actorId = null
    ): void {
        if ($visitId <= 0) {
            return;
        }
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO site_visit_events (tenant_id, site_visit_id, event_type, actor_type, actor_id, details, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())"
            );
            $stmt->execute([
                $tenantId > 0 ? $tenantId : 1,
                $visitId,
                mb_substr($eventType, 0, 50),
                $actorType !== null ? mb_substr($actorType, 0, 20) : null,
                $actorId !== null && $actorId > 0 ? $actorId : null,
                $details,
            ]);
        } catch (\Throwable $e) {
            error_log('site-visit event log failed (' . $eventType . ' #' . $visitId . '): ' . $e->getMessage());
        }
    }

    /**
     * One query for a whole page of visits, grouped by visit id.
     *
     * @param int[] $visitIds
     * @return array<int, array<int, array{event_type: string, details: ?string, created_at: string}>>
     */
    public static function eventsForVisits(PDO $pdo, int $tenantId, array $visitIds): array
    {
        $visitIds = array_values(array_unique(array_filter(
            array_map('intval', $visitIds),
            static fn (int $v): bool => $v > 0
        )));
        if (empty($visitIds)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($visitIds), '?'));
        $stmt = $pdo->prepare(
            "SELECT site_visit_id, event_type, details, created_at
             FROM site_visit_events
             WHERE tenant_id = ? AND site_visit_id IN ({$placeholders})
             ORDER BY created_at ASC, id ASC"
        );
        $stmt->execute(array_merge([$tenantId > 0 ? $tenantId : 1], $visitIds));
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[(int) $row['site_visit_id']][] = [
                'event_type' => (string) $row['event_type'],
                'details' => $row['details'] !== null ? (string) $row['details'] : null,
                'created_at' => (string) $row['created_at'],
            ];
        }
        return $out;
    }

    /**
     * Best-fit active executive for a new visit (weighted score, v1).
     *
     * One candidate query (no N+1) loads every signal per user, then the
     * pure rankCandidates() scores and orders them. Higher score wins;
     * ties break by today's visits, then longest-since-last-assignment
     * (round-robin fairness), then user id.
     *
     * Staff on approved leave today are excluded (employee_leaves is a
     * real table with real rows; currently none overlap today).
     *
     * @return array{user_id: int, name: string, role: string, score: float, factors: array<string, int>, visits_today: int, open_visits: int, open_tasks: int, overdue_tasks: int}|null
     *         null = nobody in the pool (admin manual-assign queue)
     */
    public function pickAssignee(int $tid): ?array
    {
        $roles = self::ASSIGNEE_ROLES;
        $rolePlaceholders = implode(',', array_fill(0, count($roles), '?'));
        $openStatuses = "'" . implode("','", self::OPEN_VISIT_STATUSES) . "'";

        $stmt = $this->pdo->prepare(
            "SELECT u.id, u.name, u.role,
                    COALESCE(v.visits_today, 0) AS visits_today,
                    COALESCE(v.open_visits, 0) AS open_visits,
                    COALESCE(v.completed_90, 0) AS completed_90,
                    COALESCE(v.no_show_90, 0) AS no_show_90,
                    v.last_assigned_at,
                    COALESCE(t.open_tasks, 0) AS open_tasks,
                    COALESCE(t.overdue_tasks, 0) AS overdue_tasks
             FROM users u
             LEFT JOIN (
                 SELECT assigned_to,
                        SUM(CASE WHEN visit_date = CURDATE() AND status IN ({$openStatuses}) THEN 1 ELSE 0 END) AS visits_today,
                        SUM(CASE WHEN status IN ({$openStatuses}) THEN 1 ELSE 0 END) AS open_visits,
                        SUM(CASE WHEN status = 'completed' AND visit_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY) THEN 1 ELSE 0 END) AS completed_90,
                        SUM(CASE WHEN status = 'no_show' AND visit_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY) THEN 1 ELSE 0 END) AS no_show_90,
                        MAX(created_at) AS last_assigned_at
                 FROM site_visits
                 WHERE tenant_id = ? AND assigned_to IS NOT NULL
                 GROUP BY assigned_to
             ) v ON v.assigned_to = u.id
             LEFT JOIN (
                 SELECT assigned_to,
                        SUM(CASE WHEN status IN ('pending', 'in_progress', 'overdue') THEN 1 ELSE 0 END) AS open_tasks,
                        SUM(CASE WHEN status IN ('pending', 'in_progress', 'overdue')
                                  AND due_date IS NOT NULL AND due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue_tasks
                 FROM crm_tasks
                 WHERE tenant_id = ?
                 GROUP BY assigned_to
             ) t ON t.assigned_to = u.id
             WHERE u.tenant_id = ? AND u.status = 'active'
               AND u.role IN ({$rolePlaceholders})
               AND NOT EXISTS (
                   SELECT 1 FROM employee_leaves el
                   WHERE el.employee_id = u.id AND el.tenant_id = u.tenant_id
                     AND el.status = 'approved'
                     AND CURDATE() BETWEEN el.start_date AND el.end_date
               )"
        );
        $stmt->execute(array_merge([$tid, $tid, $tid], $roles));

        $candidates = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $candidates[] = [
                'user_id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'role' => (string) $row['role'],
                'visits_today' => (int) $row['visits_today'],
                'open_visits' => (int) $row['open_visits'],
                'completed_90' => (int) $row['completed_90'],
                'no_show_90' => (int) $row['no_show_90'],
                'open_tasks' => (int) $row['open_tasks'],
                'overdue_tasks' => (int) $row['overdue_tasks'],
                'last_assigned_at' => $row['last_assigned_at'] !== null ? (string) $row['last_assigned_at'] : null,
            ];
        }

        $ranked = self::rankCandidates($candidates);
        if ($ranked === []) {
            return null;
        }
        $best = $ranked[0];
        return [
            'user_id' => (int) $best['user_id'],
            'name' => (string) $best['name'],
            'role' => (string) $best['role'],
            'score' => (float) $best['score'],
            'factors' => $best['factors'],
            'visits_today' => (int) $best['visits_today'],
            'open_visits' => (int) $best['open_visits'],
            'open_tasks' => (int) $best['open_tasks'],
            'overdue_tasks' => (int) $best['overdue_tasks'],
        ];
    }

    /**
     * Pure scoring - no DB. One candidate's signals in, score + per-factor
     * points out. Factors sum exactly to (score - SCORE_BASE) before the
     * zero floor, which is what makes the auto_assigned event auditable.
     *
     * @param array<string, mixed> $candidate role, visits_today, open_visits, open_tasks, overdue_tasks, completed_90, no_show_90
     * @return array{score: float, factors: array<string, int>}
     */
    public static function scoreCandidate(array $candidate): array
    {
        $role = (string) ($candidate['role'] ?? '');
        $visitsToday = max(0, (int) ($candidate['visits_today'] ?? 0));
        $openVisits = max(0, (int) ($candidate['open_visits'] ?? 0));
        $openTasks = max(0, (int) ($candidate['open_tasks'] ?? 0));
        $overdueTasks = max(0, (int) ($candidate['overdue_tasks'] ?? 0));
        $completed = max(0, (int) ($candidate['completed_90'] ?? 0));
        $noShow = max(0, (int) ($candidate['no_show_90'] ?? 0));

        $roleBonus = self::ROLE_BONUS[$role] ?? self::ROLE_BONUS_FALLBACK;
        $todayPenalty = -1 * self::PENALTY_VISIT_TODAY * min($visitsToday, self::CAP_VISIT_TODAY);
        // open_visits already contains today's, so only the backlog is extra.
        $backlog = max(0, $openVisits - $visitsToday);
        $backlogPenalty = -1 * self::PENALTY_OPEN_BACKLOG * min($backlog, self::CAP_OPEN_BACKLOG);
        $taskPenalty = -1 * self::PENALTY_OPEN_TASK * min($openTasks, self::CAP_OPEN_TASK);
        $overduePenalty = -1 * self::PENALTY_OVERDUE_TASK * min($overdueTasks, self::CAP_OVERDUE_TASK);

        $sample = $completed + $noShow;
        $rate = $sample >= self::COMPLETION_MIN_SAMPLE
            ? $completed / $sample
            : self::COMPLETION_NEUTRAL_RATE;
        $completionBonus = (int) round($rate * self::COMPLETION_BONUS_MAX);

        $score = self::SCORE_BASE + $roleBonus + $completionBonus
            + $todayPenalty + $backlogPenalty + $taskPenalty + $overduePenalty;

        return [
            'score' => (float) max(0, $score),
            'factors' => [
                'role' => $roleBonus,
                'completion' => $completionBonus,
                'visits_today' => $todayPenalty,
                'open_visits' => $backlogPenalty,
                'open_tasks' => $taskPenalty,
                'overdue_tasks' => $overduePenalty,
            ],
        ];
    }

    /**
     * Pure ranking - scores every candidate and sorts by
     * score DESC, visits_today ASC, last_assigned_at ASC (never assigned
     * first = round-robin), user_id ASC (deterministic final tie-break).
     *
     * @param array<int, array<string, mixed>> $candidates
     * @return array<int, array<string, mixed>>
     */
    public static function rankCandidates(array $candidates): array
    {
        $scored = [];
        foreach ($candidates as $candidate) {
            $result = self::scoreCandidate($candidate);
            $candidate['score'] = $result['score'];
            $candidate['factors'] = $result['factors'];
            $scored[] = $candidate;
        }
        usort($scored, static function (array $a, array $b): int {
            $cmp = (float) $b['score'] <=> (float) $a['score'];
            if ($cmp !== 0) {
                return $cmp;
            }
            $cmp = (int) ($a['visits_today'] ?? 0) <=> (int) ($b['visits_today'] ?? 0);
            if ($cmp !== 0) {
                return $cmp;
            }
            $cmp = strcmp((string) ($a['last_assigned_at'] ?? ''), (string) ($b['last_assigned_at'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }
            return (int) ($a['user_id'] ?? 0) <=> (int) ($b['user_id'] ?? 0);
        });
        return $scored;
    }

    /**
     * Office visibility for a fresh booking: the assignee's work queue
     * (crm_tasks), one notification per active admin (the
     * /admin/site-visits bell queue), the auto-assigned executive, and
     * the logged-in booker. Best-effort by design - the booking itself
     * must never fail because a notification did.
     *
     * @return array{task_id: ?int, admin_notified: int, assignee_notified: bool, customer_notified: bool}
     */
    public function dispatch(
        int $tid,
        int $visitId,
        string $visitorName,
        string $visitDate,
        ?array $assignee,
        ?int $bookerId,
        ?int $leadId = null,
        string $visitTime = ''
    ): array {
        $result = ['task_id' => null, 'admin_notified' => 0, 'assignee_notified' => false, 'customer_notified' => false];

        self::logEvent(
            $this->pdo,
            $tid,
            $visitId,
            'requested',
            'date=' . $visitDate . ' time=' . ($visitTime !== '' ? $visitTime : '-'),
            'customer',
            $bookerId
        );
        if ($assignee !== null) {
            $assignDetails = 'executive_id=' . $assignee['user_id'] . ' role=' . $assignee['role'];
            if (isset($assignee['score'])) {
                // Audit trail for the auto-pick: the admin desk shows this in
                // the visit's step history, so "why this executive?" is
                // answerable per assignment, not by re-running the scorer.
                $assignDetails .= ' score=' . number_format((float) $assignee['score'], 1, '.', '')
                    . ' factors=' . self::factorLine(is_array($assignee['factors'] ?? null) ? $assignee['factors'] : [])
                    . ' model=' . self::SCORE_VERSION;
            }
            self::logEvent(
                $this->pdo,
                $tid,
                $visitId,
                'auto_assigned',
                $assignDetails,
                'system'
            );
        }

        // Task on assign: the executive's work queue (crm_tasks) gets
        // a 'visit' task due on the visit date, so the reminder sweep
        // and task lists surface it - not just the notification bell.
        if ($assignee !== null) {
            try {
                $when = trim($visitDate . ' ' . $visitTime);
                $stmt = $this->pdo->prepare(
                    "INSERT INTO crm_tasks (tenant_id, lead_id, assigned_to, created_by, task_type, title, description, priority, status, due_date, due_time, reminder_at, created_at, updated_at)
                     VALUES (?, ?, ?, ?, 'visit', ?, ?, 'high', 'pending', ?, ?, ?, NOW(), NOW())"
                );
                $stmt->execute([
                    $tid, $leadId, $assignee['user_id'], $assignee['user_id'],
                    'Conduct site visit - ' . $visitorName,
                    'Site visit #' . $visitId . ' on ' . $visitDate . ($visitTime !== '' ? ' at ' . $visitTime : '') . '. Coordinate pickup with the visitor.',
                    $visitDate, $visitTime !== '' ? $visitTime : null, $when !== '' ? $when : null,
                ]);
                $result['task_id'] = (int) $this->pdo->lastInsertId();
            } catch (\Throwable $e) {
                error_log('site-visit task create failed: ' . $e->getMessage());
            }
        }

        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
                 SELECT ?, u.id, 'site_visit_new', 'New site visit booked', ?, 'admin', 'high', ?, 'site_visit', '/admin/site-visits', NOW()
                 FROM users u
                 WHERE u.tenant_id = ? AND u.status = 'active' AND u.role IN ('admin', 'super_admin')"
            );
            $stmt->execute([$tid, $visitorName . ' booked a site visit on ' . $visitDate . '.', $visitId, $tid]);
            $result['admin_notified'] = $stmt->rowCount();
            self::logEvent($this->pdo, $tid, $visitId, 'admin_notified', 'recipients=' . $result['admin_notified'], 'system');
        } catch (\Throwable $e) {
            error_log('site-visit admin notify failed: ' . $e->getMessage());
        }

        if ($assignee !== null) {
            try {
                $url = $assignee['role'] === 'associate' ? '/associate/site-visits' : '/employee/site-visits/calendar';
                $stmt = $this->pdo->prepare(
                    "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
                     VALUES (?, ?, 'site_visit_assigned', 'Site visit assigned to you', ?, 'staff', 'high', ?, 'site_visit', ?, NOW())"
                );
                $stmt->execute([$tid, $assignee['user_id'], $visitorName . ' - ' . $visitDate . '. Open your site-visits queue to coordinate.', $visitId, $url]);
                $result['assignee_notified'] = true;
                self::logEvent($this->pdo, $tid, $visitId, 'executive_notified', 'user_id=' . $assignee['user_id'], 'system');
            } catch (\Throwable $e) {
                error_log('site-visit assignee notify failed: ' . $e->getMessage());
            }
        }

        if ($bookerId) {
            try {
                $stmt = $this->pdo->prepare(
                    "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
                     VALUES (?, ?, 'site_visit_booked', 'Site visit booked', ?, 'customer', 'normal', ?, 'site_visit', '/user/site-visits', NOW())"
                );
                $stmt->execute([$tid, $bookerId, 'Your free site visit on ' . $visitDate . ' is scheduled. Our executive will contact you for pickup coordination.', $visitId]);
                $result['customer_notified'] = true;
                self::logEvent($this->pdo, $tid, $visitId, 'customer_notified', 'user_id=' . $bookerId, 'system');
            } catch (\Throwable $e) {
                error_log('site-visit customer notify failed: ' . $e->getMessage());
            }
        }

        // Email is sent best-effort by the booking controller (UserController)
        // after dispatch; record the queue decision here, not delivery.
        if ($bookerId) {
            try {
                $emailStmt = $this->pdo->prepare('SELECT email FROM users WHERE id = ? LIMIT 1');
                $emailStmt->execute([$bookerId]);
                $email = trim((string) $emailStmt->fetchColumn());
                if ($email !== '') {
                    self::logEvent($this->pdo, $tid, $visitId, 'email_queued', 'user_id=' . $bookerId . ' best_effort=1', 'system');
                } else {
                    self::logEvent($this->pdo, $tid, $visitId, 'email_skipped', 'reason=no_email_on_file', 'system');
                }
            } catch (\Throwable $e) {
                self::logEvent($this->pdo, $tid, $visitId, 'email_skipped', 'reason=lookup_failed', 'system');
                error_log('site-visit email event failed: ' . $e->getMessage());
            }
        } else {
            self::logEvent($this->pdo, $tid, $visitId, 'email_skipped', 'reason=no_booker', 'system');
        }

        return $result;
    }

    /**
     * Compact audit string for the scoring factors, e.g.
     * "role+10 completion+6 visits_today-12 open_visits-3 open_tasks-4 overdue_tasks-0".
     *
     * @param array<string, int> $factors
     */
    private static function factorLine(array $factors): string
    {
        $parts = [];
        foreach ($factors as $key => $points) {
            $parts[] = $key . ($points >= 0 ? '+' : '') . $points;
        }
        return $parts === [] ? '-' : implode(' ', $parts);
    }

    /**
     * Open visits with no executive, waiting longer than the SLA window.
     * Unassigned visits whose visit_date already passed are deliberately
     * excluded - the stale-visit expiry cron owns those; escalating them to
     * an executive would assign a dead visit.
     *
     * @return array<int, array{id: int, visitor_name: ?string, visit_date: ?string, visit_time: ?string, created_at: ?string, waiting_minutes: int}>
     */
    public function staleUnassignedVisits(int $tid, ?int $minutes = null): array
    {
        $minutes = max(1, $minutes ?? self::SLA_MINUTES);
        $openStatuses = "'" . implode("','", self::OPEN_VISIT_STATUSES) . "'";
        $stmt = $this->pdo->prepare(
            "SELECT sv.id, sv.visitor_name, sv.visit_date, sv.visit_time, sv.created_at,
                    TIMESTAMPDIFF(MINUTE, sv.created_at, NOW()) AS waiting_minutes
             FROM site_visits sv
             WHERE sv.tenant_id = ?
               AND sv.assigned_to IS NULL
               AND sv.visit_date >= CURDATE()
               AND sv.status IN ({$openStatuses})
               AND sv.created_at <= DATE_SUB(NOW(), INTERVAL ? MINUTE)
             ORDER BY sv.created_at ASC
             LIMIT " . self::SLA_MAX_PER_RUN
        );
        $stmt->execute([$tid, $minutes]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[] = [
                'id' => (int) $row['id'],
                'visitor_name' => $row['visitor_name'] !== null ? (string) $row['visitor_name'] : null,
                'visit_date' => $row['visit_date'] !== null ? (string) $row['visit_date'] : null,
                'visit_time' => $row['visit_time'] !== null ? (string) $row['visit_time'] : null,
                'created_at' => $row['created_at'] !== null ? (string) $row['created_at'] : null,
                'waiting_minutes' => (int) $row['waiting_minutes'],
            ];
        }
        return $out;
    }

    /**
     * "Needs attention" count for the admin desk header: unassigned open
     * visits past the SLA window. Query-level, no schema change; the desk
     * page renders it whenever its own lane picks this up (the desk files
     * were owned by another lane during v1).
     */
    public function needsAttentionCount(int $tid, ?int $minutes = null): int
    {
        $minutes = max(1, $minutes ?? self::SLA_MINUTES);
        $openStatuses = "'" . implode("','", self::OPEN_VISIT_STATUSES) . "'";
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM site_visits sv
             WHERE sv.tenant_id = ?
               AND sv.assigned_to IS NULL
               AND sv.visit_date >= CURDATE()
               AND sv.status IN ({$openStatuses})
               AND sv.created_at <= DATE_SUB(NOW(), INTERVAL ? MINUTE)"
        );
        $stmt->execute([$tid, $minutes]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Escalate stale unassigned visits: one in-app bell notification to every
     * active admin per visit per SLA_RENOTIFY_HOURS window, plus a
     * 'sla_escalated' event row (the event table is the suppression ledger -
     * no schema change). In-app only: no WhatsApp/SMS/call, no money.
     *
     * $dryRun defaults to true; the cron passes !--live, so the nightly
     * runner only reports unless the operator asks for live escalation.
     *
     * @return array{found: int, escalated: int, already_recent: int, admins_notified: int, dry_run: bool}
     */
    public function escalateStaleUnassigned(int $tid, ?int $minutes = null, bool $dryRun = true): array
    {
        $out = ['found' => 0, 'escalated' => 0, 'already_recent' => 0, 'admins_notified' => 0, 'dry_run' => $dryRun];
        try {
            foreach ($this->staleUnassignedVisits($tid, $minutes) as $visit) {
                $out['found']++;
                $visitId = $visit['id'];

                $chk = $this->pdo->prepare(
                    "SELECT COUNT(*) FROM site_visit_events
                     WHERE site_visit_id = ? AND event_type = 'sla_escalated'
                       AND created_at >= DATE_SUB(NOW(), INTERVAL ? HOUR)"
                );
                $chk->execute([$visitId, self::SLA_RENOTIFY_HOURS]);
                if ((int) $chk->fetchColumn() > 0) {
                    $out['already_recent']++;
                    continue;
                }
                if ($dryRun) {
                    continue;
                }

                $notifiedAdmins = 0;
                try {
                    $stmt = $this->pdo->prepare(
                        "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
                         SELECT ?, u.id, 'site_visit_sla', 'Site visit needs an executive', ?, 'admin', 'high', ?, 'site_visit', '/admin/site-visits', NOW()
                         FROM users u
                         WHERE u.tenant_id = ? AND u.status = 'active' AND u.role IN ('admin', 'super_admin')"
                    );
                    $msg = 'Visit #' . $visitId . ($visit['visitor_name'] !== null ? ' (' . $visit['visitor_name'] . ')' : '')
                        . ' on ' . ($visit['visit_date'] ?? '-') . ' has waited ' . $visit['waiting_minutes']
                        . ' min without an executive. Assign one from the site-visit desk.';
                    $stmt->execute([$tid, $msg, $visitId, $tid]);
                    $notifiedAdmins = $stmt->rowCount();
                    $out['admins_notified'] += $notifiedAdmins;
                } catch (\Throwable $e) {
                    error_log('site-visit SLA notify failed: ' . $e->getMessage());
                }

                // Only suppress future escalations when an admin was actually notified.
                if ($notifiedAdmins > 0) {
                    self::logEvent(
                        $this->pdo,
                        $tid,
                        $visitId,
                        'sla_escalated',
                        'waiting_minutes=' . $visit['waiting_minutes'] . ' window_hours=' . self::SLA_RENOTIFY_HOURS,
                        'system'
                    );
                    $out['escalated']++;
                }
            }
        } catch (\Throwable $e) {
            error_log('site-visit SLA escalation failed: ' . $e->getMessage());
        }
        return $out;
    }
}
