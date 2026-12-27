# Gap Register & Plan - Web + Mobile (2026-12-19)

One place for every known gap, split by where the work happens. Measured counts come from
live route tables; items marked "evidence" come from the repo's own records, not a fresh audit.

## A. Mobile app gaps (measured 2026-12-19)

Deep analysis: `mobile/apsdreamhome_app_v2/docs/MOBILE_APP_ANALYSIS_AND_ROADMAP.md`
(section "Deep Parity Analysis"). Summary:

| Role | Web GET pages | Mobile routes | Verdict | Top missing |
|---|---|---|---|---|
| Admin | 3345 | 62 (+ engine routes) | strong | master-data create/edit, 117 hub pages, tenant migration |
| Customer | 149 | ~156 | good core | wallet, transactions, cancel booking, booking hub, nominee sheet, 2FA |
| Associate | 115 | ~24 | gap | wallet hub, bank details, follow-ups, customers, bookings, leaderboard |
| Agent | 34 | 23 | decent | wallet, leaderboard, analytics |
| Employee | 105 | 12 | biggest API-ready gap | self-service hub: announcements, advances, overtime, encashment, shift swaps, helpdesk, grievances, training, tax/Form16, assets |

API-ready P1s verified live 2026-12-19 (customer + associate QA tokens, all 200):
wallet balance, transactions, customer bookings/EMI, follow-ups, bank accounts,
rank progress, salary, leaderboard.

## B. Website gaps (evidence-based - a full web audit was NOT done here)

The web is the full system (4900 routes) and already has the phased audits
(`docs/PHASE0..6_*_AUDIT.md`). Known open items from the repo's own records:

1. **D-041** - Employee designation dashboards: defect register shows **VERIFIED** (2026-12-21 re-probe; guards bounce to designation landing). _Re-confirmed 2026-12-24 (read-only, `test_login=4` QA Employee id=8, no department)_: `/employee/hr|legal|it|marketing|operations|sales|support-dashboard` and `/employee/dashboard` all ended at `/employee/marketing-dashboard` (200, 44671B, same title); `/customer-dashboard` 404. No 500/leak observed.
2. **D-013** - Email lane SMTP down: banner added, owner must rotate credentials.
3. **CRMService manager lead view** - `app/Services/CRMService.php` manager branch queries
   `users.reports_to`, a column that does not exist (verified via information_schema
   2026-12-18). A `manager` opening the web Lead desk would 500. Not fixed (web/app lane).
   _Re-check 2026-12-24_: `users.reports_to` still absent (`SHOW COLUMNS` = no). Code guards with `hasReportsTo()` (cached) and falls back to self-scope when absent (`CRMService.php` ~19-49, 110, 2405; `AdminModuleApiController` also guarded). Read-only service probe as manager (user_id=4, role=manager): `getLeads([],4,'manager')` returned array count=5, `getDashboardStats(4,'manager')` returned array keys=14 — no 500/SQL error. Treat as code-guarded + service-proven; full browser manager-session E2E still not run.
4. **Support ticket CRUD on web** - the mobile desk's header notes web create/update/unassign
   are broken (devlog #86). Re-verify before acting; the mobile API works.
   _Re-verified 2026-12-24 (read-only probes, no data mutation)_: admin routes exist for list/create/store/show/edit/update/reply/assign/status (`routes/web.php` 4348-4356). `GET /admin/support-tickets` and `/admin/support-tickets/create` => 200 (447k/457k bytes, needles present). Real ticket `id=22` show/edit => 200 with Assign To / Unassigned / Reply / status / update needles. POST store/update/assign/status without CSRF => 302 (blocked); store/update/destroy have CSRF middleware + `requireAdmin`; reply/assign/status have `validateCsrfOrFail()+requireAdmin`. "Unassign" is supported via assign endpoint with empty `assigned_to` (`-- Unassigned --` option in UI). No real create/update executed (would mutate DB). DB counts unchanged after blocked POST probes (`support_tickets=1`, `support_ticket_replies=2`).
5. **Backend APIs the mobile app still needs** (web session can build these):
   nominee sheet, customer 2FA, customer tax/society dues, snagging, construction tracking,
   customer privacy export, associate my-customers / allowances / rewards / commission disputes,
   employee expense claims (`/api/v2/mobile/self-service/expenses`), employee performance,
   employee documents, employee notifications.
   _Re-check 2026-12-24 (routes/constants, read-only)_: most now exist. Present mobile APIs: `customer/nominee-sheet`, `user/two-factor`, `customer/tax-dues`, `customer/society-dues`, `customer/snagging`, `customer/construction-track`, `user/privacy/export`, `associate/my-customers`, `associate/allowances`, `associate/rewards`, `associate/commission-disputes` (GET+POST), `self-service/expenses` (+detail/submit), `self-service/performance` (+progress), generic `user/documents` (+download) and `user/notifications` (+read/delete/register). Still not found as named self-service endpoints: dedicated `self-service/documents` and dedicated `self-service/notifications` (employees may use generic user documents/notifications; confirm mobile screen wiring before building duplicates).

## C. Plan

### Mobile session queue (this lane)
1. Employee self-service hub + 10 screens - **in progress**.
2. Customer wallet / transactions / cancel booking / booking hub (APIs ready).
3. Associate + agent wallet hub / bank details / follow-ups (APIs ready).
4. Prepayment simulator, follow-ups section, leaderboard, rank progress, tax/Form16,
   assets, training.
5. After the web lane ships APIs: nominee sheet, dues, snagging, construction tracking,
   2FA, associate customers/allowances/rewards, employee expenses/performance/documents.

### Web session queue (hand off to another session)
1. ~~Fix D-041~~ (re-confirmed verified 2026-12-24) and re-verify the support-ticket CRUD (re-verified 2026-12-24, read-only).
2. Decide + fix the `users.reports_to` manager team query (schema decision: add the column
   properly, or use a real relation) - column still absent, but code is guarded (hasReportsTo fallback; service probe 2026-12-24 returned no 500). Schema decision remains owner/app-lane.
3. Build the missing mobile APIs listed in B.5, one cluster at a time, each with the same
   auth/tenant/role gates as their web pages (test with the QA accounts).
4. Continue the phased page audits where they stopped (see `docs/PHASE*_AUDIT.md`).

## D. Owner decisions
- Master-data create/edit policy on mobile (colony / plot / user) - needs service-backed writes.
- `tenant_id` migration for operational global-less tables (`chart_of_accounts`, `township_*` logs).
- Play Console AAB upload + production deploy.
- RERA colony numbers, EMI backfill.
- Which web-session work starts first (suggest: B.5 API cluster, since mobile is waiting on it).

## Progress update - built since this register was written (2026-12-19 -> 21)
- **Employee**: self-service hub + 15 desks - announcements, advances, overtime, encashment, shift swaps, helpdesk, grievances, training, assets, tax regime, investment declaration, Form 16, expenses, documents, performance. Quick actions are overflow-safe and link Alerts.
- **Associate/agent**: wallet hub, bank accounts, my customers, career rewards, commission disputes, allowances, salary, collections, properties, follow-ups, leaderboard, rank progress.
- **Customer**: wallet hub, prepayment calculator, follow-up inbox, booking detail hub + cancel booking, construction tracking, snagging, nominee sheet, insurance claims, marketplace transactions, PMAY checker, 2FA setup.
- **Agent**: leaderboard + rank shortcuts.
- Each item shipped with live API probes where read-only and widget tests; see the commit log for the exact endpoints.

## Progress update - 2026-12-22
- **Admin forms (create/edit)**: developers, users (service-backed create screen with role whitelist), plus the earlier colonies/plots/projects/content set.
- **Tenant rollout pilot**: township_water_logs got tenant_id (migration applied, service scoped, native module registered) - the same pattern is ready for the other township log tables.
- **Customer**: nominee sheet, insurance claims, marketplace transactions, PMAY checker, 2FA, wallet, prepayment, follow-ups, booking hub, construction tracking, snagging.
- **Associate/agent**: wallet + bank accounts, my customers, career rewards, commission disputes, allowances, salary, collections, properties, call recordings, workflows, leaderboard, rank progress, follow-ups.
- **Employee**: self-service hub with 15 desks incl. performance, expenses, documents.
- **Release**: version bumped to 1.2.14+17 and a fresh release AAB built (101.4 MB) for the next Play upload.

## Design ready for owner approval - customer `upgrade-to-associate` on mobile (2026-12-22)
- **Aaj web par**: `ReferralController::upgradeToAssociate()` (149 lines) POST par user ka role `associate` karta hai, `associate_profiles` row banata hai aur wallet me Rs.500 credit karta hai. GET read-only hai (redirect).
- **Mobile gap**: app me is flow ka koi screen nahi (web session chahiye).
- **Proposed plan** (owner approval ke baad):
  1. Method ki logic ko `AssociateUpgradeService` me extract karo (web controller usi ko call kare - behavior identical).
  2. API: `POST /api/v2/mobile/user/upgrade-to-associate` - idempotent (already associate -> 409), confirmation field (`accept_terms: true`), audit log row.
  3. Flutter: customer profile me "Become Associate" card - benefits + terms confirmation dialog + double-confirm; success par role refresh aur associate dashboard link.
  4. Tests: web flow regression probe, service rollback test (role + profile + wallet credit sab rollback), API invalid-confirm -> 400, Flutter widget tests.
- **Why it needs the owner**: role change + money credit ek irreversible action hai; approval ke bina nahi karunga.
