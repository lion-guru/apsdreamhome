import 'package:flutter/material.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class ConstructionTrackApi {
  Future<Map<String, dynamic>> load() =>
      ApiService().get('/customer/construction-track');
}

/// Construction progress of the customer's booked plots (web /user/construction-track).
class CustomerConstructionTrackPage extends StatefulWidget {
  final ConstructionTrackApi? api;
  const CustomerConstructionTrackPage({super.key, this.api});

  @override
  State<CustomerConstructionTrackPage> createState() =>
      _CustomerConstructionTrackPageState();
}

class _CustomerConstructionTrackPageState
    extends State<CustomerConstructionTrackPage> {
  ConstructionTrackApi get _api => widget.api ?? ConstructionTrackApi();

  bool _loading = true;
  Object? _error;
  List<Map<String, dynamic>> _bookings = const [];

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
        throw Exception(res['error']?.toString() ??
            AppLocalizations.current.constructionLoadFailed);
      }
      setState(() {
        _bookings = ((res['data'] as List?) ?? const [])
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
        title: Text(AppLocalizations.of(context).constructionProgressTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: RefreshIndicator(onRefresh: _load, child: _body()),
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
            child: ElevatedButton(onPressed: _load, child: Text(l10n.retry)),
          ),
        ],
      );
    }
    if (_bookings.isEmpty) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          const Icon(Icons.engineering_outlined,
              size: 56, color: Colors.black26),
          const SizedBox(height: 12),
          Center(
            child: Text(
              l10n.noConstructionBookings,
              textAlign: TextAlign.center,
              style: const TextStyle(color: Colors.black54, fontSize: 12),
            ),
          ),
        ],
      );
    }
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [for (final booking in _bookings) _bookingCard(booking)],
    );
  }

  Widget _bookingCard(Map<String, dynamic> booking) {
    final l10n = AppLocalizations.of(context);
    final stages = ((booking['stages'] as List?) ?? const [])
        .whereType<Map<String, dynamic>>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            booking['colony_name']?.toString() ?? l10n.colonyLabel,
            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 2),
          Text(
            '${l10n.plotLabel} ${booking['plot_number'] ?? '-'} · ${booking['booking_number'] ?? ''} · ${booking['status'] ?? ''}',
            style: const TextStyle(fontSize: 10.5, color: Colors.black54),
          ),
          const Divider(height: 18),
          if (stages.isEmpty)
            Text(
              l10n.noConstructionStages,
              style: const TextStyle(fontSize: 11, color: Colors.black45),
            )
          else
            for (final stage in stages) _stageRow(stage),
        ],
      ),
    );
  }

  Widget _stageRow(Map<String, dynamic> stage) {
    final l10n = AppLocalizations.of(context);
    final pct = ((stage['progress_pct'] as num?)?.toDouble() ?? 0).clamp(0, 100);
    final status = (stage['status'] ?? '').toString();
    final done = pct >= 100 || status == 'completed';
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(
                done ? Icons.check_circle : Icons.radio_button_unchecked,
                size: 16,
                color: done ? const Color(0xFF15803D) : Colors.black26,
              ),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  stage['stage']?.toString() ?? l10n.stageFallback,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                      fontSize: 12, fontWeight: FontWeight.w600),
                ),
              ),
              Text('${pct.toStringAsFixed(0)}%',
                  style: const TextStyle(
                      fontSize: 11, fontWeight: FontWeight.w700)),
            ],
          ),
          const SizedBox(height: 4),
          ClipRRect(
            borderRadius: BorderRadius.circular(5),
            child: LinearProgressIndicator(
              value: pct / 100,
              minHeight: 5,
              backgroundColor: const Color(0xFFE2E8F0),
            ),
          ),
          if ((stage['expected_completion']?.toString() ?? '').isNotEmpty ||
              (stage['notes']?.toString() ?? '').isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 3),
              child: Text(
                [
                  if ((stage['expected_completion']?.toString() ?? '').isNotEmpty)
                    l10n.expectedDate(
                        stage['expected_completion'].toString().split(' ').first),
                  if ((stage['notes']?.toString() ?? '').isNotEmpty)
                    stage['notes'].toString(),
                ].join(' · '),
                style: const TextStyle(fontSize: 9.5, color: Colors.black45),
              ),
            ),
        ],
      ),
    );
  }
}
