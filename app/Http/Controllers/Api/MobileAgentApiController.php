<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BaseController;
use App\Core\Middleware\TenantContext;
use App\Traits\TenantAwareTrait;

class MobileAgentApiController extends BaseController
{
    use TenantAwareTrait;

    /**
     * Mobile API authenticates with Bearer tokens, not session cookies.
     * Without this override, the global BaseController constructor would
     * reject every POST with 403 (invalid CSRF token) before dispatch.
     */
    protected function skipCsrfProtection(): bool
    {
        return true;
    }

    public function __construct()
    {
        parent::__construct();
    }

    public function analytics()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $tid] : [$userId];

            $stats = [];
            try {
                $stmt = $this->db->prepare("
                    SELECT 
                        COUNT(*) as total_leads,
                        SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted,
                        SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost
                    FROM leads WHERE assigned_to = ?{$tidSql}
                ");
                $stmt->execute($params);
                $stats = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log("Agent analytics error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $stats]);
        } catch (\Throwable $e) {
            error_log('MobileAgentApiController error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    public function bookings()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND pb.tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $tid] : [$userId];

            $bookings = [];
            try {
                $bpsTid = $tid > 1 ? " AND bps.tenant_id = {$tid}" : "";
                $stmt = $this->db->prepare("
                    SELECT pb.*, pl.plot_number,
                           pl.total_price as price,
                           c.name as location,
                           COALESCE(SUM(CASE WHEN bps.status = 'paid' THEN bps.amount ELSE 0 END), 0) as total_collected,
                           COALESCE(SUM(CASE WHEN bps.status IN ('pending','partial','overdue') THEN bps.amount ELSE 0 END), 0) as total_pending,
                           COUNT(CASE WHEN bps.status IN ('pending','partial','overdue') AND bps.due_date < CURDATE() THEN 1 END) as overdue_count,
                           MIN(CASE WHEN bps.status IN ('pending','partial','overdue') THEN bps.due_date END) as next_due_date
                    FROM plot_bookings pb
                    LEFT JOIN plots pl ON pl.id = pb.plot_id
                    LEFT JOIN colonies c ON c.id = pl.colony_id
                    LEFT JOIN booking_payment_schedules bps ON bps.booking_id = pb.id{$bpsTid}
                    WHERE pb.associate_id = ?{$tidSql}
                    GROUP BY pb.id
                    ORDER BY pb.created_at DESC
                ");
                $stmt->execute($params);
                $bookings = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log("Agent bookings error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $bookings]);
        } catch (\Throwable $e) {
            error_log('MobileAgentApiController error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    public function commissions()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $tid] : [$userId];

            $commissions = [];
            try {
                $stmt = $this->db->prepare("
                    SELECT * FROM mlm_commission_ledger
                    WHERE beneficiary_user_id = ?{$tidSql}
                    ORDER BY created_at DESC
                ");
                $stmt->execute($params);
                $commissions = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log("Agent commissions error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $commissions]);
        } catch (\Throwable $e) {
            error_log('MobileAgentApiController error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    public function documents()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = (int)$this->tenantId();
            $documents = [];
            try {
                // Always tenant-scoped (previously tenant 1 listed rows
                // without the filter — cross-tenant leak by design).
                $stmt = $this->db->prepare("
                    SELECT * FROM documents
                    WHERE user_id = ? AND tenant_id = ?
                    ORDER BY uploaded_on DESC
                ");
                $stmt->execute([$userId, $tid]);
                $documents = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log("Agent documents error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $documents]);
        } catch (\Throwable $e) {
            error_log("Agent documents failed: " . $e->getMessage());
            $this->jsonError('Server error', 500);
        }
    }

    /**
     * Agent document upload (mobile). Writes a `documents` row (the same
     * table documents() lists) scoped to the authenticated user + tenant.
     * File validation mirrors the customer locker rules: images/PDF only,
     * <=10MB, finfo MIME check via UploadValidator.
     */
    public function uploadDocument()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }
            // Agent-portal endpoint: staff roles only (a customer token
            // must not be able to mint entity_type='agent' documents).
            $role = (string)($GLOBALS['api_user_role'] ?? '');
            $roleOk = str_contains($role, 'agent') || str_contains($role, 'associate')
                || in_array($role, ['admin', 'super_admin', 'ceo', 'director', 'manager'], true);
            if (!$roleOk) {
                return $this->jsonError('Forbidden', 403);
            }
            if (!isset($_FILES['document']) || (($_FILES['document']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)) {
                return $this->jsonError('No document file uploaded', 400);
            }

            $file = $_FILES['document'];
            $allowedTypes = [
                'mime' => ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
                'ext'  => ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
            ];
            $validation = \UploadValidator::validate($file, ['types' => $allowedTypes, 'max_size' => 10]);
            if (!$validation['valid']) {
                return $this->jsonError($validation['error'] ?: 'Invalid file upload', 400);
            }
            $safeName = $validation['sanitized_name'] ?: (\UploadValidator::safeFilename($file['name'] ?? 'document'));
            // Unguessable stored name (mitigates predictable static URLs
            // until downloads move behind an authenticated controller).
            $safeName = preg_replace('/(\.[^.]+)$/', '_' . bin2hex(random_bytes(6)) . '$1', $safeName);

            $documentType = \App\Core\Security::sanitize($_POST['document_type'] ?? 'general');
            $allowedDocTypes = ['registry', 'payment_receipt', 'id_proof', 'agreement', 'receipt', 'contract', 'deed', 'general'];
            if (!in_array($documentType, $allowedDocTypes, true)) {
                $documentType = 'general';
            }

            // Stored OUTSIDE the webroot (storage/app) — served only via
            // the authenticated downloadDocument() below. Legacy rows
            // may still reference public uploads/ paths (read fallback).
            $storageDir = dirname(__DIR__, 4) . '/storage/app/agent_documents/' . $userId;
            if (!is_dir($storageDir)) {
                mkdir($storageDir, 0755, true);
            }
            $targetFile = $storageDir . '/' . $safeName;
            if (!move_uploaded_file($file['tmp_name'], $targetFile)) {
                return $this->jsonError('Failed to save document', 500);
            }
            $fileUrl = 'agent_documents/' . $userId . '/' . $safeName;

            $tid = (int)$this->tenantId();
            try {
                $stmt = $this->db->prepare(
                    "INSERT INTO documents (tenant_id, user_id, entity_type, type, document_type, url, verification_status, uploaded_on)
                     VALUES (?, ?, 'agent', ?, ?, ?, 'pending', NOW())"
                );
                $stmt->execute([$tid, $userId, $documentType, $documentType, $fileUrl]);
            } catch (\Throwable $e) {
                // No orphaned files on DB failure (file already moved).
                @unlink($targetFile);
                throw $e;
            }
            $newId = (int)$this->db->lastInsertId();

            $this->jsonResponse([
                'success' => true,
                'message' => 'Document uploaded successfully',
                'data' => ['id' => $newId, 'url' => $fileUrl, 'document_type' => $documentType],
            ]);
        } catch (\Throwable $e) {
            error_log("Agent document upload failed: " . $e->getMessage());
            $this->jsonError('Server error', 500);
        }
    }

    /**
     * Authenticated agent document download. Owner + tenant scoped;
     * serves the stored file only to its owner (staff roles as upload).
     * Replaces direct static-URL access to uploads/ (which had no auth).
     */
    public function downloadDocument($id)
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }
            $role = (string)($GLOBALS['api_user_role'] ?? '');
            $roleOk = str_contains($role, 'agent') || str_contains($role, 'associate')
                || in_array($role, ['admin', 'super_admin', 'ceo', 'director', 'manager'], true);
            if (!$roleOk) {
                return $this->jsonError('Forbidden', 403);
            }

            $tid = (int)$this->tenantId();
            $stmt = $this->db->prepare("SELECT url FROM documents WHERE id = ? AND user_id = ? AND tenant_id = ?");
            $stmt->execute([(int)$id, $userId, $tid]);
            $url = (string)($stmt->fetchColumn() ?: '');
            if ($url === '') {
                return $this->jsonError('Document not found', 404);
            }

            $relName = basename($url);
            $candidates = [
                realpath(dirname(__DIR__, 4) . '/storage/app/agent_documents/' . $userId),
                realpath('uploads/agent_documents/' . $userId),
            ];
            $fullPath = false;
            $baseDir = false;
            foreach ($candidates as $base) {
                if (!$base) continue;
                $candidate = realpath($base . '/' . $relName);
                if ($candidate && is_file($candidate) && !is_link($candidate)
                    && strpos($candidate, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) === 0) {
                    $fullPath = $candidate;
                    $baseDir = $base;
                    break;
                }
            }
            if (!$fullPath) {
                return $this->jsonError('Document file not found', 404);
            }

            $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
            $mimeMap = [
                'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png', 'webp' => 'image/webp',
                'pdf' => 'application/pdf',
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
            error_log("Agent document download failed: " . $e->getMessage());
            $this->jsonError('Server error', 500);
        }
    }

    public function followUps()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $tid] : [$userId];

            $followUps = [];
            try {
                $stmt = $this->db->prepare("
                    SELECT * FROM crm_tasks
                    WHERE assigned_to = ?{$tidSql}
                    AND status != 'completed'
                    ORDER BY due_date ASC
                ");
                $stmt->execute($params);
                $followUps = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log("Agent follow-ups error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $followUps]);
        } catch (\Throwable $e) {
            error_log('MobileAgentApiController error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    public function leads()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $tid] : [$userId];

            $leads = [];
            try {
                $stmt = $this->db->prepare("
                    SELECT l.*
                    FROM leads l
                    WHERE l.assigned_to = ?{$tidSql}
                    ORDER BY l.created_at DESC
                ");
                $stmt->execute($params);
                $leads = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log("Agent leads error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $leads]);
        } catch (\Throwable $e) {
            error_log('MobileAgentApiController error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    public function payouts()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $tid] : [$userId];

            $payouts = [];
            try {
                $stmt = $this->db->prepare("
                    SELECT * FROM payout_entries
                    WHERE beneficiary_user_id = ?{$tidSql}
                    ORDER BY created_at DESC
                ");
                $stmt->execute($params);
                $payouts = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log("Agent payouts error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $payouts]);
        } catch (\Throwable $e) {
            error_log('MobileAgentApiController error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    public function properties()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $tid] : [$userId];

            $properties = [];
            try {
                $stmt = $this->db->prepare("
                    SELECT p.*
                    FROM properties p
                    WHERE p.agent_id = ?{$tidSql} AND p.deleted_at IS NULL
                    ORDER BY p.created_at DESC
                ");
                $stmt->execute($params);
                $properties = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log("Agent properties error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $properties]);
        } catch (\Throwable $e) {
            error_log('MobileAgentApiController error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    public function siteVisits()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND sv.tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $userId, $tid] : [$userId, $userId];

            $visits = [];
            try {
                $stmt = $this->db->prepare("
                    SELECT sv.*,
                           COALESCE(NULLIF(sv.visitor_name, ''), l.name, u.name, 'Valued Visitor') as visitor_name,
                           COALESCE(NULLIF(sv.visitor_phone, ''), l.phone, u.phone, '') as visitor_phone,
                           COALESCE(l.name, NULLIF(sv.visitor_name, ''), 'Valued Visitor') as lead_name,
                           COALESCE(l.phone, NULLIF(sv.visitor_phone, ''), '') as lead_phone,
                           c.name as colony_name,
                           pl.plot_number,
                           CONCAT(sv.visit_date, ' ', COALESCE(sv.visit_time, '10:00:00')) as scheduled_at
                    FROM site_visits sv
                    LEFT JOIN colonies c ON c.id = sv.colony_id
                    LEFT JOIN plots pl ON pl.id = sv.plot_id
                    LEFT JOIN leads l ON l.id = sv.lead_id
                    LEFT JOIN users u ON u.id = sv.user_id
                    WHERE (sv.assigned_to = ? OR (sv.assigned_to IS NULL AND sv.agent_id = ?)){$tidSql}
                    ORDER BY sv.visit_date DESC, sv.visit_time DESC
                ");
                $stmt->execute($params);
                $visits = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log("Agent site visits error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $visits]);
        } catch (\Throwable $e) {
            error_log('MobileAgentApiController error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    public function myTeam()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $tid] : [$userId];

            $team = [];
            try {
                $stmt = $this->db->prepare("
                    SELECT u.id, u.name, u.email, u.phone, u.role, u.status,
                           u.mlm_rank as current_rank, u.created_at,
                           mnt.level as tree_level
                    FROM users u
                    INNER JOIN mlm_network_tree mnt ON mnt.associate_id = u.id
                    WHERE mnt.parent_id = ?{$tidSql}
                    ORDER BY u.created_at DESC
                ");
                $stmt->execute($params);
                $team = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log("Agent my team error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $team]);
        } catch (\Throwable $e) {
            error_log('MobileAgentApiController error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    public function rankProgress()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $tid] : [$userId];

            $progress = [];
            try {
                $stmt = $this->db->prepare("
                    SELECT u.mlm_rank as current_rank,
                           COALESCE((SELECT SUM(pb.total_plot_value)
                                     FROM plot_bookings pb
                                     WHERE pb.associate_id = u.id
                                       AND pb.status IN ('token_paid','agreement_signed','emi_active','partially_paid','fully_paid','registration_done')), 0) as current_gbv
                    FROM users u
                    WHERE u.id = ?
                ");
                $stmt->execute([$userId]);
                $progress = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];

                // Next rank = lowest min_qualifying_volume above current GBV
                if (!empty($progress)) {
                    $gbv = (float)($progress['current_gbv'] ?? 0);
                    $rstmt = $this->db->prepare("
                        SELECT rank_name, min_qualifying_volume
                        FROM mlm_rank_benefits
                        WHERE is_active = 1 AND min_qualifying_volume > ?
                        ORDER BY min_qualifying_volume ASC
                        LIMIT 1
                    ");
                    $rstmt->execute([$gbv]);
                    $next = $rstmt->fetch(\PDO::FETCH_ASSOC);
                    $progress['next_rank'] = $next['rank_name'] ?? null;
                    $progress['next_rank_gbv'] = $next['min_qualifying_volume'] ?? null;
                }
            } catch (\Throwable $e) {
                error_log("Agent rank progress error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $progress]);
        } catch (\Throwable $e) {
            error_log('MobileAgentApiController error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    public function associateBookings()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND pb.tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $tid] : [$userId];

            $bookings = [];
            try {
                $stmt = $this->db->prepare("
                    SELECT pb.*, pl.plot_number,
                           pl.total_price as price,
                           c.name as location,
                           pb.esign_status,
                           pb.esign_signed_at,
                           pb.nominee_name,
                           pb.nominee_relation,
                           COALESCE(SUM(CASE WHEN bps.status = 'paid' THEN bps.amount ELSE 0 END), 0) as total_collected,
                           COALESCE(SUM(CASE WHEN bps.status IN ('pending','partial','overdue') THEN bps.amount ELSE 0 END), 0) as total_pending,
                           COUNT(CASE WHEN bps.status IN ('pending','partial','overdue') AND bps.due_date < CURDATE() THEN 1 END) as overdue_count,
                           MIN(CASE WHEN bps.status IN ('pending','partial','overdue') THEN bps.due_date END) as next_due_date
                    FROM plot_bookings pb
                    LEFT JOIN plots pl ON pl.id = pb.plot_id
                    LEFT JOIN colonies c ON c.id = pl.colony_id
                    LEFT JOIN booking_payment_schedules bps ON bps.booking_id = pb.id AND (bps.tenant_id = pb.tenant_id OR {$tid} <= 1)
                    WHERE pb.associate_id = ?{$tidSql}
                    GROUP BY pb.id
                    ORDER BY pb.created_at DESC
                ");
                $stmt->execute($params);
                $bookings = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) {
                error_log("Associate bookings error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $bookings]);
        } catch (\Throwable $e) {
            error_log('MobileAgentApiController error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    public function associateEmiTracker()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }

            $tid = $this->tenantId();
            $tidSql = $tid > 1 ? " AND bps.tenant_id = ?" : "";
            $params = $tid > 1 ? [$userId, $tid] : [$userId];

            $emis = [];
            try {
                $stmt = $this->db->prepare("
                    SELECT bps.*, pb.booking_number, u.name as customer_name, pl.plot_number
                    FROM booking_payment_schedules bps
                    JOIN plot_bookings pb ON pb.id = bps.booking_id
                    LEFT JOIN users u ON u.id = pb.customer_id
                    JOIN plots pl ON pl.id = pb.plot_id
                    WHERE pb.associate_id = ?
                      AND bps.status IN ('pending', 'partial', 'overdue'){$tidSql}
                    ORDER BY bps.due_date ASC
                ");
                $stmt->execute($params);
                $emis = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
                // Surface overdue even when the stored status was never
                // flipped: past-due pending/partial rows ARE overdue.
                $today = date('Y-m-d');
                foreach ($emis as &$emi) {
                    if ((string)($emi['status'] ?? '') !== 'overdue'
                        && !empty($emi['due_date'])
                        && (string)$emi['due_date'] < $today) {
                        $emi['status'] = 'overdue';
                    }
                }
                unset($emi);
            } catch (\Throwable $e) {
                error_log("Associate EMI tracker error: " . $e->getMessage());
            }

            $this->jsonResponse(['success' => true, 'data' => $emis]);
        } catch (\Throwable $e) {
            error_log('MobileAgentApiController error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    public function offers()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }
            $offers = [];
            try {
                // NOTE: plot_bookings.associate_id stores users.id.
                $offers = (new \App\Services\AssociateOfferService())->visibleOffers($userId);
            } catch (\Throwable $e) {
                error_log("Agent offers error: " . $e->getMessage());
            }
            $this->jsonResponse(['success' => true, 'data' => $offers]);
        } catch (\Throwable $e) {
            error_log('MobileAgentApiController error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    public function salary()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }
            $data = ['is_salaried' => false, 'structure' => null, 'payroll' => null, 'history' => []];
            try {
                $svc = new \App\Services\SalariedAgentService();
                $structure = $svc->getSalaryStructure($userId);
                if ($structure) {
                    $data['is_salaried'] = true;
                    $data['structure'] = $structure;
                    $data['history'] = $svc->getSalaryHistory($userId);
                    $data['payroll'] = $svc->calculateMonthlyPayroll($userId, (int)date('n'), (int)date('Y'));
                }
            } catch (\Throwable $e) {
                error_log("Agent salary error: " . $e->getMessage());
            }
            $this->jsonResponse(['success' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            error_log('MobileAgentApiController error: ' . $e->getMessage());
            $this->jsonError('Server error. Please try again later.', 500);
        }
    }

    public function followUpComplete($id = 0)
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }
            $id = (int)$id;
            if ($id <= 0) {
                return $this->jsonError('Invalid follow-up id', 400);
            }
            $input = json_decode((string) file_get_contents('php://input'), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $notes = isset($input['notes']) ? trim(mb_substr((string)$input['notes'], 0, 2000)) : null;

            $stmt = $this->db->prepare("
                UPDATE crm_tasks
                SET status = 'completed', completed_at = NOW(),
                    completed_notes = COALESCE(?, completed_notes)
                WHERE id = ? AND assigned_to = ?
            ");
            $stmt->execute([$notes, $id, $userId]);
            if ($stmt->rowCount() < 1) {
                $check = $this->db->prepare("SELECT id, status FROM crm_tasks WHERE id = ? AND assigned_to = ? LIMIT 1");
                $check->execute([$id, $userId]);
                $row = $check->fetch(\PDO::FETCH_ASSOC);
                if (!$row) {
                    return $this->jsonError('Follow-up not found', 404);
                }
                return $this->jsonResponse(['success' => true, 'already_completed' => true]);
            }
            $this->jsonResponse(['success' => true]);
        } catch (\Throwable $e) {
            error_log('Agent followUpComplete error: ' . $e->getMessage());
            $this->jsonError('Server error', 500);
        }
    }

    public function followUpReschedule($id = 0)
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }
            $id = (int)$id;
            if ($id <= 0) {
                return $this->jsonError('Invalid follow-up id', 400);
            }
            $input = json_decode((string) file_get_contents('php://input'), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $dueDate = trim((string)($input['due_date'] ?? ''));
            $dueTime = trim((string)($input['due_time'] ?? ''));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
                return $this->jsonError('due_date must be YYYY-MM-DD', 400);
            }
            $dueTime = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $dueTime) ? substr($dueTime, 0, 8) : null;

            $stmt = $this->db->prepare("
                UPDATE crm_tasks
                SET due_date = ?, due_time = ?, status = 'pending'
                WHERE id = ? AND assigned_to = ?
            ");
            $stmt->execute([$dueDate, $dueTime, $id, $userId]);
            if ($stmt->rowCount() < 1) {
                $check = $this->db->prepare("SELECT id FROM crm_tasks WHERE id = ? AND assigned_to = ? LIMIT 1");
                $check->execute([$id, $userId]);
                if (!$check->fetch(\PDO::FETCH_ASSOC)) {
                    return $this->jsonError('Follow-up not found', 404);
                }
            }
            $this->jsonResponse(['success' => true, 'due_date' => $dueDate]);
        } catch (\Throwable $e) {
            error_log('Agent followUpReschedule error: ' . $e->getMessage());
            $this->jsonError('Server error', 500);
        }
    }

    /**
     * GET /api/v2/mobile/agent/lead-to-cash
     * Mirrors the web agent Lead-to-Cash funnel (Agent\LeadToCashController).
     */
    public function leadToCash()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }
            $tid = (int)$this->tenantId();
            $leadTid = $tid > 1 ? ' AND l.tenant_id = ?' : '';
            $lead2Tid = $tid > 1 ? ' AND l2.tenant_id = ?' : '';
            $scoped = [$userId];
            if ($tid > 1) {
                $scoped[] = $tid;
            }

            $funnel = $this->db->fetchOne(
                "SELECT
                    (SELECT COUNT(*) FROM leads l WHERE l.assigned_to = ? AND l.deleted_at IS NULL{$leadTid}) AS leads_total,
                    (SELECT COUNT(DISTINCT sv.lead_id) FROM site_visits sv JOIN leads l2 ON l2.id = sv.lead_id WHERE sv.lead_id IS NOT NULL AND l2.assigned_to = ? AND l2.deleted_at IS NULL{$lead2Tid}) AS leads_with_visit,
                    (SELECT COUNT(*) FROM leads l WHERE l.assigned_to = ? AND l.deleted_at IS NULL AND (l.is_converted = 1 OR l.converted_at IS NOT NULL){$leadTid}) AS leads_converted",
                array_merge($scoped, $scoped, $scoped)
            ) ?: [];

            $timing = $this->db->fetchOne(
                "SELECT
                    AVG(DATEDIFF(fv.first_at, l.created_at)) AS avg_days_to_visit,
                    COUNT(fv.first_at) AS visit_sample,
                    AVG(DATEDIFF(l.converted_at, l.created_at)) AS avg_days_to_convert,
                    COUNT(l.converted_at) AS convert_sample
                 FROM leads l
                 LEFT JOIN (
                    SELECT lead_id, MIN(created_at) AS first_at FROM site_visits WHERE lead_id IS NOT NULL GROUP BY lead_id
                 ) fv ON fv.lead_id = l.id
                 WHERE l.assigned_to = ? AND l.deleted_at IS NULL{$leadTid}",
                $scoped
            ) ?: [];

            $stuck = $this->db->fetchAll(
                "SELECT l.id, l.name, l.phone, l.status, l.created_at,
                        DATEDIFF(NOW(), l.created_at) AS age_days
                 FROM leads l
                 WHERE l.assigned_to = ? AND l.deleted_at IS NULL
                   AND l.status NOT IN ('closed_won','closed_lost','converted','not_interested')
                   AND (l.is_converted IS NULL OR l.is_converted = 0)
                   AND l.converted_at IS NULL
                   AND l.created_at < DATE_SUB(NOW(), INTERVAL 30 DAY){$leadTid}
                 ORDER BY l.created_at ASC
                 LIMIT 20",
                $scoped
            ) ?: [];

            $this->jsonResponse(['success' => true, 'data' => [
                'funnel' => $funnel,
                'timing' => $timing,
                'stuck' => $stuck,
            ]]);
        } catch (\Throwable $e) {
            error_log('Agent leadToCash error: ' . $e->getMessage());
            $this->jsonError('Server error', 500);
        }
    }

    /**
     * GET /api/v2/mobile/agent/heatmap
     * Mirrors the web agent Heatmap (Agent\HeatmapController): colony-wise
     * lead volume and conversion for the signed-in agent.
     */
    public function heatmap()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }
            $tid = (int)$this->tenantId();
            $tidSql = $tid > 1 ? ' AND l.tenant_id = ?' : '';
            $params = [$userId];
            if ($tid > 1) {
                $params[] = $tid;
            }
            $rows = $this->db->fetchAll(
                "SELECT l.colony_id, c.name AS colony_name,
                        COUNT(*) AS total,
                        SUM(CASE WHEN l.is_converted = 1 OR l.converted_at IS NOT NULL THEN 1 ELSE 0 END) AS converted
                 FROM leads l
                 LEFT JOIN colonies c ON c.id = l.colony_id
                 WHERE l.assigned_to = ? AND l.deleted_at IS NULL{$tidSql}
                 GROUP BY l.colony_id, c.name
                 ORDER BY converted DESC, total DESC",
                $params
            ) ?: [];
            $this->jsonResponse(['success' => true, 'data' => $rows]);
        } catch (\Throwable $e) {
            error_log('Agent heatmap error: ' . $e->getMessage());
            $this->jsonError('Server error', 500);
        }
    }

    /**
     * GET /api/v2/mobile/agent/commission-forecast
     * Mirrors the web agent Commissions page (Agent\AgentDashboardController::commissions),
     * including its honest month projection (labelled an estimate in the UI).
     */
    public function commissionForecast()
    {
        try {
            $userId = (int)($GLOBALS['api_user_id'] ?? 0);
            if (!$userId) {
                return $this->jsonError('Unauthorized', 401);
            }
            $tid = (int)$this->tenantId();
            // Allow-listed columns only (never ledger SELECT *).
            $commissions = $this->db->fetchAll(
                "SELECT id, commission_type, amount, status, level, period, created_at
                 FROM mlm_commission_ledger
                 WHERE beneficiary_user_id = ?
                 ORDER BY created_at DESC LIMIT 50",
                [$userId]
            ) ?: [];
            $total = (float)$this->db->fetchColumn(
                "SELECT COALESCE(SUM(amount), 0) FROM mlm_commission_ledger WHERE beneficiary_user_id = ?",
                [$userId]
            );

            $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $monthRow = $this->db->fetchOne(
                "SELECT COUNT(*) as c, COALESCE(SUM(amount),0) as s
                 FROM mlm_commission_ledger
                 WHERE beneficiary_user_id = ? AND status = 'approved'
                   AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE()){$tidSql}",
                $tid > 1 ? [$userId, $tid] : [$userId]
            ) ?: [];
            $monthCount = (int)($monthRow['c'] ?? 0);
            $monthSum = (float)($monthRow['s'] ?? 0);

            $this->jsonResponse(['success' => true, 'data' => [
                'commissions' => $commissions,
                'total_earned' => round($total, 2),
                'projection' => [
                    'month_count' => $monthCount,
                    'month_earned' => round($monthSum, 2),
                    'avg_per_row' => $monthCount > 0 ? round($monthSum / $monthCount, 2) : 0,
                    'two_more_est' => $monthCount > 0 ? round(($monthSum / $monthCount) * 2, 2) : 0,
                ],
            ]]);
        } catch (\Throwable $e) {
            error_log('Agent commissionForecast error: ' . $e->getMessage());
            $this->jsonError('Server error', 500);
        }
    }
}