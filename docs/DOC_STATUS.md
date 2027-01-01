# Document status — old vs current (read this before trusting a file)

The project grew for months. Old documents were not deleted — they are point-in-time records. **Never treat a historical file as current truth.** Use this map.

## Canonical (current truth for daily work)
| Topic | File |
|---|---|
| Working rules | `AGENTS.md`, `docs/ai-team/RULES.md` |
| Infrastructure / no-duplicate registry | `docs/ai-team/SYSTEM_MAP.md` |
| All-doc index | `docs/DOCS_INDEX.md` |
| Product (short) | `docs/PRD.md` |
| Architecture (short) | `02_ARCHITECTURE.md` |
| API reference | `docs/API.md` (base URL + mobile JWT + webhooks) |
| Security (current rules) | `docs/ai-team/SECURITY.md` (auto-loaded) + `AUTH_CONSOLIDATION_REFERENCE.md` |
| Testing / debugging | `docs/ai-team/TESTING.md`, `docs/DEBUGGING.md` |
| Legal drafts | `docs/legal/` (DRAFT until owner/legal approve) |
| Deploy | `docs/DEPLOYMENT.md` (Appendix F = production path) |

## Historical — read for context only, do NOT act on numbers/dates
- `docs/SRS_PART01…PART09*.md` — original specification, pre-implementation.
- `docs/DATABASE_ANALYSIS_2026-06-07.md`, `docs/ARCHITECT_REVIEW.md`, `docs/CEO_GAP_ANALYSIS.md`, `docs/QA_FINDINGS_*.md`, `docs/DEFECT_REGISTER.md` — point-in-time audits; findings may already be fixed.
- `docs/PAGE_FUNCTIONAL_AUDIT.md`, `docs/PHASE1_INVENTORY_AUDIT.md`, `docs/PHASE3_FINANCE_AUDIT.md` — 2026-12-05 page-audit programme: execution plan; Phase 1 Inventory & Projects (28 pages); Phase 3 Finance & Collections (26 pages). Verdicts are load/render probes — re-verify before acting on a "WORKS" line; All plan phases 0–6 now audited (addenda below).
- `docs/PHASE2_SALES_CRM_AUDIT.md` — Phase 2 Sales & CRM audit, 2026-12-06 — per-page load/render verdicts, re-verify before acting. Observed discrepancy: the header still says "Scope: 44 admin sidebar links" and "44/44 pass" while the table runs to row #48 (48 rows, all PASS) — recorded as observed, verdicts not rewritten.
- `docs/PHASE0_EXECUTIVE_AUDIT.md` — Phase 0 Executive Overview & Dashboards audit, 2026-12-06 — per-page load/render verdicts, re-verify before acting.
- `docs/PHASE4_MLM_AUDIT.md` — Phase 4 MLM Network & Team audit, 2026-12-06 — per-page load/render verdicts, re-verify before acting.
- `docs/PHASE5_SYSTEM_HR_AUDIT.md` — Phase 5 System & HR audit, 2026-12-06 — per-page load/render verdicts, re-verify before acting.
- `docs/PHASE6_OPERATIONS_AUDIT.md` - Phase 6 Operations & SaaS audit, 2026-12-06 - per-page load/render verdicts, re-verify before acting.
- `docs/TESTER_LOGIN_DETAILS.md` - tester handout (68 verified login accounts, per-portal URLs, 2026-12-09). Subordinate to `docs/ai-team/QA_ACCOUNTS.md`, which stays the canonical registry (never-delete accounts, seat rule, production checklist); credentials in it are dev/localhost only.
- `docs/FRANCHISE_PORTAL_DESIGN.md` - franchise portal approved + v1 built 2026-12-09 (Option A scoped partner portal, own-team boundary, both onboarding paths: admin-create + public apply→approval); see that doc for v1 scope and remaining limits.
- `docs/ai-team/ROLE_LISTS_AUDIT_20261209.md` - audit of the nine role lists in code; Phase-1 hygiene executed 2026-12-09 (customer-tier admin keys removed, dead role strings removed), Phase-2 consolidation executed 2026-12-09 (single-source derivation from `BaseController::ADMIN_ROLES`; portal-only roles no longer receive admin session keys) - see that doc's "Phase 2 executed 2026-12-09" section.
- `docs/STAFF_DASHBOARDS_DESIGN.md` - staff dashboard mapping design + rollout record (2026-12-09, passes 1-4): sales/finance staff on real department dashboards with seeded grants; IT (developer/senior_developer/it_manager), marketing (marketing_manager/content_writer/graphic_designer, menu 585) and operations (operations_director/head/manager, menu 586) dashboards built same day and probed PASS; support_lead remapped to the real support desk; telecalling_lead on the telecaller portal team queue.
- `docs/FULLSTACK_TECHNICAL_IMPLEMENTATION_PLAN.md`, `docs/FINAL_PROJECT_REPORT.md`, `docs/PROJECT_HANDOVER.md`, `docs/WORKBOOK`-style files — plans/status snapshots.
- `_archive/AGENTS_full_2026-12-01.md` — 683-session history; search on demand, never restore.
- `docs/ai-team/OWNER_DECISIONS_PACKAGE_2026-12-16.md` - dated owner triage package (4 items: Employee Create, SMS Gateway, Customer Edit/Resubmit, Expiry Enum migration), recommendations only; point-in-time - re-verify code before acting; not a task queue (docs/ai-team/BACKLOG.md stays the only task intake).
- `docs/APS_E2E_AUDIT_AND_WORKFLOW_20261225.md` - end-to-end audit, bug catalogue & systematic workflow, 2026-12-25 — point-in-time; re-verify before acting.
- `docs/APS_FORWARD_PLAN_20261226.md` - forward implementation plan, 2026-12-26 — point-in-time; built from chat-transcript evidence + live source cross-verify.
- `docs/APS_IMAGE_ISSUE_CONTEXT_20261226.md` - image-issue context + plan, 2026-12-26 — point-in-time; screenshots/root-cause notes, re-verify before acting.
- `docs/APS_MASTER_PLAN_20261226.md` - master gaps/fixes/associate E2E + seed/cleanup plan, 2026-12-26 — point-in-time; re-verify before acting.

## Conflicts / stale references (verified)
| File | Problem | Do not |
|---|---|---|
| `docs/CREDENTIALS_RUNBOOK.md` | Lists `settings` rows 432 / 458 / 459; current canonical key is `settings#460` (`api_opencode_key`, now active aps key) | Use its row IDs for a live change |
| `docs/SECURITY.md` | Header says "Last updated 2026-06-05" | Treat its controls as verified current; use `docs/ai-team/SECURITY.md` instead |
| `docs/API_DOCUMENTATION.md`, `docs/UNIFIED_API_MASTER_DOCUMENTATION.md` | Older/partial API views alongside `docs/API.md` | Assume they contradict `docs/API.md` without checking routes |
| `docs/legal/` drafts vs `pages` / `legal_pages` CMS rows | Drafts not approved; two CMS stores exist | Publish or overwrite live legal text |
| `app/views/properties/detail.php:357` "RERA Registered" audit flag | Verified FALSE POSITIVE 2026-12-05 (task A28): badge gated at `:353` (`!empty($property['rera_number'])` and not `PENDING`-prefixed), value escaped at `:358` — conditional display of a stored value, not a blanket claim. Do NOT remove the badge as a fabricated claim; stored-value data quality stays legal-desk territory (OWNER_DECISION_TRACKER row 3) | Treat content-claims needle hits as findings without reading the gate first |
| `app/views/pages/marketing/toolkit.php:56` "Ollama (Local, Free, Unlimited)" audit flag | Verified internal label 2026-12-06 (task A33): AI-provider dropdown option inside the authenticated marketing toolkit (`MarketingToolkitController.php:35` `requireLogin()`) — not anonymous public copy; the `unlimited_claim` needle hit is a false positive in context | Treat provider-option labels as public marketing claims without reading the controller gate |
| `docs/PHASE_SUGGESTIONS_BACKLOG.md` | Its filename says "backlog", but it is an owner plan-suggestion triage list (code-verified observations only; latest update 2026-12-08) — its "Truly Missing" items need owner order/spec before any build. Misreading it as a second task intake collides with `docs/ai-team/SYSTEM_MAP.md` §9b (`docs/ai-team/BACKLOG.md` is the only task intake) | Treat it as a task queue or schedule from it; `docs/ai-team/BACKLOG.md` stays the only intake and `SYSTEM_MAP.md` §9b stays the only scheduler statement |
| `app/views/admin/mlm-realestate/rera_requests.php:7` "RERA Approved" audit flag (`rera_approval_claim` class, 2026-12-09 triage of the 9-hit audit run) | Verified ADMIN-INTERNAL column header on the `/admin` MLM RERA-compliance requests review table (status column of associate-submitted requests) — a desk workflow label behind admin login, not a public claim that any project is RERA-approved | Do not treat the audit needle as a public RERA claim or remove the column; stored `rera_number` data quality remains owner/legal-desk territory |
| Admin form "unlimited" placeholder/label audit flags (`unlimited_claim` class, 2026-12-09 triage): `admin/promotional_offers/index.php:281` "0 for Unlimited", `admin/push-notifications/template_form.php:107` "unlimited for email", `admin/recurring/create.php:22` placeholder "Unlimited", `admin/training/create-course.php:62` + `edit-course.php:65` "0 = unlimited" | Verified ADMIN-INTERNAL form semantics behind admin login: each occurrence documents that an empty/0 limit means no cap for that field (redemption cap, scheduled-execution cap, enrolment cap, email body length tip) — internal configuration hints, not public marketing claims | Do not queue these as fabricated public claims; judge any future public "unlimited" wording on its own page context |
| Disclaimer-negation audit flags (`guaranteed` class, 2026-12-09 triage): `app/views/layouts/chat_widget.php:660` "koi pre-approval guarantee nahi di ja sakti", `app/views/user/calc/pmay.php:45` "does not guarantee inclusion in any beneficiary list", `app/views/user/calc/rental_enquiry.php:17` "does not ... guarantee a match" | Verified FALSE POSITIVES: the flagged words sit inside explicit negations/disclaimers. The chat-widget line is publicly rendered but denies any guarantee; pmay (`CustomerCalcController.php:334`) and rental-enquiry (`CustomerInsightsController.php:1859`) pages are additionally behind customer login | Do not remove or "fix" these lines - they are the honesty controls; the audit needle matching `guarantee` inside a negation is expected noise |
| `app/views/franchise_apply.php:5` "not a guarantee of approval" audit flag (`guaranteed` class, 2026-12-10 re-run: 10 flags vs 9 on 2026-12-09) | Verified PUBLIC page but NEGATION disclaimer: the public franchise application copy reads "applying is not a guarantee of approval" — it denies any guarantee; same false-positive class as the disclaimer row above | Do not queue as a fabricated public claim or remove the line — it is the honesty control on the application form |
| `docs/portal-boundary.md` (DECIDED, Option B implemented) | Decided portal-boundary rule linked from docs/DOCS_INDEX.md:50 (absent from docs/ai-team/SYSTEM_MAP.md): `/user/*` canonical for customer-facing pages, `/customer/*` entries are 301 redirect closures only, never register a `/customer/*` controller route (live verified at routes/web.php:1144 redirect block; last `/customer/*` closure at :7195) | Do not add customer-facing pages under `/customer/*` or register controller routes there; read `portal-boundary.md` before adding any customer-facing page |
| `docs/USER_MANUAL.md` (Version 2.0, Last Updated 2026-08-06) | Older all-in-one manual (admin + associate + customer + mobile + reports + gamification) predating the split into `USER_GUIDE.md` (end-customer), `ADMIN_MANUAL.md` (admin) and `DEVELOPER_GUIDE.md` (engineering); registered in docs/DOCS_INDEX.md:46 (added 2026-12-18, task A199) as historical but absent from docs/ai-team/SYSTEM_MAP.md (its own header lines 1-16 state Version 2.0 / 2026-08-06 and the combined table of contents) | Do not treat it as the current manual or edit it in place - read `USER_GUIDE.md` / `ADMIN_MANUAL.md` / `DEVELOPER_GUIDE.md` for current behaviour; keep the file because `docs/ai-team/QA_ACCOUNTS.md:94` cites it |

## Scripts (hundreds under `scripts/`)
- **Safe, read-only:** `local_offload.php`, `verify_agents_log.php`, `scan_*`, `audit_*`, `health_check.php`, `*_probe.php` (verify a specific script before running).
- **NEVER re-run without owner order:** `migrate_*.php`, `seed_*.php`, `create_*.php`, `*_cron.php` with writes, `update_all_passwords.php`, `secret_purge_rotated.php`, `backup_restore*`.
- One-off session scripts (`scan_s*.php`, `*_s699.php`) are historical artifacts — read, don't execute.

## Rule
If a historical doc and a canonical doc disagree, **canonical wins**. If an old doc contains a useful detail, copy the detail into the canonical doc with a date note — do not resurrect the old file as the source of truth.
