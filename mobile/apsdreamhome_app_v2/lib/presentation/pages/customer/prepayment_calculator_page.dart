import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake the call.
class PrepayApi {
  Future<Map<String, dynamic>> simulate(Map<String, dynamic> payload) =>
      ApiService().post('/passbook/simulate', data: payload);
}

/// Prepayment savings calculator (`POST /api/v2/mobile/passbook/simulate`).
/// Pure calculation - the server never touches the loan; the real prepayment
/// stays on the payments desk.
class PrepaymentCalculatorPage extends StatefulWidget {
  final PrepayApi? api;
  const PrepaymentCalculatorPage({super.key, this.api});

  @override
  State<PrepaymentCalculatorPage> createState() =>
      _PrepaymentCalculatorPageState();
}

class _PrepaymentCalculatorPageState extends State<PrepaymentCalculatorPage> {
  final _balance = TextEditingController();
  final _emi = TextEditingController();
  final _rate = TextEditingController();
  final _prepay = TextEditingController();

  bool _loading = false;
  String? _error;
  Map<String, dynamic>? _result;

  PrepayApi get _api => widget.api ?? PrepayApi();

  @override
  void dispose() {
    _balance.dispose();
    _emi.dispose();
    _rate.dispose();
    _prepay.dispose();
    super.dispose();
  }

  String _inr(Object? raw) {
    final value =
        raw is num ? raw.toDouble() : double.tryParse('${raw ?? ''}') ?? 0;
    if (value >= 10000000) return '₹${(value / 10000000).toStringAsFixed(2)} Cr';
    if (value >= 100000) return '₹${(value / 100000).toStringAsFixed(2)} L';
    return '₹${value.toStringAsFixed(0)}';
  }

  Future<void> _calculate() async {
    FocusManager.instance.primaryFocus?.unfocus();
    final payload = {
      'balance_remaining': double.tryParse(_balance.text.trim()),
      'monthly_emi': double.tryParse(_emi.text.trim()),
      'annual_rate': double.tryParse(_rate.text.trim()),
      'prepay_amount': double.tryParse(_prepay.text.trim()),
    };
    if (payload.values.any((v) => v == null)) {
      setState(() => _error = AppLocalizations.current.prepayEnterAllNumbers);
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
      _result = null;
    });
    try {
      final res = await _api.simulate(payload);
      if (!mounted) return;
      if (res['success'] != true || res['data'] is! Map) {
        setState(() {
          _loading = false;
          _error = res['message']?.toString() ??
              AppLocalizations.current.prepayCalcFailedNoMsg;
        });
        return;
      }
      setState(() {
        _loading = false;
        _result = Map<String, dynamic>.from(res['data'] as Map);
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = AppLocalizations.current.prepayCalcFailed('$e');
      });
    }
  }

  Widget _field(TextEditingController controller, String label, IconData icon) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: TextField(
        controller: controller,
        keyboardType: const TextInputType.numberWithOptions(decimal: true),
        decoration: InputDecoration(
          labelText: label,
          prefixIcon: Icon(icon, size: 18),
          isDense: true,
          border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.prepayTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text(
            l10n.prepayIntro,
            style: const TextStyle(fontSize: 12, color: Colors.black54),
          ),
          const SizedBox(height: 14),
          _field(_balance, l10n.prepayBalanceLabel, Icons.account_balance_outlined),
          _field(_emi, l10n.prepayEmiLabel, Icons.calendar_month_outlined),
          _field(_rate, l10n.prepayRateLabel, Icons.percent),
          _field(_prepay, l10n.prepayAmountLabel, Icons.savings_outlined),
          const SizedBox(height: 4),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: _loading ? null : _calculate,
              icon: _loading
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(
                          strokeWidth: 2, color: Colors.white),
                    )
                  : const Icon(Icons.calculate_outlined, size: 18),
              label: Text(l10n.prepayCalculate),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 12),
              ),
            ),
          ),
          if (_error != null) ...[
            const SizedBox(height: 12),
            Text(_error!,
                style: const TextStyle(fontSize: 12, color: Colors.red)),
          ],
          if (_result != null) ...[
            const SizedBox(height: 16),
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Theme.of(context).cardColor,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: Theme.of(context).dividerColor),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _result!['headline']?.toString() ?? l10n.prepayEstimateReady,
                    style: const TextStyle(
                        fontSize: 13, fontWeight: FontWeight.w700),
                  ),
                  const Divider(height: 22),
                  _row(l10n.prepayInterestSaved, _inr(_result!['interest_saved'])),
                  _row(l10n.prepayMonthsSaved,
                      l10n.monthsCount('${(_result!['months_saved'] as num?)?.toInt() ?? 0}')),
                  _row(l10n.prepayNewBalance, _inr(_result!['new_balance'])),
                  _row(l10n.prepayOldTenure,
                      l10n.monthsCount('${(_result!['old_tenure_months'] as num?)?.toInt() ?? 0}')),
                  _row(l10n.prepayNewTenure,
                      l10n.monthsCount('${(_result!['new_tenure_months'] as num?)?.toInt() ?? 0}')),
                  const SizedBox(height: 8),
                  Text(
                    l10n.prepayNote,
                    style: const TextStyle(fontSize: 10, color: Colors.black45),
                  ),
                ],
              ),
            ),
          ],
          const SizedBox(height: 16),
          OutlinedButton.icon(
            onPressed: () => context.push('/customer-passbook'),
            icon: const Icon(Icons.menu_book_outlined, size: 18),
            label: Text(l10n.prepayOpenPassbook),
          ),
        ],
      ),
    );
  }

  Widget _row(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        children: [
          Expanded(
            child: Text(label,
                style: const TextStyle(fontSize: 12, color: Colors.black54)),
          ),
          Text(value,
              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
        ],
      ),
    );
  }
}
