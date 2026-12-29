import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/services/api_service.dart';
import '../../../core/localization/app_localizations.dart';

/// Message Templates — read-only server catalog (GET /campaign-templates,
/// split by type). Templates are created/managed on the web desk; this
/// page previously showed hard-coded defaults and saved edits only in
/// memory (lost on restart) while claiming "saved" — replaced with the
/// real list and honest empty/error states.
class TemplatesPage extends ConsumerStatefulWidget {
  const TemplatesPage({super.key});

  @override
  ConsumerState<TemplatesPage> createState() => _TemplatesPageState();
}

class _TemplatesPageState extends ConsumerState<TemplatesPage>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;
  bool _isLoading = true;
  String? _error;

  List<Map<String, dynamic>> _smsTemplates = [];
  List<Map<String, dynamic>> _whatsappTemplates = [];
  int _selectedTab = 0;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
    _tabController.addListener(() {
      setState(() => _selectedTab = _tabController.index);
    });
    _loadTemplates();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  bool _isActive(dynamic v) => v == true || v == 1 || v == '1';

  List<dynamic> _parseVariables(dynamic v) {
    if (v is List) return v;
    if (v is String && v.isNotEmpty) {
      try {
        final decoded = jsonDecode(v);
        if (decoded is List) return decoded;
      } catch (_) {
        return v
            .split(',')
            .map((s) => s.trim())
            .where((s) => s.isNotEmpty)
            .toList();
      }
    }
    return [];
  }

  Future<void> _loadTemplates() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final api = ApiService();
      final response = await api.get('campaign-templates');
      if (!mounted) return;
      if (response['success'] == true && response['data'] is List) {
        final rows = (response['data'] as List)
            .whereType<Map<String, dynamic>>()
            .toList();
        Map<String, dynamic> normalize(Map<String, dynamic> r) => {
              'id': r['id'],
              'name': r['name'] ?? '',
              'message': r['body'] ?? '',
              'category': r['type'] ?? '',
              'variables': _parseVariables(r['variables']),
            };
        setState(() {
          _smsTemplates = rows
              .where((r) => r['type'] == 'sms' && _isActive(r['is_active']))
              .map(normalize)
              .toList();
          _whatsappTemplates = rows
              .where((r) => r['type'] == 'whatsapp' && _isActive(r['is_active']))
              .map(normalize)
              .toList();
          _isLoading = false;
        });
      } else {
        setState(() {
          _error = response['error']?.toString() ??
              response['message']?.toString() ??
              'Failed to load templates';
          _isLoading = false;
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = 'Failed to load templates: $e';
        _isLoading = false;
      });
    }
  }

  void _preview(Map<String, dynamic> template) {
    final variables = (template['variables'] as List?) ?? [];
    showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: const Color(0xFF1B2838),
        title: Text(
          (template['name'] ?? '').toString(),
          style: const TextStyle(color: Colors.white),
        ),
        content: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                (template['message'] ?? '').toString(),
                style: const TextStyle(color: Colors.white70),
              ),
              if (variables.isNotEmpty) ...[
                const SizedBox(height: 12),
                Text(
                  'Variables: ${variables.join(', ')}',
                  style: const TextStyle(color: Colors.white38, fontSize: 12),
                ),
              ],
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: Text(AppLocalizations.current.closeAction),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFF0D1B2A),
      appBar: AppBar(
        backgroundColor: const Color(0xFF1B2838),
        title: Text(AppLocalizations.current.messageTemplates),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          tooltip: AppLocalizations.of(context).backLabel,
          onPressed: () => Navigator.of(context).pop(),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            tooltip: AppLocalizations.of(context).refreshLabel,
            onPressed: _isLoading ? null : _loadTemplates,
          ),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: Colors.amber))
          : _error != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(32),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const Icon(Icons.error_outline,
                            size: 48, color: Colors.white38),
                        const SizedBox(height: 12),
                        Text(
                          _error!,
                          textAlign: TextAlign.center,
                          style: const TextStyle(color: Colors.white70),
                        ),
                        const SizedBox(height: 16),
                        ElevatedButton(
                          onPressed: _loadTemplates,
                          child: Text(AppLocalizations.current.retry),
                        ),
                      ],
                    ),
                  ),
                )
              : Column(
                  children: [
                    TabBar(
                      controller: _tabController,
                      indicatorColor: Colors.amber,
                      labelColor: Colors.amber,
                      unselectedLabelColor: Colors.white54,
                      tabs: [
                        Tab(text: AppLocalizations.of(context).smsTemplatesTab, icon: const Icon(Icons.sms)),
                        Tab(text: AppLocalizations.of(context).whatsappTemplatesTab, icon: const Icon(Icons.chat)),
                      ],
                    ),
                    Expanded(
                      child: _selectedTab == 0
                          ? _buildTemplateList(_smsTemplates, isSms: true)
                          : _buildTemplateList(_whatsappTemplates, isSms: false),
                    ),
                  ],
                ),
    );
  }

  Widget _buildTemplateList(
    List<Map<String, dynamic>> templates, {
    required bool isSms,
  }) {
    if (templates.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              isSms ? Icons.sms : Icons.chat,
              size: 48,
              color: Colors.white30,
            ),
            const SizedBox(height: 16),
            Text(
              isSms ? 'No SMS templates yet' : 'No WhatsApp templates yet',
              style: const TextStyle(color: Colors.white54, fontSize: 16),
            ),
            const SizedBox(height: 8),
            const Text(
              'Templates are managed on the web desk.',
              style: TextStyle(color: Colors.white38, fontSize: 13),
            ),
          ],
        ),
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.all(12),
      itemCount: templates.length,
      itemBuilder: (context, index) {
        final template = templates[index];
        final message = (template['message'] ?? '').toString();
        final variables = (template['variables'] as List?) ?? [];
        return Card(
          color: const Color(0xFF1B2838),
          margin: const EdgeInsets.only(bottom: 8),
          child: ListTile(
            contentPadding: const EdgeInsets.all(12),
            leading: CircleAvatar(
              backgroundColor: Colors.amber.withValues(alpha: 0.2),
              child: Icon(
                isSms ? Icons.sms : Icons.chat,
                color: Colors.amber,
                size: 20,
              ),
            ),
            title: Text(
              (template['name'] ?? '').toString(),
              style: const TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.bold,
              ),
            ),
            subtitle: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const SizedBox(height: 4),
                Text(
                  message.length > 80
                      ? '${message.substring(0, 80)}...'
                      : message,
                  style: const TextStyle(color: Colors.white70, fontSize: 12),
                ),
                const SizedBox(height: 4),
                Wrap(
                  spacing: 4,
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 6,
                        vertical: 2,
                      ),
                      decoration: BoxDecoration(
                        color: Colors.amber.withValues(alpha: 0.2),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        (template['category'] ?? '').toString().toUpperCase(),
                        style: TextStyle(
                          color: Colors.amber.shade700,
                          fontSize: 9,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                    if (variables.isNotEmpty)
                      Text(
                        '${variables.length} vars',
                        style: const TextStyle(
                          color: Colors.white38,
                          fontSize: 10,
                        ),
                      ),
                  ],
                ),
              ],
            ),
            onTap: () => _preview(template),
          ),
        );
      },
    );
  }
}
