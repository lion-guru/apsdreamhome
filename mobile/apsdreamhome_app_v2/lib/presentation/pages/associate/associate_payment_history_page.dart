import 'package:flutter/material.dart';

import '../../../core/services/api_service.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class AssociateReceiptsApi {
  Future<Map<String, dynamic>> load() =>
      ApiService().get('/associate/payment-history');
}

/// Payment receipts for bookings where I am the associate (web
/// /associate/payment-history parity).
class AssociatePaymentHistoryPage extends StatefulWidget {
  final AssociateReceiptsApi? api;
  const AssociatePaymentHistoryPage({super.key, this.api});

  @override
  State<AssociatePaymentHistoryPage> createState() =>
      _AssociatePaymentHistoryPageState();
}

class _AssociatePaymentHistoryPageState
    extends State<AssociatePaymentHistoryPage> {
  AssociateReceiptsApi get _api => widget.api ?? AssociateReceiptsApi();

  bool _loading = true;
  Object? _error;
  List<Map<String, dynamic>> _receipts = const [];
  double _total = 0;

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
        throw Exception(res['error']?.toString() ?? 'Receipts load nahi hui');
      }
      final data = Map<String, dynamic>.from(res['data'] as Map);
      setState(() {
        _receipts = ((data['receipts'] as List?) ?? const [])
            .whereType<Map<String, dynamic>>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
        _total = (data['total'] as num?)?.toDouble() ?? 0;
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
        title: Text(AppLocalizations.of(context).paymentHistoryTitle),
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
          Center(child: Text(AppLocalizations.current.genericErrorWithDetails('$_error'))),
          const SizedBox(height: 12),
          Center(
            child: ElevatedButton(onPressed: _load, child: Text(AppLocalizations.of(context).retry)),
          ),
        ],
      );
    }
    if (_receipts.isEmpty) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          const Icon(Icons.receipt_long_outlined, size: 56, color: Colors.black26),
          const SizedBox(height: 12),
          Center(
            child: Text(AppLocalizations.of(context).noPaymentReceiptsYet,
                style: const TextStyle(color: Colors.black54, fontSize: 12)),
          ),
        ],
      );
    }
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
            ),
            borderRadius: BorderRadius.circular(16),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(AppLocalizations.of(context).totalCollectedReceipts('${_receipts.length}'),
                  style: TextStyle(
                      color: Colors.white.withValues(alpha: 0.8), fontSize: 12)),
              const SizedBox(height: 6),
              Text(_inr(_total),
                  style: const TextStyle(
                      color: Colors.white,
                      fontSize: 26,
                      fontWeight: FontWeight.bold)),
            ],
          ),
        ),
        const SizedBox(height: 12),
        for (final receipt in _receipts) _card(receipt),
      ],
    );
  }

  Widget _card(Map<String, dynamic> receipt) {
    final status = (receipt['status'] ?? '').toString();
    final date = receipt['receipt_date']?.toString() ?? '';
    final (bg, fg) = status == 'completed' || status == 'cleared' || status == 'paid'
        ? (const Color(0xFFDCFCE7), const Color(0xFF166534))
        : status == 'bounced'
            ? (const Color(0xFFFEE2E2), const Color(0xFF991B1B))
            : (const Color(0xFFFEF3C7), const Color(0xFF92400E));
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  receipt['property_title']?.toString() ?? 'Booking',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                      fontSize: 12.5, fontWeight: FontWeight.w700),
                ),
              ),
              Text(_inr(receipt['amount']),
                  style: const TextStyle(
                      fontSize: 13, fontWeight: FontWeight.w700)),
            ],
          ),
          const SizedBox(height: 2),
          Text(
            [
              if ((receipt['booking_number']?.toString() ?? '').isNotEmpty)
                'Booking ${receipt['booking_number']}',
              if ((receipt['customer_name']?.toString() ?? '').isNotEmpty)
                receipt['customer_name'],
              if ((receipt['payment_mode']?.toString() ?? '').isNotEmpty)
                receipt['payment_mode'],
              if (date.length >= 10) date.substring(0, 10),
            ].join(' · '),
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(fontSize: 10, color: Colors.black54),
          ),
          if (status.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                decoration: BoxDecoration(
                    color: bg, borderRadius: BorderRadius.circular(8)),
                child: Text(statusLabel(AppLocalizations.of(context), status),
                    style: TextStyle(
                        fontSize: 8, color: fg, fontWeight: FontWeight.w700)),
              ),
            ),
        ],
      ),
    );
  }
}

