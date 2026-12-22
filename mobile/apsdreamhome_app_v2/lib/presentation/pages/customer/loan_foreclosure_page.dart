import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

final foreclosureProvider = FutureProvider<Map<String, dynamic>>((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/api/v2/mobile/foreclosure/preview');
  if (res['success'] == true && res['data'] is Map<String, dynamic>) {
    return res['data'] as Map<String, dynamic>;
  }
  // No fabricated fallback quote (previously invented ₹15L/₹5.4L/₹9.12L
  // figures and a UPI link for them were shown as the user's real dues).
  throw Exception((res['error'] ?? res['message'] ?? AppLocalizations.current.couldNotLoadSettlementQuote).toString());
});

class LoanForeclosurePage extends ConsumerStatefulWidget {
  const LoanForeclosurePage({super.key});

  @override
  ConsumerState<LoanForeclosurePage> createState() => _LoanForeclosurePageState();
}

class _LoanForeclosurePageState extends ConsumerState<LoanForeclosurePage> {
  final _utrCtrl = TextEditingController();
  bool _submitting = false;

  Future<void> _launchUpi(String upiUrl) async {
    if (upiUrl.isEmpty) return;
    final uri = Uri.parse(upiUrl);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    } else {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).couldNotLaunchUpiUseImps)),
        );
      }
    }
  }

  Future<void> _submitSettlement(double settlementAmount, double discount, int bookingId) async {
    final l10n = AppLocalizations.of(context);
    if (_utrCtrl.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.enterUtrReference)));
      return;
    }

    setState(() => _submitting = true);
    final api = ApiService();
    try {
      final res = await api.post('/api/v2/mobile/foreclosure/request', data: {
        'booking_id': bookingId,
        'settlement_amount': settlementAmount,
        'discount_applied': discount,
        'utr_number': _utrCtrl.text.trim(),
      });
      if (mounted) {
        if (res['success'] == true) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text((res['message'] ?? l10n.settlementRequestSubmitted).toString())),
          );
          _utrCtrl.clear();
        } else {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text((res['error'] ?? res['message'] ?? l10n.settlementRequestFailed).toString())),
          );
        }
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.errorWith('$e'))));
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final fcAsync = ref.watch(foreclosureProvider);

    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F0),
      appBar: AppBar(
        title: Text(l10n.loanForeclosureTitle, style: const TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF0B194C))),
        backgroundColor: Colors.white,
        elevation: 0.5,
        iconTheme: const IconThemeData(color: Color(0xFF0B194C)),
        actions: [
          IconButton(
            tooltip: l10n.refresh,
            icon: const Icon(Icons.refresh),
            onPressed: () => ref.invalidate(foreclosureProvider),
          ),
        ],
      ),
      body: fcAsync.when(
        data: (data) => _buildContent(context, data),
        loading: () => const Center(child: CircularProgressIndicator(color: AppTheme.primaryColor)),
        error: (e, _) => Center(child: Text(l10n.errorWith('$e'))),
      ),
    );
  }

  Widget _buildContent(BuildContext context, Map<String, dynamic> data) {
    final l10n = AppLocalizations.of(context);
    final totalVal = double.tryParse('${data['total_plot_value'] ?? ''}') ?? 0;
    final paid = double.tryParse('${data['amount_paid'] ?? ''}') ?? 0;
    final outstanding = double.tryParse('${data['principal_outstanding'] ?? ''}') ?? 0;
    final discount = double.tryParse('${data['foreclosure_discount'] ?? ''}') ?? 0;
    final netAmount = double.tryParse('${data['net_settlement_amount'] ?? ''}') ?? 0;
    final rebatePct = double.tryParse('${data['foreclosure_rebate_pct'] ?? ''}') ?? 0;
    final bookingId = int.tryParse('${(data['booking'] as Map?)?['id'] ?? ''}') ?? 0;
    final upiLink = data['upi_pay_link']?.toString() ?? '';
    final terms = (data['terms'] as List<dynamic>?) ?? [];

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        // Discount Banner
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            gradient: const LinearGradient(colors: [Color(0xFF0B194C), Color(0xFF1E3A8A)]),
            borderRadius: BorderRadius.circular(16),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(l10n.earlyForeclosureOffer, style: const TextStyle(color: Color(0xFFD4AF37), fontWeight: FontWeight.w700, fontSize: 16)),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(color: const Color(0xFFD4AF37), borderRadius: BorderRadius.circular(12)),
                    child: Text(rebatePct > 0 ? l10n.savePercent(rebatePct.toStringAsFixed(0)) : l10n.settlementOffer, style: const TextStyle(color: Color(0xFF0B194C), fontWeight: FontWeight.w800, fontSize: 11)),
                  )
                ],
              ),
              const SizedBox(height: 8),
              Text(l10n.foreclosureBannerNote, style: const TextStyle(color: Colors.white70, fontSize: 12)),
              const Divider(color: Colors.white24, height: 24),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  _buildWhiteCol(l10n.outstandingLabel, '₹${outstanding.toStringAsFixed(0)}'),
                  _buildWhiteCol(l10n.instantDiscount, '-₹${discount.toStringAsFixed(0)}', color: const Color(0xFFD4AF37)),
                  _buildWhiteCol(l10n.netSettlement, '₹${netAmount.toStringAsFixed(0)}', color: Colors.greenAccent),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 20),

        // Breakdown Card
        GlassCard(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(l10n.settlementBreakdown, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15, color: Color(0xFF0B194C))),
              const SizedBox(height: 12),
              _buildRow(l10n.originalPlotValue, '₹${totalVal.toStringAsFixed(0)}'),
              _buildRow(l10n.totalPaidSoFar, '₹${paid.toStringAsFixed(0)}'),
              _buildRow(l10n.remainingPrincipal, '₹${outstanding.toStringAsFixed(0)}'),
              _buildRow(rebatePct > 0 ? l10n.foreclosureRebatePct(rebatePct.toStringAsFixed(0)) : l10n.foreclosureRebate, '-₹${discount.toStringAsFixed(0)}', isGreen: true),
              const Divider(height: 20),
              _buildRow(l10n.netPayableFullSettlement, '₹${netAmount.toStringAsFixed(0)}', isBold: true),
            ],
          ),
        ),
        const SizedBox(height: 20),

        // Pay via UPI Action
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(12), border: Border.all(color: Colors.grey.shade200)),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(l10n.instantSettlementUpi, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14, color: Color(0xFF0B194C))),
              const SizedBox(height: 6),
              Text(l10n.launchUpiAppsHint, style: const TextStyle(color: Colors.grey, fontSize: 12)),
              const SizedBox(height: 12),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFFD4AF37),
                    foregroundColor: const Color(0xFF0B194C),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    padding: const EdgeInsets.symmetric(vertical: 12),
                  ),
                  icon: const Icon(Icons.payment),
                  label: Text(l10n.paySettlementViaUpi, style: const TextStyle(fontWeight: FontWeight.w700)),
                  onPressed: () => _launchUpi(upiLink),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),

        // Record Bank / UTR Reference
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(12), border: Border.all(color: Colors.grey.shade200)),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(l10n.submitPaymentRefUtr, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14, color: Color(0xFF0B194C))),
              const SizedBox(height: 6),
              Text(l10n.utrExplainHint, style: const TextStyle(color: Colors.grey, fontSize: 12)),
              const SizedBox(height: 12),
              TextField(
                controller: _utrCtrl,
                decoration: InputDecoration(
                  labelText: l10n.bankRefUtrLabel,
                  hintText: l10n.utrExampleHint,
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                ),
              ),
              const SizedBox(height: 12),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF0B194C),
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    padding: const EdgeInsets.symmetric(vertical: 12),
                  ),
                  onPressed: _submitting ? null : () => _submitSettlement(netAmount, discount, bookingId),
                  child: _submitting
                      ? const SizedBox(height: 16, width: 16, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : Text(l10n.confirmSettlementRequest, style: const TextStyle(fontWeight: FontWeight.w700)),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 20),

        // Terms & Conditions
        Text(l10n.settlementTerms, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14, color: Color(0xFF0B194C))),
        const SizedBox(height: 8),
        ...terms.map((t) => Padding(
              padding: const EdgeInsets.only(bottom: 6),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(Icons.check_circle_outline, color: Colors.green, size: 16),
                  const SizedBox(width: 8),
                  Expanded(child: Text(t.toString(), style: TextStyle(color: Colors.grey.shade700, fontSize: 12))),
                ],
              ),
            )),
      ],
    );
  }

  Widget _buildRow(String label, String value, {bool isGreen = false, bool isBold = false}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: TextStyle(color: Colors.grey.shade700, fontSize: 13, fontWeight: isBold ? FontWeight.w700 : FontWeight.w400)),
          Text(value, style: TextStyle(fontWeight: isBold ? FontWeight.w800 : FontWeight.w600, fontSize: isBold ? 15 : 13, color: isGreen ? Colors.green.shade700 : const Color(0xFF0B194C))),
        ],
      ),
    );
  }

  Widget _buildWhiteCol(String label, String value, {Color? color}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: const TextStyle(color: Colors.white60, fontSize: 11)),
        const SizedBox(height: 4),
        Text(value, style: TextStyle(fontWeight: FontWeight.w800, fontSize: 14, color: color ?? Colors.white)),
      ],
    );
  }
}
