import 'package:flutter_test/flutter_test.dart';
import 'package:apsdreamhome_app_v2/core/services/admin_menu_service.dart';
import 'package:apsdreamhome_app_v2/data/models/admin_module_models.dart';

AdminMenuEntry e(String url) =>
    AdminMenuEntry(id: '1', name: url, url: url, section: 'main', orderIndex: 0);

void main() {
  group('admin menu alias resolution', () {
    test('exact implemented screens resolve natively', () {
      expect(routeForEntry(e('/admin')), '/admin');
      expect(routeForEntry(e('/admin/crm')), '/admin/crm');
      expect(routeForEntry(e('/admin/site-visits')), '/admin/site-visits');
      expect(routeForEntry(e('/admin/work-zones')), '/admin/work-zones');
    });

    test('sub-pages resolve via longest prefix to their desk', () {
      expect(routeForEntry(e('/admin/crm/leads/123')), '/admin/crm');
      expect(routeForEntry(e('/admin/leads')), '/admin/crm');
      expect(routeForEntry(e('/admin/hrm/employees/5')), '/admin/employees');
      expect(routeForEntry(e('/admin/finance/invoices/9')), '/admin/accounts');
      expect(
        routeForEntry(e('/admin/payout-batches/42')),
        '/admin/payout-batches',
      );
    });

    test('parity desks built for mobile resolve natively', () {
      expect(routeForEntry(e('/admin/crm/assignments')),
          '/admin/assignment-approvals');
      expect(routeForEntry(e('/admin/legal-approval')), '/admin/legal-approvals');
      expect(routeForEntry(e('/admin/department-requests')),
          '/admin/department-requests');
      expect(routeForEntry(e('/admin/department-requests/my-requests')),
          '/admin/department-requests');
      expect(routeForEntry(e('/admin/recruitment')), '/admin/job-applications');
      expect(routeForEntry(e('/admin/recruitment/5/applications')),
          '/admin/job-applications');
      expect(routeForEntry(e('/admin/disbursement/queue')),
          '/admin/disbursements');
      expect(routeForEntry(e('/admin/kyc')), '/admin/kyc');
      expect(routeForEntry(e('/admin/inquiries')), '/admin/inquiries');
      expect(routeForEntry(e('/admin/mlm/withdrawals')),
          '/admin/payout-requests');
      expect(routeForEntry(e('/admin/sponsor-change-requests')),
          '/admin/sponsor-change-requests');
    });

    test('unregistered entries land on their native section hub', () {
      // No native data screen yet: the drawer opens the section hub (native),
      // never the '/admin' dashboard dump and never a browser-only dead end.
      expect(routeForEntry(e('/admin/franchises')), '/admin/sections/main');
      expect(routeForEntry(e('/admin/ai-system')), '/admin/sections/main');
      expect(routeForEntry(e('/admin/iot/devices')), '/admin/sections/main');
      expect(isNativeEntry(e('/admin/franchises')), isFalse);
    });

    test('catalog module mapping wins over the section hub', () {
      const index = AdminModuleIndex(
        byExactUrl: {'/admin/franchises': 'franchises'},
      );
      expect(routeForEntry(e('/admin/franchises'), index),
          '/admin/modules/franchises');
      expect(isNativeEntry(e('/admin/franchises'), index), isTrue);
    });

    test('filter keeps every granted entry (menu mirrors the web)', () {
      final entries = [
        e('/admin'),
        e('/admin/franchises'),
        e('/admin/crm/leads'),
      ];
      expect(filterAppMenuEntries(entries).length, 3);
    });

    test('web URL is absolute against the configured base', () {
      final url = webUrlForEntry(e('/admin/franchises'));
      expect(url.endsWith('/admin/franchises'), isTrue);
      expect(url.startsWith('http'), isTrue);
    });
  });

  group('dashboard family', () {
    // Every role/overview dashboard URL the web sidebar carries, mapped to
    // the one native admin dashboard (design: reuse AdminDashboardPage's
    // live counters instead of a per-role wrapper duplicating its widgets).
    const adminDashboardUrls = <String>[
      '/admin/dashboard',
      '/admin/dashboard/agent',
      '/admin/dashboard/builder',
      '/admin/dashboard/ceo',
      '/admin/dashboard/cfo',
      '/admin/dashboard/cm',
      '/admin/dashboard/coo',
      '/admin/dashboard/cto',
      '/admin/dashboard/director',
      '/admin/dashboard/finance',
      '/admin/dashboard/hr',
      '/admin/dashboard/it',
      '/admin/dashboard/marketing',
      '/admin/dashboard/operations',
      '/admin/dashboard/sales',
      '/admin/dashboard/superadmin',
      '/admin/agent-dashboard',
      '/admin/builder-dashboard',
      '/admin/ceo-dashboard',
      '/admin/cfo-dashboard',
      '/admin/sales-dashboard',
      '/admin/erp',
      '/admin/mlm',
      '/admin/backoffice',
      '/admin/tenants/dashboard',
      '/admin/ai-calling/dashboard',
    ];

    test('every dashboard URL resolves to the native admin dashboard', () {
      for (final url in adminDashboardUrls) {
        expect(routeForEntry(e(url)), '/admin', reason: url);
        expect(isNativeEntry(e(url)), isTrue, reason: url);
      }
    });

    test('notification dashboard opens the notifications feed', () {
      // Deliberate exception: it is a notification feed, not a dashboard.
      expect(routeForEntry(e('/admin/notification-dashboard')), '/notifications');
    });

    test('telecalling dashboard opens the native telecaller desk', () {
      expect(
        routeForEntry(e('/admin/telecalling/dashboard')),
        '/telecaller/dashboard',
      );
    });

    test('dashboard aliases are exact - sibling pages are not swallowed', () {
      // No '/admin/dashboard' prefix rule exists, so real data/utility pages
      // under the same path keep their own destination (section hub here).
      for (final url in const [
        '/admin/dashboard/leads',
        '/admin/dashboard/customize',
        '/admin/dashboard/widgets',
        '/admin/dashboard-something',
        '/admin/erp/overview',
        '/admin/mlm/genealogy',
        '/admin/backoffice/attendance',
        '/admin/ceo-dashboard/settings',
        '/admin/tenants/dashboard/extra',
      ]) {
        expect(routeForEntry(e(url)), isNot('/admin'), reason: url);
      }
    });

    test('dashboards with a more specific native desk keep it', () {
      // Deliberate exceptions: real desks already resolved before this map.
      expect(routeForEntry(e('/admin/finance')), '/admin/accounts');
      expect(routeForEntry(e('/admin/finance/cash-book')), '/admin/accounts');
      expect(routeForEntry(e('/admin/crm/role-dashboard')), '/admin/crm');
    });
  });
}
