import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class AssociateCustomersApi {
  Future<Map<String, dynamic>> list() =>
      ApiService().get('/associate/my-customers');

  Future<Map<String, dynamic>> detail(int id) =>
      ApiService().get('/associate/customers/$id');
}

/// The associate's own customer book (GET /associate/my-customers).
/// Mirrors the web Associate desk: customers referred by this associate with
/// their booking count.
class AssociateMyCustomersPage extends StatefulWidget {
  final AssociateCustomersApi? api;
  const AssociateMyCustomersPage({super.key, this.api});

  @override
  State<AssociateMyCustomersPage> createState() =>
      _AssociateMyCustomersPageState();
}

class _AssociateMyCustomersPageState extends State<AssociateMyCustomersPage> {
  AssociateCustomersApi get _api => widget.api ?? AssociateCustomersApi();

  bool _loading = true;
  Object? _error;
  List<Map<String, dynamic>> _customers = const [];
  String _query = '';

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
      final res = await _api.list();
      if (!mounted) return;
      if (res['success'] != true) {
        throw Exception(res['error']?.toString() ?? 'Customers load nahi hue');
      }
      setState(() {
        _customers = ((res['data'] as List?) ?? const [])
            .whereType<Map<String, dynamic>>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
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

  void _openCustomer(Map<String, dynamic> customer) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (sheetContext) => _CustomerDetailSheet(
        api: _api,
        customer: customer,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final q = _query.trim().toLowerCase();
    final visible = q.isEmpty
        ? _customers
        : _customers
            .where((c) =>
                (c['name'] ?? '').toString().toLowerCase().contains(q) ||
                (c['phone'] ?? '').toString().toLowerCase().contains(q) ||
                (c['email'] ?? '').toString().toLowerCase().contains(q))
            .toList();
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.assocCustomersTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
            child: TextField(
              onChanged: (v) => setState(() => _query = v),
              decoration: InputDecoration(
                hintText: l10n.assocCustomersSearchHint,
                prefixIcon: const Icon(Icons.search, size: 20),
                isDense: true,
                filled: true,
                fillColor: Colors.grey.shade100,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(10),
                  borderSide: BorderSide.none,
                ),
              ),
            ),
          ),
          Expanded(child: _body(visible)),
        ],
      ),
    );
  }

  Widget _body(List<Map<String, dynamic>> visible) {
    final l10n = AppLocalizations.of(context);
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          Center(child: Text(l10n.assocCustomersError(_error!))),
          const SizedBox(height: 12),
          Center(
            child: ElevatedButton(onPressed: _load, child: Text(l10n.retry)),
          ),
        ],
      );
    }
    if (visible.isEmpty) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          const Icon(Icons.people_outline, size: 56, color: Colors.black26),
          const SizedBox(height: 12),
          Center(
            child: Text(
              _customers.isEmpty
                  ? l10n.assocCustomersEmpty
                  : l10n.assocCustomersNoMatch,
              style: const TextStyle(color: Colors.black54, fontSize: 12),
            ),
          ),
        ],
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.builder(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
        itemCount: visible.length,
        itemBuilder: (context, i) {
          final c = visible[i];
          final bookings = (c['booking_count'] as num?)?.toInt() ?? 0;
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
              leading: CircleAvatar(
                radius: 16,
                backgroundColor: AppTheme.primaryColor.withValues(alpha: 0.1),
                child: Text(
                  (c['name']?.toString().isNotEmpty ?? false)
                      ? c['name'].toString()[0].toUpperCase()
                      : '?',
                  style: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.primaryColor),
                ),
              ),
              title: Text(c['name']?.toString() ?? 'Customer',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                      fontSize: 13, fontWeight: FontWeight.w600)),
              subtitle: Text(
                [
                  c['phone']?.toString() ?? '',
                  c['city']?.toString() ?? '',
                ].where((e) => e.isNotEmpty && e != 'null').join(' · '),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 10),
              ),
              trailing: Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: const Color(0xFFE0F2FE),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(l10n.assocCustomersBookingsCount(bookings),
                    style: const TextStyle(
                        fontSize: 9,
                        color: Color(0xFF075985),
                        fontWeight: FontWeight.w700)),
              ),
              onTap: () => _openCustomer(c),
              ),
            ),
          );
        },
      ),
    );
  }
}

/// Bottom sheet showing one referred customer and the bookings this associate
/// owns, mirroring the web Associate customer detail page (e-sign status,
/// signed date, nominee, paid sum from cleared receipts).
class _CustomerDetailSheet extends StatefulWidget {
  final AssociateCustomersApi api;
  final Map<String, dynamic> customer;

  const _CustomerDetailSheet({required this.api, required this.customer});

  @override
  State<_CustomerDetailSheet> createState() => _CustomerDetailSheetState();
}

class _CustomerDetailSheetState extends State<_CustomerDetailSheet> {
  bool _loading = true;
  String? _error;
  Map<String, dynamic>? _detail;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final id = (widget.customer['id'] as num?)?.toInt();
    if (id == null) {
      setState(() => _loading = false);
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await widget.api.detail(id);
      if (!mounted) return;
      if (res['success'] != true) {
        throw Exception(res['error']?.toString() ?? 'load_failed');
      }
      final raw = res['data'];
      setState(() {
        _detail = raw is Map ? Map<String, dynamic>.from(raw) : null;
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString();
        _loading = false;
      });
    }
  }

  String _money(dynamic value) {
    final n = value is num
        ? value
        : num.tryParse(value?.toString() ?? '') ?? 0;
    return NumberFormat.currency(locale: 'en_IN', symbol: '₹', decimalDigits: 0)
        .format(n);
  }

  String _fmtDate(dynamic raw) {
    final s = raw?.toString().trim() ?? '';
    if (s.isEmpty) return '';
    final dt = DateTime.tryParse(s);
    if (dt == null) return s;
    return DateFormat('dd MMM yyyy').format(dt);
  }

  Widget _chip(String text, IconData icon) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: Colors.grey.shade100,
        borderRadius: BorderRadius.circular(10),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 12, color: Colors.black54),
          const SizedBox(width: 4),
          Text(text, style: const TextStyle(fontSize: 11)),
        ],
      ),
    );
  }

  Widget _bookingCard(
      BuildContext context, AppLocalizations l10n, Map<String, dynamic> b) {
    final plot = (b['plot_number'] ?? '').toString().trim();
    final colony = (b['colony_name'] ?? '').toString().trim();
    final esign = (b['esign_status'] ?? '').toString().trim();
    final signedAt = _fmtDate(b['esign_signed_at']);
    final nominee = (b['nominee_name'] ?? '').toString().trim();
    final nomineeRelation = (b['nominee_relation'] ?? '').toString().trim();
    final status = (b['status'] ?? '').toString().trim().replaceAll('_', ' ');
    final location = [
      if (colony.isNotEmpty && colony != 'null') colony,
      if (plot.isNotEmpty && plot != 'null') 'Plot #$plot',
    ].join(' · ');
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.grey.shade50,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: Colors.grey.shade200),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  '#${b['booking_number'] ?? b['id']}',
                  style: const TextStyle(
                      fontSize: 13, fontWeight: FontWeight.w700),
                ),
              ),
              if (status.isNotEmpty)
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                  decoration: BoxDecoration(
                    color: const Color(0xFFE0F2FE),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(
                    status,
                    style: const TextStyle(
                        fontSize: 9,
                        color: Color(0xFF075985),
                        fontWeight: FontWeight.w700),
                  ),
                ),
            ],
          ),
          if (location.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(location, style: const TextStyle(fontSize: 12)),
          ],
          const SizedBox(height: 4),
          Text(
            'Total ${_money(b['total_plot_value'])} · Paid ${_money(b['paid_amount'])}',
            style: const TextStyle(fontSize: 11, color: Colors.black54),
          ),
          if (esign.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text(
                l10n.agentBookEsignStatus(esign) +
                    (signedAt.isNotEmpty
                        ? ' (${l10n.agentBookEsignSignedAt(signedAt)})'
                        : ''),
                style: const TextStyle(fontSize: 11, color: Colors.black54),
              ),
            ),
          if (nominee.isNotEmpty && nominee != 'null')
            Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Text(
                l10n.agentBookNominee(
                  nominee,
                  nomineeRelation == 'null' ? '' : nomineeRelation,
                ),
                style: const TextStyle(fontSize: 11, color: Colors.black54),
              ),
            ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final c = _detail ?? widget.customer;
    final rawBookings = _detail?['bookings'];
    final bookings = rawBookings is List
        ? rawBookings
            .whereType<Map<dynamic, dynamic>>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList()
        : <Map<String, dynamic>>[];
    final phone = (c['phone'] ?? '').toString().trim();
    final city = (c['city'] ?? '').toString().trim();
    final email = (c['email'] ?? '').toString().trim();
    return SafeArea(
      top: false,
      child: SingleChildScrollView(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 18, 20, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(c['name']?.toString() ?? 'Customer',
                  style: const TextStyle(
                      fontSize: 16, fontWeight: FontWeight.w700)),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 4,
                children: [
                  if (phone.isNotEmpty && phone != 'null')
                    _chip(phone, Icons.phone_outlined),
                  if (city.isNotEmpty && city != 'null')
                    _chip(city, Icons.location_city_outlined),
                ],
              ),
              if (email.isNotEmpty && email != 'null')
                Padding(
                  padding: const EdgeInsets.only(top: 6),
                  child: Text(email,
                      style:
                          const TextStyle(fontSize: 12, color: Colors.black54)),
                ),
              const SizedBox(height: 12),
              if (_loading)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 16),
                  child: Center(
                      child: CircularProgressIndicator(strokeWidth: 2)),
                )
              else if (_error != null)
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        l10n.assocCustomersDetailLoadError,
                        style: const TextStyle(fontSize: 11, color: Colors.black54),
                      ),
                    ),
                    TextButton(onPressed: _load, child: Text(l10n.retry)),
                  ],
                )
              else if (bookings.isEmpty)
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: Text(
                    l10n.assocCustomersNoBookings,
                    style: const TextStyle(fontSize: 12, color: Colors.black54),
                  ),
                )
              else
                for (final b in bookings) _bookingCard(context, l10n, b),
              const SizedBox(height: 8),
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                  onPressed: () {
                    Navigator.of(context).pop();
                    context.push('/associate/bookings');
                  },
                  icon: const Icon(Icons.book_online_outlined, size: 18),
                  label: Text(l10n.assocCustomersViewBookings),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
