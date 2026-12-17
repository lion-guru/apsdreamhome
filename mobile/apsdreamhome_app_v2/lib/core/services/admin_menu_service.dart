import 'package:flutter/material.dart';

import '../constants/app_constants.dart';
import 'api_service.dart';
import '../utils/parse_helpers.dart';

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
  // Service-enquiry family -> the generic service desk, pre-selected.
  '/admin/rental-enquiries': AdminScreenAlias('/admin/service-desks/rental', Icons.home_work_outlined),
  '/admin/moving-requests': AdminScreenAlias('/admin/service-desks/moving', Icons.local_shipping_outlined),
  '/admin/insurance-claims': AdminScreenAlias('/admin/service-desks/insurance', Icons.shield_outlined),
  '/admin/smart-home-requests': AdminScreenAlias('/admin/service-desks/smart-home', Icons.home_outlined),
  '/admin/renovation': AdminScreenAlias('/admin/service-desks/renovation', Icons.handyman_outlined),
  '/admin/media-bookings': AdminScreenAlias('/admin/service-desks/media', Icons.photo_camera_outlined),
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

/// Native route the entry opens, or '' when it has no app screen
/// (caller opens [webUrlForEntry] instead). Never silently '/admin'.
String routeForEntry(AdminMenuEntry entry) =>
    aliasForEntry(entry)?.route ?? '';

/// True when the entry opens natively in-app.
bool isNativeEntry(AdminMenuEntry entry) => aliasForEntry(entry) != null;

/// Absolute web URL for entries without an app screen.
String webUrlForEntry(AdminMenuEntry entry) {
  final base = AppConstants.baseUrl.replaceAll(RegExp(r'/+$'), '');
  final path = entry.url.startsWith('/') ? entry.url : '/${entry.url}';
  return '$base$path';
}

class AdminMenuService {
  AdminMenuService._();
  static final AdminMenuService instance = AdminMenuService._();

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
}
