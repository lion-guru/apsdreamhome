# Phase 4 — MLM Network & Team functional audit (2026-12-06)

Method: `docs/PAGE_FUNCTIONAL_AUDIT.md`. Owner session `test_login=2` (super_admin).
Programmatic HTTP probe (curl, GET-only): Hub 3 (`hub-mlm`) rendered-sidebar
enumeration from `/admin/erp`, then per-URL load + heading/needle + error-marker
checks and main-area content measurement. No writes submitted — MLM pages are
money-adjacent, so every POST form/action (payouts, promotions, evaluations,
plan CRUD) was inventoried but **not** exercised.

## Verdicts (28 sidebar entries, 28 unique URLs)

| Page | Built for | What was exercised | Verdict |
|---|---|---|---|
| MLM Dashboard | commission overview | Load clean (418,205 B, 3 tables, 1 canvas); real aggregates (6 active associates, clawback total) | WORKS (load) |
| Recalculations | retroactive recalculation queue | Load clean; queue counters (0 pending) | WORKS (load) |
| Genealogy Tree | network tree | Load clean (422,448 B); 11 members, team volume aggregates | WORKS (load) |
| All Associates | associate list | Load clean; table with associate rows | WORKS (load) |
| Commissions Ledger | commission management | Load clean (400,557 B, 3 tables); CMS sections | WORKS (load) |
| Payouts Manager | payout processing | **Negative "Ready for Payout" total fixed** (see below); re-probed ₹75,300 / 4 rows | **WORKS** |
| Commission Clawbacks | clawback log | Load clean; clawback table with rows | WORKS (load) |
| Rank Promotion | associate ranks | Load clean (442,294 B); ranks table; Run Promotions POST not exercised | WORKS (load) |
| Rank Benefits | rank tiers/rate cards | **Empty page fixed** (variable-name mismatch; see below); re-probed 7 tier cards | **WORKS** |
| Withdrawals Request | withdrawal queue | Load clean; counters all 0 (empty queue, honest) | WORKS (load) |
| Agent Commission | agent commission dashboard | Load clean; 20 agents, ₹24,13,036 paid aggregate | WORKS (load) |
| Reward History | reward history | Load clean; "No rewards recorded yet." (honest empty) | WORKS (load) |
| Agent Agreements | agent agreements | Load clean; 0 agreements (honest empty) | WORKS (load) |
| Commission Plans | plan manager/simulator | Load clean; active plan shown; 9 POST forms not exercised | WORKS (load) |
| MLM Settings Levels | MLM level rates | Load clean; levels table | WORKS (load) |
| Commission Rules | calculation rules | Load clean; "No commission rules found" (honest empty table) | WORKS (load) |
| Associate Extensions | associate gamification list | Load clean; 21-user table | WORKS (load) |
| Rank Management | rank evaluation results | Load clean; last run 0/11 promoted; Re-evaluate POST not exercised | WORKS (load) |
| Business Associates | business associate list | Load clean; associate rows | WORKS (load) |
| MLM Rewards | rewards hub | Lands on Rank Criteria page — same content as the Rank Criteria entry | ISSUE |
| Rank Criteria | rank requirement criteria | Load clean; criteria table | WORKS (load) |
| Rewards | reward history (alias) | Byte-identical to Reward History entry (389,542 B both) | ISSUE |
| Upgrades | rank upgrade history | Load clean; "No rank upgrades recorded yet." (honest empty) | WORKS (load) |
| Withdrawals | withdrawal queue (alias) | Byte-identical to Withdrawals Request entry (391,988 B both) | ISSUE |
| Associate Festival Offers | festival/campaign offers | Load clean; 2 tables, offer management UI | WORKS (load) |
| Payout Batches | payout batch workflow | Load clean; batch counters (2 draft) | WORKS (load) |
| Telecaller Commissions | telecaller commission ledger | Load clean; ₹0.00 totals, empty table (honest) | WORKS (load) |
| Commission Calculations | calculation ledger | **Stub view completed** (see below); re-probed table with 100 ledger rows | **WORKS** |

## Bugs found & fixed during this audit

- **Payouts "Ready for Payout" total was negative (−₹26,00,700).**
  `CommissionAdminController::payouts()` selected every approved-unpaid ledger
  row, including 22 negative clawback reversals (recoveries) alongside 4 genuine
  payables (₹75,000 + ₹300). The clawback rows were also checkbox-selectable for
  bulk payout. Fixed: payable list now filters `amount > 0` (clawbacks remain on
  the Clawback Log page). Re-probed live: "Ready for Payout (4)", ₹75,300, zero
  negative amounts.
- **Rank Benefits page rendered no tiers.** `MLMCommissionController::rankBenefits()`
  passed data as `benefits` but the view loops `$rankBenefits` (always empty).
  Renamed the key, and guarded the view's `perks` decode (`is_array` check —
  engine returns decoded arrays). Re-probed: 7 tier cards (408,841 B, was
  388,980 B), no fatal/warnings.
- **Commission Calculations was a stub.** Controller fetched the latest 100
  ledger rows, but the view rendered only a heading + info alert. Completed the
  view to render that data (Date/Associate/Type/Amount/Status, escaped) with an
  honest empty state. Re-probed: table present, 100 rows rendered.

## Note

- **Three sidebar entries are duplicates of other entries** (MLM Rewards →
  Rank Criteria page; Rewards → Reward History page; Withdrawals →
  Withdrawals Request page). Both URL namespaces are routed
  (`/admin/mlm/*` and `/admin/mlm-rewards/*`, actions redirect back to
  `/admin/mlm/withdrawals`), so the pages work — but the sidebar lists each
  destination twice. Live menu items come from the `admin_menu_items` table
  (`AdminMenuService::getAllMenuItems`), not code, so deduping means editing
  menu rows — **NEEDS-OWNER**: deactivate one entry per pair in
  `admin_menu_items` (keep the `/admin/mlm/*` canonical set + Rank Criteria).
- All 28 entries: HTTP 200, admin sidebar present, zero error markers
  (Fatal/SQLSTATE/1054/1064/HY093) in rendered HTML. In-page interlinks sampled
  on MLM Dashboard + Payouts Manager: 12/12 HTTP 200 (action-verb links
  deliberately not followed on money pages).
- No GET filters exist on these pages (all forms are POST), so no
  safe-interaction probes were available beyond load + interlink checks; all
  submits were deliberately not exercised (money-adjacent).
- Ledger state observed (read-only): approved-unpaid before fix = 22 clawbacks
  (−₹26,76,000) + 4 payables (₹75,300); paid history 204 rows summing
  ₹99,86,218.99. Figures are point-in-time probe values, re-verify before acting.
- "WORKS (load)" = correct heading/content, no error; internal submit not
  exercised. Bold **WORKS** = bug fixed and verified live.
