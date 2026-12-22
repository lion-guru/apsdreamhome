import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';
import '../../widgets/glass_card.dart';

class EmiSchedulePage extends ConsumerStatefulWidget {
  final int? bookingId;
  const EmiSchedulePage({super.key, this.bookingId});

  @override
  ConsumerState<EmiSchedulePage> createState() => _EmiSchedulePageState();
}

class _EmiSchedulePageState extends ConsumerState<EmiSchedulePage> {
  List<dynamic> _installments = [];
  bool _isLoading = true;

  // Company payment destination from backend central config
  // (GET /payment-accounts); owner-confirmed fallbacks if fetch fails.
  String _upiId = '7007444842.eazypay@icici';
  String _upiName = 'APS DREAM HOMES PVT LTD';
  Map<String, dynamic>? _bankAccount;

  String _formatCurrency(num amount) {
    final fixed = amount.toStringAsFixed(0);
    return '₹${fixed.replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (Match m) => '${m[1]},')}';
  }

  @override
  void initState() {
    super.initState();
    _fetchSchedule();
    _fetchPaymentConfig();
  }

  Future<void> _fetchSchedule() async {
    try {
      final api = ApiService();
      final response = await api.get('/customer/emi-schedule', queryParameters: {'booking_id': widget.bookingId});
      if (mounted) {
        setState(() {
          _installments = (response['data'] as List<dynamic>?) ?? [];
          _isLoading = false;
        });
      }
    } catch (e) {
      AppLogger.error('Error fetching EMI schedule', e);
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _fetchPaymentConfig() async {
    try {
      final api = ApiService();
      final response = await api.get('/payment-accounts');
      final data = response['data'] as Map<String, dynamic>?;
      if (data == null || !mounted) return;
      setState(() {
        final upiId = data['upi_id']?.toString() ?? '';
        if (upiId.isNotEmpty) _upiId = upiId;
        final upiName = data['upi_name']?.toString() ?? '';
        if (upiName.isNotEmpty) _upiName = upiName;
        final bank = data['bank_account'];
        if (bank is Map<String, dynamic>) _bankAccount = bank;
      });
    } catch (_) {
      // Fallback VPA/name above stay in use; config fetch must never block the EMI page.
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.bookingId == null
            ? l10n.emiScheduleTitle
            : l10n.emiScheduleBookingTitle('${widget.bookingId}')),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _installments.isEmpty
          ? RefreshIndicator(
              onRefresh: _fetchSchedule,
              child: ListView(
                children: [
                  const SizedBox(height: 100),
                  Center(
                    child: Text(l10n.noEmiScheduleFound),
                  ),
                ],
              ),
            )
          : RefreshIndicator(
              onRefresh: _fetchSchedule,
              child: ListView.builder(
                padding: const EdgeInsets.all(16),
                itemCount: _installments.length + 1,
                itemBuilder: (context, index) {
                  if (index == 0) return _buildProgressHeader();
                  final emi = _installments[index - 1] as Map<String, dynamic>;
                  return _buildEmiTile(emi);
                },
              ),
            ),
    );
  }

  Widget _buildProgressHeader() {
    final l10n = AppLocalizations.of(context);
    final total = _installments.length;
    final paidCount = _installments
        .where((e) => (e as Map<String, dynamic>)['status'] == 'paid')
        .length;
    final progress = total > 0 ? paidCount / total : 0.0;

    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [
            AppTheme.primaryColor,
            AppTheme.primaryColor.withValues(alpha: 0.8),
          ],
        ),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                l10n.emisPaidProgress('$paidCount', '$total'),
                style: const TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.bold,
                  fontSize: 16,
                ),
              ),
              Text(
                '${(progress * 100).toStringAsFixed(0)}%',
                style: const TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.bold,
                  fontSize: 16,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: LinearProgressIndicator(
              value: progress,
              backgroundColor: Colors.white.withValues(alpha: 0.3),
              valueColor: const AlwaysStoppedAnimation<Color>(Colors.white),
              minHeight: 8,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildEmiTile(Map<String, dynamic> emi) {
    final l10n = AppLocalizations.of(context);
    final String status = emi['status']?.toString() ?? '';
    final bool isPaid = status == 'paid';
    final bool isOverdue = status == 'overdue';

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      child: GlassCard(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: isPaid
                      ? Colors.green.withValues(alpha: 0.1)
                      : Colors.blue.withValues(alpha: 0.1),
                  shape: BoxShape.circle,
                ),
                child: Center(
                  child: Text(
                    (int.tryParse('${emi['emi_number'] ?? ''}') ?? 0).toString(),
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      color: isPaid ? Colors.green : Colors.blue,
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      _formatCurrency(double.tryParse('${emi['amount'] ?? ''}') ?? 0),
                      style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 16,
                      ),
                    ),
                    Text(
                      l10n.dueWithDate(emi['due_date']?.toString() ?? '-'),
                      style: TextStyle(
                        color: Colors.grey.shade600,
                        fontSize: 13,
                      ),
                    ),
                  ],
                ),
              ),
              if (isPaid)
                Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    const Icon(Icons.check_circle, color: Colors.green),
                    Text(
                      l10n.paidShort,
                      style: const TextStyle(
                          color: Colors.green, fontSize: 11),
                    ),
                  ],
                )
              else
                ElevatedButton(
                  onPressed: () => _processPayment(emi),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: isOverdue
                        ? Colors.red
                        : AppTheme.primaryColor,
                    minimumSize: const Size(80, 32),
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 8,
                    ),
                  ),
                  child: Text(l10n.payNow),
                ),
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _processPayment(Map<String, dynamic> emi) async {
    final l10n = AppLocalizations.of(context);
    final emiAmount = double.tryParse('${emi['amount'] ?? ''}') ?? 0;
    final emiNumber = int.tryParse('${emi['emi_number'] ?? ''}') ?? 0;
    final emiId = int.tryParse('${emi['id'] ?? ''}') ?? 0;
    final vpa = _upiId;
    final note = 'EMI_BK${widget.bookingId ?? 0}_INST$emiNumber';
    final upiUri = 'upi://pay?pa=$vpa&pn=${Uri.encodeQueryComponent(_upiName)}&am=${emiAmount.toStringAsFixed(2)}&tn=$note&cu=INR';

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (sheetContext) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    l10n.payEmiNumber('$emiNumber'),
                    style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
                  ),
                  Text(
                    _formatCurrency(emiAmount),
                    style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold, color: AppTheme.primaryColor),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                l10n.dueDateValue('${emi['due_date'] ?? 'N/A'}'),
                style: TextStyle(color: Colors.grey.shade600, fontSize: 13),
              ),
              const Divider(height: 28),

              // Option 1: Instant UPI Apps
              ElevatedButton.icon(
                onPressed: () async {
                  Navigator.pop(sheetContext);
                  final uri = Uri.parse(upiUri);
                  try {
                    await launchUrl(uri, mode: LaunchMode.externalApplication);
                  } catch (e) {
                    if (mounted) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(content: Text(l10n.noUpiAppFound)),
                      );
                    }
                  }
                },
                icon: const Icon(Icons.flash_on, color: Colors.amber),
                label: Text(l10n.payViaAnyUpiApp),
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.primaryColor,
                  foregroundColor: Colors.white,
                  minimumSize: const Size(double.infinity, 50),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
              const SizedBox(height: 12),

              // Option 2: Copy UPI ID
              OutlinedButton.icon(
                onPressed: () {
                  Clipboard.setData(ClipboardData(text: vpa));
                  if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(content: Text(l10n.upiIdCopied(vpa))),
                    );
                  }
                },
                icon: const Icon(Icons.copy, size: 18),
                label: Text(l10n.copyUpiId(vpa)),
                style: OutlinedButton.styleFrom(
                  minimumSize: const Size(double.infinity, 46),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
              const SizedBox(height: 12),

              // Option 3: Submit UTR
              TextButton.icon(
                onPressed: () {
                  Navigator.pop(sheetContext);
                  _showUtrSubmissionDialog(emiId, emiNumber, emiAmount);
                },
                icon: const Icon(Icons.receipt_long, size: 18, color: Colors.green),
                label: Text(
                  l10n.alreadyPaidSubmitReference,
                  style: const TextStyle(color: Colors.green, fontWeight: FontWeight.bold),
                ),
                style: TextButton.styleFrom(
                  minimumSize: const Size(double.infinity, 46),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _showUtrSubmissionDialog(int emiId, int emiNumber, double amount) {
    final l10n = AppLocalizations.of(context);
    final controller = TextEditingController();
    String mode = 'upi';
    final modeLabels = {
      'upi': ('UPI', l10n.upiReferenceLabel, l10n.upiReferenceHint),
      'bank_transfer': (
        l10n.bankTransferNeft,
        l10n.transactionUtrLabel,
        l10n.bankReferenceHint
      ),
      'cash': (l10n.cashOffice, l10n.officeReceiptLabel, l10n.cashReceiptHint),
    };
    showDialog<void>(
      context: context,
      builder: (dialogCtx) => StatefulBuilder(
        builder: (dialogCtx, setDialogState) => AlertDialog(
          title: Text(l10n.submitPaymentReferenceTitle('$emiNumber')),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(l10n.amountWithValue(_formatCurrency(amount)), style: const TextStyle(fontWeight: FontWeight.bold)),
              const SizedBox(height: 8),
              Text(
                l10n.utrDialogNote,
                style: const TextStyle(fontSize: 12, color: Colors.black54),
              ),
              const SizedBox(height: 12),
              Wrap(
                spacing: 8,
                children: modeLabels.entries.map((e) {
                  final selected = mode == e.key;
                  return ChoiceChip(
                    label: Text(e.value.$1),
                    selected: selected,
                    onSelected: (_) => setDialogState(() => mode = e.key),
                  );
                }).toList(),
              ),
              const SizedBox(height: 12),
              if (mode == 'upi') ...[
                Text(
                  l10n.payToUpi(_upiId, _upiName),
                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Colors.black54),
                ),
                const SizedBox(height: 12),
              ],
              if (mode == 'bank_transfer' && _bankAccount != null) ...[
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(color: Colors.blue.shade50, borderRadius: BorderRadius.circular(8)),
                  child: SelectableText(
                    [
                      if (_bankAccount!['bank_name']?.toString().isNotEmpty ?? false) '${l10n.fieldBank}: ${_bankAccount!['bank_name']}',
                      if (_bankAccount!['account_name']?.toString().isNotEmpty ?? false) '${l10n.fieldAccountName}: ${_bankAccount!['account_name']}',
                      if (_bankAccount!['account_number']?.toString().isNotEmpty ?? false) '${l10n.fieldAccountNo}: ${_bankAccount!['account_number']}',
                      if (_bankAccount!['ifsc']?.toString().isNotEmpty ?? false) '${l10n.fieldIfsc}: ${_bankAccount!['ifsc']}',
                      if (_bankAccount!['branch']?.toString().isNotEmpty ?? false) '${l10n.fieldBranch}: ${_bankAccount!['branch']}',
                    ].join('\n'),
                    style: const TextStyle(fontSize: 13),
                  ),
                ),
                const SizedBox(height: 12),
              ],
              TextField(
                controller: controller,
                decoration: InputDecoration(
                  labelText: modeLabels[mode]!.$2,
                  hintText: modeLabels[mode]!.$3,
                  border: const OutlineInputBorder(),
                ),
                keyboardType: TextInputType.text,
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogCtx),
              child: Text(l10n.cancel),
            ),
            ElevatedButton(
              onPressed: () async {
                final ref = controller.text.trim();
                if (ref.length < 6) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text(l10n.invalidTransactionReference)),
                  );
                  return;
                }
                Navigator.pop(dialogCtx);
                setState(() => _isLoading = true);
                try {
                  final api = ApiService();
                  final res = await api.post('/customer/pay-emi', data: {
                    'emi_id': emiId,
                    'amount': amount,
                    'utr_number': ref,
                    'transaction_ref': ref,
                    'payment_mode': mode,
                    'payment_method': mode,
                  });
                  if ((res as Map<String, dynamic>?)?['success'] == true) {
                    _fetchSchedule();
                    if (mounted) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(
                          content: Text(l10n.paymentReferenceSubmitted),
                          backgroundColor: Colors.green,
                        ),
                      );
                    }
                  } else if (mounted) {
                    setState(() => _isLoading = false);
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(((res as Map<String, dynamic>?)?['error'] ?? (res as Map<String, dynamic>?)?['message'] ?? l10n.submissionRejected).toString()),
                        backgroundColor: Colors.red,
                      ),
                    );
                  }
                } catch (e) {
                  AppLogger.error('Error submitting payment reference', e);
                  if (mounted) {
                    setState(() => _isLoading = false);
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(l10n.submitReferenceFailed),
                        backgroundColor: Colors.red,
                      ),
                    );
                  }
                }
              },
              child: Text(l10n.submitReference),
            ),
          ],
        ),
      ),
    );
  }
}

// Note: styling handled inline above
