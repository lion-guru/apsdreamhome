# Dead / orphan views register

Read-only audit result (2026-12-05). Method: every file in `app/views/**` was checked against
all string references in `app/` (including other views), `routes/`, `scripts/`, `config/`,
`public/`, `testing/`. Dynamic render paths (e.g. `ErrorHandler::render()` building
`errors/{code}.php`, `$map[]` indirection in landing controllers) were accounted for.

**Resolution (2026-12-05): 6 superseded views archived via `git mv` (reversible); 1 genuinely reusable widget wired with live data.** Each one's job is already
done by a live, probed page. Wiring them would create a duplicate surface, not missing
functionality. The earlier "34" figure came from a coarser scan; the current count of views
with zero live references is **7**.

## Truly unreferenced views (7)

| View | Built for | Live successor (HTTP-probed) | Decision |
|---|---|---|---|
| `layouts/admin_header.php` | Old admin shell (sidebar + topbar + notification dropdown) | `layouts/admin.php` — own `toggleNotifications()` / `toggleMessages()` | **Archived** → `_archive/dead_views/admin_header_s1205.php` |
| `layouts/admin_footer.php` | Matching old admin footer | `layouts/admin.php` + `admin.js` | **Archived** → `_archive/dead_views/admin_footer_s1205.php` |
| `components/live_chat_widget.php` | Visitor-side floating live chat | `layouts/chat_widget.php` + `/api/ai/chat` | **Archived** → `_archive/dead_views/live_chat_widget_s1205.php` |
| `components/gamification_widget.php` | Reusable badge + progress bar block | Live data from `RankEvaluationService::getProgress()` | **WIRED** (2026-12-05) into `/admin/mlm-settings/associate-progress` — top associate rank card, real level/sales/team/next-rank |
| `pages/suyoday_colony.php` | Stale duplicate colony SEO page | `/project-locations/suryoday-colony` → 200 | **Archived** → `_archive/dead_views/suyoday_colony_s1205.php` |
| `pages/system/log_security_event.php` | View that wrote security events | `SecurityMiddleware` + `security_events` + `/admin/security-center` | **Archived** → `_archive/dead_views/log_security_event_s1205.php` |
| `properties/user_detail.php` | Old user-side property detail | `/property/{id}`, `/plot/{id}` | **Archived** → `_archive/dead_views/user_detail_s1205.php` |

## Families already resolved in earlier audits (historical)

From `_archive/AGENTS_full_2026-12-01.md` (S690 Q2 mapping, 116 candidates): role dashboards
→ `RoleBasedDashboardController` (`/admin/dashboard/*`), registration wizard → `/register/smart`,
employee portal → `/employee/self-service/*`, IoT desk → `/admin/iot`, widget generator →
`admin/dashboard/customize.php`, rank desk → `/admin/network/ranks`, ESG → `/admin/sustainable`,
reports → `/admin/reports/*`, commission planner → `/admin/commission-plans`, EMI calculator →
`/emi-calculator`, TCPDF receipts → `AgreementPDFService`, Razorpay → `Gateway\RazorpayService`,
API keys → `/admin/api-keys`, document vault → `/admin/document-vault`, cash drawer →
`/admin/finance/cash-drawer`, fraud → `POST /api/fraud/detect`, HR/recruitment →
`/admin/performance`, `/admin/careers/jobs`, privacy → `/privacy`, blog → `/blog`,
user bookings → `/user/bookings`, AI assistant → `/ai-chat`, careers → `/careers`,
property detail → `/property/{id}`.

**The 4 location SEO views were the only genuinely live-needed ones and were restored in S690.**
All six `/project-locations/*` slugs are 200 with real `<h1>`s.

## Rule for future runs

A zero-reference view is not automatically dead. Before wiring or archiving:
1. grep for `$map[]` / variable-based view names in landing controllers;
2. check dynamic render paths (`ErrorHandler`, `ViewRenderer`);
3. **HTTP-probe the live successor** — a 200 with `View not found` inside the chrome is a break, not a healthy page.
