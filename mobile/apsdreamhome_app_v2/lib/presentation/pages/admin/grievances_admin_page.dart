import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for Employee Grievances (web /admin/grievances):
/// list with stats + status/category/priority filters, detail sheet with
/// status update, assignee picker (in-app notification to assignee) and
/// internal/public comments.
final grievancesProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
        (ref, key) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/grievances?$key');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Grievances load nahi hui');
});

final grievanceDetailProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, int>(
        (ref, id) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/grievances/$id');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Grievance detail load nahi hui');
});

const _grievanceStatuses = <String, String>{
  'open': 'Open',
  'under_review': 'Under Review',
  'investigation': 'Investigation',
  'mediation': 'Mediation',
  'resolved': 'Resolved',
  'closed': 'Closed',
  'reopened': 'Reopened',
};

class GrievancesAdminPage extends ConsumerStatefulWidget {
  const GrievancesAdminPage({super.key});

  @override
  ConsumerState<GrievancesAdminPage> createState() =>
      _GrievancesAdminPageState();
}

class _GrievancesAdminPageState extends ConsumerState<GrievancesAdminPage> {
  String _status = 'all';

  String get _key => _status == 'all' ? '' : 'status=$_status';

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  void _openDetail(int id) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _GrievanceSheet(grievanceId: id),
    );
  }

  Widget _statusChip(String status) {
    var bg = const Color(0xFFFEF3C7);
    var fg = const Color(0xFF92400E);
    if (status == 'resolved' || status == 'closed') {
      bg = const Color(0xFFDCFCE7);
      fg = const Color(0xFF166534);
    } else if (['under_review', 'investigation', 'mediation'].contains(status)) {
      bg = const Color(0xFFEFF6FF);
      fg = const Color(0xFF1E40AF);
    } else if (status == 'reopened') {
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

  Widget _card(Map<String, dynamic> g) {
    final id = (g['id'] as num?)?.toInt() ?? 0;
    final status = g['status']?.toString() ?? '';
    final assignee = g['assignee_name']?.toString() ?? '';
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
                    child: Text(
                        g['subject']?.toString().isNotEmpty == true
                            ? g['subject'].toString()
                            : 'Grievance #$id',
                        style: const TextStyle(
                            fontSize: 15, fontWeight: FontWeight.w700)),
                  ),
                  _statusChip(status),
                ],
              ),
              const SizedBox(height: 2),
              Text(
                '${g['grievance_number']?.toString() ?? '#$id'} · ${g['employee_name']?.toString() ?? ''} · ${g['category']?.toString() ?? ''} · ${_shortDate(g['created_at'])}',
                style: const TextStyle(fontSize: 12, color: Colors.black54),
              ),
              if (assignee.isNotEmpty)
                Text(AppLocalizations.of(context).assignedToLabel(assignee),
                    style: const TextStyle(
                        fontSize: 12, color: Colors.black54)),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(grievancesProvider(_key));
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(grievancesProvider(_key)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              'Employee Grievances',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              'HR grievance desk. Card tap karke status, assignee aur comments manage karein.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: [
                for (final e in [('all', 'All'), for (final s in _grievanceStatuses.entries) (s.key, s.value)])
                  Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: ChoiceChip(
                        label: Text(e.$2),
                        selected: _status == e.$1,
                        selectedColor: AppTheme.primaryColor,
                        labelStyle: TextStyle(
                          color: _status == e.$1
                              ? Colors.white
                              : Colors.black87,
                          fontWeight: FontWeight.w600,
                        ),
                        onSelected: (_) => setState(() => _status = e.$1),
                      ),
                    ),
              ],
            ),
          ),
          Expanded(
            child: async.when(
              data: (data) {
                final list =
                    (data['grievances'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final stats = (data['stats'] as Map?) ?? const {};
                if (list.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.support_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(AppLocalizations.of(context).noGrievanceInFilter,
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
                      return Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: Text(
                          'Total: ${stats['total'] ?? 0} · Open: ${stats['open'] ?? 0} · In progress: ${stats['in_progress'] ?? 0} · Resolved: ${stats['resolved'] ?? 0}',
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
                  const SizedBox(height: 12),
                  Center(
                    child: ElevatedButton(
                      onPressed: () => ref.invalidate(grievancesProvider(_key)),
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

class _GrievanceSheet extends ConsumerStatefulWidget {
  final int grievanceId;
  const _GrievanceSheet({required this.grievanceId});

  @override
  ConsumerState<_GrievanceSheet> createState() => _GrievanceSheetState();
}

class _GrievanceSheetState extends ConsumerState<_GrievanceSheet> {
  final _commentController = TextEditingController();
  bool _isInternal = false;
  bool _busy = false;

  @override
  void dispose() {
    _commentController.dispose();
    super.dispose();
  }

  String _shortDateTime(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 16 ? s.substring(0, 16) : s;
  }

  Widget _metaRow(String label, String value) {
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
    ref.invalidate(grievanceDetailProvider(widget.grievanceId));
    ref.invalidate(grievancesProvider);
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
        _refresh();
      } else {
        _snack(res['error']?.toString() ?? 'Action nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('Grievance action failed', e);
      _snack('Action nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _statusDialog(String current) async {
    var selected = current;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).statusUpdateTitle),
        content: StatefulBuilder(
          builder: (context, setDialogState) => Wrap(
            spacing: 8,
            runSpacing: 8,
            children: _grievanceStatuses.entries
                .map((e) => ChoiceChip(
                      label: Text(e.value),
                      selected: selected == e.key,
                      onSelected: (_) =>
                          setDialogState(() => selected = e.key),
                    ))
                .toList(),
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
    if (confirmed != true || !mounted || selected == current) return;
    await _post('/admin/grievances/${widget.grievanceId}/status',
        {'status': selected}, 'Status updated');
  }

  Future<void> _assignDialog(List<Map<String, dynamic>> assignees) async {
    final picked = await showDialog<int>(
      context: context,
      builder: (dialogContext) => SimpleDialog(
        title: Text(AppLocalizations.of(context).chooseAssigneeTitle),
        children: [
          for (final a in assignees)
            SimpleDialogOption(
              onPressed: () =>
                  Navigator.of(dialogContext).pop((a['id'] as num?)?.toInt()),
              child: Text('${a['name']} (${a['role']})',
                  overflow: TextOverflow.ellipsis),
            ),
        ],
      ),
    );
    if (picked == null || !mounted) return;
    await _post('/admin/grievances/${widget.grievanceId}/assign',
        {'assignee_id': picked}, 'Grievance assigned');
  }

  Future<void> _addComment() async {
    final text = _commentController.text.trim();
    if (text.isEmpty) {
      _snack('Comment zaroori hai', ok: false);
      return;
    }
    await _post('/admin/grievances/${widget.grievanceId}/comment',
        {'comment': text, 'is_internal': _isInternal}, 'Comment added');
    _commentController.clear();
    setState(() => _isInternal = false);
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(grievanceDetailProvider(widget.grievanceId));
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
              final g = Map<String, dynamic>.from(data['grievance'] as Map);
              final comments =
                  (data['comments'] as List?)?.cast<Map<String, dynamic>>() ??
                      <Map<String, dynamic>>[];
              final assignees =
                  (data['assignees'] as List?)?.cast<Map<String, dynamic>>() ??
                      <Map<String, dynamic>>[];
              final status = g['status']?.toString() ?? '';
              return ListView(
                controller: scrollController,
                padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
                children: [
                  Text(g['subject']?.toString().isNotEmpty == true
                          ? g['subject'].toString()
                          : 'Grievance #${widget.grievanceId}',
                      style: const TextStyle(
                          fontSize: 18, fontWeight: FontWeight.w800)),
                  Text(
                    '${g['grievance_number']?.toString() ?? ''} · ${statusLabel(AppLocalizations.of(context), status)} · ${g['priority']?.toString() ?? ''} priority',
                    style: const TextStyle(fontSize: 12, color: Colors.black54),
                  ),
                  const SizedBox(height: 12),
                  _metaRow('Employee', g['employee_name']?.toString() ?? '-'),
                  _metaRow('Department', g['department']?.toString() ?? '-'),
                  _metaRow('Category', g['category']?.toString() ?? '-'),
                  _metaRow(
                      'Assigned',
                      (g['assignee_name']?.toString() ?? '').isNotEmpty
                          ? g['assignee_name'].toString()
                          : 'Unassigned'),
                  _metaRow('Created', _shortDateTime(g['created_at'])),
                  if ((g['resolved_at']?.toString() ?? '').isNotEmpty)
                    _metaRow('Resolved', _shortDateTime(g['resolved_at'])),
                  if ((g['description']?.toString() ?? '').isNotEmpty) ...[
                    const SizedBox(height: 8),
                    Text(AppLocalizations.of(context).descriptionHeading,
                        style: const TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: Colors.black54)),
                    const SizedBox(height: 4),
                    Text(g['description'].toString(),
                        style: const TextStyle(fontSize: 14)),
                  ],
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(
                        child: ElevatedButton.icon(
                          onPressed:
                              _busy ? null : () => _statusDialog(status),
                          icon: const Icon(Icons.flag_outlined, size: 18),
                          label: Text(AppLocalizations.of(context).updateStatus),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: _busy ? null : () => _assignDialog(assignees),
                          icon: const Icon(Icons.person_add_outlined, size: 18),
                          label: Text(AppLocalizations.of(context).assignLabel),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 20),
                  Text(AppLocalizations.of(context).commentsLabel,
                      style: const TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),
                  if (comments.isEmpty)
                    Text(AppLocalizations.of(context).noCommentsYet,
                        style: const TextStyle(color: Colors.black54))
                  else
                    for (final c in comments)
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
                                      c['commenter_name']?.toString() ?? '',
                                      style: const TextStyle(
                                          fontSize: 13,
                                          fontWeight: FontWeight.w700)),
                                ),
                                Text(_shortDateTime(c['created_at']),
                                    style: const TextStyle(
                                        fontSize: 11, color: Colors.black54)),
                              ],
                            ),
                            const SizedBox(height: 4),
                            Text(c['comment']?.toString() ?? '',
                                style: const TextStyle(fontSize: 13)),
                            if (c['is_internal'] == true) ...[
                              const SizedBox(height: 6),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                    horizontal: 8, vertical: 3),
                                decoration: BoxDecoration(
                                    color: const Color(0xFFFEF3C7),
                                    borderRadius: BorderRadius.circular(20)),
                                child: Text(AppLocalizations.of(context).internalLabel,
                                    style: const TextStyle(
                                        fontSize: 10,
                                        color: Color(0xFF92400E),
                                        fontWeight: FontWeight.w700)),
                              ),
                            ],
                          ],
                        ),
                      ),
                  const SizedBox(height: 8),
                  TextField(
                    controller: _commentController,
                    minLines: 2,
                    maxLines: 4,
                    decoration: InputDecoration(
                      labelText: AppLocalizations.of(context).addCommentHint,
                      border: const OutlineInputBorder(),
                    ),
                  ),
                  CheckboxListTile(
                    contentPadding: EdgeInsets.zero,
                    title: const Text(
                        'Internal comment (not visible to employee)'),
                    value: _isInternal,
                    onChanged: (v) => setState(() => _isInternal = v ?? false),
                  ),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: _busy ? null : _addComment,
                      child: Text(AppLocalizations.of(context).addComment),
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


