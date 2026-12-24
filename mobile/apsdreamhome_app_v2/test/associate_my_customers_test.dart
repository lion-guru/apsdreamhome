import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_my_customers_page.dart';

class FakeCustomersApi extends AssociateCustomersApi {
  Map<String, dynamic> response = {'success': true, 'data': []};
  Map<String, dynamic> detailResponse = {
    'success': true,
    'data': {'id': 5, 'name': 'Ramesh Buyer', 'phone': '9876510001'},
  };
  Object? error;
  Object? detailError;
  int calls = 0;
  int detailCalls = 0;

  @override
  Future<Map<String, dynamic>> list() async {
    calls++;
    if (error != null) throw error!;
    return response;
  }

  @override
  Future<Map<String, dynamic>> detail(int id) async {
    detailCalls++;
    if (detailError != null) throw detailError!;
    return detailResponse;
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

  testWidgets('detail sheet shows booking e-sign, signed date and nominee',
      (tester) async {
    final fake = FakeCustomersApi()
      ..response = {
        'success': true,
        'data': [
          {'id': 5, 'name': 'Ramesh Buyer', 'phone': '9876510001', 'booking_count': 1},
        ],
      }
      ..detailResponse = {
        'success': true,
        'data': {
          'id': 5,
          'name': 'Ramesh Buyer',
          'phone': '9876510001',
          'city': 'Gorakhpur',
          'bookings': [
            {
              'id': 11,
              'booking_number': 'BK-1001',
              'plot_number': 'A12',
              'colony_name': 'Suryoday Colony',
              'total_plot_value': 500000,
              'paid_amount': 125000,
              'status': 'confirmed',
              'esign_status': 'signed',
              'esign_signed_at': '2026-12-20 10:00:00',
              'nominee_name': 'Sita Buyer',
              'nominee_relation': 'Spouse',
            },
          ],
        },
      };
    await tester.pumpWidget(
        MaterialApp(home: AssociateMyCustomersPage(api: fake)));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Ramesh Buyer'));
    await tester.pumpAndSettle();

    expect(fake.detailCalls, 1);
    expect(find.text('#BK-1001'), findsOneWidget);
    expect(find.textContaining('Suryoday Colony'), findsOneWidget);
    expect(find.textContaining('A12'), findsOneWidget);
    expect(find.textContaining('E-sign: signed'), findsOneWidget);
    expect(find.textContaining('Signed 20 Dec 2026'), findsOneWidget);
    expect(find.textContaining('Nominee: Sita Buyer (Spouse)'), findsOneWidget);
  });

  testWidgets('detail load failure keeps the customer sheet usable',
      (tester) async {
    final fake = FakeCustomersApi()
      ..response = {
        'success': true,
        'data': [
          {'id': 5, 'name': 'Ramesh Buyer', 'phone': '9876510001', 'booking_count': 1},
        ],
      }
      ..detailError = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: AssociateMyCustomersPage(api: fake)));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Ramesh Buyer'));
    await tester.pumpAndSettle();

    expect(find.text('9876510001'), findsWidgets);
    expect(find.textContaining('Customer bookings load nahi hui'), findsOneWidget);
    expect(find.text('Retry'), findsOneWidget);
    expect(find.text('Bookings dekhein'), findsOneWidget);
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
