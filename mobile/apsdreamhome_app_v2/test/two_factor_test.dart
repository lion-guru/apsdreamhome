import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/common/two_factor_page.dart';

class FakeTwoFactorApi extends TwoFactorApi {
  Map<String, dynamic> statusResponse = {
    'success': true,
    'data': {
      'enabled': false,
      'secret': 'ABCDEFGHIJKLMNOP',
      'provisioning_uri': 'otpauth://totp/APS:test',
      'backup_codes': {'total': 0, 'used': 0},
    },
  };
  Map<String, dynamic> enableResponse = {
    'success': true,
    'backup_codes': ['AAA11111', 'BBB22222'],
  };
  Map<String, dynamic> disableResponse = {'success': true};
  Map<String, dynamic> backupResponse = {
    'success': true,
    'data': {
      'codes': ['CCC33333'],
      'used': <String>[],
    },
  };
  Object? error;
  final List<(String, String)> enables = [];
  final List<String> disables = [];

  @override
  Future<Map<String, dynamic>> status() async {
    if (error != null) throw error!;
    return statusResponse;
  }

  @override
  Future<Map<String, dynamic>> enable(String secret, String otp) async {
    enables.add((secret, otp));
    return enableResponse;
  }

  @override
  Future<Map<String, dynamic>> disable(String otp) async {
    disables.add(otp);
    return disableResponse;
  }

  @override
  Future<Map<String, dynamic>> backupCodes() async => backupResponse;
}

void main() {
  testWidgets('disabled state shows the setup secret and enable button',
      (tester) async {
    final fake = FakeTwoFactorApi();
    await tester.pumpWidget(MaterialApp(home: TwoFactorPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('ABCDEFGHIJKLMNOP'), findsOneWidget);
    expect(find.text('Copy otpauth link'), findsOneWidget);
    expect(find.text('Enable 2FA'), findsOneWidget);
    expect(find.text('Disable 2FA'), findsNothing);
  });

  testWidgets('enabling posts secret + OTP and shows backup codes once',
      (tester) async {
    final fake = FakeTwoFactorApi();
    await tester.pumpWidget(MaterialApp(home: TwoFactorPage(api: fake)));
    await tester.pumpAndSettle();

    await tester.enterText(find.byType(TextField), '123456');
    await tester.tap(find.text('Enable 2FA'));
    await tester.pumpAndSettle();

    expect(fake.enables, [('ABCDEFGHIJKLMNOP', '123456')]);
    expect(find.text('Backup codes'), findsOneWidget);
    expect(
      find.byWidgetPredicate((w) =>
          w is SelectableText && (w.data ?? '').contains('AAA11111')),
      findsOneWidget,
    );
  });

  testWidgets('a short OTP is rejected before any API call', (tester) async {
    final fake = FakeTwoFactorApi();
    await tester.pumpWidget(MaterialApp(home: TwoFactorPage(api: fake)));
    await tester.pumpAndSettle();

    await tester.enterText(find.byType(TextField), '12');
    await tester.tap(find.text('Enable 2FA'));
    await tester.pump();

    expect(fake.enables, isEmpty);
    expect(find.text('6-digit code daalein'), findsOneWidget);
  });

  testWidgets('enabled state offers backup codes and disable', (tester) async {
    final fake = FakeTwoFactorApi()
      ..statusResponse = {
        'success': true,
        'data': {'enabled': true, 'backup_codes': {'total': 8, 'used': 1}},
      };
    await tester.pumpWidget(MaterialApp(home: TwoFactorPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('Disable 2FA'), findsOneWidget);
    await tester.tap(find.text('Backup codes dekhein'));
    await tester.pumpAndSettle();
    expect(find.text('Backup codes'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeTwoFactorApi()..error = Exception('offline');
    await tester.pumpWidget(MaterialApp(home: TwoFactorPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.textContaining('Error:'), findsOneWidget);
    expect(find.text('Retry'), findsOneWidget);
  });
}
