import 'package:flutter/material.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

/// Thin API wrapper so widget tests can fake it.
class SnaggingApi {
  Future<Map<String, dynamic>> load() =>
      ApiService().get('/customer/snagging');

  Future<Map<String, dynamic>> submit(Map<String, dynamic> data) =>
      ApiService().post('/customer/snagging', data: data);
}

/// Report defects (snagging) on a booked plot + track my reports.
class CustomerSnaggingPage extends StatefulWidget {
  final SnaggingApi? api;
  const CustomerSnaggingPage({super.key, this.api});

  @override
  State<CustomerSnaggingPage> createState() => _CustomerSnaggingPageState();
}

class _CustomerSnaggingPageState extends State<CustomerSnaggingPage> {
  SnaggingApi get _api => widget.api ?? SnaggingApi();

  bool _loading = true;
  bool _submitting = false;
  Object? _error;
  List<Map<String, dynamic>> _bookings = const [];
  List<Map<String, dynamic>> _reports = const [];

  final _defectType = TextEditingController();
  final _description = TextEditingController();
  int? _bookingId;
  String _severity = 'medium';

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _defectType.dispose();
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
        throw Exception(
            res['error']?.toString() ??
            AppLocalizations.current.snaggingLoadFailed);
      }
      final data = Map<String, dynamic>.from(res['data'] as Map);
      List<Map<String, dynamic>> rows(dynamic raw) =>
          ((raw as List?) ?? const [])
              .whereType<Map<String, dynamic>>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
      setState(() {
        _bookings = rows(data['bookings']);
        _reports = rows(data['reports']);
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

  Future<void> _submit() async {
    if (_bookingId == null ||
        _defectType.text.trim().isEmpty ||
        _description.text.trim().isEmpty) {
      _snack(AppLocalizations.of(context).snaggingFieldsRequired, red: true);
      return;
    }
    setState(() => _submitting = true);
    try {
      final res = await _api.submit({
        'booking_id': _bookingId,
        'defect_type': _defectType.text.trim(),
        'description': _description.text.trim(),
        'severity': _severity,
      });
      if (!mounted) return;
      _snack(res['message']?.toString() ??
          AppLocalizations.of(context).snaggingSubmitted);
      _defectType.clear();
      _description.clear();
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

  (Color, Color) _severityColors(String severity) {
    switch (severity) {
      case 'critical':
      case 'high':
        return (const Color(0xFFFEE2E2), const Color(0xFF991B1B));
      case 'medium':
        return (const Color(0xFFFEF3C7), const Color(0xFF92400E));
      default:
        return (const Color(0xFFE0F2FE), const Color(0xFF075985));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).reportDefectTitle),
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
        if (_bookings.isEmpty)
          Padding(
            padding: const EdgeInsets.only(bottom: 12),
            child: Text(
              l10n.noBookingForDefect,
              style: const TextStyle(fontSize: 12, color: Colors.black54),
            ),
          )
        else ...[
          DropdownButtonFormField<int>(
            initialValue: _bookingId,
            isExpanded: true,
            decoration: InputDecoration(
                labelText: l10n.labelBooking,
                isDense: true,
                border: const OutlineInputBorder()),
            items: [
              for (final b in _bookings)
                DropdownMenuItem(
                  value: (b['id'] as num?)?.toInt(),
                  child: Text(
                    '${b['booking_number'] ?? b['id']} · ${b['colony_name'] ?? ''} ${b['plot_number'] ?? ''}',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
            ],
            onChanged: (v) => setState(() => _bookingId = v),
          ),
          const SizedBox(height: 10),
          TextField(
            controller: _defectType,
            decoration: InputDecoration(
                labelText: l10n.defectTypeLabel,
                isDense: true,
                border: const OutlineInputBorder()),
          ),
          const SizedBox(height: 10),
          TextField(
            controller: _description,
            maxLines: 3,
            decoration: InputDecoration(
                labelText: l10n.descriptionLabel,
                isDense: true,
                border: const OutlineInputBorder()),
          ),
          const SizedBox(height: 10),
          DropdownButtonFormField<String>(
            initialValue: _severity,
            decoration: InputDecoration(
                labelText: l10n.severityLabel,
                isDense: true,
                border: const OutlineInputBorder()),
            items: [
              DropdownMenuItem(value: 'low', child: Text(l10n.sevLow)),
              DropdownMenuItem(value: 'medium', child: Text(l10n.sevMedium)),
              DropdownMenuItem(value: 'high', child: Text(l10n.sevHigh)),
              DropdownMenuItem(value: 'critical', child: Text(l10n.sevCritical)),
            ],
            onChanged: (v) => setState(() => _severity = v ?? 'medium'),
          ),
          const SizedBox(height: 10),
          Text(
            l10n.photoAttachWebHint,
            style: const TextStyle(fontSize: 10, color: Colors.black45),
          ),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: _submitting ? null : _submit,
              icon: const Icon(Icons.report_problem_outlined, size: 18),
              label: Text(l10n.submitDefectReport),
            ),
          ),
        ],
        const SizedBox(height: 16),
        Text(l10n.myReports,
            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
        const SizedBox(height: 8),
        if (_reports.isEmpty)
          Text(l10n.noDefectReports,
              style: const TextStyle(fontSize: 11, color: Colors.black45))
        else
          for (final report in _reports) _reportCard(report),
      ],
    );
  }

  Widget _reportCard(Map<String, dynamic> report) {
    final l10n = AppLocalizations.of(context);
    final severity = (report['severity'] ?? 'medium').toString();
    final (bg, fg) = _severityColors(severity);
    final created = report['created_at']?.toString() ?? '';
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
                  report['defect_type']?.toString() ?? l10n.defectFallback,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                      fontSize: 12.5, fontWeight: FontWeight.w700),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                decoration: BoxDecoration(
                    color: bg, borderRadius: BorderRadius.circular(10)),
                child: Text(severity.toUpperCase(),
                    style: TextStyle(
                        fontSize: 8, color: fg, fontWeight: FontWeight.w700)),
              ),
            ],
          ),
          if ((report['description']?.toString() ?? '').isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Text(
                report['description'].toString(),
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 11, color: Colors.black54),
              ),
            ),
          const SizedBox(height: 4),
          Text(
            [
              l10n.statusLine('${report['status'] ?? 'open'}'),
              if ((report['assigned_vendor_name']?.toString() ?? '').isNotEmpty)
                report['assigned_vendor_name'].toString(),
              if (created.length >= 10) created.substring(0, 10),
            ].join(' · '),
            style: const TextStyle(fontSize: 9.5, color: Colors.black45),
          ),
        ],
      ),
    );
  }
}
