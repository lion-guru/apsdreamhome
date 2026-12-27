<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BaseController;
use App\Core\Security;
use PDO;
use App\Traits\TenantAwareTrait;

class MobileUserApiController extends BaseController
{
    use TenantAwareTrait;
    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    public function getUserProfile()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'User ID is required']);
                return;
            }
            $profile = $this->getUserProfileData($userId);
            echo json_encode(['success' => true, 'data' => $profile]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'User Profile API error');
        }
    }

    /**
     * S765: public company info for the Flutter About page. It called
     * /api/v2/mobile/site-settings, which had no backend route, so the
     * company block never loaded.
     */
    public function getSiteSettings()
    {
        $this->setCorsHeaders();
        try {
            $tid = (int)$this->tenantId();
            $stmt = $this->db->prepare(
                "SELECT company_name, phone, email, address, description, website, city, state, pincode FROM company_settings WHERE tenant_id = ? ORDER BY id ASC LIMIT 1"
            );
            $stmt->execute([$tid > 1 ? $tid : 1]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            echo json_encode(['success' => true, 'data' => $row]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Site Settings API error');
        }
    }

    /** S765: public gallery for the Flutter Gallery page. */
    public function getGallery()
    {
        $this->setCorsHeaders();
        try {
            $tid = (int)$this->tenantId();
            $stmt = $this->db->prepare(
                "SELECT id, title, image_path, category, caption, description, sort_order FROM gallery WHERE status = 'active' AND tenant_id = ? ORDER BY sort_order ASC, id ASC LIMIT 200"
            );
            $stmt->execute([$tid > 1 ? $tid : 1]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            echo json_encode(['success' => true, 'data' => $rows]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Gallery API error');
        }
    }

    /** S765: the signed-in user's agreements, ownership-scoped. */
    public function getUserAgreements()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $tid = (int)$this->tenantId();
            $stmt = $this->db->prepare(
                "SELECT a.id, a.agreement_number, a.status, a.total_value, a.agreement_date, a.created_at,
                        p.plot_number, c.name AS colony_name, pb.booking_number
                 FROM agreements a
                 LEFT JOIN plots p ON p.id = a.plot_id
                 LEFT JOIN colonies c ON c.id = p.colony_id
                 LEFT JOIN plot_bookings pb ON pb.id = a.booking_id
                 WHERE a.tenant_id = ? AND (a.party_b_id = ? OR a.party_a_id = ? OR a.created_by = ?)
                 ORDER BY a.created_at DESC LIMIT 100"
            );
            $stmt->execute([$tid > 1 ? $tid : 1, $userId, $userId, $userId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            echo json_encode(['success' => true, 'data' => $rows]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'User Agreements API error');
        }
    }

    /** One owned agreement (detail page). Ownership mirrors the list. */
    public function getUserAgreementDetail($id)
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $tid = (int)$this->tenantId();
            $stmt = $this->db->prepare(
                "SELECT a.*, p.plot_number, c.name AS colony_name, pb.booking_number
                 FROM agreements a
                 LEFT JOIN plots p ON p.id = a.plot_id
                 LEFT JOIN colonies c ON c.id = p.colony_id
                 LEFT JOIN plot_bookings pb ON pb.id = a.booking_id
                 WHERE a.id = ? AND a.tenant_id = ? AND (a.party_b_id = ? OR a.party_a_id = ? OR a.created_by = ?)
                 LIMIT 1"
            );
            $stmt->execute([(int)$id, $tid > 1 ? $tid : 1, $userId, $userId, $userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Agreement not found']);
                return;
            }
            if (!empty($row['document_url']) && !str_starts_with((string)$row['document_url'], 'http')) {
                $base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
                $row['document_url'] = $base . '/' . ltrim((string)$row['document_url'], '/');
            }
            echo json_encode(['success' => true, 'data' => $row]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'User Agreement Detail API error');
        }
    }

    /**
     * Sign one of my agreements. Mirror of the web
     * UserController::signAgreement (ownership via booking customer or
     * party_b, status guards, agreement_number backfill, token_paid
     * booking auto-advance, best-effort notification) with token
     * identity instead of session+CSRF.
     */
    public function signUserAgreement($id)
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        $agreementId = (int)$id;
        if ($agreementId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid agreement']);
            return;
        }

        $agreement = null;
        try {
            $stmt = $this->db->prepare(
                "SELECT ag.*, pb.customer_id, pb.status AS booking_status, pb.plot_id
                 FROM agreements ag
                 LEFT JOIN plot_bookings pb ON ag.booking_id = pb.id
                 WHERE ag.id = ? AND (pb.customer_id = ? OR ag.party_b_id = ?)"
            );
            $stmt->execute([$agreementId, $userId, $userId]);
            $agreement = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable $e) {
            error_log('signUserAgreement fetch failed: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Unable to verify agreement']);
            return;
        }
        if (!$agreement) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Agreement not found']);
            return;
        }

        $currentStatus = $agreement['status'] ?? '';
        if ($currentStatus === 'signed' || $currentStatus === 'registered') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Agreement is already signed']);
            return;
        }
        if ($currentStatus === 'cancelled' || $currentStatus === 'expired') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'This agreement can no longer be signed']);
            return;
        }

        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 'unknown';

        try {
            $this->db->beginTransaction();
            $this->db->prepare(
                "UPDATE agreements SET status = 'signed', signed_at = NOW(), signed_ip = ?, updated_at = NOW() WHERE id = ?"
            )->execute([$ipAddress, $agreementId]);

            if (empty($agreement['agreement_number'])) {
                $agreementNumber = 'APS-AGR-' . date('Ymd') . '-' . str_pad((string)$agreementId, 4, '0', STR_PAD_LEFT);
                $this->db->prepare("UPDATE agreements SET agreement_number = ? WHERE id = ?")
                    ->execute([$agreementNumber, $agreementId]);
            }

            if (($agreement['booking_status'] ?? '') === 'token_paid') {
                $this->db->prepare(
                    "UPDATE plot_bookings SET status = 'agreement_signed', updated_at = NOW() WHERE id = ? AND status = 'token_paid'"
                )->execute([$agreement['booking_id']]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                try { $this->db->rollBack(); } catch (\Throwable $e2) { error_log('signUserAgreement rollback failed: ' . $e2->getMessage()); }
            }
            error_log("signUserAgreement db error #{$agreementId}: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Signing failed. Please try again.']);
            return;
        }

        try {
            $uStmt = $this->db->prepare("SELECT id, name, email, phone, role FROM users WHERE id = ? LIMIT 1");
            $uStmt->execute([$userId]);
            $user = $uStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $bStmt = $this->db->prepare(
                "SELECT pb.*, p.plot_number, c.name AS colony_name
                 FROM plot_bookings pb
                 LEFT JOIN plots p ON p.id = pb.plot_id
                 LEFT JOIN colonies c ON c.id = p.colony_id
                 WHERE pb.id = ? LIMIT 1"
            );
            $bStmt->execute([$agreement['booking_id']]);
            $booking = $bStmt->fetch(PDO::FETCH_ASSOC) ?: null;
            // Web parity note: Front\UserController::signAgreement guards
            // on BookingNotificationService::sendAgreementSigned(), a
            // method that does not exist — so web self-sign silently
            // never notifies. Mobile instead writes an in-app
            // notification (no email/SMS/WhatsApp send), which is the
            // honest, side-effect-free equivalent.
            if ($booking) {
                $nTid = (int)($booking['tenant_id'] ?? 1);
                $plotLabel = trim((string)($booking['plot_number'] ?? '')) !== ''
                    ? 'Plot ' . $booking['plot_number'] . ' (' . ($booking['colony_name'] ?? '') . ')'
                    : 'your booking';
                $nStmt = $this->db->prepare(
                    "INSERT INTO notifications (tenant_id, user_id, type, title, message, sender_id, recipient_type, priority, related_id, related_type, action_url, created_at)
                     VALUES (?, ?, 'agreement_signed', 'Agreement signed', ?, ?, 'user', 'normal', ?, 'agreement', '/user/agreements', NOW())"
                );
                $nStmt->execute([
                    $nTid > 0 ? $nTid : 1,
                    $userId,
                    'Your agreement for ' . $plotLabel . ' was signed successfully.',
                    $userId,
                    $agreementId,
                ]);
            }
        } catch (\Throwable $e) {
            error_log('signUserAgreement notification failed: ' . $e->getMessage());
        }

        echo json_encode(['success' => true, 'message' => 'Agreement signed successfully']);
    }

    public function getDocuments()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'User ID is required']);
                return;
            }
            $documents = $this->getUserDocuments($userId);
            echo json_encode(['success' => true, 'data' => $documents]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'User Documents API error');
        }
    }

    public function uploadDocument()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'User ID is required']);
                return;
            }

            if (!isset($_FILES['document'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'No document file uploaded']);
                return;
            }

            $file = $_FILES['document'];
            $documentType = \App\Core\Security::sanitize($_POST['document_type'] ?? 'general');
            
            // UploadValidator is a global class (Autoloader classmap) with a
            // static validate() — the previous namespaced instance call
            // fataled on every upload.
            $validation = \UploadValidator::validate($file, [
                'types' => [
                    'mime' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
                    'ext'  => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx'],
                ],
                'max_size' => 25,
            ]);
            if (!$validation['valid']) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => $validation['error'] ?: 'Invalid file upload']);
                return;
            }

            // Stored outside the webroot; served only via the
            // authenticated downloadUserDocument() below. Legacy rows
            // referencing public uploads/ paths resolve read-only.
            $uploadDir = dirname(__DIR__, 4) . '/storage/app/user_documents/' . $userId;
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $filename = $validation['sanitized_name'] ?: (time() . '_' . basename($file['name']));
            $filename = preg_replace('/(\.[^.]+)$/', '_' . bin2hex(random_bytes(6)) . '$1', $filename);
            $targetFile = $uploadDir . '/' . $filename;

            if (move_uploaded_file($file['tmp_name'], $targetFile)) {
                $fileUrl = 'user_documents/' . $userId . '/' . $filename;
                try {
                    // DocumentLockerService::addDocument() does not exist
                    // (empty subclass) — every call threw, was swallowed,
                    // and success was reported for an orphaned file.
                    // Record into user_documents directly (the table
                    // getDocuments reads), tenant-scoped; on failure,
                    // remove the file and report honestly.
                    $title = \App\Core\Security::sanitize($_POST['title'] ?? (ucfirst($documentType) . ' Document'));
                    $tid = (int)$this->tenantId();
                    $ins = $this->db->prepare(
                        "INSERT INTO user_documents (user_id, tenant_id, document_type, document_name, document_path, verification_status) VALUES (?, ?, ?, ?, ?, 'pending')"
                    );
                    $ins->execute([$userId, $tid, $documentType, $title, $fileUrl]);
                } catch (\Throwable $e) {
                    error_log("Failed to record document in locker: " . $e->getMessage());
                    @unlink($targetFile);
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => 'Failed to save document']);
                    return;
                }
                echo json_encode(['success' => true, 'message' => 'Document uploaded successfully', 'url' => $fileUrl]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Failed to save document']);
            }
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Upload Document API error');
        }
    }

    /**
     * Authenticated self-uploaded document download (owner+tenant
     * scoped). Mirrors the agent download endpoint; legacy rows whose
     * document_path points into public uploads/ are resolved read-only.
     */
    public function downloadUserDocument($id)
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Auth required']); return; }

            $tid = (int)$this->tenantId();
            $stmt = $this->db->prepare("SELECT document_path FROM user_documents WHERE id = ? AND user_id = ? AND tenant_id = ?");
            $stmt->execute([(int)$id, $userId, $tid]);
            $stored = (string)($stmt->fetchColumn() ?: '');
            if ($stored === '') {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Document not found']);
                return;
            }

            $relName = basename($stored);
            $candidates = [
                realpath(dirname(__DIR__, 4) . '/storage/app/user_documents/' . $userId),
                realpath('uploads/documents/' . $userId),
            ];
            $fullPath = false;
            foreach ($candidates as $base) {
                if (!$base) continue;
                $candidate = realpath($base . '/' . $relName);
                if ($candidate && is_file($candidate) && !is_link($candidate)
                    && strpos($candidate, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) === 0) {
                    $fullPath = $candidate;
                    break;
                }
            }
            if (!$fullPath) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Document file not found']);
                return;
            }

            $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
            $mimeMap = [
                'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif',
                'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf',
                'doc' => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ];
            $mime = $mimeMap[$ext] ?? 'application/octet-stream';
            $downloadName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($fullPath));
            header('Content-Type: ' . $mime);
            header('Content-Disposition: attachment; filename="' . $downloadName . '"');
            header('Content-Length: ' . filesize($fullPath));
            header('X-Content-Type-Options: nosniff');
            readfile($fullPath);
            exit;
        } catch (\Throwable $e) {
            error_log("User document download failed: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Server error']);
        }
    }

    public function getCustomerDocuments()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'User ID is required']);
            return;
        }

        try {
            $documents = [];
            $docLimit = 50;

            // 1. KYC Documents
            try {
                $kycSql = "SELECT id, CASE WHEN pan_document IS NOT NULL THEN 'PAN Document' WHEN aadhaar_front_document IS NOT NULL THEN 'Aadhaar Document' ELSE 'KYC Document' END as name, 'kyc' as type, 'kyc' as category, COALESCE(pan_document, aadhaar_front_document, aadhaar_back_document) as url, created_at as uploaded_at, status, 'kyc' as source FROM kyc_requests WHERE user_id = ? ORDER BY created_at DESC LIMIT {$docLimit}";
                $kycStmt = $this->db->prepare($kycSql);
                $kycStmt->execute([$userId]);
                $documents = array_merge($documents, $kycStmt->fetchAll(PDO::FETCH_ASSOC));
            } catch (\Throwable $e) { error_log("[getCustomerDocuments] kyc skipped: " . $e->getMessage()); }

            // 2. Booking Agreements
            try {
                $bookingSql = "SELECT b.id, CONCAT('Booking Agreement - ', p.title) as name, 'agreement' as type, 'booking' as category, ba.content as url, ba.created_at as uploaded_at, ba.status, 'booking' as source FROM bookings b JOIN properties p ON b.property_id = p.id LEFT JOIN booking_agreements ba ON b.id = ba.booking_id WHERE b.customer_id = ? ORDER BY ba.created_at DESC LIMIT {$docLimit}";
                $bookingStmt = $this->db->prepare($bookingSql);
                $bookingStmt->execute([$userId]);
                $documents = array_merge($documents, $bookingStmt->fetchAll(PDO::FETCH_ASSOC));
            } catch (\Throwable $e) { error_log("[getCustomerDocuments] booking agreements skipped: " . $e->getMessage()); }

            // 3. Payment Receipts
            try {
                $paymentSql = "SELECT pay.id, CONCAT('Payment Receipt - ', p.title) as name, 'receipt' as type, 'payment' as category, NULL as url, pay.created_at as uploaded_at, pay.status, 'payment' as source FROM payments pay JOIN bookings b ON pay.booking_id = b.id JOIN properties p ON b.property_id = p.id WHERE b.customer_id = ? ORDER BY pay.created_at DESC LIMIT {$docLimit}";
                $paymentStmt = $this->db->prepare($paymentSql);
                $paymentStmt->execute([$userId]);
                $documents = array_merge($documents, $paymentStmt->fetchAll(PDO::FETCH_ASSOC));
            } catch (\Throwable $e) { error_log("[getCustomerDocuments] payments skipped: " . $e->getMessage()); }

            // 4. Plot Allotment Letters
            try {
                $allotmentSql = "SELECT pa.id, CONCAT('Allotment Letter - ', p.title) as name, 'allotment' as type, 'booking' as category, pa.allotment_date as url, pa.created_at as uploaded_at, pa.status, 'allotment' as source FROM plot_allotments pa JOIN bookings b ON pa.booking_id = b.id JOIN properties p ON b.property_id = p.id WHERE b.customer_id = ? ORDER BY pa.created_at DESC LIMIT {$docLimit}";
                $allotmentStmt = $this->db->prepare($allotmentSql);
                $allotmentStmt->execute([$userId]);
                $documents = array_merge($documents, $allotmentStmt->fetchAll(PDO::FETCH_ASSOC));
            } catch (\Throwable $e) { error_log("[getCustomerDocuments] allotments skipped: " . $e->getMessage()); }

            // 5. Self-uploaded locker documents (uploadDocument writes
            // user_documents; without this source uploads were invisible
            // in the customer's document list).
            try {
                $uploadStmt = $this->db->prepare("SELECT id, document_name as name, document_type as type, 'upload' as category, document_path as url, created_at as uploaded_at, verification_status as status, 'upload' as source FROM user_documents WHERE user_id = ? ORDER BY created_at DESC LIMIT {$docLimit}");
                $uploadStmt->execute([$userId]);
                $documents = array_merge($documents, $uploadStmt->fetchAll(PDO::FETCH_ASSOC));
            } catch (\Throwable $e) { error_log("[getCustomerDocuments] uploads skipped: " . $e->getMessage()); }

            usort($documents, function($a, $b) {
                return strtotime($b['uploaded_at'] ?? 0) - strtotime($a['uploaded_at'] ?? 0);
            });

            echo json_encode(['success' => true, 'data' => $documents]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Customer Documents API error');
        }
    }

    private function getUserProfileData($userId)
    {
        try {
            $sql = "SELECT u.id, u.name, u.email, u.phone, u.role, u.created_at, u.updated_at, CASE WHEN u.role IN ('admin','super_admin') THEN 'Admin' WHEN u.role = 'manager' THEN 'Manager' WHEN u.role IN ('employee','hr','hr_manager','telecaller','telecalling') THEN 'Employee' WHEN u.role = 'agent' THEN 'Agent' WHEN u.role IN ('associate','senior_associate') THEN COALESCE(mp.current_level, 'Associate') ELSE COALESCE(mp.current_level, 'Customer') END as rank FROM users u LEFT JOIN mlm_profiles mp ON u.id = mp.user_id WHERE u.id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

            // Profile header stats the app reads (total_properties /
            // my_bookings / saved_count). Each count fails soft to 0 so
            // a missing table can never empty the whole profile.
            if ($row) {
                try {
                    $c = $this->db->prepare("SELECT COUNT(*) FROM user_properties WHERE user_id = ? OR posted_by = ?");
                    $c->execute([$userId, $userId]);
                    $row['total_properties'] = (int) ($c->fetchColumn() ?: 0);
                } catch (\Throwable $ignored) {
                    $row['total_properties'] = 0;
                }
                try {
                    $c = $this->db->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND status IN ('confirmed', 'pending')");
                    $c->execute([$userId]);
                    $legacyBookings = (int) ($c->fetchColumn() ?: 0);
                    $c = $this->db->prepare("SELECT COUNT(*) FROM plot_bookings WHERE customer_id = ? AND status <> 'cancelled' AND deleted_at IS NULL");
                    $c->execute([$userId]);
                    $row['my_bookings'] = $legacyBookings + (int) ($c->fetchColumn() ?: 0);
                } catch (\Throwable $ignored) {
                    $row['my_bookings'] = 0;
                }
                try {
                    $c = $this->db->prepare("SELECT COUNT(*) FROM property_favorites WHERE user_id = ?");
                    $c->execute([$userId]);
                    $row['saved_count'] = (int) ($c->fetchColumn() ?: 0);
                } catch (\Throwable $ignored) {
                    $row['saved_count'] = 0;
                }
                // Referral code (users column, else MLM profile) — the app
                // banner/header reads this key; truly absent = not issued.
                try {
                    $c = $this->db->prepare("SELECT referral_code FROM users WHERE id = ? LIMIT 1");
                    $c->execute([$userId]);
                    $code = trim((string)($c->fetchColumn() ?: ''));
                    if ($code === '') {
                        $c = $this->db->prepare("SELECT referral_code FROM mlm_profiles WHERE user_id = ? LIMIT 1");
                        $c->execute([$userId]);
                        $code = trim((string)($c->fetchColumn() ?: ''));
                    }
                    $row['referral_code'] = $code !== '' ? $code : null;
                } catch (\Throwable $ignored) {
                    $row['referral_code'] = null;
                }
            }
            return $row;
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function getUserDocuments($userId)
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM user_documents WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function getInquiriesData($userId)
    {
        $stmt = $this->db->prepare("SELECT id, property_id, subject, message, status, created_at FROM inquiries WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function createInquiry($data)
    {
        $stmt = $this->db->prepare("INSERT INTO inquiries (property_id, name, email, phone, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $data['property_id'],
            $data['name'],
            $data['email'],
            $data['phone'],
            $data['message']
        ]);
        return $this->db->lastInsertId();
    }

    private function getReferralDashboardData($userId)
    {
        $data = [];
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM referrals WHERE referrer_id = ?");
        $stmt->execute([$userId]);
        $data['total_referrals'] = (int)$stmt->fetchColumn();

        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM referrals WHERE referrer_id = ? AND status = 'converted'");
        $stmt->execute([$userId]);
        $data['converted_referrals'] = (int)$stmt->fetchColumn();

        $stmt = $this->db->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM referral_commissions WHERE referrer_id = ?");
        $stmt->execute([$userId]);
        $data['total_earned'] = (float)$stmt->fetchColumn();

        // Referral code for invite flows (users column, else MLM profile).
        $data['referral_code'] = null;
        try {
            $codeStmt = $this->db->prepare("SELECT referral_code FROM users WHERE id = ? LIMIT 1");
            $codeStmt->execute([$userId]);
            $code = trim((string)($codeStmt->fetchColumn() ?: ''));
            if ($code === '') {
                $mlmStmt = $this->db->prepare("SELECT referral_code FROM mlm_profiles WHERE user_id = ? LIMIT 1");
                $mlmStmt->execute([$userId]);
                $code = trim((string)($mlmStmt->fetchColumn() ?: ''));
            }
            $data['referral_code'] = $code !== '' ? $code : null;
        } catch (\Throwable $e) {
            $data['referral_code'] = null;
        }

        return $data;
    }

    private function trackReferralShareData($userId, $medium)
    {
        $stmt = $this->db->prepare("INSERT INTO referral_shares (user_id, medium, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$userId, $medium]);
    }

    public function listInquiries()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $inquiries = $this->getInquiriesData($userId);
            echo json_encode(['success' => true, 'data' => $inquiries]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'List Inquiries API error');
        }
    }

    public function submitInquiryV2()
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
            ]);
            if (!empty($errors)) {
                $this->validationError($errors);
            }
            $inquiryId = $this->createInquiry($validated);
            echo json_encode([
                'success' => true,
                'message' => 'Inquiry submitted successfully',
                'inquiry_id' => $inquiryId
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Submit Inquiry API error');
        }
    }

    public function getReferralDashboard()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $dashboard = $this->getReferralDashboardData($userId);
            echo json_encode(['success' => true, 'data' => $dashboard]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Referral Dashboard API error');
        }
    }

    public function trackReferralShare()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $medium = \App\Core\Security::sanitize($input['medium'] ?? 'share');
            $this->trackReferralShareData($userId, $medium);
            echo json_encode(['success' => true, 'message' => 'Referral share tracked']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Track Referral Share API error');
        }
    }


    public function getCustomerBookings()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'User ID is required']);
            return;
        }
        try {
            $bookings = $this->getCustomerBookingsData($userId);
            echo json_encode(['success' => true, 'data' => $bookings]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Customer Bookings API error');
        }
    }

    public function getEmiSchedule()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'User ID is required']);
            return;
        }
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_GET;
            $bookingId = (int)($input['booking_id'] ?? 0);
            $emiSchedule = $this->getEmiScheduleData($userId, $bookingId);
            echo json_encode(['success' => true, 'data' => $emiSchedule]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'EMI Schedule API error');
        }
    }

    public function makeEmiPayment()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $emiId = (int)($input['emi_id'] ?? 0);
            if ($emiId > 0) {
                // Mobile app submits an offline payment reference (UPI UTR,
                // bank-transfer/NEFT/RTGS transaction no, or office cash
                // receipt no) for a specific canonical installment row.
                // The amount is always recomputed server-side from the
                // schedule; accounts verify the reference against the
                // bank statement before the installment clears.
                $mode = strtolower(trim((string)($input['payment_mode'] ?? 'upi')));
                $allowedModes = ['upi', 'bank_transfer', 'neft', 'rtgs', 'cash', 'cheque', 'dd', 'card'];
                if (!in_array($mode, $allowedModes, true)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Invalid payment mode']);
                    return;
                }
                $ref = trim((string)($input['transaction_ref'] ?? ($input['utr_number'] ?? '')));
                if (strlen($ref) < 6) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'A valid transaction reference / UTR number (minimum 6 characters) is required']);
                    return;
                }
                $bankName = trim((string)($input['bank_name'] ?? ''));
                $row = $this->recordManualPayment($userId, $emiId, $mode, $ref, $bankName !== '' ? $bankName : null);
                if (is_array($row) && !empty($row['error'])) {
                    $isDup = ($row['error'] === 'duplicate_reference');
                    http_response_code($isDup ? 409 : 500);
                    echo json_encode(['success' => false, 'error' => $isDup
                        ? 'This transaction reference was already submitted.'
                        : 'Payment record failed — please retry, ya team se sampark karein: +91 92771 21112']);
                    return;
                }
                if (!$row) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'error' => 'Installment not found for this account']);
                    return;
                }
                echo json_encode(['success' => true, 'message' => strtoupper($mode) . ' payment reference recorded. Our accounts team will verify shortly.', 'payment_id' => $row['receipt_id']]);
                return;
            }
            // Legacy amount-only payment removed with the emi_schedule ledger:
            // a payment must name the canonical installment.
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'emi_id is required']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'EMI Payment API error');
        }
    }

    private function recordManualPayment(int $userId, int $emiId, string $mode, string $ref, ?string $bankName)
    {
        $stmt = $this->db->prepare("
            SELECT s.id, s.tenant_id, s.booking_id, s.installment_no, s.amount, s.paid_amount, s.late_fee, s.accrued_penalty
            FROM booking_payment_schedules s
            JOIN plot_bookings pb ON pb.id = s.booking_id
            WHERE s.id = ? AND pb.customer_id = ? AND s.status IN ('pending','overdue','partial')
        ");
        $stmt->execute([$emiId, $userId]);
        $s = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$s) {
            return null;
        }

        // One reference can only be filed once (otherwise repeated UTR
        // submissions get credited again when accounts clears them).
        $dup = $this->db->fetchOne("SELECT id FROM booking_payment_receipts WHERE transaction_ref = ? LIMIT 1", [$ref]);
        if ($dup) {
            return ['error' => 'duplicate_reference'];
        }
        $amountDue = max(0.0, ((float)$s['amount'] - (float)($s['paid_amount'] ?? 0))
            + (float)($s['late_fee'] ?? 0) + (float)($s['accrued_penalty'] ?? 0));

        $prefixes = [
            'upi' => 'APS-UPI', 'bank_transfer' => 'APS-BANK', 'neft' => 'APS-NEFT',
            'rtgs' => 'APS-RTGS', 'cash' => 'APS-CASH', 'cheque' => 'APS-CHQ',
            'dd' => 'APS-DD', 'card' => 'APS-CARD',
        ];
        $prefix = $prefixes[$mode] ?? 'APS-MANUAL';
        // payment_transactions.payment_method enum has no cash/neft/etc.
        $txnMethod = $mode === 'upi' ? 'upi' : 'bank_transfer';

        try {
            $this->db->beginTransaction();
            $receiptNumber = $prefix . '-' . date('Ymd') . '-' . str_pad((string)mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
            $stmt = $this->db->prepare("
                INSERT INTO booking_payment_receipts
                    (tenant_id, booking_id, installment_id, receipt_number, amount, payment_mode,
                     bank_name, transaction_ref, status, receipt_date, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW())
            ");
            $stmt->execute([
                (int)($s['tenant_id'] ?? 1), (int)$s['booking_id'], (int)$s['id'],
                $receiptNumber, $amountDue, $mode, $bankName, $ref,
            ]);
            $receiptId = (int)$this->db->lastInsertId();
            $stmt = $this->db->prepare("
                INSERT INTO payment_transactions
                    (tenant_id, transaction_id, user_id, booking_id, amount, currency, payment_method,
                     payment_status, gateway_transaction_id, gateway_response, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, 'INR', ?, 'pending', ?, ?, NOW(), NOW())
            ");
            $stmt->execute([
                (int)($s['tenant_id'] ?? 1),
                $receiptNumber, $userId, (int)$s['booking_id'], $amountDue,
                $txnMethod, $ref,
                json_encode([
                    'channel'    => 'manual_' . $mode . '_mobile',
                    'payment_mode' => $mode,
                    'transaction_ref' => $ref,
                    'bank_name' => $bankName,
                    'emi_schedule_id' => (int)$s['id'],
                ]),
            ]);
            $stmt = $this->db->prepare("
                UPDATE booking_payment_schedules
                SET remarks = CONCAT(COALESCE(remarks, ''), ' [', UPPER(?), ' ref submitted: ', ?, ']'),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([str_replace('_', ' ', $mode), $ref, (int)$s['id']]);
            $this->db->commit();
            return ['receipt_id' => $receiptId];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('MobileUserApiController::recordManualPayment failed: ' . $e->getMessage());
            // Distinct from the not-found null above: caller maps this to an
            // honest 500 instead of a misleading "installment not found".
            return ['error' => 'record_failed'];
        }
    }

    public function profileV2()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                $token = str_replace('Bearer ', '', ($_SERVER['HTTP_AUTHORIZATION'] ?? ''));
                $userId = (int)($GLOBALS['api_user_id'] ?? 0);
                if (!$userId) {
                    http_response_code(401);
                    echo json_encode(['success' => false, 'error' => 'Authentication required']);
                    return;
                }
            }
            $profile = $this->getUserProfileData($userId);
            echo json_encode(['success' => true, 'data' => $profile]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Profile V2 API error');
        }
    }

    public function userProfile()
    {
        $this->profileV2();
    }

    public function mobileProperties()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_GET;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $properties = MobilePropertyApiController::getPropertiesWithFilters($this->db, $input, $userId);
            echo json_encode(['success' => true, 'data' => $properties]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Mobile Properties API error');
        }
    }

    public function dashboardV2()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $dashboard = $this->getDashboardData($userId);
            echo json_encode(['success' => true, 'data' => $dashboard]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Dashboard V2 API error');
        }
    }

    public function dashboardV3()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $dashboard = $this->getDashboardData($userId);
            echo json_encode(['success' => true, 'data' => $dashboard]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Dashboard V3 API error');
        }
    }

    public function registerPushTokenV2()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $token = $input['token'] ?? $_POST['token'] ?? '';
            if (!$userId || empty($token)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'User ID and token are required']);
                return;
            }
            $token = \App\Core\Security::sanitize(substr(trim($token), 0, 512));
            if (strlen($token) < 10) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid push token']);
                return;
            }
            $stmt = $this->db->prepare("INSERT INTO fcm_tokens (user_id, token) VALUES (?, ?) ON DUPLICATE KEY UPDATE token = VALUES(token)");
            $stmt->execute([$userId, $token]);
            echo json_encode(['success' => true, 'message' => 'Push token registered']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Register Push Token API error');
        }
    }

    public function uploadAvatar()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $imageData = $_POST['image'] ?? $_POST['avatar'] ?? null;
            if (!$imageData) {
                if (!isset($_FILES['avatar'])) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'No avatar file provided']);
                    return;
                }
            }

            $uploadDir = 'uploads/avatars/' . $userId . '/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            if (isset($_FILES['avatar'])) {
                // Custom type list excluding SVG (the 'images' preset
                // allows image/svg+xml — stored same-origin SVG is XSS).
                $result = \UploadValidator::validate($_FILES['avatar'], [
                    'types' => [
                        'mime' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
                        'ext'  => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                    ],
                    'max_size' => 10,
                ]);
                if (!$result['valid']) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => $result['error']]);
                    return;
                }
                $filename = time() . '_' . $result['sanitized_name'];
                $targetFile = $uploadDir . $filename;
                if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $targetFile)) {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => 'Failed to upload avatar']);
                    return;
                }
                $avatarUrl = '/uploads/avatars/' . $userId . '/' . $filename;
            } else {
                $imageData = preg_replace('/^data:image\/\w+;base64,/', '', $imageData);
                $imageData = base64_decode($imageData);
                if ($imageData === false || strlen($imageData) > 5 * 1024 * 1024) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Invalid or oversized avatar data']);
                    return;
                }
                $tmpFile = tempnam(sys_get_temp_dir(), 'avatar_');
                file_put_contents($tmpFile, $imageData);
                $imageInfo = @getimagesize($tmpFile);
                if ($imageInfo === false || !in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP])) {
                    unlink($tmpFile);
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Avatar must be a valid JPEG, PNG, GIF, or WebP image']);
                    return;
                }
                $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
                $ext = $extensions[$imageInfo[2]];
                $filename = time() . '_avatar.' . $ext;
                $targetFile = $uploadDir . $filename;
                rename($tmpFile, $targetFile);
                $avatarUrl = '/uploads/avatars/' . $userId . '/' . $filename;
            }

            $stmt = $this->db->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
            $stmt->execute([$avatarUrl, $userId]);
            echo json_encode(['success' => true, 'message' => 'Avatar uploaded successfully', 'url' => $avatarUrl]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Upload Avatar API error');
        }
    }

    public function updateProfileV2()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $updates = [];
            $params = [];
            $allowedFields = ['name', 'email', 'phone', 'address'];
            foreach ($allowedFields as $field) {
                if (isset($input[$field])) {
                    $updates[] = "$field = ?";
                    $params[] = \App\Core\Security::sanitize($input[$field]);
                }
            }
            if (!empty($updates)) {
                $params[] = $userId;
                $stmt = $this->db->prepare("UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?");
                $stmt->execute($params);
            }
            $profile = $this->getUserProfileData($userId);
            echo json_encode(['success' => true, 'data' => $profile]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Update Profile API error');
        }
    }

    public function getPendingPayouts()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $payouts = MobileMLMApiController::getPendingPayoutsData($this->db, $userId);
            echo json_encode(['success' => true, 'data' => $payouts]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Pending Payouts API error');
        }
    }

    public function processPayouts()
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
            $paymentMethod = \App\Core\Security::sanitize($input['payment_method'] ?? 'bank');
            $result = MobileMLMApiController::processPayoutsAction($this->db, $userId, $paymentMethod);
            echo json_encode(['success' => true, 'message' => 'Payouts processed', 'processed' => $result]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Process Payouts API error');
        }
    }

    public function getPayoutHistory()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $history = MobileMLMApiController::getPayoutHistoryData($this->db, $userId);
            echo json_encode(['success' => true, 'data' => $history]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Payout History API error');
        }
    }

    public function getCustomerNotifications()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $notifications = $this->getNotificationsData($userId);
            echo json_encode(['success' => true, 'data' => $notifications]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Customer Notifications API error');
        }
    }

    public function markNotificationsRead()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
            $stmt->execute([$userId]);
            echo json_encode(['success' => true, 'message' => 'All notifications marked as read']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Mark Notifications Read API error');
        }
    }

    public function getSupportTickets()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $tickets = $this->getSupportTicketsData($userId);
            echo json_encode(['success' => true, 'data' => $tickets]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Support Tickets API error');
        }
    }

    public function createSupportTicket()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            [$validated, $errors] = $this->validateInput($input, [
                'subject' => 'required|string|max:255',
                'message' => 'required|string|max:5000',
                'category' => 'nullable|string',
            ]);
            if (!empty($errors)) {
                $this->validationError($errors);
            }
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $ticketId = $this->insertSupportTicket($userId, $validated);
            echo json_encode(['success' => true, 'ticket_id' => $ticketId]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Create Support Ticket API error');
        }
    }

    public function getSupportTicketDetail($id)
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $ticket = $this->getSupportTicketDetailRecord($userId, (int)$id);
            if (!$ticket) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Ticket not found']);
                return;
            }
            echo json_encode(['success' => true, 'data' => $ticket]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Support Ticket Detail API error');
        }
    }

    public function getConversations()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $conversations = $this->getConversationsData($userId);
            echo json_encode(['success' => true, 'data' => $conversations]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Conversations API error');
        }
    }

    public function getMessages($otherUserId)
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $messages = $this->getMessagesData($userId, (int)$otherUserId);
            echo json_encode(['success' => true, 'data' => $messages]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Messages API error');
        }
    }

    public function sendMessage()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            [$validated, $errors] = $this->validateInput($input, [
                'to_user_id' => 'required|integer',
                'message' => 'required|string|max:10000',
            ]);
            if (!empty($errors)) {
                $this->validationError($errors);
            }
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $messageId = $this->sendMessageData($userId, $validated);
            echo json_encode(['success' => true, 'message_id' => $messageId]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Send Message API error');
        }
    }

    public function markMessagesRead($otherUserId)
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $stmt = $this->db->prepare("UPDATE messages SET read_at = NOW() WHERE sender_id = ? AND receiver_id = ? AND read_at IS NULL");
            $stmt->execute([$otherUserId, $userId]);
            echo json_encode(['success' => true, 'message' => 'Messages marked as read']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Mark Messages Read API error');
        }
    }

    public function getUnreadCount()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $count = $this->getUnreadCountData($userId);
            echo json_encode(['success' => true, 'count' => $count]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Unread Count API error');
        }
    }

    public function createNotification()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            [$validated, $errors] = $this->validateInput($input, [
                'title' => 'required|string|max:255',
                'message' => 'required|string|max:5000',
                'type' => 'nullable|string',
            ]);
            if (!empty($errors)) {
                $this->validationError($errors);
            }
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }

            // Create notification via NotificationService
            $notifService = new \App\Services\NotificationService($this->db);
            $notifId = $notifService->notify($validated['title'], $validated['message'], $userId, $validated['type'] ?? 'system');
            echo json_encode(['success' => true, 'notification_id' => $notifId]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Create Notification API error');
        }
    }

    public function markNotificationRead($id)
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND id = ?");
            $stmt->execute([$userId, (int)$id]);
            echo json_encode(['success' => true, 'message' => 'Notification marked as read']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Mark Notification Read API error');
        }
    }

    public function deleteNotification($id)
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $stmt = $this->db->prepare("DELETE FROM notifications WHERE user_id = ? AND id = ?");
            $stmt->execute([$userId, (int)$id]);
            echo json_encode(['success' => true, 'message' => 'Notification deleted']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Delete Notification API error');
        }
    }

    public function getUserBankAccounts()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $accounts = $this->getUserBankAccountsData($userId);
            echo json_encode(['success' => true, 'data' => $accounts]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Bank Accounts API error');
        }
    }

    public function saveUserBankAccount()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            [$validated, $errors] = $this->validateInput($input, [
                'account_holder_name' => 'required|string|max:255',
                'account_number' => 'required|string|max:50',
                'ifsc_code' => 'required|string|max:20',
                'bank_name' => 'nullable|string|max:255',
            ]);
            if (!empty($errors)) {
                $this->validationError($errors);
            }
            $accountId = $this->saveUserBankAccountData($userId, $validated);
            echo json_encode(['success' => true, 'message' => 'Bank account saved', 'account_id' => $accountId]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Save Bank Account API error');
        }
    }

    public function deleteUserBankAccount()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            // JSON clients (the app) send the id in the body or query string -
            // $_DELETE is never populated by the framework.
            $input = json_decode((string)file_get_contents('php://input'), true) ?: [];
            $accountId = (int)($_POST['account_id'] ?? $_GET['account_id'] ?? $input['account_id'] ?? 0);
            if (!$accountId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Account ID is required']);
                return;
            }
            $stmt = $this->db->prepare("DELETE FROM user_bank_accounts WHERE user_id = ? AND id = ?");
            $stmt->execute([$userId, $accountId]);
            if ($stmt->rowCount() < 1) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Account not found']);
                return;
            }
            echo json_encode(['success' => true, 'message' => 'Bank account deleted']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Delete Bank Account API error');
        }
    }

    public function getUserAddresses()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $addresses = $this->getUserAddressesData($userId);
            echo json_encode(['success' => true, 'data' => $addresses]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'User Addresses API error');
        }
    }

    public function saveUserAddress()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            [$validated, $errors] = $this->validateInput($input, [
                'address_line1' => 'required|string|max:500',
                'address_line2' => 'nullable|string|max:500',
                'city' => 'required|string|max:100',
                'state' => 'required|string|max:100',
                'postal_code' => 'required|string|max:20',
            ]);
            if (!empty($errors)) {
                $this->validationError($errors);
            }
            $addressId = $this->saveUserAddressData($userId, $validated);
            echo json_encode(['success' => true, 'message' => 'Address saved', 'address_id' => $addressId]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Save Address API error');
        }
    }

    public function deleteUserAddress()
    {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }
        try {
            $addressId = (int)($_POST['address_id'] ?? $_DELETE['address_id'] ?? 0);
            if (!$addressId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Address ID is required']);
                return;
            }
            $stmt = $this->db->prepare("DELETE FROM user_addresses WHERE user_id = ? AND id = ?");
            $stmt->execute([$userId, $addressId]);
            echo json_encode(['success' => true, 'message' => 'Address deleted']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Delete Address API error');
        }
    }

    private function getCustomerBookingsData($userId)
    {
        $stmt = $this->db->prepare("
            SELECT b.id, b.booking_number, b.booking_date, b.amount, b.total_amount,
                   b.payment_status, b.status, b.plot_id, b.colony_id, b.created_at,
                   p.title as property_title,
                   p.title as property_name,
                   p.price as property_price,
                   pl.plot_number, pl.status as plot_status, pl.hold_expires_at,
                   'bookings' AS source
            FROM bookings b
            LEFT JOIN properties p ON b.property_id = p.id
            LEFT JOIN plots pl ON pl.id = b.plot_id
            WHERE b.customer_id = ?
            ORDER BY b.created_at DESC
        ");
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Canonical plot bookings (the app's EMI/passbook flows read these;
        // previously this list only read the legacy table, so plot buyers
        // saw "No bookings found" despite having an active booking).
        $stmt = $this->db->prepare("
            SELECT pb.id, pb.booking_number, pb.booking_date, pb.total_plot_value AS amount, pb.total_plot_value AS total_amount,
                   pb.status, pb.created_at, pb.plot_id, pb.colony_id,
                   CONCAT(COALESCE(c.name, 'Colony'), ' • Plot ', COALESCE(p.plot_number, '-')) AS property_title,
                   CONCAT(COALESCE(c.name, 'Colony'), ' • Plot ', COALESCE(p.plot_number, '-')) AS property_name,
                   pb.total_plot_value AS property_price,
                   p.plot_number, p.status AS plot_status, p.hold_expires_at,
                   'plot_bookings' AS source
            FROM plot_bookings pb
            LEFT JOIN plots p ON p.id = pb.plot_id
            LEFT JOIN colonies c ON c.id = pb.colony_id
            WHERE pb.customer_id = ? AND pb.deleted_at IS NULL
            ORDER BY pb.created_at DESC
        ");
        $stmt->execute([$userId]);
        $plotRows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $merged = array_merge($rows, $plotRows);
        usort($merged, static fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
        return $merged;
    }

    private function getEmiScheduleData($userId, $bookingId = 0)
    {
        // Canonical path: booking_payment_schedules joined to the user's own plot_bookings.
        // Keeps shape compatible with the mobile app (id, booking_id, emi_number, due_date,
        // amount, paid_amount, status, paid_date, property_title).
        $stmt = $this->db->prepare(
            "SELECT s.id, s.booking_id, s.installment_no AS emi_number, s.due_date, s.amount,
                    COALESCE(s.paid_amount, 0) AS paid_amount, s.status, s.paid_date,
                    p.plot_number AS property_title, 'plot_bookings' AS source
             FROM booking_payment_schedules s
             JOIN plot_bookings pb ON pb.id = s.booking_id
             LEFT JOIN plots p ON p.id = pb.plot_id
             LEFT JOIN colonies c ON c.id = p.colony_id
             WHERE pb.customer_id = ?\n" .
            ($bookingId > 0 ? "               AND s.booking_id = ?\n" : "") .
            "ORDER BY s.due_date ASC"
        );
        if ($bookingId > 0) {
            $stmt->execute([$userId, $bookingId]);
        } else {
            $stmt->execute([$userId]);
        }
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rows)) {
            return $rows;
        }
        // No canonical rows for this customer. The duplicate emi_schedule
        // ledger is retired; office-managed schedules are shown read-only on
        // the web EMI tracker, so the app gets an empty list here.
        return [];
    }

    private function getDashboardData($userId)
    {
        $data = [];

        // My Bookings
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM bookings WHERE customer_id = ? AND status IN ('confirmed', 'pending')");
        $stmt->execute([$userId]);
        $data['my_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        // Pending Payments
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(e.amount), 0) as total FROM plot_emi_schedule e JOIN bookings b ON e.booking_id = b.id WHERE b.customer_id = ? AND e.status IN ('pending','overdue')");
        $stmt->execute([$userId]);
        $data['pending_payments'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Recent Activities
        $stmt = $this->db->prepare("SELECT id, title, message, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
        $stmt->execute([$userId]);
        $data['recent_activities'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // App dashboard shape: bookings{active,total_value,total_paid,pending_emis}.
        // The app reads these keys; without them the dashboard always showed
        // 0 bookings / ₹0. Counts merge the legacy `bookings` table with the
        // canonical `plot_bookings` (+ payment schedules) so plot buyers see
        // their real numbers.
        $stmt = $this->db->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(total_price),0) AS v FROM bookings WHERE customer_id = ? AND status IN ('confirmed', 'pending')");
        $stmt->execute([$userId]);
        $legacy = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['c' => 0, 'v' => 0];

        $stmt = $this->db->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(total_plot_value),0) AS v FROM plot_bookings WHERE customer_id = ? AND status <> 'cancelled' AND deleted_at IS NULL");
        $stmt->execute([$userId]);
        $plot = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['c' => 0, 'v' => 0];

        $stmt = $this->db->prepare("SELECT COALESCE(SUM(s.paid_amount),0) AS paid, SUM(CASE WHEN s.status IN ('pending','overdue') THEN 1 ELSE 0 END) AS pending_count FROM booking_payment_schedules s JOIN plot_bookings pb ON pb.id = s.booking_id WHERE pb.customer_id = ?");
        $stmt->execute([$userId]);
        $plotSched = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['paid' => 0, 'pending_count' => 0];

        $stmt = $this->db->prepare("SELECT COALESCE(SUM(CASE WHEN e.status = 'paid' THEN e.amount ELSE 0 END),0) AS paid, SUM(CASE WHEN e.status IN ('pending','overdue') THEN 1 ELSE 0 END) AS pending_count FROM plot_emi_schedule e JOIN bookings b ON e.booking_id = b.id WHERE b.customer_id = ?");
        $stmt->execute([$userId]);
        $legacySched = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['paid' => 0, 'pending_count' => 0];

        // Pending EMI amount (₹) + nearest due — what the dashboard card
        // actually needs to be useful. Plot schedules and the legacy EMI
        // schedule are summed; legacy bookings WITHOUT an EMI schedule
        // contribute their unpaid balance (total_amount - amount paid)
        // so app-created bookings show a real due figure instead of ₹0.
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(s.amount - COALESCE(s.paid_amount,0)),0) AS due FROM booking_payment_schedules s JOIN plot_bookings pb ON pb.id = s.booking_id WHERE pb.customer_id = ? AND s.status IN ('pending','partial','overdue')");
        $stmt->execute([$userId]);
        $plotDue = (float)($stmt->fetchColumn() ?: 0);

        $stmt = $this->db->prepare("SELECT COALESCE(SUM(e.amount),0) AS due FROM plot_emi_schedule e JOIN bookings b ON e.booking_id = b.id WHERE b.customer_id = ? AND e.status IN ('pending','overdue')");
        $stmt->execute([$userId]);
        $legacyDue = (float)($stmt->fetchColumn() ?: 0);

        $stmt = $this->db->prepare("SELECT COALESCE(SUM(b.total_amount - COALESCE(b.amount,0)),0) AS due FROM bookings b WHERE b.customer_id = ? AND b.status IN ('confirmed','pending') AND b.payment_status <> 'paid' AND COALESCE(b.total_amount,0) > COALESCE(b.amount,0) AND NOT EXISTS (SELECT 1 FROM plot_emi_schedule e2 WHERE e2.booking_id = b.id)");
        $stmt->execute([$userId]);
        $legacyBalanceDue = (float)($stmt->fetchColumn() ?: 0);

        $nextDue = null;
        $nextDueAmount = 0.0;
        try {
            $stmt = $this->db->prepare("SELECT s.due_date, (s.amount - COALESCE(s.paid_amount,0)) AS due FROM booking_payment_schedules s JOIN plot_bookings pb ON pb.id = s.booking_id WHERE pb.customer_id = ? AND s.status IN ('pending','partial','overdue') ORDER BY s.due_date ASC LIMIT 1");
            $stmt->execute([$userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $nextDue = $row['due_date'];
                $nextDueAmount = (float)$row['due'];
            }
        } catch (\Throwable $e) {
            $nextDue = null;
        }
        if ($nextDue === null) {
            try {
                $stmt = $this->db->prepare("SELECT e.due_date, e.amount AS due FROM plot_emi_schedule e JOIN bookings b ON e.booking_id = b.id WHERE b.customer_id = ? AND e.status = 'pending' ORDER BY e.due_date ASC LIMIT 1");
                $stmt->execute([$userId]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $nextDue = $row['due_date'];
                    $nextDueAmount = (float)$row['due'];
                }
            } catch (\Throwable $e) {
                $nextDue = null;
            }
        }

        $data['bookings'] = [
            'active' => (int)$legacy['c'] + (int)$plot['c'],
            'total_value' => (float)$legacy['v'] + (float)$plot['v'],
            'total_paid' => (float)$plotSched['paid'] + (float)$legacySched['paid'],
            'pending_emis' => (int)($plotSched['pending_count'] ?? 0) + (int)($legacySched['pending_count'] ?? 0),
            'pending_emi_amount' => $plotDue + $legacyDue + $legacyBalanceDue,
            'next_emi_date' => $nextDue,
            'next_emi_amount' => $nextDueAmount,
            'items' => [],
        ];

        return $data;
    }

    private function getNotificationsData($userId)
    {
        // NOTE: notifications has no `data` column; template_data (TEXT, JSON payload) is its equivalent.
        $stmt = $this->db->prepare("SELECT id, title, message, type, is_read, created_at, template_data, action_url, related_id, related_type, priority, status FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$row) {
            $row['is_read'] = (bool)($row['is_read'] ?? 0);
        }
        unset($row);
        return $rows;
    }

    private function getSupportTicketsData($userId)
    {
        // Mirror web myTickets(): include message/priority/reply_count
        // plus last-reply preview. Previously the list omitted
        // `message`, so mobile cards rendered empty bodies.
        $stmt = $this->db->prepare("
            SELECT t.id, t.subject, t.message, t.category, t.priority, t.status,
                   t.reply_count, t.created_at, t.updated_at, t.last_reply_at,
                   (SELECT r.message FROM support_ticket_replies r WHERE r.ticket_id = t.id ORDER BY r.created_at DESC LIMIT 1) AS last_reply
            FROM support_tickets t
            WHERE t.user_id = ?
            ORDER BY t.created_at DESC
        ");
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$row) {
            $row['id'] = (int)$row['id'];
            $row['reply_count'] = (int)($row['reply_count'] ?? 0);
        }
        unset($row);
        return $rows;
    }

    private function insertSupportTicket($userId, $data)
    {
        $tid = (int)$this->tenantId();
        if ($tid < 1) {
            $tid = 1;
        }
        $stmt = $this->db->prepare("INSERT INTO support_tickets (tenant_id, user_id, subject, message, category, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, 'open', NOW(), NOW())");
        $stmt->execute([$tid, $userId, $data['subject'], $data['message'], $data['category'] ?? 'general']);
        $ticketId = (int)$this->db->lastInsertId();
        // Seed the opening message as the first thread reply (web parity:
        // Front\UserController::createTicket does the same), so detail
        // threads read subject-body-then-replies like the web desk.
        $rStmt = $this->db->prepare("INSERT INTO support_ticket_replies (tenant_id, ticket_id, user_id, message, is_admin, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
        $rStmt->execute([$tid, $ticketId, $userId, $data['message']]);
        return $ticketId;
    }

    private function getSupportTicketDetailRecord($userId, $id)
    {
        $stmt = $this->db->prepare("SELECT t.*, u.name as user_name FROM support_tickets t JOIN users u ON t.user_id = u.id WHERE t.id = ? AND t.user_id = ?");
        $stmt->execute([$id, $userId]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ticket) {
            return null;
        }
        // Thread (mirrors web myTickets replies fetch). Mobile detail
        // renders data['replies'] with is_admin/message — previously
        // the API returned no thread, so every ticket looked unanswered.
        $rStmt = $this->db->prepare(
            "SELECT r.id, r.ticket_id, r.user_id, r.message, r.is_admin, r.created_at, u.name AS user_name
             FROM support_ticket_replies r
             LEFT JOIN users u ON u.id = r.user_id
             WHERE r.ticket_id = ?
             ORDER BY r.created_at ASC, r.id ASC"
        );
        $rStmt->execute([(int)$ticket['id']]);
        $replies = $rStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($replies as &$reply) {
            $reply['id'] = (int)$reply['id'];
            $reply['ticket_id'] = (int)$reply['ticket_id'];
            $reply['user_id'] = $reply['user_id'] !== null ? (int)$reply['user_id'] : null;
            $reply['is_admin'] = (bool)$reply['is_admin'];
        }
        unset($reply);
        $ticket['replies'] = $replies;
        $ticket['id'] = (int)$ticket['id'];
        $ticket['reply_count'] = (int)($ticket['reply_count'] ?? count($replies));
        return $ticket;
    }

    /** POST /user/support/tickets/{id}/reply — customer reply (mirrors web ticketReply guards). */
    public function replySupportTicket($id)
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
            $message = trim((string)($input['message'] ?? ''));
            if (strlen($message) < 2) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Reply message is required']);
                return;
            }
            if (strlen($message) > 5000) {
                $message = substr($message, 0, 5000);
            }
            $ticketId = (int)$id;
            $service = new \App\Services\SupportTicketService();
            $ticket = $service->getTicket($ticketId);
            if (!$ticket || (int)$ticket['user_id'] !== $userId) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Ticket not found']);
                return;
            }
            if (in_array((string)$ticket['status'], ['resolved', 'closed'], true)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'This ticket is ' . $ticket['status'] . ' and cannot accept new replies']);
                return;
            }
            $reply = $service->addReply($ticketId, $userId, $message, false);
            echo json_encode([
                'success' => true,
                'message' => 'Reply sent successfully',
                'data' => [
                    'id' => (int)($reply['id'] ?? 0),
                    'ticket_id' => $ticketId,
                    'message' => $message,
                    'is_admin' => false,
                    'created_at' => $reply['created_at'] ?? null,
                ],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Support Ticket Reply API error');
        }
    }

    private function getConversationsData($userId)
    {
        $stmt = $this->db->prepare("
            SELECT m.id, m.sender_id, m.content as message, m.sent_at as created_at,
                   u.name as sender_name,
                   (SELECT COUNT(*) FROM messages WHERE sender_id = m.sender_id AND receiver_id = ? AND read_at IS NULL) as unread_count
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.receiver_id = ?
            GROUP BY m.sender_id
            ORDER BY MAX(m.sent_at) DESC
        ");
        $stmt->execute([$userId, $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getMessagesData($userId, $otherUserId)
    {
        $stmt = $this->db->prepare("
            SELECT m.id, m.sender_id, m.content as message, m.sent_at as created_at, (m.read_at IS NOT NULL) as is_read,
                   u.name as sender_name
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
            ORDER BY m.sent_at ASC
        ");
        $stmt->execute([$userId, $otherUserId, $otherUserId, $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function sendMessageData($userId, $data)
    {
        $stmt = $this->db->prepare("INSERT INTO messages (sender_id, receiver_id, content, sent_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$userId, $data['to_user_id'], $data['message']]);
        return $this->db->lastInsertId();
    }

    private function getUnreadCountData($userId)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND read_at IS NULL");
        $stmt->execute([$userId]);
        return (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }

    private function getUserBankAccountsData($userId)
    {
        $stmt = $this->db->prepare("SELECT id, account_holder_name, account_number, ifsc_code, bank_name, is_primary AS is_default, created_at FROM user_bank_accounts WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function saveUserBankAccountData($userId, $data)
    {
        $stmt = $this->db->prepare("INSERT INTO user_bank_accounts (user_id, account_holder_name, account_number, ifsc_code, bank_name, is_primary, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())");
        $stmt->execute([$userId, $data['account_holder_name'], $data['account_number'], $data['ifsc_code'], $data['bank_name'] ?? null]);
        return $this->db->lastInsertId();
    }

    private function getUserAddressesData($userId)
    {
        $stmt = $this->db->prepare("SELECT id, address_line1, address_line2, city, state, pincode AS postal_code, is_primary AS is_default, created_at FROM user_addresses WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function saveUserAddressData($userId, $data)
    {
        $stmt = $this->db->prepare("INSERT INTO user_addresses (user_id, address_line1, address_line2, city, state, pincode, is_primary, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())");
        $stmt->execute([$userId, $data['address_line1'], $data['address_line2'] ?? null, $data['city'], $data['state'], $data['postal_code']]);
        return $this->db->lastInsertId();
    }

    public function updateNotificationPreferences() {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) $input = [];
        $input = $this->sanitizeArrayDeep($input);
        try {
            $prefs = json_encode($input);
            $this->db->prepare("UPDATE users SET notification_preferences = ? WHERE id = ?")->execute([$prefs, $userId]);
            echo json_encode(['success'=>true]);
        } catch (\Throwable $e) {
            error_log('updateNotificationPreferences failed: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success'=>false,'error'=>'Failed to save notification preferences']);
        }
    }

    public function updateUserPreferences() {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) $input = [];
        $input = $this->sanitizeArrayDeep($input);
        try {
            $prefs = json_encode($input);
            $this->db->prepare("UPDATE users SET preferences = ? WHERE id = ?")->execute([$prefs, $userId]);
            echo json_encode(['success'=>true]);
        } catch (\Throwable $e) {
            error_log('updateUserPreferences failed: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success'=>false,'error'=>'Failed to save preferences']);
        }
    }

    public function deleteAccount() {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $password = (string)($input['password'] ?? '');
        $confirm  = (string)($input['confirm'] ?? '');

        // FIXED (S447): the old code only verified the password when one was
        // SUPPLIED - posting an empty body soft-deleted the account with no
        // confirmation at all. Deleting an account must always require the
        // current password AND an explicit confirmation string.
        if ($password === '') {
            http_response_code(422);
            echo json_encode(['success'=>false,'error'=>'Password is required to delete the account']);
            return;
        }
        if (strtoupper(trim($confirm)) !== 'DELETE') {
            http_response_code(422);
            echo json_encode(['success'=>false,'error'=>'Type DELETE to confirm account deletion']);
            return;
        }
        try {
            $stmt = $this->db->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user || !password_verify($password, $user['password'])) {
                http_response_code(400); echo json_encode(['success'=>false,'error'=>'Incorrect password']); return;
            }
            $this->db->prepare("UPDATE users SET status = 'inactive', name = CONCAT(name, '_deleted_', id), email = CONCAT('deleted_', id, '@deleted.com'), updated_at = NOW() WHERE id = ?")->execute([$userId]);
            try { $this->db->prepare("DELETE FROM api_tokens WHERE user_id = ?")->execute([$userId]); } catch (\Throwable $t) { error_log("MobileUserApiController::" . __FUNCTION__ . " query failed: " . $t->getMessage()); }
            echo json_encode(['success'=>true,'message'=>'Account deleted']);
        } catch (\Throwable $e) {
            http_response_code(500); echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
        }
    }

    public function getPaymentHistory() {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }
        try {
            $stmt = $this->db->prepare("SELECT p.payment_id AS id, p.booking_id, b.booking_number, b.plot_id, p.payment_amount AS amount, p.payment_method, p.transaction_id, p.payment_notes, p.payment_date FROM booking_payments p JOIN plot_bookings b ON p.booking_id = b.id WHERE b.customer_id = ? ORDER BY p.payment_date DESC LIMIT 50");
            $stmt->execute([$userId]);
            $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $stats = [
                'total_paid' => 0,
                'total_count' => count($payments),
                'completed' => 0,
                'pending' => 0,
                'failed' => 0,
            ];
            foreach ($payments as &$p) {
                $p['amount'] = (float)$p['amount'];
                $p['status'] = 'completed';
                $stats['total_paid'] += $p['amount'];
                $stats['completed']++;
            }
            echo json_encode(['success' => true, 'data' => ['payments' => $payments, 'stats' => $stats]]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => true, 'data' => ['payments' => [], 'stats' => ['total_paid' => 0, 'total_count' => 0, 'completed' => 0, 'pending' => 0, 'failed' => 0]]]);
        }
    }

    public function getBlogPosts() {
        $this->setCorsHeaders();
        try {
            $pdo = \App\Core\Database\Database::getInstance()->getConnection();
            $stmt = $pdo->query("SELECT id, title, slug, excerpt, featured_image, category, created_at as published_at, 'APS Dream Home' as author, 5 as reading_time FROM blog_posts WHERE status = 'published' ORDER BY created_at DESC LIMIT 20");
            $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($posts as &$post) {
                if (!empty($post['featured_image'])) {
                    $post['featured_image'] = (defined('BASE_URL') ? BASE_URL : '') . '/' . ltrim($post['featured_image'], '/');
                }
            }
            echo json_encode(['success' => true, 'data' => $posts]);
        } catch (\Throwable $e) {
            error_log('getBlogPosts error: ' . $e->getMessage());
            echo json_encode(['success' => true, 'data' => []]);
        }
    }

    public function getBlogPostDetail($slug) {
        $this->setCorsHeaders();
        try {
            $pdo = \App\Core\Database\Database::getInstance()->getConnection();
            $stmt = $pdo->prepare("SELECT id, title, slug, content, excerpt, featured_image, category, tags, views, created_at as published_at, 'APS Dream Home' as author, 5 as reading_time FROM blog_posts WHERE slug = ? AND status = 'published' LIMIT 1");
            $stmt->execute([$slug]);
            $post = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$post) { http_response_code(404); echo json_encode(['success'=>false,'error'=>'Not found']); return; }
            // Same trust boundary as the web article view: content is stored
            // HTML and may originate from any logged-in user via the mobile
            // submit endpoint, so never ship it raw to clients.
            $post['content'] = \App\Helpers\SafeHtml::sanitize((string)($post['content'] ?? ''));
            if (!empty($post['featured_image'])) {
                $post['featured_image'] = (defined('BASE_URL') ? BASE_URL : '') . '/' . ltrim($post['featured_image'], '/');
            }
            echo json_encode(['success' => true, 'data' => $post]);
        } catch (\Throwable $e) {
            error_log('getBlogPostDetail error: ' . $e->getMessage());
            http_response_code(500); echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
        }
    }

    public function getJobListings() {
        $this->setCorsHeaders();
        try {
            // Columns are aligned to the canonical `careers` table: full table is
            // (title, description, type, department, experience, location, salary_range, status, created_at).
            // Older versions of this query referenced nonexistent columns and the catch silently returned []
            // making the mobile Careers list permanently empty.
            $stmt = $this->db->query("SELECT id, title, department, type AS employment_type, experience AS experience_required, salary_range, location, description, created_at FROM careers WHERE status = 'open' ORDER BY created_at DESC");
            $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $jobs]);
        } catch (\Throwable $e) {
            http_response_code(500);
            error_log('getJobListings failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Unable to fetch job listings']);
        }
    }

    public function getJobDetail($id) {
        $this->setCorsHeaders();
        try {
            $stmt = $this->db->prepare("SELECT * FROM careers WHERE id = ? AND status = 'open' LIMIT 1");
            $stmt->execute([$id]);
            $job = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$job) { http_response_code(404); echo json_encode(['success'=>false,'error'=>'Not found']); return; }
            echo json_encode(['success' => true, 'data' => $job]);
        } catch (\Throwable $e) {
            http_response_code(500); echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
        }
    }

    public function submitJobApplication() {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }
        $input = json_decode(file_get_contents('php://input'), true);
        $jobId = (int)($input['job_id'] ?? 0);
        $name = \App\Core\Security::sanitize($input['name'] ?? '');
        $email = filter_var($input['email'] ?? '', FILTER_SANITIZE_EMAIL);
        $phone = preg_replace('/[^0-9+\-\s()]/', '', $input['phone'] ?? '');
        $coverLetter = \App\Core\Security::sanitize($input['cover_letter'] ?? '');
        $experience = (int)($input['experience'] ?? 0);
        $company = \App\Core\Security::sanitize($input['current_company'] ?? '');
        if (!$jobId || empty($name) || empty($email) || empty($phone)) {
            http_response_code(400); echo json_encode(['success'=>false,'error'=>'Required fields missing']); return;
        }
        try {
            $tid = (int)$this->tenantId();
            // Job must exist, be open, and belong to the caller's tenant
            // (career_id has no FK — unvalidated ids filed junk rows).
            $jobStmt = $this->db->prepare("SELECT id FROM careers WHERE id = ? AND tenant_id = ? AND status = 'open' LIMIT 1");
            $jobStmt->execute([$jobId, $tid]);
            if (!$jobStmt->fetchColumn()) {
                http_response_code(400); echo json_encode(['success'=>false,'error'=>'Invalid or unavailable job']); return;
            }
            // career_applications.status enum is pending/reviewing/
            // shortlisted/rejected/hired — 'new' violated it (strict-mode
            // truncation error made every mobile apply fail with 500).
            $stmt = $this->db->prepare("INSERT INTO career_applications (career_id, full_name, email, phone, cover_letter, experience_years, current_company, status, tenant_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())");
            $stmt->execute([$jobId, $name, $email, $phone, $coverLetter, $experience, $company, $tid]);
            echo json_encode(['success' => true, 'message' => 'Application submitted successfully']);
        } catch (\Throwable $e) {
            error_log("Job application failed: " . $e->getMessage());
            http_response_code(500); echo json_encode(['success'=>false,'error'=>'Application failed. Please try again.']);
        }
    }

    public function getAboutInfo() {
        $this->setCorsHeaders();
        try {
            $stmt = $this->db->query("SELECT content_key, content_value FROM site_content WHERE section = 'about' AND is_active = 1");
            $content = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            $team = [];
            try {
                $stmt2 = $this->db->query("SELECT id, name, position, photo, bio, experience, expertise, linkedin, facebook_url, instagram_url, category, group_name, sort_order FROM team_members WHERE status = 'active' ORDER BY sort_order ASC, id ASC LIMIT 10");
                $team = $stmt2->fetchAll(PDO::FETCH_ASSOC);
            } catch (\Throwable $e) { error_log("MobileUserApiController::" . __FUNCTION__ . " query failed: " . $e->getMessage()); }
            // Real counts from the DB (previously hardcoded 4/5000/500/4):
            // colonies/projects = active colonies (the app's Projects page
            // lists colonies), plots = rows in plots, families = distinct
            // buyers recorded in plot_bookings.
            $coloniesCount = (int)$this->db->query("SELECT COUNT(*) FROM colonies WHERE is_active = 1 AND deleted_at IS NULL")->fetchColumn();
            $plotsCount = (int)$this->db->query("SELECT COUNT(*) FROM plots")->fetchColumn();
            $availableCount = (int)$this->db->query("SELECT COUNT(*) FROM plots WHERE status = 'available'")->fetchColumn();
            $familiesCount = (int)$this->db->query("SELECT COUNT(DISTINCT customer_id) FROM plot_bookings WHERE customer_id IS NOT NULL")->fetchColumn();
            $stats = [
                'projects' => $coloniesCount,
                'plots' => $plotsCount,
                'available_plots' => $availableCount,
                'families' => $familiesCount,
                'colonies' => $coloniesCount,
            ];
            echo json_encode(['success' => true, 'data' => ['content' => $content, 'team' => $team, 'stats' => $stats]]);
        } catch (\Throwable $e) {
            // No invented numbers on failure: empty stats hides the row.
            echo json_encode(['success' => true, 'data' => ['content' => [], 'team' => [], 'stats' => []]]);
        }
    }

    public function getLoans() {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }
        try {
            $svc = new \App\Services\Loan\CompanyLoanService($this->db->getConnection());
            $loans = $svc->listLoans(['customer_id' => $userId]);
            echo json_encode(['success'=>true, 'data' => $loans]);
        } catch (\Throwable $e) {
            echo json_encode(['success'=>false, 'error'=>$e->getMessage()]);
        }
    }

    public function getLoanDetail($id) {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }
        try {
            $svc = new \App\Services\Loan\CompanyLoanService($this->db->getConnection());
            $loan = $svc->getLoanById((int)$id);
            if (!$loan) { http_response_code(404); echo json_encode(['success'=>false,'error'=>'Not found']); return; }
            $installments = $svc->getInstallments((int)$id);
            $guarantors = $svc->getGuarantors((int)$id);
            $documents = $svc->getDocuments((int)$id);
            echo json_encode(['success'=>true, 'data'=>['loan'=>$loan,'installments'=>$installments,'guarantors'=>$guarantors,'documents'=>$documents]]);
        } catch (\Throwable $e) {
            echo json_encode(['success'=>false, 'error'=>$e->getMessage()]);
        }
    }

    public function getLoanInstallments($id) {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }
        try {
            $svc = new \App\Services\Loan\CompanyLoanService($this->db->getConnection());
            $installments = $svc->getInstallments((int)$id);
            echo json_encode(['success'=>true, 'data'=>$installments]);
        } catch (\Throwable $e) {
            echo json_encode(['success'=>false, 'error'=>$e->getMessage()]);
        }
    }

    public function applyLoan() {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }
        $input = json_decode(file_get_contents('php://input'), true);
        if (empty($input)) $input = $_POST;
        $input['customer_id'] = $userId;
        if (isset($input['purpose'])) $input['purpose'] = \App\Core\Security::sanitize((string)$input['purpose']);
        if (isset($input['notes'])) $input['notes'] = \App\Core\Security::sanitize((string)$input['notes']);
        if (isset($input['interest_type'])) $input['interest_type'] = in_array($input['interest_type'], ['flat','reducing','bullet']) ? $input['interest_type'] : 'flat';
        if (isset($input['start_date'])) {
            $ts = strtotime($input['start_date']);
            $input['start_date'] = $ts ? date('Y-m-d', $ts) : date('Y-m-d');
        }
        try {
            $svc = new \App\Services\Loan\CompanyLoanService($this->db->getConnection());
            $result = $svc->createLoan($input);
            echo json_encode($result);
        } catch (\Throwable $e) {
            echo json_encode(['success'=>false, 'error'=>$e->getMessage()]);
        }
    }

    public function getLoanOffers() {
        $this->setCorsHeaders();
        try {
            $svc = new \App\Services\Loan\CompanyLoanService($this->db->getConnection());
            $offers = $svc->getOffers();
            $offers = array_map(function($o) { return ['id'=>$o['id'],'name'=>$o['name'],'description'=>$o['description'],'offer_type'=>$o['offer_type'],'interest_free_months'=>$o['interest_free_months'],'max_tenure_months'=>$o['max_tenure_months'],'max_amount'=>$o['max_amount']]; }, $offers);
            echo json_encode(['success'=>true, 'data'=>$offers]);
        } catch (\Throwable $e) {
            echo json_encode(['success'=>false, 'error'=>$e->getMessage()]);
        }
    }

    public function calculateLoanEligibility() {
        $this->setCorsHeaders();
        $input = json_decode(file_get_contents('php://input'), true);
        if (empty($input)) $input = $_GET;
        $amount = (float)($input['amount'] ?? 0);
        $rate = (float)($input['rate'] ?? 10);
        $tenure = (int)($input['tenure_months'] ?? 60);
        $interestFreeMonths = (int)($input['interest_free_months'] ?? 0);
        try {
            $svc = new \App\Services\Loan\InterestFreeOfferService($this->db->getConnection());
            $result = $svc->calculateSavings($amount, $rate, $tenure, $interestFreeMonths);
            echo json_encode(['success'=>true, 'data'=>$result]);
        } catch (\Throwable $e) {
            echo json_encode(['success'=>false, 'error'=>$e->getMessage()]);
        }
    }

    public function getEarlySettlement($id) {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }
        try {
            $svc = new \App\Services\Loan\CompanyLoanService($this->db->getConnection());
            $result = $svc->calculateEarlySettlement((int)$id);
            echo json_encode($result);
        } catch (\Throwable $e) {
            echo json_encode(['success'=>false, 'error'=>$e->getMessage()]);
        }
    }

    public function reraVerify($reraNumber = null) {
        $this->setCorsHeaders();
        $reraNumber = $reraNumber ?? ($_GET['rera_number'] ?? '');
        $stateCode = strtoupper($_GET['state_code'] ?? 'UP');

        if (empty($reraNumber)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'RERA number is required']);
            return;
        }

        try {
            $service = new \App\Services\Legal\RERAVerificationService();
            $result = $service->verifyByReraNumber($reraNumber, $stateCode);

            if (!empty($result['success']) && !empty($result['project'])) {
                $project = $result['project'];
                echo json_encode([
                    'success' => true,
                    'data' => [
                        'rera_number' => $project['rera_number'] ?? $reraNumber,
                        'project_name' => $project['project_name'] ?? '',
                        'builder_name' => $project['builder_name'] ?? '',
                        'status' => $project['status'] ?? 'Unknown',
                        'registration_date' => $project['registration_date'] ?? '',
                        'valid_upto' => $project['valid_upto'] ?? '',
                        'total_area' => $project['total_area'] ?? '',
                        'total_units' => $project['total_units'] ?? 0,
                        'address' => $project['address'] ?? '',
                        'city' => $project['city'] ?? '',
                        'state_code' => $project['state_code'] ?? $stateCode,
                    ],
                    'source' => $result['source'] ?? 'database',
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'error' => 'No project found for RERA number: ' . $reraNumber,
                ]);
            }
        } catch (\Throwable $e) {
            error_log('reraVerify error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Verification failed']);
        }
    }

    public function reraSearch() {
        $this->setCorsHeaders();
        $builder = $_GET['builder'] ?? '';
        $city = $_GET['city'] ?? '';
        $stateCode = strtoupper($_GET['state_code'] ?? 'UP');

        try {
            $service = new \App\Services\Legal\RERAVerificationService();
            $criteria = ['state_code' => $stateCode];
            if ($builder) $criteria['builder_name'] = $builder;
            if ($city) $criteria['city'] = $city;

            $result = $service->searchProjects($criteria);
            echo json_encode([
                'success' => true,
                'data' => $result['projects'] ?? [],
            ]);
        } catch (\Throwable $e) {
            error_log('reraSearch error: ' . $e->getMessage());
            echo json_encode(['success' => true, 'data' => []]);
        }
    }

    public function reraProjects() {
        $this->setCorsHeaders();
        try {
            $pdo = \App\Core\Database\Database::getInstance()->getConnection();
            // Live rera_projects schema: validity_date (not valid_upto), area_sqm (not total_area).
            // Old column names 1054'd every call, making the mobile RERA list permanently empty.
            $stmt = $pdo->query("SELECT id, rera_number, project_name, builder_name, status, registration_date, validity_date, area_sqm, total_units, city, state_code FROM rera_projects WHERE is_active = 1 ORDER BY created_at DESC LIMIT 20");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $projects = array_map(static function (array $p): array {
                $rera = trim((string)($p['rera_number'] ?? ''));
                $status = trim((string)($p['status'] ?? ''));
                $p['rera_number'] = $rera !== '' ? $rera : null;
                $p['status'] = $status !== '' ? $status : 'Not published yet';
                $p['project_name'] = trim((string)($p['project_name'] ?? '')) ?: 'Project';
                $p['builder_name'] = trim((string)($p['builder_name'] ?? '')) ?: 'APS Dream Homes';
                return $p;
            }, $rows);
            echo json_encode([
                'success' => true,
                'data' => $projects,
                'message' => empty($projects) ? 'RERA details are not published yet.' : null,
            ]);
        } catch (\Throwable $e) {
            error_log('reraProjects error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'data' => [], 'message' => 'Unable to load RERA details right now.']);
        }
    }

    public function directoryCategories() {
        $this->setCorsHeaders();
        try {
            $service = new \App\Services\DirectoryService();
            $categories = $service->getActiveCategories();
            $catData = [];
            foreach ($categories as $cat) {
                $catData[] = [
                    'id' => $cat['id'],
                    'name' => $cat['name'],
                    'slug' => $cat['slug'] ?? '',
                    'description' => $cat['description'] ?? '',
                    'icon' => $cat['icon'] ?? 'fas fa-building',
                    'listing_count' => (int)($cat['listing_count'] ?? 0),
                ];
            }
            echo json_encode(['success' => true, 'data' => $catData]);
        } catch (\Throwable $e) {
            error_log('directoryCategories error: ' . $e->getMessage());
            echo json_encode(['success' => true, 'data' => []]);
        }
    }

    /** GET /api/v2/mobile/faqs — active help FAQs (admin-managed table). */
    public function getFaqs() {
        $this->setCorsHeaders();
        try {
            $tid = (int)$this->tenantId();
            $stmt = $this->db->prepare(
                "SELECT id, question, answer, category FROM faqs
                 WHERE tenant_id = ? AND status = 'active'
                 ORDER BY category ASC, display_order ASC, id ASC"
            );
            $stmt->execute([$tid > 1 ? $tid : 1]);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []]);
        } catch (\Throwable $e) {
            error_log('getFaqs error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'FAQs load nahi hue']);
        }
    }

    /** GET /api/v2/mobile/payment-accounts — company accounts customers pay into (UPI + bank transfer). */
    public function getPaymentAccounts() {
        $this->setCorsHeaders();
        try {
            $accounts = \App\Services\PaymentAccountConfig::accounts();
            $upi = \App\Services\PaymentAccountConfig::primaryUpi();
            $bank = \App\Services\PaymentAccountConfig::bankTransferAccount();
            echo json_encode([
                'success' => true,
                'data' => [
                    'accounts' => $accounts,
                    'upi_id' => $upi['upi_id'] ?? null,
                    'upi_name' => $upi['merchant_name'] ?? null,
                    'bank_account' => $bank,
                ],
            ]);
        } catch (\Throwable $e) {
            error_log('getPaymentAccounts error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Payment accounts load nahi hue']);
        }
    }

    public function directoryFeatured() {
        $this->setCorsHeaders();
        try {
            $service = new \App\Services\DirectoryService();
            $listings = $service->getFeaturedListings(10);
            $listingData = [];
            foreach ($listings as $l) {
                $listingData[] = [
                    'id' => $l['id'],
                    'business_name' => $l['business_name'] ?? '',
                    'category_name' => $l['category_name'] ?? '',
                    'rating' => (float)($l['rating'] ?? 0),
                    'review_count' => (int)($l['review_count'] ?? 0),
                    'city' => $l['city'] ?? '',
                    'is_verified' => (bool)($l['is_verified'] ?? false),
                    'description' => $l['description'] ?? '',
                    'phone' => $l['phone'] ?? '',
                ];
            }
            echo json_encode(['success' => true, 'data' => $listingData]);
        } catch (\Throwable $e) {
            error_log('directoryFeatured error: ' . $e->getMessage());
            echo json_encode(['success' => true, 'data' => []]);
        }
    }

    public function directoryJobs() {
        $this->setCorsHeaders();
        try {
            $service = new \App\Services\DirectoryService();
            // DirectoryService::getJobs() returns a wrapper array (items/total/...),
            // NOT a flat list — iterating it yielded one garbage entry per key.
            $jobsResult = $service->getJobs('', '', -1, 1);
            $jobs = $jobsResult['items'] ?? [];
            // directory_jobs has salary_range (free text) but no salary_min/salary_max
            // columns — parse numeric ranges; fall back to 0,0 (mobile shows "Negotiable").
            $jobData = [];
            foreach ($jobs as $j) {
                $range = (string)($j['salary_range'] ?? '');
                $salaryMin = 0; $salaryMax = 0;
                $compact = preg_replace('/[^0-9,.\-]/', '', $range);
                if (preg_match_all('/\d[\d,]{2,}/', $compact, $m) && !empty($m[0])) {
                    $nums = array_map(static fn($s) => (int)str_replace(',', '', $s), $m[0]);
                    sort($nums);
                    if (count($nums) >= 2) {
                        $salaryMin = $nums[0];
                        $salaryMax = end($nums);
                    } else {
                        $salaryMin = $salaryMax = $nums[0];
                    }
                }
                $jobData[] = [
                    'id' => $j['id'] ?? null,
                    'title' => $j['title'] ?? '',
                    'company' => $j['business_name'] ?? '',
                    'location' => $j['location'] ?? $j['city'] ?? '',
                    'salary_min' => $salaryMin,
                    'salary_max' => $salaryMax,
                    'salary_range' => $range,
                    'job_type' => $j['job_type'] ?? '',
                    'category' => $j['category'] ?? '',
                ];
            }
            echo json_encode(['success' => true, 'data' => $jobData]);
        } catch (\Throwable $e) {
            error_log('directoryJobs error: ' . $e->getMessage());
            echo json_encode(['success' => true, 'data' => []]);
        }
    }

    public function markMessageRead($messageId) {
        $this->setCorsHeaders();
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        $this->db->query(
            "UPDATE property_messages SET is_read = 1 WHERE id = ? AND receiver_id = ?",
            [(int)$messageId, $userId]
        );
        echo json_encode(['success' => true]);
    }

    /**
     * Deep-sanitize an array: escape all string values recursively.
     */
    private function sanitizeArrayDeep(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            $safeKey = htmlspecialchars((string)$key, ENT_QUOTES, 'UTF-8');
            if (is_string($value)) {
                $sanitized[$safeKey] = \App\Core\Security::sanitize($value);
            } elseif (is_array($value)) {
                $sanitized[$safeKey] = $this->sanitizeArrayDeep($value);
            } else {
                $sanitized[$safeKey] = $value;
            }
        }
        return $sanitized;
    }

    // ============================================================
    // WALLET ACTIVATION PACKAGES
    // ============================================================

    public function walletActivationPackages() {
        $this->setCorsHeaders();
        try {
            $service = new \App\Services\WalletActivationService();
            $packages = $service->getActivePackages();
            
            $data = [];
            foreach ($packages as $pkg) {
                $data[] = [
                    'id' => $pkg['id'],
                    'name' => $pkg['name'],
                    'slug' => $pkg['slug'],
                    'description' => $pkg['description'],
                    'price' => (float)$pkg['price'],
                    'referral_reward' => (float)($pkg['referral_reward'] ?? 0),
                    'referral_pct_l1' => (float)($pkg['referral_pct_l1'] ?? 0),
                    'referral_pct_l2' => (float)($pkg['referral_pct_l2'] ?? 0),
                    'features' => $pkg['features'],
                    'is_popular' => $pkg['slug'] === 'pro',
                ];
            }
            echo json_encode(['success' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            error_log('walletActivationPackages error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch packages']);
        }
    }

    public function walletActivationMyWallet() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $service = new \App\Services\WalletActivationService();
            $isActivated = $service->isWalletActivated($userId);
            $userPurchase = $service->getUserPurchase($userId);
            $packages = $service->getActivePackages();

            $data = [
                'is_activated' => $isActivated,
                'current_package' => $userPurchase ? [
                    'id' => $userPurchase['id'],
                    'name' => $userPurchase['package_name'],
                    'slug' => $userPurchase['slug'],
                    'activated_at' => $userPurchase['activated_at'],
                    'expires_at' => $userPurchase['activation_expires_at'],
                    'features' => $userPurchase['features'],
                ] : null,
                'packages' => array_map(function($pkg) {
                    $pkg['features'] = $pkg['features'] ?? [];
                    $pkg['is_owned'] = $userPurchase && $userPurchase['package_id'] == $pkg['id'];
                    $pkg['is_higher_tier'] = $userPurchase && in_array($userPurchase['slug'], ['pro', 'premium']) && $pkg['slug'] === 'basic';
                    return $pkg;
                }, $packages),
            ];

            echo json_encode(['success' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            error_log('walletActivationMyWallet error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch wallet data']);
        }
    }

    public function walletActivationPurchase() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $packageId = (int)($input['package_id'] ?? 0);
            $paymentMode = $input['payment_mode'] ?? 'razorpay';

            if (!$packageId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid package']);
                return;
            }

            $service = new \App\Services\WalletActivationService();
            $result = $service->purchasePackage($userId, $packageId, $paymentMode);

            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('walletActivationPurchase error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Purchase failed']);
        }
    }

    public function walletActivationVerifyPayment() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $purchaseId = (int)($input['purchase_id'] ?? 0);
            $razorpayPaymentId = $input['razorpay_payment_id'] ?? '';
            $razorpayOrderId = $input['razorpay_order_id'] ?? '';
            $razorpaySignature = $input['razorpay_signature'] ?? '';

            if (!$purchaseId || !$razorpayPaymentId || !$razorpayOrderId || !$razorpaySignature) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid payment data']);
                return;
            }

            // Signature must be verified before anything is activated: the
            // old code activated a purchase for any posted payment ids.
            $gateway = new \App\Services\Gateway\RazorpayService();
            if (!$gateway->verifyPaymentSignature($razorpayOrderId, $razorpayPaymentId, $razorpaySignature)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Payment verification failed']);
                return;
            }

            $service = new \App\Services\WalletActivationService();
            $result = $service->activatePurchase($purchaseId, $userId, $razorpayOrderId, $razorpayPaymentId);

            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('walletActivationVerifyPayment error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Activation failed']);
        }
    }

    // ============================================================
    // REFERRAL EARNINGS
    // ============================================================

    public function referralEarnings() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $service = new \App\Services\ReferralService();
            $breakdown = $service->getReferralEarningsBreakdown($userId);

            // Format for mobile
            $data = [
                'summary' => [
                    'total_referrals' => (int)($breakdown['summary']['total_referrals'] ?? 0),
                    'active_referrals' => (int)($breakdown['summary']['active_referrals'] ?? 0),
                    'total_earned' => (float)($breakdown['summary']['total_earned'] ?? 0),
                    'pending_earned' => (float)($breakdown['summary']['pending_earned'] ?? 0),
                    'this_month' => (float)($breakdown['summary']['this_month'] ?? 0),
                ],
                'by_type' => [],
                'recent' => [],
            ];

            foreach ($breakdown['by_type'] as $type => $row) {
                if (($row['count'] ?? 0) > 0) {
                    $data['by_type'][] = [
                        'type' => $type,
                        'label' => $row['label'],
                        'count' => (int)$row['count'],
                        'amount' => (float)$row['amount'],
                    ];
                }
            }

            foreach (array_slice($breakdown['recent'] ?? [], 0, 10) as $item) {
                $data['recent'][] = [
                    'type' => $item['commission_type'] ?? 'referral',
                    'amount' => (float)($item['amount'] ?? 0),
                    'status' => $item['status'] ?? 'pending',
                    'created_at' => $item['created_at'] ?? '',
                    'booking_id' => (int)($item['booking_id'] ?? 0),
                    'notes' => $item['notes'] ?? '',
                ];
            }

            echo json_encode(['success' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            error_log('referralEarnings error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch earnings']);
        }
    }

    public function associateOffers() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }
            // NOTE: plot_bookings.associate_id stores users.id, so pass $userId.
            $offers = (new \App\Services\AssociateOfferService())->visibleOffers($userId);
            echo json_encode(['success' => true, 'data' => $offers]);
        } catch (\Throwable $e) {
            error_log('associateOffers error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch offers']);
        }
    }

    public function promotionalOffers() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }
            $stmt = $this->db->prepare("
                SELECT id, title, description, festival_name,
                       discount_percentage, discount_type, discount_value,
                       min_booking_amount, colony_id, promo_code,
                       valid_from, valid_until, max_redemptions, times_redeemed,
                       banner_image
                FROM promotional_offers
                WHERE status = 'active' AND (valid_until IS NULL OR valid_until >= CURDATE())
                ORDER BY valid_until ASC LIMIT 20
            ");
            $stmt->execute();
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []]);
        } catch (\Throwable $e) {
            error_log('promotionalOffers error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch offers']);
        }
    }

    public function validatePromo() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['valid' => false, 'message' => 'Unauthorized']);
                return;
            }
            $input = json_decode((string) file_get_contents('php://input'), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $code = trim((string)($input['promo_code'] ?? ''));
            $plotValue = (float)($input['plot_value'] ?? 0.0);
            $colonyId = isset($input['colony_id']) && $input['colony_id'] !== '' ? (int)$input['colony_id'] : null;
            $service = new \App\Services\FestivalOfferService($this->db instanceof \PDO ? $this->db : null);
            echo json_encode($service->validateCustomerPromo($code, $plotValue, $colonyId));
        } catch (\Throwable $e) {
            error_log('validatePromo error: ' . $e->getMessage());
            echo json_encode(['valid' => false, 'message' => 'Unable to validate promo code right now']);
        }
    }

    public function referralLeaderboard() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $service = new \App\Services\ReferralService();
            $leaderboard = $service->getLeaderboard(20, 'all');
            $userRank = $service->getUserRank($userId);

            $data = [
                'leaderboard' => array_map(function($item) {
                    return [
                        'rank' => (int)($item['rank'] ?? 0),
                        'name' => $item['name'] ?? 'Unknown',
                        'referral_code' => $item['referral_code'] ?? '',
                        'total_referrals' => (int)($item['total_referrals'] ?? 0),
                        'total_earned' => (float)($item['total_earned'] ?? 0),
                        'tier' => $item['tier'] ?? 'bronze',
                    ];
                }, $leaderboard),
                'my_rank' => [
                    'rank' => $userRank['rank'] ?? 0,
                    'total' => $userRank['total'] ?? 0,
                    'referral_count' => $userRank['referral_count'] ?? 0,
                    'tier' => $userRank['tier'] ?? 'bronze',
                ],
            ];

            echo json_encode(['success' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            error_log('referralLeaderboard error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch leaderboard']);
        }
    }

    public function referralShareUrl() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $service = new \App\Services\ReferralService();
            $code = $service->getReferralCode($userId);
            $url = $service->getShareUrl($code);
            $qr = $service->getQRCode($url);

            echo json_encode([
                'success' => true,
                'data' => [
                    'referral_code' => $code,
                    'share_url' => $url,
                    'qr_code' => $qr,
                ],
            ]);
        } catch (\Throwable $e) {
            error_log('referralShareUrl error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to generate share URL']);
        }
    }

    // ============================================================
    // WALLET BALANCE
    // ============================================================

    public function walletBalance() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $service = new \App\Services\WalletService();
            $balance = $service->getBalance($userId);
            $transactions = $service->getTransactions($userId, 10);

            echo json_encode([
                'success' => true,
                'data' => [
                    'balance' => (float)$balance,
                    'recent_transactions' => array_map(function($txn) {
                        return [
                            'id' => $txn['id'] ?? 0,
                            'type' => $txn['transaction_type'] ?? '',
                            'category' => $txn['transaction_category'] ?? '',
                            'amount' => (float)($txn['amount'] ?? 0),
                            'balance_after' => (float)($txn['balance_after'] ?? 0),
                            'description' => $txn['description'] ?? '',
                            'created_at' => $txn['created_at'] ?? '',
                        ];
                    }, $transactions),
                ],
            ]);
        } catch (\Throwable $e) {
            error_log('walletBalance error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch wallet']);
        }
    }

    // ============================================================
    // EMPLOYEE SELF-SERVICE PORTAL API
    // ============================================================

    public function getTaxRegime() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $service = new \App\Services\EmployeeSelfServiceService();
            $currentYear = (int)date('Y');
            $regime = $service->getTaxRegime($userId, $currentYear);

            echo json_encode(['success' => true, 'data' => $regime]);
        } catch (\Throwable $e) {
            error_log('getTaxRegime error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch tax regime']);
        }
    }

    public function setTaxRegime() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $regime = $input['regime'] ?? 'new';
            $financialYear = (int)($input['financial_year'] ?? date('Y'));

            if (!in_array($regime, ['old', 'new'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid regime']);
                return;
            }

            $service = new \App\Services\EmployeeSelfServiceService();
            $result = $service->setTaxRegime($userId, $financialYear, $regime);
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('setTaxRegime error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to set tax regime']);
        }
    }

    public function getInvestmentDeclaration() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $financialYear = (int)($_GET['financial_year'] ?? date('Y'));
            $service = new \App\Services\EmployeeSelfServiceService();
            $declarations = $service->getInvestmentDeclaration($userId, $financialYear);

            // Section limits
            $sectionLimits = [
                '80C' => 150000, '80CCD1B' => 50000, '80D' => 25000, 'HRA' => 0,
                '24B' => 200000, '80E' => 0, '80G' => 0, '80TTA' => 10000,
            ];

            echo json_encode([
                'success' => true,
                'data' => [
                    'financial_year' => $financialYear,
                    'declarations' => $declarations,
                    'section_limits' => $sectionLimits,
                ],
            ]);
        } catch (\Throwable $e) {
            error_log('getInvestmentDeclaration error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch declarations']);
        }
    }

    public function saveInvestmentDeclaration() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $financialYear = (int)($input['financial_year'] ?? date('Y'));
            $declarations = $input['declarations'] ?? [];

            $service = new \App\Services\EmployeeSelfServiceService();
            $result = $service->saveInvestmentDeclaration($userId, $financialYear, $declarations);
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('saveInvestmentDeclaration error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to save declarations']);
        }
    }

    public function uploadInvestmentProof() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $financialYear = (int)($_POST['financial_year'] ?? date('Y'));
            $section = $_POST['section'] ?? '';

            if (!$section || empty($_FILES['proof_file']['tmp_name'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Section and file required']);
                return;
            }

            $service = new \App\Services\EmployeeSelfServiceService();
            $result = $service->uploadInvestmentProof($userId, $financialYear, $section, $_FILES['proof_file']);
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('uploadInvestmentProof error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to upload proof']);
        }
    }

    public function getForm16List() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $service = new \App\Services\EmployeeSelfServiceService();
            $form16List = $service->getForm16List($userId);

            echo json_encode(['success' => true, 'data' => $form16List]);
        } catch (\Throwable $e) {
            error_log('getForm16List error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch Form 16 list']);
        }
    }

    public function generateForm16() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $financialYear = (int)($input['financial_year'] ?? 0);
            if (!$financialYear) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Financial year required']); return; }

            $service = new \App\Services\EmployeeSelfServiceService();
            $result = $service->generateForm16($userId, $financialYear);
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('generateForm16 error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to generate Form 16']);
        }
    }

    public function downloadForm16($financialYear) {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            // Read-only: stream the already-generated PDF. Generation stays on
            // POST /form16/generate (a GET must never write).
            $empId = $this->getEmployeeId($userId);
            $row = $empId > 0 ? $this->db->fetchOne(
                "SELECT file_path FROM employee_form16 WHERE employee_id = ? AND financial_year = ? AND tenant_id = ?",
                [$empId, (int)$financialYear, $this->tenantId()]
            ) : null;
            $path = (string)($row['file_path'] ?? '');
            if ($path === '' || !is_file($path)) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Form 16 generate karein pehle']);
                return;
            }
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="Form16-' . (int)$financialYear . '.pdf"');
            header('Content-Length: ' . filesize($path));
            header('X-Content-Type-Options: nosniff');
            readfile($path);
        } catch (\Throwable $e) {
            error_log('downloadForm16 error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to download Form 16']);
        }
    }

    public function getPayslips() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $limit = (int)($_GET['limit'] ?? 24);
            $service = new \App\Services\EmployeeSelfServiceService();
            $payslips = $service->getPayslipHistory($userId, $limit);

            echo json_encode(['success' => true, 'data' => $payslips]);
        } catch (\Throwable $e) {
            error_log('getPayslips error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch payslips']);
        }
    }

    public function downloadPayslip($id) {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            // Ownership: only the payslip's own employee may download it.
            $ownStmt = $this->db->prepare("SELECT ep.id FROM employee_payslips ep JOIN employees e ON e.id = ep.employee_id WHERE ep.id = ? AND e.user_id = ? AND ep.tenant_id = ? AND ep.status IN ('approved','paid')");
            $ownStmt->execute([(int)$id, $userId, $this->tenantId()]);
            if (!$ownStmt->fetchColumn()) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Payslip not found']);
                return;
            }

            $service = new \App\Services\EmployeeSelfServiceService();
            $pdfPath = $service->getPayslipPdf((int)$id);

            // PdfService returns an absolute filesystem path; older code
            // prefixed APP_PATH (the app/ subdir) producing a garbage path
            // that never existed — every download 404'd.
            $fullPath = $pdfPath && file_exists($pdfPath)
                ? $pdfPath
                : ($pdfPath ? dirname(APP_PATH) . '/' . ltrim($pdfPath, '/\\') : null);
            if (!$fullPath || !file_exists($fullPath)) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Payslip PDF not found']);
                return;
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="Payslip_' . (int)$id . '.pdf"');
            header('Content-Length: ' . filesize($fullPath));
            readfile($fullPath);
            exit;
        } catch (\Throwable $e) {
            error_log('downloadPayslip error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to download payslip']);
        }
    }

    public function getLeaveBalances() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $year = (int)($_GET['year'] ?? date('Y'));
            $service = new \App\Services\EmployeeSelfServiceService();
            $balances = $service->getLeaveBalances($userId, $year);

            echo json_encode(['success' => true, 'data' => $balances]);
        } catch (\Throwable $e) {
            error_log('getLeaveBalances error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch leave balances']);
        }
    }

    public function applyLeave() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $service = new \App\Services\EmployeeSelfServiceService();
            $result = $service->applyLeave($userId, $input);
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('applyLeave error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to apply leave']);
        }
    }

    public function getLeaveHistory() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $limit = (int)($_GET['limit'] ?? 50);
            $service = new \App\Services\EmployeeSelfServiceService();
            $history = $service->getLeaveHistory($userId, $limit);

            echo json_encode(['success' => true, 'data' => $history]);
        } catch (\Throwable $e) {
            error_log('getLeaveHistory error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch leave history']);
        }
    }

    public function getReimbursements() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $limit = (int)($_GET['limit'] ?? 50);
            $service = new \App\Services\EmployeeSelfServiceService();
            $reimbursements = $service->getReimbursementHistory($userId, $limit);

            // Claim types for dropdown
            $claimTypes = [
                'medical' => 'Medical Reimbursement',
                'lta' => 'Leave Travel Allowance (LTA)',
                'fuel' => 'Fuel / Conveyance',
                'phone' => 'Phone / Mobile',
                'internet' => 'Internet / Broadband',
                'books' => 'Books & Periodicals',
                'training' => 'Training & Development',
                'other' => 'Other',
            ];

            echo json_encode(['success' => true, 'data' => $reimbursements, 'claim_types' => $claimTypes]);
        } catch (\Throwable $e) {
            error_log('getReimbursements error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch reimbursements']);
        }
    }

    public function submitReimbursement() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            // Handle multipart/form-data
            $data = $_POST;
            $data['receipt_file'] = $_FILES['receipt_file'] ?? null;

            $service = new \App\Services\EmployeeSelfServiceService();
            $result = $service->submitReimbursement($userId, $data);
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('submitReimbursement error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to submit reimbursement']);
        }
    }

    public function getProfile() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $stmt = $this->db->prepare("SELECT u.id, u.name, u.email, u.phone, u.role, u.referral_code, u.date_of_birth, u.address, u.emergency_contact, u.pan_number, u.aadhaar_number, u.bank_account, u.bank_ifsc, e.employee_code, e.designation, e.department, e.joining_date, e.status as employment_status FROM users u LEFT JOIN employees e ON e.user_id = u.id WHERE u.id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            // Effective referral code: users.referral_code, else the MLM
            // profile code (associates often only have the latter).
            if (empty($profile['referral_code'])) {
                try {
                    $codeStmt = $this->db->prepare("SELECT referral_code FROM mlm_profiles WHERE user_id = ? LIMIT 1");
                    $codeStmt->execute([$userId]);
                    $mlmCode = $codeStmt->fetchColumn();
                    $profile['referral_code'] = $mlmCode ? (string)$mlmCode : null;
                } catch (\Throwable $e) {
                    $profile['referral_code'] = null;
                }
            }

            echo json_encode(['success' => true, 'data' => $profile]);
        } catch (\Throwable $e) {
            error_log('getProfile error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch profile']);
        }
    }

    public function getLeaveTypes() {
        $this->setCorsHeaders();
        try {
            $stmt = $this->db->prepare("SELECT id, name, code, days_per_year, color, description FROM leave_types WHERE status = 'active' ORDER BY name");
            $stmt->execute();
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        } catch (\Throwable $e) {
            error_log('getLeaveTypes error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch leave types']);
        }
    }

    public function getSelfServiceDashboard() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $service = new \App\Services\EmployeeSelfServiceService();
            $year = (int)date('Y');
            $month = date('Y-m');
            echo json_encode(['success' => true, 'data' => [
                'tax_regime' => $service->getTaxRegime($userId, $year),
                'leave_balances' => $service->getLeaveBalances($userId, $year),
                'payslips' => $service->getPayslipHistory($userId, 6),
                'reimbursements' => $service->getReimbursementHistory($userId, 5),
                'attendance_stats' => $service->getAttendanceStats($userId, $month),
            ]]);
        } catch (\Throwable $e) {
            error_log('getSelfServiceDashboard error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch dashboard']);
        }
    }

    public function updateProfile() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $service = new \App\Services\EmployeeSelfServiceService();
            $result = $service->updateProfile($userId, $input);
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('updateProfile error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to update profile']);
        }
    }

    public function changePassword() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $currentPassword = $input['current_password'] ?? '';
            $newPassword = $input['new_password'] ?? '';

            $service = new \App\Services\EmployeeSelfServiceService();
            $result = $service->changePassword($userId, $currentPassword, $newPassword);
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('changePassword error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to change password']);
        }
    }

    public function getAttendance() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $month = $_GET['month'] ?? date('Y-m');
            $service = new \App\Services\EmployeeSelfServiceService();
            $attendance = $service->getAttendance($userId, $month);

            echo json_encode(['success' => true, 'data' => $attendance]);
        } catch (\Throwable $e) {
            error_log('getAttendance error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch attendance']);
        }
    }

    public function getAttendanceStats() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $month = $_GET['month'] ?? date('Y-m');
            $service = new \App\Services\EmployeeSelfServiceService();
            $stats = $service->getAttendanceStats($userId, $month);

            echo json_encode(['success' => true, 'data' => $stats]);
        } catch (\Throwable $e) {
            error_log('getAttendanceStats error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch attendance stats']);
        }
    }

    // ============================================================
    // GRATUITY CALCULATOR
    // ============================================================

    public function gratuityCalculator() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $calculationDate = $_GET['calculation_date'] ?? date('Y-m-d');
            $service = new \App\Services\GratuityService();
            $result = $service->calculateGratuity($userId, $calculationDate);
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('gratuityCalculator error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to calculate gratuity']);
        }
    }

    public function gratuityEligibilityReport() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $service = new \App\Services\GratuityService();
            $report = $service->getLiabilityReport();
            echo json_encode(['success' => true, 'data' => $report]);
        } catch (\Throwable $e) {
            error_log('gratuityEligibilityReport error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch report']);
        }
    }

    public function gratuityDetail($id) {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $service = new \App\Services\GratuityService();
            $result = $service->calculateGratuity((int)$id, date('Y-m-d'));
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('gratuityDetail error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch detail']);
        }
    }

    // ============================================================
    // FULL & FINAL SETTLEMENT
    // ============================================================

    public function fnfCalculator() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $params = [
                'last_working_day' => $input['last_working_day'] ?? date('Y-m-d'),
                'resignation_date' => $input['resignation_date'] ?? date('Y-m-d'),
                'notice_period_days' => (int)($input['notice_period_days'] ?? 30),
                'notice_served_days' => (int)($input['notice_served_days'] ?? 0),
                'exit_type' => $input['exit_type'] ?? 'resignation',
            ];

            $service = new \App\Services\FullAndFinalSettlementService();
            $result = $service->calculateSettlement((int)$input['employee_id'] ?? 0, $params);
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('fnfCalculator error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to calculate settlement']);
        }
    }

    public function fnfProcess() {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $employeeId = (int)($input['employee_id'] ?? 0);
            $params = [
                'last_working_day' => $input['last_working_day'] ?? date('Y-m-d'),
                'resignation_date' => $input['resignation_date'] ?? date('Y-m-d'),
                'notice_period_days' => (int)($input['notice_period_days'] ?? 30),
                'notice_served_days' => (int)($input['notice_served_days'] ?? 0),
                'exit_type' => $input['exit_type'] ?? 'resignation',
            ];

            $service = new \App\Services\FullAndFinalSettlementService();
            $result = $service->processSettlement($employeeId, $params);
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('fnfProcess error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to process settlement']);
        }
    }

    // ============================================================
    // SHIFT ROSTER & OVERTIME
    // ============================================================

    public function shiftTypes() {
        $this->setCorsHeaders();
        try {
            $service = new \App\Services\ShiftRosterService();
            $shiftTypes = $service->getShiftTypes();
            echo json_encode(['success' => true, 'data' => $shiftTypes]);
        } catch (\Throwable $e) {
            error_log('shiftTypes error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch shift types']);
        }
    }

    public function getRoster() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $startDate = $_GET['start_date'] ?? date('Y-m-d');
            $endDate = $_GET['end_date'] ?? date('Y-m-d', strtotime('+7 days'));
            $employeeId = (int)($_GET['employee_id'] ?? 0);

            $service = new \App\Services\ShiftRosterService();
            $roster = $service->getRoster($startDate, $endDate, $employeeId);
            echo json_encode(['success' => true, 'data' => $roster]);
        } catch (\Throwable $e) {
            error_log('getRoster error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch roster']);
        }
    }

    public function assignShift() {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $service = new \App\Services\ShiftRosterService();
            $result = $service->assignShift($input);
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('assignShift error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to assign shift']);
        }
    }

    public function overtimeRequests() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $status = $_GET['status'] ?? 'pending';
            $service = new \App\Services\ShiftRosterService();
            if ($status === 'pending') {
                $requests = $service->getPendingOvertime();
            } else {
                // Service works on employees.id, not users.id — resolve first
                $emp = $this->db->fetch("SELECT id FROM employee_profiles WHERE user_id=? LIMIT 1", [$userId]);
                $requests = $emp ? $service->getEmployeeOvertime((int)$emp['id']) : [];
            }
            echo json_encode(['success' => true, 'data' => $requests]);
        } catch (\Throwable $e) {
            error_log('overtimeRequests error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch OT requests']);
        }
    }

    public function requestOvertime() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Auth required']); return; }

            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $emp = $this->db->fetch("SELECT id FROM employee_profiles WHERE user_id=? LIMIT 1", [$userId]);
            if (!$emp) { http_response_code(404); echo json_encode(['success'=>false,'error'=>'Employee record not found']); return; }

            $service = new \App\Services\ShiftRosterService();
            $result = $service->requestOvertime((int)$emp['id'], [
                'overtime_date' => $input['overtime_date'] ?? date('Y-m-d'),
                'hours' => (float)($input['hours'] ?? 0),
                'reason' => trim($input['reason'] ?? ''),
            ]);
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('requestOvertime error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to request OT']);
        }
    }

    public function processOvertime($id) {
        $this->setCorsHeaders();
        try {
            $approverId = (int)($GLOBALS['api_user_id'] ?? 0);
            // Approval is an HR/admin action: employee_profiles must not self-approve via API.
            $approver = $this->db->fetch("SELECT role FROM users WHERE id=? LIMIT 1", [$approverId]);
            if (!$approver || !in_array($approver['role'] ?? '', ['admin', 'super_admin', 'manager'], true)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Only admin/manager can approve overtime']);
                return;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $action = $input['action'] ?? '';
            $remarks = $input['remarks'] ?? '';

            $service = new \App\Services\ShiftRosterService();
            $result = $service->processOvertime((int)$id, $action, $approverId, $remarks);
            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('processOvertime error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to process OT']);
        }
    }

    public function overtimeReports() {
        $this->setCorsHeaders();
        try {
            $startDate = $_GET['start_date'] ?? date('Y-m-01');
            $endDate = $_GET['end_date'] ?? date('Y-m-t');

            $service = new \App\Services\ShiftRosterService();
            $summary = $service->getOvertimeSummaryReport($startDate, $endDate);
            echo json_encode(['success' => true, 'data' => $summary]);
        } catch (\Throwable $e) {
            error_log('overtimeReports error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch OT report']);
        }
    }

    public function shiftCoverage() {
        $this->setCorsHeaders();
        try {
            $startDate = $_GET['start_date'] ?? date('Y-m-01');
            $endDate = $_GET['end_date'] ?? date('Y-m-t');

            $service = new \App\Services\ShiftRosterService();
            $coverage = $service->getShiftCoverageReport($startDate, $endDate);
            echo json_encode(['success' => true, 'data' => $coverage]);
        } catch (\Throwable $e) {
            error_log('shiftCoverage error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch coverage']);
        }
    }

    // ── CUSTOMER INVESTMENTS ──────────────────────────────────────
    public function investmentPlans() {
        $this->setCorsHeaders();
        try {
            // Public endpoint: the plans are marketing material. Only the
            // invest/cancel actions below require a token.
            $service = new \App\Services\InvestmentService();
            $plans = $service->listPlans();
            echo json_encode(['success' => true, 'data' => $plans]);
        } catch (\Throwable $e) {
            error_log('investmentPlans error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch plans']);
        }
    }

    public function userInvestments() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }
            $service = new \App\Services\InvestmentService();
            $investments = $service->getUserInvestments($userId);
            $stats = $service->getStats($userId);
            echo json_encode(['success' => true, 'data' => ['investments' => $investments, 'stats' => $stats]]);
        } catch (\Throwable $e) {
            error_log('userInvestments error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch investments']);
        }
    }

    /**
     * GET /api/v2/mobile/user/ai-suggestions
     * AI property recommendations shaped for mobile suggestions page:
     * each item = {type, title, description, priority, action_text, action_url, image, created_at}
     */
    public function userAiSuggestions() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $recService = new \App\Services\PropertyRecommendationService();
            $result = $recService->getRecommendations([
                'user_id' => $userId,
                'limit' => 10,
                'exclude_booked' => true,
            ]);

            $recs = [];
            if (!empty($result['recommendations']) && is_array($result['recommendations'])) {
                foreach ($result['recommendations'] as $r) {
                    $name = (string)($r['name'] ?? $r['plot_number'] ?? 'Plot');
                    $colony = (string)($r['colony_name'] ?? $r['city'] ?? '');
                    $price = $r['total_price'] ?? $r['price'] ?? null;
                    $plotId = (int)($r['id'] ?? 0);
                    $recs[] = [
                        'type' => 'property',
                        'title' => $name . ' — ' . $colony,
                        'description' => $r['reason'] ?? 'Recommended based on your preferences',
                        'priority' => (($r['confidence'] ?? 0) >= 0.7) ? 'high' : 'medium',
                        'action_text' => 'View Property',
                        'action_url' => $plotId > 0 ? '/properties/' . $plotId : '/properties',
                        'image' => $r['image_url'] ?? $r['image_path'] ?? null,
                        'price' => $price,
                        'match_score' => $r['confidence'] ?? null,
                    ];
                }
            }

            echo json_encode(['success' => true, 'data' => $recs]);
        } catch (\Throwable $e) {
            error_log('userAiSuggestions error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Failed to fetch suggestions']);
        }
    }

    public function investmentCreate() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }
            $in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $planId = (int)($in['plan_id'] ?? 0);
            $amount = (float)($in['amount'] ?? 0);
            if (!$planId || $amount <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'plan_id and amount are required']);
                return;
            }
            $service = new \App\Services\InvestmentService();
            $result = $service->invest($userId, $planId, [
                'amount' => $amount,
                'payment_mode' => $in['payment_mode'] ?? 'wallet',
                'referrer_user_id' => (int)($in['referrer_user_id'] ?? 0),
            ]);
            if (empty($result['success'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => $result['error'] ?? 'Investment failed']);
                return;
            }
            echo json_encode(['success' => true, 'data' => $result]);
        } catch (\Throwable $e) {
            error_log('investmentCreate error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Investment failed']);
        }
    }

    // ============================================================
    // MARKETPLACE MOBILE API
    // ============================================================

    /**
     * Get user's saved properties
     */
    public function getSavedProperties() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $listingType = $_GET['type'] ?? '';
            $marketplace = new \App\Services\MarketplaceService();
            $properties = $marketplace->getSavedProperties($userId, $listingType);

            echo json_encode(['success' => true, 'data' => $properties]);
        } catch (\Throwable $e) {
            error_log('getSavedProperties error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch saved properties']);
        }
    }

    /**
     * Save/unsave property to shortlist
     */
    public function saveProperty() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $propertyId = (int)($data['property_id'] ?? 0);
            $listingType = $data['listing_type'] ?? 'user';
            $notes = $data['notes'] ?? null;

            if ($propertyId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid property']);
                return;
            }

            $marketplace = new \App\Services\MarketplaceService();
            $result = $marketplace->toggleSaveProperty($userId, $propertyId, $listingType, $notes);

            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('saveProperty error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to save property']);
        }
    }

    /**
     * Remove saved property
     */
    public function removeSavedProperty($id) {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $savedId = (int)$id;
            if ($savedId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid saved property ID']);
                return;
            }

            $tid = $this->tenantId();
            $tenantWhere = $tid > 1 ? " AND tenant_id = ?" : "";
            $tenantParams = $tid > 1 ? [$tid] : [];

            $stmt = $this->db->prepare("DELETE FROM user_saved_properties WHERE id = ? AND user_id = ?{$tenantWhere}");
            $stmt->execute(array_merge([$savedId, $userId], $tenantParams));

            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Property removed from saved list']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Saved property not found']);
            }
        } catch (\Throwable $e) {
            error_log('removeSavedProperty error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to remove saved property']);
        }
    }

    /**
     * Get user's followups
     */
    public function getFollowups() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $marketplace = new \App\Services\MarketplaceService();
            $todayFollowups = $marketplace->getTodayFollowups($userId);
            $overdueFollowups = $marketplace->getOverdueFollowups($userId);

            echo json_encode([
                'success' => true,
                'data' => [
                    'today' => $todayFollowups,
                    'overdue' => $overdueFollowups,
                ]
            ]);
        } catch (\Throwable $e) {
            error_log('getFollowups error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch followups']);
        }
    }

    /**
     * Complete a followup
     */
    public function completeFollowup($id) {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $followupId = (int)$id;
            if ($followupId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid followup ID']);
                return;
            }

            $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $outcome = $data['outcome'] ?? '';
            $notes = $data['notes'] ?? '';

            if (empty($outcome)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Outcome is required']);
                return;
            }

            $marketplace = new \App\Services\MarketplaceService();
            $result = $marketplace->completeFollowup($followupId, $outcome, $notes, $userId);

            echo json_encode($result);
        } catch (\Throwable $e) {
            error_log('completeFollowup error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to complete followup']);
        }
    }

    /**
     * Get user transactions
     */
    public function getTransactions() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $role = $_GET['role'] ?? 'all';
            $resellTxnService = new \App\Services\ResellTransactionService();
            $transactions = $resellTxnService->getUserTransactions($userId, $role);

            echo json_encode(['success' => true, 'data' => $transactions]);
        } catch (\Throwable $e) {
            error_log('getTransactions error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to fetch transactions']);
        }
    }

    /**
     * Initiate boost payment
     */
    public function initiateBoostPayment() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $propertyId = (int)($data['property_id'] ?? 0);
            $boostType = $data['boost_type'] ?? 'featured';
            $duration = (int)($data['duration'] ?? 7);

            if ($propertyId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid property']);
                return;
            }

            $tid = $this->tenantId();
            $tenantWhere = $tid > 1 ? " AND tenant_id = ?" : "";
            $tenantParams = $tid > 1 ? [$tid] : [];

            // Verify property ownership
            $stmt = $this->db->prepare("SELECT id, user_id FROM user_properties WHERE id = ? AND user_id = ?{$tenantWhere}");
            $stmt->execute(array_merge([$data['property_id'], $userId], $tenantParams));
            $property = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$property) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Property not found or not owned by you']);
                return;
            }

            $boostAmount = match($boostType) {
                'featured' => 499,
                'urgent' => 299,
                'premium' => 999,
                default => 499,
            };

            $service = new \App\Services\Gateway\RazorpayService();
            if (!$service->isConfigured()) {
                echo json_encode(['success' => false, 'error' => 'Payment gateway abhi configured nahi hai. Kuch der baad try karein ya team se sampark karein: +91 92771 21112.']);
                return;
            }
            $resp = $service->createOrder($boostAmount, 'INR', 'BOOST_' . $propertyId . '_' . time(), [
                'property_id' => $propertyId,
                'user_id' => $userId,
                'boost_type' => $boostType,
                'duration' => $duration,
                'description' => "Property boost: {$boostType} for {$duration} days",
            ]);

            if (!$resp['success']) {
                echo json_encode(['success' => false, 'error' => $resp['error'] ?? 'Failed to create payment order']);
                return;
            }

            echo json_encode([
                'success' => true,
                'order_id' => $resp['data']['id'],
                'amount_paise' => $resp['data']['amount'],
                'amount' => $boostAmount,
                'currency' => $resp['data']['currency'] ?? 'INR',
                'key_id' => $service->getKeyId(),
                'property_id' => $propertyId,
                'boost_type' => $boostType,
                'duration' => $duration,
            ]);

        } catch (\Throwable $e) {
            error_log("initiateBoostPayment error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to initiate payment']);
        }
    }

    /**
     * Verify boost payment
     */
    public function verifyBoostPayment() {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                return;
            }

            $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $orderId = $data['razorpay_order_id'] ?? '';
            $paymentId = $data['razorpay_payment_id'] ?? '';
            $signature = $data['razorpay_signature'] ?? '';

            if (!$orderId || !$paymentId || !$signature) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Missing payment parameters']);
                return;
            }

            $service = new \App\Services\Gateway\RazorpayService();

            if (!$service->verifyPaymentSignature($orderId, $paymentId, $signature)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid payment signature']);
                return;
            }

            $tid = $this->tenantId();
            $tenantWhere = $tid > 1 ? " AND tenant_id = ?" : "";
            $tenantParams = $tid > 1 ? [$tid] : [];

            // Fetch order details from Razorpay to get notes
            $orderResp = $service->fetchOrder($orderId);
            if (!$orderResp['success'] || !isset($orderResp['data']['notes'])) {
                echo json_encode(['success' => false, 'error' => 'Failed to fetch order details']);
                return;
            }

            $notes = $orderResp['data']['notes'] ?? [];
            $propertyId = (int)($notes['property_id'] ?? 0);
            $boostType = $notes['boost_type'] ?? 'featured';
            $duration = (int)($notes['duration'] ?? 7);

            if ($propertyId <= 0) {
                echo json_encode(['success' => false, 'error' => 'Invalid property in payment order']);
                return;
            }

            // Apply boost via shared service (deduplicated logic)
            $marketplace = new \App\Services\MarketplaceService();
            $result = $marketplace->applyBoostAfterPayment($propertyId, $userId, $boostType, $duration, $paymentId, $orderId);

            if ($result['success']) {
                echo json_encode(['success' => true, 'message' => 'Property boosted successfully!', 'payment_id' => $paymentId]);
                return;
            }

            echo json_encode(['success' => false, 'error' => $result['message'] ?? 'Failed to apply boost']);

        } catch (\Throwable $e) {
            error_log("verifyBoostPayment error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Payment verification failed']);
        }
    }

    // ============================================================
    // EMPLOYEE SELF-SERVICE: Encashment
    // ============================================================
    public function getEncashment() {
        $this->setCorsHeaders();
        $this->requireAuth();
        $userId = $this->getCurrentUserId();
        $empId = $this->getEmployeeId($userId);
        if ($empId <= 0) {
            // The caller is not an employee (customer/agent token).
            $this->jsonResponse(['success' => true, 'data' => []]);
            return;
        }
        if (!$empId) {
            echo json_encode(['success' => false, 'error' => 'Employee not found']);
            return;
        }
        try {
            $service = new \App\Services\LeaveEncashmentService();
            $policy = $service->getEncashmentPolicy($empId);
            echo json_encode(['success' => true, 'data' => $policy]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Encashment Policy');
        }
    }

    public function applyEncashment() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Invalid request', 400);
            return;
        }
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $leaveTypeId = (int)($input['leave_type_id'] ?? 0);
            $days = (int)($input['days'] ?? 0);
            if (!$leaveTypeId || $days <= 0) {
                $this->jsonError('Leave type and days required', 400);
                return;
            }
            $service = new \App\Services\LeaveEncashmentService();
            $result = $service->requestEncashment($empId, [
                'leave_type_id' => $leaveTypeId,
                'days_to_encash' => $days,
            ]);
            $this->jsonResponse($result);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Apply Encashment');
        }
    }

    // ============================================================
    // MISSING ACTIONS (routes existed, methods did not)
    // ============================================================

    /**
     * Customer inquiries list.
     * GET /api/v2/mobile/user/inquiries
     */
    public function getUserInquiries()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }

            $status = trim((string)($_GET['status'] ?? ''));
            $params = [$userId];
            $sql = "SELECT id, name, email, phone, message, type, status, priority,
                           is_read, followup_count, last_followup_at, created_at, updated_at
                    FROM inquiries
                    WHERE tenant_id = ? AND (user_id = ? OR email = ? OR posted_by = ?)";
            // The customer's own inquiries: by user_id, or by the email they used.
            $sql = "SELECT id, name, email, phone, message, type, status, priority,
                           is_read, followup_count, last_followup_at, created_at, updated_at
                    FROM inquiries
                    WHERE tenant_id = ? AND (user_id = ? OR posted_by = ?)";
            $params = [$this->tenantId(), $userId, $userId];

            if ($status !== '' && $status !== 'all') {
                $sql .= " AND status = ?";
                $params[] = $status;
            }
            $sql .= " ORDER BY created_at DESC LIMIT 100";

            $rows = $this->db->fetchAll($sql, $params) ?: [];

            $this->jsonResponse(['success' => true, 'data' => $rows]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get User Inquiries');
        }
    }

    /** POST /user/inquiries/read-all — mark my contact inquiries read (mirrors web markAllInquiriesRead). */
    public function markAllInquiriesRead()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $tid = (int)$this->tenantId();
            if ($tid < 1) {
                $tid = 1;
            }
            $stmt = $this->db->prepare(
                "UPDATE inquiries SET is_read = 1
                 WHERE tenant_id = ? AND (user_id = ? OR posted_by = ?) AND is_read = 0"
            );
            $stmt->execute([$tid, $userId, $userId]);
            echo json_encode(['success' => true, 'marked' => $stmt->rowCount(), 'message' => 'Inquiries marked as read']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Mark Inquiries Read');
        }
    }

    /**
     * Resolve a property-inquiry thread + my role in it.
     * Returns [inquiry, isOwner, isInquirer, propKey] or nulls.
     */
    private function resolveInquiryThread(int $inquiryId, int $uid): ?array
    {
        $stmt = $this->db->prepare("
            SELECT pi.*, 
                   COALESCE(
                     NULLIF(CASE WHEN up.metadata LIKE '{%' THEN JSON_UNQUOTE(JSON_EXTRACT(up.metadata, '$.title')) END, ''),
                     CASE WHEN up.posted_by_type = 'owner' THEN NULLIF(up.name, '') END,
                     NULLIF(TRIM(CONCAT(
                       CASE WHEN IFNULL(up.property_type,'') <> '' THEN CONCAT(UCASE(LEFT(REPLACE(up.property_type,'_',' '),1)), SUBSTRING(REPLACE(up.property_type,'_',' '),2)) ELSE '' END,
                       CASE WHEN IFNULL(up.location,'') <> '' THEN CONCAT(' in ', up.location) ELSE '' END
                     )), '')
                   ) AS listing_title, up.user_id AS owner_id, u.name AS owner_name,
                   p.title AS property_title
            FROM property_inquiries pi
            LEFT JOIN user_properties up ON up.id = pi.listing_id AND pi.listing_type = 'user'
            LEFT JOIN users u ON u.id = up.user_id
            LEFT JOIN properties p ON p.id = pi.property_id
            WHERE pi.id = ?
            LIMIT 1
        ");
        $stmt->execute([$inquiryId]);
        $inquiry = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$inquiry) {
            return null;
        }
        $isOwner = ((int)($inquiry['owner_id'] ?? 0)) === $uid;
        $isInquirer = ((int)($inquiry['user_id'] ?? 0)) === $uid;
        if (!$isOwner && !$isInquirer) {
            return null;
        }
        $inquiry['id'] = (int)$inquiry['id'];
        $inquiry['owner_id'] = $inquiry['owner_id'] !== null ? (int)$inquiry['owner_id'] : null;
        $inquiry['user_id'] = $inquiry['user_id'] !== null ? (int)$inquiry['user_id'] : null;
        return [
            'inquiry' => $inquiry,
            'is_owner' => $isOwner,
            'is_inquirer' => $isInquirer,
            'prop_key' => (int)($inquiry['property_id'] ?? $inquiry['listing_id'] ?? 0),
        ];
    }

    /** GET /user/inquiry-threads — buyer-seller threads I sent + received (mirrors web inquiryThreads). */
    public function getInquiryThreads()
    {
        $this->setCorsHeaders();
        try {
            $uid = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$uid) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $sentStmt = $this->db->prepare("
                SELECT pi.id, pi.property_id, pi.listing_id, pi.listing_type, pi.message, pi.status, pi.created_at,
                       COALESCE(
                         NULLIF(CASE WHEN up.metadata LIKE '{%' THEN JSON_UNQUOTE(JSON_EXTRACT(up.metadata, '$.title')) END, ''),
                         CASE WHEN up.posted_by_type = 'owner' THEN NULLIF(up.name, '') END,
                         NULLIF(TRIM(CONCAT(
                           CASE WHEN IFNULL(up.property_type,'') <> '' THEN CONCAT(UCASE(LEFT(REPLACE(up.property_type,'_',' '),1)), SUBSTRING(REPLACE(up.property_type,'_',' '),2)) ELSE '' END,
                           CASE WHEN IFNULL(up.location,'') <> '' THEN CONCAT(' in ', up.location) ELSE '' END
                         )), '')
                       ) AS listing_title, up.user_id AS owner_id, u.name AS other_name,
                       p.title AS property_title,
                       (SELECT COUNT(*) FROM property_messages pm
                         WHERE pm.receiver_id = ? AND pm.property_id = COALESCE(pi.property_id, pi.listing_id)) AS unread_count,
                       (SELECT pm.message FROM property_messages pm
                         WHERE pm.property_id = COALESCE(pi.property_id, pi.listing_id)
                           AND (pm.sender_id = ? OR pm.receiver_id = ?)
                         ORDER BY pm.created_at DESC LIMIT 1) AS last_message
                FROM property_inquiries pi
                LEFT JOIN user_properties up ON up.id = pi.listing_id AND pi.listing_type = 'user'
                LEFT JOIN users u ON u.id = up.user_id
                LEFT JOIN properties p ON p.id = pi.property_id
                WHERE pi.user_id = ?
                ORDER BY pi.created_at DESC LIMIT 50
            ");
            $sentStmt->execute([$uid, $uid, $uid, $uid]);
            $sent = $sentStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $recvStmt = $this->db->prepare("
                SELECT pi.id, pi.property_id, pi.listing_id, pi.listing_type, pi.message, pi.status, pi.created_at,
                       COALESCE(
                         NULLIF(CASE WHEN up.metadata LIKE '{%' THEN JSON_UNQUOTE(JSON_EXTRACT(up.metadata, '$.title')) END, ''),
                         CASE WHEN up.posted_by_type = 'owner' THEN NULLIF(up.name, '') END,
                         NULLIF(TRIM(CONCAT(
                           CASE WHEN IFNULL(up.property_type,'') <> '' THEN CONCAT(UCASE(LEFT(REPLACE(up.property_type,'_',' '),1)), SUBSTRING(REPLACE(up.property_type,'_',' '),2)) ELSE '' END,
                           CASE WHEN IFNULL(up.location,'') <> '' THEN CONCAT(' in ', up.location) ELSE '' END
                         )), '')
                       ) AS listing_title, up.user_id AS owner_id, u.name AS other_name,
                       pi.name AS inquirer_name,
                       (SELECT COUNT(*) FROM property_messages pm
                         WHERE pm.receiver_id = ? AND pm.property_id = pi.listing_id) AS unread_count,
                       (SELECT pm.message FROM property_messages pm
                         WHERE pm.property_id = pi.listing_id
                           AND (pm.sender_id = ? OR pm.receiver_id = ?)
                         ORDER BY pm.created_at DESC LIMIT 1) AS last_message
                FROM property_inquiries pi
                LEFT JOIN user_properties up ON up.id = pi.listing_id AND pi.listing_type = 'user'
                LEFT JOIN users u ON u.id = pi.user_id
                WHERE pi.listing_type = 'user'
                  AND pi.listing_id IN (SELECT id FROM user_properties WHERE user_id = ?)
                ORDER BY pi.created_at DESC LIMIT 50
            ");
            $recvStmt->execute([$uid, $uid, $uid, $uid]);
            $received = $recvStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $normalize = static function (array $row, string $direction): array {
                $row['id'] = (int)$row['id'];
                $row['direction'] = $direction;
                $row['unread_count'] = (int)($row['unread_count'] ?? 0);
                $row['title'] = $row['listing_title'] ?? $row['property_title'] ?? 'Property enquiry';
                if (empty($row['last_message'])) {
                    $row['last_message'] = $row['message'] ?? null;
                }
                return $row;
            };
            $threads = [];
            foreach ($sent as $r) {
                $threads[] = $normalize($r, 'sent');
            }
            foreach ($received as $r) {
                $threads[] = $normalize($r, 'received');
            }
            usort($threads, static fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));

            echo json_encode(['success' => true, 'data' => $threads]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Inquiry Threads');
        }
    }

    /** GET /user/inquiry-threads/{id} — one thread + messages (read-only; POST /read marks inbound read). */
    public function getInquiryThreadDetail($id)
    {
        $this->setCorsHeaders();
        try {
            $uid = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$uid) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $resolved = $this->resolveInquiryThread((int)$id, $uid);
            if (!$resolved) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Thread not found']);
                return;
            }
            $inquiry = $resolved['inquiry'];
            $mStmt = $this->db->prepare("
                SELECT pm.id, pm.property_id, pm.sender_id, pm.receiver_id, pm.message, pm.is_read, pm.created_at,
                       u.name AS sender_name
                FROM property_messages pm
                LEFT JOIN users u ON u.id = pm.sender_id
                WHERE pm.property_id = ? AND (pm.sender_id = ? OR pm.receiver_id = ?)
                ORDER BY pm.created_at ASC LIMIT 100
            ");
            $mStmt->execute([$resolved['prop_key'], $uid, $uid]);
            $messages = $mStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($messages as &$m) {
                $m['id'] = (int)$m['id'];
                $m['sender_id'] = (int)$m['sender_id'];
                $m['receiver_id'] = (int)$m['receiver_id'];
                $m['is_read'] = (bool)$m['is_read'];
                $m['is_mine'] = ((int)$m['sender_id'] === $uid);
            }
            unset($m);

            $otherId = $resolved['is_owner'] ? ($inquiry['user_id'] ?? 0) : ($inquiry['owner_id'] ?? 0);
            echo json_encode([
                'success' => true,
                'data' => [
                    'inquiry' => $inquiry,
                    'messages' => $messages,
                    'other_id' => $otherId > 0 ? (int)$otherId : null,
                    'is_owner' => $resolved['is_owner'],
                    'is_inquirer' => $resolved['is_inquirer'],
                ],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Inquiry Thread Detail');
        }
    }

    /** POST /user/inquiry-threads/{id}/read — mark inbound messages of this thread read. */
    public function markInquiryThreadRead($id)
    {
        $this->setCorsHeaders();
        try {
            $uid = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$uid) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $resolved = $this->resolveInquiryThread((int)$id, $uid);
            if (!$resolved) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Thread not found']);
                return;
            }
            $stmt = $this->db->prepare(
                "UPDATE property_messages SET is_read = 1
                 WHERE receiver_id = ? AND property_id = ? AND (is_read IS NULL OR is_read = 0)"
            );
            $stmt->execute([$uid, $resolved['prop_key']]);
            echo json_encode(['success' => true, 'marked' => $stmt->rowCount()]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Inquiry Thread Read');
        }
    }

    /**
     * GET /user/contacts — my mini-CRM contacts + stage counts
     * (mirrors web Front\UserContactsController::myContacts).
     */
    public function getUserContacts()
    {
        $this->setCorsHeaders();
        try {
            $uid = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$uid) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $tid = (int)$this->tenantId();
            if ($tid < 1) {
                $tid = 1;
            }
            $stmt = $this->db->prepare(
                "SELECT id, name, phone, email, property_ref, stage, notes, next_followup_date, created_at, updated_at
                 FROM user_contacts
                 WHERE user_id = ? AND tenant_id = ?
                 ORDER BY updated_at DESC, id DESC
                 LIMIT 200"
            );
            $stmt->execute([$uid, $tid]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $counts = ['new' => 0, 'contacted' => 0, 'closed' => 0];
            foreach ($rows as &$row) {
                $row['id'] = (int)$row['id'];
                if (isset($counts[$row['stage']])) {
                    $counts[$row['stage']]++;
                }
            }
            unset($row);
            echo json_encode([
                'success' => true,
                'data' => $rows,
                'counts' => $counts,
                'total' => count($rows),
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'User Contacts');
        }
    }

    /**
     * POST /user/contacts — add a contact (re-adding the same phone for
     * the same owner updates the row, like web storeContact).
     */
    public function createUserContact()
    {
        $this->setCorsHeaders();
        try {
            $uid = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$uid) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $name = trim((string)($input['name'] ?? ''));
            $rawPhone = preg_replace('/\D+/', '', (string)($input['phone'] ?? ''));
            $phone = is_string($rawPhone) ? $rawPhone : '';
            if (strlen($phone) === 12 && str_starts_with($phone, '91')) {
                $phone = substr($phone, -10);
            } elseif (strlen($phone) === 11 && $phone[0] === '0') {
                $phone = substr($phone, -10);
            }
            $email = trim((string)($input['email'] ?? ''));
            if ($name === '' || !preg_match('/^[6-9]\d{9}$/', $phone)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Name and a valid 10-digit mobile are required']);
                return;
            }
            $tid = (int)$this->tenantId();
            if ($tid < 1) {
                $tid = 1;
            }
            $propertyRef = trim((string)($input['property_ref'] ?? ''));
            $notes = trim((string)($input['notes'] ?? ''));

            $ex = $this->db->prepare(
                "SELECT id FROM user_contacts WHERE user_id = ? AND phone = ? AND tenant_id = ? LIMIT 1"
            );
            $ex->execute([$uid, $phone, $tid]);
            $existing = $ex->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $upd = $this->db->prepare(
                    "UPDATE user_contacts
                     SET name = ?, email = COALESCE(?, email), property_ref = COALESCE(?, property_ref),
                         notes = ?, updated_at = NOW()
                     WHERE id = ? AND user_id = ? AND tenant_id = ?"
                );
                $upd->execute([
                    mb_substr($name, 0, 150),
                    $email !== '' ? mb_substr($email, 0, 150) : null,
                    $propertyRef !== '' ? mb_substr($propertyRef, 0, 150) : null,
                    $notes !== '' ? $notes : null,
                    (int)$existing['id'],
                    $uid,
                    $tid,
                ]);
                echo json_encode(['success' => true, 'message' => 'Contact updated', 'data' => ['id' => (int)$existing['id'], 'updated' => true]]);
                return;
            }

            $ins = $this->db->prepare(
                "INSERT INTO user_contacts (tenant_id, user_id, name, phone, email, property_ref, stage, notes, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, 'new', ?, NOW(), NOW())"
            );
            $ins->execute([
                $tid,
                $uid,
                mb_substr($name, 0, 150),
                $phone,
                $email !== '' ? mb_substr($email, 0, 150) : null,
                $propertyRef !== '' ? mb_substr($propertyRef, 0, 150) : null,
                $notes !== '' ? $notes : null,
            ]);
            echo json_encode([
                'success' => true,
                'message' => 'Contact added',
                'data' => ['id' => (int)$this->db->lastInsertId(), 'updated' => false],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Create User Contact');
        }
    }

    /** PUT /user/contacts/{id}/stage — move pipeline stage (owner-scoped, web parity). */
    public function updateUserContactStage($id)
    {
        $this->setCorsHeaders();
        try {
            $uid = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$uid) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $stage = (string)($input['stage'] ?? '');
            if (!in_array($stage, ['new', 'contacted', 'closed'], true)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid stage']);
                return;
            }
            $tid = (int)$this->tenantId();
            if ($tid < 1) {
                $tid = 1;
            }
            $stmt = $this->db->prepare(
                "UPDATE user_contacts SET stage = ?, updated_at = NOW()
                 WHERE id = ? AND user_id = ? AND tenant_id = ?"
            );
            $stmt->execute([$stage, (int)$id, $uid, $tid]);
            if ($stmt->rowCount() === 0) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Contact not found']);
                return;
            }
            echo json_encode(['success' => true, 'message' => 'Contact moved to ' . $stage, 'data' => ['id' => (int)$id, 'stage' => $stage]]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Update Contact Stage');
        }
    }

    /** POST /user/inquiry-threads/{id}/reply — reply inside a thread (mirrors web inquiryThreadReply). */
    public function replyInquiryThread($id)
    {
        $this->setCorsHeaders();
        try {
            $uid = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$uid) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $message = trim((string)($input['message'] ?? ''));
            if ($message === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Message cannot be empty']);
                return;
            }
            $resolved = $this->resolveInquiryThread((int)$id, $uid);
            if (!$resolved) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Thread not found']);
                return;
            }
            $inquiry = $resolved['inquiry'];
            $otherId = $resolved['is_owner'] ? (int)($inquiry['user_id'] ?? 0) : (int)($inquiry['owner_id'] ?? 0);
            if ($otherId <= 0) {
                // Company-listing threads have no user counterpart in-app
                // (web parity): the desk reaches the inquirer by phone.
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'The other party has no account yet — they will be notified by SMS/WhatsApp.']);
                return;
            }
            $tid = (int)$this->tenantId();
            if ($tid < 1) {
                $tid = 1;
            }
            $stmt = $this->db->prepare(
                "INSERT INTO property_messages (property_id, sender_id, receiver_id, message, tenant_id)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$resolved['prop_key'], $uid, $otherId, mb_substr($message, 0, 2000), $tid]);
            $messageId = (int)$this->db->lastInsertId();

            // Best-effort in-app notification row for the other party
            // (no external send; mirrors the push web attempts, minus FCM).
            try {
                $nStmt = $this->db->prepare(
                    "INSERT INTO notifications (tenant_id, user_id, type, title, message, sender_id, recipient_type, priority, related_id, related_type, created_at)
                     VALUES (?, ?, 'property_message', 'New message', ?, ?, 'user', 'normal', ?, 'property_inquiry', NOW())"
                );
                $nStmt->execute([$tid, $otherId, mb_substr($message, 0, 200), $uid, $resolved['prop_key']]);
            } catch (\Throwable $e) {
                error_log('replyInquiryThread notification failed: ' . $e->getMessage());
            }

            echo json_encode([
                'success' => true,
                'message' => 'Message sent',
                'data' => [
                    'id' => $messageId,
                    'sender_id' => $uid,
                    'receiver_id' => $otherId,
                    'message' => mb_substr($message, 0, 2000),
                    'is_mine' => true,
                ],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Inquiry Thread Reply');
        }
    }

    /**
     * My NACH mandates for one of my bookings (account shown masked).
     * GET /user/bookings/{id}/nach
     *
     * Note on status: nach_mandates.status enum is
     * (active, paused, cancelled, completed) — there is no 'pending'.
     * Rows created here are stored 'paused' with next_debit_date NULL
     * (registered, awaiting bank confirmation — never debit-ready from
     * the app). Upstream BookingLifecycleService::registerNachMandate
     * writes status 'submitted' (not in enum) and the web caller passes
     * 2 args to a 3-arg signature, so web registration currently fails;
     * flagged in devlog, schema/service fix belongs to that lane.
     */
    public function getNachMandates($bookingId)
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $stmt = $this->db->prepare(
                "SELECT id, booking_id, mandate_type, bank_name, bank_account_number, ifsc_code,
                        account_holder_name, mandate_amount, frequency, start_date, end_date,
                        next_debit_date, status, created_at
                 FROM nach_mandates
                 WHERE booking_id = ? AND customer_id = ?
                 ORDER BY id DESC"
            );
            $stmt->execute([(int)$bookingId, $userId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as &$row) {
                $acct = (string)($row['bank_account_number'] ?? '');
                $row['bank_account_number_masked'] = $acct !== '' ? ('••••' . substr($acct, -4)) : '';
                unset($row['bank_account_number']);
                $row['id'] = (int)$row['id'];
                $row['booking_id'] = (int)$row['booking_id'];
                $row['mandate_amount'] = (float)$row['mandate_amount'];
            }
            unset($row);
            echo json_encode(['success' => true, 'data' => $rows]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'NACH Mandates');
        }
    }

    /**
     * My bookings eligible for NACH registration (plot_bookings system —
     * the same table web NACH + agreements use).
     * GET /user/nach/eligible-bookings
     */
    public function getNachEligibleBookings()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $tid = (int)$this->tenantId();
            if ($tid < 1) {
                $tid = 1;
            }
            $stmt = $this->db->prepare(
                "SELECT pb.id, pb.booking_number, pb.status, pb.booking_amount,
                        p.plot_number, c.name AS colony_name
                 FROM plot_bookings pb
                 LEFT JOIN plots p ON p.id = pb.plot_id
                 LEFT JOIN colonies c ON c.id = p.colony_id
                 WHERE pb.customer_id = ? AND pb.tenant_id = ? AND pb.deleted_at IS NULL
                   AND pb.status NOT IN ('cancelled')
                 ORDER BY pb.id DESC
                 LIMIT 100"
            );
            $stmt->execute([$userId, $tid]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as &$row) {
                $row['id'] = (int)$row['id'];
                $row['booking_amount'] = (float)($row['booking_amount'] ?? 0);
            }
            unset($row);
            echo json_encode(['success' => true, 'data' => $rows]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'NACH Eligible Bookings');
        }
    }

    /**
     * All my NACH mandates across my bookings (account masked).
     * GET /user/nach
     */
    public function getAllNachMandates()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $tid = (int)$this->tenantId();
            if ($tid < 1) {
                $tid = 1;
            }
            $stmt = $this->db->prepare(
                "SELECT nm.id, nm.booking_id, nm.mandate_type, nm.bank_name, nm.bank_account_number,
                        nm.ifsc_code, nm.account_holder_name, nm.mandate_amount, nm.frequency,
                        nm.start_date, nm.end_date, nm.next_debit_date, nm.status, nm.created_at,
                        pb.booking_number, p.plot_number, c.name AS colony_name
                 FROM nach_mandates nm
                 LEFT JOIN plot_bookings pb ON pb.id = nm.booking_id
                 LEFT JOIN plots p ON p.id = pb.plot_id
                 LEFT JOIN colonies c ON c.id = p.colony_id
                 WHERE nm.customer_id = ? AND nm.tenant_id = ?
                 ORDER BY nm.id DESC"
            );
            $stmt->execute([$userId, $tid]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as &$row) {
                $acct = (string)($row['bank_account_number'] ?? '');
                $row['bank_account_number_masked'] = $acct !== '' ? ('••••' . substr($acct, -4)) : '';
                unset($row['bank_account_number']);
                $row['id'] = (int)$row['id'];
                $row['booking_id'] = (int)$row['booking_id'];
                $row['mandate_amount'] = (float)$row['mandate_amount'];
            }
            unset($row);
            echo json_encode(['success' => true, 'data' => $rows]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'My NACH Mandates');
        }
    }

    /**
     * Register a NACH/e-mandate for one of my bookings.
     * POST /user/bookings/{id}/nach/register
     * Identity from token; booking must be mine. Stored paused with no
     * debit date until the bank confirms (see getNachMandates note).
     */
    public function registerNachMandate($bookingId)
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
            $bankName = trim((string)($input['bank_name'] ?? ''));
            $accountNo = preg_replace('/\s+/', '', (string)($input['account_number'] ?? $input['bank_account_number'] ?? ''));
            $ifsc = strtoupper(trim((string)($input['ifsc_code'] ?? '')));
            $holder = trim((string)($input['account_holder_name'] ?? ''));
            $amount = (float)($input['mandate_amount'] ?? 0);
            $mandateType = (string)($input['mandate_type'] ?? 'emandate');
            if (!in_array($mandateType, ['emandate', 'nach', 'physical'], true)) {
                $mandateType = 'emandate';
            }

            if ($bankName === '' || $holder === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Bank name and account holder name are required']);
                return;
            }
            if (!is_string($accountNo) || !preg_match('/^\d{9,18}$/', $accountNo)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Enter a valid bank account number (9-18 digits)']);
                return;
            }
            if (!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Enter a valid IFSC code (e.g. HDFC0001234)']);
                return;
            }
            if ($amount <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Mandate amount must be greater than zero']);
                return;
            }

            $tid = (int)$this->tenantId();
            if ($tid < 1) {
                $tid = 1;
            }
            $bookingId = (int)$bookingId;
            $bStmt = $this->db->prepare(
                "SELECT id FROM plot_bookings
                 WHERE id = ? AND customer_id = ? AND tenant_id = ? AND deleted_at IS NULL LIMIT 1"
            );
            $bStmt->execute([$bookingId, $userId, $tid]);
            if (!$bStmt->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Booking not found']);
                return;
            }

            $exStmt = $this->db->prepare(
                "SELECT id FROM nach_mandates
                 WHERE booking_id = ? AND customer_id = ? AND status IN ('active', 'paused') LIMIT 1"
            );
            $exStmt->execute([$bookingId, $userId]);
            if ($exStmt->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => 'A NACH mandate is already registered for this booking']);
                return;
            }

            $ins = $this->db->prepare(
                "INSERT INTO nach_mandates
                   (booking_id, customer_id, mandate_type, bank_name, bank_account_number, ifsc_code,
                    account_holder_name, mandate_amount, frequency, start_date, end_date,
                    next_debit_date, status, tenant_id, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'monthly', ?, ?, NULL, 'paused', ?, NOW(), NOW())"
            );
            $ins->execute([
                $bookingId,
                $userId,
                $mandateType,
                $bankName,
                $accountNo,
                $ifsc,
                $holder,
                $amount,
                date('Y-m-d'),
                date('Y-m-d', strtotime('+5 years')),
                $tid,
            ]);
            $mandateId = (int)$this->db->lastInsertId();

            echo json_encode([
                'success' => true,
                'message' => 'Mandate registered. It will be activated after your bank confirms (usually 2-3 working days).',
                'data' => [
                    'mandate_id' => $mandateId,
                    'booking_id' => $bookingId,
                    'status' => 'paused',
                    'bank_name' => $bankName,
                    'account_last4' => substr($accountNo, -4),
                    'mandate_amount' => $amount,
                ],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Register NACH Mandate');
        }
    }

    /**
     * The customer's saved bank details (one primary account).
     * GET /api/v2/mobile/user/bank-details
     */
    public function getUserBankDetails()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }

            $stmt = $this->db->prepare(
                "SELECT id, account_holder_name, account_number, ifsc_code, bank_name,
                        branch_name AS branch, upi_id, is_primary, is_verified, created_at
                 FROM user_bank_accounts
                 WHERE user_id = ?
                 ORDER BY is_primary DESC, id DESC
                 LIMIT 1"
            );
            $stmt->execute([$userId]);
            $row = $stmt->fetch() ?: null;

            $this->jsonResponse(['success' => true, 'data' => $row]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get User Bank Details');
        }
    }

    /**
     * Save the customer's bank details (upsert on the primary slot).
     * POST /api/v2/mobile/user/bank-details
     */
    public function saveUserBankDetails()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }

            $holder   = trim((string)($input['account_holder_name'] ?? ''));
            $number   = trim((string)($input['account_number'] ?? ''));
            $ifsc     = strtoupper(trim((string)($input['ifsc_code'] ?? '')));
            $bank     = trim((string)($input['bank_name'] ?? ''));
            $branch   = trim((string)($input['branch'] ?? ''));
            $upiId    = trim((string)($input['upi_id'] ?? ''));

            if ($holder === '' || $number === '' || $ifsc === '') {
                $this->jsonError('Account holder, account number and IFSC are required');
                return;
            }
            if (!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc)) {
                $this->jsonError('Invalid IFSC code');
                return;
            }

            $tid = $this->tenantId();

            $stmt = $this->db->prepare(
                "SELECT id FROM user_bank_accounts WHERE user_id = ? ORDER BY is_primary DESC, id DESC LIMIT 1"
            );
            $stmt->execute([$userId]);
            $existing = $stmt->fetch() ?: null;

            if ($existing) {
                $upd = $this->db->prepare(
                    "UPDATE user_bank_accounts
                     SET account_holder_name = ?, account_number = ?, ifsc_code = ?,
                         bank_name = ?, branch_name = ?, upi_id = ?, updated_at = NOW()
                     WHERE id = ?"
                );
                $upd->execute([$holder, $number, $ifsc, $bank ?: null, $branch ?: null, $upiId ?: null, (int)$existing['id']]);
                $id = (int)$existing['id'];
            } else {
                $ins = $this->db->prepare(
                    "INSERT INTO user_bank_accounts
                        (tenant_id, user_id, account_type, account_holder_name, account_number,
                         bank_name, branch_name, ifsc_code, upi_id, is_primary, status, created_at, updated_at)
                     VALUES (?, ?, 'bank', ?, ?, ?, ?, ?, ?, 1, 'active', NOW(), NOW())"
                );
                $ins->execute([$tid, $userId, $holder, $number, $bank ?: null, $branch ?: null, $ifsc, $upiId ?: null]);
                $id = (int)$this->db->lastInsertId();
            }

            $this->jsonResponse([
                'success' => true,
                'message' => 'Bank details saved',
                'data'    => ['id' => $id],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Save User Bank Details');
        }
    }

    /**
     * Network summary for the customer (team size, ranks, business volume).
     * GET /api/v2/mobile/user/network-summary
     */
    public function getNetworkSummary()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }

            $service = new \App\Services\ReferralService();
            $stats   = $service->getNetworkStats($userId);
            $direct  = $service->getDirectReferrals($userId);

            // getNetworkStats() returns:
            //   total_team, direct_referrals, total_commission,
            //   rank => [current_label, business, next => [label, required], progress_percent]
            $rankInfo = is_array($stats['rank'] ?? null) ? $stats['rank'] : [];
            $nextInfo = is_array($rankInfo['next'] ?? null) ? $rankInfo['next'] : [];

            $activeMembers = 0;
            $volume = 0.0;
            foreach ($direct as $d) {
                if (in_array((string)($d['status'] ?? ''), ['active', 'approved'], true)) {
                    $activeMembers++;
                }
                $volume += (float)($d['lifetime_sales'] ?? $d['business'] ?? 0);
            }
            if ($volume <= 0.0) {
                $volume = (float)($rankInfo['business'] ?? $stats['profile']['lifetime_sales'] ?? 0);
            }

            $progressPct = (float)($rankInfo['progress_percent'] ?? 0);

            // Referral code lives on users.referral_code, falling back to
            // the MLM profile. Pure customers often have neither until
            // the referral program is activated for them — surfaced as
            // null so the app can show an honest empty state instead
            // of a fabricated code.
            $codeStmt = $this->db->prepare(
                "SELECT referral_code, role FROM users WHERE id = ? LIMIT 1"
            );
            $codeStmt->execute([$userId]);
            $meRow = $codeStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $referralCode = trim((string)($meRow['referral_code'] ?? ''));
            if ($referralCode === '') {
                try {
                    $mlmStmt = $this->db->prepare(
                        "SELECT referral_code FROM mlm_profiles WHERE user_id = ? LIMIT 1"
                    );
                    $mlmStmt->execute([$userId]);
                    $referralCode = trim((string)($mlmStmt->fetchColumn() ?: ''));
                } catch (\Throwable $e) {
                    $referralCode = '';
                }
            }

            $this->jsonResponse([
                'success' => true,
                'data'    => [
                    'total_team'           => (int)($stats['total_team'] ?? count($direct)),
                    'direct_referrals'     => (int)($stats['direct_referrals'] ?? count($direct)),
                    'active_members'       => $activeMembers,
                    'team_business_volume' => $volume,
                    'my_rank'              => (string)($rankInfo['current_label'] ?? $stats['profile']['current_level'] ?? 'Associate'),
                    'next_rank'            => (string)($nextInfo['label'] ?? ''),
                    'rank_progress'        => $progressPct > 1.0 ? round($progressPct / 100, 4) : $progressPct,
                    'referral_code'        => $referralCode !== '' ? $referralCode : null,
                    'role'                 => (string)($meRow['role'] ?? ''),
                ],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Network Summary');
        }
    }

    /**
     * The customer's direct referrals.
     * GET /api/v2/mobile/user/direct-referrals
     */
    public function getDirectReferrals()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }

            $service = new \App\Services\ReferralService();
            $rows = $service->getDirectReferrals($userId) ?: [];

            $out = [];
            foreach ($rows as $r) {
                $out[] = [
                    'id'        => (int)($r['id'] ?? 0),
                    'name'      => (string)($r['name'] ?? $r['referrer_name'] ?? ''),
                    'rank'      => (string)($r['current_level'] ?? $r['rank'] ?? $r['mlm_rank'] ?? 'Associate'),
                    'join_date' => (string)($r['join_date'] ?? $r['created_at'] ?? ''),
                    'business'  => (float)($r['lifetime_sales'] ?? $r['business'] ?? $r['business_volume'] ?? 0),
                    'status'    => (string)($r['status'] ?? 'active'),
                ];
            }

            $this->jsonResponse(['success' => true, 'data' => $out]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Direct Referrals');
        }
    }

    /**
     * Self-serve referral code: generate users.referral_code when the
     * caller has none (previously only the team could activate one,
     * which left most customer accounts permanently codeless).
     * POST /user/referral/activate-code
     */
    public function activateReferralCode()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $stmt = $this->db->prepare("SELECT referral_code FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $existing = trim((string)($stmt->fetchColumn() ?: ''));
            if ($existing !== '') {
                $this->jsonResponse(['success' => true, 'data' => ['referral_code' => $existing, 'created' => false]]);
                return;
            }
            $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            $code = null;
            for ($attempt = 0; $attempt < 12; $attempt++) {
                $suffix = '';
                for ($i = 0; $i < 6; $i++) {
                    $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                }
                $candidate = 'APS' . $suffix;
                $check = $this->db->prepare("SELECT COUNT(*) FROM users WHERE referral_code = ?");
                $check->execute([$candidate]);
                if ((int)$check->fetchColumn() === 0) {
                    $code = $candidate;
                    break;
                }
            }
            if ($code === null) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Could not generate a unique code. Please retry.']);
                return;
            }
            $upd = $this->db->prepare("UPDATE users SET referral_code = ? WHERE id = ? AND (referral_code IS NULL OR referral_code = '')");
            $upd->execute([$code, $userId]);
            if ($upd->rowCount() === 0) {
                // Lost a race with a concurrent request — return the winner.
                $stmt->execute([$userId]);
                $existing = trim((string)($stmt->fetchColumn() ?: ''));
                $this->jsonResponse(['success' => true, 'data' => ['referral_code' => $existing, 'created' => false]]);
                return;
            }
            $this->jsonResponse(['success' => true, 'message' => 'Referral code created', 'data' => ['referral_code' => $code, 'created' => true]]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Activate Referral Code');
        }
    }

    /**
     * Withdraw approved referral earnings on request.
     * POST /user/referral/withdraw-request
     * Balance = approved referral_commissions minus amounts already
     * requested/paid via mlm_payout_requests (shared payout queue the
     * finance desk already processes).
     */
    public function requestReferralWithdrawal()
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
            $amount = (float)($input['amount'] ?? 0);
            if ($amount < 100) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Minimum withdrawal is ₹100']);
                return;
            }
            $tid = (int)$this->tenantId();
            if ($tid < 1) {
                $tid = 1;
            }
            $aStmt = $this->db->prepare("SELECT COALESCE(SUM(amount),0) FROM referral_commissions WHERE referrer_id = ? AND status = 'approved' AND tenant_id = ?");
            $aStmt->execute([$userId, $tid]);
            $approved = (float)$aStmt->fetchColumn();
            $rStmt = $this->db->prepare("SELECT COALESCE(SUM(amount),0) FROM mlm_payout_requests WHERE user_id = ? AND tenant_id = ? AND status IN ('pending','approved','processing','completed')");
            $rStmt->execute([$userId, $tid]);
            $requested = (float)$rStmt->fetchColumn();
            $available = round($approved - $requested, 2);
            if ($amount > $available) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Amount exceeds withdrawable balance (₹' . number_format($available, 2) . ' available)']);
                return;
            }
            $ins = $this->db->prepare(
                "INSERT INTO mlm_payout_requests (user_id, amount, status, remarks, tenant_id, created_at)
                 VALUES (?, ?, 'pending', 'Customer referral earnings withdrawal (mobile)', ?, NOW())"
            );
            $ins->execute([$userId, $amount, $tid]);
            $requestId = (int)$this->db->lastInsertId();
            // No web desk reads mlm_payout_requests yet — notify admins
            // (mobile admin bell + web notifications) so the request is
            // impossible to miss; finance processes from the queue table.
            try {
                $nStmt = $this->db->prepare(
                    "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, created_at)
                     SELECT ?, u.id, 'referral_withdrawal_request', 'Referral withdrawal requested', ?, 'admin', 'high', ?, 'payout_request', NOW()
                     FROM users u
                     WHERE u.tenant_id = ? AND u.status = 'active' AND u.role IN ('admin', 'super_admin')"
                );
                $nStmt->execute([$tid, '₹' . number_format($amount, 2) . ' referral withdrawal requested by customer #' . $userId . ' (request #' . $requestId . ').', $requestId, $tid]);
            } catch (\Throwable $e) {
                error_log('requestReferralWithdrawal notify failed: ' . $e->getMessage());
            }
            $this->jsonResponse([
                'success' => true,
                'message' => 'Withdrawal request submitted. Finance will process it to your bank account.',
                'data' => ['request_id' => $requestId, 'amount' => $amount, 'available_after' => round($available - $amount, 2)],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Referral Withdrawal Request');
        }
    }

    /**
     * Home-loan application lead (customer -> sales desk via the
     * existing contact_submissions inbox).
     * POST /home-loan/apply
     */
    public function applyHomeLoan()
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
            $amount = (float)($input['loan_amount'] ?? 0);
            $income = (float)($input['monthly_income'] ?? 0);
            $tenure = (int)($input['tenure_years'] ?? 20);
            if ($amount <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Loan amount is required']);
                return;
            }
            if ($tenure < 1 || $tenure > 30) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Tenure must be 1-30 years']);
                return;
            }
            $uStmt = $this->db->prepare("SELECT name, email, phone FROM users WHERE id = ? LIMIT 1");
            $uStmt->execute([$userId]);
            $user = $uStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $phone = trim((string)($input['phone'] ?? $user['phone'] ?? ''));
            if ($phone === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'A contact phone number is required']);
                return;
            }
            $tid = (int)$this->tenantId();
            if ($tid < 1) {
                $tid = 1;
            }
            $propertyRef = trim((string)($input['property_ref'] ?? ''));
            $bankPreference = trim((string)($input['bank_preference'] ?? ''));
            // Canonical table: loan_applications feeds the web admin loan
            // desk (guarded status flow) and the customer's web loan page.
            // (An earlier draft wrote `inquiries` rows the loan desk
            // could not surface — split-brain; fixed by writing here.)
            $notes = ($propertyRef !== '' ? "Interested property: {$propertyRef}\n" : '')
                . "Applied via mobile app. Contact phone: {$phone}";
            $ins = $this->db->prepare(
                "INSERT INTO loan_applications (tenant_id, customer_id, loan_amount, tenure_years, monthly_income, bank_preference, notes, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW())"
            );
            $ins->execute([
                $tid,
                $userId,
                $amount,
                $tenure,
                $income > 0 ? $income : null,
                $bankPreference !== '' ? $bankPreference : null,
                $notes,
            ]);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Home loan application submitted. Our team will call you to take it forward.',
                'data' => ['application_id' => (int)$this->db->lastInsertId()],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Home Loan Apply');
        }
    }

    /**
     * My home-loan applications (loan_applications — same rows the web
     * customer loan page and admin loan desk read).
     * GET /home-loan/my-applications
     */
    public function getMyLoanApplications()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $tid = (int)$this->tenantId();
            if ($tid < 1) {
                $tid = 1;
            }
            $stmt = $this->db->prepare(
                "SELECT id, loan_amount, tenure_years, monthly_income, bank_preference, notes, status, admin_notes, created_at, updated_at
                 FROM loan_applications
                 WHERE customer_id = ? AND tenant_id = ?
                 ORDER BY id DESC LIMIT 20"
            );
            $stmt->execute([$userId, $tid]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as &$row) {
                $row['id'] = (int)$row['id'];
                $row['loan_amount'] = (float)$row['loan_amount'];
                $row['monthly_income'] = $row['monthly_income'] !== null ? (float)$row['monthly_income'] : null;
                $row['tenure_years'] = (int)$row['tenure_years'];
            }
            unset($row);
            $this->jsonResponse(['success' => true, 'data' => $rows]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'My Loan Applications');
        }
    }

    /**
     * Cancel an investment before it matures.
     * POST /api/v2/mobile/user/investment/cancel
     */
    public function investmentCancel()
    {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
            if ($id <= 0) {
                $this->jsonError('Investment id is required');
                return;
            }

            $db = \App\Core\Database\Database::getInstance();
            $row = $db->fetchOne(
                "SELECT * FROM investments WHERE id = ? AND user_id = ? LIMIT 1",
                [$id, $userId]
            );

            if (!$row) {
                $this->jsonError('Investment not found', 404);
                return;
            }
            if (in_array((string)($row['status'] ?? ''), ['cancelled', 'matured', 'withdrawn'], true)) {
                $this->jsonError('Investment cannot be cancelled in its current state');
                return;
            }

            // Refund the principal into the canonical wallet (wallet_points) with a ledger row.
            $refunded = 0.0;
            try {
                $wallet = $db->fetchOne(
                    "SELECT id, points_balance AS balance FROM wallet_points WHERE user_id = ? LIMIT 1",
                    [$userId]
                );
                if (!$wallet) {
                    // Ensure wallet row exists so refund is not silently lost.
                    $db->insert('wallet_points', [
                        'tenant_id' => (int)($row['tenant_id'] ?? \App\Core\Middleware\TenantContext::getId() ?: 1),
                        'user_id' => $userId,
                        'points_balance' => 0.00,
                        'total_earned' => 0.00,
                        'total_used' => 0.00,
                        'status' => 'active',
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                    $wallet = $db->fetchOne("SELECT id, points_balance AS balance FROM wallet_points WHERE user_id = ? LIMIT 1", [$userId]);
                }
                if ($wallet) {
                    $refunded = (float)($row['principal_amount'] ?? $row['current_value'] ?? 0);
                    $balanceBefore = (float)($wallet['balance'] ?? 0);
                    $balanceAfter = $balanceBefore + $refunded;

                    $db->execute(
                        "UPDATE wallet_points
                         SET points_balance = ?, total_earned = total_earned + ?, updated_at = NOW()
                         WHERE id = ?",
                        [$balanceAfter, $refunded, (int)$wallet['id']]
                    );

                    $db->insert('wallet_transactions', [
                        'tenant_id'            => (int)($row['tenant_id'] ?? \App\Core\Middleware\TenantContext::getId() ?: 1),
                        'user_id'              => $userId,
                        'transaction_type'     => 'credit',
                        'transaction_category' => 'adjustment',
                        'amount'               => $refunded,
                        'balance_before'       => $balanceBefore,
                        'balance_after'        => $balanceAfter,
                        'description'          => 'Investment #' . $id . ' cancelled - principal refunded',
                        'reference_id'         => $id,
                        'reference_type'       => 'investment',
                        'status'               => 'completed',
                        'created_at'           => date('Y-m-d H:i:s'),
                    ]);
                }
            } catch (\Throwable $e) {
                error_log('[MobileUserApiController::investmentCancel] wallet refund: ' . $e->getMessage());
            }

            $db->execute(
                "UPDATE investments SET status = 'cancelled', updated_at = NOW() WHERE id = ?",
                [$id]
            );

            $this->jsonResponse([
                'success' => true,
                'message' => 'Investment cancelled',
                'data'    => ['id' => $id, 'refunded' => $refunded],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Cancel Investment');
        }
    }

    /**
     * Detail of a single overtime request.
     * GET /api/v2/mobile/self-service/overtime/{id}
     */
    public function getOvertimeDetail($id = null)
    {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            if (!$empId) {
                $this->jsonError('Employee not found', 404);
                return;
            }

            $requestId = (int)($id ?? ($_GET['id'] ?? 0));
            if ($requestId <= 0) {
                $this->jsonError('Overtime request id is required');
                return;
            }

            $service = new \App\Services\OvertimeService();
            $requests = $service->getEmployeeRequests($empId);
            $match = null;
            foreach ($requests as $r) {
                if ((int)($r['id'] ?? 0) === $requestId) {
                    $match = $r;
                    break;
                }
            }

            if (!$match) {
                $this->jsonError('Overtime request not found', 404);
                return;
            }

            $this->jsonResponse(['success' => true, 'data' => $match]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Overtime Detail');
        }
    }

    /**
     * Gratuity liability report (all eligible employees).
     * GET /api/v2/mobile/gratuity/report
     */
    public function gratuityReport()
    {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $service = new \App\Services\GratuityService();
            $report = $service->getLiabilityReport();
            $this->jsonResponse(['success' => true, 'data' => $report]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Gratuity Report');
        }
    }

    // ============================================================
    // Overtime
    // ============================================================
    public function getOvertime() {
        $this->setCorsHeaders();
        $this->requireAuth();
        $userId = $GLOBALS['api_user_id'] ?? 0;
        $empId = $this->getEmployeeId($userId);
        if ($empId <= 0) {
            // The caller is not an employee (customer/agent token).
            $this->jsonResponse(['success' => true, 'data' => []]);
            return;
        }
        if (!$empId) { $this->jsonError('Employee not found', 404); return; }
        try {
            $service = new \App\Services\OvertimeService();
            $requests = $service->getEmployeeRequests($empId);
            $policy = $service->getEmployeePolicy($empId);
            $this->jsonResponse(['success' => true, 'data' => ['requests' => $requests, 'policy' => $policy]]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Overtime');
        }
    }

    

    

    // ============================================================
    // Helpdesk / Tickets
    // ============================================================
    public function getHelpdeskTickets() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $service = new \App\Services\HelpdeskService();
            $tickets = $service->getEmployeeTickets($empId);
            $this->jsonResponse(['success' => true, 'data' => $tickets]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Helpdesk Tickets');
        }
    }

    public function createTicket() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            if (!$empId) { $this->jsonError('Employee not found', 404); return; }
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $category = $input['category'] ?? 'other';
            $subject = trim($input['subject'] ?? '');
            $description = trim($input['description'] ?? '');
            $priority = $input['priority'] ?? 'medium';
            $attachment = $input['attachment'] ?? null;
            if (empty($subject) || empty($description)) {
                $this->jsonError('Subject and description required', 400);
                return;
            }
            $service = new \App\Services\HelpdeskService();
            $ticket = $service->createTicket($empId, [
                'category' => $category,
                'subject' => $subject,
                'description' => $description,
                'priority' => $priority,
                'attachment' => $attachment,
            ]);
            $this->jsonResponse(['success' => true, 'message' => 'Ticket created', 'ticket' => $ticket]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Create Ticket');
        }
    }

    public function getTicketDetail($id) {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $service = new \App\Services\HelpdeskService();
            $ticket = $service->getTicket((int)$id);
            if (!$ticket || $ticket['employee_id'] != $this->getEmployeeId($GLOBALS['api_user_id'] ?? 0)) {
                $this->jsonError('Ticket not found', 404);
                return;
            }
            $comments = $this->db->fetchAll("SELECT ht.*, u.name as author_name FROM helpdesk_ticket_comments ht LEFT JOIN users u ON ht.employee_id = u.id WHERE ht.ticket_id = ? ORDER BY ht.created_at ASC", [$id]);
            $this->jsonResponse(['success' => true, 'data' => ['ticket' => $ticket, 'comments' => $comments]]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Ticket Detail');
        }
    }

    public function addTicketReply() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $ticketId = (int)($input['ticket_id'] ?? 0);
            $message = trim($input['message'] ?? '');
            if (!$ticketId || !$message) { $this->jsonError('Ticket ID and message required', 400); return; }
            $service = new \App\Services\HelpdeskService();
            $result = $service->addComment((int)$input['ticket_id'], $this->getEmployeeId($GLOBALS['api_user_id'] ?? 0), $input['message']);
            $this->jsonResponse(['success' => true, 'message' => 'Reply added', 'comment' => $result]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Add Ticket Reply');
        }
    }

    public function closeTicket() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $ticketId = (int)($input['ticket_id'] ?? 0);
            if (!$ticketId) { $this->jsonError('Ticket ID required', 400); return; }
            $service = new \App\Services\HelpdeskService();
            $result = $service->closeTicket($empId, (int)$input['ticket_id']);
            $this->jsonResponse(['success' => true, 'message' => 'Ticket closed']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Close Ticket');
        }
    }

    // ============================================================
    // Training
    // ============================================================
    public function getTrainingCourses() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $service = new \App\Services\TrainingService();
            $courses = $service->getCourses();
            $this->jsonResponse(['success' => true, 'data' => $courses]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Training Courses');
        }
    }

    public function getTrainingDetail($id) {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $service = new \App\Services\TrainingService();
            $course = $service->getCourse((int)$id);
            if (!$course) { $this->jsonError('Course not found', 404); return; }
            $this->jsonResponse(['success' => true, 'data' => $course]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Training Detail');
        }
    }

    public function getTrainingContents($id) {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $service = new \App\Services\TrainingService();
            $course = $service->getCourse((int)$id);
            if (!$course) { $this->jsonError('Course not found', 404); return; }
            $contents = $service->getCourseContent((int)$id);
            $this->jsonResponse(['success' => true, 'data' => $contents]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Training Contents');
        }
    }

    public function enrollInTraining() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $courseId = (int)($input['course_id'] ?? 0);
            if (!$courseId) { $this->jsonError('Course ID required', 400); return; }
            $service = new \App\Services\TrainingService();
            $assignmentId = $service->assignCourse($this->getEmployeeId($userId), (int)$input['course_id']);
            $this->jsonResponse(['success' => true, 'message' => 'Enrolled successfully', 'assignment_id' => $assignmentId]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Enroll in Training');
        }
    }

    public function getTrainingProgress() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $service = new \App\Services\TrainingService();
            $progress = $service->getEmployeeAssignments($empId);
            $this->jsonResponse(['success' => true, 'data' => $progress]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Training Progress');
        }
    }

    public function completeTrainingModule() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $contentId = (int)($input['content_id'] ?? 0);
            if (!$contentId) { $this->jsonError('Content ID required', 400); return; }
            $service = new \App\Services\TrainingService();
            $result = $service->markContentComplete($this->getEmployeeId($GLOBALS['api_user_id'] ?? 0), (int)$input['content_id']);
            $this->jsonResponse($result);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Complete Training Module');
        }
    }

    // ============================================================
    // Assets
    // ============================================================
    public function getAssets() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $service = new \App\Services\EmployeeAssetService();
            $assets = $service->getEmployeeAssets($empId);
            $this->jsonResponse(['success' => true, 'data' => $assets]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Assets');
        }
    }

    public function reportAssetIssue() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $assetId = (int)($input['asset_id'] ?? 0);
            $issue = trim($input['issue'] ?? '');
            if (!$assetId || !$issue) { $this->jsonError('Asset ID and issue required', 400); return; }
            $service = new \App\Services\EmployeeAssetService();
            $issueType = in_array($input['issue_type'] ?? '', ['damaged', 'lost'], true)
                ? $input['issue_type']
                : 'damaged';
            $result = $service->reportIssue((int)$assetId, $empId, $issueType, $issue);
            $this->jsonResponse($result);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Report Asset Issue');
        }
    }

    // ============================================================
    // Expense claims (employee self-service)
    // ============================================================
    public function getExpenseClaims() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $empId = $this->getEmployeeId($GLOBALS['api_user_id'] ?? 0);
            if ($empId <= 0) {
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $service = new \App\Services\ExpenseReimbursementService();
            $this->jsonResponse(['success' => true, 'data' => $service->getEmployeeClaims($empId)]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Expense Claims');
        }
    }

    public function getExpenseCategories() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $service = new \App\Services\ExpenseReimbursementService();
            $this->jsonResponse(['success' => true, 'data' => $service->getCategories(['is_active' => 1])]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Expense Categories');
        }
    }

    public function getExpenseClaimDetail($id) {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $empId = $this->getEmployeeId($GLOBALS['api_user_id'] ?? 0);
            $service = new \App\Services\ExpenseReimbursementService();
            $claim = $service->getClaim((int)$id);
            // Ownership: only the claim's own employee may see it.
            if (!$claim || (int)($claim['employee_id'] ?? 0) !== $empId) {
                $this->jsonError('Claim not found', 404);
                return;
            }
            $this->jsonResponse(['success' => true, 'data' => $claim]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Expense Claim');
        }
    }

    public function submitExpenseClaim() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $empId = $this->getEmployeeId($GLOBALS['api_user_id'] ?? 0);
            if ($empId <= 0) { $this->jsonError('Employee profile required', 403); return; }
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $categoryId = (int)($input['category_id'] ?? 0);
            $claimDate = trim((string)($input['claim_date'] ?? ''));
            $items = is_array($input['items'] ?? null) ? $input['items'] : [];
            if ($categoryId <= 0 || $claimDate === '' || $items === []) {
                $this->jsonError('category_id, claim_date and at least one item are required', 400);
                return;
            }
            $service = new \App\Services\ExpenseReimbursementService();
            $result = $service->submitClaim($empId, [
                'category_id' => $categoryId,
                'claim_date' => $claimDate,
                'description' => (string)($input['description'] ?? ''),
                'items' => $items,
            ]);
            $this->jsonResponse($result, ($result['success'] ?? false) ? 200 : 422);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 400);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Submit Expense Claim');
        }
    }

    // ============================================================
    // Two-factor authentication (TOTP) - same service as the web desk
    // ============================================================
    public function getTwoFactorStatus() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $totp = new \App\Services\TotpService($this->db);
            $enabled = $totp->isEnabled($userId);
            $data = [
                'enabled' => $enabled,
                'backup_codes' => $totp->getBackupCodeStats($userId),
            ];
            if (!$enabled) {
                // The secret is only a proposal; it is activated after the
                // user proves it with a valid OTP (see enable endpoint).
                $secret = $totp->generateSecret(20);
                $user = $this->db->fetchOne("SELECT email FROM users WHERE id = ?", [$userId]);
                $data['secret'] = $secret;
                $data['provisioning_uri'] = $totp->provisioningUri($secret, (string)($user['email'] ?? ''));
            }
            $this->jsonResponse(['success' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Two-Factor Status');
        }
    }

    public function enableTwoFactor() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $secret = trim((string)($input['secret'] ?? ''));
            $otp = trim((string)($input['otp'] ?? ''));
            if ($secret === '' || !preg_match('/^[A-Z2-7]{16,64}$/', $secret) || !preg_match('/^\d{6}$/', $otp)) {
                $this->jsonError('Valid secret and 6-digit OTP required', 400);
                return;
            }
            $totp = new \App\Services\TotpService($this->db);
            if ($totp->isEnabled($userId)) {
                $this->jsonError('2FA already enabled', 400);
                return;
            }
            if (!$totp->verify($secret, $otp)) {
                $this->jsonError('OTP galat hai - authenticator app ka current code daalein', 400);
                return;
            }
            $totp->enableForUser($userId, $secret);
            $codes = $totp->generateBackupCodes();
            $totp->saveBackupCodes($userId, $codes);
            $this->jsonResponse([
                'success' => true,
                'message' => '2FA enabled',
                // Shown exactly once - the user must save them.
                'backup_codes' => $codes,
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Enable Two-Factor');
        }
    }

    public function disableTwoFactor() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $otp = trim((string)($input['otp'] ?? ''));
            if (!preg_match('/^\d{6}$/', $otp)) { $this->jsonError('6-digit OTP required', 400); return; }
            $totp = new \App\Services\TotpService($this->db);
            $secret = $totp->getSecret($userId);
            if (!$secret || !$totp->isEnabled($userId)) {
                $this->jsonError('2FA enabled nahi hai', 400);
                return;
            }
            if (!$totp->verify($secret, $otp)) {
                $this->jsonError('OTP galat hai', 400);
                return;
            }
            $totp->disableForUser($userId);
            $this->jsonResponse(['success' => true, 'message' => '2FA disabled']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Disable Two-Factor');
        }
    }

    public function getTwoFactorBackupCodes() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $totp = new \App\Services\TotpService($this->db);
            if (!$totp->isEnabled($userId)) {
                $this->jsonError('2FA enabled nahi hai', 400);
                return;
            }
            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'codes' => $totp->getBackupCodes($userId),
                    'used' => $totp->getUsedBackupCodes($userId),
                ],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Two-Factor Backup Codes');
        }
    }

    // ============================================================
    // Performance & goals (employee self-service)
    // ============================================================
    public function getEmployeePerformance() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $empId = $this->getEmployeeId($GLOBALS['api_user_id'] ?? 0);
            if ($empId <= 0) {
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $service = new \App\Services\PerformanceService();
            $this->jsonResponse(['success' => true, 'data' => $service->getEmployeeGoals($empId)]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Employee Performance');
        }
    }

    public function recordPerformanceProgress() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $empId = $this->getEmployeeId($GLOBALS['api_user_id'] ?? 0);
            if ($empId <= 0) { $this->jsonError('Employee profile required', 403); return; }
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $goalId = (int)($input['goal_id'] ?? 0);
            if ($goalId <= 0) { $this->jsonError('goal_id required', 400); return; }
            $service = new \App\Services\PerformanceService();
            $result = $service->recordProgress($goalId, [
                'checkpoint_date' => (string)($input['checkpoint_date'] ?? date('Y-m-d')),
                'actual_value' => (float)($input['actual_value'] ?? 0),
                'notes' => mb_substr((string)($input['notes'] ?? ''), 0, 1000),
                'reviewer_id' => $empId,
            ]);
            $this->jsonResponse($result, ($result['success'] ?? false) ? 200 : 422);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Record Performance Progress');
        }
    }

    // ============================================================
    // Construction tracking (customer)
    // ============================================================
    public function getConstructionTrack() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' AND pb.tenant_id = ?' : '';
            $params = [$userId];
            if ($tid > 1) $params[] = $tid;
            $bookings = $this->db->fetchAll(
                "SELECT pb.id, pb.booking_number, pb.status, pb.plot_id, pl.plot_number, pl.colony_id, c.name AS colony_name
                 FROM plot_bookings pb
                 LEFT JOIN plots pl ON pl.id = pb.plot_id
                 LEFT JOIN colonies c ON c.id = pl.colony_id
                 WHERE pb.customer_id = ? AND pb.deleted_at IS NULL{$tidSql}
                 ORDER BY pb.created_at DESC
                 LIMIT 20",
                $params
            ) ?: [];

            $plotIds = [];
            $colonyIds = [];
            foreach ($bookings as $b) {
                if ((int)($b['plot_id'] ?? 0) > 0) $plotIds[(int)$b['plot_id']] = (int)$b['plot_id'];
                if ((int)($b['colony_id'] ?? 0) > 0) $colonyIds[(int)$b['colony_id']] = (int)$b['colony_id'];
            }
            // Deduplicate BEFORE building the IN(...) placeholders: duplicates
            // used to make placeholder count != bound param count (HY093).
            $plotIds = array_values($plotIds);
            $colonyIds = array_values($colonyIds);
            $rows = [];
            if ($plotIds || $colonyIds) {
                $conditions = [];
                $cpParams = [];
                if ($plotIds) {
                    $conditions[] = 'cp.plot_id IN (' . implode(',', array_fill(0, count($plotIds), '?')) . ')';
                    $cpParams = array_merge($cpParams, array_values(array_unique($plotIds)));
                }
                if ($colonyIds) {
                    $conditions[] = 'cp.colony_id IN (' . implode(',', array_fill(0, count($colonyIds), '?')) . ')';
                    $cpParams = array_merge($cpParams, array_values(array_unique($colonyIds)));
                }
                $rows = $this->db->fetchAll(
                    "SELECT cp.id, cp.plot_id, cp.colony_id, cp.stage, cp.progress_pct, cp.status,
                            cp.expected_completion, cp.notes
                     FROM construction_progress cp
                     WHERE (" . implode(' OR ', $conditions) . ")
                     ORDER BY cp.created_at ASC",
                    $cpParams
                ) ?: [];
            }

            // Group stages onto each booking (plot match first, then colony).
            foreach ($bookings as &$booking) {
                $plotId = (int)($booking['plot_id'] ?? 0);
                $colonyId = (int)($booking['colony_id'] ?? 0);
                $stages = [];
                foreach ($rows as $row) {
                    if (($plotId > 0 && (int)$row['plot_id'] === $plotId)
                        || ($colonyId > 0 && (int)$row['colony_id'] === $colonyId)) {
                        $stages[] = $row;
                    }
                }
                $booking['stages'] = $stages;
            }
            unset($booking);

            $this->jsonResponse(['success' => true, 'data' => $bookings]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Construction Track');
        }
    }

    // ============================================================
    // Snagging / defect reports (customer)
    // ============================================================
    public function getSnagging() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' AND pb.tenant_id = ?' : '';
            $params = [$userId];
            if ($tid > 1) $params[] = $tid;
            $bookings = $this->db->fetchAll(
                "SELECT pb.id, pb.booking_number, pl.plot_number, c.name AS colony_name
                 FROM plot_bookings pb
                 LEFT JOIN plots pl ON pl.id = pb.plot_id
                 LEFT JOIN colonies c ON c.id = pl.colony_id
                 WHERE pb.customer_id = ? AND pb.deleted_at IS NULL{$tidSql}
                 ORDER BY pb.created_at DESC LIMIT 50",
                $params
            ) ?: [];
            $ids = array_map(static fn($b) => (int)$b['id'], $bookings);
            $reports = [];
            if ($ids) {
                $in = implode(',', array_fill(0, count($ids), '?'));
                $reports = $this->db->fetchAll(
                    "SELECT d.id, d.property_id, d.defect_type, d.description, d.severity, d.status,
                            d.created_at, d.assigned_at, v.vendor_name AS assigned_vendor_name
                     FROM defect_reports d
                     LEFT JOIN vendors v ON v.id = d.assigned_vendor_id
                     WHERE d.reported_by = ? AND d.property_id IN ({$in})
                     ORDER BY d.created_at DESC LIMIT 50",
                    array_merge([$userId], $ids)
                ) ?: [];
            }
            $this->jsonResponse(['success' => true, 'data' => [
                'bookings' => $bookings,
                'reports' => $reports,
            ]]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Snagging');
        }
    }

    public function submitSnagging() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $bookingId = (int)($input['booking_id'] ?? 0);
            $defectType = trim((string)($input['defect_type'] ?? ''));
            $description = trim((string)($input['description'] ?? ''));
            $severity = (string)($input['severity'] ?? 'medium');
            if (!in_array($severity, ['low', 'medium', 'high', 'critical'], true)) $severity = 'medium';
            if ($bookingId <= 0 || $defectType === '' || $description === '') {
                $this->jsonError('Booking, defect type and description are required', 400);
                return;
            }
            // Ownership: the booking must be this customer's.
            $booking = $this->db->fetchOne(
                "SELECT id FROM plot_bookings WHERE id = ? AND customer_id = ? AND deleted_at IS NULL LIMIT 1",
                [$bookingId, $userId]
            );
            if (!$booking) { $this->jsonError('Booking not found', 404); return; }

            $this->db->insert('defect_reports', [
                'property_id' => $bookingId,
                'reported_by' => $userId,
                'defect_type' => mb_substr($defectType, 0, 100),
                'description' => mb_substr($description, 0, 2000),
                'severity' => $severity,
                'priority' => $severity,
                'status' => 'open',
                'photo_path' => null,
                'tenant_id' => (int)$this->tenantId(),
            ]);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Defect report submit ho gaya',
                // Photo upload is multipart-only on the web desk today.
                'note' => 'Photo attach karna ho to web desk par karein.',
                'id' => (int)$this->db->lastInsertId(),
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Submit Snagging');
        }
    }

    // ============================================================
    // Nominee sheet (customer)
    // ============================================================
    public function getNomineeSheet() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' AND pb.tenant_id = ?' : '';
            $params = [$userId];
            if ($tid > 1) $params[] = $tid;
            $rows = $this->db->fetchAll(
                "SELECT pb.id, pb.booking_number, pb.status, pl.plot_number, c.name AS colony_name,
                        pb.nominee_name, pb.nominee_relation, pb.nominee_dob, pb.nominee_phone,
                        pb.nominee_aadhaar, pb.guardian_name
                 FROM plot_bookings pb
                 LEFT JOIN plots pl ON pl.id = pb.plot_id
                 LEFT JOIN colonies c ON c.id = pl.colony_id
                 WHERE pb.customer_id = ? AND pb.deleted_at IS NULL{$tidSql}
                 ORDER BY pb.created_at DESC
                 LIMIT 50",
                $params
            ) ?: [];
            // Aadhaar never leaves the server in full - last 4 only, like KYC.
            foreach ($rows as &$row) {
                $aadhaar = preg_replace('/\D/', '', (string)($row['nominee_aadhaar'] ?? ''));
                $row['nominee_aadhaar'] = $aadhaar === ''
                    ? null
                    : 'XXXX XXXX ' . substr($aadhaar, -4);
            }
            unset($row);
            $this->jsonResponse(['success' => true, 'data' => $rows]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Nominee Sheet');
        }
    }

    // ============================================================
    // Insurance claims (customer)
    // ============================================================
    private const INSURANCE_CLAIM_TYPES = ['damage', 'theft', 'fire', 'water', 'other'];

    public function getInsuranceClaims() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $tid = (int)$this->tenantId();
            $pParams = [$userId];
            if ($tid > 1) $pParams[] = $tid;
            $policies = $this->db->fetchAll(
                "SELECT p.id, p.policy_number, p.status, p.start_date, p.end_date, p.sum_insured, pl.plan_name
                 FROM insurance_policies p
                 LEFT JOIN insurance_plans pl ON pl.id = p.plan_id
                 WHERE p.user_id = ?" . ($tid > 1 ? ' AND p.tenant_id = ?' : '') . "
                 ORDER BY p.created_at DESC LIMIT 20",
                $pParams
            ) ?: [];
            $cParams = [$userId];
            if ($tid > 1) $cParams[] = $tid;
            $claims = $this->db->fetchAll(
                "SELECT c.id, c.claim_type, c.incident_date, c.estimated_loss, c.description,
                        c.status, c.payout_amount, c.admin_notes, c.created_at, p.policy_number
                 FROM insurance_claims c
                 LEFT JOIN insurance_policies p ON p.id = c.policy_id
                 WHERE c.customer_id = ?" . ($tid > 1 ? ' AND c.tenant_id = ?' : '') . "
                 ORDER BY c.created_at DESC LIMIT 20",
                $cParams
            ) ?: [];
            $this->jsonResponse(['success' => true, 'data' => [
                'policies' => $policies,
                'claims' => $claims,
            ]]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Insurance Claims');
        }
    }

    public function submitInsuranceClaim() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $policyId = (int)($input['policy_id'] ?? 0);
            $claimType = (string)($input['claim_type'] ?? '');
            $incidentDate = trim((string)($input['incident_date'] ?? ''));
            $estimatedLoss = (float)($input['estimated_loss'] ?? 0);
            $description = mb_substr(trim((string)($input['description'] ?? '')), 0, 2000);

            if (!in_array($claimType, self::INSURANCE_CLAIM_TYPES, true)) {
                $this->jsonError('Please choose a claim type.', 400);
                return;
            }
            if ($description === '') {
                $this->jsonError('Please describe what happened.', 400);
                return;
            }
            $parsedDate = \DateTimeImmutable::createFromFormat('Y-m-d', $incidentDate);
            if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $incidentDate || $incidentDate > date('Y-m-d')) {
                $this->jsonError('Incident date must be a valid date not in the future.', 400);
                return;
            }
            if (!is_finite($estimatedLoss) || $estimatedLoss < 0 || $estimatedLoss > 100000000) {
                $this->jsonError('Estimated loss must be between 0 and 10 crore.', 400);
                return;
            }
            $tid = (int)$this->tenantId();
            if ($tid <= 0) $tid = 1;
            $policy = $this->db->fetchOne(
                "SELECT id, status, start_date, end_date, sum_insured FROM insurance_policies
                 WHERE id = ? AND user_id = ?" . ($tid > 1 ? ' AND tenant_id = ?' : '') . " LIMIT 1",
                $tid > 1 ? [$policyId, $userId, $tid] : [$policyId, $userId]
            );
            if (!$policy) { $this->jsonError('That policy was not found on your account.', 404); return; }
            if (!empty($policy['start_date']) && $incidentDate < (string)$policy['start_date']) {
                $this->jsonError('Incident date is before this policy started.', 400);
                return;
            }
            if (!empty($policy['end_date']) && $incidentDate > (string)$policy['end_date']) {
                $this->jsonError('Incident date is after this policy ended.', 400);
                return;
            }
            $this->db->insert('insurance_claims', [
                'tenant_id' => $tid,
                'policy_id' => (int)$policy['id'],
                'customer_id' => $userId,
                'claim_type' => $claimType,
                'incident_date' => $incidentDate,
                'estimated_loss' => $estimatedLoss > 0 ? round($estimatedLoss, 2) : null,
                'description' => $description,
                'status' => 'pending',
            ]);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Claim filed - the insurance desk will review it. Supporting documents will be asked during review.',
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Submit Insurance Claim');
        }
    }

    // ============================================================
    // Become an Associate Partner (same service as the web flow)
    // ============================================================
    public function upgradeToAssociate() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            if (($input['accept_terms'] ?? null) !== true) {
                $this->jsonError('Terms confirmation required', 400);
                return;
            }
            $service = new \App\Services\AssociateUpgradeService($this->db);
            $result = $service->upgrade($userId);
            $this->jsonResponse($result, ($result['success'] ?? false) ? 200 : 400);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Upgrade To Associate');
        }
    }

    // ============================================================
    // Holiday calendar
    // ============================================================
    public function getHolidays() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $year = (int)($_GET['year'] ?? date('Y'));
            if ($year < 2000 || $year > 2100) $year = (int)date('Y');
            $service = new \App\Services\HolidayCalendarService();
            $holidays = $service->getHolidays(['year' => $year, 'is_active' => 1]);
            $this->jsonResponse(['success' => true, 'data' => [
                'year' => $year,
                'holidays' => $holidays,
            ]]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Holidays');
        }
    }

    // ============================================================
    // Announcements
    // ============================================================
    public function getAnnouncements() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $service = new \App\Services\AnnouncementService();
            $announcements = $service->getEmployeeAnnouncements($empId);
            $this->jsonResponse(['success' => true, 'data' => $announcements]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Announcements');
        }
    }

    public function markAnnouncementRead() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $id = (int)($input['id'] ?? 0);
            if (!$id) { $this->jsonError('Announcement ID required', 400); return; }
            $service = new \App\Services\AnnouncementService();
            $result = $service->markAsRead((int)$input['id'], $empId);
            $this->jsonResponse(['success' => true, 'message' => 'Marked as read']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Mark Announcement Read');
        }
    }

    // ============================================================
    // Advances / Salary Advances
    // ============================================================
    public function getAdvances() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $service = new \App\Services\SalaryAdvanceService();
            $advances = $service->getEmployeeAdvances($empId);
            $pending = $service->getPendingRepayments($empId);
            $this->jsonResponse(['success' => true, 'data' => ['advances' => $advances, 'pending_repayments' => $pending]]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Advances');
        }
    }

    public function applyAdvance() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $service = new \App\Services\SalaryAdvanceService();
            $result = $service->requestAdvance($empId, $input);
            $this->jsonResponse($result);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Apply Advance');
        }
    }

    public function getAdvanceDetail($id) {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $service = new \App\Services\SalaryAdvanceService();
            $advance = $service->getAdvance((int)$id);
            if (!$advance || $advance['employee_id'] != $empId) {
                $this->jsonError('Advance not found', 404);
                return;
            }
            $this->jsonResponse(['success' => true, 'data' => $advance]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Advance Detail');
        }
    }

    // ============================================================
    // Grievances
    // ============================================================
    public function getGrievances() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $service = new \App\Services\EmployeeGrievanceService();
            $grievances = $service->getEmployeeGrievances($empId);
            $this->jsonResponse(['success' => true, 'data' => $grievances]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Grievances');
        }
    }

    public function createGrievance() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $service = new \App\Services\EmployeeGrievanceService();
            $result = $service->submitGrievance($empId, $input);
            $this->jsonResponse($result);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Create Grievance');
        }
    }

    public function getGrievanceDetail($id) {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $service = new \App\Services\EmployeeGrievanceService();
            $grievance = $service->getGrievance((int)$id, $empId);
            if (!$grievance) { $this->jsonError('Grievance not found', 404); return; }
            $this->jsonResponse(['success' => true, 'data' => $grievance]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Grievance Detail');
        }
    }

    public function addGrievanceComment() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $grievanceId = (int)($input['grievance_id'] ?? 0);
            $comment = trim($input['comment'] ?? '');
            if (!$grievanceId || !$comment) { $this->jsonError('Grievance ID and comment required', 400); return; }
            $service = new \App\Services\EmployeeGrievanceService();
            $result = $service->addComment((int)$input['grievance_id'], $this->getEmployeeId($GLOBALS['api_user_id'] ?? 0), $input['comment']);
            $this->jsonResponse(['success' => true, 'message' => 'Comment added', 'comment' => $result]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Add Grievance Comment');
        }
    }

    public function closeGrievance() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $id = (int)($input['id'] ?? 0);
            $rating = (int)($input['rating'] ?? 0);
            $feedback = trim($input['feedback'] ?? '');
            if (!$id || $rating < 1 || $rating > 5) { $this->jsonError('Grievance ID and rating (1-5) required', 400); return; }
            $service = new \App\Services\EmployeeGrievanceService();
            $result = $service->closeWithRating($id, $this->getEmployeeId($userId), $rating, $feedback);
            $this->jsonResponse($result);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Close Grievance');
        }
    }

    // ============================================================
    // Shift Swaps
    // ============================================================
    public function getShiftSwaps() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $service = new \App\Services\ShiftSwapService();
            $swaps = $service->getEmployeeSwaps($empId);
            $this->jsonResponse(['success' => true, 'data' => $swaps]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Shift Swaps');
        }
    }

    public function requestShiftSwap() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $userId = $GLOBALS['api_user_id'] ?? 0;
            $empId = $this->getEmployeeId($userId);
            if ($empId <= 0) {
                // The caller is not an employee (customer/agent token).
                $this->jsonResponse(['success' => true, 'data' => []]);
                return;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $service = new \App\Services\ShiftSwapService();
            $result = $service->requestSwap($empId, $input);
            $this->jsonResponse($result);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Request Shift Swap');
        }
    }

    public function getShiftSwapDetail($id) {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $service = new \App\Services\ShiftSwapService();
            $swap = $service->getSwap((int)$id);
            if (!$swap) { $this->jsonError('Swap not found', 404); return; }
            $this->jsonResponse(['success' => true, 'data' => $swap]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Get Shift Swap Detail');
        }
    }

    public function respondShiftSwap() {
        $this->setCorsHeaders();
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->jsonError('Invalid request', 400); return; }
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $id = (int)($input['id'] ?? 0);
            $action = $input['action'] ?? '';
            if (!$id || !in_array($action, ['accept', 'reject'])) { $this->jsonError('Valid ID and action required', 400); return; }
            $service = new \App\Services\ShiftSwapService();
            $empId = $this->getEmployeeId($GLOBALS['api_user_id'] ?? 0);
            if ($empId <= 0) { $this->jsonError('Employee profile required', 403); return; }
            $reason = trim($input['reason'] ?? '');
            $result = $service->respondToSwap($id, $empId, $action, $reason);
            $this->jsonResponse($result);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Respond Shift Swap');
        }
    }

    // ============================================================
    // Helper Methods
    // ============================================================
    protected function requireAuth() {
        $userId = (int)($GLOBALS['api_user_id'] ?? 0);
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            exit;
        }
    }

    protected function getCurrentUserId(): int {
        return (int)($GLOBALS['api_user_id'] ?? 0);
    }

    protected function getEmployeeId(int $userId): ?int {
        if (!$userId) return 0;
        try {
            $stmt = $this->db->prepare("SELECT id FROM employee_profiles WHERE user_id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($result) return (int)$result['id'];
        } catch (\Throwable $e) {
            error_log('[MobileUserApiController::getEmployeeId] ' . $e->getMessage());
        }

        // Fallback: the identity unification (Wave 3+) migrated employees 6+ into
        // `employee_profiles` but employees 1-5 are still only in `employees`.
        // Without this fallback those employees resolved to null and every
        // employee self-service endpoint 500'd with a TypeError.
        try {
            $stmt = $this->db->prepare("SELECT id FROM employees WHERE user_id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($result) return (int)$result['id'];
        } catch (\Throwable $e) {
            error_log('[MobileUserApiController::getEmployeeId legacy] ' . $e->getMessage());
        }

        // 0 = the caller is not an employee (e.g. a customer token).
        return 0;
    }

    /**
     * Create a direct-from-owner listing (user_properties). The seller posts
     * from the app; the listing stays hidden until an admin verifies it at
     * /admin/user-properties. Flow: pending -> verified/approved | rejected.
     */
    /**
     * Store an uploaded listing photo (multipart). Returns the web path
     * or null when no valid file was sent. Validates extension + size;
     * files land outside executable paths under public/uploads/listings.
     */
    private function storeListingImage(): ?string
    {
        $file = $_FILES['image'] ?? $_FILES['images'][0] ?? null;
        // $_FILES['images'] arrives as nested arrays; normalize:
        if ($file === null && isset($_FILES['images']['tmp_name'][0])) {
            $file = [
                'name' => $_FILES['images']['name'][0] ?? '',
                'tmp_name' => $_FILES['images']['tmp_name'][0] ?? '',
                'error' => $_FILES['images']['error'][0] ?? UPLOAD_ERR_NO_FILE,
                'size' => $_FILES['images']['size'][0] ?? 0,
            ];
        }
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
            return null;
        }
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            return null;
        }
        $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }
        $dir = dirname(__DIR__, 3) . '/public/uploads/listings/' . date('Y/m');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $filename = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!move_uploaded_file((string)$file['tmp_name'], $dir . '/' . $filename)) {
            return null;
        }
        return 'uploads/listings/' . date('Y/m') . '/' . $filename;
    }

    public function createOwnerListing()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) { $this->jsonError('Unauthorized', 401); return; }

            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true) ?: $_POST;
            $name = Security::sanitize(trim((string)($input['name'] ?? '')));
            if ($name === '') { $this->jsonError('Listing title is required', 400); return; }

            $price = (float)($input['price'] ?? 0);
            if ($price <= 0) { $this->jsonError('A valid price is required', 400); return; }

            $type = (string)($input['property_type'] ?? 'plot');
            if (!in_array($type, ['plot', 'house', 'flat', 'shop', 'farmhouse', 'land', 'apartment', 'villa'], true)) $type = 'plot';
            $listingType = (string)($input['listing_type'] ?? 'sell');
            if (!in_array($listingType, ['sell', 'rent', 'lease'], true)) $listingType = 'sell';

            // Contact phone always comes from the authenticated user's
            // own profile — a body-supplied number would let a seller
            // point telecaller follow-up at someone else's phone
            // (security audit 2026-12-09). The app does not send one.
            $s = $this->db->prepare("SELECT phone FROM users WHERE id = ? LIMIT 1");
            $s->execute([$userId]);
            $phone = preg_replace('/[^0-9+]/', '', (string)($s->fetchColumn() ?: ''));
            if ($phone === '') {
                // No invented placeholder numbers on listings — buyers
                // must be able to reach the poster.
                $this->jsonError('A contact phone number is required to post a listing', 400);
                return;
            }

            $tid = $this->tenantId();
            $imagePath = $this->storeListingImage() ?? 'assets/images/placeholder/property.svg';
            $stmt = $this->db->prepare(
                "INSERT INTO user_properties
                 (tenant_id, user_id, posted_by, posted_by_type, name, phone, location, address,
                  area_sqft, bedrooms, bathrooms, furnished, year_built, price,
                  property_type, listing_type, description, status, image, created_at, updated_at)
                 VALUES (?, ?, ?, 'owner', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW(), NOW())"
            );
            $stmt->execute([
                $tid, $userId, $userId,
                $name,
                $phone,
                Security::sanitize((string)($input['location'] ?? '')),
                Security::sanitize((string)($input['address'] ?? '')),
                (int)($input['area_sqft'] ?? 0),
                (int)($input['bedrooms'] ?? 0),
                (int)($input['bathrooms'] ?? 0),
                Security::sanitize((string)($input['furnished'] ?? 'unfurnished')),
                ($yb = (int)($input['year_built'] ?? 0)) > 0 ? $yb : null,
                $price,
                $type,
                $listingType,
                Security::sanitize((string)($input['description'] ?? '')),
                $imagePath,
            ]);
            $newId = (int)$this->db->lastInsertId();

            // Seller tracking (best-effort, never fails the listing):
            // the poster becomes a CRM lead assigned to the
            // least-loaded telecaller (fallback associate), office
            // admins + assignee + poster are notified — same dispatch
            // pattern as site-visit booking, so calling starts from
            // the telecaller queue instead of the listing rotting in
            // the pending pile unseen.
            try {
                $s = $this->db->prepare("SELECT name, email FROM users WHERE id = ? LIMIT 1");
                $s->execute([$userId]);
                $owner = $s->fetch(\PDO::FETCH_ASSOC) ?: [];

                $assignee = null;
                foreach ([['telecaller', 'telecalling_executive'], ['associate']] as $roles) {
                    $placeholders = implode(',', array_fill(0, count($roles), '?'));
                    $stmt = $this->db->prepare(
                        "SELECT u.id, u.role, COUNT(l.id) AS open_load
                         FROM users u
                         LEFT JOIN leads l
                           ON l.assigned_to = u.id AND l.tenant_id = ?
                          AND l.deleted_at IS NULL
                          AND l.status IN ('new', 'contacted', 'qualified', 'follow_up', 'pending')
                         WHERE u.tenant_id = ? AND u.status = 'active' AND u.role IN ({$placeholders})
                         GROUP BY u.id, u.role
                         ORDER BY open_load ASC, u.id ASC LIMIT 1"
                    );
                    $stmt->execute(array_merge([$tid, $tid], $roles));
                    $picked = $stmt->fetch(\PDO::FETCH_ASSOC);
                    if ($picked) {
                        $assignee = [(int) $picked['id'], (string) $picked['role']];
                        break;
                    }
                }

                $leadData = [
                    'name' => (string) ($owner['name'] ?? 'Property seller'),
                    'phone' => $phone,
                    'email' => (string) ($owner['email'] ?? ''),
                    'source' => 'property_listing',
                    'status' => 'new',
                    'created_by' => $userId,
                    'tenant_id' => $tid,
                    'notes' => 'Owner listing #' . $newId . ': ' . $name
                        . ' at ' . (string) ($input['location'] ?? '')
                        . ' — asking ₹' . number_format($price)
                        . '. Pending verification at /admin/user-properties.',
                    'created_at' => date('Y-m-d H:i:s'),
                ];
                if ($assignee !== null) {
                    $leadData['assigned_to'] = $assignee[0];
                }
                $leadId = (int) $this->db->insert('leads', $leadData);

                $stmt = $this->db->prepare(
                    "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
                     SELECT ?, u.id, 'property_listing_new', 'New owner property listing', ?, 'admin', 'high', ?, 'property_listing', '/admin/user-properties', NOW()
                     FROM users u
                     WHERE u.tenant_id = ? AND u.status = 'active' AND u.role IN ('admin', 'super_admin')"
                );
                $stmt->execute([$tid, $name . ' submitted a listing for verification (asking ₹' . number_format($price) . ').', $newId, $tid]);

                if ($assignee !== null) {
                    $url = $assignee[1] === 'associate' ? '/associate/dashboard' : '/telecaller/dashboard';
                    $stmt = $this->db->prepare(
                        "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
                         VALUES (?, ?, 'property_listing_assigned', 'Seller lead assigned to you', ?, 'staff', 'high', ?, 'lead', ?, NOW())"
                    );
                    $stmt->execute([$tid, $assignee[0], 'Call ' . ($owner['name'] ?? 'the seller') . ' about listing #' . $newId . ' (' . $name . ').', $leadId, $url]);
                }

                $stmt = $this->db->prepare(
                    "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
                     VALUES (?, ?, 'property_listing_submitted', 'Listing submitted', ?, 'customer', 'normal', ?, 'property_listing', '/properties', NOW())"
                );
                $stmt->execute([$tid, $userId, 'Your property listing is submitted and awaiting verification. It becomes visible to buyers once approved.', $newId]);
            } catch (\Throwable $e) {
                error_log('[MobileUserApiController::createOwnerListing] tracking dispatch failed: ' . $e->getMessage());
            }

            echo json_encode([
                'success' => true,
                'message' => 'Property submitted for verification. It becomes visible to buyers once approved.',
                'data' => ['id' => $newId],
            ]);
        } catch (\Throwable $e) {
            error_log('[MobileUserApiController::createOwnerListing] ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to submit property']);
        }
    }

    /**
     * Edit one of my owner listings. Any content edit sends the listing
     * back to 'pending' for re-verification (admin desk sees it in the
     * queue again) — buyers never see unreviewed changes.
     * PUT /user/owner-listings/{id}
     */
    public function updateOwnerListing($id)
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                $this->jsonError('Unauthorized', 401);
                return;
            }
            $input = json_decode((string)(file_get_contents('php://input') ?: ''), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $tid = (int)$this->tenantId();
            if ($tid < 1) {
                $tid = 1;
            }
            $listingId = (int)$id;
            $ownStmt = $this->db->prepare("SELECT id, status FROM user_properties WHERE id = ? AND tenant_id = ? AND (user_id = ? OR posted_by = ?) LIMIT 1");
            $ownStmt->execute([$listingId, $tid, $userId, $userId]);
            $own = $ownStmt->fetch(PDO::FETCH_ASSOC);
            if (!$own) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Listing not found']);
                return;
            }
            $name = Security::sanitize(trim((string)($input['name'] ?? '')));
            if ($name === '') {
                $this->jsonError('Listing title is required', 400);
                return;
            }
            $price = (float)($input['price'] ?? 0);
            if ($price <= 0) {
                $this->jsonError('A valid price is required', 400);
                return;
            }
            $type = (string)($input['property_type'] ?? 'plot');
            if (!in_array($type, ['plot', 'house', 'flat', 'shop', 'farmhouse', 'land', 'apartment', 'villa'], true)) {
                $type = 'plot';
            }
            $listingType = (string)($input['listing_type'] ?? 'sell');
            if (!in_array($listingType, ['sell', 'rent', 'lease'], true)) {
                $listingType = 'sell';
            }
            $newImage = $this->storeListingImage();
            $imageSql = $newImage !== null ? ', image = ?' : '';
            $upd = $this->db->prepare(
                "UPDATE user_properties SET name = ?, price = ?, property_type = ?, listing_type = ?,
                   location = ?, address = ?, area_sqft = ?, bedrooms = ?, bathrooms = ?,
                   furnished = ?, year_built = ?, description = ?, status = 'pending', updated_at = NOW(){$imageSql}
                 WHERE id = ? AND tenant_id = ?"
            );
            $updParams = [
                $name,
                $price,
                $type,
                $listingType,
                Security::sanitize((string)($input['location'] ?? '')),
                Security::sanitize((string)($input['address'] ?? '')),
                (int)($input['area_sqft'] ?? 0),
                (int)($input['bedrooms'] ?? 0),
                (int)($input['bathrooms'] ?? 0),
                Security::sanitize((string)($input['furnished'] ?? 'unfurnished')),
                ($yb = (int)($input['year_built'] ?? 0)) > 0 ? $yb : null,
                Security::sanitize((string)($input['description'] ?? '')),
            ];
            if ($newImage !== null) {
                $updParams[] = $newImage;
            }
            $updParams[] = $listingId;
            $updParams[] = $tid;
            $upd->execute($updParams);

            // Admins get the re-verification in their queue notifications.
            try {
                $nStmt = $this->db->prepare(
                    "INSERT INTO notifications (tenant_id, user_id, type, title, message, recipient_type, priority, related_id, related_type, action_url, created_at)
                     SELECT ?, u.id, 'property_listing_edited', 'Owner listing edited — re-verify', ?, 'admin', 'normal', ?, 'property_listing', '/admin/user-properties', NOW()
                     FROM users u
                     WHERE u.tenant_id = ? AND u.status = 'active' AND u.role IN ('admin', 'super_admin')"
                );
                $nStmt->execute([$tid, $name . ' was edited by its owner and needs re-verification before buyers see the changes.', $listingId, $tid]);
            } catch (\Throwable $e) {
                error_log('[updateOwnerListing] notify failed: ' . $e->getMessage());
            }

            $this->jsonResponse([
                'success' => true,
                'message' => 'Listing updated and sent for re-verification. It becomes visible again once approved.',
                'data' => ['id' => $listingId, 'status' => 'pending'],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Update Owner Listing');
        }
    }

    /**
     * Delete one of my owner listings (owner-scoped). Attached boost
     * orders go with it; inquiry/chat history rows are kept as records.
     * DELETE /user/owner-listings/{id}
     */
    public function deleteOwnerListing($id)
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                $this->jsonError('Unauthorized', 401);
                return;
            }
            $tid = (int)$this->tenantId();
            if ($tid < 1) {
                $tid = 1;
            }
            $listingId = (int)$id;
            $ownStmt = $this->db->prepare("SELECT id FROM user_properties WHERE id = ? AND tenant_id = ? AND (user_id = ? OR posted_by = ?) LIMIT 1");
            $ownStmt->execute([$listingId, $tid, $userId, $userId]);
            if (!$ownStmt->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Listing not found']);
                return;
            }
            $this->db->beginTransaction();
            try {
                $this->db->prepare("DELETE FROM property_boost_orders WHERE property_id = ? AND tenant_id = ?")->execute([$listingId, $tid]);
                $this->db->prepare("DELETE FROM user_properties WHERE id = ? AND tenant_id = ?")->execute([$listingId, $tid]);
                $this->db->commit();
            } catch (\Throwable $e) {
                $this->db->rollBack();
                throw $e;
            }
            $this->jsonResponse(['success' => true, 'message' => 'Listing deleted']);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Delete Owner Listing');
        }
    }

    /**
     * Public feed of direct-from-owner verified listings. Matches the shape
     * the mobile marketplace consumes (company rows get the same keys plus
     * source='company' vs 'user').
     */
    public function getOwnerListings()
    {
        $this->setCorsHeaders();
        try {
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
            $offset = ($page - 1) * $limit;

            $where = ["status IN ('verified','approved')"];
            $params = [];
            if (!empty($_GET['property_type']) && $_GET['property_type'] !== 'all') {
                $where[] = 'property_type = ?'; $params[] = (string)$_GET['property_type'];
            }
            if (!empty($_GET['listing_type']) && $_GET['listing_type'] !== 'all') {
                $where[] = 'listing_type = ?'; $params[] = (string)$_GET['listing_type'];
            }
            if (!empty($_GET['location'])) {
                $where[] = '(location LIKE ? OR name LIKE ?)';
                $params[] = '%' . $_GET['location'] . '%'; $params[] = '%' . $_GET['location'] . '%';
            }
            $whereSql = implode(' AND ', $where);

            $count = $this->db->prepare("SELECT COUNT(*) FROM user_properties WHERE $whereSql");
            $count->execute($params);
            $total = (int)$count->fetchColumn();

            $sql = "SELECT id, name AS title, price, area_sqft, bedrooms, bathrooms, furnished,
                           year_built, property_type, listing_type, location, address, description,
                           image AS main_image, is_featured, is_urgent, created_at
                    FROM user_properties
                    WHERE $whereSql
                    ORDER BY is_featured DESC, created_at DESC
                    LIMIT $limit OFFSET $offset";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $properties = array_map(fn($r) => $this->mapOwnerListing($r), $rows);

            echo json_encode([
                'success' => true,
                'data' => [
                    'properties' => $properties,
                    'pagination' => [
                        'current_page' => $page,
                        'per_page' => $limit,
                        'total_pages' => (int)ceil($total / $limit),
                        'total_count' => $total,
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            error_log('[MobileUserApiController::getOwnerListings] ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to load listings']);
        }
    }

    public function getOwnerListingDetail($id = null)
    {
        $this->setCorsHeaders();
        try {
            $listingId = (int)$id;
            if ($listingId <= 0) { $this->jsonError('Invalid listing id', 400); return; }

            $tid = $this->tenantId();
            $sql = "SELECT id, name AS title, price, area_sqft, bedrooms, bathrooms, furnished,
                           year_built, property_type, listing_type, location, address, description,
                           image AS main_image, is_featured, is_urgent, created_at, phone, user_id
                    FROM user_properties
                    WHERE id = ? AND status IN ('verified','approved')";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$listingId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) { $this->jsonError('Listing not found or pending verification', 404); return; }

            $row['masked_phone'] = $this->maskPhone((string)($row['phone'] ?? ''));
            unset($row['phone'], $row['user_id']);

            echo json_encode(['success' => true, 'data' => $this->mapOwnerListing($row)]);
        } catch (\Throwable $e) {
            error_log('[MobileUserApiController::getOwnerListingDetail] ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to load listing']);
        }
    }

    /** Map a user_properties row to the app's company-listing shape. */
    private function mapOwnerListing(array $r): array
    {
        return [
            'id' => (int)$r['id'],
            'title' => (string)$r['title'],
            'price' => (string)($r['price'] ?? '0'),
            'city' => (string)($r['location'] ?? ''),
            'state' => '',
            'bedrooms' => (int)($r['bedrooms'] ?? 0),
            'bathrooms' => (int)($r['bathrooms'] ?? 0),
            'area_sqft' => (string)($r['area_sqft'] ?? '0'),
            'featured' => (int)($r['is_featured'] ?? 0),
            'created_at' => (string)($r['created_at'] ?? ''),
            'property_type' => (string)($r['property_type'] ?? ''),
            'main_image' => $this->absolutizeImg((string)($r['main_image'] ?? 'assets/images/placeholder/property.svg')),
            // owner-listing extras
            'source' => 'user',
            'listing_type' => (string)($r['listing_type'] ?? 'sell'),
            'furnished' => (string)($r['furnished'] ?? 'unfurnished'),
            'year_built' => (int)($r['year_built'] ?? 0),
            'description' => (string)($r['description'] ?? ''),
            'address' => (string)($r['address'] ?? ''),
            'is_urgent' => (int)($r['is_urgent'] ?? 0),
            'masked_phone' => $r['masked_phone'] ?? null,
        ];
    }

    private function absolutizeImg(string $url): string
    {
        if ($url === '') return '';
        if (preg_match('#^https?://#i', $url)) return $url;
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $proto = $isHttps ? 'https' : 'http';
        // Subpath prefix is fixed at /apsdreamhome (matches APP_URL default)
        return $proto . '://' . $host . '/apsdreamhome/' . ltrim($url, '/');
    }

    private function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);
        if (strlen($digits) < 4) return 'XXXX';
        return substr($digits, 0, 2) . str_repeat('*', max(strlen($digits) - 4, 4)) . substr($digits, -2);
    }

    /**
     * Allow a user who registered without a referral (or under company root APS0001)
     * to claim/update their sponsor referral code once.
     */
    public function claimSponsor()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                $this->jsonError('Unauthorized', 401);
            }

            $raw = json_decode(file_get_contents('php://input'), true);
            $code = trim((string)($raw['referral_code'] ?? $raw['sponsor_code'] ?? $_POST['referral_code'] ?? ''));
            if ($code === '') {
                $this->jsonError('Referral code is required', 422);
            }

            $userStmt = $this->db->prepare("SELECT id, role, referred_by FROM users WHERE id = ? LIMIT 1");
            $userStmt->execute([$userId]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);
            if (!$user) {
                $this->jsonError('User not found', 404);
            }

            $rootStmt = $this->db->prepare("SELECT id FROM users WHERE referral_code = 'APS0001' OR email = 'company@apsdreamhome.com' ORDER BY id ASC LIMIT 1");
            $rootStmt->execute();
            $rootId = (int)($rootStmt->fetchColumn() ?: 0);

            $currentSponsor = (int)($user['referred_by'] ?? 0);
            if ($currentSponsor > 0 && $currentSponsor !== $rootId) {
                $this->jsonError('Sponsor is already assigned and cannot be changed directly. Contact admin for changes.', 409);
            }

            $sponsorStmt = $this->db->prepare("SELECT id, name, referral_code FROM users WHERE referral_code = ? AND status = 'active' LIMIT 1");
            $sponsorStmt->execute([$code]);
            $sponsor = $sponsorStmt->fetch(PDO::FETCH_ASSOC);
            if (!$sponsor) {
                $this->jsonError('Invalid or inactive referral code', 404);
            }
            if ((int)$sponsor['id'] === $userId) {
                $this->jsonError('You cannot use your own referral code', 422);
            }

            // Cycle guard: the claimed sponsor must not already sit below
            // this user, otherwise the referral tree becomes a loop.
            $cursor = (int)$sponsor['id'];
            $seen = [];
            $upStmt = $this->db->prepare("SELECT referred_by FROM users WHERE id = ? LIMIT 1");
            for ($i = 0; $i < 100 && $cursor > 0; $i++) {
                if ($cursor === $userId) {
                    $this->jsonError('This would create a referral cycle', 422);
                }
                if (isset($seen[$cursor])) {
                    break;
                }
                $seen[$cursor] = true;
                $upStmt->execute([$cursor]);
                $cursor = (int)($upStmt->fetchColumn() ?: 0);
            }

            $this->db->prepare("UPDATE users SET referred_by = ?, updated_at = NOW() WHERE id = ?")
                ->execute([(int)$sponsor['id'], $userId]);
            try {
                $this->db->prepare("UPDATE associate_profiles SET sponsor_id = ? WHERE user_id = ?")
                    ->execute([(int)$sponsor['id'], $userId]);
            } catch (\Throwable $e) {
                // Non-associate users may not have an associate_profiles row
            }
            try {
                // Keep the MLM mirror in step - the ownership service reads
                // it as a fallback for older accounts.
                $this->db->prepare("UPDATE mlm_profiles SET sponsor_user_id = ?, updated_at = NOW() WHERE user_id = ?")
                    ->execute([(int)$sponsor['id'], $userId]);
            } catch (\Throwable $e) {
                error_log('claimSponsor mlm_profiles sync: ' . $e->getMessage());
            }
            try {
                $this->db->prepare(
                    "INSERT INTO audit_logs
                       (tenant_id, user_id, user_role, action, action_type, entity_type, entity_id,
                        description, old_values, new_values, ip_address, created_at)
                     VALUES (?, ?, ?, 'sponsor_claimed', 'update', 'user', ?, ?, ?, ?, ?, NOW())"
                )->execute([
                    (int)$this->tenantId(),
                    $userId,
                    (string)($user['role'] ?? 'customer'),
                    $userId,
                    'Sponsor claimed from company root',
                    json_encode(['referred_by' => $currentSponsor]),
                    json_encode([
                        'referred_by' => (int)$sponsor['id'],
                        'referral_code' => $sponsor['referral_code'],
                    ]),
                    $_SERVER['REMOTE_ADDR'] ?? null,
                ]);
            } catch (\Throwable $e) {
                error_log('claimSponsor audit log: ' . $e->getMessage());
            }

            $this->jsonResponse([
                'success' => true,
                'message' => 'Sponsor updated successfully',
                'data' => [
                    'sponsor_id' => (int)$sponsor['id'],
                    'sponsor_name' => $sponsor['name'],
                    'sponsor_referral_code' => $sponsor['referral_code'],
                ],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Claim Sponsor API error');
        }
    }

    protected function jsonError(string $message, int $status = 400): void {
        http_response_code($status);
        echo json_encode(['success' => false, 'error' => $message]);
        exit;
    }

    public function jsonResponse($data, int $status = 200): void {
        http_response_code($status);
        echo json_encode($data);
    }

    // ================= NEWS & UPDATES (public + user submissions) =================

    /**
     * GET /api/v2/mobile/user/reviews/eligibility
     * Buyer-gated review form data: can_review (purchase evidence -
     * buyer-level gate, the schema has no review->purchased-unit link),
     * active property choices and the caller's own reviews.
     */
    public function reviewEligibility()
    {
        $this->setCorsHeaders();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            $pdo = \App\Core\Database\Database::getInstance()->getConnection();
            $svc = new \App\Services\ReviewService();
            $properties = $pdo->query("SELECT id, title, location FROM properties WHERE status = 'active' ORDER BY title ASC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $mineStmt = $pdo->prepare(
                "SELECT id, property_id, rating, review_text, image_path, anonymous, status, admin_response, created_at
                 FROM property_reviews WHERE customer_id = ? ORDER BY created_at DESC LIMIT 50"
            );
            $mineStmt->execute([$userId]);
            $mine = [];
            foreach ($mineStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
                $mine[] = [
                    'id' => (int)$r['id'],
                    'property_id' => (int)$r['property_id'],
                    'rating' => (int)$r['rating'],
                    'review_text' => (string)($r['review_text'] ?? ''),
                    'image_url' => !empty($r['image_path']) ? (defined('BASE_URL') ? BASE_URL : '') . '/' . ltrim((string)$r['image_path'], '/') : null,
                    'anonymous' => (bool)$r['anonymous'],
                    'status' => (string)($r['status'] ?? ''),
                    'admin_response' => (string)($r['admin_response'] ?? ''),
                    'created_at' => $r['created_at'] ?? null,
                ];
            }
            echo json_encode([
                'success' => true,
                'data' => [
                    'can_review' => $svc->hasPurchased($userId),
                    'properties' => $properties,
                    'mine' => $mine,
                ],
            ]);
        } catch (\Throwable $e) {
            error_log('[MobileUserApiController::reviewEligibility] ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to load review data']);
        }
    }

    /**
     * POST /api/v2/mobile/user/reviews
     * Body: {property_id, rating 1-5, content, anonymous?}
     * Mirrors the website rule: logged-in + purchase evidence required;
     * review lands as 'pending' for the admin moderation desk.
     */
    public function createReview()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            [$validated, $errors] = $this->validateInput($input, [
                'property_id' => 'required|integer',
                'rating' => 'required|integer',
                'content' => 'required|string|max:2000',
            ]);
            if (!empty($errors)) {
                $this->validationError($errors);
            }
            $rating = (int)$validated['rating'];
            if ($rating < 1 || $rating > 5) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Rating 1 se 5 ke beech honi chahiye']);
                return;
            }
            $pdo = \App\Core\Database\Database::getInstance()->getConnection();
            $propStmt = $pdo->prepare("SELECT id FROM properties WHERE id = ? AND status = 'active' LIMIT 1");
            $propStmt->execute([(int)$validated['property_id']]);
            if (!$propStmt->fetchColumn()) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Property active listing me nahi hai']);
                return;
            }
            // Duplicate pre-check BEFORE any photo move (2026-12-17):
            // previously a repeat submit uploaded the photo first, then
            // hit the unique key and orphaned the file on disk.
            $dupStmt = $pdo->prepare("SELECT id FROM property_reviews WHERE customer_id = ? AND property_id = ? LIMIT 1");
            $dupStmt->execute([$userId, (int)$validated['property_id']]);
            if ($dupStmt->fetchColumn()) {
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => 'Aap is property par pehle hi review de chuke hain - ek review per property.']);
                return;
            }
            $svc = new \App\Services\ReviewService();
            if (!$svc->hasPurchased($userId)) {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'error' => 'Reviews sirf buyers ke liye hain - aapke account par koi booking nahi mili.',
                ]);
                return;
            }
            // Optional photo (multipart field `image`) - same validation
            // pattern as the avatar upload; stored under uploads/reviews/.
            $imagePath = null;
            if (isset($_FILES['image']) && is_array($_FILES['image'])) {
                $result = \UploadValidator::validate($_FILES['image'], [
                    'types' => [
                        'mime' => ['image/jpeg', 'image/png', 'image/webp'],
                        'ext' => ['jpg', 'jpeg', 'png', 'webp'],
                    ],
                    'max_size' => 5,
                ]);
                if (!$result['valid']) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => $result['error']]);
                    return;
                }
                $uploadDir = 'uploads/reviews/' . $userId . '/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $filename = time() . '_' . $result['sanitized_name'];
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => 'Failed to store review photo']);
                    return;
                }
                $imagePath = $uploadDir . $filename;
            }
            try {
                $id = $svc->createReview([
                    'customer_id' => $userId,
                    'property_id' => (int)$validated['property_id'],
                    'rating' => $rating,
                    'review_text' => trim((string)$validated['content']),
                    'anonymous' => !empty($input['anonymous']),
                ]);
            } catch (\Throwable $e) {
                if (stripos($e->getMessage(), '1062') !== false || stripos($e->getMessage(), 'Duplicate entry') !== false) {
                    // Race between pre-check and insert: remove the photo
                    // that was already moved so no orphan file lingers.
                    if ($imagePath !== null && is_file($imagePath)) {
                        @unlink($imagePath);
                    }
                    http_response_code(409);
                    echo json_encode(['success' => false, 'error' => 'Aap is property par pehle hi review de chuke hain - ek review per property.']);
                    return;
                }
                throw $e;
            }
            if ($imagePath !== null) {
                $pdo->prepare("UPDATE property_reviews SET image_path = ? WHERE id = ?")->execute([$imagePath, $id]);
            }
            echo json_encode([
                'success' => true,
                'review_id' => $id,
                'status' => 'pending',
                'has_image' => $imagePath !== null,
                'message' => 'Thank you! Review moderation ke baad publish hogi.',
            ]);
        } catch (\Throwable $e) {
            error_log('[MobileUserApiController::createReview] ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to submit review']);
        }
    }

    /**
     * GET /api/v2/mobile/news
     * Published news for the app's News & Updates page (admin-published
     * + externally fetched items; user submissions stay 'draft' until
     * the admin News Feed Manager publishes them).
     */
    public function getNews()
    {
        $this->setCorsHeaders();
        try {
            $pdo = \App\Core\Database\Database::getInstance()->getConnection();
            $tid = (int)\App\Core\Middleware\TenantContext::getId();
            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $stmt = $pdo->prepare(
                "SELECT id, title, category, date, summary, image, views, featured,
                        source_name, source_url, published_at, created_at
                 FROM news
                 WHERE status = 'published'{$tidSql}
                 ORDER BY featured DESC, COALESCE(published_at, created_at) DESC
                 LIMIT 50"
            );
            $stmt->execute($tid > 1 ? [$tid] : []);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$row) {
                if (!empty($row['image'])) {
                    $row['image'] = str_starts_with((string)$row['image'], 'http')
                        ? $row['image']
                        : (defined('BASE_URL') ? BASE_URL : '') . '/' . ltrim($row['image'], '/');
                }
                $row['views'] = (int)($row['views'] ?? 0);
            }
            echo json_encode(['success' => true, 'data' => $rows]);
        } catch (\Throwable $e) {
            error_log('[MobileUserApiController::getNews] ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to load news']);
        }
    }

    /**
     * POST /api/v2/mobile/news/{id}/view
     * Increments the views counter (POST because GET must never mutate).
     */
    public function recordNewsView($id = null)
    {
        $this->setCorsHeaders();
        try {
            $pdo = \App\Core\Database\Database::getInstance()->getConnection();
            $tid = (int)\App\Core\Middleware\TenantContext::getId();
            $stmt = $pdo->prepare("UPDATE news SET views = views + 1 WHERE id = ? AND status = 'published'" . ($tid > 1 ? ' AND tenant_id = ?' : ''));
            $stmt->execute($tid > 1 ? [(int)$id, $tid] : [(int)$id]);
            echo json_encode(['success' => true, 'counted' => $stmt->rowCount() === 1]);
        } catch (\Throwable $e) {
            error_log('[MobileUserApiController::recordNewsView] ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to record view']);
        }
    }

    /**
     * POST /api/v2/mobile/user/news
     * Body: {title, category?, content, summary?, image?}
     * Logged-in users may submit news; it is stored as 'draft' with
     * author_id = the caller and appears publicly only after the admin
     * News Feed Manager publishes it.
     */
    public function submitNews()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            [$validated, $errors] = $this->validateInput($input, [
                'title' => 'required|string|max:255',
                'content' => 'required|string|max:20000',
                'category' => 'nullable|string|max:100',
                'summary' => 'nullable|string|max:1000',
                'image' => 'nullable|string|max:255',
            ]);
            if (!empty($errors)) {
                $this->validationError($errors);
            }
            $pdo = \App\Core\Database\Database::getInstance()->getConnection();
            $tid = (int)\App\Core\Middleware\TenantContext::getId();
            $stmt = $pdo->prepare(
                "INSERT INTO news (tenant_id, title, category, date, summary, image, content, status, author_id, created_at, updated_at)
                 VALUES (?, ?, ?, CURDATE(), ?, ?, ?, 'draft', ?, NOW(), NOW())"
            );
            $stmt->execute([
                $tid,
                trim((string)$validated['title']),
                trim((string)($validated['category'] ?? '')) ?: 'General',
                trim((string)($validated['summary'] ?? '')),
                trim((string)($validated['image'] ?? '')) ?: null,
                (string)$validated['content'],
                $userId,
            ]);
            echo json_encode([
                'success' => true,
                'news_id' => (int)$pdo->lastInsertId(),
                'status' => 'draft',
                'message' => 'News submitted for review. Admin approve karne par publish hogi.',
            ]);
        } catch (\Throwable $e) {
            error_log('[MobileUserApiController::submitNews] ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to submit news']);
        }
    }

    /**
     * POST /api/v2/mobile/user/blog
     * Body: {title, content, excerpt?, category?}
     * Any logged-in user may write a blog post; it is stored as 'draft'
     * with author_id = the caller and published only by the admin Blogs
     * Manager (/admin/blog). Slug is unique (title slug + id suffix).
     */
    public function submitBlogPost()
    {
        $this->setCorsHeaders();
        try {
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required']);
                return;
            }
            [$validated, $errors] = $this->validateInput($input, [
                'title' => 'required|string|max:255',
                'content' => 'required|string|max:50000',
                'excerpt' => 'nullable|string|max:500',
                'category' => 'nullable|string|max:100',
            ]);
            if (!empty($errors)) {
                $this->validationError($errors);
            }
            $pdo = \App\Core\Database\Database::getInstance()->getConnection();
            $tid = (int)\App\Core\Middleware\TenantContext::getId();
            $title = trim((string)$validated['title']);
            $baseSlug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $title), '-'));
            if ($baseSlug === '') {
                $baseSlug = 'post';
            }
            $slug = $baseSlug;
            $suffix = 0;
            $exists = $pdo->prepare("SELECT id FROM blog_posts WHERE slug = ? LIMIT 1");
            while (true) {
                $exists->execute([$slug]);
                if (!$exists->fetchColumn()) {
                    break;
                }
                $suffix++;
                $slug = $baseSlug . '-' . $suffix;
            }
            $content = (string)$validated['content'];
            $excerpt = trim((string)($validated['excerpt'] ?? ''));
            if ($excerpt === '') {
                $plain = trim(preg_replace('/\s+/', ' ', strip_tags($content)));
                $excerpt = mb_substr($plain, 0, 200);
            }
            $stmt = $pdo->prepare(
                "INSERT INTO blog_posts (tenant_id, title, slug, content, excerpt, category, author_id, status, views, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'draft', 0, NOW(), NOW())"
            );
            $stmt->execute([
                $tid,
                $title,
                $slug,
                $content,
                mb_substr($excerpt, 0, 500),
                trim((string)($validated['category'] ?? '')) ?: null,
                $userId,
            ]);
            echo json_encode([
                'success' => true,
                'blog_id' => (int)$pdo->lastInsertId(),
                'slug' => $slug,
                'status' => 'draft',
                'message' => 'Blog submitted for review. Admin approve karne par publish hogi.',
            ]);
        } catch (\Throwable $e) {
            error_log('[MobileUserApiController::submitBlogPost] ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to submit blog post']);
        }
    }

    // ============================================================
    // Customer dues (property tax + society maintenance) - read-only
    // Mirrors the web truth: Front\PropertyTaxController::myDues() and
    // Front\CustomerInsightsController::societyDues().
    // ============================================================

    /**
     * GET /api/v2/mobile/customer/tax-dues
     *
     * The caller's own property tax assessments and payments with
     * assessed / paid / outstanding totals. SELECT only, no writes.
     *
     * property_tax_assessments has no customer_id: ownership is proven via
     * plot_bookings / bookings / plots.customer_id against property_id
     * (same EXISTS clauses as the web page). Payments carry customer_id
     * and booking_id directly.
     */
    public function getTaxDues() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $tid = (int)$this->tenantId();

            $tenantWhereA = '';
            $tenantParamsA = [];
            if ($tid > 1) {
                $tenantWhereA = ' AND a.tenant_id = ?';
                $tenantParamsA = [$tid];
            }
            $assessments = $this->db->fetchAll(
                "SELECT a.id, a.property_id, a.assessment_year, a.property_type,
                        a.built_up_area_sqft, a.land_area_sqft, a.tax_rate_applied,
                        a.annual_tax_amount, a.rebate_amount, a.penalty_amount,
                        a.total_due, a.paid_amount, a.balance_due, a.status,
                        a.due_date, a.paid_at, a.payment_ref,
                        p.plot_number, p.block, c.name AS colony_name
                 FROM property_tax_assessments a
                 LEFT JOIN plots p ON p.id = a.property_id
                 LEFT JOIN colonies c ON c.id = p.colony_id
                 WHERE 1 = 1{$tenantWhereA}
                   AND (
                        EXISTS (
                            SELECT 1 FROM plot_bookings pb
                            WHERE pb.plot_id = a.property_id
                              AND (pb.customer_id = ? OR pb.user_id = ?)
                        )
                        OR EXISTS (
                            SELECT 1 FROM bookings b
                            WHERE b.plot_id = a.property_id
                              AND (b.customer_id = ? OR b.user_id = ?)
                        )
                        OR EXISTS (
                            SELECT 1 FROM plots p2
                            WHERE p2.id = a.property_id
                              AND p2.customer_id = ?
                        )
                   )
                 ORDER BY a.assessment_year DESC, a.due_date ASC, a.id DESC",
                array_merge($tenantParamsA, [$userId, $userId, $userId, $userId, $userId])
            ) ?: [];

            $tenantWhereP = '';
            $tenantParamsP = [];
            if ($tid > 1) {
                $tenantWhereP = ' AND pp.tenant_id = ?';
                $tenantParamsP = [$tid];
            }
            $payments = $this->db->fetchAll(
                "SELECT pp.id, pp.tax_master_id, pp.plot_id, pp.booking_id,
                        pp.payment_date, pp.payment_mode,
                        pp.base_tax_paid, pp.penalty_paid, pp.interest_paid,
                        pp.rebate_availed, pp.total_paid,
                        pp.receipt_number, pp.receipt_date, pp.status,
                        p.plot_number, p.block, c.name AS colony_name,
                        tm.assessment_year AS master_assessment_year,
                        tm.tax_type AS master_tax_type,
                        tm.net_tax_amount AS master_net_tax_amount
                 FROM property_tax_payments pp
                 LEFT JOIN property_tax_master tm ON tm.id = pp.tax_master_id
                 LEFT JOIN plots p ON p.id = pp.plot_id
                 LEFT JOIN colonies c ON c.id = p.colony_id
                 WHERE 1 = 1{$tenantWhereP}
                   AND (
                        pp.customer_id = ?
                        OR EXISTS (
                            SELECT 1 FROM plot_bookings pb
                            WHERE pb.id = pp.booking_id
                              AND (pb.customer_id = ? OR pb.user_id = ?)
                        )
                   )
                 ORDER BY pp.payment_date DESC, pp.id DESC",
                array_merge($tenantParamsP, [$userId, $userId, $userId])
            ) ?: [];

            // Totals are footed from the rows actually displayed, exactly
            // like the web desk (assessments carry paid_amount/balance_due).
            $totalAssessed = 0.00;
            $totalPaid = 0.00;
            $totalOutstanding = 0.00;
            foreach ($assessments as $a) {
                $totalAssessed += (float)($a['total_due'] ?? 0);
                $totalPaid += (float)($a['paid_amount'] ?? 0);
                $totalOutstanding += (float)($a['balance_due'] ?? 0);
            }

            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'assessments' => $assessments,
                    'payments' => $payments,
                    'totals' => [
                        'assessed' => round($totalAssessed, 2),
                        'paid' => round($totalPaid, 2),
                        'outstanding' => round($totalOutstanding, 2),
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Tax Dues');
        }
    }

    /**
     * GET /api/v2/mobile/customer/society-dues
     *
     * The caller's society maintenance dues (last 36 bills) with
     * outstanding / paid totals. SELECT only, no writes; billing and
     * payment recording happen in the existing web/admin flows.
     */
    public function getSocietyDues() {
        $this->setCorsHeaders();
        $this->requireAuth();
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' AND d.tenant_id = ?' : '';
            $params = [$userId];
            if ($tid > 1) {
                $params[] = $tid;
            }

            $dues = $this->db->fetchAll(
                "SELECT d.bill_month, d.bill_year, d.base_amount, d.water_charges, d.security_charges,
                        d.other_charges, d.total_due, d.paid_amount, d.status, d.due_date, d.paid_at,
                        c.name AS colony_name
                 FROM maintenance_dues d
                 LEFT JOIN colonies c ON c.id = d.colony_id
                 WHERE d.customer_id = ?{$tidSql}
                 ORDER BY d.bill_year DESC, d.bill_month DESC LIMIT 36",
                $params
            ) ?: [];

            $totals = $this->db->fetchOne(
                "SELECT COALESCE(SUM(CASE WHEN status = 'pending' THEN total_due ELSE 0 END), 0) AS outstanding,
                        COALESCE(SUM(paid_amount), 0) AS paid_total
                 FROM maintenance_dues WHERE customer_id = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""),
                $params
            ) ?: [];

            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'dues' => $dues,
                    'totals' => [
                        'outstanding' => round((float)($totals['outstanding'] ?? 0), 2),
                        'paid_total' => round((float)($totals['paid_total'] ?? 0), 2),
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            $this->handleApiError($e, 'Society Dues');
        }
    }
}
