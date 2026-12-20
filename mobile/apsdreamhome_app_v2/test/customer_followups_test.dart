import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_followups_page.dart';

class FakeFollowUpsApi extends FollowUpsApi {
  Map<String, dynamic> data = {'today': const [], 'overdue': const []};
  Object? loadError;
  final List<(int, String, String)> completed = [];
  int loads = 0;

  @override
  Future<Map<String, dynamic>> load() async {
    loads++;
    if (loadError != null) throw loadError!;
    return data;
  }

  @override
  Future<void> complete(int id, String outcome, String notes) async {
    completed.add((id, outcome, notes));
  }
}

void main() {
  testWidgets('renders overdue and today follow-ups', (tester) async {
    final fake = FakeFollowUpsApi()
      ..data = {
        'overdue': [
          {
            'id': 5,
            'lead_name': 'Ramesh Buyer',
            'lead_phone': '9876510001',
            'scheduled_for': '2026-12-18 10:00:00',
          },
        ],
        'today': [
          {
            'id': 6,
            'lead_name': 'Kavita Joshi',
            'scheduled_for': '2026-12-20 11:30:00',
          },
        ],
      };
    await tester.pumpWidget(
        MaterialApp(home: CustomerFollowupsPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('Overdue'), findsOneWidget);
    expect(find.text('Today'), findsOneWidget);
    expect(find.text('Ramesh Buyer'), findsOneWidget);
    expect(find.text('Kavita Joshi'), findsOneWidget);
    expect(find.text('9876510001'), findsOneWidget);
    expect(find.text('Complete'), findsNWidgets(2));
  });

  testWidgets('completing sends outcome + notes and reloads', (tester) async {
    final fake = FakeFollowUpsApi()
      ..data = {
        'overdue': const [],
        'today': [
          {'id': 6, 'lead_name': 'Kavita Joshi'},
        ],
      };
    await tester.pumpWidget(
        MaterialApp(home: CustomerFollowupsPage(api: fake)));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Complete'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('callback'));
    await tester.pumpAndSettle();
    await tester.enterText(
        find.widgetWithText(TextField, 'Notes (optional)').last, 'call back tomorrow');
    await tester.tap(find.widgetWithText(ElevatedButton, 'Complete'));
    await tester.pumpAndSettle();

    expect(fake.completed, [(6, 'callback', 'call back tomorrow')]);
    expect(fake.loads, 2); // initial + reload after complete
  });

  testWidgets('empty state is honest', (tester) async {
    final fake = FakeFollowUpsApi();
    await tester.pumpWidget(
        MaterialApp(home: CustomerFollowupsPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.text('Koi pending follow-up nahi hai.'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeFollowUpsApi()..loadError = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: CustomerFollowupsPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('Error:'), findsOneWidget);
    expect(find.text('Retry'), findsOneWidget);
  });
}
