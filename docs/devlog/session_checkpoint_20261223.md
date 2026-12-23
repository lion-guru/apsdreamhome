# Session checkpoint - 23 Dec 2026 (customer ownership, commission splits, registration)

Continuation of the 22 Dec session. Everything below is on `main` unless
noted as uncommitted.

## Registration

- Registration CAPTCHA is now a math question ("6 + 4 = ?") on the web forms
  (`SimpleCaptcha::generateMath/validateMath/renderMathField`), with a
  15-minute validity and image regeneration after expiry. The old image
  CAPTCHA could keep drawing an expired code, so users saw "Invalid or
  expired security code" forever.
- End-to-end verified (then cleaned up): customer, associate and agent
  registrations all succeeded; associate signup creates `mlm_profiles`,
  `associates`, network-tree rows and the MLM referral link.
- Associates/agents must register with a sponsor code (web service, mobile
  API and app validator). Customers may omit it and fall back to the company
  root (APS0001).
- A role confirmation dialog appears before account creation (web + app) so
  nobody registers as the default customer by mistake.
- Welcome/verification email states the login ID, member code and the
  forgot-password path. Passwords are never emailed.

## Customer ownership + commission splits

New pieces (see `docs/LOCALIZATION.md` for unrelated i18n notes):

- `App\Services\CustomerOwnershipService` - one source of truth for
  "whose customer is this?". The customer's sponsor (`users.referred_by`,
  `mlm_profiles` fallback) always wins over a requested associate. Wired
  into all four booking creation paths: customer web booking, mobile app
  booking, admin sales booking, admin MLM real-estate booking.
- `scripts/customer_identity_report.php` - read-only duplicate report by
  phone/email/PAN/Aadhaar.
- `claimSponsor` hardening: cycle guard, `audit_logs` entry, mlm mirror sync.
- `App\Services\Commission\SplitCalculator` + `BookingCommissionSplitService`
  + `booking_commission_splits` table: source/closer shares (default 70/30),
  recorded at booking creation and mirrored to `paid` from payout completion.
- `scripts/commission_split_report.php` - split health (missing rows,
  mismatches, stale pending).
- Admin desk: `/admin/customer-ownership` (direct customers, duplicate
  groups, split health, sponsor claims) - verified live via the admin test
  login: HTTP 200 and all four sections render.

## Tests

- `testing/customer_ownership_test.php` - 6/6
- `testing/commission_split_test.php` - 7/7
- Flutter suite: 468+ passing at the last run.
- Accessibility baseline (`test/accessibility_pages_test.dart`): 157
  representative pages checked against the Android tap-target and
  labeled-tap-target guidelines.
- Hindi localization: the whole customer surface plus the auth flow, the
  associate and agent portals, employee self-service and the common pages
  are migrated; en/hi maps are kept in parity (2920+ keys each).

## Open

- Payout percentages per case are still a config decision (default 30% closer).
- Hindi long tail in the mobile app (customer surface is complete; agent /
  employee / admin screens continue screen by screen).
- Real-device checks: FCM, background spool merge, launcher widget.
- Production domain `apsdreamhome.com` still does not resolve; dev phones use
  the ngrok tunnel via `--dart-define=API_BASE_URL=...`.
