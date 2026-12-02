# Product Requirements (concise)

Detailed source: `SRS_PART01_COMPANY_ANALYSIS.md`, `SRS_PART02_REQUIREMENTS.md`, `PROJECT_ROADMAP.md`. This file is the short product view, not a replacement.

## Product
APS Dream Home is a multi-tenant real-estate operating platform covering the full plot lifecycle: lead → site visit → booking → payment/EMI → legal documentation → possession → maintenance, plus an associate/agent MLM layer, internal HR/payroll, accounting and AI assistance.

## Users
| Role | Main need |
|---|---|
| Customer | Browse plots/colony progress, book, pay, view documents and passbook |
| Associate / Agent | Lead pipeline, site visits, bookings, commission |
| Employee / HR / Manager | Attendance, payroll, tasks, grievances |
| Admin / CEO | Inventory, approvals, finance, legal, analytics, AI desk |
| Telecaller | Lead calling and follow-up |

## Core requirements
1. **Inventory & colonies** — plots, colonies, availability, pricing, media, RERA status (numbers stay NULL until legal desk supplies NOCs).
2. **Lead & CRM** — capture, scoring, assignment, churn risk, smart-fit recommendations (advisory, never auto-assign without owner decision).
3. **Booking & finance** — bookings, EMI schedules, wallet, commission, payouts, invoices, reconciliation.
4. **Legal** — agreements, eSign, verification, document versions and acceptances.
5. **Communication** — SMS, WhatsApp, email, AI voice calling (dry-run by default; `--execute` owner-gated).
6. **AI** — chatbot/RAG, morning brief, demand forecast, employee desk, agentic CRM. All AI output labelled advisory; assumptions disclosed in the UI.
7. **Admin** — role-gated portals, menus, audit logs, cron health, schema/zero-drift gates.

## Non-negotiable constraints
- Tenant isolation on every query; prepared statements; CSRF on every POST; escaped output.
- No fabricated public data; no guessed legal facts; RERA points to legal desk / up-rera.in.
- Money, SMS, calls and DB writes only on explicit owner order.

## Current phase
Feature-complete; polishing and verification. Open items are owner decisions (Play Console review, RERA numbers, EMI backfill, live dialing credentials, production deploy, Task Scheduler confirmation) — see `AGENTS.md` header.
