# Mobile Localization (Hindi / English)

Status: **phased and intentionally partial.** The infrastructure is wired;
English remains the fallback for every string that has not been translated
yet. Never claim a screen is fully localized unless its strings go through
`AppLocalizations`.

## Architecture

| Piece | File | Role |
|---|---|---|
| Strings | `lib/core/localization/app_localizations.dart` | Hand-written `en`/`hi` maps + getters. Falls back to English, then to the key. |
| Selection | `lib/core/localization/locale_controller.dart` | `ValueNotifier<Locale>` persisted as `pref_language`. ValueNotifier (not Riverpod) on purpose: the customer shell avoids Riverpod at the root because of the GoRouter InheritedModel assertion. |
| Wiring | `lib/app.dart` | `MaterialApp.router(locale, supportedLocales, localizationsDelegates)` + `flutter_localizations` delegates so Material widgets (date picker, dialogs) localize too. |
| UI | `lib/presentation/pages/customer/language_page.dart` | Language chooser. Non-translated languages stay "Coming soon" instead of storing a dead preference. |

## Adding a string

1. Add a getter (or a placeholder method) to `AppLocalizations`:
   ```dart
   String get myBookings => _t('myBookings');
   String validTill(String date) =>
       _t('validTill').replaceFirst('{d}', date);
   ```
2. Add the key to **both** maps. The English value must be the exact text
   currently on screen - English rendering must not change.
3. Use it:
   - inside a widget with `BuildContext`: `AppLocalizations.of(context).myBookings`
   - in static/helper methods without context: `AppLocalizations.current.myBookings`
     (reads the active locale from `LocaleController`, English until it loads)

## Large label dictionaries

For long lists of labels (home tools, profile features) do not create one key
per item. Use the shared dictionary instead:

- `toolLabel('Site Visit')` - English source text -> translation, English fallback.
- `featureLabel(...)` - same dictionary, alias for profile features.

## Rules

- Translate UI chrome only - never server data values, names or amounts.
- Keep brand/technical terms in Latin: UPI, WhatsApp, KYC, PAN, EMI, NACH.
- A half-translated screen is acceptable only if it is visibly honest; the
  language page explains the phase status.
- Widgets inside `const` trees must be de-consted to read the locale; fix the
  follow-up `prefer_const_constructors` lints by keeping const where valid.

## Covered so far (high level)

App shell + bottom navigation, notifications (both inboxes), language and
settings screens, customer home (including the full tool grid), site-visit
booking, site visits, documents, profile (header/stats/KYC/details/more
features), support tickets, saved searches, offers, favorites, notification
preferences, sync indicators, payment history, my bookings, inquiry threads,
wallet activation, referral earnings, meeting scheduler, NRI desk, farmer &
land partner desk, passbook, allotment acceptance, booking + confirmation,
customer dashboard, colony detail, KYC status + verification, agreement
detail, bookings list/detail, nominee sheet, insurance claims, investments,
journey, transactions, demand letters, EMI schedule, follow-ups, snagging,
construction tracking, plot transfers, colonies and plot detail, registry
appointments and appointment slip, township grievances/operations/utility
detail, owner property detail, post property, AI suggestions, inquiries,
network, PMAY checker, prepayment calculator, property alerts, referral,
solar subsidy.

All 70 customer pages are now routed through `AppLocalizations`, and the
auth flow (login, register, forgot password, splash) is localized too. The
associate portal has started (dashboard, leads, team, commission, payout);
admin, employee and telecaller screens are still English and should be
migrated screen by screen.

## Testing

- `test/app_localizations_test.dart` - en/hi maps, fallback, delegate support,
  placeholder formatting, tool-label dictionary.
- Run `flutter test test/app_localizations_test.dart` after every change.

## Verification checklist

1. `dart analyze` on the touched files - no issues.
2. `flutter test test/app_localizations_test.dart` - green.
3. Full suite + `flutter build apk --debug` before handing off.
