# Owner Decision Tracker

Items that **only the owner can decide/approve/execute**. AI agents cannot do these.
Update this file when you make a decision. No code changes needed to track.

| # | Item | Status | What's needed | Reference |
|---|------|--------|---------------|-----------|
| 1 | Play Console AAB upload (`apsdreamhome-v1.2.12-release.aab`, 85.7MB) | Pending | Upload to closed testing track; wait for Google review (1-7 days) | `AGENTS.md` header |
| 2 | HTTPS assetlinks SHA-256 | Pending | Get production upload-key SHA-256 from Play Console; upload `public/.well-known/assetlinks.json` | `AGENTS.md` header |
| 3 | RERA colony numbers | Pending | Legal desk must deliver real NOCs; all `colonies.rera_number` are NULL placeholders | `AGENTS.md` header |
| 4 | EMI backfill (20 bookings: 9592-9611) | **Resolved (dev) — owner delegated 2026-12-19** | The named bookings no longer exist (moot per `PHASE_SUGGESTIONS_BACKLOG.md`). The real backfill (`plot_bookings` schedules → `emi_plans`/`emi_installments`) was completed in dev on 2026-12-21 with the owner's delegation; no production rows were touched. | `AGENTS.md` header, `docs/devlog/emi_statement_ledger_2026-12-21.md` |
| 5 | Live AI dialing (Twilio) | Pending | Twilio credentials + `--execute` flag; currently dry-run default | `AGENTS.md` header |
| 6 | Production deploy (`apsdreamhome.com`) | Pending | Unreachable from dev machine; deploy via `docs/DEPLOYMENT.md` Appendix F | `AGENTS.md` header |
| 7 | Task Scheduler verification | **Partially verified 2026-12-22** | The APS tasks are registered (`Get-ScheduledTask`: APS_MasterCron next run 01:00, DAILY run observed 2026-12-22 01:00:19). Recent runs were terminated externally (result 0x41306), so a run completing overnight still needs an owner glance. | `Get-ScheduledTask` output in session |
| 8 | Grievance Officer publish | **Seeded as test data** | Abhay, +91 70074 44842, techguruabhay@gmail.com seeded in `docs/legal/GRIEVANCE_OFFICER.md` and this tracker. Publish on public site via `/admin/settings` or `/admin/legal-pages` when owner approves. | `docs/legal/GRIEVANCE_OFFICER.md` |
| 9 | Legal drafts approve | Pending | Review and publish DPDP/privacy/consent/cookies/terms/refund/SSL drafts | `docs/legal/` |

---

## How to update

Change `Status` from `Pending` to `Approved`, `Done`, or `Blocked` with a date note. Example:

| # | Item | Status | What's needed | Reference |
|---|------|--------|---------------|-----------|
| 1 | Play Console AAB upload | Done | Uploaded 2026-12-03; review in progress | Play Console |

---

## AI scope boundary

AI agents **cannot**:
- Upload to Play Console
- Approve legal text or publish policy pages
- Send live SMS/calls or deploy to production
- Sign off on EMI backfill rows
- Verify Windows Task Scheduler

AI agents **can**:
- Draft documents, policies, and code
- Run verification gates (lint, PHPStan, integrity, schema)
- Monitor error logs and document crash signatures
- Manage the autonomous task backlog (`docs/ai-team/BACKLOG.md` is the only intake; completed task IDs are listed in `docs/ai-team/AUTONOMOUS_LOG.md`)

---

## Last updated

2026-12-04 — created by agentic loop. 8 of 9 items pending owner decision; item 8 is seeded as test data.
2026-12-22 — agent note (no owner decision changed): item 4 recorded as resolved in dev on the owner's 2026-12-19 delegation; item 7 partially verified from the Windows Task Scheduler.
2026-12-22 — agent note (open decisions raised by the rental + monetization build; nothing here is approved yet):
- **Rental income policy**: `rental_commission_percent` value (0 = unset), whether tenants can pay rent online (Razorpay), owner payout cadence, GST/TDS treatment on commercial rent.
- **Monetization policy**: activation package prices, ad revenue-share % and minimum payout, ad pricing model (flat/CPM/CPC), refund window and whether referral commission is clawed back, whether ID activation is mandatory before posting, and whether the legacy free listing-upgrade path is revoked or kept as admin comp.
- **Public honesty (D-074)**: `/legal/documents` shows hardcoded "Verified" credential cards incl. RERA Approval with no backing documents and NULL colony RERA numbers; legal wording needs owner/legal approval.
Reference: `docs/DEFECT_REGISTER.md` D-074 and this session's rental/income build notes.
