# QA / Test Accounts Registry

Last updated: 2026-12-05. Owner: admin. **Do not delete automation accounts** —
deactivate (`status='inactive', is_active=0`) instead, and only after checking
references (bookings, referrals, wallet rows). Deletion orphans money/history rows.

## Automation-critical accounts (test_login targets)

`AuthController::handleTestLogin()` picks the **first user by id** for a role
(no status filter), so these accounts keep smoke/master probes working.
Deactivating a target silently shifts the probe to the next account of that role.

| test_login mode | Role picked | Account today |
|---|---|---|
| 1, 2 | super_admin/admin (then manager) | id 1 — Admin User, admin@apsdreamhome.com |
| 3 | telecaller | id 129197 — Telecaller User |
| 4 | employee | id 8 — QA Employee (renamed 2026-12-05; was "Test Emp …") |
| 5 | associate | id 2 — Agent One, agent1@apsdreamhome.com |
| 6 | agent | agent@apsdreamhome.com (seeded) |
| 7 | customer | id 3 — Customer One, customer1@apsdreamhome.com |

The `?test_login=` bypass is dev-only: disabled when `APP_ENV=production`
(also covered by the Production Checklist gate `test_login_disabled`).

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

Test Emp ×3 (9–11), Test Agent (6), Test Associate (53), MLM Agent L1A/B
(2090–2091), Deep SM ×7 (2106–2112), Test Customer (128492),
Rohit Sharma (129003, has 2 plot bookings), Meera Patel (129004, 1 booking).
All are `status='inactive', is_active=0`. Bookings/referrals stay intact.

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
  with 2FA off.
- [ ] Enable 2FA for super_admin/admin accounts.
- [ ] Confirm `APP_ENV=production` (test_login bypass disabled; Production
  Checklist `test_login_disabled` item green).
- [ ] Replace each QA seat account with the real person's account
  (deactivate the QA account when the person joins — see seat rule above).
