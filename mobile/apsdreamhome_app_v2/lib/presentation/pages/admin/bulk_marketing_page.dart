import 'dart:convert';
import '../../../core/localization/app_localizations.dart';

import 'package:flutter/material.dart';

import '../../../core/services/api_service.dart';

/// Bulk Marketing — draft campaign composer.
///
/// Phase 1 (deliberately draft-only): saving creates a draft row via
/// POST /crm/campaigns (CRMService INSERT only — nothing is sent to any
/// customer). Live sending stays in the web admin panel until owner
/// sign-off; the auto-dialer bulk endpoints send immediately and must
/// not be wired from here. The chosen template/message are previewed
/// locally and the template id is carried inside target_audience JSON
/// (web sendCampaign reads status/source and ignores extra keys) until
/// the backend stores campaign messages directly.
class BulkMarketingPage extends StatefulWidget {
  const BulkMarketingPage({super.key});

  @override
  State<BulkMarketingPage> createState() => _BulkMarketingPageState();
}

class _BulkMarketingPageState extends State<BulkMarketingPage> {
  String _channel = 'sms'; // sms | email | whatsapp
  final _nameCtrl = TextEditingController();
  final _subjectCtrl = TextEditingController();
  final _messageCtrl = TextEditingController();
  final _budgetCtrl = TextEditingController();
  final _locationsCtrl = TextEditingController();
  final _landingCtrl = TextEditingController();

  String _statusFilter = 'all';
  String _sourceFilter = 'all';
  int? _audienceCount;
  bool _loadingCount = false;

  List<Map<String, dynamic>> _templates = [];
  int? _selectedTemplateId;

  List<Map<String, dynamic>> _drafts = [];
  bool _loadingDrafts = true;
  bool _saving = false;

  static const _channelTypes = {
    'sms': 'sms_blast',
    'whatsapp': 'whatsapp_broadcast',
    'email': 'email_blast',
  };

  @override
  void initState() {
    super.initState();
    _loadTemplates();
    _loadDrafts();
    _loadAudienceCount();
    _messageCtrl.addListener(() => setState(() {}));
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _subjectCtrl.dispose();
    _messageCtrl.dispose();
    _budgetCtrl.dispose();
    _locationsCtrl.dispose();
    _landingCtrl.dispose();
    super.dispose();
  }

  List<Map<String, dynamic>> get _channelTemplates =>
      _templates.where((t) => (t['type']?.toString() ?? '') == _channel).toList();

  Future<void> _loadTemplates() async {
    try {
      final templates = await ApiService().getCampaignTemplates();
      if (!mounted) return;
      setState(() => _templates = templates);
    } catch (_) {
      // Templates are optional (403 for some roles/offline) — the form
      // still works with a hand-written message.
    }
  }

  Future<void> _loadDrafts() async {
    setState(() => _loadingDrafts = true);
    try {
      final response = await ApiService().get('/crm/campaigns');
      final list = (response['campaigns'] as List<dynamic>?) ?? [];
      if (!mounted) return;
      setState(() {
        _drafts = list
            .whereType<Map<dynamic, dynamic>>()
            .map(Map<String, dynamic>.from)
            .toList();
        _loadingDrafts = false;
      });
    } catch (_) {
      if (mounted) {
        setState(() {
          _drafts = [];
          _loadingDrafts = false;
        });
      }
    }
  }

  Future<void> _loadAudienceCount() async {
    setState(() => _loadingCount = true);
    try {
      final params = <String, dynamic>{'per_page': 1};
      if (_statusFilter != 'all') params['status'] = _statusFilter;
      if (_sourceFilter != 'all') params['source'] = _sourceFilter;
      final response = await ApiService().get('/crm/leads', queryParameters: params);
      final total = response['total'];
      if (!mounted) return;
      setState(() {
        _audienceCount = total is num ? total.toInt() : int.tryParse('$total');
        _loadingCount = false;
      });
    } catch (_) {
      if (mounted) {
        setState(() {
          _audienceCount = null;
          _loadingCount = false;
        });
      }
    }
  }

  void _applyTemplate(Map<String, dynamic> t) {
    final subject = t['subject']?.toString() ?? '';
    final body = t['body']?.toString() ?? '';
    if (subject.isNotEmpty) _subjectCtrl.text = subject;
    if (body.isNotEmpty) _messageCtrl.text = body;
  }

  Future<void> _saveDraft() async {
    final name = _nameCtrl.text.trim();
    if (name.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context).campaignNameRequired)),
      );
      return;
    }
    setState(() => _saving = true);
    final messenger = ScaffoldMessenger.of(context);
    try {
      final audience = <String, dynamic>{
        'status': _statusFilter,
        'source': _sourceFilter,
        if (_selectedTemplateId != null) 'template_id': _selectedTemplateId,
      };
      final response = await ApiService().post('/crm/campaigns', data: {
        'name': name,
        'campaign_type': _channelTypes[_channel],
        'platform': _channel,
        'budget': double.tryParse(_budgetCtrl.text.trim()) ?? 0,
        'target_audience': jsonEncode(audience),
        'target_locations': _locationsCtrl.text.trim(),
        'landing_page_url': _landingCtrl.text.trim(),
        'status': 'draft',
      });
      if (response['success'] == true) {
        messenger.showSnackBar(
          SnackBar(
            content: Text(AppLocalizations.current.draftCampaignSaved),
            backgroundColor: Colors.green,
          ),
        );
        await _loadDrafts();
      } else {
        messenger.showSnackBar(
          SnackBar(
            content: Text((response['message'] ?? response['error'] ?? 'Could not save draft').toString()),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      messenger.showSnackBar(
        SnackBar(content: Text(AppLocalizations.current.couldNotSaveDraftWithError('$e')), backgroundColor: Colors.red),
      );
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildChannelSelector(),
          const SizedBox(height: 16),
          _buildDraftNotice(),
          const SizedBox(height: 16),
          _buildComposer(),
          const SizedBox(height: 16),
          _buildDraftsList(),
          const SizedBox(height: 16),
          _buildTipsSection(),
        ],
      ),
    );
  }

  Widget _buildDraftNotice() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.amber.shade50,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.amber.shade200),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(Icons.info_outline, color: Colors.amber.shade800),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              _channel == 'email'
                  ? 'Draft only — saving creates a draft campaign here. Nothing is sent '
                      'to any customer, and email sending is not available from the mobile '
                      'app yet. Review and send from the web admin panel.'
                  : 'Draft only — saving creates a draft campaign here. Nothing is sent '
                      'to any customer. Review and send from the web admin panel.',
              style: TextStyle(fontSize: 13, color: Colors.amber.shade900, height: 1.4),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildChannelSelector() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Select Channel',
              style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                _buildChannelCard('sms', 'SMS', Icons.sms, Colors.blue),
                const SizedBox(width: 12),
                _buildChannelCard('email', 'Email', Icons.email, Colors.orange),
                const SizedBox(width: 12),
                _buildChannelCard('whatsapp', 'WhatsApp', Icons.chat, Colors.green),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildChannelCard(
      String channel, String label, IconData icon, Color color) {
    final selected = _channel == channel;
    return Expanded(
      child: InkWell(
        onTap: () => setState(() {
          _channel = channel;
          _selectedTemplateId = null;
        }),
        borderRadius: BorderRadius.circular(12),
        child: Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: selected ? color.withValues(alpha: 0.12) : Colors.grey.shade50,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(
              color: selected ? color : Colors.grey.shade300,
              width: selected ? 2 : 1,
            ),
          ),
          child: Column(
            children: [
              Icon(icon, color: selected ? color : Colors.grey, size: 32),
              const SizedBox(height: 8),
              Text(
                label,
                style: TextStyle(
                  fontWeight: FontWeight.bold,
                  color: selected ? color : Colors.grey.shade700,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _field(
    TextEditingController c,
    String label, {
    int maxLines = 1,
    TextInputType? keyboard,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: TextField(
        controller: c,
        maxLines: maxLines,
        keyboardType: keyboard,
        decoration: InputDecoration(
          labelText: label,
          border: const OutlineInputBorder(),
          isDense: true,
        ),
      ),
    );
  }

  Widget _buildComposer() {
    final templates = _channelTemplates;
    final message = _messageCtrl.text;
    final limit = _channel == 'whatsapp' ? 4000 : 1600;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text(
              'New Draft Campaign',
              style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            _field(_nameCtrl, 'Campaign name *'),
            if (templates.isNotEmpty) ...[
              DropdownButtonFormField<int?>(
                initialValue: _selectedTemplateId,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).templateOptional,
                  border: const OutlineInputBorder(),
                  isDense: true,
                ),
                items: [
                  DropdownMenuItem<int?>(value: null, child: Text(AppLocalizations.of(context).writeMessageManually)),
                  ...templates.map((t) => DropdownMenuItem<int?>(
                        value: int.tryParse('${t['id']}'),
                        child: Text((t['name'] ?? 'Template').toString(),
                            overflow: TextOverflow.ellipsis),
                      )),
                ],
                onChanged: (id) {
                  setState(() => _selectedTemplateId = id);
                  if (id != null) {
                    final t = templates.firstWhere((e) => int.tryParse('${e['id']}') == id);
                    _applyTemplate(t);
                  }
                },
              ),
              const SizedBox(height: 12),
            ],
            if (_channel == 'email')
              _field(_subjectCtrl, 'Subject'),
            _field(_messageCtrl, 'Message', maxLines: 5),
            Align(
              alignment: Alignment.centerRight,
              child: Text(
                _channel == 'email' ? '${message.length} chars' : '${message.length}/$limit',
                style: TextStyle(fontSize: 11, color: Colors.grey.shade600),
              ),
            ),
            if (message.isNotEmpty) ...[
              const SizedBox(height: 8),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.grey.shade100,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  message.replaceAll('{name}', 'Customer'),
                  style: const TextStyle(fontSize: 13),
                ),
              ),
              const SizedBox(height: 12),
            ],
            Row(
              children: [
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: _statusFilter,
                    decoration: InputDecoration(
                      labelText: AppLocalizations.of(context).leadStatusLabel,
                      border: const OutlineInputBorder(),
                      isDense: true,
                    ),
                    items: [
                      DropdownMenuItem(value: 'all', child: Text(AppLocalizations.of(context).allStatuses)),
                      DropdownMenuItem(value: 'new', child: Text(AppLocalizations.of(context).newLabel)),
                      DropdownMenuItem(value: 'contacted', child: Text(AppLocalizations.of(context).contactedLabel)),
                    ],
                    onChanged: (v) {
                      if (v != null) {
                        setState(() => _statusFilter = v);
                        _loadAudienceCount();
                      }
                    },
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: _sourceFilter,
                    decoration: InputDecoration(
                      labelText: AppLocalizations.of(context).leadSourceLabel,
                      border: const OutlineInputBorder(),
                      isDense: true,
                    ),
                    items: [
                      DropdownMenuItem(value: 'all', child: Text(AppLocalizations.of(context).allSources)),
                      DropdownMenuItem(value: 'website', child: Text(AppLocalizations.of(context).websiteLabel)),
                      DropdownMenuItem(value: 'phone', child: Text(AppLocalizations.of(context).phoneLabel)),
                      DropdownMenuItem(value: 'email', child: Text(AppLocalizations.of(context).emailLabel)),
                      DropdownMenuItem(value: 'referral', child: Text(AppLocalizations.of(context).referralLabel)),
                      DropdownMenuItem(value: 'social', child: Text(AppLocalizations.of(context).socialLabel)),
                      DropdownMenuItem(value: 'campaign', child: Text(AppLocalizations.of(context).campaignLabel)),
                    ],
                    onChanged: (v) {
                      if (v != null) {
                        setState(() => _sourceFilter = v);
                        _loadAudienceCount();
                      }
                    },
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: Text(
                    _loadingCount
                        ? 'Counting matching leads…'
                        : _audienceCount != null
                            ? '≈ $_audienceCount matching leads (includes leads without a phone number)'
                            : 'Lead count unavailable right now',
                    style: TextStyle(fontSize: 12, color: Colors.grey.shade700),
                  ),
                ),
                TextButton.icon(
                  onPressed: _loadingCount ? null : _loadAudienceCount,
                  icon: const Icon(Icons.refresh, size: 16),
                  label: Text(AppLocalizations.of(context).recountLabel),
                ),
              ],
            ),
            const SizedBox(height: 4),
            _field(_budgetCtrl, 'Budget (₹, optional)', keyboard: TextInputType.number),
            _field(_locationsCtrl, 'Target locations (optional)'),
            _field(_landingCtrl, 'Landing page URL (optional)'),
            ElevatedButton.icon(
              onPressed: _saving ? null : _saveDraft,
              icon: _saving
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                    )
                  : const Icon(Icons.save_outlined),
              label: Text(_saving ? 'Saving draft…' : 'Save as Draft Campaign'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDraftsList() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                const Expanded(
                  child: Text(
                    'Saved Drafts',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                  ),
                ),
                IconButton(
                  onPressed: _loadingDrafts ? null : _loadDrafts,
                  icon: const Icon(Icons.refresh),
                  tooltip: AppLocalizations.of(context).refreshDraftsTooltip,
                ),
              ],
            ),
            const SizedBox(height: 8),
            if (_loadingDrafts)
              const Center(child: CircularProgressIndicator())
            else if (_drafts.isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 16),
                child: Text(AppLocalizations.of(context).noCampaignsYetDrafts),
              )
            else
              ..._drafts.take(10).map((c) => ListTile(
                    dense: true,
                    contentPadding: EdgeInsets.zero,
                    title: Text((c['name'] ?? 'Campaign').toString()),
                    subtitle: Text(
                      '${c['campaign_type'] ?? ''} • ${c['status'] ?? ''}'
                      '${c['created_at'] != null ? ' • ${c['created_at']}' : ''}',
                    ),
                  )),
          ],
        ),
      ),
    );
  }

  Widget _buildTipsSection() {
    return Card(
      color: Colors.blue.shade50,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.lightbulb, color: Colors.blue),
                const SizedBox(width: 8),
                Text(AppLocalizations.of(context).bestPractices,
                    style: const TextStyle(fontWeight: FontWeight.bold)),
              ],
            ),
            const SizedBox(height: 12),
            _buildTip('Keep SMS under 160 characters to avoid splitting'),
            _buildTip('Use personalization variables for better engagement'),
            _buildTip('Include clear call-to-action (CTA)'),
            _buildTip('Send during business hours (9 AM - 6 PM)'),
            _buildTip('Test with a small group before bulk sending'),
          ],
        ),
      ),
    );
  }

  Widget _buildTip(String text) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 2),
      child: Text(
        '• $text',
        style: TextStyle(fontSize: 13, color: Colors.grey.shade700),
      ),
    );
  }
}
