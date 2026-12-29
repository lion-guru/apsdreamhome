import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin KYC desk — same queue as web /admin/kyc (kyc_requests).
/// PAN/Aadhaar arrive masked from the server (last 4 only); document
/// images are NOT rendered in-app (paths only) — full document review
/// stays on the admin-gated web desk. Approve syncs users.kyc_status
/// and notifies the member; reject needs a reason (mirrors web).
final kycRequestsProvider =
    FutureProvider.autoDispose.family<List<Map<String, dynamic>>, String>(
        (ref, status) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/kyc-requests?status=$status');
  if (res['success'] == true && res['data'] is List) {
    return (res['data'] as List)
        .cast<Map<String, dynamic>>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
  }
  throw Exception(res['error']?.toString() ?? 'KYC requests load nahi hui');
});

const _statusTabKeys = <String>['pending', 'approved', 'rejected', 'all'];

class KycAdminPage extends ConsumerStatefulWidget {
  const KycAdminPage({super.key});

  @override
  ConsumerState<KycAdminPage> createState() => _KycAdminPageState();
}

class _KycAdminPageState extends ConsumerState<KycAdminPage> {
  String _status = 'pending';
  int? _busyId;

  String _statusLabel(BuildContext context, String key) {
    final l = AppLocalizations.of(context);
    switch (key) {
      case 'pending':
        return l.pendingLabel;
      case 'approved':
        return l.approvedLabel;
      case 'rejected':
        return l.rejectedLabel;
      default:
        return l.allLabel;
    }
  }

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  Future<void> _act(Map<String, dynamic> item, bool approve) async {
    final id = (item['id'] as num?)?.toInt() ?? 0;
    final reasonController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(approve ? AppLocalizations.of(context).kycApproveQuestion : AppLocalizations.of(context).kycRejectQuestion),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              AppLocalizations.of(context).kycActionBody(
                '${item['user_name'] ?? 'Member'}',
                '${item['legal_name'] ?? ''}',
                approve ? AppLocalizations.of(context).approveLabel.toLowerCase() : AppLocalizations.of(context).rejectLabel.toLowerCase(),
              ),
            ),
            if (!approve) ...[
              const SizedBox(height: 12),
              TextField(
                controller: reasonController,
                maxLength: 500,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).rejectionReasonRequiredLabel,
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
              if (!approve && reasonController.text.trim().isEmpty) {
                ScaffoldMessenger.of(dialogContext).showSnackBar(
                  SnackBar(
                      content: Text(AppLocalizations.of(context).rejectionReasonRequiredMsg),
                      backgroundColor: Colors.red),
                );
                return;
              }
              Navigator.of(dialogContext).pop(true);
            },
            style: ElevatedButton.styleFrom(
              backgroundColor:
                  approve ? const Color(0xFF15803D) : Colors.red,
            ),
            child: Text(approve ? AppLocalizations.of(context).approveLabel : AppLocalizations.of(context).rejectLabel,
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
      final res = await api.post('/admin/kyc-requests/$id/action', data: {
        'action': approve ? 'approve' : 'reject',
        'reason': reasonController.text.trim(),
      });
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ??
                (approve ? AppLocalizations.of(context).kycApprovedMsg : AppLocalizations.of(context).kycRejectedMsg)),
            backgroundColor:
                approve ? const Color(0xFF15803D) : Colors.red,
          ),
        );
        ref.invalidate(kycRequestsProvider(_status));
        ref.invalidate(kycRequestsProvider('pending'));
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? AppLocalizations.of(context).actionSaveFailed),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      AppLogger.error('KYC action failed', e);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
              content: Text(AppLocalizations.of(context).actionSaveFailedWithError('$e')),
              backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _busyId = null);
      reasonController.dispose();
    }
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(kycRequestsProvider(_status));
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(kycRequestsProvider(_status)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              AppLocalizations.of(context).kycRequestsTitle,
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              AppLocalizations.of(context).kycRequestsHint,
              style: const TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          SizedBox(
            height: 40,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: _statusTabKeys
                  .map(
                    (key) => Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: ChoiceChip(
                        label: Text(_statusLabel(context, key)),
                        selected: _status == key,
                        selectedColor: AppTheme.primaryColor,
                        labelStyle: TextStyle(
                          color:
                              _status == key ? Colors.white : Colors.black87,
                          fontWeight: FontWeight.w600,
                        ),
                        onSelected: (_) => setState(() => _status = key),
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
                      const Icon(Icons.verified_user_outlined,
                          size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(
                          _status == 'pending'
                              ? AppLocalizations.of(context).noPendingKycRequest
                              : AppLocalizations.of(context).noKycRequestInFilter,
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
                  Center(child: Text(AppLocalizations.of(context).errorPrefix('$e'))),
                  const SizedBox(height: 12),
                  Center(
                    child: ElevatedButton(
                      onPressed: () =>
                          ref.invalidate(kycRequestsProvider(_status)),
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

  Widget _row(String label, String value) {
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

  Widget _card(Map<String, dynamic> r) {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final status = r['status']?.toString() ?? '';
    final busy = _busyId == id;
    final (Color chipBg, Color chipFg) = switch (status) {
      'approved' => (const Color(0xFFDCFCE7), const Color(0xFF166534)),
      'rejected' => (const Color(0xFFFEE2E2), const Color(0xFF991B1B)),
      _ => (const Color(0xFFFEF3C7), const Color(0xFF92400E)),
    };
    final docs = [
      r['pan_document'],
      r['aadhaar_front_document'],
      r['aadhaar_back_document'],
    ].where((e) => e != null && e.toString().isNotEmpty).length;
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
                    Text(r['user_name']?.toString() ?? 'Member',
                        style: const TextStyle(
                            fontSize: 15, fontWeight: FontWeight.w700)),
                    Text(
                      '${r['user_phone']?.toString() ?? ''} • ${r['user_role']?.toString() ?? ''}',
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
                        fontSize: 10,
                        color: chipFg,
                        fontWeight: FontWeight.w700)),
              ),
            ],
          ),
          const SizedBox(height: 10),
          _row(AppLocalizations.of(context).legalNameLabel, r['legal_name']?.toString() ?? '-'),
          _row(AppLocalizations.of(context).panLabel, r['pan_masked']?.toString() ?? '-'),
          _row(AppLocalizations.of(context).aadhaarLabel, r['aadhaar_masked']?.toString() ?? '-'),
          _row(AppLocalizations.of(context).dobLabel, _shortDate(r['dob'])),
          _row(AppLocalizations.of(context).documentsLabel, AppLocalizations.of(context).documentsCountWebDesk(docs)),
          _row(AppLocalizations.of(context).dateLabel, _shortDate(r['created_at'])),
          if ((r['verified_by_name']?.toString() ?? '').isNotEmpty)
            _row(AppLocalizations.of(context).decidedByLabel,
                AppLocalizations.of(context).decidedByWithDate('${r['verified_by_name']}', _shortDate(r['verified_at']))),
          if ((r['rejection_reason']?.toString() ?? '').isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text('${AppLocalizations.of(context).reasonLabel}: ${r['rejection_reason']}',
                  style: const TextStyle(fontSize: 12, color: Colors.red)),
            ),
          if (status == 'pending') ...[
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: busy ? null : () => _act(r, true),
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
                    onPressed: busy ? null : () => _act(r, false),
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

