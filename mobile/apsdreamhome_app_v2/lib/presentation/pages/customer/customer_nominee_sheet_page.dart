import 'package:flutter/material.dart';

import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class NomineeSheetApi {
  Future<Map<String, dynamic>> load() =>
      ApiService().get('/customer/nominee-sheet');
}

/// Nominee details registered on the customer's plot bookings (read-only;
/// Aadhaar arrives masked from the server).
class CustomerNomineeSheetPage extends StatefulWidget {
  final NomineeSheetApi? api;
  const CustomerNomineeSheetPage({super.key, this.api});

  @override
  State<CustomerNomineeSheetPage> createState() =>
      _CustomerNomineeSheetPageState();
}

class _CustomerNomineeSheetPageState extends State<CustomerNomineeSheetPage> {
  NomineeSheetApi get _api => widget.api ?? NomineeSheetApi();

  bool _loading = true;
  Object? _error;
  List<Map<String, dynamic>> _rows = const [];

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
      final res = await _api.load();
      if (!mounted) return;
      if (res['success'] != true) {
        throw Exception(res['error']?.toString() ?? 'Nominee sheet load nahi hui');
      }
      setState(() {
        _rows = ((res['data'] as List?) ?? const [])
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

  String _val(Map<String, dynamic> row, String key) {
    final v = row[key]?.toString().trim() ?? '';
    return v.isEmpty || v == 'null' ? '' : v;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Nominee Sheet'),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: RefreshIndicator(onRefresh: _load, child: _body()),
    );
  }

  Widget _body() {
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
    if (_rows.isEmpty) {
      return ListView(
        children: const [
          SizedBox(height: 100),
          Icon(Icons.badge_outlined, size: 56, color: Colors.black26),
          SizedBox(height: 12),
          Center(
            child: Text('Koi plot booking nahi mili.',
                style: TextStyle(color: Colors.black54, fontSize: 12)),
          ),
        ],
      );
    }
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        for (final row in _rows) _card(row),
        const SizedBox(height: 8),
        const Text(
          'Nominee change karne ke liye legal desk se sampark karein - documents (ID proof, relation proof) wahan verify hote hain.',
          style: TextStyle(fontSize: 11, color: Colors.black45),
        ),
      ],
    );
  }

  Widget _card(Map<String, dynamic> row) {
    final name = _val(row, 'nominee_name');
    final fields = <String, String>{
      'Relation': _val(row, 'nominee_relation'),
      'Date of birth': _val(row, 'nominee_dob'),
      'Phone': _val(row, 'nominee_phone'),
      'Aadhaar': _val(row, 'nominee_aadhaar'),
      'Guardian': _val(row, 'guardian_name'),
    }..removeWhere((_, v) => v.isEmpty);
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            _val(row, 'booking_number').isEmpty
                ? 'Booking #${row['id']}'
                : _val(row, 'booking_number'),
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
          ),
          Text(
            [
              _val(row, 'colony_name'),
              if (_val(row, 'plot_number').isNotEmpty)
                'Plot ${_val(row, 'plot_number')}',
              _val(row, 'status'),
            ].where((e) => e.isNotEmpty).join(' · '),
            style: const TextStyle(fontSize: 10.5, color: Colors.black54),
          ),
          const Divider(height: 18),
          if (name.isEmpty)
            const Text(
              'Nominee darj nahi hai - legal desk se update karwayein.',
              style: TextStyle(fontSize: 11.5, color: Color(0xFF92400E)),
            )
          else ...[
            Text(name,
                style: const TextStyle(
                    fontSize: 13, fontWeight: FontWeight.w700)),
            const SizedBox(height: 4),
            for (final entry in fields.entries)
              Padding(
                padding: const EdgeInsets.only(bottom: 3),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    SizedBox(
                      width: 100,
                      child: Text(entry.key,
                          style: const TextStyle(
                              fontSize: 10.5, color: Colors.black54)),
                    ),
                    Expanded(
                      child: Text(entry.value,
                          style: const TextStyle(
                              fontSize: 11.5, fontWeight: FontWeight.w600)),
                    ),
                  ],
                ),
              ),
          ],
        ],
      ),
    );
  }
}
