# Bug Queue Draft (evidence-only, owner/agent review)

Generated: 2026-12-29 (local log scan). No code changes made.

## Candidate 1 (likely stale, verify before coding)
- Signature: `[LoginNotification] Welcome WhatsApp failed: Call to undefined method App\Services\Communication\WhatsAppWebService::sendWelcomeMessage()`
- Evidence: `logs/php_error.log` lines 16311-16314 dated 2026-12-23 14:00:44/14:06:06/14:06:26/14:09:07.
- Current code check: `app/Services/Communication/LoginNotificationService.php` currently calls `$this->whatsappService->sendMessage(...)` (not `sendWelcomeMessage`). No `sendWelcomeMessage` symbol found under `app/`.
- Action: confirm no remaining callers in runtime; if none, treat as stale historical signature. Only code-fix if a live caller appears.
- Status: Documented in `docs/DEBUGGING.md` row 63 (family record; no live claim beyond that re-read).

## Candidate 2 (DB/schema, owner-gated)
- Signature: `DB Query failed [42S02]: ... Table 'apsdreamhome.payout_requests' doesn't exist | SQL: SELECT COUNT(*) FROM payout_requests WHERE status IN ('pending','requested','approved')`
- Evidence: `logs/php_error.log` 2026-12-28 20:06:20, 20:06:30, 2026-12-29 12:31:09.
- Action: locate caller (read-only grep), confirm intended table name/schema. Do NOT create/alter table without explicit owner approval/migration path.
- Status: Documented in `docs/DEBUGGING.md` row 64 (family record; no live claim beyond that re-read).

## Notes
- This file is a draft queue aid, not a backlog row.
- For real BACKLOG.md rows: require tight allowlist, repro evidence, and no DB/money/deploy impact.
