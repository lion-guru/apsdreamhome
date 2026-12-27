import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for Legal Enquiries (web /admin/legal-enquiries):
/// enquiry tracking only - the legal desk responds through its own
/// channels; this desk records status + internal notes. Transition map
/// is enforced server-side (same as web).
final legalEnquiriesProvider =
    FutureProvider.autoDispose<Map<String, dynamic>>((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/legal-enquiries');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Legal enquiries load nahi hui');
});

const _legalEnquiryStatusKeys = <String>['pending', 'in_review', 'responded', 'closed'];

class LegalEnquiriesAdminPage extends ConsumerStatefulWidget {
  const LegalEnquiriesAdminPage({super.key});

  @override
  ConsumerState<LegalEnquiriesAdminPage> createState() =>
      _LegalEnquiriesAdminPageState();
}

class _LegalEnquiriesAdminPageState
    extends ConsumerState<LegalEnquiriesAdminPage> {
  String _filter = 'all';
  int? _busyId;

  String _statusLabel(BuildContext context, String key) {
    final l = AppLocalizations.of(context);
    switch (key) {
      case 'pending':
        return l.pendingLabel;
      case 'in_review':
        return l.inReviewStatus;
      case 'responded':
        return l.respondedStatus;
      case 'closed':
        return l.closedStatus;
      default:
        return key;
    }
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

  Future<void> _update(Map<String, dynamic> e) async {
    final id = (e['id'] as num?)?.toInt() ?? 0;
    final next = (e['next_statuses'] as List?)?.cast<String>() ?? const <String>[];
    if (next.isEmpty) {
      _snack(AppLocalizations.of(context).enquiryClosedNoTransition, ok: false);
      return;
    }
    String selected = next.first;
    final notesController =
        TextEditingController(text: e['admin_notes']?.toString() ?? '');
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).enquiryUpdateTitle),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(AppLocalizations.of(context).currentStatus(_statusLabel(context, '${e['status']}'))),
              const SizedBox(height: 8),
              StatefulBuilder(
                builder: (context, setDialogState) => Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: next
                      .map((s) => ChoiceChip(
                            label: Text(
_statusLabel(context, s)),
                            selected: selected == s,
                            onSelected: (_) =>
                                setDialogState(() => selected = s),
                          ))
                      .toList(),
                ),
              ),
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
      final res = await api.post('/admin/legal-enquiries/$id/update', data: {
        'status': selected,
        'admin_notes': notesController.text.trim(),
      });
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? AppLocalizations.of(context).updatedSuccess, ok: true);
        ref.invalidate(legalEnquiriesProvider);
      } else {
        _snack(res['error']?.toString() ?? AppLocalizations.of(context).updateFailedGeneric, ok: false);
      }
    } catch (err) {
      AppLogger.error('Legal enquiry update failed', err);
      _snack(AppLocalizations.of(context).updateFailedWithError('$err'), ok: false);
    } finally {
      if (mounted) setState(() => _busyId = null);
      notesController.dispose();
    }
  }

  Widget _statusChip(String status) {
    var bg = const Color(0xFFFEF3C7);
    var fg = const Color(0xFF92400E);
    if (status == 'responded') {
      bg = const Color(0xFFEFF6FF);
      fg = const Color(0xFF1E40AF);
    } else if (status == 'closed') {
      bg = const Color(0xFFF1F5F9);
      fg = const Color(0xFF334155);
    } else if (status == 'in_review') {
      bg = const Color(0xFFE0E7FF);
      fg = const Color(0xFF3730A3);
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

  Widget _card(Map<String, dynamic> e, int? busyId) {
    final id = (e['id'] as num?)?.toInt() ?? 0;
    final busy = busyId == id;
    final status = e['status']?.toString() ?? '';
    final notes = e['admin_notes']?.toString() ?? '';
    final next = (e['next_statuses'] as List?)?.cast<String>() ?? const <String>[];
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
                child: Text(e['subject']?.toString() ?? '',
                    style: const TextStyle(
                        fontSize: 15, fontWeight: FontWeight.w700)),
              ),
              const SizedBox(width: 6),
              _statusChip(status),
            ],
          ),
          const SizedBox(height: 2),
          Text(
            '${e['service_title']?.toString() ?? ''} • ${e['customer_name']?.toString() ?? ''} • ${_shortDate(e['created_at'])}',
            style: const TextStyle(fontSize: 12, color: Colors.black54),
          ),
          if ((e['message']?.toString() ?? '').isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(e['message'].toString(),
                maxLines: 3,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 13)),
          ],
          if ((e['preferred_date']?.toString() ?? '').isNotEmpty)
            Text('${AppLocalizations.of(context).preferredDateLabel}: ${_shortDate(e['preferred_date'])}',
                style:
                    const TextStyle(fontSize: 12, color: Colors.black54)),
          if (notes.isNotEmpty)
            Text(AppLocalizations.of(context).notesPrefix(notes),
                style:
                    const TextStyle(fontSize: 12, color: Colors.black54)),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton(
              onPressed: busy || next.isEmpty ? null : () => _update(e),
              child: busy
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : Text(next.isEmpty
                      ? AppLocalizations.of(context).closedStatus
                      : AppLocalizations.of(context).updateWithStatuses(next.map((s) => _statusLabel(context, s)).join(' / '))),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(legalEnquiriesProvider);
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(legalEnquiriesProvider),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              AppLocalizations.of(context).legalEnquiriesTitle,
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              AppLocalizations.of(context).legalEnquiriesHint,
              style: const TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          Expanded(
            child: async.when(
              data: (data) {
                final list =
                    (data['enquiries'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final byStatus = (data['by_status'] as Map?) ?? const {};
                final filtered = _filter == 'all'
                    ? list
                    : list.where((e) => e['status'] == _filter).toList();
                return Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
                      child: Text(
                        '${AppLocalizations.of(context).pendingLabel}: ${byStatus['pending'] ?? 0} • ${AppLocalizations.of(context).inReviewStatus}: ${byStatus['in_review'] ?? 0} • ${AppLocalizations.of(context).respondedStatus}: ${byStatus['responded'] ?? 0} • ${AppLocalizations.of(context).closedStatus}: ${byStatus['closed'] ?? 0}',
                        style: const TextStyle(
                            fontSize: 12, color: Colors.black54),
                      ),
                    ),
                    SizedBox(
                      height: 40,
                      child: ListView(
                        scrollDirection: Axis.horizontal,
                        padding: const EdgeInsets.symmetric(horizontal: 16),
                        children: ['all', ..._legalEnquiryStatusKeys]
                            .map((key) => Padding(
                                  padding: const EdgeInsets.only(right: 8),
                                  child: ChoiceChip(
                                    label: Text(key == 'all' ? AppLocalizations.of(context).allLabel : _statusLabel(context, key)),
                                    selected: _filter == key,
                                    selectedColor: AppTheme.primaryColor,
                                    labelStyle: TextStyle(
                                      color: _filter == key
                                          ? Colors.white
                                          : Colors.black87,
                                      fontWeight: FontWeight.w600,
                                    ),
                                    onSelected: (_) =>
                                        setState(() => _filter = key),
                                  ),
                                ))
                            .toList(),
                      ),
                    ),
                    Expanded(
                      child: filtered.isEmpty
                          ? ListView(
                              physics:
                                  const AlwaysScrollableScrollPhysics(),
                              children: [
                                const SizedBox(height: 80),
                                const Icon(Icons.gavel_outlined,
                                    size: 56, color: Colors.black38),
                                const SizedBox(height: 12),
                                Center(
                                  child: Text(
                                    AppLocalizations.of(context).noLegalEnquiryInFilter,
                                    style:
                                        const TextStyle(color: Colors.black54),
                                  ),
                                ),
                              ],
                            )
                          : ListView.builder(
                              physics:
                                  const AlwaysScrollableScrollPhysics(),
                              padding:
                                  const EdgeInsets.fromLTRB(16, 12, 16, 24),
                              itemCount: filtered.length,
                              itemBuilder: (context, i) =>
                                  _card(filtered[i], _busyId),
                            ),
                    ),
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
                          ref.invalidate(legalEnquiriesProvider),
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
