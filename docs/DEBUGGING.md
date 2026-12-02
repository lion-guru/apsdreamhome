# Debugging Runbook

## First move (free, no model tokens)
```sh
php scripts/local_offload.php --deep
```
Read the ~15-line digest. It already covers syntax, AGENTS integrity, schema, error-log triage, route/controller audits and infra conflicts. Do not paste raw logs into a model call when the digest answers the question.

## Error signatures seen in this project
| Signature | Meaning | First check |
|---|---|---|
| `1054 / 1056` | Unknown column. Also `SQLSTATE[42S22]: 1054 Unknown column '<col>' in 'field list'` when an `UPDATE … SET` names a column that does not exist (guessed audit columns: `punch_out` → `check_out_time`, `assigned_at`, `rescheduled_at`, `last_accessed`, `used` → `is_used`) — a hard fatal, not a silent failure | Live `SHOW COLUMNS FROM <table>` against **every** `SET` column; scanner `testing/scan_schema_mismatches.php` |
| `1146` | Missing table | `SHOW TABLES LIKE '<name>'`; migration status |
| `1265 / 1364` | Data truncated / no default | Column definition vs inserted value |
| `HY093` | Invalid parameter number. Two distinct messages: `Invalid parameter number: number of bound variables does not match number of tokens` (`prepare()` / `execute()` count drift) and `Invalid parameter number: mixed named and positional parameters` (named `:x` mixed with `tenantClause()`'s `?`) | Count `?` vs the `execute([...])` array; append tenant clauses with `array_merge()`; use `?` or `:name`, never both |
| `array_combine(): Argument #1 ($keys) and argument #2 ($values) must have the same number of elements` | `range(1, 0)` yields `[1, 0]`, so an empty tenant-param array fatals on every call | Replace with `array_merge([$first], $tParams)` |
| `Unsupported operand types: string / int` | View iterated an envelope instead of its nested payload | Iterate `['breakdown']`, coerce numerics with `is_numeric()` |
| `count(): Argument #1 ...` | `count()` on a non-array | Guard with `is_array()` / default `[]` |
| `show500` on admin page | Often a torn session returning the 14,678-byte login shell | Fresh `test_login=2` cookie jar; check needles, not status |
| `SQLSTATE[HY000] [2002]` | MySQL/MariaDB is not listening. Seen as `show500: Database connection failed: SQLSTATE[HY000] [2002] No connection could be made because the target machine actively refused it` (log line 200). Wrong `DB_HOST`/`DB_PORT` or the service is down — **env/config, not code**; `Database.php:97` only wraps the driver error | `netstat -ano \| findstr :3306`; `.env` / `config/database.php` host+port; `php scripts/health_check.php` |
| `SQLSTATE[HY000]: General error: 2006 MySQL server has gone away` | Connection dropped mid-request. Arrives as a same-second cascade: `TenantContext::setById error: …`, `ExperimentMiddleware failed: …`, then `DB Query failed [HY000]: … INSERT INTO visitor_page_views` (log lines 223–227). Server restart/crash, `wait_timeout`, or oversized packet — **env/config/infra, not a per-query code bug**; do not "fix" the SQL | MySQL uptime/restart history; `wait_timeout` and `max_allowed_packet`; re-run the page |
| `SMTP Error: Could not authenticate.` | Credential rejected/expired (e.g. Gmail app password), or `smtp_*` rows in `site_content` / `app_settings` overriding `.env`. Logged as `EmailService: Send failed: SMTP Error: Could not authenticate.` (log line 2) — **env/config, not code** | Test send at `/admin/settings/email` → `docs/CREDENTIALS_RUNBOOK.md:156`; never print the password (suffix only) |
| `Too few arguments to function … 0 passed in routes/router.php:448` | Route registered with no `{param}` placeholder, so the router takes the zero-arg branch `$controllerInstance->$handlerMethod();` (`routes/router.php:448`) while the controller method declares a required parameter. Arrives as a burst of identical fatals (log lines 8459–8471); the page 500s, not the route resolution | `php scripts/scan_route_handlers.php` (flags any handler whose required param count exceeds the route's placeholder count across `routes/*.php`); then add the missing `{param}` or give the method a default |
| `Maximum execution time of 120 seconds exceeded in app/Core/Database/Database.php:80` | `connect()` hangs inside the `new PdoCompat(...)` PDO constructor — DNS/TCP/TLS handshake or an overloaded/locked server, **not** a slow query (`Database.php:80` is `connect()`, no SQL yet). Log lines 102–103; same family as `[2002]`, just slow instead of refused — **env/config/infra, not a query bug** | `netstat -ano \| findstr :3306`; `.env` / `config/database.php` host+port; MySQL/MariaDB up and loaded; `php scripts/health_check.php`; `max_execution_time` vs a cold first connect |

## Tooling
- `logs/php_error.log` — triage via the digest; a timestamp + live code/schema check decides if a line is still real.
- `scripts/php_error_probe.php`, `scripts/health_check.php`, `testing/production_smoke_runner.php`.
- Live HTTP probe rule: byte count **and** needles. Status 200 alone is not proof.
- `docs/DEFECT_REGISTER.md` — known defects; `docs/QA_FINDINGS_WEB.md` / `_API.md` — past audit findings.

## Never
- No DB writes, migrations, pushes or live outbound calls while debugging.
- Do not delete or edit the OpenCode DB / service config while diagnosing; back up first.
- Do not treat a stale log storm as a live bug — verify against current code first.
- A `[2002]` / `2006` storm is often stale: confirm MySQL/MariaDB is up **now** (`netstat -ano | findstr :3306`) before chasing code — the 19-Nov 19:30 burst ended with the service refusing connections, not a query bug.
