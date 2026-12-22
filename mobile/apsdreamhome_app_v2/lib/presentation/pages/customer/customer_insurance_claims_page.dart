import 'package:flutter/material.dart';

import '../../../core/localization/app_localizations.dart';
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

  static const _claimTypeKeys = <String>[
    'damage',
    'theft',
    'fire',
    'water',
    'other',
  ];

  String _claimTypeLabel(String? key) {
    final l10n = AppLocalizations.of(context);
    switch (key) {
      case 'damage':
        return l10n.claimTypeDamage;
      case 'theft':
        return l10n.claimTypeTheft;
      case 'fire':
        return l10n.claimTypeFire;
      case 'water':
        return l10n.claimTypeWater;
      case 'other':
        return l10n.claimTypeOther;
      default:
        return key ?? l10n.claimFallback;
    }
  }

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
        throw Exception(res['error']?.toString() ??
            AppLocalizations.of(context).insuranceLoadFailed);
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
      _snack(AppLocalizations.of(context).claimValidation, red: true);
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
      _snack(res['message']?.toString() ??
          AppLocalizations.of(context).claimFiled);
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
        title: Text(AppLocalizations.of(context).insuranceClaimsTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: RefreshIndicator(onRefresh: _load, child: _body()),
    );
  }

  Widget _body() {
    final l10n = AppLocalizations.of(context);
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          Center(child: Text(l10n.errorWith('$_error'))),
          const SizedBox(height: 12),
          Center(
            child: ElevatedButton(onPressed: _load, child: Text(l10n.retry)),
          ),
        ],
      );
    }
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Text(l10n.myPolicies,
            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
        const SizedBox(height: 8),
        if (_policies.isEmpty)
          Text(l10n.noInsurancePolicies,
              style: const TextStyle(fontSize: 11, color: Colors.black45))
        else
          for (final policy in _policies) _policyCard(policy),
        const SizedBox(height: 16),
        if (_policies.isNotEmpty) _claimForm(),
        const SizedBox(height: 16),
        Text(l10n.myClaims,
            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
        const SizedBox(height: 8),
        if (_claims.isEmpty)
          Text(l10n.noClaims,
              style: const TextStyle(fontSize: 11, color: Colors.black45))
        else
          for (final claim in _claims) _claimCard(claim),
      ],
    );
  }

  Widget _policyCard(Map<String, dynamic> policy) {
    final l10n = AppLocalizations.of(context);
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
                child: Text(policy['policy_number']?.toString() ?? l10n.policyLabel,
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
          Text(l10n.sumInsured(_inr(policy['sum_insured'])),
              style: const TextStyle(fontSize: 10.5)),
        ],
      ),
    );
  }

  Widget _claimForm() {
    final l10n = AppLocalizations.of(context);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(l10n.fileAClaim,
            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
        const SizedBox(height: 8),
        DropdownButtonFormField<int>(
          initialValue: _policyId,
          isExpanded: true,
          decoration: InputDecoration(
              labelText: l10n.policyLabel,
              isDense: true,
              border: const OutlineInputBorder()),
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
          decoration: InputDecoration(
              labelText: l10n.claimTypeLabel,
              isDense: true,
              border: const OutlineInputBorder()),
          items: [
            for (final type in _claimTypeKeys)
              DropdownMenuItem(value: type, child: Text(_claimTypeLabel(type))),
          ],
          onChanged: (v) => setState(() => _claimType = v ?? 'damage'),
        ),
        const SizedBox(height: 10),
        InkWell(
          onTap: _pickDate,
          child: ConstrainedBox(
            constraints: const BoxConstraints(minHeight: 48),
            child: InputDecorator(
              decoration: InputDecoration(
                  labelText: l10n.incidentDateLabel,
                  isDense: true,
                  border: const OutlineInputBorder()),
              child: Text(
                _incidentDate == null
                    ? l10n.pickDateHint
                    : '${_incidentDate!.day}/${_incidentDate!.month}/${_incidentDate!.year}',
                style: const TextStyle(fontSize: 12.5),
              ),
            ),
          ),
        ),
        const SizedBox(height: 10),
        TextField(
          controller: _loss,
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          decoration: InputDecoration(
              labelText: l10n.estimatedLossLabel,
              isDense: true,
              border: const OutlineInputBorder()),
        ),
        const SizedBox(height: 10),
        TextField(
          controller: _description,
          maxLines: 3,
          decoration: InputDecoration(
              labelText: l10n.whatHappenedHint,
              isDense: true,
              border: const OutlineInputBorder()),
        ),
        const SizedBox(height: 10),
        SizedBox(
          width: double.infinity,
          child: ElevatedButton.icon(
            onPressed: _submitting ? null : _submit,
            icon: const Icon(Icons.shield_outlined, size: 18),
            label: Text(l10n.fileClaimAction),
          ),
        ),
      ],
    );
  }

  Widget _claimCard(Map<String, dynamic> claim) {
    final l10n = AppLocalizations.of(context);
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
                  '${_claimTypeLabel(claim['claim_type']?.toString())} · ${claim['policy_number'] ?? ''}',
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
                l10n.incidentLine('${claim['incident_date']}'),
              if ((claim['estimated_loss'] as num?)?.toDouble() != null)
                l10n.lossLine(_inr(claim['estimated_loss'])),
              if ((claim['payout_amount'] as num?)?.toDouble() != null)
                l10n.payoutLine(_inr(claim['payout_amount'])),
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
