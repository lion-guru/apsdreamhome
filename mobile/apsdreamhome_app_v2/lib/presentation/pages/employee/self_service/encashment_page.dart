import 'package:flutter/material.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import 'self_service_common.dart';
import '../../../../core/localization/app_localizations.dart';

/// Leave encashment policy and requests.
/// APIs: GET /self-service/encashment, POST /self-service/encashment/apply.
class EmployeeEncashmentPage extends StatefulWidget {
  const EmployeeEncashmentPage({super.key, this.api});

  final SelfServiceApi? api;

  @override
  State<EmployeeEncashmentPage> createState() => _EmployeeEncashmentPageState();
}

class _EmployeeEncashmentPageState extends State<EmployeeEncashmentPage> {
  late final SelfServiceApi _api = widget.api ?? SelfServiceApi();
  bool _loading = true;
  String? _error;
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
      final res = await _api.get(AppConstants.encashmentEndpoint);
      if (!mounted) return;
      setState(() {
        _policy = asMap(res['data']);
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Could not load encashment details. Please retry.';
        _loading = false;
      });
    }
  }

  List<Map<String, dynamic>> get _balances => asMapList(_policy['balances']);

  bool get _eligible => isTruthy(_policy['eligible']);

  Future<void> _openApplySheet() async {
    final balances = _balances;
    if (balances.isEmpty) {
      showSelfServiceSnack(
        context,
        'No encashable leave balance is available.',
        success: false,
      );
      return;
    }
    int? leaveTypeId = int.tryParse('${balances.first['leave_type_id'] ?? ''}');
    final daysCtrl = TextEditingController();
    final formKey = GlobalKey<FormState>();
    bool submitting = false;
    final maxDays =
        double.tryParse('${_policy['max_encashable_per_request'] ?? ''}') ?? 15;

    final l10n = AppLocalizations.of(context);
    await showSelfServiceSheet(
      context,
      title: l10n.encashLeave,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          Future<void> submit() async {
            if (!(formKey.currentState?.validate() ?? false)) return;
            if (leaveTypeId == null) return;
            setSheetState(() => submitting = true);
            final messenger = ScaffoldMessenger.of(context);
            final navigator = Navigator.of(ctx);
            try {
              final res = await _api.post(
                AppConstants.encashmentApplyEndpoint,
                data: {
                  'leave_type_id': leaveTypeId,
                  'days': int.tryParse(daysCtrl.text.trim()) ?? 0,
                },
              );
              if (!mounted) return;
              if (res['success'] == true) {
                navigator.pop();
                messenger.showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.current.encashmentRequestSubmitted),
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
                DropdownButtonFormField<int>(
                  initialValue: leaveTypeId,
                  decoration: selfServiceFieldDecoration(l10n.leaveTypeLabel),
                  items: balances.map((b) {
                    return DropdownMenuItem<int>(
                      value: int.tryParse('${b['leave_type_id'] ?? ''}'),
                      child: Text(
                        '${b['leave_type_name'] ?? l10n.leaveFallbackLabel} (${l10n.daysCount('${b['remaining_days'] ?? 0}')})',
                      ),
                    );
                  }).toList(),
                  onChanged: (v) => setSheetState(() => leaveTypeId = v),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: daysCtrl,
                  keyboardType: TextInputType.number,
                  decoration:
                      selfServiceFieldDecoration(l10n.daysToEncashMaxLabel('$maxDays')),
                  validator: (v) {
                    final n = int.tryParse(v ?? '');
                    if (n == null || n <= 0) return l10n.enterValidDays;
                    if (n > maxDays) return l10n.maxDaysPerRequestLabel('$maxDays');
                    return null;
                  },
                ),
                const SizedBox(height: 8),
                Text(
                  l10n.hrVerifiesEncashmentNote,
                  style: const TextStyle(
                      fontSize: 11, color: AppTheme.textSecondaryLight),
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
                        : Text(AppLocalizations.current.submitEncashment),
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
    final balances = _balances;
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          SelfServiceCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Icon(
                      _eligible
                          ? Icons.verified_outlined
                          : Icons.info_outline,
                      size: 20,
                      color: _eligible
                          ? AppTheme.successColor
                          : AppTheme.warningColor,
                    ),
                    const SizedBox(width: 8),
                    Text(
                      _eligible
                          ? l10n.eligibleForEncashment
                          : l10n.notEligibleRightNow,
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.textPrimaryLight,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Text(
                  '${_policy['message'] ?? ''}'.trim().isNotEmpty
                      ? '${_policy['message']}'
                      : l10n.encashPolicySummary(
                          '${_policy['total_encashable_days'] ?? 0}',
                          '${_policy['max_encashable_per_request'] ?? '-'}',
                          '${_policy['min_balance_to_keep'] ?? 0}',
                        ),
                  style: const TextStyle(
                      fontSize: 12, color: AppTheme.textSecondaryLight),
                ),
              ],
            ),
          ),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: _eligible && balances.isNotEmpty ? _openApplySheet : null,
              icon: const Icon(Icons.paid_outlined, size: 18),
              label: Text(AppLocalizations.current.encashLeave),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
            ),
          ),
          const SizedBox(height: 16),
          Text(
            l10n.encashableBalancesTitle,
            style: const TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: AppTheme.textPrimaryLight,
            ),
          ),
          const SizedBox(height: 8),
          if (balances.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Text(
                l10n.noEncashableLeaveTypes,
                style: const TextStyle(color: AppTheme.textSecondaryLight),
              ),
            )
          else
            ...balances.map(
              (b) => SelfServiceCard(
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        '${b['leave_type_name'] ?? b['leave_type_code'] ?? l10n.leaveFallbackLabel}',
                        style: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.textPrimaryLight,
                        ),
                      ),
                    ),
                    Text(
                      l10n.daysCount('${b['remaining_days'] ?? 0}'),
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.primaryColor,
                      ),
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}
