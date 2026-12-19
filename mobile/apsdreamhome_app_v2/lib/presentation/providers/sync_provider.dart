import 'package:flutter_riverpod/legacy.dart';

import '../../core/services/sync_service.dart';

final syncStateProvider = StateNotifierProvider<SyncNotifier, SyncState>((ref) {
  return SyncNotifier();
});

class SyncNotifier extends StateNotifier<SyncState> {
  SyncNotifier() : super(const SyncState.initial());

  Future<void> refreshStatus() async {
    try {
      final counts = await SyncService().getQueueCounts();
      state = SyncState.pending(
        counts['pending'] ?? 0,
        failed: counts['failed'] ?? 0,
      );
    } catch (e) {
      state = SyncState.error(e.toString());
    }
  }

  Future<void> sync() async {
    try {
      state = const SyncState.syncing();
      await SyncService().performSync();
      await refreshStatus();
    } catch (e) {
      state = SyncState.error(e.toString());
    }
  }

  /// Re-queues failed uploads (bounded) and syncs immediately.
  Future<void> retryFailed() async {
    try {
      state = const SyncState.syncing();
      await SyncService().retryFailedItems();
      await SyncService().performSync();
      await refreshStatus();
    } catch (e) {
      state = SyncState.error(e.toString());
    }
  }
}
