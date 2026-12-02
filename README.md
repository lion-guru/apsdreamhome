# APS Dream Home

Real-estate CRM / ERP / MLM platform for plots, bookings, leads, commission, finance, HR, legal and AI-assisted operations. Multi-tenant, PHP 8.2 + MariaDB, custom MVC router, Bootstrap 5 admin UI, Flutter customer/mobile app.

## Start here
- **All documents, one place:** [`docs/DOCS_INDEX.md`](docs/DOCS_INDEX.md)
- **Working rules:** [`AGENTS.md`](AGENTS.md) (short rulebook) and [`docs/ai-team/RULES.md`](docs/ai-team/RULES.md)
- **Infrastructure map (no duplicates):** [`docs/ai-team/SYSTEM_MAP.md`](docs/ai-team/SYSTEM_MAP.md)
- **Legal / compliance drafts:** [`docs/legal/README.md`](docs/legal/README.md)

## Local environment
- Web root: `C:\xampp\htdocs\apsdreamhome` (XAMPP / PHP 8.2.12 / MariaDB)
- Entry: `index.php` → `app/core/Autoloader.php`, routes in `routes/`
- Views: `app/views/` (admin, associate, agent, employee, customer, front)
- Services: `app/services/` (AI, MLM, finance, legal, communication, voice, …)
- Tests: `testing/` · Ops scripts: `scripts/`

## Common commands
```sh
php scripts/local_offload.php            # PC-only gates, ~13s, zero API tokens (12-line digest)
php scripts/local_offload.php --deep     # + existing read-only audits
php testing/master_test_runner.php --quick
php scripts/verify_agents_log.php        # AGENTS.md integrity + 100KB cap
pwsh scripts/opencode_quota_guard.ps1    # account + model failover check
```

## Rules (non-negotiable)
1. No commit / push / deploy / migration without explicit owner order.
2. Multi-tenant: use `$this->tenantId()`, never a hardcoded `tenant_id = 1`.
3. No fabricated RERA numbers, testimonials, statistics or AI certainty claims.
4. Never print a full API key — suffix only.
5. Before adding a script/agent/doc, check `docs/ai-team/SYSTEM_MAP.md`; extend instead of duplicating.
