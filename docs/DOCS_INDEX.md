# Single Place For Every Project Document

You asked for these 15 documents. Most already exist under `docs/` under different names — **do not create duplicates**. This table is the one place to look; use the canonical file listed, and only the files marked **NEW** were added this round.

| You asked for | Canonical file to read | Status |
|---|---|---|
| `database.md` | [`SRS_PART04_DATABASE.md`](SRS_PART04_DATABASE.md), [`DATABASE_ANALYSIS_2026-06-07.md`](DATABASE_ANALYSIS_2026-06-07.md), [`GRANULAR_FORM_PAGE_DATABASE_MAPPING.md`](GRANULAR_FORM_PAGE_DATABASE_MAPPING.md) | Exists |
| `prd.md` | [`PRD.md`](PRD.md) | **NEW** (short; SRS_PARTS 1–2 are the detailed source) |
| `design.md` | [`DESIGN.md`](DESIGN.md) | **NEW** (UI/UX conventions actually used) |
| `architecture.md` | [`02_ARCHITECTURE.md`](02_ARCHITECTURE.md), [`SRS_PART03_ARCHITECTURE.md`](SRS_PART03_ARCHITECTURE.md) | Exists |
| `api.md` | [`API.md`](API.md), [`API_DOCUMENTATION.md`](API_DOCUMENTATION.md), [`openapi.json`](openapi.json) | Exists |
| `agents.md` | [`../AGENTS.md`](../AGENTS.md), [`ai-team/README.md`](ai-team/README.md), [`ai-team/SYSTEM_MAP.md`](ai-team/SYSTEM_MAP.md) | Exists |
| `readme.md` | [`../README.md`](../README.md) | **NEW** (root entry point was missing) |
| `project implementation.md` | [`FULLSTACK_TECHNICAL_IMPLEMENTATION_PLAN.md`](FULLSTACK_TECHNICAL_IMPLEMENTATION_PLAN.md), [`FINAL_PROJECT_REPORT.md`](FINAL_PROJECT_REPORT.md) | Exists |
| `setup.md` | [`PRODUCTION_SETUP_GUIDE.md`](PRODUCTION_SETUP_GUIDE.md), [`SOFTWARE_DEVELOPMENT_PREREQUISITES_GUIDE.md`](SOFTWARE_DEVELOPMENT_PREREQUISITES_GUIDE.md) | Exists |
| `feature development.md` | [`FEATURES_IMPLEMENTED_SUMMARY.md`](FEATURES_IMPLEMENTED_SUMMARY.md), [`NEXT_GEN_EXTRA_INNOVATION_FEATURES.md`](NEXT_GEN_EXTRA_INNOVATION_FEATURES.md) | Exists |
| `authentication & security.md` | [`ai-team/SECURITY.md`](ai-team/SECURITY.md) (canonical — auto-loaded rules), [`AUTH_CONSOLIDATION_REFERENCE.md`](AUTH_CONSOLIDATION_REFERENCE.md), [`RBAC_SYSTEM_ANALYSIS.md`](RBAC_SYSTEM_ANALYSIS.md), [`SECURITY.md`](SECURITY.md) (historical — "Last updated 2026-06-05"; see [`DOC_STATUS.md`](DOC_STATUS.md) → Conflicts / stale references) | Exists |
| `mcp connection.md` | [`MCP_CONNECTION.md`](MCP_CONNECTION.md) | **NEW** |
| `integration.md` | [`INTEGRATION.md`](INTEGRATION.md) | **NEW** |
| `testing & QA.md` | [`SRS_PART07_TESTING.md`](SRS_PART07_TESTING.md), [`TESTING_REPORT.md`](TESTING_REPORT.md), [`QA_FINDINGS_WEB.md`](QA_FINDINGS_WEB.md), [`QA_FINDINGS_API.md`](QA_FINDINGS_API.md) | Exists |
| `debugging.md` | [`DEBUGGING.md`](DEBUGGING.md), [`DEFECT_REGISTER.md`](DEFECT_REGISTER.md) | **NEW** runbook + existing register |
| AI-team task intake | [`ai-team/BACKLOG.md`](ai-team/BACKLOG.md) | Exists — the only task intake queue (`status: ready`, low risk, hard file allowlist) |
| AI-team run log | [`ai-team/AUTONOMOUS_LOG.md`](ai-team/AUTONOMOUS_LOG.md) | Exists — compact one-line-per-run autonomous log (no session dumps) |
| AI-team rules & gates | [`ai-team/RULES.md`](ai-team/RULES.md), [`ai-team/TESTING.md`](ai-team/TESTING.md) | Exists — auto-loaded rules and the ordered verification gates |
| Owner-only decisions | [`OWNER_DECISION_TRACKER.md`](OWNER_DECISION_TRACKER.md) | Exists — decisions/approvals only the owner can make or execute |
| Page-wise functional audit | [`PAGE_FUNCTIONAL_AUDIT.md`](PAGE_FUNCTIONAL_AUDIT.md), [`PHASE1_INVENTORY_AUDIT.md`](PHASE1_INVENTORY_AUDIT.md), [`PHASE3_FINANCE_AUDIT.md`](PHASE3_FINANCE_AUDIT.md) | Exists — execution plan + Phase 1 (Inventory & Projects, 28 pages) + Phase 3 (Finance & Collections, 26 pages) verdicts, 2026-12-05 |
| Page-wise audit — Phase 2 | [`PHASE2_SALES_CRM_AUDIT.md`](PHASE2_SALES_CRM_AUDIT.md) | Exists — Phase 2 Sales & CRM audit, 2026-12-06 — per-page load/render verdicts, re-verify before acting |
| Page-wise audit — Phase 0 | [`PHASE0_EXECUTIVE_AUDIT.md`](PHASE0_EXECUTIVE_AUDIT.md) | Exists — Phase 0 Executive Overview & Dashboards audit, 2026-12-06 — per-page load/render verdicts, re-verify before acting |
| Page-wise audit — Phase 4 | [`PHASE4_MLM_AUDIT.md`](PHASE4_MLM_AUDIT.md) | Exists — Phase 4 MLM Network & Team audit, 2026-12-06 — per-page load/render verdicts, re-verify before acting |
| Page-wise audit — Phase 5 | [`PHASE5_SYSTEM_HR_AUDIT.md`](PHASE5_SYSTEM_HR_AUDIT.md) | Exists — Phase 5 System & HR audit, 2026-12-06 — per-page load/render verdicts, re-verify before acting |
| Page-wise audit — Phase 6 | [`PHASE6_OPERATIONS_AUDIT.md`](PHASE6_OPERATIONS_AUDIT.md) | Exists — Phase 6 Operations & SaaS audit, 2026-12-06 — per-page load/render verdicts, re-verify before acting |
| `DEPLOYMENT.md` | [`DEPLOYMENT.md`](DEPLOYMENT.md) | Exists — canonical deploy guide; Appendix F = manual, owner-gated production path (owner sends you here from `OWNER_DECISION_TRACKER.md` item 6 / `AGENTS.md` item 6); Appendix C = security checklist |
| `OWNER_RUNBOOK.md` | [`OWNER_RUNBOOK.md`](OWNER_RUNBOOK.md) | Exists — owner one-pager; measured state as of 2026-12-02 (point-in-time, re-measure before quoting) |
| `PLAY_CONSOLE_UPLOAD.md` | [`PLAY_CONSOLE_UPLOAD.md`](PLAY_CONSOLE_UPLOAD.md) | Exists — AAB upload runbook; local state verified 2026-11-28; owner steps marked |
| `WINDOWS_TASK_SCHEDULER.md` | [`WINDOWS_TASK_SCHEDULER.md`](WINDOWS_TASK_SCHEDULER.md) | Exists — Windows Task Scheduler setup for `scripts/cron_salary_grants.php` (monthly, 1st) |
| `MYSQL_REPAIR_RUNBOOK.md` | [`MYSQL_REPAIR_RUNBOOK.md`](MYSQL_REPAIR_RUNBOOK.md) | Exists — MySQL/MariaDB repair **record**, not current truth; its header claims repaired + verified 2026-11-17 → re-verify before relying on it |
| `DEAD_VIEWS_REGISTER.md` | [`DEAD_VIEWS_REGISTER.md`](DEAD_VIEWS_REGISTER.md) | Exists — dead/orphan view audit; resolution 2026-12-05: 7 zero-reference views, 6 archived to `_archive/dead_views/`, 1 wired. Ongoing register since: 2026-12-07 static re-scan of 2,169 views left 86 zero-reference candidates (57 unverified); dated candidate sections added 2026-12-15 (4) and 2026-12-16 (10) — counts re-read 2026-12-16; register stays open, archival only via `DO_NOT_DELETE.md` steps 3-6 |
| `DO_NOT_DELETE.md` | [`ai-team/DO_NOT_DELETE.md`](ai-team/DO_NOT_DELETE.md) | Exists — read-before-archive safety protocol (mandatory; cited by `ai-team/RULES.md`) |
| `QA_ACCOUNTS.md` | [`ai-team/QA_ACCOUNTS.md`](ai-team/QA_ACCOUNTS.md) | Exists — QA/test account registry (test_login mode→account map + do-not-delete automation accounts) |
| `ORG_STRUCTURE.md` | [`ai-team/ORG_STRUCTURE.md`](ai-team/ORG_STRUCTURE.md) | Exists — canonical departments & roles map (point-in-time 2026-12-05) |
| `ECOSYSTEM.md` | [`ai-team/ECOSYSTEM.md`](ai-team/ECOSYSTEM.md) | Exists — pipeline summary of `ai-team/SYSTEM_MAP.md` §3/§9b; not a second registry |
| Phase suggestions (owner plan ideas, triaged) | [`PHASE_SUGGESTIONS_BACKLOG.md`](PHASE_SUGGESTIONS_BACKLOG.md) | Exists — owner plan-suggestion triage list, observations only (latest update 2026-12-08). **Not a task queue**: its "Truly Missing" items need owner order/spec before any build; `ai-team/BACKLOG.md` stays the only task intake and `ai-team/SYSTEM_MAP.md` §9b the only scheduler statement |
| `USER_GUIDE.md` | [`USER_GUIDE.md`](USER_GUIDE.md) | Exists - end-customer guide to the public/customer portal (repo-only Markdown, not a served web route; its line-475 `/docs/USER_GUIDE.md` self-link is a repo path, not a live URL) |
| `ADMIN_MANUAL.md` | [`ADMIN_MANUAL.md`](ADMIN_MANUAL.md) | Exists - admin/manager/operations manual for the Admin Panel (repo-only Markdown, not a served web route) |
| `DEVELOPER_GUIDE.md` | [`DEVELOPER_GUIDE.md`](DEVELOPER_GUIDE.md) | Exists - engineering onboarding + codebase patterns (repo-only Markdown, not a served web route) |
| `TESTER_LOGIN_DETAILS.md` | [`TESTER_LOGIN_DETAILS.md`](TESTER_LOGIN_DETAILS.md) | Exists - tester handout: 68 verified login accounts per portal + test_login shortcuts (2026-12-09); dev/localhost testing credentials only — rotate before production; registry of record is `ai-team/QA_ACCOUNTS.md` |
| Franchise portal design | [`FRANCHISE_PORTAL_DESIGN.md`](FRANCHISE_PORTAL_DESIGN.md) | APPROVED + built v1 (2026-12-09): Option A scoped partner portal, own-team boundary, both onboarding paths (admin-create + public apply→approval); routes /franchise-apply, /franchise/dashboard, /franchise/team, /franchise/bookings, /franchise/commissions, /admin/franchises, /admin/franchise-applications; see that doc for v1 scope and remaining limits |
| Role lists audit | [`ai-team/ROLE_LISTS_AUDIT_20261209.md`](ai-team/ROLE_LISTS_AUDIT_20261209.md) | Exists - inventory of the nine role lists in code + drift findings; Phase-1 hygiene done 2026-12-09, Phase-2 consolidation executed 2026-12-09 (single-source derivation from `BaseController::ADMIN_ROLES`; portal-only roles no longer receive admin session keys - see that doc's "Phase 2 executed 2026-12-09" section) |
| Staff dashboards design | [`STAFF_DASHBOARDS_DESIGN.md`](STAFF_DASHBOARDS_DESIGN.md) | Exists - per-role dashboard mapping evidence + rollout record; v1 sales/finance shipped 2026-12-09, second pass IT dashboard + telecalling_lead portal landing, third pass marketing (menu 585) + operations (menu 586) dashboards built and probed PASS, fourth pass support_lead to real support desk |
| Portal boundary rule | [`portal-boundary.md`](portal-boundary.md) | DECIDED (Option B implemented): `/user/*` canonical for customer-facing pages; every `/customer/*` entry is a 301 redirect closure only - NEVER register a `/customer/*` controller route; read before adding any customer-facing page (verified against routes/web.php:1144 redirect block) |
| `COMMUNICATION_SETUP_GUIDE.md` | [`COMMUNICATION_SETUP_GUIDE.md`](COMMUNICATION_SETUP_GUIDE.md) | Exists - Communication Channels Setup Guide: WhatsApp Business API and other channel configuration steps; setup/credential documentation - credentials, QR scans, access tokens and tunnels are owner-gated; verify against current code/config before running any step |
| `WHATSAPP_WEB_SETUP.md` | [`WHATSAPP_WEB_SETUP.md`](WHATSAPP_WEB_SETUP.md) | Exists - WhatsApp Web bridge (`whatsapp-service/` + `/admin/whatsapp-web` QR page) status and setup (body in Portuguese); setup/credential documentation - QR scan is owner-gated; verify against current code/config before running any step |
| `VOICE_CALLING_SETUP.md` | [`VOICE_CALLING_SETUP.md`](VOICE_CALLING_SETUP.md) | Exists - Voice Calling / IVR setup: credentials and tunnel only (code side described as already built in the doc); setup/credential documentation - credentials and tunnels are owner-gated; verify against current code/config before running any step |
| `TELEPHONY_DEPLOYMENT.md` | [`TELEPHONY_DEPLOYMENT.md`](TELEPHONY_DEPLOYMENT.md) | Exists - Telephony stack deployment guide: hardware/SIM and IVR deployment; setup/credential documentation - hardware, SIM and credentials are owner-gated; verify against current code/config before running any step |
| `SOCIAL_AUTOPOST_SETUP.md` | [`SOCIAL_AUTOPOST_SETUP.md`](SOCIAL_AUTOPOST_SETUP.md) | Exists - Facebook auto-post owner guide: Meta access token required, admin login alone is not sufficient; setup/credential documentation - access tokens are owner-gated; verify against current code/config before running any step |
| `DESK_AGENT_SETUP.md` | [`DESK_AGENT_SETUP.md`](DESK_AGENT_SETUP.md) | Exists - Chrome/Edge desk-agent extension packaging/download + honest scope; setup/credential documentation - any credential/token steps are owner-gated; verify against current code/config before running any step |

## Legal / compliance (ALL NEW — drafts, not legal advice)

See [`legal/README.md`](legal/README.md). Index: DPDP Act 2023 gap analysis, privacy policy, consent, grievance officer, cookies & tracking, terms & conditions, refund/cancellation, SSL & data security.

**Old vs current:** see [`DOC_STATUS.md`](DOC_STATUS.md) — many docs here are historical point-in-time records. Canonical files win when they disagree.

**Important:** the live published policies are CMS rows in the `pages` table (Privacy Policy id 2, Terms id 3, Refund id 4, Disclaimer id 7, Cancellation id 8) and `legal_pages` (Privacy id 6, Terms of Service id 7). The drafts under `legal/` are the source-of-truth working copies; they must be approved by the owner/legal desk and then published. They do **not** claim legal compliance that is not implemented.
