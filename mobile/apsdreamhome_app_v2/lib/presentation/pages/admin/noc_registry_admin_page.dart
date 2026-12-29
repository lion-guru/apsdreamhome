import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for NOC & Registry (web /admin/noc-registry):
/// NOC request queue (approve / reject / reprocess) and the registry
/// queue (state machine status updates). Approve and the
/// appointment_scheduled/completed registry transitions send REAL
/// customer email/SMS/WhatsApp in production - the dialogs say so.
final nocsProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
        (ref, status) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get(
      '/admin/nocs${status.isEmpty ? '' : '?status=${Uri.encodeComponent(status)}'}');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'NOCs load nahi hue');
});

final registriesProvider =
    FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
        (ref, status) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get(
      '/admin/registries${status.isEmpty ? '' : '?status=${Uri.encodeComponent(status)}'}');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? 'Registries load nahi hui');
});

const _nocStatuses = <String, String>{
  '': 'All',
  'pending': 'Pending',
  'processing': 'Processing',
  'approved': 'Approved',
  'rejected': 'Rejected',
  'blocked': 'Blocked',
};

const _registryStatuses = <String, String>{
  '': 'All',
  'pending': 'Pending',
  'in_progress': 'In Progress',
  'completed': 'Completed',
  'cancelled': 'Cancelled',
};

class NocRegistryAdminPage extends ConsumerStatefulWidget {
  const NocRegistryAdminPage({super.key});

  @override
  ConsumerState<NocRegistryAdminPage> createState() =>
      _NocRegistryAdminPageState();
}

class _NocRegistryAdminPageState extends ConsumerState<NocRegistryAdminPage>
    with SingleTickerProviderStateMixin {
  late final TabController _tabController;
  String _nocStatus = '';
  String _regStatus = '';
  final _moneyFmt = NumberFormat('#,##0', 'en_IN');

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  String _money(dynamic v) {
    final n = (v is num) ? v.toDouble() : (double.tryParse('$v') ?? 0);
    return '₹${_moneyFmt.format(n)}';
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

  Widget _statusChip(String status) {
    var bg = const Color(0xFFFEF3C7);
    var fg = const Color(0xFF92400E);
    if (status == 'approved' || status == 'completed') {
      bg = const Color(0xFFDCFCE7);
      fg = const Color(0xFF166534);
    } else if (status == 'rejected' || status == 'blocked') {
      bg = const Color(0xFFFEE2E2);
      fg = const Color(0xFF991B1B);
    } else if (status == 'processing' || status == 'in_progress') {
      bg = const Color(0xFFEFF6FF);
      fg = const Color(0xFF1E40AF);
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

  Future<void> _nocAction(Map<String, dynamic> n, String action) async {
    final id = (n['id'] as num?)?.toInt() ?? 0;
    final reasonController = TextEditingController();
    final isApprove = action == 'approve';
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(isApprove
            ? 'NOC approve karein?'
            : (action == 'reject' ? 'NOC reject karein?' : 'NOC reprocess karein?')),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(isApprove
                ? 'NOC approve hoga aur CUSTOMER ko real email/SMS/WhatsApp notification ja sakti hai (agar booking customer hai).'
                : (action == 'reject'
                    ? 'NOC reject hoga. Reason zaroori hai.'
                    : 'NOC wapas processing me chala jayega aur rejection reason clear hoga.')),
            if (action == 'reject') ...[
              const SizedBox(height: 12),
              TextField(
                controller: reasonController,
                maxLength: 500,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).rejectionReasonRequired,
                  border: const OutlineInputBorder(),
                ),
              ),
            ],
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () {
              if (action == 'reject' && reasonController.text.trim().isEmpty) {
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
              backgroundColor: isApprove
                  ? const Color(0xFF15803D)
                  : (action == 'reject' ? Colors.red : const Color(0xFFB45309)),
            ),
            child: Text(
                isApprove
                    ? 'Approve'
                    : (action == 'reject' ? 'Reject' : 'Reprocess'),
                style: const TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      reasonController.dispose();
      return;
    }
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post('/admin/nocs/$id/action', data: {
        'action': action,
        if (action == 'reject') 'reason': reasonController.text.trim(),
      });
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Done', ok: true);
        ref.invalidate(nocsProvider(_nocStatus));
      } else {
        _snack(res['error']?.toString() ?? 'Action nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('NOC action failed', e);
      _snack('Action nahi hua: $e', ok: false);
    } finally {
      reasonController.dispose();
    }
  }

  Future<void> _registryStatus(Map<String, dynamic> r, String newStatus) async {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final notesController = TextEditingController();
    final regNoController = TextEditingController();
    final notifies =
        newStatus == 'appointment_scheduled' || newStatus == 'completed';
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).registryStatusQuestion(newStatus)),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(notifies
                  ? 'Is transition par CUSTOMER ko real email/SMS/WhatsApp notification ja sakti hai (agar booking customer hai).'
                  : 'Registry status update hoga.'),
              const SizedBox(height: 12),
              TextField(
                controller: notesController,
                maxLength: 500,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).notesLabel,
                  border: const OutlineInputBorder(),
                ),
              ),
              if (newStatus == 'completed')
                TextField(
                  controller: regNoController,
                  maxLength: 100,
                  decoration: InputDecoration(
                    labelText: AppLocalizations.of(context).registrationNumberLabel,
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
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: Text(AppLocalizations.of(context).confirmAction),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      notesController.dispose();
      regNoController.dispose();
      return;
    }
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post('/admin/registries/$id/status', data: {
        'status': newStatus,
        'notes': notesController.text.trim(),
        'reg_no': regNoController.text.trim(),
      });
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? 'Done', ok: true);
        ref.invalidate(registriesProvider(_regStatus));
      } else {
        _snack(res['error']?.toString() ?? 'Update nahi hua', ok: false);
      }
    } catch (e) {
      AppLogger.error('Registry status failed', e);
      _snack('Update nahi hua: $e', ok: false);
    } finally {
      notesController.dispose();
      regNoController.dispose();
    }
  }

  // Next valid transitions, same state machine as the service. Filtered
  // to the live registries.status enum (pending,in_progress,completed,
  // cancelled): the service also names appointment_scheduled /
  // documents_submitted / rejected, which the column cannot store
  // (schema drift - the backend rejects them honestly).
  static const _liveRegistryEnum = {
    'pending',
    'in_progress',
    'completed',
    'cancelled',
  };

  static const _nextStatuses = <String, List<String>>{
    'pending': ['appointment_scheduled', 'cancelled'],
    'appointment_scheduled': ['documents_submitted', 'cancelled'],
    'documents_submitted': ['in_progress', 'rejected'],
    'in_progress': ['completed', 'rejected'],
    'rejected': ['pending'],
    'cancelled': ['pending'],
  };

  List<String> _nextFor(String status) =>
      (_nextStatuses[status] ?? const <String>[])
          .where(_liveRegistryEnum.contains)
          .toList();

  Widget _nocCard(Map<String, dynamic> n) {
    final status = n['status']?.toString() ?? '';
    final reject = n['rejection_reason']?.toString() ?? '';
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
                child: Text(
                    'NOC #${n['id']} · ${n['colony_name']?.toString() ?? ''} · Plot ${n['plot_no']?.toString() ?? ''}',
                    style: const TextStyle(
                        fontSize: 14, fontWeight: FontWeight.w700)),
              ),
              _statusChip(status),
            ],
          ),
          const SizedBox(height: 2),
          Text(
            '${n['booking_number']?.toString() ?? ''} · ${n['customer_name']?.toString() ?? ''} · ${_shortDate(n['created_at'])}',
            style: const TextStyle(fontSize: 12, color: Colors.black54),
          ),
          if ((n['purpose']?.toString() ?? '').isNotEmpty)
            Text(n['purpose'].toString(),
                style: const TextStyle(fontSize: 12)),
          if (reject.isNotEmpty)
            Text(AppLocalizations.of(context).rejectedPrefix(reject),
                style: const TextStyle(
                    fontSize: 12, color: Color(0xFF991B1B))),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            runSpacing: 6,
            children: [
              if (['pending', 'processing'].contains(status))
                ElevatedButton(
                  onPressed: () => _nocAction(n, 'approve'),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF15803D)),
                  child: Text(AppLocalizations.of(context).approveLabel,
                      style: const TextStyle(color: Colors.white)),
                ),
              if (status != 'approved' && status != 'rejected')
                OutlinedButton(
                  onPressed: () => _nocAction(n, 'reject'),
                  style:
                      OutlinedButton.styleFrom(side: const BorderSide(color: Colors.red)),
                  child: Text(AppLocalizations.of(context).rejectLabel,
                      style: const TextStyle(color: Colors.red)),
                ),
              if (status == 'rejected')
                OutlinedButton(
                  onPressed: () => _nocAction(n, 'reprocess'),
                  child: Text(AppLocalizations.of(context).reprocessLabel),
                ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _registryCard(Map<String, dynamic> r) {
    final status = r['status']?.toString() ?? '';
    final next = _nextFor(status);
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
                child: Text(
                    'Registry #${r['id']} · ${r['colony_name']?.toString() ?? ''} · Plot ${r['plot_no']?.toString() ?? ''}',
                    style: const TextStyle(
                        fontSize: 14, fontWeight: FontWeight.w700)),
              ),
              _statusChip(status),
            ],
          ),
          const SizedBox(height: 2),
          Text(
            '${r['booking_number']?.toString() ?? ''} · ${r['customer_name']?.toString() ?? ''} · ${_money(r['total_registry_cost'])}',
            style: const TextStyle(fontSize: 12, color: Colors.black54),
          ),
          if ((r['registration_no']?.toString() ?? '').isNotEmpty)
            Text(AppLocalizations.of(context).regNoPrefix('${r['registration_no']}'),
                style: const TextStyle(fontSize: 12)),
          if ((r['notes']?.toString() ?? '').isNotEmpty)
            Text(r['notes'].toString(),
                style:
                    const TextStyle(fontSize: 12, color: Colors.black54)),
          if (next.isNotEmpty) ...[
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 6,
              children: next
                  .map((s) => OutlinedButton(
                        onPressed: () => _registryStatus(r, s),
                        child: Text(s.replaceAll('_', ' ')),
                      ))
                  .toList(),
            ),
          ],
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final nocAsync = ref.watch(nocsProvider(_nocStatus));
    final regAsync = ref.watch(registriesProvider(_regStatus));
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
          child: Text(
            'NOC & Registry',
            style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                  fontWeight: FontWeight.bold,
                ),
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(20, 0, 20, 8),
          child: Text(
            AppLocalizations.of(context).nocRegistryBanner,
            style: const TextStyle(fontSize: 12, color: Colors.black54),
          ),
        ),
        TabBar(
          controller: _tabController,
          labelColor: AppTheme.primaryColor,
          tabs: [
            Tab(text: AppLocalizations.of(context).nocRequestsTab),
            Tab(text: AppLocalizations.of(context).registriesTab),
          ],
        ),
        Expanded(
          child: TabBarView(
            controller: _tabController,
            children: [
              Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  SizedBox(
                    height: 40,
                    child: ListView(
                      scrollDirection: Axis.horizontal,
                      padding: const EdgeInsets.symmetric(horizontal: 16),
                      children: _nocStatuses.entries
                          .map((e) => Padding(
                                padding: const EdgeInsets.only(right: 8),
                                child: ChoiceChip(
                                  label: Text(e.value),
                                  selected: _nocStatus == e.key,
                                  onSelected: (_) =>
                                      setState(() => _nocStatus = e.key),
                                ),
                              ))
                          .toList(),
                    ),
                  ),
                  Expanded(
                    child: nocAsync.when(
                      data: (data) {
                        final list = (data['nocs'] as List?)
                                ?.cast<Map<String, dynamic>>() ??
                            <Map<String, dynamic>>[];
                        final stats = (data['stats'] as Map?) ?? const {};
                        if (list.isEmpty) {
                          return ListView(
                            physics: const AlwaysScrollableScrollPhysics(),
                            children: [
                              const SizedBox(height: 60),
                              const Icon(Icons.description_outlined,
                                  size: 48, color: Colors.black38),
                              const SizedBox(height: 10),
                              Center(
                                child: Text(AppLocalizations.of(context).noNocRequest,
                                    style:
                                        const TextStyle(color: Colors.black54)),
                              ),
                            ],
                          );
                        }
                        return ListView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          padding: const EdgeInsets.fromLTRB(16, 10, 16, 24),
                          children: [
                            Padding(
                              padding: const EdgeInsets.only(bottom: 10),
                              child: Text(
                                'Pending: ${stats['nocPending'] ?? 0} · Approved: ${stats['nocApproved'] ?? 0} · Rejected: ${stats['nocRejected'] ?? 0}',
                                style: const TextStyle(
                                    fontSize: 12, color: Colors.black54),
                              ),
                            ),
                            for (final n in list) _nocCard(n),
                          ],
                        );
                      },
                      loading: () =>
                          const Center(child: CircularProgressIndicator()),
                      error: (e, _) => ListView(
                        physics: const AlwaysScrollableScrollPhysics(),
                        children: [
                          const SizedBox(height: 60),
                          Center(child: Text(AppLocalizations.of(context).genericErrorWithDetails('$e'))),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  SizedBox(
                    height: 40,
                    child: ListView(
                      scrollDirection: Axis.horizontal,
                      padding: const EdgeInsets.symmetric(horizontal: 16),
                      children: _registryStatuses.entries
                          .map((e) => Padding(
                                padding: const EdgeInsets.only(right: 8),
                                child: ChoiceChip(
                                  label: Text(e.value),
                                  selected: _regStatus == e.key,
                                  onSelected: (_) =>
                                      setState(() => _regStatus = e.key),
                                ),
                              ))
                          .toList(),
                    ),
                  ),
                  Expanded(
                    child: regAsync.when(
                      data: (data) {
                        final list = (data['registries'] as List?)
                                ?.cast<Map<String, dynamic>>() ??
                            <Map<String, dynamic>>[];
                        if (list.isEmpty) {
                          return ListView(
                            physics: const AlwaysScrollableScrollPhysics(),
                            children: [
                              const SizedBox(height: 60),
                              const Icon(Icons.how_to_reg_outlined,
                                  size: 48, color: Colors.black38),
                              const SizedBox(height: 10),
                              Center(
                                child: Text(AppLocalizations.of(context).noRegistryFound,
                                    style:
                                        const TextStyle(color: Colors.black54)),
                              ),
                            ],
                          );
                        }
                        return ListView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          padding: const EdgeInsets.fromLTRB(16, 10, 16, 24),
                          children: [for (final r in list) _registryCard(r)],
                        );
                      },
                      loading: () =>
                          const Center(child: CircularProgressIndicator()),
                      error: (e, _) => ListView(
                        physics: const AlwaysScrollableScrollPhysics(),
                        children: [
                          const SizedBox(height: 60),
                          Center(child: Text(AppLocalizations.of(context).genericErrorWithDetails('$e'))),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ],
    );
  }
}

