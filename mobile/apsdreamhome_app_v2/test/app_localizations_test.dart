import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/core/localization/app_localizations.dart';

void main() {
  test('English shell strings', () {
    const l10n = AppLocalizations(Locale('en'));
    expect(l10n.navHome, 'Home');
    expect(l10n.navProfile, 'Profile');
    expect(l10n.notifications, 'Notifications');
  });

  test('Hindi shell strings', () {
    const l10n = AppLocalizations(Locale('hi'));
    expect(l10n.navHome, 'होम');
    expect(l10n.navColonies, 'कॉलोनियाँ');
    expect(l10n.navProfile, 'प्रोफ़ाइल');
  });

  test('unsupported language falls back to English', () {
    const l10n = AppLocalizations(Locale('ta'));
    expect(l10n.navHome, 'Home');
  });

  test('delegate supports exactly English and Hindi', () {
    expect(AppLocalizations.delegate.isSupported(const Locale('en')), isTrue);
    expect(AppLocalizations.delegate.isSupported(const Locale('hi')), isTrue);
    expect(AppLocalizations.delegate.isSupported(const Locale('ta')), isFalse);
  });
}
