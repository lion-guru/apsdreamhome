import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/customer/prepayment_calculator_page.dart';

class FakePrepayApi extends PrepayApi {
  Map<String, dynamic> response = {
    'success': true,
    'data': {
      'interest_saved': 250000,
      'months_saved': 14,
      'new_balance': 1750000,
      'old_tenure_months': 60,
      'new_tenure_months': 46,
      'headline': 'Prepaying saves interest',
    },
  };
  Map<String, dynamic>? lastPayload;

  @override
  Future<Map<String, dynamic>> simulate(Map<String, dynamic> payload) async {
    lastPayload = payload;
    return response;
  }
}

void main() {
  testWidgets('calculates and renders the savings estimate', (tester) async {
    final fake = FakePrepayApi();
    await tester.pumpWidget(
        MaterialApp(home: PrepaymentCalculatorPage(api: fake)));

    final fields = find.byType(TextField);
    await tester.enterText(fields.at(0), '2000000');
    await tester.enterText(fields.at(1), '35000');
    await tester.enterText(fields.at(2), '8.5');
    await tester.enterText(fields.at(3), '500000');
    await tester.tap(find.text('Calculate savings'));
    await tester.pumpAndSettle();

    expect(fake.lastPayload?['balance_remaining'], 2000000.0);
    expect(fake.lastPayload?['annual_rate'], 8.5);
    expect(find.text('Prepaying saves interest'), findsOneWidget);
    expect(find.text('₹2.50 L'), findsOneWidget);
    expect(find.text('14 months'), findsOneWidget);
    expect(find.textContaining('sirf estimate'), findsOneWidget);
  });

  testWidgets('missing numbers shows an error and never calls the API',
      (tester) async {
    final fake = FakePrepayApi();
    await tester.pumpWidget(
        MaterialApp(home: PrepaymentCalculatorPage(api: fake)));

    await tester.enterText(find.byType(TextField).first, '1000');
    await tester.tap(find.text('Calculate savings'));
    await tester.pump();

    expect(fake.lastPayload, isNull);
    expect(find.text('Sabhi numbers bharein (valid)'), findsOneWidget);
  });
}
