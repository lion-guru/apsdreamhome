import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';

/// Mobile admin desk for Salary Advances (web /admin/salary/advances):
/// employee advance/loan queue with approve (pending -> active,
/// payroll recovery starts) and reject actions.
final salaryAdvancesProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
        (ref, status) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get(
      '/admin/salary-advances?status=${Uri.encodeComponent(status)}');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? AppLocalizations.current.salaryAdvancesLoadFailed);
});

Map<String, String> _advanceFilters(AppLocalizations l10n) => <String, String>{
  '': l10n.statusAll,
  'pending': l10n.statusPending,
  'active': l10n.activeLabel,
  'rejected': l10n.statusRejected,
  'closed': l10n.statusClosed,
};

class SalaryAdvancesAdminPage extends ConsumerStatefulWidget {
  const SalaryAdvancesAdminPage({super.key});

  @override
  ConsumerState<SalaryAdvancesAdminPage> createState() =>
      _SalaryAdvancesAdminPageState();
}

class _SalaryAdvancesAdminPageState
    extends ConsumerState<SalaryAdvancesAdminPage> {
  String _status = '';
  int? _busyId;
  final _moneyFmt = NumberFormat('#,##0', 'en_IN');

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

  Future<void> _decide(Map<String, dynamic> adv, String action) async {
    final id = (adv['id'] as num?)?.toInt() ?? 0;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(action == 'approve' ? AppLocalizations.of(context).advanceApproveTitle : AppLocalizations.of(context).advanceRejectTitle),
        content: Text(action == 'approve'
            ? AppLocalizations.of(context).advanceApproveBody(adv['employee_name']?.toString() ?? AppLocalizations.of(context).memberLabel, _money(adv['amount']))
            : AppLocalizations.of(context).advanceRejectBody(adv['employee_name']?.toString() ?? AppLocalizations.of(context).memberLabel, _money(adv['amount']))),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            style: ElevatedButton.styleFrom(
              backgroundColor:
                  action == 'approve' ? const Color(0xFF15803D) : Colors.red,
            ),
            child: Text(action == 'approve' ? AppLocalizations.of(context).approveLabel : AppLocalizations.of(context).rejectLabel,
                style: const TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    setState(() => _busyId = id);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res =
          await api.post('/admin/salary-advances/$id/$action', data: {});
      if (!mounted) return;
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? AppLocalizations.current.payoutActionSaved, ok: true);
        ref.invalidate(salaryAdvancesProvider(_status));
        ref.invalidate(salaryAdvancesProvider('pending'));
      } else {
        _snack(res['error']?.toString() ?? AppLocalizations.current.contentActionFailed, ok: false);
      }
    } catch (e) {
      AppLogger.error('Salary advance action failed', e);
      _snack(AppLocalizations.current.contentActionFailedWithError(e.toString()), ok: false);
    } finally {
      if (mounted) setState(() => _busyId = null);
    }
  }

  Widget _statusChip(String status) {
    var bg = const Color(0xFFF1F5F9);
    var fg = const Color(0xFF475569);
    if (status == 'pending') {
      bg = const Color(0xFFFEF3C7);
      fg = const Color(0xFF92400E);
    } else if (status == 'active' || status == 'approved') {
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

  Widget _advanceCard(Map<String, dynamic> a, int? busyId) {
    final id = (a['id'] as num?)?.toInt() ?? 0;
    final busy = busyId == id;
    final status = a['status']?.toString() ?? '';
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
                      (a['employee_name']?.toString() ?? '').isNotEmpty
                          ? a['employee_name'].toString()
                          : AppLocalizations.of(context).employeeFallbackId('${a['employee_id'] ?? ''}'),
                      style: const TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w700),
                    ),
                    Text(
                      '${a['advance_no']?.toString() ?? ''}${(a['employee_code']?.toString() ?? '').isNotEmpty ? ' • ${a['employee_code']}' : ''}',
                      style: const TextStyle(
                          fontSize: 12, color: Colors.black54),
                    ),
                  ],
                ),
              ),
              _statusChip(status),
            ],
          ),
          const SizedBox(height: 6),
          Text(_money(a['amount']),
              style: const TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.w800,
                  color: Color(0xFF0B194C))),
          Text(
            AppLocalizations.of(context).advanceEmiLine(_money(a['emi_amount']), '${a['repay_months'] ?? 0}', '${a['interest_rate'] ?? 0}'),
            style: const TextStyle(fontSize: 12, color: Colors.black54),
          ),
          if ((a['reason']?.toString() ?? '').isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Text(a['reason'].toString(),
                  style: const TextStyle(fontSize: 12)),
            ),
          if (a['start_month'] != null && a['start_year'] != null)
            Text(AppLocalizations.of(context).advanceRecoveryFrom('${a['start_month']}', '${a['start_year']}'),
                style:
                    const TextStyle(fontSize: 12, color: Colors.black54)),
          Text(AppLocalizations.of(context).advanceRequestedOn(_shortDate(a['requested_at'])),
              style: const TextStyle(fontSize: 12, color: Colors.black54)),
          if (status == 'pending') ...[
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton(
                    onPressed: busy ? null : () => _decide(a, 'approve'),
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
                        : Text(AppLocalizations.of(context).approveLabel,
                            style: const TextStyle(color: Colors.white)),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton(
                    onPressed: busy ? null : () => _decide(a, 'reject'),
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
    final async = ref.watch(salaryAdvancesProvider(_status));
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(salaryAdvancesProvider(_status)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              AppLocalizations.of(context).salaryAdvancesTitle,
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              AppLocalizations.of(context).salaryAdvancesSubtitle,
              style: const TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: _advanceFilters(AppLocalizations.of(context)).entries
                  .map(
                    (e) => Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: ChoiceChip(
                        label: Text(e.value),
                        selected: _status == e.key,
                        selectedColor: AppTheme.primaryColor,
                        labelStyle: TextStyle(
                          color: _status == e.key
                              ? Colors.white
                              : Colors.black87,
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
              data: (data) {
                final advances =
                    (data['advances'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final summary = (data['summary'] as Map?) ?? const {};
                if (advances.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.savings_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(
                          AppLocalizations.of(context).noSalaryAdvancesForFilter,
                          style: const TextStyle(color: Colors.black54),
                        ),
                      ),
                    ],
                  );
                }
                return ListView.builder(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
                  itemCount: advances.length + 1,
                  itemBuilder: (context, i) {
                    if (i == 0) {
                      return Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: Text(
                          AppLocalizations.of(context).salaryAdvancesSummary(
                            '${summary['total'] ?? 0}',
                            _money(summary['pending_amount']),
                            _money(summary['active_amount']),
                          ),
                          style: const TextStyle(fontSize: 12, color: Colors.black54),
                        ),
                      );
                    }
                    return _advanceCard(advances[i - 1], _busyId);
                  },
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
                          ref.invalidate(salaryAdvancesProvider(_status)),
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

