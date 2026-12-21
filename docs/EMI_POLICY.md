# EMI & Interest-Free Policy

Last verified: 2026-12-19 against the live code and `service_configs` (group `emi_policy`, tenant 1).
Owner clarifications recorded 2026-12-19.

## 1. Two separate products - never mix their interest rules

### A. Plot booking EMI (`booking_payment_schedules` + `emi_plans`)

- Standard reducing-balance EMI: interest is charged every month on the opening balance
  (monthly rate = plan rate / 12), principal = EMI - interest, the last installment closes
  the balance. Implemented in `Admin\EMIController::createEMISchedule()` and `App\Models\EMI::createPlan()`.
- Policy values come from `service_configs` group `emi_policy`: minimum down payment 20%,
  max tenure 120 months, default rate 8.5%, grace 5 days, penalty 18% p.a.,
  foreclosure fee 2%, prepayment discount 1%.
- The `interest_free_months = 36` value is used here by `EMIAutomationService::applyDailyPenalties()`
  as a **late-payment penalty waiver** for due dates within 36 months of the booking date.

### B. Company loan / Interest-Free Offer (`company_loans`, `loan_installments`, `loan_offers`)

This is the interest-free scheme the owner describes:

- The first `interest_free_months` installments are **principal-only**: `interest_amount = 0`,
  the waived interest is recorded in `waived_interest` (`CompanyLoanService::generateInstallmentSchedule()`).
- After the interest-free window, interest is charged on the **remaining principal**
  (reducing balance). See `InterestFreeOfferService::calculateSavings()` for the quote math.
- The offer is revoked if a customer misses **3 consecutive EMIs**
  (`INTEREST_FREE_MISSED_LIMIT`): `company_loans.interest_free_active` becomes 0 and interest
  starts (`CompanyLoanService::applyDailyPenalties()`).
- Paying in advance protects the offer: installments already paid are not `pending`/`overdue`,
  so they do not count as missed.

## 2. Booking rules (customer-facing)

- Booking token: **₹51,000**, fully **non-refundable** (Master Deed sections 2.1 & 2.9).
- **25% down payment** must be deposited within **15 calendar days** to confirm allotment;
  otherwise the allotment can be forfeited. The `emi_policy` config floor is 20%, but the
  booking flow's requirement is 25%.
- The customer must be clearly informed, and signed documents kept with stamp duty:
  consent acknowledgment (`new_booking.php`), tripartite agreement / Master Deed
  (`AgreementPDFService`), stamp-duty calculation (`stamp_duty_calculations`), and the
  booking receipt.

## 3. Interest-free window on plot booking EMI - APPROVED 2026-12-22

The owner approved applying the 36-month interest-free window to plot booking EMI.
Phase 1 is implemented with the same mechanics as the company-loan scheme:

- `App\Services\Finance\InterestFreeEmiScheduleService` builds the schedule: the first
  `interest_free_months` installments are principal-only (the waived interest is
  recorded per row in `booking_payment_schedules.waived_interest`), then the remaining
  balance is re-amortized over the remaining months.
- Config switch: `service_configs[emi_policy].plot_emi_interest_free` (default **0/off**).
  When on, it applies to schedules generated afterwards by the admin EMI desk and the
  digital-booking flow. Existing schedules are never rebuilt automatically.
- The statement card and PDF show the interest actually waived when the schedule
  carries it, and the indicative quote otherwise.
- Verified rollback-only: 60-month ₹12,00,000 plan at 8.5% -> 36 free rows,
  ₹65,377.98 waived, charged interest drops from ₹92,396.72 to ₹9,508.49.

Revocation (phase 2, 2026-12-22): `InterestFreeRevocationService` ends the offer after
3 consecutive missed installments or once registration is done, by rebuilding the
remaining unpaid installments with interest (same rows, same due dates, same outstanding
principal). It refuses - reports, never forces - when an unpaid row has a partial payment
or a pending payment receipt. It runs as the nightly `cron_emi_offer_revocation.php` task
(dry-run unless `--live`).

## 4. EMI desk powers (admin)

- `Admin\EMIController::canDoEmiAction()` reads the role's grant on the `/admin/emi`
  menu item (#597): `can_create` = create plans, `can_edit` = record payments,
  `can_delete` = cancel plans. `super_admin` and `admin` always pass.
- Grants are edited at `/admin/menu-permissions` (one role at a time).
- A cancelled plan can no longer take payments; cancelling never deletes schedule
  rows or payment history.
- When the desk records a payment: the selected installment is settled first, then
  the oldest unpaid ones (one receipt per installment). An amount larger than the
  booking's outstanding is rejected with no partial write, and `paid_date` is set
  only when an installment is fully paid.

## 5. Ledger map (which table is canonical)

| Table | Role |
|---|---|
| `booking_payment_schedules` | **Canonical** plot-EMI receivable schedule |
| `booking_payment_receipts` | Money actually received / submitted references |
| `emi_plans` | Plan header shown in the admin EMI desk |
| `emi_installments` | Mirror of the canonical schedule per plan |
| `company_loans` / `loan_installments` / `loan_offers` | Company loan + interest-free offer system |
| `emi_payments`, `emi_schedule`, `emi_schedules`, `emi_calculations`, `plot_emi_schedule` | Legacy - registered for retirement; no new writes |

`plot_emi_schedule` is the schedule written by the `bookings`-table EMI flow in
`BookingComplianceService`; it has no UI yet and must not be dropped until that flow is
migrated or surfaced.
