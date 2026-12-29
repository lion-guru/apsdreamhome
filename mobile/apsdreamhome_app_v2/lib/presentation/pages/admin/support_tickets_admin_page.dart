import 'dart:async';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for Support Tickets (web /admin/support-tickets):
/// all customer tickets with search/status/priority filters, detail
/// thread, staff reply, assign/unassign and status changes.
/// Deliberately not mirrored from web (all broken there, see devlog
/// #86): create (ticket_number overflow), update (writes missing
/// columns), unassign (TypeError) - unassign works here instead.
final supportTicketsProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
        (ref, key) async {
  final parts = key.split('|');
  final status = parts.isNotEmpty ? parts[0] : '';
  final priority = parts.length > 1 ? parts[1] : '';
  final search = parts.length > 2 ? parts.sublist(2).join('|') : '';
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get(
      '/admin/support-tickets?status=${Uri.encodeComponent(status)}&priority=${Uri.encodeComponent(priority)}&search=${Uri.encodeComponent(search)}');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Support tickets load nahi hue');
});

final supportTicketDetailProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, int>(
        (ref, id) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/support-tickets/$id');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Ticket detail load nahi hua');
});

const _ticketFilters = <String, String>{
  '': 'All',
  'open': 'Open',
  'in_progress': 'In Progress',
  'waiting_customer': 'Waiting',
  'resolved': 'Resolved',
  'closed': 'Closed',
};

const _ticketStatuses = <String, String>{
  'open': 'Open',
  'in_progress': 'In Progress',
  'waiting_customer': 'Waiting Customer',
  'resolved': 'Resolved',
  'closed': 'Closed',
};

class SupportTicketsAdminPage extends ConsumerStatefulWidget {
  const SupportTicketsAdminPage({super.key});

  @override
  ConsumerState<SupportTicketsAdminPage> createState() =>
      _SupportTicketsAdminPageState();
}

class _SupportTicketsAdminPageState
    extends ConsumerState<SupportTicketsAdminPage> {
  String _status = '';
  String _priority = '';
  String _query = '';
  final _searchController = TextEditingController();
  Timer? _debounce;

  @override
  void dispose() {
    _debounce?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  String get _key => '$_status|$_priority|$_query';

  void _onSearchChanged(String v) {
    _debounce?.cancel();
    final q = v.trim();
    _debounce = Timer(const Duration(milliseconds: 500), () {
      if (mounted) setState(() => _query = q);
    });
  }

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  void _openDetail(int id) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _TicketSheet(ticketId: id),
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
    } else if (status == 'waiting_customer') {
      bg = const Color(0xFFFCE7F3);
      fg = const Color(0xFF9D174D);
    } else if (status == 'resolved') {
      bg = const Color(0xFFDCFCE7);
      fg = const Color(0xFF166534);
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

  Widget _priorityChip(String p) {
    var bg = const Color(0xFFEFF6FF);
    var fg = const Color(0xFF1E40AF);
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

  Widget _ticketCard(Map<String, dynamic> t) {
    final id = (t['id'] as num?)?.toInt() ?? 0;
    final status = t['status']?.toString() ?? '';
    final priority = t['priority']?.toString() ?? '';
    final assigned = t['assigned_name']?.toString() ?? '';
    final sla = t['sla_deadline']?.toString() ?? '';
    final overdue = sla.isNotEmpty &&
        DateTime.tryParse(sla) != null &&
        DateTime.parse(sla).isBefore(DateTime.now()) &&
        status != 'resolved' &&
        status != 'closed';
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
            color: overdue ? Colors.red.shade300 : Theme.of(context).dividerColor),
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
                    child: Text(t['subject']?.toString() ?? '',
                        style: const TextStyle(
                            fontSize: 15, fontWeight: FontWeight.w700)),
                  ),
                  const SizedBox(width: 6),
                  _priorityChip(priority),
                ],
              ),
              const SizedBox(height: 2),
              Text(
                '${t['ticket_number']?.toString() ?? ''} · ${t['customer_name']?.toString() ?? ''} · ${_shortDate(t['created_at'])}',
                style: const TextStyle(fontSize: 12, color: Colors.black54),
              ),
              const SizedBox(height: 6),
              Wrap(
                spacing: 6,
                runSpacing: 4,
                crossAxisAlignment: WrapCrossAlignment.center,
                children: [
                  _statusChip(status),
                  if (assigned.isNotEmpty)
                    Text(AppLocalizations.of(context).assignedToLabel(assigned),
                        style: const TextStyle(fontSize: 11)),
                  Text(AppLocalizations.of(context).repliesCount((t['reply_count'] ?? 0) as Object),
                      style: const TextStyle(fontSize: 11, color: Colors.black54)),
                  if (overdue)
                    Text(AppLocalizations.of(context).slaOverdue,
                        style: const TextStyle(
                            fontSize: 10,
                            color: Colors.red,
                            fontWeight: FontWeight.w700)),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(supportTicketsProvider(_key));
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(supportTicketsProvider(_key)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              'Support Tickets',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              'Saare customer tickets. Card tap karke thread, reply, assign aur status dekhein.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: TextField(
              controller: _searchController,
              decoration: InputDecoration(
                hintText: AppLocalizations.of(context).searchSubjectOrTicketNumber,
                prefixIcon: const Icon(Icons.search),
                border: const OutlineInputBorder(),
                isDense: true,
              ),
              onChanged: _onSearchChanged,
            ),
          ),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: _ticketFilters.entries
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
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.fromLTRB(16, 6, 16, 0),
              children: const ['', 'high', 'medium', 'low']
                  .map(
                    (p) => Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: FilterChip(
                        label: Text(p.isEmpty
                            ? 'Any priority'
                            : 'Priority: ${p[0].toUpperCase()}${p.substring(1)}'),
                        selected: _priority == p,
                        onSelected: (_) =>
                            setState(() => _priority = p),
                      ),
                    ),
                  )
                  .toList(),
            ),
          ),
          Expanded(
            child: async.when(
              data: (data) {
                final tickets =
                    (data['tickets'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final total = (data['total'] as num?)?.toInt() ?? tickets.length;
                if (tickets.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.support_agent_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      const Center(
                        child: Text(
                          'Is filter me koi ticket nahi hai.',
                          style: TextStyle(color: Colors.black54),
                        ),
                      ),
                    ],
                  );
                }
                return ListView.builder(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
                  itemCount: tickets.length + 1,
                  itemBuilder: (context, i) {
                    if (i == tickets.length) {
                      return Padding(
                        padding: const EdgeInsets.symmetric(vertical: 8),
                        child: Center(
                          child: Text(AppLocalizations.of(context).showingCountOfTotal(tickets.length, total),
                              style: const TextStyle(
                                  fontSize: 12, color: Colors.black54)),
                        ),
                      );
                    }
                    return _ticketCard(tickets[i]);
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
                          ref.invalidate(supportTicketsProvider(_key)),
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

class _TicketSheet extends ConsumerStatefulWidget {
  final int ticketId;
  const _TicketSheet({required this.ticketId});

  @override
  ConsumerState<_TicketSheet> createState() => _TicketSheetState();
}

class _TicketSheetState extends ConsumerState<_TicketSheet> {
  final _replyController = TextEditingController();
  bool _busy = false;

  @override
  void dispose() {
    _replyController.dispose();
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
    ref.invalidate(supportTicketDetailProvider(widget.ticketId));
    ref.invalidate(supportTicketsProvider);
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
      AppLogger.error('Support ticket action failed', e);
      _snack('Action nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _reply() async {
    final message = _replyController.text.trim();
    if (message.isEmpty) {
      _snack('Message zaroori hai', ok: false);
      return;
    }
    await _post('/admin/support-tickets/${widget.ticketId}/reply',
        {'message': message}, 'Reply sent');
    _replyController.clear();
  }

  Future<void> _assignDialog(List<Map<String, dynamic>> staff,
      int? currentAssigned) async {
    final picked = await showDialog<Object?>(
      context: context,
      builder: (dialogContext) => SimpleDialog(
        title: Text(AppLocalizations.of(context).assignTicketTitle),
        children: [
          SimpleDialogOption(
            onPressed: () => Navigator.of(dialogContext).pop('__unassign__'),
            child: Text(AppLocalizations.of(context).unassignLabel,
                style: const TextStyle(color: Colors.red)),
          ),
          for (final s in staff)
            SimpleDialogOption(
              onPressed: () => Navigator.of(dialogContext).pop(s['id']),
              child: Row(
                children: [
                  Expanded(
                    child: Text('${s['name']} (${s['role']})',
                        overflow: TextOverflow.ellipsis),
                  ),
                  if ((s['id'] as num?)?.toInt() == currentAssigned)
                    const Icon(Icons.check, size: 16),
                ],
              ),
            ),
        ],
      ),
    );
    if (picked == null || !mounted) return;
    if (picked == '__unassign__') {
      await _post('/admin/support-tickets/${widget.ticketId}/assign',
          {'assigned_to': null}, 'Ticket unassigned');
    } else {
      await _post('/admin/support-tickets/${widget.ticketId}/assign',
          {'assigned_to': picked}, 'Ticket assigned');
    }
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(supportTicketDetailProvider(widget.ticketId));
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
              final ticket = Map<String, dynamic>.from(data['ticket'] as Map);
              final replies =
                  (data['replies'] as List?)?.cast<Map<String, dynamic>>() ??
                      <Map<String, dynamic>>[];
              final staff =
                  (data['staff'] as List?)?.cast<Map<String, dynamic>>() ??
                      <Map<String, dynamic>>[];
              final status = ticket['status']?.toString() ?? '';
              final assignedTo = (ticket['assigned_to'] as num?)?.toInt();
              final canReply = status != 'resolved' && status != 'closed';
              return ListView(
                controller: scrollController,
                padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
                children: [
                  Text(ticket['subject']?.toString() ?? '',
                      style: const TextStyle(
                          fontSize: 18, fontWeight: FontWeight.w800)),
                  Text(
                    '${ticket['ticket_number']?.toString() ?? ''} · ${_ticketFilters[status] ?? status} · ${ticket['priority']?.toString() ?? ''}',
                    style:
                        const TextStyle(fontSize: 12, color: Colors.black54),
                  ),
                  const SizedBox(height: 12),
                  _metaRow('Customer',
                      ticket['customer_name']?.toString() ?? '-'),
                  _metaRow('Email',
                      ticket['customer_email']?.toString() ?? '-'),
                  _metaRow('Phone',
                      ticket['customer_phone']?.toString() ?? '-'),
                  _metaRow('Assigned',
                      (ticket['assigned_name']?.toString() ?? '').isNotEmpty
                          ? ticket['assigned_name'].toString()
                          : 'Unassigned'),
                  _metaRow('Created',
                      _shortDateTime(ticket['created_at'])),
                  if ((ticket['sla_deadline']?.toString() ?? '').isNotEmpty)
                    _metaRow('SLA Deadline',
                        _shortDateTime(ticket['sla_deadline'])),
                  if ((ticket['resolved_at']?.toString() ?? '').isNotEmpty)
                    _metaRow('Resolved',
                        _shortDateTime(ticket['resolved_at'])),
                  if (ticket['satisfaction_rating'] != null)
                    _metaRow('Customer Rating',
                        '${ticket['satisfaction_rating']} / 5'),
                  const SizedBox(height: 8),
                  Text(AppLocalizations.of(context).messageLabelSimple,
                      style: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w700,
                          color: Colors.black54)),
                  const SizedBox(height: 4),
                  Text(ticket['message']?.toString() ?? '',
                      style: const TextStyle(fontSize: 14)),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      Expanded(
                        child: Text(AppLocalizations.of(context).threadLabel,
                            style: const TextStyle(
                                fontSize: 15, fontWeight: FontWeight.w800)),
                      ),
                      OutlinedButton.icon(
                        onPressed: _busy
                            ? null
                            : () => _assignDialog(staff, assignedTo),
                        icon: const Icon(Icons.person_add_outlined, size: 16),
                        label: Text(AppLocalizations.of(context).assignLabel),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  for (final r in replies)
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
                                  '${r['user_name']?.toString() ?? ''}${r['is_admin'] == true ? ' · STAFF' : ''}',
                                  style: const TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.w700),
                                ),
                              ),
                              Text(_shortDateTime(r['created_at']),
                                  style: const TextStyle(
                                      fontSize: 11, color: Colors.black54)),
                            ],
                          ),
                          const SizedBox(height: 4),
                          Text(r['message']?.toString() ?? '',
                              style: const TextStyle(fontSize: 13)),
                        ],
                      ),
                    ),
                  const SizedBox(height: 8),
                  if (canReply) ...[
                    TextField(
                      controller: _replyController,
                      minLines: 2,
                      maxLines: 5,
                      decoration: InputDecoration(
                        labelText: AppLocalizations.of(context).staffReplyHint,
                        border: const OutlineInputBorder(),
                      ),
                    ),
                    const SizedBox(height: 8),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        onPressed: _busy ? null : _reply,
                        child: Text(AppLocalizations.of(context).sendReply),
                      ),
                    ),
                  ] else
                    const Text(
                        'Resolved/closed ticket par reply band hai (web parity).',
                        style: TextStyle(color: Colors.black54)),
                  const SizedBox(height: 16),
                  Text(AppLocalizations.of(context).changeStatus,
                      style: const TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: _ticketStatuses.entries
                        .map((e) => ChoiceChip(
                              label: Text(e.value),
                              selected: status == e.key,
                              selectedColor: AppTheme.primaryColor,
                              labelStyle: TextStyle(
                                color: status == e.key
                                    ? Colors.white
                                    : Colors.black87,
                                fontWeight: FontWeight.w600,
                              ),
                              onSelected: _busy
                                  ? null
                                  : (_) => _post(
                                      '/admin/support-tickets/${widget.ticketId}/status',
                                      {'status': e.key},
                                      'Status updated'),
                            ))
                        .toList(),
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

