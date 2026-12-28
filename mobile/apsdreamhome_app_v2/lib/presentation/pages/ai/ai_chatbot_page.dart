import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import 'package:speech_to_text/speech_to_text.dart' as stt;
import 'package:flutter_tts/flutter_tts.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/localization/locale_controller.dart';
import '../../../core/providers/auth_provider.dart';
import '../../../core/utils/logger.dart';
import '../../../data/repositories/kyc_repository_provider.dart';

class AIChatbotPage extends ConsumerStatefulWidget {
  final String? contextType;
  final int? contextId;
  final String? contextLabel;

  const AIChatbotPage({super.key, this.contextType, this.contextId, this.contextLabel});

  @override
  ConsumerState<AIChatbotPage> createState() => _AIChatbotPageState();
}

class _AIChatbotPageState extends ConsumerState<AIChatbotPage> {
  final TextEditingController _messageController = TextEditingController();
  final ScrollController _scrollController = ScrollController();
  final FocusNode _focusNode = FocusNode();

  bool _isLoading = false;
  bool _hasConnectionIssue = false;
  final List<_ChatMessage> _messages = [];

  // Voice: speech-to-text (mic) + text-to-speech (speaker)
  final stt.SpeechToText _speech = stt.SpeechToText();
  final FlutterTts _tts = FlutterTts();
  bool _isListening = false;
  bool _voiceEnabled = true;

  // Optional catalogue context (set when opened from a plot/colony/
  // property page via "Ask AI"): backend resolves facts server-side.
  String? _ctxType;
  int? _ctxId;
  String? _ctxLabel;

  List<String> get _quickQuestions {
    switch (_ctxType) {
      case 'plot':
        return const [
          'Iski keemat kya hai?',
          'Yeh plot available hai?',
          'Is plot ki EMI kitni banegi?',
          'Iska RERA status kya hai?',
        ];
      case 'colony':
        return const [
          'Yahan plot rate kya hai?',
          'Kitne plots available hain?',
          'Iska RERA status kya hai?',
        ];
      case 'property':
        return const [
          'Iski keemat kya hai?',
          'Yeh available hai?',
          'Location kahan hai?',
        ];
      case 'listing':
        return const [
          'Iski keemat kya hai?',
          'Yeh listing available hai?',
          'Iska size kitna hai?',
          'Location kahan hai?',
        ];
      default:
        return const [];
    }
  }

  static const Color primaryColor = Color(0xFF0B194C);

  @override
  void initState() {
    super.initState();
    _ctxType = widget.contextType;
    _ctxId = widget.contextId;
    _ctxLabel = widget.contextLabel;
    final firstName = (ref.read(authProvider)?.name ?? '').trim().split(' ').first;
    final hello = firstName.isNotEmpty ? 'Hello $firstName!' : 'Hello!';
    final content = _ctxLabel != null
        ? '$hello You are asking about $_ctxLabel. Poochiye iski keemat, size, status ya RERA status — main live details se jawab dunga. Kuch aur bhi pooch sakte hain.'
        : (firstName.isNotEmpty
            ? '$hello I\'m your APS Dream Home assistant — ask me about our colonies and plots, or your own bookings, EMI, site visits and agreements.'
            : 'Hello! I\'m your APS Dream Home assistant — ask me about our colonies and plots, or (after login) your own bookings, EMI, site visits and agreements.');
    _messages.add(_ChatMessage(
      role: 'assistant',
      content: content,
      timestamp: DateTime.now(),
    ));
  }

  @override
  void dispose() {
    _messageController.dispose();
    _scrollController.dispose();
    _focusNode.dispose();
    super.dispose();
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

  static String get _connectionErrorMessage =>
      'Connection issue — please try again. For immediate help, call APS Support at +91 ${AppConstants.supportPhone}.';

  /// Short pronoun / context questions ("ye", "yahan", "iska", ...) and quick
  /// chips only make sense with the pinned colony/plot label explicitly prepended,
  /// otherwise the backend cannot tell which colony the user means.
  String _withPinnedContext(String text) {
    final label = _ctxLabel?.trim();
    if (label == null || label.isEmpty) return text;
    if (text.toLowerCase().contains(label.toLowerCase())) return text;
    final lower = text.toLowerCase();
    final hasContextCue = RegExp(
      r'\b(ye|yeh|yah|is|iska|iski|iske|yahan|yaha|kahan|kaha|us|uska|uski)\b',
      caseSensitive: false,
    ).hasMatch(lower);
    final isShortQuestion = text.length <= 90 &&
        (lower.endsWith('?') || lower.contains('kya') || lower.contains('kitne'));
    return (hasContextCue || isShortQuestion) ? 'About $label: $text' : text;
  }

  String _friendlyErrorMessage(Object? raw) {
    final text = raw?.toString().trim() ?? '';
    if (text.isEmpty ||
        text.contains('Exception') ||
        text.contains('SQLSTATE') ||
        text.contains('PDO') ||
        text.contains('Stack trace')) {
      return _connectionErrorMessage;
    }
    return '$text For immediate help, call APS Support at +91 ${AppConstants.supportPhone}.';
  }

  Future<void> _sendMessage() async {
    final message = _messageController.text.trim();
    if (message.isEmpty || _isLoading) return;

    setState(() {
      _messages.add(_ChatMessage(
        role: 'user',
        content: message,
        timestamp: DateTime.now(),
      ));
      _isLoading = true;
    });
    _messageController.clear();
    _scrollToBottom();

    final effectiveMessage = _withPinnedContext(message);
    final history = _messages
        .map((m) => {'role': m.role, 'content': m.content})
        .toList();
    if (history.isNotEmpty && history.last['role'] == 'user') {
      history.last['content'] = effectiveMessage;
    }

    try {
      final apiService = ref.read(apiServiceProvider);
      final requestData = {
        'message': effectiveMessage,
        'messages': history,
        'use_rag': true,
        'temperature': 0.7,
        'max_tokens': 1000,
        'language': LocaleController.instance.value.languageCode,
        if (_ctxLabel != null && _ctxLabel!.trim().isNotEmpty)
          'context_label': _ctxLabel,
        if (_ctxType != null && _ctxId != null)
          'context': {
            'property_context_type': _ctxType,
            'property_context_id': _ctxId,
          },
      };
      final response = await apiService.post('/ai-agent/chat', data: requestData);

      if (response['success'] == true) {
        final dataMap = (response['data'] is Map)
            ? Map<String, dynamic>.from(response['data'] as Map)
            : <String, dynamic>{};
        // Server (AIAgentApiController) returns the reply at top level as
        // 'response' (no 'data' wrapper, no 'message' key).
        final rawMsg = dataMap['message'] ?? dataMap['response'] ?? response['response'] ?? response['message'];
        final assistantText = (rawMsg is String && rawMsg.isNotEmpty)
            ? rawMsg
            : 'No response received';
        setState(() {
          // A successful reply clears any prior connection-error state/badge.
          _messages.removeWhere((m) => m.isError);
          _hasConnectionIssue = false;
          _messages.add(_ChatMessage(
            role: 'assistant',
            content: assistantText,
            timestamp: DateTime.now(),
            provider: dataMap['provider'] as String?,
            model: dataMap['model'] as String?,
          ));
        });
        if (_voiceEnabled) {
          _speakResponse(assistantText);
        }
      } else {
        _addErrorMessage(_friendlyErrorMessage(response['message'] ?? response['error']));
      }
    } catch (e) {
      AppLogger.error('AI chat error', e);
      _addErrorMessage(_connectionErrorMessage);
    } finally {
      setState(() => _isLoading = false);
      _scrollToBottom();
    }
  }

  Future<void> _toggleVoice() async {
    if (_isListening) {
      await _speech.stop();
      if (mounted) setState(() => _isListening = false);
      return;
    }
    final available = await _speech.initialize(
      onStatus: (status) {
        if (status == 'done' || status == 'notListening') {
          if (mounted) setState(() => _isListening = false);
        }
      },
      onError: (error) {
        if (mounted) setState(() => _isListening = false);
      },
    );
    if (!available) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).voiceInputNotAvailable)),
        );
      }
      return;
    }
    if (mounted) setState(() => _isListening = true);
    await _speech.listen(
      onResult: (result) {
        if (result.finalResult && result.recognizedWords.isNotEmpty) {
          _messageController.text = result.recognizedWords;
          _sendMessage();
        }
      },
      listenOptions: stt.SpeechListenOptions(
        listenFor: const Duration(seconds: 30),
        localeId: 'hi_IN',
      ),
    );
  }

  Future<void> _speakResponse(String text) async {
    if (!_voiceEnabled || text.isEmpty) return;
    try {
      await _tts.setLanguage('hi-IN');
      await _tts.setSpeechRate(0.5);
      await _tts.speak(text);
    } catch (e) {
      AppLogger.error('TTS failed', e);
    }
  }

  void _addErrorMessage(String message) {
    setState(() {
      _hasConnectionIssue = true;
      _messages.add(_ChatMessage(
        role: 'assistant',
        content: message,
        timestamp: DateTime.now(),
        isError: true,
      ));
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF8F9FA),
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.1),
                        blurRadius: 8,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: const Icon(
                    Icons.smart_toy_rounded,
                    color: Color(0xFF0B194C),
                    size: 24,
                  ),
                ),
                const SizedBox(width: 12),
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'APS AI Assistant',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w700,
                          color: Color(0xFF0B194C),
                        ),
                      ),
                      Text(
                        'Company info + your account help',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.normal,
                          color: Color(0xFF64748B),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ],
        ),
        actions: [
          IconButton(
            icon: Icon(_voiceEnabled ? Icons.volume_up_outlined : Icons.volume_off_outlined),
            onPressed: () {
              setState(() => _voiceEnabled = !_voiceEnabled);
              if (!_voiceEnabled) {
                _tts.stop();
              }
            },
            tooltip: _voiceEnabled ? AppLocalizations.of(context).voiceResponsesOn : AppLocalizations.of(context).voiceResponsesOff,
          ),
          IconButton(
            icon: const Icon(Icons.delete_outline),
            onPressed: () {
              setState(() {
                _messages.clear();
                _hasConnectionIssue = false;
                _messages.add(_ChatMessage(
                  role: 'assistant',
                  content: AppLocalizations.of(context).chatClearedMessage,
                  timestamp: DateTime.now(),
                ));
              });
            },
            tooltip: AppLocalizations.of(context).clearChatLabel,
          ),
        ],
        elevation: 0,
        backgroundColor: Colors.white,
        foregroundColor: const Color(0xFF0B194C),
        surfaceTintColor: Colors.white,
      ),
      body: Column(
        children: [
          // Provider indicator
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            color: const Color(0xFFF0F4F8),
            child: Row(
              children: [
                Icon(
                  Icons.circle,
                  size: 8,
                  color: _isLoading
                      ? Colors.orange
                      : _hasConnectionIssue
                          ? Colors.red
                          : Colors.green,
                ),
                const SizedBox(width: 8),
                Text(
                  _isLoading
                      ? 'APS AI Assistant \u2022 Thinking...'
                      : _hasConnectionIssue
                          ? 'APS AI Assistant \u2022 Reconnecting...'
                          : 'APS AI Assistant \u2022 Ready',
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w500,
                    color: Color(0xFF64748B),
                  ),
                ),
                const Spacer(),
                if (_hasConnectionIssue)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                    decoration: BoxDecoration(
                      color: Colors.red.shade50,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: const Text(
                      'Connection issue',
                      style: TextStyle(
                        fontSize: 10,
                        color: Colors.red,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
              ],
            ),
          ),

          // Catalogue context chip + quick questions (when opened via "Ask AI")
          if (_ctxType != null && _ctxLabel != null) ...[
            Container(
              width: double.infinity,
              padding: const EdgeInsets.fromLTRB(16, 10, 8, 4),
              color: Colors.white,
              child: Row(
                children: [
                  const Icon(Icons.push_pin_outlined, size: 16, color: Color(0xFF0B194C)),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      AppLocalizations.of(context).askingAboutLabel(_ctxLabel ?? ''),
                      style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: Color(0xFF0B194C)),
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.close, size: 18),
                    tooltip: AppLocalizations.of(context).clearContextLabel,
                    onPressed: () => setState(() {
                      _ctxType = null;
                      _ctxId = null;
                      _ctxLabel = null;
                    }),
                  ),
                ],
              ),
            ),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 10),
              color: Colors.white,
              child: Wrap(
                spacing: 8,
                runSpacing: 8,
                children: _quickQuestions
                    .map((q) => ActionChip(
                          label: Text(q, style: const TextStyle(fontSize: 12)),
                          onPressed: _isLoading
                              ? null
                              : () {
                                  _messageController.text = q;
                                  _sendMessage();
                                },
                        ))
                    .toList(),
              ),
            ),
          ],

          // Messages
          Expanded(
            child: ListView.builder(
              controller: _scrollController,
              padding: const EdgeInsets.all(16),
              itemCount: _messages.length,
              itemBuilder: (context, index) {
                final message = _messages[index];
                final isUser = message.role == 'user';
                return _buildMessageBubble(message, isUser);
              },
            ),
          ),

          // Typing indicator
          if (_isLoading)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              child: Row(
                children: [
                  Container(
                    width: 32,
                    height: 32,
                    decoration: BoxDecoration(
                      color: primaryColor.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(16),
                    ),
                    child: const Center(
                      child: Icon(
                        Icons.smart_toy_rounded,
                        size: 16,
                        color: primaryColor,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  const SizedBox(
                    width: 48,
                    height: 24,
                    child: _TypingIndicator(),
                  ),
                ],
              ),
            ),

          // Input area
          Container(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
            decoration: BoxDecoration(
              color: Colors.white,
              border: Border(
                top: BorderSide(color: Colors.grey.shade200),
              ),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Expanded(
                  child: Container(
                    constraints: const BoxConstraints(maxHeight: 120),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF8F9FA),
                      borderRadius: BorderRadius.circular(24),
                      border: Border.all(color: Colors.grey.shade200),
                    ),
                    child: TextField(
                      controller: _messageController,
                      focusNode: _focusNode,
                      maxLines: null,
                      textCapitalization: TextCapitalization.sentences,
                      decoration: InputDecoration(
                        hintText: AppLocalizations.of(context).askAiHint,
                        hintStyle: TextStyle(
                          color: Colors.grey.shade400,
                          fontSize: 14,
                        ),
                        border: InputBorder.none,
                        contentPadding: const EdgeInsets.symmetric(
                          horizontal: 20,
                          vertical: 12,
                        ),
                      ),
                      style: const TextStyle(fontSize: 14, height: 1.4),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                IconButton(
                  icon: Icon(_isListening ? Icons.mic : Icons.mic_none, size: 20),
                  onPressed: _isLoading ? null : _toggleVoice,
                  tooltip: _isListening ? AppLocalizations.of(context).stopVoiceInputLabel : AppLocalizations.of(context).voiceInputHindiLabel,
                  style: IconButton.styleFrom(
                    backgroundColor: _isListening ? Colors.red.shade100 : Colors.grey.shade100,
                    foregroundColor: _isListening ? Colors.red : const Color(0xFF0B194C),
                  ),
                ),
                const SizedBox(width: 8),
                const SizedBox(width: 8),
                Container(
                  decoration: BoxDecoration(
                    gradient: const LinearGradient(
                      colors: [Color(0xFFF58220), Color(0xFFE5A93C)],
                    ),
                    borderRadius: BorderRadius.circular(28),
                    boxShadow: [
                      BoxShadow(
                        color: const Color(0xFFF58220).withValues(alpha: 0.4),
                        blurRadius: 8,
                        offset: const Offset(0, 4),
                      ),
                    ],
                  ),
                  child: Material(
                    color: Colors.transparent,
                    child: InkWell(
                      onTap: _isLoading ? null : _sendMessage,
                      borderRadius: BorderRadius.circular(28),
                      child: Padding(
                        padding: const EdgeInsets.all(14),
                        child: _isLoading
                            ? const SizedBox(
                                width: 20,
                                height: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                                ),
                              )
                            : const Icon(
                                Icons.send_rounded,
                                color: Colors.white,
                                size: 22,
                              ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMessageBubble(_ChatMessage message, bool isUser) {

    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        mainAxisAlignment: isUser ? MainAxisAlignment.end : MainAxisAlignment.start,
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          if (!isUser) ...[
            Container(
              width: 32,
              height: 32,
              decoration: BoxDecoration(
                color: primaryColor.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(16),
              ),
              child: const Center(
                child: Icon(
                  Icons.smart_toy_rounded,
                  size: 16,
                  color: primaryColor,
                ),
              ),
            ),
            const SizedBox(width: 8),
          ],
          Flexible(
            child: Container(
              constraints: BoxConstraints(
                maxWidth: MediaQuery.of(context).size.width * 0.75,
              ),
              decoration: BoxDecoration(
                color: isUser
                    ? const Color(0xFF0B194C)
                    : Colors.white,
                borderRadius: BorderRadius.only(
                  topLeft: const Radius.circular(18),
                  topRight: const Radius.circular(18),
                  bottomLeft: Radius.circular(isUser ? 18 : 4),
                  bottomRight: Radius.circular(isUser ? 4 : 18),
                ),
                border: isUser
                    ? null
                    : Border.all(
                        color: const Color(0xFF0B194C).withValues(alpha: 0.08),
                        width: 1,
                      ),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.04),
                    blurRadius: 8,
                    offset: const Offset(0, 2),
                  ),
                ],
              ),
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (message.isError)
                    Container(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: Row(
                        children: [
                          const Icon(
                            Icons.error_outline,
                            size: 14,
                            color: Colors.red,
                          ),
                          const SizedBox(width: 4),
                          Expanded(
                            child: Text(
                              message.content,
                              style: const TextStyle(
                                color: Colors.red,
                                fontSize: 13,
                              ),
                            ),
                          ),
                        ],
                      ),
                    )
                  else if (isUser)
                    Text(
                      message.content,
                      style: const TextStyle(
                        fontSize: 14,
                        height: 1.5,
                        color: Colors.white,
                      ),
                    )
                  else
                    _RichAssistantText(message.content),
                  const SizedBox(height: 4),
                  Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        DateFormat('HH:mm').format(message.timestamp),
                        style: TextStyle(
                          fontSize: 10,
                          color: isUser
                              ? Colors.white.withValues(alpha: 0.6)
                              : Colors.grey.shade400,
                        ),
                      ),
                      if (message.provider != null) ...[
                        const SizedBox(width: 8),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                          decoration: BoxDecoration(
                            color: isUser
                                ? Colors.white.withValues(alpha: 0.2)
                                : primaryColor.withValues(alpha: 0.1),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            'AI',
                            style: TextStyle(
                              fontSize: 9,
                              color: isUser
                                  ? Colors.white.withValues(alpha: 0.7)
                                  : primaryColor,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                ],
              ),
            ),
          ),
          if (isUser) ...[
            const SizedBox(width: 8),
            Container(
              width: 32,
              height: 32,
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [Color(0xFFF58220), Color(0xFFE5A93C)],
                ),
                borderRadius: BorderRadius.circular(16),
              ),
              child: const Center(
                child: Icon(
                  Icons.person,
                  size: 16,
                  color: Colors.white,
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

/// Lightweight inline markdown renderer for assistant bubbles:
/// headings (`### ...`), bullet lines (`* ...` / `- ...`), and `**bold**` spans.
/// No external markdown packages needed.
class _RichAssistantText extends StatelessWidget {
  final String text;

  const _RichAssistantText(this.text);

  static const _baseStyle = TextStyle(
    fontSize: 14,
    height: 1.5,
    color: Color(0xFF1E293B),
  );

  @override
  Widget build(BuildContext context) {
    final lines = text.replaceAll('\r\n', '\n').split('\n');
    final spans = <InlineSpan>[];

    for (var i = 0; i < lines.length; i++) {
      var line = lines[i];
      final heading = RegExp(r'^\s*#{1,6}\s+').firstMatch(line);
      final bullet = RegExp(r'^\s*[-*•]\s+').firstMatch(line);
      var style = _baseStyle;
      var prefix = '';

      if (heading != null) {
        line = line.substring(heading.end);
        style = _baseStyle.copyWith(
          fontSize: 15,
          fontWeight: FontWeight.w700,
          color: const Color(0xFF0B194C),
        );
      } else if (bullet != null) {
        prefix = '\u2022 ';
        line = line.substring(bullet.end);
      }

      if (line.trim().isEmpty) {
        if (i < lines.length - 1 && spans.isNotEmpty) {
          spans.add(const TextSpan(text: '\n\n'));
        }
        continue;
      }

      if (prefix.isNotEmpty) {
        spans.add(TextSpan(text: prefix, style: style));
      }
      spans.addAll(_inlineSpans(line, style));
      if (i < lines.length - 1) {
        spans.add(const TextSpan(text: '\n'));
      }
    }

    return RichText(
      text: TextSpan(style: _baseStyle, children: spans),
    );
  }

  static List<InlineSpan> _inlineSpans(String line, TextStyle style) {
    final boldStyle = style.copyWith(fontWeight: FontWeight.w700);
    final spans = <InlineSpan>[];
    var cursor = 0;
    for (final match in RegExp(r'\*\*(.+?)\*\*').allMatches(line)) {
      if (match.start > cursor) {
        spans.add(TextSpan(
          text: line.substring(cursor, match.start),
          style: style,
        ));
      }
      spans.add(TextSpan(text: match.group(1), style: boldStyle));
      cursor = match.end;
    }
    if (cursor < line.length) {
      spans.add(TextSpan(text: line.substring(cursor), style: style));
    }
    return spans.isEmpty ? [TextSpan(text: line, style: style)] : spans;
  }
}

class _ChatMessage {
  final String role;
  final String content;
  final DateTime timestamp;
  final String? provider;
  final String? model;
  final bool isError;

  _ChatMessage({
    required this.role,
    required this.content,
    required this.timestamp,
    this.provider,
    this.model,
    this.isError = false,
  });
}

class _TypingIndicator extends StatefulWidget {
  const _TypingIndicator();

  @override
  State<_TypingIndicator> createState() => _TypingIndicatorState();
}

class _TypingIndicatorState extends State<_TypingIndicator>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      duration: const Duration(milliseconds: 1200),
      vsync: this,
    )..repeat();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        return Row(
          mainAxisSize: MainAxisSize.min,
          children: List.generate(3, (index) {
            final delay = index * 0.2;
            final animationValue = (_controller.value - delay).clamp(0.0, 1.0);
            return Container(
              margin: const EdgeInsets.symmetric(horizontal: 2),
              width: 6,
              height: 6,
              decoration: BoxDecoration(
                color: const Color(0xFFF58220).withValues(alpha: animationValue),
                borderRadius: BorderRadius.circular(3),
              ),
              transform: Matrix4.translationValues(
                0,
                -8 * (1 - animationValue).abs(),
                0,
              ),
            );
          }),
        );
      },
    );
  }
}