# Do Not Delete — dynamic-use & paired-change registry

Last updated: 2026-12-20. Purpose: stop accidental deletions of code that
looks unused but is reached dynamically or by string. Permanent guards:
`testing/scan_schema_mismatches.php` (route-target + RBAC↔ENUM checks) and
`scripts/audit_roles.php` (permission/dead-class reports).

## Archive Safety Protocol (mandatory — added after D-050 wrongful archival)

No file/class/view/script may be archived, moved, or deleted unless ALL
steps pass and the evidence is recorded (commit message or DEFECT_REGISTER):

1. **Full-tree reference scan** — search live trees only: `app/`, `routes/`,
   `scripts/`, `config/`, `public/`, `tests/`. Exclude `_archive/`,
   `.history/`, `storage/reports/`, `vendor/`. Search by short class name,
   FQCN string (e.g. `'App\Services\MLM\GenerationBonusEngine'`),
   `ClassName::class`, `new ClassName`, and basename for scripts/views.
   An `app/`-only grep is explicitly NOT evidence — `run_all_crons.php`,
   route strings, and config factories are invocation sites.
2. **Invocation-site check** — explicitly check: `routes/*.php` handler
   strings, `scripts/run_all_crons.php` + every cron script, config
   factories/DI, DB-driven class names (`service_configs`, `ai_agents`,
   commission plans), Messenger handlers, middleware registered by string,
   JS `fetch` URLs for views/JS.
3. **Replacement check** — if the work matters (money, commissions,
   notifications, reports), name the live replacement (file:line) or state
   "feature never used" with evidence. Duplicate scripts: verify the inline
   runner equivalent by task number before archiving the copy.
4. **Single-scanner distrust** — never act on one scanner's zero result
   alone (see SYSTEM_MAP note on `scan_dead_routes.php` false positives).
   Bulk archives (>3 files) require independent second-pass verification
   (another agent, or a differently-scoped grep) before the move.
5. **Reversible move only** — `git mv` to `_archive/<category>/` as a pure
   rename. Never delete first. Archive commits list per-file evidence.
6. **Post-move gates** — `php -l` → PHPStan → schema scan (route-target
   guard) → master suite → integrity. For classes invoked by scripts, also
   a reflection/`class_exists` probe using the caller's exact constructor
   args.
7. **Doubt = keep + register** — dynamic/string/DB-configured/unclear use
   goes into this registry, not the archive. Precedent: D-050 — MLM monthly
   bonus engines were archived on an app/-scoped grep while
   `run_all_crons.php` instantiated them monthly; restored after audit.

## Classes that LOOK dead but are used dynamically

Verify with a fresh grep (including `config/` and string-built names)
before touching any of these categories:

- **Provider classes** (`App\Services\Providers\*`: Exotel/Twilio/Plivo/
  Knowlarity/S3RecordingStorage) — instantiated by voice-provider factories
  from config values, not by `new` at call sites.
- **MLM track engines** (`App\Services\MLM\Track{A,B,C}CommissionService`,
  GenerationBonus/Infinity/Matching/RankPromotion services) - selected by
  commission-plan configuration at runtime.
- **MLM monthly bonus engines** (`GenerationBonusEngine`,
  `InfinityOverrideService`, `MatchingBonusService` in `app/services/MLM/`)
  — instantiated directly by `run_all_crons.php` MONTHLY tasks every month.
  Wrongly archived once on an app/-scoped grep (D-050) and restored; any
  future zero-reference sweep MUST include `scripts/` and FQCN strings.
- **Messenger handlers** (`App\MessageHandler\*`) — framework convention.
- **Middleware registered by string** (bootstrap/router config), e.g.
  CSRF/Error/Maintenance/Throttle middleware classes.
- **`AdminBaseController`** — `routes/router.php` require_once's it on the
  legacy dispatch path; zero subclasses today but load-bearing for that path.
- **Controllers referenced only by route strings** — all of them; the schema
  scan's route guard now fails if a routed class/method disappears.

## Paired-change rules (touch both sides or break auth/data)

- **API token hashing**: issuers (`ApiAuthService` login+refresh,
  `MobileAuthApiController`) store SHA-256; every lookup hashes the
  presented token (`ApiAuthMiddleware`, township/feature/CRM/registry/AI
  assistant controllers). Change storage and lookups together.
- **Tenant filters**: service layer (`tCond` idiom) + controller queries
  move together; tid=1 (platform) sees all by design, tid>1 is filtered.
- **Dashboard routes exist in two lanes** (`routes/web.php` +
  `routes/employee.php`): later registration wins. Change both or neither.
- **New RBAC role** = constant + `$roles` metadata + `users.role` ENUM
  value + QA account (see QA_ACCOUNTS.md). The schema scan enforces the
  ENUM side.

## Dead-class audit verdicts (2026-12-06, category-wise verified)

Kept despite zero production references (audit still lists them):
- **Providers** (`Exotel/Knowlarity/Plivo/TwilioProvider`, `S3RecordingStorage`)
  — factory-instantiated from config (see above).
- **`RegistrationFollowupService`** — referenced by
  `scripts/cron_smart_registration_followup.php`; wired into
  `run_all_crons.php` as a live-only task (D-047) — executes only when the
  owner passes `--live` to the runner (it sends WA/email/SMS).
- **`RoyaltyService`** - previously referenced only by `tests/Unit/Services/SalaryAndRoyaltyTest.php`,
  which was archived 2026-12-20 with the retired PHPUnit layer
  (`_archive/phpunit_tests_2026-12-20/Unit/Services/SalaryAndRoyaltyTest.php`);
  production royalty runs via the separate `MlmRoyaltyService`.
- **`EmailTemplateManager`** — was a dead class *inside* live
  `app/Services/Communication/TemplateService.php` next to the used sibling
  `TemplateService`. Removed 2026-12-06 (240 lines incl. the inert
  `container()` top-level-return guard); sibling verified live. Recoverable
  from git history.

Archived to `_archive/dead_services/` as pure renames after grep showed no
live callers (only syntax/service checklist strings or docs, entries removed):
`PatternLearner`, `PropertyImageTaggingService`,
`RankPromotionNotificationService`, `MapService`, `SEOManagementService`
(no current caller of `resolveRedirect`; `url_redirects` table unused),
`WebhookManager` (documented dead since S467).

## Orphan cron wiring verdicts (2026-12-06, D-047)

38 `scripts/*cron*.php` scripts were never invoked anywhere. Wired into
`run_all_crons.php` DAILY tasks 21–44: read-only/cache scripts run plain;
scripts with a real `--dry-run` receive it unless the runner gets `--live`;
external/money/destructive scripts are skipped unless `--live`. The AI
autodialer runs plain because it is dry-run inside the script unless
`--execute` (the runner never passes it — live dialing stays owner-gated).
Duplicate scripts whose logic already runs inline in the runner were
archived to `_archive/dead_services/`: cron_agent_auto_deactivate,
cron_archive_notifications, cron_dead_letter_monitor,
cron_followup_reminders, cron_investment_maturity, cron_milestone_bonus,
cron_prune_expired_tokens, cron_salary_grants.
Deliberately NOT wired: `cron_lead_assignment.php` (auto-assign policy is
an owner decision), `firebase_sync_cron.php` (external RTDB dependency),
`cron_agent_orchestrator.php` / `cron_agentic_ai.php` (agent tasks already
processed via CronController daily + the AI employee worker; wiring both
would double-run).

## Registered dead scripts — zero live includers, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by two independent scans (explore survey + main-agent
`rg` over the live trees `app/ routes/ scripts/ config/ public/ tests/`,
excluding `_archive/`, `.history/`, `storage/reports/`, `vendor/`): zero
references to either path or basename (`accounting/payments.js`,
`admin/assets/js/script.js`, bare `payments.js`). The only live references
into `app/views/admin/assets/` at all are favicon PNGs
(`app/views/wallet/store.php:11`, `app/views/auth/admin_login.php:23`,
`app/views/agent/layouts/agent.php:21`). No live replacement exists because
neither file is ever served — legacy template demo code whose guarded
plugin inits target ids that exist in no live view.

- `app/views/admin/assets/js/accounting/payments.js` (6,099 bytes) — legacy
  accounting template script (daterangepicker/select2/DataTable inits);
  zero includers.
- `app/views/admin/assets/js/script.js` (9,212 bytes) — Ventura template
  script (select2/datetimepicker/DataTable/summernote inits); zero includers.

Per protocol step 7 both stayed in place until steps 3–6 were executed:
replacement check = never served (zero includers, above); second-pass
verification = the two independent scans above; reversible pure renames
`git mv` to `_archive/dead_js/` on 2026-12-15 (post-move gates in the
archive commit). Recoverable from `_archive/dead_js/` even though git
history also holds them. Do not delete outright.

**Extension 2026-12-15 (main lane, same steps 1–2 evidence):** the remaining
legacy JS siblings in the same tree are likewise zero-includer and stay
in place pending steps 3–6 — re-scan (live trees, PHP includers):
`app/views/admin/assets/js/bootstrap.min.js` (7,648 bytes),
`chart.min.js` (194,890 bytes), `daterangepicker.min.js` (32,914 bytes),
`jquery.min.js` (89,503 bytes, v3.6.0 — the downgrade trap recorded in
D-065/D-066: live layouts load vendored 3.7.1 instead),
`moment.min.js` (51,465 bytes), `popper.min.js` (21,501 bytes), and
`app/views/admin/assets/css/jquery.slimscroll.min.js` (4,739 bytes, a JS
sibling filed in the CSS directory). Basename grep over
`app/ routes/ scripts/ config/ public/ tests/` PHP includers returns 0
for each. Do not delete outright; archive as pure renames only under a
steps 3–6 change.

## Registered dead stylesheets — zero live includers, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` for `admin/assets/css`: zero references to either path. All
live layouts load the public copies instead (`/assets/css/bootstrap.min.css`,
`/assets/css/style.css` — see `app/views/layouts/*.php`). No live replacement
exists because neither legacy file is ever served.

- `app/views/admin/assets/css/bootstrap.min.css` (155,758 bytes, header
  `Bootstrap v4.3.1`) — legacy BS4 stylesheet; zero includers.
- `app/views/admin/assets/css/style.css` (89,298 bytes) — legacy admin theme
  stylesheet; zero includers (public `style.css` is the live one).

Per protocol step 7 both stay in place until steps 3–6 (replacement check,
independent second-pass verification, reversible `git mv` to `_archive/`,
post-move gates) are executed as their own change. Do not delete outright.

## Registered dead stylesheets (extended) — remaining legacy CSS tree, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` for `admin/assets/css`: 0 path-qualified includers in every
live tree (executor re-run). Distinctive-basename hits exist only inside
the legacy tree itself (e.g. `feathericon`, `morris`) or are the live
PUBLIC copies, never the legacy-tree files: `dark-mode.css` loads publicly
at `app/views/layouts/admin.php:114` (`/assets/css/dark-mode.css`, public
copy exists) and `select2.min.css` loads at 7 views from
`/assets/plugins/select2/select2.min.css` (public copy exists) — the
legacy-tree copies below are never loaded. External `@import` lines inside
the tree (`demo.css:1` Google Fonts Roboto, `demo.css:2` FontAwesome 4.7
bootstrapcdn, `style.css:42` Google Fonts Mada) are located and
unverdicted pending this tree's keep-or-archive decision, not live CDN
references. No live replacement exists because none of these files is ever
served.

- `app/views/admin/assets/css/admin-enhancements.css` — zero includers.
- `app/views/admin/assets/css/bootstrap-datetimepicker.min.css` — zero includers.
- `app/views/admin/assets/css/buttons.bootstrap4.min.css` — zero includers.
- `app/views/admin/assets/css/dataTables.bootstrap4.min.css` — zero includers.
- `app/views/admin/assets/css/datatables.min.css` — zero includers.
- `app/views/admin/assets/css/daterangepicker.css` — zero includers.
- `app/views/admin/assets/css/dark-mode.css` — zero includers (public copy at `public/assets/css/dark-mode.css` is the live one).
- `app/views/admin/assets/css/demo.css` — zero includers.
- `app/views/admin/assets/css/feathericon.min.css` — zero includers.
- `app/views/admin/assets/css/font-awesome.min.css` — zero includers.
- `app/views/admin/assets/css/lightgallery.min.css` — zero includers.
- `app/views/admin/assets/css/login.css` — zero includers.
- `app/views/admin/assets/css/modern-ui.css` — zero includers.
- `app/views/admin/assets/css/morris.css` — zero includers.
- `app/views/admin/assets/css/responsive.bootstrap4.min.css` — zero includers.
- `app/views/admin/assets/css/select.bootstrap4.min.css` — zero includers.
- `app/views/admin/assets/css/select2.min.css` — zero includers (public copy at `public/assets/plugins/select2/select2.min.css` is the live one).
- `app/views/admin/assets/css/style-guide.css` — zero includers.
- `app/views/admin/assets/css/template-builder.css` — zero includers.
- `app/views/admin/assets/css/universal-dashboard.css` — zero includers.

Per protocol step 7 all 20 stay in place until steps 3–6 are executed as
their own change. Do not delete outright. (`jquery.slimscroll.min.js` in
the same directory is a JS sibling outside this CSS entry's scope.)

## Registered dead fonts — legacy fonts tree, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` for `admin/assets/fonts`: 0 path-qualified includers in
every live tree (executor re-run). The only references to these files are
internal to the already-registered dead legacy CSS tree:
`feathericon.min.css:1` (`../fonts/feathericon.eot` plus woff/ttf/svg and
`feathericond41d.eot`), `font-awesome.min.css:4`
(`../fonts/fontawesome-webfont3e6e.*` plus `fontawesome-webfontd41d.eot`),
`style.css:48` (`../fonts/MaterialIcons-Regular.eot`, woff at `:51`, ttf
at `:52`; the `:50` woff2 `.html` reference has no file on disk), and
`lightgallery.min.css:1` (`../fonts/lgd641.*`/`lgd41d.eot` references with
no `lg*` file present in the directory) — internal references of
already-dead stylesheets, never live includers. Live layouts load the
public copies instead (e.g. vendored FontAwesome at
`public/assets/fonts/fontawesome/css/all.min.css`, loaded at
`app/views/layouts/admin.php:62`); the legacy-tree font files themselves
are never loaded by a live page. No live replacement exists because none
of these files is ever served.

- `app/views/admin/assets/fonts/feathericon.eot` — zero live includers.
- `app/views/admin/assets/fonts/feathericon.svg` — zero live includers.
- `app/views/admin/assets/fonts/feathericon.ttf` — zero live includers.
- `app/views/admin/assets/fonts/feathericon.woff` — zero live includers.
- `app/views/admin/assets/fonts/feathericond41d.eot` — zero live includers.
- `app/views/admin/assets/fonts/fontawesome-webfont3e6e.eot` — zero live includers.
- `app/views/admin/assets/fonts/fontawesome-webfont3e6e.svg` — zero live includers.
- `app/views/admin/assets/fonts/fontawesome-webfont3e6e.ttf` — zero live includers.
- `app/views/admin/assets/fonts/fontawesome-webfont3e6e.woff` — zero live includers.
- `app/views/admin/assets/fonts/fontawesome-webfontd41d.eot` — zero live includers.
- `app/views/admin/assets/fonts/MaterialIcons-Regular.eot` — zero live includers.
- `app/views/admin/assets/fonts/MaterialIcons-Regular.ttf` — zero live includers.
- `app/views/admin/assets/fonts/MaterialIcons-Regular.woff` — zero live includers.

Per protocol step 7 all 13 stay in place until steps 3–6 are executed as
their own change. Do not delete outright.

## Registered legacy images — img tree split verdict, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` for `admin/assets/img`: the only path-qualified includers
are the three favicon lines — `app/views/wallet/store.php:11`,
`app/views/auth/admin_login.php:21` (moved from the `:23` cited at
`DO_NOT_DELETE.md:131-134` era), `app/views/agent/layouts/agent.php:21` —
all loading `favicon.png`. **Split verdict: `favicon.png` is keep-live and
must never be archived with this tree**; the other 9 files have no
path-qualified live includer (`apslogonew.jpg` live loads all point at the
PUBLIC copy `/assets/images/logo/apslogonew.jpg`, e.g.
`app/views/layouts/base.php:65`, never the legacy-tree copy; distinctive
basenames `restatelg_whiteaps`, `rsadmin`, `avatar-01`, `PLOT.JPG` return
0 in `app/` PHP, and `logo-small` matches only the `.logo-small` CSS class
inside the already-registered dead `admin/assets/css/style.css`). No live
replacement exists for the 9 because none of them is ever served.

- `app/views/admin/assets/img/favicon.png` — **keep-live** (3 includers above).
- `app/views/admin/assets/img/aps.png` — zero live includers.
- `app/views/admin/assets/img/apslogonew.jpg` — zero live includers (public copy live).
- `app/views/admin/assets/img/logo-small.png` — zero live includers.
- `app/views/admin/assets/img/PLOT.JPG` — zero live includers.
- `app/views/admin/assets/img/restatelg_whiteaps.png` — zero live includers.
- `app/views/admin/assets/img/rsadmin.png` — zero live includers.
- `app/views/admin/assets/img/rsadmin1.png` — zero live includers.
- `app/views/admin/assets/img/rsadmin1aps.png` — zero live includers.
- `app/views/admin/assets/img/profiles/avatar-01.png` — zero live includers.

Per protocol step 7 the 9 stay in place until steps 3–6 are executed as
their own change. Do not delete outright, and never archive `favicon.png`
with this tree.

## Registered dead plugin tree — legacy tinymce skins/plugins, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` for `admin/assets/plugins`: 0 path-qualified includers in
every live tree (executor re-run). The tree
(`app/views/admin/assets/plugins/tinymce/`, 40 files by executor glob:
`license.txt`, `plugins/{codesample,emoticons,help,visualblocks}`,
`skins/lightgray/` CSS/fonts/img) contains **no core loader** — glob for
`tinymce*.js` returns 0 files, so there is no `tinymce.min.js` to load even
if a page tried. `tinymce.init` grep over `app/` returns 0, and `tinymce`
matches inside `app/views` are only 5 internal references within the tree
itself (skin CSS/font files). Unlike the dark-mode/select2/apslogonew
cases there is **no public copy** either (glob `public/**/tinymce*`
returns 0) — nothing live to confuse with this tree. No live replacement
exists because none of these files is ever served.

- `app/views/admin/assets/plugins/tinymce/` (40 files: license.txt, plugin
  CSS/GIFs and lightgray skin CSS/fonts/img — no core JS loader) — zero
  live includers.

Per protocol step 7 the tree stays in place until steps 3–6 are executed
as their own change. Do not delete outright.

## Registered unrouted pair — `AdminController::apiDocs()` + Swagger view, KEPT together pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 (executor re-scan): `AdminController::apiDocs()` at
`app/Http/Controllers/Admin/AdminController.php:1256` is the sole renderer
of `app/views/admin/api-docs.php` (`render('admin/api-docs')` at
`AdminController.php:1265`), but it has 0 route registrations — `apiDocs`
greps over `routes/` return only `routes/web.php:3110`
(`AdminWorkflowController@apiDocs`, rendering `admin/api/docs` at
`AdminWorkflowController.php:732`), and the exact handler strings
`AdminController@apiDocs` / `AdminController::apiDocs` return 0 hits in
the live trees (`app/ routes/ scripts/ config/ public/ tests/`; an
unrelated `$apiDocs` variable at `app/Core/ApiDocumentation.php:450-453`
is not a registration). Live successor: `admin/api/docs` — probed
2026-12-15: final URL `http://localhost/apsdreamhome/admin/api-docs`,
status 200, 450,531 bytes, needle h1 `API Documentation`.
`AdminController` itself is LIVE (e.g. `omniSearch` routed at
`routes/web.php:3112`) — only this one method is unrouted. Paired verdict:
never delete or archive the method without the view, nor the view without
the method, outside a steps 3–6 change; both stay in place until then.

## Registered zero-route stub — `Api\ChatController`, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`: `app/Http/Controllers/Api/ChatController.php` (40 lines)
is a comment-only stub — `class ChatController extends BaseController` at
`ChatController.php:9`, `skipCsrfProtection()` returning true at `:11-14`,
and five empty stub methods with comment-only bodies
(`getConversations()` at `ChatController.php:16`,
`getMessages($otherUserId)` at `:21`, `sendMessage()` at `:26`,
`markMessagesRead($otherUserId)` at `:31`, `getUnreadCount()` at `:36`).
Exact FQCN string, `ChatController::class` / `new ChatController`, and
handler strings return 0 live includers in every live tree; the only
`ChatController@` route registrations are the distinct `LiveChatController`
at `routes/web.php:828-836` (live-chat admin, not this class). Generic
method names on other live controllers (e.g. `MobileUserApiController`)
are different classes, not includers of this stub. No live replacement
exists because this stub is never dispatched. Per protocol step 7 it
stays in place until steps 3–6 are executed as their own change; do not
delete outright, and do not confuse it with `LiveChatController`.

## Registered zero-caller service — `Monitoring\RequestService`, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`: `app/Services/Monitoring/RequestService.php` — namespace
at `:3`, `class RequestService` at `RequestService.php:10`, constructor at
`RequestService.php:47-52` wiring `\App\Core\Database::getInstance()`,
`\App\Core\Logger`, `\App\Core\Config\Config::getInstance()` and
`\App\Core\Session`, with `processRequest()` at `:136` — has 0 includers:
exact-name grep over `app/` returns only its own definition at `:10` once
the distinct live `DepartmentRequestService` hits are excluded (definition
`app/Services/DepartmentRequestService.php:18`, includer
`DepartmentRequestController.php:10`/`:29`), `new RequestService` /
`RequestService::class` return 0 in `app/ routes/ scripts/ config/`, and
the word returns 0 in `scripts/ routes/ config/ public/ tests/` (cron
scripts covered via `scripts/`). Prior checklist evidence only:
`AUTONOMOUS_LOG.md:91` (EXPLORE-SUPP) lists `Monitoring\RequestService`
among zero-caller additions — cited as prior evidence, never sole proof.
Per protocol step 7 it stays in place until steps 3–6 are executed as
their own change; do not delete outright, and never archive
`DepartmentRequestService` with this entry — it is a distinct live class.

## Registered zero-caller services — EXPLORE-SUPP remainder, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` (word-boundary short names + FQCN fragments, excluding the
distinct similarly-named live classes noted per item): each class below
returns only its own definition (CommissionEngine additionally its own
internal log lines) and 0 includers in every live tree. Prior checklist
evidence only: `AUTONOMOUS_LOG.md:91` (EXPLORE-SUPP, 2026-12-06) lists
these five among zero-caller additions — cited as prior evidence, never
sole proof (protocol step 4).

- `App\Services\Admin\DashboardService` (`app/Services/Admin/DashboardService.php:14`,
  namespace `:3`) — distinct from `AdminDashboardService`
  (`app/Services/Admin/AdminDashboardService.php:15`) and live
  `AccountingDashboardService` (`app/Services/Accounting/AccountingDashboardService.php:13`,
  instantiated at `app/Services/Accounting/MoneyWorkflowService.php:88`).
- `App\Services\AI\WorkflowEngine` (`app/Services/AI/WorkflowEngine.php:12`,
  namespace `:3`) — distinct from live `WorkflowEngineService`
  (`app/Services/WorkflowEngineService.php:12`, used at
  `app/Http/Controllers/Api/WorkflowController.php:6`/`15` and
  `app/Http/Controllers/Admin/AdminWorkflowController.php:6`/`35`); an
  archived same-namespace copy at `_archive/dead_ai_services/WorkflowEngine.php:3`
  is not the live copy — this entry covers the live `app/` copy only.
- `App\Services\Commission\CommissionEngine` (`app/Services/Commission/CommissionEngine.php:15`,
  namespace `:3`) — distinct from live `HybridCommissionEngine`
  (`app/Services/HybridCommissionEngine.php:29`) and `MLMCommissionEngine`
  (`app/Services/MLM/MLMCommissionEngine.php:34`); its strategies
  (`DirectSaleStrategy`/`InvestmentStrategy`/`SalaryStrategy`/`PayoutStrategy`)
  are instantiated only at `CommissionEngine.php:33-36` — dead-by-transitivity,
  never register them as live.
- `App\Services\PaymentService` (`app/Services/PaymentService.php:9`,
  namespace `:2`) — distinct from `EMIAutoPaymentService` strings at
  `app/Services/Payment/EMIAutoPaymentService.php:71` onward (different class).
- `App\Services\SiteSettings` (`app/Services/SiteSettings.php:7`, namespace
  `:2`) — distinct from `SiteSettingsController`
  (`app/Http/Controllers/Admin/SiteSettingsController.php:6`) and the
  `getSiteSettings()` method at
  `app/Http/Controllers/Api/MobileUserApiController.php:40`.

Per protocol step 7 all five stay in place until steps 3–6 are executed as
their own change. Do not delete outright, and never archive the distinct
live similarly-named classes with this entry.

## Registered test-only service — `I18n\LocalizationService`, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` (plus `testing/` extra check):
`app/Services/I18n/LocalizationService.php` — namespace
`App\Services\I18n` at `:3`, `class LocalizationService` at
`LocalizationService.php:12`, constructor `string $defaultLocale = 'en'`
at `:21` — is referenced ONLY from tests: exact FQCN string
`App\Services\I18n\LocalizationService` at
`tests/deep_system_validator.php:24` (services list, instantiation loop
at `:44`) and `tests/comprehensive_test_runner.php:200` (`class_exists`
loop at `:214`); 0 production includers in `app/ routes/ scripts/
config/ public/`. The tests/ string includers are real references, so it
is test-only-referenced, not dead: never delete or archive outside a
steps 3–6 change that also repoints them. Distinct live classes never to
archive with this entry: `App\Services\Localization\LocalizationService`
(`app/Services/Localization/LocalizationService.php:13`, used at
`LocalizationController.php:6` (`use`) and `LocalizationController.php:35`
(self-resolved `new`), and at `BaseController.php:9` (`use`) with
`LocalizationService::class`/`::getInstance()` at `BaseController.php:191`)
and the root `App\Services\LocalizationService`
(`app/Services/LocalizationService.php:15`), a third distinct class this
entry does not cover. Prior checklist evidence only: `AUTONOMOUS_LOG.md:91`
(EXPLORE-SUPP) lists `I18n LocalizationService test-only` — cited as prior
evidence, never sole proof. Per protocol step 7 it stays in place until
steps 3–6 are executed as their own change. Do not delete outright; and
never archive the live `Localization\` class with this entry.

## Registered zero-route controller — `Admin\SalesController`, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`: `app/Http/Controllers/Admin/SalesController.php` —
namespace at `:3`, `class SalesController extends AdminController` at
`SalesController.php:16`, rendering `admin/sales/index` at
`SalesController.php:61` in its empty-table branch — has 0 routes and 0
includers: exact `Admin\SalesController@` handler strings,
`SalesController::class` and `new SalesController` return 0 in every live
tree, and word-boundary `SalesController` over `app/` returns only its own
definition at `:16`. Live successors/distinctions: `GET /admin/sales`
routes to `BookingLifecycleController@index` at `routes/web.php:3557`
(dashboard twin at `:3558`), and the Khatabook sales pages at
`routes/web.php:3097` (`KhatabookSalesController`, a different live
controller) — neither is an includer of this class. Prior checklist
evidence only: `AUTONOMOUS_LOG.md:91` (EXPLORE-SUPP) lists
`Admin\SalesController` first among zero-caller additions — cited as
prior evidence, never sole proof. Per protocol step 7 it stays in place
until steps 3–6 are executed as their own change; do not delete outright,
and do not confuse it with `KhatabookSalesController` or
`BookingLifecycleController`.

**Archived 2026-12-15 (steps 3–6 executed as their own app-lane change):**
the legacy assets tree moves recorded above — JS siblings, all 22 CSS
files plus `jquery.slimscroll.min.js`, all 13 fonts, the tinymce plugin
tree, and the 9 non-favicon images — were pure-rename `git mv`'d to
`_archive/dead_assets/` (91 files); `img/favicon.png` stays in place as
the sole live file. Post-move gates and successor probes are recorded in
the archive commit. The registrations above remain as the evidence
trail; do not resurrect these paths.

## Registered unrouted segment — `Admin\HRController` 20 methods, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`: the 20-method segment of
`app/Http/Controllers/Admin/HRController.php` from `onboarding()` at
`HRController.php:1019` through `grievanceAddComment()` at `:1371`
(onboarding/offboarding/holiday-calendar/grievance duplicates, bounded by
routed `settings()` at `:1002` before and `trainingCourses()` at
`HRController.php:1389` after) has 0 exact `HRController@<method>`
handler registrations in every live tree (cron scripts checked via
`scripts/`; successor-controller hits excluded by full class name). Live
successors verified: `OnboardingController` routes at
`routes/web.php:6838`, `OffboardingController` at `routes/web.php:7198`,
`HolidayCalendarController` at `routes/web.php:7214`,
`EmployeeGrievanceController` at `routes/web.php:7223`. `HRController`
itself is LIVE (index through settings routed, trainingCourses onward
routed) — only this 20-method segment is unrouted. Prior checklist
evidence only: `AUTONOMOUS_LOG.md:111` (STUB-VERIFY+SLA-WIRE) records the
verdict that these 20 methods are dead duplicates superseded by dedicated
controllers and must not be wired — cited as prior evidence, never sole
proof. Per protocol step 7 the segment stays in place until steps 3–6 are
executed as their own change; never archive the whole `HRController`
under this entry, and never delete these methods outside a steps 3–6
change.

## Registered unrouted wrappers — `Front\ProjectController` five colony aliases, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`: the five wrapper methods of the live
`Front\ProjectController` (`app/Http/Controllers/Front/ProjectController.php:133`
`suyodayColony()` through `awadhpuri()` at `ProjectController.php:153`:
`suyodayColony`, `raghunatNagri`, `brajRadhaNagri`, `budhBiharColony`,
`awadhpuri`) have 0 exact `ProjectController@<method>` handler
registrations in every live tree (cron scripts checked via `scripts/`;
successor-controller hits excluded by full class name). Each wrapper
delegates verbatim: `colonyDetail('suryoday-colony')` at `:135`,
`colonyDetail('raghunath-nagri-motiram')` at `:140`,
`colonyDetail('braj-radha-nagri')` at `:145`,
`colonyDetail('budh-bihar-colony')` at `:150`,
`colonyDetail('motiram-jhangha-road')` at `:155` — slug arguments recorded
verbatim with no slug liveness or validity claim beyond them. Live
successor: dynamic `GET /colony/{slug}` routes to `colonyDetail` at
`routes/web.php:326`. `ProjectController` itself is LIVE (`projects` at
`routes/web.php:305`, `budhaCity` at `:307`, `projectDetails` at `:308`,
and the distinct routed `suyodayColonyPage` at `routes/web.php:4055`) —
only these five wrapper methods are unrouted. Prior checklist evidence
only: `AUTONOMOUS_LOG.md:94` (STUB-FIX+COLONY-ALIAS) records legacy
colony aliases that must not be wired — cited as prior evidence, never
sole proof, and its slug-mismatch wording is not copied here. Per
protocol step 7 the five wrappers stay in place until steps 3–6 are
executed as their own change; never archive the whole `ProjectController`
under this entry, and never delete these methods outside a steps 3–6
change.

## Registered unrouted methods — `Admin\AdminController` cache() + enterpriseDashboard(), KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`: exactly two methods of the live
`Admin\AdminController` are unrouted — `cache()` at
`AdminController.php:1165` rendering `admin/cache` at
`AdminController.php:1168`, and `enterpriseDashboard()` at
`AdminController.php:73` rendering `admin/dashboard` at
`AdminController.php:136`. Exact handler strings
`AdminController@cache` and `AdminController@enterpriseDashboard`
return 0 hits in every live tree (including `scripts/run_all_crons.php`
and the cron scripts); `->cache(` returns 0 in `app/` and
`->enterpriseDashboard(` returns 0 in `app/`; the only
`@enterpriseDashboard` registration in `routes/` is the distinct
subclass one at `routes/web.php:1947` (`routes/web.php.backup:151`
names that same subclass and is excluded by full class name), and the
`@cache`-family hits in `routes/performance-cache.php:13-19` are the
distinct `PerformanceCacheController@cacheSet`/`cacheGet`/
`cacheForget`/`cacheFlush`/`cacheStats` handlers, not this method.
Live successors: `cache()` is superseded by the distinct subclass
`CacheAdminController` (class at `CacheAdminController.php:21`,
extends AdminController, renders `admin/cache` at
`CacheAdminController.php:57`) routed at `routes/web.php:3250`, and
`enterpriseDashboard()` by the override
`RoleBasedDashboardController@enterpriseDashboard` at
`RoleBasedDashboardController.php:356` rendering
`dashboard/enterprise_dashboard` at `RoleBasedDashboardController.php:365`,
routed at `routes/web.php:1947`. Distinct non-includers: static
`CacheService::cache()` at `app/Services/CacheService.php:144` and
`MonitorService::cache()` at
`app/Services/Performance/MonitorService.php:113` are different
classes. `AdminController` itself is LIVE (class at
`AdminController.php:19`, `erpOverview` routed at
`routes/web.php:1946`) — only these two of its 27 public functions are
registered here; no other method is covered (inherited dispatch via
100+ subclasses was not per-subclass verified, and the A102 `apiDocs()`
entry above is unchanged). Per protocol step 7 both methods stay in
place until steps 3–6 are executed as their own change; never archive
the whole `AdminController` under this entry, and never delete these
two methods outside a steps 3–6 change.

## Registered LIVE zero-route parents/delegates — 7 controllers KEPT in place, never dead (2026-12-15)

Verified 2026-12-15: the seven controllers below have zero direct
route registrations (`Class@` / `Class::class` in `routes/*.php`) yet
are LIVE — zero routes here means parent/delegate use, never dead, and
a future zero-route grep must never archive them on that evidence
alone (D-050 precedent). (1) `Api\BaseApiController` at
`BaseApiController.php:7` (`app/Http/Controllers/Api/BaseApiController.php`)
is the live parent of the routed API lane: 35
`extends BaseApiController` hits under `app/Http/Controllers/Api/`
today, e.g. `WorkflowController.php:8`, `SystemController.php:4`,
`StampDutyController.php:7`. (2) `Front\PlotBaseController` is
`abstract class` at `PlotBaseController.php:25`
(`app/Http/Controllers/Front/PlotBaseController.php`), extended by
`PlotPaymentController.php:10`, `PlotIndexController.php:8`,
`PlotBookingController.php:12` and `CustomerJourneyController.php:13`
(all under `app/Http/Controllers/Front/`). (3) Five `Front` page
controllers — `HomePageController`, `ContentPageController`,
`ContactCareerPageController`, `LegalFinancialSystemPageController`,
`MobileSystemPageController`, each `class ... extends BaseController`
at line 16 of its own file — are the live delegates of the routed
`Front\PageController` facade (class at `PageController.php:13`,
docblock at `PageController.php:9-12` "Delegates to focused
sub-controllers"): typed properties at `PageController.php:18`
(Home), `:20` (Content), `:22` (ContactCareer), `:23`
(LegalFinancialSystem), `:24` (Mobile), instantiated with `new` at
`PageController.php:31`, `PageController.php:33`,
`PageController.php:35`, `PageController.php:36`,
`PageController.php:37` respectively.
Explicitly out of scope: sibling delegates `PropertyPageController`
(`PageController.php:19` / `:32`) and `ToolsPageController`
(`PageController.php:21` / `:34`) are NOT claimed zero-route here, and
`AdminBaseController` — the eighth zero-route controller in the same
scan — is already registered live at line 63 above and is not
re-registered. Verdict: all seven classes stay in place as LIVE;
never delete or archive any of them outside a steps 3–6 change that
also rewires every includer named above.

## Registered unrouted method — `PerformanceCacheController::cacheRemember()`, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`: one method of the live `PerformanceCacheController`
(`app/Http/Controllers/PerformanceCacheController.php`, namespace at
`:3`, class at `:8`) is unrouted — `cacheRemember()` at
`PerformanceCacheController.php:42`, delegating to the distinct
service method `$this->cacheService->remember(...)` at
`PerformanceCacheController.php:50` (`PerformanceCacheService::remember()`
at `app/Services/PerformanceCacheService.php:41`). Exact handler
`PerformanceCacheController@cacheRemember` returns 0 in every live
tree; `->cacheRemember(` returns 0 in `routes/ scripts/ config/
public/ tests/` and in `app/` only the 4 self-calls at
`FarmerService.php:67`/:139/:549/:603 to that class's own private
`cacheRemember(string $key, int $ttl, callable $callback)` at
`FarmerService.php:28` — a distinct class, excluded by full name;
`extends PerformanceCacheController` returns 0 repo-wide (no
subclasses, no inherited-dispatch trap);
`PerformanceCacheController::class` / `new PerformanceCacheController`
return 0 in `app/` and `routes/`; no `performance-cache/remember` URL
or `cacheRemember` string in `app/views` or `public/` (no JS caller).
Bounded sample: the controller has 9 `public function` matches
(`__construct` at `:12` plus 8 actions — `cacheSet` :18, `cacheGet`
:31, `cacheRemember` :42, `cacheForget` :57, `cacheFlush` :68,
`cacheStats` :78, `dashboardStats` :87, `invalidateDashboard` :96);
the other 7 actions are routed at `routes/performance-cache.php:13`
through `:21` (file included via `routes/api.php:1773`), so the
controller itself is LIVE routed — only `cacheRemember()` is
registered here, and no other method is covered. Per protocol step 7
the method stays in place until steps 3–6 are executed as their own
change; never archive the whole `PerformanceCacheController` under
this entry, and never delete this method outside a steps 3–6 change.

## Registered unrouted method — `MLMTreeController::getMemberDetails()`, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`: one method of the live `MLMTreeController`
(`app/Http/Controllers/MLMTreeController.php`, namespace at `:8`,
`class MLMTreeController extends Admin\AdminController` at
`MLMTreeController.php:14`) is unrouted — `getMemberDetails()` at
`MLMTreeController.php:329` (JSON member-details API, `$_GET['id']`
read at `:337`). Exact handler `MLMTreeController@getMemberDetails`
returns 0 in every live tree; `->getMemberDetails(` returns 0
repo-wide; `extends MLMTreeController`, `MLMTreeController::class`
and `new MLMTreeController` return 0 (no subclasses, so no
inherited-dispatch trap; extending `AdminController` does not route
this method), and plain `MLMTreeController` returns 0 in `config/`
and `public/`. Live successor/distinction: `GET /api/mlm/member-details`
routes to the distinct `MLMController@getMemberDetails` at
`routes/api.php:808` (own method at `MLMController.php:491`,
`app/Http/Controllers/MLMController.php`), and the only JS caller,
`genealogy.php:948` in `app/views/mlm/genealogy.php`, fetches that
successor URL — it is not an includer of the MLMTree method. Bounded
sample: the controller has 6 `public function` matches (`__construct`
at `:16` plus 5 actions — `tree` :43, `genealogy` :144, `getTreeData`
:248, `search` :290, `getMemberDetails` :329); the other 4 actions
are routed (`tree` at `routes/web.php:1549` and `:2844`, `genealogy`
at `:1452` and `:1551`, `getTreeData` at `routes/web.php:1898`,
`search` at `:1899`), so the controller itself is LIVE routed — only
`getMemberDetails()` is registered here, and no other method
(including inherited `AdminController` methods) is covered. Per
protocol step 7 the method stays in place until steps 3–6 are
executed as their own change; never archive the whole
`MLMTreeController` under this entry, and never delete this method
outside a steps 3–6 change.

## Registered unrouted method — `AchievementController::awardPoints()`, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`: one method of the live `AchievementController`
(`app/Http/Controllers/AchievementController.php`, namespace at `:3`,
`class AchievementController extends BaseController` at
`AchievementController.php:12`) is unrouted — `awardPoints($userId,
$action, $points = null)` at `AchievementController.php:57` (inserts
into `user_points` at `:77`, self-log string at `:92`). Exact handler
`AchievementController@awardPoints` returns 0 in every live tree (and
0 in `routes/web.php.backup`); every `->awardPoints(` hit in the live
trees is one of the 6 explicit successor includers
`(new \App\Services\GamificationService())->awardPoints(...)` at
`LeadService.php:1796`, `CRMService.php:304`
(`app/Services/CRMService.php`), `EmployeeController.php:2620`,
`CrmController.php:450` and `AgentDashboardController.php:644`/:1158 —
none calls this controller; `extends AchievementController` and
`AchievementController::class` return 0 repo-wide (no subclasses, no
inherited-dispatch trap), and plain `awardPoints` returns 0 in
`app/views` and `public/` (no JS caller). Live successor/distinction:
`GamificationService::awardPoints()` at `GamificationService.php:66`
(`app/Services/GamificationService.php`, namespace at `:9`, class at
`:14`) is the distinct service every includer spells; the second
distinct class `App\Services\Gamification\GamificationService`
(`app/Services/Gamification/GamificationService.php:13`) is not the
class any of the 6 includers uses. Bounded sample: the controller has
5 `public function` matches (`__construct` at `:17` plus 4 actions —
`index` :27, `awardPoints` :57, `getPoints` :305, `getBadges` :323);
the other 3 actions are routed (`index` at `routes/web.php:1294`,
`getPoints` at `:1295`, `getBadges` at `:1296`), so the controller
itself is LIVE routed — only `awardPoints()` is registered here, and
no other method (including inherited `BaseController` methods) is
covered. Per protocol step 7 the method stays in place until steps
3–6 are executed as their own change; never archive the whole
`AchievementController` under this entry, and never delete this
method outside a steps 3–6 change.

## Registered unrouted methods — `AIDashboardController` getModelMetrics() + getTrainingStatus() + runDiagnostics(), KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`: three methods of the live `AIDashboardController`
(`app/Http/Controllers/AIDashboardController.php`, namespace at `:3`,
`class AIDashboardController extends BaseController` at `:16`) are
unrouted — `getModelMetrics()` at `AIDashboardController.php:238`
(JSON header at `:240`, `json_encode` echo at `:284`, `exit` at
`:291`), `getTrainingStatus()` at `AIDashboardController.php:294`
(JSON header `:296`, echo `:325`, `exit` `:332`) and
`runDiagnostics()` at `AIDashboardController.php:335` (JSON header
`:337`, echo `:368`, `exit` `:375`). The three exact handler strings
`AIDashboardController@getModelMetrics`, `@getTrainingStatus` and
`@runDiagnostics` return 0 in every live tree (0 for `@getModelMetrics`
in `routes/web.php.backup` too, and 0 `AIDashboardController` in
legacy `routes/router.php`); `->getModelMetrics(`, `->getTrainingStatus(`
and `->runDiagnostics(` return 0 in the live trees; plain
`getModelMetrics` / `getTrainingStatus` / `runDiagnostics` return
only their own definitions at `:238` / `:294` / `:335` (the two
`runDiagnostics` strings in `storage/reports/deep_project_analysis.json`
are a report artifact outside the live trees);
`extends AIDashboardController`, `AIDashboardController::class` and
`new AIDashboardController` each return 0 (no subclasses, no
inherited-dispatch trap); no `model-metrics` / `modelMetrics` /
`getModelMetrics` string in `app/views` and no ai-dashboard fetch
pattern in `public/` — the sole `ai-dashboard` hit in views is the
index link URL at `app/views/pages/ai-dashboard.php:12`, targeting the
routed `index`, so there is no JS caller and no wiring gap. Distinct
same-name class excluded by full name: `Associate\AIDashboardController`
(`app/Http/Controllers/Associate/AIDashboardController.php:16`),
routed for `index` only at `routes/web.php:1923` — a different class
with none of the three in-scope methods. Bounded sample: the
controller has 10 `public function` matches (`__construct` at `:21`
plus 9 actions — `index` :41, `getModelMetrics` :238,
`getTrainingStatus` :294, `runDiagnostics` :335, `assistant` :378,
`startTraining` :385, `resetMemory` :392, `exportData` :399,
`getTrainingLog` :406); the 5 routed actions are excluded (`index` at
`routes/web.php:279` and `:5035` and `routes/ai.php:104`;
`startTraining`/`resetMemory`/`exportData`/`getTrainingLog` at
`routes/api.php:757` through `:760`), as are `__construct`, every
inherited `BaseController` method and `assistant()` at `:378` (generic
name, renders `pages/ai_assistant` at `:380` — not registered here).
`AIDashboardController` itself is LIVE via the 5 routed actions —
only the three named methods are registered. Per protocol step 7 all
three stay in place until steps 3–6 are executed as their own change;
never archive the whole `AIDashboardController` under this entry, and
never delete these methods outside a steps 3–6 change.

## Registered unrouted methods — `RequestMiddlewareController` five middleware-rule methods, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`: five methods of the live `RequestMiddlewareController`
(`app/Http/Controllers/RequestMiddlewareController.php`, namespace at
`:3`, `class RequestMiddlewareController extends BaseController` at
`:11`) are unrouted — `addMiddlewareRule()` at
`RequestMiddlewareController.php:46` (delegates
`$this->middlewareService->addMiddlewareRule($rule)` at `:62`),
`getMiddlewareRules()` at `:81` (delegate at `:84`),
`updateMiddlewareRule($ruleId)` at `:102` (delegate at `:116`),
`deleteMiddlewareRule($ruleId)` at `:135` (delegate at `:138`) and
`testMiddlewareRule()` at `:157` (delegate at `:171`). The five exact
handler strings `RequestMiddlewareController@addMiddlewareRule`,
`@getMiddlewareRules`, `@updateMiddlewareRule`, `@deleteMiddlewareRule`
and `@testMiddlewareRule` return 0 in every live tree (0 for the five
`@method` forms in `routes/web.php.backup`, and 0
`RequestMiddlewareController` in legacy `routes/router.php`);
`->addMiddlewareRule(`, `->getMiddlewareRules(`, `->updateMiddlewareRule(`,
`->deleteMiddlewareRule(` and `->testMiddlewareRule(` return only each
method's own `$this->middlewareService->…` delegation inside the
controller (lines `:62` / `:84` / `:116` / `:138` / `:171` above) —
zero controller-instance includers; `extends RequestMiddlewareController`,
`RequestMiddlewareController::class` and `new RequestMiddlewareController`
each return 0 in the live trees (no subclasses, no inherited-dispatch
trap); `request-middleware` returns 0 in `app/views` and `public/`, and
no JS fetch caller targets any in-scope method (not a wiring gap).
Distinct delegation target excluded by full name:
`App\Services\RequestMiddlewareService` (namespace at
`app/Services/RequestMiddlewareService.php:9`, class at `:16`; own
`addMiddlewareRule` at `RequestMiddlewareService.php:67`,
`getMiddlewareRules` at `:107`, `updateMiddlewareRule` at `:136`,
`deleteMiddlewareRule` at `:169`, `testMiddlewareRule` at `:195`) —
the service is a delegation target and is never archived under this
entry; the archived copy at
`_archive/dead_controllers/RequestMiddlewareController.php` is outside
the live trees and is not covered. Bounded sample: the controller has
16 `public function` matches (`__construct` at `:15` plus 15 actions —
`getRequestMetadata` :24, the five in-scope methods,
`getClientInfo` :215, `detectSuspiciousActivity` :225,
`validateJsonRequest` :230, `sanitizeInput` :238, `getMiddlewareStats`
:249, `getAvailableMiddleware` :257, `registerMiddleware` :264,
`applyMiddleware` :270, `testMiddleware` :276); the 10 routed actions
are excluded (`getRequestMetadata` at
`routes/request-middleware.php:13`, `getClientInfo` at `:14`,
`detectSuspiciousActivity`/`validateJsonRequest`/`sanitizeInput` at
`:17-19`, `getMiddlewareStats`/`getAvailableMiddleware`/
`registerMiddleware`/`applyMiddleware` at `:22-25`, `testMiddleware`
at `:28`; file included live via `routes/api.php:1774`), as are
`__construct` and every inherited `BaseController` method.
`RequestMiddlewareController` itself is LIVE via the 10 routed actions
— only the five named methods are registered. Per protocol step 7 all
five stay in place until steps 3–6 are executed as their own change;
never archive the whole controller or the service under this entry,
and never delete these methods outside a steps 3–6 change.

## Registered unrouted method — `CustomFeaturesController::compareProperties()`, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`: one method of the live `CustomFeaturesController`
(`app/Http/Controllers/CustomFeaturesController.php`, namespace at
`:3`, `class CustomFeaturesController extends BaseController` at
`:12`) is unrouted — `compareProperties()` at
`CustomFeaturesController.php:252`, delegating to
`$this->customFeaturesService->compareProperties($propertyIds)` at
`CustomFeaturesController.php:258` on the distinct service
`App\Services\Features\CustomFeaturesService` (namespace at
`app/Services/Features/CustomFeaturesService.php:3`, class at `:12`,
own `compareProperties(array $propertyIds)` at
`CustomFeaturesService.php:142`). The exact root handler
`CustomFeaturesController@compareProperties` returns 0 in every live
tree (its only `routes/` hit is `routes/web.php.backup:569` naming
the distinct archived namespace
`CustomFeatures\CustomFeaturesController@compareProperties`, excluded
by full class name; the archived copy at
`_archive/controllers/CustomFeatures/CustomFeaturesController.php`
— namespace at `:3`, class at `:11`, own method at `:33` — is outside
the live trees and is not covered), and `compareProperties` returns 0
in legacy `routes/router.php`; `->compareProperties(` returns only
the own service delegation at `CustomFeaturesController.php:258` in
the live trees — zero controller-instance includers;
`extends CustomFeaturesController`, `new CustomFeaturesController`
and `CustomFeaturesController::class` each return 0 in the live trees
(no subclasses, no inherited-dispatch trap); `compareProperties`
returns 0 in `public/`, and in `app/views` only the dead JS name at
`properties/compare.php:18` (`app/views/properties/compare.php:18`,
`onclick="compareProperties()"` with no function definition and no
`fetch(` in that view), with 0 `custom-features/compare` or
`features/compare` fetch URLs in `app/` and `public/` — no JS fetch
caller, so this is not a wiring gap. Distinct live same-name class
excluded by full name: `AssociateController::compareProperties()` at
`AssociateController.php:861` (`app/Http/Controllers/AssociateController.php`),
routed at `routes/web.php:1586` (`GET /associate/compare`) — a
different class, not an includer. Bounded sample: the controller has
24 `public function` matches (`__construct` at `:16` plus 14 actions
— `dashboard` :29, `index` :51, `store` :72, `show` :104, `update`
:132, `destroy` :160, `categories` :180, `search` :207, `statistics`
:231, `compareProperties` :252, `neighborhoodPage` :276,
`investmentPage` :295, `neighborhoodAnalytics` :314,
`calculateInvestment` :335 — plus 9 PSR-3 logger methods
`emergency` :356 through `log` :396); the 6 routed actions are
excluded (`dashboard` at `routes/web.php:3331`, `statistics` at
`:3332`, `neighborhoodPage` at `:3333`, `neighborhoodAnalytics` at
`:3334`, `investmentPage` at `:3335`, `calculateInvestment` at
`:3336`), as are the other 7 unrouted actions, the logger methods,
`__construct` and every inherited `BaseController` method — only
`compareProperties()` is registered here. `CustomFeaturesController`
itself is LIVE via the 6 routed actions — only `compareProperties()`
is unrouted. Per protocol step 7 the method stays in place until
steps 3–6 are executed as their own change; never archive the whole
controller or the service under this entry, and never delete this
method outside a steps 3–6 change.

## Registered unrouted methods — root `AIController` propertyValuation() + apiValuation(), KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`: two methods of the live root `AIController`
(`app/Http/Controllers/AIController.php`, namespace at `:3`,
`class AIController extends AdminController` at `:12`) are unrouted —
`propertyValuation()` at `AIController.php:386` rendering
`pages/ai-valuation` at `AIController.php:430`, and `apiValuation()` at
`AIController.php:436` calling its own private
`calculateValuation($input)` at `:445` (defined at `:496`). The exact
root handlers `AIController@propertyValuation` and
`AIController@apiValuation` return 0 in every live tree (0
`propertyValuation` in `routes/web.php.backup`, 0 `AIController` in
legacy `routes/router.php`); the only live `@propertyValuation` /
`@apiValuation` registrations are the distinct successors below (plus
`Api\MobilePropertyApiController@propertyValuation` at
`routes/api.php:1518`, a different class); `->apiValuation(` returns 0
in the live trees and `->propertyValuation(` returns only the
`Front\PageController.php:429` delegation to the distinct
`ToolsPageController` instance — zero root-controller-instance
includers; `extends AIController`, `new AIController` and
`AIController::class` each return 0 in the live trees (no subclasses
of the root class, so no inherited-dispatch trap for these two
methods). Live successors/distinctions: `Front\ToolController@propertyValuation()`
at `ToolController.php:54` (`app/Http/Controllers/Front/ToolController.php`,
rendering `pages/tools/property_valuation` at `:60`) routed at
`routes/web.php:153`, with `/ai-valuation` a 301 closure at
`routes/web.php:1263`; `AI\PropertyValuationController@index()` at
`app/Http/Controllers/AI/PropertyValuationController.php:238`
(rendering `ai/property-valuation` at `:242`) routed at
`routes/web.php:1905`, and its `apiValuation()` at
`PropertyValuationController.php:251` routed at
`routes/web.php:1909`; `Front\PageController@propertyValuation()` at
`PageController.php:427` delegating at `:429` to
`ToolsPageController::propertyValuation()` at
`app/Http/Controllers/Front/ToolsPageController.php:126`; the root
method's own view fetch at `ai-valuation.php:220`
(`app/views/pages/ai-valuation.php`) targets the successor URL
`/api/ai/valuation` — so neither method is a wiring gap (the distinct
`/api/ai-valuation/calculator` routes at `routes/api.php:811` are
`AIValuationController`, also not includers). Distinct same-short-name
class excluded by full name: `Front\AIController` at
`app/Http/Controllers/Front/AIController.php:10` — a different class.
Bounded sample: the root controller has 12 `public function` matches
(`__construct` at `:16` plus 11 actions — `chat` :28, `chatEnhanced`
:44, `apiChat` :61, `chatPopup` :96, `propertyChat` :111, `saveLead`
:135, `leadStats` :180, `configuration` :196, `testAPI` :220,
`propertyValuation` :386, `apiValuation` :436); the 9 routed actions
are excluded (`chat` at `routes/web.php:2590`, `chatEnhanced` at
`:2591`, `chatPopup` at `:2592`, `propertyChat` at `:2593-2594`,
`apiChat` at `:2595`, `saveLead` at `:2596`, `leadStats` at `:2597`,
`configuration` at `:2598`, `testAPI` at `:2599`), as are
`__construct` and every inherited `AdminController` method — only the
two named methods are registered here. Root `AIController` itself is
LIVE via the 9 routed actions — only `propertyValuation()` and
`apiValuation()` are unrouted. Per protocol step 7 both methods stay
in place until steps 3–6 are executed as their own change; never
archive the whole controller or any successor under this entry, and
never delete these methods outside a steps 3–6 change.

## Registered zero-route class — root `App\Http\Controllers\MarketingController`, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`, distinguished by FULL class name in both spellings:
the root class `App\Http\Controllers\MarketingController`
(`app/Http/Controllers/MarketingController.php`, namespace at `:3`,
`class MarketingController extends BaseController` at
`MarketingController.php:10`) has zero live route registrations —
literal `App\Http\Controllers\MarketingController@` returns 0
repo-wide and literal double-escaped
`App\\Http\\Controllers\\MarketingController@` also returns 0
repo-wide; word `MarketingController` over `app/` returns only the
three class definitions (root `MarketingController.php:10`,
`Marketing\MarketingController.php:11`,
`Admin\MarketingController.php:7`); `new MarketingController`,
`MarketingController::class` and `extends MarketingController` each
return 0 in the live trees; the word returns 0 in `scripts/`,
`config/`, `public/`, `tests/` and in `routes/api.php`. Bounded
sample: the root class has 14 `public function` matches —
`__construct` at `MarketingController.php:15`
(`__construct(MarketingAutomationService $marketingService, Logger $logger)`,
both arguments required) plus 13 actions (`dashboard` at
`MarketingController.php:25`, `createCampaign` :43, `executeCampaign`
:74, `addLead` :108, `getLead` :141, `updateLeadStatus` :169,
`processWorkflows` :203, `getAnalytics` :235, `getLeads` :257,
`getLeadScoring` :329, `exportLeads` :389, `getCampaignPerformance`
:470, `settings` at `MarketingController.php:522`). Live successors,
distinguished by full class name: (1) the stub
`Marketing\MarketingController` (namespace at
`app/Http/Controllers/Marketing/MarketingController.php:3`, class at
`:11`, no-arg `__construct` at `Marketing\MarketingController.php:13`)
is routed for all 13 same-named actions at `routes/web.php:3362`
through `:3375` (`settings` registered twice, GET at `:3374` and POST
at `:3375`); (2) the distinct `Admin\MarketingController` (class at
`app/Http/Controllers/Admin/MarketingController.php:7`, extends
AdminController) is routed at `routes/web.php:5395` through `:5406`
with a disjoint 8-method set (`strategies` :10 through
`storeMarketplace` :129 in its own file). Backup ambiguity resolved
with direct evidence: `routes/web.php.backup:474-486` uses bare
short-name `MarketingController@...` for the same 13 actions, and the
router resolves bare names in its else branch at
`routes/router.php:425-433` by prefixing `App\Http\Controllers\` at
`routes/router.php:431` after a failed `class_exists` check, then
instantiates with no arguments at `routes/router.php:447` — so the
bare backup handlers resolve to the ROOT class by namespace rule, and
its required-argument constructor at `MarketingController.php:15` is
exactly what the no-arg instantiation at `routes/router.php:447`
cannot satisfy (unlike the successor no-arg constructor at
`Marketing\MarketingController.php:13`); the backup file itself has
no live includer in `app/ routes/ scripts/ config/`. Verdict: the
root class is zero-route and stays in place until steps 3–6 are
executed as their own change; never archive or delete it outside a
steps 3–6 change, and never archive either successor under this
entry.

## Registered unrouted method — `RoleBasedDashboardController::getRecentActivitiesForRole()`, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`: one method of the live `RoleBasedDashboardController`
(`app/Http/Controllers/RoleBasedDashboardController.php`, namespace at
`:3`, parent imported at `:8`, `class RoleBasedDashboardController
extends AdminController` at `:15`) is unrouted —
`getRecentActivitiesForRole($role)` at
`RoleBasedDashboardController.php:1115`, whose body at
`RoleBasedDashboardController.php:1118` selects from
`user_activity_logs_unified` with `LIMIT 10` (the quoted SQL contains
no role predicate as read) and returns `[]` on catch at `:1120-1122`.
Plain `getRecentActivitiesForRole` returns exactly 1 hit in the live
trees, its own definition at `:1115`; `@getRecentActivitiesForRole`
returns 0 in the live trees (and 0 in `routes/web.php.backup` and
legacy `routes/router.php`), `recent-activities` returns 0 in
`routes/`, and `->getRecentActivitiesForRole(` returns 0 — zero
includers in any tree, so no JS fetch or view caller exists either;
`extends RoleBasedDashboardController`,
`RoleBasedDashboardController::class` and
`new RoleBasedDashboardController` each return 0 (no subclasses, so
no inherited-dispatch trap — this class extending `AdminController`
does not route this method, the same distinction proven for
`MLMTreeController` in A113). Bounded sample: the controller has 31
`public function` matches (`__construct` at `:20` plus 30 actions, of
which 27 actions are routed and explicitly excluded — `index` at
`routes/web.php:1945`, `enterpriseDashboard` at `:1947`, the 15
distinct role dashboards at `:1961-1977` including `cm` aliased at
`:1967` and `hr` aliased at `:1968`, the 9 API dashboard actions
`getPerformanceData`/`getAnalytics`/`getNetworkTree`/
`getRevenueAnalytics`/`getTeamPerformance`/`getFinancialAnalytics`/
`getExpenseBreakdown`/`getConstructionAnalytics`/`getMaterialStatus`
at `:2023-2032`, and `roles` at `routes/web.php:2983`), as are
`__construct` and every inherited `AdminController` method. The other
two unrouted actions are explicitly excluded and are NOT registered
here: `getDashboardByRole($userRole)` at `:32` is live internal code
self-called at `:361` (inside routed `enterpriseDashboard`) and
`:373`, and `getRoleDashboard($role)` at `:371` has only the
backup-only registration at `routes/web.php.backup:154`. Distinct
different-name methods excluded by full name:
`Admin\GodModeController::getRoleDashboardUrl()` at
`app/Http/Controllers/Admin/GodModeController.php:459` (called at
`:180`) and `CRMService::getRoleDashboardData()` at
`app/Services/CRMService.php:2295`. `RoleBasedDashboardController`
itself is LIVE via the 27 routed actions — only
`getRecentActivitiesForRole()` is registered here. Per protocol step 7
the method stays in place until steps 3–6 are executed as their own
change; never archive the whole controller under this entry, and
never delete this method outside a steps 3–6 change.

## Registered zero-route class — root `App\Http\Controllers\FAQController`, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`, distinguished by FULL class name in both spellings:
the root class `App\Http\Controllers\FAQController`
(`app/Http/Controllers/FAQController.php`, namespace at `:3`,
`use App\Http\Controllers\BaseController` at `:5`,
`class FAQController extends BaseController` at
`FAQController.php:11`) has zero live route registrations — literal
`App\Http\Controllers\FAQController@` returns 0 in `routes/` and
literal double-escaped `App\\Http\\Controllers\\FAQController@` also
returns 0 in `routes/` (both spellings also 0 in `app/ scripts/
config/ public/ tests/`); bare quoted `'FAQController@` returns 0 in
`routes/` including `routes/web.php.backup` (0 `FAQController` there
at all); word `FAQController` over `app/` returns only the root
docblock at `:8`, the root definition at `FAQController.php:11` and
the distinct successor definition at `Front\FAQController.php:8`;
`new FAQController`, `extends FAQController` and
`FAQController::class` each return 0 in the live trees; the word
returns 0 in `scripts/`, `config/`, `public/`, `tests/`. Bounded
sample: exactly 1 `public function` match — `index()` at
`FAQController.php:17`, rendering `faq/index` at
`FAQController.php:19` — and no declared constructor. Live
successors, distinguished by full class name: (1) the distinct
`Front\FAQController` (namespace at
`app/Http/Controllers/Front/FAQController.php:3`, class at
`Front\FAQController.php:8`, `__construct` at `:11`, own `index()` at
`:16` and `show($id)` at `:30`) is routed at `routes/web.php:6041`
and `:6042` for `/faq-list` and `/faq-list/{id}`; (2) `/faq` and
`/faqs` route to `Front\PageController@faq` at `routes/web.php:61`
and `@faqs` at `:62`. The distinct `Admin\FaqController` (namespace at
`app/Http/Controllers/Admin/FaqController.php:3`, class at `:12`,
different spelling) is not covered by this entry. Backup ambiguity
checked with direct evidence: no bare `FAQController@` handler exists
in live routes or in `routes/web.php.backup` today, and the router
else branch resolves bare names by prefixing
`App\Http\Controllers\` at `routes/router.php:431` before no-arg
instantiation at `routes/router.php:447`, which the root class (no
declared constructor) would satisfy — so a future bare registration
would land on the root class, which is exactly why the zero-counts
above must be re-run before any archival. Verdict: the root class is
zero-route and stays in place until steps 3–6 are executed as their
own change; never archive or delete it outside a steps 3–6 change,
and never archive either successor under this entry.

## Registered zero-route class — root `App\Http\Controllers\PaymentController`, KEPT pending archive steps 3–6 (2026-12-15)

Verified 2026-12-15 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`, distinguished by FULL class name in both spellings:
the root class `App\Http\Controllers\PaymentController`
(`app/Http/Controllers/PaymentController.php`, namespace at `:3`,
`class PaymentController extends BaseController` at
`PaymentController.php:8`) has zero live route registrations —
literal `App\Http\Controllers\PaymentController@` returns 0 in
`routes/` and literal double-escaped
`App\\Http\\Controllers\\PaymentController@` also returns 0 in
`routes/` (both spellings also 0 in `app/ scripts/ config/ public/
tests/`); bare quoted `'PaymentController@` returns 0 in `routes/`
including `routes/web.php.backup` (0 `PaymentController@` there at
all); `new PaymentController`, `extends PaymentController` and
`PaymentController::class` each return 0 in the live trees; the word
returns 0 in `scripts/`, `config/`, `public/`, `tests/`. Word
`PaymentController` over `app/` returns only distinct-class material
excluded by full name: the root definition at `PaymentController.php:8`,
`Admin\PaymentController.php:14`,
`Payment\AdvancedPaymentController.php:17`,
`Front\PlotPaymentController.php:10` (plus its own docblock/log
strings) and `Api\ListingPaymentController.php:7` definitions, and
two `app/Services/Archives/Reports/AdvancedOptimizationReportService.php`
path strings at `:494` and `:598` naming the Admin and
`Payment\AdvancedPayment` files — no root includer anywhere. Bounded
sample: 13 `public function` matches — no-arg `__construct` at
`PaymentController.php:12` (wiring `new RazorpayService()` at `:15`,
import at `:6`) plus 12 actions (`initPayment` at
`PaymentController.php:18`, `success` :113, `emiCalculator` :139,
`history` :165, `index` :194, `initiate` :229, `process` :256,
`failure` :262, `webhook` :275, `plans` :287, `refund` :295,
`settings` at `PaymentController.php:312`). Live successors,
distinguished by full class name: (1) the distinct
`Admin\PaymentController` (namespace at
`app/Http/Controllers/Admin/PaymentController.php:3`, class at
`Admin\PaymentController.php:14` extends AdminController, renders
`admin/payments/index` at `Admin\PaymentController.php:99`) is routed
at `routes/web.php:2852` and `:2857-2861` and `:2863`; (2) the
distinct `Payment\AdvancedPaymentController` is routed at
`routes/web.php:3063` through `:3070` and renders `payment/history`
at `AdvancedPaymentController.php:500`; (3) the distinct
`Payment\PaymentGatewayController` (namespace at
`app/Http/Controllers/Payment/PaymentGatewayController.php:8`, class
at `:20`) renders `payment/history` at
`PaymentGatewayController.php:504`; (4) the distinct
`Front\PlotPaymentController` booking-pay flow is routed at
`routes/web.php:383` and `:384`; `Api\ListingPaymentController` is
likewise a distinct class, not an includer. Backup ambiguity checked
with direct evidence: no bare `PaymentController@` handler exists in
live routes or in `routes/web.php.backup` today, and the router else
branch resolves bare names by prefixing `App\Http\Controllers\` at
`routes/router.php:431` before no-arg instantiation at
`routes/router.php:447`, which the root no-arg constructor at
`PaymentController.php:12` would satisfy (contrast the unsatisfiable
required-argument case in A120) — so the zero-counts above must be
re-run before any archival. Verdict: the root class is zero-route and
stays in place until steps 3–6 are executed as their own change;
never archive or delete it outside a steps 3–6 change, and never
archive any successor under this entry. This registration only —
it touches no payment behaviour and queues no money change.

## Registered zero-includer classes — three `App\Services\Business` services, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`, distinguished by FULL class name: three classes in
the `App\Services\Business` namespace have zero live includers —
`Business\ReportService` (namespace at
`app/Services/Business/ReportService.php:8`, class at
`ReportService.php:16`), `Business\PropertyService` (namespace at
`app/Services/Business/PropertyService.php:8`, class at
`PropertyService.php:17`) and `Business\FinancialService` (namespace
at `app/Services/Business/FinancialService.php:8`, class at
`FinancialService.php:26`). Bounded sample: the Services tree holds
561 php files by count today; the namespaces actually checked in depth
are `Archives` (28 files under `app/Services/Archives/` — 18 Reports
plus 10 Performance — with 0 class declarations because those files
are JSON and text report artifacts, excluded from this task) and
`Business` (4 files, 4 classes, all checked; 3 registered here).
Evidence per class: single-spelling fragments `Business\ReportService`
and `Business\PropertyService` return 0 in every live tree, and
`Business\FinancialService` returns 0 in `routes/ scripts/ config/
public/ tests/` with its sole `app/` hit being a doc comment at
`app/Core/Security/InputValidation.php:9` (not an includer);
double-escaped spellings of all three return 0 in the live trees; a
`use App\Services\Business\` import grep over `app/` returns only the
live sibling import below; the fragment `Services\Business` returns
0 in `routes/ scripts/ config/ public/ tests/` (in `app/` its 6 hits
are the four own namespace lines, the live sibling import and the
`InputValidation.php:9` doc comment); the only `new ReportService`
in `app/` and `scripts/` resolve by import to the distinct live
`Reports\ReportService` (`ReportController.php:5` import, `:21`
instantiation; `scripts/cron_scheduled_reports.php:8` and `:23`
likewise); `new PropertyService` returns 0 and `PropertyService::`
hits in `app/` are only the Business class own log strings
(`PropertyService.php:119` to `:473`) plus a distinct
`ResellPropertyService` log string; word `FinancialService` returns
0 in `routes/ scripts/ config/ public/ tests/` and in `app/` only
its own definition, its own log strings (`:158` to `:518`) and two
doc comments (`app/Traits/ServiceTenantTrait.php:157`,
`InputValidation.php:9`); `new FinancialService` and
`FinancialService::class` return 0; the three names return 0 in
`app/Services/DependencyContainer.php` and in
`scripts/run_all_crons.php`. Live sibling excluded by full name:
`Business\AssociateService` (namespace at
`app/Services/Business/AssociateService.php:3`, class at `:14`) IS
live — imported at `AssociateController.php:6`
(`app/Http/Controllers/Business/AssociateController.php`) and
instantiated at `:15` — and must never be registered under this
entry. Distinct live similar-name classes excluded by full name:
root `App\Services\ReportService` (`app/Services/ReportService.php:3`
namespace, `:5` class), `App\Services\Reports\ReportService`
(`app/Services/Reports/ReportService.php:3` namespace, `:14` class),
root `App\Services\PropertyService`
(`app/Services/PropertyService.php:2` namespace, `:4` class), and the
differently spelled root `App\Services\FinanceService`
(`app/Services/FinanceService.php:2` namespace, `:10` class).
Verdict per class: `Business\ReportService`,
`Business\PropertyService` and `Business\FinancialService` each stay
in place until steps 3–6 are executed as their own change; never
archive or delete any of them outside a steps 3–6 change, and never
archive the live `Business\AssociateService` sibling under this
entry. Registration only — no code edit, no move, and no money
behaviour touched.

## Registered zero-includer classes — four `App\Services\Caching` classes, KEPT pending archive steps 3–6 (2026-12-16, A126)

Verified 2026-12-16 by executor re-scan (Archive Safety Protocol steps
1–2) over `app/ routes/ scripts/ config/ public/ tests/`, distinguished
by FULL class name: `Caching\CacheManager` (namespace at
`app/Services/Caching/CacheManager.php:3`, class at
`CacheManager.php:59`) plus its three layer classes
`RedisCacheLayer` (class at `CacheManager.php:216`, in the same file),
`ApcuCacheLayer` (class at `app/Services/Caching/CacheLayers.php:54`)
and `FileCacheLayer` (class at `CacheLayers.php:102`) have zero live
includers outside their own two files. The conditional global `Redis`
stub at `CacheManager.php:11` in the same file is not a namespaced
class and is not covered by this entry. Bounded sample: Services
total 561 php files (A124 count, 2026-12-16); `Caching` checked in
depth (2 files, 4 classes, all checked); spot-checks outside scope
recorded live and excluded here: `Cache` (3 files, all live),
`Async` (1 file, live), `Loan` (3 files, all live), `Loyalty`
(1 file, live), `Experimentation` (1 file, live) and `Messenger`
(1 file, live); `Archives` was already excluded and `Business`
already registered in A124, neither re-queued here. Executor evidence
2026-12-16: exact-spelling FQCNs `App\Services\Caching\CacheManager`,
`App\Services\Caching\RedisCacheLayer`,
`App\Services\Caching\ApcuCacheLayer` and
`App\Services\Caching\FileCacheLayer` return 0 hits in every live tree
(the two own `namespace App\Services\Caching;` lines at `:3` never
spell the FQCN); fragment `Caching\CacheManager` returns 0 across all
live trees; `new CacheManager`, `CacheManager::class` and
`CacheManager::` return 0 across all live trees; each layer class
name returns exactly 2 hits in `app/` — its own definition plus its
single instantiation inside `CacheManager.php`
(`ApcuCacheLayer` at `CacheManager.php:146`, `FileCacheLayer` at
`CacheManager.php:150`, `RedisCacheLayer` at `CacheManager.php:176`) —
so the three layers are dead-by-transitivity: dead iff `CacheManager`
itself is dead, with no includer outside `CacheManager.php`;
`DependencyContainer.php` + `scripts/run_all_crons.php` return 0 for
`Caching` (the container `cache` singleton at
`DependencyContainer.php:388` is an anonymous class, not this
namespace). Distinct live classes excluded by full name:
`Cache\CacheService` (use at
`app/Http/Controllers/MLM/MLMDashboardController.php:8`), 
`Cache\HotPathCacheService`, `Cache\RedisRateLimiter` and root
`App\Services\CacheService` — none is registered here and none may be
archived under this entry. Verdict per class: `Caching\CacheManager`,
`RedisCacheLayer`, `ApcuCacheLayer` and `FileCacheLayer` each stay in
place until steps 3–6 are executed as their own change; never archive
or delete any of them outside a steps 3–6 change. Registration only —
no code edit and no move.

Non-live spelling-level hits re-scanned 2026-12-16 (not includers): the
`.../Services/Caching/CacheManager.php` path string in the Archives JSON
artifact at
`app/Services/Archives/Reports/AdvancedOptimizationReportService.php:944`
(A124-excluded); the three layer class names in
`storage/reports/deep_project_analysis.json` strings
(protocol-excluded tree); the archived `App\Core\Cache\CacheManager`
spelling at `_archive/dead_services/Search_AdvancedSearchService.php:6`
(no `app/Core/Cache/` directory exists today); and legacy
`routes/router.php` plus string- and DB-built dispatch return 0 for all
four class names.

## Registered zero-includer class — `App\Services\Utility\WhatsApp`, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`, distinguished by FULL class name: the class
`Utility\WhatsApp` (namespace at `app/Services/Utility/WhatsApp.php:3`,
class at `WhatsApp.php:9`, no-arg constructor at `:14`,
`getWhatsAppUrl($phone = null, $message = null)` at `WhatsApp.php:23`,
`getFloatingButton($message = null)` at `WhatsApp.php:246`) has zero
live includers. Bounded sample: Services total 561 php files per the
A124 count recorded 2026-12-16; namespaces checked in depth before
today are `Archives` (28 files, 0 classes, excluded), `Business`
(registered in A124) and `Caching` (registered in A126), with
spot-count exclusions `Cache` (3 files), `Async` (1), `Loan` (3),
`Loyalty` (1), `Experimentation` (1) and `Messenger` (1); additional
coordinator depth-checks today found Bulk, File, Backoffice,
Campaign, Document, Esign, Features, Media, ML, PDF, Pricing, Sales,
Scheduler, User, AgenticAI, Booking, Gamification and KYC live with
named includers; `Utility` holds 1 file with 1 class, all checked
here. Evidence: fragment `Services\Utility` over `app/` returns only
the own namespace line at `WhatsApp.php:3`; the same fragment and
`Utility\WhatsApp` in single- and double-escaped spellings return 0
in each of `routes/ scripts/ config/ public/ tests/` (public text
sources; raw-byte substring hits in `public/downloads/*.apk` Flutter
binaries are not includers); `new WhatsApp(` and `WhatsApp::class`
return 0 in `app/` (substring `new WhatsApp` hits are the distinct
`WhatsAppWebService`, `WhatsAppSenderService` and `WhatsAppFlowService`
classes, excluded by full name); a `use App\Services\Utility` import
grep over `app/` returns 0; method names `getWhatsAppUrl` and
`getFloatingButton` return only own definitions and internal
self-calls (`:177`, `:192`, `:203`, `:213`, `:226`, `:248`);
`Utility`/`WhatsApp` greps in `app/Services/DependencyContainer.php`
return 0 and in `scripts/run_all_crons.php` return only a task-label
string (`'Site Visit Drip (WhatsApp)'` at `:906`, a cron script name,
not this class). Distinct live classes excluded by full name, never
archived under this entry: `Communication\WhatsAppService`
(namespace at `app/Services/Communication/WhatsAppService.php:3`,
class at `:13`), `Communication\WhatsAppWebService` (class at
`app/Services/Communication/WhatsAppWebService.php:6`),
`Communication\WhatsAppSenderService`,
`Communication\WhatsAppFlowService`,
`Communication\WhatsAppManagerService` and root
`App\Services\WhatsAppAIBot` (class at
`app/Services/WhatsAppAIBot.php:13`). Verdict: `Utility\WhatsApp`
stays in place until steps 3–6 are executed as their own change;
never archive or delete it outside a steps 3–6 change, and never
archive any distinct WhatsApp class under this entry.

## Registered zero-includer class — `App\Services\Finance\StampDutyCalculatorService`, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`, distinguished by FULL class name:
`Finance\StampDutyCalculatorService` (namespace at
`app/Services/Finance/StampDutyCalculatorService.php:7`, class at
`StampDutyCalculatorService.php:13`, constructor
`__construct(?\PDO $pdo = null)` at `:22`) has zero live includers.
Bounded sample: Services total 561 php files per the A124 count
recorded 2026-12-16; namespaces checked in depth before today are
`Archives` (28 files, 0 classes, excluded), `Business` (registered
in A124), `Caching` (registered in A126) and `Utility` (registered
in A128), with spot-count exclusions `Cache` (3 files), `Async` (1),
`Loan` (3), `Loyalty` (1), `Experimentation` (1) and `Messenger`
(1); `Finance` holds 4 files with 4 classes, all checked here, of
which the 3 siblings below are live and only this class is proved
without an includer. Evidence: word `StampDutyCalculatorService`
over `app/` returns only its own definition at
`StampDutyCalculatorService.php:13` plus one unused `use` import at
`ToolsAdminController.php:7`
(`app/Http/Controllers/Admin/ToolsAdminController.php`) — that file
contains no other occurrence of the name, so no instantiation,
static call or `::class` use exists there; an unused import is a
dead reference, not an includer. The word returns 0 in each of
`routes/ scripts/ config/ public/ tests/`; `new
StampDutyCalculatorService`, `StampDutyCalculatorService::class`
and static `StampDutyCalculatorService::method` forms return 0 in
`app/` (the view helpers `getStampDutyCalculator()` at
`app/views/pages/home.php:1785` and `:1890` are JS functions in a
view, never includers); `StampDutyCalculator` returns 0 in
`app/Services/DependencyContainer.php` and in
`scripts/run_all_crons.php`. Live siblings, never archived under
this entry: `Finance\EMICalculatorService` (namespace at
`app/Services/Finance/EMICalculatorService.php:3`, class at
`EMICalculatorService.php:12`, instantiated at
`app/Http/Controllers/Api/NewFeaturesApiController.php:618`),
`Finance\PropertyTaxCalculatorService` (namespace at
`app/Services/Finance/PropertyTaxCalculatorService.php:3`, class at
`PropertyTaxCalculatorService.php:9`, use at
`app/Http/Controllers/Api/PropertyTaxController.php:5` and
instantiation at `:14`), and the distinct `Finance\StampDutyService`
(namespace at `app/Services/Finance/StampDutyService.php:3`, class
at `:9`, use at `app/Http/Controllers/Api/StampDutyController.php:5`
with instantiation at `:14`, FQCN instantiations at
`app/Http/Controllers/Front/CustomerPassbookController.php:1301`,
`app/Http/Controllers/Admin/BookingLifecycleController.php:254` and
`app/Services/PDF/AgreementPDFService.php:1428`). Verdict:
`Finance\StampDutyCalculatorService` stays in place until steps 3–6
are executed as their own change; never archive or delete it outside
a steps 3–6 change, and never archive any live Finance sibling under
this entry. Registration only — no code edit, no move, and no money
or stamp-duty behaviour touched.

## Registered zero-includer classes — two `App\Services\Property` services, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`, distinguished by FULL class name:
`Property\VirtualTourService` (namespace at
`app/Services/Property/VirtualTourService.php:2`, class at
`VirtualTourService.php:11`, constructor at `:17`) and
`Property\PropertyComparisonService` (namespace at
`app/Services/Property/PropertyComparisonService.php:3`, class at
`PropertyComparisonService.php:14`) have zero live includers. Bounded
sample: Services total 561 php files per the A124 count recorded
2026-12-16; namespaces checked in depth before today are `Archives`
(28 files, 0 classes, excluded), `Business` (A124), `Caching` (A126),
`Utility` (A128) and `Finance` (A129), with spot-count exclusions
live `Cache` (3 files), `Async` (1), `Loan` (3), `Loyalty` (1),
`Experimentation` (1) and `Messenger` (1); `Property` holds 2 files
with 2 classes, all checked here. Evidence: FQCN fragments for both
names in single-escaped and double-escaped spellings return 0 in
every live tree (public text sources; raw-byte hits inside
`public/downloads/*.apk` Flutter binaries are not includers); a
`use App\Services\Property\` import grep over `app/` returns 0; word
`VirtualTourService` over `app/` returns only its own definition at
`VirtualTourService.php:11` plus the path string at
`TriggerSystem.php:283` (`app/Core/Autonomous/TriggerSystem.php`,
inside a `file_exists` missing-feature check at `:286-289`, which is
not an includer); word `PropertyComparisonService` over `app/`
returns only the `Property\` definition at
`PropertyComparisonService.php:14`, the distinct root definition and
the live root includer below; `new VirtualTourService`,
`VirtualTourService::` and `PropertyComparisonService::` forms
return 0 in `app/` (the only `new PropertyComparisonService` is at
`PropertyComparisonController.php:21`, resolving by its import at
`PropertyComparisonController.php:6` to the distinct root class);
both words return 0 in `app/Services/DependencyContainer.php` and in
`scripts/run_all_crons.php`. Distinct live class excluded by full
name: root `App\Services\PropertyComparisonService` (namespace at
`app/Services/PropertyComparisonService.php:3`, class at `:8`),
imported at `PropertyComparisonController.php:6` and instantiated at
`:21` — never archived under this entry. Verdict per class:
`Property\VirtualTourService` and
`Property\PropertyComparisonService` each stay in place until steps
3–6 are executed as their own change; never archive or delete either
outside a steps 3–6 change, and never archive the distinct root
`PropertyComparisonService` under this entry.

## Registered duplicate dead twins — two `AdminDashboardService` declaration files, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`: two files declare the same FQCN
`App\Services\Admin\AdminDashboardService` and neither has any live
includer — `app/Services/Admin/AdminDashboardService.php` (namespace
at `:3`, `class AdminDashboardService` at
`AdminDashboardService.php:15`) and
`app/Services/Admin/AdminDashboardServiceEnhanced.php` (namespace at
`:3`, a second `class AdminDashboardService` at `:15` in a filename
that does not match the class name). Bounded sample: Services total
561 php files per the A124 count recorded 2026-12-16; depth-checked
before today are `Archives` (28 files, 0 classes, excluded),
`Business` (A124), `Caching` (A126), `Utility` (A128), `Finance`
(A129) and `Property` (A130), with spot-count exclusions live `Cache`
(3 files), `Async` (1), `Loan` (3), `Loyalty` (1), `Experimentation`
(1) and `Messenger` (1); the `Admin` namespace holds 3 files —
`DashboardService.php` already registered in A105 and excluded here
as already registered, plus the two in-scope twin files above.
Evidence: word `AdminDashboardService` over `app/` returns exactly
2 hits, the two definitions at `:15` in each file and nothing else;
the FQCN in double-escaped spelling over `app/` returns 0; the word
returns 0 in each of `routes/ scripts/ config/ public/` (text
sources) and `tests/`; filename `AdminDashboardServiceEnhanced`
repo-wide returns only the BACKLOG row for this task, the
`phpstan-baseline.neon` path string and `testing/` mismatch-report
path strings (prior evidence only, never sole proof); no direct
include of either filename exists in the live trees. Distinct live
classes excluded by full name, never archived under this entry:
`Admin\DashboardService` (class at `DashboardService.php:14`,
already registered in A105 — that entry at lines 388-392 names
`AdminDashboardService.php:15` only as a distinct name without
registering either twin) and `Accounting\AccountingDashboardService`
(namespace at `app/Services/Accounting/AccountingDashboardService.php:3`,
class at `AccountingDashboardService.php:13`, typed property at
`app/Services/Accounting/MoneyWorkflowService.php:67` and
instantiated at `MoneyWorkflowService.php:88`). Verdict: both twin
files stay in place until steps 3–6 are executed as their own
change; never archive or delete either twin alone outside a steps
3–6 change (resolving the duplicate FQCN is itself part of that
change), and never archive `Admin\DashboardService` or
`Accounting\AccountingDashboardService` under this entry.

## Registered zero-includer class — `App\Services\Auth\AuthService`, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`, distinguished by FULL class name: the class
`Auth\AuthService` (namespace at `app/Services/Auth/AuthService.php:3`,
class at `AuthService.php:14`, required-argument constructor
`__construct(Database $db, LoggerInterface $logger, array $config = [])`
at `AuthService.php:34`) has zero live includers. Bounded sample:
Services total 561 php files per the A124 count recorded 2026-12-16;
depth-checked before today are `Archives` (28 files, 0 classes,
excluded), `Business` (A124), `Caching` (A126), `Utility` (A128),
`Finance` (A129), `Property` (A130) and `Admin` twins (A131), with
spot-count exclusions live `Cache` (3 files), `Async` (1), `Loan`
(3), `Loyalty` (1), `Experimentation` (1) and `Messenger` (1), plus
coordinator depth-checks finding Bulk, File, Backoffice, Campaign,
Document, Esign, Features, Media, ML, PDF, Pricing, Sales, Scheduler,
User, AgenticAI, Booking, Gamification and KYC live; `Auth` holds 6
files with 6 classes, all checked here, of which the 5 siblings
below are live and only this class is proved without an includer.
Evidence: fragment `Auth\AuthService` in single-spelling and
double-escaped spelling returns 0 in every live tree (public text
sources); a `use App\Services\Auth\AuthService` import grep over
`app/` returns 0; `new AuthService(` and `AuthService::class` forms
return 0 in `app/`; `AuthService` returns 0 in
`app/Services/DependencyContainer.php` and in
`scripts/run_all_crons.php`; remaining word hits are the distinct
`ApiAuthService`/`JWTAuthService` definitions and call sites plus
comments mirroring `AuthService::updateLastLogin` (e.g.
`app/Http/Controllers/Api/MobileAuthApiController.php:507`), which
are not includers of this class. Live siblings, never archived under
this entry: `Auth\AuthenticationService` (namespace at
`app/Services/Auth/AuthenticationService.php:3`, class at
`AuthenticationService.php:14`, use at
`app/Http/Controllers/Auth/AuthController.php:24` and instantiation
at `:50`, FQCN instantiation at
`app/Http/Controllers/LoggingController.php:36`),
`Auth\ApiAuthService` (namespace at
`app/Services/Auth/ApiAuthService.php:3`, class at
`ApiAuthService.php:11`, FQCN instantiation at
`app/Http/Controllers/Api/MobileAuthApiController.php:23`),
`Auth\JWTAuthService` (namespace at
`app/Services/Auth/JWTAuthService.php:3`, class at
`JWTAuthService.php:14`, FQCN instantiation at
`MobileAuthApiController.php:24`), `Auth\PasswordOtpService`
(namespace at `app/Services/Auth/PasswordOtpService.php:2`, class at
`PasswordOtpService.php:16`, use at `AuthController.php:25` and
instantiation at `:51`), and `Auth\RememberMeService` (namespace at
`app/Services/Auth/RememberMeService.php:2`, class at
`RememberMeService.php:11`, FQCN instantiation at
`app/Http/Controllers/Employee/EmployeeController.php:104`).
Verdict: `Auth\AuthService` stays in place until steps 3–6 are
executed as their own change; never archive or delete it outside a
steps 3–6 change, and never archive any live Auth sibling under this
entry.

## Registered zero-includer classes — three `App\Services\Performance`-directory classes, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`, distinguished by FULL class name: three classes
declared in the `App\Services\Performance` directory have zero live
includers — `Performance\PerformanceMonitor` (namespace
`App\Services\Performance` at `app/Services/Performance/MonitorService.php:3`,
class at `MonitorService.php:9` — the filename names MonitorService,
not the class — with own global helpers
`start_performance_monitoring` at `:336`, `end_performance_monitoring`
at `:342`, `track_database_query` at `:348` and `performance` at
`:354`, delegating at `:337`, `:343`, `:349` and `:355`),
`Legacy\QueryCache` (namespace `App\Services\Legacy` at
`app/Services/Performance/QueryCacheService.php:3`, class at
`QueryCacheService.php:9` — both namespace and filename mismatch the
directory — with own top-level `QueryCache::init()` call at
`QueryCacheService.php:77`), and `Legacy\ImageOptimizer` (namespace
`App\Services\Legacy` at `app/Services/Performance/ImageOptimizer.php:3`,
class at `ImageOptimizer.php:9`, own helpers `optimized_image` at
`:224`, `responsive_image` at `:228` and `picture_element` at `:232`
delegating at `:225`, `:229` and `:233`). Bounded sample: Services
total 561 php files per the A124 count recorded 2026-12-16;
depth-checked before today are `Archives` (28 files, 0 classes,
excluded), `Business` (A124), `Caching` (A126), `Utility` (A128),
`Finance` (A129), `Property` (A130), `Admin` twins (A131) and `Auth`
(A132), with spot-count exclusions live `Cache` (3 files), `Async`
(1), `Loan` (3), `Loyalty` (1), `Experimentation` (1) and `Messenger`
(1), coordinator depth-checks finding Bulk, File, Backoffice,
Campaign, Document, Esign, Features, Media, ML, PDF, Pricing, Sales,
Scheduler, User, AgenticAI, Booking, Gamification, KYC, HR, CRM,
Gateway, Filing, Legal, Notification and sampled Land live, and the
`Database` directory holding 1 file with 0 class declarations (a
top-level script, excluded like Archives); `Performance` holds 4
files, all checked here, of which 1 sibling below is live and the 3
classes above are proved without an includer. Evidence: FQCN
fragments for all three names in single-escaped and double-escaped
spellings return 0 in every live tree (public text sources); a
`use App\Services\Performance\` / `use App\Services\Legacy\` import
grep over `app/` returns 0 for these classes; word
`PerformanceMonitor` outside its own file returns only the Archives
report path string at
`app/Services/Archives/Reports/AdvancedOptimizationReportService.php:1096`,
the distinct `Core\Performance\PerformanceMonitoringService`
references (class at `app/Core/Performance/PerformanceMonitoringService.php:16`,
string at `app/Http/Controllers/Api/MonitorController.php:66`) and
distinct trait method names (`HasModelLoading.php:116`) — never an
includer of the in-scope class; `QueryCache::` outside its own file
returns 0 and the only `QueryCache::init()` hit is the own top-level
call at `QueryCacheService.php:77`; the six global helper names
return only their own definitions in the two files above;
`ImageOptimizer::` hits resolve to the distinct live
`Core\ImageOptimizer` (namespace at `app/Core/ImageOptimizer.php:21`,
class at `:23`, static call at
`app/Http/Controllers/Property/PropertyWorkflowController.php:643`)
or the distinct global `Helpers\ImageOptimizer` (class at
`app/Helpers/ImageOptimizer.php:5`, required at
`app/Tools/optimize_images.php:7` and called at `:10`), both excluded
by full class name; `new PerformanceMonitor`, `new QueryCache` and
`::class` forms return 0 in `app/`; `PerformanceMonitor` and
`QueryCache` return 0 in `app/Services/DependencyContainer.php` and
in `scripts/run_all_crons.php`. Live sibling, never archived under
this entry: `Performance\PerformanceService` (namespace at
`app/Services/Performance/PerformanceService.php:3`, class at
`PerformanceService.php:12`, imported at
`app/Http/Controllers/PerformanceController.php:5` and instantiated
at `PerformanceController.php:29`). Verdict per class:
`Performance\PerformanceMonitor`, `Legacy\QueryCache` and
`Legacy\ImageOptimizer` each stay in place until steps 3–6 are
executed as their own change; never archive or delete any of them
outside a steps 3–6 change, and never archive the live
`Performance\PerformanceService` sibling under this entry.

## Registered zero-includer class — `App\Services\Payroll\SalaryService`, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`, distinguished by FULL class name:
`Payroll\SalaryService` (namespace at
`app/Services/Payroll/SalaryService.php:3`, class at
`SalaryService.php:13`, required-argument constructor
`__construct(Database $db, LoggerInterface $logger)` at
`SalaryService.php:28`) has zero live includers. Bounded sample:
Services total 561 php files per the A124 count recorded 2026-12-16;
depth-checked before today are `Archives` (28 files, 0 classes,
excluded), `Business` (A124), `Caching` (A126), `Utility` (A128),
`Finance` (A129), `Property` (A130), `Admin` twins (A131), `Auth`
(A132) and `Performance` (A133), with spot-count exclusions live
`Cache` (3 files), `Async` (1), `Loan` (3), `Loyalty` (1),
`Experimentation` (1) and `Messenger` (1), coordinator depth-checks
finding Bulk, File, Backoffice, Campaign, Document, Esign, Features,
Media, ML, PDF, Pricing, Sales, Scheduler, User, AgenticAI, Booking,
Gamification, KYC, HR, CRM, Gateway, Filing, Legal, Notification and
sampled Land live, the `Database` directory holding 1 file with 0
class declarations (excluded like Archives), `I18n` already
registered (A106), the empty Alerts, Backup, Map, SEO, UI, Customer,
Farmer, Queue, Training, Core and Operations directories (0 files
each, excluded), and Reports/Marketing/Lead checked live today;
`Payroll` holds 1 file with 1 class, all checked here. Evidence:
FQCN `Payroll\SalaryService` in single-escaped and double-escaped
spellings returns 0 in every live tree (public text sources);
`new SalaryService(` and `SalaryService::class` forms return 0 in
`app/`; `SalaryService` returns 0 in
`app/Services/DependencyContainer.php` and in `routes/router.php`,
and `scripts/run_all_crons.php` contains only the distinct
`LeadershipSalaryService` instantiation at `:1204`; remaining word
hits are documentation/archive text (e.g. `docs/CEO_GAP_ANALYSIS.md`
historical `SalaryService::deductFromSalary` mention), never a live
includer. Distinct live classes excluded by full name, never
archived under this entry: root `App\Services\PayrollService`
(namespace at `app/Services/PayrollService.php:3`, class at
`PayrollService.php:11`, use at
`app/Http/Controllers/Admin/PayrollController.php:6` and
instantiation at `PayrollController.php:15`) and
`MLM\LeadershipSalaryService` (namespace at
`app/Services/MLM/LeadershipSalaryService.php:2`, class at
`LeadershipSalaryService.php:7`, use at
`app/Http/Controllers/Associate/SalaryController.php:7`,
instantiation at `:23`, plus instantiation at
`scripts/run_all_crons.php:1204`). Archived-file distinction: the
distinct file `_archive/dead_services/SalaryService.php` cited at
`SalaryAndRoyaltyTest.php:32` (`tests/Unit/Services/SalaryAndRoyaltyTest.php:32-33`,
"SalaryService was archived (unused) - test removed") is not this
live Payroll-namespaced file and is outside the live trees.
Verdict: `Payroll\SalaryService` stays in place until steps 3–6 are
executed as their own change; never archive or delete it outside a
steps 3–6 change, and never archive either distinct live class under
this entry. Registration only — no money or payroll behaviour
touched.

## Registered zero-includer classes — four classes in the `App\Services\Security` directory, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`, distinguished by FULL class name: four classes
declared in the `App\Services\Security` directory have no live
includer — `Security\RBACManager` (namespace at
`app/Services/Security/RBACService.php:3`, class at
`RBACService.php:16` — the filename names RBACService, not the class
— with own-file helpers `check_permission` at `:263` and
`enforce_permission` at `:269` self-calling `RBACManager::hasPermission`
at `:266` and `RBACManager::enforceAccess` at `:272`),
`Security\AccessDeniedException` (same file at `RBACService.php:258`,
thrown only inside RBACManager at `RBACService.php:250`, so
dead-by-transitivity if RBACManager has no live includer),
`Legacy\RateLimiter` (namespace `App\Services\Legacy` at
`app/Services/Security/RateLimitService.php:3`, class at
`RateLimitService.php:9` — both namespace and filename mismatch the
directory name Security — top-level self-instantiation
`new RateLimiter()` at `RateLimitService.php:167` executing only if
the file itself is included), and `Security\CSRFProtection`
(namespace at `app/Services/Security/CSRFProtection.php:3`, class at
`CSRFProtection.php:12`, instantiated only at
`app/Services/Business/FinancialService.php:39` via its import at
`:22` — FinancialService itself is the A124-registered zero-includer
class, so CSRFProtection is dead-by-transitivity through that sole
includer). Bounded sample: Services total 561 php files per the A124
count recorded 2026-12-16; depth-checked before today are `Archives`
(28 files, 0 classes, excluded), `Business` (A124), `Caching`
(A126), `Utility` (A128), `Finance` (A129), `Property` (A130),
`Admin` twins (A131), `Auth` (A132), `Performance` (A133) and
`Payroll` (A134), with spot-count exclusions live `Cache` (3 files),
`Async` (1), `Loan` (3), `Loyalty` (1), `Experimentation` (1) and
`Messenger` (1), coordinator depth-checks finding Bulk, File,
Backoffice, Campaign, Document, Esign, Features, Media, ML, PDF,
Pricing, Sales, Scheduler, User, AgenticAI, Booking, Gamification,
KYC, HR, CRM, Gateway, Filing, Legal, Notification and sampled Land
live, Providers dispatch live via `VoiceProviderManager.php:233`
dynamic class construction with instantiation at `:240` (checked
today), `Storage` (8 files) live with named includers (checked
today), the `Database` directory holding 1 file with 0 class
declarations (excluded), `I18n` already registered (A106), and the
empty Alerts, Backup, Map, SEO, UI, Customer, Farmer, Queue,
Training, Core and Operations directories; `Security` holds 6
files, all checked here, of which 3 siblings below are live and the
4 in-scope classes in 3 files are proved without a live includer.
Evidence: FQCN fragments for all in-scope names in single-escaped
and double-escaped spellings return 0 in every live tree (public
text sources), except `Security\CSRFProtection` whose only `app/`
hits are the two in `FinancialService.php` accounted above (import
at `:22`, comment at `:15`); word `RBACManager` over `app/` returns
only its own file (definition at `RBACService.php:16`, self-calls at
`:266`/`:272`) plus the distinct Middleware class below;
`AccessDeniedException` word hits are only the own file (docblock at
`:235`, throw at `:250`, definition at `:258`) plus the distinct
Middleware class; `new RBACManager` and `RBACManager::class` forms
return 0 in `app/`; helpers `check_permission` and
`enforce_permission` return only their own definitions at
`RBACService.php:263` and `:269`; `new RateLimiter` in `app/`
returns only the own top-level call at `RateLimitService.php:167`
and `RateLimiter::class` returns 0; direct filename includes of
`RBACService.php` return 0 in `app/`, and the only
`RateLimitService.php` path mention in `app/` is the `file_exists`
text check at `SecurityTestSuite.php:367` with `file_get_contents`
at `:371`, which reads the file as text and never includes it; all
in-scope names return 0 in `app/Services/DependencyContainer.php`
(audit of its `cache` singleton at `:388` is an anonymous class, not
these classes) and in `scripts/run_all_crons.php`. Distinct live
classes excluded by full name, never archived under this entry:
`Http\Middleware\RBACManager` (namespace at
`app/Http/Middleware/RBACManager.php:3`, class at `:12`, used
throughout `app/` including `AdminController.php:12` import),
`Http\Middleware\AccessDeniedException` (class at
`app/Http/Middleware/AccessDeniedException.php:11`, imported at
`AccessControlMiddleware.php:7`), `App\Middleware\RateLimiter`
(class at `app/Middleware/RateLimiter.php:4`, require_once includers
in employee and auth controllers), `Cache\RedisRateLimiter` (class
at `app/Services/Cache/RedisRateLimiter.php:18`), and the global
Helpers CSRFProtection class (`app/Helpers/CSRFProtection.php:6`
with `csrfField` at `:79` that the views actually call unqualified).
Live siblings, likewise never archived under this entry:
`Security\SecurityService` (namespace at
`app/Services/Security/SecurityService.php:3`, class at `:12`, live
through the root wrapper at `app/Services/SecurityService.php:5`
import and `:12` extends), `Security\ComplianceService` (namespace
at `app/Services/Security/ComplianceService.php:3`, class at `:8`,
use at `app/Http/Controllers/Admin/ComplianceController.php:5` and
instantiation at `:14`), and `Security\SecurityTestSuite`
(namespace at `app/Services/Security/SecurityTestSuite.php:3`, class
at `:7`, use at
`app/Http/Controllers/Admin/SecurityTestController.php:5` and
instantiation at `:24`). Verdict per class: `Security\RBACManager`,
`Security\AccessDeniedException`, `Legacy\RateLimiter` and
`Security\CSRFProtection` each stay in place until steps 3–6 are
executed as their own change; never archive or delete any of them
outside a steps 3–6 change (AccessDeniedException only ever moves
with RBACManager's own archival change, and CSRFProtection only
when its sole dead includer FinancialService is dealt with in the
same change), and never archive any distinct live class named above
under this entry.

## Registered zero-includer classes — `Monitoring\MonitoringService` + `Monitoring\LoggingService`, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`, distinguished by FULL class name:
`Monitoring\MonitoringService` (namespace at
`app/Services/Monitoring/MonitoringService.php:3`, class at
`MonitoringService.php:11`, constructor at `:19` instantiating
LoggingService at `MonitoringService.php:22`) and
`Monitoring\LoggingService` (namespace at
`app/Services/Monitoring/LoggingService.php:3`, class at
`LoggingService.php:12`, instantiated only at
`MonitoringService.php:22` inside the same namespace, so
dead-by-transitivity if MonitoringService has no live includer) have
zero live includers. Bounded sample: Services total 561 php files
per the A124 count recorded 2026-12-16; depth-checked before today
are `Archives` (28 files, 0 classes, excluded), `Business` (A124),
`Caching` (A126), `Utility` (A128), `Finance` (A129), `Property`
(A130), `Admin` twins (A131), `Auth` (A132), `Performance` (A133),
`Payroll` (A134) and `Security` (A135), with spot-count exclusions
live `Cache` (3 files), `Async` (1), `Loan` (3), `Loyalty` (1),
`Experimentation` (1) and `Messenger` (1), coordinator depth-checks
finding Bulk, File, Backoffice, Campaign, Document, Esign, Features,
Media, ML, PDF, Pricing, Sales, Scheduler, User, AgenticAI, Booking,
Gamification, KYC, HR, CRM, Gateway, Filing, Legal, Notification,
sampled Land, Providers and Storage live, the `Database` directory
holding 1 file with 0 class declarations (excluded), `I18n` already
registered (A106), and the empty Alerts, Backup, Map, SEO, UI,
Customer, Farmer, Queue, Training, Core and Operations directories;
`Monitoring` holds 6 files, all checked here, of which
RequestService is already registered in A104, 3 siblings below are
live, and the 2 in-scope classes are proved without a live includer.
Evidence: FQCN fragments `Monitoring\MonitoringService` and
`Monitoring\LoggingService` in single-escaped and double-escaped
spellings return 0 in every live tree (public text sources);
`new MonitoringService` returns 0 in `app/` and the only
`MonitoringService.php` path mention in `scripts/` is the text-scan
list at `analyze_services.php:48` whose loop at `:56-61` only calls
`file_exists` and `file_get_contents` and never includes the file;
word `MonitoringService` returns 0 in `routes/ config/ tests/` and
in `public/`, and in `app/Services/DependencyContainer.php` and
`scripts/run_all_crons.php`; every `new LoggingService` hit in
`app/` resolves by use import to the distinct root class below (for
example `TaskController.php:7` import `use App\Services\LoggingService`
with instantiation at `TaskController.php:23`) except
`MonitoringService.php:22` itself, and `new LoggingService` returns
0 in `scripts/ routes/ tests/`; `Monitoring\LoggingService` returns
0 in `scripts/ routes/ tests/`. Distinct live classes excluded by
full name, never archived under this entry: root
`App\Services\LoggingService` (namespace at
`app/Services/LoggingService.php:3`, class at
`LoggingService.php:14` — the class every other `new LoggingService`
in `app/` actually instantiates) and
`Core\Performance\PerformanceMonitoringService` (already
distinguished at lines 1556-1557). Live siblings, likewise never
archived under this entry: `Monitoring\SystemHealthService`
(namespace at `app/Services/Monitoring/SystemHealthService.php:2`,
class at `SystemHealthService.php:9`, use at
`app/Http/Controllers/Admin/SystemHealthController.php:5` and
instantiation at `:14`), `Monitoring\HealthAlertService` (namespace
at `app/Services/Monitoring/HealthAlertService.php:3`, class at
`HealthAlertService.php:22`, FQCN instantiation at
`app/Http/Controllers/MonitoringController.php:80`),
`Monitoring\ErrorTrackerService` (namespace at
`app/Services/Monitoring/ErrorTrackerService.php:3`, class at
`ErrorTrackerService.php:22`, FQCN static calls at
`MonitoringController.php:73` and use at
`app/Http/Controllers/BaseController.php:8`), and
`Monitoring\RequestService` already registered in A104 and not
re-registered here. Verdict per class: `Monitoring\MonitoringService`
and `Monitoring\LoggingService` each stay in place until steps 3–6
are executed as their own change (LoggingService only ever moves
with MonitoringService's own archival change); never archive or
delete either outside a steps 3–6 change, and never archive any
distinct live class named above under this entry.

## Registered zero-includer classes — two `App\Services\Payment` classes, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`, distinguished by FULL class name:
`Payment\RazorpayService` (namespace at
`app/Services/Payment/RazorpayService.php:7`, class at
`RazorpayService.php:12`, constructor at `:28`) and
`Payment\PaymentGatewayService` (namespace at
`app/Services/Payment/PaymentGatewayService.php:3`, class at
`PaymentGatewayService.php:17`, constructor at `:25`) have no live
production includer. Bounded sample: Services total 561 php files
per the A124 count recorded 2026-12-16; depth-checked before today
are `Archives` (28 files, 0 classes, excluded), `Business` (A124),
`Caching` (A126), `Utility` (A128), `Finance` (A129), `Property`
(A130), `Admin` twins (A131), `Auth` (A132), `Performance` (A133),
`Payroll` (A134), `Security` (A135) and `Monitoring` (A136), with
spot-count exclusions live `Cache` (3 files), `Async` (1), `Loan`
(3), `Loyalty` (1), `Experimentation` (1) and `Messenger` (1),
coordinator depth-checks finding Bulk, File, Backoffice, Campaign,
Document, Esign, Features, Media, ML, PDF, Pricing, Sales, Scheduler,
User, AgenticAI, Booking, Gamification, KYC, HR, CRM, Gateway,
Filing, Legal, Notification, sampled Land, Providers and Storage
live, the `Database` directory holding 1 file with 0 class
declarations (excluded), `I18n` already registered (A106), and the
empty Alerts, Backup, Map, SEO, UI, Customer, Farmer, Queue,
Training, Core and Operations directories; `Payment` holds 7 files,
all checked here, of which 5 siblings below are live and the 2
in-scope classes hang only off already-registered zero classes.
Evidence: the sole app instantiation of `Payment\RazorpayService`
is the root `PaymentController.php:15` (`new RazorpayService()` via
import at `PaymentController.php:6`), and that controller is itself
the A123-registered zero-route class — RazorpayService is
dead-by-transitivity through it; `ForeclosureService.php:6`
(`app/Services/ForeclosureService.php`) also imports this class but
that import is unused (sole RazorpayService occurrence in that
file, no instantiation) and is not an includer; FQCN fragments
`Payment\RazorpayService` in single-escaped spelling return only
those two import lines in `app/` and 0 in `routes/ scripts/ config/
public/ tests/`, double-escaped returns 0 in the live trees. The
sole app instantiation of `Payment\PaymentGatewayService` is
`AI\WorkflowEngine.php:596` (inside its payment-node method at
`:588`), and WorkflowEngine is itself the A105-registered
zero-includer class — PaymentGatewayService is likewise
dead-by-transitivity; its remaining hits are tests-only references
at `deep_system_validator.php:20`
(`tests/deep_system_validator.php`) and
`comprehensive_test_runner.php:528`
(`tests/comprehensive_test_runner.php:196` string list, `:528`
instantiation), accounted here as test-only references that keep
the class keep-in-place without making it production-live; FQCN
fragment `Payment\PaymentGatewayService` returns that one app hit
plus the three tests/ hits and 0 in `routes/ scripts/ config/
public/`. Both names return 0 in
`app/Services/DependencyContainer.php` and in
`scripts/run_all_crons.php`. Distinct live classes excluded by full
name, never archived under this entry: `Gateway\RazorpayService`
(namespace at `app/Services/Gateway/RazorpayService.php:17`, class
at `:24`, used at `EMIAutoPaymentService.php:32` and
`scripts/payment_reconciliation_cron.php:188`),
`Payment\RazorpayGateway` (class at `RazorpayGateway.php:8`),
`Payment\PhonePeGateway` (class at `PhonePeGateway.php:9`),
`Payment\GPayGateway` (class at `GPayGateway.php:10`),
`Payment\PaymentGatewayInterface` (interface at
`PaymentGatewayInterface.php:11`) and
`Payment\EMIAutoPaymentService` (class at
`EMIAutoPaymentService.php:21`, live via
`EMIAutomationService.php:72`). Verdict per class:
`Payment\RazorpayService` and `Payment\PaymentGatewayService` each
stay in place until steps 3–6 are executed as their own change (each
only ever moves together with its dead sole includer's own archival
change); never archive or delete either outside a steps 3–6 change,
and never archive any distinct live Payment/Gateway class named
above under this entry. Registration only — no money behaviour
touched.

## Registered cron-and-script-only legacy wrapper — `App\Services\Voice\VoiceCallService`, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree (the protocol live-tree
list at lines 13-14 does not include `cron/`, which is exactly why
this lane must be registered): `Voice\VoiceCallService` (namespace at
`app/Services/Voice/VoiceCallService.php:3`, `use` alias for the
distinct parent at `:5`, class at `VoiceCallService.php:13` extending
`UnifiedVoiceService`, deprecated docblock at `:8-11` stating to use
`AI\VoiceService` instead, no-arg constructor at `:18`) has **no
includer in `app/` or `routes/`**, but is live through scripts/cron
sites that must be rewired before any archival. Bounded sample:
Services total 561 php files per the A124 count recorded 2026-12-16;
depth-checked before today are `Archives` (28 files, 0 classes,
excluded), `Business` (A124), `Caching` (A126), `Utility` (A128),
`Finance` (A129), `Property` (A130), `Admin` twins (A131), `Auth`
(A132), `Performance` (A133), `Payroll` (A134), `Security` (A135),
`Monitoring` (A136) and `Payment` (A137), with spot-count exclusions
live `Cache` (3 files), `Async` (1), `Loan` (3), `Loyalty` (1),
`Experimentation` (1) and `Messenger` (1), coordinator depth-checks
finding Bulk, File, Backoffice, Campaign, Document, Esign, Features,
Media, ML, PDF, Pricing, Sales, Scheduler, User, AgenticAI, Booking,
Gamification, KYC, HR, CRM, Gateway, Filing, Legal, Notification,
sampled Land, Reports, Marketing, Lead, Providers and Storage live,
the `Database` directory holding 1 file with 0 class declarations
(excluded), `I18n` already registered (A106), `Localization` live
and excluded, and the empty Alerts, Backup, Map, SEO, UI, Customer,
Farmer, Queue, Training, Core, Operations and Analytics directories;
`Voice` holds 5 files, all checked here, of which 4 siblings below
are live in `app/` and this class is proved cron-and-script-only.
Evidence: word `VoiceCallService` over `app/` returns only its own
docblock at `:8`, its own definition at `VoiceCallService.php:13`,
and the distinct parent file mentions at
`app/Services/AI/VoiceService.php:18` (consolidation docblock) and
`:849` (migrated-methods comment) — never an includer;
`new VoiceCallService` and `VoiceCallService::class` forms return 0
in `app/`; word `VoiceCallService` returns 0 in each of `routes/
config/ public/ tests/`; in `scripts/` it returns only the test
harness at `scripts/test_voice.php:3` (use) and `test_voice.php:5`
(instantiation), and no reference to `test_voice.php` exists in
`scripts/run_all_crons.php`; in `cron/` it returns the use at
`cron/auto_dialer.php:11`, the instantiation at `auto_dialer.php:43`
and the `initiateCall` call at `auto_dialer.php:129`; the name
returns 0 in `app/Services/DependencyContainer.php` and in
`scripts/run_all_crons.php`; the Linux crontab documented at
`TELEPHONY_DEPLOYMENT.md:107` (`docs/TELEPHONY_DEPLOYMENT.md`)
schedules `cron/auto_dialer.php` every five minutes. Distinct
parent excluded by full name, never archived under this entry:
`AI\VoiceService` (namespace at `app/Services/AI/VoiceService.php:3`,
class at `VoiceService.php:41`, consolidation docblock at `:17-25`
listing this class at `:18` only as a migrated source). Live
siblings, likewise never archived under this entry:
`Voice\TwiMLBuilder` (namespace at
`app/Services/Voice/TwiMLBuilder.php:3`, class at
`TwiMLBuilder.php:33`, use at
`app/Http/Controllers/Api/TwilioVoiceWebhookController.php:8` and
instantiation at `:400`), `Voice\TwilioVoiceService` (namespace at
`app/Services/Voice/TwilioVoiceService.php:3`, class at
`TwilioVoiceService.php:13` extending the same aliased parent, use at
`TwilioVoiceWebhookController.php:7` and instantiation at `:32`),
`Voice\AsteriskService` (namespace at
`app/Services/Voice/AsteriskService.php:3`, class at
`AsteriskService.php:22`, FQCN instantiation at
`app/Http/Controllers/Admin/AICallingController.php:519` and
`app/Http/Controllers/Admin/SIMCallingController.php:29`), and
`Voice\AIVoicePipeline` (namespace at
`app/Services/Voice/AIVoicePipeline.php:3`, class at
`AIVoicePipeline.php:13`, FQCN instantiation at
`app/Http/Controllers/Api/AutoDialerController.php:934` with the
`processTurn` call at `:935`; the short-name `new AIVoicePipeline()`
at `AIBotController.php:137` does NOT resolve to this class — that
file is in the Front namespace at `:3` with no such import among its
imports at `:5-9` and the call sitting in a try caught at `:139-141`
— so it must not be counted as an includer and must not be fixed
under this task). Verdict: `Voice\VoiceCallService` stays in place
as a cron-and-script-only legacy wrapper until steps 3–6 are
executed as their own change that first rewires `auto_dialer.php:43`
and `test_voice.php:5`; never archive or delete it outside such a
change, and never archive any live sibling under this entry.
Registration only — no live-dialing behaviour touched (live AI
dialing remains owner-gated).

## Registered dead-by-transitivity remainder — six `App\Services\Commission` types, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/`, distinguished by FULL class name: six remainder
types in the `App\Services\Commission` namespace have no live
includer outside their own dead cluster —
`Commission\CommissionStrategy` interface (namespace at
`app/Services/Commission/CommissionStrategy.php:3`, interface at
`CommissionStrategy.php:12`, `calculate` signature returning
CommissionResult at `:21`), `Commission\CommissionResult` (namespace
at `app/Services/Commission/CommissionResult.php:3`, class at
`CommissionResult.php:12`), and the four strategies
`Commission\Strategies\DirectSaleStrategy` (namespace at
`app/Services/Commission/Strategies/DirectSaleStrategy.php:3`, class
at `DirectSaleStrategy.php:15`), `InvestmentStrategy` (namespace at
`:3`, class at `InvestmentStrategy.php:15`), `SalaryStrategy`
(namespace at `:3`, class at `SalaryStrategy.php:15`) and
`PayoutStrategy` (namespace at `:3`, class at
`PayoutStrategy.php:15`), each in its own file under
`app/Services/Commission/Strategies/`. Bounded sample: Services
total 561 php files per the A124 count recorded 2026-12-16;
depth-checked before today are `Archives` (28 files, 0 classes,
excluded), `Business` (A124), `Caching` (A126), `Utility` (A128),
`Finance` (A129), `Property` (A130), `Admin` twins (A131), `Auth`
(A132), `Performance` (A133), `Payroll` (A134), `Security` (A135),
`Monitoring` (A136), `Payment` (A137) and `Voice` (A138), with
spot-count exclusions live `Cache` (3 files), `Async` (1), `Loan`
(3), `Loyalty` (1), `Experimentation` (1) and `Messenger` (1),
coordinator depth-checks finding Bulk, File, Backoffice, Campaign,
Document, Esign, Features, Media, ML, PDF, Pricing, Sales, Scheduler,
User, AgenticAI, Booking, Gamification, KYC, HR, CRM, Gateway,
Filing, Legal, Notification, sampled Land, Reports, Marketing, Lead,
Providers, Storage and Accounting (20 files, live through
MoneyWorkflowService typed properties at lines 51-67 with
instantiations at lines 72-88), the `Database` directory holding 1
file with 0 class declarations (excluded), `I18n` already registered
(A106), `Localization` live and excluded, and the empty Alerts,
Backup, Map, SEO, UI, Customer, Farmer, Queue, Training, Core,
Operations and Analytics directories; `Commission` holds 7 files
with 7 types, all checked here, of which CommissionEngine is
already registered in A105 and excluded as already registered, and
the 6 remainder types below are proved dead-by-transitivity through
it. Evidence: the six remainder names over `app/` return only
Commission-namespace files (53 hits inside `app/Services/Commission/`,
0 outside it) — their own definitions, the four strategies' imports
and `implements` declarations and internal `CommissionResult`
returns, plus the sole includer `CommissionEngine` (namespace at
`app/Services/Commission/CommissionEngine.php:3`, class at `:15`)
auto-registering the four strategies by FQCN instantiation at
`CommissionEngine.php:33` through `:36` with `CommissionResult`
instantiated at `:115`, and CommissionEngine itself registered as
zero-includer in A105 at lines 400-406 (prior evidence only, never
sole proof — the recount here is independent); the six names return
0 in each of `routes/ scripts/ config/ public/ tests/`; word
`Commission` returns 0 in `app/Services/DependencyContainer.php`,
and `scripts/run_all_crons.php` references only the distinct live
`MLMCommissionEngine`/`HybridCommissionEngine` classes. Distinct
live classes excluded by full name, never archived under this
entry: `HybridCommissionEngine` at
`app/Services/HybridCommissionEngine.php:29` and
`MLMCommissionEngine` at `app/Services/MLM/MLMCommissionEngine.php:34`,
both already distinguished at lines 401-403. Verdict per type:
`Commission\CommissionStrategy`, `Commission\CommissionResult`,
`DirectSaleStrategy`, `InvestmentStrategy`, `SalaryStrategy` and
`PayoutStrategy` each stay in place until steps 3–6 are executed as
their own change (each only ever moves together with
CommissionEngine's own archival change); never archive or delete any
of them outside a steps 3–6 change, and never archive
`HybridCommissionEngine` or `MLMCommissionEngine` under this entry.
Registration only — no money behaviour touched.

## Registered zero-includer class — `App\Services\Communication\MediaLibraryService`, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: `Communication\MediaLibraryService` (namespace at
`app/Services/Communication/MediaLibraryService.php:3`, class at
`MediaLibraryService.php:13`, required-argument constructor at
`MediaLibraryService.php:23`) has zero live includers. Bounded
sample: Services total 561 php files per the A124 count recorded
2026-12-16; depth-checked before today are `Archives` (28 files,
0 classes, excluded), `Business` (A124), `Caching` (A126), `Utility`
(A128), `Finance` (A129), `Property` (A130), `Admin` twins (A131),
`Auth` (A132), `Performance` (A133), `Payroll` (A134), `Security`
(A135), `Monitoring` (A136), `Payment` (A137), `Voice` (A138) and
`Commission` remainder (A139), with spot-count exclusions live
`Cache` (3 files), `Async` (1), `Loan` (3), `Loyalty` (1),
`Experimentation` (1) and `Messenger` (1), coordinator depth-checks
finding Bulk, File, Backoffice, Campaign, Document, Esign, Features,
Media, ML, PDF, Pricing, Sales, Scheduler, User, AgenticAI, Booking,
Gamification, KYC, HR, CRM, Gateway, Filing, Legal, Notification,
sampled Land, Providers, Storage and Accounting live, the `Database`
directory holding 1 file with 0 class declarations (excluded),
`I18n` already registered (A106), `Localization` live and excluded,
and the empty Alerts, Backup, Map, SEO, UI, Customer, Farmer, Queue,
Training, Core, Operations and Analytics directories; `Communication`
holds 23 files and 23 classes (the `Notification` subdir is empty,
0 files), all checked here, of which 22 siblings are live and only
this class is proved without an includer (live siblings re-verified
by namespace grep today, e.g. `TemplateService` via
`EmailService.php:297` `new \App\Services\Communication\TemplateService()`
at `app/Services/Communication/EmailService.php:297`, Gateway
`safeMake` dispatch at `CommunicationGateway.php:353`
`app/Services/Gateway/CommunicationGateway.php`). Evidence: FQCN
`Communication\MediaLibraryService` in single-escaped and
double-escaped spellings returns 0 in every live tree including
`cron/` (public text sources; raw-byte hits inside
`public/downloads/*.apk` Flutter binaries are not includers); word
`MediaLibraryService` over `app/` returns only its own definition at
`MediaLibraryService.php:13` plus the distinct Media twin below —
the only `new MediaLibraryService()` hit resolves by import at
`MediaLibraryController.php:6` to `Media\MediaLibraryService`
(instantiated at `MediaLibraryController.php:15`, typed property at
`:10`); `MediaLibraryService::class` returns 0 in `app/`; the name
returns 0 in `app/Services/DependencyContainer.php`,
`scripts/run_all_crons.php` and `routes/router.php`; in `testing/`
the only hit is the mismatch-report path string at
`mismatch_files.txt:92` (`testing/mismatch_files.txt`), a report
artifact outside the live trees. Distinct live twin excluded by
full name, never archived under this entry: `Media\MediaLibraryService`
(class at `MediaLibraryService.php:14` in
`app/Services/Media/MediaLibraryService.php`, imported at
`MediaLibraryController.php:6` and instantiated at
`MediaLibraryController.php:15`). Verdict:
`Communication\MediaLibraryService` stays in place until steps 3–6
are executed as their own change; never archive or delete it outside
a steps 3–6 change, and never archive the distinct
`Media\MediaLibraryService` twin under this entry.

## Registered zero-includer classes — six `AI\Agents\specialized` agents, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: six classes in `Agents\specialized` exist only as
Autoloader registrations with no live includer —
`ContentCreationAgent` (namespace `App\Services\AI\Agents\specialized`
at `app/Services/AI/Agents/specialized/ContentCreationAgent.php:3`,
class at `ContentCreationAgent.php:11`, extends BaseAgent),
`ResearchAgent` (namespace at
`app/Services/AI/Agents/specialized/ResearchAgent.php:3`, class at
`ResearchAgent.php:11`), `LeadGenerationAgent` (namespace at
`app/Services/AI/Agents/specialized/LeadGenerationAgent.php:3`, class
at `LeadGenerationAgent.php:13`), `DataAnalysisAgent` (namespace at
`app/Services/AI/Agents/specialized/DataAnalysisAgent.php:3`, class
at `DataAnalysisAgent.php:11`), `RecommendationAgent` (namespace at
`app/Services/AI/Agents/specialized/RecommendationAgent.php:3`, class
at `RecommendationAgent.php:13`) and `EMICollectionAgent` (namespace
at `app/Services/AI/Agents/specialized/EMICollectionAgent.php:3`,
class at `EMICollectionAgent.php:14`), each `extends BaseAgent`
(abstract parent at `app/Services/AI/Agents/BaseAgent.php:16`).
Bounded sample: Services total 561 php files per the A124 count
recorded 2026-12-16; depth-checked before today are `Archives` (28
files, 0 classes, excluded), `Business` (A124), `Caching` (A126),
`Utility` (A128), `Finance` (A129), `Property` (A130), `Admin` twins
(A131), `Auth` (A132), `Performance` (A133), `Payroll` (A134),
`Security` (A135), `Monitoring` (A136), `Payment` (A137), `Voice`
(A138), `Commission` remainder (A139) and `Communication` (A140),
with spot-count exclusions live `Cache` (3 files), `Async` (1),
`Loan` (3), `Loyalty` (1), `Experimentation` (1) and `Messenger`
(1), coordinator depth-checks finding Bulk, File, Backoffice,
Campaign, Document, Esign, Features, Media, ML, PDF, Pricing, Sales,
Scheduler, User, AgenticAI, Booking, Gamification, KYC, HR, CRM,
Gateway, Filing, Legal, Notification, sampled Land, Reports,
Marketing, Lead, Providers, Storage and Accounting live, the
`Database` directory holding 1 file with 0 class declarations
(excluded), `I18n` already registered (A106), `Localization` live
and excluded, and the empty Alerts, Backup, Map, SEO, UI, Customer,
Farmer, Queue, Training, Core, Operations and Analytics directories;
`AI` holds 55 files, all checked here at branch level, with the
`specialized` sub-branch (6 files, 6 classes, all checked) in
scope and the other AI files excluded as not depth-checked here.
Evidence: the six names over `app/` return only their own
definitions plus the Autoloader classmap registrations at
`Autoloader.php:266-280` (`app/Core/Autoloader.php`) — both the
correct `Agents\specialized` spellings at `Autoloader.php:267`,
`:272`, `:274`, `:276`, `:278` and `:280` and the typo
`users\specialized` spellings at `:266`, `:268`, `:273`, `:275`,
`:277` and `:279` (registration is not instantiation; any archival
change must remove these classmap lines in the same change, for both
spellings); the six names return 0 in each of `routes/ scripts/
config/ public/ tests/` and `cron/`; `new`/`::class` forms return 0
in `app/`; the names return 0 in
`app/Services/DependencyContainer.php`, `scripts/run_all_crons.php`
and `routes/router.php`; the AgenticAI orchestrator
(`AgentOrchestrator.php:45`, `runAgent` at
`app/Services/AgenticAI/AgentOrchestrator.php:45-52`) dispatches only
to its own `execute*` methods internally and never instantiates any
specialized class, and `ai_agents` appears only as a table-existence
check-list entry at `AIHealthMonitor.php:128`
(`app/Services/AI/AIHealthMonitor.php:127-128`), never as a class
includer. Distinct live classes excluded by full name, never
archived under this entry: the parent `BaseAgent`
(`BaseAgent.php:16`, abstract, implements AgentInterface), the
`AgentInterface`, and the top-level agents imported at
`AISystemController.php:18` through `:22`
(`SmartLeadQualifierAgent`, `PropertyMatchmakerAgent`,
`HindiConversationalBot`, `SmartSchedulerAgent`,
`MarketIntelligenceAgent` — the five `app/Services/AI/Agents/*`
siblings wired in the AI system controller). Verdict per class:
`ContentCreationAgent`, `ResearchAgent`, `LeadGenerationAgent`,
`DataAnalysisAgent` and `RecommendationAgent` each stay in place
until steps 3–6 are executed as their own change that also removes
their Autoloader classmap registrations (both spellings); never
archive or delete any of them outside such a change, and never
archive the parent/interface/top-level agents named above under this
entry. `EMICollectionAgent` was archived to
`_archive/dead_ai_services/` on 2026-12-22 with both classmap
registrations removed (`Autoloader.php` old `:268` and `:272`) as
that steps 3–6 change; its former live path no longer exists.

## Registered zero-includer classes — two `AI\modules` classes, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: `AI\modules\DataAnalyst` (namespace at
`app/Services/AI/modules/DataAnalyst.php:2`, class at
`DataAnalyst.php:10`) and `AI\modules\RecommendationEngine`
(namespace at `app/Services/AI/modules/RecommendationEngine.php:2`,
class at `RecommendationEngine.php:10`, constructor at `:13`
proxying the distinct root `RecommendationService` at `:14`) have no
live production includer. Bounded sample: Services total 561 php
files per the A124 count recorded 2026-12-16; depth-checked before
today are `Archives` (28 files, 0 classes, excluded), `Business`
(A124), `Caching` (A126), `Utility` (A128), `Finance` (A129),
`Property` (A130), `Admin` twins (A131), `Auth` (A132), `Performance`
(A133), `Payroll` (A134), `Security` (A135), `Monitoring` (A136),
`Payment` (A137), `Voice` (A138), `Commission` remainder (A139),
`Communication` (A140) and `AI\Agents\specialized` classes (A141),
with spot-count exclusions live `Cache` (3 files), `Async` (1),
`Loan` (3), `Loyalty` (1), `Experimentation` (1) and `Messenger`
(1), coordinator depth-checks finding Bulk, File, Backoffice,
Campaign, Document, Esign, Features, Media, ML, PDF, Pricing, Sales,
Scheduler, User, AgenticAI, Booking, Gamification, KYC, HR, CRM,
Gateway, Filing, Legal, Notification, sampled Land, Reports,
Marketing, Lead, Providers, Storage and Accounting live, the
`Database` directory holding 1 file with 0 class declarations
(excluded), `I18n` already registered (A106), `Localization` live
and excluded, and the empty Alerts, Backup, Map, SEO, UI, Customer,
Farmer, Queue, Training, Core, Operations and Analytics directories;
`AI` holds 55 files (39 top-level + 3 modules + 7 Agents + 6
specialized) with only the 3-file `modules` sub-namespace
depth-checked here and the other 46 AI files excluded as not
depth-checked; `modules` holds 3 files with 3 classes, all checked
here, of which 1 sibling below is live and the 2 in-scope classes
are proved without a live production includer. Evidence:
`AI\modules\DataAnalyst` FQCN fragment returns exactly 1 hit in
`app/` (the unused import at `AIDashboardController.php:8` — sole
occurrence in that file, no instantiation, static call or `::class`
— an unused import is a dead reference, not an includer) and 0 in
`routes/ scripts/ config/ public/ tests/ cron/`; word `DataAnalyst`
over `app/` returns only that import plus its own definition,
docblock and log strings inside its own file;
`AI\modules\RecommendationEngine` FQCN fragment (single-escaped)
returns exactly 1 hit in `app/` (the use at
`RecommendationAgent.php:6` in the A141-registered specialized
file, instantiated only there at `RecommendationAgent.php:24`) and
0 in `routes/ scripts/ config/ public/ tests/ cron/`,
double-escaped spelling 0 everywhere — so RecommendationEngine is
dead-by-transitivity through the already-registered zero-instantiation
RecommendationAgent; both names return 0 in
`app/Services/DependencyContainer.php`, `scripts/run_all_crons.php`,
`routes/router.php` and the Autoloader classmap (unlike the A141
specialized classes, these two have no classmap registrations to
remove). Distinct live classes excluded by full name, never archived
under this entry: top-level `AI\RecommendationEngine` (namespace at
`app/Services/AI/RecommendationEngine.php:8`, class at `:12`, use at
`app/Http/Controllers/Front/AIBotController.php:7` with instantiation
at `:242`, use at `app/Http/Controllers/Api/AIAgentApiController.php:9`
with instantiation at `:903`, and FQCN instantiation at
`ExecutiveAIService.php:27`) and root `App\Services\RecommendationService`
(class at `RecommendationService.php:12` in
`app/Services/RecommendationService.php`, the class the modules
RecommendationEngine proxies at its `:14`). Live sibling, likewise
never archived under this entry: `AI\modules\NLPProcessor`
(namespace at `app/Services/AI/modules/NLPProcessor.php:2`, class at
`NLPProcessor.php:10`, use at
`app/Services/AI/AIHealthMonitor.php:5` with direct include at `:64`
and instantiation at `AIHealthMonitor.php:65`). Verdict per class:
`AI\modules\DataAnalyst` and `AI\modules\RecommendationEngine` each
stay in place until steps 3–6 are executed as their own change (the
RecommendationEngine only ever moves together with
RecommendationAgent's own archival change); never archive or delete
either outside a steps 3–6 change, and never archive any distinct
live class named above under this entry.

## Registered LIVE Agents branch — five top-level agents + structural BaseAgent/AgentInterface, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: the five top-level concrete agents in
`app/Services/AI/Agents/` are LIVE, not zero-includer, and this entry
exists so a future zero-scan cannot misread them as dead —
`SmartLeadQualifierAgent` (class at `SmartLeadQualifierAgent.php:23`),
`PropertyMatchmakerAgent` (class at
`PropertyMatchmakerAgent.php:22`), `HindiConversationalBot` (class at
`HindiConversationalBot.php:25`), `SmartSchedulerAgent` (class at
`SmartSchedulerAgent.php:17`) and `MarketIntelligenceAgent` (class at
`MarketIntelligenceAgent.php:23`), with structural
`BaseAgent` (abstract class at `BaseAgent.php:16`, implements
AgentInterface) and `AgentInterface` (interface at
`AgentInterface.php:7`). Bounded sample: Services total 561 php
files per the A124 count recorded 2026-12-16; `AI` holds 55 files
(39 top-level + 3 modules + 7 Agents + 6 specialized) with the full
7-file `Agents` branch accounted here (`specialized` six already
registered in A141, `modules` in A142, the remaining depth-checked
namespaces as recorded in A124-A142). Evidence of liveness: imports
at `AISystemController.php:18` through `:22`
(`app/Http/Controllers/Admin/AISystemController.php`), the `::class`
map at `:45-49`, instantiations at `AISystemController.php:105`
(SmartLeadQualifier), `:110` (PropertyMatchmaker), `:115`
(HindiConversationalBot), `:120` (SmartScheduler), `:131`
(MarketIntelligence) plus `:240` (HindiConversationalBot) and `:257`
(MarketIntelligenceAgent), and `PropertyMatchmakerAgent` use at
`PropertyMatchmakerController.php:6`
(`app/Http/Controllers/Api/PropertyMatchmakerController.php`) with
instantiation at `PropertyMatchmakerController.php:14`; the
controller is routed at `routes/ai.php:8` through `:14` and
`routes/web.php:4445` through `:4451`. Structural anchors:
`extends BaseAgent` over `app/Services/AI/` returns exactly the six
A141 specialized classes and nothing else, so BaseAgent and
AgentInterface are load-bearing structure for both the live five and
the registered specialized six. Verdict per class:
`SmartLeadQualifierAgent`, `PropertyMatchmakerAgent`,
`HindiConversationalBot`, `SmartSchedulerAgent`,
`MarketIntelligenceAgent`, `BaseAgent` and `AgentInterface` are LIVE
keep-in-place; never archive or delete any of them outside a steps
3–6 change that also rewires `AISystemController` and
`PropertyMatchmakerController`, and no zero-includer claim is made
for the five concrete agents under this entry.

## Registered zero-production-includer classes — four `App\Services\AI` legacy wrappers, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: four top-level legacy wrapper classes in
`app/Services/AI/` have no live production includer —
`ConversationalAIService` (namespace `App\Services\AI`, class at
`ConversationalAIService.php:13`, extends UnifiedAIService),
`AIAdvancedAgent` (class at `AIAdvancedAgent.php:13`, extends
UnifiedAIService), `RAGAgent` (class at `RAGAgent.php:19`, extends
RAGService) and `DocumentGeneratorService` (class at
`DocumentGeneratorService.php:13`, extends UnifiedDocumentService).
Bounded sample: Services total 561 php files per the A124 count
recorded 2026-12-16; `AI` holds 55 files with only these 4 top-level
wrapper files depth-checked here and the other top-level AI files
excluded as not depth-checked, specialized already registered in
A141 and modules in A142, the remaining depth-checked namespaces as
recorded in A124-A143. Evidence: the four names over `app/` return
only their own definitions and docblocks plus the `AIService.php:17`
through `:22` consolidation doc (`app/Services/AI/AIService.php`),
the `RAGService.php:8` consolidation docblock, the
`DocumentService.php:21` docblock mention and the
`SmartAIController.php:358` log string
(`app/Http/Controllers/SmartAIController.php`) — never a production
includer; the four names return 0 in each of `routes/ config/ tests/
cron/`, in `app/Services/DependencyContainer.php`, in
`scripts/run_all_crons.php`, in `routes/router.php` and in the
Autoloader classmap. Accounted non-production sites (not includers):
the test harness at `scripts/test_conversational_ai.php:3` (use) and
`test_conversational_ai.php:5` (instantiation), the `analyze_services.php:52`
path string (`scripts/analyze_services.php`), and the migration
comment at `scripts/migrate_conversation_tables.php:3` — test-script
and text-scan references that keep the files keep-in-place without
making them production-live. Live wrapper excluded by full name,
never archived under this entry: `AI\AIGeminiChatbotService` (use at
`GeminiChatbotController.php:5` in
`app/Http/Controllers/Api/GeminiChatbotController.php`, instantiation
at `GeminiChatbotController.php:18`). Verdict per class:
`ConversationalAIService`, `AIAdvancedAgent`, `RAGAgent` and
`DocumentGeneratorService` each stay in place until steps 3–6 are
executed as their own change; never archive or delete any of them
outside a steps 3–6 change, and never archive the live
`AIGeminiChatbotService` under this entry. Registration only — no
behaviour touched.

## Registered script-only / zero-includer classes — `AI\RAGEmbeddingService` + `Legacy\OllamaClient`, KEPT pending archive steps 3–6 (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: `AI\RAGEmbeddingService` (namespace at
`app/Services/AI/RAGEmbeddingService.php:32`, class at
`RAGEmbeddingService.php:34` extending RAGService, deprecated
docblock at `RAGEmbeddingService.php:6` stating to use
`AI\RAGService` instead) has no app/ production includer — its sole
includer is the manual CLI `scripts/reembed_rag_chunks.php:26`
(`RAGEmbeddingService::getInstance()`, with `getHealth` at `:29`),
absent from `scripts/run_all_crons.php` — and `Legacy\OllamaClient`
(namespace `App\Services\Legacy` at
`app/Services/AI/OllamaClient.php:3` — namespace/directory mismatch:
the file lives in the AI directory but declares the Legacy namespace
— class at `OllamaClient.php:9`) has no includer at all, its only
instantiation being its own helper `getOllamaClient` at
`OllamaClient.php:124` (definition at `:123`). Bounded sample:
Services total 561 php files per the A124 count recorded 2026-12-16;
`AI` holds 55 files with only these 2 top-level files depth-checked
here and the other top-level AI files excluded as not depth-checked,
specialized already registered in A141, modules in A142, Agents
branch LIVE-registered in A143 and the four legacy wrappers in
A144, the remaining depth-checked namespaces as recorded in
A124-A144. Evidence: word `RAGEmbeddingService` over `app/` returns
only its own definition/docblock plus the parent
`AI\RAGService` consolidation doc at
`app/Services/AI/RAGService.php:8` and log strings inside `RAGService`
(e.g. `:121`, `:132`, `:1077`, `:1126`) and the `AIService.php:24`
consolidation doc — never an instantiation; word `OllamaClient`
over `app/` returns only its own definition, docblock and helper
lines in `OllamaClient.php`; both names return 0 in each of
`routes/ config/ public/ tests/` and `cron/`, in
`app/Services/DependencyContainer.php`, in `scripts/run_all_crons.php`,
in `routes/router.php` and in the Autoloader classmap (and the
reembed script is not scheduled there); the Archives report path
string at `AdvancedOptimizationReportService.php:1072` naming
`Services/Legacy/OllamaClient.php` is a report artifact outside the
live includer set. Distinct live classes excluded by full name,
never archived under this entry: parent `AI\RAGService` (namespace
at `app/Services/AI/RAGService.php:3`, class at
`RAGService.php:17`) and sibling `AI\RAGKnowledgeManager` (class at
`RAGKnowledgeManager.php:11`, live via use at
`AIAnalyticsController.php:11` and `::getInstance()` at
`AIAnalyticsController.php:22` in
`app/Http/Controllers/Api/AIAnalyticsController.php`). Verdict per
class: `AI\RAGEmbeddingService` stays in place as a script-only
legacy class until steps 3–6 are executed as their own change that
first rewires `scripts/reembed_rag_chunks.php:26`, and
`Legacy\OllamaClient` stays in place until steps 3–6; never archive
or delete either outside a steps 3–6 change, and never archive the
parent `AI\RAGService` or sibling `AI\RAGKnowledgeManager` under
this entry. Registration only — no behaviour touched.

## Registered LIVE twins — two `ExecutiveAIService` classes, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name and includer: two live classes share the short name
`ExecutiveAIService` with disjoint route families, and this entry
exists so a future short-name scan cannot wrongly archive either as
a duplicate — `AI\ExecutiveAIService` (namespace at
`app/Services/AI/ExecutiveAIService.php:3`, class at
`app/Services/AI/ExecutiveAIService.php:10`, singleton
`getInstance()` at `ExecutiveAIService.php:32`) and root
`App\Services\ExecutiveAIService` (namespace at
`app/Services/ExecutiveAIService.php:13`, class at
`ExecutiveAIService.php:20`). Bounded sample: Services total 561
php files per the A124 count recorded 2026-12-16; `AI` holds 55
files with only the AI-namespaced ExecutiveAIService file
depth-checked here among top-level AI files plus its root twin;
specialized registered in A141, modules in A142, Agents branch
LIVE-registered in A143, legacy wrappers in A144 and the remaining
depth-checked namespaces as recorded in A124-A145. Evidence of
liveness per twin: the AI-namespaced twin is live via use at
`Api\ExecutiveAIController.php:6`
(`app/Http/Controllers/Api/ExecutiveAIController.php`) and
`ExecutiveAIService::getInstance()` at
`Api\ExecutiveAIController.php:15`, routed at `routes/api.php:182`
through `:226` (12 handlers under `ApiAuthMiddleware`); the root
twin is live via use at `Admin\ExecutiveAIController.php:14`
(`app/Http/Controllers/Admin/ExecutiveAIController.php`) and
instantiation at `Admin\ExecutiveAIController.php:23`, routed at
`routes/ai.php:17` through `:19` and `routes/web.php:4453` through
`:4455`, plus use at `AiHubController.php:14`
(`app/Http/Controllers/Admin/AiHubController.php`) and instantiation
at `AiHubController.php:123` — every hit resolves to exactly one
twin by its import, and no hit is shared. Verdict per twin:
`AI\ExecutiveAIService` and `App\Services\ExecutiveAIService` are
both LIVE keep-in-place; never archive or delete either outside a
steps 3–6 change that also rewires its own includers and route
family, and no zero-includer claim is made for either class under
this entry.

## Registered LIVE predictive trio — `AI\SmartLeadAssignmentService` + `AI\LeadChurnPredictionService` + `AI\DemandForecastService`, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: three predictive AI services are LIVE in production paths
and registered nowhere in this file today (grep for each name returns
0 here) — `SmartLeadAssignmentService` (namespace at
`app/Services/AI/SmartLeadAssignmentService.php:24`, class at
`SmartLeadAssignmentService.php:29`), `LeadChurnPredictionService`
(namespace at `app/Services/AI/LeadChurnPredictionService.php:24`,
class at `LeadChurnPredictionService.php:30`, constructor at `:36`)
and `DemandForecastService` (namespace at
`app/Services/AI/DemandForecastService.php:25`, class at
`DemandForecastService.php:31`, constructor at `:37`). Bounded
sample: Services total 561 php files per the A124 count recorded
2026-12-16; `AI` holds 55 files with only these 3 top-level files
depth-checked here and the other top-level AI files excluded as not
depth-checked, specialized registered in A141, modules in A142,
Agents branch LIVE-registered in A143, legacy wrappers in A144,
RAGEmbedding/Ollama in A145 and ExecutiveAIService twins LIVE in
A146, the remaining depth-checked namespaces as recorded in
A124-A146. Evidence of liveness per class: SmartLeadAssignmentService
is imported at `AiMorningBriefController.php:15` and instantiated at
`AiMorningBriefController.php:258` (plus `:313`), at
`LeadController.php:195` (lead intake smart routing, plus `:201`,
`:240`, `:258`, `:330`), imported at `LeadFairnessController.php:5`
with `SmartLeadAssignmentService::class` reflection at `:28`, and
instantiated by the manual CLI at `reassign_stale_leads.php:57`
(`scripts/reassign_stale_leads.php`); LeadChurnPredictionService is
imported at `AiMorningBriefController.php:14` and instantiated at
`:226` (plus `:339`), instantiated at `LeadController.php:387`,
instantiated by the nightly runner at `run_all_crons.php:740`, and
imported/instantiated by the insight-digest cron at
`cron_ai_insight_digest.php:34` and `:60`; DemandForecastService is
imported at `AiMorningBriefController.php:13` and instantiated at
`AiMorningBriefController.php:220`, imported at
`PricingPreviewController.php:5` and instantiated at
`PricingPreviewController.php:39`, and imported/instantiated by the
insight-digest cron at `cron_ai_insight_digest.php:33` and
`cron_ai_insight_digest.php:88`. Verdict per class:
`SmartLeadAssignmentService`, `LeadChurnPredictionService` and
`DemandForecastService` are LIVE keep-in-place services running in
lead intake, the morning brief and the nightly cron lane; never
archive or delete any of them outside a steps 3–6 change that also
rewires every includer named above, and no zero-includer claim is
made for any of the three under this entry. Registration only — no
routing, churn-cache or pricing behaviour touched.

## Registered LIVE class — `App\Services\AI\VoiceProviderManager`, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: `AI\VoiceProviderManager` (namespace at
`app/Services/AI/VoiceProviderManager.php:3`, `use` alias for the
parent at `VoiceProviderManager.php:5`, class at
`VoiceProviderManager.php:13` extending UnifiedAIService,
constructor at `:18`) is LIVE through exactly one production
includer, and this entry exists so a future zero-scan cannot misread
that single-instantiation shape as dead. Bounded sample: Services
total 561 php files per the A124 count recorded 2026-12-16; `AI`
holds 55 files with only this 1 top-level file depth-checked here
plus its root twin, specialized registered in A141, modules in
A142, Agents branch LIVE-registered in A143, legacy wrappers in
A144, RAGEmbedding/Ollama in A145, ExecutiveAIService twins LIVE in
A146 and the predictive trio LIVE in A147, the remaining
depth-checked namespaces as recorded in A124-A147. Evidence: the
sole production instantiation is at `VoiceService.php:79`
(`$this->voiceProviderManager = new \App\Services\AI\VoiceProviderManager()`
in `app/Services/AI/VoiceService.php`, class at `VoiceService.php:41`),
and VoiceService itself is live via use at
`AIBotController.php:8` with instantiation at
`AIBotController.php:49` and use at
`app/Http/Controllers/Api/AutoDialerController.php:6` with
instantiation at `:38` — deleting AI\VoiceProviderManager would
fatal the live VoiceService constructor; remaining word hits in
`app/` are its own definition/docblock, the `VoiceService.php:23`
consolidation docblock mention and the `AIService.php:21`
consolidation doc, never another includer; the test harness at
`test_ai_full.php:78` (`scripts/test_ai_full.php`, use at `:10`,
`VoiceProviderManager::getInstance()` at `:78`) is accounted as a
test-only reference, not production inclusion. Distinct root twin
excluded by full name, never archived under this entry:
`App\Services\VoiceProviderManager` (namespace at
`app/Services/VoiceProviderManager.php:7`, class at
`app/Services/VoiceProviderManager.php:12`), live via use at
`cron_agentic_ai.php:13` (`scripts/cron_agentic_ai.php`) and
instantiation at `cron_agentic_ai.php:77` — every hit resolves to
exactly one twin by its import. Verdict: `AI\VoiceProviderManager`
is LIVE keep-in-place; never archive or delete it outside a steps
3–6 change that also rewires `VoiceService.php:79`, and no
zero-includer claim is made for it under this entry. Registration
only — no live-dialing behaviour touched.

## Registered LIVE structural parents — `AI\AIService` + `AI\VoiceService` + `AI\RAGService`, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: three structural parent services are LIVE and registered
nowhere in this file today (grep shows only in-entry mentions of the
distinct classes they parent) — `AI\AIService` (namespace at
`app/Services/AI/AIService.php:3`, class at `AIService.php:30`),
`AI\VoiceService` (namespace at
`app/Services/AI/VoiceService.php:3`, class at `VoiceService.php:41`)
and `AI\RAGService` (namespace at
`app/Services/AI/RAGService.php:3`, class at `RAGService.php:17`).
Bounded sample: Services total 561 php files per the A124 count
recorded 2026-12-16; `AI` holds 55 files with only these 3 top-level
parent files depth-checked here, A141-A148 accounted, specialized
already registered in A141, modules in A142, Agents branch
LIVE-registered in A143 and the remaining depth-checked namespaces
as recorded in A124-A148. Evidence of liveness per parent:
AIService is live through the `UnifiedAIService` alias extends at
`WhatsAppAIBot.php:5` (`use App\Services\AI\AIService as
UnifiedAIService` in `app/Services/WhatsAppAIBot.php`),
`AIManager.php:5` (`app/Services/AI/AIManager.php`) and
`AIGeminiChatbotService.php:5`
(`app/Services/AI/AIGeminiChatbotService.php`) — every alias hit
resolves to this class by full name; VoiceService is live via use
at `AIBotController.php:8` (`app/Http/Controllers/Front/AIBotController.php`)
with instantiation at `AIBotController.php:49`, and as the aliased
parent of `Voice\AIVoicePipeline` (use at `AIVoicePipeline.php:5`,
class extends UnifiedAIService at `AIVoicePipeline.php:13`); RAGService
is live via use at `RAGAdminController.php:5`
(`app/Http/Controllers/Admin/RAGAdminController.php`) with
`RAGService::getInstance()` at `RAGAdminController.php:22`, use at
`AiHubController.php:13` (`app/Http/Controllers/Admin/AiHubController.php`)
with `RAGService::getInstance()->getHealth()` at
`AiHubController.php:59`, and use at `SmartSearchService.php:10`
(`app/Services/SmartSearchService.php`) with
`RAGService::getInstance()` at `SmartSearchService.php:22`. These
three parents are exactly what a future short-name zero-scan would
misread as dead while their registered wrapper children (A144/A145)
still extend or reference them. Verdict per class: `AI\AIService`,
`AI\VoiceService` and `AI\RAGService` are LIVE structural parents,
keep-in-place; never archive or delete any of them outside a steps
3–6 change that also rewires every includer named above, and no
zero-includer claim is made for any of the three under this entry.
Registration only — no chat, voice-dialing or RAG behaviour touched.

## Registered LIVE class — `App\Services\Ai\AiCoachPacks`, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: `Ai\AiCoachPacks` (namespace `App\Services\Ai` at
`app/Services/AI/AiCoachPacks.php:5` — note the `Ai` capitalisation,
distinct from the `AI` namespace used by every other AI service —
class at `AiCoachPacks.php:7`, static `pack()` at
`AiCoachPacks.php:22`) is LIVE through a single view includer and is
registered nowhere in this file today (grep `AiCoachPacks` returns
0 here). Bounded sample: Services total 561 php files per the A124
count recorded 2026-12-16; `AI` holds 55 files with only this 1
top-level file depth-checked here and A141-A149 accounted,
specialized registered in A141, modules in A142, Agents branch
LIVE-registered in A143, legacy wrappers in A144, RAGEmbedding/Ollama
in A145, ExecutiveAIService twins LIVE in A146, predictive trio LIVE
in A147, VoiceProviderManager LIVE in A148 and structural parents
LIVE in A149, the remaining depth-checked namespaces as recorded in
A124-A149. Evidence: word `AiCoachPacks` over `app/` returns only
its own definition and the sole includer view
`app/views/_shared/ai_coach.php` (docblock at `:3`, `use` import at
`ai_coach.php:6`, `AiCoachPacks::pack($role)` at `:9` and
`AiCoachPacks::roleLabel[$role]` at `:11`); that view is live via
renders at `AiAssistantController.php:18`
(`app/Http/Controllers/Front/AiAssistantController.php`),
`AiCoachController.php:21`
(`app/Http/Controllers/Employee/AiCoachController.php`),
`Associate/AiCoachController.php:18`
(`app/Http/Controllers/Associate/AiCoachController.php`) and
`Agent/AiCoachController.php:18`
(`app/Http/Controllers/Agent/AiCoachController.php`); no other
`app/` includer exists, so the view is the single production path
to this class and deleting either breaks the AI coach surfaces on
all four portals. Verdict: `Ai\AiCoachPacks` is LIVE keep-in-place;
never archive or delete it outside a steps 3–6 change that also
rewires `app/views/_shared/ai_coach.php`, and no zero-includer claim
is made for it under this entry. Registration only — no coach
prompt content touched.

## Registered LIVE trio — `AI\IntentDetector` + `AI\LeadScorer` + `AI\SelfLearningAI`, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: three top-level AI services are LIVE in routed
production paths and registered nowhere in this file today (grep for
each name returns 0 here) — `IntentDetector` (namespace at
`app/Services/AI/IntentDetector.php:8`, class at
`IntentDetector.php:13`), `LeadScorer` (namespace at
`app/Services/AI/LeadScorer.php:8`, class at `LeadScorer.php:13`,
constructor at `:20`) and `SelfLearningAI` (namespace at
`app/Services/AI/SelfLearningAI.php:19`, class at
`SelfLearningAI.php:24`). Bounded sample: Services total 561 php
files per the A124 count recorded 2026-12-16; `AI` holds 55 files
with only these 3 top-level files depth-checked here and A141-A150
accounted, specialized registered in A141, modules in A142, Agents
branch LIVE-registered in A143, legacy wrappers in A144,
RAGEmbedding/Ollama in A145, ExecutiveAIService twins LIVE in A146,
predictive trio LIVE in A147, VoiceProviderManager LIVE in A148,
structural parents LIVE in A149 and AiCoachPacks LIVE in A150, the
remaining depth-checked namespaces as recorded in A124-A150.
Evidence of liveness per class: IntentDetector is imported at
`AIAgentApiController.php:10` and instantiated at
`AIAgentApiController.php:770`, imported at
`HindiConversationalBot.php:23` and instantiated at
`HindiConversationalBot.php:62`, and instantiated at
`AIGateway.php:156`; LeadScorer is imported at
`AIAgentApiController.php:7` and instantiated at
`AIAgentApiController.php:763`, instantiated at
`AIGateway.php:162`, and instantiated at `ExecutiveAIService.php:26`
(root twin constructor); SelfLearningAI is imported at
`AIAgentApiController.php:11` and instantiated at `:208`, imported
at `SmartAIController.php:12` and instantiated at
`SmartAIController.php:309` (plus `:1367`, `:1392`), imported at
`HindiConversationalBot.php:22` and instantiated at
`HindiConversationalBot.php:66`, and instantiated at
`AIGateway.php:185`; the controllers are routed at
`routes/api.php:879` (`AIAgentApiController@chat`) and
`routes/web.php:2614` (`SmartAIController@chat`). Verdict per class:
`IntentDetector`, `LeadScorer` and `SelfLearningAI` are LIVE
keep-in-place services in the chat/agentapi/gateway paths; never
archive or delete any of them outside a steps 3–6 change that also
rewires every includer named above, and no zero-includer claim is
made for any of the three under this entry. Registration only — no
chat or scoring behaviour touched.

## Registered LIVE trio — `AI\PropertyValuationEngine` + `AI\PricePredictor` + `AI\PredictiveAnalyticsService`, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: three top-level AI services are LIVE in routed
production paths and registered nowhere in this file today (grep for
each name returns 0 here) — `PropertyValuationEngine` (namespace at
`app/Services/AI/PropertyValuationEngine.php:7`, class at
`PropertyValuationEngine.php:11`), `PricePredictor` (namespace at
`app/Services/AI/PricePredictor.php:8`, class at
`PricePredictor.php:12`) and `PredictiveAnalyticsService`
(namespace at `app/Services/AI/PredictiveAnalyticsService.php:6`,
class at `PredictiveAnalyticsService.php:12`). Bounded sample:
Services total 561 php files per the A124 count recorded 2026-12-16;
`AI` holds 55 files with only these 3 top-level files depth-checked
here and A141-A151 accounted, specialized registered in A141,
modules in A142, Agents branch LIVE-registered in A143, legacy
wrappers in A144, RAGEmbedding/Ollama in A145, ExecutiveAIService
twins LIVE in A146, predictive trio LIVE in A147, VoiceProviderManager
LIVE in A148, structural parents LIVE in A149, AiCoachPacks LIVE in
A150 and IntentDetector/LeadScorer/SelfLearningAI LIVE in A151, the
remaining depth-checked namespaces as recorded in A124-A151.
Evidence of liveness per class: PropertyValuationEngine is
instantiated at `MobilePropertyApiController.php:1997` and `:2046`
(FQCN), imported at `AIAgentApiController.php:8` and instantiated at
`AIAgentApiController.php:849`, imported at
`AIValuationController.php:6` and instantiated at
`AIValuationController.php:19` (routed at `routes/api.php:811`), and
imported at `AI/PropertyValuationController.php:6`
(`app/Http/Controllers/AI/PropertyValuationController.php`) with
instantiation at `:20` (routed at `routes/web.php:1905`);
PricePredictor is imported at `MarketIntelligenceAgent.php:19`
(`app/Services/AI/Agents/MarketIntelligenceAgent.php`) and
instantiated at `MarketIntelligenceAgent.php:33` — live by
transitivity through that A143 LIVE agent; PredictiveAnalyticsService
is imported at `PredictiveAnalyticsController.php:6`
(`app/Http/Controllers/Admin/PredictiveAnalyticsController.php`)
and instantiated at `PredictiveAnalyticsController.php:15`, routed
at `routes/web.php:4488`. Accounted non-includer mentions: the
`TriggerSystem.php:282` path string
(`app/Core/Autonomous/TriggerSystem.php`, a `file_exists`
missing-feature check, never an include) and the backup-only route
at `routes/web.php.backup:602`. Distinct from the A147 predictive
trio — no name here overlaps `SmartLeadAssignmentService`,
`LeadChurnPredictionService` or `DemandForecastService`, and this
entry registers none of those again. Verdict per class:
`PropertyValuationEngine`, `PricePredictor` and
`PredictiveAnalyticsService` are LIVE keep-in-place services in the
mobile valuation, agent-api, valuation-calculator and predictive
analytics paths; never archive or delete any of them outside a steps
3–6 change that also rewires every includer named above, and no
zero-includer claim is made for any of the three under this entry.
Registration only — no valuation or pricing behaviour touched.

## Registered LIVE pair — `AI\RAGKnowledgeManager` + top-level `AI\RecommendationEngine`, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: `RAGKnowledgeManager` (namespace at
`app/Services/AI/RAGKnowledgeManager.php:9`, class at
`RAGKnowledgeManager.php:11` extending RAGService, constructor at
`:16`) and top-level `AI\RecommendationEngine` (namespace at
`app/Services/AI/RecommendationEngine.php:8`, class at
`RecommendationEngine.php:12`, constructor at `:19`) are LIVE in
routed production paths and registered nowhere in this file today
(grep for each name returns 0 own-FQCN registrations here; the only
mentions are inside other entries). Bounded sample: Services total
561 php files per the A124 count recorded 2026-12-16; `AI` holds 55
files with only these 2 top-level files depth-checked here and
A141-A152 accounted, specialized registered in A141, modules in
A142, Agents branch LIVE-registered in A143, legacy wrappers in
A144, RAGEmbedding/Ollama in A145, ExecutiveAIService twins LIVE in
A146, predictive trio LIVE in A147, VoiceProviderManager LIVE in
A148, structural parents LIVE in A149, AiCoachPacks LIVE in A150,
IntentDetector trio LIVE in A151 and valuation trio LIVE in A152,
the remaining depth-checked namespaces as recorded in A124-A152.
Evidence of liveness per class: RAGKnowledgeManager is imported at
`AIAnalyticsController.php:11`
(`app/Http/Controllers/Api/AIAnalyticsController.php`) and
instantiated via `RAGKnowledgeManager::getInstance()` at
`AIAnalyticsController.php:22`; top-level RecommendationEngine is
imported at `AIBotController.php:7`
(`app/Http/Controllers/Front/AIBotController.php`) and instantiated
at `AIBotController.php:242`, imported at
`AIAgentApiController.php:9` and instantiated at
`AIAgentApiController.php:903`, and instantiated at
`ExecutiveAIService.php:27`
(`app/Services/ExecutiveAIService.php` root twin constructor) —
every hit resolves to this top-level class by import, distinct from
the A142-registered `modules\RecommendationEngine` proxy (whose
sole instantiator is the A141-registered `RecommendationAgent` at
`RecommendationAgent.php:24`, never archived under this entry).
Verdict per class: `AI\RAGKnowledgeManager` and top-level
`AI\RecommendationEngine` are LIVE keep-in-place services on routed
controller paths; never archive or delete either outside a steps
3–6 change that also rewires every includer named above, and no
zero-includer claim is made for either under this entry.
Registration only — no RAG or recommendation behaviour touched.

## Registered LIVE pair — `AI\AIManager` + `AI\AIGateway`, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: `AIManager` (namespace at
`app/Services/AI/AIManager.php:3`, `use` alias for its parent at
`:5`, class at `AIManager.php:13` extending UnifiedAIService,
constructor at `:18`) and `AIGateway` (namespace at
`app/Services/AI/AIGateway.php:16`, class at `AIGateway.php:21`,
private constructor at `:30`, singleton `getInstance()` at
`AIGateway.php:37`) are LIVE and registered nowhere in this file
today as own-FQCN registrations (grep for each name returns only
in-entry mentions). Bounded sample: Services total 561 php files per
the A124 count recorded 2026-12-16; `AI` holds 55 files with only
these 2 top-level files depth-checked here, A141-A153 accounted,
specialized registered in A141, modules in A142, Agents branch
LIVE-registered in A143, legacy wrappers in A144, RAGEmbedding/Ollama
in A145, ExecutiveAIService twins LIVE in A146, predictive trio LIVE
in A147, VoiceProviderManager LIVE in A148, structural parents LIVE
in A149, AiCoachPacks LIVE in A150, IntentDetector trio LIVE in
A151, valuation trio LIVE in A152 and RAGKnowledgeManager/top
RecommendationEngine LIVE in A153, the remaining depth-checked
namespaces as recorded in A124-A153. Evidence of liveness per
class: AIManager is live via use at `CronController.php:5`
(`app/Http/Controllers/System/CronController.php`) with
instantiation at `CronController.php:14`, use at
`AIBotController.php:6` (`app/Http/Controllers/Front/AIBotController.php`)
with `new AIManager($this->db)` at `AIBotController.php:23`, use at
`AIDashboardController.php:7` with instantiation at `:30`, and direct
`require_once` + FQCN instantiation at `AgentOrchestrator.php:92`
(`app/Services/AgentOrchestrator.php:91-92`, repeat at `:100-101`);
AIGateway is live via use at `AIAgentApiController.php:6` with
`AIGateway::getInstance()` at `AIAgentApiController.php:56` (plus
`:192`, `:853`, `:922`, `:986`), use at
`AIAssistantController.php:6` with `AIGateway::getInstance()` at
`AIAssistantController.php:34`, use at `AISystemController.php:16`
with `AIGateway::getInstance()` at `AISystemController.php:34`,
use at `ExecutiveAIService.php:16`
(`app/Services/ExecutiveAIService.php` root twin) with
`AIGateway::getInstance()` at `ExecutiveAIService.php:244`, and
guarded FQCN `getInstance()` at `AIController.php:77`
(`app/Http/Controllers/AIController.php:76-77`). Accounted
non-live-includer mentions: `WorkflowEngine.php:218`
(`app/Services/AI/WorkflowEngine.php`) instantiates AIGateway but
WorkflowEngine is itself the A105-registered zero-includer class, so
that path is dead-by-transitivity and not a live includer; the
`LegalDocumentController.php:931-932` placeholder comment/flash
(`app/Http/Controllers/Admin/LegalDocumentController.php`,
"actual AI generation requires AIGateway integration") is a comment
mention, never an instantiation. Verdict per class: `AIManager`
and `AIGateway` are LIVE keep-in-place top-level AI services on
routed controller paths; never archive or delete either outside a
steps 3–6 change that also rewires every includer named above, and
no zero-includer claim is made for either under this entry.
Registration only — no chat or routing behaviour touched.

## Registered LIVE trio — `AI\LivePlotFacts` + `AI\FreeAIEngines` + `AI\MarketingContentGenerator`, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: three top-level AI services are LIVE in routed
production paths and registered nowhere in this file today (grep for
each name returns 0 here) — `LivePlotFacts` (namespace at
`app/Services/AI/LivePlotFacts.php:3`, class at `LivePlotFacts.php:15`,
constructor at `:19`), `FreeAIEngines` (namespace at
`app/Services/AI/FreeAIEngines.php:13`, class at
`FreeAIEngines.php:15`) and `MarketingContentGenerator` (namespace at
`app/Services/AI/MarketingContentGenerator.php:3`, class at
`MarketingContentGenerator.php:18`). Bounded sample: Services total
561 php files per the A124 count recorded 2026-12-16; `AI` holds 55
files with only these 3 top-level files depth-checked here and
A141-A154 accounted, specialized registered in A141, modules in
A142, Agents branch LIVE-registered in A143, legacy wrappers in
A144, RAGEmbedding/Ollama in A145, ExecutiveAIService twins LIVE in
A146, predictive trio LIVE in A147, VoiceProviderManager LIVE in
A148, structural parents LIVE in A149, AiCoachPacks LIVE in A150,
IntentDetector trio LIVE in A151, valuation trio LIVE in A152,
RAGKnowledgeManager/top RecommendationEngine LIVE in A153 and
AIManager/AIGateway LIVE in A154, the remaining depth-checked
namespaces as recorded in A124-A154. Evidence of liveness per
class: LivePlotFacts is instantiated at `SmartAIController.php:100`
(FQCN, plus `:184` reraAnswer call) and at
`AIAgentApiController.php:168` (FQCN); FreeAIEngines is the
highest fan-in of the remaining AI files — `::getInstance()` at
`AISystemController.php:40` (plus `:167`, `:303`; import at `:17`),
at `AIAssistantController.php:38`, at `AIGateway.php:33`
(same-namespace constructor wiring) and at
`SmartAIController.php:369` (FQCN); MarketingContentGenerator is
imported at `AIContentController.php:6` and instantiated at
`AIContentController.php:25`
(`app/Http/Controllers/AI/AIContentController.php`), routed at
`routes/ai.php:25` and `routes/web.php:4457`. Verdict per class:
`LivePlotFacts`, `FreeAIEngines` and `MarketingContentGenerator`
are LIVE keep-in-place services on routed controller paths; never
archive or delete any of them outside a steps 3–6 change that also
rewires every includer named above, and no zero-includer claim is
made for any of the three under this entry. Registration only — no
plot-facts, routing or content behaviour touched.

## Registered LIVE trio — `AI\ConversationEngine` + `AI\ChatAnalytics` + `AI\DocumentAIService`, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: three top-level AI services are LIVE in routed
production paths and registered nowhere in this file today (grep for
each name returns 0 here) — `ConversationEngine` (namespace at
`app/Services/AI/ConversationEngine.php:9`, class at
`ConversationEngine.php:13`), `ChatAnalytics` (namespace at
`app/Services/AI/ChatAnalytics.php:7`, class at `ChatAnalytics.php:12`,
constructor at `:18`) and `DocumentAIService` (namespace at
`app/Services/AI/DocumentAIService.php:3`, `use` alias for its
parent at `:5`, class at `DocumentAIService.php:13` extending
UnifiedDocumentService). Bounded sample: Services total 561 php
files per the A124 count recorded 2026-12-16; `AI` holds 55 files
with only these 3 top-level files depth-checked here and A141-A155
accounted, specialized registered in A141, modules in A142, Agents
branch LIVE-registered in A143, legacy wrappers in A144,
RAGEmbedding/Ollama in A145, ExecutiveAIService twins LIVE in A146,
predictive trio LIVE in A147, VoiceProviderManager LIVE in A148,
structural parents LIVE in A149, AiCoachPacks LIVE in A150,
IntentDetector trio LIVE in A151, valuation trio LIVE in A152,
RAGKnowledgeManager/top RecommendationEngine LIVE in A153,
AIManager/AIGateway LIVE in A154 and LivePlotFacts trio LIVE in
A155, the remaining depth-checked namespaces as recorded in
A124-A155. Evidence of liveness per class: ConversationEngine is
imported at `SmartAIController.php:14` and instantiated at
`SmartAIController.php:212`, instantiated (FQCN) at
`AIVoicePipeline.php:60`
(`app/Services/Voice/AIVoicePipeline.php`), and instantiated at
`ExecutiveAIService.php:28` (root twin constructor); ChatAnalytics
is instantiated (FQCN) at `SmartAIController.php:1500` and directly
by ConversationEngine itself at `ConversationEngine.php:145`
(transitive chat-path chain controller→engine→analytics);
DocumentAIService is imported at `DocumentAIController.php:5`
(`app/Http/Controllers/Api/DocumentAIController.php`) and
instantiated at `DocumentAIController.php:14`, routed at
`routes/api.php:1572`, and imported/instantiated at
`ToolsAdminController.php:25`
(`app/Http/Controllers/Admin/ToolsAdminController.php:5` use) —
distinct from the A144-registered `DocumentGeneratorService`
wrapper by full class name. Verdict per class:
`ConversationEngine`, `ChatAnalytics` and `DocumentAIService` are
LIVE keep-in-place services on routed controller paths; never
archive or delete any of them outside a steps 3–6 change that also
rewires every includer named above, and no zero-includer claim is
made for any of the three under this entry. Registration only — no
conversation or document behaviour touched.

## Registered LIVE remaining AI top-level seven — `AI\AIHealthMonitor` + `AI\AIGeminiChatbotService` + `AI\ActionHandlers` + `AI\WorkflowAutomationAgent` + `AI\DocumentGeneratorAgent` + `AI\CodeReviewAgent` + `AI\AIImageTagger`, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: the seven remaining top-level AI services are LIVE in
routed production paths and registered nowhere in this file today
(grep for each name returns 0 own registrations here) —
`AIHealthMonitor` (class at `AIHealthMonitor.php:12` in
`app/Services/AI/AIHealthMonitor.php`), `AIGeminiChatbotService`
(class at `AIGeminiChatbotService.php:13` extending UnifiedAIService),
`ActionHandlers` (class at `ActionHandlers.php:13`),
`WorkflowAutomationAgent` (class at `WorkflowAutomationAgent.php:19`),
`DocumentGeneratorAgent` (class at `DocumentGeneratorAgent.php:13`
extending UnifiedDocumentService), `CodeReviewAgent` (class at
`CodeReviewAgent.php:20`) and `AIImageTagger` (class at
`AIImageTagger.php:13`). Bounded sample: Services total 561 php
files per the A124 count recorded 2026-12-16; `AI` holds 55 files
with only these 7 remaining top-level files depth-checked here,
completing the 39 top-level files accounted by A105 and A141-A156
(A105 counted, specialized A141, modules A142, Agents branch LIVE
A143, wrappers A144, RAGEmbedding/Ollama A145, ExecutiveAIService
twins A146, predictive trio A147, VoiceProviderManager A148,
structural parents A149, AiCoachPacks A150, IntentDetector trio
A151, valuation trio A152, RAGKnowledgeManager/top
RecommendationEngine A153, AIManager/AIGateway A154, LivePlotFacts
trio A155 and ConversationEngine trio A156), the remaining
depth-checked namespaces as recorded in A124-A156. Evidence of
liveness per class: AIHealthMonitor is imported at
`AIDashboardController.php:6` and instantiated at
`AIDashboardController.php:25`; AIGeminiChatbotService is imported
at `GeminiChatbotController.php:5` and instantiated at
`GeminiChatbotController.php:18`, routed at `routes/api.php:1005`;
ActionHandlers is instantiated at `ConversationEngine.php:460`;
WorkflowAutomationAgent is instantiated (FQCN) at
`SmartAIController.php:1483`; DocumentGeneratorAgent is
instantiated (FQCN) at `SmartAIController.php:1448` and at
`WorkflowAutomationAgent.php:244` (plus `:309`, `:361`);
CodeReviewAgent is instantiated (FQCN) at
`ExecutiveAIService.php:1256` (root twin, plus `:1276`);
AIImageTagger is imported at `AIContentController.php:7` and
instantiated at `AIContentController.php:135`, routed at
`routes/ai.php:25`. Verdict per class: `AIHealthMonitor`,
`AIGeminiChatbotService`, `ActionHandlers`,
`WorkflowAutomationAgent`, `DocumentGeneratorAgent`,
`CodeReviewAgent` and `AIImageTagger` are LIVE keep-in-place
services on routed controller paths; never archive or delete any of
them outside a steps 3–6 change that also rewires every includer
named above, and no zero-includer claim is made for any of the
seven under this entry. Registration only — no chat, document,
health or workflow behaviour touched.

## Registered LIVE Cache trio — `Cache\CacheService` + `Cache\HotPathCacheService` + `Cache\RedisRateLimiter`, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: the three `Cache`-namespace services are LIVE in routed
production paths and have no own-FQCN registration in this file
today (the A126 entry names all three only as “none is registered
here”) — `CacheService` (namespace at
`app/Services/Cache/CacheService.php:3`, class at
`CacheService.php:9`), `HotPathCacheService` (namespace at
`app/Services/Cache/HotPathCacheService.php:3`, class at
`HotPathCacheService.php:26`) and `RedisRateLimiter` (class at
`RedisRateLimiter.php:18` in `app/Services/Cache/RedisRateLimiter.php`).
Bounded sample: Services total 561 php files per the A124 count
recorded 2026-12-16; 70 `app/Services` subdirectories inventoried
today with every one already named in the prior depth-checked /
spot-counted / depth-found-live / empty accounting, and `Cache`
depth-checked here as the next spot-counted-only namespace (3 files
checked), the remaining depth-checked namespaces as recorded in
A124-A160. Evidence of liveness per class: CacheService is
instantiated (FQCN) at `CEODashboardController.php:20`
(`new \App\Services\Cache\CacheService()`), imported at
`MLMDashboardController.php:8` and instantiated at `:26`;
HotPathCacheService is imported at `CacheAdminController.php:6`
with static calls at `CacheAdminController.php:55` (plus `:76-79`
invalidations) and FQCN static calls at `HomePageController.php:85`
(`::getHomeFeaturedProperties`, plus `:154` hero properties);
RedisRateLimiter is imported at
`app/Core/Middleware/RateLimitMiddleware.php:18` (`use
App\Services\Cache\RedisRateLimiter`), held as typed property at
`:22` and instantiated at
`app/Core/Middleware/RateLimitMiddleware.php:68`. Distinct root
class excluded by full name, never archived under this entry: root
`App\Services\CacheService` (namespace at
`app/Services/CacheService.php:3`, class at `CacheService.php:11`
in that file) — every hit above resolves to exactly one twin by its
import, and the Http wrapper at `RateLimitMiddleware.php` is the
includer, not a twin. Verdict per class: `Cache\CacheService`,
`Cache\HotPathCacheService` and `Cache\RedisRateLimiter` are LIVE
keep-in-place services on routed dashboard/cache/rate-limit paths;
never archive or delete any of them outside a steps 3–6 change that
also rewires every includer named above, and no zero-includer claim
is made for any of the three under this entry. Registration only —
no cache or rate-limit behaviour touched.

## Registered LIVE class — `App\Services\Async\AsyncTaskService`, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: `Async\AsyncTaskService` (namespace at
`app/Services/Async/AsyncTaskService.php:3`, class at
`AsyncTaskService.php:14`, constructor at `AsyncTaskService.php:36`)
is LIVE and registered nowhere in this file today (grep
`AsyncTaskService` in this file returns 0 own registrations; it was
only spot-counted in A126). Bounded sample: Services total 561 php
files per the A124 count recorded 2026-12-16; 70 `app/Services`
subdirectories inventoried today with every one already named in
the prior depth-checked / spot-counted / depth-found-live / empty
accounting, and `Async` depth-checked here as the next
spot-counted-only namespace after `Cache` in A161 (1 file checked),
the remaining depth-checked namespaces as recorded in A124-A161.
Evidence of liveness: the sole includer controller is
`AsyncController` (`app/Http/Controllers/Async/AsyncController.php`,
use at `AsyncController.php:6`, instantiation at
`AsyncController.php:19`, plus `AsyncTaskService::PRIORITY_*`
constant uses at `:93-96`, `:119`, `:401`), routed at
`routes/web.php:5859` through `:5864` (`/admin/async*` dashboard,
tasks cancel/retry, create) and `routes/api.php:1048` through
`:1052` (`/api/async/process`, tasks, create, cancel, retry) —
deleting this class would fatal every async-task surface; remaining
repo hits are the archived proxy copy and `phpstan-baseline.neon`
path strings at `:5599` and `:5605`, accounted as artifacts, never
counted as includers. Verdict: `Async\AsyncTaskService` is LIVE
keep-in-place; never archive or delete it outside a steps 3–6 change
that also rewires `AsyncController` and its routes, and no
zero-includer claim is made for it under this entry. Registration
only — no async-task behaviour touched.

## Registered LIVE Loan trio — `Loan\CompanyLoanService` + `Loan\InterestFreeOfferService` + `Loan\LoanDocumentService`, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: the three `Loan`-namespace services are LIVE in routed
production paths and have no own-FQCN registration in this file today
(grep for the namespace returns 0 own registrations here) —
`CompanyLoanService` (namespace at
`app/Services/Loan/CompanyLoanService.php:3`, class at
`CompanyLoanService.php:10`, constructor at `:20`),
`InterestFreeOfferService` (namespace at
`app/Services/Loan/InterestFreeOfferService.php:3`, class at
`InterestFreeOfferService.php:9`, constructor at `:15`,
`calculateSavings` at `:24`) and `LoanDocumentService` (namespace at
`app/Services/Loan/LoanDocumentService.php:3`, `use` alias for its
parent at `:5`, class at `LoanDocumentService.php:13`). Bounded
sample: Services total 561 php files per the A124 count recorded
2026-12-16; `Loan` depth-checked here as the next spot-counted-only
namespace after `Async` in A162 (3 files checked), the remaining
depth-checked namespaces as recorded in A124-A162. Evidence of
liveness per class: CompanyLoanService is imported at
`CompanyLoanController.php:5`
(`app/Http/Controllers/Admin/CompanyLoanController.php`) and
instantiated at `CompanyLoanController.php:22`, and instantiated
(FQCN) at `MobileUserApiController.php:2191` (plus `:2204`, `:2221`,
`:2244`, `:2255`, `:2286`); InterestFreeOfferService is imported at
`CompanyLoanController.php:7` and instantiated at
`CompanyLoanController.php:24`, and instantiated (FQCN) at
`MobileUserApiController.php:2273`; LoanDocumentService is imported
at `CompanyLoanController.php:6` and instantiated at
`CompanyLoanController.php:23`. Distinct root class excluded by
full name, never archived under this entry: root
`App\Services\CompanyLoanService` (live via use at
`LoanController.php:6` in `app/Http/Controllers/Api/LoanController.php`
with instantiation at `:21`) — every hit above resolves to exactly
one twin by its import. Verdict per class: `Loan\CompanyLoanService`,
`Loan\InterestFreeOfferService` and `Loan\LoanDocumentService` are
LIVE keep-in-place services on routed controller paths; never
archive or delete any of them outside a steps 3–6 change that also
rewires every includer named above, and no zero-includer claim is
made for any of the three under this entry. Registration only — no
loan, EMI or document behaviour touched.

## Registered LIVE singletons — `Loyalty\LoyaltyRewardsService` + `Experimentation\ExperimentService` + `Messenger\DeadLetterMonitorService`, KEPT in place as live (2026-12-16)

Verified 2026-12-16 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `cron/` as an extra tree, distinguished by FULL
class name: the three singleton-namespace services are LIVE in routed
production paths and have no own-FQCN registration in this file today
(grep for each name returns 0 own registrations here) —
`LoyaltyRewardsService` (namespace at
`app/Services/Loyalty/LoyaltyRewardsService.php:3`, class at
`LoyaltyRewardsService.php:12`, constructor at `:19`),
`ExperimentService` (namespace at
`app/Services/Experimentation/ExperimentService.php:3`, class at
`ExperimentService.php:30`, constructor at `:37`) and
`DeadLetterMonitorService` (namespace at
`app/Services/Messenger/DeadLetterMonitorService.php:3`, class at
`DeadLetterMonitorService.php:13`, constructor at `:21`). Bounded
sample: Services total 561 php files per the A124 count recorded
2026-12-16; `Loyalty`, `Experimentation` and `Messenger`
depth-checked here as the last spot-counted-only namespaces after
`Loan` in A163 (1 file each), the remaining depth-checked namespaces
as recorded in A124-A163. Evidence of liveness per class:
LoyaltyRewardsService is imported at `AdminLoyaltyController.php:5`
(`app/Http/Controllers/Admin/AdminLoyaltyController.php`) and
instantiated at `AdminLoyaltyController.php:18`;
ExperimentService is imported at `ExperimentController.php:5`
(`app/Http/Controllers/Admin/ExperimentController.php`) and
instantiated at `ExperimentController.php:31`, and imported at
`ExperimentMiddleware.php:5`
(`app/Http/Middleware/ExperimentMiddleware.php`) with instantiation
at `ExperimentMiddleware.php:57`; DeadLetterMonitorService is
imported at `DeadLetterController.php:5` and instantiated at
`DeadLetterController.php:14`, imported at
`MessengerDashboardController.php:6` and instantiated at
`MessengerDashboardController.php:17`, and instantiated (FQCN,
after a direct `require_once` of its file at `:1284`) by the nightly
runner at `run_all_crons.php:1285`. Distinct class excluded by full
name, never archived under this entry: `Pricing\PricingExperimentService`
(class at `PricingExperimentService.php:20` in
`app/Services/Pricing/PricingExperimentService.php`) — every hit
above resolves to exactly one class by its import. Tests-only
Loyalty references and any archived cron copies are accounted as
non-production artifacts, never counted as includers. Verdict per
class: `LoyaltyRewardsService`, `ExperimentService` and
`DeadLetterMonitorService` are LIVE keep-in-place services on routed
controller/middleware/cron paths; never archive or delete any of
them outside a steps 3–6 change that also rewires every includer
named above, and no zero-includer claim is made for any of the three
under this entry. Registration only — no loyalty, experiment or
messenger behaviour touched.

## Registered LIVE view — `app/views/errors/403.php` reached by dynamic dispatch, KEPT in place (2026-12-17)

Verified 2026-12-17 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `testing/`: literal `403.php`, `errors/403` and
`errors.403` return 0 in every tree today (expected: the path is built
dynamically), while the concatenation form `errors/' .` returns exactly 1
hit in `app/` — the dynamic builder itself. Mechanism re-read:
`ErrorHandler.php:56` builds `$errorView = __DIR__ . '/../../app/views/errors/' . $code . '.php'`,
`:59-61` falls back to `renderGeneric` when the file is missing, and
`ErrorHandler.php:65` `require $errorView`; `ErrorHandler.php:163`
(`handle403`) calls `self::render(403, $message)`, and the live caller is
`BaseController.php:234` (`ErrorHandler::render(403, "Invalid or missing CSRF token.")`).
`HasRateLimiting.php:39` calls `ErrorHandler::render(429, ...)` and lands on
the generic fallback (no 429 view file) — it never reaches 403.php. Target
file re-read: title `errors/403.php:6` (`403 - Access Denied | APS Dream
Home`), code `403` at `:24`, heading `Access Denied` at `errors/403.php:25`.
Live siblings accounted, none archived under this entry: `errors/404.php`
rendered at `AuctionController.php:39` and `:44`; `errors/500.php` included
at `logger.php:228` and `:251` and rendered via `view('errors.500')` at
`MarketingController.php:36` and `:530` and `LocalizationController.php:468`;
`errors/generic.php` required by `app/views/error.php:9`. Bounded sample:
`app/views/errors/` holds exactly 4 files (403.php, 404.php, 500.php,
generic.php). Verdict: `app/views/errors/403.php` is a LIVE keep-in-place
view reached through the dynamic `errors/{code}.php` build-and-require
dispatch (a real CSRF-failure path serves it) — never archive or delete it
outside a steps 3–6 change that also rewires `ErrorHandler` dispatch, and
no zero-includer claim is made for it under this entry. This is the
keep-live closure of failed row A172 (which stopped because the file is
NOT a dead view; no dead-candidate entry was made). Registration only — no
code edit, no move or archive, and no error-page or access-control
behaviour touched.

## Registered LIVE view family — `app/views/list-property/` wizard (9 files), KEPT in place (2026-12-17)

Verified 2026-12-17 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `testing/` and `cron/` where present: the `list-property/`
directory holds exactly 9 php files (`step1.php` through `step8.php`
plus `progress.php`) and none is registered in this file today (grep
`list-property` here returned 0 pre-edit). The family is reached ONLY
through a variable include: `renderStep()` at
`app/Http/Controllers/Front/PropertyListingWizardController.php:80`
builds `$viewPath = __DIR__ . '/../../../views/list-property/' . $step . '.php';`
at `PropertyListingWizardController.php:97` with `file_exists` guard at
`:98`, `include $viewPath` at `:99` and fallback echo at `:101`; the
step methods at `:106-113` pass literal step names, and
`routes/web.php:446` through `:464` register GET and POST for every
step plus publish, save-draft and upload-image. `progress.php` is
included relatively by all 8 steps (`step1.php:33`, `step2.php:29`,
`step3.php:28`, `step4.php:28`, `step5.php:30`, `step6.php:30`,
`step7.php:28`, `step8.php:29`). Observed sweep counts 2026-12-17: slash
form app=38 (URL strings inside the views and controller redirects),
routes=21, testing=3; dot form app=1; concatenated form
`views/list-property/' .` app=1 (the controller builder above); `$map[]`
over `app/` = 0; direct include forms naming each of the 9 files = 0 in
app/routes/scripts. Verdict: the 9-file wizard family is LIVE
keep-in-place, reached only via the variable include at `:97-99` (plus
the relative `progress.php` includes) — never archive or delete any of
them outside a steps 3–6 change that also rewires the wizard controller,
and no zero-includer claim is made for any of the 9 under this entry.
Bounded sample: `app/views/list-property/` holds exactly 9 php files
today. Distinct from A171's inventory entry (dead-candidate scan that
named the family as dynamic and never queued it): this is the actual
keep-in-place LIVE registration. Registration only — no
property-listing wizard behaviour touched.

## Registered LIVE view — `app/views/layouts/chat_widget.php`, KEPT in place (2026-12-17)

Verified 2026-12-17 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `testing/` and `cron/` where present: basename
`chat_widget.php` returns app=2 (the include `base.php:305` and the
explanatory comment at `:307`), public=1 (a CSS comment at
`public/assets/css/mobile-responsive.css:647`), routes/scripts/config/
tests/testing = 0; the slash form `layouts/chat_widget` returns 0 in
every tree (a full-path-substring-only grep is NOT proof of absence of
the file's use), and concatenated `layouts/' . $` forms = 3 in `app/`
(all other variable includes, none naming this widget). The only
include is relative: `app/views/layouts/base.php:305` runs
`include __DIR__ . '/chat_widget.php';` (the combined WhatsApp-toggle
note sits at `base.php:307`); no other view includes it. It is the
public AI-chatbot plus WhatsApp toggle widget. Distinct `chat_widget_settings`
DB-table hits (`app/Services/LiveChatService.php:230`, `:240`) are never
includes and are not counted. `docs/DEAD_VIEWS_REGISTER.md:61` already
records it live-by-design for exactly this relative-include reason but
it is registered nowhere else. Bounded sample: `app/views/layouts/`
holds 11 php files today; this entry registers only `chat_widget.php`.
Verdict: `app/views/layouts/chat_widget.php` is LIVE keep-in-place,
reached only by the relative include at `base.php:305` — never archive
or delete it outside a steps 3–6 change that also rewires `base.php`,
and no zero-includer claim is made for it under this entry.
Registration only — no chatbot, WhatsApp-toggle or dialing behaviour
touched.

## Registered LIVE view family — `app/views/emails/` template family (22 files), KEPT in place (2026-12-17)

Verified 2026-12-17 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `testing/` and `cron/`: the `emails/` directory holds
exactly 22 php files today and none is registered in this file (grep
`emails`/`email_templates` here returned 0 pre-edit; the `TemplateService`
mentions at lines 94-95 and 2073-2075 concern a duplicate class file and a
used sibling, never this view family). `app/views/email_templates/` does
not exist. The family is loaded ONLY via variable template-code paths, so
no filename appears as a quoted include literal (basename-render-literals
outside the family = 0 for all 22): `EmailService.php:750` builds
`$templateFile = __DIR__ . '/../../views/emails/' . $templateCode . '.php';`
(file_exists `:751`, include `:758`, catalog call `sendTemplate(...,
'payment_success', ...)` at `:376`); `EmailTemplateService.php:263` builds
`$file = dirname(__DIR__, 2) . "/views/emails/{$templateCode}.php";`
(file_exists `:264`) and lists via `$dir = dirname(__DIR__, 2) . '/views/emails';`
at `:210` with `glob($dir . '/*.php')` at `:212`; `EMIAutomationService.php:464`
builds `$path = $this->rootPath . "/app/views/emails/{$template}.php";`
(file_exists `:465`); `TemplateService.php:133` defaults the templates path
to `__DIR__ . '/../../views/emails'` (is_dir guard `:135-137`) with the
`payment_success` catalog entry mapping to `payment_success.php` at
`:41-44`; and `config/mail.php:36` points the markdown mail theme at
`dirname(__DIR__) . '/app/views/emails'`. `$template` is a generic variable
name reused by unrelated services (SMS, calling, WhatsApp, PDF) - trace by
the `emails/` path segment, never by `$template`. Observed sweep counts
2026-12-17: slash form `emails/` app=15, routes=3 (the `/admin/emails...`
URL strings for the distinct `app/views/admin/emails/*` page family),
scripts/config/public/tests/testing/cron=0; dot form app=4, scripts=2;
concatenated forms `views/emails/' .` app=1 and `views/emails/{$` app=2;
direct includes naming any of the 22 files = 0. Distinct from
`docs/DEAD_VIEWS_REGISTER.md:58` (dead-candidate verification, live by
design): this is the keep-in-place LIVE registration. Verdict: the 22-file
email-template family is LIVE keep-in-place, loaded only via variable
template-code paths - never archive or delete any of them outside a steps
3–6 change that also rewires every builder named above, and no
zero-includer claim is made for any of the 22 under this entry.
Registration only — no email content, template or sending behaviour
touched.

## Registered LIVE view family — `app/views/components/` (17 of 21 files), KEPT in place (2026-12-17)

Verified 2026-12-17 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `testing/` and `cron/`: the `components/` family holds
exactly 21 php files today (15 top-level, 4 `navigation/`, 2 `marketing/`)
and none is registered in this file (basename grep over all 20 here
returned 0 pre-edit). They load by sibling-view relative `__DIR__`
includes, not full-path literals; observed includers, each re-read:
`voice_booking_widget` with `base.php:414` (include);
`smart_chatbot` with `admin.php:974` (also employee.php:261,
customer.php:295, associate.php:942, agent.php:233);
`push_subscribe_button` with `admin.php:535`;
`impersonation-banner` with `employee.php:88` (also customer.php:102,
associate.php:476, agent.php:88);
`saved_search_dropdown` with `properties.php:499`;
`save_search_modal` with `properties.php:501`;
`quick_register_modal` with `list_property.php:1025`;
`referral_earnings_widget` with `user_dashboard.php:604` (also
associate/dashboard.php:673-674 guarded, agent/dashboard.php:238);
`gamification_widget` with `associate_progress.php:7`;
`address-form` with `users/edit.php:96` (also users/create.php:78,
bookings/create.php:170, leads/edit.php:139, leads/create.php:92);
`3d_scroll_tour` with `3d-tour.php:4` (require by APS_APP form);
`mobile_top_bar` with `header.php:149` (navigation/ family also loaded at
header.php:153/:157, active/header.php:40/:135/:138);
`mobile_bottom_nav` with `footer.php:183`;
`morning_widget` with `dashboard.php:421` (associate/dashboard.php:421,
agent/dashboard.php:377) - the remaining navigation/ files mobile_drawer.php
and desktop_navbar.php load through the same header/footer anchors.
`emi_statement_card` with `pages/user_emi_tracker.php:90` and
`admin/emi/show.php:80` (sibling-relative includes, re-read 2026-12-20).
NOT claimed live by this entry (4 files): `language_switcher.php` (already
held registration-only at `docs/DEAD_VIEWS_REGISTER.md:118-121`),
`mobile-table.php`, `mobile-dashboard-card.php` and
`marketing/share_widget.php` (zero includers today - only the
Phase1CompleteService.php:21-22 archive-report strings - their disposition
needs the dead-view protocol, not queued here). Observed sweep counts
2026-12-17: bare `components/` app=62, public=10 (asset path strings),
tests=1; `views/components/` app=5; concatenation forms `components/' .`
and `components/{$` = 0; `$map[]` over `app/` = 0. Verdict: the 16 files
above are LIVE keep-in-place components loaded through relative includes -
never archive or delete any of them outside a steps 3–6 change that
rewires every includer, and no zero-includer claim is made for any of the
16 under this entry. Bounded sample: 20 files in the family. Registration
only — no chatbot, widget or layout behaviour touched.
Correction 2026-12-20: re-glob shows 21 files (15 top-level); `emi_statement_card` was added to the includer list above with its two include sites; the remaining includers were not re-verified this round.

## Registered LIVE view family — `app/views/partials/` (3 files), KEPT in place (2026-12-17)

Verified 2026-12-17 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/` plus `testing/` and `cron/`: `app/views/partials/` holds
exactly 3 php files today and none is registered in this file (grep
`partials` and each basename here returned 0 pre-edit). Includers, each
re-read: `_chatbot_icons` with `admin_login.php:426` (included relatively
by 6 auth views: auth/verify_email.php:48, auth/reset_password.php:429,
auth/forgot_password.php:420, auth/associate_login.php:374,
auth/agent_login.php:697, auth/admin_login.php:426); `location_picker`
with `colonies/edit.php:155` (also admin/colonies/create.php:158);
`ai_chat_popup` with `AIController.php:105` (`$this->render('partials/ai_chat_popup', $data)`,
`chatPopup()` at `:96`) and `routes/web.php:2606` (`GET /ai-chat/popup`) -
reached only by variable view-name render, resolved by
`HasViewRendering.php:86` (`dirname(__DIR__, 3) . '/views/' . $view . '.php'`)
with include at `:88`, so no full-path literal names it. Observed sweep
counts 2026-12-17: bare `partials/` app=32, testing=4; full-path
`views/partials/` = 0 in every tree (a full-path-only grep is NOT proof);
concatenation forms `partials/' .` and `partials/{$` = 0; `$map[]` over
`app/` = 0; `render($` app=14. Distinguish by the `views/partials/` path
segment: sibling `admin/partials/*` and `pages/partials/*` are different
directories already spot-checked live-by-design at
`docs/DEAD_VIEWS_REGISTER.md:64-69` (out of scope here), and the
`partials/*` passing mention at `DEAD_VIEWS_REGISTER.md:49` is not a
registration in this file. Verdict: the 3 files are LIVE keep-in-place
partials loaded through relative includes and one variable render - never
archive or delete any of them outside a steps 3–6 change that rewires
every includer, and no zero-includer claim is made for any of the 3 under
this entry. Bounded sample: 3 files in the family. Registration only — no
chatbot-icon, location-picker or AI-popup behaviour touched.

## Registered LIVE view family — `app/views/franchise_portal/` (4 files), KEPT in place (2026-12-17)

Verified 2026-12-17 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 4 php files
today (dashboard.php, team.php, bookings.php, commissions.php) and none is
registered in this file (grep `franchise_portal` here returned 0 pre-edit).
3 of the 4 are reached only through a variable include: `renderFranchisePage()`
at `app/Http/Controllers/Front/FranchisePortalController.php:192` builds
`$viewPath = __DIR__ . '/../../../views/franchise_portal/' . $view . '.php';`
at `FranchisePortalController.php:196` with `file_exists` guard at `:197`,
`include $viewPath` at `:198` and fallback echo at `:200`; its callers pass
literal view names: `team.php` with `FranchisePortalController.php:99`
(`team()`), `bookings.php` with `:119`, `commissions.php` with `:140`.
`dashboard.php` with `FranchisePortalController.php:80` is included
literally inside `dashboard()` (path at `:80`, guard `:81`, include `:82`,
`echo ob_get_clean()` at `:86`). The scope guard `resolveScope()` at
`:151-175` requires role `franchise_owner` (redirect `/admin/login` at
`:155`), and portal routes are `routes/web.php:1109`-`:1112`
(`/franchise/dashboard`, `/franchise/team`, `/franchise/bookings`,
`/franchise/commissions`). Observed sweep counts 2026-12-17: bare substring
`franchise_portal` app=2 (exactly the two controller lines above),
routes/scripts/config/public/tests/testing/cron = 0; concatenation form
`views/franchise_portal/` app=2; direct includes of `team.php`,
`bookings.php` or `commissions.php` under the family = 0 (a
quoted-literal-only scan would misread 3 of 4 as dead), `dashboard.php` = 1
(the `:80` literal); dot form `franchise_portal.` = 0; the family files
contain no include or require of each other. Verdict: all 4 files are LIVE
keep-in-place, 3 via the variable include and 1 via a literal include -
never archive or delete any of them outside a steps 3–6 change that
rewires the franchise portal controller, and no zero-includer claim is
made for any of the 4 under this entry. Bounded sample: 4 files in the
family. Registration only — no franchise portal, booking, team or
commission behaviour touched.

## Registered LIVE view family — `app/views/languages/` (1 file), KEPT in place (2026-12-17)

Verified 2026-12-17 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 1 php file
today (`en.php`, a `return [ ... ]` translations array) and it is registered
nowhere in this file (grep `languages` here returned 0 pre-edit). It is
reached through variable includes: `en.php` with `LanguageController.php:180`
(`$translation_file = __DIR__ . '/../../../views/languages/' . $language . '.php';`),
`LanguageController.php:183` (`file_exists` guard `:182`, `include`),
`LanguageController.php:186` (the only literal path - English fallback,
`:186-187`), `LanguageController.php:238` (same variable path for stats,
include `:241`), and `LanguageController.php:304` (admin save path,
include `:309`, `file_put_contents` write-back at `:317`). Callers:
`loadTranslations` from `:157`, `:267` and `:275`; `getAvailableLanguages`
from `:219`; `saveTranslation` from `:216` on POST. Routes:
`routes/web.php:4851` (`/language/selector`) and `:4854-4855`
(`GET`/`POST /admin/translations`). A quoted-literal-only scan finds only
the en fallback at `:186`; any other language code resolves dynamically, so
`languages/hi.php` or `languages/{$code}` returning 0 is NOT proof.
Observed sweep counts 2026-12-17: bare `languages/` app=7 (4 builder lines,
2 unrelated comments at SmartRoutingController.php:436/:469, 1 display
string at admin/translations.php:74), every other tree 0; full-path
`views/languages/` app=5; concatenation form `languages/' .` app=3 (the
three builders); dot form `languages.` only public=31 (unrelated JS assets);
direct `languages/en.php` outside the family = 1 (the fallback literal).
Distinguish: singular `app/views/language/selector.php` (rendered literally
at `:202`) is a different directory, out of scope; `admin/translations.php:74`
only displays the path text and is not an includer. Verdict: `en.php` is
LIVE keep-in-place with both READ paths (`:180-187`, `:238-241`) and the
WRITE-BACK path (`:304-317`) - never archive or delete it outside a steps
3–6 change that rewires LanguageController, and no zero-includer claim is
made under this entry. Bounded sample: 1 file in the family. Registration
only — no language-selector or translation-admin behaviour touched.

## Registered LIVE view family — `app/views/admin/partials/` (3 of 4 files), KEPT in place (2026-12-17)

Verified 2026-12-17 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 4 php files
today (search_bar.php, export_buttons.php, mobile_optimization.php,
realtime_updates.php) and no registration for it exists in this file (the
only `admin/partials` mentions here are the A184 out-of-scope note at line
3328). Every includer uses a relative path, so the full-path literal
`admin/partials` returns 0 in all live trees today (app=0; testing=4 is the
visual-test existence list). Observed includers re-read: `search_bar` with
`banking/reconciliation.php:18`, `banking/index.php:25` and
`commissions/index.php:21`; `export_buttons` with `banking/index.php:26`,
`financial-years.php:22` and `commissions/index.php:22`;
`mobile_optimization` with `commissions/index.php:23` (all
`require __DIR__ . '/../partials/<file>.php'`). There is no zero-includer
claim for any of the 3. `realtime_updates.php` is NOT claimed live: zero
live includers today - its only references are archived copies
(`_archive/dead_views/2026-12-07/...`, outside live trees) and the existence
list at `testing/visual_tests/final_validation_test.js:110`; its
disposition needs the dead-view protocol separately (not queued here).
Sweep counts 2026-12-17: bare `partials/` over `app/` = 32 (7 are these
requires; the rest belong to the A180/A184 sibling families); concatenation
forms `partials/' .` and `partials/{$` = 0; the four basenames return 0 in
routes/scripts/config/public/tests/cron. Distinguish by the
`views/admin/partials/` path segment: `views/partials/` is registered by
A184 and `pages/partials/*` is a different sibling (both spot-checked
live-by-design at `DEAD_VIEWS_REGISTER.md:64-69`) - this is not a duplicate
of A184. Verdict: the 3 files above are LIVE keep-in-place admin partials
loaded through relative requires - never archive or delete them outside a
steps 3–6 change that rewires every includer. Bounded sample: 4 files in
the family. Registration only — no admin banking or commission UI
behaviour touched.

## Registered LIVE view family — `app/views/notification/` (10 files), KEPT in place (2026-12-17)

Verified 2026-12-17 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 10 php files
today (index.php, templates.php, create_template.php, edit_template.php,
email_logs.php, sms_logs.php, settings.php, send_test.php, preview.php,
_stat_cards.php) and none is registered in this file (grep `notification`
here returns only unrelated prose at line 26 and the `cron_archive_notifications`
cron name at line 116). `_stat_cards.php` is reached ONLY by relative
include: `_stat_cards.php` with `index.php:13`, `templates.php:16`,
`settings.php:13`, `email_logs.php:13` and `sms_logs.php:13` (all
`include __DIR__ . '/_stat_cards.php';`) — so the full-path literal
`notification/_stat_cards` returns 0 in every live tree today. The 9 page
views are rendered literally by NotificationController: `NotificationController.php:69`
(notification/index), `:88` (templates), `:94` (create_template), `:119`
(edit_template), `:191` (email_logs), `:199` (sms_logs), `:207` (settings),
`:222` (send_test), `:274` (preview); admin routes `routes/web.php:5386-5397`
and JSON endpoints `:2638-2646`. Observed sweep counts 2026-12-17: bare
`notification/` app=13 (the 9 renders plus 4 non-includers: comments at
layouts/admin.php:309 and Campaign/CampaignService.php:18, form actions at
notification/send_test.php:5 and admin/features/notifications.php:59),
routes=3 (URL/handler strings only), scripts/config/public/tests/testing/cron
= 0; full-path `views/notification/` = 0 in every tree (quoted-literal-only
scan is NOT proof); concatenation forms `views/notification/' .` and
`notification/{$` = 0; `notification/_stat_cards` outside the family = 0.
Verdict: all 10 files are LIVE keep-in-place notification views (9 literal
renders + 1 relative-include partial) - never archive or delete any of them
outside a steps 3–6 change that rewires NotificationController and every
partial includer, and no zero-includer claim is made for any of the 10
under this entry. Bounded sample: 10 files in the family. Registration
only — no notification dashboard, template, log or send-test behaviour
touched.

## Registered LIVE view family — `app/views/channel_partner/` (4 files), KEPT in place (2026-12-17)

Verified 2026-12-17 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 4 php files
today (dashboard.php, leads.php, login.php, register.php) and none is
registered in this file (grep `channel_partner` here returned 0 pre-edit).
The 4 views are rendered literally by `Front\ChannelPartnerController`:
`login.php` with `ChannelPartnerController.php:63`, `register.php` with
`:127`, `dashboard.php` with `:245`, `leads.php` with `:361`; routes
`routes/web.php:1124`-`:1131` (`/channel-partner/login`, `/register`,
`/logout`, `/dashboard`, `/leads`, `/submit-lead`). `login` and `register`
are public pages while `dashboard` and `leads` sit behind the partner
session guard (`requirePartner` at `ChannelPartnerController.php:21`, role
check at `:29`). The basenames are generic (`login.php`, `dashboard.php`)
and only meaningful with the `channel_partner/` family segment, and the
family files contain no include/require of each other (0 observed). Sweep
counts 2026-12-17: slash form `channel_partner/` over `app/` = exactly 4
(the render literals) and 0 in every other tree; concatenation form
`views/channel_partner/` = 0 repo-wide (a quoted-literal-only scan is NOT
proof); dot forms (`channel_partner.login` etc.) = 0 in `app/`;
`channel_partner/{$` = 0; `scripts/` mentions of the bare segment are
migration DDL/verification prose and the setup script filename, never a
view path. Verdict: all 4 files are LIVE keep-in-place channel-partner
views (2 public, 2 session-guarded) - never archive or delete any of them
outside a steps 3–6 change that rewires ChannelPartnerController, and no
zero-includer claim is made for any of the 4 under this entry. Bounded
sample: 4 files in the family. Registration only — no channel-partner
login, registration, dashboard or lead behaviour touched.

## Registered LIVE view family — `app/views/dashboard/` (10 of 11 files), KEPT in place (2026-12-18)

Verified 2026-12-18 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 11 php files
today and 10 are live-claimed here. Render matches re-read (12 literal + 1
variable): `RoleBasedDashboardController.php:365`
(enterprise_dashboard, routed `web.php:1954`), `:374` is a LATENT
variable-dispatch path (`"dashboard/{$role}_dashboard"` — only
`web.php.backup:154` names it, no live route), `:411` (cm_dashboard, also
`CMDashboardController.php:43`), `:417` (coo), `:423` (cto, routed
`web.php:1972`), `:545` (hr), `:551` (it), `:630` (marketing), `:709`
(operations); `DashboardController.php:51` (index, routed `web.php:1258`)
and `DashboardController.php:492` (associate); `AchievementController.php:51`
(achievements, routed `web.php:1299`). `associate.php` is NOT claimed live:
it is rendered at `DashboardController.php:492` but that handler has no
live route today (`web.php:1435` routes `/associate/dashboard` to the
distinct `Associate\DashboardController@dashboard`; only the archived
`web.php.backup:80` names the old handler) — its disposition needs the
dead-view protocol, not this entry. Sweep counts 2026-12-17: full-path
`views/dashboard/` = 0 in every tree (renders are `dashboard/<name>` form —
a quoted-literal-only scan is NOT proof), variable form `dashboard/{$` =
app 1 (the `:374` path), concatenation `dashboard/' .` = 0, no
include/require between family files, and the `employee/` directory holds
same-basename sibling dashboards (3 exact basename matches) with the honest
limitation that identical headings alone cannot distinguish them. The
family is mentioned elsewhere only inside other entries
(`DO_NOT_DELETE.md:559` names enterprise_dashboard as a live successor of
an unrouted AdminController method; `:3001` is a services-note) — neither is
a registration of this family. Verdict: the 10 files above are LIVE
keep-in-place dashboard views - never archive or delete any of them outside
a steps 3–6 change that rewires every renderer named, and no zero-includer
claim is made for any of the 10. Bounded sample: 11 files in the family.
Registration only — no dashboard, role-routing or achievement behaviour
touched.

## Registered LIVE view family — `app/views/logging/` (6 files), KEPT in place (2026-12-18)

Verified 2026-12-18 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 6 php files
today (`dashboard.php`, `details.php`, `exports.php`, `logs.php`,
`search.php`, `security-alerts.php`) and none is registered in this file
(grep `logging` here returned 0 pre-edit; line 1494 is an AuthService
instantiation site inside another entry, not a view registration). All 6
are reached through `HasViewRendering` variable dispatch from
`LoggingController`: `LoggingController.php:67` (logging/dashboard),
`:116` (logs), `:165` (security-alerts), `:229` (exports), `:435`
(search), `:483` (details); routes `routes/web.php:3356` through `:3370`;
resolved by `HasViewRendering.php:86` with include at `:88`, so no
full-path literal exists. Sweep counts 2026-12-18: bare `logging/` over
`app/` = 35 (the 6 renders plus other logging-related strings) and
`routes/` = 14 (URL strings only); full-path `views/logging/` = 0 in every
tree (a quoted-literal-only grep is NOT proof); concatenation forms
`logging/' .` and `logging/{$` = 0; the family has no internal includes
(0 observed). Basename collisions elsewhere (`dashboard.php`, `logs.php`
etc. in other directories) are NOT evidence about this family - always
qualify with the `logging/` segment. Verdict: all 6 files are LIVE
keep-in-place logging views reached only through variable rendering -
never archive or delete any of them outside a steps 3–6 change that
rewires LoggingController, and this is not a zero-includer claim for any
of the 6. Bounded sample: 6 files in the family. Registration only.

## Registered LIVE view family — `app/views/shared/` (2 files), KEPT in place (2026-12-19)

Verified 2026-12-19 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 2 php files
today (`profile.php`, `profile_photo_upload.php`) and none is registered in
this file (grep `views/shared`, `shared/profile`, `profile_photo_upload`
here returned 0 pre-edit). `profile_photo_upload.php` is included
RELATIVELY at `auth/profile.php:17`, `user/profile.php:33`,
`farmer_portal/profile.php:31`, `associate/profile.php:161`,
`agent/profile.php:44`, `shared/profile.php:52`, plus `admin/profile.php:40`
via the `APP_PATH` constant form. `shared/profile.php` is rendered at
`EmployeeController.php:792` and `AdminProfileController.php:57` (routes
`routes/web.php:1646` and `routes/web.php:2583`). Honest moved-line note:
`DEAD_VIEWS_REGISTER.md:129` (inside the testimonials entry's bounded
sample) cited `EmployeeController.php:696` on 2026-12-16; re-read
2026-12-19 the render is at `:792` - quoted as observed, not rolled back.
Sweep counts 2026-12-19: bare `shared/` app=14; full-path `views/shared/`
app=1 (only the APP_PATH form - a quoted-literal-only grep would miss the
7 relative includes); concatenation forms `shared/' .` and `shared/{$` =
0; APP_PATH form = 1. Verdict: both files are LIVE keep-in-place
cross-portal profile partials - never archive or delete either outside a
steps 3–6 change that rewires every includer above, and no zero-includer
claim is made for either. Registration only.

## Registered view family (SPLIT verdict) — `app/views/async/` (4 files), KEPT in place (2026-12-19)

Verified 2026-12-19 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 4 php files
today (`create_task.php`, `dashboard.php`, `task_details.php`, `tasks.php`)
and none is registered in this file. All 4 are reached through variable
dispatch from `AsyncController`: `AsyncController.php:43`
(async/dashboard), `:78` (tasks), `:106` (create_task), `:219`
(task_details); web routes `routes/web.php:5876` through `routes/web.php:5881`; the `/api/async/*`
routes at `routes/api.php:1051-1055` call other controller methods and
render no views; the family has no internal includes (0 observed).
SPLIT verdict, stated honestly: 3 are live-routed (`dashboard.php`,
`tasks.php`, `create_task.php`); `task_details.php` is keep-in-place but
NOT claimed live-routed - `taskDetails()` at `AsyncController.php:188` has
no route today (`AsyncController@taskDetails` = 0 in `routes/`; the only
`taskDetails` route is the distinct `AdminSchedulerController.php:40` at
`routes/web.php:3937`). `DEAD_VIEWS_REGISTER.md:125` (inside the genealogy
entry's bounded sample) already sampled the four as live but that is not a
registration in this file. Sweep counts 2026-12-19: bare `async/` app=26
and routes=18 (URL strings), public=713 (unrelated vendored JS);
full-path `views/async/` = 0 in every tree (a quoted-literal-only grep is
NOT proof - variable dispatch is the only path); concatenation forms
`async/' .` and `async/{$` = 0. Also observed (not a fix queued here):
bare `/async/...` redirect targets at `AsyncController.php:175`, `:179`,
`:197`, `:205`, `:247`, `:277` have no matching bare web route.
Verdict: all 4 files are keep-in-place; 3 live-routed, `task_details.php`
awaiting a route or the dead-view protocol - never archive or delete any
outside a steps 3–6 change, and no zero-includer claim is made for any of
the 4. Registration only.

## Registered view family (SPLIT verdict) — `app/views/virtual_tour/` (2 files), KEPT in place (2026-12-19)

Verified 2026-12-19 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 2 php files
today (`index.php`, `ar_furniture.php`) and none is registered in this file
(grep `virtual_tour` here returned 0 pre-edit). Anchors re-read:
`VirtualTourController.php:69` renders `virtual_tour/index` (routed
`routes/web.php:2657`, `/virtual-tour`, no-id redirect guard at `:50-53`)
and `VirtualTourController.php:152` renders `virtual_tour/ar_furniture`
(`arFurniture()` at `:129`); `show($property_id)` at `:42-45` serves
`/virtual-tour/{id}` at `routes/web.php:2658`; the view's JS POST fetch at
`ar_furniture.php:91-92` targets `virtual-tour/ar-furniture` with NO
matching route today (grep over `routes/` = 0). SPLIT verdict, stated
honestly: `index.php` is live-rendered; `ar_furniture.php` is keep-in-place
but NOT live-routed (its renderer and its JS endpoint have no routes).
The family has no internal includes (0 observed; only HTML `required`
attributes). `DEAD_VIEWS_REGISTER.md:129` sampled it (inside the genealogy
entry's bounded sample) but that is not a registration here. Sweep counts
2026-12-19: bare `virtual_tour/` app=2 (exactly the two renders), all other
trees 0; full-path `views/virtual_tour/` = 0 in every tree (a
quoted-literal-only grep is NOT proof); concatenation forms
`virtual_tour/' .` and `virtual_tour/{$` = 0. Verdict: both files are
keep-in-place; `index.php` live-rendered, `ar_furniture.php` awaiting a
route or the dead-view protocol - never archive or delete either outside a
steps 3–6 change, and no zero-includer claim is made for either.
Registration only.

## Registered LIVE view family — `app/views/iot/` (2 files), KEPT in place (2026-12-19)

Verified 2026-12-19 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 2 php files
today (`installation_guide.php`, `service_packages.php`) and none is
registered in this file (case-insensitive `iot|smart-township|installation_guide|service_packages`
grep here returned 0 pre-edit). Anchors re-read: `SmartTownshipController.php:61`
renders `iot/installation_guide` and `SmartTownshipController.php:127`
renders `iot/service_packages`, routed `routes/web.php:94` (`/smart-township`)
and `routes/web.php:95` (`/smart-township/packages`). The family has no
internal includes (0 observed) and the basenames are unique by glob.
Sweep counts 2026-12-19: bare `iot/` app=58 and routes=20 (URL/handler
strings), all other trees 0; full-path `views/iot/` = 0 in every tree (a
quoted-literal-only grep is NOT proof); concatenation forms `iot/' .` and
`iot/{$` = 0. `DEAD_VIEWS_REGISTER.md` never sampled these (its only IoT
mention is a different /admin/iot desk route). Verdict: both files are
LIVE keep-in-place township IoT pages - never archive or delete either
outside a steps 3–6 change that rewires SmartTownshipController, and no
zero-includer claim is made for either. Registration only.

## Registered view family (SPLIT verdict) — `app/views/reports/` (13 files), KEPT in place (2026-12-19)

Verified 2026-12-19 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 13 php
files today (`associate.php`, `customer.php`, `dashboard.php`,
`financial.php`, `generate.php`, `index.php`, `properties.php`,
`property.php`, `sales.php`, `schedule.php`, `scheduled.php`,
`user_activity.php`, `view.php`) and none is registered in this file (no
reports view-family entry exists here - only `storage/reports/` prose and
the distinct `Reports\ReportService` service entry). `ReportController`
renders 11 of 13 at `ReportController.php:62`, `:82`, `:147`, `:206`,
`:227`, `:300`, `:330`, `:362`, `:394`, `:439`, `:468`; routes
`routes/web.php:5628` through `:5639`, `:5951`-`:5954` and `:6177`. SPLIT
verdict, stated honestly: 11 files are live-rendered; `index.php` and
`properties.php` have ZERO live renderers (literal `reports/index.php` /
`reports/properties.php` = 0 in every tree today; concatenation forms
`reports/' .` resolve to other builders, `reports/{$` = 0), so they are
keep-in-place pending the dead-view protocol - already recorded as a
zero-reference candidate at `DEAD_VIEWS_REGISTER.md:139`. The family has
no internal includes (0 observed). Render path: `HasViewRendering.php:86`
builds `dirname(__DIR__, 3) . '/views/' . $view . '.php'` with include at
`:88`, so full-path `views/reports/` = 0 everywhere (a quoted-literal-only
grep is NOT proof). Verdict: all 13 files remain in place; 11 live-rendered,
2 zero-renderer candidates - never archive or delete any outside a steps
3–6 change, and no zero-includer claim is made for any file.
Registration only.

## Registered LIVE view family — `app/views/layouts/` (13 files), KEPT in place (2026-12-19)

Verified 2026-12-19 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 13 php
files today (`admin.php`, `agent.php`, `associate.php`, `base.php`,
`chat_widget.php`, `customer.php`, `employee.php`, `flash-block.php`,
`footer.php`, `header.php`, `partner.php`, `active/footer.php`,
`active/header.php`) and no family registration exists in this file (only
prose and other-entry mentions at lines 170, 189, 237 and 3198-3218 -
`chat_widget.php` stays separately registered at `:3198` by its own entry,
and `header.php.bak2` is a DEAD_VIEWS_REGISTER `:114-116` entry, out of
scope). Mechanism: layouts are loaded by VARIABLE dispatch -
`HasViewRendering.php:16` defaults `$layout = 'layouts/base'`, `:35-45`
auto-detect per view prefix, `HasViewRendering.php:106` builds
`dirname(__DIR__, 3) . '/views/' . $this->layout . '.php'` with include at
`:108`; `BaseController.php:123` declares the same default. Internal
wiring re-read: `base.php:258` (active/header.php), `:260` (header.php),
`:272` (flash-block.php), `:287` (active/footer.php), `:289` (footer.php),
`:305` (chat_widget.php); `flash-block.php` is included by 5 layouts total
(`base.php:272`, `admin.php:505`, `agent.php:184`, `employee.php:204`,
`customer.php:203`). `partner.php` is loaded via dynamic `layouts/partner`
strings in 4 Front controllers (BuilderApply, BuilderPortal, ChannelPartner,
FranchiseApply) and `'layouts/' . $role` at `MarketingToolkitController.php:438` and `:620`. Sweep counts 2026-12-19: bare
`layouts/` app=455 (references across the whole app), routes=3,
scripts=2, tests=3, testing=5; full-path `views/layouts/` app=61;
concatenation form `layouts/' .` app=3; `layouts/{$` = 0; the family has
24 internal include/require statements (its own wiring). `DEAD_VIEWS_REGISTER.md:64`
(register sample, not a registration here) already notes layouts live-by-design.
Verdict: all 13 files are LIVE keep-in-place portal layout shells -
never archive or delete any outside a steps 3–6 change that rewires the
variable layout dispatch and every internal include, and no zero-includer
claim is made for any file. Registration only.

## Registered view family (SPLIT verdict) — `app/views/users/` (8 files), KEPT in place (2026-12-19)

Verified 2026-12-19 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 8 php files
today (`attendance.php`, `leave_detail.php`, `leaves.php`,
`performance.php`, `reporting_structure.php`, `salary_history.php`,
`tasks.php`, `user_properties.php`) and no family registration exists in
this file (the only `users/` mention here is `users/edit.php:96` inside the
A183 components entry). Six files are live-routed renders by
EmployeeController: `EmployeeController.php:1427` (users/attendance),
`:1501` (salary_history), `:1657` (leaves), `:1759` (leave_detail), `:1851`
(reporting_structure) and `EmployeeController.php:1916`
(users/user_properties); routes `routes/employee.php:83`, `:102`, `:105`
plus `routes/web.php:1679`, `:1682`, `:1683`, `:1687`, `:1689`, `:1691`,
`:1693`. SPLIT verdict, stated honestly: 6 are live-routed;
`performance.php` and `tasks.php` are the zero-reference pair already
sampled at `DEAD_VIEWS_REGISTER.md:147-149` - keep-in-place pending the
dead-view protocol, not claimed live, not archived here. Render path:
`HasViewRendering.php:86` builds the view path with include at `:88`, so
the literal `views/users/` counts prove nothing on their own (a
quoted-literal-only grep is NOT proof). Sweep counts 2026-12-19: bare
`users/` app=213, routes=87, scripts=4, tests=2, testing=4; full-path
`views/users/` app=12; dot form `users.` app=181 (mostly unrelated
strings), scripts=10, public=31, testing=12; concatenation `users/' .`
app=3; the family has no internal includes (0 observed). Verdict: all 8
files remain in place - 6 live-routed, 2 zero-reference candidates -
never archive or delete any outside a steps 3–6 change, and no
zero-includer claim is made for any file. Registration only.

## Registered LIVE view family — `app/views/locations/` (6 files), KEPT in place (2026-12-19)

Verified 2026-12-19 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 6 php files
today (`kushinagar-budha-city.php`, `gorakhpur-suryoday-colony.php`,
`gorakhpur-raghunath-nagri.php`, `gorakhpur-bohisawagar.php`,
`lucknow-ram-nagri.php`, `varanasi-ganga-nagri.php`) and none is registered
in this file (0 family registrations pre-edit). Reached ONLY by variable
render: `Front\ProjectController::locationLanding()` builds the slug map
at `ProjectController.php:190-197` and renders `'locations/' . $view` at
`ProjectController.php:224`; six literal routes at `routes/web.php:318-323`
plus `/projects/budha-city` at `:307` (→ `budhaCity()` `:170`);
`HasViewRendering.php:86` builds the path (`:31` render, `:49` dot
normalization, `:88` include, `:99` standalone detection). Full-path
`views/locations/` has NO real includers - the only hits are comments
(`ProjectController.php:169`, `:174`, `routes/web.php:311`); routes hits
for the slash form are URL strings/comments only. Note `/locations/{slug}`
is a different code path, not this family. `DEAD_VIEWS_REGISTER.md:73-75`
flagged these as pending the route check (and `:89` counts 5 location SEO
views while `:40` records all six slugs 200 - honest 5-vs-6 limitation
carried here); that DVR sample is distinct from this registration. Sweep
counts 2026-12-19: bare `locations/` app=114, routes=48, config=8,
public=36, testing=16 (generic segment, mostly unrelated); dot form
`locations.` app=10, config=4, public=217 (unrelated JS); concatenation
`locations/' .` app=1 (the `:224` render); `locations/{$` = 0. Verdict:
all 6 files are LIVE keep-in-place location SEO landing pages loaded only
by the variable render - never archive or delete any outside a steps 3–6
change that rewires ProjectController, and this is explicitly NOT a
zero-includer claim for any of them. Registration only.

## Registered LIVE view family — `app/views/telecaller/` (5 files), KEPT in place (2026-12-20)

Verified 2026-12-20 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 5 php files
today (`dashboard.php`, `followup_automation.php`, `performance.php`,
`recordings.php`, `scripts.php`) and neither this file nor
DEAD_VIEWS_REGISTER has any telecaller mention (0 pre-edit). Reached ONLY
by variable render from `TelecallerPortalController` (class at
`TelecallerPortalController.php:23`, extends BaseController):
`dashboard()` `:71` renders at `TelecallerPortalController.php:181`,
`scripts()` `:198` → `TelecallerPortalController.php:219`,
`performance()` `:230` → `TelecallerPortalController.php:273`,
`recordings()` `:288` → `TelecallerPortalController.php:314`,
`followupAutomation()` `:573` → `TelecallerPortalController.php:654`;
routes `routes/web.php:1744` through `routes/web.php:1752` (dashboard,
scripts, performance, recordings, followup-automation). Render path
`HasViewRendering.php:86` (`:31` render, `:49` dot-normalization,
`:87-88` file_exists/include), so full-path `views/telecaller` = 0
repo-wide today (a quoted-literal-only grep is NOT proof) and
concatenation forms `telecaller/' .` / `telecaller/{$` = 0. The family has
no internal includes (0 observed; only HTML `required` attributes). Note:
`admin/telecaller/` is a DISTINCT family (admin desk), never covered by
this entry. Verdict: all 5 files are LIVE keep-in-place telecaller-portal
views loaded only through variable dispatch - never archive or delete any
outside a steps 3–6 change that rewires TelecallerPortalController, and no
zero-includer claim is made for any file. Registration only.

## Registered LIVE view family — `app/views/customer/grievances/` (2 files), KEPT in place (2026-12-20)

Verified 2026-12-20 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 2 php files
today (`index.php`, `create.php`) and `customer/` has 0 matches in this file
pre-edit. Reached only via `CustomerGrievanceController`:
`CustomerGrievanceController.php:46` renders `customer/grievances/index` and
`CustomerGrievanceController.php:68` renders `customer/grievances/create`,
through `HasViewRendering.php:86` path build (`:31` render, `:49`
dot-normalization, `:87-88` file_exists/include). Routes:
`routes/web.php:7208` through `routes/web.php:7211`
(`/user/township-grievances*`); `routes/web.php:7214`-`:7217` are 301
redirects from the old `/customer/` paths (observed shape only, no verdict).
Full-path literal `customer/grievances` hits today: the 2 live renders
above plus `testing/township_health_probe.php:29` (a health-probe config
listing the view path, not an includer) and the archived log; dot form 0;
concatenation forms only unrelated `/admin/grievances/` URLs - a
quoted-literal-only grep is NOT proof. The family has no internal includes
(0 observed). Distinct family: `admin/township_grievance/` (admin desk,
exists on disk) is never covered by this entry. Verdict: both files are
LIVE keep-in-place customer township-grievance views - never archive or
delete either outside a steps 3–6 change that rewires
CustomerGrievanceController, and no zero-includer claim is made for either.
Registration only.

## Registered LIVE view family — `app/views/pages/marketing/` (3 files), KEPT in place (2026-12-20)

Verified 2026-12-20 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 3 php files
today (`brochure.php`, `templates.php`, `toolkit.php`) and none is
registered in this file (`pages/marketing` = 0 pre-edit; the marketing prose
at lines 965, 1609, 3268, 3298, 3716 belongs to other entries). All 3 are
live-routed renders by `MarketingToolkitController` (class
`app/Http/Controllers/Front/MarketingToolkitController.php:11`,
`index()` `:33`, `templates()` `:430`, `brochure()` `:613`):
`app/Http/Controllers/Front/MarketingToolkitController.php:51` renders
toolkit, `app/Http/Controllers/Front/MarketingToolkitController.php:440`
renders templates, `app/Http/Controllers/Front/MarketingToolkitController.php:633`
renders brochure; routes `routes/web.php:748`, `routes/web.php:764`,
`routes/web.php:775`. Dispatch goes through `HasViewRendering`
(`BaseController.php:47` uses the trait; render `:31`, dot-normalization
`:49`, path build `app/Http/Controllers/Traits/HasViewRendering.php:86`,
`:87-88` file_exists/include) - so full-path `views/pages/marketing` = 0
in every tree is EXPECTED and does NOT mean unused (a quoted-literal-only
grep is not proof); dot form 0, concatenation forms 0, internal includes 0.
Caution: the `templates.php` basename recurs in 9 view directories - always
qualify with the `pages/marketing/` segment. `DEAD_VIEWS_REGISTER.md` never
sampled this family (its line 151 is the different `marketing/analytics.php`
candidate). Verdict: all 3 files are LIVE keep-in-place marketing-toolkit
pages - never archive or delete any outside a steps 3–6 change that
rewires MarketingToolkitController, and no zero-includer claim is made for
any file. Registration only.

## Registered LIVE view family — `app/views/builder_portal/` (3 files), KEPT in place (2026-12-20)

Verified 2026-12-20 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 3 php files
today (`register.php`, `login.php`, `dashboard.php`) and none is
registered in this file (`builder_portal` = 0 pre-edit). All 3 are reached
ONLY by variable dispatch from `Front\BuilderPortalController` (class at
`app/Http/Controllers/Front/BuilderPortalController.php:24`, namespace at
`app/Http/Controllers/Front/BuilderPortalController.php:3`, extends
BaseController): `register()` at
`app/Http/Controllers/Front/BuilderPortalController.php:70` renders
`builder_portal/register` at
`app/Http/Controllers/Front/BuilderPortalController.php:77` (layout
`layouts/partner` at
`app/Http/Controllers/Front/BuilderPortalController.php:79`), `login()` at
`app/Http/Controllers/Front/BuilderPortalController.php:154` renders
`builder_portal/login` at
`app/Http/Controllers/Front/BuilderPortalController.php:161` (layout at
`app/Http/Controllers/Front/BuilderPortalController.php:163`), and
`dashboard()` at
`app/Http/Controllers/Front/BuilderPortalController.php:246` renders
`builder_portal/dashboard` at
`app/Http/Controllers/Front/BuilderPortalController.php:275` (layout at
`app/Http/Controllers/Front/BuilderPortalController.php:281`). Routes:
`routes/web.php:1104` GET `/builder-portal/register` to
`Front\BuilderPortalController@register`, `routes/web.php:1105` POST to
`@doRegister`, `routes/web.php:1106` GET `/builder-portal/login` to
`@login`, `routes/web.php:1107` POST to `@doLogin`,
`routes/web.php:1108` POST `/builder-portal/logout` to `@logout`,
`routes/web.php:1109` GET `/builder-portal/dashboard` to `@dashboard`,
`routes/web.php:1110` POST `/builder-portal/submit-listing` to
`@submitListing` - all 3 files are live-routed, no split. Dispatch goes
through `HasViewRendering` (`app/Http/Controllers/BaseController.php:47`
uses the trait, import at
`app/Http/Controllers/BaseController.php:20`; `render()` at
`app/Http/Controllers/Traits/HasViewRendering.php:31`, dot-normalization
at `app/Http/Controllers/Traits/HasViewRendering.php:49`, path build at
`app/Http/Controllers/Traits/HasViewRendering.php:86`, `file_exists` at
`app/Http/Controllers/Traits/HasViewRendering.php:87`, include at
`app/Http/Controllers/Traits/HasViewRendering.php:88`) - so
full-path `views/builder_portal` = 0 in every tree is EXPECTED and does
NOT mean unused (a quoted-literal-only grep is not proof); dot form 0,
concatenation forms 0, internal includes 0 (only HTML `required`
attributes at `app/views/builder_portal/register.php:10`,
`app/views/builder_portal/register.php:14`,
`app/views/builder_portal/register.php:18`, `app/views/builder_portal/login.php:10`,
`app/views/builder_portal/login.php:14`,
`app/views/builder_portal/dashboard.php:33`). Caution: the
`dashboard.php` and `login.php` basenames recur in dozens of sibling view
directories - always qualify with the `builder_portal/` segment. Distinct
family: the top-level `app/views/builder_apply.php` (rendered by
`Front\BuilderApplyController` at
`app/Http/Controllers/Front/BuilderApplyController.php:24`, routes
`routes/web.php:1102-1103`) and any `admin/builder*` views are never
covered by this entry. Sweep counts: dir segment `builder_portal/` = 3
in `app/` (the three render calls at
`app/Http/Controllers/Front/BuilderPortalController.php:77`,
`app/Http/Controllers/Front/BuilderPortalController.php:161`,
`app/Http/Controllers/Front/BuilderPortalController.php:275`), 0 in
every other tree; slash form `views/builder_portal/` = 0 in every tree;
dot form `builder_portal.` = 0 view renders (3 non-render script-filename mentions in `scripts/migrate_builder_portal.php` comments plus `scripts/setup_production.php:40`); php-suffixed (`builder_portal/register.php`,
`builder_portal/login.php`, `builder_portal/dashboard.php`) = 0;
concatenation forms `builder_portal/' .` and `builder_portal/{$` = 0.
Verdict: all 3 files are LIVE keep-in-place builder-portal views
reached only through variable view dispatch - never archive or delete
any outside a steps 3-6 change that rewires
`app/Http/Controllers/Front/BuilderPortalController.php`, and no
zero-includer claim is made for any of the 3. Registration only.

## Registered LIVE view family — `app/views/farmers_admin/` (6 files), KEPT in place (2026-12-20)

Verified 2026-12-20 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 6 php files
today (`dashboard.php`, `list.php`, `create.php`, `show.php`, `edit.php`,
`search.php`) and none is registered in this file (`farmers_admin` = 0
pre-edit). All 6 are reached ONLY by variable dispatch from
`User\FarmerController` (class at
`app/Http/Controllers/User/FarmerController.php:15`, namespace at
`app/Http/Controllers/User/FarmerController.php:3`, extends
BaseController): `dashboard()` renders `farmers_admin/dashboard` at
`app/Http/Controllers/User/FarmerController.php:46`, `list()` at
`:68`, `create()` at `:91`, `show()` at `:318`, `edit()` at `:347`, and
`search()` at `:432` (the same file also redirect-targets `/farmers_admin/...`
at `:129`, `:136`, `:164`, `:220`, `:248`, `:291`, `:322`, `:351`,
`:385`, `:392`, `:414`). Routes: `routes/web.php:3463` through `:3476`
hold the 14 `/farmers*` routes all to `User\FarmerController` (`@index` at
`:3463-3464`, `@list` at `:3465`, `@create` at `:3466`, `@store` at
`:3467`, `@search` at `:3468`, `@show` at `:3469`, `@edit` at `:3470`,
`@update` at `:3471`, `@delete` at `:3472`, `@addLandHolding` at
`:3473`, `@storeLandHolding` at `:3474`, `@addPurchase` at `:3475`,
`@storePurchase` at `:3476`), and the comment at `routes/web.php:3478`
("Admin Farmer Aliases (Admin management is canonically at /admin/farmers -> FarmerAdminController@index)") precedes the three admin aliases at
`routes/web.php:3479` (`/admin/farmers/directory` to `@list`,
`/admin/farmers/create` to `@create`, `/admin/farmers/{id}` to
`@show`) - all 6 files are live-routed, no split. Dispatch goes through
`HasViewRendering` (`app/Http/Controllers/BaseController.php:47` uses the
trait, import at
`app/Http/Controllers/BaseController.php:20`; `render()` at
`app/Http/Controllers/Traits/HasViewRendering.php:31`, dot-normalization
at `app/Http/Controllers/Traits/HasViewRendering.php:49`, path build at
`app/Http/Controllers/Traits/HasViewRendering.php:86`, `file_exists` at
`app/Http/Controllers/Traits/HasViewRendering.php:87`, include at
`app/Http/Controllers/Traits/HasViewRendering.php:88`) - so
full-path `views/farmers_admin` = 0 in every tree is EXPECTED and does
NOT mean unused (a quoted-literal-only grep is not proof); dot form 0,
concatenation forms 3 (2 slash-concat at `:220` and `:291`, 1 dollar-concat at `:392`), internal includes 0 (no include/require in any of
the 6 files; only HTML `required` attributes in
`app/views/farmers_admin/create.php:22`, `:32`, `:36`, `:42`, `:51` and
`app/views/farmers_admin/edit.php:25`, `:35`, `:39`, `:45`, `:54`). Caution:
all six basenames (`dashboard.php`, `list.php`, `create.php`, `show.php`,
`edit.php`, `search.php`) recur in many sibling view directories - always
qualify with the `farmers_admin/` segment. Sweep counts: dir segment
`farmers_admin/` = 17 in `app/` (all in
`app/Http/Controllers/User/FarmerController.php`: 6 view calls and 11
redirect targets), 0 in every other tree; slash form `views/farmers_admin/`
= 0 in every tree; dot form `.farmers_admin` = 0; concatenation forms 0.
Distinct family: the top-level `app/views/farmer_portal/` (farmer portal
views) and any `admin/farmers*` views (e.g.
`app/views/admin/farmers/`, routed via `FarmerAdminController` at
`routes/web.php:5207`) are never covered by this entry. Verdict: all 6
files are LIVE keep-in-place farmer-admin views reached only through
variable view dispatch (plus `/farmers_admin/...` URL redirects in the
same controller) - never archive or delete any outside a steps 3-6
change that rewires `app/Http/Controllers/User/FarmerController`, and no
zero-includer claim is made for any of the 6. Registration only.

## Registered view family (NOT live-routed) - `app/views/pages/verify/` (2 files), KEPT in place (2026-12-20)

Verified 2026-12-20 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 2 php files
today (`result.php`, `stamp_paper.php`)। `VerifyController` renders them at
`app/Http/Controllers/Front/VerifyController.php:27` (pages/verify/result)
and `app/Http/Controllers/Front/VerifyController.php:44`
(pages/verify/stamp_paper) - but `VerifyController@` has ZERO route
registrations in `routes/` today (grep = 0)। The archive independently
records it as an unrouted controller: `_archive/AGENTS_full_2026-12-01.md:1107`
("reachable only through an unrouted `VerifyController`")। The live verify
gateway is a DIFFERENT code path: `routes/web.php:388`
(`/verify/{type}/{ref_no}`) routes to `Front\PublicVerifyController@verify`,
which renders the distinct `pages/public_verify` (`PublicVerifyController.php:29`),
and `routes/api.php:1620` (`/api/v2/public-verify/...`) serves
`verifyJson`, which returns JSON (exit at `:46`, no view)۔ Sweep counts
2026-12-20: full-path `views/pages/verify` = 0 in every tree (the renders use
the `pages/verify/` form - a quoted-literal-only grep is NOT proof), dot form
`pages/verify.` = 0, concatenation `pages/verify/' .` = 0, internal includes
= 0। Verdict: both files are KEPT in place as rendered-by-code but NOT
live-routed views - awaiting a route or the dead-view protocol; never
archive or delete either outside a steps 3-6 change, and no zero-includer
claim is made for either। Registration only.

## Registered LIVE view family - `app/views/pages/visits/` (3 files), KEPT in place (2026-12-20)

Verified 2026-12-20 by grep over `app/ routes/ scripts/ config/ public/
tests/ testing/ cron/`: the family holds exactly 3 php files today
(`book.php`, `confirm.php`, `my_visits.php`) and none is registered in this
file (`pages/visits` = 0 pre-edit, as are `my_visits`, `visits/book`,
`visits/confirm` and `VisitController`). All 3 are live-routed renders by
`Front\VisitController` (class
`app/Http/Controllers/Front/VisitController.php:12`, extends
`BaseController`): `book()` `:23` renders `pages.visits.book` `:37`,
`confirm()` `:104` renders `pages.visits.confirm` `:112`, `myVisits()`
`:119` renders `pages.visits.my_visits` `:126` (`store()` `:47`, `cancel()`
`:133`); routes `routes/web.php:892` GET `/visit/book`, `:893` POST
`/visit/store`, `:894` GET `/visit/confirm`, `:895` GET
`/visit/my-visits`, `:896` POST `/visit/cancel` - only these 5 `/visit/`
registrations exist, no later override. Dispatch goes through
`HasViewRendering` (`BaseController.php:47` uses the trait; render `:31`,
dot-normalization `:49`, path build
`app/Http/Controllers/Traits/HasViewRendering.php:86`, `:87-88`
file_exists/include) - so full-path `views/pages/visits` = 0 in every tree
is EXPECTED and does NOT mean unused (a quoted-literal-only grep is not
proof); dot form 3 (the three render calls), concatenation forms 0,
internal includes 0 (only HTML `required` attributes at `book.php:135`,
`:140`, `:145`, plus the word "requirements" in the placeholder at `:152`).
Caution: the `book.php` basename recurs in 2 view directories (also
`app/views/admin/plots/book.php`) - always qualify with the `pages/visits/`
segment; `confirm.php` and `my_visits.php` are unique today.
`DEAD_VIEWS_REGISTER.md` never sampled this family (its only "visit" text
is the prose word "Visitor-side" in the live-chat row at line 19); the
other references are not includers - `pages/user_site_visits.php` is the
separate customer "My Site Visits" page posting to `/user/site-visits/book`
and `telecaller/dashboard.php` carries a `$my_visits` data variable. Stale
archive caution: `_archive/AGENTS_full_2026-12-01.md:9318` lists
`pages/visits/*.php` among "complete, never-routed features ... superseded
by SiteVisit flows" - the current routes prove all 3 live, so do not trust
that archive list. Verdict: all 3 files are LIVE keep-in-place site-visit
views reached only through variable view dispatch - never archive or delete
any outside a steps 3-6 change that rewires VisitController, and no
zero-includer claim is made for any of the 3. Registration only.

## Registered LIVE view family - `app/views/custom-features/` (3 files), KEPT in place (2026-12-21)

Verified 2026-12-21 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 3 php files
today (`dashboard.php`, `investment.php`, `neighborhood.php`) and none is
registered in this file (only an other-entry mention at `:852`). All 3 are
LIVE via variable dispatch from `CustomFeaturesController` (class
`app/Http/Controllers/CustomFeaturesController.php:12`):
`CustomFeaturesController.php:34` renders dashboard,
`CustomFeaturesController.php:279` renders neighborhood,
`CustomFeaturesController.php:298` renders investment; routes
`routes/web.php:3351` (`/admin/custom-features`),
`routes/web.php:3353` (neighborhood) and `routes/web.php:3355`
(investment-calculator) through `:3356`। Dispatch goes through
`HasViewRendering.php:86` path build (`BaseController.php:47` uses the
trait), so full-path `views/custom-features` = 0 in every tree today is
EXPECTED and does NOT mean unused (a quoted-literal-only grep is not
proof)। Sweep counts 2026-12-21: bare `custom-features/` app=10,
routes=5, config=4, testing=5; dot form `custom-features.` = 0;
underscore form `custom_features/` = 0; concatenation and variable forms
= 0; the family has no internal includes (0 observed)। Distinct family:
`admin/custom-features/` (exists on disk) is the admin sibling page
family, never covered by this entry। `DEAD_VIEWS_REGISTER.md` never
sampled this family। Verdict: all 3 files are LIVE keep-in-place
custom-features views - never archive or delete any outside a steps 3-6
change that rewires CustomFeaturesController, and no zero-includer claim
is made for any file। Registration only.

## Registered LIVE view family - `app/views/farmer_portal/` (8 files), KEPT in place (2026-12-21)

Verified 2026-12-21 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 8 php files
today (`dashboard.php`, `land_holdings.php`, `payments.php`, `agreements.php`,
`profile.php`, `login.php`, `land_holding_form.php`, `purchase_form.php`)
and none is registered as a family in this file (the mentions at `:3576`
are shared/-prose inside another entry and `:3984` is the farmers_admin
"Distinct family" note - the latter is a distinct already-registered
family). All 8 are LIVE via variable/`__DIR__` dispatch re-read today:
`FarmerDashboardController.php:53` (dashboard), `:79` (land_holdings),
`:93` (payments), `:107` (agreements), `FarmerDashboardController.php:168`
(profile); `FarmerController.php:156` (land_holding_form, from
`addLandHolding()` `:148`) and `FarmerController.php:240` (purchase_form,
from `addPurchase()` `:232`); `FarmerAuthController.php:45` builds the
`views/farmer_portal/login.php` path explicitly. Routes:
`routes/web.php:1632` (farmer login) and `routes/web.php:1635` (dashboard) through
`:1641`; farmer-admin form routes `routes/web.php:3474` and `:3476`.
Dispatch otherwise goes through `HasViewRendering.php:86` path build.
Sweep counts 2026-12-21: bare segment `farmer_portal/` app=8 (exactly the
live references), all other trees 0; full-path `views/farmer_portal/`
app=1 (only the login literal - a full-path-only scan would miss the other
7); dot form 0; concatenation forms 0. Internal includes: exactly 1
(`profile.php:31` includes `shared/profile_photo_upload.php`, itself
registered live under A207). Verdict: all 8 files are LIVE keep-in-place
farmer-portal views - never archive or delete any outside a steps 3-6
change that rewires their controllers, and no zero-includer claim is made
for any file. Registration only.

## Registered LIVE view family - `app/views/mlm/` (5 files), KEPT in place (2026-12-21)

Verified 2026-12-21 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 5 php files
today (`commissions.php`, `genealogy.php`, `network_tree.php`, `payouts.php`,
`register.php`) and no family registration exists in this file (the only
mention is inside another entry at `:665`). Why two scans are each
incomplete: full-path `views/mlm/` in `app/` = exactly 1
(`MLMTreeController.php:220` builds `__DIR__ . '/../../views/mlm/genealogy.php'`,
included at `:222`, with the distinct `admin/mlm` fallback at `:225`),
while `view('mlm/` = the other 4 (`MLMDashboardController.php:280`
network_tree, `MLMDashboardController.php:329` commissions,
`MLMDashboardController.php:396` payouts, `MLMDashboardController.php:512`
register) via `HasViewRendering.php:120` → `:122` → path build
`HasViewRendering.php:86` (`BaseController.php:47` uses the trait) —
neither scan alone sees all 5. Routes `routes/web.php:272`-`:278`, `:1469`,
`:1566`, `:1568`. Sweep counts 2026-12-21: `mlm/` app=150 routes=95
config=21 public=496 testing=19 (generic segment, mostly unrelated
MLM/asset strings); full-path `views/mlm/` app=1; `view('mlm/` app=4;
concatenation `mlm/' .` = 0; no internal includes. Distinct sibling
family: `app/views/admin/mlm/` (20 files) is never covered by this entry.
Verdict: all 5 files are LIVE keep-in-place MLM portal views - never
archive or delete any outside a steps 3-6 change that rewires their
controllers, and no zero-includer claim is made for any file.
Registration only.

## Registered view family (SPLIT verdict) - `app/views/gallery/` (2 files), KEPT in place (2026-12-22)

Verified 2026-12-22 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 2 php files
today (`index.php`, `project.php`) and no family registration exists here
(only unrelated `lightgallery.min.css` mentions at `:211` and `:237`).
Anchors re-read at `app/Http/Controllers/GalleryController.php`:
`app/Http/Controllers/GalleryController.php:90` renders `gallery/index`,
`app/Http/Controllers/GalleryController.php:154` renders `gallery/project`,
and `app/Http/Controllers/GalleryController.php:150` redirects to
`/gallery`. SPLIT verdict, stated honestly: `project.php` is live-routed
(`routes/web.php:140` `/gallery/{id}` → `GalleryController@project`);
`index.php` is keep-in-place because live controller code renders it, NOT
because a route reaches it - `/gallery` today routes to
`Front\PageController@gallery` (`routes/web.php:79`), the old
`$router->get('/gallery', 'GalleryController@index');` survives only in the
archived twin `routes/web.php.backup:287` (quoted as observed, not live),
and the `:150` redirect targets that unrouted URL. Dispatch goes through
`app/Http/Controllers/Traits/HasViewRendering.php:86`, so full-path
`views/gallery` = 0 repo-wide is EXPECTED and does NOT mean unused (a
quoted-literal-only grep is not proof). Sweep counts 2026-12-22: bare
`gallery/` app=18 routes=10 public=62 (generic segment); dot form app=3
public=33; concatenation `gallery/' .` app=2; full-path `views/gallery` = 0
in every tree. Distinct family: `admin/gallery/` (3 files) is never
covered by this entry. Verdict: both files stay in place - `project.php`
live-routed, `index.php` rendered-but-unrouted - and no zero-includer claim
is made for either. Registration only.

## Registered LIVE view family - `app/views/universal/` (1 file), KEPT in place (2026-12-22)

Verified 2026-12-22: `app/views/universal/` holds exactly 1 php file today
(`quick_call_desk.php`) and none is registered in this file (grep
`views/universal` / `universal/` here returned 0 pre-edit). It is reached
only through variable view dispatch: `app/Http/Controllers/Universal/QuickCallController.php:71`
renders `universal/quick_call_desk` (from `index()` at `:22`, class at `:7`;
`app/Http/Controllers/BaseController.php:47` uses the trait, `app/Http/Controllers/Traits/HasViewRendering.php:86`
builds the path with include at `:88`). Route: `/quick-call` -
`routes/web.php:1746` today (`$router->get('/quick-call', 'Universal\\QuickCallController@index');`
- the coordinator cited `:1743`; the line has moved and is quoted as
observed), POSTs follow in the same block. Full-path `views/universal` in
`app/` = 0 today (a quoted-literal-only grep is NOT proof); bare segment
`universal/` app=1 (the render); dot form 0; concatenation 0.
`DEAD_VIEWS_REGISTER.md:125` already samples it as live but that is not a
registration here. Verdict: `quick_call_desk.php` is LIVE keep-in-place -
never archive or delete it outside a steps 3-6 change that rewires
QuickCallController, and this is explicitly not a zero-includer claim.
Registration only.

## Registered view family (SPLIT verdict) - `app/views/marketing/` (8 files), KEPT in place (2026-12-22)

Verified 2026-12-22 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 8 php files
today (`analytics.php`, `campaigns.php`, `capture_lead.php`,
`create_campaign.php`, `dashboard.php`, `lead_details.php`, `leads.php`,
`settings.php`) and no family registration exists here। 7 files are
live-rendered (8 render lines - dashboard has two): `dashboard.php` at
`app/Http/Controllers/Marketing/MarketingController.php:20` and
`app/Http/Controllers/Marketing/MarketingAutomationController.php:42`,
`settings.php` at `app/Http/Controllers/Marketing/MarketingController.php:80`,
`leads.php` at `app/Http/Controllers/Marketing/MarketingAutomationController.php:76`,
`lead_details.php` at `app/Http/Controllers/Marketing/MarketingAutomationController.php:112`,
`capture_lead.php` at `app/Http/Controllers/Marketing/MarketingAutomationController.php:129`,
`campaigns.php` at `app/Http/Controllers/Marketing/MarketingAutomationController.php:264`,
`create_campaign.php` at `app/Http/Controllers/Marketing/MarketingAutomationController.php:285`।
SPLIT verdict, stated honestly: `analytics.php` is zero-reference (the
`.php` literal = 0 in every tree; the slash form\x27s only app hit is its own
self-URL and its routes hits are the successor JSON URL) and is ALREADY a
dead-view candidate at `docs/DEAD_VIEWS_REGISTER.md:151` - kept pending the
dead-view protocol, not archived here। Sweep counts 2026-12-22: full-path
`views/marketing/` = 0 in every tree (variable dispatch via
`HasViewRendering`, so a quoted-literal-only grep is not proof); bare
`marketing/` app=87 routes=90 scripts=1 config=5 (generic segment)।
Verdict: all 8 stay in place - 7 live-rendered, 1 zero-reference candidate
- and no zero-includer claim is made for the 7 live files। Registration
only.

## Registered LIVE view family - `app/views/front/` (3 files), KEPT in place (2026-12-22)

Verified 2026-12-22 by full-tree grep over `app/ routes/ scripts/ config/
public/ tests/ testing/` plus `cron/`: the family holds exactly 3 php files
today (`digital-booking.php`, `digital-document.php`, `digital-success.php`)
and none is registered in this file. All 3 are LIVE renders by
`Front\DigitalBookingController`: `app/Http/Controllers/Front/DigitalBookingController.php:63`
(digital-booking, method `show()`), `app/Http/Controllers/Front/DigitalBookingController.php:94`
(digital-document, `viewDocument()`), `app/Http/Controllers/Front/DigitalBookingController.php:458`
(digital-success, `success()`)। Routes: `routes/web.php:404`
(`/booking/digital/{bookingNumber}`), `routes/web.php:405` (document),
`routes/web.php:412` (success)। Dispatch goes through
`app/Http/Controllers/BaseController.php:47` (trait) and
`app/Http/Controllers/Traits/HasViewRendering.php:86` (path build), so
full-path `views/front` = 0 in every live tree today (the only full-path
hit is a docs/DESIGN.md prose line) - a quoted-literal-only grep is NOT
proof। Stale citation, quoted as observed: the coordinator cited
`DigitalBookingController.php:417`, which is an empty line today (the
success render is at `:458`)। Sweep counts 2026-12-22: bare `front/` app=4
(3 renders + unrelated `AIImageTagger.php:76`); dot form app=2;
concatenation 0; no internal includes (the one naive `require` match is
prose in `digital-booking.php:229`)। Verdict: all 3 files are LIVE
keep-in-place digital-booking views - never archive or delete any outside
a steps 3-6 change that rewires DigitalBookingController, and no
zero-includer claim is made for any file. Registration only।

## Registered LIVE view family - `app/views/language/` (1 file), KEPT in place (2026-12-22)

Verified 2026-12-22: `app/views/language/` holds exactly 1 php file today
(`selector.php`) and no family registration exists in this file (only the
out-of-scope note inside the `languages/` entry at `:3403-3404`)। It is
reached only through a variable include: `app/Http/Controllers/Utility/LanguageController.php:202`
(`return $this->renderView('language/selector', $this->data);`) through
the private `renderView` path build at `app/Http/Controllers/Utility/LanguageController.php:352`
(`$viewPath = __DIR__ . '/../../../views/' . str_replace('.', '/', $view) . '.php';`,
file_exists `:354`, include `:355`)। Route: `/language/selector` at
`routes/web.php:4874` (the coordinator cited `:4869` - `routes/web.php` moved
during the session; line quoted as observed)۔ Sweep counts 2026-12-22:
full-path `views/language/` = 0 in every tree (variable dispatch - a
quoted-literal-only grep is NOT proof); bare `language/` app=15 routes=2
(generic segment); dot form app=12 config=1 public=34 (unrelated);
concatenation 0। Verdict: `selector.php` is LIVE keep-in-place - never
archive or delete it outside a steps 3-6 change that rewires
LanguageController's renderView path, and this is explicitly not a
zero-includer claim. Registration only।

## Registered LIVE view family - `app/views/pwa/` (1 file), KEPT in place (2026-12-22)

Verified 2026-12-22: `app/views/pwa/` holds exactly 1 php file today
(`install_prompt.php`) and no family registration exists in this file (grep
`pwa` in this file returns 0 matches). It is reached only through a variable
include: `App\Http\Controllers\Tech\PWAController::installPrompt()` at
`app/Http/Controllers/Tech/PWAController.php:646` (method `installPrompt()`
at `:646-651`) calls `$this->render('pwa/install_prompt')` at
`app/Http/Controllers/Tech/PWAController.php:650`, and the `render()` path
build at `app/Http/Controllers/Traits/HasViewRendering.php:86`
(`app/Http/Controllers/Traits/HasViewRendering.php:87` file_exists, `app/Http/Controllers/Traits/HasViewRendering.php:88` include) - so
full-path `views/pwa/` returns 0 in every
live tree today (a quoted-literal-only grep is NOT proof). There is no
route registration for `installPrompt` (grep `installPrompt` in `routes/`
returns 0). Sweep counts 2026-12-22: full-path `views/pwa/` = 0 in every
tree; bare `pwa/` = 2 (the `PWAController.php:650` render string plus an
unrelated `app/views/layouts/base.php:165` manifest href); dot form = 0;
php-suffixed = 0; concatenation = 0. Verdict: `install_prompt.php` is LIVE
keep-in-place - never archive or delete it outside a steps 3-6 change that
rewires PWAController's render path, and this is explicitly not a
zero-includer claim. Registration only。

## Automation-critical accounts

## Automation-critical accounts

See `QA_ACCOUNTS.md` — never delete/deactivate accounts that `test_login`
modes resolve to without repointing automation first.

