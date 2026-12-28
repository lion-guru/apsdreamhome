import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/localization/app_localizations.dart';
import '../../../../core/router/app_router.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../data/models/user_model.dart';

/// A single entry in the Self Service hub.
class SelfServiceTile {
  const SelfServiceTile({
    required this.label,
    required this.subtitle,
    required this.icon,
    required this.route,
  });

  final String label;
  final String subtitle;
  final IconData icon;
  final String route;
}

/// A titled group of [SelfServiceTile]s.
class SelfServiceGroup {
  const SelfServiceGroup({
    required this.title,
    required this.caption,
    required this.tiles,
  });

  final String title;
  final String caption;
  final List<SelfServiceTile> tiles;
}

/// The hub's tile catalogue. Kept as data so tests can assert every route
/// without pumping the page.
const List<SelfServiceGroup> selfServiceGroups = [
  SelfServiceGroup(
    title: 'Money',
    caption: 'Advances, expenses, overtime and leave encashment',
    tiles: [
      SelfServiceTile(
        label: 'Advances',
        subtitle: 'Salary advance or loan',
        icon: Icons.savings_outlined,
        route: '/employee/self-service/advances',
      ),
      SelfServiceTile(
        label: 'Expenses',
        subtitle: 'Claim reimbursements',
        icon: Icons.receipt_long_outlined,
        route: '/employee/self-service/expenses',
      ),
      SelfServiceTile(
        label: 'Overtime',
        subtitle: 'Apply and track OT',
        icon: Icons.more_time_outlined,
        route: '/employee/self-service/overtime',
      ),
      SelfServiceTile(
        label: 'Encashment',
        subtitle: 'Encash earned leave',
        icon: Icons.paid_outlined,
        route: '/employee/self-service/encashment',
      ),
    ],
  ),
  SelfServiceGroup(
    title: 'Work',
    caption: 'Shifts, support and workplace requests',
    tiles: [
      SelfServiceTile(
        label: 'Shift Swaps',
        subtitle: 'Request or respond',
        icon: Icons.swap_horiz,
        route: '/employee/self-service/shift-swaps',
      ),
      SelfServiceTile(
        label: 'Helpdesk',
        subtitle: 'IT, HR, finance tickets',
        icon: Icons.support_agent_outlined,
        route: '/employee/self-service/helpdesk',
      ),
      SelfServiceTile(
        label: 'Grievances',
        subtitle: 'Raise and track concerns',
        icon: Icons.gavel_outlined,
        route: '/employee/self-service/grievances',
      ),
      SelfServiceTile(
        label: 'Training',
        subtitle: 'Courses and progress',
        icon: Icons.school_outlined,
        route: '/employee/self-service/training',
      ),
      SelfServiceTile(
        label: 'Assets',
        subtitle: 'Assigned items & issues',
        icon: Icons.devices_other_outlined,
        route: '/employee/self-service/assets',
      ),
      SelfServiceTile(
        label: 'Announcements',
        subtitle: 'Company updates',
        icon: Icons.campaign_outlined,
        route: '/employee/self-service/announcements',
      ),
      SelfServiceTile(
        label: 'Performance',
        subtitle: 'Goals and checkpoints',
        icon: Icons.track_changes_outlined,
        route: '/employee/self-service/performance',
      ),
      SelfServiceTile(
        label: 'Holidays',
        subtitle: 'Company holiday calendar',
        icon: Icons.event_outlined,
        route: '/employee/self-service/holidays',
      ),
    ],
  ),
  SelfServiceGroup(
    title: 'Tax & Docs',
    caption: 'Regime, investments and Form 16',
    tiles: [
      SelfServiceTile(
        label: 'Tax Regime',
        subtitle: 'Old vs new regime',
        icon: Icons.account_balance_outlined,
        route: '/employee/self-service/tax-regime',
      ),
      SelfServiceTile(
        label: 'Investment Declaration',
        subtitle: '80C, 80D, HRA and more',
        icon: Icons.trending_up,
        route: '/employee/self-service/investment-declaration',
      ),
      SelfServiceTile(
        label: 'Form 16',
        subtitle: 'Generate and download',
        icon: Icons.description_outlined,
        route: '/employee/self-service/form16',
      ),
      // Reuses the existing documents locker page (token-scoped, works for
      // every role - verified with an employee token).
      SelfServiceTile(
        label: 'Documents',
        subtitle: 'Aapke documents locker',
        icon: Icons.folder_outlined,
        route: '/employee/self-service/documents',
      ),
    ],
  ),
];

/// Self Service hub for employees: grouped tiles into every HR feature the
/// mobile API exposes under /self-service/*, plus role-aware desks so the
/// same portal serves every department.
class SelfServiceHubPage extends StatelessWidget {
  const SelfServiceHubPage({super.key});

  static List<SelfServiceGroup> localizedGroups(AppLocalizations l10n) {
    return [
      SelfServiceGroup(
        title: l10n.selfServiceMoneyTitle,
        caption: l10n.selfServiceMoneyCaption,
        tiles: [
          SelfServiceTile(
            label: l10n.selfServiceAdvancesLabel,
            subtitle: l10n.selfServiceAdvancesSubtitle,
            icon: Icons.savings_outlined,
            route: '/employee/self-service/advances',
          ),
          SelfServiceTile(
            label: l10n.selfServiceExpensesLabel,
            subtitle: l10n.selfServiceExpensesSubtitle,
            icon: Icons.receipt_long_outlined,
            route: '/employee/self-service/expenses',
          ),
          SelfServiceTile(
            label: l10n.selfServiceOvertimeLabel,
            subtitle: l10n.selfServiceOvertimeSubtitle,
            icon: Icons.more_time_outlined,
            route: '/employee/self-service/overtime',
          ),
          SelfServiceTile(
            label: l10n.selfServiceEncashmentLabel,
            subtitle: l10n.selfServiceEncashmentSubtitle,
            icon: Icons.paid_outlined,
            route: '/employee/self-service/encashment',
          ),
        ],
      ),
      SelfServiceGroup(
        title: l10n.selfServiceWorkTitle,
        caption: l10n.selfServiceWorkCaption,
        tiles: [
          SelfServiceTile(
            label: l10n.selfServiceShiftSwapsLabel,
            subtitle: l10n.selfServiceShiftSwapsSubtitle,
            icon: Icons.swap_horiz,
            route: '/employee/self-service/shift-swaps',
          ),
          SelfServiceTile(
            label: l10n.selfServiceHelpdeskLabel,
            subtitle: l10n.selfServiceHelpdeskSubtitle,
            icon: Icons.support_agent_outlined,
            route: '/employee/self-service/helpdesk',
          ),
          SelfServiceTile(
            label: l10n.selfServiceGrievancesLabel,
            subtitle: l10n.selfServiceGrievancesSubtitle,
            icon: Icons.gavel_outlined,
            route: '/employee/self-service/grievances',
          ),
          SelfServiceTile(
            label: l10n.selfServiceTrainingLabel,
            subtitle: l10n.selfServiceTrainingSubtitle,
            icon: Icons.school_outlined,
            route: '/employee/self-service/training',
          ),
          SelfServiceTile(
            label: l10n.selfServiceAssetsLabel,
            subtitle: l10n.selfServiceAssetsSubtitle,
            icon: Icons.devices_other_outlined,
            route: '/employee/self-service/assets',
          ),
          SelfServiceTile(
            label: l10n.selfServiceAnnouncementsLabel,
            subtitle: l10n.selfServiceAnnouncementsSubtitle,
            icon: Icons.campaign_outlined,
            route: '/employee/self-service/announcements',
          ),
          SelfServiceTile(
            label: l10n.selfServicePerformanceLabel,
            subtitle: l10n.selfServicePerformanceSubtitle,
            icon: Icons.track_changes_outlined,
            route: '/employee/self-service/performance',
          ),
          SelfServiceTile(
            label: l10n.selfServiceHolidaysLabel,
            subtitle: l10n.selfServiceHolidaysSubtitle,
            icon: Icons.event_outlined,
            route: '/employee/self-service/holidays',
          ),
        ],
      ),
      SelfServiceGroup(
        title: l10n.selfServiceTaxDocsTitle,
        caption: l10n.selfServiceTaxDocsCaption,
        tiles: [
          SelfServiceTile(
            label: l10n.selfServiceTaxRegimeLabel,
            subtitle: l10n.selfServiceTaxRegimeSubtitle,
            icon: Icons.account_balance_outlined,
            route: '/employee/self-service/tax-regime',
          ),
          SelfServiceTile(
            label: l10n.selfServiceInvestmentDeclarationLabel,
            subtitle: l10n.selfServiceInvestmentDeclarationSubtitle,
            icon: Icons.trending_up,
            route: '/employee/self-service/investment-declaration',
          ),
          SelfServiceTile(
            label: l10n.selfServiceForm16Label,
            subtitle: l10n.selfServiceForm16Subtitle,
            icon: Icons.description_outlined,
            route: '/employee/self-service/form16',
          ),
          SelfServiceTile(
            label: l10n.selfServiceDocumentsLabel,
            subtitle: l10n.selfServiceDocumentsSubtitle,
            icon: Icons.folder_outlined,
            route: '/employee/self-service/documents',
          ),
        ],
      ),
    ];
  }

  /// Role/department-aware entries. Every employee gets the shared work desks;
  /// team leads get team attendance, telecalling staff their calling desk and
  /// admin-power roles the full admin panel. Routes are existing app routes.
  static SelfServiceGroup? roleGroupFor(User? user, {AppLocalizations? l10n}) {
    if (user == null) return null;
    final role = (user.role ?? user.rank).toLowerCase();
    final tiles = <SelfServiceTile>[
      SelfServiceTile(
        label: l10n?.selfServiceMyTasksLabel ?? 'My Tasks',
        subtitle: l10n?.selfServiceMyTasksSubtitle ?? 'Assigned work',
        icon: Icons.task_alt,
        route: '/employee/tasks',
      ),
      SelfServiceTile(
        label: 'CRM',
        subtitle: l10n?.selfServiceCrmSubtitle ?? 'Leads and customers',
        icon: Icons.campaign_outlined,
        route: '/employee/crm',
      ),
      SelfServiceTile(
        label: l10n?.selfServiceSiteVisitsLabel ?? 'Site Visits',
        subtitle: l10n?.selfServiceSiteVisitsSubtitle ?? 'Visits and dispatch',
        icon: Icons.directions_car_outlined,
        route: '/employee/site-visits',
      ),
      if (role.contains('lead') || role.contains('manager'))
        SelfServiceTile(
          label: l10n?.selfServiceTeamAttendanceLabel ?? 'Team Attendance',
          subtitle: l10n?.selfServiceTeamAttendanceSubtitle ?? 'Your team today',
          icon: Icons.groups_outlined,
          route: '/employee/team-attendance',
        ),
      if (role.contains('telecall'))
        SelfServiceTile(
          label: l10n?.selfServiceTelecallingDeskLabel ?? 'Telecalling Desk',
          subtitle: l10n?.selfServiceTelecallingDeskSubtitle ?? 'Calling dashboard',
          icon: Icons.phone_in_talk_outlined,
          route: '/telecaller/dashboard',
        ),
      if (user.isAdmin)
        SelfServiceTile(
          label: l10n?.selfServiceAdminPanelLabel ?? 'Admin Panel',
          subtitle: l10n?.selfServiceAdminPanelSubtitle ?? 'Full company control',
          icon: Icons.admin_panel_settings_outlined,
          route: '/admin',
        ),
    ];
    if (tiles.isEmpty) return null;
    final roleLabel = role.replaceAll('_', ' ');
    return SelfServiceGroup(
      title: l10n?.selfServiceYourRoleTitle ?? 'Your Role',
      caption: l10n?.selfServiceRoleCaption(roleLabel) ??
          'Desks for your department ($roleLabel)',
      tiles: tiles,
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final user = AuthBridge.instance.currentUser.value;
    final roleGroup = roleGroupFor(user, l10n: l10n);
    final groups = [
      ...localizedGroups(l10n),
      ?roleGroup,
    ];
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Container(
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [AppTheme.primaryColor, Color(0xFF4338CA)],
            ),
            borderRadius: BorderRadius.circular(16),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Icon(Icons.work_outline, color: Colors.white, size: 20),
                  const SizedBox(width: 8),
                  Text(
                    l10n.selfServiceHubTitle,
                    style: const TextStyle(
                      fontFamily: 'Inter',
                      color: Colors.white,
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                l10n.selfServiceHubSubtitle,
                style: const TextStyle(color: Colors.white70, fontSize: 12),
              ),
            ],
          ),
        ),
        const SizedBox(height: 8),
        for (final group in groups) ...[
          Padding(
            padding: const EdgeInsets.only(top: 14, bottom: 8),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  group.title,
                  style: const TextStyle(
                    fontFamily: 'Inter',
                    fontSize: 15,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.textPrimaryLight,
                  ),
                ),
                Text(
                  group.caption,
                  style: const TextStyle(
                    fontSize: 11,
                    color: AppTheme.textSecondaryLight,
                  ),
                ),
              ],
            ),
          ),
          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 2,
              childAspectRatio: 1.5,
              crossAxisSpacing: 10,
              mainAxisSpacing: 10,
            ),
            itemCount: group.tiles.length,
            itemBuilder: (context, index) =>
                _SelfServiceTileCard(tile: group.tiles[index]),
          ),
        ],
        const SizedBox(height: 24),
      ],
    );
  }
}

class _SelfServiceTileCard extends StatelessWidget {
  const _SelfServiceTileCard({required this.tile});

  final SelfServiceTile tile;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      borderRadius: BorderRadius.circular(12),
      onTap: () => context.push(tile.route),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: const Color(0xFFE8DFD0)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(tile.icon, color: AppTheme.primaryColor, size: 22),
            const Spacer(),
            Text(
              tile.label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(
                fontFamily: 'Inter',
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: AppTheme.textPrimaryLight,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              tile.subtitle,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(
                fontSize: 10.5,
                color: AppTheme.textSecondaryLight,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
