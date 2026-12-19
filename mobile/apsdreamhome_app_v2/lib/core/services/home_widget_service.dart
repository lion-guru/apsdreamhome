import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:intl/intl.dart';

import 'storage_service.dart';

/// Pushes the next unpaid EMI to the Android home-screen widget.
///
/// The widget itself never computes anything - it renders exactly the
/// title/date/amount stored by the native side, so a wrong number here is
/// visible and fixable, never invented by the widget.
class HomeWidgetService {
  static const MethodChannel _channel =
      MethodChannel('apsdreamhome/home_widget');

  /// Reads the cached EMI tracker data and updates the widget with the
  /// earliest upcoming unpaid installment. No-op on non-Android platforms,
  /// when the cache is empty, or when no widget host is available.
  Future<void> syncFromEmiCache() async {
    if (defaultTargetPlatform != TargetPlatform.android) return;

    final emis = StorageService().getCachedEmiData();
    if (emis == null || emis.isEmpty) return;

    final next = nextEmiFor(emis, DateTime.now());
    await _push(
      title: 'Next EMI',
      date: next?['date'] ?? 'No upcoming EMI',
      amount: next?['amount'] ?? '',
    );
  }

  /// Pure selection of the earliest upcoming unpaid EMI, formatted for the
  /// widget. Returns null when nothing is upcoming. Exposed for unit tests -
  /// the widget must never be the only place this logic lives.
  static Map<String, String>? nextEmiFor(
    List<Map<String, dynamic>> emis,
    DateTime now,
  ) {
    final today = DateTime(now.year, now.month, now.day);

    Map<String, dynamic>? next;
    DateTime? nextDue;
    for (final emi in emis) {
      final due = DateTime.tryParse('${emi['due_date'] ?? ''}');
      if (due == null) continue;
      final status = '${emi['status'] ?? ''}'.toLowerCase();
      if (status == 'paid' || status == 'completed' || status == 'settled') {
        continue;
      }
      if (due.isBefore(today)) continue;
      if (nextDue == null || due.isBefore(nextDue)) {
        next = emi;
        nextDue = due;
      }
    }

    if (next == null || nextDue == null) return null;

    final amount = double.tryParse('${next['amount'] ?? 0}') ?? 0;
    return {
      'date': DateFormat('d MMM yyyy').format(nextDue),
      'amount': NumberFormat.currency(
        locale: 'en_IN',
        symbol: '₹',
        decimalDigits: 0,
      ).format(amount),
    };
  }

  Future<void> _push({
    required String title,
    required String date,
    required String amount,
  }) async {
    try {
      await _channel.invokeMethod('updateNextEmi', {
        'title': title,
        'date': date,
        'amount': amount,
      });
    } on MissingPluginException {
      // No widget host / older build - silent, feature is optional.
    } on PlatformException {
      // Widget updates are best-effort and must never break the EMI screen.
    }
  }
}
