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

  test('notification strings exist in both languages', () {
    const en = AppLocalizations(Locale('en'));
    const hi = AppLocalizations(Locale('hi'));
    expect(en.retry, 'Retry');
    expect(hi.retry, 'फिर कोशिश करें');
    expect(en.selectedCount(3), '3 selected');
    expect(hi.selectedCount(3), '3 चुनी गईं');
    expect(en.filterUnread, 'Unread');
    expect(hi.filterUnread, 'अनपढ़ी');
    expect(en.searchHint, 'Search colonies, plots, locations...');
    expect(hi.searchHint, 'कॉलोनी, प्लॉट, जगह खोजें...');
    expect(hi.actionColonies, 'कॉलोनियाँ');
    expect(hi.bookVisitTitle, 'मुफ़्त साइट विज़िट बुक करें');
  });

  test('tool labels translate with English fallback', () {
    const en = AppLocalizations(Locale('en'));
    const hi = AppLocalizations(Locale('hi'));
    expect(en.toolLabel('Site Visit'), 'Site Visit');
    expect(hi.toolLabel('Site Visit'), 'साइट विज़िट');
    expect(hi.toolLabel('Unknown Tool'), 'Unknown Tool');
    expect(hi.featureLabel('Staff Portal'), 'स्टाफ पोर्टल');
    expect(en.featureLabel('Staff Portal'), 'Staff Portal');
  });

  test('delegate supports exactly English and Hindi', () {
    expect(AppLocalizations.delegate.isSupported(const Locale('en')), isTrue);
    expect(AppLocalizations.delegate.isSupported(const Locale('hi')), isTrue);
    expect(AppLocalizations.delegate.isSupported(const Locale('ta')), isFalse);
  });
}
