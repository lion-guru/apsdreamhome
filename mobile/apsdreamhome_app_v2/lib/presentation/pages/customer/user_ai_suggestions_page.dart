import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/services/api_service.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/utils/logger.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

class UserAISuggestionsPage extends ConsumerStatefulWidget {
  const UserAISuggestionsPage({super.key});

  @override
  ConsumerState<UserAISuggestionsPage> createState() =>
      _UserAISuggestionsPageState();
}

class _UserAISuggestionsPageState extends ConsumerState<UserAISuggestionsPage> {
  List<Map<String, dynamic>> _suggestions = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _fetchSuggestions();
  }

  Future<void> _fetchSuggestions() async {
    setState(() => _isLoading = true);
    try {
      final api = ApiService();
      final response = await api.get('/api/v2/mobile/user/ai-suggestions');
      if (response['success'] == true) {
        final data = response['data'] as List? ?? [];
        setState(() {
          _suggestions = data.cast<Map<String, dynamic>>();
          _isLoading = false;
        });
      } else {
        setState(() {
          _suggestions = [];
          _isLoading = false;
        });
      }
    } catch (e) {
      AppLogger.error('Error fetching AI suggestions', e);
      setState(() {
        _suggestions = [];
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: MeshGradientBackground(
        colors: const [
          Color(0xFF0B194C),
          Color(0xFF1B2A6B),
          Color(0xFF2A1A5E),
          Color(0xFF0B194C),
        ],
        child: SafeArea(
          child: _isLoading
              ? const Center(
                  child: CircularProgressIndicator(
                    color: AppTheme.primaryColor,
                  ),
                )
              : Column(
                  children: [
                    _buildHeader(),
                    Expanded(
                      child: _suggestions.isEmpty
                          ? _buildEmptyState()
                          : _buildSuggestionsList(),
                    ),
                  ],
                ),
        ),
      ),
    );
  }

  Widget _buildHeader() {
    final l10n = AppLocalizations.of(context);
    return Container(
      padding: const EdgeInsets.fromLTRB(20, 20, 20, 10),
      child: Row(
        children: [
          IconButton(
            tooltip: l10n.back,
            onPressed: () => Navigator.pop(context),
            icon: const Icon(Icons.arrow_back, color: Colors.white, size: 22),
            style: IconButton.styleFrom(
              backgroundColor: Colors.white.withValues(alpha: 0.1),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
              ),
            ),
          ),
          const SizedBox(width: 16),
          Expanded(
            child: ShaderMask(
              shaderCallback: (bounds) => const LinearGradient(
                colors: [Colors.white, Color(0xFFE1BEE7)],
              ).createShader(bounds),
              child: Text(
                l10n.aiSugTitle,
                style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                  color: Colors.white,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSuggestionsList() {
    return ListView.builder(
      padding: const EdgeInsets.fromLTRB(20, 10, 20, 20),
      itemCount: _suggestions.length,
      itemBuilder: (context, index) {
        final s = _suggestions[index];
        return Padding(
          padding: const EdgeInsets.only(bottom: 16),
          child: _buildSuggestionCard(s),
        );
      },
    );
  }

  Widget _buildSuggestionCard(Map<String, dynamic> s) {
    final l10n = AppLocalizations.of(context);
    final type = s['type']?.toString() ?? 'general';
    final title = s['title']?.toString() ?? '';
    final description = s['description']?.toString() ?? '';
    final priority = s['priority']?.toString() ?? 'medium';
    final actionText = s['action_text']?.toString() ?? l10n.viewAction;
    final actionUrl = s['action_url']?.toString() ?? '';
    // Backend sends action_url like /properties/{plotId} for plot picks.
    final plotIdMatch = RegExp(r'/(\d+)$').firstMatch(actionUrl);
    final plotId = plotIdMatch?.group(1);
    final imageUrl = s['image']?.toString() ?? '';
    final createdAt = s['created_at']?.toString() ?? '';

    final typeIcons = {
      'property': Icons.home_rounded,
      'price_drop': Icons.trending_down_rounded,
      'investment': Icons.trending_up_rounded,
      'emi': Icons.calculate_rounded,
      'market': Icons.analytics_rounded,
    };
    final typeColors = {
      'property': const Color(0xFF2196F3),
      'price_drop': const Color(0xFFEF5350),
      'investment': const Color(0xFF66BB6A),
      'emi': const Color(0xFFFF9800),
      'market': const Color(0xFF9C27B0),
    };

    final priorityColors = {
      'high': const Color(0xFFEF5350),
      'medium': const Color(0xFFFF9800),
      'low': const Color(0xFF42A5F5),
    };

    final icon = typeIcons[type] ?? Icons.lightbulb_rounded;
    final color = typeColors[type] ?? const Color(0xFF9C27B0);
    final priorityColor = priorityColors[priority] ?? const Color(0xFF42A5F5);

    String timeAgo = '';
    if (createdAt.isNotEmpty) {
      try {
        final dt = DateTime.parse(createdAt);
        final diff = DateTime.now().difference(dt);
        if (diff.inDays > 0) {
          timeAgo = l10n.daysAgoShort(diff.inDays);
        } else if (diff.inHours > 0) {
          timeAgo = l10n.hoursAgoShort(diff.inHours);
        } else {
          timeAgo = l10n.minutesAgoShort(diff.inMinutes);
        }
      } catch (_) {
        timeAgo = '';
      }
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
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(icon, color: color, size: 20),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: const TextStyle(
                        color: AppTheme.textPrimaryLight,
                        fontWeight: FontWeight.w600,
                        fontSize: 14,
                      ),
                    ),
                    if (timeAgo.isNotEmpty)
                      Text(
                        timeAgo,
                        style: TextStyle(
                          color: Colors.white.withValues(alpha: 0.5),
                          fontSize: 10,
                        ),
                      ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: priorityColor.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  priority.toUpperCase(),
                  style: TextStyle(
                    color: priorityColor,
                    fontSize: 9,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (imageUrl.isNotEmpty)
            ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: Image.network(
                imageUrl,
                height: 140,
                width: double.infinity,
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => Container(
                  height: 140,
                  color: Colors.grey.shade800,
                  child: const Center(
                    child: Icon(Icons.image, color: Colors.white30, size: 32),
                  ),
                ),
              ),
            ),
          if (imageUrl.isNotEmpty) const SizedBox(height: 12),
          Text(
            description,
            style: TextStyle(
              color: Colors.white.withValues(alpha: 0.9),
              fontSize: 13,
              height: 1.5,
            ),
          ),
          const SizedBox(height: 16),
          Row(
            mainAxisAlignment: MainAxisAlignment.end,
            children: [
              TextButton.icon(
                onPressed: () {
                  if (plotId != null) {
                    context.push('/plot-detail/$plotId');
                  } else {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(content: Text(l10n.aiSugDetailsUnavailable)),
                    );
                  }
                },
                icon: Icon(Icons.arrow_forward_rounded, size: 16, color: color),
                label: Text(
                  actionText,
                  style: TextStyle(color: color, fontWeight: FontWeight.w600),
                ),
                style: TextButton.styleFrom(
                  foregroundColor: color,
                  padding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 10,
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildEmptyState() {
    final l10n = AppLocalizations.of(context);
    return Center(
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 24),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.psychology_rounded,
              size: 64,
              color: Colors.grey.shade400,
            ),
            const SizedBox(height: 16),
            Text(
              l10n.aiSugEmptyTitle,
              style: TextStyle(
                color: Colors.grey.shade400,
                fontSize: 18,
                fontWeight: FontWeight.w600,
              ),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 8),
            Text(
              l10n.aiSugEmptyHint,
              style: TextStyle(color: Colors.grey.shade600, fontSize: 14),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 24),
            FilledButton.icon(
              onPressed: () => context.push('/properties'),
              icon: const Icon(Icons.search_rounded, size: 18),
              label: Text(l10n.browseProperties),
              style: FilledButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(
                  horizontal: 20,
                  vertical: 14,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
