# Phase 5 — System & HR functional audit (2026-12-06)

Method: `docs/PAGE_FUNCTIONAL_AUDIT.md`. Owner sessions `test_login=2` (admin)
and `test_login=4` (employee, for `/employee/*` entries). Programmatic HTTP
probe (curl, GET-only): Hub 5 (`hub-control`) rendered-sidebar enumeration,
then per-URL load + heading/needle + error-marker checks, main-area content
measurement, GET-filter inventory, and targeted deep GET probes on clean
(non-CSRF) filter forms. No writes submitted anywhere — settings saves,
key/gateway config, cache/backup actions, dialer sends and AI-run buttons
were inventoried only. Secret/config **values** were never probed or quoted
(presence/labels only). The sidebar Logout entry was deliberately not followed.

Scope: 146 Hub-5 sidebar entries (145 probed + logout skipped). All probed entries HTTP 200, zero error markers
(Fatal/SQLSTATE/1054/1064/HY093) in rendered HTML unless noted. Bold
**WORKS** = deep GET interaction exercised or fix verified live.

## Users & Roles

| Page | URL | Exercised | Verdict |
|---|---|---|---|
| Users Manager | /admin/users | Load; `?search=` no-match → 0 total, `?role=` filter → filtered list (deep) | **WORKS** |
| Role Settings | /admin/roles | Load; pointer stub ("configure via Menu Permissions") | WORKS (load) |
| User Registrations | /admin/features/registrations | Load; funnel counters 0 (honest empty) | WORKS (load) |

## Settings

| Page | URL | Exercised | Verdict |
|---|---|---|---|
| General Settings | /admin/settings | Load (Site Settings tabs) | WORKS (load) |
| SuperAdmin Console | /admin/godmode | Redirects to ERP Overview and renders "Access denied. God Mode requires Super Admin privileges." alert — no console page | ISSUE |
| Activity History Log | /admin/activity-log | Load; real totals (3,793 events, 48 today) | WORKS (load) |
| Email SMTP Settings | /admin/settings/email | Lands on generic Site Settings page (byte-identical to sms/payment); real SMTP page is /admin/settings/email-config | ISSUE |
| SMS Gateway Settings | /admin/settings/sms | Lands on generic Site Settings page; real gateway config is /admin/gateways | ISSUE |
| Payment Gateway Settings | /admin/settings/payment | Lands on generic Site Settings page; real gateway config is /admin/gateways | ISSUE |
| Bulk Import & Export | /admin/bulk-operations | Load; target-table select with row counts; import not exercised | WORKS (load) |
| Webhooks Manager | /admin/webhooks | Load; queue counters 0, endpoint form | WORKS (load) |
| Company Profile Settings | /admin/company/settings | Load; organization form fields | WORKS (load) |
| System Configuration | /admin/system-config | Load; `?search=` GET filter (deep) | **WORKS** |
| API Integrations Engine | /admin/api/integrations | Redirects to API Developers page (duplicate destination) | ISSUE |
| API Developer Sandbox | /admin/api/developers | Load; 0 developers/keys (honest empty) | WORKS (load) |
| API Developer Docs | /admin/api-docs | Load; API documentation rendered | WORKS (load) |
| AI Neural Configurations | /admin/ai_settings | Load; key/model fields present (values not inspected); save not exercised | WORKS (load) |
| Localization & Language | /admin/localization | Load; shows "Localization service is not available" notice (translation DB not initialized) — honest degradation, no error | WORKS (load) |
| Communication Queue | /admin/communication/queue | Load; Test Email/SMS + Process Queue actions NOT exercised | WORKS (load) |
| WhatsApp Configuration | /admin/whatsapp/settings | Load; config form fields (values not quoted); save not exercised | WORKS (load) |
| Bank Gateway Manager | /admin/gateways | Load; Twilio/gateway status cards | WORKS (load) |
| Company Credentials | /admin/company-credentials | Load; 7 credentials counted, expiry notice; values not quoted | WORKS (load) |
| Production Checklist | /admin/production-checklist | Load; 47 checks (9 auto-pass, 8 auto-fail, 30 manual) | WORKS (load) |
| Menu Permissions RBAC | /admin/menu-permissions | Load; full matrix renders — **105,495,164-byte response** (unpaginated server render) | ISSUE (perf) |

## System Admin

| Page | URL | Exercised | Verdict |
|---|---|---|---|
| Security Center Guard | /admin/features/security | Load | WORKS (load) |
| Audit logs Tracker | /admin/audit-log | Load; `?action=` filter → 0 matching of recent events (deep) | **WORKS** |
| System Health Monitor | /admin/system-health | Load; real metrics (DB tables, disk %) | WORKS (load) |
| Database Backup Utility | /admin/backup | Load; backup actions NOT exercised | WORKS (load) |
| Clear Cache Tool | /admin/cache | Load; cache action NOT exercised | WORKS (load) |
| AI Employee Desk | /admin/ai-employee | Load | WORKS (load) |
| Messenger Routing | /admin/messenger | Load; queue/DLQ counters | WORKS (load) |
| Dead Letter Queue | /admin/messenger/dead-letters | Load | WORKS (load) |

## HR & Payroll (incl. employee portal entries)

| Page | URL | Exercised | Verdict |
|---|---|---|---|
| Expense Reimbursement | /admin/expense-reimbursement | Load; `?status=` filter (deep) | **WORKS** |
| Recruitment / ATS | /admin/recruitment | Load; `?search=` filter (deep) | **WORKS** |
| Departments | /admin/hrm/departments | **Was redirecting to HR Settings (leave types); fixed to real Department Management** — re-probed (12 departments) | **WORKS** |
| Payroll Management | /admin/payroll | Load; `?status=` filter (deep) | **WORKS** |
| Performance & Goals | /admin/performance | Load; filter form inventoried | WORKS (load) |
| Designations | /admin/hrm/designations | **Same fix as Departments** — re-probed (75 designations) | **WORKS** |
| Attendance Register | /admin/backoffice/attendance | Load; POST form inventoried, not submitted | WORKS (load) |
| Document Vault | /admin/document-vault | Load; `?verification_status=` filter (deep) | **WORKS** |
| Telecaller Overrides | /admin/telecaller | Load; `?date=` filter (deep) | **WORKS** |
| Training Courses | /admin/training/courses | Load; `?search=` filter (deep) | **WORKS** |
| Manual Calling Desk | /employee/manual-calling | Load (employee session); POST log form not submitted | WORKS (load) |
| Career Management | /admin/careers | Load | WORKS (load) |
| Course Enrollments | /admin/training/enrollments | Load; counters 0 (honest empty) | WORKS (load) |
| Job Applications | /admin/careers/manage | Load; `?search=` filter (deep) | **WORKS** |
| Certificates Issued | /admin/training/certificates | Load | WORKS (load) |
| Training Modules | /admin/training/modules | Load | WORKS (load) |
| Dashboard (employee) | /employee/dashboard | Load (employee session); welcome/check-in/tasks content | WORKS (load) |
| Leave Management | /admin/hrm/leave | Load; `?status=pending` filter (deep) | **WORKS** |
| Finance Dashboard (employee) | /employee/finance-dashboard | Load (employee session) | WORKS (load) |
| Payslips (admin) | /admin/backoffice/payslips | Load; `?month=&year=` filter (deep) — see transient note below | **WORKS** |
| Salary Advances (admin) | /admin/salary/advances | Load; status filter inventoried | WORKS (load) |
| Reports (employee) | /employee/reporting | Load (employee session) | WORKS (load) |
| Department Requests | /admin/department-requests | Load | WORKS (load) |
| Reimbursements (admin) | /admin/salary/reimbursements | Load; counters 0 (honest empty) | WORKS (load) |
| TDS & GST | /employee/self-service/tax-calculator | Load; calculator form (POST) not submitted | WORKS (load) |
| My Requests | /admin/department-requests/my-requests | Load | WORKS (load) |
| Salary Arrears | /admin/salary/arrears/history | Load; filter inventoried | WORKS (load) |
| Sales Dashboard (employee) | /employee/sales-dashboard | Load (employee session) | WORKS (load) |
| F&F Settlements | /admin/fnf/history | Load; filter inventoried | WORKS (load) |
| My Leads | /employee/leads | Load; `?search=` filter (deep, employee session) | **WORKS** |
| F&F Calculator | /admin/fnf/calculator | Load; compute POST not exercised | WORKS (load) |
| Employee Assets | /admin/fnf/assets | Load | WORKS (load) |
| HR Dashboard (employee) | /employee/hr-dashboard | Redirects to generic employee Dashboard (duplicate destination) | ISSUE |
| Gratuity | /admin/gratuity/report | Load | WORKS (load) |
| Shift Roster | /admin/shift-roster/roster | Load; date filters inventoried | WORKS (load) |
| Overtime Requests | /admin/shift-roster/overtime-requests | Load; "No Overtime Requests" (honest empty) | WORKS (load) |
| My Tasks | /employee/tasks | Load (employee session) | WORKS (load) |
| IT Dashboard (employee) | /employee/it-dashboard | Load (employee session) | WORKS (load) |
| Infrastructure | /employee/ops-dashboard | Load (employee session) | WORKS (load) |
| Legal Dashboard | /employee/legal-dashboard | Load; POST review form not submitted | WORKS (load) |
| Land Dashboard | /employee/land-dashboard | Load (employee session) | WORKS (load) |
| Site Surveys | /employee/self-service/surveys | Load; 0 surveys (honest empty) | WORKS (load) |
| Construction Dashboard | /employee/ca-dashboard | Load (employee session) | WORKS (load) |
| Employee Self Service | /employee/self-service | Load (employee session) | WORKS (load) |
| Salary Advances & Loans | /employee/self-service/advances | Load; request form not submitted | WORKS (load) |
| My Expense Claims | /employee/self-service/expenses | Load; 0 claims (honest empty) | WORKS (load) |
| Leave Encashment | /employee/self-service/encashment | Load; policy counters | WORKS (load) |
| My Performance & Goals | /employee/self-service/performance | Load; 0 goals (honest empty) | WORKS (load) |
| Overtime Management | /employee/self-service/overtime | Load; request form not submitted | WORKS (load) |
| My Payslips | /employee/self-service/payslips | Load; "No Payslips Yet" (honest empty) | WORKS (load) |
| My Asset Assignments | /employee/self-service/assets | Load; 0 assets (honest empty) | WORKS (load) |
| My Documents | /employee/self-service/documents | Load; upload form not exercised | WORKS (load) |
| Company Announcements | /employee/self-service/announcements | Load; none posted (honest empty) | WORKS (load) |
| Leave Calendar | /employee/self-service/leave-calendar | Load; calendar rendered | WORKS (load) |
| Shift Swaps | /employee/self-service/shift-swaps | Load; 0 requests (honest empty) | WORKS (load) |
| Helpdesk & Support | /employee/self-service/helpdesk | Load; 0 tickets (honest empty) | WORKS (load) |
| My Grievances | /employee/self-service/grievances | Load; submit form not exercised | WORKS (load) |
| Training & Skills | /employee/self-service/training | Load; 0 courses (honest empty) | WORKS (load) |
| Org Chart | /employee/self-service/org-chart | Load; org structure rendered | WORKS (load) |
| GPS Check-In Monitor | /admin/hrm/check_in_monitor | Load; `?date=` filter inventoried | WORKS (load) |
| Marketing Dashboard (employee) | /employee/marketing-dashboard | Load (employee session) | WORKS (load) |
| GPS Work Zones | /admin/hrm/work-zones | Load; geolocation button present in page source (verified earlier) | WORKS (load) |
| Attendance | /employee/attendance | Load; month filter present, 0 records for test user | WORKS (load) |
| Customer Success | /employee/dashboard-overview | Load (employee session) | WORKS (load) |
| Leaves | /employee/leaves | Load (employee session) | WORKS (load) |
| Payroll | /employee/payroll | Load; "No Salary Records" for test user (honest empty) | WORKS (load) |
| Employee Grievances | /admin/grievances | Load; `?status=` filter (deep) | **WORKS** |
| Performance (employee) | /employee/performance | Load (employee session) | WORKS (load) |
| Documents (employee) | /employee/documents | Load (employee session) | WORKS (load) |
| My Profile | /employee/profile | Load; profile form rendered | WORKS (load) |
| Settings (employee) | /employee/settings | Route wired to EmployeeController@dashboard — renders Dashboard, no settings page exists | ISSUE |
| Logout (employee) | /employee/logout | Deliberately NOT followed (would destroy session) | — (skipped by design) |
| Work Distribution | /admin/work-distribution | Load | WORKS (load) |
| Labour Law Compliance | /admin/labour-law-compliance | Load; counters 0 (honest empty) | WORKS (load) |

## Security

| Page | URL | Exercised | Verdict |
|---|---|---|---|
| 2FA Security | /admin/2fa | Redirects to /user/two-factor; real 2FA setup page renders | WORKS (load) |
| Compliance Scorecard | /admin/compliance-scorecard | Load; recommendation counters | WORKS (load) |

## AI & Technology

| Page | URL | Exercised | Verdict |
|---|---|---|---|
| AI Voice Calling | /admin/voice-calling | Load; provider status cards (stored-config labels only); no call placed | WORKS (load) |
| IoT Smart Property | /admin/iot | Load; 3 devices offline (honest) | WORKS (load) |
| Push Notifications | /admin/push-notifications | Load; 0 subscribers; send not exercised | WORKS (load) |
| Agentic AI | /admin/agentic-ai | Load; agent-trigger buttons NOT exercised | WORKS (load) |
| IVR Flows | /admin/ivr-flows | Load; Default Welcome Flow row present | WORKS (load) |
| Voice Analytics | /admin/voice-analytics | Load; 0 calls window | WORKS (load) |
| Telecalling Dashboard | /admin/telecalling/dashboard | Load; 0 calls (fresh desk) | WORKS (load) |
| Document AI Review | /admin/tools/document-extraction | Load; upload/review POSTs not exercised | WORKS (load) |
| Custom Features | /admin/custom-features | Load | WORKS (load) |
| Neighborhood Analytics | /admin/custom-features/neighborhood | Load; JS-driven ("Loading..." fetch states) not exercised | WORKS (load) |
| Investment Calculator | /admin/custom-features/investment-calculator | Load | WORKS (load) |
| AI System Dashboard | /admin/ai-system | Load | WORKS (load) |
| Lead Qualifier | /admin/ai-system/qualifier | Load; Run Qualifier POST not exercised | WORKS (load) |
| Market Intelligence | /admin/ai-system/market-report | Load; demand analysis renders (budget query executes post-A1-fix; trend deltas +0.0% with no priced bookings in window) | **WORKS** |
| Security Test Suite | /admin/security-test | Load; Run Tests button NOT exercised | WORKS (load) |
| Knowledge Base | /admin/knowledge-base-new | Load; article rows present | WORKS (load) |
| AI Executive Assistant | /admin/ai/executive-assistant | Load | WORKS (load) |
| Smart Registration | /admin/smart-registration | Load; standalone page (no admin sidebar by design) | WORKS (load) |
| AI Calling System | /admin/ai-calling | Redirects to AI Calling Dashboard (designed alias) | WORKS (load) |
| Telephony Health | /admin/ai-calling/dashboard | Load (same dashboard as above) | WORKS (load) |
| SIM Calling | /admin/sim-calling | Load; Asterisk AMI offline honestly reported | WORKS (load) |
| Voice Agents | /admin/voice-agents | Load; 0 calls | WORKS (load) |
| Auto Dialer Cron | /admin/ai-calling/schedule | Load; schedule read-only | WORKS (load) |
| Call Sessions | /admin/ai-calling/sessions | Load; POST filter form inventoried, not submitted | WORKS (load) |
| Extracted Leads | /admin/ai-calling/extracted-leads | Load | WORKS (load) |
| Voice Call Logs | /admin/ai-calling/call-logs | Load; POST filter form inventoried, not submitted | WORKS (load) |
| Telephony Health (JSON) | /admin/ai-calling/health | Load; JSON health payload (endpoint, not a page) | WORKS (load) |
| Auto Dialer | /admin/ai-calling/auto-dialer | Load; 2 scheduled shown; dial NOT triggered | WORKS (load) |
| Call Analytics | /admin/ai-calling/call-analytics | Load; small real aggregates | WORKS (load) |
| AI Command Center | /admin/ai/hub | Load | WORKS (load) |
| AI Insights | /admin/ai-analytics/insights | Load | WORKS (load) |
| AI Management | /admin/ai-management | Load | WORKS (load) |
| AI Integrations | /admin/ai-management/integrations | Load; 0 integrations (honest empty) | WORKS (load) |
| AI Lead Scores | /admin/ai-management/lead-scores | Load | WORKS (load) |
| AI Chatbot Logs | /admin/ai-management/chatbot-logs | Load | WORKS (load) |
| AI Context Memory | /admin/ai-management/context-memory | Load | WORKS (load) |
| AI Usage & Cost | /admin/ai-management/usage-analytics | Load | WORKS (load) |
| AI Morning Brief | /admin/ai-morning-brief | Load (AI Insight Panel present) | WORKS (load) |

## Bugs found & fixed during this audit

- **Departments / Designations sidebar entries landed on the wrong page.**
  `HRMController::departments()`/`designations()` redirected to `/admin/hr/settings`
  (Leave Types page — no department/designation content). Real CRUD pages exist
  at `/admin/departments` + `/admin/designations`. Fixed both redirect targets.
  Re-probed live: departments → Department Management (12 departments),
  designations → Designation Management (75 designations).
- (OCR search 500 is a Phase 6 page — fixed and recorded in
  `docs/PHASE6_OPERATIONS_AUDIT.md`.)

## Note

- **Misdirected sidebar entries (NEEDS-OWNER):** Email SMTP Settings,
  SMS Gateway Settings and Payment Gateway Settings all render the generic
  Site Settings page (routes `settings/email|sms|payment` →
  `SiteSettingsController@index`, byte-identical responses). Correct
  destinations exist: `/admin/settings/email-config` (SMTP) and
  `/admin/gateways` (SMS/payment gateways). Sidebar hrefs live in
  `admin_menu_items` (DB) — owner to repoint entries or route-redirect.
  Same class: API Integrations Engine → API Developers page (duplicate),
  SuperAdmin Console → ERP Overview with an access-denied alert for this
  session, employee HR Dashboard → generic employee Dashboard, and employee
  Settings → Dashboard (route wired to the dashboard method; no employee
  settings page exists).
- **Menu Permissions RBAC renders a 105,495,164-byte HTML response**
  (full permission matrix, unpaginated). Functionally correct; needs
  pagination/virtualization as perf work.
- Role Settings is an intentional pointer stub to Menu Permissions RBAC.
  Localization shows an honest "service is not available" notice.
- Transient during probing: `/admin/backoffice/payslips?month=&year=` returned
  HTTP 500 once due to a concurrent-edit syntax error in
  `DailyOperationsService.php` (parallel actor, fixed upstream within
  minutes; `php -l` clean and deep re-probe HTTP 200 after). The shared log
  also showed a transient `TownshipSecurityService not found` at the same
  time (Phase 1 page; class/namespace on disk are consistent now) —
  re-verify on next Phase 1 pass.
- "WORKS (load)" = correct heading/content, no error; submits not exercised.
  Bold **WORKS** = deep GET interaction exercised or fix verified live.
  Counts above are point-in-time probe values; re-verify before acting.
