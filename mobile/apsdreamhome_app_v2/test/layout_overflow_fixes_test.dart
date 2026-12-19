import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/data/repositories/mlm_repository.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/change_sponsor_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/associate/my_team_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/tools_hub_page.dart';

void main() {
  void setPhoneSize(WidgetTester tester, Size size) {
    tester.view.physicalSize = size;
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
  }

  // Tools Hub cards used to overflow by 18px on a 411dp phone. Any
  // RenderFlex overflow during layout fails a widget test, so simply
  // pumping the page at real phone sizes is the regression check.
  Future<void> pumpToolsHub(WidgetTester tester, Size size) async {
    setPhoneSize(tester, size);
    await tester.pumpWidget(const MaterialApp(home: ToolsHubPage()));
    await tester.pump();
  }

  testWidgets('Tools Hub tool cards fit on a 411dp phone', (tester) async {
    await pumpToolsHub(tester, const Size(411, 891));
    expect(find.text('Tools Hub'), findsOneWidget);
    expect(find.text('Quick Send'), findsOneWidget);
    expect(find.text('EMI Calculator'), findsOneWidget);
    // Dispose the tree so the mesh-gradient animation ticker stops.
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets('Tools Hub tool cards fit on a narrow 320dp phone', (
    tester,
  ) async {
    await pumpToolsHub(tester, const Size(320, 640));
    expect(find.text('Tools Hub'), findsOneWidget);
    expect(find.text('EMI Calculator'), findsOneWidget);
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets('Change Sponsor category dropdown fits long labels', (
    tester,
  ) async {
    setPhoneSize(tester, const Size(411, 891));

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          sponsorChangeProvider.overrideWith((ref) async => {
                'current': {
                  'current_sponsor': {
                    'name': 'Company Sponsor',
                    'code': 'APS0001',
                    'status': 'active',
                    'is_company_root': true,
                  },
                  'category_options': {
                    'wrong_code_at_registration':
                        'Galat code lag gaya tha (registration correction)',
                    'mentor_inactive_no_support':
                        'Sponsor inactive hai / support nahi milta',
                  },
                  'min_reason_chars': 20,
                },
                'requests': <Map<String, dynamic>>[],
              }),
        ],
        child: const MaterialApp(home: ChangeSponsorPage()),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Category *'), findsOneWidget);
    expect(find.text('Nayi Request'), findsOneWidget);
  });

  testWidgets('My Team member sheet scrolls instead of overflowing', (
    tester,
  ) async {
    // Short screen: the sheet content is taller than the sheet.
    setPhoneSize(tester, const Size(411, 480));

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          myTeamProvider.overrideWith((ref) async => {
                'direct_referrals': [
                  {
                    'name': 'Test Member',
                    'email': 'member@example.com',
                    'phone': '9876543210',
                    'rank': 'Gold',
                    'sales': 123456,
                    'joined_at': '2026-01-01',
                    'status': 'active',
                    'downline_count': 4,
                  },
                ],
                'stats': {
                  'total_team_size': 1,
                  'active_members': 1,
                  'total_team_business': 123456,
                },
              }),
        ],
        child: const MaterialApp(home: MyTeamPage()),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.text('Test Member'));
    await tester.pumpAndSettle();

    expect(find.text('Call Member'), findsOneWidget);
    // The Call button must be reachable by scrolling, not clipped away.
    await tester.ensureVisible(find.text('Call Member'));
    await tester.pump();
  });
}
