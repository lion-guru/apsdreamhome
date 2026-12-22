# QA / Test Accounts Registry

Last updated: 2026-12-09. Owner: admin. **Do not delete automation accounts** —
deactivate (`status='inactive', is_active=0`) instead, and only after checking
references (bookings, referrals, wallet rows). Deletion orphans money/history rows.

**Tester handout:** [`docs/TESTER_LOGIN_DETAILS.md`](../TESTER_LOGIN_DETAILS.md) —
all 68 accounts below were verified 2026-12-09 with a real email+password
login (browser for the main portals, HTTP POST probe for the rest), not just
`password_verify`. Standard QA password for every account in this registry:
`Aps@2026` (local/dev testing only, never production — see deploy checklist).

## Automation-critical accounts (test_login targets)

The dev `?test_login=` bypass picks the **first user by id** for a role
(no status filter): admin path is the inline block in
`AdminAuthController::adminLogin()` (`app/Http/Controllers/Auth/AdminAuthController.php:37-64`),
generic `/login` uses `AuthController::handleTestLogin()`
(`app/Http/Controllers/Auth/AuthController.php:541`), and `/employee/login`
uses `EmployeeController::handleTestLogin()`
(`app/Http/Controllers/Employee/EmployeeController.php:2883`, DB-picked since
2026-12-09 — previously a synthetic `employee@test.com` identity; mode 4 now
lands as QA Employee on both URLs, verified live). Deactivating a target
silently shifts the probe to the next account of that role.

| test_login mode | Role picked | Account today |
|---|---|---|
| 1 | super_admin/admin/manager | id 1 — Admin User, admin@apsdreamhome.com |
| 2 | super_admin/admin | id 1 — Admin User, admin@apsdreamhome.com |
| 3 | telecaller | id 129197 — Telecaller User, telecaller@apsdreamhome.com |
| 4 | employee | id 8 — QA Employee, test_1771178655@example.com |
| 5 | associate | id 2 — Agent One, agent1@apsdreamhome.com |
| 6 | agent | id 36 — Agent Smith, agent@apsdreamhome.com |
| 7 | customer | id 3 — Customer One, customer1@apsdreamhome.com |
| 8 | ceo | id 121723 — CEO User, ceo@apsdreamhome.com |
| 9 | cfo | id 121725 — CFO User, cfo@apsdreamhome.com |
| 10 | cto | id 121724 — CTO User, cto@apsdreamhome.com |
| 11 | coo | id 121726 — COO User, coo@apsdreamhome.com |
| 12 | cmo | id 129198 — Cmo User, cmo@apsdreamhome.com |
| 13 | chro | id 129199 — Chro User, chro@apsdreamhome.com (lands `/admin/dashboard/hr` by design) |
| 14 | team_lead | id 129226 — Team Lead User, team.lead@apsdreamhome.com |
| 15 | telecalling_lead | id 129227 — Telecalling Lead User, telecalling.lead@apsdreamhome.com |
| 16 | sales_team_lead | id 129228 — Sales Team Lead User, sales.team.lead@apsdreamhome.com |
| 17 | support_lead | id 129229 — Support Lead User, support.lead@apsdreamhome.com |
| 18 | senior_accountant | id 129230 — Senior Accountant User, senior.accountant@apsdreamhome.com |
| 19 | accountant | id 129231 — Accountant User, accountant@apsdreamhome.com |
| 20 | developer | id 129232 — Developer User, developer@apsdreamhome.com |
| 21 | content_writer | id 129233 — Content Writer User, content.writer@apsdreamhome.com |
| 22 | graphic_designer | id 129234 — Graphic Designer User, graphic.designer@apsdreamhome.com |
| 23 | data_entry_operator | id 129235 — Data Entry Operator User, data.entry.operator@apsdreamhome.com |
| 24 | backoffice_staff | id 129236 — Backoffice Staff User, backoffice.staff@apsdreamhome.com |
| 25 | franchise_owner | id 129225 — Franchise Owner User, franchise.owner@apsdreamhome.com |

Builder/investor deliberately have no mode: builder authenticates through
its own portal session (`/builder-portal/login`), investor rides the
customer door. Modes 8–25 identity-probed live 2026-12-09.

The `?test_login=` bypass is dev-only: disabled when `APP_ENV=production`
(also covered by the Production Checklist gate `test_login_disabled`).

## Human password-login verified accounts (2026-12-09)

Real email+password login probed end-to-end (all 68 registry accounts).
Landing URLs are in [`docs/TESTER_LOGIN_DETAILS.md`](../TESTER_LOGIN_DETAILS.md);
grouped here by the login page that works:

- **`/admin/login`** (ADMIN_ROLES): admin@, super.admin@, apdreamhomes44@gmail.com,
  admin@apsdreamhomes.com, company@, manager1@, john@, ceo@, cfo@, cto@, coo@,
  director@, department.manager@, cmo@, chro@, telecaller@, employee@,
  test_1771178655@ (QA Employee), sales.director@, marketing.director@,
  construction.director@, finance.director@, hr.director@, operations.director@,
  legal.head@, finance.head@, hr.head@, operations.head@, project.manager@,
  sales.manager@, hr.manager@, marketing.manager@, finance.manager@,
  property.manager@, it.manager@, operations.manager@, legal.advisor@,
  chartered.accountant@, senior.developer@, land.manager@, team.lead@,
  telecalling.lead@, sales.team.lead@, support.lead@, senior.accountant@,
  accountant@, developer@, content.writer@, graphic.designer@,
  data.entry.operator@, backoffice.staff@, franchise.owner@
  (all `@apsdreamhome.com` unless shown in full).
- **`/login`** (generic, role dispatch): customer1@, testuser@example.com,
  premium.customer@, verified.customer@, guest.customer@, investor@, agent1@,
  testassociate@example.com, senior.associate@, associate.team.lead@,
  agent@, senior.agent@, telecalling.executive@, support.executive@,
  farmer@, builder@ (all `@apsdreamhome.com` unless shown in full).
- **Portal-specific pages** (browser/HTTP-verified): `/associate/login` (agent1@),
  `/agent/login` (agent@), `/employee/login` (employee@ + the 11 staff seats),
  `/farmer/login` phone+password (farmer@, phone 9876543054),
  `/builder-portal/login` phone+password (builder@, phone 9876543220).

### Fixes applied 2026-12-09 to make the logins above work

- Users 53 (`testassociate@example.com`) and 128492 (`testuser@example.com`)
  reactivated (`status='active', is_active=1`) — they are the accounts named
  in `docs/USER_MANUAL.md`; they had been deactivated as junk on 2026-12-05.
- `EmployeeController::handleTestLogin()` now DB-picks the first employee row
  (tenant-scoped) instead of the synthetic `employee@test.com` user 7, so
  `/employee/login?test_login=4` and `/admin/login?test_login=4` land on the
  same QA Employee identity (verified live on both URLs).
- `AuthSessionTrait`: associate-family branch extended to
  `senior_associate`/`associate_team_lead`/`senior_agent` (incl. `agent_id`),
  employee branch extended to `telecalling_executive`/`support_executive`,
  farmer lookup fixed to `farmers.email` (the `farmers.user_id` column does
  not exist, so `farmer_id` was never set), and `department_manager` /
  `franchise_owner` redirect map moved off `/admin/dashboard/sales`.
- `RoleBasedDashboardController`: `department_manager` → `/admin/erp`
  (was `/admin/sales-dashboard`, which RBAC-bounced department_manager back
  to `/admin/dashboard` in an infinite redirect loop).
- `Front\UserController::requireCustomerLogin()` accepts the customer tiers
  (`premium_customer`, `verified_customer`, `guest_customer`), and
  `Associate\DashboardController` / `Agent\AgentDashboardController` guards
  accept `senior_associate`/`associate_team_lead`/`senior_agent`.
- `database/migrations/seed_tester_portal_profiles_20261209.php` seeded the
  missing legacy profile rows (idempotent): associates for users
  129222/129223/129224, employees for 129237/129238, farmers for 129328.

### Staff/builder/investor dispatch wiring (fixed 2026-12-09)

These 14 seats previously had valid passwords but no working login path
(role missing from `BaseController::ADMIN_ROLES`, no employee-portal or
portal-guard acceptance, builder auth in the separate `builder_accounts`
table). Root cause: RBAC permissions (`RBACManager`), DB menu permissions
(`admin_role_menu_permissions`, 13–163 per role) and `AuthSessionTrait`
admin keys all intended admin-panel access, but the canonical
`BaseController::ADMIN_ROLES` list was never updated — login and
`requireAdmin()` bounced the roles in an `/admin/erp` ↔ `/admin/dashboard`
redirect loop. Fixed properly (owner-ordered 2026-12-09, all re-probed live):

- `BaseController::ADMIN_ROLES` += team_lead, telecalling_lead,
  sales_team_lead, support_lead, senior_accountant, accountant, developer,
  content_writer, graphic_designer, data_entry_operator, backoffice_staff,
  franchise_owner. Per-route RBAC menu permissions still restrict which
  admin pages each role can open.
- Money APIs tightened in the same change: `PayoutBatchApiController` and
  `CommissionRecalculationApiController` now gate on the new narrower
  `BaseController::FINANCE_STAFF_ROLES` (super_admin/admin/ceo/cfo/director/
  manager + finance chain incl. senior_accountant/accountant) instead of
  `ADMIN_ROLES` — panel access must not imply bank-payout/commission access.
- Employee portal door opened for the 11 staff seats (telecaller pattern):
  `EmployeeController::authenticate` role list + `AuthSessionTrait` employee
  branch extended; `seed_tester_staff_employees_20261209.php` seeded their
  missing `employees` rows (ids 119–129).
- Builder: `seed_tester_builder_account_20261209.php` seeded `developers`
  (id 4) + `builder_accounts` (phone 9876543220 / `Aps@2026`) so
  `/builder-portal/login` works; `AuthSessionTrait` gained a builder branch
  mirroring `BuilderPortalController::doLogin` session shape, so generic
  email login also lands on `/builder-portal/dashboard`.
- Investor: trait redirect map → `/user/dashboard` and
  `Front\UserController::requireCustomerLogin()` accepts `investor`
  (customer dashboard already carries the investor-stats widget).
- AI employees are a separate system (`ai_employees`, Aira/Vivaan/Sahil):
  no login accounts; they operate from the admin AI Hub/Employee Desk.
  The staff seats above are human designation seats in the admin panel.

Migrations are idempotent and re-runnable; QA seats replace with real
people per the seat rule below.

### Next-round hardening (2026-12-09, second pass)

- `test_login` modes **14–25** added (AdminAuthController + generic
  AuthController): 14 team_lead, 15 telecalling_lead, 16 sales_team_lead,
  17 support_lead, 18 senior_accountant, 19 accountant, 20 developer,
  21 content_writer, 22 graphic_designer, 23 data_entry_operator,
  24 backoffice_staff, 25 franchise_owner. All 12 probed live (correct
  identity on `/admin/erp`). Builder/investor deliberately have no mode
  (builder portal has its own session; investor rides the customer door).
- **Unique phones:** 51 QA users shared `9876543220` (plus two other dup
  pairs). Generic login matches email OR phone with `LIMIT 1` and every QA
  account shares one password, so phone login silently landed on the wrong
  identity. `update_tester_unique_phones_20261209.php` reassigned 53 users
  to unique `98765430xx` numbers (idempotent); farmer@ got `9876543054`
  (synced in `farmers`), builder@ alone keeps `9876543220`
  (`builder_accounts` is keyed to it). Phone login probed for developer,
  farmer and builder — each lands on its own identity now.
- **Designation map gaps:** `seed_missing_designation_roles_20261209.php`
  added the five missing `employee_designation_roles` rows (Team Lead,
  Sales Team Lead, Support Lead, Data Entry Operator, Backoffice Staff);
  the other six staff designations were already mapped.
- **Lead dashboard scoping:** `RoleBasedDashboardController::loadRoleStats`
  team-scope now includes telecalling_lead/sales_team_lead/support_lead
  (previously only manager/team_lead/department_manager were team-scoped;
  the other leads saw tenant-wide lead counts).

## Seeded role accounts (pre-existing, keep)

- id 1 Admin User (admin), id 2 Agent One (associate), id 3 Customer One,
  id 4 Manager One, id 68 Employee (employee@apsdreamhome.com)
- Other seeded privileged accounts on the QA password (found by the
  `audit_roles.php` PRIVILEGED QA PASSWORD section): id 43 Admin User
  (admin@apsdreamhomes.com), id 128491 APS Dream Home (company@apsdreamhome.com),
  id 5 Test Admin (apdreamhomes44@gmail.com), id 7 John Doe (manager).
  All 22 privileged accounts currently share the QA password with 2FA off —
  rotate or deactivate before any production deploy.
- ids 121723–121727: CEO/CTO/CFO/COO/Director User (@apsdreamhome.com)

## QA role accounts created 2026-12-05 (ids 129197–129309)

One account per login-capable RBAC role that had none (42 roles) plus the three
customer tiers (premium/verified/guest_customer, after appending them to the
`users.role` ENUM), the super_admin QA account (id 129272), and land_manager
(id 129309, `land_manager` appended to the ENUM the same day), plus
farmer/builder/investor (ids 129328–129330; RBAC constants + metadata added
2026-12-05 — farmer portal dispatch was already live in AuthSessionTrait).
Emails: `<role with dots>@apsdreamhome.com`
(e.g. `sales.manager@apsdreamhome.com`). Passwords use the same standard QA
password as the seeded accounts (see the PASSWORD CHECK section of
`scripts/audit_roles.php`) — local/dev testing only, never production.

Rule: when a real person joins a role, deactivate that role's QA account and
create the person's own account. Never run two live accounts for one seat.

## Deactivated junk test accounts (2026-12-05, do not delete)

Test Emp ×3 (9–11), Test Agent (6), MLM Agent L1A/B
(2090–2091), Deep SM ×7 (2106–2112),
Rohit Sharma (129003, has 2 plot bookings), Meera Patel (129004, 1 booking).
All are `status='inactive', is_active=0`. Bookings/referrals stay intact.
(Ids 53 and 128492 from the original 2026-12-05 list were reactivated
2026-12-09 for tester handouts — see the fixes section above.)

## Never-delete list

1. Any account a `test_login` mode currently resolves to (table above).
2. Seeded role accounts (ids 1–4, 68, 121723–121727).
3. Any user referenced by bookings, leads, wallet/commission, or MLM sponsor
   chains — deactivate instead, always.

## Related guards

- `testing/scan_schema_mismatches.php` — RBAC↔ENUM drift guard (every login
  role must exist in `users.role` ENUM).
- `scripts/audit_roles.php` — sensitive-menu permission audit + duplicate
  menu-item report; exits 1 on allowlist violations.

## Before production deploy (checklist)

- [ ] Rotate passwords of all 22 privileged accounts listed by the
  `audit_roles.php` PRIVILEGED QA PASSWORD section, or deactivate the QA
  accounts that are not needed live. All currently share the QA password
  with 2FA off. Prepared tool: `scripts/rotate_qa_passwords.php` (dry-run
  by default; owner runs with `--execute` + `QA_NEW_PASSWORD` env, scoped
  to QA seats only). **Warning:** never run `scripts/update_all_passwords.php`
  in production — it resets *every* user's password to a hardcoded dev value.
- [ ] Enable 2FA for super_admin/admin accounts.
- [ ] Confirm `APP_ENV=production` (test_login bypass disabled; Production
  Checklist `test_login_disabled` item green).
- [ ] Replace each QA seat account with the real person's account
  (deactivate the QA account when the person joins — see seat rule above).

## Auditing the QA seats (read-only)
`php scripts/qa_password_audit.php` - checks every privileged account (admin panel / money roles) against the standard QA password and reports 2FA status. It changes nothing and never prints a password or hash; `--strict` exits 1 while any seat still shares the password or lacks 2FA.
First run 2026-12-22: 33 privileged accounts, all 33 still on the shared password and 33 without 2FA - rotate/deactivate (owner) and enable 2FA for super_admin/admin before production.
