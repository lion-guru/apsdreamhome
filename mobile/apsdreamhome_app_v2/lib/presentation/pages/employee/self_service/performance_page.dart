import 'package:flutter/material.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import 'self_service_common.dart';
import '../../../../core/localization/app_localizations.dart';

/// My performance goals with checkpoint updates.
/// APIs: GET /self-service/performance, POST /self-service/performance/progress.
class EmployeePerformancePage extends StatefulWidget {
  const EmployeePerformancePage({super.key, this.api});

  final SelfServiceApi? api;

  @override
  State<EmployeePerformancePage> createState() =>
      _EmployeePerformancePageState();
}

class _EmployeePerformancePageState extends State<EmployeePerformancePage> {
  late final SelfServiceApi _api = widget.api ?? SelfServiceApi();
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _goals = const [];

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
      final res = await _api.get(AppConstants.performanceEndpoint);
      if (!mounted) return;
      setState(() {
        _goals = asMapList(res['data']);
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = '$e';
        _loading = false;
      });
    }
  }

  double _ratio(Map<String, dynamic> goal) {
    final target = (goal['target_value'] as num?)?.toDouble() ?? 0;
    final actual = (goal['actual_value'] as num?)?.toDouble() ?? 0;
    if (target <= 0) return 0;
    return (actual / target).clamp(0.0, 1.0).toDouble();
  }

  Future<void> _recordProgress(Map<String, dynamic> goal) async {
    var saved = false;
    await showSelfServiceSheet(
      context,
      title: 'Update progress: ${firstValue(goal, const ['title'], fallback: 'Goal')}',
      builder: (sheetContext) => _ProgressSheet(
        goal: goal,
        api: _api,
        onSaved: () => saved = true,
      ),
    );
    if (saved && mounted) {
      showSelfServiceSnack(context, 'Progress save ho gaya');
      await _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const Center(
          child: CircularProgressIndicator(color: AppTheme.primaryColor));
    }
    if (_error != null) {
      return SelfServiceErrorView(message: _error!, onRetry: _load);
    }
    if (_goals.isEmpty) {
      return SelfServiceEmptyView(
        title: AppLocalizations.of(context).noGoalsTitle,
        message: AppLocalizations.of(context).noPerformanceGoalAssigned,
        icon: Icons.track_changes_outlined,
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          Text(AppLocalizations.current.myGoals,
              style: const TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.textPrimaryLight)),
          const SizedBox(height: 8),
          for (final goal in _goals) _goalCard(goal),
        ],
      ),
    );
  }

  Widget _goalCard(Map<String, dynamic> goal) {
    final ratio = _ratio(goal);
    final status = firstValue(goal, const ['status'], fallback: 'in_progress');
    final target = goal['target_value'] ?? 0;
    final actual = goal['actual_value'] ?? 0;
    final unit = firstValue(goal, const ['target_unit']);
    return SelfServiceCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  firstValue(goal, const ['title', 'goal_title'],
                      fallback: 'Goal'),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.textPrimaryLight),
                ),
              ),
              StatusChip(status: status),
            ],
          ),
          const SizedBox(height: 8),
          ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: LinearProgressIndicator(
              value: ratio,
              minHeight: 6,
              backgroundColor: const Color(0xFFE2E8F0),
            ),
          ),
          const SizedBox(height: 6),
          Row(
            children: [
              Expanded(
                child: Text(
                  'Actual $actual / Target $target${unit.isNotEmpty ? ' $unit' : ''} · ${(ratio * 100).toStringAsFixed(0)}%',
                  style:
                      const TextStyle(fontSize: 10.5, color: AppTheme.textSecondaryLight),
                ),
              ),
              TextButton(
                onPressed: () => _recordProgress(goal),
                child: Text(AppLocalizations.current.updateLabel, style: const TextStyle(fontSize: 12)),
              ),
            ],
          ),
          if (firstValue(goal, const ['start_date']).isNotEmpty ||
              firstValue(goal, const ['end_date']).isNotEmpty)
            Text(
              '${formatDay(goal['start_date'])} - ${formatDay(goal['end_date'])}',
              style: const TextStyle(fontSize: 10, color: AppTheme.textSecondaryLight),
            ),
        ],
      ),
    );
  }
}

class _ProgressSheet extends StatefulWidget {
  final Map<String, dynamic> goal;
  final SelfServiceApi api;
  final VoidCallback onSaved;

  const _ProgressSheet({
    required this.goal,
    required this.api,
    required this.onSaved,
  });

  @override
  State<_ProgressSheet> createState() => _ProgressSheetState();
}

class _ProgressSheetState extends State<_ProgressSheet> {
  late final TextEditingController _actual = TextEditingController(
      text: (widget.goal['actual_value'] as num?)?.toString() ?? '');
  final TextEditingController _notes = TextEditingController();
  bool _busy = false;

  @override
  void dispose() {
    // Controllers live exactly as long as the sheet route - disposing them
    // from the caller crashed during the close animation (test-caught twice).
    _actual.dispose();
    _notes.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    final actual = double.tryParse(_actual.text.trim());
    if (actual == null) {
      showSelfServiceSnack(context, 'Valid actual value daalein',
          success: false);
      return;
    }
    setState(() => _busy = true);
    try {
      await widget.api.post(
        '${AppConstants.performanceEndpoint}/progress',
        data: {
          'goal_id': (widget.goal['id'] as num?)?.toInt() ?? 0,
          'actual_value': actual,
          'notes': _notes.text.trim(),
          'checkpoint_date': DateTime.now().toIso8601String().substring(0, 10),
        },
      );
      widget.onSaved();
      if (mounted) Navigator.of(context).pop();
    } catch (e) {
      if (mounted) {
        showSelfServiceSnack(context, '$e', success: false);
        setState(() => _busy = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        TextField(
          controller: _actual,
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          decoration: selfServiceFieldDecoration('Actual value'),
        ),
        const SizedBox(height: 10),
        TextField(
          controller: _notes,
          maxLines: 2,
          decoration: selfServiceFieldDecoration('Notes (optional)'),
        ),
        const SizedBox(height: 14),
        SizedBox(
          width: double.infinity,
          child: ElevatedButton(
            onPressed: _busy ? null : _save,
            child: Text(AppLocalizations.current.saveProgress),
          ),
        ),
      ],
    );
  }
}
