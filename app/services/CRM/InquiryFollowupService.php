<?php
namespace App\Services\CRM;

use App\Services\CRMGuard;
use App\Services\NotificationService;
use PDO;

/**
 * InquiryFollowupService - SLA aging for the admin inquiry inbox.
 *
 * The inbox had no aging signal: an open inquiry could sit untouched forever.
 * This service finds open inquiries whose last activity is older than the
 * CRM SLA (crm_settings.crm_sla_response_hours, admin-configured) and sends
 * ONE in-app admin bell per inquiry per re-notify window. Suppression reads
 * the existing notifications rows (same action_url) - no schema change,
 * no email/SMS/WhatsApp, no money.
 */
class InquiryFollowupService
{
    /** Do not ring the same inquiry bell more often than this. */
    public const RENOTIFY_HOURS = 24;

    private PDO $pdo;

    /** Database wrapper or PDO for NotificationService. */
    private $db;

    public function __construct(PDO $pdo, $db = null)
    {
        $this->pdo = $pdo;
        $this->db = $db ?? $pdo;
    }

    /** SLA response window from the owner-editable CRM settings (fallback 24h). */
    public function slaHours(): int
    {
        try {
            return max(1, CRMGuard::getInstance()->getSlaResponseHours());
        } catch (\Throwable $e) {
            error_log('InquiryFollowupService::slaHours: ' . $e->getMessage());
            return 24;
        }
    }

    /**
     * Open inquiries older than the SLA window (tenant-scoped).
     *
     * @return array<int, array<string, mixed>>
     */
    public function staleInquiries(int $tid, ?int $hours = null): array
    {
        $hours = $hours ?? $this->slaHours();
        $cutoff = date('Y-m-d H:i:s', time() - $hours * 3600);
        $tidSql = $tid > 1 ? ' AND tenant_id = ?' : '';
        $params = $tid > 1 ? [$cutoff, $tid] : [$cutoff];

        try {
            $stmt = $this->pdo->prepare(
                "SELECT id, name, phone, subject, status, created_at, assigned_to
                 FROM inquiries
                 WHERE status IN ('new', 'pending', 'contacted')
                   AND COALESCE(last_followup_at, created_at) < ?{$tidSql}
                 ORDER BY created_at ASC
                 LIMIT 200"
            );
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('InquiryFollowupService::staleInquiries: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Send one admin bell per stale inquiry (skipped if one was sent recently).
     *
     * @return array{found:int, escalated:int, already_recent:int, dry_run:bool}
     */
    public function escalateStale(int $tid, ?int $hours = null, bool $dryRun = true): array
    {
        $hours = $hours ?? $this->slaHours();
        $rows = $this->staleInquiries($tid, $hours);
        $result = ['found' => count($rows), 'escalated' => 0, 'already_recent' => 0, 'dry_run' => $dryRun];
        if ($dryRun || $rows === []) {
            return $result;
        }

        $notifications = new NotificationService($this->db);
        foreach ($rows as $row) {
            $actionUrl = '/admin/inquiries/view/' . (int) $row['id'];
            if ($this->notifiedRecently($actionUrl, $tid)) {
                $result['already_recent']++;
                continue;
            }
            try {
                $subject = trim((string) ($row['subject'] ?? ''));
                if ($notifications->notify(
                    'inquiry',
                    'Inquiry #' . (int) $row['id'] . ' from ' . (string) ($row['name'] ?? '') . ' (' . (string) ($row['phone'] ?? '') . ') has had no follow-up for over ' . $hours . 'h.',
                    null,
                    $actionUrl,
                    'Inquiry SLA overdue: ' . ($subject !== '' ? $subject : (string) ($row['name'] ?? ''))
                )) {
                    $result['escalated']++;
                }
            } catch (\Throwable $e) {
                error_log('InquiryFollowupService::escalateStale notify: ' . $e->getMessage());
            }
        }
        return $result;
    }

    /** Was a bell already sent for this inquiry inside this tenant's re-notify window? */
    private function notifiedRecently(string $actionUrl, int $tid): bool
    {
        try {
            $tenantSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $params = [$actionUrl, date('Y-m-d H:i:s', time() - self::RENOTIFY_HOURS * 3600)];
            if ($tid > 1) { $params[] = $tid; }
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM notifications WHERE action_url = ? AND created_at >= ?{$tenantSql}"
            );
            $stmt->execute($params);
            return (int) $stmt->fetchColumn() > 0;
        } catch (\Throwable $e) {
            // Fail closed: if suppression cannot be checked, do not spam.
            error_log('InquiryFollowupService::notifiedRecently: ' . $e->getMessage());
            return true;
        }
    }
}
