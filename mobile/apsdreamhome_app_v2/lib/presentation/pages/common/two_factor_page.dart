import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class TwoFactorApi {
  Future<Map<String, dynamic>> status() =>
      ApiService().get('/user/two-factor');

  Future<Map<String, dynamic>> enable(String secret, String otp) =>
      ApiService().post('/user/two-factor/enable',
          data: {'secret': secret, 'otp': otp});

  Future<Map<String, dynamic>> disable(String otp) =>
      ApiService().post('/user/two-factor/disable', data: {'otp': otp});

  Future<Map<String, dynamic>> backupCodes() =>
      ApiService().get('/user/two-factor/backup-codes');
}

/// Two-factor authentication (TOTP) setup for any signed-in user. Same
/// TotpService as the web /user/two-factor desk.
class TwoFactorPage extends StatefulWidget {
  final TwoFactorApi? api;
  const TwoFactorPage({super.key, this.api});

  @override
  State<TwoFactorPage> createState() => _TwoFactorPageState();
}

class _TwoFactorPageState extends State<TwoFactorPage> {
  TwoFactorApi get _api => widget.api ?? TwoFactorApi();

  final _otp = TextEditingController();
  bool _loading = true;
  bool _busy = false;
  Object? _error;
  bool _enabled = false;
  String _secret = '';
  String _uri = '';

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _otp.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await _api.status();
      if (!mounted) return;
      final data = (res['data'] as Map?)?.cast<String, dynamic>() ?? const {};
      setState(() {
        _enabled = data['enabled'] == true;
        _secret = data['secret']?.toString() ?? '';
        _uri = data['provisioning_uri']?.toString() ?? '';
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

  Future<void> _enable() async {
    final otp = _otp.text.trim();
    if (!RegExp(r'^\d{6}$').hasMatch(otp)) {
      _snack(AppLocalizations.current.twoFactorEnter6Digit, red: true);
      return;
    }
    setState(() => _busy = true);
    try {
      final res = await _api.enable(_secret, otp);
      if (!mounted) return;
      final codes = ((res['backup_codes'] as List?) ?? const [])
          .map((e) => e.toString())
          .toList();
      _otp.clear();
      await _showBackupCodes(codes);
      await _load();
    } catch (e) {
      if (mounted) _snack('$e', red: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _disable() async {
    final l10n = AppLocalizations.of(context);
    final otp = _otp.text.trim();
    if (!RegExp(r'^\d{6}$').hasMatch(otp)) {
      _snack(l10n.twoFactorEnter6Digit, red: true);
      return;
    }
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(l10n.twoFactorDisableTitle),
        content: Text(l10n.twoFactorDisableBody),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(l10n.nahiLabel),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: Text(l10n.twoFactorDisableAction,
                style: const TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    setState(() => _busy = true);
    try {
      await _api.disable(otp);
      if (!mounted) return;
      _otp.clear();
      _snack(AppLocalizations.current.twoFactorDisabledSnack);
      await _load();
    } catch (e) {
      if (mounted) _snack('$e', red: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _viewBackupCodes() async {
    setState(() => _busy = true);
    try {
      final res = await _api.backupCodes();
      if (!mounted) return;
      final data = (res['data'] as Map?)?.cast<String, dynamic>() ?? const {};
      final codes = ((data['codes'] as List?) ?? const [])
          .map((e) => e.toString())
          .toList();
      await _showBackupCodes(codes);
    } catch (e) {
      if (mounted) _snack('$e', red: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _showBackupCodes(List<String> codes) async {
    final l10n = AppLocalizations.of(context);
    if (codes.isEmpty) {
      _snack(l10n.twoFactorNoBackupCodes, red: true);
      return;
    }
    await showDialog<void>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(l10n.twoFactorBackupCodesTitle),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              l10n.twoFactorBackupCodesNote,
              style: const TextStyle(fontSize: 11, color: Colors.black54),
            ),
            const SizedBox(height: 10),
            SelectableText(codes.join('\n'),
                style: const TextStyle(
                    fontFamily: 'monospace', fontSize: 13, height: 1.5)),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () async {
              await Clipboard.setData(ClipboardData(text: codes.join('\n')));
              if (dialogContext.mounted) Navigator.of(dialogContext).pop();
            },
            child: Text(l10n.assocDashCopy),
          ),
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(),
            child: Text(l10n.closeAction),
          ),
        ],
      ),
    );
  }

  void _snack(String message, {bool red = false}) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: red ? Colors.red : const Color(0xFF15803D),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.twoFactorTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? ListView(
                  children: [
                    const SizedBox(height: 100),
                    Center(child: Text(l10n.errorWith('$_error'))),
                    const SizedBox(height: 12),
                    Center(
                      child: ElevatedButton(
                          onPressed: _load, child: Text(l10n.retry)),
                    ),
                  ],
                )
              : ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: _enabled
                            ? const Color(0xFFDCFCE7)
                            : const Color(0xFFFEF3C7),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Row(
                        children: [
                          Icon(
                            _enabled ? Icons.verified_user : Icons.shield_outlined,
                            color: _enabled
                                ? const Color(0xFF166534)
                                : const Color(0xFF92400E),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Text(
                              _enabled
                                  ? l10n.twoFactorOnBanner
                                  : l10n.twoFactorOffBanner,
                              style: TextStyle(
                                fontSize: 12,
                                color: _enabled
                                    ? const Color(0xFF166534)
                                    : const Color(0xFF92400E),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 16),
                    if (!_enabled) ...[
                      Text(l10n.twoFactorSetup,
                          style: const TextStyle(
                              fontSize: 14, fontWeight: FontWeight.w700)),
                      const SizedBox(height: 6),
                      Text(
                        l10n.twoFactorSetupHint,
                        style: const TextStyle(
                            fontSize: 12, color: Colors.black54),
                      ),
                      const SizedBox(height: 10),
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: Colors.grey.shade100,
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(l10n.twoFactorSecretKey,
                                style: const TextStyle(
                                    fontSize: 10, color: Colors.black54)),
                            SelectableText(_secret,
                                style: const TextStyle(
                                    fontFamily: 'monospace',
                                    fontSize: 14,
                                    fontWeight: FontWeight.w700)),
                            const SizedBox(height: 8),
                            if (_uri.isNotEmpty)
                              TextButton.icon(
                                onPressed: () async {
                                  await Clipboard.setData(ClipboardData(text: _uri));
                                  if (context.mounted) {
                                    _snack(l10n.twoFactorOtpAuthCopied);
                                  }
                                },
                                icon: const Icon(Icons.copy, size: 16),
                                label: Text(l10n.twoFactorCopyOtpAuth,
                                    style: const TextStyle(fontSize: 12)),
                              ),
                          ],
                        ),
                      ),
                    ],
                    const SizedBox(height: 12),
                    TextField(
                      controller: _otp,
                      keyboardType: TextInputType.number,
                      maxLength: 6,
                      decoration: InputDecoration(
                        labelText: _enabled
                            ? l10n.twoFactorCodeDisableLabel
                            : l10n.twoFactorCodeLabel,
                        isDense: true,
                        counterText: '',
                        border: const OutlineInputBorder(),
                      ),
                    ),
                    const SizedBox(height: 10),
                    if (!_enabled)
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton.icon(
                          onPressed: _busy ? null : _enable,
                          icon: const Icon(Icons.lock, size: 18),
                          label: Text(l10n.twoFactorEnableAction),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: AppTheme.primaryColor,
                            foregroundColor: Colors.white,
                          ),
                        ),
                      )
                    else ...[
                      SizedBox(
                        width: double.infinity,
                        child: OutlinedButton.icon(
                          onPressed: _busy ? null : _viewBackupCodes,
                          icon: const Icon(Icons.key_outlined, size: 18),
                          label: Text(l10n.twoFactorViewBackupCodes),
                        ),
                      ),
                      const SizedBox(height: 8),
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton.icon(
                          onPressed: _busy ? null : _disable,
                          icon: const Icon(Icons.lock_open, size: 18),
                          label: Text(l10n.twoFactorDisableButton),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: Colors.red,
                            foregroundColor: Colors.white,
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
    );
  }
}
