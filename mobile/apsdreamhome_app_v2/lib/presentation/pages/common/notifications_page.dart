import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_riverpod/legacy.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/providers/auth_provider.dart';
import '../../../core/services/api_service.dart';
import '../../../core/services/deep_link_service.dart';
import '../../../core/services/notification_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/notification_category.dart';
import '../../../data/repositories/kyc_repository_provider.dart';

// ---------------------------------------------------------------------------
// Notification model
// ---------------------------------------------------------------------------

class AppNotification {
  final String id;
  final String title;
  final String body;
  final String type;
  final bool isRead;
  final DateTime createdAt;
  final String? referenceId;
  final String? actionUrl;

  const AppNotification({
    required this.id,
    required this.title,
    required this.body,
    required this.type,
    required this.isRead,
    required this.createdAt,
    this.referenceId,
    this.actionUrl,
  });

  factory AppNotification.fromJson(Map<String, dynamic> raw) {
    // Merge template_data payload (producers store action_url/entity ids
    // there) without overriding core fields. Backend sends `message`
    // (not `body`) and `related_id` (not `reference_id`).
    final json = Map<String, dynamic>.from(raw);
    final td = json['template_data'];
    if (td is String && td.isNotEmpty) {
      try {
        final decoded = jsonDecode(td);
        if (decoded is Map<String, dynamic>) {
          for (final e in decoded.entries) {
            json.putIfAbsent(e.key, () => e.value);
          }
        }
      } catch (_) {}
    }
    return AppNotification(
      id: json['id']?.toString() ?? '',
      title: json['title']?.toString() ?? '',
      body: json['body']?.toString() ?? json['message']?.toString() ?? '',
      type: json['type']?.toString() ?? 'system',
      isRead: json['is_read'] == true || json['is_read'] == 1 || json['is_read'] == '1',
      createdAt:
          DateTime.tryParse(json['created_at']?.toString() ?? '') ??
          DateTime.now(),
      referenceId: (json['reference_id'] ?? json['related_id'])?.toString(),
      actionUrl: json['action_url']?.toString(),
    );
  }

  AppNotification copyWith({bool? isRead}) {
    return AppNotification(
      id: id,
      title: title,
      body: body,
      type: type,
      isRead: isRead ?? this.isRead,
      createdAt: createdAt,
      referenceId: referenceId,
      actionUrl: actionUrl,
    );
  }
}

// ---------------------------------------------------------------------------
// Notification filter enum
// ---------------------------------------------------------------------------

enum NotificationFilter {
  all,
  unread,
  booking,
  payment,
  system;

  String label(AppLocalizations l10n) {
    switch (this) {
      case NotificationFilter.all:
        return l10n.filterAll;
      case NotificationFilter.unread:
        return l10n.filterUnread;
      case NotificationFilter.booking:
        return l10n.filterBookings;
      case NotificationFilter.payment:
        return l10n.filterPayments;
      case NotificationFilter.system:
        return l10n.filterSystem;
    }
  }
}

// ---------------------------------------------------------------------------
// State
// ---------------------------------------------------------------------------

class NotificationsState {
  final List<AppNotification> notifications;
  final bool isLoading;
  final String? error;
  final NotificationFilter filter;

  const NotificationsState({
    this.notifications = const [],
    this.isLoading = false,
    this.error,
    this.filter = NotificationFilter.all,
  });

  NotificationsState copyWith({
    List<AppNotification>? notifications,
    bool? isLoading,
    String? error,
    NotificationFilter? filter,
    bool clearError = false,
  }) {
    return NotificationsState(
      notifications: notifications ?? this.notifications,
      isLoading: isLoading ?? this.isLoading,
      error: clearError ? null : (error ?? this.error),
      filter: filter ?? this.filter,
    );
  }

  List<AppNotification> get filteredNotifications {
    switch (filter) {
      case NotificationFilter.all:
        return notifications;
      case NotificationFilter.unread:
        return notifications.where((n) => !n.isRead).toList();
      case NotificationFilter.booking:
        return notifications
            .where(
              (n) =>
                  categoryForType(n.type) == NotificationCategory.booking,
            )
            .toList();
      case NotificationFilter.payment:
        return notifications
            .where(
              (n) =>
                  categoryForType(n.type) == NotificationCategory.payment,
            )
            .toList();
      case NotificationFilter.system:
        return notifications
            .where(
              (n) => categoryForType(n.type) == NotificationCategory.system,
            )
            .toList();
    }
  }

  int get unreadCount => notifications.where((n) => !n.isRead).length;
}

// ---------------------------------------------------------------------------
// Notifier
// ---------------------------------------------------------------------------

class NotificationsNotifier extends StateNotifier<NotificationsState> {
  final Ref _ref;
  Timer? _pollTimer;

  /// Locally persisted FCM/local notifications merged into the server list.
  final NotificationService _localInbox = NotificationService();
  final Set<String> _localIds = {};

  NotificationsNotifier(this._ref) : super(const NotificationsState()) {
    final user = _ref.read(authProvider);
    if (user != null) {
      fetchNotifications();
    }
  }

  ApiService get _api => _ref.read(apiServiceProvider);

  // ---- Fetch ---------------------------------------------------------------

  Future<void> fetchNotifications() async {
    state = state.copyWith(isLoading: true, clearError: true);
    try {
      final response = await _api.request(
        method: 'GET',
        endpoint: '/user/notifications',
      );

      final dynamic data = response['data'];
      final List<dynamic> items;
      if (data is List) {
        items = data;
      } else if (data is Map<String, dynamic> &&
          data['notifications'] is List) {
        items = data['notifications'] as List<dynamic>;
      } else {
        items = <dynamic>[];
      }

      final notifications = items
          .map((json) => AppNotification.fromJson(json as Map<String, dynamic>))
          .toList();

      // Sort newest first
      notifications.sort((a, b) => b.createdAt.compareTo(a.createdAt));

      state = state.copyWith(
        notifications: _mergeWithLocalInbox(notifications),
        isLoading: false,
      );
    } catch (e) {
      state = state.copyWith(isLoading: false, error: e.toString());
    }
  }

  /// Merge locally persisted FCM items with server items, deduped by id.
  /// Server rows win when an id exists in both.
  List<AppNotification> _mergeWithLocalInbox(
    List<AppNotification> serverNotifications,
  ) {
    final byId = <String, AppNotification>{
      for (final n in serverNotifications) n.id: n,
    };
    _localIds.clear();
    for (final raw in _localInbox.notifications) {
      final local = _localFromMap(raw);
      if (local.id.isEmpty) continue;
      _localIds.add(local.id);
      byId.putIfAbsent(local.id, () => local);
    }
    final merged = byId.values.toList()
      ..sort((a, b) => b.createdAt.compareTo(a.createdAt));
    return merged;
  }

  AppNotification _localFromMap(Map<String, dynamic> raw) {
    final data = raw['data'];
    final payload = data is Map
        ? Map<String, dynamic>.from(data)
        : <String, dynamic>{};
    return AppNotification(
      id: raw['id']?.toString() ?? '',
      title: raw['title']?.toString() ?? '',
      body: raw['body']?.toString() ?? '',
      type: raw['type']?.toString() ?? 'system',
      isRead: raw['is_read'] == true,
      createdAt:
          DateTime.tryParse(raw['created_at']?.toString() ?? '') ??
          DateTime.now(),
      referenceId: (payload['id'] ?? payload['entity_id'])?.toString(),
      actionUrl: payload['action_url']?.toString(),
    );
  }

  // ---- Mark single read ----------------------------------------------------

  Future<void> markAsRead(String id) async {
    // Optimistic update
    state = state.copyWith(
      notifications: state.notifications.map((n) {
        if (n.id == id) return n.copyWith(isRead: true);
        return n;
      }).toList(),
    );

    // Local FCM items have no server row - persist the read state locally.
    if (_localIds.contains(id)) {
      await _localInbox.markAsRead(id);
      return;
    }

    try {
      await _api.post('/user/notifications/$id/read');
    } catch (_) {
      // Revert on failure
      state = state.copyWith(
        notifications: state.notifications.map((n) {
          if (n.id == id) return n.copyWith(isRead: false);
          return n;
        }).toList(),
      );
    }
  }

  // ---- Mark all read -------------------------------------------------------

  Future<void> markAllAsRead() async {
    final previous = state.notifications;
    state = state.copyWith(
      notifications: state.notifications
          .map((n) => n.copyWith(isRead: true))
          .toList(),
    );

    await _localInbox.markAllAsRead();

    try {
      await _api.request(method: 'POST', endpoint: '/user/notifications/read');
    } catch (_) {
      // Server failed: restore server items, keep local items read.
      state = state.copyWith(
        notifications: previous
            .map(
              (n) => _localIds.contains(n.id) ? n.copyWith(isRead: true) : n,
            )
            .toList(),
      );
    }
  }

  // ---- Filter --------------------------------------------------------------

  void setFilter(NotificationFilter filter) {
    state = state.copyWith(filter: filter);
  }

  // ---- Navigation ----------------------------------------------------------

  void navigateToNotification(
    BuildContext context,
    AppNotification notification,
  ) {
    // Mark as read
    if (!notification.isRead) {
      markAsRead(notification.id);
    }

    // Navigate by type — mirrors the push handler's switch (incl.
    // producer type aliases). Booking deep-link only when the reference
    // is a numeric booking id (route builder otherwise falls back to
    // booking 1 silently).
    final refId = notification.referenceId;
    final refIsBookingId =
        refId != null && int.tryParse(refId) != null;
    switch (notification.type.toLowerCase()) {
      case 'booking':
      case 'booking_approved':
      case 'booking_confirmed':
      case 'booking_payment':
      case 'booking_confirmation':
        context.push(refIsBookingId ? '/customer-journey/$refId' : '/my-bookings');
        break;
      case 'commission':
      case 'commission_earned':
      case 'commission_credit':
        context.push('/associate/commission');
        break;
      case 'lead':
      case 'lead_assigned':
      case 'lead_assignment':
      case 'lead_update':
        context.push('/agent/leads');
        break;
      case 'payment':
      case 'payment_received':
      case 'payment_success':
      case 'payment_update':
        context.push('/payment-history');
        break;
      case 'emi':
      case 'emi_due':
      case 'emi_overdue':
      case 'emi_reminder':
        context.push('/emi-schedule');
        break;
      case 'new_plot_available':
        context.push('/properties');
        break;
      case 'rank_upgraded':
      case 'rank_promotion':
        context.push('/associate/dashboard');
        break;
      case 'property':
      case 'price_drop':
      case 'property_alert':
        context.push(
            (refId != null && refId.isNotEmpty) ? '/property-detail/$refId' : '/properties');
        break;
      case 'kyc':
      case 'kyc_update':
      case 'kyc_approved':
      case 'kyc_rejected':
        context.push('/kyc-status');
        break;
      case 'payout':
      case 'payout_processed':
      case 'payout_initiated':
      case 'payout_completed':
        context.push('/associate/payout');
        break;
      case 'document':
      case 'document_verified':
      case 'document_ready':
      case 'document_signed':
        context.push('/documents');
        break;
      case 'support':
      case 'ticket':
      case 'ticket_update':
        context.push('/support-tickets');
        break;
      case 'welcome':
      case 'registration_welcome':
        context.push('/welcome');
        break;
      case 'security_alert':
        context.push('/settings');
        break;
      case 'alert':
        context.push('/notifications-center');
        break;
      case 'system':
        // Stay on notifications page for system messages
        break;
      default:
        final mapped = notification.actionUrl != null &&
                notification.actionUrl!.isNotEmpty
            ? DeepLinkService.parseRoute(notification.actionUrl!)
            : null;
        if (mapped != null) {
          context.push(mapped);
        } else if (notification.actionUrl != null &&
            notification.actionUrl!.startsWith('/')) {
          // Server-generated bare app routes (e.g. /change-sponsor,
          // /associate/my-team from sponsor notifications) — DeepLinkService
          // only parses external apsdreamhome:// / https links, so in-app
          // paths must be pushed directly or the tap silently does nothing.
          context.push(notification.actionUrl!);
        }
        break;
    }
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    super.dispose();
  }
}

// ---------------------------------------------------------------------------
// Providers
// ---------------------------------------------------------------------------

final notificationsProvider =
    StateNotifierProvider<NotificationsNotifier, NotificationsState>((ref) {
      return NotificationsNotifier(ref);
    });

// ---------------------------------------------------------------------------
// Time-ago helper
// ---------------------------------------------------------------------------

String _timeAgo(AppLocalizations l10n, DateTime dateTime) {
  final now = DateTime.now();
  final diff = now.difference(dateTime);

  if (diff.isNegative) return l10n.justNow;
  if (diff.inSeconds < 60) return l10n.justNow;
  if (diff.inMinutes < 60) {
    return l10n.minutesAgo(diff.inMinutes);
  }
  if (diff.inHours < 24) {
    return l10n.hoursAgo(diff.inHours);
  }
  if (diff.inHours < 48) return l10n.yesterday;
  if (diff.inDays < 7) {
    return DateFormat('EEEE').format(dateTime);
  }
  return DateFormat('dd MMM yyyy').format(dateTime);
}

// ---------------------------------------------------------------------------
// Notification type helpers (shared mapping lives in core/utils)
// ---------------------------------------------------------------------------

IconData _iconForType(String type) => styleForType(type).icon;

Color _colorForType(String type) => styleForType(type).color;

// ---------------------------------------------------------------------------
// Page
// ---------------------------------------------------------------------------

class NotificationsPage extends ConsumerStatefulWidget {
  const NotificationsPage({super.key});

  @override
  ConsumerState<NotificationsPage> createState() => _NotificationsPageState();
}

class _NotificationsPageState extends ConsumerState<NotificationsPage> {
  @override
  Widget build(BuildContext context) {
    final state = ref.watch(notificationsProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).notificationsTitle),
        actions: [
          if (state.unreadCount > 0)
            TextButton(
              onPressed: () {
                ref.read(notificationsProvider.notifier).markAllAsRead();
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(AppLocalizations.of(context).allMarkedRead),
                    duration: const Duration(seconds: 2),
                  ),
                );
              },
              child: Text(
                AppLocalizations.of(context).markAllRead,
                style: TextStyle(
                  color: Colors.white.withValues(alpha: 0.9),
                  fontWeight: FontWeight.w600,
                  fontSize: 13,
                ),
              ),
            ),
        ],
      ),
      body: Column(
        children: [
          // ---- Filter chips ------------------------------------------------
          _buildFilterChips(state),

          // ---- Body --------------------------------------------------------
          Expanded(child: _buildBody(state)),
        ],
      ),
    );
  }

  // ---- Filter chips --------------------------------------------------------

  Widget _buildFilterChips(NotificationsState state) {
    final l10n = AppLocalizations.of(context);
    return Container(
      height: 56,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: NotificationFilter.values.length,
        separatorBuilder: (_, _) => const SizedBox(width: 8),
        itemBuilder: (context, index) {
          final filter = NotificationFilter.values[index];
          final isSelected = state.filter == filter;

          // Badge count for unread filter
          int? badgeCount;
          if (filter == NotificationFilter.unread) {
            badgeCount = state.unreadCount;
          }

          return ChoiceChip(
            label: badgeCount != null && badgeCount > 0
                ? Text('${filter.label(l10n)} ($badgeCount)')
                : Text(filter.label(l10n)),
            selected: isSelected,
            selectedColor: AppTheme.primaryColor.withValues(alpha: 0.15),
            labelStyle: TextStyle(
              color: isSelected ? AppTheme.primaryColor : Colors.grey.shade700,
              fontWeight: isSelected ? FontWeight.w600 : FontWeight.w400,
              fontSize: 13,
            ),
            side: BorderSide(
              color: isSelected
                  ? AppTheme.primaryColor.withValues(alpha: 0.5)
                  : Colors.grey.shade300,
            ),
            onSelected: (_) {
              ref.read(notificationsProvider.notifier).setFilter(filter);
            },
          );
        },
      ),
    );
  }

  // ---- Body ----------------------------------------------------------------

  Widget _buildBody(NotificationsState state) {
    if (state.isLoading && state.notifications.isEmpty) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.primaryColor),
      );
    }

    if (state.error != null && state.notifications.isEmpty) {
      return _buildErrorState(state.error!);
    }

    final filtered = state.filteredNotifications;

    if (filtered.isEmpty) {
      return _buildEmptyState(state.filter);
    }

    return RefreshIndicator(
      onRefresh: () =>
          ref.read(notificationsProvider.notifier).fetchNotifications(),
      color: AppTheme.primaryColor,
      child: ListView.separated(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.only(bottom: 24),
        itemCount: filtered.length,
        separatorBuilder: (_, _) =>
            Divider(height: 1, indent: 72, color: Colors.grey.shade200),
        itemBuilder: (context, index) {
          final notification = filtered[index];
          return _NotificationTile(
            notification: notification,
            onTap: () {
              ref
                  .read(notificationsProvider.notifier)
                  .navigateToNotification(context, notification);
            },
          );
        },
      ),
    );
  }

  // ---- Empty state ---------------------------------------------------------

  Widget _buildEmptyState(NotificationFilter filter) {
    final isUnreadFilter = filter == NotificationFilter.unread;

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
                color: AppTheme.primaryColor.withValues(alpha: 0.08),
                shape: BoxShape.circle,
              ),
              child: Icon(
                isUnreadFilter
                    ? Icons.mark_email_read_rounded
                    : Icons.notifications_none_rounded,
                size: 48,
                color: AppTheme.primaryColor.withValues(alpha: 0.4),
              ),
            ),
            const SizedBox(height: 24),
            Text(
              isUnreadFilter
                  ? AppLocalizations.of(context).allCaughtUp
                  : AppLocalizations.of(context).noNotifications,
              style: const TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w600,
                color: AppTheme.textPrimaryLight,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              isUnreadFilter
                  ? AppLocalizations.of(context).allReadHint
                  : AppLocalizations.of(context).notificationsHint,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 14,
                color: Colors.grey.shade500,
                height: 1.5,
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ---- Error state ---------------------------------------------------------

  Widget _buildErrorState(String error) {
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
              AppLocalizations.of(context).couldNotLoadNotifications,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 14,
                color: Colors.grey.shade500,
                height: 1.5,
              ),
            ),
            const SizedBox(height: 6),
            Text(
              error,
              textAlign: TextAlign.center,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 11,
                color: Colors.grey.shade400,
                height: 1.3,
              ),
            ),
            const SizedBox(height: 24),
            ElevatedButton.icon(
              onPressed: () {
                ref.read(notificationsProvider.notifier).fetchNotifications();
              },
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
}

// ---------------------------------------------------------------------------
// Notification tile (separated for performance)
// ---------------------------------------------------------------------------

class _NotificationTile extends StatelessWidget {
  final AppNotification notification;
  final VoidCallback onTap;

  const _NotificationTile({required this.notification, required this.onTap});

  @override
  Widget build(BuildContext context) {
    final color = _colorForType(notification.type);
    final icon = _iconForType(notification.type);
    final unread = !notification.isRead;

    return Material(
      color: unread ? Colors.grey.shade50 : Colors.transparent,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // ---- Leading icon -------------------------------------------
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.12),
                  shape: BoxShape.circle,
                ),
                child: Icon(icon, color: color, size: 22),
              ),
              const SizedBox(width: 12),

              // ---- Title + body -------------------------------------------
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      notification.title,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: unread ? FontWeight.w600 : FontWeight.w500,
                        color: AppTheme.textPrimaryLight,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      notification.body,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 13,
                        color: Colors.grey.shade600,
                        height: 1.35,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),

              // ---- Trailing: time + dot -----------------------------------
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(
                    _timeAgo(AppLocalizations.of(context), notification.createdAt),
                    style: TextStyle(
                      fontSize: 12,
                      color: unread
                          ? AppTheme.primaryColor.withValues(alpha: 0.7)
                          : Colors.grey.shade400,
                    ),
                  ),
                  const SizedBox(height: 6),
                  if (unread)
                    Container(
                      width: 10,
                      height: 10,
                      decoration: const BoxDecoration(
                        color: AppTheme.primaryColor,
                        shape: BoxShape.circle,
                      ),
                    )
                  else
                    const SizedBox(height: 10),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
