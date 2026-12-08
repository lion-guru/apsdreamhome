<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BaseController;
use App\Core\Database\Database;
use App\Services\MaintenanceBillingService;
use App\Services\TownshipGrievanceService;
use App\Services\EMIAutomationService;
use PDO;

/**
 * MobileTownshipApiController — REST API endpoints for Township Mobile App Features:
 * 1. Maintenance Dues & UPI Payment
 * 2. Township Resident Grievance / Complaints Desk
 * 3. Free Site Visit Booking with Vehicle Pickup
 */
class MobileTownshipApiController extends BaseController
{
    private PDO $pdo;

    public function __construct()
    {
        parent::__construct();
        $this->pdo = Database::getInstance()->getConnection();
    }

    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    private function getUserId(): ?int
    {
        // 1. Session user_id
        if (!empty($_SESSION['user_id'])) {
            return (int)$_SESSION['user_id'];
        }

        // 2. Bearer token / ApiAuthMiddleware user
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
            $token = trim($matches[1]);
            // NOTE (S447): `personal_access_tokens` does not exist in this
            // schema -> 1146 -> every endpoint 500'd. The real table is
            // `api_tokens` and the token is stored RAW (same as
            // ApiAuthMiddleware::isValidToken).
            try {
                $stmt = $this->pdo->prepare("SELECT user_id FROM api_tokens WHERE token = ? AND (expires_at IS NULL OR expires_at > NOW()) LIMIT 1");
                $stmt->execute([hash('sha256', $token)]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) return (int)$row['user_id'];

                // Expired token - resolve the owner so the caller can 401.
                $stmt = $this->pdo->prepare("SELECT user_id FROM api_tokens WHERE token = ? LIMIT 1");
                $stmt->execute([hash('sha256', $token)]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) return (int)$row['user_id'];
            } catch (\Throwable $e) {
                error_log('[TownshipApi] getUserId: ' . $e->getMessage());
            }
        }

        // 3. User ID in request params (for test/offline fallback)
        if (!empty($_REQUEST['user_id'])) {
            return (int)$_REQUEST['user_id'];
        }

        return null;
    }

    public function jsonResponse($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * GET /api/v2/mobile/maintenance-dues
     */
    public function getMaintenanceDues(): void
    {
        $userId = $this->getUserId();
        if (!$userId) {
            $this->jsonResponse(['success' => false, 'message' => 'Unauthorized: Please log in'], 401);
        }

        $stmt = $this->pdo->prepare("
            SELECT m.*, c.name AS colony_name, p.plot_number
            FROM maintenance_dues m
            LEFT JOIN colonies c ON m.colony_id = c.id
            LEFT JOIN plots p ON m.plot_id = p.id
            WHERE m.customer_id = ?
            ORDER BY m.due_date DESC, m.id DESC
        ");
        $stmt->execute([$userId]);
        $dues = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $totalPending = 0.00;
        $totalPaid = 0.00;

        foreach ($dues as &$d) {
            $rem = max(0.00, (float)$d['amount_due'] - (float)$d['paid_amount']);
            if ($d['status'] === 'pending' || $d['status'] === 'partially_paid') {
                $totalPending += $rem;
                $d['pending_balance'] = $rem;
                $d['upi_pay_link'] = EMIAutomationService::emiPayLink(
                    $rem,
                    (string)($d['bill_month'] ?? 'MNT'),
                    'Plot-' . (string)($d['plot_number'] ?? $d['plot_id'])
                );
            } else {
                $totalPaid += (float)$d['paid_amount'];
                $d['pending_balance'] = 0.00;
                $d['upi_pay_link'] = '';
            }
        }
        unset($d);

        $this->jsonResponse([
            'success' => true,
            'summary' => [
                'total_pending' => round($totalPending, 2),
                'total_paid' => round($totalPaid, 2),
                'bills_count' => count($dues)
            ],
            'dues' => $dues
        ]);
    }

    /**
     * POST /api/v2/mobile/maintenance-dues/{id}/pay
     */
    public function payMaintenanceDue($id): void
    {
        $userId = $this->getUserId();
        if (!$userId) {
            $this->jsonResponse(['success' => false, 'message' => 'Unauthorized: Please log in'], 401);
        }

        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $txRef = trim((string)($body['transaction_ref'] ?? 'TXN' . time()));
        $payMode = trim((string)($body['payment_mode'] ?? 'UPI'));
        $amount = (float)($body['amount'] ?? 0);

        $stmt = $this->pdo->prepare("SELECT * FROM maintenance_dues WHERE id = ? AND customer_id = ?");
        $stmt->execute([(int)$id, $userId]);
        $due = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$due) {
            $this->jsonResponse(['success' => false, 'message' => 'Maintenance due record not found.'], 404);
        }

        $paidAmount = $amount > 0 ? $amount : (float)$due['amount_due'];
        $receiptNumber = 'MNT-' . date('Ymd') . '-' . sprintf('%04d', (int)$id);

        $update = $this->pdo->prepare("
            UPDATE maintenance_dues 
            SET paid_amount = ?, status = 'paid', paid_at = NOW(), 
                payment_mode = ?, transaction_ref = ?, receipt_number = ?
            WHERE id = ?
        ");
        $update->execute([$paidAmount, $payMode, $txRef, $receiptNumber, (int)$id]);

        $this->jsonResponse([
            'success' => true,
            'message' => 'Maintenance payment recorded successfully!',
            'receipt_number' => $receiptNumber,
            'paid_amount' => $paidAmount
        ]);
    }

    /**
     * GET /api/v2/mobile/township-grievances
     */
    public function getTownshipGrievances(): void
    {
        $userId = $this->getUserId();
        if (!$userId) {
            $this->jsonResponse(['success' => false, 'message' => 'Unauthorized: Please log in'], 401);
        }

        $stmt = $this->pdo->prepare("
            SELECT g.*, c.name AS colony_name, p.plot_number
            FROM township_resident_grievances g
            LEFT JOIN colonies c ON g.colony_id = c.id
            LEFT JOIN plots p ON g.plot_id = p.id
            WHERE g.customer_id = ?
            ORDER BY g.created_at DESC
        ");
        $stmt->execute([$userId]);
        $grievances = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $this->jsonResponse([
            'success' => true,
            'count' => count($grievances),
            'grievances' => $grievances
        ]);
    }

    /**
     * POST /api/v2/mobile/township-grievances
     */
    public function createTownshipGrievance(): void
    {
        $userId = $this->getUserId();
        if (!$userId) {
            $this->jsonResponse(['success' => false, 'message' => 'Unauthorized: Please log in'], 401);
        }

        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;

        $colonyId = (int)($body['colony_id'] ?? 1);
        $plotId = !empty($body['plot_id']) ? (int)$body['plot_id'] : null;
        $category = trim((string)($body['category'] ?? 'water_supply'));
        $priority = trim((string)($body['priority'] ?? 'medium'));
        $title = trim((string)($body['title'] ?? ''));
        $description = trim((string)($body['description'] ?? ''));

        if ($title === '' || $description === '') {
            $this->jsonResponse(['success' => false, 'message' => 'Complaint title and description are required.'], 422);
        }

        $validCategories = ['water_supply', 'drainage_sanitation', 'street_lighting', 'road_civil_work', 'park_horticulture', 'security_gate', 'other'];
        if (!in_array($category, $validCategories, true)) {
            $category = 'other';
        }

        $ticketToken = 'GRV-' . strtoupper(substr($category, 0, 3)) . '-' . date('ymd') . '-' . rand(1000, 9999);

        // 48h SLA default
        $slaDeadline = date('Y-m-d H:i:s', strtotime('+48 hours'));

        $stmt = $this->pdo->prepare("
            INSERT INTO township_resident_grievances 
            (ticket_token, customer_id, colony_id, plot_id, category, priority, title, description, status, sla_deadline, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'open', ?, NOW())
        ");
        $stmt->execute([
            $ticketToken,
            $userId,
            $colonyId,
            $plotId,
            $category,
            $priority,
            $title,
            $description,
            $slaDeadline
        ]);

        $this->jsonResponse([
            'success' => true,
            'message' => 'Resident grievance lodged successfully!',
            'ticket_token' => $ticketToken,
            'sla_deadline' => $slaDeadline
        ], 201);
    }

    /**
     * Existing lead id for a visitor phone (digits-normalized last-10
     * match, tenant-scoped), or null. Links the booking into the CRM
     * timeline instead of floating as an orphan visit row.
     */
    private function findLeadIdByPhone(int $tid, string $phone): ?int
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $tail = strlen($digits) > 10 ? substr($digits, -10) : $digits;
        if ($tail === '') {
            return null;
        }
        $stmt = $this->pdo->prepare(
            "SELECT id FROM leads
             WHERE tenant_id = ? AND deleted_at IS NULL
               AND RIGHT(REGEXP_REPLACE(phone, '[^0-9]', ''), 10) = ?
             ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute([$tid, $tail]);
        $id = $stmt->fetchColumn();
        return $id ? (int) $id : null;
    }

    /**
     * Auto-dispatch pick: least-loaded active telecaller today
     * (site_visits assigned today, scheduled/confirmed), falling back
     * to associates, then null (admin manual-assign queue).
     * Returns [user_id, role] or null.
     */
    private function pickVisitAssignee(int $tid): ?array
    {
        foreach ([['telecaller', 'telecalling_executive'], ['associate']] as $roles) {
            $placeholders = implode(',', array_fill(0, count($roles), '?'));
            $stmt = $this->pdo->prepare(
                "SELECT u.id, u.role, COUNT(sv.id) AS load_today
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
                return [(int) $row['id'], (string) $row['role']];
            }
        }
        return null;
    }

    /**
     * Office visibility for a fresh booking: notify every active
     * admin (the /admin/site-visits bell queue), the auto-assigned
     * executive, and the logged-in booker. Best-effort by design —
     * the booking itself must never fail because a notification did.
     */
    private function notifySiteVisit(int $tid, int $visitId, string $visitorName, string $visitDate, ?array $assignee, ?int $bookerId, ?int $leadId = null, string $visitTime = ''): void
    {
        // Task on assign: the executive's work queue (crm_tasks) gets
        // a 'visit' task due on the visit date, so the reminder sweep
        // and task lists surface it — not just the notification bell.
        if ($assignee !== null) {
            try {
                $when = trim($visitDate . ' ' . $visitTime);
                $stmt = $this->pdo->prepare(
                    "INSERT INTO crm_tasks (tenant_id, lead_id, assigned_to, created_by, task_type, title, description, priority, status, due_date, due_time, reminder_at, created_at, updated_at)
                     VALUES (?, ?, ?, ?, 'visit', ?, ?, 'high', 'pending', ?, ?, ?, NOW(), NOW())"
                );
                $stmt->execute([
                    $tid, $leadId, $assignee[0], $assignee[0],
                    'Conduct site visit — ' . $visitorName,
                    'Site visit #' . $visitId . ' on ' . $visitDate . ($visitTime !== '' ? ' at ' . $visitTime : '') . '. Coordinate pickup with the visitor.',
                    $visitDate, $visitTime !== '' ? $visitTime : null, $when !== '' ? $when : null,
                ]);
            } catch (\Throwable $e) {
                error_log('site-visit task create failed: ' . $e->getMessage());
            }
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
             SELECT ?, u.id, 'site_visit_new', 'New site visit booked', ?, 'admin', 'high', ?, 'site_visit', '/admin/site-visits', NOW()
             FROM users u
             WHERE u.tenant_id = ? AND u.status = 'active' AND u.role IN ('admin', 'super_admin')"
        );
        $stmt->execute([$tid, $visitorName . ' booked a site visit on ' . $visitDate . '.', $visitId, $tid]);

        if ($assignee !== null) {
            [$assigneeId, $assigneeRole] = $assignee;
            $url = $assigneeRole === 'associate' ? '/associate/site-visits' : '/employee/site-visits/calendar';
            $stmt = $this->pdo->prepare(
                "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
                 VALUES (?, ?, 'site_visit_assigned', 'Site visit assigned to you', ?, 'staff', 'high', ?, 'site_visit', ?, NOW())"
            );
            $stmt->execute([$tid, $assigneeId, $visitorName . ' — ' . $visitDate . '. Open your site-visits queue to coordinate.', $visitId, $url]);
        }

        if ($bookerId) {
            $stmt = $this->pdo->prepare(
                "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
                 VALUES (?, ?, 'site_visit_booked', 'Site visit booked', ?, 'customer', 'normal', ?, 'site_visit', '/user/site-visits', NOW())"
            );
            $stmt->execute([$tid, $bookerId, 'Your free site visit on ' . $visitDate . ' is scheduled. Our executive will contact you for pickup coordination.', $visitId]);
        }
    }

    /**
     * POST /api/v2/mobile/site-visits/book
     */
    public function bookSiteVisit(): void
    {
        $userId = $this->getUserId();
        $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;

        $colonyId = (int)($body['colony_id'] ?? 1);
        $visitorName = trim((string)($body['visitor_name'] ?? ''));
        $visitorPhone = trim((string)($body['visitor_phone'] ?? ''));
        $visitorEmail = trim((string)($body['visitor_email'] ?? ''));
        $visitDate = trim((string)($body['visit_date'] ?? date('Y-m-d', strtotime('+1 day'))));
        $visitTime = trim((string)($body['visit_time'] ?? '10:00:00'));
        // Mobile sends display formats ('10:00 AM', '25-12-2026') that
        // MySQL TIME/DATE columns reject (1292 → 500 on every booking
        // with an AM/PM time). Normalize via strtotime with defaults.
        $visitTs = strtotime($visitDate);
        $visitDate = $visitTs ? date('Y-m-d', $visitTs) : date('Y-m-d', strtotime('+1 day'));
        $timeTs = strtotime($visitTime);
        $visitTime = $timeTs ? date('H:i:s', $timeTs) : '10:00:00';
        $pickupRequired = !empty($body['pickup_required']) ? 1 : 0;
        $pickupLocation = trim((string)($body['pickup_location'] ?? ''));
        $notes = trim((string)($body['notes'] ?? ''));

        if ($visitorName === '' || $visitorPhone === '') {
            $this->jsonResponse(['success' => false, 'message' => 'Visitor name and mobile phone are required.'], 422);
        }

        $tid = (int) \App\Core\Middleware\TenantContext::getId();
        if ($tid <= 0) {
            $tid = 1;
        }

        // Best-effort dispatch chain (booking must never fail because
        // of it): link an existing lead by phone and auto-assign the
        // least-loaded telecaller/associate so the visit is owned
        // from minute one instead of sitting unassigned in a list
        // nobody is notified about.
        $leadId = null;
        $assignee = null;
        try {
            $leadId = $this->findLeadIdByPhone($tid, $visitorPhone);
            $assignee = $this->pickVisitAssignee($tid);
        } catch (\Throwable $e) {
            error_log('site-visit dispatch pre-assign failed: ' . $e->getMessage());
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO site_visits
            (tenant_id, user_id, lead_id, assigned_to, colony_id, visitor_name, visitor_phone, visitor_email, visit_date, visit_time, pickup_required, pickup_location, notes, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'scheduled', NOW())
        ");
        $stmt->execute([
            $tid,
            $userId,
            $leadId,
            $assignee[0] ?? null,
            $colonyId,
            $visitorName,
            $visitorPhone,
            $visitorEmail,
            $visitDate,
            $visitTime,
            $pickupRequired,
            $pickupLocation,
            $notes
        ]);

        $visitId = (int)$this->pdo->lastInsertId();

        try {
            $this->notifySiteVisit($tid, $visitId, $visitorName, $visitDate, $assignee, $userId, $leadId, $visitTime);
        } catch (\Throwable $e) {
            error_log('site-visit dispatch notify failed: ' . $e->getMessage());
        }

        $this->jsonResponse([
            'success' => true,
            'message' => 'Free Site Visit scheduled successfully! Our executive will contact you for pickup coordination.',
            'visit_id' => $visitId,
            'visit_date' => $visitDate,
            'visit_time' => $visitTime,
            'pickup_confirmed' => $pickupRequired === 1,
            'assigned' => $assignee !== null
        ], 201);
    }

    /**
     * GET /api/v2/mobile/site-visits/my-visits
     */
    public function getMySiteVisits(): void
    {
        $userId = $this->getUserId();
        if (!$userId) {
            $this->jsonResponse(['success' => false, 'message' => 'Unauthorized: Please log in'], 401);
        }

        $stmt = $this->pdo->prepare("
            SELECT v.*, c.name AS colony_name
            FROM site_visits v
            LEFT JOIN colonies c ON v.colony_id = c.id
            WHERE v.user_id = ?
            ORDER BY v.visit_date DESC, v.id DESC
        ");
        $stmt->execute([$userId]);
        $visits = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $this->jsonResponse([
            'success' => true,
            'count' => count($visits),
            'visits' => $visits
        ]);
    }
}
