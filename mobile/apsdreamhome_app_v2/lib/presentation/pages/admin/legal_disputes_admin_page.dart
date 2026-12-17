import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for Legal Disputes (web /admin/legal/disputes):
/// dispute board with status/assignee/notes updates. The list is
/// tenant-scoped here (web's list query is not; its update is).
final legalDisputesProvider =
    FutureProvider.autoDispose<Map<String, dynamic>>((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/legal-disputes');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Legal disputes load nahi hue');
});

final legalDisputeDetailProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, int>(
        (ref, id) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/legal-disputes/$id');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Dispute detail load nahi hua');
});

const _disputeStatuses = <String, String>{
  'open': 'Open',
  'in_progress': 'In Progress',
  'resolved': 'Resolved',
  'closed': 'Closed',
};

class LegalDisputesAdminPage extends ConsumerStatefulWidget {
  const LegalDisputesAdminPage({super.key});

  @override
  ConsumerState<LegalDisputesAdminPage> createState() =>
      _LegalDisputesAdminPageState();
}

class _LegalDisputesAdminPageState
    extends ConsumerState<LegalDisputesAdminPage> {
  String _filter = 'all';

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  void _openDetail(int id) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _DisputeSheet(disputeId: id),
    );
  }

  Widget _statusChip(String status) {
    var bg = const Color(0xFFF1F5F9);
    var fg = const Color(0xFF475569);
    if (status == 'open') {
      bg = const Color(0xFFFEF3C7);
      fg = const Color(0xFF92400E);
    } else if (status == 'in_progress') {
      bg = const Color(0xFFEFF6FF);
      fg = const Color(0xFF1E40AF);
    } else if (status == 'resolved') {
      bg = const Color(0xFFDCFCE7);
      fg = const Color(0xFF166534);
    }
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration:
          BoxDecoration(color: bg, borderRadius: BorderRadius.circular(20)),
      child: Text(status.toUpperCase().replaceAll('_', ' '),
          style:
              TextStyle(fontSize: 10, color: fg, fontWeight: FontWeight.w700)),
    );
  }

  Widget _priorityChip(String p) {
    var bg = const Color(0xFFF1F5F9);
    var fg = const Color(0xFF475569);
    if (p == 'high') {
      bg = const Color(0xFFFEE2E2);
      fg = const Color(0xFF991B1B);
    } else if (p == 'medium') {
      bg = const Color(0xFFFEF3C7);
      fg = const Color(0xFF92400E);
    }
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
      decoration:
          BoxDecoration(color: bg, borderRadius: BorderRadius.circular(12)),
      child: Text(p.toUpperCase(),
          style:
              TextStyle(fontSize: 9, color: fg, fontWeight: FontWeight.w700)),
    );
  }

  Widget _card(Map<String, dynamic> d) {
    final id = (d['id'] as num?)?.toInt() ?? 0;
    final status = d['status']?.toString() ?? '';
    final assigned = d['assigned_name']?.toString() ?? '';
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
                    child: Text(d['title']?.toString() ?? '',
                        style: const TextStyle(
                            fontSize: 15, fontWeight: FontWeight.w700)),
                  ),
                  const SizedBox(width: 6),
                  _priorityChip(d['priority']?.toString() ?? ''),
                ],
              ),
              const SizedBox(height: 4),
              Text(
                '#$id · ${_shortDate(d['created_at'])}${assigned.isNotEmpty ? ' · Assigned: $assigned' : ' · Unassigned'}',
                style: const TextStyle(fontSize: 12, color: Colors.black54),
              ),
              const SizedBox(height: 6),
              _statusChip(status),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(legalDisputesProvider);
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(legalDisputesProvider),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              'Legal Disputes',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              'Dispute board. Card tap karke status, assignee aur notes update karein.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          Expanded(
            child: async.when(
              data: (data) {
                final disputes =
                    (data['disputes'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final stats = (data['stats'] as Map?) ?? const {};
                final filtered = _filter == 'all'
                    ? disputes
                    : disputes
                        .where((e) => e['status']?.toString() == _filter)
                        .toList();
                return Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
                      child: Text(
                        'Total: ${stats['total'] ?? 0} · Open: ${stats['open'] ?? 0} · Resolved: ${stats['resolved'] ?? 0}',
                        style: const TextStyle(
                            fontSize: 12, color: Colors.black54),
                      ),
                    ),
                    SizedBox(
                      height: 40,
                      child: ListView(
                        scrollDirection: Axis.horizontal,
                        padding: const EdgeInsets.symmetric(horizontal: 16),
                        children: [
                          'all',
                          ..._disputeStatuses.keys,
                        ]
                            .map((key) => Padding(
                                  padding: const EdgeInsets.only(right: 8),
                                  child: ChoiceChip(
                                    label: Text(key == 'all'
                                        ? 'All'
                                        : (_disputeStatuses[key] ?? key)),
                                    selected: _filter == key,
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
                              children: const [
                                SizedBox(height: 80),
                                Icon(Icons.gavel_outlined,
                                    size: 56, color: Colors.black38),
                                SizedBox(height: 12),
                                Center(
                                  child: Text(
                                    'Is filter me koi dispute nahi hai.',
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
                              itemBuilder: (context, i) => _card(filtered[i]),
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
                  Center(child: Text('Error: $e')),
                  const SizedBox(height: 12),
                  Center(
                    child: ElevatedButton(
                      onPressed: () => ref.invalidate(legalDisputesProvider),
                      child: const Text('Retry'),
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

class _DisputeSheet extends ConsumerStatefulWidget {
  final int disputeId;
  const _DisputeSheet({required this.disputeId});

  @override
  ConsumerState<_DisputeSheet> createState() => _DisputeSheetState();
}

class _DisputeSheetState extends ConsumerState<_DisputeSheet> {
  late final TextEditingController _notesController;
  String? _selectedStatus;
  int? _selectedAssignee;
  bool _busy = false;
  bool _initialized = false;

  @override
  void initState() {
    super.initState();
    _notesController = TextEditingController();
  }

  @override
  void dispose() {
    _notesController.dispose();
    super.dispose();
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

  Future<void> _save() async {
    final status = _selectedStatus;
    if (status == null) return;
    setState(() => _busy = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res =
          await api.post('/admin/legal-disputes/${widget.disputeId}/update',
              data: {
            'status': status,
            'notes': _notesController.text.trim(),
            'assigned_to': _selectedAssignee,
          });
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ?? 'Updated'),
            backgroundColor: const Color(0xFF15803D),
          ),
        );
        ref.invalidate(legalDisputeDetailProvider(widget.disputeId));
        ref.invalidate(legalDisputesProvider);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? 'Update nahi hua'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      AppLogger.error('Legal dispute update failed', e);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Update nahi hua: $e'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(legalDisputeDetailProvider(widget.disputeId));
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
              final dispute = Map<String, dynamic>.from(data['dispute'] as Map);
              final users =
                  (data['users'] as List?)?.cast<Map<String, dynamic>>() ??
                      <Map<String, dynamic>>[];
              if (!_initialized) {
                _initialized = true;
                _selectedStatus = dispute['status']?.toString() ?? 'open';
                _selectedAssignee =
                    (dispute['assigned_to'] as num?)?.toInt();
                _notesController.text = dispute['notes']?.toString() ?? '';
              }
              return ListView(
                controller: scrollController,
                padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
                children: [
                  Text(dispute['title']?.toString() ?? '',
                      style: const TextStyle(
                          fontSize: 18, fontWeight: FontWeight.w800)),
                  Text(
                    '#${widget.disputeId} · ${dispute['priority']?.toString() ?? ''} priority',
                    style:
                        const TextStyle(fontSize: 12, color: Colors.black54),
                  ),
                  const SizedBox(height: 12),
                  _metaRow('Status', dispute['status']?.toString() ?? '-'),
                  _metaRow('Assigned',
                      (dispute['assigned_name']?.toString() ?? '').isNotEmpty
                          ? dispute['assigned_name'].toString()
                          : 'Unassigned'),
                  _metaRow('Created',
                      (dispute['created_at']?.toString() ?? '').split(' ').first),
                  if ((dispute['next_action_date']?.toString() ?? '')
                      .isNotEmpty)
                    _metaRow(
                        'Next Action', dispute['next_action_date'].toString()),
                  if ((dispute['resolved_at']?.toString() ?? '').isNotEmpty)
                    _metaRow('Resolved',
                        dispute['resolved_at'].toString().split(' ').first),
                  if ((dispute['description']?.toString() ?? '').isNotEmpty) ...[
                    const SizedBox(height: 8),
                    const Text('Description',
                        style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: Colors.black54)),
                    const SizedBox(height: 4),
                    Text(dispute['description'].toString(),
                        style: const TextStyle(fontSize: 14)),
                  ],
                  if ((dispute['action_taken']?.toString() ?? '')
                      .isNotEmpty) ...[
                    const SizedBox(height: 8),
                    const Text('Action Taken',
                        style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: Colors.black54)),
                    const SizedBox(height: 4),
                    Text(dispute['action_taken'].toString(),
                        style: const TextStyle(fontSize: 14)),
                  ],
                  const SizedBox(height: 16),
                  const Text('Update',
                      style: TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: _disputeStatuses.entries
                        .map((e) => ChoiceChip(
                              label: Text(e.value),
                              selected: _selectedStatus == e.key,
                              onSelected: (_) => setState(
                                  () => _selectedStatus = e.key),
                            ))
                        .toList(),
                  ),
                  const SizedBox(height: 10),
                  DropdownButtonFormField<int?>(
                    initialValue: _selectedAssignee,
                    decoration: const InputDecoration(
                      labelText: 'Assigned to',
                      border: OutlineInputBorder(),
                    ),
                    items: [
                      const DropdownMenuItem<int?>(
                          value: null, child: Text('Unassigned')),
                      for (final u in users)
                        DropdownMenuItem<int?>(
                          value: (u['id'] as num?)?.toInt(),
                          child: Text(u['name']?.toString() ?? '',
                              overflow: TextOverflow.ellipsis),
                        ),
                    ],
                    onChanged: (v) => setState(() => _selectedAssignee = v),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _notesController,
                    minLines: 3,
                    maxLines: 6,
                    decoration: const InputDecoration(
                      labelText: 'Notes',
                      border: OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 10),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: _busy ? null : _save,
                      child: _busy
                          ? const SizedBox(
                              width: 16,
                              height: 16,
                              child: CircularProgressIndicator(
                                  strokeWidth: 2, color: Colors.white),
                            )
                          : const Text('Save Update'),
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
                Center(child: Text('Error: $e')),
              ],
            ),
          ),
        );
      },
    );
  }
}
