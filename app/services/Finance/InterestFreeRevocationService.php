<?php

namespace App\Services\Finance;

use App\Core\Database;
use App\Traits\ServiceTenantTrait;

/**
 * Phase 2 of the interest-free EMI offer: end it when the customer has missed
 * 3 consecutive installments or when registration is done.
 *
 * evaluate() is read-only. revoke() rewrites only the *unpaid, pristine*
 * remaining installments (same ids, same due dates, same outstanding
 * principal) with interest from that point on. It refuses when an unpaid row
 * has a partial payment or a pending payment receipt, because rebuilding would
 * orphan real money.
 *
 * Rows already paid under the offer keep their waived_interest as history.
 */
class InterestFreeRevocationService
{
    use ServiceTenantTrait;

    public const MISSED_LIMIT = 3;

    private \PDO $db;

    public function __construct(?\PDO $pdo = null)
    {
        $this->db = $pdo ?: Database::getInstance()->getConnection();
    }

    /** @return array<string, mixed> */
    public function evaluate(int $bookingId): array
    {
        return $this->analyse($bookingId, $this->rows($bookingId, false), $this->isRegistered($bookingId));
    }

    /**
     * Revoke the offer for one booking.
     * @return array<string, mixed>
     */
    public function revoke(int $bookingId): array
    {
        // Join an outer transaction when the caller already has one.
        $ownsTxn = !$this->db->inTransaction();
        if ($ownsTxn) {
            $this->db->beginTransaction();
        }
        try {
            $rows = $this->rows($bookingId, true);
            $eval = $this->analyse($bookingId, $rows, $this->isRegistered($bookingId));

            if (!$eval['should_revoke']) {
                if ($ownsTxn) $this->db->rollBack();
                return ['success' => false, 'error' => 'Nothing to revoke', 'evaluation' => $eval];
            }
            if ($eval['blocked'] !== null) {
                if ($ownsTxn) $this->db->rollBack();
                return ['success' => false, 'error' => 'Blocked: ' . $eval['blocked'], 'evaluation' => $eval];
            }

            $rate = $this->annualRate($bookingId) / 12 / 100;
            $unpaid = array_values(array_filter($rows, fn($r) => !$this->isSettled($r)));
            $remaining = round(array_sum(array_map(fn($r) => (float)($r['principal'] ?? 0), $unpaid)), 2);
            $months = count($unpaid);
            if ($months === 0 || $remaining <= 0) {
                if ($ownsTxn) $this->db->rollBack();
                return ['success' => false, 'error' => 'No unpaid principal to rebuild', 'evaluation' => $eval];
            }

            $emi = $this->emi($remaining, $rate, $months);
            $balance = $remaining;
            $upd = $this->db->prepare(
                "UPDATE booking_payment_schedules
                    SET amount = ?, principal = ?, interest = ?, waived_interest = 0,
                        opening_balance = ?, closing_balance = ?, updated_at = NOW()
                  WHERE id = ?"
            );
            foreach ($unpaid as $k => $r) {
                $opening = $balance;
                $interest = round($opening * $rate, 2);
                $principal = $k === $months - 1 ? $opening : round($emi - $interest, 2);
                $principal = max(0.0, min($opening, $principal));
                $balance = round($opening - $principal, 2);
                $upd->execute([
                    round($principal + $interest, 2), $principal, $interest,
                    $opening, $balance, (int)$r['id'],
                ]);
            }

            error_log("[InterestFreeRevocation] booking {$bookingId} revoked: reason={$eval['reason']} missed={$eval['consecutive_missed']} rows={$months} principal={$remaining}");
            if ($ownsTxn) $this->db->commit();

            return ['success' => true, 'booking_id' => $bookingId, 'reason' => $eval['reason'], 'rows' => $months, 'principal' => $remaining];
        } catch (\Throwable $e) {
            if ($ownsTxn && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('InterestFreeRevocationService::revoke ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // ------------------------------------------------------------------
    // Internals
    // ------------------------------------------------------------------

    /** @return array<int, array<string, mixed>> */
    private function rows(int $bookingId, bool $lock): array
    {
        $sql = "SELECT id, installment_no, due_date, amount, principal, interest, waived_interest,
                       paid_amount, status, opening_balance, closing_balance
                  FROM booking_payment_schedules
                 WHERE booking_id = ? AND deleted_at IS NULL
                 ORDER BY installment_no";
        if ($lock) {
            $sql .= " FOR UPDATE";
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$bookingId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    private function isSettled(array $r): bool
    {
        return ($r['status'] ?? '') === 'paid'
            || (float)($r['paid_amount'] ?? 0) >= (float)($r['amount'] ?? 0);
    }

    private function isRegistered(int $bookingId): bool
    {
        try {
            $stmt = $this->db->prepare("SELECT status FROM plot_bookings WHERE id = ?");
            $stmt->execute([$bookingId]);
            return (string)$stmt->fetchColumn() === 'registration_done';
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<string, mixed>
     */
    private function analyse(int $bookingId, array $rows, bool $registrationDone): array
    {
        $unpaid = array_values(array_filter($rows, fn($r) => !$this->isSettled($r)));

        // Offer is still live when an unpaid row is inside the free window:
        // zero interest and a recorded waiver.
        $live = array_filter($unpaid, fn($r) => (float)($r['interest'] ?? 0) == 0.0 && (float)($r['waived_interest'] ?? 0) > 0);
        $offerApplied = count($live) > 0;

        $today = date('Y-m-d');
        $consecutive = 0;
        foreach ($unpaid as $r) {
            if ((string)($r['due_date'] ?? '') < $today) {
                $consecutive++;
            } else {
                break;
            }
        }

        $reason = $registrationDone ? 'registration_done'
            : ($consecutive >= self::MISSED_LIMIT ? 'consecutive_missed' : null);
        $should = $offerApplied && $reason !== null;

        $blocked = null;
        if ($should) {
            foreach ($unpaid as $r) {
                if ((float)($r['paid_amount'] ?? 0) > 0) {
                    $blocked = 'partial payment on installment #' . $r['installment_no'];
                    break;
                }
                $stmt = $this->db->prepare("SELECT COUNT(*) FROM booking_payment_receipts WHERE installment_id = ? AND status = 'pending'");
                $stmt->execute([(int)$r['id']]);
                if ((int)$stmt->fetchColumn() > 0) {
                    $blocked = 'pending receipt on installment #' . $r['installment_no'];
                    break;
                }
            }
        }

        return [
            'booking_id' => $bookingId,
            'offer_applied' => $offerApplied,
            'consecutive_missed' => $consecutive,
            'registration_done' => $registrationDone,
            'should_revoke' => $should,
            'reason' => $reason,
            'blocked' => $blocked,
            'unpaid_rows' => count($unpaid),
            'remaining_principal' => round(array_sum(array_map(fn($r) => (float)($r['principal'] ?? 0), $unpaid)), 2),
        ];
    }

    private function annualRate(int $bookingId): float
    {
        try {
            $stmt = $this->db->prepare("SELECT interest_rate FROM emi_plans WHERE booking_id = ? ORDER BY FIELD(status,'active') DESC, id DESC LIMIT 1");
            $stmt->execute([$bookingId]);
            $rate = $stmt->fetchColumn();
            if ($rate !== false && (float)$rate > 0) {
                return (float)$rate;
            }
        } catch (\Throwable $e) {
            error_log('InterestFreeRevocationService::annualRate ' . $e->getMessage());
        }
        try {
            $stmt = $this->db->prepare("SELECT config_value FROM service_configs WHERE group_name = 'emi_policy' AND config_key = 'default_interest_rate' AND tenant_id = ?");
            $stmt->execute([$this->tenantId()]);
            $v = $stmt->fetchColumn();
            if ($v !== false && (float)$v > 0) {
                return (float)$v;
            }
        } catch (\Throwable $e) {
        }
        return 8.5;
    }

    private function emi(float $loan, float $monthlyRate, int $months): float
    {
        if ($loan <= 0 || $months <= 0) {
            return 0.0;
        }
        if ($monthlyRate <= 0) {
            return round($loan / $months, 2);
        }
        $pow = pow(1 + $monthlyRate, $months);
        return round($loan * $monthlyRate * $pow / ($pow - 1), 2);
    }
}
