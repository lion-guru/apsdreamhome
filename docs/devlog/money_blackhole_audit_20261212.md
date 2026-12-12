# Money Black-Hole Audit — Stuck/Pending Paisa Ageing (2026-12-12, read-only)

Method: SELECT-only aggregates over money tables (status × count × sum ×
oldest date). Owner direction: keep watching blind spots ("black hole bhi
dekhte samajhte chalna") — paisa kahan phansa hai, kahan chupchaap ruk gaya.

## Findings by table

| Table | State | Verdict |
|---|---|---|
| `wallet_activation_purchases` | **0 rows** | ✅ Clean — parallel's fake-order fix verification holds (probe rows deleted, no new pending minted) |
| `property_boost_orders` | **0 rows** | ✅ Clean — boost fix (real order first) verified: no rows minted on failed/unconfigured attempts |
| `mlm_payout_requests` | **0 rows** | ✅ Nothing stuck |
| `mlm_payouts` | 5 rows, all `paid` (₹20,97,248) | ✅ Nothing pending |
| `mlm_commission_ledger` | paid 204 (₹99.86L) · cancelled 125 (−₹16.59L) · **approved 26 (−₹26.01L net)** · pending 3 (₹4,000, oldest 2026-09-05) | ⚠️ See clawback note below |
| `payment_orders` | 9 × `created` (₹3,48,127), oldest 2026-06-16 | ⚠️ Stale unpaid orders (~6 months). No cash held in `created` state, so not a loss — cleanup candidate (expire >90d to cancelled) |
| `booking_payment_schedules` | pending 287 (₹4.71Cr future receivables, normal) · paid 7 · **overdue 1 (₹30,000, since 2026-12-05)** | ✅ Normal book; single small overdue to chase |

## Clawback black hole (the one real finding)

`mlm_commission_ledger` status `approved` = 22 negative `clawback` rows
(**−₹26,76,000**, all dated 2026-09-05, notes "Clawback - Booking #0
cancelled") + 4 positive overrides (₹75,300). Paid rows are all positive —
clawbacks have **not been netted** against any payout in ~3 months.
Beneficiaries include user ids 1, 2, 2106 (amounts pattern ₹1,50,000 /
₹1,12,500 / ₹56,250 per level = 20% / 15% / 7.5% of a ₹7.5L booking).
Also a data-quality smell: notes say "Booking #0" — the real booking id is
not recorded in the note text. **Money decision for owner:** net these
against beneficiaries' next payouts in one approved run, or write off
with sign-off — either way they should not sit approved-and-unnetted.

## 1136 error diagnosed (2026-12-11 23:04, recordManualPayment)

`SQLSTATE 1136 Column count doesn't match value count` in
`MobileUserApiController::recordManualPayment`. Current code counts match
(11 cols/11 values, 8 placeholders/8 params — verified programmatically)
and both INSERTs execute cleanly in a rolled-back transaction probe
(zero persistent writes). Database wrapper `prepare()` is a passthrough
(no rewriting). Verdict: transient editing-window version during parallel
lane's live edits that night; current worktree code is correct.
One real wart fixed alongside (in worktree, commits with parallel lane's
batch — file is their active dirty file): DB-failure in
`recordManualPayment` returned the same `null` as not-found, so the caller
told the customer "installment not found" on a database error. Now returns
a distinct `record_failed` marker → honest 500 message. No fake success
was possible before either (success only echoed after row creation).

## Suggestions going forward (owner asked for more)

1. **Stuck-money ageing in Morning Brief:** pending >30 din wale
   payouts/orders ki auto-list roz subah dikhe — black hole khud dikhega.
2. **Clawback netting run:** upar wale ₹26.76L ko agle payout run me net
   karein (owner approval) — approved-but-unnetted state khatm ho.
3. **Stale order expiry:** `payment_orders` `created` >90 din → auto
   `cancelled` policy, taaki list saaf rahe.
4. **Har naye money flow ka checklist:** DB row sirf gateway success ke
   baad; failure par rollback; user ko hamesha asal wajah dikhe (aaj wala
   1136-message fix isi ka hissa hai); pending ageing report me dikhe.

## Ops ageing addendum (2026-12-13, read-only probes)

- **`site_visits` scheduled = 31, ALL past-date** (visit_date range
  2026-01-11 → 2026-10-16; all 31 are >30 days past; oldest record created
  2026-05-29). Only 4 visits ever reached `completed`. There is no expiry
  lifecycle: a scheduled visit whose date passes stays `scheduled`
  forever (status is free-form varchar, no auto-transition). Dev dataset
  today, but SmartAI auto-bookings (`pending_confirmation`) and mobile
  bookings feed the same table in production — stale visits would mean
  customers waiting with no follow-up and ops lists full of dead rows.
  **Suggestion (owner rule needed):** scheduled visit_date + grace (e.g.
  +2 days) ke baad auto-status `expired`/`no_show` (owner picks label),
  plus Morning Brief me "past-date scheduled visits" count.
- `agreements`: **0 rows** — nothing stuck pending signatures.
- `emi_schedule` (legacy): paid 4 / pending 2 (Dec 2026, fresh) — clean.
- `leads`: 13 `new` (oldest 2026-11-28, ~2 weeks), 1 converted — nothing
  long-stuck in this dataset.
- `recordManualPayment` honest-error fix (distinct `record_failed`
  marker → 500 instead of misleading 404) verified **landed in HEAD**
  (MobileUserApiController.php:894) via parallel lane's batch commit —
  attribution: fix authored here, committed with their file batch.
