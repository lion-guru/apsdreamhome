import 'package:flutter/material.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import 'self_service_common.dart';
import '../../../../core/localization/app_localizations.dart';

/// Assigned company assets and issue reporting.
/// APIs: GET /self-service/assets, POST /self-service/assets/report-issue.
class EmployeeAssetsPage extends StatefulWidget {
  const EmployeeAssetsPage({super.key, this.api});

  final SelfServiceApi? api;

  @override
  State<EmployeeAssetsPage> createState() => _EmployeeAssetsPageState();
}

class _EmployeeAssetsPageState extends State<EmployeeAssetsPage> {
  late final SelfServiceApi _api = widget.api ?? SelfServiceApi();
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _assets = [];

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
      final res = await _api.get(AppConstants.assetsEndpoint);
      if (!mounted) return;
      setState(() {
        _assets = asMapList(res['data'] ?? res);
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Could not load assets. Please retry.';
        _loading = false;
      });
    }
  }

  String _assetName(Map<String, dynamic> a) => firstValue(
        a,
        const ['asset_name', 'name', 'asset_type', 'category'],
        fallback: 'Asset',
      );

  Future<void> _reportIssue(Map<String, dynamic> asset) async {
    final assetId = int.tryParse('${asset['id'] ?? ''}');
    if (assetId == null) return;
    final issueCtrl = TextEditingController();
    final formKey = GlobalKey<FormState>();
    bool submitting = false;
    final l10n = AppLocalizations.of(context);

    await showSelfServiceSheet(
      context,
      title: l10n.reportIssueForAsset(_assetName(asset)),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          Future<void> submit() async {
            if (!(formKey.currentState?.validate() ?? false)) return;
            setSheetState(() => submitting = true);
            final messenger = ScaffoldMessenger.of(context);
            final navigator = Navigator.of(ctx);
            try {
              final res = await _api.post(
                AppConstants.assetsReportIssueEndpoint,
                data: {
                  'asset_id': assetId,
                  'issue': issueCtrl.text.trim(),
                },
              );
              if (!mounted) return;
              if (res['success'] == true) {
                navigator.pop();
                messenger.showSnackBar(
                  SnackBar(
                    content: Text('${res['message'] ?? l10n.issueReportedMessage}'),
                    backgroundColor: AppTheme.successColor,
                  ),
                );
                _load();
              } else {
                setSheetState(() => submitting = false);
                messenger.showSnackBar(
                  SnackBar(
                    content: Text(
                      '${res['message'] ?? res['error'] ?? l10n.couldNotReportIssueFallback}',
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
                  content: Text(AppLocalizations.of(context).couldNotReportIssue('$e')),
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
                DetailRow(
                    label: l10n.assetTagLabel,
                    value: firstValue(asset, const ['asset_tag'])),
                DetailRow(
                    label: l10n.assignedOnLabel,
                    value: formatDay(asset['assigned_date'])),
                const SizedBox(height: 8),
                TextFormField(
                  controller: issueCtrl,
                  maxLines: 3,
                  decoration: selfServiceFieldDecoration(
                      l10n.whatIsWrongWithItLabel),
                  validator: (v) => (v == null || v.trim().isEmpty)
                      ? l10n.describeTheIssueValidation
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
                        : Text(AppLocalizations.current.reportIssue),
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
    if (_assets.isEmpty) {
      return refreshableEmptyState(
        onRefresh: _load,
        icon: Icons.devices_other_outlined,
        title: AppLocalizations.current.noAssetsAssignedTitle,
        message:
            AppLocalizations.current.noAssetsAssignedMessage,
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: _assets.length,
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (context, index) {
          final asset = _assets[index];
          return SelfServiceCard(
            margin: EdgeInsets.zero,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        color: AppTheme.infoColor.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(Icons.devices_other_outlined,
                          color: AppTheme.infoColor, size: 20),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            _assetName(asset),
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
                            [
                              firstValue(asset, const ['asset_tag']),
                              firstValue(asset, const ['brand']),
                              firstValue(asset, const ['model']),
                            ].where((e) => e.isNotEmpty).join(' · '),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 11,
                              color: AppTheme.textSecondaryLight,
                            ),
                          ),
                        ],
                      ),
                    ),
                    StatusChip(status: firstValue(asset, const ['status'])),
                  ],
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        'Assigned ${formatDay(asset['assigned_date'])}',
                        style: const TextStyle(
                          fontSize: 11,
                          color: AppTheme.textSecondaryLight,
                        ),
                      ),
                    ),
                    TextButton.icon(
                      onPressed: () => _reportIssue(asset),
                      icon: const Icon(Icons.report_problem_outlined, size: 16),
                      label: Text(AppLocalizations.current.reportIssue),
                    ),
                  ],
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}
