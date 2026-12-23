import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/presentation/pages/agent/agent_heatmap_page.dart';

class FakeHeatmapApi extends HeatmapApi {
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
  testWidgets('renders colony rows with conversion', (tester) async {
    final fake = FakeHeatmapApi()
      ..response = {
        'success': true,
        'data': [
          {'colony_id': 1, 'colony_name': 'Braj Radha Nagri', 'total': 10, 'converted': 6},
          {'colony_id': 2, 'colony_name': 'Lakeview Residency', 'total': 5, 'converted': 0},
        ],
      };
    await tester.pumpWidget(MaterialApp(home: AgentHeatmapPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.text('Braj Radha Nagri'), findsOneWidget);
    expect(find.text('6/10'), findsOneWidget);
    expect(find.text('60%'), findsOneWidget);
    expect(find.text('0/5'), findsOneWidget);
    // Summary strip: 15 leads, 6 converted, 2 colonies, 40%.
    expect(find.text('15'), findsOneWidget);
    expect(find.text('40%'), findsOneWidget);
  });

  testWidgets('empty state is honest', (tester) async {
    final fake = FakeHeatmapApi();
    await tester.pumpWidget(MaterialApp(home: AgentHeatmapPage(api: fake)));
    await tester.pumpAndSettle();
    expect(find.textContaining('koi lead kisi colony me assign nahi'), findsOneWidget);
  });

  testWidgets('error state offers retry', (tester) async {
    final fake = FakeHeatmapApi()..error = Exception('offline');
    await tester.pumpWidget(MaterialApp(home: AgentHeatmapPage(api: fake)));
    await tester.pumpAndSettle();

    expect(find.textContaining('Error:'), findsOneWidget);
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(fake.calls, 2);
  });
}
