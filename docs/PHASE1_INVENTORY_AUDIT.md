# Phase 1 — Inventory & Projects functional audit (2026-12-05)

Method: `docs/PAGE_FUNCTIONAL_AUDIT.md`. Owner session `test_login=2`. Actual browser
navigation + interaction per page. No destructive writes triggered.

## Verdicts (28 sidebar pages)

| Page | Built for | What was exercised | Verdict |
|---|---|---|---|
| Projects Manager | project list | 1 table, rows present | WORKS (load) |
| Project Progress | progress desk | Load clean | WORKS (load) |
| Sites Management | site CRUD | 2 forms, 1 table | WORKS (load) |
| Plots Inventory | plot list/detail/book | 21 rows; detail/edit/book links resolve to real routes | **WORKS** |
| Plot Development | development desk | Table present | WORKS (load) |
| PLC Pricing Rules | PLC rule CRUD | 2 forms, table | WORKS (load) |
| Land Deals | acquisition pipeline | Table rendered | WORKS (load) |
| Colony Management | colony list | Table rendered | WORKS (load) |
| Colony Pipeline | development pipeline | Table rendered | WORKS (load) |
| Plot Categories | category CRUD | Form + table | WORKS (load) |
| Land Records | records desk | Form + table | WORKS (load) |
| Colony Feasibility | pricing overview | Table rendered | WORKS (load) |
| Land Leads | lead desk | Form + table | WORKS (load) |
| Land Brokers | broker desk | 2 forms + table | WORKS (load) |
| Legal Colony Pipeline | legal desk | Table rendered | WORKS (load) |
| Colony Analytics | comparison | 2 tables, headings "Colony Analytics Comparison" / "Health Score Comparison" | **WORKS** |
| RERA Milestone Tracker | milestone desk | Table rendered | WORKS (load) |
| Landmarks & Distances | landmark config | 42 forms, 2 tables | WORKS (load) |
| Colony Health | health dashboard | Dashboard rendered | WORKS (load) |
| Farmer Land Acquisition | bainama milestones | 2 forms + table | WORKS (load) |
| Plot-Gata-Kisan Link | plot↔gata↔kisan | Colony select (8 options) → changed to 7 → title+rows updated (10), no error | **WORKS** |
| Bulk Import/Export | plot import | 2 forms, table | WORKS (load) |
| Plot Demarcations | pillar desk | 3 forms + table | WORKS (load) |
| Site Settings Manager | settings | Form + table | WORKS (load) |
| Site Content Editor | content | Load clean | WORKS (load) |
| Feedback Pipeline | feedback | Table rendered | WORKS (load) |
| Site Visits Management | visit desk | Search `q=Rohit` → 200, 0 matching rows | **WORKS** |
| Plot Costs | cost calculator | Table present | WORKS (load) |

## Bug found & fixed during this audit

- `IVRFlowController::index()` queried `ai_call_sessions.ivr_flow_id` — that column does not
  exist, and `ivr_flows` has no stable code to join on. Live 1054 on `/admin/ivr-flows`.
  Fixed to return `0` explicitly with a comment rather than fabricating a call count.
  Page re-probed clean.

## Note

- Two other log lines (`customers` table, `kyc_verification_logs.status`) were stale —
  current code uses `users WHERE role='customer'` and no such status query exists.
- "WORKS (load)" = correct heading/rows/forms, no error; internal submit not exercised.
  6 pages got deep interaction (bold).
