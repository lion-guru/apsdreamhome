import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_dues_page.dart';

/// Injectable fake for both due sheets - no network in widget tests.
class FakeDuesApi extends CustomerDuesApi {
  Map<String, dynamic> taxResponse = {
    'success': true,
    'data': <String, dynamic>{},
  };
  Map<String, dynamic> societyResponse = {
    'success': true,
    'data': <String, dynamic>{},
  };
  Object? taxError;
  Object? societyError;
  int taxCalls = 0;
  int societyCalls = 0;

  @override
  Future<Map<String, dynamic>> loadTaxDues() async {
    taxCalls++;
    if (taxError != null) throw taxError!;
    return taxResponse;
  }

  @override
  Future<Map<String, dynamic>> loadSocietyDues() async {
    societyCalls++;
    if (societyError != null) throw societyError!;
    return societyResponse;
  }
}

Future<void> pumpPage(WidgetTester tester, FakeDuesApi fake) async {
  await tester.pumpWidget(MaterialApp(home: CustomerDuesPage(api: fake)));
  await tester.pumpAndSettle();
}

void main() {
  test('formatInr groups Indian digits', () {
    expect(formatInr(0), '₹0.00');
    expect(formatInr(999), '₹999.00');
    expect(formatInr(1234567.5), '₹12,34,567.50');
    expect(formatInr(-2500), '-₹2,500.00');
  });

  testWidgets('renders property tax totals, bills and receipts',
      (tester) async {
    final fake = FakeDuesApi()
      ..taxResponse = {
        'success': true,
        'data': {
          'assessments': [
            {
              'id': 7,
              'assessment_year': 2026,
              'plot_number': 'A-101',
              'block': 'A',
              'colony_name': 'Suryoday Colony',
              'total_due': '12000.00',
              'paid_amount': '5000.00',
              'balance_due': '7000.00',
              'status': 'partial',
              'due_date': '2026-12-31',
            },
          ],
          'payments': [
            {
              'id': 3,
              'payment_date': '2026-11-02',
              'payment_mode': 'upi',
              'total_paid': '5000.00',
              'receipt_number': 'RCPT-9',
              'status': 'verified',
              'colony_name': 'Suryoday Colony',
              'plot_number': 'A-101',
            },
          ],
          'totals': {
            'assessed': '12000.00',
            'paid': '5000.00',
            'outstanding': '7000.00',
          },
        },
      };

    await pumpPage(tester, fake);

    expect(find.text('Property Tax'), findsOneWidget);
    expect(find.text('Maintenance'), findsOneWidget);
    expect(find.text('Assessment year 2026'), findsOneWidget);
    expect(find.text('Suryoday Colony • Plot A-101 (A)'), findsOneWidget);
    expect(find.text('₹12,000.00'), findsWidgets);
    expect(find.text('PARTIAL'), findsOneWidget);
    expect(find.textContaining('Due: 2026-12-31'), findsOneWidget);
    expect(find.text('Receipt RCPT-9'), findsOneWidget);
    expect(find.textContaining('payment desk'), findsOneWidget);
  });

  testWidgets('maintenance tab renders society dues and totals',
      (tester) async {
    final fake = FakeDuesApi()
      ..societyResponse = {
        'success': true,
        'data': {
          'dues': [
            {
              'bill_month': '2026-11',
              'bill_year': 2026,
              'total_due': '1500.00',
              'paid_amount': '0.00',
              'status': 'pending',
              'due_date': '2026-11-10',
              'colony_name': 'Suryoday Colony',
            },
          ],
          'totals': {'outstanding': '1500.00', 'paid_total': '300.00'},
        },
      };

    await pumpPage(tester, fake);
    await tester.tap(find.text('Maintenance'));
    await tester.pumpAndSettle();

    expect(find.text('Nov 2026'), findsOneWidget);
    expect(find.text('Suryoday Colony'), findsOneWidget);
    expect(find.text('PENDING'), findsOneWidget);
    expect(find.text('₹1,500.00'), findsWidgets);
    expect(find.text('₹300.00'), findsOneWidget);
  });

  testWidgets('empty states are honest on both tabs', (tester) async {
    final fake = FakeDuesApi()
      ..taxResponse = {
        'success': true,
        'data': {
          'assessments': <dynamic>[],
          'payments': <dynamic>[],
          'totals': <String, dynamic>{},
        },
      }
      ..societyResponse = {
        'success': true,
        'data': {
          'dues': <dynamic>[],
          'totals': <String, dynamic>{},
        },
      };

    await pumpPage(tester, fake);
    expect(find.text('No property tax bills yet'), findsOneWidget);

    await tester.tap(find.text('Maintenance'));
    await tester.pumpAndSettle();
    expect(find.text('No maintenance bills yet'), findsOneWidget);
  });

  testWidgets('tax error state offers retry', (tester) async {
    final fake = FakeDuesApi()..taxError = Exception('offline');

    await pumpPage(tester, fake);

    expect(find.textContaining('Error:'), findsOneWidget);
    expect(fake.taxCalls, 1);

    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(fake.taxCalls, 2);
  });

  testWidgets('maintenance error state offers retry', (tester) async {
    final fake = FakeDuesApi()..societyError = Exception('server down');

    await pumpPage(tester, fake);
    await tester.tap(find.text('Maintenance'));
    await tester.pumpAndSettle();

    expect(find.textContaining('Error:'), findsOneWidget);

    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(fake.societyCalls, 2);
  });

  testWidgets('pull to refresh reloads the sheet', (tester) async {
    final fake = FakeDuesApi();

    await pumpPage(tester, fake);
    expect(fake.taxCalls, 1);

    await tester.fling(find.byType(ListView).first, const Offset(0, 320), 1000);
    await tester.pumpAndSettle();
    expect(fake.taxCalls, 2);
  });
}
