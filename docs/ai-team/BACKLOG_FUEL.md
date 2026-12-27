# Backlog fuel (secondary queue) - safe low-risk tasks
# Used by scripts/agentic_loop.php when no executable ready task exists in BACKLOG.md.
# Only status=ready and risk=low rows are eligible.

| ID | Task | risk | files | status | acceptance |
|---|---|---|---|---|---|
| F001 | Verify every local markdown link target in docs/DOCS_INDEX.md exists on disk. If any missing target is found, fix only the broken link/path in docs/DOCS_INDEX.md; if none are missing, make no change and report no-op. | low | docs/DOCS_INDEX.md | done | No broken local link targets remain in docs/DOCS_INDEX.md; diff limited to docs/DOCS_INDEX.md or no-op. |
| F002 | Add one concise SYSTEM_MAP entry for the agentic automation scripts if missing: scripts/agentic_loop.php, scripts/agentic_discovery.php, scripts/agentic_issue_finder.php, scripts/agentic_status_report.php, scripts/register_agentic_loop_task.ps1. Do not duplicate existing entries. | low | docs/ai-team/SYSTEM_MAP.md | done | SYSTEM_MAP mentions these scripts once each with clear purpose; no duplicate/conflicting owner rows. |



| F003 | Verify every local markdown link target in docs/OWNER_RUNBOOK.md exists on disk. If any missing target is found, fix only the broken link/path in docs/OWNER_RUNBOOK.md; if none are missing, make no change and report no-op. | low | docs/OWNER_RUNBOOK.md | ready | No broken local link targets remain in docs/OWNER_RUNBOOK.md; diff limited to docs/OWNER_RUNBOOK.md or no-op. |
| F004 | Verify every local markdown link target in docs/DEPLOYMENT.md exists on disk. If any missing target is found, fix only the broken link/path in docs/DEPLOYMENT.md; if none are missing, make no change and report no-op. | low | docs/DEPLOYMENT.md | ready | No broken local link targets remain in docs/DEPLOYMENT.md; diff limited to docs/DEPLOYMENT.md or no-op. |
