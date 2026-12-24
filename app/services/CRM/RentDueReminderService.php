<?php
namespace App\Services\CRM;

use App\Services\NotificationService;
use PDO;

/**
 * RentDueReminderService - monthly collection nudge for approved rental listings.
 *
 * The income register shows which approved listings have no rent recorded for
 * the current month, but nothing tells anyone. This service notifies the
 * listing OWNER once per listing per month (in-app only; no email/SMS/WhatsApp,
 * no money). Suppression reads existing notifications rows for the same
 * action_url inside the month - no schema change.
 */
class RentDueReminderService
{
    private PDO $pdo;

    /** Database wrapper or PDO for NotificationService. */
    private $db;

    public function __construct(PDO $pdo, $db = null)
    {
        $this->pdo = $pdo;
        $this->db = $db ?? $pdo;
    }

    /**
     * Approved listings with no rent payment recorded for $month (tenant-scoped).
     *
     * @return array<int, array<string, mixed>>
     */
    public function dueListings(int $tid, string $month): array
    {
        $tidSqlListing = $tid > 1 ? ' AND l.tenant_id = ?' : '';
        $tidSqlPayment = $tid > 1 ? ' AND p.tenant_id = ?' : '';
        // Bind in SQL placeholder order: l.tenant_id, p.tenant_id, period_label, paid_date.
        $params = $tid > 1 ? [$tid, $tid, $month . '%', $month . '%'] : [$month . '%', $month . '%'];

        try {
            $stmt = $this->pdo->prepare(
                "SELECT l.id, l.title, l.owner_id, l.expected_rent
                 FROM rental_listings l
                 WHERE l.status = 'approved'{$tidSqlListing}
                   AND NOT EXISTS (
                       SELECT 1 FROM rental_payments p
                       WHERE p.listing_id = l.id{$tidSqlPayment}
                         AND (p.period_label LIKE ? OR p.paid_date LIKE ?)
                   )
                 ORDER BY l.id"
            );
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('RentDueReminderService::dueListings: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Notify owners whose listing has no rent recorded this month.
     *
     * @return array{month:string, found:int, notified:int, already_recent:int, skipped_no_owner:int, dry_run:bool}
     */
    public function remind(int $tid, ?string $month = null, bool $dryRun = true): array
    {
        $month = $month ?? date('Y-m');
        $rows = $this->dueListings($tid, $month);
        $result = [
            'month' => $month,
            'found' => count($rows),
            'notified' => 0,
            'already_recent' => 0,
            'skipped_no_owner' => 0,
            'dry_run' => $dryRun,
        ];
        if ($dryRun || $rows === []) {
            return $result;
        }

        $notifications = new NotificationService($this->db);
        foreach ($rows as $row) {
            $ownerId = (int) ($row['owner_id'] ?? 0);
            if ($ownerId <= 0) {
                $result['skipped_no_owner']++;
                continue;
            }
            $actionUrl = '/user/rental-listing#rent-' . (int) $row['id'] . '-' . $month;
            if ($this->notifiedRecently($actionUrl, $month, $tid)) {
                $result['already_recent']++;
                continue;
            }
            try {
                if ($notifications->notify(
                    'rent_due',
                    'Rent for ' . $month . ' has not been recorded yet for your listing "' . (string) ($row['title'] ?? '') . '".',
                    $ownerId,
                    $actionUrl,
                    'Rent not recorded: ' . $month
                )) {
                    $result['notified']++;
                }
            } catch (\Throwable $e) {
                error_log('RentDueReminderService::remind notify: ' . $e->getMessage());
            }
        }
        return $result;
    }

    /** Was this month's reminder for the listing already sent in this tenant? */
    private function notifiedRecently(string $actionUrl, string $month, int $tid): bool
    {
        try {
            $tenantSql = $tid > 1 ? ' AND tenant_id = ?' : '';
            $params = [$actionUrl, $month . '-01 00:00:00'];
            if ($tid > 1) { $params[] = $tid; }
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM notifications WHERE action_url = ? AND created_at >= ?{$tenantSql}"
            );
            $stmt->execute($params);
            return (int) $stmt->fetchColumn() > 0;
        } catch (\Throwable $e) {
            // Fail closed: no suppression check means no spam.
            error_log('RentDueReminderService::notifiedRecently: ' . $e->getMessage());
            return true;
        }
    }
}
