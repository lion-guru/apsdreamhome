import 'package:flutter/material.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class CommissionDisputesApi {
  Future<Map<String, dynamic>> load() =>
      ApiService().get('/associate/commission-disputes');

  Future<Map<String, dynamic>> raise(Map<String, dynamic> data) =>
      ApiService().post('/associate/commission-disputes', data: data);
}

/// Commission disputes: list my disputes + raise a new one. Resolution stays
/// on the admin web desk.
class AssociateCommissionDisputesPage extends StatefulWidget {
  final CommissionDisputesApi? api;
  const AssociateCommissionDisputesPage({super.key, this.api});

  @override
  State<AssociateCommissionDisputesPage> createState() =>
      _AssociateCommissionDisputesPageState();
}

class _AssociateCommissionDisputesPageState
    extends State<AssociateCommissionDisputesPage> {
  CommissionDisputesApi get _api => widget.api ?? CommissionDisputesApi();

  bool _loading = true;
  Object? _error;
  List<Map<String, dynamic>> _disputes = const [];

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
      if (res['success'] != true || res['data'] is! Map) {
        throw Exception(res['error']?.toString() ??
            AppLocalizations.current.assocDispLoadFallback);
      }
      final data = Map<String, dynamic>.from(res['data'] as Map);
      setState(() {
        _disputes = ((data['disputes'] as List?) ?? const [])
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

  Future<void> _raise() async {
    final payload = await showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      isScrollControlled: true,
      builder: (_) => const _RaiseDisputeSheet(),
    );
    if (payload == null || !mounted) return;
    try {
      final res = await _api.raise(payload);
      if (!mounted) return;
      final ok = res['success'] == true;
      final l10n = AppLocalizations.of(context);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res['message']?.toString() ??
              res['error']?.toString() ??
              (ok ? l10n.assocDispRaised : l10n.assocDispRaiseFailed)),
          backgroundColor: ok ? const Color(0xFF15803D) : Colors.red,
        ),
      );
      if (ok) await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('$e'), backgroundColor: Colors.red),
      );
    }
  }

  (Color, Color) _statusColors(String status) {
    if (const ['resolved', 'closed', 'approved'].contains(status)) {
      return (const Color(0xFFDCFCE7), const Color(0xFF166534));
    }
    if (const ['rejected', 'cancelled'].contains(status)) {
      return (const Color(0xFFFEE2E2), const Color(0xFF991B1B));
    }
    return (const Color(0xFFFEF3C7), const Color(0xFF92400E));
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.assocDispTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _raise,
        icon: const Icon(Icons.report_problem_outlined),
        label: Text(l10n.assocDispRaiseAction),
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
            child: ElevatedButton(
                onPressed: _load, child: Text(l10n.retry)),
          ),
        ],
      );
    }
    if (_disputes.isEmpty) {
      return ListView(
        children: [
          const SizedBox(height: 100),
          const Icon(Icons.handshake_outlined, size: 56, color: Colors.black26),
          const SizedBox(height: 12),
          Center(
            child: Text(
              l10n.assocDispEmpty,
              textAlign: TextAlign.center,
              style: const TextStyle(color: Colors.black54, fontSize: 12),
            ),
          ),
        ],
      );
    }
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 90),
      children: [for (final dispute in _disputes) _card(dispute)],
    );
  }

  Widget _card(Map<String, dynamic> dispute) {
    final l10n = AppLocalizations.of(context);
    final status = (dispute['status'] ?? 'open').toString();
    final (bg, fg) = _statusColors(status);
    final amount = (dispute['amount_claimed'] as num?)?.toDouble() ?? 0;
    final created = dispute['created_at']?.toString() ?? '';
    final resolution = dispute['resolution_note']?.toString() ?? '';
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
          Row(
            children: [
              Expanded(
                child: Text(
                  dispute['title']?.toString() ?? l10n.assocDispFallbackTitle,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                      fontSize: 13, fontWeight: FontWeight.w700),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(
                    color: bg, borderRadius: BorderRadius.circular(10)),
                child: Text(statusLabel(AppLocalizations.of(context), status),
                    style: TextStyle(
                        fontSize: 8, color: fg, fontWeight: FontWeight.w700)),
              ),
            ],
          ),
          if (amount > 0)
            Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Text(l10n.assocDispClaimed(amount.toStringAsFixed(0)),
                  style: const TextStyle(fontSize: 11, color: Colors.black54)),
            ),
          if ((dispute['description']?.toString() ?? '').isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text(
                dispute['description'].toString(),
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 11, color: Colors.black54),
              ),
            ),
          if (resolution.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Container(
                width: double.infinity,
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: const Color(0xFFF0FDF4),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(l10n.assocDispResolution(resolution),
                    style: const TextStyle(
                        fontSize: 11, color: Color(0xFF166534))),
              ),
            ),
          if (created.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Text(
                created.length >= 10 ? created.substring(0, 10) : created,
                style: const TextStyle(fontSize: 9, color: Colors.black38),
              ),
            ),
        ],
      ),
    );
  }
}

class _RaiseDisputeSheet extends StatefulWidget {
  const _RaiseDisputeSheet();

  @override
  State<_RaiseDisputeSheet> createState() => _RaiseDisputeSheetState();
}

class _RaiseDisputeSheetState extends State<_RaiseDisputeSheet> {
  final _title = TextEditingController();
  final _description = TextEditingController();
  final _amount = TextEditingController();

  @override
  void dispose() {
    _title.dispose();
    _description.dispose();
    _amount.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Padding(
      padding: EdgeInsets.only(
        left: 16,
        right: 16,
        top: 16,
        bottom: MediaQuery.of(context).viewInsets.bottom + 16,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(l10n.assocDispSheetTitle,
              style:
                  const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
          const SizedBox(height: 12),
          TextField(
            controller: _title,
            decoration: InputDecoration(
                labelText: l10n.assocDispTitleLabel,
                isDense: true,
                border: const OutlineInputBorder()),
          ),
          const SizedBox(height: 10),
          TextField(
            controller: _description,
            maxLines: 3,
            decoration: InputDecoration(
                labelText: l10n.assocDispDescLabel,
                isDense: true,
                border: const OutlineInputBorder()),
          ),
          const SizedBox(height: 10),
          TextField(
            controller: _amount,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            decoration: InputDecoration(
                labelText: l10n.assocDispAmountLabel,
                isDense: true,
                border: const OutlineInputBorder()),
          ),
          const SizedBox(height: 14),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              onPressed: () {
                if (_title.text.trim().isEmpty ||
                    _description.text.trim().isEmpty) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(
                        content: Text(l10n.assocDispRequired),
                        backgroundColor: Colors.red),
                  );
                  return;
                }
                final amount = double.tryParse(_amount.text.trim());
                Navigator.of(context).pop({
                  'title': _title.text.trim(),
                  'description': _description.text.trim(),
                  if (amount != null && amount > 0) 'amount_claimed': amount,
                });
              },
              child: Text(l10n.assocDispSubmit),
            ),
          ),
        ],
      ),
    );
  }
}

