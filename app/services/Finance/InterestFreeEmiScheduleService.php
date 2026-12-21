<?php

namespace App\Services\Finance;

use App\Core\Database;
use App\Traits\ServiceTenantTrait;

/**
 * InterestFreeEmiScheduleService
 *
 * Builds a reducing-balance EMI schedule where the first N installments are
 * interest-free and the waived interest is recorded per row:
 *
 *  - during the free window each scheduled EMI is principal-only
 *    (interest = 0, waived_interest = what interest would have accrued);
 *  - afterwards the remaining balance is re-amortized over the remaining
 *    months, so the schedule still ends inside the original tenure;
 *  - the last row closes the balance to exactly 0.
 *
 * The offer is OFF by default; enable it per tenant with
 * service_configs[emi_policy].plot_emi_interest_free = 1.
 */
class InterestFreeEmiScheduleService
{
    use ServiceTenantTrait;

    public const DEFAULT_FREE_MONTHS = 36;

    private \PDO $db;

    public function __construct(?\PDO $pdo = null)
    {
        $this->db = $pdo ?: Database::getInstance()->getConnection();
    }

    /** Is the interest-free offer enabled for plot-booking EMI? */
    public function isEnabled(): bool
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT config_value FROM service_configs
                  WHERE group_name = 'emi_policy' AND config_key = 'plot_emi_interest_free' AND tenant_id = ?"
            );
            $stmt->execute([$this->tenantId()]);
            $v = strtolower(trim((string)$stmt->fetchColumn()));
            return in_array($v, ['1', 'true', 'yes', 'on'], true);
        } catch (\Throwable $e) {
            error_log('InterestFreeEmiScheduleService::isEnabled ' . $e->getMessage());
            return false;
        }
    }

    /** Configured interest-free window (defaults to 36). */
    public function policyFreeMonths(): int
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT config_value FROM service_configs
                  WHERE group_name = 'emi_policy' AND config_key = 'interest_free_months' AND tenant_id = ?"
            );
            $stmt->execute([$this->tenantId()]);
            $v = $stmt->fetchColumn();
            return $v === false ? self::DEFAULT_FREE_MONTHS : max(0, (int)$v);
        } catch (\Throwable $e) {
            return self::DEFAULT_FREE_MONTHS;
        }
    }

    /** Standard amortized EMI. */
    public function emi(float $loan, float $monthlyRate, int $months): float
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

    /**
     * @return array{rows: array<int, array<string, mixed>>, summary: array<string, mixed>}
     */
    public function build(float $loan, float $annualRate, int $tenureMonths, int $interestFreeMonths, string $startDate): array
    {
        $loan = round(max(0.0, $loan), 2);
        $tenureMonths = max(1, $tenureMonths);
        $free = max(0, min($interestFreeMonths, $tenureMonths));
        $rate = max(0.0, $annualRate) / 12 / 100;
        $start = new \DateTimeImmutable($startDate !== '' ? $startDate : date('Y-m-d'));

        $standardEmi = $this->emi($loan, $rate, $tenureMonths);
        $emiAfter = 0.0;
        $balance = $loan;
        $rows = [];
        $waivedTotal = 0.0;

        // Phase 1 - interest-free window: the scheduled EMI goes to principal.
        for ($i = 1; $i <= $free && $balance > 0.005; $i++) {
            $opening = $balance;
            $wouldBeInterest = round($opening * $rate, 2);
            $principal = min($opening, $standardEmi);
            $balance = round($opening - $principal, 2);
            $rows[] = $this->row($i, $start, $principal, $principal, 0.0, $wouldBeInterest, $opening, $balance, true);
            $waivedTotal = round($waivedTotal + $wouldBeInterest, 2);
        }

        // Phase 2 - amortize the remaining balance over the remaining months.
        $remainingMonths = $tenureMonths - count($rows);
        if ($remainingMonths > 0 && $balance > 0.005) {
            $emiAfter = $this->emi($balance, $rate, $remainingMonths);
            for ($j = 1; $j <= $remainingMonths; $j++) {
                $i = count($rows) + 1;
                $opening = $balance;
                $interest = round($opening * $rate, 2);
                $principal = round($emiAfter - $interest, 2);
                if ($j === $remainingMonths || $principal >= $opening) {
                    $principal = $opening;
                }
                $principal = max(0.0, min($opening, $principal));
                $balance = round($opening - $principal, 2);
                $rows[] = $this->row($i, $start, round($principal + $interest, 2), $principal, $interest, 0.0, $opening, $balance, false);
            }
        }

        $totalPayable = round(array_sum(array_column($rows, 'amount')), 2);
        $totalInterest = round(array_sum(array_column($rows, 'interest')), 2);
        $standardTotal = $this->standardTotal($loan, $rate, $tenureMonths);

        return [
            'rows' => $rows,
            'summary' => [
                'loan' => $loan,
                'rate_pa' => $annualRate,
                'tenure_months' => $tenureMonths,
                'interest_free_months' => $free,
                'emi_free_period' => $standardEmi,
                'emi_after_free' => $emiAfter,
                'installments' => count($rows),
                'total_payable' => $totalPayable,
                'total_interest' => $totalInterest,
                'total_waived' => $waivedTotal,
                'standard_total_payable' => $standardTotal,
                'savings' => round($standardTotal - $totalPayable, 2),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(int $i, \DateTimeImmutable $start, float $amount, float $principal, float $interest, float $waived, float $opening, float $closing, bool $free): array
    {
        return [
            'installment_no' => $i,
            'due_date' => $start->modify('+' . ($i - 1) . ' months')->format('Y-m-d'),
            'amount' => round($amount, 2),
            'principal' => round($principal, 2),
            'interest' => round($interest, 2),
            'waived_interest' => round($waived, 2),
            'opening_balance' => round($opening, 2),
            'closing_balance' => round($closing, 2),
            'interest_free' => $free,
        ];
    }

    /** Total payable of the plain amortizing schedule (for the savings figure). */
    private function standardTotal(float $loan, float $rate, int $months): float
    {
        if ($loan <= 0 || $months <= 0) {
            return 0.0;
        }
        $emi = $this->emi($loan, $rate, $months);
        $balance = $loan;
        $total = 0.0;
        for ($i = 1; $i <= $months; $i++) {
            $interest = round($balance * $rate, 2);
            $principal = round($emi - $interest, 2);
            if ($i === $months || $principal >= $balance) {
                $principal = $balance;
            }
            $principal = max(0.0, min($balance, $principal));
            $balance = round($balance - $principal, 2);
            $total += $principal + $interest;
        }
        return round($total, 2);
    }
}
