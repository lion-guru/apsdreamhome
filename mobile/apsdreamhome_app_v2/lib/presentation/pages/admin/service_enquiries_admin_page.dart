import 'dart:async';
import '../../../core/localization/app_localizations.dart';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for Service Enquiries (web /admin/services over
/// service_interests): list with status/service filters and the
/// status+notes update. The status enum is whitelisted server-side.
final serviceInterestsProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
        (ref, key) async {
  final parts = key.split('|');
  final status = parts.isNotEmpty ? parts[0] : '';
  final serviceType = parts.length > 1 ? parts[1] : '';
  final search = parts.length > 2 ? parts.sublist(2).join('|') : '';
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get(
      '/admin/service-interests?status=${Uri.encodeComponent(status)}&service_type=${Uri.encodeComponent(serviceType)}&search=${Uri.encodeComponent(search)}');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Service enquiries load nahi hui');
});

const _siStatusKeys = <String>['', 'pending', 'contacted', 'in_progress', 'completed', 'cancelled'];

class ServiceEnquiriesAdminPage extends ConsumerStatefulWidget {
  const ServiceEnquiriesAdminPage({super.key});

  @override
  ConsumerState<ServiceEnquiriesAdminPage> createState() =>
      _ServiceEnquiriesAdminPageState();
}

class _ServiceEnquiriesAdminPageState
    extends ConsumerState<ServiceEnquiriesAdminPage> {
  String _status = '';
  String _query = '';
  int? _busyId;

  String _statusLabel(BuildContext context, String key) {
    final l = AppLocalizations.of(context);
    switch (key) {
      case 'pending':
        return l.pendingLabel;
      case 'contacted':
        return l.contactedStatus;
      case 'in_progress':
        return l.disputeInProgressStatus;
      case 'completed':
        return l.completedStatus;
      case 'cancelled':
        return l.cancelledStatus;
      default:
        return l.allLabel;
    }
  }
  final _searchController = TextEditingController();
  Timer? _debounce;

  @override
  void dispose() {
    _debounce?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  String get _key => '$_status||$_query';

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

  Future<void> _update(Map<String, dynamic> r) async {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    var selected = (r['status']?.toString() ?? 'pending');
    if (!_siStatusKeys.contains(selected) || selected.isEmpty) {
      selected = 'pending';
    }
    final notesController =
        TextEditingController(text: r['notes']?.toString() ?? '');
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).enquiryUpdateTitle),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('${r['customer_name'] ?? AppLocalizations.of(context).visitorFallback} • ${r['service_type'] ?? ''}',
                  style: const TextStyle(fontWeight: FontWeight.w600)),
              const SizedBox(height: 8),
              StatefulBuilder(
                builder: (context, setDialogState) => Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: _siStatusKeys
                      .where((key) => key.isNotEmpty)
                      .map((key) => ChoiceChip(
                            label: Text(_statusLabel(context, key)),
                            selected: selected == key,
                            onSelected: (_) =>
                                setDialogState(() => selected = key),
                          ))
                      .toList(),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: notesController,
                minLines: 2,
                maxLines: 4,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).notesLabel,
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
      final res = await api.post('/admin/service-interests/$id/status',
          data: {'status': selected, 'notes': notesController.text.trim()});
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? AppLocalizations.of(context).updatedSuccess, ok: true);
        ref.invalidate(serviceInterestsProvider(_key));
      } else {
        _snack(res['error']?.toString() ?? AppLocalizations.of(context).updateFailedGeneric, ok: false);
      }
    } catch (e) {
      AppLogger.error('Service interest update failed', e);
      _snack(AppLocalizations.of(context).updateFailedWithError('$e'), ok: false);
    } finally {
      if (mounted) setState(() => _busyId = null);
      notesController.dispose();
    }
  }

  Widget _statusChip(String status) {
    var bg = const Color(0xFFFEF3C7);
    var fg = const Color(0xFF92400E);
    if (status == 'completed') {
      bg = const Color(0xFFDCFCE7);
      fg = const Color(0xFF166534);
    } else if (status == 'cancelled') {
      bg = const Color(0xFFFEE2E2);
      fg = const Color(0xFF991B1B);
    } else if (status == 'contacted' || status == 'in_progress') {
      bg = const Color(0xFFEFF6FF);
      fg = const Color(0xFF1E40AF);
    }
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration:
          BoxDecoration(color: bg, borderRadius: BorderRadius.circular(20)),
      child: Text(_statusLabel(context, status),
          style:
              TextStyle(fontSize: 10, color: fg, fontWeight: FontWeight.w700)),
    );
  }

  Widget _card(Map<String, dynamic> r, int? busyId) {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final busy = busyId == id;
    final status = r['status']?.toString() ?? '';
    final notes = r['notes']?.toString() ?? '';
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
                    (r['customer_name']?.toString() ?? '').isNotEmpty
                        ? r['customer_name'].toString()
                        : '${AppLocalizations.of(context).visitorFallback} #$id',
                    style: const TextStyle(
                        fontSize: 15, fontWeight: FontWeight.w700)),
              ),
              _statusChip(status),
            ],
          ),
          const SizedBox(height: 2),
          Text(
            '${(r['service_type']?.toString() ?? '').replaceAll('_', ' ')} • ${(r['customer_phone']?.toString() ?? '').isNotEmpty ? r['customer_phone'] : r['customer_email'] ?? ''} • ${_shortDate(r['created_at'])}',
            style: const TextStyle(fontSize: 12, color: Colors.black54),
          ),
          if (notes.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Text(notes, style: const TextStyle(fontSize: 12)),
            ),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton(
              onPressed: busy ? null : () => _update(r),
              child: busy
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : Text(AppLocalizations.of(context).updateStatusNotes),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(serviceInterestsProvider(_key));
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(serviceInterestsProvider(_key)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              AppLocalizations.of(context).serviceEnquiriesTitle,
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              AppLocalizations.of(context).serviceEnquiriesHint,
              style: const TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: TextField(
              controller: _searchController,
              decoration: InputDecoration(
                hintText: AppLocalizations.of(context).searchNamePhoneEmail,
                prefixIcon: Icon(Icons.search),
                border: OutlineInputBorder(),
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
              children: _siStatusKeys
                  .map(
                    (key) => Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: ChoiceChip(
                        label: Text(_statusLabel(context, key)),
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
                final list = (data['interests'] as List?)
                        ?.cast<Map<String, dynamic>>() ??
                    <Map<String, dynamic>>[];
                final counts = (data['counts'] as Map?) ?? const {};
                if (list.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.support_agent_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(AppLocalizations.of(context).noServiceEnquiryInFilter,
                            style: const TextStyle(color: Colors.black54)),
                      ),
                    ],
                  );
                }
                final countLine = counts.entries
                    .map((e) => '${_statusLabel(context, e.key.toString())}: ${e.value}')
                    .join(' • ');
                return ListView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
                  children: [
                    if (countLine.isNotEmpty)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: Text(countLine,
                            style: const TextStyle(
                                fontSize: 11, color: Colors.black54)),
                      ),
                    for (final r in list) _card(r, _busyId),
                  ],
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
                      onPressed: () =>
                          ref.invalidate(serviceInterestsProvider(_key)),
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
