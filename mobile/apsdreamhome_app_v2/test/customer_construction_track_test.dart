import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/customer/customer_construction_track_page.dart';

class FakeTrackApi extends ConstructionTrackApi {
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
  testWidgets('renders booking stages with progress', (tester) async {
    final fake = FakeTrackApi()
      ..response = {
        'success': true,
        'data': [
          {
            'id': 1,
            'booking_number': 'BK-1',
            'status': 'confirmed',
            'plot_number': 'A-39',
            'colony_name': 'Braj Radha Nagri',
            'stages': [
              {
                'stage': 'Foundation',
                'progress_pct': 100,
                'status': 'completed',
                'expected_completion': '2026-12-01 00:00:00',
                'notes': 'Done',
              },
              {
                'stage': 'Structure',
                'progress_pct': 40,
                'status': 'in_progress',
                'expected_completion': '2027-01-15 00:00:00',
                'notes': '',
              },
            ],
          },
        ],
      };
    await tester.pumpWidget(
        MaterialApp(home: CustomerConstructionTrackPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('Braj Radha Nagri'), findsOneWidget);
    expect(find.textContaining('Plot A-39'), findsOneWidget);
    expect(find.text('Foundation'), findsOneWidget);
    expect(find.text('Structure'), findsOneWidget);
    expect(find.text('100%'), findsOneWidget);
    expect(find.text('40%'), findsOneWidget);
    expect(find.textContaining('Expected: 2026-12-01'), findsOneWidget);
  });

  testWidgets('a booking without stages says so honestly', (tester) async {
    final fake = FakeTrackApi()
      ..response = {
        'success': true,
        'data': [
          {'id': 1, 'colony_name': 'X', 'plot_number': '1', 'stages': <dynamic>[]},
        ],
      };
    await tester.pumpWidget(
        MaterialApp(home: CustomerConstructionTrackPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('construction stages abhi darj nahi'), findsOneWidget);
  });

  testWidgets('no bookings shows an honest empty state', (tester) async {
    final fake = FakeTrackApi();
    await tester.pumpWidget(
        MaterialApp(home: CustomerConstructionTrackPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('koi plot booking nahi'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeTrackApi()..error = Exception('offline');
    await tester.pumpWidget(
        MaterialApp(home: CustomerConstructionTrackPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.textContaining('Error:'), findsOneWidget);
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(fake.calls, 2);
  });
}
