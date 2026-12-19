import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:apsdreamhome_app_v2/core/services/app_lock_service.dart';
import 'package:apsdreamhome_app_v2/presentation/widgets/app_lock_gate.dart';

void main() {
  setUp(() => AppLockService().resetForTests());

  testWidgets('shows the lock screen when enabled', (tester) async {
    SharedPreferences.setMockInitialValues({
      AppLockService.enabledKey: true,
    });
    await tester.pumpWidget(
      const MaterialApp(home: AppLockGate(child: Text('SECRET'))),
    );
    // _load() awaits prefs + the biometrics channel; give those microtasks
    // a few frames to resolve before asserting.
    await tester.pump();
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 100));

    expect(find.text('App locked'), findsOneWidget);
    expect(find.text('Unlock'), findsOneWidget);
    // The app content stays behind the overlay, never removed.
    expect(find.text('SECRET'), findsOneWidget);
  });

  testWidgets('shows the app directly when disabled', (tester) async {
    SharedPreferences.setMockInitialValues({});
    await tester.pumpWidget(
      const MaterialApp(home: AppLockGate(child: Text('SECRET'))),
    );
    await tester.pump();
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 100));

    expect(find.text('App locked'), findsNothing);
    expect(find.text('SECRET'), findsOneWidget);
  });
}
