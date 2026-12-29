import 'dart:async';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for Expense Reimbursement (web
/// /admin/expense-reimbursement): claims queue with status/search
/// filters, multi-level approval workflow, and the pay action.
/// Approve/reject run as the signed-in admin against their pending
/// workflow level (server refuses otherwise); pay is status-guarded
/// to approved and requires a payment reference.
final expenseClaimsProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
        (ref, key) async {
  final parts = key.split('|');
  final status = parts.isNotEmpty ? parts[0] : '';
  final search = parts.length > 1 ? parts.sublist(1).join('|') : '';
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get(
      '/admin/expense-claims?status=${Uri.encodeComponent(status)}&search=${Uri.encodeComponent(search)}');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Expense claims load nahi hui');
});

final expenseClaimDetailProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, int>(
        (ref, id) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/expense-claims/$id');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Claim detail load nahi hua');
});

const _claimFilters = <String, String>{
  '': 'All',
  'submitted': 'Submitted',
  'under_review': 'Under Review',
  'approved': 'Approved',
  'rejected': 'Rejected',
  'paid': 'Paid',
};

class ExpenseClaimsAdminPage extends ConsumerStatefulWidget {
  const ExpenseClaimsAdminPage({super.key});

  @override
  ConsumerState<ExpenseClaimsAdminPage> createState() =>
      _ExpenseClaimsAdminPageState();
}

class _ExpenseClaimsAdminPageState
    extends ConsumerState<ExpenseClaimsAdminPage> {
  String _status = '';
  String _query = '';
  final _searchController = TextEditingController();
  final _moneyFmt = NumberFormat('#,##0', 'en_IN');
  Timer? _debounce;

  @override
  void dispose() {
    _debounce?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  String get _key => '$_status|$_query';

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  String _money(dynamic v) {
    final n = (v is num) ? v.toDouble() : (double.tryParse('$v') ?? 0);
    return '₹${_moneyFmt.format(n)}';
  }

  void _onSearchChanged(String v) {
    _debounce?.cancel();
    final q = v.trim();
    _debounce = Timer(const Duration(milliseconds: 500), () {
      if (mounted) setState(() => _query = q);
    });
  }

  void _openDetail(int id) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _ExpenseClaimSheet(claimId: id),
    );
  }

  Widget _statusChip(String status) {
    var bg = const Color(0xFFF1F5F9);
    var fg = const Color(0xFF475569);
    if (status == 'submitted' || status == 'under_review') {
      bg = const Color(0xFFFEF3C7);
      fg = const Color(0xFF92400E);
    } else if (status == 'approved') {
      bg = const Color(0xFFEFF6FF);
      fg = const Color(0xFF1E40AF);
    } else if (status == 'paid') {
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

  Widget _claimCard(Map<String, dynamic> c) {
    final id = (c['id'] as num?)?.toInt() ?? 0;
    final status = c['status']?.toString() ?? '';
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: () => _openDetail(id),
        child: Padding(
          padding: const EdgeInsets.all(14),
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
                          c['employee_name']?.toString().isNotEmpty == true
                              ? c['employee_name'].toString()
                              : 'Employee #${c['employee_id']}',
                          style: const TextStyle(
                              fontSize: 15, fontWeight: FontWeight.w700),
                        ),
                        Text(
                          '${c['claim_number']?.toString() ?? ''} · ${c['category_name']?.toString() ?? ''} · ${_shortDate(c['claim_date'])}',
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
              Text(_money(c['total_amount']),
                  style: const TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.w800,
                      color: Color(0xFF0B194C))),
              if ((c['description']?.toString() ?? '').isNotEmpty)
                Text(c['description'].toString(),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 12)),
              const SizedBox(height: 4),
              Text(AppLocalizations.of(context).tapToViewItemsWorkflowActions,
                  style: const TextStyle(fontSize: 11, color: Color(0xFF0B194C))),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(expenseClaimsProvider(_key));
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(expenseClaimsProvider(_key)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              'Expense Reimbursement',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              'Employee expense claims. Approve/reject aapke pending approval level par chalta hai; pay sirf approved claim par.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: TextField(
              controller: _searchController,
              decoration: InputDecoration(
                hintText: AppLocalizations.of(context).searchClaimNumberOrDescription,
                prefixIcon: const Icon(Icons.search),
                border: const OutlineInputBorder(),
                isDense: true,
              ),
              onChanged: _onSearchChanged,
            ),
          ),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: _claimFilters.entries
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
                final claims =
                    (data['claims'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final stats = (data['stats'] as Map?) ?? const {};
                final approvedAmount =
                    (stats['total_approved_amount'] as num?)?.toDouble() ?? 0;
                if (claims.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.receipt_long_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      const Center(
                        child: Text(
                          'Is filter me koi expense claim nahi hai.',
                          style: TextStyle(color: Colors.black54),
                        ),
                      ),
                    ],
                  );
                }
                return ListView.builder(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
                  itemCount: claims.length + 1,
                  itemBuilder: (context, i) {
                    if (i == 0) {
                      return Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: Text(
                          'Total: ${stats['total'] ?? 0} · Approved+Paid: ${_money(approvedAmount)}',
                          style: const TextStyle(
                              fontSize: 12, color: Colors.black54),
                        ),
                      );
                    }
                    return _claimCard(claims[i - 1]);
                  },
                );
              },
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (e, _) => ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                children: [
                  const SizedBox(height: 80),
                  Center(child: Text(AppLocalizations.of(context).genericErrorWithDetails('$e'))),
                  const SizedBox(height: 12),
                  Center(
                    child: ElevatedButton(
                      onPressed: () =>
                          ref.invalidate(expenseClaimsProvider(_key)),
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

class _ExpenseClaimSheet extends ConsumerStatefulWidget {
  final int claimId;
  const _ExpenseClaimSheet({required this.claimId});

  @override
  ConsumerState<_ExpenseClaimSheet> createState() => _ExpenseClaimSheetState();
}

class _ExpenseClaimSheetState extends ConsumerState<_ExpenseClaimSheet> {
  bool _busy = false;
  final _moneyFmt = NumberFormat('#,##0', 'en_IN');

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  String _money(dynamic v) {
    final n = (v is num) ? v.toDouble() : (double.tryParse('$v') ?? 0);
    return '₹${_moneyFmt.format(n)}';
  }

  Widget _metaRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 120,
            child: Text(label,
                style: const TextStyle(fontSize: 12, color: Colors.black54)),
          ),
          Expanded(
            child: Text(value,
                style: const TextStyle(
                    fontSize: 13, fontWeight: FontWeight.w600)),
          ),
        ],
      ),
    );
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

  void _refresh() {
    ref.invalidate(expenseClaimDetailProvider(widget.claimId));
    ref.invalidate(expenseClaimsProvider);
  }

  Future<void> _decide(String decision) async {
    final commentsController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(decision == 'approve' ? 'Claim approve karein?' : 'Claim reject karein?'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(decision == 'approve'
                ? 'Aapka pending approval level approve hoga; next level ya final approval server decide karega.'
                : 'Claim rejected ho jayegi. Reason zaroori hai.'),
            const SizedBox(height: 12),
            TextField(
              controller: commentsController,
              maxLength: 500,
              decoration: InputDecoration(
                labelText: decision == 'approve' ? 'Comments (optional)' : 'Rejection reason *',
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
            onPressed: () {
              if (decision == 'reject' &&
                  commentsController.text.trim().isEmpty) {
                ScaffoldMessenger.of(dialogContext).showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.of(context).reasonRequired),
                    backgroundColor: Colors.red,
                  ),
                );
                return;
              }
              Navigator.of(dialogContext).pop(true);
            },
            style: ElevatedButton.styleFrom(
              backgroundColor:
                  decision == 'approve' ? const Color(0xFF15803D) : Colors.red,
            ),
            child: Text(decision == 'approve' ? 'Approve' : 'Reject',
                style: const TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      commentsController.dispose();
      return;
    }
    setState(() => _busy = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post(
          '/admin/expense-claims/${widget.claimId}/$decision',
          data: {'comments': commentsController.text.trim()});
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Done', ok: true);
        _refresh();
      } else {
        _snack(res['error']?.toString() ?? 'Action nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('Expense decision failed', e);
      _snack('Action nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busy = false);
      commentsController.dispose();
    }
  }

  Future<void> _payDialog() async {
    final refController = TextEditingController();
    var mode = 'bank_transfer';
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).markClaimPaidQuestion),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
                'Paisa system ke bahar transfer hota hai. Ye action sirf payment reference record karega aur claim paid mark karega.'),
            const SizedBox(height: 12),
            TextField(
              controller: refController,
              maxLength: 100,
              decoration: InputDecoration(
                labelText: AppLocalizations.of(context).paymentReferenceRequired,
                border: const OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 10),
            DropdownButtonFormField<String>(
              initialValue: mode,
              decoration: InputDecoration(
                labelText: AppLocalizations.of(context).paymentMode,
                border: const OutlineInputBorder(),
              ),
              items: const ['bank_transfer', 'cash', 'upi', 'wallet', 'other']
                  .map((m) => DropdownMenuItem<String>(
                      value: m,
                      child: Text(m.replaceAll('_', ' '))))
                  .toList(),
              onChanged: (v) {
                if (v != null) mode = v;
              },
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () {
              if (refController.text.trim().isEmpty) {
                ScaffoldMessenger.of(dialogContext).showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.of(context).paymentReferenceRequiredMsg),
                    backgroundColor: Colors.red,
                  ),
                );
                return;
              }
              Navigator.of(dialogContext).pop(true);
            },
            child: Text(AppLocalizations.of(context).markPaid),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      refController.dispose();
      return;
    }
    setState(() => _busy = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post(
          '/admin/expense-claims/${widget.claimId}/pay',
          data: {
            'payment_ref': refController.text.trim(),
            'payment_mode': mode,
          });
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Paid', ok: true);
        _refresh();
      } else {
        _snack(res['error']?.toString() ?? 'Pay nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('Expense pay failed', e);
      _snack('Pay nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busy = false);
      refController.dispose();
    }
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(expenseClaimDetailProvider(widget.claimId));
    return DraggableScrollableSheet(
      initialChildSize: 0.92,
      minChildSize: 0.5,
      maxChildSize: 0.95,
      expand: false,
      builder: (context, scrollController) {
        return Material(
          color: Theme.of(context).scaffoldBackgroundColor,
          child: async.when(
            data: (data) {
              final claim = Map<String, dynamic>.from(data['claim'] as Map);
              final items =
                  (data['items'] as List?)?.cast<Map<String, dynamic>>() ??
                      <Map<String, dynamic>>[];
              final workflow =
                  (data['workflow'] as List?)?.cast<Map<String, dynamic>>() ??
                      <Map<String, dynamic>>[];
              final status = claim['status']?.toString() ?? '';
              final canDecide = status == 'submitted' ||
                  status == 'under_review' ||
                  workflow.any((w) => w['status'] == 'pending');
              return ListView(
                controller: scrollController,
                padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
                children: [
                  Text(claim['claim_number']?.toString() ?? '',
                      style: const TextStyle(
                          fontSize: 18, fontWeight: FontWeight.w800)),
                  Text(
                    '${claim['employee_name']?.toString() ?? ''} · ${claim['category_name']?.toString() ?? ''} · ${statusLabel(AppLocalizations.of(context), status)}',
                    style: const TextStyle(fontSize: 12, color: Colors.black54),
                  ),
                  const SizedBox(height: 12),
                  _metaRow('Total', _money(claim['total_amount'])),
                  _metaRow('GST', _money(claim['gst_amount'])),
                  _metaRow('Claim Date', _shortDate(claim['claim_date'])),
                  _metaRow('Employee Email',
                      claim['employee_email']?.toString() ?? '-'),
                  if ((claim['description']?.toString() ?? '').isNotEmpty)
                    _metaRow('Description', claim['description'].toString()),
                  if ((claim['rejection_reason']?.toString() ?? '').isNotEmpty)
                    _metaRow('Rejected', claim['rejection_reason'].toString()),
                  if ((claim['payment_ref']?.toString() ?? '').isNotEmpty)
                    _metaRow('Payment Ref',
                        '${claim['payment_ref']} (${claim['payment_mode']})'),
                  const SizedBox(height: 12),
                  Text(AppLocalizations.of(context).itemsLabel,
                      style: const TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 6),
                  if (items.isEmpty)
                    Text(AppLocalizations.of(context).noLineItems,
                        style: const TextStyle(color: Colors.black54))
                  else
                    for (final it in items)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 6),
                        child: Row(
                          children: [
                            Expanded(
                              child: Text(
                                '${_shortDate(it['expense_date'])} · ${it['description']}',
                                style: const TextStyle(fontSize: 13),
                              ),
                            ),
                            Text(_money(it['amount']),
                                style: const TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w700)),
                          ],
                        ),
                      ),
                  const SizedBox(height: 12),
                  Text(AppLocalizations.of(context).approvalWorkflow,
                      style: const TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 6),
                  if (workflow.isEmpty)
                    Text(AppLocalizations.of(context).noWorkflowLevels,
                        style: const TextStyle(color: Colors.black54))
                  else
                    for (final w in workflow)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 6),
                        child: Row(
                          children: [
                            Expanded(
                              child: Text(
                                'L${w['level']} · ${w['approver_name']}${(w['approver_role']?.toString() ?? '').isNotEmpty ? ' (${w['approver_role']})' : ''}',
                                style: const TextStyle(fontSize: 13),
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                  horizontal: 8, vertical: 2),
                              decoration: BoxDecoration(
                                color: w['status'] == 'approved'
                                    ? const Color(0xFFDCFCE7)
                                    : (w['status'] == 'rejected'
                                        ? const Color(0xFFFEE2E2)
                                        : const Color(0xFFFEF3C7)),
                                borderRadius: BorderRadius.circular(16),
                              ),
                              child: Text(
                                w['status']?.toString() ?? '',
                                style: const TextStyle(
                                    fontSize: 10,
                                    fontWeight: FontWeight.w700),
                              ),
                            ),
                          ],
                        ),
                      ),
                  const SizedBox(height: 16),
                  if (canDecide)
                    Row(
                      children: [
                        Expanded(
                          child: ElevatedButton(
                            onPressed: _busy ? null : () => _decide('approve'),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFF15803D),
                              padding: const EdgeInsets.symmetric(vertical: 10),
                            ),
                            child: Text(AppLocalizations.of(context).approveLabel,
                                style: const TextStyle(color: Colors.white)),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: OutlinedButton(
                            onPressed: _busy ? null : () => _decide('reject'),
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
                  if (status == 'approved') ...[
                    const SizedBox(height: 10),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        onPressed: _busy ? null : _payDialog,
                        icon: const Icon(Icons.payments_outlined, size: 18),
                        label: Text(AppLocalizations.of(context).markPaid),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF111827),
                          padding: const EdgeInsets.symmetric(vertical: 10),
                        ),
                      ),
                    ),
                  ],
                ],
              );
            },
            loading: () => const Center(child: CircularProgressIndicator()),
            error: (e, _) => ListView(
              controller: scrollController,
              children: [
                const SizedBox(height: 80),
                Center(child: Text(AppLocalizations.of(context).genericErrorWithDetails('$e'))),
              ],
            ),
          ),
        );
      },
    );
  }
}

