import 'dart:async';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for owner/resale listings (web /admin/user-properties):
/// list with status/search filters and the same moderation actions -
/// approve, reject (reason required), verify, mark sold. Approve also
/// raises the LEGAL title-verification request; owner email goes out only
/// when the listing has an email, exactly like web.
final userPropertiesAdminProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
        (ref, key) async {
  final parts = key.split('|');
  final status = parts.isNotEmpty ? parts[0] : '';
  final search = parts.length > 1 ? parts.sublist(1).join('|') : '';
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get(
      '/admin/user-properties?status=${Uri.encodeComponent(status)}&search=${Uri.encodeComponent(search)}');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Listings load nahi hui');
});

const _upFilters = <String, String>{
  '': 'All',
  'pending': 'Pending',
  'verified': 'Verified',
  'approved': 'Approved',
  'rejected': 'Rejected',
  'sold': 'Sold',
};

class UserPropertiesAdminPage extends ConsumerStatefulWidget {
  const UserPropertiesAdminPage({super.key});

  @override
  ConsumerState<UserPropertiesAdminPage> createState() =>
      _UserPropertiesAdminPageState();
}

class _UserPropertiesAdminPageState
    extends ConsumerState<UserPropertiesAdminPage> {
  String _status = '';
  String _query = '';
  int? _busyId;
  final _searchController = TextEditingController();
  final _moneyFmt = NumberFormat('#,##0', 'en_IN');
  Timer? _debounce;

  @override
  void dispose() {
    _debounce?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  String get _key => '$_status|$_query';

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

  Future<void> _act(Map<String, dynamic> p, String action) async {
    final id = (p['id'] as num?)?.toInt() ?? 0;
    final notesController = TextEditingController();
    final isReject = action == 'reject';
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text('${action.replaceAll('_', ' ')} karein?'),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                  '${p['name'] ?? 'Listing'} (${_money(p['price'])}) - status "$action" hoga. Owner ko email ja sakti hai agar listing me email hai.'),
              if (action == 'approve') ...[
                const SizedBox(height: 6),
                Text(AppLocalizations.of(context).approveCreatesLegalTitleVerification,
                    style: const TextStyle(fontSize: 12)),
              ],
              const SizedBox(height: 12),
              TextField(
                controller: notesController,
                maxLength: 500,
                decoration: InputDecoration(
                  labelText: isReject ? 'Reject reason *' : 'Admin notes (optional)',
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
              if (isReject && notesController.text.trim().isEmpty) {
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
              backgroundColor: isReject ? Colors.red : const Color(0xFF15803D),
            ),
            child: Text(action.replaceAll('_', ' '),
                style: const TextStyle(color: Colors.white)),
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
      final res = await api.post('/admin/user-properties/$id/action', data: {
        'action': action,
        'admin_notes': notesController.text.trim(),
      });
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Done', ok: true);
        ref.invalidate(userPropertiesAdminProvider(_key));
      } else {
        _snack(res['error']?.toString() ?? 'Action nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('User property action failed', e);
      _snack('Action nahi hua: $e', ok: false);
    } finally {
      if (mounted) setState(() => _busyId = null);
      notesController.dispose();
    }
  }

  Widget _statusChip(String status) {
    var bg = const Color(0xFFFEF3C7);
    var fg = const Color(0xFF92400E);
    if (status == 'approved' || status == 'verified') {
      bg = const Color(0xFFDCFCE7);
      fg = const Color(0xFF166534);
    } else if (status == 'rejected') {
      bg = const Color(0xFFFEE2E2);
      fg = const Color(0xFF991B1B);
    } else if (status == 'sold') {
      bg = const Color(0xFFF1F5F9);
      fg = const Color(0xFF334155);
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

  Widget _card(Map<String, dynamic> p, int? busyId) {
    final id = (p['id'] as num?)?.toInt() ?? 0;
    final busy = busyId == id;
    final status = p['status']?.toString() ?? '';
    final notes = p['admin_notes']?.toString() ?? '';
    final where = [p['address'], p['city_name'], p['district_name']]
        .map((e) => e?.toString() ?? '')
        .where((e) => e.isNotEmpty)
        .join(', ');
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
                child: Text(p['name']?.toString() ?? '',
                    style: const TextStyle(
                        fontSize: 15, fontWeight: FontWeight.w700)),
              ),
              _statusChip(status),
            ],
          ),
          const SizedBox(height: 2),
          Text(
            '${p['owner_name']?.toString().isNotEmpty == true ? p['owner_name'] : p['phone'] ?? ''} · ${_money(p['price'])}${p['area_sqft'] != null ? ' · ${p['area_sqft']} sq.ft' : ''}',
            style: const TextStyle(fontSize: 12, color: Colors.black54),
          ),
          Text(
            '${p['property_type']?.toString() ?? ''} · ${p['listing_type']?.toString() ?? ''}${where.isNotEmpty ? ' · $where' : ''}',
            style: const TextStyle(fontSize: 12, color: Colors.black54),
          ),
          Text(AppLocalizations.of(context).submittedLabel(_shortDate(p['created_at'])),
              style: const TextStyle(fontSize: 12, color: Colors.black54)),
          if (notes.isNotEmpty)
            Text(AppLocalizations.of(context).notesPrefix(notes),
                style:
                    const TextStyle(fontSize: 12, color: Colors.black54)),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            runSpacing: 6,
            children: [
              if (status != 'approved' && status != 'sold')
                OutlinedButton(
                  onPressed: busy ? null : () => _act(p, 'verify'),
                  child: Text(AppLocalizations.of(context).verifyLabel),
                ),
              if (status != 'approved' && status != 'sold')
                ElevatedButton(
                  onPressed: busy ? null : () => _act(p, 'approve'),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF15803D)),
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
              if (status != 'rejected' && status != 'sold')
                OutlinedButton(
                  onPressed: busy ? null : () => _act(p, 'reject'),
                  style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Colors.red)),
                  child: Text(AppLocalizations.of(context).rejectLabel,
                      style: const TextStyle(color: Colors.red)),
                ),
              if (status == 'approved')
                OutlinedButton(
                  onPressed: busy ? null : () => _act(p, 'mark_sold'),
                  child: Text(AppLocalizations.of(context).markSold),
                ),
            ],
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(userPropertiesAdminProvider(_key));
    return RefreshIndicator(
      onRefresh: () async =>
          ref.invalidate(userPropertiesAdminProvider(_key)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              'User & Resale Properties',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              'Owner listings ka moderation desk: verify, approve, reject ya sold mark karein.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: TextField(
              controller: _searchController,
              decoration: InputDecoration(
                hintText: AppLocalizations.of(context).searchNamePhoneEmailAddress,
                prefixIcon: const Icon(Icons.search),
                border: const OutlineInputBorder(),
                isDense: true,
              ),
              onChanged: (v) {
                _debounce?.cancel();
                _debounce = Timer(const Duration(milliseconds: 500), () {
                  if (mounted) setState(() => _query = v.trim());
                });
              },
            ),
          ),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: _upFilters.entries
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
              data: (data) {
                final list =
                    (data['properties'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final counts = (data['status_counts'] as Map?) ?? const {};
                if (list.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.villa_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(AppLocalizations.of(context).noListingInFilter,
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
                          'Pending: ${counts['pending'] ?? 0} · Verified: ${counts['verified'] ?? 0} · Approved: ${counts['approved'] ?? 0} · Rejected: ${counts['rejected'] ?? 0} · Sold: ${counts['sold'] ?? 0}',
                          style: const TextStyle(
                              fontSize: 12, color: Colors.black54),
                        ),
                      );
                    }
                    return _card(list[i - 1], _busyId);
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
                      onPressed: () => ref
                          .invalidate(userPropertiesAdminProvider(_key)),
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

