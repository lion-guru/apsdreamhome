import 'package:flutter/material.dart';

import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class InsuranceClaimsApi {
  Future<Map<String, dynamic>> load() =>
      ApiService().get('/customer/insurance-claims');

  Future<Map<String, dynamic>> submit(Map<String, dynamic> data) =>
      ApiService().post('/customer/insurance-claims', data: data);
}

/// Customer insurance policies + claims with a file-claim form
/// (mirrors the web /user/insurance-claims desk).
class CustomerInsuranceClaimsPage extends StatefulWidget {
  final InsuranceClaimsApi? api;
  const CustomerInsuranceClaimsPage({super.key, this.api});

  @override
  State<CustomerInsuranceClaimsPage> createState() =>
      _CustomerInsuranceClaimsPageState();
}

class _CustomerInsuranceClaimsPageState
    extends State<CustomerInsuranceClaimsPage> {
  InsuranceClaimsApi get _api => widget.api ?? InsuranceClaimsApi();

  static const _claimTypes = <String, String>{
    'damage': 'Damage',
    'theft': 'Theft',
    'fire': 'Fire',
    'water': 'Water',
    'other': 'Other',
  };

  bool _loading = true;
  bool _submitting = false;
  Object? _error;
  List<Map<String, dynamic>> _policies = const [];
  List<Map<String, dynamic>> _claims = const [];

  int? _policyId;
  String _claimType = 'damage';
  DateTime? _incidentDate;
  final _loss = TextEditingController();
  final _description = TextEditingController();

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _loss.dispose();
    _description.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await _api.load();
      if (!mounted) return;
      if (res['success'] != true || res['data'] is! Map) {
        throw Exception(res['error']?.toString() ?? 'Insurance data load nahi hua');
      }
      final data = Map<String, dynamic>.from(res['data'] as Map);
      List<Map<String, dynamic>> rows(dynamic raw) => ((raw as List?) ?? const [])
          .whereType<Map<String, dynamic>>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList();
      setState(() {
        _policies = rows(data['policies']);
        _claims = rows(data['claims']);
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

  Future<void> _pickDate() async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: _incidentDate ?? now,
      firstDate: DateTime(now.year - 5),
      lastDate: now,
    );
    if (picked != null) setState(() => _incidentDate = picked);
  }

  Future<void> _submit() async {
    if (_policyId == null || _incidentDate == null ||
        _description.text.trim().isEmpty) {
      _snack('Policy, incident date aur description zaroori hain', red: true);
      return;
    }
    setState(() => _submitting = true);
    try {
      final res = await _api.submit({
        'policy_id': _policyId,
        'claim_type': _claimType,
        'incident_date':
            '${_incidentDate!.year.toString().padLeft(4, '0')}-${_incidentDate!.month.toString().padLeft(2, '0')}-${_incidentDate!.day.toString().padLeft(2, '0')}',
        'estimated_loss': double.tryParse(_loss.text.trim()) ?? 0,
        'description': _description.text.trim(),
      });
      if (!mounted) return;
      _snack(res['message']?.toString() ?? 'Claim filed');
      _description.clear();
      _loss.clear();
      await _load();
    } catch (e) {
      if (mounted) _snack('$e', red: true);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  void _snack(String message, {bool red = false}) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: red ? Colors.red : const Color(0xFF15803D),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Insurance Claims'),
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
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        const Text('My Policies',
            style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
        const SizedBox(height: 8),
        if (_policies.isEmpty)
          const Text('Koi insurance policy nahi hai.',
              style: TextStyle(fontSize: 11, color: Colors.black45))
        else
          for (final policy in _policies) _policyCard(policy),
        const SizedBox(height: 16),
        if (_policies.isNotEmpty) _claimForm(),
        const SizedBox(height: 16),
        const Text('My Claims',
            style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
        const SizedBox(height: 8),
        if (_claims.isEmpty)
          const Text('Koi claim nahi hai.',
              style: TextStyle(fontSize: 11, color: Colors.black45))
        else
          for (final claim in _claims) _claimCard(claim),
      ],
    );
  }

  Widget _policyCard(Map<String, dynamic> policy) {
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(policy['policy_number']?.toString() ?? 'Policy',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                        fontSize: 12.5, fontWeight: FontWeight.w700)),
              ),
              Text((policy['status'] ?? '').toString().toUpperCase(),
                  style: const TextStyle(fontSize: 9, color: Colors.black54)),
            ],
          ),
          Text(
            '${policy['plan_name'] ?? ''} · ${policy['start_date'] ?? ''} - ${policy['end_date'] ?? ''}',
            style: const TextStyle(fontSize: 10, color: Colors.black54),
          ),
          Text('Sum insured: ${_inr(policy['sum_insured'])}',
              style: const TextStyle(fontSize: 10.5)),
        ],
      ),
    );
  }

  Widget _claimForm() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text('File a Claim',
            style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
        const SizedBox(height: 8),
        DropdownButtonFormField<int>(
          initialValue: _policyId,
          isExpanded: true,
          decoration: const InputDecoration(
              labelText: 'Policy', isDense: true, border: OutlineInputBorder()),
          items: [
            for (final p in _policies)
              DropdownMenuItem(
                value: (p['id'] as num?)?.toInt(),
                child: Text('${p['policy_number'] ?? p['id']}',
                    maxLines: 1, overflow: TextOverflow.ellipsis),
              ),
          ],
          onChanged: (v) => setState(() => _policyId = v),
        ),
        const SizedBox(height: 10),
        DropdownButtonFormField<String>(
          initialValue: _claimType,
          isExpanded: true,
          decoration: const InputDecoration(
              labelText: 'Claim type', isDense: true, border: OutlineInputBorder()),
          items: [
            for (final type in _claimTypes.entries)
              DropdownMenuItem(value: type.key, child: Text(type.value)),
          ],
          onChanged: (v) => setState(() => _claimType = v ?? 'damage'),
        ),
        const SizedBox(height: 10),
        InkWell(
          onTap: _pickDate,
          child: InputDecorator(
            decoration: const InputDecoration(
                labelText: 'Incident date',
                isDense: true,
                border: OutlineInputBorder()),
            child: Text(
              _incidentDate == null
                  ? 'Date chunein'
                  : '${_incidentDate!.day}/${_incidentDate!.month}/${_incidentDate!.year}',
              style: const TextStyle(fontSize: 12.5),
            ),
          ),
        ),
        const SizedBox(height: 10),
        TextField(
          controller: _loss,
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          decoration: const InputDecoration(
              labelText: 'Estimated loss (₹, optional)',
              isDense: true,
              border: OutlineInputBorder()),
        ),
        const SizedBox(height: 10),
        TextField(
          controller: _description,
          maxLines: 3,
          decoration: const InputDecoration(
              labelText: 'What happened?',
              isDense: true,
              border: OutlineInputBorder()),
        ),
        const SizedBox(height: 10),
        SizedBox(
          width: double.infinity,
          child: ElevatedButton.icon(
            onPressed: _submitting ? null : _submit,
            icon: const Icon(Icons.shield_outlined, size: 18),
            label: const Text('File claim'),
          ),
        ),
      ],
    );
  }

  Widget _claimCard(Map<String, dynamic> claim) {
    final created = claim['created_at']?.toString() ?? '';
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  '${_claimTypes[claim['claim_type']] ?? claim['claim_type'] ?? 'Claim'} · ${claim['policy_number'] ?? ''}',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                      fontSize: 12.5, fontWeight: FontWeight.w700),
                ),
              ),
              Text((claim['status'] ?? 'pending').toString().toUpperCase(),
                  style: const TextStyle(fontSize: 9, color: Colors.black54)),
            ],
          ),
          Text(
            [
              if ((claim['incident_date']?.toString() ?? '').isNotEmpty)
                'Incident: ${claim['incident_date']}',
              if ((claim['estimated_loss'] as num?)?.toDouble() != null)
                'Loss: ${_inr(claim['estimated_loss'])}',
              if ((claim['payout_amount'] as num?)?.toDouble() != null)
                'Payout: ${_inr(claim['payout_amount'])}',
              if (created.length >= 10) created.substring(0, 10),
            ].join(' · '),
            style: const TextStyle(fontSize: 10, color: Colors.black54),
          ),
          if ((claim['admin_notes']?.toString() ?? '').isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text(claim['admin_notes'].toString(),
                  style: const TextStyle(fontSize: 10.5, color: Color(0xFF1E40AF))),
            ),
        ],
      ),
    );
  }
}
