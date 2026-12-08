# The AI office — who does what, and who decides what's next

This is a real multi-agent pipeline, not a single chatbot. Each role has a fresh context and a narrow job; they hand work to each other through files and the `subagent` tool.

## Org chart
| Role | Agent | Job | Can write? |
|---|---|---|---|
| Coordinator | `coordinator` | Decide the next safe task from gates/backlog/log | BACKLOG.md only |
| Architect | `architect` | Plan before code; risks + verification plan | No |
| Builder | `build` (default) | Implement only the agreed plan | Yes, inside allowlist |
| Reviewer | `reviewer` | Correctness bugs, severity ordered | No |
| Security | `security` | Tenant / SQL / XSS / CSRF / secrets / honesty | No |
| QA | `qa` | Run gates, report evidence | No (SELECT-only) |
| Legal | `legal` | Read-only legal document review / gap tracking; never approves or publishes legal text | No |
| Local helper | `scripts/local_llm.ps1` | Free Ollama text-only first pass (slow, no tools) | No |
| Orchestrator | `scripts/agentic_loop.php` | Preflight → plan → build → postflight → rollback → log | BACKLOG + LOG |

## Who decides the next task?
1. **Coordinator** proposes at most two low-risk tasks into `BACKLOG.md` from evidence (gates, stale docs, conflicts, run log).
2. **The loop** picks the first `ready` + `risk: low` row. One task per run.
3. **Automation** `aut_23318852f001OQnEqc8xDiAUmH` fires the loop every 6 hours (Asia/Kolkata).
4. **Owner** sets direction by adding/reordering backlog rows, or by saying "do next" in chat.

Commands: `/team` (full pipeline), `/team-plan`, `/team-review`, `/team-security`, `/team-test`, `/next-task` (coordinator only), `/local-gate` (PC-only digest).

## What is NOT autonomous (honest)
- Legal approval/publishing, Grievance Officer identity, policy text on live pages — human only (`docs/legal/APPROVAL_WORKFLOW.md`).
- Money, EMI, wallet, commission, payouts, DB writes, migrations, deploy, live SMS/calls — owner-gated.
- Commits/pushes — explicit owner order.
- When `local_offload.php` is red, the loop stops and rolls back; it does not "push through".

## Delivery
Code can be built, verified and reported automatically. **Deployment/delivery is not automatic** — production is owner territory (`docs/DEPLOYMENT.md` Appendix F), Play Console review and DNS/HTTPS assets need the owner. A "zero-human" full delivery claim would be false here.
