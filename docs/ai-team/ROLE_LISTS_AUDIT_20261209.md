# Role Lists Audit — 2026-12-09 (audit only, no consolidation without owner approval)

Why: "which roles are admins/staff?" is answered by **nine** different lists
in code. They drifted apart historically; the 2026-12-09 tester-login work
hit the consequences twice (staff roles missing from the canonical list →
redirect loops; `accountant`/`land_manager` missing from the trait list →
generic-login door broken). This doc inventories every list with evidence so
a future consolidation is a mechanical, reviewable change.

## Inventory (verified by grep/read 2026-12-09)

| # | List | Location | Purpose | Notes |
|---|---|---|---|---|
| 1 | `BaseController::ADMIN_ROLES` | `app/Http/Controllers/BaseController.php:54` | Canonical admin-panel access: admin login lookup, `requireAdmin()` gate, staff API gates | + `FINANCE_STAFF_ROLES` (new 2026-12-09) for payout/commission APIs |
| 2 | `AuthSessionTrait::$adminRoles` | `app/Traits/AuthSessionTrait.php:158` | Which roles receive `admin_id` session keys on generic/portal login | **Drift:** includes customer tiers (premium/verified/guest) who correctly get admin keys today; includes senior_associate/team-lead/executives not in #1 (harmless: requireAdmin still role-checks); **missing `accountant` + `land_manager` — FIXED 2026-12-09** (added; generic login probed PASS for both) |
| 3 | test_login `$adminRoles` (admin path) | `app/Http/Controllers/Auth/AdminAuthController.php:91` | Session keys for dev bypass modes | Updated 2026-12-09 with staff roles; modes 14–25 added same day |
| 4 | test_login `$adminRoles` (generic path) | `app/Http/Controllers/Auth/AuthController.php:644` | Same, generic `/login?test_login=` | Updated 2026-12-09 with staff roles; modes 14–25 added |
| 5 | SmartAI gate list | `app/Http/Controllers/SmartAIController.php:1119` | Admin-only SmartAI features | **Dead entries:** `hr_admin`, `cro` do not exist in `users.role` ENUM (grep `database/schema_current.sql` = 0); also narrower than #1 (no directors/managers beyond ceo/cfo/cto/coo/director) — intentional or drift is undocumented |
| 6 | `WORK_ZONE_ADMIN_ROLES` | `app/Http/Controllers/Api/MobileWorkZonesController.php:17` | Work-zone management API gate | Deliberately narrow (super_admin/admin/manager/hr/ops/coo/director/ceo) — looks intentional, documented here so it is not "fixed" blindly |
| 7 | `DashboardService::ADMIN_ROLES` | `app/Services/Admin/DashboardService.php:25` | Full-scope ERP stats check (`admin/super_admin/administrator`) | **Dead entry:** `administrator` not in `users.role` ENUM; name collides with #1 but semantics differ (scope widening, not panel access) |
| 8 | JS `adminRoles` | `app/views/admin/users/index.php:584` | UI-only (admin/super_admin) | Presentation logic in view; harmless drift, note only |
| 9 | `FINANCE_STAFF_ROLES` | `BaseController` (2026-12-09) | PayoutBatch + CommissionRecalculation APIs | New narrow list; the pattern to copy for any future money-adjacent API |

Consumers of #1 beyond the panel gate (grep `ADMIN_ROLES` in `app/`, 2026-12-09):
`ApiAdminRoleMiddleware` (admin API tokens), `AdminAuthController` lookup,
`AdminController` ×3 (construct/requireAdmin paths),
`DashboardController::redirectNonCustomerToPortal()` fallback,
`NotificationPreferenceController` (`ADMIN_ROLES || !empty(admin_id)` — note
the `admin_id` fallback means list #2's customer-tier keys would pass this
check today; tiers are customers and should not), `SiteVisitDispatchApiController`,
`Admin\UserController` (derived list comment).

## Findings (severity-ordered)

1. **Customer tiers receive admin session keys** (list #2). Inert for
   `requireAdmin()` (role not in #1) but live for any `!empty(admin_id)`
   consumer such as NotificationPreferenceController:237. Hygiene fix:
   remove the three tier roles from #2 — needs a consumer grep + probe of
   tier logins (customer dashboard does not need admin keys; verified the
   dashboard guard is role-based).
2. **Dead role strings** in lists #5 (`hr_admin`, `cro`) and #7
   (`administrator`): no such `users.role` values exist; harmless but they
   make the lists look authoritative when they are stale copies.
3. **List #2 vs #1 asymmetry is load-bearing in both directions:** roles in
   #2 but not #1 get session keys that `requireAdmin()` rejects (the
   original staff-seat bug family); roles in #1 but not #2 (fixed today:
   accountant, land_manager) get bounced by AdminController's `admin_id`
   presence check on the generic door. Any future role must be added to
   **both** lists in the same change — or, better, #2 should reference #1.
4. **test_login lists (#3/#4) are copies** of a subset logic; they were
   re-synced 2026-12-09 but nothing prevents the next drift. Long-term:
   derive from `BaseController::ADMIN_ROLES` directly.

## Recommendation (needs owner approval before code consolidation)

Phase 1 (safe, do anytime): remove customer tiers from list #2; delete dead
strings in #5/#7; add a comment cross-referencing list #1 at each copy.
Phase 2 (careful): make #2/#3/#4 derive from `BaseController::ADMIN_ROLES`
(+ explicit extras with comments), keeping #6/#9 as documented narrow lists.
Re-probe: all 68 tester logins + master suite after each phase.
Not done in this audit: no list was changed except the two missing roles in
#2 (accountant, land_manager — probed PASS), because consolidation touches
auth gates and needs the owner's explicit go-ahead.

## Phase 1 executed 2026-12-09 (same day, owner "do next")

- List #2: customer tiers (`premium_customer`, `verified_customer`,
  `guest_customer`) removed — tier logins re-probed PASS on
  `/user/dashboard` with correct identities (customer guard is role-based,
  admin keys were never needed).
- List #5 (`SmartAIController.php:1119`): dead entries `hr_admin`, `cro`
  removed (neither exists in `users.role` ENUM).
- List #7 (`DashboardService.php:25`): dead entry `administrator` removed.
- Regressions probed PASS: admin@ via `/admin/login`, customer1@ via
  `/login`. Phase 2 (single-source derivation) remains owner-approval-gated.

## Phase 2 executed 2026-12-09 (owner "do next")

- Lists #2 (`AuthSessionTrait`), #3/#4 (both `handleTestLogin` copies) and
  #5 (`SmartAIController` help-mode gate) now derive from
  `BaseController::ADMIN_ROLES` — the duplicated arrays are deleted.
- Portal-only roles (senior_associate, associate_team_lead, senior_agent,
  telecalling_executive, support_executive) no longer receive `admin_id`
  session keys; generic-login probes PASS for all four testable seats
  (associate/agent/employee dashboards, correct identities), plus
  test_login=4 (QA Employee, admin keys now derived) and test_login=14.
- List #7 (`DashboardService`) kept deliberately narrow (full-scope ERP
  stats only) with a clarifying comment; list #6 (`WORK_ZONE_ADMIN_ROLES`)
  and the JS users-list (#8) unchanged by design.
- Remaining duplication: none in PHP auth paths. Future role additions go
  in `BaseController::ADMIN_ROLES` (+ `FINANCE_STAFF_ROLES` only if finance). 
