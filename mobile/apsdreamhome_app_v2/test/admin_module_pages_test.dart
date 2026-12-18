import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/data/models/admin_module_models.dart';
import 'package:apsdreamhome_app_v2/data/services/admin_module_service.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/admin/module_engine/admin_module_detail_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/admin/module_engine/admin_module_directory_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/admin/module_engine/admin_module_list_page.dart';

class FakeModuleService extends AdminModuleService {
  AdminModuleListResult? listResult;
  AdminModuleDetailResult? detailResult;
  List<AdminModuleSummary>? catalog;
  Object? listError;
  Object? detailError;
  int listCalls = 0;
  int detailCalls = 0;
  final List<String> actionsRun = [];
  Map<String, dynamic> actionResult = {'success': true, 'message': 'done'};

  @override
  Future<List<AdminModuleSummary>?> fetchCatalog({bool forceRefresh = false}) async {
    return catalog;
  }

  @override
  Future<AdminModuleListResult> fetchList(
    String slug, {
    int page = 1,
    int limit = 25,
    String search = '',
    Map<String, String> filters = const {},
  }) async {
    listCalls++;
    if (listError != null) throw listError!;
    return listResult!;
  }

  @override
  Future<AdminModuleDetailResult> fetchDetail(String slug, int id) async {
    detailCalls++;
    if (detailError != null) throw detailError!;
    return detailResult!;
  }

  @override
  Future<Map<String, dynamic>> runAction(
      String slug, int id, String actionKey, String value) async {
    actionsRun.add('$actionKey=$value');
    return actionResult;
  }
}

AdminModuleSchema schema({
  List<String> listColumns = const ['id', 'name', 'status'],
  List<String> detailColumns = const ['id', 'name', 'notes'],
  Map<String, Map<String, String>> filters = const {},
  List<AdminModuleAction> actions = const [],
  String? readOnlyReason,
}) =>
    AdminModuleSchema(
      slug: 'demo',
      label: 'Demo Desk',
      section: 'main',
      webUrl: '/admin/demo',
      readOnlyReason: readOnlyReason,
      listColumns: listColumns,
      detailColumns: detailColumns,
      searchable: const ['name'],
      filters: filters,
      actions: actions,
    );

void main() {
  testWidgets('module list renders rows, title and status chip', (tester) async {
    final fake = FakeModuleService()
      ..listResult = AdminModuleListResult(
        schema: schema(),
        rows: [
          {'id': 1, 'name': 'Alpha Colony', 'status': 'pending'},
          {'id': 2, 'name': 'Beta Colony', 'status': 'approved'},
        ],
        page: 1,
        pages: 1,
        total: 2,
      );
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(body: AdminModuleListPage(slug: 'demo', service: fake)),
    ));
    await tester.pumpAndSettle();

    expect(find.text('Demo Desk'), findsOneWidget);
    expect(find.text('Alpha Colony'), findsOneWidget);
    expect(find.text('Beta Colony'), findsOneWidget);
    expect(find.text('PENDING'), findsOneWidget);
    expect(find.text('2 record(s) · page 1/1'), findsOneWidget);
  });

  testWidgets('module list renders the empty state', (tester) async {
    final fake = FakeModuleService()
      ..listResult = AdminModuleListResult(
        schema: schema(),
        rows: const [],
        page: 1,
        pages: 1,
        total: 0,
      );
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(body: AdminModuleListPage(slug: 'demo', service: fake)),
    ));
    await tester.pumpAndSettle();
    expect(find.text('Koi record nahi mila'), findsOneWidget);
  });

  testWidgets('module list renders the error state with retry', (tester) async {
    final fake = FakeModuleService()..listError = Exception('offline');
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(body: AdminModuleListPage(slug: 'demo', service: fake)),
    ));
    await tester.pumpAndSettle();
    expect(find.textContaining('Load nahi hua'), findsOneWidget);
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(fake.listCalls, 2);
  });

  testWidgets('module detail renders fields, read-only note and runs an action',
      (tester) async {
    final fake = FakeModuleService()
      ..detailResult = AdminModuleDetailResult(
        schema: schema(
          readOnlyReason: 'Money stays on the web desk.',
          actions: const [
            AdminModuleAction(
              key: 'archive',
              label: 'Archive',
              options: {'archived': 'Archived'},
              confirm: false,
            ),
          ],
        ),
        row: {'id': 7, 'name': 'Plot file', 'notes': 'hello'},
      );
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: AdminModuleDetailPage(slug: 'demo', id: 7, service: fake),
      ),
    ));
    await tester.pumpAndSettle();

    expect(find.text('Record #7'), findsOneWidget);
    expect(find.text('Plot file'), findsWidgets);
    expect(find.text('Money stays on the web desk.'), findsOneWidget);

    await tester.tap(find.text('Archive'));
    await tester.pumpAndSettle();

    expect(fake.actionsRun, ['archive=archived']);
    // Reloaded after the action.
    expect(fake.detailCalls, 2);
  });

  testWidgets('module directory groups by section and filters by search',
      (tester) async {
    final fake = FakeModuleService()
      ..catalog = const [
        AdminModuleSummary(
            slug: 'leads',
            label: 'Leads Manager',
            section: 'crm',
            webUrl: '/admin/leads',
            actionCount: 0),
        AdminModuleSummary(
            slug: 'invoices',
            label: 'Invoices',
            section: 'finance',
            webUrl: '/admin/invoices',
            actionCount: 2),
        AdminModuleSummary(
            slug: 'faqs',
            label: 'FAQs Manager',
            section: 'cms',
            webUrl: '/admin/faqs',
            actionCount: 2),
      ];
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(body: AdminModuleDirectoryPage(service: fake)),
    ));
    await tester.pumpAndSettle();

    expect(find.text('3 modules · 3 sections'), findsOneWidget);
    expect(find.text('Leads Manager'), findsOneWidget);
    expect(find.text('Invoices'), findsOneWidget);
    expect(find.text('2 actions'), findsNWidgets(2));

    await tester.enterText(find.byType(TextField), 'invoice');
    await tester.pumpAndSettle();
    expect(find.text('Invoices'), findsOneWidget);
    expect(find.text('Leads Manager'), findsNothing);
  });

  testWidgets('service action result renders in a dialog', (tester) async {
    final fake = FakeModuleService()
      ..actionResult = {
        'success': true,
        'message': 'Suggest best team done',
        'result': {
          'success': true,
          'recommendations': [
            {
              'name': 'Agent One',
              'role': 'associate',
              'total_score': 91.2,
              'active_leads': 4,
            },
          ],
        },
      }
      ..detailResult = AdminModuleDetailResult(
        schema: schema(actions: const [
          AdminModuleAction(
            key: 'suggest-assignees',
            label: 'Suggest best team',
            options: {},
            confirm: false,
            kind: 'service',
          ),
        ]),
        row: {'id': 7, 'name': 'Plot file', 'notes': 'hello'},
      );
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: AdminModuleDetailPage(slug: 'demo', id: 7, service: fake),
      ),
    ));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Suggest best team'));
    await tester.pumpAndSettle();

    expect(find.text('1. Agent One'), findsOneWidget);
    expect(find.textContaining('fit 91.2/100'), findsOneWidget);
    expect(fake.actionsRun, ['suggest-assignees=']);
  });
}
