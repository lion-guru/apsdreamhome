# Phase 0 — Executive Overview & Dashboards functional audit (2026-12-06)

Method: `docs/PAGE_FUNCTIONAL_AUDIT.md`. Owner session `test_login=2` (super_admin).
Programmatic HTTP probe (curl, GET-only): rendered-sidebar enumeration from
`/admin/erp`, then per-URL load + heading/needle + error-marker checks and
main-area content measurement (sidebar/scripts stripped). No browser JS
execution — canvas charts verified present, not rendered. No writes submitted.

## Verdicts (19 sidebar entries, 14 unique URLs)

| Page | Built for | What was exercised | Verdict |
|---|---|---|---|
| Dashboard | main dashboard | `/admin/dashboard` → 302 `/admin/erp` (451,080 B, ERP Overview, 3 tables, 6 canvas) | WORKS (load) |
| Agent Dashboard | agent commissions/network | Load clean (392,816 B); cards present, ₹0 values under super_admin context | WORKS (load) |
| Builder Dashboard | builder projects | Load clean (401,137 B); project/material/workforce cards with data | WORKS (load) |
| CM Dashboard | chief-manager team overview | Load clean (408,144 B, 1 table); team/performance cards | WORKS (load) |
| COO Dashboard | operations overview | Load clean (392,448 B); property/booking/colony counts | WORKS (load) |
| CTO Dashboard | technology/system overview | **Fabricated `99.9%` uptime found & fixed** (see below); re-probed `count('99.9')=0` | **WORKS** |
| Director Dashboard | director overview | Sidebar href is `/admin/erp` (generic ERP Overview); no dedicated route exists | ISSUE |
| HR Dashboard | HR overview | Load clean (392,466 B); employee/leave counts | WORKS (load) |
| IT Dashboard | IT overview | Sidebar href is `/admin/erp`; employee-side `/employee/it-dashboard` exists, no admin route | ISSUE |
| Marketing Dashboard | marketing overview | Sidebar href is `/admin/erp`; employee-side `/employee/marketing-dashboard` exists, no admin route | ISSUE |
| Operations Dashboard | operations overview | Sidebar href is `/admin/erp`; no dedicated route exists | ISSUE |
| Super Admin Dashboard | platform overview | Sidebar href is `/admin/erp`; no dedicated route exists | ISSUE |
| Visits | property visits desk | Load clean (401,546 B); visit totals (6); 2 CSRF POST forms only (no GET filter), submits not exercised | WORKS (load) |
| API Keys | API key management | Load clean (420,047 B); 17 keys listed (11 active); 35 action forms, submits not exercised | WORKS (load) |
| ERP Overview | enterprise overview | Load clean (451,080 B); modules/alerts/activity/charts; 5 in-page admin links probed HTTP 200 | **WORKS** |
| CEO Dashboard | executive overview | Load clean (405,494 B); rich KPI cards; 5 in-page admin links probed HTTP 200 | **WORKS** |
| CFO Dashboard | financial overview | **DEBUG strings in headings found & removed** (see below); re-probed 0 occurrences | **WORKS** |
| Finance Dashboard | money workflow | Load clean (397,916 B) as Money Workflow Dashboard; bank balances ₹0 | WORKS (load) |
| Sales Dashboard | sales pipeline overview | Load clean (409,656 B); pipeline counts; 6 in-page admin links probed HTTP 200 | **WORKS** |

## Bugs found & fixed during this audit

- **Fabricated 99.9% health/uptime on CTO + ERP dashboards.** `AdminController`
  fell back to a hardcoded `99.9` when no activity logs existed in 24h (or on
  error), views repeated the `?? 99.9` fallback, `RoleBasedDashboardController`
  hardcoded `$data['uptime'] = '99.9%'`, and `getSystemHealth()` returned
  `rand()` cpu/memory/disk. Fixed: controller fallbacks → `null`, views render
  `—` when unknown (`app/views/admin/dashboard.php`,
  `app/views/admin/erp/overview.php`, `app/views/dashboard/cto_dashboard.php`),
  `getSystemHealth()` returns nulls. Re-probed live: `99.9` count 0 on
  `/admin/dashboard/cto` and `/admin/erp`. Adjacent same-pattern fix (syntax
  checked, page belongs to Phase 5): `app/views/employee/it_dashboard.php` fallback.
- **Debug strings rendered in CFO headings.** `CFO Dashboard DEBUG START` and
  `Top Performers DEBUG: tp=isset` (`app/views/admin/dashboards/cfo.php:4,53`)
  removed; re-probed 0 occurrences on `/admin/cfo-dashboard`.

## Note

- Five sidebar labels (Director, IT, Marketing, Operations, Super Admin
  dashboards) all point at `/admin/erp`. No dedicated admin routes exist
  (`routes/web.php` has only the employee-side it/marketing dashboards).
  Marked ISSUE above — **NEEDS-OWNER**: build dedicated pages, point at the
  employee-side equivalents where suitable, or relabel the sidebar entries.
- `/admin/dashboard` redirects to `/admin/erp` (effective URL verified), so
  the "Dashboard" and "ERP Overview" sidebar entries land on the same page.
- All 19 entries: HTTP 200, admin sidebar present, zero error markers
  (Fatal/SQLSTATE/1054/1064/HY093) in rendered HTML. Org-wide link
  reachability is separately covered by today's 369-link sweep
  (`AUTONOMOUS_LOG.md`, 2026-12-06 08:15).
- No GET filters or tabs exist on these pages (dashboard forms=0; Visits/API
  Keys forms are CSRF POSTs), so no safe-interaction probes beyond load +
  interlink checks were available; chart rendering is client-side JS and was
  not exercised. CM dashboard renders a "+12% this month" figure from its
  data array; that computation was not traced in this pass.
- "WORKS (load)" = correct heading/content, no error; internal submit not
  exercised. Bold **WORKS** = content measured and/or fix verified live.
