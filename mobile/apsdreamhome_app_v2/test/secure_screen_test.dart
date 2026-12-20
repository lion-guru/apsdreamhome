import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/core/services/secure_screen_service.dart';
import 'package:apsdreamhome_app_v2/presentation/widgets/secure_screen.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  final calls = <bool>[];

  setUp(() {
    calls.clear();
    SecureScreenService.resetForTests();
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(SecureScreenService.channel, (call) async {
      calls.add((call.arguments as Map)['secure'] as bool);
      return true;
    });
  });

  tearDown(() {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(SecureScreenService.channel, null);
  });

  testWidgets('acquires on mount and releases on unmount', (tester) async {
    await tester.pumpWidget(
      const MaterialApp(home: SecureScreen(child: Text('SENSITIVE'))),
    );
    await tester.pump();
    expect(calls, [true]);

    await tester.pumpWidget(const MaterialApp(home: Text('OTHER')));
    await tester.pump();
    expect(calls, [true, false]);
  }, variant: const TargetPlatformVariant({TargetPlatform.android}));

  testWidgets('nested screens keep protection until the last one unmounts', (
    tester,
  ) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: SecureScreen(child: SecureScreen(child: Text('INNER'))),
      ),
    );
    await tester.pump();
    expect(calls, [true]);

    // Inner unmounts, outer stays: the flag must NOT be cleared.
    await tester.pumpWidget(
      const MaterialApp(home: SecureScreen(child: Text('OUTER'))),
    );
    await tester.pump();
    expect(calls, [true]);

    await tester.pumpWidget(const MaterialApp(home: Text('NONE')));
    await tester.pump();
    expect(calls, [true, false]);
  }, variant: const TargetPlatformVariant({TargetPlatform.android}));
}
