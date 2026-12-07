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
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'User ID is required']);
                return;
            }
            $visits = $this->getUserSiteVisits($userId);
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

private function getUserSiteVisits($userId)
    {
        try {
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' AND sv.tenant_id = ?' : '';
            $params = [$userId];
            if ($tid > 1) $params[] = $tid;
            $stmt = $this->db->prepare("
                SELECT sv.id, sv.visit_date, sv.visit_time, sv.status, sv.notes,
                       p.title as property_title, p.city as location
                FROM site_visits sv
                LEFT JOIN properties p ON sv.property_id = p.id
                WHERE sv.user_id = ?{$tidSql}
                ORDER BY sv.visit_date DESC
                LIMIT 20
            ");
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("[MobileBookingApiController] getUserSiteVisits error: " . $e->getMessage());
            return [];
        }
    }

    private function cancelVisitSession($visitId)
    {
        $tid = (int)$this->tenantId();
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $params = [$visitId];
        if ($tid > 1) $params[] = $tid;
        $stmt = $this->db->prepare("UPDATE site_visits SET status = 'cancelled' WHERE id = ?{$tidSql}");
        $stmt->execute($params);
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
            $visitId = (int)($_GET['visit_id'] ?? 0);
            if (!$visitId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Visit ID is required']);
                return;
            }
            $this->cancelVisitSession($visitId);
            echo json_encode(['success' => true, 'message' => 'Site visit cancelled']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Cancel Site Visit API error');
        }
    }

    public function rescheduleSiteVisitApi()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $visitId = (int)($input['visit_id'] ?? 0);
            $newDate = $input['date'] ?? null;
            $newSlot = $input['slot'] ?? null;
            if (!$visitId || !$newDate || !$newSlot) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Visit ID, date and slot are required']);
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
            echo json_encode(['success' => true, 'message' => 'Site visit rescheduled']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Reschedule Site Visit API error');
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
            [$validated, $errors] = $this->validateInput($input, [
                'property_id' => 'required|integer',
                'booking_date' => 'nullable|string',
            ]);
            if (!empty($errors)) {
                $this->validationError($errors);
            }
            $bookingId = $this->createBooking($userId, $validated);
            echo json_encode(['success' => true, 'booking_id' => $bookingId]);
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
            SELECT b.id, b.booking_date, b.amount, b.status, b.created_at,
                   p.title as property_title,
                   p.price as property_price
            FROM bookings b
            LEFT JOIN properties p ON b.property_id = p.id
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

    private function createBooking($userId, $data)
    {
        $tid = (int)$this->tenantId();
        $tidSql = $tid > 1 ? ', tenant_id' : '';
        $tidVal = $tid > 1 ? ', ?' : '';
        $params = [$userId, $data['property_id'], $data['booking_date'] ?? date('Y-m-d')];
        if ($tid > 1) $params[] = $tid;
        $stmt = $this->db->prepare("INSERT INTO bookings (customer_id, property_id, booking_date, amount, status, created_at{$tidSql}) VALUES (?, ?, ?, 0, 'pending', NOW(){$tidVal})");
        $stmt->execute($params);
        return $this->db->lastInsertId();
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

    private function createSiteVisitBooking(array $data): int
    {
        // Slot may arrive as display format ('10:00 AM') — TIME column needs H:i:s.
        $slotTs = strtotime((string) ($data['slot'] ?? ''));
        $data['slot'] = $slotTs ? date('H:i:s', $slotTs) : '10:00:00';
        $tid = (int)$this->tenantId();
        $stmt = $this->db->prepare(
            "INSERT INTO site_visits (tenant_id, property_id, user_id, visitor_name, visitor_phone, visit_date, visit_time, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'scheduled', NOW())"
        );
        $stmt->execute([
            $tid,
            (int)$data['property_id'],
            (int)$data['customer_id'],
            (string)$data['name'],
            (string)$data['phone'],
            (string)$data['date'],
            (string)$data['slot'],
        ]);
        return (int)$this->db->lastInsertId();
    }
}
