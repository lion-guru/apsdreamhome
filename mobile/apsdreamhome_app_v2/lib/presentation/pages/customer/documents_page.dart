import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:path_provider/path_provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/status_labels.dart';
import '../../../core/services/document_picker_service.dart';
import '../../../core/services/offline_queue_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/repositories/kyc_repository_provider.dart';
import '../../widgets/secure_screen.dart';

/// Document model for local display
class AppDocument {
  final String id;
  final String name;
  final String type;
  final String? category;
  final DateTime? uploadedAt;
  final String? status;
  final String? url;
  final String? source;

  const AppDocument({
    required this.id,
    required this.name,
    required this.type,
    this.category,
    this.uploadedAt,
    this.status,
    this.url,
    this.source,
  });

  factory AppDocument.fromJson(Map<String, dynamic> json) {
    return AppDocument(
      id: json['id']?.toString() ?? '',
      name: json['name']?.toString() ?? '',
      type: json['type']?.toString() ?? '',
      category: json['category']?.toString(),
      uploadedAt: json['uploaded_at'] != null
          ? DateTime.tryParse(json['uploaded_at'].toString())
          : null,
      status: json['status']?.toString(),
      url: json['url']?.toString(),
      source: json['source']?.toString(),
    );
  }
}

/// Fetches customer documents from API
final documentsProvider = FutureProvider<List<AppDocument>>((ref) async {
  final api = ref.read(apiServiceProvider);
  final response = await api.get('user/documents');
  final data = response['data'];
  if (data is List) {
    return data
        .map((json) => AppDocument.fromJson(json as Map<String, dynamic>))
        .toList();
  }
  return [];
});

void _showUploadOptions(BuildContext context, WidgetRef ref) {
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
            title: Text(AppLocalizations.of(context).takePhoto),
            subtitle: Text(AppLocalizations.of(context).takePhotoHint),
            onTap: () {
              Navigator.pop(ctx);
              _pickAndUpload(context, ref, ImageSource.camera);
            },
          ),
          ListTile(
            leading: const CircleAvatar(child: Icon(Icons.photo_library)),
            title: Text(AppLocalizations.of(context).chooseGallery),
            subtitle: Text(AppLocalizations.of(context).chooseGalleryHint),
            onTap: () {
              Navigator.pop(ctx);
              _pickAndUpload(context, ref, ImageSource.gallery);
            },
          ),
          ListTile(
            leading: const CircleAvatar(child: Icon(Icons.upload_file)),
            title: Text(AppLocalizations.of(context).chooseFile),
            subtitle: Text(AppLocalizations.of(context).chooseFileHint),
            onTap: () {
              Navigator.pop(ctx);
              _pickFileAndUpload(context, ref);
            },
          ),
        ],
      ),
    ),
  );
}

Future<String?> _askDocumentType(BuildContext context) {
  return showDialog<String>(
    context: context,
    builder: (ctx) => AlertDialog(
      title: Text(AppLocalizations.of(context).documentType),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          for (final (value, label) in [
            ('identity', AppLocalizations.of(context).docTypeIdentity),
            ('agreement', AppLocalizations.of(context).docTypeAgreement),
            ('receipt', AppLocalizations.of(context).docTypeReceipt),
            ('general', AppLocalizations.of(context).docTypeOther),
          ])
            ListTile(
              title: Text(label),
              onTap: () => Navigator.pop(ctx, value),
            ),
        ],
      ),
    ),
  );
}

Future<void> _pickAndUpload(BuildContext context, WidgetRef ref, ImageSource source) async {
  final picker = ImagePicker();
  final picked = await picker.pickImage(source: source, maxWidth: 2048);
  if (picked == null || !context.mounted) return;

  final type = await _askDocumentType(context);
  if (type == null || !context.mounted) return;

  await _uploadDocument(context, ref, picked.path, type);
}

/// Picks a PDF/DOC/image through the system file picker: the server accepts
/// these up to 25 MB, so PAN scans and agreements no longer need to be
/// photographed.
Future<void> _pickFileAndUpload(BuildContext context, WidgetRef ref) async {
  String? path;
  try {
    path = await DocumentPickerService().pickDocument();
  } catch (e) {
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context).couldNotOpenFilePicker('$e'))),
      );
    }
    return;
  }
  // Null means the user cancelled the picker - not an error.
  if (path == null || !context.mounted) return;

  final type = await _askDocumentType(context);
  if (type == null || !context.mounted) return;

  await _uploadDocument(context, ref, path, type);
}

Future<void> _uploadDocument(
  BuildContext context,
  WidgetRef ref,
  String path,
  String type,
) async {
  showDialog<void>(
    context: context,
    barrierDismissible: false,
    builder: (_) => const Center(child: CircularProgressIndicator()),
  );
  try {
    final api = ref.read(apiServiceProvider);
    final response = await api.uploadDocument(path, type);
    if (context.mounted) Navigator.of(context).pop();
    if (response['success'] == true) {
      ref.invalidate(documentsProvider);
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).documentUploaded)),
        );
      }
    } else if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text((response['error'] ?? 'Upload failed').toString())),
      );
    }
  } catch (e) {
    if (context.mounted) {
      Navigator.of(context).pop();
    }
    final queued = await _queueDocumentUpload(path, type);
    if (!context.mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          queued
              ? 'Offline - document saved and will upload automatically.'
              : 'Upload failed: $e',
        ),
        backgroundColor: queued ? Colors.orange : null,
      ),
    );
  }
}

/// Copies the picked file into app storage first: the picker's cache file
/// can be cleaned by the OS before the queue syncs. Only queues when the
/// device is actually offline.
Future<bool> _queueDocumentUpload(String path, String type) async {
  final queue = OfflineQueueService();
  if (!await queue.isOffline()) return false;
  try {
    final dir = await getApplicationDocumentsDirectory();
    final pendingDir = Directory('${dir.path}/pending_uploads');
    if (!await pendingDir.exists()) {
      await pendingDir.create(recursive: true);
    }
    final fileName = path.split(Platform.pathSeparator).last;
    final target =
        '${pendingDir.path}/${DateTime.now().millisecondsSinceEpoch}_$fileName';
    await File(path).copy(target);
    return await queue.enqueue(
      entityType: 'document_upload',
      entityId: DateTime.now().millisecondsSinceEpoch.toString(),
      data: {'file_path': target, 'document_type': type},
    );
  } catch (_) {
    return false;
  }
}

class DocumentsPage extends ConsumerWidget {
  const DocumentsPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final docsAsync = ref.watch(documentsProvider);

    return SecureScreen(
      child: Scaffold(
        appBar: AppBar(
          title: Text(AppLocalizations.of(context).myDocuments),
          backgroundColor: AppTheme.primaryColor,
          foregroundColor: Colors.white,
          actions: [
            IconButton(
              icon: const Icon(Icons.upload_file),
              onPressed: () => _showUploadOptions(context, ref),
              tooltip: AppLocalizations.of(context).uploadDocument,
            ),
          ],
        ),
        body: RefreshIndicator(
          onRefresh: () async => ref.invalidate(documentsProvider),
          child: docsAsync.when(
            data: (docs) {
              if (docs.isEmpty) return _buildEmptyState(context);
              return _buildDocumentList(context, ref, docs);
            },
            loading: () => const Center(child: CircularProgressIndicator()),
            error: (err, _) => ListView(
              children: [
                const SizedBox(height: 100),
                Center(child: Text(AppLocalizations.of(context).errorWithValue('$err'))),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyState(BuildContext context) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(Icons.folder_open, size: 64, color: Colors.grey.shade400),
          const SizedBox(height: 16),
          Text(
            AppLocalizations.of(context).noDocumentsYet,
            style: TextStyle(color: Colors.grey.shade600, fontSize: 18),
          ),
          const SizedBox(height: 8),
          Text(
            AppLocalizations.of(context).noDocumentsHint,
            style: TextStyle(color: Colors.grey.shade500),
          ),
        ],
      ),
    );
  }

  Widget _buildDocumentList(BuildContext context, WidgetRef ref, List<AppDocument> docs) {
    // Group by category
    final grouped = <String, List<AppDocument>>{};
    for (final doc in docs) {
      final cat = doc.category ?? 'Other';
      grouped.putIfAbsent(cat, () => []).add(doc);
    }

    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: grouped.length,
      itemBuilder: (context, sectionIndex) {
        final category = grouped.keys.elementAt(sectionIndex);
        final categoryDocs = grouped[category]!;

        return Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Padding(
              padding: EdgeInsets.only(
                bottom: 8,
                top: sectionIndex == 0 ? 0 : 16,
              ),
              child: Text(
                category,
                style: const TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.primaryColor,
                ),
              ),
            ),
            ...categoryDocs.map((doc) => _buildDocumentCard(context, ref, doc)),
          ],
        );
      },
    );
  }

  Widget _buildDocumentCard(BuildContext context, WidgetRef ref, AppDocument doc) {
    final iconData = _getIconForType(doc.type);
    final iconColor = _getColorForType(doc.type);

    return InkWell(
      onTap: () => _openDocument(context, ref, doc),
      borderRadius: BorderRadius.circular(12),
      child: Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 6),
        ],
      ),
      child: Row(
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: iconColor.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(iconData, color: iconColor, size: 22),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  doc.name,
                  style: const TextStyle(
                    fontWeight: FontWeight.w600,
                    fontSize: 14,
                  ),
                ),
                const SizedBox(height: 2),
                if (doc.uploadedAt != null)
                  Text(
                    'Uploaded: ${doc.uploadedAt!.day}/${doc.uploadedAt!.month}/${doc.uploadedAt!.year}',
                    style: TextStyle(fontSize: 11, color: Colors.grey.shade500),
                  ),
              ],
            ),
          ),
          if (doc.status != null) _buildStatusChip(doc.status!),
          const SizedBox(width: 8),
          Icon(Icons.chevron_right, color: Colors.grey.shade400, size: 20),
        ],
        ),
      ),
    );
  }

  Future<void> _openDocument(BuildContext context, WidgetRef ref, AppDocument doc) async {
    // Self-uploaded locker documents download through the authenticated
    // owner-scoped endpoint; other sources keep their web paths.
    if (doc.source == 'upload') {
      final id = int.tryParse(doc.id);
      if (id == null) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).documentCannotBeOpenedYet)),
        );
        return;
      }
      try {
        final api = ref.read(apiServiceProvider);
        AppConstants.initBaseUrl();
        final result = await api.downloadUserDocument(id);
        final bytes = result['bytes'];
        if (bytes is! List<int> || bytes.isEmpty) {
          throw Exception('Empty document file');
        }
        final url = doc.url ?? '';
        final ext = url.contains('.') ? url.split('.').last : 'bin';
        final dir = await getTemporaryDirectory();
        final file = File('${dir.path}/user_doc_$id.$ext');
        await file.writeAsBytes(bytes);
        if (!context.mounted) return;
        final launched = await launchUrl(Uri.file(file.path), mode: LaunchMode.externalApplication);
        if (!launched && context.mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(AppLocalizations.of(context).noAppAvailableToOpenFile)),
          );
        }
      } catch (e) {
        if (context.mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(AppLocalizations.of(context).couldNotDownloadDocument('$e'))),
          );
        }
      }
      return;
    }

    final url = (doc.url ?? '').trim();
    if (url.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context).noFileAvailableForDocument)),
      );
      return;
    }
    AppConstants.initBaseUrl();
    final uri = url.startsWith('http') ? Uri.parse(url) : Uri.parse('${AppConstants.baseUrl}$url');
    final launched = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!launched && context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context).couldNotOpenDocument)),
      );
    }
  }

  Widget _buildStatusChip(String status) {
    Color color;
    switch (status) {
      case 'verified':
        color = AppTheme.successColor;
        break;
      case 'pending':
        color = AppTheme.warningColor;
        break;
      case 'rejected':
        color = AppTheme.errorColor;
        break;
      default:
        color = AppTheme.infoColor;
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        statusLabel(AppLocalizations.of(context), status),
        style: TextStyle(
          fontSize: 9,
          fontWeight: FontWeight.bold,
          color: color,
        ),
      ),
    );
  }

  IconData _getIconForType(String type) {
    switch (type) {
      case 'identity':
        return Icons.badge_outlined;
      case 'agreement':
        return Icons.description_outlined;
      case 'receipt':
        return Icons.receipt_long_outlined;
      case 'allotment':
        return Icons.home_work_outlined;
      default:
        return Icons.insert_drive_file_outlined;
    }
  }

  Color _getColorForType(String type) {
    switch (type) {
      case 'identity':
        return AppTheme.infoColor;
      case 'agreement':
        return AppTheme.primaryColor;
      case 'receipt':
        return AppTheme.successColor;
      case 'allotment':
        return AppTheme.warningColor;
      default:
        return Colors.grey;
    }
  }
}

