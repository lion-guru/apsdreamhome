import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/utils/parse_helpers.dart';
import '../../../core/providers/auth_provider.dart';
import '../../widgets/app_widgets.dart';
import '../../widgets/glass_card.dart';

/// Agent Documents Page - View and manage property documents
class AgentDocumentsPage extends ConsumerWidget {
  const AgentDocumentsPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final userAsync = ref.watch(currentUserDataProvider);

    return Scaffold(
      body: userAsync.when(
        data: (user) {
          if (user == null) {
            return AppWidgets.errorWidget(
              message: AppLocalizations.of(context).agentUserNotFound,
              onRetry: () => ref.refresh(currentUserDataProvider),
            );
          }
          return _buildBody(context, ref, user);
        },
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, stack) => AppWidgets.errorWidget(
          message: error.toString(),
          onRetry: () => ref.refresh(currentUserDataProvider),
        ),
      ),
    );
  }

  Widget _buildBody(BuildContext context, WidgetRef ref, dynamic user) {
    final l10n = AppLocalizations.of(context);
    final userId = parseInt(user is Map ? (user['id'] ?? user['userId']) : user.id);
    final documentsAsync = ref.watch(_agentDocumentsProvider(userId));

    return RefreshIndicator(
      onRefresh: () async {
        ref.invalidate(_agentDocumentsProvider(userId));
        await Future.delayed(const Duration(milliseconds: 500));
      },
      color: AppTheme.primaryColor,
      child: CustomScrollView(
        slivers: [
          SliverToBoxAdapter(child: _buildAppBar(context, ref, userId)),
          SliverToBoxAdapter(
            child: AppWidgets.sectionHeader(
              title: l10n.myDocuments,
              subtitle: l10n.agentDocsSubtitle,
              onSeeAll: () {},
            ),
          ),
          SliverToBoxAdapter(
            child: documentsAsync.when(
              data: (documents) {
                if (documents.isEmpty) {
                  return _buildEmptyState(context, ref, userId);
                }
                return _buildDocumentsList(context, documents);
              },
              loading: () => const Center(
                child: Padding(
                  padding: EdgeInsets.all(32),
                  child: CircularProgressIndicator(color: AppTheme.primaryColor),
                ),
              ),
              error: (error, stack) => AppWidgets.errorWidget(
                message: error.toString(),
                onRetry: () => ref.invalidate(_agentDocumentsProvider(userId)),
              ),
            ),
          ),
          const SliverToBoxAdapter(child: SizedBox(height: 32)),
        ],
      ),
    );
  }

  Widget _buildAppBar(BuildContext context, WidgetRef ref, int userId) {
    final l10n = AppLocalizations.of(context);
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
        ),
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(24)),
      ),
      child: SafeArea(
        child: Column(
          children: [
            Row(
              children: [
                Container(
                  width: 60,
                  height: 60,
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.2),
                    borderRadius: BorderRadius.circular(16),
                  ),
                  child: const Icon(
                    Icons.description_rounded,
                    color: Colors.white,
                    size: 30,
                  ),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        l10n.documentsLabel,
                        style: Theme.of(context).textTheme.headlineMedium?.copyWith(
                          color: Colors.white,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      Text(
                        l10n.agentDocsSubtitle,
                        style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                          color: Colors.white.withValues(alpha: 0.8),
                        ),
                      ),
                    ],
                  ),
                ),
                IconButton(
                  onPressed: () => _showUploadOptions(context, ref, userId),
                  icon: const Icon(Icons.upload_file_rounded, color: Colors.white),
                  tooltip: l10n.agentDocsUploadTooltip,
                ),
              ],
            ),
            const SizedBox(height: 16),
],
        ),
      ),
    );
  }

  Widget _buildEmptyState(BuildContext context, WidgetRef ref, int userId) {
    final l10n = AppLocalizations.of(context);
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 100,
              height: 100,
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors: [
                    AppTheme.primaryColor.withValues(alpha: 0.2),
                    AppTheme.secondaryColor.withValues(alpha: 0.2),
                  ],
                ),
                borderRadius: BorderRadius.circular(24),
              ),
              child: const Icon(
                Icons.folder_open_rounded,
                size: 50,
                color: Colors.grey,
              ),
            ),
            const SizedBox(height: 24),
            Text(
              l10n.agentDocsEmptyTitle,
              style: AppTheme.headlineMedium.copyWith(
                color: Colors.grey[800],
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              l10n.agentDocsEmptyHint,
              style: TextStyle(color: Colors.grey[600], fontSize: 16),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 32),
            ElevatedButton.icon(
              onPressed: () => _showUploadOptions(context, ref, userId),
              icon: const Icon(Icons.upload_rounded),
              label: Text(l10n.uploadDocument),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 16),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _showUploadOptions(BuildContext context, WidgetRef ref, int userId) {
    final l10n = AppLocalizations.of(context);
    showModalBottomSheet<void>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              leading: const CircleAvatar(child: Icon(Icons.camera_alt)),
              title: Text(l10n.takePhoto),
              subtitle: Text(l10n.takePhotoHint),
              onTap: () {
                Navigator.pop(ctx);
                _pickAndUpload(context, ref, userId, ImageSource.camera);
              },
            ),
            ListTile(
              leading: const CircleAvatar(child: Icon(Icons.photo_library)),
              title: Text(l10n.chooseGallery),
              subtitle: Text(l10n.chooseGalleryHint),
              onTap: () {
                Navigator.pop(ctx);
                _pickAndUpload(context, ref, userId, ImageSource.gallery);
              },
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _pickAndUpload(
    BuildContext context,
    WidgetRef ref,
    int userId,
    ImageSource source,
  ) async {
    final picker = ImagePicker();
    final picked = await picker.pickImage(source: source, maxWidth: 2048);
    if (picked == null || !context.mounted) return;

    final type = await _selectDocumentType(context);
    if (type == null || !context.mounted) return;

    showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (_) => const Center(child: CircularProgressIndicator(color: AppTheme.primaryColor)),
    );
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final response = await api.uploadAgentDocument(picked.path, type);
      if (context.mounted) Navigator.of(context).pop(); // progress dialog
      if (response['success'] == true) {
        ref.invalidate(_agentDocumentsProvider(userId));
        if (context.mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(AppLocalizations.of(context).agentDocsUploaded),
              backgroundColor: AppTheme.successColor,
            ),
          );
        }
      } else if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text((response['message'] ??
                    response['error'] ??
                    AppLocalizations.of(context).agentDocsUploadFailed)
                .toString()),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (context.mounted) {
        Navigator.of(context).pop();
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
              content: Text(
                  AppLocalizations.of(context).agentDocsUploadFailedWith('$e')),
              backgroundColor: Colors.red),
        );
      }
    }
  }

  Future<String?> _selectDocumentType(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final types = <(String, String, IconData)>[
      ('registry', l10n.registryLabel, Icons.assignment),
      ('payment_receipt', l10n.agentDocsTypePaymentReceipt, Icons.receipt_long),
      ('id_proof', l10n.agentDocsTypeIdProof, Icons.badge),
      ('agreement', l10n.docTypeAgreement, Icons.description),
      ('general', l10n.agentDocsTypeGeneral, Icons.folder),
    ];
    return showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.documentType),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            for (final (value, label, icon) in types)
              ListTile(
                leading: Icon(icon),
                title: Text(label),
                onTap: () => Navigator.pop(ctx, value),
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildDocumentsList(BuildContext context, List<dynamic> documents) {
    return ListView.separated(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      padding: const EdgeInsets.symmetric(horizontal: 16),
      itemCount: documents.length,
      separatorBuilder: (_, _) => const SizedBox(height: 12),
      itemBuilder: (context, index) {
        final doc = documents[index] as Map<String, dynamic>;
        return _buildDocumentCard(context, doc);
      },
    );
  }

  Widget _buildDocumentCard(BuildContext context, Map<String, dynamic> doc) {
    final l10n = AppLocalizations.of(context);
    // `documents` table has no title/status/created_at columns — map the
    // real ones (document_number/type, verification_status, uploaded_on).
    final title = (doc['title'] ?? doc['document_number'] ?? doc['type'] ?? l10n.agentDocsUntitled).toString();
    final type = (doc['document_type'] ?? doc['type'] ?? l10n.agentDocsTypeFallback).toString();
    final status = (doc['status'] ?? doc['verification_status'] ?? 'draft').toString();
    final createdAt = (doc['created_at'] ?? doc['uploaded_on'] ?? '').toString();
    final fileSize = doc['file_size']?.toString() ?? '';

    IconData typeIcon;
    Color typeColor;
    switch (type.toLowerCase()) {
      case 'contract':
        typeIcon = Icons.description_rounded;
        typeColor = AppTheme.primaryColor;
        break;
      case 'deed':
        typeIcon = Icons.assignment_rounded;
        typeColor = AppTheme.successColor;
        break;
      case 'agreement':
        typeIcon = Icons.assignment_ind_rounded;
        typeColor = AppTheme.accentColor;
        break;
      case 'receipt':
        typeIcon = Icons.receipt_long_rounded;
        typeColor = AppTheme.warningColor;
        break;
      default:
        typeIcon = Icons.insert_drive_file_rounded;
        typeColor = AppTheme.infoColor;
    }

    Color statusColor;
    String displayStatus;
    switch (status.toLowerCase()) {
      case 'active':
        statusColor = AppTheme.successColor;
        displayStatus = l10n.activeLabel;
        break;
      case 'pending':
        statusColor = AppTheme.warningColor;
        displayStatus = l10n.pendingStatus;
        break;
      case 'verified':
        statusColor = AppTheme.successColor;
        displayStatus = l10n.agentDocsStatusVerified;
        break;
      case 'rejected':
        statusColor = Colors.red;
        displayStatus = l10n.agentDocsStatusRejected;
        break;
      case 'expired':
        statusColor = Colors.red;
        displayStatus = l10n.expired;
        break;
      case 'draft':
        statusColor = AppTheme.infoColor;
        displayStatus = l10n.agentDocsStatusDraft;
        break;
      default:
        statusColor = Colors.grey;
        displayStatus = statusLabel(AppLocalizations.of(context), status);
    }

    return GlassCard(
      padding: const EdgeInsets.all(16),
      opacity: 0.1,
      blur: 8,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 48,
                height: 48,
                decoration: BoxDecoration(
                  color: typeColor.withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(typeIcon, color: typeColor, size: 24),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: const TextStyle(
                        color: Colors.black,
                        fontWeight: FontWeight.w600,
                        fontSize: 16,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    const SizedBox(height: 4),
                    Text(
                      type,
                      style: TextStyle(
                        color: typeColor,
                        fontWeight: FontWeight.w600,
                        fontSize: 12,
                      ),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: statusColor.withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text(
                  displayStatus,
                  style: TextStyle(
                    color: statusColor,
                    fontWeight: FontWeight.w600,
                    fontSize: 11,
                  ),
                ),
              ),
            ],
          ),
          if (createdAt.isNotEmpty) ...[
            const SizedBox(height: 8),
            Row(
              children: [
                Icon(Icons.calendar_today_rounded, size: 14, color: Colors.grey[600]),
                const SizedBox(width: 6),
                Text(
                  l10n.agentDocsCreated(_formatDate(createdAt)),
                  style: TextStyle(color: Colors.grey[600], fontSize: 12),
                ),
              ],
            ),
          ],
          if (fileSize.isNotEmpty) ...[
            const SizedBox(height: 4),
            Row(
              children: [
                Icon(Icons.data_object_rounded, size: 14, color: Colors.grey[600]),
                const SizedBox(width: 6),
                Text(
                  l10n.agentDocsSize(_formatFileSize(fileSize)),
                  style: TextStyle(color: Colors.grey[600], fontSize: 12),
                ),
              ],
            ),
          ],
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: SizedBox(
                  height: 36,
                  child: OutlinedButton.icon(
                    onPressed: () => _viewDocument(context, doc),
                    icon: const Icon(Icons.visibility_rounded, size: 16),
                    label: Text(l10n.viewAction),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppTheme.primaryColor,
                      side: BorderSide(color: AppTheme.primaryColor.withValues(alpha: 0.5)),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: SizedBox(
                  height: 36,
                  child: OutlinedButton.icon(
                    onPressed: () => _downloadDocument(context, doc),
                    icon: const Icon(Icons.download_rounded, size: 16),
                    label: Text(l10n.downloadAction),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppTheme.primaryColor,
                      side: BorderSide(color: AppTheme.primaryColor.withValues(alpha: 0.5)),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: SizedBox(
                  height: 36,
                  child: OutlinedButton.icon(
                    onPressed: () => _shareDocument(context, doc),
                    icon: const Icon(Icons.share_rounded, size: 16),
                    label: Text(l10n.share),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppTheme.infoColor,
                      side: BorderSide(color: AppTheme.infoColor.withValues(alpha: 0.5)),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }


  String _formatDate(String dateStr) {
    try {
      final date = DateTime.parse(dateStr);
      return '${date.day}/${date.month}/${date.year}';
    } catch (_) {
      return dateStr;
    }
  }

  String _formatFileSize(String bytesStr) {
    final bytes = int.tryParse(bytesStr) ?? 0;
    if (bytes >= 1024 * 1024) {
      return '${(bytes / (1024 * 1024)).toStringAsFixed(1)} MB';
    } else if (bytes >= 1024) {
      return '${(bytes / 1024).toStringAsFixed(1)} KB';
    }
    return '$bytes B';
  }

  /// Authenticated download via /agent/documents/{id}/download
  /// (owner+tenant scoped). Returns a temp File, or null with an
  /// honest SnackBar already shown.
  Future<File?> _fetchDocumentFile(BuildContext context, Map<String, dynamic> doc) async {
    final l10n = AppLocalizations.of(context);
    final id = int.tryParse('${doc['id'] ?? ''}');
    if (id == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(l10n.agentDocsCannotOpen),
          backgroundColor: AppTheme.infoColor,
        ),
      );
      return null;
    }
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final result = await api.downloadAgentDocument(id);
      final bytes = result['bytes'];
      if (bytes is! List<int> || bytes.isEmpty) {
        throw Exception(l10n.agentDocsEmptyFile);
      }
      final url = doc['url']?.toString() ?? '';
      final ext = url.contains('.') ? url.split('.').last : 'bin';
      final dir = await getTemporaryDirectory();
      final file = File('${dir.path}/agent_doc_$id.$ext');
      await file.writeAsBytes(bytes);
      return file;
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
              content: Text(l10n.agentDocsDownloadFailed('$e')),
              backgroundColor: Colors.red),
        );
      }
      return null;
    }
  }

  Future<void> _viewDocument(BuildContext context, Map<String, dynamic> doc) async {
    final file = await _fetchDocumentFile(context, doc);
    if (file == null || !context.mounted) return;
    final launched = await launchUrl(Uri.file(file.path), mode: LaunchMode.externalApplication);
    if (!launched && context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
            content: Text(AppLocalizations.of(context).agentDocsNoApp),
            backgroundColor: Colors.red),
      );
    }
  }

  Future<void> _downloadDocument(BuildContext context, Map<String, dynamic> doc) async {
    final file = await _fetchDocumentFile(context, doc);
    if (file == null || !context.mounted) return;
    try {
      await SharePlus.instance.share(ShareParams(files: [XFile(file.path)]));
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
              content: Text(
                  AppLocalizations.of(context).agentDocsSaveFailed('$e')),
              backgroundColor: Colors.red),
        );
      }
    }
  }

  Future<void> _shareDocument(BuildContext context, Map<String, dynamic> doc) async {
    final l10n = AppLocalizations.of(context);
    final title = (doc['title'] ?? doc['document_number'] ?? doc['type'] ?? l10n.agentDocsTypeFallback).toString();
    final type = (doc['document_type'] ?? doc['type'] ?? l10n.agentDocsTypeFallback).toString();
    final createdAt = (doc['created_at'] ?? doc['uploaded_on'] ?? '').toString();
    final buffer = StringBuffer()
      ..writeln('📄 $title')
      ..writeln(l10n.agentDocsShareType(type));
    if (createdAt.isNotEmpty) {
      buffer.writeln(l10n.agentDocsCreated(createdAt));
    }
    // No static file URL in share text: documents are served only via
    // the authenticated download endpoint now.

    try {
      await SharePlus.instance.share(
        ShareParams(text: buffer.toString(), subject: title),
      );
    } catch (e) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(l10n.agentDocsShareFailed('$e')),
          backgroundColor: Colors.red,
        ),
      );
    }
  }
}

// Provider
final _agentDocumentsProvider = FutureProvider.family<List<dynamic>, int>((ref, userId) async {
  try {
    final api = ApiService();
    AppConstants.initBaseUrl();
    final response = await api.get('${AppConstants.apiVersion}/agent/documents');
    if (response['success'] == true && response['data'] != null) {
      final data = response['data'];
      final docs = (data is List ? data : data['documents'] ?? []) as List;
      return List<Map<String, dynamic>>.from(docs);
    }
  } catch (_) {}
  // Honest empty state (no fake documents)
  return [];
});

// Helper Classes




