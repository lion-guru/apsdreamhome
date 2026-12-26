<?php

namespace App\Services\CRM;

/**
 * LegalPendingReminderService - dry-run-safe in-app reminders for pending legal work.
 *
 * Surfaces missing RERA colony numbers, overdue/due-soon legal deadlines,
 * expiring legal documents, and pending NOC/builder applications.
 * Notifies admins once per item per 24h (suppression via notifications).
 * No email/SMS/WhatsApp, no money movement, no legal-text publication.
 */
class LegalPendingReminderService
{
    /** @var \PDO */
    private $pdo;
    /** @var \App\Core\Database\Database|null */
    private $db;

    public function __construct(\PDO $pdo, $db = null)
    {
        $this->pdo = $pdo;
        $this->db = $db;
    }

    /**
     * @return array{found:int,notified:int,already_recent:int,by_type:array<string,int>,errors:array<int,string>}
     */
    public function remind(int $tenantId, ?int $limit = 200, bool $dryRun = true): array
    {
        $items = $this->collect($tenantId, $limit);
        $out = ['found' => count($items), 'notified' => 0, 'already_recent' => 0, 'by_type' => [], 'errors' => []];
        foreach ($items as $item) {
            $type = (string) ($item['type'] ?? 'legal');
            $out['by_type'][$type] = (int) ($out['by_type'][$type] ?? 0) + 1;
            $key = (string) ($item['key'] ?? '');
            $actionUrl = (string) ($item['action_url'] ?? '/admin/legal/ai-desk');
            if ($key === '') {
                continue;
            }
            try {
                if ($this->hasRecent($tenantId, $key)) {
                    $out['already_recent']++;
                    continue;
                }
                if ($dryRun) {
                    $out['notified']++;
                    continue;
                }
                $this->notifyAdmins($tenantId, (string) $item['title'], (string) $item['message'], $actionUrl, $key);
                $out['notified']++;
            } catch (\Throwable $e) {
                $out['errors'][] = $type . ':' . $e->getMessage();
            }
        }
        return $out;
    }

    /** @return array<int,array<string,string>> */
    public function collect(int $tenantId, ?int $limit = 200): array
    {
        $items = [];
        $max = $limit !== null && $limit > 0 ? $limit : 200;
        $today = date('Y-m-d');
        $soon = date('Y-m-d', strtotime('+30 days'));

        // Missing/pending RERA on colonies
        try {
            $tidSql = $tenantId > 1 ? ' AND tenant_id = ?' : '';
            $params = $tenantId > 1 ? [$tenantId] : [];
            $stmt = $this->pdo->prepare("SELECT id,name FROM colonies WHERE deleted_at IS NULL{$tidSql} AND (rera_number IS NULL OR TRIM(rera_number)='' OR UPPER(TRIM(rera_number))='PENDING-VERIFICATION') ORDER BY id DESC LIMIT 100");
            $stmt->execute($params);
            foreach (($stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []) as $r) {
                $id = (int) ($r['id'] ?? 0);
                $name = (string) ($r['name'] ?? ('Colony #' . $id));
                $items[] = [
                    'type' => 'rera_missing',
                    'key' => 'legal:rera_missing:colony:' . $id,
                    'action_url' => '/admin/legal/ec-tracker',
                    'title' => 'RERA pending: ' . $name,
                    'message' => 'Colony RERA number is missing/pending verification. Legal desk should provide real NOC/registration number. Do not publish guessed number.',
                ];
            }
        } catch (\Throwable $e) {
            error_log('LegalPendingReminderService colonies: ' . $e->getMessage());
        }

        // Overdue/due-soon legal deadlines
        try {
            $tidSql = $tenantId > 1 ? ' AND tenant_id = ?' : '';
            $params = $tenantId > 1 ? [$tenantId] : [];
            $stmt = $this->pdo->prepare("SELECT id,title,legal_type,deadline_date,status,assigned_to FROM legal_deadlines WHERE 1=1{$tidSql} ORDER BY deadline_date ASC LIMIT 200");
            $stmt->execute($params);
            foreach (($stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []) as $r) {
                $status = strtolower(trim((string) ($r['status'] ?? '')));
                if (in_array($status, ['done', 'completed', 'closed', 'resolved'], true)) continue;
                $d = (string) ($r['deadline_date'] ?? '');
                if ($d === '' || $d > $soon) continue;
                $bucket = ($d < $today) ? 'overdue' : 'due_soon';
                $id = (int) ($r['id'] ?? 0);
                $title = (string) ($r['title'] ?? ('Deadline #' . $id));
                $items[] = [
                    'type' => 'deadline_' . $bucket,
                    'key' => 'legal:deadline:' . $bucket . ':' . $id . ':' . $d,
                    'action_url' => '/admin/legal/deadlines',
                    'title' => ($bucket === 'overdue' ? 'Legal overdue: ' : 'Legal due soon: ') . $title,
                    'message' => 'Legal deadline ' . $d . ' (' . $bucket . '). Type: ' . (string) ($r['legal_type'] ?? '-') . '. Assigned: ' . (string) ($r['assigned_to'] ?? '-') . '. Verify with legal desk before closure.',
                ];
            }
        } catch (\Throwable $e) {
            error_log('LegalPendingReminderService deadlines: ' . $e->getMessage());
        }

        // Expiring legal documents
        try {
            $tidSql = $tenantId > 1 ? ' AND tenant_id = ?' : '';
            $params = $tenantId > 1 ? [$tenantId, $soon, $soon] : [$soon, $soon];
            $stmt = $this->pdo->prepare("SELECT id,title,document_type,expiry_date,expires_at FROM legal_documents WHERE deleted_at IS NULL{$tidSql} AND ((expiry_date IS NOT NULL AND expiry_date <> '' AND expiry_date <= ?) OR (expires_at IS NOT NULL AND expires_at <> '' AND DATE(expires_at) <= ?)) ORDER BY COALESCE(expiry_date, DATE(expires_at)) ASC LIMIT 100");
            $stmt->execute($params);
            foreach (($stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []) as $r) {
                $id = (int) ($r['id'] ?? 0);
                $exp = (string) ($r['expiry_date'] ?? $r['expires_at'] ?? '');
                $items[] = [
                    'type' => 'document_expiring',
                    'key' => 'legal:doc_expiring:' . $id . ':' . substr($exp, 0, 10),
                    'action_url' => '/admin/legal/documents',
                    'title' => 'Legal document expiring: ' . (string) ($r['title'] ?? ('#' . $id)),
                    'message' => 'Document expires on ' . $exp . '. Legal desk should verify renewal and upload proof before marking renewed.',
                ];
            }
        } catch (\Throwable $e) {
            error_log('LegalPendingReminderService documents: ' . $e->getMessage());
        }

        // Pending NOCs
        try {
            $tidSql = $tenantId > 1 ? ' AND tenant_id = ?' : '';
            $params = $tenantId > 1 ? [$tenantId] : [];
            $stmt = $this->pdo->prepare("SELECT id,booking_id,plot_id,purpose,status FROM noc_requests WHERE 1=1{$tidSql} AND LOWER(COALESCE(status,'')) IN ('pending','requested','submitted','in_review') ORDER BY id DESC LIMIT 100");
            $stmt->execute($params);
            foreach (($stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []) as $r) {
                $id = (int) ($r['id'] ?? 0);
                $items[] = [
                    'type' => 'noc_pending',
                    'key' => 'legal:noc_pending:' . $id,
                    'action_url' => '/admin/legal/noc',
                    'title' => 'NOC pending #' . $id,
                    'message' => 'NOC request pending (booking ' . (string) ($r['booking_id'] ?? '-') . ', plot ' . (string) ($r['plot_id'] ?? '-') . '). Verify dues/title before issue.',
                ];
            }
        } catch (\Throwable $e) {
            error_log('LegalPendingReminderService noc: ' . $e->getMessage());
        }

        if (count($items) > $max) {
            $items = array_slice($items, 0, $max);
        }
        return $items;
    }

    private function hasRecent(int $tenantId, string $key): bool
    {
        // Dedupe: same key marker in message within 24h (tenant-scoped when available).
        $sql = "SELECT id FROM notifications WHERE action_url LIKE ? AND message LIKE ? AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
        $params = ['%/admin/legal%', '%' . $this->like($key) . '%'];
        if ($tenantId > 1) { $sql .= " AND tenant_id = ?"; $params[] = $tenantId; }
        $sql .= " LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    private function notifyAdmins(int $tenantId, string $title, string $message, string $actionUrl, string $key): void
    {
        $admins = $this->pdo->query("SELECT id FROM users WHERE role IN ('admin','super_admin') AND status = 'active' ORDER BY id ASC LIMIT 20")->fetchAll(\PDO::FETCH_COLUMN) ?: [];
        if (empty($admins)) return;
        $fullMessage = $message . ' [key:' . $key . ']';
        $ins = $this->pdo->prepare("INSERT INTO notifications (tenant_id, user_id, type, title, message, action_url, is_read, created_at) VALUES (?, ?, 'warning', ?, ?, ?, 0, NOW())");
        foreach ($admins as $adminId) {
            $ins->execute([$tenantId > 0 ? $tenantId : 1, (int) $adminId, $title, $fullMessage, $actionUrl]);
        }
    }

    private function like(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
