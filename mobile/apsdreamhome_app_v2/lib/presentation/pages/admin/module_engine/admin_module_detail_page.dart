import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../../data/models/admin_module_models.dart';
import '../../../../data/services/admin_module_service.dart';
import 'admin_module_widgets.dart';
import '../../../../core/localization/app_localizations.dart';

/// Native record detail for an Admin Module Engine module, with the
/// registry-whitelisted actions (if any). Actions are explicit buttons -
/// nothing writes on page load.
class AdminModuleDetailPage extends StatefulWidget {
  final String slug;
  final int id;

  /// Test hook: inject a fake client. Production uses the singleton.
  final AdminModuleService? service;

  const AdminModuleDetailPage({
    super.key,
    required this.slug,
    required this.id,
    this.service,
  });

  @override
  State<AdminModuleDetailPage> createState() => _AdminModuleDetailPageState();
}

class _AdminModuleDetailPageState extends State<AdminModuleDetailPage> {
  AdminModuleDetailResult? _result;
  Object? _error;
  bool _loading = true;
  String? _busyAction;

  /// Create/edit descriptor for this module (fetched once). Its canEdit flag
  /// decides whether the Edit button exists.
  AdminModuleForm? _form;
  bool _formRequested = false;

  AdminModuleService get _service => widget.service ?? AdminModuleService.instance;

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
      final result = await _service.fetchDetail(
        widget.slug,
        widget.id,
      );
      if (!mounted) return;
      setState(() {
        _result = result;
        _loading = false;
      });
      if (!_formRequested) {
        _formRequested = true;
        _loadForm();
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  /// Fetch the form descriptor once. Failure just hides Edit - the detail
  /// page must never break because the form endpoint is unavailable.
  Future<void> _loadForm() async {
    try {
      final form = await _service.fetchForm(widget.slug);
      if (!mounted) return;
      setState(() => _form = form);
    } catch (_) {}
  }

  /// Opens the edit form with the loaded row as prefill (saves a fetch), and
  /// reloads when the form reports a successful save.
  Future<void> _openEdit() async {
    final updated = await context.push<bool>(
      '/admin/modules/${widget.slug}/${widget.id}/edit',
      extra: _result?.row,
    );
    if (updated == true && mounted) await _load();
  }

  Future<void> _openWebDesk() async {
    final url = adminAbsoluteWebUrl(_result?.schema.webUrl ?? '');
    if (url.isEmpty) return;
    final uri = Uri.parse(url);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  Future<void> _runAction(AdminModuleAction action) async {
    var value = action.options.keys.isNotEmpty ? action.options.keys.first : '';
    if (action.options.length > 1) {
      final picked = await showModalBottomSheet<String>(
        context: context,
        builder: (sheetContext) => SafeArea(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 16, 20, 8),
                child: Text(
                  action.label,
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              for (final option in action.options.entries)
                ListTile(
                  dense: true,
                  title: Text(option.value),
                  onTap: () => Navigator.of(sheetContext).pop(option.key),
                ),
              const SizedBox(height: 8),
            ],
          ),
        ),
      );
      if (picked == null || !mounted) return;
      value = picked;
    }
    if (value.isEmpty && action.options.isNotEmpty) return;

    if (action.confirm) {
      final confirmed = await showDialog<bool>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          title: Text('${action.label}?'),
          content: Text(
            AppLocalizations.of(context).adminActionConfirmBody(
              '${widget.id}',
              action.options[value] ?? value,
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(dialogContext).pop(false),
              child: Text(AppLocalizations.of(context).cancelLabel),
            ),
            ElevatedButton(
              onPressed: () => Navigator.of(dialogContext).pop(true),
              child: Text(AppLocalizations.of(context).confirmLabel),
            ),
          ],
        ),
      );
      if (confirmed != true || !mounted) return;
    }

    setState(() => _busyAction = action.key);
    Map<String, dynamic>? res;
    try {
      res = await _service.runAction(
        widget.slug,
        widget.id,
        action.key,
        value,
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(AppLocalizations.current.actionFailedWithError(e.toString())),
          backgroundColor: Colors.red,
        ),
      );
    } finally {
      // Clear the spinner BEFORE any dialog: a busy indicator animates
      // forever and would block pumping (and the user's next tap).
      if (mounted) setState(() => _busyAction = null);
    }
    if (res == null || !mounted) return;

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(res['message']?.toString() ?? AppLocalizations.current.actionDoneLabel),
        backgroundColor: const Color(0xFF15803D),
      ),
    );
    final result = res['result'];
    if (result is Map && result.isNotEmpty) {
      await _showResultDialog(action.label, Map<String, dynamic>.from(result));
    }
    if (mounted) await _load();
  }

  /// Renders a service action's result. Recommendations get ranked cards;
  /// anything else falls back to generic key/value rows.
  Future<void> _showResultDialog(String title, Map<String, dynamic> result) async {
    final recommendations = result['recommendations'];
    await showDialog<void>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(title),
        content: SizedBox(
          width: double.maxFinite,
          child: ListView(
            shrinkWrap: true,
            children: [
              if (recommendations is List && recommendations.isNotEmpty)
                for (var i = 0; i < recommendations.length; i++)
                  if (recommendations[i] is Map)
                    _recommendationCard(
                      i + 1,
                      Map<String, dynamic>.from(recommendations[i] as Map),
                    )
              else
                for (final entry in result.entries)
                  if (entry.key != 'success')
                    AdminModuleFieldRow(
                      label: humanizeAdminKey(entry.key),
                      value: adminDisplayValue(
                        entry.value is Map || entry.value is List
                            ? jsonEncode(entry.value)
                            : entry.value,
                      ),
                    ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(),
            child: Text(AppLocalizations.of(context).closeLabel),
          ),
        ],
      ),
    );
  }

  Widget _recommendationCard(int rank, Map<String, dynamic> rec) {
    final score = rec['total_score'];
    final scoreText = score is num ? score.toStringAsFixed(1) : '${score ?? '-'}';
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: Colors.grey.shade50,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: Colors.grey.shade200),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('$rank. ${rec['name'] ?? AppLocalizations.of(context).chatUserFallback}',
              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
          const SizedBox(height: 2),
          Text(
            '${rec['role'] ?? ''} · ${AppLocalizations.of(context).fitScoreOutOf100(scoreText)} · ${AppLocalizations.of(context).activeLeadsCount('${rec['active_leads'] ?? 0}')}',
            style: const TextStyle(fontSize: 11, color: Colors.black54),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final schema = _result?.schema;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AdminModuleHeader(
          title: schema?.label ?? widget.slug.replaceAll('-', ' '),
          subtitle: AppLocalizations.of(context).recordNumberLabel('${widget.id}'),
          onBack: () => context.pop(),
          trailing: (schema?.webUrl ?? '').isEmpty
              ? null
              : IconButton(
                  tooltip: AppLocalizations.of(context).openOnWebsiteLabel,
                  onPressed: _openWebDesk,
                  icon: const Icon(Icons.open_in_new, size: 20),
                ),
        ),
        Expanded(child: _body()),
      ],
    );
  }

  Widget _body() {
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return AdminModuleErrorState(error: _error!, onRetry: _load);
    }
    final result = _result;
    if (result == null) {
      return AdminModuleEmptyState(
        title: AppLocalizations.of(context).recordNotFoundTitle,
        message: AppLocalizations.of(context).recordNotFoundMessage,
        icon: Icons.search_off,
      );
    }
    final row = result.row;
    final schema = result.schema;
    final fields = schema.detailColumns.isEmpty
        ? row.keys.toList()
        : schema.detailColumns.where(row.containsKey).toList();
    final status = row['status']?.toString();

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
        children: [
          if ((status ?? '').isNotEmpty) ...[
            AdminStatusChip(status),
            const SizedBox(height: 10),
          ],
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Theme.of(context).cardColor,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: Theme.of(context).dividerColor),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                for (final field in fields)
                  AdminModuleFieldRow(
                    label: humanizeAdminKey(field),
                    value: adminDisplayValue(row[field]),
                    emphasize: field == 'name' || field == 'title',
                  ),
              ],
            ),
          ),
          if (_form?.canEdit == true) ...[
            const SizedBox(height: 12),
            OutlinedButton.icon(
              onPressed: _openEdit,
              icon: const Icon(Icons.edit_outlined, size: 18),
              label: Text(AppLocalizations.of(context).editLabel),
            ),
          ],
          if (schema.actions.isNotEmpty) ...[
            const SizedBox(height: 16),
            Text(
              AppLocalizations.of(context).actionsLabel,
              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                for (final action in schema.actions)
                  ElevatedButton(
                    onPressed: _busyAction == null
                        ? () => _runAction(action)
                        : null,
                    child: _busyAction == action.key
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Colors.white,
                            ),
                          )
                        : Text(action.label),
                  ),
              ],
            ),
          ],
          if ((schema.readOnlyReason ?? '').isNotEmpty) ...[
            const SizedBox(height: 16),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: const Color(0xFFFFFBEB),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFFDE68A)),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(
                    Icons.lock_outline,
                    size: 16,
                    color: Color(0xFF92400E),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      schema.readOnlyReason!,
                      style: const TextStyle(
                        fontSize: 11,
                        color: Color(0xFF92400E),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
          if ((schema.webUrl).isNotEmpty) ...[
            const SizedBox(height: 16),
            OutlinedButton.icon(
              onPressed: _openWebDesk,
              icon: const Icon(Icons.open_in_new, size: 18),
              label: Text(AppLocalizations.of(context).openOnWebsiteLabel),
            ),
          ],
        ],
      ),
    );
  }
}
