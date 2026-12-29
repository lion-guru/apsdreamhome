import 'dart:async';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for Department Requests (web
/// /admin/department-requests): cross-department pending queue
/// (open + in_progress) with per-department pending counts. Tapping a
/// card opens the detail sheet (description, comment thread, status
/// update with optional comment, assign via user search, new comment).
/// Mirrors web exactly: statuses open/in_progress/resolved/rejected/
/// closed; assign forces in_progress on the server.
final deptRequestsProvider =
    FutureProvider.autoDispose((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/department-requests');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(
      res['error']?.toString() ?? 'Department requests load nahi hui');
});

final deptRequestDetailProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, int>(
        (ref, id) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/department-requests/$id');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Request detail load nahi hua');
});

const _statuses = <String, String>{
  'open': 'Open',
  'in_progress': 'In Progress',
  'resolved': 'Resolved',
  'rejected': 'Rejected',
  'closed': 'Closed',
};

class DepartmentRequestsAdminPage extends ConsumerStatefulWidget {
  const DepartmentRequestsAdminPage({super.key});

  @override
  ConsumerState<DepartmentRequestsAdminPage> createState() =>
      _DepartmentRequestsAdminPageState();
}

class _DepartmentRequestsAdminPageState
    extends ConsumerState<DepartmentRequestsAdminPage> {
  int? _deptId; // null = all departments
  bool _busyCreate = false;

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  (Color, Color) _priorityColors(String p) {
    if (p == 'urgent') return (const Color(0xFFFEE2E2), const Color(0xFF991B1B));
    if (p == 'high') return (const Color(0xFFFEF3C7), const Color(0xFF92400E));
    if (p == 'low') return (const Color(0xFFF1F5F9), const Color(0xFF475569));
    return (const Color(0xFFEFF6FF), const Color(0xFF1E40AF));
  }

  (Color, Color) _statusColors(String s) {
    if (s == 'in_progress') {
      return (const Color(0xFFFEF3C7), const Color(0xFF92400E));
    }
    if (s == 'resolved') return (const Color(0xFFDCFCE7), const Color(0xFF166534));
    if (s == 'rejected') return (const Color(0xFFFEE2E2), const Color(0xFF991B1B));
    if (s == 'closed') return (const Color(0xFFF1F5F9), const Color(0xFF334155));
    return (const Color(0xFFF1F5F9), const Color(0xFF475569));
  }

  Widget _chip(String text, (Color, Color) colors) {
    final (bg, fg) = colors;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration:
          BoxDecoration(color: bg, borderRadius: BorderRadius.circular(20)),
      child: Text(text,
          style: TextStyle(fontSize: 10, color: fg, fontWeight: FontWeight.w700)),
    );
  }

  void _openDetail(int id) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _DeptRequestSheet(requestId: id),
    );
  }

  Future<void> _create(List<Map<String, dynamic>> departments) async {
    int? selectedDeptId;
    var selectedPriority = 'medium';
    final titleController = TextEditingController();
    final descController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).newDepartmentRequest),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              DropdownButtonFormField<int>(
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).departmentRequired,
                  border: const OutlineInputBorder(),
                ),
                items: departments
                    .map((d) => DropdownMenuItem<int>(
                          value: (d['id'] as num?)?.toInt() ?? 0,
                          child: Text(d['name']?.toString() ?? '',
                              overflow: TextOverflow.ellipsis),
                        ))
                    .toList(),
                onChanged: (v) => selectedDeptId = v,
              ),
              const SizedBox(height: 10),
              TextField(
                controller: titleController,
                maxLength: 255,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).titleRequiredLabel,
                  border: const OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: descController,
                minLines: 3,
                maxLines: 6,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).descriptionLabel,
                  border: const OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 10),
              DropdownButtonFormField<String>(
                initialValue: selectedPriority,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).priorityLabel,
                  border: const OutlineInputBorder(),
                ),
                items: const ['low', 'medium', 'high', 'urgent']
                    .map((p) => DropdownMenuItem<String>(
                        value: p, child: Text(p[0].toUpperCase() + p.substring(1))))
                    .toList(),
                onChanged: (v) {
                  if (v != null) selectedPriority = v;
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
              if (selectedDeptId == null || selectedDeptId == 0) {
                ScaffoldMessenger.of(dialogContext).showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.of(context).departmentRequiredMsg),
                    backgroundColor: Colors.red,
                  ),
                );
                return;
              }
              if (titleController.text.trim().isEmpty) {
                ScaffoldMessenger.of(dialogContext).showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.of(context).titleRequiredMsg),
                    backgroundColor: Colors.red,
                  ),
                );
                return;
              }
              Navigator.of(dialogContext).pop(true);
            },
            child: Text(AppLocalizations.of(context).submitRequest),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      titleController.dispose();
      descController.dispose();
      return;
    }
    setState(() => _busyCreate = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post('/admin/department-requests', data: {
        'department_id': selectedDeptId,
        'title': titleController.text.trim(),
        'description': descController.text.trim(),
        'priority': selectedPriority,
      });
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ?? 'Request submitted'),
            backgroundColor: const Color(0xFF15803D),
          ),
        );
        ref.invalidate(deptRequestsProvider);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? 'Request save nahi hui'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      AppLogger.error('Dept request create failed', e);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(AppLocalizations.of(context).requestSaveFailedWithError('$e')),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _busyCreate = false);
      titleController.dispose();
      descController.dispose();
    }
  }

  Widget _requestCard(Map<String, dynamic> r) {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final title = r['title']?.toString() ?? '';
    final dept = r['department_name']?.toString() ?? '';
    final priority = r['priority']?.toString() ?? 'medium';
    final status = r['status']?.toString() ?? '';
    final requester = r['requester_name']?.toString() ?? '';
    final desc = r['description']?.toString() ?? '';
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
                    child: Text(title,
                        style: const TextStyle(
                            fontSize: 15, fontWeight: FontWeight.w700)),
                  ),
                  const SizedBox(width: 8),
                  _chip(priority.toUpperCase(), _priorityColors(priority)),
                  const SizedBox(width: 6),
                  _chip(statusLabel(AppLocalizations.of(context), status),
                      _statusColors(status)),
                ],
              ),
              const SizedBox(height: 4),
              Text(
                '$dept · $requester · ${_shortDate(r['created_at'])}',
                style: const TextStyle(fontSize: 12, color: Colors.black54),
              ),
              if (desc.isNotEmpty) ...[
                const SizedBox(height: 6),
                Text(desc,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 13)),
              ],
              const SizedBox(height: 6),
              Text(AppLocalizations.of(context).detailCommentsActionsHint,
                  style: const TextStyle(fontSize: 11, color: Color(0xFF0B194C))),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(deptRequestsProvider);
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(deptRequestsProvider),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              'Department Requests',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              'Cross-department pending queue. Card tap karke detail, status update, assign aur comments dekhein.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          Expanded(
            child: async.when(
              data: (data) {
                final departments =
                    (data['departments'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final pending =
                    (data['pending'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final filtered = _deptId == null
                    ? pending
                    : pending
                        .where((e) =>
                            (e['department_id'] as num?)?.toInt() == _deptId)
                        .toList();
                return Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    SizedBox(
                      height: 40,
                      child: ListView(
                        scrollDirection: Axis.horizontal,
                        padding: const EdgeInsets.symmetric(horizontal: 16),
                        children: [
                          Padding(
                            padding: const EdgeInsets.only(right: 8),
                            child: ChoiceChip(
                              label:
                                  Text('${AppLocalizations.of(context).allLabel} (${data['pending_total'] ?? pending.length})'),
                              selected: _deptId == null,
                              selectedColor: AppTheme.primaryColor,
                              labelStyle: TextStyle(
                                color: _deptId == null
                                    ? Colors.white
                                    : Colors.black87,
                                fontWeight: FontWeight.w600,
                              ),
                              onSelected: (_) => setState(() => _deptId = null),
                            ),
                          ),
                          for (final d in departments)
                            Padding(
                              padding: const EdgeInsets.only(right: 8),
                              child: ChoiceChip(
                                label: Text(
                                    '${d['name']?.toString() ?? ''} (${d['pending_count'] ?? 0})'),
                                selected: _deptId ==
                                    (d['id'] as num?)?.toInt(),
                                selectedColor: AppTheme.primaryColor,
                                labelStyle: TextStyle(
                                  color: _deptId == (d['id'] as num?)?.toInt()
                                      ? Colors.white
                                      : Colors.black87,
                                  fontWeight: FontWeight.w600,
                                ),
                                onSelected: (_) => setState(() =>
                                    _deptId = (d['id'] as num?)?.toInt()),
                              ),
                            ),
                        ],
                      ),
                    ),
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 10, 16, 4),
                      child: ElevatedButton.icon(
                        onPressed:
                            _busyCreate ? null : () => _create(departments),
                        icon: _busyCreate
                            ? const SizedBox(
                                width: 16,
                                height: 16,
                                child: CircularProgressIndicator(
                                    strokeWidth: 2, color: Colors.white),
                              )
                            : const Icon(Icons.add,
                                color: Colors.white, size: 18),
                        label: Text(AppLocalizations.of(context).newRequestLabel,
                            style: const TextStyle(color: Colors.white)),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF0B194C),
                          padding: const EdgeInsets.symmetric(vertical: 10),
                        ),
                      ),
                    ),
                    Expanded(
                      child: filtered.isEmpty
                          ? ListView(
                              physics:
                                  const AlwaysScrollableScrollPhysics(),
                              children: [
                                const SizedBox(height: 80),
                                const Icon(Icons.hub_outlined,
                                    size: 56, color: Colors.black38),
                                const SizedBox(height: 12),
                                const Center(
                                  child: Text(
                                    'Koi pending department request nahi hai.',
                                    style:
                                        TextStyle(color: Colors.black54),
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
                                  _requestCard(filtered[i]),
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
                  Center(child: Text(AppLocalizations.of(context).genericErrorWithDetails('$e'))),
                  const SizedBox(height: 12),
                  Center(
                    child: ElevatedButton(
                      onPressed: () => ref.invalidate(deptRequestsProvider),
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

class _DeptRequestSheet extends ConsumerStatefulWidget {
  final int requestId;
  const _DeptRequestSheet({required this.requestId});

  @override
  ConsumerState<_DeptRequestSheet> createState() => _DeptRequestSheetState();
}

class _DeptRequestSheetState extends ConsumerState<_DeptRequestSheet> {
  String? _selectedStatus;
  final _statusCommentController = TextEditingController();
  final _commentController = TextEditingController();
  bool _isInternal = false;
  bool _busy = false;

  @override
  void dispose() {
    _statusCommentController.dispose();
    _commentController.dispose();
    super.dispose();
  }

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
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

  Future<void> _updateStatus() async {
    final status = _selectedStatus;
    if (status == null) return;
    setState(() => _busy = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post(
          '/admin/department-requests/${widget.requestId}/status', data: {
        'status': status,
        'comment': _statusCommentController.text.trim(),
      });
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Status updated', ok: true);
        _statusCommentController.clear();
        ref.invalidate(deptRequestDetailProvider(widget.requestId));
        ref.invalidate(deptRequestsProvider);
      } else {
        _snack(res['error']?.toString() ?? 'Status update nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('Dept request status failed', e);
      _snack('Status update nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _addComment() async {
    final text = _commentController.text.trim();
    if (text.isEmpty) {
      _snack('Comment zaroori hai', ok: false);
      return;
    }
    setState(() => _busy = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post(
          '/admin/department-requests/${widget.requestId}/comment', data: {
        'comment': text,
        'is_internal': _isInternal,
      });
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Comment added', ok: true);
        _commentController.clear();
        setState(() => _isInternal = false);
        ref.invalidate(deptRequestDetailProvider(widget.requestId));
      } else {
        _snack(res['error']?.toString() ?? 'Comment save nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('Dept request comment failed', e);
      _snack('Comment save nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _assignDialog() async {
    final picked = await showDialog<Map<String, dynamic>>(
      context: context,
      builder: (_) => const _AssignUserDialog(),
    );
    if (picked == null || !mounted) return;
    final userId = (picked['id'] as num?)?.toInt() ?? 0;
    if (userId <= 0) return;
    setState(() => _busy = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post(
          '/admin/department-requests/${widget.requestId}/assign', data: {
        'user_id': userId,
      });
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Assigned', ok: true);
        ref.invalidate(deptRequestDetailProvider(widget.requestId));
        ref.invalidate(deptRequestsProvider);
      } else {
        _snack(res['error']?.toString() ?? 'Assign nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('Dept request assign failed', e);
      _snack('Assign nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(deptRequestDetailProvider(widget.requestId));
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
              final request =
                  Map<String, dynamic>.from(data['request'] as Map);
              final comments =
                  (data['comments'] as List?)?.cast<Map<String, dynamic>>() ??
                      <Map<String, dynamic>>[];
              _selectedStatus ??= request['status']?.toString() ?? 'open';
              final assignee = request['assignee_name']?.toString() ?? '';
              return ListView(
                controller: scrollController,
                padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
                children: [
                  Text(AppLocalizations.of(context).requestNumberLabel('${widget.requestId}'),
                      style: const TextStyle(
                          fontSize: 18, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 2),
                  Text(request['title']?.toString() ?? '',
                      style: const TextStyle(fontSize: 15)),
                  const SizedBox(height: 12),
                  _metaRow(
                      AppLocalizations.of(context).departmentLabel, request['department_name']?.toString() ?? '-'),
                  _metaRow(AppLocalizations.of(context).statusLabel,
                      (_statuses[request['status']?.toString()] ??
                          request['status']?.toString() ??
                          '-')),
                  _metaRow(AppLocalizations.of(context).priorityLabel,
                      request['priority']?.toString() ?? '-'),
                  _metaRow('Requester',
                      request['requester_name']?.toString() ?? '-'),
                  _metaRow('Assigned To',
                      assignee.isNotEmpty ? assignee : 'Unassigned'),
                  _metaRow('Created', _shortDate(request['created_at'])),
                  if ((request['due_date']?.toString() ?? '').isNotEmpty)
                    _metaRow('Due Date', request['due_date'].toString()),
                  if ((request['description']?.toString() ?? '').isNotEmpty) ...[
                    const SizedBox(height: 8),
                    Text(AppLocalizations.of(context).descriptionHeading,
                        style: const TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: Colors.black54)),
                    const SizedBox(height: 4),
                    Text(request['description'].toString(),
                        style: const TextStyle(fontSize: 14)),
                  ],
                  const SizedBox(height: 16),
                  Text(AppLocalizations.of(context).updateStatusHeading,
                      style: const TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: _statuses.entries
                        .map((e) => ChoiceChip(
                              label: Text(e.value),
                              selected: _selectedStatus == e.key,
                              selectedColor: AppTheme.primaryColor,
                              labelStyle: TextStyle(
                                color: _selectedStatus == e.key
                                    ? Colors.white
                                    : Colors.black87,
                                fontWeight: FontWeight.w600,
                              ),
                              onSelected: (_) =>
                                  setState(() => _selectedStatus = e.key),
                            ))
                        .toList(),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _statusCommentController,
                    maxLength: 1000,
                    decoration: InputDecoration(
                      labelText: AppLocalizations.of(context).commentOptional,
                      border: const OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: ElevatedButton(
                          onPressed: _busy ? null : _updateStatus,
                          child: _busy
                              ? const SizedBox(
                                  width: 16,
                                  height: 16,
                                  child: CircularProgressIndicator(
                                      strokeWidth: 2, color: Colors.white),
                                )
                              : Text(AppLocalizations.of(context).updateStatus),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: _busy ? null : _assignDialog,
                          icon: const Icon(Icons.person_add_outlined, size: 18),
                          label: Text(AppLocalizations.of(context).assignLabel),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 20),
                  Text(AppLocalizations.of(context).commentsAndActivity,
                      style: const TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),
                  if (comments.isEmpty)
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      child: Center(
                        child: Text(AppLocalizations.of(context).noCommentsYet,
                            style: const TextStyle(color: Colors.black54)),
                      ),
                    )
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
                                Text(_shortDate(c['created_at']),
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
                                    borderRadius:
                                        BorderRadius.circular(20)),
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
                    title: Text(AppLocalizations.of(context).internalCommentNote),
                    value: _isInternal,
                    onChanged: (v) =>
                        setState(() => _isInternal = v ?? false),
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

class _AssignUserDialog extends StatefulWidget {
  const _AssignUserDialog();

  @override
  State<_AssignUserDialog> createState() => _AssignUserDialogState();
}

class _AssignUserDialogState extends State<_AssignUserDialog> {
  Timer? _timer;
  bool _loading = false;
  bool _searched = false;
  List<Map<String, dynamic>> _results = [];

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  void _onChanged(String v) {
    _timer?.cancel();
    final q = v.trim();
    if (q.length < 2) {
      if (_searched) {
        setState(() {
          _results = [];
          _searched = false;
        });
      }
      return;
    }
    setState(() => _loading = true);
    _timer = Timer(const Duration(milliseconds: 400), () => _search(q));
  }

  Future<void> _search(String q) async {
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api
          .get('/admin/users?search=${Uri.encodeComponent(q)}&limit=20');
      if (!mounted) return;
      final list = <Map<String, dynamic>>[];
      if (res['success'] == true && res['data'] is List) {
        for (final e in res['data'] as List) {
          if (e is Map) list.add(Map<String, dynamic>.from(e));
        }
      }
      setState(() {
        _results = list;
        _loading = false;
        _searched = true;
      });
    } catch (_) {
      if (mounted) {
        setState(() {
          _results = [];
          _loading = false;
          _searched = true;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: Text(AppLocalizations.of(context).assignRequestTitle),
      content: SizedBox(
        width: 340,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            TextField(
              onChanged: _onChanged,
              decoration: InputDecoration(
                labelText: AppLocalizations.of(context).searchNamePhoneEmail,
                border: const OutlineInputBorder(),
                prefixIcon: const Icon(Icons.search),
              ),
            ),
            if (_loading) ...[
              const SizedBox(height: 16),
              const Center(child: CircularProgressIndicator()),
            ],
            if (!_loading && _searched && _results.isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 16),
                child: Center(
                  child: Text(AppLocalizations.of(context).noUserFound,
                      style: const TextStyle(color: Colors.black54)),
                ),
              ),
            if (_results.isNotEmpty)
              ConstrainedBox(
                constraints: const BoxConstraints(maxHeight: 320),
                child: ListView.builder(
                  shrinkWrap: true,
                  itemCount: _results.length,
                  itemBuilder: (context, i) {
                    final u = _results[i];
                    final active = u['status']?.toString() == 'active';
                    final subtitle =
                        '${u['role']?.toString() ?? ''} · ${u['phone']?.toString() ?? ''}${active ? '' : ' · inactive'}';
                    return ListTile(
                      title: Text(u['name']?.toString() ?? ''),
                      subtitle: Text(subtitle),
                      trailing: active
                          ? const Icon(Icons.check_circle_outline,
                              color: Color(0xFF15803D))
                          : const Icon(Icons.block, color: Colors.red),
                      onTap: active
                          ? () => Navigator.of(context).pop(u)
                          : null,
                    );
                  },
                ),
              ),
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: Text(AppLocalizations.of(context).cancelLabel),
        ),
      ],
    );
  }
}

