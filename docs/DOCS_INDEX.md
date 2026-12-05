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

## Legal / compliance (ALL NEW — drafts, not legal advice)

See [`legal/README.md`](legal/README.md). Index: DPDP Act 2023 gap analysis, privacy policy, consent, grievance officer, cookies & tracking, terms & conditions, refund/cancellation, SSL & data security.

**Old vs current:** see [`DOC_STATUS.md`](DOC_STATUS.md) — many docs here are historical point-in-time records. Canonical files win when they disagree.

**Important:** the live published policies are CMS rows in the `pages` table (Privacy Policy id 2, Terms id 3, Refund id 4, Disclaimer id 7, Cancellation id 8) and `legal_pages` (Privacy id 6, Terms of Service id 7). The drafts under `legal/` are the source-of-truth working copies; they must be approved by the owner/legal desk and then published. They do **not** claim legal compliance that is not implemented.
