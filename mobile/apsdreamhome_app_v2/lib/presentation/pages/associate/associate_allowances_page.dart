import 'package:flutter/material.dart';

import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class AssociateAllowancesApi {
  Future<Map<String, dynamic>> load() =>
      ApiService().get('/associate/allowances');
}

/// Leadership office support + site-visit allowance overview. Claims stay on
/// the web desk (money request), this screen is read-only.
class AssociateAllowancesPage extends StatefulWidget {
  final AssociateAllowancesApi? api;
  const AssociateAllowancesPage({super.key, this.api});

  @override
  State<AssociateAllowancesPage> createState() =>
      _AssociateAllowancesPageState();
}

class _AssociateAllowancesPageState extends State<AssociateAllowancesPage> {
  AssociateAllowancesApi get _api => widget.api ?? AssociateAllowancesApi();

  bool _loading = true;
  Object? _error;
  Map<String, dynamic> _office = const {};
  List<Map<String, dynamic>> _visits = const [];
  List<Map<String, dynamic>> _claims = const [];
  String _rank = '';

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
        throw Exception(res['error']?.toString() ?? 'Allowances load nahi hue');
      }
      final data = Map<String, dynamic>.from(res['data'] as Map);
      List<Map<String, dynamic>> rows(dynamic raw) => ((raw as List?) ?? const [])
          .whereType<Map<String, dynamic>>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList();
      setState(() {
        _rank = data['rank']?.toString() ?? '';
        _office = (data['office'] as Map?)?.cast<String, dynamic>() ?? const {};
        _claims = rows(data['claims']);
        _visits = rows(data['site_visits']);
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
    if (value >= 100000) return '₹${(value / 100000).toStringAsFixed(2)} L';
    return '₹${value.toStringAsFixed(0)}';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Allowances'),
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
          Center(child: Text('Error: $_error')),
          const SizedBox(height: 12),
          Center(
            child: ElevatedButton(onPressed: _load, child: const Text('Retry')),
          ),
        ],
      );
    }
    final progress =
        ((_office['progress_pct'] as num?)?.toDouble() ?? 0).clamp(0, 100) / 100;
    final qualified = _office['is_qualified'] == true;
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
              Text('Office Support · ${_office['label'] ?? 'Leadership'}',
                  style: const TextStyle(
                      color: Colors.white,
                      fontSize: 13,
                      fontWeight: FontWeight.w700)),
              const SizedBox(height: 4),
              Text('Rank $_rank · ${_office['month_year'] ?? ''}',
                  style: const TextStyle(color: Colors.white70, fontSize: 11)),
              const SizedBox(height: 10),
              Text(_inr(_office['allowance_amount']),
                  style: const TextStyle(
                      color: Colors.white,
                      fontSize: 26,
                      fontWeight: FontWeight.bold)),
              const SizedBox(height: 8),
              ClipRRect(
                borderRadius: BorderRadius.circular(6),
                child: LinearProgressIndicator(
                  value: progress.toDouble(),
                  minHeight: 6,
                  backgroundColor: Colors.white24,
                  color: Colors.white,
                ),
              ),
              const SizedBox(height: 6),
              Text(
                '${_inr(_office['achieved_volume'])} / ${_inr(_office['target_volume'])} volume · ${qualified ? 'Qualified' : 'Not qualified yet'}',
                style: const TextStyle(color: Colors.white70, fontSize: 11),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        _section('Site Visits (fuel claim eligible)', _visits, (v) {
          final claimed = (v['already_claimed'] as num?)?.toInt() ?? 0;
          final date = v['visit_date']?.toString() ?? '';
          return '$date · ${v['status'] ?? ''} ${claimed > 0 ? '· claimed' : ''}';
        }),
        const SizedBox(height: 8),
        _section('Past Claims', _claims, (c) {
          final amount = c['amount'] ?? c['allowance_amount'] ?? '';
          final status = c['status'] ?? c['claim_status'] ?? '';
          final date = c['created_at']?.toString() ?? c['month_year']?.toString() ?? '';
          return '$date · ${_inr(amount)} · $status';
        }),
        const SizedBox(height: 12),
        const Text(
          'Naye office/fuel allowance claims web desk se submit hote hain - approval ke baad payout hota hai.',
          style: TextStyle(fontSize: 11, color: Colors.black45),
        ),
      ],
    );
  }

  Widget _section(
    String title,
    List<Map<String, dynamic>> rows,
    String Function(Map<String, dynamic>) line,
  ) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(title,
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
        const SizedBox(height: 6),
        if (rows.isEmpty)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 8),
            child: Text('Kuch nahi hai.',
                style: TextStyle(fontSize: 11, color: Colors.black45)),
          )
        else
          for (final row in rows)
            Container(
              margin: const EdgeInsets.only(bottom: 6),
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: Theme.of(context).cardColor,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: Theme.of(context).dividerColor),
              ),
              child: Text(line(row),
                  style: const TextStyle(fontSize: 11.5)),
            ),
      ],
    );
  }
}
