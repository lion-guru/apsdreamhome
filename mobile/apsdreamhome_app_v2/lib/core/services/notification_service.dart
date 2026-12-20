import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/material.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:go_router/go_router.dart';
import 'package:hive/hive.dart';
import 'package:path_provider/path_provider.dart';

import '../utils/logger.dart';
import 'api_service.dart';
import 'deep_link_service.dart';
import 'storage_service.dart';

/// Global navigator key — set in main() via MaterialApp.router
GlobalKey<NavigatorState>? _navigatorKey;

/// Set the navigator key so notification taps can navigate
void setNavigatorKey(GlobalKey<NavigatorState> key) {
  _navigatorKey = key;
}

/// Background message handler — must be a top-level function.
/// Runs in its own isolate, so it appends to a plain file instead of
/// writing to the Hive inbox (Hive boxes are not multi-isolate safe).
/// The main isolate merges that file on the next app start.
@pragma('vm:entry-point')
Future<void> _firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  AppLogger.info('Background message received: ${message.messageId}');
  await NotificationService.recordBackgroundMessage(message);
}

/// Notification Service — handles FCM push + local in-app notifications
class NotificationService {
  static NotificationService? _instance;

  NotificationService._();

  factory NotificationService() {
    _instance ??= NotificationService._();
    return _instance!;
  }

  bool _initialized = false;
  bool get isInitialized => _initialized;

  FirebaseMessaging? _messaging;
  final FlutterLocalNotificationsPlugin _localNotifications =
      FlutterLocalNotificationsPlugin();

  String? _fcmToken;
  String? get fcmToken => _fcmToken;

  // ---- Durable inbox ------------------------------------------------------
  // Received notifications are mirrored into a Hive box so history survives
  // app restarts. The in-memory list below stays the read path for the UI.
  static const String _inboxBoxName = 'notifications_inbox';
  static const int _maxInboxEntries = 200;

  Box<dynamic>? _inboxBox;
  bool _inboxLoaded = false;

  final List<Map<String, dynamic>> _notifications = [];
  List<Map<String, dynamic>> get notifications =>
      List.unmodifiable(_notifications);

  /// Bell badge source: updated whenever the inbox unread count changes.
  final ValueNotifier<int> unreadCountNotifier = ValueNotifier<int>(0);

  int get unreadCount =>
      _notifications.where((n) => n['is_read'] != true).length;

  /// Whether [id] is an entry of the local (FCM) inbox rather than a
  /// server-backed notification row.
  bool containsNotification(String id) => _indexOf(id) != -1;

  int _indexOf(String id) =>
      _notifications.indexWhere((n) => n['id'].toString() == id);

  DateTime _createdAt(Map<String, dynamic> n) =>
      DateTime.tryParse(n['created_at']?.toString() ?? '') ??
      DateTime.fromMillisecondsSinceEpoch(0);

  void _publishUnreadCount() {
    unreadCountNotifier.value = unreadCount;
  }

  /// Load the persisted inbox once, before FCM starts: history must survive
  /// even when Firebase is unavailable (emulator without Google Play
  /// Services), so this runs before the FCM early-return in [initialize].
  Future<void> _loadInbox() async {
    if (_inboxLoaded) return;
    _inboxLoaded = true;
    try {
      _inboxBox = await StorageService().openBox(_inboxBoxName);
      if (_inboxBox == null) {
        AppLogger.warning(
          'Notification inbox storage unavailable - history will not survive restarts',
        );
        return;
      }
      final loaded = <Map<String, dynamic>>[];
      for (final raw in _inboxBox!.values) {
        if (raw is Map) {
          loaded.add(Map<String, dynamic>.from(raw));
        }
      }
      loaded.sort((a, b) => _createdAt(b).compareTo(_createdAt(a)));
      _notifications
        ..clear()
        ..addAll(loaded.take(_maxInboxEntries));
      _publishUnreadCount();
      AppLogger.info(
        'Notification inbox loaded: ${_notifications.length} item(s)',
      );
    } catch (e) {
      AppLogger.warning('Notification inbox load failed: $e');
    }
  }

  /// Normalize an entry to the persisted shape:
  /// id, title, body, type, data, created_at, is_read.
  Map<String, dynamic> _normalizeEntry(Map<String, dynamic> raw) {
    final rawData = raw['data'] ?? raw['payload'];
    final data = rawData is Map
        ? Map<String, dynamic>.from(rawData)
        : <String, dynamic>{};
    return {
      'id':
          raw['id']?.toString() ??
          DateTime.now().microsecondsSinceEpoch.toString(),
      'title': raw['title']?.toString() ?? '',
      'body': raw['body']?.toString() ?? '',
      'type': (raw['type'] ?? data['type'])?.toString() ?? 'system',
      'data': data,
      'created_at':
          raw['created_at']?.toString() ?? DateTime.now().toIso8601String(),
      'is_read': raw['is_read'] == true || raw['read'] == true,
    };
  }

  Future<void> _persistEntry(Map<String, dynamic> entry) async {
    final box = _inboxBox;
    if (box == null) return;
    try {
      // JSON round-trip keeps only Hive-supported primitive types.
      final safe = jsonDecode(jsonEncode(entry)) as Map<String, dynamic>;
      await box.put(entry['id'].toString(), safe);
    } catch (e) {
      AppLogger.warning('Notification inbox persist failed: $e');
    }
  }

  // ---- Background push spool ---------------------------------------------
  // The FCM background handler runs in its own isolate, where opening the
  // Hive inbox is unsafe. It appends JSON lines to this file instead; the
  // main isolate merges and deletes it during initialize().

  static const String _backgroundSpoolName = 'push_inbox_pending.jsonl';

  static Future<File?> _backgroundSpoolFile() async {
    try {
      final dir = await getApplicationDocumentsDirectory();
      return File('${dir.path}/$_backgroundSpoolName');
    } catch (e) {
      AppLogger.warning('Background spool path unavailable: $e');
      return null;
    }
  }

  /// Called from the background isolate only. Best-effort: a lost entry
  /// must never break push handling.
  static Future<void> recordBackgroundMessage(RemoteMessage message) async {
    try {
      final file = await _backgroundSpoolFile();
      if (file == null) return;
      final entry = {
        'id': message.messageId ??
            DateTime.now().millisecondsSinceEpoch.toString(),
        'title': message.notification?.title ?? message.data['title'] ?? '',
        'body': message.notification?.body ?? message.data['body'] ?? '',
        'type': message.data['type'] ?? 'system',
        'data': message.data,
        'created_at': DateTime.now().toIso8601String(),
        'is_read': false,
      };
      await file.writeAsString(
        '${jsonEncode(entry)}\n',
        mode: FileMode.append,
        flush: true,
      );
    } catch (e) {
      AppLogger.warning('Background push spool failed: $e');
    }
  }

  /// Merges pushes recorded by the background isolate into the durable
  /// inbox, then clears the spool.
  Future<void> _mergeBackgroundSpool() async {
    try {
      final file = await _backgroundSpoolFile();
      if (file == null || !await file.exists()) return;
      final lines = await file.readAsLines();
      await file.delete();
      for (final entry in parseSpoolLines(lines)) {
        await _upsertInbox(entry);
      }
    } catch (e) {
      AppLogger.warning('Background push merge failed: $e');
    }
  }

  /// Parses spool lines into inbox entries, skipping blanks and torn lines
  /// (a process killed mid-write must not poison the whole spool). Pure so
  /// it is unit-testable without path_provider.
  @visibleForTesting
  static List<Map<String, dynamic>> parseSpoolLines(List<String> lines) {
    final entries = <Map<String, dynamic>>[];
    for (final line in lines) {
      if (line.trim().isEmpty) continue;
      try {
        final decoded = jsonDecode(line);
        if (decoded is Map<String, dynamic>) entries.add(decoded);
      } catch (_) {
        // Skip the torn line only.
      }
    }
    return entries;
  }

  /// Insert or update one inbox entry: deduped by id, newest first, capped
  /// at [_maxInboxEntries] (oldest entries are dropped from disk too).
  Future<void> _upsertInbox(Map<String, dynamic> entry) async {
    final normalized = _normalizeEntry(entry);
    final id = normalized['id'].toString();
    final index = _indexOf(id);
    if (index != -1) {
      // Keep the stored read state unless the caller explicitly marks read.
      if (normalized['is_read'] != true) {
        normalized['is_read'] = _notifications[index]['is_read'] == true;
      }
      _notifications[index] = normalized;
    } else {
      _notifications.add(normalized);
    }
    _notifications.sort((a, b) => _createdAt(b).compareTo(_createdAt(a)));
    while (_notifications.length > _maxInboxEntries) {
      final removed = _notifications.removeLast();
      try {
        await _inboxBox?.delete(removed['id'].toString());
      } catch (_) {
        // Cap enforcement must never break message handling.
      }
    }
    await _persistEntry(normalized);
    _publishUnreadCount();
  }

  /// Initialize FCM: request permission, get token, set up listeners
  Future<void> initialize() async {
    if (_initialized) return;

    // Restore persisted history first - it must survive even when FCM is
    // unavailable (emulator without Google Play Services).
    await _loadInbox();
    // Then merge anything the background isolate recorded while the app
    // was closed.
    await _mergeBackgroundSpool();

    // Firebase may be unavailable (emulator without Google Play Services)
    try {
      _messaging = FirebaseMessaging.instance;
    } catch (e) {
      AppLogger.warning('FirebaseMessaging unavailable: $e');
      return;
    }

    // Register background handler
    FirebaseMessaging.onBackgroundMessage(_firebaseMessagingBackgroundHandler);

    // Request permission
    await requestPermission();

    // Get initial token
    _fcmToken = await _messaging!.getToken();
    if (_fcmToken != null) {
      AppLogger.info('FCM token obtained (length ${_fcmToken!.length})');
      await saveTokenToBackend(_fcmToken!);
    }

    // Listen for token refresh
    _messaging!.onTokenRefresh.listen((newToken) {
      _fcmToken = newToken;
      AppLogger.info('FCM token refreshed (length ${newToken.length})');
      saveTokenToBackend(newToken);
    });

    // Handle foreground messages
    FirebaseMessaging.onMessage.listen(_handleForegroundMessage);

    // Handle notification tap when app is in background
    FirebaseMessaging.onMessageOpenedApp.listen(_handleNotificationTap);

    // Check if app was opened from a notification (cold start)
    final initialMessage = await _messaging!.getInitialMessage();
    if (initialMessage != null) {
      _handleNotificationTap(initialMessage);
    }

    _initialized = true;
    AppLogger.info('Notification service initialized with FCM');
  }

  /// Setup push notification listeners with external callbacks
  Future<void> setupPushNotifications({
    required Function(String token) onTokenRefresh,
    required Function(Map<String, dynamic> data) onNotificationTap,
  }) async {
    if (!_initialized) await initialize();

    // Forward token refresh to caller
    _messaging?.onTokenRefresh.listen((newToken) {
      _fcmToken = newToken;
      onTokenRefresh(newToken);
    });

    // Forward notification taps to caller
    FirebaseMessaging.onMessageOpenedApp.listen((message) {
      onNotificationTap(_messageToMap(message));
    });

    AppLogger.info('Push notification callbacks registered');
  }

  /// Save FCM token to backend API
  Future<void> saveTokenToBackend(String token) async {
    try {
      final apiService = ApiService();
      // ApiService might not be initialized yet (e.g. called before main())
      try {
        apiService.getToken(); // Will throw if not initialized
      } catch (_) {
        AppLogger.warning(
          'FCM token save skipped — ApiService not initialized',
        );
        return;
      }

      final platform = Platform.isAndroid ? 'android' : 'ios';

      await apiService.request(
        method: 'POST',
        endpoint: 'fcm/register',
        data: {'token': token, 'platform': platform},
      );
      AppLogger.info('FCM token saved to backend');
    } catch (e) {
      AppLogger.warning('Failed to save FCM token to backend: $e');
    }
  }

  /// Request notification permissions from the user
  Future<void> requestPermission() async {
    if (_messaging == null) return;
    final settings = await _messaging!.requestPermission(
      alert: true,
      badge: true,
      sound: true,
      provisional: false,
      criticalAlert: true,
    );

    AppLogger.info(
      'Notification permission status: ${settings.authorizationStatus}',
    );
  }

  /// Subscribe to FCM topics for targeted notifications
  Future<void> subscribeToTopics(int userId, String role) async {
    if (_messaging == null) return;
    try {
      // Subscribe to user-specific topic
      await _messaging!.subscribeToTopic('user_$userId');
      AppLogger.info('Subscribed to topic: user_$userId');

      // Subscribe to role-specific topic
      await _messaging!.subscribeToTopic('role_$role');
      AppLogger.info('Subscribed to topic: role_$role');

      // Subscribe to all-users topic
      await _messaging!.subscribeToTopic('all_users');
      AppLogger.info('Subscribed to topic: all_users');
    } catch (e) {
      AppLogger.warning('Failed to subscribe to topics: $e');
    }
  }

  /// Unsubscribe from FCM topics
  Future<void> unsubscribeFromTopics(int userId, String role) async {
    if (_messaging == null) return;
    try {
      await _messaging!.unsubscribeFromTopic('user_$userId');
      await _messaging!.unsubscribeFromTopic('role_$role');
      await _messaging!.unsubscribeFromTopic('all_users');
      AppLogger.info('Unsubscribed from topics');
    } catch (e) {
      AppLogger.warning('Failed to unsubscribe from topics: $e');
    }
  }

  /// Handle incoming foreground messages
  void _handleForegroundMessage(RemoteMessage message) {
    AppLogger.info('Foreground message: ${message.notification?.title}');

    // Store in the durable inbox (memory + Hive).
    final entry = _messageToMap(message);
    unawaited(_upsertInbox(entry));

    // Show local notification overlay (already recorded above, so the
    // overlay must not add a second inbox entry).
    final notification = message.notification;
    if (notification != null) {
      showLocalNotification(
        title: notification.title ?? 'APS Dream Home',
        body: notification.body ?? '',
        payload: {...message.data, '_inbox_id': entry['id']},
        recordInInbox: false,
      );
    }
  }

  /// Handle notification tap (app in background or cold start)
  void _handleNotificationTap(RemoteMessage message) {
    AppLogger.info('Notification tapped: ${message.data}');
    final entry = _messageToMap(message);
    entry['is_read'] = true;
    unawaited(_upsertInbox(entry));

    // Deep-link navigation based on notification type
    final data = message.data;
    final type = (data['type'] ?? '').toString();
    final id = (data['id'] ?? data['entity_id'] ?? '').toString();

    // Use a post-frame callback to ensure the router context is available
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _navigateFromNotification(type, id.toString(), data);
    });
  }

  /// Navigate to the appropriate screen based on notification type
  void _navigateFromNotification(
    String type,
    String id,
    Map<String, dynamic> data,
  ) {
    try {
      // Attempt to get the navigator key from the app
      final GlobalKey<NavigatorState>? navigatorKey = _navigatorKey;
      if (navigatorKey == null || navigatorKey.currentContext == null) {
        AppLogger.warning(
          'Navigator context unavailable for notification navigation',
        );
        return;
      }
      final context = navigatorKey.currentContext!;
      final goRouter = GoRouter.of(context);

      // Extract additional route parameters from data payload
      final entityId = (data['id'] ?? data['entity_id'] ?? id).toString();
      final extra = Map<String, dynamic>.from(data);

      switch (type) {
        case 'booking':
        case 'booking_approved':
        case 'booking_confirmed':
        case 'booking_payment':
          goRouter.push('/my-bookings');
          break;
        case 'commission':
        case 'commission_earned':
        case 'commission_credit':
          goRouter.push('/associate/commission');
          break;
        case 'lead':
        case 'lead_assigned':
        case 'lead_update':
          goRouter.push('/agent/leads');
          break;
        case 'payment':
        case 'payment_received':
        case 'payment_success':
          goRouter.push('/payment-history');
          break;
        case 'emi_due':
        case 'emi_overdue':
        case 'emi_reminder':
          goRouter.push('/emi-schedule');
          break;
        case 'new_plot_available':
          goRouter.push('/properties');
          break;
        case 'rank_upgraded':
          goRouter.push('/associate/dashboard');
          break;
        case 'property':
        case 'price_drop':
        case 'property_alert':
          if (entityId.isNotEmpty) {
            goRouter.push('/property-detail/$entityId', extra: extra);
          } else {
            goRouter.push('/properties');
          }
          break;
        case 'kyc':
        case 'kyc_update':
        case 'kyc_approved':
        case 'kyc_rejected':
          goRouter.push('/kyc-status');
          break;
        case 'payout':
        case 'payout_processed':
        case 'payout_initiated':
        case 'payout_completed':
          goRouter.push('/associate/payout');
          break;
        case 'team':
        case 'team_update':
        case 'team_member_added':
          goRouter.push('/associate/team');
          break;
        case 'document':
        case 'document_verified':
        case 'document_ready':
        case 'document_signed':
          goRouter.push('/documents');
          break;
        case 'support':
        case 'ticket':
        case 'ticket_update':
          goRouter.push('/support-tickets');
          break;
        case 'welcome':
          goRouter.push('/welcome');
          break;
        case 'registration_welcome':
          goRouter.push('/welcome');
          break;
        case 'login_alert':
          goRouter.push('/notifications-center');
          break;
        case 'security_alert':
          // Was '/settings/security' — no such route (hard 404).
          goRouter.push('/settings');
          break;
        default:
          // Backend action_url is pushed only after DeepLinkService
          // validation/mapping; unmappable values fall back to the
          // notifications center instead of the router error page.
          final actionUrl = (data['action_url']?.toString() ?? '');
          final mapped = actionUrl.isNotEmpty
              ? DeepLinkService.parseRoute(actionUrl)
              : null;
          goRouter.push(mapped ?? '/notifications-center');
          break;
      }
      AppLogger.info('Navigated to screen for notification type: $type');
    } catch (e) {
      AppLogger.warning('Failed to navigate from notification: $e');
    }
  }

  /// Show a local notification using flutter_local_notifications
  Future<void> showLocalNotification({
    required String title,
    required String body,
    Map<String, dynamic>? payload,
    bool recordInInbox = true,
  }) async {
    // Initialize local notifications if not already done
    const androidSettings = AndroidInitializationSettings(
      '@mipmap/ic_launcher',
    );
    const initSettings = InitializationSettings(android: androidSettings);
    await _localNotifications.initialize(
      settings: initSettings,
      onDidReceiveNotificationResponse: (NotificationResponse response) {
        // Foreground local-notification tap: decode the JSON payload
        // and route exactly like an FCM tap (previously no callback was
        // registered, so these taps were dead).
        final raw = response.payload;
        if (raw == null || raw.isEmpty) return;
        try {
          final decoded = jsonDecode(raw);
          if (decoded is Map<String, dynamic>) {
            final inboxId = decoded['_inbox_id']?.toString();
            if (inboxId != null && inboxId.isNotEmpty) {
              unawaited(markAsRead(inboxId));
            }
            final type = (decoded['type'] ?? '').toString();
            final id = (decoded['id'] ?? decoded['entity_id'] ?? '').toString();
            WidgetsBinding.instance.addPostFrameCallback((_) {
              _navigateFromNotification(type, id, decoded);
            });
          }
        } catch (_) {
          // Malformed payload: ignore rather than crash on tap.
        }
      },
    );

    const androidDetails = AndroidNotificationDetails(
      'aps_dreamhome_channel',
      'APS Dream Home Notifications',
      channelDescription: 'Push notifications from APS Dream Home',
      importance: Importance.high,
      priority: Priority.high,
      icon: '@mipmap/ic_launcher',
    );

    const details = NotificationDetails(android: androidDetails);

    await _localNotifications.show(
      id: DateTime.now().millisecondsSinceEpoch ~/ 1000,
      title: title,
      body: body,
      notificationDetails: details,
      payload: payload != null ? jsonEncode(payload) : null,
    );

    // Mirror into the durable inbox unless the caller already recorded it
    // (e.g. a foreground FCM message, which is stored before the overlay).
    if (recordInInbox) {
      await _upsertInbox({
        'id': DateTime.now().microsecondsSinceEpoch.toString(),
        'title': title,
        'body': body,
        'type': payload?['type']?.toString() ?? 'system',
        'data': payload ?? const <String, dynamic>{},
        'is_read': false,
        'created_at': DateTime.now().toIso8601String(),
      });
    }

    AppLogger.info('Local notification shown: $title');
  }

  /// Subscribe to a topic for targeted notifications
  Future<void> subscribeToTopic(String topic) async {
    await _messaging?.subscribeToTopic(topic);
    AppLogger.info('Subscribed to topic: $topic');
  }

  /// Unsubscribe from a topic
  Future<void> unsubscribeFromTopic(String topic) async {
    await _messaging?.unsubscribeFromTopic(topic);
    AppLogger.info('Unsubscribed from topic: $topic');
  }

  /// Get current FCM token
  Future<String?> getToken() async {
    _fcmToken = await _messaging?.getToken();
    return _fcmToken;
  }

  /// Convert RemoteMessage to a Map for storage
  Map<String, dynamic> _messageToMap(RemoteMessage message) {
    final data = message.data;
    return {
      'id':
          message.messageId ??
          DateTime.now().microsecondsSinceEpoch.toString(),
      'title': message.notification?.title ?? data['title']?.toString() ?? '',
      'body': message.notification?.body ?? data['body']?.toString() ?? '',
      'type': (data['type'] ?? 'system').toString(),
      'data': data,
      'is_read': false,
      'created_at': DateTime.now().toIso8601String(),
    };
  }

  Future<void> markAsRead(String notificationId) async {
    final index = _indexOf(notificationId);
    if (index == -1) return;
    _notifications[index]['is_read'] = true;
    await _persistEntry(_notifications[index]);
    _publishUnreadCount();
  }

  Future<void> markAllAsRead() async {
    for (final notification in _notifications) {
      notification['is_read'] = true;
    }
    for (final notification in _notifications) {
      await _persistEntry(notification);
    }
    _publishUnreadCount();
  }

  /// Remove one entry from the inbox (memory + disk).
  Future<void> remove(String notificationId) async {
    _notifications.removeWhere((n) => n['id'].toString() == notificationId);
    try {
      await _inboxBox?.delete(notificationId);
    } catch (_) {
      // Removal is best-effort; memory is already updated.
    }
    _publishUnreadCount();
  }

  Future<void> clearAll() async {
    _notifications.clear();
    try {
      await _inboxBox?.clear();
    } catch (_) {
      // Memory is already cleared; a stale disk box will be re-read on
      // next launch at worst.
    }
    _publishUnreadCount();
  }

  void dispose() {
    _initialized = false;
    // Persisted history stays on disk on purpose: the inbox is durable.
    _notifications.clear();
    _publishUnreadCount();
  }
}
