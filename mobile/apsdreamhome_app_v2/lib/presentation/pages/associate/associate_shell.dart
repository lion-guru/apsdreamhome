import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/localization/app_localizations.dart';

/// Associate Shell - Bottom Navigation for the Associate / MLM Portal.
/// Wraps the associate role routes so partners always see the same five
/// destinations: Dashboard, Leads, Team, Book Plot (offline booking), Profile.
class AssociateShell extends StatefulWidget {
  final Widget child;

  const AssociateShell({super.key, required this.child});

  @override
  State<AssociateShell> createState() => _AssociateShellState();
}

class _AssociateShellState extends State<AssociateShell> {
  final _tabs = const [
    '/associate/dashboard',
    '/associate/leads',
    '/associate/team',
    '/associate/offline-booking',
    '/associate/profile',
  ];

  int _indexForLocation(String location) {
    if (location.startsWith('/associate/leads')) return 1;
    if (location.startsWith('/associate/team') ||
        location.startsWith('/associate/my-team') ||
        location.startsWith('/associate/genealogy')) {
      return 2;
    }
    if (location.startsWith('/associate/offline-booking')) return 3;
    if (location.startsWith('/associate/profile')) return 4;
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
            icon: const Icon(Icons.person_search_outlined),
            activeIcon: const Icon(Icons.person_search),
            label: AppLocalizations.of(context).leadsLabel,
          ),
          BottomNavigationBarItem(
            icon: const Icon(Icons.groups_outlined),
            activeIcon: const Icon(Icons.groups),
            label: AppLocalizations.of(context).teamLabel,
          ),
          BottomNavigationBarItem(
            icon: const Icon(Icons.event_available_outlined),
            activeIcon: const Icon(Icons.event_available),
            label: AppLocalizations.of(context).bookPlotLabel,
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
