import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/repositories/kyc_repository_provider.dart';

/// Team Attendance — today's (or a chosen day's) check-ins for HR/managers.
/// Data: GET /geo-attendance/team/today?date=YYYY-MM-DD (role-gated server-side).
class EmployeeTeamAttendancePage extends ConsumerStatefulWidget {
  const EmployeeTeamAttendancePage({super.key});

  @override
  ConsumerState<EmployeeTeamAttendancePage> createState() =>
      _EmployeeTeamAttendancePageState();
}

class _EmployeeTeamAttendancePageState
    extends ConsumerState<EmployeeTeamAttendancePage> {
  bool _loading = true;
  String? _error;
  DateTime _date = DateTime.now();
  List<Map<String, dynamic>> _rows = [];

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
      final api = ref.read(apiServiceProvider);
      final res = await api.get(
        '/geo-attendance/team/today',
        queryParameters: {'date': DateFormat('yyyy-MM-dd').format(_date)},
      );
      final data = res['data'];
      List<Map<String, dynamic>> rows = [];
      if (data is Map<String, dynamic> && data['rows'] is List) {
        rows = (data['rows'] as List)
            .whereType<Map<dynamic, dynamic>>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
      }
      if (!mounted) return;
      setState(() {
        _rows = rows;
        _loading = false;
      });
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = AppLocalizations.current.teamAttLoadError;
          _loading = false;
        });
      }
    }
  }

  void _shiftDay(int days) {
    setState(() => _date = _date.add(Duration(days: days)));
    _load();
  }

  Future<void> _pickDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _date,
      firstDate: DateTime(2024),
      lastDate: DateTime.now(),
    );
    if (picked != null) {
      setState(() => _date = picked);
      _load();
    }
  }

  String _time(String? v) {
    if (v == null || v.isEmpty) return '—';
    final d = DateTime.tryParse(v.replaceFirst(' ', 'T'));
    return d == null ? v : DateFormat('hh:mm a').format(d);
  }

  Color _statusColor(String? s) {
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
        return const Color(0xFF9E9E9E);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final present =
        _rows.where((r) => (r['check_in_at']?.toString() ?? '').isNotEmpty).length;
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
          child: Row(
            children: [
              IconButton(
                onPressed: () => _shiftDay(-1),
                tooltip: l10n.teamAttPreviousDay,
                icon: const Icon(Icons.chevron_left,
                    color: AppTheme.primaryColor),
              ),
              Expanded(
                child: InkWell(
                  onTap: _pickDate,
                  borderRadius: BorderRadius.circular(10),
                  child: Container(
                    constraints: const BoxConstraints(minHeight: 48),
                    padding: const EdgeInsets.symmetric(vertical: 10),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: const Color(0xFFE8DFD0)),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const Icon(Icons.calendar_today,
                            size: 18, color: AppTheme.primaryColor),
                        const SizedBox(width: 8),
                        Text(
                          DateFormat('EEE, d MMM yyyy').format(_date),
                          style: const TextStyle(
                            fontWeight: FontWeight.w700,
                            color: AppTheme.textPrimaryLight,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              IconButton(
                onPressed:
                    _date.isBefore(DateTime.now()) ? () => _shiftDay(1) : null,
                tooltip: l10n.teamAttNextDay,
                icon: const Icon(Icons.chevron_right,
                    color: AppTheme.primaryColor),
              ),
            ],
          ),
        ),
        if (!_loading && _error == null)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
            child: Row(
              children: [
                _summaryChip(l10n.teamAttPresent, present, AppTheme.successColor),
                const SizedBox(width: 8),
                _summaryChip(
                    l10n.teamAttAbsent, _rows.length - present, const Color(0xFF9E9E9E)),
                const SizedBox(width: 8),
                _summaryChip(l10n.statTotal, _rows.length, AppTheme.primaryColor),
              ],
            ),
          ),
        Expanded(
          child: _loading
              ? const Center(
                  child: CircularProgressIndicator(
                      color: AppTheme.primaryColor),
                )
              : _error != null
                  ? Center(
                      child: Padding(
                        padding: const EdgeInsets.all(24),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const Icon(Icons.lock_outline,
                                size: 48, color: Color(0xFFBDBDBD)),
                            const SizedBox(height: 12),
                            Text(_error!, textAlign: TextAlign.center),
                            const SizedBox(height: 12),
                            ElevatedButton(
                                onPressed: _load,
                                child: Text(l10n.retry)),
                          ],
                        ),
                      ),
                    )
                  : _rows.isEmpty
                      ? Center(
                          child: Padding(
                            padding: const EdgeInsets.all(24),
                            child: Text(
                              l10n.teamAttNoMembers,
                              style: const TextStyle(
                                  color: AppTheme.textSecondaryLight),
                            ),
                          ),
                        )
                      : RefreshIndicator(
                          onRefresh: _load,
                          child: ListView.separated(
                            padding: const EdgeInsets.all(16),
                            itemCount: _rows.length,
                            separatorBuilder: (_, _) =>
                                const SizedBox(height: 10),
                            itemBuilder: (context, index) {
                              final r = _rows[index];
                              final name =
                                  (r['employee_name'] ?? l10n.employeeLabel)
                                      .toString();
                              final inAt = r['check_in_at']?.toString() ?? '';
                              final presentRow = inAt.isNotEmpty;
                              final status = r['status']?.toString() ?? '';
                              final deptDesig = [
                                r['department']?.toString() ?? '',
                                r['designation']?.toString() ?? '',
                              ].where((e) => e.isNotEmpty).join(' · ');
                              return Container(
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: Colors.white,
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                      color: const Color(0xFFE8DFD0)),
                                ),
                                child: Row(
                                  children: [
                                    CircleAvatar(
                                      radius: 20,
                                      backgroundColor: presentRow
                                          ? AppTheme.successColor
                                          : const Color(0xFFBDBDBD),
                                      child: Text(
                                        name.isNotEmpty
                                            ? name[0].toUpperCase()
                                            : '?',
                                        style: const TextStyle(
                                          color: Colors.white,
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                    ),
                                    const SizedBox(width: 12),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            name,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: const TextStyle(
                                              fontSize: 14,
                                              fontWeight: FontWeight.w700,
                                              color:
                                                  AppTheme.textPrimaryLight,
                                            ),
                                          ),
                                          if (deptDesig.isNotEmpty)
                                            Text(
                                              deptDesig,
                                              maxLines: 1,
                                              overflow: TextOverflow.ellipsis,
                                              style: const TextStyle(
                                                  fontSize: 11,
                                                  color: AppTheme
                                                      .textSecondaryLight),
                                            ),
                                          const SizedBox(height: 2),
                                          Text(
                                            presentRow
                                                ? l10n.teamAttInOut(
                                                    _time(inAt),
                                                    _time(r['check_out_at']
                                                        ?.toString()))
                                                : l10n.teamAttNotCheckedIn,
                                            style: TextStyle(
                                              fontSize: 12,
                                              color: presentRow
                                                  ? AppTheme.textPrimaryLight
                                                  : const Color(0xFF9E9E9E),
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                    if (presentRow && status.isNotEmpty)
                                      Container(
                                        padding: const EdgeInsets.symmetric(
                                            horizontal: 8, vertical: 3),
                                        decoration: BoxDecoration(
                                          color: _statusColor(status)
                                              .withValues(alpha: 0.12),
                                          borderRadius:
                                              BorderRadius.circular(8),
                                        ),
                                        child: Text(
                                          status
                                              .replaceAll('_', ' ')
                                              .toUpperCase(),
                                          style: TextStyle(
                                            fontSize: 10,
                                            fontWeight: FontWeight.w700,
                                            color: _statusColor(status),
                                          ),
                                        ),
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

  Widget _summaryChip(String label, int value, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        '$label: $value',
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          color: color,
        ),
      ),
    );
  }
}
