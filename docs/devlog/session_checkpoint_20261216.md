# Session Checkpoint — 2026-12-16 (read this first after compaction)

Code-side work is complete, committed and pushed. Everything below is
live-verified. Pending items need owner input / money decisions / external
deliverables — listed with exact next actions.

## Landed this arc (all pushed, master 12/12, PHPStan clean)

- **AI voice booking upgrade** (`docs/devlog/voice_booking_upgrade_20261216.md`):
  implemented missing `AIVoicePipeline::processTurn()` (ConversationEngine
  slot-flow reuse), voice-chat route public for guests + per-IP rate
  limit, booking fallback colony/lead linkage, home-page Voice Booking
  CTA + widget auto-mic, cancel-exit session close, IVR digit-2 callback
  schedules a real AI callback, digit-3 transfer books urgent agent task,
  busy/no-answer/timeout retry window (+6h, attempt-gated, cron due-check
  respects it). Live dialing stays owner-gated (`--execute`); no call was
  placed by any probe. HTTP gather E2E from localhost still 403 on
  signature URL reconstruction (documented in devlog); logic proven at
  service level.
- **User Insights** (`/admin/user-insights`): web device split 30d from
  visitor UA (unknown shown honestly), top pages, app tokens, push
  platform + push-by-role splits, app feedback/suggestions, open
  grievance/helpdesk/support counts, recent monitoring errors. Morning
  Brief gained: Past-Date Visits, Stale Receipts >7d, Open Grievances
  >7d, Pending Past Due Date, Team KYC Pending, Dormant Team (No Login
  30d), Mobile Web Views 30d cards.
- **Data corrections:** `ApiAuthService::login` now stamps
  `last_login_at` + stores `device_info` (app-supplied or UA fallback,
  capped 255); Google/Air-OTP/loginV2 stamps added (landed via parallel
  batch); Firebase login fail-closed implemented (no 500; structured
  refusal until `FIREBASE_PROJECT_ID` set). Overdue auto-flip wired as
  runner task 57 (pending-receipt guard; live flip 21 rows). Stale visit
  expiry task 58; stale voice session watchdog task 59.
- **Archives (idempotent migrations, rows preserved):** legacy `payouts`
  5 orphans, `mlm_commissions` 6 NULL-associate rows (ids 1-2 with
  beneficiary deliberately kept), generic `payment_schedules` 5 seeds.
- **Audits:** `docs/devlog/money_blackhole_audit_20261212.md` (addenda
  through 2026-12-15), `docs/devlog/bhulekh_overnight_20261211.md`
  (owner-session checklist), `docs/devlog/voice_booking_upgrade_20261216.md`.
- **Scanner fix:** route-guard method search case-insensitive (2 false
  WARNs gone). Mobile IdCard `current_level` fix (parallel batch).
  Monitoring LoggingService + RequestService namespace/phantom repairs.
  Helpdesk TEST_S666 ticket closed.

## Live counts at checkpoint (2026-12-16 evening)

bhulekh queued 14 · grievances open 17 (all unassigned) · team KYC
pending 30 · dormant team 14 · stale receipt 1 (₹73,260, 14-Nov) ·
past-due pending 1 (guarded booking-12 row) · past-date visits 0 ·
voice sessions in-progress 0 · mlm payout draft 1 (₹7.00L) · legacy
mlm_commissions pending 2 (associate_id=1, ₹48,284 + ₹3,00,000).

## Pending — needs owner / external input (exact next actions)

1. **Bhulekh:** run `php scripts/bhulekh_worker.php --watch --max=20`
   with owner present to type 14 captchas (jobs #9-22 in
   `bhulekh_fetch_jobs`). Checklist in bhulekh devlog.
2. **Grievances:** give category-wise contractor/staff names + cost
   estimates → assignment fill is one update. Fields ready.
3. **Receipt ₹73,260:** accounts verify against bank statement → clears
   the Morning Brief stale-receipt card and booking-12 due display.
4. **Money decisions:** draft payout batch ₹7,00,824 approve/cancel;
   legacy mlm_commissions ids 1-2 keep/clear; expense approval id 3
   (approver user 2, pending since 2026-06-11); clawback netting ₹26.76L
   statement in audit doc. Nothing moves without owner order.
5. **ID Activation plan:** kit vendor quote + legal review gate the DB
   payout-rule changes (engine depth 25 already done). See
   `docs/ID_ACTIVATION_PLAN.md`.
6. **D-block rate ₹1299:** owner date needed; DB still ₹999.
7. **File drops to Downloads:** Braj site photos, Raghunath CAD layouts,
   Gata 509 registry papers, buyer names/registry for Suryoday sold plots.
8. **Owner-only:** Play Console closed testing, assetlinks SHA-256,
   RERA colony numbers (all NULL), QA password rotation, scheduler
   firing confirmation (DAILY tasks incl. 15/16/17/57/58/59).

## Working rules learned (keep)

- Tracked paths are lowercase `app/services/...` — capital-case staging
  silently misses. Always `git diff --cached --stat` before commit;
  commit with explicit pathspec. Staged-area sweeps happened twice from
  parallel lane — check staged set every time.
- Smoke runner flakes under parallel load (login throttle 5/min):
  standalone 38/38 is the proof; master rerun after 30-60s sleep.
- Status-callback/gather HTTP E2E cannot complete from localhost
  (signature URL reconstruction 403s) — service-level probes with exact
  SQL are the honest proof here; never brute-force signatures or fake
  tokens. Never print secrets (suffix only); .env/service_configs
  credentials stay out of reports.
- Faithful-card discipline: no Morning Brief card gets added when its
  data source is unmaintained (last_login_at pre-fix), test-account
  concentrated (unread notifications), or credential-gated
  (notification failures). Record instead.
- Gates per code change: `php -l` → isolated PHPStan → master 12/12 →
  `php scripts/verify_agents_log.php` → live byte+needle probe.
