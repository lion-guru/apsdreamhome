import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';

/// Screenshot / screen-recording protection for sensitive screens.
/// Android sets FLAG_SECURE; other platforms no-op.
///
/// Reference-counted: nested [SecureScreen] widgets must not clear the flag
/// when an inner one unmounts while an outer one is still active.
class SecureScreenService {
  static const MethodChannel channel =
      MethodChannel('apsdreamhome/secure_screen');

  static int _depth = 0;

  static Future<void> acquire() async {
    _depth++;
    if (_depth == 1) await _apply(true);
  }

  static Future<void> release() async {
    if (_depth == 0) return;
    _depth--;
    if (_depth == 0) await _apply(false);
  }

  @visibleForTesting
  static void resetForTests() {
    _depth = 0;
  }

  static Future<void> _apply(bool secure) async {
    if (defaultTargetPlatform != TargetPlatform.android) return;
    try {
      await channel.invokeMethod('setSecure', {'secure': secure});
    } on MissingPluginException {
      // Not hosted by MainActivity (tests / other shells) - silent.
    } on PlatformException {
      // Protection is best-effort; never break the screen.
    }
  }
}
