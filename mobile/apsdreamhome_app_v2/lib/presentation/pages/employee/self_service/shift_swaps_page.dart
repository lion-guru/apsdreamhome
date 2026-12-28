import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import 'self_service_common.dart';
import '../../../../core/localization/app_localizations.dart';

/// Shift swap requests: list, request, and respond as the target employee.
/// APIs: GET /self-service/shift-swaps, GET /self-service/shift-swaps/{id},
/// POST /self-service/shift-swaps/request,
/// POST /self-service/shift-swaps/{id}/respond.
class EmployeeShiftSwapsPage extends StatefulWidget {
  const EmployeeShiftSwapsPage({super.key, this.api});

  final SelfServiceApi? api;

  @override
  State<EmployeeShiftSwapsPage> createState() => _EmployeeShiftSwapsPageState();
}

class _EmployeeShiftSwapsPageState extends State<EmployeeShiftSwapsPage> {
  late final SelfServiceApi _api = widget.api ?? SelfServiceApi();
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _swaps = [];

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
      final res = await _api.get(AppConstants.shiftSwapsEndpoint);
      if (!mounted) return;
      setState(() {
        _swaps = asMapList(res['data'] ?? res);
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Could not load shift swaps. Please retry.';
        _loading = false;
      });
    }
  }

  Future<void> _openDetail(Map<String, dynamic> item) async {
    final id = int.tryParse('${item['id'] ?? ''}');
    if (id == null) return;
    Map<String, dynamic> detail = item;
    try {
      final res = await _api.get('${AppConstants.shiftSwapsEndpoint}/$id');
      final data = asMap(res['data']);
      if (data.isNotEmpty) detail = data;
    } catch (_) {
      // Detail unavailable: show the list row instead.
    }
    if (!mounted) return;
    final status = firstValue(detail, const ['status']);
    final isTarget = '${item['role'] ?? ''}' == 'target' &&
        status.toLowerCase() == 'pending';

    final l10n = AppLocalizations.of(context);
    showSelfServiceSheet(
      context,
      title: l10n.shiftSwapDetailTitle('${detail['id'] ?? id}'),
      builder: (ctx) => Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              StatusChip(status: status),
              const SizedBox(width: 8),
              Text(
                formatDay(detail['swap_date']),
                style: const TextStyle(
                    fontSize: 12, color: AppTheme.textSecondaryLight),
              ),
            ],
          ),
          const SizedBox(height: 12),
          DetailRow(
              label: l10n.requesterLabel,
              value: firstValue(detail, const ['requester_name'])),
          DetailRow(
              label: l10n.targetLabel,
              value: firstValue(detail, const ['target_name'])),
          DetailRow(
              label: l10n.myShiftLabel,
              value: _shiftLine(detail['requester_shift_start'],
                  detail['requester_shift_end'])),
          DetailRow(
              label: l10n.theirShiftLabel,
              value: _shiftLine(detail['target_shift_start'],
                  detail['target_shift_end'])),
          DetailRow(
              label: l10n.reasonLabel, value: firstValue(detail, const ['reason'])),
          DetailRow(
              label: l10n.requestedOnLabel,
              value: formatDateTime(detail['requested_at'])),
          DetailRow(
              label: l10n.rejectionReasonLabel,
              value: firstValue(detail, const ['rejection_reason'])),
          if (isTarget) ...[
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    onPressed: () => _respond(ctx, id, 'reject'),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppTheme.errorColor,
                      side: const BorderSide(color: AppTheme.errorColor),
                    ),
                    child: Text(AppLocalizations.current.rejectAction),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: ElevatedButton(
                    onPressed: () => _respond(ctx, id, 'accept'),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppTheme.successColor,
                      foregroundColor: Colors.white,
                    ),
                    child: Text(AppLocalizations.current.acceptAction),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  String _shiftLine(dynamic start, dynamic end) {
    final s = '${start ?? ''}'.trim();
    final e = '${end ?? ''}'.trim();
    if (s.isEmpty && e.isEmpty) return '';
    return '$s – $e';
  }

  Future<void> _respond(BuildContext sheetCtx, int id, String action) async {
    final messenger = ScaffoldMessenger.of(context);
    final navigator = Navigator.of(sheetCtx);
    final ok = await confirmSelfServiceAction(
      context,
      title: action == 'accept' ? AppLocalizations.current.acceptSwapTitle : AppLocalizations.current.rejectSwapTitle,
      message: action == 'accept'
          ? AppLocalizations.current.acceptSwapMessage
          : AppLocalizations.current.rejectSwapMessage,
      confirmLabel: action == 'accept' ? AppLocalizations.current.acceptAction : AppLocalizations.current.rejectAction,
    );
    if (!ok || !mounted) return;
    try {
      final res = await _api.post(
        '${AppConstants.shiftSwapsEndpoint}/$id/respond',
        data: {'id': id, 'action': action},
      );
      if (!mounted) return;
      if (res['success'] == true) {
        navigator.pop();
        messenger.showSnackBar(
          SnackBar(
            content: Text('${res['message'] ?? AppLocalizations.current.responseRecorded}'),
            backgroundColor: AppTheme.successColor,
          ),
        );
        _load();
      } else {
        messenger.showSnackBar(
          SnackBar(
            content: Text('${res['message'] ?? res['error'] ?? AppLocalizations.current.couldNotRespond('')}'),
            backgroundColor: AppTheme.errorColor,
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      messenger.showSnackBar(
        SnackBar(
          content: Text(AppLocalizations.current.couldNotRespond('$e')),
          backgroundColor: AppTheme.errorColor,
        ),
      );
    }
  }

  Future<void> _openRequestSheet() async {
    final targetCtrl = TextEditingController();
    final reasonCtrl = TextEditingController();
    DateTime swapDate = DateTime.now().add(const Duration(days: 1));
    final formKey = GlobalKey<FormState>();
    bool submitting = false;

    await showSelfServiceSheet(
      context,
      title: AppLocalizations.current.requestShiftSwap,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          Future<void> pickDate() async {
            final picked = await showDatePicker(
              context: ctx,
              initialDate: swapDate,
              firstDate: DateTime.now(),
              lastDate: DateTime.now().add(const Duration(days: 60)),
            );
            if (picked != null) setSheetState(() => swapDate = picked);
          }

          Future<void> submit() async {
            if (!(formKey.currentState?.validate() ?? false)) return;
            setSheetState(() => submitting = true);
            final messenger = ScaffoldMessenger.of(context);
            final navigator = Navigator.of(ctx);
            try {
              final res = await _api.post(
                '${AppConstants.shiftSwapsEndpoint}/request',
                data: {
                  'target_id': int.tryParse(targetCtrl.text.trim()) ?? 0,
                  'swap_date': DateFormat('yyyy-MM-dd').format(swapDate),
                  'reason': reasonCtrl.text.trim(),
                },
              );
              if (!mounted) return;
              if (res['success'] == true) {
                navigator.pop();
                messenger.showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.current.shiftSwapRequested),
                    backgroundColor: AppTheme.successColor,
                  ),
                );
                _load();
              } else {
                setSheetState(() => submitting = false);
                messenger.showSnackBar(
                  SnackBar(
                    content: Text(
                      '${res['message'] ?? res['error'] ?? AppLocalizations.current.couldNotRequestSwapFallback}',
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
                  content: Text(AppLocalizations.current.couldNotRequestSwap('$e')),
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
                TextFormField(
                  controller: targetCtrl,
                  keyboardType: TextInputType.number,
                  decoration: selfServiceFieldDecoration(
                      AppLocalizations.current.colleagueEmployeeIdLabel),
                  validator: (v) {
                    final n = int.tryParse(v ?? '');
                    return (n == null || n <= 0)
                        ? AppLocalizations.current.enterValidEmployeeId
                        : null;
                  },
                ),
                const SizedBox(height: 6),
                Text(
                  AppLocalizations.current.shiftSwapHint,
                  style: const TextStyle(
                      fontSize: 11, color: AppTheme.textSecondaryLight),
                ),
                const SizedBox(height: 12),
                InkWell(
                  onTap: pickDate,
                  child: InputDecorator(
                    decoration: selfServiceFieldDecoration(AppLocalizations.current.swapDateLabel),
                    child: Text(DateFormat('d MMM yyyy').format(swapDate)),
                  ),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: reasonCtrl,
                  maxLines: 3,
                  decoration: selfServiceFieldDecoration(AppLocalizations.current.reasonLabel),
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
                        : Text(AppLocalizations.current.sendRequestLabel),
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
    if (_loading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.primaryColor),
      );
    }
    if (_error != null) {
      return SelfServiceErrorView(message: _error!, onRetry: _load);
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: _openRequestSheet,
              icon: const Icon(Icons.swap_horiz, size: 18),
              label: Text(AppLocalizations.current.requestShiftSwap),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
            ),
          ),
          const SizedBox(height: 16),
          if (_swaps.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Text(
                AppLocalizations.of(context).noShiftSwapRequestsYet,
                style: const TextStyle(color: AppTheme.textSecondaryLight),
              ),
            )
          else
            ..._swaps.map((s) {
              final role = '${s['role'] ?? ''}';
              return SelfServiceCard(
                onTap: () => _openDetail(s),
                child: Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        color: AppTheme.infoColor.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(Icons.swap_horiz,
                          color: AppTheme.infoColor, size: 20),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            '${firstValue(s, const ['requester_name'], fallback: AppLocalizations.of(context).employeeFallbackLabel)} → '
                            '${firstValue(s, const ['target_name'], fallback: AppLocalizations.of(context).employeeFallbackLabel)}',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w700,
                              color: AppTheme.textPrimaryLight,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                                                        '${formatDay(s['swap_date'])}'
                            '${role.isEmpty ? '' : ' • ${AppLocalizations.of(context).youAreTheRoleLabel(role)}'}',
                            style: const TextStyle(
                              fontSize: 11,
                              color: AppTheme.textSecondaryLight,
                            ),
                          ),
                        ],
                      ),
                    ),
                    StatusChip(status: firstValue(s, const ['status'])),
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }
}
