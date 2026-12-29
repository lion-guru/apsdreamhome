import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/services/deep_link_service.dart';
import '../../../core/services/notification_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/notification_category.dart';
import '../../../data/repositories/kyc_repository_provider.dart';

bool _isReadVal(dynamic v) => v == true || v == 1 || v == '1' || v == 'true';

enum NotificationFilter { all, unread, read }

class NotificationsCenterPage extends ConsumerStatefulWidget {
  const NotificationsCenterPage({super.key});

  @override
  ConsumerState<NotificationsCenterPage> createState() =>
      _NotificationsCenterPageState();
}

class _NotificationsCenterPageState
    extends ConsumerState<NotificationsCenterPage> {
  bool _isLoading = true;
  String? _error;
  List<Map<String, dynamic>> _notifications = [];
  NotificationFilter _filter = NotificationFilter.all;
  final Set<String> _selectedIds = {};
  bool _isSelectionMode = false;

  /// Locally persisted FCM/local notifications merged into the server list.
  final NotificationService _localInbox = NotificationService();

  String _idOf(Map<String, dynamic> n) => '${n['id'] ?? ''}';

  DateTime _createdAtOf(Map<String, dynamic> n) =>
      DateTime.tryParse(n['created_at']?.toString() ?? '') ??
      DateTime.fromMillisecondsSinceEpoch(0);

  /// Local inbox rows shaped like server notification rows so the existing
  /// list/filter/deep-link code keeps working unchanged.
  List<Map<String, dynamic>> _localRows() {
    return _localInbox.notifications.map((n) {
      final data = n['data'];
      final payload = data is Map
          ? Map<String, dynamic>.from(data)
          : <String, dynamic>{};
      return <String, dynamic>{
        ...payload,
        'id': n['id'],
        'title': n['title'],
        'body': n['body'],
        'message': n['body'],
        'type': n['type'],
        'is_read': n['is_read'] == true,
        'created_at': n['created_at'],
      };
    }).toList();
  }

  @override
  void initState() {
    super.initState();
    _fetchNotifications();
  }

  Future<void> _fetchNotifications() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final api = ref.read(apiServiceProvider);
      final response = await api.get('/user/notifications');
      final data = response['data'];
      if (!mounted) return;
      setState(() {
        final rawList = data is List
            ? data
            : data is Map
                ? (data['notifications'] as List<dynamic>? ?? [])
                : const [];
        final serverRows = rawList.map((e) {
          final row = Map<String, dynamic>.from(e as Map);
          // template_data (JSON payload) may carry action_url/entity ids
          // the producers wrote — merge without overriding core fields.
          final td = row['template_data'];
          if (td is String && td.isNotEmpty) {
            try {
              final decoded = jsonDecode(td);
              if (decoded is Map<String, dynamic>) {
                for (final entry in decoded.entries) {
                  row.putIfAbsent(entry.key, () => entry.value);
                }
              }
            } catch (_) {
              // Malformed payload: ignore, core fields still render.
            }
          }
          return row;
        }).toList();

        // Merge locally persisted FCM items, deduped by id (server wins).
        final serverIds = serverRows.map(_idOf).toSet();
        final localRows = _localRows()
            .where((row) => !serverIds.contains(_idOf(row)))
            .toList();

        _notifications = [...localRows, ...serverRows]
          ..sort((a, b) => _createdAtOf(b).compareTo(_createdAtOf(a)));
        _isLoading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString();
        _isLoading = false;
      });
    }
  }

  List<Map<String, dynamic>> get _filteredNotifications {
    switch (_filter) {
      case NotificationFilter.unread:
        return _notifications.where((n) => !_isReadVal(n['is_read'])).toList();
      case NotificationFilter.read:
        return _notifications.where((n) => _isReadVal(n['is_read'])).toList();
      case NotificationFilter.all:
        return _notifications;
    }
  }

  int get _unreadCount =>
      _notifications.where((n) => !_isReadVal(n['is_read'])).length;

  /// Tap behavior: mark read, then navigate by type — mirroring the FCM
  /// push handler's switch (kept page-local to avoid coupling to the
  /// service's navigator-key flow). Entity id comes from related_id /
  /// template_data / action_url, NEVER the notification row id.
  /// action_url from producers is a web path; only allowlisted mappings
  /// are followed, everything else stays (mark-read only).
  void _handleNotificationTap(Map<String, dynamic> n) {
    final id = _idOf(n);
    if (id.isNotEmpty && !_isReadVal(n['is_read'])) {
      _markAsRead(id);
    }
    final type = (n['type'] ?? '').toString();
    final entityId = (n['related_id'] ?? n['entity_id'] ?? n['property_id'] ?? '').toString();
    final route = _resolveNotificationRoute(type, entityId, n);
    if (route != null && route != '/notifications-center' && mounted) {
      context.push(route);
    }
  }

  String? _resolveNotificationRoute(
      String type, String entityId, Map<String, dynamic> n) {
    switch (type) {
      case 'booking':
      case 'booking_approved':
      case 'booking_confirmation':
      case 'booking_confirmed':
      case 'booking_payment':
        return '/my-bookings';
      case 'commission':
      case 'commission_earned':
      case 'commission_credit':
        return '/associate/commission';
      case 'lead':
      case 'lead_assigned':
      case 'lead_assignment':
      case 'lead_update':
        return '/agent/leads';
      case 'payment':
      case 'payment_received':
      case 'payment_success':
      case 'payment_update':
        return '/payment-history';
      case 'emi':
      case 'emi_due':
      case 'emi_overdue':
      case 'emi_reminder':
        return '/emi-schedule';
      case 'new_plot_available':
        return '/properties';
      case 'rank_upgraded':
      case 'rank_promotion':
        return '/associate/dashboard';
      case 'property':
      case 'price_drop':
      case 'property_alert':
        return entityId.isNotEmpty ? '/property-detail/$entityId' : '/properties';
      case 'kyc':
      case 'kyc_update':
      case 'kyc_approved':
      case 'kyc_rejected':
        return '/kyc-status';
      case 'payout':
      case 'payout_processed':
      case 'payout_initiated':
      case 'payout_completed':
        return '/associate/payout';
      case 'team':
      case 'team_update':
      case 'team_member_added':
        return '/associate/team';
      case 'document':
      case 'document_verified':
      case 'document_ready':
      case 'document_signed':
        return '/documents';
      case 'support':
      case 'ticket':
      case 'ticket_update':
        return '/support-tickets';
      case 'welcome':
      case 'registration_welcome':
        return '/welcome';
      case 'security_alert':
        return '/settings';
      default:
        // Validated action_url only (deep-link parser accepts
        // apsdreamhome:// and trusted https hosts), plus a small
        // allowlist for producer web paths. Never push raw strings.
        final actionUrl = (n['action_url']?.toString() ?? '').trim();
        if (actionUrl.isEmpty) return null;
        final mapped = DeepLinkService.parseRoute(actionUrl);
        if (mapped != null) return mapped;
        final trailing = RegExp(r'/(\d+)$').firstMatch(actionUrl)?.group(1);
        if (actionUrl.contains('/bookings/') || actionUrl.contains('/booking/')) {
          return '/my-bookings';
        }
        if (actionUrl.contains('/properties/') && trailing != null) {
          return '/property-detail/$trailing';
        }
        if (actionUrl.contains('/leads/')) return '/agent/leads';
        if (actionUrl.contains('/emi-schedule')) return '/emi-schedule';
        return null;
    }
  }

  Future<void> _markAsRead(String id) async {
    // Local FCM items have no server row - persist the read state locally.
    if (_localInbox.containsNotification(id)) {
      await _localInbox.markAsRead(id);
      if (!mounted) return;
      setState(() {
        final idx = _notifications.indexWhere((n) => _idOf(n) == id);
        if (idx != -1) {
          _notifications[idx]['is_read'] = true;
        }
      });
      return;
    }
    try {
      final api = ref.read(apiServiceProvider);
      await api.post('/user/notifications/$id/read');
      setState(() {
        final idx = _notifications.indexWhere((n) => _idOf(n) == id);
        if (idx != -1) {
          _notifications[idx]['is_read'] = true;
        }
      });
    } catch (_) {}
  }

  Future<void> _markAllAsRead() async {
    final serverRows = _notifications
        .where((n) => !_localInbox.containsNotification(_idOf(n)))
        .map((n) => Map<String, dynamic>.from(n))
        .toList();
    await _localInbox.markAllAsRead();
    setState(() {
      for (var n in _notifications) {
        n['is_read'] = true;
      }
    });
    try {
      final api = ref.read(apiServiceProvider);
      await api.post('/user/notifications/read');
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(AppLocalizations.of(context).allMarkedRead)),
      );
    } catch (_) {
      // Server failed: keep local items read, restore server read state.
      if (!mounted) return;
      setState(() {
        for (final old in serverRows) {
          final idx = _notifications.indexWhere((n) => _idOf(n) == _idOf(old));
          if (idx != -1) {
            _notifications[idx]['is_read'] = old['is_read'];
          }
        }
      });
    }
  }

  Future<void> _deleteNotification(String id) async {
    if (_localInbox.containsNotification(id)) {
      await _localInbox.remove(id);
      setState(() {
        _notifications.removeWhere((n) => _idOf(n) == id);
        _selectedIds.remove(id);
      });
      return;
    }
    try {
      final api = ref.read(apiServiceProvider);
      await api.delete('/user/notifications/$id');
      setState(() {
        _notifications.removeWhere((n) => _idOf(n) == id);
        _selectedIds.remove(id);
      });
    } catch (_) {}
  }

  Future<void> _deleteSelected() async {
    if (_selectedIds.isEmpty) return;
    final deleted = <String>{};
    for (final id in _selectedIds.toList()) {
      if (_localInbox.containsNotification(id)) {
        await _localInbox.remove(id);
        deleted.add(id);
      } else {
        try {
          final api = ref.read(apiServiceProvider);
          await api.delete('/user/notifications/$id');
          deleted.add(id);
        } catch (_) {
          // Keep the row when the server delete failed.
        }
      }
    }
    if (!mounted) return;
    setState(() {
      _notifications.removeWhere((n) => deleted.contains(_idOf(n)));
      _selectedIds.clear();
      _isSelectionMode = false;
    });
  }

  void _toggleSelection(String id) {
    setState(() {
      if (_selectedIds.contains(id)) {
        _selectedIds.remove(id);
        if (_selectedIds.isEmpty) {
          _isSelectionMode = false;
        }
      } else {
        _selectedIds.add(id);
        _isSelectionMode = true;
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surfaceColor,
      appBar: AppBar(
        title: _isSelectionMode
            ? Text(
                AppLocalizations.of(context).selectedCount(_selectedIds.length),
              )
            : Text(AppLocalizations.of(context).notificationsTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        leading: _isSelectionMode
            ? IconButton(
                tooltip: AppLocalizations.of(context).closeSelectionLabel,
                icon: const Icon(Icons.close_rounded, size: 22),
                onPressed: () {
                  setState(() {
                    _selectedIds.clear();
                    _isSelectionMode = false;
                  });
                },
              )
            : IconButton(
                tooltip: AppLocalizations.of(context).backLabel,
                icon: const Icon(Icons.arrow_back_ios_new, size: 20),
                onPressed: () => context.pop(),
              ),
        actions: [
          if (_isSelectionMode)
            IconButton(
              tooltip: AppLocalizations.of(context).deleteSelectedLabel,
              icon: const Icon(Icons.delete_rounded, size: 22),
              onPressed: _deleteSelected,
            )
          else ...[
            if (_unreadCount > 0)
              TextButton(
                onPressed: _markAllAsRead,
                child: Text(
                  AppLocalizations.of(context).readAll,
                  style: const TextStyle(color: Colors.white, fontSize: 13),
                ),
              ),
            IconButton(
              tooltip: AppLocalizations.of(context).refreshLabel,
              icon: const Icon(Icons.refresh_rounded, size: 22),
              onPressed: _fetchNotifications,
            ),
          ],
        ],
      ),
      body: Column(
        children: [
          _buildFilterBar(),
          Expanded(
            child: _isLoading
                ? const Center(
                    child: CircularProgressIndicator(
                      color: AppTheme.primaryColor,
                    ),
                  )
                : _error != null
                ? _buildErrorState()
                : _filteredNotifications.isEmpty
                ? _buildEmptyState()
                : RefreshIndicator(
                    onRefresh: _fetchNotifications,
                    color: AppTheme.primaryColor,
                    child: ListView.builder(
                      padding: const EdgeInsets.symmetric(vertical: 8),
                      itemCount: _filteredNotifications.length,
                      itemBuilder: (context, index) {
                        final notification = _filteredNotifications[index];
                        final id = _idOf(notification);
                        final isRead = _isReadVal(notification['is_read']);
                        final isSelected = _selectedIds.contains(id);
                        return _buildNotificationCard(
                          notification: notification,
                          isRead: isRead,
                          isSelected: isSelected,
                          onTap: () {
                            if (_isSelectionMode) {
                              _toggleSelection(id);
                            } else {
                              _handleNotificationTap(notification);
                            }
                          },
                          onLongPress: () {
                            _toggleSelection(id);
                          },
                          onDelete: () {
                            _deleteNotification(id);
                          },
                        );
                      },
                    ),
                  ),
          ),
        ],
      ),
    );
  }

  Widget _buildFilterBar() {
    final l10n = AppLocalizations.of(context);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
      color: Colors.white,
      child: Row(
        children: [
          _buildFilterChip(
            label: l10n.filterAll,
            count: _notifications.length,
            filter: NotificationFilter.all,
          ),
          const SizedBox(width: 8),
          _buildFilterChip(
            label: l10n.filterUnread,
            count: _unreadCount,
            filter: NotificationFilter.unread,
          ),
          const SizedBox(width: 8),
          _buildFilterChip(
            label: l10n.filterRead,
            count: _notifications.length - _unreadCount,
            filter: NotificationFilter.read,
          ),
        ],
      ),
    );
  }

  Widget _buildFilterChip({
    required String label,
    required int count,
    required NotificationFilter filter,
  }) {
    final isActive = _filter == filter;
    return GestureDetector(
      onTap: () {
        setState(() {
          _filter = filter;
        });
      },
      child: Container(
        constraints: const BoxConstraints(minHeight: 48),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
        decoration: BoxDecoration(
          color: isActive
              ? AppTheme.primaryColor.withValues(alpha: 0.1)
              : AppTheme.surfaceColor,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(
            color: isActive
                ? AppTheme.primaryColor.withValues(alpha: 0.3)
                : Colors.grey.shade200,
            width: 1,
          ),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              label,
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w500,
                color: isActive ? AppTheme.primaryColor : Colors.grey.shade600,
              ),
            ),
            if (count > 0) ...[
              const SizedBox(width: 6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(
                  color: isActive
                      ? AppTheme.primaryColor
                      : Colors.grey.shade300,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  count.toString(),
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.w600,
                    color: isActive ? Colors.white : Colors.grey.shade600,
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildNotificationCard({
    required Map<String, dynamic> notification,
    required bool isRead,
    required bool isSelected,
    required VoidCallback onTap,
    required VoidCallback onLongPress,
    required VoidCallback onDelete,
  }) {
    final title = notification['title']?.toString() ?? '';
    final body =
        notification['body']?.toString() ??
        notification['message']?.toString() ??
        '';
    final type = notification['type']?.toString() ?? '';
    final createdAt = notification['created_at']?.toString() ?? '';

    final icon = _getNotificationIcon(type);
    final iconColor = _getNotificationColor(type);
    final relativeTime = _formatRelativeTime(createdAt);

    return Dismissible(
      key: ValueKey(notification['id']),
      direction: DismissDirection.endToStart,
      onDismissed: (_) => onDelete(),
      background: Container(
        alignment: Alignment.centerRight,
        margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
        padding: const EdgeInsets.only(right: 20),
        decoration: BoxDecoration(
          color: AppTheme.errorColor,
          borderRadius: BorderRadius.circular(12),
        ),
        child: const Icon(Icons.delete_rounded, color: Colors.white, size: 24),
      ),
      child: GestureDetector(
        onTap: onTap,
        onLongPress: onLongPress,
        child: Container(
          margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: isSelected
                ? AppTheme.primaryColor.withValues(alpha: 0.06)
                : Colors.white,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(
              color: isSelected
                  ? AppTheme.primaryColor.withValues(alpha: 0.3)
                  : isRead
                  ? Colors.transparent
                  : AppTheme.primaryColor.withValues(alpha: 0.1),
              width: isSelected ? 1.5 : 1,
            ),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.03),
                blurRadius: 6,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (_isSelectionMode)
                Padding(
                  padding: const EdgeInsets.only(right: 12, top: 2),
                  child: Icon(
                    isSelected
                        ? Icons.check_circle_rounded
                        : Icons.circle_outlined,
                    size: 22,
                    color: isSelected
                        ? AppTheme.primaryColor
                        : Colors.grey.shade400,
                  ),
                ),
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: iconColor.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(icon, color: iconColor, size: 22),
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
                            title,
                            style: TextStyle(
                              fontWeight: isRead
                                  ? FontWeight.w500
                                  : FontWeight.w600,
                              fontSize: 14,
                              color: AppTheme.textPrimaryLight,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        if (!isRead)
                          Container(
                            width: 8,
                            height: 8,
                            margin: const EdgeInsets.only(left: 8),
                            decoration: const BoxDecoration(
                              color: AppTheme.primaryColor,
                              shape: BoxShape.circle,
                            ),
                          ),
                      ],
                    ),
                    if (body.isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Text(
                        body,
                        style: TextStyle(
                          fontSize: 13,
                          color: Colors.grey.shade500,
                          height: 1.4,
                        ),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Icon(
                          Icons.access_time_rounded,
                          size: 12,
                          color: Colors.grey.shade400,
                        ),
                        const SizedBox(width: 4),
                        Text(
                          relativeTime,
                          style: TextStyle(
                            fontSize: 11,
                            color: Colors.grey.shade400,
                          ),
                        ),
                        if (type.isNotEmpty) ...[
                          const SizedBox(width: 10),
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 6,
                              vertical: 2,
                            ),
                            decoration: BoxDecoration(
                              color: iconColor.withValues(alpha: 0.08),
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Text(
                              type[0].toUpperCase() + type.substring(1),
                              style: TextStyle(
                                fontSize: 10,
                                fontWeight: FontWeight.w500,
                                color: iconColor,
                              ),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    final l10n = AppLocalizations.of(context);
    String message;
    String subMessage;
    switch (_filter) {
      case NotificationFilter.unread:
        message = l10n.noUnreadNotifications;
        subMessage = l10n.allCaughtUp;
        break;
      case NotificationFilter.read:
        message = l10n.noReadNotifications;
        subMessage = l10n.readWillAppearHere;
        break;
      case NotificationFilter.all:
        message = l10n.noNotifications;
        subMessage = l10n.notificationsHint;
        break;
    }
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(40),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 100,
              height: 100,
              decoration: BoxDecoration(
                color: AppTheme.primaryColor.withValues(alpha: 0.06),
                shape: BoxShape.circle,
              ),
              child: Icon(
                _filter == NotificationFilter.unread
                    ? Icons.notifications_none_rounded
                    : Icons.notifications_off_outlined,
                size: 48,
                color: AppTheme.primaryColor.withValues(alpha: 0.3),
              ),
            ),
            const SizedBox(height: 24),
            Text(
              message,
              style: const TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w600,
                color: AppTheme.textPrimaryLight,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              subMessage,
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 14, color: Colors.grey.shade500),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildErrorState() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(40),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 100,
              height: 100,
              decoration: BoxDecoration(
                color: AppTheme.errorColor.withValues(alpha: 0.08),
                shape: BoxShape.circle,
              ),
              child: Icon(
                Icons.wifi_off_rounded,
                size: 48,
                color: AppTheme.errorColor.withValues(alpha: 0.5),
              ),
            ),
            const SizedBox(height: 24),
            Text(
              AppLocalizations.of(context).somethingWentWrong,
              style: const TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w600,
                color: AppTheme.textPrimaryLight,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              AppLocalizations.of(context).couldNotLoadTryAgain,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 14,
                color: Colors.grey.shade500,
                height: 1.5,
              ),
            ),
            const SizedBox(height: 24),
            ElevatedButton.icon(
              onPressed: _fetchNotifications,
              icon: const Icon(Icons.refresh_rounded, size: 18),
              label: Text(AppLocalizations.of(context).retry),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(
                  horizontal: 24,
                  vertical: 12,
                ),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  static IconData _getNotificationIcon(String type) =>
      styleForType(type).icon;

  static Color _getNotificationColor(String type) =>
      styleForType(type).color;

  String _formatRelativeTime(String dateStr) {
    if (dateStr.isEmpty) return '';
    final l10n = AppLocalizations.of(context);
    try {
      final date = DateTime.parse(dateStr);
      final now = DateTime.now();
      final diff = now.difference(date);
      if (diff.inSeconds < 60) return l10n.justNow;
      if (diff.inMinutes < 60) return l10n.minutesAgo(diff.inMinutes);
      if (diff.inHours < 24) return l10n.hoursAgo(diff.inHours);
      if (diff.inDays < 7) return '${diff.inDays}d';
      if (diff.inDays < 30) return '${(diff.inDays / 7).floor()}w';
      return '${(diff.inDays / 30).floor()}mo';
    } catch (_) {
      return dateStr;
    }
  }
}
