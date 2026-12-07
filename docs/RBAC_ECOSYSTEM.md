# RBAC Ecosystem — Roles, Posts, Portals & Mobile Menus

Single reference for who sees what in the mobile app, and how a new post
gets its menu. Owner-confirmed direction (2026-12-07): every employee type
sees only their own work; power roles see everything; AI-agent employees
work through the same staff surfaces.

## Layer model

| Layer | Source of truth | Notes |
|---|---|---|
| Departments | `departments` (12 rows) | Canonical master data, tenant 1 seeded |
| Posts (designations) | `designations` (75 rows): name, department_id, level 1–5, salary band, `sub_role`, web `dashboard_view` | Many people can hold the same designation; each user keeps their own data scope |
| Staff sub-roles | `designations.sub_role` (26 slugs, e.g. `employee_sales_executive`) | The RBAC key for staff menus |
| Users role | `users.role` (~57 historic strings) | Normalized in app + API to one of 5 portals (below) |
| Web admin menus | `admin_menu_items` (464) + `admin_role_menu_permissions` (by `users.role`, view/create/edit/delete) | Web back-office sidebar. Unchanged by the mobile manifest |
| **Mobile staff cards** | **`staff_access_cards`** (tenant, sub_role, card_key/title/route) seeded by `scripts/seed_staff_access_cards.php` | Mobile employee dashboard renders these; code manifest in `MobileAdminApiController::employeeAccessManifest` is fallback for unseeded tenants |
| AI-agent staff | `ai_agents` / `ai_employee_tasks` (web AI Employee Desk) | AI agents execute backend tasks; staff reach the AI assistant via the `ai_assistant` card (`/ai-agent`). Power roles supervise from admin web/mobile AI modules |

## Portals (users.role → app home)

| Portal | Roles (normalized) | Home | Shell |
|---|---|---|---|
| admin | super_admin, admin, ceo, coo, cfo, cto, cmo, chro, director, manager, department_manager, project_manager, property_manager, land_manager, it_manager, *_director, *_head | `/admin` | AdminShell |
| associate | associate, senior_associate, associate_team_lead, franchise_owner | `/associate/dashboard` | AssociateShell |
| agent | agent, senior_agent, sales_team_lead | `/agent/dashboard` | AgentShell |
| employee | employee, hr*, finance*, *accountant*, legal*, operations*, construction*, sales_*, marketing_*, developer*, it, support*, telecall*, team_lead, data_entry_operator, backoffice_staff, content_writer, graphic_designer | `/employee/dashboard` | EmployeeShell |
| customer | customer, premium/verified/guest_customer, investor, builder, farmer | `/customer-dashboard` (or public home) | CustomerShell |

Implemented twice, keep in sync: Dart `User` getters (`user_model.dart`,
`defaultRouteForRole` in `app_router.dart`) and PHP `portalForRole()`
(`MobileAdminApiController`). Route-prefix guards send forbidden areas to
`/access-denied` (honest page), never a blank shell.

## Departments → posts → mobile cards

Base cards for every staff sub-role (`sub_role = 'BASE'`):
Attendance `/employee/check-in` · My Tasks `/employee/tasks` ·
Quick Send `/quick-send` · AI Assistant `/ai-agent` · Support Tickets
`/support-tickets`.

| Department (master) | Designations (level 1–5) | sub_role | Extra mobile cards |
|---|---|---|---|
| CEO Office (9) | CEO, COO, Director, Executive Assistant | super_admin / admin / director / employee_general | Admin Panel (power roles) |
| Investment & Finance (2) | CFO, Finance Manager, Sr. Accountant, Accountant, Accounts Executive, Tax Consultant | employee_finance_manager / employee_finance_executive | Demand Letters, EMI Schedule, Payment History, My Bookings |
| Real Estate Sales (1) | Sales Director/Manager, Sr./Jr. Sales Executive, Telecalling Lead, Sr. Telecaller, Telecaller | employee_sales_manager / employee_sales_executive / employee_telecalling_lead / employee_telecaller | Leads & CRM, Book Site Visit, WhatsApp Templates |
| Marketing & Branding (7) | Marketing Director/Manager, Brand Manager, Digital/Performance Marketer, Content Writer, SEO, Social Media Exec, Graphic Designer | employee_marketing_manager / employee_marketing_executive | WhatsApp Templates, Colonies |
| Land & Acquisition (11) | Land Director/Manager, Sr. Surveyor, Surveyor, Liaison Officer, Land Executive | employee_land_manager / employee_land_executive | Colonies, Colony Health, Book Site Visit |
| Construction & Projects (10) | Project Director/Manager, Sr./Site/Jr. Engineer, Supervisor, Quality Inspector, Safety Officer | employee_project_manager / employee_site_engineer | Colonies, Colony Health, Book Site Visit |
| Legal & Documentation (5) | Legal Advisor, Sr. Legal Executive, Legal Executive, Document Manager, Compliance Officer | employee_legal_advisor / employee_legal_executive | Agreements & E-Sign, Legal Documents, RERA Lookup |
| Human Resources (6) | HR Director/Manager, Sr. HR Executive, HR Executive, HR Assistant, Recruiter, Payroll Executive | employee_hr_manager / employee_hr_executive | Base only — **no HR mobile pages yet (gap)** |
| Customer Support (3) | Customer Success Head, Relationship Manager, Sr./Support/Care Executive | employee_cs_manager / employee_cs_executive | WhatsApp Templates, My Bookings |
| IT & Systems (8) | IT Director/Manager, Sr./Jr. Developer, System Admin, Data Analyst, UI/UX Designer | employee_it_manager / employee_it_executive | Tools Hub |
| Billing & Accounts (4) | (operations posts moved to dept 12 by seed script) | employee_ops_* (see Operations) | — |
| Operations (12) | Operations Director/Manager, Admin Executive, Office Administrator, Vendor Manager, Store Keeper, Driver, Security Guard, Peon | employee_ops_manager / employee_ops_executive | Colonies, Colony Health, Book Site Visit, Tools Hub |

Seed script also repairs the historic mis-filing: the 9 Operations
designations sat under department 4 (Billing & Accounts) leaving
department 12 empty; they now belong to Operations.

## Data scope (same post, own work)

Cards route to pages whose APIs are user-scoped, so two Sales Executives
never see each other's rows:

| Data | Scope key | Where |
|---|---|---|
| Tasks | `tasks.assigned_to = users.id` (+ `department` pool rows with NULL assignee) | Employee Tasks, dashboard counters |
| Attendance | `employee_checkins.employee_id` (via `employees.user_id`), geo zones per employee | Check-In page, dashboard attendance |
| Leads/CRM | CRM APIs by assigned owner | `/employee/crm` |
| Site visits | `site_visits.agent_id` | Agent pages |
| Announcements | `company_announcements` audience all/department/role/specific | Dashboard announcements |
| Bookings/commissions | `associate_id` / beneficiary | Partner pages |

Level ≥4 (manager/head) posts are expected to grow team-scoped views
(team attendance, team leads) — no such mobile pages exist yet; the
manifest intentionally does not link to non-existent pages.

## Known gaps (honest backlog, not faked)

- No mobile HR pages: leave requests, payslips, team attendance approval,
  onboarding. Tiles that need them show the honest web-portal message.
- No mobile finance approvals, site-progress updates or legal-verification
  queues — those workflows live in the web back office today.
- `employees.department`/`designation` are still free text on the employee
  row; the API resolves sub_role by matching `designations.name`
  (collation-safe). Long-term: store `designation_id` on `employees`.
- `staff_access_cards` seeded for tenant 1 only; other tenants use the
  code fallback manifest until the seed runs per tenant.

## Adding a new post (checklist)

1. Insert the designation (`designations`: name, department_id, level,
   sub_role, salary band) — or extend an existing sub_role.
2. Add its cards to `scripts/seed_staff_access_cards.php` `$bySubRole`
   and re-run the script (idempotent).
3. If a new `users.role` string appears in production, add it to both
   portal mappings (Dart getters + PHP `portalForRole`) in the same commit.
4. Verify: login as that role, dashboard shows exactly its cards; a
   forbidden route lands on Access Restricted, never blank.
