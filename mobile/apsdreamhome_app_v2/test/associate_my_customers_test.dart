import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_my_customers_page.dart';

class FakeCustomersApi extends AssociateCustomersApi {
  Map<String, dynamic> response = {'success': true, 'data': []};
  Object? error;
  int calls = 0;

  @override
  Future<Map<String, dynamic>> list() async {
    calls++;
    if (error != null) throw error!;
    return response;
  }
}

void main() {
  testWidgets('renders customers with booking counts', (tester) async {
    final fake = FakeCustomersApi()
      ..response = {
        'success': true,
        'data': [
          {
            'id': 5,
            'name': 'Ramesh Buyer',
            'phone': '9876510001',
            'city': 'Gorakhpur',
            'booking_count': 2,
          },
          {
            'id': 6,
            'name': 'Kavita Joshi',
            'phone': '9876510002',
            'city': 'Lucknow',
            'booking_count': 0,
          },
        ],
      };
    await tester.pumpWidget(
        MaterialApp(home: AssociateMyCustomersPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('Ramesh Buyer'), findsOneWidget);
    expect(find.text('Kavita Joshi'), findsOneWidget);
    expect(find.text('2 bookings'), findsOneWidget);
    expect(find.text('0 bookings'), findsOneWidget);
  });

  testWidgets('tapping a customer opens the detail sheet', (tester) async {
    final fake = FakeCustomersApi()
      ..response = {
        'success': true,
        'data': [
          {'id': 5, 'name': 'Ramesh Buyer', 'phone': '9876510001', 'booking_count': 1},
        ],
      };
    await tester.pumpWidget(
        MaterialApp(home: AssociateMyCustomersPage(api: fake)));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Ramesh Buyer'));
    await tester.pumpAndSettle();

    expect(find.text('Bookings dekhein'), findsOneWidget);
    expect(find.text('9876510001'), findsWidgets);
  });

  testWidgets('empty state is honest', (tester) async {
    final fake = FakeCustomersApi();
    await tester.pumpWidget(
        MaterialApp(home: AssociateMyCustomersPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('koi customer aapke code se juda nahi'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeCustomersApi()..error = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: AssociateMyCustomersPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.textContaining('Error:'), findsOneWidget);
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(fake.calls, 2);
  });
}
