# AI Voice Booking Upgrade — 2026-12-16

Deep scan of every voice surface (home page widget, chat-voice, IVR/Twilio
outbound, voice notes) before touching anything. Findings were worse than
expected: the public voice-booking path was broken at three independent
layers, and two of them failed silently.

## What was broken

1. **`AIVoicePipeline::processTurn()` did not exist.** The public voice
   booking widget posts transcripts to `/api/v2/mobile/voice-chat`, which
   called `$pipeline->processTurn(...)`. No such method existed anywhere in
   `app/` (the wrapper class only had a constructor), so every turn threw
   and the controller's catch returned a generic Hindi apology with
   `success:true` — the widget looked alive but could never book anything.
2. **The route required a Bearer token the public widget never sends.**
   `/api/v2/mobile/voice-chat` sat behind `ApiAuthMiddleware`, while the
   website widget fetches it as a guest with no Authorization header —
   401 on every public conversation before the missing-method bug even
   mattered. Logged-in web sessions failed too (middleware knows no
   session fallback).
3. **Chat booking fallback created junk linkage.** `VisitService::
   bookVisit()` requires `property_id`/`visit_time`/`customer_email`, which
   chat data never has, so `ActionHandlers::bookSiteVisit` always fell to
   the direct insert — with free-text property in notes and a
   `lead_activities` row with `lead_id=0` on every single booking.
4. **Voice sessions leaked.** `voiceChat` created `ai_call_sessions` rows
   that were never closed (24 `in_progress` from Jul–Nov 2026, no call_sid,
   no end), and the home page had no voice CTA at all despite the widget
   being included in the base layout.

## What changed

- **`AIVoicePipeline::processTurn()` implemented** mirroring
  SmartAIController's proven wiring: ConversationEngine slot-flow first
  (book_site_visit: property → name → phone → date → confirm, state in
  `ai_chat_conversations` under a `voice_<id>` session key), confirmation
  executes via ActionHandlers, otherwise AIService general reply.
  Transcript is appended to the call session; a successful booking closes
  it (`completed`/`interested`, follow-up +1 day — mirroring the Twilio
  gather outcome mapping).
- **Route made public by design** (middleware removed from voice-chat
  only) with a per-IP rate limit (`voice_chat_<ip>`, 30/min) at the top of
  `voiceChat()` before any session/LLM work. Logged-in app users targeting
  this route still work; identity comes from the session when present.
- **Booking fallback linkage:** colony resolved by name LIKE into
  `site_visits.colony_id`, lead resolved by phone into `lead_id`, and the
  activity note is only written against a real lead (lead_id=0 junk gone).
- **Widget + home discoverability:** `openVoiceBookingWidget()` now
  auto-starts listening (one tap to speaking); home help card gained a
  "Book by Voice (Bolkar Book Karein)" button (lang keys en+hi; note the
  live loader reads root `/lang/*.php`, not `app/views/languages/`).
- **Stale voice-session watchdog:** migration expired the 24 leaked
  sessions to `failed` (rerun idempotent) and runner DAILY task 59 applies
  the same >7d/no-end rule nightly.

## Verification (all live, same day)

- Multi-turn HTTP probe to `/api/v2/mobile/voice-chat`:
  intent → property → name → phone → date → confirm summary → "haan" →
  booked. DB read-back: `site_visits` row with `colony_id=2` resolved,
  lead_id null (probe phone unused, no junk activity), session
  `completed`/`interested`. Probe rows deleted after read-back.
- Home page probe: button + label render, widget function present.
- Watchdog migration: 24 expired, rerun SKIP.
- Lint clean on all touched files; isolated PHPStan [OK] on pipeline,
  ActionHandlers, AutoDialerController; master 12/12.

## Deliberately not done here

- **Twilio IVR gather → CRM call-task creation** (digit 1/2 currently only
  notes + notifies the assignee). Next slice: insert a `crm_tasks` 'call'
  row on interested/callback outcomes (columns verified; dedupe on
  Twilio retries required).

## Gather → CRM task slice (2026-12-16, same day)

- **Implemented** in `TwilioVoiceWebhookController::gather()` handoff:
  when outcome is `interested`/`callback`, a follow-up date exists and the
  lead has an assignee, a `crm_tasks` 'call' row is inserted (title
  "AI call follow-up: <outcome>", priority high/medium, due = follow-up
  date) alongside the existing activity note + owner notification.
  Dedupe: an existing open 'call' task with an "AI call" title for the
  lead blocks duplicates (Twilio retries webhooks). No assignee → no
  task (note+notification path unchanged; notification to user 0 was
  already skipped the same way).
- **Verification honesty:** live HTTP gather probes (3 variants: test-mode
  env, .env-token HMAC, service-config-token HMAC) all returned 403 —
  the server reconstructs the callback URL differently from what a
  localhost probe signs (proxy/host handling in `buildCallbackUrl()`),
  so signature verification could not be satisfied from this box.
  Rather than brute-forcing signatures, the exact insert+dedupe logic
  was proven at service level with the identical SQL/params: first call
  inserted task id 37 (high, due +1d), second call dedupe-skipped,
  probe row deleted. A real Twilio-signed gather from production remains
  the end-to-end confirmation; the logic path itself is proven.

## Retry time-window (2026-12-16, same day)

- **Busy/no-answer were terminal.** The status callback mapped them to
  `failed`, so attempt 1 of 3 ended the schedule forever — `max_attempts`
  was decorative. Now busy/no-answer return the schedule to `pending`
  with a slot ~6h ahead (next day 10:00 past the 20:00 business cap),
  gated by `attempt_count < max_attempts` in both the status path and
  the cron watchdog (timeout path mirrors it). True `failed` and
  exhausted rows stay terminal.
- **Cron due-check learned the window:** rows carrying `retry_scheduled`
  in result_notes are due only once their pushed slot arrives, so no
  immediate redial loop. Probe chain: schedule #17 busy → pending
  2026-12-17 10:00 (affected=1); due-check excluded it (due_now=0);
  attempts=3 → retry SQL touched 0 rows; probe rows deleted.
- **Live outbound dialing** remains owner-gated (`--execute`); no call was
  placed by any probe in this round.
- App-side: Flutter still sends no `device_info` (server seam + UA
  fallback landed 2026-12-15); voice-chat from the app uses the same
  endpoint and will benefit automatically.

## Cancel-exit session close (2026-12-16, same day)

- ConversationEngine cancel ("cancel" / "ruk jao" mid-flow) cancelled the
  slot-flow conversation but the voice session row stayed `in_progress`
  until the 7-day watchdog — the same leak class the watchdog exists for,
  just slower.
- `processTurn()` now detects the cancel exit (cancel-intent input +
  cancel-worded reply) and closes the session: status `completed`,
  outcome `cancelled`, ended_at set. `customer_response` must stay inside
  its enum (`no_answer`), varchar `outcome` carries `cancelled`.
  Controller response also exposes `booked`/`cancelled` booleans.
- Live probe proof needs three attempts documented honestly: (1) cancel
  detection on `action === null` never fired (engine keeps the action
  name on cancel); (2) input+reply detection fired but the UPDATE died
  on 1265 truncation (`customer_response='cancelled'` is not in the
  enum) — caught+logged, session stayed open; (3) with `no_answer` the
  session closed correctly (`completed`/`cancelled`/ended set).
  Probe sessions 51-55 deleted after read-back.

## Callback loop closure + transfer task (2026-12-16, same day)

- **Digit 2 (callback) now actually books the AI callback.** The TwiML
  always promised "We will reschedule and call you back", but gather()
  never inserted a new schedule — the AI simply never called back. The
  handoff now calls `VoiceService::scheduleCall()` (same script, +2 days
  10:00, high priority) whose pending/processing guard dedupes Twilio
  retries, and logs an `ai_call_callback_scheduled` lead activity. The
  nightly autodialer cron will place it like any other schedule
  (dry-run by default; `--execute` stays owner-gated).
- **Digit 3 (transfer) books an urgent agent task** when the live
  transfer cannot complete (or even when it can — the task is the
  safety net if the dial drops): crm_tasks 'call', urgent, due today,
  same %AI call% dedupe as the follow-up tasks.
- **Verification:** scheduleCall proven at service level with the exact
  call the controller now makes — first call inserted schedule #16
  (pending, 2026-12-18 10:00, follow_up, high) + CALL_SCHEDULED activity;
  second call dedupe-refused with the same schedule_id; probe rows
  deleted. HTTP gather still cannot complete end-to-end from localhost
  (see signature note above); the booking logic itself is proven.
