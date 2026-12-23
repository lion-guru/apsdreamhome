import 'package:flutter/material.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class LeaderboardApi {
  Future<Map<String, dynamic>> get(String path) => ApiService().get(path);

  Future<Map<String, dynamic>> snapshot(String metric) async {
    final res = await get('/mlm/leaderboard/$metric');
    if (res['success'] != true || res['data'] is! Map) {
      throw Exception(
        res['error']?.toString() ??
            AppLocalizations.current.leaderboardLoadFailed,
      );
    }
    return Map<String, dynamic>.from(res['data'] as Map);
  }
}

/// Shared associate/agent leaderboard (`GET /mlm/leaderboard/{metric}`).
/// The snapshot table can be empty - the honest empty state says so.
class LeaderboardPage extends StatefulWidget {
  final LeaderboardApi? api;
  const LeaderboardPage({super.key, this.api});

  @override
  State<LeaderboardPage> createState() => _LeaderboardPageState();
}

class _LeaderboardPageState extends State<LeaderboardPage> {
  static const _metrics = <String>['sales', 'team'];

  LeaderboardApi get _api => widget.api ?? LeaderboardApi();

  String _metric = 'sales';
  Map<String, dynamic>? _snapshot;
  Object? _error;
  bool _loading = true;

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
      final snap = await _api.snapshot(_metric);
      if (!mounted) return;
      setState(() {
        _snapshot = snap;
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
    final value = raw is num ? raw.toDouble() : double.tryParse('${raw ?? ''}') ?? 0;
    if (value >= 10000000) return '₹${(value / 10000000).toStringAsFixed(2)} Cr';
    if (value >= 100000) return '₹${(value / 100000).toStringAsFixed(2)} L';
    return '₹${value.toStringAsFixed(0)}';
  }

  String _metricLabel(String key) {
    final l10n = AppLocalizations.of(context);
    return key == 'team'
        ? l10n.leaderboardMetricTeam
        : l10n.leaderboardMetricSales;
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final records = ((_snapshot?['records'] as List?) ?? const [])
        .whereType<Map<String, dynamic>>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
    final snapshotDate = _snapshot?['snapshot_date']?.toString() ?? '';
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.leaderboard),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
            child: Row(
              children: [
                Expanded(
                  child: Wrap(
                    spacing: 4,
                    runSpacing: 4,
                    children: [
                      for (final metric in _metrics)
                        ChoiceChip(
                          label: Text(_metricLabel(metric)),
                          selected: _metric == metric,
                          selectedColor: AppTheme.primaryColor,
                          labelStyle: TextStyle(
                            color: _metric == metric
                                ? Colors.white
                                : Colors.black87,
                            fontWeight: FontWeight.w600,
                          ),
                          onSelected: (_) {
                            setState(() => _metric = metric);
                            _load();
                          },
                        ),
                    ],
                  ),
                ),
                if (snapshotDate.isNotEmpty)
                  Text(snapshotDate.split(' ').first,
                      style: const TextStyle(
                          fontSize: 10, color: Colors.black45)),
              ],
            ),
          ),
          Expanded(child: _body(records)),
        ],
      ),
    );
  }

  Widget _body(List<Map<String, dynamic>> records) {
    final l10n = AppLocalizations.of(context);
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return ListView(
        children: [
          const SizedBox(height: 90),
          Center(child: Text(l10n.errorWith('$_error'))),
          const SizedBox(height: 12),
          Center(
            child: ElevatedButton(
              onPressed: _load,
              child: Text(l10n.retry),
            ),
          ),
        ],
      );
    }
    if (records.isEmpty) {
      return ListView(
        children: [
          const SizedBox(height: 90),
          const Icon(Icons.emoji_events_outlined, size: 56, color: Colors.black26),
          const SizedBox(height: 12),
          Center(
            child: Text(
              l10n.leaderboardEmpty,
              textAlign: TextAlign.center,
              style: const TextStyle(color: Colors.black54, fontSize: 12),
            ),
          ),
        ],
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.builder(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
        itemCount: records.length,
        itemBuilder: (context, i) {
          final r = records[i];
          final name = r['user_name']?.toString() ?? l10n.leaderboardMemberFallback;
          final sales = r['total_sales'];
          final team = r['team_size'];
          final subtitle = _metric == 'team'
              ? (team != null ? l10n.leaderboardTeamSize('$team') : '')
              : (sales != null ? l10n.leaderboardSales(_inr(sales)) : '');
          return Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: Material(
              color: Theme.of(context).cardColor,
              clipBehavior: Clip.antiAlias,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
                side: BorderSide(color: Theme.of(context).dividerColor),
              ),
              child: ListTile(
                dense: true,
                leading: CircleAvatar(
                  radius: 14,
                  backgroundColor: i < 3
                      ? const Color(0xFFFEF3C7)
                      : const Color(0xFFF1F5F9),
                  child: Text('${i + 1}',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        color: i < 3
                            ? const Color(0xFF92400E)
                            : const Color(0xFF475569),
                      )),
                ),
                title: Text(name,
                    style: const TextStyle(
                        fontSize: 13, fontWeight: FontWeight.w600)),
                subtitle: subtitle.isEmpty
                    ? null
                    : Text(subtitle,
                        style:
                            const TextStyle(fontSize: 10, color: Colors.black54)),
              ),
            ),
          );
        },
      ),
    );
  }
}
