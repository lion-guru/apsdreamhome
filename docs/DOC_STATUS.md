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
- `docs/PHASE6_OPERATIONS_AUDIT.md` — Phase 6 Operations & SaaS audit, 2026-12-06 — per-page load/render verdicts, re-verify before acting.
- `docs/FULLSTACK_TECHNICAL_IMPLEMENTATION_PLAN.md`, `docs/FINAL_PROJECT_REPORT.md`, `docs/PROJECT_HANDOVER.md`, `docs/WORKBOOK`-style files — plans/status snapshots.
- `_archive/AGENTS_full_2026-12-01.md` — 683-session history; search on demand, never restore.

## Conflicts / stale references (verified)
| File | Problem | Do not |
|---|---|---|
| `docs/CREDENTIALS_RUNBOOK.md` | Lists `settings` rows 432 / 458 / 459; current canonical key is `settings#460` (`api_opencode_key`, now active aps key) | Use its row IDs for a live change |
| `docs/SECURITY.md` | Header says "Last updated 2026-06-05" | Treat its controls as verified current; use `docs/ai-team/SECURITY.md` instead |
| `docs/API_DOCUMENTATION.md`, `docs/UNIFIED_API_MASTER_DOCUMENTATION.md` | Older/partial API views alongside `docs/API.md` | Assume they contradict `docs/API.md` without checking routes |
| `docs/legal/` drafts vs `pages` / `legal_pages` CMS rows | Drafts not approved; two CMS stores exist | Publish or overwrite live legal text |
| `app/views/properties/detail.php:357` "RERA Registered" audit flag | Verified FALSE POSITIVE 2026-12-05 (task A28): badge gated at `:353` (`!empty($property['rera_number'])` and not `PENDING`-prefixed), value escaped at `:358` — conditional display of a stored value, not a blanket claim. Do NOT remove the badge as a fabricated claim; stored-value data quality stays legal-desk territory (OWNER_DECISION_TRACKER row 3) | Treat content-claims needle hits as findings without reading the gate first |
| `app/views/pages/marketing/toolkit.php:56` "Ollama (Local, Free, Unlimited)" audit flag | Verified internal label 2026-12-06 (task A33): AI-provider dropdown option inside the authenticated marketing toolkit (`MarketingToolkitController.php:35` `requireLogin()`) — not anonymous public copy; the `unlimited_claim` needle hit is a false positive in context | Treat provider-option labels as public marketing claims without reading the controller gate |

## Scripts (hundreds under `scripts/`)
- **Safe, read-only:** `local_offload.php`, `verify_agents_log.php`, `scan_*`, `audit_*`, `health_check.php`, `*_probe.php` (verify a specific script before running).
- **NEVER re-run without owner order:** `migrate_*.php`, `seed_*.php`, `create_*.php`, `*_cron.php` with writes, `update_all_passwords.php`, `secret_purge_rotated.php`, `backup_restore*`.
- One-off session scripts (`scan_s*.php`, `*_s699.php`) are historical artifacts — read, don't execute.

## Rule
If a historical doc and a canonical doc disagree, **canonical wins**. If an old doc contains a useful detail, copy the detail into the canonical doc with a date note — do not resurrect the old file as the source of truth.
