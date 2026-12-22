import 'package:flutter/material.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class CallRecordingsApi {
  Future<Map<String, dynamic>> load() =>
      ApiService().get('/associate/call-recordings');

  Future<Map<String, dynamic>> addNote(int id, String note) =>
      ApiService().post('/associate/call-recordings/$id/note', data: {
        'note': note,
      });
}

/// The associate's own call recordings (metadata + notes).
/// Playback/download stay on the web desk - the app has no audio player.
class AssociateCallRecordingsPage extends StatefulWidget {
  final CallRecordingsApi? api;
  const AssociateCallRecordingsPage({super.key, this.api});

  @override
  State<AssociateCallRecordingsPage> createState() =>
      _AssociateCallRecordingsPageState();
}

class _AssociateCallRecordingsPageState
    extends State<AssociateCallRecordingsPage> {
  CallRecordingsApi get _api => widget.api ?? CallRecordingsApi();

  bool _loading = true;
  Object? _error;
  List<Map<String, dynamic>> _rows = const [];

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
      final res = await _api.load();
      if (!mounted) return;
      if (res['success'] != true) {
        throw Exception(
            res['error']?.toString() ?? AppLocalizations.current.assocRecLoadFallback);
      }
      setState(() {
        _rows = ((res['data'] as List?) ?? const [])
            .whereType<Map<String, dynamic>>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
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

  String _duration(AppLocalizations l10n, Object? raw) {
    final seconds = (raw is num) ? raw.toInt() : int.tryParse('${raw ?? ''}') ?? 0;
    if (seconds <= 0) return '-';
    final m = seconds ~/ 60;
    final s = seconds % 60;
    return l10n.assocRecDuration('$m', '$s');
  }

  Future<void> _addNote(Map<String, dynamic> row) async {
    final id = (row['id'] as num?)?.toInt() ?? 0;
    if (id <= 0) return;
    final note = await showDialog<String>(
      context: context,
      builder: (_) =>
          _NoteDialog(initial: row['notes']?.toString() ?? ''),
    );
    if (note == null || !mounted) return;
    try {
      final res = await _api.addNote(id, note);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
              res['message']?.toString() ??
              AppLocalizations.of(context).assocRecNoteSaved),
          backgroundColor: const Color(0xFF15803D),
        ),
      );
      await _load();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('$e'), backgroundColor: Colors.red),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).assocRecTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: RefreshIndicator(onRefresh: _load, child: _body()),
    );
  }

  Widget _body() {
    final l10n = AppLocalizations.of(context);
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          Center(child: Text(l10n.errorWith('$_error'))),
          const SizedBox(height: 12),
          Center(
            child: ElevatedButton(
                onPressed: _load, child: Text(l10n.retry)),
          ),
        ],
      );
    }
    if (_rows.isEmpty) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          const Icon(Icons.call_outlined, size: 56, color: Colors.black26),
          const SizedBox(height: 12),
          Center(
            child: Text(l10n.assocRecEmpty,
                style:
                    const TextStyle(color: Colors.black54, fontSize: 12)),
          ),
        ],
      );
    }
    return ListView.builder(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(16),
      itemCount: _rows.length,
      itemBuilder: (context, i) {
        final row = _rows[i];
        final direction = (row['direction'] ?? '').toString().toLowerCase();
        final incoming = direction.contains('in');
        final created = row['created_at']?.toString() ?? '';
        return Container(
          margin: const EdgeInsets.only(bottom: 8),
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: Theme.of(context).cardColor,
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: Theme.of(context).dividerColor),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Icon(incoming ? Icons.call_received : Icons.call_made,
                      size: 16,
                      color: incoming
                          ? const Color(0xFF15803D)
                          : AppTheme.primaryColor),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      row['caller_number']?.toString().isNotEmpty == true
                          ? row['caller_number'].toString()
                          : (row['file_name']?.toString() ??
                              l10n.assocRecRecordingFallback),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                          fontSize: 12.5, fontWeight: FontWeight.w700),
                    ),
                  ),
                  Text(_duration(l10n, row['duration']),
                      style: const TextStyle(
                          fontSize: 10, color: Colors.black54)),
                ],
              ),
              Text(
                [
                  if ((row['call_type']?.toString() ?? '').isNotEmpty)
                    row['call_type'],
                  if (direction.isNotEmpty) direction,
                  if (created.length >= 10) created.substring(0, 10),
                ].join(' · '),
                style: const TextStyle(fontSize: 10, color: Colors.black54),
              ),
              if ((row['notes']?.toString() ?? '').isNotEmpty)
                Padding(
                  padding: const EdgeInsets.only(top: 4),
                  child: Text(row['notes'].toString(),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 11)),
                ),
              Align(
                alignment: Alignment.centerRight,
                child: TextButton.icon(
                  onPressed: () => _addNote(row),
                  icon: const Icon(Icons.edit_note, size: 16),
                  label: Text(l10n.assocRecNoteAction,
                      style: const TextStyle(fontSize: 11)),
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

/// Owns its controller so it is disposed only after the dialog route is gone
/// (disposing from the caller crashed during the close animation).
class _NoteDialog extends StatefulWidget {
  final String initial;
  const _NoteDialog({required this.initial});

  @override
  State<_NoteDialog> createState() => _NoteDialogState();
}

class _NoteDialogState extends State<_NoteDialog> {
  late final TextEditingController _controller =
      TextEditingController(text: widget.initial);

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return AlertDialog(
      title: Text(l10n.assocRecNoteDialogTitle),
      content: TextField(
        controller: _controller,
        maxLines: 3,
        maxLength: 1000,
        decoration: InputDecoration(
          labelText: l10n.assocRecNoteLabel,
          border: const OutlineInputBorder(),
          isDense: true,
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: Text(l10n.cancel),
        ),
        ElevatedButton(
          onPressed: () => Navigator.of(context).pop(_controller.text.trim()),
          child: Text(l10n.saveAction),
        ),
      ],
    );
  }
}
