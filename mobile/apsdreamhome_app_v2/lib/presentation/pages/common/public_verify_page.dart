import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';

/// Public (no-login) document verification page.
/// Twin of the website /verify/{type}/{ref} page - renders the same
/// green "verified" card or red "not found" card for payment receipts,
/// allotment letters, statements, NOCs, registry deeds, etc.
class PublicVerifyPage extends StatefulWidget {
  final String type;
  final String ref;

  const PublicVerifyPage({super.key, required this.type, required this.ref});

  @override
  State<PublicVerifyPage> createState() => _PublicVerifyPageState();
}

class _PublicVerifyPageState extends State<PublicVerifyPage> {
  Map<String, dynamic>? _doc;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _verify();
  }

  Future<void> _verify() async {
    try {
      AppConstants.initBaseUrl();
      final url =
          '${AppConstants.baseUrl}/api/v2/public-verify/${Uri.encodeComponent(widget.type)}/${Uri.encodeComponent(widget.ref)}';
      final resp = await http.get(Uri.parse(url)).timeout(const Duration(seconds: 12));
      if (resp.statusCode == 200) {
        final data = jsonDecode(resp.body) as Map<String, dynamic>;
        setState(() {
          _doc = data['valid'] == true ? (data['doc'] as Map<String, dynamic>? ?? {}) : null;
          _loading = false;
        });
        return;
      }
      setState(() {
        _loading = false;
        _error = AppLocalizations.current
            .pubVerifyServiceError('${resp.statusCode}');
      });
    } catch (e) {
      setState(() {
        _loading = false;
        _error = AppLocalizations.current.pubVerifyUnreachable;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final verified = _doc != null && _error == null;
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.pubVerifyTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? _errorCard(l10n, _error!)
              : verified
                  ? _verifiedCard(l10n)
                  : _notFoundCard(l10n),
    );
  }

  Widget _verifiedCard(AppLocalizations l10n) {
    final doc = _doc!;
    String field(String k) => (doc[k] ?? '').toString().trim();

    // Only rows the backend actually returned — a verified card with five
    // blank rows told the holder nothing.
    final rows = <(String, String)>[
      (l10n.pubVerifyReference, field('ref')),
      (l10n.labelDate, field('date')),
      (l10n.customerLabel, field('who')),
      (l10n.plotLabel, field('plot')),
      (l10n.detailsLabel, field('amount')),
    ].where((r) => r.$2.isNotEmpty).toList();

    final label = field('label');
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.verified_rounded, size: 96, color: Colors.green),
              const SizedBox(height: 16),
              Text(
                  label.isEmpty
                      ? l10n.pubVerifyDocumentVerified
                      : l10n.pubVerifyTypeVerified(label),
                  style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: Colors.green)),
              const SizedBox(height: 4),
              Text(l10n.pubVerifyAuthentic,
                  style: TextStyle(color: Colors.grey.shade700)),
              if (rows.isNotEmpty) ...[
                const SizedBox(height: 20),
                Container(
                  padding: const EdgeInsets.all(18),
                  decoration: BoxDecoration(
                    color: Colors.green.shade50,
                    border: Border.all(color: Colors.green.shade300, width: 1.5),
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      for (var i = 0; i < rows.length; i++) ...[
                        if (i > 0) const SizedBox(height: 8),
                        _row(rows[i].$1, rows[i].$2),
                      ],
                    ],
                  ),
                ),
              ],
              const SizedBox(height: 18),
              Text(l10n.pubVerifyReferenceId(widget.ref),
                  style: TextStyle(color: Colors.grey.shade600, fontSize: 13)),
            ],
          ),
        ),
      ),
    );
  }

  Widget _notFoundCard(AppLocalizations l10n) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.gpp_bad_rounded, size: 96, color: Colors.red),
            const SizedBox(height: 16),
            Text(l10n.pubVerifyNotVerified,
                style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: Colors.red)),
            const SizedBox(height: 4),
            Text(l10n.pubVerifyNotFound,
                style: TextStyle(color: Colors.grey.shade700), textAlign: TextAlign.center),
            const SizedBox(height: 16),
            Text(l10n.pubVerifyRef(widget.ref),
                style: TextStyle(color: Colors.grey.shade600, fontSize: 13)),
            const SizedBox(height: 20),
            Text(l10n.pubVerifyGenuineHint,
                style: TextStyle(color: Colors.grey.shade600, fontSize: 13),
                textAlign: TextAlign.center),
          ],
        ),
      ),
    );
  }

  Widget _errorCard(AppLocalizations l10n, String message) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.wifi_off_rounded, size: 80, color: Colors.orange),
            const SizedBox(height: 16),
            Text(l10n.pubVerifyServiceUnavailable,
                style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
            const SizedBox(height: 8),
            Text(message, style: TextStyle(color: Colors.grey.shade700), textAlign: TextAlign.center),
            const SizedBox(height: 18),
            ElevatedButton.icon(
              onPressed: _verify,
              icon: const Icon(Icons.refresh),
              label: Text(l10n.retry),
            ),
          ],
        ),
      ),
    );
  }

  Widget _row(String label, String value) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 92,
          child: Text(label,
              style: TextStyle(fontWeight: FontWeight.w700, color: Colors.grey.shade800, fontSize: 13)),
        ),
        Expanded(child: Text(value, style: const TextStyle(fontSize: 14))),
      ],
    );
  }
}
