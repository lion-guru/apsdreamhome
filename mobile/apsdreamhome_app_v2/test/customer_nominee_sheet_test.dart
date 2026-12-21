import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_nominee_sheet_page.dart';

class FakeNomineeApi extends NomineeSheetApi {
  Map<String, dynamic> response = {'success': true, 'data': []};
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
  testWidgets('renders nominee details (masked aadhaar as sent)', (tester) async {
    final fake = FakeNomineeApi()
      ..response = {
        'success': true,
        'data': [
          {
            'id': 12,
            'booking_number': 'TEST-JOURNEY-1',
            'status': 'token_paid',
            'plot_number': 'A-001',
            'colony_name': 'Suryoday Colony',
            'nominee_name': 'Sunita Sharma',
            'nominee_relation': 'Wife',
            'nominee_dob': '1990-05-01',
            'nominee_phone': '9876512345',
            'nominee_aadhaar': 'XXXX XXXX 1234',
            'guardian_name': 'Ramesh Sharma',
          },
        ],
      };
    await tester.pumpWidget(
        MaterialApp(home: CustomerNomineeSheetPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('TEST-JOURNEY-1'), findsOneWidget);
    expect(find.text('Sunita Sharma'), findsOneWidget);
    expect(find.text('Wife'), findsOneWidget);
    expect(find.text('XXXX XXXX 1234'), findsOneWidget);
    expect(find.text('Ramesh Sharma'), findsOneWidget);
  });

  testWidgets('a booking without a nominee points to the legal desk',
      (tester) async {
    final fake = FakeNomineeApi()
      ..response = {
        'success': true,
        'data': [
          {'id': 1, 'booking_number': 'BK-1', 'nominee_name': null},
        ],
      };
    await tester.pumpWidget(
        MaterialApp(home: CustomerNomineeSheetPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('Nominee darj nahi hai'), findsOneWidget);
  });

  testWidgets('empty state is honest', (tester) async {
    final fake = FakeNomineeApi();
    await tester.pumpWidget(
        MaterialApp(home: CustomerNomineeSheetPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.text('Koi plot booking nahi mili.'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeNomineeApi()..error = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: CustomerNomineeSheetPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.textContaining('Error:'), findsOneWidget);
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(fake.calls, 2);
  });
}
