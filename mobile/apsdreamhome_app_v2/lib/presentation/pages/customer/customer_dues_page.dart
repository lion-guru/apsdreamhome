import 'package:flutter/material.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/parse_helpers.dart';

/// Thin API wrapper so widget tests can fake both due sheets.
class CustomerDuesApi {
  Future<Map<String, dynamic>> loadTaxDues() =>
      ApiService().get(AppConstants.customerTaxDuesEndpoint);

  Future<Map<String, dynamic>> loadSocietyDues() =>
      ApiService().get(AppConstants.customerSocietyDuesEndpoint);
}

/// Formats an amount as Indian rupees with lakh/crore digit grouping
/// (e.g. 1234567.5 -> ₹12,34,567.50).
String formatInr(num amount) {
  final negative = amount < 0;
  final fixed = amount.abs().toStringAsFixed(2);
  final parts = fixed.split('.');
  final digits = parts[0];
  String grouped;
  if (digits.length <= 3) {
    grouped = digits;
  } else {
    final last3 = digits.substring(digits.length - 3);
    var rest = digits.substring(0, digits.length - 3);
    final chunks = <String>[];
    while (rest.length > 2) {
      chunks.insert(0, rest.substring(rest.length - 2));
      rest = rest.substring(0, rest.length - 2);
    }
    if (rest.isNotEmpty) chunks.insert(0, rest);
    grouped = '${chunks.join(',')},$last3';
  }
  return '${negative ? '-' : ''}₹$grouped.${parts[1]}';
}

/// One due sheet's load state: loading, error or parsed payload.
class _DuesSection {
  final bool loading;
  final Object? error;
  final Map<String, dynamic>? data;

  const _DuesSection({this.loading = true, this.error, this.data});
}

/// One figure in a totals header.
class _TotalStat {
  final String label;
  final double value;
  final Color color;

  const _TotalStat(this.label, this.value, this.color);
}

/// Customer dues: property tax and society (maintenance) dues in two tabs.
///
/// Read-only mirror of the web desks
/// (`/user/tax-dues` and `/user/society-dues`): totals headers plus the
/// customer's own bills. Payments stay on the payment desk, so no pay
/// button is offered here.
class CustomerDuesPage extends StatefulWidget {
  final CustomerDuesApi? api;

  const CustomerDuesPage({super.key, this.api});

  @override
  State<CustomerDuesPage> createState() => _CustomerDuesPageState();
}

class _CustomerDuesPageState extends State<CustomerDuesPage>
    with SingleTickerProviderStateMixin {
  late final TabController _tabController;

  _DuesSection _tax = const _DuesSection();
  _DuesSection _society = const _DuesSection();

  CustomerDuesApi get _api => widget.api ?? CustomerDuesApi();

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
    _loadTax();
    _loadSociety();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _loadTax({bool reset = false}) async {
    if (reset) setState(() => _tax = const _DuesSection());
    try {
      final res = await _api.loadTaxDues();
      if (!mounted) return;
      if (res['success'] != true) {
        throw Exception(
            res['error']?.toString() ?? AppLocalizations.current.couldNotLoadPropertyTaxDues);
      }
      final data = (res['data'] as Map?)?.cast<String, dynamic>() ??
          const <String, dynamic>{};
      setState(() => _tax = _DuesSection(loading: false, data: data));
    } catch (e) {
      if (!mounted) return;
      setState(() => _tax = _DuesSection(loading: false, error: e));
    }
  }

  Future<void> _loadSociety({bool reset = false}) async {
    if (reset) setState(() => _society = const _DuesSection());
    try {
      final res = await _api.loadSocietyDues();
      if (!mounted) return;
      if (res['success'] != true) {
        throw Exception(
            res['error']?.toString() ?? AppLocalizations.current.couldNotLoadMaintenanceDues);
      }
      final data = (res['data'] as Map?)?.cast<String, dynamic>() ??
          const <String, dynamic>{};
      setState(() => _society = _DuesSection(loading: false, data: data));
    } catch (e) {
      if (!mounted) return;
      setState(() => _society = _DuesSection(loading: false, error: e));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.backgroundColor,
      appBar: AppBar(
        title: Text(
          AppLocalizations.of(context).myDuesTitle,
          style: const TextStyle(fontWeight: FontWeight.w700),
        ),
        backgroundColor: Colors.white,
        foregroundColor: AppTheme.primaryColor,
        elevation: 0.5,
        bottom: TabBar(
          controller: _tabController,
          labelColor: AppTheme.primaryColor,
          unselectedLabelColor: Colors.black54,
          indicatorColor: AppTheme.goldColor,
          tabs: [
            Tab(text: AppLocalizations.of(context).propertyTaxTab),
            Tab(text: AppLocalizations.of(context).maintenanceTab),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tabController,
        children: [
          _sectionShell(
            section: _tax,
            onRefresh: _loadTax,
            onRetry: () => _loadTax(reset: true),
            builder: _taxContent,
          ),
          _sectionShell(
            section: _society,
            onRefresh: _loadSociety,
            onRetry: () => _loadSociety(reset: true),
            builder: _societyContent,
          ),
        ],
      ),
    );
  }

  Widget _sectionShell({
    required _DuesSection section,
    required Future<void> Function() onRefresh,
    required VoidCallback onRetry,
    required Widget Function(Map<String, dynamic> data) builder,
  }) {
    if (section.loading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.primaryColor),
      );
    }
    return RefreshIndicator(
      color: AppTheme.primaryColor,
      onRefresh: onRefresh,
      child: section.error != null
          ? _errorView(section.error!, onRetry)
          : builder(section.data ?? const <String, dynamic>{}),
    );
  }

  Widget _errorView(Object error, VoidCallback onRetry) {
    final l10n = AppLocalizations.of(context);
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(24),
      children: [
        const SizedBox(height: 96),
        const Icon(Icons.error_outline, size: 48, color: AppTheme.errorColor),
        const SizedBox(height: 12),
        Text(
          l10n.errorWith('$error'),
          textAlign: TextAlign.center,
          style: const TextStyle(color: Colors.black54),
        ),
        const SizedBox(height: 16),
        Center(
          child: ElevatedButton(
            onPressed: onRetry,
            child: Text(l10n.retry),
          ),
        ),
      ],
    );
  }

  // ── Property tax tab ────────────────────────────────────────────

  Widget _taxContent(Map<String, dynamic> data) {
    final totals =
        (data['totals'] as Map?)?.cast<String, dynamic>() ?? const {};
    final assessments = _rows(data['assessments']);
    final payments = _rows(data['payments']);

    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(16),
      children: [
        _totalsCard([
          _TotalStat(
              AppLocalizations.current.assessedLabel, parseDouble(totals['assessed']), Colors.white),
          _TotalStat(
              AppLocalizations.current.paidLabel, parseDouble(totals['paid']), const Color(0xFF6EE7B7)),
          _TotalStat(AppLocalizations.current.outstandingLabel, parseDouble(totals['outstanding']),
              AppTheme.goldColor),
        ]),
        const SizedBox(height: 16),
        if (assessments.isEmpty)
          _emptyCard(
            AppLocalizations.current.noPropertyTaxBillsYet,
            AppLocalizations.current.noPropertyTaxBillsHint,
          )
        else
          ...assessments.map(_taxBillCard),
        if (payments.isNotEmpty) ...[
          const SizedBox(height: 8),
          Text(
            AppLocalizations.current.paymentReceiptsTitle,
            style: const TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w700,
              color: AppTheme.primaryColor,
            ),
          ),
          const SizedBox(height: 8),
          ...payments.map(_paymentCard),
        ],
        _paymentDeskNote(),
      ],
    );
  }

  Widget _taxBillCard(Map<String, dynamic> row) {
    final year = _text(row['assessment_year']);
    final colony = _text(row['colony_name']);
    final plot = _text(row['plot_number']);
    final block = _text(row['block']);
    final l10n = AppLocalizations.current;
    final where = [
      if (colony.isNotEmpty) colony,
      if (plot.isNotEmpty)
        (block.isNotEmpty ? l10n.plotWithBlock(plot, block) : l10n.plotWithNumber(plot)),
    ].join(' • ');

    return _billCard(
      title: year.isEmpty ? l10n.propertyTaxBillTitle : l10n.assessmentYearTitle(year),
      subtitle: where,
      amount: parseDouble(row['total_due']),
      paid: parseDouble(row['paid_amount']),
      balance: parseDouble(row['balance_due']),
      status: _text(row['status']),
      dueDate: _text(row['due_date']),
    );
  }

  Widget _paymentCard(Map<String, dynamic> row) {
    final receipt = _text(row['receipt_number']);
    final date = _text(row['payment_date']);
    final mode = _text(row['payment_mode']);
    final colony = _text(row['colony_name']);
    final plot = _text(row['plot_number']);
    final l10n = AppLocalizations.current;
    final meta = [
      if (date.isNotEmpty) date,
      if (mode.isNotEmpty) mode.toUpperCase(),
      if (colony.isNotEmpty) colony,
      if (plot.isNotEmpty) l10n.plotWithNumber(plot),
    ].join(' • ');

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.goldBorder),
      ),
      child: Row(
        children: [
          const Icon(Icons.receipt_long_rounded,
              size: 20, color: AppTheme.primaryColor),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  receipt.isEmpty ? AppLocalizations.current.taxPaymentLabel : AppLocalizations.current.receiptNumberLabel(receipt),
                  style: const TextStyle(
                      fontSize: 13, fontWeight: FontWeight.w700),
                ),
                if (meta.isNotEmpty)
                  Text(
                    meta,
                    style:
                        const TextStyle(fontSize: 10.5, color: Colors.black54),
                  ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                formatInr(parseDouble(row['total_paid'])),
                style: const TextStyle(
                    fontSize: 13, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 4),
              _statusChip(_text(row['status'])),
            ],
          ),
        ],
      ),
    );
  }

  // ── Society / maintenance tab ──────────────────────────────────

  Widget _societyContent(Map<String, dynamic> data) {
    final totals =
        (data['totals'] as Map?)?.cast<String, dynamic>() ?? const {};
    final dues = _rows(data['dues']);

    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(16),
      children: [
        _totalsCard([
          _TotalStat(AppLocalizations.current.outstandingLabel, parseDouble(totals['outstanding']),
              AppTheme.goldColor),
          _TotalStat(
              AppLocalizations.current.paidLabel, parseDouble(totals['paid_total']), const Color(0xFF6EE7B7)),
        ]),
        const SizedBox(height: 16),
        if (dues.isEmpty)
          _emptyCard(
            AppLocalizations.current.noMaintenanceBillsYet,
            AppLocalizations.current.noMaintenanceBillsHint,
          )
        else
          ...dues.map(_societyBillCard),
        _paymentDeskNote(),
      ],
    );
  }

  Widget _societyBillCard(Map<String, dynamic> row) {
    final colony = _text(row['colony_name']);
    final plot = _text(row['plot_number']);
    final l10n = AppLocalizations.current;

    return _billCard(
      title: _periodLabel(row),
      subtitle: [
        if (colony.isNotEmpty) colony,
        if (plot.isNotEmpty) l10n.plotWithNumber(plot),
      ].join(' • '),
      amount: parseDouble(row['total_due']),
      paid: parseDouble(row['paid_amount']),
      status: _text(row['status']),
      dueDate: _text(row['due_date']),
    );
  }

  /// bill_month is free text (usually YYYY-MM) with bill_year alongside.
  String _periodLabel(Map<String, dynamic> row) {
    final month = _text(row['bill_month']);
    final year = _text(row['bill_year']);
    final l10n = AppLocalizations.current;
    if (month.isEmpty) return year.isEmpty ? l10n.maintenanceBillTitle : year;
    final match = RegExp(r'^(\d{4})-(\d{1,2})$').firstMatch(month);
    if (match != null) {
      final m = int.parse(match.group(2)!);
      final label = l10n.newsMonthShort(m);
      return '${label.isEmpty ? match.group(2)! : label} ${match.group(1)}';
    }
    if (year.isEmpty || month.contains(year)) return month;
    return '$month $year';
  }

  // ── Shared pieces ──────────────────────────────────────────────

  Widget _totalsCard(List<_TotalStat> stats) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Row(
        children: [
          for (var i = 0; i < stats.length; i++) ...[
            if (i > 0)
              Container(
                width: 1,
                height: 36,
                margin: const EdgeInsets.symmetric(horizontal: 10),
                color: Colors.white24,
              ),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    stats[i].label,
                    style: const TextStyle(
                        fontSize: 11, color: Colors.white70),
                  ),
                  const SizedBox(height: 4),
                  FittedBox(
                    fit: BoxFit.scaleDown,
                    alignment: Alignment.centerLeft,
                    child: Text(
                      formatInr(stats[i].value),
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: stats[i].color,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _billCard({
    required String title,
    required String subtitle,
    required double amount,
    required double paid,
    double? balance,
    required String status,
    required String dueDate,
  }) {
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.goldBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: const TextStyle(
                          fontSize: 13, fontWeight: FontWeight.w700),
                    ),
                    if (subtitle.isNotEmpty)
                      Text(
                        subtitle,
                        style: const TextStyle(
                            fontSize: 10.5, color: Colors.black54),
                      ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              _statusChip(status),
            ],
          ),
          const Divider(height: 20),
          Row(
            children: [
              Expanded(child: _amountColumn(AppLocalizations.current.amountLabel, amount)),
              Expanded(
                child: _amountColumn(AppLocalizations.current.paidLabel, paid,
                    color: AppTheme.successColor),
              ),
              if (balance != null)
                Expanded(
                  child: _amountColumn(AppLocalizations.current.balanceLabel, balance,
                      color: balance > 0
                          ? AppTheme.warningColor
                          : AppTheme.successColor),
                ),
            ],
          ),
          if (dueDate.isNotEmpty) ...[
            const SizedBox(height: 8),
            Row(
              children: [
                const Icon(Icons.event_outlined,
                    size: 13, color: Colors.black45),
                const SizedBox(width: 4),
                Text(
                  AppLocalizations.current.dueDateLabelShort(dueDate),
                  style:
                      const TextStyle(fontSize: 10.5, color: Colors.black45),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  Widget _amountColumn(String label, double value, {Color? color}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: const TextStyle(fontSize: 10, color: Colors.black45),
        ),
        const SizedBox(height: 2),
        FittedBox(
          fit: BoxFit.scaleDown,
          alignment: Alignment.centerLeft,
          child: Text(
            formatInr(value),
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w700,
              color: color ?? const Color(0xFF0B194C),
            ),
          ),
        ),
      ],
    );
  }

  Widget _statusChip(String status) {
    final s = status.toLowerCase();
    Color fg;
    Color bg;
    if (s == 'paid' || s == 'verified' || s == 'waived') {
      fg = AppTheme.successColor;
      bg = AppTheme.successTint;
    } else if (s == 'pending') {
      fg = AppTheme.warningColor;
      bg = AppTheme.warningTint;
    } else if (s == 'partial') {
      fg = AppTheme.infoColor;
      bg = AppTheme.chipBlueTint;
    } else if (s.isEmpty) {
      fg = Colors.black54;
      bg = const Color(0xFFECEFF1);
    } else {
      fg = AppTheme.errorColor;
      bg = const Color(0xFFFEE2E2);
    }
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        s.isEmpty ? AppLocalizations.current.unknownStatusLabel : s.toUpperCase(),
        style: TextStyle(
          fontSize: 9.5,
          fontWeight: FontWeight.w800,
          color: fg,
        ),
      ),
    );
  }

  Widget _emptyCard(String title, String hint) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 32, horizontal: 16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.goldBorder),
      ),
      child: Column(
        children: [
          const Icon(Icons.receipt_long_outlined,
              size: 44, color: Colors.black26),
          const SizedBox(height: 10),
          Text(
            title,
            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 4),
          Text(
            hint,
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 11.5, color: Colors.black54),
          ),
        ],
      ),
    );
  }

  Widget _paymentDeskNote() {
    final l10n = AppLocalizations.current;
    return Padding(
      padding: const EdgeInsets.only(top: 10, bottom: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.info_outline, size: 14, color: Colors.black45),
          const SizedBox(width: 6),
          Expanded(
            child: Text(
              l10n.duesPaymentDeskNote,
              style: const TextStyle(fontSize: 11, color: Colors.black45),
            ),
          ),
        ],
      ),
    );
  }

  List<Map<String, dynamic>> _rows(dynamic value) =>
      (value as List? ?? const [])
          .whereType<Map<String, dynamic>>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList();

  String _text(dynamic value) {
    final text = value?.toString().trim() ?? '';
    return text == 'null' ? '' : text;
  }
}
