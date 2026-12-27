# Backlog fuel (secondary queue) - safe low-risk tasks
# Used by scripts/agentic_loop.php when no executable ready task exists in BACKLOG.md.
# Only status=ready and risk=low rows are eligible.

## Completed (compacted)
- F001-F022 done/blocked (docs-only): local markdown-link audits across key docs/ai-team docs (DOCS_INDEX, OWNER_RUNBOOK, DEPLOYMENT, README missing->blocked, ai-team README/DO_NOT_DELETE/SECURITY/QA_ACCOUNTS/AGENTIC_SYSTEM/TESTING/RULES, ADMIN_MANUAL, API, SECURITY, DEBUGGING, STATUS_REPORT, TESTING_REPORT, USER_MANUAL, VOICE_CALLING_SETUP) + BACKLOG_FUEL compaction. No missing local link targets found where files existed.

| ID | Task | risk | files | status | acceptance |
|---|---|---|---|---|---|
| F023 | Verify every local markdown link target in docs/USER_GUIDE.md exists on disk. If any missing target is found, fix only the broken link/path in docs/USER_GUIDE.md; if none are missing, make no change and report no-op. | low | docs/USER_GUIDE.md | ready | No broken local link targets remain in docs/USER_GUIDE.md; diff limited to docs/USER_GUIDE.md or no-op. |
| F024 | Verify every local markdown link target in docs/DEVELOPER_GUIDE.md exists on disk. If any missing target is found, fix only the broken link/path in docs/DEVELOPER_GUIDE.md; if none are missing, make no change and report no-op. | low | docs/DEVELOPER_GUIDE.md | ready | No broken local link targets remain in docs/DEVELOPER_GUIDE.md; diff limited to docs/DEVELOPER_GUIDE.md or no-op. |
