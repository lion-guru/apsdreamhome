import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/core/utils/notification_category.dart';

void main() {
  group('categoryForType', () {
    test('maps lead aliases', () {
      expect(categoryForType('lead'), NotificationCategory.lead);
      expect(categoryForType('lead_assigned'), NotificationCategory.lead);
      expect(categoryForType('LEAD_UPDATE'), NotificationCategory.lead);
    });

    test('maps payment aliases (payment / emi / commission / payout)', () {
      expect(categoryForType('payment_received'), NotificationCategory.payment);
      expect(categoryForType('emi_due'), NotificationCategory.payment);
      expect(categoryForType('commission_earned'), NotificationCategory.payment);
      expect(categoryForType('payout_processed'), NotificationCategory.payment);
    });

    test('maps complaint aliases (complaint / support / ticket)', () {
      expect(categoryForType('complaint'), NotificationCategory.complaint);
      expect(categoryForType('ticket_update'), NotificationCategory.complaint);
      expect(categoryForType('support'), NotificationCategory.complaint);
    });

    test('maps document aliases (document / kyc)', () {
      expect(categoryForType('document_ready'), NotificationCategory.document);
      expect(categoryForType('kyc_rejected'), NotificationCategory.document);
    });

    test('maps booking aliases (booking / property / plot)', () {
      expect(categoryForType('booking_confirmed'), NotificationCategory.booking);
      expect(categoryForType('property_alert'), NotificationCategory.booking);
      expect(categoryForType('new_plot_available'), NotificationCategory.booking);
    });

    test('unknown and system types fall back to system', () {
      expect(categoryForType('system'), NotificationCategory.system);
      expect(categoryForType('something_else'), NotificationCategory.system);
      expect(categoryForType(''), NotificationCategory.system);
    });
  });

  group('styleForType', () {
    test('every category has an icon and a color', () {
      for (final category in NotificationCategory.values) {
        final style = styleForType(category.name);
        expect(style.category, category);
        expect(style.label, isNotEmpty);
        expect(style.icon, isA<IconData>());
        expect(style.color, isA<Color>());
      }
    });

    test('aliases of the same category share icon and color', () {
      final payment = styleForType('payment_received');
      final emi = styleForType('emi_due');
      expect(emi.icon, payment.icon);
      expect(emi.color, payment.color);

      final kyc = styleForType('kyc_approved');
      final document = styleForType('document_ready');
      expect(kyc.icon, document.icon);
      expect(kyc.color, document.color);
    });

    test('different categories have different icons', () {
      final icons = NotificationCategory.values
          .map((c) => styleForType(c.name).icon)
          .toSet();
      expect(icons.length, NotificationCategory.values.length);
    });
  });
}
