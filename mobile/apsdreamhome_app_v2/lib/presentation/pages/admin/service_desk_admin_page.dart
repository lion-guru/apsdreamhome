import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for the service-enquiry family (rental, moving,
/// insurance, smart-home, renovation, media) - six web admin pages with
/// an identical index+update shape. Each service mirrors its own web
/// controller: status whitelist, transition map, tenant scope, CAS
/// update; vendor assignment where the service has one.
final serviceDeskProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
        (ref, service) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/service-desks/$service');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Service desk load nahi hui');
});

const _serviceDesks = <String, String>{
  'rental': 'Rental Enquiries',
  'moving': 'Moving Requests',
  'insurance': 'Insurance Claims',
  'smart-home': 'Smart Home',
  'renovation': 'Renovation',
  'media': 'Media Bookings',
};

class ServiceDeskAdminPage extends ConsumerStatefulWidget {
  const ServiceDeskAdminPage({super.key, this.initialService = 'rental'});

  final String initialService;

  @override
  ConsumerState<ServiceDeskAdminPage> createState() =>
      _ServiceDeskAdminPageState();
}

class _ServiceDeskAdminPageState extends ConsumerState<ServiceDeskAdminPage> {
  late String _service = widget.initialService;
  int? _busyId;

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  String _money(dynamic v) {
    final n = (v is num) ? v.toDouble() : (double.tryParse('$v') ?? 0);
    if (n == 0) return '';
    return '₹${n.toStringAsFixed(0)}';
  }

  String _summary(Map<String, dynamic> r) {
    final parts = <String>[];
    void add(dynamic v) {
      final s = v?.toString() ?? '';
      if (s.isNotEmpty) parts.add(s);
    }

    if ((r['city']?.toString() ?? '').isNotEmpty ||
        (r['property_type']?.toString() ?? '').isNotEmpty) {
      add(r['city']);
      add(r['property_type']);
      final budget = _money(r['budget_monthly']);
      if (budget.isNotEmpty) parts.add('$budget/mo');
      add(r['preferred_from'] != null ? _shortDate(r['preferred_from']) : '');
    }
    if ((r['from_city']?.toString() ?? '').isNotEmpty ||
        (r['to_city']?.toString() ?? '').isNotEmpty) {
      add('${r['from_city'] ?? '?'} → ${r['to_city'] ?? '?'}');
      add(r['move_date'] != null ? _shortDate(r['move_date']) : '');
      final budget = _money(r['budget']);
      if (budget.isNotEmpty) parts.add(budget);
    }
    if ((r['claim_type']?.toString() ?? '').isNotEmpty) {
      add(r['claim_type']);
      final loss = _money(r['estimated_loss']);
      if (loss.isNotEmpty) parts.add('Loss $loss');
      add(r['policy_number']);
    }
    if ((r['device_name']?.toString() ?? '').isNotEmpty) {
      add(r['device_name']);
      add(r['preferred_date'] != null ? _shortDate(r['preferred_date']) : '');
    }
    if ((r['scope']?.toString() ?? '').isNotEmpty) {
      add(r['scope']);
      add(r['budget_range']);
    }
    if ((r['service_type']?.toString() ?? '').isNotEmpty) {
      add(r['service_type']);
      add(r['location_text']);
      add(r['preferred_date'] != null ? _shortDate(r['preferred_date']) : '');
    }
    return parts.join(' · ');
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

  Future<void> _update(Map<String, dynamic> r,
      List<Map<String, dynamic>> vendors) async {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final next = (r['next_statuses'] as List?)?.cast<String>() ?? const <String>[];
    if (next.isEmpty) {
      _snack('Terminal status - koi transition nahi.', ok: false);
      return;
    }
    String selected = next.first;
    int? vendorId = vendors.isNotEmpty
        ? int.tryParse('${r['assigned_vendor_id'] ?? ''}')
        : null;
    final notesController =
        TextEditingController(text: r['admin_notes']?.toString() ?? '');
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).updateRequest),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(AppLocalizations.of(context).currentStatus('${r['status']}')),
              const SizedBox(height: 8),
              StatefulBuilder(
                builder: (context, setDialogState) => Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: next
                      .map((s) => ChoiceChip(
                            label: Text(s.replaceAll('_', ' ')),
                            selected: selected == s,
                            onSelected: (_) =>
                                setDialogState(() => selected = s),
                          ))
                      .toList(),
                ),
              ),
              if (vendors.isNotEmpty) ...[
                const SizedBox(height: 12),
                DropdownButtonFormField<int?>(
                  initialValue: vendorId,
                  decoration: InputDecoration(
                    labelText: AppLocalizations.of(context).assignVendor,
                    border: const OutlineInputBorder(),
                  ),
                  items: [
                    DropdownMenuItem<int?>(
                        value: null, child: Text(AppLocalizations.of(context).noVendor)),
                    for (final v in vendors)
                      DropdownMenuItem<int?>(
                        value: (v['id'] as num?)?.toInt(),
                        child: Text(
                          '${v['vendor_name']} (${v['vendor_type']})',
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                  ],
                  onChanged: (v) => vendorId = v,
                ),
              ],
              const SizedBox(height: 12),
              TextField(
                controller: notesController,
                maxLength: 1000,
                minLines: 2,
                maxLines: 4,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).adminNotesInternal,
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
      notesController.dispose();
      return;
    }
    setState(() => _busyId = id);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res =
          await api.post('/admin/service-desks/$_service/$id/update', data: {
        'status': selected,
        'admin_notes': notesController.text.trim(),
        if (vendors.isNotEmpty) 'assigned_vendor_id': vendorId,
      });
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Updated', ok: true);
        ref.invalidate(serviceDeskProvider(_service));
      } else {
        _snack(res['error']?.toString() ?? 'Update nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('Service desk update failed', e);
      _snack('Update nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busyId = null);
      notesController.dispose();
    }
  }

  Widget _statusChip(String status) {
    var bg = const Color(0xFFFEF3C7);
    var fg = const Color(0xFF92400E);
    if (['completed', 'closed', 'approved', 'matched'].contains(status)) {
      bg = const Color(0xFFDCFCE7);
      fg = const Color(0xFF166534);
    } else if (['cancelled', 'rejected'].contains(status)) {
      bg = const Color(0xFFFEE2E2);
      fg = const Color(0xFF991B1B);
    } else if (['confirmed', 'assigned', 'contacted', 'under_review'].contains(status)) {
      bg = const Color(0xFFEFF6FF);
      fg = const Color(0xFF1E40AF);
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

  Widget _card(Map<String, dynamic> r,
      List<Map<String, dynamic>> vendors, int? busyId) {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final busy = busyId == id;
    final status = r['status']?.toString() ?? '';
    final notes = r['admin_notes']?.toString() ?? '';
    final message = (r['notes']?.toString() ?? '').isNotEmpty
        ? r['notes'].toString()
        : (r['description']?.toString() ?? '');
    final vendor = r['assigned_vendor_name']?.toString() ?? '';
    final summary = _summary(r);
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
                child: Text(
                  '${r['customer_name']?.toString().isNotEmpty == true ? r['customer_name'] : 'Customer'} · #$id',
                  style: const TextStyle(
                      fontSize: 15, fontWeight: FontWeight.w700),
                ),
              ),
              _statusChip(status),
            ],
          ),
          if ((r['customer_phone']?.toString() ?? '').isNotEmpty)
            Text(r['customer_phone'].toString(),
                style: const TextStyle(fontSize: 12, color: Colors.black54)),
          if (summary.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(summary,
                style: const TextStyle(
                    fontSize: 13, fontWeight: FontWeight.w600)),
          ],
          if (message.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Text(message,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 12)),
            ),
          if (vendor.isNotEmpty)
            Text(AppLocalizations.of(context).vendorPrefix(vendor),
                style: const TextStyle(fontSize: 12, color: Colors.black54)),
          if (notes.isNotEmpty)
            Text(AppLocalizations.of(context).notesPrefix(notes),
                style: const TextStyle(fontSize: 12, color: Colors.black54)),
          Text(AppLocalizations.of(context).createdPrefix(_shortDate(r['created_at'])),
              style: const TextStyle(fontSize: 12, color: Colors.black54)),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton(
              onPressed: busy ? null : () => _update(r, vendors),
              child: busy
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : Text(
                      ((r['next_statuses'] as List?)?.isEmpty ?? true)
                          ? 'Terminal status'
                          : 'Update (${((r['next_statuses'] as List?) ?? const []).map((s) => s.toString().replaceAll('_', ' ')).join(' / ')})'),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(serviceDeskProvider(_service));
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(serviceDeskProvider(_service)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              'Service Enquiries',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 8),
            child: Text(
              'Service desk queue: status transitions web ke same rules se enforce hoti hain.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: _serviceDesks.entries
                  .map((e) => Padding(
                        padding: const EdgeInsets.only(right: 8),
                        child: ChoiceChip(
                          label: Text(e.value),
                          selected: _service == e.key,
                          selectedColor: AppTheme.primaryColor,
                          labelStyle: TextStyle(
                            color: _service == e.key
                                ? Colors.white
                                : Colors.black87,
                            fontWeight: FontWeight.w600,
                          ),
                          onSelected: (_) =>
                              setState(() => _service = e.key),
                        ),
                      ))
                  .toList(),
            ),
          ),
          Expanded(
            child: async.when(
              data: (data) {
                final rows =
                    (data['rows'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final vendors =
                    (data['vendors'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                if (rows.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.assignment_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(
                          '${data['label'] ?? ''}: koi request nahi hai.',
                          style: const TextStyle(color: Colors.black54),
                        ),
                      ),
                    ],
                  );
                }
                return ListView.builder(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
                  itemCount: rows.length,
                  itemBuilder: (context, i) =>
                      _card(rows[i], vendors, _busyId),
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
                          ref.invalidate(serviceDeskProvider(_service)),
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

