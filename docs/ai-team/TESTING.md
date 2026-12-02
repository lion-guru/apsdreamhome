# Verification gates (always loaded)

Run in this order; stop at the first red gate and report it:

| # | Gate | Command | Pass condition |
|---|------|---------|----------------|
| 1 | Syntax | `php -l` each changed PHP file | No parse errors |
| 2 | Static analysis | `vendor\bin\phpstan.bat analyse` | `[OK] No errors` (raw format may omit the summary line — exit code is the authority) |
| 3 | Integrity | `php scripts/verify_agents_log.php` | `AGENTS.md integrity OK` (validates the slim against the archive) |
| 4 | Master suite | `php testing/master_test_runner.php` | All suites PASS |
| 5 | Schema drift | `php testing/scan_schema_mismatches.php` (bare = exit 1 on findings; `--report` = report-only) | `TOTAL MISMATCHES: 0` |
| 6 | DB zero-drift | (manual — no script exists) | Before/after row counts + sums asserted per change on the core tracking tables; state the numbers in the change report |
| 7 | Live route | HTTP probe with a fresh session | Expected byte count **and** needles present |

Probe rules:
- Status 200 alone is not proof — the login shell can also return 200/14,678 bytes. Check needles.
- Use a fresh `test_login=2` cookie jar for admin pages; a torn session masquerades as a missing needle.
- Never create business rows to test. If a POST must be exercised, use a recomputable cache or roll back only with owner approval.
- Report actual numbers (bytes, counts, timings), not adjectives.
