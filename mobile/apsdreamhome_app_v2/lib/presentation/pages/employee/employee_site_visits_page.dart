import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Employee Site Visits — visits assigned to this employee (assigned_to),
/// grouped by day, newest first. Read-only calendar: recording outcomes
/// stays in the telecaller/agent flows and the web portal.
///
/// Data: GET /api/v2/mobile/agent/site-visits (auth-scoped server-side —
/// rows are already limited to visits assigned to the signed-in user).
class EmployeeSiteVisitsPage extends ConsumerStatefulWidget {
  const EmployeeSiteVisitsPage({super.key});

  @override
  ConsumerState<EmployeeSiteVisitsPage> createState() =>
      _EmployeeSiteVisitsPageState();
}

class _EmployeeSiteVisitsPageState extends ConsumerState<EmployeeSiteVisitsPage> {
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _visits = [];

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
      final api = ApiService();
      AppConstants.initBaseUrl();
      final response =
          await api.get('${AppConstants.apiVersion}/agent/site-visits');
      if (!mounted) return;
      if (response['success'] == true && response['data'] != null) {
        final data = response['data'];
        final raw = (data is List ? data : data['visits'] ?? []) as List;
        setState(() {
          _visits = raw
              .whereType<Map<String, dynamic>>()
              .toList();
          _loading = false;
        });
      } else {
        // Surface failures instead of masquerading as an empty schedule.
        setState(() {
          _error = response['message']?.toString() ??
              response['error']?.toString() ??
              AppLocalizations.current.empVisitLoadFailed;
          _loading = false;
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = AppLocalizations.current.empVisitLoadFailedWith('$e');
        _loading = false;
      });
    }
  }

  String _dayKey(Map<String, dynamic> v) {
    final d = v['visit_date']?.toString() ?? '';
    if (d.isNotEmpty) return d;
    final at = DateTime.tryParse('${v['scheduled_at'] ?? ''}');
    if (at == null) return 'unscheduled';
    return DateFormat('yyyy-MM-dd').format(at);
  }

  String _dayLabel(String key) {
    final l = AppLocalizations.current;
    final date = DateTime.tryParse(key);
    if (date == null) return l.empVisitDateNotSet;
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final day = DateTime(date.year, date.month, date.day);
    final diff = day.difference(today).inDays;
    final formatted = DateFormat('EEE, d MMM yyyy').format(date);
    return switch (diff) {
      0 => '${l.todayLabel} · $formatted',
      1 => '${l.crmTomorrow} · $formatted',
      -1 => '${l.yesterday} · $formatted',
      _ => formatted,
    };
  }

  String _timeLabel(Map<String, dynamic> v) {
    final t = '${v['visit_time'] ?? ''}'.trim();
    if (t.isNotEmpty) return t.length >= 5 ? t.substring(0, 5) : t;
    final at = DateTime.tryParse('${v['scheduled_at'] ?? ''}');
    if (at == null) return '';
    return DateFormat('HH:mm').format(at);
  }

  (String, Color) _statusOf(Map<String, dynamic> v) {
    final l = AppLocalizations.current;
    final s = '${v['status'] ?? 'scheduled'}'.toLowerCase();
    return switch (s) {
      'completed' => (l.statusCompleted, AppTheme.successColor),
      'cancelled' => (l.statusCancelled, Colors.red),
      'interested' => (l.assocLeadInterested, AppTheme.infoColor),
      'token_booked' => (l.empVisitTokenBooked, AppTheme.infoColor),
      'not_interested' => (l.empVisitNotInterested, Colors.grey),
      'rescheduled' => (l.empVisitRescheduled, AppTheme.warningColor),
      _ => (l.statusScheduled, AppTheme.warningColor),
    };
  }

  Future<void> _call(String phone) async {
    final uri = Uri.parse('tel:$phone');
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri);
    } else if (mounted) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(
          content: Text(
              AppLocalizations.current.empVisitCannotCall(phone))));
    }
  }

  Widget _buildVisitCard(Map<String, dynamic> v) {
    final l = AppLocalizations.current;
    final visitor =
        (v['visitor_name'] ?? v['lead_name'] ?? l.empVisitValuedVisitor)
            .toString();
    final phone = (v['visitor_phone'] ?? v['lead_phone'] ?? '').toString();
    final colony = (v['colony_name'] ?? '').toString();
    final plot = (v['plot_number'] ?? '').toString();
    final time = _timeLabel(v);
    final (statusLabel, statusColor) = _statusOf(v);

    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(color: Colors.grey.shade200),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    visitor,
                    style: const TextStyle(
                      fontFamily: 'Inter',
                      fontWeight: FontWeight.w600,
                      fontSize: 15,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: statusColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    statusLabel,
                    style: TextStyle(
                      color: statusColor,
                      fontWeight: FontWeight.w600,
                      fontSize: 11,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Row(
              children: [
                Icon(Icons.place_outlined, size: 15, color: Colors.grey[600]),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    [colony, if (plot.isNotEmpty) l.empVisitPlot(plot)]
                        .where((s) => s.isNotEmpty)
                        .join(' · '),
                    style: TextStyle(fontFamily: 'Inter', color: Colors.grey[700], fontSize: 13),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                if (time.isNotEmpty) ...[
                  Icon(Icons.schedule, size: 15, color: Colors.grey[600]),
                  const SizedBox(width: 4),
                  Text(
                    time,
                    style: TextStyle(fontFamily: 'Inter', color: Colors.grey[700], fontSize: 13),
                  ),
                ],
              ],
            ),
            if (phone.isNotEmpty) ...[
              const SizedBox(height: 10),
              Row(
                children: [
                  Icon(Icons.phone_outlined, size: 15, color: Colors.grey[600]),
                  const SizedBox(width: 6),
                  Text(
                    phone,
                    style: TextStyle(fontFamily: 'Inter', color: Colors.grey[700], fontSize: 13),
                  ),
                  const Spacer(),
                  OutlinedButton.icon(
                    onPressed: () => _call(phone),
                    icon: const Icon(Icons.call, size: 15),
                    label: Text(l.callLabel,
                        style: const TextStyle(fontSize: 12)),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_error != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(32),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(Icons.error_outline, size: 48, color: Colors.grey[400]),
              const SizedBox(height: 12),
              Text(
                _error!,
                textAlign: TextAlign.center,
                style: TextStyle(fontFamily: 'Inter', color: Colors.grey[700]),
              ),
              const SizedBox(height: 16),
              ElevatedButton(onPressed: _load, child: Text(l.retry)),
            ],
          ),
        ),
      );
    }

    // Group by day preserving server order (visit_date DESC).
    final groups = <String, List<Map<String, dynamic>>>{};
    for (final v in _visits) {
      groups.putIfAbsent(_dayKey(v), () => []).add(v);
    }

    return RefreshIndicator(
      onRefresh: _load,
      color: AppTheme.primaryColor,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
        children: [
          Text(
            l.agentVisitTitle,
            style: const TextStyle(
              fontFamily: 'Inter',
              fontSize: 20,
              fontWeight: FontWeight.w700,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            l.empVisitSubtitle,
            style: TextStyle(fontFamily: 'Inter', color: Colors.grey[600], fontSize: 13),
          ),
          const SizedBox(height: 16),
          if (_visits.isEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 64),
              child: Column(
                children: [
                  Icon(Icons.map_outlined, size: 56, color: Colors.grey[400]),
                  const SizedBox(height: 12),
                  Text(
                    l.empVisitEmptyTitle,
                    style: const TextStyle(
                      fontFamily: 'Inter',
                      fontWeight: FontWeight.w600,
                      fontSize: 16,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    l.empVisitEmptyHint,
                    textAlign: TextAlign.center,
                    style: TextStyle(fontFamily: 'Inter', color: Colors.grey[600], fontSize: 13),
                  ),
                ],
              ),
            )
          else
            for (final entry in groups.entries) ...[
              Padding(
                padding: const EdgeInsets.only(top: 8, bottom: 10),
                child: Text(
                  _dayLabel(entry.key),
                  style: TextStyle(
                    fontFamily: 'Inter',
                    fontWeight: FontWeight.w700,
                    fontSize: 14,
                    color: Colors.grey[800],
                  ),
                ),
              ),
              for (final v in entry.value) _buildVisitCard(v),
            ],
        ],
      ),
    );
  }
}
