import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/utils/responsive_helper.dart';
import '../../../data/services/auth_service.dart';
import '../../../data/repositories/mlm_repository.dart';
import '../../../data/models/user_model.dart';
import '../../widgets/app_widgets.dart';
import '../../../core/utils/parse_helpers.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';

/// Server-side Code of Conduct consent (web portal parity — the web
/// dashboard blocks until accepted). Mobile mirror: status endpoint.
final legalConsentStatusProvider =
    FutureProvider<Map<String, dynamic>>((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/api/v2/mobile/associate/legal-consent/status');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Could not load consent status.');
});

bool _legalConsentDialogShown = false;

class AssociateDashboardPage extends ConsumerWidget {
  const AssociateDashboardPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final userAsync = ref.watch(currentUserDataProvider);

    return Scaffold(
      body: userAsync.when(
        data: (user) {
          if (user == null) {
            return AppWidgets.errorWidget(
              message: 'User not found',
              onRetry: () => ref.refresh(currentUserDataProvider),
            );
          }

          // Legal consent gate (web parity): prompt once per app session
          // until the server records Code of Conduct acceptance.
          final consentAsync = ref.watch(legalConsentStatusProvider);
          consentAsync.whenData((st) {
            if (st['accepted'] != true && !_legalConsentDialogShown) {
              _legalConsentDialogShown = true;
              WidgetsBinding.instance.addPostFrameCallback((_) {
                if (context.mounted) _showLegalConsentDialog(context, ref);
              });
            }
          });

          final commissionAsync = ref.watch(mlmSummaryProvider);
          final rankProgressAsync = ref.watch(rankProgressProvider);
          final recentCommissionsAsync = ref.watch(commissionsProvider(null));

          return RefreshIndicator(
            onRefresh: () async {
              ref.invalidate(currentUserDataProvider);
              ref.invalidate(mlmSummaryProvider);
              ref.invalidate(rankProgressProvider);
              ref.invalidate(commissionsProvider(null));
              await Future.delayed(const Duration(milliseconds: 500));
            },
            color: AppTheme.primaryColor,
            child: CustomScrollView(
              slivers: [
                // App Bar
                SliverToBoxAdapter(child: _buildAppBar(context, user)),

                // Stats Cards
                commissionAsync.when(
                  data: (summary) => SliverToBoxAdapter(
                    child: _buildStatsCards(context, summary),
                  ),
                  loading: () => SliverToBoxAdapter(
                    child: AppWidgets.shimmerLoading(
                      child: Container(
                        height: 120,
                        margin: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(16),
                        ),
                      ),
                    ),
                  ),
                  error: (error, stack) => SliverToBoxAdapter(
                    child: AppWidgets.errorWidget(
                      message: error.toString(),
                      onRetry: () => ref.refresh(mlmSummaryProvider),
                    ),
                  ),
                ),

                // Quick Actions
                SliverToBoxAdapter(child: _buildQuickActions(context)),

                // Rank Progress (from API)
                rankProgressAsync.when(
                  data: (rankData) => SliverToBoxAdapter(
                    child: _buildRankProgressFromAPI(context, rankData),
                  ),
                  loading: () => SliverToBoxAdapter(
                    child: AppWidgets.shimmerLoading(
                      child: Container(
                        height: 160,
                        margin: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(16),
                        ),
                      ),
                    ),
                  ),
                  error: (error, stack) => SliverToBoxAdapter(
                    child: _buildRankProgressFallback(context),
                  ),
                ),

                // Recent Commissions Header
                SliverToBoxAdapter(
                  child: AppWidgets.sectionHeader(
                    title: 'Recent Commissions',
                    onSeeAll: () => context.push('/associate/commission'),
                  ),
                ),

                // Recent Commissions List
                recentCommissionsAsync.when(
                  data: (commissions) {
                    if (commissions.isEmpty) {
                      return SliverToBoxAdapter(
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: AppWidgets.emptyState(
                            title: 'No Commissions Yet',
                            subtitle: 'Start making sales to earn commissions',
                            icon: Icons.account_balance_wallet_outlined,
                          ),
                        ),
                      );
                    }
                    return SliverToBoxAdapter(
                      child: _buildRecentCommissionsFromAPI(
                        context,
                        commissions,
                      ),
                    );
                  },
                  loading: () => SliverToBoxAdapter(
                    child: ListView.builder(
                      shrinkWrap: true,
                      physics: const NeverScrollableScrollPhysics(),
                      itemCount: 3,
                      itemBuilder: (context, index) {
                        return AppWidgets.shimmerLoading(
                          child: Container(
                            height: 80,
                            margin: const EdgeInsets.symmetric(
                              horizontal: 16,
                              vertical: 8,
                            ),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                        );
                      },
                    ),
                  ),
                  error: (error, stack) => SliverToBoxAdapter(
                    child: AppWidgets.errorWidget(
                      message: 'Failed to load commissions',
                      onRetry: () => ref.refresh(commissionsProvider(null)),
                    ),
                  ),
                ),

                // Bottom Padding
                const SliverToBoxAdapter(child: SizedBox(height: 32)),
              ],
            ),
          );
        },
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, stack) => AppWidgets.errorWidget(
          message: error.toString(),
          onRetry: () => ref.refresh(currentUserDataProvider),
        ),
      ),
    );
  }

  Widget _buildAppBar(BuildContext context, User user) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
        ),
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(24)),
      ),
      child: SafeArea(
        child: Column(
          children: [
            // Top Row
            Row(
              children: [
                // Profile Image
                Container(
                  width: 60,
                  height: 60,
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(30),
                    border: Border.all(color: Colors.white, width: 3),
                  ),
                  child: user.profileImage != null
                      ? ClipRRect(
                          borderRadius: BorderRadius.circular(30),
                          child: Image.network(
                            user.profileImage!,
                            fit: BoxFit.cover,
                          ),
                        )
                      : const Icon(
                          Icons.person,
                          color: AppTheme.primaryColor,
                          size: 32,
                        ),
                ),

                const SizedBox(width: 16),

                // Name & Rank
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        user.name,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 20,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 4,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: Text(
                          user.rank,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 12,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),

                // Notification
                IconButton(
                  onPressed: () => context.push('/notifications'),
                  icon: const Icon(
                    Icons.notifications_outlined,
                    color: Colors.white,
                  ),
                ),

                // Menu
                IconButton(
                  onPressed: () => context.push('/profile'),
                  icon: const Icon(
                    Icons.settings_outlined,
                    color: Colors.white,
                  ),
                ),
              ],
            ),

            const SizedBox(height: 24),

            // Referral Code
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.15),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: Colors.white.withValues(alpha: 0.3)),
              ),
              child: Row(
                children: [
                  const Icon(Icons.card_giftcard, color: Colors.white),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'Your Referral Code',
                          style: TextStyle(color: Colors.white70, fontSize: 12),
                        ),
                        Text(
                          // Honest empty state (was a fake APSXXXXXX
                          // placeholder that even "copied" successfully).
                          (user.referralCode != null &&
                                  user.referralCode!.isNotEmpty)
                              ? user.referralCode!
                              : 'Not issued yet',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 18,
                            fontWeight: FontWeight.bold,
                            letterSpacing: 1,
                          ),
                        ),
                      ],
                    ),
                  ),
                  ElevatedButton.icon(
                    onPressed: () async {
                      final code = user.referralCode;
                      if (code == null || code.isEmpty) {
                        AppWidgets.showSuccessSnackBar(
                          context,
                          'Your referral code has not been issued yet. Please ask your admin to enable referrals for your account.',
                        );
                        return;
                      }
                      await Clipboard.setData(ClipboardData(text: code));
                      if (context.mounted) {
                        AppWidgets.showSuccessSnackBar(
                          context,
                          'Referral code copied!',
                        );
                      }
                    },
                    icon: const Icon(Icons.copy, size: 16),
                    label: const Text('Copy'),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: Colors.white,
                      foregroundColor: AppTheme.primaryColor,
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 8,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildStatsCards(BuildContext context, MlmSummary summary) {
    final stats = [
      {
        'title': 'Total Earnings',
        'amount': summary.totalEarnings,
        'icon': Icons.account_balance_wallet_outlined,
        'color': AppTheme.primaryColor,
      },
      {
        'title': 'Pending (Balance)',
        'amount': summary.currentBalance,
        'icon': Icons.pending_actions_outlined,
        'color': AppTheme.warningColor,
      },
      {
        'title': 'Paid Out',
        'amount': summary.paidOut,
        'icon': Icons.check_circle_outline,
        'color': AppTheme.successColor,
      },
      {
        'title': 'Total Referrals',
        'count': summary.totalReferrals,
        'icon': Icons.trending_up,
        'color': AppTheme.accentColor,
      },
    ];

    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      padding: const EdgeInsets.all(16),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        childAspectRatio: 1.3,
        crossAxisSpacing: 12,
        mainAxisSpacing: 12,
      ),
      itemCount: stats.length,
      itemBuilder: (context, index) {
        final stat = stats[index];
        final isAmount = stat.containsKey('amount');

        return Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(16),
            boxShadow: [
              BoxShadow(
                color: (stat['color'] as Color).withValues(alpha: 0.1),
                blurRadius: 10,
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: (stat['color'] as Color).withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(
                  stat['icon'] as IconData,
                  color: stat['color'] as Color,
                  size: 24,
                ),
              ),
              const Spacer(),
              if (isAmount)
                AppWidgets.priceTag(
                  amount: parseDouble(stat['amount']),
                  prefix: '₹',
                  style: TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.bold,
                    color: stat['color'] as Color,
                  ),
                )
              else
                Text(
                  stat['count'].toString(),
                  style: TextStyle(
                    fontSize: ResponsiveHelper.fontSize(context, 24),
                    fontWeight: FontWeight.bold,
                    color: stat['color'] as Color,
                  ),
                ),
              const SizedBox(height: 4),
              Text(
                stat['title'] as String,
                style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
              ),
            ],
          ),
        );
      },
    );
  }

  void _showLegalConsentDialog(BuildContext context, WidgetRef ref) {
    var checked = false;
    String? errorText;
    showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (dialogCtx) => StatefulBuilder(
        builder: (dialogCtx, setDialogState) => AlertDialog(
          title: const Text('Associate Code of Conduct',
              style: TextStyle(fontWeight: FontWeight.w700, fontSize: 17)),
          content: SizedBox(
            width: double.maxFinite,
            child: SingleChildScrollView(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: Colors.amber.shade50,
                      borderRadius: BorderRadius.circular(8),
                      border: Border(
                          left: BorderSide(
                              color: Colors.amber.shade700, width: 4)),
                    ),
                    child: const Text(
                      'First-Time Login Required: You must read and accept this Code of Conduct before accessing the Associate Portal. This constitutes a legally binding digital agreement under the Indian Information Technology Act, 2000.',
                      style: TextStyle(fontSize: 13, height: 1.5),
                    ),
                  ),
                  const SizedBox(height: 14),
                  const Text(
                      'Parties: APS Dream Home (Company) aur aap (Associate).',
                      style: TextStyle(fontSize: 13, height: 1.5)),
                  const SizedBox(height: 12),
                  const Text('Associate Obligations',
                      style:
                          TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                  const SizedBox(height: 6),
                  ...[
                    'Professional Conduct: saare dealings professional, ethical aur lawful tareeke se karein.',
                    'Fiduciary Duty: company aur client dono ke best interest me kaam karein; har material fact disclose karein.',
                    'Anti-Bribery: koi bribe, kickback ya improper inducement na dein, na lein.',
                    'Confidentiality: company ki proprietary information, client data aur pricing strategies confidential rakhein.',
                    'Data Protection: client personal data DPDP Act, 2023 ke hisaab se handle karein; bina permission kisi third party ko share na karein.',
                    'Marketing Compliance: saara marketing RERA ke hisaab se karein; koi misleading ya false claim nahi.',
                    'Commission Structure: Tripartite Master Deed ke hisaab se; deviation sirf company ki written approval se.',
                    'Compliance with Laws: RERA, Indian Contract Act 1872, Transfer of Property Act 1882 aur Stamp Act 1899 follow karein.',
                    'No Unauthorized Representations: company ki taraf se bina prior written approval koi commitment na karein.',
                    'Termination: dono taraf se 30 din written notice; outstanding commissions settlement policy ke hisaab se settle honge.',
                  ]
                      .map((s) => Padding(
                            padding: const EdgeInsets.only(bottom: 6),
                            child: Text('• $s',
                                style: const TextStyle(
                                    fontSize: 13, height: 1.45)),
                          )),
                  const SizedBox(height: 10),
                  const Text('Breach Consequences',
                      style:
                          TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                  const SizedBox(height: 6),
                  ...[
                    'Account turant suspend ho sakta hai',
                    'Pending commissions forfeit ho sakte hain',
                    'Association terminate ho sakti hai',
                    'Losses ki recovery ke liye legal action ho sakta hai',
                  ]
                      .map((s) => Padding(
                            padding: const EdgeInsets.only(bottom: 6),
                            child: Text('• $s',
                                style: const TextStyle(
                                    fontSize: 13, height: 1.45)),
                          )),
                  const SizedBox(height: 12),
                  CheckboxListTile(
                    value: checked,
                    onChanged: (v) => setDialogState(() {
                      checked = v ?? false;
                      errorText = null;
                    }),
                    title: const Text(
                      'I, the Associate, have carefully read, understood, and agree to be legally bound by all terms and conditions of this Associate Code of Conduct, the Tripartite Master Deed, and all Company policies referenced herein.',
                      style: TextStyle(fontSize: 13, height: 1.5),
                    ),
                    controlAffinity: ListTileControlAffinity.leading,
                    contentPadding: EdgeInsets.zero,
                  ),
                  if (errorText != null)
                    Padding(
                      padding: const EdgeInsets.only(top: 8),
                      child: Text(errorText!,
                          style: const TextStyle(
                              color: Colors.red, fontSize: 12)),
                    ),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () async {
                await AuthService().logout();
                if (context.mounted) context.go('/login');
              },
              style: TextButton.styleFrom(foregroundColor: Colors.red),
              child: const Text('I Decline'),
            ),
            ElevatedButton(
              onPressed: () async {
                if (!checked) {
                  setDialogState(() => errorText =
                      'You must check this box to confirm acceptance of the Code of Conduct.');
                  return;
                }
                try {
                  final api = ApiService();
                  AppConstants.initBaseUrl();
                  final res = await api.post(
                    '/api/v2/mobile/associate/legal-consent/accept',
                    data: {'consent_confirmed': '1'},
                  );
                  if (!dialogCtx.mounted) return;
                  if ((res as Map<String, dynamic>?)?['success'] == true) {
                    ref.invalidate(legalConsentStatusProvider);
                    Navigator.pop(dialogCtx);
                  } else {
                    setDialogState(() => errorText =
                        (res['error'] ?? res['message'] ?? 'Failed to record acceptance. Please try again.')
                            .toString());
                  }
                } catch (e) {
                  if (dialogCtx.mounted) {
                    setDialogState(() => errorText =
                        'Failed to record acceptance. Please try again.');
                  }
                }
              },
              child: const Text('I Accept the Code of Conduct'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildQuickActions(BuildContext context) {
    final actions = [
      {
        'icon': Icons.people_outline,
        'label': 'My Team',
        'route': '/associate/team',
        'color': AppTheme.primaryColor,
      },
      {
        'icon': Icons.account_tree_outlined,
        'label': 'Genealogy',
        'route': '/associate/genealogy',
        'color': AppTheme.secondaryColor,
      },
      {
        'icon': Icons.monetization_on_outlined,
        'label': 'Commissions',
        'route': '/associate/commission',
        'color': AppTheme.successColor,
      },
      {
        'icon': Icons.account_balance_outlined,
        'label': 'Payouts',
        'route': '/associate/payout',
        'color': AppTheme.warningColor,
      },
      {
        'icon': Icons.account_balance_wallet_outlined,
        'label': 'My Wallet',
        'route': '/associate/wallet',
        'color': AppTheme.successColor,
      },
      {
        'icon': Icons.event_note_outlined,
        'label': 'Follow-ups',
        'route': '/associate/follow-ups',
        'color': AppTheme.infoColor,
      },
      {
        'icon': Icons.emoji_events_outlined,
        'label': 'Leaderboard',
        'route': '/associate/leaderboard',
        'color': AppTheme.warningColor,
      },
      {
        'icon': Icons.military_tech_outlined,
        'label': 'Rank Progress',
        'route': '/associate/rank-progress',
        'color': AppTheme.secondaryColor,
      },
      {
        'icon': Icons.request_page_outlined,
        'label': 'Salary',
        'route': '/associate/salary',
        'color': AppTheme.successColor,
      },
      {
        'icon': Icons.payments_outlined,
        'label': 'Collections',
        'route': '/associate/collections',
        'color': AppTheme.warningColor,
      },
      {
        'icon': Icons.home_work_outlined,
        'label': 'Properties',
        'route': '/associate/properties',
        'color': AppTheme.primaryColor,
      },
      {
        'icon': Icons.people_outline,
        'label': 'My Customers',
        'route': '/associate/my-customers',
        'color': AppTheme.infoColor,
      },
      {
        'icon': Icons.emoji_events_outlined,
        'label': 'Rewards',
        'route': '/associate/rewards',
        'color': AppTheme.warningColor,
      },
      {
        'icon': Icons.handshake_outlined,
        'label': 'Disputes',
        'route': '/associate/commission-disputes',
        'color': AppTheme.errorColor,
      },
      {
        'icon': Icons.currency_rupee,
        'label': 'Allowances',
        'route': '/associate/allowances',
        'color': AppTheme.successColor,
      },
      {
        'icon': Icons.call_outlined,
        'label': 'Recordings',
        'route': '/associate/call-recordings',
        'color': AppTheme.secondaryColor,
      },
      {
        'icon': Icons.bolt_outlined,
        'label': 'Workflows',
        'route': '/associate/workflows',
        'color': AppTheme.primaryColor,
      },
      {
        'icon': Icons.calendar_month_outlined,
        'label': 'My Bookings',
        'route': '/associate/bookings',
        'color': AppTheme.infoColor,
      },
      {
        'icon': Icons.schedule_outlined,
        'label': 'EMI Tracker',
        'route': '/associate/emi-tracker',
        'color': AppTheme.errorColor,
      },
      {
        'icon': Icons.campaign_rounded,
        'label': 'Marketing Flyers',
        'route': '/associate/marketing-hub',
        'color': const Color(0xFF25D366),
      },
      {
        'icon': Icons.local_offer_outlined,
        'label': 'Offers',
        'route': '/associate/offers',
        'color': AppTheme.warningColor,
      },
      {
        'icon': Icons.psychology_outlined,
        'label': 'AI Dashboard',
        'route': '/ai-agent',
        'color': const Color(0xFF9C27B0),
      },
      {
        'icon': Icons.sms_outlined,
        'label': 'Quick Send',
        'route': '/quick-send',
        'color': const Color(0xFF0D9488),
      },
      {
        'icon': Icons.directions_car_outlined,
        'label': 'Site Visits',
        'route': '/associate/site-visits',
        'color': const Color(0xFF1565C0),
      },
      {
        'icon': Icons.folder_shared_outlined,
        'label': 'Customer Docs',
        'route': '/associate/customer-documents',
        'color': const Color(0xFF0D9488),
      },
      {
        'icon': Icons.flag_outlined,
        'label': 'Complaints',
        'route': '/associate/complaints',
        'color': const Color(0xFFB45309),
      },
      {
        'icon': Icons.badge_outlined,
        'label': 'ID Card',
        'route': '/associate/id-card',
        'color': const Color(0xFF0B194C),
      },
      {
        'icon': Icons.image_outlined,
        'label': 'Posters',
        'route': '/associate/marketing-posters',
        'color': const Color(0xFF9333EA),
      },
      {
        'icon': Icons.emoji_events_outlined,
        'label': 'Bonanza',
        'route': '/associate/bonanza-races',
        'color': const Color(0xFFD97706),
      },
      {
        'icon': Icons.receipt_long_outlined,
        'label': 'TDS Desk',
        'route': '/associate/tds',
        'color': const Color(0xFF475569),
      },
      {
        'icon': Icons.handshake_outlined,
        'label': 'Advances',
        'route': '/associate-advances',
        'color': const Color(0xFF15803D),
      },
      {
        'icon': Icons.folder_outlined,
        'label': 'Documents',
        'route': '/associate-documents',
        'color': const Color(0xFF0369A1),
      },
      {
        'icon': Icons.swap_horiz,
        'label': 'Change Sponsor',
        'route': '/change-sponsor',
        'color': const Color(0xFFB45309),
      },
    ];

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Quick Actions',
            style: Theme.of(
              context,
            ).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 12),
          Wrap(
            alignment: WrapAlignment.spaceAround,
            spacing: 8,
            runSpacing: 16,
            children: actions.map((action) {
              return GestureDetector(
                onTap: () => context.push(action['route'] as String),
                child: Column(
                  children: [
                    Container(
                      width: 70,
                      height: 70,
                      decoration: BoxDecoration(
                        color: (action['color'] as Color).withValues(
                          alpha: 0.1,
                        ),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Icon(
                        action['icon'] as IconData,
                        color: action['color'] as Color,
                        size: 32,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      action['label'] as String,
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                  ],
                ),
              );
            }).toList(),
          ),
        ],
      ),
    );
  }

  Widget _buildRecentCommissionsFromAPI(
    BuildContext context,
    List<Commission> commissions,
  ) {
    return ListView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      padding: const EdgeInsets.symmetric(horizontal: 16),
      itemCount: commissions.length > 5 ? 5 : commissions.length,
      itemBuilder: (context, index) {
        final commission = commissions[index];
        final typeLabel = commission.type.isNotEmpty
            ? commission.type
            : 'Commission';
        final dateLabel = _formatDate(commission.date);

        return AppWidgets.customCard(
          child: Row(
            children: [
              Container(
                width: 50,
                height: 50,
                decoration: BoxDecoration(
                  color: AppTheme.successColor.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(
                  Icons.add_chart,
                  color: AppTheme.successColor,
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      commission.description.isNotEmpty
                          ? commission.description
                          : typeLabel,
                      style: const TextStyle(fontWeight: FontWeight.bold),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      typeLabel,
                      style: TextStyle(
                        fontSize: 12,
                        color: Colors.grey.shade600,
                      ),
                    ),
                  ],
                ),
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  AppWidgets.priceTag(
                    amount: commission.amount,
                    prefix: '+₹',
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                      color: AppTheme.successColor,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    dateLabel,
                    style: TextStyle(fontSize: 11, color: Colors.grey.shade500),
                  ),
                ],
              ),
            ],
          ),
        );
      },
    );
  }

  String _formatDate(DateTime date) {
    final now = DateTime.now();
    final diff = now.difference(date);
    if (diff.inDays == 0) return 'Today';
    if (diff.inDays == 1) return 'Yesterday';
    if (diff.inDays < 7) return '${diff.inDays} days ago';
    return '${date.day}/${date.month}/${date.year}';
  }

  String _formatCurrency(double amount) {
    if (amount >= 10000000) {
      return '${(amount / 10000000).toStringAsFixed(1)} Cr';
    } else if (amount >= 100000) {
      return '${(amount / 100000).toStringAsFixed(1)} L';
    } else if (amount >= 1000) {
      return '${(amount / 1000).toStringAsFixed(1)} K';
    }
    return amount.toStringAsFixed(0);
  }

  Widget _buildRankProgressFromAPI(
    BuildContext context,
    Map<String, dynamic> rankData,
  ) {
    final currentRank = rankData['current_rank'] as String? ?? 'Associate';
    final nextRank = rankData['next_rank'] as String?;
    final overallProgress =
        double.tryParse('${rankData['overall_progress_pct'] ?? ''}') ?? 0.0;
    final salesRemaining =
        double.tryParse('${rankData['sales_remaining'] ?? ''}') ?? 0.0;
    // Backend sends earned-so-far figures, not "remaining" ones.
    final totalCommission =
        double.tryParse('${rankData['total_commission'] ?? ''}') ?? 0.0;
    final directCount = parseInt(rankData['direct_count']);
    final hasProfile = rankData['has_profile'] != false;

    if (!hasProfile) {
      return AppWidgets.customCard(
        child: Column(
          children: [
            const Icon(
              Icons.emoji_events_outlined,
              color: AppTheme.primaryColor,
              size: 44,
            ),
            const SizedBox(height: 10),
            Text(
              'Rank: $currentRank',
              style: Theme.of(context)
                  .textTheme
                  .titleMedium
                  ?.copyWith(fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 4),
            Text(
              'MLM program profile is not activated yet — referrals and commissions start once your profile is created by the team.',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 12.5, color: Colors.grey.shade700),
            ),
          ],
        ),
      );
    }

    if (nextRank == null || overallProgress >= 100) {
      return AppWidgets.customCard(
        child: Column(
          children: [
            const Icon(
              Icons.emoji_events,
              color: AppTheme.successColor,
              size: 48,
            ),
            const SizedBox(height: 12),
            Text(
              'Congratulations!',
              style: Theme.of(
                context,
              ).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 4),
            Text(
              'You have reached the highest rank - $currentRank!',
              textAlign: TextAlign.center,
            ),
          ],
        ),
      );
    }

    return AppWidgets.customCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Rank Progress',
                style: Theme.of(
                  context,
                ).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.bold),
              ),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 6,
                ),
                decoration: BoxDecoration(
                  color: AppTheme.accentColor.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text(
                  '${overallProgress.toStringAsFixed(0)}%',
                  style: const TextStyle(
                    color: AppTheme.accentColor,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                currentRank,
                style: const TextStyle(
                  fontWeight: FontWeight.bold,
                  color: AppTheme.primaryColor,
                ),
              ),
              Text(
                nextRank,
                style: TextStyle(
                  fontWeight: FontWeight.bold,
                  color: Colors.grey.shade600,
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          ClipRRect(
            borderRadius: BorderRadius.circular(8),
            child: LinearProgressIndicator(
              value: (overallProgress / 100).clamp(0.0, 1.0),
              backgroundColor: Colors.grey.shade200,
              valueColor: const AlwaysStoppedAnimation<Color>(
                AppTheme.primaryColor,
              ),
              minHeight: 10,
            ),
          ),
          const SizedBox(height: 12),
          Text(
            '₹${_formatCurrency(totalCommission)} commission earned • $directCount directs • ₹${_formatCurrency(salesRemaining)} sales to reach $nextRank',
            style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
          ),
        ],
      ),
    );
  }

  Widget _buildRankProgressFallback(BuildContext context) {
    return AppWidgets.customCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Rank Progress',
                style: Theme.of(
                  context,
                ).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.bold),
              ),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 6,
                ),
                decoration: BoxDecoration(
                  color: AppTheme.accentColor.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: const Text(
                  '--',
                  style: TextStyle(
                    color: AppTheme.accentColor,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          ClipRRect(
            borderRadius: BorderRadius.circular(8),
            child: LinearProgressIndicator(
              value: 0,
              backgroundColor: Colors.grey.shade200,
              valueColor: const AlwaysStoppedAnimation<Color>(
                AppTheme.primaryColor,
              ),
              minHeight: 10,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            'Load your rank data to see progress',
            style: TextStyle(fontSize: 12, color: Colors.grey.shade500),
          ),
        ],
      ),
    );
  }
}
