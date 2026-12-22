import 'package:flutter/material.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake the calls.
class FollowUpsApi {
  Future<Map<String, dynamic>> get(String path) => ApiService().get(path);

  Future<Map<String, dynamic>> post(String path, Map<String, dynamic> data) =>
      ApiService().post(path, data: data);

  Future<Map<String, dynamic>> load() async {
    final res = await get('/marketplace/followups');
    if (res['success'] != true || res['data'] is! Map) {
      throw Exception(
          res['error']?.toString() ??
          AppLocalizations.current.followupsLoadFailed);
    }
    return Map<String, dynamic>.from(res['data'] as Map);
  }

  Future<void> complete(int id, String outcome, String notes) async {
    final res = await post(
      '/marketplace/followup/$id/complete',
      {'outcome': outcome, 'notes': notes},
    );
    if (res['success'] != true) {
      throw Exception(
          res['error']?.toString() ??
          AppLocalizations.current.followupCompleteFailed);
    }
  }
}

/// Customer/lead follow-up inbox: today + overdue schedules with a complete
/// action (outcome + notes). Backed by /marketplace/followups.
class CustomerFollowupsPage extends StatefulWidget {
  final FollowUpsApi? api;
  const CustomerFollowupsPage({super.key, this.api});

  @override
  State<CustomerFollowupsPage> createState() => _CustomerFollowupsPageState();
}

class _CustomerFollowupsPageState extends State<CustomerFollowupsPage> {
  FollowUpsApi get _api => widget.api ?? FollowUpsApi();

  bool _loading = true;
  Object? _error;
  List<Map<String, dynamic>> _today = const [];
  List<Map<String, dynamic>> _overdue = const [];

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
      final data = await _api.load();
      if (!mounted) return;
      List<Map<String, dynamic>> rows(dynamic raw) =>
          ((raw as List?) ?? const [])
              .whereType<Map<String, dynamic>>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
      setState(() {
        _today = rows(data['today']);
        _overdue = rows(data['overdue']);
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  Future<void> _complete(Map<String, dynamic> item) async {
    final id = int.tryParse('${item['id'] ?? ''}') ?? 0;
    if (id <= 0) return;
    final result = await showDialog<({String outcome, String notes})>(
      context: context,
      builder: (_) => _CompleteFollowUpDialog(title: _title(item)),
    );
    if (result == null || !mounted) return;
    try {
      await _api.complete(id, result.outcome, result.notes);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(AppLocalizations.of(context).followupCompletedSnack),
          backgroundColor: const Color(0xFF15803D),
        ),
      );
      await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('$e'), backgroundColor: Colors.red),
      );
    }
  }

  String _title(Map<String, dynamic> item) {
    for (final key in const ['lead_name', 'name', 'title']) {
      final value = item[key]?.toString().trim() ?? '';
      if (value.isNotEmpty && value != 'null') return value;
    }
    return AppLocalizations.of(context).followupHash('${item['id'] ?? ''}');
  }

  String _when(Map<String, dynamic> item) {
    for (final key in const ['scheduled_for', 'due_date', 'follow_up_date']) {
      final value = item[key]?.toString() ?? '';
      if (value.isNotEmpty) return value;
    }
    return '';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).myFollowups),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: RefreshIndicator(
        onRefresh: _load,
        child: _body(),
      ),
    );
  }

  Widget _body() {
    final l10n = AppLocalizations.of(context);
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          const SizedBox(height: 100),
          Center(child: Text(l10n.errorWith('$_error'))),
          const SizedBox(height: 12),
          Center(
            child: ElevatedButton(onPressed: _load, child: Text(l10n.retry)),
          ),
        ],
      );
    }
    if (_today.isEmpty && _overdue.isEmpty) {
      return ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          const SizedBox(height: 100),
          const Icon(Icons.event_available_outlined,
              size: 56, color: Colors.black26),
          const SizedBox(height: 12),
          Center(
            child: Text(l10n.noPendingFollowups,
                style: const TextStyle(color: Colors.black54, fontSize: 12)),
          ),
        ],
      );
    }
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(16),
      children: [
        if (_overdue.isNotEmpty) ...[
          _sectionHeader(l10n.overdueShort, _overdue.length, Colors.red),
          for (final item in _overdue) _card(item, overdue: true),
          const SizedBox(height: 8),
        ],
        if (_today.isNotEmpty) ...[
          _sectionHeader(l10n.todayLabel, _today.length, AppTheme.primaryColor),
          for (final item in _today) _card(item, overdue: false),
        ],
      ],
    );
  }

  Widget _sectionHeader(String title, int count, Color color) {
    return Padding(
      padding: const EdgeInsets.only(top: 6, bottom: 8),
      child: Row(
        children: [
          Expanded(
            child: Text(title,
                style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
          ),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
            decoration: BoxDecoration(
                color: color.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(10)),
            child: Text('$count',
                style: TextStyle(
                    fontSize: 11, color: color, fontWeight: FontWeight.w700)),
          ),
        ],
      ),
    );
  }

  Widget _card(Map<String, dynamic> item, {required bool overdue}) {
    final phone = item['lead_phone']?.toString() ?? '';
    final when = _when(item);
    final notes = item['notes']?.toString() ?? '';
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: overdue ? Colors.red.withValues(alpha: 0.35) : Theme.of(context).dividerColor,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(_title(item),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                        fontSize: 13, fontWeight: FontWeight.w700)),
              ),
              if (when.isNotEmpty)
                Text(
                  when.length >= 16 ? when.substring(0, 16) : when,
                  style: TextStyle(
                      fontSize: 10,
                      color: overdue ? Colors.red : Colors.black45),
                ),
            ],
          ),
          if (phone.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Text(phone,
                  style: const TextStyle(fontSize: 11, color: Colors.black54)),
            ),
          if (notes.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text(notes,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 11, color: Colors.black54)),
            ),
          const SizedBox(height: 8),
          Align(
            alignment: Alignment.centerRight,
            child: OutlinedButton.icon(
              onPressed: () => _complete(item),
              icon: const Icon(Icons.check_circle_outline, size: 16),
              label: Text(AppLocalizations.of(context).completeVisit,
                  style: const TextStyle(fontSize: 12)),
              style: OutlinedButton.styleFrom(
                foregroundColor: const Color(0xFF15803D),
                side: const BorderSide(color: Color(0xFF15803D)),
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Owns its TextEditingControllers so they are disposed only after the dialog
/// route is gone (disposing them from the caller caused
/// "TextEditingController used after being disposed" during the close
/// animation - test-caught).
class _CompleteFollowUpDialog extends StatefulWidget {
  final String title;
  const _CompleteFollowUpDialog({required this.title});

  @override
  State<_CompleteFollowUpDialog> createState() => _CompleteFollowUpDialogState();
}

class _CompleteFollowUpDialogState extends State<_CompleteFollowUpDialog> {
  final _outcome = TextEditingController();
  final _notes = TextEditingController();

  @override
  void dispose() {
    _outcome.dispose();
    _notes.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return AlertDialog(
      title: Text(l10n.followupDialogTitle(widget.title)),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Wrap(
              spacing: 6,
              children: [
                for (final suggestion in const [
                  'interested',
                  'not interested',
                  'callback',
                  'visited',
                ])
                  ActionChip(
                    label: Text(l10n.outcomeLabel(suggestion),
                        style: const TextStyle(fontSize: 11)),
                    onPressed: () => _outcome.text = suggestion,
                  ),
              ],
            ),
            const SizedBox(height: 8),
            TextField(
              controller: _outcome,
              decoration: InputDecoration(
                labelText: l10n.outcomeFieldLabel,
                hintText: l10n.outcomeHint,
                border: const OutlineInputBorder(),
                isDense: true,
              ),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _notes,
              maxLines: 3,
              decoration: InputDecoration(
                labelText: l10n.notesOptional,
                border: const OutlineInputBorder(),
                isDense: true,
              ),
            ),
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: Text(l10n.cancel),
        ),
        ElevatedButton(
          onPressed: () {
            final outcome = _outcome.text.trim();
            if (outcome.isEmpty) {
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(
                  content: Text(l10n.outcomeRequired),
                  backgroundColor: Colors.red,
                ),
              );
              return;
            }
            Navigator.of(context)
                .pop((outcome: outcome, notes: _notes.text.trim()));
          },
          child: Text(l10n.completeVisit),
        ),
      ],
    );
  }
}
