import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/providers/auth_provider.dart';
import '../../widgets/glass_card.dart';
import '../../widgets/app_widgets.dart';
import '../../../data/repositories/kyc_repository_provider.dart';
import '../../../core/utils/parse_helpers.dart';

class CustomerDashboardPage extends ConsumerStatefulWidget {
  const CustomerDashboardPage({super.key});

  @override
  ConsumerState<CustomerDashboardPage> createState() =>
      _CustomerDashboardPageState();
}

class _CustomerDashboardPageState extends ConsumerState<CustomerDashboardPage> {
  Map<String, dynamic>? _dashboardData;
  List<Map<String, dynamic>> _pendingAgreements = [];
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadDashboard();
  }

  Future<void> _loadDashboard() async {
    try {
      setState(() {
        _loading = true;
        _error = null;
      });
      final api = ref.read(apiServiceProvider);
      final res = await api.get('/dashboard');
      if (mounted) {
        setState(() {
          _dashboardData = (res['data'] as Map<String, dynamic>?) ?? res;
          _loading = false;
        });
      }
      // Best-effort: agreements needing signature (drives the
      // next-action card). Failure just hides that card section.
      try {
        final agRes = await api.get('/user/agreements');
        final data = agRes['data'];
        final list = data is List ? data : (data is Map ? (data['agreements'] as List? ?? const []) : const []);
        final pending = list
            .whereType<Map<dynamic, dynamic>>()
            .map((e) => Map<String, dynamic>.from(e))
            .where((a) {
              final s = (a['status'] ?? '').toString().toLowerCase();
              return s != 'signed' &&
                  s != 'active' &&
                  s != 'published' &&
                  s != 'registered' &&
                  s != 'cancelled' &&
                  s != 'expired' &&
                  s != 'rejected';
            })
            .toList();
        if (mounted) setState(() => _pendingAgreements = pending);
      } catch (_) {
        _pendingAgreements = [];
      }
    } catch (e) {
      // Surface the failure (retry state) instead of silently showing
      // fabricated zeros as if they were the customer's real numbers.
      if (mounted) {
        setState(() {
          _error = e.toString();
          _loading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final user = ref.watch(authProvider);
    final name = user?.name ?? l10n.customerFallback;

    return Scaffold(
      body: _loading
          ? Center(
              child: AppWidgets.shimmerLoading(
                child: Container(
                  height: 400,
                  margin: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                  ),
                ),
              ),
            )
          : _error != null
          ? _buildError()
          : RefreshIndicator(
              onRefresh: _loadDashboard,
              child: SingleChildScrollView(
                physics: const AlwaysScrollableScrollPhysics(),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    _buildWelcomeBanner(name),
                    _buildQuickStats(),
                    _buildNextActionCard(),
                    _buildQuickActions(),
                    _buildRecentBookings(),
                    _buildContactSupport(),
                    const SizedBox(height: 24),
                  ],
                ),
              ),
            ),
    );
  }

  Widget _buildError() {
    final l10n = AppLocalizations.of(context);
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Icon(
              Icons.error_outline,
              size: 48,
              color: AppTheme.errorColor,
            ),
            const SizedBox(height: 16),
            Text(
              l10n.somethingWentWrong,
              style: Theme.of(
                context,
              ).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 8),
            Text(
              _error ?? l10n.unknownErrorLabel,
              textAlign: TextAlign.center,
              style: AppTheme.bodyMedium.copyWith(
                color: AppTheme.textSecondaryLight,
              ),
            ),
            const SizedBox(height: 16),
            if ((_error ?? '').toLowerCase().contains('token') ||
                (_error ?? '').toLowerCase().contains('unauthorized'))
              Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: ElevatedButton(
                  onPressed: () async {
                    // Stale/invalid saved token: clear the session and
                    // send the user to a fresh login instead of leaving
                    // them stuck on this screen.
                    await ref.read(apiServiceProvider).logout();
                    if (mounted) context.go('/login');
                  },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.errorColor,
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(
                      horizontal: 24,
                      vertical: 14,
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  child: Text(
                    l10n.sessionExpiredRelogin,
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                ),
              ),
            ElevatedButton(
              onPressed: _loadDashboard,
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(
                  horizontal: 24,
                  vertical: 14,
                ),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child: Text(
                l10n.retry,
                style: const TextStyle(fontWeight: FontWeight.w600),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildWelcomeBanner(String name) {
    return Container(
      width: double.infinity,
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.fromLTRB(20, 40, 20, 28),
      decoration: BoxDecoration(
        gradient: AppTheme.primaryGradient,
        borderRadius: const BorderRadius.vertical(bottom: Radius.circular(32)),
        boxShadow: [
          BoxShadow(
            color: AppTheme.primaryColor.withValues(alpha: 0.25),
            blurRadius: 24,
            spreadRadius: 0,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 56,
                height: 56,
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: Colors.white.withValues(alpha: 0.3),
                    width: 1,
                  ),
                ),
                child: const Icon(
                  Icons.person_outline,
                  size: 30,
                  color: Colors.white,
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      AppLocalizations.of(context).welcomeBack,
                      style: TextStyle(
                        color: Colors.white.withValues(alpha: 0.75),
                        fontSize: 13,
                        fontWeight: FontWeight.w500,
                        letterSpacing: 0.4,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      name,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 28,
                        fontWeight: FontWeight.w800,
                        letterSpacing: -0.5,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color: AppTheme.accentColor.withValues(alpha: 0.15),
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(
                          color: AppTheme.accentColor.withValues(alpha: 0.3),
                          width: 1,
                        ),
                      ),
                      child: const Text(
                        'APS Dream Home',
                        style: TextStyle(
                          color: AppTheme.accentColor,
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          letterSpacing: 0.5,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  /// Single most-urgent pending action for this customer, computed from
  /// live dashboard + agreement data (never fabricated):
  /// 1) agreement awaiting signature, 2) EMI overdue/due soon,
  /// 3) any pending EMI balance. Hidden when nothing is pending.
  Widget _buildNextActionCard() {
    final l10n = AppLocalizations.of(context);
    final bookings =
        ((_dashboardData ?? {})['bookings'] as Map<String, dynamic>?) ?? {};
    final pendingAmount = parseDouble(bookings['pending_emi_amount']);
    final nextDue = (bookings['next_emi_date'] ?? '').toString();
    final nextDueAmount = parseDouble(bookings['next_emi_amount']);
    final nextDueDt =
        nextDue.isNotEmpty ? DateTime.tryParse(nextDue.replaceFirst(' ', 'T')) : null;

    String? title;
    String? subtitle;
    String? ctaLabel;
    VoidCallback? onCta;
    Color accent = AppTheme.warningColor;

    if (_pendingAgreements.isNotEmpty) {
      final a = _pendingAgreements.first;
      title = l10n.agreementSignPending;
      subtitle = l10n.agreementSignBody(
        '${a['plot_number'] ?? ''}',
        '${a['colony_name'] ?? ''}',
      );
      ctaLabel = l10n.signNow;
      onCta = () => context.push('/user/agreements/${a['id']}');
    } else if (nextDueDt != null) {
      final now = DateTime.now();
      final today = DateTime(now.year, now.month, now.day);
      final dueDay = DateTime(nextDueDt.year, nextDueDt.month, nextDueDt.day);
      if (dueDay.isBefore(today)) {
        accent = Colors.red;
        title = l10n.emiOverdue;
        subtitle = l10n.emiOverdueBody(
          AppWidgets.formatCurrency(nextDueAmount),
          nextDue,
        );
        ctaLabel = l10n.payNowCta;
        onCta = () => context.push('/emi-schedule');
      } else if (dueDay.difference(today).inDays <= 7) {
        title = l10n.emiDueSoon;
        subtitle = l10n.emiDueSoonBody(
          AppWidgets.formatCurrency(nextDueAmount),
          nextDue,
        );
        ctaLabel = l10n.viewSchedule;
        onCta = () => context.push('/emi-schedule');
      }
    }
    if (title == null && pendingAmount > 0) {
      title = l10n.emiBalanceDue;
      subtitle = l10n.emiBalanceBody(AppWidgets.formatCurrency(pendingAmount));
      ctaLabel = l10n.viewSchedule;
      onCta = () => context.push('/emi-schedule');
    }
    if (title == null) return const SizedBox.shrink();

    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 0),
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: accent.withValues(alpha: 0.1),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: accent.withValues(alpha: 0.45)),
        ),
        child: Row(
          children: [
            Icon(Icons.priority_high_rounded, color: accent, size: 26),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title,
                      style: const TextStyle(
                          fontWeight: FontWeight.w800, fontSize: 15)),
                  const SizedBox(height: 3),
                  if (subtitle != null)
                    Text(subtitle,
                        style: TextStyle(
                            fontSize: 12.5, color: Colors.grey.shade700)),
                ],
              ),
            ),
            if (ctaLabel != null && onCta != null)
              ElevatedButton(
                onPressed: onCta,
                style: ElevatedButton.styleFrom(
                  backgroundColor: accent,
                  foregroundColor: Colors.white,
                  padding:
                      const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                ),
                child: Text(ctaLabel),
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildQuickStats() {
    final l10n = AppLocalizations.of(context);
    final data = _dashboardData ?? {};
    final bookings = (data['bookings'] as Map<String, dynamic>?) ?? {};
    final activeBookings = parseInt(bookings['active']);
    final totalValue = parseDouble(bookings['total_value']);
    final totalPaid = parseDouble(bookings['total_paid']);
    final pendingEmis = parseInt(bookings['pending_emis']);
    final pendingAmount = parseDouble(bookings['pending_emi_amount']);
    final nextDueDate = (bookings['next_emi_date'] ?? '').toString();

    final pendingSub = pendingAmount > 0
        ? (pendingEmis > 0
            ? (nextDueDate.isNotEmpty
                ? l10n.emisDueNext(pendingEmis, nextDueDate)
                : l10n.installmentsDue(pendingEmis))
            : l10n.balanceDueShort)
        : l10n.nothingDue;
    final paidSub = totalValue > totalPaid && totalValue > 0
        ? l10n.ofAmountBooked(AppWidgets.formatCurrency(totalValue))
        : (totalPaid > 0 ? l10n.allBookedAmountPaid : l10n.noPaymentsYet);

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Row(
        children: [
          _buildStatCard(
            l10n.activeBookingsStat,
            '$activeBookings',
            Icons.calendar_today,
            AppTheme.primaryColor,
          ),
          const SizedBox(width: 12),
          _buildStatCard(
            l10n.pendingEmisStat,
            pendingAmount > 0
                ? '₹${AppWidgets.formatCurrency(pendingAmount)}'
                : '$pendingEmis',
            Icons.schedule,
            AppTheme.warningColor,
            sublabel: pendingSub,
          ),
          const SizedBox(width: 12),
          _buildStatCard(
            l10n.totalPaidStat,
            '₹${AppWidgets.formatCurrency(totalPaid)}',
            Icons.payment,
            AppTheme.successColor,
            sublabel: paidSub,
          ),
        ],
      ),
    );
  }

  Widget _buildStatCard(
    String label,
    String value,
    IconData icon,
    Color color, {
    String? sublabel,
  }) {
    return Expanded(
      child: GlassCard(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(
                    color: color.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: color.withValues(alpha: 0.3),
                      width: 1,
                    ),
                  ),
                  child: Icon(icon, color: color, size: 20),
                ),
                const Spacer(),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 6,
                    vertical: 2,
                  ),
                  decoration: BoxDecoration(
                    color: color.withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Icon(
                    Icons.trending_up_rounded,
                    color: color.withValues(alpha: 0.6),
                    size: 14,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Text(
              value,
              style: TextStyle(
                fontSize: 20,
                fontWeight: FontWeight.w800,
                color: color,
                letterSpacing: -0.3,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              label,
              style: const TextStyle(
                fontSize: 10,
                fontWeight: FontWeight.w600,
                color: AppTheme.textSecondaryLight,
                height: 1.2,
              ),
            ),
            if (sublabel != null) ...[
              const SizedBox(height: 3),
              Text(
                sublabel,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 9.5,
                  fontWeight: FontWeight.w600,
                  color: color,
                  height: 1.25,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildQuickActions() {
    final data = _dashboardData ?? {};
    final bookings = (data['bookings'] as Map<String, dynamic>?) ?? {};
    final hasBookings = parseInt(bookings['active']) > 0;

    // Discovery tier — always visible, useful when the customer has no booking yet.
    final tiles = <Widget>[
      _buildActionTile(
        Icons.style_rounded,
        'Discover\nHomes',
        AppTheme.pink,
        () => context.push('/swipe'),
      ),
      _buildActionTile(
        Icons.grid_view_rounded,
        'Verified\nPlots',
        AppTheme.successColor,
        () => context.push('/plots'),
      ),
      _buildActionTile(
        Icons.apartment,
        'Browse\nTownships',
        AppTheme.infoColor,
        () => context.push('/colonies'),
      ),
      _buildActionTile(
        Icons.event_available_outlined,
        'Book\nSite Visit',
        AppTheme.accentColor,
        () => context.push('/book-site-visit'),
      ),
      _buildActionTile(
        Icons.local_offer_rounded,
        'Festive\nOffers',
        AppTheme.warningColor,
        () => context.push('/offers'),
      ),
      _buildActionTile(
        Icons.gavel_rounded,
        'Live Plot\nAuctions',
        Colors.orange,
        () => context.push('/property-auctions'),
      ),
      _buildActionTile(
        Icons.psychology_outlined,
        'AI\nAssistant',
        AppTheme.accentColor,
        () => context.push('/ai-chatbot'),
      ),
      _buildActionTile(
        Icons.recommend_outlined,
        'For You',
        AppTheme.goldColor,
        () => context.push('/user/ai-suggestions'),
      ),
      _buildActionTile(
        Icons.contacts_outlined,
        'My\nContacts',
        Colors.brown,
        () => context.push('/user/contacts'),
      ),
      _buildActionTile(
        Icons.chat_bubble_outline_rounded,
        'Buyer\nMessages',
        Colors.deepOrange,
        () => context.push('/inquiry-threads'),
      ),
      _buildActionTile(
        Icons.account_balance_rounded,
        'Home\nLoan',
        Colors.indigo,
        () => context.push('/home-loan-apply'),
      ),
      _buildActionTile(
        Icons.list_alt_rounded,
        'My\nListings',
        Colors.teal,
        () => context.push('/my-listings'),
      ),
      _buildActionTile(
        Icons.savings_outlined,
        'My\nInvestments',
        const Color(0xFF2E7D32),
        () => context.push('/user/investments'),
      ),
    ];

    // Owning tier — only meaningful once the customer has an active booking.
    if (hasBookings) {
      tiles.addAll([
        _buildActionTile(
          Icons.book_outlined,
          'My\nBookings',
          AppTheme.primaryColor,
          () => context.push('/customer-bookings'),
        ),
        _buildActionTile(
          Icons.payment,
          'Pay\nEMI',
          AppTheme.warningColor,
          () => context.push('/emi-schedule'),
        ),
        _buildActionTile(
          Icons.account_balance_wallet_rounded,
          'My\nWallet',
          AppTheme.primaryColor,
          () => context.push('/wallet'),
        ),
        _buildActionTile(
          Icons.receipt_long_rounded,
          'My\nDues',
          AppTheme.goldColor,
          () => context.push('/my-dues'),
        ),
        _buildActionTile(
          Icons.event_note_rounded,
          'Follow-\nups',
          AppTheme.accentColor,
          () => context.push('/customer-followups'),
        ),
        _buildActionTile(
          Icons.menu_book_rounded,
          'Digital\nPassbook',
          AppTheme.goldColor,
          () => context.push('/customer-passbook'),
        ),
        _buildActionTile(
          Icons.timeline_rounded,
          'Milestone\nJourney',
          AppTheme.accentColor,
          () => context.push('/customer-bookings'),
        ),
        _buildActionTile(
          Icons.event_available_rounded,
          'Registry\nAppointment',
          AppTheme.secondaryColor,
          () => context.push('/registry-appointments'),
        ),
        _buildActionTile(
          Icons.how_to_reg,
          'SRO Registry\nDesk',
          Colors.teal,
          () => context.push('/registry-desk'),
        ),
        _buildActionTile(
          Icons.videocam_outlined,
          'Site\nTimelapse',
          Colors.deepPurple,
          () => context.push('/colony-timelapse'),
        ),
        _buildActionTile(
          Icons.verified_outlined,
          'Digital\nAllotment',
          AppTheme.successColor,
          () => context.push('/allotment-acceptance'),
        ),
        _buildActionTile(
          Icons.receipt_long_rounded,
          'Maintenance\nDues',
          AppTheme.secondaryColor,
          () => context.push('/maintenance-dues'),
        ),
        _buildActionTile(
          Icons.support_agent_rounded,
          'Resident\nHelpdesk',
          Colors.red,
          () => context.push('/township-grievances'),
        ),
        _buildActionTile(
          Icons.swap_horiz_rounded,
          'Plot\nTransfer',
          Colors.teal,
          () => context.push('/plot-transfers'),
        ),
        _buildActionTile(
          Icons.wb_sunny_outlined,
          'Solar\nSubsidy',
          Colors.orange,
          () => context.push('/solar-subsidy'),
        ),
        _buildActionTile(
          Icons.savings_rounded,
          'Loan\nClose 5%',
          AppTheme.primaryColor,
          () => context.push('/loan-foreclosure'),
        ),
        _buildActionTile(
          Icons.public_rounded,
          'NRI Global\nDesk',
          Colors.indigo,
          () => context.push('/nri-desk'),
        ),
        _buildActionTile(
          Icons.tune_outlined,
          'Alert\nPreferences',
          Colors.pink,
          () => context.push('/notification-preferences'),
        ),
      ]);
    }

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            AppLocalizations.of(context).toolLabel('Quick Actions'),
            style: const TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w800,
              color: AppTheme.textPrimaryLight,
            ),
          ),
          const SizedBox(height: 16),
          GridView.count(
            crossAxisCount: 4,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 12,
            crossAxisSpacing: 12,
            childAspectRatio: 0.85,
            children: tiles,
          ),
        ],
      ),
    );
  }

  Widget _buildActionTile(
    IconData icon,
    String label,
    Color color,
    VoidCallback onTap,
  ) {
    // Tile captions go through the shared label dictionary (English source
    // text -> Hindi), the documented pattern for long label lists.
    final localizedLabel = AppLocalizations.of(context).toolLabel(label);
    return GestureDetector(
      onTap: onTap,
      child: Column(
        children: [
          Container(
            width: 52,
            height: 52,
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: [
                  color.withValues(alpha: 0.15),
                  color.withValues(alpha: 0.05),
                ],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: color.withValues(alpha: 0.3), width: 1),
              boxShadow: [
                BoxShadow(
                  color: color.withValues(alpha: 0.12),
                  blurRadius: 8,
                  spreadRadius: 0,
                  offset: const Offset(0, 3),
                ),
              ],
            ),
            child: Icon(icon, color: color, size: 24),
          ),
          const SizedBox(height: 6),
          Text(
            localizedLabel,
            style: const TextStyle(
              fontSize: 10.5,
              fontWeight: FontWeight.w600,
              color: AppTheme.textPrimaryLight,
              height: 1.2,
            ),
            textAlign: TextAlign.center,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }

  Widget _buildRecentBookings() {
    final l10n = AppLocalizations.of(context);
    final data = _dashboardData ?? {};
    final bookings = (data['bookings'] as Map<String, dynamic>?) ?? {};
    final isActive = parseInt(bookings['active']) > 0;

    return Padding(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                l10n.yourBookings,
                style: const TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.textPrimaryLight,
                ),
              ),
              TextButton(
                onPressed: () => context.push('/customer-bookings'),
                style: TextButton.styleFrom(
                  foregroundColor: AppTheme.primaryColor,
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 6,
                  ),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(8),
                  ),
                ),
                child: Text(
                  l10n.viewAll,
                  style: const TextStyle(fontWeight: FontWeight.w600),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (!isActive)
            GlassCard(
              padding: const EdgeInsets.all(28),
              child: Center(
                child: Column(
                  children: [
                    Container(
                      width: 64,
                      height: 64,
                      decoration: BoxDecoration(
                        color: AppTheme.goldColor.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: const Icon(
                        Icons.home_outlined,
                        size: 32,
                        color: AppTheme.goldColor,
                      ),
                    ),
                    const SizedBox(height: 14),
                    Text(
                      l10n.noActiveBookingsYet,
                      style: const TextStyle(
                        color: AppTheme.textSecondaryLight,
                        fontSize: 15,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      l10n.explorePlotsHint,
                      style: TextStyle(color: Colors.grey[500], fontSize: 13),
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 16),
                    ElevatedButton.icon(
                      onPressed: () => context.push('/colonies'),
                      icon: const Icon(Icons.search, size: 18),
                      label: Text(
                        l10n.browseColonies,
                        style: const TextStyle(fontWeight: FontWeight.w600),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppTheme.primaryColor,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(
                          horizontal: 20,
                          vertical: 14,
                        ),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildContactSupport() {
    final l10n = AppLocalizations.of(context);
    const phone = AppConstants.supportPhone;
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: GlassCard(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  width: 48,
                  height: 48,
                  decoration: BoxDecoration(
                    gradient: AppTheme.goldGradient,
                    borderRadius: BorderRadius.circular(14),
                    boxShadow: [
                      BoxShadow(
                        color: AppTheme.accentColor.withValues(alpha: 0.3),
                        blurRadius: 12,
                        spreadRadius: 0,
                        offset: const Offset(0, 4),
                      ),
                    ],
                  ),
                  child: const Icon(
                    Icons.support_agent,
                    color: AppTheme.textPrimaryLight,
                    size: 24,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        l10n.needHelp,
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                          color: AppTheme.textPrimaryLight,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        l10n.supportReplyHint,
                        style: const TextStyle(
                          fontSize: 12.5,
                          height: 1.35,
                          color: AppTheme.textSecondaryLight,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),
            Row(
              children: [
                Expanded(
                  child: _supportButton(
                    Icons.phone,
                    l10n.callPhone(phone),
                    () => _launchUrl('tel:+91$phone'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: _supportButton(
                    Icons.chat,
                    l10n.whatsappUs,
                    () => _launchUrl(
                      'https://wa.me/91$phone?text=${Uri.encodeComponent(l10n.whatsappHelpMessage)}',
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _supportButton(IconData icon, String label, VoidCallback onTap) {
    return OutlinedButton.icon(
      onPressed: onTap,
      icon: Icon(icon, size: 16, color: AppTheme.primaryColor),
      label: Text(
        label,
        style: const TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w600,
          color: AppTheme.primaryColor,
        ),
      ),
      style: OutlinedButton.styleFrom(
        foregroundColor: AppTheme.primaryColor,
        side: BorderSide(
          color: AppTheme.primaryColor.withValues(alpha: 0.4),
          width: 1,
        ),
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
        backgroundColor: AppTheme.primaryColor.withValues(alpha: 0.03),
      ),
    );
  }

  Future<void> _launchUrl(String url) async {
    final uri = Uri.parse(url);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }
}
