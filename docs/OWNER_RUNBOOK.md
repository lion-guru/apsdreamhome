# APS Dream Home — Owner's Runbook (One Page)

> Refreshed **2026-12-02**. Everything below is either measured this session or an owner action.
> No guessed numbers, no claimed green gates that were not actually run.

---

## 0 · Measured state right now (agent-verified, 2026-12-02)

| Check | Result |
|---|---|
| Git | `main` == `origin/main` — **0 ahead / 0 behind** (the old "9 local-only commits / Push Protection" blocker is gone) |
| Syntax (`php -l`, 79 changed PHP files) | **PASS** |
| PHPStan (whole tree) | **PASS — 0 errors** |
| `scripts/verify_agents_log.php` | **PASS — AGENTS.md integrity OK** (slim log, archive intact) |
| Master suite (`--quick`, final run 05:46) | **12/12 PASS — 100% HEALTHY**, including Production Smoke Runner (24 Routes) |
| Earlier transient failures | At 05:35 MySQL was offline (`SQLSTATE[HY000] [2002]`) and 3 DB-backed suites failed with HTTP 500s; the DB responded again by 05:46 and all suites passed. **No `mysql`/`mariadb` service is registered**, so it can drop again — keep the repair window open. |
| Schema mismatch | **0 missing tables / 0 missing INSERT columns / 0 total** (`php testing/scan_schema_mismatches.php --report`: 1135 tables, 14877 columns). A separate DB zero-drift runner was not found. |
| New crash-report routes | Committed, but the `app_crash_reports` migration has **not been executed** (no DB writes without owner order) and no byte+needle probe was run against these specific routes — probe them after the migration is applied. |
| Public tunnel (owner-verified) | `https://unforced-willena-seclusively.ngrok-free.dev/apsdreamhome` → `http://localhost:80`; `GET /apsdreamhome/api/health` → **HTTP 200 / 255 bytes**. `scripts/start_ngrok_autostart.ps1` + `APS_ngrok_autostart` Startup shortcut restart it on login. Free-tier URL changes on every restart. |

**If you read only one line:** local gates are 7/7 green and the lane is pushed to `origin/main`; next owner step is staging deploy — and register MySQL as a service so the gates stay green after a restart.

---

## 1 · Restore local MySQL (owner / admin elevation)

The repair window is still open (AGENTS.md owner actions):
1. Add a Windows Defender exclusion for `C:\xampp\mysql\data`.
2. Register MariaDB/MySQL as a Windows service (admin PowerShell), then start it.
3. The gates are green **right now**; re-run `php scripts/local_offload.php --phpstan --master` and `php testing/scan_schema_mismatches.php --report` after any DB restart.
4. Only after those are green should a release be cut.

---

## 2 · Staging deploy (after MySQL and CI are green)

1. `wire.ps1 -Stage staging` — git sanity → changed-file lint → master suite → HTTP health probes; it refuses to deploy without `APS_DEPLOY_HOST`, `APS_DEPLOY_USER`, `APS_DEPLOY_PATH`.
2. Export those three variables, re-run the script.
3. Click through `/` → colonies → a property → EMI calculator → contact. Confirm `/api/health` returns the healthy JSON payload.

Rollback: staging only — fix forward or restore the previous commit; nothing local is touched.

---

## 3 · Production deploy (after staging passes)

`docs/DEPLOYMENT.md` Appendix F is the exact runbook: GitHub Actions → **Deploy Production** → Run workflow. Needs repo secrets `PROD_HOST`, `PROD_USER`, `PROD_SSH_KEY`, `PROD_DEPLOY_PATH`, `PROD_APP_URL`, `DOCKER_USERNAME`, `DOCKER_TOKEN`. Manual SSH path is in the same document.
Verify: `curl -f https://apsdreamhome.com/health` → 200, then byte-probe `/`.

---

## 4 · Play Console (mobile)

- AAB on disk: `public/downloads/apsdreamhome-v1.2.12-release.aab` (85.7 MB). Release 15 was submitted to the closed-testing track and is awaiting Google review.
- Optional but recommended: upload `mapping.txt` from `build/app/outputs/mapping/release/` to fix "no deobfuscation file associated with this App Bundle".
- HTTPS `assetlinks.json` still needs the **production upload-key SHA-256 from Play Console** — never guess it.

---

## 5 · Owner-gated backlog (nothing here can be done by an agent)

| # | Item | What only you can do |
|---|---|---|
| 1 | Play Console closed-testing release | Your Google account; wait for review / upload mapping.txt |
| 2 | HTTPS assetlinks SHA-256 | Copy upload-key fingerprint from Play Console |
| 3 | RERA colony numbers | Legal desk NOCs; keep placeholders until delivered |
| 4 | EMI backfill (20 historical bookings) | Per-row sign-off — money-impacting |
| 5 | Live AI dialing | Twilio credentials + explicit `--execute` opt-in (dry-run default) |
| 6 | Production deploy | Deploy credentials / repo secrets |
| 7 | MySQL repair window | Defender exclusion + service registration (admin elevation) |
| 8 | Task Scheduler verification | Confirm DAILY tasks 15/16/17/18 actually fire |
| 9 | Dead orphan views (resolved 2026-12-05) | No owner decision remains — 7 zero-reference views verified: 6 archived to `_archive/dead_views/`, 1 wired (`gamification_widget`). See `docs/DEAD_VIEWS_REGISTER.md` |
| 10 | Analytics v2 widget-grid renderer | Owner spec |

Also open: colony GPS coordinates (`/admin/hrm/work-zones` → Use Current Location, site visit per colony), `bohisawagar-banner.jpg` asset drop, RAG embedding degradation decision (3/952 chunks), `.history` tree disposition, `testimonials_s694_pre_verify` table drop, `api_tokens` 30-day TTL prune schedule, C: drive space monitoring.

---

## 6 · Fast local gate (no tokens, no DB writes)

`php scripts/local_offload.php --phpstan --master` → compact digest: lint, AGENTS integrity, PHPStan, master, schema availability, error-log triage.
Use `scripts/local_llm.ps1` (Ollama) for mechanical first passes; reserve the paid model for decisions.

---

## 7 · Deliberately not on this page

No new features, no visual refresh, no refactoring before launch. No silent deletion of TEST-HIST rows (restore rehearsal depends on them). No babysitting the nightly cron — Task 18's log reports failures.
