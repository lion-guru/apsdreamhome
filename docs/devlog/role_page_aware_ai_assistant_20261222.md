# Session note — Role-Aware + Page-Aware APS AI Assistant (22 Dec 2026)

Worktree-only upgrade to the shared assistant (`POST /api/smart-ai/chat`), no commit/push, no schema/route changes, no DB writes beyond the endpoint's own `ai_conversations` log.

## Files changed
- `app/Services/AI/AssistantPageContext.php` (new, pure static): normalizes the untrusted `page_path` hint (query/fragment strip, single `rawurldecode`, slash collapse, `BASE_URL` subpath strip, `.`/`..` and charset rejection, 160-char cap) and maps it to canonical `path/family/label/help/tips` from role-gated static allowlists. Raw input never enters prompts, JSON, or logs.
- `app/Http/Controllers/SmartAIController.php`: reads/resolves `page_path`; surfaces validated `$_SESSION['admin_role']`; appends `CURRENT PAGE` and staff-only `WORK ASSIST MODE` blocks; deterministic local page guide; JSON `page_context` + `admin_role`; restricts `detectAndPerformAction()` to `customer`/`guest` (staff drafting can no longer insert `leads`/`site_visits`); narrow staff-intent RAG skip so Work Assist drafting reaches the LLM chain.
- `app/views/components/smart_chatbot.php`: sends `page_path` (pathname minus `BASE_PATH`).
- `app/views/_shared/ai_coach.php`: sends `page_path` (server strips `BASE_PATH`).
- `app/views/layouts/chat_widget.php`: public unified widget also sends `page_path` via a collision-free inline IIFE (JSON body).
- `testing/unit/test_assistant_page_context.php` (new) + `testing/master_test_runner.php`: 68 unit assertions wired into the master gate (normalization, role gate, generic fallbacks, canonical-only output, Work Assist intent classification, `SmartAIController::allowsAutoAction()` write-safety gate).
- `app/Services/AI/AssistantPageContext::workAssistIntent()` (pure static, zero DB): categorized Work Assist intent classifier (`writing`/`content`/`research`/`decision`) replacing duplicated regexes in `SmartAIController`.
- `app/views/components/smart_chatbot.php` header: subtle server-rendered canonical screen chip (`.chatbot-page-chip`, `htmlspecialchars`, raw `REQUEST_URI` never echoed), no new quick buttons.

## Policy / behavior notes
- Portal prefixes are strictly role-gated; mismatches return `null`. Known public families are readable by any role; generic `public_general` only for guest/customer.
- Behavior change: all staff roles skip auto lead/site-visit capture. `customer`/`guest` behavior unchanged.
- Pre-existing architecture observed, not changed: `RAGService::answer()` runs before `buildContextPrompt()`, so exact-fact RAG answers do not include the prompt-side work-assist instructions; staff drafting intents now bypass RAG so the LLM receives them.
- Offline safety net: `getSmartLocalResponse()` returns a 156-char copy-ready SMS template for staff drafting intents when no AI engine answers (no fabricated claims, guest never gets it).

## Gates (final)
`php -l` 7/7 clean; JS `node --check` 3/3 clean; PHPStan `[OK] No errors`; `AGENTS.md integrity OK`; master suite `22/22 PASS` (`51.64s`, including 68/68 new unit assertions; parallel actor added one extra unit suite); `TOTAL MISMATCHES: 0` (1203 tables / 16380 columns incl. parallel actor's schema work). Final live probes: `/admin/leads?test_marker=RAWQUERY` 200/505,825 B with `chatbot-page-chip` + `Lead Management` and no raw query echo; staff draft `free_ai:groq` 3,162 B with `action_performed=False`; factual colony query `model=rag` unchanged. DB counts `leads 17→17`, `site_visits 37→37`, `plot_bookings 29→29`, `wallet_transactions 6→6`, `ai_conversations 665→667` (+2 = 2 final POST probes; earlier probe rounds accounted separately).
