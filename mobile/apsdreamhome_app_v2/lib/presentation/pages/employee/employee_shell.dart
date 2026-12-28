import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/router/app_router.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/services/auth_service.dart';

/// Employee Shell - Bottom Navigation for Employee Portal
/// Uses AuthBridge (ValueNotifier) instead of Riverpod to avoid InheritedModel assertion.
class EmployeeShell extends StatefulWidget {
  final Widget child;

  const EmployeeShell({super.key, required this.child});

  @override
  State<EmployeeShell> createState() => _EmployeeShellState();
}

class _EmployeeShellState extends State<EmployeeShell> {
  int _indexForLocation(String location) {
    if (location.startsWith('/employee/tasks') ||
        location.startsWith('/employee/site-visits')) {
      return 1;
    }
    if (location.startsWith('/employee/check-in') ||
        location.startsWith('/employee/attendance') ||
        location.startsWith('/employee/leave') ||
        location.startsWith('/employee/team-attendance')) {
      return 2;
    }
    if (location.startsWith('/employee/profile') ||
        location.startsWith('/employee/edit-profile') ||
        location.startsWith('/employee/payslips') ||
        location.startsWith('/employee/reimbursements')) {
      return 3;
    }
    return 0; // /employee/dashboard and anything else under /employee
  }

  final _tabs = const [
    '/employee/dashboard',
    '/employee/tasks',
    '/employee/check-in',
    '/employee/profile',
  ];

  @override
  Widget build(BuildContext context) {
    final location = GoRouterState.of(context).uri.path;
    final currentIndex = _indexForLocation(location);
    return ListenableBuilder(
      listenable: AuthBridge.instance.currentUser,
      builder: (context, _) {
        final user = AuthBridge.instance.currentUser.value;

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
          appBar: AppBar(
            title: Row(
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
                const Text('APS Dream Home'),
              ],
            ),
            backgroundColor: AppTheme.primaryColor,
            foregroundColor: Colors.white,
            elevation: 0,
            actions: [
              if (user != null)
                Padding(
                  padding: const EdgeInsets.only(right: 12),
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
                        ),
                      ),
                    ),
                  ),
                ),
              IconButton(
                onPressed: () async {
                  try {
                    await AuthService().logout();
                  } catch (_) {}
                  AuthBridge.instance.currentUser.value = null;
                  if (context.mounted) context.go('/login');
                },
                icon: const Icon(Icons.logout, size: 20),
              ),
            ],
          ),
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
                icon: const Icon(Icons.task_outlined),
                activeIcon: const Icon(Icons.task),
                label: AppLocalizations.of(context).navTasksLabel,
              ),
              BottomNavigationBarItem(
                icon: const Icon(Icons.fingerprint),
                activeIcon: const Icon(Icons.fingerprint),
                label: AppLocalizations.of(context).navAttendanceLabel,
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
      },
    );
  }
}
