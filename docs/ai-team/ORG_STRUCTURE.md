# Company Departments & Roles (canonical map)

Last updated: 2026-12-05. Sources of truth: `departments` table (12 rows),
`RBACManager` role constants + `$roles` metadata, `users.role` ENUM,
`employee_designation_roles` (employee-portal sub-roles),
`admin_role_menu_permissions` (who may see/open admin pages).

Authority principle: **super_admin (platform owner) and admin (business
admin) run the control tower.** The route guard always passes both
(`AdminController::requireAdmin`); their menus show everything
(tenant-filtered for SaaS tenants). Every other role sees only its own
departments' pages. See `QA_ACCOUNTS.md` for account ids.

## Departments (DB `departments`, code → head role → team roles)

| # | Department (code) | Head (RBAC role) | Team roles | Portal |
|---|---|---|---|---|
| 1 | CEO Office (EXEC) | ceo (super_admin = owner) | director, admin (business admin, cross-dept) | Admin |
| 2 | Investment & Finance (FIN) | cfo, finance_director, finance_head | finance_manager, senior_accountant, accountant, chartered_accountant (CA advisor) | Admin (/admin/finance) |
| 3 | Billing & Accounts (BILL) | finance_head (shared with FIN) | finance_manager, accountant (billing/collections ops) | Admin |
| 4 | Real Estate Sales (SALES) | sales_director | sales_manager, sales_team_lead, telecalling_lead, telecaller, telecalling_executive | Admin + Employee |
| 5 | Marketing & Branding (MKTG) | cmo, marketing_director | marketing_manager, content_writer, graphic_designer | Admin + Employee |
| 6 | Land & Acquisition (LAND) | department_manager (assigned) — **gap: no dedicated land RBAC role** | land designations via employee portal (`employee_land_manager/executive`) | Employee |
| 7 | Construction & Projects (CONST) | construction_director | project_manager; site engineers/supervisors via designations (`employee_site_engineer`) | Admin + Employee |
| 8 | Legal & Documentation (LEGAL) | legal_head | legal_advisor; legal executives/compliance via designations (`employee_legal_*`) | Admin + Employee |
| 9 | Human Resources (HR) | chro, hr_director, hr_head | hr_manager; HR executives/recruiter/payroll via designations (`employee_hr_*`) | Admin + Employee |
| 10 | IT & Systems (IT) | cto | it_manager, senior_developer, developer | Admin + Employee |
| 11 | Operations (OPS) | operations_director, operations_head | operations_manager; ops designations (admin exec, vendor mgr, store keeper, driver, guard, peon) | Employee |
| 12 | Customer Support (CS) | support_lead | support_executive (CS designations: relationship mgr, support/customer-care execs) | Employee + Admin |

## External channel (not departments — partner portals)

- **Associates (MLM channel):** senior_associate, associate_team_lead, associate — Associate portal.
- **Agents:** senior_agent, agent — Agent portal.
- **Franchise:** franchise_owner — Franchise scope under Admin/Associate surfaces.
- **Customers:** customer (base), premium_customer, verified_customer,
  guest_customer tiers — Customer portal (`/user/dashboard`).
- Lead stages (hot/warm/cold_lead, guest) are **not** login roles.

## Cross-department authority

- **super_admin** — platform: tenants, billing/plans, godmode, backup, cache,
  menu permissions, platform settings (SUPERADMIN_ONLY_URLS, tenant-filtered).
- **admin** — business control tower: ERP Overview, all dashboards (CEO/CFO/
  Finance/Sales), API keys, every operational module. Menu = super_admin's
  menu (verified 398 = 398 items).
- **ceo** — CEO dashboard + sales dashboard + ERP (view-led).
- **cfo** — CFO dashboard + Finance dashboard + ERP (approvals).
- **manager / directors / managers** — own department + ERP subsets.
- **employee_portal designations** — daily work inside one department
  (75 designation→sub-role mappings in `employee_designation_roles`).

## Known gaps / notes

- LAND has no RBAC head role; Land Director/Manager exist only as employee
  designations (`employee_land_manager`). Add a `land_manager` RBAC role only
  if Land gets its own admin surface.
- `departments.head_user_id` assigned 2026-12-05 to each department's QA head
  account (see QA_ACCOUNTS.md); replace with the real person's user id as
  people join.
- Employee `department` strings are free text ("Finance", "Sales", …) and do
  not exactly match `departments.name` ("Investment & Finance"); the
  designation map table is the joining source of truth.
- Builder/investor/farmer exist only as legacy ENUM values (old portals);
  not part of the current org.
