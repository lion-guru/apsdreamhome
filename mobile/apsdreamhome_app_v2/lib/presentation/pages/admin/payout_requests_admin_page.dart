import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';

/// Mobile admin desk for member payout/withdrawal requests
/// (mlm_payout_requests). Members raise requests from the app referral
/// earnings page; until this desk existed no reader anywhere processed
/// them. Transitions are server-guarded:
/// pending -> approved -> processing -> completed, reject from
/// pending/approved. Member gets a notification per action.
final payoutRequestsProvider =
    FutureProvider.autoDispose.family<List<Map<String, dynamic>>, String>(
        (ref, status) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/payout-requests?status=$status');
  if (res['success'] == true && res['data'] is List) {
    return (res['data'] as List)
        .cast<Map<String, dynamic>>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
  }
  throw Exception(res['error']?.toString() ?? AppLocalizations.current.payoutRequestsLoadFailed);
});

Map<String, String> _statusTabs(AppLocalizations l10n) => <String, String>{
  'pending': l10n.statusPending,
  'approved': l10n.statusApproved,
  'processing': l10n.statusProcessing,
  'completed': l10n.statusCompleted,
  'rejected': l10n.statusRejected,
  'all': l10n.statusAll,
};

class PayoutRequestsAdminPage extends ConsumerStatefulWidget {
  const PayoutRequestsAdminPage({super.key});

  @override
  ConsumerState<PayoutRequestsAdminPage> createState() =>
      _PayoutRequestsAdminPageState();
}

class _PayoutRequestsAdminPageState
    extends ConsumerState<PayoutRequestsAdminPage> {
  String _status = 'pending';
  int? _busyId;
  final _amountFmt = NumberFormat('#,##0', 'en_IN');

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  String _amount(dynamic v) {
    final n = (v is num) ? v.toDouble() : (double.tryParse('$v') ?? 0);
    return '₹${_amountFmt.format(n)}';
  }

  // action -> [label, fromStatuses]
  List<(String, String, Color)> _actionsFor(String status) {
    final l10n = AppLocalizations.current;
    switch (status) {
      case 'pending':
        return [
          ('approve', l10n.approveLabel, const Color(0xFF15803D)),
          ('reject', l10n.rejectLabel, Colors.red),
        ];
      case 'approved':
        return [
          ('processing', l10n.statusProcessing, const Color(0xFF0B194C)),
          ('complete', l10n.completeLabel, const Color(0xFF15803D)),
          ('reject', l10n.rejectLabel, Colors.red),
        ];
      case 'processing':
        return [
          ('complete', l10n.completeLabel, const Color(0xFF15803D)),
          ('reject', l10n.rejectLabel, Colors.red),
        ];
      default:
        return const [];
    }
  }

  Future<void> _act(Map<String, dynamic> item, String action) async {
    final id = (item['id'] as num?)?.toInt() ?? 0;
    final noteController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).payoutActionConfirmTitle(action)),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              AppLocalizations.of(context).payoutActionConfirmBody(
                item['member_name']?.toString() ?? AppLocalizations.of(context).memberLabel,
                _amount(item['amount']),
                action,
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: noteController,
              maxLength: 500,
              decoration: InputDecoration(
                labelText: AppLocalizations.of(context).noteOptionalLabel,
                border: const OutlineInputBorder(),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            style: ElevatedButton.styleFrom(
              backgroundColor:
                  action == 'reject' ? Colors.red : const Color(0xFF15803D),
            ),
            child: Text(
              action == 'complete' ? AppLocalizations.of(context).completeLabel : action.toUpperCase(),
              style: const TextStyle(color: Colors.white),
            ),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    setState(() => _busyId = id);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post('/admin/payout-requests/$id/action', data: {
        'action': action,
        'note': noteController.text.trim(),
      });
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ?? AppLocalizations.current.payoutActionSaved),
            backgroundColor: const Color(0xFF15803D),
          ),
        );
        ref.invalidate(payoutRequestsProvider(_status));
        ref.invalidate(payoutRequestsProvider('pending'));
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? AppLocalizations.current.payoutActionSaveFailed),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      AppLogger.error('Payout action failed', e);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
              content: Text(AppLocalizations.current.payoutActionSaveFailedWithError(e.toString())),
              backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _busyId = null);
      noteController.dispose();
    }
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(payoutRequestsProvider(_status));
    return RefreshIndicator(
      onRefresh: () async =>
          ref.invalidate(payoutRequestsProvider(_status)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              AppLocalizations.of(context).payoutRequestsTitle,
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              AppLocalizations.of(context).payoutRequestsSubtitle,
              style: const TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: _statusTabs(AppLocalizations.of(context)).entries
                  .map(
                    (e) => Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: ChoiceChip(
                        label: Text(e.value),
                        selected: _status == e.key,
                        selectedColor: AppTheme.primaryColor,
                        labelStyle: TextStyle(
                          color:
                              _status == e.key ? Colors.white : Colors.black87,
                          fontWeight: FontWeight.w600,
                        ),
                        onSelected: (_) => setState(() => _status = e.key),
                      ),
                    ),
                  )
                  .toList(),
            ),
          ),
          Expanded(
            child: async.when(
              data: (items) {
                if (items.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.inbox_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(
                          _status == 'pending'
                              ? AppLocalizations.of(context).noPendingPayoutRequest
                              : AppLocalizations.of(context).noPayoutRequestForFilter,
                          style: const TextStyle(color: Colors.black54),
                        ),
                      ),
                    ],
                  );
                }
                return ListView.builder(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
                  itemCount: items.length,
                  itemBuilder: (context, i) => _card(items[i]),
                );
              },
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (e, _) => ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                children: [
                  const SizedBox(height: 80),
                  Center(child: Text('${AppLocalizations.of(context).errorLabel}: $e')),
                  const SizedBox(height: 12),
                  Center(
                    child: ElevatedButton(
                      onPressed: () =>
                          ref.invalidate(payoutRequestsProvider(_status)),
                      child: Text(AppLocalizations.of(context).retryLabel),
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

  Widget _card(Map<String, dynamic> r) {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final status = r['status']?.toString() ?? '';
    final busy = _busyId == id;
    final (Color chipBg, Color chipFg) = switch (status) {
      'approved' => (const Color(0xFFEFF6FF), const Color(0xFF1E40AF)),
      'processing' => (const Color(0xFFFEF3C7), const Color(0xFF92400E)),
      'completed' => (const Color(0xFFDCFCE7), const Color(0xFF166534)),
      'rejected' => (const Color(0xFFFEE2E2), const Color(0xFF991B1B)),
      _ => (const Color(0xFFF3E8FF), const Color(0xFF6B21A8)),
    };
    final actions = _actionsFor(status);
    final processedBy = r['processed_by_name']?.toString() ?? '';
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      r['member_name']?.toString() ??
                          AppLocalizations.of(context).payoutMemberFallback('${r['user_id'] ?? ''}'),
                      style: const TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w700),
                    ),
                    Text(
                      '${r['member_phone']?.toString() ?? ''} · ${r['member_role']?.toString() ?? ''}',
                      style:
                          const TextStyle(fontSize: 12, color: Colors.black54),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                    color: chipBg, borderRadius: BorderRadius.circular(20)),
                child: Text(statusLabel(AppLocalizations.of(context), status),
                    style: TextStyle(
                        fontSize: 10,
                        color: chipFg,
                        fontWeight: FontWeight.w700)),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            _amount(r['amount']),
            style: const TextStyle(
                fontSize: 22,
                fontWeight: FontWeight.w800,
                color: Color(0xFF0B194C)),
          ),
          if ((r['remarks']?.toString() ?? '').isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text(r['remarks']?.toString() ?? '',
                  style: const TextStyle(fontSize: 12, color: Colors.black54)),
            ),
          const SizedBox(height: 6),
          Text(
            AppLocalizations.of(context).payoutRequestedMeta(
              _shortDate(r['created_at']),
              processedBy.isNotEmpty ? ' • ${AppLocalizations.of(context).lastActionBy(processedBy, _shortDate(r['processed_at']))}' : '',
            ),
            style: const TextStyle(fontSize: 12, color: Colors.black54),
          ),
          if (actions.isNotEmpty) ...[
            const SizedBox(height: 12),
            Row(
              children: [
                for (final (action, label, color) in actions) ...[
                  Expanded(
                    child: action == 'reject'
                        ? OutlinedButton(
                            onPressed: busy ? null : () => _act(r, action),
                            style: OutlinedButton.styleFrom(
                              side: BorderSide(color: color),
                              padding: const EdgeInsets.symmetric(vertical: 10),
                            ),
                            child: Text(label,
                                style: TextStyle(color: color)),
                          )
                        : ElevatedButton(
                            onPressed: busy ? null : () => _act(r, action),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: color,
                              padding: const EdgeInsets.symmetric(vertical: 10),
                            ),
                            child: busy
                                ? const SizedBox(
                                    width: 16,
                                    height: 16,
                                    child: CircularProgressIndicator(
                                        strokeWidth: 2, color: Colors.white),
                                  )
                                : Text(label,
                                    style: const TextStyle(color: Colors.white)),
                          ),
                  ),
                  const SizedBox(width: 8),
                ],
              ],
            ),
          ],
        ],
      ),
    );
  }
}

