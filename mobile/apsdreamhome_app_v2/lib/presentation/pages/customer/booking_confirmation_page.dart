import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/utils/parse_helpers.dart';
import '../../../data/repositories/kyc_repository_provider.dart';

/// Booking confirmation / receipt summary for one of my bookings.
/// Mirrors web /user/bookings/{id}/confirmation (read-only summary).
class BookingConfirmationPage extends ConsumerStatefulWidget {
  final String bookingId;

  const BookingConfirmationPage({super.key, required this.bookingId});

  @override
  ConsumerState<BookingConfirmationPage> createState() =>
      _BookingConfirmationPageState();
}

class _BookingConfirmationPageState
    extends ConsumerState<BookingConfirmationPage> {
  Map<String, dynamic>? _booking;
  bool _isLoading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _fetch();
  }

  Future<void> _fetch() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.get('/api/v2/mobile/bookings/${widget.bookingId}');
      if (!mounted) return;
      if (res['success'] == true && res['data'] is Map) {
        setState(() {
          _booking = Map<String, dynamic>.from(res['data'] as Map);
          _isLoading = false;
        });
      } else {
        setState(() {
          _booking = null;
          _isLoading = false;
        });
      }
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Could not load booking. Pull to retry.';
        _isLoading = false;
      });
    }
  }

  String _money(dynamic v) {
    final n = parseDouble(v);
    if (n <= 0) return '—';
    final s = n.toStringAsFixed(0);
    final buf = StringBuffer();
    var count = 0;
    for (var i = s.length - 1; i >= 0; i--) {
      buf.write(s[i]);
      count++;
      if (count == 3 && i > 0) {
        buf.write(',');
        count = 0;
      }
    }
    return '₹${buf.toString().split('').reversed.join()}';
  }

  void _payToken(Map<String, dynamic> b) {
    final total = parseDouble(b['total_amount'] ?? b['booking_amount'] ?? b['total_price']);
    final paid = parseDouble(b['amount']);
    final due = total > paid ? total - paid : total;
    if (due <= 0) return;
    context.push(
      '/payment',
      extra: {
        'amount': due,
        'description':
            'Booking token/balance — ${b['booking_number'] ?? 'Booking #${b['id']}'}',
        'entity_type': 'plot',
        'entity_id': b['plot_id']?.toString() ?? b['property_id']?.toString() ?? '',
        'booking_id': b['id'],
        'entity_name': (b['property_title'] ?? b['booking_number'] ?? 'Booking').toString(),
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final b = _booking;
    return Scaffold(
      backgroundColor: AppTheme.surfaceColor,
      appBar: AppBar(
        title: const Text('Booking Confirmation'),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        actions: [
          IconButton(icon: const Icon(Icons.refresh_rounded), onPressed: _fetch),
        ],
      ),
      body: _isLoading
          ? const Center(
              child: CircularProgressIndicator(color: AppTheme.primaryColor))
          : _error != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error!, textAlign: TextAlign.center),
                        const SizedBox(height: 12),
                        ElevatedButton(
                            onPressed: _fetch, child: const Text('Retry')),
                      ],
                    ),
                  ),
                )
              : b == null
                  ? Center(
                      child: Padding(
                        padding: const EdgeInsets.all(24),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(Icons.search_off_rounded,
                                size: 56, color: Colors.grey.shade400),
                            const SizedBox(height: 14),
                            const Text('Booking not found',
                                style: TextStyle(
                                    fontSize: 16, fontWeight: FontWeight.w600)),
                            const SizedBox(height: 6),
                            Text(
                              'This booking does not exist or is not linked to your account.',
                              textAlign: TextAlign.center,
                              style: TextStyle(color: Colors.grey.shade600),
                            ),
                            const SizedBox(height: 16),
                            ElevatedButton(
                              onPressed: () => context.go('/my-bookings'),
                              child: const Text('View My Bookings'),
                            ),
                          ],
                        ),
                      ),
                    )
                  : RefreshIndicator(
                      onRefresh: _fetch,
                      child: ListView(
                        padding: const EdgeInsets.all(16),
                        children: [_buildSummary(b)],
                      ),
                    ),
    );
  }

  Widget _buildSummary(Map<String, dynamic> b) {
    final status = (b['status']?.toString() ?? 'pending').toLowerCase();
    final payStatus = (b['payment_status']?.toString() ?? 'pending').toLowerCase();
    final number = (b['booking_number']?.toString() ?? '').trim();
    final total = parseDouble(
        b['total_amount'] ?? b['booking_amount'] ?? b['total_price']);
    final paid = parseDouble(b['amount']);
    final due = total > paid ? total - paid : 0.0;
    final canPay = due > 0 &&
        payStatus != 'paid' &&
        status != 'cancelled' &&
        status != 'completed';
    final propertyTitle = (b['property_title'] ?? '').toString();
    final date = (b['booking_date'] ?? b['created_at'] ?? '').toString();
    final customerName = (b['customer_name'] ?? '').toString();

    (String, String) row(String label, String value) => (label, value);
    final rows = <(String, String)>[
      if (number.isNotEmpty)
        row('Booking Number', number)
      else
        row('Booking ID', '#${b['id'] ?? ''}'),
      row('Status', status.toUpperCase()),
      row('Payment Status', payStatus.toUpperCase()),
      if (propertyTitle.isNotEmpty) row('Property', propertyTitle),
      if (customerName.isNotEmpty) row('Booked By', customerName),
      if (date.isNotEmpty) row('Booking Date', date),
      if (total > 0) row('Total Amount', _money(total)),
      if (paid > 0) row('Paid So Far', _money(paid)),
      row('Balance Due', due > 0 ? _money(due) : 'Nothing due'),
    ];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Container(
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            color: Colors.green.withValues(alpha: 0.1),
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: Colors.green.withValues(alpha: 0.35)),
          ),
          child: Column(
            children: [
              Icon(
                status == 'cancelled'
                    ? Icons.cancel_rounded
                    : Icons.check_circle_rounded,
                color: status == 'cancelled' ? Colors.red : Colors.green,
                size: 44,
              ),
              const SizedBox(height: 10),
              Text(
                status == 'cancelled'
                    ? 'Booking Cancelled'
                    : status == 'pending'
                        ? 'Booking Received'
                        : 'Booking Confirmed',
                style: const TextStyle(
                    fontSize: 18, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 4),
              Text(
                status == 'pending'
                    ? 'Our team will verify your booking and payment, then confirm it.'
                    : 'This is your booking summary. Keep it for reference.',
                textAlign: TextAlign.center,
                style: TextStyle(color: Colors.grey.shade700),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        Card(
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
            side: BorderSide(color: Colors.grey.shade200),
          ),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
            child: Column(
              children: rows
                  .map(
                    (r) => Padding(
                      padding: const EdgeInsets.symmetric(vertical: 10),
                      child: Row(
                        children: [
                          Expanded(
                            child: Text(r.$1,
                                style: TextStyle(color: Colors.grey.shade600)),
                          ),
                          Flexible(
                            child: Text(r.$2,
                                textAlign: TextAlign.end,
                                style: const TextStyle(
                                    fontWeight: FontWeight.w700)),
                          ),
                        ],
                      ),
                    ),
                  )
                  .toList(),
            ),
          ),
        ),
        const SizedBox(height: 16),
        if (canPay)
          SizedBox(
            height: 52,
            child: ElevatedButton.icon(
              onPressed: () => _payToken(b),
              icon: const Icon(Icons.payments_rounded),
              label: Text('Pay ${_money(due)}'),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
              ),
            ),
          ),
        const SizedBox(height: 10),
        SizedBox(
          height: 52,
          child: OutlinedButton(
            onPressed: () => context.go('/my-bookings'),
            child: const Text('View My Bookings'),
          ),
        ),
        const SizedBox(height: 10),
        SizedBox(
          height: 52,
          child: OutlinedButton(
            onPressed: () => context.push('/user/inquiries'),
            child: const Text('Track via My Inquiries'),
          ),
        ),
      ],
    );
  }
}
