# Mobile Admin Parity Plan (2026-12-17)

Owner decision (CEO/lead-dev hat): make the Flutter admin side mirror the whole web
admin sidebar natively, with real list/detail/action workflows wherever a safe data
source exists, and an honest, visible status everywhere else. Nothing may be silently
dropped: every menu entry must resolve to a native screen.

## Inventory (measured, not estimated)

| Surface | Count | Source |
|---|---|---|
| Web admin sidebar rows | 512 | `admin_menu_items` (live DB) |
| Distinct sidebar URLs | 445 | same (402 `/admin/*`, 41 `/employee/*`, 1 `#`, 1 other) |
| Flutter admin pages today | 45 files | `mobile/apsdreamhome_app_v2/lib/presentation/pages/admin/` |
| Flutter admin API endpoints today | ~130 | `routes/api.php` (`/api/v2/mobile/admin/*`) |
| Native menu aliases today | ~35 exact + ~30 prefixes | `lib/core/services/admin_menu_service.dart` |

Today every sidebar entry without a native alias opens the website in an external
browser. That is the gap this plan closes.

## Architecture

### 1. Admin Module Engine (backend)

`config/admin_modules.php` is a **code-owned registry** (never user input) of module
descriptors keyed by slug. Each descriptor declares:

- `web_url` / `web_prefix` - which sidebar URL(s) it owns
- `source` - table (or safe static SELECT), primary key, tenant column, hidden columns
- `list` - whitelisted columns, searchable columns, filterable columns, fixed ORDER BY
- `detail` - column whitelist / grouping
- `actions` - whitelisted, typed actions only (`update` with a fixed field + option
  allow-list, or an explicitly registered service callable)

`app/Http/Controllers/Api/AdminModuleApiController.php` exposes:

- `GET /api/v2/mobile/admin/module-catalog`
- `GET /api/v2/mobile/admin/module/{slug}` (search, filters, pagination)
- `GET /api/v2/mobile/admin/module/{slug}/{id}`
- `POST /api/v2/mobile/admin/module/{slug}/{id}/action/{action}`

Hard rules: `ApiAdminRoleMiddleware`; tenant scope from `$this->tenantId()` whenever the
registry declares a tenant column; placeholders for every value; table/column/order
names come only from the registry; sensitive columns are denylisted globally
(passwords, tokens, secrets); actions are idempotent-safe updates or explicitly
registered callables; every action returns the resulting row.

### 2. Admin Module Engine (Flutter)

- `lib/data/services/admin_module_service.dart` - catalog/list/detail/action client
- `lib/presentation/pages/admin/module_engine/` - list, detail, action sheet,
  section hub, shared widgets (empty/error/loading states, dynamic field renderer)
- Routes: `/admin/modules/:slug`, `/admin/modules/:slug/:id`, `/admin/sections/:section`
- `admin_menu_service.dart`: every synced menu entry resolves to a native route -
  bespoke alias first, then registry module by URL/prefix, then its section hub.
  The "open on website" affordance stays inside the module page as a secondary
  escape hatch, never as the primary destination.

### 3. Parity ledger (proof nothing is missed)

`scripts/mobile_admin_parity.php` cross-checks the live sidebar against the registry +
aliases and writes `docs/MOBILE_ADMIN_PARITY.md`: every distinct URL with its native
destination and status. It exits non-zero if any URL is unresolved, so it is a gate,
not a report.

### 4. E2E / verification

- PHP registry test: every descriptor validates against the live schema; every hidden
  column is real; every action field is whitelisted.
- Flutter tests: model parsing, list/detail/action widget flows with a fake client,
  menu resolution (DB entry -> native route, never a silent browser fallback).
- Live API smoke with a QA admin Bearer token (read-only GETs; one recomputable
  cache action at most).
- Gates: `php -l`, PHPStan, master suite, `flutter analyze`, `flutter test`.

## Execution order

1. Engine foundation (backend registry/controller/routes + Flutter service/screens/router).
2. Registry expansion section by section (finance, hrm, crm, colonies, mlm, legal,
   marketing, ai_tech, ...) with the parity script driving the remaining list to zero.
3. Richest workflows for the desks that need bespoke forms/actions.
4. Tests + gates + live smoke.
5. Multi-agent review (reviewer + security) on the diff.

## Navigation surfaces

- Drawer: full DB-synced menu with an in-drawer search box (400+ entries, like the web sidebar search).
- `/admin/modules` Module Directory: searchable catalog of every native module grouped by section, with action counts and section-hub chips (reachable from the admin top bar's search icon).
- `/admin/sections/{section}` Section Hub: every sidebar entry of one section, each routed to its native screen.

## Implementation status (2026-12-17)

- [x] Backend registry (`config/admin_modules.php` + `config/admin_modules.d/*.php`)
- [x] `AdminModuleApiController` (catalog / list / detail / action) with sidebar-RBAC
      per module, tenant scoping, allow-listed columns, audited actions
- [x] Routes under `/api/v2/mobile/admin/module*`
- [x] Flutter models/service + list/detail/section-hub screens + router wiring
- [x] Drawer resolution: bespoke screen -> module screen -> section hub (never web-first)
- [x] Parity ledger gate `scripts/mobile_admin_parity.php` (wired into the master suite)
- [x] Live API smoke `scripts/mobile_admin_api_smoke.php` (login + every module read)
- [x] Flutter unit/widget tests (`admin_module_engine_test`, `admin_module_pages_test`)
- [x] Registry expansion across all sections: **199 modules** (3 parallel section agents + hub-closure + AI-tech pass)
- [x] Dashboard family mapped natively (28 URLs -> admin dashboard / telecaller desk)
- [x] Service-backed actions (`type => 'service'`): first one `leads -> Re-score churn risk`
      (recomputable cache; live-proven idempotent; row-scope denies other users' leads)
- [x] CSV export per module (`/module/{slug}/export` + list-screen export button -> share sheet;
      allow-listed columns, 5000-row cap, formula-injection guard; live-verified 349/349 smoke)
- [x] Device integration E2E (`integration_test/admin_admin_e2e_test.dart`): boots the app,
      logs in as admin through the UI, opens the drawer, searches, opens the FAQs module -
      PASSED on the emulator (19s)
- [x] Security review of the engine (independent security agent) - 1 HIGH, 2 MEDIUM,
      7 LOW findings; all HIGH/MEDIUM/LOW fixed and re-gated, pre-existing
      rate-limit caveat logged as D-071 OPEN in `docs/DEFECT_REGISTER.md`

## Measured coverage (2026-12-18)

Live sidebar: 440 distinct URLs (398 `/admin`, 41 employee portal, 1 placeholder).

| Status | Count | Meaning |
|---|---|---|
| BESPOKE | 125 | Dedicated Flutter desk exists (incl. 28 dashboard URLs mapped to the admin dashboard / telecaller desk) |
| MODULE | 153 | Native module list/detail screen |
| HUB | 121 | Native section hub (menu only) |
| EMPLOYEE | 41 | Employee portal URL |
| UNRESOLVED | 0 | - |

Registry: **199 modules** across the core file and 6 section files.
Every URL has a native destination. The 121 hub-only URLs are dashboards
with no mobile equivalent, analytics, calculators, import tools, config/provider
setup forms and global/RBAC tables with no tenant column - deliberately not
fake list desks. Full per-URL ledger: `docs/MOBILE_ADMIN_PARITY.md`.

## Device E2E (2026-12-18, emulator `aps_test`, Android, 1080x2400)

Debug APK built with `API_BASE_URL=http://10.0.2.2/apsdreamhome`, installed on a
clean app data state, driven through `adb` + UI Automator:

- Admin login (debug test-account autofill -> Sign In) landed on the **native
  admin dashboard** (users/associates/bookings/revenue tiles) - no web redirect.
- Drawer opened with the DB-synced web menu (AI & TECH first, same order as web).
- Tapped `IoT Smart Property` (previously a browser-only entry) -> **native
  AI & TECH section hub**, "39 entries".
- `apsdreamhome://admin/modules/faqs` -> **native FAQs module list**: "6
  record(s) - page 1/1", status filter, live FAQ rows.
- Tapped a row -> **native detail**: all allow-listed fields + Activate /
  Deactivate actions + the secondary "open full workflow on website" button.
- Drawer search box: typed `faq` -> 443 entries filtered to `CONTENT > FAQs Manager`.
- Pinned drawer `Module Directory` entry -> **native directory**: "198 modules ·
  22 sections", section chips, module tiles with action counts and read-only reasons.
- Other seats on the same build: **Employee** login -> native employee dashboard
  (attendance, tasks, quick actions); **Associate** login -> native associate
  dashboard (referral code, earnings, team/commissions/payouts). Admin session
  restored afterwards. No web redirect on any seat.
- Admin shell top bar fixed: it rendered under the system status bar (icons
  untappable). Now wrapped in SafeArea + full-width title; verified on device by
  tapping the search icon -> Module Directory opens.

Screenshot evidence captured during the run (not committed). The emulator
package remains installed for further runs.

## Security review outcome (2026-12-18)

Independent security agent: 1 HIGH, 2 MEDIUM, 7 LOW, plus INFO notes.
All HIGH/MEDIUM/LOW fixed in the engine and verified:

- HIGH row-level authz bypass -> registry `source.scope`; live proof: telecaller
  leads = 2 rows (all `assigned_to` self) vs admin 16.
- MEDIUM actions gated by `can_view` -> now `can_edit` (non-admin roles).
- MEDIUM prefix-only sensitive guard -> broadened deny-list + runtime drop +
  parity validation (10 registry columns cleaned).
- LOWs: RBAC aligned with the web gate, strict prefix LIKE, scoped/idempotent
  action read-back, loud soft-delete failure, page cap, Flutter pk parse,
  parity validation of order/soft-delete columns.
- Pre-existing rate-limit path caveat logged as D-071 (OPEN) - not introduced
  by this work.

New regression test `testing/mobile_admin_module_security_test.php` (live API):
17/17 checks - 401/403/404/400 matrix, row scope, no sensitive keys across all
195 modules, and 82 action POSTs rejected before any UPDATE.



## Honesty rules

- A module with no safe data source renders its real submenu, its real web link, and
  an explicit "data source not registered yet" badge. It never shows fabricated rows.
- "Stored" is not "working": actions only appear when the registry can really perform
  them end to end.
- Employee self-service URLs are mapped to the existing employee screens; they are
  not duplicated as admin modules.
