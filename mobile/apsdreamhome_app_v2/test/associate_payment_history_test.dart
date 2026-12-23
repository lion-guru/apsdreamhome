import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_payment_history_page.dart';

class FakeReceiptsApi extends AssociateReceiptsApi {
  Map<String, dynamic> response = {
    'success': true,
    'data': {'receipts': [], 'total': 0},
  };
  Object? error;
  int calls = 0;

  @override
  Future<Map<String, dynamic>> load() async {
    calls++;
    if (error != null) throw error!;
    return response;
  }
}

void main() {
  testWidgets('renders the total and receipt cards', (tester) async {
    final fake = FakeReceiptsApi()
      ..response = {
        'success': true,
        'data': {
          'total': 250000,
          'receipts': [
            {
              'id': 1,
              'receipt_number': 'RCPT-1',
              'receipt_date': '2026-12-15',
              'amount': 250000,
              'payment_mode': 'upi',
              'status': 'completed',
              'booking_number': 'BK-9',
              'customer_name': 'Ramesh Buyer',
              'property_title': 'Braj Radha Nagri - Plot #A-39',
            },
          ],
        },
      };
    await tester.pumpWidget(
        MaterialApp(home: AssociatePaymentHistoryPage(api: fake)));
    await tester.pumpAndSettle();

    // Header total + the single receipt amount are both ₹2.50 L.
    expect(find.text('₹2.50 L'), findsNWidgets(2));
    expect(find.text('Braj Radha Nagri - Plot #A-39'), findsOneWidget);
    expect(find.textContaining('Booking BK-9'), findsOneWidget);
    expect(find.text('COMPLETED'), findsOneWidget);
  });

  testWidgets('empty state is honest', (tester) async {
    final fake = FakeReceiptsApi();
    await tester.pumpWidget(
        MaterialApp(home: AssociatePaymentHistoryPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('koi payment receipt nahi'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeReceiptsApi()..error = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: AssociatePaymentHistoryPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.textContaining('Error:'), findsOneWidget);
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(fake.calls, 2);
  });
}
