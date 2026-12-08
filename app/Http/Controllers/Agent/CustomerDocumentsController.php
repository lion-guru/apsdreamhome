<?php

namespace App\Http\Controllers\Agent;

use App\Core\Middleware\TenantContext;
use App\Http\Controllers\BaseController;
use App\Traits\TenantAwareTrait;

/**
 * CustomerDocumentsController (agent) — locker documents of customers
 * whose leads are assigned to me (owner decision 2026-12-08).
 * Read-only list + download, assignee-scoped. Zero writes.
 */
class CustomerDocumentsController extends BaseController
{
    use TenantAwareTrait;

    protected function requireLogin(): void
    {
        @session_start();
        if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'agent') {
            $this->redirect('/agent/login');
        }
    }

    /** @return int[] customer user ids from leads assigned to me */
    private function myCustomerIds(): array
    {
        $tid = (int) TenantContext::getId();
        $tidSql = $tid > 1 ? ' AND l.tenant_id = ?' : '';
        $params = [(int) $_SESSION['user_id']];
        if ($tid > 1) {
            $params[] = $tid;
        }
        try {
            $rows = $this->db->fetchAll(
                "SELECT DISTINCT l.user_id AS customer_id FROM leads l
                 WHERE l.assigned_to = ? AND l.user_id IS NOT NULL AND l.deleted_at IS NULL{$tidSql}",
                $params
            ) ?: [];
        } catch (\Throwable $e) {
            error_log('Agent CustomerDocumentsController customers: ' . $e->getMessage());
            return [];
        }
        return array_map('intval', array_column($rows, 'customer_id'));
    }

    public function index()
    {
        $this->requireLogin();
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
                error_log('Agent CustomerDocumentsController::index: ' . $e->getMessage());
            }
        }

        $this->render('agent/customer_documents', [
            'page_title' => 'My Customers Documents - Agent Portal',
            'rows' => $rows,
        ], 'layouts/agent');
    }

    public function download($id)
    {
        $this->requireLogin();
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
