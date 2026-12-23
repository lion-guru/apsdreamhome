<?php

namespace App\Services\Commission;

use App\Core\Database\Database;
use App\Core\Middleware\TenantContext;

/**
 * Persists the commission split for a booking (source associate + closer)
 * in booking_commission_splits. Best-effort: a failure here must never
 * break the booking flow - the main commission ledger stays authoritative.
 */
class BookingCommissionSplitService
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Writes (idempotently) the source/closer rows for one booking.
     *
     * @return array the SplitCalculator result (source, closer, amounts)
     */
    public function record(
        int $bookingId,
        string $bookingSource,
        float $amount,
        ?int $sourceId,
        ?int $closerId,
        float $closerPct = SplitCalculator::DEFAULT_CLOSER_PCT
    ): array {
        $split = SplitCalculator::split($amount, $sourceId, $closerId, $closerPct);
        if ($bookingId <= 0 || $amount <= 0) {
            return $split;
        }
        $tenantId = 1;
        try {
            $tenantId = (int)(TenantContext::getId() ?: 1);
        } catch (\Throwable $e) {
            // CLI / background context - default tenant.
        }

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO booking_commission_splits
                   (tenant_id, booking_id, booking_source, beneficiary_user_id, split_role, pct, amount, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
                 ON DUPLICATE KEY UPDATE
                   beneficiary_user_id = VALUES(beneficiary_user_id),
                   pct = VALUES(pct),
                   amount = VALUES(amount)"
            );
            if ($split['source'] > 0) {
                $stmt->execute([
                    $tenantId,
                    $bookingId,
                    $bookingSource,
                    $split['source'],
                    'source',
                    100 - $split['closer_pct'],
                    $split['source_amount'],
                ]);
            }
            if ($split['closer'] > 0) {
                $stmt->execute([
                    $tenantId,
                    $bookingId,
                    $bookingSource,
                    $split['closer'],
                    'closer',
                    $split['closer_pct'],
                    $split['closer_amount'],
                ]);
            }
        } catch (\Throwable $e) {
            error_log('BookingCommissionSplitService::record: ' . $e->getMessage());
        }

        return $split;
    }

    /** Rows recorded for a booking (empty when the split table is unused). */
    public function forBooking(int $bookingId, string $bookingSource = 'plot_bookings'): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT split_role, beneficiary_user_id, pct, amount, status
                 FROM booking_commission_splits
                 WHERE booking_id = ? AND booking_source = ?
                 ORDER BY split_role"
            );
            $stmt->execute([$bookingId, $bookingSource]);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }
}
