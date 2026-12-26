import 'package:flutter/material.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import 'self_service_common.dart';
import '../../../../core/localization/app_localizations.dart';

/// Investment declaration (80C, 80D, HRA, …) per financial year.
/// APIs: GET/POST /self-service/investment-declaration.
class EmployeeInvestmentDeclarationPage extends StatefulWidget {
  const EmployeeInvestmentDeclarationPage({super.key, this.api});

  final SelfServiceApi? api;

  @override
  State<EmployeeInvestmentDeclarationPage> createState() =>
      _EmployeeInvestmentDeclarationPageState();
}

class _EmployeeInvestmentDeclarationPageState
    extends State<EmployeeInvestmentDeclarationPage> {
  late final SelfServiceApi _api = widget.api ?? SelfServiceApi();
  bool _loading = true;
  bool _saving = false;
  String? _error;
  int _year = DateTime.now().year;
  Map<String, List<Map<String, dynamic>>> _declarations = {};
  Map<String, dynamic> _limits = {};
  final Map<String, TextEditingController> _amountCtrls = {};

  static const _sectionLabels = <String, String>{
    '80C': '80C · PPF, ELSS, LIC, tuition',
    '80CCD1B': '80CCD(1B) · NPS extra',
    '80D': '80D · Health insurance',
    'HRA': 'HRA · House rent',
    '24B': '24(b) · Home loan interest',
    '80E': '80E · Education loan interest',
    '80G': '80G · Donations',
    '80TTA': '80TTA · Savings interest',
  };

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    for (final c in _amountCtrls.values) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await _api.get(
        AppConstants.investmentDeclarationEndpoint,
        queryParameters: {'financial_year': _year},
      );
      if (!mounted) return;
      final data = asMap(res['data']);
      final rawDeclarations = asMap(data['declarations']);
      final grouped = <String, List<Map<String, dynamic>>>{};
      rawDeclarations.forEach((section, rows) {
        grouped[section] = asMapList(rows);
      });
      final limits = asMap(data['section_limits']);
      setState(() {
        _declarations = grouped;
        _limits = limits;
        for (final c in _amountCtrls.values) {
          c.dispose();
        }
        _amountCtrls.clear();
        for (final section in limits.keys) {
          final declared = (grouped[section] ?? const [])
              .fold<double>(0, (sum, r) => sum + _num(r['amount']));
          _amountCtrls[section] = TextEditingController(
            text: declared > 0 ? declared.toStringAsFixed(0) : '',
          );
        }
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Could not load your investment declaration. Please retry.';
        _loading = false;
      });
    }
  }

  double _num(dynamic v) => double.tryParse('${v ?? ''}') ?? 0;

  Future<void> _save() async {
    final ok = await confirmSelfServiceAction(
      context,
      title: 'Save declaration?',
      message: 'Saving replaces your existing declaration entries for $_year '
          'with the amounts on this screen.',
      confirmLabel: 'Save',
    );
    if (!ok || !mounted) return;
    final declarations = <Map<String, dynamic>>[];
    _amountCtrls.forEach((section, ctrl) {
      final amount = _num(ctrl.text.trim());
      if (amount > 0) {
        declarations.add({
          'section': section,
          'amount': amount,
          'description': 'Declared via mobile app',
        });
      }
    });
    setState(() => _saving = true);
    try {
      final res = await _api.post(
        AppConstants.investmentDeclarationEndpoint,
        data: {
          'financial_year': _year,
          'declarations': declarations,
        },
      );
      if (!mounted) return;
      if (res['success'] == true) {
        showSelfServiceSnack(
            context, '${res['message'] ?? 'Declaration saved'}');
        await _load();
      } else {
        showSelfServiceSnack(
          context,
          '${res['message'] ?? res['error'] ?? 'Could not save declaration.'}',
          success: false,
        );
      }
    } catch (e) {
      if (!mounted) return;
      showSelfServiceSnack(context, 'Could not save declaration. $e',
          success: false);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.primaryColor),
      );
    }
    if (_error != null) {
      return SelfServiceErrorView(message: _error!, onRetry: _load);
    }
    final sections = _limits.keys.toList();
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          Row(
            children: [
              const Expanded(
                child: Text(
                  'Investment Declaration',
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textPrimaryLight,
                  ),
                ),
              ),
              DropdownButton<int>(
                value: _year,
                items: [
                  for (var y = DateTime.now().year;
                      y >= DateTime.now().year - 2;
                      y--)
                    DropdownMenuItem(value: y, child: Text('$y')),
                ],
                onChanged: (v) {
                  if (v == null || v == _year) return;
                  setState(() => _year = v);
                  _load();
                },
              ),
            ],
          ),
          const SizedBox(height: 4),
          const Text(
            'Declare planned investments so payroll can estimate TDS. Actual proofs are verified by the finance desk at year end.',
            style:
                TextStyle(fontSize: 11, color: AppTheme.textSecondaryLight),
          ),
          const SizedBox(height: 12),
          if (sections.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 12),
              child: Text(
                'No declaration sections are configured for your account.',
                style: TextStyle(color: AppTheme.textSecondaryLight),
              ),
            )
          else
            ...sections.map((section) {
              final rows = _declarations[section] ?? const [];
              final declaredTotal =
                  rows.fold<double>(0, (sum, r) => sum + _num(r['amount']));
              final limit = _num(_limits[section]);
              return SelfServiceCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            _sectionLabels[section] ?? section,
                            style: const TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w700,
                              color: AppTheme.textPrimaryLight,
                            ),
                          ),
                        ),
                        if (limit > 0)
                          Text(
                            'Limit ${moneyInr(limit)}',
                            style: const TextStyle(
                              fontSize: 10.5,
                              color: AppTheme.textSecondaryLight,
                            ),
                          ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    TextField(
                      controller: _amountCtrls[section],
                      keyboardType: const TextInputType.numberWithOptions(
                          decimal: true),
                      decoration: selfServiceFieldDecoration('Amount (₹)'),
                    ),
                    if (rows.isNotEmpty) ...[
                      const SizedBox(height: 6),
                      Text(
                        'Previously declared ${moneyInr(declaredTotal)} across ${rows.length} ${rows.length == 1 ? 'entry' : 'entries'}',
                        style: const TextStyle(
                          fontSize: 10.5,
                          color: AppTheme.textSecondaryLight,
                        ),
                      ),
                    ],
                  ],
                ),
              );
            }),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              onPressed: _saving || sections.isEmpty ? null : _save,
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
              child: _saving
                  ? const SizedBox(
                      height: 18,
                      width: 18,
                      child: CircularProgressIndicator(
                          strokeWidth: 2, color: Colors.white),
                    )
                  : Text(AppLocalizations.current.saveDeclaration),
            ),
          ),
        ],
      ),
    );
  }
}
