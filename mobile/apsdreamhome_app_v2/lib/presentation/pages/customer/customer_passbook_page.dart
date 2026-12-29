import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';
import '../../../core/utils/parse_helpers.dart';

final passbookProvider = FutureProvider<Map<String, dynamic>>((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/api/v2/mobile/passbook');
  if (res['success'] == true && res['data'] != null) {
    return res['data'] as Map<String, dynamic>;
  }
  // No fabricated fallback: a money screen must never invent balances.
  throw Exception(res['message']?.toString() ?? 'Could not load passbook');
});

class CustomerPassbookPage extends ConsumerStatefulWidget {
  const CustomerPassbookPage({super.key});

  @override
  ConsumerState<CustomerPassbookPage> createState() =>
      _CustomerPassbookPageState();
}

class _CustomerPassbookPageState extends ConsumerState<CustomerPassbookPage> {
  double _prepaySliderValue = 50000.0;
  bool _simulating = false;
  bool _downloadingStatement = false;
  Map<String, dynamic>? _simulationResult;

  Future<void> _runSimulation(double balance, double emi, double rate) async {
    setState(() => _simulating = true);
    final api = ApiService();
    try {
      final res = await api.post(
        '/api/v2/mobile/passbook/simulate',
        data: {
          'prepay_amount': _prepaySliderValue,
          'balance_remaining': balance,
          'monthly_emi': emi,
          'annual_rate': rate,
        },
      );
      if (res['success'] == true) {
        setState(() => _simulationResult = res['data'] as Map<String, dynamic>);
      }
    } catch (e) {
      debugPrint('Simulation error: $e');
    } finally {
      if (mounted) setState(() => _simulating = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final passbookAsync = ref.watch(passbookProvider);

    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F0),
      appBar: AppBar(
        title: Text(
          AppLocalizations.of(context).digitalPassbook,
          style: const TextStyle(
            fontWeight: FontWeight.w700,
            color: Color(0xFF0B194C),
          ),
        ),
        backgroundColor: Colors.white,
        elevation: 0.5,
        iconTheme: const IconThemeData(color: Color(0xFF0B194C)),
        actions: [
          IconButton(
            tooltip: AppLocalizations.of(context).refreshLabel,
            icon: const Icon(Icons.refresh),
            onPressed: () => ref.invalidate(passbookProvider),
          ),
        ],
      ),
      body: passbookAsync.when(
        data: (data) => _buildBody(context, data),
        loading: () => const Center(
          child: CircularProgressIndicator(color: AppTheme.primaryColor),
        ),
        error: (e, _) => Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.error_outline, size: 48, color: Colors.red),
              const SizedBox(height: 12),
              Text(AppLocalizations.of(context).couldNotLoadPassbookWithError('$e'), textAlign: TextAlign.center),
              const SizedBox(height: 16),
              ElevatedButton(
                onPressed: () => ref.invalidate(passbookProvider),
                child: Text(AppLocalizations.of(context).retry),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildBody(BuildContext context, Map<String, dynamic> data) {
    final summary = (data['summary'] as Map<String, dynamic>?) ?? {};
    final ledger = (data['ledger'] as List<dynamic>?) ?? [];
    final totalVal = parseDouble(summary['total_plot_value']);
    final totalPaid = parseDouble(summary['total_paid']);
    final balance = parseDouble(summary['balance_remaining']);
    final monthlyEmi = parseDouble(summary['monthly_emi']);
    final annualRate = parseDouble(summary['annual_interest_rate_pct']);
    final progress = (totalPaid / (totalVal > 0 ? totalVal : 1)).clamp(
      0.0,
      1.0,
    );

    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(passbookProvider),
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // 1. Plot Overview & Progress Card
          GlassCard(
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        AppLocalizations.of(context).plotPassbookSummary,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          fontSize: 16,
                          color: Color(0xFF0B194C),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Flexible(
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 4,
                        ),
                        decoration: BoxDecoration(
                          color: const Color(0xFFD4AF37).withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Text(
                          AppLocalizations.of(context).verificationOnRequest,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            color: Color(0xFF8B6B10),
                            fontSize: 11,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                LinearProgressIndicator(
                  value: progress,
                  backgroundColor: Colors.grey.shade200,
                  valueColor: const AlwaysStoppedAnimation<Color>(
                    Color(0xFFD4AF37),
                  ),
                  minHeight: 8,
                  borderRadius: BorderRadius.circular(4),
                ),
                const SizedBox(height: 8),
                Text(
                  '${(progress * 100).toStringAsFixed(1)}% Repaid',
                  style: TextStyle(
                    color: Colors.grey.shade700,
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const Divider(height: 24),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    _buildStatCol(
                      AppLocalizations.of(context).totalPlotValue,
                      '₹${totalVal.toStringAsFixed(0)}',
                    ),
                    _buildStatCol(
                      AppLocalizations.of(context).totalPaidLabel,
                      '₹${totalPaid.toStringAsFixed(0)}',
                      color: Colors.green.shade700,
                    ),
                    _buildStatCol(
                      AppLocalizations.of(context).balanceDues,
                      '₹${balance.toStringAsFixed(0)}',
                      color: Colors.red.shade700,
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),

          // 2. Prepayment Savings Simulator
          GlassCard(
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(Icons.savings_outlined, color: Color(0xFFD4AF37)),
                    const SizedBox(width: 8),
                    Text(
                      AppLocalizations.of(context).prepaymentSimulator,
                      style: const TextStyle(
                        fontWeight: FontWeight.w700,
                        fontSize: 16,
                        color: Color(0xFF0B194C),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Text(
                  AppLocalizations.of(context).prepaymentSimulatorHint,
                  style: TextStyle(color: Colors.grey.shade600, fontSize: 13),
                ),
                const SizedBox(height: 16),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      AppLocalizations.of(context).prepayExtraAmount,
                      style: const TextStyle(
                        fontWeight: FontWeight.w600,
                        fontSize: 14,
                      ),
                    ),
                    Text(
                      '₹${_prepaySliderValue.toStringAsFixed(0)}',
                      style: const TextStyle(
                        fontWeight: FontWeight.w800,
                        fontSize: 16,
                        color: Color(0xFF0B194C),
                      ),
                    ),
                  ],
                ),
                Slider(
                  value: _prepaySliderValue,
                  min: 10000,
                  max: 300000,
                  divisions: 29,
                  activeColor: const Color(0xFF0B194C),
                  inactiveColor: Colors.grey.shade300,
                  onChanged: (val) {
                    setState(() => _prepaySliderValue = val);
                  },
                ),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0B194C),
                      foregroundColor: Colors.white,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                      padding: const EdgeInsets.symmetric(vertical: 12),
                    ),
                    onPressed: _simulating
                        ? null
                        : () => _runSimulation(balance, monthlyEmi, annualRate),
                    child: _simulating
                        ? const SizedBox(
                            height: 16,
                            width: 16,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: AppTheme.primaryColor,
                            ),
                          )
                        : Text(
                            AppLocalizations.of(context).calculateSavings,
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
                  ),
                ),
                if (_simulationResult != null) ...[
                  const SizedBox(height: 16),
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: Colors.green.shade50,
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: Colors.green.shade200),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          _simulationResult!['headline']?.toString() ?? '',
                          style: TextStyle(
                            fontWeight: FontWeight.w700,
                            color: Colors.green.shade900,
                            fontSize: 13,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(
                              AppLocalizations.of(context).tenureSaved(
                                int.tryParse(
                                      '${_simulationResult!['months_saved']}',
                                    ) ??
                                    0,
                              ),
                              style: TextStyle(
                                color: Colors.green.shade800,
                                fontWeight: FontWeight.w600,
                                fontSize: 12,
                              ),
                            ),
                            Text(
                              AppLocalizations.of(context).interestSaved(
                                '${_simulationResult!['interest_saved']}',
                              ),
                              style: TextStyle(
                                color: Colors.green.shade800,
                                fontWeight: FontWeight.w600,
                                fontSize: 12,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 20),

          // 3. Statement Download Action
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: Colors.grey.shade200),
            ),
            child: Row(
              children: [
                const Icon(
                  Icons.picture_as_pdf_outlined,
                  color: Colors.red,
                  size: 36,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        AppLocalizations.of(context).officialPassbook,
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          fontSize: 14,
                          color: Color(0xFF0B194C),
                        ),
                      ),
                      Text(
                        AppLocalizations.of(context).caBankVerified,
                        style: const TextStyle(color: Colors.grey, fontSize: 12),
                      ),
                    ],
                  ),
                ),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFFD4AF37),
                    foregroundColor: const Color(0xFF0B194C),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(8),
                    ),
                  ),
                  onPressed: _downloadingStatement
                      ? null
                      : () async {
                          // Authenticated statement download (the old
                          // unauthenticated browser launch always bounced
                          // to the web login). Booking id is carried in
                          // the statement_pdf_url path segment.
                          final pdfUrl =
                              data['statement_pdf_url']?.toString() ?? '';
                          final segs = pdfUrl.split('/');
                          final bookingId = segs.length >= 2
                              ? int.tryParse(segs[segs.length - 2])
                              : null;
                          if (bookingId == null) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(
                                content: Text(
                                    AppLocalizations.of(context).statementUnavailable),
                              ),
                            );
                            return;
                          }
                          setState(() => _downloadingStatement = true);
                          final messenger = ScaffoldMessenger.of(context);
                          try {
                            final result = await ApiService()
                                .downloadPassbookStatement(bookingId);
                            final bytes = result['bytes'];
                            if (bytes is! List<int>) {
                              throw Exception('Invalid statement file');
                            }
                            final dir = await getTemporaryDirectory();
                            final file = File(
                                '${dir.path}/Passbook_Statement_$bookingId.pdf');
                            await file.writeAsBytes(bytes);
                            if (!mounted) return;
                            await SharePlus.instance.share(
                              ShareParams(
                                files: [XFile(file.path)],
                                subject: AppLocalizations.current.passbookStatementSubject,
                                text: AppLocalizations.current.passbookStatementShareText,
                              ),
                            );
                          } catch (_) {
                            if (!mounted) return;
                            messenger.showSnackBar(
                              const SnackBar(
                                content: Text(
                                    'Statement download failed. Please try again.'),
                              ),
                            );
                          } finally {
                            if (mounted) {
                              setState(() => _downloadingStatement = false);
                            }
                          }
                        },
                  child: const Text(
                    'Download',
                    style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),

          // 4. Ledger Table
          const Text(
            'Installment Payment Ledger',
            style: TextStyle(
              fontWeight: FontWeight.w700,
              fontSize: 16,
              color: Color(0xFF0B194C),
            ),
          ),
          const SizedBox(height: 12),
          if (ledger.isEmpty)
            Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Text(AppLocalizations.of(context).noInstallmentsRecordedYet),
              ),
            )
          else
            ...ledger.map((item) {
              final row = item as Map<String, dynamic>;
              final isPaid = (row['status'] ?? '') == 'Paid';
              return Container(
                margin: const EdgeInsets.only(bottom: 8),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: Colors.grey.shade200),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Installment #${row['installment_no'] ?? '-'}',
                          style: const TextStyle(
                            fontWeight: FontWeight.w700,
                            color: Color(0xFF0B194C),
                            fontSize: 14,
                          ),
                        ),
                        Text(
                          'Due Date: ${row['due_date'] ?? '-'}',
                          style: TextStyle(
                            color: Colors.grey.shade600,
                            fontSize: 12,
                          ),
                        ),
                        if (row['txn_ref'] != null)
                          Text(
                            'Ref: ${row['txn_ref']}',
                            style: TextStyle(
                              color: Colors.grey.shade500,
                              fontSize: 11,
                            ),
                          ),
                      ],
                    ),
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Text(
                          '₹${row['amount'] == null ? '-' : parseDouble(row['amount']).toStringAsFixed(0)}',
                          style: const TextStyle(
                            fontWeight: FontWeight.w800,
                            fontSize: 15,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 2,
                          ),
                          decoration: BoxDecoration(
                            color: isPaid
                                ? Colors.green.shade50
                                : Colors.orange.shade50,
                            borderRadius: BorderRadius.circular(6),
                            border: Border.all(
                              color: isPaid
                                  ? Colors.green.shade200
                                  : Colors.orange.shade200,
                            ),
                          ),
                          child: Text(
                            row['status']?.toString() ?? 'Pending',
                            style: TextStyle(
                              color: isPaid
                                  ? Colors.green.shade700
                                  : Colors.orange.shade700,
                              fontSize: 11,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }

  Widget _buildStatCol(String label, String value, {Color? color}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(color: Colors.grey.shade600, fontSize: 11),
        ),
        const SizedBox(height: 4),
        Text(
          value,
          style: TextStyle(
            fontWeight: FontWeight.w800,
            fontSize: 15,
            color: color ?? const Color(0xFF0B194C),
          ),
        ),
      ],
    );
  }
}
