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

  String _sectionLabel(BuildContext context, String section) {
    final l10n = AppLocalizations.of(context);
    return switch (section) {
      '80C' => l10n.investmentSection80C,
      '80CCD1B' => l10n.investmentSection80CCD1B,
      '80D' => l10n.investmentSection80D,
      'HRA' => l10n.investmentSectionHRA,
      '24B' => l10n.investmentSection24B,
      '80E' => l10n.investmentSection80E,
      '80G' => l10n.investmentSection80G,
      '80TTA' => l10n.investmentSection80TTA,
      _ => section,
    };
  }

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
        _error = AppLocalizations.current.couldNotLoadInvestmentDeclaration;
        _loading = false;
      });
    }
  }

  double _num(dynamic v) => double.tryParse('${v ?? ''}') ?? 0;

  Future<void> _save() async {
    final ok = await confirmSelfServiceAction(
      context,
      title: AppLocalizations.of(context).saveDeclarationTitle,
      message: AppLocalizations.of(context).saveDeclarationBody('$_year'),
      confirmLabel: AppLocalizations.of(context).saveLabel,
    );
    if (!ok || !mounted) return;
    final declarations = <Map<String, dynamic>>[];
    _amountCtrls.forEach((section, ctrl) {
      final amount = _num(ctrl.text.trim());
      if (amount > 0) {
        declarations.add({
          'section': section,
          'amount': amount,
          'description': AppLocalizations.current.declaredViaMobileApp,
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
            context, '${res['message'] ?? AppLocalizations.of(context).declarationSavedMessage}');
        await _load();
      } else {
        showSelfServiceSnack(
          context,
          '${res['message'] ?? res['error'] ?? AppLocalizations.of(context).couldNotSaveDeclaration}',
          success: false,
        );
      }
    } catch (e) {
      if (!mounted) return;
      showSelfServiceSnack(context, AppLocalizations.of(context).couldNotSaveDeclarationWithError(e.toString()),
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
              Expanded(
                child: Text(
                  AppLocalizations.of(context).investmentDeclarationTitle,
                  style: const TextStyle(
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
          Text(
            AppLocalizations.of(context).investmentDeclarationSubtitle,
            style:
                const TextStyle(fontSize: 11, color: AppTheme.textSecondaryLight),
          ),
          const SizedBox(height: 12),
          if (sections.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Text(
                AppLocalizations.of(context).noDeclarationSectionsConfigured,
                style: const TextStyle(color: AppTheme.textSecondaryLight),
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
                            _sectionLabel(context, section),
                            style: const TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w700,
                              color: AppTheme.textPrimaryLight,
                            ),
                          ),
                        ),
                        if (limit > 0)
                          Text(
                            AppLocalizations.of(context).limitAmount(moneyInr(limit)),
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
                      decoration: selfServiceFieldDecoration(AppLocalizations.of(context).amountRupeeLabel),
                    ),
                    if (rows.isNotEmpty) ...[
                      const SizedBox(height: 6),
                      Text(
                        AppLocalizations.of(context).previouslyDeclaredSummary(
                          moneyInr(declaredTotal),
                          '${rows.length}',
                          rows.length == 1 ? AppLocalizations.of(context).entryWordSingular : AppLocalizations.of(context).entryWordPlural,
                        ),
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
