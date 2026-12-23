# Session note — WhatsApp Business API Catalog & Carousel (23 Dec 2026)

## Audit
Existing: `app/services/Communication/WhatsAppService.php` (Cloud API v18.0 text/template/button/list/image/document, `verifyWebhook`, `handleWebhook`, inbound→`leads`, `whatsapp_messages` logging), `WhatsAppSenderService`, `WhatsAppConfigController` (`/admin/whatsapp/settings`, `site_settings` `whatsapp_*`), webhooks `/api/whatsapp/webhook` and `/api/communication/whatsapp-webhook`. DB `plots`, `properties`, `colonies`, `whatsapp_messages`, `leads` already fit — **zero schema changes**.

## Implemented (commit `d75839f48`, +822 lines, 11 files)
- Config env/DB keys: `WHATSAPP_API_VERSION` (v21.0), `WHATSAPP_CATALOG_ID`, `WHATSAPP_BUSINESS_ACCOUNT_ID`, `WHATSAPP_WEBHOOK_VERIFY_TOKEN`, plus admin settings fields.
- `WhatsAppService`: `product`, `product_list` (≤10 sections / 30 items), interactive `carousel` template (≤10 cards, image header/body/URL or quick-reply CTA), DB-backed active-plot catalog mapping, `handleStatuses()` for `sent/delivered/read/failed`, `verifyWebhook()` with `hash_equals`.
- `GET /api/whatsapp/catalog-feed` (xml/json/csv) from active plots + properties, fully escaped, 700 items.
- `/admin/whatsapp/catalog-send` multi-select sender, dry-run by default (`live_send=1` explicit gate).
- Webhook verification + status-event handling; no duplicate `/api/whatsapp/webhook` route.

## Follow-up (payload unit test + discoverability)
- `testing/unit/test_whatsapp_catalog_payloads.php`: 23 pure assertions (no DB/HTTP), wired into master runner.
- `/admin/whatsapp/settings`: link to Catalog & Carousel Sender.
- Registered in `docs/ai-team/SYSTEM_MAP.md` §13.

## Full workflow UI (follow-up)
- Routes/views: `/admin/whatsapp/hub` (setup state, delivery counters, 6-step workflow, recent activity), `/admin/whatsapp/catalog-preview` (active plots with `product_retailer_id`, feed URL + copy), `/admin/whatsapp/message-logs` (whitelisted status filter tabs), `/admin/whatsapp/catalog-send` lead picker (auto-fills phone), cross-links from `/admin/whatsapp/settings`.
- Probes (admin jar): hub 200/445,696 B; preview 200/457,580 B; logs 200/443,574 B; logs?status=delivered 200/442,033 B; sender 200/497,692 B; settings 200/450,761 B — all expected needles present, DB delta 0.

## Security hardening (follow-up)
- `X-Hub-Signature-256` HMAC verification in `WhatsAppService::verifyWebhookSignature()` (config `whatsapp_app_secret` / `WHATSAPP_APP_SECRET`), enforced on both webhook endpoints; legacy pass-through while no secret is saved. Settings UI has a password field showing only a 4-char suffix. 5 new unit assertions (28/28 total).
- Catalog feed ETag (`304` on `If-None-Match`); global `HasSecurityHeaders` still sends `Cache-Control: no-store`, which wins on that header.

## Gates & probes
`php -l` clean, JS `node --check` clean, PHPStan `[OK] No errors` (`--memory-limit=1G`; bare 512M hit memory limit once), `AGENTS.md integrity OK`, master `22/22 PASS` (→ `23/23` after wiring unit test), `TOTAL MISMATCHES: 0`.
Live dry-run probes: feed XML 200/437,860 B; JSON 200/321,584 B (700 products); CSV 200/219,643 B; admin sender 200/492,911 B; dry-run `product_list` 200/486 B, `carousel` 200/850 B, `product` 200/314 B; webhook wrong token 403/9 B; status-only event 200/`ok`. DB before/after across `leads`, `site_visits`, `whatsapp_messages`, `plots`, `properties`, `ai_conversations`: **delta 0**. No live WhatsApp sends; `WHATSAPP_CATALOG_ID` and an approved `carousel` template are needed before `live_send=1`.
