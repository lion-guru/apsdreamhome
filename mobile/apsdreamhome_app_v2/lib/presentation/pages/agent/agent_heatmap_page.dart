import 'package:flutter/material.dart';

import '../../../core/services/api_service.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class HeatmapApi {
  Future<Map<String, dynamic>> load() => ApiService().get('/agent/heatmap');
}

/// Colony-wise lead volume and conversion for the signed-in agent
/// (web /agent/heatmap parity).
class AgentHeatmapPage extends StatefulWidget {
  final HeatmapApi? api;
  const AgentHeatmapPage({super.key, this.api});

  @override
  State<AgentHeatmapPage> createState() => _AgentHeatmapPageState();
}

class _AgentHeatmapPageState extends State<AgentHeatmapPage> {
  HeatmapApi get _api => widget.api ?? HeatmapApi();

  bool _loading = true;
  Object? _error;
  List<Map<String, dynamic>> _rows = const [];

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
      if (res['success'] != true) {
        throw Exception(res['error']?.toString() ?? 'Heatmap load nahi hua');
      }
      setState(() {
        _rows = ((res['data'] as List?) ?? const [])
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).myColonyHeatmap),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: RefreshIndicator(onRefresh: _load, child: _body()),
    );
  }

  Color _heat(double rate) {
    if (rate >= 0.5) return const Color(0xFF15803D);
    if (rate >= 0.2) return const Color(0xFFB45309);
    return const Color(0xFFB91C1C);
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
    if (_rows.isEmpty) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          const Icon(Icons.grid_on_outlined, size: 56, color: Colors.black26),
          const SizedBox(height: 12),
          Center(
            child: Text(AppLocalizations.of(context).noLeadsAssignedToColonyYet,
                style: const TextStyle(color: Colors.black54, fontSize: 12)),
          ),
        ],
      );
    }
    final total = _rows.fold<int>(0, (s, r) => s + ((r['total'] as num?)?.toInt() ?? 0));
    final converted =
        _rows.fold<int>(0, (s, r) => s + ((r['converted'] as num?)?.toInt() ?? 0));
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: AppTheme.primaryColor.withValues(alpha: 0.06),
            borderRadius: BorderRadius.circular(12),
          ),
          child: Row(
            children: [
              _stat('Leads', '$total'),
              _stat('Converted', '$converted'),
              _stat('Colonies', '${_rows.length}'),
              _stat('Rate',
                  total > 0 ? '${(converted / total * 100).toStringAsFixed(0)}%' : '0%'),
            ],
          ),
        ),
        const SizedBox(height: 12),
        for (final row in _rows) _row(row),
      ],
    );
  }

  Widget _stat(String label, String value) {
    return Expanded(
      child: Column(
        children: [
          Text(value,
              style: const TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.primaryColor)),
          Text(label,
              style: const TextStyle(fontSize: 9, color: Colors.black54)),
        ],
      ),
    );
  }

  Widget _row(Map<String, dynamic> row) {
    final total = (row['total'] as num?)?.toInt() ?? 0;
    final converted = (row['converted'] as num?)?.toInt() ?? 0;
    final rate = total > 0 ? converted / total : 0.0;
    final color = _heat(rate);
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
                  (row['colony_name']?.toString().isNotEmpty ?? false)
                      ? row['colony_name'].toString()
                      : 'Colony #${row['colony_id'] ?? '-'}',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                      fontSize: 12.5, fontWeight: FontWeight.w600),
                ),
              ),
              Text('$converted/$total',
                  style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                      color: color)),
              const SizedBox(width: 6),
              Text('${(rate * 100).toStringAsFixed(0)}%',
                  style: const TextStyle(fontSize: 10, color: Colors.black45)),
            ],
          ),
          const SizedBox(height: 6),
          ClipRRect(
            borderRadius: BorderRadius.circular(5),
            child: LinearProgressIndicator(
              value: rate.clamp(0.0, 1.0).toDouble(),
              minHeight: 6,
              backgroundColor: const Color(0xFFE2E8F0),
              color: color,
            ),
          ),
        ],
      ),
    );
  }
}
