import 'package:connectivity_plus/connectivity_plus.dart';

import 'database_helper.dart';

/// Small helper for screens that want to keep a user action when the
/// device is offline instead of losing it.
///
/// Deliberately only queues when connectivity is definitively absent: an
/// online error may mean the server already processed the request, and
/// replaying it later could duplicate the action.
class OfflineQueueService {
  Future<bool> isOffline() async {
    try {
      final result = await Connectivity().checkConnectivity();
      return result.isEmpty || result.contains(ConnectivityResult.none);
    } catch (_) {
      // Unknown -> treat as online (never queue a possibly-processed call).
      return false;
    }
  }

  /// Saves the action to the offline sync queue when offline.
  /// Returns true only when it was actually queued.
  Future<bool> enqueueIfOffline({
    required String entityType,
    required String entityId,
    required Map<String, dynamic> data,
    String action = 'create',
  }) async {
    if (!await isOffline()) return false;
    return enqueue(
      entityType: entityType,
      entityId: entityId,
      data: data,
      action: action,
    );
  }

  /// Queues unconditionally. Only for callers that already decided it is
  /// safe (e.g. after copying a file they want to keep).
  Future<bool> enqueue({
    required String entityType,
    required String entityId,
    required Map<String, dynamic> data,
    String action = 'create',
  }) async {
    try {
      await DatabaseHelper().addToSyncQueue(
        entityType: entityType,
        entityId: entityId,
        action: action,
        data: data,
      );
      return true;
    } catch (_) {
      return false;
    }
  }
}
