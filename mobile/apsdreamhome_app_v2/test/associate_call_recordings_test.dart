import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/associate/associate_call_recordings_page.dart';

class FakeRecordingsApi extends CallRecordingsApi {
  Map<String, dynamic> response = {'success': true, 'data': []};
  Object? error;
  final List<(int, String)> notes = [];

  @override
  Future<Map<String, dynamic>> load() async {
    if (error != null) throw error!;
    return response;
  }

  @override
  Future<Map<String, dynamic>> addNote(int id, String note) async {
    notes.add((id, note));
    return {'success': true, 'message': 'Note saved'};
  }
}

void main() {
  testWidgets('renders recordings with duration, direction and notes',
      (tester) async {
    final fake = FakeRecordingsApi()
      ..response = {
        'success': true,
        'data': [
          {
            'id': 3,
            'caller_number': '9876500001',
            'direction': 'incoming',
            'call_type': 'support',
            'duration': 125,
            'notes': 'Customer asked about EMI',
            'created_at': '2026-12-20 10:00:00',
          },
        ],
      };
    await tester.pumpWidget(
        MaterialApp(home: AssociateCallRecordingsPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('9876500001'), findsOneWidget);
    expect(find.text('2m 5s'), findsOneWidget);
    expect(find.textContaining('incoming'), findsOneWidget);
    expect(find.text('Customer asked about EMI'), findsOneWidget);
  });

  testWidgets('adding a note posts it', (tester) async {
    final fake = FakeRecordingsApi()
      ..response = {
        'success': true,
        'data': [
          {'id': 3, 'caller_number': '9876500001', 'duration': 10},
        ],
      };
    await tester.pumpWidget(
        MaterialApp(home: AssociateCallRecordingsPage(api: fake)));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Note'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField), 'Called back');
    await tester.tap(find.text('Save'));
    await tester.pumpAndSettle();

    expect(fake.notes, [(3, 'Called back')]);
  });

  testWidgets('empty state is honest', (tester) async {
    final fake = FakeRecordingsApi();
    await tester.pumpWidget(
        MaterialApp(home: AssociateCallRecordingsPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.text('Koi call recording nahi hai.'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeRecordingsApi()..error = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: AssociateCallRecordingsPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('Error:'), findsOneWidget);
    expect(find.text('Retry'), findsOneWidget);
  });
}
