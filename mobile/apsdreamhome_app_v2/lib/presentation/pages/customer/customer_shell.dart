import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/router/app_router.dart';
import '../../../core/services/api_service.dart';
import '../../../core/services/notification_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/app_widgets.dart';

/// Customer Shell — Bottom Navigation for authenticated customers.
/// Uses AuthBridge (ValueNotifier) instead of Riverpod to avoid InheritedModel assertion.
class CustomerShell extends StatefulWidget {
  final Widget child;
  const CustomerShell({super.key, required this.child});

  @override
  State<CustomerShell> createState() => _CustomerShellState();
}

class _CustomerShellState extends State<CustomerShell> {
  int _currentIndex = 0;
  bool _isOnline = true;
  StreamSubscription<List<ConnectivityResult>>? _connectivitySub;

  /// Unread notifications on the server. The local push inbox is only a
  /// subset (pushes sent while the app was closed are never seen locally),
  /// so the bell shows the larger real number instead of a misleading 0.
  int _serverUnread = 0;

  @override
  void initState() {
    super.initState();
    _initConnectivity();
    _loadServerUnread();
  }

  Future<void> _loadServerUnread() async {
    try {
      final res = await ApiService().get('/user/notifications');
      final data = res['data'];
      final list = data is List
          ? data
          : (data is Map ? (data['notifications'] as List? ?? const []) : const []);
      final unread = list.where((n) {
        if (n is! Map) return false;
        final v = n['is_read'];
        return v == false || v == 0 || v == '0';
      }).length;
      if (mounted) setState(() => _serverUnread = unread);
    } catch (_) {
      // Not signed in / offline: the local push badge still works.
    }
  }

  Future<void> _initConnectivity() async {
    try {
      final results = await Connectivity().checkConnectivity();
      if (mounted) {
        setState(
          () => _isOnline =
              results.isNotEmpty && !results.contains(ConnectivityResult.none),
        );
      }
    } catch (_) {
      // Keep optimistic default; the stream below will correct it.
    }
    _connectivitySub = Connectivity().onConnectivityChanged.listen((results) {
      if (!mounted) return;
      setState(
        () => _isOnline =
            results.isNotEmpty && !results.contains(ConnectivityResult.none),
      );
    });
  }

  @override
  void dispose() {
    _connectivitySub?.cancel();
    super.dispose();
  }

  static const _tabs = [
    '/customer-dashboard',
    '/colonies',
    '/plots',
    '/properties',
    '/profile',
  ];

  /// Localized tab titles, aligned with [_tabs] by index.
  List<String> _tabTitles(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return [
      l10n.navHome,
      l10n.navColonies,
      l10n.navPlots,
      l10n.navProperties,
      l10n.navProfile,
    ];
  }

  void _syncIndexFromRoute() {
    // Match on the path only - query strings (e.g. /plots?colonyId=3) must not break tab sync
    final location = GoRouterState.of(context).uri.path;
    // '/home' (guest-style HomePage) lives in this shell too — highlight Home.
    if (location == '/home') {
      if (_currentIndex != 0) setState(() => _currentIndex = 0);
      return;
    }
    for (var i = 0; i < _tabs.length; i++) {
      if (location == _tabs[i] || location.startsWith('${_tabs[i]}/')) {
        if (_currentIndex != i) {
          setState(() => _currentIndex = i);
        }
        return;
      }
    }
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _syncIndexFromRoute();
  }

  @override
  Widget build(BuildContext context) {
    final user = AuthBridge.instance.currentUser.value;
    final isHomeLocation = GoRouterState.of(context).uri.path == '/home';
    final l10n = AppLocalizations.of(context);

    // Guest: no bottom-nav shell, but back must still behave: on any
    // non-home shell page return to '/home' instead of closing the app
    // (guests browse /properties, /colonies, ... and previously the
    // first back press exited the whole app).
    if (user == null) {
      return PopScope(
        canPop: false,
        onPopInvokedWithResult: (didPop, result) {
          if (didPop) return;
          if (!isHomeLocation) {
            context.go('/home');
          } else {
            SystemNavigator.pop();
          }
        },
        child: widget.child,
      );
    }

    // Authenticated customer: full shell with bottom nav.
    // Root-BACK handling: previously back on a tab root popped the
    // GoRouter stack to the guest '/home' page, silently ejecting the
    // signed-in customer into guest UI (no shell, login on profile tap)
    // even though the session token was intact. Now back on a non-Home
    // tab returns to Home tab; back on Home exits the app.
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (didPop) return;
        if (_currentIndex != 0) {
          context.go(_tabs[0]);
        } else {
          SystemNavigator.pop();
        }
      },
      child: Scaffold(
        appBar: AppBar(
          title: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 32,
                height: 32,
                decoration: BoxDecoration(
                  gradient: const LinearGradient(
                    colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
                  ),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: const Icon(
                  Icons.home_work,
                  color: Colors.white,
                  size: 18,
                ),
              ),
              const SizedBox(width: 10),
              Text(_tabTitles(context)[_currentIndex]),
            ],
          ),
          backgroundColor: AppTheme.primaryColor,
          foregroundColor: Colors.white,
          elevation: 0,
          centerTitle: true,
          actions: [
            Padding(
              padding: const EdgeInsets.only(right: 8),
              child: Center(
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.2),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    user.name.split(' ').first,
                    style: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w500,
                      color: Colors.white,
                    ),
                  ),
                ),
              ),
            ),
            // Notifications bell available on every tab — customers always see it
            ValueListenableBuilder<int>(
              valueListenable: NotificationService().unreadCountNotifier,
              builder: (context, localUnread, _) {
                // Larger of the two: the server count includes pushes the
                // device never saw, the local count covers fresh in-app ones.
                final unread =
                    localUnread > _serverUnread ? localUnread : _serverUnread;
                return IconButton(
                  onPressed: () async {
                    await context.push('/notifications');
                    await _loadServerUnread();
                  },
                  icon: Badge(
                    isLabelVisible: unread > 0,
                    label: Text(unread > 99 ? '99+' : '$unread'),
                    child: const Icon(Icons.notifications_outlined, size: 22),
                  ),
                  tooltip: l10n.notifications,
                );
              },
            ),
          ],
        ),
        body: Column(
          children: [
            // Connectivity Indicator (real state, not a hardcoded "Online")
            AppWidgets.connectivityIndicator(isOnline: _isOnline),
            Expanded(child: widget.child),
          ],
        ),
        bottomNavigationBar: BottomNavigationBar(
          currentIndex: _currentIndex,
          onTap: (index) => context.go(_tabs[index]),
          type: BottomNavigationBarType.fixed,
          selectedItemColor: AppTheme.primaryColor,
          unselectedItemColor: AppTheme.textSecondaryLight,
          selectedFontSize: 11,
          unselectedFontSize: 11,
          elevation: 8,
          backgroundColor: Colors.white,
          items: [
            BottomNavigationBarItem(
              icon: const Icon(Icons.home_outlined),
              activeIcon: const Icon(Icons.home),
              label: l10n.navHome,
            ),
            BottomNavigationBarItem(
              icon: const Icon(Icons.apartment_outlined),
              activeIcon: const Icon(Icons.apartment),
              label: l10n.navColonies,
            ),
            BottomNavigationBarItem(
              icon: const Icon(Icons.grid_view_outlined),
              activeIcon: const Icon(Icons.grid_view),
              label: l10n.navPlots,
            ),
            BottomNavigationBarItem(
              icon: const Icon(Icons.villa_outlined),
              activeIcon: const Icon(Icons.villa),
              label: l10n.navProperties,
            ),
            BottomNavigationBarItem(
              icon: const Icon(Icons.person_outline),
              activeIcon: const Icon(Icons.person),
              label: l10n.navProfile,
            ),
          ],
        ),
      ),
    );
  }
}
