import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart' show kDebugMode, kReleaseMode;
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:hive_flutter/hive_flutter.dart';
import 'package:firebase_core/firebase_core.dart';
import 'dart:async';

import 'app.dart';
import 'firebase_options.dart';
import 'core/constants/app_constants.dart';
import 'core/utils/logger.dart';
import 'core/services/api_service.dart';
import 'core/services/base_url_resolver.dart';
import 'core/services/database_helper.dart';
import 'core/services/notification_service.dart';
import 'core/services/background_sync_service.dart';
import 'core/services/crash_report_service.dart';
import 'core/services/sync_service.dart';
import 'data/repositories/property_repository.dart';
import 'data/repositories/auth_repository.dart';
import 'presentation/providers/property_providers.dart';
import 'presentation/widgets/auth_bridge_widget.dart';

void main() async {
  final crashReporter = CrashReportService();

  // Suppress ONLY the known-harmless GoRouter + Riverpod InheritedModel assertion
  // (Riverpod InheritedWidget vs GoRouter InheritedModel conflict; in release
  // mode assertions are stripped, so this only affects debug builds).
  // All other errors - including Navigator assertions like the duplicate page
  // key '!keyReservation.contains(key)' - must stay loud.
  final originalOnError = FlutterError.onError;
  FlutterError.onError = (details) {
    final msg = details.exception.toString();
    if (msg.contains('_dependents.isEmpty')) {
      return;
    }
    // Include Flutter's own widget-location info so layout errors (RenderFlex
    // overflow, invisible ListTile ink, ...) are actionable. error_context is a
    // 255-char DB column, so collapse whitespace and truncate.
    final ctx = details.context?.toString() ?? '';
    final info = details.informationCollector?.call().map((n) => n.toString()).join(' ') ?? '';
    final combined = ('FlutterError.onError | $ctx $info').replaceAll(RegExp(r'\s+'), ' ').trim();
    final errorContext = combined.length > 250 ? combined.substring(0, 250) : combined;

    // Report crash to backend (best-effort, never block)
    crashReporter.reportCrash(
      errorMessage: details.exception.toString(),
      errorType: details.exception.runtimeType.toString(),
      stackTrace: details.stack?.toString(),
      errorContext: errorContext,
    );
    originalOnError?.call(details);
  };
  // Never hide any error widget behind a shrink - it made a whole class of
  // push failures invisible. Debug/profile builds keep the full error
  // surface; release builds show a friendly message instead of raw
  // exception text to end users.
  ErrorWidget.builder = (FlutterErrorDetails details) {
    if (kReleaseMode) {
      return const Material(
        child: Center(
          child: Padding(
            padding: EdgeInsets.all(24),
            child: Text(
              'Something went wrong.\nPlease restart the app.',
              textAlign: TextAlign.center,
            ),
          ),
        ),
      );
    }
    return ErrorWidget(details.exception);
  };

  runZonedGuarded(() async {
    WidgetsFlutterBinding.ensureInitialized();

    // Initialize Hive once, before any service opens a box (crash reporter,
    // notification inbox, EMI cache). Without this a box opened from a
    // background path throws HiveError before StorageService's lazy
    // fallback can help - the recurring crash seen in app_crash_reports.
    try {
      await Hive.initFlutter();
    } catch (e) {
      AppLogger.warning('Hive init failed: $e');
    }

    // Initialize crash reporter
    await crashReporter.initialize();

    // Initialize base URL from --dart-define or platform detection
    AppConstants.initBaseUrl();

    // Auto-switch: probe the local PC XAMPP (same LAN → zero ngrok quota).
    // Started here but awaited just before ApiService.initialize() so it
    // runs in parallel with the Firebase init below.
    final baseUrlReady = BaseUrlResolver.resolve();

    // Initialize Firebase
    try {
      await Firebase.initializeApp(
        options: DefaultFirebaseOptions.currentPlatform,
      );
    } catch (e) {
      AppLogger.warning('Firebase init failed (emulator/GMS missing): $e');
    }

    AppLogger.setup(debugMode: kDebugMode);

    try {
      final apiService = ApiService();
      final dbHelper = DatabaseHelper();
      try {
        await baseUrlReady;
      } catch (_) {
        // Resolver never rethrows; belt-and-suspenders so a probe failure
        // can never block API init (build URL is always a valid fallback).
      }
      await apiService.initialize();
      await dbHelper.database;

      try {
        final notificationService = NotificationService();
        await notificationService.initialize();
      } catch (e) {
        AppLogger.warning('NotificationService init failed: $e');
      }

      // Register background tasks (EMI tracker, full sync, sync-queue drain).
      try {
        await BackgroundSyncService.initialize();
      } catch (e) {
        AppLogger.warning('BackgroundSyncService init failed: $e');
      }

      // In-app sync loop: periodic drain + immediate drain on reconnect.
      try {
        await SyncService.initialize();
      } catch (e) {
        AppLogger.warning('SyncService init failed: $e');
      }

      // Retry any unsent crash reports from previous sessions
      try {
        await crashReporter.retryPendingReports();
      } catch (e) {
        AppLogger.warning('Crash report retry failed: $e');
      }

      const secureStorage = FlutterSecureStorage();

      runApp(
        ProviderScope(
          overrides: [
            propertyRepositoryProvider.overrideWith(
              (ref) => PropertyRepository(apiService, dbHelper),
            ),
            authRepositoryProvider.overrideWith(
              (ref) => AuthRepository(apiService, dbHelper, secureStorage),
            ),
          ],
          child: const AuthBridgeWidget(child: APSDreamHomeApp()),
        ),
      );
    } catch (e, stackTrace) {
      AppLogger.error('App initialization failed', e, stackTrace);
      // Report crash
      await crashReporter.reportCrash(
        errorMessage: e.toString(),
        errorType: e.runtimeType.toString(),
        stackTrace: stackTrace.toString(),
        errorContext: 'main_init',
      );
      runApp(
        MaterialApp(
          home: Scaffold(
            body: Center(child: Text('Failed to initialize app: $e')),
          ),
        ),
      );
    }
  }, (error, stack) {
    // Catch unhandled async exceptions
    AppLogger.error('Unhandled exception', error, stack);
    crashReporter.reportCrash(
      errorMessage: error.toString(),
      errorType: error.runtimeType.toString(),
      stackTrace: stack.toString(),
      errorContext: 'runZonedGuarded',
    );
  });
}
