# Design & UI Conventions (as actually used)

## Stack
- Server-rendered PHP views under `app/views/`; Bootstrap 5 CSS/JS loaded in `app/views/layouts/admin.php` and front layouts.
- Custom CSS in `public/assets/css` / `public/css`: `dashboard.css`, `animations.css`, `mobile-responsive.css`, `loading.css` (plus `.min` builds).
- Icons: Font Awesome. Toasts use a blue `#3b82f6` inline style in several layouts.
- Flutter mobile app consumes the JSON API; no shared design system with the web UI.

## Layout families
| Area | Layout / views | Notes |
|---|---|---|
| Admin | `app/views/admin/*`, `layouts/admin.php` | Sidebar with 500+ links, role-gated; flash alerts rendered per view |
| Associate / Agent / Employee | `app/views/associate|agent|employee/*` | Same Bootstrap conventions, narrower permission set |
| Customer / Front | `app/views/customer/*`, `app/views/front/*` | Public pages plus login-gated portal |
| Shared | `app/views/_shared/*` | AI coach, reusable widgets |

## Conventions to follow
- Use Bootstrap utility classes and existing card/table/badge patterns; do not introduce a second UI framework.
- Escape every echoed value with `htmlspecialchars()`; build URLs with `BASE_URL` / `$base`.
- Flash messages: `$this->getFlash('success'|'error'|'info')` in the view, consumed once.
- Advisory AI panels must say `advisory` in the UI and label assumptions inline (see AI Morning Brief).
- Mobile-first: check `mobile-responsive.css`; never hide a primary action behind hover only.
- No fabricated stats/testimonials/RERA numbers in any design mock.

## Known design debt
- Some views still have truncated result text (90 chars) and hardcoded persona names; these are polish items, not new features.
- Visual-regression baseline needs owner-approved regeneration.
