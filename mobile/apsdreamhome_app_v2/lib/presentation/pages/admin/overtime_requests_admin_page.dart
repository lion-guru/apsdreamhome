import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for Overtime Requests (web
/// /admin/shift-roster/overtime-requests): pending overtime queue with
/// approve/reject + remarks. The web list query uses the reserved word
/// `or` as an alias so its status-filtered lists silently render empty;
/// the mobile endpoint uses a correct alias.
final overtimeRequestsProvider =
    FutureProvider.autoDispose.family<List<Map<String, dynamic>>, String>(
        (ref, status) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get(
      '/admin/overtime-requests?status=${Uri.encodeComponent(status)}');
  if (res['success'] == true && res['data'] is Map) {
    final data = Map<String, dynamic>.from(res['data'] as Map);
    return (data['requests'] as List?)?.cast<Map<String, dynamic>>() ??
        <Map<String, dynamic>>[];
  }
  throw Exception(res['error']?.toString() ?? 'Overtime requests load nahi hui');
});

const _otFilters = <String, String>{
  'pending': 'Pending',
  'approved': 'Approved',
  'rejected': 'Rejected',
  'all': 'All',
};

class OvertimeRequestsAdminPage extends ConsumerStatefulWidget {
  const OvertimeRequestsAdminPage({super.key});

  @override
  ConsumerState<OvertimeRequestsAdminPage> createState() =>
      _OvertimeRequestsAdminPageState();
}

class _OvertimeRequestsAdminPageState
    extends ConsumerState<OvertimeRequestsAdminPage> {
  String _status = 'pending';
  int? _busyId;
  final _moneyFmt = NumberFormat('#,##0', 'en_IN');

  String _money(dynamic v) {
    final n = (v is num) ? v.toDouble() : (double.tryParse('$v') ?? 0);
    return '₹${_moneyFmt.format(n)}';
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

  Future<void> _act(Map<String, dynamic> r, String action) async {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final remarksController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(action == 'approve' ? 'Overtime approve karein?' : 'Overtime reject karein?'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
                '${r['employee_name'] ?? 'Employee'} ki ${r['hours'] ?? 0} hrs overtime (${_money(r['amount'])}) $action hogi.'),
            const SizedBox(height: 12),
            TextField(
              controller: remarksController,
              maxLength: 500,
              decoration: const InputDecoration(
                labelText: 'Remarks (optional)',
                border: OutlineInputBorder(),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            style: ElevatedButton.styleFrom(
              backgroundColor:
                  action == 'approve' ? const Color(0xFF15803D) : Colors.red,
            ),
            child: Text(action == 'approve' ? 'Approve' : 'Reject',
                style: const TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      remarksController.dispose();
      return;
    }
    setState(() => _busyId = id);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post('/admin/overtime-requests/$id/action',
          data: {
            'action': action,
            'remarks': remarksController.text.trim(),
          });
      if (!mounted) return;
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Done', ok: true);
        ref.invalidate(overtimeRequestsProvider(_status));
        ref.invalidate(overtimeRequestsProvider('pending'));
      } else {
        _snack(res['error']?.toString() ?? 'Action nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('Overtime action failed', e);
      _snack('Action nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busyId = null);
      remarksController.dispose();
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
      child: Text(status.toUpperCase(),
          style:
              TextStyle(fontSize: 10, color: fg, fontWeight: FontWeight.w700)),
    );
  }

  Widget _card(Map<String, dynamic> r, int? busyId) {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final busy = busyId == id;
    final status = r['status']?.toString() ?? '';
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
                      (r['employee_name']?.toString() ?? '').isNotEmpty
                          ? r['employee_name'].toString()
                          : 'Employee #${r['employee_id']}',
                      style: const TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w700),
                    ),
                    Text(
                      '${r['employee_code']?.toString() ?? ''}${(r['department']?.toString() ?? '').isNotEmpty ? ' · ${r['department']}' : ''}${(r['designation']?.toString() ?? '').isNotEmpty ? ' · ${r['designation']}' : ''}',
                      style: const TextStyle(
                          fontSize: 12, color: Colors.black54),
                    ),
                  ],
                ),
              ),
              _statusChip(status),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            '${_shortDate(r['overtime_date'])} · ${r['hours'] ?? 0} hrs · ${_money(r['amount'])} (x${r['rate_multiplier'] ?? 1})',
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
          ),
          if ((r['reason']?.toString() ?? '').isNotEmpty)
            Text(r['reason'].toString(),
                style: const TextStyle(fontSize: 12)),
          if ((r['remarks']?.toString() ?? '').isNotEmpty)
            Text('Remarks: ${r['remarks']}',
                style:
                    const TextStyle(fontSize: 12, color: Colors.black54)),
          if ((r['approver_name']?.toString() ?? '').isNotEmpty)
            Text('Decided by ${r['approver_name']}',
                style:
                    const TextStyle(fontSize: 12, color: Colors.black54)),
          if (status == 'pending') ...[
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton(
                    onPressed: busy ? null : () => _act(r, 'approve'),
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
                        : const Text('Approve',
                            style: TextStyle(color: Colors.white)),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton(
                    onPressed: busy ? null : () => _act(r, 'reject'),
                    style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Colors.red),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                    ),
                    child: const Text('Reject',
                        style: TextStyle(color: Colors.red)),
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
    final async = ref.watch(overtimeRequestsProvider(_status));
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(overtimeRequestsProvider(_status)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              'Overtime Requests',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              'Employee overtime approve ya reject karein. Approve/Reject pending request par hi chalta hai.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: _otFilters.entries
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
          Expanded(
            child: async.when(
              data: (requests) {
                if (requests.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.more_time_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(
                          _status == 'pending'
                              ? 'Koi pending overtime request nahi hai.'
                              : 'Is filter me koi overtime request nahi hai.',
                          style: const TextStyle(color: Colors.black54),
                        ),
                      ),
                    ],
                  );
                }
                return ListView.builder(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
                  itemCount: requests.length,
                  itemBuilder: (context, i) => _card(requests[i], _busyId),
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
                      onPressed: () =>
                          ref.invalidate(overtimeRequestsProvider(_status)),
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
