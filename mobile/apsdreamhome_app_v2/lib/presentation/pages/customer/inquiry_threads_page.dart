import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/parse_helpers.dart';

/// Buyer-seller message threads (property inquiries on my listings +
/// inquiries I sent). Mirrors web /user/inquiries/threads.
class InquiryThreadsPage extends ConsumerStatefulWidget {
  const InquiryThreadsPage({super.key});

  @override
  ConsumerState<InquiryThreadsPage> createState() => _InquiryThreadsPageState();
}

class _InquiryThreadsPageState extends ConsumerState<InquiryThreadsPage> {
  List<Map<String, dynamic>> _threads = [];
  bool _isLoading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _fetch();
  }

  Future<void> _fetch() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final api = ApiService();
      final res = await api.get('/api/v2/mobile/user/inquiry-threads');
      if (!mounted) return;
      if (res['success'] == true) {
        final data = (res['data'] as List?) ?? const [];
        setState(() {
          _threads = data
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList();
          _isLoading = false;
        });
      } else {
        setState(() {
          _error = res['error']?.toString() ??
              AppLocalizations.current.couldNotLoadMessages;
          _isLoading = false;
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = AppLocalizations.current.couldNotLoadMessagesPull;
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      backgroundColor: AppTheme.surfaceColor,
      appBar: AppBar(
        title: Text(l10n.messagesTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            tooltip: l10n.refresh,
            icon: const Icon(Icons.refresh_rounded),
            onPressed: _fetch,
          ),
        ],
      ),
      body: _isLoading
          ? const Center(
              child: CircularProgressIndicator(color: AppTheme.primaryColor))
          : _error != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error!, textAlign: TextAlign.center),
                        const SizedBox(height: 12),
                        ElevatedButton(onPressed: _fetch, child: Text(l10n.retry)),
                      ],
                    ),
                  ),
                )
              : _threads.isEmpty
                  ? Center(
                      child: Padding(
                        padding: const EdgeInsets.all(24),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(Icons.chat_bubble_outline_rounded,
                                size: 56, color: Colors.grey.shade400),
                            const SizedBox(height: 14),
                            Text(
                              l10n.noMessageThreads,
                              style: const TextStyle(
                                  fontSize: 16, fontWeight: FontWeight.w600),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              l10n.noMessageThreadsHint,
                              textAlign: TextAlign.center,
                              style: TextStyle(color: Colors.grey.shade600),
                            ),
                          ],
                        ),
                      ),
                    )
                  : RefreshIndicator(
                      onRefresh: _fetch,
                      child: ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: _threads.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 10),
                        itemBuilder: (context, index) {
                          final t = _threads[index];
                          final title = (t['title'] ?? t['listing_title'] ?? t['property_title'] ?? l10n.propertyEnquiry).toString();
                          final other = (t['other_name'] ?? t['inquirer_name'] ?? '').toString();
                          final last = (t['last_message'] ?? t['message'] ?? '').toString();
                          final unread = parseInt(t['unread_count']);
                          final direction = t['direction']?.toString() ?? 'sent';
                          final createdAt = t['created_at']?.toString() ?? '';
                          return Card(
                            elevation: 0,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(14),
                              side: BorderSide(color: Colors.grey.shade200),
                            ),
                            child: ListTile(
                              contentPadding: const EdgeInsets.symmetric(
                                  horizontal: 14, vertical: 6),
                              leading: CircleAvatar(
                                backgroundColor:
                                    AppTheme.primaryColor.withValues(alpha: 0.1),
                                child: Icon(
                                  direction == 'received'
                                      ? Icons.inbox_rounded
                                      : Icons.send_rounded,
                                  color: AppTheme.primaryColor,
                                  size: 20,
                                ),
                              ),
                              title: Text(
                                other.isNotEmpty ? '$title · $other' : title,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                    fontWeight: FontWeight.w600, fontSize: 14.5),
                              ),
                              subtitle: Padding(
                                padding: const EdgeInsets.only(top: 3),
                                child: Text(
                                  last.isEmpty ? l10n.noMessagesYet : last,
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(
                                      color: Colors.grey.shade600, fontSize: 12.5),
                                ),
                              ),
                              trailing: Column(
                                mainAxisSize: MainAxisSize.min,
                                crossAxisAlignment: CrossAxisAlignment.end,
                                children: [
                                  Text(
                                    _shortDate(createdAt),
                                    style: TextStyle(
                                        color: Colors.grey.shade500, fontSize: 11),
                                  ),
                                  if (unread > 0) ...[
                                    const SizedBox(height: 5),
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                          horizontal: 7, vertical: 2),
                                      decoration: BoxDecoration(
                                        color: AppTheme.primaryColor,
                                        borderRadius: BorderRadius.circular(10),
                                      ),
                                      child: Text(
                                        '$unread',
                                        style: const TextStyle(
                                            color: Colors.white,
                                            fontSize: 11,
                                            fontWeight: FontWeight.w700),
                                      ),
                                    ),
                                  ],
                                ],
                              ),
                              onTap: () async {
                                await Navigator.of(context).push(
                                  MaterialPageRoute(
                                    builder: (_) => InquiryThreadDetailPage(
                                      inquiryId: parseInt(t['id']),
                                      title: title,
                                    ),
                                  ),
                                );
                                _fetch();
                              },
                            ),
                          );
                        },
                      ),
                    ),
    );
  }

  String _shortDate(String raw) {
    if (raw.isEmpty) return '';
    try {
      final dt = DateTime.parse(raw);
      const months = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
      return '${dt.day} ${months[dt.month]}';
    } catch (_) {
      return raw;
    }
  }
}

class InquiryThreadDetailPage extends ConsumerStatefulWidget {
  final int inquiryId;
  final String title;

  const InquiryThreadDetailPage({
    super.key,
    required this.inquiryId,
    required this.title,
  });

  @override
  ConsumerState<InquiryThreadDetailPage> createState() =>
      _InquiryThreadDetailPageState();
}

class _InquiryThreadDetailPageState
    extends ConsumerState<InquiryThreadDetailPage> {
  List<Map<String, dynamic>> _messages = [];
  bool _isLoading = true;
  bool _sending = false;
  bool _canReply = true;
  String? _replyBlockedReason;
  final _controller = TextEditingController();
  final _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    _fetch();
  }

  @override
  void dispose() {
    _controller.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  Future<void> _fetch() async {
    final l10n = AppLocalizations.of(context);
    setState(() => _isLoading = true);
    try {
      final api = ApiService();
      final res = await api.get(
          '/api/v2/mobile/user/inquiry-threads/${widget.inquiryId}');
      if (!mounted) return;
      if (res['success'] == true) {
        final data = (res['data'] as Map<String, dynamic>?) ?? {};
        final msgs = (data['messages'] as List<dynamic>?) ?? const [];
        setState(() {
          _messages = msgs
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList();
          _canReply = data['other_id'] != null;
          _replyBlockedReason = _canReply
              ? null
              : l10n.otherPartyNoAccount;
          _isLoading = false;
        });
        _scrollToBottom();
        // Mark inbound read (separate POST; GET stays read-only).
        api
            .post('/api/v2/mobile/user/inquiry-threads/${widget.inquiryId}/read')
            .catchError((_) => <String, dynamic>{});
      } else {
        setState(() => _isLoading = false);
      }
    } catch (_) {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  void _scrollToBottom() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scrollController.hasClients) {
        _scrollController
            .jumpTo(_scrollController.position.maxScrollExtent);
      }
    });
  }

  Future<void> _send() async {
    final l10n = AppLocalizations.of(context);
    final text = _controller.text.trim();
    if (text.isEmpty || _sending) return;
    setState(() => _sending = true);
    try {
      final api = ApiService();
      final res = await api.post(
        '/api/v2/mobile/user/inquiry-threads/${widget.inquiryId}/reply',
        data: {'message': text},
      );
      if (!mounted) return;
      if (res['success'] == true) {
        _controller.clear();
        _fetch();
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
                res['error']?.toString() ?? l10n.couldNotSendMessage),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
              content: Text(l10n.couldNotSend(e.toString())),
              backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      backgroundColor: AppTheme.surfaceColor,
      appBar: AppBar(
        title: Text(widget.title,
            maxLines: 1, overflow: TextOverflow.ellipsis),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: SafeArea(
        top: false,
        child: Column(
        children: [
          Expanded(
            child: _isLoading
                ? const Center(
                    child: CircularProgressIndicator(
                        color: AppTheme.primaryColor))
                : _messages.isEmpty
                    ? Center(
                        child: Padding(
                          padding: const EdgeInsets.all(24),
                          child: Text(
                            l10n.noMessagesSayHello,
                            textAlign: TextAlign.center,
                            style: TextStyle(color: Colors.grey.shade600),
                          ),
                        ),
                      )
                    : ListView.builder(
                        controller: _scrollController,
                        padding: const EdgeInsets.all(16),
                        itemCount: _messages.length,
                        itemBuilder: (context, index) {
                          final m = _messages[index];
                          final mine = m['is_mine'] == true;
                          final text = m['message']?.toString() ?? '';
                          final name = mine
                              ? l10n.you
                              : (m['sender_name']?.toString() ?? l10n.otherParty);
                          return Align(
                            alignment: mine
                                ? Alignment.centerRight
                                : Alignment.centerLeft,
                            child: Container(
                              constraints: BoxConstraints(
                                maxWidth:
                                    MediaQuery.of(context).size.width * 0.8,
                              ),
                              margin: const EdgeInsets.only(bottom: 10),
                              padding: const EdgeInsets.symmetric(
                                  horizontal: 12, vertical: 9),
                              decoration: BoxDecoration(
                                color: mine
                                    ? AppTheme.primaryColor
                                    : Colors.white,
                                borderRadius: BorderRadius.only(
                                  topLeft: const Radius.circular(14),
                                  topRight: const Radius.circular(14),
                                  bottomLeft: Radius.circular(mine ? 14 : 4),
                                  bottomRight: Radius.circular(mine ? 4 : 14),
                                ),
                                border: mine
                                    ? null
                                    : Border.all(color: Colors.grey.shade200),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(name,
                                      style: TextStyle(
                                        fontSize: 11,
                                        fontWeight: FontWeight.w700,
                                        color: mine
                                            ? Colors.white70
                                            : AppTheme.primaryColor,
                                      )),
                                  const SizedBox(height: 3),
                                  Text(text,
                                      style: TextStyle(
                                        fontSize: 14,
                                        color: mine
                                            ? Colors.white
                                            : AppTheme.textPrimaryLight,
                                      )),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
          ),
          if (!_canReply)
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(14),
              color: Colors.grey.shade100,
              child: Text(
                _replyBlockedReason ?? '',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 12.5, color: Colors.grey.shade700),
              ),
            )
          else
            Container(
              padding: const EdgeInsets.fromLTRB(12, 8, 12, 12),
              decoration: BoxDecoration(
                color: Colors.white,
                border: Border(top: BorderSide(color: Colors.grey.shade200)),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _controller,
                      minLines: 1,
                      maxLines: 4,
                      decoration: InputDecoration(
                        hintText: l10n.typeMessageHint,
                        filled: true,
                        fillColor: AppTheme.surfaceColor,
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(24),
                          borderSide: BorderSide.none,
                        ),
                        contentPadding: const EdgeInsets.symmetric(
                            horizontal: 16, vertical: 10),
                      ),
                      onSubmitted: (_) => _send(),
                    ),
                  ),
                  const SizedBox(width: 8),
                  IconButton(
                    tooltip: l10n.send,
                    onPressed: _sending ? null : _send,
                    style: IconButton.styleFrom(
                      backgroundColor: AppTheme.primaryColor,
                      foregroundColor: Colors.white,
                    ),
                    icon: _sending
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(
                                color: Colors.white, strokeWidth: 2),
                          )
                        : const Icon(Icons.send_rounded, size: 20),
                  ),
                ],
              ),
            ),
        ],
        ),
      ),
    );
  }
}
