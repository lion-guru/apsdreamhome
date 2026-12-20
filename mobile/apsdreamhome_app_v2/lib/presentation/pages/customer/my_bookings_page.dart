import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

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
    final bookingsAsync = ref.watch(myBookingsProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('My Bookings'),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        bottom: TabBar(
          controller: _tabController,
          indicatorColor: Colors.white,
          labelColor: Colors.white,
          unselectedLabelColor: Colors.white70,
          tabs: const [
            Tab(text: 'Active'),
            Tab(text: 'Completed'),
            Tab(text: 'All'),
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
            message: 'Failed to load bookings',
            onRetry: () => ref.refresh(myBookingsProvider),
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(Icons.home_work_outlined, size: 64, color: Colors.grey.shade400),
          const SizedBox(height: 16),
          Text(
            'No bookings found',
            style: TextStyle(color: Colors.grey.shade600, fontSize: 18),
          ),
          const SizedBox(height: 8),
          const Text('Book a plot to get started'),
          const SizedBox(height: 24),
          ElevatedButton.icon(
            onPressed: () => context.push('/colonies'),
            icon: const Icon(Icons.explore),
            label: const Text('Browse Colonies'),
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
      return AppWidgets.emptyState(
        title:
            'No ${filter == 'active'
                ? 'Active'
                : filter == 'completed'
                ? 'Completed'
                : ''} Bookings',
        subtitle: filter == 'active'
            ? 'You don\'t have any active bookings'
            : 'Completed bookings will appear here',
        icon: Icons.home_work_outlined,
        onAction: () => context.push('/colonies'),
        actionLabel: 'Browse Colonies',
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
    final plotStatus = (booking['plot_status'] ?? '').toString();
    final expiresRaw = (booking['hold_expires_at'] ?? '').toString();
    if (plotStatus != 'hold' || expiresRaw.isEmpty) return null;
    final expires = DateTime.tryParse(expiresRaw.replaceFirst(' ', 'T'));
    if (expires == null) return null;
    final diff = expires.difference(DateTime.now());
    if (diff.isNegative) {
      return (
        text: 'Plot hold expired — payment karein to re-block karein',
        bg: Colors.red.withValues(alpha: 0.1),
        fg: Colors.red.shade800,
      );
    }
    final h = diff.inHours;
    final m = diff.inMinutes.remainder(60);
    return (
      text: 'Plot hold expires in ${h}h ${m}m — token pay karke pakka karein',
      bg: Colors.orange.withValues(alpha: 0.12),
      fg: Colors.orange.shade900,
    );
  }

  /// Cancel an early-stage booking (owner-scoped API: DELETE /bookings/{id}).
  /// The server enforces the real cancellation rules; money moves stay there.
  Future<void> _cancelBooking(Map<String, dynamic> booking) async {
    final id = booking['id'];
    if (id == null) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Booking cancel karein?'),
        content: Text(
            'Booking #${booking['booking_number'] ?? id} cancel ho jayegi. '
            'Ye action wapas nahi hota. Refund process web desk par hota hai.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Nahi'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: const Text('Cancel booking',
                style: TextStyle(color: Colors.white)),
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
          const SnackBar(
            content: Text('Booking cancelled'),
            backgroundColor: Color(0xFF15803D),
          ),
        );
        ref.invalidate(myBookingsProvider);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? 'Cancel nahi hua'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Cancel failed: $e'), backgroundColor: Colors.red),
      );
    }
  }

  Widget _buildBookingCard(Map<String, dynamic> booking) {
    final status = (booking['status'] as String?) ?? 'pending';
    final amtValue = double.tryParse('${booking['amount'] ?? ''}') ?? 0;
    final totalAmount = amtValue > 0
        ? amtValue
        : (double.tryParse('${booking['total_amount'] ?? ''}') ?? 0);
    final propertyName =
        (booking['property_name'] as String?) ?? 'Plot Booking';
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
                        'Booked on: ${createdAt.split('T').first}',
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
                  const Text(
                    'Amount',
                    style: TextStyle(fontSize: 11, color: Colors.grey),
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
                    label: const Text('Registry', style: TextStyle(fontSize: 12)),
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
                      label: const Text('Pay Now', style: TextStyle(fontSize: 12)),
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
                      label: const Text('Cancel', style: TextStyle(fontSize: 12)),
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
                          const SnackBar(content: Text('Receipt will be available after final payment confirmation')),
                        );
                      },
                      icon: const Icon(Icons.download, size: 16),
                      label: const Text('Receipt', style: TextStyle(fontSize: 12)),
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
    Color color;
    String label;
    switch (status) {
      case 'confirmed':
      case 'token_paid':
      case 'emi_active':
        color = AppTheme.successColor;
        label = 'Active';
        break;
      case 'pending':
        color = AppTheme.warningColor;
        label = 'Pending';
        break;
      case 'completed':
      case 'registration_done':
        color = AppTheme.infoColor;
        label = 'Completed';
        break;
      case 'cancelled':
        color = AppTheme.errorColor;
        label = 'Cancelled';
        break;
      default:
        color = Colors.grey;
        label = status.toUpperCase();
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
