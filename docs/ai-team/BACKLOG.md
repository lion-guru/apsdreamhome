# Autonomous work queue — one task per run

Only rows with `status: ready` are eligible. The loop picks the first one. `risk` must be `low`; `files` is a hard allowlist — any edit outside it is reverted automatically. Never add money, DB-write, deploy, commit or app/** core work here without owner approval.

| ID | Task | risk | files | status | acceptance |
|---|---|---|---|---|---|
| A01 | Refresh `docs/ai-team/SYSTEM_MAP.md` "Known findings" with today's gate results | low | docs/ai-team/SYSTEM_MAP.md | done | No duplicate entry; integrity gate green |
| A02 | Tighten `docs/DEBUGGING.md` with the 3 most recent error signatures | low | docs/DEBUGGING.md | done | No invented signature; digest still green |
| A03 | Check `docs/legal/*` for placeholder leakage and report (do not edit legal text) | low | docs/legal/README.md | done | Report lists placeholders; no legal text changed |
| A04 | Verify every link in `docs/DOCS_INDEX.md` resolves | low | docs/DOCS_INDEX.md | done | 0 missing links reported |
| A05 | Add the biggest missing family to `docs/DEBUGGING.md`: DB outage (`SQLSTATE[HY000] [2002]` actively refused, `2006 MySQL server has gone away`) and the SMTP auth failure, each quoting the real line from `logs/php_error.log` and labelled env/config not code | low | docs/DEBUGGING.md | done | Simple read: DEBUGGING.md has rows containing `2002`, `2006` and `Could not authenticate`, each traceable to a line that exists in `logs/php_error.log`; no signature added that is absent from the log; no other file in the diff |
| A06 | Make the AI-team registry match the files on disk: RULES.md + README.md send local-first passes to `scripts/local_llm.ps1` instead of a `local` subagent and `/local-review` (neither exists), and SYSTEM_MAP.md lists the real `coordinator` agent and `next-task` command | low | docs/ai-team/RULES.md, docs/ai-team/README.md, docs/ai-team/SYSTEM_MAP.md | done | Simple read: 0 matches for "local subagent" / "`local`" agent / "/local-review"; SYSTEM_MAP.md contains `coordinator` and `next-task`; RULES.md is not longer than before; only these 3 files changed |
| A07 | Replace the un-runnable gate names in `docs/ai-team/TESTING.md` with the real paths that exist on disk (`vendor\bin\phpstan.bat analyse`, `testing/master_test_runner.php`, `testing/scan_schema_mismatches.php`, `scripts/verify_agents_log.php`) and mark gate 6 honestly: no standalone DB-drift script exists, so "byte-identical" stays a manual per-change assertion, not a runnable gate | low | docs/ai-team/TESTING.md | done | Simple read: TESTING.md names all 4 real paths and contains 0 occurrences of "project drift check"; file is ≤ 20 lines; no path named in the table is missing on disk; no other file in the diff |
| A08 | Add the two error classes still missing from `docs/DEBUGGING.md`, each quoting a real log line: `Too few arguments to function … 0 passed in routes/router.php:448` (route registered without `{param}` while the controller method requires one — log lines 8459–8471) and `Maximum execution time of 120 seconds exceeded in app/Core/Database/Database.php:80` (connect hangs inside the PDO constructor — log lines 102–103; env/infra, not a query bug) | low | docs/DEBUGGING.md | done | Simple read: DEBUGGING.md contains `routes/router.php:448` and `Database.php:80`; both quoted fragments exist in `logs/php_error.log`; no signature added that is absent from the log; no other file in the diff |

## Rules for adding a row
1. One row = one small, verifiable task. No "improve the project" tasks.
2. `files` must be existing files you allow the agent to edit (comma separated).
3. Acceptance must be checkable by `php scripts/local_offload.php` or a simple read.
4. After a run, status becomes `done` or `failed` with evidence in `AUTONOMOUS_LOG.md`.
5. Owner-only work (grievance officer identity, legal approval, published CMS pages, credential rotation, money, deploy) NEVER goes in this queue.
