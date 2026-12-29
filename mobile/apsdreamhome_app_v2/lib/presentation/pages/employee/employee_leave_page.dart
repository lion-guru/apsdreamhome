import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/repositories/kyc_repository_provider.dart';

/// Leave — balances, apply, and history for the signed-in employee.
/// APIs: GET self-service/leave (balances), /leave-types, /leave/history,
/// POST /leave/apply (all pre-existing backend endpoints).
class EmployeeLeavePage extends ConsumerStatefulWidget {
  const EmployeeLeavePage({super.key});

  @override
  ConsumerState<EmployeeLeavePage> createState() => _EmployeeLeavePageState();
}

class _EmployeeLeavePageState extends ConsumerState<EmployeeLeavePage> {
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _balances = [];
  List<Map<String, dynamic>> _history = [];
  List<Map<String, dynamic>> _types = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  List<Map<String, dynamic>> _asList(dynamic v) {
    if (v is List) {
      return v
          .whereType<Map<dynamic, dynamic>>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList();
    }
    if (v is Map<String, dynamic>) {
      final inner = v['data'] ?? v['balances'] ?? v['history'] ?? v['types'];
      if (inner is List) {
        return inner
            .whereType<Map<dynamic, dynamic>>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
      }
    }
    return [];
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final api = ref.read(apiServiceProvider);
      final bal = await api.getLeaveBalances();
      final hist = await api.getLeaveHistory();
      List<Map<String, dynamic>> types = [];
      try {
        final t = await api.getLeaveTypes();
        types = _asList(t['data'] ?? t);
      } catch (_) {
        types = [];
      }
      if (!mounted) return;
      setState(() {
        _balances = _asList(bal['data'] ?? bal);
        _history = _asList(hist['data'] ?? hist);
        _types = types;
        _loading = false;
      });
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = AppLocalizations.current.empLeaveLoadError;
          _loading = false;
        });
      }
    }
  }

  Color _hexColor(String? hex, Color fallback) {
    if (hex == null || hex.isEmpty) return fallback;
    final cleaned = hex.replaceAll('#', '');
    final value = int.tryParse(cleaned, radix: 16);
    if (value == null) return fallback;
    return Color(0xFF000000 | value);
  }

  double _num(dynamic v) => double.tryParse('${v ?? ''}') ?? 0;

  Future<void> _openApplySheet() async {
    final api = ref.read(apiServiceProvider);
    int? selectedType = _types.isNotEmpty
        ? int.tryParse('${_types.first['id'] ?? ''}')
        : null;
    final now = DateTime.now();
    DateTime start = now;
    DateTime end = now;
    final reasonCtrl = TextEditingController();
    final emergencyCtrl = TextEditingController();
    final formKey = GlobalKey<FormState>();
    bool submitting = false;

    String fmt(DateTime d) => DateFormat('yyyy-MM-dd').format(d);

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (sheetCtx) {
        return StatefulBuilder(
          builder: (ctx, setSheetState) {
            Future<void> pickDate(bool isStart) async {
              final picked = await showDatePicker(
                context: ctx,
                initialDate: isStart ? start : end,
                firstDate: DateTime(now.year - 1),
                lastDate: DateTime(now.year + 2),
              );
              if (picked != null) {
                setSheetState(() {
                  if (isStart) {
                    start = picked;
                    if (end.isBefore(start)) end = start;
                  } else {
                    end = picked;
                  }
                });
              }
            }

            Future<void> submit() async {
              if (!(formKey.currentState?.validate() ?? false)) return;
              if (selectedType == null) {
                ScaffoldMessenger.of(ctx).showSnackBar(
                  SnackBar(
                      content: Text(
                          AppLocalizations.current.empLeaveSelectType)),
                );
                return;
              }
              setSheetState(() => submitting = true);
              final messenger = ScaffoldMessenger.of(context);
              final navigator = Navigator.of(ctx);
              try {
                final res = await api.applyLeave(
                  leaveTypeId: selectedType!,
                  startDate: fmt(start),
                  endDate: fmt(end),
                  reason: reasonCtrl.text.trim(),
                  emergencyContact:
                      emergencyCtrl.text.trim().isEmpty
                          ? null
                          : emergencyCtrl.text.trim(),
                );
                if (!mounted) return;
                if (res['success'] == true) {
                  navigator.pop();
                  messenger.showSnackBar(
                    SnackBar(
                      content: Text(
                          AppLocalizations.current.empLeaveSubmitted),
                      backgroundColor: AppTheme.successColor,
                    ),
                  );
                  _load();
                } else {
                  setSheetState(() => submitting = false);
                  messenger.showSnackBar(
                    SnackBar(
                      content: Text(
                          '${res['error'] ?? res['message'] ?? AppLocalizations.current.empLeaveSubmitFailed}'),
                      backgroundColor: AppTheme.errorColor,
                    ),
                  );
                }
              } catch (e) {
                if (!mounted) return;
                setSheetState(() => submitting = false);
                messenger.showSnackBar(
                  SnackBar(
                    content: Text(
                        AppLocalizations.current.empLeaveSubmitFailed),
                    backgroundColor: AppTheme.errorColor,
                  ),
                );
              }
            }

            return Padding(
              padding: EdgeInsets.fromLTRB(
                20,
                20,
                20,
                MediaQuery.of(ctx).viewInsets.bottom + 20,
              ),
              child: Form(
                key: formKey,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      AppLocalizations.current.empLeaveApply,
                      style: const TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.textPrimaryLight,
                      ),
                    ),
                    const SizedBox(height: 16),
                    DropdownButtonFormField<int>(
                      initialValue: selectedType,
                      decoration: InputDecoration(
                        labelText:
                            AppLocalizations.current.empLeaveTypeLabel,
                        border: const OutlineInputBorder(),
                      ),
                      items: _types.map((t) {
                        final l = AppLocalizations.current;
                        return DropdownMenuItem<int>(
                          value: int.tryParse('${t['id'] ?? ''}'),
                          child: Text(
                              l.empLeaveTypeOption(
                                  '${t['name'] ?? l.empLeaveTypeFallback}',
                                  '${t['days_per_year'] ?? ''}')),
                        );
                      }).toList(),
                      onChanged: (v) =>
                          setSheetState(() => selectedType = v),
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: InkWell(
                            onTap: () => pickDate(true),
                            child: InputDecorator(
                              decoration: InputDecoration(
                                labelText:
                                    AppLocalizations.current.empLeaveFromDate,
                                border: const OutlineInputBorder(),
                              ),
                              child: Text(DateFormat('d MMM yyyy')
                                  .format(start)),
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: InkWell(
                            onTap: () => pickDate(false),
                            child: InputDecorator(
                              decoration: InputDecoration(
                                labelText:
                                    AppLocalizations.current.empLeaveToDate,
                                border: const OutlineInputBorder(),
                              ),
                              child: Text(
                                  DateFormat('d MMM yyyy').format(end)),
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: reasonCtrl,
                      maxLines: 3,
                      decoration: InputDecoration(
                        labelText:
                            AppLocalizations.current.assocSponsorReasonLabel,
                        border: const OutlineInputBorder(),
                      ),
                      validator: (v) =>
                          (v == null || v.trim().isEmpty)
                              ? AppLocalizations
                                  .current.empLeaveReasonRequired
                              : null,
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: emergencyCtrl,
                      keyboardType: TextInputType.phone,
                      decoration: InputDecoration(
                        labelText: AppLocalizations
                            .current.empLeaveEmergencyContact,
                        border: const OutlineInputBorder(),
                      ),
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
                            : Text(
                                AppLocalizations.current.submitApplication),
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  Widget _statusChip(String status) {
    final s = status.toLowerCase();
    final Color color;
    if (s == 'approved') {
      color = AppTheme.successColor;
    } else if (s == 'rejected' || s == 'cancelled') {
      color = AppTheme.errorColor;
    } else {
      color = const Color(0xFFB45309);
    }
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        status.isEmpty
            ? AppLocalizations.current.pendingStatus
            : statusLabel(AppLocalizations.of(context), status),
        style: TextStyle(
            fontSize: 10, fontWeight: FontWeight.w700, color: color),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context);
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
            ElevatedButton(onPressed: _load, child: Text(l.retry)),
          ],
        ),
      );
    }
    final year = DateTime.now().year;
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  l.empLeaveBalances,
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textPrimaryLight,
                  ),
                ),
              ),
              Text(
                '$year',
                style: const TextStyle(
                    fontSize: 13, color: AppTheme.textSecondaryLight),
              ),
            ],
          ),
          const SizedBox(height: 10),
          if (_balances.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Text(
                l.empLeaveNoBalances,
                style: const TextStyle(color: AppTheme.textSecondaryLight),
              ),
            )
          else
            Wrap(
              spacing: 10,
              runSpacing: 10,
              children: _balances.map((b) {
                final allocated = _num(b['allocated_days']);
                final remaining = _num(b['remaining_days']);
                final color = _hexColor(
                    b['color']?.toString(), AppTheme.primaryColor);
                return SizedBox(
                  width: (MediaQuery.of(context).size.width - 52) / 2,
                  child: Container(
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
                            Container(
                              width: 10,
                              height: 10,
                              decoration: BoxDecoration(
                                  color: color, shape: BoxShape.circle),
                            ),
                            const SizedBox(width: 6),
                            Expanded(
                              child: Text(
                                (b['leave_type_name'] ??
                                        l.empLeaveTypeFallback)
                                    .toString(),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w600,
                                  color: AppTheme.textPrimaryLight,
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 8),
                        Text(
                          l.empLeaveDaysCount(
                              '${remaining % 1 == 0 ? remaining.toInt() : remaining}'),
                          style: const TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.w800,
                            color: AppTheme.textPrimaryLight,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          l.empLeaveOfAllocated(
                              '${allocated % 1 == 0 ? allocated.toInt() : allocated}'),
                          style: const TextStyle(
                              fontSize: 11,
                              color: AppTheme.textSecondaryLight),
                        ),
                        const SizedBox(height: 8),
                        LinearProgressIndicator(
                          value: allocated > 0
                              ? (remaining / allocated).clamp(0, 1)
                              : 0,
                          backgroundColor:
                              Colors.black.withValues(alpha: 0.08),
                          valueColor:
                              AlwaysStoppedAnimation<Color>(color),
                          minHeight: 6,
                        ),
                      ],
                    ),
                  ),
                );
              }).toList(),
            ),
          const SizedBox(height: 16),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: _openApplySheet,
              icon: const Icon(Icons.event_available_outlined, size: 18),
              label: Text(l.empLeaveApply),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
            ),
          ),
          const SizedBox(height: 20),
          Text(
            l.empLeaveHistoryTitle,
            style: const TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w700,
              color: AppTheme.textPrimaryLight,
            ),
          ),
          const SizedBox(height: 10),
          if (_history.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Text(
                l.empLeaveNoHistory,
                style: const TextStyle(color: AppTheme.textSecondaryLight),
              ),
            )
          else
            ..._history.map((h) {
              final from = h['start_date']?.toString() ?? '';
              final to = h['end_date']?.toString() ?? '';
              return Container(
                margin: const EdgeInsets.only(bottom: 10),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFE8DFD0)),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            (h['leave_type_name'] ?? l.empLeaveTypeFallback)
                                .toString(),
                            style: const TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w700,
                              color: AppTheme.textPrimaryLight,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            '$from${to.isNotEmpty && to != from ? ' → $to' : ''}',
                            style: const TextStyle(
                                fontSize: 12,
                                color: AppTheme.textSecondaryLight),
                          ),
                          if ((h['reason']?.toString() ?? '').isNotEmpty)
                            Padding(
                              padding: const EdgeInsets.only(top: 2),
                              child: Text(
                                h['reason'].toString(),
                                maxLines: 2,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                    fontSize: 12,
                                    color: AppTheme.textSecondaryLight),
                              ),
                            ),
                        ],
                      ),
                    ),
                    _statusChip((h['status'] ?? '').toString()),
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }
}

