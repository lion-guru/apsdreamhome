import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../data/repositories/mlm_repository.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Apna current sponsor (naam/code/status) — supplementary card only.
/// Failures hide the card silently; the team list must never break
/// because this lookup failed. Same endpoint as the Change Sponsor page.
final _mySponsorProvider =
    FutureProvider.autoDispose<Map<String, dynamic>?>((ref) async {
  try {
    final api = ApiService();
    AppConstants.initBaseUrl();
    final res = await api.get('/api/v2/mobile/sponsor-change/current');
    if (res['success'] == true && res['data'] is Map) {
      final data = Map<String, dynamic>.from(res['data'] as Map);
      final sponsor = data['current_sponsor'];
      if (sponsor is Map) {
        return Map<String, dynamic>.from(sponsor);
      }
    }
  } catch (_) {}
  return null;
});

class MyTeamPage extends ConsumerStatefulWidget {
  const MyTeamPage({super.key});

  @override
  ConsumerState<MyTeamPage> createState() => _MyTeamPageState();
}

class _MyTeamPageState extends ConsumerState<MyTeamPage> {
  String _searchQuery = '';

  @override
  Widget build(BuildContext context) {
    final myTeamAsync = ref.watch(myTeamProvider);

    return Scaffold(
      backgroundColor: AppTheme.surfaceColor,
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).assocTeamTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        centerTitle: true,
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: () => ref.refresh(myTeamProvider),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(myTeamProvider);
          await Future.delayed(const Duration(milliseconds: 500));
        },
        color: AppTheme.primaryColor,
        child: myTeamAsync.when(
          loading: () => _buildShimmer(),
          error: (error, stack) => _buildError(error.toString()),
          data: (data) {
            final directReferrals = (data['direct_referrals'] as List? ?? [])
                .map((e) => Map<String, dynamic>.from(e as Map))
                .toList();
            final stats = data['stats'] as Map<String, dynamic>? ?? {};
            return _buildContent(directReferrals, stats);
          },
        ),
      ),
    );
  }

  List<Map<String, dynamic>> _filteredMembers(
    List<Map<String, dynamic>> teamMembers,
  ) {
    if (_searchQuery.isEmpty) return teamMembers;
    final q = _searchQuery.toLowerCase();
    return teamMembers.where((m) {
      final name = (m['name']?.toString() ?? '').toLowerCase();
      final email = (m['email']?.toString() ?? '').toLowerCase();
      return name.contains(q) || email.contains(q);
    }).toList();
  }

  Widget _buildContent(
    List<Map<String, dynamic>> teamMembers,
    Map<String, dynamic> stats,
  ) {
    final filtered = _filteredMembers(teamMembers);
    return RefreshIndicator(
      onRefresh: () async => ref.refresh(myTeamProvider),
      child: CustomScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          SliverToBoxAdapter(child: _buildSponsorCard()),
          SliverToBoxAdapter(child: _buildStatsHeader(stats)),
          SliverToBoxAdapter(child: _buildSearchBar()),
          if (filtered.isEmpty)
            SliverFillRemaining(child: _buildEmptyState())
          else
            SliverPadding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              sliver: SliverList.separated(
                itemCount: filtered.length,
                separatorBuilder: (_, _) => const SizedBox(height: 8),
                itemBuilder: (context, index) =>
                    _buildTeamCard(filtered[index]),
              ),
            ),
          const SliverToBoxAdapter(child: SizedBox(height: 24)),
        ],
      ),
    );
  }

  Widget _buildSponsorCard() {
    final l10n = AppLocalizations.of(context);
    final async = ref.watch(_mySponsorProvider);
    return async.when(
      data: (sponsor) {
        if (sponsor == null) return const SizedBox.shrink();
        final name = sponsor['name']?.toString() ?? '';
        final code = sponsor['code']?.toString() ?? '';
        final isRoot = sponsor['is_company_root'] == true;
        final status = sponsor['status']?.toString() ?? '';
        final inactive = status.isNotEmpty && status != 'active';
        return Container(
          margin: const EdgeInsets.fromLTRB(16, 12, 16, 0),
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: const Color(0xFFE5E7EB)),
          ),
          child: Row(
            children: [
              const Icon(Icons.person_outline, color: Color(0xFF0B194C)),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l10n.assocTeamYourSponsor,
                        style: const TextStyle(
                            fontSize: 10,
                            letterSpacing: 1.1,
                            color: Colors.black54,
                            fontWeight: FontWeight.w700)),
                    Text('$name ($code)',
                        style: const TextStyle(
                            fontSize: 14, fontWeight: FontWeight.w700)),
                  ],
                ),
              ),
              if (isRoot)
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: const Color(0xFF0B194C),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(l10n.assocTeamCompanyBadge,
                      style: const TextStyle(
                          fontSize: 10,
                          color: Colors.white,
                          fontWeight: FontWeight.w700)),
                ),
              if (inactive)
                Container(
                  margin: const EdgeInsets.only(left: 6),
                  padding:
                      const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFEE2E2),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(l10n.assocTeamInactiveBadge,
                      style: const TextStyle(
                          fontSize: 10,
                          color: Color(0xFF991B1B),
                          fontWeight: FontWeight.w700)),
                ),
              IconButton(
                icon: const Icon(Icons.swap_horiz, color: Color(0xFFB45309)),
                tooltip: l10n.assocChangeSponsor,
                onPressed: () => context.push('/change-sponsor'),
              ),
            ],
          ),
        );
      },
      loading: () => const SizedBox.shrink(),
      error: (_, _) => const SizedBox.shrink(),
    );
  }

  Widget _buildStatsHeader(Map<String, dynamic> stats) {
    final l10n = AppLocalizations.of(context);
    // Server (PHP) marshals whole-number stats as JSON ints — never cast blindly.
    final totalRaw = stats['total_team_size'] ?? stats['total'] ?? 0;
    final activeRaw = stats['active_members'] ?? stats['active'] ?? 0;
    final businessRaw = stats['total_team_business'] ?? stats['totalSales'] ?? 0;
    final total = (totalRaw is num) ? totalRaw.toInt() : (int.tryParse('$totalRaw') ?? 0);
    final active = (activeRaw is num) ? activeRaw.toInt() : (int.tryParse('$activeRaw') ?? 0);
    final totalSales = (businessRaw is num) ? businessRaw.toDouble() : (double.tryParse('$businessRaw') ?? 0.0);

    return Container(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
      child: Row(
        children: [
          _buildStatCard(
            label: l10n.assocTeamTotalTeam,
            value: '$total',
            icon: Icons.people_outline,
            color: AppTheme.primaryColor,
          ),
          const SizedBox(width: 8),
          _buildStatCard(
            label: l10n.activeLabel,
            value: '$active',
            icon: Icons.person_add_alt_1,
            color: AppTheme.successColor,
          ),
          const SizedBox(width: 8),
          _buildStatCard(
            label: l10n.assocTeamTotalSales,
            value: _formatCurrency(totalSales),
            icon: Icons.trending_up,
            color: AppTheme.accentColor,
          ),
        ],
      ),
    );
  }

  Widget _buildStatCard({
    required String label,
    required String value,
    required IconData icon,
    required Color color,
  }) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 10),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          boxShadow: [
            BoxShadow(
              color: color.withValues(alpha: 0.1),
              blurRadius: 8,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          children: [
            Icon(icon, color: color, size: 22),
            const SizedBox(height: 6),
            Text(
              value,
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: color,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
            const SizedBox(height: 2),
            Text(
              label,
              style: TextStyle(
                fontSize: 10,
                color: Colors.grey.shade600,
                fontWeight: FontWeight.w500,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSearchBar() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
      child: TextField(
        onChanged: (v) => setState(() => _searchQuery = v),
        decoration: InputDecoration(
          hintText: AppLocalizations.of(context).assocTeamSearchHint,
          prefixIcon: const Icon(Icons.search, color: AppTheme.primaryColor),
          suffixIcon: _searchQuery.isNotEmpty
              ? IconButton(
                  icon: const Icon(Icons.clear, size: 20),
                  onPressed: () => setState(() => _searchQuery = ''),
                )
              : null,
          filled: true,
          fillColor: Colors.white,
          contentPadding: const EdgeInsets.symmetric(
            vertical: 0,
            horizontal: 16,
          ),
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide.none,
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: Colors.grey.shade200),
          ),
          focusedBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: const BorderSide(
              color: AppTheme.primaryColor,
              width: 1.5,
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildTeamCard(Map<String, dynamic> member) {
    final l10n = AppLocalizations.of(context);
    final name = member['name']?.toString() ?? l10n.assocTeamUnknownMember;
    final email = member['email']?.toString() ?? '';
    // Backend member rows carry `level`, not `rank`; sales/status keys
    // may be absent entirely — render them only when actually present
    // instead of defaulting everyone to Inactive / ₹0.
    final rank =
        member['rank']?.toString() ?? member['level']?.toString() ?? 'Associate';
    final salesRaw = member['sales'] ??
        member['total_sales'] ??
        member['team_sales'] ??
        member['lifetime_sales'] ??
        member['business'];
    final hasSales = salesRaw != null;
    final sales = _parseDouble(salesRaw ?? 0);
    final joinDate =
        member['joined_at']?.toString() ??
        member['created_at']?.toString() ??
        '';
    final hasStatus = member['status'] != null;
    final isActive =
        (member['status']?.toString().toLowerCase() ?? '') == 'active';

    return GestureDetector(
      onTap: () => _showDetailSheet(member),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.05),
              blurRadius: 8,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Row(
          children: [
            CircleAvatar(
              radius: 24,
              backgroundColor: _getRankColor(rank).withValues(alpha: 0.15),
              child: Text(
                name.isNotEmpty ? name[0].toUpperCase() : '?',
                style: TextStyle(
                  color: _getRankColor(rank),
                  fontWeight: FontWeight.bold,
                  fontSize: 18,
                ),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          name,
                          style: const TextStyle(
                            fontWeight: FontWeight.w600,
                            fontSize: 14,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      if (hasStatus)
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 3,
                          ),
                          decoration: BoxDecoration(
                            color: isActive
                                ? AppTheme.successColor.withValues(alpha: 0.1)
                                : Colors.grey.withValues(alpha: 0.1),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            isActive
                                ? l10n.activeLabel
                                : l10n.assocTeamInactiveStatus,
                            style: TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.w600,
                              color: isActive
                                  ? AppTheme.successColor
                                  : Colors.grey,
                            ),
                          ),
                        ),
                    ],
                  ),
                  if (email.isNotEmpty) ...[
                    const SizedBox(height: 2),
                    Text(
                      email,
                      style: TextStyle(
                        fontSize: 12,
                        color: Colors.grey.shade500,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 6,
                          vertical: 2,
                        ),
                        decoration: BoxDecoration(
                          color: _getRankColor(rank).withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          rank,
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.w600,
                            color: _getRankColor(rank),
                          ),
                        ),
                      ),
                      if (hasSales) ...[
                        const SizedBox(width: 8),
                        Text(
                          '₹${_formatCurrency(sales)}',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: Colors.grey.shade700,
                          ),
                        ),
                      ],
                      if (joinDate.isNotEmpty) ...[
                        const Spacer(),
                        Text(
                          _formatJoinDate(joinDate),
                          style: TextStyle(
                            fontSize: 10,
                            color: Colors.grey.shade400,
                          ),
                        ),
                      ],
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(width: 4),
            Icon(Icons.chevron_right, color: Colors.grey.shade300, size: 20),
          ],
        ),
      ),
    );
  }

  void _showDetailSheet(Map<String, dynamic> member) {
    final l10n = AppLocalizations.of(context);
    final name = member['name']?.toString() ?? l10n.assocTeamUnknownMember;
    final email = member['email']?.toString() ?? '';
    final phone =
        member['phone']?.toString() ?? member['mobile']?.toString() ?? '';
    final rank =
        member['rank']?.toString() ?? member['level']?.toString() ?? 'Associate';
    final salesRaw = member['sales'] ??
        member['total_sales'] ??
        member['team_sales'] ??
        member['lifetime_sales'] ??
        member['business'];
    final hasSales = salesRaw != null;
    final sales = _parseDouble(salesRaw ?? 0);
    final joinDate =
        member['joined_at']?.toString() ??
        member['created_at']?.toString() ??
        '';
    final downlineCount = member['downline_count'] ?? member['team_size'] ?? 0;
    final hasStatus = member['status'] != null;
    final isActive =
        (member['status']?.toString().toLowerCase() ?? '') == 'active';

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        // Scrollable + safe-area aware: the member details can be taller
        // than the sheet on short screens, which used to overflow right at
        // the Call button. Scrolling keeps every row reachable.
        return SafeArea(
          top: false,
          child: Container(
            padding: const EdgeInsets.all(24),
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Center(
                    child: Container(
                      width: 40,
                      height: 4,
                      decoration: BoxDecoration(
                        color: Colors.grey.shade300,
                        borderRadius: BorderRadius.circular(2),
                      ),
                    ),
                  ),
                  const SizedBox(height: 20),
                  Center(
                    child: CircleAvatar(
                      radius: 32,
                      backgroundColor:
                          _getRankColor(rank).withValues(alpha: 0.15),
                      child: Text(
                        name.isNotEmpty ? name[0].toUpperCase() : '?',
                        style: TextStyle(
                          color: _getRankColor(rank),
                          fontWeight: FontWeight.bold,
                          fontSize: 26,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),
                  Center(
                    child: Text(
                      name,
                      style: const TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                  const SizedBox(height: 4),
                  Center(
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color: _getRankColor(rank).withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Text(
                        rank,
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          color: _getRankColor(rank),
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 20),
                  _detailRow(
                    Icons.email_outlined,
                    l10n.fieldEmail,
                    email.isNotEmpty ? email : l10n.assocTeamNotAvailable,
                  ),
                  _detailRow(
                    Icons.phone_outlined,
                    l10n.fieldPhone,
                    phone.isNotEmpty ? phone : l10n.assocTeamNotAvailable,
                  ),
                  _detailRow(
                    Icons.attach_money,
                    l10n.assocTeamTotalSales,
                    hasSales
                        ? '₹${_formatCurrency(sales)}'
                        : l10n.assocTeamNotAvailable,
                  ),
                  _detailRow(
                    Icons.group_outlined,
                    l10n.assocTeamDownline,
                    l10n.assocTeamMembersCount(
                        _parseDouble(downlineCount).toInt()),
                  ),
                  if (joinDate.isNotEmpty)
                    _detailRow(
                      Icons.calendar_today_outlined,
                      l10n.assocTeamJoined,
                      _formatJoinDate(joinDate),
                    ),
                  _detailRow(
                    Icons.circle,
                    l10n.statusLabel,
                    !hasStatus
                        ? l10n.assocTeamNotAvailable
                        : (isActive
                            ? l10n.activeLabel
                            : l10n.assocTeamInactiveStatus),
                    valueColor: !hasStatus
                        ? Colors.grey
                        : (isActive ? AppTheme.successColor : Colors.red),
                  ),
                  const SizedBox(height: 16),
                  if (phone.isNotEmpty)
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        onPressed: () async {
                          Navigator.pop(ctx);
                          final digits = phone.replaceAll(RegExp(r'\D'), '');
                          final uri = Uri.parse('tel:$digits');
                          if (await canLaunchUrl(uri)) {
                            await launchUrl(uri);
                          }
                        },
                        icon: const Icon(Icons.phone, size: 18),
                        label: Text(l10n.assocTeamCallMember),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppTheme.primaryColor,
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                      ),
                    ),
                  const SizedBox(height: 8),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _detailRow(
    IconData icon,
    String label,
    String value, {
    Color? valueColor,
  }) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        children: [
          Icon(icon, size: 18, color: Colors.grey.shade500),
          const SizedBox(width: 12),
          Text(
            label,
            style: TextStyle(fontSize: 13, color: Colors.grey.shade600),
          ),
          const Spacer(),
          Flexible(
            child: Text(
              value,
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: valueColor ?? Colors.grey.shade800,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              textAlign: TextAlign.end,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildEmptyState() {
    final l10n = AppLocalizations.of(context);
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(40),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: AppTheme.primaryColor.withValues(alpha: 0.08),
                shape: BoxShape.circle,
              ),
              child: Icon(
                Icons.people_outline,
                size: 56,
                color: AppTheme.primaryColor.withValues(alpha: 0.4),
              ),
            ),
            const SizedBox(height: 24),
            Text(
              _searchQuery.isNotEmpty
                  ? l10n.assocTeamNoMatchingMembers
                  : l10n.assocTeamNoMembersYet,
              style: const TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w600,
                color: Colors.grey,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              _searchQuery.isNotEmpty
                  ? l10n.assocTeamTryDifferentSearch
                  : l10n.assocTeamStartReferring,
              style: TextStyle(fontSize: 14, color: Colors.grey.shade500),
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildError(String message) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(40),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.error_outline,
              size: 56,
              color: AppTheme.errorColor.withValues(alpha: 0.5),
            ),
            const SizedBox(height: 16),
            Text(
              message,
              style: const TextStyle(fontSize: 14, color: Colors.grey),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 20),
            ElevatedButton.icon(
              onPressed: () => ref.refresh(myTeamProvider),
              icon: const Icon(Icons.refresh),
              label: Text(AppLocalizations.of(context).retry),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildShimmer() {
    return SingleChildScrollView(
      physics: const NeverScrollableScrollPhysics(),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            Row(
              children: List.generate(
                3,
                (_) => Expanded(
                  child: _shimmerBox(
                    height: 90,
                    margin: const EdgeInsets.symmetric(horizontal: 4),
                  ),
                ),
              ),
            ),
            const SizedBox(height: 16),
            _shimmerBox(height: 48),
            const SizedBox(height: 16),
            ...List.generate(
              4,
              (_) => Column(
                children: [_shimmerBox(height: 80), const SizedBox(height: 8)],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _shimmerBox({required double height, EdgeInsets? margin}) {
    return Container(
      height: height,
      margin: margin,
      decoration: BoxDecoration(
        color: Colors.grey.shade200,
        borderRadius: BorderRadius.circular(12),
      ),
      child: const _ShimmerOverlay(),
    );
  }

  Color _getRankColor(String rank) {
    switch (rank.toLowerCase()) {
      case 'president':
        return const Color(0xFFD32F2F);
      case 'vice president':
      case 'vp':
        return const Color(0xFF7B1FA2);
      case 'sr. bdm':
      case 'sr bdm':
        return const Color(0xFF1565C0);
      case 'bdm':
        return const Color(0xFF0277BD);
      case 'sr. associate':
      case 'sr associate':
        return const Color(0xFF2E7D32);
      case 'gold':
        return const Color(0xFFF9A825);
      case 'platinum':
        return const Color(0xFF5C6BC0);
      case 'diamond':
        return const Color(0xFF00ACC1);
      case 'silver':
        return const Color(0xFF78909C);
      default:
        return AppTheme.primaryColor;
    }
  }

  String _formatCurrency(dynamic amount) {
    final val = _parseDouble(amount);
    if (val >= 10000000) {
      return '${(val / 10000000).toStringAsFixed(2)} Cr';
    } else if (val >= 100000) {
      return '${(val / 100000).toStringAsFixed(1)} L';
    } else if (val >= 1000) {
      return '${(val / 1000).toStringAsFixed(1)}K';
    }
    return val.toStringAsFixed(0);
  }

  String _formatJoinDate(String dateStr) {
    try {
      final date = DateTime.parse(dateStr);
      return DateFormat('dd MMM yyyy').format(date);
    } catch (_) {
      return dateStr;
    }
  }

  double _parseDouble(dynamic value) {
    if (value is double) return value;
    if (value is int) return value.toDouble();
    if (value is num) return value.toDouble();
    return double.tryParse(value.toString()) ?? 0.0;
  }
}

class _ShimmerOverlay extends StatefulWidget {
  const _ShimmerOverlay();

  @override
  State<_ShimmerOverlay> createState() => _ShimmerOverlayState();
}

class _ShimmerOverlayState extends State<_ShimmerOverlay>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1500),
    )..repeat();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        return Container(
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(12),
            gradient: LinearGradient(
              colors: [
                Colors.grey.shade200,
                Colors.grey.shade100,
                Colors.grey.shade200,
              ],
              stops: [
                (_controller.value - 0.3).clamp(0.0, 1.0),
                _controller.value,
                (_controller.value + 0.3).clamp(0.0, 1.0),
              ],
            ),
          ),
        );
      },
    );
  }
}
