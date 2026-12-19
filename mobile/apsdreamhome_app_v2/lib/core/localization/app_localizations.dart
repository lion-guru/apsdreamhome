import 'package:flutter/material.dart';

/// Hand-written en/hi strings for the first localization phase.
///
/// Phase 1 covers app-shell chrome only (bottom navigation, notification
/// tooltip, language screen). Every other screen still renders its own
/// English copy until it is migrated, and the language screen says so
/// explicitly - a half-translated UI is never presented as complete.
class AppLocalizations {
  final Locale locale;
  const AppLocalizations(this.locale);

  static const List<Locale> supportedLocales = [
    Locale('en'),
    Locale('hi'),
  ];

  static const LocalizationsDelegate<AppLocalizations> delegate =
      _AppLocalizationsDelegate();

  static AppLocalizations of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations) ??
        const AppLocalizations(Locale('en'));
  }

  String get languageCode => locale.languageCode;

  String _t(String key) =>
      _values[languageCode]?[key] ?? _values['en']![key] ?? key;

  // App shell
  String get navHome => _t('navHome');
  String get navColonies => _t('navColonies');
  String get navPlots => _t('navPlots');
  String get navProperties => _t('navProperties');
  String get navProfile => _t('navProfile');
  String get notifications => _t('notifications');

  // Language screen
  String get languageTitle => _t('languageTitle');
  String get phaseOneNote => _t('phaseOneNote');

  static const Map<String, Map<String, String>> _values = {
    'en': {
      'navHome': 'Home',
      'navColonies': 'Colonies',
      'navPlots': 'Plots',
      'navProperties': 'Properties',
      'navProfile': 'Profile',
      'notifications': 'Notifications',
      'languageTitle': 'Language Settings',
      'phaseOneNote':
          'Hindi currently covers the app shell (navigation and this screen). '
              'Other screens are being translated in phases, so some screens '
              'still appear in English.',
    },
    'hi': {
      'navHome': 'होम',
      'navColonies': 'कॉलोनियाँ',
      'navPlots': 'प्लॉट',
      'navProperties': 'प्रॉपर्टी',
      'navProfile': 'प्रोफ़ाइल',
      'notifications': 'सूचनाएँ',
      'languageTitle': 'भाषा सेटिंग्स',
      'phaseOneNote':
          'हिंदी अभी ऐप के shell (navigation और यह स्क्रीन) में है। बाकी स्क्रीन '
              'का अनुवाद चरणबद्ध तरीके से हो रहा है, इसलिए कुछ जगह English दिखेगा।',
    },
  };
}

class _AppLocalizationsDelegate
    extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  bool isSupported(Locale locale) => AppLocalizations.supportedLocales.any(
    (l) => l.languageCode == locale.languageCode,
  );

  @override
  Future<AppLocalizations> load(Locale locale) async =>
      AppLocalizations(locale);

  @override
  bool shouldReload(covariant LocalizationsDelegate<AppLocalizations> old) =>
      false;
}
