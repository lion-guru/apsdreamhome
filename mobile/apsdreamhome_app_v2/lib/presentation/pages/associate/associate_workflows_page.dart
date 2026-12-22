import 'package:flutter/material.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class WorkflowsApi {
  Future<Map<String, dynamic>> load() =>
      ApiService().get('/associate/workflows');
}

/// The associate's automation rules (read-only - the visual builder is web).
class AssociateWorkflowsPage extends StatefulWidget {
  final WorkflowsApi? api;
  const AssociateWorkflowsPage({super.key, this.api});

  @override
  State<AssociateWorkflowsPage> createState() => _AssociateWorkflowsPageState();
}

class _AssociateWorkflowsPageState extends State<AssociateWorkflowsPage> {
  WorkflowsApi get _api => widget.api ?? WorkflowsApi();

  bool _loading = true;
  Object? _error;
  List<Map<String, dynamic>> _rules = const [];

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
        throw Exception(res['error']?.toString() ??
            AppLocalizations.current.assocWorkflowsLoadFallback);
      }
      setState(() {
        _rules = ((res['data'] as List?) ?? const [])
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).assocWorkflowsTitle),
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
              onPressed: _load,
              child: Text(l10n.retry),
            ),
          ),
        ],
      );
    }
    if (_rules.isEmpty) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          const Icon(Icons.bolt_outlined, size: 56, color: Colors.black26),
          const SizedBox(height: 12),
          Center(
            child: Text(
              l10n.assocWorkflowsEmpty,
              textAlign: TextAlign.center,
              style: const TextStyle(color: Colors.black54, fontSize: 12),
            ),
          ),
        ],
      );
    }
    return ListView.builder(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(16),
      itemCount: _rules.length,
      itemBuilder: (context, i) {
        final rule = _rules[i];
        final active = rule['is_active'] == 1 || rule['is_active'] == true;
        final created = rule['created_at']?.toString() ?? '';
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
                  Expanded(
                    child: Text(
                      rule['name']?.toString() ??
                          l10n.assocWorkflowsNumber('${rule['id']}'),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                          fontSize: 12.5, fontWeight: FontWeight.w700),
                    ),
                  ),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                    decoration: BoxDecoration(
                      color: active
                          ? const Color(0xFFDCFCE7)
                          : const Color(0xFFF1F5F9),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Text(
                        active
                            ? l10n.assocWorkflowsActive
                            : l10n.assocWorkflowsPaused,
                        style: TextStyle(
                            fontSize: 8,
                            fontWeight: FontWeight.w700,
                            color: active
                                ? const Color(0xFF166534)
                                : const Color(0xFF64748B))),
                  ),
                ],
              ),
              const SizedBox(height: 3),
              Text(
                '${rule['trigger'] ?? ''} → ${rule['action'] ?? ''}',
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 11, color: Colors.black54),
              ),
              if (created.length >= 10)
                Padding(
                  padding: const EdgeInsets.only(top: 4),
                  child: Text(created.substring(0, 10),
                      style:
                          const TextStyle(fontSize: 9, color: Colors.black38)),
                ),
            ],
          ),
        );
      },
    );
  }
}
