import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../data/repositories/kyc_repository_provider.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/parse_helpers.dart';

/// Home-loan application: customer submits amount/income/tenure; the
/// lead lands in loan_applications (same desk the web loan flow uses).
class HomeLoanApplyPage extends ConsumerStatefulWidget {
  const HomeLoanApplyPage({super.key});

  @override
  ConsumerState<HomeLoanApplyPage> createState() => _HomeLoanApplyPageState();
}

class _HomeLoanApplyPageState extends ConsumerState<HomeLoanApplyPage> {
  final _formKey = GlobalKey<FormState>();
  final _amountCtrl = TextEditingController();
  final _incomeCtrl = TextEditingController();
  final _bankCtrl = TextEditingController();
  final _propertyCtrl = TextEditingController();
  int _tenureYears = 20;
  bool _submitting = false;
  List<Map<String, dynamic>> _myApplications = [];
  bool _loadingApps = true;

  @override
  void initState() {
    super.initState();
    _loadMine();
  }

  @override
  void dispose() {
    _amountCtrl.dispose();
    _incomeCtrl.dispose();
    _bankCtrl.dispose();
    _propertyCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadMine() async {
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.get('/api/v2/mobile/home-loan/my-applications');
      if (!mounted) return;
      if (res['success'] == true) {
        final data = (res['data'] as List?) ?? const [];
        setState(() {
          _myApplications = data
              .whereType<Map<dynamic, dynamic>>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
          _loadingApps = false;
        });
        return;
      }
    } catch (_) {}
    if (mounted) setState(() => _loadingApps = false);
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _submitting = true);
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.post('/api/v2/mobile/home-loan/apply', data: {
        'loan_amount': double.tryParse(_amountCtrl.text.trim()) ?? 0,
        'monthly_income':
            double.tryParse(_incomeCtrl.text.trim()) ?? 0,
        'tenure_years': _tenureYears,
        'bank_preference': _bankCtrl.text.trim(),
        'property_ref': _propertyCtrl.text.trim(),
      });
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ??
                AppLocalizations.of(context).loanApplicationSubmitted),
            backgroundColor: Colors.green,
          ),
        );
        _amountCtrl.clear();
        _incomeCtrl.clear();
        _bankCtrl.clear();
        _propertyCtrl.clear();
        _loadMine();
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ??
                AppLocalizations.of(context).couldNotSubmitApplication),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(AppLocalizations.of(context).couldNotSubmitApplication),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  String _statusLabel(String s) {
    final l10n = AppLocalizations.current;
    return switch (s.toLowerCase()) {
      'pending' => l10n.loanStatusSubmitted,
      'under_review' => l10n.loanStatusUnderReview,
      'approved' => l10n.loanStatusApproved,
      'rejected' => l10n.loanStatusRejected,
      'completed' => l10n.statusCompleted,
      'cancelled' => l10n.statusCancelled,
      _ => s,
    };
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      backgroundColor: AppTheme.surfaceColor,
      appBar: AppBar(
        title: Text(l10n.homeLoanApplyTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text(
            l10n.homeLoanIntro,
            style: const TextStyle(
                fontSize: 13.5, color: Colors.black54, height: 1.4),
          ),
          const SizedBox(height: 16),
          Form(
            key: _formKey,
            child: Column(
              children: [
                TextFormField(
                  controller: _amountCtrl,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(
                    labelText: l10n.loanAmountLabel,
                    prefixText: '₹ ',
                    border: const OutlineInputBorder(),
                  ),
                  validator: (v) {
                    final n = double.tryParse((v ?? '').trim());
                    if (n == null || n <= 0) return l10n.enterValidLoanAmount;
                    return null;
                  },
                ),
                const SizedBox(height: 14),
                TextFormField(
                  controller: _incomeCtrl,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(
                    labelText: l10n.monthlyIncomeLabel,
                    prefixText: '₹ ',
                    border: const OutlineInputBorder(),
                  ),
                  // Loan desk processes eligibility from this number — a
                  // blank/0 income row is unactionable (IMG-06 audit).
                  validator: (v) {
                    final n = double.tryParse((v ?? '').trim());
                    if (n == null || n <= 0) return l10n.enterValidAmount;
                    return null;
                  },
                ),
                const SizedBox(height: 14),
                DropdownButtonFormField<int>(
                  initialValue: _tenureYears,
                  decoration: InputDecoration(
                    labelText: l10n.tenureYearsLabel,
                    border: const OutlineInputBorder(),
                  ),
                  items: [5, 10, 15, 20, 25, 30]
                      .map((y) => DropdownMenuItem(
                          value: y, child: Text(l10n.yearsCount(y))))
                      .toList(),
                  onChanged: (v) {
                    if (v != null) setState(() => _tenureYears = v);
                  },
                ),
                const SizedBox(height: 14),
                TextFormField(
                  controller: _bankCtrl,
                  decoration: InputDecoration(
                    labelText: l10n.preferredBankOptional,
                    border: const OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 14),
                TextFormField(
                  controller: _propertyCtrl,
                  decoration: InputDecoration(
                    labelText: l10n.forWhichPlotOptional,
                    hintText: l10n.plotRefHint,
                    border: const OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  'APS Support / APS सपोर्ट: +91 ${AppConstants.supportPhone} — Call / कॉल करें',
                  style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                ),
                const SizedBox(height: 18),
                SizedBox(
                  width: double.infinity,
                  height: 52,
                  child: ElevatedButton.icon(
                    onPressed: _submitting ? null : _submit,
                    icon: _submitting
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(
                                color: Colors.white, strokeWidth: 2))
                        : const Icon(Icons.send_rounded),
                    label: Text(l10n.submitApplication),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppTheme.primaryColor,
                      foregroundColor: Colors.white,
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 28),
          Text(l10n.myApplicationsTitle,
              style: const TextStyle(
                  fontSize: 16, fontWeight: FontWeight.w800)),
          const SizedBox(height: 10),
          if (_loadingApps)
            const Center(child: CircularProgressIndicator())
          else if (_myApplications.isEmpty)
            Text(l10n.noApplicationsYet,
                style: TextStyle(color: Colors.grey.shade600))
          else
            ..._myApplications.map((a) {
              final status = (a['status'] ?? '').toString();
              return Card(
                margin: const EdgeInsets.only(bottom: 10),
                elevation: 0,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                  side: BorderSide(color: Colors.grey.shade200),
                ),
                child: ListTile(
                  leading: const Icon(Icons.account_balance_rounded,
                      color: AppTheme.primaryColor),
                  title: Text(
                      '₹${parseDouble(a['loan_amount']).toStringAsFixed(0)} · ${l10n.yearsCount(parseInt(a['tenure_years']))}'),
                  subtitle: Text(
                    '${_statusLabel(status)} · ${(a['created_at'] ?? '').toString().split(' ').first}',
                  ),
                  trailing: Chip(
                    label: Text(statusLabel(AppLocalizations.of(context), status),
                        style: const TextStyle(fontSize: 10)),
                  ),
                ),
              );
            }),
          const SizedBox(height: 24),
        ],
      ),
    );
  }
}

