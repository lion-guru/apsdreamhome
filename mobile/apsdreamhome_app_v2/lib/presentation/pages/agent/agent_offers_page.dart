import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/repositories/kyc_repository_provider.dart';
import '../../widgets/app_widgets.dart';
import '../../widgets/glass_card.dart';

final _inr = NumberFormat('#,##,###');

/// Agent Offers Page - live company offer campaigns with personal progress.
class AgentOffersPage extends ConsumerWidget {
  const AgentOffersPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final offersAsync = ref.watch(_agentOffersProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.assocOffersTitle),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_rounded),
          onPressed: () => context.pop(),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded),
            onPressed: () => ref.invalidate(_agentOffersProvider),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () async => ref.invalidate(_agentOffersProvider),
        color: AppTheme.primaryColor,
        child: offersAsync.when(
          data: (offers) => offers.isEmpty
              ? ListView(
                  children: [
                    Padding(
                      padding: const EdgeInsets.all(48),
                      child: Center(child: Text(l10n.assocOffersNoLive)),
                    ),
                  ],
                )
              : ListView.builder(
                  padding: const EdgeInsets.all(16),
                  itemCount: offers.length,
                  itemBuilder: (context, i) => _OfferCard(offer: offers[i]),
                ),
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (error, stack) => AppWidgets.errorWidget(
            message: error.toString(),
            onRetry: () => ref.invalidate(_agentOffersProvider),
          ),
        ),
      ),
    );
  }
}

class _OfferCard extends StatelessWidget {
  final Map<String, dynamic> offer;
  const _OfferCard({required this.offer});

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final target = double.tryParse('${offer['criteria_value'] ?? 0}') ?? 0;
    final progress = offer['progress'] as Map? ?? {};
    final val = double.tryParse('${progress['value'] ?? 0}') ?? 0;
    final isCount = (offer['criteria_type'] ?? '') == 'booking_count';
    final pct = target > 0 ? (val / target).clamp(0.0, 1.0) : 0.0;
    final achieved = offer['achieved'] == true;
    final rewardType = '${offer['reward_type'] ?? ''}';
    final rewardText = rewardType == 'commission_boost_pct'
        ? l10n.assocOffersCommissionBoost('${offer['reward_value']}')
        : rewardType == 'gift'
            ? l10n.assocOffersGift('${offer['reward_value']}')
            : l10n.assocOffersBonus(
                _inr.format(double.tryParse('${offer['reward_value'] ?? 0}') ?? 0));

    return GlassCard(
      margin: const EdgeInsets.only(bottom: 12),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    '${offer['title'] ?? ''}',
                    style: const TextStyle(
                        fontSize: 16, fontWeight: FontWeight.bold),
                  ),
                ),
                if (achieved)
                  Container(
                    padding: const EdgeInsets.symmetric(
                        horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: Colors.green,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Text(l10n.assocAchievedLabel,
                        style: const TextStyle(color: Colors.white, fontSize: 12)),
                  ),
              ],
            ),
            if ('${offer['description'] ?? ''}'.isNotEmpty)
              Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Text('${offer['description']}',
                    style: TextStyle(color: Colors.grey.shade600, fontSize: 13)),
              ),
            const SizedBox(height: 8),
            Text(l10n.assocOffersReward(rewardText),
                style: const TextStyle(fontWeight: FontWeight.w600)),
            Text(
              l10n.assocOffersValid(
                  '${offer['starts_at'] ?? ''}', '${offer['ends_at'] ?? ''}'),
              style: TextStyle(color: Colors.grey.shade600, fontSize: 12),
            ),
            const SizedBox(height: 8),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(l10n.assocOffersYourProgress,
                    style: const TextStyle(fontSize: 12)),
                Text(
                  isCount
                      ? l10n.assocOffersBookingsProgress(
                          '${val.toInt()}', '${target.toInt()}')
                      : l10n.assocOffersAmountProgress(
                          _inr.format(val), _inr.format(target)),
                  style: const TextStyle(
                      fontSize: 12, fontWeight: FontWeight.bold),
                ),
              ],
            ),
            const SizedBox(height: 4),
            ClipRRect(
              borderRadius: BorderRadius.circular(8),
              child: LinearProgressIndicator(
                value: pct,
                minHeight: 10,
                backgroundColor: Colors.grey.shade200,
                valueColor: AlwaysStoppedAnimation<Color>(
                    achieved ? Colors.green : AppTheme.primaryColor),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

final _agentOffersProvider =
    FutureProvider<List<Map<String, dynamic>>>((ref) async {
  final api = ref.watch(apiServiceProvider);
  return api.getAgentOffers();
});
