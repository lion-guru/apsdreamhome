import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for Leave Management (web /admin/hr/leaves):
/// employee leave applications with status filter and
/// approve / reject (reason required) actions.
final leaveRequestsProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
        (ref, status) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res =
      await api.get('/admin/leave-requests?status=${Uri.encodeComponent(status)}');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(
      res['error']?.toString() ?? AppLocalizations.current.leaveRequestsLoadFailed);
});

const _leaveFilterKeys = <String>['', 'pending', 'approved', 'rejected'];

class LeaveRequestsAdminPage extends ConsumerStatefulWidget {
  const LeaveRequestsAdminPage({super.key});

  @override
  ConsumerState<LeaveRequestsAdminPage> createState() =>
      _LeaveRequestsAdminPageState();
}

class _LeaveRequestsAdminPageState
    extends ConsumerState<LeaveRequestsAdminPage> {
  String _status = '';
  int? _busyId;

  String _statusLabel(BuildContext context, String key) {
    final l = AppLocalizations.of(context);
    switch (key) {
      case 'pending':
        return l.pendingLabel;
      case 'approved':
        return l.approvedLabel;
      case 'rejected':
        return l.rejectedLabel;
      default:
        return l.allLabel;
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

  Future<void> _decide(Map<String, dynamic> leave, String action) async {
    final id = (leave['id'] as num?)?.toInt() ?? 0;
    final name = leave['employee_name']?.toString() ?? 'Employee';
    final reasonController = TextEditingController();
    final notesController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(action == 'approve' ? AppLocalizations.of(context).leaveApproveQuestion : AppLocalizations.of(context).leaveRejectQuestion),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(AppLocalizations.of(context).leaveActionBody(name, action == 'approve' ? AppLocalizations.of(context).approveLabel.toLowerCase() : AppLocalizations.of(context).rejectLabel.toLowerCase())), 
              const SizedBox(height: 12),
              if (action == 'approve')
                TextField(
                  controller: notesController,
                  maxLength: 500,
                  decoration: InputDecoration(
                    labelText: AppLocalizations.of(context).approvalNoteOptional,
                    border: const OutlineInputBorder(),
                  ),
                )
              else
                TextField(
                  controller: reasonController,
                  maxLength: 500,
                  decoration: InputDecoration(
                    labelText: AppLocalizations.of(context).rejectionReasonRequiredLabel,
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
            onPressed: () {
              if (action != 'approve' &&
                  reasonController.text.trim().isEmpty) {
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
              backgroundColor: action == 'approve'
                  ? const Color(0xFF15803D)
                  : Colors.red,
            ),
            child: Text(action == 'approve' ? AppLocalizations.of(context).approveLabel : AppLocalizations.of(context).rejectLabel,
                style: const TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      reasonController.dispose();
      notesController.dispose();
      return;
    }
    setState(() => _busyId = id);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post(
          '/admin/leave-requests/$id/$action',
          data: action == 'approve'
              ? {'notes': notesController.text.trim()}
              : {'reason': reasonController.text.trim()});
      if (!mounted) return;
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? AppLocalizations.of(context).updatedSuccess, ok: true);
        ref.invalidate(leaveRequestsProvider(_status));
        ref.invalidate(leaveRequestsProvider('pending'));
      } else {
        _snack(res['error']?.toString() ?? AppLocalizations.of(context).actionSaveFailed, ok: false);
      }
    } catch (e) {
      AppLogger.error('Leave action failed', e);
      _snack(AppLocalizations.of(context).actionSaveFailedWithError('$e'), ok: false);
    } finally {
      if (mounted) setState(() => _busyId = null);
      reasonController.dispose();
      notesController.dispose();
    }
  }

  Widget _statusChip(String status) {
    var bg = const Color(0xFFFEF3C7);
    var fg = const Color(0xFF92400E);
    if (status == 'approved') {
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
      child: Text(_statusLabel(context, status),
          style:
              TextStyle(fontSize: 10, color: fg, fontWeight: FontWeight.w700)),
    );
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

  Widget _leaveCard(Map<String, dynamic> l, int? busyId) {
    final id = (l['id'] as num?)?.toInt() ?? 0;
    final busy = busyId == id;
    final status = l['status']?.toString() ?? 'pending';
    final canAct = status == 'pending';
    final start = _shortDate(l['start_date']);
    final end = _shortDate(l['end_date']);
    final attachment = l['attachment_path']?.toString() ?? '';
    final approvedNotes = l['approved_notes']?.toString() ?? '';
    final rejection = l['rejection_reason']?.toString() ?? '';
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
                    Text(l['employee_name']?.toString() ?? 'Employee',
                        style: const TextStyle(
                            fontSize: 15, fontWeight: FontWeight.w700)),
                    Text(
                      '${l['leave_type_name']?.toString() ?? ''} • ${AppLocalizations.of(context).daysCount((l['total_days'] as num?)?.toInt() ?? 0)}',
                      style: const TextStyle(
                          fontSize: 12, color: Colors.black54),
                    ),
                  ],
                ),
              ),
              _statusChip(status),
            ],
          ),
          const SizedBox(height: 8),
          _row(AppLocalizations.of(context).datesLabel, start == end ? start : '$start → $end'),
          if ((l['reason']?.toString() ?? '').isNotEmpty)
            _row(AppLocalizations.of(context).reasonLabel, l['reason'].toString()),
          if ((l['work_coverage']?.toString() ?? '').isNotEmpty)
            _row(AppLocalizations.of(context).coverageLabel, l['work_coverage'].toString()),
          if (attachment.isNotEmpty) _row(AppLocalizations.of(context).attachmentLabel, attachment),
          if (approvedNotes.isNotEmpty) _row(AppLocalizations.of(context).notesLabel, approvedNotes),
          if (rejection.isNotEmpty) _row(AppLocalizations.of(context).rejectedLabel, rejection),
          _row(AppLocalizations.of(context).appliedOnLabel, _shortDate(l['created_at'])),
          if (canAct) ...[
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton(
                    onPressed: busy ? null : () => _decide(l, 'approve'),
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
                    onPressed: busy ? null : () => _decide(l, 'reject'),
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
    final async = ref.watch(leaveRequestsProvider(_status));
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(leaveRequestsProvider(_status)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              AppLocalizations.of(context).leaveManagementTitle,
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              AppLocalizations.of(context).leaveManagementHint,
              style: const TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: _leaveFilterKeys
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
                final leaves =
                    (data['leaves'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                if (leaves.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.event_available_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(
                          _status.isEmpty
                              ? AppLocalizations.of(context).noLeaveApplication
                              : AppLocalizations.of(context).noLeaveInFilter,
                          style: const TextStyle(color: Colors.black54),
                        ),
                      ),
                    ],
                  );
                }
                return ListView.builder(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
                  itemCount: leaves.length,
                  itemBuilder: (context, i) => _leaveCard(leaves[i], _busyId),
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
                          ref.invalidate(leaveRequestsProvider(_status)),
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
