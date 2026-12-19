import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/core/services/admin_menu_service.dart';
import 'package:apsdreamhome_app_v2/data/models/admin_module_models.dart';

AdminMenuEntry entry(String url, [String section = 'finance']) => AdminMenuEntry(
      id: '1',
      name: url,
      url: url,
      section: section,
      orderIndex: 0,
    );

void main() {
  group('AdminModuleIndex', () {
    final index = AdminModuleIndex.fromSummaries(const [
      AdminModuleSummary(
        slug: 'invoices',
        label: 'Invoices',
        section: 'finance',
        webUrl: '/admin/invoices',
        actionCount: 0,
      ),
      AdminModuleSummary(
        slug: 'budgets',
        label: 'Budgets',
        section: 'finance',
        webUrl: '/admin/budgets',
        actionCount: 0,
      ),
      AdminModuleSummary(
        slug: 'budget-planning',
        label: 'Budget planning',
        section: 'finance',
        webUrl: '/admin/budgets/planning',
        actionCount: 0,
      ),
    ]);

    test('exact URL wins', () {
      expect(index.slugForUrl('/admin/invoices'), 'invoices');
    });

    test('longest prefix wins for sub-pages', () {
      expect(index.slugForUrl('/admin/budgets/planning'), 'budget-planning');
      expect(index.slugForUrl('/admin/budgets/42'), 'budgets');
      expect(index.slugForUrl('/admin/invoices/9/view'), 'invoices');
    });

    test('unknown URL has no module', () {
      expect(index.slugForUrl('/admin/unknown'), isNull);
    });
  });

  group('menu resolution', () {
    const index = AdminModuleIndex(byExactUrl: {'/admin/franchises': 'franchises'});

    test('module route beats the section hub', () {
      expect(routeForEntry(entry('/admin/franchises'), index),
          '/admin/modules/franchises');
    });

    test('section hub is the native fallback, never empty', () {
      expect(routeForEntry(entry('/admin/nope', 'legal')), '/admin/sections/legal');
    });

    test('bespoke alias still wins', () {
      expect(routeForEntry(entry('/admin/support-tickets'), index),
          '/admin/support-tickets');
    });
  });

  group('schema parsing', () {
    test('parses filters and actions from the API envelope', () {
      final schema = AdminModuleSchema.fromJson({
        'slug': 'leads',
        'label': 'Leads Manager',
        'section': 'crm',
        'web_url': '/admin/leads',
        'read_only_reason': 'Workflow stays on the desk.',
        'list_columns': ['id', 'name', 'status'],
        'detail_columns': ['id', 'name'],
        'searchable': ['name'],
        'filters': {
          'status': {'new': 'New', 'contacted': 'Contacted'},
        },
        'actions': [
          {
            'key': 'publish',
            'label': 'Publish',
            'options': {'published': 'Published'},
            'confirm': true,
          },
        ],
      });
      expect(schema.slug, 'leads');
      expect(schema.filters['status']?['contacted'], 'Contacted');
      expect(schema.actions.single.confirm, isTrue);
      expect(schema.hasSearch, isTrue);
    });

    test('nulls degrade safely', () {
      final schema = AdminModuleSchema.fromJson(const {});
      expect(schema.filters, isEmpty);
      expect(schema.actions, isEmpty);
      expect(schema.hasSearch, isFalse);
    });

    test('service actions parse as service kind (no value picker)', () {
      final schema = AdminModuleSchema.fromJson({
        'slug': 'leads',
        'actions': [
          {
            'key': 'rescore-churn',
            'label': 'Re-score churn risk',
            'type': 'service',
            'options': {},
            'confirm': false,
          },
        ],
      });
      expect(schema.actions.single.isService, isTrue);
      expect(schema.actions.single.options, isEmpty);
    });
  });

  group('form descriptor parsing', () {
    test('parses fields, options, defaults and edit fields', () {
      final form = AdminModuleForm.fromJson({
        'slug': 'faqs',
        'label': 'FAQs Manager',
        'can_create': true,
        'can_edit': true,
        'fields': [
          {
            'name': 'question',
            'label': 'Question',
            'type': 'text',
            'required': true,
            'max': 500,
            'min': null,
            'options': {},
            'default': null,
            'help': 'Customer-facing text',
          },
          {
            'name': 'status',
            'label': 'Status',
            'type': 'select',
            'options': {'active': 'Active', 'inactive': 'Inactive'},
            'default': 'active',
          },
        ],
        'edit_fields': ['question'],
      });

      expect(form.slug, 'faqs');
      expect(form.label, 'FAQs Manager');
      expect(form.canCreate, isTrue);
      expect(form.canEdit, isTrue);
      expect(form.fields, hasLength(2));
      final question = form.fieldByName('question')!;
      expect(question.required, isTrue);
      expect(question.max, 500);
      expect(question.min, isNull);
      expect(question.help, 'Customer-facing text');
      final status = form.fieldByName('status')!;
      expect(status.isSelect, isTrue);
      expect(status.options['active'], 'Active');
      expect(status.defaultValue, 'active');
      expect(form.editableFields.map((f) => f.name), ['question']);
    });

    test('nulls degrade safely', () {
      final form = AdminModuleForm.fromJson(const {});
      expect(form.canCreate, isFalse);
      expect(form.canEdit, isFalse);
      expect(form.fields, isEmpty);
      expect(form.editFields, isEmpty);
      expect(form.editableFields, isEmpty);
      expect(form.fieldByName('nope'), isNull);
    });

    test('missing edit_fields falls back to every field', () {
      final form = AdminModuleForm.fromJson({
        'fields': [
          {'name': 'a', 'label': 'A'},
          {'name': 'b', 'label': 'B', 'max': '20'}, // string max coerces
        ],
      });
      expect(form.editFields, ['a', 'b']);
      expect(form.fields.last.max, 20);
      expect(form.fields.last.type, 'text'); // missing type default
    });

    test('fields without a name are dropped', () {
      final form = AdminModuleForm.fromJson({
        'fields': [
          {'label': 'Nameless'},
          {'name': 'ok', 'label': 'OK'},
        ],
      });
      expect(form.fields.map((f) => f.name), ['ok']);
    });
  });

  group('display helpers', () {
    test('humanizeAdminKey', () {
      expect(humanizeAdminKey('approval_status'), 'Approval status');
    });

    test('adminRowTitle prefers name-ish columns', () {
      expect(adminRowTitle({'id': 5, 'subject': 'Water issue'}), 'Water issue');
      expect(adminRowTitle({'id': 5, 'status': 'open'}), 'open');
      expect(adminRowTitle({'id': 5}), '#5');
    });

    test('status colors map known families', () {
      expect(adminStatusColors('approved').$2, const Color(0xFF166534));
      expect(adminStatusColors('rejected').$2, const Color(0xFF991B1B));
      expect(adminStatusColors('pending').$2, const Color(0xFF92400E));
    });
  });
}
