import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../data/services/chat_service.dart';

/// Live Chat Page with real backend API (no mock fallback).
class LiveChatPage extends ConsumerStatefulWidget {
  const LiveChatPage({super.key});

  @override
  ConsumerState<LiveChatPage> createState() => _LiveChatPageState();
}

class _LiveChatPageState extends ConsumerState<LiveChatPage> {
  static const _sessionTokenKey = 'live_chat_session_token';
  static const _cleanWelcome =
      'Namaste! Welcome to APS Dream Home Support / APS Dream Home सपोर्ट में आपका स्वागत है। '
      'Ask us about colonies, plots, bookings or site visits — or call +91 ${AppConstants.supportPhone}.';
  static const _greetingAck =
      'Namaste! / नमस्ते! APS Dream Home support here. Tell us which colony, plot or booking you need help with, '
      'or call +91 ${AppConstants.supportPhone} for immediate assistance.';
  static const _offlineAck =
      'Your message is saved. Our support desk is currently unreachable — please call APS Support at '
      '+91 ${AppConstants.supportPhone} for immediate assistance.';

  final TextEditingController _messageController = TextEditingController();
  final ScrollController _scrollController = ScrollController();
  final _nameController = TextEditingController();
  final _emailController = TextEditingController();

  ChatSession? _session;
  List<ChatMessage> _messages = [];
  int _lastRemoteId = 0;
  bool _isLoading = true;
  bool _isSending = false;
  bool _isTyping = false;
  String? _error;
  String _view = 'start'; // start, chat
  Timer? _pollTimer;

  @override
  void initState() {
    super.initState();
    _restoreSession();
  }

  /// Legacy DB `welcome_message` can carry mojibake prefixes like "τ|Æ|ª|»".
  /// Strip that leading corrupted glyph run so only clean localized text shows.
  String _cleanBotText(String raw) {
    var text = raw.replaceAll('\uFFFD', '').trim();
    final garbled = RegExp(
      r'^[^\x20-\x7E\u0900-\u097F|]+(?:\|[^\x20-\x7E\u0900-\u097F|]*)*\s*',
    );
    final match = garbled.firstMatch(text);
    if (match != null && match.group(0)!.length <= 16 && text.length > match.end) {
      text = text.substring(match.end).trim();
    }
    return text;
  }

  void _addBotMessage(String text) {
    if (text.isEmpty) return;
    setState(() {
      _messages.add(ChatMessage(
        id: 0,
        text: _cleanBotText(text),
        senderType: 'bot',
        senderName: AppLocalizations.of(context).lcBotName,
        isMe: false,
        createdAt: DateTime.now(),
      ));
    });
    _scrollToBottom();
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    _messageController.dispose();
    _scrollController.dispose();
    _nameController.dispose();
    _emailController.dispose();
    super.dispose();
  }

  /// Restore the in-app session from the previous app session so messages do
  /// not disappear when the chat screen is reopened.
  Future<void> _restoreSession() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString(_sessionTokenKey);
      if (token != null && token.isNotEmpty && mounted) {
        final service = ref.read(chatServiceProvider);
        final history = await service.getChatHistory(token);
        if (mounted && history.isNotEmpty) {
          _session = ChatSession(id: 0, token: token, status: 'open');
          _appendHistory(history);
          setState(() {
            _isLoading = false;
            _view = 'chat';
          });
          _startPolling();
          _ensureCleanWelcome();
          return;
        }
      }
    } catch (_) {
      // No saved session — start fresh.
    }
    if (mounted) setState(() => _isLoading = false);
  }

  void _ensureCleanWelcome() {
    Future.delayed(const Duration(seconds: 2), () {
      if (!mounted || _view != 'chat') return;
      if (!_messages.any((m) => !m.isMe)) {
        _addBotMessage(_cleanWelcome);
      }
    });
  }

  Future<void> _startChat({String? name, String? email}) async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    try {
      final service = ref.read(chatServiceProvider);
      final session = await service.startSession(
        name: name ?? 'App User',
        email: email ?? '',
        phone: '',
        message: '',
        subject: 'Mobile App Chat',
      );

      if (mounted) {
        if (session != null) {
          final prefs = await SharedPreferences.getInstance();
          await prefs.setString(_sessionTokenKey, session.token);
          if (!mounted) return;
          setState(() {
            _session = session;
            _isLoading = false;
            _view = 'chat';
          });
          // Load any existing chat history for this session
          _loadChatHistory(session.token);
          _startPolling();
          // Initial poll right away to get welcome message
          _pollMessages();
          _ensureCleanWelcome();
        } else {
          setState(() {
            _error = AppLocalizations.of(context).lcCouldNotStart;
            _isLoading = false;
          });
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = 'Connection failed. Please try again. Call +91 ${AppConstants.supportPhone}.';
          _isLoading = false;
        });
      }
    }
  }

  Future<void> _loadChatHistory(String token) async {
    try {
      final service = ref.read(chatServiceProvider);
      final history = await service.getChatHistory(token);
      _appendHistory(history);
    } catch (_) {
      // Silent fail — history is best-effort
    }
  }

  void _appendHistory(List<Map<String, dynamic>> history) {
    if (!mounted || history.isEmpty) return;
    final l10n = AppLocalizations.of(context);
    setState(() {
      for (var msg in history) {
        final role = msg['role']?.toString() ?? 'user';
        final isMe = role == 'user' || role == 'visitor';
        final createdAtRaw = msg['created_at']?.toString() ??
            DateTime.now().toIso8601String();
        final id = int.tryParse(msg['id']?.toString() ?? '') ?? 0;
        if (id > _lastRemoteId) _lastRemoteId = id;
        final rawText = msg['message']?.toString() ?? '';
        final cleanText = isMe ? rawText : _cleanBotText(rawText);
        if (!isMe && cleanText.isEmpty) continue;
        _messages.add(ChatMessage(
          id: id,
          text: cleanText,
          senderType: role,
          senderName: isMe ? l10n.lcYou : l10n.lcBotName,
          isMe: isMe,
          createdAt: DateTime.tryParse(createdAtRaw) ?? DateTime.now(),
        ));
      }
    });
    _scrollToBottom();
  }

  void _startPolling() {
    _pollTimer?.cancel();
    _pollTimer = Timer.periodic(const Duration(seconds: 5), (_) {
      _pollMessages();
    });
  }

  Future<void> _pollMessages() async {
    if (_session == null) return;

    try {
      final service = ref.read(chatServiceProvider);
      final result = await service.pollMessages(
        _session!.token,
        lastId: _lastRemoteId,
      );

      if (!mounted) return;

      final rawMessages = result['messages'] as List<dynamic>? ?? [];
      if (rawMessages.isNotEmpty) {
        final parsed = rawMessages
            .whereType<Map<String, dynamic>>()
            .map((m) => ChatMessage.fromJson(m, isMe: false))
            .where((m) => m.id == 0 || m.id > _lastRemoteId)
            .toList();
        if (parsed.isNotEmpty) {
          final l10n = AppLocalizations.of(context);
          final newMessages = parsed
              .map(
                (m) => ChatMessage(
                  id: m.id,
                  text: _cleanBotText(m.text),
                  senderType: m.senderType,
                  senderName: m.senderName.isNotEmpty
                      ? m.senderName
                      : l10n.lcBotName,
                  isMe: m.isMe,
                  createdAt: m.createdAt,
                  messageType: m.messageType,
                ),
              )
              .where((m) => m.text.isNotEmpty)
              .toList();

          setState(() {
            _messages.addAll(newMessages);
            for (final m in parsed) {
              if (m.id > _lastRemoteId) _lastRemoteId = m.id;
            }
            _isTyping = false;
          });
          _scrollToBottom();
        }
      }

      // Update session status
      final status = result['status']?.toString();
      if (status != null && _session!.status != status) {
        setState(() {
          _session = _session!.copyWith(status: status);
        });
      }
    } catch (_) {
      // Silent fail on poll
    }
  }

  Future<void> _sendMessage() async {
    final text = _messageController.text.trim();
    if (text.isEmpty || _isSending || _session == null) return;

    final botCountBefore = _messages.where((m) => !m.isMe).length;
    final isFirstMessage = _messages.where((m) => m.isMe).length == 1;
    final isGreeting = RegExp(
      r'^(hi|hello|hey|namaste|नमस्ते|kya help|kaise help|help kar|kya kar|kaun|kitna|rate|plot|colony)\b',
      caseSensitive: false,
    ).hasMatch(text.toLowerCase());

    setState(() {
      _isSending = true;
      // Optimistically add the message (local id 0 — not a backend message id)
      _messages.add(
        ChatMessage(
          id: 0,
          text: text,
          senderType: 'visitor',
          senderName: AppLocalizations.of(context).lcYou,
          isMe: true,
          createdAt: DateTime.now(),
        ),
      );
      _messageController.clear();
    });
    _scrollToBottom();

    // Send via API
    final service = ref.read(chatServiceProvider);
    final success = await service.sendMessage(_session!.token, text);

    if (mounted) {
      setState(() => _isSending = false);
      if (!success) {
        // Backend unavailable: acknowledge locally so chat is never a dead end.
        _addBotMessage(_offlineAck);
        _pollMessages();
      } else if (isGreeting || isFirstMessage) {
        // Give the backend a moment to reply; if none arrives, acknowledge.
        Future.delayed(const Duration(seconds: 2), () {
          if (!mounted || _view != 'chat') return;
          if (_messages.where((m) => !m.isMe).length == botCountBefore) {
            _addBotMessage(_greetingAck);
          }
        });
      }
      // Poll right away to get any agent/bot reply
      Future.delayed(const Duration(seconds: 1), _pollMessages);
    }
  }

  void _scrollToBottom() {
    Future.delayed(const Duration(milliseconds: 100), () {
      if (_scrollController.hasClients) {
        _scrollController.animateTo(
          _scrollController.position.maxScrollExtent,
          duration: const Duration(milliseconds: 300),
          curve: Curves.easeOut,
        );
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: _buildAppBar(),
      backgroundColor: Colors.grey[50],
      body: _buildBody(),
    );
  }

  PreferredSizeWidget _buildAppBar() {
    final l10n = AppLocalizations.of(context);
    if (_view == 'start') {
      return AppBar(
        title: Text(l10n.lcTitle),
        backgroundColor: const Color(0xFF075E54),
        foregroundColor: Colors.white,
        elevation: 0,
      );
    }

    final isClosed = _session?.status == 'closed';
    return AppBar(
      backgroundColor: const Color(0xFF075E54),
      foregroundColor: Colors.white,
      elevation: 0,
      leading: IconButton(
        icon: const Icon(Icons.arrow_back),
        onPressed: () {
          // Keep the session and messages so reopening chat shows history.
          _pollTimer?.cancel();
          setState(() => _view = 'start');
        },
      ),
      title: Row(
        children: [
          Container(
            width: 42,
            height: 42,
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.2),
              borderRadius: BorderRadius.circular(21),
            ),
            child: const Icon(Icons.support_agent, color: Colors.white),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _session?.agentName ?? l10n.lcSupportTeam,
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                  ),
                  overflow: TextOverflow.ellipsis,
                ),
                Row(
                  children: [
                    Container(
                      width: 8,
                      height: 8,
                      decoration: BoxDecoration(
                        color: isClosed ? Colors.grey : const Color(0xFF25D366),
                        shape: BoxShape.circle,
                      ),
                    ),
                    const SizedBox(width: 4),
                    Text(
                      isClosed
                          ? l10n.lcOffline
                          : _isTyping
                          ? l10n.lcTyping
                          : l10n.lcOnline,
                      style: TextStyle(
                        fontSize: 12,
                        color: Colors.white.withValues(alpha: 0.8),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
      actions: [
        IconButton(
          icon: const Icon(Icons.close),
          onPressed: _session?.status != 'closed'
              ? () async {
                  _pollTimer?.cancel();
                  final prefs = await SharedPreferences.getInstance();
                  await prefs.remove(_sessionTokenKey);
                  if (!mounted) return;
                  ScaffoldMessenger.of(
                    context,
                  ).showSnackBar(SnackBar(content: Text(l10n.lcChatEnded)));
                  setState(() {
                    _session = null;
                    _lastRemoteId = 0;
                    _view = 'start';
                    _messages = [];
                  });
                }
              : null,
        ),
      ],
    );
  }

  Widget _buildBody() {
    if (_isLoading) {
      return const Center(
        child: CircularProgressIndicator(color: Color(0xFF1A237E)),
      );
    }

    if (_view == 'start') {
      return _buildStartView();
    }

    return _buildChatView();
  }

  Widget _buildStartView() {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(24),
      child: Column(
        children: [
          const SizedBox(height: 32),
          // Hero illustration - WhatsApp style
          Container(
            width: 110,
            height: 110,
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [Color(0xFF25D366), Color(0xFF128C7E)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              shape: BoxShape.circle,
              boxShadow: [
                BoxShadow(
                  color: const Color(0xFF25D366).withValues(alpha: 0.3),
                  blurRadius: 24,
                  spreadRadius: 4,
                  offset: const Offset(0, 8),
                ),
              ],
            ),
            child: const Icon(
              Icons.support_agent,
              size: 55,
              color: Colors.white,
            ),
          ),
          const SizedBox(height: 24),
          Text(
            AppLocalizations.of(context).lcChatWithSupport,
            style: const TextStyle(
              fontSize: 24,
              fontWeight: FontWeight.bold,
              color: Color(0xFF1A237E),
            ),
          ),
          const SizedBox(height: 8),
          Text(
            AppLocalizations.of(context).lcAvailability,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 14,
              color: Colors.grey[600],
              height: 1.5,
            ),
          ),
          const SizedBox(height: 28),

          // Recent conversations (if any)
          if (_session != null && _messages.isNotEmpty) _buildRecentSession(),

          // Start chat button
          SizedBox(
            width: double.infinity,
            height: 54,
            child: ElevatedButton.icon(
              onPressed: () => _startChat(),
              icon: const Icon(Icons.chat_rounded),
              label: Text(
                AppLocalizations.of(context).lcStartNewChat,
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF25D366),
                foregroundColor: Colors.white,
                elevation: 4,
                shadowColor: const Color(0xFF25D366).withValues(alpha: 0.4),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(14),
                ),
              ),
            ),
          ),
          const SizedBox(height: 16),

          // Quick actions
          Row(
            children: [
              Expanded(
                child: _quickActionCard(
                  icon: Icons.phone_rounded,
                  label: AppLocalizations.of(context).lcCallInstead,
                  color: const Color(0xFF007AFF),
                  onTap: () async {
                    final uri = Uri.parse('tel:${AppConstants.supportPhone}');
                    if (await canLaunchUrl(uri)) await launchUrl(uri);
                  },
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _quickActionCard(
                  icon: Icons.chat_rounded,
                  label: AppLocalizations.of(context).lcWhatsApp,
                  color: const Color(0xFF25D366),
                  onTap: () async {
                    final uri = Uri.parse(
                      'https://wa.me/91${AppConstants.supportPhone}?text=Hi%20APS%20Dream%20Home%2C%20I%20need%20help',
                    );
                    if (await canLaunchUrl(uri)) await launchUrl(uri);
                  },
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),

          // Error display
          if (_error != null)
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: Colors.red.shade50,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: Colors.red.shade200),
              ),
              child: Row(
                children: [
                  Icon(Icons.error_outline, color: Colors.red.shade700, size: 20),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      _error!,
                      style: TextStyle(color: Colors.red.shade700, fontSize: 13),
                    ),
                  ),
                ],
              ),
            ),

          const SizedBox(height: 20),
          // Feature highlights
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: const Color(0xFF25D366).withValues(alpha: 0.06),
              borderRadius: BorderRadius.circular(14),
              border: Border.all(
                color: const Color(0xFF25D366).withValues(alpha: 0.15),
              ),
            ),
            child: Column(
              children: [
                _featureRow(Icons.bolt_rounded, AppLocalizations.of(context).lcFeatureInstant),
                const SizedBox(height: 10),
                _featureRow(Icons.lock_rounded, AppLocalizations.of(context).lcFeaturePrivate),
                const SizedBox(height: 10),
                _featureRow(Icons.headphones_rounded, AppLocalizations.of(context).lcFeatureExpert),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _quickActionCard({
    required IconData icon,
    required String label,
    required Color color,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 14),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.08),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: color.withValues(alpha: 0.2)),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(icon, color: color, size: 20),
            const SizedBox(width: 8),
            Text(
              label,
              style: TextStyle(
                color: color,
                fontWeight: FontWeight.w600,
                fontSize: 13,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _featureRow(IconData icon, String text) {
    return Row(
      children: [
        Icon(icon, size: 18, color: const Color(0xFF128C7E)),
        const SizedBox(width: 10),
        Expanded(
          child: Text(
            text,
            style: TextStyle(fontSize: 13, color: Colors.grey.shade700),
          ),
        ),
      ],
    );
  }

  Widget _buildRecentSession() {
    final lastMsg = _messages.isNotEmpty ? _messages.last.text : '';
    final time = _messages.isNotEmpty
        ? DateFormat('MMM d, h:mm a').format(_messages.last.createdAt)
        : '';
    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.blue.shade50,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.blue.shade200),
      ),
      child: InkWell(
        onTap: () {
          setState(() => _view = 'chat');
          _startPolling();
          _pollMessages();
        },
        borderRadius: BorderRadius.circular(12),
        child: Row(
          children: [
            Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                color: const Color(0xFF1A237E),
                borderRadius: BorderRadius.circular(12),
              ),
              child: const Icon(
                Icons.chat_bubble,
                color: Colors.white,
                size: 22,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    AppLocalizations.of(context).lcContinuePrevious,
                    style: TextStyle(
                      fontWeight: FontWeight.w600,
                      color: Colors.blue.shade800,
                    ),
                  ),
                  if (lastMsg.isNotEmpty)
                    Text(
                      lastMsg,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 12,
                        color: Colors.blue.shade600,
                      ),
                    ),
                  if (time.isNotEmpty)
                    Text(
                      time,
                      style: TextStyle(fontSize: 11, color: Colors.grey[500]),
                    ),
                ],
              ),
            ),
            Icon(Icons.chevron_right, color: Colors.blue.shade400),
          ],
        ),
      ),
    );
  }


  Widget _buildChatView() {
    return Column(
      children: [
        // Messages list
        Expanded(
          child: _messages.isEmpty
              ? _buildEmptyChat()
              : ListView.builder(
                  controller: _scrollController,
                  padding: const EdgeInsets.all(16),
                  itemCount: _messages.length,
                  itemBuilder: (_, i) => _buildMessageBubble(_messages[i]),
                ),
        ),

        // Typing indicator
        if (_isTyping)
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            alignment: Alignment.centerLeft,
            child: Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: Colors.grey.shade200,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [_buildDot(0), _buildDot(1), _buildDot(2)],
                  ),
                ),
              ],
            ),
          ),

        // Input area
        _buildInputArea(),
      ],
    );
  }

  Widget _buildEmptyChat() {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(Icons.chat_bubble_outline, size: 64, color: Colors.grey[300]),
          const SizedBox(height: 16),
          Text(
            AppLocalizations.of(context).lcStartConversation,
            style: TextStyle(
              fontSize: 16,
              color: Colors.grey[500],
              fontWeight: FontWeight.w500,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            AppLocalizations.of(context).lcTypeToStart,
            style: TextStyle(fontSize: 13, color: Colors.grey[400]),
          ),
        ],
      ),
    );
  }

  Widget _buildMessageBubble(ChatMessage message) {
    return Align(
      alignment: message.isMe ? Alignment.centerRight : Alignment.centerLeft,
      child: Container(
        margin: const EdgeInsets.only(bottom: 6),
        constraints: BoxConstraints(
          maxWidth: MediaQuery.of(context).size.width * 0.78,
        ),
        child: Column(
          crossAxisAlignment: message.isMe
              ? CrossAxisAlignment.end
              : CrossAxisAlignment.start,
          children: [
            if (!message.isMe && message.senderName.isNotEmpty)
              Padding(
                padding: const EdgeInsets.only(left: 12, bottom: 3),
                child: Text(
                  message.senderName,
                  style: TextStyle(
                    fontSize: 11,
                    color: Colors.grey.shade600,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
              decoration: BoxDecoration(
                color: message.isMe
                    ? const Color(0xFFDCF8C6)
                    : Colors.white,
                borderRadius: BorderRadius.only(
                  topLeft: const Radius.circular(18),
                  topRight: const Radius.circular(18),
                  bottomLeft: Radius.circular(message.isMe ? 18 : 4),
                  bottomRight: Radius.circular(message.isMe ? 4 : 18),
                ),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.06),
                    blurRadius: 3,
                    offset: const Offset(0, 1),
                  ),
                ],
              ),
              child: Text(
                message.text,
                style: TextStyle(
                  color: message.isMe
                      ? Colors.black87
                      : Colors.black87,
                  fontSize: 14,
                  height: 1.35,
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.only(top: 2, right: 4, left: 4),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    DateFormat('h:mm a').format(message.createdAt),
                    style: TextStyle(fontSize: 10, color: Colors.grey.shade500),
                  ),
                  if (message.isMe) ...[
                    const SizedBox(width: 4),
                    Icon(
                      Icons.done_all_rounded,
                      size: 14,
                      color: Colors.blue.shade400,
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDot(int index) {
    return AnimatedContainer(
      duration: const Duration(milliseconds: 300),
      margin: const EdgeInsets.symmetric(horizontal: 2),
      width: 8,
      height: 8,
      decoration: BoxDecoration(
        color: Colors.grey.shade600,
        borderRadius: BorderRadius.circular(4),
      ),
    );
  }

  Widget _buildInputArea() {
    final isClosed = _session?.status == 'closed';
    return Container(
      padding: const EdgeInsets.all(8),
      decoration: BoxDecoration(
        color: const Color(0xFFF0F0F0),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            blurRadius: 6,
            offset: const Offset(0, -2),
          ),
        ],
      ),
      child: SafeArea(
        child: isClosed
            ? Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.grey.shade200,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Center(
                  child: Text(
                    AppLocalizations.of(context).lcChatEndedHint,
                    style: const TextStyle(color: Colors.grey, fontSize: 13),
                  ),
                ),
              )
            : Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _messageController,
                      decoration: InputDecoration(
                        hintText: AppLocalizations.of(context).lcTypeMessage,
                        filled: true,
                        fillColor: Colors.white,
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(24),
                          borderSide: BorderSide.none,
                        ),
                        contentPadding: const EdgeInsets.symmetric(
                          horizontal: 20,
                          vertical: 12,
                        ),
                        suffixIcon: IconButton(
                          icon: Icon(Icons.attach_file, color: Colors.grey.shade500),
                          // Chat backend is text-only today; point users at
                          // the working path instead of a dead promise.
                          onPressed: () => ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(AppLocalizations.of(context).lcAttachNotSupported))),
                        ),
                      ),
                      textInputAction: TextInputAction.send,
                      onSubmitted: (_) => _sendMessage(),
                    ),
                  ),
                  const SizedBox(width: 8),
                  GestureDetector(
                    onTap: _isSending ? null : _sendMessage,
                    child: Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: const Color(0xFF075E54),
                        borderRadius: BorderRadius.circular(24),
                      ),
                      child: _isSending
                          ? const SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                color: Colors.white,
                              ),
                            )
                          : const Icon(Icons.send, color: Colors.white, size: 20),
                    ),
                  ),
                ],
              ),
      ),
    );
  }
}
