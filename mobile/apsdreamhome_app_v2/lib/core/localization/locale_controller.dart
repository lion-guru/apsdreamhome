import 'package:flutter/widgets.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// App-wide language selection, persisted under `pref_language`.
///
/// Deliberately a ValueNotifier (like AuthBridge) instead of a Riverpod
/// provider: the customer shell sits at the root and avoids Riverpod there
/// because of the GoRouter InheritedModel assertion. Screens read the
/// active locale through [AppLocalizations.of] as usual.
class LocaleController extends ValueNotifier<Locale> {
  LocaleController._() : super(const Locale('en'));

  static final LocaleController instance = LocaleController._();

  static const String prefKey = 'pref_language';

  /// Reads the saved language once at startup. Never throws - missing
  /// storage (tests, first run) simply keeps English.
  Future<void> load() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final code = prefs.getString(prefKey);
      if (code != null && code.isNotEmpty) value = Locale(code);
    } catch (_) {
      // Keep the English default.
    }
  }

  Future<void> setLanguage(String code) async {
    value = Locale(code);
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(prefKey, code);
    } catch (_) {
      // The selection still applies for this session.
    }
  }
}
