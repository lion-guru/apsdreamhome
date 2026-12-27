import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../core/services/api_service.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/services/employee_service.dart';

/// Attendance History — past geo check-ins for the signed-in employee.
/// Data: GET /employee/attendance (employee_checkins, last 60 days).
class EmployeeAttendanceHistoryPage extends ConsumerStatefulWidget {
  const EmployeeAttendanceHistoryPage({super.key});

  @override
  ConsumerState<EmployeeAttendanceHistoryPage> createState() =>
      _EmployeeAttendanceHistoryPageState();
}

class _EmployeeAttendanceHistoryPageState
    extends ConsumerState<EmployeeAttendanceHistoryPage> {
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _records = [];
  Map<String, dynamic> _stats = {};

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
      final res =
          await ref.read(employeeServiceProvider).getAttendance(days: 60);
      final raw = res['records'];
      // Monthly stats strip (self-service API) - an enhancement only: a stats
      // failure must never break the history list.
      try {
        final month = DateTime.now().toIso8601String().substring(0, 7);
        final statsRes = await ApiService().get(
          '/self-service/attendance/stats',
          queryParameters: {'month': month},
        );
        if (statsRes['success'] == true && statsRes['data'] is Map) {
          _stats = Map<String, dynamic>.from(statsRes['data'] as Map);
        }
      } catch (_) {}
      if (!mounted) return;
      setState(() {
        _records = raw is List
            ? raw
                .whereType<Map<dynamic, dynamic>>()
                .map((e) => Map<String, dynamic>.from(e))
                .toList()
            : [];
        _loading = false;
      });
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = AppLocalizations.current.couldNotLoadAttendanceHistory;
          _loading = false;
        });
      }
    }
  }

  DateTime? _parse(String? v) {
    if (v == null || v.isEmpty) return null;
    return DateTime.tryParse(v.replaceFirst(' ', 'T'));
  }

  String _fmtTime(DateTime? d) =>
      d == null ? '—' : DateFormat('hh:mm a').format(d);

  String _statusLabel(String s) {
    final l10n = AppLocalizations.current;
    switch (s) {
      case 'valid':
        return l10n.statusValidLabel;
      case 'out_of_zone':
        return l10n.outOfZoneLabel;
      case 'mock_gps':
        return l10n.mockGpsLabel;
      case 'review_required':
        return l10n.reviewRequiredLabel;
      case 'approved':
        return l10n.statusApproved;
      case 'rejected':
        return l10n.statusRejected;
      default:
        return s.isEmpty ? l10n.recordedStatusLabel : s.replaceAll('_', ' ');
    }
  }

  Color _statusColor(String s) {
    switch (s) {
      case 'valid':
      case 'approved':
        return AppTheme.successColor;
      case 'out_of_zone':
        return const Color(0xFFEA580C);
      case 'mock_gps':
      case 'rejected':
        return AppTheme.errorColor;
      case 'review_required':
        return const Color(0xFFB45309);
      default:
        return AppTheme.primaryColor;
    }
  }

  String _hoursText(Map<String, dynamic> r) {
    final inAt = _parse(r['check_in_at']?.toString());
    final outAt = _parse(r['check_out_at']?.toString());
    if (inAt == null) return '-';
    final l10n = AppLocalizations.current;
    if (outAt == null) return l10n.inProgressLabel;
    final mins = outAt.difference(inAt).inMinutes;
    if (mins < 0) return '-';
    final h = mins / 60;
    return h >= 1
        ? l10n.hoursWorkedLabel(h.toStringAsFixed(1))
        : l10n.minutesWorkedLabel('$mins');
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.primaryColor),
      );
    }
    if (_error != null) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Icon(Icons.error_outline,
                size: 48, color: AppTheme.errorColor),
            const SizedBox(height: 12),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 24),
              child: Text(_error!, textAlign: TextAlign.center),
            ),
            const SizedBox(height: 12),
            ElevatedButton(onPressed: _load, child: Text(AppLocalizations.of(context).retry)),
          ],
        ),
      );
    }
    if (_records.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              const Icon(Icons.calendar_month_outlined,
                  size: 56, color: Color(0xFFBDBDBD)),
              const SizedBox(height: 12),
              Text(
                AppLocalizations.of(context).noAttendanceRecordsYet,
                style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textPrimaryLight),
              ),
              const SizedBox(height: 6),
              Text(
                AppLocalizations.of(context).attendanceHistoryEmptyMessage,
                textAlign: TextAlign.center,
                style: const TextStyle(
                    fontSize: 13, color: AppTheme.textSecondaryLight),
              ),
            ],
          ),
        ),
      );
    }
    return Column(
      children: [
        if (_stats.values.any((v) => v != null)) _statsStrip(),
        Expanded(
          child: RefreshIndicator(
            onRefresh: _load,
            child: ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: _records.length,
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (context, index) {
          final r = _records[index];
          final workDate = _parse(r['work_date']?.toString());
          final status = (r['status'] ?? '').toString();
          final color = _statusColor(status);
          return Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: const Color(0xFFE8DFD0)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        workDate != null
                            ? DateFormat('EEEE, d MMM yyyy').format(workDate)
                            : (r['work_date']?.toString() ?? ''),
                        style: const TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w700,
                          color: AppTheme.textPrimaryLight,
                        ),
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(
                        color: color.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        _statusLabel(status),
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: color,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    const Icon(Icons.login,
                        size: 16, color: Color(0xFF9E9E9E)),
                    const SizedBox(width: 6),
                    Text(
                      AppLocalizations.of(context).punchInTimeLabel(_fmtTime(_parse(r['check_in_at']?.toString()))),
                      style: const TextStyle(
                          fontSize: 13, color: AppTheme.textPrimaryLight),
                    ),
                    const SizedBox(width: 16),
                    const Icon(Icons.logout,
                        size: 16, color: Color(0xFF9E9E9E)),
                    const SizedBox(width: 6),
                    Text(
                      AppLocalizations.of(context).punchOutTimeLabel(_fmtTime(_parse(r['check_out_at']?.toString()))),
                      style: const TextStyle(
                          fontSize: 13, color: AppTheme.textPrimaryLight),
                    ),
                  ],
                ),
                const SizedBox(height: 4),
                Row(
                  children: [
                    const Icon(Icons.schedule,
                        size: 16, color: Color(0xFF9E9E9E)),
                    const SizedBox(width: 6),
                    Text(
                      _hoursText(r),
                      style: const TextStyle(
                          fontSize: 12, color: AppTheme.textSecondaryLight),
                    ),
                    if ((r['zone_name']?.toString() ?? '').isNotEmpty) ...[
                      const SizedBox(width: 12),
                      const Icon(Icons.location_on,
                          size: 16, color: Color(0xFF9E9E9E)),
                      const SizedBox(width: 4),
                      Expanded(
                        child: Text(
                          r['zone_name'].toString(),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                              fontSize: 12,
                              color: AppTheme.textSecondaryLight),
                        ),
                      ),
                    ],
                  ],
                ),
              ],
            ),
          );
        },
            ),
          ),
        ),
      ],
    );
  }

  Widget _statsStrip() {
    Widget chip(String label, String value) => Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: const Color(0xFFE8DFD0)),
          ),
          child: Column(
            children: [
              Text(value,
                  style: const TextStyle(
                      fontSize: 13, fontWeight: FontWeight.w700)),
              Text(label,
                  style: const TextStyle(
                      fontSize: 9, color: AppTheme.textSecondaryLight)),
            ],
          ),
        );
    String v(String key) => _stats[key]?.toString() ?? '-';
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
      child: Wrap(
        spacing: 8,
        runSpacing: 8,
        children: [
          chip(AppLocalizations.of(context).presentLabel, v('present')),
          chip(AppLocalizations.of(context).absentLabel, v('absent')),
          chip(AppLocalizations.of(context).halfDayLabel, v('half_day')),
          chip(AppLocalizations.of(context).lateLabel, v('late')),
          chip(AppLocalizations.of(context).hoursShortLabel, v('total_hours')),
          chip(AppLocalizations.of(context).otShortLabel, v('total_overtime')),
        ],
      ),
    );
  }
}
