# Backlog fuel (secondary queue) - safe low-risk tasks
# Used by scripts/agentic_loop.php when no executable ready task exists in BACKLOG.md.
# Only status=ready and risk=low rows are eligible.

## Completed (compacted)
- F001-F028 done/blocked (docs-only): local markdown-link audits across key docs/ai-team docs + BACKLOG_FUEL compaction. Broken local targets fixed where found (incl. USER_GUIDE.md 3 fixes, GRANULAR_FORM_PAGE_DATABASE_MAPPING.md farmers create path fixed to farmers_admin/create.php).

| ID | Task | risk | files | status | acceptance |
|---|---|---|---|---|---|
| F029 | Verify every local markdown link target in docs/LAND_ACQUISITION_PROCESS_ANALYSIS.md exists on disk. If any missing target is found, fix only the broken link/path in docs/LAND_ACQUISITION_PROCESS_ANALYSIS.md; if none are missing, make no change and report no-op. | low | docs/LAND_ACQUISITION_PROCESS_ANALYSIS.md | ready | No broken local link targets remain in docs/LAND_ACQUISITION_PROCESS_ANALYSIS.md; diff limited to docs/LAND_ACQUISITION_PROCESS_ANALYSIS.md or no-op. |
| F030 | Verify every local markdown link target in docs/MASTER_ADMIN_RBAC_SECURITY_BLUEPRINT.md exists on disk. If any missing target is found, fix only the broken link/path in docs/MASTER_ADMIN_RBAC_SECURITY_BLUEPRINT.md; if none are missing, make no change and report no-op. | low | docs/MASTER_ADMIN_RBAC_SECURITY_BLUEPRINT.md | ready | No broken local link targets remain in docs/MASTER_ADMIN_RBAC_SECURITY_BLUEPRINT.md; diff limited to docs/MASTER_ADMIN_RBAC_SECURITY_BLUEPRINT.md or no-op. |
