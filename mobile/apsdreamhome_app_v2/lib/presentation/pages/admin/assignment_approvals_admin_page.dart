import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/utils/logger.dart';

final assignmentApprovalsProvider =
    FutureProvider.autoDispose((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/assignment-approvals');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(
      res['error']?.toString() ?? AppLocalizations.current.assignmentApprovalsLoadFailed);
});

class AssignmentApprovalsAdminPage extends ConsumerStatefulWidget {
  const AssignmentApprovalsAdminPage({super.key});

  @override
  ConsumerState<AssignmentApprovalsAdminPage> createState() =>
      _AssignmentApprovalsAdminPageState();
}

class _AssignmentApprovalsAdminPageState
    extends ConsumerState<AssignmentApprovalsAdminPage> {
  int? _busyId;

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  Widget _row(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 110,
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

  String _actionCopy(Map<String, dynamic> item, String action) {
    final leadName = item['lead_name']?.toString() ?? 'Lead';
    final l = AppLocalizations.of(context);
    if (action == 'approve') {
      return l.assignmentApproveBody(leadName);
    }
    return l.assignmentRejectBody(leadName);
  }

  Future<void> _act(Map<String, dynamic> item, String action) async {
    final id = (item['id'] as num?)?.toInt() ?? 0;
    final noteController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).assignmentActionQuestion(action)), 
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(_actionCopy(item, action)),
            const SizedBox(height: 12),
            TextField(
              controller: noteController,
              maxLength: 500,
              decoration: InputDecoration(
                labelText:
                    action == 'approve' ? AppLocalizations.of(context).approvalNoteOptional : AppLocalizations.of(context).reasonRequired,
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
              if (action != 'approve' &&
                  noteController.text.trim().isEmpty) {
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
              backgroundColor: action == 'reject'
                  ? Colors.red
                  : const Color(0xFF15803D),
            ),
            child: Text(
              action == 'approve' ? AppLocalizations.of(context).approveLabel : AppLocalizations.of(context).rejectLabel,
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
      final data = <String, dynamic>{'action': action};
      final payload = noteController.text.trim();
      if (action == 'approve') {
        if (payload.isNotEmpty) data['notes'] = payload;
      } else {
        data['reason'] = payload;
      }
      final res =
          await api.post('/admin/assignment-approvals/$id/action', data: data);
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ?? AppLocalizations.of(context).updatedSuccess),
            backgroundColor: const Color(0xFF15803D),
          ),
        );
        ref.invalidate(assignmentApprovalsProvider);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? AppLocalizations.of(context).actionSaveFailed),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      AppLogger.error('Assignment action failed', e);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(AppLocalizations.of(context).actionSaveFailedWithError('$e')),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _busyId = null);
      noteController.dispose();
    }
  }

  Widget _pendingCard(Map<String, dynamic> r, int? busyId) {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final busy = busyId == id;
    final status = r['status']?.toString() ?? '';
    final leadName = r['lead_name']?.toString() ?? 'Lead';
    final leadPhone = r['lead_phone']?.toString() ?? '';
    final fromName = r['from_name']?.toString() ?? '-';
    final toName = r['to_name']?.toString() ?? '-';
    final requester = r['requested_by_name']?.toString() ?? '-';
    final reason = r['notes']?.toString() ?? '-';
    final canAct = status == 'pending';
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
                    Text(leadName,
                        style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
                    Text(leadPhone,
                        style: const TextStyle(fontSize: 12, color: Colors.black54)),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                    color: const Color(0xFFFEF3C7),
                    borderRadius: BorderRadius.circular(20)),
                child: Text(AppLocalizations.of(context).pendingLabel.toUpperCase(),
                    style: const TextStyle(
                        fontSize: 10,
                        color: Color(0xFF92400E),
                        fontWeight: FontWeight.w700)),
              ),
            ],
          ),
          const SizedBox(height: 8),
          _row(AppLocalizations.of(context).currentAssigneeLabel, fromName),
          _row(AppLocalizations.of(context).requestedAssigneeLabel, toName),
          _row(AppLocalizations.of(context).requestedByLabel, requester),
          _row(AppLocalizations.of(context).reasonLabel, reason),
          _row(AppLocalizations.of(context).requestedDateLabel, _shortDate(r['created_at'])),
          if (canAct) ...[
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: busy ? null : () => _act(r, 'approve'),
                    icon: busy
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(
                                strokeWidth: 2, color: Colors.white),
                          )
                        : const Icon(Icons.check, color: Colors.white, size: 18),
                    label: Text(AppLocalizations.of(context).approveLabel, style: const TextStyle(color: Colors.white)),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF15803D),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: busy ? null : () => _act(r, 'reject'),
                    icon: const Icon(Icons.close, color: Colors.red, size: 18),
                    label: Text(AppLocalizations.of(context).rejectLabel, style: const TextStyle(color: Colors.red)),
                    style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Colors.red),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                    ),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  Widget _historyCard(Map<String, dynamic> r) {
    final status = r['status']?.toString() ?? '';
    final leadName = r['lead_name']?.toString() ?? 'Lead';
    final fromName = r['from_name']?.toString() ?? '-';
    final toName = r['to_name']?.toString() ?? '-';
    final requester = r['requested_by_name']?.toString() ?? '-';
    final reason = r['notes']?.toString() ?? '-';
    final decidedBy = r['approved_by_name']?.toString() ?? '';
    var chipBg = const Color(0xFFFEF3C7);
    var chipFg = const Color(0xFF92400E);
    if (status == 'approved') {
      chipBg = const Color(0xFFDCFCE7);
      chipFg = const Color(0xFF166534);
    } else if (status == 'rejected') {
      chipBg = const Color(0xFFFEE2E2);
      chipFg = const Color(0xFF991B1B);
    }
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
                    Text(leadName,
                        style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
                    Text('$fromName → $toName',
                        style: const TextStyle(fontSize: 12, color: Colors.black54)),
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
          _row(AppLocalizations.of(context).requestedByLabel, requester),
          _row(AppLocalizations.of(context).reasonLabel, reason),
          if (decidedBy.isNotEmpty) _row(AppLocalizations.of(context).decidedByLabel, decidedBy),
          _row(AppLocalizations.of(context).dateLabel, _shortDate(r['created_at'])),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(assignmentApprovalsProvider);
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(assignmentApprovalsProvider),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              AppLocalizations.of(context).assignmentApprovalsTitle,
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              AppLocalizations.of(context).assignmentApprovalsHint,
              style: const TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          Expanded(
            child: async.when(
              data: (data) {
                final pending =
                    (data['pending'] as List?)?.cast<Map<String, dynamic>>()
                        ?? <Map<String, dynamic>>[];
                final history =
                    (data['history'] as List?)?.cast<Map<String, dynamic>>()
                        ?? <Map<String, dynamic>>[];
                if (pending.isEmpty && history.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.task_alt_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(
                          AppLocalizations.of(context).noAssignmentApprovalRequests,
                          style: const TextStyle(color: Colors.black54),
                        ),
                      ),
                    ],
                  );
                }
                final items = <Widget>[
                  for (final r in pending) _pendingCard(r, _busyId),
                  for (final r in history) _historyCard(r),
                ];
                return ListView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
                  children: items,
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
                          ref.invalidate(assignmentApprovalsProvider),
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

