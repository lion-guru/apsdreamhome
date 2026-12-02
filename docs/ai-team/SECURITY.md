# Security checklist (always loaded)

1. **Tenant isolation** — read tenant id from the session/trait, never a literal. A cross-tenant read is a data breach even if it only renders on an admin page.
2. **SQL** — placeholders for all values; whitelist any dynamic column/direction. Watch for silent failures 1054 / 1146 / 1265 / 1364 — verify against live `SHOW COLUMNS`.
3. **Output** — `htmlspecialchars()` on every echoed DB/user value; JSON with `json_encode`; no raw HTML from leads/notes.
4. **CSRF + method** — POST for all writes, CSRF validated; no state change in a GET route.
5. **Authorization** — `requireAdmin()` / role gate on admin, associate, agent, employee and API routes. Hidden route ≠ secured route.
6. **Secrets** — keys stay in User-scope env vars or the credential store; report suffixes only. Never log a request body containing credentials.
7. **Money** — bookings, wallet, commission, EMI, refunds, penalties: read-only unless the owner explicitly ordered the write; always report what was written.
8. **External effects** — SMS, WhatsApp, email, AI dialing: dry-run by default. `--execute` / live send needs owner order.
9. **Honesty** — "stored" ≠ "working"; "allocation assumption" ≠ "measured signal"; RERA status must point to the legal desk / up-rera.in, never a guessed number.
10. **Uploads** — validate extension, MIME and size; store outside executable web paths; never trust the client filename.
