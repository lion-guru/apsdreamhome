# Mobile Screen Audit Plan — 2026-12-25 (screenshots)

Source: owner phone screenshots (build 1.2.14+17, user "rohan"). Har item: symptom → asal cause → file → fix → verify. Status words: FIX (code), VERIFY (build18 me check), OWNER (decision).

## P0 — Text invisible / flow toot-ta hai
1. **Inquiry form typed text invisible** (property detail): fields me likha text safed/light dikhta hai ("Babu", phone, message). `mobile/.../customer/property_detail_page.dart` ya `property/property_detail_page.dart` inquiry TextField `style.color` dark karo (theme/field default white hai). Verify: text likhkar screenshot.
2. **Submit button text invisible** — Registry Appointment ("Request Registry Appointment") aur PM Surya Ghar ("Calculate Savings"): navy button par dark text. `registry_appointments_page.dart` + solar page ElevatedButton `foregroundColor: Colors.white` lagao (disabled state me bhi readable). Verify: dono buttons par text dikhe.
3. **Registration generic error**: "Exception: Registration failed: Unknown error occurred" jab email/phone duplicate ho. Mobile register catch me backend `message` surface karo; backend `POST /api/v2/mobile/auth/register` duplicate par clear 422 message. Verify: existing email se register → "already registered" dikhe.
4. **Solar apply generic error**: "Could not submit: Unknown error occurred". Solar apply endpoint trace karke asal error surfaced karo (same ApiClient pattern). Verify: apply → success ya asal validation message.

## P1 — AI Assistant / chat
5. **Markdown `**` literal**: dono chat surfaces (full page + mini widget) me asterisks dikhte hain. Bubble renderer me `**bold**` ko bold TextSpan me parse karo (naya dependency nahi — chhota helper). Files: AI chat page + `ai_chatbot_widget.dart`. Verify: "**APS Dream Home**" bold dikhe, asterisks nahi.
6. **Colony context pin ignore**: "Asking about: Suryoday Colony" pin hai phir bhi AI naam maangta hai aur "main Raghunath Nagri specialist hoon" kehkar dusri colonies par refuse/hallucinate karta hai. Mobile payload me colony id/context bhejo; backend prompt me us colony ka live data (rate/available/RERA-honest line) inject karo; specialist-refusal hatao. Files: mobile AI page, `Api\GeminiApiController`/`SmartAIController` chat path. Verify: pin wali colony par rate/availability sahi jawab.
7. **"Connection Issue" + "Ready" contradiction**: health badge galat endpoint check karta hai jabki chat chal raha hai. Health-check path align karo. Verify: badge sirf asal down par dikhe.
8. **Duplicate chat**: AI page par hi sparkle FAB se mini-chat khul jata hai. Global FAB ko `/ai-chat`, support/live-chat routes par hide karo. File: root shell/FAB host.
9. **Support bot mojibake**: welcome message prefix garbled ("┬i ┼Æ |ª |»"). Greeting string ka source/encoding fix karo (emoji prefix plain text). Sender: support chat page/backend greeting.

## P1 — Global purple sparkle FAB overlap
10. Har screen par content/buttons ke upar (dropdown menu, WhatsApp text, ₹ amounts, Sign In link, Call Now button). Minimum: route-based hide (AI/support pages) + Home par apne support FAB ke saath double-FAB fix._cm File: FAB host + home_page.

## P2 — Colonies / plots data presentation
11. **Vertical colony name** (Raghunath card): build17 me Row layout bug; current source me Wrap/Expanded fix dikhta hai — **build18 (1.2.14+18) me device par re-verify**, agar abhi bhi hai to card layout fix. File: `colonies_page.dart:285`.
12. **Raw block labels**: `COMMERCIAL_CORNER`, `CORNER_C`, plot titles `RN-CORNER_C-010` customer ko dikhte hain. Display formatter: `_`→space, Title Case (data change nahi, sirf UI). Files: colonies_page, colony_detail_page, property list/grid cards.
13. **Counts mismatch**: About text "120 plots" (DB description, owner content) vs list "Sold 0/162", detail "159 Available + 0 Hold + 0 Booked + 0 Sold" (=159, total 162 se 3 gayab — dusre statuses). Availability cards ko baaki statuses bhi count karne do ya total dikhao. DB description owner-edit kare to numbers align honge (OWNER).
14. **ACTIVE pill contrast**: photo par halka pill low-contrast. Darker bg/alpha badhao.

## P2 — Post Property / forms
15. **Furnishing for Plot**: build17 screenshot me Plot par bhi dikhta tha; current source `_showFurnishing` exclude karta hai — build18 verify. Dropdown menu width/anchor bhi check.
16. **Terms checkbox pre-checked** (registration): default unchecked karo (consent best practice). File: register page.

## P2 — Theme/layout polish (OWNER design call)
17. Dark pages: My Listings + AI Suggestions dark navy hain jabki baaki customer app light cream — ek theme par lao ya dark ko intentional rakho.
18. Home double FAB (sparkle + headset) — ek hi rakho.
19. Onboarding referral banner CTA ko overlap karta hai — layout padding.
20. Property detail "Share -" → 0; title casing "residential Plot..." → "Residential Plot..." (backend title generation / display capitalize).
21. AI Suggestions empty state me CTA nahi (Browse Properties button add karo).
22. Home Loan form: submit ke baad keyboard unfocus; Hinglish labels ko l10n se align karo.
23. My Listings extended FAB overlap (global FAB hide se partial fix).

## Verification har fix ke baad
- `dart format --output=none` parse clean; `flutter analyze` app dir se target files
- Device build18 par affected screen screenshot
- Digest gates: `php scripts/local_offload.php --phpstan --master` 7/7
- Commit pathspec se, HEAD verify

## Addendum 2026-12-25 (batch 2 screenshots)
24. **Real Estate AI hallucination**: "company ki colony kaun si hai" par Railway/NTPC/IFFCO/UPSCL colonies invent karta hai (company ki hain hi nahi); site-visit answer me placeholder `[Yahan aapka office number likhein, e.g. 98XXX]` user ko leak hota hai. Backend: colony-list intent par DB colonies inject karo, placeholder kabhi user tak na jaye (real office number config/DB se ya line hatao). Files: AI chat backend (SmartAI/Gemini), prompt templates.
25. **Site Visit colonies load fail**: pehli load par "Colonies load nahi hui... Retry" (Hinglish), retry par sahi. Transient ngrok/network; improvement: last-good colonies cache fallback + English/Hindi l10n string. Pickup switch default ON — default OFF rakho jab tak user na chune (check).
26. **Home property cards**: location blank (pin ke neeche kuch nahi), titles "residential Plot RN-..." chhote/cut. Data source me colony/location bhari aana chahiye. Stats row "Happy Families 25" — source verify (DB-derived hai ya invented count) honesty check.
27. **BC21DCDF68C? — duplicate mini-chat**: AI page par sparkle dabane se mini widget khulta hai (same feature do surfaces). Item 8 me cover.
28. **Registration**: referral APS0001 = company admin sponsor; duplicate/failed attempt par asal backend message dikhao (item 3). Terms checkbox default-checked (item 16).
29. **Solar/Registry disabled-button text**: button disabled state me text unreadable (item 2) — `disabledForegroundColor`/`disabledBackgroundColor` explicitly set karo.
30. **Inquiry form**: typed text invisible (item 1) — field text color fix; WhatsApp float button "Share on WhatsApp" text ko overlap karta hai (FAB placement/padding).
