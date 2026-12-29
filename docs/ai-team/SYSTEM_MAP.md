# AI Infrastructure Map — READ BEFORE ADDING ANYTHING

**Rule:** before creating a new script, agent, command, rule file or config entry, read this file. If something here already does the job, **extend it** — never add a second copy. This is how we stop duplicates and conflicts as the project grows.

## 1. Auth / accounts (global, shared by CLI + IDE)
| Item | Location / command | Status |
|---|---|---|
| v2 credential store (SOURCE OF TRUTH) | `~/.local/share/opencode/opencode.db` | `opencode-aps` active, `opencode-techguru` inactive |
| legacy v1 mirror | `~/.local/share/opencode/auth.json` | one `opencode` key, suffix `D9uk` |
| account switcher | `scripts/switch_opencode_account.ps1` | 2-account round robin, keys from User env only |
| old wrapper | `switch_opencode_key.ps1` | thin forwarder, no secrets in file |
| quota guard | `scripts/opencode_quota_guard.ps1` | account sweep + per-model fallback |
| `OPENCODE_API_KEY` | deliberately **ABSENT** | a stale env shadow breaks in-session switching |
| 3rd key (`...cky`) | not imported | pending owner decision |

## 2. Config
| Item | Location | Notes |
|---|---|---|
| global config | `~/.config/opencode/opencode.jsonc` | compaction 25% / keep 6000 / background off; gemini + ollama providers; browse MCP |
| project config | `.opencode/opencode.jsonc` | instructions + commands only — does not override global |
| always-loaded rules | `docs/ai-team/{RULES,SECURITY,TESTING}.md` | keep short; every extra line costs tokens in EVERY chat |
| instruction file | `AGENTS.md` | short rulebook, **100 KB hard cap**, never prepend session entries |
| full history | `_archive/AGENTS_full_2026-12-01.md` | 683 sessions; search on demand, never restore into worktree |

## 3. Agents (`.opencode/agents/`)
| Agent | Model | Writes? | Use |
|---|---|---|---|
| `architect` | inherits session | No | plan before code |
| `reviewer` | inherits session | No | correctness review |
| `security` | inherits session | No | tenant / SQL / XSS / CSRF / secrets / honesty |
| `qa` | inherits session | No | verification gates, SELECT-only |
| `coordinator` | inherits session | only `docs/ai-team/BACKLOG.md` | decides the next safe task from evidence (`/next-task`) |
| `legal` | inherits session | No | read-only legal document review / gap tracking; never approves or publishes legal text |

Harness built-ins (not project files, do not re-create): `explore` (read-only search), `general` (multi-step work) subagents; the `plan` skill.

## 4. Commands
`team`, `team-plan`, `team-review`, `team-security`, `team-test` (paid model) · `local-gate` (PC / free, optional) · `next-task` (coordinator only, backlog-only).

## 5. Local offload (the token saver)
`scripts/local_offload.php` — one command, ~13 s, PC-only, zero API tokens. Prints a ~12-line digest: lint, AGENTS integrity, schema, error-log triage, git stat.
- `--master` adds the quick master suite (~100 s); `--phpstan` adds full PHPStan.
- **Extend this script with a new gate instead of writing another checker.**
- Never paste raw logs into a model call when the digest answers the question.

`scripts/token_guard.php` — run BEFORE any model call. Decides LOCAL_OK vs NEED_MODEL based on syntax, git diff, error log, docs. Zero tokens.

`scripts/diff_summary.php` — local git diff summary (stat + first 60 lines). Zero tokens. Use instead of pasting raw diffs to a model.

`scripts/local_llm.ps1` — direct Ollama HTTP (`qwen2.5-coder:1.5b`), zero tokens, **text-only**. Deliberately NO OpenCode `local` agent: slow and cannot tool-call. Use for narrow text work only.

## 6. MCP servers (direct file access, no model needed)
- `browse` — Chrome browser automation via MCP
- `filesystem` — read/write project files directly; model never needs file contents pasted into chat
- `agent-browser` CLI (global npm) — headless Chromium for AI probes: open/snapshot/click/screenshot, device emulation (`set device "iPhone 12"`), one named `--session` per task. Use the in-app `browser` namespace instead when the person should watch the tab.


## 7. Known findings (deep audit 2026-12-01, read-only)
- `settings#460` (`api_opencode_key`) and `api_keys#39` (`OPENCODE_API_KEY`) previously held the old techguru key (...7FuE) in plaintext. **Resolved 2026-12-01:** both now hold the active aps key (...D9uk), so `FreeAIEngines` web-AI fallback uses the working account. Backup of the pre-change rows: `storage/app/tmp/key_swap_backup_20261201_203319.json`. Lesson: PHP `getenv()` in the tool process can differ from PowerShell User scope — pass the key explicitly from User scope when writing credentials.
- `OPENCODE_API_KEY` User scope is **absent**; only the long-running harness process still inherits `...7FuE`. A fresh IDE process is clean; no action needed beyond the one-time IDE relaunch already advised.
- `scripts/scan_dead_routes.php` reports 3,275 "missing" routes but that is a **false positive** — e.g. `AIEmployeeController` exists and has 4 route references; its path mapping is outdated. Do not act on that number.
- `audit_duplicate_routes.php`: 139 identical-handler duplicates (harmless, last-registration-wins); review only if a route behaves oddly.
- `scan_todos.php`: 2 code comments (`EmailService.php` undefined `$bodyHtml` note, `PayrollService.php` bank-file TODO) — informational.
- Global `~/.config/opencode/opencode.jsonc` contains a plaintext Gemini `AQ...` key — known, not touched.
- Live `settings` schema confirmed 2026-12-06 (SELECT-only `information_schema.COLUMNS` via `config/bootstrap.php`): columns `id, key, value, created_at, updated_at` — matches schema_current.sql:27448-27455; `tenant_id` absent, `setting_key` absent, `setting_value` absent. (Security H1 verdict: the key/value settings lookups without a tenant filter match the live schema; the pre-sweep `setting_key`/`setting_value` + `tenant_id` queries could not have worked.)
- NEGCHECKS 2026-12-06 (curl probe, fresh cookie jar per role): Router Gate-1 segregation PASS for test_login roles 2-7 — admin(2) 200 + `aps-admin-body` on both `/admin/erp` and `/admin/tenants`; telecaller(3) and employee(4) redirect to `/employee/dashboard`; associate(5) to `/associate/dashboard`; agent(6) to `/agent/dashboard`; customer(7) to `/user/dashboard` on both admin paths. Corrected 2026-12-09: test_login modes 8-25 now exist and were re-probed live — modes 8-13 land the correct C-suite dashboards, 14-25 land /admin/erp with the correct seat identity, no silent super_admin fallback observed (see the modes 8-25 re-probe bullet below).
- test_login=4 identity divergence confirmed 2026-12-06 (fresh-jar probes of /employee/profile): `/admin/login?test_login=4` resolves the first employee row (`AdminAuthController.php:52`, ORDER BY id LIMIT 1) → profile shows QA Employee / test_1771178655@example.com (44,557B); `/employee/login?test_login=4` builds synthetic user 7 (`EmployeeController.php:2373`, employee@test.com) → profile (44,672B) has no QA Employee identity. Verdict: DIVERGENT — the same mode number lands as two different employee identities depending on login URL; any mode-4 probe verdict must cite which URL produced it.
- Portal link sweeps 2026-12-06 (curl harvest + GET, fresh jar per role; mutating-substring links skipped by design): admin 369 harvested `/admin/*` hrefs — 363 OK admin-layout, 2 classifier flags false positives on re-read (`/admin/ai-calling/health` 200 JSON 686B; `/admin/smart-registration` 200 standalone 15498B), zero 500s/dead links; employee 20 harvested / 19 OK own URL / 0 fails; associate 53 harvested / 52 OK; agent 13 harvested / 12 OK; customer 42 harvested / 38 OK plus 3 intentional bounces (`/user/foreclosure` → `/user/passbook`, `/user/messages` → `/user/notifications`, `/user/wallet/packages` → `/auth/wallet/packages` renders); zero 500s/fails across all portal sweeps.
- Public-link sweep 2026-12-06 (anonymous, fresh jar, one-level harvest from seeds `/` and `/properties` only, GET-only; external/assets/mailto/tel/fragment links skipped and mutating-substring links skipped — 0 mutating skipped): 69 unique internal links harvested, 69 probed — OK 64, REDIRECT 5 (`/colony-pipeline` → `/admin/login`, `/documents` → `/documents/`, `/language/set/en` → `/`, `/language/set/hi` → `/`, `/search` → `/properties`), FAIL 0 (zero fails). Seeds: `/` 200 final `/` (333,973B), `/properties` 200 final `/properties` (306,888B).
- Log triage 2026-12-06 (plain local_offload digest: LOG 40 crash-class signatures in last 3000 lines): (1) `log_type` on user_activity_logs_unified — exactly 2 hits (06-Dec 12:58:58 @12103 and 12:59:22 @12104, SQL `WHERE user_id = ? AND (log_type = 'employee' OR user_id = ?)`) — STALE: both predates fix commit c86fc3672 (2026-12-06T17:35:33+05:30 = 13:05 Berlin); fragment absent from current app/ (EmployeeController::activities now filters `action = ?`), post-fix activities GET 200 with no new hit. (2) `Type of App\Http\Controllers\AdminBaseController::$db must not be defined` — 268 double-logged events 28-Nov-2026 11:34:26–11:42:35 (@9121–9746) — STALE: window-bound incident, current AdminBaseController declares no `$db` (see DEBUGGING.md A09 family row). (3) HY093 invalid parameter number — 18 hits 04-Dec-2026 20:26:50 (@11421) → 05-Dec-2026 09:17:40 (@11795) — STALE for the LegalDocument tenant-param family (fixed by e6f975019, probes clean since); separate site_content mixed-param hits last 06-Dec-2026 06:50:57 predate the Database::update choke-point fix f7ec4cd5b (07:14 Berlin), none since in window.
- Phase0 audit spot-check 2026-12-06 (fresh-jar GETs under test_login=2): all five claims in `docs/PHASE0_EXECUTIVE_AUDIT.md` REPRODUCED — (a) `99.9` count 0 on `/admin/dashboard/cto` and `/admin/erp`; (b) `DEBUG` count 0 on `/admin/cfo-dashboard` and `/admin/dashboard/cfo`; (c) API Keys 17 listed / 11 active (6 revoked; page 420,047B as documented); (d) five sidebar hrefs (Director/IT/Marketing/Operations/Super Admin dashboards) all resolve to `/admin/erp`; (e) `/admin/dashboard` final URL `/admin/erp`. No divergences found.
- Tester-login verification + builder onboarding E2E 2026-12-09 (main, live probes): all **68/68** QA/tester accounts human-login verified with real email+password (browser for main portals: admin/customer/associate/agent/employee/manager; HTTP POST probe for the rest; `docs/TESTER_LOGIN_DETAILS.md` is the handout, `docs/ai-team/QA_ACCOUNTS.md` the registry). Builder chain proven end-to-end with a throwaway phone: `/builder-apply` submit (pending `builder_applications` row) → admin approve `/admin/builder-onboarding/{id}/approve` (creates active `developers` row, kyc_status stays `pending` by design) → `/builder-portal/register` (active-developer-by-phone gate) → `/builder-portal/login` phone+password → `/builder-portal/dashboard` with firm name rendered; test rows deleted after. Same round added test_login modes **14-25** (staff/franchise seats, identity-verified) and made QA phones unique (farmer `9876543054` synced in `farmers`, builder sole holder `9876543220`) because shared phone + shared password made phone-login land on the wrong identity.
- Mobile role-routing verdict 2026-12-09 (code read, task A62): `defaultRouteForRole` (`mobile/apsdreamhome_app_v2/lib/core/router/app_router.dart:2171`) routes isAdmin→`/admin`, isAgent→`/agent/dashboard`, isTelecaller→`/telecaller/dashboard`, isAssociate→`/associate/dashboard`, isEmployee→`/employee/dashboard`, isCustomer→`/customer-dashboard`, else `/home`. The staff getters in `mobile/apsdreamhome_app_v2/lib/data/models/user_model.dart` (`_powerRoles`:100, `isAgent`:111 incl. sales_team_lead, `isAssociate`:116 incl. franchise_owner, `isCustomer`:124 incl. builder/investor/farmer, `isEmployee`:134 with catch-all `_roleNorm.isNotEmpty`:159) mean every web staff role lands on a dashboard in app — staff→employee dashboard, franchise→associate dashboard, builder→customer-looking dashboard (`isCustomer` includes builder) — no `/home` fall-through for login roles. Mobile API login accepts all 68 tester accounts (token+role probed); a dedicated builder app screen remains an owner product decision (AGENTS.md item 18), no app code change queued.
- test_login modes 8-25 re-probed 2026-12-09 (corrects the NEGCHECKS bullet above, which claimed modes at or above 8 silently become super_admin — that wording was already stale when A57 flagged it): fresh-jar GETs `/admin/login?test_login=8..13` land on the correct C-suite dashboards with correct identities (8 CEO→`/admin/ceo-dashboard`, 9 CFO→`/admin/cfo-dashboard`, 10 CTO→`/admin/dashboard/cto`, 11 COO→`/admin/dashboard/coo`, 12 CMO→`/admin/dashboard/cmo`, 13 CHRO→`/admin/dashboard/hr` by design, identity `Chro User` in body); modes 14-25 (staff/franchise seats, added 2026-12-09) all land `/admin/erp` with the correct seat identity in the header. No silent super_admin fallback observed for any mode 8-25 when the role row exists.
- Smoke-label verdict 2026-12-14 (label corrected 2026-12-23): the digest MASTER line's `(24 Routes)` was a display label at `testing/master_test_runner.php`, not the probe count — the runner it invokes documents `Probes 38 endpoints` at `testing/production_smoke_runner.php:7` and the executed `$probes` list has 38 entries. The runner label is now `(38 Probes)`; `docs/OWNER_RUNBOOK.md:16` still retains the stale label inside a point-in-time 2026-12-02 table that must NOT be rewritten.
- Visual-regression wiring gap 2026-12-15 (docs record, task A88): a pixel-compare already exists — `testing/visual_tests/visual_regression.spec.js` `compareImages()` (:132) calling `pixelmatch` (:151) against `baselines/<viewport>/<name>.png` (:211; `baselines/desktop/` holds 11 PNGs) — and it is ADVISORY by deliberate S463 design (comment :12-26; opt-in `VISUAL_FAIL_ON_DIFF`/`VISUAL_FAIL_ON_RENDER` at :27-28), so no second compare script should be built. The gap is wiring only: grep for `visual` in `testing/master_test_runner.php` returns 0 matches at execution, so the visual suite sits outside the master gates; and `testing/visual_tests/VISUAL_REGRESSION.mjs` (20 numbered PAGES :13-36, `SCREENSHOT_DIR` :5 = `testing/visual_tests/screenshots`) is a separate capture path whose numbered names/directory do not feed the spec baselines directly (`generate_baselines.mjs:15-27` copies older captures into `baselines/` by PAGE_MAP). Wiring the spec into the master runner as an advisory suite vs keeping it standalone CI-only is a test-lane/owner decision — no recommendation taken, and no baseline captured or refreshed by this record (owner-gated).

### Gate snapshot 2026-12-23 (read-only run)
`php scripts/local_offload.php --master --phpstan` — digest `2026-12-23 00:28:12` (46 s), `GATES 7/7 ran PASS (0 skipped, 0 env-down)`:
- **LINT: PASS** — digest `PASS (18 files)`.
- **AGENTS: PASS** — `AGENTS.md integrity OK: 61038 bytes, 12 session headings (HEAD: 60506 bytes, 12 headings)`.
- **PHPSTAN: PASS** — digest `0 errors`.
- **MASTER: PASS** — digest `✅ Production Smoke Runner (24 Routes) (20282ms) — PASS` + `🎉 ALL TEST SUITES PASSED (100% HEALTHY). SYSTEM READY.`
- **SCHEMA: PASS** — digest `no summary line`.
- **LOG:** `65 crash-class signatures (last 3000 lines) | FATAL ERROR: Maximum execution time of 120 seconds exceeded in app/Core/Database/Database.php on line 111 | 1294 expected ADMIN-GATE blocks` (the fatal is a single 2026-12-22 02:48 entry, no recurrence - transient env class).
- **CONFLICT: PASS** — `agents=6 commands=7 dup_agents=0 dup_commands=0 env_shadow=absent (good)`.

## 9. Documentation added 2026-12-01 (do not duplicate)
- Master index: `docs/DOCS_INDEX.md` (maps all 15 requested doc topics to canonical existing files).
- Old-vs-current map: `docs/DOC_STATUS.md` (canonical vs historical docs, stale references, dangerous scripts).
- Root entry point: `README.md`.
- Gaps only: `docs/PRD.md`, `docs/DESIGN.md`, `docs/MCP_CONNECTION.md`, `docs/INTEGRATION.md`, `docs/DEBUGGING.md`.
- Legal drafts: `docs/legal/` (8 drafts + index) — all marked DRAFT, owner/legal approval required.
- Existing canonical docs (API.md, SECURITY.md, SRS_PART*.md, DEPLOYMENT.md, etc.) were NOT copied or overwritten.
- 2026-12-05 addendum: page-wise audit programme — `docs/PAGE_FUNCTIONAL_AUDIT.md` (execution plan), `docs/PHASE1_INVENTORY_AUDIT.md` (Phase 1 Inventory & Projects, 28 pages), `docs/PHASE3_FINANCE_AUDIT.md` (Phase 3 Finance & Collections, 26 pages); registered in `docs/DOCS_INDEX.md` / `docs/DOC_STATUS.md` (task A21); verdicts are load/render probes, re-verify before acting.
- 2026-12-06 addendum: Phase 2 Sales & CRM audit — `docs/PHASE2_SALES_CRM_AUDIT.md` (2026-12-06 — per-page load/render verdicts, re-verify before acting); registered in `docs/DOCS_INDEX.md` / `docs/DOC_STATUS.md` (task A38).
- 2026-12-06 addendum: Phase 0 Executive Overview & Dashboards audit — `docs/PHASE0_EXECUTIVE_AUDIT.md` (2026-12-06 — per-page load/render verdicts, re-verify before acting); registered in `docs/DOCS_INDEX.md` / `docs/DOC_STATUS.md`.
- 2026-12-06 addendum: Phase 4 MLM Network & Team audit — `docs/PHASE4_MLM_AUDIT.md` (2026-12-06 — per-page load/render verdicts, re-verify before acting); registered in `docs/DOCS_INDEX.md` / `docs/DOC_STATUS.md`.
- 2026-12-06 addendum: Phase 5 System & HR audit — `docs/PHASE5_SYSTEM_HR_AUDIT.md` (2026-12-06 — per-page load/render verdicts, re-verify before acting); registered in `docs/DOCS_INDEX.md` / `docs/DOC_STATUS.md`.
- 2026-12-06 addendum: Phase 6 Operations & SaaS audit — `docs/PHASE6_OPERATIONS_AUDIT.md` (2026-12-06 — per-page load/render verdicts, re-verify before acting); registered in `docs/DOCS_INDEX.md` / `docs/DOC_STATUS.md`.

## 9b. Scheduler
- Primary (durable): Windows Task Scheduler `APS-Agentic-Dev-Loop` runs `php scripts/agentic_loop.php` every 30 minutes + at logon (`scripts/run_agentic_loop_task.cmd`). One low-risk task per run; preflight/postflight gates; allowlist + rollback. No commits, DB writes, deploys or money paths.
- Supporting scheduled reports (local, read-only): `APS-Agentic-Watchdog` every 30 minutes (`scripts/agentic_watchdog.php`, stale/suspect-stuck detector), `APS-Agentic-Discovery` every 2 hours (`scripts/agentic_discovery.php`), `APS-Agentic-Issue-Finder` daily 07:30 (`scripts/agentic_issue_finder.php`), `APS-Agentic-Smoke-QA` daily 09:00 (`testing/production_smoke_runner.php`), `APS-Agentic-Status-Report` daily 08:30 (`scripts/agentic_status_report.php`), `APS-Agentic-Health-Check` hourly (`scripts/agentic_health_check.php`, disk/DB/lock/task health), `APS-Agentic-Notify` every 4h (`scripts/agentic_notify.php`, dry-run alerts; send owner-gated), `APS-Agentic-Visual-Reg` every 4h (`scripts/agentic_visual_regression.php`), `APS-Agentic-Auth-Survey` every 4h (`scripts/agentic_auth_survey.php`), `APS-Agentic-Cleanup` weekly Sun 03:00 (`scripts/agentic_cleanup_runs.php`, dry-run).
- Morning check (manual, read-only): `scripts/run_morning_check.cmd` runs watchdog + discovery + status report and opens `storage/app/tmp/agentic_dashboard.html`. See `docs/ai-team/AGENTIC_SYSTEM.md`.
- Extra local helpers (read-only): `scripts/register_agentic_tasks.ps1` (idempotent scheduler install/status for all APS-Agentic-* tasks), `scripts/agentic_browser_visual_smoke.php` (headless Chrome PNG evidence to `storage/app/tmp/agentic_browser_shots/`), `scripts/agentic_cleanup_runs.php` (dry-run cleanup of old temp run dirs), `scripts/agentic_task_requeue.php` (dry-run default; explicit `--id --apply` to requeue blocked/failed/skipped low-risk backlog task), `scripts/run_agentic_loop_dry_run.cmd` (manual preflight+plan only), `docs/ai-team/BUG_QUEUE_DRAFT.md` (evidence-only bug candidates; not a backlog).
- OpenCode automation can nudge only while the authorizing session is alive; Task Scheduler is the durable owner for unattended runs.
- `docs/ai-team/BACKLOG.md` is the only task intake; `docs/ai-team/AUTONOMOUS_LOG.md` is the compact run log.
- Do not create a second scheduler or a second backlog.

## 9c. Owner Decision Tracker
- `docs/OWNER_DECISION_TRACKER.md` — 9 items only the owner can decide/approve/execute (Play Console, HTTPS assetlinks, RERA, EMI backfill, live dialing, deploy, Task Scheduler, Grievance Officer, legal drafts). AI cannot do these; update status when you decide.

## 10. Known traps / do not duplicate
- Two workspaces exist (`apsdreamhome`, `appsdreamhome`); only `apsdreamhome` has `.opencode/`.
- A parallel actor owns the `app/**` in-flight edits — never touch those files.
- MySQL is sometimes offline: schema/master gates report `ENV`, not a code failure.
- `beam-free` quota is exhausted; guard falls back to `deepseek-v4.1-flash-free` / `hy4-flash-free`.
- techguru account has no free-model access; aps is the working account.
- Local Ollama cannot tool-call and is slow — never use it for browser/tools/real coding.
- No commits/pushes without explicit owner order.

## 11. Mobile Admin Module Engine (2026-12-17)
Every web admin sidebar entry has a native Flutter destination (bespoke screen -> module screen -> section hub; never browser-first).
- Registry: `config/admin_modules.php` (core + merge loader) and `config/admin_modules.d/{finance_hrm,crm_colonies,backoffice,ai_tech_closure,hub_closure,communication_queue,global_reference}.php` (section files). Descriptor shape documented at the top of the core file.
- API: `app/Http/Controllers/Api/AdminModuleApiController.php`; routes `/api/v2/mobile/admin/module-catalog`, `/module/{slug}`, `/module/{slug}/{id}`, `/module/{slug}/{id}/action/{action}`, `/module/{slug}/form`, `POST /module/{slug}` (create), `POST /module/{slug}/{id}` (edit), `/module/{slug}/export` in `routes/api.php`. Admin-role middleware + per-module sidebar RBAC, tenant scoping, column allow-lists, audited writes.
- Write path: `app/Services/AdminModuleWriteService.php` (PDO-injected so tests can roll back): registry-declared form fields only, type/range/option validation, tenant forced on insert. Rollback test `testing/mobile_admin_module_write_test.php` (wired into the master suite); live authorization probes in `testing/mobile_admin_module_security_test.php`.
- Global tables: `config/admin_modules.d/global_reference.php` - read-only modules only for reference/config tables without `tenant_id` (policy at the top of that file). Operational tenant-less tables stay unexposed until a tenant_id migration.
- Flutter: `lib/data/services/admin_module_service.dart`, `lib/data/models/admin_module_models.dart`, `lib/presentation/pages/admin/module_engine/` (list/detail/section hub). Drawer resolution in `lib/core/services/admin_menu_service.dart` (`routeForEntry`).
- Proof/gates: `scripts/mobile_admin_parity.php` (ledger + registry validator, wired into `testing/master_test_runner.php`, report `docs/MOBILE_ADMIN_PARITY.md`), `scripts/mobile_admin_api_smoke.php` (live login + every module read), Flutter tests `test/admin_module_engine_test.dart` / `test/admin_module_pages_test.dart`.
- Plan and honest coverage status: `docs/MOBILE_ADMIN_PARITY_PLAN.md`. Do not create a second registry or a second parity script - extend these.

## 12. Shared AI assistant page context (2026-12-23)
- Canonical helper: `app/services/AI/AssistantPageContext.php` (`App\Services\AI\AssistantPageContext`): pure-static `resolve()` (untrusted `page_path` -> canonical `path/family/label/help/tips` from role-gated allowlists, zero DB/session) and `workAssistIntent()` (`writing|content|research|decision|null`). Do NOT build a second page-context resolver or intent classifier; extend this one.
- Consumers: `SmartAIController::chat()` (page context + Work Assist routing, `page_context`/`admin_role` JSON), `getSmartLocalResponse()` (deterministic page guide + offline SMS template), `smart_chatbot.php` (screen chip + page-aware prompts + escaped `formatMessage()`/`renderListings()`), `ai_coach.php` (screen badge), `chat_widget.php` (public JSON `page_path`).
- Write-safety gate: `SmartAIController::allowsAutoAction()` (`customer`/`guest` only) + 95 unit assertions in `testing/unit/test_assistant_page_context.php` (wired into master runner; includes plan coverage across all 6 page families). Staff confirmed multi-turn `ConversationEngine` CRM flows are intentionally unchanged.
- Regression probe: `scripts/probe_ai_page_context.php` — dry-run by default (14 static/payload checks, zero HTTP/DB); `--execute` (owner order) runs 2 live POSTs and asserts `action_performed=false`, canonical `page_context`, no raw `page_path` echo, business-table delta 0 (27/27 PASS). Do not create a second write-safety probe.
- Notes: `docs/devlog/role_page_aware_ai_assistant_20261222.md`; commits `bcd2eba04`, `b68fce9bf`, `71ef42d2f`, `7d6b03b7d`, `e411ea549`, `5946a2578`, `71a1955cc`, `afc12cd5b`, `f055cd4d1`.

## 13. WhatsApp Cloud API catalog & carousel (2026-12-23)
- Existing core: `app/services/Communication/WhatsAppService.php` (v21.0+, `site_settings` + env credentials, `product`/`product_list`/`carousel` payload builders & senders, `handleStatuses()`), `config/communication.php` (`whatsapp_cloud`), `config/bootstrap.php` (`WHATSAPP_API_VERSION`, `WHATSAPP_CATALOG_ID`, `WHATSAPP_BUSINESS_ACCOUNT_ID`, `WHATSAPP_WEBHOOK_VERIFY_TOKEN`). Extend this service; do NOT create a second WhatsApp sender.
- Routes: `GET /api/whatsapp/catalog-feed` (`Api\WhatsAppCatalogFeedController`, xml/json/csv from active plots + properties), `GET`/`POST /admin/whatsapp/catalog-send` (`Admin\WhatsAppCatalogController`, dry-run default, `live_send=1` required), `GET /admin/whatsapp/hub` (workflow + stats), `GET /admin/whatsapp/catalog-preview` (retailer IDs/prices/links), `GET /admin/whatsapp/message-logs` (status filter), `GET`/`POST /api/whatsapp/webhook` in `routes/web.php` (verification + inbound + `statuses`), `GET`/`POST /api/communication/whatsapp-webhook` (statuses + automation).
- Views: `app/views/admin/whatsapp/{hub,catalog_send,catalog_preview,message_logs,settings}.php` — extend these, do not create a second WhatsApp admin UI.
- Security: `WhatsAppService::verifyWebhookSignature()` validates `X-Hub-Signature-256` (HMAC-SHA256 with `whatsapp_app_secret`/`WHATSAPP_APP_SECRET`, constant-time); enforced on `/api/whatsapp/webhook` and `/api/communication/whatsapp-webhook`. Legacy pass-through only while no app secret is configured. Catalog feed emits an ETag (304 on `If-None-Match`) plus a tenant-scoped 120s static temp-file cache (`?refresh=1` bypass).
- Pure builder unit test: `testing/unit/test_whatsapp_catalog_payloads.php` (28 assertions wired into master runner). No schema changes, no live sends without explicit `live_send=1` + Meta credentials + approved carousel template.

