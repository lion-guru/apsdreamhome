# Construction-Progress-Linked Disbursement — Design (R2-20)

Status: DESIGN ONLY. No code, migration, or DB write is authorised by this document. Owner sign-off is required on every decision in section 10 before Phase B starts, and again before any real release-recording code is used with live money.

Date: 2026-12-07. Topic: Phase suggestion R2-20 (docs/PHASE_SUGGESTIONS_BACKLOG.md line 94).

---

## 1. Goal (one sentence)

Pay a contractor/vendor only against a site-verified construction milestone, where the amount is server-computed from the contract, two or more distinct people approve it (maker != checker), and the bank release is recorded afterwards as an immutable, idempotent, fully audited event — never auto-paid by the system.

Out of scope for this design:
- Any actual bank/payment-gateway/UPI/NACH integration. The bank payment stays manual, outside the system; the system only records its reference (UTR) after the fact.
- Customer-to-builder collections. booking_payment_schedules (EMI receivables from customers) is money IN and is not reused as a disbursement schedule (see 2.3). An optional traceability link is defined in 5.1 but no behaviour is built on it in v1.
- Auto-notification sending (email/SMS/WhatsApp). Phase C is dry-run only, following the DepartmentHandoffService pattern.
- Statutory calculation advice (TDS section/rate, GST ITC). Rates are taken from the work order as data; a CA must ratify them (decision D5).
- RERA escrow/project-account segregation. This system has no segregated project account model and colonies.rera_number is NULL in production today; nothing here asserts RERA compliance of fund flows. Legal/owner decision, not a code property.

## 2. Existing landscape (evidence, read 2026-12-07)

### 2.1 Verification method and its limit (read first)

Schemas below come from database/schema_current.sql plus in-repo migrations and controllers. A live SHOW COLUMNS probe could NOT be executed from the design seat (no shell tool available in that session; nested subagents depth-blocked). The dump is demonstrably stale in at least one place: construction_progress.photo_path is live (scripts/migrate_construction_photo.php adds it idempotently, and app/Http/Controllers/Admin/ConstructionProgressController.php inserts it) but absent from schema_current.sql. Therefore Phase A (section 9) starts with a mandated live re-probe, and every schema statement here must be re-checked against it before any migration is written. Counts quoted from dumps are indicative, not live counts.

### 2.2 Construction progress (the milestone evidence today)

- construction_progress (schema_current.sql 7470): id bigint unsigned, tenant_id, plot_id NOT NULL (FK plots, CASCADE), colony_id NOT NULL (FK colonies, CASCADE), stage ENUM(foundation, plinth, ground_floor, first_floor, second_floor, roofing, plastering, finishing, completed), progress_pct decimal(5,2), start_date, expected_completion, actual_completion, contractor_name, contractor_contact, estimated_cost, actual_cost, quality_score tinyint, status ENUM(not_started, in_progress, on_hold, completed, cancelled), last_inspection_date, next_milestone varchar(255) (free text label, not a pay milestone), notes, timestamps. Live-only column: photo_path varchar(500) NULL.
- Capture: Admin ConstructionProgressController::store requires colony + plot (plot must belong to colony), a valid stage, and a photo (finfo MIME JPG/PNG/WebP, <= 5MB, server-generated random filename under storage/app/construction/Y/m, outside web root). It sets status in_progress and last_inspection_date = today. There is NO verified_by/at, NO amount, NO geo latitude/longitude column, and NO link to projects, work orders, a vendor, or a booking. The class docblock says geo-stamped-by-process photo but the code captures no coordinates.
- Customer view: Front CustomerInsightsController::constructionTrack shows own bookings progress rows incl. photo_path, with honest empty states; comment says photo/geo data is recorded by site teams elsewhere — in code, geo is recorded nowhere.
- construction_projects is a stub (id, tenant_id, name, status, timestamps) with effectively no rows. Do not build on it.
- projects is rich but loosely coupled: colony_id nullable, developer_name text, project-level latitude/longitude, status ENUM(planning, under_construction, completed, delayed, cancelled), project_budget, amount_spent, milestone_json TEXT (freeform, not queryable, no uniqueness), contractor_name text, project_manager/site_supervisor as varchar names (not user FKs), rera_number. construction_progress has no project_id; any join is via colony only.

### 2.3 Money in: booking_payment_schedules (do not reuse for disbursement)

booking_payment_schedules (schema_current.sql 4654): booking_id FK plot_bookings, installment_no, due_date, amount, principal, interest, opening/closing_balance, status ENUM(pending, paid, overdue, partial), paid_date, paid_amount, late_fee, accrued_penalty, early_payment_discount, demand_letter_pdf, reminder_count; UNIQUE(booking_id, installment_no, due_date_year, tenant_id), PK incl. due_date_year (trigger-maintained). Direction: customer owes builder (EMI/demand). It has no payee, no contractor, no milestone evidence, and its lifecycle (reminders, penalties) is collections. Conflating it with builder-to-contractor payables would corrupt both reports. The disbursement schedule in this design is a new, separate record (disbursement_requests.due_date), created at milestone verification.

### 2.4 Money out today: three disconnected paths

1. Contractor RA bills (closest existing analogue):
   - construction_work_orders: colony_id, order_number UNIQUE, contractor_name/phone/PAN/GSTIN as free text (no vendor FK), work_title, work_category ENUM(boundary_wall, road_tarring, drainage, electrification, leveling, gate_arch, landscaping, general), contract_amount, retention_pct default 5, tds_pct default 1, dates, status ENUM(active, completed, cancelled), created_by.
   - contractor_bills: work_order_id, bill_number varchar(50) NOT unique, measurement_ref/notes, gross_amount, retention_amount, tds_amount, net_payable_amount, paid_amount, status ENUM(submitted, approved, paid, rejected), payment_ref, paid_at, bill_date.
   - App\Services\WorkOrderService implements submitBill (server-computes retention/TDS from WO percentages — good, keep that idea), approveBill (single-step: submitted to approved), disburseBillPayment.
   - Admin\WorkOrderController exposes billStore/billApprove/billDisburse as requireAdmin + CSRF POSTs (routes/web.php 2083-2085).
2. Vendor payments: vendor_payments (vendor_id FK vendors SET NULL, vendor_name snapshot, loose bill_id/bill_number with no FK, gross, tds_section/amount, gst_amount, net_payable, paid_amount, currency/exchange/amount_inr, balance GENERATED(net_payable - paid_amount), payment_date, payment_mode ENUM(cash, cheque, rtgs, neft, upi, dd), bank_account_id FK bank_accounts, transaction_ref, status ENUM(pending, approved, paid, cancelled)).
   Accounting\VendorService::payVendor inserts directly with status paid and paid_amount = amount: no approval step at all. FundFlowService, PayablesAgingService and cash-flow services read vendor_payments for outstandings, so it is the de-facto payables ledger today.
3. Control gaps in path 1 that this design must not inherit (verified in code):
   - WorkOrderService hardcodes tenant_id = 1 in createWorkOrder and submitBill (VALUES (1, ...)) and never tenant-scopes reads. Cross-tenant leakage by design.
   - disburseBillPayment updates WHERE status IN (approved, submitted): an unapproved bill can be marked paid. One actor can submit, approve and pay. No maker/checker, no role check beyond requireAdmin, no audit write, no amount ceiling vs net_payable or contract_amount, paid_amount overwritten (not accumulated), no rowCount check.
   - bill_number has no unique constraint, so the same RA bill can be entered twice (WorkOrderService auto-generates RA-NN from a COUNT, which races).
   - No link from contractor_bills to construction_progress: nothing today proves a billed milestone was physically verified with photo evidence.

### 2.5 Approval machinery today (reuse patterns, not tables as-is)

- approvals (schema_current.sql 2823) is a stub in the dump: id, tenant_id, timestamps only. Yet App\Services\NotificationService (line 1261) selects type, requested_by, entity_id, entity_type from it. Either live schema differs or that code path is dead/broken. Do not build disbursement approvals on this table without the Phase A live probe; this plan assumes a new dedicated trail (5.2).
- WorkflowEngineService (app/Services/WorkflowEngineService.php): generic workflow_definitions / workflow_steps (approver_type user|role|department|auto, approver_role) / workflow_instances (UNIQUE(entity_type, entity_id, tenant_id), status pending|in_progress|approved|rejected|cancelled). Seeded: booking_approval (sales_manager, finance, admin), commission_approval, refund_approval. Useful: step routing, AuditTrailService logging, getActiveWorkflowInstance duplicate guard.
  Gaps for money: processAction accepts any userId/userType and never checks the current step approver_role, never enforces requested_by != actor (no maker/checker), has no amount thresholds, no amount/evidence snapshot, and UNIQUE(entity_type, entity_id, tenant_id) blocks re-submission cycles after rejection. Constructor also runs DDL (ensureTablesExist). Verdict: optionally mirror a workflow instance for visibility, but the authoritative state machine must be its own guarded service (section 4). Do not extend WorkflowEngineService into the money path in v1.
- DepartmentHandoffService (app/Services/DepartmentHandoffService.php) — the mandated pattern: const STAGES ordered list; currentStage() = latest department_handoffs row (append-only trail) else derived; nextStage() by index; advance() re-checks tenant + soft-delete, appends one trail row (from_stage, to_stage, actor_id, note truncated to 500), then writes a lead_activities note explicitly saying notification is dry-run (next desk would be notified, no email/SMS sent); returns success/error array. Weaknesses to improve on: trail + note inserts are not in one transaction, no compare-and-swap on stage.
- DeleteApprovalService — copy this too: state-guarded transitions (decide only WHERE status = pending; reject uses UPDATE ... AND status='pending' plus rowCount), UNIQUE(entity_type, entity_id, status, tenant_id) so only one pending request per entity, reviewer + notes + IP captured.
- ExpenseApprovalService shows amount-tier routing as an idea (<=5000 auto, <=25000 manager, <=100000 director, else CFO) but approve collapses to single-step because expenses lacks needed columns — tiers not persisted as snapshot columns are fiction. Disbursement persists its band on the request at submission (5.3).
- Booking maker-checker (BookingLifecycleController::approveBooking) contributes audit-field shape (approved_by, approved_at, approval_notes, booking_status_history row) but enforces no maker != checker; copy fields, not laxness.
- AuditTrailService::log(action, entityType, entityId, oldValues, newValues, description, severity) writes audit_logs (plural, canonical) with tenant trait, IP, user-agent, session. Every disbursement transition must log there inside the same DB transaction as the state change (stricter than WorkflowEngineService).
- Roles (docs/ai-team/ORG_STRUCTURE.md): super_admin and admin both pass AdminController::requireAdmin. Finance: cfo, finance_director, finance_head, finance_manager, senior_accountant, accountant, CA. Construction: construction_director, project_manager, site engineers via designation employee_site_engineer. Route access is not approval authority: service must check role AND user_id distinctness. Maker problem: a pure employee-portal site engineer cannot use an /admin route (requireAdmin). v1 assumption (D2): makers hold admin-portal project_manager / construction_director accounts; employee-portal verify endpoint is a later owner decision.

## 3. Workflow overview

Physical milestone (construction_progress row with photo)
 -> maker submits disbursement request (system creates the payment schedule line: gross claim, server-computed retention/TDS, net payable, due_date)
 -> site verification (photo hash + geo captured; duplicate-milestone and ceiling guards run)
 -> checker-1 approval (finance)
 -> checker-2 / final approval (only above owner-set threshold; band snapshot)
 -> approved_for_payment (queued for bank)
 -> finance pays in the bank portal (outside this system)
 -> release recording (UTR + mode + bank account) in one transaction, with mirrors to contractor_bills and/or vendor_payments
 -> closed. Any step may return_for_correction (cycle increments on resubmit) or reject (terminal for that cycle). Every transition appends one row to disbursement_transitions and one audit_logs entry. GET never mutates; every POST is CSRF-validated; every query is tenant-scoped via ServiceTenantTrait.

## 4. State machine (DepartmentHandoffService pattern, hardened)

Authoritative state lives on disbursement_requests.status. The transitions table is the append-only trail; current status must always equal the latest transition row to_status (reconciliation query in Phase A register). Transitions are a const map in the service (mirroring const STAGES):

  submitted            -> verified | returned | rejected | cancelled
  verified             -> pending_checker1 | returned | rejected
  pending_checker1     -> pending_checker2 (Band B/C) | approved_for_payment (Band A) | returned | rejected
  pending_checker2     -> approved_for_payment | returned | rejected
  approved_for_payment -> released | cancelled
  returned             -> submitted        (resubmit = new cycle, amount may change)
  released             -> (terminal)
  rejected, cancelled  -> (terminal)

Rules that make it safe (server-side guards, not UI hints):
- Compare-and-swap: every transition is UPDATE ... SET status = new WHERE id = ? AND tenant_id = ? AND status = expected_from AND current_step = expected_step. rowCount must be 1, else the whole transaction rolls back and the caller gets already-processed.
- Role allowlist per transition from the acting user session role, and maker != checker1 != checker2 != final approver enforced by user_id on every approval (even super_admin cannot approve own submission; no super_admin bypass in the disbursement service).
- Amounts immutable once verified. Changing gross/retention/TDS/net requires return then resubmit as a new cycle. No in-place editing of approved requests.
- Rejection requires a note (server-side minimum length); return requires a note stating what to correct.
- Cancellation only before approval, by maker or checker-1, with note. After approved_for_payment there is no cancel in v1.

## 5. Data design (exact new tables/columns, with rationale)

All new tables: tenant_id INT UNSIGNED NOT NULL with index, timestamps, ENGINE=InnoDB utf8mb4, PDO ? placeholders only. Migrations idempotent information_schema-guarded scripts in the style of scripts/migrate_construction_photo.php, applied only on explicit owner order. No migration is run by this design round.

### 5.1 disbursement_requests (payment schedule + approval state, one row per disbursement)

Columns:
- id BIGINT UNSIGNED AUTO_INCREMENT PK
- tenant_id INT UNSIGNED NOT NULL
- disbursement_ref VARCHAR(40) NOT NULL  (e.g. DISB-2026-000123, server generated)
- idempotency_key CHAR(64) NOT NULL  (sha256 of tenant|actor|progress_id|cycle|gross)
- request_cycle INT NOT NULL DEFAULT 1  (increments in place on resubmit after return; transitions table preserves history)
- construction_progress_id BIGINT UNSIGNED NULL  (milestone evidence row)
- work_order_id INT NULL  (contract vehicle: amount ceiling, retention/TDS pcts)
- contractor_bill_id INT NULL  (linked RA bill when money-out mirrors it)
- vendor_id INT NULL  (payee when vendor_payments mirror is used)
- colony_id INT NOT NULL
- plot_id INT NULL
- project_id INT NULL  (optional, only if a project is ever linked)
- booking_payment_schedule_id BIGINT NULL  (optional traceability only, money-in counterpart; no v1 behaviour, D7)
- stage VARCHAR(50) NOT NULL  (snapshot of progress.stage at submission)
- progress_pct_snapshot DECIMAL(5,2) NULL
- gross_amount DECIMAL(15,2) NOT NULL  (maker claim; server validates ceiling)
- retention_amount DECIMAL(15,2) NOT NULL DEFAULT 0  (server-computed from WO pct)
- tds_amount DECIMAL(15,2) NOT NULL DEFAULT 0  (server-computed from WO pct)
- other_deductions_amount DECIMAL(15,2) NOT NULL DEFAULT 0
- net_payable_amount DECIMAL(15,2) NOT NULL  (gross - retention - tds - other)
- currency CHAR(3) NOT NULL DEFAULT INR
- due_date DATE NULL  (verified_at + payment_terms_days snapshot)
- payment_terms_days INT NULL  (snapshot; source WO/vendor terms, D5)
- payee_name VARCHAR(255) NOT NULL  (snapshot at submission)
- payee_pan VARCHAR(20) NULL, payee_gstin VARCHAR(30) NULL  (snapshots, display-masked)
- threshold_band VARCHAR(20) NOT NULL  (snapshot at submission, see 5.3)
- required_checker2 TINYINT(1) NOT NULL DEFAULT 0
- status ENUM(submitted, verified, pending_checker1, pending_checker2, approved_for_payment, returned, rejected, cancelled, released) NOT NULL
- current_step TINYINT NOT NULL DEFAULT 1
- requested_by INT NOT NULL, requested_at DATETIME NULL
- verified_by INT NULL, verified_at DATETIME NULL  (maker/site verifier)
- checker1_by INT NULL, checker1_at DATETIME NULL, checker1_note VARCHAR(1000) NULL
- checker2_by INT NULL, checker2_at DATETIME NULL, checker2_note VARCHAR(1000) NULL
- final_by INT NULL, final_at DATETIME NULL, final_note VARCHAR(1000) NULL
- return_reason VARCHAR(1000) NULL, rejection_reason VARCHAR(1000) NULL
- evidence_photo_path VARCHAR(500) NULL  (snapshot of progress.photo_path)
- evidence_photo_sha256 CHAR(64) NULL  (hash of file bytes at verification)
- geo_lat DECIMAL(10,8) NULL, geo_lng DECIMAL(11,8) NULL, geo_accuracy_m DECIMAL(8,1) NULL, geo_distance_m DECIMAL(10,1) NULL, geo_note VARCHAR(500) NULL
- measurement_ref VARCHAR(100) NULL  (mirrors contractor_bills.measurement_ref)
- notes TEXT NULL
- created_at / updated_at timestamps

Indexes/uniques:
- UNIQUE KEY uk_disb_ref (tenant_id, disbursement_ref)
- UNIQUE KEY uk_disb_idem (tenant_id, idempotency_key)
- UNIQUE KEY uk_disb_bill (tenant_id, contractor_bill_id) — one disbursement per RA bill; NULLs exempt by MySQL semantics. Resubmit reuses the same row (cycle increment), preserving this guarantee.
- Duplicate-milestone guard: application guard + DB backstop. Service refuses a second non-terminal, non-rejected disbursement for the same construction_progress_id in the same tenant (checked inside the submit transaction). A generated-column unique on an active_progress_id was considered and rejected for v1 complexity; implementer must prove the guard under concurrent submits (SELECT ... FOR UPDATE on the progress row inside the transaction).
- KEY (tenant_id, status), KEY (tenant_id, colony_id), KEY (tenant_id, work_order_id), KEY (tenant_id, requested_by), KEY (tenant_id, due_date), KEY (tenant_id, construction_progress_id)
- FKs only after Phase A live probe confirms matching column types: construction_progress_id -> construction_progress(id) ON DELETE RESTRICT, work_order_id -> construction_work_orders(id) RESTRICT, colony_id -> colonies(id) RESTRICT, plot_id -> plots(id) RESTRICT, vendor_id -> vendors(id) SET NULL.

Rationale vs existing tables: booking_payment_schedules is receivables (2.3); contractor_bills lacks evidence links, approver columns, geo/photo snapshot and idempotency; vendor_payments is a ledger of payments already made, with no pre-payment approval state or milestone link. A new core table is justified; the existing two become downstream mirrors written once, at release time (5.4).

Also required (small, targeted):
- ALTER contractor_bills ADD UNIQUE KEY uk_cb_billno (tenant_id, work_order_id, bill_number) — after a live duplicate check; if duplicates exist, owner decides cleanup first. Kills double-entered RA bills (2.4).
- ALTER contractor_bills ADD COLUMN disbursement_id BIGINT UNSIGNED NULL (optional back-link; only if Phase A probe shows it is safe). vendor_payments gets no new columns in v1; the link is stored on disbursement_releases.vendor_payment_id.

### 5.2 disbursement_transitions (append-only trail, mirrors department_handoffs)

- id BIGINT UNSIGNED AUTO_INCREMENT PK
- tenant_id INT UNSIGNED NOT NULL
- disbursement_id BIGINT UNSIGNED NOT NULL (FK disbursement_requests RESTRICT)
- from_status VARCHAR(40) NULL, to_status VARCHAR(40) NOT NULL
- action VARCHAR(40) NOT NULL — submit, verify, checker1_approve, checker2_approve, final_approve, return, reject, cancel, record_release, release_failed, dry_run_notification
- actor_id INT NOT NULL, actor_role VARCHAR(50) NULL
- note VARCHAR(1000) NULL (handoff truncates to 500; money notes get 1000, server-side)
- ip_address VARCHAR(45) NULL
- created_at timestamp
- KEY (disbursement_id), KEY (tenant_id, actor_id)
No UPDATE/DELETE path in application code. Phase C dry-run notifications are recorded here as action dry_run_notification with from_status = to_status = current status (no state change), exactly like the handoff lead_activities note.

### 5.3 Thresholds and roles (proposal — every number needs owner ratification, D1)

Bands evaluated on net_payable_amount at submission and snapshotted into threshold_band + required_checker2 so later config edits never alter in-flight requests. Threshold values live in service_configs (group disbursement_thresholds) read at submission, never hard-coded numbers scattered in the service.

Proposed v1 bands (INR; deliberately conservative; no auto-approval at any amount, unlike ExpenseApprovalService):
- Band A, net <= 100000: verify (site / project_manager / construction_director) + checker-1 (finance_manager, senior_accountant, accountant, finance_head, cfo, admin, super_admin by role allowlist; distinct user_id mandatory). Two distinct people minimum.
- Band B, 100001 to 500000: Band A + checker-2 (finance_head, cfo, finance_director). Three distinct people minimum.
- Band C, above 500000, and any amount where a geo override was used (section 6): Band B + final approver (cfo or super_admin per D1), plus mandatory geo/photo evidence (no override path). Four distinct people.
- Releaser (records bank UTR after payment): accountant / finance_manager / senior_accountant; must differ from maker and from final approver; may equal checker-1 only if owner explicitly relaxes this (D9). Recommendation: keep releaser != checker-1 in v1.
Cumulative guards (evaluated at verification AND again at final approval, inside the transition transaction):
- Per work order: SUM(gross of requests in verified..released) + this gross must be <= contract_amount. Over-ceiling = hard block, no override in v1.
- Per work order progress tie: cumulative gross billed % must not exceed latest verified progress_pct for the linked evidence (+0 tolerance default; tolerance is owner config, D6). If no work order is linked, tie against construction_progress.estimated_cost for the plot instead (owner confirms governing ceiling when both exist, D2).
- Retention/TDS recomputed server-side from construction_work_orders retention_pct / tds_pct (defaults 5 / 1 today). Client-submitted retention/TDS ignored (recomputed and compared; mismatch = error to maker). Rounding half-up to 2dp per component, net = gross - components — same arithmetic as WorkOrderService::submitBill so migrated bills reconcile.

### 5.4 disbursement_releases (recorded bank payment; immutable once successful)

- id BIGINT UNSIGNED AUTO_INCREMENT PK
- tenant_id INT UNSIGNED NOT NULL
- disbursement_id BIGINT UNSIGNED NOT NULL
- attempt_no INT NOT NULL DEFAULT 1
- amount DECIMAL(15,2) NOT NULL  (must equal request net_payable_amount; v1 no partial releases, D4)
- payment_mode ENUM(cash, cheque, rtgs, neft, upi, dd) NOT NULL (mirrors vendor_payments)
- bank_account_id INT NULL (FK bank_accounts SET NULL)
- transaction_ref VARCHAR(100) NOT NULL  (bank UTR/reference entered by releaser)
- released_by INT NOT NULL, released_at DATETIME NOT NULL
- status ENUM(recorded, failed) NOT NULL DEFAULT recorded
- failure_reason VARCHAR(500) NULL
- vendor_payment_id INT NULL (FK vendor_payments SET NULL) — mirror written in same transaction
- created_at / updated_at
Uniques:
- UNIQUE KEY uk_rel_disb_attempt (tenant_id, disbursement_id, attempt_no)
- UNIQUE KEY uk_rel_txnref (tenant_id, transaction_ref) over recorded rows. Implementation: failed attempts store transaction_ref prefixed FAILED- (service-generated), so a real UTR never collides with a failed attempt. Recording a duplicate UTR fails deterministically; service catches it and returns the existing release as the idempotent result.
- KEY (tenant_id, released_at), KEY (tenant_id, vendor_payment_id)
A recorded release is never edited or deleted by the application. A wrong UTR needs a superseding attempt approved by checker-2 (expected near-zero volume; if owner wants a correction path it is a separate signed change, D4).

### 5.5 What is deliberately NOT added

No new columns on construction_progress in v1 (photo_path already exists; geo/photo-hash evidence is snapshotted onto the disbursement at verification, so historical progress rows stay untouched and customer-facing reads do not change). No changes to booking_payment_schedules. No workflow_instances dependency. No disbursement columns on vendors. If Phase A shows geo columns were added to construction_progress by a later migration, the snapshot source switches to them and this section is amended in the PR.

## 6. Fraud safeguards (each maps to a guard above; all server-side)

1. Photo required and bound: verification blocked unless linked construction_progress row has photo_path NOT NULL and the file exists at verification time. SHA-256 of file bytes snapshotted; same hash on a different milestone for the same colony = hard block in v1 (owner may downgrade to checker-2 override, D6). Same-photo reuse across plots is the cheapest milestone fraud, so it blocks by default.
2. Geo note: lat/lng/accuracy captured at verification (device/browser, never typed freehand), distance computed to colony/project centroid (projects latitude/longitude where linked; colonies geo columns if Phase A probe confirms them). Distance over owner tolerance (proposed 500 m, D6) forces Band C and requires geo_note from checker-2. No coordinates = hard block for Band B/C, checker-2 override note required for Band A. Geo is a fraud signal, not proof — UI copy must say so.
3. Duplicate-milestone guard: one live disbursement per construction_progress_id (5.1), stage order monotonic per plot using controller stage list (foundation .. completed), progress_pct must not regress below last verified milestone for that plot, resubmission after return increments request_cycle rather than creating a parallel request.
4. Ceiling guards: cumulative vs contract_amount and vs verified progress % (5.3), re-checked at final approval inside the transaction (TOCTOU-safe).
5. Maker/checker segregation by user_id, role allowlists per band, no super_admin bypass, releaser segregation (5.3).
6. Server-computed money: gross is the only client money input; retention, TDS, deductions and net recomputed. Amount lock after verification (4).
7. Bill identity: contractor_bills bill_number unique per work order (5.1); transaction_ref unique per tenant (5.4); idempotency_key unique (5.1).
8. Payee integrity: if vendor_id linked, vendors.kyc_status must be verified (VendorService vocabulary) before verification passes; payee name/PAN/GSTIN snapshotted so later vendor edits cannot rewrite history. For text-only work-order payees (no vendor row), PAN/GSTIN snapshots mandatory for Band B/C (owner may require vendor linkage outright, D3).
9. Audit: transitions trail + audit_logs row per transition, IP captured, append-only (5.2). Any direct DB edit breaks the reconciliation (current status vs latest transition) and is detectable.
10. Surface reduction: existing WorkOrderController billDisburse currently allows paying a merely submitted bill (2.4). Until Phase B ships, that endpoint is the largest single fraud hole in this flow. Pre-condition recommendation (separate small owner-approved hardening, D8): require status = approved, rowCount check, tenant-scope WorkOrderService, or disable the route. This design does not bless current behaviour by linking to it.

## 7. Idempotency, failure and rollback handling

- Form submission: submit form carries a one-time idempotency_key (server issued with the form, CSRF-bound). Double-click, back-button resubmit and network retry hit uk_disb_idem and return the existing request ref instead of creating a duplicate. Service also derives the key server-side as sha256(tenant|actor|progress_id|cycle|gross); keep the unique key regardless of which source wins at implementation.
- Transitions: compare-and-swap UPDATE (4) plus rowCount check. Retried checker POST after success returns already-processed with current state; it can never double-advance.
- Release recording: releaser enters UTR -> service starts transaction -> re-checks status = approved_for_payment and amount = net_payable -> inserts disbursement_releases attempt -> inserts vendor_payments mirror (status paid, vendor snapshot, transaction_ref, bank_account_id, bill link) when vendor_id set -> updates contractor_bills (paid_amount = paid_amount + amount; status paid only when cumulative paid reaches net_payable_amount; payment_ref, paid_at) when contractor_bill_id set -> updates request to released -> appends transition + audit -> COMMIT. Any failure rolls back everything: request stays approved_for_payment and release can be re-recorded safely (failed attempt rows kept, attempt_no increments).
- Bank-side failure discovered after recording: recorded rows are immutable (5.4). Correction path is a superseding attempt requiring checker-2 approval and a note, with vendor mirror compensated by a reversing vendor_payments row — only if owner orders that complexity (D4). v1 default: recorded releases never auto-reversed; finance corrects in bank/ledger and flags the disbursement for manual reconciliation (Phase A register shows it).
- Process death between bank payment (outside system) and recording: request sits in approved_for_payment; the ageing list in the register (Phase A) is the detection mechanism. System never auto-records a release.
- Notification failure (Phase C): dry-run note append is best-effort inside the same transaction as the transition for in-app notes; no external send exists to fail. Live sending, if ever ordered, must be an outbox-style follow-up, never inside the money transaction.

## 8. Audit trail

Per transition, atomically: (a) disbursement_transitions row (actor, role, IP, note, from/to, action), (b) AuditTrailService::log with old/new status and amount snapshot, (c) flash message to actor. Register (Phase A) and detail page (Phase B) render the trail read-only. audit_logs remains cross-system compliance copy; disbursement_transitions is per-request truth. Retention is financial-record retention (owner/CA states years, D10); application code gets no delete path for either table.

## 9. Phased build order

### Phase A — read-only register (no money writes, no migration)
1. Live schema re-probe (2.1): temporary read-only script in style of scripts/_tmp_r10_probe.php printing SHOW COLUMNS + COUNT(*) for construction_progress, construction_projects, projects, construction_work_orders, contractor_bills, vendor_payments, booking_payment_schedules, vendors, approvals, workflow_definitions/steps/instances, department_handoffs, audit_logs; script deleted after capture, output pasted into the PR. Probe also settles: colonies geo columns, approvals real columns, duplicate contractor_bills bill_numbers, live row counts for zero-drift baseline.
2. Read-only admin register /admin/construction/disbursement-register (requireAdmin, GET only): joins progress evidence to work orders, RA bills and vendor payments per colony; sections: verified milestones with no bill, bills with no progress evidence, bills whose cumulative gross exceeds contract or verified progress %, approved RA bills not yet paid (ageing), photo-less progress rows. Pure SELECTs, tenant-scoped, escaped output. No new tables.
3. Owner decision gate D8 on existing billDisburse hole (recommend hardening or disabling that route before Phase B, as its own small change).

### Phase B — dual-approval workflow (writes, money path; owner order required)
1. Idempotent migration: three new tables (5.1, 5.2, 5.4), contractor_bills bill_number unique (after duplicate check), indexes. No data backfill; existing bills stay as-is and can be linked manually by finance.
2. app/Services/DisbursementService.php following DepartmentHandoffService shape (const transitions, currentStatus() from latest transition, success/error guard arrays) hardened per sections 4/7: transaction per transition, compare-and-swap, role + distinct-user checks, ceiling and evidence guards, server-side money recomputation, thresholds from service_configs snapshotted. Uses ServiceTenantTrait; never tenant_id = 1.
3. app/Http/Controllers/Admin/DisbursementController.php (requireAdmin + CSRF on every POST): register/detail, submit-from-progress, verify (photo hash + geo capture), checker queues (Band A/B/C), return/reject, record-release, ageing list. Routes appended in routes/web.php next to construction-progress. Views under app/views/admin/construction/disbursements/ with CSRF hidden fields and escaped output. Menu entry via existing admin menu system.
4. Mirrors at release only (7): contractor_bills accumulation and vendor_payments insert inside release transaction. Existing WorkOrderService paths untouched in Phase B except D8 hardening if ordered.
5. Verification (docs/ai-team/TESTING.md order): php -l every changed file -> vendor/bin/phpstan.bat analyse ([OK] No errors) -> php scripts/verify_agents_log.php -> php testing/master_test_runner.php -> php testing/scan_schema_mismatches.php (TOTAL MISMATCHES: 0) -> DB zero-drift counts/sums on vendor_payments and contractor_bills before/after every probe -> live probes with fresh test_login=2 session, byte counts + needles (register and detail pages; status 200 alone is not proof).
   Probing discipline: exercise submit/verify/approve only against disbursement rows created for the probe, and record-release only in dry-run simulation (service flag exercising all guards and the transaction against a rolled-back transaction, mirrors untouched) unless owner orders a real test release. State every written row count in the change report.

### Phase C — dry-run notifications (no sends)
On each transition append dry_run_notification transition note in handoff style: next desk would be notified (no email/SMS/WhatsApp sent). Optional read-only inbox-by-role views reuse Phase B checker queues. No NotificationService send calls, no cron changes. Live notification channels/templates/consent handling are a separate owner-ordered design.

Explicitly later (not A/B/C): employee-portal maker endpoint, customer money-in linkage behaviour, bank API integration, partial releases, release reversals, WorkflowEngineService instance mirroring.

## 10. Owner decisions required (blockers marked)

- D1 BLOCKER (Phase B): ratify threshold bands in 5.3 (amounts, checker-2 and final-approver roles per band) or supply different numbers. Confirm final approver per band (cfo vs super_admin vs ceo).
  - **Update 2026-12-17 (owner delegation "apne hisaab se dekh lo"):** the 5.3 v1 numbers (Band A ≤ ₹1,00,000 / Band B ≤ ₹5,00,000, no auto-approval) are now seeded in `service_configs` (`database/migrations/seed_disbursement_thresholds_20261217.php`, idempotent) so the governing values are visible and editable without a deploy; in-flight requests keep their submission-time band snapshot. Changing the numbers later is still an owner call — edit the config rows, not the code constants. The later attached-plan suggestion (₹2L/₹10L with auto-approve at Band A) was NOT adopted: this design deliberately rejects auto-approval at any amount (section 5.3), and the owner delegation was to decide from evidence.
- D2 BLOCKER (Phase B): billable unit — work-order RA bill, plot construction milestone, or both linked (recommended: both; progress = evidence, work order = contract ceiling). Confirm makers hold admin-portal accounts for v1.
- D3 BLOCKER (Phase B): payee identity — require vendors.id with kyc_status verified, or allow text payees from work orders with PAN/GSTIN snapshots? Recommended: verified vendor required for Band B/C; text payee Band A only with PAN snapshot.
- D4 BLOCKER (Phase B): partial releases allowed? (recommended: no in v1). Correction path for wrongly recorded UTR (recommended: none automated in v1; manual reconciliation, checker-2 superseding attempt only if ordered).
- D5: retention/TDS percentages ratified per work order (current defaults 5% / 1%; 194C applicability confirmed by CA); payment_terms source for due_date.
- D6: geo tolerance distance and override authority; duplicate photo hash = hard block (recommended) vs checker-2 override; progress-% tolerance (0 proposed).
- D7: customer money-in linkage wanted at all, and if so pure traceability (column predefined in 5.1) or release precondition? Recommended: traceability only.
- D8 PRE-PHASE-B (recommended immediate, independent small change): harden or disable existing WorkOrderService disburse path that can pay a submitted bill, hardcodes tenant_id = 1, overwrites paid_amount (2.4, 6.10).
  - **DONE 2026-12-07 (verified in current code):** `WorkOrderService::disburseBillPayment` now requires status `approved` only, caps at net-payable ceiling in lookup and inside the guarded UPDATE, accumulates `paid_amount` (never overwrites), tenant-scopes every statement, flips to `paid` only at ceiling, and audit-logs. The submitted-bill and tenant-hardcode holes are closed.
- D9: releaser segregation — releaser != checker-1 (recommended v1) or may equal checker-1 in small teams (written relaxation required).
- D10: financial record retention years for transitions/releases/audit copies; Phase C dry-run duration before any live notification design; confirmation bank payment remains manual with UTR recording (no bank API) for v1.

## 11. Risks summary (money path, tenant isolation, fabrication)

- Money path: double payment (uniques + CAS + UTR whitelist), paying unverified work (photo/geo/stage guards), over-billing beyond contract (cumulative ceiling re-checked at final approval), wrong payee/bank change (snapshots + KYC gate). Residual risk stays with human approvers; system records who approved what, it does not make the work true.
- Tenant isolation: every query tenant-scoped via trait/session tenant; known-hardcode in WorkOrderService (tenant_id = 1) must not be copied. Cross-tenant release or approval is a breach, not a display bug.
- Schema drift: schema_current.sql is stale (2.1). FK/unique added against dump assumptions can fail silently (1054/1146/1265/1364 families are documented local hazards). Phase A live probe is a hard gate; migrations additive and idempotent; rollback = drop three new tables + one new unique index (export data first; never drop in production without owner order).
- Fabrication honesty: progress_pct, estimated_cost and photo are claims by site teams. UI must label figures as against verified milestone evidence recorded on date by user, never as certified value. No RERA number, completion % or savings figure may be invented in this flow.
- Scope creep into collections: booking_payment_schedules must not gain disbursement semantics; if D7 traceability ordered it stays a nullable link.

## 12. Implementation file list (future Phase B implementer)

New: app/Services/DisbursementService.php, app/Http/Controllers/Admin/DisbursementController.php, app/views/admin/construction/disbursements/{register,detail,submit,verify,queue}.php, database/migrations/create_disbursement_tables_<date>.php (idempotent), database/migrations/unique_contractor_bill_number_<date>.php, scripts/_tmp_disb_probe.php (Phase A only, deleted after use).
Changed: routes/web.php (append disbursement routes near construction-progress), admin menu definition for register/queues, service_configs seed for disbursement_thresholds (owner values D1).
Untouched by design: booking_payment_schedules, construction_progress schema, WorkflowEngineService, vendor_payments schema, customer constructionTrack.
Conditional (D8 only): app/Services/WorkOrderService.php guards.
