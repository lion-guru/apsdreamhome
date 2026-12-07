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
| SLA dashboard | SLAController `/admin/crm/sla/dashboard`; stale-lead auto-reassign script `scripts/reassign_stale_leads.php` (dry-run default) + daily fairness cap in SmartLeadAssignmentService |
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
| 1 | Document e-sign customer flow | Admin/mobile e-sign exists per scan; customer-portal sign flow missing. Needs sign-provider/legal validity decision. |
| 2 | Commission dispute workflow | Raise → review → approve/reject → ledger adjustment. Adjustment semantics + comment history need owner spec (money path — careful). Tables (`dispute_timeline` etc.) reportedly exist; verify schema first. |
| 3 | Customer document upload (locker) | Customer-side upload missing. Needs allowed types/sizes (upload security rules) + storage location decision. |
| 4 | Customer OCR submission | Depends on #3. OCR pipeline admin-only today. |
| 5 | Secure document share links | Token design (expiry, revocation) needs spec. |
| 6 | Document categorization/tags | Small enhancement after #3. |
| 7 | Cross-department SLA escalation chain | `crm_sla_*` tables exist; escalation matrix (who at breach+n) needs owner spec. |
| 8 | CTO/COO/CHRO richer dashboards | Basic inline dashboards exist; richer KPI sets need per-role spec. |
| 9 | Visual workflow builder UI | `workflow_definitions/steps/instances` exist; drag-drop designer is a large build — needs spec. |
| 10 | Scheduled workflow triggers | Cron firing of workflow instances; trigger definitions need spec. |
| 11 | True vision AI for property images | No vision model wired (filename inference only). Provider/creds owner-gated. |
| 12 | RAG ingestion UI (verify) + version control | Subagent reports conflict on upload UI existence — verify `/admin/rag` first. Version history/diff/rollback missing. |
| 13 | AI employee task configuration UI | Desk + approval gate exist; assignment-rule configuration needs spec. |
| 14 | Voice STT→LLM→TTS pipeline | Provider credentials stored but unproven; live dialing owner-gated. |
| 15 | AI dynamic pricing | NEVER auto-publish price changes without owner pricing policy + human approval. Needs explicit policy. |
| 16 | AI nurture/drip campaign optimizer | Needs campaign performance data + send-gating policy. |
| 17 | Scheduled code review | Read-only nightly scan feasible later (report-only). |
| 18 | Scheduled executive briefings | Email send owner-gated (SMTP); dry-run report file feasible later. |
| 19 | RERA auto-verification | `colonies.rera_number` sab NULL — legal desk NOC required first (owner-only, AGENTS.md). Code alone cannot fix. |
| 20 | Analytics v2 widget-grid | Owner spec needed: widgets, role mapping, order, refresh model. |
| 21 | Customer complaint categorization/SLA | Tickets exist; complaint-specific categories + resolve-SLA layer is the gap. |
| 22 | Marketing ROI dashboard | Spend data source-of-truth missing (no spend ledger); dashboard after spend capture exists. |
| 23 | Email campaign A/B testing | Drip campaigns exist; A/B split + winner selection missing. Needs open/click tracking plumbing check first. |

## Notes

- Items marked DB-write need explicit owner order per `docs/ai-team/RULES.md`
  (already granted incrementally per phase; confirm per item before writing).
- Money paths (commission adjustments #2, dynamic pricing #15) need extra
  care: read-only preview first, writes only behind explicit approval.
- Duplicate-check before building anything: `docs/ai-team/SYSTEM_MAP.md`.
