import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_booking_detail_page.dart';

class FakeBookingDetailApi extends BookingDetailApi {
  Map<String, dynamic>? row;
  Object? error;
  int calls = 0;

  @override
  Future<Map<String, dynamic>> load(int id) async {
    calls++;
    if (error != null) throw error!;
    return row ?? <String, dynamic>{};
  }
}

void main() {
  testWidgets('renders booking facts, money and links', (tester) async {
    final fake = FakeBookingDetailApi()
      ..row = {
        'id': 12,
        'booking_number': 'BK-2026-1',
        'status': 'confirmed',
        'property_title': 'Plot A-39',
        'customer_name': 'Customer One',
        'booking_date': '2026-12-01',
        'booking_amount': 100000,
        'total_amount': 1500000,
        'amount': 500000,
        'payment_status': 'partial',
        'registry_status': 'pending',
      };
    await tester.pumpWidget(MaterialApp(
      home: CustomerBookingDetailPage(bookingId: 12, api: fake),
    ));
    await tester.pumpAndSettle();

    expect(find.text('BK-2026-1'), findsOneWidget);
    expect(find.text('CONFIRMED'), findsOneWidget);
    expect(find.text('Plot A-39'), findsOneWidget);
    expect(find.text('₹15.00 L'), findsOneWidget);
    expect(find.text('₹5.00 L'), findsOneWidget);
    expect(find.text('Registry & possession'), findsOneWidget);

    // Links live below the fold - scroll each into view.
    for (final label in const [
      'EMI schedule / Pay',
      'Registry timeline',
      'Passbook',
    ]) {
      await tester.scrollUntilVisible(find.text(label), 250);
      expect(find.text(label), findsOneWidget);
    }
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeBookingDetailApi()..error = Exception('offline');
    await tester.pumpWidget(MaterialApp(
      home: CustomerBookingDetailPage(bookingId: 12, api: fake),
    ));
    await tester.pumpAndSettle();

    expect(find.textContaining('Error:'), findsOneWidget);
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(fake.calls, 2);
  });
}
