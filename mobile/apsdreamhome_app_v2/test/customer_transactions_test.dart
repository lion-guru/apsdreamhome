import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_transactions_page.dart';

class FakeTransactionsApi extends TransactionsApi {
  Map<String, dynamic> response = {'success': true, 'data': []};
  Object? error;
  final List<String> roles = [];

  @override
  Future<Map<String, dynamic>> load({String role = 'all'}) async {
    roles.add(role);
    if (error != null) throw error!;
    return response;
  }
}

void main() {
  testWidgets('renders transactions with amount and status', (tester) async {
    final fake = FakeTransactionsApi()
      ..response = {
        'success': true,
        'data': [
          {
            'id': 7,
            'property_title': 'Plot A-1',
            'amount': 1500000,
            'status': 'completed',
            'created_at': '2026-12-10 10:00:00',
            'property_type': 'plot',
            'my_role': 'buyer',
          },
          {
            'id': 8,
            'amount': 50000,
            'status': 'pending',
            'created_at': '2026-12-11 09:00:00',
          },
        ],
      };
    await tester.pumpWidget(
        MaterialApp(home: CustomerTransactionsPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('Plot A-1'), findsOneWidget);
    expect(find.text('Transaction #8'), findsOneWidget);
    expect(find.text('₹15.00 L'), findsOneWidget);
    expect(find.text('COMPLETED'), findsOneWidget);
    expect(find.text('PENDING'), findsOneWidget);
  });

  testWidgets('role chip refetches with that role', (tester) async {
    final fake = FakeTransactionsApi();
    await tester.pumpWidget(
        MaterialApp(home: CustomerTransactionsPage(api: fake)));
    await tester.pumpAndSettle();
    expect(fake.roles, ['all']);

    await tester.tap(find.text('Buyer'));
    await tester.pumpAndSettle();
    expect(fake.roles, ['all', 'buyer']);
  });

  testWidgets('empty state is honest', (tester) async {
    final fake = FakeTransactionsApi();
    await tester.pumpWidget(
        MaterialApp(home: CustomerTransactionsPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.text('Koi transaction nahi hai.'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeTransactionsApi()..error = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: CustomerTransactionsPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.textContaining('Error:'), findsOneWidget);
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(fake.roles.length, 2);
  });
}
