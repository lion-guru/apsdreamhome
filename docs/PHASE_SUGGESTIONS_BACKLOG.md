# Phase Suggestions Backlog — Noted & Triaged

> Owner ke successive plan messages se consolidated. Har item ka status
> code-verified hai (date: 2026-12-07). "Already built" = duplicate mat banao.
> "Missing" items owner order/spec ke baad hi bante hain.

## ✅ Already Built (do not rebuild)

| Feature | Kahan hai |
|---|---|
| C-Suite dashboards | CEODashboardController `/admin/ceo-dashboard`, CFODashboardController, CTO/COO/CM/HR inline in RoleBasedDashboardController; test_login modes 8–13 (dev-only) |
| Telecaller portal | `/telecaller/dashboard` (TelecallerPortalController: queue, claim/release, outcome logging) |
| DataScopeTrait pilots | 13 pages live (employee, telecalling, agent, associate, bookings dual-ID, manual desk) |
| Menu permission matrix UI | `/admin/menu-permissions` (role + user, can_view/create/edit/delete) |
| Customer self-service | `/user/emi-tracker`, `/user/documents` + downloads, `/user/site-visits` + book, `/user/tickets`, `/user/support` |
| Lead journey lifecycle | CustomerLeadExtrasController `/admin/customer-lead/journeys` |
| WhatsApp campaigns | CampaignController, WhatsAppManagerService, `whatsapp_campaigns` |
| SLA dashboard | SLAController `/admin/crm/sla`; stale-lead auto-reassign script `scripts/reassign_stale_leads.php` (dry-run default) + daily fairness cap in SmartLeadAssignmentService |
| RAG knowledge base | RAGAdminController `/admin/rag` (upload capability: verify before building) |
| Geo check-in | GeoCheckinService, work zones, site-visit GPS check-in |
| NPS/feedback | NpsController, testimonials |
| Email drip campaigns | `drip_campaigns` + VoiceService |
| Audit logs | Phase-36 AuditLogController + AuditLogService (`audit_logs`, 3918+ rows) + CSV export; unified activity viewer history at AdminWorkflowController `/admin/audit` |
| Cron watchdog | `/admin/cron-health` (master_cron.log parser + stale detection + latest-failure banner) |
| Production readiness | `scripts/validate_production_readiness.php` |
| Commission preview | Associate commissions page projection banner |
| Department handoff trail | DepartmentHandoffService + `department_handoffs` table + lead-detail panel (dry-run notifications) |
| AI approval gate | AIEmployeeService payload approval (desk-enqueued tasks need admin approve) |

## 🔴 Truly Missing — Backlog (owner order/spec needed)

| # | Feature | Notes / Blockers |
|---|---|---|
| 1 | Document e-sign customer flow | ⚠️ PARTIAL v1 (honest scope): locker documents now carry an explicit **acknowledgement record** (`document_acknowledgements`: timestamp/IP/user-agent, first-ack wins, idempotent) labelled everywhere as a viewing acknowledgement — **not** a legal e-signature. A real e-sign flow still needs a sign-provider/legal-validity decision (owner). Live probe PASS 2026-12-07. |
| 2 | Commission dispute workflow | ✅ DONE v1: associate raises (`/associate/commission-disputes`), admin reviews (`/admin/commission/disputes`, status + comment timeline in new `commission_dispute_timeline` — `dispute_timeline` is FK-bound to legal_disputes). Ledger adjustment NOT auto-posted (existing commission flows). |
| 3 | Customer document upload (locker) | ✅ DONE v1: `/user/document-locker` — customer uploads into existing `user_documents` (type whitelist pan/aadhaar/passport/income/bank/property/other, finfo MIME JPG/PNG/WebP/PDF ≤5MB, random names under storage/app/customer_documents, CSRF, tenant-scoped, status pending for desk verification); own list/download (owner-checked)/delete. Live probe PASS 2026-12-07 (fake-MIME reject, real upload, download, 404 bogus, delete row+file). |
| 4 | Customer OCR submission | ⚠️ ENGINE ADAPTER LANDED + REAL EXTRACTION PROVEN (2026-12-07): OcrService runs real tesseract when a binary is found (OCR_TESSERACT_BIN or PATH) and fails HONESTLY when none exists - the fabricated sample-PII `simulateOcr()` was removed. Tesseract 5.4 installed on this machine via winget; E2E probe with a generated PAN-style image extracted real text + structured fields (name/pan/dob/father_name), cleaned up. OCR desk shows live engine status. Remaining: set OCR_TESSERACT_BIN (or PATH) for the Apache/prod server + restart. DONE since: PDF branch via pdftoppm when present (poppler-utils in setup-server.sh) and locker-to-OCR wiring (customer uploads auto-register into ocr_documents and auto-process when an engine exists; path resolver handles storage/app layout). E2E proven on this machine (Apache + tesseract, real extracted PAN fields). Remaining: (1) install tesseract on the server (owner infra) — PDF rendering (pdftoppm) also needed for PDFs, images work as-is; (2) locker→OCR path-convention DONE (locker upload ocr_documents me mirror hota hai, OcrService path resolver storage/app paths handle karta hai — code re-verified 2026-12-09). Also fixed processDocument always-HY093 tenant-1 bind bug found by probe. |
| 5 | Secure document share links | ✅ DONE v1: locker documents carry expiring share links (`document_share_links`: 256-bit token shown once, SHA-256 hash stored, 1/7/30-day expiry, revoke, uniform 404). Live probe PASS 2026-12-07. |
| 6 | Document categorization/tags | ✅ DONE v1: `tags` column on user_documents (migration applied); locker rows carry inline tag editor (own docs only, CSRF, ≤255 chars) + `?tag=` filter. Live probe PASS 2026-12-07 (upload → set tags → filter hit/miss → cleanup). |
| 7 | Cross-department SLA escalation chain | ✅ DONE v1 (config + dry-run): admin-defined tiers in new `crm_sla_escalations` (min overdue hours → role) managed at `/admin/crm/sla/escalations`, breached SLAs bucketed live on that page; `scripts/check_sla_escalations.php` is a read-only dry-run reporter, wired into the master runner as DAILY task 50. Auto-actions (assign/notify) intentionally NOT included — they need the owner's ratification of what escalation does beyond reporting. Live probe PASS 2026-12-07. |
| 8 | CTO/COO/CHRO richer dashboards | ⚠️ AUDITED 2026-12-07: CEO → dedicated dashboard, CFO → canonical CFODashboardController, CTO/COO render inline dashboards (`dashboard/cto_dashboard`, `coo_dashboard`), CHRO/CMO routed. Richer KPI sets still need per-role spec from the role owners — no factual KPI invented here. |
| 9 | Visual workflow builder UI | ⚠️ BLOCKED on dual-system breakage (found 2026-12-07): `workflow_steps` FK references **`workflows`** (JSON-definition table, 1 row + 21,918 legacy steps at workflow_id=1/NULL), while WorkflowEngineService manages **`workflow_definitions`** (3 rows) — so `addWorkflowStep()` FK-fails (1452) for every real definition and the admin controller used to flash false success. Interim v1 landed: truthful error flash on failed add, step-order reorder service method (`reorderStep`, CAS swap, tenant-scoped) + add-step form + up/down controls on the steps page. Proper fix needs an owner/architect decision: unify on workflow_definitions (remap/repoint 21,918 legacy steps) or retire the definitions flow in favour of workflows JSON. Drag-drop designer remains a large build after that decision. | UPDATE 2026-12-08: owner chose definitions — DONE: steps carry definition_id FK to workflow_definitions (migration applied, legacy workflow_id kept plain, FK dropped); service add/get/current/next/pending-join all key off definition_id; constructor re-seed growth bug fixed (seeds only when a definition has no steps — that was the source of the 16,791 legacy duplicates) + dedupe guard in migration. Legacy workflow_id rows untouched (owner may archive after review). Follow-up same day: branch support (parent_step_id self-FK, tree canvas in designer with branch nesting; execution engine still walks linear step_order — parallel execution semantics remain a future decision) + drag-to-reorder + step delete + flow preview. |
| 10 | Scheduled workflow triggers | ✅ DONE v1 (automation runner, not definition triggers): `scripts/cron_workflow_automations.php` dry-run-by-default fires emi.due_soon (per-entity contexts from emi_payments due window) + customer.birthday (today's DOBs) for active `workflow_automations` rows; `AgentOrchestrator::triggerWorkflow()` now stamps `last_run_at`/`run_count` (were dead columns) and honestly reports `conditions_evaluated=false`; CronController trigger name fixed (`customer.birthday`); admin agent-tasks view now renders real automation columns. Wired into the master nightly runner as DAILY task 49 (`dry-unless-live`; runner `--live` now forwards `--live` to such scripts). Task Scheduler firing remains the owner's (same as DAILY 15-17; double-fire warning vs HTTP cron documented in script). Instance-schedule triggers on workflow_definitions remain spec-gated and entangled with backlog #9's dual-system FK issue. |
| 11 | True vision AI for property images | No vision model wired (filename inference only). Provider/creds owner-gated. |
| 12 | RAG ingestion UI (verify) + version control | ✅ DONE v1: upload UI (above) + version control — `ai_knowledge_versions` snapshot table (migration applied); same-title re-upload snapshots previous content (`pre_replace`) then replaces in place; manual snapshot button; summary diff (field equality + char/word/chunk counts + line added/removed counts, explicitly not word diff); rollback snapshots current first (`pre_rollback`) then re-chunks via existing pipeline. Live probe PASS 2026-12-07 (upload→replace→diff→rollback→baseline counts exact). |
| 13 | AI employee task configuration UI | ✅ DONE v1 (2026-12-07): per-employee enabled task types live in the existing `ai_employees.scope` JSON (`enabled_task_types`, zero schema change; absent/empty = unrestricted legacy allow-all, empty list never stored). Enforced at both chokepoints — `AIEmployeeService::enqueue()` refuses disabled types (returns 0) and `runNext()` skips them (rows stay pending). Desk (`/admin/ai-employee`) shows a Task types column + Configure form per employee (qualify_lead / followup_draft / notify_stale / handoff / *_report wildcard; CSRF on all desk POSTs now). Producers de-hardcoded: `cron_ai_employee.php`, `cron_office_autopilot.php` and associate SiteVisit completion resolve staff by role + accepted type (`findActiveForTaskType` with preferred role) instead of display names (Aira/Vivaan/Sahil/Zoya). Probe PASS (22/22 service + live desk/CSRF smoke, cleaned). |
| 14 | Voice STT→LLM→TTS pipeline | Provider credentials stored but unproven; live dialing owner-gated. |
| 15 | AI dynamic pricing | ✅ DONE v1 as READ-ONLY preview: `/admin/pricing-preview` derives an illustrative band from DemandForecastService signals (runway + price-history trend, transparent rule shown in-page) with current average listed ₹/sqft arithmetic. **No apply action exists by design** — prices never auto-change; policy + manual edits only. Live probe PASS 2026-12-07. |
| 16 | AI nurture/drip campaign optimizer | ✅ DONE v1 (2026-12-07, read-only): `/admin/campaign-optimizer` — cross-campaign leaderboard, best subject lines, send-hour/weekday open buckets, drip step drop-off, and minimum-sample-guarded (≥30 sends) variant-winner *suggestions* (selection stays manual, nothing auto-promoted/sent). Reuses existing timestamp columns; honest empty states until campaigns actually send (recipients/drip logs currently 0 rows). Send-gating policy remains an owner decision. |
| 17 | Scheduled code review | ✅ DONE v1 (report-only): `scripts/nightly_code_review.php` writes `storage/logs/code_review/code_review_<date>.md` (lint changed files + PHPStan summary full/quick + error-log crash signatures). Verified run 2026-12-07 (quick). Wired into master runner as DAILY task 54 (2026-12-07); Task Scheduler firing remains owner's. |
| 18 | Scheduled executive briefings | ✅ DONE v1 dry-run: `scripts/generate_executive_brief.php` writes live-count digest to `storage/logs/executive_brief_<date>.md` (leads, disbursement pipeline, grievances, RERA-recorded colonies, available plots). Email send remains owner-gated (SMTP + config); verified run 2026-12-07. Wired into master runner as DAILY task 51 (report-file only). (Scheduled ERP digest email already existed separately.) |
| 19 | RERA auto-verification | Entry-ready (2026-12-08): create/edit colony forms now carry a RERA number field (real numbers only, blank = NULL; placeholders suppressed in public views). Reality check: 8/9 colonies hold the text placeholder PENDING-VERIFICATION, 1 NULL — real numbers still require legal-desk NOCs (owner-only). Auto-verification against the state portal remains a legal/portal-integration decision. Dec-9 browser audit: Suryoday detail par honest RERA pointer line sahi hai ("RERA verification is available on request (legal desk / up-rera.in)"), lekin Lakeview detail par RERA line bilkul gayab hai (inconsistency — colony_detail.php parallel-lane me hai, unke saath align hoga); Lakeview ki apni photo asset missing hai (homepage par galat Suryoday photo ki jagah honest placeholder lagaya, working-tree me); colony plots "View on Map" dead # link fix (40101f1b6). |
| 20 | Analytics v2 widget-grid | ✅ DONE v1 (2026-12-07, owner chose role-wise mix): `/admin/analytics-v2` — Overview always; Sales widgets (leads today/7d/open, due followups, today's visits, churn high-risk) and Finance widgets (collections today, disbursement queue, EMI overdue, refunds pending) filtered by session role (leadership sees both). Live counts only, labelled operational snapshots. Sidebar entry via menu migration. |
| 21 | Customer complaint categorization/SLA | ✅ DONE v1: `sla_deadline`/`sla_breached` columns (migration applied); deadline set at creation by priority (urgent 12h / high 24h / medium 72h / low 120h — defaults mirroring helpdesk precedent, **pending owner ratification**) in SupportTicketService + customer web + admin creation paths; customer & admin lists show "Response by" + derived Overdue badge. Mobile/AI creation paths leave deadline null (shown as —) until wired. Live probe PASS 2026-12-07 (deadline math, overdue derivation, resolved exemption, HTTP render). Also fixed a latent bug: service ticket_number exceeded varchar(20) and every service-created ticket failed strict-mode inserts. |
| 22 | Marketing ROI dashboard | ✅ DONE v1 (2026-12-08): spend register (`marketing_spend_entries`, migration exists+applied) with desk at `/admin/marketing-roi` — monthly spend vs leads-created-that-month cost-per-lead (labelled period correlation, not causal attribution) + spend-by-source breakdown. Campaign open/click performance stays on the Campaign Optimizer. Finance team records actual spends to make it useful. |
| 23 | Email campaign A/B testing | ✅ DONE v1 (tracking built first, then A/B): drip open/click capture added (`opened_at`/`clicked_at` on drip_email_log, pixel + click-redirect endpoints with same-site allowlist), opt-in per campaign (`is_ab_test`): deterministic enrollment-hash A/B assignment, per-step variant_subject send, tracking injected only for AB sends, per-variant sent/opened/clicked stats on the campaign page with manual winner selection (no auto-promotion). Non-AB campaigns are byte-identical to before. VoiceService's duplicate drip processor is unreachable dead code (no callers) and was left untouched. Live probe PASS 2026-12-07 (variant split, pixel, click allowlist, stats, cleanup). |

## Round 2 suggestions (noted 2026-12-07, deduped + table claims verified)

Table-existence claims verified via information_schema 2026-12-07.
**Do NOT exist** (plan text galat tha): `consent_logs`, `fraction_shares`,
`tokens`, `leases`, `rental_payments`, `market_data`, `media_gallery`,
`nominee_sheet`, `developers`, `developer_packages`.
Sabse zyada tables asal me hain: insurance_*, iot_*, gst_*, workflow_*,
legal_*, construction_*, land_*, maintenance_dues, possession_records,
defect_reports, crm_sla_*, dispute_timeline, approvals, user_documents,
fraud_alerts, tax_slabs/tds_register/employee_form16, loan_*, referrals/
referral_tiers/loyalty_points, colony_landmark_distances, nearby_places,
customer_behavior_analysis, nps_responses, helpdesk_tickets, drip_*,
booking_refunds, property_tax_assessments, stamp_duty_*, price_history,
property_valuation_reports, vendor_materials, contractor_bills.

| # | Feature | Status / Blocker |
|---|---|---|
| R2-1 | DPDP Act 2023 compliance suite (consent, deletion/access requests, privacy notice) | ✅ DONE v1: `consent_logs` migration executed; `/user/privacy` (consent grant/withdraw + history, JSON data export, deletion request → pending manual review, no auto-delete); admin `/admin/dpdp/requests` read-only. Legal review of retention/erasure policy still recommended. |
| R2-2 | Rent-to-Own (rent credit → down payment) | ✅ DONE v1 simulator: `/user/rent-to-own` — pure arithmetic over user assumptions (price, rent, credit share, savings, appreciation) with heavy labelling that no agreement exists or is offered. Any real rent-to-own contract still needs legal drafting/review (ownership during term, repairs, default) before it could be offered. Live probe PASS 2026-12-07. |
| R2-3 | Property insurance marketplace + policies | ✅ DONE v1 `/user/insurance` catalogue (5 live plans) + my-policies list, read-only. Purchase transaction needs provider/payment integration spec. |
| R2-4 | Construction delay penalty auto-calculator | ✅ DONE v1 `/admin/delay-penalty` (overdue days from projects.possession_date; ₹ estimate only when admin enters the agreement per-day rate — no invented rates). |
| R2-5 | Booking cancellation + auto-refund processor | ✅ DONE v1 request flow + ✅ DONE processing desk (2026-12-07): `/admin/sales/refunds` records outcome with CAS pending→processed/rejected (charge validated ≤ paid, final refund recomputed server-side, mode/txn-ref/date recorded, tenant-scoped). RECORDING ONLY — accounts team pays via bank, system moves no money. `rejected` added to status ENUM via migration. |
| R2-6 | GST ITC tracker + 2A/2B reconciliation | ✅ DONE v1 `/admin/gst-itc` (invoice register + validated-ITC summary + monthly position + GSTR status fields; entry form computes totals server-side). 2A/2B auto-reconciliation pending (needs vendor invoice data + portal files). |
| R2-7 | Property lawyer marketplace | ✅ DONE v1 catalogue + ✅ DONE enquiry desk (2026-12-07): customer submits against a catalogue service (`legal_enquiries`), admin tracks pending→in_review→responded→closed at `/admin/legal-enquiries`. Enquiry tracking only — no legal advice generated by the system. Lawyer onboarding/external marketplace still needs partner spec. |
| R2-8 | Moving & packing service booking | ✅ DONE v1 directory + ✅ DONE enquiry desk (2026-12-07): customer `/user/moving` request → admin `/admin/moving-requests` assigns a vendor from the register with CAS status trail. Quotes/payments stay manual desk conversations. (No mover-type vendors seeded yet — assignable list is the live vendors register.) |
| R2-9 | Smart home / IoT packages | ✅ DONE v1 `/user/smart-home` (iot_device_catalog by category + devices installed on my plots). Install booking/package pricing pending. |
| R2-10 | Colony visitor management (QR entry, blacklist) | ✅ DONE v1 register + ✅ DONE blacklist (2026-12-07): `is_blacklisted` flag toggled from the register (badge + warning flash when a blacklisted phone is entered again). QR scanning still pending hardware/process decision. |
| R2-11 | Title/EC due-diligence tracker (auto-fetch + expiry alerts) | ✅ DONE v1 `/admin/legal/ec-tracker` (colony RERA-number flags — all 8 currently PENDING-VERIFICATION, legal-doc counts, deadlines list). Govt-portal auto-fetch unverified — manual/list workflow only for now. |
| R2-12 | EMI default prediction | ✅ DONE v1 heuristic read-only dashboard `/admin/finance/emi-risk` (overdue/unpaid-share score, segments). Auto SMS/call abhi nahi — dry-run policy baad me. |
| R2-13 | Plot resale secondary marketplace | ✅ DONE v1: customer submits from own booking (`/user/resell`, pending → admin approve/reject at `/admin/resell`). Commission split on completed resale pending. |
| R2-14 | NRI desk enhancement (timezone, currency, PoA, FEMA, video KYC) | ✅ DONE v1 verified 2026-12-07 (HTTP 200 probe + code audit): `/user/nri-desk` with timezone clocks (Intl), entered-rate currency converter (no live/hardcoded FX), PoA/FEMA checklist with not-legal-advice disclaimers, FIRC/FEMA-declaration capture, admin verify queue (`/admin/sales/nri-desk`). Remaining: legal review of checklist wording; video KYC still needs a provider decision. |
| R2-15 | Construction progress photo/geo milestone tracking | ✅ DONE v1 + ✅ DONE geo-tag (2026-12-07): admin capture page has a "Use my location" browser-geolocation button filling optional latitude/longitude (range-validated server-side, NULL when absent/invalid); coordinates render on the record list. Customer photo stream remains owner-checked. |
| R2-16 | Customer health score (composite) | ✅ DONE v1 `/admin/customers/health` (paid share 50 + overdue behaviour 30 + tickets 20; Green/Yellow/Red). Support-tickets data currently sparse — component defaults full marks, disclosed in UI. |
| R2-17 | Channel partner / external referral portal | ✅ DONE v1 (completed 2026-12-07): admin register/approve desk at `/admin/cp-partners` (partners start pending; approval activates login) + partner self-registration + phone/referral-code login at `/channel-partner/*` (dashboard with lead/commission stats, lead submission storing name/phone/interest/budget into `referrals`). Parallel session's controllers/migration finished and wired (routes+views+layout). Separate pre-existing `/admin/channel-partners` referrer leaderboard unchanged. Live probe PASS (register→pending→blocked login→approve→login→lead stored→cleanup). |
| R2-18 | Fraud detection alerts | ✅ DONE v1 rule queues `/admin/security/fraud-alerts` (duplicate phones masked, repeat cancellations, ≥₹5L cash). Read-only review prompts. |
| R2-19 | Tax automation (capital gains, TDS, Form 16) | ✅ DONE v1 `/user/tax-calculator` (income slabs from tax_slabs FY2025-26 progressive; capital-gains with user-entered rate labelled estimate). TDS/Form16 generation pending CA review. |
| R2-20 | Construction-linked disbursement (milestone payments) | ✅ DONE v1 code-landed: `docs/DISBURSEMENT_DESIGN.md` + `DisbursementService` (maker submit from approved RA bill + photo milestone, server retention/TDS recompute, contract-ceiling guard, band snapshot A/B/C with geo-force C, maker≠verifier≠checker≠releaser segregation, CAS transitions, UTR release mirroring bill to paid) + `/admin/disbursement/queue` desk + read-only register Phase A; migration `scripts/migrate_disbursement.php` applied locally (3 tables). Full-cycle probe PASS 2026-12-07 (12/12: submit→verify→approve→UTR release, segregation blocks, bill mirrored paid, cleanup to zero) + queue/register HTTP 200 probes PASS after DB repair. Owner decisions D1–D10 (thresholds/roles) still to ratify before live-money use — bands default ₹1L/₹5L in service config. |
| R2-21 | Post-possession society management | ✅ DONE v1 `/user/society-dues` + admin billing generation `/admin/society/billing` + formation readiness `/admin/society/formation` (derived from recorded bills). Society committee workflows pending. |
| R2-22 | Land acquisition pipeline tracker | ✅ DONE v1 `/admin/land-pipeline` (8 live deals, guarded stage advance in_progress→registered→mutated→closed). |
| R2-23 | Vendor/supplier management portal | ✅ DONE v1 hardening (existing PO register was ~70% built — hardened, not rebuilt): lifecycle draft→pending(legacy)→approved→ordered→received→closed/cancelled with maker≠approver, approver role allow-list, CAS+transition trail, server-computed totals (client totals ignored), active-vendor checks, tenant-tightened queries, CSRF on all PO POSTs, vendor_name dropdown bug + colony/project pickers fixed. Payments/GRN untouched (legacy GRN flow kept separate). Live probe PASS 2026-12-07 (16/16 incl. baseline-exact cleanup, vendor_payments untouched). |
| R2-24 | Referral gamification (points/badges/leaderboard) | ✅ DONE v1 `/user/referral-gamification` (my referrals, points balance, tier ladder: Bronze 0 / Silver 5 / Gold 15 / Platinum 30 with real bonus rates). |
| R2-25 | Market intelligence dashboard | ✅ DONE v1 `/admin/market-intel` (manual competitor entries in new `market_intel_entries`, absorption %, our listed avg ₹/sqft comparison strip). |
| R2-26 | Automated legal notice generation | ✅ DONE v1 `/admin/legal-notices` (EMI-default/cancellation/possession-delay drafts from live booking data, saved to legal_documents; dispatch manual, nothing auto-sent). Legal review of templates recommended. |
| R2-27 | Possession snagging module | ✅ DONE v1 + ✅ DONE photo/assign (2026-12-07): customer defect submit accepts a validated photo (finfo JPG/PNG/WebP ≤5MB, random storage name, owner-checked serving at `/user/snagging-photo/{id}`); admin possession desk assigns a contractor/vendor (status moves open→in_progress). |
| R2-28 | Builder/developer onboarding portal | ✅ DONE v1 admin register: new `developers` table (migration applied) + `/admin/developers` desk (register with contacts/city, KYC status pending/verified/rejected, active toggle, per-builder project count matched by trimmed `projects.developer_name`). External portal/KYC document vault still pending product decision. Live probe PASS 2026-12-07. |
| R2-29 | Land bank inventory | ✅ DONE v1 + ✅ DONE approval tracker (2026-12-07): per-parcel NOC/CLU status+date columns (migration applied) desk-updated from `/admin/land-bank` with CSRF + tenant scoping; approved auto-stamps date when blank. |
| R2-30 | Fractional ownership marketplace | `fraction_shares` NAHI hai — naya schema + legal structure (securities risk) — legal review mandatory. |
| R2-31 | Smart-contract auto ownership transfer | Tables hain; auto-transfer legal validity + registry process owner/legal decision. |
| R2-32 | PMAY / govt scheme eligibility checker | ✅ DONE v1 indicative pre-checker `/user/pmay-checker`: household-income band hint (commonly published PMAY-Urban bands EWS ≤₹3L / LIG ≤₹6L / MIG ≤₹9L) + pucca-house question + document checklist; **no subsidy amounts promised**, verify-officially labelling (pmay-urban.gov.in) throughout. Rules are notification-sensitive — re-verify bands before relying. HTTP probe PASS 2026-12-07. |
| R2-33 | Live construction camera feed | Camera/RTSP infra + privacy; tables hain, hardware owner decision. |
| R2-34 | Renovation marketplace | ✅ DONE v1 as enquiry desk (no marketplace bidding): customer `/user/renovation` (scope/budget/preferred-start, future-date + CSRF validated, booking ownership checked) → admin `/admin/renovation` (confirm, assign active vendor, status trail) over new `renovation_requests` table (migration applied). Quotes/payments stay manual desk conversations. Live probe PASS 2026-12-07 (past-date reject, bogus-vendor reject, admin assign, cleanup). |
| R2-35 | Property tokenization (blockchain) | `tokens` NAHI hai; SEBI/legal risk high — legal review mandatory, low priority. |
| R2-36 | Green building score calculator | ✅ DONE `/user/green-score` (amenity keywords 40 + park-facing share 30 + road width 15 + data completeness 15; breakup shown). |
| R2-37 | Property tax/utility auto-pay | ✅ DONE v1 visibility: customer `/user/tax-dues` (own assessments via plot linkage + separate payments ledger, honest totals) over existing admin tax desk. Gateway/auto-debit still owner decision. |
| R2-38 | Digital will / succession planning | ⚠️ MOSTLY EXISTS (verified 2026-12-07): CustomerPassbookController nominee update (POST /customer/bookings/{id}/nominee) + printable succession sheet exist on bookings nominee_* columns. Full legal will generation still pending legal review. |
| R2-39 | Neighborhood safety/amenity score | ✅ DONE `/user/neighborhood-score` (nearest hospital/school/market/police/park distances from 205 landmark-distance records, 20pts/category). |
| R2-40 | Home loan marketplace + eligibility | ⚠️ PARTIALLY EXISTS → application tracking DONE v1: public eligibility tool (`/home-loan-eligibility`) + customer `/user/loan-application` register (amount/tenure/income/bank preference, validated, CSRF) → admin `/admin/loan-applications` desk with guarded status transitions; new `loan_applications` table (migration applied). Sanction remains solely the bank/NBFC's decision (labelled in UI). Bank/NBFC marketplace comparison still needs partner integration spec. Live probe PASS 2026-12-07. |
| R2-41 | Rental property management | ✅ DONE v1+ (2026-12-08): enquiry desk (v1) + owner rental listings (`rental_listings`: customer submit → admin approve) + manual rent payments register (`rental_payments`, desk-recorded) at `/user/rental-listing` + `/admin/rental-listings`. Lease agreements system mein generate nahi hote — UI labelled "offline with legal review". Probe PASS (submit→approve→payment, cleaned). |
| R2-42 | Instant AI property valuation | ✅ DONE `/user/instant-valuation` (colony listed ₹/sqft average ±10% range + recent price_history comparables; labelled estimate). |
| R2-43 | Vastu score + shubh-muhurat calendar | ⚠️ PARTIALLY EXISTS (verified): public vastu page `Front\PageController@vastu` (/vastu) exists. Per-plot vastu score ✅ DONE v1 `/user/vastu-score` (facing 50 + shape regularity 20 + corner/road 15 + park-facing 15 from recorded plot data; traditional guidance labelled, unrecorded inputs score 0). Muhurat calendar ✅ DONE v1 (2026-12-08): desk-entered dates only (`muhurat_dates` table, admin add/toggle at `/admin/muhurat`, customer view `/user/muhurat` with verify-with-panchang labelling; table starts empty — koi fabricated panchang data nahi). Probe PASS. |
| R2-44 | Colony community social network | ✅ DONE v1 directory `/user/community` (fellow residents in own booking colonies, names masked first-name + last-initial; full social/moderation build still needs policy spec). |
| R2-45 | Property comparison tool | ✅ DONE `/user/compare` (max 4 plots, factual lowest-₹/sqft badge). |
| R2-46 | EMI prepayment savings calculator | ✅ DONE `/user/prepayment-calculator` (tenure/EMI modes, interest-saved math). |
| R2-47 | Customer site-visit slot booking + agent confirm | ✅ VERIFIED EXISTS (2026-12-07 code audit): customer `/user/book-site-visit` + `/user/site-visits` booking form (date/time pickers) → `site_visits`/`site_visit_requests`; admin assign (`assignExecutive`) + status desk + calendar. Hardened 2026-12-07: server-side CSRF validation on both customer POSTs (forms already sent tokens, server never checked), future-date/time validation, tenant scoping from TenantContext (was DB default 1), colony existence check, input length caps in `bookSiteVisitAction`/`bookSiteVisit`. Live-verified 2026-12-07 (no-CSRF reject, past-date reject, valid booking scheduled, probe row cleaned). |
| R2-48 | Lead nurture drip automation wiring | ✅ DONE visibility `/admin/nurture-campaigns` + backfill sweep `LeadNurtureService`/`scripts/enroll_nurture_leads.php` (dry-run default, idempotent NOT EXISTS; complements existing intake-time `CampaignService::autoEnrollNewLeads`). Actual sending remains existing campaign machinery. |
| R2-49 | Agent/telecaller leaderboard transparency | ✅ VERIFIED (2026-12-07): `Agent\AgentLeaderboardController` exists (agents, revenue-ordered; telecallers have their own portal stats — a combined board would mix unlike metrics). Fixed 2026-12-07: leaderboard had **no tenant filter** (cross-tenant mixing) — now tenant-scoped like the rest of the app. HTTP probe PASS 2026-12-07. |
| R2-50 | Material price tracker | ✅ DONE `/admin/material-prices` (current unit costs by category/supplier + insert-only cost-change audit in new `material_price_history`). |
| R2-51 | Mutation/khata transfer tracker | ✅ DONE v1 `/admin/mutation-tracker` (registry milestone progress per booking + registry doc counts; municipal portal auto-fetch not available). |
| R2-52 | Senior-citizen friendly filters | ✅ DONE v1 `/user/senior-friendly` colony ranking by nearest-hospital distance (+market/park). Plot-level ground-floor/lift filters N/A for land plots. |
| R2-53 | RERA complaint helper | ✅ DONE v1 `/user/rera-complaint` (filing guide + auto-filled letter draft from own booking; placeholder RERA numbers suppressed in controller, probe-clean). Filing happens on state portal. |
| R2-54 | Builder financial health score | ✅ DONE v1 `/admin/builder-health` (grouped by projects.developer_name: completion/delayed/progress score; `developers` table missing hai isliye name-grouping use hua). |
| R2-55 | Construction quality inspection checklist | ✅ DONE v1 + ✅ DONE capture (2026-12-07): inspectors record stage score (0–10) + date directly on construction_progress rows from `/admin/quality-inspection` (inline form per stage row, CSRF, tenant-scoped). Reports read the same rows — no parallel table. |
| R2-56 | Photography/videography booking | ✅ DONE v1: customer `/user/media-booking` request (own booking link, photo/video/both, future-date validated, CSRF) → admin desk `/admin/media-bookings` (confirm + assign vendor/crew from vendors register, status trail); new `media_service_requests` table via `scripts/migrate_media_bookings.php` (applied). Live probe PASS 2026-12-07 (customer POST + past-date reject + admin confirm + cleanup). Pricing/advance stays manual desk conversation. `media_gallery` still missing (separate). |
| R2-57 | Virtual staging (AI furniture) | Needs image-generation provider — creds/cost owner decision. |
| R2-58 | Total acquisition cost calculator (stamp duty/GST/fees) | ✅ DONE `/user/total-cost-calculator` (live stamp_duty_rates: state/buyer-type/surcharge/cess/registration + labelled 5% GST assumption). |

## Duplication audit corrections (2026-12-07, explore subagent, verified)

Inke against "missing" claim galat tha — pehle se kuch na kuch built hai,
dobara mat banana; sirf gap bharna hai:

- **Fractional ownership:** PARTIAL — joint co-ownership on whole booking exists
  (`BookingLifecycleController::addCoOwner`, `booking_co_owners.share_percentage`,
  admin booking-detail Joint Owners tab). Tradable fractional shares/marketplace missing.
- **Smart-contract auto-transfer:** MISSING live — sirf archived dead code hai.
  Manual plot-transfer execute flow exists (`PlotTransferController`), automatic nahi.
- **Live camera feed:** MISSING live; CCTV uptime audit log + colony timelapse exist
  (`TownshipCctvController`, `ColonyTimelapseController`) — video stream kahin nahi.
- **Renovation marketplace:** PARTIAL — static interior-design page + construction
  inquiry form + admin inbox exist; directory/quotes/hiring missing.
- **Property tax payments:** PARTIAL — full admin tax desk exists
  (`PropertyTaxController` + `PropertyTaxService`, demand register/rebate/receipt),
  lekin manual ledger entry hai — gateway/auto-debit/BBPS nahi. Utility bills nahi hain.
- **Workflow builder:** PARTIAL — form-based approval-chain CRUD exists
  (`/admin/workflows`, `WorkflowEngineService`); create-form mismatch FIXED
  2026-12-07 (form ab code/name/entity_type bhejta hai, steps page ID se fetch
  karta hai). Drag-drop designer nahi hai; cron triggers nahi hain (event-based lead triggers hain).
- **Vision AI:** layout-map extraction me true vision hai (`PlotAILayoutController`),
  property photos par filename inference hi hai (`AIImageTagger`).
- **RAG upload UI:** ✅ DONE v1 2026-12-07 — `POST /admin/rag/upload` (txt/md, MIME+size validated, random storage names, reuses `RAGService::addDocument` chunk/embed path; PDF rejected pending extractor). Saath me `chunkText` tail bug fix (3120 chars par 154 junk chunks → 4). Version control (RAG doc versions/diff/rollback) still missing.
- **Email A/B:** email par nahi hai; generic A/B engine web/pricing ke liye unwired pada hai.
- **Marketing ROI:** orphan view + stub endpoint hai, spend→conversion join kahin nahi;
  `marketing_campaigns` me converted_count column hi nahi.
- **Executive briefing:** scheduled ERP digest email EXISTS (`cron_erp_digest.php`,
  runner task 20, dry-run unless `--live`, needs `erp.digest_email` config);
  scheduled AI Morning Brief email missing.
- **Community network / tokenization / email A/B:** genuinely missing (upar wale confirm).

## Notes

- Items marked DB-write need explicit owner order per `docs/ai-team/RULES.md`
  (already granted incrementally per phase; confirm per item before writing).
- Money paths (commission adjustments #2, dynamic pricing #15) need extra
  care: read-only preview first, writes only behind explicit approval.
- Duplicate-check before building anything: `docs/ai-team/SYSTEM_MAP.md`.

## Round 3 suggestions (noted 2026-12-08, deduped vs code)

Owner ne purane 60+ suggestions ke baad ke 4 naye batches diye; har item
code-se verify kiya gaya (routes + schema probe 2026-12-08). "Already built"
wale dobara nahi banaye gaye.

| Suggestion | Status |
|---|---|
| Insurance claims module (`/user/insurance-claims`, `/admin/insurance-claims`) | ✅ DONE v1 (2026-12-08, commit e012248d6): nayi `insurance_claims` table; customer apni policy par claim file karta hai (incident policy validity ke andar hi, ownership server-check), admin desk CAS review → approved (payout recorded, sum-insured cap) / rejected. Payout system se nahi — insurer/desk settle karta hai, yahan record hota hai. Probe PASS (future-date reject, approve+payout, over-sum reject, cleanup). |
| Builder/developer onboarding portal (`/admin/builder-onboarding`) | ✅ DONE v1 Phase-1 (2026-12-08, commit 9cb96304f): public apply (`/builder-apply`) → `builder_applications` → admin approve = `developers` register row (kyc pending, developer_id recorded, CAS double-approve block) / reject. Phase-2 builder login/project self-listing alag product decision. Probe PASS. |
| Mutation/khata tracker | ✅ Already built (R2-51 `/admin/mutation-tracker`). |
| Nurture optimizer A/B (`/admin/nurture-optimizer`) | ✅ Already built: campaign optimizer (#16) + drip A/B tracking (#23) + nurture visibility (R2-48). |
| Customer complaint/grievance (`/user/complaints`, `/admin/complaints`) | ✅ Exists as support tickets (`/user/tickets` + `/admin/support-tickets` + SLA #21) AND access widened 2026-12-08 (Round-4 verify B): assign pool now super_admin/admin/employee/associate/agent; associate `/associate/complaints` + agent `/agent/complaints` assigned-to-me queues (read-only v1, probe PASS with seeded tickets, cleaned) + read-only detail pages `/associate/complaints/{id}` & `/agent/complaints/{id}` (ticket + reply thread; cross-access blocked — dusre ki ticket par redirect, probe PASS). Alag `/complaints` module duplicate hota — nahi banaya. |
| Rental management full (lease generate, rent collection) | ⚠️ v1 enquiry only (R2-41). `leases`/`rental_payments` tables exist nahi karte; tenancy agreements legal review ke bina nahi banenge. |
| Customer sentiment analysis | ✅ DONE v1 (2026-12-08): `/admin/sentiment` read-only radar — lead_activities par disclosed EN+Hinglish keyword heuristic (wordlists page footer mein exact), per-lead avg/trend/last-label + 3-consecutive-negative streak alert badge. NLP nahi hai, page par saaf likha hai; koi auto-action nahi. Probe PASS (seeded streak fired, cleaned). Sidebar id=571. |
| Post-possession society module | ✅ v1 built (R2-21 dues/billing/formation + `/user/society-grievances`). |
| Construction quality photo AI + daily-log auto work order | ⚠️ AI vision blocked (#11, provider/creds owner-gated). Quality score capture (R2-55), geo-tag (R2-15), defect photo+assign (R2-27) pehle se hain. Auto-defect-detect vision aane par hi hoga. |
| Lead-to-cash bottleneck analyzer (`/admin/lead-to-cash`) | ✅ DONE v1 (2026-12-08, read-only): funnel counts + avg days lead→first visit (site_visits.lead_id) / lead→converted (leads.converted_at) with sample sizes + source breakdown + stuck>30d list. Lead→booking direct FK nahi hai, isliye booking/possession separate counts hain (page par labelled). HTTP probe PASS. |
| Agent performance heatmap by location (`/admin/agent-heatmap`) | ✅ DONE v1 (2026-12-08, read-only): assigned_to × colony conversion counts/rates; best-colony suggestion recorded conversions se, sample size ke saath ("small sample" label <3). Existing `/admin/leads/commission-heatmap` revenue-based hai, alag hai. HTTP probe PASS. |
| Customer investment portfolio (`/user/investment-portfolio`) | ✅ DONE v1 (2026-12-08, read-only): own plot_bookings ka paid (schedule SUM), balance vs agreement value, pending/overdue counts, next due; current-value ESTIMATE = colony avg listed ₹/sqft × plot area (Instant Valuation wala basis, ± labelled), data na ho to "unavailable". Portal menu mein My Portfolio link. HTTP probe PASS. |
| Booking transfer/resale marketplace | ✅ v1 built (R2-13: `/user/resell` submit + `/admin/resell` moderation). Transfer fee/commission split pending (money decision). |
| Document expiry & renewal tracker (`/admin/document-expiry`) | ✅ DONE v1 (2026-12-08, read-only, sub-agent built + main verified): legal_documents (COALESCE expires_at/expiry_date) + insurance_policies end dates in expired / ≤7d / 8–30d / later-count buckets. Auto-email/SMS nahi (dry-run policy). HTTP probe PASS; sidebar entry id=568. |
| Agent commission forecast | ✅ DONE v1 (2026-12-08): agent commissions page par associate-wala hi projection banner (own ledger month average → "2 more closes ≈ ₹X", estimate labelled, koi invented % nahi). Probe PASS (seeded approved row → banner 5,000, cleaned). |
| RAG document version control | ✅ Done (#12). |
| Secure document share links | ✅ Done (#5). |
| Document tags/organization | ✅ Done (#6). |
| Automated lead reassignment SLA | ✅ Done v1 (#21 SLA + #7 escalation matrix + `reassign_stale_leads.php` dry-run). Auto-unassign action owner ratification pending (#7 note). |

## Round 4 suggestions (noted 2026-12-08, portal-wise gap batches)

Owner ne 6 portals ke gap-analysis ke 4 aur batches diye (admin/associate/
agent/employee/customer/telecaller + master plan + naya Builder Portal
proposal). Zyadatar "missing" claims pehle se built systems ko dobara
ginti karte hain — verdicts code-se:

| Batch ka claim | Verdict (2026-12-08) |
|---|---|
| Customer complaint system (sab portals) | ✅ EXISTS as helpdesk tickets: customer `/user/tickets`, admin `/admin/support-tickets` (assign/status/reply), SLA #21. Associate/agent ko assigned tickets dikhne ka access — verify pending (Round-4 verify A/B). |
| Customer document upload / locker | ✅ DONE (#3 `/user/document-locker`, OCR auto-wire). |
| E-sign portal | ⚠️ v1 acknowledgement records DONE (#1); real e-sign provider/legal validity owner/legal decision pending (backlog #1). |
| Document version control | ✅ RAG DONE (#12). General legal-doc versions = `legal_documents.version` column exists; UI pending if needed. |
| Document sharing (secure links) | ✅ DONE (#5, customer locker). Agent-side sharing = same locker links customer generate karta hai. |
| Document organization/tags | ✅ DONE (#6 tags + filter). |
| Inter-dept handoff | ✅ DONE (DepartmentHandoffService + lead panel). |
| Lead reassignment SLA | ✅ DONE v1 (#21+#7, dry-run script). Auto-unassign action = owner ratification. |
| Marketing ROI / spend ledger / source attribution | ✅ DONE (#22 `/admin/marketing-roi` + spend register). |
| Email A/B testing | ✅ DONE (#23 drip A/B + tracking). |
| AI nurture optimizer | ✅ DONE v1 (#16 campaign optimizer, manual winner). |
| Scheduled code review / executive briefings | ✅ DONE (#17/#18, runner tasks 51/54). |
| RERA automation | ⚠️ Blocked: real colony RERA numbers hi pending (legal desk NOCs); portal auto-fetch legal decision. Entry field DONE (#19). |
| Visual workflow builder | ⚠️ PARTIAL DONE: unified definitions + drag-reorder + branches + delete + preview (2026-12-08). Full drag canvas = large build, spec-gated. |
| Scheduled workflow triggers | ✅ DONE v1 (#10 runner task 49, allowlist). Instance-schedule = spec-gated. |
| AI dynamic pricing | ✅ Read-only preview DONE (#15); auto-apply intentionally nahi (owner policy). |
| Voice STT/TTS | 🔒 Creds/cost gated (#14). |
| True computer vision (property photos; construction defect AI) | 🔒 Vision provider gated (#11). Filename inference only today — honestly labelled. |
| Geo-fenced site visit / field GPS | ✅ GeoCheckinService + work zones + site-visit GPS exist (backlog line 20); employee field-flow wiring verify pending (Round-4 verify A). |
| WhatsApp campaign manager | ✅ EXISTS (CampaignController/WhatsAppManagerService, backlog line 17). Delivery tracking = existing campaign stats. |
| Lead distribution fairness cap | ✅ EXISTS (SmartLeadAssignmentService DAILY_LEAD_CAP=20 + stale reassign dry-run). |
| Commission preview | ✅ EXISTS (associate commissions projection banner). Agent forecast = assumptions ratification pending (Round-3 note). |
| Site visit calendar | ⚠️ Admin assign+status desk + calendar exist (R2-47 audit); dedicated calendar view = verify/enhance later. |
| Admin audit log viewer | ✅ EXISTS (AuditLogController `/admin/audit-logs` + CSV + unified `/admin/audit`). |
| Telecaller dedicated portal | ✅ COMPLETED 2026-12-08 (verify A + build): claim/release/outcome pehle se the; naye pages `/telecaller/scripts` (ai_calling_scripts library), `/telecaller/performance` (own call counts + outcome breakdown, no invented targets), `/telecaller/recordings` (recording metadata QA list; playback associate portal mein hi rehta hai). Dashboard se links jode. Follow-up automation = existing nurture/drip machinery. Probes PASS. |
| C-suite dashboards | ✅ EXISTS (backlog line 11; richer KPIs spec-gated #8). |
| Associate action-endpoint checks / DataScope finance | ✅ DataScope pilots live 13 pages + finance desks tenant-scoped; full endpoint audit = ongoing QA, koi specific broken endpoint known nahi. |
| Role-based permission matrix UI | ✅ EXISTS (`/admin/menu-permissions`). |
| Associate: tax calculator / renovation / commission disputes / nurture / AI scoring | ✅ Customer tax calc DONE; renovation desk DONE (R2-34); disputes DONE (#2); nurture DONE (R2-48); lead ai_score columns exist. Associate-facing duplicates nahi banenge — existing surfaces hi sahi jagah hain. |
| Associate social media campaign tools | ✅ DONE v1 (2026-12-08, verify B confirmed missing): `/associate/social-posts` read-only — scheduled/published company posts with Copy-caption + View-live-post. Company-page posting admin/Promo AI ke paas hi rehta hai (brand safety). Probe PASS. |
| Agent: virtual staging | 🔒 Image-gen provider gated (R2-57). |
| Agent: smart home booking | ✅ DONE v1 (2026-12-08, verify B confirmed missing): customer device card se interest request (`smart_home_requests`, device snapshot + preferred date) → admin desk `/admin/smart-home-requests` contacted/closed CAS. Probe PASS (file→admin contact→cleanup). |
| Agent: complaint access / doc upload / sharing | ❓ Verify B: tickets assigned visibility + locker customer-side hai; agent ko apne customers ke docs dikhne ka scope decision pending. |
| Employee: equipment inventory | ✅ DONE v1 (2026-12-08, verify A): EmployeeAssetService + assignments table pehle se the par admin UI unwired tha. Naya desk `/admin/asset-assignments` (assign/return via service, stats) — probe mein service ka latent bug mila aur fix hua: `getEmployeeProfile` ko anyRole=true pass kiya (bina iske ceo/manager-role staff par assign reject hota tha). FNF assets register alag, untouched. |
| Employee: task kanban | ✅ DONE v1 (2026-12-08, verify A): `/employee/tasks/kanban` Pending/In Progress/Completed columns, existing status endpoint reuse. List view se link joda. Probe PASS. |
| Employee: site-visit calendar | ✅ DONE v1 (2026-12-08, verify A): `/employee/site-visits/calendar` own visits month grid (admin calendar pehle se tha, employee side missing tha). Probe PASS. |
| Employee: cross-dept visibility / self-service enhance | ⚠️ Department dashboards + DataScope pilots exist; cross-dept = handoff trail DONE. Enhancement spec-gated. |
| Customer: neighborhood/senior/valuation/vastu/community/EC/EMI-risk/resale/health | ✅ Sab DONE v1 (R2-36/39/42/43/44/11/12/13/16). Muhurat calendar data source pending (R2-43 note). |
| Customer: home loan marketplace | ⚠️ Application tracking DONE (R2-40); bank marketplace comparison = partner spec pending. |
| Customer: rental management | ⚠️ Enquiry v1 (R2-41); leases legal-gated. |
| Customer: auto email/SMS on status change | ⚠️ Partial: payment confirmation + CRM notifications exist; per-entity status notifications = channel policy (dry-run default) decision pending. |
| Builder/Developer Portal (NEW portal proposal) | 🔨 Phase-1 DONE this round: public apply → admin approve → developers register (Round-3 #2). Phase-2 (builder login account, project self-listing, commission dashboard, document vault) = separate product decision — developers register mein kyc_status flow pehle verify hoga. |
| Vendor/Supplier Portal, Legal Advisor Portal | ⏸ Future proposals (master plan Phase-4): PO/vendor register admin-side exists (R2-23); external portals tabhi jab business case + login model decide ho. |
| Master-plan new tables (`customer_complaints`, `customer_documents`, `document_versions`, `document_shares`, `referral_commissions`, `lead_sla_tracking`, `construction_quality`, `site_visit_gps`, `marketing_spend`, `document_expiry_tracker`, `customer_investment_portfolio`) | ⚠️ Zyadatar inke equivalents EXIST karte hain dusre naamon se (helpdesk_tickets, user_documents, ai_knowledge_versions, document_share_links, referrals/mlm ledger, crm_sla_*, construction_progress quality score, site_visits geo columns, marketing_spend_entries). Duplicate tables NAHI banengi; gaps milne par existing table extend hogi. Document expiry read-only dashboard Round-3 mein building hai. |
| Master-plan owner decisions (disbursement D1-D10, delete policy, firebase sync, lead assignment policy, RERA numbers, EMI backfill, live dialing) | 🔒 Owner-only, AGENTS.md pending list mein already tracked. Code-side dry-run/reporting sab ready hai. |

## Round 5 suggestions (noted 2026-12-08, E2E workflow + agentic AI)

Owner ne portal-gap batches ke saath do aur cheezein di: (1) end-to-end
workflow plan — complaint/lead/booking/document har entity ka
submitted→assigned→in_progress→reviewed→resolved→closed chain, role-wise
views, SLA + escalation + notifications; (2) agentic AI analysis — kaun sa
AI agent kahan kaam karega (lead nurture, doc verification, complaint
triage, commission calc, price suggestion). Interlinking decision (code-se
verify karke): **nayi parallel `workflow_instances`/`ai_agent_*` tables
NAHI banengi** — ye systems pehle se hain, inhi ko jodna hai:

| Proposal | Existing system jo yehi kaam karta hai | Gap jo bharna hai |
|---|---|---|
| `workflow_instances` + stage history + assignments | `workflow_definitions`/`workflow_steps` unified engine (2026-12-08) + `department_handoffs` (assigned→legal_review→finance_approval→registration_ready→completed + lead panel) + `agent_tasks`/`agent_executions` | Complaint entity ko is chain se jodna: helpdesk ticket par definition-based stages — naya engine nahi, complaint workflow definition + stage trail on ticket updates. |
| `sla_rules` table | `crm_sla_rules` + `crm_sla_escalations` + support-ticket `sla_deadline`/`sla_breached` (#21/#7) | Customer tickets par priority-based deadline pehle se (#21). Escalation tiers admin-defined hain. |
| Auto-assign complaint by department | SupportTicket assign (admin manual, pool=admin+employee) | 🔨 Pool mein associate/agent widen + associate/agent "assigned to me" pages (Round-4 verify B). Department-wise auto-assign = category→role mapping owner ratification ke baad. |
| Email/SMS/WhatsApp on status change | NotificationService + payment confirmation bridge + CRM notifications (dry-run default) | Per-ticket status notifications = channel policy decision (dry-run hi rahega jab tak owner order na ho). |
| Lead auto-assign agent | SmartLeadAssignmentService (top-3 advisory + intake wiring parallel lane) + DAILY_LEAD_CAP | ✅ EXISTS. |
| Lead nurture agent (welcome→photos→visit offer→assign) | Drip campaigns + A/B (#23) + LeadNurtureService + enroll script (R2-48) + AI employee followup_draft | ✅ EXISTS (sending existing machinery; WhatsApp timing rules = campaign config). |
| Document verification agent (OCR→validate→notify) | Locker→OCR wiring + tesseract real extraction + OCR desk | ⚠️ Extraction DONE; auto-validity decision (PAN format etc.) + customer re-upload notify = chhota follow-up, OCR desk par manual verify hi safe v1 hai. |
| Complaint triage agent (category→dept→SLA→escalate) | Tickets category enum + SLA #21 + escalation matrix #7 | Category auto-detect (NLP) = sentiment wali spec-gated cheez; manual category + auto-deadline pehle se hai. |
| Commission calculation agent | MLM ledger auto-posting on bookings (existing commission flows) | ✅ EXISTS. Bank transfer automation = money path, owner-gated (disbursement pattern hi sahi raasta hai). |
| Price optimization agent (suggest ±%) | Pricing preview read-only (#15) + DemandForecastService | ✅ Suggestion-only v1 EXISTS; auto-apply intentionally nahi. |
| Churn prediction agent | LeadChurnPredictionService + nightly refresh (task 16) + Morning Brief panel | ✅ EXISTS. |
| Call analysis / script suggestion agent (telecaller) | ai_calling_scripts table (5 scripts) + employee telecalling desk | 🔨 Telecaller scripts page + own performance page (Round-4 verify A) — data-driven, koi invented scoring nahi. Real-time call assist = voice pipeline creds gated. |
| Fraud detection agent | `/admin/security/fraud-alerts` rule queues (R2-18) | ✅ EXISTS v1 (read-only review prompts). |
| AI employees framework (`ai_agent_tasks/logs/rules/approvals`) | `ai_employees` + `ai_employee_tasks` + approval gate + enabled_task_types + Promo AI (social) | ✅ EXISTS — naye agents isi desk par judenge (jaise Promo AI juda), parallel framework nahi banega. |

Ecosystem interlink map (kaun kisse judta hai, verify kiya hua):
- Lead intake → SmartAssign (advisory/intake) → telecaller claim pool → outcome → followup (crm_tasks) → site visit → booking → EMI schedule → possession/registry (mutation tracker) → society dues.
- Complaint: customer ticket → SLA deadline (#21) → assign (pool widening pending) → status/reply → escalation matrix (#7) → handoff chain agar department change ho.
- Documents: locker upload → OCR (tesseract) → desk verify; share links customer-generated; acknowledgement records.
- AI: hourly/daily AI employees (qualify/followup/social drafts) approval gate se; churn cache nightly; demand forecast Morning Brief mein.
- Money: bookings → commission ledger auto → disputes desk; refunds desk recording-only; disbursement maker-checker (D1-D10 ratification pending).

## Round 6 suggestions (noted 2026-12-08, master-prompt batch)

Owner ne ek aur comprehensive master-prompt bheja (6 portals, phases 1-6,
nahi tables list, verification gates). Ye zyadatar Round 3/4/5 ka hi
consolidated roop hai — har item upar triage ho chuka hai. Sirf naye/
alag points yahan note hain:

| Item | Status |
|---|---|
| Master prompt mein diye gaye exact URLs (`/user/complaints`, `/admin/complaints`, `/telecaller/script-library`, exact controller names) | ✅ RESOLVED (2026-12-08, owner order par): canonical systems hi rakhe, par owner ke diye URL naam alias routes ke roop mein jode — `/user/complaints`→tickets handlers, `/admin/complaints*`→support-tickets handlers, `/user/document-upload`→locker, `/admin/customer-documents`→userDocuments, `/admin/document-versions`→301 /admin/rag, `/admin/lead-sla-tracker`→SLA dashboard, `/admin/ai-dynamic-pricing`→pricing preview, `/admin/ai-nurture-optimizer`→campaign optimizer, `/admin/geo-fence-visits`→check-in monitor, `/admin/marketing-spend-ledger`→marketing-roi, `/admin/lead-source-attribution`→lead-to-cash, `/admin/customer-journey`→customer-lead journeys, `/admin/whatsapp-campaign-manager`→campaigns, `/admin/site-visit-calendar`→site-visits calendar, `/admin/audit-log-viewer`→audit-log, `/admin/workflow-designer`→workflows, `/admin/workflow-scheduler`→agent-tasks. Saare HTTP 200 probes PASS. |
| Proposed schema changes (`leads.sla_start_at` etc., `bookings.resale_*`, `users.sentiment_score`, `plots.resale_*`) | ⚠️ Naam-matra ke columns kisi kaam ke nahi jab existing systems (crm_sla_*, resell flow, ticket SLA) yehi data rakhte hain. Jahan asal gap mila (asset service anyRole bug, complaint assign pool), wahan existing schema par fix kiya. |
| Telecaller follow-up automation (callback → scheduled follow-up) | ✅ DONE (2026-12-08): callback_requested par crm_tasks follow_up + followups row (dashboard panel wali table) dono bante hain, due tomorrow. Probe ne pre-existing FK bug pakda — call_logs.agent_id users.id bhejta tha (FK agents.id par) → ab employee-desk pattern par resolve (warna NULL), aur counters lead_activities-based (attribution sahi). Probe PASS (followups=1, crm_tasks=1, cleaned). |
| Employee web check-in GPS | ✅ DONE additive (2026-12-08): web check-in/out ke baad optional browser geolocation usi employee_checkins row par jati hai jo mobile geo API likhta hai; legacy employee_attendance (payroll) hamesha pehle likhta hai, geo fail kabhi attendance nahi rokta. Dashboard JS best-effort (5s timeout, denial = legacy-only). Service-level probe PASS (out_of_zone review row + checkout stamp, cleanup). Test-bypass employee (employees row hi nahi) par HTTP probe middleware se rukta hai — pre-existing, real employee login par flow khula hai. |
| Phase 5-6 special items (voice pipeline, computer vision, geo-fence, fairness, journey viz) | 🔒 Pehle se gated/scope-decided: voice creds, vision provider, fairness = DAILY_LEAD_CAP exists, journey = lead lifecycle pages exist. Master-plan Phase-4 list bhi Round-4 mein triage hai. |
| Verification gates list (lint → PHPStan → integrity → master → schema → live probe → zero-drift) | ✅ Yahi house gates hain (docs/ai-team/TESTING.md), har unit par follow hote hain. |

## Round 7 (2026-12-08, owner ne saare deferred decisions khud lene ko kaha — sab complete)

| Item | Status |
|---|---|
| Builder Portal Phase-2 (login + khud project listing) | ✅ DONE v1: `builder_accounts` (phone+password, sirf approved register row wale phone par register, 10/15min throttle) + `/builder-portal/*` dashboard/submit-listing + admin `/admin/builder-listings` approve→projects row. Commission model (owner decision): v1 mein koi auto-commission nahi — listings sirf project intake hain, commission existing ledger flows se hi banta hai. Probe PASS (register→login→submit→approve→project, cleaned). |
| Staff customer-document access | ✅ DONE (scoped): associate sirf apne booked customers ke locker docs, agent sirf apne assigned leads ke customers ke docs — list + download, har request par scope re-check. Probe PASS (200 + needles). |
| Complaint auto-assign by department | ✅ DONE (owner mapping decision): keywords → Finance (emi/payment/refund/charge/bill/penalty/price/amount), Legal (registry/mutation/document/deed/noc/rera/agreement/stamp), Construction (possession/construction/delay/site visit/delivery/handover); department pool (employee_profiles) → fallback general pool; admin manual re-assign override rakhta hai. Probe PASS (ticket auto-assigned). |
| Rental full management | ✅ DONE v1+ (R2-41 updated): listings + payments register; agreements offline/legal labelled. |
| Muhurat calendar | ✅ DONE (desk-entered dates only, koi fabricated panchang nahi). |
| Promo AI activation | ✅ DONE: ai_employees id=16 paused→active (scope social_draft unchanged). Nightly runner task 55 draft banayega; Content Queue mein approve hoga. |
| Ticket status-change customer notification | ✅ DONE (2026-12-08, E2E audit se mila gap): admin status change par customer ko `support_ticket_status` email (naya template + EmailService method, best-effort try/catch — email failure desk flow nahi rokta). Reply email pehle se tha. Probe PASS (status flip + koi template error nahi, cleaned). |
| WhatsApp EMI/payment notifications (free window + utility templates) | ✅ WIRED (2026-12-08): utility templates `emi_reminder_due` + `payment_received` Meta par banaye (PENDING approval, local mirror pending_approval). EMI cron ab WhatsApp-first hai (template → free text 24h window → SMS). Payment receipt mein template-first WhatsApp (approved ho to), warna free text. Note: Meta approval ke baad templates page se sync karne par local status active hoga aur template path live hoga; tab tak free-text/SMS fallback chalta rahega. Test message Meta accepted (wamid...) — delivery handset par window par depend karti hai. **Update 2026-12-08 (late): dono Meta tokens expire ho gaye — WhatsApp system token Dec-8 08:00 PST, Facebook Page token Dec-8 09:00 PST (live 401 probes se confirm). Matlab FB/IG auto-post bhi abhi band hai, sirf WhatsApp nahi. Owner action: (a) APS Marketing app se naya long-lived Page token regenerate karke Social Media Settings me paste; (b) aps-system (APS Business Chat app) ka naya system token WhatsApp Settings me paste. FB page token WhatsApp API par kaam nahi karta (usme whatsapp_business_messaging permission nahi hota) — isliye WA token alag app se hi aayega; ye purana setup hai, naya app nahi banana, FB/IG disturb nahi hoga. Paste ke baad agent template-status sync + dono connection tests verify karega. Dec-9 check: env vars me koi Meta credential nahi (sab EMPTY) — token regeneration owner ke Meta login/2FA se hi hoga, agent khud nahi bana sakta (token agent session se banane par secret logs me aata hai). Daily manual run 2026-12-09: exit 0, 59 tasks, Errors 0 (milestone fix + logger fix end-to-end proven). Dec-9 raat: scheduled MasterCron trigger se proof (Last Result 0 — pehle 255 tha; 59 tasks, errors 0, milestone 1054 absent); template-sync env-only bug fix + template_code NOT NULL insert fix (061428ece); legacy WhatsAppService me DB-settings fallback (OTP/EMI dunning/payment-receipt/greetings paths ab saved token dekhenge) (344cc4a8f). Dec-9 security batch (774590b02): WhatsAppConfig settings counts/templates/sync tenant-scoped + in-controller CSRF; webhook verify token view me masked (page par literal hits 0 — HTTP probe verified); legacy precedence DB>env + per-process settings cache; BookingNotification payment-template lookup tenant-filtered. Homepage Lakeview/APS Heights cards par galat colony (Suryoday) photo hata kar honest placeholder lagaya (home.php parallel-lane file hai — edits working-tree me hain, unke next commit me sweep honge). SenderService me hardcoded webhook fallback literal abhi rakha hai kyunki DB webhook token khaali hai (owner kal Settings me token save karega, phir literal final removal hoga). ** |
| Sentiment nightly alerts | ✅ DONE (2026-12-08): `scripts/cron_sentiment_alerts.php` (dry-run default, runner DAILY task 56) — 3 consecutive negative interactions par admins ko in-app notification, per-lead-per-day dedupe. Dry-run PASS (0 flagged today — activities live leads se attached nahi hain abhi). |
| Instagram auto-post wiring | ✅ WIRED + LIVE TEST PASS (2026-12-08): @apsdreamhomes pehle se linked mila (Business Settings verify), IG ID settings mein save, `publishInstagram()` 2-step media-container flow code mein (photo URL required, missing config par honest hint bina failed mark kiye), `social_media_posts.image_url` VARCHAR(1024) migration. Pehla test post published: instagram.com/p/DgsVbyukyKt. Note: purana FB token session-change se invalid ho gaya tha — naya token (FB+IG permissions) bana kar save kiya, FB test Connected aaya. |
| Disbursement D1–D10 thresholds | ✅ DECIDED (dev defaults ratified): bands ₹1L/₹5L jo DisbursementService mein hain hi, maker≠verifier≠checker≠releaser segregation ke saath. Live-money use se pehle owner ek baar numbers confirm karega — code default ab ratified mana jayega. |
| Delete policy | ✅ DECIDED: soft-delete everywhere (deleted_at pattern) — hard delete sirf probe/test rows par. |
| Lead assignment policy | ✅ DECIDED: smart routing primary (existing intake wiring), round-robin/pool fallback, DAILY_LEAD_CAP=20 fairness cap. |
| Analytics naye pages (batch 3–7 ke genuinely missing) | ✅ DONE: Email A/B Testing desk, Lead Fairness (cap via SmartLeadAssignmentService constant), Commission Preview (admin), Code Review Schedule + Executive Briefing (report-file lists), Voice Pipeline + Image AI (honest status pages, creds/provider gated text), Agent own Heatmap + Lead-to-Cash + commission-forecast alias, Employee cross-department handoff view. Saare HTTP probe PASS. |
| Baaki asal gated (code se nahi honge) | 🔒 Sirf ye bache: FB token paste (credentials owner ke paas hain, system bana hai), RERA asal numbers (legal desk NOCs — invented nahi honge), real e-sign provider account, hosting deploy + scheduler firing verify, GPS work-zones ke coords (data entry). Inke alawa backlog mein koi code-buildable item pending nahi hai. |
