// Pure unit tests for the sync-queue error formatter.
// No native sqflite needed: formatQueueError is a static pure helper.
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/core/services/sync_service.dart';

void main() {
  group('SyncService.formatQueueError', () {
    test('keeps short messages readable', () {
      expect(SyncService.formatQueueError('boom'), 'boom');
      expect(
        SyncService.formatQueueError(Exception('boom')),
        'Exception: boom',
      );
    });

    test('truncates long messages to maxStoredErrorLength', () {
      final result = SyncService.formatQueueError('x' * 2000);
      expect(result.length, SyncService.maxStoredErrorLength);
      expect(result.endsWith('...'), isTrue);
    });

    test('redacts bearer tokens', () {
      final result = SyncService.formatQueueError(
        'DioException: 401 Unauthorized header Bearer abc.def-123',
      );
      expect(result.contains('abc.def-123'), isFalse);
      expect(result.contains('Bearer ***'), isTrue);
    });

    test('redacts token, password and api key params', () {
      final result = SyncService.formatQueueError(
        'GET /sync?token=supersecret&password=hunter2&api_key=abc123 failed',
      );
      expect(result.contains('supersecret'), isFalse);
      expect(result.contains('hunter2'), isFalse);
      expect(result.contains('abc123'), isFalse);
      expect(result.contains('token=***'), isTrue);
    });
  });
}
