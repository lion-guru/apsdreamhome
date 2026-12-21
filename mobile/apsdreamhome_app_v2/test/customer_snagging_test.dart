import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_snagging_page.dart';

class FakeSnaggingApi extends SnaggingApi {
  Map<String, dynamic> response = {
    'success': true,
    'data': {'bookings': [], 'reports': []},
  };
  Object? error;
  final List<Map<String, dynamic>> submitted = [];

  @override
  Future<Map<String, dynamic>> load() async {
    if (error != null) throw error!;
    return response;
  }

  @override
  Future<Map<String, dynamic>> submit(Map<String, dynamic> data) async {
    submitted.add(data);
    return {'success': true, 'message': 'Defect report submit ho gaya'};
  }
}

void main() {
  testWidgets('renders bookings and my reports', (tester) async {
    final fake = FakeSnaggingApi()
      ..response = {
        'success': true,
        'data': {
          'bookings': [
            {
              'id': 1,
              'booking_number': 'BK-1',
              'colony_name': 'Braj Radha Nagri',
              'plot_number': 'A-39',
            },
          ],
          'reports': [
            {
              'id': 5,
              'defect_type': 'Leakage',
              'description': 'Bathroom leak',
              'severity': 'high',
              'status': 'open',
              'assigned_vendor_name': 'Fixer Co',
              'created_at': '2026-12-18 10:00:00',
            },
          ],
        },
      };
    await tester.pumpWidget(
        MaterialApp(home: CustomerSnaggingPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('Leakage'), findsOneWidget);
    expect(find.text('HIGH'), findsOneWidget);
    expect(find.textContaining('Fixer Co'), findsOneWidget);
    expect(find.byType(DropdownButtonFormField<int>), findsOneWidget);
  });

  testWidgets('submitting without a booking is blocked', (tester) async {
    final fake = FakeSnaggingApi()
      ..response = {
        'success': true,
        'data': {
          'bookings': [
            {'id': 1, 'booking_number': 'BK-1'},
          ],
          'reports': [],
        },
      };
    await tester.pumpWidget(
        MaterialApp(home: CustomerSnaggingPage(api: fake)));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Submit defect report'));
    await tester.pump();

    expect(fake.submitted, isEmpty);
    expect(find.textContaining('zaroori hain'), findsOneWidget);
  });

  testWidgets('a filled form posts the payload', (tester) async {
    final fake = FakeSnaggingApi()
      ..response = {
        'success': true,
        'data': {
          'bookings': [
            {'id': 1, 'booking_number': 'BK-1', 'colony_name': 'Braj'},
          ],
          'reports': [],
        },
      };
    await tester.pumpWidget(
        MaterialApp(home: CustomerSnaggingPage(api: fake)));
    await tester.pumpAndSettle();

    await tester.tap(find.byType(DropdownButtonFormField<int>));
    await tester.pumpAndSettle();
    await tester.tap(find.textContaining('BK-1').last);
    await tester.pumpAndSettle();

    await tester.enterText(
        find.widgetWithText(TextField, 'Defect type (e.g. leakage, crack)'),
        'Leakage');
    await tester.enterText(
        find.widgetWithText(TextField, 'Description'), 'Bathroom leak');
    await tester.tap(find.text('Submit defect report'));
    await tester.pumpAndSettle();

    expect(fake.submitted, hasLength(1));
    expect(fake.submitted.single['booking_id'], 1);
    expect(fake.submitted.single['defect_type'], 'Leakage');
    expect(fake.submitted.single['severity'], 'medium');
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeSnaggingApi()..error = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: CustomerSnaggingPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('Error:'), findsOneWidget);
    expect(find.text('Retry'), findsOneWidget);
  });
}
