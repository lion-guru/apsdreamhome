import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/core/services/sensitive_action_guard.dart';

void main() {
  test('without biometrics the action is allowed (never lock the user out)', () {
    expect(
      SensitiveActionGuard.shouldAllow(
        biometricsAvailable: false,
        authenticated: false,
      ),
      isTrue,
    );
  });

  test('with biometrics the action needs a successful authentication', () {
    expect(
      SensitiveActionGuard.shouldAllow(
        biometricsAvailable: true,
        authenticated: false,
      ),
      isFalse,
    );
    expect(
      SensitiveActionGuard.shouldAllow(
        biometricsAvailable: true,
        authenticated: true,
      ),
      isTrue,
    );
  });
}
