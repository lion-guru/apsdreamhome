import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/core/services/home_widget_service.dart';

void main() {
  final now = DateTime(2026, 12, 19, 15);

  test('picks the earliest upcoming unpaid EMI', () {
    final emis = [
      {'due_date': '2027-01-05', 'amount': 25000, 'status': 'pending'},
      {'due_date': '2026-12-25', 'amount': 18000, 'status': 'pending'},
      {'due_date': '2026-12-10', 'amount': 9000, 'status': 'pending'},
    ];
    final next = HomeWidgetService.nextEmiFor(emis, now)!;
    expect(next['date'], '25 Dec 2026');
    expect(next['amount'], contains('18,000'));
  });

  test('skips paid installments', () {
    final emis = [
      {'due_date': '2026-12-20', 'amount': 1000, 'status': 'paid'},
      {'due_date': '2027-02-01', 'amount': 2000, 'status': 'pending'},
    ];
    expect(HomeWidgetService.nextEmiFor(emis, now)!['date'], '1 Feb 2027');
  });

  test('returns null when nothing is upcoming', () {
    expect(HomeWidgetService.nextEmiFor([], now), isNull);
    expect(
      HomeWidgetService.nextEmiFor([
        {'due_date': '2026-01-01', 'amount': 5, 'status': 'pending'},
      ], now),
      isNull,
    );
  });

  test('malformed rows are skipped, not fatal', () {
    final emis = [
      {'due_date': 'not-a-date', 'amount': 1},
      {'amount': 2},
      {'due_date': '2027-03-01', 'amount': 3000},
    ];
    expect(HomeWidgetService.nextEmiFor(emis, now)!['date'], '1 Mar 2027');
  });
}
