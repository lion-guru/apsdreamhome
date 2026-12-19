import 'package:flutter_test/flutter_test.dart';
import 'package:local_auth/local_auth.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:apsdreamhome_app_v2/core/services/app_lock_service.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() => AppLockService().resetForTests());

  test('disabled by default: app is never locked', () async {
    SharedPreferences.setMockInitialValues({});
    final service = AppLockService();
    await service.load();
    expect(service.enabled, isFalse);
    expect(service.isLocked, isFalse);
  });

  test('enabled preference locks on cold start', () async {
    SharedPreferences.setMockInitialValues({
      AppLockService.enabledKey: true,
    });
    final service = AppLockService();
    await service.load();
    expect(service.enabled, isTrue);
    expect(service.isLocked, isTrue);
  });

  test('lock() keeps a disabled app unlocked', () async {
    SharedPreferences.setMockInitialValues({});
    final service = AppLockService();
    await service.load();
    service.lock();
    expect(service.isLocked, isFalse);
  });

  test('setEnabled refuses when the device has no biometrics/PIN', () async {
    SharedPreferences.setMockInitialValues({});
    final service = AppLockService();
    await service.load();
    // No auth plugin in the test host -> availability check is false,
    // so enabling must be refused instead of pretending to protect.
    final enabled = await service.setEnabled(true);
    expect(enabled, isFalse);
    expect(service.enabled, isFalse);
  });

  test('methodLabelFor names the unlocked method honestly', () {
    expect(AppLockService.methodLabelFor([]), 'device PIN');
    expect(AppLockService.methodLabelFor([BiometricType.face]), 'face');
    expect(
      AppLockService.methodLabelFor([BiometricType.fingerprint]),
      'fingerprint',
    );
    expect(AppLockService.methodLabelFor([BiometricType.iris]), 'iris');
    expect(
      AppLockService.methodLabelFor(
        [BiometricType.face, BiometricType.fingerprint],
      ),
      'biometric',
    );
  });
}
