import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/parse_helpers.dart';
import '../../widgets/app_widgets.dart';

/// Agreement detail — one owned agreement (GET /user/agreements/{id})
/// with document view and signing. Signing mirrors the web flow:
/// confirm -> POST /user/agreements/{id}/sign (server records
/// signed_at/ip and advances a token_paid booking). Completely
/// replaces the old routing that dumped users on the legal-documents
/// list (id ignored) and conflated agreement ids with doc-esign ids.
class AgreementDetailPage extends ConsumerStatefulWidget {
  final String agreementId;

  const AgreementDetailPage({super.key, required this.agreementId});

  @override
  ConsumerState<AgreementDetailPage> createState() =>
      _AgreementDetailPageState();
}

class _AgreementDetailPageState extends ConsumerState<AgreementDetailPage> {
  Map<String, dynamic>? _agreement;
  bool _loading = true;
  String? _error;
  bool _signing = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final api = ApiService();
      final res = await api.get('user/agreements/${widget.agreementId}');
      if (!mounted) return;
      if (res['success'] == true && res['data'] is Map) {
        setState(() {
          _agreement = Map<String, dynamic>.from(res['data'] as Map);
          _loading = false;
        });
      } else {
        setState(() {
          _error = res['error']?.toString() ??
              res['message']?.toString() ??
              AppLocalizations.of(context).agreementLoadError;
          _loading = false;
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = AppLocalizations.of(context).agreementLoadErrorDetail('$e');
        _loading = false;
      });
    }
  }

  bool get _isSigned {
    final s = (_agreement?['status'] ?? '').toString().toLowerCase();
    return s == 'signed' || s == 'registered';
  }

  bool get _canSign {
    final s = (_agreement?['status'] ?? '').toString().toLowerCase();
    return !_isSigned && s != 'cancelled' && s != 'expired';
  }

  Future<void> _sign() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) {
        final l10n = AppLocalizations.of(ctx);
        return AlertDialog(
          title: Text(l10n.agreementSignTitle),
          content: Text(l10n.agreementSignConfirmBody),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx, false),
              child: Text(l10n.cancel),
            ),
            ElevatedButton(
              onPressed: () => Navigator.pop(ctx, true),
              child: Text(l10n.agreementSignTitle),
            ),
          ],
        );
      },
    );
    if (confirmed != true || !mounted) return;
    setState(() => _signing = true);
    try {
      final api = ApiService();
      final res = await api.post(
        'user/agreements/${widget.agreementId}/sign',
        data: <String, dynamic>{},
      );
      if (!mounted) return;
      final ok = res['success'] == true;
      final l10n = AppLocalizations.of(context);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            ok
                ? l10n.agreementSignedSuccess
                : (res['error']?.toString() ?? l10n.signingFailed),
          ),
          backgroundColor: ok ? Colors.green : Colors.red,
        ),
      );
      if (ok) _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(AppLocalizations.of(context).signingFailedDetail('$e')),
          backgroundColor: Colors.red,
        ),
      );
    } finally {
      if (mounted) setState(() => _signing = false);
    }
  }

  Widget _row(IconData icon, String label, String value) {
    if (value.isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 7),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 18, color: Colors.grey.shade500),
          const SizedBox(width: 10),
          Expanded(child: Text(label, style: TextStyle(color: Colors.grey.shade600))),
          Flexible(
            child: Text(
              value,
              textAlign: TextAlign.end,
              style: const TextStyle(fontWeight: FontWeight.w600),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.docTypeAgreement),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const Icon(Icons.error_outline,
                            size: 44, color: Colors.grey),
                        const SizedBox(height: 12),
                        Text(_error!, textAlign: TextAlign.center),
                        const SizedBox(height: 16),
                        ElevatedButton(
                            onPressed: _load, child: Text(l10n.retry)),
                      ],
                    ),
                  ),
                )
              : _buildBody(),
    );
  }

  Widget _buildBody() {
    final a = _agreement!;
    final docUrl = (a['document_url'] ?? '').toString();
    final status = (a['status'] ?? '').toString();
    final l10n = AppLocalizations.of(context);
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        Row(
          children: [
            Expanded(
              child: Text(
                (a['agreement_number'] ?? '').toString().isNotEmpty
                    ? (a['agreement_number'] ?? '').toString()
                    : l10n.agreementHash('${a['id']}'),
                style: const TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.primaryColor,
                ),
              ),
            ),
            AppWidgets.statusBadge(
                status: _isSigned ? 'signed' : status.toLowerCase()),
          ],
        ),
        const SizedBox(height: 8),
        _row(Icons.home_work_outlined, l10n.plotLabel,
            (a['plot_number'] ?? '').toString()),
        _row(Icons.location_on_outlined, l10n.colonyLabel,
            (a['colony_name'] ?? '').toString()),
        _row(Icons.confirmation_number_outlined, l10n.labelBooking,
            (a['booking_number'] ?? '').toString()),
        _row(Icons.currency_rupee, l10n.agreementTotalValue,
            parseDouble(a['total_value']) > 0
                ? '₹${parseDouble(a['total_value']).toStringAsFixed(0)}'
                : ''),
        _row(Icons.fact_check_outlined, l10n.stampDutyLabel,
            parseDouble(a['stamp_duty_amount']) > 0
                ? '₹${parseDouble(a['stamp_duty_amount']).toStringAsFixed(0)}'
                : ''),
        _row(Icons.fact_check_outlined, l10n.registrationFeeLabel,
            parseDouble(a['registration_fee']) > 0
                ? '₹${parseDouble(a['registration_fee']).toStringAsFixed(0)}'
                : ''),
        _row(Icons.calendar_today_outlined, l10n.agreementDateLabel,
            (a['agreement_date'] ?? '').toString()),
        _row(Icons.how_to_reg_outlined, l10n.signedAtLabel,
            (a['signed_at'] ?? '').toString()),
        if ((a['notes'] ?? '').toString().isNotEmpty) ...[
          const Divider(height: 28),
          Text(
            (a['notes'] ?? '').toString(),
            style: TextStyle(color: Colors.grey.shade700, height: 1.5),
          ),
        ],
        const SizedBox(height: 20),
        if (docUrl.isNotEmpty)
          OutlinedButton.icon(
            onPressed: () =>
                launchUrl(Uri.parse(docUrl), mode: LaunchMode.externalApplication),
            icon: const Icon(Icons.description_outlined),
            label: Text(l10n.viewAgreementDocument),
          ),
        if (_canSign) ...[
          const SizedBox(height: 12),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: _signing ? null : _sign,
              icon: _signing
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Icon(Icons.draw_outlined),
              label: Text(l10n.agreementSignTitle),
              style: ElevatedButton.styleFrom(
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
            ),
          ),
        ],
        if (_isSigned)
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: Row(
              children: [
                const Icon(Icons.verified, color: Colors.green, size: 18),
                const SizedBox(width: 8),
                Text(l10n.agreementSignedNote),
              ],
            ),
          ),
        const SizedBox(height: 12),
        TextButton(
          onPressed: () => context.push('/legal-documents'),
          child: Text(l10n.agreementLegalDeskNote),
        ),
      ],
    );
  }
}
