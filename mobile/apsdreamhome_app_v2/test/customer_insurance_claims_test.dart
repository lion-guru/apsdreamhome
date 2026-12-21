import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_insurance_claims_page.dart';

class FakeInsuranceApi extends InsuranceClaimsApi {
  Map<String, dynamic> response = {
    'success': true,
    'data': {'policies': [], 'claims': []},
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
    return {'success': true, 'message': 'Claim filed'};
  }
}

Map<String, dynamic> _policy() => {
      'id': 4,
      'policy_number': 'POL-123',
      'plan_name': 'Home Shield',
      'status': 'active',
      'start_date': '2026-01-01',
      'end_date': '2027-01-01',
      'sum_insured': 2000000,
    };

void main() {
  testWidgets('renders policies and claims', (tester) async {
    final fake = FakeInsuranceApi()
      ..response = {
        'success': true,
        'data': {
          'policies': [_policy()],
          'claims': [
            {
              'id': 9,
              'claim_type': 'fire',
              'policy_number': 'POL-123',
              'incident_date': '2026-12-01',
              'estimated_loss': 50000,
              'payout_amount': 0,
              'status': 'pending',
              'admin_notes': 'Documents asked',
              'created_at': '2026-12-02 10:00:00',
            },
          ],
        },
      };
    await tester.pumpWidget(
        MaterialApp(home: CustomerInsuranceClaimsPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('POL-123'), findsWidgets);
    expect(find.text('Home Shield · 2026-01-01 - 2027-01-01'), findsOneWidget);
    // Claims live below the fold in the lazy ListView - scroll them into view.
    await tester.dragUntilVisible(find.text('Fire · POL-123'),
        find.byType(ListView).first, const Offset(0, -200));
    expect(find.text('Fire · POL-123'), findsOneWidget);
    await tester.dragUntilVisible(find.textContaining('Documents asked'),
        find.byType(ListView).first, const Offset(0, -200));
    expect(find.textContaining('Documents asked'), findsOneWidget);
  });

  testWidgets('a complete claim form posts the payload', (tester) async {
    final fake = FakeInsuranceApi()
      ..response = {
        'success': true,
        'data': {
          'policies': [_policy()],
          'claims': [],
        },
      };
    await tester.pumpWidget(
        MaterialApp(home: CustomerInsuranceClaimsPage(api: fake)));
    await tester.pumpAndSettle();

    // Select the policy.
    await tester.tap(find.byType(DropdownButtonFormField<int>));
    await tester.pumpAndSettle();
    await tester.tap(find.textContaining('POL-123').last);
    await tester.pumpAndSettle();

    // Pick the incident date (today is the default in the picker).
    await tester.tap(find.text('Date chunein'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('OK'));
    await tester.pumpAndSettle();

    await tester.enterText(
        find.widgetWithText(TextField, 'Estimated loss (₹, optional)'), '25000');
    await tester.enterText(
        find.widgetWithText(TextField, 'What happened?'), 'Kitchen fire');
    await tester.tap(find.text('File claim'));
    await tester.pumpAndSettle();

    expect(fake.submitted, hasLength(1));
    expect(fake.submitted.single['policy_id'], 4);
    expect(fake.submitted.single['claim_type'], 'damage');
    expect(fake.submitted.single['estimated_loss'], 25000.0);
    expect(fake.submitted.single['description'], 'Kitchen fire');
  });

  testWidgets('incomplete form is rejected before the API call',
      (tester) async {
    final fake = FakeInsuranceApi()
      ..response = {
        'success': true,
        'data': {
          'policies': [_policy()],
          'claims': [],
        },
      };
    await tester.pumpWidget(
        MaterialApp(home: CustomerInsuranceClaimsPage(api: fake)));
    await tester.pumpAndSettle();

    await tester.tap(find.text('File claim'));
    await tester.pump();

    expect(fake.submitted, isEmpty);
    expect(find.textContaining('zaroori hain'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeInsuranceApi()..error = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: CustomerInsuranceClaimsPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('Error:'), findsOneWidget);
    expect(find.text('Retry'), findsOneWidget);
  });
}
