import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:go_router/go_router.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/localization/locale_controller.dart';
import '../../../core/services/app_lock_service.dart';
import '../../../core/services/notification_service.dart';
import '../../../core/services/sync_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/providers/auth_provider.dart';
import '../../../core/router/app_router.dart';
import '../../../data/models/user_model.dart';
import '../../../data/repositories/kyc_repository_provider.dart';

class SettingsPage extends ConsumerStatefulWidget {
  const SettingsPage({super.key});

  @override
  ConsumerState<SettingsPage> createState() => _SettingsPageState();
}

class _SettingsPageState extends ConsumerState<SettingsPage> {
  bool _pushEnabled = true;
  bool _emailEnabled = true;
  bool _smsEnabled = false;
  String _selectedLanguage = 'en';
  bool _twoFactorEnabled = false;
  bool _biometricEnabled = false;
  bool _appLockEnabled = false;
  bool _marketingConsent = false;
  Map<String, dynamic>? _deletionRequest;
  bool _privacyLoading = true;
  String _appVersion = '2.0.0';
  String _buildNumber = '1';

  @override
  void initState() {
    super.initState();
    _loadPreferences();
    _loadAppInfo();
    _loadServerNotificationPrefs();
    _loadPrivacyStatus();
  }

  Future<void> _loadPreferences() async {
    final prefs = await SharedPreferences.getInstance();
    setState(() {
      _pushEnabled = prefs.getBool('pref_push_notifications') ?? true;
      _emailEnabled = prefs.getBool('pref_email_notifications') ?? true;
      _smsEnabled = prefs.getBool('pref_sms_notifications') ?? false;
      _selectedLanguage = prefs.getString('pref_language') ?? 'en';
      _twoFactorEnabled = prefs.getBool('pref_two_factor') ?? false;
      _biometricEnabled = prefs.getBool('pref_biometric') ?? false;
      _appLockEnabled = prefs.getBool(AppLockService.enabledKey) ?? false;
    });
  }

  Future<void> _loadAppInfo() async {
    final info = await PackageInfo.fromPlatform();
    if (mounted) {
      setState(() {
        _appVersion = info.version;
        _buildNumber = info.buildNumber;
      });
    }
  }

  Future<void> _savePref(String key, dynamic value) async {
    final prefs = await SharedPreferences.getInstance();
    if (value is bool) {
      await prefs.setBool(key, value);
    } else if (value is String) {
      await prefs.setString(key, value);
    }
  }

  // Notification toggles converge on the typed per-type store
  // (MobileFeatureEndpointsController notification-preferences), the
  // same store the Notification Preferences page edits. The legacy
  // users.notification_preferences POST is no longer used here.
  Future<void> _loadServerNotificationPrefs() async {
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.get('/api/v2/mobile/notification-preferences');
      final list = (res['preferences'] as List<dynamic>?) ?? const [];
      if (list.isEmpty || !mounted) return;
      bool allOn(String channel) => list.every((e) {
            final m = e as Map<String, dynamic>;
            return m[channel] == true;
          });
      setState(() {
        _pushEnabled = allOn('push');
        _emailEnabled = allOn('email');
        _smsEnabled = allOn('sms');
      });
    } catch (_) {
      // Keep locally cached values when the server is unreachable.
    }
  }

  Future<void> _postNotificationPreferences() async {
    final l10n = AppLocalizations.of(context);
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.get('/api/v2/mobile/notification-preferences');
      final list = (res['preferences'] as List<dynamic>?) ?? const [];
      if (list.isEmpty) return;
      final payload = list.map((e) {
        final m = Map<String, dynamic>.from(e as Map);
        return {
          'type': m['type']?.toString() ?? '',
          'whatsapp': m['whatsapp'] == true,
          'sms': _smsEnabled,
          'push': _pushEnabled,
          'email': _emailEnabled,
        };
      }).where((e) => (e['type'] as String).isNotEmpty).toList();
      final saved = await api.post(
        '/api/v2/mobile/notification-preferences/save',
        data: {'preferences': payload},
      );
      if (saved['success'] != true && mounted) {
        _showSnackBar(l10n.settingsSaveNotifServerFailed);
      }
    } catch (_) {
      if (mounted) {
        _showSnackBar(l10n.settingsSaveNotifLocalOnly);
      }
    }
  }

  Future<void> _postUserPreferences() async {
    try {
      final api = ref.read(apiServiceProvider);
      await api.post(
        '/user/preferences',
        data: {'language': _selectedLanguage},
      );
    } catch (_) {}
  }

  void _showSnackBar(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message), duration: const Duration(seconds: 2)),
    );
  }

  Future<void> _clearCache() async {
    final l10n = AppLocalizations.of(context);
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.settingsClearCache),
        content: Text(l10n.settingsClearCacheConfirm),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(l10n.cancel),
          ),
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            child: Text(
              l10n.clearAction,
              style: const TextStyle(color: AppTheme.errorColor),
            ),
          ),
        ],
      ),
    );
    if (confirmed == true) {
      final prefs = await SharedPreferences.getInstance();
      await prefs.remove('pref_cached_properties');
      await prefs.remove('pref_cached_leads');
      _showSnackBar(l10n.settingsCacheCleared);
    }
  }

  Future<void> _clearNotificationHistory() async {
    final l10n = AppLocalizations.of(context);
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.settingsClearNotifHistory),
        content: Text(l10n.settingsClearNotifConfirm),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(l10n.cancel),
          ),
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            child: Text(
              l10n.clearAction,
              style: const TextStyle(color: AppTheme.errorColor),
            ),
          ),
        ],
      ),
    );
    if (confirmed != true) return;
    await NotificationService().clearAll();
    _showSnackBar(l10n.settingsNotifHistoryCleared);
  }

  Future<void> _retryPendingSync() async {
    final l10n = AppLocalizations.of(context);
    final requeued = await SyncService().retryFailedItems();
    final result = await SyncService().performSync();
    _showSnackBar(
      l10n.settingsRetryUploadsResult('$requeued', result.message),
    );
  }

  // ── DPDP privacy rights ─────────────────────────────────────────────────

  Future<void> _loadPrivacyStatus() async {
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.get('/user/privacy');
      final data = res['data'] as Map<String, dynamic>? ?? {};
      if (!mounted) return;
      setState(() {
        final consent = data['marketing_consent'];
        _marketingConsent = consent == 1 || consent == true || consent == '1';
        _deletionRequest = data['deletion_request'] as Map<String, dynamic>?;
        _privacyLoading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _privacyLoading = false);
    }
  }

  Future<void> _setMarketingConsent(bool value) async {
    final l10n = AppLocalizations.of(context);
    setState(() => _marketingConsent = value);
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.post(
        '/user/privacy/marketing',
        data: {'consent': value ? 1 : 0},
      );
      if (res['success'] != true) {
        throw Exception(res['error'] ?? 'failed');
      }
      _showSnackBar(
        value ? l10n.settingsMarketingGranted : l10n.settingsMarketingWithdrawn,
      );
    } catch (_) {
      if (mounted) setState(() => _marketingConsent = !value);
      _showSnackBar(l10n.settingsConsentSaveFailed);
    }
  }

  Future<void> _exportMyData() async {
    final l10n = AppLocalizations.of(context);
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.get('/user/privacy/export');
      final data = res['data'] ?? res;
      final dir = await getTemporaryDirectory();
      final file = File('${dir.path}/my-data.json');
      await file.writeAsString(
        const JsonEncoder.withIndent('  ').convert(data),
      );
      await SharePlus.instance.share(
        ShareParams(
          files: [XFile(file.path, mimeType: 'application/json')],
          subject: l10n.settingsExportSubject,
        ),
      );
    } catch (_) {
      _showSnackBar(l10n.settingsExportFailed);
    }
  }

  Future<void> _requestDeletion() async {
    final l10n = AppLocalizations.of(context);
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.settingsRequestDeletion),
        content: Text(l10n.settingsRequestDeletionConfirm),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(l10n.cancel),
          ),
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            child: Text(
              l10n.settingsRequestAction,
              style: const TextStyle(color: AppTheme.errorColor),
            ),
          ),
        ],
      ),
    );
    if (confirmed != true) return;
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.post('/user/privacy/delete-request');
      _showSnackBar(
        (res['message'] ?? res['error'] ?? l10n.settingsRequestRecorded)
            .toString(),
      );
      await _loadPrivacyStatus();
    } catch (_) {
      _showSnackBar(l10n.settingsRequestFailed);
    }
  }

  Future<void> _cancelDeletion() async {
    final l10n = AppLocalizations.of(context);
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.post('/user/privacy/delete-cancel');
      _showSnackBar(
        (res['message'] ?? res['error'] ?? l10n.doneLabel).toString(),
      );
      await _loadPrivacyStatus();
    } catch (_) {
      _showSnackBar(l10n.settingsCancelDeletionFailed);
    }
  }

  Future<void> _deleteAccount() async {
    final l10n = AppLocalizations.of(context);
    final passwordCtrl = TextEditingController();
    final confirmCtrl = TextEditingController();
    String? dialogError;

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialog) => AlertDialog(
          title: Text(l10n.settingsDeleteAccount),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Matches what the server actually does: deactivate +
              // anonymize, never hard-delete financial/KYC records.
              Text(
                l10n.settingsDeleteAccountExplain,
                style: const TextStyle(fontSize: 13),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: passwordCtrl,
                obscureText: true,
                decoration: InputDecoration(
                  labelText: l10n.settingsCurrentPassword,
                ),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: confirmCtrl,
                decoration: InputDecoration(
                  labelText: l10n.settingsTypeDeleteConfirm,
                ),
              ),
              if (dialogError != null) ...[
                const SizedBox(height: 8),
                Text(
                  dialogError!,
                  style: const TextStyle(
                    color: AppTheme.errorColor,
                    fontSize: 12,
                  ),
                ),
              ],
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(false),
              child: Text(l10n.cancel),
            ),
            TextButton(
              onPressed: () {
                if (passwordCtrl.text.isEmpty) {
                  setDialog(
                    () => dialogError = l10n.settingsPasswordRequired,
                  );
                  return;
                }
                if (confirmCtrl.text.trim().toUpperCase() != 'DELETE') {
                  setDialog(
                    () => dialogError = l10n.settingsTypeDeleteConfirm,
                  );
                  return;
                }
                Navigator.of(ctx).pop(true);
              },
              child: Text(
                l10n.bankAccountsDeleteAction,
                style: const TextStyle(color: AppTheme.errorColor),
              ),
            ),
          ],
        ),
      ),
    );

    if (confirmed != true || !mounted) {
      passwordCtrl.dispose();
      confirmCtrl.dispose();
      return;
    }
    try {
      final api = ref.read(apiServiceProvider);
      await api.post(
        '/user/account/delete',
        data: {'password': passwordCtrl.text, 'confirm': 'DELETE'},
      );
      if (!mounted) return;
      await ref.read(authProvider.notifier).logout();
      AuthBridge.instance.currentUser.value = null;
      if (!mounted) return;
      context.go('/login');
    } catch (_) {
      _showSnackBar(l10n.settingsDeleteFailed);
    } finally {
      passwordCtrl.dispose();
      confirmCtrl.dispose();
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(authProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).settingsTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildAccountSection(user),
            _buildNotificationsSection(),
            _buildAppearanceSection(),
            _buildPrivacySecuritySection(),
            _buildPrivacySection(),
            _buildSupportSection(),
            _buildAboutSection(),
            _buildDangerZone(),
            const SizedBox(height: 32),
          ],
        ),
      ),
    );
  }

  // ─── 1. Account Section ───────────────────────────────────────────────
  Widget _buildAccountSection(User? user) {
    final l10n = AppLocalizations.of(context);
    final name = user?.name ?? l10n.settingsGuest;
    final email = user?.email ?? '';
    final avatar = user?.avatar ?? '';

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _sectionHeader(l10n.settingsAccount),
        Card(
          margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          child: ListTile(
            onTap: () => context.push('/profile'),
            leading: CircleAvatar(
              radius: 24,
              backgroundColor: AppTheme.primaryColor.withValues(alpha: 0.1),
              backgroundImage: avatar.isNotEmpty ? NetworkImage(avatar) : null,
              child: avatar.isEmpty
                  ? Text(
                      name.isNotEmpty ? name[0].toUpperCase() : '?',
                      style: const TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.primaryColor,
                      ),
                    )
                  : null,
            ),
            title: Text(
              name,
              style: const TextStyle(fontWeight: FontWeight.w600),
            ),
            subtitle: Text(email),
            trailing: const Icon(Icons.chevron_right),
          ),
        ),
        _divider(),
        ListTile(
          leading: const Icon(Icons.lock_outline, color: AppTheme.primaryColor),
          title: Text(l10n.settingsChangePassword),
          subtitle: Text(l10n.settingsChangePasswordHint),
          trailing: const Icon(Icons.chevron_right),
          onTap: () => context.push('/forgot-password'),
        ),
        const SizedBox(height: 8),
      ],
    );
  }

  // ─── 2. Notifications Section ─────────────────────────────────────────
  Widget _buildNotificationsSection() {
    final l10n = AppLocalizations.of(context);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _sectionHeader(l10n.notificationsTitle),
        Card(
          margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          child: Column(
            children: [
              SwitchListTile(
                secondary: const Icon(
                  Icons.notifications_active,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.pushNotifications),
                subtitle: Text(l10n.settingsPushHint),
                value: _pushEnabled,
                onChanged: (val) {
                  setState(() => _pushEnabled = val);
                  _savePref('pref_push_notifications', val);
                  _postNotificationPreferences();
                },
              ),
              const Divider(height: 1, indent: 56),
              SwitchListTile(
                secondary: const Icon(
                  Icons.email_outlined,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.settingsEmailNotifications),
                subtitle: Text(l10n.settingsEmailHint),
                value: _emailEnabled,
                onChanged: (val) {
                  setState(() => _emailEnabled = val);
                  _savePref('pref_email_notifications', val);
                  _postNotificationPreferences();
                },
              ),
              const Divider(height: 1, indent: 56),
              SwitchListTile(
                secondary: const Icon(
                  Icons.sms_outlined,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.settingsSmsNotifications),
                subtitle: Text(l10n.settingsSmsHint),
                value: _smsEnabled,
                onChanged: (val) {
                  setState(() => _smsEnabled = val);
                  _savePref('pref_sms_notifications', val);
                  _postNotificationPreferences();
                },
              ),
              const Divider(height: 1, indent: 56),
              ListTile(
                leading: const Icon(
                  Icons.tune_outlined,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.settingsPerType),
                subtitle: Text(l10n.settingsPerTypeHint),
                trailing: const Icon(Icons.chevron_right),
                onTap: () => context.push('/notification-preferences'),
              ),
            ],
          ),
        ),
        const SizedBox(height: 8),
      ],
    );
  }

  // ─── 3. Appearance Section ────────────────────────────────────────────
  Widget _buildAppearanceSection() {
    final l10n = AppLocalizations.of(context);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _sectionHeader(l10n.settingsAppearance),
        Card(
          margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          child: Column(
            children: [
              ListTile(
                leading: const Icon(
                  Icons.language,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.settingsLanguage),
                subtitle: Text(
                  l10n.settingsLanguageSubtitle(
                    _selectedLanguage == 'hi' ? 'हिंदी' : 'English',
                  ),
                ),
              ),
              Padding(
                padding: const EdgeInsets.only(left: 56, right: 16, bottom: 12),
                child: Row(
                  children: [
                    Expanded(child: _languageTile('English', 'en')),
                    const SizedBox(width: 12),
                    Expanded(child: _languageTile('हिंदी', 'hi')),
                  ],
                ),
              ),
              const Divider(height: 1, indent: 56),
              // Dark mode is paused: most pages hardcode light surfaces,
              // so the dark theme made content invisible. The toggle is
              // disabled until a page-by-page audit lands.
              SwitchListTile(
                secondary: const Icon(
                  Icons.light_mode,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.settingsDarkMode),
                subtitle: Text(l10n.settingsDarkModeHint),
                value: false,
                onChanged: null,
              ),
            ],
          ),
        ),
        const SizedBox(height: 8),
      ],
    );
  }

  Widget _languageTile(String label, String code, {bool comingSoon = false}) {
    final l10n = AppLocalizations.of(context);
    final isSelected = !comingSoon && _selectedLanguage == code;
    return GestureDetector(
      onTap: () {
        if (comingSoon) {
          // Only languages without translations reach this branch. Hindi is
          // selectable now (Phase 1: app shell) - see Language Settings.
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(l10n.settingsLanguageNotTranslated),
              duration: const Duration(seconds: 3),
            ),
          );
          return;
        }
        setState(() => _selectedLanguage = code);
        // Apply immediately across the app, then persist.
        LocaleController.instance.setLanguage(code);
        _postUserPreferences();
      },
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(8),
          border: Border.all(
            color: isSelected ? AppTheme.primaryColor : Colors.grey.shade300,
            width: isSelected ? 2 : 1,
          ),
          color: isSelected
              ? AppTheme.primaryColor.withValues(alpha: 0.08)
              : Colors.transparent,
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              comingSoon
                  ? Icons.hourglass_empty_rounded
                  : isSelected
                      ? Icons.radio_button_checked
                      : Icons.radio_button_unchecked,
              size: 18,
              color: isSelected ? AppTheme.primaryColor : Colors.grey,
            ),
            const SizedBox(width: 8),
            Flexible(
              child: Text(
                comingSoon ? l10n.settingsLabelSoon(label) : label,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: isSelected ? FontWeight.w600 : FontWeight.w400,
                  color: isSelected
                      ? AppTheme.primaryColor
                      : Colors.grey.shade700,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ─── 4. Privacy & Security Section ────────────────────────────────────
  Widget _buildPrivacySecuritySection() {
    final l10n = AppLocalizations.of(context);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _sectionHeader(l10n.settingsPrivacySecurity),
        Card(
          margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          child: Column(
            children: [
              SwitchListTile(
                secondary: const Icon(
                  Icons.shield_outlined,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.twoFactorTitle),
                subtitle: Text(l10n.settingsTwoFactorSubtitle),
                value: _twoFactorEnabled,
                onChanged: (val) {
                  if (val) {
                    // Mobile login does not enforce a 2FA code yet, so
                    // enabling it here would be theatre. Web portal has
                    // the real setup flow.
                    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.settingsTwoFactorSnack)));
                  } else {
                    setState(() => _twoFactorEnabled = false);
                    _savePref('pref_two_factor', false);
                  }
                },
              ),
              const Divider(height: 1, indent: 56),
              // Live toggle: the login screen's biometric unlock reads
              // pref_biometric. Enabling requires saved credentials
              // (Remember me at sign-in), since biometrics only guard
              // those — never enable it into a dead end.
              SwitchListTile(
                secondary: const Icon(
                  Icons.fingerprint,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.settingsBiometricLogin),
                subtitle: Text(l10n.settingsBiometricHint),
                value: _biometricEnabled,
                onChanged: (val) async {
                  if (val) {
                    const storage = FlutterSecureStorage();
                    final remember = await storage.read(key: 'remember_me');
                    if (!mounted) return;
                    if (remember != 'true') {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(
                          content: Text(l10n.settingsBiometricRememberFirst),
                          duration: const Duration(seconds: 3),
                        ),
                      );
                      return;
                    }
                  }
                  setState(() => _biometricEnabled = val);
                  _savePref('pref_biometric', val);
                },
              ),
              const Divider(height: 1, indent: 56),
              // App-open lock: independent of login biometrics. Requires a
              // biometric or device PIN, so the toggle refuses honestly on
              // devices with neither instead of pretending to protect.
              SwitchListTile(
                secondary: const Icon(
                  Icons.lock_outline,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.settingsAppLock),
                subtitle: Text(l10n.settingsAppLockHint),
                value: _appLockEnabled,
                onChanged: (val) async {
                  final ok = await AppLockService().setEnabled(val);
                  if (!mounted) return;
                  if (val && !ok) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(l10n.settingsNoBiometricPin),
                      ),
                    );
                    return;
                  }
                  setState(() => _appLockEnabled = val);
                },
              ),
              const Divider(height: 1, indent: 56),
              ListTile(
                leading: const Icon(
                  Icons.cleaning_services_outlined,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.settingsClearCache),
                subtitle: Text(l10n.settingsClearCacheHint),
                trailing: const Icon(Icons.chevron_right),
                onTap: _clearCache,
              ),
              const Divider(height: 1, indent: 56),
              ListTile(
                leading: const Icon(
                  Icons.notifications_off_outlined,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.settingsClearNotifHistory),
                subtitle: Text(l10n.settingsClearNotifHint),
                trailing: const Icon(Icons.chevron_right),
                onTap: _clearNotificationHistory,
              ),
              const Divider(height: 1, indent: 56),
              ListTile(
                leading: const Icon(
                  Icons.sync_problem_outlined,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.settingsRetryUploads),
                subtitle: Text(l10n.settingsRetryUploadsHint),
                trailing: const Icon(Icons.chevron_right),
                onTap: _retryPendingSync,
              ),
            ],
          ),
        ),
        const SizedBox(height: 8),
      ],
    );
  }

  // ─── 5. DPDP Privacy & Consent ────────────────────────────────────────
  Widget _buildPrivacySection() {
    final l10n = AppLocalizations.of(context);
    final deletion = _deletionRequest;
    final scheduledFor = deletion?['scheduled_for']?.toString();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _sectionHeader(l10n.settingsPrivacyConsent),
        Card(
          margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          child: Column(
            children: [
              SwitchListTile(
                secondary: const Icon(
                  Icons.campaign_outlined,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.settingsMarketingMessages),
                subtitle: Text(l10n.settingsMarketingHint),
                value: _marketingConsent,
                onChanged:
                    _privacyLoading ? null : (val) => _setMarketingConsent(val),
              ),
              const Divider(height: 1, indent: 56),
              ListTile(
                leading: const Icon(
                  Icons.download_outlined,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.settingsDownloadData),
                subtitle: Text(l10n.settingsDownloadDataHint),
                trailing: const Icon(Icons.chevron_right),
                onTap: _exportMyData,
              ),
              const Divider(height: 1, indent: 56),
              if (deletion == null)
                ListTile(
                  leading: const Icon(
                    Icons.delete_forever_outlined,
                    color: AppTheme.errorColor,
                  ),
                  title: Text(l10n.settingsRequestDeletion),
                  subtitle: Text(l10n.settingsDeletionGrace),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: _requestDeletion,
                )
              else
                ListTile(
                  leading: const Icon(
                    Icons.restore_from_trash_outlined,
                    color: AppTheme.primaryColor,
                  ),
                  title: Text(l10n.settingsCancelDeletion),
                  subtitle: Text(
                    scheduledFor != null && scheduledFor.isNotEmpty
                        ? l10n.settingsDeletionScheduledFor(scheduledFor)
                        : l10n.settingsDeletionUnderReview,
                  ),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: _cancelDeletion,
                ),
            ],
          ),
        ),
        const SizedBox(height: 8),
      ],
    );
  }

  // ─── 5. Support Section ───────────────────────────────────────────────
  Widget _buildSupportSection() {
    final l10n = AppLocalizations.of(context);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _sectionHeader(l10n.support),
        Card(
          margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          child: Column(
            children: [
              ListTile(
                leading: const Icon(
                  Icons.help_outline,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.empProfileHelpSupport),
                subtitle: Text(
                  l10n.settingsContactUsAt(AppConstants.supportPhone),
                ),
                trailing: const Icon(Icons.chevron_right),
                onTap: () async {
                  final uri = Uri.parse('tel:+91${AppConstants.supportPhone}');
                  if (await canLaunchUrl(uri)) {
                    await launchUrl(uri);
                  }
                },
              ),
              const Divider(height: 1, indent: 56),
              ListTile(
                leading: const Icon(
                  Icons.bug_report_outlined,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.settingsReportBug),
                subtitle: Text(l10n.settingsReportBugHint),
                trailing: const Icon(Icons.chevron_right),
                onTap: () async {
                  final uri = Uri(
                    scheme: 'mailto',
                    path: 'support@apsdreamhome.com',
                    query: 'subject=${l10n.settingsBugReportSubject}',
                  );
                  if (await canLaunchUrl(uri)) {
                    await launchUrl(uri);
                  }
                },
              ),
              const Divider(height: 1, indent: 56),
              ListTile(
                leading: const Icon(
                  Icons.description_outlined,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.refTermsTitle),
                trailing: const Icon(Icons.chevron_right),
                onTap: () async {
                  final uri = Uri.parse('https://apsdreamhome.com/terms');
                  if (await canLaunchUrl(uri)) {
                    await launchUrl(uri, mode: LaunchMode.externalApplication);
                  }
                },
              ),
              const Divider(height: 1, indent: 56),
              ListTile(
                leading: const Icon(
                  Icons.privacy_tip_outlined,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.privacyPolicy),
                trailing: const Icon(Icons.chevron_right),
                onTap: () async {
                  final uri = Uri.parse('https://apsdreamhome.com/privacy');
                  if (await canLaunchUrl(uri)) {
                    await launchUrl(uri, mode: LaunchMode.externalApplication);
                  }
                },
              ),
            ],
          ),
        ),
        const SizedBox(height: 8),
      ],
    );
  }

  // ─── 6. About Section ─────────────────────────────────────────────────
  Widget _buildAboutSection() {
    final l10n = AppLocalizations.of(context);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _sectionHeader(l10n.aboutSectionTitle),
        Card(
          margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          child: Column(
            children: [
              ListTile(
                leading: const Icon(
                  Icons.info_outline,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.settingsAppVersion),
                trailing: Text(
                  'v$_appVersion ($_buildNumber)',
                  style: TextStyle(color: Colors.grey.shade600, fontSize: 13),
                ),
              ),
              const Divider(height: 1, indent: 56),
              ListTile(
                leading: const Icon(Icons.business, color: AppTheme.primaryColor),
                title: const Text('APS Dream Home'),
                subtitle: Text(l10n.settingsCompanyTagline),
              ),
              const Divider(height: 1, indent: 56),
              ListTile(
                leading: const Icon(
                  Icons.location_on_outlined,
                  color: AppTheme.primaryColor,
                ),
                title: Text(l10n.settingsHeadOfficeCity),
                subtitle: Text(l10n.headOffice),
              ),
            ],
          ),
        ),
        const SizedBox(height: 8),
      ],
    );
  }

  // ─── 7. Danger Zone ───────────────────────────────────────────────────
  Widget _buildDangerZone() {
    final l10n = AppLocalizations.of(context);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _sectionHeader(l10n.settingsDangerZone),
        Card(
          margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          child: ListTile(
            leading: const Icon(
              Icons.delete_forever,
              color: AppTheme.errorColor,
            ),
            title: Text(
              l10n.settingsDeleteAccount,
              style: const TextStyle(color: AppTheme.errorColor),
            ),
            subtitle: Text(
              l10n.settingsDeleteAccountHint,
              style: const TextStyle(fontSize: 12),
            ),
            trailing: const Icon(
              Icons.chevron_right,
              color: AppTheme.errorColor,
            ),
            onTap: _deleteAccount,
          ),
        ),
      ],
    );
  }

  // ─── Helpers ──────────────────────────────────────────────────────────
  Widget _sectionHeader(String title) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 4),
      child: Text(
        title.toUpperCase(),
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          letterSpacing: 1.2,
          color: Colors.grey.shade600,
        ),
      ),
    );
  }

  Widget _divider() {
    return const Divider(height: 1, indent: 56);
  }
}
