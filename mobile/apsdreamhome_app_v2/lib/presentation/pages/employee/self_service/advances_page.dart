import 'package:flutter/material.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import 'self_service_common.dart';
import '../../../../core/localization/app_localizations.dart';

/// Salary advances and loans.
/// APIs: GET /self-service/advances, GET /self-service/advances/{id},
/// POST /self-service/advances/apply.
class EmployeeAdvancesPage extends StatefulWidget {
  const EmployeeAdvancesPage({super.key, this.api});

  final SelfServiceApi? api;

  @override
  State<EmployeeAdvancesPage> createState() => _EmployeeAdvancesPageState();
}

class _EmployeeAdvancesPageState extends State<EmployeeAdvancesPage> {
  late final SelfServiceApi _api = widget.api ?? SelfServiceApi();
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _advances = [];
  List<Map<String, dynamic>> _repayments = [];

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
      final res = await _api.get(AppConstants.advancesEndpoint);
      final data = asMap(res['data']);
      if (!mounted) return;
      setState(() {
        _advances = asMapList(data['advances']);
        _repayments = asMapList(data['pending_repayments']);
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Could not load advances. Please retry.';
        _loading = false;
      });
    }
  }

  Future<void> _openDetail(Map<String, dynamic> item) async {
    final id = int.tryParse('${item['id'] ?? ''}');
    if (id == null) return;
    Map<String, dynamic> detail = item;
    if (mounted) {
      try {
        final res = await _api.get('${AppConstants.advancesEndpoint}/$id');
        detail = asMap(res['data']);
        if (detail.isEmpty) detail = item;
      } catch (_) {
        // Detail endpoint unavailable — show what the list already carried.
      }
    }
    if (!mounted) return;
    final l10n = AppLocalizations.of(context);
    showSelfServiceSheet(
      context,
      title: l10n.advanceDetailTitle('${detail['id'] ?? id}'),
      builder: (ctx) => Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              StatusChip(status: firstValue(detail, const ['status'])),
              const SizedBox(width: 8),
              Text(
                titleCase(firstValue(detail, const ['type'], fallback: 'advance')),
                style: const TextStyle(
                    fontSize: 12, color: AppTheme.textSecondaryLight),
              ),
            ],
          ),
          const SizedBox(height: 12),
          DetailRow(
              label: l10n.amountLabel,
              value: moneyInr(detail['amount'] ?? detail['principal'])),
          DetailRow(
              label: l10n.installmentsLabel,
              value: firstValue(detail, const ['installments'])),
          DetailRow(label: l10n.emiLabel, value: _emiText(detail['emi_amount'])),
          DetailRow(
              label: l10n.interestRateLabel,
              value: firstValue(detail, const ['interest_rate'])),
          DetailRow(
              label: l10n.requestedOnLabel, value: formatDateTime(detail['requested_at'])),
          DetailRow(
              label: l10n.approvedOnLabel, value: formatDateTime(detail['approved_at'])),
          DetailRow(
              label: l10n.disbursedOnLabel,
              value: formatDateTime(detail['disbursed_at'])),
          DetailRow(
              label: l10n.outstandingLabel,
              value: _hasValue(detail['outstanding_amount'])
                  ? moneyInr(detail['outstanding_amount'])
                  : ''),
          DetailRow(
              label: l10n.reasonLabel, value: firstValue(detail, const ['reason', 'purpose'])),
        ],
      ),
    );
  }

  bool _hasValue(dynamic v) => v != null && '$v'.trim().isNotEmpty;

  String _emiText(dynamic v) =>
      _hasValue(v) && (double.tryParse('$v') ?? 0) > 0 ? moneyInr(v) : '';

  Future<void> _openApplySheet() async {
    String type = 'advance';
    final amountCtrl = TextEditingController();
    final installmentsCtrl = TextEditingController(text: '6');
    final interestCtrl = TextEditingController();
    final formKey = GlobalKey<FormState>();
    bool submitting = false;

    final l10n = AppLocalizations.of(context);
    await showSelfServiceSheet(
      context,
      title: l10n.applyForAdvanceOrLoanTitle,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          Future<void> submit() async {
            if (!(formKey.currentState?.validate() ?? false)) return;
            setSheetState(() => submitting = true);
            final messenger = ScaffoldMessenger.of(context);
            final navigator = Navigator.of(ctx);
            try {
              final res = await _api.post(
                AppConstants.advancesApplyEndpoint,
                data: {
                  'type': type,
                  'amount': double.tryParse(amountCtrl.text.trim()) ?? 0,
                  'installments':
                      int.tryParse(installmentsCtrl.text.trim()) ?? 1,
                  'interest_rate':
                      double.tryParse(interestCtrl.text.trim()) ?? 0,
                },
              );
              if (!mounted) return;
              if (res['success'] == true) {
                navigator.pop();
                messenger.showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.current.advanceRequestSubmitted),
                    backgroundColor: AppTheme.successColor,
                  ),
                );
                _load();
              } else {
                setSheetState(() => submitting = false);
                messenger.showSnackBar(
                  SnackBar(
                    content: Text(
                      '${res['message'] ?? res['error'] ?? AppLocalizations.current.couldNotSubmitRequest}',
                    ),
                    backgroundColor: AppTheme.errorColor,
                  ),
                );
              }
            } catch (e) {
              if (!mounted) return;
              setSheetState(() => submitting = false);
              messenger.showSnackBar(
                SnackBar(
                  content: Text(AppLocalizations.current.couldNotSubmit('$e')),
                  backgroundColor: AppTheme.errorColor,
                ),
              );
            }
          }

          return Form(
            key: formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: type,
                  decoration: selfServiceFieldDecoration(l10n.typeLabel),
                  items: [
                    DropdownMenuItem(value: 'advance', child: Text(AppLocalizations.current.salaryAdvance)),
                    DropdownMenuItem(value: 'loan', child: Text(AppLocalizations.current.loanEmi)),
                  ],
                  onChanged: (v) => setSheetState(() => type = v ?? 'advance'),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: amountCtrl,
                  keyboardType:
                      const TextInputType.numberWithOptions(decimal: true),
                  decoration: selfServiceFieldDecoration(l10n.amountRupeeRequiredLabel),
                  validator: (v) {
                    final n = double.tryParse(v ?? '');
                    return (n == null || n <= 0) ? l10n.enterValidAmount : null;
                  },
                ),
                if (type == 'loan') ...[
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: installmentsCtrl,
                    keyboardType: TextInputType.number,
                    decoration:
                        selfServiceFieldDecoration('Installments (2–24) *'),
                    validator: (v) {
                      final n = int.tryParse(v ?? '');
                      return (n == null || n < 2 || n > 24)
                          ? 'Loans need 2–24 installments'
                          : null;
                    },
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: interestCtrl,
                    keyboardType:
                        const TextInputType.numberWithOptions(decimal: true),
                    decoration: selfServiceFieldDecoration(
                        l10n.interestRateOptionalLabel),
                  ),
                ],
                const SizedBox(height: 8),
                Text(
                  l10n.hrReviewsAdvanceNote,
                  style: const TextStyle(
                      fontSize: 11, color: AppTheme.textSecondaryLight),
                ),
                const SizedBox(height: 16),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: submitting ? null : submit,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppTheme.primaryColor,
                      foregroundColor: Colors.white,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                    child: submitting
                        ? const SizedBox(
                            height: 18,
                            width: 18,
                            child: CircularProgressIndicator(
                                strokeWidth: 2, color: Colors.white),
                          )
                        : Text(AppLocalizations.current.submitRequest),
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    if (_loading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.primaryColor),
      );
    }
    if (_error != null) {
      return SelfServiceErrorView(message: _error!, onRetry: _load);
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: _openApplySheet,
              icon: const Icon(Icons.add_circle_outline, size: 18),
              label: Text(AppLocalizations.current.applyForAdvanceLoan),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
            ),
          ),
          const SizedBox(height: 16),
          if (_repayments.isNotEmpty) ...[
            Text(
              l10n.pendingRepaymentsTitle,
              style: const TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w700,
                color: AppTheme.textPrimaryLight,
              ),
            ),
            const SizedBox(height: 8),
            ..._repayments.map(
              (r) => SelfServiceCard(
                child: Row(
                  children: [
                    const Icon(Icons.event_repeat,
                        size: 18, color: AppTheme.warningColor),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        l10n.emiDueLine(moneyInr(r['emi_amount'] ?? r['amount']), formatDay(r['due_date'])),
                        style: const TextStyle(fontSize: 12),
                      ),
                    ),
                    StatusChip(status: firstValue(r, const ['status'])),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 8),
          ],
          Text(
            l10n.myAdvancesAndLoansTitle,
            style: const TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: AppTheme.textPrimaryLight,
            ),
          ),
          const SizedBox(height: 8),
          if (_advances.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Text(
                l10n.noAdvancesOrLoansYet,
                style: const TextStyle(color: AppTheme.textSecondaryLight),
              ),
            )
          else
            ..._advances.map((a) {
              return SelfServiceCard(
                onTap: () => _openDetail(a),
                child: Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        color: AppTheme.primaryColor.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(Icons.savings_outlined,
                          color: AppTheme.primaryColor, size: 20),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            '${titleCase(firstValue(a, const ['type'], fallback: 'advance'))} · ${moneyInr(a['amount'])}',
                            style: const TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w700,
                              color: AppTheme.textPrimaryLight,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            'Requested ${formatDay(a['requested_at'])}'
                            '${_emiText(a['emi_amount']).isEmpty ? '' : ' · EMI ${_emiText(a['emi_amount'])}'}',
                            style: const TextStyle(
                              fontSize: 11,
                              color: AppTheme.textSecondaryLight,
                            ),
                          ),
                        ],
                      ),
                    ),
                    StatusChip(status: firstValue(a, const ['status'])),
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }
}
