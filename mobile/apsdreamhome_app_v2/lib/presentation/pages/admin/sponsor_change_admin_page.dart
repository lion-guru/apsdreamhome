import 'dart:async';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for sponsor (upline) transfer requests — same data and
/// decisions as the web desk (/admin/sponsor-change-requests). Members
/// submit a reasoned request from the app; nothing changes until an admin
/// approves here (approval moves the member's whole subtree atomically
/// server-side). Rejecting is safe: the member is notified via history and
/// gets a fresh request after the 30-day cooldown.
final sponsorChangeRequestsProvider =
    FutureProvider.autoDispose.family<List<Map<String, dynamic>>, String>(
        (ref, status) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/sponsor-change-requests?status=$status');
  if (res['success'] == true && res['data'] is List) {
    return (res['data'] as List)
        .cast<Map<String, dynamic>>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
  }
  throw Exception(res['error']?.toString() ?? 'Requests load nahi hui');
});

const _statusTabs = <String, String>{
  'pending': 'Pending',
  'approved': 'Approved',
  'rejected': 'Rejected',
  'cancelled': 'Cancelled',
  'all': 'All',
};

class SponsorChangeAdminPage extends ConsumerStatefulWidget {
  const SponsorChangeAdminPage({super.key});

  @override
  ConsumerState<SponsorChangeAdminPage> createState() =>
      _SponsorChangeAdminPageState();
}

class _SponsorChangeAdminPageState
    extends ConsumerState<SponsorChangeAdminPage> {
  String _status = 'pending';
  int? _busyId;

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  Future<void> _decide(Map<String, dynamic> item, bool approve) async {
    final id = (item['id'] as num?)?.toInt() ?? 0;
    final noteController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(approve ? 'Approve transfer?' : 'Reject request?'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              approve
                  ? '${item['requester_name'] ?? 'Member'} ka sponsor '
                      '${item['to_sponsor_name'] ?? ''} (${item['to_sponsor_code'] ?? ''}) '
                      'ho jayega aur poori team (${item['subtree_size'] ?? 1} members) saath move hogi.'
                  : '${item['requester_name'] ?? 'Member'} ki request reject hogi. '
                      'Nayi request 30 din baad hi aa sakegi.',
            ),
            const SizedBox(height: 12),
            TextField(
              controller: noteController,
              maxLength: 500,
              decoration: InputDecoration(
                labelText: AppLocalizations.of(context).reviewNoteOptional,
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
            onPressed: () => Navigator.of(dialogContext).pop(true),
            style: ElevatedButton.styleFrom(
              backgroundColor: approve ? const Color(0xFF15803D) : Colors.red,
            ),
            child: Text(approve ? 'Approve' : 'Reject',
                style: const TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    setState(() => _busyId = id);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post(
        '/admin/sponsor-change-requests/$id/decide',
        data: {
          'action': approve ? 'approve' : 'reject',
          'note': noteController.text.trim(),
        },
      );
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ??
                (approve ? 'Approved aur executed' : 'Rejected')),
            backgroundColor: approve ? const Color(0xFF15803D) : Colors.red,
          ),
        );
        ref.invalidate(sponsorChangeRequestsProvider(_status));
        ref.invalidate(sponsorChangeRequestsProvider('pending'));
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? 'Decision save nahi hua'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      AppLogger.error('Sponsor change decide failed', e);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).decisionSaveFailedWithError('$e')), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _busyId = null);
      noteController.dispose();
    }
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(sponsorChangeRequestsProvider(_status));
    return RefreshIndicator(
      onRefresh: () async =>
          ref.invalidate(sponsorChangeRequestsProvider(_status)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              'Sponsor Change Requests',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              'Member reason ke saath sponsor change maangta hai. Approve = poori team saath move. Bina approval sponsor kabhi nahi badalta.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Align(
              alignment: Alignment.centerLeft,
              child: OutlinedButton.icon(
                onPressed: () async {
                  final done = await showDialog<bool>(
                    context: context,
                    builder: (_) => const _AdminTransferDialog(),
                  );
                  if (done == true && mounted) {
                    ref.invalidate(sponsorChangeRequestsProvider(_status));
                    ref.invalidate(sponsorChangeRequestsProvider('pending'));
                    ref.invalidate(sponsorChangeRequestsProvider('approved'));
                  }
                },
                icon: const Icon(Icons.swap_horiz, size: 18),
                label: Text(AppLocalizations.of(context).adminTransferWithoutRequest),
              ),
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
                          color: _status == e.key ? Colors.white : Colors.black87,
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
                      const Icon(Icons.inbox_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(
                          _status == 'pending'
                              ? 'Koi pending sponsor change request nahi hai.'
                              : 'Is filter me koi request nahi hai.',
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
                      onPressed: () => ref
                          .invalidate(sponsorChangeRequestsProvider(_status)),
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

  Widget _card(Map<String, dynamic> r) {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final status = r['status']?.toString() ?? '';
    final busy = _busyId == id;
    final (Color chipBg, Color chipFg) = switch (status) {
      'approved' => (const Color(0xFFDCFCE7), const Color(0xFF166534)),
      'rejected' => (const Color(0xFFFEE2E2), const Color(0xFF991B1B)),
      'cancelled' => (const Color(0xFFE5E7EB), const Color(0xFF374151)),
      _ => (const Color(0xFFFEF3C7), const Color(0xFF92400E)),
    };
    final note = r['review_note']?.toString() ?? '';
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
                    Text(
                      r['requester_name']?.toString() ??
                          'Member #${r['user_id']}',
                      style: const TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w700),
                    ),
                    Text(
                      '${r['requester_phone']?.toString() ?? ''} · ${r['requester_role']?.toString() ?? ''}',
                      style:
                          const TextStyle(fontSize: 12, color: Colors.black54),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                    color: chipBg, borderRadius: BorderRadius.circular(20)),
                child: Text(statusLabel(AppLocalizations.of(context), status),
                    style: TextStyle(
                        fontSize: 10, color: chipFg, fontWeight: FontWeight.w700)),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            'From: ${r['from_sponsor_name']?.toString() ?? '—'} (${r['from_sponsor_code']?.toString() ?? '—'})',
            style: const TextStyle(fontSize: 13),
          ),
          Text(
            'To: ${r['to_sponsor_name']?.toString() ?? '—'} (${r['to_sponsor_code']?.toString() ?? ''})',
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
          ),
          const SizedBox(height: 8),
          Text(
            r['category_label']?.toString() ??
                r['category']?.toString() ??
                '',
            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
          ),
          Text(r['reason']?.toString() ?? '',
              style: const TextStyle(fontSize: 13)),
          const SizedBox(height: 8),
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: const Color(0xFFEFF6FF),
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(color: const Color(0xFFBFDBFE)),
                ),
                child: Text(
                  'Team size: ${r['subtree_size'] ?? 1} member(s) move honge',
                  style: const TextStyle(
                      fontSize: 11,
                      color: Color(0xFF1E40AF),
                      fontWeight: FontWeight.w600),
                ),
              ),
              const SizedBox(width: 8),
              Text(_shortDate(r['created_at']),
                  style: const TextStyle(fontSize: 12, color: Colors.black54)),
              if (status == 'pending') ...[
                const SizedBox(width: 8),
                Builder(builder: (context) {
                  final created =
                      DateTime.tryParse(r['created_at']?.toString() ?? '');
                  final days = created == null
                      ? 0
                      : DateTime.now().difference(created).inDays;
                  if (days < 7) return const SizedBox.shrink();
                  final critical = days >= 30;
                  return Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                      color:
                          critical ? const Color(0xFFFEE2E2) : const Color(0xFFFEF3C7),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      '$days din pending',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        color: critical
                            ? const Color(0xFF991B1B)
                            : const Color(0xFF92400E),
                      ),
                    ),
                  );
                }),
              ],
            ],
          ),
          if (note.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Text(AppLocalizations.of(context).adminNotePrefix(note),
                  style: const TextStyle(fontSize: 12, color: Colors.black54)),
            ),
          if (status == 'pending') ...[
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: busy ? null : () => _decide(r, true),
                    icon: busy
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(
                                strokeWidth: 2, color: Colors.white),
                          )
                        : const Icon(Icons.check, color: Colors.white, size: 18),
                    label: Text(AppLocalizations.of(context).approveLabel,
                        style: const TextStyle(color: Colors.white)),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF15803D),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: busy ? null : () => _decide(r, false),
                    icon: const Icon(Icons.close, color: Colors.red, size: 18),
                    label: Text(AppLocalizations.of(context).rejectLabel,
                        style: const TextStyle(color: Colors.red)),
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
}

/// Admin-initiated transfer dialog (company reassignment): enter the
/// member's own referral code + the new sponsor's code, confirm the names
/// via the same live lookup used elsewhere, then execute. The server
/// creates the audited request and runs the identical transfer path.
class _AdminTransferDialog extends StatefulWidget {
  const _AdminTransferDialog();

  @override
  State<_AdminTransferDialog> createState() => _AdminTransferDialogState();
}

class _AdminTransferDialogState extends State<_AdminTransferDialog> {
  final _memberController = TextEditingController();
  final _sponsorController = TextEditingController();
  final _noteController = TextEditingController();
  Timer? _timer;
  bool _busy = false;

  // key -> [displayName, isInvalid, isLooking]
  final Map<String, List<dynamic>> _lookups = {};

  @override
  void dispose() {
    _timer?.cancel();
    _memberController.dispose();
    _sponsorController.dispose();
    _noteController.dispose();
    super.dispose();
  }

  void _onCodeChanged(String key, String value) {
    final code = value.trim().toUpperCase();
    _timer?.cancel();
    if (code.length < 4) {
      if (_lookups.containsKey(key)) {
        setState(() => _lookups.remove(key));
      }
      return;
    }
    setState(() => _lookups[key] = [null, false, true]);
    _timer = Timer(
        const Duration(milliseconds: 500), () => _resolve(key, code));
  }

  Future<void> _resolve(String key, String code) async {
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api
          .get('/api/user/resolve-sponsor?ref=${Uri.encodeComponent(code)}');
      if (!mounted) return;
      final current = (key == 'member'
              ? _memberController.text
              : _sponsorController.text)
          .trim()
          .toUpperCase();
      if (current != code) return;
      final name = res['name']?.toString() ?? '';
      if (res['success'] == true && name.isNotEmpty) {
        final role = res['role']?.toString() ?? '';
        setState(() => _lookups[key] = [
              role.isNotEmpty ? '$name ($role)' : name,
              false,
              false
            ]);
      } else {
        setState(() => _lookups[key] = [null, true, false]);
      }
    } catch (_) {
      if (mounted) setState(() => _lookups[key] = [null, false, false]);
    }
  }

  Widget? _lookupLine(String key) {
    final v = _lookups[key];
    if (v == null) return null;
    if (v[2] == true) {
      return Padding(
        padding: const EdgeInsets.only(top: 6),
        child: Text(AppLocalizations.of(context).codeChecking,
            style: const TextStyle(fontSize: 12, color: Colors.black54)),
      );
    }
    if (v[1] == true) {
      return Padding(
        padding: const EdgeInsets.only(top: 6),
        child: Text(AppLocalizations.of(context).codeNotFoundCheck,
            style: const TextStyle(
                fontSize: 12,
                color: Colors.red,
                fontWeight: FontWeight.w600)),
      );
    }
    if (v[0] != null) {
      return Padding(
        padding: const EdgeInsets.only(top: 6),
        child: Text('✓ ${v[0]}',
            style: const TextStyle(
                fontSize: 12,
                color: Color(0xFF15803D),
                fontWeight: FontWeight.w600)),
      );
    }
    return null;
  }

  Future<void> _submit() async {
    final memberCode = _memberController.text.trim().toUpperCase();
    final sponsorCode = _sponsorController.text.trim().toUpperCase();
    if (memberCode.isEmpty || sponsorCode.isEmpty) {
      _snack('Member code aur naya sponsor code dono daalein', red: true);
      return;
    }
    setState(() => _busy = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post('/admin/sponsor-change/transfer', data: {
        'member_code': memberCode,
        'to_sponsor_code': sponsorCode,
        'note': _noteController.text.trim(),
      });
      if (!mounted) return;
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Transfer executed');
        Navigator.of(context).pop(true);
      } else {
        _snack(res['error']?.toString() ?? 'Transfer nahi hua', red: true);
      }
    } catch (e) {
      if (mounted) _snack('Transfer nahi hua: $e', red: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _snack(String msg, {bool red = false}) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
          content: Text(msg),
          backgroundColor: red ? Colors.red : const Color(0xFF15803D)),
    );
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: Text(AppLocalizations.of(context).adminTransfer),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Member request ka wait kiye bina seedha transfer hoga (company reassignment). Member aur purane sponsor dono ko notification jayegi.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _memberController,
              textCapitalization: TextCapitalization.characters,
              onChanged: (v) => _onCodeChanged('member', v),
              decoration: InputDecoration(
                labelText: AppLocalizations.of(context).memberCodeRequired,
                hintText: AppLocalizations.of(context).memberOwnReferralCodeHint,
                prefixIcon: const Icon(Icons.person_outline),
                border: const OutlineInputBorder(),
              ),
            ),
            if (_lookupLine('member') != null) _lookupLine('member')!,
            const SizedBox(height: 12),
            TextField(
              controller: _sponsorController,
              textCapitalization: TextCapitalization.characters,
              onChanged: (v) => _onCodeChanged('sponsor', v),
              decoration: InputDecoration(
                labelText: AppLocalizations.of(context).newSponsorCodeRequired,
                prefixIcon: const Icon(Icons.card_giftcard_outlined),
                border: const OutlineInputBorder(),
              ),
            ),
            if (_lookupLine('sponsor') != null) _lookupLine('sponsor')!,
            const SizedBox(height: 12),
            TextField(
              controller: _noteController,
              decoration: InputDecoration(
                labelText: AppLocalizations.of(context).auditNoteOptional,
                border: const OutlineInputBorder(),
              ),
            ),
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: _busy ? null : () => Navigator.of(context).pop(false),
          child: Text(AppLocalizations.of(context).cancelLabel),
        ),
        ElevatedButton(
          onPressed: _busy ? null : _submit,
          style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF0B194C)),
          child: Text(_busy ? 'Ho raha hai...' : 'Transfer Karein',
              style: const TextStyle(color: Colors.white)),
        ),
      ],
    );
  }
}

