# Verification gates (always loaded)

Run in this order; stop at the first red gate and report it:

| # | Gate | Command | Pass condition |
|---|------|---------|----------------|
| 1 | Syntax | `php -l` each changed PHP file | No parse errors |
| 2 | Static analysis | project PHPStan runner | `[OK] No errors` |
| 3 | Integrity | `php scripts/verify_agents_log.php` | `AGENTS.md integrity OK` (validates the slim against the archive) |
| 4 | Master suite | project master test runner | All suites PASS |
| 5 | Schema drift | project schema-check runner | 0 NEW, 0 known |
| 6 | DB zero-drift | project drift check | Core tracking tables byte-identical |
| 7 | Live route | HTTP probe with a fresh session | Expected byte count **and** needles present |

Probe rules:
- Status 200 alone is not proof — the login shell can also return 200/14,678 bytes. Check needles.
- Use a fresh `test_login=2` cookie jar for admin pages; a torn session masquerades as a missing needle.
- Never create business rows to test. If a POST must be exercised, use a recomputable cache or roll back only with owner approval.
- Report actual numbers (bytes, counts, timings), not adjectives.
