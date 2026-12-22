import 'package:flutter/foundation.dart' show visibleForTesting;
import 'package:local_auth/local_auth.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// App-open lock: requires fingerprint / face (or the device PIN) whenever
/// the app comes back from the background. Off by default; opt-in from
/// Settings. The preference lives in shared_preferences so it survives
/// restarts, while the unlocked flag is memory-only - every cold start and
/// every return from background starts locked.
class AppLockService {
  static const String enabledKey = 'pref_app_lock';

  static final AppLockService _instance = AppLockService._internal();
  factory AppLockService() => _instance;
  AppLockService._internal();

  final LocalAuthentication _localAuth = LocalAuthentication();

  bool _enabled = false;
  bool _unlocked = true;
  bool _loaded = false;
  bool _authenticating = false;
  bool _backgroundedDuringAuth = false;

  bool get enabled => _enabled;
  bool get isLocked => _enabled && !_unlocked;

  /// Reads the persisted preference once. Safe to call from every entry.
  Future<void> load() async {
    if (_loaded) return;
    try {
      final prefs = await SharedPreferences.getInstance();
      _enabled = prefs.getBool(enabledKey) ?? false;
    } catch (_) {
      // Storage unavailable (test host / corrupted prefs): the lock cannot
      // be enforced, so default to unlocked rather than bricking the app.
      _enabled = false;
    }
    // Cold start with the lock enabled begins locked.
    _unlocked = !_enabled;
    _loaded = true;
  }

  /// Enables/disables the lock. Returns false when enabling was refused
  /// because the device has no biometrics and no device credential.
  Future<bool> setEnabled(bool value) async {
    if (value) {
      if (!await canAuthenticate()) return false;
      // Capability checks can pass on devices with no enrolled credential -
      // prove a prompt actually succeeds before committing, otherwise the
      // user could be locked out of their own app.
      if (!await _runAuth('Confirm app lock')) return false;
    }
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(enabledKey, value);
    _enabled = value;
    // Do not lock immediately while the user is still in Settings.
    _unlocked = true;
    return true;
  }

  Future<bool> canAuthenticate() async {
    try {
      final canCheckBiometrics = await _localAuth.canCheckBiometrics;
      final deviceSupported = await _localAuth.isDeviceSupported();
      return canCheckBiometrics || deviceSupported;
    } catch (_) {
      // PlatformException on real devices; MissingPluginException in
      // unit tests / unsupported hosts. Either way: not available.
      return false;
    }
  }

  /// Biometrics enrolled on this device (face, fingerprint, iris). Empty
  /// when none are, in which case the device PIN remains the fallback.
  Future<List<BiometricType>> availableBiometrics() async {
    try {
      return await _localAuth.getAvailableBiometrics();
    } catch (_) {
      return const [];
    }
  }

  /// Human label for the unlock method the lock screen should advertise.
  /// Pure so it is unit-testable without any platform channel.
  static String methodLabelFor(List<BiometricType> available) {
    final usable = available
        .where(
          (t) =>
              t == BiometricType.face ||
              t == BiometricType.fingerprint ||
              t == BiometricType.iris,
        )
        .toSet();
    if (usable.length > 1) return 'biometric';
    if (usable.contains(BiometricType.face)) return 'face';
    if (usable.contains(BiometricType.fingerprint)) return 'fingerprint';
    if (usable.contains(BiometricType.iris)) return 'iris';
    return 'device PIN';
  }

  /// Locks the app. Called when it moves to the background.
  void lock() {
    if (!_enabled) return;
    if (_authenticating) {
      // A prompt is in flight: remember that the app went away so the
      // unlock result does not bypass the lock on return.
      _backgroundedDuringAuth = true;
      return;
    }
    _unlocked = false;
  }

  /// Clears in-memory state between unit tests (the service is a
  /// singleton, so tests need an explicit reset).
  @visibleForTesting
  void resetForTests() {
    _enabled = false;
    _unlocked = true;
    _loaded = false;
    _authenticating = false;
    _backgroundedDuringAuth = false;
  }

  /// Runs one platform auth prompt (biometrics first, device PIN as the
  /// fallback). Shared by unlock and by enabling the lock.
  Future<bool> _runAuth(String reason) async {
    if (_authenticating) return false;
    _authenticating = true;
    try {
      return await _localAuth
          .authenticate(
            localizedReason: reason,
            biometricOnly: false,
            // Keeps the prompt alive across the activity pause it causes.
            persistAcrossBackgrounding: true,
          )
          // A hung platform prompt must never leave the user stuck on
          // "Waiting…" forever.
          .timeout(const Duration(minutes: 2), onTimeout: () => false);
    } catch (_) {
      // PlatformException on real devices; MissingPluginException when the
      // auth plugin is absent. A failed unlock must never crash the app.
      return false;
    } finally {
      _authenticating = false;
    }
  }

  /// Shows the platform auth prompt (biometrics first, device PIN as the
  /// fallback). Returns true when the app is unlocked.
  Future<bool> unlock() async {
    if (!_enabled) {
      _unlocked = true;
      return true;
    }
    final ok = await _runAuth('Unlock APS Dream Home');
    if (ok) {
      _unlocked = true;
      // If the app went to the background while the prompt was open, do
      // not let the successful prompt bypass the lock on return.
      if (_backgroundedDuringAuth) {
        _backgroundedDuringAuth = false;
        _unlocked = false;
      }
    }
    return ok;
  }
}
