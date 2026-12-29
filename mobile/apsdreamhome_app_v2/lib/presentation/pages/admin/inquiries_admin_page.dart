import 'dart:async';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin Enquiries desk — same queue as the web /admin/inquiries
/// desk (inquiries table). Admins triage new enquiries, assign owners,
/// record follow-ups and move status — all server-guarded transitions.
final inquiriesProvider =
    FutureProvider.autoDispose.family<List<Map<String, dynamic>>, String>(
        (ref, status) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/inquiries?status=$status');
  if (res['success'] == true && res['data'] is List) {
    return (res['data'] as List)
        .cast<Map<String, dynamic>>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
  }
  throw Exception(res['error']?.toString() ?? 'Enquiries load nahi hui');
});

const _statusTabs = <String, String>{
  'new': 'New',
  'pending': 'Pending',
  'contacted': 'Contacted',
  'in_progress': 'In Progress',
  'completed': 'Completed',
  'closed': 'Closed',
  'all': 'All',
};

class InquiriesAdminPage extends ConsumerStatefulWidget {
  const InquiriesAdminPage({super.key});

  @override
  ConsumerState<InquiriesAdminPage> createState() =>
      _InquiriesAdminPageState();
}

class _InquiriesAdminPageState extends ConsumerState<InquiriesAdminPage> {
  String _status = 'new';
  int? _busyId;

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  (String, String)? _nextStatus(String status) => switch (status) {
        'new' || 'pending' => ('contacted', 'Mark Contacted'),
        'contacted' => ('in_progress', 'In Progress'),
        'in_progress' => ('completed', 'Complete'),
        _ => null,
      };

  Future<void> _postAction(int id, Map<String, dynamic> body,
      String successMsg) async {
    setState(() => _busyId = id);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post('/admin/inquiries/$id/action', data: body);
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
              content: Text(res['message']?.toString() ?? successMsg),
              backgroundColor: const Color(0xFF15803D)),
        );
        ref.invalidate(inquiriesProvider(_status));
        ref.invalidate(inquiriesProvider('new'));
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
              content:
                  Text(res['error']?.toString() ?? 'Action save nahi hua'),
              backgroundColor: Colors.red),
        );
      }
    } catch (e) {
      AppLogger.error('Inquiry action failed', e);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
              content: Text(AppLocalizations.of(context).actionSaveFailedWithError('$e')),
              backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _busyId = null);
    }
  }

  Future<void> _setStatus(Map<String, dynamic> item, String status) async {
    final id = (item['id'] as num?)?.toInt() ?? 0;
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).statusChangeQuestion),
        content: Text(
            '${item['name'] ?? 'Enquiry'} ka status "$status" ho jayega.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF0B194C)),
            child:
                Text(AppLocalizations.of(context).confirmAction, style: const TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
    if (ok != true || !mounted) return;
    await _postAction(id, {'action': 'status', 'status': status}, 'Status updated');
  }

  Future<void> _assign(Map<String, dynamic> item) async {
    final id = (item['id'] as num?)?.toInt() ?? 0;
    final picked = await showDialog<Map<String, dynamic>>(
      context: context,
      builder: (_) => const _AssigneePickerDialog(),
    );
    if (picked == null || !mounted) return;
    await _postAction(
      id,
      {
        'action': 'assign',
        'assigned_to': (picked['id'] as num?)?.toInt() ?? 0,
      },
      'Assigned',
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(inquiriesProvider(_status));
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(inquiriesProvider(_status)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              'Enquiries',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              'Website aur app se aayi enquiries. Assign karke owner tay karein, follow-up record karein, status aage badhayein.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: _statusTabs.entries
                  .map(
                    (e) => Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: ChoiceChip(
                        label: Text(e.value),
                        selected: _status == e.key,
                        selectedColor: AppTheme.primaryColor,
                        labelStyle: TextStyle(
                          color:
                              _status == e.key ? Colors.white : Colors.black87,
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
              data: (items) {
                if (items.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.mark_email_read_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(
                          _status == 'new'
                              ? 'Koi nayi enquiry nahi hai.'
                              : 'Is filter me koi enquiry nahi hai.',
                          style: const TextStyle(color: Colors.black54),
                        ),
                      ),
                    ],
                  );
                }
                return ListView.builder(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
                  itemCount: items.length,
                  itemBuilder: (context, i) => _card(items[i]),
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
                          ref.invalidate(inquiriesProvider(_status)),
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

  Widget _chip(String text, Color bg, Color fg) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(20)),
      child: Text(text,
          style: TextStyle(
              fontSize: 10, color: fg, fontWeight: FontWeight.w700)),
    );
  }

  Widget _card(Map<String, dynamic> r) {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final status = r['status']?.toString() ?? '';
    final busy = _busyId == id;
    final priority = r['priority']?.toString() ?? '';
    final (Color pBg, Color pFg) = switch (priority) {
      'high' => (const Color(0xFFFEE2E2), const Color(0xFF991B1B)),
      'low' => (const Color(0xFFE5E7EB), const Color(0xFF374151)),
      _ => (const Color(0xFFFEF3C7), const Color(0xFF92400E)),
    };
    final next = _nextStatus(status);
    final terminal = status == 'completed' || status == 'closed';
    final phone = r['phone']?.toString() ?? '';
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
                    Text(r['name']?.toString() ?? 'Enquiry',
                        style: const TextStyle(
                            fontSize: 15, fontWeight: FontWeight.w700)),
                    Text(
                      [phone, r['email']?.toString() ?? '']
                          .where((e) => e.isNotEmpty)
                          .join(' · '),
                      style:
                          const TextStyle(fontSize: 12, color: Colors.black54),
                    ),
                  ],
                ),
              ),
              _chip(statusLabel(AppLocalizations.of(context), status), const Color(0xFFEFF6FF),
                  const Color(0xFF1E40AF)),
            ],
          ),
          const SizedBox(height: 8),
          if ((r['subject']?.toString() ?? '').isNotEmpty)
            Text(r['subject']?.toString() ?? '',
                style: const TextStyle(
                    fontSize: 13, fontWeight: FontWeight.w600)),
          Text(
            r['message']?.toString() ?? '',
            maxLines: 4,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(fontSize: 13),
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 6,
            runSpacing: 6,
            children: [
              _chip((r['type']?.toString() ?? 'general').toUpperCase(),
                  const Color(0xFFF3E8FF), const Color(0xFF6B21A8)),
              if (priority.isNotEmpty)
                _chip(priority.toUpperCase(), pBg, pFg),
              _chip(
                  r['assigned_name'] != null
                      ? 'ASSIGNED: ${r['assigned_name']} (${r['assigned_role'] ?? ''})'
                      : 'UNASSIGNED',
                  const Color(0xFFE5E7EB),
                  const Color(0xFF374151)),
              _chip('FOLLOW-UPS: ${r['followup_count'] ?? 0}',
                  const Color(0xFFEFF6FF), const Color(0xFF1E40AF)),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            'Aayi: ${_shortDate(r['created_at'])}'
            '${r['last_followup_at'] != null ? ' · Last follow-up: ${_shortDate(r['last_followup_at'])}' : ''}',
            style: const TextStyle(fontSize: 12, color: Colors.black54),
          ),
          if (!terminal) ...[
            const SizedBox(height: 12),
            Row(
              children: [
                if (phone.isNotEmpty)
                  IconButton(
                    icon: const Icon(Icons.phone, color: Color(0xFF15803D)),
                    tooltip: AppLocalizations.of(context).callLabel,
                    onPressed: () async {
                      final uri =
                          Uri.parse('tel:${phone.replaceAll(' ', '')}');
                      if (await canLaunchUrl(uri)) {
                        await launchUrl(uri);
                      }
                    },
                  ),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: busy
                        ? null
                        : () => _postAction(
                            id, {'action': 'followup'}, 'Follow-up recorded'),
                    icon: const Icon(Icons.done_all, size: 18),
                    label: Text(AppLocalizations.of(context).followUpLabel),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: busy ? null : () => _assign(r),
                    icon: const Icon(Icons.person_add_alt, size: 18),
                    label: Text(AppLocalizations.of(context).assignLabel),
                  ),
                ),
              ],
            ),
            if (next != null) ...[
              const SizedBox(height: 8),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: busy ? null : () => _setStatus(r, next.$1),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF0B194C),
                    padding: const EdgeInsets.symmetric(vertical: 10),
                  ),
                  child: busy
                      ? const SizedBox(
                          width: 16,
                          height: 16,
                          child: CircularProgressIndicator(
                              strokeWidth: 2, color: Colors.white),
                        )
                      : Text(next.$2,
                          style: const TextStyle(color: Colors.white)),
                ),
              ),
            ],
          ],
        ],
      ),
    );
  }
}

/// Assignee picker: searches the existing admin users endpoint
/// (name/phone/email) and returns the chosen user map.
class _AssigneePickerDialog extends StatefulWidget {
  const _AssigneePickerDialog();

  @override
  State<_AssigneePickerDialog> createState() => _AssigneePickerDialogState();
}

class _AssigneePickerDialogState extends State<_AssigneePickerDialog> {
  final _searchController = TextEditingController();
  Timer? _timer;
  List<Map<String, dynamic>> _results = [];
  bool _loading = false;
  bool _searched = false;

  @override
  void dispose() {
    _timer?.cancel();
    _searchController.dispose();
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
      final res = await api.get(
          '/admin/users?search=${Uri.encodeComponent(q)}&limit=20');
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
              controller: _searchController,
              onChanged: _onChanged,
              decoration: InputDecoration(
                labelText: AppLocalizations.of(context).searchNamePhoneEmail,
                prefixIcon: const Icon(Icons.search),
                border: const OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 10),
            if (_loading)
              const Padding(
                padding: EdgeInsets.all(16),
                child: Center(child: CircularProgressIndicator()),
              )
            else if (_searched && _results.isEmpty)
              Padding(
                padding: const EdgeInsets.all(16),
                child: Text(AppLocalizations.of(context).noUserFound,
                    style: const TextStyle(color: Colors.black54)),
              )
            else
              Flexible(
                child: ListView.builder(
                  shrinkWrap: true,
                  itemCount: _results.length,
                  itemBuilder: (context, i) {
                    final u = _results[i];
                    return ListTile(
                      dense: true,
                      leading: const Icon(Icons.person_outline),
                      title: Text(u['name']?.toString() ?? ''),
                      subtitle: Text(
                          '${u['role']?.toString() ?? ''} · ${u['phone']?.toString() ?? ''}'),
                      trailing: (u['status']?.toString() ?? '') == 'active'
                          ? const Icon(Icons.check_circle,
                              color: Color(0xFF15803D), size: 18)
                          : const Icon(Icons.block,
                              color: Colors.red, size: 18),
                      onTap: (u['status']?.toString() ?? '') == 'active'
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
          onPressed: () => Navigator.of(context).pop(null),
          child: Text(AppLocalizations.of(context).cancelLabel),
        ),
      ],
    );
  }
}

