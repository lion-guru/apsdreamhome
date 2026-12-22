import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';

final associateCustomerDocsProvider =
    FutureProvider<List<Map<String, dynamic>>>((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/api/v2/mobile/associate/customer-documents');
  if (res['success'] == true && res['data'] is Map) {
    final docs = (res['data'] as Map)['documents'];
    if (docs is List) {
      return docs
          .whereType<Map<dynamic, dynamic>>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList();
    }
  }
  throw Exception(res['error']?.toString() ??
      AppLocalizations.current.assocCustDocLoadFailed);
});

/// Locker documents of customers who booked through this associate
/// (web portal parity: /associate/customer-documents, read-only).
/// Server scopes strictly to customers linked via my bookings.
class AssociateCustomerDocumentsPage extends ConsumerWidget {
  const AssociateCustomerDocumentsPage({super.key});

  Future<File?> _fetchDocumentFile(
      BuildContext context, Map<String, dynamic> doc) async {
    final l10n = AppLocalizations.of(context);
    final id = int.tryParse('${doc['id'] ?? ''}');
    if (id == null) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: Text(l10n.assocCustDocCannotOpen),
        backgroundColor: AppTheme.infoColor,
      ));
      return null;
    }
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final result = await api.downloadAssociateCustomerDocument(id);
      final bytes = result['bytes'];
      if (bytes is! List<int> || bytes.isEmpty) {
        throw Exception(l10n.assocCustDocEmptyFile);
      }
      final name = doc['document_name']?.toString() ?? '';
      final ext = name.contains('.') ? name.split('.').last.toLowerCase() : 'bin';
      final dir = await getTemporaryDirectory();
      final file = File('${dir.path}/customer_doc_$id.$ext');
      await file.writeAsBytes(bytes);
      return file;
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
            content: Text(l10n.assocCustDocDownloadFailed('$e')),
            backgroundColor: Colors.red));
      }
      return null;
    }
  }

  Future<void> _viewDocument(
      BuildContext context, Map<String, dynamic> doc) async {
    final file = await _fetchDocumentFile(context, doc);
    if (file == null || !context.mounted) return;
    final launched =
        await launchUrl(Uri.file(file.path), mode: LaunchMode.externalApplication);
    if (!launched && context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(AppLocalizations.of(context).assocCustDocNoApp),
          backgroundColor: Colors.red));
    }
  }

  Future<void> _shareDocument(
      BuildContext context, Map<String, dynamic> doc) async {
    final file = await _fetchDocumentFile(context, doc);
    if (file == null || !context.mounted) return;
    try {
      await SharePlus.instance.share(ShareParams(files: [XFile(file.path)]));
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
            content: Text(
                AppLocalizations.of(context).assocCustDocShareFailed('$e')),
            backgroundColor: Colors.red));
      }
    }
  }

  void _showActions(BuildContext context, Map<String, dynamic> doc) {
    final l10n = AppLocalizations.of(context);
    showModalBottomSheet<void>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (sheetCtx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(doc['document_name']?.toString() ?? l10n.assocCustDocFallback,
                  style: const TextStyle(
                      fontSize: 17, fontWeight: FontWeight.w700)),
              const SizedBox(height: 8),
              Text(
                '${doc['customer_name']?.toString() ?? ''} · ${doc['document_type']?.toString() ?? ''}',
                style: TextStyle(color: Colors.grey.shade600, fontSize: 13),
              ),
              const SizedBox(height: 20),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      icon: const Icon(Icons.visibility_outlined, size: 18),
                      label: Text(l10n.viewAction),
                      onPressed: () {
                        Navigator.pop(sheetCtx);
                        _viewDocument(context, doc);
                      },
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: ElevatedButton.icon(
                      icon: const Icon(Icons.share, size: 18),
                      label: Text(l10n.assocCustDocShareSave),
                      onPressed: () {
                        Navigator.pop(sheetCtx);
                        _shareDocument(context, doc);
                      },
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final docsAsync = ref.watch(associateCustomerDocsProvider);
    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F0),
      appBar: AppBar(
        title: Text(l10n.assocCustDocTitle,
            style: const TextStyle(
                fontWeight: FontWeight.w700, color: Color(0xFF0B194C))),
        backgroundColor: Colors.white,
        elevation: 0.5,
        iconTheme: const IconThemeData(color: Color(0xFF0B194C)),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            tooltip: l10n.refresh,
            onPressed: () => ref.invalidate(associateCustomerDocsProvider),
          ),
        ],
      ),
      body: docsAsync.when(
        loading: () =>
            const Center(child: CircularProgressIndicator(color: AppTheme.primaryColor)),
        error: (e, _) => Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(l10n.errorWith('$e'), textAlign: TextAlign.center),
                const SizedBox(height: 12),
                ElevatedButton(
                  onPressed: () => ref.refresh(associateCustomerDocsProvider),
                  child: Text(l10n.retry),
                ),
              ],
            ),
          ),
        ),
        data: (docs) {
          if (docs.isEmpty) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(Icons.folder_open_outlined,
                        size: 72, color: Colors.grey.shade400),
                    const SizedBox(height: 16),
                    Text(l10n.assocCustDocEmptyTitle,
                        style: const TextStyle(
                            fontSize: 16, fontWeight: FontWeight.w600)),
                    const SizedBox(height: 8),
                    Text(
                      l10n.assocCustDocEmptyHint,
                      textAlign: TextAlign.center,
                      style: TextStyle(color: Colors.grey.shade600),
                    ),
                  ],
                ),
              ),
            );
          }
          return RefreshIndicator(
            color: AppTheme.primaryColor,
            onRefresh: () async => ref.invalidate(associateCustomerDocsProvider),
            child: ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: docs.length,
              itemBuilder: (context, index) {
                final doc = docs[index];
                final status =
                    (doc['verification_status']?.toString() ?? '').toLowerCase();
                final verified = status == 'verified' || status == 'approved';
                return Card(
                  margin: const EdgeInsets.only(bottom: 10),
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12)),
                  child: ListTile(
                    leading: const Icon(Icons.description_outlined,
                        color: Color(0xFF0B194C)),
                    title: Text(doc['document_name']?.toString() ??
                        doc['document_type']?.toString() ??
                        l10n.assocCustDocFallback),
                    subtitle: Text(
                        '${doc['customer_name']?.toString() ?? ''} · ${doc['document_type']?.toString() ?? ''} · ${doc['created_at']?.toString() ?? ''}'),
                    trailing: Chip(
                      label: Text(
                          verified
                              ? l10n.verifiedShort
                              : l10n.assocDocPending,
                          style: const TextStyle(fontSize: 10)),
                      backgroundColor:
                          verified ? Colors.green.shade50 : Colors.orange.shade50,
                      side: BorderSide.none,
                    ),
                    onTap: () => _showActions(context, doc),
                  ),
                );
              },
            ),
          );
        },
      ),
    );
  }
}
