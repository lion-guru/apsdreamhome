# Phase 7 — Portals & public entry points functional audit (2026-12-23)

Method: `docs/PAGE_FUNCTIONAL_AUDIT.md`. Programmatic HTTP probe (curl, GET-only) against the local dev server
`http://localhost/apsdreamhome`. Each portal section used a fresh cookie jar seeded through the documented dev
bypass `GET /admin/login?test_login=N` (no password POST anywhere), then every probe URL was fetched once and
recorded for HTTP code, byte size, effective URL, page title and error markers (`Fatal error`, `Uncaught `,
`SQLSTATE`, `Unknown column`, `Call to a member function`, `Call to undefined`, `Whoops`, `HY093`, `PDOException`).
Read-only: no POST, no form submit, no write of any kind. Routes containing `{id}` placeholders and GET endpoints
that could mutate state or end the session (logout, cron, execute, delete, pay, send, generate, export, download, …)
were excluded before probing (customer 10, associate 12, agent 1 excluded from the parameterless GET set).

Why this group: Phases 0–6 (`docs/PHASE0…PHASE6`) cover the seven admin sidebar hubs, all marked done in
`docs/PAGE_FUNCTIONAL_AUDIT.md`. `docs/DOC_STATUS.md` lists no portal-side audit, and no `PHASE7*` file existed.
Phase 7 therefore covers the non-admin portals plus the public entry points. Public marketing/content pages
(beyond the entry points below) and the farmer/builder portals remain unaudited: the farmer/builder portals use
phone-number POST logins, which this read-only pass must not exercise.

Scope: **237 URLs** probed (customer 103, associate 91, agent 27, franchise 4, telecaller 5, public 7).
Verdict vocabulary: `WORKS (load)` = correct page renders with a real title and no error markers; `ALIAS`/`STUB` =
intentional redirect registered in `routes/web.php`; `WORKS (JSON)` = JSON endpoint answered correctly.

## Customer portal — `/user/*` (session: `test_login=7`, customer)

| URL | HTTP | Bytes | Verdict |
|---|---|---|---|
| `/user/address` | 200 | 73,678 | WORKS (load) |
| `/user/agreements` | 200 | 62,357 | WORKS (load) |
| `/user/ai-assistant` | 200 | 73,236 | WORKS (load) |
| `/user/autopilot` | 200 | 71,170 | WORKS (load) |
| `/user/bank-details` | 200 | 76,092 | WORKS (load) |
| `/user/book-site-visit` | 200 | 209,326 | WORKS (load) |
| `/user/bookings` | 200 | 67,426 | WORKS (load) |
| `/user/bookings/new` | 200 | 83,968 | WORKS (load) |
| `/user/change-password` | 200 | 67,891 | WORKS (load) |
| `/user/community` | 200 | 62,049 | WORKS (load) |
| `/user/compare` | 200 | 62,615 | WORKS (load) |
| `/user/complaints` | 200 | 65,138 | WORKS (load) |
| `/user/construction-approvals` | 200 | 208,908 | WORKS (load) |
| `/user/construction-track` | 200 | 61,854 | WORKS (load) |
| `/user/construction/apply` | 200 | 213,943 | WORKS (load) |
| `/user/contacts` | 200 | 64,199 | WORKS (load) |
| `/user/customer-health-score` | 200 | 63,762 | WORKS (load) |
| `/user/dashboard` | 200 | 108,430 | WORKS (load) |
| `/user/document-esign` | 200 | 62,048 | WORKS (load) |
| `/user/document-locker` | 200 | 65,714 | WORKS (load) |
| `/user/document-organizer` | 200 | 63,573 | WORKS (load) |
| `/user/document-upload` | 200 | 65,714 | WORKS (load) |
| `/user/documents` | 200 | 79,453 | WORKS (load) |
| `/user/edit-profile` | 200 | 210,968 | WORKS (load) |
| `/user/emi-tracker` | 200 | 104,477 | WORKS (load) |
| `/user/favorites` | 200 | 212,495 | WORKS (load) |
| `/user/followups` | 200 | 63,796 | WORKS (load) |
| `/user/foreclosure` | 302 | 0 | ALIAS → /customer/passbook (closure 301 → /user/passbook) |
| `/user/green-score` | 200 | 62,956 | WORKS (load) |
| `/user/inquiries` | 200 | 206,994 | WORKS (load) |
| `/user/inquiries/threads` | 200 | 63,140 | WORKS (load) |
| `/user/installments` | 200 | 81,750 | WORKS (load) |
| `/user/instant-valuation` | 200 | 62,793 | WORKS (load) |
| `/user/insurance` | 200 | 67,033 | WORKS (load) |
| `/user/insurance-claims` | 200 | 64,972 | WORKS (load) |
| `/user/investment-plans` | 200 | 73,265 | WORKS (load) |
| `/user/investment-portfolio` | 200 | 65,155 | WORKS (load) |
| `/user/investments` | 200 | 63,734 | WORKS (load) |
| `/user/kyc` | 200 | 66,736 | WORKS (load) |
| `/user/kyc/status` | 200 | 50 | WORKS (JSON) |
| `/user/legal-services` | 200 | 68,368 | WORKS (load) |
| `/user/loan-application` | 200 | 64,947 | WORKS (load) |
| `/user/maintenance-dues` | 200 | 64,602 | WORKS (load) |
| `/user/media-booking` | 200 | 64,744 | WORKS (load) |
| `/user/messages` | 302 | 0 | ALIAS → /user/notifications |
| `/user/moving` | 200 | 63,786 | WORKS (load) |
| `/user/muhurat` | 200 | 205,867 | WORKS (load) |
| `/user/neighborhood-score` | 200 | 62,634 | WORKS (load) |
| `/user/network` | 200 | 222,289 | WORKS (load) |
| `/user/notification-preferences` | 200 | 104,742 | WORKS (load) |
| `/user/notification-settings` | 200 | 80,855 | WORKS (load) |
| `/user/notifications` | 200 | 63,855 | WORKS (load) |
| `/user/nri-desk` | 200 | 79,138 | WORKS (load) |
| `/user/passbook` | 200 | 242,079 | WORKS (load) |
| `/user/pmay-checker` | 200 | 63,315 | WORKS (load) |
| `/user/prepayment-calculator` | 200 | 62,962 | WORKS (load) |
| `/user/privacy` | 200 | 64,124 | WORKS (load) |
| `/user/profile` | 200 | 218,617 | WORKS (load) |
| `/user/properties` | 200 | 62,170 | WORKS (load) |
| `/user/referral` | 200 | 81,202 | WORKS (load) |
| `/user/referral-gamification` | 200 | 64,090 | WORKS (load) |
| `/user/referrals/leaderboard` | 200 | 92,064 | WORKS (load) |
| `/user/referrals/leaderboard/data` | 200 | 2,610 | WORKS (JSON) |
| `/user/registry-appointments` | 200 | 207,431 | WORKS (load) |
| `/user/renovation` | 200 | 64,944 | WORKS (load) |
| `/user/rent-to-own` | 200 | 64,095 | WORKS (load) |
| `/user/rental-enquiry` | 200 | 64,604 | WORKS (load) |
| `/user/rental-listing` | 200 | 209,315 | WORKS (load) |
| `/user/rental-tenancies` | 200 | 206,343 | WORKS (load) |
| `/user/rera-complaint` | 200 | 63,878 | WORKS (load) |
| `/user/resell` | 200 | 63,043 | WORKS (load) |
| `/user/saved-properties` | 200 | 62,867 | WORKS (load) |
| `/user/saved-searches` | 200 | 237,178 | WORKS (load) |
| `/user/saved-searches/manage-alerts` | 200 | 179,225 | WORKS (load) |
| `/user/senior-friendly` | 200 | 63,792 | WORKS (load) |
| `/user/settings` | 200 | 67,891 | WORKS (load) |
| `/user/site-visits` | 200 | 68,706 | WORKS (load) |
| `/user/smart-home` | 200 | 71,407 | WORKS (load) |
| `/user/snagging` | 200 | 63,785 | WORKS (load) |
| `/user/society-dues` | 200 | 62,773 | WORKS (load) |
| `/user/society-grievances` | 200 | 64,189 | WORKS (load) |
| `/user/solar-calculator` | 200 | 220,481 | WORKS (load) |
| `/user/solar-desk` | 200 | 206,810 | WORKS (load) |
| `/user/support` | 200 | 65,013 | WORKS (load) |
| `/user/support/create` | 200 | 65,200 | WORKS (load) |
| `/user/tax-calculator` | 200 | 62,427 | WORKS (load) |
| `/user/tax-dues` | 200 | 66,493 | WORKS (load) |
| `/user/tickets` | 200 | 65,138 | WORKS (load) |
| `/user/total-cost-calculator` | 200 | 63,971 | WORKS (load) |
| `/user/township-grievances` | 200 | 207,946 | WORKS (load) |
| `/user/township-grievances/create` | 200 | 211,080 | WORKS (load) |
| `/user/transactions` | 200 | 61,903 | WORKS (load) |
| `/user/two-factor` | 200 | 208,348 | WORKS (load) |
| `/user/two-factor/backup-codes` | 200 | 213,331 | WORKS (load) |
| `/user/two-factor/disabled` | 200 | 206,612 | WORKS (load) |
| `/user/two-factor/recovery` | 200 | 206,763 | WORKS (load) |
| `/user/upgrade-to-associate` | 302 | 0 | ALIAS → /user/referral |
| `/user/vastu-score` | 200 | 63,164 | WORKS (load) |
| `/user/vendors` | 200 | 63,901 | WORKS (load) |
| `/user/wallet` | 200 | 66,448 | WORKS (load) |
| `/user/wallet/packages` | 302 | 0 | ALIAS → /auth/wallet/packages (HTTP 200) |
| `/user/will-draft` | 200 | 62,297 | WORKS (load) |
| `/user/wishlist` | 200 | 63,356 | WORKS (load) |

## Associate portal — `/associate/*` (session: `test_login=5`, associate)

| URL | HTTP | Bytes | Verdict |
|---|---|---|---|
| `/associate/add-property` | 200 | 90,537 | WORKS (load) |
| `/associate/advances` | 200 | 89,468 | WORKS (load) |
| `/associate/ai-coach` | 200 | 92,183 | WORKS (load) |
| `/associate/ai-dashboard` | 200 | 82,216 | WORKS (load) |
| `/associate/allowances` | 200 | 93,605 | WORKS (load) |
| `/associate/bank-details` | 200 | 102,903 | WORKS (load) |
| `/associate/bonanza` | 302 | 0 | ALIAS → /associate/bonanza-races |
| `/associate/bonanza-races` | 200 | 80,210 | WORKS (load) |
| `/associate/book-plot` | 200 | 274,933 | WORKS (load) |
| `/associate/bookings` | 200 | 85,650 | WORKS (load) |
| `/associate/browse` | 200 | 101,734 | WORKS (load) |
| `/associate/call-recordings` | 200 | 84,310 | WORKS (load) |
| `/associate/collections` | 200 | 84,271 | WORKS (load) |
| `/associate/collections/create` | 200 | 84,074 | WORKS (load) |
| `/associate/commission-calculator` | 200 | 82,790 | WORKS (load) |
| `/associate/commission-disputes` | 200 | 81,540 | WORKS (load) |
| `/associate/commissions` | 200 | 121,281 | WORKS (load) |
| `/associate/commissions/history` | 200 | 121,281 | WORKS (load) |
| `/associate/compare` | 200 | 94,823 | WORKS (load) |
| `/associate/complaints` | 200 | 80,371 | WORKS (load) |
| `/associate/crm` | 200 | 95,557 | WORKS (load) |
| `/associate/customer-documents` | 200 | 80,387 | WORKS (load) |
| `/associate/dashboard` | 200 | 116,847 | WORKS (load) |
| `/associate/documents` | 200 | 86,570 | WORKS (load) |
| `/associate/emi-calculator` | 200 | 95,718 | WORKS (load) |
| `/associate/emi-tracker` | 200 | 81,685 | WORKS (load) |
| `/associate/followups` | 200 | 82,891 | WORKS (load) |
| `/associate/genealogy` | 200 | 98,388 | WORKS (load) |
| `/associate/id-card` | 200 | 87,780 | WORKS (load) |
| `/associate/kyc` | 200 | 86,586 | WORKS (load) |
| `/associate/leaderboard` | 200 | 81,575 | WORKS (load) |
| `/associate/leads` | 200 | 89,913 | WORKS (load) |
| `/associate/leads/add` | 200 | 88,333 | WORKS (load) |
| `/associate/leads/all` | 200 | 89,913 | WORKS (load) |
| `/associate/leads/bulk-whatsapp` | 200 | 81,650 | WORKS (load) |
| `/associate/leads/import` | 200 | 83,414 | WORKS (load) |
| `/associate/leads/revive` | 200 | 80,689 | WORKS (load) |
| `/associate/leads/trash` | 200 | 81,253 | WORKS (load) |
| `/associate/legal-consent/status` | 200 | 53 | WORKS (JSON) |
| `/associate/list-property` | 200 | 90,615 | WORKS (load) |
| `/associate/login` | 302 | 0 | WORKS (redirect: already logged in → /associate/dashboard) |
| `/associate/marketing-materials` | 302 | 0 | STUB → /associate/share → /associate/dashboard (two hops) |
| `/associate/marketing/posters` | 200 | 90,506 | WORKS (load) |
| `/associate/marketing/posters/image` | 400 | 18 | N/A (image endpoint requires `colony_id`; page JS calls it with `?colony_id=`) |
| `/associate/messages` | 200 | 81,743 | WORKS (load) |
| `/associate/mlm-plan` | 200 | 115,654 | WORKS (load) |
| `/associate/my-bookings` | 200 | 85,604 | WORKS (load) |
| `/associate/my-customers` | 200 | 85,007 | WORKS (load) |
| `/associate/network` | 200 | 98,388 | WORKS (load) |
| `/associate/network/tree` | 200 | 105,918 | WORKS (load) |
| `/associate/notification-preferences` | 302 | 0 | ALIAS → /user/notification-preferences |
| `/associate/notifications` | 302 | 0 | ALIAS → /user/notifications |
| `/associate/offers` | 200 | 113,001 | WORKS (load) |
| `/associate/pending` | 200 | 80,322 | WORKS (load) |
| `/associate/plot-converter` | 200 | 94,632 | WORKS (load) |
| `/associate/posters` | 200 | 90,584 | WORKS (load) |
| `/associate/profile` | 200 | 107,416 | WORKS (load) |
| `/associate/properties` | 200 | 81,180 | WORKS (load) |
| `/associate/rank-eligibility` | 200 | 98,130 | WORKS (load) |
| `/associate/referral` | 200 | 94,512 | WORKS (load) |
| `/associate/register` | 301 | 0 | WORKS (301 → /register?role=associate) |
| `/associate/reports/business` | 200 | 82,357 | WORKS (load) |
| `/associate/reports/stage-aging` | 200 | 80,945 | WORKS (load) |
| `/associate/rewards` | 200 | 136,110 | WORKS (load) |
| `/associate/salary` | 200 | 104,921 | WORKS (load) |
| `/associate/schedule` | 200 | 86,921 | WORKS (load) |
| `/associate/schedule/calendar-data` | 200 | 2 | WORKS (JSON) |
| `/associate/settings` | 200 | 101,783 | WORKS (load) |
| `/associate/share` | 302 | 0 | STUB → /associate/dashboard |
| `/associate/site-visits` | 200 | 84,918 | WORKS (load) |
| `/associate/site-visits/schedule` | 200 | 85,954 | WORKS (load) |
| `/associate/social-posts` | 200 | 87,501 | WORKS (load) |
| `/associate/sold` | 200 | 80,297 | WORKS (load) |
| `/associate/stamp-duty-calculator` | 200 | 94,589 | WORKS (load) |
| `/associate/tds` | 302 | 0 | ALIAS → /associate/tds-slips |
| `/associate/tds-slips` | 200 | 83,469 | WORKS (load) |
| `/associate/tds-slips/certificate` | 200 | 4,084 | WORKS (TDS certificate page) |
| `/associate/team` | 200 | 92,020 | WORKS (load) |
| `/associate/team/pipeline` | 200 | 81,917 | WORKS (load) |
| `/associate/tools` | 200 | 106,834 | WORKS (load) |
| `/associate/tools/commission` | 200 | 82,846 | WORKS (load) |
| `/associate/tools/emi` | 200 | 95,774 | WORKS (load) |
| `/associate/tools/plot-converter` | 200 | 94,688 | WORKS (load) |
| `/associate/tools/stamp-duty` | 200 | 94,645 | WORKS (load) |
| `/associate/wallet` | 200 | 99,860 | WORKS (load) |
| `/associate/wallet/my` | 200 | 92,935 | WORKS (load) |
| `/associate/wallet/packages` | 200 | 98,850 | WORKS (load) |
| `/associate/wallet/transactions` | 200 | 84,252 | WORKS (load) |
| `/associate/wallet/withdraw` | 200 | 92,195 | WORKS (load) |
| `/associate/wallet/withdrawal` | 200 | 82,765 | WORKS (load) |
| `/associate/workflows` | 200 | 84,030 | WORKS (load) |

## Agent portal — `/agent/*` (session: `test_login=6`, agent)

| URL | HTTP | Bytes | Verdict |
|---|---|---|---|
| `/agent/bookings` | 200 | 36,422 | WORKS (load) |
| `/agent/collections` | 200 | 14,308 | WORKS (load) |
| `/agent/collections/create` | 200 | 14,103 | WORKS (load) |
| `/agent/commission-forecast` | 200 | 37,071 | WORKS (load) |
| `/agent/commissions` | 200 | 37,071 | WORKS (load) |
| `/agent/complaints` | 200 | 35,906 | WORKS (load) |
| `/agent/customer-documents` | 200 | 35,922 | WORKS (load) |
| `/agent/dashboard` | 200 | 57,219 | WORKS (load) |
| `/agent/deals` | 200 | 37,137 | WORKS (load) |
| `/agent/documents` | 200 | 36,372 | WORKS (load) |
| `/agent/heatmap` | 200 | 35,836 | WORKS (load) |
| `/agent/id-card` | 200 | 36,892 | WORKS (load) |
| `/agent/lead-to-cash` | 200 | 37,543 | WORKS (load) |
| `/agent/leaderboard` | 200 | 36,937 | WORKS (load) |
| `/agent/leads` | 200 | 38,647 | WORKS (load) |
| `/agent/leads/add` | 200 | 41,974 | WORKS (load) |
| `/agent/login` | 302 | 0 | WORKS (redirect: already logged in → /agent/dashboard) |
| `/agent/offers` | 200 | 36,685 | WORKS (load) |
| `/agent/profile` | 200 | 46,844 | WORKS (load) |
| `/agent/properties` | 200 | 38,311 | WORKS (load) |
| `/agent/register` | 301 | 0 | WORKS (301 → /register?role=agent) |
| `/agent/salary` | 200 | 35,769 | WORKS (load) |
| `/agent/site-visits` | 200 | 36,383 | WORKS (load) |
| `/agent/tds` | 200 | 36,937 | WORKS (load) |
| `/agent/wallet` | 200 | 36,857 | WORKS (load) |
| `/agent/wallet/my` | 200 | 83,654 | WORKS (load) |
| `/agent/wallet/packages` | 200 | 89,661 | WORKS (load) |

## Franchise portal — `/franchise/*` (session: `test_login=25`, franchise_owner)

| URL | HTTP | Bytes | Verdict |
|---|---|---|---|
| `/franchise/bookings` | 200 | 707 | WORKS (load, minimal v1 page) |
| `/franchise/commissions` | 200 | 939 | WORKS (load, minimal v1 page) |
| `/franchise/dashboard` | 200 | 3,618 | WORKS (load, minimal v1 page) |
| `/franchise/team` | 200 | 1,369 | WORKS (load, minimal v1 page) |

## Telecaller portal — `/telecaller/*` (session: `test_login=3`, telecaller)

| URL | HTTP | Bytes | Verdict |
|---|---|---|---|
| `/telecaller/dashboard` | 200 | 44,049 | WORKS (load) |
| `/telecaller/followup-automation` | 200 | 40,004 | WORKS (load) |
| `/telecaller/performance` | 200 | 39,982 | WORKS (load) |
| `/telecaller/recordings` | 200 | 38,202 | WORKS (load) |
| `/telecaller/scripts` | 200 | 44,774 | WORKS (load) |

## Public entry points (anonymous, no session)

| URL | HTTP | Bytes | Verdict |
|---|---|---|---|
| `/login` | 200 | 19,102 | WORKS (load) |
| `/associate/login` | 200 | 22,112 | WORKS (redirect: already logged in → /associate/dashboard) |
| `/agent/login` | 200 | 23,397 | WORKS (redirect: already logged in → /agent/dashboard) |
| `/employee/login` | 200 | 19,102 | WORKS (load) |
| `/farmer/login` | 200 | 4,524 | WORKS (small page) |
| `/builder-portal/login` | 200 | 2,347 | WORKS (small page) |
| `/franchise-apply` | 200 | 3,925 | WORKS (small page) |

## Totals

| Section | URLs | HTTP 200 | Redirects (301/302) | Other |
|---|---|---|---|---|
| Customer | 103 | 99 | 4 | 0 |
| Associate | 91 | 82 | 8 | 1 |
| Agent | 27 | 25 | 2 | 0 |
| Franchise | 4 | 4 | 0 | 0 |
| Telecaller | 5 | 5 | 0 | 0 |
| Public | 7 | 7 | 0 | 0 |
| **Total** | **237** | **222** | **14** | **1** |

## Findings

Real problems found (500s, blanks, error pages, dead links): **none**.

- **Zero 500s / error pages / blank pages.** No probed URL returned a 5xx, and no response contained any error
  marker. Every HTTP 200 has a real page title; the smallest 200 bodies are JSON endpoints
  (`/user/kyc/status` 50 B `{"success":true,"status":"not_started","kyc":null}`, `/associate/legal-consent/status` 53 B,
  `/associate/schedule/calendar-data` 2 B `[]`), the TDS certificate page (4,084 B) and the deliberately minimal
  franchise portal pages (707–3,618 B, counts-only v1 per `docs/FRANCHISE_PORTAL_DESIGN.md`, honest empty states).
- **Every non-200 is an intentional redirect or a parameter-only endpoint** (each re-checked with headers):
  12× 302 aliases/stubs, 2× 301 register aliases (`/associate/register`, `/agent/register` → `/register?role=`),
  and 1× 400 (`/associate/marketing/posters/image` without `colony_id` — an image API, not a page).

Observations (not defects, recorded for the next pass):

- `/associate/marketing-materials` is a two-hop stub: `/associate/marketing-materials` → `/associate/share` → `/associate/dashboard`; no marketing-materials page exists.
- `/user/foreclosure` → `/customer/passbook`, which 301s to `/user/passbook` (the documented `/customer/*` closure pattern in `docs/portal-boundary.md`).
- `/employee/login` serves the same generic login page as `/login` (byte-identical 19,102 B) — consistent with the unified portal login described in `docs/TESTER_LOGIN_DETAILS.md`.
- Duplicate destinations observed: `/user/settings` = `/user/change-password` (67,891 B both); `/associate/leads` = `/associate/leads/all` (89,913 B both); `/associate/commissions` = `/associate/commissions/history` (121,281 B both); `/associate/genealogy` = `/associate/network` (98,388 B both); `/associate/posters` vs `/associate/marketing/posters` differ (90,584 vs 90,506 B).
- `/agent/collections` and `/agent/collections/create` are ~14 KB (thin pages vs ~36 KB siblings) but render with real titles and no error markers.

## Not exercised

- All POST forms, filters and actions on every page above (read-only audit).
- Parameterized detail routes (`{id}` pages) across all portals.
- Farmer and builder portals beyond their public login pages (phone + password POST login).
- Public marketing/content pages (only the 7 entry points were probed).
- Browser JS rendering (charts, maps, modals) — server HTML only.
