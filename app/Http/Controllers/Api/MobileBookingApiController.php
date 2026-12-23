<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BaseController;
use App\Core\Security;
use App\Services\CacheService;
use App\Services\SyncService;
use PDO;
use App\Traits\TenantAwareTrait;

class MobileBookingApiController extends BaseController
{
    use TenantAwareTrait;
    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    public function submitInquiry()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            [$validated, $errors] = $this->validateInput($input, [
                'property_id' => 'required|integer',
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'phone' => 'required|string|max:20',
                'message' => 'required|string|max:5000',
                'subject' => 'nullable|string|max:255',
            ]);
            if (!empty($errors)) {
                $this->validationError($errors);
            }
            $input = $validated;
            $inquiry_id = $this->createInquiry($input);
            if ($inquiry_id) {
                $emailNotification = new \App\Core\EmailNotification();
                $emailNotification->sendInquiryNotification($inquiry_id);
                echo json_encode([
                    'success' => true,
                    'message' => 'Inquiry submitted successfully',
                    'inquiry_id' => $inquiry_id
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to submit inquiry']);
            }
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Inquiry Submission API error');
        }
    }

    public function startSiteVisit()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $leadId = (int)($input['lead_id'] ?? 0);
            $agentId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$leadId || !$agentId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Lead ID and Agent ID are required']);
                return;
            }
            $visitId = $this->startSiteVisitSession($leadId, $agentId);
            echo json_encode(['success' => true, 'visit_id' => $visitId]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Start Site Visit API error');
        }
    }

    public function updateSiteVisitLocation()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $visitId = (int)($input['visit_id'] ?? 0);
            $lat = isset($input['lat']) ? (float)$input['lat'] : null;
            $lng = isset($input['lng']) ? (float)$input['lng'] : null;
            if (!$visitId || $lat === null || $lng === null) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Visit ID, lat and lng are required']);
                return;
            }
            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid coordinates']);
                return;
            }
            $this->updateVisitLocation($visitId, $lat, $lng);
            echo json_encode(['success' => true, 'message' => 'Location updated']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Update Location API error');
        }
    }

    public function completeSiteVisit()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $visitId = (int)($input['visit_id'] ?? 0);
            $outcome = \App\Core\Security::sanitize($input['outcome'] ?? 'completed');
            $notes = \App\Core\Security::sanitize($input['notes'] ?? '');
            if (!$visitId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Visit ID is required']);
                return;
            }
            $this->completeVisitSession($visitId, $outcome, $notes);
            echo json_encode(['success' => true, 'message' => 'Site visit marked as completed']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Complete Visit API error');
        }
    }

    public function getSiteVisitStatus()
    {
        $this->setCorsHeaders();
        try {
            $visitId = (int)($_GET['visit_id'] ?? 0);
            if (!$visitId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Visit ID is required']);
                return;
            }
            $status = $this->getVisitStatus($visitId);
            echo json_encode(['success' => true, 'data' => $status]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Visit Status API error');
        }
    }

    public function getAvailableSlots()
    {
        $this->setCorsHeaders();
        try {
            $date = $_GET['date'] ?? date('Y-m-d');
            $slots = $this->getAvailableVisitSlots($date);
            echo json_encode(['success' => true, 'data' => $slots]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Available Slots API error');
        }
    }

    public function bookSiteVisitApi()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            [$validated, $errors] = $this->validateInput($input, [
                'property_id' => 'required|integer',
                'customer_id' => 'required|integer',
                'date' => 'required|string',
                'slot' => 'required|string',
                'name' => 'required|string',
                'phone' => 'required|string',
            ]);
            if (!empty($errors)) {
                $this->validationError($errors);
            }
            // Identity comes from the validated token only — a
            // client-supplied customer_id must never attribute the
            // visit (or its notifications) to another user
            // (security audit 2026-12-09).
            $authUserId = (int)($GLOBALS['api_user_id'] ?? 0);
            if ($authUserId <= 0) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }
            $validated['customer_id'] = $authUserId;
            $bookingId = $this->createSiteVisitBooking($validated);
            echo json_encode(['success' => true, 'booking_id' => $bookingId]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Book Site Visit API error');
        }
    }

    public function getMySiteVisits()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $status = (string)($_GET['status'] ?? '');
            $allowed = ['scheduled', 'confirmed', 'completed', 'cancelled', 'rescheduled', 'no_show'];
            if ($status !== '' && !in_array($status, $allowed, true)) {
                $status = '';
            }
            $visits = $this->getUserSiteVisits($userId, $status !== '' ? $status : null);
            echo json_encode(['success' => true, 'data' => $visits]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'My Site Visits API error');
        }
    }

    private function getAvailableVisitSlots($date)
    {
        try {
            $slots = [];
            $times = ['09:00', '10:00', '11:00', '12:00', '14:00', '15:00', '16:00', '17:00'];
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $params = [$date];
            if ($tid > 1) $params[] = $tid;
            $stmt = $this->db->prepare("SELECT visit_time, COUNT(*) as booked FROM site_visits WHERE visit_date = ? AND status IN ('scheduled', 'confirmed'){$tidSql} GROUP BY visit_time");
            $stmt->execute($params);
            $booked = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $booked[$row['visit_time']] = $row['booked'];
            }
            foreach ($times as $time) {
                $count = $booked[$time] ?? 0;
                $slots[] = ['time' => $time, 'available' => $count < 3, 'booked' => $count, 'capacity' => 3];
            }
            return $slots;
        } catch (\Throwable $e) {
            error_log("[MobileBookingApiController] getAvailableVisitSlots error: " . $e->getMessage());
            return [];
        }
    }

private function getUserSiteVisits($userId, ?string $status = null)
    {
        try {
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' AND sv.tenant_id = ?' : '';

            // Township bookings are guest-capable: visits may carry
            // user_id NULL and link to the customer only by phone.
            // Match either identity so "My visits" is not empty for
            // logged-in customers who booked with their phone number.
            $phone10 = '';
            $uStmt = $this->db->prepare("SELECT phone FROM users WHERE id = ? LIMIT 1");
            $uStmt->execute([$userId]);
            $uRow = $uStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $digits = preg_replace('/\D+/', '', (string)($uRow['phone'] ?? ''));
            if (is_string($digits) && strlen($digits) >= 10) {
                $phone10 = substr($digits, -10);
            }

            $where = '(sv.user_id = ?';
            $params = [$userId];
            if ($phone10 !== '') {
                $where .= " OR RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(sv.visitor_phone, ' ', ''), '-', ''), '+', ''), '(', ''), 10) = ?";
                $params[] = $phone10;
            }
            $where .= ')';
            if ($status !== null && $status !== '') {
                $where .= ' AND sv.status = ?';
                $params[] = $status;
            }
            if ($tid > 1) {
                $params[] = $tid;
            }

            $stmt = $this->db->prepare("
                SELECT sv.id, sv.visit_date, sv.visit_time, sv.status, sv.notes,
                       sv.visitor_name, sv.pickup_location, sv.assigned_to,
                       c.name AS colony_name, pl.plot_number,
                       au.name AS agent_name,
                       p.title as property_title, p.city as location
                FROM site_visits sv
                LEFT JOIN colonies c ON c.id = sv.colony_id
                LEFT JOIN plots pl ON pl.id = sv.plot_id
                LEFT JOIN users au ON au.id = sv.assigned_to
                LEFT JOIN properties p ON sv.property_id = p.id
                WHERE {$where}{$tidSql}
                ORDER BY sv.visit_date DESC, sv.visit_time DESC
                LIMIT 50
            ");
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $today = date('Y-m-d');
            foreach ($rows as &$row) {
                $row['id'] = (int)$row['id'];
                $row['assigned_to'] = $row['assigned_to'] !== null ? (int)$row['assigned_to'] : null;
                if (empty($row['colony_name']) && !empty($row['property_title'])) {
                    $row['colony_name'] = $row['property_title'];
                }
                if (empty($row['colony_name']) && !empty($row['location'])) {
                    $row['colony_name'] = $row['location'];
                }
                $row['display_date'] = !empty($row['visit_date'])
                    ? date('D, d M Y', strtotime((string)$row['visit_date']))
                    : '';
                $row['is_upcoming'] = ((string)($row['visit_date'] ?? '') >= $today)
                    && in_array((string)($row['status'] ?? ''), ['scheduled', 'confirmed', 'rescheduled'], true);
                if (empty($row['agent_name'])) {
                    $row['agent_name'] = null;
                }
            }
            unset($row);
            return $rows;
        } catch (\Throwable $e) {
            error_log("[MobileBookingApiController] getUserSiteVisits error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Cancel one visit for the authenticated caller. Allowed for the
     * booker (user_id or visitor_phone match) or the assigned
     * executive. Only upcoming statuses may cancel; completed /
     * already-cancelled visits return an honest 400. Notifies the
     * other party. Never trusts a bare visit id from the client.
     */
    private function cancelVisitForUser(int $visitId, int $userId, string $reason): array
    {
        $tid = (int)$this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $params = [$visitId];
        if ($tid > 1) $params[] = $tid;
        $stmt = $this->db->prepare(
            "SELECT id, tenant_id, user_id, assigned_to, visitor_name, visitor_phone, visit_date, status
             FROM site_visits WHERE id = ?{$tidSql} LIMIT 1"
        );
        $stmt->execute($params);
        $visit = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$visit) {
            return ['ok' => false, 'code' => 404, 'error' => 'Visit not found'];
        }

        $phone10 = '';
        $uStmt = $this->db->prepare("SELECT phone FROM users WHERE id = ? LIMIT 1");
        $uStmt->execute([$userId]);
        $uRow = $uStmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $digits = preg_replace('/\D+/', '', (string)($uRow['phone'] ?? ''));
        if (is_string($digits) && strlen($digits) >= 10) {
            $phone10 = substr($digits, -10);
        }
        $visitDigits = preg_replace('/\D+/', '', (string)($visit['visitor_phone'] ?? ''));
        $visitPhone10 = (is_string($visitDigits) && strlen($visitDigits) >= 10) ? substr($visitDigits, -10) : '';

        $isBooker = ((int)($visit['user_id'] ?? 0) === $userId)
            || ($phone10 !== '' && $visitPhone10 !== '' && $phone10 === $visitPhone10);
        $isAssignee = ((int)($visit['assigned_to'] ?? 0) === $userId);
        if (!$isBooker && !$isAssignee) {
            return ['ok' => false, 'code' => 404, 'error' => 'Visit not found'];
        }

        $current = (string)($visit['status'] ?? '');
        if (!in_array($current, ['scheduled', 'confirmed', 'rescheduled'], true)) {
            return ['ok' => false, 'code' => 400, 'error' => 'This visit (' . $current . ') can no longer be cancelled'];
        }

        $note = $reason !== '' ? ('Cancelled via app: ' . $reason) : 'Cancelled via app';
        $upd = $this->db->prepare(
            "UPDATE site_visits SET status = 'cancelled', notes = CONCAT_WS('\n', notes, ?) WHERE id = ?"
        );
        $upd->execute([$note, $visitId]);

        $visitTid = (int)($visit['tenant_id'] ?? ($tid > 1 ? $tid : 1));
        $notify = function (?int $targetUserId, string $title, string $message) use ($visitTid, $visitId, $userId): void {
            if (!$targetUserId || $targetUserId === $userId) {
                return;
            }
            try {
                $nStmt = $this->db->prepare(
                    "INSERT INTO notifications (tenant_id, user_id, type, title, message, sender_id, recipient_type, priority, related_id, related_type, action_url, created_at)
                     VALUES (?, ?, 'site_visit_cancelled', ?, ?, ?, 'user', 'normal', ?, 'site_visit', '/my-visits', NOW())"
                );
                $nStmt->execute([$visitTid, $targetUserId, $title, $message, $userId, $visitId]);
            } catch (\Throwable $e) {
                error_log('[MobileBookingApiController] cancel notify failed: ' . $e->getMessage());
            }
        };
        $when = !empty($visit['visit_date']) ? (string)$visit['visit_date'] : 'upcoming';
        $notify(
            !empty($visit['assigned_to']) ? (int)$visit['assigned_to'] : null,
            'Site visit cancelled',
            'The site visit on ' . $when . ' (' . ((string)($visit['visitor_name'] ?? 'visitor')) . ') was cancelled.'
        );
        $notify(
            !empty($visit['user_id']) ? (int)$visit['user_id'] : null,
            'Site visit cancelled',
            'Your site visit on ' . $when . ' was cancelled. Book a new visit anytime.'
        );

        return ['ok' => true, 'visit_id' => $visitId, 'status' => 'cancelled'];
    }

    private function rescheduleVisitSession($visitId, $newDate, $newSlot)
    {
        // Slot may arrive as display format ('10:00 AM') — TIME column needs H:i:s.
        $slotTs = strtotime((string) $newSlot);
        if ($slotTs === false) {
            return;
        }
        $newSlot = date('H:i:s', $slotTs);
        $tid = (int)$this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $params = [$newDate, $newSlot, $visitId];
        if ($tid > 1) $params[] = $tid;
        $stmt = $this->db->prepare("UPDATE site_visits SET visit_date = ?, visit_time = ?, status = 'rescheduled' WHERE id = ?{$tidSql}");
        $stmt->execute($params);
    }

    public function cancelSiteVisitApi()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            // Mobile posts JSON {visit_id, reason}; keep $_POST/$_GET
            // fallbacks for older clients. (Previously only $_GET was
            // read, so every app cancel failed with "Visit ID required".)
            $input = json_decode((string)file_get_contents('php://input'), true);
            if (!is_array($input)) {
                $input = [];
            }
            $visitId = (int)($input['visit_id'] ?? $_POST['visit_id'] ?? $_GET['visit_id'] ?? 0);
            if (!$visitId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Visit ID is required']);
                return;
            }
            $reason = \App\Core\Security::sanitize((string)($input['reason'] ?? $_POST['reason'] ?? ''));
            $result = $this->cancelVisitForUser($visitId, $userId, $reason);
            if (!$result['ok']) {
                http_response_code((int)$result['code']);
                echo json_encode(['success' => false, 'error' => $result['error']]);
                return;
            }
            echo json_encode([
                'success' => true,
                'message' => 'Site visit cancelled',
                'data' => ['visit_id' => $result['visit_id'], 'status' => $result['status']],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Cancel Site Visit API error');
        }
    }

    public function rescheduleSiteVisitApi()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $visitId = (int)($input['visit_id'] ?? 0);
            $newDate = $input['date'] ?? null;
            $newSlot = $input['slot'] ?? null;
            if (!$visitId || !$newDate || !$newSlot) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Visit ID, date and slot are required']);
                return;
            }
            // Ownership: only the booker (user_id/phone) or the assigned
            // executive may reschedule; only upcoming visits.
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $vParams = [$visitId];
            if ($tid > 1) $vParams[] = $tid;
            $vStmt = $this->db->prepare("SELECT tenant_id, user_id, assigned_to, visitor_phone, status FROM site_visits WHERE id = ?{$tidSql} LIMIT 1");
            $vStmt->execute($vParams);
            $visit = $vStmt->fetch(PDO::FETCH_ASSOC);
            if (!$visit) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Visit not found']);
                return;
            }
            $ownerIds = [(int)($visit['user_id'] ?? 0), (int)($visit['assigned_to'] ?? 0)];
            $phoneOk = false;
            if (!empty($visit['visitor_phone'])) {
                $uStmt = $this->db->prepare("SELECT phone FROM users WHERE id = ? LIMIT 1");
                $uStmt->execute([$userId]);
                $uRow = $uStmt->fetch(PDO::FETCH_ASSOC) ?: [];
                $a = preg_replace('/\D+/', '', (string)($uRow['phone'] ?? ''));
                $b = preg_replace('/\D+/', '', (string)$visit['visitor_phone']);
                $phoneOk = is_string($a) && is_string($b) && strlen($a) >= 10 && strlen($b) >= 10
                    && substr($a, -10) === substr($b, -10);
            }
            if (!in_array($userId, $ownerIds, true) && !$phoneOk) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Visit not found']);
                return;
            }
            if (!in_array((string)($visit['status'] ?? ''), ['scheduled', 'confirmed', 'rescheduled'], true)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'This visit can no longer be rescheduled']);
                return;
            }
            $newDate = \App\Core\Security::sanitize((string)$newDate);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $newDate)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid date format (YYYY-MM-DD)']);
                return;
            }
            $newSlot = \App\Core\Security::sanitize((string)$newSlot);
            $this->rescheduleVisitSession($visitId, $newDate, $newSlot);

            // Notify both sides of the reschedule (assignee + booker when
            // they differ from the caller) so nobody shows up at the old time.
            try {
                $slotTs = strtotime($newSlot);
                $slotLabel = $slotTs !== false ? date('h:i A', $slotTs) : $newSlot;
                $visitTid = (int)($visit['tenant_id'] ?? ($tid > 1 ? $tid : 1));
                $notifyTargets = [];
                if (!empty($visit['assigned_to'])) {
                    $notifyTargets[] = (int)$visit['assigned_to'];
                }
                if (!empty($visit['user_id'])) {
                    $notifyTargets[] = (int)$visit['user_id'];
                }
                foreach (array_unique($notifyTargets) as $targetId) {
                    if ($targetId === $userId) {
                        continue;
                    }
                    $nStmt = $this->db->prepare(
                        "INSERT INTO notifications (tenant_id, user_id, type, title, message, sender_id, recipient_type, priority, related_id, related_type, action_url, created_at)
                         VALUES (?, ?, 'site_visit_rescheduled', 'Site visit rescheduled', ?, ?, 'user', 'normal', ?, 'site_visit', '/site-visits', NOW())"
                    );
                    $nStmt->execute([$visitTid, $targetId, 'A site visit was rescheduled to ' . $newDate . ' at ' . $slotLabel . '.', $userId, $visitId]);
                }
            } catch (\Throwable $e) {
                error_log('[MobileBookingApiController] reschedule notify failed: ' . $e->getMessage());
            }

            echo json_encode(['success' => true, 'message' => 'Site visit rescheduled']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Reschedule Site Visit API error');
        }
    }

    /**
     * POST /site-visit/{id}/feedback — the visitor rates a completed
     * site visit. Booker-only; the assigned executive is notified so
     * frontline quality is visible on their desk too.
     */
    public function submitSiteVisitFeedback($id)
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $rating = (int)($input['rating'] ?? 0);
            $feedback = trim((string)($input['feedback'] ?? ''));
            if ($rating < 1 || $rating > 5) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Rating must be between 1 and 5']);
                return;
            }
            if (mb_strlen($feedback) > 1000) {
                $feedback = mb_substr($feedback, 0, 1000);
            }
            $visitId = (int)$id;
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $vParams = [$visitId];
            if ($tid > 1) {
                $vParams[] = $tid;
            }
            $vStmt = $this->db->prepare("SELECT tenant_id, user_id, assigned_to, visitor_phone, status FROM site_visits WHERE id = ?{$tidSql} LIMIT 1");
            $vStmt->execute($vParams);
            $visit = $vStmt->fetch(PDO::FETCH_ASSOC);
            if (!$visit) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Visit not found']);
                return;
            }
            $phoneOk = false;
            if (!empty($visit['visitor_phone'])) {
                $uStmt = $this->db->prepare("SELECT phone FROM users WHERE id = ? LIMIT 1");
                $uStmt->execute([$userId]);
                $uRow = $uStmt->fetch(PDO::FETCH_ASSOC) ?: [];
                $a = preg_replace('/\D+/', '', (string)($uRow['phone'] ?? ''));
                $b = preg_replace('/\D+/', '', (string)$visit['visitor_phone']);
                $phoneOk = is_string($a) && is_string($b) && strlen($a) >= 10 && strlen($b) >= 10
                    && substr($a, -10) === substr($b, -10);
            }
            $isBooker = ((int)($visit['user_id'] ?? 0) === $userId) || $phoneOk;
            if (!$isBooker) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Visit not found']);
                return;
            }
            if ((string)($visit['status'] ?? '') !== 'completed') {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Feedback can be given only after the visit is completed']);
                return;
            }
            $upd = $this->db->prepare("UPDATE site_visits SET rating = ?, feedback = ? WHERE id = ?");
            $upd->execute([$rating, $feedback !== '' ? $feedback : null, $visitId]);

            if (!empty($visit['assigned_to']) && (int)$visit['assigned_to'] !== $userId) {
                try {
                    $visitTid = (int)($visit['tenant_id'] ?? ($tid > 1 ? $tid : 1));
                    $nStmt = $this->db->prepare(
                        "INSERT INTO notifications (tenant_id, user_id, type, title, message, sender_id, recipient_type, priority, related_id, related_type, action_url, created_at)
                         VALUES (?, ?, 'site_visit_feedback', 'Site visit rated {$rating}★', ?, ?, 'user', 'normal', ?, 'site_visit', '/site-visits', NOW())"
                    );
                    $nStmt->execute([$visitTid, (int)$visit['assigned_to'], $feedback !== '' ? $feedback : 'The visitor rated the visit ' . $rating . '/5.', $userId, $visitId]);
                } catch (\Throwable $e) {
                    error_log('[MobileBookingApiController] feedback notify failed: ' . $e->getMessage());
                }
            }

            echo json_encode(['success' => true, 'message' => 'Thanks! Your feedback was saved.']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Site Visit Feedback API error');
        }
    }

    public function listBookings()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $bookings = $this->getBookingsData($userId);
            echo json_encode(['success' => true, 'data' => $bookings]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'List Bookings API error');
        }
    }

    public function bookingDetail($id)
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $booking = $this->getBookingDetailData($userId, (int)$id);
            echo json_encode(['success' => true, 'data' => $booking]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Booking Detail API error');
        }
    }

    public function recordBookingPayment($id)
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
            $amount = (float)($input['amount'] ?? 0);
            $paymentMethod = \App\Core\Security::sanitize($input['payment_method'] ?? 'cash');
            if ($amount <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Valid amount is required']);
                return;
            }
            $paymentId = $this->recordPayment($userId, (int)$id, $amount, $paymentMethod);
            echo json_encode(['success' => true, 'payment_id' => $paymentId]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Record Payment API error');
        }
    }

    public function createBookingRequest()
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
            $bookingDate = !empty($input['booking_date']) ? (string)$input['booking_date'] : date('Y-m-d');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate)) {
                $bookingDate = date('Y-m-d');
            }
            $tid = (int)$this->tenantId();
            if ($tid < 1) {
                $tid = 1;
            }

            $plotId = (int)($input['plot_id'] ?? 0);
            $propertyId = (int)($input['property_id'] ?? 0);

            if ($plotId > 0) {
                // Plot booking (the app's main flow). The legacy payload
                // sent the plot id AS property_id, which dies on
                // fk_bookings_property_id — bookings.property_id must
                // reference `properties`, so plots go to plot_id/colony_id.
                $pStmt = $this->db->prepare(
                    "SELECT id, colony_id, status, total_price FROM plots WHERE id = ? AND tenant_id = ? LIMIT 1"
                );
                $pStmt->execute([$plotId, $tid]);
                $plot = $pStmt->fetch(PDO::FETCH_ASSOC);
                if (!$plot) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'error' => 'Plot not found']);
                    return;
                }
                if (!in_array((string)$plot['status'], ['available', 'hold'], true)) {
                    http_response_code(409);
                    echo json_encode(['success' => false, 'error' => 'Plot is not available']);
                    return;
                }
                $total = (float)($plot['total_price'] ?? 0);
                // Credit the customer's sponsor even when the booking is
                // made directly: customers often book straight with the
                // company to avoid someone else getting a commission.
                $sponsorId = 0;
                try {
                    $sp = $this->db->prepare("SELECT referred_by FROM users WHERE id = ? LIMIT 1");
                    $sp->execute([$userId]);
                    $sponsorId = (int)($sp->fetchColumn() ?: 0);
                    if ($sponsorId <= 0) {
                        $sp2 = $this->db->prepare("SELECT sponsor_user_id FROM mlm_profiles WHERE user_id = ? LIMIT 1");
                        $sp2->execute([$userId]);
                        $sponsorId = (int)($sp2->fetchColumn() ?: 0);
                    }
                } catch (\Throwable $sponsorError) {
                    error_log('createBookingRequest sponsor lookup: ' . $sponsorError->getMessage());
                }
                $ins = $this->db->prepare(
                    "INSERT INTO bookings
                       (tenant_id, customer_id, property_id, plot_id, colony_id, booking_date,
                        total_price, total_amount, booking_amount, amount, associate_id, status, payment_status, created_at, updated_at)
                     VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, 0, ?, 'pending', 'pending', NOW(), NOW())"
                );
                $ins->execute([$tid, $userId, $plotId, (int)$plot['colony_id'], $bookingDate, $total, $total, $total, $sponsorId]);
                $bookingId = (int)$this->db->lastInsertId();
                $number = 'APS-BK-' . date('Ymd') . '-' . str_pad((string)$bookingId, 5, '0', STR_PAD_LEFT);
                $this->db->prepare("UPDATE bookings SET booking_number = ? WHERE id = ?")->execute([$number, $bookingId]);
                echo json_encode(['success' => true, 'booking_id' => $bookingId, 'booking_number' => $number]);
                return;
            }

            if ($propertyId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'plot_id or property_id is required']);
                return;
            }
            $prStmt = $this->db->prepare(
                "SELECT id, price FROM properties WHERE id = ? AND tenant_id = ? LIMIT 1"
            );
            $prStmt->execute([$propertyId, $tid]);
            $property = $prStmt->fetch(PDO::FETCH_ASSOC);
            if (!$property) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Property not found']);
                return;
            }
            $total = (float)($property['price'] ?? 0);
            $ins = $this->db->prepare(
                "INSERT INTO bookings
                   (tenant_id, customer_id, property_id, booking_date,
                    total_price, total_amount, booking_amount, amount, status, payment_status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'pending', 'pending', NOW(), NOW())"
            );
            $ins->execute([$tid, $userId, $propertyId, $bookingDate, $total, $total, $total]);
            $bookingId = (int)$this->db->lastInsertId();
            $number = 'APS-BK-' . date('Ymd') . '-' . str_pad((string)$bookingId, 5, '0', STR_PAD_LEFT);
            $this->db->prepare("UPDATE bookings SET booking_number = ? WHERE id = ?")->execute([$number, $bookingId]);
            echo json_encode(['success' => true, 'booking_id' => $bookingId, 'booking_number' => $number]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Create Booking API error');
        }
    }

    public function updateBooking($id)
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
            $this->updateBookingRecord($userId, (int)$id, $input);
            echo json_encode(['success' => true, 'message' => 'Booking updated']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Update Booking API error');
        }
    }

    public function cancelBooking($id)
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $this->cancelBookingRecord($userId, (int)$id);
            echo json_encode(['success' => true, 'message' => 'Booking cancelled']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Cancel Booking API error');
        }
    }

    private function getBookingsData($userId)
    {
        $tid = (int)$this->tenantId();
        $tidSql = $tid > 1 ? ' AND b.tenant_id = ?' : '';
        $params = [$userId];
        if ($tid > 1) $params[] = $tid;
        $stmt = $this->db->prepare("
            SELECT b.id, b.booking_number, b.booking_date, b.amount, b.total_amount,
                   b.payment_status, b.status, b.plot_id, b.colony_id, b.created_at,
                   p.title as property_title,
                   p.price as property_price,
                   pl.plot_number, pl.status as plot_status, pl.hold_expires_at
            FROM bookings b
            LEFT JOIN properties p ON b.property_id = p.id
            LEFT JOIN plots pl ON pl.id = b.plot_id
            WHERE b.customer_id = ?{$tidSql}
            ORDER BY b.created_at DESC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getBookingDetailData($userId, $bookingId)
    {
        $tid = (int)$this->tenantId();
        $tidSql = $tid > 1 ? ' AND b.tenant_id = ?' : '';
        $params = [$bookingId, $userId];
        if ($tid > 1) $params[] = $tid;
        $stmt = $this->db->prepare("
            SELECT b.*, p.title as property_title, p.price as property_price,
                   u.name as customer_name, u.email as customer_email
            FROM bookings b
            LEFT JOIN properties p ON b.property_id = p.id
            LEFT JOIN users u ON b.customer_id = u.id
            WHERE b.id = ? AND b.customer_id = ?{$tidSql}
        ");
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function recordPayment($userId, $bookingId, $amount, $paymentMethod)
    {
        $tid = (int)$this->tenantId();
        $this->db->beginTransaction();
        try {
            $tidSql = $tid > 1 ? ', tenant_id' : '';
            $tidVal = $tid > 1 ? ', ?' : '';
            $stmt = $this->db->prepare("INSERT INTO payments (booking_id, user_id, amount, gateway, status, created_at{$tidSql}) VALUES (?, ?, ?, ?, 'completed', NOW(){$tidVal})");
            $params = [$bookingId, $userId, $amount, $paymentMethod];
            if ($tid > 1) $params[] = $tid;
            $stmt->execute($params);
            $paymentId = $this->db->lastInsertId();

            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $params = [$amount, $bookingId, $userId];
            if ($tid > 1) $params[] = $tid;
            $stmt = $this->db->prepare("UPDATE bookings SET amount = amount + ?, status = CASE WHEN amount >= total_amount THEN 'completed' ELSE 'partial' END WHERE id = ? AND customer_id = ?{$tidSql}");
            $stmt->execute($params);

            $this->db->commit();
            return $paymentId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function updateBookingRecord($userId, $bookingId, $data)
    {
        $tid = (int)$this->tenantId();
        $updates = [];
        $params = [];
        $allowed = ['booking_date', 'amount', 'status'];
        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = ?";
                $params[] = \App\Core\Security::sanitize($data[$field]);
            }
        }
        if (!empty($updates)) {
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $params[] = $userId;
            $params[] = $bookingId;
            if ($tid > 1) $params[] = $tid;
            $stmt = $this->db->prepare("UPDATE bookings SET " . implode(', ', $updates) . " WHERE customer_id = ? AND id = ?{$tidSql}");
            $stmt->execute($params);
        }
    }

    private function cancelBookingRecord($userId, $bookingId)
    {
        $tid = (int)$this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $params = [$bookingId, $userId];
        if ($tid > 1) $params[] = $tid;
        $stmt = $this->db->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND customer_id = ?{$tidSql}");
        $stmt->execute($params);
    }

    private function createInquiry(array $data): int
    {
        $tid = (int)$this->tenantId();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0) ?: null;
        $stmt = $this->db->prepare(
            "INSERT INTO inquiries (tenant_id, user_id, name, email, phone, subject, message, property_id, type, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'property', 'new', NOW())"
        );
        $stmt->execute([
            $tid,
            $userId,
            (string)$data['name'],
            (string)$data['email'],
            (string)$data['phone'],
            $data['subject'] ?? null,
            (string)$data['message'],
            (int)$data['property_id'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    private function startSiteVisitSession(int $leadId, int $agentId): int
    {
        $tid = (int)$this->tenantId();
        $stmt = $this->db->prepare(
            "INSERT INTO site_visits (tenant_id, lead_id, agent_id, assigned_to, visit_date, visit_time, status, checkin_time, created_at)
             VALUES (?, ?, ?, ?, CURDATE(), CURTIME(), 'in_progress', NOW(), NOW())"
        );
        $stmt->execute([$tid, $leadId, $agentId, $agentId]);
        return (int)$this->db->lastInsertId();
    }

    private function updateVisitLocation(int $visitId, float $lat, float $lng): void
    {
        $tid = (int)$this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $params = [$lat, $lng, $visitId];
        if ($tid > 1) {
            $params[] = $tid;
        }
        $stmt = $this->db->prepare(
            "UPDATE site_visits SET checkin_lat = ?, checkin_lng = ?, checkin_time = COALESCE(checkin_time, NOW()) WHERE id = ?{$tidSql}"
        );
        $stmt->execute($params);
    }

    private function completeVisitSession(int $visitId, string $outcome, string $notes): void
    {
        $tid = (int)$this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $params = [$outcome, $notes, $visitId];
        if ($tid > 1) {
            $params[] = $tid;
        }
        $stmt = $this->db->prepare(
            "UPDATE site_visits SET status = 'completed', feedback = ?, notes = ?, completed_at = NOW() WHERE id = ?{$tidSql}"
        );
        $stmt->execute($params);
    }

    private function getVisitStatus(int $visitId): ?array
    {
        $tid = (int)$this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $params = [$visitId];
        if ($tid > 1) {
            $params[] = $tid;
        }
        $stmt = $this->db->prepare(
            "SELECT id, lead_id, agent_id, property_id, visit_date, visit_time, status, checkin_lat, checkin_lng, checkin_time, completed_at, feedback, notes
             FROM site_visits WHERE id = ?{$tidSql} LIMIT 1"
        );
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Existing lead id for a visitor phone (digits-normalized last-10
     * match, tenant-scoped), or null. Mirrors the dispatch chain in
     * MobileTownshipApiController::bookSiteVisit.
     */
    private function findLeadIdByPhoneForVisit(int $tid, string $phone): ?int
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $tail = strlen($digits) > 10 ? substr($digits, -10) : $digits;
        if ($tail === '') {
            return null;
        }
        $stmt = $this->db->prepare(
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
     * Assignee for a mobile booking, delegated to the ONE assigner:
     * SiteVisitDispatchService::pickAssignee() (weighted score, tenant-scoped).
     * Kept as a thin tuple adapter because this controller's notification
     * helper consumes [user_id, role].
     *
     * @return array{0: int, 1: string}|null
     */
    private function pickVisitAssigneeForBooking(int $tid): ?array
    {
        try {
            $pdo = $this->db->getConnection();
            if (!$pdo instanceof \PDO) {
                return null;
            }
            $pick = (new \App\Services\CRM\SiteVisitDispatchService($pdo))->pickAssignee($tid);
        } catch (\Throwable $e) {
            error_log('mobile booking visit assignee pick failed: ' . $e->getMessage());
            return null;
        }
        return $pick !== null ? [$pick['user_id'], $pick['role']] : null;
    }

    private function notifyBookedSiteVisit(int $tid, int $visitId, string $visitorName, string $visitDate, ?array $assignee, int $bookerId, ?int $leadId = null, string $visitTime = ''): void
    {
        // Task on assign (mirrors MobileTownshipApiController): the
        // executive's crm_tasks queue gets a 'visit' task due on the
        // visit date so reminders/tasks surface it, not just the bell.
        if ($assignee !== null) {
            try {
                $when = trim($visitDate . ' ' . $visitTime);
                $stmt = $this->db->prepare(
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

        $stmt = $this->db->prepare(
            "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
             SELECT ?, u.id, 'site_visit_new', 'New site visit booked', ?, 'admin', 'high', ?, 'site_visit', '/admin/site-visits', NOW()
             FROM users u
             WHERE u.tenant_id = ? AND u.status = 'active' AND u.role IN ('admin', 'super_admin')"
        );
        $stmt->execute([$tid, $visitorName . ' booked a site visit on ' . $visitDate . '.', $visitId, $tid]);

        if ($assignee !== null) {
            [$assigneeId, $assigneeRole] = $assignee;
            $url = $assigneeRole === 'associate' ? '/associate/site-visits' : '/employee/site-visits/calendar';
            $stmt = $this->db->prepare(
                "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
                 VALUES (?, ?, 'site_visit_assigned', 'Site visit assigned to you', ?, 'staff', 'high', ?, 'site_visit', ?, NOW())"
            );
            $stmt->execute([$tid, $assigneeId, $visitorName . ' — ' . $visitDate . '. Open your site-visits queue to coordinate.', $visitId, $url]);
        }

        if ($bookerId > 0) {
            $stmt = $this->db->prepare(
                "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
                 VALUES (?, ?, 'site_visit_booked', 'Site visit booked', ?, 'customer', 'normal', ?, 'site_visit', '/user/site-visits', NOW())"
            );
            $stmt->execute([$tid, $bookerId, 'Your free site visit on ' . $visitDate . ' is scheduled. Our executive will contact you for pickup coordination.', $visitId]);
        }
    }

    private function createSiteVisitBooking(array $data): int
    {
        // Slot may arrive as display format ('10:00 AM') — TIME column needs H:i:s.
        $slotTs = strtotime((string) ($data['slot'] ?? ''));
        $data['slot'] = $slotTs ? date('H:i:s', $slotTs) : '10:00:00';
        $tid = (int)$this->tenantId();

        // Best-effort dispatch (never fails the booking): link lead by
        // phone, auto-assign least-loaded telecaller/associate.
        $leadId = null;
        $assignee = null;
        try {
            $leadId = $this->findLeadIdByPhoneForVisit($tid, (string)$data['phone']);
            $assignee = $this->pickVisitAssigneeForBooking($tid);
        } catch (\Throwable $e) {
            error_log('site-visit dispatch pre-assign failed: ' . $e->getMessage());
        }

        $ownerId = $this->resolveListingOwnerId((int)$data['property_id'], $tid);

        $stmt = $this->db->prepare(
            "INSERT INTO site_visits (tenant_id, property_id, owner_id, user_id, lead_id, assigned_to, visitor_name, visitor_phone, visit_date, visit_time, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'scheduled', NOW())"
        );
        $stmt->execute([
            $tid,
            (int)$data['property_id'],
            $ownerId,
            (int)$data['customer_id'],
            $leadId,
            $assignee[0] ?? null,
            (string)$data['name'],
            (string)$data['phone'],
            (string)$data['date'],
            (string)$data['slot'],
        ]);
        $visitId = (int)$this->db->lastInsertId();

        if ($ownerId !== null) {
            try {
                (new \App\Services\NotificationService($this->db))->notify(
                    'site_visit',
                    'New site visit request for your listing on ' . (string)$data['date'] . ' by ' . (string)$data['name'] . '.',
                    $ownerId,
                    '/user/site-visits',
                    'New Site Visit on Your Listing'
                );
            } catch (\Throwable $e) {
                error_log('site-visit owner notify failed: ' . $e->getMessage());
            }
        }

        try {
            $this->notifyBookedSiteVisit($tid, $visitId, (string)$data['name'], (string)$data['date'], $assignee, (int)$data['customer_id'], $leadId, (string)$data['slot']);
        } catch (\Throwable $e) {
            error_log('site-visit dispatch notify failed: ' . $e->getMessage());
        }

        return $visitId;
    }

    /**
     * Resolve the marketplace listing owner for a visit's property_id.
     * Company colony visits have no user_properties row and stay NULL.
     */
    private function resolveListingOwnerId(int $propertyId, int $tenantId): ?int
    {
        if ($propertyId <= 0) {
            return null;
        }
        try {
            $stmt = $this->db->prepare(
                "SELECT user_id FROM user_properties WHERE id = ? AND tenant_id = ? AND user_id IS NOT NULL LIMIT 1"
            );
            $stmt->execute([$propertyId, $tenantId]);
            $ownerId = $stmt->fetchColumn();
            return ($ownerId !== false && (int)$ownerId > 0) ? (int)$ownerId : null;
        } catch (\Throwable $e) {
            error_log('site-visit owner resolve failed: ' . $e->getMessage());
            return null;
        }
    }
}
