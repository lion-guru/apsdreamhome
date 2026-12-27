# APS Dream Home — IMAGE ISSUE CONTEXT + PLAN (single source of truth)

> **Purpose:** Koi bhi model/agent is file ko padh kar screenshots ki problems,
> unka root cause, fix status aur aage ka plan samajh sakta hai. Har naye screenshot
> batch ke baad is ledger me entry add karein.
>
> **How to use:** §2 image ledger → §3 root-cause classes → §4 fix status matrix
> (FIXED vs PENDING vs OWNER-BLOCKED) → §5 execution plan → §6 rules.
> Companion docs: `APS_E2E_AUDIT_AND_WORKFLOW_20261225.md` (58-screen audit + E2E workflow),
> `APS_FORWARD_PLAN_20261226.md` (technical roadmap).

---

## 1. Environment
- Repo root: `C:\xampp\htdocs\apsdreamhome` (custom PHP MVC + Flutter app)
- Flutter: `mobile/apsdreamhome_app_v2` (lib/, pubspec)
- PHP: `app/Http/Controllers/Api/*`, `app/Http/Controllers/Front/*`
- Guards/verify:
  ```
  cd mobile/apsdreamhome_app_v2 && flutter analyze --no-pub
  powershell -NoProfile -File scripts\check_mobile_claims.ps1
  C:\xampp\php\php.exe -l <touched.php>
  node testing/visual_tests/MASTER_TEST_RUNNER.js
  node testing/visual_tests/E2E_MASTER_TEST.mjs
  ```
- **CRITICAL:** Screenshots come from installed APK (1.2.11+14 / Play 1.2.12) which can
  LAG source. Before "fixing" anything visible in a screenshot, grep the source — many
  items are already fixed and only need rebuild/reinstall.

---

## 2. IMAGE LEDGER (pixel-verified in this conversation)

Format: `ID | screen | visible problem | root cause | source file(s) | status | P`

### IMG-01 | Colonies list — Raghunath Nagri
- **Visible:** Title "Raghunath Nagri" renders VERTICALLY (1 letter/line); block-rate row
  overflows off right edge (`A ₹1500 · B ₹1250 · C ₹1500 · COMMERCIAL_CORNER ₹1650 · C` cut);
  no location line; no "Starting from ₹X per sqft" column; `COMMERCIAL_CORNER` raw enum
  (not humanized); Sold 0/162.
- **Cause:** narrow-column layout collapse + un-wrapped rate list (old APK) + raw DB key.
- **Files:** `lib/presentation/pages/customer/colonies_page.dart` (~L280-370).
- **Status:** Source has `maxLines:1+ellipsis`, `ConstrainedBox(120)` price column,
  `Wrap` for rates, `₹` — **partially FIXED, needs rebuild**; `COMMERCIAL_CORNER`
  humanization still **PENDING**; verify on narrow width.
- **Priority:** P0 (visual breakage).

### IMG-02 | Colonies list — Budh Bihar Colony
- **Visible:** block-rate row sits inline/overlapping location row; image placeholder
  (no photo); RERA badge "RERA & 143 VERIFICATION ON REQUEST"; Sold 0/13 consistent.
- **Cause:** rate row placement (old APK); missing colony image in DB.
- **Files:** `colonies_page.dart`; DB `colonies` image column.
- **Status:** Source moved rates to own wrapping row — **FIXED pending rebuild**; photo = data.
- **Priority:** P1.

### IMG-03 | AI Assistant chat — Suryoday Colony context
- **Visible:** `Connection error. Please try again.` bubble; status `Ready` +
  `Connection Issue` contradiction; raw `**markdown**` in reply; pinned
  "Asking about: Suryoday Colony" IGNORED (AI listed Raghunath/Shastri Nagar instead);
  duplicate AI FAB overlapping chat.
- **Cause:** API host unreachable (base URL) + pinned context not sent/honored + old APK
  markdown renderer + FAB hide list gap.
- **Files:** `lib/presentation/pages/ai/ai_chatbot_page.dart` (Dart side now has
  `_RichAssistantText`, `_hasConnectionIssue`, `_withPinnedContext`+`context_label`,
  sanitized errors — **FIXED pending rebuild**); server persona/corpus = `app/Http/Controllers/Api/AIAgentApiController.php` (**PENDING**); base URL = infra (**OWNER**).
- **Priority:** P0.

### IMG-04 | Live Chat — APS Support Team (garbled welcome + dead-end)
- **Visible:** Bot welcome `τ|Æ|ª|» Welcome to APS Dream Home!...` (mojibake); user
  "hello" / "kya help kar sakte ho" — **no bot reply** (dead-end); AI FAB on chat screen.
- **Cause:** DB `widget_settings.welcome_message` corrupted + old APK (no auto-ack/polling).
- **Files:** `app/Http/Controllers/Front/LiveChatWidgetController.php::cleanWelcome()`
  (**FIXED** this session), `lib/presentation/pages/tools/live_chat_page.dart`
  (`_cleanBotText`, session persist, real last_id polling, offline/greeting auto-ack —
  **FIXED pending rebuild**); DB value cleanup = **OWNER**; FAB hide on chat route = **PENDING**.
- **Priority:** P0.

### IMG-05 | Home — Gorakhpur Locations / Booking Journey / Need Help
- **Visible:** fabricated "24/7 Site Visits" tile; **TWO FABs stacked** (AI sparkle above
  support headset FAB) overlapping Need Help card.
- **Cause:** hardcoded fake stat + two FABs both shown on /home.
- **Files:** `lib/presentation/pages/customer/home_page.dart` (24/7 tile **REMOVED**,
  counters from `coloniesStatsProvider` with `—` **FIXED pending rebuild**);
  `lib/app.dart` L118-131 hide logic (`routePath == '/home'` should hide AI FAB but
  screenshot shows it → verify actual route path / old APK) + support FAB in home page.
- **Priority:** P0 (double-FAB), P1 (stat).

### IMG-06 | Home Loan Apply
- **Visible:** `Contact number: 8564978568 — team isi par call karegi.` (QA/profile phone
  presented as team callback); success green banner while keyboard open + fields still
  showing placeholders (form not reset / required-field validation uncertain).
- **Cause:** profile phone leaked as contact; form UX.
- **Files:** `lib/presentation/pages/customer/home_loan_apply_page.dart` (line replaced
  with `AppConstants.supportPhone` + no raw-exception toast — **FIXED pending rebuild**);
  form validation/reset = **PENDING**.
- **Priority:** P1 (phone), P1 (validation).

### IMG-07 | RERA Lookup
- **Visible:** `RERA Number: null / Status: null`.
- **Cause:** NULL DB columns rendered literally + no server normalization.
- **Files:** `lib/presentation/pages/tools/rera_lookup_page.dart` (`_safeText` +
  `Not published yet` **FIXED**); `app/Http/Controllers/Api/MobileUserApiController.php::reraProjects()`
  (normalized + honest message **FIXED**); DB `rera_number` NULL = **OWNER**.
- **Priority:** P0.

### IMG-08 | Global NACH banner leak
- **Visible:** "No eligible booking found. NACH can be set up once you have a booking..."
  on unrelated screens (global/bottom banner).
- **Cause:** old APK; current source only shows it as SnackBar inside `nach_mandate_page.dart:133`.
- **Files:** `lib/presentation/pages/.../nach_mandate_page.dart`; `app_localizations.dart:8947`.
- **Status:** **FIXED pending rebuild** (verify no other global banner path).
- **Priority:** P1.

### IMG-09 | My Listings (empty, dark)
- **Visible:** `+ Post Property` extended FAB **CLIPPED at bottom-right** (label cut,
  overlapping gesture bar/nav); AI FAB also present; dark theme inconsistent with light app.
- **Cause:** `FloatingActionButton.extended` positioned by default FAB slot colliding with
  bottom inset/nav; theme mismatch.
- **Files:** `lib/presentation/pages/property/my_listings_page.dart` L175-184 (FAB) —
  **PENDING** (add bottom padding/SafeArea or move into body, consider unified theme).
- **Priority:** P1.

### IMG-10 | My Contacts — Add Contact dialog
- **Visible:** AI FAB visible OVER dimmed dialog; "+" FAB behind; dialog fields fine
  (Name*, Mobile(10-digit)*, Email, Property ref, Notes, Cancel/Save); contacts 0/0/0.
- **Cause:** `fabRouteObserver.popupCount` not counting this dialog (or old APK).
- **Files:** `lib/app.dart` L118-131 hide conditions — **PENDING** (verify popup observer
  hooks all dialogs/sheets; add route/page-level hide).
- **Priority:** P1.

### IMG-11 | Messages (empty)
- **Visible:** clean empty state "No message threads yet"; AI FAB ok.
- **Status:** **No bug** (reference for correct empty state).
- **Priority:** —

### IMG-12/13 | Post Property — furnishing dropdown OPEN (Farmhouse / Plot)
- **Visible:** dropdown menu renders as DETACHED floating panel mid-screen, overlapping
  Area/Bedrooms/Add Photos, extending off right edge; AI FAB sits ON the options.
- **Cause:** `DropdownButtonFormField` menu overlay mispositioned (likely ancestor
  constraint/transform from scroll/keyboard) + FAB not hidden while dropdown open.
- **Files:** `lib/presentation/pages/customer/post_property_page.dart` `_buildDropdown()`
  L380-404 (`isExpanded:true` present) — **PENDING** (investigate overlay placement;
  ensure `DropdownButton` inside proper scroll context, `isExpanded` + hint, or use
  `DropdownMenu`; hide FAB when any overlay open). FAB: `lib/app.dart`.
- **Priority:** P0 (form unusable while open).

### IMG-14 | Post Property — normal state
- **Visible:** Furnishing field correctly shows "Unfurnished"; Location focused; layout OK;
  AI FAB overlaps "Add Photos" area.
- **Status:** base layout fine; only FAB overlap = **PENDING** (same as IMG-10).
- **Priority:** P1 (FAB).

### IMG-15 | Home (21:18) — variant
- **Visible:** same as IMG-05 — double FAB (AI + support headset) stacked over Need Help
  card; Booking Journey carousel (left card partially cut = normal carousel scroll).
- **Status:** see IMG-05. AI FAB shown on home despite `routePath == '/home'` hide rule →
  verify route string (`/home` vs actual) in source; **PENDING**.
- **Priority:** P0 (FAB collision).

### IMG-16 | Live Chat landing (green)
- **Visible:** Start New Chat / Call Instead / WhatsApp + info card; **AI FAB overlaps
  info card** right edge.
- **Cause:** this landing route not in FAB hide list (app.dart hides `/live-chat`,
  `/ai-chat`, `*support*` — landing may be another path).
- **Files:** `lib/app.dart` hide list — **PENDING** (add landing route; verify actual path).
- **Priority:** P1.

### IMG-17 | APS Support Team chat (21:17)
- **Visible:** garbled welcome `τ|Æ|ª|» Welcome...`; user messages with **no reply**;
  AI FAB present on chat.
- **Status:** same as IMG-04 — Dart+PHP **FIXED pending rebuild**, DB welcome cleanup
  **OWNER**, FAB hide **PENDING**.
- **Priority:** P0.

### IMG-18 | Register (earlier batch)
- **Visible:** red snackbar `Exception: Registration failed: Unknown error occurred`;
  phone `+91 8564978568` (test/QA account data); Referral `APS0001`; sponsor line partially
  hidden by snackbar.
- **Cause:** raw exception leaked to UI (old APK + server returning raw) + test data.
- **Files:** `lib/core/services/api_service.dart` (**FIXED** friendly mapping),
  `app/Http/Controllers/Api/MobileAuthApiController.php::register()`
  (**FIXED**: `needs_login` success path, generic error, `php -l` PASS);
  DB test rows (`rohan`/8564978568/APS0001 default) = **OWNER**.
- **Priority:** P0.

### IMG-19 | AI Suggestions (empty)
- **Visible:** "No AI Suggestions Yet — As you browse properties, our AI will generate
  personalized suggestions for you." — empty dead-end.
- **Cause:** no backend source or never populated.
- **Files:** `lib/presentation/pages/.../ai_suggestions*` — **PENDING** (wire endpoint or
  remove entry point; do not ship empty promise screen).
- **Priority:** P1.

### IMG-20 | Site Visits — action error banner ("not found or access denied")
- **Visible:** completing/cancelling/rescheduling a site visit that IS shown in the list
  returned "not found or access denied".
- **Cause:** `SiteVisitController` list SELECT used `(agent_id = ? OR assigned_to = ?)` but
  the 3 action UPDATEs used only `agent_id` → 0 rows for assigned/owner-visible visits.
- **Files:** `app/Http/Controllers/Associate/SiteVisitController.php` — **FIXED** (all 3
  UPDATEs now mirror list visibility: `agent_id OR assigned_to OR owner_id` + tenant;
  3 raw-exception flashes genericized). **E2E retest pending.**
- **Priority:** P0.

### IMG-21 | My Leads — "Propo" truncation + FAB overlap
- **Visible:** pipeline column header cut to "Propo"; floating AI FAB overlaps content.
- **Cause:** `.crm-pipeline` in `leads.php` has `overflow-x:auto` → horizontal scroll is by
  design (text cut at viewport edge, not a layout break). FAB overlap = class G (global FAB).
- **Files:** `app/views/associate/leads.php` — **P3 accepted-risk** (scroll), FAB P3.
- **Priority:** P3.

### IMG-22 | Dashboard — "a Associate" grammar
- **Visible:** "You are currently a Associate…".
- **Cause:** hardcoded article.
- **Files:** `app/views/associate/dashboard.php` — **FIXED** (`preg_match('/^[AEIOU]/i')`
  picks a/an dynamically).
- **Priority:** P3.

### IMG-23 | Dashboard — duplicate "Direct" attribution chip
- **Visible:** two identical Direct chips in Lead Attribution.
- **Cause:** `DashboardController::getLeadAttributionStats` sets
  `direct_traffic = sourceMap['direct']` (same value as `direct`) → view rendered both.
- **Files:** `app/views/associate/dashboard.php` — **FIXED** (duplicate
  `direct_traffic` badge removed; git-diff verified; only one `Direct:` chip remains).
- **Priority:** P2.

### IMG-24 | AI Coach — "Employee access required" banner
- **Visible:** red employee-only banner on the user's own AI Coach page.
- **Cause:** `EmployeeSelfServiceController::requireEmployeeLogin` set the flash then
  redirected to `/employee/login`, which bounced a logged-in non-employee straight back
  into their own portal with the flash still pending → rendered on the wrong page.
- **Files:** `app/Http/Controllers/Employee/EmployeeSelfServiceController.php` —
  **FIXED** (logged-in non-employee → bilingual flash + redirect to `BASE_URL`;
  anonymous users still go to `/employee/login`).
- **Priority:** P1.

### IMG-25 | Associate ID card — seed phone `9876543211`
- **Visible:** test phone on the digital ID card.
- **Cause:** DB row (seed data; same number as `_archive/root_docs/MASTER_LOGIN_CREDENTIALS.md`).
  Code renders whatever the DB holds.
- **Files:** none in code — **OWNER DB cleanup** (tag & remove test rows).
- **Priority:** P1 (owner).

### IMG-26 | Web APS AI chat — raw `**Site Visit:**` markdown
- **Visible:** bot reply shows literal `**Site Visit:**` markers.
- **Cause:** `smart_chatbot.php::formatMessage` escaped HTML but never rendered markdown.
- **Files:** `app/views/components/smart_chatbot.php` — **FIXED** (`**bold**` → `<strong>`
  regex added before linkify).
- **Priority:** P2.

### IMG-27 | Status labels — Active/Inactive contradiction
- **Visible:** a record displaying both Active and Inactive labels at once.
- **Cause:** **NOT pinned this pass** — exact page/element needs re-verification from the
  next screenshot, then grep the status rendering (cf. archive lesson: render from the real
  `is_active`, not a phantom `status` column).
- **Files:** TBD — **PENDING root-cause.**
- **Priority:** P1 (re-scan required; do not guess-fix).

### IMG-28 | Property detail — raw machine codes in H1/description
- **Visible:** `residential Plot RN-CORNER_C-007 … (Block CORNER_C)` as page H1.
- **Cause:** `properties.title` written by plot-sync with generator codes (generator
  location still to be found in `scripts/`).
- **Files:** `app/views/properties/property_detail.php` — **FIXED display-only**
  (H1, breadcrumb, `page_title`, `$propDesc`: `Block CORNER_C` → `Block Corner C`;
  DB untouched). **Still open:** locate the title generator + clean DB titles (P2).
- **Priority:** P2.

### IMG-29 | Property detail — Location tab placeholder, no map
- **Visible:** Location tab shows placeholder text, no map.
- **Cause:** no map embed wired (static map / lat-lng not rendered).
- **Files:** `property_detail.php` Location tab — **PENDING** (embed Google static map
  keyed by colony/lat-lng, or honest "map coming soon" copy). Owner: API key.
- **Priority:** P2.

### IMG-30 | Properties hero — "5 verified" vs 627 listings
- **Visible:** hero badge claims "verified properties" while the grid shows 627.
- **Cause:** `PropertyPageController` `$where` counts active non-deleted properties only —
  there is no verified flag; label overstated.
- **Files:** `app/views/pages/properties.php` — **FIXED** (label → "properties available").
- **Priority:** P2.

### IMG-31 | Add Property — AI FAB overlap + wrong-city placeholder
- **Visible:** FAB sits over the form; city placeholder says "e.g. Mathura" (site is
  Gorakhpur).
- **Cause:** class G (FAB hide-list doesn't cover this form) + copy-paste placeholder.
- **Files:** `app/views/associate/add_property.php`, `app/views/buyer/dashboard.php` —
  **FIXED** placeholders → `'e.g. Gorakhpur'`; FAB overlap = **P3 accepted-risk**.
- **Priority:** P3.

### IMG-32 | Call Recordings — duration stat wraps
- **Visible:** `H:i:s` total/avg duration breaking across lines.
- **Cause:** `fs-4` + wrap in narrow stat cards.
- **Files:** `app/views/associate/call_recordings/index.php` — **FIXED**
  (`fs-5 text-nowrap` on both stats).
- **Priority:** P3.

### IMG-33 | Cash Collection form
- **Visible:** cash collection entry form reviewed in this batch.
- **Cause:** no source defect pinned in this pass (submission → list → totals still to be
  exercised E2E).
- **Files:** — **PENDING E2E** (submit, then verify list + daily totals).
- **Priority:** P2 (verify, not fix).

### IMG-34 | Auto Outreach — red zero counters + dry-run warning
- **Visible:** Failed/Skipped tiles showed `0` in alarming red; dry-run warning copy.
- **Cause:** `text-danger` applied unconditionally; warning copy verified honest (no change).
- **Files:** `app/views/pages/user/autopilot.php` — **FIXED** (red only when `> 0`).
- **Priority:** P3.

### IMG-35 | Leaderboard — "—" rank for unranked user
- **Visible:** rank tile shows a dash instead of a word.
- **Cause:** fallback `'-'` (non-ASCII dash) for rank 0.
- **Files:** `app/views/associate/leaderboard.php` — **FIXED** (muted "Unranked" span).
- **Priority:** P3.

### IMG-36 | Rank Ladder — "Overrid %" column clipped
- **Visible:** Override % header clipped in the MLM ladder table.
- **Cause:** default table padding pushes the last column past container width.
- **Files:** `app/views/associate/mlm_plan.php` — **FIXED** (`table-sm` on ladder table;
  verify on next render — if still clipped, shorten header to "Ovr %").
- **Priority:** P3.

### IMG-37 | Commission Plan — `âˆ'` mojibake ×3
- **Visible:** UTF-8 minus rendered as `âˆ'` in rate/differential labels.
- **Cause:** mojibake bytes already in source files (UTF-8 double-encoded).
- **Files:** `associate/mlm_plan.php` ×3, `admin/mlm/plan-editor.php` ×2,
  `admin/commission/plans/simulator.php` ×1 — **FIXED** (all 6 → ASCII `-`).
- **Priority:** P2.

> **Not pixel-verified here:** remaining screenshots from the original 58-screen batch —
> see `APS_E2E_AUDIT_AND_WORKFLOW_20261225.md` (text-inferred). New screenshots → append
> entries above using same format.

---

## 3. ROOT-CAUSE CLASSES (why these keep recurring)
- **A. API host unreachable:** `AppConstants.baseUrl` default `https://apsdreamhome.com`;
  `AGENTS.md` says prod unreachable from dev (ngrok active). → `Connection error`,
  empty loads, AI `Connection Issue`. **OWNER: deploy or `--dart-define=API_BASE_URL`.**
- **B. Raw error leakage:** server/Flutter used to echo `Exception:`/`Unknown error occurred`.
  Now mapped centrally (`api_service.dart`, PHP catches) — guard: `scripts/check_mobile_claims.ps1`.
- **C. AI persona/RAG wrong:** `AIAgentApiController.php:83` hardcoded
  `'Raghunath Nagri, Gorakhpur specialist.'`; `context_label` read (L160) but not driving
  answers; placeholder office number + stale corpus (`Company Quarters`, `750+ plots`).
  → AI denies pinned colony, asks for details it should know. **PENDING P0.**
- **D. Placeholder/seed/test data in DB:** garbled `welcome_message`, NULL `rera_number`,
  `@test.com` team, Patna/₹1K jobs, stale inquiries, QA phone. **OWNER cleanup.**
- **E. Layout/contrast:** vertical title, rate overflow, dropdown overlay, FAB collisions,
  clipped FAB, dark-on-dark CTA. Mostly source-fixed or PENDING (see ledger).
- **F. APK lag:** screenshot ≠ source. Always diff before fixing; rebuild to verify.
- **G. FAB overlay system:** one global AI FAB (`lib/app.dart`) + per-page FABs (support,
  add-listing) collide; hide-list incomplete (dialogs, landing routes, home route string).

---

## 4. FIX STATUS MATRIX
### FIXED IN SOURCE (verify by rebuild/reinstall; no further code needed)
| Item | File |
|---|---|
| Raw/Unknown error → friendly mapped | `lib/core/services/api_service.dart` |
| Register false-failure + raw leak | `app/Http/Controllers/Api/MobileAuthApiController.php` |
| Google login raw leak | same |
| LiveChat mojibake welcome + poll/history leak | `app/Http/Controllers/Front/LiveChatWidgetController.php` |
| RERA API null-safe + honest msg | `app/Http/Controllers/Api/MobileUserApiController.php::reraProjects()` |
| RERA UI null guard | `lib/.../tools/rera_lookup_page.dart` |
| AI chat markdown render + connection state + pinned context (Dart) + sanitized errors | `lib/.../ai/ai_chatbot_page.dart` |
| Live chat sanitize/session/polling/auto-ack | `lib/.../tools/live_chat_page.dart` |
| Home loan QA phone + raw toast | `lib/.../customer/home_loan_apply_page.dart` |
| Home fabricated 24/7 tile + live counters | `lib/.../customer/home_page.dart` |
| Colonies title/rate/₹ (partial) | `lib/.../customer/colonies_page.dart` |
| NACH banner only in nach page | `lib/.../nach_mandate_page.dart` |
| Claims guard | `scripts/check_mobile_claims.ps1` (PASS) |
| Audit + workflow + this context | `docs/*.md` |

### PENDING (code work)
1. ~~**AI server persona/context**~~ → **FIXED 2026-12-26** (see §4.1 — chain of 3 root causes).
2. **Post Property dropdown overlay** — `post_property_page.dart::_buildDropdown`: source analysis
   shows standard `DropdownButtonFormField(isExpanded)` + `popupCount` already hides FAB over
   `PopupRoute` menus → most likely **stale APK**. Rebuild first; if still broken, switch picker
   to bottom-sheet. (menuMaxHeight not yet added.)
3. ~~**FAB system**~~ → **FIXED pending rebuild** — hide list now also covers `/post-property`,
   `/my-listings`; dialogs covered by `FabRouteObserver` (PopupRoute) per app_router.dart:424.
4. ~~**My Listings clipped FAB**~~ → **FIXED pending rebuild** (`my_listings_page.dart` — bottom
   offset = `MediaQuery.padding.bottom + 8`).
5. ~~**Colonies `COMMERCIAL_CORNER` humanization**~~ → **ALREADY FIXED in source**
   (`colony_model.dart:201 prettyBlockLabel`) — screenshot was stale APK. Rebuild only.
6. ~~**Home Loan validation/reset**~~ → **FIXED pending rebuild** — monthly-income validator
   added (was missing; backend stores 0 → unactionable row). Form already cleared on success.
7. ~~**AI Suggestions empty screen**~~ → **FIXED** (`PropertyRecommendationService::getPopularInArea`
   now falls back to real "Popular right now" list for new users — see §4.1).
8. ~~**Support ticket detail (customer-scoped)**~~ → **ALREADY FIXED** (`getSupportTicketDetailRecord`
   scoped by `user_id`, returns thread/replies). `replySupportTicket` also scoped + closed-ticket guard.
9. ~~**Agent site-visits / agent APIs raw exception leak**~~ → **FIXED 2026-12-26**
   (`MobileAgentApiController`: 14 raw `$e->getMessage()` client leaks removed → generic msg + error_log).
9. **property_gallery_page.dart:358 contrast** recheck (`textPrimaryLight` on dark?).

#### 4.1 Fixes done 2026-12-26 (AI trust batch) — all gates PASS
| Root cause found | Fix | File |
|---|---|---|
| **AIGateway never injected `property_summary`/`customer_summary` into prompts** → pinned colony ignored, AI answered from memory (the IMG-03 "wrong colonies" P0) | new `contextSummaryBlock()` appended in `freeEnginesProcess` + `buildPrompt` | `app/Services/AI/AIGateway.php` |
| Stale fallback persona `"Raghunath Nagri, Gorakhpur specialist"` in gateway `buildPrompt` | replaced with full 5-colony persona + pinned-context + real phone | same |
| `SelfLearningProcess` (context-blind, canned) ran BEFORE Gemini with conf 0.65+ → bypassed pinned context | skipped when `context['property_summary']` present (gateway + controller fallback) | `AIGateway.php`, `AIAgentApiController.php` |
| `SelfLearningAI` canned replies: fake phone `+91-9876543210`, wrong claim `₹5,000/sq ft` (live rates ₹1250-1650), 4-colony lists | phone → `+91 92771 21112`, price → live-data phrasing, +Lakeview | `app/Services/AI/SelfLearningAI.php` |
| AI Suggestions **guaranteed empty for new users**: all 4 strategies `return []` (no bookings/preferences/budget) | `getPopularInArea` falls back to real booking-count/newest available plots, reason `Popular right now at APS` | `app/Services/PropertyRecommendationService.php` |
| Home Loan monthly income had no validator → 0-income rows | required `>0` validator (`l10n.enterValidAmount`) | `home_loan_apply_page.dart` |
| My Listings extended FAB clipped under gesture bar (IMG-09) | bottom offset padding | `my_listings_page.dart` |
| AI FAB overlapped Post Property form + My Listings FAB (IMG-09/14) | hide list += `/post-property`, `/my-listings` | `lib/app.dart` |
| Agent API raw `Server error: <exception>` leaks (14 sites) | generic client msg + `error_log` | `MobileAgentApiController.php` |

Verification 2026-12-26: `php -l` ×5 PASS · `flutter analyze --no-pub` (3 files) No issues ·
`check_mobile_claims.ps1` PASS.

#### 4.2 Workflow verification 2026-12-26 (route → controller → Flutter)
| Screen | Endpoint | Route | Controller | Status |
|---|---|---|---|---|
| Colonies | `GET /api/v2/mobile/colonies` | api.php:552 | `MobilePropertyApiController@getColonies` | ✅ wired (data flows in screenshots) |
| Colony detail/plots/stats | `.../colonies/{id}`, `/plots`, `/stats` | api.php:553-555 | same | ✅ |
| My Listings | `GET /api/v2/mobile/my-listings` | api.php:1697 | `@getMyListings` returns `{listings:[...]}` matches `myListingsProvider` parse | ✅ |
| Post Property submit | `POST /api/v2/mobile/properties/owner-listings` | api.php:1717 | `@createOwnerListing` (exists L6823) | ✅ |
| My Contacts | `GET/POST /api/v2/mobile/user/contacts` | api.php:1495-1497 | `@getUserContacts/@createUserContact` | ✅ |
| Messages | `/api/v2/mobile/messages/*` (conversations/send/unread) | api.php:1645-1649 | `MobileUserApiController` | ✅ (empty state = no threads, correct) |
| Home Loan apply | `POST /api/v2/mobile/home-loan/apply` | api.php:1722 | `@applyHomeLoan` (L5295; validates amount/tenure/phone, writes `loan_applications`) | ✅ (+income validator added client-side) |
| AI chat (page) | `POST /api/v2/mobile/ai-agent/chat` | api.php:931 | `AIAgentApiController@chat` | ✅ + **fixed** (§4.1) |
| AI chat (mini widget) | `POST /api/ai/chat` | api.php:83 | `AIChatbotController@chat` (server-owned persona, RBAC) | ✅ |
| AI Suggestions | `GET /api/v2/mobile/user/ai-suggestions` | api.php:332 | `@userAiSuggestions` → `PropertyRecommendationService` | ✅ + **fixed** fallback (§4.1) |
| RERA lookup | reraProjects | — | `MobileUserApiController` | ✅ (fixed earlier) |
| Live chat | `LiveChatWidgetController` poll/history | — | cleanWelcome + leak fixes | ✅ (fixed earlier) |

**Key insight (why screenshots ≠ fixes):** installed APK (Play 1.2.12) + it hits
**production `https://apsdreamhome.com`** (old server code) — so even after rebuild, AI persona
fixes only appear once backend is deployed. Flutter-side fixes need rebuild/reinstall only.

#### 4.3 Fix batch 2026-12-26 (Associate Portal UI/copy batch, IMG-20..37) — gates PASS
| Root cause found | Fix | File |
|---|---|---|
| Site-visit action UPDATEs matched only `agent_id` while list SELECT matched `agent_id OR assigned_to` → 0-row "not found or access denied" on assigned visits | 3 UPDATEs (complete/cancel/reschedule) now use `agent_id OR assigned_to OR owner_id` + tenant; params tripled to match | `Associate/SiteVisitController.php` |
| Same file echoed raw `$e->getMessage()` into session flashes | 3 generic bilingual-safe messages | same |
| Employee flash set pre-auth then bounced `/employee/login` → flash rendered on user's own portal (AI Coach banner) | logged-in non-employee → bilingual flash + `BASE_URL` redirect | `Employee/EmployeeSelfServiceController.php` |
| `direct_traffic` duplicated `direct` → two Direct chips | duplicate badge removed | `associate/dashboard.php` |
| Hardcoded "a Associate" | vowel-check a/an | same |
| `formatMessage` escaped but never rendered markdown → raw `**…**` | `**bold**` → `<strong>` regex | `components/smart_chatbot.php` |
| Plot-sync codes in title/H1/description (`Block CORNER_C`) | display-only prettify (H1, breadcrumb, page_title, description) | `properties/property_detail.php` |
| Hero claimed "verified properties" but count = active listings (no verified flag) | label → "properties available" | `pages/properties.php` |
| Placeholder said "Mathura" (wrong city) ×2 | → "Gorakhpur" | `associate/add_property.php`, `buyer/dashboard.php` |
| `âˆ'` mojibake ×6 (UTF-8 double-encoded minus) | → ASCII `-` ×6 | `mlm_plan.php` ×3, `admin/mlm/plan-editor.php` ×2, `admin/commission/plans/simulator.php` ×1 |
| Unranked leaderboard showed non-ASCII dash | "Unranked" muted span | `associate/leaderboard.php` |
| Auto Outreach Failed/Skipped red at 0 | red only when `> 0` | `pages/user/autopilot.php` |
| Duration stats wrapped (`fs-4`) | `fs-5 text-nowrap` ×2 | `associate/call_recordings/index.php` |
| Ladder table Override % clipped | `table-sm` | `associate/mlm_plan.php` |

Verification 2026-12-26: `php -l` ×14 PASS · `check_mobile_claims.ps1` PASS.
Still open from this batch: IMG-21 (pipeline scroll, P3), IMG-25 (DB seed phone, owner),
IMG-27 (Active/Inactive — re-scan to pin), IMG-28 generator location + DB titles,
IMG-29 (no map), IMG-33 (Cash Collection E2E), FAB overlaps (P3 accepted).

#### 4.4 Fix batch 2026-12-26 (P0 data-integrity batch: title chain + property_type ENUM)
| # | Root cause found | Fix | File(s) |
|---|---|---|---|
| 1 | **`user_properties` has NO `title` column** (live DESCRIBE) — every writer that captured a typed title was either dropping it or overloading `name`, so associate/mobile typed titles vanished and lists showed "Type in Location"-style synthesis or the poster's name as the property title | new global helper `property_title($row)` (priority: real `title` col → `metadata.title` → mobile owner `name` when `posted_by_type='owner'` → synthesized "Type in Location" → `'Untitled'`; agri subtype, invalid JSON, non-array all safe) | `config/bootstrap.php` |
| 2 | `Associate/PropertyController@storeAddProperty` wrote `name => $title` then overwrote it with owner name (title lost) | `$titleIn` captured/validated separately (≥5 chars), `name => $ownerName` only, typed title persisted to `metadata['title']` | `Associate/PropertyController.php` |
| 3 | `updateProperty` replaced the whole `metadata` blob (wiped `subtype`/`images` keys) + wrong validation messages + search didn't match metadata | `$titleUp` + metadata **merge** (keeps existing keys), messages fixed, search `LIKE` += `metadata` | same |
| 4 | Views rendered `name` as the title (poster name for owner rows) | all switched to `property_title($p)`; edit prefill uses `property_title()`, owner prefill stays `name` | `associate/{properties,pending,sold,compare}.php`, `associate/edit_property.php` |
| 5 | Admin verify/index showed poster name as property title | Property col → `property_title($p)`; Owner col → poster name via new `LEFT JOIN users u`; controller fetches `poster_name` | `admin/user-properties/{index,verify}.php`, `Admin/UserPropertyController.php` |
| 6 | API/mobile SELECTs used `up.name AS title` | SQL twin of the helper (`COALESCE(NULLIF(JSON_EXTRACT(metadata,'$.title'))…)` guarded by `metadata LIKE '{%'`) applied to all consumers; rentals `name` → `property_title($r)`; whatsapp text + `owner_name` resolved from users | `Api/MobileFeatureEndpointsController.php`, `Api/MobileUserApiController.php` (×3), `Api/MobilePropertyApiController.php` (×2), `Services/PropertyService.php`, `Services/Communication/PropertyMessageThreadService.php` (×2), `Front/PageController.php` |
| 7 | Wizard validated title ≥5 chars then **discarded** it | validated title now written to `metadata['title']` | `Front/PropertyListingWizardController.php` |
| 8 | **P0: `property_type` ENUM = `plot/house/flat/shop/farmhouse/land/apartment/villa`** with `STRICT_TRANS_TABLES` on, but `edit_property.php` offered `residential_plot`/`commercial_plot`/`other` → every edit that kept the type threw `ERROR 1265 Data truncated` (raw exception leak + edit never saved) — proven live: `UPDATE … property_type='residential_plot'` → `ERROR 1265` | edit form options rewritten to the 8 ENUM-valid values (bilingual labels), legacy/empty current value falls back to `plot` | `associate/edit_property.php` |
| 9 | Same ENUM at 3 writers with no clamp: `storeAddProperty`/`updateProperty` accepted any POST, `postRental` (mobile) wrote raw type | `PropertyController::clampPropertyType()` (maps `residential_plot`/`commercial_plot` → `plot`, junk → `plot`) applied to both writers; `postRental` clamps to the allow-list (`flat` default) | `Associate/PropertyController.php`, `Api/MobileFeatureEndpointsController.php` |
| 10 | `assoc_ap_type_*` labels existed in neither lang file → English-only fallback on both property forms | 8 keys added to `lang/en.php` + `lang/hi.php` (Plot/House/Flat/Shop/Farmhouse/Land/Apartment/Villa ↔ प्लॉट/मकान/फ्लैट/दुकान/फार्महाउस/ज़मीन/अपार्टमेंट/विला) | `lang/en.php`, `lang/hi.php` |

**Verified live (2026-12-26):** `php -l` ×5 PASS · `check_mobile_claims.ps1` PASS ·
`scripts/check_property_title.php` **10/10 PASS** · `scripts/check_property_type_clamp.php`
**13/13 PASS + DB-ENUM parity + old-values-rejected proof** · all rewritten SQL executed
against live DB (0 errors, 5 rows resolve correctly) · probe UPDATE with new value saved,
old value reproduced `ERROR 1265 Data truncated` (test row cleaned up).

**Gates promoted to permanent:** `scripts/check_property_title.php` (property_title() harness),
`scripts/check_property_type_clamp.php` (clamp + ENUM parity). Temp scratch files deleted.

### OWNER-BLOCKED (cannot fix in code)
1. Deploy prod or stable tunnel + `--dart-define=API_BASE_URL` (root of all connection errors).
2. DB: fill `colonies.rera_number`, clean garbled `welcome_message`, remove test/seed rows
   (rohan/8564978568, @test.com MLM, Patna/₹1K jobs, stale inquiries).
3. Play review/assetlinks; EMI backfill (per AGENTS.md).

---

## 5. EXECUTION PLAN (ordered)
```
Phase 1 — AI trust (P0): DONE 2026-12-26 (§4.1): AIGateway context injection + persona,
          SelfLearning skip-on-pin + fake-phone/price cleanup
Phase 2 — Form/UI blockers: DONE 2026-12-26 (partial): FAB hide-list + My Listings FAB +
          home-loan income validator + AI Suggestions fallback. Post Property dropdown =
          rebuild-verify first (source looks correct; likely stale APK).
Phase 3 — API reliability (P0/P1): site-visits JSON, support ticket detail
Phase 4 — Verify: flutter analyze --no-pub; check_mobile_claims.ps1; php -l; master tests
          (current: ALL PASS for touched files)
Phase 5 — Rebuild APK → re-screenshot compare vs ledger → mark FIXED verified
Phase 6 — Owner: deploy backend to apsdreamhome.com (AI fixes are SERVER-side — required
          before AI screenshots improve) + tunnel/API_BASE_URL + DB cleanup → live E2E run
Phase 7 — Associate Portal E2E + seeded test data (PENDING, see §7): seed tagged
          test associates/downlines/leads/visits/bookings/commissions → verify every
          associate-visible calculation → cleanup script removes test rows before real
          onboarding
```
After each phase: append results to §4 matrix + this ledger. **No git commit/push** unless owner asks.
**Full gap/fix/E2E/seed/cleanup plan → `docs/APS_MASTER_PLAN_20261226.md`** (new P0 wallet split-brain,
P1 leaderboard source, seed+E2E matrix, cleanup spec, owner forks Q1/Q2).

---

## 6. RULES FOR ANY MODEL WORKING FROM THIS FILE
1. Read this file + `APS_E2E_AUDIT_AND_WORKFLOW_20261225.md` before touching code.
2. Screenshot ≠ source (APK lag) — **grep source first**, then fix only real source bugs.
3. Never reintroduce: raw exception strings, placeholder phones (`8564978568`,
   `Yahan aapka office number likhein`, `98XXXXXXXX`), fabricated stats, mojibake, `null` rendering.
4. Run verification commands (§1) after every change; claims guard must PASS.
5. Keep fixes surgical; match existing style; bilingual (Hindi/English) copy where user-facing.
6. Owner-blocked items: do not fake-fix; document and stop at owner decision.
7. New screenshots → append to §2 ledger with ID, problem, cause, file, status, priority.
