# Cookies & Tracking — DRAFT

DRAFT for owner/legal review. Describes what the code actually does today; gaps are stated plainly.

## Cookies actually set / read
| Name | Purpose | Attributes (from code) |
|---|---|---|
| `aps_session` | Authentication session | `httponly=true`, `samesite=Lax` in `AuthService`; `samesite=Strict` in `SecurityMiddleware`; `secure` only when HTTPS is detected |
| `screen_resolution` | Layout/analytics hint read in `app/Models/Model.php` | Set client-side; no consent gate |

Other relevant code: `app/config/application.php` (`'cookie' => 'aps_session'`), `app/Core/Session/SessionManager.php` (7200s lifetime, httponly, secure on HTTPS, Lax), `app/Core/SystemIntegration.php` and `SecurityMiddleware.php` (session hardening).

## Tracking
`visitor_page_views` table records page views. `app/Models/Model.php` reads `screen_resolution` and request metadata. No third-party advertising/analytics pixel is configured in the reviewed code — verify again before publishing this as a claim.

## Gaps (must not be denied)
- No cookie consent banner; strictly-necessary vs optional cookies are not separated for the user.
- No published cookie policy page.
- No opt-out / withdrawal control for `screen_resolution` or analytics.

## Draft notice text
> This site uses a strictly necessary session cookie to keep you signed in. We also record basic page-view information to improve the service. Optional cookies are only set after you accept them in the cookie banner. You can withdraw consent at any time via the cookie settings link. **[Banner and settings link are not yet implemented — do not publish this sentence until they exist.]**

## Action list (owner)
1. Add consent banner with accept/reject and granular categories.
2. Gate `screen_resolution` and any non-essential tracking behind consent.
3. Publish a cookie policy CMS page and link it in the footer.
