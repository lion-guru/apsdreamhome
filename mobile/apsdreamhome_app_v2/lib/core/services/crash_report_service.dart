import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'package:package_info_plus/package_info_plus.dart';

import '../constants/app_constants.dart';
import 'storage_service.dart';

/// Crash reporting service for APS Dream Home mobile app.
/// Captures unhandled exceptions and sends them to the backend for admin review.
class CrashReportService {
  static final CrashReportService _instance = CrashReportService._internal();
  factory CrashReportService() => _instance;
  CrashReportService._internal();

  final StorageService _storage = StorageService();

  /// Maximum number of unsent crash reports to keep locally.
  static const int _maxLocalReports = 20;

  /// Key used to store unsent crash reports in local storage.
  static const String _unsentReportsKey = 'crash_reports_unsent';

  /// Whether the service has been initialized.
  bool _initialized = false;

  /// App version (set during init).
  String _appVersion = '';
  String _deviceModel = '';
  String _osVersion = '';
  String _deviceId = '';

  /// Initialize the crash reporting service.
  Future<void> initialize() async {
    if (_initialized) return;

    try {
      final packageInfo = await PackageInfo.fromPlatform();
      _appVersion = '${packageInfo.version}+${packageInfo.buildNumber}';

      // Platform-derived device info (no extra plugin dependency).
      if (Platform.isAndroid) {
        _deviceModel = 'Android Device';
        _osVersion = 'Android';
      } else if (Platform.isIOS) {
        _deviceModel = 'iPhone';
        _osVersion = 'iOS';
      } else {
        _deviceModel = Platform.operatingSystem;
        _osVersion = Platform.operatingSystemVersion;
      }
      _deviceId = Platform.localHostname;

      _initialized = true;
    } catch (e) {
      debugPrint('CrashReportService init error: $e');
    }
  }

  /// Report a crash to the backend (or store locally for retry).
  Future<void> reportCrash({
    required String errorMessage,
    required String errorType,
    String? stackTrace,
    String? errorContext,
  }) async {
    if (!_initialized) {
      await initialize();
    }

    final report = {
      'error_message': errorMessage,
      'error_type': errorType,
      'stack_trace': stackTrace,
      'error_context': errorContext ?? 'unknown',
      'app_version': _appVersion,
      'platform': Platform.isAndroid ? 'android' : (Platform.isIOS ? 'ios' : Platform.operatingSystem),
      'os_version': _osVersion,
      'device_model': _deviceModel,
      'device_id': _deviceId,
      'occurred_at': DateTime.now().toUtc().toIso8601String(),
    };

    final sent = await _sendReport(report);
    if (!sent) {
      await _storeLocalReport(report);
    }
  }

  /// Retry sending any locally stored crash reports.
  Future<void> retryPendingReports() async {
    final pending = await _getLocalReports();
    if (pending.isEmpty) return;

    final remaining = <Map<String, dynamic>>[];
    for (final report in pending) {
      final sent = await _sendReport(report);
      if (!sent) {
        remaining.add(report);
      }
    }

    await _saveLocalReports(remaining);
  }

  /// Send a single report to the backend. Returns true on success.
  Future<bool> _sendReport(Map<String, dynamic> report) async {
    try {
      final uri = Uri.parse(
        '${AppConstants.baseUrl}/api/v2/mobile/crash/report',
      );

      final response = await http
          .post(
            uri,
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode(report),
          )
          .timeout(const Duration(seconds: 15));

      return response.statusCode == 200 || response.statusCode == 201;
    } catch (_) {
      return false;
    }
  }

  /// Store a report locally for later retry.
  Future<void> _storeLocalReport(Map<String, dynamic> report) async {
    final reports = await _getLocalReports();
    reports.add(report);

    while (reports.length > _maxLocalReports) {
      reports.removeAt(0);
    }

    await _saveLocalReports(reports);
  }

  Future<List<Map<String, dynamic>>> _getLocalReports() async {
    try {
      final raw = _storage.getCachedData(_unsentReportsKey);
      if (raw is String && raw.isNotEmpty) {
        final decoded = jsonDecode(raw);
        if (decoded is List) {
          return decoded.cast<Map<String, dynamic>>();
        }
      }
      return [];
    } catch (_) {
      return [];
    }
  }

  Future<void> _saveLocalReports(List<Map<String, dynamic>> reports) async {
    try {
      await _storage.cacheData(_unsentReportsKey, jsonEncode(reports));
    } catch (_) {
      // Silently fail - can't crash the crash reporter
    }
  }
}