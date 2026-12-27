# AI Team — how the agents work together

A small "software company" inside OpenCode. Every agent has a narrow job and a fresh context window, so they can think independently instead of sharing one bloated chat.

## Roles

| Agent | Mode | Writes? | Job |
|-------|------|---------|-----|
| `architect` | subagent | No | Turn the request into a minimal, testable plan with risks + verification steps. Always first. |
| `reviewer` | subagent | No | Find correctness bugs with `file:line`, severity ordered. Say what was checked and clean. |
| `security` | subagent | No | Tenant isolation, SQL/XSS/CSRF, auth, secrets, money, honest claims. |
| `qa` | subagent | No | Run the gates, report evidence. SELECT-only, no commits. |
| `coordinator` | subagent | Only `docs/ai-team/BACKLOG.md` | Decide the next safe task from gates, backlog and run log; at most two low-risk rows. |
| `legal` | subagent | No | Review legal documents and track gaps; read-only — never approves or publishes legal text. |

The main (`build`) agent still does the implementation. These agents advise and verify — none commit or write the DB; only the coordinator appends to the backlog. That division is deliberate: the implementer cannot mark its own homework.

## Commands

| Command | What happens |
|---------|--------------|
| `/team <task>` | Full pipeline: architect plans → main implements → reviewer + security + qa run in parallel → main synthesizes and reports. |
| `/team-plan <task>` | Architect plan only. |
| `/team-review <paths>` | Reviewer only. |
| `/team-security <paths>` | Security audit only. |
| `/team-test <paths>` | QA gates only. |
| `/local-gate` | PC-only deterministic gates (compact digest from `php scripts/local_offload.php`), zero API tokens; optional — use `--master` / `--phpstan` only when the task genuinely needs them. |
| `/next-task` | Coordinator picks the next safe backlog task; writes only `docs/ai-team/BACKLOG.md`. |

## One rule before you add anything

Read `docs/ai-team/SYSTEM_MAP.md` first. It lists every credential, script, agent, command and config we already have. If something there does the job, **extend it** - no duplicate scripts, no conflicting owners, no second credential store.

`scripts/local_llm.ps1` calls Ollama (`qwen2.5-coder:1.5b`) directly for narrow text-only first passes - zero API tokens, slow, no tools. Real coding, tools and decisions stay with the main agent.

## Local agentic loop

See `docs/ai-team/AGENTIC_SYSTEM.md` for the Windows-scheduled agentic loop, watchdog, discovery, dashboard, and morning-check command.

## Why the files are split

`AGENTS.md` used to be a 2.9 MB session log injected into every chat (≈724K tokens), which pinned context at 800K and made compaction useless. It is now a short header + recent sessions; the rules/security/testing checklists live in short files under `docs/ai-team/`, loaded from `.opencode/opencode.jsonc`. Agents read them automatically without paying for the historical log.

The full log remains archived at `_archive/AGENTS_full_2026-12-01.md`.
