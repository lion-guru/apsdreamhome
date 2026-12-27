# Backlog fuel (secondary queue) - safe low-risk tasks
# Used by scripts/agentic_loop.php when no executable ready task exists in BACKLOG.md.
# Only status=ready and risk=low rows are eligible.

| ID | Task | risk | files | status | acceptance |
|---|---|---|---|---|---|
| F001 | Verify every local markdown link target in docs/DOCS_INDEX.md exists on disk. If any missing target is found, fix only the broken link/path in docs/DOCS_INDEX.md; if none are missing, make no change and report no-op. | low | docs/DOCS_INDEX.md | done | No broken local link targets remain in docs/DOCS_INDEX.md; diff limited to docs/DOCS_INDEX.md or no-op. |
| F002 | Add one concise SYSTEM_MAP entry for the agentic automation scripts if missing: scripts/agentic_loop.php, scripts/agentic_discovery.php, scripts/agentic_issue_finder.php, scripts/agentic_status_report.php, scripts/register_agentic_loop_task.ps1. Do not duplicate existing entries. | low | docs/ai-team/SYSTEM_MAP.md | done | SYSTEM_MAP mentions these scripts once each with clear purpose; no duplicate/conflicting owner rows. |



| F003 | Verify every local markdown link target in docs/OWNER_RUNBOOK.md exists on disk. If any missing target is found, fix only the broken link/path in docs/OWNER_RUNBOOK.md; if none are missing, make no change and report no-op. | low | docs/OWNER_RUNBOOK.md | done | No broken local link targets remain in docs/OWNER_RUNBOOK.md; diff limited to docs/OWNER_RUNBOOK.md or no-op. |
| F004 | Verify every local markdown link target in docs/DEPLOYMENT.md exists on disk. If any missing target is found, fix only the broken link/path in docs/DEPLOYMENT.md; if none are missing, make no change and report no-op. | low | docs/DEPLOYMENT.md | done | No broken local link targets remain in docs/DEPLOYMENT.md; diff limited to docs/DEPLOYMENT.md or no-op. |



| F005 | Verify every local markdown link target in docs/README.md exists on disk. If any missing target is found, fix only the broken link/path in docs/README.md; if none are missing, make no change and report no-op. | low | docs/README.md | blocked | No broken local link targets remain in docs/README.md; diff limited to docs/README.md or no-op. |
| F006 | Verify every local markdown link target in docs/ai-team/README.md exists on disk. If any missing target is found, fix only the broken link/path in docs/ai-team/README.md; if none are missing, make no change and report no-op. | low | docs/ai-team/README.md | done | No broken local link targets remain in docs/ai-team/README.md; diff limited to docs/ai-team/README.md or no-op. |


| F007 | Verify every local markdown link target in docs/ADMIN_MANUAL.md exists on disk. If any missing target is found, fix only the broken link/path in docs/ADMIN_MANUAL.md; if none are missing, make no change and report no-op. | low | docs/ADMIN_MANUAL.md | done | No broken local link targets remain in docs/ADMIN_MANUAL.md; diff limited to docs/ADMIN_MANUAL.md or no-op. |
| F008 | Verify every local markdown link target in docs/API.md exists on disk. If any missing target is found, fix only the broken link/path in docs/API.md; if none are missing, make no change and report no-op. | low | docs/API.md | done | No broken local link targets remain in docs/API.md; diff limited to docs/API.md or no-op. |



| F009 | Verify every local markdown link target in docs/SECURITY.md exists on disk. If any missing target is found, fix only the broken link/path in docs/SECURITY.md; if none are missing, make no change and report no-op. | low | docs/SECURITY.md | done | No broken local link targets remain in docs/SECURITY.md; diff limited to docs/SECURITY.md or no-op. |
| F010 | Verify every local markdown link target in docs/DEBUGGING.md exists on disk. If any missing target is found, fix only the broken link/path in docs/DEBUGGING.md; if none are missing, make no change and report no-op. | low | docs/DEBUGGING.md | done | No broken local link targets remain in docs/DEBUGGING.md; diff limited to docs/DEBUGGING.md or no-op. |



| F011 | Verify every local markdown link target in docs/STATUS_REPORT.md exists on disk. If any missing target is found, fix only the broken link/path in docs/STATUS_REPORT.md; if none are missing, make no change and report no-op. | low | docs/STATUS_REPORT.md | done | No broken local link targets remain in docs/STATUS_REPORT.md; diff limited to docs/STATUS_REPORT.md or no-op. |
| F012 | Verify every local markdown link target in docs/TESTING_REPORT.md exists on disk. If any missing target is found, fix only the broken link/path in docs/TESTING_REPORT.md; if none are missing, make no change and report no-op. | low | docs/TESTING_REPORT.md | done | No broken local link targets remain in docs/TESTING_REPORT.md; diff limited to docs/TESTING_REPORT.md or no-op. |



| F013 | Verify every local markdown link target in docs/USER_MANUAL.md exists on disk. If any missing target is found, fix only the broken link/path in docs/USER_MANUAL.md; if none are missing, make no change and report no-op. | low | docs/USER_MANUAL.md | done | No broken local link targets remain in docs/USER_MANUAL.md; diff limited to docs/USER_MANUAL.md or no-op. |
| F014 | Verify every local markdown link target in docs/VOICE_CALLING_SETUP.md exists on disk. If any missing target is found, fix only the broken link/path in docs/VOICE_CALLING_SETUP.md; if none are missing, make no change and report no-op. | low | docs/VOICE_CALLING_SETUP.md | done | No broken local link targets remain in docs/VOICE_CALLING_SETUP.md; diff limited to docs/VOICE_CALLING_SETUP.md or no-op. |



| F015 | Verify every local markdown link target in docs/ai-team/DO_NOT_DELETE.md exists on disk. If any missing target is found, fix only the broken link/path in docs/ai-team/DO_NOT_DELETE.md; if none are missing, make no change and report no-op. | low | docs/ai-team/DO_NOT_DELETE.md | done | No broken local link targets remain in docs/ai-team/DO_NOT_DELETE.md; diff limited to docs/ai-team/DO_NOT_DELETE.md or no-op. |
| F016 | Verify every local markdown link target in docs/ai-team/SECURITY.md exists on disk. If any missing target is found, fix only the broken link/path in docs/ai-team/SECURITY.md; if none are missing, make no change and report no-op. | low | docs/ai-team/SECURITY.md | done | No broken local link targets remain in docs/ai-team/SECURITY.md; diff limited to docs/ai-team/SECURITY.md or no-op. |



| F017 | Verify every local markdown link target in docs/ai-team/QA_ACCOUNTS.md exists on disk. If any missing target is found, fix only the broken link/path in docs/ai-team/QA_ACCOUNTS.md; if none are missing, make no change and report no-op. | low | docs/ai-team/QA_ACCOUNTS.md | done | No broken local link targets remain in docs/ai-team/QA_ACCOUNTS.md; diff limited to docs/ai-team/QA_ACCOUNTS.md or no-op. |
| F018 | Verify every local markdown link target in docs/ai-team/AGENTIC_SYSTEM.md exists on disk. If any missing target is found, fix only the broken link/path in docs/ai-team/AGENTIC_SYSTEM.md; if none are missing, make no change and report no-op. | low | docs/ai-team/AGENTIC_SYSTEM.md | done | No broken local link targets remain in docs/ai-team/AGENTIC_SYSTEM.md; diff limited to docs/ai-team/AGENTIC_SYSTEM.md or no-op. |



| F019 | Verify every local markdown link target in docs/DEPLOYMENT.md exists on disk. If any missing target is found, fix only the broken link/path in docs/DEPLOYMENT.md; if none are missing, make no change and report no-op. | low | docs/DEPLOYMENT.md | done | No broken local link targets remain in docs/DEPLOYMENT.md; diff limited to docs/DEPLOYMENT.md or no-op. |
| F020 | Verify every local markdown link target in docs/ai-team/TESTING.md exists on disk. If any missing target is found, fix only the broken link/path in docs/ai-team/TESTING.md; if none are missing, make no change and report no-op. | low | docs/ai-team/TESTING.md | done | No broken local link targets remain in docs/ai-team/TESTING.md; diff limited to docs/ai-team/TESTING.md or no-op. |


