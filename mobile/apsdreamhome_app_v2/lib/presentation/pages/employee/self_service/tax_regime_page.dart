import 'package:flutter/material.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import 'self_service_common.dart';
import '../../../../core/localization/app_localizations.dart';

/// Tax regime (old vs new) for the signed-in employee.
/// APIs: GET/POST /self-service/tax-regime.
class EmployeeTaxRegimePage extends StatefulWidget {
  const EmployeeTaxRegimePage({super.key, this.api});

  final SelfServiceApi? api;

  @override
  State<EmployeeTaxRegimePage> createState() => _EmployeeTaxRegimePageState();
}

class _EmployeeTaxRegimePageState extends State<EmployeeTaxRegimePage> {
  late final SelfServiceApi _api = widget.api ?? SelfServiceApi();
  bool _loading = true;
  String? _error;
  Map<String, dynamic>? _row;
  String _selected = 'new';
  bool _saving = false;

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
      final res = await _api.get(AppConstants.taxRegimeEndpoint);
      if (!mounted) return;
      final row = asMap(res['data']);
      setState(() {
        _row = row.isEmpty ? null : row;
        final current = '${row['regime'] ?? ''}'.toLowerCase();
        if (current == 'old' || current == 'new') _selected = current;
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = AppLocalizations.current.couldNotLoadTaxRegime;
        _loading = false;
      });
    }
  }

  Future<void> _save() async {
    final ok = await confirmSelfServiceAction(
      context,
      title: AppLocalizations.of(context).switchTaxRegimeTitle,
      message: AppLocalizations.of(context).switchTaxRegimeBody(_selected.toUpperCase(), '${DateTime.now().year}'),
      confirmLabel: AppLocalizations.of(context).saveRegimeLabel,
    );
    if (!ok || !mounted) return;
    setState(() => _saving = true);
    try {
      final res = await _api.post(
        AppConstants.taxRegimeEndpoint,
        data: {
          'regime': _selected,
          'financial_year': DateTime.now().year,
        },
      );
      if (!mounted) return;
      if (res['success'] == true) {
        showSelfServiceSnack(
          context,
          '${res['message'] ?? AppLocalizations.of(context).taxRegimeUpdated}',
        );
        await _load();
      } else {
        showSelfServiceSnack(
          context,
          '${res['message'] ?? res['error'] ?? AppLocalizations.of(context).couldNotSaveRegime}',
          success: false,
        );
      }
    } catch (e) {
      if (!mounted) return;
      showSelfServiceSnack(context, AppLocalizations.of(context).couldNotSaveRegimeWithError(e.toString()),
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
    final current = '${_row?['regime'] ?? ''}'.toUpperCase();
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          SelfServiceCard(
            child: Row(
              children: [
                const Icon(Icons.account_balance_outlined,
                    size: 20, color: AppTheme.primaryColor),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        AppLocalizations.of(context).currentRegimeLabel,
                        style: const TextStyle(
                            fontSize: 11,
                            color: AppTheme.textSecondaryLight),
                      ),
                      Text(
                        current.isEmpty ? AppLocalizations.of(context).notSetYetLabel : AppLocalizations.of(context).currentRegimeValue(current),
                        style: const TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w700,
                          color: AppTheme.textPrimaryLight,
                        ),
                      ),
                    ],
                  ),
                ),
                Text(
                  'FY ${DateTime.now().year}',
                  style: const TextStyle(
                      fontSize: 11, color: AppTheme.textSecondaryLight),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          _RegimeOption(
            title: AppLocalizations.of(context).oldRegimeTitle,
            subtitle: AppLocalizations.of(context).oldRegimeSubtitle,
            selected: _selected == 'old',
            onTap: () => setState(() => _selected = 'old'),
          ),
          const SizedBox(height: 10),
          _RegimeOption(
            title: AppLocalizations.of(context).newRegimeTitle,
            subtitle: AppLocalizations.of(context).newRegimeSubtitle,
            selected: _selected == 'new',
            onTap: () => setState(() => _selected = 'new'),
          ),
          const SizedBox(height: 8),
          Text(
            AppLocalizations.of(context).taxRegimeNote,
            style:
                const TextStyle(fontSize: 11, color: AppTheme.textSecondaryLight),
          ),
          const SizedBox(height: 16),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              onPressed: _saving ? null : _save,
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
                  : Text(AppLocalizations.current.saveTaxRegime),
            ),
          ),
        ],
      ),
    );
  }
}

class _RegimeOption extends StatelessWidget {
  const _RegimeOption({
    required this.title,
    required this.subtitle,
    required this.selected,
    required this.onTap,
  });

  final String title;
  final String subtitle;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      borderRadius: BorderRadius.circular(12),
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: selected
              ? AppTheme.primaryColor.withValues(alpha: 0.06)
              : Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: selected ? AppTheme.primaryColor : const Color(0xFFE8DFD0),
            width: selected ? 1.5 : 1,
          ),
        ),
        child: Row(
          children: [
            Icon(
              selected
                  ? Icons.radio_button_checked
                  : Icons.radio_button_unchecked,
              size: 20,
              color: selected ? AppTheme.primaryColor : const Color(0xFF8D8578),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.textPrimaryLight,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    subtitle,
                    style: const TextStyle(
                        fontSize: 11, color: AppTheme.textSecondaryLight),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
