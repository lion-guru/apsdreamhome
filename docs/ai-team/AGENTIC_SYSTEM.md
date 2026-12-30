# APS Agentic System (Local / Safe)

This is the local autonomous-dev support system for APS Dream Home. It is **low-risk by design**: no DB writes, no deploys, no money/SMS/call actions, no commits/pushes by the loop.

## What runs

| Component | How it runs | Purpose |
|---|---|---|
| `scripts/agentic_loop.php` | Windows Task Scheduler `APS-Agentic-Dev-Loop` (every 30 min + AtLogon) | Picks one ready low-risk backlog task, runs preflight/gates, asks OpenCode for a bounded plan/build, records artifacts. |
| `scripts/agentic_watchdog.php` | `APS-Agentic-Watchdog` (every 30 min) | Detects stale/suspect-stuck runs and writes watchdog report. |
| `scripts/agentic_discovery.php` | `APS-Agentic-Discovery` (every 2h) | Read-only scan: backlog readiness, recent error signatures, dirty worktree, key doc link integrity. |
| `scripts/agentic_issue_finder.php` | `APS-Agentic-Issue-Finder` (daily 07:30) | Read-only issue signals. |
| `testing/production_smoke_runner.php` / smoke runner | `APS-Agentic-Smoke-QA` (daily 09:00) | Smoke/QA evidence (read-only). |
| `scripts/agentic_status_report.php` | `APS-Agentic-Status-Report` (daily 08:30) | Writes status report + dashboard. |
| `scripts/agentic_health_check.php` | `APS-Agentic-Health-Check` (hourly) | Disk/DB/lock/heartbeat/scheduled-task health (read-only). |
| `scripts/agentic_notify.php` | `APS-Agentic-Notify` (every 4h) | Dry-run alert builder; Telegram/Email send is owner-gated. |
| `scripts/agentic_visual_regression.php` | `APS-Agentic-Visual-Reg` (every 4h) | GD pixel-diff against approved baselines (read-only). |
| `scripts/agentic_auth_survey.php` | `APS-Agentic-Auth-Survey` (every 4h) | Cookie-jar auth + role-page reachability survey (read-only). |
| `scripts/agentic_cleanup_runs.php` | `APS-Agentic-Cleanup` (weekly Sun 03:00) | Dry-run report of old run dirs; delete only with explicit `--delete`. |
| `scripts/agentic_doctor.php` | Manual (`scripts/run_morning_check.cmd`) | Runs watchdog + discovery + status report and opens dashboard. |

## Extra helpers

- Install/verify all schedulers: `pwsh -NoProfile -ExecutionPolicy Bypass -File scripts/register_agentic_tasks.ps1 -Status` (or `-Install`)
- Open dashboard (refresh + open): `scripts\open_agentic_dashboard.cmd` (desktop shortcut: `APS Agentic Dashboard`)
- Dry-run loop (preflight + plan only, no build): `scripts\run_agentic_loop_dry_run.cmd`
- Requeue blocked/failed/skipped low-risk task (dry-run default): `php scripts/agentic_task_requeue.php --id=A257 --apply`
- Visual PNG smoke (read-only): `php scripts/agentic_browser_visual_smoke.php`
- Cleanup old temp run dirs (dry-run default): `php scripts/agentic_cleanup_runs.php --days=14`
- Bug evidence draft (no backlog): `docs/ai-team/BUG_QUEUE_DRAFT.md`

## Morning check (one command)

```cmd
scripts\run_morning_check.cmd
```

Outputs:
- `storage/app/tmp/agentic_dashboard.html` (open in browser)
- `storage/app/tmp/agentic_status_report.txt`
- `storage/app/tmp/agentic_watchdog.txt` / `.json`
- `storage/app/tmp/agentic_discovery_latest.md` / `.json`

## Key files

- `docs/ai-team/BACKLOG.md` - primary backlog (A### rows).
- `docs/ai-team/BACKLOG_FUEL.md` - small safe fuel tasks when main backlog has no ready autonomous task.
- `storage/app/tmp/agentic_latest.json` - last loop result.
- `storage/app/tmp/agentic_task.log` - scheduler task log.
- `storage/app/tmp/agentic_runs/<run_id>/` - per-run artifacts (`preflight.txt`, `plan.txt`, `build.txt`, `summary.json`, etc.).
- `storage/app/tmp/agentic_blocked_ids.txt` - local blocklist (task IDs the loop must skip).

## When watchdog says STALE

Meaning: newest run has no summary and is old, but no `agentic_loop.php` process is running.

Check:
```powershell
Get-Content storage/app/tmp/agentic_task.log -Tail 80
Get-Content storage/app/tmp/agentic_latest.json
schtasks /Query /TN APS-Agentic-Dev-Loop /V /FO LIST
```

Usually no kill needed. Confirm a ready low-risk task exists and model quota is available.

## When watchdog says SUSPECT_STUCK

Meaning: run artifacts stopped updating but `agentic_loop.php` process is still running.

Check first (do not kill blindly):
```powershell
Get-Content storage/app/tmp/agentic_watchdog.txt
Get-ChildItem storage/app/tmp/agentic_runs | Sort-Object LastWriteTime -Desc | Select-Object -First 5
Get-CimInstance Win32_Process -Filter "ProcessId=<PID>" | Select-Object ProcessId,CreationDate,CommandLine
```

Only if confirmed hung (same PID, no new artifacts/heartbeat for long time):
```powershell
schtasks /End /TN APS-Agentic-Dev-Loop
Stop-Process -Id <PID> -Force
```
Or use the safe helper (shows PID, asks `YES` before kill):
```cmd
scripts\run_agentic_unstick.cmd
```
Then rerun manually:
```cmd
scripts\run_agentic_loop_task.cmd
```

## Safety rules

- Loop only edits allowlisted files for the selected task.
- Dirty allowlisted files are skipped (parallel-agent safety).
- No-op runs are marked blocked/skipped to avoid infinite loops.
- Owner-gated tasks (Play Console upload, real deploy, DB/money/legal/live-send) must stay blocked.
- Use OpenCode IDE/CLI for real coding decisions; local Ollama/DevMind is helper only.

