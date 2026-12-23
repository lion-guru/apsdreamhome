# Session note — Role-Aware + Page-Aware APS AI Assistant (22 Dec 2026)

Worktree-only upgrade to the shared assistant (`POST /api/smart-ai/chat`), no commit/push, no schema/route changes, no DB writes beyond the endpoint's own `ai_conversations` log.

## Files changed
- `app/Services/AI/AssistantPageContext.php` (new, pure static): normalizes the untrusted `page_path` hint (query/fragment strip, single `rawurldecode`, slash collapse, `BASE_URL` subpath strip, `.`/`..` and charset rejection, 160-char cap) and maps it to canonical `path/family/label/help/tips` from role-gated static allowlists. Raw input never enters prompts, JSON, or logs.
- `app/Http/Controllers/SmartAIController.php`: reads/resolves `page_path`; surfaces validated `$_SESSION['admin_role']`; appends `CURRENT PAGE` and staff-only `WORK ASSIST MODE` blocks; deterministic local page guide; JSON `page_context` + `admin_role`; restricts `detectAndPerformAction()` to `customer`/`guest` (staff drafting can no longer insert `leads`/`site_visits`); narrow staff-intent RAG skip so Work Assist drafting reaches the LLM chain.
- `app/views/components/smart_chatbot.php`: sends `page_path` (pathname minus `BASE_PATH`).
- `app/views/_shared/ai_coach.php`: sends `page_path` (server strips `BASE_PATH`).
- `app/views/layouts/chat_widget.php`: public unified widget also sends `page_path` via a collision-free inline IIFE (JSON body).
- `testing/unit/test_assistant_page_context.php` (new) + `testing/master_test_runner.php`: 71 unit assertions wired into the master gate (normalization, role gate, generic fallbacks, canonical-only output, Work Assist intent classification incl. false-positive guards, `SmartAIController::allowsAutoAction()` write-safety gate).
- `app/Services/AI/AssistantPageContext::workAssistIntent()` (pure static, zero DB): categorized Work Assist intent classifier (`writing`/`content`/`research`/`decision`) replacing duplicated regexes in `SmartAIController`.
- `app/views/components/smart_chatbot.php`: server-rendered canonical screen chip (`.chatbot-page-chip`) plus up to 2 page-aware quick prompts from static `tips` (`.chatbot-page-prompts`), `htmlspecialchars` + `json_encode` escaped, raw `REQUEST_URI` never echoed; existing RBAC quick buttons unchanged.
- `app/views/_shared/ai_coach.php`: canonical screen badge next to the AI Coach heading.
- Work Assist intent bypass computed once ahead of `ConversationEngine`, `SelfLearningAI`, associate pipeline responder and RAG, so generative staff tasks always reach the LLM with `WORK ASSIST MODE`; factual/RAG queries and customer/guest behavior unchanged. Intent classifier requires a drafting verb/context (bare `WhatsApp number`/`Email ID` lookups stay factual).
- Widget page-context role gate mirrors `SmartAIController::getUserContext()` (fail-closed on partial/stale admin sessions); `CURRENT PAGE` URL wording made role-neutral; Work Assist guard forbids repeating unverified productivity/bonus figures in drafted copy.
- Known pre-existing scope boundary (not changed): `ConversationEngine` confirmed multi-turn `add_lead`/`book_site_visit` flows permit staff writes by design — separate from the automatic `detectAndPerformAction` capture gate; disabling it needs an owner CRM workflow decision.
- `WORK ASSIST MODE` writing rule adds at most 2 clarifying questions or `[placeholders]` when colony/tone/length is missing (no guessed figures).

## Policy / behavior notes
- Portal prefixes are strictly role-gated; mismatches return `null`. Known public families are readable by any role; generic `public_general` only for guest/customer.
- Behavior change: all staff roles skip auto lead/site-visit capture. `customer`/`guest` behavior unchanged.
- Pre-existing architecture observed, not changed: `RAGService::answer()` runs before `buildContextPrompt()`, so exact-fact RAG answers do not include the prompt-side work-assist instructions; staff drafting intents now bypass RAG so the LLM receives them.
- Offline safety net: `getSmartLocalResponse()` returns a 156-char copy-ready SMS template for staff drafting intents when no AI engine answers (no fabricated claims, guest never gets it).

## Gates (final)
`php -l` 7/7 clean; JS `node --check` 3/3 clean; PHPStan `[OK] No errors`; `AGENTS.md integrity OK`; master suite `22/22 PASS` (`87.92s`, including 71/71 new unit assertions; parallel actor added one extra unit suite); `TOTAL MISMATCHES: 0` (1203 tables / 16384 columns incl. parallel actor's schema work). Final live probes: `/admin/leads?marker=RAW` 200/507,234 B with `chatbot-page-chip`, `chatbot-page-prompts`, canonical tip and no raw query echo; `/associate/ai-coach?marker=RAW` 200/91,863 B with canonical badge + page prompts + no raw echo; `What is the WhatsApp number for legal desk?` → `model=rag` 766 B (no drafting hijack); `Draft a site visit confirmation SMS` → `model=free_ai:groq` 1,756 B (not hijacked by ConversationEngine), copy-ready ≤160-char placeholder SMS, `action_performed=False`, `page_context=site_visits/Site Visits`; factual colony query `model=rag` unchanged. DB counts `leads 17→17`, `site_visits 37→37`, `plot_bookings 29→29`, `wallet_transactions 6→6`, `ai_conversations 670→672` (+2 = 2 final POST probes; earlier probe rounds accounted separately).
