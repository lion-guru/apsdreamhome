# External Integrations

The app groups integrations under `app/services/` (folders include `Gateway`, `Communication`, `Voice`, `Payment`, `Finance`, `Esign`, `Legal`, `Providers`, `AI`, `AgenticAI`, `Queue`, `Scheduler`, `Storage`). Runtime credentials live in `service_configs` (98 rows; secret rows AES-256 encrypted) and User-scope environment variables — never in these docs.

| Integration | Used for | Safety note |
|---|---|---|
| Twilio / Exotel / Kaleyra / Knowlarity / Plivo | Voice, SMS, dialer | Live dialing requires credentials + `--execute`; default dry-run |
| WhatsApp (Cloud / templates) | Lead follow-up, broadcasts | Provider config stored; test send needs owner approval |
| Email / SMTP | Notifications, invoices | SMTP credentials owner-managed; send failures logged, not silently retried |
| DigiLocker | Document fetch / KYC | Read-only unless owner orders a write |
| eSign / Leegality | Agreement signing | Legal desk controls templates and acceptance records |
| Payment / UPI / NACH | Bookings, EMI, refunds | Money paths are read-only unless explicitly ordered |
| Google Gemini / OpenRouter / Ollama / OpenCode Zen | AI text, embeddings, local free inference | Local Ollama is text-only; no tools; never edits code |
| RERA (up-rera.in) | External verification only | Never guess a number; legal desk supplies NOCs |

## Health checks
- `php scripts/health_check.php` — system health.
- `pwsh scripts/opencode_quota_guard.ps1` — AI account + model failover (status: `deepseek-v4.1-flash-free` / `hy4-flash-free` working, `beam-free` exhausted).
- AI provider configs: "stored" means a blob at rest, **not** verified working until a real test call succeeds.

## Rule
Adding a new provider means: register config in `service_configs`, add a service under `app/services/`, wire a cron only if needed, document it in `docs/ai-team/SYSTEM_MAP.md`, and test in dry-run first. Do not create a second credential store.
