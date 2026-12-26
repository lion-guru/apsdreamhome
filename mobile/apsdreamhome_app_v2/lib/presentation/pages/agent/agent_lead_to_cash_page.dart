import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';

import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class LeadToCashApi {
  Future<Map<String, dynamic>> load() =>
      ApiService().get('/agent/lead-to-cash');
}

/// My lead-to-cash funnel (web /agent/lead-to-cash parity).
class AgentLeadToCashPage extends StatefulWidget {
  final LeadToCashApi? api;
  const AgentLeadToCashPage({super.key, this.api});

  @override
  State<AgentLeadToCashPage> createState() => _AgentLeadToCashPageState();
}

class _AgentLeadToCashPageState extends State<AgentLeadToCashPage> {
  LeadToCashApi get _api => widget.api ?? LeadToCashApi();

  bool _loading = true;
  Object? _error;
  Map<String, dynamic> _funnel = const {};
  Map<String, dynamic> _timing = const {};
  List<Map<String, dynamic>> _stuck = const [];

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
        throw Exception(res['error']?.toString() ?? 'Funnel load nahi hua');
      }
      final data = Map<String, dynamic>.from(res['data'] as Map);
      setState(() {
        _funnel = (data['funnel'] as Map?)?.cast<String, dynamic>() ?? const {};
        _timing = (data['timing'] as Map?)?.cast<String, dynamic>() ?? const {};
        _stuck = ((data['stuck'] as List?) ?? const [])
            .whereType<Map<String, dynamic>>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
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

  int _count(String key) => (_funnel[key] as num?)?.toInt() ?? 0;

  String _pct(int part, int whole) {
    if (whole <= 0) return '0%';
    return '${((part / whole) * 100).toStringAsFixed(0)}%';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).leadToCashTitle),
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
    final total = _count('leads_total');
    final visits = _count('leads_with_visit');
    final converted = _count('leads_converted');
    final avgVisit = (_timing['avg_days_to_visit'] as num?)?.toDouble();
    final avgConvert = (_timing['avg_days_to_convert'] as num?)?.toDouble();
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
              Text(AppLocalizations.of(context).myPipelineFunnel,
                  style: const TextStyle(
                      color: Colors.white,
                      fontSize: 13,
                      fontWeight: FontWeight.w700)),
              const SizedBox(height: 12),
              _funnelRow(AppLocalizations.of(context).leadsLabel, total, 1.0, Colors.white),
              _funnelRow(AppLocalizations.of(context).siteVisitLabel, visits, total > 0 ? visits / total : 0,
                  const Color(0xFF93C5FD)),
              _funnelRow(AppLocalizations.of(context).convertedLabel, converted,
                  total > 0 ? converted / total : 0, const Color(0xFF86EFAC)),
            ],
          ),
        ),
        const SizedBox(height: 14),
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: Theme.of(context).cardColor,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: Theme.of(context).dividerColor),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(AppLocalizations.of(context).timingLabel,
                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
              const SizedBox(height: 6),
              _kv(AppLocalizations.of(context).leadToSiteVisit,
                  avgVisit == null ? '-' : AppLocalizations.of(context).daysWithSamples(avgVisit.toStringAsFixed(1), '${_timing['visit_sample'] ?? 0}')),
              _kv(AppLocalizations.of(context).leadToConversion,
                  avgConvert == null ? '-' : AppLocalizations.of(context).daysWithSamples(avgConvert.toStringAsFixed(1), '${_timing['convert_sample'] ?? 0}')),
              _kv(AppLocalizations.of(context).visitToConvertRate,
                  '${_pct(converted, visits)} ($converted/$visits)',
                  note: AppLocalizations.of(context).visitsAmongLeadsNote),
            ],
          ),
        ),
        const SizedBox(height: 14),
        Text(AppLocalizations.of(context).stuckLeadsUntouchedCount('${_stuck.length}'),
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
        const SizedBox(height: 6),
        if (_stuck.isEmpty)
          Text(AppLocalizations.of(context).noStuckLead,
              style: const TextStyle(fontSize: 11, color: Colors.black45))
        else
          for (final lead in _stuck)
            Container(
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
                        Text(lead['name']?.toString() ?? AppLocalizations.of(context).leadFallback,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                                fontSize: 12, fontWeight: FontWeight.w600)),
                        Text(
                          '${lead['phone'] ?? ''} · ${lead['status'] ?? ''}',
                          style: const TextStyle(
                              fontSize: 10, color: Colors.black54),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFEE2E2),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(AppLocalizations.of(context).daysShort('${lead['age_days'] ?? 0}'),
                        style: const TextStyle(
                            fontSize: 9,
                            color: Color(0xFF991B1B),
                            fontWeight: FontWeight.w700)),
                  ),
                ],
              ),
            ),
      ],
    );
  }

  Widget _funnelRow(String label, int value, double ratio, Color color) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(label,
                    style: const TextStyle(color: Colors.white70, fontSize: 11)),
              ),
              Text('$value',
                  style: TextStyle(
                      color: color, fontSize: 14, fontWeight: FontWeight.bold)),
              const SizedBox(width: 6),
              Text('${(ratio * 100).toStringAsFixed(0)}%',
                  style: const TextStyle(color: Colors.white54, fontSize: 10)),
            ],
          ),
          const SizedBox(height: 3),
          ClipRRect(
            borderRadius: BorderRadius.circular(5),
            child: LinearProgressIndicator(
              value: ratio.clamp(0.0, 1.0).toDouble(),
              minHeight: 5,
              backgroundColor: Colors.white24,
              color: color,
            ),
          ),
        ],
      ),
    );
  }

  Widget _kv(String key, String value, {String? note}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 120,
            child: Text(key,
                style: const TextStyle(fontSize: 11, color: Colors.black54)),
          ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(value,
                    style: const TextStyle(
                        fontSize: 12, fontWeight: FontWeight.w600)),
                if (note != null)
                  Text(note,
                      style:
                          const TextStyle(fontSize: 9, color: Colors.black45)),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
