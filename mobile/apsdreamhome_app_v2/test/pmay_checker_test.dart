import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/customer/pmay_checker_page.dart';

void main() {
  group('pmayCategory (same bands as the web checker)', () {
    test('income bands', () {
      expect(pmayCategory(300000), 'EWS (indicative)');
      expect(pmayCategory(300001), 'LIG (indicative)');
      expect(pmayCategory(600000), 'LIG (indicative)');
      expect(pmayCategory(600001), 'MIG (indicative)');
      expect(pmayCategory(900000), 'MIG (indicative)');
      expect(pmayCategory(900001), contains('Above'));
    });
  });

  testWidgets('checking shows the band and the documents', (tester) async {
    await tester.pumpWidget(const MaterialApp(home: PmayCheckerPage()));

    await tester.enterText(find.byType(TextField), '500000');
    await tester.tap(find.text('No'));
    await tester.pump();
    await tester.tap(find.text('Check indicative band'));
    await tester.pumpAndSettle();

    expect(find.text('LIG (indicative)'), findsOneWidget);
    expect(find.text('Documents usually needed'), findsOneWidget);
    expect(find.text('Aadhaar cards of household members'), findsOneWidget);
  });

  testWidgets('missing inputs are rejected', (tester) async {
    await tester.pumpWidget(const MaterialApp(home: PmayCheckerPage()));

    await tester.tap(find.text('Check indicative band'));
    await tester.pump();

    expect(find.textContaining('dono bharein'), findsOneWidget);
    expect(find.text('Documents usually needed'), findsNothing);
  });
}
