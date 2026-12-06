# Phase 6 — Operations & SaaS functional audit (2026-12-06)

Method: `docs/PAGE_FUNCTIONAL_AUDIT.md`. Owner session `test_login=2` (super_admin).
Programmatic HTTP probe (curl, GET-only): Hub 6 (`hub-operations`)
rendered-sidebar enumeration, then per-URL load + heading/needle +
error-marker checks, main-area content measurement, GET-filter inventory,
and targeted deep GET probes on clean (non-CSRF) filter forms. No writes
submitted anywhere — send-test consoles (WhatsApp/Telegram/SMS test sends),
document generation, template/config saves and dialer actions were
inventoried only. Scope: 46 Hub-6 sidebar entries, all probed HTTP 200 with
zero error markers (Fatal/SQLSTATE/1054/1064/HY093) unless noted.
Bold **WORKS** = deep GET interaction exercised or fix verified live.

## Communication

| Page | URL | Exercised | Verdict |
|---|---|---|---|
| Communication Automation | /admin/communication/automation | Load; automation rules UI | WORKS (load) |
| WhatsApp Webhook | /admin/communication/whatsapp-setup | Load; test-send form inventoried (to/message) — nothing sent | WORKS (load) |
| Telegram Bot | /admin/communication/telegram-setup | Load; test-send form inventoried — nothing sent | WORKS (load) |
| SMS Gateway | /admin/communication/sms-setup | Load; test-send form inventoried — nothing sent | WORKS (load) |
| Email Templates | /admin/communication/email-templates | Load; template list/form | WORKS (load) |
| Automation Logs | /admin/communication/logs | Load; POST filter form inventoried, not submitted | WORKS (load) |
| Push Templates | /admin/push-notifications/templates | Load | WORKS (load) |
| Push Campaigns | /admin/push-notifications/campaigns | Load; 0 campaigns (honest empty) | WORKS (load) |

## SaaS / Multi-Tenant

| Page | URL | Exercised | Verdict |
|---|---|---|---|
| Tenant Dashboard | /admin/tenants/dashboard | Load; tenant counters (1 total) | WORKS (load) |
| Tenant Management | /admin/tenants | Load; `?search=&status=` filter (deep) → 0 matching honest | **WORKS** |
| Billing & Subscriptions | /admin/billing | Load; MRR/subscription cards | WORKS (load) |
| Manage Plans | /admin/billing/plans | Load; 4 plans listed | WORKS (load) |

## Operations

| Page | URL | Exercised | Verdict |
|---|---|---|---|
| Backoffice Dashboard | /admin/backoffice | Load; daily operations counters | WORKS (load) |
| OCR Documents | /admin/ocr | Load; `?q=` search (deep) — **500 fixed** (see below), re-probed HTTP 200 | **WORKS** |
| OCR Templates | /admin/ocr/templates | Load; template list (Aadhaar Card…) | WORKS (load) |

## Reports & Analytics

| Page | URL | Exercised | Verdict |
|---|---|---|---|
| Reports Engine | /admin/reports | Load; report catalogue | WORKS (load) |
| Receivables Aging | /admin/reports/receivables-aging | Load; `?as_of_date=` report (deep) | **WORKS** |
| Payables Aging | /admin/reports/payables-aging | Load; vendor/date params present | WORKS (load) |
| Fund Flow Statement | /admin/reports/fund-flow | Load; `?start_date=&end_date=` report (deep) | **WORKS** |
| Excel Export (.xlsx) | /admin/export/excel/receivables-aging | Load; download endpoint responds (no admin layout by design) | WORKS (load) |
| Analytics Dashboard | /admin/analytics | Load (Commission Analytics) | WORKS (load) |
| Document Generator | /admin/pdfs | Load; generate POST form inventoried, not submitted | WORKS (load) |
| Saved Searches Query | /admin/saved-searches | Load | WORKS (load) |
| Advanced Analytics | /admin/advanced-analytics | Load; property overview aggregates | WORKS (load) |

## Local Services & Directory

| Page | URL | Exercised | Verdict |
|---|---|---|---|
| Service Enquiries | /admin/services | Load; enquiry counters (5 total) | WORKS (load) |
| Services Directory | /admin/directory | Load | WORKS (load) |
| Service Configuration | /admin/service-configs | Load; config labels only (values not inspected/quoted); save not exercised | WORKS (load) |
| Directory Categories | /admin/directory/categories | Load; category form | WORKS (load) |
| Listings Manager | /admin/directory/listings | Load; status filter form inventoried (POST) | WORKS (load) |
| Review Moderation | /admin/directory/reviews | Load; "No reviews yet." (honest empty) | WORKS (load) |
| Jobs | /admin/directory/jobs | Load; job listing rows present | WORKS (load) |
| Material Prices | /admin/directory/materials | Load; material price rows present | WORKS (load) |

## Marketing & Referrals

| Page | URL | Exercised | Verdict |
|---|---|---|---|
| Marketing Strategies | /admin/marketing/strategies | Load; 0 strategies (honest empty) | WORKS (load) |
| Marketplace Manager | /admin/marketing/marketplace | Load; app list shell | WORKS (load) |
| Voice Scheduler | /admin/voice-scheduler | Load; scheduler counters 0; no calls scheduled | WORKS (load) |
| Marketing Campaigns | /admin/marketing-campaigns | Load; campaign form/list | WORKS (load) |
| Property Comparison | /property-comparison | Load; standalone compare tool, 0/4 empty state | WORKS (load) |
| Drip Campaigns | /admin/drip-campaigns | Load; 5 campaigns (4 active) | WORKS (load) |
| Ad Manager | /admin/ads | Load; 3 slots, view totals | WORKS (load) |
| AdSense Settings | /admin/ads/settings | Load; settings form (save not exercised) | WORKS (load) |
| Promotional Offers | /admin/promotional-offers | Load; 7 offers listed, Hindi heading intact (UTF-8 verified at byte level) | WORKS (load) |
| Lead Trash | /admin/leads/trash | Load; `?search=` filter (deep) → 0 deleted leads honest | **WORKS** |
| WhatsApp Templates | /admin/tools/whatsapp-templates | Load; template manager | WORKS (load) |
| Commission Heatmap | /admin/leads/commission-heatmap | Load; top-earners table with rows | WORKS (load) |
| Sustainable Tech | /admin/sustainable | Load; certification/feature counters | WORKS (load) |
| Social Media | /admin/social-media | Load; account-connect UI, status filter inventoried | WORKS (load) |

## Bugs found & fixed during this audit

- **OCR Documents search returned HTTP 500.** `OcrService::listDocuments()`
  built `(original_name LIKE :search OR file_name LIKE :search)` — PDO native
  prepares reject a repeated named placeholder (HY093 at execute, confirmed in
  `php_error.log` with stack trace). Fixed with distinct placeholders
  (`:search` / `:search2`). Re-probed live: `/admin/ocr?q=zzz_no_match` →
  HTTP 200 with the pipeline page rendered.

## Note

- All 46 entries HTTP 200; the only non-HTML response is the Excel export
  download endpoint (by design). No duplicate-destination aliases were found
  in this hub (unlike Hubs 0/3/5).
- Send-test consoles (WhatsApp/Telegram/SMS setup) and the Document
  Generator were load-verified only — no message sent, no document
  generated. Config pages (service-configs, AdSense settings) were
  load-verified without inspecting stored secret values.
- "WORKS (load)" = correct heading/content, no error; submits not exercised.
  Bold **WORKS** = deep GET interaction exercised or fix verified live.
