import 'package:flutter/material.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class TransactionsApi {
  Future<Map<String, dynamic>> load({String role = 'all'}) =>
      ApiService().get('/marketplace/transactions',
          queryParameters: {'role': role});
}

/// Customer/associate marketplace transactions (resale deals as seller,
/// buyer or referrer).
class CustomerTransactionsPage extends StatefulWidget {
  final TransactionsApi? api;
  const CustomerTransactionsPage({super.key, this.api});

  @override
  State<CustomerTransactionsPage> createState() =>
      _CustomerTransactionsPageState();
}

class _CustomerTransactionsPageState extends State<CustomerTransactionsPage> {
  TransactionsApi get _api => widget.api ?? TransactionsApi();

  static const _roles = <String>['all', 'buyer', 'seller', 'referrer'];

  String _roleLabel(String key) {
    final l10n = AppLocalizations.of(context);
    switch (key) {
      case 'buyer':
        return l10n.roleBuyer;
      case 'seller':
        return l10n.roleSeller;
      case 'referrer':
        return l10n.roleReferrer;
      default:
        return l10n.filterAll;
    }
  }

  String _role = 'all';
  bool _loading = true;
  Object? _error;
  List<Map<String, dynamic>> _rows = const [];
  int _requestSeq = 0;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final seq = ++_requestSeq;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await _api.load(role: _role);
      if (!mounted || seq != _requestSeq) return;
      if (res['success'] != true) {
        throw Exception(
            res['error']?.toString() ??
                AppLocalizations.current.transactionsLoadFailed);
      }
      setState(() {
        _rows = ((res['data'] as List?) ?? const [])
            .whereType<Map<String, dynamic>>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
        _loading = false;
      });
    } catch (e) {
      if (!mounted || seq != _requestSeq) return;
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

  (Color, Color) _statusColors(String status) {
    if (const ['completed', 'paid', 'success', 'closed'].contains(status)) {
      return (const Color(0xFFDCFCE7), const Color(0xFF166534));
    }
    if (const ['failed', 'cancelled', 'rejected'].contains(status)) {
      return (const Color(0xFFFEE2E2), const Color(0xFF991B1B));
    }
    return (const Color(0xFFFEF3C7), const Color(0xFF92400E));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).myTransactions),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
            child: SizedBox(
              height: 36,
              child: ListView(
                scrollDirection: Axis.horizontal,
                children: [
                  for (final role in _roles)
                    Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: ChoiceChip(
                        label: Text(_roleLabel(role)),
                        selected: _role == role,
                        selectedColor: AppTheme.primaryColor,
                        labelStyle: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                          color: _role == role ? Colors.white : Colors.black87,
                        ),
                        onSelected: (_) {
                          setState(() => _role = role);
                          _load();
                        },
                      ),
                    ),
                ],
              ),
            ),
          ),
          Expanded(child: _body()),
        ],
      ),
    );
  }

  Widget _body() {
    final l10n = AppLocalizations.of(context);
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          Center(child: Text(l10n.errorWith('$_error'))),
          const SizedBox(height: 12),
          Center(
            child: ElevatedButton(
                onPressed: _load, child: Text(l10n.retry)),
          ),
        ],
      );
    }
    if (_rows.isEmpty) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          const Icon(Icons.receipt_long_outlined,
              size: 56, color: Colors.black26),
          const SizedBox(height: 12),
          Center(
            child: Text(l10n.noTransactions,
                style: const TextStyle(color: Colors.black54, fontSize: 12)),
          ),
        ],
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.builder(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
        itemCount: _rows.length,
        itemBuilder: (context, i) => _card(_rows[i]),
      ),
    );
  }

  Widget _card(Map<String, dynamic> row) {
    final title = (row['property_title']?.toString().isNotEmpty ?? false)
        ? row['property_title'].toString()
        : AppLocalizations.of(context)
            .transactionHash('${row['id'] ?? ''}');
    final amount = row['amount'] ?? row['total_amount'] ?? row['price'] ?? 0;
    final status = (row['status'] ?? 'pending').toString();
    final (bg, fg) = _statusColors(status);
    final date = (row['created_at'] ?? row['transaction_date'] ?? '').toString();
    final role = (row['my_role'] ?? row['role'] ?? '').toString();
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(title,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                        fontSize: 13, fontWeight: FontWeight.w700)),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(
                    color: bg, borderRadius: BorderRadius.circular(10)),
                child: Text(statusLabel(AppLocalizations.of(context), status),
                    style: TextStyle(
                        fontSize: 8, color: fg, fontWeight: FontWeight.w700)),
              ),
            ],
          ),
          const SizedBox(height: 4),
          Row(
            children: [
              Expanded(
                child: Text(
                  [
                    if ((row['property_type']?.toString() ?? '').isNotEmpty)
                      row['property_type'].toString(),
                    if (role.isNotEmpty) role,
                    if (date.length >= 10) date.substring(0, 10),
                  ].join(' · '),
                  style: const TextStyle(fontSize: 10, color: Colors.black54),
                ),
              ),
              Text(_inr(amount),
                  style: const TextStyle(
                      fontSize: 13, fontWeight: FontWeight.w700)),
            ],
          ),
        ],
      ),
    );
  }
}

