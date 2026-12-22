import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/repositories/kyc_repository_provider.dart';
import '../../../core/utils/parse_helpers.dart';

/// My Contacts — personal mini-CRM (mirrors web /user/contacts).
class UserContactsPage extends ConsumerStatefulWidget {
  const UserContactsPage({super.key});

  @override
  ConsumerState<UserContactsPage> createState() => _UserContactsPageState();
}

class _Stages {
  static const all = 'all';
  static const stages = ['new', 'contacted', 'closed'];
  static String label(String s) => switch (s) {
        'new' => AppLocalizations.current.stageNew,
        'contacted' => AppLocalizations.current.stageContacted,
        'closed' => AppLocalizations.current.stageClosed,
        _ => s,
      };
  static Color color(String s) => switch (s) {
        'new' => Colors.blue,
        'contacted' => Colors.orange,
        'closed' => Colors.green,
        _ => Colors.grey,
      };
}

class _UserContactsPageState extends ConsumerState<UserContactsPage> {
  List<Map<String, dynamic>> _contacts = [];
  Map<String, dynamic> _counts = const {};
  bool _isLoading = true;
  String? _error;
  String _filter = _Stages.all;

  @override
  void initState() {
    super.initState();
    _fetch();
  }

  Future<void> _fetch() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.get('/api/v2/mobile/user/contacts');
      if (!mounted) return;
      if (res['success'] == true) {
        final data = (res['data'] as List?) ?? const [];
        setState(() {
          _contacts = data
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList();
          _counts = (res['counts'] as Map?)?.cast<String, dynamic>() ?? {};
          _isLoading = false;
        });
      } else {
        setState(() {
          _error = res['error']?.toString() ??
              AppLocalizations.current.contactsLoadFailed;
          _isLoading = false;
        });
      }
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = AppLocalizations.current.contactsLoadFailedPull;
        _isLoading = false;
      });
    }
  }

  List<Map<String, dynamic>> get _visible => _filter == _Stages.all
      ? _contacts
      : _contacts.where((c) => (c['stage']?.toString() ?? 'new') == _filter).toList();

  Future<void> _showAddDialog() async {
    final l10n = AppLocalizations.of(context);
    final nameCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    final emailCtrl = TextEditingController();
    final refCtrl = TextEditingController();
    final notesCtrl = TextEditingController();
    final saved = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.addContact),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(
                controller: nameCtrl,
                decoration: InputDecoration(labelText: l10n.contactNameRequired),
              ),
              TextField(
                controller: phoneCtrl,
                keyboardType: TextInputType.phone,
                decoration: InputDecoration(
                    labelText: l10n.mobile10Required,
                    hintText: '98765 43210'),
              ),
              TextField(
                controller: emailCtrl,
                keyboardType: TextInputType.emailAddress,
                decoration: InputDecoration(labelText: l10n.emailOptional),
              ),
              TextField(
                controller: refCtrl,
                decoration: InputDecoration(
                    labelText: l10n.propertyRefOptional,
                    hintText: l10n.propertyRefHint),
              ),
              TextField(
                controller: notesCtrl,
                maxLines: 2,
                decoration: InputDecoration(labelText: l10n.notesOptional),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(ctx, false),
              child: Text(l10n.cancel)),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(l10n.saveAction),
          ),
        ],
      ),
    );
    if (saved != true || !mounted) return;
    final name = nameCtrl.text.trim();
    final phone = phoneCtrl.text.trim();
    if (name.isEmpty || phone.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: Text(l10n.nameAndMobileRequired),
        backgroundColor: Colors.red,
      ));
      return;
    }
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.post('/api/v2/mobile/user/contacts', data: {
        'name': name,
        'phone': phone,
        'email': emailCtrl.text.trim(),
        'property_ref': refCtrl.text.trim(),
        'notes': notesCtrl.text.trim(),
      });
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(res['message']?.toString() ?? l10n.contactSaved)),
        );
        _fetch();
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? l10n.contactSaveFailed),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(l10n.couldNotSaveWithError('$e')), backgroundColor: Colors.red),
        );
      }
    }
  }

  Future<void> _moveStage(Map<String, dynamic> contact, String stage) async {
    try {
      final api = ref.read(apiServiceProvider);
      final res = await api.put(
        '/api/v2/mobile/user/contacts/${contact['id']}/stage',
        data: {'stage': stage},
      );
      if (!mounted) return;
      if (res['success'] == true) {
        _fetch();
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? AppLocalizations.of(context).stageUpdateFailed),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).couldNotUpdateWithError('$e')), backgroundColor: Colors.red),
        );
      }
    }
  }

  Future<void> _call(String phone) async {
    final uri = Uri.parse('tel:$phone');
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      backgroundColor: AppTheme.surfaceColor,
      appBar: AppBar(
        title: Text(l10n.myContactsTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        actions: [
          IconButton(icon: const Icon(Icons.refresh_rounded), onPressed: _fetch),
        ],
      ),
      floatingActionButton: FloatingActionButton(
        onPressed: _showAddDialog,
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        child: const Icon(Icons.add_rounded, size: 28),
      ),
      body: Column(
        children: [
          _buildStageBar(),
          Expanded(
            child: _isLoading
                ? const Center(
                    child: CircularProgressIndicator(
                        color: AppTheme.primaryColor))
                : _error != null
                    ? Center(
                        child: Padding(
                          padding: const EdgeInsets.all(24),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(_error!, textAlign: TextAlign.center),
                              const SizedBox(height: 12),
                              ElevatedButton(
                                  onPressed: _fetch, child: Text(l10n.retry)),
                            ],
                          ),
                        ),
                      )
                    : _visible.isEmpty
                        ? Center(
                            child: Padding(
                              padding: const EdgeInsets.all(24),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(Icons.contacts_outlined,
                                      size: 56, color: Colors.grey.shade400),
                                  const SizedBox(height: 14),
                                  Text(
                                    _contacts.isEmpty
                                        ? l10n.noContactsYet
                                        : l10n.noStageContacts(
                                            _Stages.label(_filter).toLowerCase()),
                                    style: const TextStyle(
                                        fontSize: 16,
                                        fontWeight: FontWeight.w600),
                                  ),
                                  const SizedBox(height: 6),
                                  Text(
                                    _contacts.isEmpty
                                        ? l10n.noContactsHint
                                        : l10n.tryAnotherStageFilter,
                                    textAlign: TextAlign.center,
                                    style: TextStyle(
                                        color: Colors.grey.shade600),
                                  ),
                                ],
                              ),
                            ),
                          )
                        : RefreshIndicator(
                            onRefresh: _fetch,
                            child: ListView.builder(
                              padding: const EdgeInsets.fromLTRB(16, 4, 16, 96),
                              itemCount: _visible.length,
                              itemBuilder: (context, index) =>
                                  _buildCard(_visible[index]),
                            ),
                          ),
          ),
        ],
      ),
    );
  }

  Widget _buildStageBar() {
    final chips = [_Stages.all, ..._Stages.stages];
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          children: chips.map((s) {
            final count = s == _Stages.all
                ? _contacts.length
                : parseInt(_counts[s]);
            final selected = _filter == s;
            return Padding(
              padding: const EdgeInsets.only(right: 8),
              child: FilterChip(
                label: Text(
                    '${s == _Stages.all ? AppLocalizations.of(context).filterAll : _Stages.label(s)} ($count)'),
                selected: selected,
                selectedColor: AppTheme.primaryColor.withValues(alpha: 0.15),
                checkmarkColor: AppTheme.primaryColor,
                onSelected: (_) => setState(() => _filter = s),
              ),
            );
          }).toList(),
        ),
      ),
    );
  }

  Widget _buildCard(Map<String, dynamic> c) {
    final l10n = AppLocalizations.of(context);
    final stage = c['stage']?.toString() ?? 'new';
    final name = c['name']?.toString() ?? l10n.contactFallback;
    final phone = c['phone']?.toString() ?? '';
    final email = c['email']?.toString() ?? '';
    final ref = c['property_ref']?.toString() ?? '';
    final notes = c['notes']?.toString() ?? '';
    final next = c['next_followup_date']?.toString() ?? '';
    final color = _Stages.color(stage);
    return Card(
      elevation: 0,
      margin: const EdgeInsets.only(bottom: 10),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(color: Colors.grey.shade200),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                CircleAvatar(
                  radius: 20,
                  backgroundColor: color.withValues(alpha: 0.12),
                  child: Text(
                    name.isNotEmpty ? name[0].toUpperCase() : '?',
                    style: TextStyle(
                        color: color, fontWeight: FontWeight.w700),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(name,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                              fontWeight: FontWeight.w700, fontSize: 15)),
                      Text(phone,
                          style: TextStyle(color: Colors.grey.shade700)),
                    ],
                  ),
                ),
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                  decoration: BoxDecoration(
                    color: color.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(_Stages.label(stage).toUpperCase(),
                      style: TextStyle(
                          color: color,
                          fontSize: 10,
                          fontWeight: FontWeight.w700)),
                ),
              ],
            ),
            if (ref.isNotEmpty) ...[
              const SizedBox(height: 8),
              Row(children: [
                Icon(Icons.home_work_outlined,
                    size: 15, color: Colors.grey.shade500),
                const SizedBox(width: 6),
                Expanded(
                    child: Text(ref,
                        style: TextStyle(color: Colors.grey.shade700))),
              ]),
            ],
            if (email.isNotEmpty) ...[
              const SizedBox(height: 4),
              Row(children: [
                Icon(Icons.email_outlined, size: 15, color: Colors.grey.shade500),
                const SizedBox(width: 6),
                Expanded(
                    child: Text(email,
                        style: TextStyle(color: Colors.grey.shade700))),
              ]),
            ],
            if (notes.isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(notes, style: TextStyle(color: Colors.grey.shade700)),
            ],
            if (next.isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(l10n.nextFollowupLine(next),
                  style: TextStyle(
                      color: Colors.grey.shade600, fontSize: 12)),
            ],
            const SizedBox(height: 10),
            Row(
              children: [
                if (phone.isNotEmpty)
                  TextButton.icon(
                    onPressed: () => _call(phone),
                    icon: const Icon(Icons.call_rounded, size: 18),
                    label: Text(l10n.callLabel),
                  ),
                const Spacer(),
                PopupMenuButton<String>(
                  tooltip: l10n.moveStage,
                  onSelected: (s) => _moveStage(c, s),
                  itemBuilder: (_) => _Stages.stages
                      .where((s) => s != stage)
                      .map((s) => PopupMenuItem(
                            value: s,
                            child: Text(l10n.moveToStage(_Stages.label(s))),
                          ))
                      .toList(),
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                        horizontal: 12, vertical: 8),
                    decoration: BoxDecoration(
                      color: AppTheme.primaryColor.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.swap_horiz_rounded,
                            size: 16, color: AppTheme.primaryColor),
                        const SizedBox(width: 5),
                        Text(l10n.moveStage,
                            style: const TextStyle(
                                color: AppTheme.primaryColor,
                                fontWeight: FontWeight.w600,
                                fontSize: 12.5)),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
