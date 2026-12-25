import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:share_plus/share_plus.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';

class ReraLookupPage extends StatefulWidget {
  const ReraLookupPage({super.key});

  @override
  State<ReraLookupPage> createState() => _ReraLookupPageState();
}

class _ReraLookupPageState extends State<ReraLookupPage> {
  final _reraController = TextEditingController();
  Map<String, dynamic>? _result;
  bool _searching = false;
  bool _searched = false;
  List<Map<String, dynamic>> _projects = [];
  bool _loadingProjects = true;

  @override
  void initState() {
    super.initState();
    _loadProjects();
  }

  Future<void> _loadProjects() async {
    try {
      AppConstants.initBaseUrl();
      final url = '${AppConstants.baseUrl}/api/v2/mobile/rera/projects';
      final resp = await http
          .get(Uri.parse(url))
          .timeout(const Duration(seconds: 10));
      if (resp.statusCode == 200) {
        final data = jsonDecode(resp.body);
        if (data['success'] == true && data['data'] is List) {
          setState(() {
            _projects = (data['data'] as List).cast<Map<String, dynamic>>();
            _loadingProjects = false;
          });
          return;
        }
      }
    } catch (_) {}
    setState(() {
      _projects = [];
      _loadingProjects = false;
    });
  }

  @override
  void dispose() {
    _reraController.dispose();
    super.dispose();
  }

  Future<void> _search() async {
    final query = _reraController.text.trim();
    if (query.isEmpty) {
      final l10n = AppLocalizations.of(context);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(l10n.reraEnterPrompt),
          backgroundColor: AppTheme.errorColor,
          behavior: SnackBarBehavior.floating,
        ),
      );
      return;
    }

    setState(() {
      _searching = true;
      _searched = true;
    });

    // Try API first
    try {
      AppConstants.initBaseUrl();
      final url =
          '${AppConstants.baseUrl}/api/v2/mobile/rera/verify/${Uri.encodeComponent(query)}';
      final resp = await http
          .get(Uri.parse(url))
          .timeout(const Duration(seconds: 10));
      if (resp.statusCode == 200) {
        final data = jsonDecode(resp.body);
        if (data['success'] == true && data['data'] is Map) {
          final project = data['data'] as Map<String, dynamic>;
          setState(() {
            _searching = false;
            final reraNo = _safeText(project['rera_number'], '').trim();
            final addr = '${project['address'] ?? ''} ${project['city'] ?? ''}'.trim();
            _result = {
              'rera': reraNo.isNotEmpty ? reraNo : 'Not published yet',
              'project': _safeText(project['project_name'], 'Project name pending'),
              'builder': _safeText(project['builder_name'], 'APS Dream Homes'),
              'status': _safeText(project['status'], 'Not published yet'),
              'approved': _safeText(project['registration_date'], 'Not published yet'),
              'validTill': _safeText(project['valid_upto'] ?? project['validity_date'], 'Not published yet'),
              'area': _safeText(project['total_area'] ?? project['area_sqm'], 'Not published yet'),
              'units': _safeText(project['total_units'], 'Not published yet'),
              'address': addr.isNotEmpty ? addr : 'Not published yet',
            };
          });
          return;
        }
      }
    } catch (_) {}

    // Fallback to local search
    await Future.delayed(const Duration(milliseconds: 500));
    final match = _projects
        .where(
          (p) => _safeText(p['rera_number'] ?? p['rera'], '')
              .toLowerCase()
              .contains(query.toLowerCase()),
        )
        .toList();

    setState(() {
      _searching = false;
      _result = match.isNotEmpty ? match.first : null;
    });
  }

  /// Never render a literal "null" from API rows with NULL columns.
  String _safeText(dynamic value, [String fallback = 'Not published']) {
    if (value == null) return fallback;
    final text = value.toString().trim();
    if (text.isEmpty || text.toLowerCase() == 'null') return fallback;
    return text;
  }

  void _share() {
    if (_result == null) return;
    final l10n = AppLocalizations.of(context);
    SharePlus.instance.share(ShareParams(
      text: l10n.reraShareText(
        _safeText(_result!['project'], 'Project name pending'),
        _safeText(_result!['rera'], 'RERA number not published yet'),
        _safeText(_result!['status'], 'Status not published'),
        _safeText(_result!['builder'], ''),
      ),
    ));
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.reraTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        actions: [
          _result != null
              ? IconButton(icon: const Icon(Icons.share), tooltip: l10n.share, onPressed: _share)
              : const SizedBox(),
        ],
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildHeader(l10n),
            const SizedBox(height: 24),
            _buildSearchBox(l10n),
            const SizedBox(height: 24),
            if (_searching)
              const Center(
                child: CircularProgressIndicator(color: AppTheme.primaryColor),
              ),
            if (_searched && !_searching && _result == null) _buildNotFound(l10n),
            if (_result != null && !_searching) _buildResult(l10n),
            if (!_searched) ...[
              const SizedBox(height: 16),
              if (_loadingProjects)
                const Center(child: CircularProgressIndicator())
              else
                _buildQuickList(l10n),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildHeader(AppLocalizations l10n) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF1565C0), Color(0xFF42A5F5)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.verified_rounded, size: 40, color: Colors.white),
          const SizedBox(height: 12),
          Text(
            l10n.reraHeader,
            style: const TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.bold,
              color: Colors.white,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            l10n.reraSubtitle,
            style: TextStyle(
              fontSize: 13,
              color: Colors.white.withValues(alpha: 0.85),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSearchBox(AppLocalizations l10n) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            blurRadius: 10,
          ),
        ],
      ),
      child: Row(
        children: [
          Expanded(
            child: TextField(
              controller: _reraController,
              decoration: InputDecoration(
                labelText: l10n.reraEnterNumber,
                hintText: l10n.reraHint,
                prefixIcon: const Icon(Icons.search_rounded),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
                contentPadding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 14,
                ),
              ),
              textInputAction: TextInputAction.search,
              onSubmitted: (_) => _search(),
            ),
          ),
          const SizedBox(width: 12),
          Semantics(
            label: l10n.reraSearchLabel,
            button: true,
            child: GestureDetector(
              onTap: _search,
              child: Container(
                width: 50,
                height: 50,
                decoration: BoxDecoration(
                  color: AppTheme.primaryColor,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(Icons.search_rounded, color: Colors.white),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildNotFound(AppLocalizations l10n) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.red.shade200),
      ),
      child: Column(
        children: [
          Icon(
            Icons.error_outline_rounded,
            size: 48,
            color: Colors.red.shade300,
          ),
          const SizedBox(height: 12),
          Text(
            l10n.reraNoRecord,
            style: const TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w700,
              color: Colors.black87,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            l10n.reraNoRecordFor(_reraController.text.trim()),
            style: TextStyle(color: Colors.grey.shade600, fontSize: 13),
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }

  Widget _buildResult(AppLocalizations l10n) {
    final p = _result!;
    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.08),
            blurRadius: 15,
          ),
        ],
      ),
      child: Column(
        children: [
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(16),
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: [Color(0xFF1565C0), Color(0xFF1976D2)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.vertical(top: Radius.circular(12)),
            ),
            child: Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: Colors.greenAccent.withValues(alpha: 0.2),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: const Icon(
                    Icons.check_circle_rounded,
                    color: Colors.greenAccent,
                    size: 28,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        _safeText(p['project'], 'Project name pending'),
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w700,
                          color: Colors.white,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        _safeText(p['rera'], 'RERA number not published yet'),
                        style: TextStyle(
                          fontSize: 12,
                          color: Colors.white.withValues(alpha: 0.8),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              children: [
                _detailRow(l10n.reraStatus, _safeText(p['status'], 'Not published'), Colors.greenAccent.shade700),
                _detailRow(l10n.reraBuilder, _safeText(p['builder'], ''), Colors.black87),
                _detailRow(l10n.reraApproved, _safeText(p['approved'], ''), Colors.black87),
                _detailRow(l10n.reraValidTill, _safeText(p['validTill'], ''), Colors.black87),
                _detailRow(l10n.reraTotalArea, _safeText(p['area'], ''), Colors.black87),
                _detailRow(l10n.reraTotalUnits, _safeText(p['units'], ''), Colors.black87),
                _detailRow(l10n.reraAddress, _safeText(p['address'], ''), Colors.grey.shade700),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _detailRow(String label, String value, Color valueColor) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 110,
            child: Text(
              label,
              style: TextStyle(color: Colors.grey.shade600, fontSize: 13),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: TextStyle(
                color: valueColor,
                fontSize: 13,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildQuickList(AppLocalizations l10n) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          l10n.reraOurProjects,
          style: TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.w700,
            color: Colors.grey.shade800,
          ),
        ),
        const SizedBox(height: 12),
        ..._projects.map(
          (p) {
            // API rows use project_name/rera_number; older payloads used
            // project/rera. A missing RERA number must never render a
            // green "Registered" pill (honesty: status unpublished).
            final reraNo = _safeText(p['rera_number'] ?? p['rera'], '');
            final hasRera = reraNo.isNotEmpty && reraNo != 'Not published yet';
            return Container(
            margin: const EdgeInsets.only(bottom: 10),
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(12),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.04),
                  blurRadius: 8,
                ),
              ],
            ),
            child: Row(
              children: [
                Container(
                  width: 6,
                  height: 50,
                  decoration: BoxDecoration(
                    color: hasRera ? Colors.greenAccent.shade700 : Colors.amber.shade700,
                    borderRadius: BorderRadius.circular(3),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        _safeText(p['project_name'] ?? p['project'], 'Project name pending'),
                        style: const TextStyle(
                          fontWeight: FontWeight.w600,
                          fontSize: 14,
                        ),
                      ),
                      Text(
                        reraNo.isNotEmpty ? reraNo : 'RERA number not published yet',
                        style: TextStyle(
                          color: Colors.grey.shade600,
                          fontSize: 12,
                        ),
                      ),
                    ],
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: hasRera ? Colors.green.shade50 : Colors.amber.shade50,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                        color: hasRera ? Colors.green.shade200 : Colors.amber.shade300),
                  ),
                  child: Text(
                    hasRera
                        ? _safeText(p['status'], 'Status not published')
                        : 'Not published yet',
                    style: TextStyle(
                      color: hasRera ? Colors.green.shade700 : Colors.amber.shade800,
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
            ),
            );
          },
        ),
      ],
    );
  }

}
