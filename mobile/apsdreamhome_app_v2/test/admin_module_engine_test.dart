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
