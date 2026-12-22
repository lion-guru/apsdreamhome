import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

final bonanzaProvider = FutureProvider<Map<String, dynamic>>((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/api/v2/mobile/associate/bonanza-races');
  if (res['success'] == true && res['data'] is Map<String, dynamic>) {
    return res['data'] as Map<String, dynamic>;
  }
  throw Exception((res['error'] ??
          res['message'] ??
          AppLocalizations.current.assocBonLoadFailed)
      .toString());
});

class AssociateBonanzaPage extends ConsumerWidget {
  const AssociateBonanzaPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final bonanzaAsync = ref.watch(bonanzaProvider);
    final l10n = AppLocalizations.of(context);

    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F0),
      appBar: AppBar(
        title: Text(l10n.assocBonTitle, style: const TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF0B194C))),
        backgroundColor: Colors.white,
        elevation: 0.5,
        iconTheme: const IconThemeData(color: Color(0xFF0B194C)),
        actions: [
          IconButton(
            tooltip: l10n.refresh,
            icon: const Icon(Icons.refresh),
            onPressed: () => ref.invalidate(bonanzaProvider),
          ),
        ],
      ),
      body: bonanzaAsync.when(
        data: (data) => _buildBody(context, data),
        loading: () => const Center(child: CircularProgressIndicator(color: AppTheme.primaryColor)),
        error: (e, _) => Center(child: Text(l10n.errorWith('$e'))),
      ),
    );
  }

  Widget _buildBody(BuildContext context, Map<String, dynamic> data) {
    final l10n = AppLocalizations.of(context);
    final races = (data['races'] as List<dynamic>?) ?? [];
    final leaderboard = (data['leaderboard'] as List<dynamic>?) ?? [];

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        // Header Banner
        Container(
          padding: const EdgeInsets.all(20),
          decoration: BoxDecoration(
            gradient: const LinearGradient(colors: [Color(0xFF0B194C), Color(0xFF1E3A8A)]),
            borderRadius: BorderRadius.circular(16),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Icon(Icons.emoji_events, color: Color(0xFFD4AF37), size: 28),
                  const SizedBox(width: 10),
                  Text(l10n.assocBonActiveRaces, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 17)),
                ],
              ),
              const SizedBox(height: 8),
              Text(l10n.assocBonHeaderHint, style: const TextStyle(color: Colors.white70, fontSize: 12)),
            ],
          ),
        ),
        const SizedBox(height: 20),

        // Active Races List
        Text(l10n.assocBonMyProgress, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16, color: Color(0xFF0B194C))),
        const SizedBox(height: 12),
        if (races.isEmpty)
          Container(
            width: double.infinity,
            margin: const EdgeInsets.only(bottom: 14),
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14), border: Border.all(color: Colors.grey.shade200)),
            child: Text(
              l10n.assocBonNoRaces,
              style: const TextStyle(color: Colors.grey, fontSize: 13),
            ),
          ),
        ...races.map((item) {
          final r = item as Map<String, dynamic>;
          final target = int.tryParse('${r['target_bookings'] ?? ''}') ?? 0;
          final current = int.tryParse('${r['my_booked_count'] ?? ''}') ?? 0;
          final progress = (current / (target > 0 ? target : 1)).clamp(0.0, 1.0);
          final daysLeft = r['days_remaining'];

          return Container(
            margin: const EdgeInsets.only(bottom: 14),
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14), border: Border.all(color: Colors.grey.shade200)),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Expanded(
                      child: Text(
                        r['race_name']?.toString() ?? l10n.assocBonRaceFallback,
                        style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15, color: Color(0xFF0B194C)),
                      ),
                    ),
                    if (daysLeft != null)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(color: Colors.red.shade50, borderRadius: BorderRadius.circular(6)),
                        child: Text(l10n.assocBonDaysLeft('$daysLeft'), style: TextStyle(color: Colors.red.shade700, fontSize: 11, fontWeight: FontWeight.w700)),
                      )
                  ],
                ),
                const SizedBox(height: 6),
                Text(l10n.assocBonPrize('${r['prize_text'] ?? ''}'), style: TextStyle(color: Colors.grey.shade700, fontSize: 12, fontWeight: FontWeight.w600)),
                const SizedBox(height: 14),
                LinearProgressIndicator(
                  value: progress,
                  backgroundColor: Colors.grey.shade200,
                  valueColor: const AlwaysStoppedAnimation<Color>(Color(0xFFD4AF37)),
                  minHeight: 10,
                  borderRadius: BorderRadius.circular(5),
                ),
                const SizedBox(height: 8),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(l10n.assocBonAchievedPlots('$current', '$target'), style: const TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF0B194C), fontSize: 12)),
                    Text(l10n.assocBonPercentCompleted((progress * 100).toStringAsFixed(0)), style: const TextStyle(fontWeight: FontWeight.w700, color: Colors.green, fontSize: 12)),
                  ],
                )
              ],
            ),
          );
        }),
        const SizedBox(height: 20),

        // Leaderboard
        Text(l10n.assocBonLeaderboard, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16, color: Color(0xFF0B194C))),
        const SizedBox(height: 12),
        GlassCard(
          padding: const EdgeInsets.all(12),
          child: Column(
            children: [
              if (leaderboard.isEmpty)
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 8),
                  child: Text(
                    l10n.assocBonNoLeaderboardData,
                    style: const TextStyle(color: Colors.grey, fontSize: 13),
                  ),
                ),
              ...leaderboard.map((item) {
              final lb = item as Map<String, dynamic>;
              final int rank = int.tryParse('${lb['rank'] ?? ''}') ?? 0;
              final bool isTop3 = rank >= 1 && rank <= 3;

              return Padding(
                padding: const EdgeInsets.symmetric(vertical: 8),
                child: Row(
                  children: [
                    CircleAvatar(
                      radius: 14,
                      backgroundColor: isTop3 ? const Color(0xFFD4AF37) : Colors.grey.shade300,
                      child: Text(rank > 0 ? '$rank' : '—', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 12, color: isTop3 ? const Color(0xFF0B194C) : Colors.grey.shade700)),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(lb['name']?.toString() ?? '', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14, color: Color(0xFF0B194C))),
                          if ((lb['city']?.toString() ?? '').isNotEmpty) Text(l10n.assocBonCity('${lb['city']}'), style: TextStyle(color: Colors.grey.shade500, fontSize: 11)),
                        ],
                      ),
                    ),
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Text(l10n.assocBonPlots('${lb['plots_booked'] ?? 0}'), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14, color: Color(0xFF0B194C))),
                        if (lb['total_commission'] != null)
                          Text(l10n.assocBonEarned((num.tryParse('${lb['total_commission']}') ?? 0).toStringAsFixed(0)), style: const TextStyle(color: Colors.green, fontSize: 11, fontWeight: FontWeight.w600)),
                      ],
                    )
                  ],
                ),
              );
            }),
            ],
          ),
        ),
      ],
    );
  }
}
