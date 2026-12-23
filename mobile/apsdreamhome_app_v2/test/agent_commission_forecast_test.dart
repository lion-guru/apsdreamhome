import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/agent/agent_commission_forecast_page.dart';

class FakeForecastApi extends CommissionForecastApi {
  Map<String, dynamic> response = {
    'success': true,
    'data': {'commissions': [], 'total_earned': 0, 'projection': {}},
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
  testWidgets('renders total, an honest projection and the ledger',
      (tester) async {
    final fake = FakeForecastApi()
      ..response = {
        'success': true,
        'data': {
          'total_earned': 125000,
          'projection': {
            'month_count': 2,
            'month_earned': 50000,
            'avg_per_row': 25000,
            'two_more_est': 50000,
          },
          'commissions': [
            {
              'id': 1,
              'commission_type': 'direct',
              'amount': 25000,
              'status': 'approved',
              'level': 1,
              'period': '2026-12',
              'created_at': '2026-12-10 10:00:00',
            },
          ],
        },
      };
    await tester.pumpWidget(
        MaterialApp(home: AgentCommissionForecastPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('₹1.25 L'), findsOneWidget); // total earned
    expect(find.text('Month Projection (ESTIMATE)'), findsOneWidget);
    expect(find.textContaining('avg ₹25000 per row'), findsOneWidget);
    expect(find.textContaining('guaranteed nahi'), findsOneWidget);
    expect(find.text('direct · L1'), findsOneWidget);
    expect(find.text('APPROVED'), findsOneWidget);
  });

  testWidgets('no approved rows shows the honest projection message',
      (tester) async {
    final fake = FakeForecastApi();
    await tester.pumpWidget(
        MaterialApp(home: AgentCommissionForecastPage(api: fake)));
    await tester.pumpAndSettle();

    expect(
        find.textContaining('projection available nahi'), findsOneWidget);
    expect(find.textContaining('Koi commission entry nahi'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeForecastApi()..error = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: AgentCommissionForecastPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.textContaining('Error:'), findsOneWidget);
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(fake.calls, 2);
  });
}
