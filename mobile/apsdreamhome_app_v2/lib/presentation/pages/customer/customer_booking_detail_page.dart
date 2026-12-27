import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/booking_status_labels.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake the call.
class BookingDetailApi {
  Future<Map<String, dynamic>> load(int id) async {
    final res = await ApiService().get('/bookings/$id');
    if (res['success'] != true || res['data'] is! Map) {
      throw Exception(
          res['error']?.toString() ?? AppLocalizations.current.bookingLoadFailed);
    }
    return Map<String, dynamic>.from(res['data'] as Map);
  }
}

/// Customer booking hub: one screen for every booking fact plus links to the
/// money/registry screens. Owner-scoped API (`GET /bookings/{id}`).
class CustomerBookingDetailPage extends StatefulWidget {
  final int bookingId;
  final BookingDetailApi? api;
  const CustomerBookingDetailPage({
    super.key,
    required this.bookingId,
    this.api,
  });

  @override
  State<CustomerBookingDetailPage> createState() =>
      _CustomerBookingDetailPageState();
}

class _CustomerBookingDetailPageState extends State<CustomerBookingDetailPage> {
  BookingDetailApi get _api => widget.api ?? BookingDetailApi();

  bool _loading = true;
  Object? _error;
  Map<String, dynamic>? _booking;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final booking = await _api.load(widget.bookingId);
      if (!mounted) return;
      setState(() {
        _booking = booking;
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  String _inr(Object? raw) {
    final value =
        raw is num ? raw.toDouble() : double.tryParse('${raw ?? ''}') ?? 0;
    if (value >= 10000000) return '₹${(value / 10000000).toStringAsFixed(2)} Cr';
    if (value >= 100000) return '₹${(value / 100000).toStringAsFixed(2)} L';
    return '₹${value.toStringAsFixed(0)}';
  }

  String _val(String key, {String fallback = '—'}) {
    final v = _booking?[key]?.toString().trim() ?? '';
    return v.isEmpty || v == 'null' ? fallback : v;
  }

  (Color, Color) _statusColors(String status) {
    if (const ['confirmed', 'completed', 'fully_paid', 'registration_done']
        .contains(status)) {
      return (const Color(0xFFDCFCE7), const Color(0xFF166534));
    }
    if (const ['cancelled', 'defaulted'].contains(status)) {
      return (const Color(0xFFFEE2E2), const Color(0xFF991B1B));
    }
    return (const Color(0xFFFEF3C7), const Color(0xFF92400E));
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final status = _val('status', fallback: 'pending');
    final (bg, fg) = _statusColors(status);
    return Scaffold(
      appBar: AppBar(
        title: Text(
            _val('booking_number', fallback: l10n.bookingHash('${widget.bookingId}'))),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? ListView(
                  children: [
                    const SizedBox(height: 100),
                    Center(child: Text(l10n.errorWith('$_error'))),
                    const SizedBox(height: 12),
                    Center(
                      child: ElevatedButton(
                          onPressed: _load, child: Text(l10n.retry)),
                    ),
                  ],
                )
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Container(
                        padding:
                            const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                            color: bg, borderRadius: BorderRadius.circular(20)),
                        child: Text(bookingStatusLabel(l10n, status),
                            textAlign: TextAlign.center,
                            style: TextStyle(
                                fontSize: 11,
                                color: fg,
                                fontWeight: FontWeight.w700)),
                      ),
                      const SizedBox(height: 12),
                      _card(l10n.labelBooking, [
                        _row(l10n.propertyLabel, _val('property_title')),
                        _row(l10n.customerLabel, _val('customer_name')),
                        _row(l10n.labelBookingDate, _val('booking_date')),
                        _row(l10n.plotLabel, _val('plot_id')),
                        _row(l10n.colonyLabel, _val('colony_id')),
                      ]),
                      _card(l10n.moneyLabel, [
                        _row(l10n.labelBookingAmount,
                            _inr(_booking?['booking_amount'])),
                        _row(l10n.labelTotalAmount, _inr(_booking?['total_amount'])),
                        _row(l10n.labelPaidSoFar, _inr(_booking?['amount'])),
                        _row(l10n.labelPaymentStatus, _val('payment_status')),
                      ]),
                      if ((_booking?['registry_status'] ?? '').toString().isNotEmpty &&
                          _booking?['registry_status'].toString() != 'null')
                        _card(l10n.registryPossession, [
                          _row(l10n.registryStatusLabel, _val('registry_status')),
                          _row(l10n.registryDateLabel, _val('registry_date')),
                          _row(l10n.possessionLabel, _val('possession_status')),
                        ]),
                      const SizedBox(height: 8),
                      _link(context, Icons.request_page_outlined,
                          l10n.emiSchedulePayLink,
                          '/emi-schedule', extra: widget.bookingId),
                      _link(context, Icons.timeline_outlined,
                          l10n.registryTimelineLink,
                          '/registry-timeline/${widget.bookingId}'),
                      _link(context, Icons.menu_book_outlined, l10n.passbookLink,
                          '/customer-passbook'),
                      _link(context, Icons.receipt_long_outlined,
                          l10n.receiptsDocumentsLink, '/documents'),
                      _link(context, Icons.engineering_outlined,
                          l10n.constructionProgressLink, '/construction-track'),
                      _link(context, Icons.report_problem_outlined,
                          l10n.reportDefectLink, '/snagging'),
                      _link(context, Icons.badge_outlined, l10n.nomineeSheetLink,
                          '/nominee-sheet'),
                      _link(context, Icons.shield_outlined,
                          l10n.insuranceClaimsLink, '/insurance-claims'),
                    ],
                  ),
                ),
    );
  }

  Widget _card(String title, List<Widget> rows) {
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title,
              style:
                  const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          ...rows,
        ],
      ),
    );
  }

  Widget _row(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 118,
            child: Text(label,
                style: const TextStyle(fontSize: 12, color: Colors.black54)),
          ),
          Expanded(
            child: Text(value,
                style: const TextStyle(
                    fontSize: 12.5, fontWeight: FontWeight.w600)),
          ),
        ],
      ),
    );
  }

  Widget _link(BuildContext context, IconData icon, String label, String route,
      {Object? extra}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Material(
        color: Theme.of(context).cardColor,
        clipBehavior: Clip.antiAlias,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(10),
          side: BorderSide(color: Theme.of(context).dividerColor),
        ),
        child: ListTile(
          dense: true,
          leading: Icon(icon, size: 20, color: AppTheme.primaryColor),
          title: Text(label,
              style:
                  const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
          trailing: const Icon(Icons.chevron_right, size: 18),
          onTap: () => context.push(route, extra: extra),
        ),
      ),
    );
  }
}
