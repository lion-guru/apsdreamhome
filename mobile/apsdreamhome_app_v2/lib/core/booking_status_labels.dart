import 'localization/app_localizations.dart';

/// Localized, human-readable label for a plot_bookings.status value.
/// Never falls back to the raw enum string (copy-quality rule).
/// Maps:
/// - pending -> Pending
/// - token_paid, agreement_signed, emi_active, partially_paid -> Active
/// - fully_paid, registration_done -> Completed
/// - cancelled, defaulted -> Cancelled
/// - transferred -> Closed
String bookingStatusLabel(AppLocalizations l10n, String status) {
  switch (status) {
    case 'pending':
      return l10n.pendingStatus;
    case 'token_paid':
    case 'agreement_signed':
    case 'emi_active':
    case 'partially_paid':
      return l10n.activeLabel;
    case 'fully_paid':
    case 'registration_done':
      return l10n.statusCompleted;
    case 'cancelled':
    case 'defaulted':
      return l10n.statusCancelled;
    case 'transferred':
      return l10n.statusClosed;
    default:
      return 'Unknown';
  }
}
