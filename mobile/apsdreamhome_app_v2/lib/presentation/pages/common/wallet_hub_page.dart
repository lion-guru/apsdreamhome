import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Wallet snapshot from `GET /wallet/balance` (balance + last 10 ledger rows).
class WalletSnapshot {
  final double balance;
  final List<Map<String, dynamic>> recent;

  const WalletSnapshot({required this.balance, required this.recent});
}

final walletSnapshotProvider = FutureProvider<WalletSnapshot>((ref) async {
  try {
    AppConstants.initBaseUrl();
    final res = await ApiService().get(AppConstants.walletBalanceEndpoint);
    if (res['success'] == true && res['data'] is Map) {
      final data = Map<String, dynamic>.from(res['data'] as Map);
      final recent = ((data['recent_transactions'] as List?) ?? const [])
          .whereType<Map<String, dynamic>>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList();
      return WalletSnapshot(
        balance: (data['balance'] as num?)?.toDouble() ?? 0,
        recent: recent,
      );
    }
    throw Exception(res['error']?.toString() ?? 'Wallet could not be loaded');
  } catch (e) {
    AppLogger.error('Error fetching wallet', e);
    rethrow;
  }
});

class WalletShortcut {
  final IconData icon;
  final String label;
  final String route;

  const WalletShortcut(this.icon, this.label, this.route);
}

/// Shared wallet hub (customer + associate + agent): balance, recent ledger
/// and shortcuts into the role's existing screens. The backend
/// `/wallet/balance` endpoint is role-agnostic (verified for both roles).
class WalletHubPage extends ConsumerWidget {
  final String? title;
  final List<WalletShortcut> shortcuts;

  const WalletHubPage({
    super.key,
    this.title,
    this.shortcuts = const [],
  });

  String _inr(double value) {
    // Indian grouping without intl: 12,34,567 style for whole rupees.
    final negative = value < 0;
    final whole = value.abs().round().toString();
    String grouped;
    if (whole.length <= 3) {
      grouped = whole;
    } else {
      final last3 = whole.substring(whole.length - 3);
      var rest = whole.substring(0, whole.length - 3);
      final parts = <String>[];
      while (rest.length > 2) {
        parts.insert(0, rest.substring(rest.length - 2));
        rest = rest.substring(0, rest.length - 2);
      }
      if (rest.isNotEmpty) parts.insert(0, rest);
      grouped = '${parts.join(',')},$last3';
    }
    return '${negative ? '-' : ''}₹$grouped';
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final async = ref.watch(walletSnapshotProvider);
    return Scaffold(
      appBar: AppBar(
        title: Text(title ?? l10n.whTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: RefreshIndicator(
        onRefresh: () async => ref.invalidate(walletSnapshotProvider),
        child: async.when(
          data: (snap) => ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(16),
            children: [
              _balanceCard(snap, l10n),
              if (shortcuts.isNotEmpty) ...[
                const SizedBox(height: 16),
                SizedBox(
                  height: 72,
                  child: ListView.separated(
                    scrollDirection: Axis.horizontal,
                    itemCount: shortcuts.length,
                    separatorBuilder: (_, _) => const SizedBox(width: 10),
                    itemBuilder: (context, i) =>
                        SizedBox(width: 96, child: _shortcut(context, shortcuts[i])),
                  ),
                ),
              ],
              const SizedBox(height: 20),
              Text(l10n.whRecentTransactions,
                  style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
              const SizedBox(height: 8),
              if (snap.recent.isEmpty)
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 24),
                  child: Center(
                    child: Text(l10n.whNoTransactions,
                        style: const TextStyle(color: Colors.black54, fontSize: 12)),
                  ),
                )
              else
                for (final txn in snap.recent) _txnTile(context, txn, l10n),
            ],
          ),
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (e, _) => ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            children: [
              const SizedBox(height: 100),
              Center(child: Text(l10n.whError('$e'))),
              const SizedBox(height: 12),
              Center(
                child: ElevatedButton(
                  onPressed: () => ref.invalidate(walletSnapshotProvider),
                  child: Text(l10n.whRetry),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _balanceCard(WalletSnapshot snap, AppLocalizations l10n) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
        ),
        borderRadius: BorderRadius.circular(18),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(l10n.whAvailableBalance,
              style: TextStyle(
                  color: Colors.white.withValues(alpha: 0.8), fontSize: 12)),
          const SizedBox(height: 8),
          Text(_inr(snap.balance),
              style: const TextStyle(
                  color: Colors.white,
                  fontSize: 30,
                  fontWeight: FontWeight.bold)),
        ],
      ),
    );
  }

  Widget _shortcut(BuildContext context, WalletShortcut shortcut) {
    return InkWell(
      borderRadius: BorderRadius.circular(12),
      onTap: () => context.push(shortcut.route),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 14),
        decoration: BoxDecoration(
          color: Theme.of(context).cardColor,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: Theme.of(context).dividerColor),
        ),
        child: Column(
          children: [
            Icon(shortcut.icon, color: AppTheme.primaryColor, size: 22),
            const SizedBox(height: 6),
            Text(shortcut.label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style:
                    const TextStyle(fontSize: 11, fontWeight: FontWeight.w600)),
          ],
        ),
      ),
    );
  }

  Widget _txnTile(BuildContext context, Map<String, dynamic> txn, AppLocalizations l10n) {
    final amount = (txn['amount'] as num?)?.toDouble() ?? 0;
    final credit = amount >= 0;
    final created = txn['created_at']?.toString() ?? '';
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: Row(
        children: [
          CircleAvatar(
            radius: 16,
            backgroundColor:
                (credit ? const Color(0xFFDCFCE7) : const Color(0xFFFEE2E2)),
            child: Icon(credit ? Icons.south_west : Icons.north_east,
                size: 16,
                color:
                    credit ? const Color(0xFF166534) : const Color(0xFF991B1B)),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  (txn['description']?.toString().isNotEmpty ?? false)
                      ? txn['description'].toString()
                      : (txn['category']?.toString() ?? l10n.whTransaction),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                      fontSize: 12, fontWeight: FontWeight.w600),
                ),
                Text(
                  '${txn['category'] ?? txn['type'] ?? ''} · ${created.length >= 10 ? created.substring(0, 10) : created}',
                  style: const TextStyle(fontSize: 10, color: Colors.black54),
                ),
              ],
            ),
          ),
          Text(
            '${credit ? '+' : ''}${_inr(amount)}',
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w700,
              color: credit ? const Color(0xFF166534) : const Color(0xFF991B1B),
            ),
          ),
        ],
      ),
    );
  }
}
