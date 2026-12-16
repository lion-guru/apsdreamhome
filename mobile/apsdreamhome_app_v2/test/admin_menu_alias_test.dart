import 'package:flutter_test/flutter_test.dart';
import 'package:apsdreamhome_app_v2/core/services/admin_menu_service.dart';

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

    test('unimplemented entries have no silent dashboard fallback', () {
      // No app screen: route must be empty (shell opens the web page),
      // never the '/admin' dashboard dump.
      expect(routeForEntry(e('/admin/franchises')), '');
      expect(routeForEntry(e('/admin/ai-system')), '');
      expect(routeForEntry(e('/admin/iot/devices')), '');
      expect(isNativeEntry(e('/admin/franchises')), isFalse);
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
}
