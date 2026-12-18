import 'package:flutter_test/flutter_test.dart';
import 'package:flutter/material.dart';

import 'package:apsdreamhome_app_v2/core/services/admin_menu_service.dart';

AdminMenuEntry entry(String url, [String section = 'crm', int order = 0]) =>
    AdminMenuEntry(
      id: '1',
      name: 'Item for $url',
      url: url,
      section: section,
      orderIndex: order,
    );

void main() {
  group('filterAppMenuEntries', () {
    // Contract changed: the drawer mirrors the web sidebar completely.
    // Implemented screens resolve natively; the rest stay visible as
    // honest website entries instead of being silently dropped.
    test('keeps every granted entry, implemented or web-only', () {
      final entries = [
        entry('/admin/crm'),
        entry('/admin/iot/devices'), // no native data screen, not a dashboard
        entry('/admin/bookings', 'sales', 5),
      ];
      final filtered = filterAppMenuEntries(entries);
      expect(
        filtered.map((e) => e.url),
        ['/admin/crm', '/admin/iot/devices', '/admin/bookings'],
      );
      expect(isNativeEntry(entries[0]), isTrue);
      expect(isNativeEntry(entries[1]), isFalse);
      // No native data screen -> the entry's native section hub, not ''.
      expect(routeForEntry(entries[1]), '/admin/sections/crm');
    });

    test('preserves server (DB) order', () {
      final entries = [
        entry('/admin/bookings', 'sales', 1),
        entry('/admin/crm', 'crm', 2),
        entry('/admin', 'main', 0),
      ];
      expect(filterAppMenuEntries(entries).map((e) => e.url), ['/admin/bookings', '/admin/crm', '/admin']);
    });

    test('keeps web-only entries instead of dropping everything', () {
      final entries = [entry('/admin/ivr-flows'), entry('/admin/rag')];
      expect(filterAppMenuEntries(entries).length, 2);
    });
  });

  group('entry mappings', () {
    test('aliases resolve to app routes and icons', () {
      expect(routeForEntry(entry('/admin/crm')), '/admin/crm');
      expect(iconForEntry(entry('/admin/crm')), isA<IconData>());
      expect(routeForEntry(entry('/admin/payout-batches', 'finance')), '/admin/payout-batches');
    });

    test('section labels are human readable', () {
      expect(adminSectionLabel('ai_tech'), 'AI & TECH');
      expect(adminSectionLabel('township_ops'), 'TOWNSHIP OPS');
      expect(adminSectionLabel('mysterious'), 'MYSTERIOUS');
    });
  });
}
