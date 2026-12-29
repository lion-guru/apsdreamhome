import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/logger.dart';

/// Mobile admin desk for Legal Approval (web /admin/legal-approval):
/// human draft -> pending -> published workflow over live CMS pages.
/// Saving/submitting never touches the live page; publish (super_admin/
/// admin only, server-enforced) overwrites it and is refused while
/// owner placeholders remain. Grievance Officer details are an admin
/// draft only — never published by this desk.
final legalApprovalsProvider =
    FutureProvider.autoDispose((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/legal-approvals');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(
      res['error']?.toString() ?? 'Legal approvals load nahi hui');
});

const _filters = <String, String>{
  'all': 'All',
  'draft': 'Draft',
  'pending': 'Pending',
  'published': 'Published',
};

class LegalApprovalsAdminPage extends ConsumerStatefulWidget {
  const LegalApprovalsAdminPage({super.key});

  @override
  ConsumerState<LegalApprovalsAdminPage> createState() =>
      _LegalApprovalsAdminPageState();
}

class _LegalApprovalsAdminPageState
    extends ConsumerState<LegalApprovalsAdminPage> {
  int? _busyId;
  bool _busyCreate = false;
  bool _busyOfficer = false;
  String _filter = 'all';

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  Widget _row(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 110,
            child: Text(label,
                style: const TextStyle(fontSize: 12, color: Colors.black54)),
          ),
          Expanded(
            child: Text(value,
                style: const TextStyle(
                    fontSize: 13, fontWeight: FontWeight.w600)),
          ),
        ],
      ),
    );
  }

  Future<void> _act(Map<String, dynamic> item, String action) async {
    final id = (item['id'] as num?)?.toInt() ?? 0;
    final title = item['title']?.toString() ?? '';
    final content = item['content']?.toString() ?? '';
    final placeholders = (item['placeholders'] as List?) ?? const [];
    final titleController = TextEditingController(text: title);
    final contentController = TextEditingController(text: content);
    final reasonController = TextEditingController();

    String dialogTitle;
    String dialogBody;
    String confirmLabel;
    Color confirmColor;
    if (action == 'submit') {
      dialogTitle = 'Draft submit karein?';
      dialogBody =
          'Draft #$id review ke liye pending hoga. Live page abhi nahi badlega.';
      confirmLabel = 'Submit';
      confirmColor = const Color(0xFF0B194C);
    } else if (action == 'return') {
      dialogTitle = 'Draft par wapas bhejein?';
      dialogBody =
          'Item #$id pending se draft par wapas jayega. Kuch publish nahi hoga.';
      confirmLabel = 'Return';
      confirmColor = const Color(0xFFB45309);
    } else if (action == 'delete') {
      dialogTitle = 'Draft delete karein?';
      dialogBody = 'Draft #$id remove ho jayega. Ye wapas nahi aayega.';
      confirmLabel = 'Delete';
      confirmColor = Colors.red;
    } else {
      dialogTitle = 'Approve & publish karein?';
      dialogBody = placeholders.isNotEmpty
          ? 'Is draft me placeholders hain — server publish refuse karega. Live page overwrite hoga aur purana content version snapshot me save hoga.'
          : 'Approve & publish se live page overwrite hoga; purana content version snapshot me save hoga.';
      confirmLabel = 'Approve & publish';
      confirmColor = const Color(0xFF15803D);
    }

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(dialogTitle),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(dialogBody),
              if (action == 'submit') ...[
                const SizedBox(height: 12),
                TextField(
                  controller: titleController,
                  maxLength: 180,
                  decoration: InputDecoration(
                    labelText: AppLocalizations.of(context).titleLabel,
                    border: const OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: contentController,
                  minLines: 6,
                  maxLines: 12,
                  decoration: InputDecoration(
                    labelText: AppLocalizations.of(context).draftContent,
                    border: const OutlineInputBorder(),
                  ),
                ),
              ],
              if (action == 'return') ...[
                const SizedBox(height: 12),
                TextField(
                  controller: reasonController,
                  maxLength: 300,
                  decoration: InputDecoration(
                    labelText: AppLocalizations.of(context).reasonOptional,
                    border: const OutlineInputBorder(),
                  ),
                ),
              ],
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            style: ElevatedButton.styleFrom(backgroundColor: confirmColor),
            child: Text(confirmLabel,
                style: const TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      titleController.dispose();
      contentController.dispose();
      reasonController.dispose();
      return;
    }
    setState(() => _busyId = id);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final data = <String, dynamic>{'action': action};
      if (action == 'submit') {
        data['title'] = titleController.text.trim();
        data['content'] = contentController.text;
      }
      if (action == 'return') {
        data['reason'] = reasonController.text.trim();
      }
      final res =
          await api.post('/admin/legal-approvals/$id/action', data: data);
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ?? 'Done'),
            backgroundColor: const Color(0xFF15803D),
          ),
        );
        ref.invalidate(legalApprovalsProvider);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? 'Action save nahi hua'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      AppLogger.error('Legal approval action failed', e);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(AppLocalizations.of(context).actionSaveFailedWithError('$e')),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _busyId = null);
      titleController.dispose();
      contentController.dispose();
      reasonController.dispose();
    }
  }

  Future<void> _createDraft(List<Map<String, dynamic>> pages) async {
    int? selectedPageId;
    final titleController = TextEditingController();
    final noteController = TextEditingController();
    final contentController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).newLegalDraft),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                  'Draft yahan save hoga; live page publish tak unchanged rahega.'),
              const SizedBox(height: 12),
              DropdownButtonFormField<int>(
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).targetLivePageRequired,
                  border: const OutlineInputBorder(),
                ),
                items: pages
                    .map((p) => DropdownMenuItem<int>(
                          value: (p['id'] as num?)?.toInt() ?? 0,
                          child: Text(
                            '${p['title']?.toString() ?? ''} (/${p['slug']?.toString() ?? ''})',
                            overflow: TextOverflow.ellipsis,
                          ),
                        ))
                    .toList(),
                onChanged: (v) => selectedPageId = v,
              ),
              const SizedBox(height: 10),
              TextField(
                controller: titleController,
                maxLength: 180,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).titleBlankPageTitle,
                  border: const OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: contentController,
                minLines: 6,
                maxLines: 12,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).draftContentRequired,
                  border: const OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: noteController,
                maxLength: 400,
                decoration: InputDecoration(
                  labelText: AppLocalizations.of(context).reviewNote,
                  border: const OutlineInputBorder(),
                ),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () {
              if (selectedPageId == null || selectedPageId == 0) {
                ScaffoldMessenger.of(dialogContext).showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.of(context).targetPageRequired),
                    backgroundColor: Colors.red,
                  ),
                );
                return;
              }
              if (contentController.text.trim().isEmpty) {
                ScaffoldMessenger.of(dialogContext).showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.of(context).draftContentRequiredMsg),
                    backgroundColor: Colors.red,
                  ),
                );
                return;
              }
              Navigator.of(dialogContext).pop(true);
            },
            child: Text(AppLocalizations.of(context).saveDraft),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      titleController.dispose();
      noteController.dispose();
      contentController.dispose();
      return;
    }
    setState(() => _busyCreate = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post('/admin/legal-approvals/draft', data: {
        'page_id': selectedPageId,
        'title': titleController.text.trim(),
        'content': contentController.text,
        'note': noteController.text.trim(),
      });
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ?? 'Draft saved'),
            backgroundColor: const Color(0xFF15803D),
          ),
        );
        ref.invalidate(legalApprovalsProvider);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? 'Draft save nahi hua'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      AppLogger.error('Legal draft create failed', e);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(AppLocalizations.of(context).draftSaveFailedWithError('$e')),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _busyCreate = false);
      titleController.dispose();
      noteController.dispose();
      contentController.dispose();
    }
  }

  Future<void> _editOfficer(Map<String, dynamic> officer) async {
    const fields = <(String, String)>[
      ('name', 'Name'),
      ('phone', 'Phone'),
      ('email', 'Email'),
      ('designation', 'Designation'),
      ('address', 'Postal address'),
      ('hours', 'Working hours'),
      ('acknowledgement_sla', 'Acknowledgement SLA'),
      ('resolution_sla', 'Resolution SLA'),
    ];
    final controllers = <String, TextEditingController>{
      for (final (key, _) in fields)
        key: TextEditingController(text: officer[key]?.toString() ?? ''),
    };
    void disposeAll() {
      for (final c in controllers.values) {
        c.dispose();
      }
    }

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(AppLocalizations.of(context).grievanceOfficerAdminDraft),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                  'Ye details admin draft ke roop me save hongi — website par publish nahi hongi.'),
              const SizedBox(height: 12),
              for (final (key, label) in fields) ...[
                TextField(
                  controller: controllers[key],
                  maxLength: 300,
                  decoration: InputDecoration(
                    labelText: label,
                    border: const OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 10),
              ],
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: Text(AppLocalizations.of(context).saveDraft),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      disposeAll();
      return;
    }
    setState(() => _busyOfficer = true);
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final data = <String, dynamic>{
        for (final (key, _) in fields) key: controllers[key]!.text.trim(),
      };
      final res = await api.post('/admin/legal-approvals/officer', data: data);
      if (!mounted) return;
      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ?? 'Saved'),
            backgroundColor: const Color(0xFF15803D),
          ),
        );
        ref.invalidate(legalApprovalsProvider);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['error']?.toString() ?? 'Save nahi hua'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      AppLogger.error('Legal officer save failed', e);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(AppLocalizations.of(context).saveFailedWithError('$e')),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _busyOfficer = false);
      disposeAll();
    }
  }

  Widget _countCard(String label, int count, Color color) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10),
        decoration: BoxDecoration(
          color: Theme.of(context).cardColor,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: Theme.of(context).dividerColor),
        ),
        child: Column(
          children: [
            Text(count.toString(),
                style: TextStyle(
                    fontSize: 20, fontWeight: FontWeight.w800, color: color)),
            const SizedBox(height: 2),
            Text(label,
                style: const TextStyle(fontSize: 11, color: Colors.black54)),
          ],
        ),
      ),
    );
  }

  Widget _itemCard(Map<String, dynamic> r) {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final busy = _busyId == id;
    final status = r['status']?.toString() ?? '';
    final title = r['title']?.toString() ?? '';
    final slug = r['slug']?.toString() ?? '';
    final pageId = (r['page_id'] as num?)?.toInt() ?? 0;
    final note = r['note']?.toString() ?? '';
    final content = r['content']?.toString() ?? '';
    final returnReason = r['return_reason']?.toString() ?? '';
    final placeholders = (r['placeholders'] as List?) ?? const [];
    var chipBg = const Color(0xFFF3E8FF);
    var chipFg = const Color(0xFF6B21A8);
    if (status == 'draft') {
      chipBg = const Color(0xFFF1F5F9);
      chipFg = const Color(0xFF334155);
    } else if (status == 'pending') {
      chipBg = const Color(0xFFFEF3C7);
      chipFg = const Color(0xFF92400E);
    } else if (status == 'published') {
      chipBg = const Color(0xFFDCFCE7);
      chipFg = const Color(0xFF166534);
    }
    final slugLine = '/$slug · page #$pageId';
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(title,
                        style: const TextStyle(
                            fontSize: 15, fontWeight: FontWeight.w700)),
                    Text(slugLine,
                        style: const TextStyle(
                            fontSize: 12, color: Colors.black54)),
                  ],
                ),
              ),
              Container(
                padding:
                    const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                    color: chipBg, borderRadius: BorderRadius.circular(20)),
                child: Text(statusLabel(AppLocalizations.of(context), status),
                    style: TextStyle(
                        fontSize: 10,
                        color: chipFg,
                        fontWeight: FontWeight.w700)),
              ),
            ],
          ),
          if (note.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text(note,
                  style: const TextStyle(
                      fontSize: 12,
                      color: Colors.black54,
                      fontStyle: FontStyle.italic)),
            ),
          if (placeholders.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Text(
                'Placeholder(s): ${placeholders.join(' ')} — publish blocked',
                style: const TextStyle(
                    fontSize: 12,
                    color: Color(0xFF991B1B),
                    fontWeight: FontWeight.w600),
              ),
            ),
          if (returnReason.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text(AppLocalizations.of(context).returnedWithReason(returnReason),
                  style: const TextStyle(
                      fontSize: 12, color: Color(0xFF92400E))),
            ),
          ExpansionTile(
            tilePadding: EdgeInsets.zero,
            childrenPadding: EdgeInsets.zero,
            title: Text(AppLocalizations.of(context).draftText,
                style: const TextStyle(fontSize: 12, color: Color(0xFF0B194C))),
            children: [
              Container(
                width: double.infinity,
                constraints: const BoxConstraints(maxHeight: 220),
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: const Color(0xFFF8FAFC),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: SingleChildScrollView(
                  child: Text(content,
                      style: const TextStyle(fontSize: 12)),
                ),
              ),
              const SizedBox(height: 8),
            ],
          ),
          _row('Created', _shortDate(r['created_at'])),
          if ((r['submitted_at']?.toString() ?? '').isNotEmpty)
            _row('Submitted',
                '${_shortDate(r['submitted_at'])} · admin #${r['submitted_by']}'),
          if ((r['approved_at']?.toString() ?? '').isNotEmpty)
            _row('Approved',
                '${_shortDate(r['approved_at'])} · admin #${r['approved_by']}'),
          if (status == 'draft') ...[
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: busy ? null : () => _act(r, 'submit'),
                    icon: busy
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(
                                strokeWidth: 2, color: Colors.white),
                          )
                        : const Icon(Icons.send,
                            color: Colors.white, size: 18),
                    label: Text(AppLocalizations.of(context).submitLabel,
                        style: const TextStyle(color: Colors.white)),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0B194C),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: busy ? null : () => _act(r, 'delete'),
                    icon: const Icon(Icons.delete_outline,
                        color: Colors.red, size: 18),
                    label: Text(AppLocalizations.of(context).deleteLabel,
                        style: const TextStyle(color: Colors.red)),
                    style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Colors.red),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                    ),
                  ),
                ),
              ],
            ),
          ],
          if (status == 'pending') ...[
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: busy ? null : () => _act(r, 'publish'),
                    icon: busy
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(
                                strokeWidth: 2, color: Colors.white),
                          )
                        : const Icon(Icons.check,
                            color: Colors.white, size: 18),
                    label: Text(AppLocalizations.of(context).approveAndPublish,
                        style: const TextStyle(color: Colors.white)),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF15803D),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: busy ? null : () => _act(r, 'return'),
                    icon: const Icon(Icons.undo,
                        color: Color(0xFFB45309), size: 18),
                    label: Text(AppLocalizations.of(context).returnLabel,
                        style: const TextStyle(color: Color(0xFFB45309))),
                    style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Color(0xFFB45309)),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                    ),
                  ),
                ),
              ],
            ),
          ],
          if (status == 'published')
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Text(AppLocalizations.of(context).publishedKeptAsHistory,
                  style: const TextStyle(fontSize: 12, color: Colors.black54)),
            ),
        ],
      ),
    );
  }

  Widget _officerCard(Map<String, dynamic> officer) {
    final name = officer['name']?.toString() ?? '';
    final designation = officer['designation']?.toString() ?? '';
    final phone = officer['phone']?.toString() ?? '';
    final email = officer['email']?.toString() ?? '';
    final hours = officer['hours']?.toString() ?? '';
    final ack = officer['acknowledgement_sla']?.toString() ?? '';
    final res = officer['resolution_sla']?.toString() ?? '';
    final updatedAt = officer['updated_at']?.toString() ?? '';
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Theme.of(context).cardColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Theme.of(context).dividerColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Text(AppLocalizations.of(context).grievanceOfficerLabel,
                    style:
                        const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
              ),
              Container(
                padding:
                    const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                    color: const Color(0xFFF1F5F9),
                    borderRadius: BorderRadius.circular(20)),
                child: Text(AppLocalizations.of(context).adminDraftNotPublic,
                    style: const TextStyle(
                        fontSize: 10,
                        color: Color(0xFF334155),
                        fontWeight: FontWeight.w700)),
              ),
            ],
          ),
          const SizedBox(height: 8),
          if (name.isNotEmpty) _row('Name', name),
          if (designation.isNotEmpty) _row('Designation', designation),
          if (phone.isNotEmpty) _row('Phone', phone),
          if (email.isNotEmpty) _row('Email', email),
          if (hours.isNotEmpty) _row('Hours', hours),
          if (ack.isNotEmpty) _row('Acknowledgement SLA', ack),
          if (res.isNotEmpty) _row('Resolution SLA', res),
          if (updatedAt.isNotEmpty)
            _row('Last saved', _shortDate(updatedAt)),
          const SizedBox(height: 8),
          OutlinedButton.icon(
            onPressed: _busyOfficer ? null : () => _editOfficer(officer),
            icon: _busyOfficer
                ? const SizedBox(
                    width: 16,
                    height: 16,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : const Icon(Icons.edit_outlined, size: 18),
            label: Text(AppLocalizations.of(context).editOfficerDraft),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(legalApprovalsProvider);
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(legalApprovalsProvider),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              'Legal Approval',
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              'Draft → pending → published. Publish live page overwrite karta hai (snapshot save hota hai) aur placeholders par refuse hota hai. Officer details admin draft hain — public nahi.',
              style: TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          Expanded(
            child: async.when(
              data: (data) {
                final items =
                    (data['items'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final counts = (data['counts'] as Map?) ?? const {};
                final pages =
                    (data['pages'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final officer = (data['officer'] as Map?) != null
                    ? Map<String, dynamic>.from(data['officer'] as Map)
                    : <String, dynamic>{};
                final filtered = _filter == 'all'
                    ? items
                    : items
                        .where((e) => e['status']?.toString() == _filter)
                        .toList();
                return Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 4, 16, 10),
                      child: Row(
                        children: [
                          _countCard('Draft',
                              (counts['draft'] as num?)?.toInt() ?? 0,
                              const Color(0xFF334155)),
                          const SizedBox(width: 8),
                          _countCard('Pending',
                              (counts['pending'] as num?)?.toInt() ?? 0,
                              const Color(0xFF92400E)),
                          const SizedBox(width: 8),
                          _countCard('Published',
                              (counts['published'] as num?)?.toInt() ?? 0,
                              const Color(0xFF166534)),
                        ],
                      ),
                    ),
                    SizedBox(
                      height: 40,
                      child: ListView(
                        scrollDirection: Axis.horizontal,
                        padding: const EdgeInsets.symmetric(horizontal: 16),
                        children: _filters.entries
                            .map(
                              (e) => Padding(
                                padding: const EdgeInsets.only(right: 8),
                                child: ChoiceChip(
                                  label: Text(e.value),
                                  selected: _filter == e.key,
                                  selectedColor: AppTheme.primaryColor,
                                  labelStyle: TextStyle(
                                    color: _filter == e.key
                                        ? Colors.white
                                        : Colors.black87,
                                    fontWeight: FontWeight.w600,
                                  ),
                                  onSelected: (_) =>
                                      setState(() => _filter = e.key),
                                ),
                              ),
                            )
                            .toList(),
                      ),
                    ),
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 10, 16, 4),
                      child: ElevatedButton.icon(
                        onPressed:
                            _busyCreate ? null : () => _createDraft(pages),
                        icon: _busyCreate
                            ? const SizedBox(
                                width: 16,
                                height: 16,
                                child: CircularProgressIndicator(
                                    strokeWidth: 2, color: Colors.white),
                              )
                            : const Icon(Icons.add,
                                color: Colors.white, size: 18),
                        label: Text(AppLocalizations.of(context).newDraft,
                            style: const TextStyle(color: Colors.white)),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF0B194C),
                          padding: const EdgeInsets.symmetric(vertical: 10),
                        ),
                      ),
                    ),
                    Expanded(
                      child: filtered.isEmpty
                          ? ListView(
                              physics:
                                  const AlwaysScrollableScrollPhysics(),
                              padding: const EdgeInsets.fromLTRB(
                                  16, 12, 16, 24),
                              children: [
                                const SizedBox(height: 60),
                                const Icon(Icons.fact_check_outlined,
                                    size: 56, color: Colors.black38),
                                const SizedBox(height: 12),
                                const Center(
                                  child: Text(
                                    'Is filter me koi legal item nahi hai.',
                                    style:
                                        TextStyle(color: Colors.black54),
                                  ),
                                ),
                                const SizedBox(height: 16),
                                _officerCard(officer),
                              ],
                            )
                          : ListView(
                              physics:
                                  const AlwaysScrollableScrollPhysics(),
                              padding: const EdgeInsets.fromLTRB(
                                  16, 12, 16, 24),
                              children: [
                                for (final r in filtered) _itemCard(r),
                                _officerCard(officer),
                              ],
                            ),
                    ),
                  ],
                );
              },
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (e, _) => ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                children: [
                  const SizedBox(height: 80),
                  Center(child: Text(AppLocalizations.of(context).genericErrorWithDetails('$e'))),
                  const SizedBox(height: 12),
                  Center(
                    child: ElevatedButton(
                      onPressed: () =>
                          ref.invalidate(legalApprovalsProvider),
                      child: Text(AppLocalizations.of(context).retryLabel),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

