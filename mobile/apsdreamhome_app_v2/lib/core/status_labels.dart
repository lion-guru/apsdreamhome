import 'localization/app_localizations.dart';

/// Human-readable label for common workflow status enums.
/// Maps known statuses to localized strings; falls back to a readable
/// title-cased label (never raw UPPER_SNAKE enum).
String statusLabel(AppLocalizations l10n, String? raw) {
  final status = (raw ?? '').trim().toLowerCase();
  switch (status) {
    case 'pending':
    case 'pending_approval':
    case 'under_review':
      return l10n.statusPending;
    case 'approved':
    case 'verified':
    case 'confirmed':
      return l10n.statusApproved;
    case 'rejected':
    case 'declined':
      return l10n.statusRejected;
    case 'processing':
      return l10n.statusProcessing;
    case 'completed':
    case 'done':
    case 'fully_paid':
    case 'registration_done':
      return l10n.statusCompleted;
    case 'cancelled':
    case 'canceled':
    case 'defaulted':
      return l10n.statusCancelled;
    case 'open':
    case 'new':
      return l10n.statusOpen;
    case 'in_progress':
    case 'in-progress':
    case 'inprogress':
      return l10n.statusInProgress;
    case 'resolved':
      return l10n.statusResolved;
    case 'closed':
    case 'transferred':
      return l10n.statusClosed;
    case 'paid':
      return l10n.statusPaid;
    case 'submitted':
      return l10n.loanStatusSubmitted;
    case 'draft':
      return l10n.docStatusDraft;
    case 'active':
    case 'token_paid':
    case 'agreement_signed':
    case 'emi_active':
    case 'partially_paid':
      return l10n.activeLabel;
    case 'scheduled':
      return l10n.statusScheduled;
    default:
      if (status.isEmpty) return '-';
      // Fallback: "pending_approval" -> "Pending approval" (readable, not raw enum)
      final words = status.replaceAll(RegExp(r'[_\-]+'), ' ').trim().split(RegExp(r'\s+'));
      return words
          .where((w) => w.isNotEmpty)
          .map((w) => w[0].toUpperCase() + w.substring(1))
          .join(' ');
  }
}
