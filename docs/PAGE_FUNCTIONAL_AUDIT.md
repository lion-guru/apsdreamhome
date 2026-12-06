# Admin page functional audit — execution plan

Goal: for every sidebar menu page, verify the **job it was built for** works end-to-end,
not merely that the page loads. Record evidence per page; fix anything broken; never
claim a page works without a needle/DB/HTTP check.

## Method (per page)

1. **Load** — navigate the URL; assert a real heading/needle and no 404/500/login shell.
2. **Inventory** — list buttons, links, forms, tabs, filters, inline actions on that page.
3. **Safe interactions** — click tabs, open modals, apply GET filters, open dropdowns;
   assert the visible section changes or the expected rows appear.
4. **Write interactions** — only on obviously safe/test paths (recomputable caches,
   seeded test rows). Use CSRF token from the page. Verify DB/flash after, then restore
   any test-only row. Never touch money tables without a seeded test booking.
5. **Interlink check** — every button that should open a next page must land on a real
   page (not 404). Downloads are expected navigation cancels, not failures.
6. **Verdict** — `WORKS` / `ISSUE` / `NEEDS-OWNER` with one-line evidence.

## Phase order (by sidebar section)

| Phase | Section | Pages (approx) | Priority | Status |
|---|---|---|---|---|
| 0 | Executive Overview + dashboards | 15 | medium | **done — `docs/PHASE0_EXECUTIVE_AUDIT.md`** |
| 1 | Inventory & Projects (plots, colonies, land) | 28 | high | **done — `docs/PHASE1_INVENTORY_AUDIT.md`** |
| 2 | Sales & CRM (leads, bookings, visits) | ~70 | high | **done — `docs/PHASE2_SALES_CRM_AUDIT.md`** |
| 3 | Finance & Collections (payments, EMI, tax, expenses) | 26 | **critical** | **done — `docs/PHASE3_FINANCE_AUDIT.md`** |
| 4 | MLM Network & Team | ~45 | high | **done — `docs/PHASE4_MLM_AUDIT.md`** |
| 5 | System & HR | ~55 | medium | **done — `docs/PHASE5_SYSTEM_HR_AUDIT.md`** |
| 6 | Operations / AI / Reports | ~55 | medium | **done — `docs/PHASE6_OPERATIONS_AUDIT.md`** |

## Exit criteria per phase

- Every page in the phase has a verdict row in the phase report.
- Every found issue is either fixed + re-proved, or explicitly marked `NEEDS-OWNER`
  with the reason (no fake "fixed" claims).
- Gates after each phase: `php -l` changed files, PHPStan, master suite, 368-link probe.

## Rule

One phase per run, deepest first. Do not mark a phase done on sample evidence —
if a page was not exercised, say so. Download routes (CSV/XLSX/PDF) are validated by
HTTP 200 + content-type, not by navigation.
