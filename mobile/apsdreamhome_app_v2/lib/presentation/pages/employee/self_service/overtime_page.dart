import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import 'self_service_common.dart';
import '../../../../core/localization/app_localizations.dart';

/// Overtime requests for the signed-in employee.
/// APIs: GET /self-service/overtime (requests + policy),
/// GET /self-service/overtime/{id}, POST /self-service/overtime/apply.
class EmployeeOvertimePage extends StatefulWidget {
  const EmployeeOvertimePage({super.key, this.api});

  final SelfServiceApi? api;

  @override
  State<EmployeeOvertimePage> createState() => _EmployeeOvertimePageState();
}

class _EmployeeOvertimePageState extends State<EmployeeOvertimePage> {
  late final SelfServiceApi _api = widget.api ?? SelfServiceApi();
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _requests = [];
  Map<String, dynamic> _policy = {};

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
      final res = await _api.get(AppConstants.overtimeEndpoint);
      final data = asMap(res['data']);
      if (!mounted) return;
      setState(() {
        _requests = asMapList(data['requests']);
        _policy = asMap(data['policy']);
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Could not load overtime. Please retry.';
        _loading = false;
      });
    }
  }

  String _date(Map<String, dynamic> r) =>
      formatDay(r['overtime_date'] ?? r['date'] ?? r['created_at']);

  Future<void> _openDetail(Map<String, dynamic> item) async {
    final id = int.tryParse('${item['id'] ?? ''}');
    if (id == null) return;
    Map<String, dynamic> detail = item;
    try {
      final res = await _api.get('${AppConstants.overtimeEndpoint}/$id');
      final data = asMap(res['data']);
      if (data.isNotEmpty) detail = data;
    } catch (_) {
      // Detail unavailable: fall back to the list row.
    }
    if (!mounted) return;
    final l10n = AppLocalizations.of(context);
    showSelfServiceSheet(
      context,
      title: l10n.overtimeDetailTitle('${detail['id'] ?? id}'),
      builder: (ctx) => Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              StatusChip(status: firstValue(detail, const ['status'])),
              const SizedBox(width: 8),
              Text(
                _date(detail),
                style: const TextStyle(
                    fontSize: 12, color: AppTheme.textSecondaryLight),
              ),
            ],
          ),
          const SizedBox(height: 12),
          DetailRow(
              label: l10n.hoursLabel, value: firstValue(detail, const ['hours'])),
          DetailRow(
              label: l10n.dateLabel,
              value: formatDay(detail['overtime_date'] ?? detail['date'])),
          DetailRow(
              label: l10n.reasonLabel, value: firstValue(detail, const ['reason'])),
          DetailRow(
              label: l10n.approvedByLabel,
              value: firstValue(detail, const ['approver_name', 'approved_by_name'])),
          DetailRow(
              label: l10n.approvedOnLabel,
              value: formatDateTime(detail['approved_at'])),
          DetailRow(
              label: l10n.remarksLabel,
              value: firstValue(detail, const ['remarks', 'rejection_reason'])),
        ],
      ),
    );
  }

  Future<void> _openApplySheet() async {
    DateTime date = DateTime.now();
    final hoursCtrl = TextEditingController();
    final reasonCtrl = TextEditingController();
    final formKey = GlobalKey<FormState>();
    bool submitting = false;
    final maxHours =
        double.tryParse('${_policy['max_hours_per_day'] ?? ''}') ?? 4;

    final l10n = AppLocalizations.of(context);
    await showSelfServiceSheet(
      context,
      title: l10n.requestOvertime,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          Future<void> pickDate() async {
            final picked = await showDatePicker(
              context: ctx,
              initialDate: date,
              firstDate: DateTime.now().subtract(const Duration(days: 30)),
              lastDate: DateTime.now().add(const Duration(days: 30)),
            );
            if (picked != null) setSheetState(() => date = picked);
          }

          Future<void> submit() async {
            if (!(formKey.currentState?.validate() ?? false)) return;
            setSheetState(() => submitting = true);
            final messenger = ScaffoldMessenger.of(context);
            final navigator = Navigator.of(ctx);
            try {
              final res = await _api.post(
                AppConstants.overtimeApplyEndpoint,
                data: {
                  'overtime_date': DateFormat('yyyy-MM-dd').format(date),
                  'hours': double.tryParse(hoursCtrl.text.trim()) ?? 0,
                  'reason': reasonCtrl.text.trim(),
                },
              );
              if (!mounted) return;
              if (res['success'] == true) {
                navigator.pop();
                messenger.showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.current.overtimeRequestSubmitted),
                    backgroundColor: AppTheme.successColor,
                  ),
                );
                _load();
              } else {
                setSheetState(() => submitting = false);
                messenger.showSnackBar(
                  SnackBar(
                    content: Text(
                      '${res['message'] ?? res['error'] ?? AppLocalizations.current.couldNotSubmitRequest}',
                    ),
                    backgroundColor: AppTheme.errorColor,
                  ),
                );
              }
            } catch (e) {
              if (!mounted) return;
              setSheetState(() => submitting = false);
              messenger.showSnackBar(
                SnackBar(
                  content: Text(AppLocalizations.current.couldNotSubmit('$e')),
                  backgroundColor: AppTheme.errorColor,
                ),
              );
            }
          }

          return Form(
            key: formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                InkWell(
                  onTap: pickDate,
                  child: InputDecorator(
                    decoration: selfServiceFieldDecoration(l10n.overtimeDateLabel),
                    child: Text(DateFormat('d MMM yyyy').format(date)),
                  ),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: hoursCtrl,
                  keyboardType:
                      const TextInputType.numberWithOptions(decimal: true),
                  decoration: selfServiceFieldDecoration(
                      l10n.overtimeHoursMaxLabel('$maxHours')),
                  validator: (v) {
                    final n = double.tryParse(v ?? '');
                    if (n == null || n <= 0) return l10n.enterValidHours;
                    if (n > maxHours) return l10n.policyAllowsUpToHours('$maxHours');
                    return null;
                  },
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: reasonCtrl,
                  maxLines: 3,
                  decoration: selfServiceFieldDecoration(l10n.reasonRequiredLabel),
                  validator: (v) => (v == null || v.trim().isEmpty)
                      ? l10n.reasonIsRequired
                      : null,
                ),
                const SizedBox(height: 16),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: submitting ? null : submit,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppTheme.primaryColor,
                      foregroundColor: Colors.white,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                    child: submitting
                        ? const SizedBox(
                            height: 18,
                            width: 18,
                            child: CircularProgressIndicator(
                                strokeWidth: 2, color: Colors.white),
                          )
                        : Text(AppLocalizations.current.submitRequest),
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    if (_loading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.primaryColor),
      );
    }
    if (_error != null) {
      return SelfServiceErrorView(message: _error!, onRetry: _load);
    }
    final weekdayMult = _policy['weekday_multiplier'];
    final weekendMult = _policy['weekend_multiplier'];
    final maxMonth = _policy['max_hours_per_month'];
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          if (_policy.isNotEmpty)
            SelfServiceCard(
              child: Row(
                children: [
                  const Icon(Icons.policy_outlined,
                      size: 18, color: AppTheme.infoColor),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      [
                        if (weekdayMult != null) l10n.weekdayMultiplierLabel('$weekdayMult'),
                        if (weekendMult != null) l10n.weekendMultiplierLabel('$weekendMult'),
                        if (maxMonth != null) l10n.maxHoursPerMonthLabel('$maxMonth'),
                      ].join(' • '),
                      style: const TextStyle(
                          fontSize: 11.5, color: AppTheme.textSecondaryLight),
                    ),
                  ),
                ],
              ),
            ),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: _openApplySheet,
              icon: const Icon(Icons.add_circle_outline, size: 18),
              label: Text(AppLocalizations.current.requestOvertime),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
            ),
          ),
          const SizedBox(height: 16),
          Text(
            l10n.myOvertimeRequestsTitle,
            style: const TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: AppTheme.textPrimaryLight,
            ),
          ),
          const SizedBox(height: 8),
          if (_requests.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Text(
                l10n.noOvertimeRequestsYet,
                style: const TextStyle(color: AppTheme.textSecondaryLight),
              ),
            )
          else
            ..._requests.map(
              (r) => SelfServiceCard(
                onTap: () => _openDetail(r),
                child: Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        color: AppTheme.warningColor.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(Icons.more_time_outlined,
                          color: AppTheme.warningColor, size: 20),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            '${firstValue(r, const ['hours'], fallback: '0')} hours',
                            style: const TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w700,
                              color: AppTheme.textPrimaryLight,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            _date(r),
                            style: const TextStyle(
                              fontSize: 11,
                              color: AppTheme.textSecondaryLight,
                            ),
                          ),
                        ],
                      ),
                    ),
                    StatusChip(status: firstValue(r, const ['status'])),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}
