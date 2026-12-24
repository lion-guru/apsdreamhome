import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';
import 'package:share_plus/share_plus.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';

abstract class PrivacyDataApi {
  Future<Map<String, dynamic>> get(String endpoint);
  Future<Map<String, dynamic>> post(String endpoint, {dynamic data});
}

class _ApiServicePrivacyDataApi implements PrivacyDataApi {
  final ApiService _inner;
  _ApiServicePrivacyDataApi(this._inner);
  @override
  Future<Map<String, dynamic>> get(String endpoint) => _inner.get(endpoint);
  @override
  Future<Map<String, dynamic>> post(String endpoint, {dynamic data}) =>
      _inner.post(endpoint, data: data);
}

class PrivacyDataPage extends StatefulWidget {
  final PrivacyDataApi? api;
  const PrivacyDataPage({super.key, this.api});

  @override
  State<PrivacyDataPage> createState() => _PrivacyDataPageState();
}

class _PrivacyDataPageState extends State<PrivacyDataPage> {
  late final PrivacyDataApi _api;
  bool _loading = true;
  String? _error;
  bool? _marketingConsent;
  List<Map<String, dynamic>> _history = const [];
  Map<String, dynamic>? _deletionRequest;
  bool _savingConsent = false;
  bool _exporting = false;
  bool _deleting = false;

  @override
  void initState() {
    super.initState();
    _api = widget.api ?? _ApiServicePrivacyDataApi(ApiService());
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await _api.get(AppConstants.privacyEndpoint);
      final data = (res['data'] as Map<Object?, Object?>?)?.cast<String, dynamic>() ?? <String, dynamic>{};
      final hist = (data['consent_history'] as List<Object?>?) ?? const <Object?>[];
      if (!mounted) return;
      setState(() {
        _marketingConsent = data['marketing_consent'] == null
            ? null
            : (data['marketing_consent'] == 1 || data['marketing_consent'] == true);
        _history = hist
            .whereType<Map<Object?, Object?>>()
            .map((e) => e.cast<String, dynamic>())
            .toList(growable: false);
        _deletionRequest = (data['deletion_request'] as Map<Object?, Object?>?)?.cast<String, dynamic>();
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString();
        _loading = false;
      });
    }
  }

  Future<void> _toggleMarketing(bool value) async {
    setState(() => _savingConsent = true);
    try {
      final res = await _api.post(AppConstants.privacyMarketingEndpoint, data: {'consent': value ? 1 : 0});
      final ok = res['success'] == true;
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: Text(ok ? (value ? 'Marketing consent saved' : 'Marketing consent withdrawn') : (res['error']?.toString() ?? 'Could not save')),
      ));
      await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Failed: $e')));
    } finally {
      if (mounted) setState(() => _savingConsent = false);
    }
  }

  Future<void> _export() async {
    setState(() => _exporting = true);
    try {
      final res = await _api.get(AppConstants.privacyExportEndpoint);
      final payload = const JsonEncoder.withIndent('  ').convert(res['data'] ?? res);
      if (!mounted) return;
      setState(() => _exporting = false);
      await showModalBottomSheet<void>(
        context: context,
        isScrollControlled: true,
        builder: (ctx) => SafeArea(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(children: [
                  const Expanded(child: Text('Your data export', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700))),
                  IconButton(
                    icon: const Icon(Icons.copy),
                    tooltip: 'Copy',
                    onPressed: () async {
                      await Clipboard.setData(ClipboardData(text: payload));
                      if (ctx.mounted) Navigator.pop(ctx);
                      if (mounted) {
                        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Export copied')));
                      }
                    },
                  ),
                  IconButton(
                    icon: const Icon(Icons.share),
                    tooltip: 'Share',
                    onPressed: () async {
                      await SharePlus.instance.share(ShareParams(text: payload, subject: 'APS Dream Home - My data export'));
                    },
                  ),
                ]),
                const SizedBox(height: 8),
                SizedBox(
                  height: 320,
                  child: SingleChildScrollView(
                    child: SelectableText(payload, style: const TextStyle(fontFamily: 'monospace', fontSize: 12)),
                  ),
                ),
              ],
            ),
          ),
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Export failed: $e')));
    } finally {
      if (mounted) setState(() => _exporting = false);
    }
  }

  Future<void> _requestDeletion() async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Request account deletion?'),
        content: const Text(
          'This records a deletion request. For customer accounts there is a 30-day grace period before anonymization. '
          'Staff requests are reviewed by admin. You can cancel during the grace period.',
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Not now')),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Request deletion')),
        ],
      ),
    );
    if (ok != true) return;
    setState(() => _deleting = true);
    try {
      final res = await _api.post(AppConstants.privacyDeleteRequestEndpoint, data: {});
      if (!mounted) return;
      final msg = res['message']?.toString() ?? (res['success'] == true ? 'Request recorded' : (res['error']?.toString() ?? 'Failed'));
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
      await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Failed: $e')));
    } finally {
      if (mounted) setState(() => _deleting = false);
    }
  }

  Future<void> _cancelDeletion() async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Cancel deletion request?'),
        content: const Text('Your account deletion request will be cancelled.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Keep request')),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Cancel request')),
        ],
      ),
    );
    if (ok != true) return;
    setState(() => _deleting = true);
    try {
      final res = await _api.post(AppConstants.privacyDeleteCancelEndpoint, data: {});
      if (!mounted) return;
      final msg = res['message']?.toString() ?? (res['success'] == true ? 'Deletion request cancelled' : (res['error']?.toString() ?? 'Failed'));
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
      await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Failed: $e')));
    } finally {
      if (mounted) setState(() => _deleting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final pendingDeletion = _deletionRequest != null;
    return Scaffold(
      appBar: AppBar(title: const Text('Privacy & Data')),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error!, textAlign: TextAlign.center),
                        const SizedBox(height: 12),
                        FilledButton(onPressed: _load, child: const Text('Retry')),
                      ],
                    ),
                  ),
                )
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Card(
                        child: SwitchListTile(
                          title: const Text('Marketing consent'),
                          subtitle: Text(_marketingConsent == null
                              ? 'Not set yet'
                              : (_marketingConsent! ? 'Granted' : 'Withdrawn')),
                          value: _marketingConsent == true,
                          onChanged: _savingConsent ? null : _toggleMarketing,
                        ),
                      ),
                      const SizedBox(height: 12),
                      Card(
                        child: ListTile(
                          leading: const Icon(Icons.download_outlined),
                          title: const Text('Export my data'),
                          subtitle: const Text('View/copy/share the data held about your account'),
                          trailing: _exporting
                              ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2))
                              : const Icon(Icons.chevron_right),
                          onTap: _exporting ? null : _export,
                        ),
                      ),
                      const SizedBox(height: 12),
                      Card(
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text('Account deletion', style: TextStyle(fontWeight: FontWeight.w700)),
                              const SizedBox(height: 8),
                              Text(pendingDeletion
                                  ? 'Deletion request is active${_deletionRequest?['scheduled_for'] != null ? ' (scheduled: ${_deletionRequest!['scheduled_for']})' : ''}.'
                                  : 'You can request account deletion. This is a serious action.'),
                              const SizedBox(height: 12),
                              if (pendingDeletion)
                                OutlinedButton.icon(
                                  onPressed: _deleting ? null : _cancelDeletion,
                                  icon: const Icon(Icons.undo),
                                  label: const Text('Cancel deletion request'),
                                )
                              else
                                OutlinedButton.icon(
                                  onPressed: _deleting ? null : _requestDeletion,
                                  icon: const Icon(Icons.delete_outline),
                                  label: const Text('Request account deletion'),
                                ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 12),
                      Card(
                        child: ExpansionTile(
                          leading: const Icon(Icons.history),
                          title: const Text('Consent history'),
                          subtitle: Text('${_history.length} record(s)'),
                          children: _history.isEmpty
                              ? const [ListTile(title: Text('No consent history yet'))]
                              : _history.map((h) => ListTile(
                                    dense: true,
                                    title: Text('${h['consent_type'] ?? '-'} • ${h['status'] ?? '-'}'),
                                    subtitle: Text('${h['source'] ?? ''} ${h['created_at'] ?? ''}'.trim()),
                                  )).toList(),
                        ),
                      ),
                      const SizedBox(height: 12),
                      TextButton.icon(
                        onPressed: () => context.push('/privacy'),
                        icon: const Icon(Icons.policy_outlined),
                        label: const Text('Open Privacy Policy'),
                      ),
                    ],
                  ),
                ),
    );
  }
}
