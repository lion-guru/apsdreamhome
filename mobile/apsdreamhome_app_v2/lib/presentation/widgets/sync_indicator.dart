import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/providers/connectivity_provider.dart';
import '../providers/sync_provider.dart';

class SyncIndicator extends ConsumerWidget {
  const SyncIndicator({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final syncState = ref.watch(syncStateProvider);
    final isOnline = ref.watch(isOnlineProvider);
    final failedCount = syncState.failedCount ?? 0;

    return Container(
      padding: const EdgeInsets.all(8),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.9),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: Colors.grey.shade300),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (isOnline) ...[
            if (syncState.isSyncing) ...[
              const SizedBox(
                width: 16,
                height: 16,
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
              const SizedBox(width: 8),
              const Text(
                'Syncing...',
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w500,
                ),
              ),
            ] else if (syncState.isPending) ...[
              const Icon(
                Icons.sync_problem,
                size: 16,
                color: Colors.orange,
              ),
              const SizedBox(width: 4),
              Text(
                '${syncState.pendingCount}',
                style: const TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w500,
                  color: Colors.orange,
                ),
              ),
            ] else ...[
              const Icon(
                Icons.cloud_done,
                size: 16,
                color: Colors.green,
              ),
              const SizedBox(width: 4),
              const Text(
                'Synced',
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w500,
                  color: Colors.green,
                ),
              ),
            ],
            if (failedCount > 0) ...[
              const SizedBox(width: 8),
              Tooltip(
                message: 'Failed uploads - tap to retry',
                child: InkWell(
                  borderRadius: BorderRadius.circular(10),
                  onTap: () => _retryFailed(context, ref),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(
                        Icons.error_outline,
                        size: 16,
                        color: Colors.red,
                      ),
                      const SizedBox(width: 4),
                      Text(
                        '$failedCount failed',
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w500,
                          color: Colors.red,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ] else ...[
            const Icon(
              Icons.cloud_off,
              size: 16,
              color: Colors.grey,
            ),
            const SizedBox(width: 4),
            const Text(
              'Offline',
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w500,
                color: Colors.grey,
              ),
            ),
          ],
        ],
      ),
    );
  }

  Future<void> _retryFailed(BuildContext context, WidgetRef ref) async {
    final messenger = ScaffoldMessenger.maybeOf(context);
    await ref.read(syncStateProvider.notifier).retryFailed();
    messenger?.showSnackBar(
      const SnackBar(content: Text('Retrying failed uploads...')),
    );
  }
}
