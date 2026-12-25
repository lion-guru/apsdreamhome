import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/providers/auth_provider.dart';
import '../../widgets/app_widgets.dart';
import '../../widgets/glass_card.dart';
import '../../../core/utils/parse_helpers.dart';

/// Agent Rank Progress Page - Track rank achievement progress
class AgentRankProgressPage extends ConsumerWidget {
  /// Shared with the associate portal: associates have no /agent/* access,
  /// so they pass the equivalent '/mlm/rank-progress' endpoint.
  final String endpointPath;

  const AgentRankProgressPage({
    super.key,
    this.endpointPath = '/agent/rank-progress',
  });

  static const List<Map<String, dynamic>> _rankLadder = [
    {'name': 'Associate', 'target': 1000000.0, 'rate': 5.0},
    {'name': 'Sr. Associate', 'target': 3500000.0, 'rate': 7.0},
    {'name': 'BDM', 'target': 7000000.0, 'rate': 10.0},
    {'name': 'Sr. BDM', 'target': 15000000.0, 'rate': 12.0},
    {'name': 'Vice President', 'target': 30000000.0, 'rate': 15.0},
    {'name': 'President', 'target': 50000000.0, 'rate': 18.0},
    {'name': 'Site Manager', 'target': 100000000.0, 'rate': 20.0},
  ];

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final userAsync = ref.watch(currentUserDataProvider);

    return Scaffold(
      body: userAsync.when(
        data: (user) {
          if (user == null) {
            return AppWidgets.errorWidget(
              message: AppLocalizations.of(context).agentUserNotFound,
              onRetry: () => ref.refresh(currentUserDataProvider),
            );
          }
          return _buildBody(context, ref, user);
        },
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, stack) => AppWidgets.errorWidget(
          message: error.toString(),
          onRetry: () => ref.refresh(currentUserDataProvider),
        ),
      ),
    );
  }

  Widget _buildBody(BuildContext context, WidgetRef ref, dynamic user) {
    final l10n = AppLocalizations.of(context);
    final userId = parseInt(user is Map ? (user['id'] ?? user['userId']) : user.id);
    final progressAsync =
        ref.watch(_agentRankProgressProvider((userId, endpointPath)));

    return RefreshIndicator(
      onRefresh: () async {
        ref.invalidate(_agentRankProgressProvider((userId, endpointPath)));
        await Future.delayed(const Duration(milliseconds: 500));
      },
      color: AppTheme.primaryColor,
      child: CustomScrollView(
        slivers: [
          SliverToBoxAdapter(child: _buildAppBar(context)),
          SliverToBoxAdapter(
            child: progressAsync.when(
              data: (progress) =>
                  _buildProgressContent(context, progress),
              loading: () => const Center(
                child: Padding(
                  padding: EdgeInsets.all(48),
                  child:
                      CircularProgressIndicator(color: AppTheme.primaryColor),
                ),
              ),
              error: (error, stack) => AppWidgets.errorWidget(
                message: error.toString(),
                onRetry: () =>
                    ref.invalidate(_agentRankProgressProvider((userId, endpointPath))),
              ),
            ),
          ),
          SliverToBoxAdapter(
            child: AppWidgets.sectionHeader(
              title: l10n.agentRankLadderTitle,
              subtitle: l10n.agentRankLadderSubtitle,
              onSeeAll: () {},
            ),
          ),
          SliverToBoxAdapter(child: _buildRankLadder(context)),
          const SliverToBoxAdapter(child: SizedBox(height: 32)),
        ],
      ),
    );
  }

  Widget _buildAppBar(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
        ),
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(24)),
      ),
      child: SafeArea(
        child: Row(
          children: [
            Container(
              width: 60,
              height: 60,
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.2),
                borderRadius: BorderRadius.circular(16),
              ),
              child: const Icon(Icons.military_tech_rounded,
                  color: Colors.white, size: 30),
            ),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    l10n.assocDashRankProgress,
                    style: Theme.of(context).textTheme.headlineMedium?.copyWith(
                          color: Colors.white,
                          fontWeight: FontWeight.w800,
                        ),
                  ),
                  Text(
                    l10n.agentRankSubtitle,
                    style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                          color: Colors.white.withValues(alpha: 0.8),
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

  Widget _buildProgressContent(BuildContext context, Map<String, dynamic> progress) {
    final l10n = AppLocalizations.of(context);
    final currentRank =
        progress['current_rank']?.toString() ?? 'Associate';
    final currentGbv = _toDouble(progress['current_gbv']);

    // Next-rank target comes from the ladder position of the CURRENT
    // rank (server-provided), not from GBV brackets: a Sr. Associate
    // with 0 GBV was shown the Associate threshold as "next rank".
    final double target = _nextTargetForRank(currentRank);
    final pct = target > 0 ? (currentGbv / target).clamp(0.0, 1.0) : 0.0;

    final remaining = (target - currentGbv).clamp(0.0, double.infinity);

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 20),
      child: Column(
        children: [
          GlassCard(
            padding: const EdgeInsets.all(24),
            opacity: 0.12,
            blur: 10,
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(l10n.netCurrentRank,
                            style: const TextStyle(
                                color: AppTheme.textSecondaryLight, fontSize: 13)),
                        const SizedBox(height: 4),
                        Text(currentRank,
                            style: const TextStyle(
                                color: AppTheme.textPrimaryLight,
                                fontWeight: FontWeight.w800,
                                fontSize: 22)),
                      ],
                    ),
                    Container(
                      width: 64,
                      height: 64,
                      decoration: BoxDecoration(
                        gradient: const LinearGradient(colors: [
                          AppTheme.accentColor,
                          Color(0xFFFFB300)
                        ]),
                        borderRadius: BorderRadius.circular(16),
                        boxShadow: [
                          BoxShadow(
                            color:
                                AppTheme.accentColor.withValues(alpha: 0.3),
                            blurRadius: 16,
                            offset: const Offset(0, 6),
                          ),
                        ],
                      ),
                      child: const Icon(Icons.military_tech_rounded,
                          color: Colors.white, size: 34),
                    ),
                  ],
                ),
                const SizedBox(height: 24),
                // Progress bar
                Stack(
                  children: [
                    Container(
                      height: 14,
                      decoration: BoxDecoration(
                        color: Colors.white24,
                        borderRadius: BorderRadius.circular(7),
                      ),
                    ),
                    FractionallySizedBox(
                      widthFactor: pct,
                      child: Container(
                        height: 14,
                        decoration: BoxDecoration(
                          gradient: const LinearGradient(colors: [
                            AppTheme.successColor,
                            AppTheme.accentColor
                          ]),
                          borderRadius: BorderRadius.circular(7),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(l10n.agentRankEarned(_formatCurrency(currentGbv)),
                        style: const TextStyle(
                            color: AppTheme.textSecondaryLight, fontSize: 12)),
                    Text(l10n.agentRankTarget(_formatCurrency(target)),
                        style: const TextStyle(
                            color: AppTheme.textSecondaryLight, fontSize: 12)),
                  ],
                ),
                if (remaining > 0 && target > 0) ...[
                  const SizedBox(height: 16),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    decoration: BoxDecoration(
                      color: AppTheme.primaryColor.withValues(alpha: 0.25),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(
                          color: AppTheme.primaryColor.withValues(alpha: 0.5)),
                    ),
                    child: Center(
                      child: Text.rich(
                        TextSpan(children: [
                          TextSpan(
                              text: '\u20B9${_formatCurrency(remaining)}',
                              style: const TextStyle(
                                  color: AppTheme.successColor,
                                  fontWeight: FontWeight.w800,
                                  fontSize: 15)),
                          TextSpan(
                              text: l10n.agentRankMoreGbv,
                              style: const TextStyle(
                                  color: AppTheme.textSecondaryLight, fontSize: 13)),
                        ]),
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: ConstrainedBox(
                  constraints: const BoxConstraints(minHeight: 48),
                  child: OutlinedButton.icon(
                    onPressed: () => context.push('/associate/team'),
                    icon: const Icon(Icons.groups_rounded, size: 18),
                    label: Text(l10n.agentRankViewTeam),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppTheme.primaryColor,
                      side: const BorderSide(color: Color(0xFFE0E0E0)),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12)),
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: ConstrainedBox(
                  constraints: const BoxConstraints(minHeight: 48),
                  child: DecoratedBox(
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(12),
                      gradient: const LinearGradient(
                          colors: [AppTheme.primaryColor, AppTheme.secondaryColor]),
                    ),
                    child: ElevatedButton.icon(
                      onPressed: () => context.push('/referral'),
                      icon:
                          const Icon(Icons.share_rounded, size: 18, color: Colors.white),
                      label: Text(l10n.agentRankGrowNetwork,
                          style: const TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.w600)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: Colors.transparent,
                        shadowColor: Colors.transparent,
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12)),
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildRankLadder(BuildContext context) {
    const ranks = _rankLadder;

    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 16),
      child: Column(
        children: List.generate(ranks.length, (i) {
          final r = ranks[i];
          final isLast = i == ranks.length - 1;
          final color = Color.lerp(AppTheme.infoColor, AppTheme.successColor,
              i / (ranks.length - 1))!;
          return Column(
            children: [
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: color.withValues(alpha: 0.35)),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.04),
                      blurRadius: 8,
                      offset: const Offset(0, 2),
                    ),
                  ],
                ),
                child: Row(
                  children: [
                    Container(
                      width: 42,
                      height: 42,
                      decoration: BoxDecoration(
                        color: color.withValues(alpha: 0.15),
                        borderRadius: BorderRadius.circular(11),
                      ),
                      child: Icon(Icons.workspace_premium_rounded,
                          color: color, size: 22),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(r['name'] as String,
                              style: const TextStyle(
                                  fontWeight: FontWeight.w700,
                                  fontSize: 14)),
                          const SizedBox(height: 2),
                          Text(
                            '\u20B9${_formatCurrency(parseDouble(r['target']))}+ GBV',
                            style: TextStyle(
                                color: Colors.grey[600], fontSize: 12),
                          ),
                        ],
                      ),
                    ),
                    Container(
                      padding:
                          const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                      decoration: BoxDecoration(
                        color: color.withValues(alpha: 0.15),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        '${r['rate']}%',
                        style: TextStyle(
                            color: color,
                            fontWeight: FontWeight.w800,
                            fontSize: 14),
                      ),
                    ),
                  ],
                ),
              ),
              if (!isLast)
                Center(
                  child: Container(
                    width: 2,
                    height: 14,
                    color: Colors.grey[300],
                  ),
                ),
            ],
          );
        }),
      ),
    );
  }

  // Helpers
  double _toDouble(dynamic v) {
    if (v is num) return v.toDouble();
    return double.tryParse(v?.toString() ?? '') ?? 0.0;
  }

  String _formatCurrency(double value) {
    if (value >= 10000000) {
      return '${(value / 10000000).toStringAsFixed(1)} Cr';
    } else if (value >= 100000) {
      return '${(value / 100000).toStringAsFixed(1)} L';
    } else if (value >= 1000) {
      return '${(value / 1000).toStringAsFixed(0)} K';
    }
    return value.toStringAsFixed(0);
  }

  double _nextTargetForRank(String currentRank) {
    final idx = _rankLadder.indexWhere((r) => r['name'] == currentRank);
    if (idx < 0 || idx >= _rankLadder.length - 1) return 0;
    return (_rankLadder[idx + 1]['target'] as num).toDouble();
  }
}

// Provider
final _agentRankProgressProvider = FutureProvider.family<Map<String, dynamic>,
    (int, String)>((ref, key) async {
  try {
    final api = ApiService();
    AppConstants.initBaseUrl();
    final response = await api.get('${AppConstants.apiVersion}${key.$2}');
    if (response['success'] == true && response['data'] is Map) {
      return Map<String, dynamic>.from(response['data'] as Map);
    }
  } catch (_) {}
  // Honest empty state (no fake data)
  return <String, dynamic>{};
});
