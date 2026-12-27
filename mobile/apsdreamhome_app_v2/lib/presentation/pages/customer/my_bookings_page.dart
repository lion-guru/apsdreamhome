import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/booking_status_labels.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/app_widgets.dart';
import '../../../core/services/api_service.dart';

/// Provider to fetch customer bookings from API
final myBookingsProvider = FutureProvider<List<dynamic>>((ref) async {
  try {
    final api = ApiService();
    final response = await api.get('/customer/bookings');
    if (response['success'] == true && response['data'] != null) {
      return (response['data'] as List).cast<dynamic>();
    }
    if (response['data'] is List) {
      return (response['data'] as List).cast<dynamic>();
    }
    return [];
  } catch (e) {
    // Surface failures in the error state instead of pretending the
    // customer simply has no bookings.
    rethrow;
  }
});

class MyBookingsPage extends ConsumerStatefulWidget {
  const MyBookingsPage({super.key});

  @override
  ConsumerState<MyBookingsPage> createState() => _MyBookingsPageState();
}

class _MyBookingsPageState extends ConsumerState<MyBookingsPage>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 3, vsync: this);
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final bookingsAsync = ref.watch(myBookingsProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.myBookingsTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        bottom: TabBar(
          controller: _tabController,
          indicatorColor: Colors.white,
          labelColor: Colors.white,
          unselectedLabelColor: Colors.white70,
          tabs: [
            Tab(text: l10n.activeLabel),
            Tab(text: l10n.statusCompleted),
            Tab(text: l10n.filterAll),
          ],
        ),
      ),
      body: bookingsAsync.when(
        data: (bookings) {
          if (bookings.isEmpty) return _buildEmptyState();
          return TabBarView(
            controller: _tabController,
            children: [
              _buildBookingsList(bookings, 'active'),
              _buildBookingsList(bookings, 'completed'),
              _buildBookingsList(bookings, 'all'),
            ],
          );
        },
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (err, _) => Center(
          child: AppWidgets.errorWidget(
            message: l10n.failedToLoadBookings,
            onRetry: () => ref.refresh(myBookingsProvider),
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    final l10n = AppLocalizations.of(context);
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(Icons.home_work_outlined, size: 64, color: Colors.grey.shade400),
          const SizedBox(height: 16),
          Text(
            l10n.noBookingsFound,
            style: TextStyle(color: Colors.grey.shade600, fontSize: 18),
          ),
          const SizedBox(height: 8),
          Text(l10n.bookPlotToStart),
          const SizedBox(height: 24),
          ElevatedButton.icon(
            onPressed: () => context.push('/colonies'),
            icon: const Icon(Icons.explore),
            label: Text(l10n.browseColonies),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.primaryColor,
              foregroundColor: Colors.white,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBookingsList(List<dynamic> bookings, String filter) {
    final filtered = bookings.where((b) {
      final status = (b['status'] as String?) ?? '';
      if (filter == 'active') {
        return status == 'confirmed' ||
            status == 'pending' ||
            status == 'token_paid' ||
            status == 'emi_active' ||
            status == 'agreement_signed' ||
            status == 'partially_paid';
      } else if (filter == 'completed') {
        return status == 'completed' ||
            status == 'registration_done' ||
            status == 'fully_paid';
      }
      return true;
    }).toList();

    if (filtered.isEmpty) {
      final l10n = AppLocalizations.of(context);
      return AppWidgets.emptyState(
        title: filter == 'active'
            ? l10n.noActiveBookings
            : filter == 'completed'
            ? l10n.noCompletedBookings
            : l10n.noBookingsAll,
        subtitle: filter == 'active'
            ? l10n.noActiveBookingsHint
            : l10n.completedBookingsHint,
        icon: Icons.home_work_outlined,
        onAction: () => context.push('/colonies'),
        actionLabel: l10n.browseColonies,
      );
    }

    return RefreshIndicator(
      onRefresh: () async => ref.refresh(myBookingsProvider),
      child: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: filtered.length,
        itemBuilder: (context, index) {
          final booking = filtered[index] as Map<String, dynamic>;
          final id = booking['id'];
          // Tap opens the booking hub (detail, money, registry links).
          return InkWell(
            onTap: id == null ? null : () => context.push('/booking-detail/$id'),
            child: _buildBookingCard(booking),
          );
        },
      ),
    );
  }

  ({String text, Color bg, Color fg})? _holdChip(Map<String, dynamic> booking) {
    final l10n = AppLocalizations.of(context);
    final plotStatus = (booking['plot_status'] ?? '').toString();
    final expiresRaw = (booking['hold_expires_at'] ?? '').toString();
    if (plotStatus != 'hold' || expiresRaw.isEmpty) return null;
    final expires = DateTime.tryParse(expiresRaw.replaceFirst(' ', 'T'));
    if (expires == null) return null;
    final diff = expires.difference(DateTime.now());
    if (diff.isNegative) {
      return (
        text: l10n.holdExpired,
        bg: Colors.red.withValues(alpha: 0.1),
        fg: Colors.red.shade800,
      );
    }
    final h = diff.inHours;
    final m = diff.inMinutes.remainder(60);
    return (
      text: l10n.holdExpiresIn(h, m),
      bg: Colors.orange.withValues(alpha: 0.12),
      fg: Colors.orange.shade900,
    );
  }

  /// Cancel an early-stage booking (owner-scoped API: DELETE /bookings/{id}).
  /// The server enforces the real cancellation rules; money moves stay there.
  Future<void> _cancelBooking(Map<String, dynamic> booking) async {
    final l10n = AppLocalizations.of(context);
    final id = booking['id'];
    if (id == null) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(l10n.cancelBookingTitle),
        content: Text(
            l10n.cancelBookingBody('${booking['booking_number'] ?? id}')),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(l10n.noShort),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: Text(l10n.cancelBookingAction,
                style: const TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    try {
      final res = await ApiService().delete('/bookings/$id');
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(l10n.bookingCancelled),
            backgroundColor: const Color(0xFF15803D),
          ),
        );
        ref.invalidate(myBookingsProvider);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? l10n.cancelNotDone),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
            content: Text(l10n.cancelFailed(e.toString())),
            backgroundColor: Colors.red),
      );
    }
  }

  Widget _buildBookingCard(Map<String, dynamic> booking) {
    final l10n = AppLocalizations.of(context);
    final status = (booking['status'] as String?) ?? 'pending';
    final amtValue = double.tryParse('${booking['amount'] ?? ''}') ?? 0;
    final totalAmount = amtValue > 0
        ? amtValue
        : (double.tryParse('${booking['total_amount'] ?? ''}') ?? 0);
    final propertyName =
        (booking['property_name'] as String?) ?? l10n.plotBookingFallback;
    final createdAt = (booking['created_at'] as String?) ?? '';
    final bookingId = booking['id'];
    final hold = _holdChip(booking);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 6),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Header row
          Row(
            children: [
              Container(
                width: 48,
                height: 48,
                decoration: BoxDecoration(
                  color: AppTheme.primaryColor.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(
                  Icons.home_work,
                  color: AppTheme.primaryColor,
                  size: 24,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      propertyName,
                      style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 15,
                      ),
                    ),
                    const SizedBox(height: 2),
                    if (createdAt.isNotEmpty)
                      Text(
                        l10n.bookedOn(createdAt.split('T').first),
                        style: TextStyle(
                          fontSize: 12,
                          color: Colors.grey.shade500,
                        ),
                      ),
                  ],
                ),
              ),
              _buildStatusChip(status),
            ],
          ),

          if (hold != null) ...[
            const SizedBox(height: 10),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
              decoration: BoxDecoration(
                color: hold.bg,
                borderRadius: BorderRadius.circular(8),
              ),
              child: Row(
                children: [
                  Icon(Icons.timer_outlined, size: 15, color: hold.fg),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      hold.text,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: hold.fg,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
          const SizedBox(height: 14),
          const Divider(height: 1),
          const SizedBox(height: 14),

          // Price row
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    l10n.amountLabel,
                    style: const TextStyle(fontSize: 11, color: Colors.grey),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    '₹${_formatPrice(totalAmount)}',
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                      color: AppTheme.primaryColor,
                    ),
                  ),
                ],
              ),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  OutlinedButton.icon(
                    onPressed: () {
                      if (bookingId != null) {
                        context.push('/registry-timeline/$bookingId');
                      }
                    },
                    icon: const Icon(Icons.verified_outlined, size: 16),
                    label: Text(l10n.registryLabel, style: const TextStyle(fontSize: 12)),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppTheme.primaryColor,
                      side: BorderSide(color: AppTheme.primaryColor.withValues(alpha: 0.5)),
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    ),
                  ),
                  if (status != 'completed' && status != 'registration_done')
                    ElevatedButton.icon(
                      onPressed: () {
                        if (bookingId != null) {
                          context.push('/emi-schedule', extra: bookingId);
                        }
                      },
                      icon: const Icon(Icons.payment, size: 16),
                      label: Text(l10n.payNow, style: const TextStyle(fontSize: 12)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppTheme.primaryColor,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                      ),
                    ),
                  if (status == 'pending' || status == 'confirmed')
                    OutlinedButton.icon(
                      onPressed: () => _cancelBooking(booking),
                      icon: const Icon(Icons.close, size: 16),
                      label: Text(l10n.cancel, style: const TextStyle(fontSize: 12)),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: Colors.red,
                        side: const BorderSide(color: Colors.red),
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                      ),
                    ),
                  if (status == 'completed' || status == 'registration_done')
                    OutlinedButton.icon(
                      onPressed: () {
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text(l10n.receiptAfterPayment)),
                        );
                      },
                      icon: const Icon(Icons.download, size: 16),
                      label: Text(l10n.receiptLabel, style: const TextStyle(fontSize: 12)),
                      style: OutlinedButton.styleFrom(padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8)),
                    ),
                ],
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildStatusChip(String status) {
    final l10n = AppLocalizations.of(context);
    Color color;
    String label;
    switch (status) {
      case 'confirmed':
      case 'token_paid':
      case 'emi_active':
        color = AppTheme.successColor;
        label = l10n.activeLabel;
        break;
      case 'pending':
        color = AppTheme.warningColor;
        label = l10n.pendingStatus;
        break;
      case 'completed':
      case 'registration_done':
        color = AppTheme.infoColor;
        label = l10n.statusCompleted;
        break;
      case 'cancelled':
        color = AppTheme.errorColor;
        label = l10n.statusCancelled;
        break;
      default:
        color = Colors.grey;
        label = bookingStatusLabel(l10n, status);
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        label,
        style: TextStyle(
          color: color,
          fontSize: 10,
          fontWeight: FontWeight.bold,
        ),
      ),
    );
  }

  String _formatPrice(double price) {
    if (price >= 10000000) {
      return '${(price / 10000000).toStringAsFixed(2)} Cr';
    } else if (price >= 100000) {
      return '${(price / 100000).toStringAsFixed(2)} L';
    }
    return NumberFormat('#,##,###').format(price);
  }
}
