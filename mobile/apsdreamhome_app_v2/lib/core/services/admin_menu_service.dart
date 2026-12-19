import 'package:flutter/material.dart';

import '../constants/app_constants.dart';
import 'api_service.dart';
import '../utils/parse_helpers.dart';
import '../../data/models/admin_module_models.dart';

/// One admin sidebar entry straight from the web database
/// (admin_menu_items), already permission-resolved (can_view = 1)
/// for the signed-in role by the server.
class AdminMenuEntry {
  final String id;
  final String name;
  final String url;
  final String section;
  final int orderIndex;

  const AdminMenuEntry({
    required this.id,
    required this.name,
    required this.url,
    required this.section,
    required this.orderIndex,
  });

  factory AdminMenuEntry.fromJson(Map<String, dynamic> json) => AdminMenuEntry(
        id: '${json['id']}',
        name: (json['name'] ?? '').toString(),
        url: (json['url'] ?? '').toString(),
        section: (json['section'] ?? 'main').toString(),
        orderIndex: parseInt(json['order_index']),
      );
}

/// A screen the mobile app implements, keyed by the web DB menu URL.
/// Items absent from this map (and from prefix rules below) still
/// render in the drawer as honest "opens on website" entries — the
/// menu mirrors the web sidebar completely instead of silently
/// dropping 400+ of the 440 granted entries.
class AdminScreenAlias {
  final String route;
  final IconData icon;

  const AdminScreenAlias(this.route, this.icon);
}

/// Web admin URL -> app-native screen. Everything the mobile app really
/// has a page for, keyed the same way as the web admin sidebar.
const Map<String, AdminScreenAlias> adminScreenAliases = {
  '/admin': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/crm': AdminScreenAlias('/admin/crm', Icons.campaign_outlined),
  '/admin/leads': AdminScreenAlias('/admin/crm', Icons.person_search_outlined),
  '/admin/bookings': AdminScreenAlias('/admin/bookings', Icons.book_online_outlined),
  '/admin/customers': AdminScreenAlias('/admin/customers', Icons.people_outline),
  '/admin/reports': AdminScreenAlias('/admin/reports', Icons.assessment_outlined),
  '/admin/colonies': AdminScreenAlias('/admin/colonies', Icons.location_city_outlined),
  '/admin/plots': AdminScreenAlias('/admin/plots', Icons.map_outlined),
  '/admin/employees': AdminScreenAlias('/admin/employees', Icons.group_outlined),
  '/admin/commissions': AdminScreenAlias('/admin/commissions', Icons.account_balance_wallet_outlined),
  '/admin/payouts': AdminScreenAlias('/admin/payouts', Icons.payments_outlined),
  '/admin/accounts': AdminScreenAlias('/admin/accounts', Icons.account_balance_outlined),
  '/admin/settings': AdminScreenAlias('/admin/settings', Icons.settings_outlined),
  '/admin/analytics': AdminScreenAlias('/admin/analytics', Icons.analytics_outlined),
  '/admin/marketing': AdminScreenAlias('/admin/marketing', Icons.campaign_rounded),
  '/admin/bulk-marketing': AdminScreenAlias('/admin/bulk-marketing', Icons.campaign_outlined),
  '/admin/invoices': AdminScreenAlias('/admin/invoices', Icons.receipt_long_outlined),
  '/admin/ledger': AdminScreenAlias('/admin/ledger', Icons.menu_book_outlined),
  '/admin/emi': AdminScreenAlias('/admin/emi', Icons.request_page_outlined),
  '/admin/tools': AdminScreenAlias('/admin/tools', Icons.build_outlined),
  '/admin/payout-batches': AdminScreenAlias('/admin/payout-batches', Icons.outbox_outlined),
  '/admin/colony-progress': AdminScreenAlias('/admin/colony-progress', Icons.timeline_outlined),
  '/admin/material-inventory': AdminScreenAlias('/admin/material-inventory', Icons.inventory_2_outlined),
  '/admin/auto-payout': AdminScreenAlias('/admin/auto-payout', Icons.autorenew_outlined),
  '/admin/site-visits': AdminScreenAlias('/admin/site-visits', Icons.directions_car_outlined),
  '/admin/work-zones': AdminScreenAlias('/admin/work-zones', Icons.my_location_outlined),
  '/admin/dev-tools': AdminScreenAlias('/admin/dev-tools', Icons.developer_mode_outlined),
  '/admin/profile': AdminScreenAlias('/admin/profile', Icons.person_outline),
  // Desks built in the mobile-admin parity program (web URL -> native screen).
  '/admin/crm/assignments': AdminScreenAlias('/admin/assignment-approvals', Icons.task_alt),
  '/admin/legal-approval': AdminScreenAlias('/admin/legal-approvals', Icons.gavel),
  '/admin/department-requests': AdminScreenAlias('/admin/department-requests', Icons.hub_outlined),
  '/admin/recruitment': AdminScreenAlias('/admin/job-applications', Icons.work_outline),
  '/admin/disbursement/queue': AdminScreenAlias('/admin/disbursements', Icons.payments_outlined),
  '/admin/kyc': AdminScreenAlias('/admin/kyc', Icons.verified_user_outlined),
  '/admin/inquiries': AdminScreenAlias('/admin/inquiries', Icons.mark_email_read_outlined),
  '/admin/mlm/withdrawals': AdminScreenAlias('/admin/payout-requests', Icons.payments_outlined),
  '/admin/sponsor-change-requests': AdminScreenAlias('/admin/sponsor-change-requests', Icons.swap_horiz),
  '/admin/agreements': AdminScreenAlias('/admin/agreements-desk', Icons.description_outlined),
  // Existing bespoke desks that the alias map never listed (found by the
  // 2026-12-17 parity audit): without these the drawer sent users to the web
  // page even though a native screen existed.
  '/admin/support-tickets': AdminScreenAlias('/admin/support-tickets', Icons.support_agent_outlined),
  '/admin/hrm/leave': AdminScreenAlias('/admin/leave-requests', Icons.event_busy_outlined),
  '/admin/salary/advances': AdminScreenAlias('/admin/salary-advances', Icons.savings_outlined),
  '/admin/shift-roster/overtime-requests': AdminScreenAlias('/admin/overtime-requests', Icons.more_time_outlined),
  '/admin/expense-reimbursement': AdminScreenAlias('/admin/expense-claims', Icons.receipt_long_outlined),
  '/admin/salary/reimbursements': AdminScreenAlias('/admin/expense-claims', Icons.receipt_long_outlined),
  '/admin/legal/disputes': AdminScreenAlias('/admin/legal-disputes', Icons.gavel),
  '/admin/noc-registry': AdminScreenAlias('/admin/noc-registry', Icons.verified_outlined),
  '/admin/users': AdminScreenAlias('/admin/employees', Icons.group_outlined),
  '/admin/accounting': AdminScreenAlias('/admin/accounts', Icons.account_balance_outlined),
  '/admin/careers/manage': AdminScreenAlias('/admin/job-applications', Icons.work_outline),
  // Employee self-service URLs that appear in the admin sidebar -> the
  // native employee portal screen when one exists (admin can open them).
  '/employee/dashboard': AdminScreenAlias('/employee/dashboard', Icons.dashboard_outlined),
  '/employee/profile': AdminScreenAlias('/employee/profile', Icons.person_outline),
  '/employee/tasks': AdminScreenAlias('/employee/tasks', Icons.task_outlined),
  '/employee/leaves': AdminScreenAlias('/employee/leave', Icons.event_busy_outlined),
  '/employee/leads': AdminScreenAlias('/employee/crm', Icons.campaign_outlined),
  '/employee/self-service/leave-calendar': AdminScreenAlias('/employee/leave', Icons.event_busy_outlined),
  // Role dashboards: the employee shell's dashboard is the mobile equivalent.
  '/employee/dashboard-overview': AdminScreenAlias('/employee/dashboard', Icons.dashboard_outlined),
  '/employee/hr-dashboard': AdminScreenAlias('/employee/dashboard', Icons.dashboard_outlined),
  '/employee/finance-dashboard': AdminScreenAlias('/employee/dashboard', Icons.dashboard_outlined),
  '/employee/sales-dashboard': AdminScreenAlias('/employee/dashboard', Icons.dashboard_outlined),
  '/employee/it-dashboard': AdminScreenAlias('/employee/dashboard', Icons.dashboard_outlined),
  '/employee/ops-dashboard': AdminScreenAlias('/employee/dashboard', Icons.dashboard_outlined),
  '/employee/legal-dashboard': AdminScreenAlias('/employee/dashboard', Icons.dashboard_outlined),
  '/employee/land-dashboard': AdminScreenAlias('/employee/dashboard', Icons.dashboard_outlined),
  '/employee/marketing-dashboard': AdminScreenAlias('/employee/dashboard', Icons.dashboard_outlined),
  '/employee/ca-dashboard': AdminScreenAlias('/employee/dashboard', Icons.dashboard_outlined),
  '/employee/attendance': AdminScreenAlias('/employee/attendance-history', Icons.fingerprint),
  '/employee/payroll': AdminScreenAlias('/employee/payslips', Icons.request_page_outlined),
  '/employee/self-service/payslips': AdminScreenAlias('/employee/payslips', Icons.request_page_outlined),
  '/employee/self-service/expenses': AdminScreenAlias('/employee/reimbursements', Icons.receipt_long_outlined),
  '/employee/self-service': AdminScreenAlias('/employee/self-service', Icons.apps_outlined),
  // Employee self-service subpages that now have native screens (built 2026-12-19).
  '/employee/self-service/announcements': AdminScreenAlias('/employee/self-service/announcements', Icons.campaign_outlined),
  '/employee/self-service/advances': AdminScreenAlias('/employee/self-service/advances', Icons.savings_outlined),
  '/employee/self-service/overtime': AdminScreenAlias('/employee/self-service/overtime', Icons.more_time_outlined),
  '/employee/self-service/encashment': AdminScreenAlias('/employee/self-service/encashment', Icons.event_available_outlined),
  '/employee/self-service/shift-swaps': AdminScreenAlias('/employee/self-service/shift-swaps', Icons.swap_horiz),
  '/employee/self-service/helpdesk': AdminScreenAlias('/employee/self-service/helpdesk', Icons.support_agent_outlined),
  '/employee/self-service/grievances': AdminScreenAlias('/employee/self-service/grievances', Icons.report_problem_outlined),
  '/employee/self-service/training': AdminScreenAlias('/employee/self-service/training', Icons.school_outlined),
  '/employee/self-service/assets': AdminScreenAlias('/employee/self-service/assets', Icons.inventory_2_outlined),
  // Service-enquiry family -> the generic service desk, pre-selected.
  '/admin/rental-enquiries': AdminScreenAlias('/admin/service-desks/rental', Icons.home_work_outlined),
  '/admin/moving-requests': AdminScreenAlias('/admin/service-desks/moving', Icons.local_shipping_outlined),
  '/admin/insurance-claims': AdminScreenAlias('/admin/service-desks/insurance', Icons.shield_outlined),
  '/admin/smart-home-requests': AdminScreenAlias('/admin/service-desks/smart-home', Icons.home_outlined),
  '/admin/renovation': AdminScreenAlias('/admin/service-desks/renovation', Icons.handyman_outlined),
  '/admin/media-bookings': AdminScreenAlias('/admin/service-desks/media', Icons.photo_camera_outlined),
  // Dashboard family (2026-12-18): the web sidebar carries ~30 role/overview
  // dashboard URLs (/admin/dashboard[/role], /admin/*-dashboard, /admin/erp,
  // /admin/mlm, /admin/backoffice, ...). The app has exactly one admin
  // dashboard (AdminDashboardPage: live counters, pending approvals and quick
  // actions spanning every desk), so the least-duplication design is to send
  // them all there instead of building a per-role wrapper page that would
  // re-use the same widgets behind a different title banner.
  //
  // These stay EXACT aliases - deliberately no '/admin/dashboard' prefix -
  // so a real data/utility page under that path (/admin/dashboard/leads,
  // /admin/dashboard/customize, ...) keeps its own destination instead of
  // being swallowed by the overview.
  //
  // Dashboard URLs that already have a more specific native desk keep it
  // (listed so the exceptions are reviewable, not accidental):
  //   /admin/finance            -> /admin/accounts (existing prefix)
  //   /admin/crm/role-dashboard -> /admin/crm      (existing prefix)
  //   /admin/legal/dashboard    -> legal-documents module (registry)
  '/admin/dashboard': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/dashboard/agent': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/dashboard/builder': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/dashboard/ceo': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/dashboard/cfo': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/dashboard/cm': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/dashboard/coo': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/dashboard/cto': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/dashboard/director': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/dashboard/finance': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/dashboard/hr': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/dashboard/it': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/dashboard/marketing': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/dashboard/operations': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/dashboard/sales': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/dashboard/superadmin': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/agent-dashboard': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/builder-dashboard': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/ceo-dashboard': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/cfo-dashboard': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/sales-dashboard': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/erp': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/mlm': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/backoffice': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  // Notification dashboard -> the app's real notifications screen, not the
  // admin dashboard (it is a notification feed, not a dashboard).
  '/admin/notification-dashboard':
      AdminScreenAlias('/notifications', Icons.notifications_outlined),
  '/admin/tenants/dashboard': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  '/admin/ai-calling/dashboard': AdminScreenAlias('/admin', Icons.dashboard_outlined),
  // The telecalling dashboard IS the telecaller's work desk and the app
  // implements that screen natively - open the real screen, not the
  // generic admin overview (admins may open /telecaller routes, see guard).
  '/admin/telecalling/dashboard': AdminScreenAlias('/telecaller/dashboard', Icons.headset_mic_outlined),
};

/// Web-URL prefix -> app route for sub-pages of an implemented desk
/// (e.g. /admin/crm/leads/123 opens the CRM screen). Exact aliases win;
/// longest matching prefix wins. Order matters only on equal length.
const List<(String, String, IconData)> adminPrefixRoutes = [
  ('/admin/payout-batches', '/admin/payout-batches', Icons.outbox_outlined),
  ('/admin/colony-progress', '/admin/colony-progress', Icons.timeline_outlined),
  ('/admin/material-inventory', '/admin/material-inventory', Icons.inventory_2_outlined),
  ('/admin/bulk-marketing', '/admin/bulk-marketing', Icons.campaign_outlined),
  ('/admin/site-visits', '/admin/site-visits', Icons.directions_car_outlined),
  ('/admin/work-zones', '/admin/work-zones', Icons.my_location_outlined),
  ('/admin/commissions', '/admin/commissions', Icons.account_balance_wallet_outlined),
  ('/admin/customers', '/admin/customers', Icons.people_outline),
  ('/admin/bookings', '/admin/bookings', Icons.book_online_outlined),
  ('/admin/analytics', '/admin/analytics', Icons.analytics_outlined),
  ('/admin/employees', '/admin/employees', Icons.group_outlined),
  ('/admin/colonies', '/admin/colonies', Icons.location_city_outlined),
  ('/admin/marketing', '/admin/marketing', Icons.campaign_rounded),
  ('/admin/accounts', '/admin/accounts', Icons.account_balance_outlined),
  ('/admin/reports', '/admin/reports', Icons.assessment_outlined),
  ('/admin/settings', '/admin/settings', Icons.settings_outlined),
  ('/admin/invoices', '/admin/invoices', Icons.receipt_long_outlined),
  ('/admin/payouts', '/admin/payouts', Icons.payments_outlined),
  ('/admin/ledger', '/admin/ledger', Icons.menu_book_outlined),
  ('/admin/plots', '/admin/plots', Icons.map_outlined),
  ('/admin/leads', '/admin/crm', Icons.person_search_outlined),
  ('/admin/sales', '/admin/bookings', Icons.book_online_outlined),
  ('/admin/finance', '/admin/accounts', Icons.account_balance_outlined),
  ('/admin/tools', '/admin/tools', Icons.build_outlined),
  ('/admin/crm', '/admin/crm', Icons.campaign_outlined),
  ('/admin/hrm', '/admin/employees', Icons.group_outlined),
  ('/admin/hr', '/admin/employees', Icons.group_outlined),
  ('/admin/emi', '/admin/emi', Icons.request_page_outlined),
  ('/admin/department-requests', '/admin/department-requests', Icons.hub_outlined),
  ('/admin/recruitment', '/admin/job-applications', Icons.work_outline),
];

/// Icon used for DB entries that match an alias; kept for readability.
IconData iconForSection(String section) => switch (section) {
      'finance' => Icons.account_balance_wallet_outlined,
      'hrm' => Icons.badge_outlined,
      'crm' => Icons.campaign_outlined,
      'sales' => Icons.sell_outlined,
      'colonies' => Icons.location_city_outlined,
      'properties' => Icons.villa_outlined,
      'projects' => Icons.view_kanban_outlined,
      'township_ops' => Icons.engineering_outlined,
      'mlm' => Icons.hub_outlined,
      'marketing' => Icons.campaign_rounded,
      'ai' => Icons.psychology_alt_outlined,
      'ai_tech' => Icons.smart_toy_outlined,
      'legal' => Icons.gavel_outlined,
      'security' => Icons.verified_user_outlined,
      'reports' => Icons.assessment_outlined,
      'settings' => Icons.settings_outlined,
      'dashboards' => Icons.dashboard_outlined,
      'communication' => Icons.forum_outlined,
      'operations' => Icons.work_outline,
      'system' => Icons.storage_outlined,
      'cms' => Icons.article_outlined,
      'saas' => Icons.business_outlined,
      'users' => Icons.manage_accounts_outlined,
      'services' => Icons.support_agent_outlined,
      'valuations' => Icons.price_change_outlined,
      _ => Icons.circle_outlined,
    };

/// Human-readable section label, keyed off the DB token.
const Map<String, String> _sectionLabels = {
  'main': 'MAIN',
  'dashboards': 'DASHBOARDS',
  'crm': 'CRM',
  'sales': 'SALES',
  'finance': 'FINANCE',
  'hrm': 'HR',
  'mlm': 'MLM NETWORK',
  'colonies': 'COLONIES',
  'properties': 'PROPERTIES',
  'projects': 'PROJECTS',
  'township_ops': 'TOWNSHIP OPS',
  'marketing': 'MARKETING',
  'ai': 'AI',
  'ai_tech': 'AI & TECH',
  'legal': 'LEGAL',
  'security': 'SECURITY',
  'reports': 'REPORTS',
  'settings': 'SETTINGS',
  'communication': 'COMMUNICATION',
  'operations': 'OPERATIONS',
  'system': 'SYSTEM',
  'cms': 'CONTENT',
  'saas': 'TENANTS',
  'users': 'USERS',
  'services': 'SERVICES',
  'valuations': 'VALUATIONS',
};

String adminSectionLabel(String section) =>
    _sectionLabels[section] ?? section.replaceAll('_', ' ').toUpperCase();

/// The synced menu mirrors the web sidebar: every granted entry is
/// kept. Implemented screens resolve to a native route; the rest open
/// the real web page (see [webUrlForEntry]) instead of being silently
/// dropped or, worse, dumped onto the dashboard.
List<AdminMenuEntry> filterAppMenuEntries(List<AdminMenuEntry> entries) =>
    List<AdminMenuEntry>.from(entries);

/// Native alias for an entry: exact map first, then longest prefix rule.
AdminScreenAlias? aliasForEntry(AdminMenuEntry entry) {
  final exact = adminScreenAliases[entry.url];
  if (exact != null) return exact;
  (String, String, IconData)? best;
  for (final rule in adminPrefixRoutes) {
    if (entry.url == rule.$1 || entry.url.startsWith('${rule.$1}/')) {
      if (best == null || rule.$1.length > best.$1.length) {
        best = rule;
      }
    }
  }
  return best == null ? null : AdminScreenAlias(best.$2, best.$3);
}

/// Concrete icon for an entry.
IconData iconForEntry(AdminMenuEntry entry) =>
    aliasForEntry(entry)?.icon ?? iconForSection(entry.section);

/// Native route the entry opens. Never '' and never a silent dashboard:
/// a bespoke app screen wins, then a registered module screen, then the
/// entry's section hub (all native, all in-app). The web page stays reachable
/// from inside those screens as a secondary escape hatch.
String routeForEntry(AdminMenuEntry entry, [AdminModuleIndex? modules]) {
  final alias = aliasForEntry(entry);
  if (alias != null) return alias.route;
  final slug = modules?.slugForUrl(entry.url);
  if (slug != null) return '/admin/modules/$slug';
  return '/admin/sections/${entry.section}';
}

/// True when the entry opens a real native data screen (bespoke page or
/// registered module). Section-hub-only entries are still native navigation,
/// but the hub is a menu, not a data view.
bool isNativeEntry(AdminMenuEntry entry, [AdminModuleIndex? modules]) {
  if (aliasForEntry(entry) != null) return true;
  return modules?.slugForUrl(entry.url) != null;
}

/// Absolute web URL for entries without an app screen.
String webUrlForEntry(AdminMenuEntry entry) {
  final base = AppConstants.baseUrl.replaceAll(RegExp(r'/+$'), '');
  final path = entry.url.startsWith('/') ? entry.url : '/${entry.url}';
  return '$base$path';
}

class AdminMenuService {
  AdminMenuService();
  static final AdminMenuService instance = AdminMenuService();

  List<AdminMenuEntry>? _cache;

  /// Returns the permission-resolved DB menu for this role, filtered to
  /// screens the app implements. Null on ANY failure (offline, 401, 403,
  /// timeout) - the shell falls back to its built-in role baseline.
  Future<List<AdminMenuEntry>?> fetchMenu({bool forceRefresh = false}) async {
    if (!forceRefresh && _cache != null) {
      return _cache;
    }
    try {
      final response = await ApiService().get('/admin/menu');
      if (response['success'] != true) {
        return null;
      }
      final raw = (response['menu'] as List?) ?? const [];
      final entries = raw
          .whereType<Map<String, dynamic>>()
          .map(AdminMenuEntry.fromJson)
          .toList();
      final filtered = filterAppMenuEntries(entries);
      _cache = filtered;
      return filtered;
    } catch (_) {
      return null;
    }
  }

  /// Test hook: inject a canned menu without hitting the network.
  @visibleForTesting
  void setCacheForTest(List<AdminMenuEntry>? entries) => _cache = entries;

  /// Clears the cached menu. Call on logout so the next session refetches
  /// its own role's drawer instead of reusing the previous user's.
  void reset() => _cache = null;
}
