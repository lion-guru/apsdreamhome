import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/utils/responsive_helper.dart';
import '../../../data/services/crm_service.dart';
import '../../widgets/app_widgets.dart';

class AdminDashboardPage extends ConsumerStatefulWidget {
  const AdminDashboardPage({super.key});

  @override
  ConsumerState<AdminDashboardPage> createState() => _AdminDashboardPageState();
}

class _AdminDashboardPageState extends ConsumerState<AdminDashboardPage> {
  Map<String, dynamic> _stats = {};
  List<dynamic> _recentActivity = [];
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    try {
      final crm = CRMService();
      final data = await crm.getAdminOverview();
      if (mounted) {
        setState(() {
          _stats = (data['stats'] is Map) ? Map<String, dynamic>.from(data['stats'] as Map) : {};
          _recentActivity = (data['recent_activity'] is List) ? List<dynamic>.from(data['recent_activity'] as List) : [];
          _loading = false;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _loading = false);
    }
  }

  String _formatCurrency(dynamic value) {
    final amount = (value is num) ? value.toDouble() : 0.0;
    if (amount >= 10000000) return '₹${(amount / 10000000).toStringAsFixed(1)}Cr';
    if (amount >= 100000) return '₹${(amount / 100000).toStringAsFixed(1)}L';
    if (amount >= 1000) return '₹${(amount / 1000).toStringAsFixed(1)}K';
    return '₹${amount.toStringAsFixed(0)}';
  }

  String _timeAgo(String? dateTime) {
    if (dateTime == null || dateTime.trim().isEmpty) return '';
    try {
      final dt = DateTime.parse(dateTime);
      final diff = DateTime.now().difference(dt);
      final l10n = AppLocalizations.current;
      if (diff.inMinutes < 1) return (l10n.languageCode == 'hi') ? 'अभी' : 'just now';
      if (diff.inMinutes < 60) return (l10n.languageCode == 'hi') ? '${diff.inMinutes} मि. पहले' : '${diff.inMinutes}m ago';
      if (diff.inHours < 24) return (l10n.languageCode == 'hi') ? '${diff.inHours} घं. पहले' : '${diff.inHours}h ago';
      if (diff.inDays < 30) return (l10n.languageCode == 'hi') ? '${diff.inDays} दि. पहले' : '${diff.inDays}d ago';
      final months = (diff.inDays / 30).floor();
      return (l10n.languageCode == 'hi') ? '$months माह पहले' : '${months}mo ago';
    } catch (_) {
      return '';
    }
  }

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      onRefresh: _loadData,
      child: CustomScrollView(
        slivers: [
          SliverToBoxAdapter(
            child: _loading
                ? SizedBox(
                    height: ResponsiveHelper.chartHeight(context),
                    child: const Center(child: CircularProgressIndicator()),
                  )
                : _buildContent(),
          ),
          const SliverToBoxAdapter(child: SizedBox(height: 32)),
        ],
      ),
    );
  }

  Widget _buildContent() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildStatsGrid(),
        const SizedBox(height: 8),
        _buildQuickActionsGrid(context),
        AppWidgets.sectionHeader(title: AppLocalizations.of(context).pendingApprovalsTitle, onSeeAll: () => context.push('/admin/bookings')),
        _buildPendingApprovals(context),
        AppWidgets.sectionHeader(title: AppLocalizations.of(context).recentActivity, onSeeAll: () {}),
        _buildRecentActivity(),
      ],
    );
  }

  Widget _buildStatsGrid() {
    final stats = [
      {
        'title': AppLocalizations.of(context).totalUsersLabel,
        'value': '${_stats['total_users'] ?? 0}',
        'icon': Icons.people_outline,
        'color': const Color(0xFF2563EB),
        'route': '/admin/customers',
      },
      {
        'title': AppLocalizations.of(context).associatesLabel,
        'value': '${_stats['active_associates'] ?? 0}',
        'icon': Icons.group_outlined,
        'color': const Color(0xFF7C3AED),
        'route': '/admin/customers?role=associate',
      },
      {
        'title': AppLocalizations.of(context).bookingsTodayLabel,
        'value': '${_stats['bookings_today'] ?? 0}',
        'icon': Icons.bookmark_outline,
        'color': const Color(0xFF059669),
        'route': '/admin/bookings',
      },
      {
        'title': AppLocalizations.of(context).revenueLabel,
        'value': _formatCurrency(_stats['total_revenue'] ?? 0),
        'icon': Icons.payments_outlined,
        'color': const Color(0xFFD97706),
        'route': '/admin/analytics',
      },
    ];

    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      padding: const EdgeInsets.all(16),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        childAspectRatio: 1.4,
        crossAxisSpacing: 12,
        mainAxisSpacing: 12,
      ),
      itemCount: stats.length,
      itemBuilder: (context, index) {
        final stat = stats[index];
        final color = stat['color'] as Color;
        final route = stat['route'] as String;
        return Material(
          color: Colors.transparent,
          child: InkWell(
            borderRadius: BorderRadius.circular(16),
            onTap: () => context.push(route),
            child: Ink(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors: [color.withValues(alpha: 0.14), Colors.white],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: color.withValues(alpha: 0.18)),
                boxShadow: [
                  BoxShadow(
                    color: color.withValues(alpha: 0.10),
                    blurRadius: 10,
                    offset: const Offset(0, 4),
                  ),
                ],
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: color.withValues(alpha: 0.14),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Icon(stat['icon'] as IconData, color: color, size: 24),
                      ),
                      const Spacer(),
                      Icon(Icons.arrow_forward_ios_rounded, size: 14, color: color.withValues(alpha: 0.55)),
                    ],
                  ),
                  const Spacer(),
                  Text(
                    stat['value'] as String,
                    style: TextStyle(fontSize: ResponsiveHelper.fontSize(context, 24), fontWeight: FontWeight.bold, color: color),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    stat['title'] as String,
                    style: TextStyle(fontSize: 12, color: Colors.grey.shade700, fontWeight: FontWeight.w500),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _buildQuickActionsGrid(BuildContext context) {
    final actions = [
      {'title': AppLocalizations.of(context).navColonies, 'subtitle': AppLocalizations.of(context).manageColoniesSubtitle, 'icon': Icons.location_city, 'color': Colors.blue, 'route': '/admin/colonies'},
      {'title': AppLocalizations.of(context).navPlots, 'subtitle': AppLocalizations.of(context).updatePlotStatusSubtitle, 'icon': Icons.map, 'color': Colors.green, 'route': '/admin/plots'},
      {'title': AppLocalizations.of(context).bookingsLabel, 'subtitle': AppLocalizations.of(context).approveBookingsSubtitle, 'icon': Icons.book_online, 'color': Colors.orange, 'route': '/admin/bookings'},
      {'title': 'CRM', 'subtitle': AppLocalizations.of(context).manageLeadsSubtitle, 'icon': Icons.leaderboard, 'color': Colors.red, 'route': '/admin/crm'},
      {'title': AppLocalizations.of(context).usersLabel, 'subtitle': AppLocalizations.of(context).manageUsersSubtitle, 'icon': Icons.people, 'color': Colors.teal, 'route': '/admin/customers'},
      {'title': AppLocalizations.of(context).marketingTitle, 'subtitle': AppLocalizations.of(context).campaignsSubtitle, 'icon': Icons.campaign, 'color': Colors.indigo, 'route': '/admin/marketing'},
      {'title': AppLocalizations.of(context).sponsorChangesTitle, 'subtitle': AppLocalizations.of(context).teamTransfersSubtitle, 'icon': Icons.swap_horiz, 'color': Colors.deepOrange, 'route': '/admin/sponsor-change-requests'},
      {'title': AppLocalizations.of(context).payoutRequestsTitle, 'subtitle': AppLocalizations.of(context).withdrawalsQueueSubtitle, 'icon': Icons.payments_outlined, 'color': const Color(0xFF15803D), 'route': '/admin/payout-requests'},
      {'title': AppLocalizations.of(context).enquiriesTitle, 'subtitle': AppLocalizations.of(context).inboundLeadsDeskSubtitle, 'icon': Icons.mark_email_read_outlined, 'color': const Color(0xFF0369A1), 'route': '/admin/inquiries'},
      {'title': AppLocalizations.of(context).kycRequestsTitle, 'subtitle': AppLocalizations.of(context).identityVerificationSubtitle, 'icon': Icons.verified_user_outlined, 'color': const Color(0xFF6D28D9), 'route': '/admin/kyc'},
      {'title': AppLocalizations.of(context).assignmentApprovalsTitle, 'subtitle': AppLocalizations.of(context).reassignmentQueueSubtitle, 'icon': Icons.task_alt, 'color': const Color(0xFFB45309), 'route': '/admin/assignment-approvals'},
      {'title': AppLocalizations.of(context).legalApprovalTitle, 'subtitle': AppLocalizations.of(context).legalDraftWorkflowSubtitle, 'icon': Icons.gavel, 'color': const Color(0xFF9A3412), 'route': '/admin/legal-approvals'},
      {'title': AppLocalizations.of(context).departmentRequestsTitle, 'subtitle': AppLocalizations.of(context).crossDeptQueueSubtitle, 'icon': Icons.hub_outlined, 'color': const Color(0xFF0F766E), 'route': '/admin/department-requests'},
      {'title': AppLocalizations.of(context).jobApplicationsTitle, 'subtitle': AppLocalizations.of(context).atsApplicationsSubtitle, 'icon': Icons.work_outline, 'color': const Color(0xFF155E75), 'route': '/admin/job-applications'},
      {'title': AppLocalizations.of(context).disbursementsTitle, 'subtitle': AppLocalizations.of(context).contractorPaymentsSubtitle, 'icon': Icons.payments_outlined, 'color': const Color(0xFF065F46), 'route': '/admin/disbursements'},
      {'title': AppLocalizations.of(context).leaveManagementTitle, 'subtitle': AppLocalizations.of(context).approveLeaveRequestsSubtitle, 'icon': Icons.event_available_outlined, 'color': const Color(0xFF7C3AED), 'route': '/admin/leave-requests'},
      {'title': AppLocalizations.of(context).supportTicketsTitle, 'subtitle': AppLocalizations.of(context).customerTicketDeskSubtitle, 'icon': Icons.support_agent_outlined, 'color': const Color(0xFFBE185D), 'route': '/admin/support-tickets'},
      {'title': AppLocalizations.of(context).expenseClaimsTitle, 'subtitle': AppLocalizations.of(context).reimbursementApprovalsSubtitle, 'icon': Icons.receipt_long_outlined, 'color': const Color(0xFFB91C1C), 'route': '/admin/expense-claims'},
      {'title': AppLocalizations.of(context).salaryAdvancesTitle, 'subtitle': AppLocalizations.of(context).advanceApprovalsSubtitle, 'icon': Icons.savings_outlined, 'color': const Color(0xFF047857), 'route': '/admin/salary-advances'},
      {'title': AppLocalizations.of(context).overtimeRequestsTitle, 'subtitle': AppLocalizations.of(context).approveOvertimeSubtitle, 'icon': Icons.more_time_outlined, 'color': const Color(0xFF4338CA), 'route': '/admin/overtime-requests'},
      {'title': AppLocalizations.of(context).legalDisputesTitle, 'subtitle': AppLocalizations.of(context).disputeBoardSubtitle, 'icon': Icons.gavel_outlined, 'color': const Color(0xFF7F1D1D), 'route': '/admin/legal-disputes'},
      {'title': AppLocalizations.of(context).selfServiceGrievancesLabel, 'subtitle': AppLocalizations.of(context).employeeGrievanceDeskSubtitle, 'icon': Icons.support_outlined, 'color': const Color(0xFF1D4ED8), 'route': '/admin/grievances'},
      {'title': AppLocalizations.of(context).recalculationsTitle, 'subtitle': AppLocalizations.of(context).commissionRecalcQueueSubtitle, 'icon': Icons.calculate_outlined, 'color': const Color(0xFF6D28D9), 'route': '/admin/commission-recalculations'},
      {'title': AppLocalizations.of(context).nocRegistryTitle, 'subtitle': AppLocalizations.of(context).nocRegistrySubtitle, 'icon': Icons.how_to_reg_outlined, 'color': const Color(0xFF0E7490), 'route': '/admin/noc-registry'},
      {'title': AppLocalizations.of(context).legalEnquiriesTitle, 'subtitle': AppLocalizations.of(context).enquiryTrackingDeskSubtitle, 'icon': Icons.request_quote_outlined, 'color': const Color(0xFF4C1D95), 'route': '/admin/legal-enquiries'},
      {'title': AppLocalizations.of(context).userResalePropertiesTitle, 'subtitle': AppLocalizations.of(context).ownerListingModerationSubtitle, 'icon': Icons.villa_outlined, 'color': const Color(0xFF9A3412), 'route': '/admin/user-properties'},
      {'title': AppLocalizations.of(context).serviceEnquiriesTitle, 'subtitle': AppLocalizations.of(context).serviceInterestsDeskSubtitle, 'icon': Icons.support_agent_outlined, 'color': const Color(0xFF0F766E), 'route': '/admin/service-enquiries'},
      {'title': AppLocalizations.of(context).possessionHandoverTitle, 'subtitle': AppLocalizations.of(context).checklistDefectsSubtitle, 'icon': Icons.key_outlined, 'color': const Color(0xFF1E40AF), 'route': '/admin/possessions'},
      {'title': AppLocalizations.of(context).contentModerationTitle, 'subtitle': AppLocalizations.of(context).newsBlogDraftsSubtitle, 'icon': Icons.inbox_outlined, 'color': const Color(0xFFB45309), 'route': '/admin/content-moderation'},
      {'title': AppLocalizations.of(context).agreementsTitle, 'subtitle': AppLocalizations.of(context).agreementStatusDeskSubtitle, 'icon': Icons.description_outlined, 'color': const Color(0xFF7E22CE), 'route': '/admin/agreements-desk'},
      {'title': AppLocalizations.of(context).serviceDesksTitle, 'subtitle': AppLocalizations.of(context).serviceDesksSubtitle, 'icon': Icons.assignment_outlined, 'color': const Color(0xFF0369A1), 'route': '/admin/service-desks'},
      {'title': AppLocalizations.of(context).globalSearchTitle, 'subtitle': AppLocalizations.of(context).allAdminModulesSearchSubtitle, 'icon': Icons.manage_search, 'color': const Color(0xFF334155), 'route': '/admin/search'},
      {'title': AppLocalizations.of(context).moduleDirectoryTitle, 'subtitle': AppLocalizations.of(context).allNativeAdminScreensSubtitle, 'icon': Icons.widgets_outlined, 'color': const Color(0xFF475569), 'route': '/admin/modules'},
    ];

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(AppLocalizations.of(context).managementTitle, style: Theme.of(context).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.bold)),
          const SizedBox(height: 16),
          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              // 0.9 overflowed by a few px on 3-col phones with 2-line
              // titles (owner-reported yellow stripe); 0.8 leaves headroom.
              crossAxisCount: 3, childAspectRatio: 0.8, crossAxisSpacing: 12, mainAxisSpacing: 12,
            ),
            itemCount: actions.length,
            itemBuilder: (context, index) {
              final action = actions[index];
              return GestureDetector(
                onTap: () => context.push(action['route'] as String),
                child: Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    // Theme-aware surface: a hardcoded white tile made
                    // the (theme-inherited, near-white in dark mode)
                    // title invisible in Dark Mode.
                    color: Theme.of(context).cardColor,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: Theme.of(context).dividerColor),
                  ),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Container(
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: (action['color'] as Color).withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Icon(action['icon'] as IconData, color: action['color'] as Color, size: 28),
                      ),
                      const SizedBox(height: 8),
                      Text(action['title'] as String, style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12, color: Theme.of(context).colorScheme.onSurface), textAlign: TextAlign.center),
                      const SizedBox(height: 2),
                      Text(action['subtitle'] as String, style: TextStyle(fontSize: 10, color: Colors.grey.shade500), textAlign: TextAlign.center, maxLines: 1, overflow: TextOverflow.ellipsis),
                    ],
                  ),
                ),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _buildPendingApprovals(BuildContext context) {
    final int hotLeads = int.tryParse('${_stats['hot_leads'] ?? 0}') ?? 0;
    final int pendingCommissions = int.tryParse('${_stats['pending_commissions'] ?? 0}') ?? 0;
    final int pendingSponsorChanges = int.tryParse('${_stats['pending_sponsor_changes'] ?? 0}') ?? 0;
    final int pendingPayoutRequests = int.tryParse('${_stats['pending_payout_requests'] ?? 0}') ?? 0;
    final int newInquiries = int.tryParse('${_stats['new_inquiries'] ?? 0}') ?? 0;
    final int pendingKyc = int.tryParse('${_stats['pending_kyc'] ?? 0}') ?? 0;
    final int pendingAssignmentRequests = int.tryParse('${_stats['pending_assignment_requests'] ?? 0}') ?? 0;
    final int pendingLegalApprovals = int.tryParse('${_stats['pending_legal_approvals'] ?? 0}') ?? 0;
    final int pendingDepartmentRequests = int.tryParse('${_stats['pending_department_requests'] ?? 0}') ?? 0;
    final int newJobApplications = int.tryParse('${_stats['new_job_applications'] ?? 0}') ?? 0;
    final int pendingDisbursements = int.tryParse('${_stats['pending_disbursements'] ?? 0}') ?? 0;

    final items = <Map<String, dynamic>>[
      if (hotLeads > 0) {
        'type': 'leads',
        'title': AppLocalizations.of(context).hotLeadsTitle,
        'subtitle': AppLocalizations.of(context).hotLeadsNeedAttentionSubtitle('$hotLeads'),
        'count': hotLeads,
        'color': Colors.red,
      },
      if (pendingCommissions > 0) {
        'type': 'commission',
        'title': AppLocalizations.of(context).commissionPayoutsTitle,
        'subtitle': AppLocalizations.of(context).pendingCommissionRecordsSubtitle('$pendingCommissions'),
        'count': pendingCommissions,
        'color': Colors.orange,
      },
      if (pendingSponsorChanges > 0) {
        'type': 'sponsor_change',
        'title': AppLocalizations.of(context).sponsorChangesTitle,
        'subtitle': AppLocalizations.of(context).pendingTeamTransferRequestsSubtitle('$pendingSponsorChanges'),
        'count': pendingSponsorChanges,
        'color': Colors.deepOrange,
      },
      if (pendingPayoutRequests > 0) {
        'type': 'payout_request',
        'title': AppLocalizations.of(context).payoutRequestsTitle,
        'subtitle': AppLocalizations.of(context).pendingWithdrawalRequestsSubtitle('$pendingPayoutRequests'),
        'count': pendingPayoutRequests,
        'color': const Color(0xFF15803D),
      },
      if (newInquiries > 0) {
        'type': 'inquiry',
        'title': AppLocalizations.of(context).newEnquiriesTitle,
        'subtitle': AppLocalizations.of(context).newInquiriesToReviewSubtitle('$newInquiries'),
        'count': newInquiries,
        'color': const Color(0xFF0369A1),
      },
      if (pendingKyc > 0) {
        'type': 'kyc',
        'title': AppLocalizations.of(context).kycRequestsTitle,
        'subtitle': AppLocalizations.of(context).pendingIdentityVerificationsSubtitle('$pendingKyc'),
        'count': pendingKyc,
        'color': const Color(0xFF6D28D9),
      },
      if (pendingAssignmentRequests > 0) {
        'type': 'assignment_request',
        'title': AppLocalizations.of(context).assignmentApprovalsTitle,
        'subtitle': AppLocalizations.of(context).pendingReassignmentRequestsSubtitle('$pendingAssignmentRequests'),
        'count': pendingAssignmentRequests,
        'color': const Color(0xFFB45309),
      },
      if (pendingLegalApprovals > 0) {
        'type': 'legal_approval',
        'title': AppLocalizations.of(context).legalApprovalTitle,
        'subtitle': AppLocalizations.of(context).itemsPendingLegalReviewSubtitle('$pendingLegalApprovals'),
        'count': pendingLegalApprovals,
        'color': const Color(0xFF9A3412),
      },
      if (pendingDepartmentRequests > 0) {
        'type': 'department_request',
        'title': AppLocalizations.of(context).departmentRequestsTitle,
        'subtitle': AppLocalizations.of(context).crossDeptRequestsPendingSubtitle('$pendingDepartmentRequests'),
        'count': pendingDepartmentRequests,
        'color': const Color(0xFF0F766E),
      },
      if (newJobApplications > 0) {
        'type': 'job_application',
        'title': AppLocalizations.of(context).jobApplicationsTitle,
        'subtitle': AppLocalizations.of(context).newApplicationsToReviewSubtitle('$newJobApplications'),
        'count': newJobApplications,
        'color': const Color(0xFF155E75),
      },
      if (pendingDisbursements > 0) {
        'type': 'disbursement',
        'title': AppLocalizations.of(context).disbursementsTitle,
        'subtitle': AppLocalizations.of(context).disbursementsInApprovalQueueSubtitle('$pendingDisbursements'),
        'count': pendingDisbursements,
        'color': const Color(0xFF065F46),
      },
      {
        'type': 'colonies',
        'title': AppLocalizations.of(context).navColonies,
        'subtitle': AppLocalizations.of(context).activeColoniesPlotsSubtitle('${_stats['total_colonies'] ?? 0}', '${_stats['total_plots'] ?? 0}'),
        'count': _stats['total_colonies'] ?? 0,
        'color': Colors.blue,
      },
    ];

    return ListView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      padding: const EdgeInsets.symmetric(horizontal: 16),
      itemCount: items.length,
      itemBuilder: (context, index) {
        final item = items[index];
        final card = AppWidgets.customCard(
          child: Row(
            children: [
              Container(
                width: 50, height: 50,
                decoration: BoxDecoration(
                  color: (item['color'] as Color).withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(Icons.pending_actions, color: item['color'] as Color),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(item['title'] as String, style: const TextStyle(fontWeight: FontWeight.bold)),
                    const SizedBox(height: 4),
                    Text(item['subtitle'] as String, style: TextStyle(fontSize: 12, color: Colors.grey.shade600)),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(
                  color: (item['color'] as Color).withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text('${item['count']}', style: TextStyle(fontWeight: FontWeight.bold, color: item['color'] as Color)),
              ),
            ],
          ),
        );
        // Sponsor-change + payout entries deep-link to their desks;
        // sibling entries stay display-only (legacy behavior, unchanged).
        const typeRoutes = <String, String>{
          'sponsor_change': '/admin/sponsor-change-requests',
          'payout_request': '/admin/payout-requests',
          'inquiry': '/admin/inquiries',
          'kyc': '/admin/kyc',
          'assignment_request': '/admin/assignment-approvals',
          'legal_approval': '/admin/legal-approvals',
          'department_request': '/admin/department-requests',
          'leave_request': '/admin/leave-requests',
          'support_tickets': '/admin/support-tickets',
          'expense_claim': '/admin/expense-claims',
          'salary_advance': '/admin/salary-advances',
          'overtime_request': '/admin/overtime-requests',
          'legal_dispute': '/admin/legal-disputes',
          'grievance': '/admin/grievances',
          'commission_recalc': '/admin/commission-recalculations',
          'noc_registry': '/admin/noc-registry',
          'legal_enquiry': '/admin/legal-enquiries',
          'user_property': '/admin/user-properties',
          'service_interest': '/admin/service-enquiries',
          'possession': '/admin/possessions',
          'content_moderation': '/admin/content-moderation',
          'agreement_admin': '/admin/agreements-desk',
          'service_desk': '/admin/service-desks',
          'job_application': '/admin/job-applications',
          'disbursement': '/admin/disbursements',
        };
        final route = typeRoutes[item['type']];
        if (route != null) {
          return GestureDetector(
            onTap: () => context.push(route),
            child: card,
          );
        }
        return card;
      },
    );
  }

  Widget _buildRecentActivity() {
    if (_recentActivity.isEmpty) {
      return Padding(
        padding: const EdgeInsets.all(16),
        child: AppWidgets.customCard(
          child: Center(
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Text(AppLocalizations.of(context).noRecentActivityEmpty, style: TextStyle(color: Colors.grey.shade500)),
            ),
          ),
        ),
      );
    }

    IconData iconForType(String? type) {
      switch (type) {
        case 'call': return Icons.phone;
        case 'sms': return Icons.message;
        case 'email': return Icons.email;
        case 'whatsapp': return Icons.chat;
        case 'visit': return Icons.location_on;
        case 'meeting': return Icons.people;
        case 'note': return Icons.note;
        default: return Icons.info_outline;
      }
    }

    Color colorForType(String? type) {
      switch (type) {
        case 'call': return Colors.green;
        case 'sms': return Colors.blue;
        case 'email': return Colors.indigo;
        case 'whatsapp': return const Color(0xFF25D366);
        case 'visit': return Colors.orange;
        case 'meeting': return Colors.purple;
        default: return Colors.grey;
      }
    }

    return ListView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(16, 0, 16, 96),
      itemCount: _recentActivity.length,
      itemBuilder: (context, index) {
        final a = _recentActivity[index];
        final type = a['interaction_type'] as String?;
        return AppWidgets.customCard(
          child: Row(
            children: [
              Container(
                width: 40, height: 40,
                decoration: BoxDecoration(
                  color: colorForType(type).withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Icon(iconForType(type), color: colorForType(type), size: 20),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '${a['subject'] ?? type ?? AppLocalizations.of(context).activityFallbackLabel}',
                      style: const TextStyle(fontWeight: FontWeight.bold),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      () {
                        final lead = (a['lead_name'] ?? '').toString().trim();
                        final body = (a['body'] ?? '').toString().trim();
                        if (lead.isNotEmpty && body.isNotEmpty) return '$lead - $body';
                        if (lead.isNotEmpty) return lead;
                        if (body.isNotEmpty) return body;
                        return (AppLocalizations.of(context).languageCode == 'hi') ? 'विवरण उपलब्ध नहीं' : 'No details';
                      }(),
                      style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Text(
                _timeAgo(a['created_at']?.toString()),
                style: TextStyle(fontSize: 11, color: Colors.grey.shade500),
              ),
            ],
          ),
        );
      },
    );
  }
}
