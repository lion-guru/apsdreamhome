# Dead / orphan views register

Read-only audit result (2026-12-05). Method: every file in `app/views/**` was checked against
all string references in `app/` (including other views), `routes/`, `scripts/`, `config/`,
`public/`, `testing/`. Dynamic render paths (e.g. `ErrorHandler::render()` building
`errors/{code}.php`, `$map[]` indirection in landing controllers) were accounted for.

**Resolution (2026-12-05): 6 superseded views archived via `git mv` (reversible); 1 genuinely reusable widget wired with live data.** Each one's job is already
done by a live, probed page. Wiring them would create a duplicate surface, not missing
functionality. The earlier "34" figure came from a coarser scan; the current count of views
with zero live references is **7**.

## Truly unreferenced views (7)

| View | Built for | Live successor (HTTP-probed) | Decision |
|---|---|---|---|
| `layouts/admin_header.php` | Old admin shell (sidebar + topbar + notification dropdown) | `layouts/admin.php` — own `toggleNotifications()` / `toggleMessages()` | **Archived** → `_archive/dead_views/admin_header_s1205.php` |
| `layouts/admin_footer.php` | Matching old admin footer | `layouts/admin.php` + `admin.js` | **Archived** → `_archive/dead_views/admin_footer_s1205.php` |
| `components/live_chat_widget.php` | Visitor-side floating live chat | `layouts/chat_widget.php` + `/api/ai/chat` | **Archived** → `_archive/dead_views/live_chat_widget_s1205.php` |
| `components/gamification_widget.php` | Reusable badge + progress bar block | Live data from `RankEvaluationService::getProgress()` | **WIRED** (2026-12-05) into `/admin/mlm-settings/associate-progress` — top associate rank card, real level/sales/team/next-rank |
| `pages/suyoday_colony.php` | Stale duplicate colony SEO page | `/project-locations/suryoday-colony` → 200 | **Archived** → `_archive/dead_views/suyoday_colony_s1205.php` |
| `pages/system/log_security_event.php` | View that wrote security events | `SecurityMiddleware` + `security_events` + `/admin/security-center` | **Archived** → `_archive/dead_views/log_security_event_s1205.php` |
| `properties/user_detail.php` | Old user-side property detail | `/property/{id}`, `/plot/{id}` | **Archived** → `_archive/dead_views/user_detail_s1205.php` |

## Families already resolved in earlier audits (historical)

From `_archive/AGENTS_full_2026-12-01.md` (S690 Q2 mapping, 116 candidates): role dashboards
→ `RoleBasedDashboardController` (`/admin/dashboard/*`), registration wizard → `/register/smart`,
employee portal → `/employee/self-service/*`, IoT desk → `/admin/iot`, widget generator →
`admin/dashboard/customize.php`, rank desk → `/admin/network/ranks`, ESG → `/admin/sustainable`,
reports → `/admin/reports/*`, commission planner → `/admin/commission-plans`, EMI calculator →
`/emi-calculator`, TCPDF receipts → `AgreementPDFService`, Razorpay → `Gateway\RazorpayService`,
API keys → `/admin/api-keys`, document vault → `/admin/document-vault`, cash drawer →
`/admin/finance/cash-drawer`, fraud → `POST /api/fraud/detect`, HR/recruitment →
`/admin/performance`, `/admin/careers/jobs`, privacy → `/privacy`, blog → `/blog`,
user bookings → `/user/bookings`, AI assistant → `/ai-chat`, careers → `/careers`,
property detail → `/property/{id}`.

**The 4 location SEO views were the only genuinely live-needed ones and were restored in S690.**
All six `/project-locations/*` slugs are 200 with real `<h1>`s.

## Scan 2026-12-07 (candidates only — nothing archived)

Static re-scan of all 2,169 view files against the full PHP corpus
(`app/`, `routes/`, `scripts/`, `public/`, `config/`, views included),
matching slash paths, dot-notation (`admin.auctions.index`) and Windows
paths. Result: **86 zero-reference candidates**, of which 29 were then
verified live-by-design on spot-checks (`emails/*` dynamic template
loading, `layouts/chat_widget.php` + all `partials/*` + `_stat_cards`
relative includes — see below), leaving **57 unverified candidates**.
Spot-checks proved the method matters:
`admin/auctions/*` and `admin/drip_campaigns/*` looked orphaned under
slash-only matching but are live via dot-notation renders.

Remaining 86 are **candidates, not verdicts** — several classes are
expected false positives needing per-file checks before any archive:

- `emails/*` (22 files at 2026-12-15 re-count): **verified live-by-design 2026-12-07** - loaded via
  dynamic `{$template}` paths (`EmailTemplateService`, `Communication\EmailService::sendTemplate('welcome'|...|'payment_success')` with CATALOG `payment_success` -> `payment_success.php` at `TemplateService.php:41-44`, invoked at `EmailService.php:376`),
  `EMIAutomationService`). Never archive on substring scans.
- `layouts/chat_widget.php`: **verified live** — included as
  `__DIR__ . '/chat_widget.php'` from `layouts/base.php` (relative include
  misses full-path substrings).
- `layouts/*`, `includes/*`, `admin/partials/*`, `pages/partials/*`:
  **verified live-by-design 2026-12-07** — sibling views include them via
  relative paths (`require __DIR__ . '/../partials/search_bar.php'` etc.
  in banking/commissions/customers/employees/reports views;
  `notification/_stat_cards.php` included by 5 notification views;
  `pages/partials/tool_card.php` + `related_tools.php` included by the
  tools pages). Substring scans keep missing these — always grep the
  basename before judging a partial. (`pages/tools/tool_card.php` is a
  *different* file with no includer found — stays a candidate.)
- `locations/gorakhpur-*.php` + `lucknow-ram-nagri.php` +
  `varanasi-ganga-nagri.php`: colony SEO views — check against the live
  `/project-locations/*` routes restored in S690 before deciding.
- `dashboard/widgets/*`, `crm/*`, `customers/*`, `collections/*` (agent +
  associate), `journal_entries/*`: plausible genuine orphans, but each
  needs the variable-render check (step 1-2 below) plus an HTTP probe of
  its successor route.

No files were moved in this pass (bulk archive >3 files requires
independent second-pass verification per `docs/ai-team/DO_NOT_DELETE.md`).

### Archive pass 2026-12-07 (second pass + successor probes)

Independent second-pass verification (explore subagent, full PHP-reference
tracing incl. variable/concatenated renders) reclassified the 57:
**30 LIVE** (dashboard widgets ×3 via customize.php, collections ×6 via
variable prefix renders, 9 dot-notation admin views, 5 location SEO views
via `$map`, partials/layouts/errors/auctions) and **35 DEAD-CANDIDATE**
with named live successors. All 18 successor routes then HTTP-probed
(200, no broken view) before any move. **36 files archived** to
`_archive/dead_views/2026-12-07/` (git mv, reversible): the 35 verified
dead files (incl. nested `admin/journal_entries/journal_entries/*` set)
— full list in the commit. **Held for owner decision** (intentional-looking
partials): `auth/registration/progress.php`,
`components/language_switcher.php`. Correction 2026-12-15 (A101): no EmailService `payment_confirmation` invocation was found at re-read — the live code is `payment_success` (`EmailService.php:376` via `TemplateService.php:41-44`); the likely confusion source is the `send_payment_confirmation_email` function-name wrapper (`EmailManager.php:317-319` forwarding to `sendPaymentConfirmationEmail()` at `:175`, whose internal template code is `payment_success` at `:177`), and the remaining `payment_confirmation` string at `WhatsAppTemplateController.php:106` is a WhatsApp catalogue entry id, not an email template code.

## Rule for future runs

A zero-reference view is not automatically dead. Before wiring or archiving:
1. grep for `$map[]` / variable-based view names in landing controllers;
2. check dynamic render paths (`ErrorHandler`, `ViewRenderer`);
3. **HTTP-probe the live successor** - a 200 with `View not found` inside the chrome is a break, not a healthy page.

## Candidate registered 2026-12-15 — `team/dashboard.php` (keep in place)

- `app/views/team/dashboard.php` — verified dead-candidate, registration only (no move/delete in this pass; archival needs DO_NOT_DELETE steps 3–6 as its own app-lane change). Blade-style view (`$this->layout(...)` at `:34`, `$this->start(...)` at `:36`/`:40`/`:51`) from a Blade port; the standard renderer includes views inside the controller (`HasViewRendering.php:88` include, `$layout` a string property at `:16`), so those calls have no matching methods there (`app/core/View/View.php:256` `layout($layout)` takes one argument, `:269` exposes `section()`, not `start()`). Reference scan 2026-12-15 over the live trees (`app/ routes/ scripts/ config/ public/ tests/`): only hit is the docs string at `app/Services/Archives/Reports/Phase1CompleteService.php:15`; `routes/router.php` has 0 `team` matches (no legacy dispatch). Live successor: `/admin/team` (`TeamController@index` → `admin/team/index`) — probed 2026-12-15: final URL `http://localhost/apsdreamhome/admin/team`, status 200, 453,651 bytes, needle title `Team Management`. Its script refs were vendored in passing (`:41` chart.umd.js, `:42` d3.min.js, both local) — behaviour if ever wired is unchanged. **Archived 2026-12-15** via `git mv` to `_archive/dead_views/2026-12-15/team-dashboard.php` (DO_NOT_DELETE/archive steps 3–6 executed as their own app-lane change: successor `/admin/team` probed 200 before and after the move, post-move gates in the archive commit).

## Candidate registered 2026-12-15 — `admin/api-docs.php` Swagger view (keep in place)

- `app/views/admin/api-docs.php` — verified unrouted duplicate, registration only (no move/delete in this pass; archival needs DO_NOT_DELETE steps 3–6 as its own app-lane change). The live route `GET /admin/api-docs` is registered to `AdminWorkflowController@apiDocs` at `routes/web.php:3110` (export twin at `:3111`), whose handler renders `admin/api/docs` at `AdminWorkflowController.php:732` with generated spec and HTML — not this Swagger UI view, whose docblock expects `$groups`, `$total` and `$specUrl` from `ApiDocService::getEndpoints()`. The only renderer of this view is `AdminController::apiDocs()` at `AdminController.php:1265` (`render('admin/api-docs')`), and route greps at execution found 0 registrations for it in `routes/web.php` (other than the WorkflowController handler above), `routes/api.php` and legacy `routes/router.php`. Live successor named: `admin/api/docs` — probed 2026-12-15: final URL `http://localhost/apsdreamhome/admin/api-docs`, status 200, 450,529 bytes, needle h1 `API Documentation`. Its Swagger UI refs were vendored in passing (local `swagger-ui.css`/`swagger-ui-bundle.js`) — behaviour if ever wired is unchanged.

## Candidate registered 2026-12-15 — `layouts/header.php.bak2` stale backup (keep in place)

- `app/views/layouts/header.php.bak2` — verified stale backup copy, registration only (no move/delete in this pass; archival needs DO_NOT_DELETE steps 3–6 as its own app-lane change). It is the sole `.bak*` file under `app/views` (glob-verified at registration) and carries gtag loaders at `header.php.bak2:49` (CSP-nonce form) and `:103` (secondary branch, no nonce), matching the live successor `app/views/layouts/header.php` (gtag loaders with nonce at `header.php:60` and `:109`, included by exact path at `app/views/layouts/base.php:260` plus further exact `header.php` includes across `app/`; `base.php:258` includes `active/header.php` for premium pages). Reference scan 2026-12-15 over the live trees (`app/ routes/ scripts/ config/ public/ tests/`): 0 `bak2` matches in every tree (Rule steps 1–2 re-run: no `$map[]`/variable render names it, no dynamic ErrorHandler/ViewRenderer path constructs it, and no variable include builds a `.bak` suffix anywhere); the only `.bak` hit in `app/` is the unrelated log-backup filename construction at `app/Services/SystemLogger.php:299`. Successor named: `layouts/header.php` — keep the backup file in place until an archival change executes steps 3–6.

## Candidate re-verified 2026-12-15 — held partials `auth/registration/progress.php` + `components/language_switcher.php` (keep in place)

- `app/views/auth/registration/progress.php` — still held, registration only (no wiring or archival decision taken; that stays owner decision territory per lines 95–97). Shared wizard progress partial (docblock at `:2`, `$progress` default at `:3`, `$stepLabels` at `:5`, `wizard-progress` markup at `progress.php:12`); sole file in `app/views/auth/registration/`. Re-scan 2026-12-15 (Rule steps 1–2 + DO_NOT_DELETE steps 1–2 over live trees): 0 includers (`auth/registration/progress` slash/dot greps return no live hit). Live alternatives are different files: `auth/smart_register_profile.php:134` carries its own inline progress (`progress-section`/`progressFill` at `:134`/`:140`, page included by `OtpAuthController.php:819`), and `list-property/progress.php` (included by `step1.php:33` through `step8.php:29`) is a different sibling wizard partial — neither includes the auth partial.
- `app/views/components/language_switcher.php` — still held, registration only (no wiring or archival decision taken). Reusable switcher component (usage docblock `:6-8`, `LANG_SWITCHER_LOADED` guard at `language_switcher.php:13`, dropdown/inline/footer variants at `:20`/`:42`/`:50`). Re-scan: 0 path-qualified includers (`components/language_switcher` grep over live trees returns no live hit; no variable include constructs it); the helper `render_language_switcher()` at `TranslationHelper.php:131` is an independent string builder that never includes the component file, and at re-read it has no call sites in `app/` (definition-only at `:124`/`:131`). Live switch UI is inline elsewhere: `components/navigation/desktop_navbar.php:338-339`, `layouts/associate.php:604`, `language/selector.php:26`.

## Candidate registered 2026-12-16 — `team/genealogy.php` zero-reference view (keep in place)

- `app/views/team/genealogy.php` — verified zero-reference, registration only (no move/delete in this pass; archival needs DO_NOT_DELETE steps 3–6 as its own app-lane change). D3 page (title at `team/genealogy.php:2`, includes `../layouts/base.php` at `:3`, `d3.min.js` script at `team/genealogy.php:102`, fetch to `/api/mlm/tree` at `:109`). Reference scan 2026-12-16 over the live trees (`app/ routes/ scripts/ config/ public/ tests/`, Rule steps 1–2 + DO_NOT_DELETE steps 1–2): slash form `team/genealogy` returns 0 in `app/ scripts/ config/ public/ tests/` and in `routes/` only the successor URL string at `routes/web.php:1896` (backup twin at `routes/web.php.backup:81`, same handler); dot form `team.genealogy` returns 0 in `app/` and `routes/`; `render('team/…')` forms return 0 in `app/`; the only `'team/'` strings in `app/` are photo-upload paths at `TeamController.php:68` and `:149` (`app/Http/Controllers/Admin/TeamController.php`, upload directory read at `:65`), not view renders. Dynamic-render exclusion re-checked: `HasViewRendering::render` at `app/Http/Controllers/Traits/HasViewRendering.php:31` normalizes dots at `:49` and builds the path at `:86` with include at `:88`, but every caller literal is covered by the greps above; the variable render in `Admin\PagesController::preview` uses only the six-entry `$viewMap` at `app/Http/Controllers/Admin/PagesController.php:215-222` (all `pages/…` views, none `team/…`) before rendering at `:226`; `FieldCollectionController` variable renders use prefix `agent` or `associate` plus `/collections/…` at `app/Http/Controllers/FieldCollectionController.php:76-78` and `:97-99` only; `$map[]` grep over controllers returns 0. Bounded sample: the views tree holds 2227 php files by count today; the 20-file sample actually checked (`_shared/ai_coach.php`, `front/digital-booking.php` + `digital-document.php` + `digital-success.php`, `universal/quick_call_desk.php`, `core/init.php`, `channel_partner/` x4, `languages/en.php`, `buyer/dashboard.php`, `team/genealogy.php`, `pwa/install_prompt.php`, `async/` x4, `map/index.php`, root `error.php`) has 19 live files with includers re-read at registration (`_shared/ai_coach` at `Front/AiAssistantController.php:18`, `Employee/AiCoachController.php:21`, `Associate/AiCoachController.php:18`, `Agent/AiCoachController.php:18`; the three `front/digital-*` views at `Front/DigitalBookingController.php:63`, `:94`, `:417`; `universal/quick_call_desk` at `Universal/QuickCallController.php:71`; `core/init.php` required by 8 live `app/views/admin/ajax/` views, e.g. `global_search.php:12`; the four `channel_partner` views at `Front/ChannelPartnerController.php:63`, `:127`, `:245`, `:361`; `languages/en.php` loaded at `Utility/LanguageController.php:180`, `:186`, `:238`, `:304`; `buyer/dashboard` at `BuyerController.php:51`, routed at `routes/web.php:4567`; `pwa/install_prompt` at `Tech/PWAController.php:650`; the four `async` views at `Async/AsyncController.php:43`, `:78`, `:106`, `:219`; `map/index` at `MapController.php:48`; root `error.php` via `view('error')` at `MLM/MLMDashboardController.php:287`, `:339`, `:405`), and only `team/genealogy.php` is proved zero-reference. Live successor named: `admin/network/genealogy` — the URL `/team/genealogy` routes to `Admin\NetworkController@genealogy` at `routes/web.php:1896`, whose handler (method at `app/Http/Controllers/Admin/NetworkController.php:129`) renders `admin/network/genealogy` at `NetworkController.php:150`; the other genealogy renders are distinct files (`associate/genealogy` at `MLMTreeController.php:194`, `mlm/genealogy.php` include at `MLMTreeController.php:205`, `admin/mlm/genealogy` at `Admin/MLMController.php:237`). Successor probed 2026-12-16 (fresh `test_login=2` jar, GET-only): final URL `http://localhost/apsdreamhome/admin/network/tree`, status 200, 696,928 bytes, `aps-admin-body` needle present, `Genealogy Report` and `Team Genealogy - APS Dream Home` needles absent — the handler redirects without `associate_id` at `NetworkController.php:135-137` before rendering, so neither genealogy view rendered, and the target `team/genealogy.php` needles never appear. Keep the file in place until an archival change executes steps 3–6.

## Candidate registered 2026-12-16 - `testimonials/index.php` zero-reference view (keep in place)

- `app/views/testimonials/index.php` - verified zero-reference, registration only (no move/delete in this pass; archival needs DO_NOT_DELETE steps 3-6 as its own app-lane change). Target view re-read 2026-12-16: docblock title at `testimonials/index.php:3`, page-title default at `testimonials/index.php:5`, testimonials variable default at `testimonials/index.php:7`. Reference scan 2026-12-16 over the live trees (`app/ routes/ scripts/ config/ public/ tests/`, Rule steps 1-2 + DO_NOT_DELETE steps 1-2): slash form `testimonials/index` over `app/` returns only the distinct `admin/testimonials/index` renders at `Admin/TestimonialsAdminController.php:61` and `:69` and `Admin/TestimonialController.php:34` and `:212`; the same slash form over `routes/ scripts/ config/ public/ tests/` returns 0; the include form naming `testimonials/index.php` over `app/` returns 0; dot form `testimonials.index` over `app/` returns only the successor render below; `$map[]` grep over controllers returns 0. Dynamic-render exclusion re-checked: `HasViewRendering::render` normalizes dots and builds the path before include, but every caller literal is covered by the greps above; the variable render in `Admin\PagesController::preview` uses only the six-entry `$viewMap` (all `pages/` views, none `testimonials/`) before rendering; `FieldCollectionController` variable renders use prefix `agent` or `associate` plus `/collections/` only. Bounded sample: the views tree holds 2227 php files (A125 count, 2026-12-16); the 7-file sample actually checked (`virtual_tour/index.php` + `virtual_tour/ar_furniture.php`, `testimonials/index.php` the target, `partials/_chatbot_icons.php`, `shared/profile.php` + `shared/profile_photo_upload.php`, `performance/dashboard.php`) has 6 live files with includers re-read at registration (`virtual_tour/index` at `Tech/VirtualTourController.php:69`, `virtual_tour/ar_furniture` at `:152`; `partials/_chatbot_icons.php` included at `app/views/auth/admin_login.php:426`; `shared/profile` rendered at `Employee/EmployeeController.php:696` and `Admin/AdminProfileController.php:57`; `shared/profile_photo_upload.php` included at `app/views/user/profile.php:33` and `shared/profile.php:52`; `performance/dashboard` rendered at `app/Http/Controllers/PerformanceController.php:53`), and only the root `testimonials/index.php` is proved zero-reference. Live successor named: `pages/testimonials/index` - the public URL `/testimonials` routes to `Front\TestimonialsController@index` at `routes/web.php:893`, whose handler renders `pages.testimonials.index` at `TestimonialsController.php:88` (page heading `Customer Reviews` at `TestimonialsController.php:90`) into the distinct `app/views/pages/testimonials/index.php`; the distinct `app/views/admin/testimonials/index.php` serves the admin desk and is likewise not this file. Successor probed 2026-12-16 (executor, fresh jar, GET-only): final URL `http://localhost/apsdreamhome/testimonials`, status 200, 204,579 bytes, needle `Customer Reviews` present. Keep the file in place until an archival change executes steps 3-6.

## Candidate registered 2026-12-16 - `events/index.php` + `meetings/schedule.php` zero-reference views (keep in place)

- `app/views/events/index.php` + `app/views/meetings/schedule.php` - verified zero-reference pair, registration only (no move/delete in this pass; archival needs DO_NOT_DELETE steps 3-6 as its own app-lane change). Target views re-read 2026-12-16: `events/index.php:3` page heading (events card, `$page_title` default 'Events'), `meetings/schedule.php:3` docblock title ("Meeting Scheduler View") and `:6` page-title default 'Schedule Meeting'. Reference scan 2026-12-16 over the live trees (`app/ routes/ scripts/ config/ public/ tests/`, Rule steps 1-2 + DO_NOT_DELETE steps 1-2): slash form `events/index` over `app/` returns only the distinct successor render `admin/events/index` at `Admin/EventController.php:24` (routed at `routes/web.php:6030`); slash form `meetings/schedule` hits are only the successor route at `routes/web.php:4531`, the successor render `admin/meetings/schedule` at `Admin/MeetingController.php:21` and successor-URL links at `app/views/admin/meetings/index.php:41` and `:165`; dot forms `events.index` and `meetings.schedule` return 0 in `app/` and `routes/`; `$map[]` grep over controllers returns 0. Dynamic-render exclusion re-checked: `HasViewRendering::render` at `app/Http/Controllers/Traits/HasViewRendering.php:31` normalizes dots at `:49` and builds the path at `:86` with include at `:88`, but every caller literal is covered by the greps above; the variable render in `Admin\PagesController::preview` uses only the six-entry `$viewMap` at `app/Http/Controllers/Admin/PagesController.php:215-222` (all `pages/` views, none `events/` or `meetings/`) before rendering at `:226`; `FieldCollectionController` variable renders use prefix `agent` or `associate` plus `/collections/` only (`:76-78`, `:97-99`). Bounded sample: the views tree holds 2227 php files per the A125 count recorded 2026-12-16; this pair was closed out after three prior drops solely for want of a byte-accurate successor probe, now supplied below. Live successors named: `admin/events/index` - `GET /admin/events/list` routes to `Admin\EventController@index` at `routes/web.php:6030`, rendering `admin/events/index` at `EventController.php:24`; and `admin/meetings/schedule` - `GET /admin/meetings/schedule` routes to `Admin\MeetingController@schedule` at `routes/web.php:4531`, rendering `admin/meetings/schedule` at `MeetingController.php:21`. Successors probed 2026-12-16 (main, fresh `test_login=2` jar, GET-only): events - final URL `http://localhost/apsdreamhome/admin/events/list`, status 200, 420508 bytes, needle `Add Event` x1 + `aps-admin-body` present; meetings - final URL `http://localhost/apsdreamhome/admin/meetings/schedule`, status 200, 422845 bytes, needle `Schedule Meeting` x4 + `aps-admin-body` present. Keep both files in place until an archival change executes steps 3-6.
