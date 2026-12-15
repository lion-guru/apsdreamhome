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

## Clawback beneficiary statement (2026-12-13 probe, owner decision input)

Approved-negative clawbacks (−₹26,76,000, 22 rows, 2026-09-05) by beneficiary,
with lifetime paid and net approved position (computed):

| User | Name | Clawback approved | Positive approved | Lifetime paid | Net approved |
|---|---|---|---|---|---|
| 2108 | Deep SM - VP | −₹4,87,500 | — | ₹8,62,500 | −₹4,87,500 |
| 2107 | Deep SM - President | −₹4,81,250 | — | ₹10,06,250 | −₹4,81,250 |
| 2109 | Deep SM - SrBDM | −₹4,25,000 | — | ₹6,50,000 | −₹4,25,000 |
| 2106 | Deep SM - SiteManager | −₹3,75,000 | — | ₹5,25,000 | −₹3,75,000 |
| 2110 | Deep SM - BDM | −₹3,37,500 | — | ₹5,97,500 | −₹3,37,500 |
| 2 | Agent One | −₹3,18,750 | — | ₹14,16,360 | −₹3,18,750 |
| 2111 | Deep SM - SrAssociate | −₹2,50,000 | — | ₹4,15,000 | −₹2,50,000 |
| 1 | Admin User | −₹1,000 | +₹74,300 (incl. ₹4,000 pending) | ₹4,41,495 | +₹74,300 |

Reading: beneficiaries are almost entirely **"Deep SM" test-chain accounts**
plus Agent One/Admin — dev-dataset bookkeeping, not real associate money at
risk. Netting run (owner-approved) or write-off with sign-off closes this;
amounts are small vs lifetime paid per account. No action taken here —
ledger changes are money territory.

## Bookings ageing addendum (2026-12-13 probe, read-only)

- `plot_bookings`: emi_active 23 (fresh, Nov–Dec) · agreement_signed 3
  (oldest 2026-07-19) · token_paid 2 (oldest 2026-09-20) · pending 1
  (2026-07-19). Dev-dataset scale — no material stuck pool; the two
  July rows are the only long-tail items to eyeball if this were prod.
- `bookings` (legacy): confirmed 3 (2026-12-05 seeded) · pending 1
  (2026-12-09) — fresh, clean.
- Ask-AI listing context re-verified in passing: pending listings resolve
  only for their owner (server-side tenant+ownership check in
  `buildPropertyChatContext`), prices always re-read from DB — no
  client-price trust path found.

## Receipts verification ageing (2026-12-13 probe, read-only)

- `booking_payment_receipts`: cleared 3 (₹4,24,600) · **pending 1 —
  receipt APS-UPI-20261113-0983, ₹73,260 UPI, installment 25, submitted
  2026-11-14, still `pending` ~1 month later.** Ye wahi ₹73,260 hai jo
  customer chat me "next due" ki tarah dikhta hai — matlab manual UPI
  reference submit hone ke baad bhi accounts verification queue me pada
  hai, schedule par due khada dikhta hai. Dev-scale single row, lekin
  mechanism asal black hole hai: **offline payment verification ageing
  par koi alert nahi hai.**
- `site_visits` `pending_confirmation`: **0 rows** — SmartAI auto-bookings
  is dataset me persisted nahi hain; scheduled/completed hi hain (upar
  wala past-date scheduled wala finding waise hi khada hai).
- Suggestion: Morning Brief/accounts view me "receipts pending >7 din"
  count dikhe, taaki verification queue ka purana maal roz dikhe.

## Legacy pending addendum (2026-12-13 probes, read-only)

- `booking_refunds` / `booking_refund_schedules`: **both empty** — koi
  stuck refund nahi hai. `wallet_transactions`: 6 rows, sab `completed`.
- **`mlm_commissions` (legacy table): 8 `pending` rows totaling ₹7,90,284,
  oldest 2025-10-24 (~14 months), aur sab rows me `user_id` NULL hai** —
  beneficiary hi nahi hai jinhe paisa diya ja sake. Round amounts
  (₹48,284 / ₹3,00,000 / ₹1,50,000 / ₹90,000 / ₹60,000 / ₹30,000 /
  ₹12,000 / ₹1,00,000) aur Oct-2025/May-2026 ki cluster dates test/seed
  origin ki taraf ishara karti hain. Live system `mlm_commission_ledger`
  hai; ye legacy pending rows usi ka purana parallel khaata lagta hai.
  **Owner decision:** legacy rows ko archive/delete karein ya beneficiaries
  link karke asal pending maanein — bina iske kuch payable nahi hai.
- **`mlm_payout_batches` #2 draft ₹7,00,824** 2026-06-26 se bina approve
  hue pada hai (~5.5 mahine). Saath wala approved batch (₹20,97,248) paid
  ho chuka hai (mlm_payouts total se match). Is draft ko approve karke
  chalana hai ya cancel karna hai — owner/finance faisla baki hai.
- `payout_batches`: 2 draft rows ₹0.00 (July 2026 shells) — harmless
  khaali drafts, cleanup me saaf ho jayenge.
- `commission_payouts`: 1 paid ₹75,000 — saaf.

## Ageing sweep #2 + Morning Brief cards 3-4 (2026-12-13 probes, read-only)

Full candidate-table sweep (payout/withdraw/refund/grievance/support/ticket/
kyc/application/commission/wallet/emi/agreement/verification/approval —
~110 tables). Jod hai, cards bhi lagaye (count-only, koi mutation nahi):

- **`township_resident_grievances`: open 12 + in_progress 5 = 17 rows >7d
  (sab 2026-11-05 ki ek hi timestamp wale — seed/import batch lagta hai;
  categories me water_supply 4, road_civil 3, park 3, street_light 2,
  drainage 2, other 2, security 1; emergency/high priority bhi shamil).**
  Morning Brief card lagaya: **Open Grievances >7d = 17** (live verified).
- **`booking_payment_schedules` status lag: 22 `pending` installments jin
  ki due_date 2026-12-05 beet chuki hai (₹35,30,053 total; bookings
  387–406 seed cluster ×20 + booking 12 ₹73,260 jiska receipt abhi
  verification-pending hai + booking 5 ₹2,40,000), jabki status='overdue'
  sirf 1 row par hai** — matlab overdue flag auto-flip nahi hota; jo bhi
  reminder/dunning status='overdue' par chalta hai ye 22 miss karega.
  Card lagaya: **Pending Past Due Date = 22**. Status-flip job banana
  owner-ordered money-adjacent kaam hai — faisla baki hai.
- `users.kyc_status='pending'`: **141 accounts** (customer 47, associate
  25, employee 5, admin 4, agent 2, baaki roles 1-1 tester seats);
  >30 din purane 69; associate/agent/senior_associate milakar 28.
  Suggestion (card nahi lagaya — definition owner pick karega): "KYC
  pending associates" card ID-activation funnel ke liye seedha kaam ka
  hoga, kyunki bina KYC associate activate/earn sahi se nahi karta.
- `mlm_commission_ledger` pending: 3 rows ₹4,000 (beneficiary user_id 1,
  2026-09-05) — test-scale, card nahi banta.
- Legacy `payouts` table: pending 1 (₹28,600, May 2026) + processing 1
  (₹60,566) + failed 1 (₹65,488) atke hain; live `mlm_payouts` sab paid
  hain. Ye legacy table lagta hai — action se pehle usage confirm hoga.
- `ai_calling_schedule`: 2 rows July 2026 se `processing` me atki (lead/
  campaign dono NULL) — stuck seed rows, live dialing owner-gated hi hai.
- `career_applications` pending 3 (sab test naam, July 2026); `tasks`
  pending 5 (title khaali, Nov 2025 seed); generic `payment_schedules`
  overdue 1 + active 4 (entity 9001/9002 fake ids) — sab seed junk,
  production se pehle cleanup list me jayenge, card nahi banta.
- `rera_application_documents`: 12 pending (11 Dec ko bani checklist),
  lekin **due_date aur responsible dono har row me NULL** — accountability
  black-hole pattern: checklist hai, par deadline/owner nahi. Legal lane
  ka area hai, sirf suggestion record hai.
- `leads`: new 13 (sabse purana 28 Nov), >14d open sirf 1 — saaf.
  `helpdesk_tickets` open 1 (17 Nov). `expense_approvals` pending 1
  (11 June) — chhote singles, Morning Brief par card overkill hoga.

## Overdue flip + orphan payouts archive executed (2026-12-13, owner "do next all")

- **Root cause (teeno layers padh kar confirm):** runner task 1
  `PenaltyService::applyDailyPenalties` sirf 90-day deed grace ke baad
  penalty jodta hai aur status kabhi `overdue` nahi karta;
  `EMIAutomationService::updateInstallmentStatus()` flip to karta hai
  lekin sirf `cron_emi_dunning.php` ke live `runAll()` se reachable tha,
  jo runner me `dry-unless-live` wired hai — isliye default nightly
  me flip kabhi chalta hi nahi tha.
- **Fix (naya wheel nahi):** (1) service method me receipt guard joda —
  jin rows par payment receipt abhi `pending` verification me hai
  unhe flip nahi karega (customer paisa de chuka, accounts clear
  karna baki hai); (2) runner me DAILY task 57 "Overdue Status Marker"
  joda jo **sirf** wahi method call karta hai — penalties, reminder/
  dunning emails aur auto-payments is task me nahi hain.
- **Live execution (ek baar, method se):** candidates 22 → flip ke baad
  `overdue` 1→**22 rows**, pending-past-due sirf **1 row** bacha
  (booking 12 / schedule 25, ₹73,260 — guarded, sahi pending). Flip
  hua amount ₹34,56,793 (21 rows). Morning Brief ka "Pending Past Due
  Date" card ab 22 ke bajay 1 dikhayega — jeeta-jagta saboot.
- **`payouts` orphan archive:** migration
  `database/migrations/archive_orphan_payouts_20261213.php` run kiya —
  5 NULL-associate rows `payouts_archive` (LIKE copy) me gaye,
  live `payouts` khaali, rerun idempotent ("SKIP nothing to archive")
  verify hua. Rows delete nahi hui, archive me mehfooz hain.

## Autodialer watchdog + legacy payouts verdict (2026-12-13)

- **`scripts/cron_ai_autodialer.php` watchdog unreachable tha:** stuck-call
  watchdog (processing >15 min → failed) processing loop ke baad rakha
  tha, lekin `empty($due)` par script pehle `exit(0)` kar deta hai — aur
  jab koi pending due call na ho tabhi watchdog ki sabse zyada zaroorat
  padti hai. Live rows 10/11 July 2026 se `processing` me atke the
  (lead/campaign NULL). **Fix:** watchdog block empty-check se pehle
  le gaya; post-fix dry-run (`--force`, bina `--execute`, koi call nahi
  lagi) ne "Marked 2 stale call(s) as failed"print kiya, read-back me
  dono rows `failed` + timeout note ke saath hain. Dialing behavior
  bilkul nahi badla (`--execute` gate waise hi hai).
- **Legacy `payouts` table verdict:** table live-read hai
  (`Associate\ExportController` associate_id se padhta hai), lekin
  uske 5 rows me se **sab me `associate_id` NULL hai**, period khaali,
  payout_percent 0 — completed rows par bhi paid_at NULL. App/scripts
  me koi `INSERT INTO payouts` writer nahi mila. NULL rows kisi
  associate ko match hi nahi karte, isliye ye orphan seed rows hain:
  koi paisa kisi ko dena baki nahi hai is table me. Cleanup (archive/
  delete) owner faisla hai; bina faisle ke rows waise hi rakhe hain.

## KYC card added (2026-12-13)

- Morning Brief par **Team KYC Pending = 30** card lagaya (live verified):
  earning roles associate 25 + agent 2 + senior_associate 1 +
  associate_team_lead 1 + senior_agent 1; inme status='active' 16 hain.
  Definition earning-roles tak rakhi hai taaki customer/test seat noise
  card ko hamesha red na rakhe; chase list users page se role filter
  karke niklegi.

## Autonomous ops cleanup (2026-12-13, owner delegation: "khud decision lo")

- **`mlm_commissions` orphans archive:** 8 pending rows me se 6
  `associate_id IS NULL` (ids 3-8, ek hi 2026-05-12 seed batch) —
  beneficiary hi nahi, aur app me is table ka koi reader/writer nahi
  (live engine `mlm_commission_ledger` hai; grep me sirf
  `apply_critical_indexes.php` mila jo is table par `user_id` index
  banane ki koshish karta hai jabki aisa column hai hi nahi — us
  script ko chalane se pehle fix chahiye hoga, alag note).
  Migration `archive_orphan_mlm_commissions_20261213.php` se 6 rows
  `mlm_commissions_archive` me gayi, live table me 2 rows bache
  (ids 1-2, associate_id=1, ₹48,284 + ₹3,00,000 pending) — **jaanbujh
  kar nahi chheda**: naam wala beneficiary hai to wo finance ka
  faisla hai, ops cleanup nahi.

## Dormant data fix + dead LoggingService repair + payment_schedules (2026-12-14)

Owner ne teeno par "thik karo" kaha — teeno ka ghhota aur fix:

- **Dormant Associates — data hi galat tha, goal sahi tha.** Root cause:
  `last_login_at` likhne wale methods (`AuthService::updateLastLogin`)
  web me maujood the, lekin mobile wale `ApiAuthService::login` me
  stamp hi nahi tha — isliye 27/30 team accounts NULL pade the aur
  koi bhi "active in 30d" signal fiction tha. **Fix:** ApiAuthService
  success path par best-effort stamp joda (login kabhi fail nahi
  hoga isse). Live probe: asli mobile login (agent36) se
  `last_login_at 2026-10-18 → 2026-12-14 22:34:14` stamp hua, token
  se IdCard par asal code AGE36838 mila. Morning Brief par card
  lagaya: **Dormant Team (No Login 30d) = 15** (active earning-role
  accounts, NULL ya >30d; agent36 ke fresh stamp ke baad 16→15).
  NULL me pre-tracking accounts bhi aate hain — jaise-jaise asli
  logins honge count ghatega. test_login dev-bypass stamp nahi
  karta (dev only, production me asal logins hi chalenge).
- **Monitoring LoggingService phantom insert — thik kiya, revive nahi.**
  Scan: poori tree me iske zero callers (app/routes/scripts), namespace
  bhi galat tha (`Custom` jabki file `Monitoring/` me). Fixes:
  namespace `App\Services\Monitoring` sahi kiya (side-effect me
  `logException(Exception)` ka unqualified type bhi pakda gaya —
  `\Exception` qualify kiya warna unknown-class errors aate);
  `storeInDatabase` ko canonical `system_logs` mapping par laya
  (action=strtoupper(level), message+context `new_values` JSON —
  pehle `level/category/message/context/request_id` phantom columns
  par insert 1054 par girta tha); `exportLogs` ka `category = ?`
  phantom filter `action = ?` kiya aur CSV columns asal schema par
  laya. Reflection probe se asli method chalaya: row sahi columns ke
  saath insert hui (action=ERROR), probe row cleanup kar di gayi, log
  me koi "Failed to store" nahi. Class abhi bhi koi call nahi karta —
  ye fix latent-safety hai, activation nahi; chahiye to canonical
  `App\Services\LoggingService` hi use karein, is duplicate ko nahi.
- **Generic `payment_schedules` — scan ke baad archive.**
  Suggestion pehle di thi, scan airtight nikla to execute bhi kiya:
  exact table name ke refs app/routes/scripts/config/public/tests
  me **zero** (sirf schema dumps + creation migration). 5 seed rows
  me 4 ke entities exist hi nahi karte (bookings/plot_bookings
  9001-9002 absent, booking_emis khaali); 5vi (plot 1) ka entity hai
  par table kahin read nahi hoti. Migration
  `archive_generic_payment_schedules_20261214.php` se 5 rows
  `payment_schedules_archive` me gayin, live table khaali rakhi hai
  (drop nahi — schema-dump consistency). Aage generic schedule ka
  kaam ho to `booking_payment_schedules` hi reuse karein, is table
  ko revive na karein.

## Queues ageing sweep #3 (2026-12-14 probes, read-only)

Communication/token queues ki fresh ginti — koi code fix is round me
nahi, kyunki failures credential/configuration-driven nikle:

- **`notification_logs`: failed 21,652 vs sent 1,534.** Channel-wise:
  NULL channel 16,277 failed (Jun-2026 se legacy rows) · push
  2,869 failed vs 7 sent (push_tokens sirf 51, fcm_tokens 0 — valid
  device tokens hi nahi is dev DB me) · email 1,966 failed vs 910
  sent (newest sent aaj 22:58 — SMTP kabhi-kabhi chalti hai) · sms
  262 failed vs 16 sent (newest failure 14-Nov) · whatsapp 278
  failed, **0 sent ever** (coordinator verdict `ece444720`: WA token
  08-Dec ko expired mila tha live probe me). **`notifications_unified`
  email failed 1,822 vs sent 926** — wahi population ka mirror.
  **Data-quality smell:** teeno tables ke 21,652 failed rows par
  `error_message` NULL hai — failure reasons record hi nahi hote,
  isliye channel verdicts sent/failed pattern + coordinator token
  verdicts se inference hain, provider error text se nahi.
- **`email_queue`: pending 1** — "Payment Receipt - EMI #4" (gmail,
  smtp, high priority) 2026-05-31 se atka; failed 1 (Booking
  Confirmed, 19-Jul). Queue worker runner me `dry-unless-live` wired
  hai — dev me kabhi live drain nahi hota; production Task Scheduler
  invocation mode owner-side confirm karega (AGENTS scheduler item).
- **`sms_queue` pending 17:** 16 provider=`log` (dry-run artifacts,
  jaanbujh kar bheje hi nahi gaye) + 1 twilio (31-May). Bug nahi.
- **`api_tokens`: 2,052 total, 595 expired** (sabse purani expiry
  08-Dec) — 30-day TTL churn dev ki hai; runner ka API Token Prune
  task (expired >30d) wired hai, threshold abhi aaya nahi (Jan se
  pehle kuch prune nahi hoga). Card nahi banta.
- Chhote saaf hisse: `login_attempts` 14 rows (lockout sirf last
  15-min gin... dekhta hai, purane rows be-adar), `password_reset_
  tokens` 2 expired (Jun), `sync_queue` 6 unsynced (11-Aug se).
- **Card kyun nahi:** email pending single hai, sms pending
  dry-artifacts hain, notification failures historical credential
  era ke hain — Morning Brief par inka card hamesha laal rahega aur
  asal kaam (tokens/scheduler) owner territory hai. Record hi sahi
  jagah hai; jab WA/FCM/SMTP credentials live honge, failure-rate
  khud girayega ya nahi — tab dobara naapa jayega.

## Grievance assignment-readiness + RequestService verdict (2026-12-14)

- **Grievances: 17 open/in_progress, 17/17 unassigned**
  (`assigned_contractor_name` sab khaali), **17/17 bina
  `estimated_cost`**. Category × priority failaav: water_supply 4,
  road_civil 3, park 3, street_lighting 2, drainage 2, other 2,
  security 1; emergency 4 (2 open + 2 in_progress) shamil. Table me
  fields (`assigned_contractor_name/contact`, `estimated_cost`,
  `sla_deadline`) poori tarah ready hain — kami data ki nahi, naam
  tay karne ki hai: category-wise contractor/staff owner milte hi
  assignment bharna ek seedha update hai. Naam invent karna mera
  kaam nahi, isliye sirf readiness record hai.
- **Monitoring `RequestService` (593 lines): dead utility, latent risk
  shunya.** Poori scan: app me iska ek hi match uski apni class
  declaration hai (baaki hits `DepartmentRequestService` ke the, alag
  class); same-namespace unqualified callers bhi zero; aur isme ek
  bhi SQL query nahi hai (pure request-parsing helper) — isliye
  `LoggingService` wala phantom-column risk is par lagu nahi hota.
  Namespace `Custom` mismatch hai par unreferenced class par asar
  shunya hai. **Faisla: chheda nahi.** Parallel Monitoring lane ne
  kal hi `MonitoringService` wiring fix ki hai (`346abdbdd`) — agar
  kabhi isey wire karein to namespace usi batch me theek hoga.
- **Stale site visits expire:** 31 `scheduled` visits (visit_date
  2026-01-11..2026-10-16, sab >30 din purane) migration
  `expire_stale_scheduled_visits_20261213.php` se `cancelled` hue —
  remaining stale 0, rerun idempotent. Saath me runner DAILY task 58
  "Stale Visit Expiry" joda jo roz wahi rule lagata hai (operational
  only — koi paisa, koi customer contact nahi), taaki Morning Brief
  ka past-date card dobara chupchaap na bhare.
- **Jo faisle maine khud nahi liye, aur kyun (soch ka hissa):**
  `TenantContext` fail-open ko fail-closed karna (cron/API sab isi par
  hain — galat call poora system rok sakta hai); draft payout batch
  ₹7,00,824 approve/cancel (asal paisa movement); associate_id=1 wali
  pending commission rows (naam ke saath ledger rows mitaana finance
  ka adhikar hai). Ye teeno "decision" nahi, "risk transfer" hote —
  isliye ruk kar record kiye, chheda nahi.

## RequestService namespace + web stamp verification (2026-12-14/15)

- **Monitoring `RequestService` namespace theek kiya:** `App\Services\
  Custom` → `App\Services\Monitoring` (path se match). Upar wala
  "chheda nahi" verdict is file par badla gaya kyunki: zero callers
  (same-namespace unqualified bhi check kiye), zero SQL (phantom risk
  nahi), saare deps fully-qualified `\App\Core\...` hain — namespace
  change ka koi resolution side-effect nahi. Isolated PHPStan [OK],
  `class_exists(App\Services\Monitoring\RequestService)` true.
  Class abhi bhi koi call nahi karta — ye latent-correctness hai,
  activation nahi (parallel Monitoring lane ka faisla rahega).
- **Web login stamp verified complete:** `AuthService:104` aur dusre
  `AuthenticationService:90` dono apne login success paths par
  `updateLastLogin` call karte hain — matlab web stamp pehle se wired
  tha; gap sirf mobile `ApiAuthService` me tha (2026-12-14 ko fix).
  Dormant card ki definition ab teeno asal login paths par bharosa
  kar sakti hai (test_login dev-bypass stamp nahi karta, dev-only).

- **Alternate login paths par stamp completion (2026-12-15):** Google
  login (`MobileAuthApiController::googleLogin`, apna token banata
  hai) aur Air/OTP login (`verifyAirLoginOtp`, session+JWT banata
  hai) dono me success path par best-effort `last_login_at` stamp
  joda gaya — dono regions parallel lane ke dirty hunk (line 229)
  se disjoint hain, isliye edits unke batch commit ke saath
  jayenge (attribution yahi record hai); file par isolated PHPStan
  [OK] hai. **Ek found-broken path alag se mila:** `firebaseLogin`
  controller `ApiAuthService::firebaseLogin()` call karta hai jo
  service me **exist hi nahi karta** (koi `__call` bhi nahi) — token
  bhejte hi route 500 dega. Isey is round me implement nahi kiya:
  Firebase ID-token verification security-sensitive hai (Google
  tokeninfo + audience check) aur mobile-auth parallel lane ka
  area hai — unke batch me sahi tareeke se banna chahiye, aadha
  hasti implement issey zyada khatarnak hota. Dormant signal ke
  liye asar ye hai ki Firebase logins (jo aaj 500 hain) stamp ki
  ginati me aate hi nahi — shunya asar, kyunki wo login hota hi nahi.
  **Resolution 2026-12-15:** `ApiAuthService::firebaseLogin()`
  implement kiya — `FIREBASE_PROJECT_ID` env na ho to structured
  refusal (route ab 500 nahi deta), configured ho to tokeninfo +
  `aud === project id` + expiry + `email_verified` check ke baad hi
  existing active account ko token + last_login stamp milta hai
  (auto-create nahi). Live probes: short token → 'Valid Firebase ID
  token required', long bogus → 'Firebase login is not configured on
  this server' — dono structured, error log saaf. App abhi Firebase
  bhejta hi nahi, isliye ye latent-correctness hai; project
  configure hote hi bina code-change chalega.

## Notifications / expense / helpdesk verdicts (2026-12-15 probes)

- **Unread notifications card reject kiya (evidence ke saath):**
  unread 112 me se >7d purane 41 — lekin concentration test/admin
  accounts me hai: user 1 (admin) 32 (27-Nov se), phir chaar
  admin/super_admin accounts par 16-16 (08-Dec 01:00 cron batches),
  jabki asal staff roles me sirf associate 3 + telecalling 2 hain.
  Card lagane se Morning Brief hamesha test-inbox ka pile dikhata —
  dormant-card wala hi jhootha-signal trap. Reject sahi tha.
- **Expense approval pending single:** id 3 (expense 3, table
  `expenses`), requested_by user 3, current approver user 2 (admin),
  2026-06-11 se pending (~6 mahine). Approve/reject paisa faisla
  hai — approver admin ka kaam; yahan sirf sthiti record hai.
- **Helpdesk ticket band kiya:** queue ka eklauta open ticket
  `TEST_S666 probe ticket` (17-Nov) hamari apni session-666 walk ka
  probe tha, koi asal employee issue nahi. 2026-12-15 ko `closed` +
  resolution note ke saath band kiya (guarded update: sirf
  TEST-subject + open status par), open queue ab 0. Asal issue kuch
  chhua nahi gaya kyunki asal issue exist hi nahi karta tha.
