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

/// Mobile admin desk for Agreements (web /admin/agreements): list with
/// status/type/search filters and a status update (stamp duty,
/// registration fee, notes). pending_signature / signed transitions also
/// email the customer - the server response says so and the confirm
/// dialog warns before those two.
final agreementsProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
        (ref, key) async {
  final parts = key.split('|');
  final status = parts.isNotEmpty ? parts[0] : '';
  final search = parts.length > 1 ? parts.sublist(1).join('|') : '';
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get(
      '/admin/agreements?status=${Uri.encodeComponent(status)}&search=${Uri.encodeComponent(search)}');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Agreements load nahi hue');
});

const _agreementStatuses = <String, String>{
  '': 'All',
  'draft': 'Draft',
  'pending_signature': 'Pending Signature',
  'signed': 'Signed',
  'registered': 'Registered',
  'cancelled': 'Cancelled',
  'expired': 'Expired',
};

class AgreementsAdminPage extends ConsumerStatefulWidget {
  const AgreementsAdminPage({super.key});

  @override
  ConsumerState<AgreementsAdminPage> createState() =>
      _AgreementsAdminPageState();
}

class _AgreementsAdminPageState extends ConsumerState<AgreementsAdminPage> {
  String _status = '';
  String _query = '';
  int? _busyId;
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

  Future<void> _update(Map<String, dynamic> a) async {
    final id = (a['id'] as num?)?.toInt() ?? 0;
    var selected = a['status']?.toString() ?? 'draft';
    final stampController = TextEditingController(
        text: (a['stamp_duty_amount'] as num?)?.toString() ?? '');
    final feeController = TextEditingController(
        text: (a['registration_fee'] as num?)?.toString() ?? '');
    final notesController =
        TextEditingController(text: a['admin_notes']?.toString() ?? a['notes']?.toString() ?? '');
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).agreementUpdate),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('${a['agreement_number'] ?? ''} · ${a['party_b_name'] ?? ''}',
                  style: const TextStyle(fontWeight: FontWeight.w600)),
              const SizedBox(height: 8),
              StatefulBuilder(
                builder: (context, setDialogState) => Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: _agreementStatuses.entries
                          .where((e) => e.key.isNotEmpty)
                          .map((e) => ChoiceChip(
                                label: Text(e.value),
                                selected: selected == e.key,
                                onSelected: (_) => setDialogState(
                                    () => selected = e.key),
                              ))
                          .toList(),
                    ),
                    if (selected == 'pending_signature' || selected == 'signed')
                      Padding(
                        padding: const EdgeInsets.only(top: 8),
                        child: Text(
                          'Note: is status par customer ko email jayegi (agar customer record hai).',
                          style: TextStyle(
                              fontSize: 11,
                              color: Colors.orange.shade900,
                              fontWeight: FontWeight.w600),
                        ),
                      ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: stampController,
                      keyboardType: const TextInputType.numberWithOptions(decimal: true),
                      decoration: InputDecoration(
                        labelText: AppLocalizations.of(context).stampDutyRupees,
                        border: const OutlineInputBorder(),
                        isDense: true,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: TextField(
                      controller: feeController,
                      keyboardType: const TextInputType.numberWithOptions(decimal: true),
                      decoration: InputDecoration(
                        labelText: AppLocalizations.of(context).regFeeRupees,
                        border: const OutlineInputBorder(),
                        isDense: true,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              TextField(
                controller: notesController,
                minLines: 2,
                maxLines: 4,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).notesInternal,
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
            child: Text(AppLocalizations.of(context).saveLabel),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      stampController.dispose();
      feeController.dispose();
      notesController.dispose();
      return;
    }
    setState(() => _busyId = id);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post('/admin/agreements/$id/status', data: {
        'status': selected,
        'stamp_duty_amount': stampController.text.trim(),
        'registration_fee': feeController.text.trim(),
        'notes': notesController.text.trim(),
      });
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Updated', ok: true);
        ref.invalidate(agreementsProvider(_key));
      } else {
        _snack(res['error']?.toString() ?? 'Update nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('Agreement status failed', e);
      _snack('Update nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busyId = null);
      stampController.dispose();
      feeController.dispose();
      notesController.dispose();
    }
  }

  Widget _statusChip(String status) {
    var bg = const Color(0xFFF1F5F9);
    var fg = const Color(0xFF475569);
    if (status == 'signed' || status == 'registered') {
      bg = const Color(0xFFDCFCE7);
      fg = const Color(0xFF166534);
    } else if (status == 'pending_signature') {
      bg = const Color(0xFFFEF3C7);
      fg = const Color(0xFF92400E);
    } else if (status == 'cancelled' || status == 'expired') {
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

  Widget _card(Map<String, dynamic> a, int? busyId) {
    final id = (a['id'] as num?)?.toInt() ?? 0;
    final busy = busyId == id;
    final status = a['status']?.toString() ?? '';
    final notes = a['notes']?.toString() ?? '';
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
                child: Text(a['agreement_number']?.toString() ?? '',
                    style: const TextStyle(
                        fontSize: 15, fontWeight: FontWeight.w700)),
              ),
              _statusChip(status),
            ],
          ),
          const SizedBox(height: 2),
          Text(
            '${a['agreement_type']?.toString() ?? ''} · ${a['party_b_name']?.toString() ?? ''} · ${_shortDate(a['agreement_date'] ?? a['created_at'])}',
            style: const TextStyle(fontSize: 12, color: Colors.black54),
          ),
          Text(
            '${_money(a['total_value'])}${(a['colony_name']?.toString() ?? '').isNotEmpty ? ' · ${a['colony_name']}${(a['plot_number']?.toString() ?? '').isNotEmpty ? ' · Plot ${a['plot_number']}' : ''}' : ''}',
            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
          ),
          if (notes.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Text(notes,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 12)),
            ),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton(
              onPressed: busy ? null : () => _update(a),
              child: busy
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : Text(AppLocalizations.of(context).updateStatus),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(agreementsProvider(_key));
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(agreementsProvider(_key)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              'Agreements',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              'Sale/booking agreements ka status desk. Pending-signature aur signed transitions customer ko email bhi bhejte hain.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: TextField(
              controller: _searchController,
              decoration: InputDecoration(
                hintText: AppLocalizations.of(context).searchAgreementHint,
                prefixIcon: const Icon(Icons.search),
                border: const OutlineInputBorder(),
                isDense: true,
              ),
              onChanged: (v) {
                _debounce?.cancel();
                _debounce = Timer(const Duration(milliseconds: 500), () {
                  if (mounted) setState(() => _query = v.trim());
                });
              },
            ),
          ),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: _agreementStatuses.entries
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
                final list = (data['agreements'] as List?)
                        ?.cast<Map<String, dynamic>>() ??
                    <Map<String, dynamic>>[];
                if (list.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.description_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(AppLocalizations.of(context).noAgreementInFilter,
                            style: const TextStyle(color: Colors.black54)),
                      ),
                    ],
                  );
                }
                return ListView.builder(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
                  itemCount: list.length + 1,
                  itemBuilder: (context, i) {
                    if (i == 0) {
                      final byStatus = (data['by_status'] as Map?) ?? const {};
                      final line = byStatus.entries
                          .map((e) =>
                              '${e.key.toString().replaceAll('_', ' ')}: ${e.value}')
                          .join(' · ');
                      return Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: Text(
                          'Total: ${data['total'] ?? 0}${line.isNotEmpty ? ' · $line' : ''}',
                          style: const TextStyle(
                              fontSize: 11, color: Colors.black54),
                        ),
                      );
                    }
                    return _card(list[i - 1], _busyId);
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
                          ref.invalidate(agreementsProvider(_key)),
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

