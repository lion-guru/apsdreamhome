import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../core/services/api_service.dart';
import '../../../core/localization/app_localizations.dart';
import '../../widgets/glass_card.dart';
import '../../../core/utils/parse_helpers.dart';

class InvestmentFormPage extends StatefulWidget {
  final String planId;

  const InvestmentFormPage({super.key, required this.planId});

  @override
  State<InvestmentFormPage> createState() => _InvestmentFormPageState();
}

class _InvestmentFormPageState extends State<InvestmentFormPage> {
  bool _isLoading = true;
  bool _isSubmitting = false;
  String? _error;
  Map<String, dynamic>? _plan;
  final TextEditingController _amountCtrl = TextEditingController();
  String _paymentMode = 'wallet';

  @override
  void initState() {
    super.initState();
    _fetchPlans();
  }

  @override
  void dispose() {
    _amountCtrl.dispose();
    super.dispose();
  }

  Future<void> _fetchPlans() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final response = await ApiService().get('/investment-plans');
      final data = response['data'];
      final List<Map<String, dynamic>> plans = (data is List)
          ? data.map((e) => Map<String, dynamic>.from(e as Map)).toList()
          : <Map<String, dynamic>>[];
      if (!mounted) return;
      Map<String, dynamic>? found;
      for (final p in plans) {
        if ((p['id']?.toString() ?? '') == widget.planId) {
          found = p;
          break;
        }
      }
      setState(() {
        _plan = found;
        _isLoading = false;
        if (found == null) {
          _error = AppLocalizations.current.planNotFound;
        } else if (found['min_amount'] != null) {
          final minAmt = parseDouble(found['min_amount']);
          if (minAmt > 0) {
            _amountCtrl.text = minAmt.toStringAsFixed(0);
          }
        }
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString();
        _isLoading = false;
      });
    }
  }

  Future<void> _submit() async {
    final l10n = AppLocalizations.of(context);
    final amount = double.tryParse(_amountCtrl.text.trim()) ?? 0;
    if (amount <= 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(l10n.enterValidAmount)),
      );
      return;
    }
    final minAmt = parseDouble(_plan?['min_amount']);
    if (_plan?['min_amount'] != null && amount < minAmt) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
            content: Text(
                l10n.minInvestmentAmount(minAmt.toStringAsFixed(0)))),
      );
      return;
    }
    setState(() => _isSubmitting = true);
    try {
      final result = await ApiService().post(
        '/user/invest',
        data: {
          'plan_id': int.tryParse(widget.planId) ?? 0,
          'amount': amount,
          'payment_mode': _paymentMode,
        },
      );
      if (!mounted) return;
      final ok = (result['success'] as bool?) ?? false;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(ok
              ? l10n.investmentSuccessful
              : (result['error']?.toString() ?? l10n.investmentFailed)),
        ),
      );
      if (ok) context.go('/user/investments');
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(l10n.errorWith('$e'))),
      );
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(l10n.investTitle), centerTitle: true),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _error != null || _plan == null
              ? Center(
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      const Icon(Icons.error_outline,
                          size: 64, color: Colors.red),
                      const SizedBox(height: 16),
                      Text(l10n.errorWith(_error ?? l10n.planNotFound)),
                      const SizedBox(height: 16),
                      ElevatedButton(
                        onPressed: () => context.pop(),
                        child: Text(l10n.goBack),
                      ),
                    ],
                  ),
                )
              : SingleChildScrollView(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      GlassCard(
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                _plan!['plan_name']?.toString() ??
                                    l10n.investmentPlanFallback,
                                style: const TextStyle(
                                    fontSize: 18,
                                    fontWeight: FontWeight.bold),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                _plan!['description']?.toString() ?? '',
                                style: TextStyle(
                                    color: Colors.grey[700], fontSize: 13),
                              ),
                              const SizedBox(height: 12),
                              Row(
                                children: [
                                  Expanded(
                                    child: _fact(
                                        l10n.expectedReturn,
                                        l10n.percentPerAnnum(parseNum(
                                                _plan!['expected_return_pct'])
                                            .toStringAsFixed(1))),
                                  ),
                                  Expanded(
                                    child: _fact(
                                        l10n.tenureLabel,
                                        l10n.monthsCount(_plan![
                                                    'tenure_months']
                                                ?.toString() ??
                                            '-')),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 16),
                      Text(l10n.investmentAmountLabel,
                          style: const TextStyle(fontWeight: FontWeight.bold)),
                      const SizedBox(height: 8),
                      TextField(
                        controller: _amountCtrl,
                        keyboardType:
                            const TextInputType.numberWithOptions(decimal: true),
                        decoration: InputDecoration(
                          border: const OutlineInputBorder(),
                          prefixText: '\u20B9 ',
                          hintText: l10n.enterAmountHint,
                        ),
                      ),
                      const SizedBox(height: 16),
                      Text(l10n.paymentModeLabel,
                          style: const TextStyle(fontWeight: FontWeight.bold)),
                      const SizedBox(height: 8),
                      DropdownButtonFormField<String>(
                        initialValue: _paymentMode,
                        decoration: const InputDecoration(
                            border: OutlineInputBorder()),
                        items: [
                          DropdownMenuItem(
                              value: 'wallet',
                              child: Text(l10n.paymentModeWallet)),
                          DropdownMenuItem(
                              value: 'razorpay',
                              child: Text(l10n.paymentModeRazorpay)),
                          DropdownMenuItem(
                              value: 'bank_transfer',
                              child: Text(l10n.paymentModeBankTransfer)),
                        ],
                        onChanged: (v) =>
                            setState(() => _paymentMode = v ?? 'wallet'),
                      ),
                      const SizedBox(height: 24),
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton.icon(
                          onPressed: _isSubmitting ? null : _submit,
                          icon: _isSubmitting
                              ? const SizedBox(
                                  width: 18,
                                  height: 18,
                                  child: CircularProgressIndicator(
                                      strokeWidth: 2, color: Colors.white),
                                )
                              : const Icon(Icons.check),
                          label: Text(_isSubmitting
                              ? l10n.processing
                              : l10n.confirmInvestment),
                        ),
                      ),
                      const SizedBox(height: 40),
                    ],
                  ),
                ),
    );
  }

  Widget _fact(String label, String value) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label,
            style: TextStyle(color: Colors.grey[600], fontSize: 12)),
        Text(value,
            style: const TextStyle(
                fontSize: 15, fontWeight: FontWeight.bold)),
      ],
    );
  }
}
