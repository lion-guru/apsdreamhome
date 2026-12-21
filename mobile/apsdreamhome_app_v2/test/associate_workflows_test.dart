import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_workflows_page.dart';

class FakeWorkflowsApi extends WorkflowsApi {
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
  testWidgets('renders rules with trigger, action and state', (tester) async {
    final fake = FakeWorkflowsApi()
      ..response = {
        'success': true,
        'data': [
          {
            'id': 1,
            'name': 'New lead auto-assign',
            'trigger': 'lead_created',
            'action': 'assign_to_me',
            'is_active': 1,
            'created_at': '2026-12-10 10:00:00',
          },
          {
            'id': 2,
            'name': 'Payment reminder',
            'trigger': 'emi_due',
            'action': 'send_sms',
            'is_active': 0,
            'created_at': '2026-12-11 10:00:00',
          },
        ],
      };
    await tester.pumpWidget(
        MaterialApp(home: AssociateWorkflowsPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('New lead auto-assign'), findsOneWidget);
    expect(find.text('lead_created → assign_to_me'), findsOneWidget);
    expect(find.text('ACTIVE'), findsOneWidget);
    expect(find.text('PAUSED'), findsOneWidget);
  });

  testWidgets('empty state points at the web builder', (tester) async {
    final fake = FakeWorkflowsApi();
    await tester.pumpWidget(
        MaterialApp(home: AssociateWorkflowsPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('web builder'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeWorkflowsApi()..error = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: AssociateWorkflowsPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('Error:'), findsOneWidget);
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(fake.calls, 2);
  });
}
