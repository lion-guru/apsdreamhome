# Staff Dashboards — Design + v1 Rollout (2026-12-09)

Status: **v1 shipped 2026-12-09** (mapping + menu grants, probed live).
Owner spec was delegated ("tum dekh lo" pattern from the franchise round);
this doc records the evidence and decisions so the choices are reviewable.

## Evidence first: which dedicated dashboards actually exist?

`RoleBasedDashboardController` department methods (verified by read):

| Route | Handler | Reality |
|---|---|---|
| `/admin/sales-dashboard` | `Admin\SalesManagerDashboardController@index` | **Real view** (`admin/sales_dashboard/index`) |
| `/admin/finance` | `Admin\MoneyWorkflowController@dashboard` | **Real** (money-workflow desk; parallel lane active there) |
| `/admin/dashboard/hr` | `RoleBasedDashboardController@hr` | **Real view** (`dashboard/hr_dashboard`) |
| `/admin/dashboard/it` | `@it` | **Built 2026-12-09** (live widgets/log; see second-pass note below) |
| `/admin/dashboard/marketing` | `@marketing` | **Built 2026-12-09** (campaigns/blog/offers + leads-by-source) |
| `/admin/dashboard/operations` | `@operations` | **Built 2026-12-09** (attendance/leaves/dept-requests/support widgets) |
| `/admin/dashboard/finance` | `@finance` | Redirects to `/admin/finance` |
| `/admin/dashboard/sales` | `@sales` | Redirects to `/admin/sales-dashboard` |
| `/telecaller/dashboard` | `TelecallerPortalController@dashboard` | Real, but guard allows only telecaller/telecalling_executive/admin/super_admin/manager (`TelecallerPortalController.php:66`) |

Menu-grant reality (verified live DB): **no staff role held a `can_view`
grant on any dashboard menu item**; only managers did (sales_manager →
sales-dashboard, finance_manager → finance). `requireAdmin()` bounces
ungranted roles to `/admin/dashboard`, so mapping a staff role to a
dedicated dashboard without a grant recreates the department_manager
redirect loop. Grants are therefore part of the change, not an afterthought.

## Decisions (v1, shipped)

| Role | Lands on | Why (evidence) |
|---|---|---|
| `sales_team_lead` | `/admin/sales-dashboard` | Real dashboard; RBAC `sales.view.team`; grant seeded (menu 6) |
| `senior_accountant` | `/admin/finance` | Real money-workflow dashboard; RBAC `financial.view.all`/`invoice.*`; grant seeded (menu 5) |
| `accountant` | `/admin/finance` | Same as above (RBAC `financial.view`, `invoice.create/view`) |
| `team_lead` | `/admin/dashboard` (generic role view) | No dedicated team-lead dashboard exists; generic view already team-scopes stats for this role |
| `telecalling_lead` | `/telecaller/dashboard` (team queue) | Guard extended 2026-12-09 (second/third pass): lead sees team-assigned queue (telecaller-family users), own follow-ups/visits unchanged; team-queue actions are read-only (assignee shown, no log/release forms) |
| `support_lead` | `/admin/dashboard` (generic, team-scoped) | No dedicated support-lead dashboard route exists in admin; employee-portal support designations cover CS work |
| `developer` | `/admin/dashboard` (generic) | `it()` is an ERP redirect (no IT view exists); generic role view carries the developer stats branch (`active_users_online`) |
| `content_writer`, `graphic_designer` | `/admin/dashboard` (generic) | `marketing()` is an ERP redirect (no marketing view); generic view carries their `active_campaigns` stat |
| `data_entry_operator`, `backoffice_staff` | `/admin/dashboard` (generic) | No department dashboard exists for these seats; generic stats are the honest landing |

Alignment points changed together: `RoleBasedDashboardController` index map,
`AuthSessionTrait` redirect map, and the `admin_role_menu_permissions`
grants (`seed_staff_dashboard_grants_20261209.php`, idempotent).
Probed: all three mapped roles land correctly via **both** admin and generic
doors; sales_manager/finance_manager regressions PASS; team_lead/developer
generic landings unchanged PASS.

## Second pass shipped 2026-12-09 (owner "do next")

- **Real IT dashboard built**: `RoleBasedDashboardController@it` now renders
  `dashboard/it_dashboard` (users total, online-15m, active API keys, today's
  error-log count + recent error lines, PHP version, nightly DAILY 15-18
  list). `it_manager`, `senior_developer` and `developer` land there via
  both doors (probed PASS). Marketing/operations remain ERP redirects
  (views still unbuilt — next product decision).
- **`telecalling_lead` mapped to `/telecaller/dashboard`** (guard extended
  in `TelecallerPortalController::requireTelecaller`; both login doors
  probed PASS). Note the portal shows own queue + claimable pool; a
  team-queue view for leads is still a follow-up.
- **Generic-door telecaller bug fixed**: trait redirect for `telecaller`
  pointed at `/employee/dashboard` (needs-resolution bounce to login);
  now `/telecaller/dashboard` (probed PASS; admin door was always correct).
- **Web parity for agreement-signed notifications**: implemented
  `BookingNotificationService::sendAgreementSigned()` (email/SMS/WhatsApp,
  mirroring `sendAgreementExecutedNotification`) and removed the dead
  `method_exists` guard in `Front\UserController::signAgreement` — web
  self-sign now actually notifies (mobile already had its in-app path).
  Whole-tree PHPStan returned to `[OK]` with this change.

## Third pass shipped 2026-12-09 (owner "do next")

- **Real Marketing dashboard built**: `dashboard/marketing_dashboard`
  (campaigns total/sending, blog posts, promo offers, leads-by-source,
  recent campaigns). `marketing_manager`, `content_writer`,
  `graphic_designer` land there (RoleBased map + trait map + seeded grants
  on menu 585).
- **Real Operations dashboard built**: `dashboard/operations_dashboard`
  (attendance today, pending leaves, department requests pending,
  support tickets open, recent requests/tickets).
  `operations_director`, `operations_head`, `operations_manager` and
  `support_lead` land there (grants seeded on menu 586).
- All seven landings probed PASS via admin/generic doors with correct
  identities and widget needles; manager regressions unchanged.
- Fourth pass same day (owner "do next"): `support_lead` remapped from
  operations generic to the real support desk `/admin/support-tickets`
  (grant on menu 14 verified pre-existing; both doors probed PASS).
  Franchise portal depth pages shipped alongside
  (`/franchise/team|bookings|commissions`, scoped lists).

## Follow-ups (owner-gated product work, not done silently)

1. Build real IT/marketing/operations dashboards (new views) if those
   departments want dedicated landings — until then ERP/generic is correct.
2. Telecaller portal for `telecalling_lead`: DONE 2026-12-09 (guard
   extended + team queue). Remaining polish: lead-side assignment actions
   on team leads (assign/reassign from the portal) is a separate product
   decision.
3. Support lead: dedicated support desk landing (employee portal CS
   designations vs admin support pages) needs a spec pick.
4. Menu grants are tenant-1 seeded; other tenants need their tenant admin
   to grant the same menu items (by design — grants are per-tenant rows).
