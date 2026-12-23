# EMI offer, RAG feedback loop & security hardening - 2026-12-21..23

Continuation of `emi_statement_ledger_2026-12-21.md`. Every change was gated
(`php -l` -> PHPStan -> master suite) and committed on `main`.

## EMI / registry

- **36-month interest-free offer on plot EMI** (owner-approved):
  `InterestFreeEmiScheduleService` (principal-only window with per-row
  `waived_interest`, then re-amortized remainder), `booking_payment_schedules.waived_interest`
  column, config switch `emi_policy.plot_emi_interest_free` (now ON for tenant 1),
  wired into the admin EMI desk and the digital-booking lifecycle.
  Phase 2: `InterestFreeRevocationService` ends the offer after 3 consecutive misses
  or at registration, refuses to rebuild when a partial payment / pending receipt
  exists, runs as a nightly dry-run task. 22-assertion unit test in master.
- **Registration is payment-gated**: `registration_exceptions` table +
  `RegistrationExceptionService`; admin/C-suite/director approvals are recorded
  (requester, approver, role, reason, use) and the two registration completion
  paths require eligibility or an approved exception. The registry-check page has
  the request/approve/reject UI and history.
- Fixed `RegistryNocService` reading a non-existent `plot_bookings.total_paid`
  (the NOC payment gate could never pass).

## Security / exposure

- Non-public trees are no longer web-servable (`.htaccess` deny in 28 tracked
  directories + root FilesMatch for yml/agent files). The Android release
  keystore (`key.jks`/`key.properties`) and `scripts/*.php` were downloadable /
  executable over HTTP.
- Documents under `storage/uploads` and `uploads/documents|ocr` are served only
  through the authenticated download route (path resolution fixed).
- Leegality webhook requires a shared secret (`leegality.webhook_secret`);
  fails closed when unset.
- Razorpay EMI callback: refuses unconfigured gateway, requires a local order
  bound to the customer+installment, rejects duplicates/replays, credits the
  order amount under a row lock.

## RAG

- Free-first provider chain with **Ollama** (local `nomic-embed-text-v2-moe`,
  768-dim) plus a **vector-dimension guard**; `pinProvider()` for full re-embeds;
  `scripts/rag_switch_provider.php` for a deliberate dimension switch.
  - **Decision 2026-12-23 (owner): keep Gemini as the active provider.** It is a
    cloud service and works on any host; Ollama only exists on machines where it
    is installed, so it is not the production default. The switch stays one
    command away in both directions.
- **Human-reviewed learning loop**: AI answers can be promoted
  (`ai_feedback`), approved (embedded into `ai_knowledge_chunks`) or rejected
  from `/admin/rag`. The index never learns from the model without review.
- Fixed a 1267 collation error and a ~20s `indexDimension()` scan
  (now samples the newest 50 vectors).

## Policy decisions recorded

- **Cancellation slab (2026-12-23, owner): stays 25 / 20 / 15 / 10 / 5 %**
  (<=1y / 1-2y / 2-3y / 3-5y / >5y). The 5th year remains 10%; 5% starts
  after five complete years. Tiers live in
  `service_configs[cancellation_policy].slab_tiers` (dashboard-editable).
- **RAG embedding provider (2026-12-23, owner): Gemini stays active**; Ollama
  remains the local free option, and any OpenAI-compatible provider can be
  added later from `/admin/service-configs` (group `rag_embeddings`).

## Associate portal & MLM

- Team, commissions (incl. clawback banner), genealogy stats, EMI tracker and
  payment history now feed the views they render; my-customers cards have real
  aggregates; one role allowlist across the associate desks; dashboard EMI
  counters use `associate_id`.
- Receipt access no longer exposes unassigned bookings; customer detail page
  works (it queried a non-existent `users.associate_id`).
- Removed 42 phantom `mlm_network_tree` nodes and cleared dangling refs
  (backed up, verified: no real user was a descendant).

## Misc

- `/admin/menu-permissions` 124 MB -> ~2.4 MB (one role at a time) and its
  saves now send the CSRF token (they silently failed before).
- EMI desk Pay button was dead (Bootstrap modal built before the bundle loaded).
- Employee helpdesk routes registered (detail/create existed but 404'd).
- Wallet -> EMI payments credit the canonical ledger (not the retired duplicate).
- Collision-proof receipt numbers; property-inquiry API no longer blocks on FCM
  (16.5s -> 0.14s); AI hub card shows real agent run counts.
- PHPUnit layer archived (no active workflow ran it; CI runners kept).
