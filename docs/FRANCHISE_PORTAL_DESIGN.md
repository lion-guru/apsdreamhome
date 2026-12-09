# Franchise Portal — Design Proposal (NOT approved, no code yet)

Status: **proposal for owner decision** (recorded 2026-12-09). Nothing in this
document is built. Current state is evidence-based; options need owner spec
before any implementation (AGENTS.md Next item 12).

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
