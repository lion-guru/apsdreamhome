import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/core/services/notification_service.dart';

void main() {
  Map<String, dynamic> entry(String id) => {
    'id': id,
    'title': 'Title $id',
    'body': 'Body',
    'type': 'lead',
    'created_at': '2026-12-19T10:00:00.000',
    'is_read': false,
  };

  test('parses every valid spool line', () {
    final lines = [jsonEncode(entry('1')), jsonEncode(entry('2'))];
    final parsed = NotificationService.parseSpoolLines(lines);
    expect(parsed.map((e) => e['id']), ['1', '2']);
  });

  test('skips blank lines', () {
    final parsed = NotificationService.parseSpoolLines([
      '',
      '   ',
      jsonEncode(entry('1')),
    ]);
    expect(parsed, hasLength(1));
  });

  test('a torn line is skipped without losing the rest', () {
    final lines = [
      jsonEncode(entry('1')),
      '{"id":"2","title":"torn',
      jsonEncode(entry('3')),
    ];
    final parsed = NotificationService.parseSpoolLines(lines);
    expect(parsed.map((e) => e['id']), ['1', '3']);
  });

  test('non-map JSON is ignored', () {
    final parsed = NotificationService.parseSpoolLines(['[1,2,3]', '"text"']);
    expect(parsed, isEmpty);
  });
}
