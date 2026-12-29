import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for the Disbursement Queue (web
/// /admin/disbursement/queue): dual-approval contractor payments.
/// Maker submits from an approved RA bill + photo milestone, site
/// verifies, finance checkers approve by band, and a segregated
/// releaser records the bank UTR. The bank payment itself happens
/// outside this system — release only records the UTR and marks the
/// linked bill paid. All role/segregation/ceiling guards are
/// server-side (DisbursementService); buttons here mirror the web
/// status-gated forms and server errors surface verbatim.
final disbursementsProvider =
    FutureProvider.autoDispose((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/disbursements');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(
      res['error']?.toString() ?? 'Disbursements load nahi hue');
});

const _statusLabels = <String, String>{
  'all': 'All',
  'submitted': 'Submitted',
  'pending_checker1': 'Checker-1',
  'pending_checker2': 'Checker-2',
  'approved_for_payment': 'Approved',
  'released': 'Released',
  'returned': 'Returned',
  'rejected': 'Rejected',
};

String _prettyStatus(String s) =>
    _statusLabels[s] ?? s.replaceAll('_', ' ');

(Color, Color) _statusColors(String s) {
  if (s == 'released') return (const Color(0xFFDCFCE7), const Color(0xFF166534));
  if (s == 'approved_for_payment') {
    return (const Color(0xFFEFF6FF), const Color(0xFF1E40AF));
  }
  if (s == 'pending_checker1' || s == 'pending_checker2') {
    return (const Color(0xFFFEF3C7), const Color(0xFF92400E));
  }
  if (s == 'rejected') return (const Color(0xFFFEE2E2), const Color(0xFF991B1B));
  if (s == 'returned') return (const Color(0xFFFCE7F3), const Color(0xFF9D174D));
  return (const Color(0xFFF1F5F9), const Color(0xFF475569));
}

class DisbursementsAdminPage extends ConsumerStatefulWidget {
  const DisbursementsAdminPage({super.key});

  @override
  ConsumerState<DisbursementsAdminPage> createState() =>
      _DisbursementsAdminPageState();
}

class _DisbursementsAdminPageState
    extends ConsumerState<DisbursementsAdminPage> {
  String _filter = 'all';
  bool _busySubmit = false;
  final _moneyFmt = NumberFormat('#,##0', 'en_IN');

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  String _money(dynamic v) {
    final n = (v is num) ? v.toDouble() : (double.tryParse('$v') ?? 0);
    return '₹${_moneyFmt.format(n)}';
  }

  void _openDetail(Map<String, dynamic> request,
      List<Map<String, dynamic>> transitions) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _DisbursementSheet(
          request: request, transitions: transitions),
    );
  }

  Future<void> _submitDialog(List<Map<String, dynamic>> bills,
      List<Map<String, dynamic>> progressRows) async {
    int? billId;
    int? progressId;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).newDisbursementRequest),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                  'Approved RA bill aur photo milestone evidence chunein. Retention/TDS server work order se recompute karega.'),
              const SizedBox(height: 12),
              DropdownButtonFormField<int>(
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).approvedRaBill,
                  border: const OutlineInputBorder(),
                ),
                items: bills
                    .map((b) => DropdownMenuItem<int>(
                          value: (b['id'] as num?)?.toInt() ?? 0,
                          child: Text(
                            '${b['bill_number']?.toString() ?? ''} · ${b['contractor_name']?.toString() ?? ''} · Net ${_money(b['net_payable_amount'])}',
                            overflow: TextOverflow.ellipsis,
                          ),
                        ))
                    .toList(),
                onChanged: (v) => billId = v,
              ),
              const SizedBox(height: 10),
              DropdownButtonFormField<int>(
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).milestoneEvidencePhoto,
                  border: const OutlineInputBorder(),
                ),
                items: progressRows
                    .map((p) => DropdownMenuItem<int>(
                          value: (p['id'] as num?)?.toInt() ?? 0,
                          child: Text(
                            '${p['colony_name']?.toString() ?? ''} · ${p['stage']?.toString() ?? ''} · ${p['progress_pct'] ?? ''}%',
                            overflow: TextOverflow.ellipsis,
                          ),
                        ))
                    .toList(),
                onChanged: (v) => progressId = v,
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
              if (billId == null || billId == 0 || progressId == null || progressId == 0) {
                ScaffoldMessenger.of(dialogContext).showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.of(context).billAndEvidenceRequired),
                    backgroundColor: Colors.red,
                  ),
                );
                return;
              }
              Navigator.of(dialogContext).pop(true);
            },
            child: Text(AppLocalizations.of(context).submitLabel),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    setState(() => _busySubmit = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post('/admin/disbursements/submit', data: {
        'contractor_bill_id': billId,
        'construction_progress_id': progressId,
      });
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ?? 'Submitted'),
            backgroundColor: const Color(0xFF15803D),
          ),
        );
        ref.invalidate(disbursementsProvider);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? 'Submit nahi hua'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      AppLogger.error('Disbursement submit failed', e);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(AppLocalizations.of(context).submitNotDoneWithError('$e')),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _busySubmit = false);
    }
  }

  Widget _requestCard(
      Map<String, dynamic> r, List<Map<String, dynamic>> transitions) {
    final refNo = r['disbursement_ref']?.toString() ?? '';
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final status = r['status']?.toString() ?? '';
    final band = r['threshold_band']?.toString() ?? '';
    final title = refNo.isNotEmpty ? refNo : 'Request #$id';
    final (bg, fg) = _statusColors(status);
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: () => _openDetail(r, transitions),
        child: Padding(
          padding: const EdgeInsets.all(14),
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
                        Text(title,
                            style: const TextStyle(
                                fontSize: 15, fontWeight: FontWeight.w700)),
                        Text(
                          '${r['colony_name']?.toString() ?? ''} · Bill ${r['bill_number']?.toString() ?? '-'} · ${_shortDate(r['requested_at'])}',
                          style: const TextStyle(
                              fontSize: 12, color: Colors.black54),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 6),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                        color: const Color(0xFFEFF6FF),
                        borderRadius: BorderRadius.circular(20)),
                    child: Text(AppLocalizations.of(context).bandLabel(band),
                        style: const TextStyle(
                            fontSize: 10,
                            color: Color(0xFF1E40AF),
                            fontWeight: FontWeight.w700)),
                  ),
                  const SizedBox(width: 6),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                        color: bg, borderRadius: BorderRadius.circular(20)),
                    child: Text(_prettyStatus(status).toUpperCase(),
                        style: TextStyle(
                            fontSize: 10,
                            color: fg,
                            fontWeight: FontWeight.w700)),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Text(_money(r['net_payable_amount']),
                  style: const TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.w800,
                      color: Color(0xFF0B194C))),
              Text(r['payee_name']?.toString() ?? '',
                  style: const TextStyle(fontSize: 12, color: Colors.black54)),
              const SizedBox(height: 4),
              Text(AppLocalizations.of(context).detailAndActionsHint,
                  style: const TextStyle(fontSize: 11, color: Color(0xFF0B194C))),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(disbursementsProvider);
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(disbursementsProvider),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              'Disbursement Queue',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              'Dual-approval contractor payments. Bank payment system ke bahar hota hai — yahan sirf UTR record hota hai aur bill paid mark hota hai.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          Expanded(
            child: async.when(
              data: (data) {
                final requests =
                    (data['requests'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final transitionsById = (data['transitions_by_id'] as Map?) ?? const {};
                final bills =
                    (data['approved_bills'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final progressRows =
                    (data['photo_progress'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final filtered = _filter == 'all'
                    ? requests
                    : requests
                        .where((e) => e['status']?.toString() == _filter)
                        .toList();
                List<Map<String, dynamic>> transitionsFor(int id) {
                  final raw = transitionsById['$id'];
                  if (raw is List) {
                    return raw
                        .whereType<Map<dynamic, dynamic>>()
                        .map((e) => Map<String, dynamic>.from(e))
                        .toList();
                  }
                  return <Map<String, dynamic>>[];
                }

                return Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    SizedBox(
                      height: 40,
                      child: ListView(
                        scrollDirection: Axis.horizontal,
                        padding: const EdgeInsets.symmetric(horizontal: 16),
                        children: _statusLabels.entries
                            .map(
                              (e) => Padding(
                                padding: const EdgeInsets.only(right: 8),
                                child: ChoiceChip(
                                  label: Text(e.value),
                                  selected: _filter == e.key,
                                  selectedColor: AppTheme.primaryColor,
                                  labelStyle: TextStyle(
                                    color: _filter == e.key
                                        ? Colors.white
                                        : Colors.black87,
                                    fontWeight: FontWeight.w600,
                                  ),
                                  onSelected: (_) =>
                                      setState(() => _filter = e.key),
                                ),
                              ),
                            )
                            .toList(),
                      ),
                    ),
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 10, 16, 4),
                      child: ElevatedButton.icon(
                        onPressed: _busySubmit
                            ? null
                            : () => _submitDialog(bills, progressRows),
                        icon: _busySubmit
                            ? const SizedBox(
                                width: 16,
                                height: 16,
                                child: CircularProgressIndicator(
                                    strokeWidth: 2, color: Colors.white),
                              )
                            : const Icon(Icons.send,
                                color: Colors.white, size: 18),
                        label: Text(AppLocalizations.of(context).newSubmissionLabel,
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
                                const Icon(Icons.payments_outlined,
                                    size: 56, color: Colors.black38),
                                const SizedBox(height: 12),
                                const Center(
                                  child: Text(
                                    'Is filter me koi disbursement request nahi hai.',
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
                              itemBuilder: (context, i) {
                                final r = filtered[i];
                                final id = (r['id'] as num?)?.toInt() ?? 0;
                                return _requestCard(r, transitionsFor(id));
                              },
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
                      onPressed: () =>
                          ref.invalidate(disbursementsProvider),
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

class _DisbursementSheet extends ConsumerStatefulWidget {
  final Map<String, dynamic> request;
  final List<Map<String, dynamic>> transitions;
  const _DisbursementSheet(
      {required this.request, required this.transitions});

  @override
  ConsumerState<_DisbursementSheet> createState() => _DisbursementSheetState();
}

class _DisbursementSheetState extends ConsumerState<_DisbursementSheet> {
  bool _busy = false;
  final _moneyFmt = NumberFormat('#,##0', 'en_IN');

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  String _money(dynamic v) {
    final n = (v is num) ? v.toDouble() : (double.tryParse('$v') ?? 0);
    return '₹${_moneyFmt.format(n)}';
  }

  Widget _metaRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 130,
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

  void _done(String msg) {
    if (!mounted) return;
    final messenger = ScaffoldMessenger.of(context);
    Navigator.of(context).pop();
    messenger.showSnackBar(
      SnackBar(
        content: Text(msg),
        backgroundColor: const Color(0xFF15803D),
      ),
    );
    ref.invalidate(disbursementsProvider);
  }

  void _fail(String msg) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(msg), backgroundColor: Colors.red),
    );
  }

  Future<void> _call(String path, Map<String, dynamic> data,
      String successMsg) async {
    setState(() => _busy = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post(path, data: data);
      if (res['success'] == true) {
        _done(res['message']?.toString() ?? successMsg);
      } else {
        _fail(res['error']?.toString() ?? 'Action nahi hua');
      }
    } catch (e) {
      AppLogger.error('Disbursement action failed', e);
      _fail('Action nahi hua: $e');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _verifyDialog() async {
    final latController = TextEditingController();
    final lngController = TextEditingController();
    final accController = TextEditingController();
    final noteController = TextEditingController();
    void disposeAll() {
      latController.dispose();
      lngController.dispose();
      accController.dispose();
      noteController.dispose();
    }

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).verifyRequestTitle),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                  'GPS Band B/C par zaroori hai; Band A par optional. Photo evidence server par hash hoga.'),
              const SizedBox(height: 12),
              TextField(
                controller: latController,
                keyboardType:
                    const TextInputType.numberWithOptions(decimal: true, signed: true),
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).gpsLatitude,
                  border: const OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: lngController,
                keyboardType:
                    const TextInputType.numberWithOptions(decimal: true, signed: true),
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).gpsLongitude,
                  border: const OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: accController,
                keyboardType:
                    const TextInputType.numberWithOptions(decimal: true),
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).accuracyMeters,
                  border: const OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: noteController,
                maxLength: 500,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).geoNote,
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
            child: Text(AppLocalizations.of(context).verifyLabel),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      disposeAll();
      return;
    }
    final id = (widget.request['id'] as num?)?.toInt() ?? 0;
    final data = <String, dynamic>{
      'geo_note': noteController.text.trim(),
    };
    if (latController.text.trim().isNotEmpty) {
      data['geo_lat'] = double.tryParse(latController.text.trim());
    }
    if (lngController.text.trim().isNotEmpty) {
      data['geo_lng'] = double.tryParse(lngController.text.trim());
    }
    if (accController.text.trim().isNotEmpty) {
      data['geo_accuracy_m'] = double.tryParse(accController.text.trim());
    }
    disposeAll();
    await _call('/admin/disbursements/$id/verify', data, 'Verified');
  }

  Future<void> _approveDialog() async {
    final noteController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).recordApprovalQuestion),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
                'Segregation server par enforce hoti hai — jinhone pehle act kiya hai, woh approve nahi kar sakte.'),
            const SizedBox(height: 12),
            TextField(
              controller: noteController,
              maxLength: 1000,
              decoration: InputDecoration(
                labelText: AppLocalizations.of(context).approvalNoteOptional,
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
            child: Text(AppLocalizations.of(context).approveLabel),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      noteController.dispose();
      return;
    }
    final id = (widget.request['id'] as num?)?.toInt() ?? 0;
    final note = noteController.text.trim();
    noteController.dispose();
    await _call('/admin/disbursements/$id/approve', {'note': note},
        'Approval recorded');
  }

  Future<void> _decideDialog(String decision) async {
    final noteController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(decision == 'return'
            ? 'Request maker ko return karein?'
            : 'Request reject karein?'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(decision == 'return'
                ? 'Request draft ki tarah maker ke paas wapas jayegi; maker dobara submit kar sakta hai.'
                : 'Request hamesha ke liye reject ho jayegi.'),
            const SizedBox(height: 12),
            TextField(
              controller: noteController,
              maxLength: 1000,
              decoration: InputDecoration(
                labelText: '${AppLocalizations.of(context).reasonLabel} *',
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
            onPressed: () {
              if (noteController.text.trim().isEmpty) {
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
                backgroundColor: Colors.red),
            child: Text(decision == 'return' ? 'Return' : 'Reject',
                style: const TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      noteController.dispose();
      return;
    }
    final id = (widget.request['id'] as num?)?.toInt() ?? 0;
    final note = noteController.text.trim();
    noteController.dispose();
    await _call('/admin/disbursements/$id/decide',
        {'decision': decision, 'note': note}, 'Decision recorded');
  }

  Future<void> _releaseDialog() async {
    final utrController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).recordBankRelease),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
                'Bank payment system ke bahar ho chuka hoga. Ye sirf UTR record karega aur linked bill ko paid mark karega. Release immutable record hai.'),
            const SizedBox(height: 12),
            TextField(
              controller: utrController,
              maxLength: 100,
              decoration: InputDecoration(
                labelText: AppLocalizations.of(context).bankUtrReference,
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
            onPressed: () {
              if (utrController.text.trim().isEmpty) {
                ScaffoldMessenger.of(dialogContext).showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.of(context).bankUtrReferenceRequired),
                    backgroundColor: Colors.red,
                  ),
                );
                return;
              }
              Navigator.of(dialogContext).pop(true);
            },
            child: Text(AppLocalizations.of(context).recordRelease),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      utrController.dispose();
      return;
    }
    final id = (widget.request['id'] as num?)?.toInt() ?? 0;
    final utr = utrController.text.trim();
    utrController.dispose();
    await _call('/admin/disbursements/$id/release', {'utr_ref': utr},
        'Bank release recorded');
  }

  @override
  Widget build(BuildContext context) {
    final r = widget.request;
    final status = r['status']?.toString() ?? '';
    final refNo = r['disbursement_ref']?.toString() ?? '';
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final title = refNo.isNotEmpty ? refNo : 'Request #$id';
    Widget? actorLine(String label, dynamic by, dynamic at) {
      if (by == null) return null;
      return Row(
        children: [
          SizedBox(
              width: 130,
              child: Text(label,
                  style: const TextStyle(
                      fontSize: 12, color: Colors.black54))),
          Expanded(
            child: Text('admin #$by · ${_shortDate(at)}',
                style: const TextStyle(
                    fontSize: 13, fontWeight: FontWeight.w600)),
          ),
        ],
      );
    }
    final canDecide = status == 'submitted' ||
        status == 'pending_checker1' ||
        status == 'pending_checker2';
    return DraggableScrollableSheet(
      initialChildSize: 0.92,
      minChildSize: 0.5,
      maxChildSize: 0.95,
      expand: false,
      builder: (context, scrollController) {
        return Material(
          color: Theme.of(context).scaffoldBackgroundColor,
          child: ListView(
            controller: scrollController,
            padding: const EdgeInsets.fromLTRB(20, 20, 20, 32),
            children: [
              Text(title,
                  style: const TextStyle(
                      fontSize: 18, fontWeight: FontWeight.w800)),
              Text(
                  '${_prettyStatus(status)} · Band ${r['threshold_band']?.toString() ?? ''}',
                  style: const TextStyle(fontSize: 12, color: Colors.black54)),
              const SizedBox(height: 12),
              _metaRow('Net Payable', _money(r['net_payable_amount'])),
              _metaRow('Gross', _money(r['gross_amount'])),
              _metaRow('Retention', _money(r['retention_amount'])),
              _metaRow('TDS', _money(r['tds_amount'])),
              _metaRow('Payee', r['payee_name']?.toString() ?? '-'),
              _metaRow('Colony', r['colony_name']?.toString() ?? '-'),
              _metaRow('Bill', r['bill_number']?.toString() ?? '-'),
              _metaRow('Stage',
                  '${r['stage']?.toString() ?? ''} · ${r['progress_pct_snapshot'] ?? ''}%'),
              if ((r['return_reason']?.toString() ?? '').isNotEmpty)
                _metaRow('Returned', r['return_reason'].toString()),
              if ((r['rejection_reason']?.toString() ?? '').isNotEmpty)
                _metaRow('Rejected', r['rejection_reason'].toString()),
              if ((r['evidence_photo_path']?.toString() ?? '').isNotEmpty)
                _metaRow('Evidence', r['evidence_photo_path'].toString()),
              if (r['geo_distance_m'] != null)
                _metaRow('Geo Distance', '${r['geo_distance_m']} m'),
              const SizedBox(height: 8),
              if (actorLine('Requested', r['requested_by'], r['requested_at']) != null)
                actorLine('Requested', r['requested_by'], r['requested_at'])!,
              if (actorLine('Verified', r['verified_by'], r['verified_at']) != null)
                actorLine('Verified', r['verified_by'], r['verified_at'])!,
              if (actorLine('Checker-1', r['checker1_by'], r['checker1_at']) != null)
                actorLine('Checker-1', r['checker1_by'], r['checker1_at'])!,
              if (actorLine('Checker-2', r['checker2_by'], r['checker2_at']) != null)
                actorLine('Checker-2', r['checker2_by'], r['checker2_at'])!,
              if (actorLine('Final', r['final_by'], r['final_at']) != null)
                actorLine('Final', r['final_by'], r['final_at'])!,
              const SizedBox(height: 16),
              Text(AppLocalizations.of(context).actionsLabel,
                  style:
                      const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
              const SizedBox(height: 8),
              if (status == 'submitted')
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton.icon(
                    onPressed: _busy ? null : _verifyDialog,
                    icon: _busy
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(
                                strokeWidth: 2, color: Colors.white),
                          )
                        : const Icon(Icons.camera_alt_outlined, size: 18),
                    label: Text(AppLocalizations.of(context).verifyLabel),
                  ),
                ),
              if (status == 'pending_checker1' ||
                  status == 'pending_checker2')
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton.icon(
                    onPressed: _busy ? null : _approveDialog,
                    icon: _busy
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(
                                strokeWidth: 2, color: Colors.white),
                          )
                        : const Icon(Icons.check, size: 18),
                    label: Text(AppLocalizations.of(context).approveLabel),
                    style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF15803D)),
                  ),
                ),
              if (canDecide) ...[
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed:
                            _busy ? null : () => _decideDialog('return'),
                        child: Text(AppLocalizations.of(context).returnLabel),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: OutlinedButton(
                        onPressed:
                            _busy ? null : () => _decideDialog('reject'),
                        style: OutlinedButton.styleFrom(
                          side: const BorderSide(color: Colors.red),
                        ),
                        child: Text(AppLocalizations.of(context).rejectLabel,
                            style: const TextStyle(color: Colors.red)),
                      ),
                    ),
                  ],
                ),
              ],
              if (status == 'approved_for_payment') ...[
                const SizedBox(height: 10),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton.icon(
                    onPressed: _busy ? null : _releaseDialog,
                    icon: _busy
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(
                                strokeWidth: 2, color: Colors.white),
                          )
                        : const Icon(Icons.payments_outlined, size: 18),
                    label: Text(AppLocalizations.of(context).recordRelease),
                    style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF111827)),
                  ),
                ),
              ],
              const SizedBox(height: 20),
              Text(AppLocalizations.of(context).transitionsLabel,
                  style:
                      const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
              const SizedBox(height: 8),
              if (widget.transitions.isEmpty)
                Text(AppLocalizations.of(context).noTransitionsYet,
                    style: const TextStyle(color: Colors.black54))
              else
                for (final t in widget.transitions)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          margin: const EdgeInsets.only(top: 4),
                          width: 8,
                          height: 8,
                          decoration: const BoxDecoration(
                            color: Color(0xFF0B194C),
                            shape: BoxShape.circle,
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                '${t['from_status']?.toString() ?? '—'} → ${t['to_status']?.toString() ?? ''} · ${t['action']?.toString() ?? ''}',
                                style: const TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w700),
                              ),
                              Text(
                                'admin #${t['actor_id']} (${t['actor_role']?.toString() ?? ''}) · ${_shortDate(t['created_at'])}${(t['note']?.toString() ?? '').isNotEmpty ? ' · ${t['note']}' : ''}',
                                style: const TextStyle(
                                    fontSize: 12, color: Colors.black54),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
            ],
          ),
        );
      },
    );
  }
}
