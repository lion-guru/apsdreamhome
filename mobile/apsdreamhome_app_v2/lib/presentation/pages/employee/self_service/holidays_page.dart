import 'package:flutter/material.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import 'self_service_common.dart';
import '../../../../core/localization/app_localizations.dart';

/// Company holiday calendar (web /employee/self-service/holiday-calendar).
class EmployeeHolidaysPage extends StatefulWidget {
  const EmployeeHolidaysPage({super.key, this.api});

  final SelfServiceApi? api;

  @override
  State<EmployeeHolidaysPage> createState() => _EmployeeHolidaysPageState();
}

class _EmployeeHolidaysPageState extends State<EmployeeHolidaysPage> {
  late final SelfServiceApi _api = widget.api ?? SelfServiceApi();
  bool _loading = true;
  String? _error;
  int _year = DateTime.now().year;
  List<Map<String, dynamic>> _holidays = const [];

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
      final res = await _api.get(
        AppConstants.holidaysEndpoint,
        queryParameters: {'year': _year},
      );
      if (!mounted) return;
      final data = asMap(res['data']);
      setState(() {
        _holidays = asMapList(data['holidays']);
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = AppLocalizations.current.genericErrorWithDetails('$e');
        _loading = false;
      });
    }
  }

  void _shiftYear(int delta) {
    setState(() => _year += delta);
    _load();
  }

  static const _months = [
    'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
    'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec',
  ];

  (String, String, String) _parts(String raw) {
    final date = DateTime.tryParse(raw);
    if (date == null) return (raw, '', '');
    final month = _months[date.month - 1];
    final weekday = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'][date.weekday - 1];
    return ('${date.day}', month, '$weekday ${date.year}');
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
          child: Row(
            children: [
              Expanded(
                child: Text(AppLocalizations.current.holidayCalendar,
                    style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.textPrimaryLight)),
              ),
              IconButton(
                onPressed: () => _shiftYear(-1),
                icon: const Icon(Icons.chevron_left),
              ),
              Text('$_year',
                  style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
              IconButton(
                onPressed: () => _shiftYear(1),
                icon: const Icon(Icons.chevron_right),
              ),
            ],
          ),
        ),
        Expanded(child: _body()),
      ],
    );
  }

  Widget _body() {
    if (_loading) {
      return const Center(
          child: CircularProgressIndicator(color: AppTheme.primaryColor));
    }
    if (_error != null) {
      return SelfServiceErrorView(message: _error!, onRetry: _load);
    }
    if (_holidays.isEmpty) {
      return SelfServiceEmptyView(
        title: AppLocalizations.of(context).noHolidaysTitle,
        message: AppLocalizations.of(context).noHolidaysMessage('$_year'),
        icon: Icons.event_busy_outlined,
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.builder(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
        itemCount: _holidays.length,
        itemBuilder: (context, i) {
          final holiday = _holidays[i];
          final date = holiday['date']?.toString() ?? '';
          final (day, month, weekday) = _parts(date);
          final halfDay = isTruthy(holiday['is_half_day']);
          return Container(
            margin: const EdgeInsets.only(bottom: 8),
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: const Color(0xFFE8DFD0)),
            ),
            child: Row(
              children: [
                Container(
                  width: 46,
                  padding: const EdgeInsets.symmetric(vertical: 6),
                  decoration: BoxDecoration(
                    color: AppTheme.primaryColor.withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Column(
                    children: [
                      Text(day,
                          style: const TextStyle(
                              fontSize: 17,
                              fontWeight: FontWeight.bold,
                              color: AppTheme.primaryColor)),
                      Text(month,
                          style: const TextStyle(
                              fontSize: 9, color: AppTheme.primaryColor)),
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(holiday['name']?.toString() ?? 'Holiday',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                              fontSize: 13, fontWeight: FontWeight.w600)),
                      Text(weekday,
                          style: const TextStyle(
                              fontSize: 10, color: AppTheme.textSecondaryLight)),
                    ],
                  ),
                ),
                if (halfDay)
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                    decoration: BoxDecoration(
                        color: const Color(0xFFFEF3C7),
                        borderRadius: BorderRadius.circular(8)),
                    child: Text(AppLocalizations.current.halfDay,
                        style: const TextStyle(
                            fontSize: 8,
                            color: Color(0xFF92400E),
                            fontWeight: FontWeight.w700)),
                  )
                else
                  Text(holiday['type']?.toString() ?? '',
                      style: const TextStyle(fontSize: 9, color: Colors.black45)),
              ],
            ),
          );
        },
      ),
    );
  }
}
