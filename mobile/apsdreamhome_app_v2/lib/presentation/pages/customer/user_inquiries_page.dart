import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/services/api_service.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/utils/logger.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

class UserInquiriesPage extends ConsumerStatefulWidget {
  const UserInquiriesPage({super.key});

  @override
  ConsumerState<UserInquiriesPage> createState() => _UserInquiriesPageState();
}

class _UserInquiriesPageState extends ConsumerState<UserInquiriesPage> {
  List<Map<String, dynamic>> _inquiries = [];
  bool _isLoading = true;
  String _selectedFilter = 'all';

  @override
  void initState() {
    super.initState();
    _fetchInquiries();
  }

  bool get _hasUnread =>
      _inquiries.any((i) => i['is_read'] == 0 || i['is_read'] == false);

  Future<void> _markAllRead() async {
    try {
      final api = ApiService();
      final res = await api.post('/api/v2/mobile/user/inquiries/read-all');
      if (res['success'] == true) {
        _fetchInquiries();
      }
    } catch (_) {
      // Silent: list refresh will show the truth on next open.
    }
  }

  Future<void> _fetchInquiries() async {
    setState(() => _isLoading = true);
    try {
      final api = ApiService();
      final params = <String, dynamic>{};
      if (_selectedFilter != 'all') {
        params['status'] = _selectedFilter;
      }
      final response = await api.get('/api/v2/mobile/user/inquiries', queryParameters: params);
      final resData = response;
      if (resData['success'] == true) {
        final data = resData['data'] as List;
        setState(() {
          _inquiries = data.cast<Map<String, dynamic>>();
          _isLoading = false;
        });
      } else {
        setState(() => _isLoading = false);
      }
    } catch (e) {
      AppLogger.error('Error fetching inquiries', e);
      setState(() => _isLoading = false);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(AppLocalizations.current.inqLoadFailed(e.toString())),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: MeshGradientBackground(
        colors: const [Color(0xFF0B194C), Color(0xFF1B2A6B), Color(0xFF2A1A5E), Color(0xFF0B194C)],
        child: SafeArea(
          child: Column(
            children: [
              _buildHeader(),
              _buildFilterTabs(),
              Expanded(
                child: _isLoading
                    ? const Center(child: CircularProgressIndicator(color: AppTheme.primaryColor))
                    : _inquiries.isEmpty
                        ? _buildEmptyState()
                        : _buildInquiriesList(),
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
                l10n.inqTitle,
                style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                  color: Colors.white,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ),
          if (_hasUnread)
            IconButton(
              tooltip: l10n.inqMarkAllRead,
              onPressed: _markAllRead,
              icon: const Icon(Icons.done_all_rounded, color: Colors.white),
            ),
          IconButton(
            tooltip: l10n.inqBuyerSellerMessages,
            onPressed: () => context.push('/inquiry-threads'),
            icon: const Icon(Icons.chat_bubble_outline_rounded, color: Colors.white),
          ),
        ],
      ),
    );
  }

  Widget _buildFilterTabs() {
    final l10n = AppLocalizations.of(context);
    final filters = [
      {'key': 'all', 'label': l10n.filterAll},
      {'key': 'new', 'label': l10n.stageNew},
      {'key': 'contacted', 'label': l10n.stageContacted},
      {'key': 'pending', 'label': l10n.pendingStatus},
      {'key': 'completed', 'label': l10n.statusCompleted},
    ];

    return Container(
      height: 50,
      margin: const EdgeInsets.symmetric(horizontal: 20),
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: filters.length,
        separatorBuilder: (_, _) => const SizedBox(width: 8),
        itemBuilder: (context, index) {
          final filter = filters[index];
          final isSelected = _selectedFilter == filter['key'];
          return FilterChip(
            label: Text(filter['label']!, style: TextStyle(
              color: isSelected ? AppTheme.primaryColor : AppTheme.textPrimaryLight,
              fontWeight: isSelected ? FontWeight.w600 : FontWeight.normal,
            )),
            selected: isSelected,
            onSelected: (_) => setState(() {
              _selectedFilter = filter['key']!;
              _fetchInquiries();
            }),
            backgroundColor: Colors.black.withValues(alpha: 0.05),
            selectedColor: AppTheme.accentColor.withValues(alpha: 0.3),
            checkmarkColor: AppTheme.primaryColor,
            side: BorderSide(
              color: isSelected ? AppTheme.accentColor : Colors.black.withValues(alpha: 0.15),
            ),
          );
        },
      ),
    );
  }

  Widget _buildInquiriesList() {
    return ListView.builder(
      padding: const EdgeInsets.fromLTRB(20, 10, 20, 20),
      itemCount: _inquiries.length,
      itemBuilder: (context, index) {
        final inq = _inquiries[index];
        return Padding(
          padding: const EdgeInsets.only(bottom: 12),
          child: _buildInquiryCard(inq),
        );
      },
    );
  }

  Widget _buildInquiryCard(Map<String, dynamic> inq) {
    final type = inq['type']?.toString() ?? 'general';
    final message = inq['message']?.toString() ?? '';
    final status = inq['status']?.toString() ?? 'new';
    final priority = inq['priority']?.toString() ?? 'medium';
    final createdAt = inq['created_at']?.toString() ?? '';

    final typeColors = {
      'property_listing': Colors.green,
      'property': Colors.blue,
      'general': Colors.orange,
    };
    final typeColor = typeColors[type] ?? Colors.grey;

    final statusColors = {
      'new': Colors.blue,
      'contacted': Colors.cyan,
      'pending': Colors.orange,
      'in_progress': Colors.orange,
      'completed': Colors.green,
      'cancelled': Colors.red,
    };
    final statusColor = statusColors[status] ?? Colors.grey;

    final priorityColors = {
      'high': Colors.red,
      'medium': Colors.orange,
      'low': Colors.cyan,
    };
    final priorityColor = priorityColors[priority] ?? Colors.grey;

    String dateStr = '';
    String timeStr = '';
    if (createdAt.isNotEmpty) {
      try {
        final dt = DateTime.parse(createdAt);
        dateStr = '${dt.day} ${_monthName(dt.month)} ${dt.year}';
        timeStr = '${dt.hour % 12 == 0 ? 12 : dt.hour % 12}:${dt.minute.toString().padLeft(2, '0')} ${dt.hour >= 12 ? 'PM' : 'AM'}';
      } catch (_) {
        dateStr = createdAt;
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
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: typeColor.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  type.replaceAll('_', ' ').toUpperCase(),
                  style: TextStyle(
                    color: typeColor,
                    fontSize: 10,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
              const Spacer(),
              if (inq['is_read'] == 0 || inq['is_read'] == false) ...[
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: AppTheme.accentColor,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(
                    AppLocalizations.of(context).inqNewBadge,
                    style: const TextStyle(
                      color: AppTheme.primaryColor,
                      fontSize: 9,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
              ],
              Text(
                dateStr,
                style: TextStyle(color: Colors.white.withValues(alpha: 0.6), fontSize: 11),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            message.length > 120 ? '${message.substring(0, 120)}...' : message,
            style: TextStyle(color: Colors.white.withValues(alpha: 0.9), fontSize: 14, height: 1.4),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: statusColor.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  status.replaceAll('_', ' ').toUpperCase(),
                  style: TextStyle(color: statusColor, fontSize: 10, fontWeight: FontWeight.w600),
                ),
              ),
              const SizedBox(width: 8),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: priorityColor.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  priority.toUpperCase(),
                  style: TextStyle(color: priorityColor, fontSize: 10, fontWeight: FontWeight.w600),
                ),
              ),
              const Spacer(),
              Text(
                timeStr,
                style: TextStyle(color: Colors.white.withValues(alpha: 0.5), fontSize: 11),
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
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(Icons.inbox_outlined, size: 64, color: Colors.grey.shade400),
          const SizedBox(height: 16),
          Text(
            l10n.inqEmptyTitle,
            style: TextStyle(color: Colors.grey.shade400, fontSize: 18, fontWeight: FontWeight.w600),
          ),
          const SizedBox(height: 8),
          Text(
            l10n.inqEmptyHint,
            style: TextStyle(color: Colors.grey.shade600, fontSize: 14),
          ),
          const SizedBox(height: 16),
          ElevatedButton.icon(
            onPressed: () => Navigator.pop(context),
            icon: const Icon(Icons.search_rounded, size: 18),
            label: Text(l10n.browseProperties),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppTheme.accentColor,
              foregroundColor: AppTheme.primaryColor,
            ),
          ),
        ],
      ),
    );
  }

  String _monthName(int m) {
    const months = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return months[m];
  }
}