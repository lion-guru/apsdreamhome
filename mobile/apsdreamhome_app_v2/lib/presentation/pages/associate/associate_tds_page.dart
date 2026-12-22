import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

final associateTdsProvider = FutureProvider<Map<String, dynamic>>((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/api/v2/mobile/associate/tds');
  if (res['success'] == true && res['data'] is Map<String, dynamic>) {
    return res['data'] as Map<String, dynamic>;
  }
  // No fabricated fallback (previously invented TAN LKNA12345B and
  // ₹3.45L/₹17,250/₹3.28L balances were shown as the user's real TDS).
  throw Exception((res['error'] ?? res['message'] ??
          AppLocalizations.current.assocTdsLoadFailed)
      .toString());
});

class AssociateTdsPage extends ConsumerWidget {
  const AssociateTdsPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final tdsAsync = ref.watch(associateTdsProvider);

    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F0),
      appBar: AppBar(
        title: Text(l10n.assocTdsTitle, style: const TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF0B194C))),
        backgroundColor: Colors.white,
        elevation: 0.5,
        iconTheme: const IconThemeData(color: Color(0xFF0B194C)),
        actions: [
          IconButton(
            tooltip: l10n.refresh,
            icon: const Icon(Icons.refresh),
            onPressed: () => ref.invalidate(associateTdsProvider),
          ),
        ],
      ),
      body: tdsAsync.when(
        data: (data) => _buildBody(context, data),
        loading: () => const Center(child: CircularProgressIndicator(color: AppTheme.primaryColor)),
        error: (e, _) => Center(child: Text(l10n.errorWith('$e'))),
      ),
    );
  }

  Widget _buildBody(BuildContext context, Map<String, dynamic> data) {
    final l10n = AppLocalizations.of(context);
    final summary = (data['summary'] as Map<String, dynamic>?) ?? {};
    final quarters = (data['quarterly_breakdown'] as List<dynamic>?) ?? [];
    final gross = double.tryParse('${summary['gross_commission'] ?? ''}') ?? 0;
    final tds = double.tryParse('${summary['total_tds_deducted'] ?? ''}') ?? 0;
    final net = double.tryParse('${summary['net_commission_paid'] ?? ''}') ?? 0;
    final tdsRate = double.tryParse('${data['tds_rate_pct'] ?? ''}');

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        // Annual Tax Summary Card
        GlassCard(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(l10n.assocTdsSummary, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16, color: Color(0xFF0B194C))),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(color: const Color(0xFF0B194C), borderRadius: BorderRadius.circular(12)),
                    child: Text(data['financial_year']?.toString() ?? '—', style: const TextStyle(color: Color(0xFFD4AF37), fontWeight: FontWeight.w700, fontSize: 11)),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  _buildStat(l10n.assocTdsGrossPayout, '₹${gross.toStringAsFixed(0)}'),
                  _buildStat(tdsRate != null ? l10n.assocTdsDeductedRate(tdsRate.toStringAsFixed(0)) : l10n.assocTdsDeducted, '₹${tds.toStringAsFixed(0)}', color: Colors.red.shade700),
                  _buildStat(l10n.assocTdsNetReceived, '₹${net.toStringAsFixed(0)}', color: Colors.green.shade700),
                ],
              ),
              const Divider(height: 24),
              Row(
                children: [
                  Expanded(
                    child: Text(
                      l10n.assocTdsDeductorTan(data['deductor_tan']?.toString().isNotEmpty == true ? data['deductor_tan'].toString() : l10n.assocTdsNotConfigured),
                      softWrap: true,
                      style: TextStyle(color: Colors.grey.shade600, fontSize: 11),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(l10n.assocTdsSection((data['section'] ?? '194H').toString()), style: TextStyle(color: Colors.grey.shade600, fontSize: 11)),
                ],
              )
            ],
          ),
        ),
        const SizedBox(height: 20),

        // Form 16A Download Banner
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(12), border: Border.all(color: Colors.grey.shade200)),
          child: Row(
            children: [
              const Icon(Icons.description_outlined, color: Color(0xFFD4AF37), size: 36),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l10n.assocTdsForm16aTitle, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14, color: Color(0xFF0B194C))),
                    Text(l10n.assocTdsForm16aSubtitle, style: const TextStyle(color: Colors.grey, fontSize: 11)),
                  ],
                ),
              ),
              ElevatedButton(
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF0B194C),
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                ),
                onPressed: () async {
                  final messenger = ScaffoldMessenger.of(context);
                  final rawUrl = (data['form_16a_download_url']?.toString() ?? '').trim();
                  final pathOnly = rawUrl.split('?').first.toLowerCase();
                  if (rawUrl.isEmpty || !pathOnly.endsWith('.pdf')) {
                    // No certificate PDF endpoint exists yet — the URL
                    // points at the web summary page. Don't dress a web
                    // page up as a download; say so plainly.
                    messenger.showSnackBar(
                      SnackBar(
                        content: Text(l10n.assocTdsForm16aNote),
                      ),
                    );
                    return;
                  }
                  final uri = Uri.parse(rawUrl.startsWith('http')
                      ? rawUrl
                      : AppConstants.baseUrl.replaceAll('/api/v2/mobile/', '') + rawUrl);
                  if (await canLaunchUrl(uri)) {
                    await launchUrl(uri, mode: LaunchMode.externalApplication);
                  } else {
                    messenger.showSnackBar(
                      SnackBar(content: Text(l10n.assocTdsCouldNotOpenLink)),
                    );
                  }
                },
                child: Text(l10n.downloadAction, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
              )
            ],
          ),
        ),
        const SizedBox(height: 20),

        // Quarterly Breakdown
        Text(l10n.assocTdsQuarterly, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16, color: Color(0xFF0B194C))),
        const SizedBox(height: 12),
        ...quarters.map((item) {
          final q = item as Map<String, dynamic>;
          final isDeposited = (q['status'] ?? '').toString().contains('Deposited');

          return Container(
            margin: const EdgeInsets.only(bottom: 12),
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(12), border: Border.all(color: Colors.grey.shade200)),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(q['quarter']?.toString() ?? '', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14, color: Color(0xFF0B194C))),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(
                        color: isDeposited ? Colors.green.shade50 : Colors.amber.shade50,
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        isDeposited ? l10n.assocTdsDeposited : l10n.assocTdsInProgress,
                        style: TextStyle(color: isDeposited ? Colors.green.shade700 : Colors.amber.shade800, fontSize: 10, fontWeight: FontWeight.w700),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(l10n.assocTdsCommission(double.tryParse('${q['gross'] ?? ''}')?.toStringAsFixed(0) ?? '-'), style: TextStyle(color: Colors.grey.shade700, fontSize: 13)),
                    Text(l10n.assocTdsTds(double.tryParse('${q['tds_deducted'] ?? ''}')?.toStringAsFixed(0) ?? '-'), style: TextStyle(color: Colors.red.shade700, fontWeight: FontWeight.w700, fontSize: 13)),
                  ],
                ),
                const SizedBox(height: 4),
                Text(l10n.assocTdsChallanRef((q['challan'] ?? '-').toString()), style: TextStyle(color: Colors.grey.shade500, fontSize: 11)),
              ],
            ),
          );
        }),
      ],
    );
  }

  Widget _buildStat(String label, String value, {Color? color}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: TextStyle(color: Colors.grey.shade600, fontSize: 11)),
        const SizedBox(height: 4),
        Text(value, style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15, color: color ?? const Color(0xFF0B194C))),
      ],
    );
  }
}
