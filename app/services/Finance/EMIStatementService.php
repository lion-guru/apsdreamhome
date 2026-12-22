<?php

namespace App\Services\Finance;

use App\Core\Database;
use App\Traits\ServiceTenantTrait;
use PDO;

/**
 * EMIStatementService - read-only, honest EMI statement for one plot booking.
 *
 * Shows the same numbers to the customer and to the sales/admin desk:
 *  - scheduled / paid / outstanding / overdue, split principal vs interest
 *  - late-payment interest: what the system has recorded vs a policy estimate
 *  - the interest-free offer: waived interest actually recorded on the linked
 *    company loan (never an invented figure)
 *  - what a cancellation would deduct right now (same deed slab as the admin
 *    cancel form: 25/20/15/10/5% of consideration by booking age)
 *
 * It never writes to the database.
 */
class EMIStatementService
{
    use ServiceTenantTrait;

    private PDO $db;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?: Database::getInstance()->getConnection();
    }

    /**
     * Full statement for one booking, or null when the booking is not found
     * (or not in the caller's tenant).
     */
    public function forBooking(int $bookingId): ?array
    {
        if ($bookingId <= 0) {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT pb.id, pb.booking_number, pb.tenant_id, pb.customer_id, pb.customer_name,
                    pb.total_plot_value, pb.agreement_value, pb.booking_amount, pb.status,
                    pb.booking_date, pb.created_at,
                    p.plot_number, p.block, p.total_price AS plot_total_price, c.name AS colony_name,
                    u.name AS customer_user_name, u.phone AS customer_phone
               FROM plot_bookings pb
          LEFT JOIN plots p ON p.id = pb.plot_id
          LEFT JOIN colonies c ON c.id = p.colony_id
          LEFT JOIN users u ON u.id = pb.customer_id
              WHERE pb.id = ?" . $this->tenantWhereForAlias('pb')
        );
        $stmt->execute($this->tenantParams([$bookingId]));
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$booking) {
            return null;
        }

        $policy = $this->policy();
        $schedule = $this->scheduleTotals($bookingId);
        $schedule['rows'] = $this->scheduleRows($bookingId);

        // One allocation rule for both interest figures (pro-rata by paid
        // fraction) and a clamped outstanding, so the card cannot show a
        // negative balance or two different "interest paid" numbers.
        $interestPaid = 0.0;
        $totalInterest = 0.0;
        $outstanding = 0.0;
        foreach ($schedule['rows'] as $r) {
            $rowAmount = (float)($r['amount'] ?? 0);
            $rowPaid = (float)($r['paid_amount'] ?? 0);
            $rowInterest = (float)($r['interest'] ?? 0);
            $interestPaid += $rowAmount > 0 ? $rowInterest * min(1.0, $rowPaid / $rowAmount) : 0.0;
            $totalInterest += $rowInterest;
            $outstanding += max(0.0, $rowAmount - $rowPaid);
        }
        $schedule['interest_paid'] = round($interestPaid, 2);
        $schedule['interest_remaining'] = round(max(0.0, $totalInterest - $interestPaid), 2);
        $schedule['outstanding'] = round($outstanding, 2);
        $late = $this->latePayment($bookingId, (string)($booking['booking_date'] ?? $booking['created_at'] ?? ''), $policy);
        $offer = $this->interestFreeOffer($bookingId, $policy);
        $offer['applied_waived'] = $schedule['waived_interest'];
        $registration = $this->registrationRule((string)($booking['status'] ?? ''));
        $cancellation = $this->cancellationEstimate($booking, $schedule['paid']);

        return [
            'generated_at' => date('Y-m-d H:i:s'),
            'booking' => [
                'id' => (int)$booking['id'],
                'booking_number' => $booking['booking_number'] ?? null,
                'customer' => $booking['customer_user_name'] ?: ($booking['customer_name'] ?? null),
                'phone' => $booking['customer_phone'] ?? null,
                'plot' => trim((string)($booking['plot_number'] ?? '') . ' ' . (string)($booking['block'] ?? '')),
                'colony' => $booking['colony_name'] ?? null,
                'status' => $booking['status'] ?? null,
                'stage' => $this->stageLabel((string)($booking['status'] ?? '')),
                'total_plot_value' => (float)($booking['total_plot_value'] ?? 0),
                'agreement_value' => (float)($booking['agreement_value'] ?? 0),
                'booking_amount' => (float)($booking['booking_amount'] ?? 0),
                'booking_date' => $booking['booking_date'] ?? $booking['created_at'] ?? null,
            ],
            'schedule' => $schedule,
            'interest_by_fy' => $this->interestByFinancialYear($schedule['rows']),
            'late' => $late,
            'offer' => $offer,
            'registration' => $registration,
            'cancellation' => $cancellation,
            'policy' => $policy,
        ];
    }

    /** @return array<string, mixed> */
    private function scheduleTotals(int $bookingId): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS rows_total,
                    COALESCE(SUM(amount), 0) AS scheduled,
                    COALESCE(SUM(paid_amount), 0) AS paid,
                    COALESCE(SUM(amount - paid_amount), 0) AS outstanding,
                    COALESCE(SUM(CASE WHEN status <> 'paid' AND due_date < CURDATE() THEN GREATEST(amount - paid_amount, 0) ELSE 0 END), 0) AS overdue_amount,
                    SUM(CASE WHEN status <> 'paid' AND due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue_rows,
                    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) AS paid_rows,
                    COALESCE(SUM(accrued_penalty), 0) AS recorded_penalty,
                    COALESCE(SUM(waived_interest), 0) AS waived_interest,
                    COALESCE(SUM(CASE WHEN status = 'paid' THEN interest ELSE 0 END), 0) AS interest_paid,
                    COALESCE(SUM(CASE WHEN status <> 'paid' THEN interest ELSE 0 END), 0) AS interest_remaining,
                    MIN(CASE WHEN status <> 'paid' THEN due_date END) AS next_due
               FROM booking_payment_schedules
              WHERE booking_id = ? AND deleted_at IS NULL"
        );
        $stmt->execute([$bookingId]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'rows_total' => (int)($r['rows_total'] ?? 0),
            'scheduled' => (float)($r['scheduled'] ?? 0),
            'paid' => (float)($r['paid'] ?? 0),
            'outstanding' => (float)($r['outstanding'] ?? 0),
            'overdue_amount' => (float)($r['overdue_amount'] ?? 0),
            'overdue_rows' => (int)($r['overdue_rows'] ?? 0),
            'paid_rows' => (int)($r['paid_rows'] ?? 0),
            'interest_paid' => (float)($r['interest_paid'] ?? 0),
            'interest_remaining' => (float)($r['interest_remaining'] ?? 0),
            'waived_interest' => (float)($r['waived_interest'] ?? 0),
            'next_due' => $r['next_due'] ?? null,
        ];
    }

    /**
     * Interest actually paid per Indian financial year (Apr-Mar), allocated
     * pro-rata from each row's paid fraction. Rows without any payment are
     * skipped; the year comes from paid_date, falling back to due_date.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<string, float>
     */
    private function interestByFinancialYear(array $rows): array
    {
        $fy = [];
        foreach ($rows as $r) {
            $paid = (float)($r['paid_amount'] ?? 0);
            if ($paid <= 0) {
                continue;
            }
            $amount = (float)($r['amount'] ?? 0);
            $interest = (float)($r['interest'] ?? 0);
            if ($amount <= 0 || $interest <= 0) {
                continue;
            }
            $share = min(1.0, $paid / $amount);
            $interestPaid = round($interest * $share, 2);

            $date = (string)($r['paid_date'] ?: ($r['due_date'] ?? ''));
            $ts = $date !== '' ? strtotime($date) : false;
            if (!$ts) {
                continue;
            }
            $year = (int)date('Y', $ts);
            $month = (int)date('n', $ts);
            $fyStart = $month >= 4 ? $year : $year - 1;
            $label = 'FY ' . $fyStart . '-' . substr((string)($fyStart + 1), 2);

            $fy[$label] = round(($fy[$label] ?? 0) + $interestPaid, 2);
        }
        ksort($fy);
        return $fy;
    }

    /**
     * Raw schedule rows for the downloadable statement.
     *
     * @return array<int, array<string, mixed>>
     */
    private function scheduleRows(int $bookingId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, installment_no, due_date, amount, principal, interest,
                    paid_amount, status, accrued_penalty, paid_date
               FROM booking_payment_schedules
              WHERE booking_id = ? AND deleted_at IS NULL
              ORDER BY installment_no"
        );
        $stmt->execute([$bookingId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Late-payment interest: recorded penalty (cron) vs a policy estimate,
     * plus whether the 36-month waiver window covers each overdue row.
     *
     * @param array<string, mixed> $policy
     * @return array<string, mixed>
     */
    private function latePayment(int $bookingId, string $bookingDate, array $policy): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, installment_no, due_date, amount, paid_amount, accrued_penalty
               FROM booking_payment_schedules
              WHERE booking_id = ? AND deleted_at IS NULL
                AND status <> 'paid' AND due_date < CURDATE()
              ORDER BY due_date ASC"
        );
        $stmt->execute([$bookingId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $today = new \DateTimeImmutable(date('Y-m-d'));
        $bookingTs = $bookingDate !== '' ? strtotime(substr($bookingDate, 0, 10)) : false;
        $waiverLimit = $bookingTs
            ? (new \DateTimeImmutable(date('Y-m-d', $bookingTs)))->modify('+' . (int)$policy['interest_free_months'] . ' months')
            : null;

        $estimated = 0.0;
        $recorded = 0.0;
        $waivedRows = 0;
        $detail = [];
        foreach ($rows as $r) {
            $outstanding = max(0.0, (float)$r['amount'] - (float)$r['paid_amount']);
            $due = new \DateTimeImmutable((string)$r['due_date']);
            $daysOverdue = max(0, (int)$due->diff($today)->days);
            $chargeableDays = max(0, $daysOverdue - (int)$policy['grace_days']);
            $rowEstimate = round($outstanding * (float)$policy['penalty_rate_pa'] / 100 * $chargeableDays / 365, 2);

            $inWaiver = $waiverLimit !== null && $due <= $waiverLimit;
            if ($inWaiver) {
                $rowEstimate = 0.0;
                $waivedRows++;
            }

            $estimated += $rowEstimate;
            $recorded += (float)$r['accrued_penalty'];
            $detail[] = [
                'id' => (int)$r['id'],
                'installment_no' => (int)$r['installment_no'],
                'due_date' => $r['due_date'],
                'outstanding' => $outstanding,
                'days_overdue' => $daysOverdue,
                'in_waiver_window' => $inWaiver,
                'recorded_penalty' => (float)$r['accrued_penalty'],
                'estimated_penalty' => $rowEstimate,
            ];
        }

        return [
            'grace_days' => (int)$policy['grace_days'],
            'penalty_rate_pa' => (float)$policy['penalty_rate_pa'],
            'interest_free_months' => (int)$policy['interest_free_months'],
            'waiver_until' => $waiverLimit ? $waiverLimit->format('Y-m-d') : null,
            'overdue_rows' => count($rows),
            'rows_in_waiver_window' => $waivedRows,
            'recorded_penalty' => round($recorded, 2),
            'estimated_penalty' => round($estimated, 2),
            'rows' => $detail,
        ];
    }

    /**
     * Interest-free offer savings, from the real company loan records only.
     * When no loan is linked, an indicative quote is computed from the plan
     * itself and clearly labelled as not granted.
     *
     * @param array<string, mixed> $policy
     * @return array<string, mixed>
     */
    private function interestFreeOffer(int $bookingId, array $policy): array
    {
        $sql = "SELECT id, loan_number, loan_amount, interest_rate, tenure_months,
                       interest_free_months, interest_free_active, amount_paid, balance_amount, status
                  FROM company_loans
                 WHERE plot_booking_id = ?" . $this->tenantWhere() . "
                 ORDER BY id DESC LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->tenantParams([$bookingId]));
        $loan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$loan) {
            // Indicative quote only - nothing has been granted for this booking.
            $quote = null;
            $plan = $this->db->fetchOne(
                "SELECT total_amount, down_payment, interest_rate, tenure_months
                   FROM emi_plans WHERE booking_id = ?" . $this->tenantWhere() . "
                  ORDER BY id DESC LIMIT 1",
                $this->tenantParams([$bookingId])
            );
            if ($plan) {
                $loanAmt = (float)$plan['total_amount'] - (float)$plan['down_payment'];
                $tenure = (int)$plan['tenure_months'];
                $free = min((int)$policy['interest_free_months'], $tenure);
                if ($loanAmt > 0 && $tenure > 0 && $free > 0) {
                    try {
                        $quote = (new \App\Services\Loan\InterestFreeOfferService())
                            ->calculateSavings($loanAmt, (float)$plan['interest_rate'], $tenure, $free);
                    } catch (\Throwable $e) {
                        error_log('EMIStatementService offer quote: ' . $e->getMessage());
                    }
                }
            }

            return [
                'available' => false,
                'source' => 'none',
                'quote' => $quote,
                'note' => $quote
                    ? 'No company loan linked. Indicative interest-free offer quote on this plan (not granted) - see the savings below.'
                    : 'Company loan interest-free offer is not linked to this booking.',
            ];
        }

        $stmt = $this->db->prepare("SELECT COALESCE(SUM(waived_interest),0) FROM loan_installments WHERE loan_id = ?");
        $stmt->execute([(int)$loan['id']]);
        $waived = (float)$stmt->fetchColumn();

        $active = (int)($loan['interest_free_active'] ?? 0) === 1 && ($loan['status'] ?? '') === 'active';

        return [
            'available' => true,
            'source' => 'company_loan',
            'loan_id' => (int)$loan['id'],
            'loan_number' => $loan['loan_number'] ?? null,
            'loan_amount' => (float)($loan['loan_amount'] ?? 0),
            'interest_rate' => (float)($loan['interest_rate'] ?? 0),
            'tenure_months' => (int)($loan['tenure_months'] ?? 0),
            'interest_free_months' => (int)($loan['interest_free_months'] ?? 0),
            'active' => $active,
            'waived_interest' => round($waived, 2),
            'amount_paid' => (float)($loan['amount_paid'] ?? 0),
            'balance_amount' => (float)($loan['balance_amount'] ?? 0),
            'note' => $active
                ? 'Interest-free offer active: EMIs during the window are principal-only; interest resumes afterwards.'
                : 'Interest-free offer not active: interest applies (revoked after consecutive misses or already ended).',
        ];
    }

    /** Human label for the booking stage (hold vs booked). */
    private function stageLabel(string $status): string
    {
        return match ($status) {
            'token_paid' => 'Hold - token paid',
            'pending' => 'Pending approval',
            'agreement_signed' => 'Booked - agreement signed',
            'emi_active' => 'Booked - EMI active',
            'partially_paid' => 'Booked - partly paid',
            'fully_paid' => 'Fully paid',
            'registration_done' => 'Registered',
            'cancelled' => 'Cancelled',
            'defaulted' => 'Defaulted',
            'transferred' => 'Transferred',
            default => ucfirst(str_replace('_', ' ', $status !== '' ? $status : 'unknown')),
        };
    }

    /** @return array<string, mixed> */
    private function registrationRule(string $status): array
    {
        $registered = $status === 'registration_done';
        return [
            'status' => $status,
            'registered' => $registered,
            'interest_applies' => $registered,
            'note' => $registered
                ? 'Registration is done: per owner rule the interest-free offer no longer applies and interest applies.'
                : 'Registration not done yet: the interest-free offer can still apply while eligible.',
        ];
    }

    /**
     * Cancellation exposure, using the same deed slab as admin/sales/cancel-form.php:
     * <=1yr 25% | 1-2yr 20% | 2-3yr 15% | 3-5yr 10% | >5yr 5% of total consideration.
     *
     * @param array<string, mixed> $booking
     * @return array<string, mixed>
     */
    private function cancellationEstimate(array $booking, float $paidFromSchedule): array
    {
        // Mirrors admin/sales/cancel-form.php precedence exactly so the
        // customer's estimate matches what the desk computes.
        $plotPrice = (float)($booking['plot_total_price'] ?? 0)
            ?: (float)($booking['total_plot_value'] ?? 0)
            ?: (float)($booking['agreement_value'] ?? 0);
        $paid = $paidFromSchedule > 0 ? $paidFromSchedule : (float)($booking['booking_amount'] ?? 0);
        $dateStr = (string)($booking['booking_date'] ?? '') !== '' ? (string)$booking['booking_date'] : (string)($booking['created_at'] ?? '');
        $ts = $dateStr !== '' ? strtotime(substr($dateStr, 0, 10)) : 0;
        $days = $ts ? (int)floor((time() - $ts) / 86400) : 0;

        if ($days <= 365) {
            $pct = 25;
        } elseif ($days <= 730) {
            $pct = 20;
        } elseif ($days <= 1095) {
            $pct = 15;
        } elseif ($days <= 1825) {
            $pct = 10;
        } else {
            $pct = 5;
        }

        $deduction = round($plotPrice * $pct / 100, 2);
        $refund = max(0.0, round($paid - $deduction, 2));

        // The token is the non-refundable part (standard Rs 51,000 or the
        // configured value); a higher amount paid at booking is part of the
        // plot price, not an extra non-refundable charge.
        $tokenStandard = 51000.0;
        try {
            $tokenStandard = (float)\App\Services\ServiceConfigService::getVal('booking', 'token_amount', 51000);
        } catch (\Throwable $e) {
            error_log('EMIStatementService token config: ' . $e->getMessage());
        }
        $bookingAmountPaid = (float)($booking['booking_amount'] ?? 0);

        return [
            'days_since_booking' => $days,
            'slab_pct' => $pct,
            'consideration' => $plotPrice,
            'paid_to_date' => $paid,
            'deduction' => $deduction,
            'refund_estimate' => $refund,
            'non_refundable_token' => round($tokenStandard > 0 ? $tokenStandard : $bookingAmountPaid, 2),
            'booking_amount_paid' => round($bookingAmountPaid, 2),
            'slab_table' => [
                ['Within 1 year', 25],
                ['1 - 2 years', 20],
                ['2 - 3 years', 15],
                ['3 - 5 years', 10],
                ['More than 5 years', 5],
            ],
            'note' => 'Estimate only (deed slab on consideration). The booking token is non-refundable; a higher amount paid at booking is adjusted against the plot price. Final settlement is approved by the management.',
        ];
    }

    /** @return array<string, mixed> */
    private function policy(): array
    {
        $stmt = $this->db->prepare("SELECT config_key, config_value FROM service_configs WHERE group_name = 'emi_policy' AND tenant_id = ?");
        $stmt->execute([$this->tenantId()]);
        $cfg = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $cfg[(string)$r['config_key']] = $r['config_value'];
        }
        return [
            'grace_days' => max(0, (int)($cfg['grace_period_days'] ?? 5)),
            'penalty_rate_pa' => max(0.0, (float)($cfg['penalty_rate_pa'] ?? 18)),
            'interest_free_months' => max(0, (int)($cfg['interest_free_months'] ?? 36)),
            'foreclosure_fee_pct' => max(0.0, (float)($cfg['foreclosure_fee_pct'] ?? 2)),
        ];
    }
}
