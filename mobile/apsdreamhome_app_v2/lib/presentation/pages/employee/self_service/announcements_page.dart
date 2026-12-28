import 'package:flutter/material.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import 'self_service_common.dart';
import '../../../../core/localization/app_localizations.dart';

/// Company announcements for the signed-in employee.
/// APIs: GET /self-service/announcements, POST /self-service/announcements/{id}/read.
class EmployeeAnnouncementsPage extends StatefulWidget {
  const EmployeeAnnouncementsPage({super.key, this.api});

  /// Injectable for widget tests; defaults to the real API.
  final SelfServiceApi? api;

  @override
  State<EmployeeAnnouncementsPage> createState() =>
      _EmployeeAnnouncementsPageState();
}

class _EmployeeAnnouncementsPageState extends State<EmployeeAnnouncementsPage> {
  late final SelfServiceApi _api = widget.api ?? SelfServiceApi();
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _items = [];
  final Set<int> _busy = {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await _api.get(AppConstants.announcementsEndpoint);
      if (!mounted) return;
      setState(() {
        _items = asMapList(res['data'] ?? res);
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Could not load announcements. Please retry.';
        _loading = false;
      });
    }
  }

  Future<void> _markRead(Map<String, dynamic> item) async {
    final id = int.tryParse('${item['id'] ?? ''}');
    if (id == null || _busy.contains(id)) return;
    setState(() => _busy.add(id));
    try {
      await _api.post(
        '${AppConstants.announcementsEndpoint}/$id/read',
        data: {'id': id},
      );
      if (!mounted) return;
      showSelfServiceSnack(context, 'Announcement marked as read');
      await _load();
    } catch (_) {
      if (!mounted) return;
      showSelfServiceSnack(
        context,
        'Could not mark as read. Please retry.',
        success: false,
      );
    } finally {
      if (mounted) setState(() => _busy.remove(id));
    }
  }

  void _openDetail(Map<String, dynamic> item) {
    final title =
        firstValue(item, const ['title', 'subject'], fallback: 'Announcement');
    final body = firstValue(
      item,
      const ['content', 'message', 'description', 'body'],
    );
    final unread = !isTruthy(item['read']);
    final pinned = isTruthy(item['is_pinned']);
    showSelfServiceSheet(
      context,
      title: title,
      builder: (ctx) => Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              if (pinned) ...[
                const Icon(Icons.push_pin_outlined,
                    size: 14, color: AppTheme.primaryColor),
                const SizedBox(width: 4),
                Text(AppLocalizations.current.pinnedLabel,
                    style: const TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.primaryColor)),
                const SizedBox(width: 12),
              ],
              Text(
                formatDay(item['created_at'] ?? item['start_date']),
                style: const TextStyle(
                    fontSize: 11, color: AppTheme.textSecondaryLight),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            body.isEmpty ? 'No message body.' : body,
            style: const TextStyle(
              fontSize: 13,
              height: 1.5,
              color: AppTheme.textPrimaryLight,
            ),
          ),
          if (unread) ...[
            const SizedBox(height: 16),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton.icon(
                onPressed: () {
                  Navigator.of(ctx).pop();
                  _markRead(item);
                },
                icon: const Icon(Icons.done_all, size: 18),
                label: Text(AppLocalizations.current.markAsRead),
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.primaryColor,
                  foregroundColor: Colors.white,
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.primaryColor),
      );
    }
    if (_error != null) {
      return SelfServiceErrorView(message: _error!, onRetry: _load);
    }
    if (_items.isEmpty) {
      return refreshableEmptyState(
        onRefresh: _load,
        icon: Icons.campaign_outlined,
        title: AppLocalizations.of(context).noAnnouncementsTitle,
        message: AppLocalizations.of(context).noAnnouncementsMessage,
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: _items.length,
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (context, index) {
          final item = _items[index];
          final id = int.tryParse('${item['id'] ?? ''}');
          final unread = !isTruthy(item['read']);
          final busy = id != null && _busy.contains(id);
          return SelfServiceCard(
            margin: EdgeInsets.zero,
            onTap: () => _openDetail(item),
            child: Row(
              children: [
                Container(
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(
                    color: AppTheme.infoColor.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Icon(
                    isTruthy(item['is_pinned'])
                        ? Icons.push_pin_outlined
                        : Icons.campaign_outlined,
                    color: AppTheme.infoColor,
                    size: 20,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              firstValue(
                                item,
                                const ['title', 'subject'],
                                fallback: 'Announcement',
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w700,
                                color: AppTheme.textPrimaryLight,
                              ),
                            ),
                          ),
                          if (unread)
                            Container(
                              width: 8,
                              height: 8,
                              decoration: const BoxDecoration(
                                color: AppTheme.primaryColor,
                                shape: BoxShape.circle,
                              ),
                            ),
                        ],
                      ),
                      const SizedBox(height: 2),
                      Text(
                        firstValue(item,
                            const ['content', 'message', 'description']),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppTheme.textSecondaryLight,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        formatDay(item['created_at'] ?? item['start_date']),
                        style: const TextStyle(
                          fontSize: 10,
                          color: AppTheme.textSecondaryLight,
                        ),
                      ),
                    ],
                  ),
                ),
                if (busy)
                  const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                else if (unread)
                  IconButton(
                    tooltip: AppLocalizations.of(context).markAsRead,
                    onPressed: () => _markRead(item),
                    icon: const Icon(Icons.done, size: 18),
                  ),
              ],
            ),
          );
        },
      ),
    );
  }
}
