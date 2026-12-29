import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for Possession Handover - phase 1 (web
/// /admin/possession): handover list, booking detail, checklist and
/// defect report/assign/resolve. Schedule/handover actions stay on the
/// web desk in v1: they send REAL customer notifications and handover
/// has the no-dues money gate.
final possessionsProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
        (ref, key) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/possessions${key.isEmpty ? '' : '?status=${Uri.encodeComponent(key)}'}');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Possessions load nahi hue');
});

final possessionDetailProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, int>(
        (ref, id) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/possessions/$id');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Possession detail load nahi hua');
});

const _possessionFilters = <String, String>{
  '': 'All',
  'not_due': 'Not Due',
  'ready': 'Ready',
  'scheduled': 'Scheduled',
  'handed_over': 'Handed Over',
  'delayed': 'Delayed',
};

class PossessionAdminPage extends ConsumerStatefulWidget {
  const PossessionAdminPage({super.key});

  @override
  ConsumerState<PossessionAdminPage> createState() =>
      _PossessionAdminPageState();
}

class _PossessionAdminPageState extends ConsumerState<PossessionAdminPage> {
  String _status = '';
  final _moneyFmt = NumberFormat('#,##0', 'en_IN');

  String _money(dynamic v) {
    final n = (v is num) ? v.toDouble() : (double.tryParse('$v') ?? 0);
    return '₹${_moneyFmt.format(n)}';
  }

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  void _openDetail(int id) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _PossessionSheet(bookingId: id),
    );
  }

  Widget _statusChip(String status) {
    var bg = const Color(0xFFFEF3C7);
    var fg = const Color(0xFF92400E);
    if (status == 'handed_over') {
      bg = const Color(0xFFDCFCE7);
      fg = const Color(0xFF166534);
    } else if (status == 'ready' || status == 'scheduled') {
      bg = const Color(0xFFEFF6FF);
      fg = const Color(0xFF1E40AF);
    } else if (status == 'delayed') {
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

  Widget _card(Map<String, dynamic> b) {
    final outstanding = (b['outstanding'] as num?)?.toDouble() ??
        ((b['total_amount'] as num? ?? 0) - (b['amount_paid'] as num? ?? 0));
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: () => _openDetail((b['id'] as num?)?.toInt() ?? 0),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Text(b['booking_number']?.toString() ?? '',
                        style: const TextStyle(
                            fontSize: 15, fontWeight: FontWeight.w700)),
                  ),
                  _statusChip(b['possession_status']?.toString() ?? ''),
                ],
              ),
              const SizedBox(height: 2),
              Text(
                '${b['customer_name']?.toString() ?? ''} · ${b['colony_name']?.toString() ?? b['property_title']?.toString() ?? ''}${(b['plot_number']?.toString() ?? '').isNotEmpty ? ' · Plot ${b['plot_number']}' : ''}',
                style: const TextStyle(fontSize: 12, color: Colors.black54),
              ),
              const SizedBox(height: 4),
              Text(
                'Paid ${_money(b['amount_paid'])} / ${_money(b['total_amount'])}${outstanding > 0 ? ' · Due ${_money(outstanding)}' : ''}',
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: outstanding > 0
                      ? const Color(0xFF991B1B)
                      : const Color(0xFF166534),
                ),
              ),
              if ((b['possession_date']?.toString() ?? '').isNotEmpty)
                Text(AppLocalizations.of(context).possessionDateWithValue(_shortDate(b['possession_date'])),
                    style: const TextStyle(fontSize: 12, color: Colors.black54)),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(possessionsProvider(_status));
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(possessionsProvider(_status)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              'Possession Handover',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              'Registered bookings ka handover desk: checklist aur defects manage karein. Schedule/handover web desk par (customer notification + no-dues gate).',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: _possessionFilters.entries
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
                final list =
                    (data['bookings'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final counts = (data['status_counts'] as Map?) ?? const {};
                if (list.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: const [
                      SizedBox(height: 80),
                      Icon(Icons.key_outlined,
                          size: 56, color: Colors.black38),
                      SizedBox(height: 12),
                      Center(
                        child: Text(
                            'Is filter me koi possession booking nahi hai.',
                            style: TextStyle(color: Colors.black54)),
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
                      return Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: Text(
                          'Ready: ${counts['ready'] ?? 0} · Scheduled: ${counts['scheduled'] ?? 0} · Handed over: ${counts['handed_over'] ?? 0}',
                          style: const TextStyle(
                              fontSize: 12, color: Colors.black54),
                        ),
                      );
                    }
                    return _card(list[i - 1]);
                  },
                );
              },
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (e, _) => ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                children: [
                  const SizedBox(height: 80),
                  Center(child: Text(AppLocalizations.of(context).genericErrorWithDetails('$e'))),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _PossessionSheet extends ConsumerStatefulWidget {
  final int bookingId;
  const _PossessionSheet({required this.bookingId});

  @override
  ConsumerState<_PossessionSheet> createState() => _PossessionSheetState();
}

class _PossessionSheetState extends ConsumerState<_PossessionSheet> {
  bool _busy = false;
  final _moneyFmt = NumberFormat('#,##0', 'en_IN');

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

  Future<void> _post(String path, Map<String, dynamic> data,
      String successFallback) async {
    setState(() => _busy = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post(path, data: data);
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? successFallback, ok: true);
        ref.invalidate(possessionDetailProvider(widget.bookingId));
        ref.invalidate(possessionsProvider);
      } else {
        _snack(res['error']?.toString() ?? 'Action nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('Possession action failed', e);
      _snack('Action nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _addChecklistItem() async {
    final controller = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).addChecklistItem),
        content: TextField(
          controller: controller,
          maxLength: 255,
          decoration: InputDecoration(
            labelText: AppLocalizations.of(context).itemNameRequired,
            border: const OutlineInputBorder(),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () {
              if (controller.text.trim().isEmpty) return;
              Navigator.of(dialogContext).pop(true);
            },
            child: Text(AppLocalizations.of(context).addLabel),
          ),
        ],
      ),
    );
    if (ok == true && mounted) {
      await _post('/admin/possessions/${widget.bookingId}/checklist/add',
          {'item_name': controller.text.trim()}, 'Item added');
    }
    controller.dispose();
  }

  Future<void> _reportDefect() async {
    final descController = TextEditingController();
    final typeController = TextEditingController();
    var priority = 'medium';
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).reportDefect),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              TextField(
                controller: typeController,
                maxLength: 100,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).defectTypeExample,
                  border: const OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: descController,
                minLines: 2,
                maxLines: 4,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).descriptionRequired,
                  border: const OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 8),
              DropdownButtonFormField<String>(
                initialValue: priority,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).priorityLabel,
                  border: const OutlineInputBorder(),
                ),
                items: const ['low', 'medium', 'high', 'critical']
                    .map((p) => DropdownMenuItem<String>(
                        value: p, child: Text(p.toUpperCase())))
                    .toList(),
                onChanged: (v) {
                  if (v != null) priority = v;
                },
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
            onPressed: () {
              if (descController.text.trim().isEmpty) return;
              Navigator.of(dialogContext).pop(true);
            },
            child: Text(AppLocalizations.of(context).reportLabel),
          ),
        ],
      ),
    );
    if (ok == true && mounted) {
      await _post('/admin/possessions/${widget.bookingId}/defects/report', {
        'defect_type': typeController.text.trim(),
        'description': descController.text.trim(),
        'priority': priority,
      }, 'Defect reported');
    }
    descController.dispose();
    typeController.dispose();
  }

  Future<void> _assignDefect(int defectId, List<Map<String, dynamic>> vendors) async {
    final picked = await showDialog<int>(
      context: context,
      builder: (dialogContext) => SimpleDialog(
        title: Text(AppLocalizations.of(context).assignVendor),
        children: [
          for (final v in vendors)
            SimpleDialogOption(
              onPressed: () =>
                  Navigator.of(dialogContext).pop((v['id'] as num?)?.toInt()),
              child: Text('${v['vendor_name']} (${v['vendor_type']})',
                  overflow: TextOverflow.ellipsis),
            ),
        ],
      ),
    );
    if (picked != null && mounted) {
      await _post('/admin/defects/$defectId/assign', {'vendor_id': picked},
          'Contractor assigned');
    }
  }

  Future<void> _resolveDefect(int defectId) async {
    final controller = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).resolveDefect),
        content: TextField(
          controller: controller,
          minLines: 2,
          maxLines: 4,
          decoration: InputDecoration(
            labelText: AppLocalizations.of(context).resolutionNotesRequired,
            border: const OutlineInputBorder(),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () {
              if (controller.text.trim().isEmpty) return;
              Navigator.of(dialogContext).pop(true);
            },
            child: Text(AppLocalizations.of(context).resolveLabel),
          ),
        ],
      ),
    );
    if (ok == true && mounted) {
      await _post('/admin/defects/$defectId/resolve',
          {'resolution_notes': controller.text.trim()}, 'Defect resolved');
    }
    controller.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(possessionDetailProvider(widget.bookingId));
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
              final b = Map<String, dynamic>.from(data['booking'] as Map);
              final checklist =
                  (data['checklist'] as List?)?.cast<Map<String, dynamic>>() ??
                      <Map<String, dynamic>>[];
              final defects =
                  (data['defects'] as List?)?.cast<Map<String, dynamic>>() ??
                      <Map<String, dynamic>>[];
              final vendors =
                  (data['vendors'] as List?)?.cast<Map<String, dynamic>>() ??
                      <Map<String, dynamic>>[];
              final outstanding = (b['outstanding'] as num?)?.toDouble() ?? 0;
              final doneCount =
                  checklist.where((c) => c['is_completed'] == true).length;
              return ListView(
                controller: scrollController,
                padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
                children: [
                  Text(AppLocalizations.of(context).bookingLabelWithValue('${b['booking_number'] ?? widget.bookingId}'),
                      style: const TextStyle(
                          fontSize: 18, fontWeight: FontWeight.w800)),
                  Text(
                    '${b['possession_status']?.toString().replaceAll('_', ' ').toUpperCase() ?? ''} · ${b['registry_status']?.toString() ?? ''}',
                    style: const TextStyle(fontSize: 12, color: Colors.black54),
                  ),
                  const SizedBox(height: 12),
                  _metaRow('Customer', b['customer_name']?.toString() ?? '-'),
                  _metaRow('Phone', b['customer_phone']?.toString() ?? '-'),
                  _metaRow(
                      'Unit',
                      '${b['colony_name']?.toString() ?? ''}${(b['plot_number']?.toString() ?? '').isNotEmpty ? ' · Plot ${b['plot_number']}' : ''}${(b['property_title']?.toString() ?? '').isNotEmpty ? ' · ${b['property_title']}' : ''}'),
                  _metaRow('Paid',
                      '${_money(b['amount_paid'])} / ${_money(b['total_amount'])}'),
                  _metaRow('Outstanding', _money(outstanding)),
                  if ((b['possession_date']?.toString() ?? '').isNotEmpty)
                    _metaRow('Possession date',
                        b['possession_date'].toString().split(' ').first),
                  if ((b['possession_letter_number']?.toString() ?? '').isNotEmpty)
                    _metaRow('Letter', b['possession_letter_number'].toString()),
                  if ((b['defect_liability_end_date']?.toString() ?? '')
                      .isNotEmpty)
                    _metaRow('Defect liability end',
                        b['defect_liability_end_date'].toString().split(' ').first),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                            'Checklist ($doneCount/${checklist.length})',
                            style: const TextStyle(
                                fontSize: 15, fontWeight: FontWeight.w800)),
                      ),
                      TextButton.icon(
                        onPressed: _busy ? null : _addChecklistItem,
                        icon: const Icon(Icons.add, size: 16),
                        label: Text(AppLocalizations.of(context).addLabel),
                      ),
                    ],
                  ),
                  if (checklist.isEmpty)
                    Text(AppLocalizations.of(context).noChecklistItems,
                        style: const TextStyle(color: Colors.black54))
                  else
                    for (final item in checklist)
                      CheckboxListTile(
                        contentPadding: EdgeInsets.zero,
                        value: item['is_completed'] == true,
                        title: Text(item['item_name']?.toString() ?? '',
                            style: const TextStyle(fontSize: 13)),
                        onChanged: _busy
                            ? null
                            : (_) => _post(
                                  '/admin/possessions/${widget.bookingId}/checklist/complete',
                                  {
                                    'item_id':
                                        (item['id'] as num?)?.toInt() ?? 0,
                                    'is_completed':
                                        item['is_completed'] != true,
                                  },
                                  AppLocalizations.of(context).checklistUpdated,
                                ),
                      ),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      Expanded(
                        child: Text(AppLocalizations.of(context).defectsCountLabel('${defects.length}'),
                            style: const TextStyle(
                                fontSize: 15, fontWeight: FontWeight.w800)),
                      ),
                      TextButton.icon(
                        onPressed: _busy ? null : _reportDefect,
                        icon: const Icon(Icons.bug_report_outlined, size: 16),
                        label: Text(AppLocalizations.of(context).reportLabel),
                      ),
                    ],
                  ),
                  if (defects.isEmpty)
                    Text(AppLocalizations.of(context).noDefectsReported,
                        style: const TextStyle(color: Colors.black54))
                  else
                    for (final def in defects)
                      Container(
                        margin: const EdgeInsets.only(bottom: 10),
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: Theme.of(context).cardColor,
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(
                              color: Theme.of(context).dividerColor),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    '${def['defect_type']?.toString().isNotEmpty == true ? def['defect_type'] : 'Defect'} #${def['id']} · ${def['priority']}',
                                    style: const TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w700),
                                  ),
                                ),
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                      horizontal: 8, vertical: 2),
                                  decoration: BoxDecoration(
                                    color: def['status'] == 'resolved'
                                        ? const Color(0xFFDCFCE7)
                                        : const Color(0xFFFEF3C7),
                                    borderRadius: BorderRadius.circular(16),
                                  ),
                                  child: Text(
                                      def['status']?.toString() ?? '',
                                      style: const TextStyle(
                                          fontSize: 10,
                                          fontWeight: FontWeight.w700)),
                                ),
                              ],
                            ),
                            const SizedBox(height: 2),
                            Text(def['description']?.toString() ?? '',
                                style: const TextStyle(fontSize: 12)),
                            if (def['status'] != 'resolved')
                              Row(
                                children: [
                                  TextButton(
                                    onPressed: _busy
                                        ? null
                                        : () => _assignDefect(
                                            (def['id'] as num?)?.toInt() ?? 0,
                                            vendors),
                                    child: Text(AppLocalizations.of(context).assignVendor),
                                  ),
                                  TextButton(
                                    onPressed: _busy
                                        ? null
                                        : () => _resolveDefect(
                                            (def['id'] as num?)?.toInt() ?? 0),
                                    child: Text(AppLocalizations.of(context).resolveLabel),
                                  ),
                                ],
                              ),
                          ],
                        ),
                      ),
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

