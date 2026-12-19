import 'package:flutter/material.dart';

import '../theme/app_theme.dart';

/// Broad notification categories shared by the FCM inbox and the two
/// server-backed notification pages.
enum NotificationCategory {
  lead,
  payment,
  complaint,
  document,
  booking,
  system,
}

/// Icon + color + human label for one notification type string.
class NotificationCategoryStyle {
  final NotificationCategory category;
  final IconData icon;
  final Color color;
  final String label;

  const NotificationCategoryStyle({
    required this.category,
    required this.icon,
    required this.color,
    required this.label,
  });
}

/// Map a raw notification `type` (server or FCM) to a category.
/// Producers use many aliases (`booking_approved`, `emi_due`, `kyc_rejected`,
/// ...), so matching is prefix-based on the lowercased type.
NotificationCategory categoryForType(String type) {
  final t = type.toLowerCase().trim();
  if (t.startsWith('lead')) return NotificationCategory.lead;
  if (t.startsWith('payment') ||
      t.startsWith('emi') ||
      t.startsWith('commission') ||
      t.startsWith('payout') ||
      t.startsWith('refund') ||
      t.startsWith('wallet')) {
    return NotificationCategory.payment;
  }
  if (t.startsWith('complaint') ||
      t.startsWith('support') ||
      t.startsWith('ticket')) {
    return NotificationCategory.complaint;
  }
  if (t.startsWith('document') || t.startsWith('kyc')) {
    return NotificationCategory.document;
  }
  if (t.startsWith('booking') ||
      t.startsWith('property') ||
      t.startsWith('plot') ||
      t == 'price_drop' ||
      t == 'new_plot_available') {
    return NotificationCategory.booking;
  }
  return NotificationCategory.system;
}

/// Icon + color for a raw notification type, used by both inbox UIs.
NotificationCategoryStyle styleForType(String type) {
  switch (categoryForType(type)) {
    case NotificationCategory.lead:
      return const NotificationCategoryStyle(
        category: NotificationCategory.lead,
        icon: Icons.person_add_rounded,
        color: AppTheme.warningColor,
        label: 'Lead',
      );
    case NotificationCategory.payment:
      return const NotificationCategoryStyle(
        category: NotificationCategory.payment,
        icon: Icons.payment_rounded,
        color: AppTheme.successColor,
        label: 'Payment',
      );
    case NotificationCategory.complaint:
      return const NotificationCategoryStyle(
        category: NotificationCategory.complaint,
        icon: Icons.support_agent_rounded,
        color: AppTheme.errorColor,
        label: 'Complaint',
      );
    case NotificationCategory.document:
      return const NotificationCategoryStyle(
        category: NotificationCategory.document,
        icon: Icons.description_rounded,
        color: AppTheme.infoColor,
        label: 'Document',
      );
    case NotificationCategory.booking:
      return const NotificationCategoryStyle(
        category: NotificationCategory.booking,
        icon: Icons.bookmark_rounded,
        color: AppTheme.primaryColor,
        label: 'Booking',
      );
    case NotificationCategory.system:
      return NotificationCategoryStyle(
        category: NotificationCategory.system,
        icon: Icons.info_rounded,
        color: Colors.grey.shade600,
        label: 'System',
      );
  }
}
