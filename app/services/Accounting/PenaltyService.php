<?php

namespace App\Services\Accounting;

use App\Traits\ServiceTenantTrait;
use App\Core\Middleware\TenantContext;
use Exception;

/**
 * Penalty Service
 * Handles daily penalties, overdue penalty summaries, and penalty automation
 */
class PenaltyService
{
    use ServiceTenantTrait;

    private $db;

    public function __construct()
    {
        $this->db = \App\Core\Database\Database::getInstance();
    }

    public function applyDailyPenalties(): array
    {
        $tid = TenantContext::getId();
        $today = date('Y-m-d');

        // Find overdue installments
        $stmt = $this->db->fetchAll("
            SELECT bps.*, pb.plot_id, pb.customer_id
            FROM booking_payment_schedules bps
            JOIN plot_bookings pb ON pb.id = bps.booking_id
            WHERE bps.due_date < ?
            AND bps.status IN ('pending', 'partial')
            AND pb.status NOT IN ('cancelled', 'refunded')
            " . ($tid > 1 ? " AND pb.tenant_id = ?" : ""),
            $tid > 1 ? [$today, $tid] : [$today]
        );

        $results = ['processed' => 0, 'total_penalty' => 0.0, 'details' => []];

        foreach ($stmt as $installment) {
            $daysOverdue = (int)((strtotime($today) - strtotime($installment['due_date'])) / 86400);
            // Deed Sec 2.2: penal interest starts only after 3 consecutive
            // missed months (90 days) of the 36-month 0% offer; grace = 90d.
            $graceDays = 90;
            if ($daysOverdue <= $graceDays) continue;

            $penaltyRate = 0.18 / 365; // 18% per annum (1.5%/month)
            $penaltyAmount = round($installment['amount'] * $penaltyRate * ($daysOverdue - $graceDays), 2)
                + 500.0; // monthly administrative delay fee (deed Sec 2.2)

            if ($penaltyAmount <= 0) continue;

            // Update or insert penalty
            $existing = $this->db->fetchOne("SELECT * FROM penalty_audit WHERE installment_id = ? AND DATE(applied_at) = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""), array_merge([$installment['id'], $today], $tid > 1 ? [$tid] : []));

            if ($existing) {
                $newAccrued = $existing['total_accrued'] + $penaltyAmount;
                $this->db->execute("UPDATE penalty_audit SET total_accrued = ?, penalty_amount = ?, days_overdue = ? WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""), array_merge([$newAccrued, $penaltyAmount, $daysOverdue, $existing['id']], $tid > 1 ? [$tid] : []));
            } else {
                $this->db->insert('penalty_audit', [
                    'installment_id'    => $installment['id'],
                    'booking_id'        => $installment['booking_id'],
                    'days_overdue'      => $daysOverdue,
                    'penalty_amount'    => $penaltyAmount,
                    'total_accrued'     => $penaltyAmount,
                    'tenant_id'         => TenantContext::getId(),
                ]);
            }

            // Update installment
            $this->db->execute("UPDATE booking_payment_schedules SET accrued_penalty = accrued_penalty + ? WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""), array_merge([$penaltyAmount, $installment['id']], $tid > 1 ? [$tid] : []));

            $results['processed']++;
            $results['total_penalty'] += $penaltyAmount;
            $results['details'][] = [
                'installment_id' => $installment['id'],
                'days_overdue'   => $daysOverdue,
                'penalty'        => $penaltyAmount,
            ];
        }

        return ['success' => true, ...$results];
    }

    public function getOverduePenaltySummary(): array
    {
        $tid = TenantContext::getId();
        $today = date('Y-m-d');

        $stmt = $this->db->fetchAll("
            SELECT pa.*, bps.amount, bps.accrued_penalty, pb.booking_number, pb.customer_id
            FROM penalty_audit pa
            JOIN booking_payment_schedules bps ON bps.id = pa.installment_id
            JOIN plot_bookings pb ON pb.id = bps.booking_id
            " . ($tid > 1 ? " WHERE pa.tenant_id = ?" : ""),
            $tid > 1 ? [$tid] : []
        );

        // penalty_audit has no paid_penalty/accrued_penalty columns (the
        // old reads of those keys silently summed to 0). Gross accrued =
        // SUM(pa.total_accrued); still outstanding = SUM(bps.accrued_penalty),
        // the operative balance penalty payments decrement. Paid = difference.
        $grossAccrued = array_sum(array_column($stmt, 'total_accrued'));
        $outstanding = array_sum(array_column($stmt, 'accrued_penalty'));

        // penalty_audit gets one row per installment per day, so unique
        // installments are needed for counts/amounts (bps.amount is the
        // installment principal, repeated on every daily audit row).
        $uniqueByInstallment = [];
        foreach ($stmt as $row) {
            $iid = $row['installment_id'] ?? null;
            if ($iid !== null && !isset($uniqueByInstallment[$iid])) {
                $uniqueByInstallment[$iid] = $row;
            }
        }
        $uniqueRows = array_values($uniqueByInstallment);

        return [
            'total_overdue_installments' => count($uniqueRows),
            'total_accrued_penalty'      => round($grossAccrued, 2),
            'total_paid_penalty'         => round(max(0.0, $grossAccrued - $outstanding), 2),
            'outstanding_penalty'        => round($outstanding, 2),
            'details'                    => $stmt,
            // Aliases for admin/finance/penalty-summary.php, which reads
            // these key names — the mismatch meant every stat card on
            // that page silently rendered 0.
            'total_overdue_count'        => count($uniqueRows),
            'total_overdue_amount'       => round(array_sum(array_column($uniqueRows, 'amount')), 2),
            'total_accrued_penalties'    => round($grossAccrued, 2),
            'worst_overdue_days'         => $stmt !== [] ? (int)max(array_column($stmt, 'days_overdue')) : 0,
            'overdue_installments'       => $stmt,
        ];
    }

    public function recordPenaltyPayment(int $installmentId, float $amount): bool
    {
        $tid = TenantContext::getId();

        // penalty_audit has no payment-tracking columns; the operative balance
        // lives on booking_payment_schedules.accrued_penalty
        $this->db->execute("UPDATE booking_payment_schedules SET accrued_penalty = GREATEST(0, accrued_penalty - ?) WHERE id = ?" . ($tid > 1 ? " AND tenant_id = ?" : ""), array_merge([$amount, $installmentId], $tid > 1 ? [$tid] : []));

        return true;
    }
}