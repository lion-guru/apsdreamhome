import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_commission_disputes_page.dart';

class FakeDisputesApi extends CommissionDisputesApi {
  Map<String, dynamic> response = {
    'success': true,
    'data': {'disputes': [], 'timeline': []},
  };
  Object? error;
  final List<Map<String, dynamic>> raised = [];

  @override
  Future<Map<String, dynamic>> load() async {
    if (error != null) throw error!;
    return response;
  }

  @override
  Future<Map<String, dynamic>> raise(Map<String, dynamic> data) async {
    raised.add(data);
    return {'success': true, 'message': 'Dispute raise ho gaya'};
  }
}

void main() {
  testWidgets('renders disputes with status and resolution', (tester) async {
    final fake = FakeDisputesApi()
      ..response = {
        'success': true,
        'data': {
          'disputes': [
            {
              'id': 1,
              'title': 'Missing commission',
              'description': 'Booking 12 ka commission nahi aaya',
              'amount_claimed': 25000,
              'status': 'resolved',
              'resolution_note': 'Credited on 18 Dec',
              'created_at': '2026-12-15 10:00:00',
            },
            {
              'id': 2,
              'title': 'Wrong rate',
              'status': 'open',
              'created_at': '2026-12-17 09:00:00',
            },
          ],
          'timeline': [],
        },
      };
    await tester.pumpWidget(
        MaterialApp(home: AssociateCommissionDisputesPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('Missing commission'), findsOneWidget);
    expect(find.text('RESOLVED'), findsOneWidget);
    expect(find.text('OPEN'), findsOneWidget);
    expect(find.textContaining('Resolution: Credited on 18 Dec'), findsOneWidget);
    expect(find.text('₹25000 claimed'), findsOneWidget);
  });

  testWidgets('raising a dispute validates and posts the payload',
      (tester) async {
    final fake = FakeDisputesApi();
    await tester.pumpWidget(
        MaterialApp(home: AssociateCommissionDisputesPage(api: fake)));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Raise dispute'));
    await tester.pumpAndSettle();

    // Empty submit is blocked client-side.
    await tester.tap(find.text('Submit dispute'));
    await tester.pumpAndSettle();
    expect(fake.raised, isEmpty);

    await tester.enterText(
        find.widgetWithText(TextField, 'Title *'), 'Wrong commission');
    await tester.enterText(
        find.widgetWithText(TextField, 'Description *'), 'Details here');
    await tester.enterText(
        find.widgetWithText(TextField, 'Amount claimed (₹, optional)'), '5000');
    await tester.tap(find.text('Submit dispute'));
    await tester.pumpAndSettle();

    expect(fake.raised, hasLength(1));
    expect(fake.raised.single['title'], 'Wrong commission');
    expect(fake.raised.single['amount_claimed'], 5000.0);
  });

  testWidgets('empty state is honest', (tester) async {
    final fake = FakeDisputesApi();
    await tester.pumpWidget(
        MaterialApp(home: AssociateCommissionDisputesPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('Koi commission dispute nahi hai'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeDisputesApi()..error = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: AssociateCommissionDisputesPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('Error:'), findsOneWidget);
    expect(find.text('Retry'), findsOneWidget);
  });
}
