import 'package:workmanager/workmanager.dart';
import 'package:flutter/foundation.dart';
import '../services/api_service.dart';
import '../services/base_url_resolver.dart';
import '../services/database_helper.dart';
import '../services/sync_service.dart';

/// Background sync for Associate EMI Tracker
/// Runs every 15 minutes when online
class BackgroundSyncService {
  static const String _emiSyncTask = 'emiTrackerSync';
  static const String _fullSyncTask = 'fullDataSync';
  static const String _syncQueueDrainTask = 'syncQueueDrain';

  static Future<void> initialize() async {
    await Workmanager().initialize(
      callbackDispatcher,

    );
    
    // Register periodic tasks
    await _registerPeriodicTasks();
  }

  static Future<void> _registerPeriodicTasks() async {
    // EMI Tracker sync every 15 minutes
    await Workmanager().registerPeriodicTask(
      _emiSyncTask,
      _emiSyncTask,
      frequency: const Duration(minutes: 15),
      constraints: Constraints(
        networkType: NetworkType.connected,
      ),
    );

    // Full data sync every hour
    await Workmanager().registerPeriodicTask(
      _fullSyncTask,
      _fullSyncTask,
      frequency: const Duration(hours: 1),
      constraints: Constraints(
        networkType: NetworkType.connected,
      ),
    );

    // Offline form-sync queue drain every 15 minutes
    await Workmanager().registerPeriodicTask(
      _syncQueueDrainTask,
      _syncQueueDrainTask,
      frequency: const Duration(minutes: 15),
      constraints: Constraints(
        networkType: NetworkType.connected,
      ),
    );
  }

  // Workmanager spawns this in a separate background isolate. Without the
  // entry-point pragma, release-mode tree shaking strips it and the engine
  // fails with "Dart_LookupLibrary: background_sync_service.dart not found".
  @pragma('vm:entry-point')
  static void callbackDispatcher() {
    Workmanager().executeTask((task, inputData) async {
      switch (task) {
        case _emiSyncTask:
          return await _syncEmiTracker();
        case _fullSyncTask:
          return await _syncAllData();
        case _syncQueueDrainTask:
          return await _drainSyncQueue();
        default:
          return false;
      }
    });
  }

  static Future<bool> _syncEmiTracker() async {
    try {
      final api = ApiService();
      // Background isolate starts fresh: re-probe local PC vs build URL.
      await BaseUrlResolver.resolve();
      await api.initialize();

      // Check if we have a valid token
      final token = await api.getToken();
      if (token == null) return false;

      final result = await api.refreshAssociateEmiTracker();
      debugPrint('Background EMI sync completed: ${result.length} records');
      return true;
    } catch (e) {
      debugPrint('Background EMI sync failed: $e');
      return false;
    }
  }

  static Future<bool> _syncAllData() async {
    try {
      final api = ApiService();
      // Background isolate starts fresh: re-probe local PC vs build URL.
      await BaseUrlResolver.resolve();
      await api.initialize();

      final token = await api.getToken();
      if (token == null) return false;

      // Sync EMI tracker
      await api.refreshAssociateEmiTracker();
      
      // Sync other data if needed
      // await api.getAssociateBookings();
      // await api.getCommissions();
      
      debugPrint('Full background sync completed');
      return true;
    } catch (e) {
      debugPrint('Full background sync failed: $e');
      return false;
    }
  }

  /// Drains pending rows of the offline form-sync queue.
  /// The background isolate starts empty, so everything used here is
  /// initialized locally first. Returns false honestly on failure.
  static Future<bool> _drainSyncQueue() async {
    try {
      // Background isolate starts fresh: re-probe local PC vs build URL.
      await BaseUrlResolver.resolve();
      await ApiService().initialize();
      await DatabaseHelper().database;

      final result = await SyncService().performSync();
      debugPrint('Background sync queue drain: ${result.message}');
      return result.success;
    } catch (e) {
      debugPrint('Background sync queue drain failed: $e');
      return false;
    }
  }

  // Manual trigger for immediate sync
  static Future<void> triggerEmiSyncNow() async {
    await Workmanager().registerOneOffTask(
      '${_emiSyncTask}_now',
      _emiSyncTask,
      constraints: Constraints(
        networkType: NetworkType.connected,
      ),
    );
  }

  // Cancel all tasks
  static Future<void> cancelAll() async {
    await Workmanager().cancelAll();
  }
}