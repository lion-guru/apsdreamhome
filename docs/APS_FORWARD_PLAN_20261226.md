# APS Dream Home — Forward Implementation Plan (2026-12-26)

> Built from chat-transcript evidence + live source cross-verify. Pixel-level image
> scan is not possible in this text session (images not delivered to this model).
> Re-attach screenshots in a vision-enabled model if pixel review is required.

---

## 0. Current state (what is DONE)

| Area | File | Status |
|---|---|---|
| API error handling | `lib/core/services/api_service.dart` | ✅ friendly mapped errors, no `Unknown error occurred`/raw exception leak |
| Register false-failure | `app/Http/Controllers/Api/MobileAuthApiController.php::register()` | ✅ `needs_login` success path; raw leak removed; `php -l` PASS |
| Google login leak | same file `googleLogin()` | ✅ generic message |
| LiveChat welcome + leak | `app/Http/Controllers/Front/LiveChatWidgetController.php` | ✅ `cleanWelcome()` (mojibake strip + fallback) + poll/history leak removed; `php -l` PASS |
| RERA API null-safe | `app/Http/Controllers/Api/MobileUserApiController.php::reraProjects()` | ✅ normalized + honest message |
| RERA UI null guard | `lib/presentation/pages/tools/rera_lookup_page.dart` | ✅ `Not published yet` (no literal null / no query-fallback) |
| AI chat UI | `lib/presentation/pages/ai/ai_chatbot_page.dart` | ✅ markdown render, pinned-context prepend + `context_label`, connection-state + sanitized errors (subagent) |
| Live chat UI | `lib/presentation/pages/tools/live_chat_page.dart` | ✅ welcome sanitize, session persist, real last_id polling, offline ack (subagent) |
| Home loan apply | `lib/presentation/pages/customer/home_loan_apply_page.dart` | ✅ phone QA leak + raw exception toast removed (subagent) |
| Home page counters | `lib/presentation/pages/customer/home_page.dart` | ✅ fabricated 24/7 tile removed, live stats with `—` fallback (subagent) |
| Claims guard | `scripts/check_mobile_claims.ps1` | ✅ PASS (placeholder/raw-error leak guard) |
| Audit + workflow | `docs/APS_E2E_AUDIT_AND_WORKFLOW_20261225.md` | ✅ 58-screen catalogue + E2E workflow/invariants/roadmap |

Verification gates passing: `flutter analyze --no-pub` (touched Dart) = No issues; `php -l` (touched PHP) = PASS; claims guard = PASS.

---

## 1. End-to-end system / workflow (source-grounded)

### 1.1 Customer money journey (invariants)
Lead → Site Visit → Booking (token/DP) → Agreement + E-Sign → Registry Appointment →
Possession Handover, with Payment / EMI / NACH Mandate running in parallel.

Invariants to enforce:
- Booking cannot exist without a valid payment (token/DP) and a linked site-visit/lead.
- EMI schedule must be derived from booking amounts — never hardcoded/fabricated.
- NACH mandate is per-booking and only after a booking exists (global banner must NOT leak to unrelated pages).
- Agreement/E-Sign must block registry until signed.
- Possession requires registry completion.

### 1.2 Associate/MLM journey
Register (must have sponsor referral code) → Network tree/wallet/commission → Rank progress → Payout.
Invariants: sponsorless signup rejected (done in `register()`), referral code unique, wallet auto-created (done).

### 1.3 Role journeys
Customer (browse/book/pay/NACH/registry/support), Associate/Agent (leads/site-visits/team/commission),
Telecaller (bulk ops/script), Employee/HR, Admin (tickets/analytics/colony ops/RERA/MLM).

### 1.4 Support + AI
Support tickets (open → in-progress → awaiting-reply → resolved → closed) with detail + reply;
Live chat (visitor + bot auto-reply + agent handoff); AI assistant (deterministic personal answers first,
then RAG/system prompt). AI must honor `context_label`/pinned context and never invent facts/phone numbers.

---

## 2. Remaining P0 (source fixes — execute next)

### P0-A. AI/RAG persona + context (PHP)
- File: `app/Http/Controllers/Api/AIAgentApiController.php` (+ `GeminiApiController.php`, `AIChatbotController.php`)
- Remove/replace `Company Quarters` / Raghunath-only bias / `750+ plots` stale facts with APS colony data.
- Remove `[Yahan aapka office number likhein...]` placeholder → real `AppConstants.supportPhone` (9277121112).
- Honor `context_label`/`context` server-side (line ~160 reads `context_label` — verify it feeds the prompt).
- Never expose raw Exception/PDO/SQLSTATE in AI responses (mirror the Flutter-side sanitization).
- Verify: send a context question → answer uses the labeled colony; no placeholder phone; no wrong colony.

### P0-B. Site-visits / colonies JSON reliability (PHP)
- `app/Http/Controllers/Api/MobileAgentApiController.php::siteVisits()` (line 444) and
  `BookingController.php::siteVisits()` (line 56): ensure consistent `{success, data}` shape, no raw leaks,
  empty-state honest message.
- Colonies stats/list JSON: confirm `coloniesStatsProvider` fields (`active_colonies`, `plots_booked`,
  `happy_families`) exist and match Dart keys; add graceful `—` on server error.

### P0-C. Support ticket detail endpoint (PHP)
- `AdminMobileController.php::supportTicketDetail($id)` (line 2814) — verify it exists for the customer
  (not only admin) route; add customer-scoped detail + reply if missing; generic errors only.

### P0-D. Flutter UI/layout P0
- **FAB/modal overlap**: `lib/app.dart` already hides AI FAB on popup/keyboard/`/home`/`/ai-chat`/`/live-chat`
  (lines 118-131). Verify no residual overlap on remaining routes; add support-FAB route to hide list if needed.
- **Post Property furnishing/dropdown**: `lib/presentation/pages/.../post_property_page.dart` — verify furnishing
  dropdown state binding (`furnished` field maps to `furnishingUnfurnished/Semi/Fully` in `property_listing_service.dart`);
  fix broken/empty dropdown selection and form validation.
- **Contrast audit**: `lib/presentation/pages/property/property_gallery_page.dart:358` uses
  `foregroundColor: AppTheme.textPrimaryLight` — confirm background is light (else fix to white on primary).
  `solar_subsidy_page.dart` gold+dark is fine.
- **Colonies title/rate overflow**: `colonies_page.dart` already has ellipsis + `₹` + `FittedBox`; re-verify on
  narrow width (screenshot lag likely) and harden if needed.

### P0-E. Data/DB cleanup (owner-gated)
- `colonies.rera_number` NULL → owner fills real RERA numbers (API now shows "Not published yet").
- `widget_settings.welcome_message` garbled → clean DB value (code sanitizes as safety net).
- Remove test/seed rows: `@test.com` MLM team, Patna/₹1K-1K job providers, stale inquiries
  (`Babu/854632568/ghsvsjbbs hshjah`).
- Clean QA phone `8564978568` from any remaining profile/test data.

---

## 3. P1 (post-P0 polish)
- Post Property end-to-end create + edit + validation; image upload reliability.
- NACH mandate flow: per-booking eligibility only; remove any residual global banner.
- E-Sign + Document Vault + Virtual Tour wiring (confirm endpoints exist and UI reaches them).
- Rank Progress / commission consistency with wallet.
- Support chat + ticket integration (chat session ↔ ticket handoff).
- i18n completeness (Hindi/English parity for new strings).

## 4. P2 (hardening)
- Rate-limiting + authz on all public endpoints (register, solar, AI, chat).
- E2E test suite (`testing/visual_tests/MASTER_TEST_RUNNER.js`, `E2E_MASTER_TEST.mjs`) coverage for
  booking→payment→NACH→registry happy path + failure paths.
- Observability: structured error codes (not free-text) so mobile can map friendly messages.

---

## 5. Owner decisions / infra blockers (cannot be fixed by code alone)
1. **API base URL / deploy**: `AppConstants.baseUrl` defaults to `https://apsdreamhome.com`, but `AGENTS.md`
   says production unreachable from dev (ngrok active). This causes `Connection error` / empty loads / AI
   Connection Issue. Action: deploy prod (docs/DEPLOYMENT.md Appendix F) OR build with stable HTTPS tunnel
   (`--dart-define=API_BASE_URL=...`). Must be resolved before UI fixes can be verified live.
2. RERA DB values, seed/test-data cleanup, Play review/assetlinks.

---

## 6. Verification commands (run after each batch)
```bash
cd C:\xampp\htdocs\apsdreamhome\mobile\apsdreamhome_app_v2
flutter analyze --no-pub

cd C:\xampp\htdocs\apsdreamhome
powershell -NoProfile -File scripts\check_mobile_claims.ps1
C:\xampp\php\php.exe -l app\Http\Controllers\Api\AIAgentApiController.php
C:\xampp\php\php.exe -l app\Http\Controllers\Api\MobileAgentApiController.php

# Master tests
node testing/visual_tests/MASTER_TEST_RUNNER.js
node testing/visual_tests/E2E_MASTER_TEST.mjs
```

---

## 7. Recommended execution order (next actions)
1. **P0-A** AI persona/context/placeholder (highest trust impact) — `AIAgentApiController`.
2. **P0-B** site-visits/colonies JSON reliability.
3. **P0-C** support ticket detail (customer-scoped).
4. **P0-D** Flutter UI: post-property dropdown, FAB overlap recheck, contrast audit.
5. Re-run all verification gates.
6. Owner: deploy/tunnel + DB cleanup (enables live end-to-end verification).
