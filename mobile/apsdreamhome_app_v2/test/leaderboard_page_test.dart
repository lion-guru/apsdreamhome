import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/common/leaderboard_page.dart';

class FakeLeaderboardApi extends LeaderboardApi {
  Map<String, dynamic>? snapshotData;
  Object? error;
  final List<String> requested = [];

  @override
  Future<Map<String, dynamic>> snapshot(String metric) async {
    requested.add(metric);
    if (error != null) throw error!;
    return snapshotData ??
        {
          'metric_type': metric,
          'snapshot_date': '2026-12-19',
          'records': const [],
        };
  }
}

void main() {
  testWidgets('renders records and refetches on metric switch', (tester) async {
    final fake = FakeLeaderboardApi()
      ..snapshotData = {
        'metric_type': 'sales',
        'snapshot_date': '2026-12-19 00:00:00',
        'records': [
          {'user_name': 'Agent One', 'total_sales': 1250000},
          {'user_name': 'Agent Smith', 'total_sales': 500000},
        ],
      };
    await tester.pumpWidget(MaterialApp(home: LeaderboardPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('Agent One'), findsOneWidget);
    expect(find.text('Agent Smith'), findsOneWidget);
    expect(find.textContaining('Sales:'), findsNWidgets(2));

    await tester.tap(find.text('Team'));
    await tester.pumpAndSettle();
    expect(fake.requested, ['sales', 'team']);
  });

  testWidgets('empty snapshot shows an honest empty state', (tester) async {
    final fake = FakeLeaderboardApi();
    await tester.pumpWidget(MaterialApp(home: LeaderboardPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('snapshot abhi empty'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeLeaderboardApi()..error = Exception('offline');
    await tester.pumpWidget(MaterialApp(home: LeaderboardPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('Error:'), findsOneWidget);
    expect(find.text('Retry'), findsOneWidget);
  });
}
