# APS Dream Home — End-to-End Audit, Bug Catalogue & Systematic Workflow
**Date:** 2026-12-25 · **Scope:** Mobile app (Flutter `mobile/apsdreamhome_app_v2`) + PHP API/ERP (`app/`, `routes/`) + 58 screenshots shared in chat

> **Note on evidence:** This session's model cannot decode raw image pixels; the full screen text of every screenshot in the chat was read from the conversation transcript and cross-verified against the actual Flutter/Dart and PHP source in `C:\xampp\htdocs\apsdreamhome`. Most screenshots reflect the installed APK build (1.2.11+14 / Play Closed Testing 1.2.12), which lags the current source tree in places — every finding below is tied to a real file/line in the codebase so fixes land in source and reach the next build.

---

## 1. Executive Summary — What Is Actually Broken

The app has **three systemic failure classes**, not isolated typos:

| Class | Symptom across screens | Root cause |
|---|---|---|
| **A. Generic error leakage** | `Exception: Registration failed: Unknown error occurred`, `Could not submit: Unknown error occurred`, `Connection error. Please try again.`, `Colonies load nahi hui`, ticket detail infinite spinner | `ApiService.request()` wraps every non-Dio error in `UnknownFailure(e.toString())`; backend controllers throw raw `\Exception`/PDO messages; `catch (_) {}` hides cause; no structured `error_code` + human message contract |
| **B. UI contrast / overlap / overflow** | Invisible dark-on-dark buttons (`Calculate Savings`, `Request Registry Appointment`), FAB covering cards/buttons/modals, `Raghunath Nagri` rendered vertically letter-by-letter, rate string overflowing, low-contrast cyan-on-orange cost breakdown, duplicate AI FAB + support FAB | `AppTheme.textPrimaryLight = #212121` used as button foreground on `AppTheme.primaryColor = #0B194C`; global floating overlays without safe-area/modal-aware z-index; unconstrained `Row` children; hardcoded color tokens |
| **C. Unverified / placeholder data reaching production** | RERA page showing 4× `null / null`, `Railway Colony / NTPC / Iffco / UPSCL` as "company colonies", literal `[Yahan aapka office number likhein, e.g., 98XXXXXXXX]`, `τ|Æ|ª|»` garbled bot greeting, `Babu / 854632568 / ghsvsjbbs hshjah` stale inquiry placeholders, Patna providers + `₹1K-1K/mo` job, `mlm.l1a@test.com` team, `₹18 K / ₹13 K` sale flats, hardcoded `8564978568`, Home stats `24 Plots Booked` vs `0 Sold` everywhere | Demo/seed rows not gated by environment; RAG corpus built from generic web text ("Company Quarters") instead of APS's own DB; DB field-name mismatch in RERA API; dev QA phone in UI copy; no data-claims gate in CI |

**Built-but-mis-wired features:** AI Assistant (3 different UIs with conflicting personas), NACH/e-Mandate (global "No eligible booking found" banner leaking onto unrelated pages), E-Sign, Document Vault, Virtual Tour, Support Tickets, Live Chat, Rank Progress.

### ⚠️ Root infrastructure blocker (explains most "Connection error" screens)
`AppConstants.baseUrl` defaults to `https://apsdreamhome.com` (release builds force HTTPS to this host). Per `AGENTS.md`: **"Production deploy — apsdreamhome.com unreachable from dev machine; owner must deploy via docs/DEPLOYMENT.md Appendix F"**, and **"ngrok tunnel active"**. So the installed APK points at a host whose API is not reachable/deployed, which produces `Connection error. Please try again.`, `Colonies load nahi hui`, AI `Connection Issue`, and empty/stale data across screens. **No amount of UI fixing resolves this until the API host is live or the build points at a reachable tunnel.** Owner decision required: deploy production or point builds at a stable HTTPS tunnel (`--dart-define=API_BASE_URL=...`).

---

## 2. Screen-by-Screen Issue Catalogue (58 screens)

### 2.1 Discovery — Colonies, Plots, Properties
| # | Screen | Problems | Severity | Likely file |
|---|---|---|---|---|
| 1 | Colony Detail — Raghunath Nagri | `159 Available` vs `120 plots` in description vs `0/162` in list; starting `₹12.50 L` vs `₹1500/sqft` (1000 sqft = ₹15L); AI FAB covers `Sold` tile; owner-stated land-manager rate text confusing | P1 | `colony_detail_page.dart`, `colony_service.dart`, DB `colonies`/`plots` |
| 2 | Colonies — Budh Bihar | No photo (generic placeholder); `RERA & 143 VERIFICATION ON REQUEST` badge; `A ₹1800 · B ₹1800 · C ₹1800 · E ₹1800` rate line; FAB overlap | P2 | `colonies_page.dart`, `AppWidgets` |
| 4/25 | Colonies — Raghunath Nagri | **Title wraps one letter per line** (`R a g h u n a t h N a g r i`); block rate string overflows & collides with title; `View Details` clipped by bottom nav; `0/162` vs `159 Available` | **P0** | `colonies_page.dart:280-350` (constrained `Row` + long un-wrapped `Text`) |
| 26 | Properties list (20 properties) | Sale flats priced `₹18 K` / `₹13 K` (likely ₹18 L / ₹13 L or rent mislabeled); lowercase `residential Plot RN-CORNER_C-...`; all thumbnails placeholder | P1 | `property_list_page.dart`, `property_card.dart`, seed data |
| 38/39 | Virtual Tour | Wrong plot counts vs colonies list (Suryoday 309, Raghunath 162, Braj Radha 173, Budh Bihar 13, Lakeview 8 = 655) vs AI claim `750+ plots` | P2 | `virtual_tour_page.dart` |

### 2.2 Post Property / My Listings / Contacts
| # | Screen | Problems | Severity | Likely file |
|---|---|---|---|---|
| 3/5/6 | Post Property (Plot / Farmhouse) | Furnishing dropdown floats over `Area` & `Add Photos` and under/behind purple FAB; `Furnishing` shown for `Plot` (irrelevant); `Bedrooms` appears only for Farmhouse; no inline field validation | P1 | `post_property_page.dart` |
| 7 | My Listings | `0 total` empty state + duplicate orange `+ Post Your First Property` button AND bottom FAB whose `Post Property` label is dark-on-dark / obscured | P1 | `my_listings_page.dart` |
| 8 | My Contacts | Add Contact modal behind purple AI FAB (FAB drawn above modal backdrop — z-index bug) | P1 | `user_contacts_page.dart`, global overlay |
| 58 | Property Inquiry | Stale grey placeholder values `Babu`, `854632568`, `ghsvsjbbs hshjah` instead of `Your Name * / Phone Number * / Message`; green WhatsApp FAB overlaps bottom button | **P0** | `property_detail_page.dart`, `inquiry_threads_page.dart` |

### 2.3 AI / Chat / Support (highest business risk)
| # | Screen | Problems | Severity | Likely file |
|---|---|---|---|---|
| 12 | APS AI Assistant — Suryodaya | `Ready` badge + `Connection Issue` badge simultaneously; `Connection error. Please try again.`; ignores pinned `Asking about: Suryodaya Colony` and answers about Raghunath Nagri; literal `**bold**` markdown | **P0** | `ai_chatbot_page.dart:118-182,340-379`, `AIAgentApiController` |
| 13 | APS AI Assistant — Suryodaya follow-up | Bot says "my expertise is Raghunath Nagri only", deflects about own Suryoday Colony; raw markdown | **P0** | AI system prompt / RAG corpus |
| 14/15 | APS AI Assistant — Braj Radha Nagri | Generic greeting doesn't answer quick chips; later **claims Braj Radha Nagri has no clear records** while app lists 173 plots; guesses "Naam ka ghotka / Naya project"; raw markdown | **P0** | AI system prompt / RAG corpus |
| 16 | Floating `APS AI Assistant` popup | Second AI UI (blue-green gradient) over full AI Assistant page; blank white body in one capture; raw markdown | **P0** | `ai_chatbot_widget.dart`, `app.dart` overlay |
| 29/30/31 | APS Real Estate AI ("Live RAG Intelligence") | Answers "company ki colony kaun kaun si hai" with **Railway Colony / NTPC / Iffco / UPSCL** (government quarters, not APS); literal placeholder `[Yahan aapka office number likhein, e.g., 98XXXXXXXX]`; raw `###` / `**`; "7 townships, 750+ plots" contradicts 5 active colonies | **P0** | RAG corpus + `rag_chat_page.dart` / `advanced_ai_chat_page.dart` |
| 18/19 | APS Support Team / Live Chat | Welcome prefix garbled `τ|Æ|ª|»`; `hello` / `kya help kar sakte ho` get **no reply**; messages disappear on reopen; purple + green FAB overlap each other | **P0** | `live_chat_page.dart`, `chat_service.dart`, `communication_service.dart` |
| 10/11/52 | Messages / AI Suggestions | Permanent empty states (no conversations, no personalized suggestions) because upstream capture/AI never fires | P1 | `inquiry_threads_page.dart`, `user_ai_suggestions_page.dart` |

### 2.4 Forms, Calculators & Transactions
| # | Screen | Problems | Severity | Likely file |
|---|---|---|---|---|
| 23 | Registration | Red toast `Exception: Registration failed: Unknown error occurred` **yet account is created** (next screen `Welcome, rohan!`) — response/parse mismatch or post-insert exception | **P0** | `MobileAuthApiController::register()`, `register_page.dart`, `auth_service.dart` |
| 22 | Welcome rohan | Referral toast `APS0001` — works | OK | `welcome_screen_page.dart` |
| 9 | Home Loan Apply | Dev/QA phone `8564978568 — team isi par call karegi` (official is `9277121112`); Hinglish copy; success toast while keyboard still open | **P0** | `home_loan_apply_page.dart`, `app_localizations.dart` |
| 20 | Registry Appointment | **`Request Registry Appointment` text dark navy on dark navy = invisible**; empty appointments | **P0** | `registry_appointments_page.dart:254-280` |
| 27 | PM Surya Ghar Solar | **`Calculate Savings` dark-on-dark invisible**; `Could not submit: Unknown error occurred`; FAB covers project cost | **P0** | `solar_subsidy_page.dart:363-381`, `MobileTownshipOpsApiController::applySolarRequest()` |
| 28 | Book Free Site Visit | Intermittent `Colonies load nahi hui. Internet check karke retry karein.` with Retry (else 5 colonies load fine); pickup dropdown shown even when toggle off; FAB overlaps dropdown | P1 | `book_site_visit_page.dart:56-101` |
| 32 | RERA Lookup | **4 registered-project cards all show `null` / `null`** with `Registered` / `Under Construction` badges | **P0** | `rera_lookup_page.dart:426-508`, `MobileUserApiController::reraProjects()` (DB `rera_number` NULL per AGENTS.md) |
| 33 | EMI Calculator | Green toast `Loan application submitted! We will contact you soon.` leaks from another screen; bank rows overlap FAB | P1 | `emi_calculator_page.dart`, global snackbar |
| 30 | Construction Cost Estimator | Cyan/orange values low contrast on orange card; FAB covers `Per SqFt`; 500 × ₹2160 = ₹10.80 L math OK | P1 | `construction_cost_page.dart` |
| 31 | Home Loan Eligibility | FAB overlaps `3 years` slider label | P2 | `home_loan_eligibility_page.dart` |
| 34 | Quick Send | Honest disclosure (opens SMS/WhatsApp with prefilled text) — works by design | OK | `quick_send_page.dart` |
| 36 | Support Tickets | Ticket `booking nhi ho raha hai` detail **spins forever**; status flips `In Progress` ↔ `Open`; counts `1/0/1` → `1/1/0` | P1 | `support_tickets_page.dart`, `MobileUserApiController` |
| 37 | Google Play | `Can't install APS Dream Home (Early Access)` — owner gate: Release 15 (1.2.12) review pending | Owner | Play Console |

### 2.5 Associate / Profile / Content
| # | Screen | Problems | Severity | Likely file |
|---|---|---|---|---|
| 48 | Rank Progress | Current rank `Sr. Associate` (₹35 L+ ladder) but target `₹10.0 L` and `₹10.0 L more GBV to next rank` — rank/target math inconsistent; `Grow` clipped by FAB | P1 | `agent_rank_progress_page.dart`, `mlm_service.dart` |
| 49 | My Team | **Test rows in production UI**: `MLM Agent L1A (mlm.l1a@test.com)`, `L1B`, `Test Emp 1771178704 (test_...@example.com)` | **P0** | `my_team_page.dart`, DB seed cleanup |
| 57 | Services / Jobs | All categories `0 providers`; **Patna** featured provider + `Experienced Mason Needed • Patna, Bihar ₹1K-1K/mo` in Gorakhpur app | **P0** | `services_directory_page.dart`, DB seed data |
| 40-44/53/54 | Blog / Help / About / Agreements / NACH / Document Vault | **Global dark banner** `No eligible booking found. NACH can be set up once you have a booking with us — call us to start. CALL` leaks onto unrelated pages | **P0** | shared shell / `nach_mandate_page.dart` banner placement |
| 21 | Notifications | Empty (expected until booking flow works) | P2 | `notifications_center_page.dart` |
| 45-47/50/51/55/56 | Site Visits / Follow-ups / My Bookings / Messages / Testimonials / Job Apply | Empty states render cleanly (no crash), but unusable until upstream lead→booking→visit pipeline produces real records | P2 | various |
| 35 | Home | Stats `5 Active Colonies / 24 Plots Booked / 25 Happy Families / 24 Site Visits` contradict `0 Sold` and `No bookings found` everywhere | **P0** | `home_page.dart` hardcoded stats / stale cache |
| 17 | Home (journey) | `Step 3 of 3 Registry Day` card visible; purple + green FAB overlap each other & green help card | P1 | `home_page.dart`, global FAB orchestration |

---

## 3. What Is Working vs. Not Working (End-to-End Reality Check)

| Stage | System status | Evidence |
|---|---|---|
| Onboarding / Registration | **Broken UX, working DB** | Account is created (`Welcome, rohan!`) but UI shows `Unknown error occurred` |
| Referral / Sponsor lookup | **Working** | `APS0001 → Sponsor: APS Dream Home`, `Joined via referral` |
| Colony / Plot browsing | **Partially working** | Real DB data loads (159/173/13 available), but layout overflow, count mismatches, no verified RERA |
| Inquiry / Lead capture | **Broken** | Stale placeholder text; no message threads; support bot doesn't reply |
| AI Advisor / RAG | **Broken (critical)** | Wrong corpus (government colonies), placeholder phone, ignores context, raw markdown, connection errors |
| Free Site Visit booking | **Flaky** | Colonies sometimes fail to load; submit path not proven end-to-end |
| Booking / Payment / EMI | **Not exercised / inconsistent** | Home claims 24 booked, all booking screens show 0; EMI toast leaks |
| NACH / e-Mandate | **Broken UX** | Global "no eligible booking" banner on unrelated pages; no mandates |
| Agreement / E-Sign | **Empty but clean** | 0 docs (no booking → no agreement, correct cascade) |
| Registry Appointment | **Broken UX** | Invisible submit button |
| Associate / MLM | **Broken data** | Test team rows; rank/target mismatch |
| Post Property | **Partially working** | Dropdown/overlay + FAB defects; admin moderation exists |
| Support Tickets / Live Chat | **Broken** | Infinite spinner; no bot reply; garbled welcome |
| Play distribution | **Owner-blocked** | Early Access install fails pending Google review |

---

## 4. Ideal Systematic End-to-End Workflow (Target Architecture)

### 4.1 Single Source of Truth & State Machine
Every commercial object moves through **explicit, persisted states** with one owner and one audit trail (`entity_state_logs`):

```
LEAD (new → contacted → qualified → site_visit_scheduled → visited → negotiation)
   └─ converted_to_booking → BOOKING (reserved → token_paid → verified → allotment_letter → agreement_signed → registry_scheduled → registered → possession)
        ├─ PAYMENT (demand_letter → due → paid → receipt) + EMI schedule + NACH mandate (pending → active)
        ├─ LEGAL (agreement draft → e_signed → registry_appointment → sale_deed → mutation_143)
        └─ COMMISSION (eligible → approved → payout_batch → paid) [Associate/Agent]
```

**Invariants (must hold in DB & UI):**
1. `plots.status` ∈ {available, hold, booked, sold}; `colonies.total_plots = COUNT(plots)`, `available_plots = COUNT(available)`, `sold_plots = COUNT(sold)`. **No hardcoded 120 / 159 / 162 / 24 / 750+ anywhere.**
2. A booking can be created **only** for a `plots.status = available` row, inside a DB transaction that flips status to `hold` with expiry.
3. NACH / EMI / Agreement / Registry screens are gated by an **actual** booking in `active|verified` state — never show a global warning banner on unrelated pages.
4. Every API mutation returns `{success, data, error_code, message}`; `error_code` maps to a localized, actionable message. **No raw `Exception:` or `Unknown error occurred` ever reaches the UI.**
5. All AI answers come from **APS's own live DB + curated knowledge docs** (colonies, plots, rates, RERA, EMI, support phone from `AppConstants.supportPhone`), with the pinned `context` taking precedence; markdown stripped or rendered properly; no prompt placeholders.
6. Demo/QA rows are environment-gated (`is_test_data` / separate seed DB) and never visible to production users.

### 4.2 Role-Based Journeys
| Role | Journey |
|---|---|
| **Guest / Customer** | Home → Colonies → Colony Detail → Plot Grid → Inquiry / Free Site Visit → Booking → Payments/EMI/NACH → Agreement/E-Sign → Registry → Possession → Support |
| **Associate / MLM** | Register with sponsor code → Dashboard → Leads → Follow-ups → Site Visits → Book Plot for client → Rank Progress → Commission → Payout → Document Vault |
| **Agent / Employee** | Lead assignment → CRM → Site visit dispatch → Collections → Documents |
| **Admin** | Approve user properties, bookings, commissions, registry, RERA/legal docs, AI/RAG corpus, content claims |

### 4.3 Technical Guardrails to Add
- **Contract test**: every `/api/v2/mobile/*` endpoint returns JSON with `success` + `message` on both success and failure; no HTML/PHP warnings.
- **Data-claims linter** in CI: bans `Unknown error occurred`, `τ|Æ`, `Yahan aapka`, `98XXXXXXXX`, `@test.com`, `mlm.l1a`, `Babu`, `ghsvsjbbs`, `null` literals in UI strings.
- **Contrast lint**: `onPrimary` token = `Colors.white`; forbid `textPrimaryLight` on `primaryColor` backgrounds.
- **FAB policy**: at most one primary FAB per route, hidden when a modal/keyboard is open, with `bottom: kBottomNavigationBarHeight + 16` safe padding.
- **RAG ingestion**: source = `colonies`, `plots`, `projects`, `rera_records`, approved docs; reject chunks containing placeholder phone or generic "Company Quarters" text.

---

## 5. Prioritized Fix Roadmap

### P0 — Fix now (source edits in this sprint)
1. Invisible dark-on-dark buttons (`registry_appointments_page.dart`, `solar_subsidy_page.dart`) + global token audit.
2. `ApiService` friendly error mapping + backend `register()` / `applySolarRequest()` structured errors (eliminate `Unknown error occurred`).
3. RERA Lookup null rendering + real `rera_number` / `project_name` mapping (honest "Not yet published" state where NULL).
4. Colonies card vertical title + rate overflow + bottom-nav clipping.
5. NACH global banner restricted to eligible-booking context only.
6. AI: context-aware answers, markdown rendering, real support phone, remove placeholder & wrong "Company Quarters" corpus; unify duplicate AI widget.
7. Clean test/placeholder data from UI (inquiry placeholders, Patna providers/jobs, @test.com team, `8564978568`, `₹18 K` flats, Home fabricated stats).
8. Support chat: fix garbled welcome, add auto-reply / persistence.

### P1 — Next sprint
9. Site visit colony-load retry + cached fallback + conditional pickup field.
10. Post Property dropdown overlay + conditional Furnishing.
11. Support ticket detail spinner + status consistency.
12. Rank Progress target math + FAB safe-area policy across all pages.
13. EMI/Construction low-contrast text & leaked snackbars.

### P2 / Owner-gated
14. Real RERA numbers & legal NOCs (`colonies.rera_number` all NULL — owner/legal desk).
15. EMI backfill (20 historical bookings, owner per-row sign-off).
16. Play Console Release 15 approval + assetlinks SHA-256 + production deploy.
17. RAG re-embed (3/952 chunks degraded — owner quota decision).

---

## 6. Verification Commands
```powershell
# Flutter static analysis
cd C:\xampp\htdocs\apsdreamhome\mobile\apsdreamhome_app_v2
flutter analyze

# PHP syntax on touched controllers
php -l app\Http\Controllers\Api\MobileAuthApiController.php

# Placeholder / raw-error leak guard
powershell -NoProfile -File scripts\check_mobile_claims.ps1

# Master test suite
node testing/visual_tests/MASTER_TEST_RUNNER.js
node testing/visual_tests/E2E_MASTER_TEST.mjs
```
