import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_allowances_page.dart';

class FakeAllowancesApi extends AssociateAllowancesApi {
  Map<String, dynamic> response = {
    'success': true,
    'data': {
      'rank': 'BDM',
      'office': <String, dynamic>{},
      'claims': <dynamic>[],
      'site_visits': <dynamic>[],
    },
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
  testWidgets('renders office support, claims and site visits', (tester) async {
    final fake = FakeAllowancesApi()
      ..response = {
        'success': true,
        'data': {
          'rank': 'BDM',
          'office': {
            'label': 'Leadership Office',
            'month_year': 'Dec 2026',
            'allowance_amount': 15000,
            'achieved_volume': 500000,
            'target_volume': 1000000,
            'progress_pct': 50,
            'is_qualified': false,
          },
          'claims': [
            {'amount': 5000, 'status': 'approved', 'created_at': '2026-12-01'},
          ],
          'site_visits': [
            {
              'id': 1,
              'visit_date': '2026-12-10',
              'status': 'completed',
              'already_claimed': 1,
            },
          ],
        },
      };
    await tester.pumpWidget(
        MaterialApp(home: AssociateAllowancesPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('Office Support · Leadership Office'), findsOneWidget);
    expect(find.text('Rank BDM · Dec 2026'), findsOneWidget);
    expect(find.text('₹15000'), findsOneWidget);
    expect(
        find.textContaining('Not qualified yet'), findsOneWidget);
    expect(find.textContaining('claimed'), findsOneWidget); // site visit row
    expect(find.textContaining('approved'), findsOneWidget); // claim row
  });

  testWidgets('empty sections are honest', (tester) async {
    final fake = FakeAllowancesApi();
    await tester.pumpWidget(
        MaterialApp(home: AssociateAllowancesPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.text('Kuch nahi hai.'), findsNWidgets(2));
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeAllowancesApi()..error = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: AssociateAllowancesPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.textContaining('Error:'), findsOneWidget);
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(fake.calls, 2);
  });
}
