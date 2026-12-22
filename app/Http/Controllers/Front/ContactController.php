<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Front\PageController;
use App\Core\Database\Database;
use Exception;
use App\Traits\TenantAwareTrait;

class ContactController extends PageController
{
    use TenantAwareTrait;
    public function contact()
    {
        return parent::contact();
    }

    public function serviceInterest()
    {
        return parent::serviceInterest();
    }

    public function handleQuickInquiry()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $service = trim($_POST['service'] ?? '');
        $message = trim($_POST['message'] ?? '');
        // The site-visit modal marks email optional; only name/phone/service/message are required.
        $isXhr = !empty($_SERVER['HTTP_X_REQUESTED_WITH']);

        $errors = [];
        if ($name === '') { $errors[] = 'name'; }
        if ($phone === '' || !preg_match('/^[0-9+\-\s]{10,20}$/', $phone)) { $errors[] = 'phone'; }
        if ($service === '') { $errors[] = 'service'; }
        if ($message === '') { $errors[] = 'message'; }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'email'; }

        $success = false;
        $reply = '';
        if (!empty($errors)) {
            $reply = 'Please fill the required fields (name, 10-digit phone, service, message) with a valid email if given.';
            $_SESSION['error'] = $reply;
        } else {
            try {
                $pdo = Database::getInstance()->getConnection();
                $tid = (int) $this->tenantId();
                // The inquiries table is the one with a live admin desk
                // (/admin/inquiries); contact_submissions had no reader.
                $stmt = $pdo->prepare("
                    INSERT INTO inquiries (name, email, phone, subject, message, type, status, tenant_id, created_at)
                    VALUES (?, ?, ?, ?, ?, 'general', 'new', ?, NOW())
                ");
                $stmt->execute([$name, $email, $phone, mb_substr($service, 0, 255), $message, $tid > 0 ? $tid : 1]);
                $inquiryId = (int) $pdo->lastInsertId();

                // The modal is a site-visit BOOKING request, not just a message:
                // mirror it into site_visits so the requested date/time reaches
                // the visit desk (/admin/site-visits). The inquiries row stays
                // the inbox record; a visit failure never loses the inquiry.
                try {
                    $visitDateRaw = trim((string) ($_POST['visit_date'] ?? ''));
                    $visitDate = $visitDateRaw !== '' ? \DateTimeImmutable::createFromFormat('Y-m-d', $visitDateRaw) : false;
                    if ($visitDate !== false && $visitDate && $visitDate->format('Y-m-d') === $visitDateRaw) {
                        $visitTimeRaw = trim((string) ($_POST['visit_time'] ?? ''));
                        $visitTime = null;
                        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $visitTimeRaw)) {
                            $visitTime = strlen($visitTimeRaw) === 5 ? $visitTimeRaw . ':00' : $visitTimeRaw;
                        } elseif (stripos($visitTimeRaw, 'morning') !== false) {
                            $visitTime = '10:00:00';
                        } elseif (stripos($visitTimeRaw, 'afternoon') !== false) {
                            $visitTime = '14:00:00';
                        }

                        $colonyId = null;
                        if ($service !== '' && preg_match('/-\s*(.+)$/', $service, $m)) {
                            $colonyStmt = $pdo->prepare("SELECT id FROM colonies WHERE name = ? AND is_active = 1 LIMIT 1");
                            $colonyStmt->execute([trim($m[1])]);
                            $colonyFound = $colonyStmt->fetchColumn();
                            if ($colonyFound !== false) { $colonyId = (int) $colonyFound; }
                        }

                        $visitStmt = $pdo->prepare("
                            INSERT INTO site_visits (tenant_id, colony_id, user_id, visitor_name, visitor_phone,
                                                     visitor_email, visit_date, visit_time, pickup_required,
                                                     pickup_location, status, notes, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, 'scheduled', ?, NOW())
                        ");
                        $visitStmt->execute([
                            $tid > 0 ? $tid : 1,
                            $colonyId,
                            !empty($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
                            $name,
                            $phone,
                            $email !== '' ? $email : null,
                            $visitDate->format('Y-m-d'),
                            $visitTime,
                            mb_substr($message, 0, 255),
                            'Website Free Site Visit request (inquiry #' . $inquiryId . '). Service: ' . $service,
                        ]);
                    }
                } catch (\Throwable $ve) {
                    error_log('Quick site visit bridge error: ' . $ve->getMessage());
                }

                try {
                    $notifService = new \App\Services\NotificationService($this->db);
                    $notifService->notify('inquiry', "New website site-visit request from {$name} ({$phone}).", null, "/admin/inquiries/view/{$inquiryId}", "New Site Visit Request: {$name}");
                    \App\Core\Cache::delete('admin_notify_inquiries_pending');
                } catch (\Throwable $ne) {
                    error_log('Quick inquiry notify error: ' . $ne->getMessage());
                }

                $success = true;
                $reply = 'Thank you! Your request has been received. Our team will contact you within 2 hours.';
                $_SESSION['success'] = $reply;
            } catch (\Throwable $e) {
                error_log("Quick inquiry form error: " . $e->getMessage());
                $reply = 'Something went wrong. Please try again.';
                $_SESSION['error'] = $reply;
            }
        }

        if ($isXhr) {
            // The modal JS must know whether the request was actually saved.
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => $success, 'message' => $reply]);
            unset($_SESSION['success'], $_SESSION['error']);
            return;
        }
        $this->redirect(BASE_URL . '#contact');
    }

    public function scheduleMeeting()
    {
        return parent::scheduleMeeting();
    }

    public function handleScheduleMeeting()
    {
        return parent::handleScheduleMeeting();
    }

    public function support()
    {
        return parent::support();
    }
}