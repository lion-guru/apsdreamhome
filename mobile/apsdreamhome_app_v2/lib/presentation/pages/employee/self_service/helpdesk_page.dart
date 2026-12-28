import 'package:flutter/material.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import 'self_service_common.dart';
import '../../../../core/localization/app_localizations.dart';

/// Helpdesk tickets: list, create, thread detail, reply and close.
/// APIs: GET /self-service/helpdesk, POST /self-service/helpdesk/create,
/// GET /self-service/helpdesk/{id}, POST /self-service/helpdesk/{id}/reply,
/// POST /self-service/helpdesk/{id}/close.
class EmployeeHelpdeskPage extends StatefulWidget {
  const EmployeeHelpdeskPage({super.key, this.api});

  final SelfServiceApi? api;

  @override
  State<EmployeeHelpdeskPage> createState() => _EmployeeHelpdeskPageState();
}

class _EmployeeHelpdeskPageState extends State<EmployeeHelpdeskPage> {
  late final SelfServiceApi _api = widget.api ?? SelfServiceApi();
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _tickets = [];

  static const _categories = <String, String>{
    'it': 'IT / Laptop / Access',
    'hr': 'HR',
    'finance': 'Finance / Payroll',
    'facilities': 'Facilities / Office',
    'security': 'Security',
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
      final res = await _api.get(AppConstants.helpdeskEndpoint);
      if (!mounted) return;
      setState(() {
        _tickets = asMapList(res['data'] ?? res);
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Could not load helpdesk tickets. Please retry.';
        _loading = false;
      });
    }
  }

  Future<void> _openDetail(Map<String, dynamic> item) async {
    final id = int.tryParse('${item['id'] ?? ''}');
    if (id == null) return;
    Map<String, dynamic> ticket = item;
    List<Map<String, dynamic>> comments = [];
    try {
      final res = await _api.get('${AppConstants.helpdeskEndpoint}/$id');
      final data = asMap(res['data']);
      ticket = asMap(data['ticket']).isEmpty ? item : asMap(data['ticket']);
      comments = asMapList(data['comments']);
    } catch (_) {
      // Detail endpoint failed: show the list row and no thread.
    }
    if (!mounted) return;
    final status = firstValue(ticket, const ['status']);
    final isClosed =
        const {'closed', 'resolved', 'cancelled'}.contains(status.toLowerCase());
    final replyCtrl = TextEditingController();

    await showSelfServiceSheet(
      context,
      title: firstValue(ticket, const ['ticket_number'],
          fallback: 'Ticket #$id'),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          bool busy = false;

          Future<void> reply() async {
            final message = replyCtrl.text.trim();
            if (message.isEmpty || busy) return;
            setSheetState(() => busy = true);
            final messenger = ScaffoldMessenger.of(context);
            final navigator = Navigator.of(ctx);
            try {
              await _api.post(
                '${AppConstants.helpdeskEndpoint}/$id/reply',
                data: {'ticket_id': id, 'message': message},
              );
              if (!mounted) return;
              navigator.pop();
              messenger.showSnackBar(
                SnackBar(
                  content: Text(AppLocalizations.current.replySent),
                  backgroundColor: AppTheme.successColor,
                ),
              );
              _load();
            } catch (e) {
              if (!mounted) return;
              setSheetState(() => busy = false);
              messenger.showSnackBar(
                SnackBar(
                  content: Text(AppLocalizations.current.couldNotSendReply('$e')),
                  backgroundColor: AppTheme.errorColor,
                ),
              );
            }
          }

          Future<void> close() async {
            final messenger = ScaffoldMessenger.of(context);
            final navigator = Navigator.of(ctx);
            final ok = await confirmSelfServiceAction(
              context,
              title: AppLocalizations.current.closeTicketTitle,
              message: AppLocalizations.current.closeTicketMessage,
              confirmLabel: AppLocalizations.current.closeTicket,
            );
            if (!ok || !mounted) return;
            setSheetState(() => busy = true);
            try {
              await _api.post(
                '${AppConstants.helpdeskEndpoint}/$id/close',
                data: {'ticket_id': id},
              );
              if (!mounted) return;
              navigator.pop();
              messenger.showSnackBar(
                SnackBar(
                  content: Text(AppLocalizations.current.ticketClosed),
                  backgroundColor: AppTheme.successColor,
                ),
              );
              _load();
            } catch (e) {
              if (!mounted) return;
              setSheetState(() => busy = false);
              messenger.showSnackBar(
                SnackBar(
                  content: Text(AppLocalizations.current.couldNotCloseTicket('$e')),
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
                    titleCase(firstValue(ticket, const ['category'])),
                    style: const TextStyle(
                        fontSize: 12, color: AppTheme.textSecondaryLight),
                  ),
                  const Spacer(),
                  Text(
                    formatDay(ticket['created_at']),
                    style: const TextStyle(
                        fontSize: 11, color: AppTheme.textSecondaryLight),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Text(
                firstValue(ticket, const ['subject'], fallback: AppLocalizations.of(context).ticketFallbackLabel),
                style: const TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.textPrimaryLight,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                firstValue(ticket, const ['description']),
                style: const TextStyle(
                    fontSize: 12.5, color: AppTheme.textPrimaryLight),
              ),
              const SizedBox(height: 14),
              Text(
                AppLocalizations.of(context).conversationCountLabel('${comments.length}'),
                style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.textPrimaryLight,
                ),
              ),
              const SizedBox(height: 8),
              if (comments.isEmpty)
                Text(
                  AppLocalizations.of(context).noRepliesYet,
                  style: const TextStyle(
                      fontSize: 12, color: AppTheme.textSecondaryLight),
                )
              else
                ...comments.map((c) {
                  return Container(
                    margin: const EdgeInsets.only(bottom: 8),
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF7F3EC),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                firstValue(c, const ['author_name'],
                                    fallback: 'Support'),
                                style: const TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                  color: AppTheme.textPrimaryLight,
                                ),
                              ),
                            ),
                            Text(
                              formatDateTime(c['created_at']),
                              style: const TextStyle(
                                fontSize: 10,
                                color: AppTheme.textSecondaryLight,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 4),
                        Text(
                          firstValue(c, const ['comment', 'message']),
                          style: const TextStyle(fontSize: 12.5),
                        ),
                      ],
                    ),
                  );
                }),
              if (!isClosed) ...[
                const SizedBox(height: 12),
                TextField(
                  controller: replyCtrl,
                  maxLines: 3,
                  minLines: 1,
                  decoration:
                      selfServiceFieldDecoration('Reply to this ticket'),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: busy ? null : close,
                        style: OutlinedButton.styleFrom(
                          foregroundColor: AppTheme.errorColor,
                          side: const BorderSide(color: AppTheme.errorColor),
                        ),
                        child: Text(AppLocalizations.current.closeTicket),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: ElevatedButton(
                        onPressed: busy ? null : reply,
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
                            : Text(AppLocalizations.current.sendReply),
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

  Future<void> _openCreateSheet() async {
    String category = 'it';
    String priority = 'normal';
    final subjectCtrl = TextEditingController();
    final descCtrl = TextEditingController();
    final formKey = GlobalKey<FormState>();
    bool submitting = false;

    final l10n = AppLocalizations.of(context);
    await showSelfServiceSheet(
      context,
      title: l10n.newHelpdeskTicketTitle,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          Future<void> submit() async {
            if (!(formKey.currentState?.validate() ?? false)) return;
            setSheetState(() => submitting = true);
            final messenger = ScaffoldMessenger.of(context);
            final navigator = Navigator.of(ctx);
            try {
              final res = await _api.post(
                '${AppConstants.helpdeskEndpoint}/create',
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
                      '${res['message'] ?? l10n.ticketCreatedMessage}${res['ticket_number'] != null ? ' • ${res['ticket_number']}' : ''}',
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
                  content: Text(AppLocalizations.current.couldNotCreateTicket('$e')),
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
                  onChanged: (v) => setSheetState(() => category = v ?? 'it'),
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
                  decoration: selfServiceFieldDecoration(l10n.descriptionRequiredLabel),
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
                        : Text(AppLocalizations.current.createTicket),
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
              label: Text(AppLocalizations.current.newTicket),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
            ),
          ),
          const SizedBox(height: 16),
          if (_tickets.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Text(
                AppLocalizations.of(context).noTicketsYetMessage,
                style: const TextStyle(color: AppTheme.textSecondaryLight),
              ),
            )
          else
            ..._tickets.map(
              (t) => SelfServiceCard(
                onTap: () => _openDetail(t),
                child: Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        color: AppTheme.infoColor.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(Icons.support_agent_outlined,
                          color: AppTheme.infoColor, size: 20),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            firstValue(t, const ['subject'],
                                fallback: 'Ticket'),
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
                            '${firstValue(t, const ['ticket_number'])}'
                            '${'${t['ticket_number'] ?? ''}'.isEmpty ? '' : ' · '}'
                            '${titleCase(firstValue(t, const ['category']))}'
                            ' · ${formatDay(t['created_at'])}',
                            style: const TextStyle(
                              fontSize: 11,
                              color: AppTheme.textSecondaryLight,
                            ),
                          ),
                        ],
                      ),
                    ),
                    StatusChip(status: firstValue(t, const ['status'])),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}
