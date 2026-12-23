import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/core/constants/app_constants.dart';
import 'package:apsdreamhome_app_v2/data/models/user_model.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/self_service/announcements_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/self_service/expenses_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/self_service/performance_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/employee/self_service/holidays_page.dart';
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
        AppConstants.expensesEndpoint,
        AppConstants.expenseCategoriesEndpoint,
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
      expect(routes.length, 16);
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
      expect(find.text('Expenses'), findsOneWidget);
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

  group('Expenses page', () {
    const endpoint = AppConstants.expensesEndpoint;
    const categoriesEndpoint = AppConstants.expenseCategoriesEndpoint;

    const claimsResponse = <String, dynamic>{
      'success': true,
      'data': [
        {
          'id': 7,
          'claim_number': 'EXP-20261220-0042',
          'category_name': 'Travel - Local',
          'total_amount': 1250.5,
          'claim_date': '2026-12-19',
          'description': 'Client visit',
          'status': 'pending',
          'submitted_at': '2026-12-19 10:00:00',
          'created_at': '2026-12-19 10:00:00',
        },
        {
          'id': 8,
          'claim_number': 'EXP-20261210-0007',
          'category_name': 'Food & Meals',
          'total_amount': 400,
          'claim_date': '2026-12-10',
          'status': 'approved',
        },
      ],
    };

    const categoriesResponse = <String, dynamic>{
      'success': true,
      'data': [
        {'id': 3, 'name': 'Food & Meals', 'code': 'FOOD'},
        {'id': 1, 'name': 'Travel - Local', 'code': 'TRAVEL_LOCAL'},
      ],
    };

    testWidgets('renders claim rows with number, category, amount and status',
        (tester) async {
      final api = FakeSelfServiceApi()..getResponses[endpoint] = claimsResponse;
      await tester.pumpWidget(wrap(EmployeeExpensesPage(api: api)));
      await tester.pumpAndSettle();

      expect(find.text('My Claims (2)'), findsOneWidget);
      expect(find.text('EXP-20261220-0042'), findsOneWidget);
      expect(find.text('Travel - Local · 19 Dec 2026'), findsOneWidget);
      expect(find.text('₹1,250.5'), findsOneWidget);
      expect(find.text('PENDING'), findsOneWidget);
      expect(find.text('EXP-20261210-0007'), findsOneWidget);
      expect(find.text('APPROVED'), findsOneWidget);
    });

    testWidgets('shows the empty state when there are no claims',
        (tester) async {
      final api = FakeSelfServiceApi();
      await tester.pumpWidget(wrap(EmployeeExpensesPage(api: api)));
      await tester.pumpAndSettle();

      expect(find.text('No expense claims'), findsOneWidget);
      expect(find.text('New Expense Claim'), findsOneWidget);
    });

    testWidgets('shows an error with Retry, then recovers', (tester) async {
      final api = FakeSelfServiceApi()..getErrors[endpoint] = Exception('boom');
      await tester.pumpWidget(wrap(EmployeeExpensesPage(api: api)));
      await tester.pumpAndSettle();

      expect(find.text('Could not load expense claims. Please retry.'),
          findsOneWidget);

      api.getErrors.clear();
      api.getResponses[endpoint] = claimsResponse;
      await tester.tap(find.text('Retry'));
      await tester.pumpAndSettle();

      expect(find.text('EXP-20261220-0042'), findsOneWidget);
    });

    testWidgets('opens the detail sheet with items and approval trail',
        (tester) async {
      final api = FakeSelfServiceApi()
        ..getResponses[endpoint] = claimsResponse
        ..getResponses['$endpoint/7'] = const <String, dynamic>{
          'success': true,
          'data': {
            'id': 7,
            'claim_number': 'EXP-20261220-0042',
            'category_name': 'Travel - Local',
            'total_amount': 1250.5,
            'claim_date': '2026-12-19',
            'status': 'pending',
            'gst_amount': 90,
            'items': [
              {
                'expense_date': '2026-12-18',
                'description': 'Auto fare',
                'amount': 250.5,
                'gst_amount': 0,
              },
            ],
            'workflow': [
              {
                'level': 1,
                'approver_name': 'Manager One',
                'approver_role': 'manager',
                'status': 'pending',
                'comments': 'Awaiting review',
                'created_at': '2026-12-19 10:05:00',
              },
            ],
          },
        };
      await tester.pumpWidget(wrap(EmployeeExpensesPage(api: api)));
      await tester.pumpAndSettle();

      await tester.tap(find.text('EXP-20261220-0042'));
      await tester.pumpAndSettle();

      expect(find.text('Items (1)'), findsOneWidget);
      expect(find.text('Auto fare'), findsOneWidget);
      expect(find.text('Approval Trail'), findsOneWidget);
      expect(find.text('Manager One · Manager'), findsOneWidget);
      expect(find.text('Awaiting review'), findsOneWidget);
    });

    testWidgets('submits the claim payload and reloads on success',
        (tester) async {
      final api = FakeSelfServiceApi()
        ..getResponses[categoriesEndpoint] = categoriesResponse
        ..postResponse = {
          'success': true,
          'id': 9,
          'claim_number': 'EXP-TEST-1',
          'message': 'Claim submitted',
        };
      await tester.pumpWidget(wrap(EmployeeExpensesPage(api: api)));
      await tester.pumpAndSettle();

      await tester.tap(find.text('New Expense Claim'));
      await tester.pumpAndSettle();

      await tester.tap(find.byKey(const Key('expense-category')));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Food & Meals').last);
      await tester.pumpAndSettle();

      await tester.enterText(
          find.byKey(const Key('expense-claim-description')), 'Team lunch');
      await tester.enterText(
          find.byKey(const Key('expense-item-desc-0')), 'Lunch with client');
      await tester.enterText(
          find.byKey(const Key('expense-item-amount-0')), '450');

      await tester.ensureVisible(find.text('Submit Claim'));
      await tester.tap(find.text('Submit Claim'));
      await tester.pumpAndSettle();

      expect(api.posts, hasLength(1));
      expect(api.posts.single.$1, endpoint);
      final body = api.posts.single.$2 as Map<String, dynamic>;
      expect(body['category_id'], 3);
      expect(body['claim_date'], isA<String>());
      expect(body['description'], 'Team lunch');
      final items = body['items'] as List<dynamic>;
      expect(items, hasLength(1));
      final item = items.single as Map<String, dynamic>;
      expect(item['expense_date'], isA<String>());
      expect(item['description'], 'Lunch with client');
      expect(item['amount'], 450.0);
      expect(find.textContaining('Claim submitted'), findsOneWidget);
    });

    testWidgets('shows the server error and keeps the form open on rejection',
        (tester) async {
      final api = FakeSelfServiceApi()
        ..getResponses[categoriesEndpoint] = categoriesResponse
        ..postResponse = {
          'success': false,
          'error': 'An overlapping claim already exists',
        };
      await tester.pumpWidget(wrap(EmployeeExpensesPage(api: api)));
      await tester.pumpAndSettle();

      await tester.tap(find.text('New Expense Claim'));
      await tester.pumpAndSettle();

      await tester.tap(find.byKey(const Key('expense-category')));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Travel - Local').last);
      await tester.pumpAndSettle();

      await tester.enterText(
          find.byKey(const Key('expense-item-desc-0')), 'Cab ride');
      await tester.enterText(
          find.byKey(const Key('expense-item-amount-0')), '300');

      await tester.ensureVisible(find.text('Submit Claim'));
      await tester.tap(find.text('Submit Claim'));
      await tester.pumpAndSettle();

      expect(find.text('An overlapping claim already exists'), findsOneWidget);
      expect(find.text('Submit Claim'), findsOneWidget);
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

  group('performance page', () {
    testWidgets('renders goals and posts a checkpoint', (tester) async {
      final fake = FakeSelfServiceApi()
        ..getResponses[AppConstants.performanceEndpoint] = {
          'success': true,
          'data': [
            {
              'id': 9,
              'title': 'Close 10 deals',
              'target_value': 10,
              'actual_value': 4,
              'target_unit': 'deals',
              'status': 'in_progress',
              'start_date': '2026-12-01',
              'end_date': '2026-12-31',
            },
          ],
        };
      await tester.pumpWidget(wrap(EmployeePerformancePage(api: fake)));
      await tester.pumpAndSettle();

      expect(find.text('Close 10 deals'), findsOneWidget);
      expect(find.textContaining('Actual 4 / Target 10 deals'), findsOneWidget);
      expect(find.textContaining('40%'), findsOneWidget);

      await tester.tap(find.text('Update'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextField).first, '6');
      await tester.tap(find.text('Save progress'));
      await tester.pumpAndSettle();

      final post = fake.posts.single;
      expect(post.$1, '${AppConstants.performanceEndpoint}/progress');
      expect((post.$2 as Map)['goal_id'], 9);
      expect((post.$2 as Map)['actual_value'], 6.0);
    });

    testWidgets('error state offers retry', (tester) async {
      final fake = FakeSelfServiceApi()
        ..getErrors[AppConstants.performanceEndpoint] = Exception('offline');
      await tester.pumpWidget(wrap(EmployeePerformancePage(api: fake)));
      await tester.pumpAndSettle();
      expect(find.text('Retry'), findsOneWidget);
    });
  });

  group('holiday calendar', () {
    testWidgets('renders holidays with date parts and half-day flag',
        (tester) async {
      final fake = FakeSelfServiceApi()
        ..getResponses[AppConstants.holidaysEndpoint] = {
          'success': true,
          'data': {
            'year': 2026,
            'holidays': [
              {
                'id': 2,
                'name': 'Republic Day',
                'date': '2026-01-26',
                'type': 'national',
                'is_half_day': 0,
              },
              {
                'id': 3,
                'name': 'Diwali',
                'date': '2026-11-08',
                'type': 'festival',
                'is_half_day': 1,
              },
            ],
          },
        };
      await tester.pumpWidget(wrap(EmployeeHolidaysPage(api: fake)));
      await tester.pumpAndSettle();

      expect(find.text('Republic Day'), findsOneWidget);
      expect(find.text('Diwali'), findsOneWidget);
      expect(find.text('26'), findsOneWidget);
      expect(find.text('Jan'), findsOneWidget);
      expect(find.text('HALF DAY'), findsOneWidget);
    });

    testWidgets('empty year is honest', (tester) async {
      final fake = FakeSelfServiceApi();
      await tester.pumpWidget(wrap(EmployeeHolidaysPage(api: fake)));
      await tester.pumpAndSettle();
      expect(find.textContaining('koi holiday calendar entry nahi'), findsOneWidget);
    });
  });
}
