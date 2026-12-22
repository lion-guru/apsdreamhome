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
     * Least-loaded active telecaller today (site_visits assigned today,
     * scheduled/confirmed), falling back to associates, then null
     * (admin manual-assign queue).
     *
     * @return array{user_id: int, name: string, role: string}|null
     */
    public function pickAssignee(int $tid): ?array
    {
        foreach ([['telecaller', 'telecalling_executive'], ['associate']] as $roles) {
            $placeholders = implode(',', array_fill(0, count($roles), '?'));
            $stmt = $this->pdo->prepare(
                "SELECT u.id, u.name, u.role, COUNT(sv.id) AS load_today
                 FROM users u
                 LEFT JOIN site_visits sv
                   ON sv.assigned_to = u.id AND sv.tenant_id = ?
                   AND DATE(sv.visit_date) = CURDATE()
                   AND sv.status IN ('scheduled', 'confirmed')
                 WHERE u.tenant_id = ? AND u.status = 'active' AND u.role IN ({$placeholders})
                 GROUP BY u.id, u.role
                 ORDER BY load_today ASC, u.id ASC LIMIT 1"
            );
            $stmt->execute(array_merge([$tid, $tid], $roles));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return [
                    'user_id' => (int) $row['id'],
                    'name' => (string) $row['name'],
                    'role' => (string) $row['role'],
                ];
            }
        }
        return null;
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
            self::logEvent(
                $this->pdo,
                $tid,
                $visitId,
                'auto_assigned',
                'executive_id=' . $assignee['user_id'] . ' role=' . $assignee['role'],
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
}
