# Session checkpoint - 22 Dec 2026 (mobile hardening + Hindi)

One long autonomous session on the Flutter app (`mobile/apsdreamhome_app_v2`).
Everything below is committed on `main` unless noted.

## Shipped

- **Offline-first queue**: `sync_queue` with `last_error` (DB v4), bounded retry,
  WorkManager drain task, reconnect-triggered sync, failed badge + retry UI in
  the sync indicators. Queued entity types: leads, bookings, favorites, call
  logs, site-visit check-in/complete/booking/feedback, support ticket
  create/reply, document upload (file copied to app storage first).
- **Notification inbox**: Hive-backed durable inbox (200 cap, dedupe, read
  state survives restart), shared category mapper, server+local merge in both
  inbox screens, real unread badge (server count + local pushes), cleared on
  logout. Background pushes spool to a JSONL file and merge on next start.
- **App lock**: `AppLockService` + `AppLockGate` (face/fingerprint/iris/device
  PIN via `local_auth`), opt-in from Settings, fail-closed loading screen,
  re-lock on resume, auth proven before enabling.
- **Secure screens**: Android `FLAG_SECURE` driven by `SecureRouteGuard`
  (payments, documents, KYC, wallet, bank, bookings, passbook, nominee,
  profile, inbox, legal docs, settings, document locker).
- **Home-screen EMI widget**: native `NextEmiWidgetProvider` + MethodChannel,
  fed from the cached EMI tracker; the widget never computes data itself.
- **Documents**: system file picker (PDF/DOC/images) through a native SAF
  channel in MainActivity (file_picker was incompatible with this Gradle
  setup / package_info_plus).
- **DPDP privacy desk**: `MobilePrivacyApiController` (status, marketing
  consent, JSON export, deletion request/cancel) + Settings section with
  export via share sheet. Registration now requires an explicit consent
  checkbox that links Terms and Privacy.
- **Hindi localization**: `AppLocalizations` (en/hi maps in parity),
  `LocaleController` (pref_language), MaterialApp locale wiring, and
  translated screens for the customer shell, home, notifications, documents,
  booking, profile, settings, support, passbook, favorites, saved searches,
  offers, payment history, my bookings, inquiry threads, wallet, referral
  earnings, follow-ups, snagging, construction tracking, KYC, plot transfers,
  home loan, investments, colony pages, plot detail, foreclosure,
  maintenance, registry desk/timeline, user agreements/bank/contacts, NRI
  desk, farmer desk, meeting scheduler... See `docs/LOCALIZATION.md`.
- **Accessibility**: guideline-based test covering ~90 representative pages
  (tap target + labeled tap target), plus semantics for shared loading
  widgets. It has already caught and fixed dozens of unlabeled icon buttons,
  sub-48dp tap targets and one non-scrolling tab bar.

## Open

- Hindi: the customer surface (70 pages) and the auth flow are localized; the
  associate portal has started (batch 12 running); agent/employee/telecaller/
  admin screens are still English. See `docs/LOCALIZATION.md`.
- Certificate pinning / root detection: blocked until the production domain
  is stable (`apsdreamhome.com` currently does not resolve).
- `apsdreamhome.com` DNS must be restored for normal builds; dev phones use
  the ngrok tunnel URL via `--dart-define=API_BASE_URL=...`.
- Real-device verification still pending for: FCM delivery, background spool
  merge, WorkManager drain, launcher widget rendering.
- Parallel lane's temporary `test/flutter_test_config.dart` (360dp probe)
  appears and disappears - expect phone-width test results to fluctuate while
  it is present.
