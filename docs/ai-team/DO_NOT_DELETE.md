# Do Not Delete — dynamic-use & paired-change registry

Last updated: 2026-12-06. Purpose: stop accidental deletions of code that
looks unused but is reached dynamically or by string. Permanent guards:
`testing/scan_schema_mismatches.php` (route-target + RBAC↔ENUM checks) and
`scripts/audit_roles.php` (permission/dead-class reports).

## Classes that LOOK dead but are used dynamically

Verify with a fresh grep (including `config/` and string-built names)
before touching any of these categories:

- **Provider classes** (`App\Services\Providers\*`: Exotel/Twilio/Plivo/
  Knowlarity/S3RecordingStorage) — instantiated by voice-provider factories
  from config values, not by `new` at call sites.
- **MLM track engines** (`App\Services\MLM\Track{A,B,C}CommissionService`,
  GenerationBonus/Infinity/Matching/RankPromotion services) — selected by
  commission-plan configuration at runtime.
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
- **`RoyaltyService`** — referenced by `tests/Unit/Services/SalaryAndRoyaltyTest.php`;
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

## Automation-critical accounts

See `QA_ACCOUNTS.md` — never delete/deactivate accounts that `test_login`
modes resolve to without repointing automation first.
