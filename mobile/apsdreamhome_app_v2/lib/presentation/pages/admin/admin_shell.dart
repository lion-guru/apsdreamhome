import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/router/app_router.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/models/admin_module_models.dart';
import '../../../data/models/user_model.dart';
import '../../../data/services/admin_module_service.dart';
import '../../../data/services/auth_service.dart';
import '../../../core/services/admin_menu_service.dart';
import '../../../core/localization/app_localizations.dart';

/// Admin Shell - Main Layout for Admin Panel
/// Uses AuthBridge (ValueNotifier) instead of Riverpod to avoid InheritedModel assertion.
class AdminShell extends StatefulWidget {
  final Widget child;

  const AdminShell({super.key, required this.child});

  @override
  State<AdminShell> createState() => _AdminShellState();
}

class _AdminShellState extends State<AdminShell> {
  final GlobalKey<ScaffoldState> _scaffoldKey = GlobalKey<ScaffoldState>();

  /// DB-driven menu for this role (web RBAC, can_view-resolved), filtered to
  /// screens the app implements. Null until the first fetch completes - the
  /// shell renders the built-in role baseline until then.
  List<AdminMenuEntry>? _syncedMenu;

  /// Web sidebar URL -> native module slug (from /admin/module-catalog).
  /// Entries without a module still navigate natively to their section hub.
  AdminModuleIndex _moduleIndex = AdminModuleIndex.empty;

  /// Drawer search (the synced menu has 400+ entries, like the web sidebar).
  String _menuQuery = '';
  final TextEditingController _menuSearchController = TextEditingController();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _loadSyncedMenu());
  }

  @override
  void dispose() {
    _menuSearchController.dispose();
    super.dispose();
  }

  Future<void> _loadSyncedMenu() async {
    final catalog = await AdminModuleService.instance.fetchCatalog();
    final menu = await AdminMenuService.instance.fetchMenu();
    if (!mounted) return;
    setState(() {
      if (catalog != null) {
        _moduleIndex = AdminModuleIndex.fromSummaries(catalog);
      }
      if (menu != null && menu.isNotEmpty) _syncedMenu = menu;
    });
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: AuthBridge.instance.currentUser,
      builder: (context, _) {
        final user = AuthBridge.instance.currentUser.value;
        final screenWidth = MediaQuery.of(context).size.width;
        final isMobile = screenWidth < 768;

        if (user == null || !user.isAdmin) {
          return Scaffold(
            body: Center(child: Text(AppLocalizations.of(context).accessDeniedAdminOnly)),
          );
        }

        // Back handling: the admin shell root has no route to pop, so the
        // first back press used to close the whole app (owner-reported).
        // Back on any admin sub-page returns to the admin dashboard;
        // back at the dashboard exits.
        final location = GoRouterState.of(context).uri.path;
        // Module list/detail and section hub are pushed pages: system back
        // should pop them normally, not jump to the dashboard.
        final allowSystemPop = _allowsSystemPop(location);

        // MOBILE: Scaffold with Drawer
        if (isMobile) {
          return PopScope(
            canPop: allowSystemPop,
            onPopInvokedWithResult: (didPop, result) {
              if (didPop) return;
              if (location != '/admin') {
                context.go('/admin');
              } else {
                SystemNavigator.pop();
              }
            },
            child: Scaffold(
              key: _scaffoldKey,
              drawer: Drawer(
              child: SafeArea(child: _buildSidebar(context, user)),
            ),
              body: Column(
                children: [
                  _buildMobileTopBar(context, user),
                  Expanded(child: widget.child),
                ],
              ),
            ),
          );
        }

        // DESKTOP: Row with persistent sidebar
        return PopScope(
          canPop: allowSystemPop,
          onPopInvokedWithResult: (didPop, result) {
            if (didPop) return;
            if (location != '/admin') {
              context.go('/admin');
            } else {
              SystemNavigator.pop();
            }
          },
          child: Scaffold(
            body: Row(
              children: [
                SizedBox(width: 260, child: _buildSidebar(context, user)),
                Expanded(
                  child: Column(
                    children: [
                      _buildDesktopTopBar(context, user),
                      Expanded(child: widget.child),
                    ],
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildSidebar(BuildContext context, User user) {
    final subRole = (user.role ?? user.rank).toLowerCase();
    final synced = _syncedMenu;
    final List<Map<String, dynamic>> baseItems = synced == null
        ? _getMenuItems(subRole)
        : synced
            .map((e) => <String, dynamic>{
                  'icon': iconForEntry(e),
                  'label': e.name,
                  'route': routeForEntry(e, _moduleIndex),
                  // Every entry now has a native destination (bespoke screen,
                  // module engine or section hub); the web page is offered
                  // inside those screens, never as the drawer's primary action.
                  'webUrl': null,
                  'section': e.section,
                })
            .toList();
    // Copy into a list reified as Map<String, dynamic> before
    // appending: the synced branch otherwise carries
    // Map<String, Object> at runtime and .add() of a dynamic map
    // throws a type-cast error that crashed the whole shell
    // (logcat-verified). The annotation alone does not reify.
    final menuItems = <Map<String, dynamic>>[...baseItems];
    // Customer-facing app switch for admins (the synced web menu has
    // no such entry, and admins previously had to log out to see the
    // buyer home). Fallback lists already include it; dedupe by route.
    if (!menuItems.any((e) => e['route'] == '/home')) {
      menuItems.add({
        'icon': Icons.home_outlined,
        'label': AppLocalizations.current.customerHomeLabel,
        'route': '/home',
        // Lowercase like the synced web-menu sections ('settings');
        // a differently-cased duplicate rendered a second header.
        'section': 'settings',
      });
    }
    // Site-visit dispatch (manager action) has no synced web-menu entry
    // the app maps yet; guarantee it like Customer Home above.
    if (!menuItems.any((e) => e['route'] == '/admin/site-visits')) {
      menuItems.add({
        'icon': Icons.directions_car_outlined,
        'label': AppLocalizations.current.siteVisitsLabel,
        'route': '/admin/site-visits',
        'section': 'operations',
      });
    }

    final q = _menuQuery.trim().toLowerCase();
    final visibleItems = q.isEmpty
        ? menuItems
        : menuItems
            .where((e) =>
                (e['label'] as String? ?? '').toLowerCase().contains(q) ||
                (e['route'] as String? ?? '').toLowerCase().contains(q))
            .toList();

    return Container(
      color: const Color(0xFF1E293B),
      child: Column(
        children: [
          // Logo
          Container(
            padding: const EdgeInsets.all(20),
            decoration: const BoxDecoration(
              border: Border(
                bottom: BorderSide(color: Color(0xFF334155), width: 1),
              ),
            ),
            child: Row(
              children: [
                Container(
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(
                    gradient: const LinearGradient(
                      colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
                    ),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: const Icon(Icons.home_work, color: Colors.white),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'APS Dream Home',
                        style: TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.bold,
                          fontSize: 16,
                        ),
                        overflow: TextOverflow.ellipsis,
                      ),
                      Text(
                        AppLocalizations.of(context).adminPanelLabel,
                        style: TextStyle(
                          color: Colors.white.withValues(alpha: 0.6),
                          fontSize: 12,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),

          // Search (mirrors the web sidebar search; 400+ entries otherwise)
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 12, 12, 0),
            child: TextField(
              controller: _menuSearchController,
              onChanged: (v) => setState(() => _menuQuery = v),
              style: const TextStyle(color: Colors.white, fontSize: 13),
              decoration: InputDecoration(
                hintText: AppLocalizations.of(context).searchMenuHint,
                hintStyle: TextStyle(
                    color: Colors.white.withValues(alpha: 0.4), fontSize: 12),
                prefixIcon: Icon(Icons.search,
                    color: Colors.white.withValues(alpha: 0.5), size: 18),
                isDense: true,
                filled: true,
                fillColor: const Color(0xFF0F172A),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(8),
                  borderSide: BorderSide.none,
                ),
              ),
            ),
          ),

          // Menu
          Expanded(
            child: ListView(
              padding: const EdgeInsets.symmetric(vertical: 12),
              children: [
                // Pinned fast path: all native modules in one searchable list.
                InkWell(
                  onTap: () {
                    Navigator.of(context).pop();
                    context.push('/admin/modules');
                  },
                  child: Container(
                    margin: const EdgeInsets.fromLTRB(12, 0, 12, 8),
                    padding: const EdgeInsets.symmetric(
                        horizontal: 16, vertical: 12),
                    decoration: BoxDecoration(
                      color: AppTheme.primaryColor.withValues(alpha: 0.18),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(
                        color: AppTheme.primaryColor.withValues(alpha: 0.5),
                      ),
                    ),
                    child: Row(
                      children: [
                        const Icon(Icons.widgets_outlined,
                            color: Colors.white, size: 20),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Text(AppLocalizations.of(context).moduleDirectoryLabel,
                              style: const TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.w600,
                                  fontSize: 13)),
                        ),
                        Icon(Icons.chevron_right,
                            color: Colors.white.withValues(alpha: 0.5),
                            size: 18),
                      ],
                    ),
                  ),
                ),
                ..._buildMenuItems(context, visibleItems),
              ],
            ),
          ),

          // User at bottom
          Container(
            padding: const EdgeInsets.all(16),
            decoration: const BoxDecoration(
              border: Border(
                top: BorderSide(color: Color(0xFF334155), width: 1),
              ),
            ),
            child: Row(
              children: [
                CircleAvatar(
                  backgroundColor: AppTheme.primaryColor,
                  child: Text(
                    user.name.substring(0, 1).toUpperCase(),
                    style: const TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        user.name,
                        style: const TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.w500,
                        ),
                        overflow: TextOverflow.ellipsis,
                      ),
                      Text(
                        (user.role ?? user.rank).toUpperCase(),
                        style: TextStyle(
                          color: Colors.white.withValues(alpha: 0.6),
                          fontSize: 11,
                        ),
                      ),
                    ],
                  ),
                ),
                IconButton(
                  onPressed: () => _logout(),
                  icon: const Icon(
                    Icons.logout,
                    color: Colors.white70,
                    size: 20,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  List<Widget> _buildMenuItems(
    BuildContext context,
    List<Map<String, dynamic>> items,
  ) {
    final widgets = <Widget>[];
    String? lastSection;
    for (final item in items) {
      final section = item['section'] as String?;
      if (section != null && section != lastSection) {
        lastSection = section;
        widgets.add(_buildSectionHeader(section));
      }
      final route = item['route'] as String;
      widgets.add(
        _buildMenuItem(
          icon: item['icon'] as IconData,
          label: item['label'] as String,
          route: route,
          webUrl: item['webUrl'] as String?,
          isSelected: route.isNotEmpty && _isCurrentRoute(route),
          badge: item['badge'] as int?,
        ),
      );
    }
    return widgets;
  }

  Widget _buildSectionHeader(String section) {
    return Container(
      padding: const EdgeInsets.fromLTRB(28, 16, 16, 6),
      child: Text(
        adminSectionLabel(section),
        style: TextStyle(
          color: Colors.white.withValues(alpha: 0.45),
          fontSize: 10,
          letterSpacing: 1.2,
          fontWeight: FontWeight.bold,
        ),
      ),
    );
  }

  Widget _buildMenuItem({
    required IconData icon,
    required String label,
    required String route,
    String? webUrl,
    required bool isSelected,
    int? badge,
  }) {
    final opensWeb = route.isEmpty && (webUrl ?? '').isNotEmpty;
    return InkWell(
      onTap: () async {
        if (opensWeb) {
          final uri = Uri.parse(webUrl!);
          if (await canLaunchUrl(uri)) {
            await launchUrl(uri, mode: LaunchMode.externalApplication);
          }
          return;
        }
        if (route.isEmpty) return;
        context.go(route);
        final isMobile = MediaQuery.of(context).size.width < 768;
        if (isMobile) {
          Navigator.of(context).pop();
        }
      },
      child: Container(
        margin: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        decoration: BoxDecoration(
          color: isSelected
              ? AppTheme.primaryColor.withValues(alpha: 0.2)
              : Colors.transparent,
          borderRadius: BorderRadius.circular(8),
          border: isSelected
              ? Border.all(
                  color: AppTheme.primaryColor.withValues(alpha: 0.5),
                  width: 1,
                )
              : null,
        ),
        child: Row(
          children: [
            Icon(
              icon,
              color: isSelected
                  ? AppTheme.primaryColor
                  : Colors.white.withValues(alpha: 0.7),
              size: 22,
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                label,
                style: TextStyle(
                  color: isSelected
                      ? Colors.white
                      : Colors.white.withValues(alpha: 0.7),
                  fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
                  fontSize: 14,
                ),
              ),
            ),
            if (opensWeb)
              Icon(
                Icons.open_in_new,
                size: 14,
                color: Colors.white.withValues(alpha: 0.35),
              ),
            if (badge != null && badge > 0)
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(
                  color: Colors.red,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  badge.toString(),
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildMobileTopBar(BuildContext context, User user) {
    // SafeArea: without it the bar renders under the system status bar and
    // its icons become untappable (device-verified 2026-12-18).
    return SafeArea(
      bottom: false,
      child: Container(
        height: 60,
        padding: const EdgeInsets.symmetric(horizontal: 12),
        decoration: BoxDecoration(
          color: Colors.white,
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.05),
              blurRadius: 10,
            ),
          ],
        ),
        child: Row(
          children: [
            IconButton(
              onPressed: () => _scaffoldKey.currentState?.openDrawer(),
              icon: const Icon(Icons.menu),
            ),
            Container(
              width: 32,
              height: 32,
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
                ),
                borderRadius: BorderRadius.circular(8),
              ),
              child: const Icon(Icons.home_work, color: Colors.white, size: 18),
            ),
            const SizedBox(width: 8),
            const Expanded(
              child: Text(
                'APS Dream Home',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
              ),
            ),
            IconButton(
              tooltip: AppLocalizations.of(context).globalSearchLabel,
              onPressed: () => context.push('/admin/search'),
              icon: const Icon(Icons.search, size: 22),
            ),
            IconButton(
              onPressed: () => context.push('/notifications'),
              icon: const Icon(Icons.notifications_outlined, size: 22),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDesktopTopBar(BuildContext context, User user) {
    return Container(
      height: 70,
      padding: const EdgeInsets.symmetric(horizontal: 24),
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            blurRadius: 10,
          ),
        ],
      ),
      child: Row(
        children: [
          Expanded(
            child: SizedBox(
              height: 44,
              child: TextField(
                decoration: InputDecoration(
                  hintText: AppLocalizations.of(context).searchEllipsis,
                  prefixIcon: const Icon(Icons.search),
                  filled: true,
                  fillColor: Colors.grey.shade100,
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(8),
                    borderSide: BorderSide.none,
                  ),
                ),
              ),
            ),
          ),
          const Spacer(),
          Stack(
            children: [
              IconButton(
                onPressed: () => context.push('/notifications'),
                icon: const Icon(Icons.notifications_outlined),
              ),
              Positioned(
                right: 8,
                top: 8,
                child: Container(
                  width: 8,
                  height: 8,
                  decoration: const BoxDecoration(
                    color: Colors.red,
                    shape: BoxShape.circle,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(width: 8),
          PopupMenuButton<String>(
            onSelected: (value) {
              if (value == 'profile') context.push('/admin/profile');
              if (value == 'settings') context.push('/admin/settings');
            },
            itemBuilder: (context) => [
              PopupMenuItem(
                value: 'profile',
                child: Row(
                  children: [
                    const Icon(Icons.person_outline),
                    const SizedBox(width: 8),
                    Text(AppLocalizations.of(context).profileLabel),
                  ],
                ),
              ),
              PopupMenuItem(
                value: 'settings',
                child: Row(
                  children: [
                    const Icon(Icons.settings_outlined),
                    const SizedBox(width: 8),
                    Text(AppLocalizations.of(context).settingsLabel),
                  ],
                ),
              ),
            ],
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              decoration: BoxDecoration(
                border: Border.all(color: Colors.grey.shade300),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Row(
                children: [
                  CircleAvatar(
                    radius: 16,
                    backgroundColor: AppTheme.primaryColor,
                    child: Text(
                      user.name.substring(0, 1).toUpperCase(),
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    user.name.split(' ')[0],
                    style: const TextStyle(fontWeight: FontWeight.w500),
                  ),
                  const Icon(Icons.arrow_drop_down),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  // Role-aware sidebar: each admin sub-role only sees what its desk owns.
  // No fabricated badge counts - a badge exists only when the app has a real
  // number to show (none does yet, so none is rendered).
  List<Map<String, dynamic>> _getMenuItems(String subRole) {
    final dashboard = {
      'icon': Icons.dashboard_outlined,
      'label': AppLocalizations.current.dashboardLabel,
      'route': '/admin',
    };
    final crm = {
      'icon': Icons.campaign_outlined,
      'label': 'CRM',
      'route': '/admin/crm',
    };
    final bookings = {
      'icon': Icons.book_online_outlined,
      'label': AppLocalizations.current.bookingsLabel,
      'route': '/admin/bookings',
    };
    final customers = {
      'icon': Icons.people_outline,
      'label': AppLocalizations.current.customersLabel,
      'route': '/admin/customers',
    };
    final reports = {
      'icon': Icons.assessment_outlined,
      'label': AppLocalizations.current.reportsLabel,
      'route': '/admin/reports',
    };
    final colonies = {
      'icon': Icons.location_city_outlined,
      'label': AppLocalizations.current.coloniesLabel,
      'route': '/admin/colonies',
    };
    final plots = {
      'icon': Icons.map_outlined,
      'label': AppLocalizations.current.plotsLabel,
      'route': '/admin/plots',
    };
    final employees = {
      'icon': Icons.group_outlined,
      'label': AppLocalizations.current.employeesLabel,
      'route': '/admin/employees',
    };
    final workZones = {
      'icon': Icons.my_location_outlined,
      'label': AppLocalizations.current.gpsZonesLabel,
      'route': '/admin/work-zones',
    };
    final commissions = {
      'icon': Icons.account_balance_wallet_outlined,
      'label': AppLocalizations.current.commissionsLabel,
      'route': '/admin/commissions',
    };
    final payouts = {
      'icon': Icons.payments_outlined,
      'label': AppLocalizations.current.payoutsLabel,
      'route': '/admin/payout-batches',
    };
    final accounts = {
      'icon': Icons.account_balance_outlined,
      'label': AppLocalizations.current.accountsLabel,
      'route': '/admin/accounts',
    };
    final settings = {
      'icon': Icons.settings_outlined,
      'label': AppLocalizations.current.settingsLabel,
      'route': '/admin/settings',
    };
    final siteVisits = {
      'icon': Icons.directions_car_outlined,
      'label': AppLocalizations.current.siteVisitsLabel,
      'route': '/admin/site-visits',
    };
    // Admins often need the buyer-facing app (check what customers
    // see, test posting flows) without logging out — there was no
    // switch back from the admin shell before.
    final customerHome = {
      'icon': Icons.home_outlined,
      'label': AppLocalizations.current.customerHomeLabel,
      'route': '/home',
    };

    bool match(List<String> keys) => keys.any(subRole.contains);

    if (match(const ['super_admin', 'superadmin', 'admin', 'md', 'director'])) {
      return [
        dashboard,
        crm,
        bookings,
        siteVisits,
        customers,
        reports,
        colonies,
        plots,
        employees,
        workZones,
        commissions,
        payouts,
        accounts,
        settings,
        customerHome,
      ];
    }
    if (match(const ['account', 'finance', 'cfo', 'billing'])) {
      return [dashboard, bookings, commissions, payouts, accounts, reports, settings, customerHome];
    }
    if (match(const ['hr', 'people', 'recruit'])) {
      return [dashboard, employees, workZones, reports, settings, customerHome];
    }
    if (match(const ['sales', 'crm', 'marketing', 'lead'])) {
      return [dashboard, crm, bookings, customers, reports, settings, customerHome];
    }
    if (match(const ['manager', 'ops', 'coo'])) {
      return [dashboard, crm, bookings, siteVisits, customers, employees, workZones, reports, settings, customerHome];
    }
    // Unknown admin sub-role: safe read-mostly baseline rather than leaking
    // payouts/commissions/accounts to a role that must not see them.
    return [dashboard, crm, bookings, customers, reports, settings, customerHome];
  }

  /// Module list/detail and section hub screens are pushed pages, so system
  /// back should pop them normally instead of jumping to the dashboard.
  bool _allowsSystemPop(String location) =>
      location == '/admin/modules' ||
      location.startsWith('/admin/modules/') ||
      location == '/admin/sections' ||
      location.startsWith('/admin/sections/');

  bool _isCurrentRoute(String route) {
    final currentRoute = GoRouterState.of(context).uri.path;
    // '/admin' is the shell root: it must match exactly, otherwise the
    // Dashboard stays highlighted on every '/admin/...' page.
    if (route == '/admin') return currentRoute == '/admin';
    return currentRoute == route || currentRoute.startsWith('$route/');
  }

  Future<void> _logout() async {
    try {
      await AuthService().logout();
    } catch (_) {}
    // Process-wide caches must not survive logout: a second login would
    // otherwise see the previous role's drawer/catalog.
    AdminMenuService.instance.reset();
    AdminModuleService.instance.reset();
    AuthBridge.instance.currentUser.value = null;
    if (mounted) context.go('/login');
  }
}
