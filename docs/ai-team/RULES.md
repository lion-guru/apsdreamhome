# APS Dream Home — AI team rules (always loaded)

- PHP 8.x, multi-tenant. Scope every query with `$this->tenantId()` / `ServiceTenantTrait`. Never hardcode `tenant_id = 1`.
- Use PDO `?` placeholders. Never interpolate user input into SQL or unvalidated column names into `ORDER BY`.
- Escape output (`htmlspecialchars`) and validate CSRF on every state-changing POST. GET must never mutate.
- No fabricated facts: RERA numbers stay NULL until the legal desk supplies NOCs; no fake testimonials/statistics/AI certainty. Label assumptions in the UI itself.
- No commits, pushes, migrations, DB writes, deploys, or live dialing without explicit owner order. Stop and ask instead.
- Never print a full API key/token/secret — show only a 4-character suffix.
- Prefer targeted edits over rewrites. Keep replies short and evidence-based.
- Gate every code change: `php -l` → PHPStan → master suite → `php scripts/verify_agents_log.php`. Web routes need byte-count + needle probes.
- `AGENTS.md` is intentionally slimmed (~14K tokens); the full 683-session log is archived at `_archive/AGENTS_full_2026-12-01.md`. Do NOT restore it into the worktree. **Never prepend a session entry to AGENTS.md** — it is a rulebook, not a diary. Session history goes to `_archive/` or `docs/devlog/`; `scripts/verify_agents_log.php` fails above 100 KB.
- **Before creating any new script/agent/command/rule/config entry, read `docs/ai-team/SYSTEM_MAP.md`.** If something there already does the job, extend it — no second copies, no conflicting owners.
- **Archive/move/delete code only after a full-tree reference scan** (`app/`, `routes/`, `scripts/`, `config/`, `public/`, `tests/` — include FQCN strings, `::class`, route strings, cron/runner invocations; never `app/` alone). Follow the Archive Safety Protocol in `docs/ai-team/DO_NOT_DELETE.md`. When in doubt (dynamic/string/DB-configured use), keep the file and register it. Bulk archives (>3 files) need independent second-pass verification by another agent/human-readable evidence in the commit/DEFECT_REGISTER.
- Token-saving order: run `php scripts/local_offload.php` first (or `/local-gate`) and use its compact digest instead of pasting raw logs; run `php scripts/token_guard.php` before any model call to check if LOCAL_OK; run `php scripts/diff_summary.php` instead of pasting raw diffs; use `scripts/local_llm.ps1` (Ollama, zero tokens) for mechanical first passes; reserve the paid model for decisions and final code. Local Ollama is slow, text-only and cannot tool-call — keep it opt-in.
- Team workflow: `/team` (architect → implement → reviewer + security + qa in parallel → synthesize). Agents: `architect`, `reviewer`, `security`, `qa`. Details in `docs/ai-team/README.md`.
