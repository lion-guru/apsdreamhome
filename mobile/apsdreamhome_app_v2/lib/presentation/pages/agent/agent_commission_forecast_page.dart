import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';

import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class CommissionForecastApi {
  Future<Map<String, dynamic>> load() =>
      ApiService().get('/agent/commission-forecast');
}

/// My commissions + an honest month projection (average of MY approved
/// ledger rows - labelled an estimate, no invented rates).
class AgentCommissionForecastPage extends StatefulWidget {
  final CommissionForecastApi? api;
  const AgentCommissionForecastPage({super.key, this.api});

  @override
  State<AgentCommissionForecastPage> createState() =>
      _AgentCommissionForecastPageState();
}

class _AgentCommissionForecastPageState
    extends State<AgentCommissionForecastPage> {
  CommissionForecastApi get _api => widget.api ?? CommissionForecastApi();

  bool _loading = true;
  Object? _error;
  List<Map<String, dynamic>> _ledger = const [];
  double _totalEarned = 0;
  Map<String, dynamic> _projection = const {};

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
      final res = await _api.load();
      if (!mounted) return;
      if (res['success'] != true || res['data'] is! Map) {
        throw Exception(res['error']?.toString() ?? 'Commissions load nahi hui');
      }
      final data = Map<String, dynamic>.from(res['data'] as Map);
      setState(() {
        _ledger = ((data['commissions'] as List?) ?? const [])
            .whereType<Map<String, dynamic>>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
        _totalEarned = (data['total_earned'] as num?)?.toDouble() ?? 0;
        _projection =
            (data['projection'] as Map?)?.cast<String, dynamic>() ?? const {};
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  String _inr(Object? raw) {
    final value =
        raw is num ? raw.toDouble() : double.tryParse('${raw ?? ''}') ?? 0;
    if (value >= 10000000) return '₹${(value / 10000000).toStringAsFixed(2)} Cr';
    if (value >= 100000) return '₹${(value / 100000).toStringAsFixed(2)} L';
    return '₹${value.toStringAsFixed(0)}';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).commissionsTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: RefreshIndicator(onRefresh: _load, child: _body()),
    );
  }

  Widget _body() {
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          Center(child: Text(AppLocalizations.of(context).errorWithValue('$_error'))),
          const SizedBox(height: 12),
          Center(
            child: ElevatedButton(onPressed: _load, child: Text(AppLocalizations.of(context).retry)),
          ),
        ],
      );
    }
    final monthCount = (_projection['month_count'] as num?)?.toInt() ?? 0;
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Container(
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
            ),
            borderRadius: BorderRadius.circular(16),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(AppLocalizations.of(context).totalEarned,
                  style: TextStyle(
                      color: Colors.white.withValues(alpha: 0.8), fontSize: 12)),
              const SizedBox(height: 6),
              Text(_inr(_totalEarned),
                  style: const TextStyle(
                      color: Colors.white,
                      fontSize: 28,
                      fontWeight: FontWeight.bold)),
            ],
          ),
        ),
        const SizedBox(height: 12),
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: const Color(0xFFF0F9FF),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: const Color(0xFFBAE6FD)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Icon(Icons.insights_outlined, size: 16, color: Color(0xFF0369A1)),
                  const SizedBox(width: 6),
                  Text(AppLocalizations.of(context).monthProjectionEstimate,
                      style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: Color(0xFF075985))),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                monthCount == 0
                    ? AppLocalizations.of(context).noApprovedCommissionThisMonthProjection
                    : AppLocalizations.of(context).monthProjectionSummary(
                        _inr(_projection['month_earned']),
                        '$monthCount',
                        _inr(_projection['avg_per_row']),
                        _inr(_projection['two_more_est']),
                      ),
                style: const TextStyle(fontSize: 11, color: Color(0xFF075985)),
              ),
              const SizedBox(height: 4),
              Text(
                AppLocalizations.of(context).projectionDisclaimer,
                style: const TextStyle(fontSize: 9.5, color: Color(0xFF0369A1)),
              ),
            ],
          ),
        ),        const SizedBox(height: 14),
        Text(AppLocalizations.of(context).myCommissionLedger,
            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
        const SizedBox(height: 6),
        if (_ledger.isEmpty)
          Text(AppLocalizations.of(context).noCommissionEntryYet,
              style: const TextStyle(fontSize: 11, color: Colors.black45))
        else
          for (final row in _ledger) _ledgerRow(row),
      ],
    );
  }

  Widget _ledgerRow(Map<String, dynamic> row) {
    final amount = (row['amount'] as num?)?.toDouble() ?? 0;
    final status = (row['status'] ?? '').toString();
    final created = row['created_at']?.toString() ?? '';
    final (bg, fg) = status == 'approved' || status == 'paid'
        ? (const Color(0xFFDCFCE7), const Color(0xFF166534))
        : status == 'rejected'
            ? (const Color(0xFFFEE2E2), const Color(0xFF991B1B))
            : (const Color(0xFFFEF3C7), const Color(0xFF92400E));
    return Container(
      margin: const EdgeInsets.only(bottom: 6),
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '${row['commission_type'] ?? 'Commission'}${(row['level'] as num?) != null ? ' · L${row['level']}' : ''}',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                      fontSize: 12, fontWeight: FontWeight.w600),
                ),
                Text(
                  '${row['period'] ?? ''} · ${created.length >= 10 ? created.substring(0, 10) : created}',
                  style: const TextStyle(fontSize: 9.5, color: Colors.black54),
                ),
              ],
            ),
          ),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
            decoration: BoxDecoration(
                color: bg, borderRadius: BorderRadius.circular(8)),
            child: Text(statusLabel(AppLocalizations.of(context), status),
                style: TextStyle(
                    fontSize: 8, color: fg, fontWeight: FontWeight.w700)),
          ),
          const SizedBox(width: 8),
          Text(_inr(amount),
              style: const TextStyle(
                  fontSize: 12, fontWeight: FontWeight.w700)),
        ],
      ),
    );
  }
}

