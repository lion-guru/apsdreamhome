# APS Dream Home — Master Plan: Gaps, Fixes, Associate E2E + Seed/Cleanup (2026-12-26)

> Consolidated from live source + live DB research in this session.
> Companion to `APS_IMAGE_ISSUE_CONTEXT_20261226.md` (screenshot ledger) and
> `APS_FORWARD_PLAN_20261226.md` (earlier forward plan, now partly stale — §0 below supersedes it).
> Rules in ledger §6 apply here too: grep source before "fixing"; no raw exceptions / placeholder
> phones / fabricated stats / mojibake / `null` rendering; gates after every batch.

---

## 0. What just shipped (this session) — gates PASS

| Fix | Proof |
|---|---|
| **P0 title chain** — `user_properties` has NO `title` column; typed titles were lost/overloaded onto `name`. New global `property_title($row)` + SQL twin applied to 17 files; wizard title now persisted to `metadata['title']` | `scripts/check_property_title.php` **10/10 PASS**; 5 rewritten SQL run live (0 errors, 5 rows resolve) |
| **P0 property_type ENUM** — `edit_property.php` offered `residential_plot`/`commercial_plot`/`other`, not in the ENUM (`plot,house,flat,shop,farmhouse,land,apartment,villa`) + `STRICT_TRANS_TABLES` → every edit threw `ERROR 1265 Data truncated` (raw leak + edit lost). Options rewritten to valid 8; `clampPropertyType()` added to `storeAddProperty`/`updateProperty`; `postRental` clamped; bilingual type labels added to `lang/{en,hi}.php` | `scripts/check_property_type_clamp.php` **13/13 PASS + ENUM parity**; live probe: new value saves, old value reproduces `ERROR 1265` |
| Temp scratch deleted; 2 assertion harnesses promoted to permanent gates | `tmp_*` = 0 files |

Gates: `php -l` 8/8 · `check_mobile_claims.ps1` PASS · title 10/10 · clamp 13/13.

---

## 1. NEW P0 found this session: WALLET SPLIT-BRAIN (money display is wrong for every associate)

### The bug
There are **two separate associate-wallet tables** and different screens read different ones:

| Table | Rows today | Written by | Read by |
|---|---|---|---|
| `wallet_points` | **37** (real balances: e.g. user 1 = ₹600, user 2 total_earned ₹7.7L) | `WalletService` (spot bonus ₹5,000, referral, booking wallet debit), `WalletController` (auto-create) | `/associate/wallet` (main page), associate dashboard, profile, `WalletService::getBalance` |
| `user_wallets` | **0** | `CommissionManager` (MLM payout), `MLMNetworkService`, admin withdrawal approve, `WalletActivationController` withdrawal | **sidebar wallet pill**, `/associate/wallet/my` + packages + purchase + transactions + withdrawal, `Admin\WithdrawalController` (associate branch), `MobileUserApiController:5464`, agent dashboard |

### Observable symptoms
1. **Sidebar wallet pill always shows ₹0** (`layouts/associate.php:586` reads empty `user_wallets`) while `/associate/wallet` shows the real `wallet_points` balance → two contradictory numbers on the same portal.
2. **Wallet Activation pages always show ₹0 balance** (`WalletActivationController:135/195/300` read `user_wallets`) → purchase/withdraw flows think the associate has no money.
3. **Admin withdrawal (associate branch) finds no wallet row** (`WithdrawalController:329`) → approve path updates 0 rows.
4. **MLM commission payouts land in `user_wallets`, invisible on the main wallet page**; and **204 `mlm_commission_ledger` rows are `paid` with NO wallet row at all** (`paid_no_wallet = 204`) → historical payouts never reached any wallet.
5. `wallet_transactions` has only **6 seed rows** (all 2026-12-07 17:47:13, users 130629/130631) → the ledger is not being written for most credit paths.

### Recommended fix (clean — target table is EMPTY, so no data migration)
**Unify on `wallet_points` as the single associate wallet** because: it has all real data (37 rows), it is what `WalletService` (fail-closed, transactional, writes `wallet_transactions`) operates on, it already carries activation flags (`wallet_activated`, `activation_package_id`, `activation_expires_at`), and the primary `/associate/wallet` + dashboard + profile already read it.

- Repoint all `user_wallets` **readers** → `wallet_points` (`balance`→`points_balance`, `total_credited`→`total_earned`, `total_debited`→`total_used`).
- Repoint all `user_wallets` **writers** → `WalletService::credit/debit` (or `wallet_points` + `wallet_transactions` in the same transaction) so every payout also writes the ledger — fixes symptom 5 permanently.
- `user_wallets` is empty → drop-or-ignore it afterward; zero migration risk.
- ~17 writer sites + ~14 reader sites (inventory from grep, listed above).

**Owner decision needed: confirm `wallet_points` is canonical before I touch money-write paths** (see §8 Q1).

---

## 2. NEW P1: Leaderboard reads the wrong table (always empty for associates)

`AssociateController::leaderboard()` (L389-431) ranks from **`fleet_trips`** (`tokens_collected`, `customers_visited`, `status='completed'`), but:
- `fleet_trips` has **1 row** (`in_progress`, `associate_id NULL`), and only `Admin\FleetController` can insert it — **associates cannot create trips**.
- Copy on the page says *"Completed site-visit trips · tokens decide the rank"* — but the real site-visit data is `site_visits` (**4 completed**), which has **no token column**.
- Empty-state copy is honest ("No completed trips yet") but the board can never populate from associate activity.

**Fix options (owner pick):**
- **A (preferred):** rank from `site_visits` (completed, last 30 days, `assigned_to`/`agent_id` = me) using visits/leads-converted as the metric; drop the "tokens" wording or define tokens = completed visits.
- **B:** keep fleet trips but give associates a trip-creation flow (bigger build).
- Either way: reconcile with `SpotBonusService`, which already (correctly) reads `site_visits` for the 48h bonus.

---

## 3. Spot bonus ₹5,000 / 48h — code correct, never yet triggered (E2E will prove it)

- `SpotBonusService` (₹5,000, 48h window, idempotent per booking) is correctly wired into `BookingLifecycleService:309`, gated on `$data['associate_id']` non-empty.
- **All 5 live bookings are `channel='direct'`, `associate_id=0`** → no qualifying booking exists yet, hence 0 bonus rows. Not a bug — a missing test case.
- Columns (`wallet_transactions.status`, `site_visits.completed_at`) exist and match the queries.

**E2E proof recipe (see §6 step 5):** complete a site visit for associate A → create a booking with `channel='associate'`, `associate_id=A` within 48h → assert exactly one `wallet_transactions` row `reference_type='spot_booking_bonus'`, `amount=5000`, `status='completed'`, wallet balance +5000, and **no second credit** on retry (idempotency).

---

## 4. Full gap inventory (researched) — what is broken / missing / to build

### 4.1 Broken now (fix in code)
| # | Gap | Pri | Where |
|---|---|---|---|
| B1 | Wallet split-brain (§1) | **P0** | 31 sites, see §1 |
| B2 | Leaderboard wrong data source (§2) | P1 | `AssociateController@leaderboard` |
| B3 | Title chain + ENUM (shipped §0) | P0 ✅ | 17 files |
| B4 | Site-visit action visibility (`agent_id` vs `assigned_to`) | P0 ✅ | `Associate/SiteVisitController` (3 UPDATEs) |
| B5 | `assoc_ap_*`/`assoc_ep_*` i18n keys largely missing → add/edit property forms fall back to English only (8 type keys added this session; remaining labels still English-only) | P2 | `lang/{en,hi}.php` vs `views/associate/{add,edit}_property.php` |
| B6 | Property title generator still emits raw codes (`Block CORNER_C`) at source | P3 | `scripts/sync_plots_to_marketplace.php:126` (display-time prettify already applied) |
| B7 | Site-visit "overdue" is date-based only (ignores time) | P3 | `SiteVisitController` |
| B8 | Web AI FAB overlaps some forms (accepted) | P3 | `lib/app.dart` hide-list |

### 4.2 Missing / to build
| # | Gap | Pri | Note |
|---|---|---|---|
| M1 | Associate trip/visit "token" capture if leaderboard stays fleet-based (§2 option B) | P1 | only if option B chosen |
| M2 | `mlm_commission_ledger` → wallet crediting for the 204 historical `paid` rows (decide: backfill or mark as legacy/seed) | P1 | owner: data decision |
| M3 | Wallet withdrawal end-to-end for associates (blocked by B1) | P1 | after wallet unify |
| M4 | i18n completion for associate portal (Hindi/English parity) | P2 | batch job |
| M5 | E2E test suite coverage for associate money journey (§6) | P2 | seed + run |
| M6 | Cleanup script for test/seed rows before real onboarding (§7) | **P1** | owner runbook |

### 4.3 Correct workflow specs (how each flow MUST behave)
- **Property add → pending → admin verify → public:** typed title visible everywhere (helper), `property_type` ∈ ENUM, owner name never shown as title for associate-posted rows.
- **Property edit:** saves without exception; type stays valid; metadata keys (`subtype`, `images`) preserved (merge, not replace).
- **Lead → site visit (schedule/complete/cancel/reschedule):** actions visible when `agent_id` OR `assigned_to` OR `owner_id` matches + tenant; no raw errors.
- **Booking → commission:** Track A differential, 20% cap; Track B +0.9/1.2/1.5% (already verified correct: 12% × ₹15L = ₹1.8L).
- **Spot bonus:** token booking within 48h of that associate's completed visit → ₹5,000, once per booking.
- **Wallet:** ONE balance shown identically on pill, main page, activation pages, admin withdrawal, mobile API; every credit/debit writes `wallet_transactions`.
- **Leaderboard/rank:** populated from real associate activity; rank ladder + ₹5,000 bonus copy match the underlying data.

---

## 5. Prioritized fix matrix (execution order)

| Phase | Item | Why now |
|---|---|---|
| **P0-1** | Wallet unify on `wallet_points` (§1) — needs owner confirm (§8 Q1) | Money is wrong on every screen; blocks withdrawal + activation |
| **P0-2** | ✅ Title chain + ENUM (done) | Edit property was completely broken |
| **P1-1** | Leaderboard data source (§2) — needs owner pick A/B (§8 Q2) | Associate-facing feature permanently empty |
| **P1-2** | Seed + E2E run (§6) with tagged test data | Proves commission/spot-bonus/rank before real associates onboard |
| **P1-3** | Cleanup script (§7) | Removes test rows before real onboarding |
| **P2** | i18n completion (B5/M4); 204-paid-ledger decision (M2) | Polish + data integrity |
| **P3** | Title generator prettify (B6), overdue time-aware (B7), FAB (B8) | Cosmetic/accepted |
| **Owner** | Prod deploy (`AppConstants.baseUrl` → apsdreamhome.com), DB cleanup (garbled `welcome_message`, NULL `colonies.rera_number`, seed phones), APK rebuild | All server fixes invisible until deploy; Flutter fixes invisible until rebuild |

---

## 6. Associate E2E + seed plan (tagged test data)

**Tagging rule:** every seeded row carries a visible tag so cleanup is trivial —
`name` prefix **`[T]`** (e.g. `[T] Assoc Alpha`), email domain **`@t.aps.test`**, phone **`90000000xx`**.
Never reuse real-looking phones (no `8564978568`, `9876543211`, `98XXXXXXXX`).

### 6.1 Seed set (low volume, enough to exercise every flow)
| Entity | Count | Tags / shape |
|---|---|---|
| Associates | 3 | `[T] Assoc Alpha/Beta/Gamma`, `@t.aps.test`, sponsor chain Alpha→Beta→Gamma (downline depth 2) |
| Customers | 3 | `[T] Cust …`, one per associate |
| Leads | 6 | 2 per associate, statuses spread: `new`, `contacted`, `qualified`, `proposal` |
| Site visits | 4 | 1 completed (Alpha, dated now-1h → enables 48h bonus), 1 scheduled, 1 completed older than 48h (must NOT bonus), 1 cancelled |
| Bookings | 2 | 1 `channel='associate'` + `associate_id=Alpha` within 48h of completed visit (→ spot bonus), 1 `channel='direct'` (→ no bonus) |
| Property | 1 | typed title in `metadata['title']`, valid ENUM type, status `pending` → verify → public |
| Commissions | via flow | let booking→commission engine run; assert Track A math + 20% cap |
| Wallet | via flow | assert spot bonus lands once in `wallet_points` + `wallet_transactions` |

### 6.2 Test matrix (every associate-visible function)
1. **Auth:** login/logout, password reset, session guard on `/associate/*`.
2. **Dashboard:** stats render from DB, no fabricated numbers, wallet pill = main page balance (after B1).
3. **Properties:** add (typed title + valid type) → pending → admin verify → public page shows title; edit saves (ENUM-safe); delete/expire.
4. **Leads:** create/edit/status-move; search; pipeline view.
5. **Site visits:** schedule → complete → cancel → reschedule; **each action works on an `assigned_to` visit** (B4 regression); overdue flag.
6. **Booking + money:** book plot (wallet payment path), commission calc assertions (12%×15L=1.8L, cap 20%), spot bonus ₹5,000 exactly-once (§3), idempotent retry.
7. **Wallet:** balance identical on pill / main / activation / admin-approve / mobile API; every movement has a `wallet_transactions` row; withdrawal request → admin approve → balance decreases.
8. **Team/MLM:** downline tree shows Beta under Gamma correctly; rank ladder; commission ledger status transitions (`pending→approved→paid`) credit wallet.
9. **Leaderboard:** after ≥1 completed visit, Alpha appears with correct rank; unranked shows "Unranked" (not `-`).
10. **Cash collection / auto outreach / call recordings:** submit → totals update; dry-run warning intact.
11. **i18n:** switch HI/EN on add/edit property — labels translate (after B5).
12. **Regression gates:** `flutter analyze --no-pub`, `check_mobile_claims.ps1`, `php -l` touched, `check_property_title.php`, `check_property_type_clamp.php`.

### 6.3 How to run
- Server: local XAMPP (ngrok tunnel if mobile needs it); Flutter: rebuild with `--dart-define=API_BASE_URL=<tunnel>` for mobile flows.
- Walk §6.2 top-to-bottom, screenshot each result, append outcomes to the ledger (`APS_IMAGE_ISSUE_CONTEXT_20261226.md` §2) with IMG-38+ IDs.
- Any calc mismatch → fix → re-run the specific assertion + gates.

---

## 7. Cleanup script spec (run AFTER E2E, BEFORE real onboarding)

`scripts/cleanup_test_data.php` (dry-run by default; `--apply` to execute; always takes a DB backup first):

1. Identify test users: `email LIKE '%@t.aps.test' OR email LIKE '%@test.com' OR name LIKE '[T]%' OR name LIKE 'Test %' OR phone IN (<seeded 90000000xx list>)`.
2. Cascade delete their rows in FK-safe order: `wallet_transactions`, `wallet_points`, `user_wallets`, `mlm_commission_ledger`, `mlm_commissions`, `commissions`, `booking_commission_*`, `site_visits`, `leads` (+ `lead_*` children), `bookings` (only tagged), `user_properties` (only tagged), `users`.
3. Known legacy seed to remove (owner confirm): `Test Emp 1771178704/756/797`, `mlm.l1a@/l1b@test.com`, `Deep SM - *` ×7, `Test Agent`, `Test Associate`, `rohan/8564978568`, `Test Customer`, phone `9876543211` duplicates, Patna/₹1K jobs, stale inquiries (`Babu/854632568`), garbled `widget_settings.welcome_message`, NULL `colonies.rera_number`.
4. **Keep:** real associates/customers, verified properties, `wallet_points` real rows (after B1 unify), commission history for real bookings.
5. Output a report: rows found → rows deleted (or would-delete in dry-run) + `--apply` confirmation prompt.

---

## 8. My suggestions (`tumhara kya suggestion hai`)

1. **Fix the wallet FIRST (P0-1).** It is the only bug where a real associate sees wrong money on screen today — pill says ₹0 while the wallet page says otherwise, and withdrawals/activation are dead. It is also cheap: the target table is empty, so it is pure code repointing, no migration.
2. **Confirm the two owner forks before I write money code** (Q1 wallet canonical table, Q2 leaderboard source) — wrong direction on money code is expensive to unwind.
3. **Do seed + E2E before onboarding more real associates** (§6). You specifically want calculation correctness proven (commission ladder, ₹5,000/48h, rank) — that needs a controlled `[T]` dataset, then the cleanup script (§7) gives a clean DB for real IDs.
4. **Deploy + rebuild are the multiplier:** every server fix (title, ENUM, site-visit visibility, wallet) is invisible on the Play-Store APK until prod deploy + APK rebuild. Treat deploy as part of "done".
5. **Keep the two new permanent gates** (`check_property_title.php`, `check_property_type_clamp.php`) in the after-each-batch routine alongside `check_mobile_claims.ps1` — they catch the exact class of bug (silent data loss / ENUM mismatch) that screenshots cannot.
6. **i18n batch (B5/M4)** as a single sweep rather than per-fix — the associate forms are English-only fallback today; Hindi parity is a requirement, and doing it in one pass avoids re-touching 20+ views.

---

## 9. Verification commands (run after every batch)
```powershell
cd C:\xampp\htdocs\apsdreamhome
# PHP lint on touched files
C:\xampp\php\php.exe -l <touched file>
# Leak guard + new permanent gates
powershell -ExecutionPolicy Bypass -File scripts\check_mobile_claims.ps1
C:\xampp\php\php.exe scripts\check_property_title.php
C:\xampp\php\php.exe scripts\check_property_type_clamp.php
# Flutter (when Dart touched)
cd mobile\apsdreamhome_app_v2; flutter analyze --no-pub
# DB probes: always via .sql file (PowerShell mangles $ inline)
C:\xampp\mysql\bin\mysql.exe -u root -D apsdreamhome --table -e "source scripts\<probe>.sql"
```
No git commit/push unless owner asks.

## 10. Execution status (2026-12-26, this session)

- [DONE] Company-visit rule enforced in code (salary maintenance, spot bonus, leaderboard): only site_visits with colony_id IS NOT NULL OR plot_id IS NOT NULL count as company-paid visits; marketplace/property-only visits excluded. (User direction: company pays salary => company colony/plot visit required.)
- [DONE] Leaderboard switched from fleet_trips to completed company site_visits (last 30d). No tokens metric (column does not exist).
- [DONE] Wallet unify (critical path) to canonical wallet_points: CommissionManager::creditWallets now credits via WalletService::credit() (fail-closed, no paid mark on credit failure) - fixes the 204-paid-but-no-wallet root cause going forward. Readers repointed (associate/agent layouts+pages, admin withdrawal/detail/refund, mlm real estate, mobile investment refund). LeadershipSalaryService legacy user_wallets fallback removed (fail-closed). MLMNetworkService/RERAComplianceService credit wallet_points. Booking/EMI clawbacks debit wallet_points. Associate withdrawal submit debits wallet_points.
- [DONE] Gates: php -l on touched files PASS; check_mobile_claims.ps1 PASS; check_property_title.php 10/10; check_property_type_clamp.php 13/13.
- [DONE] Real E2E harness scripts/e2e_associate_wallet_spotbonus_test.php (tagged rows, auto-cleanup): 8/8 PASS.
- [DONE] Parity check scripts/check_wallet_parity.php: PASS.
- [DONE] Backfill audit scripts/backfill_paid_commissions_to_wallet_points.php (DRY RUN): 204 paid rows / 27 users / 9986218.99 unique total; 51 duplicate rows detected (skipped by key). NOT APPLIED - owner decision required.
- [DONE] Safe cleanup script scripts/cleanup_test_data.php (DRY RUN default, tagged-only scope; --include-legacy-test opt-in). Current tagged scope: nothing to clean.
- [PENDING] Owner decision: 204-row historical backfill.
- [PENDING] Remaining E2E matrix (booking->commission cap 12%/Rs15L, rank ladder, property add->pending->verify->public, cash collection, mobile API balance parity live) + seed full [T] dataset.
- [PENDING] Prod deploy + Flutter APK rebuild.
