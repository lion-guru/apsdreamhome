import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class AssociateCustomersApi {
  Future<Map<String, dynamic>> list() =>
      ApiService().get('/associate/my-customers');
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
      builder: (sheetContext) => SafeArea(
        top: false,
        child: SingleChildScrollView(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(20, 18, 20, 24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(customer['name']?.toString() ?? 'Customer',
                    style: const TextStyle(
                        fontSize: 16, fontWeight: FontWeight.w700)),
                const SizedBox(height: 10),
                for (final entry in customer.entries)
                  if (!const ['id', 'name'].contains(entry.key))
                    Padding(
                      padding: const EdgeInsets.only(bottom: 6),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          SizedBox(
                            width: 110,
                            child: Text(
                              entry.key
                                  .toString()
                                  .replaceAll('_', ' ')
                                  .toUpperCase(),
                              style: const TextStyle(
                                  fontSize: 10, color: Colors.black54),
                            ),
                          ),
                          Expanded(
                            child: Text(
                              entry.value?.toString() ?? '—',
                              style: const TextStyle(
                                  fontSize: 12.5, fontWeight: FontWeight.w600),
                            ),
                          ),
                        ],
                      ),
                    ),
                const SizedBox(height: 8),
                SizedBox(
                  width: double.infinity,
                  child: OutlinedButton.icon(
                    onPressed: () {
                      Navigator.of(sheetContext).pop();
                      context.push('/associate/bookings');
                    },
                    icon: const Icon(Icons.book_online_outlined, size: 18),
                    label: const Text('Bookings dekhein'),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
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
        title: const Text('My Customers'),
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
                hintText: 'Naam, phone ya email...',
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
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          Center(child: Text('Error: $_error')),
          const SizedBox(height: 12),
          Center(
            child: ElevatedButton(onPressed: _load, child: const Text('Retry')),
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
                  ? 'Abhi koi customer aapke code se juda nahi hai.'
                  : 'Is search se koi customer nahi mila.',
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
                child: Text('$bookings bookings',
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
