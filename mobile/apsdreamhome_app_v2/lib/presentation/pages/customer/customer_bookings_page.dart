import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/booking_status_labels.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';
import '../../../core/services/api_service.dart';
import '../../../core/utils/logger.dart';

final customerBookingsProvider = FutureProvider<List<dynamic>>((ref) async {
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
    AppLogger.error('Error fetching customer bookings', e);
    rethrow;
  }
});

class CustomerBookingsPage extends ConsumerWidget {
  const CustomerBookingsPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final bookingsAsync = ref.watch(customerBookingsProvider);
    final l10n = AppLocalizations.of(context);

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.myBookingsTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: RefreshIndicator(
        onRefresh: () async => ref.invalidate(customerBookingsProvider),
        child: bookingsAsync.when(
          data: (bookings) => bookings.isEmpty
              ? ListView(children: [const SizedBox(height: 100), _buildEmptyState(context)])
              : ListView.builder(
                  padding: const EdgeInsets.all(16),
                  itemCount: bookings.length,
                  itemBuilder: (context, index) {
                    final booking = bookings[index] as Map<String, dynamic>;
                    return _buildBookingCard(context, booking);
                  },
                ),
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (err, stack) => ListView(children: [
            const SizedBox(height: 100),
            Center(child: Text(l10n.errorWith('$err'))),
          ]),
        ),
      ),
    );
  }

  Widget _buildEmptyState(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(Icons.inventory_2_outlined, size: 64, color: Colors.grey.shade400),
          const SizedBox(height: 16),
          Text(
            l10n.noBookingsFound,
            style: TextStyle(color: Colors.grey.shade600, fontSize: 18),
          ),
          const SizedBox(height: 8),
          Text(l10n.bookingsEmptyHint),
        ],
      ),
    );
  }

  Widget _buildBookingCard(BuildContext context, Map<String, dynamic> booking) {
    final l10n = AppLocalizations.of(context);
    final amtValue = double.tryParse('${booking['amount'] ?? ''}') ?? 0;
    final bookingAmount = amtValue > 0
        ? amtValue
        : (double.tryParse('${booking['total_amount'] ?? ''}') ?? 0);
    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      child: GlassCard(
        child: InkWell(
          onTap: () => context.push('/emi-schedule', extra: booking['id']),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      l10n.bookingHash('${booking['id'] ?? ''}'),
                      style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                    ),
                    _buildStatusChip(l10n, booking['status']?.toString() ?? 'pending'),
                  ],
                ),
                const Divider(height: 24),
                Text(
                  booking['property_name']?.toString() ?? l10n.propertyNameFallback,
                  style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w600),
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Icon(Icons.calendar_today, size: 16, color: Colors.grey.shade500),
                    const SizedBox(width: 8),
                    Text(
                      l10n.bookedOn(
                          (booking['created_at']?.toString() ?? '').split('T').first),
                      style: TextStyle(color: Colors.grey.shade600),
                    ),
                  ],
                ),
                if ((booking['plot_status']?.toString() ?? '') == 'hold' &&
                    (booking['hold_expires_at']?.toString() ?? '').isNotEmpty) ...[
                  const SizedBox(height: 10),
                  Builder(builder: (context) {
                    final expires = DateTime.tryParse(
                        booking['hold_expires_at'].toString().replaceFirst(' ', 'T'));
                    if (expires == null) return const SizedBox.shrink();
                    final diff = expires.difference(DateTime.now());
                    final expired = diff.isNegative;
                    return Container(
                      width: double.infinity,
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
                      decoration: BoxDecoration(
                        color: expired
                            ? Colors.red.withValues(alpha: 0.1)
                            : Colors.orange.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Row(
                        children: [
                          Icon(Icons.timer_outlined,
                              size: 15,
                              color: expired ? Colors.red.shade800 : Colors.orange.shade900),
                          const SizedBox(width: 6),
                          Expanded(
                            child: Text(
                              expired
                                  ? l10n.holdExpired
                                  : l10n.holdExpiresIn(diff.inHours,
                                      diff.inMinutes.remainder(60)),
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w600,
                                color: expired ? Colors.red.shade800 : Colors.orange.shade900,
                              ),
                            ),
                          ),
                        ],
                      ),
                    );
                  }),
                ],
                const SizedBox(height: 16),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(l10n.bookingAmountTitle,
                            style: const TextStyle(
                                fontSize: 12, color: Colors.grey)),
                        Text(
                          '₹$bookingAmount',
                          style: const TextStyle(
                            fontWeight: FontWeight.bold,
                            fontSize: 18,
                            color: AppTheme.accentColor,
                          ),
                        ),
                      ],
                    ),
                    ElevatedButton.icon(
                      onPressed: () => context.push('/emi-schedule', extra: booking['id']),
                      icon: const Icon(Icons.payment, size: 18),
                      label: Text(l10n.viewEmis),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppTheme.primaryColor,
                        foregroundColor: Colors.white,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildStatusChip(AppLocalizations l10n, String status) {
    Color color = Colors.orange;
    if (status == 'confirmed' || status == 'completed') color = Colors.green;
    if (status == 'cancelled') color = Colors.red;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: color.withValues(alpha: 0.5)),
      ),
      child: Text(
        bookingStatusLabel(l10n, status),
        style: TextStyle(color: color, fontSize: 10, fontWeight: FontWeight.bold),
      ),
    );
  }
}
