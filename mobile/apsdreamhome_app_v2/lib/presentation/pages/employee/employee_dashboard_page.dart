import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/providers/auth_provider.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/services/employee_service.dart';
import '../../../core/utils/parse_helpers.dart';

/// Employee Dashboard — real API data for tasks, attendance, and announcements
class EmployeeDashboardPage extends ConsumerStatefulWidget {
  const EmployeeDashboardPage({super.key});

  @override
  ConsumerState<EmployeeDashboardPage> createState() => _EmployeeDashboardPageState();
}

class _EmployeeDashboardPageState extends ConsumerState<EmployeeDashboardPage> {
  bool _loading = true;
  Map<String, dynamic>? _dashboardData;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() { _loading = true; _error = null; });
    try {
      final svc = ref.read(employeeServiceProvider);
      final data = await svc.getDashboard();
      if (mounted) {
        setState(() => _dashboardData = data);
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          // No fabricated fallback counts/announcements: the existing
          // error + Retry UI below is the honest failure state.
          _dashboardData = null;
          _error = AppLocalizations.current.employeeDashLoadFailed;
        });
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  String _greeting() {
    final h = DateTime.now().hour;
    final l10n = AppLocalizations.current;
    if (h < 12) return l10n.greetingMorning;
    if (h < 17) return l10n.greetingAfternoon;
    return l10n.greetingEvening;
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final user = ref.watch(authProvider);
    final name = (user?.name ?? l10n.employeeLabel).split(' ').first;

    final att = _dashboardData?['attendance'] as Map<String, dynamic>?;
    final tasks = _dashboardData?['tasks'] as Map<String, dynamic>?;
    final announcements = (_dashboardData?['announcements'] as List?)?.cast<Map<String, dynamic>>();

    final isPunchedIn = att?['punched_in'] == true;
    final isPunchedOut = att?['punched_out'] == true;
    final hoursWorked = att?['hours_worked'];
    final pendingTasks = parseInt(tasks?['pending']);
    final overdueTasks = parseInt(tasks?['overdue']);

    if (_loading && _dashboardData == null) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_error != null && _dashboardData == null) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.error_outline, size: 48, color: AppTheme.errorColor),
            const SizedBox(height: 12),
            Text(_error!, style: const TextStyle(color: AppTheme.errorColor)),
            const SizedBox(height: 16),
            ElevatedButton(onPressed: _load, child: Text(l10n.retry)),
          ],
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildWelcomeCard(name, isPunchedIn, hoursWorked, _deptLine()),
            const SizedBox(height: 16),
            _buildStatsGrid(
              pendingTasks: pendingTasks,
              overdueTasks: overdueTasks,
              isPunchedIn: isPunchedIn,
              hoursWorked: hoursWorked,
              att: att,
            ),
            const SizedBox(height: 20),

            _buildSectionTitle(l10n.employeeDashAttendance, () => context.push('/employee/check-in')),
            const SizedBox(height: 8),
            _buildAttendanceCard(isPunchedIn, isPunchedOut, hoursWorked, att),
            const SizedBox(height: 20),

            _buildSectionTitle(l10n.assocDashQuickActions, null),
            const SizedBox(height: 8),
            _buildQuickActions(),
            const SizedBox(height: 20),

            _buildAccessCards(),
            const SizedBox(height: 20),

            _buildSelfServiceEntry(),
            const SizedBox(height: 20),

            _buildSectionTitle(l10n.employeeDashAnnouncements, null),
            const SizedBox(height: 8),
            _buildAnnouncements(announcements),
            const SizedBox(height: 32),
          ],
        ),
      ),
    );
  }

  String _deptLine() {
    final emp = _dashboardData?['employee'] as Map<String, dynamic>?;
    final parts = <String>[];
    final designation = emp?['designation']?.toString();
    final department = emp?['department']?.toString();
    if (designation != null && designation.isNotEmpty) parts.add(designation);
    if (department != null && department.isNotEmpty) parts.add(department);
    return parts.join(' · ');
  }

  Widget _buildWelcomeCard(
      String name, bool isPunchedIn, dynamic hoursWorked, String deptLine) {
    final l10n = AppLocalizations.of(context);
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [AppTheme.primaryColor, Color(0xFF4338CA)],
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            '${_greeting()}, $name!',
            style: const TextStyle(fontFamily: 'Inter', color: Colors.white, fontSize: 18, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 4),
          Text(
            _dashboardData != null
                ? (isPunchedIn
                    ? (hoursWorked != null
                        ? l10n.employeeDashCheckedInWithHours('$hoursWorked')
                        : l10n.employeeDashCheckedInToday)
                    : l10n.employeeDashNotCheckedInYet)
                : l10n.loadingEllipsis,
            style: TextStyle(color: Colors.white.withValues(alpha: 0.8), fontSize: 13),
          ),
          if (deptLine.isNotEmpty) ...[
            const SizedBox(height: 2),
            Text(
              deptLine,
              style: TextStyle(
                  color: Colors.white.withValues(alpha: 0.7), fontSize: 11),
            ),
          ],
          const SizedBox(height: 12),
          SizedBox(
            height: 32,
            child: ElevatedButton.icon(
              onPressed: () => context.push('/employee/check-in'),
              icon: Icon(isPunchedIn ? Icons.logout : Icons.fingerprint, size: 16),
              label: Text(isPunchedIn ? l10n.checkOutLabel : l10n.checkInLabel, style: const TextStyle(fontSize: 12)),
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.white,
                foregroundColor: AppTheme.primaryColor,
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 0),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStatsGrid({
    required int pendingTasks,
    required int overdueTasks,
    required bool isPunchedIn,
    required dynamic hoursWorked,
    required Map<String, dynamic>? att,
  }) {
    final l10n = AppLocalizations.of(context);
    final stats = [
      {
        'label': l10n.employeeDashTasksPending,
        'value': '$pendingTasks',
        'icon': Icons.pending_outlined,
        'color': AppTheme.warningColor,
        'onTap': () => context.push('/employee/tasks'),
      },
      {
        'label': l10n.employeeDashOverdue,
        'value': '$overdueTasks',
        'icon': Icons.warning_amber_outlined,
        'color': overdueTasks > 0 ? AppTheme.errorColor : AppTheme.successColor,
        'onTap': () => context.push('/employee/tasks'),
      },
      {
        'label': l10n.statusLabel,
        'value': isPunchedIn ? l10n.employeeDashStatusIn : l10n.employeeDashStatusOut,
        'icon': isPunchedIn ? Icons.check_circle_outline : Icons.access_time,
        'color': isPunchedIn ? AppTheme.successColor : Colors.grey,
        'onTap': () => context.push('/employee/check-in'),
      },
      {
        'label': l10n.employeeDashHours,
        'value': hoursWorked?.toString() ?? '0',
        'icon': Icons.timer_outlined,
        'color': AppTheme.infoColor,
        'onTap': () => context.push('/employee/check-in'),
      },
    ];

    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        childAspectRatio: 1.6,
        crossAxisSpacing: 10,
        mainAxisSpacing: 10,
      ),
      itemCount: stats.length,
      itemBuilder: (context, index) {
        final stat = stats[index];
        final color = stat['color'] as Color;
        return GestureDetector(
          onTap: stat['onTap'] as VoidCallback?,
          child: Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(12),
              boxShadow: [BoxShadow(color: color.withValues(alpha: 0.08), blurRadius: 8)],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(stat['icon'] as IconData, color: color, size: 20),
                const SizedBox(height: 8),
                Text(
                  stat['value'] as String,
                  style: TextStyle(fontFamily: 'Inter', fontSize: 20, fontWeight: FontWeight.bold, color: color),
                ),
                Text(
                  stat['label'] as String,
                  style: TextStyle(fontFamily: 'Inter', fontSize: 11, color: Colors.grey.shade600),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildAttendanceCard(bool isPunchedIn, bool isPunchedOut, dynamic hoursWorked, Map<String, dynamic>? att) {
    final l10n = AppLocalizations.of(context);
    return GestureDetector(
      onTap: () => context.push('/employee/check-in'),
      child: Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 6)],
      ),
      child: Row(
        children: [
          Container(
            width: 42,
            height: 42,
            decoration: BoxDecoration(
              color: (isPunchedIn ? AppTheme.successColor : Colors.grey).withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(
              isPunchedIn ? Icons.check_circle : Icons.access_time,
              color: isPunchedIn ? AppTheme.successColor : Colors.grey,
              size: 20,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  isPunchedIn ? (isPunchedOut ? l10n.employeeDashDayComplete : l10n.employeeDashClockedIn) : l10n.employeeDashNotCheckedIn,
                  style: const TextStyle(fontFamily: 'Inter', fontWeight: FontWeight.w600, fontSize: 13),
                ),
                if (att != null) ...[
                  const SizedBox(height: 2),
                  Text(
                    [
                      if (att['punch_in_time'] != null) l10n.employeeDashPunchIn('${att['punch_in_time']}'),
                      if (att['punch_out_time'] != null) l10n.employeeDashPunchOut('${att['punch_out_time']}'),
                      if (hoursWorked != null) l10n.employeeDashHoursWorked('$hoursWorked'),
                    ].join(' \u00b7 '),
                    style: TextStyle(fontFamily: 'Inter', fontSize: 11, color: Colors.grey.shade500),
                  ),
                ],
              ],
            ),
          ),
          Icon(Icons.chevron_right, color: Colors.grey.shade400, size: 20),
        ],
      ),
      ),
    );
  }

  Widget _buildQuickActions() {
    final l10n = AppLocalizations.of(context);
    final actions = [
      {'icon': Icons.task_alt, 'label': l10n.employeeDashMyTasks, 'color': AppTheme.warningColor, 'route': '/employee/tasks'},
      {'icon': Icons.location_on_outlined, 'label': l10n.assocDashSiteVisits, 'color': AppTheme.primaryColor, 'route': '/employee/site-visits'},
      {'icon': Icons.fingerprint, 'label': l10n.checkInLabel, 'color': AppTheme.successColor, 'route': '/employee/check-in'},
      {'icon': Icons.person, 'label': l10n.navProfile, 'color': AppTheme.infoColor, 'route': '/employee/profile'},
      {'icon': Icons.sms_outlined, 'label': l10n.employeeDashQuickSend, 'color': const Color(0xFF0D9488), 'route': '/quick-send'},
      {'icon': Icons.notifications_outlined, 'label': l10n.employeeDashAlerts, 'color': const Color(0xFFB45309), 'route': '/notifications'},
    ];

    // Horizontally scrollable: a fixed Row overflowed once there are more than
    // five actions (same class as the device-reported overflow batch).
    return SizedBox(
      height: 84,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: actions.length,
        separatorBuilder: (_, _) => const SizedBox(width: 8),
        itemBuilder: (context, i) {
          final a = actions[i];
          final color = a['color'] as Color;
          return SizedBox(
            width: 92,
            child: GestureDetector(
              onTap: () => context.push(a['route'] as String),
              child: Container(
                padding: const EdgeInsets.symmetric(vertical: 14),
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Column(
                  children: [
                    Icon(a['icon'] as IconData, color: color, size: 22),
                    const SizedBox(height: 6),
                    Text(
                      a['label'] as String,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(fontFamily: 'Inter', fontSize: 11, fontWeight: FontWeight.w500, color: color),
                    ),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }

  IconData _iconForAccessKey(String key) {
    switch (key) {
      case 'attendance':
        return Icons.fingerprint;
      case 'tasks':
        return Icons.task_alt;
      case 'quick_send':
        return Icons.sms_outlined;
      case 'ai_assistant':
        return Icons.smart_toy_outlined;
      case 'support':
        return Icons.support_agent_outlined;
      case 'crm':
        return Icons.groups_outlined;
      case 'site_visit':
        return Icons.directions_car_outlined;
      case 'templates':
        return Icons.chat_outlined;
      case 'demand':
        return Icons.receipt_long_outlined;
      case 'emi':
        return Icons.calendar_month_outlined;
      case 'payments':
        return Icons.payments_outlined;
      case 'bookings':
        return Icons.assignment_turned_in_outlined;
      case 'colonies':
        return Icons.apartment_outlined;
      case 'health':
        return Icons.health_and_safety_outlined;
      case 'agreements':
        return Icons.description_outlined;
      case 'legal':
        return Icons.gavel_outlined;
      case 'rera':
        return Icons.verified_outlined;
      case 'tools':
        return Icons.build_outlined;
      case 'admin':
        return Icons.admin_panel_settings_outlined;
      case 'leave':
        return Icons.event_available_outlined;
      case 'team_attendance':
        return Icons.people_alt_outlined;
      case 'reimbursements':
        return Icons.account_balance_wallet_outlined;
      default:
        return Icons.work_outline;
    }
  }

  /// Server-driven work menu: the backend manifest (role + department)
  /// decides which cards this employee sees. Changing a designation or
  /// department on the server changes this grid without an app update.
  Widget _buildAccessCards() {
    final access = _dashboardData?['access'] as Map<String, dynamic>?;
    final cards = (access?['cards'] as List?)?.cast<Map<String, dynamic>>() ?? [];
    if (cards.isEmpty) return const SizedBox.shrink();
    const palette = [
      AppTheme.primaryColor,
      AppTheme.successColor,
      AppTheme.infoColor,
      AppTheme.warningColor,
    ];
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildSectionTitle(AppLocalizations.of(context).employeeDashYourWork, null),
        const SizedBox(height: 8),
        GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 3,
            childAspectRatio: 0.95,
            crossAxisSpacing: 10,
            mainAxisSpacing: 10,
          ),
          itemCount: cards.length,
          itemBuilder: (context, index) {
            final card = cards[index];
            final color = palette[index % palette.length];
            final route = card['route']?.toString() ?? '';
            return GestureDetector(
              onTap: route.isEmpty ? null : () => context.push(route),
              child: Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(_iconForAccessKey(card['key']?.toString() ?? ''),
                        color: color, size: 24),
                    const SizedBox(height: 8),
                    Text(
                      card['title']?.toString() ?? '',
                      textAlign: TextAlign.center,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w500,
                          color: color),
                    ),
                  ],
                ),
              ),
            );
          },
        ),
      ],
    );
  }

  /// Entry point into the Self Service hub (advances, helpdesk, tax docs,
  /// training, assets…). Kept as one banner so the dashboard stays scannable.
  Widget _buildSelfServiceEntry() {
    return GestureDetector(
      onTap: () => context.push('/employee/self-service'),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppTheme.primaryColor.withValues(alpha: 0.06),
          borderRadius: BorderRadius.circular(12),
          border:
              Border.all(color: AppTheme.primaryColor.withValues(alpha: 0.25)),
        ),
        child: Row(
          children: [
            Container(
              width: 42,
              height: 42,
              decoration: BoxDecoration(
                color: AppTheme.primaryColor.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(10),
              ),
              child: const Icon(Icons.grid_view_rounded,
                  color: AppTheme.primaryColor, size: 20),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    AppLocalizations.of(context).employeeDashSelfService,
                    style: const TextStyle(
                        fontFamily: 'Inter',
                        fontWeight: FontWeight.w700,
                        fontSize: 13),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    AppLocalizations.of(context).employeeDashSelfServiceSubtitle,
                    style: const TextStyle(
                        fontSize: 11, color: AppTheme.textSecondaryLight),
                  ),
                ],
              ),
            ),
            const Icon(Icons.chevron_right,
                size: 20, color: AppTheme.textSecondaryLight),
          ],
        ),
      ),
    );
  }

  Widget _buildSectionTitle(String title, VoidCallback? onSeeAll) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(title, style: const TextStyle(fontFamily: 'Inter', fontSize: 16, fontWeight: FontWeight.bold)),
        if (onSeeAll != null)
          TextButton(onPressed: onSeeAll, child: Text(AppLocalizations.of(context).seeAll, style: const TextStyle(fontSize: 12))),
      ],
    );
  }

  Widget _buildAnnouncements(List<Map<String, dynamic>>? announcements) {
    final items = announcements ?? [];

    if (items.isEmpty) {
      return Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(10),
          boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.03), blurRadius: 4)],
        ),
        child: Row(
          children: [
            Icon(Icons.campaign_outlined, color: Colors.grey.shade400, size: 20),
            const SizedBox(width: 12),
            Text(AppLocalizations.of(context).employeeDashNoRecentAnnouncements, style: TextStyle(fontFamily: 'Inter', fontSize: 13, color: Colors.grey.shade500)),
          ],
        ),
      );
    }

    return Column(
      children: items.map((a) => Container(
        margin: const EdgeInsets.only(bottom: 8),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(10),
          boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.03), blurRadius: 4)],
        ),
        child: Row(
          children: [
            Container(
              width: 36,
              height: 36,
              decoration: BoxDecoration(
                color: AppTheme.infoColor.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(8),
              ),
              child: const Icon(Icons.campaign_outlined, color: AppTheme.infoColor, size: 18),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(a['title'] as String? ?? '', style: const TextStyle(fontFamily: 'Inter', fontWeight: FontWeight.w600, fontSize: 13)),
                  Text(a['subtitle'] as String? ?? '', style: TextStyle(fontFamily: 'Inter', fontSize: 11, color: Colors.grey.shade500)),
                ],
              ),
            ),
            Text(a['time'] as String? ?? '', style: TextStyle(fontFamily: 'Inter', fontSize: 10, color: Colors.grey.shade400)),
          ],
        ),
      )).toList(),
    );
  }
}
