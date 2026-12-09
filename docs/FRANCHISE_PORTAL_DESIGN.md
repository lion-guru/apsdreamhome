# Franchise Portal — Design Proposal → APPROVED + BUILT v1 (2026-12-09)

Status: **owner decisions taken 2026-12-09** ("tum dekh lo" on model/boundary,
"bono kiya jaye kya" on onboarding): **Option A (scoped partner portal)**,
**own-team data boundary**, **both onboarding paths** (admin-create +
public apply→desk approval). v1 implemented same day (migration
`create_franchise_portal_20261209.php`, Admin FranchiseController, public
FranchiseApplyController, FranchisePortalController dashboard). The sections
below keep the pre-build evidence and options for the record; v1 scope and
limits are listed at the end.

## Current state (verified 2026-12-09)

- `franchise_owner` is a real RBAC role (`RBACManager.php:95`, level 9,
  category Franchise) with a full permission set (`RBACManager.php:1156`:
  dashboard.view, users/leads view-team, property create/edit/all, sales
  create/view-team, commission.view, reports, tasks) and **163 rows** in
  `admin_role_menu_permissions`.
- The single QA seat `franchise.owner@apsdreamhome.com` (user 129225,
  password `Aps@2026`) now logs into the admin panel and lands on the generic
  role dashboard (`/admin/dashboard`) — verified live 2026-12-09.
- There is **no franchise scoping anywhere**: no `franchise*` tables
  (SHOW TABLES LIKE '%franchise%' = 0), no `franchise_id` column convention
  on leads/bookings/users, and no franchise-specific guard. The generic
  dashboard stats for this role are tenant-wide aggregates.
- ORG_STRUCTURE (`docs/ai-team/ORG_STRUCTURE.md:35`) describes it only as:
  "Franchise: franchise_owner — Franchise scope under Admin/Associate surfaces."
- In the mobile app the role routes to the associate dashboard
  (`user_model.dart` `isAssociate` includes `franchise_owner`).

So today a franchise owner seat sees the same tenant-wide surfaces a manager
sees, limited only by menu permissions — there is no partner boundary.

## Decision needed from owner

1. What is a franchise here commercially? (e.g. city/area partner with own
   associate team + commission split, vs. a senior associate grade.)
2. What data boundary should apply? (own team leads/bookings only, vs.
   tenant-wide view-only.)
3. Onboarding: who creates franchise seats, and is a franchise tied to a
   `developers`/partner record like builders, or free-standing?

## Options (pick one; A is recommended if franchise is a real channel)

### Option A — Scoped partner portal (recommended if franchise is a live channel)
- New `franchises` table (id, tenant_id, name, city/territory, owner_user_id,
  commission terms, status) + `franchise_id` on `users` for owner/team seats.
- Scoped queries: franchise dashboard reuses associate surfaces but every
  list/count filters `franchise_id = own` (tenant predicate pattern stays).
- Menu permissions trimmed to the already-seeded 163 (audit which of those
  should survive partner scoping — property.create/edit tenant-wide is the
  risky one).
- Onboarding mirrors builder flow: admin creates franchise + owner seat.

### Option B — Treat as senior-associate grade (no new portal)
- Keep role for RBAC/menu purposes only; remove the expectation of a separate
  portal. Landing stays generic dashboard / associate surfaces in app.
- Simplest; honest if no external franchise partners exist yet.

### Option C — Tenant-shaped isolation
- Franchise as its own tenant (existing multi-tenancy). Heaviest; only if
  franchises must be data-isolated tenants with own users/billing.

## Explicit non-goals until owner picks

- No schema, no guard changes, no menu-permission edits from this doc.
- `FINANCE_STAFF_ROLES` stays the money-API gate; franchise is not in it
  (verified 2026-12-09: franchise_owner ∉ FINANCE_STAFF_ROLES).

## v1 as built (2026-12-09, probed live)

- Tables: `franchises`, `franchise_applications`; `users.franchise_id`.
  QA seed: franchise 1 "QA Franchise (Gorakhpur)", owner seat 129225,
  team seats 129222/129223 linked.
- Admin desk: `/admin/franchises` (create franchise + owner seat in one
  step, add-owner for approved applications, activate/deactivate toggle);
  `/admin/franchise-applications` (approve creates franchise row, reject).
- Public: `/franchise-apply` → pending application (builder-apply pattern,
  duplicate phone+firm guard).
- Portal: `/franchise/dashboard` scoped to own team — counts only in v1
  (team members, leads assigned to team, plot_bookings via team associates,
  commission entry count) + recent team leads + team list. Unlinked seats
  see an honest "not linked yet" state with zeroed cards.
- Landing wiring: trait redirect map + RoleBasedDashboard + test_login
  roleLanding all send `franchise_owner` to `/franchise/dashboard`;
  `AuthSessionTrait` carries `franchise_id` in session.
- Probes PASS: QA seat via generic/admin/test_login=25 doors; admin-create
  owner login; public apply → approve chain (test rows cleaned after).
- v1 limits (follow-ups, owner-gated): no commission amounts on dashboard
  (counts only), no DB sidebar menu items for franchise pages (URL/link
  navigation only), team-member linking is admin DB/desk work (no
  self-join flow), franchise has no money-API access (unchanged).
- Follow-ups done same day (2026-12-09, second pass): sidebar menu items
  seeded (`seed_franchise_menu_items_20261209.php`, ids 592–593; sidebar
  cache TTL means they surface within the hour), team linking via Admin
  Users edit form (`franchise_id` select, probed assign→dashboard→revert),
  dashboard now also shows paid commission sum for the team
  (`mlm_commission_ledger.amount`, status `paid`).
- Portal depth done same day (third pass): `/franchise/team`,
  `/franchise/bookings`, `/franchise/commissions` scoped list pages
  (linked from the dashboard), all probed PASS with the QA franchise.
- Deactivation enforced + terms shown (fourth pass): an `inactive`
  franchise is denied the portal (`denyIfInactive` → admin login with
  error; probed deactivate→deny→reactivate on the QA seat), and
  `commission_terms` render on the dashboard. Note: deactivation cuts
  the portal only — the owner user keeps generic admin-panel access
  until the user itself is deactivated from Admin → Users.
