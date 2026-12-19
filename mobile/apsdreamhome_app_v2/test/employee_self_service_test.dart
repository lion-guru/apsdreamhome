import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/core/constants/app_constants.dart';
import 'package:apsdreamhome_app_v2/data/models/user_model.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/self_service/announcements_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/self_service/self_service_common.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/self_service/self_service_hub_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/self_service/tax_regime_page.dart';

/// Fake of the thin self-service API wrapper: the pages call only get/post,
/// so overriding those two is enough to exercise loading, error, empty and
/// populated states without touching Dio or secure storage.
class FakeSelfServiceApi extends SelfServiceApi {
  final Map<String, Map<String, dynamic>> getResponses = {};
  final Map<String, Object> getErrors = {};
  final List<(String, dynamic)> posts = [];
  Map<String, dynamic> postResponse = {'success': true};

  @override
  Future<Map<String, dynamic>> get(
    String endpoint, {
    Map<String, dynamic>? queryParameters,
  }) async {
    final error = getErrors[endpoint];
    if (error != null) throw error;
    return getResponses[endpoint] ?? {'success': true, 'data': []};
  }

  @override
  Future<Map<String, dynamic>> post(String endpoint, {dynamic data}) async {
    posts.add((endpoint, data));
    return postResponse;
  }
}

Widget wrap(Widget child) => MaterialApp(home: Scaffold(body: child));

void main() {
  group('self-service helpers', () {
    test('asMapList normalises list and wrapper shapes', () {
      expect(asMapList([{'a': 1}]), [
        {'a': 1}
      ]);
      expect(asMapList({'data': [{'b': 2}]}), [
        {'b': 2}
      ]);
      expect(
        asMapList({
          'data': {
            'advances': [
              {'id': 1}
            ]
          }
        }),
        [
          {'id': 1}
        ],
      );
      expect(asMapList(null), isEmpty);
      expect(asMapList('nope'), isEmpty);
    });

    test('moneyInr formats INR with Indian grouping', () {
      expect(moneyInr(125000), '₹1,25,000');
      expect(moneyInr('4500.5'), '₹4,500.5');
      expect(moneyInr(null), '₹0');
    });

    test('formatDay tolerates dates, datetimes and raw text', () {
      expect(formatDay('2026-12-19 10:30:00'), '19 Dec 2026');
      expect(formatDay('2026-01-05'), '5 Jan 2026');
      expect(formatDay('next week'), 'next week');
      expect(formatDay(null), '');
    });

    test('titleCase and isTruthy', () {
      expect(titleCase('workplace_safety'), 'Workplace Safety');
      expect(titleCase('pending'), 'Pending');
      expect(isTruthy(1), isTrue);
      expect(isTruthy('1'), isTrue);
      expect(isTruthy('0'), isFalse);
      expect(isTruthy(null), isFalse);
    });

    test('self-service endpoint constants stay under the mobile base', () {
      const endpoints = [
        AppConstants.announcementsEndpoint,
        AppConstants.advancesEndpoint,
        AppConstants.advancesApplyEndpoint,
        AppConstants.overtimeEndpoint,
        AppConstants.overtimeApplyEndpoint,
        AppConstants.encashmentEndpoint,
        AppConstants.encashmentApplyEndpoint,
        AppConstants.shiftSwapsEndpoint,
        AppConstants.helpdeskEndpoint,
        AppConstants.grievancesEndpoint,
        AppConstants.trainingEndpoint,
        AppConstants.assetsEndpoint,
        AppConstants.assetsReportIssueEndpoint,
      ];
      for (final endpoint in endpoints) {
        expect(endpoint, startsWith('/api/v2/mobile/self-service/'));
      }
    });
  });

  group('Self Service hub', () {
    test('tile catalogue covers the three groups with unique routes', () {
      expect(selfServiceGroups.map((g) => g.title),
          ['Money', 'Work', 'Tax & Docs']);
      final routes = selfServiceGroups
          .expand((g) => g.tiles)
          .map((t) => t.route)
          .toList();
      expect(routes.length, 12);
      expect(routes.toSet().length, routes.length);
      for (final route in routes) {
        expect(route, startsWith('/employee/self-service'));
      }
    });

    test('every hub route is registered in app_router.dart', () {
      final router =
          File('lib/core/router/app_router.dart').readAsStringSync();
      for (final tile in selfServiceGroups.expand((g) => g.tiles)) {
        expect(
          router.contains("path: '${tile.route}'"),
          isTrue,
          reason: '${tile.route} is missing from app_router.dart',
        );
      }
    });

    testWidgets('renders the header and first group tiles', (tester) async {
      await tester.pumpWidget(wrap(const SelfServiceHubPage()));

      expect(find.text('Self Service'), findsOneWidget);
      expect(find.text('Money'), findsOneWidget);
      expect(find.text('Advances'), findsOneWidget);
      expect(find.text('Overtime'), findsOneWidget);
      expect(find.text('Encashment'), findsOneWidget);
    });
  });

  group('Announcements page', () {
    const endpoint = AppConstants.announcementsEndpoint;

    testWidgets('shows the empty state when the API returns no rows',
        (tester) async {
      final api = FakeSelfServiceApi();
      await tester.pumpWidget(wrap(EmployeeAnnouncementsPage(api: api)));
      await tester.pumpAndSettle();

      expect(find.text('No announcements'), findsOneWidget);
    });

    testWidgets('shows an error with Retry, then recovers', (tester) async {
      final api = FakeSelfServiceApi()..getErrors[endpoint] = Exception('boom');
      await tester.pumpWidget(wrap(EmployeeAnnouncementsPage(api: api)));
      await tester.pumpAndSettle();

      expect(find.text('Could not load announcements. Please retry.'),
          findsOneWidget);
      expect(find.text('Retry'), findsOneWidget);

      api.getErrors.clear();
      api.getResponses[endpoint] = {
        'success': true,
        'data': [
          {
            'id': 5,
            'title': 'Office closed',
            'content': 'Holiday on Friday',
            'created_at': '2026-12-18 10:00:00',
            'read': 0,
          }
        ],
      };
      await tester.tap(find.text('Retry'));
      await tester.pumpAndSettle();

      expect(find.text('Office closed'), findsOneWidget);
      expect(find.text('18 Dec 2026'), findsOneWidget);
    });

    testWidgets('mark-as-read posts the announcement id', (tester) async {
      final api = FakeSelfServiceApi()
        ..getResponses[endpoint] = {
          'success': true,
          'data': [
            {
              'id': 5,
              'title': 'Office closed',
              'content': 'Holiday on Friday',
              'created_at': '2026-12-18 10:00:00',
              'read': 0,
            }
          ],
        };
      await tester.pumpWidget(wrap(EmployeeAnnouncementsPage(api: api)));
      await tester.pumpAndSettle();

      await tester.tap(find.byTooltip('Mark as read'));
      await tester.pumpAndSettle();

      expect(api.posts, hasLength(1));
      expect(api.posts.single.$1, '$endpoint/5/read');
      expect(api.posts.single.$2, {'id': 5});
      expect(find.text('Announcement marked as read'), findsOneWidget);
    });
  });

  group('Tax regime page', () {
    const endpoint = AppConstants.taxRegimeEndpoint;

    testWidgets('shows the current regime and posts a new one',
        (tester) async {
      final api = FakeSelfServiceApi()
        ..getResponses[endpoint] = {
          'success': true,
          'data': {'regime': 'old', 'financial_year': 2026},
        };
      await tester.pumpWidget(wrap(EmployeeTaxRegimePage(api: api)));
      await tester.pumpAndSettle();

      expect(find.text('OLD regime'), findsOneWidget);

      await tester.tap(find.text('New regime'));
      await tester.pump();
      await tester.tap(find.text('Save Tax Regime'));
      await tester.pumpAndSettle();

      expect(find.text('Switch tax regime?'), findsOneWidget);
      await tester.tap(find.text('Save regime'));
      await tester.pumpAndSettle();

      expect(api.posts, isNotEmpty);
      expect(api.posts.first.$1, endpoint);
      final body = api.posts.first.$2 as Map<String, dynamic>;
      expect(body['regime'], 'new');
      expect(body['financial_year'], isA<int>());
    });

    testWidgets('shows an error with Retry on failure', (tester) async {
      final api = FakeSelfServiceApi()..getErrors[endpoint] = Exception('boom');
      await tester.pumpWidget(wrap(EmployeeTaxRegimePage(api: api)));
      await tester.pumpAndSettle();

      expect(find.text('Could not load your tax regime. Please retry.'),
          findsOneWidget);
      expect(find.text('Retry'), findsOneWidget);
    });
  });

  group('role-aware hub', () {
    User userFor(String role) => User(
          userId: '1',
          name: 'Test',
          email: 't@example.com',
          rank: role,
          role: role,
          target: 0,
          createdAt: '2026-01-01',
          updatedAt: '2026-01-01',
        );

    test('telecalling staff get their calling desk', () {
      final group = SelfServiceHubPage.roleGroupFor(userFor('telecaller'));
      expect(group, isNotNull);
      expect(group!.tiles.map((t) => t.label), contains('Telecalling Desk'));
    });

    test('team leads get team attendance, plain staff do not', () {
      final lead = SelfServiceHubPage.roleGroupFor(userFor('team_lead'));
      expect(lead!.tiles.map((t) => t.label), contains('Team Attendance'));
      final plain = SelfServiceHubPage.roleGroupFor(userFor('data_entry_operator'));
      expect(plain!.tiles.map((t) => t.label), isNot(contains('Team Attendance')));
    });

    test('admin-power roles get the admin panel', () {
      final admin = SelfServiceHubPage.roleGroupFor(userFor('admin'));
      expect(admin!.tiles.map((t) => t.label), contains('Admin Panel'));
      final plain = SelfServiceHubPage.roleGroupFor(userFor('accountant'));
      expect(plain!.tiles.map((t) => t.label), isNot(contains('Admin Panel')));
    });

    test('no user -> no role group', () {
      expect(SelfServiceHubPage.roleGroupFor(null), isNull);
    });
  });
}
