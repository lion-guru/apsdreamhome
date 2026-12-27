import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:riverpod/legacy.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/providers/auth_provider.dart';
import '../../widgets/app_widgets.dart';
import '../../widgets/glass_card.dart';

/// Selected filter chip for the bookings list (client-side grouping
/// over the already-fetched list; chips previously were decorative).
final agentBookingFilterProvider = StateProvider<String>((ref) => 'All');

/// Agent Bookings Page - View and manage property bookings
class AgentBookingsPage extends ConsumerWidget {
  const AgentBookingsPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final userAsync = ref.watch(currentUserDataProvider);

    return Scaffold(
      body: userAsync.when(
        data: (user) {
          if (user == null) {
            return AppWidgets.errorWidget(
              message: AppLocalizations.of(context).agentUserNotFound,
              onRetry: () => ref.refresh(currentUserDataProvider),
            );
          }
          return _buildBody(context, ref);
        },
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, stack) => AppWidgets.errorWidget(
          message: error.toString(),
          onRetry: () => ref.refresh(currentUserDataProvider),
        ),
      ),
    );
  }

  Widget _buildBody(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final bookingsAsync = ref.watch(_agentBookingsProvider);

    return RefreshIndicator(
      onRefresh: () async {
        ref.invalidate(_agentBookingsProvider);
        await Future.delayed(const Duration(milliseconds: 500));
      },
      color: AppTheme.primaryColor,
      child: CustomScrollView(
        slivers: [
          SliverToBoxAdapter(child: _buildAppBar(context)),
          SliverToBoxAdapter(child: _buildFilterChips(context, ref)),
          SliverToBoxAdapter(
            child: AppWidgets.sectionHeader(
              title: l10n.myBookingsTitle,
              subtitle: l10n.agentBookSubtitle,
              onSeeAll: () {},
            ),
          ),
          SliverToBoxAdapter(
            child: bookingsAsync.when(
              data: (bookings) {
                if (bookings.isEmpty) {
                  return _buildEmptyState(context);
                }
                final filter = ref.watch(agentBookingFilterProvider);
                final filtered = _filterBookings(bookings, filter);
                if (filtered.isEmpty) {
                  return Padding(
                    padding: const EdgeInsets.all(32),
                    child: Center(
                      child: Text(l10n.agentBookNoInStatus,
                          style: const TextStyle(color: Colors.grey)),
                    ),
                  );
                }
                return _buildBookingsList(context, filtered);
              },
              loading: () => const Center(
                child: Padding(
                  padding: EdgeInsets.all(32),
                  child:
                      CircularProgressIndicator(color: AppTheme.primaryColor),
                ),
              ),
              error: (error, stack) => AppWidgets.errorWidget(
                message: error.toString(),
                onRetry: () => ref.invalidate(_agentBookingsProvider),
              ),
            ),
          ),
          const SliverToBoxAdapter(child: SizedBox(height: 32)),
        ],
      ),
    );
  }

  Widget _buildAppBar(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
        ),
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(24)),
      ),
      child: SafeArea(
        child: Row(
          children: [
            Container(
              width: 60,
              height: 60,
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.2),
                borderRadius: BorderRadius.circular(16),
              ),
              child: const Icon(Icons.calendar_today_rounded,
                  color: Colors.white, size: 28),
            ),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    l10n.myBookingsTitle,
                    style: Theme.of(context).textTheme.headlineMedium?.copyWith(
                          color: Colors.white,
                          fontWeight: FontWeight.w800,
                        ),
                  ),
                  Text(
                    l10n.agentBookSubtitle,
                    style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                          color: Colors.white.withValues(alpha: 0.8),
                        ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  /// Groups map onto the real plot_bookings.status enum
  /// (token_paid/agreement_signed/emi_active/partially_paid/fully_paid/
  /// registration_done/cancelled/defaulted/transferred/pending) — the UI
  /// previously used 'Confirmed'/'Completed' labels that never occur.
  List<dynamic> _filterBookings(List<dynamic> bookings, String filter) {
    if (filter == 'All') return bookings;
    bool matches(dynamic b) {
      final s = ((b as Map)['status']?.toString() ?? '').toLowerCase();
      switch (filter) {
        case 'Pending':
          return s == 'pending';
        case 'Active':
          return ['token_paid', 'agreement_signed', 'emi_active', 'partially_paid'].contains(s);
        case 'Paid':
          return ['fully_paid', 'registration_done'].contains(s);
        case 'Closed':
          return ['cancelled', 'defaulted', 'transferred'].contains(s);
        default:
          return true;
      }
    }

    return bookings.where(matches).toList();
  }

  /// Localized caption for a booking filter. The filter value itself stays
  /// English because it drives [agentBookingFilterProvider] and
  /// [_filterBookings].
  String _filterLabel(AppLocalizations l10n, String filter) {
    switch (filter) {
      case 'Pending':
        return l10n.pendingStatus;
      case 'Active':
        return l10n.activeLabel;
      case 'Paid':
        return l10n.agentBookFilterPaid;
      case 'Closed':
        return l10n.statusClosed;
      default:
        return l10n.filterAll;
    }
  }

  /// Localized, human-readable label for a plot_bookings.status value.
  /// Never falls back to the raw enum string (copy-quality rule).
  String _bookingStatusLabel(AppLocalizations l10n, String status) {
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

  Widget _buildFilterChips(BuildContext context, WidgetRef ref) {
    final filters = ['All', 'Pending', 'Active', 'Paid', 'Closed'];
    final l10n = AppLocalizations.of(context);
    final selected = ref.watch(agentBookingFilterProvider);
    return Container(
      height: 50,
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: filters.length,
        separatorBuilder: (_, _) => const SizedBox(width: 8),
        itemBuilder: (context, index) {
          final isSel = filters[index] == selected;
          return FilterChip(
            label: Text(_filterLabel(l10n, filters[index])),
            selected: isSel,
            onSelected: (_) =>
                ref.read(agentBookingFilterProvider.notifier).state = filters[index],
            selectedColor: AppTheme.primaryColor.withValues(alpha: 0.2),
            checkmarkColor: AppTheme.primaryColor,
            labelStyle: TextStyle(
              color: isSel ? AppTheme.primaryColor : Colors.grey[700],
              fontWeight: isSel ? FontWeight.w600 : FontWeight.w500,
            ),
          );
        },
      ),
    );
  }

  Widget _buildEmptyState(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 100,
              height: 100,
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors: [
                    AppTheme.primaryColor.withValues(alpha: 0.2),
                    AppTheme.secondaryColor.withValues(alpha: 0.2),
                  ],
                ),
                borderRadius: BorderRadius.circular(24),
              ),
              child: const Icon(Icons.event_note_outlined,
                  size: 50, color: Colors.grey),
            ),
            const SizedBox(height: 24),
            Text(
              l10n.agentBookEmptyTitle,
              style: AppTheme.headlineMedium.copyWith(
                color: Colors.grey[800],
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              l10n.agentBookEmptyHint,
              style: TextStyle(color: Colors.grey[600], fontSize: 16),
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildBookingsList(BuildContext context, List<dynamic> bookings) {
    return ListView.separated(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      padding: const EdgeInsets.symmetric(horizontal: 16),
      itemCount: bookings.length,
      separatorBuilder: (_, _) => const SizedBox(height: 12),
      itemBuilder: (context, index) {
        final booking = bookings[index] as Map<String, dynamic>;
        return _buildBookingCard(context, booking);
      },
    );
  }

  Widget _buildBookingCard(BuildContext context, Map<String, dynamic> booking) {
    final l10n = AppLocalizations.of(context);
    final plotNumber = booking['plot_number']?.toString() ?? '';
    final title = booking['title']?.toString() ??
        booking['property_title']?.toString() ??
        (plotNumber.isNotEmpty
            ? l10n.plotWithNumber(plotNumber)
            : l10n.agentBookPropertyFallback);
    final location = booking['location']?.toString() ?? '';
    final price = (booking['price'] ??
            booking['plot_price'] ??
            booking['total_plot_value'] ??
            booking['booking_amount'] ??
            '')
        .toString();
    final status = booking['status']?.toString() ?? 'pending';
    final bookingId = booking['id']?.toString() ?? '';
    final pendingAmount =
        double.tryParse('${booking['total_pending'] ?? 0}') ?? 0;
    final overdueCount =
        int.tryParse('${booking['overdue_count'] ?? 0}') ?? 0;
    final nextDueDate = booking['next_due_date']?.toString() ?? '';

    Color statusColor;
    IconData statusIcon;
    // Real plot_bookings.status enum values (confirmed/completed legacy
    // keys kept harmlessly at the end).
    switch (status.toLowerCase()) {
      case 'pending':
        statusColor = AppTheme.warningColor;
        statusIcon = Icons.hourglass_empty_rounded;
        break;
      case 'token_paid':
        statusColor = AppTheme.successColor;
        statusIcon = Icons.check_circle_rounded;
        break;
      case 'agreement_signed':
        statusColor = AppTheme.infoColor;
        statusIcon = Icons.draw_rounded;
        break;
      case 'emi_active':
        statusColor = AppTheme.infoColor;
        statusIcon = Icons.receipt_long_rounded;
        break;
      case 'partially_paid':
        statusColor = AppTheme.warningColor;
        statusIcon = Icons.pie_chart_rounded;
        break;
      case 'fully_paid':
      case 'registration_done':
        statusColor = AppTheme.successColor;
        statusIcon = Icons.done_all_rounded;
        break;
      case 'cancelled':
      case 'defaulted':
        statusColor = Colors.red;
        statusIcon = Icons.cancel_rounded;
        break;
      case 'transferred':
        statusColor = Colors.grey;
        statusIcon = Icons.swap_horiz_rounded;
        break;
      case 'confirmed':
        statusColor = AppTheme.successColor;
        statusIcon = Icons.check_circle_rounded;
        break;
      case 'completed':
        statusColor = AppTheme.infoColor;
        statusIcon = Icons.done_all_rounded;
        break;
      default:
        statusColor = Colors.grey;
        statusIcon = Icons.info_rounded;
    }

    return GlassCard(
      padding: const EdgeInsets.all(16),
      opacity: 0.1,
      blur: 8,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 56,
                height: 56,
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    colors: [
                      AppTheme.primaryColor.withValues(alpha: 0.2),
                      AppTheme.secondaryColor.withValues(alpha: 0.2),
                    ],
                  ),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(Icons.home_work_rounded,
                    color: AppTheme.primaryColor, size: 26),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 15),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    if (location.isNotEmpty)
                      Padding(
                        padding: const EdgeInsets.only(top: 4),
                        child: Row(
                          children: [
                            Icon(Icons.location_on_rounded,
                                size: 13, color: Colors.grey[600]),
                            const SizedBox(width: 4),
                            Expanded(
                              child: Text(location,
                                  style: TextStyle(
                                      color: Colors.grey[600], fontSize: 12),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis),
                            ),
                          ],
                        ),
                      ),
                    if (plotNumber.isNotEmpty)
                      Padding(
                        padding: const EdgeInsets.only(top: 4),
                        child: Text(l10n.agentBookPlotLine(plotNumber),
                            style:
                                TextStyle(color: Colors.grey[600], fontSize: 12)),
                      ),
                    if ((booking['esign_status']?.toString().trim().isNotEmpty ??
                            false) ||
                        (booking['nominee_name']?.toString().trim().isNotEmpty ??
                            false))
                      Padding(
                        padding: const EdgeInsets.only(top: 6),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            if (booking['esign_status']
                                    ?.toString()
                                    .trim()
                                    .isNotEmpty ??
                                false)
                              Text(
                                l10n.agentBookEsignStatus(
                                      booking['esign_status'].toString(),
                                    ) +
                                    ((booking['esign_signed_at']
                                                ?.toString()
                                                .trim()
                                                .isNotEmpty ??
                                            false)
                                        ? ' (${l10n.agentBookEsignSignedAt(booking['esign_signed_at'].toString())})'
                                        : ''),
                                style: TextStyle(
                                  color: Colors.grey[700],
                                  fontSize: 11,
                                ),
                              ),
                            if (booking['nominee_name']
                                    ?.toString()
                                    .trim()
                                    .isNotEmpty ??
                                false)
                              Padding(
                                padding: const EdgeInsets.only(top: 2),
                                child: Text(
                                  l10n.agentBookNominee(
                                    booking['nominee_name'].toString(),
                                    (booking['nominee_relation'] ?? '')
                                        .toString(),
                                  ),
                                  style: TextStyle(
                                    color: Colors.grey[700],
                                    fontSize: 11,
                                  ),
                                ),
                              ),
                          ],
                        ),
                      ),
                    if (pendingAmount > 0 || overdueCount > 0)
                      Padding(
                        padding: const EdgeInsets.only(top: 6),
                        child: Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: [
                            if (pendingAmount > 0)
                              _buildEmiChip(
                                Icons.schedule_rounded,
                                l10n.agentBookDue(
                                    _formatPrice(pendingAmount.toString())),
                                AppTheme.warningColor,
                              ),
                            if (overdueCount > 0)
                              _buildEmiChip(
                                Icons.warning_rounded,
                                l10n.agentBookOverdue(overdueCount),
                                Colors.red,
                              ),
                            if (nextDueDate.isNotEmpty)
                              _buildEmiChip(
                                Icons.event_rounded,
                                l10n.agentBookNextDue(nextDueDate),
                                AppTheme.infoColor,
                              ),
                          ],
                        ),
                      ),
                  ],
                ),
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  if (price.isNotEmpty)
                    Text('\u20B9${_formatPrice(price)}',
                        style: const TextStyle(
                            color: AppTheme.primaryColor,
                            fontWeight: FontWeight.w700,
                            fontSize: 14)),
                  const SizedBox(height: 6),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: statusColor.withValues(alpha: 0.15),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(statusIcon, color: statusColor, size: 12),
                        const SizedBox(width: 4),
                        Text(_bookingStatusLabel(l10n, status),
                            style: TextStyle(
                                color: statusColor,
                                fontWeight: FontWeight.w700,
                                fontSize: 10)),
                      ],
                    ),
                  ),
                ],
              ),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              if (bookingId.isNotEmpty)
                Expanded(
                  child: SizedBox(
                    height: 36,
                    child: OutlinedButton.icon(
                      onPressed: () =>
                          context.push('/agent/bookings/$bookingId'),
                      icon: const Icon(Icons.visibility_rounded, size: 15),
                      label: Text(l10n.viewDetails),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: AppTheme.primaryColor,
                        side: BorderSide(
                            color:
                                AppTheme.primaryColor.withValues(alpha: 0.5)),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10)),
                      ),
                    ),
                  ),
                ),
              if (status == 'pending' && bookingId.isNotEmpty)
                const SizedBox(width: 8),
              if (status == 'pending')
                Expanded(
                  child: SizedBox(
                    height: 36,
                    child: DecoratedBox(
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(10),
                        gradient: const LinearGradient(
                          colors: [AppTheme.successColor, Color(0xFF66BB6A)],
                        ),
                      ),
                      child: ElevatedButton.icon(
                        onPressed: () => _confirmBooking(context, bookingId),
                        icon: const Icon(Icons.check_circle_rounded,
                            size: 15, color: AppTheme.primaryColor),
                        label: Text(l10n.agentBookConfirm),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Colors.transparent,
                          shadowColor: Colors.transparent,
                          shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(10)),
                        ),
                      ),
                    ),
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildEmiChip(IconData icon, String label, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, color: color, size: 12),
          const SizedBox(width: 4),
          Text(
            label,
            style: TextStyle(
              color: color,
              fontWeight: FontWeight.w600,
              fontSize: 11,
            ),
          ),
        ],
      ),
    );
  }

  String _formatPrice(String value) {
    final num = double.tryParse(value) ?? 0;
    if (num >= 10000000) {
      return '${(num / 10000000).toStringAsFixed(2)} Cr';
    } else if (num >= 100000) {
      return '${(num / 100000).toStringAsFixed(2)} L';
    }
    return num.toStringAsFixed(0);
  }

  void _confirmBooking(BuildContext context, String bookingId) {
    // Deliberately NOT wired to a status mutation: real approval is
    // pending -> token_paid by admin after payment verification (plot
    // allotment side-effects). The candidate admin endpoint writes to
    // the wrong table (bookings, not plot_bookings) with no role gate.
    // Agent confirm semantics need an owner decision + dedicated
    // agent-scoped endpoint; until then, say exactly that.
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(AppLocalizations.of(context).agentBookConfirmNote),
        duration: const Duration(seconds: 4),
      ),
    );
  }
}

// Provider
final _agentBookingsProvider =
    FutureProvider<List<dynamic>>((ref) async {
  try {
    final api = ApiService();
    AppConstants.initBaseUrl();
    final response = await api.get('${AppConstants.apiVersion}/agent/bookings');
    if (response['success'] == true && response['data'] != null) {
      final data = response['data'];
      final bookings = (data is List ? data : data['bookings'] ?? []) as List;
      return List<Map<String, dynamic>>.from(bookings);
    }
    throw Exception(AppLocalizations.current.agentBookLoadFailed);
  } catch (_) {
    // No mock fallback: invented bookings on a money pipeline are worse
    // than an honest load error in the page's error branch.
    throw Exception(AppLocalizations.current.agentBookLoadFailed);
  }
});
