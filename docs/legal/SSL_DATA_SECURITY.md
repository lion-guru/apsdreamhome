# SSL & Data Security — DRAFT statement of actual controls

DRAFT for owner/legal review. Do not publish as a certification.

## Controls present in code (verified)
- Session cookies: `httponly=true`; `samesite=Lax` (`AuthService`, `SessionManager`) / `Strict` (`SecurityMiddleware`); `secure=true` only when HTTPS is detected.
- Session lifetime: 7200 seconds in `SessionManager`; configurable timeout in `AuthService`.
- `SecurityMiddleware` / `SystemIntegration` harden session and request handling.
- CSRF validation on state-changing POSTs in the app (per project rules and views).
- Role-based access gates (`requireAdmin()` and role checks) on portals and APIs.
- Secret service configuration rows are AES-256 encrypted (`service_configs`, `is_secret=1`).
- AI credentials live in the v2 credential store and User-scope env vars, never in scripts; full keys are never printed.
- Verification gates: `php scripts/local_offload.php --deep`, master suite, schema scanner, zero-drift checks.

## Gaps / not yet true
- **HTTPS assetlinks SHA-256** for `public/.well-known/assetlinks.json` is still pending (owner action).
- No published security policy or responsible-disclosure contact.
- No documented breach-notification workflow (DPDP gap).
- No documented retention/deletion schedule.
- Some application DB rows hold a plaintext legacy API key (found by deep audit: `settings#460`, `api_keys#39`) — owner decision to rotate/clear; **not fixed here**.

## Draft public statement
> We use HTTPS where configured, protect sessions with HttpOnly/SameSite/Secure attributes, restrict access by role, validate state-changing requests, and encrypt stored secret configuration. No system can guarantee absolute security. Report concerns to the published Grievance Officer. **[Publish only after the pending items above are closed.]**
