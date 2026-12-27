import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/utils/logger.dart';
import '../../../core/localization/app_localizations.dart';

/// Mobile admin desk for content moderation: user-submitted news and
/// blog posts wait as drafts; publish moves them to the public feeds,
/// archive hides them. Mirrors the web News Feed Manager / Blogs
/// Manager status semantics.
final contentModerationProvider =
    FutureProvider.autoDispose<Map<String, dynamic>>((ref) async {
  final api = ApiService();
  AppConstants.initBaseUrl();
  final res = await api.get('/admin/content-moderation');
  if (res['success'] == true && res['data'] is Map) {
    return Map<String, dynamic>.from(res['data'] as Map);
  }
  throw Exception(res['error']?.toString() ?? AppLocalizations.current.contentModerationLoadFailed);
});

class ContentModerationAdminPage extends ConsumerStatefulWidget {
  const ContentModerationAdminPage({super.key});

  @override
  ConsumerState<ContentModerationAdminPage> createState() =>
      _ContentModerationAdminPageState();
}

class _ContentModerationAdminPageState
    extends ConsumerState<ContentModerationAdminPage> {
  String? _busyKey;

  String _shortDate(dynamic v) {
    final s = v?.toString() ?? '';
    return s.length >= 10 ? s.substring(0, 10) : s;
  }

  void _snack(String msg, {required bool ok}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        backgroundColor: ok ? const Color(0xFF15803D) : Colors.red,
      ),
    );
  }

  Future<void> _act(String kind, int id, String action) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(action == 'publish' ? AppLocalizations.of(context).publishConfirmTitle : AppLocalizations.of(context).archiveConfirmTitle),
        content: Text(action == 'publish'
            ? AppLocalizations.of(context).publishConfirmBody
            : AppLocalizations.of(context).archiveConfirmBody),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(AppLocalizations.of(context).cancelLabel),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: Text(action == 'publish' ? AppLocalizations.of(context).publishActionLabel : AppLocalizations.of(context).archiveActionLabel),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    setState(() => _busyKey = '$kind-$id');
    try {
      final api = ApiService();
      AppConstants.initBaseUrl();
      final res = await api.post('/admin/content-moderation/$kind/$id/action',
          data: {'action': action});
      if (res['success'] == true) {
        _snack(res['message']?.toString() ?? AppLocalizations.current.payoutActionSaved, ok: true);
        ref.invalidate(contentModerationProvider);
      } else {
        _snack(res['error']?.toString() ?? AppLocalizations.current.contentActionFailed, ok: false);
      }
    } catch (e) {
      AppLogger.error('Content moderation action failed', e);
      _snack(AppLocalizations.current.contentActionFailedWithError(e.toString()), ok: false);
    } finally {
      if (mounted) setState(() => _busyKey = null);
    }
  }

  Widget _itemCard(String kind, Map<String, dynamic> r) {
    final id = (r['id'] as num?)?.toInt() ?? 0;
    final busy = _busyKey == '$kind-$id';
    final summary = (r['summary'] ?? r['excerpt'] ?? '').toString();
    final author = r['author_name']?.toString() ?? '';
    final category = r['category']?.toString() ?? '';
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
              Container(
                margin: const EdgeInsets.only(right: 8, top: 1),
                padding:
                    const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(
                  color: kind == 'news'
                      ? const Color(0xFFE0F2FE)
                      : const Color(0xFFF3E8FF),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(kind == 'news' ? 'NEWS' : 'BLOG',
                    style: const TextStyle(
                        fontSize: 9, fontWeight: FontWeight.w800)),
              ),
              Expanded(
                child: Text(r['title']?.toString() ?? '',
                    style: const TextStyle(
                        fontSize: 14, fontWeight: FontWeight.w700)),
              ),
            ],
          ),
          const SizedBox(height: 2),
          Text(
            '${category.isNotEmpty ? '$category · ' : ''}${author.isNotEmpty ? '$author · ' : ''}${_shortDate(r['created_at'])}',
            style: const TextStyle(fontSize: 12, color: Colors.black54),
          ),
          if (summary.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(summary,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 12)),
          ],
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child: ElevatedButton(
                  onPressed: busy ? null : () => _act(kind, id, 'publish'),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF15803D),
                    padding: const EdgeInsets.symmetric(vertical: 8),
                  ),
                  child: busy
                      ? const SizedBox(
                          width: 14,
                          height: 14,
                          child: CircularProgressIndicator(
                              strokeWidth: 2, color: Colors.white),
                        )
                      : Text(AppLocalizations.of(context).publishActionLabel,
                          style: const TextStyle(color: Colors.white, fontSize: 12)),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: OutlinedButton(
                  onPressed: busy ? null : () => _act(kind, id, 'archive'),
                  style: OutlinedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 8),
                  ),
                  child: Text(AppLocalizations.of(context).archiveActionLabel, style: const TextStyle(fontSize: 12)),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(contentModerationProvider);
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(contentModerationProvider),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
            child: Text(
              AppLocalizations.of(context).contentModerationTitle,
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 12),
            child: Text(
              AppLocalizations.of(context).contentModerationSubtitle,
              style: const TextStyle(fontSize: 12, color: Colors.black54),
            ),
          ),
          Expanded(
            child: async.when(
              data: (data) {
                final news =
                    (data['news_drafts'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final blog =
                    (data['blog_drafts'] as List?)?.cast<Map<String, dynamic>>() ??
                        <Map<String, dynamic>>[];
                final counts = (data['counts'] as Map?) ?? const {};
                if (news.isEmpty && blog.isEmpty) {
                  return ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    children: [
                      const SizedBox(height: 80),
                      const Icon(Icons.inbox_outlined, size: 56, color: Colors.black38),
                      const SizedBox(height: 12),
                      Center(
                        child: Text(AppLocalizations.of(context).noPendingDrafts,
                            style: const TextStyle(color: Colors.black54)),
                      ),
                    ],
                  );
                }
                return ListView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                  children: [
                    Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: Text(
                        AppLocalizations.of(context).contentModerationCounts(
                          '${counts['news_draft'] ?? 0}',
                          '${counts['news_published'] ?? 0}',
                          '${counts['blog_draft'] ?? 0}',
                          '${counts['blog_published'] ?? 0}',
                        ),
                        style: const TextStyle(fontSize: 12, color: Colors.black54),
                      ),
                    ),
                    for (final r in news) _itemCard('news', r),
                    for (final r in blog) _itemCard('blog', r),
                  ],
                );
              },
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (e, _) => ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                children: [
                  const SizedBox(height: 80),
                  Center(child: Text('${AppLocalizations.of(context).errorLabel}: $e')),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
