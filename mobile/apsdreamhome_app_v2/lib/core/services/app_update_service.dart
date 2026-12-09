import 'dart:developer' as developer;
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';
import '../constants/app_constants.dart';

/// App Update Checker Service
/// Checks for new app versions and prompts update
class AppUpdateService {
  static final AppUpdateService _instance = AppUpdateService._internal();
  factory AppUpdateService() => _instance;
  AppUpdateService._internal();

  String _currentVersion = '';
  String _latestVersion = '';
  String? _updateUrl;
  String? _apkUrl;
  String? _releaseNotes;
  bool _isUpdateRequired = false;

  /// Backend API endpoint for version check
  String get _versionCheckUrl =>
      '${AppConstants.baseUrl.replaceAll(RegExp(r'/+$'), '')}/api/v1/app/version';

  /// Play Store URL
  final String _playStoreUrl =
      'https://play.google.com/store/apps/details?id=com.apsdreamhomes.mobileapp';

  /// App Store URL
  final String _appStoreUrl =
      'https://apps.apple.com/app/aps-dream-home/id1234567890';

  /// Direct Website APK Download URL
  String get _directApkUrl =>
      '${AppConstants.baseUrl.replaceAll(RegExp(r'/+$'), '')}/downloads/apsdreamhome-latest.apk';

  /// Initialize
  Future<void> initialize() async {
    final packageInfo = await PackageInfo.fromPlatform();
    _currentVersion = packageInfo.version;
    developer.log('Current version: $_currentVersion',
        name: 'AppUpdateService');
  }

  /// Check for updates
  Future<UpdateCheckResult> checkForUpdate() async {
    try {
      if (_currentVersion.isEmpty) {
        await initialize();
      }

      // Call backend API
      final response = await http.get(
        Uri.parse(
            '$_versionCheckUrl?platform=${Platform.isIOS ? 'ios' : 'android'}&current_version=$_currentVersion'),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body) as Map<String, dynamic>;
        _latestVersion = data['latest_version']?.toString() ?? _currentVersion;
        _updateUrl = data['update_url'] as String?;
        _apkUrl = (data['apk_url'] as String?) ?? _directApkUrl;
        _releaseNotes = data['release_notes'] as String?;
        _isUpdateRequired = data['force_update'] == true || data['force_update'] == 1 || data['force_update'] == '1';

        final needsUpdate = _shouldUpdate(_currentVersion, _latestVersion);

        return UpdateCheckResult(
          needsUpdate: needsUpdate,
          isRequired: _isUpdateRequired,
          currentVersion: _currentVersion,
          latestVersion: _latestVersion,
          releaseNotes: _releaseNotes,
          updateUrl: _updateUrl ?? _getStoreUrl(),
          apkUrl: _apkUrl,
        );
      }

      return UpdateCheckResult(
        needsUpdate: false,
        currentVersion: _currentVersion,
        latestVersion: _currentVersion,
      );
    } catch (e) {
      developer.log('Update check error: $e', name: 'AppUpdateService');
      return UpdateCheckResult(
        needsUpdate: false,
        currentVersion: _currentVersion,
        latestVersion: _currentVersion,
        error: e.toString(),
      );
    }
  }

  /// Compare versions
  bool _shouldUpdate(String current, String latest) {
    try {
      final currentParts = current.split('.').map(int.parse).toList();
      final latestParts = latest.split('.').map(int.parse).toList();

      for (int i = 0; i < latestParts.length; i++) {
        final currentPart = i < currentParts.length ? currentParts[i] : 0;
        final latestPart = i < latestParts.length ? latestParts[i] : 0;

        if (latestPart > currentPart) return true;
        if (latestPart < currentPart) return false;
      }

      return false;
    } catch (e) {
      return false;
    }
  }

  /// Get appropriate store URL
  String _getStoreUrl() {
    if (Platform.isIOS) return _appStoreUrl;
    return _playStoreUrl;
  }

  /// Open store for update
  Future<void> openStore() async {
    final url = _updateUrl ?? _getStoreUrl();
    final uri = Uri.parse(url);

    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  /// Open direct APK download URL
  Future<void> openApkDownload() async {
    final url = _apkUrl ?? _directApkUrl;
    final uri = Uri.parse(url);

    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  /// One-liner to check and show dialog if update available
  Future<void> checkAndShowDialog(BuildContext context) async {
    final result = await checkForUpdate();
    if (result.needsUpdate && context.mounted) {
      await showUpdateDialog(context, result);
    }
  }

  /// Show update dialog
  Future<void> showUpdateDialog(
      BuildContext context, UpdateCheckResult result) async {
    if (!result.needsUpdate) return;

    await showDialog(
      context: context,
      barrierDismissible: !result.isRequired,
      builder: (context) => PopScope(
        canPop: !result.isRequired,
        child: AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          title: Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: (result.isRequired ? Colors.red : const Color(0xFF0D6EFD)).withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Icon(
                  result.isRequired ? Icons.warning_amber_rounded : Icons.system_update_rounded,
                  color: result.isRequired ? Colors.red : const Color(0xFF0D6EFD),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      result.isRequired ? 'अनिवार्य अपडेट (Update Required)' : 'नया वर्ज़न उपलब्ध है!',
                      style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                    ),
                    Text(
                      'v${result.currentVersion} → v${result.latestVersion}',
                      style: const TextStyle(fontSize: 12, color: Colors.grey),
                    ),
                  ],
                ),
              ),
            ],
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (result.releaseNotes != null && result.releaseNotes!.isNotEmpty) ...[
                const Text(
                  'नया क्या है (What\'s New):',
                  style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                ),
                const SizedBox(height: 6),
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: Colors.grey.shade100,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    result.releaseNotes!,
                    style: const TextStyle(fontSize: 13, height: 1.4),
                  ),
                ),
                const SizedBox(height: 12),
              ],
              const Text(
                'बेहतर अनुभव और नए फीचर्स के लिए अभी ऐप को अपडेट करें।',
                style: TextStyle(fontSize: 12, color: Colors.black87),
              ),
            ],
          ),
          actions: [
            if (!result.isRequired)
              TextButton(
                onPressed: () => Navigator.pop(context),
                child: const Text('बाद में (Later)', style: TextStyle(color: Colors.grey)),
              ),
            ElevatedButton.icon(
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF0D6EFD),
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
              ),
              onPressed: () {
                openStore();
                if (!result.isRequired) {
                  Navigator.pop(context);
                }
              },
              icon: const Icon(Icons.play_arrow_rounded, size: 18),
              label: const Text('Play Store से अपडेट करें'),
            ),
          ],
        ),
      ),
    );
  }

  /// Getters
  String get currentVersion => _currentVersion;
  String get latestVersion => _latestVersion;
  bool get isUpdateRequired => _isUpdateRequired;
}

/// Update check result
class UpdateCheckResult {
  final bool needsUpdate;
  final bool isRequired;
  final String currentVersion;
  final String latestVersion;
  final String? releaseNotes;
  final String? updateUrl;
  final String? apkUrl;
  final String? error;

  UpdateCheckResult({
    required this.needsUpdate,
    this.isRequired = false,
    required this.currentVersion,
    required this.latestVersion,
    this.releaseNotes,
    this.updateUrl,
    this.apkUrl,
    this.error,
  });
}
