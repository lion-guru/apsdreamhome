import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';

import 'package:apsdreamhome_app_v2/core/services/admin_menu_service.dart';
import 'package:apsdreamhome_app_v2/data/models/admin_module_models.dart';
import 'package:apsdreamhome_app_v2/data/services/admin_module_service.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/admin/module_engine/admin_module_detail_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/admin/module_engine/admin_module_directory_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/admin/module_engine/admin_module_form_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/admin/module_engine/admin_global_search_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/admin/module_engine/admin_module_list_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/admin/module_engine/admin_section_hub_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/admin/module_engine/admin_user_create_page.dart';

class FakeModuleService extends AdminModuleService {
  AdminModuleListResult? listResult;
  AdminModuleDetailResult? detailResult;
  List<AdminModuleSummary>? catalog;
  Map<String, AdminModuleListResult> listBySlug = {};
  Object? listError;
  Object? detailError;
  int listCalls = 0;
  int detailCalls = 0;
  final List<String> actionsRun = [];
  Map<String, dynamic> actionResult = {'success': true, 'message': 'done'};

  /// Form descriptor served by [fetchForm]; null = endpoint unavailable.
  AdminModuleForm? form;
  Object? formError;
  int formCalls = 0;

  Object? createError;
  Object? updateError;
  final List<Map<String, dynamic>> createdPayloads = [];
  final List<(int, Map<String, dynamic>)> updatedPayloads = [];
  Map<String, dynamic> createResponse = {
    'success': true,
    'message': 'Created',
    'data': {'id': 11},
  };
  Map<String, dynamic> updateResponse = {
    'success': true,
    'message': 'Updated',
    'data': {'id': 7},
  };

  /// When set, fetchList waits on it - lets a test hold a request in flight.
  Completer<void>? listGate;

  @override
  Future<List<AdminModuleSummary>?> fetchCatalog({bool forceRefresh = false}) async {
    return catalog;
  }

  ({List<int> bytes, bool truncated})? exportResult;

  @override
  Future<({List<int> bytes, bool truncated})> exportCsv(
    String slug, {
    String search = '',
    Map<String, String> filters = const {},
  }) async {
    return exportResult ?? (bytes: const [1, 2, 3], truncated: false);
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
    final gate = listGate;
    if (gate != null) await gate.future;
    if (listError != null) throw listError!;
    final specific = listBySlug[slug];
    if (specific != null) return specific;
    return listResult!;
  }

  @override
  Future<AdminModuleDetailResult> fetchDetail(String slug, int id) async {
    detailCalls++;
    if (detailError != null) throw detailError!;
    return detailResult!;
  }

  @override
  Future<AdminModuleForm> fetchForm(String slug) async {
    formCalls++;
    if (formError != null) throw formError!;
    final f = form;
    if (f == null) throw Exception('form endpoint unavailable');
    return f;
  }

  @override
  Future<Map<String, dynamic>> createRecord(
      String slug, Map<String, dynamic> fields) async {
    if (createError != null) throw createError!;
    createdPayloads.add(fields);
    return createResponse;
  }

  @override
  Future<Map<String, dynamic>> updateRecord(
      String slug, int id, Map<String, dynamic> fields) async {
    if (updateError != null) throw updateError!;
    updatedPayloads.add((id, fields));
    return updateResponse;
  }

  @override
  Future<Map<String, dynamic>> runAction(
      String slug, int id, String actionKey, String value) async {
    actionsRun.add('$actionKey=$value');
    return actionResult;
  }

  // ─── Create User screen (admin users module) ───

  /// Roles served by [fetchUserRoles]; null = empty list.
  List<AdminUserRole>? userRoles;
  Object? rolesError;
  int rolesCalls = 0;

  Object? createUserError;
  final List<Map<String, dynamic>> createdUsers = [];
  Map<String, dynamic> createUserResponse = {
    'success': true,
    'message': 'User created',
    'data': {'id': 12, 'name': 'Full Name', 'role': 'customer'},
  };

  @override
  Future<List<AdminUserRole>> fetchUserRoles() async {
    rolesCalls++;
    if (rolesError != null) throw rolesError!;
    return userRoles ?? const [];
  }

  @override
  Future<Map<String, dynamic>> createAdminUser(
      Map<String, dynamic> payload) async {
    if (createUserError != null) throw createUserError!;
    createdUsers.add(payload);
    return createUserResponse;
  }
}

class FakeMenuService extends AdminMenuService {
  List<AdminMenuEntry>? menu;

  @override
  Future<List<AdminMenuEntry>?> fetchMenu({bool forceRefresh = false}) async =>
      menu;
}

AdminModuleSchema schema({
  List<String> listColumns = const ['id', 'name', 'status'],
  List<String> detailColumns = const ['id', 'name', 'notes'],
  Map<String, Map<String, String>> filters = const {},
  List<AdminModuleAction> actions = const [],
  String? readOnlyReason,
  String? createRoute,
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
      createRoute: createRoute,
    );

/// FAQs-style descriptor covering every field type the form must render.
AdminModuleForm demoForm({
  bool canCreate = true,
  bool canEdit = true,
  List<String>? editFields,
}) =>
    AdminModuleForm(
      slug: 'faqs',
      label: 'FAQs Manager',
      canCreate: canCreate,
      canEdit: canEdit,
      fields: const [
        AdminModuleFormField(
          name: 'question',
          label: 'Question',
          type: 'text',
          required: true,
          max: 500,
        ),
        AdminModuleFormField(name: 'answer', label: 'Answer', type: 'textarea'),
        AdminModuleFormField(name: 'email', label: 'Email', type: 'email'),
        AdminModuleFormField(
          name: 'display_order',
          label: 'Display order',
          type: 'int',
          min: 0,
          max: 100000,
        ),
        AdminModuleFormField(
          name: 'status',
          label: 'Status',
          type: 'select',
          options: {'active': 'Active', 'inactive': 'Inactive'},
          defaultValue: 'active',
        ),
        AdminModuleFormField(
          name: 'published_on',
          label: 'Published on',
          type: 'date',
        ),
      ],
      editFields: editFields ??
          const [
            'question',
            'answer',
            'email',
            'display_order',
            'status',
            'published_on',
          ],
    );

/// Pumps [AdminModuleFormPage] behind a real Navigator route so tests can
/// assert the popped result. [popResults] collects what the route returns.
Future<void> pumpForm(
  WidgetTester tester,
  FakeModuleService fake, {
  int? id,
  Map<String, dynamic>? initialRow,
  List<bool?>? popResults,
}) async {
  await tester.pumpWidget(MaterialApp(
    home: Scaffold(
      body: Builder(
        builder: (context) => Center(
          child: ElevatedButton(
            onPressed: () async {
              final result = await Navigator.of(context).push<bool>(
                MaterialPageRoute(
                  // Pages are content-only (AdminShell provides the scaffold
                  // in production), so the harness supplies Material here.
                  builder: (_) => Scaffold(
                    body: AdminModuleFormPage(
                      slug: 'faqs',
                      id: id,
                      service: fake,
                      initialRow: initialRow,
                    ),
                  ),
                ),
              );
              popResults?.add(result);
            },
            child: const Text('open form'),
          ),
        ),
      ),
    ),
  ));
  await tester.tap(find.text('open form'));
  await tester.pumpAndSettle();
}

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
    // The list page is a pushed screen: it must offer a back affordance.
    expect(find.byIcon(Icons.arrow_back), findsOneWidget);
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

  testWidgets(
      'module directory shows the error state (not empty copy) when the catalog fails',
      (tester) async {
    // catalog stays null: fetchCatalog returns null = failure (offline/401/403).
    final fake = FakeModuleService();
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(body: AdminModuleDirectoryPage(service: fake)),
    ));
    await tester.pumpAndSettle();

    expect(find.textContaining('Load nahi hua'), findsOneWidget);
    expect(find.text('Koi module nahi mila'), findsNothing);

    fake.catalog = const [
      AdminModuleSummary(
        slug: 'leads',
        label: 'Leads Manager',
        section: 'crm',
        webUrl: '/admin/leads',
        actionCount: 0,
      ),
    ];
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(find.text('Leads Manager'), findsOneWidget);
  });

  testWidgets('module list keeps stale rows but shows a retry banner when a refresh fails',
      (tester) async {
    final fake = FakeModuleService()
      ..listResult = AdminModuleListResult(
        schema: schema(),
        rows: [
          {'id': 1, 'name': 'Alpha Colony', 'status': 'pending'},
        ],
        page: 1,
        pages: 1,
        total: 1,
      );
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(body: AdminModuleListPage(slug: 'demo', service: fake)),
    ));
    await tester.pumpAndSettle();
    expect(find.text('Alpha Colony'), findsOneWidget);

    // A refresh (debounced search) fails after data was already on screen.
    fake.listError = Exception('offline');
    await tester.enterText(find.byType(TextField), 'alpha');
    await tester.pump(const Duration(milliseconds: 500));
    await tester.pumpAndSettle();

    expect(find.text('Alpha Colony'), findsOneWidget); // stale rows stay
    expect(find.textContaining('Refresh failed'), findsOneWidget);

    // Retry clears the banner once the service recovers.
    fake.listError = null;
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(find.textContaining('Refresh failed'), findsNothing);
  });

  testWidgets('pager buttons are disabled while a page load is in flight',
      (tester) async {
    final fake = FakeModuleService()
      ..listResult = AdminModuleListResult(
        schema: schema(),
        rows: [
          {'id': 1, 'name': 'Alpha Colony', 'status': 'pending'},
        ],
        page: 1,
        pages: 3,
        total: 3,
      );
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(body: AdminModuleListPage(slug: 'demo', service: fake)),
    ));
    await tester.pumpAndSettle();

    final gate = Completer<void>();
    fake.listGate = gate;
    await tester.tap(find.text('Next'));
    await tester.pump();

    OutlinedButton pagerButton(String label) => tester.widget<OutlinedButton>(
        find.widgetWithText(OutlinedButton, label));

    expect(pagerButton('Next').onPressed, isNull);
    expect(pagerButton('Previous').onPressed, isNull);

    gate.complete();
    await tester.pumpAndSettle();
    expect(fake.listCalls, 2);
  });

  testWidgets('global search fans out only to searchable modules and groups results',
      (tester) async {
    final fake = FakeModuleService()
      ..catalog = const [
        AdminModuleSummary(
            slug: 'leads',
            label: 'Leads Manager',
            section: 'crm',
            webUrl: '/admin/leads',
            actionCount: 0,
            searchable: true),
        AdminModuleSummary(
            slug: 'faqs',
            label: 'FAQs Manager',
            section: 'cms',
            webUrl: '/admin/faqs',
            actionCount: 0,
            searchable: true),
        AdminModuleSummary(
            slug: 'gallery-images',
            label: 'Gallery Images',
            section: 'cms',
            webUrl: '/admin/gallery',
            actionCount: 0,
            searchable: false),
      ]
      ..listBySlug = {
        'leads': AdminModuleListResult(
          schema: schema(),
          rows: [
            {'id': 1, 'name': 'Alpha Lead', 'status': 'new'},
          ],
          page: 1,
          pages: 1,
          total: 1,
        ),
        'faqs': AdminModuleListResult(
          schema: schema(),
          rows: [
            {'id': 6, 'name': 'What payment methods?', 'status': 'active'},
          ],
          page: 1,
          pages: 1,
          total: 1,
        ),
      };

    await tester.pumpWidget(MaterialApp(
      home: Scaffold(body: AdminGlobalSearchPage(service: fake)),
    ));
    await tester.enterText(find.byType(TextField), 'alpha');
    await tester.pump(const Duration(milliseconds: 600));
    await tester.pumpAndSettle();

    expect(fake.listCalls, 2); // gallery is not searchable
    expect(find.text('LEADS MANAGER'), findsOneWidget);
    expect(find.text('FAQS MANAGER'), findsOneWidget);
    expect(find.text('Alpha Lead'), findsOneWidget);
    expect(find.text('What payment methods?'), findsOneWidget);
    expect(find.textContaining('2 modules searched'), findsOneWidget);
  });

  testWidgets('section hub shows native vs menu-only status and counts',
      (tester) async {
    final menu = FakeMenuService()
      ..menu = [
        const AdminMenuEntry(
            id: '1',
            name: 'CRM Home',
            url: '/admin/crm',
            section: 'crm',
            orderIndex: 0),
        const AdminMenuEntry(
            id: '2',
            name: 'CRM Settings',
            url: '/admin/crm/settings',
            section: 'crm',
            orderIndex: 1),
        const AdminMenuEntry(
            id: '3',
            name: 'Franchises',
            url: '/admin/franchises',
            section: 'crm',
            orderIndex: 2),
      ];
    final modules = FakeModuleService()..catalog = const [];

    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: AdminSectionHubPage(
          section: 'crm',
          menuService: menu,
          moduleService: modules,
        ),
      ),
    ));
    await tester.pumpAndSettle();

    expect(find.text('3 shown · 2 native · 1 menu-only'), findsOneWidget);
    expect(find.text('NATIVE'), findsNWidgets(2));
    expect(find.text('MENU'), findsOneWidget);
  });

  // ─── Admin Module Engine create/edit form ───

  group('admin module form page', () {
    Future<void> bigSurface(WidgetTester tester) async {
      await tester.binding.setSurfaceSize(const Size(800, 1400));
      addTearDown(() => tester.binding.setSurfaceSize(null));
    }

    testWidgets('renders every field type from the schema', (tester) async {
      await bigSurface(tester);
      final fake = FakeModuleService()..form = demoForm();
      await pumpForm(tester, fake);

      expect(find.text('FAQs Manager'), findsOneWidget);
      expect(find.text('Create record'), findsOneWidget);
      for (final name in const [
        'question',
        'answer',
        'email',
        'display_order',
        'status',
        'published_on',
      ]) {
        expect(find.byKey(ValueKey('field-$name')), findsOneWidget);
      }
      // text + textarea + email + int + date = 5 text inputs, 1 dropdown.
      expect(find.byType(TextFormField), findsNWidgets(5));
      expect(find.byType(DropdownButtonFormField<String>), findsOneWidget);
      expect(find.text('Question *'), findsOneWidget);
      expect(find.text('Active'), findsOneWidget); // select default applied
    });

    testWidgets('required validation blocks submit', (tester) async {
      await bigSurface(tester);
      final fake = FakeModuleService()..form = demoForm();
      await pumpForm(tester, fake);

      await tester.tap(find.text('Create'));
      await tester.pumpAndSettle();

      expect(find.text('Question is required'), findsOneWidget);
      expect(fake.createdPayloads, isEmpty);
    });

    testWidgets('successful create submits typed values and pops true',
        (tester) async {
      await bigSurface(tester);
      final fake = FakeModuleService()..form = demoForm();
      final pops = <bool?>[];
      await pumpForm(tester, fake, popResults: pops);

      await tester.enterText(
          find.byKey(const ValueKey('field-question')), 'What is RERA?');
      await tester.enterText(
          find.byKey(const ValueKey('field-display_order')), '5');
      await tester.enterText(find.byKey(const ValueKey('field-email')),
          'desk@apsdreamhome.com');

      await tester.tap(find.text('Create'));
      await tester.pumpAndSettle();

      expect(fake.createdPayloads, hasLength(1));
      final payload = fake.createdPayloads.single;
      expect(payload['question'], 'What is RERA?');
      expect(payload['display_order'], 5); // int, not the string "5"
      expect(payload['status'], 'active'); // select default was applied
      expect(payload.containsKey('answer'), isFalse); // empty optional omitted
      expect(pops, [true]);
      expect(find.text('Created'), findsOneWidget); // server message snackbar

      // Let the snackbar timer expire so the test ends with no pending timers.
      await tester.pumpAndSettle(const Duration(seconds: 5));
    });

    testWidgets('select choice overrides the default in the payload',
        (tester) async {
      await bigSurface(tester);
      final fake = FakeModuleService()..form = demoForm();
      await pumpForm(tester, fake);

      await tester.tap(find.byType(DropdownButtonFormField<String>));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Inactive').last);
      await tester.pumpAndSettle();
      await tester.enterText(find.byKey(const ValueKey('field-question')), 'Q');

      await tester.tap(find.text('Create'));
      await tester.pumpAndSettle();

      expect(fake.createdPayloads.single['status'], 'inactive');
      await tester.pumpAndSettle(const Duration(seconds: 5));
    });

    testWidgets('edit mode prefills from the row and submits only edit fields',
        (tester) async {
      await bigSurface(tester);
      final fake = FakeModuleService()
        ..form = demoForm(editFields: const ['question', 'status']);
      await pumpForm(
        tester,
        fake,
        id: 7,
        initialRow: {
          'id': 7,
          'question': 'Old question',
          'answer': 'Hidden answer',
          'status': 'inactive',
        },
      );

      expect(find.text('Edit record #7'), findsOneWidget);
      expect(find.text('Old question'), findsOneWidget); // prefilled
      expect(find.byKey(const ValueKey('field-answer')), findsNothing);
      expect(find.text('Inactive'), findsOneWidget);

      await tester.enterText(
          find.byKey(const ValueKey('field-question')), 'New question');
      await tester.tap(find.text('Update'));
      await tester.pumpAndSettle();

      // The row was passed in - no detail fetch was needed.
      expect(fake.detailCalls, 0);
      expect(fake.updatedPayloads, hasLength(1));
      final (id, payload) = fake.updatedPayloads.single;
      expect(id, 7);
      expect(payload, {'question': 'New question', 'status': 'inactive'});
      await tester.pumpAndSettle(const Duration(seconds: 5));
    });

    testWidgets('edit mode without a prefilled row fetches the detail first',
        (tester) async {
      await bigSurface(tester);
      final fake = FakeModuleService()
        ..form = demoForm()
        ..detailResult = AdminModuleDetailResult(
          schema: schema(),
          row: {'id': 7, 'question': 'Fetched question', 'status': 'active'},
        );
      await pumpForm(tester, fake, id: 7);

      expect(fake.detailCalls, 1);
      expect(find.text('Fetched question'), findsOneWidget);
    });

    testWidgets('server field_errors render under their field',
        (tester) async {
      await bigSurface(tester);
      final fake = FakeModuleService()
        ..form = demoForm()
        ..createError = const AdminModuleFormException(
          'Validation failed',
          fieldErrors: {'question': 'Question already exists'},
        );
      await pumpForm(tester, fake);

      await tester.enterText(
          find.byKey(const ValueKey('field-question')), 'Duplicate?');
      await tester.tap(find.text('Create'));
      await tester.pumpAndSettle();

      expect(find.text('Question already exists'), findsOneWidget);
      // Still on the form - nothing popped, nothing submitted successfully.
      expect(find.text('Create'), findsOneWidget);
      expect(fake.createdPayloads, isEmpty);
    });

    testWidgets('generic submit error shows a snackbar', (tester) async {
      await bigSurface(tester);
      final fake = FakeModuleService()
        ..form = demoForm()
        ..createError = const AdminModuleFormException('Allowed nahi hai');
      await pumpForm(tester, fake);

      await tester.enterText(find.byKey(const ValueKey('field-question')), 'Q');
      await tester.tap(find.text('Create'));
      await tester.pumpAndSettle();

      expect(find.text('Allowed nahi hai'), findsOneWidget);
      await tester.pumpAndSettle(const Duration(seconds: 5));
    });

    testWidgets('form without can_create shows no form and no save button',
        (tester) async {
      await bigSurface(tester);
      final fake = FakeModuleService()..form = demoForm(canCreate: false);
      await pumpForm(tester, fake);

      expect(find.text('Permission nahi hai'), findsOneWidget);
      expect(find.text('Create'), findsNothing);
      expect(find.byType(TextFormField), findsNothing);
    });
  });

  group('module engine create/edit wiring', () {
    testWidgets('list shows the Create FAB when the form allows create',
        (tester) async {
      final fake = FakeModuleService()
        ..listResult = AdminModuleListResult(
          schema: schema(),
          rows: [
            {'id': 1, 'name': 'Alpha Colony', 'status': 'pending'},
          ],
          page: 1,
          pages: 1,
          total: 1,
        )
        ..form = demoForm();
      await tester.pumpWidget(MaterialApp(
        home: Scaffold(body: AdminModuleListPage(slug: 'demo', service: fake)),
      ));
      await tester.pumpAndSettle();

      expect(find.byType(FloatingActionButton), findsOneWidget);
      expect(find.text('Create'), findsOneWidget);
      expect(fake.formCalls, 1);
    });

    testWidgets('list hides the Create FAB when create is not allowed',
        (tester) async {
      final fake = FakeModuleService()
        ..listResult = AdminModuleListResult(
          schema: schema(),
          rows: [
            {'id': 1, 'name': 'Alpha Colony', 'status': 'pending'},
          ],
          page: 1,
          pages: 1,
          total: 1,
        )
        ..form = demoForm(canCreate: false);
      await tester.pumpWidget(MaterialApp(
        home: Scaffold(body: AdminModuleListPage(slug: 'demo', service: fake)),
      ));
      await tester.pumpAndSettle();

      expect(find.byType(FloatingActionButton), findsNothing);
    });

    testWidgets('detail shows the Edit button when the form allows edit',
        (tester) async {
      final fake = FakeModuleService()
        ..form = demoForm()
        ..detailResult = AdminModuleDetailResult(
          schema: schema(),
          row: {'id': 7, 'name': 'Plot file', 'notes': 'hello'},
        );
      await tester.pumpWidget(MaterialApp(
        home: Scaffold(
          body: AdminModuleDetailPage(slug: 'demo', id: 7, service: fake),
        ),
      ));
      await tester.pumpAndSettle();

      expect(find.text('Edit'), findsOneWidget);
    });

    testWidgets('detail hides the Edit button when edit is not allowed',
        (tester) async {
      final fake = FakeModuleService()
        ..form = demoForm(canEdit: false)
        ..detailResult = AdminModuleDetailResult(
          schema: schema(),
          row: {'id': 7, 'name': 'Plot file', 'notes': 'hello'},
        );
      await tester.pumpWidget(MaterialApp(
        home: Scaffold(
          body: AdminModuleDetailPage(slug: 'demo', id: 7, service: fake),
        ),
      ));
      await tester.pumpAndSettle();

      expect(find.text('Edit'), findsNothing);
    });
  });

  testWidgets('truncated CSV export warns before sharing', (tester) async {
    final fake = FakeModuleService()
      ..listResult = AdminModuleListResult(
        schema: schema(),
        rows: [
          {'id': 1, 'name': 'Alpha', 'status': 'x'},
        ],
        page: 1,
        pages: 1,
        total: 1,
      )
      ..exportResult = (bytes: const [65, 66], truncated: true);
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(body: AdminModuleListPage(slug: 'demo', service: fake)),
    ));
    await tester.pumpAndSettle();

    await tester.tap(find.byTooltip('Export CSV'));
    await tester.pumpAndSettle();
    expect(find.text('Export partial hai'), findsOneWidget);

    await tester.tap(find.text('Cancel'));
    await tester.pumpAndSettle();
    expect(find.text('Export partial hai'), findsNothing);
  });

  testWidgets('server field errors render inline on the form', (tester) async {
    final fake = FakeModuleService()
      ..form = const AdminModuleForm(
        slug: 'demo',
        label: 'Demo Desk',
        canCreate: true,
        fields: [
          AdminModuleFormField(name: 'question', label: 'Question'),
        ],
        editFields: ['question'],
      )
      ..createError = const AdminModuleFormException(
        'Validation failed',
        fieldErrors: {'question': 'Server says no'},
      );
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(body: AdminModuleFormPage(slug: 'demo', service: fake)),
    ));
    await tester.pumpAndSettle();

    await tester.enterText(find.byType(TextFormField).first, 'hello');
    await tester.tap(find.widgetWithText(ElevatedButton, 'Create'));
    await tester.pumpAndSettle();

    expect(find.text('Server says no'), findsOneWidget);
  });

  // ─── Schema create_route ───

  test('schema parses create_route and degrades unusable values to null', () {
    expect(
      AdminModuleSchema.fromJson({'create_route': '/admin/users/create'})
          .createRoute,
      '/admin/users/create',
    );
    expect(AdminModuleSchema.fromJson(const {}).createRoute, isNull);
    expect(AdminModuleSchema.fromJson({'create_route': ''}).createRoute, isNull);
    expect(AdminModuleSchema.fromJson({'create_route': 42}).createRoute, isNull);
    expect(
      AdminModuleSchema.fromJson({'create_route': 'admin/users/create'})
          .createRoute,
      isNull,
    );
  });

  // ─── List Create FAB via create_route ───

  AdminModuleListResult oneRowList({String? createRoute}) =>
      AdminModuleListResult(
        schema: schema(createRoute: createRoute),
        rows: [
          {'id': 1, 'name': 'Sanjay Bansal', 'status': 'active'},
        ],
        page: 1,
        pages: 1,
        total: 1,
      );

  testWidgets(
      'list shows the Create FAB for a schema create_route and reloads after a true pop',
      (tester) async {
    final fake = FakeModuleService()
      ..listResult = oneRowList(createRoute: '/admin/users/create');
    // No form descriptor: the create_route is the only create entry point.
    final router = GoRouter(
      initialLocation: '/admin/modules/users',
      routes: [
        GoRoute(
          path: '/admin/modules/:slug',
          builder: (context, state) => Scaffold(
            body: AdminModuleListPage(
              slug: state.pathParameters['slug'] ?? '',
              service: fake,
            ),
          ),
        ),
        GoRoute(
          path: '/admin/users/create',
          builder: (context, state) => Scaffold(
            body: Center(
              child: ElevatedButton(
                onPressed: () => context.pop(true),
                child: const Text('finish create'),
              ),
            ),
          ),
        ),
      ],
    );
    addTearDown(router.dispose);
    await tester.pumpWidget(MaterialApp.router(routerConfig: router));
    await tester.pumpAndSettle();

    expect(find.byType(FloatingActionButton), findsOneWidget);
    await tester.tap(find.text('Create'));
    await tester.pumpAndSettle();
    expect(find.text('finish create'), findsOneWidget);

    await tester.tap(find.text('finish create'));
    await tester.pumpAndSettle();
    expect(fake.listCalls, 2); // the list reloaded after create returned true
  });

  testWidgets('list hides the Create FAB when there is no form and no create_route',
      (tester) async {
    final fake = FakeModuleService()..listResult = oneRowList();
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(body: AdminModuleListPage(slug: 'demo', service: fake)),
    ));
    await tester.pumpAndSettle();

    expect(find.byType(FloatingActionButton), findsNothing);
    expect(fake.formCalls, 1);
  });

  // ─── Admin Create User screen ───

  Future<void> pumpCreateUser(
    WidgetTester tester,
    FakeModuleService fake, {
    List<bool?>? popResults,
  }) async {
    await tester.binding.setSurfaceSize(const Size(800, 1600));
    addTearDown(() => tester.binding.setSurfaceSize(null));
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: Builder(
          builder: (context) => Center(
            child: ElevatedButton(
              onPressed: () async {
                final result = await Navigator.of(context).push<bool>(
                  MaterialPageRoute(
                    builder: (_) =>
                        Scaffold(body: AdminUserCreatePage(service: fake)),
                  ),
                );
                popResults?.add(result);
              },
              child: const Text('open create user'),
            ),
          ),
        ),
      ),
    ));
    await tester.tap(find.text('open create user'));
    await tester.pumpAndSettle();
  }

  Future<void> fillCreateUserForm(
    WidgetTester tester, {
    String role = 'Customer',
    String name = 'Full Name',
    String email = 'a@b.com',
    String phone = '9876543210',
    String password = 'secret123',
    String city = '',
  }) async {
    await tester.tap(find.byKey(const ValueKey('field-role')));
    await tester.pumpAndSettle();
    await tester.tap(find.text(role).last);
    await tester.pumpAndSettle();
    await tester.enterText(find.byKey(const ValueKey('field-name')), name);
    await tester.enterText(find.byKey(const ValueKey('field-email')), email);
    await tester.enterText(find.byKey(const ValueKey('field-phone')), phone);
    await tester.enterText(
        find.byKey(const ValueKey('field-password')), password);
    if (city.isNotEmpty) {
      await tester.enterText(find.byKey(const ValueKey('field-city')), city);
    }
    await tester.pump();
  }

  group('admin create user page', () {
    testWidgets('renders the roles served by the API', (tester) async {
      final fake = FakeModuleService()
        ..userRoles = const [
          AdminUserRole(value: 'customer', label: 'Customer'),
          AdminUserRole(value: 'associate', label: 'Associate'),
          AdminUserRole(value: 'agent', label: 'Agent'),
          AdminUserRole(value: 'employee', label: 'Employee'),
        ];
      await pumpCreateUser(tester, fake);

      expect(fake.rolesCalls, 1);
      await tester.tap(find.byKey(const ValueKey('field-role')));
      await tester.pumpAndSettle();
      for (final label in const [
        'Customer',
        'Associate',
        'Agent',
        'Employee',
      ]) {
        expect(find.text(label), findsWidgets);
      }
    });

    testWidgets('roles load failure shows the retry state', (tester) async {
      final fake = FakeModuleService()..rolesError = Exception('offline');
      await pumpCreateUser(tester, fake);

      expect(find.textContaining('Load nahi hua'), findsOneWidget);
      await tester.tap(find.text('Retry'));
      await tester.pumpAndSettle();
      expect(fake.rolesCalls, 2);
    });

    testWidgets('submits the contract payload and pops true', (tester) async {
      final fake = FakeModuleService()
        ..userRoles = const [
          AdminUserRole(value: 'customer', label: 'Customer'),
          AdminUserRole(value: 'agent', label: 'Agent'),
        ];
      final pops = <bool?>[];
      await pumpCreateUser(tester, fake, popResults: pops);

      await fillCreateUserForm(
        tester,
        role: 'Agent',
        city: 'Gorakhpur',
      );
      await tester.tap(find.byKey(const ValueKey('submit-user')));
      await tester.pumpAndSettle();

      expect(fake.createdUsers, hasLength(1));
      expect(fake.createdUsers.single, {
        'role': 'agent',
        'name': 'Full Name',
        'email': 'a@b.com',
        'phone': '9876543210',
        'password': 'secret123',
        'city': 'Gorakhpur',
      });
      expect(pops, [true]);
      expect(find.text('User created'), findsOneWidget); // green snackbar
      // Let the snackbar timer expire so the test ends with no pending timers.
      await tester.pumpAndSettle(const Duration(seconds: 5));
    });

    testWidgets('validation blocks empty required fields', (tester) async {
      final fake = FakeModuleService()
        ..userRoles = const [
          AdminUserRole(value: 'customer', label: 'Customer'),
        ];
      await pumpCreateUser(tester, fake);

      await tester.ensureVisible(find.byKey(const ValueKey('submit-user')));
      await tester.tap(find.byKey(const ValueKey('submit-user')));
      await tester.pumpAndSettle();

      expect(find.text('Role is required'), findsOneWidget);
      expect(find.text('Name is required'), findsOneWidget);
      expect(find.text('Email is required'), findsOneWidget);
      expect(find.text('Phone is required'), findsOneWidget);
      expect(find.text('Password is required'), findsOneWidget);
      expect(fake.createdUsers, isEmpty);
    });

    testWidgets('rejects a short password and a non-10-digit phone',
        (tester) async {
      final fake = FakeModuleService()
        ..userRoles = const [
          AdminUserRole(value: 'customer', label: 'Customer'),
        ];
      await pumpCreateUser(tester, fake);

      await fillCreateUserForm(tester, phone: '12345', password: '123');
      await tester.tap(find.byKey(const ValueKey('submit-user')));
      await tester.pumpAndSettle();

      expect(find.text('Phone must be 10 digits'), findsOneWidget);
      expect(
        find.text('Password must be at least 6 characters'),
        findsOneWidget,
      );
      expect(fake.createdUsers, isEmpty);
    });

    testWidgets('shows the password strength hint while typing',
        (tester) async {
      final fake = FakeModuleService()
        ..userRoles = const [
          AdminUserRole(value: 'customer', label: 'Customer'),
        ];
      await pumpCreateUser(tester, fake);

      await tester.enterText(
          find.byKey(const ValueKey('field-password')), 'abc123');
      await tester.pump();

      expect(find.textContaining('Strength: Weak'), findsOneWidget);
    });

    testWidgets('shows the server error when create is rejected',
        (tester) async {
      final fake = FakeModuleService()
        ..userRoles = const [
          AdminUserRole(value: 'customer', label: 'Customer'),
        ]
        ..createUserError =
            const AdminModuleFormException('Phone already registered');
      await pumpCreateUser(tester, fake);

      await fillCreateUserForm(tester);
      await tester.tap(find.byKey(const ValueKey('submit-user')));
      await tester.pumpAndSettle();

      expect(find.text('Phone already registered'), findsOneWidget);
      // Still on the form - nothing popped.
      expect(find.byKey(const ValueKey('submit-user')), findsOneWidget);
      expect(fake.createdUsers, isEmpty);
    });
  });
}
