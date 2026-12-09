# Mobile hardening + telecaller/dispatch parity — 2026-12-09 (5 commits)

Commits: `93df8c22e`, `8ca79c06e`, `08d0423dd`, `f912ff2bb`, `c385a8878` (all pushed; APKs on-disk per repo convention, AABs committed with SHA256 in messages).

## What was broken -> fixed

1. **Agent pages crashed on open** — `User.id` is a String getter; `(user.id ?? user['id'] ?? 0) as int` threw String->int on Site Visits, Follow-ups, Documents, Properties, My Team, Rank Progress. All six now `parseInt` via parse_helpers. Device-verified on vivo phone (3 pages rendered, filters OK).
2. **Cast sweep 4** — same PDO-string class in colony_health (also `grade` is a Map `{letter,label,color}` — was rendering map toString), payment-history, deal_pipeline, listing-packages, emi-calculator, ai_data_extractor, app_update_service.
3. **Employee geo-ping loop** — `employee_pings` existed (0 rows), endpoint existed, mobile never called it. Foreground 5-min ping while punched in (+immediate on start), silent-skip on null fix, stops on punch-out/dispose. Server contract: ping requires active check-in (400 after checkout). Device-verified (immediate ping row with real GPS).
4. **Employee site-visits calendar** — new page reusing GET /agent/site-visits (assigned_to scope; employee tokens work unchanged), grouped by day. Device-verified with probe visit.
5. **Telecaller parity APIs** — claim/release/outcome/pool mirrored from web portal (manager/role gates, tenant always-bound, agents.id FK-safe call_logs, status map, callback crm_tasks+followups). Mobile: pool section + claim/release buttons + outcome dialog repointed with value mapping.
   - **Latent bug found:** MobileTelecallerApiController lacked `skipCsrfProtection()` override -> BaseController 403'd EVERY POST incl. pre-existing submitReport. Fixed; submitReport verified working.
   - Mobile deviations from web (documented): claim already-mine and release already-released return idempotent 409/success without duplicate audit rows (web re-inserts).
6. **Offline sync queue could never sync** — three stacked defects: queue writer stored `Map.toString()` instead of JSON (unparseable); _uploadEntity switched on plural table constants while producers enqueue singular names ('lead','call_log','property_favorite','booking') — everything hit default UnknownFailure. Fixed writer (jsonEncode) + switch (producer names). Property update PUT into nonexistent endpoint replaced with honest throw.
7. **Favorites endpoint** — required body user_id (spoofable) + body property_id, so mobile's path-based calls always 400'd. Now: route param + token identity + idempotent set-state via explicit `is_favorite`. Verified replay-safe + spoof-proof.
8. **Manager dispatch surface** — GET /site-visits/executives + GET /site-visits/pending (manager-gated) + new AdminSiteVisitsPage (/admin/site-visits) with assign sheet reusing existing client method. Assign is manager-only server-side, hence admin shell not agent page. API-verified (empty visitor phone => template send skipped; api_status click-to-chat).
9. **Demand letters** — new token-gated GET /demand-letters/{id}/pdf streaming stored PDF (ownership = detail()'s gate); mobile downloads bytes with Bearer (payslip pattern) instead of browser-launching a 404 URL. **Join bug fixed:** list/detail/pdf inner-JOINed `bookings` but `booking_demand_letters.booking_id` FKs to `plot_bookings` — letters could never match. Now plot_bookings everywhere.
10. **Inquiry forms saved nothing** — serviceInterest only flashed+redirected; constructionInquiry called a nonexistent parent method. Both persist to contact_submissions now (JSON path for mobile, legacy web flow kept). Router CSRF excluded the two public inquiry paths (precedent /form/) — mobile JSON POSTs were being referer-redirected at the gate. Mobile submits show success only on 200 + success:true.
11. **Dead GETs removed** — construction services/projects + interior services/portfolio/testimonials have no routes; pages kept honest empty states without guaranteed-404 calls. Zero-caller shift-roster wrappers + constants deleted (verified no routes/callers).

## Verified
- Devices: vivo phone — agent pages, colony health (deep link + 5 colonies), employee punch-in/ping/punch-out, employee calendar (probe).
- API E2E (probe rows, all cleaned, verified 0 left): telecaller claim/re-claim/outcome(callback rows)/release/negatives (400/403/404/409), submitReport revival, favorites set/replay/spoof, demand PDF owner-200/non-owner-403 + list join, dispatch executives/pending/assign + notification/task rows, both inquiries persisted + validation 400, DELETE lead alias soft-delete.
- NOT device-verified: telecaller claim/release buttons + dispatch assign sheet tap-through — phone was in concurrent owner use during attempts (taps stopped deliberately); reconnect phone idle for a 2-minute pass. Backends fully API-proven; UI compiles/analyzes clean.
- Gates per commit: php -l, PHPStan [OK], master 12/12 (one login-throttle flake rerun), schema 0, AGENTS integrity OK, flutter analyze clean, flutter test 79/79.
- `\APS_MasterCron` Dec-9 01:00 run: Last Result 0 (was 255) — bootstrap CLI guard confirmed in schedule. php_error_probe: no new signatures beyond Dec-8 stale set.

## Still owner-blocked
Play Console AAB upload (browse extension paired-offline — owner opens browse-profile Chrome), PROD deploy secrets (4 missing), RERA numbers, Razorpay keys, Lakeview 32 plot records + per-plot rates, Braj exact Google pin, assetlinks production SHA-256, EMI backfill per-row sign-off, live WhatsApp/SMS sends.
