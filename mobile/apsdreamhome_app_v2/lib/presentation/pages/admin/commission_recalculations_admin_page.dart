import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for Commission Recalculations (web
/// /admin/commission/recalculations). Approve is a MONEY write: the
/// server transaction creates a new pending ledger entry, supersedes
/// the original and marks the request applied. Reject only flips the
/// request. Both require a confirmation step here.
final commissionRecalculationsProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
        (ref, status) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get(
      '/admin/commission-recalculations?status=${Uri.encodeComponent(status)}');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? AppLocalizations.current.commissionRecalculationsLoadFailed);
});

const _recalcFilterKeys = <String>['pending', 'applied', 'rejected', ''];

class CommissionRecalculationsAdminPage extends ConsumerStatefulWidget {
  const CommissionRecalculationsAdminPage({super.key});

  @override
  ConsumerState<CommissionRecalculationsAdminPage> createState() =>
      _CommissionRecalculationsAdminPageState();
}

class _CommissionRecalculationsAdminPageState
    extends ConsumerState<CommissionRecalculationsAdminPage> {
  String _status = 'pending';
  int? _busyId;
  final _moneyFmt = NumberFormat('#,##0', 'en_IN');

  String _filterLabel(BuildContext context, String key) {
    final l = AppLocalizations.of(context);
    switch (key) {
      case 'pending':
        return l.pendingLabel;
      case 'applied':
        return l.appliedLabel;
      case 'rejected':
        return l.rejectedLabel;
      default:
        return l.allLabel;
    }
  }

  String _money(dynamic v) {
    final n = (v is num) ? v.toDouble() : (double.tryParse('$v') ?? 0);
    return '₹${_moneyFmt.format(n)}';
  }

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  void _snack(String msg, {required bool ok}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        backgroundColor: ok ? const Color(0xFF15803D) : Colors.red,
      ),
    );
  }

  Future<void> _decide(Map<String, dynamic> r, String action) async {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final notesController = TextEditingController();
    final isApprove = action == 'approve';
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(isApprove ? AppLocalizations.of(context).recalcApproveQuestion : AppLocalizations.of(context).recalcRejectQuestion),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(isApprove
                  ? AppLocalizations.of(context).recalcApproveMoneyBody(_money(r['new_amount']), _money(r['original_amount']))
                  : AppLocalizations.of(context).recalcRejectBody),
              const SizedBox(height: 12),
              TextField(
                controller: notesController,
                maxLength: 500,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).adminNotesOptional,
                  border: const OutlineInputBorder(),
                ),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            style: ElevatedButton.styleFrom(
              backgroundColor: isApprove ? const Color(0xFF15803D) : Colors.red,
            ),
            child: Text(isApprove ? AppLocalizations.of(context).approveAndApplyLabel : AppLocalizations.of(context).rejectLabel,
                style: const TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      notesController.dispose();
      return;
    }
    setState(() => _busyId = id);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api
          .post('/admin/commission-recalculations/$id/$action', data: {
        'admin_notes': notesController.text.trim(),
      });
      if (!mounted) return;
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? AppLocalizations.of(context).updatedSuccess, ok: true);
        ref.invalidate(commissionRecalculationsProvider(_status));
        ref.invalidate(commissionRecalculationsProvider('pending'));
      } else {
        _snack(res['error']?.toString() ?? AppLocalizations.of(context).actionFailedGeneric, ok: false);
      }
    } catch (e) {
      AppLogger.error('Recalculation action failed', e);
      _snack(AppLocalizations.of(context).actionFailedWithError('$e'), ok: false);
    } finally {
      if (mounted) setState(() => _busyId = null);
      notesController.dispose();
    }
  }

  Widget _statusChip(String status) {
    var bg = const Color(0xFFFEF3C7);
    var fg = const Color(0xFF92400E);
    if (status == 'applied' || status == 'approved') {
      bg = const Color(0xFFDCFCE7);
      fg = const Color(0xFF166534);
    } else if (status == 'rejected') {
      bg = const Color(0xFFFEE2E2);
      fg = const Color(0xFF991B1B);
    }
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration:
          BoxDecoration(color: bg, borderRadius: BorderRadius.circular(20)),
      child: Text(statusLabel(AppLocalizations.of(context), status),
          style:
              TextStyle(fontSize: 10, color: fg, fontWeight: FontWeight.w700)),
    );
  }

  Widget _card(Map<String, dynamic> r, int? busyId) {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final busy = busyId == id;
    final status = r['status']?.toString() ?? '';
    final diff = (r['amount_diff'] as num?)?.toDouble() ?? 0;
    final notes = r['admin_notes']?.toString() ?? '';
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
                child: Text(AppLocalizations.of(context).recalcLedgerLabel('$id', '${r['original_ledger_id']}'),
                    style: const TextStyle(
                        fontSize: 15, fontWeight: FontWeight.w700)),
              ),
              _statusChip(status),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            '${_money(r['original_amount'])} → ${_money(r['new_amount'])} (${diff >= 0 ? '+' : ''}${_money(diff)})',
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: diff >= 0
                  ? const Color(0xFF166534)
                  : const Color(0xFF991B1B),
            ),
          ),
          if ((r['reason']?.toString() ?? '').isNotEmpty)
            Text(r['reason'].toString(),
                style: const TextStyle(fontSize: 12)),
          if (notes.isNotEmpty)
            Text(AppLocalizations.of(context).notesPrefix(notes),
                style:
                    const TextStyle(fontSize: 12, color: Colors.black54)),
          Text('${AppLocalizations.of(context).requestedDateLabel}: ${_shortDate(r['created_at'])}',
              style: const TextStyle(fontSize: 12, color: Colors.black54)),
          if (status == 'pending') ...[
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton(
                    onPressed: busy ? null : () => _decide(r, 'approve'),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF15803D),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                    ),
                    child: busy
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(
                                strokeWidth: 2, color: Colors.white),
                          )
                        : Text(AppLocalizations.of(context).approveAndApplyLabel,
                            style: const TextStyle(color: Colors.white)),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton(
                    onPressed: busy ? null : () => _decide(r, 'reject'),
                    style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Colors.red),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                    ),
                    child: Text(AppLocalizations.of(context).rejectLabel,
                        style: const TextStyle(color: Colors.red)),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(commissionRecalculationsProvider(_status));
    return RefreshIndicator(
      onRefresh: () async =>
          ref.invalidate(commissionRecalculationsProvider(_status)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              AppLocalizations.of(context).commissionRecalculationsTitle,
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              AppLocalizations.of(context).commissionRecalculationsHint,
              style: const TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: _recalcFilterKeys
                  .map(
                    (key) => Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: ChoiceChip(
                        label: Text(_filterLabel(context, key)),
                        selected: _status == key,
                        selectedColor: AppTheme.primaryColor,
                        labelStyle: TextStyle(
                          color: _status == key
                              ? Colors.white
                              : Colors.black87,
                          fontWeight: FontWeight.w600,
                        ),
                        onSelected: (_) => setState(() => _status = key),
                      ),
                    ),
                  )
                  .toList(),
            ),
          ),
          Expanded(
            child: async.when(
              data: (data) {
                final requests =
                    (data['requests'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                if (requests.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.calculate_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(
                          _status == 'pending'
                              ? AppLocalizations.of(context).noPendingRecalculation
                              : AppLocalizations.of(context).noRecalculationInFilter,
                          style: const TextStyle(color: Colors.black54),
                        ),
                      ),
                    ],
                  );
                }
                return ListView.builder(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
                  itemCount: requests.length,
                  itemBuilder: (context, i) => _card(requests[i], _busyId),
                );
              },
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (e, _) => ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                children: [
                  const SizedBox(height: 80),
                  Center(child: Text(AppLocalizations.of(context).errorPrefix('$e'))),
                  const SizedBox(height: 12),
                  Center(
                    child: ElevatedButton(
                      onPressed: () => ref
                          .invalidate(commissionRecalculationsProvider(_status)),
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
}

