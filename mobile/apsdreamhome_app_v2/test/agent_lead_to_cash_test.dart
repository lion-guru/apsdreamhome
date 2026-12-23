import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/agent/agent_lead_to_cash_page.dart';

class FakeLeadToCashApi extends LeadToCashApi {
  Map<String, dynamic> response = {
    'success': true,
    'data': {'funnel': {}, 'timing': {}, 'stuck': []},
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
  testWidgets('renders the funnel, timing and stuck leads', (tester) async {
    final fake = FakeLeadToCashApi()
      ..response = {
        'success': true,
        'data': {
          'funnel': {
            'leads_total': 20,
            'leads_with_visit': 8,
            'leads_converted': 2,
          },
          'timing': {
            'avg_days_to_visit': 4.5,
            'visit_sample': 8,
            'avg_days_to_convert': 12.0,
            'convert_sample': 2,
          },
          'stuck': [
            {
              'id': 990,
              'name': 'Ramesh Kumar',
              'phone': '9876510002',
              'status': 'follow_up',
              'age_days': 45,
            },
          ],
        },
      };
    await tester.pumpWidget(
        MaterialApp(home: AgentLeadToCashPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('20'), findsOneWidget); // leads
    expect(find.text('8'), findsOneWidget); // visits
    expect(find.text('2'), findsOneWidget); // converted
    expect(find.text('40%'), findsOneWidget); // visit rate
    expect(find.text('4.5 din (n=8)'), findsOneWidget);
    expect(find.text('Ramesh Kumar'), findsOneWidget);
    expect(find.text('45 din'), findsOneWidget);
  });

  testWidgets('no stuck leads shows the honest line', (tester) async {
    final fake = FakeLeadToCashApi();
    await tester.pumpWidget(
        MaterialApp(home: AgentLeadToCashPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.text('Koi stuck lead nahi hai.'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeLeadToCashApi()..error = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: AgentLeadToCashPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.textContaining('Error:'), findsOneWidget);
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(fake.calls, 2);
  });
}
