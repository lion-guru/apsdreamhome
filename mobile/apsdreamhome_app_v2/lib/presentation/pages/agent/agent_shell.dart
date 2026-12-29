import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/localization/app_localizations.dart';

/// Agent Shell - Bottom Navigation for the Agent Partner Portal.
/// Wraps the agent role routes so agents always see the same five
/// destinations: Dashboard, Leads, Deals, Bookings, Profile.
class AgentShell extends StatefulWidget {
  final Widget child;

  const AgentShell({super.key, required this.child});

  @override
  State<AgentShell> createState() => _AgentShellState();
}

class _AgentShellState extends State<AgentShell> {
  final _tabs = const [
    '/agent/dashboard',
    '/agent/leads',
    '/agent/deals',
    '/agent/bookings',
    '/agent/profile',
  ];

  int _indexForLocation(String location) {
    if (location.startsWith('/agent/leads')) return 1;
    if (location.startsWith('/agent/deals')) return 2;
    if (location.startsWith('/agent/bookings')) return 3;
    if (location.startsWith('/agent/profile')) return 4;
    return 0;
  }

  @override
  Widget build(BuildContext context) {
    final location = GoRouterState.of(context).uri.path;
    final currentIndex = _indexForLocation(location);

    // Back on a non-home tab returns to the first tab; back on the first
    // tab exits (previously the first back press closed the app).
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (didPop) return;
        if (currentIndex != 0) {
          context.go(_tabs[0]);
        } else {
          SystemNavigator.pop();
        }
      },
      child: Scaffold(
      body: widget.child,
      bottomNavigationBar: BottomNavigationBar(
        currentIndex: currentIndex,
        onTap: (index) => context.go(_tabs[index]),
        type: BottomNavigationBarType.fixed,
        selectedItemColor: AppTheme.primaryColor,
        unselectedItemColor: Colors.grey.shade500,
        selectedFontSize: 11,
        unselectedFontSize: 11,
        items: [
          BottomNavigationBarItem(
            icon: const Icon(Icons.dashboard_outlined),
            activeIcon: const Icon(Icons.dashboard),
            label: AppLocalizations.of(context).navHome,
          ),
          BottomNavigationBarItem(
            icon: const Icon(Icons.view_kanban_outlined),
            activeIcon: const Icon(Icons.view_kanban),
            label: AppLocalizations.of(context).leadsLabel,
          ),
          BottomNavigationBarItem(
            icon: const Icon(Icons.filter_alt_outlined),
            activeIcon: const Icon(Icons.filter_alt),
            label: AppLocalizations.of(context).dealsLabel,
          ),
          BottomNavigationBarItem(
            icon: const Icon(Icons.book_online_outlined),
            activeIcon: const Icon(Icons.book_online),
            label: AppLocalizations.of(context).bookingsLabel,
          ),
          BottomNavigationBarItem(
            icon: const Icon(Icons.person_outline),
            activeIcon: const Icon(Icons.person),
            label: AppLocalizations.of(context).navProfile,
          ),
        ],
      ),
      ),
    );
  }
}
