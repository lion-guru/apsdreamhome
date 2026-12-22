<?php

namespace App\Http\Controllers\Associate;

use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;

/**
 * CustomerDocumentsController (associate) — locker documents of MY
 * customers only (owner decision 2026-12-08).
 *
 * Scope: customers who booked through me (plot_bookings.associate_id =
 * my legacy associate id or user id). Read-only list + download; the
 * customer keeps full ownership in their locker. Zero writes.
 */
class CustomerDocumentsController extends BaseController
{
    use TenantAwareTrait;

    private function requireAuth()
    {
        @session_start();
        if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['associate', 'senior_associate', 'associate_team_lead', 'agent', 'senior_agent'], true)) {
            $_SESSION['error'] = 'Please login as an associate to access this page';
            $this->redirect('/associate/login');
        }
    }

    /** @return int[] customer user ids linked to this associate */
    private function myCustomerIds(): array
    {
        $userId = (int) $_SESSION['user_id'];
        $associateIds = [$userId];
        try {
            $row = $this->db->fetchOne("SELECT id FROM associates WHERE user_id = ? LIMIT 1", [$userId]);
            if (!empty($row['id'])) {
                $associateIds[] = (int) $row['id'];
            }
        } catch (\Throwable $e) {
            error_log('Associate CustomerDocumentsController resolve: ' . $e->getMessage());
        }
        $associateIds = array_values(array_unique($associateIds));

        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? ' AND pb.tenant_id = ?' : '';
        $placeholders = implode(',', array_fill(0, count($associateIds), '?'));
        $params = $associateIds;
        if ($tid > 1) {
            $params[] = $tid;
        }
        try {
            $rows = $this->db->fetchAll(
                "SELECT DISTINCT pb.customer_id FROM plot_bookings pb
                 WHERE pb.associate_id IN ({$placeholders}) AND pb.customer_id IS NOT NULL AND pb.deleted_at IS NULL{$tidSql}",
                $params
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('Associate CustomerDocumentsController customers: ' . $e->getMessage());
            return [];
        }
        return array_map('intval', array_column($rows, 'customer_id'));
    }

    public function index()
    {
        $this->requireAuth();
        $customerIds = $this->myCustomerIds();
        $rows = [];
        if (!empty($customerIds)) {
            $tid = (int) TenantContext::getId();
            $tidSql = $tid > 1 ? ' AND ud.tenant_id = ?' : '';
            $placeholders = implode(',', array_fill(0, count($customerIds), '?'));
            $params = $customerIds;
            if ($tid > 1) {
                $params[] = $tid;
            }
            try {
                $rows = $this->db->fetchAll(
                    "SELECT ud.id, ud.document_type, ud.document_name, ud.tags, ud.verification_status, ud.created_at,
                            cu.name AS customer_name, cu.phone AS customer_phone
                     FROM user_documents ud
                     JOIN users cu ON cu.id = ud.user_id
                     WHERE ud.user_id IN ({$placeholders}){$tidSql}
                     ORDER BY ud.created_at DESC LIMIT 100",
                    $params
                ) ?: [];
            } catch (\Throwable $e) {
                error_log('Associate CustomerDocumentsController::index: ' . $e->getMessage());
            }
        }

        $this->render('associate/customer_documents', [
            'page_title' => 'My Customers Documents - Associate Portal',
            'rows' => $rows,
        ], 'layouts/associate');
    }

    public function download($id)
    {
        $this->requireAuth();
        $customerIds = $this->myCustomerIds();
        if (empty($customerIds)) {
            http_response_code(404);
            exit('Document not found');
        }
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? ' AND ud.tenant_id = ?' : '';
        $placeholders = implode(',', array_fill(0, count($customerIds), '?'));
        $params = array_merge([(int) $id], $customerIds);
        if ($tid > 1) {
            $params[] = $tid;
        }
        $row = $this->db->fetchOne(
            "SELECT ud.document_path, ud.document_name FROM user_documents ud WHERE ud.id = ? AND ud.user_id IN ({$placeholders}){$tidSql} LIMIT 1",
            $params
        );
        if (!$row || empty($row['document_path'])) {
            http_response_code(404);
            exit('Document not found');
        }
        $this->streamDocumentFile((string) $row['document_path'], (string) ($row['document_name'] ?? 'document'));
    }

    private function streamDocumentFile(string $relativePath, string $downloadName): void
    {
        // Same containment rule as the customer locker download.
        $storageBase = realpath(dirname(__DIR__, 4) . '/storage/app');
        $absolutePath = $storageBase !== false ? realpath($storageBase . '/' . ltrim($relativePath, '/')) : false;
        if ($absolutePath === false || $storageBase === false || !str_starts_with($absolutePath, rtrim($storageBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) || !is_file($absolutePath)) {
            http_response_code(404);
            exit('Document not found');
        }
        $downloadName = basename($downloadName);
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $downloadName) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . filesize($absolutePath));
        readfile($absolutePath);
        exit;
    }
}
