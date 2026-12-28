import 'package:flutter/material.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import 'self_service_common.dart';
import '../../../../core/localization/app_localizations.dart';

/// Employee grievances: list, create, detail, comment and close with rating.
/// APIs: GET /self-service/grievances, POST /self-service/grievances/create,
/// GET /self-service/grievances/{id}, POST /self-service/grievances/{id}/comment,
/// POST /self-service/grievances/{id}/close.
class EmployeeGrievancesPage extends StatefulWidget {
  const EmployeeGrievancesPage({super.key, this.api});

  final SelfServiceApi? api;

  @override
  State<EmployeeGrievancesPage> createState() => _EmployeeGrievancesPageState();
}

class _EmployeeGrievancesPageState extends State<EmployeeGrievancesPage> {
  late final SelfServiceApi _api = widget.api ?? SelfServiceApi();
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _items = [];

  static const _categories = <String, String>{
    'harassment': 'Harassment',
    'discrimination': 'Discrimination',
    'workplace_safety': 'Workplace safety',
    'payroll': 'Payroll',
    'leave': 'Leave',
    'manager': 'Manager',
    'colleague': 'Colleague',
    'policy': 'Policy',
    'facilities': 'Facilities',
    'other': 'Other',
  };

  static const _priorities = ['low', 'normal', 'high', 'urgent', 'critical'];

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
      final res = await _api.get(AppConstants.grievancesEndpoint);
      if (!mounted) return;
      setState(() {
        _items = asMapList(res['data'] ?? res);
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Could not load grievances. Please retry.';
        _loading = false;
      });
    }
  }

  Future<void> _openDetail(Map<String, dynamic> item) async {
    final id = int.tryParse('${item['id'] ?? ''}');
    if (id == null) return;
    Map<String, dynamic> detail = item;
    try {
      final res = await _api.get('${AppConstants.grievancesEndpoint}/$id');
      final data = asMap(res['data']);
      if (data.isNotEmpty) detail = data;
    } catch (_) {
      // Detail unavailable: fall back to the list row.
    }
    if (!mounted) return;
    final status = firstValue(detail, const ['status']);
    final isClosed = const {'closed', 'resolved', 'rejected'}
        .contains(status.toLowerCase());
    final commentCtrl = TextEditingController();

    await showSelfServiceSheet(
      context,
      title: firstValue(detail, const ['grievance_number'],
          fallback: 'Grievance #$id'),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          bool busy = false;

          Future<void> addComment() async {
            final comment = commentCtrl.text.trim();
            if (comment.isEmpty || busy) return;
            setSheetState(() => busy = true);
            final messenger = ScaffoldMessenger.of(context);
            final navigator = Navigator.of(ctx);
            try {
              await _api.post(
                '${AppConstants.grievancesEndpoint}/$id/comment',
                data: {'grievance_id': id, 'comment': comment},
              );
              if (!mounted) return;
              navigator.pop();
              messenger.showSnackBar(
                SnackBar(
                  content: Text(AppLocalizations.current.commentAdded),
                  backgroundColor: AppTheme.successColor,
                ),
              );
              _load();
            } catch (e) {
              if (!mounted) return;
              setSheetState(() => busy = false);
              messenger.showSnackBar(
                SnackBar(
                  content: Text(AppLocalizations.current.couldNotAddComment('$e')),
                  backgroundColor: AppTheme.errorColor,
                ),
              );
            }
          }

          Future<void> closeWithRating() async {
            final navigator = Navigator.of(ctx);
            final messenger = ScaffoldMessenger.of(context);
            final result = await _ratingDialog(ctx);
            if (result == null || !mounted) return;
            setSheetState(() => busy = true);
            try {
              await _api.post(
                '${AppConstants.grievancesEndpoint}/$id/close',
                data: {
                  'id': id,
                  'rating': result.rating,
                  'feedback': result.feedback,
                },
              );
              if (!mounted) return;
              navigator.pop();
              messenger.showSnackBar(
                SnackBar(
                  content: Text(AppLocalizations.current.grievanceClosed),
                  backgroundColor: AppTheme.successColor,
                ),
              );
              _load();
            } catch (e) {
              if (!mounted) return;
              setSheetState(() => busy = false);
              messenger.showSnackBar(
                SnackBar(
                  content: Text(AppLocalizations.current.couldNotCloseGrievance('$e')),
                  backgroundColor: AppTheme.errorColor,
                ),
              );
            }
          }

          return Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  StatusChip(status: status),
                  const SizedBox(width: 8),
                  Text(
                    titleCase(firstValue(detail, const ['category'])),
                    style: const TextStyle(
                        fontSize: 12, color: AppTheme.textSecondaryLight),
                  ),
                  const Spacer(),
                  Text(
                    formatDay(detail['created_at']),
                    style: const TextStyle(
                        fontSize: 11, color: AppTheme.textSecondaryLight),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Text(
                firstValue(detail, const ['subject'], fallback: AppLocalizations.of(context).grievanceFallbackLabel),
                style: const TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.textPrimaryLight,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                firstValue(detail, const ['description']),
                style: const TextStyle(
                    fontSize: 12.5, color: AppTheme.textPrimaryLight),
              ),
              const SizedBox(height: 12),
              DetailRow(
                  label: AppLocalizations.of(context).priorityLabel,
                  value: titleCase(firstValue(detail, const ['priority']))),
              DetailRow(
                  label: AppLocalizations.of(context).assignedToDeskLabel,
                  value: firstValue(detail, const ['assignee_name'])),
              DetailRow(
                  label: AppLocalizations.of(context).resolvedOnLabel,
                  value: formatDateTime(
                      detail['resolved_at'] ?? detail['closed_at'])),
              DetailRow(
                  label: AppLocalizations.of(context).resolutionLabel,
                  value: firstValue(detail, const ['resolution_notes'])),
              if (!isClosed) ...[
                const SizedBox(height: 10),
                TextField(
                  controller: commentCtrl,
                  maxLines: 3,
                  minLines: 1,
                  decoration:
                      selfServiceFieldDecoration(AppLocalizations.of(context).addCommentOrUpdateHint),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: busy ? null : closeWithRating,
                        style: OutlinedButton.styleFrom(
                          foregroundColor: AppTheme.errorColor,
                          side: const BorderSide(color: AppTheme.errorColor),
                        ),
                        child: Text(AppLocalizations.current.closeAndRate),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: ElevatedButton(
                        onPressed: busy ? null : addComment,
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppTheme.primaryColor,
                          foregroundColor: Colors.white,
                        ),
                        child: busy
                            ? const SizedBox(
                                height: 16,
                                width: 16,
                                child: CircularProgressIndicator(
                                    strokeWidth: 2, color: Colors.white),
                              )
                            : Text(AppLocalizations.current.addComment),
                      ),
                    ),
                  ],
                ),
              ],
            ],
          );
        },
      ),
    );
  }

  Future<({int rating, String feedback})?> _ratingDialog(
      BuildContext context) {
    int rating = 5;
    final feedbackCtrl = TextEditingController();
    return showDialog<({int rating, String feedback})>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: Text(AppLocalizations.current.closeGrievanceTitle),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'How well was your concern handled?',
                style: TextStyle(fontSize: 13),
              ),
              const SizedBox(height: 8),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: List.generate(5, (i) {
                  final star = i + 1;
                  return IconButton(
                    onPressed: () => setDialogState(() => rating = star),
                    icon: Icon(
                      star <= rating ? Icons.star : Icons.star_border,
                      color: AppTheme.warningColor,
                    ),
                  );
                }),
              ),
              TextField(
                controller: feedbackCtrl,
                maxLines: 2,
                decoration: selfServiceFieldDecoration(AppLocalizations.of(context).feedbackOptionalLabel),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(),
              child: Text(AppLocalizations.current.cancel),
            ),
            FilledButton(
              onPressed: () => Navigator.of(ctx).pop(
                (rating: rating, feedback: feedbackCtrl.text.trim()),
              ),
              child: Text(AppLocalizations.current.closeGrievanceAction),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _openCreateSheet() async {
    String category = 'other';
    String priority = 'normal';
    final subjectCtrl = TextEditingController();
    final descCtrl = TextEditingController();
    final formKey = GlobalKey<FormState>();
    bool submitting = false;

    final l10n = AppLocalizations.of(context);
    await showSelfServiceSheet(
      context,
      title: l10n.raiseGrievanceTitle,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          Future<void> submit() async {
            if (!(formKey.currentState?.validate() ?? false)) return;
            setSheetState(() => submitting = true);
            final messenger = ScaffoldMessenger.of(context);
            final navigator = Navigator.of(ctx);
            try {
              final res = await _api.post(
                '${AppConstants.grievancesEndpoint}/create',
                data: {
                  'category': category,
                  'subject': subjectCtrl.text.trim(),
                  'description': descCtrl.text.trim(),
                  'priority': priority,
                },
              );
              if (!mounted) return;
              if (res['success'] == true) {
                navigator.pop();
                messenger.showSnackBar(
                  SnackBar(
                    content: Text(
                      '${res['message'] ?? l10n.grievanceSubmittedMessage}${res['grievance_number'] != null ? ' • ${res['grievance_number']}' : ''}',
                    ),
                    backgroundColor: AppTheme.successColor,
                  ),
                );
                _load();
              } else {
                setSheetState(() => submitting = false);
                messenger.showSnackBar(
                  SnackBar(
                    content: Text(
                      '${res['message'] ?? res['error'] ?? l10n.couldNotSubmitRequest}',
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
                  content: Text(AppLocalizations.current.couldNotSubmitGrievance('$e')),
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
                DropdownButtonFormField<String>(
                  initialValue: category,
                  decoration: selfServiceFieldDecoration(l10n.categoryLabel),
                  items: _categories.entries
                      .map((e) => DropdownMenuItem(
                          value: e.key, child: Text(e.value)))
                      .toList(),
                  onChanged: (v) => setSheetState(() => category = v ?? 'other'),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: subjectCtrl,
                  decoration: selfServiceFieldDecoration(l10n.subjectRequiredLabel),
                  validator: (v) => (v == null || v.trim().isEmpty)
                      ? l10n.subjectIsRequiredValidation
                      : null,
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: descCtrl,
                  maxLines: 4,
                  decoration: selfServiceFieldDecoration(
                      l10n.whatHappenedRequiredLabel),
                  validator: (v) => (v == null || v.trim().isEmpty)
                      ? l10n.descriptionIsRequiredValidation
                      : null,
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<String>(
                  initialValue: priority,
                  decoration: selfServiceFieldDecoration(l10n.priorityLabel),
                  items: _priorities
                      .map((p) => DropdownMenuItem(
                          value: p, child: Text(titleCase(p))))
                      .toList(),
                  onChanged: (v) =>
                      setSheetState(() => priority = v ?? 'normal'),
                ),
                const SizedBox(height: 8),
                Text(
                  l10n.grievancePolicyNote,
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
                        : Text(AppLocalizations.current.submitGrievance),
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
              onPressed: _openCreateSheet,
              icon: const Icon(Icons.add_circle_outline, size: 18),
              label: Text(AppLocalizations.current.raiseGrievance),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
            ),
          ),
          const SizedBox(height: 16),
          if (_items.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Text(
                AppLocalizations.of(context).noGrievancesYetMessage,
                style: const TextStyle(color: AppTheme.textSecondaryLight),
              ),
            )
          else
            ..._items.map(
              (g) => SelfServiceCard(
                onTap: () => _openDetail(g),
                child: Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        color: AppTheme.warningColor.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(Icons.gavel_outlined,
                          color: AppTheme.warningColor, size: 20),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            firstValue(g, const ['subject'],
                                fallback: AppLocalizations.of(context).grievanceFallbackLabel),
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
                            '${firstValue(g, const ['grievance_number'])}'
                            '${'${g['grievance_number'] ?? ''}'.isEmpty ? '' : ' · '}'
                            '${titleCase(firstValue(g, const ['category']))}'
                            ' · ${formatDay(g['created_at'])}',
                            style: const TextStyle(
                              fontSize: 11,
                              color: AppTheme.textSecondaryLight,
                            ),
                          ),
                        ],
                      ),
                    ),
                    StatusChip(status: firstValue(g, const ['status'])),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}
