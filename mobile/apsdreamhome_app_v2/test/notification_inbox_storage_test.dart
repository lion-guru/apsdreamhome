import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:hive/hive.dart';

import 'package:apsdreamhome_app_v2/core/services/storage_service.dart';

void main() {
  late Directory tempDir;

  setUp(() async {
    tempDir = await Directory.systemTemp.createTemp('aps_hive_test_');
    Hive.init(tempDir.path);
  });

  tearDown(() async {
    await Hive.close();
    try {
      await tempDir.delete(recursive: true);
    } catch (_) {
      // Windows may hold the box file briefly; cleanup is best-effort.
    }
  });

  test('openBox reuses an open box and round-trips a notification map',
      () async {
    final box = await StorageService().openBox('notifications_inbox_test');
    expect(box, isNotNull);

    final entry = <String, dynamic>{
      'id': 'abc123',
      'title': 'Payment received',
      'body': 'Your EMI payment was received.',
      'type': 'payment',
      'data': <String, dynamic>{'type': 'payment', 'id': '42'},
      'created_at': '2026-12-19T10:00:00.000',
      'is_read': false,
    };
    await box!.put('abc123', entry);
    expect(box.get('abc123')?['title'], 'Payment received');

    final again = await StorageService().openBox('notifications_inbox_test');
    expect(again, same(box));
    expect(again!.get('abc123')?['is_read'], false);
  });
}
