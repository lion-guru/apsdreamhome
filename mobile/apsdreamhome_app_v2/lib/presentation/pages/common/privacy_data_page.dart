import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';
import 'package:share_plus/share_plus.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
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
      final l10n = AppLocalizations.of(context);
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: Text(ok ? (value ? l10n.pdMarketingSaved : l10n.pdMarketingWithdrawn) : (res['error']?.toString() ?? l10n.pdCouldNotSave)),
      ));
      await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(AppLocalizations.of(context).pdFailed('$e'))));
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
      final l10n = AppLocalizations.of(context);
      await showModalBottomSheet<void>(
        context: context,
        isScrollControlled: true,
        builder: (ctx) {
          final sl10n = AppLocalizations.of(ctx);
          return SafeArea(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(children: [
                  Expanded(child: Text(sl10n.pdExportTitle, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700))),
                  IconButton(
                    icon: const Icon(Icons.copy),
                    tooltip: sl10n.pdCopy,
                    onPressed: () async {
                      await Clipboard.setData(ClipboardData(text: payload));
                      if (ctx.mounted) Navigator.pop(ctx);
                      if (mounted) {
                        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.pdExportCopied)));
                      }
                    },
                  ),
                  IconButton(
                    icon: const Icon(Icons.share),
                    tooltip: sl10n.pdShare,
                    onPressed: () async {
                      await SharePlus.instance.share(ShareParams(text: payload, subject: sl10n.pdExportShareSubject));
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
        );
        },
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(AppLocalizations.of(context).pdExportFailed('$e'))));
    } finally {
      if (mounted) setState(() => _exporting = false);
    }
  }

  Future<void> _requestDeletion() async {
    final l10n = AppLocalizations.of(context);
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.pdDeleteTitle),
        content: Text(l10n.pdDeleteRequestBody),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.pdNotNow)),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.pdRequestDeletion)),
        ],
      ),
    );
    if (ok != true) return;
    setState(() => _deleting = true);
    try {
      final res = await _api.post(AppConstants.privacyDeleteRequestEndpoint, data: {});
      if (!mounted) return;
      final l10n = AppLocalizations.of(context);
      final msg = res['message']?.toString() ?? (res['success'] == true ? l10n.pdRequestRecorded : (res['error']?.toString() ?? l10n.pdRequestFailed));
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
      await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(AppLocalizations.of(context).pdFailed('$e'))));
    } finally {
      if (mounted) setState(() => _deleting = false);
    }
  }

  Future<void> _cancelDeletion() async {
    final l10n = AppLocalizations.of(context);
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.pdCancelDeletionTitle),
        content: Text(l10n.pdCancelDeletionBody),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.pdKeepRequest)),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.pdCancelRequest)),
        ],
      ),
    );
    if (ok != true) return;
    setState(() => _deleting = true);
    try {
      final res = await _api.post(AppConstants.privacyDeleteCancelEndpoint, data: {});
      if (!mounted) return;
      final l10n = AppLocalizations.of(context);
      final msg = res['message']?.toString() ?? (res['success'] == true ? l10n.pdDeletionCancelled : (res['error']?.toString() ?? l10n.pdRequestFailed));
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
      await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(AppLocalizations.of(context).pdFailed('$e'))));
    } finally {
      if (mounted) setState(() => _deleting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final pendingDeletion = _deletionRequest != null;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.pdTitle)),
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
                        FilledButton(onPressed: _load, child: Text(l10n.pdRetry)),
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
                          title: Text(l10n.pdMarketingConsent),
                          subtitle: Text(_marketingConsent == null
                              ? l10n.pdNotSetYet
                              : (_marketingConsent! ? l10n.pdGranted : l10n.pdWithdrawn)),
                          value: _marketingConsent == true,
                          onChanged: _savingConsent ? null : _toggleMarketing,
                        ),
                      ),
                      const SizedBox(height: 12),
                      Card(
                        child: ListTile(
                          leading: const Icon(Icons.download_outlined),
                          title: Text(l10n.pdExportMyData),
                          subtitle: Text(l10n.pdExportSubtitle),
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
                              Text(l10n.pdAccountDeletion, style: const TextStyle(fontWeight: FontWeight.w700)),
                              const SizedBox(height: 8),
                              Text(pendingDeletion
                                  ? (_deletionRequest?['scheduled_for'] != null
                                      ? l10n.pdDeletionActive('${_deletionRequest!['scheduled_for']}')
                                      : l10n.pdDeletionActiveNoDate)
                                  : l10n.pdDeletionInfo),
                              const SizedBox(height: 12),
                              if (pendingDeletion)
                                OutlinedButton.icon(
                                  onPressed: _deleting ? null : _cancelDeletion,
                                  icon: const Icon(Icons.undo),
                                  label: Text(l10n.pdCancelDeletionRequest),
                                )
                              else
                                OutlinedButton.icon(
                                  onPressed: _deleting ? null : _requestDeletion,
                                  icon: const Icon(Icons.delete_outline),
                                  label: Text(l10n.pdRequestAccountDeletion),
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
                        label: Text(l10n.pdOpenPrivacyPolicy),
                      ),
                    ],
                  ),
                ),
    );
  }
}
