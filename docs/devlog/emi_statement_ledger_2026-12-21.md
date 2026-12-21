# EMI statement, ledger cleanup & portal verification - 2026-12-21

Scope: one long autonomous session across the EMI subsystem, the mobile API and the
admin menu. Every change below was gated (`php -l` -> PHPStan -> master suite) and
committed on `main` (post-commit hook pushes).

## What was built

### EMI statement (customer + admin)
- `App\Services\Finance\EMIStatementService` - read-only statement for one booking:
  scheduled / paid / outstanding / overdue, interest paid vs remaining, interest by
  Indian financial year (Apr-Mar, pro-rata from paid rows), interest-free offer
  savings, late-payment interest (recorded vs policy estimate with the 36-month
  waiver window), cancellation slab estimate and registration rule.
- `App\Services\Finance\EMIStatementPdfService` (TCPDF) - the same statement as a
  downloadable PDF with the full payment schedule.
- Shared card `app/views/components/emi_statement_card.php` rendered on
  `/user/emi-tracker`, `/user/bookings/{id}`, `/admin/emi/{id}` and `/admin/bookings/{id}`.
- Routes: `/user/emi-statement/{id}` (own booking only; 404 otherwise) and
  `/admin/emi/statement/{id}`.

### Money paths
- Admin EMI payment allocation (`EMIController::applyEmiPayment`): an advance payment
  waterfalls across the oldest unpaid installments with one receipt per installment;
  an amount larger than the booking's outstanding is rejected without partial writes;
  `paid_date` is set only when an installment is fully paid.
- Razorpay callback: duplicate payment ids rejected, the order is bound to the
  customer + installment through `payment_orders` (persisted at creation) and the
  settled amount is the order amount, not client context.
- `BookingLifecycleService::generatePaymentSchedule`: regeneration is blocked when
  paid/partial history exists; the last installment no longer corrupts the summary.
- `EMI::createPlan` now carries `booking_id` and `tenant_id` explicitly.

### Menu / discoverability
- `/admin/emi` registered in the admin menu (#597) with role grants.
- 25 reachable-but-unlinked admin pages registered (#598-622, 235 grants, roles
  validated against `users.role`).

### Legacy ledger retirement
- Guarded script `database/migrations/drop_legacy_emi_tables_20261220.php`
  (SQL-context reference scan, dump to `backups/db/`, per-table drop).
- Dropped: `emi_schedules`, `emi_schedule` (after removing the last readers).
- Kept with evidence: `emi_payments` (0 rows; quarantined legacy model methods +
  dead `EMICollectionAgent`) and `emi_calculations` (live EMI calculator).
- Live readers repointed to the canonical `booking_payment_schedules` /
  `plot_emi_schedule`: analytics widget, smart-AI context, AI agent + chatbot
  context, workflow automations, AI employee tasks, mobile dashboard, wallet EMI
  transfer, notification service.

### Other fixes
- Admin booking EMI tab was always empty (controller never passed `$emi_schedules`).
- `plot_emi_schedule` (bookings-flow schedule) is now visible read-only to customers.
- Property inquiry API: push is queued instead of a synchronous FCM/OAuth call
  (endpoint 16.5s -> 0.14s; workflow probe 15/15).
- Mobile: Hive initialized once at startup; verified on the emulator - no HiveError,
  0 new crash reports after install.
- Master cron runner: `PenaltyService` returns `processed`, not `penalties_applied`.
- PHPUnit layer (phpunit.xml + tests/Unit + tests/Integration) archived - no active
  workflow ran it and it pointed at a non-existent test DB; `tests/migrate.php` and
  `tests/run_all_tests.php` (CI runners) were kept.

## Verification highlights
- Portal sweep: 281 static GET pages across customer / associate / employee - no
  broken page. Mobile API sweep: admin 34/34, associate 61/61, employee 30/31
  (one correct role 403), customer 55/59 (3 correct validation 400 + 1 external 500).
- The only 500 found (`/api/v2/mobile/user/privacy`) came from a parallel actor's
  in-flight untracked controller and was left to its owner.
- Master suite 16/16 after every change; schema mismatch scan 0.

## Open owner decisions
- Whether the 36-month interest-free window applies to plot-booking EMI too
  (today it is the company-loan scheme; plot EMI amortizes interest from month 1).
- Whether to add `users.reports_to` properly or use another reporting relation.
- Legacy `emi_payments` final drop once its quarantined methods are retired.
- Play Console, RERA numbers, production deploy, AI engine keys, RAG quota.
